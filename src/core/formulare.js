// Formulare & Protokolle (Objektservice → Formulare, Kürzel frm-): eigene Checklisten, Abnahme- und Kontrollprotokolle
// ohne Programmieren. Eine Vorlage hat Felder (Überschrift, Text, Zahl, Ja/Nein, Auswahl, Datum, Bewertung 1–5, Foto,
// Unterschrift); ausgefüllt wird sie je Objekt am Handy oder im Büro, mit Fotos und Unterschrift, als PDF. Änderungen an
// einer Vorlage ändern ausgefüllte Formulare nicht (jedes trägt die Felder seiner Fassung). Reine Funktionen
// (test/formulare.test.js); Oberfläche: ui/views/formulare.js, PDF: export/formular-pdf.js.
//
// formulare/formulare.json:
//   templates [{ id, name, kind, description, fields [{ id, type, label, required, options[], unit, hint }], objectIds[],
//                active, version, createdAt/By, updatedAt/By }]
//   entries   [{ id, templateId, version, name, kind, fields (Kopie der Felder), objectId, date, values { feldId: Wert },
//                photos { feldId: [Datei] }, signatures { feldId: { name, svg } }, status ('entwurf' | 'abgeschlossen'),
//                score { ok, total, pct } | null, note, createdAt/By, closedAt/By }]

export const FIELD_TYPES = {
  abschnitt: 'Überschrift',
  text: 'Text (eine Zeile)',
  langtext: 'Text (mehrere Zeilen)',
  zahl: 'Zahl',
  janein: 'Ja / Nein (in Ordnung?)',
  auswahl: 'Auswahl',
  datum: 'Datum',
  bewertung: 'Bewertung 1–5',
  foto: 'Foto',
  unterschrift: 'Unterschrift',
}
export const KINDS = { checkliste: 'Checkliste', abnahme: 'Abnahmeprotokoll', kontrolle: 'Kontrollformular', uebergabe: 'Übergabeprotokoll', sonstiges: 'Sonstiges' }
const VALUE_TYPES = new Set(['text', 'langtext', 'zahl', 'janein', 'auswahl', 'datum', 'bewertung'])

const text = (v) => String(v ?? '').trim()
const isDate = (v) => /^\d{4}-\d{2}-\d{2}$/.test(String(v || ''))

/** Vorlagen zum Start (allgemein, ohne Daten von Personen). */
export const PRESETS = [
  {
    name: 'Abnahmeprotokoll Grundreinigung',
    kind: 'abnahme',
    description: 'Abnahme nach einer Grund- oder Sonderreinigung gemeinsam mit dem Kunden.',
    fields: [
      { type: 'abschnitt', label: 'Leistung' },
      { type: 'text', label: 'Bereich bzw. Räume', required: true },
      { type: 'janein', label: 'Böden gereinigt und trocken' },
      { type: 'janein', label: 'Sanitärbereiche gereinigt' },
      { type: 'janein', label: 'Glasflächen streifenfrei' },
      { type: 'janein', label: 'Möbel wieder an ihrem Platz' },
      { type: 'langtext', label: 'Mängel bzw. Nacharbeit' },
      { type: 'foto', label: 'Fotos' },
      { type: 'abschnitt', label: 'Abnahme' },
      { type: 'text', label: 'Name des Kunden', required: true },
      { type: 'unterschrift', label: 'Unterschrift Kunde', required: true },
    ],
  },
  {
    name: 'Objektkontrolle Unterhaltsreinigung',
    kind: 'kontrolle',
    description: 'Rundgang der Objektleitung mit Bewertung je Bereich.',
    fields: [
      { type: 'bewertung', label: 'Eingang und Foyer' },
      { type: 'bewertung', label: 'Büros' },
      { type: 'bewertung', label: 'Sanitär' },
      { type: 'bewertung', label: 'Küche' },
      { type: 'janein', label: 'Reinigungsraum ordentlich' },
      { type: 'janein', label: 'Material ausreichend' },
      { type: 'langtext', label: 'Bemerkungen' },
      { type: 'foto', label: 'Fotos' },
    ],
  },
  {
    name: 'Übergabe Objekt (Schlüssel und Zugang)',
    kind: 'uebergabe',
    description: 'Übergabe beim Start eines Objekts: Schlüssel, Alarmanlage, Ansprechpartner.',
    fields: [
      { type: 'zahl', label: 'Anzahl Schlüssel', unit: 'Stück', required: true },
      { type: 'janein', label: 'Alarmanlage erklärt' },
      { type: 'text', label: 'Ansprechperson vor Ort' },
      { type: 'datum', label: 'Erster Reinigungstag' },
      { type: 'unterschrift', label: 'Unterschrift Übergabe', required: true },
    ],
  },
]

