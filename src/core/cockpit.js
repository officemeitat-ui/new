// Geschäftsführer-Cockpit: vier Kacheln (Umsatz des letzten ganzen Monats, Personalkostenquote, unrentable Objekte, offene
// Forderungen) und der Handlungsbedarf – priorisiert, jeweils mit dem Weg zur Lösung. Rechnet nur aus dem, was die
// Kennzahlen, die Rentabilität, die Verträge und die Planung schon liefern (core/kpi.js, core/vertraege.js); keine eigene
// Datenhaltung. Reine Funktionen (Tests: test/cockpit.test.js); Oberfläche: Abschnitt oben in „Kennzahlen“ (views/kpi.js).
//
// Handlungsbedarf (je Eintrag { id, level: 'rot' | 'gelb', area, title, text, amount (Wirkung in Euro, wenn bekannt),
// action: { view, data } }), sortiert nach Stufe und Wirkung:
//  - Objekt seit mindestens 3 Monaten unter der Warnschwelle des Deckungsbeitrags (Rentabilität), mit fehlendem Betrag
//    zum Ziel
//  - Personalkostenquote im letzten Monat über dem Ziel
//  - Verträge mit Wertsicherung bzw. Lohnkostenklausel, deren letzte Preisanpassung 12 Monate oder länger her ist
//  - Kündigungs- und Vertragsfristen (contractReminders)
//  - offene Einsätze der nächsten zwei Wochen (eingeteilte Wochen mit unbesetzten Einsätzen)
//  - überfällige Forderungen (Mahnungen vorbereiten)
//  - viele Plus-Stunden im letzten Monat (Überstunden, Mehrarbeit)
//  - Liquidität: der Kontostand fällt in den nächsten Wochen unter den Mindestbestand (core/liquiditaet.js)
//  - Betrieb: offene Punkte aus „Zu erledigen“ der Bereiche Kunden (Reklamationen, Zufriedenheit), Qualität, Schäden,
//    Lager und Einkauf, Geräte, Fuhrpark, Arbeitsschutz, Personal (Unterweisungen), Mattenbestand, Subunternehmer
//    (BETRIEB_AREAS), je Bereich ein Eintrag mit Anzahl; Kachel „Betrieb“ mit der Summe
// Ziele: Deckungsbeitrag laut Rentabilität (Ziel und Warnschwelle), Personalkostenquote COCKPIT_DEFAULTS.laborMax.

export const COCKPIT_DEFAULTS = { laborMax: 65, plusHours: 20, unprofitableMonths: 3 }

/** Quellen von „Zu erledigen“ (modals/todo.js registerTodo), die ins Cockpit kommen: Bereich, Ansicht, Stufe. */
export const BETRIEB_AREAS = {
  reklamationen: { area: 'Kunden', view: 'reklamationen', level: 'rot' },
  zufriedenheit: { area: 'Kunden', view: 'zufriedenheit' },
  qualitaet: { area: 'Qualität', view: 'qualitaet' },
  schaeden: { area: 'Schäden', view: 'schaeden', level: 'rot' },
  material: { area: 'Lager', view: 'material' },
  einkauf: { area: 'Einkauf', view: 'einkauf' },
  geraete: { area: 'Geräte', view: 'geraete' },
  fahrzeuge: { area: 'Fuhrpark', view: 'fahrzeuge' },
  reifen: { area: 'Fuhrpark', view: 'fahrzeuge' },
  fahrtenbuch: { area: 'Fuhrpark', view: 'fahrzeuge' },
  arbeitsschutz: { area: 'Arbeitsschutz', view: 'arbeitsschutz' },
  arbeitsstoffe: { area: 'Arbeitsschutz', view: 'arbeitsschutz' },
  unterweisungen: { area: 'Personal', view: 'unterweisungen' },
  'matten-bestand': { area: 'Mattenservice', view: 'mw-bestand' },
  subunternehmer: { area: 'Subunternehmer', view: 'subunternehmer' },
}

