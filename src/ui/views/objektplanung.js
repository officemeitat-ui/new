// Objektplanung (Planung → Objektplanung, Kürzel op-): die einfache Planung in drei Schritten.
//   1. Mitarbeitende mit Stunden und Objekte mit festen Einsatzzeiten sind angelegt (Stammdaten).
//   2. Je Objekt bzw. je Mitarbeiter:in die feste Person aus einer Auswahlliste wählen (Stammkraft).
//   3. „Wochenpläne erstellen“: eine oder mehrere Wochen mit einem Klick einteilen. Fehlt jemand (Urlaub, Krankenstand),
//      nur diesen Einsatz in der Woche per Auswahlliste tauschen.
// Je Objekt: Soll-Stunden der Woche, davon eingeteilt, was fehlt (auch als Hinweis in der Wochenübersicht).
// Rechenkern: core/objektplanung.js; Einteilung: core/scheduler.js (autoPlan), Stammkräfte: views/assign.js.

import { openSlots, regularLoad, weeklyMinutes } from '../../core/assign.js'
import { addDays, formatDate, formatHours, isoWeek, mondayOf, todayISO } from '../../core/dates.js'
import { absenceOn, missingByObject, objectHours, personWeek, regularSlots, weekTotals, withRegularAt } from '../../core/objektplanung.js'
import { vacationSummary } from '../../core/reports.js'
import { autoPlan, rankCandidates } from '../../core/scheduler.js'
import { addLog, app, computeRange, empName, ensureRange, mayEdit, mutateAssignments, persist, plannedWeeks, recordUndo, registerActions, registerView, renderNow, toast } from '../context.js'
import { esc, ICON, options, rhythmText } from '../shared.js'
import { assignRegular } from './assign.js'
import { objectTimeline, personTimeline } from './zeitleiste.js'

// Stunden mit höchstens einer Kommastelle: 897,6 h
const h = (min) => `${(Math.round((min || 0) / 6) / 10).toLocaleString('de-AT', { maximumFractionDigits: 1 })} h`
const active = (list) => list.filter((x) => !x.archived)
const byName = (a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'de')
const editFixed = () => mayEdit('verwaltung') && !app.readOnly
const editWeek = () => mayEdit('planung') && !app.readOnly
const WEEK_CHOICES = [1, 2, 4, 8]

function head(c) {
  const t = weekTotals(c.week, c.state)
  const kw = isoWeek(c.monday).week
  const plan = editWeek()
  return `<div class="section-head"><div><h2>Objektplanung</h2><p>Objekt oder Person wählen. Feste Person aus der Liste nehmen, dann Wochenpläne mit einem Klick erstellen. In der Zeitleiste Personen einfach auf den Einsatz ziehen.</p></div></div>
    <div class="op-week">
      <div class="op-totals">
        <div class="op-total"><span>Soll KW ${kw}</span><b>${h(t.soll)}</b></div>
        <div class="op-total"><span>eingeteilt</span><b>${h(t.ist)}</b></div>
        <div class="op-total ${t.missing > 0 ? 'miss' : 'ok'}"><span>${t.missing > 0 ? `fehlt in ${t.objects} ${t.objects === 1 ? 'Objekt' : 'Objekten'}` : 'fehlt'}</span><b>${t.missing > 0 ? h(t.missing) : 'nichts'}</b></div>
      </div>
      ${plan ? `<div class="op-make"><label class="field inline"><span>Wochenpläne erstellen für</span><select id="op-weeks">${options(WEEK_CHOICES.map((n) => [String(n), n === 1 ? `KW ${kw}` : `KW ${kw} und ${n - 1} weitere`]), String(app.ui.opWeeks || 4))}</select></label><button class="btn primary" data-action="op-make">${ICON.bolt} Wochenpläne erstellen</button><button class="btn" data-action="tlw-copy-prev" title="Wer letzte Woche im selben Einsatz war, kommt wieder hin">Vorwoche kopieren</button></div>` : ''}
    </div>
    ${plan ? '<p class="muted op-make-note">Teilt die festen Personen jedes Objekts automatisch ein. Bei Urlaub oder Krankenstand sucht die App eine Vertretung. Was du selbst geändert hast, bleibt.</p>' : ''}`
}

