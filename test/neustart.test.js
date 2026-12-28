// Neu beginnen (core/neustart.js): Plan je Datei und Feld, feste Bereiche, festgeschriebene und übernommene Belege
// bleiben, Lagerbestand als Übertrag, Wochen und Dateien je Jahr werden leer geschrieben (Touren gelöscht, Protokoll
// bleibt), Bestätigung, Sicherung von heute, Abruf vom Webspace erst ab dem Neubeginn.
// Ablauf im Browser: pruefung/neustart_app.mjs. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { NEU_BEREICHE, NEU_DATEIEN, neuBereit, neuBestaetigt, neuOrdnerBereich, neuPlan, neuSeit, neuVeraltet, neuVorgabe, neuZuLesen } from '../src/core/neustart.js'
import { stockMap } from '../src/core/material.js'
import { DOC, MODULE_DOCS, YEAR_DOCS, splitData, yearPath } from '../src/storage/data-service.js'

let n = 0
const UHR = { heute: '2026-12-16', at: '2026-12-16T10:00:00.000Z', newId: () => `id${++n}` }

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
      { id: 'd5', kind: 'storno', number: 'RE-3', ref: 'd2' },
    ],
    letters: [
      { id: 'l1', status: 'versendet', serialId: 's1', sent: [{ at: 'x' }] },
      { id: 'l2', status: 'entwurf' },
      { id: 'l3', status: 'gedruckt', printedAt: 'x' },
    ],
    serials: [{ id: 's1' }, { id: 's2' }],
    priceRuns: [{ id: 'pr1' }],
    bank: { tx: [{ id: 'bt1' }], hashes: { h: '2026-12-01' } },
    sepa: { batches: [{ id: 'sb1' }] },
    settings: { series: { rechnung: { next: 4 } } },
  },
  einkauf: { ...MODULE_DOCS.einkauf.empty(), suppliers: [{ id: 'sup1' }], invoices: [{ id: 'i1', no: 'ER-1' }, { id: 'i2', imported: { system: 'orgaMAX' } }], sepaRuns: [{ id: 'sr1' }], bankIgnored: { bx: { by: 'x' } } },
  kasse: { ...MODULE_DOCS.kasse.empty(), entries: [{ id: 'k1' }, { id: 'k2', imported: { system: 'alt', ref: '1' } }], counts: [{ id: 'c1' }], closings: [{ month: '2026-11' }] },
  material: {
    ...MODULE_DOCS.material.empty(),
    articles: [{ id: 'm1' }],
    moves: [
      { id: 'mv1', date: '2026-12-01', articleId: 'm1', loc: 'main', qty: 10 },
      { id: 'mv2', date: '2026-12-16', articleId: 'm1', loc: 'main', qty: -3 },
      { id: 'mv3', date: '2026-12-02', articleId: 'm2', loc: 'main', qty: 4 },
      { id: 'mv4', date: '2026-12-03', articleId: 'm2', loc: 'main', qty: -4 },
      { id: 'mv5', date: '2027-01-05', articleId: 'm1', loc: 'main', qty: 5 },
    ],
    orders: [{ id: 'o1' }],
    settings: { sustainability: { meters: [{ id: 'z1', readings: [{ date: '2026-03-31', value: 12 }] }] } },
  },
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
  const files = Object.keys(docs).map((path) => ({ path, size: 100, etag: `"e-${path.length}"` }))
  files.push({ path: 'matten/touren/2026/2026-12-14-t1.json' }, { path: 'fahrzeuge/fahrtenbuch/2026.json', etag: '"fb"' }, { path: 'daten/aenderungen/2026.json' }, { path: 'daten/plaene/2025/2025-12-29.json' }, { path: 'regie/pdf/r1.pdf' }, { path: '_Sicherung/2026-12-01/objekte/objekte.json' }, { path: 'sonstiges/eigene.json' })
  const read = Object.fromEntries(neuZuLesen(files).map((p) => [p, { doc: docs[p], etag: `"${p.length}"` }]))
  return { files, read }
}
const plan = (opts = {}) => {
  const { files, read } = ablage()
  const p = neuPlan({ dateien: files, docs: read, ...opts, optionen: { ...UHR, ...(opts.optionen || {}) } })
  return { ...p, byPath: Object.fromEntries(p.schreiben.map((w) => [w.path, w])) }
}

