// Objektliste zum direkten Ausfüllen (ui/views/objekt-zeilen.js): Einsatzzeiten einer Zeile ändern – Tage antippen,
// Rhythmus, Uhrzeit und Personen wählen. Reine Funktionen ohne Browser (test/objekt-zeilen.test.js).
// Eine neue Zeile gilt erst als Einsatzzeit (task), wenn Tage und Uhrzeiten gewählt sind; bis dahin ist sie ein Entwurf.

import { addDays, isoWeek, mondayOf } from './dates.js'
import { DEFAULT_HOLIDAY_RULE } from './plan.js'

// Rhythmus in einer Auswahl: w1 … w4 = alle 1 … 4 Wochen, m1 … m12 = alle 1 … 12 Monate (quartalsweise = m3,
// halbjährlich = m6, jährlich = m12), once = einmalig
export const INTERVALS = [
  ['w1', 'wöchentlich'],
  ['w2', '14-tägig (alle 2 Wochen)'],
  ['w3', 'alle 3 Wochen'],
  ['w4', 'alle 4 Wochen'],
  ['m1', 'monatlich'],
  ['m2', 'alle 2 Monate'],
  ['m3', 'quartalsweise (alle 3 Monate)'],
  ['m6', 'halbjährlich'],
  ['m12', 'jährlich'],
  ['once', 'einmalig'],
]
export const intervalOf = (r) => (r.type === 'once' ? 'once' : r.type === 'monthly' ? `m${[1, 2, 3, 6, 12].includes(Number(r.everyMonths)) ? Number(r.everyMonths) : 1}` : `w${Math.min(4, Math.max(1, Number(r.everyWeeks) || 1))}`)

const isoDay = (iso) => ((new Date(`${iso}T12:00:00Z`).getUTCDay() + 6) % 7) + 1

/** Angehakte Wochentage (1 = Montag); monatlich einer, einmalig oder fixer Tag im Monat keiner. */
export function daysOf(r) {
  if (r.type === 'weekly') return [...(r.weekdays || [])].sort((a, b) => a - b)
  if (r.type === 'monthly' && r.mode !== 'day') return r.weekday ? [r.weekday] : []
  return []
}

/** Anderer Rhythmus, Wochentage, Saison und „gültig bis“ bleiben. today: heutiges Datum. */
export function withInterval(r, interval, today) {
  const every = Number(String(interval).slice(1)) || 1
  const keep = { ...(r.months?.length ? { months: r.months } : {}), ...(r.until ? { until: r.until } : {}) }
  const days = r.type === 'once' && r.date ? [isoDay(r.date)] : daysOf(r)
  if (interval === 'once') return { type: 'once', date: r.date || today }
  if (String(interval).startsWith('m')) {
    if (r.type === 'monthly') return { ...r, everyMonths: every }
    return { type: 'monthly', mode: 'nth', nth: 1, weekday: days[0] || 0, everyMonths: every, anchor: `${today.slice(0, 7)}-01`, ...keep }
  }
  if (r.type === 'weekly') return { ...r, everyWeeks: every }
  return { type: 'weekly', weekdays: days, everyWeeks: every, anchor: mondayOf(today), ...keep }
}

/** Wochentag an oder aus; monatlich gilt immer genau einer. */
export function withDay(r, day, on) {
  if (r.type === 'monthly') return on ? { ...r, mode: 'nth', nth: r.nth || 1, weekday: day } : r
  if (r.type !== 'weekly') return r
  const days = new Set(r.weekdays || [])
  if (on) days.add(day)
  else days.delete(day)
  return { ...r, weekdays: [...days].sort((a, b) => a - b) }
}

const weeksBetween = (a, b) => Math.round((Date.parse(`${b}T12:00:00Z`) - Date.parse(`${a}T12:00:00Z`)) / 604800000)
const mod = (n, m) => ((n % m) + m) % m

