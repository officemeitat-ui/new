// Wasserzähler prüfen (core/wz-pruefung.js): Stände zählen, Lücken aus früheren Fassungen füllen ohne zu überschreiben,
// doppelte Listen erkennen. Beispieldaten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'

import { groupFiles, istListe, listStats, mainFile, mergeGaps, restorePlan } from '../src/core/wz-pruefung.js'

const w = (stand, extra = {}) => ({ stand: String(stand), grund: '', bem: '', zeit: '2026-03-31T10:00:00.000Z', fotos: [], ...extra })
const liste = (runden, extra = {}) => ({ id: 'L-musterort-2026', art: 'wasserablesung', schema: 1, ort: 'Musterort', jahr: '2026', stellen: [{ id: 'S1', anschrift: 'Musterstraße 1' }, { id: 'S2', anschrift: 'Musterstraße 2' }], runden, geaendert: '2026-12-01T10:00:00.000Z', ...extra })
const VOLL = liste({ Q1: { datum: '2026-03-31', ableser: 'A', werte: { S1: w(100), S2: w(200) } }, Q2: { datum: '2026-06-30', ableser: 'A', werte: { S1: w(110), S2: { stand: '', grund: 'kein_zutritt' } } }, Q3: { werte: { S1: w(120) } }, Q4: { werte: {} } })

test('Stände zählen: Stand oder Grund zählt, leere nicht', () => {
  assert.deepEqual(listStats(VOLL), { ort: 'Musterort', jahr: '2026', stellen: 2, quartale: { Q1: 2, Q2: 2, Q3: 1, Q4: 0 }, gesamt: 5 })
  assert.equal(listStats(liste({ Q1: { werte: { S1: { stand: '', grund: '' } } } })).gesamt, 0)
  assert.ok(istListe(VOLL))
  assert.ok(!istListe({ ort: 'x' }))
})

test('Lücken füllen: fehlende Stände und Zählstellen zurück, Vorhandenes bleibt', () => {
  const jetzt = liste({ Q1: { werte: { S1: w(101, { zeit: '2026-12-02T09:00:00.000Z' }) } }, Q3: { werte: { S1: { stand: '', grund: '', fotos: [{ id: 'F1' }] } } } }, { stellen: [{ id: 'S1', anschrift: 'Musterstraße 1' }] })
  const r = mergeGaps(jetzt, VOLL, { herkunft: 'Fassung vom 2026-11-30' })
  assert.deepEqual(r.added, { Q1: 1, Q2: 2, Q3: 0, Q4: 0 })
  assert.equal(r.stellen, 1)
  assert.equal(r.summe, 3)
  assert.equal(r.list.runden.Q1.werte.S1.stand, '101', 'korrigierter Stand bleibt')
  assert.equal(r.list.runden.Q1.werte.S2.stand, '200')
  assert.equal(r.list.runden.Q1.werte.S2.wiederhergestellt, 'Fassung vom 2026-11-30')
  assert.equal(r.list.runden.Q2.werte.S2.grund, 'kein_zutritt')
  assert.deepEqual(r.list.runden.Q3.werte.S1, { stand: '', grund: '', fotos: [{ id: 'F1' }] }, 'Zeile mit Foto gilt im Werkzeug als belegt: bleibt')
  assert.deepEqual([r.list.runden.Q2.datum, r.list.runden.Q2.ableser], ['2026-06-30', 'A'])
  assert.equal(r.list.stellen.length, 2)
  assert.equal(jetzt.runden.Q2, undefined, 'Eingabe unverändert')
  // nichts zu tun
  assert.equal(mergeGaps(VOLL, VOLL).summe, 0)
  assert.equal(mergeGaps(VOLL, { ort: 'kaputt' }).summe, 0)
})

