// Formulare & Protokolle (Objektservice → Formulare, Kürzel frm-): eigene Vorlagen mit Feldern gestalten (auch aus
// Vorgaben), je Objekt ausfüllen (Ja/Nein, Bewertung, Text, Zahl, Auswahl, Datum, Fotos, Unterschrift), abschließen mit
// Ergebnis und Mängeln, PDF. Mängel lassen sich als Aufgabe weitergeben. Rechenkern: core/formulare.js, PDF:
// export/formular-pdf.js, Dateien: ui/files.js. Gespeichert in formulare/formulare.json (Fotos unter formulare/fotos/).

import { aufgabenTask } from './formulare-hooks.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { cleanValue, closeEntry, defects, FIELD_TYPES, filterEntries, KINDS, missingRequired, newEntry, newTemplate, normalizeField, PRESETS, saveTemplate, scoreOf, templateProblem, templatesFor, valueText } from '../../core/formulare.js'
import { formDocument, formPdfName } from '../../export/formular-pdf.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { fileBlob, openFile, removeFile, safeName, storeFile } from '../files.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'
import { clearSignatures, signatureField, signatureSvg } from '../signature.js'
import { fotoKiBlock, registerFotoKi } from '../foto-ki.js'

// KI-Befund zum Foto eines Felds: vorher/nachher = erstes und letztes Foto; übernommen in die Anmerkung
registerFotoKi('frm', {
  photos: (m, vergleich, fieldId) => {
    const list = m.draft?.photos?.[fieldId] || []
    return vergleich ? [list[0], list.at(-1)] : [list.at(-1)]
  },
  area: (m) => m.draft?.name || '',
  apply: (m, text) => {
    readEntry(m)
    m.draft.note = [m.draft.note, text].filter(Boolean).join('\n')
  },
  damage: (m, fieldId) => ({ objectId: m.draft?.objectId || '', date: m.draft?.date, photos: (m.draft?.photos?.[fieldId] || []).slice(-1) }),
})

const MODULE = 'formulare'
const D = () => {
  const d = (app.data.formulare ||= { schema: 1, templates: [], entries: [] })
  d.templates ||= []
  d.entries ||= []
  return d
}
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || ''
const tplOf = (id) => D().templates.find((t) => t.id === id)
const entryOf = (id) => D().entries.find((e) => e.id === id)
const NO_EDIT = 'Ausfüllen und gestalten nur mit Recht auf „Formulare & Protokolle“.'

// ---------------------------------------------------------------- Ansicht

