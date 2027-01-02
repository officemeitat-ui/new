// Objekte & Leistungen: Liste aller Objekte und das Objektblatt zum direkten Ausfüllen (Kürzel ob-). Ein Blatt für alles:
// Name, Adresse mit Google Maps, Ansprechperson, dann Häkchen „Was machen wir dort?“. Jedes Häkchen legt gleich an, was
// dazugehört: Einsatzzeiten (Unterhaltsreinigung, Innen, Grünflächen, Außenanlagen – Leistungen im Stammplan, also im
// Wochenplan), Winterdienst (object.winter) und Müllplan (object.waste, Termine aus dem Abfuhrplan der Gemeinde).
// Gespeichert wird jede Eingabe sofort. Ein neues Objekt zählt, sobald es einen Namen hat; eine Einsatzzeit, sobald Tage
// und Uhrzeiten gewählt sind. Bis dahin stehen sie nur hier (app.ui.ob). Regeln der Zeilen: core/objekt-zeilen.js.
// Seltenes (Kurzname, Revier, Farbe, Schlüssel, Anweisungen …) steht im Dialog „Weitere Angaben“ (sites.js, obj-more).

import { applyPicks, emptyStore, suggestVariant, townOfObject, townsOf, townTypes } from '../../core/abfuhrplan.js'
import { formatDate, mondayOf, todayISO, WEEKDAY_SHORT } from '../../core/dates.js'
import { isMapsLink, parseCoords, parseMapsLink } from '../../core/geo.js'
import { uniqueShort } from '../../core/importer.js'
import { fromTemplate, seasonText, serviceOf, SERVICE_AREAS, SERVICES, servicesIn } from '../../core/leistungsarten.js'
import { BEREICHE, servedAreas } from '../../core/objekt-akte.js'
import { contactsOf, contactsProblem, kindSet, kindsOf, withContacts } from '../../core/objekt-arten.js'
import { daysOf, emptyTask, fromNow, intervalOf, INTERVALS, missingIn, monthChoices, timeChoices, weekChoices, withDay, withInterval, withPerson } from '../../core/objekt-zeilen.js'
import { NTH_LABEL } from '../../core/plan.js'
import { rhythmOf, streamText, WASTE_DEFAULTS, WASTE_RHYTHMS, WASTE_TYPES, wasteRecurrence } from '../../core/waste.js'
import { ACTIONS, app, canEdit, confirmStep, empName, persist, registerActions, renderNow, toast } from '../context.js'
import { geocodeChoices } from '../geocode.js'
import { googleMap } from '../google-karte.js'
import { importUndoBanner } from '../import-undo.js'
import { areasSummary, lageplanButton } from '../lageplan.js'
import { webGeocode } from '../matten-routing.js'
import { esc, ICON, options, rhythmText, uid } from '../shared.js'
import { weatherEnabled, weatherRules } from '../weather.js'
import { regionFilter } from './objects.js'
import { akteData } from './objektordner.js'

const EDIT = { edit: 'verwaltung' }
const MONTHS = ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']
const TONNEN = { Biomüll: 'Bio', Altpapier: 'Papier', Leichtverpackung: 'Plastik (Gelber Sack)' }
const USUAL = ['Restmüll', 'Biomüll', 'Altpapier', 'Leichtverpackung', 'Sondermüll']

// ---------------------------------------------------------------- Zustand

/** id: offenes Blatt; draft: neues Objekt ohne Namen; rows: Zeilen ohne Tage/Uhrzeit je Objekt; edit: unfertige Änderung je Zeile;
 * tip: Vorschlag der App, noch zu prüfen (Zeile oder „m:Objekt:Tonne“); hits/geo: Adresssuche; muell: Müllplan offen; town: gewählter Ort. */
const S = () => (app.ui.ob ||= { id: '', draft: null, rows: {}, edit: {}, tip: {}, hits: {}, geo: {}, muell: {}, town: {} })
const objOf = (id) => (S().draft?.id === id ? S().draft : app.data.objects.find((o) => o.id === id))
const isSaved = (id) => app.data.objects.some((o) => o.id === id)
const editable = () => canEdit('verwaltung') && !app.readOnly
const rowsOf = (id) => [...app.data.tasks.filter((t) => t.objectId === id && !t.archived), ...(S().rows[id] || [])]
const shown = (t) => S().edit[t.id] || t
const store = () => app.data.abfuhrplaene || emptyStore()

function trainFor(task) {
  for (const id of task.regulars || []) {
    const e = app.data.employees.find((x) => x.id === id)
    if (e && !(e.trained || []).includes(task.objectId)) e.trained = [...(e.trained || []), task.objectId]
  }
}

/** Fertige Zeilen eines gespeicherten Objekts in den Stammplan übernehmen. */
function commitRows(id) {
  const st = S()
  if (!isSaved(id) || !st.rows[id]) return
  const ready = st.rows[id].filter((t) => !missingIn(t).length)
  st.rows[id] = st.rows[id].filter((t) => missingIn(t).length)
  for (const t of ready) {
    app.data.tasks.push(t)
    trainFor(t)
  }
}

/** Objekt ändern und speichern; ein neues wird gespeichert, sobald es einen Namen hat. */
function change(id, fn) {
  const st = S()
  const o = objOf(id)
  if (!o) return
  const next = fn({ ...o })
  if (next.kinds && !next.kinds.length) delete next.kinds
  for (const k of Object.keys(next)) if (next[k] === undefined) delete next[k]
  if (st.draft?.id === id) {
    st.draft = next
    if (!next.name) return
    st.draft = null
    app.data.objects.push(next)
    commitRows(id)
  } else app.data.objects = app.data.objects.map((x) => (x.id === id ? next : x))
  persist()
}

