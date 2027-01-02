// Schnittstellen (core/schnittstellen.js): Kopie für andere Programme ohne heikle Angaben, Übernahme der Einträge,
// gleiche Listen der Rechte in App und Webspace.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { createTask, taskProblem } from '../src/core/aufgaben.js'
import { mondayOf } from '../src/core/dates.js'
import { caseFields, entrySummary, entryTargetId, example, objectFields, READ_RIGHTS, RIGHTS, rightsText, signature, snapshot, taskFields, WRITE_RIGHTS } from '../src/core/schnittstellen.js'

const data = {
  employees: [
    { id: 'e1', name: 'Ana Muster', personnelNo: '1001', weeklyHours: 40, wageGroup: 6, svnr: '1234010180', iban: 'AT611904300234573201', birthDate: '1980-01-01', phone: '0664 1' },
    { id: 'e2', name: 'Ben Beispiel', archived: true },
  ],
  objects: [
    { id: 'o1', name: 'Kanzlei', short: 'K', address: 'Weg 1', lat: 47.8, lon: 13, budgetHoursMonth: 80, hourlyRate: 30, access: { systems: [{ kind: 'code', note: '4711' }], note: 'Tor' }, instructions: 'Licht aus', contacts: [{ id: 'k', name: 'Alex', phone: '0662 1' }] },
    { id: 'o2', name: 'Alt', archived: true },
  ],
  tasks: [{ id: 't1', objectId: 'o1', label: 'Büroreinigung' }, { id: 't2', objectId: 'o1', label: 'Fenster', archived: true }, { id: 't3', objectId: 'o1', label: 'Büroreinigung' }],
  absences: [{ id: 'a1', employeeId: 'e1', type: 'krank', from: '2027-01-04', to: '2027-01-05' }],
  aufgaben: { items: [{ id: 'au1', title: 'Rückruf', status: 'offen', due: '2027-01-05', priority: 'hoch', note: 'vertraulich', assignee: { name: 'Büro' } }, { id: 'au2', title: 'Fertig', status: 'erledigt' }] },
  published: { '2027-01-04': { at: 'x' } },
}
const plan = {
  from: '2027-01-04',
  to: '2027-01-17',
  instances: [
    { key: 'b', date: '2027-01-12', startTime: '08:00', endTime: '10:00', objectId: 'o1', label: 'Büroreinigung', status: 'planned' },
    { key: 'a', date: '2027-01-05', startTime: '08:00', endTime: '10:00', objectId: 'o1', label: 'Büroreinigung', status: 'planned' },
    { key: 'c', date: '2027-01-06', startTime: '08:00', endTime: '10:00', objectId: 'o1', label: 'Büroreinigung', status: 'cancelled' },
    { key: 'd', date: '2027-02-06', startTime: '08:00', endTime: '10:00', objectId: 'o1', label: 'Büroreinigung', status: 'planned' },
  ],
  state: { assigned: (k) => (k === 'a' ? [{ employeeId: 'e1' }, { employeeId: 'weg' }] : []) },
}

test('Kopie: nur die erlaubten Bereiche, ohne Archiv, ohne heikle Angaben', () => {
  assert.deepEqual(snapshot(data, [], { plan, mondayOf }), {})
  assert.deepEqual(Object.keys(snapshot(data, ['objekte'], { plan, mondayOf })), ['objekte'])
  const all = snapshot(data, ['objekte', 'mitarbeitende', 'dienstplan', 'aufgaben'], { plan, mondayOf })
  assert.deepEqual(all.objekte, [{ id: 'o1', name: 'Kanzlei', kuerzel: 'K', adresse: 'Weg 1', region: '', lat: 47.8, lon: 13, ansprechperson: 'Alex', leistungen: ['Büroreinigung'] }])
  assert.deepEqual(all.mitarbeitende, [{ id: 'e1', personalnummer: '1001', name: 'Ana Muster', wochenstunden: 40 }])
  assert.deepEqual(all.dienstplan.map((x) => [x.id, x.objekt, x.personen.map((p) => p.name), x.veroeffentlicht]), [['a', 'Kanzlei', ['Ana Muster'], true], ['b', 'Kanzlei', [], false]])
  assert.deepEqual(all.aufgaben, [{ id: 'au1', titel: 'Rückruf', status: 'offen', faellig: '2027-01-05', dringend: true, zustaendig: 'Büro', objektId: '' }])
  const raw = JSON.stringify(all)
  for (const geheim of ['1234010180', 'AT6119', '1980', '0664', '4711', 'krank', 'vertraulich', 'hourlyRate', 'wageGroup', 'Licht aus']) assert.ok(!raw.includes(geheim), geheim)
})