function listView() {
  const d = D()
  const tab = app.ui.frmTab === 'vorlagen' ? 'vorlagen' : 'formulare'
  const ed = editable()
  const tabs = `<div class="tabs" role="tablist">${[['formulare', 'Ausgefüllt'], ['vorlagen', `Vorlagen (${d.templates.filter((t) => t.active !== false).length})`]].map(([id, label]) => `<button class="tab" role="tab" data-action="frm-tab" data-tab="${id}" aria-selected="${tab === id}">${esc(label)}</button>`).join('')}</div>`
  let body
  if (tab === 'vorlagen') {
    const rows = d.templates
      .map((t) => {
        const ask = app.ui.confirm === `frm-tpl-del:${t.id}`
        return `<tr class="${t.active === false ? 'muted' : ''}"><td><strong>${esc(t.name)}</strong>${t.active === false ? ' <span class="pill">aus</span>' : ''}<br><span class="muted">${esc(KINDS[t.kind] || '')} · ${t.fields.filter((f) => f.type !== 'abschnitt').length} Felder · Fassung ${t.version || 1}${(t.objectIds || []).length ? ` · ${t.objectIds.length} ${t.objectIds.length === 1 ? 'Objekt' : 'Objekte'}` : ' · alle Objekte'}</span></td>
          <td class="actions-cell">${ed ? `<button class="btn small" data-action="frm-tpl-edit" data-id="${esc(t.id)}">Bearbeiten</button> <button class="btn small ghost" data-action="frm-tpl-del" data-id="${esc(t.id)}">${ask ? 'Wirklich ausschalten?' : t.active === false ? 'Einschalten' : 'Ausschalten'}</button>` : ''}</td></tr>`
      })
      .join('')
    body = `${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Vorlage</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="empty">Noch keine Vorlage.</p>'}
      ${ed ? `<div class="filters"><button class="btn primary" data-action="frm-tpl-edit">${ICON.plus} Neue Vorlage</button>${PRESETS.map((p, i) => `<button class="btn small" data-action="frm-tpl-preset" data-i="${i}">${ICON.plus} ${esc(p.name)}</button>`).join('')}</div>` : ''}`
  } else {
    const f = { objectId: app.ui.frmObj || '', templateId: app.ui.frmTpl || '', status: app.ui.frmStatus || '' }
    const list = filterEntries(d.entries, f)
    const objs = [...new Set(d.entries.map((e) => e.objectId).filter(Boolean))].map((id) => [id, objName(id) || id]).sort((a, b) => a[1].localeCompare(b[1], 'de'))
    const rows = list
      .slice(0, 200)
      .map((e) => {
        const def = defects(e)
        return `<tr class="clickable" data-action="frm-fill" data-id="${esc(e.id)}"><td><strong>${esc(e.name)}</strong><br><span class="muted">${esc(objName(e.objectId) || 'ohne Objekt')} · ${esc(formatDate(e.date, { year: true }))}</span></td>
          <td>${e.status === 'abgeschlossen' ? '<span class="pill ok">abgeschlossen</span>' : '<span class="pill warning">Entwurf</span>'}</td>
          <td>${e.score ? `${e.score.pct} % in Ordnung` : ''}${def.length ? `<br><span class="warn-text">${def.length} ${def.length === 1 ? 'Mangel' : 'Mängel'}</span>` : ''}</td></tr>`
      })
      .join('')
    body = `<div class="filters">
        <label class="field inline"><span>Objekt</span><select id="frm-f-obj" data-change="frm-filter">${options([['', 'alle'], ...objs], f.objectId)}</select></label>
        <label class="field inline"><span>Vorlage</span><select id="frm-f-tpl" data-change="frm-filter">${options([['', 'alle'], ...d.templates.map((t) => [t.id, t.name])], f.templateId)}</select></label>
        <label class="field inline"><span>Stand</span><select id="frm-f-status" data-change="frm-filter">${options([['', 'alle'], ['entwurf', 'Entwurf'], ['abgeschlossen', 'abgeschlossen']], f.status)}</select></label>
      </div>
      ${rows ? `<div class="table-wrap"><table class="data frm-table"><thead><tr><th>Formular</th><th>Stand</th><th>Ergebnis</th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="empty">${d.templates.length ? 'Noch kein ausgefülltes Formular.' : 'Zuerst unter „Vorlagen“ eine Vorlage anlegen (oder eine Vorgabe übernehmen).'}</p>`}`
  }
  return `<div class="section-head"><div><h2>Formulare & Protokolle</h2>
      <p>Eigene Checklisten, Abnahme- und Kontrollprotokolle: Vorlage mit Feldern gestalten, je Objekt am Handy oder im Büro ausfüllen – mit Fotos und Unterschrift, als PDF.</p></div>
      <div class="actions">${ed && D().templates.some((t) => t.active !== false) ? `<button class="btn primary" data-action="frm-new">${ICON.plus} Formular ausfüllen</button>` : ''}</div></div>
    ${tabs}${body}`
}

registerView({
  id: 'formulare',
  order: 92,
  label: 'Formulare',
  group: 'service',
  section: 'objekte',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M6 3.5h12v17H6z"/><path d="M9 8h6M9 11.5h6"/><path d="m9 15.5 1.5 1.5 3-3"/>',
  text: 'Checklisten, Abnahme- und Kontrollprotokolle selbst gestalten',
  render: listView,
})

// ---------------------------------------------------------------- Neues Formular: Vorlage und Objekt wählen

