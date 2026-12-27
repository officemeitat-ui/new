// Vertrieb → Empfehlungen (Kürzel rfl-) und Ausschreibungen (Kürzel aus-). Empfehlungen: wer hat wen empfohlen, Stand aus dem
// Vertriebsfall, Prämie fällig nach der Mindestlaufzeit, Gutschrift als Rechnungsentwurf vorbereiten. Ausschreibungen: Fristen,
// Prüfliste der Eignung, Angebotspreis, Ergebnis, Quote; Hinweise in „Zu erledigen“. Rechenkerne: core/empfehlungen.js,
// core/ausschreibungen.js. Gespeichert in vertrieb/vertrieb.json (referrals[], tenders[], settings.referral).

import { checklistState, DEADLINES, newTender, nextDeadline, setTenderStatus, STATUS as TSTATUS, tenderAlerts, tenderProblem, tenderStats } from '../../core/ausschreibungen.js'
import { todayISO } from '../../core/dates.js'
import { newWebReferrals, referralFromWeb, referralProblem, referralSettings, referralStats, rewardLine, rewardState, REWARD_KINDS, STATUS as RSTATUS, statusOf, webReferralStatus } from '../../core/empfehlungen.js'
import { suggestCustomers } from '../../core/customer-invoices.js'
import { customerName } from '../../core/invoicing.js'
import { createTask } from '../../core/aufgaben.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { invalidateTodo, refreshBell, registerTodo } from '../modals/todo.js'
import { portalCall, portalHooks, portalLinks, portalReady } from './customer-portal.js'
import { esc, euro, ICON, modalFrame, options, uid, val } from '../shared.js'

