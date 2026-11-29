// Digitaler Objektordner (Objektservice → Objektordner, Kürzel oo-): alles zu einem Objekt an einem Ort. Eigene Dokumente
// (Vertrag, Leistungsverzeichnis, Grundriss, Sicherheitsdatenblatt, Fotos …) mit „gültig bis“, Angaben für das Team vor
// Ort (Zugang, Ansprechperson, Notfallkontakte, Reinigungsraum, Müll, Besonderheiten) und eine Übersicht aus den anderen
// Bereichen (Leistungen, Verträge, Schlüssel, Anlagen, Reklamationen, Regieberichte, Qualität, Formulare, Geräte,
// Schadensfälle) – je nur, was die Rolle sehen darf. Reine Funktionen (test/objektordner.test.js); Oberfläche:
// ui/views/objektordner.js. Gespeichert in objektordner/objektordner.json { files[], notes { objektId: {…} } }, Dateien
// unter objektordner/<Objekt>/.

export const CATEGORIES = {
  vertrag: 'Vertrag & Leistungsverzeichnis',
  plan: 'Pläne & Grundrisse',
  sicherheit: 'Sicherheit (SDB, Unterweisung, Evaluierung)',
  foto: 'Fotos',
  protokoll: 'Protokolle & Nachweise',
  sonstiges: 'Sonstiges',
}
export const NOTE_FIELDS = [
  ['access', 'Zugang (ohne Codes und Passwörter)'],
  ['contact', 'Ansprechperson vor Ort'],
  ['emergency', 'Notfallkontakte'],
  ['room', 'Reinigungsraum, Material'],
  ['waste', 'Müll und Entsorgung'],
  ['special', 'Besonderheiten'],
]
export const WARN_DAYS = 30

const text = (v) => String(v ?? '').trim()
const dayIndex = (iso) => Math.round(Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1, Number(iso.slice(8, 10))) / 864e5)

// Codes, PINs und Passwörter gehören nicht in den Ordner (den lesen viele): Hinweis statt Speichern
const SECRET = /\b(pin|code|passwort|kennwort|password|alarmcode)\b\s*[:=]?\s*\d{3,}|\b\d{4,6}\s*#/i
/** Angaben prüfen: '' oder Hinweis. */
export function notesProblem(notes = {}) {
  for (const [k, label] of NOTE_FIELDS) if (SECRET.test(text(notes[k]))) return `„${label}“: Bitte keine Codes oder PINs eintragen – die sehen alle mit Zugriff auf den Objektordner. Codes gehören ins Schlüsselbuch bzw. werden mündlich weitergegeben.`
  return ''
}

/** Dokument-Vermerk (Datei schon abgelegt): { id, objectId, category, title, file, validUntil?, at, by }. */
export function fileEntry({ id, objectId, category, title, file, validUntil = '', at = new Date().toISOString(), by = '' }) {
  return { id, objectId, category: CATEGORIES[category] ? category : 'sonstiges', title: text(title) || file?.name || 'Dokument', file, ...(/^\d{4}-\d{2}-\d{2}$/.test(validUntil) ? { validUntil } : {}), at, by }
}

/** Zustand eines Dokuments mit „gültig bis“: 'abgelaufen' | 'bald' | 'ok' | '' (ohne Datum). */
export function validity(entry, today, warnDays = WARN_DAYS) {
  if (!entry.validUntil) return ''
  const d = dayIndex(entry.validUntil) - dayIndex(today)
  return d < 0 ? 'abgelaufen' : d <= warnDays ? 'bald' : 'ok'
}

/** Dokumente, die ablaufen bzw. abgelaufen sind (für „Zu erledigen“). */
export const expiring = (files = [], today, warnDays = WARN_DAYS) => files.filter((f) => ['abgelaufen', 'bald'].includes(validity(f, today, warnDays))).sort((a, b) => a.validUntil.localeCompare(b.validUntil))

/** Dokumente eines Objekts nach Kategorie: [{ id, label, files }] (nur Kategorien mit Dateien). */
export function filesByCategory(files = [], objectId) {
  const own = files.filter((f) => f.objectId === objectId)
  return Object.entries(CATEGORIES)
    .map(([id, label]) => ({ id, label, files: own.filter((f) => f.category === id).sort((a, b) => String(b.at).localeCompare(String(a.at))) }))
    .filter((c) => c.files.length)
}

