// Österreich-Paket (Lohn → Österreich, Kürzel at-): KV-Lohntafeln mit Gültigkeit (Verlauf statt Überschreiben), Prüfung der
// eigenen Stundenlöhne gegen den KV-Mindestlohn (Unterentlohnung nach LSD-BG), Vorschau auf Sonderzahlungen
// (Urlaubszuschuss, Weihnachtsremuneration) mit Rückstellung je Monat, Urlaubsrückstellung, und die Prüfmappe für
// Arbeitsinspektorat und GPLB (gemeinsame Prüfung lohnabhängiger Abgaben). Reine Funktionen (test/oesterreich.test.js).
//
// Lohntafel: rules.wageHistory [{ from: 'JJJJ-MM-TT', wages: { Lohngruppe: €/h }, note, at, by }]; rules.wages bleibt die
// jetzt gültige Tafel (alle bisherigen Rechner lesen sie). Abrechnungen eines Monats nehmen die Tafel vom Monatsersten.
// Sonderzahlungen laut KV Denkmal-, Fassaden- und Gebäudereinigung: je ein Monatslohn (Stundenlohn × Wochenstunden × 4,33),
// Urlaubszuschuss mit dem Juni-, Weihnachtsremuneration mit dem November-Lohn, bei Ein- oder Austritt im Jahr anteilig.
// Werte sind Vorgaben und Schätzungen für Planung und Liquidität; maßgeblich ist die Abrechnung der Lohnverrechnung.

import { employedOn, weeklyHoursAt } from './contract.js'

const r2 = (n) => Math.round((Number(n) || 0) * 100) / 100
const dayIndex = (iso) => Math.round(Date.UTC(+iso.slice(0, 4), +iso.slice(5, 7) - 1, +iso.slice(8, 10)) / 864e5)
const isDate = (s) => /^\d{4}-\d{2}-\d{2}$/.test(String(s || ''))

export const WEEKS_PER_MONTH = 4.33
export const AT_DEFAULTS = { uzMonth: 6, wrMonth: 11, nkPct: 30 }

// ---------------------------------------------------------------- KV-Lohntafeln

/** Verlauf nach Datum (älteste zuerst), nur gültige Einträge. */
export const wageHistory = (rules = {}) => (Array.isArray(rules.wageHistory) ? rules.wageHistory : []).filter((h) => isDate(h?.from) && h.wages && typeof h.wages === 'object').sort((a, b) => a.from.localeCompare(b.from))

/** Lohntafel an einem Tag: letzte Fassung mit from ≤ Tag, sonst rules.wages. */
export function wagesAt(rules = {}, date) {
  const list = wageHistory(rules).filter((h) => h.from <= date)
  return list.length ? { ...list.at(-1).wages } : { ...(rules.wages || {}) }
}

/** Stundenlohn einer Person an einem Tag: eigener Lohn, sonst KV-Lohn ihrer Lohngruppe laut Tafel des Tages. */
export const wageAt = (emp, rules, date) => (emp.hourlyWage > 0 ? Number(emp.hourlyWage) : Number(wagesAt(rules, date)[emp.wageGroup]) || 0)

/** Neue Fassung prüfen: '' oder Hinweis. */
export function wageVersionProblem({ from, wages } = {}, rules = {}) {
  if (!isDate(from)) return 'Bitte das Datum angeben, ab dem die Löhne gelten.'
  const vals = Object.entries(wages || {})
  if (!vals.length) return 'Bitte mindestens eine Lohngruppe eintragen.'
  const bad = vals.find(([, w]) => !(Number(w) > 0 && Number(w) < 200))
  if (bad) return `Lohngruppe ${bad[0]}: bitte einen Stundenlohn in Euro eintragen.`
  if (wageHistory(rules).some((h) => h.from === from)) return 'Für dieses Datum gibt es schon eine Lohntafel. Bitte diese ändern oder löschen.'
  return ''
}

/**
 * Fassung hinzufügen (bzw. ersetzen, replace: true). Ohne Verlauf wird die bisherige Tafel als erste Fassung
 * (ab „seit“, Vorgabe 1.1. des Jahres yearChecked) übernommen. Gilt die neue schon heute, wird sie auch rules.wages.
 */
