// Übersicht (Startseite): alle Bereiche der eigenen Rolle auf einen Blick.
// Je Bereich eine Karte mit dem, was offen ist (Zähler der Ansichten), und
// einem Klick hinein; für die Einsatzplanung der Stand der Woche. Wer nur
// ein Werkzeug darf, sieht nur dessen Karte.

import { addDays, formatDate, isoWeek, mondayOf, todayISO } from '../../core/dates.js'
import { app, countsPending, navSections, openModal, registerActions, registerModal, registerView, visibleViews } from '../context.js'
import { weekSteps } from '../flow.js'
import { todoOrLast, todoPending } from '../modals/todo.js'
import { esc, ICON, modalFrame } from '../shared.js'
import { isMobile } from '../mobile.js'
import { navIcon } from '../sidebar.js'
import { cleo, moodFor } from '../mascot.js'
import { activeSeason, seasonDeco, seasonInfo } from '../season.js'
import { appointmentsOfDay } from './appointments.js'
import { tagesband, uhrzeit } from '../../core/tagesband.js'
import { proposalSummary } from './disponent.js'

/**
 * Karten anderer Module auf der Übersicht (z. B. Mattenwechsel für das Büro, „Meine Tour heute“ für Fahrer):
 * { id, available() → bool, render(c) → HTML }. Später geladene Module melden sie beim Laden an; nach dem Laden im
 * Hintergrund zeichnet die App neu (app.js). Die Rechnung bleibt im Modul, hier steht nur der Platz.
 */
const HOME_CARDS = []
export function registerHomeCard(card) {
  const i = HOME_CARDS.findIndex((x) => x.id === card.id)
  if (i >= 0) HOME_CARDS.splice(i, 1, card)
  else HOME_CARDS.push(card)
}
function moduleCards(c) {
  return HOME_CARDS.map((x) => {
    try {
      return x.available() ? x.render(c) : ''
    } catch (err) {
      console.warn('Übersicht:', err)
      return ''
    }
  }).join('')
}

const greeting = (hour = new Date().getHours()) => (hour < 11 ? 'Guten Morgen' : hour < 18 ? 'Guten Tag' : 'Guten Abend')
const firstName = (name = '') => name.split(/[\s,]+/).find(Boolean) || ''

function planCard(c) {
  const steps = weekSteps(c)
  const next = steps.find((s) => !s.done)
  const { week } = isoWeek(c.monday)
  return `<div class="home-week"><span class="muted">KW ${week}</span> ${next ? `<b>Nächster Schritt: ${esc(next.label)}</b> <span class="muted">${esc(next.info)}</span>` : '<span class="pill ok">Woche erledigt</span>'}</div>
    <ol class="home-steps">${steps.map((s) => `<li class="${s.done ? 'done' : s === next ? 'next' : ''}" title="${esc(s.info)}">${s.done ? '✓' : ''}<span>${esc(s.label)}</span></li>`).join('')}</ol>`
}

/** „wird gezählt …“: kurz nach dem Start fehlen die Zähler der später geladenen Module noch (context.js countsPending). */
const COUNTING = '<span class="pill wait">wird gezählt …</span>'

function card(c, { id: group, label, views: items }) {
  if (!items.length) return ''
  const open = items.map((v) => ({ v, n: Number(v.badge?.(c)) || 0 })).filter((x) => x.n > 0)
  const main = items[0]
  const total = open.reduce((n, x) => n + x.n, 0)
  // „alles erledigt“ erst, wenn alle Ansichten des Bereichs geladen sind: vorher weiß die Karte es nicht
  const unknown = items.some((v) => v.lazy && !v.lazy.loaded)
  // was oben schon mit seiner Zahl steht, wird unten nicht wiederholt
  const rest = items.filter((v) => !open.some((x) => x.v === v))
  const state = open.length ? `<span class="home-count" title="offen">${total}</span>` : unknown ? (countsPending() ? COUNTING : '') : '<span class="pill ok">alles erledigt</span>'
  return `<article class="home-card" data-section="${esc(group)}">
    <header><span class="home-icon">${navIcon(main)}</span><h3>${esc(label)}</h3>${state}</header>
    ${group === 'planung' && items.some((v) => v.id === 'week') ? planCard(c) : ''}
    ${open.length ? `<ul class="home-open">${open.map(({ v, n }) => `<li><button class="home-row" data-action="view" data-view="${v.id}"><span class="home-row-label">${esc(v.label)}</span><span class="flag count">${n}</span>${ICON.right}</button></li>`).join('')}</ul>` : ''}
    ${rest.length ? `<div class="home-links">${rest.map((v) => `<button class="btn small" data-action="view" data-view="${v.id}">${esc(v.label)}</button>`).join('')}</div>` : ''}
  </article>`
}

