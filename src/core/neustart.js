// Neu beginnen (nur Vollzugriff, Verwaltung → „Neu beginnen“): die Daten aus der Testphase zurücksetzen und mit einem
// sauberen Stand starten. Was bleibt, wählt man je Bereich; fest bleiben die Wasserzähler (eigener Ordner der
// Wasserzähler-Ablesung, den die App hier nie anfasst; Zählerstände in Nachhaltigkeit) und die Einstellungen
// (Firma, Absender, Nummernkreise, Regeln, Vorlagen). Vorgabe: Stammdaten, die man selbst eingespielt hat (Mitarbeitende,
// Objekte, Kunden, Fahrzeuge, Geräte, Liegeplätze), bleiben; Bewegungsdaten (Pläne, Zeiten, Belege, Reklamationen …)
// werden geleert. Aus der Altsoftware übernommene Belege bleiben immer, an Kunden versendete Rechnungen auf Wunsch.
// PDFs und Fotos bleiben in SharePoint liegen.
//
// Reine Funktionen (test/neustart.test.js): neuZuLesen (welche Dateien vorher gelesen werden), neuPlan (was je Datei
// geschrieben bzw. gelöscht wird, Zahlen je Bereich), neuBestaetigt (getippte Bestätigung), neuBereit (Sicherung von
// heute). Oberfläche: ui/views/neustart.js (Kürzel neu-).

export const NEU_WORT = 'neu beginnen'

/**
 * Bereiche in der Reihenfolge der Anzeige. fest: bleibt immer (nicht abwählbar); behalten: Vorgabe.
 */
export const NEU_BEREICHE = [
  { id: 'zaehler', label: 'Wasserzähler und Zählerstände', text: 'Ablesungen der Wasserzähler-App (eigener Ordner in SharePoint, wird hier nie verändert) und die Zählerstände in Nachhaltigkeit', fest: true },
  { id: 'einstellungen', label: 'Einstellungen und Vorlagen', text: 'Firma, Absender, Bank, Nummernkreise, Prüfregeln, Feiertage, Lohnarten, Zulagen, Vorlagen, Automatisierungen, Berichte per E-Mail', fest: true },
  { id: 'mitarbeitende', label: 'Mitarbeitende', text: 'Personen mit Stundenlohn, Lohngruppe und Qualifikationen', behalten: true },
  { id: 'objekte', label: 'Objekte und Leistungen', text: 'Objekte, Leistungen je Objekt, Kalkulation, Schlüssel, Objektordner, Messobjekte der Qualität', behalten: true },
  { id: 'kunden', label: 'Kunden, Lieferanten, Artikel, Verträge', text: 'Kunden und Artikel der Fakturierung, Verträge, Daueraufträge, Lieferanten, Subunternehmer, Links im Kundenbereich', behalten: true },
  { id: 'inventar', label: 'Fahrzeuge, Geräte, Anlagen, Material', text: 'Fahrzeuge mit Werkstätten, Geräte & Maschinen, Anlagen mit Prüffristen, Material-Artikel und Lager', behalten: true },
  { id: 'matten', label: 'Matten: Liegeplätze, Gebiete, Stammtouren', text: 'Liegeplätze je Kunde und Objekt, Gebiete und feste Touren', behalten: true },
  { id: 'arbeitsschutz', label: 'Arbeitsschutz', text: 'Betriebsanweisungen und Evaluierung', behalten: true },
  { id: 'protokoll', label: 'Änderungsprotokoll', text: 'Wer hat wann was geändert (Fakturierung, Lohn, Stammdaten, Einkauf)', behalten: true },
  { id: 'plaene', label: 'Wochenpläne und Zeiterfassung', text: 'Einteilungen, veröffentlichte Wochen, Zeiterfassung, Winterdienst-Protokoll, Checklisten, Wunschzeiten', behalten: false },
  { id: 'abwesenheiten', label: 'Urlaub und Krankenstände', text: 'Alle eingetragenen Abwesenheiten', behalten: false },
  { id: 'lohn', label: 'Monatsabschlüsse und Lohnvorschüsse', text: 'Abgeschlossene Lohnmonate und Vorschüsse mit Raten', behalten: false },
  { id: 'belege', label: 'Rechnungen, Angebote, Eingangsrechnungen, Kasse', text: 'Eigene Angebote, Rechnungen mit Zahlungen, Serienbriefe, Eingangsrechnungen, SEPA-Läufe, Kassenbuch; aus der Altsoftware übernommene Belege bleiben', behalten: false },
  { id: 'lager', label: 'Lagerbewegungen und Bestellungen', text: 'Zu- und Abgänge, Bestellungen, Anforderungen vom Handy', behalten: false },
  { id: 'fahrten', label: 'Fahrtenbuch', text: 'Fahrten je Fahrzeug und Jahr', behalten: false },
  { id: 'matteneinsaetze', label: 'Matten: Einsätze, Touren, Bestand', text: 'Einsätze je Jahr, gefahrene Touren mit Bestätigungen, Bestand und Wäscherei', behalten: false },
  { id: 'qualitaet', label: 'Reklamationen, Qualität, Regie, Schäden', text: 'Reklamationen, Messungen, Regieberichte, Vermerke zum Leistungsnachweis, Schadensfälle, ausgefüllte Formulare, Umfragen', behalten: false },
  { id: 'vertrieb', label: 'Vertrieb und Termine', text: 'Anfragen, Besichtigungen, Ausschreibungen, Empfehlungen, Termine, Zusatzleistungen', behalten: false },
  { id: 'personal', label: 'Personalakte, Bewerbungen, Unterweisungen', text: 'Vermerke und Gespräche, Bewerbungen, Eintritts-Checklisten, erledigte Unterweisungen und Schulungen', behalten: false },
  { id: 'kommunikation', label: 'Chat, Aufgaben, Mitteilungen, Posteingang', text: 'Nachrichten, interne Aufgaben, Mitteilungen mit Lesebestätigungen, erkannte E-Mails, Entscheidungen zu Vorschlägen', behalten: false },
]
const BEREICH = Object.fromEntries(NEU_BEREICHE.map((b) => [b.id, b]))
export const neuFest = () => NEU_BEREICHE.filter((b) => b.fest).map((b) => b.id)
/** Vorgabe: was bleibt (feste Bereiche und die mit behalten). */
export const neuVorgabe = () => new Set(NEU_BEREICHE.filter((b) => b.fest || b.behalten).map((b) => b.id))

