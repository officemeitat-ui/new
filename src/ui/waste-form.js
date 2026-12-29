// Müllplan im Objekt-Dialog: Tonnen mit Rhythmus oder Terminen, Abfuhrkalender
// einlesen (.ics oder eingefügte Termine) und wie die Gänge eingeplant werden.

import { applyPicks, emptyStore, suggestVariant, townOfObject, townsOf, townTypes } from '../core/abfuhrplan.js'
import { copyWaste, datesIn, parseDateList, parseIcs, rhythmOf, streamsFromEntries, WASTE_DEFAULTS, WASTE_RHYTHMS, WASTE_TYPES, wasteRecurrence, wasteSources } from '../core/waste.js'
import { app, confirmStep, registerActions, renderModalKeepingInput, toast } from './context.js'
import { checked, esc, ICON, num, options, uid, val } from './shared.js'

const ROW = /^wsr-/
const deDate = (iso) => iso.split('-').reverse().join('.')

const objectWaste = () => app.data.objects.find((o) => o.id === app.ui.modal?.id)?.waste || {}
const current = () => app.ui.modal?.waste ?? objectWaste()

/** „Müllplan von einem anderen Objekt übernehmen“: Häuser derselben Straße haben meist dieselben Abfuhrtage. */
function copyRow(object, have) {
  const sources = wasteSources(app.data.objects, object.id)
  if (!sources.length) return ''
  const ask = app.ui.confirm === 'waste-copy'
  return `<div class="inline-row waste-copy"><label class="field inline"><span>Wie bei</span><select id="ws-copy-from" aria-label="Müllplan übernehmen von">${options(
    sources.map((x) => [x.id, `${x.name} (${x.types})`]),
    app.ui.modal.wasteCopyFrom || '',
    { empty: 'Objekt wählen …' },
  )}</select></label><button class="btn small ${ask ? 'danger confirm' : ''}" data-action="waste-copy">${ask ? `Die ${have === 1 ? 'eingetragene Abfuhr' : `${have} eingetragenen Abfuhren`} ersetzen?` : 'Müllplan übernehmen'}</button></div>`
}

const store = () => app.data.abfuhrplaene || emptyStore()
const typeId = (t) => t.replace(/[^a-z]/gi, '')

/**
 * Abfuhrplan der Gemeinde: Ort wählen, Tonnen anhaken (Restmüll, Bio, Papier, Plastik, Sondermüll …), bei mehreren
 * Terminen im Ort die passende Straße. „Termine übernehmen“ trägt die Abfuhrtage samt abweichender Gänge ein.
 */
function planBlock(object, w) {
  const towns = townsOf(store())
  if (!towns.length) return `<div class="waste-plan"><h4>Abfuhrplan der Gemeinde</h4><p class="muted">Noch kein Abfuhrplan eingelesen. Im Müllplan „Abfuhrplan einlesen“ wählen, dann hier Ort und Tonnen anhaken.</p></div>`
  const m = app.ui.modal
  const addr = document.getElementById('obj-address')?.value || object.address || ''
  const town = m.wasteTown ?? townOfObject({ ...object, address: addr }, towns)
  const types = town ? townTypes(store(), town) : []
  const have = new Set((w.streams || []).map((x) => x.type))
  const fromPlan = new Map((w.streams || []).filter((x) => x.source).map((x) => [x.type, x.source]))
  const rows = types
    .map(({ type, variants }) => {
      const id = typeId(type)
      const picked = m.wastePick?.[type] ?? (fromPlan.has(type) || (!have.size && ['Restmüll', 'Biomüll', 'Altpapier', 'Leichtverpackung'].includes(type)))
      const variant = m.wasteVariant?.[type] || fromPlan.get(type) || suggestVariant(variants, { ...object, address: addr })
      const label = (v) => `${v.addresses.slice(0, 3).join(', ')}${v.addresses.length > 3 ? ` und ${v.addresses.length - 3} weitere` : ''} (${v.count === 1 ? '1 Termin' : `${v.count} Termine`})`
      return `<div class="waste-pick"><label class="check"><input type="checkbox" id="ws-pt-${id}" ${picked ? 'checked' : ''}><span>${esc(type)}</span></label>${
        variants.length > 1 ? `<select id="ws-pv-${id}" aria-label="Termine für ${esc(type)}">${options(variants.map((v) => [v.key, label(v)]), variant)}</select>` : `<span class="muted">${esc(label(variants[0]))}</span><input type="hidden" id="ws-pv-${id}" value="${esc(variants[0].key)}">`
      }</div>`
    })
    .join('')
  return `<div class="waste-plan"><h4>Abfuhrplan der Gemeinde</h4>
    <div class="form-grid"><label class="field"><span>Ort</span><select id="ws-town" data-change="waste-town">${options(towns.map((t) => [t.town, `${t.town} (${t.count} ${t.count === 1 ? 'Adresse' : 'Adressen'})`]), town, { empty: '– Ort wählen –' })}</select></label></div>
    ${town ? `<p class="note">Welche Tonnen hat das Objekt? Häkchen setzen, dann „Termine übernehmen“: die Abfuhrtage kommen aus dem Plan, auch abweichende Gänge (z. B. raus schon am Freitag).</p>${rows || '<p class="muted">Für diesen Ort sind keine Tonnen im Plan.</p>'}
    <div class="inline-row"><button class="btn small primary" data-action="waste-plan-apply">Termine übernehmen</button></div>` : ''}</div>`
}

