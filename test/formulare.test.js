// Formulare & Protokolle (core/formulare.js): Felder bereinigen, Vorlage prüfen, Fassungen, Werte je Feldart, Pflichtfelder,
// Ergebnis und Mängel, Vorgaben gültig, PDF-Aufbau. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { cleanValue, closeEntry, defects, filterEntries, missingRequired, newEntry, newTemplate, normalizeField, PRESETS, saveTemplate, scoreOf, templateProblem, templatesFor, valueText } from '../src/core/formulare.js'
import { formDocument, formPdfName } from '../src/export/formular-pdf.js'

let n = 0
const newId = () => `f${++n}`
const tpl = () =>
  newTemplate(
    { name: 'Abnahme Grundreinigung', kind: 'abnahme', fields: [{ type: 'abschnitt', label: 'Leistung' }, { type: 'janein', label: 'Böden', required: true }, { type: 'janein', label: 'Glas' }, { type: 'bewertung', label: 'Sanitär' }, { type: 'zahl', label: 'Fläche', unit: 'm²' }, { type: 'auswahl', label: 'Wetter', options: 'sonnig\nRegen\nsonnig' }, { type: 'unterschrift', label: 'Kunde', required: true }] },
    { id: 't1', now: '2026-11-29T08:00:00Z', by: 'Petra', newId },
  )

test('Vorlage: Felder bereinigt, Prüfung, Fassung steigt nur bei geänderten Feldern, je Objekt', () => {
  const t = tpl()
  assert.deepEqual(t.fields.map((f) => f.type), ['abschnitt', 'janein', 'janein', 'bewertung', 'zahl', 'auswahl', 'unterschrift'])
  assert.deepEqual(t.fields[5].options, ['sonnig', 'Regen'], 'doppelte Auswahl nur einmal')
  assert.equal(t.fields[4].unit, 'm²')
  assert.ok(!('required' in t.fields[0]), 'Überschrift nie Pflicht')
  assert.equal(normalizeField({ type: 'gibtsnicht', label: 'x' }, newId).type, 'text')
  assert.equal(templateProblem(t), '')
  assert.match(templateProblem({ ...t, name: '' }), /Namen/)
  assert.match(templateProblem({ ...t, fields: [{ type: 'abschnitt', label: 'A' }] }), /mindestens ein Feld/)
  assert.match(templateProblem({ ...t, fields: [{ type: 'auswahl', label: 'X', options: ['a'] }] }), /zwei Auswahl/)
  const s1 = saveTemplate(null, t, { by: 'Petra' })
  assert.equal(s1.version, 1)
  assert.equal(saveTemplate(s1, { ...s1, name: 'Neu' }).version, 1, 'nur Name geändert')
  assert.equal(saveTemplate(s1, { ...s1, fields: [...s1.fields, normalizeField({ type: 'text', label: 'Neu' }, newId)] }).version, 2)
  for (const p of PRESETS) assert.equal(templateProblem(newTemplate(p, { id: 'x', newId })), '', p.name)
  const only = { ...t, id: 't2', objectIds: ['o1'] }
  assert.deepEqual(templatesFor([t, only, { ...t, id: 't3', active: false }], 'o2').map((x) => x.id), ['t1'])
  assert.deepEqual(templatesFor([t, only], 'o1').map((x) => x.id), ['t1', 't2'])
})

test('Ausfüllen: Werte je Art, Pflichtfelder, Ergebnis, Mängel, Abschließen', () => {
  const t = tpl()
  const f = Object.fromEntries(t.fields.map((x) => [x.label, x]))
  assert.equal(cleanValue(f['Fläche'], '1.250,5'.replace('.', '')), 1250.5)
  assert.equal(cleanValue(f['Fläche'], 'abc'), undefined)
  assert.equal(cleanValue(f['Böden'], 'nein'), 'nein')
  assert.equal(cleanValue(f['Sanitär'], '7'), undefined)
  assert.equal(cleanValue(f.Wetter, 'Hagel'), undefined)
  const e = newEntry(t, { id: 'e1', objectId: 'o1', date: '2026-11-29', by: 'Olga' })
  assert.deepEqual(missingRequired(e), ['Böden', 'Kunde'])
  assert.match(closeEntry(e).problem, /Böden, Kunde/)
  e.values = { [f['Böden'].id]: 'ja', [f.Glas.id]: 'nein', [f['Sanitär'].id]: 2, [f['Fläche'].id]: 120 }
  e.signatures = { [f.Kunde.id]: { name: 'Eva Muster', svg: '<svg/>' } }
  assert.deepEqual(scoreOf(e), { ok: 1, total: 3, pct: 33, avg: 2 })
  assert.deepEqual(defects(e), ['Glas', 'Sanitär'])
  const r = closeEntry(e, { now: '2026-11-29T10:00:00Z', by: 'Olga' })
  assert.equal(r.entry.status, 'abgeschlossen')
  assert.equal(r.entry.score.pct, 33)
  assert.equal(valueText(f['Fläche'], 120), '120 m²')
  assert.equal(valueText(f['Böden'], 'na'), 'entfällt')
  // Kopie der Felder: spätere Änderung der Vorlage ändert das Formular nicht
  t.fields[1].label = 'Geändert'
  assert.equal(e.fields[1].label, 'Böden')
  assert.deepEqual(filterEntries([r.entry, { ...r.entry, id: 'e2', status: 'entwurf', date: '2026-11-30' }], { status: 'abgeschlossen' }).map((x) => x.id), ['e1'])
})

test('PDF: Felder, Ergebnis, Mängel, Unterschrift, Dateiname', () => {
  const t = tpl()
  const e = newEntry(t, { id: 'e1', objectId: 'o1', date: '2026-11-29' })
  const f = Object.fromEntries(t.fields.map((x) => [x.label, x]))
  e.values = { [f['Böden'].id]: 'ja', [f.Glas.id]: 'nein' }
  e.signatures = { [f.Kunde.id]: { name: 'Eva Muster', svg: '<svg xmlns="http://www.w3.org/2000/svg"/>' } }
  const done = closeEntry(e).entry
  const text = JSON.stringify(formDocument({ entry: done, objectName: 'Büro Schallmoos' }).content)
  for (const s of ['Abnahme Grundreinigung', 'Leistung', 'Böden', 'Ergebnis: 1 von 2 in Ordnung (50 %)', 'Mängel: Glas', 'Eva Muster', 'Vorlage Fassung 1']) assert.ok(text.includes(s), s)
  assert.equal(formPdfName(done, 'Büro Schallmoos'), 'Abnahme-Grundreinigung_Buero-Schallmoos_2026-11-29.pdf')
})
