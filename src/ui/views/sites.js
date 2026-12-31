// Objekte & Leistungen: Ansicht (views/objekt-blatt.js), dazu die Dialoge „Leistung im Detail“ und die seltenen Angaben
// zum Objekt (Kurzname, Revier, Anweisungen, Schlüssel, Müllplan im Detail).
// Objektanweisungen mit Übersetzungen für den „Plan am Handy“ (instructionsI18n, core/sprachen.js): von Hand
// oder „Mit KI übersetzen“ (nur, wenn der KI-Assistent eingerichtet ist; Vorschlag, gespeichert erst mit
// dem Objekt). Ändert sich der deutsche Text, gelten die Übersetzungen als veraltet.
// Checkliste am Handy je Leistung (task.checklist): Abschnitt im Dialog der Leistung aus views/checkliste.js.

import { formatDate, mondayOf, todayISO, WEEKDAY_LONG, WEEKDAY_SHORT } from '../../core/dates.js'
import { DEFAULT_HOLIDAY_RULE, HOLIDAY_RULES, NTH_LABEL } from '../../core/plan.js'
import { coordsText, parseCoords } from '../../core/geo.js'
import { objectKeys } from '../../core/keys.js'
import { INTERVALS, intervalOf } from '../../core/objekt-zeilen.js'
import { fromTemplate, MONTHS_SHORT, serviceOf, SERVICE_AREAS, SERVICES } from '../../core/leistungsarten.js'
import { FOREIGN_LANGUAGES, langInfo, staleLanguages, translationRows, updateTranslations } from '../../core/sprachen.js'
import { locationFor } from '../../core/weather.js'
import { app, closeModal, confirmStep, empName, onModalRender, openModal, persist, registerActions, registerModal, registerView, renderModal, renderModalKeepingInput, renderNow, toast } from '../context.js'
import { CATEGORY_LABEL, checkboxes, checked, checkedValues, COLOR_NAMES, dayAt, esc, ICON, modalFrame, num, options, uid, val } from '../shared.js'
import { geocode } from '../geocode.js'
import { readWaste, wasteSection } from '../waste-form.js'
import { weatherEnabled, weatherLocations } from '../weather.js'
import { checklistSection, readChecklist } from './checkliste.js'
import { forgetEdit, newObject, objectsView, openObject, removeTaskEverywhere } from './objekt-blatt.js'

const sprStatus = (r) => (r.stale ? '<span class="pill warning">veraltet</span>' : r.text ? `<span class="pill ok">${r.ki ? 'mit KI, freigegeben' : 'aktuell'}</span>` : '<span class="pill na">fehlt</span>')

/** Übersetzungen der Anweisung für den Plan am Handy: je Sprache ein Feld mit Stand, „Passt noch“, KI-Vorschlag. */
function translationSection(o) {
  const rows = translationRows(o)
  const fresh = rows.filter((r) => r.text && !r.stale).length
  const stale = rows.filter((r) => r.stale).length
  return `<details class="spr-box"${stale ? ' open' : ''}><summary>Übersetzungen für Mitarbeitende <span class="muted">(${fresh} von ${rows.length} aktuell${stale ? `, ${stale} veraltet` : ''})</span></summary>
    <p class="note">Im „Plan am Handy“ sieht jede Person die Anweisung in ihrer Sprache (Mitarbeitende → Bearbeiten → Sprache am Handy). Ändert sich der deutsche Text, gilt eine Übersetzung als veraltet: Am Handy steht dann zusätzlich der deutsche Text. „Passt noch“, wenn die Änderung die Übersetzung nicht betrifft.</p>
    <div class="form-grid">${rows
      .map(
        (r) => `<div class="field wide"><label for="spr-${r.id}">${esc(r.label)} (<span lang="${esc(r.html)}">${esc(r.own)}</span>) <span id="spr-st-${r.id}">${sprStatus(r)}</span></label>
      <textarea id="spr-${r.id}" rows="2" lang="${esc(r.html)}" style="font-family:inherit;font-size:inherit">${esc(r.text)}</textarea>
      ${r.stale ? `<span><button class="btn small" data-action="spr-passt" data-lang="${r.id}" title="Die Änderung am deutschen Text betrifft diese Übersetzung nicht">Passt noch</button></span>` : ''}${r.at ? `<small class="muted">${r.ki ? 'mit KI übersetzt, ' : ''}gespeichert am ${esc(formatDate(dayAt(r.at)))}${r.by ? ` von ${esc(r.by)}` : ''}</small>` : ''}</div>`,
      )
      .join('')}</div>
    <p class="spr-ki-line" hidden><button class="btn small" id="spr-ki" data-action="spr-ki">Mit KI übersetzen</button> <span class="muted">schickt nur den deutschen Text an den KI-Dienst; das Ergebnis ist ein Vorschlag zum Prüfen</span></p>
    <div id="spr-vorschau"></div>
  </details>`
}