export function addWageVersion(rules = {}, { from, wages, note = '' }, { today, at = new Date().toISOString(), by = '', replace = false } = {}) {
  let list = wageHistory(rules)
  if (!list.length && rules.wages && Object.keys(rules.wages).length) list = [{ from: `${Number(rules.yearChecked) || Number(String(today).slice(0, 4))}-01-01`, wages: { ...rules.wages }, note: 'bisherige Lohntafel', at, by }]
  if (replace) list = list.filter((h) => h.from !== from)
  const clean = Object.fromEntries(Object.entries(wages || {}).map(([g, w]) => [g, r2(w)]))
  list = [...list, { from, wages: clean, note: String(note || '').slice(0, 200), at, by }].sort((a, b) => a.from.localeCompare(b.from))
  const next = { ...rules, wageHistory: list }
  next.wages = wagesAt(next, today)
  return next
}

/** Fassung entfernen (nicht die einzige); rules.wages folgt der dann gültigen. */
export function removeWageVersion(rules = {}, from, { today } = {}) {
  const list = wageHistory(rules).filter((h) => h.from !== from)
  if (!list.length) return rules
  const next = { ...rules, wageHistory: list }
  next.wages = wagesAt(next, today)
  return next
}

/** Ist heute eine neue Fassung fällig, die rules.wages noch nicht zeigt? Dann die neue Tafel, sonst null. */
export function dueWages(rules = {}, today) {
  if (!wageHistory(rules).length) return null
  const now = wagesAt(rules, today)
  const cur = rules.wages || {}
  const same = Object.keys({ ...now, ...cur }).every((g) => Number(now[g]) === Number(cur[g]))
  return same ? null : now
}

/** Unterschiede zweier Tafeln: [{ group, before, after, pct }]. */
export function wageDiff(before = {}, after = {}) {
  return [...new Set([...Object.keys(before), ...Object.keys(after)])]
    .sort((a, b) => a.localeCompare(b, 'de', { numeric: true }))
    .map((group) => ({ group, before: Number(before[group]) || 0, after: Number(after[group]) || 0 }))
    .filter((d) => d.before !== d.after)
    .map((d) => ({ ...d, pct: d.before > 0 && d.after > 0 ? Math.round((d.after / d.before - 1) * 1000) / 10 : null }))
}

/**
 * Unter dem KV? Personen (beschäftigt am Tag) mit eigenem Stundenlohn unter dem KV-Lohn ihrer Lohngruppe, ohne Lohngruppe
 * oder mit unbekannter Lohngruppe. Liefert [{ emp, art: 'unter' | 'ohne-gruppe' | 'gruppe-unbekannt', own, kv, diff }].
 */
export function kvCheck(employees = [], rules = {}, date) {
  const tafel = wagesAt(rules, date)
  const out = []
  for (const emp of employees) {
    if (!employedOn(emp, date) || emp.reducedAt) continue
    const g = emp.wageGroup
    if (!g && g !== 0) {
      if (!(emp.hourlyWage > 0)) out.push({ emp, art: 'ohne-gruppe', own: 0, kv: 0, diff: 0 })
      continue
    }
    const kv = Number(tafel[g]) || 0
    if (!kv) {
      out.push({ emp, art: 'gruppe-unbekannt', own: Number(emp.hourlyWage) || 0, kv: 0, diff: 0 })
      continue
    }
    if (emp.hourlyWage > 0 && Number(emp.hourlyWage) < kv) out.push({ emp, art: 'unter', own: Number(emp.hourlyWage), kv, diff: r2(kv - emp.hourlyWage) })
  }
  return out
}

// ---------------------------------------------------------------- Sonderzahlungen und Rückstellungen

/** Monatslohn: Stundenlohn × Wochenstunden × 4,33. */
export const monthWage = (hourly, weeklyHours) => r2((Number(hourly) || 0) * (Number(weeklyHours) || 0) * WEEKS_PER_MONTH)

/** Anteil des Jahres, in dem die Person beschäftigt ist (Tage), 0 bis 1. */
export function yearShare(emp, year) {
  const a = `${year}-01-01`
  const b = `${year}-12-31`
  const from = emp.entryDate && emp.entryDate > a ? emp.entryDate : a
  const to = emp.exitDate && emp.exitDate < b ? emp.exitDate : b
  if (from > to) return 0
  return (dayIndex(to) - dayIndex(from) + 1) / (dayIndex(b) - dayIndex(a) + 1)
}

/**
 * Sonderzahlungen eines Jahres je Person und je Monat. wageOf(emp, date) → Stundenlohn. settings: uzMonth, wrMonth (1–12),
 * nkPct (Lohnnebenkosten des Dienstgebers in Prozent, Vorgabe 30). Liefert {
 *   people: [{ emp, hourly, hours, monthWage, share, uz, wr, total }],
 *   months: [{ ym, accrual (Aufwand des Monats inkl. Nebenkosten), paid (Auszahlung inkl. Nebenkosten), reserve (Stand der
 *             Rückstellung am Monatsende) }],
 *   totals: { uz, wr, gross, nk, cost } }
 */