/**
 * Übersicht aus den anderen Bereichen. data: was die Rolle lesen darf (fehlende Teile weglassen); today. Liefert
 * [{ id, label, view, items: [Text], count }] – nur Abschnitte mit Inhalt.
 */
export function folderSummary(objectId, data = {}, today = '') {
  const out = []
  const add = (id, label, view, items, count = items.length) => count && out.push({ id, label, view, items: items.slice(0, 8), count })
  if (data.tasks) add('leistungen', 'Leistungen', 'objects', data.tasks.filter((t) => t.objectId === objectId && !t.archived).map((t) => t.label || t.name || 'Leistung'))
  if (data.contracts) add('vertraege', 'Verträge', 'fakturierung', data.contracts.filter((c) => (c.objectIds || []).includes(objectId)).map((c) => [c.no, c.title].filter(Boolean).join(' · ') || 'Vertrag'))
  if (data.keys) add('schluessel', 'Schlüssel', 'schluessel', data.keys.filter((k) => k.objectId === objectId && k.status !== 'verloren').map((k) => `${k.label || k.no || 'Schlüssel'}${k.holderName ? ` · bei ${k.holderName}` : ''}`))
  if (data.anlagen) add('anlagen', 'Anlagen & Prüffristen', 'anlagen', data.anlagen.filter((a) => a.objectId === objectId).map((a) => a.label || 'Anlage'))
  if (data.complaints) {
    const open = data.complaints.filter((c) => c.objectId === objectId && c.status !== 'erledigt')
    add('reklamationen', 'Offene Reklamationen', 'reklamationen', open.map((c) => `${c.date ? `${c.date.split('-').reverse().join('.')} · ` : ''}${text(c.kind) || text(c.text).slice(0, 60)}`))
  }
  if (data.regie) add('regie', 'Regieberichte', 'regie', data.regie.filter((r) => r.objectId === objectId).slice(-5).reverse().map((r) => `${r.no || ''} ${r.title || ''}`.trim() || 'Regiebericht'), data.regie.filter((r) => r.objectId === objectId).length)
  if (data.quality) {
    const m = data.quality.filter((x) => x.objectId === objectId && x.status === 'fertig').sort((a, b) => String(b.date).localeCompare(String(a.date)))
    add('qualitaet', 'Qualitätsmessungen', 'qualitaet', m.slice(0, 3).map((x) => `${String(x.date).split('-').reverse().join('.')}${x.result ? ` · ${x.result.ok ? 'bestanden' : 'nicht bestanden'}${x.result.score !== undefined && x.result.score !== null ? `, Kennzahl ${String(x.result.score).replace('.', ',')}` : ''}` : ''}`), m.length)
  }
  if (data.forms) add('formulare', 'Formulare', 'formulare', data.forms.filter((e) => e.objectId === objectId).sort((a, b) => String(b.date).localeCompare(String(a.date))).map((e) => `${e.name} · ${String(e.date).split('-').reverse().join('.')}${e.status === 'abgeschlossen' ? '' : ' (Entwurf)'}`))
  if (data.devices) add('geraete', 'Geräte im Objekt', 'geraete', data.devices.filter((g) => g.issued?.kind === 'objekt' && g.issued.id === objectId || (g.home?.kind === 'objekt' && g.home.id === objectId)).map((g) => [g.no, g.name].filter(Boolean).join(' ')))
  if (data.damages) add('schaeden', 'Schadensfälle', 'schaeden', data.damages.filter((d) => d.objectId === objectId).map((d) => `${String(d.date).split('-').reverse().join('.')} · ${d.title || 'Schaden'}${d.status === 'abgeschlossen' ? '' : ' (offen)'}`))
  return out
}

/** Objekte für die Auswahl, mit Suchtext: [{ id, name, address }] (archivierte zuletzt). */
export function objectChoices(objects = [], q = '') {
  const words = text(q).toLowerCase().split(/\s+/).filter(Boolean)
  return objects
    .filter((o) => !words.length || words.every((w) => `${o.name} ${o.address || ''}`.toLowerCase().includes(w)))
    .sort((a, b) => Number(!!a.archived) - Number(!!b.archived) || String(a.name).localeCompare(String(b.name), 'de'))
}
