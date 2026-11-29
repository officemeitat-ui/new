// Werkzeuge des KI-Assistenten (Cleo) für die Geschäftsführung: Plus-Stunden je Person, Angebot aus Quadratmetern
// kalkulieren und als Entwurf öffnen, Geschäftsführerbericht eines Monats, Liquiditätsvorschau, Mahnlauf öffnen.
// Rechte wie die Ansichten (Überstunden: Auswertung & Lohn; Kalkulation und Bericht: Fakturierung; Liquidität:
// Fakturierung und Auswertung). Schreibende Werkzeuge öffnen nur Dialoge zum Prüfen; gespeichert bzw. gesendet wird erst
// dort. Rechenkerne: core/calculation.js, core/cockpit.js, core/liquiditaet.js, core/kpi.js.

import { AREA_TYPES, CALC_DEFAULTS, calcWage, calculate, frequencyLabel } from '../core/calculation.js'
import { addDays, firstOfMonth, lastOfMonth, MONTH_LONG, todayISO } from '../core/dates.js'
import { mergeRules } from '../core/rules.js'
import { app, ensureAction, ensureRange, ensureView, renderModal } from '../ui/context.js'
import { registerAgentTool } from './registry.js'
import { ToolError } from './tools.js'

const sees = (m) => !app.access || app.access.sees(m)
const all = () => !app.access || !!app.access.all
const eur = (n) => Math.round(Number(n || 0) * 100) / 100
const h1 = (min) => Math.round((Number(min) || 0) / 6) / 10
const MONTH = { type: 'string', pattern: '^\\d{4}-\\d{2}$', description: 'Monat JJJJ-MM (Vorgabe: der letzte ganze Monat)' }
const lastMonth = () => addDays(firstOfMonth(todayISO()), -1).slice(0, 7)
const monthOk = (m) => (/^\d{4}-\d{2}$/.test(m || '') ? m : lastMonth())
const monthText = (m) => `${MONTH_LONG[Number(m.slice(5, 7)) - 1]} ${m.slice(0, 4)}`

// ---------------------------------------------------------------- Überstunden

registerAgentTool({
  name: 'ueberstunden_abfragen',
  label: 'Plus-Stunden je Person nachgeschlagen',
  modules: ['auswertung'],
  description:
    'Plus-Stunden je Person in einem Monat wie in „Überstunden & Auszahlung“: Mehrarbeit (Teilzeit), Überstunden, davon noch offen (weder ausbezahlt noch ausgeglichen). Für Fragen wie „Wer hat mehr als 20 Überstunden?“. Nur nach dem Plan bzw. den Stempelungen; noch nicht eingeteilte Wochen fehlen (siehe fehlende_wochen).',
  input_schema: { type: 'object', properties: { monat: MONTH, ab_stunden: { type: 'number', minimum: 0, description: 'nur Personen mit mehr Plus-Stunden (Vorgabe 0: alle mit Plus)' } } },
  async run({ monat, ab_stunden = 0 }) {
    const m = monthOk(monat)
    await ensureRange(addDays(`${m}-01`, -140), lastOfMonth(`${m}-01`)).catch(() => {})
    await ensureView('overtime')
    const { payroll } = await import('../ui/views/overtime.js')
    const p = payroll(m)
    const rows = p.rows
      .map((r) => ({ name: r.employee.name, mehrarbeit_h: h1(r.total.mehr), ueberstunden_h: h1((r.total.ue || 0) + (r.total.ue11 || 0)), plus_h: h1((r.total.mehr || 0) + (r.total.ue || 0) + (r.total.ue11 || 0)), offen_h: h1(r.mehr.openMin), ausbezahlt_eur: eur(r.amount) }))
      .filter((r) => r.plus_h > (Number(ab_stunden) || 0))
      .sort((a, b) => b.plus_h - a.plus_h)
    return { monat: monthText(m), ab_stunden: Number(ab_stunden) || 0, personen: rows.slice(0, 60), anzahl: rows.length, fehlende_wochen: p.missing, hinweis: 'Plus = Mehrarbeit + Überstunden laut Zeitkonto; Abbau über Zeitausgleich oder Auszahlung unter „Überstunden & Auszahlung“.' }
  },
})

// ---------------------------------------------------------------- Angebot aus Quadratmetern

