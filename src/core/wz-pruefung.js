// Wasserzähler-Daten prüfen und wiederherstellen (System → Wasserzähler prüfen, Kürzel wzp-). Die Wasserzähler-Ablesung
// (werkzeuge/wasserzaehler) legt je Ort und Jahr eine Liste Ablesung_<Ort>_<Jahr>.json in SharePoint ab
// („Wasserzähler - Ablesung“, darunter EBG/<Ort>, Davisstraße, Revier-Ordner). SharePoint hebt frühere Fassungen auf.
// Hier: je Liste zählen, wie viele Stände jetzt da sind und wie viele in früheren Fassungen; doppelte Listen (gleicher
// Ort und gleiches Jahr in zwei Dateien) erkennen; fehlende Stände aus früheren Fassungen bzw. der doppelten Liste
// ergänzen. Es wird nie ein vorhandener Stand überschrieben – nur Lücken gefüllt (wie das Werkzeug beim Zusammenführen).
// Rein (test/wz-pruefung.test.js); Oberfläche: ui/views/wz-pruefung.js.

export const QUARTALE = ['Q1', 'Q2', 'Q3', 'Q4']

// Stand als Zahl wie im Werkzeug (zahl): Komma, Tausenderpunkte, Leerzeichen
const zahlOk = (v) => {
  const t = String(v ?? '').trim().replace(/\s/g, '')
  if (!t) return false
  return Number.isFinite(parseFloat(t.includes(',') ? t.replace(/\./g, '').replace(',', '.') : t))
}
/** Eine Ablesung: Stand (Zahl) oder Grund (Kein Zutritt …). */
const hatWert = (w) => !!w && (!!w.grund || zahlOk(w.stand))
/** Belegt wie im Werkzeug (wertGefuellt bzw. bewusst geleert): solche Zeilen werden nie überschrieben. */
const belegt = (w) => !!w && (hatWert(w) || !!(w.fotos || []).length || !!w.bem || !!w.tausch || !!w.geleert)
const stelleKey = (s) => `${String(s?.anschrift || '').toLowerCase().replace(/\s+/g, '')}|${String(s?.zaehlerNr || '').replace(/\s+/g, '')}`
const kopie = (x) => JSON.parse(JSON.stringify(x))

/** Ist das eine Liste der Wasserzähler-Ablesung? */
export const istListe = (l) => !!l && typeof l === 'object' && l.art === 'wasserablesung' && !!l.runden

/** Kennzahlen einer Liste: { ort, jahr, stellen, quartale { Q1: n, … }, gesamt }. */
export function listStats(l) {
  const quartale = Object.fromEntries(QUARTALE.map((q) => [q, Object.values(l?.runden?.[q]?.werte || {}).filter(hatWert).length]))
  return { ort: String(l?.ort || ''), jahr: String(l?.jahr || ''), stellen: (l?.stellen || []).length, quartale, gesamt: Object.values(quartale).reduce((a, b) => a + b, 0) }
}

/**
 * Lücken in current aus older füllen: Stände (je Quartal und Zählstelle), die current nicht hat; Ablesedatum und
 * Ableser eines Quartals, wenn leer und das Quartal nicht korrigiert wurde. Nie überschrieben wird eine Zeile, die im
 * Werkzeug als belegt gilt – auch nicht eine bewusst geleerte (geleert: Ablesung ins richtige Quartal verschoben).
 * Zählstellen, die current nicht kennt, kommen nur zurück, wenn sie in older Stände haben und es keine Zählstelle mit
 * gleicher Anschrift und Zähler-Nr. gibt (eine bewusst gelöschte, leere Zählstelle bleibt weg).
 * Liefert { list (neue Kopie), added { Q1: n, … }, stellen (neu), summe }. herkunft: Text für den Vermerk am Stand.
 */
export function mergeGaps(current, older, { herkunft = '' } = {}) {
  const list = kopie(current)
  const added = Object.fromEntries(QUARTALE.map((q) => [q, 0]))
  let stellen = 0
  if (!istListe(older)) return { list, added, stellen, summe: 0 }
  list.stellen ||= []
  const ids = new Set(list.stellen.map((s) => s.id))
  const keys = new Set(list.stellen.map(stelleKey).filter((k) => k !== '|'))
  const mitStand = (sid) => QUARTALE.some((q) => hatWert(older.runden?.[q]?.werte?.[sid]))
  for (const s of older.stellen || []) {
    if (!s?.id || ids.has(s.id) || !mitStand(s.id) || keys.has(stelleKey(s))) continue
    list.stellen.push(kopie(s))
    ids.add(s.id)
    stellen++
  }
  list.runden ||= {}
  for (const q of QUARTALE) {
    const alt = older.runden?.[q]
    if (!alt) continue
    const r = (list.runden[q] ||= { werte: {} })
    r.werte ||= {}
    for (const [sid, w] of Object.entries(alt.werte || {})) {
      if (!ids.has(sid) || !hatWert(w) || belegt(r.werte[sid])) continue
      r.werte[sid] = { ...kopie(w), ...(herkunft ? { wiederhergestellt: herkunft } : {}) }
      added[q]++
    }
    // nach einer Korrektur im Werkzeug gilt der Kopf der korrigierten Fassung
    if (!r.korrigiert) for (const f of ['datum', 'ableser', 'bemerkung']) if (!r[f] && alt[f]) r[f] = alt[f]
  }
  const summe = Object.values(added).reduce((a, b) => a + b, 0)
  return { list, added, stellen, summe }
}

