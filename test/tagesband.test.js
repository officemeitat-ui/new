// Tagesband der Übersicht (core/tagesband.js): Personen je halbe Stunde, Soll laut Plan, offene Plätze,
// Spitze; entfallene Einsätze, Subunternehmer und andere Tage zählen nicht. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { tagesband, uhrzeit } from '../src/core/tagesband.js'

const inst = (key, objectId, startTime, endTime, staff = 1, extra = {}) => ({ key, objectId, date: '2026-12-29', startTime, endTime, staff, status: 'normal', external: null, ...extra })
const stateOf = (map) => ({ assigned: (key) => (map[key] || []).map((employeeId) => ({ employeeId })) })

test('zählt Personen und Soll je halbe Stunde, früh und abends', () => {
  const instances = [
    inst('a', 'o1', '06:00', '08:30', 2),
    inst('b', 'o2', '07:00', '09:00', 1),
    inst('c', 'o1', '18:00', '20:00', 1),
  ]
  const band = tagesband(instances, stateOf({ a: ['e1', 'e2'], b: [], c: ['e1'] }), '2026-12-29')
  const at = (hhmm) => band.slots.find((s) => uhrzeit(s.t) === hhmm)
  assert.deepEqual([at('06:00').need, at('06:00').have], [2, 2])
  assert.deepEqual([at('07:00').need, at('07:00').have], [3, 2])
  assert.deepEqual([at('08:30').need, at('08:30').have], [1, 0])
  assert.deepEqual([at('12:00').need, at('12:00').have], [0, 0])
  assert.deepEqual([at('19:30').need, at('19:30').have], [1, 1])
  assert.equal(band.einsaetze, 3)
  assert.equal(band.objekte, 2)
  assert.equal(band.personen, 2)
  assert.equal(band.offen, 1)
  assert.deepEqual(band.spitze, { t: 6 * 60, have: 2 })
})

test('lässt entfallene Einsätze, Subunternehmer und andere Tage weg', () => {
  const instances = [
    inst('a', 'o1', '06:00', '08:00', 1, { status: 'cancelled' }),
    inst('b', 'o2', '06:00', '08:00', 0, { external: { name: 'Fremdfirma' } }),
    inst('c', 'o3', '06:00', '08:00', 1, { date: '2026-12-30' }),
  ]
  const band = tagesband(instances, stateOf({}), '2026-12-29')
  assert.equal(band.einsaetze, 0)
  assert.equal(band.spitze, null)
  assert.ok(band.slots.every((s) => s.need === 0 && s.have === 0))
})

test('Nachtdienst über Mitternacht endet am Tagesende, mehr Eingeteilte als nötig zählen nicht doppelt', () => {
  const band = tagesband([inst('n', 'o1', '22:00', '02:00', 1)], stateOf({ n: ['e1', 'e2'] }), '2026-12-29')
  const last = band.slots[band.slots.length - 1]
  assert.equal(uhrzeit(last.t), '23:30')
  assert.deepEqual([last.need, last.have], [1, 1])
  assert.equal(band.personen, 2)
  assert.equal(band.offen, 0)
})