export function wasteSection(object) {
  const w = app.ui.modal.waste ?? object.waste ?? {}
  const s = { ...WASTE_DEFAULTS, ...w }
  const streams = w.streams || []
  const rows = streams
    .map((stream, i) => {
      const r = rhythmOf(stream)
      const when =
        r.rhythm === 'dates'
          ? `<textarea id="wsr-dates-${i}" rows="2" aria-label="Termine" placeholder="03.11.2026, 17.11.2026 …">${esc(r.dates.map(deDate).join(', '))}</textarea>`
          : `<label class="waste-ref"><span>${r.rhythm === 'm1' ? 'z. B. am (gleicher Wochentag im Monat)' : 'z. B. am'}</span><input type="date" id="wsr-ref-${i}" value="${esc(r.ref)}"></label>`
      return `<div class="waste-row">
        <select id="wsr-type-${i}" aria-label="Tonne">${options(WASTE_TYPES.map((t) => [t, t]), stream.type)}</select>
        <select id="wsr-rhythm-${i}" aria-label="Rhythmus" data-change="waste-redraw">${options(Object.entries(WASTE_RHYTHMS), r.rhythm)}</select>
        ${when}
        <button class="btn small danger" data-action="waste-remove" data-idx="${i}">Entfernen</button></div>`
    })
    .join('')
  const empOptions = app.data.employees.map((e) => [e.id, e.name])
  return `<section class="waste-form"><h3>${ICON.trash} Müllplan</h3>
    ${planBlock(object, w)}
    <div class="form-grid waste-who">
      <label class="field" title="Automatisch: Stammkraft im Objekt, die zu der Zeit verfügbar ist"><span>Wer stellt die Tonnen raus und zurück?</span><select id="ws-resp">${options(empOptions, s.responsible || '', { empty: 'automatisch (Stammkraft im Objekt)' })}</select></label>
      <label class="field"><span>Müllort (wo stehen die Tonnen?)</span><input type="text" id="ws-place" value="${esc(s.place || '')}" maxlength="120" placeholder="z. B. Müllraum im Hof, Tonnen an den Gehsteig"></label>
    </div>
    <p class="note">Abfuhrtage der Tonnen eintragen. Die Automatik plant das Raus- und Reinstellen beim Personal mit: Passt ein Einsatz im Objekt zeitlich, erledigt die eingeteilte Person es mit (Minuten werden angerechnet). Sonst entsteht ein kurzer eigener Gang, den „Woche planen“ besetzt.</p>
    ${rows || '<p class="muted">Noch keine Abfuhrtage.</p>'}
    <div class="inline-row"><button class="btn small" data-action="waste-add">${ICON.plus} Abfuhr</button></div>
    ${copyRow(object, streams.length)}
    <details class="waste-import" ${app.ui.modal.wasteImport ? 'open' : ''}><summary>Abfuhrkalender einlesen</summary>
      <p class="note">Gemeinden und Entsorger bieten den Abfuhrkalender meist als Kalenderdatei (.ics) an. Datei wählen oder Termine einfügen, eine Zeile je Termin, z. B. „03.11.2026 Restmüll“. Die Art der Tonne wird aus dem Text erkannt.</p>
      <div class="form-grid">
        <label class="field"><span>Kalenderdatei (.ics)</span><input type="file" id="ws-file" accept=".ics,text/calendar,.txt,.csv,text/plain" data-change="waste-file"></label>
        <label class="field"><span>Art, wenn im Text keine steht</span><select id="ws-default-type">${options(WASTE_TYPES.map((t) => [t, t]), 'Restmüll')}</select></label>
        <label class="field wide"><span>Termine einfügen</span><textarea id="ws-paste" rows="3" placeholder="03.11.2026 Restmüll&#10;05.11.2026 Altpapier"></textarea></label>
      </div>
      <button class="btn small" data-action="waste-import">Termine übernehmen</button>
    </details>
    <div class="form-grid">
      <label class="field"><span>Rausstellen</span><select id="ws-out">${options([['vortag', 'am Vorabend'], ['abholtag', 'in der Früh am Abholtag']], s.outWhen)}</select></label>
      <label class="field"><span>Minuten je Gang</span><input type="number" id="ws-min" min="1" step="1" value="${esc(s.minutes)}"></label>
      <label class="check" style="align-self:end"><input type="checkbox" id="ws-back" ${s.bringBack ? 'checked' : ''}><span>Nach der Abholung wieder reinstellen</span></label>
      <label class="field"><span>Zurückstellen</span><select id="ws-backwhen">${options([['abholtag', 'am Abholtag'], ['folgetag', 'am Tag nach der Abholung']], s.backWhen || 'abholtag')}</select></label>
      <label class="field wide"><span>Hinweis (erscheint im Einsatz)</span><input type="text" id="ws-note" value="${esc(s.note || '')}" placeholder="z. B. Schlüssel 3, Tonnen nach dem Leeren auswaschen"></label>
    </div></section>`
}

