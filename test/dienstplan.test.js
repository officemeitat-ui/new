import { test } from 'node:test'
import assert from 'node:assert/strict'

import { addDays } from '../src/core/dates.js'
import {
  bewerten,
  cleanVorgabe,
  dienstplanErstellen,
  findeObjekt,
  findePerson,
  gruendeText,
  kiVorgabenAnfrage,
  kiVorgabenPruefen,
  mitVorgaben,
  offeneGruende,
  unterschiede,
  verbessern,
  vorgabeText,
  zeitraum,
  zusammenfassung,
} from '../src/core/dienstplan.js'
import { holidayCalendar } from '../src/core/holidays.js'
import { buildInstances, PlanState } from '../src/core/plan.js'
import { createContext } from '../src/core/rules.js'
import { evaluateCandidate } from '../src/core/scheduler.js'

const allDays = Object.fromEntries([1, 2, 3, 4, 5, 6, 7].map((d) => [d, { from: '00:00', to: '24:00' }]))
const emp = (id, extra = {}) => ({ id, name: id, type: 'Vollzeit', weeklyHours: 40, skills: [], trained: ['o1', 'o2'], availability: allDays, ...extra })
const task = (id, objectId, weekdays, start, end, extra = {}) => ({ id, objectId, label: id, recurrence: { type: 'weekly', weekdays }, start, end, staff: 1, regulars: [], skills: [], holidayRule: 'findet_statt', ...extra })
const OBJECTS = [
  { id: 'o1', name: 'Kanzlei Lehen', short: 'Lehen' },
  { id: 'o2', name: 'Halle Wals', short: 'Wals' },
]
const WEEK = { from: '2026-11-02', to: '2026-11-08' }

function setup({ employees, tasks, objects = OBJECTS, absences = [], rules = {}, from = WEEK.from, to = WEEK.to }) {
  const data = { employees, objects, tasks, absences, rules, overrides: {} }
  const holidays = holidayCalendar(addDays(from, -7), addDays(to, 14))
  const ctx = createContext(data, holidays)
  const instances = buildInstances(data, addDays(from, -7), addDays(to, 7), holidays, ctx.rules)
  return { ctx, instances, byKey: new Map(instances.map((i) => [i.key, i])) }
}
const who = (assignments, key) => (assignments[key] || []).map((a) => a.employeeId)

// ---------------------------------------------------------------- Vorgaben

test('Dienstplan: Vorgabe „nicht einteilen“ gilt auch für die Stammkraft, andere übernehmen', () => {
  const s = setup({ employees: [emp('anna'), emp('bert')], tasks: [task('t', 'o1', [1, 2, 3, 4, 5], '08:00', '12:00', { regulars: ['anna'] })] })
  const vorgaben = [{ id: 'v1', art: 'frei', empId: 'anna', from: '2026-11-04', to: '2026-11-06' }]
  const r = dienstplanErstellen(s.ctx, s.instances, {}, { ...WEEK, vorgaben })
  assert.deepEqual(who(r.assignments, '2026-11-02|t'), ['anna'])
  assert.deepEqual(who(r.assignments, '2026-11-03|t'), ['anna'])
  for (const d of ['04', '05', '06']) assert.deepEqual(who(r.assignments, `2026-11-${d}|t`), ['bert'], d)
  assert.equal(r.nachher.offen.length, 0)
  assert.equal(r.nachher.besetzung, 1)
  assert.equal(r.unterschiede.neu, 5)
})

test('Dienstplan: widerspricht eine Einteilung der Vorgabe, wird sie freigegeben – fixierte bleiben als Konflikt', () => {
  const s = setup({ employees: [emp('anna'), emp('bert')], tasks: [task('t', 'o1', [1, 2], '08:00', '12:00')] })
  const assignments = { '2026-11-02|t': [{ employeeId: 'anna', locked: true }], '2026-11-03|t': [{ employeeId: 'anna', locked: false }] }
  const r = dienstplanErstellen(s.ctx, s.instances, assignments, { ...WEEK, vorgaben: [{ id: 'v', art: 'nicht_objekt', empId: 'anna', objectId: 'o1' }] })
  assert.deepEqual(who(r.assignments, '2026-11-02|t'), ['anna'], 'fixiert bleibt')
  assert.deepEqual(r.konflikte.map((k) => k.key), ['2026-11-02|t'])
  assert.match(r.konflikte[0].text, /nicht in diesem Objekt/)
  assert.deepEqual(r.freigegeben, [{ key: '2026-11-03|t', empId: 'anna' }])
  assert.deepEqual(who(r.assignments, '2026-11-03|t'), ['bert'])
})

