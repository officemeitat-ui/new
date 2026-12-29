import { test } from 'node:test'
import assert from 'node:assert/strict'

import { applyPicks, emptyStore, linkedTo, matchScore, picksOfPlace, placeKey, readPlanFile, refreshObjects, storePlan, suggestObject, suggestVariant, townOfObject, townsOf, townTypes, wasteType } from '../src/core/abfuhrplan.js'

const plan = (places, extra = {}) => JSON.stringify({ format: 'cleanos-muellplan', version: 1, title: 'Testplan', places, ...extra })
const ids = () => {
  let n = 0
  return (p) => `${p}${++n}`
}
const FILE = plan([
  { town: 'Musterdorf', address: 'Lindenweg 3, 5, 7', backWhen: 'abholtag', streams: [{ type: 'Papier', dates: ['2027-01-11', '2027-01-04'] }, { type: 'Restmüll', dates: ['2027-01-08'] }] },
  { town: 'Musterdorf', address: 'Ahornplatz', streams: [{ type: 'Papier', dates: ['2027-01-04', '2027-01-11'] }, { type: 'Biomüll', dates: ['2027-01-05'] }] },
  { town: 'Bergheim', address: 'Markt 10–12', backWhen: 'folgetag', streams: [{ type: 'Plastik/Metall', dates: ['2027-02-10'], moves: { '2027-02-10': { out: '2027-02-08' }, '2027-03-01': { out: '2027-02-27' } } }] },
])

test('Abfuhrplan: Datei lesen, Arten erkennen, Zeitraum', () => {
  const p = readPlanFile(FILE)
  assert.equal(p.title, 'Testplan')
  assert.equal(p.from, '2027-01-04')
  assert.equal(p.to, '2027-02-10')
  assert.equal(p.places.length, 3)
  const [linden, , markt] = p.places
  assert.equal(linden.key, 'musterdorf|lindenweg 3, 5, 7')
  assert.deepEqual(linden.streams.map((s) => [s.type, s.dates]), [['Restmüll', ['2027-01-08']], ['Altpapier', ['2027-01-04', '2027-01-11']]])
  assert.equal(markt.backWhen, 'folgetag')
  assert.equal(markt.streams[0].type, 'Leichtverpackung')
  // Abweichung zu einem Termin, der nicht im Plan steht, fällt weg
  assert.deepEqual(markt.streams[0].moves, { '2027-02-10': { out: '2027-02-08' } })
  assert.equal(wasteType('Plastik/Metall'), 'Leichtverpackung')
  assert.equal(wasteType('Papier'), 'Altpapier')
})

test('Abfuhrplan: falsche Dateien geben einen verständlichen Hinweis', () => {
  assert.throws(() => readPlanFile('{ kaputt'), /nicht lesbar/)
  assert.throws(() => readPlanFile('{"places":[]}'), /cleanos-muellplan/)
  assert.throws(() => readPlanFile(plan([{ town: 'X', address: 'Y', streams: [] }])), /keine Adresse/)
})

test('Abfuhrplan: Tabelle (CSV) mit Raus und Zurück', () => {
  const csv = 'Ort;Adresse;Abholung;Tonne;Raus;Zurück\nMusterdorf;Lindenweg 3;08.01.2027;Restmüll;07.01.2027;08.01.2027\nMusterdorf;Lindenweg 3;15.01.2027;Restmüll;13.01.2027;-\n'
  const p = readPlanFile(csv, 'Gemeinde.csv')
  assert.equal(p.title, 'Gemeinde')
  assert.deepEqual(p.places[0].streams[0].dates, ['2027-01-08', '2027-01-15'])
  // Standard (Vortag / Abholtag) ist keine Abweichung, „-“ heißt nicht zurückstellen
  assert.deepEqual(p.places[0].streams[0].moves, { '2027-01-15': { out: '2027-01-13', back: '' } })
  assert.throws(() => readPlanFile('Name;Wert\na;b'), /Adresse/)
})