/**
 * Dateien mit Feldern aus verschiedenen Bereichen: Pfad → { '*': Bereich aller übrigen Felder, Feld: Bereich }.
 * settings ist immer „einstellungen“ (in material/material.json stehen darin auch die Zählerstände). Leere Inhalte
 * wie MODULE_DOCS (storage/data-service.js); test/neustart.test.js prüft, dass jede Datei dort hier vorkommt.
 */
export const NEU_DATEIEN = {
  'daten/stammdaten.json': { '*': 'einstellungen', employees: 'mitarbeitende', skills: 'mitarbeitende', tasks: 'objekte', objects: 'objekte' },
  'objekte/objekte.json': { '*': 'objekte' },
  'personal/abwesenheiten.json': { '*': 'abwesenheiten' },
  'daten/abwesend.json': { '*': 'abwesenheiten' },
  'lohn/zeitkonto.json': { '*': 'einstellungen', weeks: 'plaene', payroll: 'lohn', advances: 'lohn', pay: 'mitarbeitende' },
  'fahrzeuge/fahrzeuge.json': { '*': 'inventar' },
  'reklamationen/reklamationen.json': { '*': 'qualitaet' },
  'kalkulation/kalkulation.json': { '*': 'objekte' },
  'material/material.json': { '*': 'inventar', moves: 'lager', orders: 'lager', requests: 'lager' },
  'schluessel/schluessel.json': { '*': 'objekte' },
  'nachweise/versand.json': { '*': 'qualitaet' },
  'unterweisungen/unterweisungen.json': { '*': 'personal', types: 'einstellungen' },
  'anlagen/anlagen.json': { '*': 'inventar', types: 'einstellungen' },
  'geraete/geraete.json': { '*': 'inventar', types: 'einstellungen' },
  'regie/regie.json': { '*': 'qualitaet' },
  'qualitaet/qualitaet.json': { '*': 'qualitaet', objects: 'objekte' },
  'mitarbeiterakte/akte.json': { '*': 'personal' },
  'arbeitsschutz/arbeitsschutz.json': { '*': 'arbeitsschutz' },
  'zufriedenheit/zufriedenheit.json': { '*': 'qualitaet', links: 'kunden' },
  'termine/termine.json': { '*': 'vertrieb' },
  'fakturierung/fakturierung.json': { '*': 'kunden', documents: 'belege', letters: 'belege', priceRuns: 'belege', textBlocks: 'einstellungen', paymentTerms: 'einstellungen', indexValues: 'einstellungen' },
  'vertrieb/vertrieb.json': { '*': 'vertrieb' },
  'einkauf/einkauf.json': { '*': 'belege', suppliers: 'kunden' },
  'einkauf/kassenbuch.json': { '*': 'belege' },
  'assistenz/entscheidungen.json': { '*': 'kommunikation', automations: 'einstellungen' },
  'berichte/abos.json': { '*': 'einstellungen' },
  'kundenbereich/kundenbereich.json': { '*': 'kunden' },
  'zusatzleistungen/zusatzleistungen.json': { '*': 'vertrieb' },
  'bewerbung/bewerbung.json': { '*': 'personal' },
  'eintritt/eintritt.json': { '*': 'personal', templates: 'einstellungen' },
  'matten/matten.json': { '*': 'matten' },
  'matten/bestand.json': { '*': 'matteneinsaetze' },
  'mitteilungen/mitteilungen.json': { '*': 'kommunikation' },
  'aufgaben/aufgaben.json': { '*': 'kommunikation' },
  'mitteilungen/konten/postfach.json': { '*': 'kommunikation' },
  'mitteilungen/bestaetigungen/bestaetigungen.json': { '*': 'kommunikation' },
  'posteingang/posteingang.json': { '*': 'kommunikation' },
  'formulare/formulare.json': { '*': 'qualitaet', templates: 'einstellungen' },
  'objektordner/objektordner.json': { '*': 'objekte' },
  'schaeden/schaeden.json': { '*': 'qualitaet' },
  'subunternehmer/subunternehmer.json': { '*': 'kunden' },
  'chat/chat.json': { '*': 'kommunikation' },
}