// „Mit KI übersetzen“ nur, wenn der KI-Assistent eingerichtet ist (ki.php meldet „aktiv“); einmal je Sitzung gefragt
const kiCheck = { ok: null, at: 0 }
onModalRender(($modal) => {
  const line = $modal.querySelector('.spr-ki-line')
  if (!line || app.config?.assistant === false) return
  const show = () => kiCheck.ok && line.removeAttribute('hidden')
  if (kiCheck.ok !== null || Date.now() - kiCheck.at < 300e3) return show()
  kiCheck.at = Date.now()
  import('../../ai/translate.js')
    .then((m) => m.kiReady())
    .then((ok) => {
      kiCheck.ok = ok || null
      if (ok && document.body.contains(line)) show()
    })
})

/** Vorschlag der KI zur Prüfung: je Sprache Text und Haken (übernehmen); nichts ist gespeichert. */
function proposalHtml(texts) {
  const items = FOREIGN_LANGUAGES.filter((l) => texts[l.id])
    .map((l) => {
      const field = document.getElementById(`spr-${l.id}`)
      const keep = field?.value.trim() && !document.getElementById(`spr-st-${l.id}`)?.textContent.includes('veraltet')
      return `<li><label class="check"><input type="checkbox" id="spr-v-${l.id}" ${keep ? '' : 'checked'}><span><strong>${esc(l.label)}</strong>: <span lang="${esc(l.html)}" id="spr-vt-${l.id}">${esc(texts[l.id])}</span></span></label></li>`
    })
    .join('')
  return `<div class="banner warn-banner spr-vorschlag"><p><strong>Vorschlag der KI – bitte lesen.</strong> Übernommen wird nur, was angehakt ist; gespeichert erst mit „Speichern“. Vorhandene aktuelle Übersetzungen sind nicht angehakt.</p>
    <ul style="margin:0;padding-left:0;list-style:none;flex:1 1 100%">${items}</ul>
    <div class="actions"><button class="btn small" data-action="spr-ki-weg">Verwerfen</button><button class="btn small primary" data-action="spr-ki-ok">Übernehmen</button></div></div>`
}

/** Schlüssel des Objekts aus dem Schlüsselbuch (null, wenn das Objekt dort nicht geführt wird oder das Modul fehlt). */
function bookKeys(objectId) {
  const book = app.data.schluessel?.keys || []
  if (!objectId || !book.some((k) => k.objectId === objectId)) return null
  return objectKeys(book, objectId)
}

const PARTS = { info: 'Weitere Angaben', anweisung: 'Anweisungen fürs Personal', schluessel: 'Schlüssel', muell: 'Müllplan im Detail' }

/** Seltene Angaben zum Objekt, je Dialog ein Teil (Knöpfe am Ende des Objektblatts). Alles andere steht im Blatt. */
function objectModal(c, { id, part = 'info' }) {
  const o = app.data.objects.find((x) => x.id === id)
  if (!o) return null
  const body = { info: infoPart, anweisung: instructionPart, schluessel: keysPart, muell: wasteSection }[part](o)
  return modalFrame({
    title: PARTS[part],
    subtitle: esc(o.name),
    color: o.color,
    body,
    foot: `<span></span><div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="obj-save" data-id="${esc(o.id)}">Speichern</button></div>`,
  })
}