function tabs() {
  const mode = app.ui.opMode || 'objekt'
  return `<div class="filters op-tabs" role="group" aria-label="Ansicht">${[['objekt', 'Nach Objekt'], ['person', 'Nach Mitarbeiter:in']].map(([id, label]) => `<button class="filter" data-action="op-mode" data-v="${id}" aria-pressed="${mode === id}">${label}</button>`).join('')}</div>`
}

// ---------------------------------------------------------------- nach Objekt

function objectPicker(c, rows) {
  const objects = active(app.data.objects).sort(byName)
  const label = (o) => {
    const r = rows.get(o.id)
    return `${o.name}${r?.missing > 0 ? ` (fehlt ${h(r.missing)})` : ''}`
  }
  return `<label class="field op-pick"><span>Objekt</span><select id="op-obj" data-change="op-obj">${options([['', 'Alle Objekte im Überblick'], ...objects.map((o) => [o.id, label(o)])], app.ui.opObj || '')}</select></label>`
}

function overview(c, rows) {
  const list = active(app.data.objects)
    .map((o) => ({ o, r: rows.get(o.id) || { soll: 0, ist: 0, missing: 0 } }))
    .filter((x) => x.r.soll > 0)
    .sort((a, b) => b.r.missing - a.r.missing || byName(a.o, b.o))
  if (!list.length) return `<p class="empty">${app.data.objects.length ? 'In dieser Woche hat kein Objekt feste Einsatzzeiten.' : 'Noch keine Objekte angelegt. Zuerst Objekte mit Einsatzzeiten anlegen.'}</p>${editFixed() ? `<p><button class="btn primary" data-action="obj-edit" data-id="new">${ICON.plus} Objekt anlegen</button></p>` : ''}`
  return `<div class="table-wrap"><table class="data op-list"><thead><tr><th>Objekt</th><th class="num">Soll</th><th class="num">eingeteilt</th><th class="num">fehlt</th></tr></thead><tbody>${list
    .map(({ o, r }) => `<tr class="clickable" data-action="op-goto" data-obj="${esc(o.id)}"><td><span class="swatch" style="--obj:var(--o${o.color})"></span> <strong>${esc(o.name)}</strong>${o.address ? `<br><span class="muted">${esc(o.address)}</span>` : ''}</td><td class="num">${h(r.soll)}</td><td class="num">${h(r.ist)}</td><td class="num">${r.missing > 0 ? `<span class="pill error">${h(r.missing)}</span>` : '<span class="pill ok">alles</span>'}</td></tr>`)
    .join('')}</tbody></table></div>`
}

/** Auswahl der festen Person für einen Platz einer Leistung. */
function regularSelect(c, task, i, current, load) {
  const emps = c.ctx.employees.slice().sort(byName)
  const free = (e) => Math.round((e.weeklyHours || 0) * 60 - (load.get(e.id)?.minutes || 0))
  const opts = [['', '– niemand –'], ...emps.map((e) => [e.id, `${e.name} · noch ${formatHours(Math.max(0, free(e)))} h frei${free(e) < 0 ? ' (über Vertrag)' : ''}`])]
  return `<select class="op-sel" data-change="op-regular" data-task="${esc(task.id)}" data-i="${i}" aria-label="Feste Person ${i + 1} für ${esc(task.label)}" ${editFixed() ? '' : 'disabled'}>${options(opts, current)}</select>`
}

/** Auswahl für einen Platz eines Einsatzes in dieser Woche: eingeteilte Person oder Vertretung. */
function weekSelect(c, inst, current) {
  const cands = rankCandidates(c.ctx, c.state, inst)
  const absences = app.data.absences || []
  const note = (cand) => {
    const abs = absenceOn(absences, cand.emp.id, inst.date)
    if (abs) return abs.type || 'abwesend'
    if (!cand.allowed) return cand.blocking[0]?.message?.split(':')[0] || 'passt nicht'
    return cand.regular ? 'feste Person' : 'frei'
  }
  const opts = [['', current ? '– niemand (entfernen) –' : '– offen, bitte wählen –'], ...(current ? [[current, empName(current)]] : []), ...cands.map((x) => [x.emp.id, `${x.emp.name} · ${note(x)}`])]
  return `<select class="op-sel" data-change="op-week" data-key="${esc(inst.key)}" data-cur="${esc(current)}" aria-label="Person für ${esc(inst.label)} am ${esc(formatDate(inst.date))}" ${editWeek() ? '' : 'disabled'}>${options(opts, current)}</select>`
}

