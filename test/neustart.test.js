// Neu beginnen (core/neustart.js): Plan je Datei und Feld, feste Bereiche, Altbelege und versendete Rechnungen bleiben,
// ganze Dateien (Wochen, Einsätze, Touren, Fahrtenbuch, Protokoll), Bestätigung, Sicherung von heute.
// Ablauf im Browser: pruefung/neustart_app.mjs. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { NEU_BEREICHE, NEU_DATEIEN, neuBereit, neuBestaetigt, neuOrdnerBereich, neuPlan, neuVorgabe, neuZuLesen } from '../src/core/neustart.js'
import { DOC, MODULE_DOCS, YEAR_DOCS, splitData, yearPath } from '../src/storage/data-service.js'

const DATEN = {
  version: 3,
  employees: [
    { id: 'e1', name: 'Anna Test', hourlyWage: 14.5 },
    { id: 'e2', name: 'Bert Test' },
  ],
  skills: ['Glas'],
  tasks: [{ id: 't1', objectId: 'o1' }],
  rules: [{ id: 'r1' }],
  settings: { brand: 'Test', sicherung: { datum: '2026-12-16' } },
  objects: [{ id: 'o1', name: 'Objekt 1' }],
  absences: [{ id: 'a1', employeeId: 'e1', from: '2026-12-20', to: '2026-12-24', type: 'Urlaub' }],
  published: { '2026-12-14': { at: 'x' } },
  payroll: { '2026-11': { closed: true } },
  advances: [{ id: 'v1' }],
  allowances: [{ id: 'z1' }],
  payrollExport: { format: 'csv' },
  fakturierung: {
    ...MODULE_DOCS.fakturierung.empty(),
    customers: [{ id: 'k1' }],
    articles: [{ id: 'ar1' }],
    textBlocks: [{ id: 'tb1' }],
    documents: [
      { id: 'd1', kind: 'rechnung', number: 'RE-1', sent: [{ at: 'x' }] },
      { id: 'd2', kind: 'rechnung', number: 'RE-2' },
      { id: 'd3', kind: 'angebot' },
      { id: 'd4', kind: 'rechnung', number: 'AR-7', imported: { system: 'orgaMAX', ref: '7' } },
    ],
    settings: { series: { rechnung: { next: 3 } } },
  },
  kasse: { ...MODULE_DOCS.kasse.empty(), entries: [{ id: 'k1' }, { id: 'k2', imported: { system: 'alt', ref: '1' } }], closings: [{ month: '2026-11' }] },
  material: { ...MODULE_DOCS.material.empty(), articles: [{ id: 'm1' }], moves: [{ id: 'mv1' }, { id: 'mv2' }], settings: { sustainability: { meters: [{ id: 'z1', readings: [{ date: '2026-03-31', value: 12 }] }] } } },
  reklamationen: { items: [{ id: 'rk1' }, { id: 'rk2' }] },
  fahrzeuge: { ...MODULE_DOCS.fahrzeuge.empty(), vehicles: [{ id: 'f1' }] },
  unterweisungen: { types: [{ id: 'ut1' }], records: [{ id: 'ur1' }], sessions: [] },
  assistenz: { decided: { a: 1, b: 2 }, automations: { rules: [{ id: 'au1' }], log: [] } },
  matten: { ...MODULE_DOCS.matten.empty(), placements: [{ id: 'p1' }] },
  mattenBestand: { ...MODULE_DOCS.mattenBestand.empty(), bookings: [{ id: 'b1' }] },
  assignments: { '2026-12-14|x': { a: 1 } },
}

function ablage() {
  const docs = splitData(DATEN, ['2026-12-14'], [yearPath('mattenJobs', '2026')])
  const files = Object.keys(docs).map((path) => ({ path, size: 100 }))
  files.push({ path: 'matten/touren/2026/2026-12-14-t1.json' }, { path: 'fahrzeuge/fahrtenbuch/2026.json' }, { path: 'daten/aenderungen/2026.json' }, { path: 'regie/pdf/r1.pdf' }, { path: '_Sicherung/2026-12-01/objekte/objekte.json' }, { path: 'sonstiges/eigene.json' })
  const read = Object.fromEntries(neuZuLesen(files).map((p) => [p, { doc: docs[p], etag: `"${p.length}"` }]))
  return { files, read }
}

test('jede Datei der Module ist einem Bereich zugeordnet', () => {
  const ids = new Set(NEU_BEREICHE.map((b) => b.id))
  for (const [key, m] of Object.entries(MODULE_DOCS)) {
    assert.ok(NEU_DATEIEN[m.path], `${key}: ${m.path} fehlt in NEU_DATEIEN`)
  }
  for (const path of Object.values(DOC)) assert.ok(NEU_DATEIEN[path], path)
  for (const spec of Object.values(NEU_DATEIEN)) for (const b of Object.values(spec)) assert.ok(ids.has(b), b)
  // Dateien je Jahr werden ganz gelöscht: jede Art hat einen Bereich
  for (const key of Object.keys(YEAR_DOCS)) assert.ok(neuOrdnerBereich(yearPath(key, '2026')), key)
})