function infoPart(o) {
  const regions = [...new Set(app.data.objects.map((x) => x.region).filter(Boolean))]
  return `<div class="form-grid">
      <label class="field"><span>Kurzname (für den Plan)</span><input type="text" id="obj-short" value="${esc(o.short)}"></label>
      <label class="field"><span>Revier</span><input type="text" id="obj-region" list="region-list" value="${esc(o.region || '')}"><datalist id="region-list">${regions.map((r) => `<option value="${esc(r)}">`).join('')}</datalist></label>
      <label class="field"><span>Farbe</span><select id="obj-color">${COLOR_NAMES.map((n, i) => `<option value="${i + 1}" ${o.color === i + 1 ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
      <label class="field"><span>Budget (Sollstunden im Monat)</span><input type="number" id="obj-budget" min="0" step="1" value="${esc(o.budgetHoursMonth ?? '')}" placeholder="laut Kalkulation"></label>
      <label class="field wide"><span>E-Mail für den Leistungsnachweis</span><input type="email" id="obj-proofemail" value="${esc(o.proofEmail || '')}" placeholder="z. B. hausverwaltung@beispiel.at"></label>
      ${weatherEnabled() ? `<label class="field"><span>Ort für Wetter und Schnee-Alarm</span><select id="obj-weatherplace">${options([['', `wie Revier (${locationFor({ region: o.region }, weatherLocations())?.name || '–'})`], ...weatherLocations().map((l) => [l.name, l.name])], o.weatherPlace || '')}</select></label>` : ''}
      <label class="field"><span>Punkt auf der Karte (für die Fahrzeit)</span><span class="input-btn"><input type="text" id="obj-coords" value="${esc(coordsText(o))}" placeholder="z. B. 47.80950, 13.05500"><button class="btn small" data-action="obj-geocode" title="Aus der Adresse suchen">Suchen</button></span></label>
      <label class="field wide"><span>Sonntagsarbeit erlaubt aufgrund (Ausnahme von der Wochenendruhe)</span><input type="text" id="obj-sundaybasis" value="${esc(o.sundayBasis || '')}" placeholder="z. B. Krankenanstalt oder Betriebsvereinbarung vom …, leer = wie unter „Regeln“"></label>
      <label class="check wide"><input type="checkbox" id="obj-trained" ${o.onlyTrained ? 'checked' : ''}><span>Nur eingeschultes Personal (Schlüssel, Alarm, Hygiene)</span></label>
    </div>`
}

const instructionPart = (o) => `<div class="form-grid">
    <label class="field wide"><span>Anweisungen (stehen im Einsatz, für Vertretungen und im Plan am Handy)</span><textarea id="obj-instructions" rows="4" style="font-family:inherit;font-size:inherit">${esc(o.instructions || '')}</textarea></label>
    <div class="wide">${translationSection(o)}</div></div>
    <p class="note">Keine Alarmcodes oder Passwörter eintragen: Alle im Büro und die Mitarbeitenden am Handy lesen diesen Text.</p>`

function keysPart(o) {
  const book = bookKeys(o.id)
  if (book)
    return `<p>${book.map((k) => `${esc(k.label)}${k.no ? ` (${esc(k.no)})` : ''}: <strong>${k.holderId ? esc(empName(k.holderId)) : 'im Büro'}</strong>`).join(' · ') || 'Keine aktiven Schlüssel.'}</p>
      <p class="note">Die Schlüssel dieses Objekts stehen im Schlüsselbuch (Ausgabe, Rückgabe, Quittung). <button class="btn small" data-action="keys-open-object" data-obj="${esc(o.id)}">Im Schlüsselbuch öffnen</button></p>`
  const keys = app.ui.modal.keys ?? o.keys ?? []
  const people = app.data.employees.map((e) => [e.id, e.name])
  return `${keys.map((k, i) => `<div class="inline-row"><input type="text" id="key-label-${i}" value="${esc(k.label)}" aria-label="Schlüssel"><select id="key-holder-${i}" aria-label="Bei">${options(people, k.holderId, { empty: 'im Büro' })}</select><button class="btn small danger" data-action="key-remove" data-idx="${i}">Entfernen</button></div>`).join('') || '<p class="muted">Noch kein Schlüssel eingetragen.</p>'}
    <button class="btn small" id="key-add" data-action="key-add">${ICON.plus} Schlüssel</button>
    <p class="note">Ist ein Schlüssel hinterlegt, zeigt der Plan bei jeder Vertretung ohne Schlüssel „Schlüsselübergabe nötig“.</p>`
}

function readKeys() {
  const keys = []
  for (let i = 0; document.getElementById(`key-label-${i}`); i++) {
    const label = val(`key-label-${i}`).trim()
    if (label) keys.push({ id: `k${i}${Date.now().toString(36)}`, label, holderId: val(`key-holder-${i}`) })
  }
  return keys
}

function taskModal(c, { id, objectId, preset }) {
  const t =
    id === 'new' && preset
      ? { regulars: [], skills: [], ...structuredClone(preset), id: 'new', objectId: objectId || preset.objectId || app.data.objects[0]?.id }
      : id === 'new'
      ? { id: 'new', objectId: objectId || app.data.objects[0]?.id, label: '', category: 'reinigung', recurrence: { type: 'weekly', weekdays: [1, 2, 3, 4, 5], everyWeeks: 1, anchor: c.monday }, start: '18:00', end: '20:00', staff: 1, regulars: [], skills: [], holidayRule: DEFAULT_HOLIDAY_RULE, breakMin: 0 }
      : app.data.tasks.find((x) => x.id === id)
  if (!t) return null
  const r = t.recurrence
  const type = r.type
  const monthly = type === 'monthly' ? r : { mode: 'nth', nth: 1, weekday: r.weekdays?.[0] || 1, day: 1, everyMonths: 1, anchor: `${c.monday.slice(0, 7)}-01` }
  const obj = app.data.objects.find((o) => o.id === t.objectId)
  const confirmDel = app.ui.confirm === 'task-delete'
  return modalFrame({
    title: id === 'new' ? 'Leistung anlegen' : t.label,
    subtitle: esc(obj?.name || ''),
    color: obj?.color,
    body: `<div class="form-grid">
        <label class="field"><span>Objekt</span><select id="task-object">${options(app.data.objects.map((o) => [o.id, o.name]), t.objectId)}</select></label>
        <label class="field"><span>Bezeichnung</span><input type="text" id="task-label" value="${esc(t.label)}" placeholder="z. B. Büroreinigung"></label>
        <label class="field"><span>Art</span><select id="task-category">${options(Object.entries(CATEGORY_LABEL), t.category)}</select></label>
        <label class="field"><span>Leistungsart</span><select id="task-service">${options([['', 'Reinigung (allgemein)'], ...Object.entries(SERVICES).map(([k, x]) => [k, `${SERVICE_AREAS[x.area]}: ${x.label}`])], serviceOf(t))}</select></label>
        <label class="field"><span>Intervall</span><select id="task-interval" data-toggle="rhythm">${options(INTERVALS, intervalOf(r))}</select></label>
      </div>
      <div class="form-grid" data-rhythm="w1 w2 w3 w4" ${type === 'weekly' ? '' : 'hidden'}>
        <div class="field wide"><span>Wochentage</span><div class="weekday-picker">${[1, 2, 3, 4, 5, 6, 7].map((d) => `<label><input type="checkbox" name="task-wd" value="${d}" ${type === 'weekly' && r.weekdays.includes(d) ? 'checked' : ''}>${WEEKDAY_SHORT[d - 1]}</label>`).join('')}</div></div>
        <label class="field"><span>Erstmals in der Woche vom</span><input type="date" id="task-anchor" value="${esc(r.anchor || c.monday)}"></label>
        <label class="field"><span>Gültig bis (optional)</span><input type="date" id="task-until" value="${esc(r.until || '')}"></label>
      </div>
      <div class="form-grid" data-rhythm="m1 m2 m3 m6 m12" ${type === 'monthly' ? '' : 'hidden'}>
        <label class="field"><span>Termin</span><select id="task-mmode" data-toggle="mmode">${options([['nth', 'Wochentag im Monat'], ['day', 'fixer Tag im Monat']], monthly.mode)}</select></label>
        <label class="field" data-mmode="nth" ${monthly.mode === 'day' ? 'hidden' : ''}><span>Welcher</span><select id="task-nth">${options(Object.entries(NTH_LABEL).sort((a, b) => (a[0] === '-1') - (b[0] === '-1') || a[0] - b[0]), monthly.nth)}</select></label>
        <label class="field" data-mmode="nth" ${monthly.mode === 'day' ? 'hidden' : ''}><span>Wochentag</span><select id="task-mweekday">${options(WEEKDAY_LONG.map((n, i) => [i + 1, n]), monthly.weekday)}</select></label>
        <label class="field" data-mmode="day" ${monthly.mode === 'day' ? '' : 'hidden'}><span>Tag im Monat</span><input type="number" id="task-mday" min="1" max="31" step="1" value="${esc(monthly.day || 1)}"><small class="muted">31 = immer Monatsletzter</small></label>
        <label class="field"><span>Erstmals im Monat</span><input type="month" id="task-manchor" value="${esc((monthly.anchor || c.monday).slice(0, 7))}"></label>
        <label class="field"><span>Gültig bis (optional)</span><input type="date" id="task-muntil" value="${esc(type === 'monthly' ? r.until || '' : '')}"></label>
      </div>
      <div class="form-grid" data-rhythm="once" ${type === 'once' ? '' : 'hidden'}>
        <label class="field"><span>Datum</span><input type="date" id="task-date" value="${esc(type === 'once' ? r.date : c.monday)}"></label>
      </div>
      <div class="form-grid" data-rhythm="w1 w2 w3 w4 m1 m2 m3 m6 m12" ${type === 'once' ? 'hidden' : ''}>
        <div class="field wide"><span>Saison (nur in diesen Monaten, nichts angehakt = ganzjährig)</span><div class="weekday-picker">${MONTHS_SHORT.map((m, i) => `<label><input type="checkbox" name="task-season" value="${i + 1}" ${(r.months || []).includes(i + 1) ? 'checked' : ''}>${m}</label>`).join('')}</div></div>
      </div>
      <div class="form-grid">
        <label class="field"><span>Beginn</span><input type="time" id="task-start" value="${esc(t.start)}"></label>
        <label class="field"><span>Ende</span><input type="time" id="task-end" value="${esc(t.end)}"></label>
        <label class="field"><span>Personen</span><input type="number" id="task-staff" min="1" step="1" value="${esc(t.staff)}"></label>
        <label class="field"><span>An Feiertagen</span><select id="task-holiday">${options(Object.entries(HOLIDAY_RULES), t.holidayRule || DEFAULT_HOLIDAY_RULE)}</select></label>
        <label class="field"><span>Pause (min)</span><input type="number" id="task-break" min="0" max="240" step="5" value="${Number(t.breakMin) > 0 ? Number(t.breakMin) : ''}" placeholder="automatisch"><small class="muted">unbezahlt; leer = laut Regeln (30 min ab 6 h)</small></label>
        <label class="field"><span>Fahrzeit danach (min)</span><input type="number" id="task-travel" min="0" step="5" value="${Number.isFinite(t.travelAfterMin) ? t.travelAfterMin : ''}" placeholder="automatisch"></label>
        <label class="field wide"><span>Fahrtnotiz (Standard, je Woche änderbar)</span><input type="text" id="task-travel-note" value="${esc(t.travelNote || '')}" placeholder="z. B. Firmenauto zurück ins Lager"></label>
        <label class="check wide"><input type="checkbox" id="task-outdoor" ${t.outdoor ? 'checked' : ''}><span>Arbeit im Freien (Außenanlage, Fassade, Glas außen): Hinweise bei Hitze und Sturm</span></label>
      </div>
      <section><h3>Stammkraft</h3><div class="form-grid">${checkboxes('task-reg', app.data.employees.filter((e) => !obj?.region || !e.team || e.team === obj.region || t.regulars.includes(e.id)).map((e) => [e.id, e.name]), t.regulars || [])}</div><p class="note">Angezeigt werden Personen aus dem Revier des Objekts.</p></section>
      <section><h3>Benötigte Qualifikation</h3><div class="form-grid">${checkboxes('task-skill', (app.data.skills || []).map((s) => [s, s]), t.skills || [])}</div></section>
      ${checklistSection(t)}`,
    foot: `${id === 'new' ? '<span></span>' : `<button class="btn ${confirmDel ? 'danger confirm' : 'danger'}" data-action="task-delete" data-id="${esc(t.id)}">${confirmDel ? 'Wirklich löschen?' : 'Löschen'}</button>`}
      <div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="task-save" data-id="${esc(t.id)}">Speichern</button></div>`,
  })
}

function readRecurrence() {
  const interval = val('task-interval')
  const type = interval === 'once' ? 'once' : interval.startsWith('m') ? 'monthly' : 'weekly'
  const every = Number(interval.slice(1)) || 1
  const months = checkedValues('task-season').map(Number)
  const season = months.length && months.length < 12 ? { months } : {}
  if (type === 'once') return { type: 'once', date: val('task-date') }
  if (type === 'monthly') {
    const mode = val('task-mmode')
    return {
      type: 'monthly',
      mode,
      ...(mode === 'day' ? { day: Math.min(31, Math.max(1, Math.round(num('task-mday') || 1))) } : { nth: Number(val('task-nth')) || 1, weekday: Number(val('task-mweekday')) || 1 }),
      everyMonths: every,
      anchor: `${val('task-manchor') || app.cur.monday.slice(0, 7)}-01`,
      ...(val('task-muntil') ? { until: val('task-muntil') } : {}),
      ...season,
    }
  }
  return { type: 'weekly', ...season, weekdays: checkedValues('task-wd').map(Number), everyWeeks: every, anchor: val('task-anchor') || app.cur.monday, ...(val('task-until') ? { until: val('task-until') } : {}) }
}

/**
 * „Erstmals in der Woche vom … / im Monat …“ in der Zukunft gilt auch als Beginn
 * (vorher nur als Takt: der Einsatz erschien schon in früheren Wochen).
 * Ein Anker in der Vergangenheit bleibt reiner Takt, damit veröffentlichte Wochen unverändert bleiben.
 */
function withStart(recurrence, old) {
  if (recurrence.type === 'once' || !recurrence.anchor) return recurrence
  const start = recurrence.type === 'monthly' ? recurrence.anchor : mondayOf(recurrence.anchor)
  const now = recurrence.type === 'monthly' ? `${todayISO().slice(0, 7)}-01` : mondayOf(todayISO())
  if (old && old.anchor === recurrence.anchor) return old.from ? { ...recurrence, from: old.from } : recurrence
  return start > now ? { ...recurrence, from: start } : recurrence
}

function readTaskForm(existing) {
  const recurrence = withStart(readRecurrence(), existing?.recurrence)
  return {
    ...existing,
    objectId: val('task-object'),
    label: val('task-label').trim(),
    category: val('task-category'),
    service: val('task-service') || undefined,
    recurrence,
    start: val('task-start'),
    end: val('task-end'),
    staff: Math.max(1, Math.round(num('task-staff') || 1)),
    holidayRule: val('task-holiday'),
    breakMin: val('task-break').trim() === '' ? undefined : Math.max(0, Math.min(240, Math.round(num('task-break') ?? 0))) || undefined,
    travelAfterMin: val('task-travel').trim() === '' ? undefined : Math.max(0, Math.round(num('task-travel') ?? 0)),
    travelNote: val('task-travel-note').trim() || undefined,
    regulars: checkedValues('task-reg'),
    skills: checkedValues('task-skill'),
    outdoor: checked('task-outdoor') || undefined,
    checklist: readChecklist(existing),
  }
}

registerView({ id: 'sites', order: 90, label: 'Objekte & Leistungen', group: 'stamm', module: 'verwaltung', render: objectsView })
registerModal('object', objectModal, { module: 'verwaltung' })
registerModal('task', taskModal, { module: 'verwaltung' })

registerActions(
  {
    // „Objekt anlegen“ und „Objekt bearbeiten“ aus allen Bereichen: das Objektblatt; data-focus: gleich zum Müllplan oder Winterdienst
    'obj-edit': (el) => (el.dataset.id === 'new' ? newObject() : openObject(el.dataset.id, { 'waste-form': 'ob-muell', winter: 'ob-winter' }[el.dataset.focus])),
    'obj-more': (el) => openModal({ type: 'object', id: el.dataset.id, part: el.dataset.part || 'info' }),
    'key-add': () => {
      app.ui.modal.keys = [...readKeys(), { label: 'Haupteingang', holderId: '' }]
      renderModalKeepingInput(/^key-/)
    },
    'key-remove': (el) => {
      const keys = readKeys()
      keys.splice(Number(el.dataset.idx), 1)
      app.ui.modal.keys = keys
      renderModalKeepingInput(/^key-/)
    },
    'obj-geocode': async (el) => {
      const address = app.data.objects.find((o) => o.id === app.ui.modal?.id)?.address
      if (!address) return toast('Bitte zuerst im Objektblatt die Adresse eintragen.')
      el.disabled = true
      try {
        const hit = await geocode(address)
        if (!hit) return toast('Adresse bei OpenStreetMap nicht gefunden. Koordinaten von Hand eintragen (z. B. aus Google Maps: Rechtsklick auf den Ort).')
        document.getElementById('obj-coords').value = `${hit.lat.toFixed(5)}, ${hit.lon.toFixed(5)}`
        toast(`Gefunden: ${hit.label}`)
      } catch (err) {
        toast(`Suche nicht möglich: ${err.message}`)
      } finally {
        el.disabled = false
      }
    },
    'obj-save': (el) => {
      const existing = app.data.objects.find((o) => o.id === el.dataset.id)
      if (!existing) return closeModal()
      // je Dialog nur ein Teil: was nicht zu sehen ist, bleibt, wie es war
      const has = (id) => !!document.getElementById(id)
      const obj = { ...existing }
      if (has('obj-short')) {
        const coords = val('obj-coords').trim()
        if (coords && !parseCoords(coords)) return toast('Den Punkt bitte als „Breite, Länge“ eintragen, z. B. 47.80950, 13.05500.')
        Object.assign(obj, {
          short: val('obj-short').trim() || obj.name.split(' ')[0],
          region: val('obj-region').trim() || undefined,
          color: Number(val('obj-color')) || 1,
          budgetHoursMonth: num('obj-budget') || undefined,
          proofEmail: val('obj-proofemail').trim() || undefined,
          lat: parseCoords(coords)?.lat,
          lon: parseCoords(coords)?.lon,
          sundayBasis: val('obj-sundaybasis').trim() || undefined,
          onlyTrained: checked('obj-trained'),
        })
        if (obj.proofEmail && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(obj.proofEmail)) return toast('Die E-Mail-Adresse für den Leistungsnachweis sieht nicht richtig aus.')
      }
      if (has('obj-weatherplace')) obj.weatherPlace = val('obj-weatherplace') || undefined
      if (has('key-add')) obj.keys = readKeys()
      if (has('ws-out')) obj.waste = readWaste()
      const texts = has('obj-instructions')
      if (texts) {
        obj.instructions = val('obj-instructions').trim() || undefined
        const field = (id) => document.getElementById(`spr-${id}`)
        const inputs = Object.fromEntries(FOREIGN_LANGUAGES.map((l) => [l.id, field(l.id).value]))
        const confirmed = FOREIGN_LANGUAGES.filter((l) => field(l.id).dataset.ok).map((l) => l.id)
        const ki = FOREIGN_LANGUAGES.filter((l) => field(l.id).dataset.ki && field(l.id).value.trim() === field(l.id).dataset.ki.trim()).map((l) => l.id)
        obj.instructionsI18n = updateTranslations(existing, obj.instructions, inputs, { confirmed, ki, by: app.user?.name || '', at: todayISO() })
      }
      for (const k of Object.keys(obj)) if (obj[k] === undefined) delete obj[k]
      app.data.objects = app.data.objects.map((o) => (o.id === obj.id ? obj : o))
      persist()
      closeModal()
      renderNow()
      const stale = texts ? staleLanguages(obj) : []
      if (stale.length) toast(`Gespeichert. Übersetzung veraltet (${stale.map((x) => langInfo(x).label).join(', ')}): am Handy steht dazu der deutsche Text. Bitte unter „Übersetzungen für Mitarbeitende“ anpassen.`)
    },
    'spr-passt': (el) => {
      const field = document.getElementById(`spr-${el.dataset.lang}`)
      if (!field) return
      field.dataset.ok = '1'
      document.getElementById(`spr-st-${el.dataset.lang}`).innerHTML = '<span class="pill ok">passt, wird beim Speichern bestätigt</span>'
      el.remove()
    },
    'spr-ki': async (el) => {
      const german = val('obj-instructions').trim()
      if (!german) return toast('Bitte zuerst die Anweisung auf Deutsch eintragen.')
      const box = document.getElementById('spr-vorschau')
      el.disabled = true
      el.textContent = 'Wird übersetzt …'
      try {
        const { translateText } = await import('../../ai/translate.js')
        const texts = await translateText(german, FOREIGN_LANGUAGES.map((l) => l.id))
        if (!Object.keys(texts).length) return toast('Die KI hat keine Übersetzung geliefert. Bitte von Hand übersetzen.')
        if (box) {
          box.dataset.german = german
          box.innerHTML = proposalHtml(texts)
        }
      } catch (err) {
        toast(`Übersetzen nicht möglich: ${err.message}`)
      } finally {
        el.disabled = false
        el.textContent = 'Mit KI übersetzen'
      }
    },
    'spr-ki-ok': () => {
      const box = document.getElementById('spr-vorschau')
      if (box?.dataset.german && box.dataset.german !== val('obj-instructions').trim()) {
        box.innerHTML = ''
        return toast('Der deutsche Text wurde inzwischen geändert. Bitte noch einmal übersetzen.')
      }
      let n = 0
      for (const l of FOREIGN_LANGUAGES) {
        const text = document.getElementById(`spr-vt-${l.id}`)?.textContent
        if (!text || !document.getElementById(`spr-v-${l.id}`)?.checked) continue
        const field = document.getElementById(`spr-${l.id}`)
        field.value = text
        field.dataset.ki = text
        document.getElementById(`spr-st-${l.id}`).innerHTML = '<span class="pill info">Vorschlag der KI, noch nicht gespeichert</span>'
        n++
      }
      if (box) box.innerHTML = ''
      toast(n ? `${n} ${n === 1 ? 'Übersetzung' : 'Übersetzungen'} übernommen. Bitte prüfen und mit „Speichern“ sichern.` : 'Nichts angehakt, nichts übernommen.')
    },
    'spr-ki-weg': () => {
      const box = document.getElementById('spr-vorschau')
      if (box) box.innerHTML = ''
    },
    'obj-delete': (el) => {
      if (!confirmStep('obj-delete')) return
      const id = el.dataset.id
      for (const t of app.data.tasks.filter((x) => x.objectId === id)) removeTaskEverywhere(t.id)
      for (const action of ['out', 'in']) removeTaskEverywhere(`muell-${id}-${action}`)
      app.data.objects = app.data.objects.filter((o) => o.id !== id)
      for (const e of app.data.employees) e.trained = (e.trained || []).filter((x) => x !== id)
      persist()
      renderNow()
    },
    'task-edit': (el) => {
      if (!app.data.objects.length) return toast('Bitte zuerst ein Objekt anlegen.')
      // Vorlage einer Leistungsart (Rasenschnitt, Rigolen …): data-service vorausfüllen
      const preset = el.dataset.service ? fromTemplate(el.dataset.service, { objectId: el.dataset.obj, anchor: app.cur.monday }) : undefined
      openModal({ type: 'task', id: el.dataset.id, objectId: el.dataset.obj, preset })
    },
    'task-save': (el) => {
      const id = el.dataset.id
      const existing = id === 'new' ? { id: uid('t') } : app.data.tasks.find((t) => t.id === id)
      const task = readTaskForm(existing)
      if (!task.label) return toast('Bitte eine Bezeichnung eingeben.')
      if (task.recurrence.type === 'weekly' && !task.recurrence.weekdays.length) return toast('Bitte mindestens einen Wochentag wählen.')
      if (!task.start || !task.end) return toast('Bitte Beginn und Ende angeben.')
      for (const k of Object.keys(task)) if (task[k] === undefined) delete task[k]
      if (id === 'new') app.data.tasks.push(task)
      else app.data.tasks = app.data.tasks.map((t) => (t.id === id ? task : t))
      forgetEdit(id)
      for (const empId of task.regulars) {
        const emp = app.data.employees.find((e) => e.id === empId)
        if (emp && !(emp.trained || []).includes(task.objectId)) emp.trained = [...(emp.trained || []), task.objectId]
      }
      persist()
      closeModal()
      renderNow()
      toast(`Leistung „${task.label}“ gespeichert. Mit „Woche planen“ einteilen.`)
    },
    'task-delete': (el) => {
      if (app.ui.confirm !== 'task-delete') {
        app.ui.confirm = 'task-delete'
        return renderModal()
      }
      removeTaskEverywhere(el.dataset.id)
      forgetEdit(el.dataset.id)
      persist()
      closeModal()
      renderNow()
    },
  },
  { edit: 'verwaltung' },
)
