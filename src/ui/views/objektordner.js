// Digitaler Objektordner (Objektservice → Objektordner, Kürzel oo-): ein Objekt wählen, dann Angaben für das Team vor Ort,
// eigene Dokumente nach Kategorie (mit „gültig bis“) und die Übersicht aus den anderen Bereichen mit Weg dorthin. Ablaufende
// Dokumente stehen in „Zu erledigen“. Rechenkern: core/objektordner.js, Dateien: ui/files.js. Gespeichert in
// objektordner/objektordner.json (Dateien unter objektordner/<Objekt>/).

import { todayISO } from '../../core/dates.js'
import { CATEGORIES, expiring, fileEntry, filesByCategory, folderSummary, NOTE_FIELDS, notesProblem, objectChoices, validity } from '../../core/objektordner.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { openFile, removeFile, safeName, storeFile } from '../files.js'
import { registerTodo } from '../modals/todo.js'
import { esc, ICON, modalFrame, options, uid, val } from '../shared.js'

const MODULE = 'objektordner'
const D = () => {
  const d = (app.data.objektordner ||= { schema: 1, files: [], notes: {} })
  d.files ||= []
  d.notes ||= {}
  return d
}
const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const objects = () => app.data.objects || []
const objOf = (id) => objects().find((o) => o.id === id)
const empName = (id) => (app.data.employees || []).find((e) => e.id === id)?.name || ''
const de = (iso) => (iso ? iso.split('-').reverse().join('.') : '')
const NO_EDIT = 'Ändern nur mit Recht auf den Objektordner.'
const VALID_PILL = { abgelaufen: ['error', 'abgelaufen'], bald: ['warning', 'läuft bald ab'], ok: ['ok', 'gültig'] }

/** Was die Rolle aus den anderen Bereichen lesen darf. */
function summaryData() {
  const d = app.data
  return {
    tasks: sees('planung') || sees('verwaltung') ? d.tasks || [] : null,
    contracts: sees('fakturierung') ? d.fakturierung?.contracts || [] : null,
    keys: sees('schluessel') ? (d.schluessel?.keys || []).map((k) => ({ ...k, holderName: k.holderId ? empName(k.holderId) : '' })) : null,
    anlagen: sees('anlagen') ? d.anlagen?.items || [] : null,
    complaints: sees('reklamationen') ? d.reklamationen?.items || [] : null,
    regie: sees('regie') ? d.regie?.reports || [] : null,
    quality: sees('qualitaet') ? d.qualitaet?.measurements || [] : null,
    forms: sees('formulare') ? d.formulare?.entries || [] : null,
    devices: sees('geraete') ? d.geraete?.items || [] : null,
    damages: sees('schaeden') ? d.schaeden?.cases || [] : null,
  }
}

