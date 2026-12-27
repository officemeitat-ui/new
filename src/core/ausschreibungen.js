// Ausschreibungen (Vertrieb → Ausschreibungen, Kürzel aus-): öffentliche und private Ausschreibungen von der Bekanntmachung
// bis zum Zuschlag – Fristen (Fragen, Abgabe, Öffnung, Zuschlagsfrist), Entscheidung zur Teilnahme, Prüfliste der Eignung
// (BVergG: Befugnis, Zuverlässigkeit, finanzielle und technische Leistungsfähigkeit), Angebotspreis, Ergebnis und Quote.
// Das Leistungsverzeichnis liest die Kalkulation („Ausschreibung lesen“, core/ausschreibung.js). Reine Funktionen
// (test/ausschreibungen.test.js); Oberfläche: ui/views/vertrieb-plus.js. Gespeichert in vertrieb/vertrieb.json → tenders[].

export const STATUS = { neu: 'neu', pruefung: 'in Prüfung', teilnahme: 'Teilnahme', abgegeben: 'abgegeben', zuschlag: 'Zuschlag', absage: 'Absage', verzichtet: 'nicht teilgenommen' }
export const OPEN = ['neu', 'pruefung', 'teilnahme', 'abgegeben']
/** Prüfliste der Eignung (Vorschlag, je Ausschreibung änderbar; Anforderungen stehen in den Unterlagen). */
export const CHECKLIST = [
  'Gewerbeberechtigung (GISA-Auszug)',
  'Firmenbuchauszug',
  'Strafregisterbescheinigung bzw. Verbandsverantwortlichkeit',
  'Rückstandsbescheinigung Finanzamt und Gesundheitskasse',
  'KSV-Auskunft bzw. Bankerklärung',
  'Betriebshaftpflichtversicherung',
  'Referenzen (vergleichbare Objekte, letzte 3 Jahre)',
  'Personal- und Qualitätskonzept',
  'Leistungsverzeichnis ausgepreist (Kalkulation)',
  'Formblätter unterschrieben, Angebot fristgerecht hochgeladen',
]
export const DEADLINES = [
  ['questionsUntil', 'Fragen bis'],
  ['submitUntil', 'Abgabe bis'],
  ['openingAt', 'Angebotsöffnung'],
  ['bindingUntil', 'Zuschlagsfrist'],
]

const text = (v) => String(v ?? '').trim()
const isDate = (v) => /^\d{4}-\d{2}-\d{2}/.test(String(v || ''))
const dayIndex = (iso) => Math.round(Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1, Number(iso.slice(8, 10))) / 864e5)

/** Neue Ausschreibung mit Prüfliste. */
export function newTender(fields = {}, { id, now = new Date().toISOString(), by = '', newId = (i) => `c${i}` } = {}) {
  return { id, title: text(fields.title), authority: text(fields.authority), link: text(fields.link), status: 'neu', questionsUntil: '', submitUntil: '', openingAt: '', bindingUntil: '', volume: '', price: '', checklist: CHECKLIST.map((t, i) => ({ id: newId(i + 1), text: t, done: false })), note: '', result: null, at: now, by }
}

