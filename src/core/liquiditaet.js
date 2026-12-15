// Liquiditätsvorschau (Finanzen → Liquidität, Kürzel liq-): Kontostand heute und je Woche für die nächsten 13 Wochen aus
// dem, was die App schon weiß. Keine eigene Buchhaltung: Rechnungen, Daueraufträge und Kunden aus der Fakturierung
// (core/invoicing.js), Eingangsrechnungen aus dem Einkauf (core/purchase.js), Löhne aus den Mitarbeitenden (Wochenstunden
// × Stundenlohn), Umsatzsteuer aus der UVA-Übersicht (core/vat-return.js). Dazu, was nur die Person weiß: Kontostände,
// feste Zahlungen (Miete, Leasing, Versicherung, Kredit) und einmalige Posten. Reine Funktionen (test/liquiditaet.test.js).
//
// Eingänge
//  - offene Rechnungen: Fälligkeit + übliche Verspätung des Kunden (aus den bezahlten Rechnungen der letzten 12 Monate);
//    eingereichte Lastschrift: am Fälligkeitstag der Lastschrift; überfällig: diese Woche; länger als uncertainDays
//    überfällig: unsicher (nicht im Kontostand, eigene Liste)
//  - Rechnungsentwürfe: Datum (frühestens heute) + Zahlungsziel des Kunden + Verspätung
//  - Daueraufträge: je Abrechnungsmonat ohne Rechnung (Quelle „rec:<id>:<Monat>“) am Lauftag + Zahlungsziel + Verspätung
// Ausgänge
//  - offene Eingangsrechnungen: Ende der Skontofrist (mit Skonto) bzw. Fälligkeit, Überfälliges diese Woche
//  - Löhne: Bruttolohnsumme des Monats (Wochenstunden × 52 / 12 × Stundenlohn je Person, oder eine eigene Summe); netto
//    (netShare %) am Monatsletzten, Abgaben (Rest bis brutto plus Dienstgeberanteile employerPct %) am 15. des Folgemonats
//    (§ 79 EStG Lohnsteuer, § 58 ASVG Beiträge, DB, DZ, Kommunalsteuer); Sonderzahlungen in den specialMonths (je ein
//    Monatsbezug, Abgaben ebenso im Folgemonat)
//  - Umsatzsteuer: Zahllast am 15. des zweitfolgenden Monats (§ 21 UStG; bei Quartal nach dem Quartal); abgeschlossene
//    Zeiträume aus der UVA-Übersicht, spätere als Durchschnitt der letzten 3 Monate (Schätzung)
//  - feste und einmalige Posten aus den Einstellungen
//
// Ergebnis: Wochen (Montag bis Sonntag) mit Eingängen, Ausgängen, Kontostand am Ende und den Posten; tiefster Stand,
// Wochen unter dem Mindestbestand, unsichere Eingänge, Annahmen. Alle Beträge brutto (Zahlungen), gerundet auf Cent.

import { addDays, isoWeek, lastOfMonth, mondayOf } from './dates.js'
import { employedOn, weeklyHoursAt } from './contract.js'
import { customerName, grossOf, openItems, periodOf, settingsOf, termsSetup, totals } from './invoicing.js'
import { payables } from './purchase.js'

export const LIQ_DEFAULTS = {
  weeks: 13,
  minBalance: 10000,
  netShare: 80, // netto in % vom Brutto (Auszahlung am Monatsletzten)
  employerPct: 30, // Dienstgeberanteile in % vom Brutto (SV, DB, DZ, Kommunalsteuer, Mitarbeitervorsorge)
  specialMonths: [6, 11], // Urlaubszuschuss, Weihnachtsremuneration (Kollektivvertrag prüfen)
  runDay: 1, // Tag des Monatslaufs der Daueraufträge
  uncertainDays: 90,
  vatPeriod: 'monat',
  delayExtra: 0, // Szenario: alle Kunden zahlen so viele Tage später
  grossOverride: null, // eigene Bruttolohnsumme je Monat statt der Schätzung aus den Mitarbeitenden
}

