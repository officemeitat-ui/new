// Datenschutz (core/datenschutz.js): Fristen und Verzeichnis vollständig, Ausgeschiedene nach 7 Jahren kürzen, Auskunft
// findet alle Einträge einer Person (Kennung in Personenfeldern, E-Mail, Name, Ablage unter der Kennung). Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { akteWithout, areaOf, auskunft, auskunftText, exitDue, KEEP_FIELDS, personRecords, reduceEmployee, RETENTION, VERZEICHNIS, verzeichnisText } from '../src/core/datenschutz.js'

test('Fristen und Verzeichnis: jeder Eintrag vollständig, Schlüssel eindeutig', () => {
  for (const r of RETENTION) assert.ok(r.id && r.label && r.frist && r.grundlage && ['auto', 'manuell', 'pruefen'].includes(r.art), r.id)
  const keys = VERZEICHNIS.flatMap((v) => v.keys)
  assert.equal(new Set(keys).size, keys.length, 'jeder Schlüssel nur einmal')
  for (const v of VERZEICHNIS) for (const f of ['name', 'zweck', 'betroffene', 'daten', 'grundlage', 'empfaenger', 'frist']) assert.ok(v[f], `${v.id}.${f}`)
  assert.equal(areaOf('reklamationen').id, 'qualitaet')
  assert.match(areaOf('xyz').name, /Sonstige/)
  const t = verzeichnisText({ firma: 'Muster Reinigung GmbH', today: '2026-11-29' })
  assert.match(t, /Art\. 30 DSGVO\) – Muster Reinigung GmbH/)
  assert.match(t, /Löschfrist: 7 Jahre \(§ 132 BAO\)/)
})

test('Ausgeschiedene: fällig nach Ende von Austrittsjahr + 7, kürzen behält Name und Dienstzeit', () => {
  const emps = [
    { id: 'e1', name: 'Erika Beispiel', exitDate: '2018-06-30', entryDate: '2010-01-01', email: 'erika@example.at', phone: '0664 000', address: 'Teststraße 1', note: 'x', lang: 'ro', hourlyWage: 13, wageGroup: 'II', skills: ['a'], personnelNo: '17', weeklyHours: 20 },
    { id: 'e2', name: 'Max Muster', exitDate: '2019-03-31' },
    { id: 'e3', name: 'Aktiv' },
    { id: 'e4', name: 'Schon gekürzt', exitDate: '2010-01-01', reducedAt: '2020-01-01' },
  ]
  assert.deepEqual(exitDue(emps, '2026-11-29').map((d) => [d.emp.id, d.since]), [['e1', '2026-01-01']])
  assert.deepEqual(exitDue(emps, '2027-01-01').map((d) => d.emp.id), ['e1', 'e2'])
  const r = reduceEmployee(emps[0], '2026-11-29T10:00:00Z')
  assert.deepEqual(r, { id: 'e1', name: 'Erika Beispiel', exitDate: '2018-06-30', entryDate: '2010-01-01', personnelNo: '17', weeklyHours: 20, reducedAt: '2026-11-29T10:00:00Z' })
  assert.ok(Object.keys(r).every((k) => KEEP_FIELDS.includes(k)))
  assert.deepEqual(akteWithout({ entries: [{ employeeId: 'e1' }, { employeeId: 'e2' }], talks: [{ employeeId: 'e1' }], settings: {} }, 'e1'), { entries: [{ employeeId: 'e2' }], talks: [], settings: {} })
})

test('Auskunft: Kennung in Personenfeldern, E-Mail, Name, Ablage unter der Kennung; keine Fremdtreffer', () => {
  const data = {
    employees: [{ id: 'e1', name: 'Erika Beispiel' }],
    assignments: { '2026-12-03|t10': [{ employeeId: 'e1', locked: true }, { employeeId: 'e2' }] },
    absences: [{ id: 'a1', employeeId: 'e1', type: 'Urlaub', from: '2026-12-01', to: '2026-12-02' }, { id: 'a2', employeeId: 'e2' }],
    objects: [{ id: 'o1', name: 'Büro', staff: ['e1', 'e3'] }, { id: 'e1x', name: 'e1' }],
    reklamationen: { items: [{ id: 'r1', text: 'Meldung', by: 'Erika Beispiel' }, { id: 'r2', text: 'e1 im Text', by: 'Max' }] },
    mitBestaetigt: { receipts: { e1: { m1: '2026-11-01' }, e2: { m1: '2026-11-02' } } },
    posteingang: { items: [{ id: 'p1', from: 'ERIKA@example.at' }] },
    settings: { owner: 'e1' },
  }
  const { bereiche } = personRecords(data, { id: 'e1', email: 'erika@example.at', name: 'Erika Beispiel' })
  assert.deepEqual(Object.keys(bereiche).sort(), ['absences', 'assignments', 'mitBestaetigt', 'objects', 'posteingang', 'reklamationen'])
  assert.deepEqual(bereiche.assignments.map((x) => x.pfad), ['assignments.2026-12-03|t10[0]'])
  assert.deepEqual(bereiche.absences.map((x) => x.eintrag.id), ['a1'])
  assert.deepEqual(bereiche.objects.map((x) => x.eintrag.id), ['o1'], 'Wert „e1“ im Feld name ist kein Personenfeld')
  assert.deepEqual(bereiche.reklamationen.map((x) => x.eintrag.id), ['r1'])
  assert.deepEqual(bereiche.mitBestaetigt[0], { pfad: 'mitBestaetigt.receipts.e1', eintrag: { m1: '2026-11-01' } })
  const a = auskunft(data, { id: 'e1', name: 'Erika Beispiel', personnelNo: '17', email: 'erika@example.at' }, { today: '2026-11-29', by: 'Büro', firma: 'Muster GmbH' })
  assert.equal(a.bereiche.length, 6)
  const plan = a.bereiche.find((b) => b.schluessel === 'absences')
  assert.equal(plan.bereich, 'Einsatz- und Dienstplanung')
  const t = auskunftText(a)
  assert.match(t, /Betroffene Person: Erika Beispiel \(Personalnummer 17\)/)
  assert.match(t, /- Einsatz- und Dienstplanung \(absences\): 1 Eintrag/)
  assert.match(t, /Datenschutzbehörde/)
  assert.doesNotMatch(t, /\bid: e1\b/)
})

test('Kürzen: das Änderungsprotokoll hält die gelöschten Werte nicht fest', async () => {
  const { changedFields } = await import('../src/core/audit.js')
  const before = { id: 'e1', name: 'Erika Beispiel', email: 'erika@example.at', phone: '0664 1234567', exitDate: '2018-06-30' }
  const after = reduceEmployee(before, '2026-11-29T10:00:00Z')
  const f = changedFields(before, after)
  assert.ok(f.some((x) => x.f === 'reducedAt'))
  assert.ok(!JSON.stringify(f).includes('erika@example.at') && !JSON.stringify(f).includes('0664'), JSON.stringify(f))
  assert.equal(f.find((x) => x.f === 'email').from, 'gelöscht (Datenschutz)')
  // sonst wie bisher
  assert.equal(changedFields({ phone: '1' }, { phone: '2' })[0].from, '1')
})