/** Prüfen: '' oder Hinweis. */
export function tenderProblem(t = {}) {
  if (!text(t.title)) return 'Bitte den Titel der Ausschreibung angeben.'
  if (!text(t.authority)) return 'Bitte den Auftraggeber angeben.'
  if (t.questionsUntil && t.submitUntil && t.questionsUntil > t.submitUntil) return 'Die Fragenfrist liegt nach der Abgabefrist.'
  if (t.link && !/^https:\/\//i.test(text(t.link))) return 'Der Link sollte mit https:// beginnen.'
  return ''
}

/** Nächste Frist einer offenen Ausschreibung: { key, label, date, days } oder null. */
export function nextDeadline(t, today) {
  if (!OPEN.includes(t.status)) return null
  const list = DEADLINES.filter(([k]) => isDate(t[k]) && t[k].slice(0, 10) >= today && !(k === 'questionsUntil' && t.status === 'abgegeben')).map(([key, label]) => ({ key, label, date: t[key].slice(0, 10), days: dayIndex(t[key]) - dayIndex(today) }))
  return list.sort((a, b) => a.date.localeCompare(b.date))[0] || null
}

/** Stand der Prüfliste: { done, total, pct, open [Text] }. */
export function checklistState(t) {
  const list = t.checklist || []
  const done = list.filter((c) => c.done).length
  return { done, total: list.length, pct: list.length ? Math.round((done / list.length) * 100) : 0, open: list.filter((c) => !c.done).map((c) => c.text) }
}

/** Hinweise für „Zu erledigen“: Abgabe in ≤ 7 Tagen (rot ab 2 Tagen bzw. bei offener Prüfliste), Fragenfrist in ≤ 3 Tagen. */
export function tenderAlerts(list = [], today) {
  const out = []
  for (const t of list) {
    if (!['pruefung', 'teilnahme', 'neu'].includes(t.status)) continue
    const cl = checklistState(t)
    if (isDate(t.submitUntil)) {
      const d = dayIndex(t.submitUntil) - dayIndex(today)
      if (d >= 0 && d <= 7) out.push({ id: `aus:${t.id}:abgabe:${t.submitUntil}`, tenderId: t.id, level: d <= 2 || cl.open.length ? 'rot' : 'gelb', text: `${t.title}: Abgabe ${d === 0 ? 'heute' : `in ${d} ${d === 1 ? 'Tag' : 'Tagen'}`}${cl.open.length ? ` – ${cl.open.length} Punkte der Prüfliste offen` : ''}` })
      if (d < 0 && t.status !== 'abgegeben') out.push({ id: `aus:${t.id}:versaeumt`, tenderId: t.id, level: 'rot', text: `${t.title}: Abgabefrist vorbei – Stand prüfen (abgegeben, nicht teilgenommen?)` })
    }
    if (isDate(t.questionsUntil)) {
      const d = dayIndex(t.questionsUntil) - dayIndex(today)
      if (d >= 0 && d <= 3) out.push({ id: `aus:${t.id}:fragen:${t.questionsUntil}`, tenderId: t.id, level: 'gelb', text: `${t.title}: Fragen nur noch ${d === 0 ? 'heute' : `${d} ${d === 1 ? 'Tag' : 'Tage'}`}` })
    }
  }
  return out
}

/** Quote: abgegeben, Zuschlag, Absage, Quote (Zuschlag ÷ entschiedene), Volumen gewonnen. */
export const DECIDED = ['zuschlag', 'absage']

/** Status setzen; beim Wechsel auf Zuschlag bzw. Absage den Tag der Entscheidung merken (für die Quote des Jahres). */
export function setTenderStatus(t, status, today) {
  if (status !== t.status) {
    if (DECIDED.includes(status)) t.decidedAt = today
    else delete t.decidedAt
  }
  t.status = status
  return t
}

/** Jahr, in das eine Ausschreibung zählt: entschiedene nach dem Tag der Entscheidung, sonst nach der Abgabefrist. */
const tenderYear = (t) => String((DECIDED.includes(t.status) && t.decidedAt) || t.submitUntil || t.at || '').slice(0, 4)

/** Zahlen eines Jahres (offene zählen immer – das ist der Stand heute, egal wann die Frist endet). */
export function tenderStats(list = [], year = '') {
  const l = list.filter((t) => !year || tenderYear(t) === String(year))
  const won = l.filter((t) => t.status === 'zuschlag')
  const decided = l.filter((t) => DECIDED.includes(t.status))
  return { count: l.length, open: list.filter((t) => OPEN.includes(t.status)).length, submitted: l.filter((t) => ['abgegeben', ...DECIDED].includes(t.status)).length, won: won.length, rate: decided.length ? Math.round((won.length / decided.length) * 100) : null, volume: Math.round(won.reduce((s, t) => s + (Number(t.volume) || 0), 0)) }
}
