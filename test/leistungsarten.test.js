import { test } from 'node:test'
import assert from 'node:assert/strict'

import { areaOfTask, fromTemplate, seasonText, serviceOf, SERVICES, servicesIn, tasksIn, TEMPLATES } from '../src/core/leistungsarten.js'
import { taskOccursOn } from '../src/core/recurrence.js'

test('Leistungsarten: Art und Bereich einer Leistung', () => {
  assert.equal(serviceOf({ service: 'rasen' }), 'rasen')
  assert.equal(serviceOf({ service: 'gibtsnicht' }), '')
  assert.equal(areaOfTask({}), 'innen')
  assert.equal(areaOfTask({ service: 'hecke' }), 'gruen')
  assert.equal(areaOfTask({ service: 'rigolen' }), 'aussen')
  assert.deepEqual(servicesIn('aussen').map(([id]) => id), ['aussenreinigung', 'kanal', 'rigolen', 'regenrinnen', 'muellraum'])
  assert.deepEqual(servicesIn('gruen').map(([id]) => id), ['rasen', 'hecke', 'unkraut'])
  assert.deepEqual(servicesIn('innen').map(([, l]) => l), ['Innenreinigung', 'Fensterreinigung'])
  for (const id of Object.keys(SERVICES)) assert.ok(TEMPLATES[id], `Vorlage für ${id}`)
  const tasks = [{ objectId: 'o', service: 'rasen' }, { objectId: 'o' }, { objectId: 'o', service: 'hecke', archived: true }, { objectId: 'x', service: 'rasen' }]
  assert.equal(tasksIn(tasks, 'o', 'gruen').length, 1)
  assert.equal(tasksIn(tasks, 'o', 'innen').length, 1)
  assert.equal(tasksIn(tasks, 'o', 'gruen', 'hecke').length, 0)
})

test('Leistungsarten: Vorlage mit Saison, Saison im Rhythmus', () => {
  const t = fromTemplate('rasen', { objectId: 'o1', anchor: '2027-03-29', regulars: ['e1'] })
  assert.equal(t.label, 'Rasenschnitt')
  assert.equal(t.service, 'rasen')
  assert.equal(`${t.start}–${t.end}`, '08:00–09:30')
  assert.equal(t.outdoor, true)
  assert.deepEqual(t.regulars, ['e1'])
  assert.deepEqual(t.recurrence.months, [4, 5, 6, 7, 8, 9, 10])
  assert.ok(!taskOccursOn(t, '2027-03-31'), 'März: außerhalb der Saison')
  assert.ok(taskOccursOn(t, '2027-04-14'), 'April, 2. Woche nach dem Anker')
  assert.ok(!taskOccursOn(t, '2027-04-07'), 'dazwischen (14-tägig)')
  const hecke = fromTemplate('hecke', { objectId: 'o1', anchor: '2027-03-29' })
  assert.equal(hecke.recurrence.anchor, '2027-03-01')
  assert.ok(taskOccursOn(hecke, '2027-06-08'), '2. Dienstag im Juni')
  assert.ok(!taskOccursOn(hecke, '2027-07-13'), 'Juli nicht')
  assert.equal(fromTemplate('innen', { anchor: '2027-01-04' }).outdoor, undefined)
})

test('Leistungsarten: Saison als Text', () => {
  assert.equal(seasonText([4, 5, 6, 7, 8, 9, 10]), 'Apr–Okt')
  assert.equal(seasonText([6, 9]), 'Jun, Sep')
  assert.equal(seasonText([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]), '')
  assert.equal(seasonText([]), '')
  assert.equal(seasonText([11, 12, 1]), 'Jän, Nov, Dez')
  assert.equal(seasonText([5, 6]), 'Mai, Jun')
})
