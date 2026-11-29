// Verschlüsselte Kopie im Gerät: Die Hülle legt sich um den Gerätespeicher (offline.js: createOfflineCache) und
// verschlüsselt alles in docs (letzter Stand der Dateien), pending (Ungespeichertes) und blobs (Fotos,
// Unterschriften zum Hochladen) mit AES-GCM (256 Bit). Der Schlüssel entsteht im Gerät, ist nicht auslesbar
// (extractable: false) und liegt im eigenen Speicher des Kontos unter meta → 'schluessel'; er verlässt das Gerät nie.
//
// Was das schützt: Wer die Dateien des Browsers kopiert oder durchsucht, findet keine Namen, Adressen oder Löhne im
// Klartext. Was es nicht ersetzt: Geräteverschlüsselung und Bildschirmsperre (Firmenhandys über Intune o. Ä.).
//
// Ältere, unverschlüsselte Einträge werden weiter gelesen und beim nächsten Schreiben verschlüsselt. Lässt sich ein
// Eintrag nicht entschlüsseln (Schlüssel fehlt, Eintrag beschädigt), gilt er als nicht vorhanden: docs werden neu aus
// SharePoint geladen. Ein Gerät ohne Web Crypto bzw. ohne Ablage für Schlüssel arbeitet unverschlüsselt weiter
// (status() meldet das, der Systemcheck zeigt es an).

const SECRET = new Set(['docs', 'pending', 'blobs'])
export const KEY_ID = 'schluessel'
const enc = new TextEncoder()
const dec = new TextDecoder()

const isKey = (k) => !!k && typeof k === 'object' && k.type === 'secret' && k.algorithm?.name === 'AES-GCM'
/** Verschlüsselter Eintrag? */
export const isSealed = (v) => !!v && typeof v === 'object' && v.enc === 1 && v.iv && v.data

/**
 * Hülle um einen Gerätespeicher ({ get, put, del, clear, keys, all }). crypto: Web Crypto (Tests: node:crypto.webcrypto).
 * Liefert denselben Aufbau plus status() → { aktiv, grund }.
 */
export function encryptedCache(inner, { crypto: c = globalThis.crypto } = {}) {
  let state = { aktiv: false, grund: 'noch nicht geprüft' }
  let keyP = null
  const key = () =>
    (keyP ||= (async () => {
      if (!c?.subtle) {
        state = { aktiv: false, grund: 'Der Browser bietet keine Verschlüsselung (Web Crypto) an.' }
        return null
      }
      try {
        const create = async () => {
          let k = await inner.get('meta', KEY_ID)
          if (isKey(k)) return k
          await inner.put('meta', KEY_ID, await c.subtle.generateKey({ name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']))
          // den abgelegten Schlüssel nehmen (Ablage geprüft): ohne gemerkten Schlüssel wäre alles Verschlüsselte nach
          // dem Neuladen verloren
          k = await inner.get('meta', KEY_ID)
          return isKey(k) ? k : null
        }
        // mehrere Fenster beim ersten Start: nur eines legt den Schlüssel an
        const locks = globalThis.navigator?.locks
        const k = locks?.request ? await locks.request(`cleanos-${KEY_ID}`, create) : await create()
        state = k ? { aktiv: true, grund: '' } : { aktiv: false, grund: 'Der Browser kann den Schlüssel nicht im Gerät ablegen.' }
        return k
      } catch (err) {
        state = { aktiv: false, grund: `Verschlüsselung nicht verfügbar: ${err?.message || err}` }
        return null
      }
    })())

  async function seal(store, value) {
    if (!SECRET.has(store) || value == null) return value
    const k = await key()
    if (!k) return value
    let rest = value
    let blob = null
    if (store === 'blobs' && value.blob && typeof value.blob.arrayBuffer === 'function') {
      ;({ blob, ...rest } = value)
    }
    const iv = c.getRandomValues(new Uint8Array(12))
    const out = { enc: 1, iv, data: await c.subtle.encrypt({ name: 'AES-GCM', iv }, k, enc.encode(JSON.stringify(rest))) }
    if (blob) {
      const biv = c.getRandomValues(new Uint8Array(12))
      Object.assign(out, { biv, btype: blob.type || value.type || '', bdata: await c.subtle.encrypt({ name: 'AES-GCM', iv: biv }, k, await blob.arrayBuffer()) })
    }
    return out
  }

  async function open(store, value) {
    if (!SECRET.has(store) || !isSealed(value)) return value
    const k = await key()
    if (!k) return undefined
    try {
      const rest = JSON.parse(dec.decode(await c.subtle.decrypt({ name: 'AES-GCM', iv: value.iv }, k, value.data)))
      if (value.bdata) rest.blob = new Blob([await c.subtle.decrypt({ name: 'AES-GCM', iv: value.biv }, k, value.bdata)], { type: value.btype || rest.type || '' })
      return rest
    } catch {
      return undefined
    }
  }

  return {
    status: async () => (await key(), { ...state }),
    close: inner.close ? () => inner.close() : undefined,
    get: async (store, k) => open(store, await inner.get(store, k)),
    put: async (store, k, value) => inner.put(store, k, await seal(store, value)),
    del: (store, k) => inner.del(store, k),
    // meta leeren (Abmelden): Schlüssel behalten, sonst sind Ungespeichertes und wartende Fotos nicht mehr lesbar
    clear: async (store) => {
      if (store !== 'meta') return inner.clear(store)
      const k = await inner.get('meta', KEY_ID)
      await inner.clear('meta')
      if (k) await inner.put('meta', KEY_ID, k)
    },
    keys: (store) => inner.keys(store),
    all: async (store) => {
      const list = (await inner.all(store)) || []
      const out = []
      for (const [k, v] of list) {
        if (store === 'meta' && k === KEY_ID) continue
        const value = await open(store, v)
        if (value !== undefined) out.push([k, value])
      }
      return out
    },
  }
}

/** Wie viele Einträge liegen noch unverschlüsselt im Gerät? (Systemcheck) */
export async function plainCount(inner) {
  let n = 0
  for (const store of SECRET) for (const [, v] of (await inner.all(store)) || []) if (v != null && !isSealed(v)) n++
  return n
}
