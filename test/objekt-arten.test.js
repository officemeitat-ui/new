import { test } from 'node:test'
import assert from 'node:assert/strict'
import { accessOf, contactsOf, contactsProblem, hasKind, hoursPerMonth, kindsOf, kindSet, objectLoad, objectsOfKind, rhythmClass, secretProblem, tasksOfObject, timesPerMonth, withAccess, withContacts } from '../src/core/objekt-arten.js'

const weekly = (weekdays, everyWeeks = 1) => ({ type: 'weekly', weekdays, everyWeeks, anchor: '2026-12-28' })

test('Objekt-Art: ohne Angabe Unterhaltsreinigung, beide Arten möglich', () => {
  assert.deepEqual(kindsOf({}), ['unterhalt'])
  assert.equal(kindSet({}), false)
  assert.deepEqual(kindsOf({ kinds: ['liegenschaft', 'liegenschaft', 'quatsch'] }), ['liegenschaft'])
  assert.equal(hasKind({ kinds: ['unterhalt', 'liegenschaft'] }, 'liegenschaft'), true)
  const objects = [{ id: 'b', name: 'Wohnanlage B', kinds: ['liegenschaft'] }, { id: 'a', name: 'Büro A' }, { id: 'c', name: 'Alt', archived: true }]
  assert.deepEqual(objectsOfKind(objects, 'unterhalt').map((o) => o.id), ['a'])
  assert.deepEqual(objectsOfKind(objects, 'liegenschaft').map((o) => o.id), ['b'])
})

test('Ansprechpartner: früherer Text wird erster Eintrag, Speichern räumt auf', () => {
  assert.deepEqual(contactsOf({ contact: 'Frau Berger', proofEmail: 'hv@example.at' }).map((p) => [p.name, p.email]), [['Frau Berger', 'hv@example.at']])
  assert.deepEqual(contactsOf({ contact: 'alt', contacts: [] }), [])
  let n = 0
  const o = withContacts({ id: 'o1', contact: 'alt' }, [{ id: 'alt', name: ' Herr Huber ', phone: '0662 1234' }, { name: '', phone: '' }], () => `p${++n}`)
  assert.deepEqual(o.contacts, [{ id: 'p1', name: 'Herr Huber', role: '', phone: '0662 1234', email: '', note: '' }])
  assert.equal(o.contact, 'Herr Huber')
  assert.match(contactsProblem([{ name: '', phone: '0662 1' }]), /Namen/)
  assert.match(contactsProblem([{ name: 'X', email: 'kein-mail' }]), /E-Mail/)
  assert.equal(contactsProblem([{ name: 'X', email: 'x@example.at', phone: '+43 662 12 34' }]), '')
})

test('Zutritt: Schlüsselbuch zählt mit, Codes werden abgewiesen', () => {
  const keys = [
    { objectId: 'o1', kind: 'schluessel', holderId: 'e1' },
    { objectId: 'o1', kind: 'transponder', holderId: '' },
    { objectId: 'o1', kind: 'schluessel', status: 'verloren' },
    { objectId: 'o2', kind: 'schluessel' },
  ]
  const a = accessOf({ id: 'o1', access: { systems: ['alarm', 'unbekannt'], note: ' Alarm: Einweisung durch HV ' } }, keys)
  assert.deepEqual(a.systems, ['schluessel', 'alarm', 'transponder'])
  assert.deepEqual(a.keys, { total: 2, staff: 1, office: 1 })
  assert.equal(a.note, 'Alarm: Einweisung durch HV')
  assert.equal(accessOf({ id: 'o3', keys: [{ label: 'Haupttür' }] }, keys).keys.total, 1)
  assert.match(secretProblem('Alarmcode 4711'), /keine Codes/)
  assert.match(secretProblem('Passwort: geheim'), /keine Codes/)
  assert.match(secretProblem('PIN #0815'), /keine Codes/)
  assert.equal(secretProblem('Code hat die Objektleitung, Tresor links neben der Tür'), '')
  assert.deepEqual(withAccess({ id: 'o1' }, { systems: ['karte', 'karte', 'x'], note: ' ' }).access, { systems: ['karte'], note: '' })
})

test('Intervalle: Häufigkeit, Stunden im Monat, Einordnung und Reihenfolge', () => {
  const daily = { objectId: 'o1', label: 'Büro', recurrence: weekly([1, 2, 3, 4, 5]), start: '18:00', end: '20:00', staff: 2 }
  const twoWeeks = { objectId: 'o1', label: 'Außen', recurrence: weekly([4], 2), start: '13:30', end: '15:00', staff: 1 }
  const monthly = { objectId: 'o1', label: 'Fenster', recurrence: { type: 'monthly', mode: 'day', day: 1, everyMonths: 3 }, start: '08:00', end: '12:00', staff: 1 }
  const night = { objectId: 'o1', label: 'Nacht', recurrence: weekly([6]), start: '22:00', end: '02:00', staff: 1 }
  assert.equal(Math.round(timesPerMonth(daily) * 100) / 100, 21.67)
  assert.equal(hoursPerMonth(daily), 86.7)
  assert.equal(hoursPerMonth(twoWeeks), 3.3)
  assert.equal(hoursPerMonth(night), 17.3)
  assert.equal(timesPerMonth({ recurrence: { type: 'once', date: '2026-12-30' } }), 0)
  assert.deepEqual([daily, twoWeeks, monthly, night].map(rhythmClass), ['täglich', '14-tägig', 'seltener', 'wöchentlich'])
  assert.deepEqual(tasksOfObject([monthly, twoWeeks, night, daily, { objectId: 'o2', recurrence: weekly([1]) }], 'o1').map((t) => t.label), ['Büro', 'Nacht', 'Außen', 'Fenster'])
  assert.deepEqual(objectLoad([daily, twoWeeks], 'o1'), { tasks: 2, hours: 90 })
})
