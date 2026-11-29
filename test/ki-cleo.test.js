// Werkzeuge des KI-Assistenten für die Geschäftsführung (src/ai/tools-cleo.js): Rechte wie die Ansichten, schreibende
// Werkzeuge öffnen nur Dialoge (mit Bestätigung), Angebot aus Quadratmetern rechnet wie die Kalkulation.
import { test } from 'node:test'
import assert from 'node:assert/strict'

import { availableTools } from '../src/ai/registry.js'
import '../src/ai/tools.js'
import '../src/ai/tools-cleo.js'
import { calculate, CALC_DEFAULTS, calcWage } from '../src/core/calculation.js'
import { mergeRules } from '../src/core/rules.js'
import { app } from '../src/ui/context.js'

const NEW = ['angebot_entwurf_oeffnen', 'angebot_kalkulieren', 'geschaeftsfuehrer_bericht', 'liquiditaet_abfragen', 'mahnlauf_oeffnen', 'ueberstunden_abfragen']
const role = (seen, edited = [], all = false) => ({ all, sees: (m) => seen.includes(m) || edited.includes(m), canEdit: (m) => edited.includes(m) })
async function withApp(patch, fn) {
  const keys = ['access', 'readOnly', 'data']
  const before = Object.fromEntries(keys.map((k) => [k, app[k]]))
  Object.assign(app, patch)
  try {
    return await fn()
  } finally {
    Object.assign(app, before)
  }
}
const names = () => availableTools().map((t) => t.name).filter((n) => NEW.includes(n))
const tool = (name) => availableTools().find((t) => t.name === name)

test('Cleo: Werkzeuge beschrieben, schreibende mit Bestätigung, Rechte wie die Ansichten', async () => {
  await withApp({ access: null, readOnly: false }, () => {
    assert.deepEqual(names(), NEW)
    for (const t of availableTools().filter((x) => NEW.includes(x.name))) {
      assert.ok(t.description.length >= 60 && t.label, t.name)
      assert.ok(!/claude|opus|sonnet|haiku/i.test(t.description), 'keine Modellnamen')
      if (t.write) assert.ok(typeof t.summary === 'function', `${t.name}: Bestätigung mit Zusammenfassung`)
    }
    assert.deepEqual(availableTools().filter((t) => NEW.includes(t.name) && t.write).map((t) => t.name), ['angebot_entwurf_oeffnen', 'mahnlauf_oeffnen'])
  })
  // Lohnverrechnung (Auswertung): nur Überstunden
  await withApp({ access: role(['auswertung'], ['auswertung']), readOnly: false }, () => assert.deepEqual(names(), ['ueberstunden_abfragen']))
  // Buchhaltung (Fakturierung bearbeiten, ohne Auswertung): Angebot, Mahnlauf – kein Bericht, keine Liquidität, keine Überstunden
  await withApp({ access: role([], ['fakturierung']), readOnly: false }, () => assert.deepEqual(names(), ['angebot_entwurf_oeffnen', 'angebot_kalkulieren', 'mahnlauf_oeffnen']))
  // Fakturierung und Auswertung: Bericht und Liquidität dazu
  await withApp({ access: role(['auswertung'], ['fakturierung']), readOnly: false }, () => assert.ok(names().includes('geschaeftsfuehrer_bericht') && names().includes('liquiditaet_abfragen')))
  // Nur lesen: keine schreibenden
  await withApp({ access: null, readOnly: true }, () => assert.ok(!names().includes('mahnlauf_oeffnen') && !names().includes('angebot_entwurf_oeffnen')))
  // Objektleitung: nichts davon
  await withApp({ access: role(['planung', 'reklamationen']), readOnly: false }, () => assert.deepEqual(names(), []))
})

test('Angebot aus m²: wie die Kalkulation (Vorgaben), je m², Fehler ohne Flächen', async () => {
  await withApp({ access: null, readOnly: false, data: { rules: {}, kalkulation: { settings: {} }, fakturierung: { customers: [] } } }, async () => {
    const r = await tool('angebot_kalkulieren').run({ flaechen: [{ art: 'buero', m2: 850, pro_woche: 3 }] })
    const wage = calcWage(CALC_DEFAULTS, mergeRules({}).wages)
    const ref = calculate({ areas: [{ id: 'a1', name: 'Büro', type: 'buero', m2: 850, perWeek: 3 }], settings: {}, wage })
    assert.equal(r.preis_netto_monat, Math.round(ref.net * 100) / 100)
    assert.equal(r.stunden_im_monat, ref.hours)
    assert.equal(r.flaechen[0].haeufigkeit, '3× pro Woche')
    assert.equal(r.flaechen[0].leistungswert_m2_je_h, 200)
    assert.ok(r.preis_je_m2_netto > 0 && r.preis_brutto_monat > r.preis_netto_monat)
    await assert.rejects(async () => tool('angebot_kalkulieren').run({ flaechen: [] }), /mindestens eine Fläche/)
    const s = tool('angebot_entwurf_oeffnen').summary({ kunde: 'Kanzlei', flaechen: [{ art: 'buero', m2: 850, pro_woche: 3 }] })
    assert.match(s.lines.join(' '), /€ netto im Monat/)
  })
})