export const LIQ_KINDS = {
  forderung: 'Offene Rechnung',
  lastschrift: 'Lastschrift',
  entwurf: 'Rechnungsentwurf',
  dauerauftrag: 'Dauerauftrag',
  verbindlichkeit: 'Eingangsrechnung',
  lohn: 'Löhne netto',
  abgaben: 'Lohnabgaben',
  sonderzahlung: 'Sonderzahlung',
  ust: 'Umsatzsteuer',
  fix: 'Feste Zahlung',
  einmal: 'Einmaliger Posten',
}
export const FIXED_INTERVALS = { monat: ['monatlich', 1], quartal: ['vierteljährlich', 3], halbjahr: ['halbjährlich', 6], jahr: ['jährlich', 12], einmal: ['einmalig', 0] }

const r2 = (n) => Math.round((Number(n) || 0) * 100) / 100
const num = (v, d) => (v === null || v === undefined || v === '' || !Number.isFinite(Number(v)) ? d : Number(v))
const daysBetween = (a, b) => Math.round((Date.parse(`${b}T12:00:00Z`) - Date.parse(`${a}T12:00:00Z`)) / 864e5)
const ymAdd = (ym, n) => {
  const [y, m] = ym.split('-').map(Number)
  const t = y * 12 + (m - 1) + n
  return `${Math.floor(t / 12)}-${String((t % 12) + 1).padStart(2, '0')}`
}
const dayIn = (ym, day) => {
  const last = Number(lastOfMonth(`${ym}-01`).slice(8))
  return `${ym}-${String(Math.min(Math.max(1, Number(day) || 1), last)).padStart(2, '0')}`
}

/** Einstellungen mit Vorgaben (fakturierung.json → settings.liquiditaet). */
export function liqSettings(s = {}) {
  const months = Array.isArray(s.specialMonths) ? s.specialMonths.map(Number).filter((m) => m >= 1 && m <= 12) : LIQ_DEFAULTS.specialMonths
  return {
    ...LIQ_DEFAULTS,
    weeks: Math.min(26, Math.max(4, Math.round(num(s.weeks, LIQ_DEFAULTS.weeks)))),
    minBalance: Math.max(0, num(s.minBalance, LIQ_DEFAULTS.minBalance)),
    netShare: Math.min(100, Math.max(0, num(s.netShare, LIQ_DEFAULTS.netShare))),
    employerPct: Math.min(100, Math.max(0, num(s.employerPct, LIQ_DEFAULTS.employerPct))),
    specialMonths: [...new Set(months)].sort((a, b) => a - b),
    runDay: Math.min(28, Math.max(1, Math.round(num(s.runDay, LIQ_DEFAULTS.runDay)))),
    uncertainDays: Math.max(30, Math.round(num(s.uncertainDays, LIQ_DEFAULTS.uncertainDays))),
    vatPeriod: s.vatPeriod === 'quartal' ? 'quartal' : 'monat',
    delayExtra: Math.round(num(s.delayExtra, 0)),
    grossOverride: num(s.grossOverride, null) !== null && Number(s.grossOverride) > 0 ? Number(s.grossOverride) : null,
    accounts: Array.isArray(s.accounts) ? s.accounts : [],
    fixed: Array.isArray(s.fixed) ? s.fixed : [],
  }
}

/** Kontostand zu Beginn: Summe der Konten; ältester Stand für den Hinweis. */
export function startBalance(accounts = []) {
  const list = accounts.filter((a) => Number.isFinite(Number(a.amount)))
  const amount = r2(list.reduce((s, a) => s + Number(a.amount), 0))
  const dates = list.map((a) => a.date).filter(Boolean).sort()
  // own: selbst eingetragene Konten (ohne die Kassa aus dem Kassenbuch); ohne sie ist der Stand nur ein Teil
  return { amount, oldest: dates[0] || null, count: list.length, own: list.filter((a) => !a.auto).length }
}

/**
 * Übliche Verspätung je Kunde in Tagen (Zahlung − Fälligkeit, nach Betrag gewichtet) aus den bezahlten Rechnungen der
 * letzten 12 Monate; ab 2 Rechnungen je Kunde, sonst der Durchschnitt aller (oder 0). Gibt (customerId) → Tage.
 */