/** Müllplan aus dem Formular lesen. Ohne Formular im Dialog bleibt der gespeicherte Stand. */
export function readWaste() {
  if (!document.getElementById('ws-out')) return current()
  const prev = current().streams || []
  const streams = []
  for (let i = 0; document.getElementById(`wsr-type-${i}`); i++) {
    const rhythm = val(`wsr-rhythm-${i}`)
    const before = prev[i] ? rhythmOf(prev[i]) : { ref: '', dates: [] }
    const datesEl = document.getElementById(`wsr-dates-${i}`)
    const dates = datesEl ? datesIn(datesEl.value) : before.dates
    const ref = document.getElementById(`wsr-ref-${i}`)?.value || before.ref || dates[0] || app.cur.monday
    const type = val(`wsr-type-${i}`)
    const stream = { id: prev[i]?.id || uid('w'), type, recurrence: wasteRecurrence(rhythm, ref, dates) }
    // aus dem Abfuhrplan: abweichende Gänge und Herkunft bleiben, solange Art und Termine bleiben
    if (prev[i] && prev[i].type === type && rhythm === 'dates') {
      if (prev[i].source) stream.source = prev[i].source
      const moves = Object.fromEntries(Object.entries(prev[i].moves || {}).filter(([d]) => dates.includes(d)))
      if (Object.keys(moves).length) stream.moves = moves
    }
    streams.push(stream)
  }
  const waste = {
    streams,
    outWhen: val('ws-out'),
    bringBack: checked('ws-back'),
    backWhen: val('ws-backwhen') === 'folgetag' ? 'folgetag' : undefined,
    place: val('ws-place').trim() || undefined,
    minutes: Math.max(1, Math.round(num('ws-min') || WASTE_DEFAULTS.minutes)),
    responsible: val('ws-resp') || undefined,
    note: val('ws-note').trim() || undefined,
  }
  for (const k of Object.keys(waste)) if (waste[k] === undefined) delete waste[k]
  return waste
}

