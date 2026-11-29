// Österreich (Lohn → Österreich, Kürzel at-; Rechenkern core/oesterreich.js): drei Reiter.
//  Lohntafeln:      KV-Löhne je Lohngruppe mit Gültigkeit (Verlauf), neue Tafel im Voraus eintragen (gilt ab dem Datum von
//                   selbst, die Monatsabrechnung nimmt die Tafel vom Monatsersten), Prüfung „unter dem KV“.
//  Sonderzahlungen: Urlaubszuschuss und Weihnachtsremuneration je Person (anteilig), Rückstellung je Monat, dazu die
//                   Urlaubsrückstellung am heutigen Tag; CSV.
//  Prüfmappe:       Unterlagen für Arbeitsinspektorat und GPLB mit Sprung in die Ansicht, ZIP mit Listen.
// Sehen: wer Lohnauswertungen sieht (Modul auswertung); Lohntafeln ändern: wer Regeln bearbeitet (Modul verwaltung).

import { addWageVersion, AT_DEFAULTS, csv, dueWages, kvCheck, PRUEFMAPPE, removeWageVersion, specialPayments, staffList, vacationReserve, wageAt, wageDiff, wageHistory, wageVersionProblem } from '../../core/oesterreich.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { vacationSummary } from '../../core/reports.js'
import { wageGroups } from '../../core/rules.js'
import { app, canEdit, confirmStep, persist, registerActions, registerView, renderNow, toast, visibleViews } from '../context.js'
import { loadScript } from '../load-script.js'
import { invalidateTodo, refreshBell, registerTodo } from '../modals/todo.js'
import { download, esc, euro, ICON, options, tabBar, val } from '../shared.js'

const VIEW = 'oesterreich'
const S = { tab: 'lohntafeln', year: 0, kind: 'alle' }
const MONTHS = ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']
const rules = () => (app.data.rules ||= {})
const mayEditRules = () => !app.readOnly && canEdit('verwaltung') && (!app.service?.rights || app.service.rights.write('daten/stammdaten.json'))
const settings = () => ({ ...AT_DEFAULTS, ...(rules().austria || {}) })
const wageOf = (e, d) => wageAt(e, rules(), d)
const emps = () => (app.data.employees || []).filter((e) => !e.reducedAt)
const num = (v) => String(v ?? '').replace('.', ',')
const nextNewYear = (today) => `${Number(today.slice(0, 4)) + 1}-01-01`

// ---------------------------------------------------------------- Lohntafeln

function tafelTab(today) {
  const hist = wageHistory(rules())
  const current = hist.filter((h) => h.from <= today).at(-1)?.from || ''
  const groups = wageGroups(rules().wages || {})
  const ed = mayEditRules()
  const rows = hist.length
    ? [...hist]
        .reverse()
        .map((h) => {
          const ask = app.ui.confirm === `at-del:${h.from}`
          return `<tr><td><strong>${esc(formatDate(h.from, { weekday: false, year: true }))}</strong>${h.from === current ? ' <span class="pill ok">gilt jetzt</span>' : h.from > today ? ' <span class="pill info">kommt</span>' : ''}<br><span class="muted">${esc(h.note || '')}${h.by ? ` · ${esc(h.by)}` : ''}</span></td>
            <td>${wageGroups(h.wages).map((g) => `${esc(g)}: ${esc(euro(h.wages[g]))}`).join(' · ')}</td>
            <td class="actions-cell">${ed && hist.length > 1 ? `<button class="btn small ghost" data-action="at-del" data-from="${esc(h.from)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</td></tr>`
        })
        .join('')
    : `<tr><td colspan="3" class="muted">Noch kein Verlauf: Es gilt die Tafel aus „Regeln & Feiertage“ (${groups.map((g) => `${esc(g)}: ${esc(euro(rules().wages[g]))}`).join(' · ')}).</td></tr>`
  const form = ed
    ? `<h3>Neue Lohntafel eintragen</h3><p class="note">Zum Beispiel die KV-Löhne ab 1. Jänner, sobald sie bekannt sind. Bis zum Datum gilt die bisherige Tafel; ab dann rechnet die App von selbst mit der neuen (Monatsabrechnung ab dem Monatsersten).</p>
      <div class="form-grid at-form">
        <label class="field"><span>Gültig ab</span><input type="date" id="at-from" value="${esc(nextNewYear(today))}"></label>
        ${groups.map((g) => `<label class="field"><span>Lohngruppe ${esc(g)} (€/h)</span><input type="text" inputmode="decimal" id="at-w-${esc(g)}" data-group="${esc(g)}" value="${esc(num(rules().wages[g]))}"></label>`).join('')}
        <label class="field wide"><span>Notiz</span><input type="text" id="at-note" maxlength="200" placeholder="z. B. KV-Abschluss 2027, +3,2 %"></label>
      </div>
      <div class="actions"><button class="btn primary" data-action="at-add">${ICON.plus} Lohntafel speichern</button></div>`
    : ''
  const check = kvCheck(app.data.employees || [], rules(), today)
  const ART = { unter: 'eigener Stundenlohn unter dem KV-Lohn', 'ohne-gruppe': 'ohne Lohngruppe und ohne eigenen Stundenlohn', 'gruppe-unbekannt': 'Lohngruppe gibt es in der Tafel nicht' }
  const checkHtml = check.length
    ? `<ul class="at-check">${check.map((c) => `<li><span class="flag ${c.art === 'unter' ? 'error' : 'warning'}">!</span><div><strong>${esc(c.emp.name)}</strong> <span class="muted">${esc(ART[c.art])}${c.art === 'unter' ? `: ${esc(euro(c.own))} statt ${esc(euro(c.kv))} (−${esc(euro(c.diff))} je Stunde)` : ''}</span></div></li>`).join('')}</ul><p class="note">Unterentlohnung ist nach dem Lohn- und Sozialdumping-Bekämpfungsgesetz strafbar. Stundenlohn bzw. Lohngruppe bei der Person korrigieren.</p>`
    : '<p class="muted">Alle Beschäftigten haben mindestens den KV-Lohn ihrer Lohngruppe.</p>'
  return `<div class="table-wrap"><table class="data"><thead><tr><th>Gültig ab</th><th>Stundenlöhne je Lohngruppe</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>${form}<h3>Prüfung gegen den KV (heute)</h3>${checkHtml}`
}