/** Zeile ändern: gespeichert, sobald Tage und Uhrzeiten passen; bis dahin gilt im Plan der bisherige Stand. */
function changeTask(id, fn) {
  const st = S()
  delete st.tip[id]
  const saved = app.data.tasks.find((t) => t.id === id)
  if (saved) {
    const next = fn(structuredClone(shown(saved)))
    if (missingIn(next).length) {
      st.edit[id] = next
      return
    }
    delete st.edit[id]
    app.data.tasks = app.data.tasks.map((t) => (t.id === id ? next : t))
    trainFor(next)
    return persist()
  }
  for (const [obj, list] of Object.entries(st.rows)) {
    if (!list.some((t) => t.id === id)) continue
    st.rows[obj] = list.map((t) => (t.id === id ? fn(structuredClone(t)) : t))
    const before = app.data.tasks.length
    commitRows(obj)
    if (app.data.tasks.length !== before) persist()
  }
}

/** Leistung samt Einteilungen und Abweichungen löschen. */
export function removeTaskEverywhere(id) {
  const { data } = app
  data.tasks = data.tasks.filter((t) => t.id !== id)
  for (const key of Object.keys(data.assignments)) if (key.endsWith(`|${id}`)) delete data.assignments[key]
  for (const key of Object.keys(data.overrides)) if (key.endsWith(`|${id}`)) delete data.overrides[key]
}

/** Unfertige Änderung einer Leistung vergessen (im Dialog „Mehr“ gespeichert oder gelöscht). */
export const forgetEdit = (id) => {
  if (!app.ui.ob) return
  delete app.ui.ob.edit[id]
  delete app.ui.ob.tip[id]
}

function dropRow(id) {
  const st = S()
  for (const k of Object.keys(st.rows)) st.rows[k] = st.rows[k].filter((t) => t.id !== id)
  delete st.edit[id]
  if (app.data.tasks.some((t) => t.id === id)) {
    removeTaskEverywhere(id)
    persist()
  }
}

function addRow(objectId, task) {
  const st = S()
  st.rows[objectId] = [...(st.rows[objectId] || []), task]
  const before = app.data.tasks.length
  commitRows(objectId)
  if (app.data.tasks.length !== before) persist()
}

/** Neues Blatt öffnen (Knopf „Neues Objekt“, auch aus anderen Bereichen und der Hilfe). */
export function newObject() {
  const st = S()
  // ein angefangenes, noch namenloses Objekt nicht wegwerfen
  st.draft ||= { id: uid('o'), name: '', address: '', ...(app.ui.region ? { region: app.ui.region } : {}), color: (app.data.objects.length % 12) + 1, onlyTrained: false, keys: [] }
  ACTIONS.view({ dataset: { view: 'sites', object: st.draft.id } })
  document.getElementById('ob-name')?.focus()
}

/** Blatt eines vorhandenen Objekts öffnen; part: 'ob-muell' oder 'ob-winter' gleich dorthin (Müllplan dafür aufklappen). */
export function openObject(id, part = '') {
  if (!objOf(id)) return
  if (part === 'ob-muell') S().muell[id] = true
  S()
  ACTIONS.view({ dataset: { view: 'sites', object: id } })
  if (part) (document.getElementById(part) || document.getElementById('ob-s-areas'))?.scrollIntoView({ block: 'start' })
}

// ---------------------------------------------------------------- Liste

function listRow(o, data) {
  const tasks = rowsOf(o.id).filter((t) => !missingIn(t).length)
  const person = contactsOf(o)[0]
  const areas = servedAreas(o, data).map((a) => `<span class="tag">${esc(BEREICHE[a].short)}</span>`).join(' ')
  const times = tasks
    .slice(0, 3)
    .map((t) => `<span class="ob-time"><strong>${esc(t.label)}</strong> ${esc(rhythmText(t))}, ${esc(t.start)}–${esc(t.end)}${t.regulars?.length ? ` · ${t.regulars.map((id) => esc(empName(id))).join(', ')}` : ' · <span class="warn-text">noch niemand eingetragen</span>'}</span>`)
    .join('')
  return `<button type="button" class="ob-row" id="ob-r-${esc(o.id)}" data-action="ob-open" data-id="${esc(o.id)}" style="--obj:var(--o${o.color || 1})">
    <span class="ob-who"><strong>${esc(o.name)}</strong><span class="muted">${o.address ? esc(o.address) : 'Adresse fehlt'}</span></span>
    <span class="ob-areas">${areas}</span>
    <span class="ob-times">${times || '<span class="muted">Noch keine Einsatzzeiten</span>'}${tasks.length > 3 ? `<span class="muted">und ${tasks.length - 3} weitere</span>` : ''}</span>
    <span class="ob-contact">${person ? `${esc(person.name)}${person.phone ? `<span class="muted">${esc(person.phone)}</span>` : ''}` : '<span class="muted">Ansprechperson fehlt</span>'}</span></button>`
}

function listView() {
  const data = akteData()
  const { objects, tasks } = app.data
  const q = String(app.ui.sitesSearch || '').trim().toLowerCase()
  const hit = (o) =>
    !q ||
    [o.name, o.short, o.address].some((x) => String(x || '').toLowerCase().includes(q)) ||
    tasks.some((t) => t.objectId === o.id && (String(t.label || '').toLowerCase().includes(q) || (t.regulars || []).some((id) => empName(id).toLowerCase().includes(q))))
  const list = objects.filter((o) => (!app.ui.region || o.region === app.ui.region) && hit(o)).sort((a, b) => String(a.name).localeCompare(String(b.name), 'de', { numeric: true }))
  const add = (label) => (editable() ? `<button class="btn primary" data-action="ob-new">${ICON.plus} ${label}</button>` : '')
  if (!objects.length)
    return `<div class="section-head"><div><h2>Objekte & Leistungen</h2></div></div>
      <div class="ob-start"><h3>Noch kein Objekt angelegt</h3><p>Name und Adresse eintragen, Häkchen setzen, was wir dort machen, fertig. Einsatzzeiten, Winterdienst und Müllplan entstehen dabei gleich mit.</p>${add('Erstes Objekt anlegen')}</div>`
  return `<div class="section-head"><div><h2>Objekte & Leistungen <span class="muted">(${objects.length})</span></h2><p>Objekt antippen und direkt ausfüllen. Gespeichert wird automatisch.</p></div><div class="actions">${add('Neues Objekt')}</div></div>
    ${importUndoBanner('tasks')}${S().draft?.address || S().draft?.kinds?.length ? '<div class="banner"><p><strong>Angefangenes Objekt ohne Namen.</strong> Es wird erst mit einem Namen gespeichert.</p><div class="actions"><button class="btn" data-action="ob-new">Weiter ausfüllen</button></div></div>' : ''}${regionFilter()}
    ${objects.length > 5 ? `<div class="filters"><label class="field inline"><span>Suche</span><input type="search" id="sites-q" value="${esc(app.ui.sitesSearch || '')}" data-input="sites-search" placeholder="Objekt, Adresse, Leistung oder Mitarbeiter"></label>${q ? `<span class="muted">${list.length} von ${objects.length} Objekten</span>` : ''}</div>` : ''}
    <div class="ob-list">${list.map((o) => listRow(o, data)).join('') || '<p class="empty">Kein Objekt passt zur Suche.</p>'}</div>`
}

