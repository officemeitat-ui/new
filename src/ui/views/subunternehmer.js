// Subunternehmer (Personal → Subunternehmer, Kürzel sub-): Firmen mit Ampel der Nachweise, bearbeiten (Kontakt, UID, Lieferant
// im Einkauf, Sperre), Nachweise hochladen mit „gültig bis“ bzw. Prüfdatum, Einsätze je Objekt mit Leistung und Preis,
// Kosten aus den Eingangsrechnungen. Ablaufende Nachweise stehen in „Zu erledigen“. Rechenkern: core/subunternehmer.js,
// Dateien: ui/files.js. Gespeichert in subunternehmer/subunternehmer.json.

import { todayISO } from '../../core/dates.js'
import { activeAssignments, alerts, companyProblem, compliance, costsByYear, DOC_TYPES, docValidUntil, usable } from '../../core/subunternehmer.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { openFile, removeFile, safeName, storeFile } from '../files.js'
import { registerTodo } from '../modals/todo.js'
import { esc, euro, ICON, modalFrame, options, uid, val } from '../shared.js'

const MODULE = 'subunternehmer'
const D = () => {
  const d = (app.data.subunternehmer ||= { schema: 1, companies: [], settings: {} })
  d.companies ||= []
  return d
}
const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || ''
const compOf = (id) => D().companies.find((c) => c.id === id)
const de = (iso) => (iso ? iso.split('-').reverse().join('.') : '')
const NO_EDIT = 'Ändern nur mit Recht auf die Subunternehmer.'

function listView() {
  const today = todayISO()
  const ed = editable()
  const list = [...D().companies].sort((a, b) => Number(a.status === 'gesperrt') - Number(b.status === 'gesperrt') || a.name.localeCompare(b.name, 'de'))
  const active = activeAssignments(list, today)
  const rows = list
    .map((c) => {
      const u = usable(c, today)
      const st = compliance(c, today)
      const objs = (c.assignments || []).filter((a) => !a.to || a.to >= today).map((a) => objName(a.objectId)).filter(Boolean)
      return `<tr class="clickable" data-action="sub-open" data-id="${esc(c.id)}"><td><strong>${esc(c.name)}</strong><br><span class="muted">${esc(c.services || '')}${objs.length ? ` · ${esc(objs.join(', '))}` : ''}</span></td>
        <td>${u.ok ? `<span class="pill ok">einsetzbar</span>${st.expiring.length ? `<br><span class="muted">${st.expiring.length} Nachweis${st.expiring.length === 1 ? '' : 'e'} läuft bald ab</span>` : ''}` : `<span class="pill error">nicht einsetzbar</span><br><span class="muted">${esc(u.reason)}</span>`}</td></tr>`
    })
    .join('')
  return `<div class="section-head"><div><h2>Subunternehmer</h2><p>Firmen, die für uns reinigen: Nachweise mit Ablaufdatum (Gewerbe, Haftpflicht, Unbedenklichkeit, HFU-Liste), Einsätze je Objekt und Kosten aus den Eingangsrechnungen.</p></div>
      <div class="actions">${ed ? `<button class="btn primary" data-action="sub-open">${ICON.plus} Firma anlegen</button>` : ''}</div></div>
    <p class="muted">${list.length} ${list.length === 1 ? 'Firma' : 'Firmen'} · heute ${active.length} ${active.length === 1 ? 'Einsatz' : 'Einsätze'}</p>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Firma</th><th>Nachweise</th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="empty">Noch keine Firma.</p>'}`
}

registerView({
  id: 'subunternehmer',
  order: 46,
  label: 'Subunternehmer',
  group: 'stamm',
  section: 'personal',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M3.5 20.5V9l6-4 6 4v11.5"/><path d="M15.5 20.5V12h5v8.5"/><path d="M7.5 13h4M7.5 16.5h4"/>',
  text: 'Firmen mit Nachweisen, Einsätzen und Kosten',
  render: listView,
})