// ---------------------------------------------------------------- Sonderzahlungen

function sonderTab(today) {
  const year = S.year || Number(today.slice(0, 4))
  const s = settings()
  const sp = specialPayments(emps(), wageOf, year, s)
  const vac = vacationReserve(emps(), (e) => vacationSummary(e, app.data.absences || [], Number(today.slice(0, 4)), app.data.extraFreeDays || []), wageOf, today, s)
  const ed = mayEditRules()
  const head = `<div class="form-grid at-settings">
      <label class="field"><span>Jahr</span><select id="at-year" data-change="at-year">${options([year - 1, year, year + 1].map((y) => [String(y), String(y)]), String(year))}</select></label>
      <label class="field"><span>Urlaubszuschuss mit dem Lohn für</span><select id="at-uz" ${ed ? '' : 'disabled'}>${options(MONTHS.map((m, i) => [String(i + 1), m]), String(s.uzMonth))}</select></label>
      <label class="field"><span>Weihnachtsremuneration mit dem Lohn für</span><select id="at-wr" ${ed ? '' : 'disabled'}>${options(MONTHS.map((m, i) => [String(i + 1), m]), String(s.wrMonth))}</select></label>
      <label class="field"><span>Lohnnebenkosten Dienstgeber (%)</span><input type="number" id="at-nk" min="0" max="60" step="0.1" value="${esc(String(s.nkPct))}" ${ed ? '' : 'disabled'}></label>
    </div>${ed ? '<div class="actions"><button class="btn small" data-action="at-settings">Übernehmen</button></div>' : ''}`
  const tiles = `<div class="at-tiles">
      <div class="stat"><div class="label">Urlaubszuschuss ${year}</div><div class="value">${esc(euro(sp.totals.uz))}</div><small class="muted">mit dem Lohn für ${esc(MONTHS[s.uzMonth - 1])}</small></div>
      <div class="stat"><div class="label">Weihnachtsremuneration ${year}</div><div class="value">${esc(euro(sp.totals.wr))}</div><small class="muted">mit dem Lohn für ${esc(MONTHS[s.wrMonth - 1])}</small></div>
      <div class="stat"><div class="label">Kosten inkl. Nebenkosten</div><div class="value">${esc(euro(sp.totals.cost))}</div><small class="muted">${esc(num(s.nkPct))} % Lohnnebenkosten</small></div>
      <div class="stat"><div class="label">Urlaubsrückstellung heute</div><div class="value">${esc(euro(vac.total))}</div><small class="muted">${vac.people.length} ${vac.people.length === 1 ? 'Person' : 'Personen'} mit Resturlaub</small></div>
    </div>`
  const months = `<div class="table-wrap"><table class="data at-months"><thead><tr><th>Monat</th><th class="num">Aufwand</th><th class="num">Auszahlung</th><th class="num">Rückstellung Monatsende</th></tr></thead><tbody>${sp.months.map((m, i) => `<tr${m.ym === today.slice(0, 7) ? ' class="at-now"' : ''}><td>${esc(MONTHS[i])}</td><td class="num">${esc(euro(m.accrual))}</td><td class="num">${m.paid ? esc(euro(m.paid)) : ''}</td><td class="num">${esc(euro(m.reserve))}</td></tr>`).join('')}</tbody></table></div>`
  const people = sp.people.length
    ? `<details class="at-people"><summary>Je Person (${sp.people.length})</summary><div class="table-wrap"><table class="data"><thead><tr><th>Person</th><th class="num">Std./Woche</th><th class="num">Stundenlohn</th><th class="num">Monatslohn</th><th class="num">Anteil</th><th class="num">Urlaubszuschuss</th><th class="num">Weihnachtsrem.</th></tr></thead><tbody>${sp.people
        .map((p) => `<tr><td>${esc(p.emp.name)}</td><td class="num">${esc(num(p.hours))}</td><td class="num">${esc(euro(p.hourly))}</td><td class="num">${esc(euro(p.monthWage))}</td><td class="num">${esc(num(Math.round(p.share * 100)))} %</td><td class="num">${esc(euro(p.uz))}</td><td class="num">${esc(euro(p.wr))}</td></tr>`)
        .join('')}</tbody></table></div></details>`
    : '<p class="muted">Keine Beschäftigten mit Wochenstunden und Stundenlohn.</p>'
  const vacTable = vac.people.length
    ? `<details class="at-people"><summary>Urlaubsrückstellung je Person (${vac.people.length})</summary><div class="table-wrap"><table class="data"><thead><tr><th>Person</th><th class="num">Resturlaub (Tage)</th><th class="num">je Tag</th><th class="num">Rückstellung</th></tr></thead><tbody>${vac.people.map((p) => `<tr><td>${esc(p.emp.name)}</td><td class="num">${esc(num(p.rest))}</td><td class="num">${esc(euro(p.perDay))}</td><td class="num">${esc(euro(p.amount))}</td></tr>`).join('')}</tbody></table></div></details>`
    : ''
  return `${head}${tiles}<h3>Rückstellung für Sonderzahlungen ${year}</h3>${months}${people}${vacTable}
    <div class="actions"><button class="btn" data-action="at-csv">${ICON.download} CSV</button></div>
    <p class="note">Schätzung aus Wochenstunden × 4,33 × Stundenlohn (Lohntafel des Monats), bei Ein- oder Austritt im Jahr anteilig nach Tagen; ohne Zulagen und Überstunden-Durchschnitt. Maßgeblich ist die Abrechnung der Lohnverrechnung. Die Liquiditätsvorschau rechnet die Sonderzahlungen in den gleichen Monaten ein.</p>`
}