// ---------------------------------------------------------------- Blatt

const dis = () => (editable() ? '' : 'disabled')
/** Eingabefeld mit sofortigem Speichern. */
const input = (id, label, value, { type = 'text', action = 'ob-f', f, ph = '', extra = '', cls = '' }) =>
  `<label class="field ${cls}"><span>${esc(label)}</span><input type="${type}" id="${id}" value="${esc(value ?? '')}" placeholder="${esc(ph)}" data-change="${action}" data-f="${f}" data-enter="off" autocomplete="off" ${extra} ${dis()}></label>`

/** Personen als Kärtchen mit ✕ und Auswahlliste zum Dazunehmen. */
function people(ids, { region, action, target, empty }) {
  const today = todayISO()
  const free = app.data.employees.filter((e) => !ids.includes(e.id) && (!e.exitDate || e.exitDate >= today)).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const near = region ? free.filter((e) => e.team === region) : []
  const rest = near.length ? free.filter((e) => e.team !== region) : free
  const opts = (list) => list.map((e) => `<option value="${esc(e.id)}">${esc(e.name)}</option>`).join('')
  return `<span class="ob-people">${ids.map((id) => `<span class="ob-person">${esc(empName(id))}${editable() ? `<button type="button" data-action="${action}" data-t="${esc(target)}" data-off="${esc(id)}" aria-label="${esc(empName(id))} entfernen">✕</button>` : ''}</span>`).join('')}${
    editable()
      ? `<select data-change="${action}" data-t="${esc(target)}" aria-label="Mitarbeiter wählen"><option value="">${ids.length ? '+ weitere Person' : esc(empty)}</option>${near.length ? `<optgroup label="Revier ${esc(region)}">${opts(near)}</optgroup><optgroup label="Alle anderen">${opts(rest)}</optgroup>` : opts(rest)}</select>`
      : ''
  }</span>`
}

const tick = (area, label, on, { hint = '', big = false } = {}) => {
  const ask = app.ui.confirm === `ob-off:${area}`
  return `<label class="ob-tick${big ? ' big' : ''}${on ? ' on' : ''}${ask ? ' ask' : ''}"><input type="checkbox" id="ob-a-${esc(area)}" data-change="ob-area" data-area="${esc(area)}" ${on ? 'checked' : ''} ${dis()}><span><strong>${esc(label)}</strong>${ask ? `<small>${esc(app.ui.obAsk || '')}</small>` : hint ? `<small>${esc(hint)}</small>` : ''}</span></label>`
}

function kindsHere(o) {
  // ältere Objekte ohne Angabe sind Unterhaltsreinigung; ein leeres neues Objekt hat noch kein Häkchen
  return kindSet(o) || rowsOf(o.id).length ? kindsOf(o) : []
}
const wasteOn = (o) => !!(o.waste?.streams?.length || S().muell[o.id])

function areaSection(o) {
  const kinds = kindsHere(o)
  const rows = rowsOf(o.id)
  const has = (s) => rows.some((t) => serviceOf(t) === s)
  const sub = Object.keys(SERVICES).some(has) || o.winter?.active || wasteOn(o)
  const liegenschaft = kinds.includes('liegenschaft')
  const groups = Object.entries(SERVICE_AREAS)
    .map(([area, label]) => `<div class="ob-group"><span>${esc(label)}</span><div>${servicesIn(area).map(([id, l]) => tick(id, l, has(id))).join('')}</div></div>`)
    .join('')
  return `<section class="ob-card" id="ob-s-areas"><h3>Was machen wir dort?</h3>
    <div class="ob-ticks">${tick('unterhalt', 'Unterhaltsreinigung', kinds.includes('unterhalt'), { big: true, hint: 'Büro, Praxis, Geschäft: feste Reinigungszeiten' })}${tick('liegenschaft', 'Liegenschaftsbetreuung', liegenschaft, { big: true, hint: 'Stiegenhaus, Garten, Winterdienst, Müll' })}</div>
    ${liegenschaft || sub ? `<div class="ob-groups">${groups}<div class="ob-group"><span>Rund ums Haus</span><div>${weatherEnabled() || o.winter?.active ? tick('winter', 'Winterdienst', !!o.winter?.active) : ''}${tick('muell', 'Müllplan', wasteOn(o))}</div></div></div>` : ''}</section>`
}