const AREA = { type: 'object', properties: { art: { type: 'string', enum: Object.keys(AREA_TYPES), description: `Raumart: ${Object.entries(AREA_TYPES).map(([k, [l]]) => `${k} = ${l}`).join(', ')}` }, m2: { type: 'number', minimum: 1 }, pro_woche: { type: 'number', minimum: 0.05, maximum: 7, description: 'Reinigungen je Woche (5 = täglich Mo–Fr, 0,5 = 14-tägig)' }, bezeichnung: { type: 'string' } }, required: ['m2', 'pro_woche'] }

/** Kalkulation wie in der Ansicht „Kalkulation“: Leistungswerte, Zuschläge und Lohn aus den Einstellungen (sonst Vorgaben). */
function calcOffer(flaechen) {
  if (!Array.isArray(flaechen) || !flaechen.length) throw new ToolError('Bitte mindestens eine Fläche mit m² und Reinigungen je Woche angeben.')
  const settings = all() ? app.data.kalkulation?.settings || {} : {}
  const wage = calcWage(settings, mergeRules(app.data.rules).wages) || calcWage(CALC_DEFAULTS, mergeRules(app.data.rules).wages)
  const areas = flaechen.map((f, i) => ({ id: `a${i + 1}`, name: f.bezeichnung || AREA_TYPES[f.art || 'buero']?.[0] || 'Fläche', type: AREA_TYPES[f.art] ? f.art : 'buero', m2: Number(f.m2) || 0, perWeek: Number(f.pro_woche) || 0 }))
  const r = calculate({ areas, settings, wage })
  return { areas, r, settings }
}

registerAgentTool({
  name: 'angebot_kalkulieren',
  label: 'Angebot kalkuliert',
  modules: ['fakturierung', 'vertrieb'],
  description:
    'Monatspreis für die Unterhaltsreinigung aus Flächen kalkulieren (wie die Kalkulation der App): Stunden im Monat, Verrechnungssatz, Preis netto und brutto je Monat, Preis je m². Für Fragen wie „Was kostet die Reinigung von 850 m² Büro dreimal pro Woche?“. Nur rechnen; ein Angebot legt angebot_entwurf_oeffnen an.',
  input_schema: { type: 'object', properties: { flaechen: { type: 'array', items: AREA, minItems: 1, maxItems: 30 } }, required: ['flaechen'] },
  run({ flaechen }) {
    const { areas, r, settings } = calcOffer(flaechen)
    return {
      flaechen: areas.map((a, i) => ({ bezeichnung: a.name, art: AREA_TYPES[a.type][0], m2: a.m2, haeufigkeit: frequencyLabel(a.perWeek), leistungswert_m2_je_h: r.rows[i].value, minuten_im_monat: r.rows[i].minutes })),
      stunden_im_monat: r.hours,
      verrechnungssatz_eur_h: eur(r.rate),
      preis_netto_monat: eur(r.net),
      preis_brutto_monat: eur(r.gross),
      preis_je_m2_netto: r.perM2,
      deckungsbeitrag_monat: all() ? eur(r.margin) : undefined,
      annahmen: `Rüstzeit ${settings.setupPct ?? CALC_DEFAULTS.setupPct} %, Leistungswerte und Zuschläge laut Kalkulation${all() ? '' : ' (Vorgaben; die eigenen Einstellungen sieht nur der Vollzugriff)'}.`,
    }
  },
})

