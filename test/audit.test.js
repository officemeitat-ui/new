// Änderungsprotokoll (core/audit.js, storage/data-service.js): Vermerke je geändertem Eintrag mit Feld, altem und neuem
// Wert, Vertrauliches maskiert, Entwürfe erst ab der Nummer, Zusammenfassen großer Übernahmen, keine doppelten Vermerke,
// Jahresdatei im Ordner des Bereichs mit dessen Rechten. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { AUDIT_COLLAPSE, appendAudit, auditDiff, auditEvent, auditValue, filterAudit } from '../src/core/audit.js'
import { LocalDocStore } from '../src/storage/docstore-local.js'
import { DataService, dataRights, DOC, MODULE_DOCS } from '../src/storage/data-service.js'
import { resolveAccess } from '../src/core/access.js'

const FAK = 'fakturierung/fakturierung.json'
const who = { name: 'Petra Leitner', email: 'petra@example.test' }
const AT = '2026-11-29T09:00:00.000Z'

test('Werte: kurz, Vertrauliches maskiert', () => {
  assert.equal(auditValue('iban', 'AT61 1904 3002 3457 3201'), '•••• 3201')
  assert.equal(auditValue('svnr', '1234 010180'), '•••')
  assert.equal(auditValue('birthDate', '1980-01-01'), '•••')
  assert.equal(auditValue('hourlyWage', 13.456), '13,46')
  assert.equal(auditValue('active', false), 'nein')
  assert.equal(auditValue('lines', [1, 2, 3]), '3 Einträge')
  assert.equal(auditValue('name', ''), '–')
  assert.equal(auditValue('text', 'x'.repeat(80)).length, 58)
})

test('Fakturierung: Kunde geändert, Entwurf ohne Vermerk, festgeschrieben, Vertrag gelöscht', () => {
  const before = {
    customers: [{ id: 'c1', customerNo: '10001', name: 'Büro Schallmoos', iban: 'AT611904300234573201', paymentDays: 14, updatedAt: 'x' }],
    documents: [{ id: 'd1', kind: 'rechnung', status: 'entwurf', lines: [] }],
    contracts: [{ id: 'k1', no: 'V-1', title: 'Unterhaltsreinigung' }],
    settings: { paymentDays: 14 },
  }
  const after = {
    customers: [{ id: 'c1', customerNo: '10001', name: 'Büro Schallmoos', iban: 'AT021100000123456789', paymentDays: 30, updatedAt: 'y' }],
    documents: [{ id: 'd1', kind: 'rechnung', status: 'festgeschrieben', number: 'RE-2026-0001', lines: [] }, { id: 'd2', kind: 'rechnung', status: 'entwurf', lines: [] }],
    contracts: [],
    settings: { paymentDays: 21 },
  }
  const list = auditDiff(FAK, before, after, { at: AT, who })
  assert.deepEqual(list.map((e) => [e.what, e.label, e.kind]), [
    ['Kunde', '10001 Büro Schallmoos', 'geändert'],
    ['Beleg', 'Rechnung RE-2026-0001', 'neu'],
    ['Vertrag', 'V-1 Unterhaltsreinigung', 'gelöscht'],
    ['Einstellungen der Fakturierung', 'Einstellungen der Fakturierung', 'geändert'],
  ])
  const c = list[0]
  assert.deepEqual(c.fields.map((f) => [f.label, f.from, f.to]), [['IBAN', '•••• 3201', '•••• 6789'], ['Zahlungsziel', '14', '30']], 'updatedAt zählt nicht')
  assert.equal(c.by, 'Petra Leitner')
  assert.equal(c.area, 'Fakturierung')
  assert.match(c.id, /^au[0-9a-z]+$/)
  // Entwurf d2 ohne Nummer: kein Vermerk; Änderung am Entwurf auch nicht
  assert.deepEqual(auditDiff(FAK, { documents: [{ id: 'd2', kind: 'rechnung', lines: [] }] }, { documents: [{ id: 'd2', kind: 'rechnung', lines: [{ id: 'l' }] }] }, { at: AT, who }), [])
  // festgeschriebene Rechnung bekommt eine Zahlung
  const paid = auditDiff(FAK, { documents: [{ id: 'd1', kind: 'rechnung', number: 'RE-1', payments: [] }] }, { documents: [{ id: 'd1', kind: 'rechnung', number: 'RE-1', payments: [{ id: 'p', amount: 100 }] }] }, { at: AT, who })
  assert.deepEqual(paid.map((e) => [e.kind, e.fields[0].label, e.fields[0].from, e.fields[0].to]), [['geändert', 'Zahlungen', '0 Einträge', '1 Eintrag']])
})