function rowHtml(o, task) {
  const t = shown(task)
  const r = t.recurrence
  const id = `ob-t-${t.id}`
  const attr = (f) => `data-change="ob-t" data-t="${esc(t.id)}" data-f="${f}" ${dis()}`
  const days = daysOf(r)
  const interval = intervalOf(r)
  const today = todayISO()
  const weeks = weekChoices(r, today)
  const months = monthChoices(r, today)
  const missing = missingIn(t)
  const isTask = app.data.tasks.includes(task)
  const time = (f, label) => `<label class="ob-cell"><span>${label}</span><select id="${id}-${f}" ${attr(f)}>${options(timeChoices(t[f]).map((x) => [x, x]), t[f], { empty: '–' })}</select></label>`
  const dayPick =
    r.type === 'once'
      ? `<label class="ob-cell"><span>Datum</span><input type="date" id="${id}-date" value="${esc(r.date || '')}" ${attr('date')}></label>`
      : r.type === 'monthly' && r.mode === 'day'
        ? `<span class="ob-cell"><span>Tag</span><em>${r.day >= 31 ? 'am Monatsletzten' : `am ${esc(r.day)}. im Monat`}</em></span>`
        : `<div class="ob-cell" role="group" aria-label="Tage"><span>${r.type === 'monthly' ? 'Wochentag' : 'Tage'}</span><span class="ob-days">${WEEKDAY_SHORT.map((d, i) => `<label><input type="checkbox" id="${id}-d${i + 1}" value="${i + 1}" ${attr('day')} ${days.includes(i + 1) ? 'checked' : ''}><span>${d}</span></label>`).join('')}</span></div>`
  const nth = r.type === 'monthly' && r.mode !== 'day' ? `<label class="ob-cell"><span>Welcher im Monat</span><select id="${id}-nth" ${attr('nth')}>${options(Object.entries(NTH_LABEL).sort((a, b) => (a[0] === '-1') - (b[0] === '-1') || a[0] - b[0]), r.nth)}</select></label>` : ''
  const start = weeks.length
    ? `<label class="ob-cell"><span>Nächstes Mal</span><select id="${id}-week" ${attr('anchor')}>${weeks.map((w) => `<option value="${w.value}" ${w.selected ? 'selected' : ''}>KW ${w.week} (ab ${esc(formatDate(w.value))})</option>`).join('')}</select></label>`
    : months.length
      ? `<label class="ob-cell"><span>Nächstes Mal</span><select id="${id}-month" ${attr('anchor')}>${months.map((m) => `<option value="${m.value}" ${m.selected ? 'selected' : ''}>${MONTHS[Number(m.value.slice(5, 7)) - 1]} ${m.value.slice(0, 4)}</option>`).join('')}</select></label>`
      : ''
  const season = seasonText(r.months)
  const note = missing.length
    ? `<span class="warn-text">Noch wählen: ${missing.join(', ')}${isTask ? ' (bis dahin gilt die bisherige Zeit)' : ''}</span>`
    : !isTask
      ? '<span class="warn-text">Wird gespeichert, sobald das Objekt einen Namen hat</span>'
      : S().tip[t.id]
        ? '<span class="muted">Vorschlag der App: bitte Tag und Uhrzeit prüfen</span>'
        : ''
  const ask = app.ui.confirm === `ob-del:${t.id}`
  return `<div class="ob-task${missing.length ? ' todo' : ''}" id="${id}">
    <label class="ob-cell ob-label"><span>Leistung</span><input type="text" id="${id}-label" value="${esc(t.label)}" list="ob-labels" data-enter="off" ${attr('label')}></label>
    <label class="ob-cell"><span>Wie oft</span><select id="${id}-interval" ${attr('interval')}>${options(INTERVALS, interval)}</select></label>
    ${dayPick}${nth}${start}${time('start', 'Von')}${time('end', 'Bis')}
    <div class="ob-cell ob-wer"><span>Wer</span>${people(t.regulars || [], { region: o.region, action: 'ob-person', target: t.id, empty: 'Mitarbeiter wählen' })}</div>
    <div class="ob-task-foot">${season ? `<span class="tag">nur ${esc(season)}</span>` : ''}${note}<span class="ob-task-btns">${isTask ? `<button class="btn small ghost" data-action="task-edit" data-id="${esc(t.id)}">Mehr</button>` : ''}${editable() ? `<button class="btn small ghost ${ask ? 'danger confirm' : ''}" data-action="ob-del" data-t="${esc(t.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</span></div></div>`
}

function timesSection(o) {
  const rows = rowsOf(o.id)
  const kinds = kindsHere(o)
  if (!rows.length && !kinds.length) return ''
  const labels = [...new Set(['Unterhaltsreinigung', 'Büroreinigung', 'Stiegenhausreinigung', 'Fensterreinigung', 'Grundreinigung', ...app.data.tasks.map((t) => t.label)])].slice(0, 60)
  return `<section class="ob-card" id="ob-s-times"><h3>Wann und wer?</h3>
    <datalist id="ob-labels">${labels.map((l) => `<option value="${esc(l)}">`).join('')}</datalist>
    ${rows.map((t) => rowHtml(o, t)).join('') || '<p class="muted">Noch keine Einsatzzeit.</p>'}
    ${editable() ? `<button class="btn small" data-action="ob-add" data-id="${esc(o.id)}">${ICON.plus} Weitere Einsatzzeit</button>` : ''}</section>`
}

function winterSection(o) {
  if (!o.winter?.active) return ''
  const w = o.winter
  const cfg = weatherRules()
  const areas = areasSummary(o, 'winter')
  return `<section class="ob-card" id="ob-winter"><h3>Winterdienst</h3><div class="ob-fields">
      <label class="field"><span>Fertig bis</span><select id="ob-w-until" data-change="ob-w" data-f="until" ${dis()}>${options(timeChoices(w.until || '').map((x) => [x, `${x} Uhr`]), w.until || '', { empty: `${cfg.winterUntil} Uhr (üblich)` })}</select></label>
      ${input('ob-w-staff', 'Wie viele Personen', w.staff || 1, { type: 'number', action: 'ob-w', f: 'staff', extra: 'min="1" step="1"' })}
      ${input('ob-w-minutes', 'Dauer in Minuten', w.minutes, { type: 'number', action: 'ob-w', f: 'minutes', ph: String(cfg.winterMinutes), extra: 'min="5" step="5"' })}
      <div class="field"><span>Wer räumt?</span>${people(w.team || [], { region: o.region, action: 'ob-w-person', target: 'winter', empty: 'Mitarbeiter wählen' })}</div>
      ${input('ob-w-note', 'Hinweis (Flächen, Streugut)', w.note, { action: 'ob-w', f: 'note', ph: 'z. B. Streusplitt im Keller', cls: 'wide' })}</div>
    <div class="ob-line"><span class="muted">${areas ? `Flächen: ${esc(areas)}` : 'Noch keine Flächen im Lageplan'}</span>${isSaved(o.id) ? lageplanButton(o.id, 'winter', 'Lageplan öffnen') : ''}</div>
    <p class="muted ob-law">Bei Schnee oder Glätte legt „Wetter & Winterdienst“ die Einsätze mit einem Klick an. Gehsteige müssen von 6 bis 22 Uhr geräumt und gestreut sein (§ 93 StVO).</p></section>`
}

