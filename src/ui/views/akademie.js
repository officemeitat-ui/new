// Schulungsakademie (Personal → Akademie, Kürzel aka-): Kurse (Arten unter „Unterweisungen & Fristen“ mit academy.on) mit
// Stand der Teilnehmenden und Zertifikaten als PDF, Lernpfade mit Fortschritt je Person, Qualifikationen aus bestandenen
// Kursen in die Stammdaten übernehmen. Inhalt, Video und Fragen eines Kurses bearbeitet der Editor der Unterweisung am Handy
// (views/trainings.js, „Inhalt & Fragen“). Rechenkern: core/akademie.js, Zertifikat: export/zertifikat-pdf.js.
// Gespeichert in unterweisungen/unterweisungen.json (types[].academy, settings.academy.paths).

import { academyOf, certificateData, courseState, courses, courseStats, LEVELS, pathProblem, pathProgress, pathsOf, skillSuggestions } from '../../core/akademie.js'
import { todayISO } from '../../core/dates.js'
import { emptyTrainings, TRAINING_DEFAULTS } from '../../core/trainings.js'
import { certificateDocument, certificatePdfName } from '../../export/zertifikat-pdf.js'
import { app, canEdit, closeModal, confirmStep, ensureAction, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'

const MODULE = 'unterweisungen'
const doc = () => {
  const d = (app.data.unterweisungen ||= emptyTrainings())
  d.records ||= []
  d.settings ||= {}
  return d
}
const editable = () => canEdit(MODULE) && !app.readOnly
const staff = () => (app.data.employees || []).filter((e) => !e.exitDate || e.exitDate >= todayISO()).sort((a, b) => a.name.localeCompare(b.name, 'de'))
const typeOf = (id) => (doc().types?.length ? doc().types : TRAINING_DEFAULTS).find((t) => t.id === id)
const de = (iso) => (iso ? iso.split('-').reverse().join('.') : '')
const NO_EDIT = 'Ändern nur mit Recht auf „Unterweisungen & Fristen“.'
const STATE = { bestanden: ['ok', 'bestanden'], bald: ['warning', 'läuft bald ab'], abgelaufen: ['error', 'abgelaufen'], offen: ['', 'offen'] }

/** Arten in die Datei holen (solange nur die Vorgaben gelten, stehen sie nicht in der Datei). */
function ensureTypes() {
  const d = doc()
  if (!d.types?.length) d.types = structuredClone(TRAINING_DEFAULTS)
  return d.types
}

function akaView() {
  const tab = ['kurse', 'pfade', 'qualifikationen'].includes(app.ui.akaTab) ? app.ui.akaTab : 'kurse'
  const today = todayISO()
  const ed = editable()
  const list = courses(doc())
  const tabs = `<div class="tabs" role="tablist">${[['kurse', `Kurse (${list.length})`], ['pfade', 'Lernpfade'], ['qualifikationen', 'Qualifikationen']].map(([id, label]) => `<button class="tab" role="tab" data-action="aka-tab" data-tab="${id}" aria-selected="${tab === id}">${esc(label)}</button>`).join('')}</div>`
  let body = ''
  if (tab === 'kurse') {
    body = list.length
      ? `<div class="aka-courses">${list
          .map((t) => {
            const a = academyOf(t)
            const s = courseStats(t, doc(), staff(), today)
            const open = app.ui.akaOpen === t.id
            const rows = open
              ? s.rows
                  .map((r) => `<tr><td>${esc(r.emp.name)}</td><td><span class="pill ${STATE[r.state][0]}">${esc(STATE[r.state][1])}</span>${r.until ? ` <span class="muted">bis ${esc(de(r.until))}</span>` : ''}</td><td>${r.record && a.certificate && r.state !== 'offen' ? `<button class="btn small" data-action="aka-cert" data-type="${esc(t.id)}" data-emp="${esc(r.emp.id)}">${ICON.download} Zertifikat</button>` : ''}</td></tr>`)
                  .join('')
              : ''
            return `<section class="card aka-course"><div class="aka-head"><div><h3>${esc(t.name)}</h3><p class="muted">${esc(a.category)} · ${esc(LEVELS[a.level])}${a.minutes ? ` · ${a.minutes} Min.` : ''}${a.skill ? ` · Qualifikation „${esc(a.skill)}“` : ''}${t.online?.on ? ' · am Handy' : ''}</p></div>
              <div class="aka-pct">${s.pct === null ? '–' : `${s.pct} %`}<small class="muted">${s.passed} von ${s.total}</small></div></div>
              ${a.description ? `<p>${esc(a.description)}</p>` : ''}
              <div class="filters"><button class="btn small" data-action="aka-open" data-id="${esc(t.id)}" aria-expanded="${open}">Teilnehmende</button>${ed ? `<button class="btn small" data-action="aka-course" data-id="${esc(t.id)}">Einstellen</button><button class="btn small" data-action="aka-content" data-type="${esc(t.id)}">Inhalt & Fragen</button>` : ''}${a.certificate && s.passed ? `<button class="btn small" data-action="aka-cert-all" data-type="${esc(t.id)}">${ICON.download} Alle Zertifikate</button>` : ''}</div>
              ${open ? (rows ? `<div class="table-wrap"><table class="data"><tbody>${rows}</tbody></table></div>` : '<p class="muted">Noch niemand zugewiesen oder bestanden.</p>') : ''}</section>`
          })
          .join('')}</div>`
      : '<p class="empty">Noch kein Kurs. Ein Kurs ist eine Schulung mit Inhalt, Video und Verständnisfragen am Handy, mit Zertifikat und auf Wunsch einer Qualifikation für die Einteilung.</p>'
    if (ed) body += `<div class="filters"><button class="btn primary" data-action="aka-course">${ICON.plus} Kurs anlegen</button></div>`
  } else if (tab === 'pfade') {
    const paths = pathsOf(doc())
    body = paths.length
      ? paths
          .map((p) => {
            const members = staff().filter((e) => (p.members || []).includes(e.id))
            const ask = app.ui.confirm === `aka-path-del:${p.id}`
            return `<section class="card aka-path"><div class="aka-head"><div><h3>${esc(p.name)}</h3><p class="muted">${(p.typeIds || []).map((id) => esc(typeOf(id)?.name || id)).join(' → ')}</p></div>${ed ? `<div class="actions"><button class="btn small" data-action="aka-path" data-id="${esc(p.id)}">Bearbeiten</button><button class="btn small ghost" data-action="aka-path-del" data-id="${esc(p.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button></div>` : ''}</div>
              ${members.length ? `<ul class="aka-progress">${members.map((e) => { const pr = pathProgress(p, e, doc(), today); return `<li><span>${esc(e.name)}</span><span class="aka-bar" role="img" aria-label="${pr.pct} %"><span style="width:${pr.pct}%"></span></span><span class="muted">${pr.done}/${pr.total}${pr.next ? ` · als Nächstes: ${esc(pr.next.name)}` : ' · fertig'}</span></li>` }).join('')}</ul>` : '<p class="muted">Noch niemand im Lernpfad.</p>'}</section>`
          })
          .join('')
      : '<p class="empty">Noch kein Lernpfad. Beispiel: „Einarbeitung“ mit Sicherheitsunterweisung, Reinigungsmittel und Hygiene in fester Reihenfolge.</p>'
    if (ed) body += `<div class="filters"><button class="btn primary" data-action="aka-path">${ICON.plus} Lernpfad anlegen</button></div>`
  } else {
    const sug = skillSuggestions(doc(), staff(), today)
    const canStaff = canEdit('stammdaten') && !app.readOnly
    body = sug.length
      ? `<p>Diese Personen haben einen Kurs bestanden, der eine Qualifikation vergibt, die bei ihnen noch nicht eingetragen ist. Erst eingetragen setzt die Einteilung sie auf Leistungen mit dieser Qualifikation.</p><div class="table-wrap"><table class="data"><thead><tr><th>Person</th><th>Qualifikation</th><th>aus Kurs</th><th></th></tr></thead><tbody>${sug.map((x) => `<tr><td>${esc(x.emp.name)}</td><td>${esc(x.skill)}</td><td>${esc(x.type.name)}</td><td>${canStaff ? `<button class="btn small primary" data-action="aka-skill" data-emp="${esc(x.emp.id)}" data-skill="${esc(x.skill)}">Eintragen</button>` : ''}</td></tr>`).join('')}</tbody></table></div>${canStaff ? '' : '<p class="muted">Eintragen darf, wer die Mitarbeitenden bearbeitet.</p>'}`
      : '<p class="empty">Alle Qualifikationen aus bestandenen Kursen sind eingetragen.</p>'
  }
  return `<div class="section-head"><div><h2>Schulungsakademie</h2><p>Kurse mit Inhalt, Video und Fragen am Handy, Zertifikate, Lernpfade für die Einarbeitung und Qualifikationen für die Einteilung.</p></div></div>${tabs}${body}`
}

registerView({
  id: 'akademie',
  order: 47,
  label: 'Akademie',
  group: 'stamm',
  section: 'personal',
  module: MODULE,
  noWeek: true,
  icon: '<path d="m3 9 9-4.5L21 9l-9 4.5z"/><path d="M7 11v4.5c1.5 1.3 3 2 5 2s3.5-.7 5-2V11"/><path d="M21 9v5"/>',
  text: 'Kurse, Lernpfade, Zertifikate und Qualifikationen',
  render: akaView,
})

// ---------------------------------------------------------------- Dialoge

function courseModal(c, m) {
  const t = m.id ? typeOf(m.id) : null
  const a = academyOf(t || { academy: { on: true } })
  const who = t?.who || 'optional'
  const skills = [...new Set([...(app.data.skills || []).map((s) => (typeof s === 'string' ? s : s.name)), ...(app.data.employees || []).flatMap((e) => e.skills || [])].filter(Boolean))].sort((x, y) => x.localeCompare(y, 'de'))
  return modalFrame({
    title: t ? `Kurs: ${t.name}` : 'Kurs anlegen',
    body: `<div class="form-grid">
        <label class="field wide"><span>Name</span><input type="text" id="aka-name" maxlength="100" value="${esc(t?.name || '')}" placeholder="z. B. Glasreinigung Grundkurs"></label>
        <label class="field"><span>Kategorie</span><input type="text" id="aka-cat" maxlength="40" value="${esc(a.category === 'Allgemein' && !t ? '' : a.category)}" placeholder="z. B. Glas, Hygiene, Maschinen"></label>
        <label class="field"><span>Stufe</span><select id="aka-level">${options(Object.entries(LEVELS), a.level)}</select></label>
        <label class="field"><span>Dauer (Minuten)</span><input type="number" id="aka-min" min="0" max="600" value="${a.minutes || ''}"></label>
        <label class="field"><span>Gültig (Monate, 0 = unbegrenzt)</span><input type="number" id="aka-months" min="0" max="120" value="${esc(String(t?.months ?? 0))}"></label>
        <label class="field"><span>Für wen</span><select id="aka-who">${options([['optional', 'zugewiesene Personen'], ['alle', 'Pflicht für alle'], ...skills.map((s) => [`skill:${s}`, `Pflicht mit Qualifikation ${s}`])], who)}</select></label>
        <label class="field"><span>Vergibt Qualifikation</span><input type="text" id="aka-skill" list="aka-skills" maxlength="40" value="${esc(a.skill)}" placeholder="leer: keine"><datalist id="aka-skills">${skills.map((s) => `<option value="${esc(s)}">`).join('')}</datalist></label>
        <label class="field wide"><span>Beschreibung</span><textarea id="aka-desc" rows="2" maxlength="500">${esc(a.description)}</textarea></label>
        <label class="check wide"><input type="checkbox" id="aka-cert" ${a.certificate ? 'checked' : ''}><span>Zertifikat als PDF</span></label>
      </div><p class="muted">Inhalt, Video und Verständnisfragen danach unter „Inhalt & Fragen“ (wie die Unterweisung am Handy).</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="aka-course-save">Speichern</button></div>`,
  })
}
registerModal('aka-course', courseModal, { module: MODULE })

function pathModal(c, m) {
  const p = (m.draft ||= m.id ? structuredClone(pathsOf(doc()).find((x) => x.id === m.id)) : { id: uid('lp'), name: '', typeIds: [], members: [] })
  const all = courses(doc())
  return modalFrame({
    title: m.id ? `Lernpfad: ${p.name}` : 'Lernpfad anlegen',
    body: `<div class="form-grid"><label class="field wide"><span>Name</span><input type="text" id="aka-p-name" maxlength="80" value="${esc(p.name)}" placeholder="z. B. Einarbeitung Unterhaltsreinigung"></label></div>
      <h3>Kurse in dieser Reihenfolge</h3><p class="muted">Angehakt = im Lernpfad; die Reihenfolge ist die der Liste.</p>
      <ul class="fvt-picks">${all.map((t) => `<li><label class="check"><input type="checkbox" name="aka-p-type" value="${esc(t.id)}" ${p.typeIds.includes(t.id) ? 'checked' : ''}><span>${esc(t.name)}</span></label></li>`).join('') || '<li class="muted">Zuerst Kurse anlegen.</li>'}</ul>
      <h3>Teilnehmende</h3><ul class="fvt-picks">${staff().map((e) => `<li><label class="check"><input type="checkbox" name="aka-p-emp" value="${esc(e.id)}" ${(p.members || []).includes(e.id) ? 'checked' : ''}><span>${esc(e.name)}</span></label></li>`).join('')}</ul>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="aka-path-save">Speichern</button></div>`,
  })
}
registerModal('aka-path', pathModal, { module: MODULE })

async function certificates(typeId, empIds) {
  const t = typeOf(typeId)
  const company = app.data.fakturierung?.settings?.sender?.name || app.config.brand?.name || ''
  const list = empIds
    .map((id) => (app.data.employees || []).find((e) => e.id === id))
    .filter(Boolean)
    .map((emp) => ({ emp, st: courseState(t, emp, doc(), todayISO()) }))
    .filter((x) => x.st.record && x.st.state !== 'offen')
    .map((x) => certificateData({ record: x.st.record, type: t, emp: x.emp, company }))
  if (!list.length) return toast('Kein bestandener Kurs für ein Zertifikat.')
  toast('Zertifikat wird erstellt …')
  download(certificatePdfName(list), await pdfBlob(certificateDocument(list, { brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) })))
}

// ---------------------------------------------------------------- Aktionen

registerActions({
  'aka-tab': (el) => {
    app.ui.akaTab = el.dataset.tab
    renderNow()
  },
  'aka-open': (el) => {
    app.ui.akaOpen = app.ui.akaOpen === el.dataset.id ? '' : el.dataset.id
    renderNow()
  },
  'aka-course': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'aka-course', id: el?.dataset?.id || '' })
  },
  'aka-course-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'aka-course' || !editable()) return toast(NO_EDIT)
    const name = val('aka-name').trim()
    if (!name) return toast('Bitte dem Kurs einen Namen geben.')
    const types = ensureTypes()
    let t = m.id ? types.find((x) => x.id === m.id) : null
    if (!t) {
      t = { id: uid('kurs'), name, months: 0, who: 'optional', active: true }
      types.push(t)
    }
    Object.assign(t, {
      name,
      months: Math.max(0, Math.round(Number(val('aka-months')) || 0)),
      who: val('aka-who') || 'optional',
      academy: { on: true, category: val('aka-cat').trim(), level: val('aka-level'), minutes: Number(val('aka-min')) || 0, skill: val('aka-skill').trim(), description: val('aka-desc').trim(), certificate: document.getElementById('aka-cert').checked },
    })
    persist()
    closeModal()
    toast(`Kurs „${name}“ gespeichert. Inhalt und Fragen unter „Inhalt & Fragen“.`)
    renderNow()
  },
  'aka-content': async (el) => {
    if (!editable()) return toast(NO_EDIT)
    const action = await ensureAction('uo-edit')
    if (action) action({ dataset: { type: el.dataset.type } })
  },
  'aka-cert': (el) => certificates(el.dataset.type, [el.dataset.emp]),
  'aka-cert-all': (el) => {
    const t = typeOf(el.dataset.type)
    certificates(el.dataset.type, courseStats(t, doc(), staff(), todayISO()).rows.map((r) => r.emp.id))
  },
  'aka-path': (el) => {
    if (!editable()) return toast(NO_EDIT)
    openModal({ type: 'aka-path', id: el?.dataset?.id || '' })
  },
  'aka-path-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'aka-path' || !editable()) return toast(NO_EDIT)
    const order = courses(doc()).map((t) => t.id)
    const p = { ...m.draft, name: val('aka-p-name').trim(), typeIds: [...document.querySelectorAll('input[name="aka-p-type"]:checked')].map((x) => x.value).sort((a, b) => order.indexOf(a) - order.indexOf(b)), members: [...document.querySelectorAll('input[name="aka-p-emp"]:checked')].map((x) => x.value) }
    const problem = pathProblem(p)
    if (problem) return toast(problem)
    const d = doc()
    d.settings.academy = { ...(d.settings.academy || {}), paths: [...pathsOf(d).filter((x) => x.id !== p.id), p] }
    persist()
    closeModal()
    toast(`Lernpfad „${p.name}“ gespeichert.`)
    renderNow()
  },
  'aka-path-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`aka-path-del:${el.dataset.id}`)) return
    const d = doc()
    d.settings.academy = { ...(d.settings.academy || {}), paths: pathsOf(d).filter((x) => x.id !== el.dataset.id) }
    persist()
    renderNow()
  },
  'aka-skill': (el) => {
    if (!canEdit('stammdaten') || app.readOnly) return toast('Eintragen darf, wer die Mitarbeitenden bearbeitet.')
    const emp = (app.data.employees || []).find((e) => e.id === el.dataset.emp)
    if (!emp) return
    emp.skills = [...new Set([...(emp.skills || []), el.dataset.skill])]
    persist()
    toast(`Qualifikation „${el.dataset.skill}“ bei ${emp.name} eingetragen.`)
    renderNow()
  },
})