/** Bei „alle 2 bis 4 Wochen“: in welcher der nächsten Wochen ist es dran? [{ value: Montag, week, selected }] */
export function weekChoices(r, today) {
  const every = Number(r.everyWeeks) || 1
  if (r.type !== 'weekly' || every < 2) return []
  const now = mondayOf(today)
  const anchor = mondayOf(r.anchor || now)
  return Array.from({ length: every }, (_, k) => {
    const value = addDays(now, k * 7)
    return { value, week: isoWeek(value).week, selected: mod(weeksBetween(anchor, value), every) === 0 }
  })
}

/** Bei „alle 2 bis 12 Monate“: in welchem der nächsten Monate? [{ value: 'JJJJ-MM-01', selected }] */
export function monthChoices(r, today) {
  const every = Number(r.everyMonths) || 1
  if (r.type !== 'monthly' || every < 2) return []
  const no = (iso) => Number(iso.slice(0, 4)) * 12 + Number(iso.slice(5, 7)) - 1
  const start = no(today)
  const anchor = no(r.anchor || today)
  return Array.from({ length: every }, (_, k) => {
    const n = start + k
    return { value: `${Math.floor(n / 12)}-${String((n % 12) + 1).padStart(2, '0')}-01`, selected: mod(n - anchor, every) === 0 }
  })
}

/** Neuer Einsatz alle 2 bis 12 Monate: ist der Tag diesen Monat schon vorbei, beginnt er im nächsten Monat. */
export function fromNow(r, today) {
  if (r.type !== 'monthly' || (Number(r.everyMonths) || 1) < 2) return r
  const first = `${today.slice(0, 7)}-01`
  const nth = Number(r.nth) || 1
  const day = r.mode === 'day' ? Number(r.day) || 1 : nth > 0 ? ((((Number(r.weekday) || 1) - isoDay(first)) % 7) + 7) % 7 + 1 + (nth - 1) * 7 : 31
  return { ...r, anchor: day < Number(today.slice(8, 10)) ? `${addDays(first, 32).slice(0, 7)}-01` : first }
}

/** Uhrzeiten zur Auswahl im Viertelstundentakt ab 5 Uhr; eine krumme Zeit (17:20) steht an ihrer Stelle dabei. */
export function timeChoices(current = '') {
  const list = Array.from({ length: 96 }, (_, i) => {
    const m = (300 + i * 15) % 1440
    return `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`
  })
  if (/^\d{2}:\d{2}$/.test(current) && !list.includes(current)) {
    const rank = (t) => (Number(t.slice(0, 2)) * 60 + Number(t.slice(3)) - 300 + 1440) % 1440
    const at = list.findIndex((t) => rank(t) > rank(current))
    list.splice(at < 0 ? list.length : at, 0, current)
  }
  return list
}

/** Neue, noch leere Zeile. */
export const emptyTask = (id, objectId, { label = 'Unterhaltsreinigung', today }) => ({
  id,
  objectId,
  label,
  category: 'reinigung',
  recurrence: { type: 'weekly', weekdays: [], everyWeeks: 1, anchor: mondayOf(today) },
  start: '',
  end: '',
  staff: 1,
  regulars: [],
  skills: [],
  holidayRule: DEFAULT_HOLIDAY_RULE,
})

/** Was fehlt der Zeile noch? ['Tage', 'von', 'bis'] – leer = vollständig. */
export function missingIn(task) {
  const r = task.recurrence || {}
  const out = []
  if (r.type === 'once' ? !r.date : r.type === 'monthly' && r.mode === 'day' ? !r.day : !daysOf(r).length) out.push(r.type === 'once' ? 'Datum' : 'Tage')
  if (!task.start) out.push('von')
  if (!task.end) out.push('bis')
  return out
}

/** Person dazu oder weg; die Zahl der Personen wächst mit, sinkt aber nicht unter die gewünschte. */
export function withPerson(task, employeeId, on) {
  const had = task.regulars || []
  const regulars = on ? [...new Set([...had, employeeId])] : had.filter((x) => x !== employeeId)
  // war die Zahl genau die der Stammkräfte, geht sie mit; eine höhere (zweite Person noch offen) bleibt
  const staff = on ? Math.max(task.staff || 1, regulars.length) : task.staff === had.length ? Math.max(1, regulars.length) : task.staff || 1
  return { ...task, regulars, staff }
}