const MODULE = 'vertrieb'
const D = () => {
  const d = (app.data.vertrieb ||= { cases: [], settings: {} })
  d.referrals ||= []
  d.tenders ||= []
  d.settings ||= {}
  return d
}
const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const de = (iso) => (iso ? String(iso).slice(0, 10).split('-').reverse().join('.') : '')
const customers = () => (sees('fakturierung') ? app.data.fakturierung?.customers || [] : [])
const custName = (id) => customerName(customers().find((c) => c.id === id) || {}) || ''
const caseOf = (id) => (D().cases || []).find((c) => c.id === id) || null
const caseName = (c) => (c ? c.lead?.name || custName(c.customerId) || c.title || 'Fall' : '')
const refName = (r) => (r.referrerCustomerId ? custName(r.referrerCustomerId) || 'Kunde' : r.referrerName || '')
const NO_EDIT = 'Ändern nur mit Recht auf den Vertrieb.'
const num = (v) => Number(String(v ?? '').replace(/\s/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.')) || 0

// ---------------------------------------------------------------- Empfehlungen aus dem Kundenbereich (kunden.php)

const webSync = { at: 0, running: false }
/**
 * Neue Empfehlungen vom Webspace übernehmen (mit den Meldungen des Kundenbereichs, alle 3 Minuten; force: sofort), erst
 * speichern, dann am Webspace als übernommen melden (danach löscht er die Kontaktdaten), Stand jeder Empfehlung zurück.
 * Nur wer den Vertrieb bearbeitet und der Kundenbereich eingerichtet ist. Liefert die Zahl der neuen.
 */
export async function syncReferrals({ force = false } = {}) {
  if (!portalReady() || !editable() || !app.data.vertrieb || webSync.running || (!force && Date.now() - webSync.at < 180e3)) return 0
  webSync.running = true
  webSync.at = Date.now()
  try {
    const { empfehlungen = [] } = await portalCall('empfehlungen')
    const links = new Map(portalLinks().map((l) => [l.id, l]))
    const fresh = newWebReferrals(empfehlungen, D().referrals)
    for (const w of fresh) {
      const link = links.get(String(w.link))
      const customerId = link?.invoices?.customerIds?.[0] || (sees('fakturierung') ? suggestCustomers(app.data.fakturierung?.customers || [], link?.objectIds || [])[0]?.id : '') || ''
      D().referrals.push(referralFromWeb(w, { id: uid('emp'), customerId, today: todayISO(), by: 'Kundenbereich' }))
    }
    if (fresh.length) {
      persist()
      await app.service?.flush?.()
    }
    const mine = new Set(D().referrals.map((r) => r.webId).filter(Boolean))
    const uebernommen = empfehlungen.filter((w) => mine.has(String(w.id)) && !w.uebernommen).map((w) => String(w.id))
    const byId = new Map(empfehlungen.map((w) => [String(w.id), w]))
    const updates = webReferralStatus(D().referrals, caseOf).filter((u) => byId.has(u.id) && byId.get(u.id).status !== u.status)
    if (uebernommen.length || updates.length) await portalCall('empfehlung-status', { body: { uebernommen, updates } })
    if (fresh.length) {
      invalidateTodo()
      refreshBell()
      toast(fresh.length === 1 ? `Neue Empfehlung aus dem Kundenbereich: ${fresh[0].firma}.` : `${fresh.length} neue Empfehlungen aus dem Kundenbereich.`)
      if (app.ui.view === 'empfehlungen') renderNow()
    }
    return fresh.length
  } catch {
    return 0
  } finally {
    webSync.running = false
  }
}
portalHooks.empfehlungSync = syncReferrals
portalHooks.empfehlungText = () => referralSettings(D().settings.referral).text

// ---------------------------------------------------------------- Empfehlungen

function empView() {
  const today = todayISO()
  const s = referralSettings(D().settings.referral)
  const list = [...D().referrals].sort((a, b) => String(b.date).localeCompare(String(a.date)))
  const st = referralStats(list, { today, settings: s, caseOf, nameOf: refName })
  const ed = editable()
  const tile = (label, value, cls = '') => `<div class="stat ${cls}"><div class="label">${label}</div><div class="value">${value}</div></div>`
  const PILL = { neu: '', kontakt: 'warning', angebot: 'warning', gewonnen: 'ok', verloren: 'error' }
  const rows = list
    .map((r) => {
      const status = statusOf(r, caseOf)
      const rw = rewardState(r, { today, settings: s, caseOf })
      return `<tr><td><strong>${esc(refName(r))}</strong> <span class="muted">empfahl</span> <strong>${esc(r.leadName || caseName(caseOf(r.caseId)))}</strong><br><span class="muted">${esc(de(r.date))}${r.caseId ? ' · mit Vertriebsfall' : ''}${r.source === 'kundenbereich' ? ` · aus dem Kundenbereich${r.referrerPerson ? ` (${esc(r.referrerPerson)})` : ''}` : ''}</span></td>
        <td><span class="pill ${PILL[status]}">${esc(RSTATUS[status])}</span></td>
        <td>${rw.state === 'faellig' ? '<span class="pill warning">Prämie fällig</span>' : rw.state === 'wartet' ? `<span class="muted">Prämie ab ${esc(de(rw.dueAt))}</span>` : rw.state === 'erledigt' ? '<span class="pill ok">Prämie erledigt</span>' : ''}</td>
        <td class="actions-cell">${ed ? `<button class="btn small" data-action="rfl-edit" data-id="${esc(r.id)}">Bearbeiten</button>${rw.state === 'faellig' ? ` <button class="btn small primary" data-action="rfl-reward" data-id="${esc(r.id)}">Prämie</button>` : ''}` : ''}</td></tr>`
    })
    .join('')
  return `<div class="section-head"><div><h2>Kundenempfehlungen</h2><p>Wer hat uns wen empfohlen und was daraus wurde. Kommt ein Auftrag zustande, ist nach ${s.minMonths} Monaten die Prämie fällig (${esc(REWARD_KINDS[s.kind])}${s.kind === 'gutschrift' ? `, ${euro(s.amount)}` : ''}).</p></div>
      <div class="actions">${ed ? `<button class="btn" data-action="rfl-settings">Prämie einstellen</button><button class="btn primary" data-action="rfl-edit">${ICON.plus} Empfehlung</button>` : ''}</div></div>
    <div class="impact-stats tc-stats">${tile('Empfehlungen', String(st.count))}${tile('gewonnen', String(st.won), st.won ? 'ok' : '')}${tile('Quote', st.rate === null ? '–' : `${st.rate} %`)}${tile('Prämien fällig', String(st.due), st.due ? 'warn' : '')}</div>
    ${st.top.length ? `<p class="muted">Beste Empfehlende: ${st.top.map((t) => `${esc(t.name)} (${t.won} von ${t.count})`).join(' · ')}</p>` : ''}
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Empfehlung</th><th>Stand</th><th>Prämie</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="empty">Noch keine Empfehlung. Tipp: Zufriedene Kunden nach der Kundenumfrage ansprechen.</p>'}`
}

registerView({ id: 'empfehlungen', order: 72, label: 'Empfehlungen', group: 'auswertung', section: 'vertrieb', module: MODULE, noWeek: true, icon: '<circle cx="8" cy="8" r="3"/><circle cx="17" cy="15" r="3"/><path d="M10.5 9.5 14.5 13.5"/><path d="M3.5 20c.5-3 2.3-5 4.5-5"/>', text: 'Wer hat uns wen empfohlen, Prämien', render: empView })

function empModal(c, m) {
  const r = (m.draft ||= m.id ? structuredClone(D().referrals.find((x) => x.id === m.id)) : { id: uid('emp'), date: todayISO(), referrerCustomerId: '', referrerName: '', leadName: '', leadContact: '', caseId: '', status: 'neu', rewardStatus: 'offen', note: '' })
  const cases = (D().cases || []).map((x) => [x.id, `${x.no ? `${x.no} · ` : ''}${caseName(x)}`])
  const custs = customers().filter((x) => String(x.group || '').toLowerCase() !== 'interessent').map((x) => [x.id, customerName(x)]).sort((a, b) => a[1].localeCompare(b[1], 'de'))
  return modalFrame({
    title: m.id ? 'Empfehlung bearbeiten' : 'Empfehlung erfassen',
    body: `<div class="form-grid">
        <label class="field"><span>Datum</span><input type="date" id="rfl-date" value="${esc(r.date)}"></label>
        ${custs.length ? `<label class="field wide"><span>Empfohlen von (Kunde)</span><select id="rfl-cust">${options([['', '– anderer, unten eintragen –'], ...custs], r.referrerCustomerId)}</select></label>` : ''}
        <label class="field wide"><span>Empfohlen von (Name, wenn kein Kunde)</span><input type="text" id="rfl-refname" maxlength="80" value="${esc(r.referrerName || '')}"></label>
        <label class="field wide"><span>Empfohlener Interessent</span><input type="text" id="rfl-lead" maxlength="100" value="${esc(r.leadName || '')}" placeholder="Firma bzw. Name"></label>
        <label class="field wide"><span>Kontakt</span><input type="text" id="rfl-contact" maxlength="120" value="${esc(r.leadContact || '')}" placeholder="Telefon bzw. E-Mail"></label>
        <label class="field wide"><span>Vertriebsfall (Stand kommt von dort)</span><select id="rfl-case">${options([['', '– keiner –'], ...cases], r.caseId || '')}</select></label>
        <label class="field"><span>Stand (ohne Fall)</span><select id="rfl-status">${options(Object.entries(RSTATUS), r.status || 'neu')}</select></label>
        <label class="field"><span>Gewonnen am (ohne Fall)</span><input type="date" id="rfl-won" value="${esc(r.wonAt || '')}"></label>
        <label class="field wide"><span>Notiz</span><textarea id="rfl-note" rows="2">${esc(r.note || '')}</textarea></label>
      </div>`,
    foot: `<div class="actions">${m.id ? `<button class="btn danger" data-action="rfl-del" data-id="${esc(r.id)}">${app.ui.confirm === `rfl-del:${r.id}` ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div><div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="rfl-save">Speichern</button></div>`,
  })
}
registerModal('rfl-edit', empModal, { module: MODULE })

function empSettingsModal() {
  const s = referralSettings(D().settings.referral)
  return modalFrame({
    title: 'Prämie für Empfehlungen',
    body: `<div class="form-grid"><label class="field"><span>Art</span><select id="rfl-s-kind">${options(Object.entries(REWARD_KINDS), s.kind)}</select></label><label class="field"><span>Betrag (€ bzw. %)</span><input type="text" inputmode="decimal" id="rfl-s-amount" value="${esc(String(s.amount).replace('.', ','))}"></label><label class="field"><span>Fällig nach Monaten Laufzeit</span><input type="number" id="rfl-s-months" min="0" max="24" value="${s.minMonths}"></label>
      <label class="field wide"><span>Text für Kunden (z. B. im Newsletter oder auf der Rechnung)</span><textarea id="rfl-s-text" rows="2" maxlength="300">${esc(s.text)}</textarea></label></div>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="rfl-settings-save">Speichern</button></div>`,
  })
}
registerModal('rfl-settings', empSettingsModal, { module: MODULE })

// ---------------------------------------------------------------- Ausschreibungen

function ausView() {
  const today = todayISO()
  const ed = editable()
  const filter = app.ui.ausFilter || 'offen'
  const list = [...D().tenders].filter((t) => (filter === 'offen' ? ['neu', 'pruefung', 'teilnahme', 'abgegeben'].includes(t.status) : true)).sort((a, b) => String(nextDeadline(a, today)?.date || '9999').localeCompare(String(nextDeadline(b, today)?.date || '9999')) || String(b.at).localeCompare(String(a.at)))
  const st = tenderStats(D().tenders, today.slice(0, 4))
  const tile = (label, value, cls = '') => `<div class="stat ${cls}"><div class="label">${label}</div><div class="value">${value}</div></div>`
  const rows = list
    .map((t) => {
      const nd = nextDeadline(t, today)
      const cl = checklistState(t)
      return `<tr class="clickable" data-action="aus-edit" data-id="${esc(t.id)}"><td><strong>${esc(t.title)}</strong><br><span class="muted">${esc(t.authority)}${t.volume ? ` · ca. ${euro(num(t.volume))} im Jahr` : ''}</span></td><td><span class="pill ${t.status === 'zuschlag' ? 'ok' : t.status === 'absage' ? 'error' : 'warning'}">${esc(TSTATUS[t.status])}</span></td>
        <td>${nd ? `<span class="${nd.days <= 3 ? 'warn-text' : ''}">${esc(nd.label)} ${esc(de(nd.date))}</span><br><span class="muted">in ${nd.days} ${nd.days === 1 ? 'Tag' : 'Tagen'}</span>` : '–'}</td><td>${cl.total ? `${cl.done}/${cl.total}` : ''}</td></tr>`
    })
    .join('')
  return `<div class="section-head"><div><h2>Ausschreibungen</h2><p>Von der Bekanntmachung bis zum Zuschlag: Fristen, Teilnahme ja/nein, Prüfliste der Eignung, Angebotspreis und Ergebnis. Das Leistungsverzeichnis liest die Kalkulation („Ausschreibung lesen“).</p></div>
      <div class="actions">${ed ? `<button class="btn primary" data-action="aus-edit">${ICON.plus} Ausschreibung</button>` : ''}</div></div>
    <div class="impact-stats tc-stats">${tile('offen', String(st.open))}${tile(`abgegeben ${today.slice(0, 4)}`, String(st.submitted))}${tile('Zuschlag', String(st.won), st.won ? 'ok' : '')}${tile('Quote', st.rate === null ? '–' : `${st.rate} %`)}</div>
    <div class="filters">${[['offen', 'Offen'], ['alle', 'Alle']].map(([id, label]) => `<button class="filter" data-action="aus-filter" data-v="${id}" aria-pressed="${filter === id}">${label}</button>`).join('')}</div>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Ausschreibung</th><th>Stand</th><th>Nächste Frist</th><th>Prüfliste</th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="empty">Keine offene Ausschreibung.</p>'}`
}

registerView({ id: 'ausschreibungen', order: 73, label: 'Ausschreibungen', group: 'auswertung', section: 'vertrieb', module: MODULE, noWeek: true, icon: '<path d="M6 3.5h12v17H6z"/><path d="M9 7.5h6M9 11h6"/><path d="M9 15l2 2 4-4"/>', text: 'Fristen, Eignung, Angebot, Zuschlag', render: ausView })

function ausModal(c, m) {
  const t = (m.draft ||= m.id ? structuredClone(D().tenders.find((x) => x.id === m.id)) : newTender({}, { id: uid('aus'), by: by(), newId: () => uid('c') }))
  const ed = editable()
  const dis = ed ? '' : 'disabled'
  const cl = checklistState(t)
  return modalFrame({
    title: m.id ? t.title : 'Ausschreibung erfassen',
    wide: true,
    body: `<div class="form-grid">
        <label class="field wide"><span>Titel</span><input type="text" id="aus-title" maxlength="160" value="${esc(t.title)}" placeholder="z. B. Unterhaltsreinigung Amtsgebäude" ${dis}></label>
        <label class="field wide"><span>Auftraggeber</span><input type="text" id="aus-auth" maxlength="120" value="${esc(t.authority)}" ${dis}></label>
        <label class="field wide"><span>Link zur Ausschreibung</span><input type="url" id="aus-link" maxlength="300" value="${esc(t.link || '')}" placeholder="https://…" ${dis}></label>
        <label class="field"><span>Stand</span><select id="aus-status" ${dis}>${options(Object.entries(TSTATUS), t.status)}</select></label>
        ${DEADLINES.map(([k, label]) => `<label class="field"><span>${esc(label)}</span><input type="date" id="aus-${k}" value="${esc(String(t[k] || '').slice(0, 10))}" ${dis}></label>`).join('')}
        <label class="field"><span>Volumen (€ im Jahr, geschätzt)</span><input type="text" inputmode="decimal" id="aus-volume" value="${esc(String(t.volume || '').replace('.', ','))}" ${dis}></label>
        <label class="field"><span>Unser Angebot (€ im Jahr)</span><input type="text" inputmode="decimal" id="aus-price" value="${esc(String(t.price || '').replace('.', ','))}" ${dis}></label>
        <label class="field wide"><span>Ergebnis bzw. Grund</span><input type="text" id="aus-result" maxlength="200" value="${esc(t.result?.text || '')}" placeholder="z. B. Zuschlag an Mitbewerber, Preis 8 % unter unserem" ${dis}></label>
        <label class="field wide"><span>Notiz</span><textarea id="aus-note" rows="2" ${dis}>${esc(t.note || '')}</textarea></label>
      </div>
      <h3>Prüfliste (${cl.done} von ${cl.total})</h3>
      <ul class="fvt-picks aus-check">${(t.checklist || []).map((x) => `<li><label class="check"><input type="checkbox" name="aus-check" value="${esc(x.id)}" ${x.done ? 'checked' : ''} ${dis}><span>${esc(x.text)}</span></label></li>`).join('')}</ul>
      ${ed ? `<div class="filters"><input type="text" id="aus-check-new" maxlength="120" placeholder="Weiterer Punkt" aria-label="Weiterer Punkt der Prüfliste"><button type="button" class="btn small" data-action="aus-check-add">${ICON.plus} Punkt</button>${sees('kalkulation') || !app.access || app.access.all ? '<button type="button" class="btn small" data-action="aus-calc">Leistungsverzeichnis in der Kalkulation lesen</button>' : ''}</div>` : ''}`,
    foot: `<div class="actions">${ed && m.id ? `<button class="btn danger" data-action="aus-del" data-id="${esc(t.id)}">${app.ui.confirm === `aus-del:${t.id}` ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div><div class="actions">${ed ? '<button class="btn primary" data-action="aus-save">Speichern</button>' : '<button class="btn" data-action="close-modal">Schließen</button>'}</div>`,
  })
}
registerModal('aus-edit', ausModal, { module: MODULE })

function readTender(m) {
  const t = m.draft
  if (!document.getElementById('aus-title')) return t
  const checked = new Set([...document.querySelectorAll('input[name="aus-check"]:checked')].map((x) => x.value))
  Object.assign(t, { title: val('aus-title').trim(), authority: val('aus-auth').trim(), link: val('aus-link').trim(), volume: val('aus-volume').trim() ? num(val('aus-volume')) : '', price: val('aus-price').trim() ? num(val('aus-price')) : '', note: val('aus-note').trim(), result: val('aus-result').trim() ? { text: val('aus-result').trim() } : null, checklist: (t.checklist || []).map((x) => ({ ...x, done: checked.has(x.id) })) })
  for (const [k] of DEADLINES) t[k] = val(`aus-${k}`)
  setTenderStatus(t, val('aus-status'), todayISO())
  return t
}

// ---------------------------------------------------------------- Zu erledigen

registerTodo({
  id: 'ausschreibungen',
  module: MODULE,
  title: 'Ausschreibungen: Fristen',
  compute: (today) => tenderAlerts(D().tenders, today),
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag ${x.level === 'rot' ? 'error' : 'warning'}">!</span><div class="todo-text"><strong>${esc(x.text)}</strong></div><button class="btn small primary" data-action="aus-edit" data-id="${esc(x.tenderId)}">Öffnen</button></div>`).join(''),
})
registerTodo({
  id: 'empfehlungen',
  module: MODULE,
  title: 'Empfehlungen: Prämie fällig',
  compute: (today) => D().referrals.filter((r) => rewardState(r, { today, settings: D().settings.referral, caseOf }).state === 'faellig').map((r) => ({ id: `emp:${r.id}`, r })),
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag warning">€</span><div class="todo-text"><strong>Prämie für ${esc(refName(x.r))}</strong><br><span class="muted">Empfehlung: ${esc(x.r.leadName || caseName(caseOf(x.r.caseId)))}</span></div><button class="btn small primary" data-action="rfl-reward" data-id="${esc(x.r.id)}">Prämie</button></div>`).join(''),
})

// ---------------------------------------------------------------- Aktionen

registerActions({
  'rfl-edit': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'rfl-edit', id: el?.dataset?.id || '' })
  },
  'rfl-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'rfl-edit' || !editable()) return toast(NO_EDIT)
    const r = { ...m.draft, date: val('rfl-date'), referrerCustomerId: document.getElementById('rfl-cust') ? val('rfl-cust') : m.draft.referrerCustomerId, referrerName: val('rfl-refname').trim(), leadName: val('rfl-lead').trim(), leadContact: val('rfl-contact').trim(), caseId: val('rfl-case'), status: val('rfl-status'), wonAt: val('rfl-won'), note: val('rfl-note').trim() }
    const problem = referralProblem(r)
    if (problem) return toast(problem)
    const list = D().referrals
    const i = list.findIndex((x) => x.id === r.id)
    if (i >= 0) list[i] = { ...r, updatedAt: new Date().toISOString(), updatedBy: by() }
    else list.push({ ...r, at: new Date().toISOString(), by: by() })
    persist()
    closeModal()
    toast('Empfehlung gespeichert.')
    renderNow()
  },
  'rfl-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`rfl-del:${el.dataset.id}`, renderModal)) return
    D().referrals = D().referrals.filter((x) => x.id !== el.dataset.id)
    persist()
    closeModal()
    renderNow()
  },
  'rfl-settings': () => (editable() ? openModal({ type: 'rfl-settings' }) : toast(NO_EDIT)),
  'rfl-settings-save': () => {
    if (!editable()) return toast(NO_EDIT)
    D().settings.referral = referralSettings({ kind: val('rfl-s-kind'), amount: num(val('rfl-s-amount')), minMonths: Number(val('rfl-s-months')), text: val('rfl-s-text').trim() })
    persist()
    closeModal()
    toast('Prämie gespeichert.')
    renderNow()
  },
  // Prämie: als erledigt vermerken; bei einer Gutschrift eine Aufgabe für die Buchhaltung (auf die nächste Rechnung setzen)
  'rfl-reward': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const r = D().referrals.find((x) => x.id === el.dataset.id)
    if (!r) return
    const s = referralSettings(D().settings.referral)
    let task = false
    if (s.kind === 'gutschrift' && canEdit('aufgaben') && !app.readOnly) {
      const line = rewardLine(r, s, r.leadName)
      const items = (app.data.aufgaben ||= { schema: 1, items: [], settings: {} }).items
      const id = `emp-${r.id}`
      if (!items.some((x) => x.id === id)) items.push(createTask({ title: `Gutschrift ${euro(Math.abs(line.price))} für ${refName(r)} auf die nächste Rechnung`, note: `${line.text}. Empfehlung vom ${de(r.date)}.`, due: todayISO(), priority: 'normal' }, { by: by(), newId: () => id }))
      task = true
    }
    r.rewardStatus = 'erledigt'
    r.rewardDoneAt = todayISO()
    persist()
    toast(task ? `Aufgabe angelegt: Gutschrift für ${refName(r)} auf die nächste Rechnung.` : `Prämie für ${refName(r)} als erledigt vermerkt.`)
    renderNow()
  },
  'aus-filter': (el) => {
    app.ui.ausFilter = el.dataset.v
    renderNow()
  },
  'aus-edit': (el) => {
    if (!el?.dataset?.id && !editable()) return toast(NO_EDIT)
    openModal({ type: 'aus-edit', id: el?.dataset?.id || '' })
  },
  'aus-check-add': () => {
    const m = app.ui.modal
    if (m?.type !== 'aus-edit' || !editable()) return
    const t = readTender(m)
    const text = val('aus-check-new').trim()
    if (!text) return toast('Bitte den Punkt eingeben.')
    t.checklist = [...(t.checklist || []), { id: uid('c'), text, done: false }]
    renderModal()
  },
  'aus-calc': () => {
    app.ui.modal = null
    app.ui.view = 'kalkulation'
    renderNow()
    toast('In der Kalkulation: „Ausschreibung lesen“ liest das Leistungsverzeichnis (PDF).')
  },
  'aus-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'aus-edit' || !editable()) return toast(NO_EDIT)
    const t = readTender(m)
    const problem = tenderProblem(t)
    if (problem) return toast(problem)
    const list = D().tenders
    const i = list.findIndex((x) => x.id === t.id)
    if (i >= 0) list[i] = { ...t, updatedAt: new Date().toISOString(), updatedBy: by() }
    else list.push(t)
    persist()
    closeModal()
    toast(`Ausschreibung „${t.title}“ gespeichert.`)
    renderNow()
  },
  'aus-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`aus-del:${el.dataset.id}`, renderModal)) return
    D().tenders = D().tenders.filter((x) => x.id !== el.dataset.id)
    persist()
    closeModal()
    renderNow()
  },
})