// ---------------------------------------------------------------- Prüfmappe

function mappeTab() {
  const can = new Set(visibleViews().map((v) => v.id))
  const list = PRUEFMAPPE.filter((p) => S.kind === 'alle' || p.kind === S.kind || p.kind === 'beide')
  const KIND = { ai: 'Arbeitsinspektorat', gplb: 'GPLB', beide: 'beide' }
  return `<div class="form-grid"><label class="field"><span>Für</span><select id="at-kind" data-change="at-kind">${options([['alle', 'alle Prüfungen'], ['ai', 'Arbeitsinspektorat'], ['gplb', 'GPLB (Finanzamt, Gesundheitskasse)']], S.kind)}</select></label></div>
    <ul class="at-mappe">${list.map((p) => `<li><div><strong>${esc(p.label)}</strong> <span class="pill">${esc(KIND[p.kind])}</span><br><span class="muted">${esc(p.grundlage)} · ${esc(p.hint)}</span></div>${can.has(p.view) ? `<button class="btn small" data-action="view" data-view="${esc(p.view)}">Öffnen</button>` : ''}</li>`).join('')}</ul>
    <div class="actions"><button class="btn primary" data-action="at-zip">${ICON.download} Prüfmappe als ZIP</button></div>
    <p class="note">Die ZIP-Datei enthält die Liste der Beschäftigten mit Einstufung und KV-Vergleich, die Lohntafeln, die Sonderzahlungen des Jahres und diese Liste der Unterlagen. Arbeitszeitaufzeichnungen je Person kommen aus der Zeiterfassung (PDF je Monat), Lohnkonten von der Lohnverrechnung.</p>`
}