function ordnerView() {
  const today = todayISO()
  const q = app.ui.ooQ || ''
  const list = objectChoices(objects(), q)
  const id = app.ui.ooObj && objOf(app.ui.ooObj) ? app.ui.ooObj : list[0]?.id || ''
  const o = objOf(id)
  const ed = editable()
  const picker = `<div class="filters oo-pick"><label class="field inline"><span>Objekt</span><select id="oo-obj" data-change="oo-obj">${options(list.map((x) => [x.id, `${x.name}${x.archived ? ' (archiviert)' : ''}`]), id)}</select></label><label class="field inline"><span>Suche</span><input type="search" id="oo-q" value="${esc(q)}" data-input="oo-q" placeholder="Name oder Adresse"></label></div>`
  if (!o) return `<div class="section-head"><div><h2>Objektordner</h2></div></div>${picker}<p class="empty">Kein Objekt gefunden.</p>`
  const notes = D().notes[id] || {}
  const noteRows = NOTE_FIELDS.filter(([k]) => String(notes[k] || '').trim())
    .map(([k, label]) => `<dt>${esc(label)}</dt><dd>${esc(notes[k]).replace(/\n/g, '<br>')}</dd>`)
    .join('')
  const cats = filesByCategory(D().files, id)
    .map((c) => `<section class="oo-cat"><h4>${esc(c.label)}</h4><ul class="oo-files">${c.files
      .map((f) => {
        const v = validity(f, today)
        const ask = app.ui.confirm === `oo-del:${f.id}`
        return `<li><button class="link-btn" data-action="oo-open" data-id="${esc(f.id)}">${ICON.download} ${esc(f.title)}</button>${v ? ` <span class="pill ${VALID_PILL[v][0]}">${esc(VALID_PILL[v][1])}${f.validUntil ? ` (${esc(de(f.validUntil))})` : ''}</span>` : ''} <span class="muted">${esc(de(String(f.at).slice(0, 10)))} · ${esc(f.by || '')}</span>${ed ? ` <button class="btn small ghost" data-action="oo-del" data-id="${esc(f.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</li>`
      })
      .join('')}</ul></section>`)
    .join('')
  const summary = folderSummary(id, summaryData(), today)
    .map((s) => `<section class="oo-sum"><h4>${esc(s.label)} <span class="muted">(${s.count})</span></h4><ul>${s.items.map((t) => `<li>${esc(t)}</li>`).join('')}</ul>${s.count > s.items.length ? `<p class="muted">… und ${s.count - s.items.length} weitere</p>` : ''}<button class="btn small" data-action="view" data-view="${esc(s.view)}">Öffnen</button></section>`)
    .join('')
  const customer = sees('fakturierung') ? (app.data.fakturierung?.customers || []).find((c) => (c.objectIds || []).includes(id)) : null
  return `<div class="section-head"><div><h2>Objektordner</h2><p>Alles zu einem Objekt an einem Ort: Angaben für das Team, eigene Dokumente und was die anderen Bereiche zum Objekt wissen.</p></div></div>
    ${picker}
    <div class="oo-head"><h3>${esc(o.name)}</h3>${!app.service?.rights || app.service.rights.read('chat/chat.json') ? `<button class="btn small" data-action="cht-for-object" data-object="${esc(id)}">Chat zum Objekt</button>` : ''}<p class="muted">${esc(o.address || '')}${customer ? ` · Kunde: ${esc(customer.name || '')}` : ''}${o.revier ? ` · Revier ${esc(o.revier)}` : ''}</p></div>
    <div class="oo-grid">
      <section class="card oo-notes"><div class="oo-card-head"><h3>Angaben für das Team</h3>${ed ? `<button class="btn small" data-action="oo-notes" data-id="${esc(id)}">Bearbeiten</button>` : ''}</div>${noteRows ? `<dl class="oo-dl">${noteRows}</dl>` : '<p class="muted">Noch keine Angaben (Zugang, Ansprechperson, Notfallkontakte, Reinigungsraum, Müll).</p>'}</section>
      <section class="card oo-docs"><div class="oo-card-head"><h3>Dokumente</h3>${ed ? `<button class="btn small primary" data-action="oo-upload" data-id="${esc(id)}">${ICON.plus} Dokument</button>` : ''}</div>${cats || '<p class="muted">Noch keine Dokumente.</p>'}</section>
    </div>
    ${summary ? `<h3>Aus den Bereichen</h3><div class="oo-sums">${summary}</div>` : ''}`
}

registerView({
  id: 'objektordner',
  order: 93,
  label: 'Objektordner',
  group: 'service',
  section: 'objekte',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M3.5 6.5h6l2 2h9v11h-17z"/><path d="M8 13h8M8 16h5"/>',
  text: 'Alles zu einem Objekt: Angaben, Dokumente, Übersicht',
  render: ordnerView,
})

// ---------------------------------------------------------------- Dialoge

function notesModal(c, m) {
  const n = D().notes[m.id] || {}
  return modalFrame({
    title: `Angaben: ${objOf(m.id)?.name || ''}`,
    body: `<div class="form-grid">${NOTE_FIELDS.map(([k, label]) => `<label class="field wide"><span>${esc(label)}</span><textarea id="oo-n-${k}" rows="2" maxlength="1000">${esc(n[k] || '')}</textarea></label>`).join('')}</div><p class="note">Keine Codes, PINs oder Passwörter eintragen: Den Objektordner lesen alle mit Zugriff darauf.</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="oo-notes-save">Speichern</button></div>`,
  })
}
registerModal('oo-notes', notesModal, { module: MODULE })

function uploadModal(c, m) {
  return modalFrame({
    title: `Dokument: ${objOf(m.id)?.name || ''}`,
    body: `<div class="form-grid">
        <label class="field wide"><span>Datei (PDF, Bild, Office)</span><input type="file" id="oo-u-file" accept=".pdf,image/*,.doc,.docx,.xls,.xlsx,.dwg,.txt"></label>
        <label class="field wide"><span>Bezeichnung</span><input type="text" id="oo-u-title" maxlength="120" placeholder="leer: Dateiname"></label>
        <label class="field"><span>Kategorie</span><select id="oo-u-cat">${options(Object.entries(CATEGORIES), 'sonstiges')}</select></label>
        <label class="field"><span>Gültig bis (optional)</span><input type="date" id="oo-u-valid"></label>
      </div>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="oo-upload-save">Hochladen</button></div>`,
  })
}
registerModal('oo-upload', uploadModal, { module: MODULE })

// ---------------------------------------------------------------- Zu erledigen: ablaufende Dokumente

registerTodo({
  id: 'objektordner',
  module: MODULE,
  title: 'Objektordner: Dokumente laufen ab',
  compute: (today) => expiring(D().files, today).map((f) => ({ ...f, id: `oo:${f.id}:${f.validUntil}` })),
  render: (items) =>
    items
      .map((f) => `<div class="todo-item"><span class="flag ${f.validUntil < todayISO() ? 'error' : 'warning'}">${esc(de(f.validUntil).replace(/\.\d{4}$/, '.'))}</span><div class="todo-text"><strong>${esc(f.title)}</strong><br><span class="muted">${esc(objOf(f.objectId)?.name || '')} · ${esc(CATEGORIES[f.category] || '')}</span></div><button class="btn small primary" data-action="oo-goto" data-object="${esc(f.objectId)}">Öffnen</button></div>`)
      .join(''),
})

// ---------------------------------------------------------------- Aktionen

registerActions({
  'oo-obj': () => {
    app.ui.ooObj = val('oo-obj')
    renderNow()
  },
  'oo-q': () => {
    app.ui.ooQ = val('oo-q')
    renderNow()
  },
  'oo-goto': (el) => {
    app.ui.ooObj = el.dataset.object
    app.ui.modal = null
    app.ui.view = 'objektordner'
    renderNow()
  },
  'oo-notes': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'oo-notes', id: el.dataset.id })
  },
  'oo-notes-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'oo-notes' || !editable()) return toast(NO_EDIT)
    const n = Object.fromEntries(NOTE_FIELDS.map(([k]) => [k, val(`oo-n-${k}`).trim()]).filter(([, v]) => v))
    const problem = notesProblem(n)
    if (problem) return toast(problem)
    D().notes[m.id] = { ...n, at: new Date().toISOString(), by: by() }
    persist()
    closeModal()
    toast('Angaben gespeichert.')
    renderNow()
  },
  'oo-upload': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'oo-upload', id: el.dataset.id })
  },
  'oo-upload-save': async () => {
    const m = app.ui.modal
    if (m?.type !== 'oo-upload' || !editable()) return toast(NO_EDIT)
    const file = document.getElementById('oo-u-file')?.files?.[0]
    if (!file) return toast('Bitte eine Datei wählen.')
    const o = objOf(m.id)
    const id = uid('oo')
    const ext = (String(file.name).match(/\.(\w{2,5})$/)?.[1] || 'bin').toLowerCase()
    const meta = await storeFile(file, `objektordner/${safeName(o?.name || m.id)}_${m.id}/${id}_${safeName(file.name.replace(/\.\w+$/, ''))}.${ext}`, { image: /^image\//.test(file.type), maxMb: 40 })
    if (!meta) return
    const entry = fileEntry({ id, objectId: m.id, category: val('oo-u-cat'), title: val('oo-u-title'), file: meta, validUntil: val('oo-u-valid'), by: by() })
    D().files.push(entry)
    persist()
    closeModal()
    toast(`Dokument „${entry.title}“ abgelegt.`)
    renderNow()
  },
  'oo-open': (el) => openFile(D().files.find((f) => f.id === el.dataset.id)?.file),
  'oo-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`oo-del:${el.dataset.id}`)) return
    const f = D().files.find((x) => x.id === el.dataset.id)
    if (f) removeFile(f.file)
    D().files = D().files.filter((x) => x.id !== el.dataset.id)
    persist()
    toast('Dokument gelöscht.')
    renderNow()
  },
})