/** Offene Plätze der Woche (Einsätze ohne genug Personen). */
function openSlots(c) {
  return c.week.filter((i) => i.status !== 'cancelled' && i.date >= c.monday && i.date <= c.sunday).reduce((n, i) => n + Math.max(0, i.staff - Math.min(c.state.count(i.key), i.staff)), 0)
}

/** Welche Woche gerade offen ist: Geplant wird meist die nächste, also nicht immer „diese Woche“. */
function weekWord(c) {
  const now = mondayOf(todayISO())
  if (c.monday === now) return 'diese Woche'
  if (c.monday === addDays(now, 7)) return 'nächste Woche'
  return `in KW ${isoWeek(c.monday).week}`
}

/** Langes Datum für die Begrüßung: „Dienstag, 29. Dezember 2026“. */
const longDate = (iso) => new Date(`${iso}T12:00:00`).toLocaleDateString('de-AT', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

/** Tagesband des heutigen Tages – nur wer die Woche sieht und wenn heute im berechneten Zeitraum liegt. */
function todayBand(c, views) {
  const today = todayISO()
  if (!views.some((v) => v.id === 'week') || !c?.instances || !c.state || today < c.from || today > c.to) return null
  const band = tagesband(c.instances, c.state, today)
  return band.einsaetze ? band : null
}

/**
 * Das Tagesband als SVG: grüne Fläche = eingeteilte Personen je halbe Stunde, gestrichelte Linie = laut Plan nötig,
 * senkrechte Linie = jetzt. Reinigung passiert früh und abends: die Form des Tages ist sofort zu sehen.
 */
function bandSvg(band, now = new Date()) {
  const W = 720
  const top = 18
  const base = 86
  const span = band.to - band.from
  const max = Math.max(1, ...band.slots.map((s) => Math.max(s.need, s.have)))
  const x = (t) => Math.round(((t - band.from) / span) * W * 10) / 10
  const y = (n) => Math.round((base - (n / max) * (base - top)) * 10) / 10
  const step = (key) => band.slots.map((s) => `V${y(s[key])}H${x(s.t + band.step)}`).join('')
  const have = `M0 ${base}${step('have')}V${base}Z`
  const need = `M0 ${y(band.slots[0].need)}${step('need')}`
  const hours = []
  for (let h = Math.ceil(band.from / 60); h * 60 < band.to; h += 2) if (h * 60 > band.from) hours.push(h)
  const nowMin = now.getHours() * 60 + now.getMinutes()
  const showNow = nowMin > band.from && nowMin < band.to
  const label = `Heute im Einsatz: höchstens ${band.spitze?.have || 0} ${band.spitze?.have === 1 ? 'Person' : 'Personen'} gleichzeitig${band.spitze?.have ? ` um ${uhrzeit(band.spitze.t)} Uhr` : ''}${band.offen ? `, ${band.offen} ${band.offen === 1 ? 'Platz' : 'Plätze'} noch offen` : ''}.`
  return `<svg class="home-band-svg" viewBox="0 0 ${W} 108" preserveAspectRatio="none" role="img" aria-label="${esc(label)}">
    <line class="hb-base" x1="0" x2="${W}" y1="${base}" y2="${base}"/>
    <path class="hb-have" d="${have}"/>
    <path class="hb-need" d="${need}"/>
    ${showNow ? `<line class="hb-now" x1="${x(nowMin)}" x2="${x(nowMin)}" y1="6" y2="${base}"/>` : ''}
  </svg>
  <div class="home-band-axis" aria-hidden="true">${hours.map((h) => `<span style="left:${((h * 60 - band.from) / span) * 100}%">${h}</span>`).join('')}${showNow ? `<span class="hb-now-label" style="left:${((nowMin - band.from) / span) * 100}%">jetzt</span>` : ''}</div>`
}

/** Kopf der Übersicht: Begrüßung, der heutige Tag als Band, die wichtigsten Zahlen als Knöpfe. */
function hero(c, views, { name, todoCount, staffTotal, pending = false }) {
  const has = (id) => views.some((v) => v.id === id)
  const today = todayISO()
  const { week } = isoWeek(today)
  const stat = (n, label, action, data = '', hot = false) => `<button class="home-day-stat${hot ? ' hot' : ''}" data-action="${action}" ${data}><b>${n}</b> ${label}</button>`
  const stats = [
    stat(pending ? '…' : todoCount, !pending && todoCount === 1 ? 'Punkt zu erledigen' : 'zu erledigen', 'open-todo', '', !!todoCount && !pending),
    has('week') && c?.week ? (() => { const n = openSlots(c); return stat(n, `${n === 1 ? 'offener Einsatz' : 'offene Einsätze'} ${weekWord(c)}`, 'view', 'data-view="week"', n > 0) })() : '',
    has('termine') ? (() => { const n = appointmentsOfDay(today).length; return stat(n, n === 1 ? 'Termin heute' : 'Termine heute', 'view', 'data-view="termine"') })() : '',
    has('assistenz') ? stat(staffTotal, staffTotal === 1 ? 'Vorschlag' : 'Vorschläge', 'view', 'data-view="assistenz"') : '',
  ].filter(Boolean)
  const role = app.access && !app.access.all ? `<span class="home-day-tag">${esc(app.access.label)}</span>` : ''
  const season = seasonInfo(activeSeason())
  const band = todayBand(c, views)
  const n = (k, one, more) => `${k} ${k === 1 ? one : more}`
  const sub = band
    ? `Heute ${n(band.einsaetze, 'Einsatz', 'Einsätze')} in ${n(band.objekte, 'Objekt', 'Objekten')}, ${n(band.personen, 'Person', 'Personen')} eingeteilt. ${band.offen ? `${band.offen === 1 ? 'Ein Platz ist' : `${band.offen} Plätze sind`} noch offen.` : 'Alles besetzt.'}`
    : pending ? 'Einen Moment, die offenen Punkte deiner Bereiche werden noch gezählt.' : todoCount ? `${todoCount} ${todoCount === 1 ? 'Punkt wartet' : 'Punkte warten'} in deinen Bereichen.` : 'Alles erledigt – schönen Tag!'
  return `<section class="home-day${season ? ' season-host' : ''}${band ? ' has-band' : ''}" aria-label="Begrüßung und heutiger Tag">${season ? seasonDeco(season.id, 'hero') : ''}
    <div class="home-day-head">
      <div class="home-day-text"><p class="home-day-date">${esc(longDate(today))}<span class="home-day-tag">KW ${week}</span>${role}</p><h2>${greeting()}${name ? `, ${esc(name)}` : ''}</h2><p class="home-day-sub">${sub}</p></div>
      <button class="home-day-cleo" data-action="help-open" title="Cleo fragen: Hilfe zu jeder Funktion" aria-label="Cleo fragen">${cleo({ mood: moodFor({ open: todoCount, season: season?.mood }), outfit: season?.outfit, size: 88, label: season ? `Cleo, der Sauberheld – ${season.label}` : 'Cleo, der Sauberheld' })}</button>
    </div>
    ${band ? `<figure class="home-band">${bandSvg(band)}<figcaption><span class="hb-key have">eingeteilt</span><span class="hb-key need">laut Plan nötig</span>${band.spitze?.have ? `<span class="hb-peak">Am meisten los um ${uhrzeit(band.spitze.t)} Uhr: ${n(band.spitze.have, 'Person', 'Personen')}</span>` : ''}</figcaption></figure>` : ''}
    ${stats.length ? `<div class="home-day-stats">${stats.join('')}</div>` : ''}
  </section>`
}

// ---------------------------------------------------------------- Handy: „Heute“ statt langer Karten

const sectionsOf = (views) => navSections(views).filter((s) => s.id !== 'start' && s.views.length)
const badgeOf = (c, v) => Number(v.badge?.(c)) || 0

/** Am Handy: kurze Begrüßung, drei Zahlen, „Als Nächstes“, Bereiche als Kacheln (Tippen öffnet die Liste des Bereichs). */
/**
 * Cleo spricht dich auf der Handy-Übersicht an: das Wichtigste jetzt, mit einem Knopf dazu
 * (offene Einsätze heute/morgen → Vertretung, Zu erledigen, nächster Termin, sonst Saison-Gruß).
 * Darunter das Fragefeld: Cleo kennt auch Plan, Abwesenheiten und Objekte („Wer arbeitet morgen?“).
 */
export function cleoTip(c, views, { todoCount = 0, nextAppts = [], season = null, now = new Date(), pending = false } = {}) {
  const has = (id) => views.some((v) => v.id === id)
  const today = todayISO()
  const tomorrow = addDays(today, 1)
  // offene Plätze an einem Tag – nur im berechneten (und geladenen) Zeitraum, sonst wüsste Cleo es nicht
  const openOn = (d) => (d >= c.from && d <= c.to ? c.instances.filter((i) => i.date === d && i.status !== 'cancelled').reduce((n, i) => n + Math.max(0, i.staff - Math.min(c.state.count(i.key), i.staff)), 0) : 0)
  if (has('coverage') && c?.state) {
    const t = openOn(today)
    if (t) return { mood: 'zeigt', text: `Heute ${t === 1 ? 'ist noch ein Einsatz' : `sind noch ${t} Einsätze`} offen. Soll ich dir zeigen, wer einspringen kann?`, label: 'Vertretung finden', action: 'view', data: 'data-view="coverage"' }
    const m = openOn(tomorrow)
    if (m) return { mood: 'liste', text: `Morgen ${m === 1 ? 'ist noch ein Einsatz' : `sind noch ${m} Einsätze`} offen. Jetzt ist noch Zeit zum Umplanen.`, label: 'Vertretung finden', action: 'view', data: 'data-view="coverage"' }
  }
  const next = nextAppts.find(({ d, a, allDay }) => d === today && (allDay || a.start.slice(11, 16) >= now.toTimeString().slice(0, 5)))
  // kurz nach dem Start: noch nicht „alles erledigt“ sagen und keine halbe Zahl nennen
  if (pending) return { mood: 'liste', text: 'Einen Moment, ich zähle noch, was heute auf dich wartet …', label: '', action: '', data: '' }
  if (todoCount) return { mood: 'liste', text: `${todoCount === 1 ? 'Ein Punkt wartet' : `${todoCount} Punkte warten`} auf dich.${next ? ` Und um ${next.allDay ? 'heute' : esc(next.a.start.slice(11, 16))} kommt „${esc(next.a.title)}“.` : ''}`, label: 'Zeig sie mir', action: 'open-todo', data: '' }
  if (next) return { mood: 'handy', text: `${next.allDay ? 'Heute' : `Um ${esc(next.a.start.slice(11, 16))}`} steht „${esc(next.a.title)}“ an.`, label: 'Termin öffnen', action: 'appt-open', data: `data-id="${esc(next.a.id)}" data-occ="${esc(next.a.occ || '')}"` }
  if (season?.hello) return { mood: season.mood || 'froh', text: esc(season.hello), label: '', action: '', data: '' }
  return { mood: 'daumen', text: 'Alles erledigt – sauber! Wenn du etwas suchst, frag mich einfach.', label: '', action: '', data: '' }
}

function cleoSays(c, views, opts) {
  const tip = cleoTip(c, views, opts)
  const asks = [views.some((v) => v.id === 'week') && 'Wer arbeitet morgen?', views.some((v) => v.id === 'week') && 'Wer ist diese Woche abwesend?', 'Wie trage ich Urlaub ein?'].filter(Boolean)
  return `<section class="m-cleo-card" aria-label="Cleo – Begrüßung und Tipp">
    <button class="m-cleo-avatar" data-action="help-open" aria-label="Cleo fragen">${cleo({ mood: tip.mood, outfit: opts.season?.outfit, size: 64, label: 'Cleo, der Sauberheld' })}</button>
    <div class="m-cleo-bubble"><p>${opts.hello ? `<b>${opts.hello}</b> ` : ''}${tip.text}</p>${tip.label ? `<button class="btn small primary" data-action="${tip.action}" ${tip.data}>${esc(tip.label)}</button>` : ''}</div>
    <button class="m-ask" data-action="help-open">${ICON.search}<span>Frag Cleo, z. B. „${esc(asks[0])}“</span></button>
  </section>`
}

function phoneHome(c, views, { name, todoCount, staffTotal, nextAppts, pending = false }) {
  const has = (id) => views.some((v) => v.id === id)
  const band = todayBand(c, views)
  const today = todayISO()
  const season = seasonInfo(activeSeason())
  const stat = (n, label, action, data = '', hot = false) => `<button class="m-stat ${hot && n ? 'hot' : ''}" data-action="${action}" ${data}><b>${n}</b><span>${label}</span></button>`
  const stats = [
    stat(pending ? '…' : todoCount, 'zu erledigen', 'open-todo', '', !pending),
    has('week') && c?.week ? (() => { const n = openSlots(c); return stat(n, `${weekWord(c)} offen`, 'view', 'data-view="week"', true) })() : '',
    has('termine') ? (() => { const n = appointmentsOfDay(today).length; return stat(n, n === 1 ? 'Termin heute' : 'Termine heute', 'view', 'data-view="termine"') })() : '',
  ].filter(Boolean)
  const sections = sectionsOf(views)
  // die Ansichten mit den meisten offenen Punkten zuerst
  const open = sections.flatMap((s) => s.views.map((v) => ({ v, n: badgeOf(c, v), s }))).filter((x) => x.n > 0).sort((a, b) => b.n - a.n)
  const row = (icon, label, flag, attrs, sec = '') => `<button class="m-row" ${attrs} ${sec ? `data-section="${esc(sec)}"` : ''}><span class="m-row-icon">${icon}</span><span class="m-row-label">${label}</span>${flag ? `<span class="flag count">${flag}</span>` : ''}${ICON.right}</button>`
  const rows = [
    ...open.slice(0, 5).map(({ v, n, s }) => row(navIcon(v), esc(v.label), n, `data-action="view" data-view="${esc(v.id)}"`, s.id)),
    staffTotal && !open.some((x) => x.v.id === 'assistenz') ? row(ICON.bolt, `${staffTotal === 1 ? '1 Vorschlag' : `${staffTotal} Vorschläge`} der digitalen Mitarbeiter`, 0, 'data-action="view" data-view="assistenz"') : '',
    ...nextAppts.slice(0, 3).map(({ a, d, allDay }) => row(ICON.calendar, `<b>${esc(a.title)}</b> <small class="muted">${d === today ? 'heute' : 'morgen'} ${allDay ? 'ganztägig' : esc(a.start.slice(11, 16))}</small>`, 0, `data-action="appt-open" data-id="${esc(a.id)}" data-occ="${esc(a.occ || '')}"`)),
  ].filter(Boolean)
  const tiles = sections
    .map((s) => {
      const n = s.views.reduce((sum, v) => sum + badgeOf(c, v), 0)
      return `<button class="m-tile" data-section="${esc(s.id)}" data-action="home-section" data-sec="${esc(s.id)}"><span class="m-tile-icon">${navIcon(s.views[0])}</span><span>${esc(s.label)}</span>${n ? `<span class="flag count">${n}</span>` : ''}</button>`
    })
    .join('')
  return `<div class="m-home">
    ${cleoSays(c, views, { todoCount, nextAppts, season, pending, hello: `${greeting()}${name ? `, ${esc(name)}` : ''}!` })}
    ${band ? `<section class="home-day m-day has-band" aria-label="Heute im Einsatz"><p class="m-day-title"><b>Heute im Einsatz</b> <span>${band.personen} ${band.personen === 1 ? 'Person' : 'Personen'} in ${band.objekte} ${band.objekte === 1 ? 'Objekt' : 'Objekten'}${band.offen ? `, ${band.offen} ${band.offen === 1 ? 'Platz' : 'Plätze'} offen` : ''}</span></p><figure class="home-band">${bandSvg(band)}</figure></section>` : ''}
    ${stats.length ? `<div class="m-stats">${stats.join('')}</div>` : ''}
    ${moduleCards(c)}
    ${rows.length ? `<section class="m-sec"><h3>Als Nächstes</h3><div class="m-list">${rows.join('')}</div></section>` : '<p class="m-done"><span class="pill ok">Alles erledigt</span> Schönen Tag!</p>'}
    <section class="m-sec"><h3>Bereiche</h3><div class="m-tiles">${tiles}</div></section>
  </div>`
}

/** Liste eines Bereichs (von den Kacheln der Handy-Übersicht und von einem Bereich in der Leiste unten). */
registerModal('home-section', (c, m) => {
  const s = sectionsOf(visibleViews().filter((v) => v.id !== 'home')).find((x) => x.id === m.sec)
  if (!s) return ''
  return modalFrame({
    title: s.label,
    body: `<div class="m-list" data-section="${esc(s.id)}">${s.views.map((v) => { const n = badgeOf(c, v); return `<button class="m-row" data-action="view" data-view="${esc(v.id)}" ${app.ui.view === v.id ? 'aria-current="page"' : ''}><span class="m-row-icon">${navIcon(v)}</span><span class="m-row-label">${esc(v.label)}${v.text ? `<small class="muted">${esc(v.text)}</small>` : ''}</span>${n ? `<span class="flag count">${n}</span>` : ''}${ICON.right}</button>` }).join('')}</div>`,
  })
})

registerActions({ 'home-section': (el) => openModal({ type: 'home-section', sec: el.dataset.sec }) })

function homeView(c) {
  const views = visibleViews().filter((v) => v.id !== 'home')
  const t = todoOrLast()
  const name = firstName(app.user?.name)
  const cards = navSections(views).filter((s) => s.id !== 'start').map((s) => card(c, s)).join('')
  // Termine heute und morgen (wer Termine sieht)
  const nextAppts = views.some((v) => v.id === 'termine') ? [todayISO(), addDays(todayISO(), 1)].flatMap((d) => appointmentsOfDay(d).map((x) => ({ ...x, d }))).filter((x, i, all) => all.findIndex((y) => y.a.id === x.a.id) === i).slice(0, 6) : []
  const apptCard = nextAppts.length
    ? `<section class="home-appts"><h3>${ICON.calendar} Termine heute und morgen</h3><ul>${nextAppts.map(({ a, d, allDay }) => `<li><button class="link-row" data-action="appt-open" data-id="${esc(a.id)}" data-occ="${esc(a.occ || '')}"><span class="muted">${d === todayISO() ? 'heute' : 'morgen'} ${allDay ? 'ganztägig' : esc(a.start.slice(11, 16))}</span> <b>${esc(a.title)}</b>${ICON.right}</button></li>`).join('')}</ul></section>`
    : ''
  // Digitale Mitarbeiter: was sie vorbereitet haben
  const staff = views.some((v) => v.id === 'assistenz') ? proposalSummary() : []
  const staffTotal = staff.reduce((n, a) => n + a.count, 0)
  const staffCard = staffTotal
    ? `<section class="home-staff"><h3>Deine digitalen Mitarbeiter haben ${staffTotal === 1 ? 'einen Vorschlag' : `${staffTotal} Vorschläge`} vorbereitet</h3><div class="home-staff-list">${staff
        .filter((a) => a.count)
        .map((a) => `<button class="btn small ${a.urgent ? 'primary' : ''}" data-action="view" data-view="assistenz">${esc(a.name)} <span class="flag ${a.urgent ? 'error' : 'info'}">${a.count}</span></button>`)
        .join('')}</div><p class="home-staff-note">Ein Klick öffnet die Vorschläge; ausgeführt wird erst, wenn du bestätigst.</p></section>`
    : ''
  // kurz nach dem Start: Module der Bereiche und die erste Rechnung von „Zu erledigen“ kommen im Hintergrund
  const pending = countsPending() || todoPending()
  if (isMobile()) return phoneHome(c, views, { name, todoCount: t.count, staffTotal, nextAppts, pending })
  return `${hero(c, views, { name, todoCount: t.count, staffTotal, pending })}
  ${staffCard || apptCard ? `<div class="home-pair">${staffCard}${apptCard}</div>` : ''}${moduleCards(c)}
  <section class="home-grid" aria-label="Bereiche">${cards}</section>`
}

registerView({ id: 'home', order: 0, label: 'Übersicht', group: 'start', module: '*', noWeek: true, mobile: { icon: ICON.home, label: 'Start' }, render: homeView })
