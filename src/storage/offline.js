// Offline-Betrieb (z. B. im Keller ohne Netz): Der letzte Stand jeder Datei,
// noch nicht gespeicherte Änderungen und Fotos liegen im Gerät (IndexedDB).
// Die App startet und arbeitet weiter; sobald wieder Netz da ist, wird
// gespeichert und mit den Änderungen anderer zusammengeführt (merge.js).
//
// Speicher im Gerät:
//   docs     Pfad → { data, etag, modifiedAt }   letzter Stand aus SharePoint
//   pending  Pfad → { doc, base, etag }          noch nicht gespeicherte Änderungen
//   blobs    Pfad → { blob, type, at, tries?, triedAt?, error? }   Fotos/Unterschriften zum Hochladen
//   meta     'init' → Laufwerk und Ordner (Start ohne Netz)
//            'hochgeladen' → [{ path, url, at, tries }]  nachgeholte Dateien, die noch kein Modul vermerkt hat
//            'schluessel' → Schlüssel (nicht auslesbar) für docs, pending und blobs (storage/geraet-verschluesselung.js);
//                           bleibt beim Abmelden, sonst wären Ungespeichertes und wartende Fotos nicht mehr lesbar

export class OfflineError extends Error {
  constructor(message = 'Keine Verbindung') {
    super(message)
    this.name = 'OfflineError'
    this.offline = true
  }
}

/** Netzfehler (kein Netz, DNS, Anmeldung ohne Netz) statt eines echten Fehlers? */
export const isNetworkError = (err) => !!err && (err.offline || err instanceof TypeError || /network|failed to fetch|load failed|no_network|timed_out|offline|ERR_INTERNET/i.test(`${err.message || ''} ${err.errorCode || ''}`))

const STORES = ['docs', 'pending', 'blobs', 'meta']
/** Datei mit echtem Fehler (z. B. kein Schreibrecht): frühestens nach 10 Minuten wieder versuchen, nicht bei jedem Abgleich. */
const RETRY_FAILED_MS = 10 * 60e3
/** Hochgeladene, noch unvermerkte Dateien: höchstens so viele merken und so oft noch einmal melden (z. B. PDFs, die kein Modul vermerkt). */
const UNCLAIMED_MAX = 100
const UNCLAIMED_TRIES = 20

/** Gerätespeicher: IndexedDB im Browser, sonst (Tests) im Arbeitsspeicher. */
export function createOfflineCache(name = 'dienstplan-offline') {
  if (typeof indexedDB === 'undefined') return memoryCache()
  let dbPromise = null
  const db = () =>
    (dbPromise ||= new Promise((resolve, reject) => {
      const req = indexedDB.open(name, 1)
      req.onupgradeneeded = () => STORES.forEach((s) => req.result.objectStoreNames.contains(s) || req.result.createObjectStore(s))
      req.onsuccess = () => resolve(req.result)
      req.onerror = () => reject(req.error)
    }))
  const run = async (store, mode, fn) => {
    const d = await db()
    return new Promise((resolve, reject) => {
      const tx = d.transaction(store, mode)
      const req = fn(tx.objectStore(store))
      tx.oncomplete = () => resolve(req?.result)
      tx.onerror = () => reject(tx.error)
      tx.onabort = () => reject(tx.error)
    })
  }
  const safe = (fn, fallback) => (...args) => fn(...args).catch(() => fallback)
  return {
    close: async () => {
      if (dbPromise) (await dbPromise.catch(() => null))?.close()
      dbPromise = null
    },
    get: safe((store, key) => run(store, 'readonly', (s) => s.get(key)), undefined),
    put: safe((store, key, value) => run(store, 'readwrite', (s) => s.put(value, key)), undefined),
    del: safe((store, key) => run(store, 'readwrite', (s) => s.delete(key)), undefined),
    clear: safe((store) => run(store, 'readwrite', (s) => s.clear()), undefined),
    keys: safe((store) => run(store, 'readonly', (s) => s.getAllKeys()), null),
    all: safe(async (store) => {
      const d = await db()
      return new Promise((resolve, reject) => {
        const out = []
        const req = d.transaction(store, 'readonly').objectStore(store).openCursor()
        req.onsuccess = () => {
          const cur = req.result
          if (!cur) return resolve(out)
          out.push([cur.key, cur.value])
          cur.continue()
        }
        req.onerror = () => reject(req.error)
      })
    }, []),
  }
}