test('Kopie: fehlende Bereiche machen keinen Fehler, Koordinaten fehlen als null', () => {
  const s = snapshot({ objects: [{ id: 'x', name: 'X' }] }, ['objekte', 'mitarbeitende', 'dienstplan', 'aufgaben'])
  assert.deepEqual(s.mitarbeitende, [])
  assert.deepEqual(s.aufgaben, [])
  assert.equal(s.dienstplan, undefined)
  assert.equal(s.objekte[0].lat, null)
})

test('Kennung: gleich bei gleichem Inhalt, anders bei einer Änderung, nur erlaubte Zeichen', () => {
  const a = signature(snapshot(data, ['objekte']))
  assert.equal(a, signature(snapshot(structuredClone(data), ['objekte'])))
  assert.notEqual(a, signature(snapshot({ ...data, objects: [{ ...data.objects[0], address: 'Weg 2' }] }, ['objekte'])))
  assert.match(a, /^[a-z0-9-]{5,60}$/)
})

const entry = (art, daten, von = 'Homepage') => ({ id: 'a'.repeat(24), art, at: '2027-01-02T10:00:00+01:00', von, daten })

test('Anfrage: Felder für den Vertrieb, feste Kennung, Quelle nach dem Namen des Programms', () => {
  const e = entry('anfragen', { name: 'Muster GmbH', kontakt: 'Alex', telefon: '0662 1', email: 'a@b.at', strasse: 'Weg 1', plz: '5020', ort: 'Salzburg', text: 'Bitte Angebot' })
  const c = caseFields(e)
  assert.equal(c.id, `vf-api-${'a'.repeat(24)}`)
  assert.equal(c.id, caseFields(e).id)
  assert.equal(c.source, 'website')
  assert.equal(caseFields({ ...e, von: 'Callcenter' }).source, 'sonstiges')
  assert.equal(c.requestDate, '2027-01-02')
  assert.deepEqual(c.lead, { name: 'Muster GmbH', contact: 'Alex', phone: '0662 1', email: 'a@b.at', street: 'Weg 1', zip: '5020', city: 'Salzburg' })
  assert.match(c.note, /^Bitte Angebot\n\nÜber „Homepage“/)
  assert.deepEqual(entrySummary(e).lines, ['Alex', '0662 1', 'a@b.at', 'Weg 1, 5020 Salzburg'])
})

test('Objekt: mit Ansprechperson, leere Felder fallen weg', () => {
  const o = objectFields(entry('objekte', { name: 'Bürohaus', adresse: 'Weg 1, 5020 Salzburg', kontakt: 'Alex', telefon: '0662 1' }), { short: 'BH', color: 3 })
  assert.equal(o.short, 'BH')
  assert.equal(o.contact, 'Alex')
  assert.equal(o.contacts[0].phone, '0662 1')
  assert.ok(!('instructions' in o))
  const plain = objectFields(entry('objekte', { name: 'Lager' }))
  assert.ok(!('contacts' in plain))
  assert.equal(plain.address, '')
})

test('Aufgabe: unbekanntes Objekt fällt weg, falsches Datum auch', () => {
  const ids = new Set(['o1'])
  const t = createTask(taskFields(entry('aufgaben', { titel: 'Rückruf', faellig: '2027-01-05', dringend: true, objektId: 'o1' }), ids), { newId: () => 'x' })
  assert.deepEqual([t.title, t.due, t.priority, t.objectId], ['Rückruf', '2027-01-05', 'hoch', 'o1'])
  assert.equal(taskProblem(t), '')
  assert.equal(taskFields(entry('aufgaben', { titel: 'x', objektId: 'fremd' }), ids).objectId, '')
  assert.equal(createTask(taskFields(entry('aufgaben', { titel: 'x', faellig: 'morgen' }), ids)).due, '')
  assert.match(entryTargetId(entry('aufgaben', {})), /^au-api-/)
})

test('Rechte: App und Webspace kennen dieselben Listen; Beispiel zu jedem Recht', () => {
  const php = readFileSync(new URL('../webspace-lib.php', import.meta.url), 'utf8')
  const list = (name) => [...php.match(new RegExp(`const ${name} = \\[([^\\]]*)\\]`))[1].matchAll(/'([^']+)'/g)].map((m) => m[1])
  assert.deepEqual(READ_RIGHTS.map(([id]) => id), list('API_LESEN').map((x) => `lesen.${x}`))
  assert.deepEqual(WRITE_RIGHTS.map(([id]) => id), list('API_SCHREIBEN').map((x) => `schreiben.${x}`))
  for (const [id] of RIGHTS) {
    const ex = example(id, 'https://app.example/api.php', 'K')
    assert.ok(ex.includes(`https://app.example/api.php/v1/${id.split('.')[1]}`), id)
    if (id.startsWith('schreiben')) assert.ok(JSON.parse(ex.match(/-d '(.*)'/)[1]), id)
  }
  assert.equal(rightsText(['lesen.objekte', 'schreiben.anfragen']), 'liest Objekte · schickt Anfragen')
  assert.equal(rightsText([]), '')
})