/** Ganze Dateien, die beim Zurücksetzen gelöscht werden: [Bereich, Test des Pfads]. */
const NEU_ORDNER = [
  ['plaene', (p) => /^(daten\/)?plaene\/.+\.json$/i.test(p)],
  ['matteneinsaetze', (p) => /^matten\/einsaetze-\d{4}\.json$/i.test(p) || /^matten\/touren\/.+\.json$/i.test(p)],
  ['fahrten', (p) => /^fahrzeuge\/fahrtenbuch\/\d{4}\.json$/i.test(p)],
  ['protokoll', (p) => /^(fakturierung|lohn|daten|einkauf)\/aenderungen\/\d{4}\.json$/i.test(p)],
]

/** Leerer Wert eines Felds, wenn der Bereich zurückgesetzt wird (Zahlen und Texte wie schema bleiben). */
const KEEP = Symbol('keep')
function leer(value) {
  if (Array.isArray(value)) return []
  if (value && typeof value === 'object') return {}
  return KEEP
}

/** Einträge eines Felds (Liste: Länge, Zuordnung: Schlüssel). */
const anzahl = (value) => (Array.isArray(value) ? value.length : value && typeof value === 'object' ? Object.keys(value).length : 0)
// Felder, die nur Zusatz zu anderen sind (Lohn je Person, Qualifikationen, Kurzliste der Abwesenheiten): nicht mitzählen
const ZUSATZ = new Set(['daten/stammdaten.json|skills', 'lohn/zeitkonto.json|pay', 'daten/abwesend.json|absent'])

/**
 * Einträge, die beim Zurücksetzen eines Felds trotzdem bleiben: übernommene Altbelege (imported); an Kunden versendete
 * Rechnungen mit Nummer, wenn versendete behalten (Aufbewahrungspflicht).
 */
function bleibt(path, field, x, opt) {
  if (path === 'fakturierung/fakturierung.json' && field === 'documents') return !!x?.imported || (opt.versendete !== false && !!x?.number && (x.sent || []).length > 0)
  if (path === 'einkauf/kassenbuch.json' && field === 'entries') return !!x?.imported
  return false
}

/** Bereich eines Felds einer Datei (settings immer Einstellungen). */
function bereichVon(spec, field) {
  if (field === 'settings') return 'einstellungen'
  return spec[field] || spec['*']
}

const clean = (p) => String(p || '').replace(/\\/g, '/').replace(/^\/+/, '')

/** Bereich einer ganzen Datei, die gelöscht wird, sonst ''. */
export function neuOrdnerBereich(path) {
  const p = clean(path)
  return NEU_ORDNER.find(([, test]) => test(p))?.[0] || ''
}

/** JSON-Dateien aus der Liste, deren Inhalt vor dem Plan gelesen werden muss (Felder aus mehreren Bereichen). */
export function neuZuLesen(dateien = []) {
  return dateien.map((f) => clean(f.path)).filter((p) => NEU_DATEIEN[p])
}

/**
 * Plan.
 *  dateien:   [{ path, size }] alle Dateien im App-Ordner (Pfade ab dem App-Ordner; _Sicherung/ wird übergangen)
 *  docs:      { Pfad: { doc, etag } } gelesene Dateien (neuZuLesen); fehlt eine, bleibt sie unverändert
 *  behalten:  Bereiche, die bleiben (feste kommen immer dazu)
 *  optionen:  { versendete: true } versendete Rechnungen mit Nummer behalten
 *  vermerk:   wird in daten/stammdaten.json unter settings.neustart gespeichert ({ at, by, … })
 * → { schreiben: [{ path, doc, etag, bereiche, eintraege }], loeschen: [{ path, bereich }],
 *     bereiche: { id: { eintraege, dateien } } (Inhalt je Bereich, unabhängig von der Wahl),
 *     weg: { eintraege, dateien } (was beim Ausführen verschwindet), bleibenBelege, anhaenge, unbekannt: [Pfade] }
 */