test('Dienstplan: kein Wochenende, nur vormittags, keine Abenddienste, höchstens Stunden', () => {
  const tasks = [task('sa', 'o1', [6], '08:00', '12:00'), task('nm', 'o1', [2], '13:00', '16:00'), task('ab', 'o2', [3], '17:00', '20:00'), task('mo', 'o2', [1, 2, 4], '06:00', '10:00')]
  const s = setup({ employees: [emp('anna'), emp('zora', { weeklyHours: 20, type: 'Teilzeit' })], tasks })
  const v = [
    { id: '1', art: 'kein_wochenende', empId: 'anna' },
    { id: '2', art: 'nur_vormittag', empId: 'anna' },
    { id: '3', art: 'kein_abend', empId: 'anna' },
    { id: '4', art: 'max_stunden', empId: 'anna', hours: 8 },
  ]
  const ctx = mitVorgaben(s.ctx, v)
  const a = ctx.employeesById.get('anna')
  const state = new PlanState(s.instances, {})
  const ev = (key) => evaluateCandidate(ctx, state, a, s.byKey.get(key))
  assert.match(ev('2026-11-07|sa').blocking.map((i) => i.message).join(), /Wochenende/)
  assert.match(ev('2026-11-03|nm').blocking.map((i) => i.message).join(), /vormittags/)
  assert.match(ev('2026-11-04|ab').blocking.map((i) => i.message).join(), /vormittags/, 'erste passende Vorgabe')
  const abend = mitVorgaben(s.ctx, [v[2]])
  assert.match(evaluateCandidate(abend, state, a, s.byKey.get('2026-11-04|ab')).blocking.map((i) => i.message).join(), /Abenddienste/)
  assert.equal(ev('2026-11-02|mo').allowed, true)
  state.assign('anna', '2026-11-02|mo')
  state.assign('anna', '2026-11-03|mo')
  const third = ev('2026-11-05|mo')
  assert.equal(third.allowed, false)
  assert.match(third.blocking[0].message, /höchstens 8 h je Woche \(wären 12 h\)/)
  // ohne Vorgaben derselbe Kontext
  assert.equal(mitVorgaben(s.ctx, []), s.ctx)
})

test('Dienstplan: bevorzugt und Ziel „gerecht verteilt“ (Sonntage reihum)', () => {
  const s = setup({ employees: [emp('anna'), emp('bert')], tasks: [task('so', 'o1', [7], '08:00', '12:00')], from: '2026-11-02', to: '2026-11-29' })
  const range = { from: '2026-11-02', to: '2026-11-29' }
  const plain = dienstplanErstellen(s.ctx, s.instances, {}, { ...range, verbessern: false })
  const fair = dienstplanErstellen(s.ctx, s.instances, {}, { ...range, ziel: 'fair' })
  const count = (asg, id) => ['08', '15', '22', '29'].filter((d) => who(asg, `2026-11-${d}|so`).includes(id)).length
  assert.deepEqual([count(fair.assignments, 'anna'), count(fair.assignments, 'bert')], [2, 2])
  assert.equal(count(plain.assignments, 'anna') + count(plain.assignments, 'bert'), 4)
  const pref = dienstplanErstellen(s.ctx, s.instances, {}, { ...range, vorgaben: [{ id: 'p', art: 'bevorzugt', empId: 'bert', objectId: 'o1' }] })
  assert.equal(count(pref.assignments, 'bert'), 4)
})