function objectDetail(c, obj, rows) {
  const r = rows.get(obj.id) || { soll: 0, ist: 0, missing: 0, open: [] }
  const tasks = app.data.tasks.filter((t) => t.objectId === obj.id && t.recurrence?.type !== 'once')
  const load = regularLoad({ ...c.ctx, tasks: app.data.tasks }, app.data.tasks)
  const fixedRows = tasks
    .map((t) => {
      const per = weeklyMinutes(t, c.ctx.rules) * (t.staff || 1)
      const slots = regularSlots(t)
      return `<tr class="${openSlots(t) ? 'row-open' : ''}"><td><strong>${esc(t.label)}</strong>${t.category === 'sonder' ? ' <span class="tag special">Sonderleistung</span>' : ''}<br><span class="muted">${esc(rhythmText(t))} · ${esc(t.start)}–${esc(t.end)}${(t.staff || 1) > 1 ? ` · ${t.staff} Personen` : ''}</span></td><td class="num">${h(per)}</td><td><div class="op-slots">${slots.map((id, i) => regularSelect(c, t, i, id, load)).join('')}</div></td><td>${editFixed() ? `<button class="btn small ghost" data-action="task-edit" data-id="${esc(t.id)}" title="Tage, Zeiten, Aufgaben ändern">Ändern</button>` : ''}</td></tr>`
    })
    .join('')
  const week = c.week.filter((i) => i.objectId === obj.id).sort((a, b) => a.start - b.start)
  const planned = plannedWeeks().has(c.monday)
  const absences = app.data.absences || []
  const weekRows = week
    .map((inst) => {
      if (inst.status === 'cancelled') return `<tr class="muted"><td>${esc(formatDate(inst.origDate))}</td><td>${esc(inst.startTime)}–${esc(inst.endTime)}</td><td>${esc(inst.label)}</td><td>entfällt${inst.reason === 'holiday' ? ` (${esc(inst.origHoliday?.name || 'Feiertag')})` : ''}</td></tr>`
      if (!inst.staff) return `<tr><td>${esc(formatDate(inst.date))}</td><td>${esc(inst.startTime)}–${esc(inst.endTime)}</td><td>${esc(inst.label)}</td><td>vergeben an ${esc(inst.external?.name || 'Subunternehmer')}</td></tr>`
      const assigned = c.state.assigned(inst.key).map((a) => a.employeeId)
      const slots = Array.from({ length: Math.max(inst.staff, assigned.length) }, (_, i) => assigned[i] || '')
      const warn = assigned.map((id) => [id, absenceOn(absences, id, inst.date)]).filter(([, a]) => a)
      return `<tr class="${assigned.length < inst.staff ? 'row-open' : ''}"><td>${esc(formatDate(inst.date))}</td><td>${esc(inst.startTime)}–${esc(inst.endTime)}<br><span class="muted">${h(inst.net * inst.staff)}</span></td><td>${esc(inst.label)}</td><td><div class="op-slots">${slots.map((id) => weekSelect(c, inst, id)).join('')}</div>${warn.map(([id, a]) => `<span class="pill error">${esc(empName(id))}: ${esc(a.type || 'abwesend')}, bitte tauschen</span>`).join(' ')}</td></tr>`
    })
    .join('')
  const kw = isoWeek(c.monday).week
  return `<article class="op-object" style="--obj:var(--o${obj.color})">
      <header><div><h3>${esc(obj.name)}</h3><p class="muted">${esc([obj.address, obj.region].filter(Boolean).join(' · '))}</p></div>
        <div class="op-obj-stats"><span>Soll <b>${h(r.soll)}</b></span><span>eingeteilt <b>${h(r.ist)}</b></span><span class="${r.missing > 0 ? 'miss' : 'ok'}">fehlt <b>${r.missing > 0 ? h(r.missing) : 'nichts'}</b></span></div></header>
      <h4>Feste Einsatzzeiten und feste Person</h4>
      ${fixedRows ? `<div class="table-wrap"><table class="data op-fixed"><thead><tr><th>Aufgabe · wann</th><th class="num">h/Woche</th><th>Feste Person</th><th></th></tr></thead><tbody>${fixedRows}</tbody></table></div>` : '<p class="empty">Noch keine Einsatzzeiten für dieses Objekt.</p>'}
      ${editFixed() ? `<div class="actions"><button class="btn small" data-action="task-edit" data-id="new" data-obj="${esc(obj.id)}">${ICON.plus} Einsatzzeit dazu</button><button class="btn small ghost" data-action="obj-edit" data-id="${esc(obj.id)}">Objekt bearbeiten</button></div>` : ''}
      <h4>Diese Woche (KW ${kw})</h4>
      ${!planned && editWeek() && week.some((i) => i.status !== 'cancelled' && i.staff && !c.state.assigned(i.key).length) ? `<div class="banner"><p>KW ${kw} ist noch nicht eingeteilt.</p><button class="btn primary" data-action="plan">${ICON.bolt} Diese Woche einteilen</button></div>` : ''}
      ${weekRows ? `${objectTimeline(c, obj)}<details class="op-list"${app.ui.opList ? ' open' : ''}><summary>Als Liste mit Auswahl</summary><div class="table-wrap"><table class="data op-weekrows"><thead><tr><th>Tag</th><th>Zeit</th><th>Aufgabe</th><th>Wer</th></tr></thead><tbody>${weekRows}</tbody></table></div></details>` : '<p class="muted">Diese Woche keine Einsätze.</p>'}
    </article>`
}