export function specialPayments(employees = [], wageOf = () => 0, year, settings = {}) {
  const s = { ...AT_DEFAULTS, ...settings }
  const nk = 1 + (Number(s.nkPct) || 0) / 100
  const mid = (m) => `${year}-${String(m).padStart(2, '0')}-15`
  const people = []
  for (const emp of employees) {
    const share = yearShare(emp, year)
    if (!(share > 0) || emp.reducedAt) continue
    const uzDate = mid(s.uzMonth)
    const wrDate = mid(s.wrMonth)
    const hourly = Number(wageOf(emp, wrDate)) || 0
    const hours = weeklyHoursAt(emp, wrDate) || weeklyHoursAt(emp, uzDate)
    const mw = monthWage(hourly, hours)
    if (!(mw > 0)) continue
    const uz = r2(monthWage(Number(wageOf(emp, uzDate)) || hourly, weeklyHoursAt(emp, uzDate) || hours) * share)
    const wr = r2(mw * share)
    people.push({ emp, hourly, hours, monthWage: mw, share: Math.round(share * 1000) / 1000, uz, wr, total: r2(uz + wr) })
  }
  const sumUz = r2(people.reduce((a, p) => a + p.uz, 0))
  const sumWr = r2(people.reduce((a, p) => a + p.wr, 0))
  const months = []
  let reserve = 0
  for (let m = 1; m <= 12; m++) {
    const accrual = r2(((sumUz + sumWr) / 12) * nk)
    const paid = r2(((m === s.uzMonth ? sumUz : 0) + (m === s.wrMonth ? sumWr : 0)) * nk)
    reserve = r2(reserve + accrual - paid)
    months.push({ ym: `${year}-${String(m).padStart(2, '0')}`, accrual, paid, reserve })
  }
  const gross = r2(sumUz + sumWr)
  return { people, months, totals: { uz: sumUz, wr: sumWr, gross, nk: r2(gross * (nk - 1)), cost: r2(gross * nk) } }
}

/**
 * Urlaubsrückstellung am Stichtag: offene Urlaubstage × Stunden je Tag (Wochenstunden / 5) × Stundenlohn × (1 + Nebenkosten).
 * vacationOf(emp) → { rest } (Resturlaub laut App). Liefert { people: [{ emp, rest, perDay, amount }], total }.
 */
export function vacationReserve(employees = [], vacationOf = () => ({ rest: 0 }), wageOf = () => 0, date, { nkPct = AT_DEFAULTS.nkPct } = {}) {
  const nk = 1 + (Number(nkPct) || 0) / 100
  const people = []
  for (const emp of employees) {
    if (!employedOn(emp, date) || emp.reducedAt) continue
    const rest = Number(vacationOf(emp)?.rest) || 0
    if (rest <= 0) continue
    const perDay = r2(((weeklyHoursAt(emp, date) || 0) / 5) * (Number(wageOf(emp, date)) || 0))
    if (!(perDay > 0)) continue
    people.push({ emp, rest, perDay, amount: r2(rest * perDay * nk) })
  }
  return { people, total: r2(people.reduce((a, p) => a + p.amount, 0)) }
}

// ---------------------------------------------------------------- Prüfmappe (Arbeitsinspektorat, GPLB)

/**
 * Unterlagen, die bei einer Kontrolle verlangt werden, und wo sie in der App stehen. view: Ansicht der App; kind: 'ai'
 * (Arbeitsinspektorat), 'gplb' (Finanzamt/ÖGK), 'beide'.
 */