test('jede Datei der Module ist einem Bereich zugeordnet', () => {
  const ids = new Set(NEU_BEREICHE.map((b) => b.id))
  for (const [key, m] of Object.entries(MODULE_DOCS)) {
    assert.ok(NEU_DATEIEN[m.path], `${key}: ${m.path} fehlt in NEU_DATEIEN`)
  }
  for (const path of Object.values(DOC)) assert.ok(NEU_DATEIEN[path], path)
  for (const spec of Object.values(NEU_DATEIEN)) for (const b of Object.values(spec)) assert.ok(ids.has(b), b)
  // Dateien je Jahr: jede Art hat einen Bereich
  for (const key of Object.keys(YEAR_DOCS)) assert.ok(neuOrdnerBereich(yearPath(key, '2026')), key)
  // leere Dateien je Jahr wie YEAR_DOCS
  const p = neuPlan({ dateien: Object.keys(YEAR_DOCS).map((key) => ({ path: yearPath(key, '2026') })), behalten: new Set(), optionen: UHR })
  for (const x of p.leeren) {
    const key = Object.keys(YEAR_DOCS).find((k) => yearPath(k, '2026') === x.path)
    assert.deepEqual(x.doc, YEAR_DOCS[key].empty(), x.path)
  }
})

test('Vorgabe: Stammdaten bleiben, Bewegungsdaten werden geleert', () => {
  const p = plan({ vermerk: { at: '2026-12-16T10:00:00Z', by: 'Test' } })
  const { byPath } = p
  // Mitarbeitende, Objekte, Einstellungen, Qualifikationen bleiben; Vermerk in den Einstellungen
  const master = byPath['daten/stammdaten.json'].doc
  assert.equal(master.employees.length, 2)
  assert.equal(master.tasks.length, 1)
  assert.deepEqual(master.skills, ['Glas'])
  assert.deepEqual(master.rules, [{ id: 'r1' }])
  assert.equal(master.settings.neustart.by, 'Test')
  assert.equal(master.settings.sicherung.datum, '2026-12-16')
  assert.equal(p.schreiben.at(-1).path, 'daten/stammdaten.json', 'Stammdaten mit Vermerk zuletzt')
  // Objekte und Abwesenheiten bleiben unverändert: keine Datei
  assert.ok(!byPath['objekte/objekte.json'])
  assert.ok(!byPath['personal/abwesenheiten.json'])
  assert.ok(!byPath['daten/abwesend.json'])
  // Zeitkonto: Wochen und Lohn weg, Löhne (pay), Lohnarten und Zulagen bleiben
  const konto = byPath['lohn/zeitkonto.json'].doc
  assert.deepEqual(konto.weeks, {})
  assert.deepEqual(konto.payroll, {})
  assert.deepEqual(konto.advances, [])
  assert.deepEqual(konto.pay, { e1: { hourlyWage: 14.5 } })
  assert.deepEqual(konto.allowances, [{ id: 'z1' }])
  assert.deepEqual(konto.export, { format: 'csv' })
  // Fakturierung: Kunden, Artikel, Textbausteine, Preisanpassungen, Einstellungen bleiben; Belege mit Nummer bleiben
  // (auch das Storno), der Entwurf ohne Nummer geht; versendete und gedruckte Briefe samt Serienbrief bleiben
  const fak = byPath['fakturierung/fakturierung.json'].doc
  assert.deepEqual(fak.customers, [{ id: 'k1' }])
  assert.deepEqual(fak.textBlocks, [{ id: 'tb1' }])
  assert.deepEqual(fak.priceRuns, [{ id: 'pr1' }])
  assert.deepEqual(fak.settings, DATEN.fakturierung.settings)
  assert.deepEqual(
    fak.documents.map((d) => d.id),
    ['d1', 'd2', 'd4', 'd5'],
  )
  assert.deepEqual(
    fak.letters.map((d) => d.id),
    ['l1', 'l3'],
  )
  assert.deepEqual(
    fak.serials.map((d) => d.id),
    ['s1'],
  )
  assert.deepEqual(fak.bank, DATEN.fakturierung.bank, 'Bankabgleich bleibt')
  assert.deepEqual(fak.sepa, DATEN.fakturierung.sepa, 'Lastschriften bleiben')
  assert.equal(byPath['fakturierung/fakturierung.json'].eintraege, 3)
  // Einkauf und Kasse bleiben ganz (Eingangsrechnungen, Überweisungen, Kassenbuch nach § 131 BAO)
  assert.ok(!byPath['einkauf/einkauf.json'])
  assert.ok(!byPath['einkauf/kassenbuch.json'])
  // Material: Artikel und Zählerstände bleiben, Bewegungen bis heute als Übertrag (Bestand gleich), spätere bleiben
  const mat = byPath['material/material.json'].doc
  assert.deepEqual(mat.articles, [{ id: 'm1' }])
  assert.deepEqual(mat.orders, [])
  assert.deepEqual(
    mat.moves.map((m) => [m.kind || 'x', m.articleId, m.qty, m.date]),
    [
      ['saldo', 'm1', 7, '2026-12-16'],
      ['x', 'm1', 5, '2027-01-05'],
    ],
  )
  const bestand = (moves) => [...stockMap(moves)].filter(([, q]) => q)
  assert.deepEqual(bestand(mat.moves), bestand(DATEN.material.moves), 'Bestand unverändert')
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
  // Woche, Einsätze und Fahrtenbuch werden leer geschrieben (mit eTag der Liste), Tour und frühere Ablage gelöscht
  assert.deepEqual(
    p.leeren.map((x) => [x.path, x.etag]),
    [
      ['fahrzeuge/fahrtenbuch/2026.json', '"fb"'],
      ['matten/einsaetze-2026.json', `"e-${'matten/einsaetze-2026.json'.length}"`],
      ['plaene/2026/2026-12-14.json', `"e-${'plaene/2026/2026-12-14.json'.length}"`],
    ],
  )
  assert.deepEqual(p.leeren.at(-1).doc, { monday: '2026-12-14', assignments: {}, overrides: {}, log: [] })
  assert.deepEqual(p.leeren[0].doc, { schema: 1, trips: [] })
  assert.deepEqual(
    p.loeschen.map((x) => x.path),
    ['daten/plaene/2025/2025-12-29.json', 'matten/touren/2026/2026-12-14-t1.json'],
  )
  assert.equal(p.weg.dateien, 5)
  assert.equal(p.bereiche.plaene.dateien, 2)
  assert.equal(p.bereiche.plaene.eintraege, 1, 'veröffentlichte Woche im Zeitkonto')
  assert.equal(p.bereiche.protokoll.dateien, 1)
  assert.equal(p.bereiche.mitarbeitende.eintraege, 2, 'nur Personen (Lohn ist Zusatz)')
  // Belege, die bleiben: 4 Rechnungen, 2 Briefe, 1 Serienbrief, 2 Eingangsrechnungen, 2 Kasseneinträge
  assert.equal(p.bleibenBelege, 11)
  assert.equal(p.anhaenge, 1)
  assert.deepEqual(p.unbekannt, ['sonstiges/eigene.json'])
  assert.ok(![...p.loeschen, ...p.leeren].some((x) => x.path.startsWith('_Sicherung') || x.path.includes('aenderungen')))
})