const nextDate = (s) => (s.recurrence?.dates || rhythmOf(s).dates || []).find((d) => d >= todayISO())

function wasteCard(o) {
  if (!wasteOn(o)) return ''
  const w = o.waste || {}
  const streams = w.streams || []
  const towns = townsOf(store())
  const town = S().town[o.id] ?? townOfObject(o, towns)
  const planned = town ? townTypes(store(), town) : []
  const types = WASTE_TYPES.filter((t) => USUAL.includes(t) || planned.some((p) => p.type === t) || streams.some((s) => s.type === t))
  const rows = types
    .map((type) => {
      const stream = streams.find((s) => s.type === type)
      const plan = planned.find((p) => p.type === type)
      const key = type.replace(/[^a-z]/gi, '')
      let when = ''
      if (stream && plan && stream.source) {
        const addr = (v) => `${v.addresses.slice(0, 2).join(', ')}${v.addresses.length > 2 ? ' …' : ''}`
        const at = nextDate(stream)
        when = `${plan.variants.length > 1 ? `<select id="ob-m-v-${key}" data-change="ob-m" data-f="variant" data-type="${esc(type)}" aria-label="Abfuhrtage wie bei" ${dis()}>${options(plan.variants.map((v) => [v.key, `wie ${addr(v)}`]), stream.source)}</select>` : ''}<span class="muted">${at ? `nächste Abholung ${esc(formatDate(at))}` : 'keine Termine mehr im Plan'}</span>`
      } else if (stream) {
        const r = rhythmOf(stream)
        when =
          r.rhythm === 'dates'
            ? `<span class="muted">${esc(streamText(stream))}</span>`
            : `<select id="ob-m-r-${key}" data-change="ob-m" data-f="rhythm" data-type="${esc(type)}" aria-label="Wie oft" ${dis()}>${options(Object.entries(WASTE_RHYTHMS).filter(([k]) => k !== 'dates'), r.rhythm)}</select><label class="ob-ref">Abholung z. B. am <input type="date" id="ob-m-d-${key}" value="${esc(r.ref)}" data-change="ob-m" data-f="ref" data-type="${esc(type)}" ${dis()}></label>${S().tip[`m:${o.id}:${type}`] ? '<span class="warn-text">Bitte Abholtag prüfen</span>' : ''}`
      } else if (plan) when = '<span class="muted">Termine im Abfuhrplan vorhanden</span>'
      return `<div class="ob-bin"><label class="ob-tick${stream ? ' on' : ''}"><input type="checkbox" id="ob-m-${key}" data-change="ob-m" data-f="type" data-type="${esc(type)}" ${stream ? 'checked' : ''} ${dis()}><span><strong>${esc(TONNEN[type] || type)}</strong></span></label><span class="ob-bin-when">${when}</span></div>`
    })
    .join('')
  const staff = app.data.employees.filter((e) => !e.exitDate || e.exitDate >= todayISO() || e.id === w.responsible).map((e) => [e.id, e.name])
  return `<section class="ob-card" id="ob-muell"><h3>Müllplan</h3><div class="ob-fields">
      <label class="field"><span>Abfuhrplan von</span><select id="ob-m-town" data-change="ob-m" data-f="town" ${dis()}>${options(towns.map((t) => [t.town, t.town]), town, { empty: towns.length ? 'kein Plan, Tage selbst wählen' : 'noch kein Abfuhrplan eingelesen' })}</select></label>
      <label class="field"><span>Wer stellt raus und rein?</span><select id="ob-m-who" data-change="ob-m" data-f="responsible" ${dis()}>${options(staff, w.responsible || '', { empty: 'automatisch (wer dort eingeteilt ist)' })}</select></label>
      ${input('ob-m-place', 'Müllort', w.place, { action: 'ob-m', f: 'place', ph: 'z. B. Müllraum im Hof' })}</div>
    <p class="ob-q">Welche Tonnen gibt es?</p><div class="ob-bins">${rows}</div>
    <div class="ob-line"><span class="muted">${streams.length ? 'Rausstellen am Vorabend und Reinstellen kommen von selbst in den Wochenplan.' : 'Tonne anhaken, die Abholtage kommen dann in den Wochenplan.'}</span>${isSaved(o.id) ? `<button class="btn small ghost" data-action="obj-more" data-id="${esc(o.id)}" data-part="muell">Mehr zum Müllplan</button>` : ''}</div></section>`
}

function moreSection(o) {
  if (!isSaved(o.id)) return ''
  const id = esc(o.id)
  const groups = [...new Set(rowsOf(o.id).map((t) => SERVICES[serviceOf(t)]?.area).filter((a) => a === 'gruen' || a === 'aussen'))]
  const btn = (action, label, data = `data-id="${id}"`) => (ACTIONS[action] ? `<button class="btn" data-action="${action}" ${data}>${label}</button>` : '')
  const ask = app.ui.confirm === 'obj-delete'
  if (!editable()) return `<section class="ob-card" id="ob-s-more"><div class="ob-more">${btn('oo-goto', 'Objektakte öffnen', `data-object="${id}"`)}</div></section>`
  return `<section class="ob-card" id="ob-s-more"><h3>Mehr zu diesem Objekt</h3><div class="ob-more">
    ${btn('oo-goto', 'Objektakte mit Fotos', `data-object="${id}"`)}${btn('sb-edit', 'Stammdatenblatt')}${btn('ok-contacts', 'Weitere Ansprechpersonen')}
    ${groups.map((g) => btn('lp-open', `Lageplan ${g === 'gruen' ? 'Grünflächen' : 'Außenanlagen'}`, `data-id="${id}" data-group="${g}"`)).join('')}
    ${btn('obj-more', 'Anweisungen fürs Personal', `data-id="${id}" data-part="anweisung"`)}${btn('ok-access', 'Zutritt')}${btn('obj-more', 'Schlüssel', `data-id="${id}" data-part="schluessel"`)}
    ${btn('nf-guide', 'Notfall-Anleitung', `data-obj="${id}"`)}${btn('tech-edit', 'Technische Anlage', `data-id="new" data-obj="${id}"`)}${btn('obj-more', 'Weitere Angaben', `data-id="${id}" data-part="info"`)}
    <button class="btn ${ask ? 'danger confirm' : 'ghost danger'}" data-action="obj-delete" data-id="${id}">${ask ? 'Objekt samt Einsatzzeiten löschen?' : 'Objekt löschen'}</button></div></section>`
}