export function paymentDelays(docs = [], today) {
  const since = addDays(today, -365)
  const per = new Map()
  let allW = 0
  let allD = 0
  for (const d of docs) {
    if (d.kind !== 'rechnung' || !d.number || !d.dueDate || d.cancelled) continue
    const pays = (d.payments || []).filter((p) => p.date && Number(p.amount) > 0 && p.kind !== 'skonto')
    if (!pays.length) continue
    const last = pays.map((p) => p.date).sort().at(-1)
    if (last < since) continue
    const amount = pays.reduce((s, p) => s + Number(p.amount), 0)
    const days = daysBetween(d.dueDate, last)
    const cur = per.get(d.customerId) || { w: 0, d: 0, n: 0 }
    cur.w += amount
    cur.d += amount * days
    cur.n += 1
    per.set(d.customerId, cur)
    allW += amount
    allD += amount * days
  }
  const all = allW ? Math.round(allD / allW) : 0
  const out = new Map([...per].map(([id, c]) => [id, c.n >= 2 && c.w ? Math.round(c.d / c.w) : all]))
  const fn = (id) => (out.has(id) ? out.get(id) : all)
  fn.all = all
  fn.byCustomer = out
  return fn
}

/** Bruttolohnsumme eines Monats: Σ Wochenstunden (Mitte des Monats) × 52 / 12 × Stundenlohn. */
export function monthlyGross(employees = [], wageOf = () => 0, ym) {
  const mid = `${ym}-15`
  let sum = 0
  let people = 0
  for (const e of employees) {
    if (!employedOn(e, mid)) continue
    const h = weeklyHoursAt(e, mid)
    const w = Number(wageOf(e)) || 0
    if (!(h > 0) || !(w > 0)) continue
    sum += (h * 52 * w) / 12
    people += 1
  }
  return { gross: r2(sum), people }
}

/** Termine eines festen Postens im Zeitraum [from, to]: [Datum]. */
export function fixedDates(f, from, to) {
  const step = FIXED_INTERVALS[f.interval]?.[1] ?? 1
  const start = f.start || from
  if (!step) return start >= from && start <= to ? [start] : []
  const out = []
  let ym = start.slice(0, 7)
  const day = Number(f.day) || Number(start.slice(8)) || 1
  for (let i = 0; i < 400; i++) {
    const date = dayIn(ym, day)
    if (date > to || (f.end && date > f.end)) break
    if (date >= from && date >= start) out.push(date)
    ym = ymAdd(ym, step)
  }
  return out
}

/** Fälligkeit der Umsatzsteuer eines Zeitraums (Monat oder Quartal mit letztem Monat ym): 15. des zweitfolgenden Monats. */
export const vatDueDate = (lastYm) => `${ymAdd(lastYm, 2)}-15`

/** Zeiträume der UVA, deren Zahllast zwischen from und to fällig wird: [{ from, to, due, months: [ym] }]. */
export function vatPeriods(from, to, period = 'monat') {
  const out = []
  let ym = ymAdd(from.slice(0, 7), -3)
  for (let i = 0; i < 40; i++) {
    const [, m] = ym.split('-').map(Number)
    if (period === 'quartal' && m % 3 !== 0) {
      ym = ymAdd(ym, 1)
      continue
    }
    const due = vatDueDate(ym)
    if (due > to) break
    const months = period === 'quartal' ? [ymAdd(ym, -2), ymAdd(ym, -1), ym] : [ym]
    if (due >= from) out.push({ from: `${months[0]}-01`, to: lastOfMonth(`${ym}-01`), due, months })
    ym = ymAdd(ym, 1)
  }
  return out
}

/**
 * Vorschau. Eingaben (alle optional): today; settings (liqSettings); fak (fakturierung.json); einkauf (einkauf.json);
 * employees und wageOf(emp) (Stundenlohn); vat: (from, to) → Zahllast (aus der UVA-Übersicht) oder null, wenn der
 * Zeitraum nicht vollständig ist; vatAverage: Zahllast im Durchschnitt der letzten Monate (für spätere Zeiträume).
 * Leere Bereiche (ohne Recht) übergibt die Ansicht als null: sie fehlen in der Vorschau und stehen in missing.
 */