/**
 * Wie viele Stände fehlen in current gegenüber älteren Fassungen (zusammen)? versions: [{ id, at, list }] neueste
 * zuerst. Liefert { fehlend, stellen, list (ergänzt), quellen [{ id, at, summe }], added }.
 */
export function restorePlan(current, versions = []) {
  let list = current
  let fehlend = 0
  let stellen = 0
  const added = Object.fromEntries(QUARTALE.map((q) => [q, 0]))
  const quellen = []
  for (const v of versions) {
    const r = mergeGaps(list, v.list, { herkunft: v.at ? `Fassung vom ${String(v.at).slice(0, 10)}` : 'frühere Fassung' })
    if (!r.summe && !r.stellen) continue
    list = r.list
    fehlend += r.summe
    stellen += r.stellen
    for (const q of QUARTALE) added[q] += r.added[q]
    quellen.push({ id: v.id, at: v.at, summe: r.summe, stellen: r.stellen })
  }
  return { fehlend, stellen, list, quellen, added }
}

/** Ort fürs Gruppieren: ohne Groß/klein, Umlaute, Bindestriche. */
export const ortKey = (s) =>
  String(s || '')
    .toLowerCase()
    .replace(/ß/g, 'ss')
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9]+/g, '')

/**
 * Dateien nach Ort und Jahr gruppieren: [{ key, ort, jahr, dateien [file], doppelt }]. file: { path, list, … }.
 * Doppelt: zwei Dateien mit gleichem Ort und Jahr (zwei Listen „Hallein 2026“ im Werkzeug).
 */
export function groupFiles(files = []) {
  const map = new Map()
  for (const f of files) {
    if (!istListe(f.list)) continue
    const key = `${ortKey(f.list.ort)}|${f.list.jahr}|${ortKey(f.list.bereich || '')}`
    const g = map.get(key) || { key, ort: String(f.list.ort || ''), jahr: String(f.list.jahr || ''), bereich: f.list.bereich || '', dateien: [] }
    g.dateien.push(f)
    map.set(key, g)
  }
  return [...map.values()].map((g) => ({ ...g, doppelt: g.dateien.length > 1 || new Set(g.dateien.map((f) => f.list.id)).size > 1 })).sort((a, b) => b.jahr.localeCompare(a.jahr) || a.ort.localeCompare(b.ort, 'de'))
}

/** Hauptdatei einer Gruppe: die mit den meisten Ständen (bei Gleichstand die zuletzt geänderte). */
export const mainFile = (g) => [...g.dateien].sort((a, b) => listStats(b.list).gesamt - listStats(a.list).gesamt || String(b.modified || '').localeCompare(String(a.modified || '')))[0]

// ---------------------------------------------------------------- Offene Ablesungen

export const GRUENDE = { kein_zutritt: 'Kein Zutritt', nicht_lesbar: 'Zähler nicht ablesbar', nicht_gefunden: 'Zähler nicht gefunden', abriss: 'Abriss / stillgelegt' }
export const OFFEN_ART = { fehlt: 'fehlt – ablesen bzw. eintragen', zurueck: 'kommt mit „Zurückholen“', grund: 'nur Grund, kein Stand' }

/**
 * Offene Ablesungen einer Liste: [{ q, stelle { id, objektNr, anschrift, zaehlerNr, hinweis }, art, grund }].
 * art: 'fehlt' (kein Stand, kein Grund), 'zurueck' (fehlt jetzt, steht aber in einer früheren Fassung bzw. der
 * doppelten Liste: restored = Liste nach dem Zurückholen), 'grund' (statt Stand ein Grund wie „Kein Zutritt“).
 * Zählstellen mit Zustand „Abriss“ zählen nicht; nach einem Quartal mit Grund „Abriss“ auch die späteren nicht.
 */