/** Was fehlt noch, damit das Objekt vollständig im Plan steht? */
function openPoints(o) {
  const rows = rowsOf(o.id)
  const out = []
  if (!o.name) out.push('Name')
  if (!o.address) out.push('Adresse')
  if (!kindsHere(o).length) out.push('Häkchen bei „Was machen wir dort?“')
  if (rows.some((t) => missingIn(shown(t)).length)) out.push('Tage oder Uhrzeit')
  if (rows.some((t) => !missingIn(shown(t)).length && !t.regulars?.length)) out.push('Mitarbeiter')
  return out
}

function recordView(o) {
  const st = S()
  const person = contactsOf(o)[0] || {}
  const hits = st.hits[o.id] || []
  const todo = openPoints(o)
  const has = isSaved(o.id)
  const half = rowsOf(o.id).some((t) => missingIn(shown(t)).length)
  return `<div class="ob-top"><button class="btn" data-action="ob-close">${ICON.left || '‹'} Alle Objekte</button><span class="muted" role="status">${has ? (half ? 'Gespeichert, bis auf die unvollständige Einsatzzeit' : 'Alles gespeichert') : 'Wird gespeichert, sobald ein Name eingetragen ist'}</span></div>
  <div class="ob-sheet" style="--obj:var(--o${o.color || 1})">
    <section class="ob-card ob-main" id="ob-s-main"><h2>${o.name ? esc(o.name) : 'Neues Objekt'}</h2><div class="ob-basis"><div class="ob-fields one">
      ${input('ob-name', 'Name', o.name, { f: 'name', ph: 'z. B. Wohnanlage Lindenweg' })}
      ${input('ob-address', 'Adresse', o.address, { f: 'address', ph: 'Straße, Hausnummer, PLZ und Ort' })}
      <div id="ob-geo">${hits.length ? `<div class="ob-hits"><span>Meinst du:</span>${hits.map((h, i) => `<button type="button" class="btn small" data-action="ob-hit" data-id="${esc(o.id)}" data-i="${i}">${esc(h.label)}</button>`).join('')}</div>` : ''}
      ${st.geo[o.id] ? `<p class="ob-geo" role="status">${esc(st.geo[o.id])}</p>` : ''}</div>
      <div class="ob-fields" id="ob-kontakt">${input('ob-contact', 'Ansprechperson', person.name, { f: 'contact', ph: 'Name' })}${input('ob-phone', 'Telefon', person.phone, { type: 'tel', f: 'phone', ph: '+43 …' })}${input('ob-email', 'E-Mail', person.email, { type: 'email', f: 'email' })}</div></div>
      ${googleMap(o, { title: o.name, byAddress: true, empty: 'Adresse eintragen, dann ist das Objekt hier auf der Karte zu sehen.' })}</div></section>
    ${areaSection(o)}${timesSection(o)}${winterSection(o)}${wasteCard(o)}${moreSection(o)}
    <div class="ob-end" id="ob-end"><span>${todo.length ? `<strong>Noch offen:</strong> ${esc(todo.join(', '))}` : '<strong>Fertig.</strong> Das Objekt steht mit allen Zeiten im Wochenplan.'}</span><div class="actions">${has ? '<button class="btn" data-action="view" data-view="week">Zum Wochenplan</button>' : ''}${editable() ? `<button class="btn" data-action="ob-new">${ICON.plus} Nächstes Objekt</button>` : ''}<button class="btn primary" data-action="ob-close">Fertig</button></div></div>
  </div>`
}

export function objectsView() {
  const o = S().id ? objOf(S().id) : null
  return o ? recordView(o) : listView()
}

// ---------------------------------------------------------------- Adresse

/** Adresse übernehmen und den Punkt auf der Karte suchen; im Feld geht auch ein Link oder ein Punkt aus Google Maps. */
async function setAddress(id, raw) {
  const st = S()
  const text = raw.trim()
  st.hits[id] = []
  st.geo[id] = ''
  const point = isMapsLink(text) ? parseMapsLink(text) : parseCoords(text)
  if (isMapsLink(text) && !point) {
    st.geo[id] = 'Dieser kurze Link enthält keinen Ort. Bitte die Adresse eintippen oder in Google Maps den Link aus der Adresszeile kopieren.'
    return renderNow()
  }
  if (point) {
    change(id, (o) => ({ ...o, lat: point.lat, lon: point.lon, address: point.address || o.address || '' }))
    st.geo[id] = `Punkt aus Google Maps übernommen.${objOf(id).address ? '' : ' Bitte noch die Adresse eintragen.'}`
    return renderNow()
  }
  if (text === (objOf(id).address || '')) return
  change(id, (o) => ({ ...o, address: text, lat: undefined, lon: undefined }))
  if (st.town[id] === undefined) applyTown(id)
  renderNow()
  if (!text) return
  let hits = []
  try {
    // Google bzw. OpenRouteService, wenn unter „Schnittstellen“ eingerichtet, sonst OpenStreetMap
    hits = (await webGeocode(text)) || (await geocodeChoices(text))
    if (!hits.length) st.geo[id] = 'Diese Adresse kennt die Kartensuche nicht. Bitte Straße, Hausnummer und Ort prüfen.'
  } catch {
    // ohne Netz oder Suchdienst: Google Maps zeigt die Adresse trotzdem, nur die Fahrzeit bleibt geschätzt
  }
  const now = objOf(id)
  if (!now || now.address !== text) return // inzwischen geändert
  if (hits.length) {
    change(id, (o) => ({ ...o, lat: hits[0].lat, lon: hits[0].lon }))
    if (hits.length > 1 || hits[0].label !== text) st.hits[id] = hits
  }
  if (app.ui.view === 'sites' && st.id === id && !app.ui.modal) renderNow()
}

