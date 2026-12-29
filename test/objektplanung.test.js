import { test } from 'node:test'
import assert from 'node:assert/strict'
import { absenceOn, missingByObject, objectHours, personWeek, regularSlots, weekTotals, withRegularAt } from '../src/core/objektplanung.js'

const inst = (key, objectId, { staff = 1, net = 120, start = 0, status = 'normal' } = {}) => ({ key, objectId, staff, net, start, status, date: '2026-12-29' })
const stateOf = (map) => ({ assigned: (key) => (map[key] || []).map((employeeId) => ({ employeeId })) })

test('Objektplanung: Soll, eingeteilt und fehlende Stunden je Objekt', () => {
  const week = [
    inst('a1', 'o1', { staff: 2, net: 120, start: 600 }),
    inst('a2', 'o1', { net: 90, start: 100 }),
    inst('a3', 'o1', { status: 'cancelled' }),
    inst('b1', 'o2', { net: 60 }),
    inst('c1', 'o3', { staff: 0 }),
  ]
  const state = stateOf({ a1: ['e1'], b1: ['e2', 'e3'] })
  const rows = objectHours(week, state)
  const o1 = rows.get('o1')
  assert.deepEqual([o1.soll, o1.ist, o1.missing], [330, 120, 210])
  assert.deepEqual(o1.open.map((x) => [x.inst.key, x.missing]), [['a2', 1], ['a1', 1]])
  // mehr eingeteilt als gebraucht zählt nicht doppelt
  assert.deepEqual([rows.get('o2').soll, rows.get('o2').ist, rows.get('o2').missing], [60, 60, 0])
  assert.equal(rows.has('o3'), false)
  assert.deepEqual(missingByObject(week, state).map((r) => r.objectId), ['o1'])
  assert.deepEqual(weekTotals(week, state), { soll: 390, ist: 180, missing: 210, objects: 1 })
})

test('Objektplanung: Woche einer Person und Abwesenheit', () => {
  const week = [inst('a1', 'o1', { start: 900, net: 60 }), inst('a2', 'o2', { start: 100, net: 45 }), inst('a3', 'o2', { status: 'cancelled' })]
  const state = stateOf({ a1: ['e1'], a2: ['e1'], a3: ['e1'] })
  const p = personWeek(week, state, 'e1')
  assert.deepEqual(p.list.map((i) => i.key), ['a2', 'a1'])
  assert.equal(p.minutes, 105)
  const abs = [{ employeeId: 'e1', from: '2026-12-28', to: '2026-12-30', type: 'Krankenstand' }]
  assert.equal(absenceOn(abs, 'e1', '2026-12-29')?.type, 'Krankenstand')
  assert.equal(absenceOn(abs, 'e1', '2026-12-31'), null)
  assert.equal(absenceOn(abs, 'e2', '2026-12-29'), null)
})

test('Objektplanung: Stammkraft-Plätze für die Auswahllisten', () => {
  assert.deepEqual(regularSlots({ staff: 2, regulars: ['e1'] }), ['e1', ''])
  assert.deepEqual(regularSlots({ staff: 1, regulars: ['e1', 'e2'] }), ['e1', 'e2'])
  assert.deepEqual(regularSlots({}), [''])
  assert.deepEqual(withRegularAt({ staff: 2, regulars: ['e1'] }, 1, 'e2'), ['e1', 'e2'])
  assert.deepEqual(withRegularAt({ staff: 2, regulars: ['e1', 'e2'] }, 0, ''), ['e2'])
  assert.deepEqual(withRegularAt({ staff: 2, regulars: ['e1', 'e2'] }, 1, 'e1'), ['e1'])
})