// ---------------------------------------------------------------- nach Mitarbeiter:in

function personPicker(c) {
  const emps = c.ctx.employees.slice().sort(byName)
  return `<label class="field op-pick"><span>Mitarbeiter:in</span><select id="op-emp" data-change="op-emp">${options([['', '– bitte wählen –'], ...emps.map((e) => [e.id, e.name])], app.ui.opEmp || '')}</select></label>`
}

function personDetail(c, emp) {
  const load = regularLoad({ ...c.ctx, tasks: app.data.tasks }, app.data.tasks)
  const contract = (emp.weeklyHours || 0) * 60
  const fixed = load.get(emp.id)?.minutes || 0
  const ts = c.timesheet(emp).totals
  const year = c.monday.slice(0, 4)
  const vac = vacationSummary(emp, app.data.absences || [], Number(year), app.data.extraFreeDays || [])
  const objName = (id) => app.data.objects.find((o) => o.id === id)?.name || ''
  const mine = app.data.tasks.filter((t) => (t.regulars || []).includes(emp.id) && t.recurrence?.type !== 'once').sort((a, b) => objName(a.objectId).localeCompare(objName(b.objectId), 'de'))
  const fixedRows = mine
    .map((t) => `<tr><td><strong>${esc(objName(t.objectId))}</strong><br><span class="muted">${esc(t.label)}</span></td><td>${esc(rhythmText(t))}<br><span class="muted">${esc(t.start)}–${esc(t.end)}</span></td><td class="num">${h(weeklyMinutes(t, c.ctx.rules))}</td><td>${editFixed() ? `<button class="btn small ghost" data-action="op-drop" data-task="${esc(t.id)}" data-emp="${esc(emp.id)}">Abgeben</button>` : ''}</td></tr>`)
    .join('')
  // freie Plätze aller Objekte zum Dazunehmen, nach Objekt gruppiert
  const open = app.data.tasks.filter((t) => t.recurrence?.type !== 'once' && openSlots(t) && !(t.regulars || []).includes(emp.id))
  const groups = [...new Set(open.map((t) => t.objectId))].map((oid) => `<optgroup label="${esc(objName(oid))}">${open.filter((t) => t.objectId === oid).map((t) => `<option value="${esc(t.id)}">${esc(t.label)} · ${esc(rhythmText(t))} ${esc(t.start)}–${esc(t.end)} (${h(weeklyMinutes(t, c.ctx.rules))})</option>`).join('')}</optgroup>`).join('')
  const pw = personWeek(c.week, c.state, emp.id)
  const absences = app.data.absences || []
  const weekRows = pw.list
    .map((inst) => {
      const abs = absenceOn(absences, emp.id, inst.date)
      return `<tr><td>${esc(formatDate(inst.date))}</td><td>${esc(inst.startTime)}–${esc(inst.endTime)}</td><td><button class="link-btn" data-action="op-goto" data-obj="${esc(inst.objectId)}">${esc(objName(inst.objectId))}</button><br><span class="muted">${esc(inst.label)}</span></td><td>${abs ? `<span class="pill error">${esc(abs.type || 'abwesend')}</span> ` : ''}${weekSelect(c, inst, emp.id)}</td></tr>`
    })
    .join('')
  const kw = isoWeek(c.monday).week
  const stat = (label, value, cls = '') => `<div class="op-total ${cls}"><span>${label}</span><b>${value}</b></div>`
  return `<article class="op-object op-person">
      <header><div><h3>${esc(emp.name)}</h3><p class="muted">${esc([emp.team, emp.type].filter(Boolean).join(' · '))}</p></div>
        <div class="actions"><button class="btn small" data-action="open-person" data-emp="${esc(emp.id)}">Personalakte und Zeitkonto</button>${editWeek() ? `<button class="btn small" data-action="open-absence-new" data-emp="${esc(emp.id)}">Abwesenheit eintragen</button>` : ''}</div></header>
      <div class="op-totals">
        ${stat('Vertrag pro Woche', h(contract))}
        ${stat('fest eingeplant', h(fixed), fixed > contract ? 'miss' : '')}
        ${stat(`Soll KW ${kw}`, h(ts.soll))}
        ${stat(`Ist KW ${kw} mit Fahrzeit`, h(ts.ist))}
        ${stat('Saldo der Woche', `${ts.saldo < 0 ? '−' : ''}${h(Math.abs(ts.saldo))}`, ts.saldo < 0 ? 'miss' : '')}
        ${stat(`Resturlaub ${year}`, `${String(vac.rest).replace('.', ',')} Tage`)}
      </div>
      <h4>Feste Einsatzzeiten</h4>
      ${fixedRows ? `<div class="table-wrap"><table class="data op-fixed"><thead><tr><th>Objekt · Aufgabe</th><th>Wann</th><th class="num">h/Woche</th><th></th></tr></thead><tbody>${fixedRows}</tbody></table></div>` : '<p class="muted">Noch keine feste Einsatzzeit.</p>'}
      ${editFixed() && groups ? `<label class="field op-pick"><span>Einsatzzeit dazunehmen</span><select data-change="op-take" data-emp="${esc(emp.id)}"><option value="">– freie Einsatzzeit wählen –</option>${groups}</select></label>` : ''}
      <h4>Diese Woche (KW ${kw}): ${h(pw.minutes)}</h4>
      ${personTimeline(c, emp)}
      ${weekRows ? `<details class="op-list"${app.ui.opList ? ' open' : ''}><summary>Als Liste mit Auswahl</summary><div class="table-wrap"><table class="data op-weekrows"><thead><tr><th>Tag</th><th>Zeit</th><th>Objekt</th><th>Wer</th></tr></thead><tbody>${weekRows}</tbody></table></div></details>` : ''}
    </article>`
}