// ---------------------------------------------------------------- Aktionen

const cur = () => S().id
const withKind = (o, kind, on) => ({ ...o, kinds: on ? [...new Set([...kindsHere(o), kind])] : kindsHere(o).filter((k) => k !== kind) })

function setArea(area, el) {
  const id = cur()
  const o = objOf(id)
  const st = S()
  const on = el.checked
  const rows = rowsOf(id)
  // Häkchen weg: was daran hängt, erst nach zweimaligem Antippen löschen
  const sure = (list, one, many) => {
    if (!list.length) return true
    el.checked = true
    app.ui.obAsk = `Nochmal antippen löscht ${list.length} ${list.length === 1 ? one : many}`
    return confirmStep(`ob-off:${area}`)
  }
  const inPlan = (list) => list.filter((t) => app.data.tasks.includes(t))
  if (area === 'unterhalt' || area === 'liegenschaft') {
    if (area === 'liegenschaft' && !on && (rows.some((t) => serviceOf(t)) || o.winter?.active || wasteOn(o))) {
      el.checked = true
      return toast('Zuerst die Häkchen darunter wegnehmen.')
    }
    const plain = rows.filter((t) => !serviceOf(t))
    if (area === 'unterhalt' && !on) {
      if (!sure(inPlan(plain), 'Einsatzzeit', 'Einsatzzeiten')) return
      // erst die Art, dann die Zeilen: ohne Zeilen und ohne Art wäre das Objekt wieder „ohne Angabe“
      change(id, (x) => withKind(x, area, false))
      for (const t of plain) dropRow(t.id)
    } else change(id, (x) => withKind(x, area, on))
    if (area === 'unterhalt' && on && !plain.length) addRow(id, emptyTask(uid('t'), id, { today: todayISO() }))
  } else if (area === 'winter') change(id, (x) => ({ ...x, winter: { staff: 1, team: [], ...(x.winter || {}), active: on } }))
  else if (area === 'muell') {
    if (!on && !sure(o.waste?.streams || [], 'Tonne', 'Tonnen')) return
    st.muell[id] = on
    if (!on) change(id, (x) => ({ ...x, waste: undefined }))
  } else if (SERVICES[area]) {
    const mine = rows.filter((t) => serviceOf(t) === area)
    if (on) {
      const task = { id: uid('t'), ...fromTemplate(area, { objectId: id, anchor: mondayOf(todayISO()) }) }
      task.recurrence = fromNow(task.recurrence, todayISO())
      if (!kindsHere(o).includes('liegenschaft')) change(id, (x) => withKind(x, 'liegenschaft', true))
      addRow(id, task)
      st.tip[task.id] = true
    } else {
      if (!sure(inPlan(mine), 'Einsatzzeit', 'Einsatzzeiten')) return
      for (const t of mine) dropRow(t.id)
    }
  }
  app.ui.confirm = null
  renderNow()
}

const tipKey = (id, type) => `m:${id}:${type}`
/** Tonne mit den Abfuhrtagen des Orts in den Müllplan; key: gewählte Straße, sonst die passende. null = Ort ohne diese Tonne. */
function withPlan(o, w, town, type, key = '') {
  const plan = town ? townTypes(store(), town).find((t) => t.type === type) : null
  if (!plan) return null
  // andere Straße oder anderer Ort: die Termine der vorigen nicht mitschleppen
  const base = { ...w, streams: w.streams.filter((s) => s.type !== type) }
  const res = applyPicks(base, store(), [{ key: key || suggestVariant(plan.variants, o) || plan.variants[0].key, type }], { newId: uid })
  // Eintrag im Plan unvollständig: dann wie ohne Plan (Rhythmus zum Einstellen)
  return res.missing.length ? null : res.waste
}
const wasteOf = (o) => ({ outWhen: WASTE_DEFAULTS.outWhen, bringBack: WASTE_DEFAULTS.bringBack, minutes: WASTE_DEFAULTS.minutes, ...(o.waste || {}), streams: [...(o.waste?.streams || [])] })
const townHere = (id) => S().town[id] ?? townOfObject(objOf(id), townsOf(store()))

/** Ort bekannt oder gewechselt: angehakte Tonnen bekommen dessen Abfuhrtage; von Hand eingetragene Tage bleiben. */
function applyTown(id) {
  const o = objOf(id)
  const town = townHere(id)
  if (!town || !o.waste?.streams?.length) return
  let w = wasteOf(o)
  for (const s of o.waste.streams) {
    if (!s.source && !S().tip[tipKey(id, s.type)]) continue
    if (s.source && store().places?.[s.source]?.town === town) continue
    const next = withPlan(o, w, town, s.type)
    if (!next) continue
    w = next
    delete S().tip[tipKey(id, s.type)]
  }
  change(id, (x) => ({ ...x, waste: w }))
}

function setWaste(el) {
  const id = cur()
  const { f, type } = el.dataset
  const value = el.value
  if (f === 'town') {
    S().town[id] = value
    applyTown(id)
    return renderNow()
  }
  const town = townHere(id)
  delete S().tip[tipKey(id, type)]
  change(id, (o) => {
    let w = wasteOf(o)
    if (f === 'responsible' || f === 'place') w[f] = value.trim() || undefined
    if (f === 'type' && !el.checked) w.streams = w.streams.filter((s) => s.type !== type)
    if ((f === 'type' && el.checked) || f === 'variant') {
      const planned = withPlan(o, w, town, type, f === 'variant' ? value : '')
      if (planned) w = planned
      else if (!w.streams.some((s) => s.type === type)) {
        w.streams.push({ id: uid('w'), type, recurrence: wasteRecurrence('w2', todayISO()) })
        S().tip[tipKey(id, type)] = true
      }
    }
    if (f === 'rhythm' || f === 'ref')
      w.streams = w.streams.map((s) => {
        if (s.type !== type) return s
        const r = rhythmOf(s)
        return { ...s, recurrence: wasteRecurrence(f === 'rhythm' ? value : r.rhythm, (f === 'ref' && value) || r.ref) }
      })
    for (const k of Object.keys(w)) if (w[k] === undefined) delete w[k]
    return { ...o, waste: w }
  })
  S().muell[id] = true
  renderNow()
}

