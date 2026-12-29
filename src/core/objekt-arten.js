// Objekt-Arten und Kunden-Angaben je Objekt (Menü „Objekte“ → Kunde Unterhaltsreinigung / Kunde Liegenschaftsbetreuung).
// Reine Funktionen ohne Browser (test/objekt-arten.test.js); Ansichten: ui/views/objekt-kunden.js.
//
// Am Objekt (objekte/objekte.json):
//   kinds:    ['unterhalt', 'liegenschaft']   leer = Unterhaltsreinigung (so waren alle Objekte bisher gemeint)
//   contacts: [{ id, name, role, phone, email, note }]   Ansprechpartner vor Ort (Hausverwaltung, Hausmeister, Empfang)
//             Ältere Objekte haben nur contact (Text): der erscheint als erster Ansprechpartner, bis jemand die Liste speichert.
//   access:   { systems: ['schluessel', 'transponder', …], note }   Zutrittssysteme ohne Codes und Passwörter
//             (die Datei lesen alle Disponent:innen, die Anweisungen landen am Handy der Mitarbeitenden)

export const KINDS = { unterhalt: 'Unterhaltsreinigung', liegenschaft: 'Liegenschaftsbetreuung' }
export const KIND_IDS = Object.keys(KINDS)

/** Arten eines Objekts; ohne Angabe Unterhaltsreinigung. */
export function kindsOf(o) {
  const list = Array.isArray(o?.kinds) ? o.kinds.filter((k) => KINDS[k]) : []
  return list.length ? [...new Set(list)] : ['unterhalt']
}
export const hasKind = (o, kind) => kindsOf(o).includes(kind)
/** Hat jemand die Art bewusst festgelegt? (sonst Hinweis „Art festlegen“) */
export const kindSet = (o) => Array.isArray(o?.kinds) && o.kinds.some((k) => KINDS[k])

const byName = (a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'de', { numeric: true })
/** Aktive Objekte einer Art, nach Namen. */
export const objectsOfKind = (objects = [], kind) => objects.filter((o) => !o.archived && hasKind(o, kind)).sort(byName)

// ---------------------------------------------------------------- Ansprechpartner

const clean = (v) => String(v ?? '').trim()
export const CONTACT_ROLES = ['Hausverwaltung', 'Hausmeister', 'Objektverantwortliche:r', 'Empfang', 'Geschäftsführung', 'Haustechnik', 'Buchhaltung']

/** Ansprechpartner eines Objekts: die Liste, sonst der frühere Text contact als einziger Eintrag. */
export function contactsOf(o) {
  if (Array.isArray(o?.contacts)) return o.contacts.map(normalizeContact).filter(hasContent)
  const legacy = clean(o?.contact)
  return legacy ? [{ id: 'alt', name: legacy, role: '', phone: '', email: clean(o?.proofEmail), note: '' }] : []
}
export function normalizeContact(p = {}) {
  return { id: clean(p.id) || '', name: clean(p.name), role: clean(p.role), phone: clean(p.phone), email: clean(p.email), note: clean(p.note) }
}
const hasContent = (p) => !!(p.name || p.phone || p.email)

/** Prüft eine Liste vor dem Speichern: Fehlertext oder ''. */
export function contactsProblem(list = []) {
  for (const [i, p] of list.entries()) {
    const n = i + 1
    if (!p.name && (p.phone || p.email || p.role)) return `Ansprechpartner ${n}: bitte einen Namen eintragen.`
    if (p.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(p.email)) return `Ansprechpartner ${n}: die E-Mail-Adresse sieht nicht richtig aus.`
    if (p.phone && !/^[+\d][\d\s/()-]{4,}$/.test(p.phone)) return `Ansprechpartner ${n}: bitte nur die Telefonnummer eintragen (Ziffern, +, Leerzeichen).`
  }
  return ''
}

/** Neue Liste fürs Objekt: leere Zeilen weg; contact (Text) bleibt für ältere Teile der App der erste Name. */
export function withContacts(o, list, newId) {
  const contacts = list.map(normalizeContact).filter(hasContent).map((p) => ({ ...p, id: p.id && p.id !== 'alt' ? p.id : newId() }))
  return { ...o, contacts, contact: contacts[0]?.name || '' }
}

// ---------------------------------------------------------------- Zutrittssysteme

export const ACCESS_KINDS = {
  schluessel: 'Schlüssel',
  transponder: 'Transponder / Chip',
  karte: 'Zutrittskarte',
  code: 'Codeschloss',
  tresor: 'Schlüsseltresor',
  alarm: 'Alarmanlage',
  tor: 'Tor / Schranke',
  empfang: 'Empfang / Portier',
  sonstiges: 'Sonstiges',
}