// ---------------------------------------------------------------- Dialog

function editModal(c, m) {
  const today = todayISO()
  m.draft ||= m.id ? structuredClone(compOf(m.id)) : { id: uid('sub'), name: '', services: '', uid: '', address: '', contact: { name: '', email: '', phone: '' }, supplierId: '', status: 'aktiv', blockReason: '', docs: [], assignments: [], note: '' }
  const d = m.draft
  const ed = editable()
  const dis = ed ? '' : 'disabled'
  const st = compliance(d, today)
  const suppliers = sees('einkauf') ? (app.data.einkauf?.suppliers || []).map((s) => [s.id, s.name || s.company || s.id]).sort((a, b) => a[1].localeCompare(b[1], 'de')) : []
  const costs = sees('einkauf') ? costsByYear(d, app.data.einkauf?.invoices || []) : {}
  const objects = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const docRows = Object.entries(DOC_TYPES)
    .map(([type, t]) => {
      const list = (d.docs || []).filter((x) => x.type === type).sort((a, b) => String(b.at).localeCompare(String(a.at)))
      const last = list[0]
      const until = last ? docValidUntil(last) : ''
      const state = !last ? (t.required ? ['error', 'fehlt'] : ['', '–']) : st.expired.includes(type) ? ['error', 'abgelaufen'] : st.expiring.some((e) => e.type === type) ? ['warning', 'läuft bald ab'] : ['ok', 'vorhanden']
      return `<tr><td><strong>${esc(t.label)}</strong>${t.required ? ' <span class="muted">(Pflicht)</span>' : ''}</td><td><span class="pill ${state[0]}">${esc(state[1])}</span>${until ? `<br><span class="muted">bis ${esc(de(until))}</span>` : ''}</td>
        <td>${list.map((x) => `<button type="button" class="link-btn" data-action="sub-doc-open" data-doc="${esc(x.id)}">${ICON.download} ${esc(de(String(x.at).slice(0, 10)))}</button>${ed ? ` <button type="button" class="btn small ghost" data-action="sub-doc-del" data-doc="${esc(x.id)}" aria-label="Nachweis entfernen">${ICON.close}</button>` : ''}`).join('<br>')}</td></tr>`
    })
    .join('')
  const taskName = (id) => {
    const t = (app.data.tasks || []).find((x) => x.id === id)
    return t ? `${t.label || 'Leistung'} ${t.start || ''}–${t.end || ''}`.trim() : ''
  }
  const asg = (d.assignments || []).map((a, i) => `<tr><td>${esc(objName(a.objectId) || '–')}</td><td>${esc(a.scope || '')}${a.taskIds?.length ? `<br><span class="pill info">in der Planung</span> <span class="muted">${esc(a.taskIds.map(taskName).filter(Boolean).join(', '))}</span>` : ''}</td><td>${esc(de(a.from))}${a.to ? ` – ${esc(de(a.to))}` : ''}</td><td class="num">${a.price ? `${euro(Number(a.price))} ${esc(a.unit || '')}` : ''}</td><td>${ed ? `<button type="button" class="btn small ghost" data-action="sub-asg-del" data-i="${i}" aria-label="Einsatz entfernen">${ICON.close}</button>` : ''}</td></tr>`).join('')
  const ask = app.ui.confirm === `sub-del:${d.id}`
  return modalFrame({
    title: m.id ? d.name : 'Firma anlegen',
    wide: true,
    body: `<div class="form-grid">
        <label class="field wide"><span>Firma</span><input type="text" id="sub-name" maxlength="120" value="${esc(d.name)}" ${dis}></label>
        <label class="field wide"><span>Leistungen</span><input type="text" id="sub-services" maxlength="160" value="${esc(d.services || '')}" placeholder="z. B. Glasreinigung, Grundreinigung, Winterdienst" ${dis}></label>
        <label class="field"><span>UID-Nummer</span><input type="text" id="sub-uid" maxlength="20" value="${esc(d.uid || '')}" ${dis}></label>
        <label class="field wide"><span>Adresse</span><input type="text" id="sub-address" maxlength="200" value="${esc(d.address || '')}" ${dis}></label>
        <label class="field"><span>Ansprechperson</span><input type="text" id="sub-cname" value="${esc(d.contact?.name || '')}" ${dis}></label>
        <label class="field"><span>E-Mail</span><input type="email" id="sub-cmail" value="${esc(d.contact?.email || '')}" ${dis}></label>
        <label class="field"><span>Telefon</span><input type="tel" id="sub-cphone" value="${esc(d.contact?.phone || '')}" ${dis}></label>
        ${suppliers.length ? `<label class="field"><span>Lieferant im Einkauf</span><select id="sub-supplier" ${dis}>${options([['', '– keiner –'], ...suppliers], d.supplierId || '')}</select></label>` : ''}
        <label class="field"><span>Stand</span><select id="sub-status" ${dis}>${options([['aktiv', 'aktiv'], ['gesperrt', 'gesperrt']], d.status || 'aktiv')}</select></label>
        <label class="field wide"><span>Grund der Sperre</span><input type="text" id="sub-block" value="${esc(d.blockReason || '')}" ${dis}></label>
      </div>
      <h3>Nachweise</h3>
      <div class="table-wrap"><table class="data sub-docs"><thead><tr><th>Nachweis</th><th>Stand</th><th>Dateien</th></tr></thead><tbody>${docRows}</tbody></table></div>
      ${ed ? `<div class="form-grid sub-up"><label class="field"><span>Art</span><select id="sub-d-type">${options(Object.entries(DOC_TYPES).map(([k, t]) => [k, t.label]), 'haftpflicht')}</select></label><label class="field"><span>Gültig bis</span><input type="date" id="sub-d-valid"></label><label class="field"><span>Geprüft am (HFU-Liste)</span><input type="date" id="sub-d-checked" value="${esc(today)}"></label><label class="field wide"><span>Datei</span><input type="file" id="sub-d-file" accept=".pdf,image/*"></label><div class="actions"><button type="button" class="btn small" data-action="sub-doc-add">${ICON.plus} Nachweis</button></div></div>` : ''}
      <h3>Einsätze</h3>
      ${asg ? `<div class="table-wrap"><table class="data"><thead><tr><th>Objekt</th><th>Leistung</th><th>Zeitraum</th><th class="num">Preis</th><th></th></tr></thead><tbody>${asg}</tbody></table></div>` : '<p class="muted">Noch kein Einsatz.</p>'}
      ${ed ? asgForm(m, objects, today) : ''}
      ${Object.keys(costs).length ? `<p class="muted">Kosten laut Eingangsrechnungen: ${Object.entries(costs).sort().reverse().map(([y, v]) => `${esc(y)} ${euro(v)}`).join(' · ')}</p>` : ''}
      <div class="form-grid"><label class="field wide"><span>Notiz</span><textarea id="sub-note" rows="2" ${dis}>${esc(d.note || '')}</textarea></label></div>`,
    foot: `<div class="actions">${ed && m.id ? `<button class="btn danger" data-action="sub-del" data-id="${esc(d.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div><div class="actions">${ed ? '<button class="btn primary" data-action="sub-save">Speichern</button>' : '<button class="btn" data-action="close-modal">Schließen</button>'}</div>`,
  })
}
registerModal('sub-edit', editModal, { module: MODULE })

