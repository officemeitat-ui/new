// Werkzeuge des KI-Assistenten für den Dienstplan-Assistenten (src/ai/tools-dienstplan.js) und das Lesen von Vorgaben
// aus Text (src/ai/extract.js readDienstplanVorgaben): Rechte, Vorschau ohne Änderung, Übernehmen mit Rückgängig,
// Namen nur eindeutig, an die KI nur Text und Zeitraum.
import { test } from 'node:test'
import assert from 'node:assert/strict'

import { availableTools } from '../src/ai/registry.js'
import '../src/ai/tools.js'
import '../src/ai/tools-dienstplan.js'
import { readDienstplanVorgaben } from '../src/ai/extract.js'
import { addDays, mondayOf, todayISO } from '../src/core/dates.js'
import { createDemoData } from '../src/data/demo.js'
import { app } from '../src/ui/context.js'

const role = (seen, edited = []) => ({ all: false, sees: (m) => seen.includes(m) || edited.includes(m), canEdit: (m) => edited.includes(m) })
const NEW = ['dienstplan_erstellen', 'dienstplan_vorschau']
const names = () => availableTools().map((t) => t.name).filter((n) => NEW.includes(n))
const tool = (name) => availableTools().find((t) => t.name === name)

async function withApp(patch, fn) {
  const keys = ['access', 'readOnly', 'data', 'service', 'locked', 'dataVersion']
  const before = Object.fromEntries(keys.map((k) => [k, app[k]]))
  const hadDoc = 'document' in globalThis
  // renderNow zeichnet in #app: hier gibt es keins (zeichnet dann nichts)
  if (!hadDoc) globalThis.document = { getElementById: (id) => (id === 'toast' ? { innerHTML: '', hidden: true } : null), querySelector: () => null, querySelectorAll: () => [], activeElement: null, body: { classList: { contains: () => false, add() {}, remove() {}, toggle() {} } }, createElement: () => ({ classList: { add() {} }, append() {}, remove() {} }) }
  // Meldungen bleiben einige Sekunden stehen: deren Zeitgeber halten den Test nicht auf
  const realTimeout = globalThis.setTimeout
  globalThis.setTimeout = (fn, ms, ...args) => {
    const h = realTimeout(fn, ms, ...args)
    h?.unref?.()
    return h
  }
  Object.assign(app, patch)
  try {
    return await fn()
  } finally {
    await new Promise((r) => realTimeout(r, 5)) // Meldung „Rückgängig“ kommt verzögert
    Object.assign(app, before)
    globalThis.setTimeout = realTimeout
    if (!hadDoc) delete globalThis.document
  }
}

test('Dienstplan-Werkzeuge: Rechte wie die Planung, Erstellen nur mit Schreibrecht und Bestätigung', async () => {
  await withApp({ access: null, readOnly: false }, () => {
    assert.deepEqual(names(), NEW)
    for (const t of availableTools().filter((x) => NEW.includes(x.name))) {
      assert.ok(t.description.length >= 60 && t.label, t.name)
      assert.ok(!/claude|opus|sonnet|haiku/i.test(t.description), 'keine Modellnamen')
    }
    assert.equal(tool('dienstplan_erstellen').write, true)
    assert.equal(typeof tool('dienstplan_erstellen').summary, 'function')
  })
  await withApp({ access: role(['planung']), readOnly: false }, () => assert.deepEqual(names(), ['dienstplan_vorschau']))
  await withApp({ access: role([], ['planung']), readOnly: false }, () => assert.deepEqual(names(), NEW))
  await withApp({ access: null, readOnly: true }, () => assert.deepEqual(names(), ['dienstplan_vorschau']))
  await withApp({ access: role(['material']), readOnly: false }, () => assert.deepEqual(names(), []))
})