test('Vorgabe: Stammdaten bleiben, Bewegungsdaten werden geleert', () => {
  const { files, read } = ablage()
  const plan = neuPlan({ dateien: files, docs: read, vermerk: { at: '2026-12-16T10:00:00Z', by: 'Test' } })
  const byPath = Object.fromEntries(plan.schreiben.map((w) => [w.path, w]))
  // Mitarbeitende, Objekte, Einstellungen bleiben; Vermerk in den Einstellungen
  const master = byPath['daten/stammdaten.json'].doc
  assert.equal(master.employees.length, 2)
  assert.equal(master.tasks.length, 1)
  assert.deepEqual(master.rules, [{ id: 'r1' }])
  assert.equal(master.settings.neustart.by, 'Test')
  assert.equal(master.settings.sicherung.datum, '2026-12-16')
  assert.equal(plan.schreiben.at(-1).path, 'daten/stammdaten.json', 'Stammdaten mit Vermerk zuletzt')
  // Objekte bleiben unverändert: keine Datei
  assert.ok(!byPath['objekte/objekte.json'])
  // Zeitkonto: Wochen und Lohn weg, Löhne (pay), Lohnarten und Zulagen bleiben
  const konto = byPath['lohn/zeitkonto.json'].doc
  assert.deepEqual(konto.weeks, {})
  assert.deepEqual(konto.payroll, {})
  assert.deepEqual(konto.advances, [])
  assert.deepEqual(konto.pay, { e1: { hourlyWage: 14.5 } })
  assert.deepEqual(konto.allowances, [{ id: 'z1' }])
  assert.deepEqual(konto.export, { format: 'csv' })
  // Abwesenheiten leer
  assert.deepEqual(byPath['personal/abwesenheiten.json'].doc.absences, [])
  assert.deepEqual(byPath['daten/abwesend.json'].doc.absent, [])
  // Fakturierung: Kunden, Artikel, Textbausteine, Einstellungen bleiben; versendete und übernommene Rechnungen bleiben
  const fak = byPath['fakturierung/fakturierung.json'].doc
  assert.deepEqual(fak.customers, [{ id: 'k1' }])
  assert.deepEqual(fak.textBlocks, [{ id: 'tb1' }])
  assert.deepEqual(fak.settings, DATEN.fakturierung.settings)
  assert.deepEqual(
    fak.documents.map((d) => d.id),
    ['d1', 'd4'],
  )
  assert.equal(byPath['fakturierung/fakturierung.json'].eintraege, 2)
  // Kasse: übernommene Einträge bleiben
  const kasse = byPath['einkauf/kassenbuch.json'].doc
  assert.deepEqual(
    kasse.entries.map((e) => e.id),
    ['k2'],
  )
  assert.deepEqual(kasse.closings, [])
  // Material: Artikel und Zählerstände bleiben, Bewegungen weg
  const mat = byPath['material/material.json'].doc
  assert.deepEqual(mat.articles, [{ id: 'm1' }])
  assert.deepEqual(mat.moves, [])
  assert.equal(mat.settings.sustainability.meters[0].readings[0].value, 12)
  // Unterweisungen: Arten bleiben, erledigte weg; Assistenz: Regeln bleiben
  assert.deepEqual(byPath['unterweisungen/unterweisungen.json'].doc.types, [{ id: 'ut1' }])
  assert.deepEqual(byPath['unterweisungen/unterweisungen.json'].doc.records, [])
  assert.deepEqual(byPath['assistenz/entscheidungen.json'].doc.decided, {})
  assert.deepEqual(byPath['assistenz/entscheidungen.json'].doc.automations.rules, [{ id: 'au1' }])
  // Fahrzeuge und Liegeplätze bleiben, Bestand weg
  assert.ok(!byPath['fahrzeuge/fahrzeuge.json'])
  assert.ok(!byPath['matten/matten.json'])
  assert.deepEqual(byPath['matten/bestand.json'].doc.bookings, [])
  // eTag mitgegeben
  assert.ok(byPath['reklamationen/reklamationen.json'].etag)
  // gelöschte Dateien: Woche, Einsätze, Tour, Fahrtenbuch; Protokoll bleibt
  assert.deepEqual(
    plan.loeschen.map((x) => x.path),
    ['fahrzeuge/fahrtenbuch/2026.json', 'matten/einsaetze-2026.json', 'matten/touren/2026/2026-12-14-t1.json', 'plaene/2026/2026-12-14.json'],
  )
  assert.equal(plan.bereiche.plaene.dateien, 1)
  assert.equal(plan.bereiche.plaene.eintraege, 1, 'veröffentlichte Woche im Zeitkonto')
  assert.equal(plan.bereiche.protokoll.dateien, 1)
  assert.equal(plan.bereiche.mitarbeitende.eintraege, 2, 'nur Personen (Lohn und Qualifikationen sind Zusatz)')
  assert.equal(plan.bleibenBelege, 3)
  assert.equal(plan.anhaenge, 1)
  assert.deepEqual(plan.unbekannt, ['sonstiges/eigene.json'])
  assert.ok(!plan.loeschen.some((x) => x.path.startsWith('_Sicherung')))
})