/** Neuer Einsatz: Objekt, Leistung, Zeitraum, Preis; dazu die Leistungen der Planung, die die Firma übernimmt. */
function asgForm(m, objects, today) {
  const f = (m.asgForm ||= { objectId: '', scope: '', from: today, to: '', price: '', unit: 'Monat' })
  const tasks = (app.data.tasks || []).filter((t) => f.objectId && t.objectId === f.objectId)
  const taskBoxes = f.objectId
    ? tasks.length
      ? `<fieldset class="field wide sub-tasks"><legend>Leistungen der Planung, die die Firma übernimmt (optional)</legend>${tasks.map((t) => `<label class="check"><input type="checkbox" name="sub-a-task" value="${esc(t.id)}"><span>${esc(t.label || 'Leistung')} <span class="muted">${esc(`${t.start || ''}–${t.end || ''}`)}</span></span></label>`).join('')}<p class="note">Gewählte Leistungen gelten im Zeitraum als vergeben: Sie sind in der Wochenübersicht nicht offen, die eigenen Leute werden dafür nicht eingeteilt.</p></fieldset>`
      : '<p class="muted wide">Für dieses Objekt gibt es keine Leistungen in der Planung.</p>'
    : ''
  return `<div class="form-grid sub-up"><label class="field"><span>Objekt</span><select id="sub-a-obj" data-change="sub-a-objsel">${options([['', '– wählen –'], ...objects.map((o) => [o.id, o.name])], f.objectId)}</select></label><label class="field wide"><span>Leistung</span><input type="text" id="sub-a-scope" maxlength="120" value="${esc(f.scope)}"></label><label class="field"><span>Ab</span><input type="date" id="sub-a-from" value="${esc(f.from)}"></label><label class="field"><span>Bis (optional)</span><input type="date" id="sub-a-to" value="${esc(f.to)}"></label><label class="field"><span>Preis (€)</span><input type="text" inputmode="decimal" id="sub-a-price" value="${esc(f.price)}"></label><label class="field"><span>je</span><select id="sub-a-unit">${options([['Monat', 'Monat'], ['Stunde', 'Stunde'], ['Einsatz', 'Einsatz'], ['Pauschale', 'Pauschale']], f.unit)}</select></label>${taskBoxes}<div class="actions"><button type="button" class="btn small" data-action="sub-asg-add">${ICON.plus} Einsatz</button></div></div>`
}
const readAsgForm = (m) => {
  if (!document.getElementById('sub-a-obj')) return m.asgForm
  m.asgForm = { objectId: val('sub-a-obj'), scope: val('sub-a-scope'), from: val('sub-a-from'), to: val('sub-a-to'), price: val('sub-a-price'), unit: val('sub-a-unit') }
  return m.asgForm
}