/** Zutritt eines Objekts mit den Schlüsseln aus dem Schlüsselbuch: { systems, note, keys: { total, staff, office } }. */
export function accessOf(o, bookKeys = []) {
  const a = o?.access || {}
  const systems = [...new Set((a.systems || []).filter((s) => ACCESS_KINDS[s]))]
  // nur aktive Schlüssel (nicht verloren, nicht an den Kunden zurück); Objekte ohne Schlüsselbuch: Schlüssel am Objekt
  const book = bookKeys.filter((k) => k.objectId === o?.id)
  const keys = book.length ? book.filter((k) => (k.status || 'aktiv') === 'aktiv') : (o?.keys || []).filter((k) => k.label)
  const staff = keys.filter((k) => k.holderId).length
  // Schlüssel im Schlüsselbuch zählen als Zutrittssystem, auch wenn niemand es angehakt hat
  if (keys.length && !systems.includes('schluessel') && keys.some((k) => !k.kind || k.kind === 'schluessel')) systems.unshift('schluessel')
  if (keys.some((k) => k.kind === 'transponder') && !systems.includes('transponder')) systems.push('transponder')
  if (keys.some((k) => k.kind === 'karte') && !systems.includes('karte')) systems.push('karte')
  return { systems, note: clean(a.note), keys: { total: keys.length, staff, office: keys.length - staff } }
}

/**
 * Codes und Passwörter gehören nicht in die App: grober Test auf „Code 1234“, „PIN: 0815“, „Passwort …“ usw.
 * Gibt einen Hinweis zurück oder ''.
 */
export function secretProblem(text = '') {
  const t = String(text)
  if (/\b(code|pin|passwort|kennwort|password|alarmcode|zugangscode)\b\s*[:=]?\s*[#*]?\d{3,}/i.test(t) || /\b(passwort|kennwort|password)\b\s*[:=]\s*\S+/i.test(t)) {
    return 'Bitte keine Codes, PINs oder Passwörter eintragen. Schreib stattdessen, wer sie hat (z. B. „Code bei der Objektleitung“).'
  }
  return ''
}

export function withAccess(o, { systems = [], note = '' }) {
  return { ...o, access: { systems: [...new Set(systems.filter((s) => ACCESS_KINDS[s]))], note: clean(note) } }
}

// ---------------------------------------------------------------- Leistungen und Intervalle

const minutesOf = (hhmm) => {
  const m = /^(\d{1,2}):(\d{2})$/.exec(String(hhmm || ''))
  return m ? Number(m[1]) * 60 + Number(m[2]) : null
}
/** Dauer eines Einsatzes in Minuten (über Mitternacht: bis zum Ende am Folgetag). */
export function durationMinutes(task) {
  const s = minutesOf(task?.start)
  let e = minutesOf(task?.end)
  if (s == null || e == null) return 0
  if (e <= s) e += 24 * 60
  return e - s
}

/** Wie oft im Monat ungefähr (Durchschnitt übers Jahr): wöchentlich Tage × 52/12 ÷ Rhythmus, monatlich 1 ÷ Rhythmus. */
export function timesPerMonth(task) {
  const r = task?.recurrence || {}
  if (r.type === 'once') return 0
  if (r.type === 'monthly') return 1 / Math.max(1, Number(r.everyMonths) || 1)
  const days = (r.weekdays || []).length
  return (days * 52) / 12 / Math.max(1, Number(r.everyWeeks) || 1)
}

/** Stunden im Monat für eine Leistung (alle Personen zusammen), auf eine Stelle gerundet. */
export function hoursPerMonth(task) {
  return Math.round(((timesPerMonth(task) * durationMinutes(task) * Math.max(1, Number(task?.staff) || 1)) / 60) * 10) / 10
}

/** Grobe Einordnung des Rhythmus für Überschriften und Filter: täglich, wöchentlich, 14-tägig, monatlich, seltener, einmalig. */
export function rhythmClass(task) {
  const r = task?.recurrence || {}
  if (r.type === 'once') return 'einmalig'
  if (r.type === 'monthly') return (Number(r.everyMonths) || 1) > 1 ? 'seltener' : 'monatlich'
  const every = Number(r.everyWeeks) || 1
  if (every === 1) return (r.weekdays || []).length >= 5 ? 'täglich' : 'wöchentlich'
  if (every === 2) return '14-tägig'
  return every <= 4 ? 'monatlich' : 'seltener'
}

const DAY_ORDER = (t) => {
  const r = t.recurrence || {}
  if (r.type === 'weekly') return Math.min(...(r.weekdays || [9]))
  if (r.type === 'monthly') return 8
  return 9
}
/** Leistungen eines Objekts in einer sinnvollen Reihenfolge: häufig vor selten, dann Wochentag, dann Uhrzeit. */
export function tasksOfObject(tasks = [], objectId) {
  const rank = { täglich: 0, wöchentlich: 1, '14-tägig': 2, monatlich: 3, seltener: 4, einmalig: 5 }
  return tasks
    .filter((t) => t.objectId === objectId && !t.archived)
    .sort((a, b) => rank[rhythmClass(a)] - rank[rhythmClass(b)] || DAY_ORDER(a) - DAY_ORDER(b) || String(a.start || '').localeCompare(String(b.start || '')) || String(a.label || '').localeCompare(String(b.label || ''), 'de'))
}

/** Summe je Objekt: { tasks, hours } (Stunden im Monat, alle Leistungen außer einmaligen). */
export function objectLoad(tasks = [], objectId) {
  const list = tasksOfObject(tasks, objectId)
  return { tasks: list.length, hours: Math.round(list.reduce((s, t) => s + hoursPerMonth(t), 0) * 10) / 10 }
}
