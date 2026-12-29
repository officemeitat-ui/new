import { test } from 'node:test'
import assert from 'node:assert/strict'

import { CATEGORIES } from '../src/core/notdienst.js'
import { CATEGORY_TRADES, cleanGuide, DEFAULT_STEPS, guideFor, guideProblem, guideStatus, PLACES, stepsOf, SUBTYPES, telHref, TRADES } from '../src/core/notfall.js'

test('Notfall: jede Art hat eine Grundanleitung, Unterpunkte und bekannte Fachfirmen', () => {
  for (const id of Object.keys(CATEGORIES)) {
    assert.ok(DEFAULT_STEPS[id]?.length, `Grundanleitung für ${id}`)
    assert.ok(Array.isArray(SUBTYPES[id]), `Unterpunkte für ${id}`)
    for (const t of CATEGORY_TRADES[id] || []) assert.ok(TRADES[t], `Fachfirma ${t}`)
  }
  // Lift: nicht selbst befreien
  assert.ok(DEFAULT_STEPS.lift.some((s) => /Nicht selbst befreien/.test(s)))
  assert.ok(DEFAULT_STEPS.gas.some((s) => /128/.test(s)))
})

test('Notfall: passende Firmen zuerst, Orte zur Art, eigene Schritte statt Grundanleitung', () => {
  const g = cleanGuide({
    contacts: [
      { trade: 'hausverwaltung', company: 'HV Muster', phone: '0662 111' },
      { trade: 'liftfirma', company: 'Lift Muster', phone: '0800 222', note: 'Anlage Nr. 4711' },
      { trade: 'elektriker', company: 'Elektro', phone: '0662 333' },
      { trade: 'x', company: '', phone: '' },
    ],
    places: { lift: 'Maschinenraum im Dachgeschoß', haupthahn: 'Keller links', gas: '' },
    steps: { strom: '1. Sicherung prüfen\n2. Elektriker anrufen', unbekannt: 'weg' },
  })
  assert.equal(g.contacts.length, 3)
  assert.deepEqual(Object.keys(g.steps), ['strom'])
  const lift = guideFor(g, 'lift')
  assert.deepEqual(lift.contacts.map((c) => c.trade), ['liftfirma', 'hausverwaltung'])
  assert.deepEqual(lift.places, [['Lift: Maschinenraum, Notruf, Anlagennummer', 'Maschinenraum im Dachgeschoß']])
  assert.equal(lift.own, false)
  assert.equal(lift.missingTrade, '')
  const strom = guideFor(g, 'strom')
  assert.deepEqual(strom.steps, ['Sicherung prüfen', 'Elektriker anrufen'])
  assert.equal(strom.own, true)
  assert.equal(guideFor(g, 'wasser').missingTrade, 'Installateur')
  assert.equal(stepsOf({}, 'gibtsnicht').list, DEFAULT_STEPS.sonstiges)
})

test('Notfall: keine Codes, lesbare Telefonnummern, Vollständigkeit', () => {
  assert.match(guideProblem({ places: { schluessel: 'Tresor Code: 4711' } }), /Codes/)
  assert.match(guideProblem({ contacts: [{ company: 'Firma', phone: 'ruf an' }] }), /Telefonnummer/)
  assert.equal(guideProblem({ contacts: [{ company: 'Firma', phone: '+43 662 12 34-5' }] }), '')
  const st = guideStatus({ contacts: [{ trade: 'installateur', phone: '1' }], places: { haupthahn: 'Keller' } }, { lift: true })
  assert.equal(st.total, 7)
  assert.equal(st.done, 2)
  assert.ok(st.missing.includes('Liftfirma'))
  assert.equal(telHref('+43 (662) 12 34-5'), 'tel:+43662123 45'.replace(' ', ''))
  assert.equal(PLACES.length, 8)
})
