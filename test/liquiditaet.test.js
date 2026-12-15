// Liquiditätsvorschau (core/liquiditaet.js): Zahlungsverhalten, offene Rechnungen, Lastschrift, unsichere Forderungen,
// Daueraufträge ohne Rechnung, Eingangsrechnungen mit Skonto, Löhne mit Sonderzahlung und Abgaben, Umsatzsteuer, feste
// Zahlungen, Wochen mit Kontostand und Mindestbestand. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { fixedDates, fixedProblem, liqSettings, liquidity, monthlyGross, paymentDelays, vatPeriods } from '../src/core/liquiditaet.js'

const TODAY = '2026-11-29' // Sonntag: erste Woche ab Montag 23.11.
const line = (price, vat = 20) => ({ id: 'l', type: 'item', text: 'Unterhaltsreinigung', qty: 1, unit: 'Pauschale', price, vat })
const paid = (id, customerId, dueDate, payDate, amount) => ({ id, kind: 'rechnung', number: `RE-${id}`, status: 'festgeschrieben', customerId, date: '2026-01-01', dueDate, lines: [line(amount / 1.2)], payments: [{ id: `p${id}`, date: payDate, amount }] })

test('Zahlungsverhalten: nach Betrag gewichtet je Kunde, unter 2 Rechnungen der Durchschnitt aller', () => {
  const docs = [paid('1', 'c1', '2026-06-10', '2026-06-20', 1200), paid('2', 'c1', '2026-07-10', '2026-07-30', 1200), paid('3', 'c2', '2026-08-01', '2026-08-01', 2400)]
  const delay = paymentDelays(docs, TODAY)
  assert.equal(delay('c1'), 15)
  assert.equal(delay.all, Math.round((1200 * 10 + 1200 * 20 + 0) / 4800))
  assert.equal(delay('c2'), delay.all, 'nur eine Rechnung')
  assert.equal(delay('neu'), delay.all)
  assert.equal(paymentDelays([paid('9', 'c1', '2025-01-10', '2025-02-10', 100)], TODAY).all, 0, 'älter als 12 Monate zählt nicht')
})

test('Feste Zahlungen, UVA-Termine, Einstellungen', () => {
  assert.deepEqual(fixedDates({ interval: 'monat', start: '2026-01-31', day: 31 }, '2026-11-29', '2027-02-28'), ['2026-11-30', '2026-12-31', '2027-01-31', '2027-02-28'])
  assert.deepEqual(fixedDates({ interval: 'quartal', start: '2026-01-15' }, '2026-11-29', '2027-06-30'), ['2027-01-15', '2027-04-15'])
  assert.deepEqual(fixedDates({ interval: 'einmal', start: '2027-01-20' }, '2026-11-29', '2027-02-28'), ['2027-01-20'])
  assert.deepEqual(fixedDates({ interval: 'monat', start: '2026-12-01', end: '2027-01-31' }, '2026-11-29', '2027-06-30'), ['2026-12-01', '2027-01-01'])
  assert.deepEqual(vatPeriods('2026-11-29', '2027-02-21').map((p) => [p.months.join(), p.due]), [['2026-10', '2026-12-15'], ['2026-11', '2027-01-15'], ['2026-12', '2027-02-15']])
  assert.deepEqual(vatPeriods('2026-11-29', '2027-02-21', 'quartal').map((p) => [p.months.join(), p.due]), [['2026-10,2026-11,2026-12', '2027-02-15']])
  const s = liqSettings({ weeks: 99, netShare: 140, specialMonths: [6, 6, 13, 11], vatPeriod: 'x' })
  assert.deepEqual([s.weeks, s.netShare, s.specialMonths, s.vatPeriod], [26, 100, [6, 11], 'monat'])
  assert.equal(fixedProblem({ text: 'Miete', amount: 1500, interval: 'monat', start: '2026-12-01' }), '')
  assert.match(fixedProblem({ text: '', amount: 1 }), /Bezeichnung/)
  assert.match(fixedProblem({ text: 'Miete', amount: 1500, interval: 'monat', start: '2026-12-01', end: '2026-11-01' }), /Ende/)
})

test('Bruttolohnsumme: Wochenstunden × 52 / 12 × Stundenlohn, nur Beschäftigte', () => {
  const emps = [
    { id: 'e1', weeklyHours: 40, hourlyWage: 13 },
    { id: 'e2', weeklyHours: 20, hourlyWage: 13, exitDate: '2026-11-10' },
    { id: 'e3', weeklyHours: 20, hourlyWage: 0 },
  ]
  const g = monthlyGross(emps, (e) => e.hourlyWage, '2026-11')
  assert.deepEqual(g, { gross: Math.round(((40 * 52 * 13) / 12) * 100) / 100, people: 1 })
})

