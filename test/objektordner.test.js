// Digitaler Objektordner (core/objektordner.js): Dokumente mit Kategorie und „gültig bis“, ablaufende Dokumente, keine Codes in
// den Angaben, Übersicht aus den Bereichen (nur übergebene, nur dieses Objekt), Auswahl der Objekte. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { expiring, fileEntry, filesByCategory, folderSummary, notesProblem, objectChoices, validity } from '../src/core/objektordner.js'

const TODAY = '2026-11-29'
const file = (id, objectId, category, validUntil = '') => fileEntry({ id, objectId, category, title: `Dok ${id}`, file: { path: `objektordner/x/${id}.pdf`, name: `${id}.pdf` }, validUntil, at: `2026-11-${id.slice(-1).padStart(2, '0')}T10:00:00Z`, by: 'Olga' })

test('Dokumente: Kategorie, gültig bis, ablaufend, je Objekt', () => {
  const files = [file('d1', 'o1', 'vertrag'), file('d2', 'o1', 'sicherheit', '2026-12-10'), file('d3', 'o1', 'sicherheit', '2026-11-01'), file('d4', 'o2', 'plan', '2027-06-01'), file('d5', 'o1', 'gibtsnicht')]
  assert.equal(files[4].category, 'sonstiges')
  assert.deepEqual(files.map((f) => validity(f, TODAY)), ['', 'bald', 'abgelaufen', 'ok', ''])
  assert.deepEqual(expiring(files, TODAY).map((f) => f.id), ['d3', 'd2'])
  assert.deepEqual(filesByCategory(files, 'o1').map((c) => [c.id, c.files.map((f) => f.id)]), [['vertrag', ['d1']], ['sicherheit', ['d3', 'd2']], ['sonstiges', ['d5']]])
  assert.equal(fileEntry({ id: 'x', objectId: 'o1', file: { name: 'Plan.pdf' }, validUntil: 'morgen' }).validUntil, undefined)
  assert.equal(fileEntry({ id: 'x', objectId: 'o1', file: { name: 'Plan.pdf' } }).title, 'Plan.pdf')
})

test('Angaben: keine Codes oder PINs', () => {
  assert.equal(notesProblem({ access: 'Schlüssel im Tresor beim Portier', emergency: 'Hausmeister 0664 1234567' }), '')
  assert.match(notesProblem({ access: 'Alarmcode: 4711' }), /keine Codes/)
  assert.match(notesProblem({ special: 'PIN 123456' }), /keine Codes/)
  assert.match(notesProblem({ access: 'Tür mit 2580#' }), /keine Codes/)
})

test('Übersicht: nur übergebene Bereiche, nur dieses Objekt', () => {
  const data = {
    tasks: [{ objectId: 'o1', label: 'Büroreinigung' }, { objectId: 'o2', label: 'Fremd' }],
    contracts: [{ no: 'V-1', title: 'Unterhaltsreinigung', objectIds: ['o1'] }],
    keys: [{ objectId: 'o1', label: 'Haupteingang', holderName: 'Ana' }, { objectId: 'o1', label: 'Weg', status: 'verloren' }],
    complaints: [{ objectId: 'o1', status: 'offen', date: '2026-11-20', kind: 'Sanitär' }, { objectId: 'o1', status: 'erledigt', kind: 'Glas' }],
    quality: [{ objectId: 'o1', status: 'fertig', date: '2026-11-10', result: { ok: true, score: 96.5 } }],
    forms: [{ objectId: 'o1', name: 'Abnahme', date: '2026-11-28', status: 'entwurf' }],
    devices: [{ no: 'G-1', name: 'Sauger', issued: { kind: 'objekt', id: 'o1' } }, { no: 'G-2', name: 'Lager', home: { kind: 'lager' } }],
    damages: [{ objectId: 'o1', date: '2026-11-15', title: 'Fliese gesprungen', status: 'offen' }],
    anlagen: null,
    regie: null,
  }
  const s = folderSummary('o1', data, TODAY)
  assert.deepEqual(s.map((x) => [x.id, x.items]), [
    ['leistungen', ['Büroreinigung']],
    ['vertraege', ['V-1 · Unterhaltsreinigung']],
    ['schluessel', ['Haupteingang · bei Ana']],
    ['reklamationen', ['20.11.2026 · Sanitär']],
    ['qualitaet', ['10.11.2026 · bestanden, Kennzahl 96,5']],
    ['formulare', ['Abnahme · 28.11.2026 (Entwurf)']],
    ['geraete', ['G-1 Sauger']],
    ['schaeden', ['15.11.2026 · Fliese gesprungen (offen)']],
  ])
  assert.deepEqual(folderSummary('o1', {}, TODAY), [], 'ohne Rechte: nichts')
  assert.deepEqual(objectChoices([{ id: 'a', name: 'Zentrale', address: 'Salzburg' }, { id: 'b', name: 'Alt', archived: true }, { id: 'c', name: 'Büro', address: 'Hallein' }], 'hall').map((o) => o.id), ['c'])
  assert.deepEqual(objectChoices([{ id: 'b', name: 'Alt', archived: true }, { id: 'c', name: 'Büro' }]).map((o) => o.id), ['c', 'b'])
})
