// Müllplan im Detail (Dialog zum Objektblatt): Tonnen mit Rhythmus oder eigenen Terminen, Abfuhrkalender
// einlesen (.ics oder eingefügte Termine) und wie die Gänge eingeplant werden. Ort, Tonnen, Müllort und wer
// rausstellt stehen im Objektblatt (views/objekt-blatt.js).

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
  return `<section class="waste-form">
    <p class="note">Passt ein Einsatz im Objekt zeitlich, stellt die eingeteilte Person die Tonnen mit raus und rein (die Minuten werden angerechnet). Sonst entsteht ein kurzer eigener Gang, den „Woche planen“ besetzt.</p>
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
    place: current().place,
    minutes: Math.max(1, Math.round(num('ws-min') || WASTE_DEFAULTS.minutes)),
    responsible: current().responsible,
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
