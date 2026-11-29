// Automatisierungen (Cleo KI → Automatisierungen, Kürzel aut-): Wenn-Dann-Regeln anlegen (auch aus Vorlagen), Fälle, die auf
// Freigabe warten, freigeben oder verwerfen, Verlauf. Ausgeführt wird beim Berechnen von „Zu erledigen“ (beim Start und
// danach regelmäßig) im Gerät der angemeldeten Person: Aufgaben ohne Freigabe legt die App selbst an (einmal je Fall, feste
// Kennung), Hinweise und Freigaben stehen in „Zu erledigen“. Jede Person sieht nur Regeln zu Bereichen, die sie sehen darf.
// Rechenkern: core/automationen.js; Aufgaben: core/aufgaben.js. Gespeichert in assistenz/entscheidungen.json → automations.

import { autoTasks, evaluate, logEntry, newRule, notices, paramOf, pendingApproval, pruneLog, ruleProblem, ruleText, taskFields, TEMPLATES, TRIGGERS, THEN_LABELS, webhookData, webhooksDue } from '../../core/automationen.js'
import { createTask } from '../../core/aufgaben.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { geraeteRows } from '../../core/geraete.js'
import { customerName, openItems, settingsOf } from '../../core/invoicing.js'
import { payables } from '../../core/purchase.js'
import { dueList } from '../../core/trainings.js'
import { contractReminders } from '../../core/vertraege.js'
import { app, canEdit, closeModal, confirmStep, ensureAction, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { invalidateTodo, refreshBell, registerTodo } from '../modals/todo.js'
import { dienste, diensteVerfuegbar } from '../dienste.js'
import { esc, ICON, modalFrame, options, uid, val } from '../shared.js'
import { kpiHooks, rentAvailable } from './lazy.js'

const sees = (m) => !app.access || app.access.sees(m)
const by = () => app.user?.name || 'Browser'
const store = () => {
  const a = (app.data.assistenz ||= { decided: {} })
  a.automations ||= { rules: [], log: [] }
  a.automations.rules ||= []
  a.automations.log ||= []
  return a.automations
}
const canWrite = () => !app.readOnly && (!app.service?.rights || app.service.rights.write('assistenz/entscheidungen.json'))
const canTasks = () => !app.readOnly && canEdit('aufgaben')
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || ''
const empName = (id) => (app.data.employees || []).find((e) => e.id === id)?.name || ''
const visibleRules = () => store().rules.filter((r) => !TRIGGERS[r.trigger] || sees(TRIGGERS[r.trigger].module))
const hash = (s) => {
  let h = 0x811c9dc5
  for (let i = 0; i < s.length; i++) h = Math.imul(h ^ s.charCodeAt(i), 0x01000193) >>> 0
  return h.toString(36)
}

/** Daten für die Auslöser – nur Bereiche, die die Person sehen darf. */
export function automationCtx(today = todayISO()) {
  const ctx = {}
  const fak = app.data.fakturierung
  if (sees('fakturierung') && fak) {
    ctx.invoices = openItems(fak.documents || [], today, settingsOf(fak)).map((x) => ({ id: x.doc.id, number: x.doc.number, customer: x.doc.recipient?.name || customerName((fak.customers || []).find((c) => c.id === x.doc.customerId) || {}), overdueDays: x.overdueDays, open: x.open, level: x.level }))
    ctx.contracts = contractReminders(fak, today, { remindDays: 365 })
  }
  if (sees('planung')) ctx.absences = (app.data.absences || []).filter((a) => !a.limited).map((a) => ({ id: a.id, name: empName(a.employeeId), type: a.type, from: a.from, to: a.to || a.from }))
  if (sees('reklamationen')) ctx.complaints = (app.data.reklamationen?.items || []).map((c) => ({ id: c.id, status: c.status, measure: c.measure, date: String(c.received || c.date || '').slice(0, 10), kind: c.kind, text: c.text, object: objName(c.objectId) }))
  if (sees('geraete') && app.data.geraete) ctx.devices = geraeteRows({ doc: app.data.geraete, today }).filter((r) => r.state !== 'aus' && r.next).map((r) => ({ id: r.item.id, name: [r.item.no, r.item.name].filter(Boolean).join(' '), next: r.next, location: r.location?.label || '' }))
  if (sees('unterweisungen') && app.data.unterweisungen) ctx.trainings = dueList({ doc: app.data.unterweisungen, employees: (app.data.employees || []).filter((e) => !e.exitDate || e.exitDate >= today), today, warnDays: 180 }).map((d) => ({ empId: d.emp.id, typeId: d.type.id, name: d.emp.name, type: d.type.name, state: d.state, until: d.until }))
  if (sees('einkauf') && app.data.einkauf) ctx.payables = payables(app.data.einkauf.invoices || [], today).map((x) => ({ id: x.inv.id, supplier: x.inv.supplier?.name || '', number: x.inv.number || x.inv.no || '', amount: x.skonto ? x.skonto.payable : x.open, deadline: x.deadline, skonto: !!x.skonto }))
  if (rentAvailable() && kpiHooks.liquiditaet) {
    const l = kpiHooks.liquiditaet({ today, delayExtra: 0 })
    if (l.start.own) ctx.liquidity = { firstBelow: l.firstBelow, minBalance: l.settings.minBalance }
  }
  return ctx
}

const hitsNow = (today = todayISO()) => evaluate(visibleRules(), automationCtx(today), { today, log: store().log, sees })

/**
 * Regeln ausführen: Aufgaben ohne Freigabe anlegen (feste Kennung je Fall; gibt es sie schon, nur vermerken). Liefert die
 * Treffer (für „Zu erledigen“ und die Ansicht).
 */
export function runAutomations(today = todayISO()) {
  const hits = hitsNow(today)
  const todo = autoTasks(hits)
  if (todo.length && canWrite() && canTasks() && app.data.aufgaben) {
    const items = (app.data.aufgaben.items ||= [])
    const a = store()
    let created = 0
    for (const h of todo) {
      const id = `aut${hash(h.id)}`
      if (!items.some((t) => t.id === id)) {
        items.push(createTask(taskFields(h.rule, h.item, { today }), { by: `Automatisierung (${by()})`, newId: () => id }))
        created++
      }
      a.log = logEntry(a.log, h, 'angelegt', { by: by(), taskId: id })
      h.state = 'angelegt'
    }
    a.log = pruneLog(a.log, new Set(hits.map((h) => h.id)))
    persist()
    if (created) toast(`${created} ${created === 1 ? 'Aufgabe' : 'Aufgaben'} aus Automatisierungen angelegt.`)
  }
  const hooks = webhooksDue(hits)
  if (hooks.length) sendHooks(hooks)
  return hits
}

// Webhooks über dienste.php; fehlgeschlagene frühestens nach 15 Minuten wieder (nicht bei jedem Berechnen)
const TRIED = new Map()
const RETRY_MS = 15 * 60e3
async function sendHooks(hooks) {
  if (!canWrite() || !diensteVerfuegbar()) return
  const now = Date.now()
  const due = hooks.filter((h) => !(now - (TRIED.get(h.id) || 0) < RETRY_MS))
  if (!due.length) return
  for (const h of due) TRIED.set(h.id, now)
  let sent = 0
  for (const h of due) {
    try {
      const r = await dienste('webhook-senden', { ereignis: h.rule.trigger, daten: { ...webhookData(h), ...(app.mandant ? { mandant: app.mandant.name } : {}) } })
      if (!r.ziele || r.gesendet > 0) {
        const a = store()
        a.log = logEntry(a.log, h, r.ziele ? 'gesendet' : 'kein-ziel', { by: by() })
        h.state = r.ziele ? 'gesendet' : 'kein-ziel'
        if (r.ziele) sent++
      }
    } catch {
      /* bleibt offen, nächster Versuch nach RETRY_MS */
    }
  }
  if (due.some((h) => ['gesendet', 'kein-ziel'].includes(h.state))) {
    persist()
    invalidateTodo()
    if (app.ui.view === 'automationen') renderNow()
  }
  if (sent) toast(`${sent} ${sent === 1 ? 'Webhook' : 'Webhooks'} aus Automatisierungen gesendet.`)
}

// ---------------------------------------------------------------- „Zu erledigen“

registerTodo({
  id: 'automationen',
  module: null,
  title: 'Automatisierungen',
  compute: (today) => {
    if (!visibleRules().some((r) => r.active)) return []
    const hits = runAutomations(today)
    return [...pendingApproval(hits).map((h) => ({ ...h, id: `aut:${h.id}`, hitId: h.id, wait: true })), ...notices(hits).map((h) => ({ ...h, id: `aut:${h.id}`, hitId: h.id, wait: false }))]
  },
  render: (items) =>
    items
      .map((h) => `<div class="todo-item"><span class="flag ${h.wait ? 'warning' : 'info'}">${h.wait ? '?' : '!'}</span><div class="todo-text"><strong>${esc(h.item.title)}</strong><br><span class="muted">${esc(h.rule.name)}${h.item.text ? ` · ${esc(h.item.text)}` : ''}${h.wait ? ` · wartet auf Freigabe (${esc(THEN_LABELS[h.rule.then])})` : ''}</span></div>
        ${h.wait ? `<button class="btn small primary" data-action="aut-approve" data-id="${esc(h.hitId)}">Freigeben</button><button class="btn small ghost" data-action="aut-reject" data-id="${esc(h.hitId)}">Verwerfen</button>` : `<button class="btn small" data-action="aut-open" data-id="${esc(h.hitId)}">${esc(h.item.ref?.label || 'Öffnen')}</button><button class="btn small ghost" data-action="aut-done" data-id="${esc(h.hitId)}">Erledigt</button>`}</div>`)
      .join(''),
})

// ---------------------------------------------------------------- Ansicht

function autView() {
  const rules = visibleRules()
  const ed = canWrite()
  const hits = hitsNow()
  const pending = pendingApproval(hits)
  const shown = notices(hits)
  const count = (r) => hits.filter((h) => h.rule.id === r.id && !['verworfen', 'erledigt'].includes(h.state)).length
  const ruleRows = rules
    .map((r) => {
      const ask = app.ui.confirm === `aut-del:${r.id}`
      return `<tr class="${r.active ? '' : 'muted'}"><td><strong>${esc(r.name)}</strong>${r.active ? '' : ' <span class="pill">aus</span>'}<br><span class="muted">${esc(ruleText(r))}</span></td><td class="num">${count(r)}</td>
        <td class="actions-cell">${ed ? `<button class="btn small" data-action="aut-edit" data-id="${esc(r.id)}">Bearbeiten</button> <button class="btn small ghost" data-action="aut-toggle" data-id="${esc(r.id)}">${r.active ? 'Ausschalten' : 'Einschalten'}</button> <button class="btn small ghost" data-action="aut-del" data-id="${esc(r.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</td></tr>`
    })
    .join('')
  const caseRow = (h, wait) => `<li class="aut-case"><div class="aut-text"><strong>${esc(h.item.title)}</strong><span class="muted">${esc(h.rule.name)}${h.item.text ? ` · ${esc(h.item.text)}` : ''}</span></div><div class="actions">${wait && ed ? `<button class="btn small primary" data-action="aut-approve" data-id="${esc(h.id)}">Freigeben</button><button class="btn small ghost" data-action="aut-reject" data-id="${esc(h.id)}">Verwerfen</button>` : ''}${!wait ? `<button class="btn small" data-action="aut-open" data-id="${esc(h.id)}">${esc(h.item.ref?.label || 'Öffnen')}</button>${ed ? `<button class="btn small ghost" data-action="aut-done" data-id="${esc(h.id)}">Erledigt</button>` : ''}` : ''}</div></li>`
  const log = store()
    .log.filter((e) => rules.some((r) => r.id === e.ruleId))
    .sort((a, b) => String(b.at).localeCompare(String(a.at)))
    .slice(0, 15)
  const STATE = { angelegt: 'Aufgabe angelegt', freigegeben: 'freigegeben', verworfen: 'verworfen', erledigt: 'erledigt', gesendet: 'Webhook gesendet', 'kein-ziel': 'kein Webhook-Ziel eingerichtet' }
  return `<div class="section-head"><div><h2>Automatisierungen</h2>
      <p>Wenn-Dann-Regeln ohne Programmieren: Wenn etwas eintritt (z. B. eine Rechnung 14 Tage überfällig ist), legt die App eine Aufgabe an, zeigt einen Hinweis oder meldet den Fall per Webhook an Power Automate o. Ä. – sofort oder erst nach deiner Freigabe. An Kunden geschickt oder gebucht wird nie etwas von selbst.</p></div>
      <div class="actions">${ed ? `<button class="btn primary" data-action="aut-edit">${ICON.plus} Neue Regel</button>` : ''}</div></div>
    ${pending.length ? `<h3>Wartet auf Freigabe (${pending.length})</h3><ul class="aut-cases">${pending.map((h) => caseRow(h, true)).join('')}</ul>` : ''}
    ${shown.length ? `<h3>Hinweise (${shown.length})</h3><ul class="aut-cases">${shown.map((h) => caseRow(h, false)).join('')}</ul>` : ''}
    <h3>Regeln</h3>
    ${ruleRows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Regel</th><th class="num">Fälle jetzt</th><th></th></tr></thead><tbody>${ruleRows}</tbody></table></div>` : '<p class="empty">Noch keine Regel. Mit einer Vorlage starten:</p>'}
    ${ed ? `<div class="aut-templates">${TEMPLATES.filter((t) => sees(TRIGGERS[t.trigger].module)).map((t) => `<button class="btn small" data-action="aut-template" data-i="${TEMPLATES.indexOf(t)}">${ICON.plus} ${esc(t.name)}</button>`).join('')}</div>` : ''}
    ${log.length ? `<details class="aut-log"><summary>Zuletzt (${log.length})</summary><ul>${log.map((e) => `<li>${esc(formatDate(String(e.at).slice(0, 10), { year: true }))} · ${esc(STATE[e.state] || e.state)} · ${esc(e.title || e.key)}${e.by ? ` · ${esc(e.by)}` : ''}</li>`).join('')}</ul></details>` : ''}
    ${hookSection()}
    <p class="note">Aufgaben stehen unter „Aufgaben“, Hinweise und Freigaben auch in „Zu erledigen“. Ausgeführt wird, wenn jemand mit den Rechten des Bereichs die App offen hat.</p>`
}

// ---------------------------------------------------------------- Webhook-Ziele (nur Vollzugriff, dienste.php)

const H = { data: null, loading: false, error: '', secret: '' }
const fullAccess = () => !app.access || !!app.access.all
async function loadHooks() {
  H.loading = true
  H.error = ''
  try {
    H.data = await dienste('webhooks')
    H.data.ziele ||= []
    H.data.log ||= []
  } catch (err) {
    H.error = err.message || 'Fehler'
  }
  H.loading = false
  if (app.ui.view === 'automationen') renderNow()
}
const eventLabel = (e) => TRIGGERS[e]?.label || (e === 'test' ? 'Test' : e)

function hookSection() {
  if (!fullAccess()) return ''
  const head = '<h3>Webhooks</h3>'
  if (!diensteVerfuegbar()) return `${head}<p class="note">Mit „Dann: Webhook senden“ gehen Fälle an Power Automate, Make, Zapier o. Ä. Das geht im Betrieb mit SharePoint über den Webspace (dienste.php); die Adressen liegen nur dort.</p>`
  if (!H.data && !H.loading && !H.error) loadHooks()
  if (H.loading && !H.data) return `${head}<p class="muted" role="status">Lädt …</p>`
  if (H.error) return `${head}<div class="banner warn-banner" role="alert"><p>${esc(H.error)}</p></div><div class="actions"><button class="btn small" data-action="aut-hook-reload">${ICON.refresh} Neu laden</button></div>`
  const d = H.data || { ziele: [], log: [] }
  const secret = H.secret ? `<div class="banner aut-secret" role="status"><p><strong>Geheimnis für die Signatur – nur jetzt sichtbar:</strong> <code>${esc(H.secret)}</code></p><p class="muted">Beim Empfänger hinterlegen: Jeder Webhook trägt im Kopf X-Cleanos-Signatur „sha256=“ und den HMAC-SHA256 des Inhalts mit diesem Geheimnis.</p><div class="actions"><button class="btn small" data-action="aut-hook-copy">${ICON.copy} Kopieren</button><button class="btn small ghost" data-action="aut-hook-hide">Ausblenden</button></div></div>` : ''
  const rows = d.ziele
    .map((z) => `<tr class="${z.aktiv ? '' : 'muted'}"><td><strong>${esc(z.name)}</strong>${z.aktiv ? '' : ' <span class="pill">aus</span>'}<br><span class="muted">${esc(z.url)} · ${z.ereignisse.length ? esc(z.ereignisse.map(eventLabel).join(', ')) : 'alle Ereignisse'}</span></td>
      <td class="actions-cell"><button class="btn small" data-action="aut-hook-test" data-id="${esc(z.id)}">Test senden</button> <button class="btn small" data-action="aut-hook-edit" data-id="${esc(z.id)}">Bearbeiten</button> <button class="btn small ghost" data-action="aut-hook-del" data-id="${esc(z.id)}">${app.ui.confirm === `aut-hook-del:${z.id}` ? 'Wirklich entfernen?' : 'Entfernen'}</button></td></tr>`)
    .join('')
  const log = (d.log || []).slice(0, 10)
  return `${head}${secret}${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Ziel</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="empty">Noch kein Ziel. Ein Ziel ist die Adresse eines Ablaufs in Power Automate („Beim Empfang einer HTTP-Anforderung“), Make oder Zapier.</p>'}
    <div class="actions"><button class="btn small" data-action="aut-hook-edit">${ICON.plus} Ziel hinzufügen</button>${d.ziele.length ? `<button class="btn small ghost" data-action="aut-hook-secret">${app.ui.confirm === 'aut-hook-secret' ? 'Wirklich? Empfänger brauchen dann das neue' : 'Neues Geheimnis'}</button>` : ''}${d.geheimnisEnde ? ` <span class="muted">Geheimnis endet auf …${esc(d.geheimnisEnde)}</span>` : ''}</div>
    ${log.length ? `<details class="aut-log"><summary>Zuletzt gesendet (${log.length})</summary><ul>${log.map((e) => `<li>${esc(new Date(e.at).toLocaleString('de-AT'))} · ${esc(e.ziel)} · ${esc(eventLabel(e.ereignis))} · ${e.ok ? 'angekommen' : `<strong>${esc(e.fehler || 'Fehler')}</strong>`}</li>`).join('')}</ul></details>` : ''}`
}

function hookModal(c, m) {
  const z = m.draft
  const events = Object.entries(TRIGGERS).map(([k, t]) => `<label class="check"><input type="checkbox" name="aut-hook-ev" value="${esc(k)}" ${z.ereignisse.includes(k) ? 'checked' : ''}><span>${esc(t.label)}</span></label>`).join('')
  return modalFrame({
    title: z.id ? 'Webhook-Ziel bearbeiten' : 'Webhook-Ziel hinzufügen',
    body: `<div class="form-grid">
        <label class="field wide"><span>Name</span><input type="text" id="aut-hook-name" maxlength="60" value="${esc(z.name)}" placeholder="z. B. Power Automate Büro"></label>
        <label class="field wide"><span>Adresse (https://…)</span><input type="url" id="aut-hook-url" maxlength="1000" value="" placeholder="${z.id ? 'leer lassen = Adresse bleibt' : 'https://…'}" autocomplete="off"></label>
        <fieldset class="field wide"><legend>Ereignisse (keines gewählt = alle)</legend><div class="aut-hook-events">${events}</div></fieldset>
        <label class="check wide"><input type="checkbox" id="aut-hook-active" ${z.aktiv !== false ? 'checked' : ''}><span>Ziel ist eingeschaltet</span></label>
      </div>
      <p class="note">Die Adresse wird nur am Webspace gespeichert (nicht in SharePoint) und danach nur gekürzt angezeigt. Gesendet werden Regel, Auslöser und der Fall (Titel, Text, Bereich) – keine weiteren Daten. Mit dem Empfänger einen Auftragsverarbeitungsvertrag abschließen, wenn Namen in den Fällen stehen.</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="aut-hook-save">Speichern</button></div>`,
  })
}
registerModal('aut-hook', hookModal)

async function saveHooks(ziele, extra = {}) {
  const r = await dienste('webhooks-einrichten', { ziele, ...extra })
  if (r.geheimnis) H.secret = r.geheimnis
  H.data = r
  return r
}
const current = () => (H.data?.ziele || []).map((z) => ({ id: z.id, name: z.name, ereignisse: z.ereignisse, aktiv: z.aktiv }))

registerView({
  id: 'automationen',
  order: 151,
  label: 'Automatisierungen',
  group: 'stamm',
  section: 'ki',
  module: '*',
  noWeek: true,
  available: () => !app.access || app.access.all || ['fakturierung', 'planung', 'reklamationen', 'geraete', 'unterweisungen', 'einkauf'].some((m) => app.access.sees(m)),
  icon: '<path d="M13 3 5 13.5h6L10 21l9-11h-6z"/>',
  text: 'Wenn-Dann-Regeln: Aufgabe, Hinweis oder Webhook, auf Wunsch nach Freigabe',
  render: autView,
})

// ---------------------------------------------------------------- Regel bearbeiten

function editModal(c, m) {
  const d = (m.draft ||= m.id ? { ...store().rules.find((r) => r.id === m.id) } : newRule(m.template || { trigger: 'rechnung_ueberfaellig', then: 'aufgabe' }, { id: uid('aut'), by: by() }))
  const t = TRIGGERS[d.trigger]
  const triggers = Object.entries(TRIGGERS).filter(([, x]) => sees(x.module)).map(([k, x]) => [k, x.label])
  const people = [...new Map((app.data.employees || []).filter((e) => e.email && !e.exitDate).map((e) => [e.email.toLowerCase(), e.name]))].sort((a, b) => a[1].localeCompare(b[1], 'de'))
  return modalFrame({
    title: m.id ? 'Regel bearbeiten' : 'Neue Regel',
    body: `<div class="form-grid">
        <label class="field wide"><span>Name</span><input type="text" id="aut-name" maxlength="80" value="${esc(d.name || '')}" placeholder="z. B. Zahlungserinnerung vorbereiten"></label>
        <label class="field wide"><span>Wenn</span><select id="aut-trigger" data-change="aut-redraw">${options(triggers, d.trigger)}</select></label>
        ${t ? `<label class="field"><span>${esc(t.param.label.replace('…', 'x'))}</span><input type="number" id="aut-param" min="${t.param.min}" max="${t.param.max}" value="${esc(String(paramOf(d)))}"></label>` : ''}
        <label class="field"><span>Dann</span><select id="aut-then" data-change="aut-redraw">${options(Object.entries(THEN_LABELS), d.then)}</select></label>
        ${d.then === 'aufgabe' ? `<label class="field"><span>Zuständig</span><select id="aut-assignee">${options([['', '– niemand –'], ...people], d.assignee?.email || '')}</select></label><label class="field"><span>Fällig in Tagen</span><input type="number" id="aut-due" min="0" max="60" value="${esc(String(d.dueDays ?? 0))}"></label><label class="field"><span>Dringlichkeit</span><select id="aut-prio">${options([['normal', 'normal'], ['hoch', 'dringend']], d.priority || 'normal')}</select></label>` : ''}
        <label class="check wide"><input type="checkbox" id="aut-approval" ${d.approval ? 'checked' : ''}><span>Erst nach Freigabe (jeder Fall wartet in „Zu erledigen“ auf „Freigeben“)</span></label>
        <label class="check wide"><input type="checkbox" id="aut-active" ${d.active !== false ? 'checked' : ''}><span>Regel ist eingeschaltet</span></label>
      </div>
      <p class="note" id="aut-sentence">${esc(ruleText({ ...d, param: paramOf(d) }))}</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="aut-save">Speichern</button></div>`,
  })
}
registerModal('aut-edit', editModal)

function readDraft(m) {
  const d = m.draft
  if (!document.getElementById('aut-name')) return d
  const email = document.getElementById('aut-assignee') ? val('aut-assignee') : d.assignee?.email || ''
  const person = (app.data.employees || []).find((e) => (e.email || '').toLowerCase() === email)
  Object.assign(d, {
    name: val('aut-name').trim(),
    trigger: val('aut-trigger'),
    param: document.getElementById('aut-param') ? Number(val('aut-param')) : d.param,
    then: val('aut-then'),
    approval: document.getElementById('aut-approval').checked,
    active: document.getElementById('aut-active').checked,
    ...(document.getElementById('aut-due') ? { dueDays: Number(val('aut-due')) || 0, priority: val('aut-prio') } : {}),
    assignee: email ? { name: person?.name || email, email } : null,
  })
  return d
}

const hitOf = (id) => hitsNow().find((h) => h.id === id)
const NO = 'Ändern nur mit Schreibrecht in einem Bereich der digitalen Mitarbeiter.'

async function openTarget(ref) {
  if (!ref) return
  if (ref.action) {
    const action = await ensureAction(ref.action)
    if (action) return action({ dataset: ref.data || {} })
  }
  app.ui.modal = null
  app.ui.view = ref.view
  renderNow()
}

registerActions({
  'aut-edit': (el) => {
    if (!canWrite()) return toast(NO)
    openModal({ type: 'aut-edit', id: el?.dataset?.id || '' })
  },
  'aut-template': (el) => {
    if (!canWrite()) return toast(NO)
    const t = TEMPLATES[Number(el.dataset.i)]
    if (t) openModal({ type: 'aut-edit', template: t })
  },
  'aut-redraw': () => {
    const m = app.ui.modal
    if (m?.type !== 'aut-edit') return
    const before = m.draft.trigger
    readDraft(m)
    if (m.draft.trigger !== before) m.draft.param = TRIGGERS[m.draft.trigger]?.param.default ?? 0
    renderModal()
  },
  'aut-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'aut-edit' || !canWrite()) return toast(NO)
    const d = readDraft(m)
    const problem = ruleProblem(d)
    if (problem) return toast(problem)
    if (d.then === 'aufgabe' && !canTasks()) return toast('Aufgaben anlegen darf nur, wer den Bereich „Aufgaben“ bearbeitet. Bitte „Hinweis“ wählen.')
    const a = store()
    const i = a.rules.findIndex((r) => r.id === d.id)
    const saved = { ...d, updatedAt: new Date().toISOString(), updatedBy: by() }
    if (i >= 0) a.rules[i] = saved
    else a.rules.push(saved)
    persist()
    closeModal()
    invalidateTodo()
    refreshBell()
    toast(`Regel „${d.name}“ gespeichert.`)
    renderNow()
  },
  'aut-toggle': (el) => {
    if (!canWrite()) return toast(NO)
    const r = store().rules.find((x) => x.id === el.dataset.id)
    if (!r) return
    r.active = !r.active
    persist()
    invalidateTodo()
    refreshBell()
    renderNow()
  },
  'aut-del': (el) => {
    if (!canWrite()) return toast(NO)
    if (!confirmStep(`aut-del:${el.dataset.id}`)) return
    const a = store()
    a.rules = a.rules.filter((r) => r.id !== el.dataset.id)
    a.log = a.log.filter((e) => e.ruleId !== el.dataset.id)
    persist()
    invalidateTodo()
    refreshBell()
    toast('Regel gelöscht.')
    renderNow()
  },
  'aut-approve': (el) => {
    if (!canWrite()) return toast(NO)
    const h = hitOf(el.dataset.id)
    if (!h) return toast('Diesen Fall gibt es nicht mehr.')
    const a = store()
    if (h.rule.then === 'aufgabe') {
      if (!canTasks()) return toast('Aufgaben anlegen darf nur, wer den Bereich „Aufgaben“ bearbeitet.')
      const id = `aut${hash(h.id)}`
      const items = (app.data.aufgaben.items ||= [])
      if (!items.some((t) => t.id === id)) items.push(createTask(taskFields(h.rule, h.item, { today: todayISO() }), { by: by(), newId: () => id }))
      a.log = logEntry(a.log, h, 'angelegt', { by: by(), taskId: id })
      toast(`Freigegeben: Aufgabe „${h.item.title}“ angelegt.`)
    } else {
      a.log = logEntry(a.log, h, 'freigegeben', { by: by() })
      if (h.rule.then === 'webhook') {
        h.state = 'freigegeben'
        sendHooks([h])
        toast('Freigegeben: Der Webhook wird gesendet.')
      } else toast('Freigegeben: Der Hinweis steht in „Zu erledigen“.')
    }
    persist()
    invalidateTodo()
    refreshBell()
    if (app.ui.modal?.type === 'todo') renderModal()
    renderNow()
  },
  'aut-reject': (el) => {
    if (!canWrite()) return toast(NO)
    const h = hitOf(el.dataset.id)
    if (!h) return
    const a = store()
    a.log = logEntry(a.log, h, 'verworfen', { by: by() })
    persist()
    invalidateTodo()
    refreshBell()
    toast('Verworfen. Dieser Fall kommt nicht wieder.')
    if (app.ui.modal?.type === 'todo') renderModal()
    renderNow()
  },
  'aut-done': (el) => {
    if (!canWrite()) return toast(NO)
    const h = hitOf(el.dataset.id)
    if (!h) return
    const a = store()
    a.log = logEntry(a.log, h, 'erledigt', { by: by() })
    persist()
    invalidateTodo()
    refreshBell()
    if (app.ui.modal?.type === 'todo') renderModal()
    renderNow()
  },
  'aut-open': (el) => {
    const h = hitOf(el.dataset.id)
    if (h) openTarget(h.item.ref)
  },
  'aut-hook-reload': () => {
    H.data = null
    H.error = ''
    loadHooks()
  },
  'aut-hook-edit': (el) => {
    if (!fullAccess()) return toast('Nur mit Vollzugriff.')
    const z = (H.data?.ziele || []).find((x) => x.id === el?.dataset?.id)
    openModal({ type: 'aut-hook', draft: z ? { ...z, ereignisse: [...z.ereignisse] } : { id: '', name: '', ereignisse: [], aktiv: true } })
  },
  'aut-hook-save': async () => {
    const m = app.ui.modal
    if (m?.type !== 'aut-hook') return
    const name = val('aut-hook-name').trim()
    const url = val('aut-hook-url').trim()
    if (!name) return toast('Bitte einen Namen angeben.')
    if (!m.draft.id && !url) return toast('Bitte die Adresse angeben.')
    if (url && !/^https:\/\//i.test(url)) return toast('Nur Adressen mit https:// sind erlaubt.')
    const ziel = { ...(m.draft.id ? { id: m.draft.id } : {}), name, ...(url ? { url } : {}), ereignisse: [...document.querySelectorAll('input[name="aut-hook-ev"]:checked')].map((x) => x.value), aktiv: document.getElementById('aut-hook-active').checked }
    const list = current().filter((z) => z.id !== m.draft.id)
    try {
      await saveHooks(m.draft.id ? current().map((z) => (z.id === m.draft.id ? ziel : z)) : [...list, ziel])
      closeModal()
      toast(`Ziel „${name}“ gespeichert.`)
    } catch (err) {
      toast(err.message)
    }
    renderNow()
  },
  'aut-hook-del': async (el) => {
    if (!confirmStep(`aut-hook-del:${el.dataset.id}`)) return
    try {
      await saveHooks(current().filter((z) => z.id !== el.dataset.id))
      toast('Ziel entfernt.')
    } catch (err) {
      toast(err.message)
    }
    renderNow()
  },
  'aut-hook-secret': async () => {
    if (!confirmStep('aut-hook-secret')) return
    try {
      await saveHooks(current(), { neuesGeheimnis: true })
      toast('Neues Geheimnis erstellt.')
    } catch (err) {
      toast(err.message)
    }
    renderNow()
  },
  'aut-hook-test': async (el) => {
    try {
      const r = await dienste('webhook-test', { id: el.dataset.id })
      toast(r.gesendet ? 'Test angekommen.' : `Test nicht angekommen: ${r.ergebnis?.[0]?.fehler || 'Fehler'}`)
      H.data = await dienste('webhooks')
    } catch (err) {
      toast(err.message)
    }
    renderNow()
  },
  'aut-hook-copy': async () => {
    try {
      await navigator.clipboard.writeText(H.secret)
      toast('Geheimnis kopiert.')
    } catch {
      toast('Kopieren nicht möglich.')
    }
  },
  'aut-hook-hide': () => {
    H.secret = ''
    renderNow()
  },
})
