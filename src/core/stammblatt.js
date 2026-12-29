// Objekt-Stammdatenblatt (wie in der Reinigung üblich): beim Anlegen jedes Objekts, egal welcher Art, ausgefüllt –
// Auftraggeber, Objektart und Flächen, Reinigungszeiten, Putzraum, Müllraum, Parken, Hygiene und Sicherheit. Die
// Ansprechpartner stehen am Objekt (contacts, core/objekt-arten.js) und gehören dazu. Reine Funktionen
// (test/stammblatt.test.js); Dialog: ui/views/objektordner.js (Objektakte), PDF: export/stammblatt-pdf.js.
//
// Am Objekt (objekte/objekte.json): sheet: { Feld: Wert, …, updatedAt, updatedBy }

export const OBJECT_TYPES = ['Büro', 'Wohnanlage', 'Ordination, Praxis', 'Schule, Kindergarten', 'Geschäft', 'Industrie, Lager', 'Hotel, Gastronomie', 'Öffentliches Gebäude', 'Sonstiges']

/** Felder in Gruppen: [Gruppe, [[Schlüssel, Bezeichnung, Art, Platzhalter]]]; Art: text | area | number | date | select | yesno */
export const SHEET_GROUPS = [
  [
    'Auftraggeber',
    [
      ['kunde', 'Auftraggeber (Kunde)', 'text', 'Firma oder Eigentümergemeinschaft'],
      ['hausverwaltung', 'Hausverwaltung', 'text', ''],
      ['rechnung', 'Rechnungsadresse', 'area', ''],
      ['beginn', 'Beginn der Betreuung', 'date', ''],
      ['auftrag', 'Auftrags- oder Vertragsnummer', 'text', ''],
    ],
  ],
  [
    'Objekt',
    [
      ['objektart', 'Objektart', 'select', ''],
      ['flaeche', 'Reinigungsfläche (m²)', 'number', ''],
      ['geschosse', 'Geschoße', 'number', ''],
      ['stiegen', 'Stiegen', 'number', ''],
      ['einheiten', 'Wohnungen, Einheiten', 'number', ''],
      ['lift', 'Lift', 'yesno', ''],
      ['boeden', 'Bodenbeläge', 'text', 'z. B. Fliesen, Parkett, Teppich, Linoleum'],
      ['sanitaer', 'Sanitärräume (Anzahl WC)', 'number', ''],
    ],
  ],
  [
    'Vor Ort',
    [
      ['zeiten', 'Reinigung möglich', 'text', 'z. B. Mo–Fr ab 18 Uhr, nicht während der Öffnungszeiten'],
      ['putzraum', 'Putzraum, Wasser, Ausguss', 'text', 'z. B. Keller, Raum 0.12'],
      ['material', 'Reinigungsmittel und Material', 'text', 'z. B. von uns, Hygienepapier vom Kunden'],
      ['muellraum', 'Müllraum, Tonnen', 'text', ''],
      ['parken', 'Parken, Zufahrt', 'text', ''],
      ['alarm', 'Alarmanlage', 'yesno', ''],
    ],
  ],
  [
    'Hinweise',
    [
      ['hygiene', 'Hygiene (z. B. Farbsystem, Desinfektion)', 'area', ''],
      ['sicherheit', 'Sicherheit (Gefahren, Schutzausrüstung)', 'area', ''],
      ['besonderheiten', 'Besonderheiten', 'area', ''],
    ],
  ],
]
export const SHEET_FIELDS = SHEET_GROUPS.flatMap(([, f]) => f)
/** Was für ein vollständiges Blatt da sein muss (dazu mindestens ein Ansprechpartner). */
export const REQUIRED = ['kunde', 'objektart', 'zeiten']

const text = (v) => String(v ?? '').trim()
const SECRET = /\b(pin|code|passwort|kennwort|password|alarmcode)\b\s*[:=]?\s*\d{3,}|\b\d{4,6}\s*#/i

/** Eingaben bereinigt: nur bekannte Felder, Zahlen als Zahl, ja/nein als true/false, leere weg. */
export function cleanSheet(input = {}) {
  const out = {}
  for (const [k, , kind] of SHEET_FIELDS) {
    const v = input[k]
    if (kind === 'yesno') {
      if (v === true || v === 'ja') out[k] = true
      else if (v === false || v === 'nein') out[k] = false
    } else if (kind === 'number') {
      const n = Number(String(v ?? '').replace(',', '.'))
      if (text(v) && Number.isFinite(n) && n >= 0) out[k] = Math.round(n * 10) / 10
    } else if (kind === 'date') {
      if (/^\d{4}-\d{2}-\d{2}$/.test(text(v))) out[k] = text(v)
    } else if (kind === 'select') {
      if (OBJECT_TYPES.includes(text(v))) out[k] = text(v)
    } else if (text(v)) out[k] = text(v).slice(0, kind === 'area' ? 1000 : 200)
  }
  return out
}

/** Prüft vor dem Speichern: Fehlertext oder ''. */
export function sheetProblem(sheet = {}) {
  for (const [k, label] of SHEET_FIELDS) if (typeof sheet[k] === 'string' && SECRET.test(sheet[k])) return `„${label}“: Bitte keine Codes, PINs oder Passwörter eintragen – das Blatt sehen alle mit Zugriff auf das Objekt.`
  return ''
}

/** Vollständigkeit: { done, total, missing: [Bezeichnungen] } – Pflichtfelder und ein Ansprechpartner. */
export function sheetStatus(object = {}) {
  const s = object.sheet || {}
  const checks = REQUIRED.map((k) => [SHEET_FIELDS.find((f) => f[0] === k)[1], s[k] !== undefined && s[k] !== ''])
  checks.unshift(['Ansprechpartner', (object.contacts || []).some((c) => text(c.name)) || !!text(object.contact)])
  return { done: checks.filter(([, ok]) => ok).length, total: checks.length, missing: checks.filter(([, ok]) => !ok).map(([l]) => l) }
}

/** Wert für Anzeige und PDF: ja/nein, Zahlen mit Komma, Datum TT.MM.JJJJ. */
export function valueText(key, value) {
  if (value === undefined || value === null || value === '') return ''
  const kind = SHEET_FIELDS.find((f) => f[0] === key)?.[2]
  if (kind === 'yesno') return value ? 'ja' : 'nein'
  if (kind === 'number') return String(value).replace('.', ',')
  if (kind === 'date') return value.split('-').reverse().join('.')
  return String(value)
}

/** Zeilen fürs Blatt: [{ group, rows: [[Bezeichnung, Text]] }] (nur ausgefüllte). */
export function sheetRows(sheet = {}) {
  return SHEET_GROUPS.map(([group, fields]) => ({ group, rows: fields.map(([k, label]) => [label, valueText(k, sheet[k])]).filter(([, v]) => v) })).filter((g) => g.rows.length)
}
