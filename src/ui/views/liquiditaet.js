// Liquiditätsvorschau (Finanzen → Liquidität, Kürzel liq-): Kontostand je Woche für die nächsten 13 Wochen mit Eingängen
// und Ausgängen, tiefstem Stand, Warnung unter dem Mindestbestand, unsicheren Forderungen und einem Szenario „Kunden zahlen
// später“. Rechenkern: core/liquiditaet.js. Kontostände, Annahmen und feste Zahlungen stehen in der Fakturierung
// (fakturierung.json → settings.liquiditaet); ändern darf, wer die Fakturierung bearbeitet. Sehen: wer Fakturierung und
// Auswertung sieht (Löhne), wie die Rentabilität. Das Cockpit (Kennzahlen) und Cleo holen das Ergebnis über
// kpiHooks.liquiditaet.

import { balanceAt } from '../../core/cashbook.js'
import { addDays, firstOfMonth, formatDate, todayISO } from '../../core/dates.js'
import { FIXED_INTERVALS, fixedProblem, LIQ_DEFAULTS, LIQ_KINDS, liqSettings, liquidity } from '../../core/liquiditaet.js'
import { hourlyWage } from '../../core/overtime.js'
import { toCSV } from '../../core/reports.js'
import { mergeRules } from '../../core/rules.js'
import { vatBasisOf, vatReturn } from '../../core/vat-return.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, stampMemo, toast } from '../context.js'
import { lineChart, tableView } from '../kpi-charts.js'
import { download, esc, euro, ICON, menu, modalFrame, options, uid, val } from '../shared.js'
import { kpiHooks, rentAvailable } from './lazy.js'

