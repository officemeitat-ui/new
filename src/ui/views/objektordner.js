// Objektakte (Objekte → Übersicht & Planung → Objektakte, früher Objektordner, Kürzel oo-, sb-, od-): oben die Suche nach
// Name oder Adresse mit den bedienten Bereichen, ein Klick öffnet die Akte. Darin: was bei einem neuen Objekt noch fehlt,
// das Stammdatenblatt (core/stammblatt.js, am Objekt: sheet), die Bereiche mit Weg dorthin, Technische Anlagen,
// Foto-Doku vom Handy je Bereich (docs), Angaben für das Team, eigene Dokumente (mit „gültig bis“) und die Übersicht aus
// den anderen Bereichen. Ablaufende Dokumente stehen in „Zu erledigen“. Rechenkern: core/objektordner.js,
// core/objekt-akte.js, Dateien: ui/files.js. Gespeichert in objektordner/objektordner.json (Dateien unter
// objektordner/<Objekt>/, Fotos der Doku unter …/doku/).

import { todayISO } from '../../core/dates.js'
import { akteChecklist, BEREICHE, DOC_BEREICHE, docEntry, docsOf, searchObjects, servedAreas } from '../../core/objekt-akte.js'
import { contactsOf, contactsProblem, CONTACT_ROLES, withContacts } from '../../core/objekt-arten.js'
import { cleanSheet, OBJECT_TYPES, SHEET_GROUPS, sheetProblem, sheetRows, sheetStatus } from '../../core/stammblatt.js'
import { techOf } from '../../core/technik.js'
import { stammblattDocument, stammblattPdfName } from '../../export/stammblatt-pdf.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { CATEGORIES, expiring, fileEntry, filesByCategory, folderSummary, NOTE_FIELDS, notesProblem, objectChoices, validity } from '../../core/objektordner.js'
import { app, canEdit, closeModal, confirmStep, mayEdit, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { openFile, removeFile, safeName, storeFile } from '../files.js'
import { registerTodo } from '../modals/todo.js'
import { download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'
import { techList } from './aussen.js'

const MODULE = 'objektordner'
const D = () => {
  const d = (app.data.objektordner ||= { schema: 1, files: [], notes: {} })
  d.files ||= []
  d.notes ||= {}
  d.docs ||= []
  return d
}
const objEditable = () => mayEdit(['verwaltung', 'planung']) && !app.readOnly
const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const objects = () => app.data.objects || []
const objOf = (id) => objects().find((o) => o.id === id)
const empName = (id) => (app.data.employees || []).find((e) => e.id === id)?.name || ''
const de = (iso) => (iso ? iso.split('-').reverse().join('.') : '')
const NO_EDIT = 'Ändern nur mit Recht auf die Objektakte.'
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

/** Daten für Bereiche und Checkliste (nur, was die Rolle sehen darf). */
const akteData = () => ({
  tasks: sees('planung') || sees('verwaltung') ? app.data.tasks || [] : [],
  guides: app.data.notdienst?.guides || {},
  notdienst: sees('notdienst') ? app.data.notdienst?.entries || [] : [],
  placements: sees('matten') ? app.data.matten?.placements || [] : [],
  keys: sees('schluessel') ? app.data.schluessel?.keys || [] : [],
})
// wohin ein Bereich führt (Ansicht)
const AREA_VIEW = { unterhalt: 'ur-leistung', liegenschaft: 'lb-intervall', innen: 'lb-innen', winter: 'lb-winter', gruen: 'lb-gruen', aussen: 'lb-aussen', muell: 'waste', notdienst: 'notdienst', matten: 'mw-liegeplaetze' }
const badges = (areas) => areas.map((a) => `<span class="pill akte-area" data-area="${esc(a)}">${esc(BEREICHE[a]?.short || a)}</span>`).join(' ')

function searchBlock(q, data) {
  const hits = q.trim() ? searchObjects(objects(), q, data).slice(0, 12) : []
  return `<div class="akte-search"><label class="field"><span>Objekt suchen</span><input type="search" id="oo-q" value="${esc(q)}" data-input="oo-q" placeholder="Name oder Adresse, z. B. Hauptstraße" autocomplete="off"></label>
    ${q.trim() ? (hits.length ? `<ul class="akte-hits">${hits.map((h) => `<li><button class="akte-hit" data-action="oo-goto" data-object="${esc(h.object.id)}"><strong>${esc(h.object.name)}${h.object.archived ? ' (archiviert)' : ''}</strong><span class="muted">${esc(h.object.address || 'ohne Adresse')}</span><span class="akte-badges">${badges(h.areas)}</span></button></li>`).join('')}</ul>` : '<p class="muted">Kein Objekt gefunden. Name oder Teil der Adresse eingeben.</p>') : ''}</div>`
}

function checklistCard(o, data) {
  const items = akteChecklist(o, data)
  const st = sheetStatus(o)
  items.splice(1, 0, { id: 'stammblatt', label: 'Stammdatenblatt (Auftraggeber, Objektart, Zeiten)', done: !st.missing.filter((m) => m !== 'Ansprechpartner').length, action: 'sb-edit' })
  const done = items.filter((i) => i.done).length
  if (done === items.length) return ''
  const btn = (i) => {
    if (i.done) return ''
    const data = i.action === 'task-edit' ? `data-id="new" data-obj="${esc(o.id)}"` : i.action === 'nf-guide' ? `data-obj="${esc(o.id)}"` : i.action === 'lp-open' ? `data-id="${esc(o.id)}" data-group="${o.winter?.active ? 'winter' : ''}"` : `data-id="${esc(o.id)}"`
    return `<button class="btn small" data-action="${esc(i.action)}" ${data}>Eintragen</button>`
  }
  return `<section class="card akte-check"><div class="oo-card-head"><h3>Was fehlt noch?</h3><span class="muted">${done} von ${items.length} erledigt</span></div>
    <div class="akte-progress" role="progressbar" aria-valuemin="0" aria-valuemax="${items.length}" aria-valuenow="${done}"><i style="width:${Math.round((done / items.length) * 100)}%"></i></div>
    <ul class="akte-steps">${items.map((i) => `<li class="${i.done ? 'done' : ''}"><span class="akte-tick" aria-hidden="true">${i.done ? '✓' : ''}</span><span>${esc(i.label)}</span>${btn(i)}</li>`).join('')}</ul></section>`
}

function sheetCard(o) {
  const rows = sheetRows(o.sheet || {})
  const people = contactsOf(o)
  const ed = objEditable()
  return `<section class="card akte-sheet"><div class="oo-card-head"><h3>Stammdatenblatt</h3><div class="actions">${ed ? `<button class="btn small" data-action="sb-edit" data-id="${esc(o.id)}">${rows.length ? 'Bearbeiten' : `${ICON.plus} Ausfüllen`}</button>` : ''}<button class="btn small" data-action="sb-pdf" data-id="${esc(o.id)}">${ICON.download} PDF</button></div></div>
    <h4>Ansprechpartner</h4>${people.length ? `<ul class="ok-people">${people.map((p) => `<li><strong>${esc(p.name)}</strong>${p.role ? ` <span class="muted">(${esc(p.role)})</span>` : ''}${p.phone ? `<br><a href="tel:${esc(p.phone.replace(/[^\d+]/g, ''))}">${esc(p.phone)}</a>` : ''}${p.email ? `<br><a href="mailto:${esc(p.email)}">${esc(p.email)}</a>` : ''}</li>`).join('')}</ul>` : '<p class="muted">Noch kein Ansprechpartner.</p>'}
    ${rows.length ? rows.map((g) => `<h4>${esc(g.group)}</h4><dl class="oo-dl">${g.rows.map(([l, v]) => `<dt>${esc(l)}</dt><dd>${esc(v).replace(/\n/g, '<br>')}</dd>`).join('')}</dl>`).join('') : '<p class="muted">Noch nicht ausgefüllt: Auftraggeber, Objektart, Flächen, Reinigungszeiten, Putzraum, Müllraum, Parken, Hygiene und Sicherheit.</p>'}</section>`
}

function areasCard(o, areas) {
  const links = areas.filter((a) => AREA_VIEW[a])
  if (!links.length) return ''
  return `<section class="card akte-areas"><div class="oo-card-head"><h3>Bereiche</h3></div><div class="akte-area-links">${links.map((a) => `<button class="btn" data-action="oo-area" data-view="${esc(AREA_VIEW[a])}" data-object="${esc(o.id)}">${esc(BEREICHE[a].label)}</button>`).join('')}</div></section>`
}

function docsCard(o) {
  const ed = editable()
  const area = app.ui.odArea || ''
  const list = docsOf(D().docs, o.id, area)
  const used = [...new Set(docsOf(D().docs, o.id).map((d) => d.area))]
  return `<section class="card akte-docs"><div class="oo-card-head"><h3>Foto-Doku</h3>${ed ? `<button class="btn small primary" data-action="od-new" data-obj="${esc(o.id)}">${ICON.plus} Foto-Doku</button>` : ''}</div>
    ${used.length > 1 ? `<div class="akte-filter">${[['', 'alle'], ...used.map((a) => [a, BEREICHE[a]?.short || a])].map(([k, l]) => `<button class="btn small akte-chip${k === area ? ' primary' : ''}" data-action="od-area" data-area="${esc(k)}">${esc(l)}</button>`).join('')}</div>` : ''}
    ${list.length ? `<ul class="akte-doclist">${list.slice(0, 20).map((d) => { const ask = app.ui.confirm === `od-del:${d.id}`; return `<li><div><strong>${esc(de(d.date))}</strong> <span class="pill">${esc(BEREICHE[d.area]?.short || '')}</span>${d.by ? ` <span class="muted">${esc(d.by)}</span>` : ''}</div>${d.text ? `<p>${esc(d.text).replace(/\n/g, '<br>')}</p>` : ''}<div class="tech-photos">${d.photos.map((ph, i) => `<button class="btn small" data-action="od-photo" data-id="${esc(d.id)}" data-i="${i}">Foto ${i + 1}</button>`).join('')}${ed ? `<button class="btn small ${ask ? 'danger confirm' : 'ghost danger'}" data-action="od-del" data-id="${esc(d.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div></li>` }).join('')}</ul>` : '<p class="muted">Noch keine Foto-Doku. Am Handy „Foto-Doku“ drücken, Bereich wählen, Fotos machen und kurz beschreiben.</p>'}</section>`
}

function ordnerView() {
  const today = todayISO()
  const q = app.ui.ooQ || ''
  const data = akteData()
  const id = app.ui.ooObj && objOf(app.ui.ooObj) ? app.ui.ooObj : objectChoices(objects(), '')[0]?.id || ''
  const o = objOf(id)
  const ed = editable()
  const head = `<div class="section-head"><div><h2>Objektakte</h2><p>Objekt nach Name oder Adresse suchen: Du siehst sofort, welche Bereiche dort bedient werden. Ein Klick öffnet die Akte mit allem zum Objekt.</p></div></div>`
  if (!o) return `${head}${searchBlock(q, data)}<p class="empty">Noch kein Objekt angelegt.</p>`
  const areas = servedAreas(o, data)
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
  const tech = techList(id)
  return `${head}
    ${searchBlock(q, data)}
    <div class="oo-head akte-head" data-object="${esc(id)}"><div><h3>${esc(o.name)}</h3><p class="muted">${esc([o.address, customer ? `Kunde: ${customer.name}` : ''].filter(Boolean).join(' · '))}</p><p class="akte-badges">${badges(areas)}</p></div>
      <div class="actions">${objEditable() ? `<button class="btn small" data-action="obj-edit" data-id="${esc(id)}">Objekt bearbeiten</button>` : ''}${!app.service?.rights || app.service.rights.read('chat/chat.json') ? `<button class="btn small" data-action="cht-for-object" data-object="${esc(id)}">Chat zum Objekt</button>` : ''}</div></div>
    ${objEditable() ? checklistCard(o, data) : ''}
    <div class="oo-grid">
      ${sheetCard(o)}
      ${docsCard(o)}
      ${areasCard(o, areas)}
      ${tech ? `<section class="card akte-tech"><div class="oo-card-head"><h3>Technische Anlagen</h3><button class="btn small" data-action="oo-area" data-view="lb-technik" data-object="${esc(id)}">Alle</button></div>${tech}</section>` : ''}
      <section class="card oo-notes"><div class="oo-card-head"><h3>Angaben für das Team</h3>${ed ? `<button class="btn small" data-action="oo-notes" data-id="${esc(id)}">Bearbeiten</button>` : ''}</div>${noteRows ? `<dl class="oo-dl">${noteRows}</dl>` : '<p class="muted">Noch keine Angaben: Zugang, Putzraum, Besonderheiten.</p>'}</section>
      <section class="card oo-docs"><div class="oo-card-head"><h3>Dokumente</h3>${ed ? `<button class="btn small primary" data-action="oo-upload" data-id="${esc(id)}">${ICON.plus} Dokument</button>` : ''}</div>${cats || '<p class="muted">Noch keine Dokumente: Vertrag, Pläne, Sicherheitsdatenblätter, Prüfprotokolle.</p>'}</section>
    </div>
    ${summary ? `<h3>Aus den Bereichen</h3><div class="oo-sums">${summary}</div>` : ''}`
}

registerView({
  id: 'objektordner',
  order: 93,
  label: 'Objektakte',
  group: 'service',
  section: 'objekte',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M3.5 6.5h6l2 2h9v11h-17z"/><path d="M8 13h8M8 16h5"/>',
  text: 'Objekt suchen, alles zum Objekt: Stammdaten, Bereiche, Fotos, Dokumente',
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

// ---------------------------------------------------------------- Stammdatenblatt

function sheetField([k, label, kind, ph], v) {
  const id = `sb-${k}`
  if (kind === 'area') return `<label class="field wide"><span>${esc(label)}</span><textarea id="${id}" rows="2" maxlength="1000" placeholder="${esc(ph)}">${esc(v ?? '')}</textarea></label>`
  if (kind === 'select') return `<label class="field"><span>${esc(label)}</span><select id="${id}">${options([['', 'bitte wählen'], ...OBJECT_TYPES.map((t) => [t, t])], v || '')}</select></label>`
  if (kind === 'yesno') return `<label class="field"><span>${esc(label)}</span><select id="${id}">${options([['', '–'], ['ja', 'ja'], ['nein', 'nein']], v === true ? 'ja' : v === false ? 'nein' : '')}</select></label>`
  const type = kind === 'number' ? 'number" min="0" step="any' : kind === 'date' ? 'date' : 'text'
  return `<label class="field"><span>${esc(label)}</span><input type="${type}" id="${id}" value="${esc(v ?? '')}" maxlength="200" placeholder="${esc(ph)}"></label>`
}

function sheetModal(c, m) {
  const o = objOf(m.id)
  if (!o) return null
  const sh = o.sheet || {}
  const people = contactsOf(o)
  return modalFrame({
    title: `Stammdatenblatt: ${o.name}`,
    subtitle: m.fresh ? 'Objekt angelegt – jetzt die Stammdaten (alles freiwillig, später ergänzbar)' : esc(o.address || ''),
    wide: true,
    body: `<section><h3>Ansprechpartner</h3>${people.length ? `<ul class="ok-people">${people.map((p) => `<li><strong>${esc(p.name)}</strong>${p.role ? ` (${esc(p.role)})` : ''}${p.phone ? ` · ${esc(p.phone)}` : ''}${p.email ? ` · ${esc(p.email)}` : ''}</li>`).join('')}</ul><p class="muted">${people.length === 1 ? 'Einen weiteren' : 'Weitere'} hier dazuschreiben; ändern unter „Unterhaltsreinigung“ → „Ansprechpartner“.</p>` : ''}
        <div class="form-grid">
          <label class="field"><span>Name</span><input type="text" id="sb-c-name" maxlength="80" placeholder="z. B. Frau Muster"></label>
          <label class="field"><span>Funktion</span><input type="text" id="sb-c-role" list="sb-roles" maxlength="60"><datalist id="sb-roles">${CONTACT_ROLES.map((r) => `<option value="${esc(r)}">`).join('')}</datalist></label>
          <label class="field"><span>Telefon</span><input type="tel" id="sb-c-phone" maxlength="40"></label>
          <label class="field"><span>E-Mail</span><input type="email" id="sb-c-email" maxlength="120"></label>
        </div></section>
      ${SHEET_GROUPS.map(([group, fields]) => `<section><h3>${esc(group)}</h3><div class="form-grid">${fields.map((f) => sheetField(f, sh[f[0]])).join('')}</div></section>`).join('')}
      <p class="note">Bitte keine Codes, PINs oder Passwörter eintragen – das Blatt sehen alle mit Zugriff auf das Objekt.</p>`,
    foot: `<button class="btn" data-action="close-modal">${m.fresh ? 'Später' : 'Abbrechen'}</button><div class="actions"><button class="btn primary" data-action="sb-save">Speichern</button></div>`,
  })
}
registerModal('sb-edit', sheetModal, { module: MODULE })

async function sheetPdf(o) {
  const data = akteData()
  const tech = techOf(app.data.objektordner?.tech || [], o.id)
  return pdfBlob(stammblattDocument({ object: o, contacts: contactsOf(o), areas: servedAreas(o, data).map((a) => BEREICHE[a].label), tech, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) }))
}

// ---------------------------------------------------------------- Foto-Doku (am Handy)

function docModal(c, m) {
  const list = objectChoices(objects(), '').filter((o) => !o.archived)
  const o = objOf(m.objectId)
  const areas = o ? servedAreas(o, akteData()).filter((a) => DOC_BEREICHE.includes(a)) : []
  const area = m.area && DOC_BEREICHE.includes(m.area) ? m.area : areas[0] || 'sonstiges'
  return modalFrame({
    title: 'Foto-Doku',
    subtitle: 'Fotos und kurzer Text, abgelegt in der Objektakte beim richtigen Bereich',
    body: `<div class="form-grid">
        <label class="field"><span>Objekt</span><select id="od-obj">${options(list.map((x) => [x.id, x.name]), m.objectId || list[0]?.id)}</select></label>
        <label class="field"><span>Bereich</span><select id="od-area">${options(DOC_BEREICHE.map((a) => [a, BEREICHE[a].label]), area)}</select></label>
        <label class="field"><span>Datum</span><input type="date" id="od-date" value="${esc(todayISO())}"></label>
        <label class="field wide"><span>Fotos (Kamera oder Galerie, bis zu 10)</span><input type="file" id="od-files" accept="image/*" multiple></label>
        <label class="field wide"><span>Was ist zu sehen?</span><textarea id="od-text" rows="3" maxlength="2000" placeholder="z. B. Gehweg geräumt und gestreut, Rigole beim Eingang frei"></textarea></label>
      </div>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="od-save">Speichern</button></div>`,
  })
}
registerModal('od-new', docModal, { module: MODULE })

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
    app.ui.ooQ = ''
    app.ui.modal = null
    app.ui.view = 'objektordner'
    renderNow()
  },
  // Bereich der Akte öffnen: die Seite des Bereichs, gleich mit diesem Objekt
  'oo-area': (el) => {
    app.ui.okObj = el.dataset.object
    app.ui.view = el.dataset.view
    renderNow()
  },
  'od-area': (el) => {
    app.ui.odArea = el.dataset.area || ''
    renderNow()
  },
  'od-photo': (el) => openFile(D().docs.find((d) => d.id === el.dataset.id)?.photos?.[Number(el.dataset.i)]),
  'sb-pdf': async (el) => {
    const o = objOf(el.dataset.id)
    if (!o) return
    try {
      download(stammblattPdfName(o), await sheetPdf(o))
    } catch {
      toast('Das PDF konnte nicht erstellt werden.')
    }
  },
  'sb-edit': (el) => {
    if (!objEditable()) return toast('Ändern nur mit Recht auf Objekte (Planung oder Verwaltung).')
    if (!objOf(el.dataset.id)) return
    openModal({ type: 'sb-edit', id: el.dataset.id, fresh: el.dataset.fresh === '1' })
  },
  'sb-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'sb-edit' || !objEditable()) return
    const o = objOf(m.id)
    if (!o) return closeModal()
    const input = Object.fromEntries(SHEET_GROUPS.flatMap(([, f]) => f).map(([k]) => [k, val(`sb-${k}`)]))
    const sheet = cleanSheet(input)
    const problem = sheetProblem(sheet)
    if (problem) return toast(problem)
    const person = { name: val('sb-c-name').trim(), role: val('sb-c-role').trim(), phone: val('sb-c-phone').trim(), email: val('sb-c-email').trim() }
    const add = person.name || person.phone || person.email ? [person] : []
    const cProblem = contactsProblem(add)
    if (cProblem) return toast(cProblem)
    let next = { ...o, sheet: { ...sheet, updatedAt: new Date().toISOString(), updatedBy: by() } }
    if (add.length) next = withContacts(next, [...contactsOf(o), ...add], () => uid('p'))
    app.data.objects = app.data.objects.map((x) => (x.id === o.id ? next : x))
    persist()
    closeModal()
    if (m.fresh) {
      // neues Objekt: weiter in der Akte, dort steht, was noch fehlt
      app.ui.ooObj = o.id
      app.ui.view = 'objektordner'
    }
    renderNow()
    toast(m.fresh ? `Stammdatenblatt gespeichert. In der Objektakte steht, was bei ${o.name} noch fehlt.` : 'Stammdatenblatt gespeichert.')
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
  'od-new': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'od-new', objectId: el.dataset.obj || app.ui.ooObj || '', area: el.dataset.area || '' })
  },
  'od-save': async () => {
    const m = app.ui.modal
    if (m?.type !== 'od-new' || !editable()) return toast(NO_EDIT)
    const objectId = val('od-obj')
    const o = objOf(objectId)
    const files = [...(document.getElementById('od-files')?.files || [])].slice(0, 10)
    const text = val('od-text')
    if (!o) return toast('Bitte ein Objekt wählen.')
    if (!files.length && !text.trim()) return toast('Bitte Fotos wählen oder kurz beschreiben.')
    const id = uid('od')
    const photos = []
    for (const [i, file] of files.entries()) {
      const ext = (String(file.name).match(/\.(\w{2,5})$/)?.[1] || 'jpg').toLowerCase()
      const meta = await storeFile(file, `objektordner/${safeName(o.name || o.id)}_${o.id}/doku/${id}_${i + 1}.${ext}`, { image: true, maxMb: 20 })
      if (meta) photos.push(meta)
    }
    const entry = docEntry({ id, objectId, area: val('od-area'), date: val('od-date'), text, photos, by: by() })
    if (!entry) return toast('Die Fotos konnten nicht gespeichert werden.')
    D().docs.push(entry)
    persist()
    closeModal()
    renderNow()
    toast(`Foto-Doku gespeichert: ${o.name}, ${BEREICHE[entry.area].label}${photos.length ? `, ${photos.length} ${photos.length === 1 ? 'Foto' : 'Fotos'}` : ''}.`)
  },
  'od-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`od-del:${el.dataset.id}`)) return
    const d = D().docs.find((x) => x.id === el.dataset.id)
    for (const p of d?.photos || []) removeFile(p)
    D().docs = D().docs.filter((x) => x.id !== el.dataset.id)
    persist()
    toast('Foto-Doku gelöscht.')
    renderNow()
  },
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