const r2 = (n) => Math.round((Number(n) || 0) * 100) / 100
const sum = (list, f) => list.reduce((s, x) => s + (Number(f(x)) || 0), 0)
const EURO = new Intl.NumberFormat('de-AT', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0, minimumFractionDigits: 0 })
const PCT = new Intl.NumberFormat('de-AT', { maximumFractionDigits: 1, minimumFractionDigits: 1 })
const euro = (v) => EURO.format(Math.round(Number(v) || 0))
const pct = (v) => `${PCT.format(v * 100)} %`

/** Personalkosten und Umsatz aus dem Deckungsbeitrag je Objekt (kpi.contribution): { revenue, labor, rate } */
export function laborShare(rows = []) {
  const revenue = r2(sum(rows, (r) => r.revenue))
  const labor = r2(sum(rows, (r) => r.labor))
  return { revenue, labor, rate: revenue > 0 ? labor / revenue : null }
}

/**
 * Objekte, die in jedem der letzten Monate (margins, älteste zuerst, mindestens n) unter der Warnschwelle lagen:
 * [{ objectId, months, lastRate, revenue, margin, gap (Euro bis zum Ziel über die Monate) }], größte Lücke zuerst.
 */
export function unprofitableObjects(margins = [], { target = 25, warn = 10, n = COCKPIT_DEFAULTS.unprofitableMonths } = {}) {
  const last = margins.slice(-n)
  if (last.length < n) return []
  const ids = new Set(last.flatMap((m) => m.rows.map((r) => r.objectId)))
  const out = []
  for (const id of ids) {
    const rows = last.map((m) => m.rows.find((r) => r.objectId === id))
    if (rows.some((r) => !r || !r.revenue || r.rate === null || r.rate * 100 >= warn)) continue
    const revenue = r2(sum(rows, (r) => r.revenue))
    const margin = r2(sum(rows, (r) => r.margin))
    out.push({ objectId: id, months: n, lastRate: rows.at(-1).rate, revenue, margin, gap: r2((target / 100) * revenue - margin) })
  }
  return out.sort((a, b) => b.gap - a.gap)
}

/**
 * Kacheln und Handlungsbedarf. Eingaben (alle optional – was fehlt, fehlt im Cockpit; die Ansicht gibt nur, was die Rolle
 * sehen darf): revenue [{ key, net }] der letzten zwei ganzen Monate; margins [{ key, rows }] (kpi.contribution je Monat,
 * älteste zuerst); rent { target, warn }; aging (kpi.aging); contracts { due: priceAdjustDue (core/vertraege.js), reminders: contractReminders };
 * shortage [{ key (Montag), open (Einsätze), missing (Minuten), scheduled }]; plus { key, rows: [{ employee, saldo }] };
 * names: { object(id), contract(c) }; liquidity { firstBelow: { from, kw, balance }, minBalance } (core/liquiditaet.js);
 * betrieb [{ id (Quelle in „Zu erledigen“), title, count }] (nur Quellen aus BETRIEB_AREAS zählen).
 */