test('Zurückholen achtet auf Marken des Werkzeugs: geleert, korrigiert, gelöschte Zählstellen', () => {
  // Ablesung Q2 wurde im Werkzeug nach Q3 verschoben: Q2 bewusst geleert, Kopf korrigiert
  const jetzt = liste({ Q2: { korrigiert: '2026-10-20T10:00:00Z', datum: '', ableser: '', werte: { S1: { stand: '', grund: '', fotos: [], zeit: '2026-10-20T10:00:00Z', geleert: true, fotoWeg: ['F9'] } } }, Q3: { werte: { S1: w(130) } } })
  const alt = liste({ Q2: { datum: '2026-10-05', ableser: 'B', werte: { S1: w(130) } } })
  const r = mergeGaps(jetzt, alt)
  assert.equal(r.summe, 0, 'geleerte Zeile kommt nicht zurück')
  assert.equal(r.list.runden.Q2.werte.S1.geleert, true)
  assert.deepEqual([r.list.runden.Q2.datum, r.list.runden.Q2.ableser], ['', ''], 'Kopf eines korrigierten Quartals bleibt')
  // Zählstellen: nur mit Ständen und ohne gleiche Anschrift/Zähler-Nr.
  const cur = liste({ Q1: { werte: {} } }, { stellen: [{ id: 'S1', anschrift: 'Musterstraße 1', zaehlerNr: 'A1' }] })
  const old = liste({ Q1: { werte: { S2: w(5), S3: w(6) } } }, { stellen: [{ id: 'S1', anschrift: 'Musterstraße 1', zaehlerNr: 'A1' }, { id: 'S2', anschrift: 'Musterstraße 2', zaehlerNr: 'A2' }, { id: 'S3', anschrift: 'Musterstraße 1', zaehlerNr: 'A1' }, { id: 'S4', anschrift: 'Gelöscht 4' }] })
  const r2 = mergeGaps(cur, old)
  assert.deepEqual(r2.list.stellen.map((x) => x.id), ['S1', 'S2'], 'S3 doppelt (gleiche Anschrift/Nr.), S4 ohne Stände: bleiben weg')
  assert.deepEqual(Object.keys(r2.list.runden.Q1.werte), ['S2'], 'kein Stand ohne Zählstelle')
  // Stand muss eine Zahl sein
  assert.equal(listStats(liste({ Q1: { werte: { S1: { stand: 'abc' }, S2: { stand: '1.234,5' } } } })).gesamt, 1)
})

test('Plan aus mehreren Fassungen: neueste zuerst, jede Lücke nur einmal', () => {
  const leer = liste({ Q1: { werte: {} } })
  const halb = liste({ Q1: { werte: { S1: w(100) } } })
  const p = restorePlan(leer, [{ id: 'v3', at: '2026-12-02T08:00:00Z', list: leer }, { id: 'v2', at: '2026-11-30T08:00:00Z', list: halb }, { id: 'v1', at: '2026-11-01T08:00:00Z', list: VOLL }])
  assert.equal(p.fehlend, 5)
  assert.deepEqual(p.quellen.map((q) => [q.id, q.summe]), [['v2', 1], ['v1', 4]])
  assert.equal(listStats(p.list).gesamt, 5)
  assert.equal(p.list.runden.Q1.werte.S1.wiederhergestellt, 'Fassung vom 2026-11-30')
  assert.equal(restorePlan(VOLL, [{ id: 'v1', list: halb }]).fehlend, 0)
})

test('Doppelte Listen: gleicher Ort und gleiches Jahr in zwei Dateien; Hauptdatei mit den meisten Ständen', () => {
  const a = { path: 'Wasserzähler - Ablesung/EBG/Musterort/Ablesung_Musterort_2026.json', modified: '2026-12-02', list: VOLL }
  const b = { path: 'Wasserzähler - Ablesung/Musterort/Ablesung_Musterort_2026.json', modified: '2026-12-03', list: { ...liste({ Q1: { werte: { S1: w(1) } } }), id: 'L-anders' } }
  const c = { path: 'Wasserzähler - Ablesung/EBG/Musterort/Ablesung_Musterort_2025.json', list: { ...VOLL, id: 'L-2025', jahr: '2025' } }
  const g = groupFiles([a, b, c, { path: 'x.json', list: { kaputt: 1 } }])
  assert.deepEqual(g.map((x) => [x.ort, x.jahr, x.dateien.length, x.doppelt]), [['Musterort', '2026', 2, true], ['Musterort', '2025', 1, false]])
  assert.equal(mainFile(g[0]).path, a.path)
  // gleiche Schreibweise egal: „musterort“ = „Musterort“
  assert.equal(groupFiles([a, { ...b, list: { ...b.list, ort: 'musterort' } }])[0].dateien.length, 2)
})

test('Offene Ablesungen: fehlt, kommt mit Zurückholen, Grund statt Stand; Abriss zählt nicht', async () => {
  const { openReadings, openSummary } = await import('../src/core/wz-pruefung.js')
  const l = liste(
    { Q1: { werte: { S1: w(100), S2: { stand: '', grund: 'kein_zutritt' } } }, Q2: { werte: { S1: w(110) } }, Q3: { werte: {} } },
    { stellen: [{ id: 'S1', objektNr: '900001', anschrift: 'Musterweg 1', zaehlerNr: 'X1' }, { id: 'S2', objektNr: '900002', anschrift: 'Musterweg 2', zaehlerNr: 'X2' }, { id: 'S3', anschrift: 'Musterweg 3', zustand: 'abriss' }, { id: 'S4', anschrift: 'Musterweg 4' }] },
  )
  l.runden.Q2.werte.S4 = { stand: '', grund: 'abriss' }
  const restored = { ...l, runden: { ...l.runden, Q3: { werte: { S1: w(120) } } } }
  const rows = openReadings(l, { restored })
  const key = (r) => `${r.q} ${r.stelle.id} ${r.art}`
  assert.deepEqual(rows.map(key), ['Q3 S1 zurueck', 'Q4 S1 fehlt', 'Q1 S2 grund', 'Q2 S2 fehlt', 'Q3 S2 fehlt', 'Q4 S2 fehlt', 'Q1 S4 fehlt'])
  assert.equal(rows.find((r) => r.art === 'grund').grund, 'Kein Zutritt')
  assert.deepEqual(rows[0].stelle, { id: 'S1', objektNr: '900001', anschrift: 'Musterweg 1', zaehlerNr: 'X1', hinweis: '' })
  assert.deepEqual(openSummary(rows), { fehlt: 5, zurueck: 1, grund: 1, gesamt: 7 })
  // nur bestimmte Quartale, ohne Gründe
  assert.deepEqual(openReadings(l, { quartale: ['Q1', 'Q2'], mitGrund: false }).map(key), ['Q2 S2 fehlt', 'Q1 S4 fehlt'])
  assert.deepEqual(openReadings({ ort: 'kaputt' }), [])
})