function importEntries(entries) {
  if (!entries.length) return toast('Keine Termine erkannt. Format: eine Zeile je Termin, z. B. „03.11.2026 Restmüll“.')
  const waste = readWaste()
  app.ui.modal.waste = { ...waste, streams: streamsFromEntries(entries, waste.streams) }
  app.ui.modal.wasteImport = false
  renderModalKeepingInput(ROW)
  const paste = document.getElementById('ws-paste')
  if (paste) paste.value = ''
  const perType = {}
  for (const e of entries) perType[e.type] = (perType[e.type] || 0) + 1
  toast(`${entries.length} Termine übernommen: ${Object.entries(perType).map(([t, n]) => `${t} ${n}`).join(', ')}. Mit „Speichern“ sichern.`)
}

const parseAny = (text) => (/BEGIN:VCALENDAR/i.test(text) ? parseIcs(text) : parseDateList(text, val('ws-default-type') || 'Restmüll'))

registerActions(
  {
    'waste-add': () => {
      const waste = readWaste()
      app.ui.modal.waste = { ...waste, streams: [...waste.streams, { id: uid('w'), type: 'Restmüll', recurrence: wasteRecurrence('w2', app.cur.monday) }] }
      renderModalKeepingInput(ROW)
    },
    'waste-remove': (el) => {
      const waste = readWaste()
      waste.streams.splice(Number(el.dataset.idx), 1)
      app.ui.modal.waste = waste
      renderModalKeepingInput(ROW)
    },
    'waste-redraw': () => {
      app.ui.modal.waste = readWaste()
      renderModalKeepingInput(ROW)
    },
    'waste-town': () => {
      app.ui.modal.waste = readWaste()
      app.ui.modal.wasteTown = val('ws-town')
      app.ui.modal.wastePick = {}
      app.ui.modal.wasteVariant = {}
      renderModalKeepingInput(/^wsr-|^ws-(pt|pv)-/)
    },
    'waste-plan-apply': () => {
      const town = val('ws-town')
      const types = town ? townTypes(store(), town) : []
      const picks = []
      const m = app.ui.modal
      m.wastePick = {}
      m.wasteVariant = {}
      for (const { type } of types) {
        const id = typeId(type)
        const on = document.getElementById(`ws-pt-${id}`)?.checked
        m.wastePick[type] = !!on
        m.wasteVariant[type] = val(`ws-pv-${id}`)
        if (on) picks.push({ key: val(`ws-pv-${id}`), type })
      }
      if (!picks.length) return toast('Bitte mindestens eine Tonne anhaken.')
      const waste = readWaste()
      const res = applyPicks(waste, store(), picks, { newId: uid })
      m.waste = { ...res.waste, bringBack: waste.bringBack !== false }
      m.wasteTown = town
      renderModalKeepingInput(/^wsr-|^ws-(pt|pv)-|^ws-(town|backwhen|out|back)$/)
      toast(`${picks.map((p) => p.type).join(', ')}: ${res.dates} Abfuhrtermine aus dem Plan ${town} eingetragen${res.replaced.length ? ` (statt Rhythmus bei ${res.replaced.join(', ')})` : ''}. Mit „Speichern“ sichern.`)
    },
    'waste-copy': () => {
      const from = val('ws-copy-from')
      const source = app.data.objects.find((o) => o.id === from)
      if (!source?.waste?.streams?.length) return toast('Bitte zuerst das Objekt wählen, dessen Müllplan gelten soll.')
      const waste = readWaste()
      app.ui.modal.waste = waste
      app.ui.modal.wasteCopyFrom = from
      // schon Abfuhren eingetragen: zweiter Klick ersetzt sie
      if (waste.streams.length && !confirmStep('waste-copy', () => renderModalKeepingInput(ROW))) return
      app.ui.modal.waste = copyWaste(source.waste, { newId: uid, keep: waste })
      app.ui.modal.wasteCopyFrom = ''
      renderModalKeepingInput(/^wsr-|^ws-(out|min|back|copy-from)$/)
      toast(`Müllplan von „${source.name}“ übernommen: ${source.waste.streams.length === 1 ? '1 Abfuhr' : `${source.waste.streams.length} Abfuhren`}. Mit „Speichern“ sichern.`)
    },
    'waste-import': () => {
      app.ui.modal.wasteImport = true
      importEntries(parseAny(val('ws-paste')))
    },
    'waste-file': async (el) => {
      const file = el.files?.[0]
      if (!file) return
      app.ui.modal.wasteImport = true
      importEntries(parseAny(await file.text()))
    },
  },
  { edit: ['verwaltung', 'planung'] },
)