test('Wahl: Mitarbeitende zurücksetzen, Pläne behalten, versendete Rechnungen nicht behalten', () => {
  const { files, read } = ablage()
  const behalten = new Set([...neuVorgabe()].filter((b) => b !== 'mitarbeitende'))
  behalten.add('plaene')
  const plan = neuPlan({ dateien: files, docs: read, behalten, optionen: { versendete: false } })
  const byPath = Object.fromEntries(plan.schreiben.map((w) => [w.path, w]))
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.employees, [])
  assert.deepEqual(byPath['lohn/zeitkonto.json'].doc.pay, {})
  assert.deepEqual(byPath['lohn/zeitkonto.json'].doc.weeks, { '2026-12-14': { at: 'x' } })
  assert.ok(!plan.loeschen.some((x) => x.path.startsWith('plaene/')))
  assert.deepEqual(
    byPath['fakturierung/fakturierung.json'].doc.documents.map((d) => d.id),
    ['d4'],
    'nur der übernommene Altbeleg',
  )
})

test('feste Bereiche lassen sich nicht abwählen', () => {
  const { files, read } = ablage()
  const plan = neuPlan({ dateien: files, docs: read, behalten: new Set() })
  const byPath = Object.fromEntries(plan.schreiben.map((w) => [w.path, w]))
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.rules, [{ id: 'r1' }])
  assert.ok(byPath['material/material.json'].doc.settings.sustainability)
  assert.deepEqual(byPath['material/material.json'].doc.articles, [])
  assert.ok(plan.loeschen.some((x) => x.path === 'daten/aenderungen/2026.json'))
})

test('alles behalten: nichts zu tun', () => {
  const { files, read } = ablage()
  const plan = neuPlan({ dateien: files, docs: read, behalten: new Set(NEU_BEREICHE.map((b) => b.id)) })
  assert.deepEqual(plan.schreiben, [])
  assert.deepEqual(plan.loeschen, [])
  assert.deepEqual(plan.weg, { eintraege: 0, dateien: 0 })
})

test('nicht gelesene Datei bleibt unverändert, Zahlen leerer Felder', () => {
  const plan = neuPlan({ dateien: [{ path: 'reklamationen/reklamationen.json' }, { path: '/plaene/2026/2026-12-07.json' }], docs: {} })
  assert.deepEqual(plan.schreiben, [])
  assert.deepEqual(
    plan.loeschen.map((x) => x.path),
    ['plaene/2026/2026-12-07.json'],
  )
  const leer = neuPlan({ dateien: [{ path: 'chat/chat.json' }], docs: { 'chat/chat.json': { doc: MODULE_DOCS.chat.empty() } } })
  assert.deepEqual(leer.schreiben, [], 'leere Datei muss nicht geschrieben werden')
})

test('Ordner-Bereiche', () => {
  assert.equal(neuOrdnerBereich('plaene/2026/2026-01-05.json'), 'plaene')
  assert.equal(neuOrdnerBereich('daten/plaene/2025/2025-12-29.json'), 'plaene')
  assert.equal(neuOrdnerBereich('matten/touren/2026/x.json'), 'matteneinsaetze')
  assert.equal(neuOrdnerBereich('matten/einsaetze-2027.json'), 'matteneinsaetze')
  assert.equal(neuOrdnerBereich('lohn/aenderungen/2026.json'), 'protokoll')
  assert.equal(neuOrdnerBereich('matten/matten.json'), '')
  assert.equal(neuOrdnerBereich('plaene/2026/foto.jpg'), '')
})

test('Bestätigung und Sicherung von heute', () => {
  assert.ok(neuBestaetigt('neu beginnen'))
  assert.ok(neuBestaetigt('  Neu   Beginnen '))
  assert.ok(!neuBestaetigt('neu'))
  assert.ok(!neuBestaetigt(''))
  assert.equal(neuBereit({}, '2026-12-16').ok, false)
  assert.match(neuBereit({ datum: '2026-12-15' }, '2026-12-16').grund, /nicht von heute/)
  assert.match(neuBereit({ datum: '2026-12-16', fehler: 2 }, '2026-12-16').grund, /2 nicht lesbare/)
  assert.deepEqual(neuBereit({ datum: '2026-12-16', fehler: 0 }, '2026-12-16'), { ok: true, grund: '' })
})
