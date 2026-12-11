// Zählerstände (core/zaehler.js): Verbrauch zwischen Ablesungen, Zählertausch, Hochrechnung am Rand, Summen für den
// Nachhaltigkeitsbericht (Gas in kWh), Prüfung neuer Stände, Erinnerung, Ablesen vom Foto (KI-Antwort prüfen).
import { test } from 'node:test'
import assert from 'node:assert/strict'

import { checkMeterKi, consumption, dueMeters, lastReading, meterKiRequest, meterPoints, monthly, num, readingProblems, yearTotals } from '../src/core/zaehler.js'

const rd = (date, value, extra = {}) => ({ id: `${date}-${value}`, date, value, ...extra })
const WATER = { id: 'w', kind: 'water', label: 'Wasser Büro', number: 'W-4711', readings: [rd('2025-12-31', 100), rd('2026-06-30', 190), rd('2026-12-31', 283)] }

test('Zahlen: Komma, Tausenderpunkt, Leerzeichen', () => {
  assert.equal(num('12.345,6'), 12345.6)
  assert.equal(num('1 234,5'), 1234.5)
  assert.equal(num('12345.6'), 12345.6)
  assert.equal(num('12.345'), 12345)
  assert.ok(Number.isNaN(num('')))
  assert.ok(Number.isNaN(num('abc')))
})

test('Verbrauch: zwischen den Ablesungen gleichmäßig verteilt, Jahr genau belegt', () => {
  const y = consumption(WATER, '2026-01-01', '2026-12-31')
  assert.deepEqual({ ...y, amount: Math.round(y.amount * 10) / 10 }, { amount: 183, estimated: false, coverage: 1 })
  const h1 = consumption(WATER, '2026-01-01', '2026-06-30')
  assert.equal(Math.round(h1.amount), 90)
  // ein Monat in der ersten Hälfte: 90 m³ auf 181 Tage → Jänner 31 Tage
  assert.equal(Math.round(consumption(WATER, '2026-01-01', '2026-01-31').amount * 100) / 100, Math.round(((90 * 31) / 181) * 100) / 100)
  const months = monthly(WATER, 2026)
  assert.equal(months.length, 12)
  assert.equal(Math.round(months.reduce((s, m) => s + m.amount, 0)), 183)
  assert.ok(months.every((m) => !m.estimated))
  // weniger als zwei Ablesungen bzw. zu kurzer Abstand: nichts
  assert.equal(consumption({ readings: [rd('2026-01-01', 5)] }, '2026-01-01', '2026-12-31'), null)
  assert.equal(consumption({ readings: [rd('2026-01-01', 5), rd('2026-01-05', 6)] }, '2026-01-01', '2026-12-31'), null)
})

test('Hochrechnung am Rand: teilweise belegt → geschätzt mit Abdeckung', () => {
  const m = { kind: 'power', readings: [rd('2026-03-01', 1000), rd('2026-09-01', 2840)] } // 1840 kWh in 184 Tagen = 10 je Tag
  const y = consumption(m, '2026-01-01', '2026-12-31')
  assert.equal(Math.round(y.amount), 3650)
  assert.equal(y.estimated, true)
  assert.equal(y.coverage, 0.5)
  assert.equal(lastReading(m).date, '2026-09-01')
})

test('Zählertausch: Endstand alt und Anfang neu, Verbrauch läuft durch', () => {
  // alter Zähler endet am 1.4. bei 5900, der neue beginnt bei 0 und steht am 1.7. bei 910
  const t = { kind: 'power', readings: [rd('2026-01-01', 5000), rd('2026-04-01', 0, { swap: true, old: 5900 }), rd('2026-07-01', 910)] }
  assert.deepEqual(meterPoints(t).map((p) => p.cum), [5000, 5900, 6810])
  assert.equal(Math.round(consumption(t, '2026-01-02', '2026-07-01').amount), 1810)
  // neuer Stand nach dem Tausch wird mit dem neuen Zähler verglichen
  assert.deepEqual(readingProblems(t, { date: '2026-08-01', value: 1200 }, '2026-12-01'), [])
  assert.match(readingProblems(t, { date: '2026-08-01', value: 800 }, '2026-12-01')[0].text, /Kleiner als der Stand vom 01\.07\.2026/)
  // vor dem Tausch gilt der Endstand des alten Zählers als Obergrenze
  assert.match(readingProblems(t, { date: '2026-03-01', value: 6000 }, '2026-12-01')[0].text, /Größer als der spätere Stand vom 01\.04\.2026 \(5\s900 kWh\)/)
})

test('Summen für den Bericht: je Bereich, Gas in kWh, wenig belegte Zähler zählen nicht', () => {
  const gas = { id: 'g', kind: 'gas', readings: [rd('2025-12-31', 2000), rd('2026-12-31', 3000)] }
  const heat = { id: 'f', kind: 'heat', readings: [rd('2025-12-31', 0), rd('2026-12-31', 4000)] }
  const short = { id: 'p', kind: 'power', readings: [rd('2026-11-01', 0), rd('2026-12-01', 300)] } // 1 Monat → unter 30 %
  const t = yearTotals([WATER, gas, heat, short], 2026)
  assert.equal(t.water.amount, 183)
  assert.equal(t.water.estimated, false)
  assert.equal(t.heat.amount, 1000 * 10.5 + 4000)
  assert.equal(t.heat.meters, 2)
  assert.equal(t.power, null)
  assert.equal(yearTotals([{ ...gas, factor: 11.2 }], 2026).heat.amount, 11200)
})