registerAgentTool({
  name: 'angebot_entwurf_oeffnen',
  label: 'Angebot als Entwurf geöffnet',
  modules: ['fakturierung'],
  write: true,
  description:
    'Angebot aus Flächen als Entwurf in der Fakturierung öffnen: Kunde (optional), Titel, je Fläche eine Zeile im Leistungsverzeichnis und eine Position „Unterhaltsreinigung“ zum kalkulierten Monatspreis. Gespeichert wird erst im Dialog, der sich öffnet. Die App fragt vorher nach.',
  input_schema: { type: 'object', properties: { kunde: { type: 'string', description: 'Kundenname oder Kundennummer (optional)' }, titel: { type: 'string' }, flaechen: { type: 'array', items: AREA, minItems: 1, maxItems: 30 } }, required: ['flaechen'] },
  summary({ kunde, titel, flaechen }) {
    const { r } = calcOffer(flaechen)
    return { title: 'Angebot als Entwurf öffnen', lines: [titel || 'Unterhaltsreinigung', kunde ? `für ${kunde}` : 'ohne Kunde', `${eur(r.net).toFixed(2).replace('.', ',')} € netto im Monat (${r.hours.toString().replace('.', ',')} h)`, 'Öffnet den Dialog zum Prüfen – gespeichert wird erst dort.'] }
  },
  async run({ kunde, titel, flaechen }) {
    const { areas, r } = calcOffer(flaechen)
    const customers = app.data.fakturierung?.customers || []
    const q = String(kunde || '').trim().toLowerCase()
    const hits = q ? customers.filter((c) => [c.name, c.customerNo, c.lastName, c.company].filter(Boolean).some((x) => String(x).toLowerCase().includes(q))) : []
    if (q && hits.length > 1 && !hits.some((c) => String(c.name || '').toLowerCase() === q)) throw new ToolError(`Mehrere Kunden passen zu „${kunde}“: ${hits.slice(0, 5).map((c) => c.name).join(', ')}. Bitte genauer.`)
    const cust = hits.find((c) => String(c.name || '').toLowerCase() === q) || hits[0] || null
    await ensureView('fakturierung')
    const action = await ensureAction('fak-new')
    await action({ dataset: { kind: 'angebot', ...(cust ? { customer: cust.id } : {}) } })
    const m = app.ui.modal
    if (m?.type !== 'fak-edit' || !m.draft) throw new ToolError('Der Dialog für das Angebot ließ sich nicht öffnen.')
    const vat = Number(app.data.fakturierung?.settings?.vat ?? 20)
    const id = m.draft.id
    m.draft.title = titel || `Unterhaltsreinigung${cust ? ` ${cust.name}` : ''}`
    m.draft.lines = [
      { id: `${id}-1`, type: 'title', text: m.draft.title },
      { id: `${id}-2`, text: `Unterhaltsreinigung laut Leistungsverzeichnis (${areas.reduce((s, a) => s + a.m2, 0)} m²), Reinigungsmittel und Geräte inklusive`, qty: 1, unit: 'Monat', price: eur(r.net), vat, discount: 0 },
      { id: `${id}-3`, type: 'text', text: `Leistungsverzeichnis: ${areas.map((a) => `${a.name} ${a.m2} m², ${frequencyLabel(a.perWeek)}`).join('; ')}.` },
    ]
    renderModal()
    return { geoeffnet: true, kunde: cust?.name || '', preis_netto_monat: eur(r.net), hinweis: 'Der Entwurf ist offen; nichts gespeichert. Prüfen, Gültigkeit setzen und speichern. Den Chat holt Strg+J zurück.' }
  },
})

// ---------------------------------------------------------------- Geschäftsführerbericht

registerAgentTool({
  name: 'geschaeftsfuehrer_bericht',
  label: 'Zahlen für den Geschäftsführerbericht gesammelt',
  modules: '*',
  when: () => all() || (sees('fakturierung') && sees('auswertung')),
  description:
    'Zahlen für den Geschäftsführerbericht eines Monats: Umsatz (zum Vormonat), offene und überfällige Forderungen, Personalkostenquote, unrentable Objekte, Reklamationen, Plus-Stunden, fällige Preisanpassungen und Fristen, Liquidität der nächsten Wochen und der priorisierte Handlungsbedarf aus dem Cockpit. Daraus einen kurzen Bericht schreiben (Lage, Auffälligkeiten, Empfehlungen).',
  input_schema: { type: 'object', properties: { monat: MONTH } },
  async run({ monat }) {
    const m = monthOk(monat)
    const from = `${m}-01`
    const to = lastOfMonth(from)
    await ensureView('kennzahlen').catch(() => {})
    const { cockpitNow } = await import('../ui/views/kpi.js')
    const ck = await cockpitNow()
    const { revenueMonths } = await import('../core/kpi.js')
    const fak = app.data.fakturierung || {}
    const prevFrom = firstOfMonth(addDays(from, -1))
    const rev = revenueMonths(fak, [{ key: prevFrom.slice(0, 7), from: prevFrom, to: lastOfMonth(prevFrom) }, { key: m, from, to }])
    const complaints = sees('reklamationen') ? (app.data.reklamationen?.items || []).filter((x) => String(x.date || x.createdAt || '').slice(0, 10) >= from && String(x.date || x.createdAt || '').slice(0, 10) <= to) : null
    let liq = null
    try {
      await ensureView('liquiditaet')
      const { liqResult } = await import('../ui/views/liquiditaet.js')
      const l = liqResult({ delayExtra: 0 })
      liq = { kontostand_heute: l.start.own ? eur(l.start.amount) : null, tiefster_stand: l.low ? { betrag: eur(l.low.balance), kw: l.low.kw.week } : null, unter_mindestbestand_ab_kw: l.firstBelow?.kw.week ?? null, mindestbestand: eur(l.settings.minBalance), hinweis: l.start.own ? '' : 'Kein Kontostand der Bank eingetragen (Finanzen → Liquidität).' }
    } catch {
      liq = null
    }
    return {
      monat: monthText(m),
      umsatz_netto: rev.map((x) => ({ monat: x.key, netto: eur(x.net) })),
      kacheln: ck.tiles.map((t) => ({ titel: t.label, wert: t.value, zusatz: t.sub })),
      handlungsbedarf: ck.items.slice(0, 15).map((i) => ({ stufe: i.level === 'rot' ? 'dringend' : 'prüfen', bereich: i.area, titel: i.title, text: i.text })),
      reklamationen_im_monat: complaints ? complaints.length : undefined,
      liquiditaet: liq,
      hinweis: 'Zahlen aus der App (Kennzahlen, Cockpit, Liquidität). Monatskacheln zeigen den letzten ganzen Monat.',
    }
  },
})