registerActions({
  'ob-open': (el) => openObject(el.dataset.id),
  'ob-close': () => {
    const st = S()
    const open = rowsOf(st.id).filter((t) => missingIn(shown(t)).length && (shown(t).start || daysOf(shown(t).recurrence).length))
    if (st.draft && st.draft.id === st.id && !st.draft.name) {
      // leeres Blatt: einfach verwerfen; mit Angaben, aber ohne Namen: nachfragen
      if ((st.draft.address || st.draft.kinds?.length) && !confirmStep('ob-verwerfen')) return toast('Das Objekt hat noch keinen Namen und wird so nicht gespeichert. Nochmal klicken zum Verwerfen.')
      delete st.rows[st.id]
      st.draft = null
    } else if (open.length) toast('Eine Einsatzzeit ist noch unvollständig (Tage oder Uhrzeit fehlen).')
    st.id = ''
    app.ui.confirm = null
    renderNow()
  },
  'sites-search': () => {
    app.ui.sitesSearch = document.getElementById('sites-q')?.value || ''
    renderNow()
  },
})

registerActions(
  {
    'ob-new': newObject,
    'ob-f': (el) => {
      const id = cur()
      const f = el.dataset.f
      const value = el.value.trim()
      if (f === 'address') return setAddress(id, el.value)
      if (f === 'name') {
        if (!value && isSaved(id)) return toast('Ohne Namen geht es nicht: der bisherige bleibt.')
        const twin = app.data.objects.find((o) => o.id !== id && o.name.toLowerCase() === value.toLowerCase())
        change(id, (o) => {
          // Kurzname für den Plan geht mit dem Namen mit, solange ihn niemand selbst geändert hat
          const others = app.data.objects.filter((x) => x.id !== id)
          const short = (name) => uniqueShort(name, others.map((x) => x.short), others.map((x) => x.name))
          return { ...o, name: value, short: value && (!o.short || o.short === short(o.name)) ? short(value) : o.short }
        })
        if (twin) toast(`Achtung: „${twin.name}“ gibt es schon.`)
        return renderNow()
      }
      const key = { contact: 'name', phone: 'phone', email: 'email' }[f]
      const list = contactsOf(objOf(id)).map((p) => ({ ...p }))
      list[0] = { ...(list[0] || { role: '', note: '' }), [key]: value }
      const problem = list[0].name && contactsProblem(list.slice(0, 1))
      if (problem) return toast(problem.replace(/^Ansprechpartner 1: /, 'Ansprechperson: '))
      change(id, (o) => withContacts(o, list, () => uid('ap')))
      renderNow()
    },
    'ob-hit': (el) => {
      const h = S().hits[el.dataset.id]?.[Number(el.dataset.i)]
      if (!h) return
      change(el.dataset.id, (o) => ({ ...o, address: h.label, lat: h.lat, lon: h.lon }))
      S().hits[el.dataset.id] = []
      if (S().town[el.dataset.id] === undefined) applyTown(el.dataset.id)
      renderNow()
    },
    'ob-area': (el) => setArea(el.dataset.area, el),
    'ob-add': (el) => {
      const kinds = kindsHere(objOf(el.dataset.id))
      const row = emptyTask(uid('t'), el.dataset.id, { today: todayISO(), ...(kinds.includes('unterhalt') ? {} : { label: 'Stiegenhausreinigung' }) })
      addRow(el.dataset.id, row)
      renderNow()
      document.getElementById(`ob-t-${row.id}-label`)?.focus()
    },
    'ob-t': (el) => {
      const { t: id, f } = el.dataset
      const value = el.value
      const today = todayISO()
      changeTask(id, (t) => {
        if (f === 'label') return { ...t, label: value.trim() || t.label }
        if (f === 'interval') return { ...t, recurrence: withInterval(t.recurrence, value, today) }
        if (f === 'day') return { ...t, recurrence: withDay(t.recurrence, Number(value), el.checked) }
        if (f === 'nth') return { ...t, recurrence: { ...t.recurrence, nth: Number(value) } }
        if (f === 'anchor') return { ...t, recurrence: { ...t.recurrence, anchor: value, from: undefined } }
        if (f === 'date') return { ...t, recurrence: { ...t.recurrence, date: value } }
        return { ...t, [f]: value }
      })
      renderNow()
    },
    'ob-person': (el) => {
      const id = el.dataset.off || el.value
      if (id) changeTask(el.dataset.t, (t) => withPerson(t, id, !el.dataset.off))
      if (!el.dataset.off) el.value = ''
      renderNow()
    },
    'ob-del': (el) => {
      const id = el.dataset.t
      if (app.data.tasks.some((t) => t.id === id) && !confirmStep(`ob-del:${id}`)) return
      dropRow(id)
      app.ui.confirm = null
      renderNow()
    },
    'ob-w': (el) => {
      const f = el.dataset.f
      const value = el.value.trim()
      change(cur(), (o) => {
        const n = Math.round(Number(value))
        const winter = { ...o.winter, [f]: f === 'minutes' ? (n > 0 ? n : undefined) : f === 'staff' ? Math.max(1, n || 1) : value || undefined }
        for (const k of Object.keys(winter)) if (winter[k] === undefined) delete winter[k]
        return { ...o, winter }
      })
      renderNow()
    },
    'ob-w-person': (el) => {
      const id = el.dataset.off || el.value
      if (id)
        change(cur(), (o) => {
          const { regulars, staff } = withPerson({ regulars: o.winter.team || [], staff: o.winter.staff || 1 }, id, !el.dataset.off)
          return { ...o, winter: { ...o.winter, team: regulars, staff } }
        })
      if (!el.dataset.off) el.value = ''
      renderNow()
    },
    'ob-m': setWaste,
  },
  EDIT,
)