/** Feld bereinigen (Kennung bleibt bzw. wird vergeben). */
export function normalizeField(f = {}, newId = () => `f${Math.random().toString(36).slice(2, 8)}`) {
  const type = FIELD_TYPES[f.type] ? f.type : 'text'
  return {
    id: text(f.id) || newId(),
    type,
    label: text(f.label),
    ...(type !== 'abschnitt' && f.required ? { required: true } : {}),
    ...(type === 'auswahl' ? { options: [...new Set((Array.isArray(f.options) ? f.options : String(f.options || '').split(/\n|;/)).map(text).filter(Boolean))].slice(0, 30) } : {}),
    ...(type === 'zahl' && text(f.unit) ? { unit: text(f.unit).slice(0, 20) } : {}),
    ...(text(f.hint) ? { hint: text(f.hint).slice(0, 200) } : {}),
  }
}

/** Vorlage prüfen: '' oder Hinweis. */
export function templateProblem(t = {}) {
  if (!text(t.name)) return 'Bitte der Vorlage einen Namen geben.'
  const fields = t.fields || []
  if (!fields.some((f) => f.type !== 'abschnitt')) return 'Die Vorlage braucht mindestens ein Feld zum Ausfüllen.'
  const empty = fields.find((f) => !text(f.label))
  if (empty) return 'Jedes Feld braucht eine Bezeichnung.'
  const choice = fields.find((f) => f.type === 'auswahl' && (f.options || []).length < 2)
  if (choice) return `„${choice.label}“: Bitte mindestens zwei Auswahlmöglichkeiten angeben (je Zeile eine).`
  if (fields.length > 80) return 'Höchstens 80 Felder je Vorlage.'
  return ''
}

/** Neue Vorlage (aus Feldern bzw. einer Vorgabe). */
export function newTemplate(fields = {}, { id, now = new Date().toISOString(), by = '', newId } = {}) {
  return {
    id,
    name: text(fields.name),
    kind: KINDS[fields.kind] ? fields.kind : 'checkliste',
    description: text(fields.description),
    fields: (fields.fields || []).map((f) => normalizeField(f, newId)),
    objectIds: Array.isArray(fields.objectIds) ? fields.objectIds : [],
    active: fields.active !== false,
    version: 1,
    createdAt: now,
    createdBy: by,
  }
}

/** Vorlage speichern: bei geänderten Feldern steigt die Fassung. */
export function saveTemplate(old, next, { now = new Date().toISOString(), by = '' } = {}) {
  const changed = !old || JSON.stringify(old.fields) !== JSON.stringify(next.fields)
  return { ...next, version: old ? (old.version || 1) + (changed ? 1 : 0) : 1, updatedAt: now, updatedBy: by }
}

/** Vorlagen für ein Objekt (ohne Auswahl: für alle). */
export const templatesFor = (templates = [], objectId = '') => templates.filter((t) => t.active !== false && (!(t.objectIds || []).length || (t.objectIds || []).includes(objectId)))

/** Neues Formular aus einer Vorlage (Felder werden kopiert). */
export function newEntry(t, { id, objectId = '', date, now = new Date().toISOString(), by = '' }) {
  return { id, templateId: t.id, version: t.version || 1, name: t.name, kind: t.kind, fields: t.fields.map((f) => ({ ...f })), objectId, date, values: {}, photos: {}, signatures: {}, status: 'entwurf', score: null, note: '', createdAt: now, createdBy: by }
}

