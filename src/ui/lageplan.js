// Lageplan je Objekt: Flächen auf dem Luftbild (basemap.at Orthofoto, ganz Österreich, CC BY 4.0) einzeichnen – für
// Winterdienst (räumen, streuen, Gehsteig), Grünflächen (Rasen, Hecke, Beete) und Außenanlagen (kehren, Parkplatz,
// Spielplatz). Antippen setzt die Ecken, „Fläche fertig“ schließt sie, die App rechnet m² (core/flaechen.js).
// Gespeichert am Objekt: areas[]. Dialog „lp-edit“ { id: Objekt, group }, Karte: ui/weather-map.js (ohne Bibliothek).

import { AREA_GROUPS, AREA_KINDS, areasOf, bboxOf, cleanArea, m2Text, measure, mText, totals } from '../core/flaechen.js'
import { hasCoords } from '../core/geo.js'
import { app, closeModal, mayEdit, openModal, persist, registerActions, registerModal, renderModal, renderNow, toast } from './context.js'
import { googleMap } from './google-karte.js'
import { esc, modalFrame, options, uid, val } from './shared.js'
import { RadarMap } from './weather-map.js'

export const ORTHO = {
  url: 'https://mapsneu.wien.gv.at/basemap/bmaporthofoto30cm/normal/google3857/{z}/{y}/{x}.jpeg',
  attribution: 'Luftbild: <a href="https://basemap.at" target="_blank" rel="noopener">basemap.at</a> (CC BY 4.0)',
  maxZoom: 19,
}
const SALZBURG = { lat: 47.8, lon: 13.045 }
const EDIT = ['verwaltung', 'planung']

const objOf = (id) => (app.data.objects || []).find((o) => o.id === id)
const kindsIn = (group) => Object.entries(AREA_KINDS).filter(([, k]) => !group || k.group === group)
const sizeText = (a) => {
  const m = measure(a)
  return AREA_KINDS[a.kind]?.line ? `${mText(m.m)}${m.m2 ? ` · ${m2Text(m.m2)}` : ''}` : m2Text(m.m2)
}

/** Kurzinfo für Karten und die Objektakte: „Rasen mähen 1.250 m² · Hecke 80 m“ oder ''. */
export function areasSummary(object, group = '') {
  return totals(areasOf(object, group))
    .map((t) => `${t.label} ${AREA_KINDS[t.kind].line ? mText(t.m) : m2Text(t.m2)}`)
    .join(' · ')
}

/** Knopf „Lageplan“ für Seiten und Dialoge. */
export const lageplanButton = (objectId, group, label = 'Lageplan') => `<button class="btn small" data-action="lp-open" data-id="${esc(objectId)}" data-group="${esc(group || '')}">${esc(label)}</button>`

// ---------------------------------------------------------------- Karte

let root = null
let map = null
let fittedFor = ''

function mount(m) {
  const slot = document.getElementById('lp-map')
  if (!slot) return
  if (!root) {
    root = document.createElement('div')
    root.className = 'lp-map-root'
    map = new RadarMap(root, { tiles: ORTHO })
    map.setAttribution('')
    map.onTap = (lat, lon) => tap(lat, lon)
  }
  if (root.parentElement !== slot) slot.replaceChildren(root)
  const o = objOf(m.id)
  const shown = m.areas.filter((a) => !m.group || AREA_KINDS[a.kind]?.group === m.group || m.showAll)
  map.setAreas([
    ...shown.map((a) => ({ points: a.points, color: AREA_KINDS[a.kind]?.color, line: !!AREA_KINDS[a.kind]?.line, label: a.label || AREA_KINDS[a.kind]?.label, selected: a.id === m.sel })),
    ...(m.draw ? [{ points: m.draw.points, color: AREA_KINDS[m.kind]?.color || '#ef4444', line: m.draw.points.length < 3 || !!AREA_KINDS[m.kind]?.line, draft: true }] : []),
  ])
  map.setMarks(hasCoords(o) ? [{ lat: o.lat, lon: o.lon, kind: 'objekt', label: o.name, title: o.name }] : [])
  const key = `${m.id}|${m.group}`
  if (fittedFor !== key) {
    fittedFor = key
    const box = bboxOf(shown)
    if (box) map.fit(pad(box), 0.85)
    else if (hasCoords(o)) map.center(o.lat, o.lon, 18.5)
    else map.center(SALZBURG.lat, SALZBURG.lon, 12)
  } else map.draw()
}
/** etwas Rand um kleine Flächen, damit das Luftbild nicht zu stark vergrößert */
function pad(b) {
  const d = Math.max(0.0004, b.n - b.s, (b.e - b.w) * 0.7)
  const cy = (b.n + b.s) / 2
  const cx = (b.e + b.w) / 2
  return { n: cy + d / 2, s: cy - d / 2, e: cx + d / 1.4, w: cx - d / 1.4 }
}