const VIEW = 'liquiditaet'
const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit('fakturierung') && !app.readOnly && !!app.data.fakturierung
const MONTHS = ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']
const SCENARIOS = [['0', 'wie bisher'], ['14', '14 Tage später'], ['30', '30 Tage später']]
const VIEW_OF = { fakturierung: 'fakturierung', einkauf: 'einkauf', payroll: 'payroll', umsatzsteuer: 'umsatzsteuer' }
const numText = (v) => (v === null || v === undefined || v === '' ? '' : String(v).replace('.', ','))
const parseNum = (t) => {
  const s = String(t ?? '').trim().replace(/\s/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.')
  return s === '' || !Number.isFinite(Number(s)) ? null : Number(s)
}
const saved = () => app.data.fakturierung?.settings?.liquiditaet || {}
const kw = (w) => `KW ${w.kw.week}`

/** Zahllast der UVA für [from, to], wenn der Zeitraum abgeschlossen ist (sonst null). */
function vatFns(today) {
  if (!sees('fakturierung') && !sees('einkauf')) return { vat: null, vatAverage: null }
  const fak = sees('fakturierung') ? app.data.fakturierung || { documents: [], settings: {} } : null
  const ek = sees('einkauf')
  const src = { docs: fak ? fak.documents || [] : null, settings: fak?.settings || {}, purchase: ek ? app.data.einkauf || { invoices: [], suppliers: [] } : null, cash: ek ? app.data.kasse || { entries: [] } : null }
  const basis = vatBasisOf(src.settings)
  const thisMonth = firstOfMonth(today)
  const payable = (from, to) => vatReturn({ ...src, from, to, basis }).totals.payable
  const vat = (from, to) => (to < thisMonth ? payable(from, to) : null)
  // Durchschnitt der letzten 3 abgeschlossenen Monate (nur Zahllast, Gutschriften zählen als 0)
  const last = []
  let end = addDays(thisMonth, -1)
  for (let i = 0; i < 3; i++) {
    const from = firstOfMonth(end)
    last.push(Math.max(0, payable(from, end)))
    end = addDays(from, -1)
  }
  return { vat, vatAverage: last.reduce((s, x) => s + x, 0) / last.length }
}

/** Ergebnis der Vorschau mit dem, was die Rolle sieht (delayExtra: Szenario). */
export function liqResult({ today = todayISO(), delayExtra = null } = {}) {
  const s = saved()
  const scen = delayExtra ?? Number(app.ui.liqDelay || 0)
  const key = `liq:${today}:${scen}`
  return stampMemo(key, () => {
    const rules = mergeRules(app.data.rules)
    const accounts = [...(s.accounts || [])]
    if (sees('einkauf') && app.data.kasse?.entries?.length) accounts.push({ id: 'kasse', name: 'Kassa (Kassenbuch)', amount: balanceAt(app.data.kasse), date: today, auto: true })
    const { vat, vatAverage } = vatFns(today)
    return liquidity({
      today,
      settings: { ...s, accounts, delayExtra: scen },
      fak: sees('fakturierung') ? app.data.fakturierung || null : null,
      einkauf: sees('einkauf') ? app.data.einkauf || null : null,
      employees: sees('auswertung') ? app.data.employees || [] : null,
      wageOf: (e) => hourlyWage(e, rules),
      vat,
      vatAverage,
    })
  })
}
kpiHooks.liquiditaet = liqResult

function weekRow(w, min) {
  const open = app.ui.liqOpen === w.from
  const items = w.items
    .map((x) => {
      const target = x.ref?.view && VIEW_OF[x.ref.view] ? `<button class="btn small ghost" data-action="view" data-view="${esc(x.ref.view)}">Öffnen</button>` : x.ref?.fixedId && editable() ? `<button class="btn small ghost" data-action="liq-fixed" data-id="${esc(x.ref.fixedId)}">Ändern</button>` : ''
      return `<li class="liq-item"><span class="liq-date">${esc(formatDate(x.date))}</span><span class="liq-text"><strong>${esc(LIQ_KINDS[x.kind] || '')}</strong> ${esc(x.text)}${x.note ? ` <span class="muted">· ${esc(x.note)}</span>` : ''}${x.estimate ? ' <span class="pill">Schätzung</span>' : ''}</span><span class="liq-amount ${x.amount < 0 ? 'warn-text' : 'ok-text'}">${esc(euro(x.amount))}</span>${target}</li>`
    })
    .join('')
  const low = w.balance < min
  return `<li class="liq-week ${low ? 'liq-low' : ''}">
    <button class="liq-head" data-action="liq-week" data-from="${esc(w.from)}" aria-expanded="${open}">
      <span class="liq-kw"><strong>${esc(kw(w))}</strong><span class="muted">${esc(formatDate(w.from, { weekday: false }))} – ${esc(formatDate(w.to, { weekday: false }))}</span></span>
      <span class="liq-num"><span class="muted">Eingänge</span>${esc(euro(w.in))}</span>
      <span class="liq-num"><span class="muted">Ausgänge</span>${esc(euro(w.out))}</span>
      <span class="liq-num"><span class="muted">Kontostand</span><strong class="${low ? 'warn-text' : ''}">${low ? '<span aria-hidden="true">▼ </span>' : ''}${esc(euro(w.balance))}</strong></span>
    </button>
    ${open ? (items ? `<ul class="liq-items">${items}</ul>` : '<p class="muted liq-items">Keine Zahlungen in dieser Woche.</p>') : ''}
  </li>`
}

function liqView() {
  if (!rentAvailable()) return '<p class="empty">Die Liquidität sehen nur Personen mit Fakturierung und Auswertung.</p>'
  const r = liqResult()
  const s = r.settings
  const ed = editable()
  const today = todayISO()
  const scen = String(app.ui.liqDelay || '0')
  const tile = (label, value, cls = '', sub = '') => `<div class="stat ${cls}"><div class="label">${label}</div><div class="value">${value}</div>${sub ? `<small class="muted">${sub}</small>` : ''}</div>`
  const own = (s.accounts || []).filter((a) => !a.auto)
  const stale = r.start.oldest && r.start.oldest < addDays(today, -7)
  const banner = !own.length
    ? `<div class="banner warn-banner"><p><strong>Noch kein Kontostand.</strong> Ohne Kontostand zeigt die Vorschau nur die Bewegungen ab 0 €.</p>${ed ? '<button class="btn small primary" data-action="liq-settings">Kontostand eintragen</button>' : ''}</div>`
    : stale
      ? `<div class="banner warn-banner"><p>Der Kontostand ist vom ${esc(formatDate(r.start.oldest, { year: true }))}. Für eine genaue Vorschau den heutigen Stand eintragen.</p>${ed ? '<button class="btn small" data-action="liq-settings">Kontostand ändern</button>' : ''}</div>`
      : ''
  const warn = r.firstBelow ? `<div class="banner error-banner" role="alert"><p><strong>Engpass ab ${esc(kw(r.firstBelow))}:</strong> Der Kontostand fällt auf ${esc(euro(r.firstBelow.balance))} und damit unter den Mindestbestand von ${esc(euro(s.minBalance))}. Forderungen einholen (Mahnungen), Zahlungen mit Skonto abwägen oder Ausgaben verschieben.</p></div>` : ''
  const labels = r.weeks.map((w) => String(w.kw.week))
  const lowest = Math.min(0, ...r.weeks.map((w) => w.balance))
  const step = lowest < 0 ? 10 ** Math.max(2, Math.floor(Math.log10(-lowest))) : 1
  const chart = `<div class="kpi-root"><section class="kpi-card" data-chart="liq"><header><div><h3>Kontostand je Woche</h3><p class="muted small">am Ende der Woche, Mindestbestand ${esc(euro(s.minBalance))}</p></div></header><div class="kpi-plot">${lineChart({
    labels,
    titles: r.weeks.map((w) => `${kw(w)} (${formatDate(w.from, { weekday: false })} – ${formatDate(w.to, { weekday: false })})`),
    series: [
      { id: 'saldo', label: 'Kontostand', color: '--kpi-1', values: r.weeks.map((w) => w.balance) },
      { id: 'min', label: 'Mindestbestand', color: '--kpi-2', values: r.weeks.map(() => s.minBalance) },
    ],
    fmt: (v) => euro(v),
    axis: (v) => `${Math.round(v / 1000)} T`,
    min: lowest < 0 ? Math.floor(lowest / step) * step : 0,
    ariaLabel: 'Kontostand je Woche',
  })}</div><div class="kpi-legend"><span><i class="kpi-key line" style="--c:var(--kpi-1)"></i>Kontostand</span><span><i class="kpi-key line" style="--c:var(--kpi-2)"></i>Mindestbestand</span></div>${tableView(['Woche', 'Eingänge', 'Ausgänge', 'Kontostand'], r.weeks.map((w) => [`${kw(w)} ab ${formatDate(w.from, { weekday: false })}`, euro(w.in), euro(w.out), euro(w.balance)]))}</section></div>`
  const uncertain = r.uncertain.length
    ? `<details class="liq-uncertain"><summary>Unsicher, nicht eingerechnet: ${r.uncertain.length} ${r.uncertain.length === 1 ? 'Rechnung' : 'Rechnungen'} (${esc(euro(r.uncertain.reduce((t, x) => t + x.amount, 0)))})</summary><ul>${r.uncertain.map((x) => `<li>${esc(x.text)}: ${esc(euro(x.amount))}, seit ${x.overdueDays} Tagen überfällig</li>`).join('')}</ul><p class="muted">Mahnwesen bzw. Inkasso prüfen (Fakturierung → Offene Posten).</p></details>`
    : ''
  const fixed = s.fixed || []
  const exportMenu = menu({ label: 'Export', icon: ICON.download, single: false, items: [{ label: 'CSV', action: 'liq-csv', hint: 'alle Posten, Strichpunkt', mail: { subject: 'Liquiditätsvorschau' } }] })
  return `<div class="section-head"><div><h2>Liquidität</h2>
      <p>Kontostand je Woche für die nächsten ${s.weeks} Wochen: offene Rechnungen mit dem üblichen Zahlungsverhalten der Kunden, Daueraufträge, Eingangsrechnungen, Löhne mit Abgaben, Umsatzsteuer und feste Zahlungen.</p></div>
      <div class="actions">${ed ? `<button class="btn" data-action="liq-settings">Kontostand & Annahmen</button><button class="btn" data-action="liq-fixed">Feste Zahlungen${fixed.length ? ` (${fixed.length})` : ''}</button>` : ''}${exportMenu}</div></div>
    ${banner}${warn}
    <div class="impact-stats tc-stats">${tile('Kontostand heute', esc(euro(r.start.amount)), '', r.start.count ? `${r.start.count} ${r.start.count === 1 ? 'Konto' : 'Konten'}` : 'nicht eingetragen')}${tile('Tiefster Stand', esc(euro(r.low?.balance ?? r.start.amount)), r.low && r.low.balance < s.minBalance ? 'err' : '', r.low ? `${esc(`KW ${r.low.kw.week}`)}` : '')}${tile(`Eingänge ${s.weeks} Wochen`, esc(euro(r.totals.in)))}${tile(`Ausgänge ${s.weeks} Wochen`, esc(euro(r.totals.out)))}</div>
    <div class="filters" role="group" aria-label="Szenario: Kunden zahlen">${'<span class="muted">Kunden zahlen</span>'}${SCENARIOS.map(([id, label]) => `<button class="filter" data-action="liq-delay" data-v="${id}" aria-pressed="${scen === id}">${label}</button>`).join('')}</div>
    ${r.missing.length ? `<p class="note">Ohne ${esc(r.missing.join(', '))}: dafür fehlen dir die Rechte; diese Zahlungen sind nicht eingerechnet.</p>` : ''}
    ${chart}
    <h3>Wochen</h3>
    <ul class="liq-weeks">${r.weeks.map((w) => weekRow(w, s.minBalance)).join('')}</ul>
    ${uncertain}
    <details class="liq-method"><summary>So wird gerechnet</summary><ul>${r.assumptions.map((a) => `<li>${esc(a)}</li>`).join('')}<li>Feste Zahlungen (Miete, Leasing, Versicherung, Kredite) und einmalige Posten trägst du unter „Feste Zahlungen“ ein. Alle Beträge sind Zahlungen (brutto); es ist eine Vorschau, keine Buchhaltung.</li></ul></details>`
}

registerView({
  id: 'liquiditaet',
  order: 62,
  label: 'Liquidität',
  group: 'auswertung',
  section: 'finanzen',
  module: '*',
  noWeek: true,
  available: rentAvailable,
  icon: '<path d="M3.5 18.5h17"/><path d="M5 15l4-4 3 3 6-7"/><path d="M15 7h3v3"/>',
  text: 'Kontostand je Woche für die nächsten 13 Wochen',
  render: liqView,
})

// ---------------------------------------------------------------- Einstellungen: Kontostände und Annahmen

function settingsModal(c, m) {
  const s = liqSettings(m.draft || saved())
  const accounts = m.accounts || (m.accounts = (saved().accounts || []).map((a) => ({ ...a })))
  if (!accounts.length) accounts.push({ id: uid('kto'), name: 'Girokonto', amount: '', date: todayISO() })
  const rows = accounts
    .map((a, i) => `<div class="form-grid liq-acc"><label class="field"><span>Konto</span><input type="text" id="liq-acc-name-${i}" value="${esc(a.name || '')}" maxlength="60"></label><label class="field"><span>Kontostand (€)</span><input type="text" inputmode="decimal" id="liq-acc-amount-${i}" value="${esc(numText(a.amount))}"></label><label class="field"><span>Stand vom</span><input type="date" id="liq-acc-date-${i}" value="${esc(a.date || todayISO())}"></label>${accounts.length > 1 ? `<div class="actions"><button class="btn small ghost" data-action="liq-acc-del" data-i="${i}">Entfernen</button></div>` : ''}</div>`)
    .join('')
  const months = MONTHS.map((name, i) => `<label class="check"><input type="checkbox" name="liq-special" value="${i + 1}" ${s.specialMonths.includes(i + 1) ? 'checked' : ''}><span>${name}</span></label>`).join('')
  return modalFrame({
    title: 'Kontostand & Annahmen',
    wide: true,
    body: `<h3>Kontostände</h3><p class="muted">Den heutigen Stand vom Online-Banking übernehmen. Die Kassa kommt aus dem Kassenbuch.</p>${rows}<button class="btn small" data-action="liq-acc-add">${ICON.plus} Weiteres Konto</button>
      <h3>Annahmen</h3>
      <div class="form-grid">
        <label class="field"><span>Mindestbestand (€)</span><input type="text" inputmode="decimal" id="liq-min" value="${esc(numText(s.minBalance))}"></label>
        <label class="field"><span>Wochen</span><input type="number" id="liq-weeks" min="4" max="26" value="${s.weeks}"></label>
        <label class="field"><span>Netto in % vom Brutto</span><input type="number" id="liq-net" min="0" max="100" value="${s.netShare}"></label>
        <label class="field"><span>Dienstgeberanteile in % vom Brutto</span><input type="number" id="liq-employer" min="0" max="100" value="${s.employerPct}"></label>
        <label class="field"><span>Eigene Bruttolohnsumme je Monat (€, leer: aus den Mitarbeitenden)</span><input type="text" inputmode="decimal" id="liq-gross" value="${esc(numText(s.grossOverride ?? ''))}"></label>
        <label class="field"><span>Monatslauf der Daueraufträge am Tag</span><input type="number" id="liq-run" min="1" max="28" value="${s.runDay}"></label>
        <label class="field"><span>Umsatzsteuer-Voranmeldung</span><select id="liq-vat">${options([['monat', 'monatlich'], ['quartal', 'vierteljährlich']], s.vatPeriod)}</select></label>
        <label class="field"><span>Unsicher ab Tagen überfällig</span><input type="number" id="liq-uncertain" min="30" max="365" value="${s.uncertainDays}"></label>
      </div>
      <fieldset class="liq-months"><legend>Sonderzahlungen (je ein Monatsbezug) im Monat</legend>${months}</fieldset>
      <p class="note">Sonderzahlungen und Termine laut Kollektivvertrag prüfen. Netto- und Dienstgeberanteil sind Durchschnittswerte; die Lohnverrechnung kennt die genauen Zahlen.</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="liq-settings-save">Speichern</button></div>`,
  })
}
registerModal('liq-settings', settingsModal, { module: 'fakturierung' })

function readAccounts(m) {
  const list = m.accounts || []
  list.forEach((a, i) => {
    if (!document.getElementById(`liq-acc-name-${i}`)) return
    a.name = val(`liq-acc-name-${i}`).trim()
    a.amount = val(`liq-acc-amount-${i}`).trim()
    a.date = val(`liq-acc-date-${i}`)
  })
  return list
}

function readSettings() {
  const special = [...document.querySelectorAll('input[name="liq-special"]')].filter((x) => x.checked).map((x) => Number(x.value))
  return {
    minBalance: parseNum(val('liq-min')) ?? LIQ_DEFAULTS.minBalance,
    weeks: Number(val('liq-weeks')) || LIQ_DEFAULTS.weeks,
    netShare: Number(val('liq-net')),
    employerPct: Number(val('liq-employer')),
    grossOverride: parseNum(val('liq-gross')),
    runDay: Number(val('liq-run')) || 1,
    vatPeriod: val('liq-vat'),
    uncertainDays: Number(val('liq-uncertain')) || LIQ_DEFAULTS.uncertainDays,
    specialMonths: special,
  }
}

function store(patch) {
  const fak = app.data.fakturierung
  fak.settings = { ...(fak.settings || {}), liquiditaet: { ...(fak.settings?.liquiditaet || {}), ...patch } }
  persist()
}

// ---------------------------------------------------------------- Feste Zahlungen

function fixedModal(c, m) {
  const list = saved().fixed || []
  const d = m.draft
  const rows = list
    .map((f) => {
      const ask = app.ui.confirm === `liq-fixed-del:${f.id}`
      return `<tr><td><strong>${esc(f.text)}</strong><br><span class="muted">${esc(FIXED_INTERVALS[f.interval]?.[0] || '')} ab ${esc(formatDate(f.start, { weekday: false, year: true }))}${f.end ? ` bis ${esc(formatDate(f.end, { weekday: false, year: true }))}` : ''}</span></td><td class="num ${f.dir === 'ein' ? 'ok-text' : ''}">${f.dir === 'ein' ? '+' : '−'} ${esc(euro(Math.abs(Number(f.amount) || 0)))}</td><td class="actions-cell"><button class="btn small" data-action="liq-fixed" data-id="${esc(f.id)}">Ändern</button> <button class="btn small ghost" data-action="liq-fixed-del" data-id="${esc(f.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button></td></tr>`
    })
    .join('')
  const form = d
    ? `<h3>${list.some((f) => f.id === d.id) ? 'Zahlung ändern' : 'Neue Zahlung'}</h3><div class="form-grid">
      <label class="field wide"><span>Bezeichnung</span><input type="text" id="liq-f-text" maxlength="80" value="${esc(d.text || '')}" placeholder="z. B. Miete Büro, Leasing Fahrzeug, Versicherung"></label>
      <label class="field"><span>Betrag (€, brutto)</span><input type="text" inputmode="decimal" id="liq-f-amount" value="${esc(numText(d.amount))}"></label>
      <label class="field"><span>Richtung</span><select id="liq-f-dir">${options([['aus', 'Ausgabe'], ['ein', 'Eingang']], d.dir || 'aus')}</select></label>
      <label class="field"><span>Wie oft</span><select id="liq-f-interval">${options(Object.entries(FIXED_INTERVALS).map(([k, [label]]) => [k, label]), d.interval || 'monat')}</select></label>
      <label class="field"><span>Erste Zahlung am</span><input type="date" id="liq-f-start" value="${esc(d.start || '')}"></label>
      <label class="field"><span>Letzte Zahlung bis (optional)</span><input type="date" id="liq-f-end" value="${esc(d.end || '')}"></label>
    </div><div class="actions"><button class="btn primary" data-action="liq-fixed-save">Zahlung speichern</button></div>`
    : ''
  return modalFrame({
    title: 'Feste Zahlungen',
    wide: true,
    body: `<p class="note">Was regelmäßig vom Konto geht oder kommt und die App sonst nicht kennt: Miete, Leasing, Versicherungen, Kreditraten, Steuervorauszahlungen, Förderungen. Einmalige Posten mit „einmalig“.</p>
      ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Zahlung</th><th class="num">Betrag</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="muted">Noch keine feste Zahlung.</p>'}${form}`,
    foot: `<button class="btn" data-action="close-modal">Schließen</button><div class="actions">${d ? '' : `<button class="btn primary" data-action="liq-fixed-new">${ICON.plus} Neue Zahlung</button>`}</div>`,
  })
}
registerModal('liq-fixed', fixedModal, { module: 'fakturierung' })

const NO_EDIT = 'Ändern nur mit Recht auf die Fakturierung.'

registerActions({
  'liq-week': (el) => {
    app.ui.liqOpen = app.ui.liqOpen === el.dataset.from ? null : el.dataset.from
    renderNow()
  },
  'liq-delay': (el) => {
    app.ui.liqDelay = el.dataset.v
    renderNow()
  },
  'liq-settings': () => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'liq-settings' })
  },
  'liq-acc-add': () => {
    const m = app.ui.modal
    if (!m || m.type !== 'liq-settings') return
    m.draft = readSettings()
    readAccounts(m).push({ id: uid('kto'), name: '', amount: '', date: todayISO() })
    renderModal()
  },
  'liq-acc-del': (el) => {
    const m = app.ui.modal
    if (!m || m.type !== 'liq-settings') return
    m.draft = readSettings()
    readAccounts(m).splice(Number(el.dataset.i), 1)
    renderModal()
  },
  'liq-settings-save': () => {
    const m = app.ui.modal
    if (!editable() || !m) return toast(NO_EDIT)
    const accounts = readAccounts(m)
    const bad = accounts.find((a) => String(a.amount ?? '').trim() !== '' && parseNum(a.amount) === null)
    if (bad) return toast(`Bitte den Kontostand von „${bad.name || 'Konto'}“ als Zahl angeben (z. B. 25.400,00).`)
    const next = readSettings()
    const clean = accounts.filter((a) => parseNum(a.amount) !== null).map((a) => ({ id: a.id || uid('kto'), name: a.name || 'Konto', amount: parseNum(a.amount) ?? 0, date: a.date || todayISO() }))
    store({ ...liqSettings({ ...saved(), ...next }), fixed: saved().fixed || [], accounts: clean, delayExtra: undefined })
    closeModal()
    toast(`Gespeichert: ${clean.length} ${clean.length === 1 ? 'Konto' : 'Konten'}, Mindestbestand ${euro(liqSettings(next).minBalance)}.`)
    renderNow()
  },
  'liq-fixed': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const id = el?.dataset?.id
    const f = id ? (saved().fixed || []).find((x) => x.id === id) : null
    if (app.ui.modal?.type === 'liq-fixed') {
      app.ui.modal.draft = f ? { ...f } : null
      return renderModal()
    }
    openModal({ type: 'liq-fixed', draft: f ? { ...f } : null })
  },
  'liq-fixed-new': () => {
    if (!editable() || app.ui.modal?.type !== 'liq-fixed') return
    app.ui.modal.draft = { id: uid('fix'), text: '', amount: '', dir: 'aus', interval: 'monat', start: firstOfMonth(addDays(firstOfMonth(todayISO()), 32)) }
    renderModal()
  },
  'liq-fixed-save': () => {
    const m = app.ui.modal
    if (!editable() || !m?.draft) return toast(NO_EDIT)
    const d = { ...m.draft, text: val('liq-f-text').trim(), amount: parseNum(val('liq-f-amount')), dir: val('liq-f-dir'), interval: val('liq-f-interval'), start: val('liq-f-start'), end: val('liq-f-end') || '' }
    d.amount = d.amount === null ? '' : Math.abs(d.amount)
    const problem = fixedProblem(d)
    if (problem) return toast(problem)
    d.day = Number(d.start.slice(8))
    const list = [...(saved().fixed || [])]
    const i = list.findIndex((x) => x.id === d.id)
    if (i >= 0) list[i] = d
    else list.push(d)
    store({ fixed: list })
    m.draft = null
    toast(`Gespeichert: ${d.text} (${FIXED_INTERVALS[d.interval][0]}).`)
    renderModal()
    renderNow()
  },
  'liq-fixed-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const id = el.dataset.id
    if (!confirmStep(`liq-fixed-del:${id}`, renderModal)) return
    store({ fixed: (saved().fixed || []).filter((x) => x.id !== id) })
    toast('Feste Zahlung gelöscht.')
    renderModal()
    renderNow()
  },
  'liq-csv': () => {
    const r = liqResult()
    const num = (n) => Number(n).toFixed(2).replace('.', ',')
    const rows = r.weeks.flatMap((w) => w.items.map((x) => ({ ...x, week: kw(w), balance: w.balance })))
    const cols = [
      ['Woche', (x) => x.week],
      ['Datum', (x) => x.date],
      ['Art', (x) => LIQ_KINDS[x.kind] || ''],
      ['Text', (x) => x.text],
      ['Betrag', (x) => num(x.amount)],
      ['Schätzung', (x) => (x.estimate ? 'ja' : '')],
      ['Kontostand Ende der Woche', (x) => num(x.balance)],
    ]
    download(`Liquiditaet_${r.from}_${r.to}.csv`, new Blob([`﻿${toCSV(rows, cols)}\r\n`], { type: 'text/csv;charset=utf-8' }))
  },
})

