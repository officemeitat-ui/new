// Objekte → Liegenschaftsbetreuung: Unterpunkte Innenreinigung (Innen- und Fensterreinigung), Grünflächenbetreuung
// (Rasenschnitt, Heckenschnitt, Unkrautentfernung), Außenanlagenbetreuung (Reinigung, Kanal, Rigolen, Regenrinnen,
// Mülltonnen und Müllraum), Winterdienst (Objekte, Flächen, Lageplan) und Technische Anlagen (wo, Bedienung, Störung,
// Firma, Fotos). Je Leistungsart das Intervall (wöchentlich … jährlich, mit Saison) über den Leistungs-Dialog, Vorlage
// mit einem Klick (core/leistungsarten.js). Kürzel lb-, tech-. Technische Anlagen: objektordner/objektordner.json →
// tech[] (core/technik.js), Fotos unter objektordner/<Objekt>/technik/.

import { objectsOfKind, KINDS } from '../../core/objekt-arten.js'
import { servicesIn, tasksIn } from '../../core/leistungsarten.js'
import { cleanTech, stepsOf, TECH_SUGGESTIONS, techOf, techProblem } from '../../core/technik.js'
import { app, canEdit, closeModal, confirmStep, mayEdit, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { openFile, removeFile, safeName, storeFile } from '../files.js'
import { areasSummary, lageplanButton } from '../lageplan.js'
import { esc, ICON, modalFrame, options, rhythmText, uid, val } from '../shared.js'

const editable = () => mayEdit(['verwaltung', 'planung']) && !app.readOnly
const techEditable = () => canEdit('objektordner') && !app.readOnly
const sees = (m) => !app.access || app.access.sees(m)
const objOf = (id) => (app.data.objects || []).find((o) => o.id === id)
const empName = (id) => (app.data.employees || []).find((e) => e.id === id)?.name || ''
const telHref = (p) => `tel:${String(p || '').replace(/[^\d+]/g, '')}`
const OO = () => {
  const d = (app.data.objektordner ||= { schema: 1, files: [], notes: {} })
  d.tech ||= []
  d.docs ||= []
  return d
}

/** Auswahl „Objekt“ und die Karten der Liegenschaften (alle oder eines). */
function page({ title, text, actions = '', body, extraObjects = [] }) {
  const ids = new Set(extraObjects)
  const list = [...objectsOfKind(app.data.objects || [], 'liegenschaft'), ...(app.data.objects || []).filter((o) => !o.archived && ids.has(o.id) && !objectsOfKind([o], 'liegenschaft').length)]
  const pick = app.ui.okObj && list.some((o) => o.id === app.ui.okObj) ? app.ui.okObj : ''
  const shown = pick ? list.filter((o) => o.id === pick) : list
  return `<div class="section-head"><div><h2>${esc(title)}</h2><p>${text}</p></div><div class="actions">${actions}</div></div>
    <div class="ok-bar"><label class="field inline"><span>Objekt</span><select data-change="ok-obj">${options([['', `Alle ${list.length} Objekte`], ...list.map((o) => [o.id, o.name])], pick)}</select></label></div>
    ${shown.length ? `<div class="lb-cards">${shown.map(body).join('')}</div>` : `<p class="empty">Noch kein Objekt in der ${esc(KINDS.liegenschaft)}. Beim Objekt unter „Art“ ankreuzen oder unter „Leistungsintervall“ mit „Objekte zuordnen“.</p>`}`
}

const cardHead = (o, extra = '') =>
  `<header><h3>${esc(o.name)}</h3>${o.address ? `<span class="muted">${esc(o.address)}</span>` : ''}<div class="actions">${extra}${sees('objektordner') ? `<button class="btn small" data-action="oo-goto" data-object="${esc(o.id)}">Objektakte</button>` : ''}</div></header>`

const docButton = (o, area) => (sees('objektordner') && canEdit('objektordner') && !app.readOnly ? `<button class="btn small" data-action="od-new" data-obj="${esc(o.id)}" data-area="${esc(area)}">${ICON.plus} Foto-Doku</button>` : '')

/** Je Leistungsart: vereinbarte Leistungen mit Intervall, Zeit und Person – oder „Intervall festlegen“. */
function servicesBlock(o, area) {
  const ed = editable()
  return servicesIn(area)
    .map(([service, label]) => {
      const tasks = tasksIn(app.data.tasks || [], o.id, area, service)
      const rows = tasks
        .map((t) => {
          const who = (t.regulars || []).map(empName).filter(Boolean).join(', ')
          return `<li>${ed ? `<button class="link-btn" data-action="task-edit" data-id="${esc(t.id)}">${esc(t.label)}</button>` : `<strong>${esc(t.label)}</strong>`}<br><span class="muted">${esc(rhythmText(t))} · ${esc(t.start)}–${esc(t.end)}${who ? ` · ${esc(who)}` : ' · noch keine feste Person'}</span></li>`
        })
        .join('')
      return `<section class="lb-service"><h4>${esc(label)}</h4>${rows ? `<ul class="lb-tasks">${rows}</ul>` : '<p class="muted">nicht vereinbart</p>'}
        ${ed ? `<button class="btn small" data-action="task-edit" data-id="new" data-obj="${esc(o.id)}" data-service="${esc(service)}">${ICON.plus} ${tasks.length ? 'Weitere' : 'Intervall festlegen'}</button>` : ''}</section>`
    })
    .join('')
}

function areaPage(area, { title, text, lageplan }) {
  return page({
    title,
    text,
    extraObjects: (app.data.tasks || []).filter((t) => tasksIn([t], t.objectId, area).length).map((t) => t.objectId),
    body: (o) => {
      const sum = lageplan ? areasSummary(o, lageplan) : ''
      return `<article class="ok-card lb-card">${cardHead(o, `${lageplan ? lageplanButton(o.id, lageplan) : ''}${docButton(o, area)}`)}
        ${lageplan ? `<p class="lb-areas">${sum ? `Flächen laut Lageplan: ${esc(sum)}` : '<span class="muted">Noch kein Lageplan. Mit „Lageplan“ die Flächen auf dem Luftbild einzeichnen.</span>'}</p>` : ''}
        <div class="lb-services">${servicesBlock(o, area)}</div></article>`
    },
  })
}

// ---------------------------------------------------------------- Winterdienst

function winterView() {
  const ed = editable()
  return page({
    title: 'Winterdienst',
    text: 'Welche Objekte im Winterdienst sind, welche Flächen geräumt und gestreut werden (Lageplan) und wer fährt. Wetter, Schnee-Alarm und Einsatz-Protokoll: gleich darunter bei „Wetter & Winterdienst“.',
    actions: sees('wetter') ? `<button class="btn" data-action="view" data-view="wetter">Wetter & Winterdienst</button>` : '',
    extraObjects: (app.data.objects || []).filter((o) => o.winter?.active || (o.areas || []).length).map((o) => o.id),
    body: (o) => {
      const w = o.winter || {}
      const team = (Array.isArray(w.team) ? w.team : []).map((id) => empName(id)).filter(Boolean)
      const sum = areasSummary(o, 'winter')
      return `<article class="ok-card lb-card">${cardHead(o, `${lageplanButton(o.id, 'winter')}${docButton(o, 'winter')}`)}
        <p>${w.active ? `<span class="pill ok">im Winterdienst</span>${w.until ? ` bis ${esc(w.until.split('-').reverse().join('.'))}` : ''}${w.minutes ? ` · ${esc(w.minutes)} Min. je Einsatz` : ''}${w.staff ? ` · ${esc(w.staff)} ${Number(w.staff) === 1 ? 'Person' : 'Personen'}` : ''}${team.length ? ` · ${esc(team.join(', '))}` : ''}` : '<span class="pill">kein Winterdienst</span>'}</p>
        <p class="lb-areas">${sum ? `Flächen: ${esc(sum)}` : '<span class="muted">Noch kein Lageplan: Wege, Stiegen und Parkplätze auf dem Luftbild einzeichnen.</span>'}</p>
        ${w.note ? `<p class="muted">${esc(w.note)}</p>` : ''}
        ${ed ? `<button class="btn small" data-action="obj-edit" data-id="${esc(o.id)}" data-focus="winter">Winterdienst einstellen</button>` : ''}</article>`
    },
  })
}

// ---------------------------------------------------------------- Technische Anlagen

function techCard(t, ed) {
  const steps = stepsOf(t.howto)
  const ask = app.ui.confirm === `tech-del:${t.id}`
  return `<div class="tech-item"><div class="tech-head"><h4>${esc(t.name)}</h4>${ed ? `<button class="btn small" data-action="tech-edit" data-id="${esc(t.id)}">Bearbeiten</button><button class="btn small ${ask ? 'danger confirm' : 'danger'}" data-action="tech-del" data-id="${esc(t.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div>
    <dl class="oo-dl">${t.place ? `<dt>Wo</dt><dd>${esc(t.place)}</dd>` : ''}
    ${steps.length ? `<dt>Bedienung</dt><dd><ol class="tech-steps">${steps.map((s) => `<li>${esc(s)}</li>`).join('')}</ol></dd>` : ''}
    ${t.fault ? `<dt>Bei Störung</dt><dd>${esc(t.fault).replace(/\n/g, '<br>')}</dd>` : ''}
    ${t.company || t.phone ? `<dt>Firma</dt><dd>${esc(t.company)}${t.phone ? ` <a href="${esc(telHref(t.phone))}">${esc(t.phone)}</a>` : ''}</dd>` : ''}</dl>
    ${t.photos?.length ? `<p class="tech-photos">${t.photos.map((p, i) => `<button class="btn small" data-action="tech-photo" data-id="${esc(t.id)}" data-i="${i}">Foto ${i + 1}</button>`).join(' ')}</p>` : ''}</div>`
}

/** Technische Anlagen eines Objekts als HTML (auch für Objektakte und Notdienst). '' wenn keine. */
export function techList(objectId, { names = null } = {}) {
  const list = techOf(app.data.objektordner?.tech || [], objectId).filter((t) => !names || names.some((n) => t.name.toLowerCase().includes(n)))
  return list.map((t) => techCard(t, false)).join('')
}

function techView() {
  const ed = techEditable()
  return page({
    title: 'Technische Anlagen',
    text: 'Wo ist welche Anlage und wie bedient man sie: Brandmeldeanlage, Lift, Heizung, Hebeanlage … Mit Störung, Firma und Fotos. Die Einträge stehen auch im Notdienst und in der Objektakte. Prüffristen: unter „Anlagen & Prüffristen“.',
    extraObjects: (app.data.objektordner?.tech || []).map((t) => t.objectId),
    body: (o) => {
      const list = techOf(OO().tech, o.id)
      return `<article class="ok-card lb-card">${cardHead(o, ed ? `<button class="btn small primary" data-action="tech-edit" data-id="new" data-obj="${esc(o.id)}">${ICON.plus} Anlage eintragen</button>` : '')}
        ${list.length ? list.map((t) => techCard(t, ed)).join('') : '<p class="muted">Noch nichts eingetragen. Zum Beispiel: Brandmeldeanlage – Zentrale im Erdgeschoß neben dem Eingang, Alarm quittieren, Firma anrufen.</p>'}</article>`
    },
  })
}

function techModal(c, m) {
  const t = m.draft
  const o = objOf(t.objectId)
  return modalFrame({
    title: m.id === 'new' ? 'Technische Anlage eintragen' : t.name,
    subtitle: esc(o?.name || ''),
    body: `<div class="form-grid">
        <label class="field"><span>Anlage</span><input type="text" id="tech-name" list="tech-names" value="${esc(t.name)}" maxlength="80" placeholder="z. B. Brandmeldeanlage"><datalist id="tech-names">${TECH_SUGGESTIONS.map((s) => `<option value="${esc(s)}">`).join('')}</datalist></label>
        <label class="field"><span>Wo ist sie?</span><input type="text" id="tech-place" value="${esc(t.place)}" maxlength="200" placeholder="z. B. Erdgeschoß, neben dem Haupteingang"></label>
        <label class="field wide"><span>Bedienung (ein Schritt je Zeile)</span><textarea id="tech-howto" rows="5" maxlength="2000" placeholder="1. Klappe öffnen&#10;2. Alarm quittieren (Taste Summer ab)&#10;3. Ursache suchen, dann Firma anrufen">${esc(t.howto)}</textarea></label>
        <label class="field wide"><span>Bei Störung oder Alarm</span><textarea id="tech-fault" rows="3" maxlength="1000" placeholder="z. B. Bei Feuer 122. Fehlalarm: Firma anrufen, Hausverwaltung informieren.">${esc(t.fault)}</textarea></label>
        <label class="field"><span>Zuständige Firma</span><input type="text" id="tech-company" value="${esc(t.company)}" maxlength="120"></label>
        <label class="field"><span>Telefon der Firma</span><input type="tel" id="tech-phone" value="${esc(t.phone)}" maxlength="40"></label>
        <label class="field wide"><span>Fotos dazu (Zentrale, Schalter, Hebel)</span><input type="file" id="tech-files" accept="image/*" multiple></label>
      </div>
      ${t.photos?.length ? `<p class="muted">Schon abgelegt: ${t.photos.length} ${t.photos.length === 1 ? 'Foto' : 'Fotos'}. Neue kommen dazu.</p>` : ''}
      <p class="note">Bitte keine Codes, PINs oder Passwörter eintragen – die Einträge sehen alle mit Zugriff auf die Objektakte.</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="tech-save">Speichern</button></div>`,
  })
}
registerModal('tech-edit', techModal, { module: 'objektordner' })

// ---------------------------------------------------------------- Ansichten

const ICONS = {
  innen: '<path d="M4 20V9l8-5 8 5v11z"/><path d="M9 20v-6h6v6"/><path d="M14.5 9.5h2v2h-2z"/>',
  gruen: '<path d="M12 21v-8"/><path d="M12 13c-4 0-6-3-6-7 4 0 6 3 6 7z"/><path d="M12 15c3.5 0 5.5-2.5 5.5-6-3.5 0-5.5 2.5-5.5 6z"/><path d="M5 21h14"/>',
  aussen: '<path d="M3 20h18"/><path d="M5 20V10l4-3 4 3v10"/><path d="M15 20v-6h4v6"/><path d="M7.5 13h3"/>',
  winter: '<path d="M12 3v18M4.2 7.5l15.6 9M4.2 16.5l15.6-9"/><path d="m9.5 4.5 2.5 2 2.5-2M9.5 19.5l2.5-2 2.5 2"/>',
  technik: '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>',
}
const base = { group: 'stamm', section: 'objekte', module: 'planung', noWeek: true }
registerView({ ...base, id: 'lb-innen', order: 75, label: 'Innenreinigung', icon: ICONS.innen, text: 'Innenreinigung und Fensterreinigung mit Intervall', render: () => areaPage('innen', { title: 'Innenreinigung', text: 'Innenreinigung (Stiegenhaus, Allgemeinflächen) und Fensterreinigung: je Objekt mit Intervall, Zeit und fester Person.' }) })
registerView({ ...base, id: 'lb-gruen', order: 76, label: 'Grünflächenbetreuung', icon: ICONS.gruen, text: 'Rasenschnitt, Heckenschnitt, Unkraut, Lageplan', render: () => areaPage('gruen', { title: 'Grünflächenbetreuung', text: 'Rasenschnitt, Heckenschnitt und Unkrautentfernung mit Intervall und Saison. Die Flächen auf dem Luftbild einzeichnen, die App rechnet die m².', lageplan: 'gruen' }) })
registerView({ ...base, id: 'lb-aussen', order: 77, label: 'Außenanlagenbetreuung', icon: ICONS.aussen, text: 'Reinigung, Kanal, Rigolen, Regenrinnen, Müllraum', render: () => areaPage('aussen', { title: 'Außenanlagenbetreuung', text: 'Leistungsübersicht im Außenbereich: Reinigung, Kanal, Rigolen, Regenrinnen, Mülltonnen und Müllraum – je Objekt mit Intervall.', lageplan: 'aussen' }) })
registerView({ ...base, id: 'lb-winter', order: 78, label: 'Winterdienst', icon: ICONS.winter, text: 'Objekte im Winterdienst, Flächen und Lageplan', render: winterView })
registerView({ ...base, id: 'lb-technik', order: 79, module: 'objektordner', label: 'Technische Anlagen', icon: ICONS.technik, text: 'Wo ist welche Anlage, wie bedient man sie', render: techView })

// ---------------------------------------------------------------- Aktionen

registerActions({
  'tech-photo': (el) => openFile(OO().tech.find((t) => t.id === el.dataset.id)?.photos?.[Number(el.dataset.i)]),
})

registerActions(
  {
    'tech-edit': (el) => {
      const id = el.dataset.id
      const existing = id === 'new' ? null : OO().tech.find((t) => t.id === id)
      if (id !== 'new' && !existing) return
      const draft = existing ? structuredClone(existing) : { id: 'new', objectId: el.dataset.obj || app.ui.okObj || '', name: '', place: '', howto: '', fault: '', company: '', phone: '', photos: [] }
      if (!objOf(draft.objectId)) return toast('Bitte zuerst ein Objekt wählen.')
      openModal({ type: 'tech-edit', id, draft })
    },
    'tech-save': async () => {
      const m = app.ui.modal
      if (m?.type !== 'tech-edit') return
      const input = { ...m.draft, name: val('tech-name'), place: val('tech-place'), howto: val('tech-howto'), fault: val('tech-fault'), company: val('tech-company'), phone: val('tech-phone') }
      const problem = techProblem(input)
      if (problem) return toast(problem)
      const id = m.id === 'new' ? uid('tech') : m.id
      const o = objOf(input.objectId)
      const files = [...(document.getElementById('tech-files')?.files || [])].slice(0, 6)
      const photos = [...(input.photos || [])]
      for (const [i, file] of files.entries()) {
        const ext = (String(file.name).match(/\.(\w{2,5})$/)?.[1] || 'jpg').toLowerCase()
        const meta = await storeFile(file, `objektordner/${safeName(o?.name || o?.id)}_${o?.id}/technik/${id}_${Date.now().toString(36)}${i}.${ext}`, { image: true, maxMb: 20 })
        if (meta) photos.push(meta)
      }
      const entry = cleanTech({ ...input, id, photos, at: new Date().toISOString(), by: app.user?.name || '' })
      const list = OO().tech
      const at = list.findIndex((t) => t.id === id)
      if (at >= 0) list[at] = entry
      else list.push(entry)
      persist()
      closeModal()
      renderNow()
      toast(`„${entry.name}“ gespeichert. Steht auch im Notdienst und in der Objektakte.`)
    },
    'tech-del': (el) => {
      if (!confirmStep(`tech-del:${el.dataset.id}`)) return
      const t = OO().tech.find((x) => x.id === el.dataset.id)
      for (const p of t?.photos || []) removeFile(p)
      OO().tech = OO().tech.filter((x) => x.id !== el.dataset.id)
      persist()
      renderNow()
      toast('Anlage gelöscht.')
    },
  },
  { edit: 'objektordner' },
)

