// Sprachbefehle (core/sprachbefehle.js): Navigation zu Ansichten, feste Befehle, Höflichkeit, Fragen bleiben Fragen.
import { test } from 'node:test'
import assert from 'node:assert/strict'

import { commandExamples, matchView, parseCommand } from '../src/core/sprachbefehle.js'

const VIEWS = [
  { id: 'home', label: 'Übersicht' },
  { id: 'week', label: 'Wochenübersicht' },
  { id: 'einkauf', label: 'Einkauf' },
  { id: 'fakturierung', label: 'Fakturierung' },
  { id: 'material', label: 'Material & Lager' },
  { id: 'mw-uebersicht', label: 'Matten-Übersicht' },
  { id: 'absences', label: 'Abwesenheiten' },
  { id: 'reklamationen', label: 'Reklamationen' },
  { id: 'staff', label: 'Mitarbeitende' },
]
const cmd = (t) => parseCommand(t, { views: VIEWS })

test('Ansicht öffnen: verschiedene Verben, Artikel, Umlaute, Synonyme', () => {
  assert.deepEqual(cmd('Öffne Einkauf'), { kind: 'view', view: 'einkauf', done: '„Einkauf“ geöffnet' })
  assert.equal(cmd('Zeig mir bitte die Wochenübersicht')?.view, 'week')
  assert.equal(cmd('geh zum Wochenplan')?.view, 'week')
  assert.equal(cmd('Cleo, öffne den Dienstplan')?.view, 'week')
  assert.equal(cmd('Mach die Fakturierung auf')?.view, 'fakturierung')
  assert.equal(cmd('zeige Rechnungen')?.view, 'fakturierung')
  assert.equal(cmd('öffne das Lager')?.view, 'material')
  assert.equal(cmd('öffne Matten')?.view, 'mw-uebersicht')
  assert.equal(cmd('zeig mir den Urlaub')?.view, 'absences')
  assert.equal(cmd('geh zu Mitarbeiter')?.view, 'staff')
  assert.equal(cmd('Wechsle zur Startseite')?.view, 'home')
  // nicht sichtbare Ansicht: kein Befehl
  assert.equal(cmd('öffne Liquidität'), null)
})

test('Feste Befehle: neu anlegen, Woche wechseln, Zu erledigen, Rückgängig', () => {
  assert.deepEqual([cmd('Neue Reklamation').action, cmd('Neue Reklamation').module], ['complaint-new', 'reklamationen'])
  assert.equal(cmd('bitte eine neue Aufgabe')?.action, undefined, '„eine“ gehört nicht zum Befehl')
  assert.equal(cmd('neue Aufgabe bitte').action, 'aufg-new')
  assert.deepEqual([cmd('Rechnung schreiben').action, cmd('Rechnung schreiben').data], ['fak-new', { kind: 'rechnung' }])
  assert.deepEqual(cmd('neues Angebot').data, { kind: 'angebot' })
  assert.equal(cmd('Eingangsrechnung erfassen').action, 'ek-inv-new')
  assert.deepEqual([cmd('nächste Woche').action, cmd('nächste Woche').data], ['nav', { delta: '7' }])
  assert.deepEqual(cmd('Zeig die vorige Woche').data, { delta: '-7' })
  assert.equal(cmd('zurück zu heute').action, 'nav-today')
  assert.equal(cmd('Zu erledigen').action, 'open-todo')
  assert.equal(cmd('Rückgängig').action, 'undo')
  assert.equal(cmd('öffne neue Reklamation').action, 'complaint-new')
})

test('Fragen bleiben Fragen (Cleo antwortet)', () => {
  for (const q of ['Wer arbeitet nächste Woche?', 'Wie schreibe ich eine Rechnung?', 'offene Reklamationen', 'Zeig mir offene Reklamationen von heute', 'Urlaub eintragen', 'Was ist heute los?', 'heute', '', 'zeig mir'])
    assert.equal(cmd(q), null, q)
})

test('Ansicht zu einem Namen', () => {
  assert.equal(matchView('einkauf', VIEWS).id, 'einkauf')
  assert.equal(matchView('Wochen', VIEWS).id, 'week')
  assert.equal(matchView('xy', VIEWS), null)
})

test('Beispiele je Rolle', () => {
  const ex = commandExamples({ views: VIEWS, canEdit: (m) => m === 'reklamationen' })
  assert.deepEqual(ex, ['Öffne Wochenübersicht', 'Neue Reklamation', 'Zu erledigen'])
})