function newModal(c, m) {
  const objects = (app.data.objects || []).filter((o) => !o.archived)
  const objectId = m.objectId ?? app.ui.frmObj ?? ''
  const tpls = templatesFor(D().templates, objectId)
  return modalFrame({
    title: 'Formular ausfüllen',
    body: `<div class="form-grid">
        <label class="field wide"><span>Objekt</span><select id="frm-n-obj" data-change="frm-n-redraw">${options([['', '– ohne Objekt –'], ...objects.map((o) => [o.id, o.name]).sort((a, b) => a[1].localeCompare(b[1], 'de'))], objectId)}</select></label>
        <label class="field wide"><span>Vorlage</span><select id="frm-n-tpl">${options(tpls.map((t) => [t.id, `${t.name} (${KINDS[t.kind] || ''})`]), m.templateId || tpls[0]?.id || '')}</select></label>
        <label class="field"><span>Datum</span><input type="date" id="frm-n-date" value="${esc(m.date || todayISO())}"></label>
      </div>${tpls.length ? '' : '<p class="note">Für dieses Objekt gibt es keine Vorlage.</p>'}`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="frm-n-start" ${tpls.length ? '' : 'disabled'}>Ausfüllen</button></div>`,
  })
}
registerModal('frm-new', newModal, { module: MODULE })

// ---------------------------------------------------------------- Ausfüllen

const fid = (f) => `frm-v-${f.id}`
function fieldHtml(f, e, dis) {
  const v = e.values?.[f.id]
  const req = f.required ? ' <span class="muted">(Pflicht)</span>' : ''
  const label = `${esc(f.label)}${req}`
  const hint = f.hint ? `<small class="muted">${esc(f.hint)}</small>` : ''
  switch (f.type) {
    case 'abschnitt':
      return `<h3 class="frm-section">${esc(f.label)}</h3>`
    case 'langtext':
      return `<label class="field wide"><span>${label}</span><textarea id="${fid(f)}" rows="3" ${dis}>${esc(v ?? '')}</textarea>${hint}</label>`
    case 'zahl':
      return `<label class="field"><span>${label}${f.unit ? ` (${esc(f.unit)})` : ''}</span><input type="text" inputmode="decimal" id="${fid(f)}" value="${esc(v === undefined ? '' : String(v).replace('.', ','))}" ${dis}>${hint}</label>`
    case 'datum':
      return `<label class="field"><span>${label}</span><input type="date" id="${fid(f)}" value="${esc(v || '')}" ${dis}>${hint}</label>`
    case 'auswahl':
      return `<label class="field"><span>${label}</span><select id="${fid(f)}" ${dis}>${options([['', '–'], ...(f.options || []).map((o) => [o, o])], v || '')}</select>${hint}</label>`
    case 'janein':
      return `<fieldset class="frm-choice wide"><legend>${label}</legend>${[['ja', 'Ja'], ['nein', 'Nein'], ['na', 'entfällt']].map(([k, l]) => `<label class="check"><input type="radio" name="${fid(f)}" value="${k}" ${v === k ? 'checked' : ''} ${dis}><span>${l}</span></label>`).join('')}${hint}</fieldset>`
    case 'bewertung':
      return `<fieldset class="frm-choice wide"><legend>${label}</legend>${[1, 2, 3, 4, 5].map((n) => `<label class="check"><input type="radio" name="${fid(f)}" value="${n}" ${Number(v) === n ? 'checked' : ''} ${dis}><span>${n}</span></label>`).join('')}<small class="muted">1 = schlecht, 5 = sehr gut</small></fieldset>`
    case 'foto': {
      const list = e.photos?.[f.id] || []
      const ki = !dis && list.length ? fotoKiBlock(`frm:${f.id}`, { vergleich: list.length >= 2, label: list.length >= 2 ? 'Erstes und letztes Foto vergleichen (KI)' : 'Foto mit KI prüfen' }) : ''
      return `<div class="field wide frm-photos"><span>${label}</span><div class="filters">${list.map((p, i) => `<span class="pill"><button type="button" class="link-btn" data-action="frm-photo-open" data-f="${esc(f.id)}" data-i="${i}">${ICON.camera} Foto ${i + 1}</button>${dis ? '' : ` <button type="button" class="btn small ghost" data-action="frm-photo-del" data-f="${esc(f.id)}" data-i="${i}" aria-label="Foto ${i + 1} entfernen">${ICON.close}</button>`}</span>`).join('')}${dis ? '' : `<label class="btn small">${ICON.camera} Foto<input type="file" accept="image/*" capture="environment" data-change="frm-photo" data-f="${esc(f.id)}" hidden></label>`}</div>${hint}${ki}</div>`
    }
    case 'unterschrift': {
      const s = e.signatures?.[f.id]
      if (s?.svg && (dis || !app.ui.modal?.resign?.[f.id])) return `<div class="field wide"><span>${label}</span><div class="frm-sig">${s.svg}</div><span class="muted">${esc(s.name || '')}</span>${dis ? '' : ` <button type="button" class="btn small ghost" data-action="frm-resign" data-f="${esc(f.id)}">Neu unterschreiben</button>`}</div>`
      return `<div class="field wide">${signatureField(`frm-sig-${f.id}`, f.label)}<label class="field"><span>Name</span><input type="text" id="frm-sig-name-${esc(f.id)}" value="${esc(s?.name || '')}"></label></div>`
    }
    default:
      return `<label class="field wide"><span>${label}</span><input type="text" id="${fid(f)}" value="${esc(v ?? '')}" ${dis}>${hint}</label>`
  }
}

/** Werte aus dem Dialog in den Entwurf übernehmen. */
function readEntry(m) {
  const e = m.draft
  for (const f of e.fields) {
    if (f.type === 'abschnitt' || f.type === 'foto') continue
    if (f.type === 'unterschrift') {
      const svg = signatureSvg(`frm-sig-${f.id}`)
      const name = document.getElementById(`frm-sig-name-${f.id}`)?.value?.trim()
      if (svg) e.signatures = { ...e.signatures, [f.id]: { name: name || '', svg } }
      else if (name !== undefined && e.signatures?.[f.id]) e.signatures[f.id] = { ...e.signatures[f.id], name }
      continue
    }
    let raw
    if (f.type === 'janein' || f.type === 'bewertung') raw = document.querySelector(`input[name="${fid(f)}"]:checked`)?.value
    else {
      const el = document.getElementById(fid(f))
      if (!el) continue
      raw = el.value
    }
    const v = cleanValue(f, raw)
    if (v === undefined) delete e.values[f.id]
    else e.values[f.id] = v
  }
  const note = document.getElementById('frm-note')
  if (note) e.note = note.value.trim()
  return e
}

function fillModal(c, m) {
  m.draft ||= structuredClone(entryOf(m.id))
  const e = m.draft
  if (!e) return modalFrame({ title: 'Formular', body: '<p>Nicht gefunden.</p>', foot: '<button class="btn" data-action="close-modal">Schließen</button>' })
  const closed = e.status === 'abgeschlossen'
  const ed = editable() && !closed
  const dis = ed ? '' : 'disabled'
  const miss = missingRequired(e)
  const def = defects(e)
  const score = closed ? e.score : scoreOf(e)
  const ask = app.ui.confirm === `frm-del:${e.id}`
  return modalFrame({
    title: e.name,
    subtitle: `${esc(KINDS[e.kind] || 'Formular')} · ${esc(objName(e.objectId) || 'ohne Objekt')} · ${esc(formatDate(e.date, { year: true }))}${closed ? ' · abgeschlossen' : ''}`,
    wide: true,
    body: `<div class="form-grid frm-fields">${e.fields.map((f) => fieldHtml(f, e, dis)).join('')}
        <label class="field wide"><span>Anmerkung</span><textarea id="frm-note" rows="2" ${dis}>${esc(e.note || '')}</textarea></label></div>
      ${score ? `<p class="note">Ergebnis: ${score.ok} von ${score.total} in Ordnung (${score.pct} %)${score.avg ? `, Bewertung im Schnitt ${String(score.avg).replace('.', ',')}` : ''}.</p>` : ''}
      ${def.length ? `<p class="warn-text">Mängel: ${esc(def.join(', '))}</p>` : ''}
      ${!closed && miss.length ? `<p class="muted">Zum Abschließen fehlt noch: ${esc(miss.join(', '))}.</p>` : ''}`,
    foot: `<div class="actions">${editable() && !closed ? `<button class="btn danger" data-action="frm-del" data-id="${esc(e.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}${closed && def.length && canEdit('aufgaben') && !app.readOnly ? `<button class="btn" data-action="frm-task" data-id="${esc(e.id)}">Mängel als Aufgabe</button>` : ''}</div>
      <div class="actions"><button class="btn" data-action="frm-pdf" data-id="${esc(e.id)}">${ICON.download} PDF</button>${ed ? '<button class="btn" data-action="frm-save">Als Entwurf speichern</button><button class="btn primary" data-action="frm-close">Abschließen</button>' : '<button class="btn" data-action="close-modal">Schließen</button>'}</div>`,
  })
}
registerModal('frm-fill', fillModal, { module: MODULE })

function storeDraft(e) {
  const list = D().entries
  const i = list.findIndex((x) => x.id === e.id)
  if (i >= 0) list[i] = structuredClone(e)
  else list.push(structuredClone(e))
  persist()
}

// ---------------------------------------------------------------- Vorlage gestalten

function tplModal(c, m) {
  m.draft ||= m.id ? structuredClone(tplOf(m.id)) : newTemplate(m.preset || { name: '', kind: 'checkliste', fields: [{ type: 'janein', label: '' }] }, { id: uid('frmt'), by: by(), newId: () => uid('f') })
  const t = m.draft
  const objects = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const rows = t.fields
    .map((f, i) => `<li class="frm-tpl-field"><div class="form-grid">
        <label class="field"><span>Art</span><select id="frm-t-type-${i}" data-change="frm-tpl-redraw">${options(Object.entries(FIELD_TYPES), f.type)}</select></label>
        <label class="field wide"><span>Bezeichnung</span><input type="text" id="frm-t-label-${i}" value="${esc(f.label)}" maxlength="120"></label>
        ${f.type === 'auswahl' ? `<label class="field wide"><span>Auswahl (je Zeile eine)</span><textarea id="frm-t-opts-${i}" rows="3">${esc((f.options || []).join('\n'))}</textarea></label>` : ''}
        ${f.type === 'zahl' ? `<label class="field"><span>Einheit</span><input type="text" id="frm-t-unit-${i}" value="${esc(f.unit || '')}" maxlength="20"></label>` : ''}
        ${f.type !== 'abschnitt' ? `<label class="check"><input type="checkbox" id="frm-t-req-${i}" ${f.required ? 'checked' : ''}><span>Pflicht</span></label>` : ''}
      </div><div class="actions"><button type="button" class="btn small ghost" data-action="frm-tpl-move" data-i="${i}" data-d="-1" ${i ? '' : 'disabled'} aria-label="Feld nach oben">↑</button><button type="button" class="btn small ghost" data-action="frm-tpl-move" data-i="${i}" data-d="1" ${i < t.fields.length - 1 ? '' : 'disabled'} aria-label="Feld nach unten">↓</button><button type="button" class="btn small ghost" data-action="frm-tpl-field-del" data-i="${i}">Entfernen</button></div></li>`)
    .join('')
  return modalFrame({
    title: m.id ? 'Vorlage bearbeiten' : 'Neue Vorlage',
    wide: true,
    body: `<div class="form-grid">
        <label class="field wide"><span>Name</span><input type="text" id="frm-t-name" value="${esc(t.name)}" maxlength="100" placeholder="z. B. Abnahmeprotokoll Grundreinigung"></label>
        <label class="field"><span>Art</span><select id="frm-t-kind">${options(Object.entries(KINDS), t.kind)}</select></label>
        <label class="field wide"><span>Beschreibung</span><input type="text" id="frm-t-desc" value="${esc(t.description || '')}" maxlength="200"></label>
      </div>
      <h3>Felder</h3><ol class="frm-tpl-fields">${rows}</ol>
      <div class="filters"><button type="button" class="btn small" data-action="frm-tpl-field-add">${ICON.plus} Feld</button></div>
      <details ${(t.objectIds || []).length ? 'open' : ''}><summary>Nur für bestimmte Objekte (sonst für alle)</summary><ul class="fvt-picks">${objects.map((o) => `<li><label class="check"><input type="checkbox" name="frm-t-obj" value="${esc(o.id)}" ${(t.objectIds || []).includes(o.id) ? 'checked' : ''}><span>${esc(o.name)}</span></label></li>`).join('')}</ul></details>
      ${m.id ? '<p class="muted">Geänderte Felder gelten für neue Formulare; ausgefüllte behalten ihre Fassung.</p>' : ''}`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="frm-tpl-save">Speichern</button></div>`,
  })
}
registerModal('frm-tpl', tplModal, { module: MODULE })

function readTpl(m) {
  const t = m.draft
  if (!document.getElementById('frm-t-name')) return t
  t.name = val('frm-t-name').trim()
  t.kind = val('frm-t-kind')
  t.description = val('frm-t-desc').trim()
  t.fields = t.fields.map((f, i) => {
    const type = document.getElementById(`frm-t-type-${i}`)?.value || f.type
    return normalizeField({ ...f, type, label: document.getElementById(`frm-t-label-${i}`)?.value ?? f.label, required: document.getElementById(`frm-t-req-${i}`)?.checked ?? f.required, options: document.getElementById(`frm-t-opts-${i}`)?.value ?? f.options, unit: document.getElementById(`frm-t-unit-${i}`)?.value ?? f.unit })
  })
  t.objectIds = [...document.querySelectorAll('input[name="frm-t-obj"]:checked')].map((x) => x.value)
  return t
}

// ---------------------------------------------------------------- Aktionen

registerActions({
  'frm-tab': (el) => {
    app.ui.frmTab = el.dataset.tab
    renderNow()
  },
  'frm-filter': () => {
    app.ui.frmObj = val('frm-f-obj')
    app.ui.frmTpl = val('frm-f-tpl')
    app.ui.frmStatus = val('frm-f-status')
    renderNow()
  },
  'frm-new': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'frm-new', objectId: el?.dataset?.object ?? null })
  },
  'frm-n-redraw': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-new') return
    m.objectId = val('frm-n-obj')
    m.date = val('frm-n-date')
    renderModal()
  },
  'frm-n-start': () => {
    if (!editable()) return toast(NO_EDIT)
    const t = tplOf(val('frm-n-tpl'))
    if (!t) return toast('Bitte eine Vorlage wählen.')
    const e = newEntry(t, { id: uid('frm'), objectId: val('frm-n-obj'), date: val('frm-n-date') || todayISO(), by: by() })
    clearSignatures('frm-sig-')
    openModal({ type: 'frm-fill', id: e.id, draft: e, isNew: true })
  },
  'frm-fill': (el) => {
    clearSignatures('frm-sig-')
    openModal({ type: 'frm-fill', id: el.dataset.id })
  },
  'frm-resign': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'frm-fill') return
    readEntry(m)
    m.resign = { ...(m.resign || {}), [el.dataset.f]: true }
    renderModal()
  },
  'frm-photo': async (el) => {
    const m = app.ui.modal
    const file = el.files?.[0]
    if (m?.type !== 'frm-fill' || !file || !editable()) return
    readEntry(m)
    const e = m.draft
    const n = (e.photos?.[el.dataset.f] || []).length + 1
    const meta = await storeFile(file, `formulare/fotos/${e.date.slice(0, 4)}/${e.id}-${safeName(el.dataset.f)}-${n}-${Date.now().toString(36)}.jpg`, { image: true, maxMb: 15 })
    el.value = ''
    if (!meta) return
    e.photos = { ...e.photos, [el.dataset.f]: [...(e.photos?.[el.dataset.f] || []), meta] }
    renderModal()
  },
  'frm-photo-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'frm-fill' || !editable()) return
    readEntry(m)
    const list = [...(m.draft.photos?.[el.dataset.f] || [])]
    const [gone] = list.splice(Number(el.dataset.i), 1)
    m.draft.photos = { ...m.draft.photos, [el.dataset.f]: list }
    if (gone && !entryOf(m.draft.id)?.photos?.[el.dataset.f]?.some((p) => p.path === gone.path)) removeFile(gone)
    renderModal()
  },
  'frm-photo-open': (el) => {
    const m = app.ui.modal
    openFile(m?.draft?.photos?.[el.dataset.f]?.[Number(el.dataset.i)])
  },
  'frm-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-fill' || !editable()) return toast(NO_EDIT)
    storeDraft(readEntry(m))
    clearSignatures('frm-sig-')
    closeModal()
    toast('Als Entwurf gespeichert.')
    renderNow()
  },
  'frm-close': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-fill' || !editable()) return toast(NO_EDIT)
    const r = closeEntry(readEntry(m), { by: by() })
    if (r.problem) {
      renderModal()
      return toast(r.problem)
    }
    storeDraft(r.entry)
    m.draft = structuredClone(r.entry)
    clearSignatures('frm-sig-')
    const def = defects(r.entry)
    toast(`Abgeschlossen${r.entry.score ? `: ${r.entry.score.pct} % in Ordnung` : ''}${def.length ? `, ${def.length} ${def.length === 1 ? 'Mangel' : 'Mängel'}` : ''}.`)
    renderModal()
    renderNow()
  },
  'frm-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`frm-del:${el.dataset.id}`, renderModal)) return
    const e = entryOf(el.dataset.id) || app.ui.modal?.draft
    for (const list of Object.values(e?.photos || {})) for (const p of list) removeFile(p)
    D().entries = D().entries.filter((x) => x.id !== el.dataset.id)
    persist()
    closeModal()
    toast('Formular gelöscht.')
    renderNow()
  },
  'frm-pdf': async (el) => {
    const e = app.ui.modal?.draft?.id === el.dataset.id ? readEntry(app.ui.modal) : entryOf(el.dataset.id)
    if (!e) return
    toast('PDF wird erstellt …')
    const photos = {}
    for (const [f, list] of Object.entries(e.photos || {})) {
      photos[f] = []
      for (const p of list.slice(0, 12)) {
        const blob = await fileBlob(p)
        if (blob) photos[f].push(await new Promise((r) => { const fr = new FileReader(); fr.onload = () => r(fr.result); fr.readAsDataURL(blob) }))
      }
    }
    download(formPdfName(e, objName(e.objectId)), await pdfBlob(formDocument({ entry: e, objectName: objName(e.objectId), photos, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) })))
  },
  'frm-task': (el) => {
    const e = entryOf(el.dataset.id)
    if (!e || !canEdit('aufgaben')) return
    const task = aufgabenTask(e, objName(e.objectId))
    const items = (app.data.aufgaben ||= { schema: 1, items: [], settings: {} }).items
    if (items.some((t) => t.id === task.id)) return toast('Die Aufgabe zu diesen Mängeln gibt es schon.')
    items.push(task)
    persist()
    toast('Aufgabe „Mängel beheben“ angelegt (unter „Aufgaben“).')
  },
  'frm-tpl-edit': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'frm-tpl', id: el?.dataset?.id || '' })
  },
  'frm-tpl-preset': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'frm-tpl', preset: PRESETS[Number(el.dataset.i)] })
  },
  'frm-tpl-redraw': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-tpl') return
    readTpl(m)
    renderModal()
  },
  'frm-tpl-field-add': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-tpl') return
    readTpl(m).fields.push(normalizeField({ type: 'janein', label: '' }, () => uid('f')))
    renderModal()
  },
  'frm-tpl-field-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'frm-tpl') return
    readTpl(m).fields.splice(Number(el.dataset.i), 1)
    renderModal()
  },
  'frm-tpl-move': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'frm-tpl') return
    const f = readTpl(m).fields
    const i = Number(el.dataset.i)
    const j = i + Number(el.dataset.d)
    if (j < 0 || j >= f.length) return
    ;[f[i], f[j]] = [f[j], f[i]]
    renderModal()
  },
  'frm-tpl-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'frm-tpl' || !editable()) return toast(NO_EDIT)
    const t = readTpl(m)
    const problem = templateProblem(t)
    if (problem) return toast(problem)
    const old = tplOf(t.id)
    const saved = saveTemplate(old, t, { by: by() })
    const list = D().templates
    const i = list.findIndex((x) => x.id === t.id)
    if (i >= 0) list[i] = saved
    else list.push(saved)
    persist()
    closeModal()
    app.ui.frmTab = 'vorlagen'
    toast(`Vorlage „${saved.name}“ gespeichert${old && saved.version > (old.version || 1) ? ` (Fassung ${saved.version})` : ''}.`)
    renderNow()
  },
  'frm-tpl-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const t = tplOf(el.dataset.id)
    if (!t) return
    if (t.active !== false && !confirmStep(`frm-tpl-del:${t.id}`)) return
    t.active = t.active === false
    persist()
    renderNow()
  },
})
