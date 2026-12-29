import { test } from 'node:test'
import assert from 'node:assert/strict'

import { akteChecklist, BEREICHE, DOC_BEREICHE, docEntry, docsOf, searchObjects, servedAreas } from '../src/core/objekt-akte.js'

const sq = [
  [47.8, 13],
  [47.8009, 13],
  [47.8009, 13.0013],
]
const objects = [
  { id: 'a', name: 'Bürohaus Mitte', address: 'Hauptstraße 1, 5020 Salzburg', kinds: ['unterhalt'] },
  { id: 'b', name: 'WEG Lindenhof', address: 'Lindenweg 5, 5400 Hallein', kinds: ['liegenschaft'], winter: { active: true }, waste: { streams: [{ type: 'Restmüll' }] }, areas: [{ kind: 'rasen', points: sq }] },
  { id: 'c', name: 'Alte Halle', address: 'Hauptstrasse 9, Salzburg', archived: true },
]
const data = { tasks: [{ id: 't1', objectId: 'a', regulars: ['e1'] }, { id: 't2', objectId: 'b', service: 'rigolen', regulars: [] }], guides: { b: {} }, placements: [{ objectId: 'a' }] }

test('Objektakte: bediente Bereiche je Objekt', () => {
  assert.deepEqual(servedAreas(objects[0], data), ['unterhalt', 'matten'])
  assert.deepEqual(servedAreas(objects[1], data), ['liegenschaft', 'winter', 'gruen', 'aussen', 'muell', 'notdienst'])
  // ohne Leistungen und ohne Angabe: Unterhaltsreinigung
  assert.deepEqual(servedAreas({ id: 'x' }, {}), ['unterhalt'])
  for (const k of DOC_BEREICHE) assert.ok(BEREICHE[k])
})

test('Objektakte: Suche nach Name oder Adresse, ß wie ss', () => {
  assert.deepEqual(searchObjects(objects, 'hauptstraße', data).map((r) => r.object.id), ['a', 'c'])
  assert.deepEqual(searchObjects(objects, 'linden hallein', data).map((r) => [r.object.id, r.hit]), [['b', 'adresse']])
  assert.equal(searchObjects(objects, 'Lindenhof', data)[0].hit, 'name')
  assert.equal(searchObjects(objects, 'gibtsnicht', data).length, 0)
  assert.equal(searchObjects(objects, '', data).length, 3)
  assert.deepEqual(searchObjects(objects, 'lindenhof', data)[0].areas, servedAreas(objects[1], data))
})

test('Objektakte: was beim neuen Objekt noch fehlt', () => {
  const a = akteChecklist(objects[0], data)
  assert.deepEqual(a.map((x) => x.id), ['adresse', 'kontakte', 'zutritt', 'leistungen', 'person'])
  assert.deepEqual(a.filter((x) => x.done).map((x) => x.id), ['adresse', 'leistungen', 'person'])
  const b = akteChecklist(objects[1], data)
  assert.ok(b.some((x) => x.id === 'muell' && x.done))
  assert.ok(b.some((x) => x.id === 'notfall' && x.done))
  assert.ok(b.some((x) => x.id === 'lageplan' && x.done))
  assert.ok(b.some((x) => x.id === 'person' && !x.done), 'Leistung ohne feste Person')
})

test('Objektakte: Foto-Doku', () => {
  assert.equal(docEntry({ id: 'd', objectId: 'a' }), null, 'ohne Text und Foto')
  const d = docEntry({ id: 'd1', objectId: 'a', area: 'falsch', text: ' Weg geräumt ', photos: [{ path: 'x.jpg' }, null], at: '2026-12-29T07:00:00.000Z' })
  assert.equal(d.area, 'sonstiges')
  assert.equal(d.date, '2026-12-29')
  assert.equal(d.text, 'Weg geräumt')
  assert.equal(d.photos.length, 1)
  const list = [d, { ...d, id: 'd2', area: 'winter', date: '2026-12-30' }, { ...d, id: 'd3', objectId: 'b' }]
  assert.deepEqual(docsOf(list, 'a').map((x) => x.id), ['d2', 'd1'])
  assert.deepEqual(docsOf(list, 'a', 'winter').map((x) => x.id), ['d2'])
})