function view(c) {
  const mode = app.ui.opMode || 'objekt'
  const rows = objectHours(c.week, c.state)
  if (mode === 'person') {
    const emp = c.ctx.employees.find((e) => e.id === app.ui.opEmp)
    return `${head(c)}${tabs()}${personPicker(c)}${emp ? personDetail(c, emp) : `<p class="empty">Mitarbeiter:in wählen: dann siehst du Vertrag, feste Einsatzzeiten, Soll und Ist der Woche und den Resturlaub.</p>`}`
  }
  const obj = active(app.data.objects).find((o) => o.id === app.ui.opObj)
  return `${head(c)}${tabs()}${objectPicker(c, rows)}${obj ? objectDetail(c, obj, rows) : overview(c, rows)}`
}

registerView({
  id: 'objektplanung',
  order: 11,
  label: 'Objektplanung',
  group: 'plan',
  section: 'planung',
  module: 'planung',
  icon: '<path d="M4 20V8l8-4 8 4v12"/><path d="M9 20v-6h6v6"/><path d="M8 10h.01M16 10h.01"/>',
  text: 'Je Objekt die feste Person wählen, Wochenpläne mit einem Klick',
  badge: (c) => missingByObject(c.week, c.state).length,
  render: view,
})

/** Mehrere Wochen auf einmal einteilen (wie „Woche planen“ je Woche): feste Personen, bei Abwesenheit Vertretung. */
async function makeWeeks(n) {
  const from = [app.ui.monday, mondayOf(todayISO())].sort()[1]
  const to = addDays(from, n * 7 - 1)
  try {
    await ensureRange(from, to)
  } catch {
    return toast('Die Wochen sind ohne Verbindung nicht geladen. Bitte später noch einmal.')
  }
  recordUndo(n === 1 ? 'Wochenplan erstellen' : `Wochenpläne für ${n} Wochen erstellen`)
  const r = computeRange(from, to)
  const res = autoPlan(r.ctx, r.instances, app.data.assignments, { from, to })
  app.data.assignments = res.assignments
  for (let i = 0; i < n; i++) addLog(addDays(from, i * 7), `Wochenplan automatisch erstellt (Objektplanung, ${n === 1 ? 'eine Woche' : `${n} Wochen`})`)
  persist()
  renderNow()
  const kwFrom = isoWeek(from).week
  const kwTo = isoWeek(addDays(to, -6)).week
  const open = res.open.length
  toast(`Wochenpläne KW ${kwFrom}${n > 1 ? `–${kwTo}` : ''} erstellt: ${res.stats.regular} feste Einsätze, ${res.stats.substitute} Vertretungen. ${open ? `${open} ${open === 1 ? 'Einsatz bleibt' : 'Einsätze bleiben'} offen.` : 'Alles besetzt.'}`)
}