// ---------------------------------------------------------------- Liquidität

registerAgentTool({
  name: 'liquiditaet_abfragen',
  label: 'Liquiditätsvorschau nachgeschlagen',
  modules: '*',
  when: () => all() || (sees('fakturierung') && sees('auswertung')),
  description: 'Liquiditätsvorschau wie unter Finanzen → Liquidität: Kontostand heute, je Woche Eingänge, Ausgänge und Kontostand der nächsten 13 Wochen, tiefster Stand, erste Woche unter dem Mindestbestand, unsichere Forderungen. Optional Szenario: Kunden zahlen so viele Tage später.',
  input_schema: { type: 'object', properties: { spaeter_tage: { type: 'number', minimum: 0, maximum: 120 } } },
  async run({ spaeter_tage = 0 }) {
    await ensureView('liquiditaet')
    const { liqResult } = await import('../ui/views/liquiditaet.js')
    const l = liqResult({ delayExtra: Number(spaeter_tage) || 0 })
    return {
      kontostand_heute: eur(l.start.amount),
      kontostand_eingetragen: l.start.own > 0,
      mindestbestand: eur(l.settings.minBalance),
      wochen: l.weeks.map((w) => ({ kw: w.kw.week, ab: w.from, eingaenge: eur(w.in), ausgaenge: eur(w.out), kontostand: eur(w.balance) })),
      tiefster_stand: l.low ? { betrag: eur(l.low.balance), kw: l.low.kw.week } : null,
      unter_mindestbestand_ab_kw: l.firstBelow?.kw.week ?? null,
      unsicher: l.uncertain.map((x) => ({ text: x.text, betrag: eur(x.amount), tage_ueberfaellig: x.overdueDays })),
      fehlt: l.missing,
      annahmen: l.assumptions,
    }
  },
})

// ---------------------------------------------------------------- Mahnlauf

registerAgentTool({
  name: 'mahnlauf_oeffnen',
  label: 'Mahnlauf geöffnet',
  modules: ['fakturierung'],
  write: true,
  description: 'Den Mahnlauf der Fakturierung öffnen: alle fälligen Zahlungserinnerungen und Mahnungen auf einen Blick, mit Mahnsperre. Gesendet wird nichts – die Person prüft und gibt dort frei. Für „Bereite die Mahnungen vor“. Die App fragt vorher nach.',
  input_schema: { type: 'object', properties: {} },
  summary() {
    return { title: 'Mahnlauf öffnen', lines: ['Zeigt alle fälligen Erinnerungen und Mahnungen.', 'Gesendet wird erst nach deiner Freigabe im Dialog.'] }
  },
  async run() {
    await ensureView('fakturierung')
    const action = await ensureAction('fak-dunning-open')
    await action({ dataset: {} })
    return { geoeffnet: true, hinweis: 'Der Mahnlauf ist offen; nichts wurde gesendet. Den Chat holt Strg+J oder „Assistent“ zurück.' }
  },
})
