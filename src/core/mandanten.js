// Mandanten (mehrere Firmen in einer Installation): config.json → mandanten [{ id, name, folder, brand?, access? }].
// Jeder Mandant hat seinen eigenen Ordner in der SharePoint-Bibliothek (Daten getrennt, eigene Rechte in SharePoint),
// eine eigene Kopie im Gerät und auf Wunsch eigenen Namen bzw. eigene Rechte (access ersetzt dann config.access).
// Ohne mandanten bzw. mit einem Eintrag arbeitet die App wie bisher. Gewählt wird beim Start (Auswahl bzw. ?mandant=…),
// gemerkt im Browser, gewechselt im Kontomenü. Für den Verkauf an andere Firmen bekommt jede Firma ihre eigene
// Installation (eigene Entra-App, SharePoint-Website, Webspace) – siehe docs/EINRICHTUNG.md.
// Reine Funktionen (test/mandanten.test.js); Einbau: ui/mandanten.js.

const slug = (s) =>
  String(s || '')
    .toLowerCase()
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/ß/g, 'ss')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 40)

/** Liste aus der Einrichtung: gültige Einträge (Name und Ordner), Kennung eindeutig. */
export function mandantenOf(config = {}) {
  const seen = new Set()
  const out = []
  for (const m of Array.isArray(config.mandanten) ? config.mandanten : []) {
    const name = String(m?.name || '').trim()
    const folder = String(m?.folder || '').replace(/^\/+|\/+$/g, '').trim()
    if (!name || !folder || /(^|\/)\.\.(\/|$)/.test(folder)) continue
    const id = slug(m.id || name)
    if (!id || seen.has(id)) continue
    seen.add(id)
    out.push({ id, name, folder, ...(m.brand && typeof m.brand === 'object' ? { brand: m.brand } : {}), ...(m.access && typeof m.access === 'object' ? { access: m.access } : {}) })
  }
  return out
}

/**
 * Welcher Mandant? Adresse (?mandant=id) vor dem gemerkten; bei einem einzigen dieser. Liefert { mandant | null, merken }
 * (merken: id zum Speichern oder null); mandant null = Auswahl zeigen.
 */
export function chooseMandant(list = [], { search = '', stored = '' } = {}) {
  if (!list.length) return { mandant: null, merken: null, none: true }
  if (list.length === 1) return { mandant: list[0], merken: null }
  const want = new URLSearchParams(search).get('mandant')
  if (want !== null) {
    const m = list.find((x) => x.id === slug(want))
    return m ? { mandant: m, merken: m.id } : { mandant: null, merken: '' }
  }
  return { mandant: list.find((x) => x.id === stored) || null, merken: null }
}

/** Einrichtung für den Mandanten: Ordner, Name, Rechte. */
export function applyMandant(config = {}, m) {
  if (!m) return config
  return {
    ...config,
    sharepoint: { ...(config.sharepoint || {}), folder: m.folder },
    // Name des Mandanten unter dem Namen der App (Seitenleiste), außer er hat eine eigene Unterzeile
    brand: { ...(config.brand || {}), tagline: m.name, ...(m.brand || {}) },
    ...(m.access ? { access: m.access } : {}),
    mandant: { id: m.id, name: m.name },
  }
}