export function openReadings(list, { restored = null, quartale = QUARTALE, mitGrund = true } = {}) {
  const out = []
  if (!istListe(list)) return out
  for (const s of list.stellen || []) {
    if (!s?.id || s.zustand === 'abriss') continue
    const stelle = { id: s.id, objektNr: s.objektNr || '', anschrift: s.anschrift || '', zaehlerNr: s.zaehlerNr || '', hinweis: s.hinweis || '' }
    for (const q of QUARTALE) {
      const w = list.runden?.[q]?.werte?.[s.id]
      const r = restored?.runden?.[q]?.werte?.[s.id]
      if ((w?.grund || r?.grund) === 'abriss') break
      if (!quartale.includes(q)) continue
      if (hatWert(w)) {
        if (w.grund && mitGrund) out.push({ q, stelle, art: 'grund', grund: GRUENDE[w.grund] || w.grund })
        continue
      }
      out.push({ q, stelle, art: hatWert(r) ? 'zurueck' : 'fehlt', grund: '' })
    }
  }
  return out
}

/** Zusammenfassung je Art: { fehlt, zurueck, grund, gesamt }. */
export const openSummary = (rows = []) => ({ fehlt: rows.filter((r) => r.art === 'fehlt').length, zurueck: rows.filter((r) => r.art === 'zurueck').length, grund: rows.filter((r) => r.art === 'grund').length, gesamt: rows.length })

// ---------------------------------------------------------------- Wächter (Alarm, wenn Stände verschwinden)

/** Stand je Datei: { [path]: { ort, jahr, gesamt } } (nur Listen der Wasserzähler-Ablesung). */
export function watchSnapshot(files = []) {
  const out = {}
  for (const f of files) if (istListe(f.list)) out[f.path] = { ort: String(f.list.ort || ''), jahr: String(f.list.jahr || ''), gesamt: listStats(f.list).gesamt }
  return out
}

/**
 * Was ist seit dem letzten Stand weniger geworden oder verschwunden? prev/now wie watchSnapshot.
 * → [{ path, ort, jahr, vorher, jetzt }] (jetzt 0 und weg: Datei fehlt).
 */
export function watchDrops(prev = {}, now = {}) {
  const out = []
  for (const [path, p] of Object.entries(prev || {})) {
    const n = now[path]
    const jetzt = n ? n.gesamt : 0
    if (jetzt < p.gesamt) out.push({ path, ort: p.ort, jahr: p.jahr, vorher: p.gesamt, jetzt, weg: !n })
  }
  return out.sort((a, b) => b.jahr.localeCompare(a.jahr) || a.ort.localeCompare(b.ort, 'de'))
}

// ---------------------------------------------------------------- Geräte der Ableser (ab Wasserzähler-Ablesung 1.16)

/** Was wartet, als Text: „1 Liste, 3 Fotos“. */
export function wartetText(w = {}) {
  const t = []
  if (w.listen) t.push(w.listen === 1 ? '1 Liste' : `${w.listen} Listen`)
  if (w.fotos) t.push(w.fotos === 1 ? '1 Foto' : `${w.fotos} Fotos`)
  if (w.pdf) t.push(w.pdf === 1 ? '1 PDF' : `${w.pdf} PDFs`)
  return t.join(', ')
}

/**
 * Hinweise zu den Geräten (Stammdaten/Geraete/*.json): Auf einem Gerät liegt seit mehr als `stunden` Stunden etwas,
 * das nicht in SharePoint ist (bei einem Fehler wie fehlenden Schreibrechten sofort). → [{ geraet, wer, art, text, fehler, seit }]
 */
export function deviceAlerts(devices = [], now = Date.now(), { stunden = 2, erledigt = {} } = {}) {
  const out = []
  for (const d of devices) {
    if (d?.art !== 'wasserzaehler-geraet') continue
    const w = d.wartet || {}
    if (!(w.listen || w.fotos || w.pdf)) continue
    // im Büro als erledigt vermerkt (gilt für genau diese Meldung; eine neue Meldung des Geräts zählt wieder)
    if (erledigt[d.geraet] && erledigt[d.geraet] === d.zeit) continue
    const seit = d.seit || d.zeit || ''
    const alt = seit ? now - new Date(seit).getTime() : 0
    // ohne Fehler erst, wenn das Gerät selbst schon 10 Minuten wartete, als es meldete (1.16 meldete auch kurze Zustände
    // beim Ablesen, die gleich danach oben waren)
    const gemeldetNach = seit && d.zeit ? new Date(d.zeit).getTime() - new Date(seit).getTime() : 0
    const auth = d.fehlerStatus === 403 || d.fehlerStatus === 401
    if (!(auth || (alt > stunden * 3600e3 && gemeldetNach >= 10 * 60e3))) continue
    out.push({ geraet: d.geraet, wer: d.wer || 'unbekannt', art: `${d.art2 || 'Gerät'}${d.inApp ? ' (App)' : ''}`, text: wartetText(w), fehler: d.fehlerStatus === 403 ? 'keine Schreibrechte (Access denied)' : d.fehlerStatus === 401 ? 'Anmeldung abgelaufen' : d.fehler || '', seit, zeit: d.zeit || '' })
  }
  return out
}