/** Wert eines Felds bereinigen. */
export function cleanValue(f, v) {
  if (v === undefined || v === null || v === '') return undefined
  if (f.type === 'zahl') {
    const n = Number(String(v).replace(/\s/g, '').replace(',', '.'))
    return Number.isFinite(n) ? n : undefined
  }
  if (f.type === 'janein') return v === true || v === 'ja' ? 'ja' : v === false || v === 'nein' ? 'nein' : v === 'na' ? 'na' : undefined
  if (f.type === 'bewertung') {
    const n = Math.round(Number(v))
    return n >= 1 && n <= 5 ? n : undefined
  }
  if (f.type === 'datum') return isDate(v) ? v : undefined
  if (f.type === 'auswahl') return (f.options || []).includes(v) ? v : undefined
  return text(v).slice(0, f.type === 'langtext' ? 4000 : 300) || undefined
}

/** Was fehlt zum Abschließen: [Bezeichnung der Pflichtfelder ohne Wert]. */
export function missingRequired(entry) {
  return (entry.fields || [])
    .filter((f) => f.required)
    .filter((f) => {
      if (f.type === 'foto') return !(entry.photos?.[f.id] || []).length
      if (f.type === 'unterschrift') return !entry.signatures?.[f.id]?.svg
      return entry.values?.[f.id] === undefined || entry.values?.[f.id] === ''
    })
    .map((f) => f.label)
}

/**
 * Ergebnis: Ja/Nein zählt „ja“ als in Ordnung (keine Angabe bzw. „entfällt“ zählt nicht), Bewertung 4–5 als in Ordnung;
 * { ok, total, pct, avg (Bewertungen) } oder null ohne bewertbare Felder.
 */
export function scoreOf(entry) {
  let ok = 0
  let total = 0
  const rates = []
  for (const f of entry.fields || []) {
    const v = entry.values?.[f.id]
    if (f.type === 'janein' && (v === 'ja' || v === 'nein')) {
      total++
      if (v === 'ja') ok++
    }
    if (f.type === 'bewertung' && Number(v) >= 1) {
      total++
      rates.push(Number(v))
      if (Number(v) >= 4) ok++
    }
  }
  if (!total) return null
  return { ok, total, pct: Math.round((ok / total) * 100), avg: rates.length ? Math.round((rates.reduce((s, x) => s + x, 0) / rates.length) * 10) / 10 : null }
}

/** Abschließen: Pflichtfelder vollständig → abgeschlossen mit Ergebnis; sonst { problem }. */
export function closeEntry(entry, { now = new Date().toISOString(), by = '' } = {}) {
  const miss = missingRequired(entry)
  if (miss.length) return { problem: `Noch auszufüllen: ${miss.join(', ')}.` }
  return { entry: { ...entry, status: 'abgeschlossen', score: scoreOf(entry), closedAt: now, closedBy: by } }
}

/** Mängel (Ja/Nein mit „nein“, Bewertung 1–2) für Folgeschritte (Reklamation, Aufgabe). */
export const defects = (entry) =>
  (entry.fields || []).filter((f) => (f.type === 'janein' && entry.values?.[f.id] === 'nein') || (f.type === 'bewertung' && Number(entry.values?.[f.id]) > 0 && Number(entry.values?.[f.id]) <= 2)).map((f) => f.label)

/** Anzeige eines Werts. */
export function valueText(f, v) {
  if (v === undefined || v === null || v === '') return '–'
  if (f.type === 'janein') return v === 'ja' ? 'Ja' : v === 'nein' ? 'Nein' : 'entfällt'
  if (f.type === 'bewertung') return `${v} von 5`
  if (f.type === 'zahl') return `${String(v).replace('.', ',')}${f.unit ? ` ${f.unit}` : ''}`
  if (f.type === 'datum') return `${Number(v.slice(8, 10))}.${Number(v.slice(5, 7))}.${v.slice(0, 4)}`
  return String(v)
}

/** Liste der Formulare gefiltert: { objectId, templateId, status, from, to }; neueste zuerst. */
export function filterEntries(entries = [], { objectId = '', templateId = '', status = '', from = '', to = '' } = {}) {
  return entries
    .filter((e) => (!objectId || e.objectId === objectId) && (!templateId || e.templateId === templateId) && (!status || e.status === status) && (!from || e.date >= from) && (!to || e.date <= to))
    .sort((a, b) => String(b.date).localeCompare(String(a.date)) || String(b.createdAt).localeCompare(String(a.createdAt)))
}

export const valueField = (f) => VALUE_TYPES.has(f.type)
