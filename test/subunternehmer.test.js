// Subunternehmer (core/subunternehmer.js): Prüfung der Firma, Nachweise mit Ablauf (HFU-Liste aus dem Prüfdatum), Ampel,
// Einsetzbarkeit, Hinweise für „Zu erledigen“ (eingesetzt: dringend), Kosten aus den Eingangsrechnungen. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { activeAssignments, alerts, companyProblem, compliance, costsByYear, docValidUntil, usable } from '../src/core/subunternehmer.js'

const TODAY = '2026-11-29'
const doc = (type, extra = {}) => ({ id: `${type}-${extra.at || 'a'}`, type, at: extra.at || '2026-01-01T00:00:00Z', ...extra })
const firm = (docs, extra = {}) => ({ id: 'f1', name: 'Glas Profi GmbH', status: 'aktiv', docs, assignments: [], ...extra })

test('Firma prüfen', () => {
  assert.equal(companyProblem(firm([])), '')
  assert.match(companyProblem({ name: '' }), /Namen/)
  assert.match(companyProblem({ name: 'X', uid: '123' }), /UID/)
  assert.equal(companyProblem({ name: 'X', uid: 'ATU12345678' }), '')
  assert.match(companyProblem({ name: 'X', contact: { email: 'kaputt' } }), /E-Mail/)
})

test('Nachweise: Pflicht, Ablauf, HFU-Liste ein Monat ab Abfrage, jüngster zählt', () => {
  assert.equal(docValidUntil(doc('hfu', { checkedAt: '2026-11-10' })), '2026-12-10')
  assert.equal(docValidUntil(doc('hfu', { checkedAt: '2026-01-31' })), '2026-02-28')
  assert.equal(docValidUntil(doc('gewerbe')), '')
  const none = compliance(firm([]), TODAY)
  assert.deepEqual([none.ok, none.missing], [false, ['gewerbe', 'haftpflicht']])
  const docs = [doc('gewerbe'), doc('haftpflicht', { validUntil: '2026-12-15' }), doc('finanzamt', { validUntil: '2026-10-01' }), doc('hfu', { checkedAt: '2026-11-20' })]
  const c = compliance(firm(docs), TODAY)
  assert.deepEqual([c.ok, c.missing, c.expired, c.expiring.map((e) => e.type)], [true, [], ['finanzamt'], ['haftpflicht', 'hfu']], 'abgelaufene Unbedenklichkeit ist kein Pflicht-Nachweis')
  const renewed = compliance(firm([...docs, doc('haftpflicht', { at: '2026-11-28T00:00:00Z', validUntil: '2027-12-31' })]), TODAY)
  assert.deepEqual(renewed.expiring.map((e) => e.type), ['hfu'], 'neuer Nachweis ersetzt den alten')
  assert.deepEqual(usable(firm(docs), TODAY), { ok: true, reason: '' })
  assert.match(usable(firm([doc('gewerbe'), doc('haftpflicht', { validUntil: '2026-11-01' })]), TODAY).reason, /abgelaufen: Betriebshaftpflicht/)
  assert.match(usable(firm(docs, { status: 'gesperrt', blockReason: 'Qualität' }), TODAY).reason, /gesperrt: Qualität/)
})