/**
 * Gerätespeicher früherer Versionen (ein gemeinsamer für alle Konten):
 * Ungespeichertes und wartende Fotos in den Speicher des angemeldeten Kontos
 * übernehmen, den Rest (Kopien fremder Dateien) löschen. Liefert die Anzahl
 * übernommener Einträge.
 */
export async function adoptLegacyCache(target, name = 'dienstplan-offline') {
  if (typeof indexedDB === 'undefined') return 0
  const list = await indexedDB.databases?.().catch(() => null)
  if (list && !list.some((d) => d.name === name)) return 0
  const legacy = createOfflineCache(name)
  let moved = 0
  for (const store of ['pending', 'blobs'])
    for (const [key, value] of await legacy.all(store)) {
      if (await target.get(store, key)) continue
      await target.put(store, key, value)
      moved++
    }
  await legacy.close()
  indexedDB.deleteDatabase(name)
  return moved
}

export function memoryCache() {
  const maps = Object.fromEntries(STORES.map((s) => [s, new Map()]))
  return {
    get: async (store, key) => maps[store].get(key),
    put: async (store, key, value) => void maps[store].set(key, value),
    del: async (store, key) => void maps[store].delete(key),
    clear: async (store) => void maps[store].clear(),
    keys: async (store) => [...maps[store].keys()],
    all: async (store) => [...maps[store].entries()],
  }
}

/**
 * Hülle um die SharePoint-Ablage: liest ohne Netz aus dem Gerät, meldet beim
 * Schreiben ohne Netz OfflineError (DataService hält die Änderung fest) und
 * stellt Fotos zum späteren Hochladen zurück.
 */
export class CachedDocStore {
  #flushing = null // laufendes flushUploads (nie zwei gleichzeitig)

  constructor(remote, cache = memoryCache()) {
    this.remote = remote
    this.cache = cache
    this.kind = remote.kind
    this.offline = false
  }

  get label() {
    return this.remote.label
  }

  get webUrl() {
    return this.remote.webUrl
  }

