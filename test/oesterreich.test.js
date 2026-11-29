// Österreich (core/oesterreich.js): Lohntafeln mit Gültigkeit, Prüfung gegen den KV, Sonderzahlungen mit Rückstellung,
// Urlaubsrückstellung, Prüfmappe. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { addWageVersion, csv, dueWages, kvCheck, monthWage, PRUEFMAPPE, removeWageVersion, specialPayments, staffList, vacationReserve, wageAt, wageDiff, wageHistory, wagesAt, wageVersionProblem, yearShare } from '../src/core/oesterreich.js'

const rules = { wages: { 1: 15.12, 6: 12.37 }, yearChecked: 2026 }

test('Lohntafeln: neue Fassung ab 1.1.2027, bisherige wird erste Fassung, Abrechnung nach Datum', () => {
  assert.equal(wageVersionProblem({ from: '', wages: { 1: 15 } }), 'Bitte das Datum angeben, ab dem die Löhne gelten.')
  assert.match(wageVersionProblem({ from: '2027-01-01', wages: { 1: 'x' } }), /Lohngruppe 1/)
  const r = addWageVersion(rules, { from: '2027-01-01', wages: { 1: 15.6, 6: 12.8 }, note: 'KV 2027' }, { today: '2026-12-10', at: 't', by: 'Büro' })
  assert.deepEqual(wageHistory(r).map((h) => h.from), ['2026-01-01', '2027-01-01'])
  assert.deepEqual(r.wages, { 1: 15.12, 6: 12.37 }, 'heute gilt noch die alte Tafel')
  assert.equal(wagesAt(r, '2027-01-01')[1], 15.6)
  assert.equal(wageAt({ wageGroup: '6' }, r, '2026-12-31'), 12.37)
  assert.equal(wageAt({ wageGroup: '6' }, r, '2027-02-01'), 12.8)
  assert.equal(wageAt({ wageGroup: '6', hourlyWage: 14 }, r, '2027-02-01'), 14)
  assert.deepEqual(dueWages(r, '2026-12-31'), null)
  assert.deepEqual(dueWages(r, '2027-01-02'), { 1: 15.6, 6: 12.8 }, 'am 1.1. fällig')
  assert.match(wageVersionProblem({ from: '2027-01-01', wages: { 1: 16 } }, r), /schon eine Lohntafel/)
  assert.deepEqual(wageDiff(rules.wages, wagesAt(r, '2027-01-01')), [{ group: '1', before: 15.12, after: 15.6, pct: 3.2 }, { group: '6', before: 12.37, after: 12.8, pct: 3.5 }])
  const back = removeWageVersion(r, '2027-01-01', { today: '2027-01-05' })
  assert.deepEqual(wageHistory(back).map((h) => h.from), ['2026-01-01'])
  assert.equal(removeWageVersion(back, '2026-01-01', { today: '2027-01-05' }), back, 'die einzige bleibt')
  const now = addWageVersion(rules, { from: '2026-07-01', wages: { 1: 15.3, 6: 12.5 } }, { today: '2026-11-29' })
  assert.equal(now.wages[6], 12.5, 'gilt schon: wird die aktuelle Tafel')
})

test('Prüfung gegen den KV: unter dem KV, ohne Lohngruppe, unbekannte Gruppe; Ausgeschiedene nicht', () => {
  const emps = [
    { id: 'a', name: 'A', wageGroup: '6', hourlyWage: 12 },
    { id: 'b', name: 'B', wageGroup: '6', hourlyWage: 13 },
    { id: 'c', name: 'C' },
    { id: 'd', name: 'D', wageGroup: '9' },
    { id: 'e', name: 'E', wageGroup: '6', hourlyWage: 10, exitDate: '2025-12-31' },
  ]
  assert.deepEqual(kvCheck(emps, rules, '2026-11-29').map((x) => [x.emp.id, x.art, x.diff]), [['a', 'unter', 0.37], ['c', 'ohne-gruppe', 0], ['d', 'gruppe-unbekannt', 0]])
})

test('Sonderzahlungen: Monatslohn × Anteil, Rückstellung steigt monatlich und fällt bei Auszahlung', () => {
  assert.equal(monthWage(12.37, 20), 1071.24)
  assert.equal(yearShare({ entryDate: '2026-07-01' }, 2026), 184 / 365)
  assert.equal(yearShare({ exitDate: '2025-12-31' }, 2026), 0)
  const emps = [{ id: 'a', wageGroup: '6', weeklyHours: 20 }, { id: 'b', wageGroup: '1', weeklyHours: 40, entryDate: '2026-07-01' }]
  const sp = specialPayments(emps, (e, d) => wageAt(e, rules, d), 2026, { nkPct: 30 })
  const a = sp.people.find((p) => p.emp.id === 'a')
  assert.deepEqual([a.monthWage, a.uz, a.wr, a.share], [1071.24, 1071.24, 1071.24, 1])
  const b = sp.people.find((p) => p.emp.id === 'b')
  assert.equal(b.wr, Math.round(monthWage(15.12, 40) * (184 / 365) * 100) / 100)
  assert.equal(sp.months.length, 12)
  const jun = sp.months[5]
  const nov = sp.months[10]
  assert.ok(sp.months[4].reserve > 0 && jun.paid > 0 && jun.reserve < sp.months[4].reserve)
  assert.ok(nov.paid > 0)
  assert.ok(Math.abs(sp.months[11].reserve) < 0.1, `Jahresende: Rückstellung aufgebraucht (${sp.months[11].reserve})`)
  assert.equal(sp.totals.cost, Math.round(sp.totals.gross * 1.3 * 100) / 100)
})

test('Urlaubsrückstellung und Prüfmappe', () => {
  const emps = [{ id: 'a', name: 'A', wageGroup: '6', weeklyHours: 20 }, { id: 'b', name: 'B', wageGroup: '1', weeklyHours: 40, exitDate: '2026-01-31' }]
  const v = vacationReserve(emps, (e) => ({ rest: e.id === 'a' ? 10 : 5 }), (e, d) => wageAt(e, rules, d), '2026-11-29', { nkPct: 30 })
  assert.deepEqual(v.people.map((p) => [p.emp.id, p.rest, p.perDay, p.amount]), [['a', 10, 49.48, 643.24]])
  assert.equal(v.total, 643.24)
  assert.ok(PRUEFMAPPE.every((p) => p.id && p.label && p.grundlage && p.view && ['ai', 'gplb', 'beide'].includes(p.kind)))
  const list = staffList([...emps, { id: 'c', name: 'C', wageGroup: '6', hourlyWage: 12, weeklyHours: 10 }], rules, '2026-11-29')
  assert.deepEqual(list.map((r) => [r.name, r.kv, r.unterKv]), [['A', 12.37, ''], ['B', 15.12, ''], ['C', 12.37, 'ja']])
  assert.equal(csv(list.slice(0, 1), [['Name', (r) => r.name], ['KV', (r) => r.kv], ['Text', () => 'a;b']]), 'Name;KV;Text\r\nA;12,37;"a;b"')
})