test('Wahl: Mitarbeitende und Urlaub zurücksetzen, Pläne behalten, festgeschriebene Belege nicht behalten', () => {
  const behalten = new Set([...neuVorgabe()].filter((b) => b !== 'mitarbeitende' && b !== 'abwesenheiten'))
  behalten.add('plaene')
  const { byPath, leeren, loeschen } = plan({ behalten, optionen: { festgeschrieben: false } })
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.employees, [])
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.skills, ['Glas'], 'Qualifikationen gehören zu den Einstellungen')
  assert.deepEqual(byPath['lohn/zeitkonto.json'].doc.pay, {})
  assert.deepEqual(byPath['lohn/zeitkonto.json'].doc.weeks, { '2026-12-14': { at: 'x' } })
  assert.deepEqual(byPath['personal/abwesenheiten.json'].doc.absences, [])
  assert.deepEqual(byPath['daten/abwesend.json'].doc.absent, [])
  assert.ok(![...leeren, ...loeschen].some((x) => /plaene\//.test(x.path)))
  const fak = byPath['fakturierung/fakturierung.json'].doc
  assert.deepEqual(
    fak.documents.map((d) => d.id),
    ['d4'],
    'nur der übernommene Altbeleg',
  )
  assert.deepEqual(fak.letters, [])
  assert.deepEqual(fak.serials, [])
  assert.deepEqual(fak.bank, {})
  assert.deepEqual(fak.sepa, {})
  const ek = byPath['einkauf/einkauf.json'].doc
  assert.deepEqual(
    ek.invoices.map((x) => x.id),
    ['i2'],
  )
  assert.deepEqual(ek.suppliers, [{ id: 'sup1' }])
  assert.deepEqual(ek.sepaRuns, [])
  assert.deepEqual(ek.bankIgnored, {})
  const kasse = byPath['einkauf/kassenbuch.json'].doc
  assert.deepEqual(
    kasse.entries.map((e) => e.id),
    ['k2'],
  )
  assert.deepEqual(kasse.counts, [])
  assert.deepEqual(kasse.closings, [])
})

