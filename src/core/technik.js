// Technische Anlagen je Objekt (Objekte → Liegenschaftsbetreuung → Technische Anlagen): eigene Einträge, wo eine Anlage
// ist und wie man sie bedient – z. B. Brandmeldeanlage, Lift, Heizung, Hebeanlage – mit Störung, zuständiger Firma und
// Fotos (Zentrale, Schalter, Hebel). Nicht die Prüffristen (die stehen unter „Anlagen & Prüffristen“). Reine Funktionen
// (test/technik.test.js); Ansicht: ui/views/aussen.js. Gespeichert in objektordner/objektordner.json → tech[].

export const TECH_SUGGESTIONS = [
  'Brandmeldeanlage',
  'Rauchabzug (RWA)',
  'Lift',
  'Heizung',
  'Warmwasser',
  'Lüftung, Klima',
  'Hebeanlage, Pumpe',
  'Hauptwasserhahn',
  'Stromverteiler, Sicherungen',
  'Notbeleuchtung',
  'Garagentor, Schranke',
  'Gegensprechanlage, Türöffner',
  'Photovoltaik',
  'Sonstiges',
]

const text = (v, max = 200) => String(v ?? '').trim().slice(0, max)
const SECRET = /\b(pin|code|passwort|kennwort|password|alarmcode)\b\s*[:=]?\s*\d{3,}|\b\d{4,6}\s*#/i

/** Eintrag bereinigt: { id, objectId, name, place, howto, fault, company, phone, photos, at, by } (ohne Namen: null). */
export function cleanTech(input = {}) {
  const name = text(input.name, 80)
  if (!input.objectId || !name) return null
  return {
    id: input.id,
    objectId: input.objectId,
    name,
    place: text(input.place),
    howto: text(input.howto, 2000),
    fault: text(input.fault, 1000),
    company: text(input.company, 120),
    phone: text(input.phone, 40),
    photos: (input.photos || []).filter((p) => p && p.path),
    at: input.at || new Date().toISOString(),
    by: input.by || '',
  }
}

/** Prüft vor dem Speichern: Fehlertext oder ''. */
export function techProblem(t = {}) {
  if (!text(t.name)) return 'Bitte angeben, welche Anlage (z. B. Brandmeldeanlage).'
  for (const [k, label] of [['place', 'Wo'], ['howto', 'Bedienung'], ['fault', 'Bei Störung'], ['company', 'Firma']])
    if (SECRET.test(String(t[k] || ''))) return `„${label}“: Bitte keine Codes, PINs oder Passwörter eintragen.`
  if (t.phone && !/^[+\d][\d\s/()-]{4,}$/.test(String(t.phone).trim())) return 'Die Telefonnummer sieht nicht richtig aus.'
  return ''
}

/** Anlagen eines Objekts in der Reihenfolge der Vorschläge (Brandmeldeanlage zuerst), dann nach Namen. */
export function techOf(list = [], objectId) {
  const rank = (n) => {
    const i = TECH_SUGGESTIONS.findIndex((s) => s.toLowerCase() === String(n).toLowerCase())
    return i < 0 ? TECH_SUGGESTIONS.length : i
  }
  return list.filter((t) => t.objectId === objectId).sort((a, b) => rank(a.name) - rank(b.name) || a.name.localeCompare(b.name, 'de'))
}

/** Bedienung als Schritte (eine Zeile = ein Schritt, führende Nummern weg). */
export const stepsOf = (howto = '') =>
  String(howto)
    .split(/\n+/)
    .map((l) => l.replace(/^\s*(\d+[.)]|[-•*])\s*/, '').trim())
    .filter(Boolean)