test('Lohn: Stundenlohn je Person mit Namen; Übernahme vieler Kunden zusammengefasst', () => {
  const list = auditDiff('lohn/zeitkonto.json', { weeks: {}, pay: { e1: { hourlyWage: 12.5, wageGroup: '2' } } }, { weeks: { x: 1 }, pay: { e1: { hourlyWage: 13.1, wageGroup: '2' }, e2: { wageGroup: '3' } } }, { at: AT, who, names: { employee: (id) => ({ e1: 'Ana Muster', e2: 'Ivo Test' })[id] } })
  assert.deepEqual(list.map((e) => [e.label, e.kind, e.fields.map((f) => `${f.label}: ${f.from} → ${f.to}`).join('; ')]), [
    ['Ana Muster', 'geändert', 'Stundenlohn: 12,5 → 13,1'],
    ['Ivo Test', 'neu', 'Lohngruppe: – → 3'],
  ], 'veröffentlichte Wochen sind kein Lohnwert')
  const many = Array.from({ length: AUDIT_COLLAPSE + 5 }, (_, i) => ({ id: `c${i}`, name: `Kunde ${i}` }))
  const big = auditDiff(FAK, { customers: [] }, { customers: many }, { at: AT, who })
  assert.deepEqual(big.map((e) => [e.label, e.kind, e.count]), [[`${AUDIT_COLLAPSE + 5} × Kunde`, 'neu', AUDIT_COLLAPSE + 5]])
})

test('Keine doppelten Vermerke; Vorgang; Filter', () => {
  const a = auditDiff(FAK, { customers: [{ id: 'c1', name: 'A' }] }, { customers: [{ id: 'c1', name: 'B' }] }, { at: AT, who })
  const b = auditDiff(FAK, { customers: [{ id: 'c1', name: 'A' }] }, { customers: [{ id: 'c1', name: 'B' }] }, { at: '2026-11-29T15:00:00.000Z', who })
  assert.equal(appendAudit(appendAudit([], a), b).length, 1, 'gleiche Änderung am selben Tag nur einmal')
  const ev = auditEvent({ at: AT, who, area: 'Rechte', what: 'SharePoint-Freigaben', label: 'fakturierung/', text: 'Lesen für Buchhaltung vergeben' })
  assert.equal(ev.kind, 'Vorgang')
  const all = appendAudit(a, [ev])
  assert.deepEqual(filterAudit(all, { q: 'buchhaltung' }).map((e) => e.id), [ev.id])
  assert.deepEqual(filterAudit(all, { area: 'Fakturierung' }).map((e) => e.id), [a[0].id])
  assert.deepEqual(filterAudit(all, { from: '2026-11-30' }), [])
})

function memoryStorage() {
  const map = new Map()
  return { getItem: (k) => (map.has(k) ? map.get(k) : null), setItem: (k, v) => map.set(k, String(v)), removeItem: (k) => map.delete(k), key: (i) => [...map.keys()][i], get length() { return map.size } }
}

test('Speichern: Vermerk in fakturierung/aenderungen/<Jahr>.json, einmal je Änderung', async () => {
  const store = new LocalDocStore({ storage: memoryStorage() })
  const seed = () => ({ version: 1, employees: [{ id: 'e1', name: 'Ana', hourlyWage: 12 }], objects: [], tasks: [], absences: [], assignments: {}, overrides: {}, logs: {}, published: {}, skills: [], rules: {}, fakturierung: { ...MODULE_DOCS.fakturierung.empty(), customers: [{ id: 'c1', name: 'Alt' }] } })
  const svc = new DataService(store, { debounceMs: 0, auditWho: () => who, auditNames: () => ({ employee: (id) => (id === 'e1' ? 'Ana' : id) }) })
  const data = await svc.load(seed)
  await svc.flush()
  const year = new Date().toISOString().slice(0, 4)
  assert.equal(await store.read(`fakturierung/aenderungen/${year}.json`), null, 'Erststart: nichts protokolliert')
  data.fakturierung.customers[0].name = 'Neu GmbH'
  data.employees[0].hourlyWage = 13
  await svc.flush()
  const fak = (await store.read(`fakturierung/aenderungen/${year}.json`)).data.entries
  assert.deepEqual(fak.map((e) => [e.label, e.fields[0].from, e.fields[0].to, e.by]), [['Neu GmbH', 'Alt', 'Neu GmbH', 'Petra Leitner']])
  const lohn = (await store.read(`lohn/aenderungen/${year}.json`)).data.entries
  assert.deepEqual(lohn.map((e) => [e.label, e.fields[0].label, e.fields[0].to]), [['Ana', 'Stundenlohn', '13']])
  // nochmal speichern ohne Änderung: kein neuer Vermerk
  await svc.flush()
  assert.equal((await store.read(`fakturierung/aenderungen/${year}.json`)).data.entries.length, 1)
  // Vorgang
  svc.audit('auditDaten', auditEvent({ who, area: 'Rechte', what: 'SharePoint-Freigaben', label: 'fakturierung/', text: 'Lesen vergeben' }))
  await svc.flush()
  assert.equal((await store.read(`daten/aenderungen/${year}.json`)).data.entries[0].kind, 'Vorgang')
})

test('Rechte: Protokoll wie die Daten des Bereichs', () => {
  const r = dataRights(resolveAccess({ preview: 'buchhaltung' }))
  assert.ok(r.read('fakturierung/aenderungen/2026.json') && r.write('fakturierung/aenderungen/2026.json'))
  assert.ok(!r.read('lohn/aenderungen/2026.json'))
  const o = dataRights(resolveAccess({ preview: 'objektleitung' }))
  assert.ok(!o.read('fakturierung/aenderungen/2026.json'))
  assert.ok(r.read(DOC.master) !== undefined)
})