test('Abfuhrplan: Ablage ersetzt nur den Zeitraum des neuen Plans', () => {
  const s1 = storePlan(emptyStore(), readPlanFile(FILE), { id: 'p1' })
  assert.equal(s1.plans.length, 1)
  assert.equal(Object.keys(s1.places).length, 3)
  const next = readPlanFile(plan([{ town: 'Musterdorf', address: 'Lindenweg 3, 5, 7', streams: [{ type: 'Restmüll', dates: ['2027-01-09', '2027-01-20'] }] }]))
  const s2 = storePlan(s1, next, { id: 'p2' })
  const rest = s2.places[placeKey('Musterdorf', 'Lindenweg 3, 5, 7')].streams.find((s) => s.type === 'Restmüll')
  // 08.01. liegt vor dem Zeitraum des neuen Plans (09.–20.01.) und bleibt
  assert.deepEqual(rest.dates, ['2027-01-08', '2027-01-09', '2027-01-20'])
  // Papier stand nicht im neuen Plan und bleibt
  assert.ok(s2.places[placeKey('Musterdorf', 'Lindenweg 3, 5, 7')].streams.some((s) => s.type === 'Altpapier'))
  assert.equal(s1.places[placeKey('Musterdorf', 'Lindenweg 3, 5, 7')].streams.find((s) => s.type === 'Restmüll').dates[0], '2027-01-08', 'alte Ablage bleibt unverändert')
})

test('Abfuhrplan: Adresse findet das passende Objekt', () => {
  const p = readPlanFile(FILE)
  const objects = [
    { id: 'a', name: 'WEG Lindenweg 5', address: 'Lindenweg 5, 5000 Musterdorf' },
    { id: 'b', name: 'Lindenweg 9', address: 'Lindenweg 9, 5000 Musterdorf' },
    { id: 'c', name: 'Markt 11', address: 'Markt 11, 5400 Bergheim' },
    { id: 'd', name: 'Ahornplatz Büro', address: 'Ahornplatz, Musterdorf', inactive: true },
  ]
  assert.equal(suggestObject(p.places[0], objects), 'a')
  assert.equal(suggestObject(p.places[2], objects), 'c', 'Bereich 10–12 enthält 11')
  assert.equal(suggestObject(p.places[1], objects), '', 'stillgelegtes Objekt nicht')
  assert.equal(matchScore(p.places[0], objects[1]), 0, 'andere Hausnummer')
  // schon zugewiesen geht vor
  const linked = [...objects, { id: 'e', name: 'Haus E', waste: { streams: [{ type: 'Restmüll', source: p.places[0].key }] } }]
  assert.equal(suggestObject(p.places[0], linked), 'e')
  assert.deepEqual(linkedTo(linked, p.places[0].key).map((o) => o.id), ['e'])
})

test('Abfuhrplan: Tonnen ins Objekt übernehmen, Rhythmus wird ersetzt, eigene Tonnen bleiben', () => {
  const store = storePlan(emptyStore(), readPlanFile(FILE), { id: 'p1' })
  const key = placeKey('Musterdorf', 'Lindenweg 3, 5, 7')
  const before = {
    note: 'Müllraum Hof',
    streams: [
      { id: 'x1', type: 'Restmüll', recurrence: { type: 'weekly', weekdays: [5], everyWeeks: 1, anchor: '2026-11-06' } },
      { id: 'x2', type: 'Glas', recurrence: { type: 'dates', dates: ['2026-12-01'] } },
    ],
  }
  const res = applyPicks(before, store, [...picksOfPlace(store.places[key]), { key, type: 'Biomüll' }], { newId: ids() })
  assert.deepEqual(res.replaced, ['Restmüll'])
  assert.deepEqual(res.missing, ['Biomüll'])
  assert.equal(res.dates, 3)
  assert.equal(res.waste.note, 'Müllraum Hof')
  assert.deepEqual(res.waste.streams.map((s) => [s.type, s.recurrence.type, s.source || '']), [['Glas', 'dates', ''], ['Restmüll', 'dates', key], ['Altpapier', 'dates', key]])
  assert.equal(before.streams.length, 2, 'Eingabe bleibt unverändert')
  // Abweichungen und „zurück am Tag danach“ kommen mit
  const markt = placeKey('Bergheim', 'Markt 10–12')
  const m = applyPicks({}, store, picksOfPlace(store.places[markt]), { newId: ids() })
  assert.equal(m.waste.backWhen, 'folgetag')
  assert.deepEqual(m.waste.streams[0].moves, { '2027-02-10': { out: '2027-02-08' } })
})