test('Dienstplan: zwei Wochen auf einmal, vergangene Tage bleiben (ab heute)', () => {
  const s = setup({ employees: [emp('anna')], tasks: [task('t', 'o1', [1, 3, 5], '08:00', '10:00')], from: '2026-11-02', to: '2026-11-15' })
  const z = zeitraum('2026-11-04', 2, { today: '2026-11-04' })
  assert.deepEqual(z, { from: '2026-11-04', to: '2026-11-15', wochen: 2, monday: '2026-11-02' })
  assert.deepEqual(zeitraum('2026-11-02', 9, { today: '2026-10-01' }), { from: '2026-11-02', to: '2026-11-29', wochen: 4, monday: '2026-11-02' })
  assert.equal(zeitraum('2026-11-02', 1, { today: '2026-11-04', abHeute: false }).from, '2026-11-02')
  const r = dienstplanErstellen(s.ctx, s.instances, {}, z)
  assert.deepEqual(who(r.assignments, '2026-11-02|t'), [], 'Montag liegt vor heute')
  for (const k of ['2026-11-04|t', '2026-11-06|t', '2026-11-09|t', '2026-11-11|t', '2026-11-13|t']) assert.deepEqual(who(r.assignments, k), ['anna'], k)
  assert.match(zusammenfassung(r), /^5 von 5 Plätzen besetzt, 5 neu eingeteilt, Bewertung \d+ → \d+$/)
})

// ---------------------------------------------------------------- Verbesserung, Gründe, Bewertung

test('Dienstplan: Verbesserungsdurchlauf stellt Vertretungen um, Stammkräfte und fixierte bleiben', () => {
  // bert ist über Vertrag (Überstunden), clara hat noch Stunden frei
  const tasks = [task('lang', 'o2', [1, 2, 3, 4, 5], '06:00', '15:00', { regulars: ['bert'] }), task('x', 'o1', [6], '08:00', '12:00'), task('y', 'o1', [6], '13:00', '15:00')]
  const s = setup({ employees: [emp('bert'), emp('clara', { weeklyHours: 20, type: 'Teilzeit' })], tasks })
  const assignments = { ...Object.fromEntries(['02', '03', '04', '05', '06'].map((d) => [`2026-11-${d}|lang`, [{ employeeId: 'bert', locked: false }]])), '2026-11-07|x': [{ employeeId: 'bert', locked: false }], '2026-11-07|y': [{ employeeId: 'bert', locked: true }] }
  const state = new PlanState(s.instances, assignments)
  const res = verbessern(s.ctx, state, WEEK)
  assert.deepEqual(res.moves.map((m) => [m.key, m.von, m.zu]), [['2026-11-07|x', 'bert', 'clara']])
  assert.ok(res.moves[0].gewinn >= 5)
  assert.deepEqual(state.assigned('2026-11-07|y').map((a) => a.employeeId), ['bert'], 'fixiert')
  assert.deepEqual(state.assigned('2026-11-02|lang').map((a) => a.employeeId), ['bert'], 'Stammkraft')
  // Frist abgelaufen: bricht ab, ohne etwas zu ändern
  let t = 0
  const stop = verbessern(s.ctx, new PlanState(s.instances, assignments), { ...WEEK, frist: 0, now: () => (t += 10) })
  assert.equal(stop.abgebrochen, true)
  assert.equal(stop.moves.length, 0)
})

test('Dienstplan: Gründe für offene Einsätze mit Tipp', () => {
  const objects = [...OBJECTS, { id: 'o3', name: 'Labor', onlyTrained: true }]
  const employees = [emp('anna', { trained: [] }), emp('bert', { trained: [] }), emp('clara', { trained: [] }), emp('weg', { exitDate: '2026-10-31' })]
  const s = setup({ employees, objects, tasks: [task('lab', 'o3', [2], '08:00', '12:00')], absences: [{ employeeId: 'clara', type: 'Urlaub', from: '2026-11-02', to: '2026-11-06' }] })
  const r = dienstplanErstellen(s.ctx, s.instances, {}, WEEK)
  assert.equal(r.nachher.offen.length, 1)
  const o = r.nachher.offen[0]
  assert.deepEqual(o.gruende.map((g) => [g.code, g.n]), [['NOT_TRAINED', 2], ['ABSENT', 1]])
  assert.equal(gruendeText(o), 'nicht eingeschult (2), abwesend (1)')
  assert.match(o.tipp, /Einschulung/)
  assert.equal(offeneGruende(s.ctx, new PlanState(s.instances, {}), s.byKey.get('2026-11-03|lab')).gruende.length, 2)
})