test('Wächter: weniger Stände oder Datei weg seit dem letzten Stand', async () => {
  const { watchDrops, watchSnapshot } = await import('../src/core/wz-pruefung.js')
  const a = { path: 'W/EBG/Musterort/Ablesung_Musterort_2026.json', list: VOLL }
  const b = { path: 'W/EBG/Beispiel/Ablesung_Beispiel_2026.json', list: { ...VOLL, id: 'L-b', ort: 'Beispiel' } }
  const prev = watchSnapshot([a, b, { path: 'x.json', list: { kaputt: true } }])
  assert.deepEqual(prev[a.path], { ort: 'Musterort', jahr: '2026', gesamt: 5 })
  assert.equal(Object.keys(prev).length, 2)
  const now = watchSnapshot([{ ...a, list: liste({ Q1: { werte: { S1: w(1) } } }) }])
  assert.deepEqual(watchDrops(prev, now), [
    { path: b.path, ort: 'Beispiel', jahr: '2026', vorher: 5, jetzt: 0, weg: true },
    { path: a.path, ort: 'Musterort', jahr: '2026', vorher: 5, jetzt: 1, weg: false },
  ])
  assert.deepEqual(watchDrops(now, prev), [], 'mehr Stände: kein Alarm')
  assert.deepEqual(watchDrops(undefined, now), [])
})

test('Geräte der Ableser: hängt etwas länger als 2 Stunden oder fehlt das Schreibrecht → Hinweis', async () => {
  const { deviceAlerts, wartetText } = await import('../src/core/wz-pruefung.js')
  const now = Date.parse('2026-12-15T12:00:00Z')
  const d = (extra) => ({ art: 'wasserzaehler-geraet', geraet: 'G-1', wer: 'Test Ableser', version: '1.16', zeit: '2026-12-15T11:55:00Z', art2: 'Handy', inApp: false, wartet: { listen: 1, fotos: 3, pdf: 0 }, seit: '2026-12-15T08:00:00Z', fehler: '', fehlerStatus: 0, ...extra })
  assert.equal(wartetText({ listen: 1, fotos: 3 }), '1 Liste, 3 Fotos')
  assert.deepEqual(deviceAlerts([d()], now).map((x) => [x.wer, x.art, x.text]), [['Test Ableser', 'Handy', '1 Liste, 3 Fotos']])
  assert.deepEqual(deviceAlerts([d({ seit: '2026-12-15T11:30:00Z' })], now), [], 'erst seit 30 Minuten: noch kein Hinweis')
  assert.equal(deviceAlerts([d({ seit: '2026-12-15T11:30:00Z', fehlerStatus: 403, fehler: 'Access denied' })], now)[0].fehler, 'keine Schreibrechte (Access denied)', 'Schreibrecht fehlt: sofort')
  assert.deepEqual(deviceAlerts([d({ wartet: { listen: 0, fotos: 0, pdf: 0 } }), { art: 'anderes' }], now), [])
  // kurzer Zustand beim Ablesen (gemeldet 5 Sekunden nach „seit“, danach nie wieder): kein Alarm
  assert.deepEqual(deviceAlerts([d({ seit: '2026-12-15T08:00:00Z', zeit: '2026-12-15T08:00:05Z' })], now), [], 'kurzer Zustand')
  // im Büro erledigt: genau diese Meldung schweigt, eine neue Meldung zählt wieder
  assert.deepEqual(deviceAlerts([d()], now, { erledigt: { 'G-1': '2026-12-15T11:55:00Z' } }), [])
  assert.equal(deviceAlerts([d({ zeit: '2026-12-15T11:58:00Z' })], now, { erledigt: { 'G-1': '2026-12-15T11:55:00Z' } }).length, 1)
})