function view() {
  const today = todayISO()
  const under = kvCheck(app.data.employees || [], rules(), today).filter((c) => c.art === 'unter').length
  const tabs = tabBar({ action: 'at-tab', current: S.tab, tabs: [{ id: 'lohntafeln', label: 'Lohntafeln', flag: under }, { id: 'sonderzahlungen', label: 'Sonderzahlungen' }, { id: 'pruefmappe', label: 'Prüfmappe' }] })
  const body = S.tab === 'sonderzahlungen' ? sonderTab(today) : S.tab === 'pruefmappe' ? mappeTab() : tafelTab(today)
  return `<div class="section-head"><div><h2>Österreich: Löhne und Prüfungen</h2><p>KV-Lohntafeln mit Gültigkeit, Prüfung gegen den KV-Mindestlohn, Sonderzahlungen und Rückstellungen, Unterlagen für Arbeitsinspektorat und GPLB.</p></div></div>${tabs}${body}`
}

registerView({ id: 'oesterreich', order: 73, label: 'Österreich', group: 'auswertung', section: 'lohn', module: 'auswertung', noWeek: true, icon: '<rect x="4" y="5" width="16" height="14" rx="1.5"/><path d="M4 9.7h16M4 14.3h16"/>', text: 'KV-Lohntafeln, Sonderzahlungen, Prüfmappe', render: view })

// ---------------------------------------------------------------- „Zu erledigen“: Tafel fällig, unter dem KV

registerTodo({
  id: 'oesterreich',
  module: 'auswertung',
  title: 'Österreich',
  compute: (today) => {
    const due = dueWages(rules(), today)
    if (due && mayEditRules()) {
      const before = { ...(rules().wages || {}) }
      app.data.rules = { ...rules(), wages: due }
      persist()
      const d = wageDiff(before, due)
      toast(`Neue KV-Lohntafel gilt ab heute${d.length ? ` (${d.map((x) => `Lohngruppe ${x.group}: ${euro(x.after)}`).join(', ')})` : ''}.`)
    }
    const under = kvCheck(app.data.employees || [], rules(), today).filter((c) => c.art === 'unter')
    return under.length ? [{ id: `at-unter:${under.map((c) => c.emp.id).join(',')}`, n: under.length }] : []
  },
  render: (items) =>
    items
      .map((x) => `<div class="todo-item"><span class="flag error">!</span><div class="todo-text"><strong>${x.n === 1 ? 'Eine Person' : `${x.n} Personen`} unter dem KV-Lohn</strong><br><span class="muted">Eigener Stundenlohn niedriger als die Lohngruppe laut Lohntafel.</span></div><button class="btn small" data-action="view" data-view="${VIEW}">Ansehen</button></div>`)
      .join(''),
})

// ---------------------------------------------------------------- Aktionen

const parseEuro = (v) => Number(String(v ?? '').replace(/\s/g, '').replace(',', '.'))

