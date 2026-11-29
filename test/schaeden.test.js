// Schadensfälle (core/schaeden.js): Nummer, Prüfung, Summen, Meldung an die Versicherung nur über dem Selbstbehalt, nächste
// Schritte, Stand, Auswertung je Jahr und Ursache, Filter, Schadensmeldung als PDF. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { caseProblem, filterCases, nextNo, nextSteps, suggestStatus, totals, worthClaim, yearStats } from '../src/core/schaeden.js'
import { damageDocument, damagePdfName } from '../src/export/schaden-pdf.js'

const TODAY = '2026-11-29'
const base = { id: 's1', no: 'SCH-2026-001', objectId: 'o1', date: '2026-11-20', title: 'Parkett verfärbt', cause: 'reinigungsmittel', estimate: 1800, status: 'gemeldet', insurance: { insurer: 'Beispiel Versicherung', policyNo: 'P-123', deductible: 300 }, costs: [], employeeIds: ['e1'] }

test('Nummer, Prüfung, Summen', () => {
  assert.equal(nextNo([{ no: 'SCH-2026-001' }, { no: 'SCH-2026-007' }, { no: 'SCH-2025-099' }], '2026'), 'SCH-2026-008')
  assert.equal(nextNo([], '2027'), 'SCH-2027-001')
  assert.equal(caseProblem(base, TODAY), '')
  assert.match(caseProblem({ ...base, title: '' }), /beschädigt/)
  assert.match(caseProblem({ ...base, date: '2026-12-24' }, TODAY), /Zukunft/)
  assert.match(caseProblem({ ...base, cause: '' }), /Ursache/)
  const c = { ...base, costs: [{ amount: 1200 }, { amount: '450,50' }], insurance: { ...base.insurance, paid: 1350.5 } }
  assert.deepEqual(totals(c), { costs: 1650.5, paid: 1350.5, deductible: 300, own: 300, estimate: 1800 })
})

test('Versicherung melden nur über dem Selbstbehalt; nächste Schritte; Stand', () => {
  assert.ok(worthClaim(base))
  assert.ok(!worthClaim({ ...base, estimate: 200 }))
  assert.deepEqual(nextSteps(base, { today: TODAY }).map((s) => [s.kind, s.level]), [['melden', 'rot'], ['kunde', 'gelb']])
  assert.deepEqual(nextSteps({ ...base, date: '2026-11-28' }, { today: TODAY }).map((s) => s.kind), ['kunde'], 'erst nach 3 Tagen')
  assert.deepEqual(nextSteps({ ...base, estimate: 100 }, { today: TODAY }).map((s) => s.kind), ['kunde'], 'unter dem Selbstbehalt keine Meldung nötig')
  const reported = { ...base, customerInformedAt: '2026-11-21', status: 'versicherung', insurance: { ...base.insurance, reportedAt: '2026-10-01' } }
  assert.deepEqual(nextSteps(reported, { today: TODAY }).map((s) => s.kind), ['nachfragen'])
  assert.deepEqual(nextSteps({ ...reported, status: 'abgeschlossen' }, { today: TODAY }), [])
  assert.equal(suggestStatus({ ...base, insurance: { reportedAt: '2026-11-21' } }), 'versicherung')
  assert.equal(suggestStatus({ ...base, insurance: { reportedAt: '2026-11-21', paid: 500 } }), 'reguliert')
  assert.equal(suggestStatus({ ...base, status: 'abgelehnt', insurance: { paid: 500 } }), 'abgelehnt')
})

test('Auswertung je Jahr und Ursache, Filter', () => {
  const list = [
    { ...base, costs: [{ amount: 1000 }], insurance: { paid: 700 } },
    { ...base, id: 's2', no: 'SCH-2026-002', cause: 'glas', status: 'abgeschlossen', date: '2026-03-01', costs: [{ amount: 200 }] },
    { ...base, id: 's3', no: 'SCH-2025-001', date: '2025-05-01', costs: [{ amount: 999 }] },
  ]
  const s = yearStats(list, '2026')
  assert.deepEqual([s.count, s.open, s.costs, s.paid, s.own], [2, 1, 1200, 700, 500])
  assert.deepEqual(s.byCause.map((x) => [x.id, x.count, x.own]), [['reinigungsmittel', 1, 300], ['glas', 1, 200]])
  assert.deepEqual(filterCases(list).map((c) => c.id), ['s1', 's3'])
  assert.deepEqual(filterCases(list, { status: 'alle', year: '2026' }).map((c) => c.id), ['s1', 's2'])
})

test('Schadensmeldung als PDF', () => {
  const c = { ...base, description: 'Falsches Mittel auf Eiche geölt', costs: [{ kind: 'reparatur', text: 'Abschleifen', amount: 1200, date: '2026-11-25' }], measure: 'Einschulung Holzböden' }
  const text = JSON.stringify(damageDocument({ c, object: { name: 'Büro Schallmoos', address: 'Musterweg 1, 5020 Salzburg' }, company: { name: 'Reinigung Beispiel GmbH' } }).content)
  for (const s of ['Schadensmeldung', 'Beispiel Versicherung', 'P-123', 'Parkett verfärbt', 'Reinigungsmittel', 'Falsches Mittel auf Eiche geölt', 'Abschleifen', 'Einschulung Holzböden', '1 Mitarbeiter:in(nen) der Reinigung']) assert.ok(text.includes(s), s)
  assert.ok(!text.includes('e1'), 'keine Kennungen von Personen')
  assert.equal(damagePdfName(c), 'Schadensmeldung_SCH-2026-001_2026-11-20.pdf')
})
