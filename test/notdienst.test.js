import { test } from 'node:test'
import assert from 'node:assert/strict'
import { durationText, entryProblem, filterEntries, minutesBetween, nextNo, overdue, prepare, times, yearStats } from '../src/core/notdienst.js'

const base = { id: 'n1', objectId: 'o1', callAt: '2026-12-27T22:40', description: 'Wasser im Keller', category: 'wasser' }

test('Notdienst: Zeiten, Reaktion und Dauer', () => {
  assert.equal(minutesBetween('2026-12-27T22:40', '2026-12-28T00:05'), 85)
  assert.equal(minutesBetween('2026-12-27T22:40', ''), null)
  assert.deepEqual(times({ ...base, arrivedAt: '2026-12-27T23:15', doneAt: '2026-12-28T01:00' }), { reaction: 35, duration: 105 })
  assert.equal(durationText(85), '1 h 25 min')
  assert.equal(durationText(60), '1 h')
  assert.equal(durationText(40), '40 min')
  assert.equal(durationText(null), '–')
})

test('Notdienst: Nummern je Jahr fortlaufend', () => {
  assert.equal(nextNo([], '2026'), 'ND-2026-001')
  assert.equal(nextNo([{ no: 'ND-2026-007' }, { no: 'ND-2025-012' }, { no: 'ND-2026-003' }], '2026'), 'ND-2026-008')
  const saved = prepare({ ...base, caller: { name: ' Frau Moser ' }, employeeIds: ['e1', 'e1'] }, { entries: [{ id: 'x', no: 'ND-2026-001' }], now: '2026-12-27T22:50:00Z', user: 'Petra' })
  assert.equal(saved.no, 'ND-2026-002')
  assert.equal(saved.caller.name, 'Frau Moser')
  assert.deepEqual(saved.employeeIds, ['e1'])
  assert.equal(saved.status, 'offen')
  assert.equal(saved.createdBy, 'Petra')
  // beim erneuten Speichern bleibt die Nummer
  assert.equal(prepare({ ...saved, description: 'neu' }, { entries: [saved], now: 'x' }).no, 'ND-2026-002')
  assert.equal(prepare({ ...base, category: 'quatsch' }).category, 'sonstiges')
})

test('Notdienst: Prüfung vor dem Speichern', () => {
  assert.match(entryProblem({ ...base, objectId: '' }), /Objekt/)
  assert.match(entryProblem({ ...base, callAt: '2026-12-27' }), /Uhrzeit/)
  assert.match(entryProblem({ ...base, description: ' ' }), /beschreiben/)
  assert.match(entryProblem({ ...base, arrivedAt: '2026-12-27T22:00' }), /vor dem Anruf/)
  assert.match(entryProblem({ ...base, arrivedAt: '2026-12-27T23:00', doneAt: '2026-12-27T22:59' }), /vor der Ankunft/)
  assert.match(entryProblem({ ...base, status: 'erledigt' }), /was gemacht wurde/)
  assert.equal(entryProblem({ ...base, status: 'erledigt', measures: 'Haupthahn zu, Installateur verständigt' }), '')
})

test('Notdienst: Filter, Jahreszahlen und Überfälliges', () => {
  const list = [
    { ...base, id: 'a', status: 'erledigt', billable: true, arrivedAt: '2026-12-27T23:10' }, // Sonntag 22:40 → außerhalb
    { ...base, id: 'b', objectId: 'o2', callAt: '2026-12-29T10:00', category: 'tuer', status: 'offen', arrivedAt: '2026-12-29T10:30' }, // Dienstag 10 Uhr
    { ...base, id: 'c', callAt: '2025-03-01T08:00', status: 'erledigt' },
  ]
  assert.deepEqual(filterEntries(list, { year: '2026' }).map((e) => e.id), ['b', 'a'])
  assert.deepEqual(filterEntries(list, { status: 'offen' }).map((e) => e.id), ['b'])
  assert.deepEqual(filterEntries(list, { objectId: 'o1' }).map((e) => e.id), ['a', 'c'])
  const st = yearStats(list, '2026')
  assert.equal(st.count, 2)
  assert.equal(st.open, 1)
  assert.equal(st.billable, 1)
  assert.equal(st.avgReaction, 30)
  assert.equal(st.offHours, 1)
  assert.deepEqual(st.byCategory.map((x) => x.id), ['wasser', 'tuer'])
  assert.deepEqual(overdue(list, '2026-12-30T11:00').map((e) => e.id), ['b'])
  assert.deepEqual(overdue(list, '2026-12-29T20:00').map((e) => e.id), [])
})
