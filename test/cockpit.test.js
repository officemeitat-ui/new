// Geschäftsführer-Cockpit (core/cockpit.js): Personalkostenquote, unrentable Objekte über mehrere Monate, fällige
// Preisanpassungen der Verträge, Kacheln und priorisierter Handlungsbedarf. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { cockpit, laborShare, unprofitableObjects } from '../src/core/cockpit.js'
import { priceAdjustDue } from '../src/core/vertraege.js'

const row = (objectId, revenue, labor, material = 0) => {
  const margin = revenue - labor - material
  return { objectId, revenue, labor, material, margin, rate: revenue ? margin / revenue : null }
}
const margins = [
  { key: '2026-08', rows: [row('o1', 1000, 950), row('o2', 2000, 1200), row('o3', 500, 300)] },
  { key: '2026-09', rows: [row('o1', 1000, 980), row('o2', 2000, 1300), row('o3', 500, 480)] },
  { key: '2026-10', rows: [row('o1', 1000, 1010), row('o2', 2000, 1250), row('o3', 500, 320)] },
]

test('Personalkostenquote aus dem Deckungsbeitrag', () => {
  assert.deepEqual(laborShare(margins[2].rows), { revenue: 3500, labor: 2580, rate: 2580 / 3500 })
  assert.equal(laborShare([]).rate, null)
})

test('Unrentabel nur, wenn in jedem der letzten 3 Monate unter der Warnschwelle; Lücke bis zum Ziel', () => {
  const bad = unprofitableObjects(margins, { target: 25, warn: 10 })
  assert.deepEqual(bad.map((b) => b.objectId), ['o1'], 'o3 war nur in einem Monat schlecht')
  assert.equal(bad[0].months, 3)
  assert.equal(bad[0].revenue, 3000)
  assert.equal(bad[0].margin, 3000 - 2940)
  assert.equal(bad[0].gap, 0.25 * 3000 - 60)
  assert.deepEqual(unprofitableObjects(margins.slice(1), { target: 25, warn: 10 }), [], 'zu wenige Monate')
})

test('Preisanpassung fällig: Klausel, laufend, letzte Anpassung 12 Monate oder länger her', () => {
  const doc = {
    contracts: [
      { id: 'k1', no: 'V-1', title: 'Büro Schallmoos', customerId: 'c1', start: '2024-01-01', clause: 'vpi' },
      { id: 'k2', no: 'V-2', title: 'Autohaus', customerId: 'c2', start: '2024-01-01', clause: 'kv' },
      { id: 'k3', no: 'V-3', title: 'Ohne Klausel', customerId: 'c3', start: '2020-01-01', clause: 'keine' },
      { id: 'k4', no: 'V-4', title: 'Gekündigt', customerId: 'c4', start: '2020-01-01', clause: 'vpi', cancel: { at: '2026-10-01', to: '2026-12-31' } },
      { id: 'k5', no: 'V-5', title: 'Neu', customerId: 'c5', start: '2026-06-01', clause: 'vpi' },
    ],
    recurring: [
      { id: 'r1', contractId: 'k1', interval: 'monat', startMonth: '2024-01', lines: [{ id: 'l1', text: 'Reinigung', qty: 1, price: 1200, vat: 20 }], history: [{ kind: 'vpi', ym: '2025-03', text: 'Wertsicherung' }] },
      { id: 'r2', contractId: 'k2', interval: 'monat', startMonth: '2024-01', lines: [{ id: 'l2', text: 'Reinigung', qty: 1, price: 800, vat: 20 }], steps: [{ kind: 'kv', fromMonth: '2026-01', applied: '2026-01' }] },
    ],
  }
  const due = priceAdjustDue(doc, '2026-11-29')
  assert.deepEqual(due.map((d) => [d.contract.id, d.since, d.months]), [['k1', '2025-03', 20]])
  assert.ok(due[0].volume > 0)
})