test('Dienstplan: Bewertung mit Besetzung, Mehr- und Überstunden, Abzügen', () => {
  const tasks = [task('a', 'o1', [1, 2, 3, 4, 5], '06:00', '15:30'), task('b', 'o2', [2], '08:00', '12:00', { staff: 2, regulars: ['zora'] })]
  const s = setup({ employees: [emp('max'), emp('zora', { weeklyHours: 20, type: 'Teilzeit' })], tasks })
  const asg = Object.fromEntries(['02', '03', '04', '05', '06'].map((d) => [`2026-11-${d}|a`, [{ employeeId: 'max' }]]))
  const b = bewerten(s.ctx, s.instances, new PlanState(s.instances, asg), WEEK)
  assert.equal(b.plaetze, 7)
  assert.equal(b.besetzt, 5)
  assert.equal(b.offen.length, 1)
  assert.equal(b.stamm, 0)
  const max = b.personen.find((p) => p.empId === 'max')
  assert.equal(max.geplant, 5 * 9 * 60, '9,5 h minus 30 min Pause')
  assert.equal(max.ueber, 5 * 60)
  assert.equal(max.mehr, 5 * 60)
  assert.ok(b.abzuege.some((a) => a.text === 'offene Einsätze' && a.punkte === 14))
  assert.ok(b.abzuege.some((a) => a.text === 'Überstunden' && a.punkte === 5))
  assert.equal(b.punkte, 100 - b.abzuege.reduce((s2, a) => s2 + a.punkte, 0))
})

test('Dienstplan: Änderungen je Einsatz und Person', () => {
  const s = setup({ employees: [emp('a'), emp('b')], tasks: [task('t', 'o1', [1, 2], '08:00', '10:00')] })
  const d = unterschiede({ '2026-11-02|t': [{ employeeId: 'a' }], '2026-10-26|t': [{ employeeId: 'a' }] }, { '2026-11-02|t': [{ employeeId: 'b' }], '2026-11-03|t': [{ employeeId: 'a' }] }, s.instances, WEEK)
  assert.equal(d.rows.length, 2)
  assert.equal(d.neu, 2)
  assert.equal(d.weg, 1)
  assert.deepEqual(d.personen.get('a'), { neu: 1, weg: 1 })
  assert.deepEqual(d.personen.get('b'), { neu: 1, weg: 0 })
})

// ---------------------------------------------------------------- Vorgaben prüfen, KI

test('Dienstplan: Vorgabe prüfen und als Text', () => {
  const employees = [emp('anna', { name: 'Anna Huber' })]
  assert.equal(cleanVorgabe({ art: 'x', empId: 'anna' }, { employees }).error, 'Bitte die Art der Vorgabe wählen.')
  assert.equal(cleanVorgabe({ art: 'frei', empId: 'nein' }, { employees }).error, 'Bitte die Person wählen.')
  assert.equal(cleanVorgabe({ art: 'nicht_objekt', empId: 'anna' }, { employees, objects: OBJECTS }).error, 'Bitte das Objekt wählen.')
  assert.equal(cleanVorgabe({ art: 'frei', empId: 'anna', from: '2026-11-05', to: '2026-11-04' }, { employees }).error, '„bis“ liegt vor „von“.')
  assert.equal(cleanVorgabe({ art: 'frei', empId: 'anna', from: '2026-02-30' }, { employees }).error, 'Bitte ein gültiges Datum angeben.')
  assert.equal(cleanVorgabe({ art: 'max_stunden', empId: 'anna', hours: '99' }, { employees }).error, 'Bitte die Stunden je Woche angeben (0 bis 60).')
  const { vorgabe } = cleanVorgabe({ art: 'max_stunden', empId: 'anna', hours: '20,5' }, { employees, newId: () => 'v1' })
  assert.deepEqual(vorgabe, { id: 'v1', art: 'max_stunden', empId: 'anna', quelle: 'hand', hours: 20.5 })
  const names = { empName: () => 'Anna Huber', objName: () => 'Halle Wals' }
  assert.equal(vorgabeText(vorgabe, names), 'Anna Huber: höchstens 20,5 h je Woche')
  assert.equal(vorgabeText({ art: 'frei', empId: 'anna', from: '2026-11-04', to: '2026-11-06' }, names), 'Anna Huber: nicht einteilen 04.11.–06.11.')
  assert.equal(vorgabeText({ art: 'frei', empId: 'anna' }, names), 'Anna Huber: nicht einteilen im ganzen Zeitraum')
  assert.equal(vorgabeText({ art: 'bevorzugt', empId: 'anna', objectId: 'o2' }, names), 'Anna Huber: bevorzugt in Halle Wals')
})