test('Hinweise: eingesetzt und Pflicht-Nachweis fehlt bzw. abgelaufen → dringend; Einsätze heute; Kosten', () => {
  const active = firm([doc('gewerbe'), doc('haftpflicht', { validUntil: '2026-11-01' })], { assignments: [{ id: 'a1', objectId: 'o1', from: '2026-01-01' }] })
  const idle = firm([doc('haftpflicht', { validUntil: '2026-12-01' })], { id: 'f2', name: 'Alpen Reinigung' })
  const list = alerts([active, idle], TODAY)
  assert.deepEqual(list.map((x) => [x.level, x.text]), [
    ['rot', 'Glas Profi GmbH: Betriebshaftpflichtversicherung abgelaufen – Firma ist eingesetzt'],
    ['gelb', 'Alpen Reinigung: Betriebshaftpflichtversicherung gültig bis 01.12.2026'],
  ], 'nicht eingesetzt: fehlende Gewerbeberechtigung kein Hinweis')
  assert.deepEqual(alerts([{ ...active, status: 'gesperrt' }], TODAY), [])
  assert.equal(activeAssignments([active, { ...idle, assignments: [{ id: 'x', from: '2027-01-01' }] }], TODAY).length, 1)
  const inv = [
    { supplierId: 's1', date: '2026-03-01', groups: [{ net: 1000, vat: 200 }] },
    { supplierId: 's1', date: '2025-03-01', groups: [{ net: 500, vat: 100 }] },
    { supplierId: 's1', date: '2026-04-01', cancelled: true, groups: [{ net: 9, vat: 1 }] },
    { supplierId: 's2', date: '2026-03-01', groups: [{ net: 9, vat: 1 }] },
  ]
  assert.deepEqual(costsByYear({ supplierId: 's1' }, inv), { 2026: 1200, 2025: 600 })
  assert.deepEqual(costsByYear({}, inv), {})
})

test('in der Planung: vergebene Leistungen nicht offen, gesperrte Firma gibt sie zurück, Prüfregel bei eigener Einteilung', async () => {
  const { externalOn, plannedExternals } = await import('../src/core/subunternehmer.js')
  const { buildInstances, PlanState } = await import('../src/core/plan.js')
  const companies = [
    { id: 'c1', name: 'Glas GmbH', status: 'aktiv', assignments: [{ objectId: 'o1', from: '2026-12-01', to: '2026-12-31', taskIds: ['t1'] }, { objectId: 'o1', from: '2026-12-01' }] },
    { id: 'c2', name: 'Gesperrt KG', status: 'gesperrt', assignments: [{ objectId: 'o1', from: '2026-12-01', taskIds: ['t2'] }] },
  ]
  const ext = plannedExternals(companies)
  assert.deepEqual(ext, [{ taskId: 't1', companyId: 'c1', name: 'Glas GmbH', from: '2026-12-01', to: '2026-12-31' }])
  assert.equal(externalOn(ext, 't1', '2026-11-30'), null)
  assert.equal(externalOn(ext, 't1', '2026-12-15').companyId, 'c1')
  assert.equal(externalOn(ext, 't1', '2027-01-01'), null)
  const tasks = [
    { id: 't1', objectId: 'o1', label: 'Glas', start: '08:00', end: '10:00', staff: 2, recurrence: { type: 'weekly', weekdays: [2] } },
    { id: 't2', objectId: 'o1', label: 'Boden', start: '10:00', end: '12:00', staff: 1, recurrence: { type: 'weekly', weekdays: [2] } },
  ]
  const { DEFAULT_RULES } = await import('../src/core/rules.js')
  const insts = buildInstances({ objects: [{ id: 'o1', name: 'Büro' }], tasks, externals: ext }, '2026-11-30', '2026-12-13', new Map(), DEFAULT_RULES)
  const glas = insts.filter((i) => i.taskId === 't1')
  assert.deepEqual(glas.map((i) => [i.date, i.staff, i.external?.name || null]), [['2026-12-01', 0, 'Glas GmbH'], ['2026-12-08', 0, 'Glas GmbH']])
  assert.ok(insts.filter((i) => i.taskId === 't2').every((i) => i.staff === 1 && !i.external), 'gesperrte Firma: Leistung bleibt bei uns')
  const state = new PlanState(insts, { [glas[0].key]: [{ employeeId: 'e1' }] })
  const { validatePlan, createContext } = await import('../src/core/rules.js')
  const ctx = createContext({ employees: [{ id: 'e1', name: 'A', type: 'Teilzeit', weeklyHours: 20, availability: {} }], objects: [{ id: 'o1', name: 'Büro' }], rules: {} }, new Map())
  const v = validatePlan(ctx, state, insts, { from: '2026-11-30', to: '2026-12-06' })
  assert.ok(v.issues.some((i) => i.code === 'EXTERN' && /Glas GmbH/.test(i.message)), JSON.stringify(v.issues.map((i) => i.code)))
  assert.ok(!v.issues.some((i) => i.code === 'OPEN' && i.keys[0] === glas[0].key))
})
