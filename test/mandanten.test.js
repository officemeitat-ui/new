// Mandanten (core/mandanten.js): Liste aus der Einrichtung, Auswahl über Adresse und gemerkten Wert, Einrichtung je Mandant.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { applyMandant, chooseMandant, mandantenOf } from '../src/core/mandanten.js'

const config = {
  sharepoint: { tenantId: 't', folder: 'Plattform' },
  brand: { name: 'Cleanos', product: 'App' },
  access: { planners: ['a@firma.at'] },
  mandanten: [
    { name: 'Cleanos Gebäudereinigung', folder: 'Plattform' },
    { id: 'Süd', name: 'Cleanos Süd GmbH', folder: '/Mandanten/Sued/', access: { planners: ['b@firma.at'] }, brand: { name: 'Cleanos Süd' } },
    { name: 'Ohne Ordner' },
    { name: 'Böse', folder: '../geheim' },
    { name: 'Cleanos Gebäudereinigung', folder: 'Doppelt' },
  ],
}

test('Liste: gültige Einträge, Kennung aus Name, eindeutig, Ordner ohne Schrägstriche, kein ..', () => {
  const list = mandantenOf(config)
  assert.deepEqual(list.map((m) => [m.id, m.folder]), [['cleanos-gebaudereinigung', 'Plattform'], ['sud', 'Mandanten/Sued']])
  assert.deepEqual(mandantenOf({}), [])
})

test('Auswahl: Adresse vor gemerktem, einer allein, unbekannt → Auswahl', () => {
  const list = mandantenOf(config)
  assert.deepEqual(chooseMandant([], {}), { mandant: null, merken: null, none: true })
  assert.equal(chooseMandant(list.slice(0, 1), {}).mandant.id, 'cleanos-gebaudereinigung')
  assert.deepEqual(chooseMandant(list, { search: '?mandant=sud', stored: 'cleanos-gebaudereinigung' }), { mandant: list[1], merken: 'sud' })
  assert.equal(chooseMandant(list, { stored: 'sud' }).mandant.id, 'sud')
  assert.deepEqual(chooseMandant(list, { stored: '' }), { mandant: null, merken: null })
  assert.deepEqual(chooseMandant(list, { search: '?mandant=gibtsnicht' }), { mandant: null, merken: '' })
})

test('Einrichtung je Mandant: Ordner, Name, Rechte', () => {
  const [a, b] = mandantenOf(config)
  const ca = applyMandant(config, a)
  assert.equal(ca.sharepoint.folder, 'Plattform')
  assert.equal(ca.sharepoint.tenantId, 't')
  assert.deepEqual(ca.access, config.access)
  assert.deepEqual(ca.mandant, { id: a.id, name: a.name })
  assert.equal(ca.brand.tagline, 'Cleanos Gebäudereinigung')
  assert.equal(ca.brand.product, 'App')
  const cb = applyMandant(config, b)
  assert.equal(cb.sharepoint.folder, 'Mandanten/Sued')
  assert.deepEqual(cb.access, { planners: ['b@firma.at'] })
  assert.equal(cb.brand.name, 'Cleanos Süd')
  assert.equal(applyMandant(config, null), config)
})