test('Cockpit: Kacheln und Handlungsbedarf, rot vor gelb, nach Wirkung', () => {
  const aging = [
    { id: 'nicht', label: 'nicht fällig', amount: 12040, count: 9 },
    { id: 'd30', label: '1–30 Tage', amount: 4000, count: 3 },
    { id: 'd60', label: '31–60 Tage', amount: 0, count: 0 },
    { id: 'd60plus', label: 'über 60 Tage', amount: 2200, count: 1 },
  ]
  const r = cockpit({
    revenue: [{ key: '2026-09', net: 100000 }, { key: '2026-10', net: 108400 }],
    margins,
    rent: { target: 25, warn: 10 },
    laborMax: 65,
    aging,
    contracts: { due: [{ contract: { id: 'k1', title: 'Büro Schallmoos' }, since: '2025-03', months: 20, volume: 1200 }], reminders: [{ id: 'frist:k9:2026-12-31', kind: 'frist', text: 'Vertrag X: kündbar bis 31.12.2026', detail: 'zum 31.03.2027' }] },
    shortage: [{ key: '2026-11-30', open: 3, missing: 12 * 60, scheduled: true }, { key: '2026-12-07', open: 5, missing: 600, scheduled: false }],
    plus: { key: '2026-10', rows: [{ employee: { name: 'Ana' }, saldo: 25 * 60 }, { employee: { name: 'Ivo' }, saldo: 5 * 60 }] },
    names: { object: (id) => `Objekt ${id}` },
  })
  // Beträge wie in der App (€ mit geschütztem Leerzeichen)
  const sp = (t) => String(t).replace(/\s/g, ' ')
  assert.deepEqual(r.tiles.map((t) => [t.id, sp(t.value)]), [['umsatz', '€ 108.400'], ['personal', '73,7 %'], ['objekte', '1'], ['forderungen', '€ 18.240']])
  assert.match(r.tiles[0].sub, /\+8,4 % zum Vormonat/)
  assert.match(sp(r.tiles[3].sub), /davon € 6.200 überfällig/)
  assert.deepEqual(r.items.map((i) => [i.level, i.id]), [
    ['rot', 'mahnen:6200'],
    ['rot', 'objekt:o1'],
    ['rot', 'engpass:2026-11-30'],
    ['gelb', 'preis:k1:2025-03'],
    ['gelb', 'personal:2026-10'],
    ['gelb', 'plus:2026-10:1'],
    ['gelb', 'frist:frist:k9:2026-12-31'],
  ])
  assert.match(r.items.find((i) => i.id === 'objekt:o1').title, /Objekt o1 ist nicht rentabel/)
  assert.match(r.items.find((i) => i.id === 'engpass:2026-11-30').text, /12 Einsatzstunden/)
  assert.ok(!r.items.some((i) => i.id === 'engpass:2026-12-07'), 'nicht eingeteilte Woche zählt nicht als Engpass')
  assert.deepEqual(cockpit({}), { tiles: [], items: [] }, 'ohne Rechte bzw. Daten: leer')
  const empty = cockpit({ margins: [{ key: '2026-10', rows: [row('o1', 1000, 0)] }] })
  assert.deepEqual([empty.tiles[0].value, empty.tiles[0].sub], ['–', 'keine eingeteilten Stunden im Monat'], 'ohne Einteilung keine Quote')
})

test('Cockpit: Liquidität unter dem Mindestbestand ist dringend', () => {
  const r = cockpit({ liquidity: { firstBelow: { from: '2026-12-14', kw: { year: 2026, week: 51 }, balance: 4000 }, minBalance: 10000 } })
  assert.deepEqual(r.items.map((i) => [i.level, i.id, i.action.view]), [['rot', 'liq:2026-12-14', 'liquiditaet']])
  assert.match(r.items[0].title, /ab KW 51 unter dem Mindestbestand/)
  assert.equal(r.items[0].amount, 6000)
  assert.deepEqual(cockpit({ liquidity: { firstBelow: null, minBalance: 10000 } }).items, [])
})

test('Cockpit: offene Punkte im Betrieb je Bereich, Kachel mit Summe, nur bekannte Quellen', async () => {
  const { cockpit, BETRIEB_AREAS } = await import('../src/core/cockpit.js')
  const r = cockpit({ betrieb: [{ id: 'reklamationen', title: 'Reklamationen', count: 2 }, { id: 'material', title: 'Lager', count: 3 }, { id: 'chat', title: 'Chat', count: 5 }, { id: 'geraete', title: 'Geräte', count: 0 }] })
  const tile = r.tiles.find((t) => t.id === 'betrieb')
  assert.equal(tile.value, '5')
  assert.equal(tile.level, 'rot', 'Reklamationen sind dringend')
  assert.equal(tile.todo, true)
  assert.match(tile.sub, /Kunden/)
  assert.deepEqual(r.items.map((i) => i.action.view), ['reklamationen', 'material'])
  assert.equal(r.items[0].level, 'rot')
  assert.match(r.items[1].title, /Lager: 3 offene Punkte/)
  for (const a of Object.values(BETRIEB_AREAS)) assert.ok(a.area && a.view)
  assert.equal(cockpit({ betrieb: [] }).tiles.length, 0, 'ohne offene Punkte keine Kachel')
})