export const PRUEFMAPPE = [
  { id: 'azg', kind: 'beide', label: 'Arbeitszeitaufzeichnungen je Person', grundlage: '§ 26 AZG, § 8 Abs. 1 KV (Durchrechnung)', view: 'zeiterfassung', hint: 'Zeiterfassung → Monat → „Arbeitszeitaufzeichnung (PDF)“ je Person' },
  { id: 'ruhe', kind: 'ai', label: 'Ruhepausen, Ruhezeiten, Höchstarbeitszeit', grundlage: '§§ 9, 11, 12 AZG; ARG', view: 'pruefbericht', hint: 'Prüfbericht der Wochen (Verstöße und Hinweise)' },
  { id: 'eval', kind: 'ai', label: 'Arbeitsplatzevaluierung und Sicherheitsdatenblätter', grundlage: '§§ 4, 5 ASchG; § 4 Abs. 3 GKV', view: 'arbeitsschutz', hint: 'Arbeitsschutz → Evaluierung, Material → Sicherheitsdatenblätter' },
  { id: 'unterweisung', kind: 'ai', label: 'Unterweisungen mit Unterschrift', grundlage: '§ 14 ASchG', view: 'trainings', hint: 'Unterweisungen → Nachweise je Person' },
  { id: 'ersthelfer', kind: 'ai', label: 'Ersthelfer und Erste-Hilfe-Ausstattung', grundlage: '§ 26 ASchG, § 40 AStV', view: 'trainings', hint: 'Unterweisungen → Ersthelfer-Kurs mit Ablauf' },
  { id: 'jugend', kind: 'ai', label: 'Jugendliche: Aufzeichnungen und Beschäftigungsverbote', grundlage: '§ 26 KJBG', view: 'rules', hint: 'Regeln → Jugendliche (Prüfung im Plan)' },
  { id: 'dienstzettel', kind: 'beide', label: 'Dienstzettel bzw. Arbeitsverträge', grundlage: '§ 2 AVRAG', view: 'personal', hint: 'Personalakte bzw. Ablage der Personalverwaltung (nicht in der App)' },
  { id: 'anmeldung', kind: 'gplb', label: 'Anmeldung zur Sozialversicherung vor Arbeitsantritt', grundlage: '§ 33 ASVG', view: 'eintritt', hint: 'Checkliste Eintritt (Anmeldung ÖGK abgehakt)' },
  { id: 'lohn', kind: 'gplb', label: 'Lohnkonten, Lohnzettel, Beitragsgrundlagen', grundlage: '§ 76 EStG, LSD-BG', view: 'lohn', hint: 'bei der Lohnverrechnung bzw. Steuerberatung; die App liefert den Lohn-Export' },
  { id: 'kv', kind: 'gplb', label: 'Einstufung und KV-Mindestlohn', grundlage: 'KV Denkmal-, Fassaden- und Gebäudereinigung; §§ 29 ff. LSD-BG', view: 'oesterreich', hint: 'Österreich → Lohntafeln und Prüfung „unter dem KV“' },
  { id: 'zulagen', kind: 'gplb', label: 'Zulagen, Zuschläge, Reisekosten, Sachbezüge', grundlage: '§§ 3, 26, 68 EStG', view: 'lohn', hint: 'Lohn-Export (Zulagen, Überstunden, Fahrten)' },
  { id: 'sub', kind: 'gplb', label: 'Subunternehmer: Auftraggeberhaftung (HFU-Liste)', grundlage: '§ 67a ASVG, § 82a EStG', view: 'subunternehmer', hint: 'Subunternehmer → Nachweise mit Ablauf' },
]

/** CSV (Semikolon, für Excel in Österreich) aus Zeilen und Spalten [[Kopf, fn]]. */
export function csv(rows = [], cols = []) {
  const cell = (v) => {
    const s = typeof v === 'number' ? String(v).replace('.', ',') : String(v ?? '')
    return /[;"\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s
  }
  return [cols.map(([h]) => cell(h)).join(';'), ...rows.map((r) => cols.map(([, fn]) => cell(fn(r))).join(';'))].join('\r\n')
}

/** Liste der Beschäftigten für die Prüfmappe (Stichtag): Name, Personalnummer, Eintritt, Austritt, Wochenstunden, Lohngruppe, KV, eigener Lohn. */
export function staffList(employees = [], rules = {}, date) {
  const tafel = wagesAt(rules, date)
  return employees
    .filter((e) => !e.reducedAt && (!e.exitDate || e.exitDate >= `${String(date).slice(0, 4)}-01-01`))
    .sort((a, b) => String(a.name).localeCompare(String(b.name), 'de'))
    .map((e) => ({ name: e.name, personalnummer: e.personnelNo || '', eintritt: e.entryDate || '', austritt: e.exitDate || '', wochenstunden: weeklyHoursAt(e, date), lohngruppe: e.wageGroup ?? '', kv: Number(tafel[e.wageGroup]) || '', eigen: e.hourlyWage > 0 ? Number(e.hourlyWage) : '', unterKv: e.hourlyWage > 0 && Number(tafel[e.wageGroup]) > 0 && e.hourlyWage < tafel[e.wageGroup] ? 'ja' : '' }))
}