test('Neuer Stand: Fehler und Warnungen', () => {
  const today = '2027-01-10'
  assert.deepEqual(readingProblems(WATER, { date: '', value: '' }, today).map((p) => p.level), ['error', 'error'])
  assert.match(readingProblems(WATER, { date: '2027-02-01', value: 300 }, today)[0].text, /Zukunft/)
  const lower = readingProblems(WATER, { date: '2027-01-05', value: 280 }, today)
  assert.equal(lower[0].level, 'error')
  assert.match(lower[0].text, /Kleiner als der Stand vom 31\.12\.2026 \(283 m³\).*Zählertausch/)
  assert.match(readingProblems(WATER, { date: '2026-03-01', value: 200 }, today)[0].text, /Größer als der spätere Stand vom 30\.06\.2026/)
  assert.deepEqual(readingProblems(WATER, { date: '2027-01-05', value: 286 }, today), [])
  // ungewöhnlich hoch: ~0,5 m³ je Tag üblich, jetzt 5 je Tag
  const w = readingProblems(WATER, { date: '2027-01-10', value: 333 }, today)
  assert.equal(w[0].level, 'warning')
  assert.match(w[0].text, /Ungewöhnlich hoher Verbrauch/)
  // Zählertausch braucht den Endstand des alten Zählers
  assert.match(readingProblems(WATER, { date: '2027-01-05', value: 0, swap: true }, today)[0].text, /Endstand des alten Zählers/)
  assert.deepEqual(readingProblems(WATER, { date: '2027-01-05', value: 0, swap: true, old: 285 }, today), [])
})

test('Erinnerung: aktive Zähler ohne Ablesung seit dem Abstand', () => {
  const list = [WATER, { id: 'n', kind: 'power', readings: [] }, { id: 'i', kind: 'gas', active: false, readings: [] }, { id: 'q', kind: 'heat', interval: 90, readings: [rd('2026-11-01', 5)] }]
  assert.deepEqual(dueMeters(list, '2027-01-15').map((x) => x.meter.id), ['n'])
  assert.deepEqual(dueMeters(list, '2027-01-30').map((x) => x.meter.id), ['w', 'n', 'q'])
})

test('Ablesen vom Foto: Anfrage ohne Namen, Antwort geprüft', () => {
  const req = meterKiRequest({ mediaType: 'image/jpeg', data: 'AAAA' }, WATER)
  assert.equal(req.messages[0].content[0].type, 'image')
  assert.match(req.messages[0].content[1].text, /Wasser, Einheit m³/)
  assert.ok(!JSON.stringify(req).includes('Büro'), 'Bezeichnung nicht an die KI')
  const ok = checkMeterKi({ stand: '290,25', zaehlernummer: 'W-4711', einheit: 'm³', sicher: true, hinweis: '' }, WATER, { date: '2027-01-05', today: '2027-01-10' })
  assert.deepEqual([ok.value, ok.sure, ok.problems], [290.25, true, []])
  const other = checkMeterKi({ stand: '12', zaehlernummer: 'X-999', einheit: '', sicher: false, hinweis: 'Spiegelung' }, WATER, { date: '2027-01-05', today: '2027-01-10' })
  assert.equal(other.value, 12)
  assert.ok(other.problems.some((p) => /Zählernummer X-999.*W-4711/.test(p)))
  assert.ok(other.problems.some((p) => /Kleiner als der Stand/.test(p)))
  assert.ok(other.problems.some((p) => /nicht sicher/.test(p)))
  assert.equal(checkMeterKi({ stand: '', zaehlernummer: '', einheit: '', sicher: false, hinweis: '' }, WATER).value, null)
})

test('Zähler außer Betrieb und Nachfolger: keine Hochrechnung über den Wechsel hinaus', () => {
  // Umzug Ende Mai: alter Zähler bis 31.05. (10 je Tag), neuer ab 01.06. (10 je Tag)
  const alt = { id: 'a', kind: 'water', active: false, readings: [rd('2025-12-31', 0), rd('2026-05-31', 1510)] }
  const neu = { id: 'n', kind: 'water', readings: [rd('2026-06-01', 0), rd('2026-12-31', 2130)] }
  const altJahr = consumption(alt, '2026-01-01', '2026-12-31')
  assert.equal(Math.round(altJahr.amount), 1510, 'nicht bis Jahresende hochgerechnet')
  assert.equal(altJahr.estimated, false)
  assert.equal(consumption(alt, '2027-01-01', '2027-12-31'), null, 'außer Betrieb: im Folgejahr nichts')
  const t = yearTotals([alt, neu], 2026)
  assert.equal(Math.round(t.water.amount), 1510 + 2130, 'Summe ohne Doppelzählung')
  assert.equal(t.water.meters, 2)
})

test('Zählertausch: Endstand des alten Zählers wird gegen den Stand davor geprüft', () => {
  const m = { kind: 'water', readings: [rd('2026-03-31', 1500)] }
  assert.match(readingProblems(m, { date: '2026-06-30', value: 0, swap: true, old: 150 }, '2026-12-01')[0].text, /Endstand des alten Zählers ist kleiner als der Stand vom 31\.03\.2026/)
  assert.deepEqual(readingProblems(m, { date: '2026-06-30', value: 0, swap: true, old: 1620 }, '2026-12-01'), [])
})
