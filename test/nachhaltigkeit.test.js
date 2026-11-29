// Nachhaltigkeitsbericht (core/nachhaltigkeit.js): Liter aus Einheit bzw. Gebinde, nur Reinigungsmittel, Umweltzeichen und
// Gefahrenkennzeichnung, je Objekt, CO₂ der Fahrzeuge (Liter vor km), Betrieb, Gesamt, PDF. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { change, chemicals, isChemical, perM2, siteFootprint, summary, vehicleCo2, volumeOf } from '../src/core/nachhaltigkeit.js'
import { sustainabilityDocument, sustainabilityPdfName } from '../src/export/nachhaltigkeit-pdf.js'

const articles = [
  { id: 'a1', name: 'Allzweckreiniger', category: 'Reinigungsmittel', unit: 'l' },
  { id: 'a2', name: 'Sanitärreiniger 10 l', category: 'Reinigungsmittel', unit: 'Kanister', haz: { ghs: ['GHS05'] } },
  { id: 'a3', name: 'Müllsäcke', category: 'Verbrauchsmaterial', unit: 'Rolle' },
  { id: 'a4', name: 'Glasreiniger', category: 'Reinigungsmittel', unit: 'Stück' },
]
const moves = [
  { kind: 'ausgabe', articleId: 'a1', qty: -20, date: '2026-03-01', objectId: 'o1' },
  { kind: 'ausgabe', articleId: 'a2', qty: -3, date: '2026-04-01', objectId: 'o2' },
  { kind: 'ausgabe', articleId: 'a3', qty: -50, date: '2026-04-01', objectId: 'o1' },
  { kind: 'ausgabe', articleId: 'a4', qty: -5, date: '2026-04-01', objectId: 'o1' },
  { kind: 'eingang', articleId: 'a1', qty: 100, date: '2026-01-01' },
  { kind: 'ausgabe', articleId: 'a1', qty: -99, date: '2025-12-31', objectId: 'o1' },
]

test('Liter, Reinigungsmittel, Umweltzeichen, Gefahrenkennzeichnung, je Objekt', () => {
  assert.equal(volumeOf(articles[0], -20), 20)
  assert.equal(volumeOf(articles[1], 3), 30, 'Gebinde aus dem Namen')
  assert.equal(volumeOf({ unit: 'ml' }, 500), 0.5)
  assert.equal(volumeOf(articles[3], 5), 0)
  assert.ok(isChemical(articles[0]) && !isChemical(articles[2]))
  const c = chemicals({ articles, moves, from: '2026-01-01', to: '2026-12-31', eco: ['a1'] })
  assert.deepEqual([c.liters, c.eco, c.ecoShare, c.hazardous, c.hazardShare, c.unknown], [50, 20, 40, 30, 60, 1])
  assert.deepEqual(c.byObject, [{ objectId: 'o2', liters: 30 }, { objectId: 'o1', liters: 20 }])
  assert.equal(perM2(20, 1000, 12), 1.67, 'ml je m² und Monat')
})

test('CO₂: Liter vor km, Antrieb, Betrieb, Gesamt, Vergleich', () => {
  const f = vehicleCo2({ vehicles: [{ id: 'v1', label: 'Transporter' }, { id: 'v2', label: 'E-Auto' }, { id: 'v3', label: 'Pkw' }], km: { v1: 20000, v2: 10000, v3: 1000 }, liters: { v3: { liters: 100 } }, fuel: { v2: 'elektro', v3: 'benzin' } })
  assert.deepEqual(f.rows.map((r) => [r.id, r.fuel, r.co2Kg, r.basis]), [['v1', 'diesel', 3400, 'km'], ['v2', 'elektro', 300, 'km'], ['v3', 'benzin', 237, 'Liter']])
  assert.deepEqual([f.km, f.co2Kg], [31000, 3937])
  const site = siteFootprint({ water: '120', power: '10.000'.replace('.', ''), heat: 5000, waste: 800 })
  assert.deepEqual([site.water, site.power, site.co2Kg], [120, 10000, 2300])
  const s = summary({ chem: null, fleet: f, site, employees: 31 })
  assert.deepEqual([s.co2Kg, s.co2PerEmployee], [6237, 201])
  assert.equal(change(110, 100), 10)
  assert.equal(change(5, 0), null)
})

test('PDF: Überblick mit Vorjahr, je Objekt, Fahrzeuge', () => {
  const data = { chem: { liters: 50, ecoShare: 40, hazardShare: 60, byObject: [{ objectId: 'o1', liters: 20 }] }, fleet: { km: 31000, rows: [{ label: 'Transporter', fuel: 'diesel', km: 20000, co2Kg: 3400 }] }, site: { water: 120, power: 10000, waste: 800 }, co2Kg: 6237 }
  const doc = sustainabilityDocument({ year: 2026, data, prev: { ...data, co2Kg: 7000, chem: { liters: 60 } }, objectName: () => 'Büro Schallmoos', company: 'Reinigung Beispiel GmbH' })
  const text = JSON.stringify(doc.content)
  for (const s of ['Nachhaltigkeitsbericht 2026', 'CO₂ gesamt', '-11 %', 'Anteil mit Umweltzeichen', 'Büro Schallmoos', 'Transporter', 'keine Zertifizierung']) assert.ok(text.includes(s), s)
  assert.equal(sustainabilityPdfName(2026), 'Nachhaltigkeitsbericht_2026.pdf')
})