test('feste Bereiche lassen sich nicht abwählen', () => {
  const { byPath, leeren, loeschen } = plan({ behalten: new Set() })
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.rules, [{ id: 'r1' }])
  assert.deepEqual(byPath['daten/stammdaten.json'].doc.skills, ['Glas'])
  assert.ok(byPath['material/material.json'].doc.settings.sustainability)
  assert.deepEqual(byPath['material/material.json'].doc.articles, [])
  assert.ok(![...leeren, ...loeschen].some((x) => x.path === 'daten/aenderungen/2026.json'), 'Protokoll bleibt immer')
  for (const id of ['zaehler', 'einstellungen', 'protokoll']) assert.ok(NEU_BEREICHE.find((b) => b.id === id).fest, id)
})

test('alles behalten: nichts zu tun', () => {
  const p = plan({ behalten: new Set(NEU_BEREICHE.map((b) => b.id)) })
  assert.deepEqual(p.schreiben, [])
  assert.deepEqual(p.leeren, [])
  assert.deepEqual(p.loeschen, [])
  assert.deepEqual(p.weg, { eintraege: 0, dateien: 0 })
})

test('nicht gelesene Datei bleibt unverändert, Zahlen leerer Felder', () => {
  const p = neuPlan({ dateien: [{ path: 'reklamationen/reklamationen.json' }, { path: '/plaene/2026/2026-12-07.json' }], docs: {} })
  assert.deepEqual(p.schreiben, [])
  assert.deepEqual(
    p.leeren.map((x) => [x.path, x.etag, x.doc.monday]),
    [['plaene/2026/2026-12-07.json', null, '2026-12-07']],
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

test('Abruf vom Webspace erst ab dem Neubeginn, andere Geräte merken den Neubeginn', () => {
  const at = '2026-12-16T10:00:00.000Z'
  const t = Date.parse(at) / 1000
  assert.equal(neuSeit({ at }, t - 14 * 86400), t, 'nicht die 14 Tage davor')
  assert.equal(neuSeit({ at }, t + 60), t + 60)
  assert.equal(neuSeit(null, 123), 123)
  assert.equal(neuSeit({ at: 'kaputt' }, 123), 123)
  assert.ok(neuVeraltet({ at }, ''), 'beim Laden noch kein Neubeginn')
  assert.ok(neuVeraltet({ at }, '2026-01-02T09:00:00.000Z'), 'früherer Neubeginn')
  assert.ok(!neuVeraltet({ at }, at), 'derselbe')
  assert.ok(!neuVeraltet(null, ''))
  assert.ok(!neuVeraltet({}, at))
})

test('Wasserzähler sind live: kein Pfad der Wasserzähler-Ablesung wird angefasst, auch wenn nichts behalten wird', () => {
  const wz = ['wasserzaehler/ablesungen.json', 'wasserzaehler/2026/q1.json', 'Wasserzaehler/zaehler.json', 'werkzeuge/wasserzaehler/daten.json', 'wasserablesung/2026.json', 'zaehler/staende.json', 'wasserzaehler/fotos/a.jpg']
  const p = neuPlan({ dateien: [...wz, 'plaene/2026/2026-12-07.json'].map((path) => ({ path, etag: 'e' })), docs: {}, behalten: new Set(), optionen: UHR })
  const angefasst = [...p.schreiben, ...p.leeren, ...p.loeschen].map((x) => x.path)
  assert.deepEqual(angefasst, ['plaene/2026/2026-12-07.json'])
  assert.ok(NEU_BEREICHE.find((b) => b.id === 'zaehler').fest, 'Wasserzähler nicht abwählbar')
})