test('Vorschau: Eingänge, Ausgänge, Wochen, tiefster Stand und Mindestbestand', () => {
  const fak = {
    settings: { paymentDays: 14 },
    customers: [{ id: 'c1', name: 'Büro Schallmoos' }, { id: 'c2', name: 'Autohaus Lehen' }, { id: 'c3', name: 'Praxis Nonntal', paymentDays: 30 }],
    paymentTerms: [],
    documents: [
      paid('1', 'c1', '2026-06-10', '2026-06-20', 1200),
      paid('2', 'c1', '2026-07-10', '2026-07-30', 1200),
      { id: 'o1', kind: 'rechnung', number: 'RE-10', status: 'festgeschrieben', customerId: 'c1', recipient: { name: 'Büro Schallmoos' }, date: '2026-11-20', dueDate: '2026-12-04', lines: [line(1000)] },
      { id: 'o2', kind: 'rechnung', number: 'RE-11', status: 'festgeschrieben', customerId: 'c2', recipient: { name: 'Autohaus Lehen' }, date: '2026-06-01', dueDate: '2026-06-15', lines: [line(500)] },
      { id: 'o3', kind: 'rechnung', number: 'RE-12', status: 'festgeschrieben', customerId: 'c2', recipient: { name: 'Autohaus Lehen' }, date: '2026-11-25', dueDate: '2026-12-09', lines: [line(250)], directDebit: { status: 'eingereicht', dueDate: '2026-12-02', amount: 300 } },
      { id: 'e1', kind: 'rechnung', status: 'entwurf', customerId: 'c3', title: 'Grundreinigung', date: '2026-11-28', lines: [line(100)] },
      { id: 'nov', kind: 'rechnung', status: 'entwurf', customerId: 'c3', date: '2026-11-01', lines: [line(800)], source: { type: 'dauerauftrag', key: 'rec:r1:2026-11', recurringId: 'r1' } },
    ],
    recurring: [{ id: 'r1', customerId: 'c3', title: 'Unterhaltsreinigung', interval: 'monat', startMonth: '2026-01', active: true, lines: [line(800)] }, { id: 'r2', customerId: 'c3', interval: 'monat', startMonth: '2026-01', active: false, lines: [line(9999)] }],
  }
  const einkauf = { invoices: [{ id: 'i1', supplier: { name: 'Reinigungsmittel GmbH' }, number: 'L-77', date: '2026-11-20', dueDate: '2026-12-20', groups: [{ rate: 20, net: 500, vat: 100 }], skonto: { percent: 2, days: 14 } }] }
  const employees = [{ id: 'e1', weeklyHours: 40, hourlyWage: 13 }]
  const r = liquidity({
    today: TODAY,
    settings: { accounts: [{ id: 'a1', name: 'Girokonto', amount: 20000, date: '2026-11-28' }], minBalance: 15000, fixed: [{ id: 'f1', text: 'Miete Büro', amount: 1500, interval: 'monat', day: 1, start: '2026-01-01' }, { id: 'f2', text: 'Förderung', amount: 3000, dir: 'ein', interval: 'einmal', start: '2027-01-20' }] },
    fak,
    einkauf,
    employees,
    wageOf: (e) => e.hourlyWage,
    vat: (from) => (from === '2026-10-01' ? 3000 : null),
    vatAverage: 2500,
  })
  assert.equal(r.from, '2026-11-23')
  assert.equal(r.to, '2027-02-21')
  assert.equal(r.weeks.length, 13)
  const of = (kind) => r.items.filter((x) => x.kind === kind)
  // offene Rechnung c1: fällig 04.12., zahlt üblich 15 Tage später
  assert.deepEqual(of('forderung').map((x) => [x.date, x.amount, x.text]), [['2026-12-19', 1200, 'RE-10 Büro Schallmoos']])
  assert.deepEqual(of('lastschrift').map((x) => [x.date, x.amount]), [['2026-12-02', 300]])
  assert.deepEqual(r.uncertain.map((x) => [x.text, x.amount]), [['RE-11 Autohaus Lehen', 600]], 'über 90 Tage überfällig: unsicher')
  // Entwurf c3: ab heute + 30 Tage Zahlungsziel + Verspätung (Durchschnitt aller: 15)
  assert.deepEqual(of('entwurf').map((x) => [x.date, x.amount]), [['2027-01-13', 960], ['2027-01-13', 120]])
  // Dauerauftrag: November hat einen Entwurf, Dezember bis Februar je 960 (Lauf am 1., + 30 + 15 Tage)
  assert.deepEqual(of('dauerauftrag').map((x) => [x.date, x.amount]), [['2027-01-15', 960], ['2027-02-15', 960]], 'März fällt aus dem Zeitraum')
  // Eingangsrechnung mit Skonto bis 04.12.
  assert.deepEqual(of('verbindlichkeit').map((x) => [x.date, x.amount, x.note]), [['2026-12-04', -588, 'mit Skonto']])
  // Löhne: November mit Sonderzahlung, Abgaben am 15. des Folgemonats
  const gross = Math.round(((40 * 52 * 13) / 12) * 100) / 100
  const r2 = (n) => Math.round(n * 100) / 100
  assert.deepEqual(of('lohn').map((x) => [x.date, x.amount]), [['2026-11-30', r2(-gross * 0.8)], ['2026-12-31', r2(-gross * 0.8)], ['2027-01-31', r2(-gross * 0.8)]])
  assert.deepEqual(of('sonderzahlung').map((x) => x.date), ['2026-11-30'])
  assert.deepEqual(of('abgaben').map((x) => [x.date, x.amount]), [['2026-12-15', r2(-gross * 2 * 0.5)], ['2027-01-15', r2(-gross * 0.5)], ['2027-02-15', r2(-gross * 0.5)]])
  // Umsatzsteuer: Oktober aus der UVA, danach geschätzt
  assert.deepEqual(of('ust').map((x) => [x.date, x.amount, x.estimate]), [['2026-12-15', -3000, false], ['2027-01-15', -2500, true], ['2027-02-15', -2500, true]])
  assert.deepEqual(of('fix').map((x) => x.date), ['2026-12-01', '2027-01-01', '2027-02-01'])
  assert.deepEqual(of('einmal').map((x) => [x.date, x.amount]), [['2027-01-20', 3000]])
  // Wochen: Summe der Posten = Kontostand am Ende
  const sum = r.items.reduce((t, x) => t + x.amount, 0)
  assert.equal(r.totals.end, r2(20000 + sum))
  assert.equal(r.weeks.at(-1).balance, r.totals.end)
  assert.equal(r.weeks[1].from, '2026-11-30')
  assert.ok(r.weeks[1].items.some((x) => x.kind === 'lohn'), 'Monatsletzter 30.11. liegt in der zweiten Woche')
  assert.equal(r.low.balance, Math.min(...r.weeks.map((w) => w.balance)))
  assert.ok(r.below.length && r.firstBelow.balance < 15000)
  assert.deepEqual(r.missing, [])
})