// Auswahl und Ansicht: reine Anzeige, auch für Lesende
registerActions({
  'op-mode': (el) => {
    app.ui.opMode = el.dataset.v
    renderNow()
  },
  'op-obj': (el) => {
    app.ui.opObj = el.value
    renderNow()
  },
  'op-emp': (el) => {
    app.ui.opEmp = el.value
    renderNow()
  },
  'op-goto': (el) => {
    app.ui.opMode = 'objekt'
    app.ui.opObj = el.dataset.obj
    if (app.ui.view !== 'objektplanung') app.ui.view = 'objektplanung'
    renderNow()
    window.scrollTo?.({ top: 0 })
  },
})

// feste Person (Stammkraft): Recht auf die Stammdaten wie bei „Zuweisung“
registerActions(
  {
    'op-regular': (el) => {
      const task = app.data.tasks.find((t) => t.id === el.dataset.task)
      if (!task) return
      const before = task.regulars || []
      const next = withRegularAt(task, Number(el.dataset.i), el.value)
      if (next.join() === before.join()) return
      recordUndo('Feste Person geändert')
      const added = next.find((id) => !before.includes(id))
      task.regulars = next.filter((id) => before.includes(id))
      if (added) assignRegular(task.id, added, { quiet: true })
      task.regulars = next
      persist()
      renderNow()
      toast(el.value ? `${empName(el.value)} ist jetzt fest für „${task.label}“. Mit „Wochenpläne erstellen“ übernehmen.` : `„${task.label}“ hat dort keine feste Person mehr.`)
    },
    'op-take': (el) => {
      if (!el.value) return
      recordUndo('Einsatzzeit dazugenommen')
      const task = assignRegular(el.value, el.dataset.emp, { quiet: true })
      persist()
      renderNow()
      if (task) toast(`${empName(el.dataset.emp)} übernimmt „${task.label}“ fest.`)
    },
    'op-drop': (el) => {
      const task = app.data.tasks.find((t) => t.id === el.dataset.task)
      if (!task) return
      recordUndo('Einsatzzeit abgegeben')
      task.regulars = (task.regulars || []).filter((id) => id !== el.dataset.emp)
      persist()
      renderNow()
      toast(`„${task.label}“ ist wieder frei. Bereits eingeteilte Wochen bleiben, bis du sie neu erstellst.`)
    },
  },
  { edit: 'verwaltung' },
)

// diese Woche: einen Einsatz tauschen, Wochenpläne erstellen
registerActions(
  {
    'op-week': (el) => {
      const { key, cur } = el.dataset
      const next = el.value
      if (next === cur) return
      const inst = app.cur.state.instByKey.get(key)
      const what = `${app.cur.ctx.objectsById.get(inst?.objectId)?.short || ''} ${inst ? `${formatDate(inst.date)} ${inst.startTime}` : ''}`.trim()
      mutateAssignments(
        (s) => {
          if (cur) s.unassign(cur, key)
          if (next) s.assign(next, key, true)
        },
        { date: inst?.origDate || app.ui.monday, text: next ? (cur ? `${what}: ${empName(cur)} → ${empName(next)}` : `${empName(next)} eingeteilt: ${what}`) : `${empName(cur)} entfernt: ${what}` },
      )
      toast(next ? (cur ? `${empName(next)} übernimmt diesen Einsatz von ${empName(cur)}.` : `${empName(next)} eingeteilt.`) : 'Einsatz ist wieder offen.')
    },
    'op-make': () => {
      const n = Number(document.getElementById('op-weeks')?.value) || 4
      app.ui.opWeeks = n
      return makeWeeks(n)
    },
  },
  { edit: 'planung' },
)