export function cockpit({ revenue = null, margins = null, rent = { target: 25, warn: 10 }, laborMax = COCKPIT_DEFAULTS.laborMax, aging = null, contracts = null, shortage = null, plus = null, plusLimit = COCKPIT_DEFAULTS.plusHours, names = {}, liquidity = null, betrieb = null } = {}) {
  const objName = names.object || ((id) => id)
  const tiles = []
  const items = []

  // Umsatz des letzten ganzen Monats
  if (revenue?.length) {
    const cur = revenue.at(-1)
    const prev = revenue.length > 1 ? revenue.at(-2) : null
    const delta = prev && prev.net ? (cur.net - prev.net) / prev.net : null
    tiles.push({ id: 'umsatz', label: 'Umsatz letzter Monat', value: euro(cur.net), sub: delta === null ? 'netto' : `${delta >= 0 ? '+' : '−'}${pct(Math.abs(delta))} zum Vormonat`, level: delta !== null && delta < -0.1 ? 'gelb' : '', view: 'fakturierung' })
  }
  // Personalkostenquote (Stunden laut Plan × Stundensatz der Kalkulation, Objekte mit Umsatz)
  if (margins?.length) {
    const share = laborShare(margins.at(-1).rows)
    // ohne eingeteilte Stunden im Monat (Plan nicht gelesen bzw. leer) keine Quote – 0 % wäre irreführend
    if (share.rate !== null && !share.labor) tiles.push({ id: 'personal', label: 'Personalkostenquote', value: '–', sub: 'keine eingeteilten Stunden im Monat', level: '', view: 'rentabilitaet' })
    else if (share.rate !== null) {
      const over = share.rate * 100 > laborMax
      tiles.push({ id: 'personal', label: 'Personalkostenquote', value: pct(share.rate), sub: `Ziel höchstens ${laborMax} %`, level: over ? 'rot' : '', view: 'rentabilitaet' })
      if (over) items.push({ id: `personal:${margins.at(-1).key}`, level: 'gelb', area: 'Finanzen', title: `Personalkostenquote ${pct(share.rate)} im letzten Monat`, text: `Ziel höchstens ${laborMax} %: Personalkosten ${euro(share.labor)} bei ${euro(share.revenue)} Umsatz. Objekte mit hohem Anteil in der Rentabilität prüfen.`, amount: r2(share.labor - (laborMax / 100) * share.revenue), action: { view: 'rentabilitaet' } })
    }
    const bad = unprofitableObjects(margins, rent)
    tiles.push({ id: 'objekte', label: 'Unrentable Objekte', value: String(bad.length), sub: bad.length ? `seit ${COCKPIT_DEFAULTS.unprofitableMonths} Monaten unter ${rent.warn} %` : 'keine', level: bad.length ? 'rot' : '', view: 'rentabilitaet' })
    for (const b of bad) {
      items.push({ id: `objekt:${b.objectId}`, level: 'rot', area: 'Rentabilität', title: `${objName(b.objectId)} ist nicht rentabel`, text: `Seit ${b.months} Monaten unter ${rent.warn} % Deckungsbeitrag (zuletzt ${pct(b.lastRate)}). Bis zum Ziel von ${rent.target} % fehlen ${euro(b.gap)} in diesen Monaten: Preis anpassen oder Stunden prüfen.`, amount: b.gap, action: { view: 'rentabilitaet' } })
    }
  }
  // offene Forderungen
  if (aging?.length) {
    const open = r2(sum(aging, (b) => b.amount))
    const overdue = r2(sum(aging.filter((b) => b.id !== 'nicht'), (b) => b.amount))
    const n = sum(aging.filter((b) => b.id !== 'nicht'), (b) => b.count)
    const old = aging.find((b) => b.id === 'd60plus')
    tiles.push({ id: 'forderungen', label: 'Offene Forderungen', value: euro(open), sub: overdue ? `davon ${euro(overdue)} überfällig` : 'nichts überfällig', level: overdue ? 'gelb' : '', view: 'fakturierung' })
    if (overdue) items.push({ id: `mahnen:${Math.round(overdue)}`, level: old?.amount ? 'rot' : 'gelb', area: 'Finanzen', title: `${euro(overdue)} überfällig (${n} ${n === 1 ? 'Rechnung' : 'Rechnungen'})`, text: `${old?.amount ? `Davon ${euro(old.amount)} seit über 60 Tagen. ` : ''}Zahlungserinnerungen bzw. Mahnungen vorbereiten (digitaler Mitarbeiter „Mahnwesen“ oder Fakturierung → Offene Posten).`, amount: overdue, action: { view: 'fakturierung', data: { fakTab: 'offen' } } })
  }
  // Verträge: Preisanpassung und Fristen
  for (const d of contracts?.due || []) {
    items.push({ id: `preis:${d.contract.id}:${d.since}`, level: 'gelb', area: 'Verträge', title: `Preisanpassung möglich: ${names.contract ? names.contract(d.contract) : d.contract.title || d.contract.no}`, text: `Letzte Anpassung ${d.since.slice(5, 7)}/${d.since.slice(0, 4)} (vor ${d.months} Monaten), Klausel vorhanden${d.volume ? `, ${euro(d.volume)} im Monat` : ''}. Wertsicherung bzw. Lohnkostenklausel prüfen und das Schreiben vorbereiten.`, amount: d.volume || 0, action: { view: 'fakturierung', data: { fakTab: 'vertraege' } } })
  }
  for (const r of contracts?.reminders || []) {
    items.push({ id: `frist:${r.id}`, level: r.kind === 'gekuendigt' || r.kind === 'endet' ? 'rot' : 'gelb', area: 'Verträge', title: r.text, text: r.detail || '', amount: 0, action: { view: 'fakturierung', data: { fakTab: 'vertraege' } } })
  }
  // Personal: offene Einsätze der nächsten zwei Wochen
  for (const w of shortage || []) {
    if (!w.scheduled || !w.open) continue
    const h = Math.round(w.missing / 60)
    items.push({ id: `engpass:${w.key}`, level: 'rot', area: 'Einsatzplanung', title: `Woche ab ${w.key.slice(8, 10)}.${w.key.slice(5, 7)}.: ${w.open} ${w.open === 1 ? 'Einsatz' : 'Einsätze'} nicht besetzt`, text: `${h ? `${h} Einsatzstunden` : 'Einsätze'} ohne genug Personal. Vertretung vorschlagen lassen bzw. einteilen.`, amount: 0, action: { view: 'week', data: { monday: w.key } } })
  }
  // Personal: Plus-Stunden im letzten Monat
  if (plus?.rows?.length) {
    const many = plus.rows.filter((r) => (r.saldo || 0) > plusLimit * 60).sort((a, b) => b.saldo - a.saldo)
    if (many.length) items.push({ id: `plus:${plus.key}:${many.length}`, level: 'gelb', area: 'Personal', title: `${many.length} ${many.length === 1 ? 'Person' : 'Personen'} mit mehr als ${plusLimit} Plus-Stunden`, text: `${many.slice(0, 4).map((r) => `${r.employee.name} (+${Math.round(r.saldo / 60)} h)`).join(', ')}${many.length > 4 ? ' …' : ''}. Zeitausgleich einplanen oder auszahlen (Überstunden & Auszahlung).`, amount: 0, action: { view: 'overtime' } })
  }
  // Liquidität: erste Woche unter dem Mindestbestand
  const fb = liquidity?.firstBelow
  if (fb) items.push({ id: `liq:${fb.from}`, level: 'rot', area: 'Finanzen', title: `Liquidität: ab KW ${fb.kw.week} unter dem Mindestbestand`, text: `Kontostand dann ${euro(fb.balance)} (Mindestbestand ${euro(liquidity.minBalance || 0)}). Forderungen einholen, Zahlungen planen oder Ausgaben verschieben.`, amount: r2((liquidity.minBalance || 0) - fb.balance), action: { view: 'liquiditaet' } })
  // Betrieb: offene Punkte der Bereiche (Zu erledigen)
  if (betrieb) {
    const rows = betrieb.filter((b) => BETRIEB_AREAS[b.id] && b.count > 0)
    const total = sum(rows, (b) => b.count)
    const urgent = rows.some((b) => BETRIEB_AREAS[b.id].level === 'rot')
    const areas = [...new Set(rows.map((b) => BETRIEB_AREAS[b.id].area))]
    if (total) tiles.push({ id: 'betrieb', label: 'Offene Punkte im Betrieb', value: String(total), sub: areas.slice(0, 3).join(', ') + (areas.length > 3 ? ' …' : ''), level: urgent ? 'rot' : 'gelb', todo: true })
    for (const b of rows) {
      const a = BETRIEB_AREAS[b.id]
      items.push({ id: `betrieb:${b.id}:${b.count}`, level: a.level || 'gelb', area: a.area, title: `${b.title}: ${b.count} ${b.count === 1 ? 'offener Punkt' : 'offene Punkte'}`, text: 'Einzelheiten unter „Zu erledigen“ bzw. im Bereich.', amount: 0, action: { view: a.view } })
    }
  }
  const rank = { rot: 0, gelb: 1 }
  items.sort((a, b) => rank[a.level] - rank[b.level] || (b.amount || 0) - (a.amount || 0) || a.title.localeCompare(b.title, 'de'))
  return { tiles, items }
}