test('Ohne Rechte: Bereiche fehlen und werden genannt; Szenario späterer Zahlungen', () => {
  const r = liquidity({ today: TODAY, settings: { accounts: [{ amount: 5000 }] } })
  assert.deepEqual(r.missing, ['Fakturierung', 'Einkauf', 'Löhne', 'Umsatzsteuer'])
  assert.equal(r.totals.end, 5000)
  const fak = { customers: [{ id: 'c1', name: 'A' }], documents: [{ id: 'o1', kind: 'rechnung', number: 'RE-1', customerId: 'c1', date: '2026-11-20', dueDate: '2026-12-04', lines: [line(100)] }], recurring: [] }
  const base = liquidity({ today: TODAY, fak })
  const late = liquidity({ today: TODAY, fak, settings: { delayExtra: 30 } })
  assert.equal(base.items[0].date, '2026-12-04')
  assert.equal(late.items[0].date, '2027-01-03')
  assert.ok(late.assumptions.some((a) => /30 Tage später/.test(a)))
})

test('Szenario „Kunden zahlen später“ verschiebt auch überfällige Rechnungen (ab heute)', async () => {
  const { liquidity } = await import('../src/core/liquiditaet.js')
  const today = '2026-12-15'
  const inv = { id: 'r1', kind: 'rechnung', number: 'RE-2026-0100', date: '2026-11-20', dueDate: '2026-12-05', customerId: 'c1', recipient: { name: 'Beispiel GmbH' }, lines: [{ id: 'l', text: 'Reinigung', qty: 1, unit: 'Pausch.', price: 1000, vat: 20 }], total: { net: 1000, vat: 200, gross: 1200 }, status: 'offen', payments: [] }
  const run = (delayExtra) => liquidity({ today, settings: { accounts: [{ id: 'a', name: 'Giro', amount: 0, date: today }], delayExtra, fixed: [] }, fak: { documents: [inv], customers: [{ id: 'c1', name: 'Beispiel GmbH' }], recurring: [] } })
  const date = (r) => r.items?.find((x) => x.kind === 'forderung')?.date || r.weeks?.flatMap((w) => w.items || []).find((x) => x.kind === 'forderung')?.date
  const ohne = run(0)
  const mit = run(30)
  assert.equal(date(ohne), today, 'überfällig: heute erwartet')
  assert.equal(date(mit), '2027-01-14', 'Szenario: 30 Tage ab heute')
})
