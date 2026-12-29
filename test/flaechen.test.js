import { test } from 'node:test'
import assert from 'node:assert/strict'

import { AREA_GROUPS, AREA_KINDS, areasOf, bboxOf, cleanArea, lineLength, measure, polygonArea, totals } from '../src/core/flaechen.js'

// ein Quadrat von ungefähr 100 m × 100 m in Salzburg: 0,0009° Breite ≈ 100 m, Länge wegen cos(47,8°) ≈ 0,001342°
const LAT = 47.8
const square = [
  [LAT, 13],
  [LAT + 0.0009, 13],
  [LAT + 0.0009, 13.001342],
  [LAT, 13.001342],
]

test('Flächen: Vieleck in m², Strecke in m', () => {
  const a = polygonArea(square)
  assert.ok(Math.abs(a - 10000) < 150, `etwa 10.000 m², war ${a}`)
  assert.equal(polygonArea(square.slice(0, 2)), 0)
  const l = lineLength(square.slice(0, 2))
  assert.ok(Math.abs(l - 100) < 1, `etwa 100 m, war ${l}`)
  const geh = measure({ kind: 'gehsteig', points: square.slice(0, 2), width: 1.5 })
  assert.equal(geh.m, 100)
  assert.equal(geh.m2, 150)
})

test('Flächen: bereinigen, je Bereich, Summen, Ausschnitt', () => {
  assert.equal(cleanArea({ kind: 'rasen', points: square.slice(0, 2) }), null, 'Fläche braucht 3 Punkte')
  assert.equal(cleanArea({ kind: 'gehsteig', points: [[LAT, 13]] }), null)
  const c = cleanArea({ id: 'f1', kind: 'unbekannt', label: '  Hof ', points: [...square, [999, 0]], note: '' })
  assert.equal(c.kind, 'sonstiges')
  assert.equal(c.label, 'Hof')
  assert.equal(c.points.length, 4)
  assert.equal(c.note, undefined)
  const o = { areas: [{ kind: 'rasen', points: square }, { kind: 'raeumen', points: square }, { kind: 'rasen', points: square }] }
  assert.equal(areasOf(o, 'gruen').length, 2)
  assert.equal(areasOf(o, 'winter').length, 1)
  assert.equal(areasOf(o).length, 3)
  const t = totals(o.areas)
  assert.deepEqual(t.map((x) => [x.kind, x.count]), [['raeumen', 1], ['rasen', 2]])
  assert.ok(Math.abs(t[1].m2 - 20000) < 300)
  assert.deepEqual(bboxOf(o.areas), { n: LAT + 0.0009, s: LAT, e: 13.001342, w: 13 })
  assert.equal(bboxOf([]), null)
  for (const k of Object.values(AREA_KINDS)) assert.ok(AREA_GROUPS[k.group])
})