export function liquidity({ today, settings = {}, fak = null, einkauf = null, employees = null, wageOf = null, vat = null, vatAverage = null } = {}) {
  const s = liqSettings(settings)
  const first = mondayOf(today)
  const last = addDays(first, s.weeks * 7 - 1)
  const items = []
  const uncertain = []
  const missing = []
  const assumptions = []
  const add = (date, kind, text, amount, extra = {}) => {
    const a = r2(amount)
    if (Math.abs(a) < 0.005) return
    const d = date < today ? today : date
    if (d > last) return
    items.push({ date: d, kind, text, amount: a, estimate: false, ...extra })
  }

  // ------------------------------------------------ Eingänge aus der Fakturierung
  if (fak) {
    const fs = settingsOf(fak)
    const docs = fak.documents || []
    const customers = new Map((fak.customers || []).map((c) => [c.id, c]))
    const delay = paymentDelays(docs, today)
    const lateBy = (cid) => delay(cid) + s.delayExtra
    const name = (d) => (d.recipient?.name || customerName(customers.get(d.customerId) || {}) || '').trim()
    for (const it of openItems(docs, today, fs)) {
      const d = it.doc
      const dd = d.directDebit
      if (dd?.status === 'eingereicht' && dd.dueDate) {
        add(dd.dueDate, 'lastschrift', `${d.number} ${name(d)}`.trim(), it.open, { ref: { view: 'fakturierung', id: d.id } })
        continue
      }
      if (it.overdueDays > s.uncertainDays) {
        uncertain.push({ date: d.dueDate, kind: 'forderung', text: `${d.number} ${name(d)}`.trim(), amount: r2(it.open), overdueDays: it.overdueDays, ref: { view: 'fakturierung', id: d.id } })
        continue
      }
      // übliche Verspätung des Kunden ab Fälligkeit, frühestens heute; das Szenario („zahlen X Tage später“) kommt
      // obendrauf – auch bei Überfälligem (sonst bliebe es auf „heute“ stehen und das Szenario änderte nichts)
      const late = Math.max(0, delay(d.customerId))
      let expected = d.dueDate ? addDays(d.dueDate, late) : today
      if (expected < today) expected = today
      if (s.delayExtra > 0) expected = addDays(expected, s.delayExtra)
      add(expected, 'forderung', `${d.number} ${name(d)}`.trim(), it.open, { ref: { view: 'fakturierung', id: d.id }, note: it.overdueDays ? `seit ${it.overdueDays} Tagen überfällig` : late ? `fällig ${d.dueDate}, zahlt üblich ${late} Tage später` : `fällig ${d.dueDate}` })
    }
    const have = new Set(docs.map((d) => d.source?.key).filter(Boolean))
    for (const d of docs) {
      if (d.kind !== 'rechnung' || d.number || d.status !== 'entwurf' || d.cancelled) continue
      const c = customers.get(d.customerId)
      const days = termsSetup(c, fak.paymentTerms, fs).days
      const base = d.date && d.date > today ? d.date : today
      add(addDays(base, days + Math.max(0, lateBy(d.customerId))), 'entwurf', `Entwurf ${d.title || ''} ${name(d)}`.replace(/\s+/g, ' ').trim(), grossOf(d, fs), { estimate: true, ref: { view: 'fakturierung', id: d.id } })
    }
    // Daueraufträge: Abrechnungsmonate im Zeitraum ohne Rechnung bzw. Entwurf
    let recCount = 0
    for (let ym = today.slice(0, 7); `${ym}-01` <= last; ym = ymAdd(ym, 1)) {
      for (const rec of fak.recurring || []) {
        if (rec.active === false || !periodOf(rec, ym) || have.has(`rec:${rec.id}:${ym}`)) continue
        const c = customers.get(rec.customerId)
        const gross = totals({ lines: rec.lines || [], discount: rec.discount || 0, reverseCharge: !!c?.reverseCharge, kind: 'rechnung' }, fs).gross
        const run = dayIn(ym, s.runDay)
        const days = termsSetup(c, fak.paymentTerms, fs).days
        add(addDays(run < today ? today : run, days + Math.max(0, lateBy(rec.customerId))), 'dauerauftrag', `${rec.title || 'Dauerauftrag'} ${c?.name || ''} (${ym.slice(5)}/${ym.slice(0, 4)})`.trim(), gross, { estimate: true, ref: { view: 'fakturierung', id: rec.id } })
        recCount++
      }
    }
    if (recCount) assumptions.push(`Daueraufträge: Rechnung am ${s.runDay}. des Monats, Zahlung nach dem Zahlungsziel des Kunden und seiner üblichen Verspätung.`)
    assumptions.push(`Zahlungsverhalten aus den bezahlten Rechnungen der letzten 12 Monate (im Schnitt ${delay.all > 0 ? `${delay.all} Tage nach` : delay.all < 0 ? `${-delay.all} Tage vor` : 'am Tag'} der Fälligkeit)${s.delayExtra ? `, Szenario: ${s.delayExtra} Tage später` : ''}. Länger als ${s.uncertainDays} Tage Überfälliges zählt als unsicher.`)
  } else missing.push('Fakturierung')

  // ------------------------------------------------ Ausgänge aus dem Einkauf
  if (einkauf) {
    for (const p of payables(einkauf.invoices || [], today)) {
      const inv = p.inv
      add(p.deadline || today, 'verbindlichkeit', `${inv.supplier?.name || ''} ${inv.number || inv.no || ''}`.replace(/\s+/g, ' ').trim() || 'Eingangsrechnung', -(p.skonto ? p.skonto.payable : p.open), { ref: { view: 'einkauf', id: inv.id }, note: p.skonto ? 'mit Skonto' : p.overdueDays ? `seit ${p.overdueDays} Tagen überfällig` : '' })
    }
  } else missing.push('Einkauf')

  // ------------------------------------------------ Löhne und Abgaben
  if (employees || s.grossOverride) {
    const startYm = ymAdd(today.slice(0, 7), -1)
    for (let ym = startYm; `${ym}-01` <= last; ym = ymAdd(ym, 1)) {
      const g = s.grossOverride ? { gross: s.grossOverride, people: null } : monthlyGross(employees || [], wageOf || (() => 0), ym)
      if (!(g.gross > 0)) continue
      const special = s.specialMonths.includes(Number(ym.slice(5))) ? g.gross : 0
      const label = `${ym.slice(5)}/${ym.slice(0, 4)}`
      const payDay = lastOfMonth(`${ym}-01`)
      if (payDay >= today) {
        add(payDay, 'lohn', `Löhne ${label}${g.people ? ` (${g.people} Personen)` : ''}`, -(g.gross * s.netShare) / 100, { estimate: true, ref: { view: 'payroll' } })
        if (special) add(payDay, 'sonderzahlung', `Sonderzahlung ${label}`, -(special * s.netShare) / 100, { estimate: true, ref: { view: 'payroll' } })
      }
      const levy = ((g.gross + special) * (100 - s.netShare + s.employerPct)) / 100
      const levyDay = `${ymAdd(ym, 1)}-15`
      if (levyDay >= today) add(levyDay, 'abgaben', `Lohnabgaben ${label} (Gesundheitskasse, Finanzamt, Gemeinde)`, -levy, { estimate: true, ref: { view: 'payroll' } })
    }
    assumptions.push(s.grossOverride ? `Löhne: eigene Bruttolohnsumme je Monat, netto ${s.netShare} % am Monatsletzten, Abgaben (Rest plus ${s.employerPct} % Dienstgeberanteile) am 15. des Folgemonats.` : `Löhne: Wochenstunden × Stundenlohn je Person (ohne Zuschläge und Überstunden), netto ${s.netShare} % am Monatsletzten, Abgaben (Rest plus ${s.employerPct} % Dienstgeberanteile) am 15. des Folgemonats.`)
    if (s.specialMonths.length) assumptions.push(`Sonderzahlungen je ein Monatsbezug in ${s.specialMonths.map((m) => ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'][m - 1]).join(' und ')} (laut Kollektivvertrag prüfen).`)
  } else missing.push('Löhne')

  // ------------------------------------------------ Umsatzsteuer
  if (vat || vatAverage !== null) {
    for (const p of vatPeriods(today, last, s.vatPeriod)) {
      const actual = vat ? vat(p.from, p.to) : null
      const value = actual !== null && actual !== undefined ? actual : vatAverage !== null ? vatAverage * p.months.length : null
      if (value === null || !(value > 0)) continue
      add(p.due, 'ust', `Umsatzsteuer ${p.months.length > 1 ? `Quartal bis ${p.months.at(-1).slice(5)}/${p.months.at(-1).slice(0, 4)}` : `${p.months[0].slice(5)}/${p.months[0].slice(0, 4)}`}`, -value, { estimate: actual === null || actual === undefined, ref: { view: 'umsatzsteuer' } })
    }
    assumptions.push(`Umsatzsteuer: Zahllast am 15. des zweitfolgenden Monats (${s.vatPeriod === 'quartal' ? 'Quartal' : 'Monat'}); abgeschlossene Zeiträume aus der UVA-Übersicht, spätere als Durchschnitt der letzten 3 Monate.`)
  } else missing.push('Umsatzsteuer')

  // ------------------------------------------------ Feste und einmalige Posten
  for (const f of s.fixed) {
    const amount = Math.abs(Number(f.amount) || 0) * (f.dir === 'ein' ? 1 : -1)
    for (const date of fixedDates(f, today, last)) add(date, f.interval === 'einmal' ? 'einmal' : 'fix', f.text || LIQ_KINDS.fix, amount, { ref: { fixedId: f.id } })
  }

  // ------------------------------------------------ Wochen
  items.sort((a, b) => a.date.localeCompare(b.date) || b.amount - a.amount)
  const start = startBalance(s.accounts)
  let balance = start.amount
  const weeks = []
  for (let i = 0; i < s.weeks; i++) {
    const from = addDays(first, i * 7)
    const to = addDays(from, 6)
    const list = items.filter((x) => x.date >= from && x.date <= to)
    const inSum = r2(list.filter((x) => x.amount > 0).reduce((t, x) => t + x.amount, 0))
    const outSum = r2(list.filter((x) => x.amount < 0).reduce((t, x) => t + x.amount, 0))
    balance = r2(balance + inSum + outSum)
    weeks.push({ from, to, kw: isoWeek(from), in: inSum, out: outSum, net: r2(inSum + outSum), balance, items: list })
  }
  const low = weeks.reduce((m, w) => (!m || w.balance < m.balance ? w : m), null)
  const below = weeks.filter((w) => w.balance < s.minBalance)
  return {
    settings: s,
    start,
    from: first,
    to: last,
    weeks,
    items,
    low: low ? { balance: low.balance, from: low.from, kw: low.kw } : null,
    below: below.map((w) => ({ from: w.from, kw: w.kw, balance: w.balance })),
    firstBelow: below[0] || null,
    totals: { in: r2(weeks.reduce((t, w) => t + w.in, 0)), out: r2(weeks.reduce((t, w) => t + w.out, 0)), end: weeks.at(-1)?.balance ?? start.amount },
    uncertain,
    missing,
    assumptions,
  }
}

/** Feste Zahlung prüfen: Text der Fehlermeldung oder ''. */
export function fixedProblem(f = {}) {
  if (!String(f.text || '').trim()) return 'Bitte eine Bezeichnung angeben (z. B. Miete Büro).'
  if (!(Math.abs(Number(f.amount)) > 0)) return 'Bitte einen Betrag angeben.'
  if (!FIXED_INTERVALS[f.interval]) return 'Bitte wählen, wie oft gezahlt wird.'
  if (!/^\d{4}-\d{2}-\d{2}$/.test(f.start || '')) return 'Bitte das Datum der ersten Zahlung angeben.'
  if (f.end && f.end < f.start) return 'Das Ende liegt vor der ersten Zahlung.'
  return ''
}
