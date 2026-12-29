import { test } from 'node:test'
import assert from 'node:assert/strict'

import { cleanTech, stepsOf, TECH_SUGGESTIONS, techOf, techProblem } from '../src/core/technik.js'

test('Technische Anlagen: Eintrag, Prüfung, Reihenfolge', () => {
  assert.equal(cleanTech({ objectId: 'o1', name: '  ' }), null)
  const t = cleanTech({ id: 't1', objectId: 'o1', name: ' Brandmeldeanlage ', place: 'Keller, Raum neben dem Lift', photos: [{ path: 'a.jpg' }, {}], at: '2027-01-01T00:00:00.000Z' })
  assert.equal(t.name, 'Brandmeldeanlage')
  assert.equal(t.photos.length, 1)
  assert.equal(techProblem(t), '')
  assert.match(techProblem({ name: 'Tor', howto: 'Code 4711 eingeben' }), /Codes/)
  assert.match(techProblem({ name: 'Lift', phone: 'abc' }), /Telefonnummer/)
  assert.equal(techProblem({ name: 'Lift', phone: '+43 662 123456' }), '')
  assert.match(techProblem({}), /welche Anlage/)
  const list = [{ objectId: 'o1', name: 'Zisterne' }, { objectId: 'o1', name: 'Lift' }, { objectId: 'o1', name: 'Brandmeldeanlage' }, { objectId: 'o2', name: 'Lift' }]
  assert.deepEqual(techOf(list, 'o1').map((x) => x.name), ['Brandmeldeanlage', 'Lift', 'Zisterne'])
  assert.ok(TECH_SUGGESTIONS.includes('Brandmeldeanlage'))
  assert.deepEqual(stepsOf('1. Klappe öffnen\n2) Taste „Rückstellen“ drücken\n\n- Firma anrufen'), ['Klappe öffnen', 'Taste „Rückstellen“ drücken', 'Firma anrufen'])
})