function tap(lat, lon) {
  const m = app.ui.modal
  if (m?.type !== 'lp-edit') return
  if (!m.draw) {
    // ohne Zeichnen: Fläche unter dem Finger auswählen
    const hit = map.areaAt?.(lat, lon)
    if (hit != null) {
      const shown = m.areas.filter((a) => !m.group || AREA_KINDS[a.kind]?.group === m.group || m.showAll)
      m.sel = shown[hit]?.id || ''
      renderModal()
    }
    return
  }
  m.draw.points.push([lat, lon])
  renderModal()
}

// ---------------------------------------------------------------- Dialog

registerModal('lp-edit', (c, m) => {
  const o = objOf(m.id)
  if (!o) return null
  const ed = mayEdit(EDIT)
  const group = m.group || ''
  const kinds = kindsIn(group)
  const list = m.areas.filter((a) => !group || AREA_KINDS[a.kind]?.group === group)
  const others = m.areas.length - list.length
  const kind = AREA_KINDS[m.kind] || AREA_KINDS[kinds[0][0]]
  queueMicrotask(() => mount(m))
  const drawBar = m.draw
    ? `<div class="lp-bar lp-drawing" role="status"><span><strong>${esc(kind.label)}:</strong> ${m.draw.points.length ? `${m.draw.points.length} ${m.draw.points.length === 1 ? 'Punkt' : 'Punkte'}` : 'auf dem Luftbild die Ecken antippen'}${kind.line ? ' (Strecke: Anfang, Knicke, Ende)' : ''}</span>
        ${kind.line ? `<label class="field inline"><span>Breite (m)</span><input type="number" id="lp-width" min="0" max="50" step="0.5" value="${esc(m.width ?? 1.5)}" style="width:5em"></label>` : ''}
        <button class="btn small" data-action="lp-undo" ${m.draw.points.length ? '' : 'disabled'}>Letzten Punkt weg</button>
        <button class="btn small primary" data-action="lp-finish" ${m.draw.points.length >= (kind.line ? 2 : 3) ? '' : 'disabled'}>${kind.line ? 'Strecke fertig' : 'Fläche fertig'}</button>
        <button class="btn small" data-action="lp-cancel">Abbrechen</button></div>`
    : ed
      ? `<div class="lp-bar"><label class="field inline"><span>Art</span><select id="lp-kind" data-change="lp-kind">${options(kinds.map(([k, x]) => [k, x.label]), m.kind)}</select></label><button class="btn small primary" data-action="lp-start">Neue Fläche zeichnen</button>${hasCoords(o) ? '' : '<span class="muted">Ohne Koordinaten am Objekt: zum Haus zoomen (Objekt → Koordinaten „Suchen“).</span>'}</div>`
      : ''
  const rows = list
    .map((a) => {
      const k = AREA_KINDS[a.kind] || AREA_KINDS.sonstiges
      return `<tr class="${a.id === m.sel ? 'selected' : ''}"><td><i class="lp-dot" style="background:${esc(k.color)}"></i></td>
        <td>${ed ? `<input type="text" id="lp-label-${esc(a.id)}" value="${esc(a.label)}" placeholder="${esc(k.label)}" maxlength="80" data-change="lp-label" data-id="${esc(a.id)}" aria-label="Bezeichnung">` : esc(a.label || k.label)}<br><span class="muted">${esc(k.label)}</span></td>
        <td class="num">${esc(sizeText(a))}</td>
        <td>${ed ? `<button class="btn small danger" data-action="lp-del" data-id="${esc(a.id)}">Löschen</button>` : ''}</td></tr>`
    })
    .join('')
  const sums = totals(list)
    .map((t) => `<span class="pill"><i class="lp-dot" style="background:${esc(t.color)}"></i>${esc(t.label)}: ${esc(AREA_KINDS[t.kind].line ? mText(t.m) : m2Text(t.m2))}</span>`)
    .join(' ')
  return modalFrame({
    title: `Lageplan: ${o.name}`,
    subtitle: group ? AREA_GROUPS[group] : 'alle Flächen',
    wide: true,
    body: `<div class="lp-views seg" role="group" aria-label="Ansicht">${[['luftbild', 'Flächen einzeichnen'], ['google', 'Google Maps']].map(([id, label]) => `<button type="button" class="btn small${(m.view || 'luftbild') === id ? ' primary' : ''}" data-action="lp-view" data-view="${id}" aria-pressed="${(m.view || 'luftbild') === id}">${label}</button>`).join('')}</div>
      ${m.view === 'google' ? googleMap(o, { satellite: true, title: o.name, byAddress: true, empty: 'Für Google Maps fehlt beim Objekt die Adresse.' }) : `${drawBar}
      <div id="lp-map" class="lp-map" tabindex="0" aria-label="Luftbild des Objekts. Ziehen zum Verschieben, Mausrad oder Plus und Minus zum Zoomen, antippen setzt beim Zeichnen einen Punkt."></div>`}
      ${sums ? `<p class="lp-sums">${sums}</p>` : ''}
      ${list.length ? `<div class="table-wrap"><table class="data lp-list"><thead><tr><th></th><th>Fläche</th><th class="num">Größe</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="muted">Noch keine Flächen eingezeichnet.</p>'}
      ${others ? `<p class="note">${others} ${others === 1 ? 'weitere Fläche gehört' : 'weitere Flächen gehören'} zu einem anderen Bereich.</p>` : ''}
      <p class="note">Die Größen sind aus dem Luftbild gemessen und reichen für Planung und Angebot. Für genaue Maße zählt der Plan der Hausverwaltung (im Objektordner ablegen).</p>`,
    foot: `<button class="btn" data-action="close-modal">${ed ? 'Abbrechen' : 'Schließen'}</button>${ed ? '<div class="actions"><button class="btn primary" data-action="lp-save">Lageplan speichern</button></div>' : ''}`,
  })
})

registerActions({
  // Google Maps zeigt den Ort, gezeichnet wird auf dem Luftbild; eine angefangene Fläche bleibt
  'lp-view': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'lp-edit') return
    m.view = el.dataset.view
    renderModal()
  },
  'lp-open': (el) => {
    const o = objOf(el.dataset.id)
    if (!o) return
    const group = el.dataset.group || ''
    fittedFor = ''
    openModal({ type: 'lp-edit', id: o.id, group, areas: structuredClone(o.areas || []), kind: kindsIn(group)[0][0], draw: null, sel: '' })
  },
})

registerActions(
  {
    'lp-kind': () => {
      app.ui.modal.kind = val('lp-kind')
    },
    'lp-start': () => {
      const m = app.ui.modal
      m.kind = val('lp-kind') || m.kind
      m.draw = { points: [] }
      m.sel = ''
      renderModal()
    },
    'lp-undo': () => {
      app.ui.modal.draw?.points.pop()
      renderModal()
    },
    'lp-cancel': () => {
      app.ui.modal.draw = null
      renderModal()
    },
    'lp-finish': () => {
      const m = app.ui.modal
      if (!m.draw) return
      const width = document.getElementById('lp-width') ? Number(val('lp-width')) : undefined
      if (width !== undefined) m.width = width
      const area = cleanArea({ id: uid('fl'), kind: m.kind, label: '', points: m.draw.points, width })
      if (!area) return toast(AREA_KINDS[m.kind]?.line ? 'Eine Strecke braucht mindestens 2 Punkte.' : 'Eine Fläche braucht mindestens 3 Ecken.')
      m.areas.push(area)
      m.sel = area.id
      m.draw = null
      renderModal()
      toast(`${AREA_KINDS[area.kind].label}: ${sizeText(area)}. Unten kann sie noch einen Namen bekommen.`)
    },
    'lp-label': (el) => {
      const a = app.ui.modal.areas.find((x) => x.id === el.dataset.id)
      if (a) a.label = val(`lp-label-${a.id}`).trim().slice(0, 80)
    },
    'lp-del': (el) => {
      const m = app.ui.modal
      m.areas = m.areas.filter((a) => a.id !== el.dataset.id)
      renderModal()
    },
    'lp-save': () => {
      const m = app.ui.modal
      const o = objOf(m.id)
      if (!o) return closeModal()
      for (const a of m.areas) {
        const input = document.getElementById(`lp-label-${a.id}`)
        if (input) a.label = input.value.trim().slice(0, 80)
      }
      const areas = m.areas.map(cleanArea).filter(Boolean)
      if (areas.length) o.areas = areas
      else delete o.areas
      persist()
      closeModal()
      renderNow()
      toast(areas.length ? `Lageplan gespeichert: ${areas.length} ${areas.length === 1 ? 'Fläche' : 'Flächen'}.` : 'Lageplan geleert.')
    },
  },
  { edit: EDIT },
)