test('Abfuhrplan: neuer Plan erneuert die zugewiesenen Objekte', () => {
  const store1 = storePlan(emptyStore(), readPlanFile(FILE), { id: 'p1' })
  const key = placeKey('Musterdorf', 'Ahornplatz')
  const obj = { id: 'o1', name: 'Ahornplatz', waste: applyPicks({}, store1, [{ key, type: 'Biomüll' }], { newId: ids() }).waste }
  const p2 = readPlanFile(plan([{ town: 'Musterdorf', address: 'Ahornplatz', streams: [{ type: 'Biomüll', dates: ['2028-01-04', '2028-01-11'] }] }]))
  const store2 = storePlan(store1, p2, { id: 'p2' })
  const upd = refreshObjects([obj, { id: 'o2', name: 'ohne', waste: { streams: [] } }], store2, p2, { newId: ids() })
  assert.equal(upd.length, 1)
  assert.deepEqual(upd[0].waste.streams[0].recurrence.dates, ['2027-01-05', '2028-01-04', '2028-01-11'])
})

test('Abfuhrplan: Ort wählen, Tonnen anhaken (neue Liegenschaft)', () => {
  const store = storePlan(emptyStore(), readPlanFile(FILE), { id: 'p1' })
  assert.deepEqual(townsOf(store).map((t) => [t.town, t.count, t.types]), [['Bergheim', 1, ['Leichtverpackung']], ['Musterdorf', 2, ['Restmüll', 'Biomüll', 'Altpapier']]])
  const types = townTypes(store, 'Musterdorf')
  // Papier: beide Adressen gleiche Termine → eine Variante mit zwei Adressen
  const papier = types.find((t) => t.type === 'Altpapier')
  assert.equal(papier.variants.length, 1)
  assert.deepEqual(papier.variants[0].addresses, ['Ahornplatz', 'Lindenweg 3, 5, 7'])
  const neu = { name: 'Neubau', address: 'Ahornplatz 2, 5000 Musterdorf' }
  assert.equal(townOfObject(neu, townsOf(store)), 'Musterdorf')
  assert.equal(townOfObject({ address: 'Irgendwo 1' }, townsOf(store)), '')
  const variants = [{ key: 'k1', addresses: ['Lindenweg 3, 5, 7'] }, { key: 'k2', addresses: ['Ahornplatz'] }]
  assert.equal(suggestVariant(variants, neu), 'k2')
  assert.equal(suggestVariant(variants, { address: 'Neue Gasse 1' }), 'k1')
})

test('Abfuhrplan im Objekt: zurück am Tag danach, abweichende Gänge, Sondermüll', async () => {
  const { wasteDuties } = await import('../src/core/waste.js')
  const holidays = new Map()
  const store = storePlan(emptyStore(), readPlanFile(FILE), { id: 'p1' })
  const key = placeKey('Bergheim', 'Markt 10–12')
  const { waste } = applyPicks({}, store, picksOfPlace(store.places[key]), { newId: ids() })
  assert.equal(waste.backWhen, 'folgetag')
  const object = { id: 'o1', waste: { ...waste, bringBack: true } }
  // Abholung Mi 10.02.: raus laut Plan schon am Mo 08.02. (Abend), zurück am Do 11.02.
  const d = wasteDuties([object], '2027-02-07', '2027-02-14', holidays)
  assert.deepEqual(d.map((x) => [x.action, x.date, x.window, x.collection]), [['out', '2027-02-08', 'out-vortag', '2027-02-10'], ['in', '2027-02-11', 'in', '2027-02-10']])
  // „nicht zurück“ ('') an einem Termin: kein Gang rein
  object.waste.streams[0].moves['2027-02-10'].back = ''
  assert.deepEqual(wasteDuties([object], '2027-02-07', '2027-02-14', holidays).map((x) => x.action), ['out'])
  // Ohne Abweichung gilt wie bisher: raus am Vorabend, rein am Abholtag
  const plain = { id: 'o2', waste: { bringBack: true, streams: [{ type: 'Restmüll', recurrence: { type: 'dates', dates: ['2027-02-10'] } }, { type: 'Biomüll', recurrence: { type: 'dates', dates: ['2027-02-10'] } }] } }
  const p = wasteDuties([plain], '2027-02-07', '2027-02-14', holidays)
  assert.deepEqual(p.map((x) => [x.action, x.date, x.types.join('+')]), [['out', '2027-02-09', 'Restmüll+Biomüll'], ['in', '2027-02-10', 'Restmüll+Biomüll']])
  assert.equal(wasteType('Problemstoffe'), 'Sondermüll')
})