export function neuPlan({ dateien = [], docs = {}, behalten = neuVorgabe(), optionen = {}, vermerk = null } = {}) {
  const keep = new Set([...behalten, ...neuFest()])
  const bereiche = Object.fromEntries(NEU_BEREICHE.map((b) => [b.id, { eintraege: 0, dateien: 0 }]))
  const schreiben = []
  const loeschen = []
  const unbekannt = []
  const weg = { eintraege: 0, dateien: 0 }
  let anhaenge = 0
  let bleibenBelege = 0
  const seen = new Set()
  for (const f of dateien) {
    const path = clean(f.path)
    if (!path || seen.has(path) || path === '_Sicherung' || path.startsWith('_Sicherung/')) continue
    seen.add(path)
    if (!/\.json$/i.test(path)) {
      anhaenge++
      continue
    }
    const ordner = neuOrdnerBereich(path)
    if (ordner) {
      bereiche[ordner].dateien++
      if (!keep.has(ordner)) {
        loeschen.push({ path, bereich: ordner })
        weg.dateien++
      }
      continue
    }
    const spec = NEU_DATEIEN[path]
    if (!spec) {
      unbekannt.push(path)
      continue
    }
    const got = docs[path]
    if (!got?.doc || typeof got.doc !== 'object') continue
    const doc = got.doc
    const next = { ...doc }
    const touched = new Set()
    let eintraege = 0
    for (const [field, value] of Object.entries(doc)) {
      const b = bereichVon(spec, field)
      const n = anzahl(value)
      if (!BEREICH[b]) continue
      const zaehlt = ZUSATZ.has(`${path}|${field}`) ? 0 : 1
      bereiche[b].eintraege += n * zaehlt
      if (keep.has(b) || !n) continue
      if (Array.isArray(value)) {
        const rest = value.filter((x) => bleibt(path, field, x, optionen))
        bleibenBelege += rest.length
        if (rest.length === n) continue
        next[field] = rest
        eintraege += (n - rest.length) * zaehlt
      } else {
        const empty = leer(value)
        if (empty === KEEP) continue
        next[field] = empty
        eintraege += n * zaehlt
      }
      touched.add(b)
    }
    if (path === 'daten/stammdaten.json' && vermerk) {
      next.settings = { ...(doc.settings || {}), neustart: vermerk }
      touched.add('einstellungen')
    }
    if (!touched.size) continue
    schreiben.push({ path, doc: next, etag: got.etag ?? null, bereiche: [...touched], eintraege })
    weg.eintraege += eintraege
  }
  // Stammdaten zuletzt (mit dem Vermerk): steht der Vermerk, ist alles andere schon geschrieben
  schreiben.sort((a, b) => (a.path === 'daten/stammdaten.json') - (b.path === 'daten/stammdaten.json') || a.path.localeCompare(b.path))
  loeschen.sort((a, b) => a.path.localeCompare(b.path))
  return { schreiben, loeschen, bereiche, weg, bleibenBelege, anhaenge, unbekannt: unbekannt.sort() }
}

/** Getippte Bestätigung: „neu beginnen“ (Groß-/Kleinschreibung und Leerzeichen egal). */
export const neuBestaetigt = (text) => String(text || '').trim().toLowerCase().replace(/\s+/g, ' ') === NEU_WORT

/**
 * Darf es losgehen? Nur mit einer Sicherung von heute (settings.sicherung.datum) ohne Fehler, sonst mit Grund.
 * → { ok, grund }
 */
export function neuBereit(sicherung = {}, today) {
  if (!sicherung?.datum) return { ok: false, grund: 'Es gibt noch keine Datensicherung. Bitte zuerst unter „Datensicherung“ eine herunterladen.' }
  if (sicherung.datum !== today) return { ok: false, grund: 'Die letzte Datensicherung ist nicht von heute. Bitte zuerst unter „Datensicherung“ eine neue herunterladen.' }
  if (sicherung.fehler > 0) return { ok: false, grund: `Die Sicherung von heute hat ${sicherung.fehler} nicht lesbare Dateien. Bitte die Sicherung wiederholen.` }
  return { ok: true, grund: '' }
}

/** Kurztext für Protokoll und Bericht: „Pläne, Belege, …“ */
export const neuBereichsText = (ids = []) => ids.map((id) => BEREICH[id]?.label || id).join(', ')