function readDraft(m) {
  const d = m.draft
  if (!document.getElementById('sub-name')) return d
  Object.assign(d, {
    name: val('sub-name').trim(),
    services: val('sub-services').trim(),
    uid: val('sub-uid').trim().toUpperCase().replace(/\s/g, ''),
    address: val('sub-address').trim(),
    contact: { name: val('sub-cname').trim(), email: val('sub-cmail').trim(), phone: val('sub-cphone').trim() },
    ...(document.getElementById('sub-supplier') ? { supplierId: val('sub-supplier') } : {}),
    status: val('sub-status'),
    blockReason: val('sub-block').trim(),
    note: val('sub-note').trim(),
  })
  return d
}

// ---------------------------------------------------------------- Zu erledigen

registerTodo({
  id: 'subunternehmer',
  module: MODULE,
  title: 'Subunternehmer: Nachweise',
  compute: (today) => alerts(D().companies, today),
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag ${x.level === 'rot' ? 'error' : 'warning'}">!</span><div class="todo-text"><strong>${esc(x.text)}</strong></div><button class="btn small primary" data-action="sub-open" data-id="${esc(x.companyId)}">Öffnen</button></div>`).join(''),
})

// ---------------------------------------------------------------- Aktionen

registerActions({
  'sub-open': (el) => {
    if (!el?.dataset?.id && !editable()) return toast(NO_EDIT)
    openModal({ type: 'sub-edit', id: el?.dataset?.id || '' })
  },
  'sub-doc-add': async () => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit' || !editable()) return
    const d = readDraft(m)
    const file = document.getElementById('sub-d-file')?.files?.[0]
    const type = val('sub-d-type')
    if (!file) return toast('Bitte die Datei des Nachweises wählen.')
    if (DOC_TYPES[type]?.expires && !DOC_TYPES[type].months && !val('sub-d-valid')) return toast('Bitte „gültig bis“ angeben (steht auf dem Nachweis).')
    const id = uid('nw')
    const ext = (String(file.name).match(/\.(\w{2,5})$/)?.[1] || 'pdf').toLowerCase()
    const meta = await storeFile(file, `subunternehmer/nachweise/${safeName(d.name || d.id)}_${d.id}/${type}_${id}.${ext}`, { image: /^image\//.test(file.type), maxMb: 20 })
    if (!meta) return
    d.docs = [...(d.docs || []), { id, type, file: meta, validUntil: val('sub-d-valid') || '', checkedAt: val('sub-d-checked') || '', at: new Date().toISOString(), by: by() }]
    toast(`${DOC_TYPES[type].label} hinzugefügt. Speichern nicht vergessen.`)
    renderModal()
  },
  'sub-doc-open': (el) => openFile((app.ui.modal?.draft?.docs || []).find((x) => x.id === el.dataset.doc)?.file),
  'sub-doc-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit' || !editable()) return
    const d = readDraft(m)
    const gone = (d.docs || []).find((x) => x.id === el.dataset.doc)
    d.docs = (d.docs || []).filter((x) => x.id !== el.dataset.doc)
    if (gone && !compOf(d.id)?.docs?.some((x) => x.id === gone.id)) removeFile(gone.file)
    renderModal()
  },
  'sub-a-objsel': () => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit') return
    readDraft(m)
    readAsgForm(m)
    renderModal()
  },
  'sub-asg-add': () => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit' || !editable()) return
    const d = readDraft(m)
    const taskIds = [...document.querySelectorAll('input[name="sub-a-task"]:checked')].map((x) => x.value)
    const f = readAsgForm(m)
    const objectId = f.objectId
    if (!objectId) return toast('Bitte ein Objekt wählen.')
    const { to, from } = f
    if (to && from && to < from) return toast('„Bis“ liegt vor „Ab“.')
    if (taskIds.length && !from) return toast('Für Leistungen der Planung bitte „Ab“ angeben.')
    const price = Number(String(f.price).replace(/\./g, '').replace(',', '.')) || 0
    d.assignments = [...(d.assignments || []), { id: uid('se'), objectId, scope: String(f.scope || '').trim(), from, to, price, unit: f.unit, ...(taskIds.length ? { taskIds } : {}) }]
    m.asgForm = null
    renderModal()
  },
  'sub-asg-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit' || !editable()) return
    const d = readDraft(m)
    d.assignments = (d.assignments || []).filter((_, i) => i !== Number(el.dataset.i))
    renderModal()
  },
  'sub-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'sub-edit' || !editable()) return toast(NO_EDIT)
    const d = readDraft(m)
    const problem = companyProblem(d)
    if (problem) return toast(problem)
    const list = D().companies
    const i = list.findIndex((x) => x.id === d.id)
    const saved = { ...d, updatedAt: new Date().toISOString(), updatedBy: by(), ...(i < 0 ? { createdAt: new Date().toISOString(), createdBy: by() } : {}) }
    if (i >= 0) list[i] = saved
    else list.push(saved)
    persist()
    closeModal()
    const u = usable(saved, todayISO())
    toast(`${saved.name} gespeichert${u.ok ? '' : ` – noch nicht einsetzbar (${u.reason})`}.`)
    renderNow()
  },
  'sub-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`sub-del:${el.dataset.id}`, renderModal)) return
    const c = compOf(el.dataset.id)
    for (const x of c?.docs || []) removeFile(x.file)
    D().companies = D().companies.filter((x) => x.id !== el.dataset.id)
    persist()
    closeModal()
    toast('Firma gelöscht.')
    renderNow()
  },
})
