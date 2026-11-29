// Schulungsakademie (core/akademie.js): Kurse aus den Arten, Stand je Person, Zahlen je Kurs, Zuweisung, Lernpfade mit
// Fortschritt, Qualifikationen aus bestandenen Kursen, Daten und PDF des Zertifikats. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { academyOf, certificateData, courses, courseState, courseStats, isAssigned, pathProblem, pathProgress, skillSuggestions } from '../src/core/akademie.js'
import { certificateDocument, certificatePdfName } from '../src/export/zertifikat-pdf.js'

const TODAY = '2026-11-29'
const glas = { id: 'k-glas', name: 'Glasreinigung Grundkurs', months: 24, who: 'optional', active: true, academy: { on: true, category: 'Glas', level: 'grund', skill: 'Glasreinigung', minutes: 45 } }
const hyg = { id: 'k-hyg', name: 'Hygiene im Krankenhaus', months: 12, who: 'alle', active: true, academy: { on: true, category: 'Hygiene', level: 'pflicht' } }
const plain = { id: 'sicher', name: 'Sicherheitsunterweisung', months: 12, who: 'alle', active: true }
const emps = [{ id: 'e1', name: 'Ana', skills: [] }, { id: 'e2', name: 'Ivo', skills: ['Glasreinigung'] }, { id: 'e3', name: 'Eva', skills: [], exitDate: '2026-01-31' }]
const doc = {
  types: [glas, hyg, plain],
  records: [
    { id: 'r1', empId: 'e1', typeId: 'k-glas', date: '2026-10-01', online: { score: 9, total: 10 } },
    { id: 'r2', empId: 'e2', typeId: 'k-glas', date: '2024-10-01' },
    { id: 'r3', empId: 'e1', typeId: 'k-hyg', date: '2025-12-10' },
  ],
  requests: [{ id: 'q1', empId: 'e2', typeId: 'k-glas', date: '2026-11-01' }],
  settings: { academy: { paths: [{ id: 'p1', name: 'Einarbeitung', typeIds: ['k-hyg', 'k-glas'], members: ['e1', 'e2'] }] } },
}

test('Kurse, Stand, Zahlen, Zuweisung', () => {
  assert.deepEqual(courses(doc).map((t) => t.id), ['k-glas', 'k-hyg'], 'nur Arten mit Akademie, nach Kategorie')
  assert.deepEqual(academyOf({}).category, 'Allgemein')
  assert.equal(courseState(glas, emps[0], doc, TODAY).state, 'bestanden')
  assert.equal(courseState(glas, emps[1], doc, TODAY).state, 'abgelaufen', '24 Monate ab 1.10.2024')
  assert.equal(courseState(hyg, emps[0], doc, TODAY).state, 'bald', 'läuft am 10.12.2026 ab')
  assert.equal(courseState(hyg, emps[1], doc, TODAY).state, 'offen')
  const s = courseStats(glas, doc, emps, TODAY)
  assert.deepEqual([s.total, s.passed, s.pct], [2, 1, 50], 'ausgetretene Person zählt nicht')
  assert.ok(isAssigned(glas, emps[1], doc), 'Aufforderung')
  assert.ok(isAssigned(hyg, emps[1], doc), 'Pflicht für alle')
  assert.ok(isAssigned(glas, { id: 'x' }, { ...doc, requests: [], settings: { academy: { paths: [{ typeIds: ['k-glas'], members: ['x'] }] } } }), 'Lernpfad')
})

test('Lernpfad, Qualifikationen', () => {
  const pr = pathProgress(doc.settings.academy.paths[0], emps[0], doc, TODAY)
  assert.deepEqual([pr.done, pr.total, pr.pct, pr.next], [2, 2, 100, null])
  const pr2 = pathProgress(doc.settings.academy.paths[0], emps[1], doc, TODAY)
  assert.deepEqual([pr2.done, pr2.next.id], [0, 'k-hyg'])
  assert.match(pathProblem({ name: '' }), /Namen/)
  assert.match(pathProblem({ name: 'X', typeIds: [] }), /mindestens einen Kurs/)
  assert.deepEqual(skillSuggestions(doc, emps, TODAY).map((x) => [x.emp.id, x.skill]), [['e1', 'Glasreinigung']], 'Ivo hat sie schon; abgelaufen vergibt nichts')
})

test('Zertifikat: Daten und PDF', () => {
  const c = certificateData({ record: doc.records[0], type: glas, emp: emps[0], company: 'Reinigung Beispiel GmbH' })
  assert.deepEqual([c.name, c.course, c.level, c.score, c.skill, c.no], ['Ana', 'Glasreinigung Grundkurs', 'Grundkurs', 90, 'Glasreinigung', 'Z-2026-R1'])
  const pdf = certificateDocument([c, { ...c, name: 'Ivo' }])
  const text = JSON.stringify(pdf.content)
  for (const s of ['Zertifikat', 'Ana', 'Glasreinigung Grundkurs', '90 % der Fragen richtig', 'Qualifikation „Glasreinigung“', 'Nr. Z-2026-R1']) assert.ok(text.includes(s), s)
  assert.equal(pdf.pageOrientation, 'landscape')
  assert.equal(pdf.content[0].pageBreak, 'after')
  assert.equal(certificatePdfName([c]), 'Zertifikat_Ana_Glasreinigung-Grundkurs.pdf')
})