test('Dienstplan-Werkzeuge: Vorschau ändert nichts, Erstellen übernimmt mit Vorgaben, Namen eindeutig', async () => {
  const monday = addDays(mondayOf(todayISO()), 7)
  const data = createDemoData(monday)
  data.assignments = {}
  const saved = []
  const service = { ensureWeeks: async () => {}, schedule: () => saved.push(1), version: 1, weeks: [] }
  await withApp({ access: null, readOnly: false, data, service, locked: false, dataVersion: 1 }, async () => {
    const anna = data.employees.find((e) => !e.inactive)
    const input = { von: monday, wochen: 1, ziel: 'ueberstunden', vorgaben: [{ art: 'frei', person: anna.name, von: monday, bis: addDays(monday, 2) }] }
    const v = await tool('dienstplan_vorschau').run(input)
    assert.deepEqual(data.assignments, {}, 'Vorschau ändert nichts')
    assert.ok(v.bewertung.nachher > v.bewertung.vorher, 'besser als leer')
    assert.match(v.vorgaben[0], new RegExp(anna.name))
    assert.ok(v.aenderungen.neu > 0)
    const s = await tool('dienstplan_erstellen').summary(input)
    assert.equal(s.title, 'Dienstplan übernehmen')
    assert.ok(s.lines.some((l) => /Vorgabe:/.test(l)) && s.lines.some((l) => /Bewertung/.test(l)))
    const r = await tool('dienstplan_erstellen').run(input)
    assert.equal(r.erledigt, true)
    assert.ok(Object.keys(data.assignments).length > 0, 'übernommen')
    assert.ok(saved.length >= 1, 'gespeichert')
    // Vorgabe eingehalten: Anna Mo–Mi nicht eingeteilt
    for (const [key, list] of Object.entries(data.assignments)) if (key.slice(0, 10) <= addDays(monday, 2)) assert.ok(!list.some((a) => a.employeeId === anna.id && !a.locked), key)
    assert.match(data.logs[monday].at(-1).text, /Dienstplan-Assistent/)
    // unbekannte und mehrdeutige Namen: Fehler statt Raten
    await assert.rejects(async () => tool('dienstplan_vorschau').run({ von: monday, vorgaben: [{ art: 'frei', person: 'Niemand Unbekannt' }] }), /nicht gefunden/)
    await assert.rejects(async () => tool('dienstplan_vorschau').run({ von: monday, vorgaben: [{ art: 'nicht_objekt', person: anna.name, objekt: 'gibt es nicht xyz' }] }), /Objekt/)
    // keine Änderungen: Bestätigung meldet das statt eines leeren Schritts
    app.data = { ...data, employees: [], assignments: {} }
    await assert.rejects(async () => tool('dienstplan_erstellen').summary({ von: monday }), /Keine Änderungen/)
  })
})

test('Vorgaben aus Text: an die KI nur Text und Zeitraum, Namen ordnet die App zu', async () => {
  const employees = [
    { id: 'e1', name: 'Anna Berger' },
    { id: 'e2', name: 'Bert Huber' },
    { id: 'e3', name: 'Anna Maier' },
  ]
  const objects = [{ id: 'o1', name: 'Halle Wals' }]
  let sent = null
  const send = async (params) => {
    sent = params
    return JSON.stringify({ vorgaben: [{ art: 'frei', person: 'Bert', objekt: '', von: '2027-01-06', bis: '2027-01-08', stunden: 0 }, { art: 'nicht_objekt', person: 'Bert Huber', objekt: 'Wals', von: '', bis: '', stunden: 0 }, { art: 'max_stunden', person: 'Anna', objekt: '', von: '', bis: '', stunden: 20 }], ziel: 'ueberstunden', unklar: ['Kaffee kaufen'] })
  }
  let n = 0
  const res = await readDienstplanVorgaben('Bert hat Mittwoch bis Freitag frei und nicht in Wals, Anna höchstens 20 Stunden, wenig Überstunden', { from: '2027-01-04', to: '2027-01-10', today: '2027-01-02', employees, objects, newId: () => `v${++n}`, send })
  const wire = JSON.stringify(sent)
  assert.ok(!/Berger|Maier|e1|e2|Halle/.test(wire), 'keine Listen mit Namen an die KI')
  assert.ok(wire.includes('2027-01-04') && sent.output_config?.format?.type === 'json_schema')
  assert.deepEqual(res.vorgaben.map((v) => [v.art, v.empId]), [['frei', 'e2'], ['nicht_objekt', 'e2']])
  assert.equal(res.vorgaben[1].objectId, 'o1')
  assert.equal(res.offen.length, 1, '„Anna“ ist nicht eindeutig')
  assert.deepEqual([...res.offen[0].auswahl].sort(), ['e1', 'e3'])
  assert.equal(res.ziel, 'ueberstunden')
  assert.deepEqual(res.unklar, ['Kaffee kaufen'])
  await assert.rejects(() => readDienstplanVorgaben('  ', { send }), /eintippen/)
})