  #mark(offline) {
    this.offline = offline
  }

  // Pfade mit Kopie im Gerät: einmal gelesen (beim Start, bevor große Dateien geschrieben werden), danach je Schreiben
  // dieses Fensters nachgeführt (vor dem Ablegen dazu, nach dem Löschen weg). Promise einer Menge; null: unbekannt (dann
  // wie bisher im Gerät nachsehen bzw. löschen).
  #known = null
  #loadKnown() {
    if (!this.#known) {
      let keys = null
      try {
        keys = this.cache.keys?.('docs') ?? null
      } catch {
        keys = null
      }
      this.#known = Promise.resolve(keys).then((list) => (Array.isArray(list) ? new Set(list) : null), () => null)
    }
    return this.#known
  }
  #track(path, has) {
    this.#known?.then((set) => set && (has ? set.add(path) : set.delete(path)))
  }

  /**
   * Wie cached, aber ohne auf das Gerät zu warten, wenn dort sicher keine Kopie liegt (Wochen, die nie geladen wurden:
   * nach dem Start schreibt das Gerät oft noch große Dateien, jedes Nachsehen wartete darauf). Kopien, die ein anderes
   * Fenster seit dem Start abgelegt hat, fehlen in der Liste: dann wird aus SharePoint gelesen (ohne Netz liest
   * readMany weiter im Gerät).
   */
  async cachedKnown(path) {
    const known = await this.#loadKnown()
    return known && !known.has(path) ? null : this.cached(path)
  }

  /**
   * Laufwerk finden. quick: war das Gerät schon verbunden, gleich mit dem gemerkten Laufwerk
   * weiterarbeiten und im Hintergrund nachprüfen (this.verified), statt auf zwei Anfragen zu warten.
   */
  async init({ quick = false } = {}) {
    this.#loadKnown()
    const known = quick ? await this.cache.get('meta', 'init') : null
    if (known?.driveId) {
      Object.assign(this.remote, known)
      this.verified = this.#connect().catch((err) => {
        if (!isNetworkError(err)) throw err
        Object.assign(this.remote, known)
        this.#mark(true)
        return { site: null, offline: true }
      })
      this.verified.catch(() => {}) // Fehler meldet der Abgleich (DataService)
      return { site: null, quick: true }
    }
    try {
      return await this.#connect()
    } catch (err) {
      if (!isNetworkError(err)) throw err
      const meta = await this.cache.get('meta', 'init')
      if (!meta) throw new OfflineError('Keine Verbindung zu SharePoint, und dieses Gerät war noch nie verbunden.')
      Object.assign(this.remote, meta)
      this.#mark(true)
      return { site: null, offline: true }
    }
  }

  async #connect() {
    const res = await this.remote.init()
    const { driveId, driveWebUrl, label, webUrl, folderOnly } = this.remote
    await this.cache.put('meta', 'init', { driveId, driveWebUrl, label, webUrl, folderOnly })
    this.#mark(false)
    return res
  }

  /** Letzter Stand einer Datei im Gerät (ohne Netz), sonst null. */
  async cached(path) {
    const c = await this.cache.get('docs', path)
    return c ? { ...c, modifiedBy: null, cached: true } : null
  }

  async #remember(path, doc) {
    if (doc) {
      this.#track(path, true)
      await this.cache.put('docs', path, { data: doc.data, etag: doc.etag, modifiedAt: doc.modifiedAt || null })
      return
    }
    // gibt es nicht (z. B. Wochen vor dem ersten Plan): ohne Kopie im Gerät nichts zu löschen – sonst wartete jede dieser
    // Dateien auf das Gerät, das nach dem Start oft noch große Dateien schreibt
    const known = this.#known && (await this.#known)
    if (known && !known.has(path)) return
    await this.cache.del('docs', path) // in SharePoint gelöscht: keine alte Kopie wieder auftauchen lassen
    this.#track(path, false)
  }

  async read(path) {
    try {
      const doc = await this.remote.read(path)
      await this.#remember(path, doc)
      this.#mark(false)
      return doc
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      const cached = await this.cached(path)
      if (cached) return cached
      throw new OfflineError(`Ohne Verbindung nicht verfügbar: ${path}`)
    }
  }

  /** Viele Dateien gebündelt lesen; je Datei ohne Netz die Kopie im Gerät. Map Pfad → { doc } | { error }. */
  async readMany(paths) {
    let res
    try {
      res = this.remote.readMany ? await this.remote.readMany(paths) : new Map(await Promise.all(paths.map(async (p) => [p, await this.remote.read(p).then((doc) => ({ doc }), (error) => ({ error }))])))
    } catch (err) {
      if (!isNetworkError(err)) throw err
      res = new Map(paths.map((p) => [p, { error: err }]))
    }
    let offline = false
    for (const path of paths) {
      const r = res.get(path) || { error: new OfflineError() }
      if (!r.error) {
        await this.#remember(path, r.doc)
        continue
      }
      if (!isNetworkError(r.error)) continue
      offline = true
      const cached = await this.cached(path)
      res.set(path, cached ? { doc: cached } : { error: new OfflineError(`Ohne Verbindung nicht verfügbar: ${path}`) })
    }
    this.#mark(offline)
    return res
  }

  /** eTags gebündelt; ohne Netz leer (nichts zu aktualisieren). */
  async etagsOf(paths) {
    try {
      const res = this.remote.etagsOf ? await this.remote.etagsOf(paths) : new Map(await Promise.all(paths.map(async (p) => [p, await this.remote.etagOf(p)])))
      this.#mark(false)
      return res
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      return new Map()
    }
  }

  async remove(path) {
    await this.remote.remove?.(path)
    await this.cache.del('docs', path)
    this.#track(path, false)
  }

  async etagOf(path) {
    try {
      const etag = await this.remote.etagOf(path)
      this.#mark(false)
      return etag
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      return null
    }
  }

  async write(path, data, etag) {
    try {
      const next = await this.remote.write(path, data, etag)
      this.#track(path, true)
      await this.cache.put('docs', path, { data, etag: next, modifiedAt: new Date().toISOString() })
      this.#mark(false)
      return next
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      throw new OfflineError()
    }
  }

  /** Hochladen; ohne Netz in die Warteschlange ({ queued: true }). */
  async upload(path, blob, contentType) {
    try {
      const res = await this.remote.upload(path, blob, contentType)
      this.#mark(false)
      return res
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      await this.cache.put('blobs', path, { blob, type: contentType, at: new Date().toISOString() })
      return { webUrl: null, queued: true }
    }
  }

  /** Datei ab der Bibliothek ({ itemId, webUrl } | null); ohne Netz undefined (unbekannt). */
  async rootFile(path) {
    try {
      const res = await this.remote.rootFile(path)
      this.#mark(false)
      return res
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      return undefined
    }
  }

  /**
   * Datei ab der Bibliothek ablegen, ohne eine vorhandene zu ersetzen (uploadRoot der Ablage, z. B. Lieferschein-PDF);
   * ohne Netz in dieselbe Warteschlange wie die Fotos ({ queued: true }), flushUploads holt es nach.
   */
  async uploadRoot(path, blob, contentType) {
    try {
      const res = await this.remote.uploadRoot(path, blob, contentType)
      this.#mark(false)
      return res
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      await this.cache.put('blobs', path, { blob, type: contentType, at: new Date().toISOString(), root: true })
      return { itemId: '', webUrl: null, queued: true }
    }
  }

  /**
   * Wartende Fotos und Dateien hochladen; onDone(path, webUrl, { root, itemId }) je Datei. Liefert die Anzahl noch
   * wartender. Dateien ab der Bibliothek (root) gehen über uploadRoot (eine schon vorhandene bleibt).
   * Läuft nie doppelt gleichzeitig: ein zweiter Aufruf wartet auf den laufenden und geht dann selbst
   * durch (für ihn bleibt meist nichts). Ohne Netz wartet nach dem ersten Netzfehler der Rest ohne
   * weitere Versuche. Ein Foto mit echtem Fehler (z. B. keine Schreibrechte) bleibt im Gerät (mit
   * Fehlertext, failedUploads), hält die anderen nicht auf und kommt frühestens nach 10 Minuten wieder
   * dran (retryFailed: sofort). Gibt onDone false zurück (kein Modul kennt die Datei, z. B. die Touren
   * der Fahreransicht sind noch nicht geladen), merkt sich die Ablage die Datei und meldet sie dem
   * nächsten Aufrufer noch einmal.
   */
  async flushUploads(onDone = () => {}, opts = {}) {
    while (this.#flushing) await this.#flushing.catch(() => {})
    this.#flushing = this.#flushUploads(onDone, opts)
    try {
      return await this.#flushing
    } finally {
      this.#flushing = null
    }
  }

  async #flushUploads(onDone, { retryFailed = false, now = Date.now() } = {}) {
    await this.#replayUnclaimed(onDone)
    const list = await this.cache.all('blobs')
    let left = 0
    for (let i = 0; i < list.length; i++) {
      const [path, entry] = list[i]
      if (entry.error && !retryFailed && now - (entry.triedAt || 0) < RETRY_FAILED_MS) {
        left++
        continue
      }
      try {
        const res = entry.root ? await this.remote.uploadRoot(path, entry.blob, entry.type) : await this.remote.upload(path, entry.blob, entry.type)
        await this.cache.del('blobs', path)
        await this.#notify(onDone, path, res?.webUrl || null, entry.root ? { root: true, itemId: res?.itemId || '' } : {})
      } catch (err) {
        if (isNetworkError(err)) {
          // kein Netz: die übrigen warten ebenso, nicht jede einzeln versuchen
          this.#mark(true)
          left += list.length - i
          break
        }
        left++
        await this.cache.put('blobs', path, { ...entry, tries: (entry.tries || 0) + 1, triedAt: now, error: String(err.message || err) })
      }
    }
    if (!left && list.length) this.#mark(false)
    return left
  }

  /** onDone aufrufen; false (kein Modul kennt die Datei) → für den nächsten Aufrufer merken. */
  async #notify(onDone, path, url, info = {}) {
    let claimed
    try {
      claimed = await onDone(path, url, info)
    } catch {
      claimed = true // Fehler im Vermerk: nicht bei jedem Abgleich wiederholen
    }
    if (claimed !== false) return
    const list = ((await this.cache.get('meta', 'hochgeladen')) || []).filter((x) => x.path !== path)
    list.push({ path, url, ...(info.root ? { info } : {}), at: new Date().toISOString(), tries: 0 })
    await this.cache.put('meta', 'hochgeladen', list.slice(-UNCLAIMED_MAX))
  }

  /** Hochgeladene Dateien, die noch kein Modul vermerkt hat, dem Aufrufer noch einmal melden. */
  async #replayUnclaimed(onDone) {
    const list = (await this.cache.get('meta', 'hochgeladen')) || []
    if (!list.length) return
    const rest = []
    for (const x of list) {
      let claimed
      try {
        claimed = await onDone(x.path, x.url, x.info || {})
      } catch {
        claimed = true
      }
      // kennt sie nach vielen Abgleichen immer noch niemand (z. B. ein PDF ohne Vermerk im Modul): nicht ewig weitermelden
      if (claimed === false && (x.tries || 0) + 1 < UNCLAIMED_TRIES) rest.push({ ...x, tries: (x.tries || 0) + 1 })
    }
    if (rest.length) await this.cache.put('meta', 'hochgeladen', rest)
    else await this.cache.del('meta', 'hochgeladen')
  }

  /** Hochgeladene Dateien, die noch kein Modul vermerkt hat: [{ path, url, at, tries }]. */
  async unclaimedUploads() {
    return (await this.cache.get('meta', 'hochgeladen')) || []
  }

  async queuedUploads() {
    return (await this.cache.all('blobs')).length
  }

  /** Fotos, die mit echtem Fehler hängen: [{ path, error, tries }] */
  async failedUploads() {
    return (await this.cache.all('blobs')).filter(([, e]) => e.error).map(([path, { error, tries }]) => ({ path, error, tries }))
  }

  readBlob(path, opts) {
    return this.remote.readBlob(path, opts)
  }

  listTree(...args) {
    return this.remote.listTree(...args)
  }

  /** Ohne Netz: leer (Umzug alter Dateien wartet auf den nächsten Start). */
  async listDocs(prefix) {
    try {
      return (await this.remote.listDocs?.(prefix)) || []
    } catch (err) {
      if (isNetworkError(err)) return []
      throw err
    }
  }

  readRoot(path) {
    return this.remote.readRoot(path)
  }

  /** Dateien eines Ordners mit eTag (SharePoint); ohne Netz OfflineError (der Aufrufer bleibt beim bekannten Stand). */
  async listFiles(prefix) {
    try {
      const res = await this.remote.listFiles(prefix)
      this.#mark(false)
      return res
    } catch (err) {
      if (!isNetworkError(err)) throw err
      this.#mark(true)
      throw new OfflineError(`Ohne Verbindung nicht verfügbar: ${prefix}`)
    }
  }

  rootUrl(path) {
    return this.remote.rootUrl?.(path) ?? null
  }
}
