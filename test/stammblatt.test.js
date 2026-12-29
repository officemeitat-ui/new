import { test } from 'node:test'
import assert from 'node:assert/strict'

import { cleanSheet, OBJECT_TYPES, REQUIRED, SHEET_FIELDS, sheetProblem, sheetRows, sheetStatus, valueText } from '../src/core/stammblatt.js'

test('Stammblatt: Eingaben bereinigen', () => {
  const s = cleanSheet({ kunde: '  Muster GmbH ', flaeche: '1.250,5'.replace('.', ''), geschosse: 'drei', lift: 'ja', alarm: 'nein', beginn: '2027-01-01', objektart: 'Büro', unbekannt: 'x', boeden: '' })
  assert.deepEqual(s, { kunde: 'Muster GmbH', beginn: '2027-01-01', objektart: 'Büro', flaeche: 1250.5, lift: true, alarm: false })
  assert.equal(cleanSheet({ objektart: 'Raumschiff' }).objektart, undefined)
  assert.ok(REQUIRED.every((k) => SHEET_FIELDS.some((f) => f[0] === k)))
  assert.ok(OBJECT_TYPES.includes('Wohnanlage'))
})

test('Stammblatt: keine Codes, Vollständigkeit mit Ansprechpartner', () => {
  assert.match(sheetProblem({ besonderheiten: 'Alarmcode 1234' }), /Codes/)
  assert.equal(sheetProblem({ besonderheiten: 'Alarm im Eingang, Code kennt die Objektleitung' }), '')
  const st = sheetStatus({ sheet: { kunde: 'A', objektart: 'Büro' } })
  assert.equal(st.total, 4)
  assert.equal(st.done, 2)
  assert.deepEqual(st.missing, ['Ansprechpartner', 'Reinigung möglich'])
  assert.equal(sheetStatus({ contacts: [{ name: 'Frau Muster' }], sheet: { kunde: 'A', objektart: 'Büro', zeiten: 'ab 18 Uhr' } }).missing.length, 0)
})

test('Stammblatt: Anzeige', () => {
  assert.equal(valueText('lift', true), 'ja')
  assert.equal(valueText('flaeche', 1250.5), '1250,5')
  assert.equal(valueText('beginn', '2027-01-01'), '01.01.2027')
  assert.equal(valueText('kunde', ''), '')
  const rows = sheetRows({ kunde: 'A', lift: false })
  assert.deepEqual(rows.map((g) => g.group), ['Auftraggeber', 'Objekt'])
  assert.deepEqual(rows[1].rows, [['Lift', 'nein']])
})