registerActions({
  'at-tab': (el) => {
    S.tab = ['lohntafeln', 'sonderzahlungen', 'pruefmappe'].includes(el.dataset.v) ? el.dataset.v : 'lohntafeln'
    renderNow()
  },
  'at-year': (el) => {
    S.year = Number(el.value) || 0
    renderNow()
  },
  'at-kind': (el) => {
    S.kind = ['alle', 'ai', 'gplb'].includes(el.value) ? el.value : 'alle'
    renderNow()
  },
  'at-add': () => {
    if (!mayEditRules()) return toast('Lohntafeln ändert, wer die Regeln bearbeitet.')
    const today = todayISO()
    const from = val('at-from')
    const wages = Object.fromEntries([...document.querySelectorAll('[data-group]')].map((el) => [el.dataset.group, parseEuro(el.value)]))
    const problem = wageVersionProblem({ from, wages }, rules())
    if (problem) return toast(problem)
    const next = addWageVersion(rules(), { from, wages, note: val('at-note') }, { today, by: app.user?.name || '' })
    // Jahresprüfung der Regeln: eine Tafel für das Jahr gilt als geprüft
    next.yearChecked = Math.max(Number(next.yearChecked) || 0, Number(from.slice(0, 4)))
    app.data.rules = next
    persist()
    invalidateTodo()
    refreshBell()
    toast(from <= today ? 'Lohntafel gespeichert; sie gilt schon.' : `Lohntafel gespeichert; sie gilt ab ${formatDate(from, { weekday: false, year: true })}.`)
    renderNow()
  },
  'at-del': (el) => {
    if (!mayEditRules()) return
    if (!confirmStep(`at-del:${el.dataset.from}`)) return
    app.data.rules = removeWageVersion(rules(), el.dataset.from, { today: todayISO() })
    persist()
    invalidateTodo()
    toast('Lohntafel gelöscht.')
    renderNow()
  },
  'at-settings': () => {
    if (!mayEditRules()) return
    const uz = Number(val('at-uz'))
    const wr = Number(val('at-wr'))
    const nk = Number(String(val('at-nk')).replace(',', '.'))
    if (!(uz >= 1 && uz <= 12 && wr >= 1 && wr <= 12)) return toast('Bitte die Monate wählen.')
    if (!(nk >= 0 && nk <= 60)) return toast('Lohnnebenkosten: bitte 0 bis 60 Prozent.')
    app.data.rules = { ...rules(), austria: { uzMonth: uz, wrMonth: wr, nkPct: nk } }
    persist()
    toast('Übernommen.')
    renderNow()
  },
  'at-csv': () => {
    const today = todayISO()
    const year = S.year || Number(today.slice(0, 4))
    const sp = specialPayments(emps(), wageOf, year, settings())
    const text = csv(sp.people, [['Person', (p) => p.emp.name], ['Wochenstunden', (p) => p.hours], ['Stundenlohn', (p) => p.hourly], ['Monatslohn', (p) => p.monthWage], ['Anteil', (p) => p.share], ['Urlaubszuschuss', (p) => p.uz], ['Weihnachtsremuneration', (p) => p.wr]]) + '\r\n\r\n' + csv(sp.months, [['Monat', (m) => m.ym], ['Aufwand', (m) => m.accrual], ['Auszahlung', (m) => m.paid], ['Rückstellung', (m) => m.reserve]])
    download(`Sonderzahlungen-${year}.csv`, new Blob([`﻿${text}`], { type: 'text/csv;charset=utf-8' }))
  },
  'at-zip': async () => {
    try {
      await loadScript('vendor/jszip.min.js')
      const today = todayISO()
      const year = Number(today.slice(0, 4))
      const zip = new globalThis.JSZip()
      const staff = staffList(app.data.employees || [], rules(), today)
      zip.file('Beschaeftigte.csv', `﻿${csv(staff, [['Name', (r) => r.name], ['Personalnummer', (r) => r.personalnummer], ['Eintritt', (r) => r.eintritt], ['Austritt', (r) => r.austritt], ['Wochenstunden', (r) => r.wochenstunden], ['Lohngruppe', (r) => r.lohngruppe], ['KV-Stundenlohn', (r) => r.kv], ['Eigener Stundenlohn', (r) => r.eigen], ['Unter KV', (r) => r.unterKv]])}`)
      const hist = wageHistory(rules()).length ? wageHistory(rules()) : [{ from: `${rules().yearChecked || year}-01-01`, wages: rules().wages || {}, note: '' }]
      const groups = [...new Set(hist.flatMap((h) => Object.keys(h.wages)))].sort((a, b) => a.localeCompare(b, 'de', { numeric: true }))
      zip.file('Lohntafeln.csv', `﻿${csv(hist, [['Gültig ab', (h) => h.from], ...groups.map((g) => [`Lohngruppe ${g}`, (h) => h.wages[g] ?? '']), ['Notiz', (h) => h.note || '']])}`)
      const sp = specialPayments(emps(), wageOf, year, settings())
      zip.file(`Sonderzahlungen-${year}.csv`, `﻿${csv(sp.people, [['Person', (p) => p.emp.name], ['Monatslohn', (p) => p.monthWage], ['Anteil', (p) => p.share], ['Urlaubszuschuss', (p) => p.uz], ['Weihnachtsremuneration', (p) => p.wr]])}`)
      const list = PRUEFMAPPE.map((p, i) => `${i + 1}. ${p.label}\n   Grundlage: ${p.grundlage}\n   In der App: ${p.hint}`).join('\n\n')
      zip.file('Pruefmappe.txt', `Prüfmappe Arbeitsinspektorat und GPLB – Stand ${today}\n\n${list}\n`)
      download(`Pruefmappe-${today}.zip`, await zip.generateAsync({ type: 'blob' }))
      toast('Prüfmappe erstellt.')
    } catch (err) {
      toast(`Prüfmappe nicht erstellt: ${err.message}`)
    }
  },
})