test('Dienstplan-KI: Anfrage enthält nur Text und Zeitraum, keine Namenslisten', () => {
  const req = kiVorgabenAnfrage('Anna hat Mittwoch frei, Bert nicht in Wals.', { from: '2026-11-02', to: '2026-11-08', today: '2026-10-30' })
  const sent = JSON.stringify(req)
  assert.match(sent, /Heute: Freitag 2026-10-30/)
  assert.match(sent, /Mittwoch 2026-11-04/)
  assert.match(sent, /Anna hat Mittwoch frei/)
  assert.equal(req.output_config.format.type, 'json_schema')
  assert.deepEqual(req.output_config.format.schema.required, ['vorgaben', 'ziel', 'unklar'])
  assert.ok(!/Kanzlei Lehen|Huber/.test(sent))
})

test('Dienstplan-KI: Antwort zuordnen (Vorname, mehrdeutig, unbekannt, Zeitraum begrenzt, doppelt)', () => {
  const employees = [emp('a1', { name: 'Anna Huber' }), emp('b1', { name: 'Bert Maier' }), emp('b2', { name: 'Berta Maier' }), emp('c1', { name: 'Clara Novak', personnelNo: '17' })]
  assert.equal(findePerson('anna', employees).emp.id, 'a1')
  assert.equal(findePerson('17', employees).emp.id, 'c1')
  assert.deepEqual(findePerson('Maier', employees).auswahl.map((e) => e.id), ['b1', 'b2'])
  assert.deepEqual(findePerson('Xaver', employees), {})
  assert.equal(findeObjekt('wals', OBJECTS).obj.id, 'o2')
  let n = 0
  const r = kiVorgabenPruefen(
    {
      vorgaben: [
        { art: 'frei', person: 'Anna', objekt: '', von: '2026-10-28', bis: '2026-11-04', stunden: 0 },
        { art: 'frei', person: 'Anna', objekt: '', von: '2026-10-28', bis: '2026-11-04', stunden: 0 },
        { art: 'nicht_objekt', person: 'Clara Novak', objekt: 'Halle Wals', von: '', bis: '', stunden: 0 },
        { art: 'kein_abend', person: 'Maier', objekt: '', von: '', bis: '', stunden: 0 },
        { art: 'bevorzugt', person: 'Anna', objekt: 'Mond', von: '', bis: '', stunden: 0 },
        { art: 'frei', person: 'Clara', objekt: '', von: '2026-12-01', bis: '2026-12-02', stunden: 0 },
        { art: 'max_stunden', person: 'Clara', objekt: '', von: '', bis: '', stunden: 20 },
        { art: 'urlaub', person: 'Anna' },
      ],
      ziel: 'fair',
      unklar: ['Neuer Einsatz bei Spar', ''],
    },
    { employees, objects: OBJECTS, from: '2026-11-02', to: '2026-11-08', newId: () => `k${++n}` },
  )
  assert.deepEqual(
    r.vorgaben.map((v) => [v.art, v.empId, v.objectId || v.from || v.hours || '', v.to || '']),
    [
      ['frei', 'a1', '2026-11-02', '2026-11-04'],
      ['nicht_objekt', 'c1', 'o2', ''],
      ['max_stunden', 'c1', 20, ''],
    ],
  )
  assert.ok(r.vorgaben.every((v) => v.quelle === 'ki'))
  assert.deepEqual(
    r.offen.map((o) => o.grund),
    ['mehrdeutig: Bert Maier, Berta Maier', 'Objekt „Mond“ nicht gefunden', 'liegt außerhalb des geplanten Zeitraums', 'unbekannte Art'],
  )
  assert.deepEqual(r.offen[0].auswahl, ['b1', 'b2'])
  assert.equal(r.ziel, 'fair')
  assert.deepEqual(r.unklar, ['Neuer Einsatz bei Spar'])
  assert.equal(kiVorgabenPruefen({ ziel: 'egal' }, {}).ziel, 'ausgewogen')
})
