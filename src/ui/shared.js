// Gemeinsame Bausteine für Ansichten und Dialoge.

import { addDays, formatDate, formatHours, isoWeek, isoWeekday, mondayOf, MONTH_LONG, todayISO, viennaDate, WEEKDAY_LONG, WEEKDAY_SHORT, weeksBetween } from '../core/dates.js'
import { rhythmCategory } from '../core/attention.js'
import { NTH_LABEL } from '../core/plan.js'
import { explain } from '../core/scheduler.js'
import { seasonText } from '../core/leistungsarten.js'

export const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch])
/** Tag (JJJJ-MM-TT) eines Zeitpunkts in Wien – für „am …“ in Anzeigen und Listen (der UTC-Tag wäre zwischen 0 und 1 bzw. 2 Uhr noch gestern). */
export const dayAt = (iso) => (iso ? viennaDate(iso) || String(iso).slice(0, 10) : '')
export const uid = (prefix) => `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`
export const signed = (min) => (min > 0 ? '+' : min < 0 ? '−' : '±') + formatHours(Math.abs(min))
export const saldoClass = (min) => (min > 0 ? 'pos' : min < 0 ? 'neg' : 'zero')
// Zahlen mit einem gemerkten Format (toLocaleString mit Optionen legt es jedes Mal neu an; Listen mit Hunderten Beträgen)
const EURO = new Intl.NumberFormat('de-AT', { style: 'currency', currency: 'EUR' })
export const euro = (v) => (typeof (v || 0) === 'number' ? EURO.format(v || 0) : (v || 0).toLocaleString('de-AT', { style: 'currency', currency: 'EUR' }))
export const byStart = (a, b) => a.start - b.start

export const EMPLOYMENT_TYPES = ['Vollzeit', 'Teilzeit', 'Geringfügig', 'Lehrling']
export const ABSENCE_TYPES = ['Urlaub', 'Krankenstand', 'Zeitausgleich', 'Pflegefreistellung', 'Sonstiges']
export const ABSENCE_CLASS = { Urlaub: 'abs-urlaub', Krankenstand: 'abs-krank', Zeitausgleich: 'abs-za', Pflegefreistellung: 'abs-pflege', Sonstiges: 'abs-sonst' }
export const CATEGORY_LABEL = { reinigung: 'Reinigung', sonder: 'Sonderleistung' }
export const COLOR_NAMES = ['Blau', 'Himbeere', 'Grün', 'Orange', 'Violett', 'Petrol', 'Ocker', 'Moos', 'Magenta', 'Schiefer', 'Braun', 'Indigo']

const svg = (body) => `<svg viewBox="0 0 16 16" aria-hidden="true">${body}</svg>`
export const ICON = {
  left: svg('<path d="M10 3 5 8l5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'),
  right: svg('<path d="m6 3 5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'),
  lock: svg('<rect x="3" y="7" width="10" height="7" rx="1.5" fill="currentColor"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.6"/>'),
  close: svg('<path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'),
  bolt: svg('<path d="M9.5 1 3 9h4.2L6.5 15 13 7H8.8z" fill="currentColor"/>'),
  plus: svg('<path d="M8 3v10M3 8h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'),
  copy: svg('<rect x="5" y="5" width="9" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3 11V3a1 1 0 0 1 1-1h7" fill="none" stroke="currentColor" stroke-width="1.6"/>'),
  send: svg('<path d="M1.5 7.5 14.5 2 9 14.5 7.3 9.2z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>'),
  chat: svg('<path d="M8 2.2c3.4 0 6 2.3 6 5.3s-2.6 5.3-6 5.3c-.8 0-1.6-.1-2.3-.4L2.3 13.7l.9-2.8C2.4 10 2 8.8 2 7.5 2 4.5 4.6 2.2 8 2.2z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>'),
  print: svg('<path d="M4 6V2h8v4M4 12H2.5V6.5h11V12H12" fill="none" stroke="currentColor" stroke-width="1.6"/><rect x="4" y="9.5" width="8" height="5" fill="none" stroke="currentColor" stroke-width="1.6"/>'),
  sheet: svg('<rect x="2" y="2" width="12" height="12" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M2 6h12M2 10h12M6 6v8" stroke="currentColor" stroke-width="1.4"/>'),
  key: svg('<circle cx="5" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 8h6.5M12 8v2.5M14 8v2" stroke="currentColor" stroke-width="1.6"/>'),
  upload: svg('<path d="M8 11V2M4.5 5.5 8 2l3.5 3.5M2.5 11v3h11v-3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'),
  car: svg('<path d="M2.5 10.5V8.3l1.4-3.6A1.5 1.5 0 0 1 5.3 3.7h5.4a1.5 1.5 0 0 1 1.4 1l1.4 3.6v2.2a1 1 0 0 1-1 1h-9a1 1 0 0 1-1-1z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M3 8h10" stroke="currentColor" stroke-width="1.5"/><circle cx="5" cy="11.5" r="1.3" fill="currentColor"/><circle cx="11" cy="11.5" r="1.3" fill="currentColor"/>'),
  trash: svg('<path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.6 9h5.8l.6-9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M7 7v4.5M9 7v4.5" stroke="currentColor" stroke-width="1.3"/>'),
  bell: svg('<path d="M4 11.5V7.2a4 4 0 0 1 8 0v4.3l1.3 1.2H2.7z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M6.6 14.2a1.5 1.5 0 0 0 2.8 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'),
  calendar: svg('<rect x="2" y="3" width="12" height="11" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M2 6.5h12M5.5 1.5v3M10.5 1.5v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'),
  users: svg('<circle cx="6" cy="5.5" r="2.4" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M1.8 13.5c.6-2.4 2.3-3.6 4.2-3.6s3.6 1.2 4.2 3.6" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10.5 3.4a2.3 2.3 0 0 1 0 4.4M12 9.9c1.2.4 1.9 1.6 2.2 3.4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>'),
  menu: svg('<path d="M2.5 4h11M2.5 8h11M2.5 12h11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>'),
  download: svg('<path d="M8 2v8.5M4.5 7 8 10.5 11.5 7M2.5 13.5h11" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'),
  palette: svg('<path d="M8 1.8a6.2 6.2 0 1 0 0 12.4c1 0 1.5-.6 1.5-1.3 0-.9-.8-1.2-.8-2 0-.7.6-1.2 1.4-1.2h1.6a2.5 2.5 0 0 0 2.5-2.5C14.2 4.3 11.4 1.8 8 1.8z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="5" cy="6.6" r="1" fill="currentColor"/><circle cx="7.6" cy="4.6" r="1" fill="currentColor"/><circle cx="10.6" cy="5.4" r="1" fill="currentColor"/><circle cx="4.9" cy="9.8" r="1" fill="currentColor"/>'),
  user: svg('<circle cx="8" cy="5.5" r="2.8" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M2.5 14c.8-3 3-4.5 5.5-4.5s4.7 1.5 5.5 4.5" fill="none" stroke="currentColor" stroke-width="1.6"/>'),
  drop: svg('<path d="M8 1.8C6 4.6 3.8 7.2 3.8 9.9a4.2 4.2 0 0 0 8.4 0C12.2 7.2 10 4.6 8 1.8z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>'),
  check: svg('<rect x="2" y="2" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m5 8.2 2 2 4-4.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'),
  search: svg('<circle cx="7" cy="7" r="4.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="m10.4 10.4 3.6 3.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>'),
  folder: svg('<path d="M1.8 4a1 1 0 0 1 1-1h3.4l1.5 1.6h5.5a1 1 0 0 1 1 1V12a1 1 0 0 1-1 1H2.8a1 1 0 0 1-1-1z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>'),
  home: svg('<path d="M2.5 7.2 8 2.5l5.5 4.7V13a.8.8 0 0 1-.8.8H9.6V9.8H6.4v4H3.3a.8.8 0 0 1-.8-.8z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>'),
  more: svg('<circle cx="3" cy="8" r="1.4" fill="currentColor"/><circle cx="8" cy="8" r="1.4" fill="currentColor"/><circle cx="13" cy="8" r="1.4" fill="currentColor"/>'),
  refresh: svg('<path d="M13 3.5v3.2H9.8M3 12.5V9.3h3.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M12.6 6.5A5 5 0 0 0 3.6 5M3.4 9.5a5 5 0 0 0 9 1.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'),
  snow: svg('<path d="M8 1.5v13M2.4 4.8l11.2 6.4M2.4 11.2l11.2-6.4M6.3 2.6 8 4.2l1.7-1.6M6.3 13.4 8 11.8l1.7 1.6" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>'),
  camera: svg('<path d="M2 5.5a1 1 0 0 1 1-1h2l1.2-1.7h3.6L11 4.5h2a1 1 0 0 1 1 1V12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="8" cy="8.6" r="2.4" fill="none" stroke="currentColor" stroke-width="1.5"/>'),
  caret: svg('<path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'),
  gear: svg('<circle cx="8" cy="8" r="2.2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 1.5v2M8 12.5v2M1.5 8h2M12.5 8h2M3.4 3.4l1.4 1.4M11.2 11.2l1.4 1.4M3.4 12.6l1.4-1.4M11.2 4.8l1.4-1.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>'),
  list: svg('<path d="M5.5 4h8M5.5 8h8M5.5 12h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="2.6" cy="4" r="1" fill="currentColor"/><circle cx="2.6" cy="8" r="1" fill="currentColor"/><circle cx="2.6" cy="12" r="1" fill="currentColor"/>'),
}

// ---------------------------------------------------------------- Aufklappmenüs
// Verhalten (immer nur eines offen, Lage am Bildschirm, Pfeiltasten, am Handy als Blatt von
// unten) steckt in menus.js; hier nur das HTML.

const kebab = (k) => k.replace(/[A-Z]/g, (m) => `-${m.toLowerCase()}`)
const dataAttrs = (data = {}) =>
  Object.entries(data)
    .filter(([, v]) => v !== undefined && v !== null)
    .map(([k, v]) => ` data-${kebab(k)}="${esc(v)}"`)
    .join('')

/** Leere Einträge weg, Überschriften und Trennlinien nur, wenn danach noch Einträge kommen. */
function tidyItems(items) {
  const list = items.filter((x) => x && (x === '-' || x.heading || x.action))
  const out = []
  for (let i = 0; i < list.length; i++) {
    const x = list[i]
    if (x === '-' || x.heading) {
      const next = list.slice(i + 1).find((y) => y === '-' || y.heading || y.action)
      if (!next || next === '-' || next.heading || !out.length && x === '-') continue
      if (x === '-' && out.at(-1) === '-') continue
    }
    out.push(x)
  }
  return out
}

/** Ein Eintrag im Menü. label und hint sind HTML (Nutzerdaten vorher mit esc). */
function menuItem(x) {
  if (x === '-') return '<hr class="menu-sep">'
  if (x.heading) return `<div class="menu-head">${x.heading}</div>`
  const cls = ['btn ghost', x.danger && 'danger', x.primary && 'strong', x.current && 'current'].filter(Boolean).join(' ')
  const role = x.current !== undefined ? `role="menuitemradio" aria-checked="${!!x.current}"` : 'role="menuitem"'
  return `<button class="${cls}" ${role} data-action="${esc(x.action)}"${dataAttrs(x.data)}${x.title ? ` title="${esc(x.title)}"` : ''}${x.disabled ? ' disabled' : ''}>${x.icon || ''}<span class="mi-label">${x.label}${x.hint ? `<small>${x.hint}</small>` : ''}</span>${x.flag ? `<span class="flag warning">${x.flag}</span>` : ''}${x.kbd ? `<kbd>${esc(x.kbd)}</kbd>` : ''}</button>`
}

/**
 * Aufklappmenü (Dropdown) als <details class="menu-wrap">.
 * items: { label, action, data?, icon?, hint?, title?, disabled?, danger?, flag?, kbd?, current? },
 *        { heading: 'Export' } oder '-' (Trennlinie); false/null/'' fallen weg.
 * Bleibt nur ein Eintrag übrig, wird er (single) direkt als Knopf gezeigt. Keiner: ''.
 * btn: Klassen des Knopfs (primary, small, ghost, icon), cls: Klassen am Menü (start = links bündig).
 */
export function menu({ label = '', icon = '', title = '', btn = '', cls = '', items = [], single = true, caret = true, flag = 0 }) {
  // Exporte mit mail: true gibt es zusätzlich „Per E-Mail senden“ (als Anhang, mailer.js)
  const mailable = items.filter((x) => x && x.action && x.mail && !x.disabled)
  if (mailable.length) {
    items = [
      ...items,
      { heading: 'Per E-Mail senden' },
      ...mailable.map((x) => ({ label: x.label, icon: ICON.send, action: 'mail-export', data: { ...(x.data || {}), of: x.action, ...(typeof x.mail === 'object' && x.mail.subject ? { subject: x.mail.subject } : {}) }, hint: typeof x.mail === 'object' && x.mail.hint ? x.mail.hint : 'als Anhang' })),
    ]
  }
  const list = tidyItems(items)
  const acts = list.filter((x) => x !== '-' && !x.heading)
  if (!acts.length) return ''
  if (single && acts.length === 1) {
    const x = acts[0]
    return `<button class="btn ${btn.replace(/\b(icon|ghost)\b/g, '')} ${x.danger ? 'danger' : ''}" data-action="${esc(x.action)}"${dataAttrs(x.data)}${x.title ? ` title="${esc(x.title)}"` : ''}${x.disabled ? ' disabled' : ''}>${x.icon || ''}${x.label}</button>`
  }
  const tip = title ? ` title="${esc(title)}"${label ? '' : ` aria-label="${esc(title)}"`}` : ''
  return `<details class="menu-wrap dd ${cls}"><summary class="btn ${btn}"${tip} aria-haspopup="menu">${icon}${label ? `<span class="dd-label">${label}</span>` : ''}${flag ? `<span class="flag warning">${flag}</span>` : ''}${caret ? `<span class="caret">${ICON.caret}</span>` : ''}</summary><div class="menu" role="menu">${list.map(menuItem).join('')}</div></details>`
}

/** „⋯“ am Ende einer Tabellenzeile oder Karte: seltene Aktionen. */
export const rowMenu = (items, title = 'Weitere Aktionen') => menu({ icon: ICON.more, title, btn: 'small ghost icon', caret: false, items, cls: 'row-menu' })

/**
 * Reiter, auf Wunsch gruppiert: { id, label, flag? } ist ein Reiter, { label, items: [...] } eine
 * Gruppe als Aufklappmenü (zeigt den gewählten Unterpunkt und die Summe der Zähler).
 * action bekommt data-v = id.
 */
export function tabBar({ action, current, tabs, cls = '' }) {
  const flagHtml = (n, on) => (n ? ` <span class="flag ${on ? '' : 'warning'}">${n}</span>` : '')
  // Mit Gruppen (Aufklappmenü) keine Reiter-Rollen: ein <details> darf nicht in einer tablist stehen. Dann eine
  // Gruppe von Knöpfen, der aktive mit aria-current.
  const grouped = tabs.some((t) => t?.items)
  const state = (on) => (grouped ? (on ? 'aria-current="true"' : '') : `role="tab" aria-selected="${on}"`)
  const html = tabs.filter(Boolean).map((t) => {
    if (!t.items) {
      const on = t.id === current
      return `<button class="btn ${on ? 'primary' : ''}" data-action="${action}" data-v="${esc(t.id)}" ${state(on)}>${t.label}${flagHtml(t.flag, on)}</button>`
    }
    const items = t.items.filter(Boolean)
    if (!items.length) return ''
    const active = items.find((i) => i.id === current)
    const sum = items.reduce((s, i) => s + (Number(i.flag) || 0), 0)
    return `<details class="menu-wrap dd tab-group start ${active ? 'active' : ''}"><summary class="btn ${active ? 'primary' : ''}" ${active ? 'aria-current="true" ' : ''}aria-haspopup="menu"><span class="dd-label">${t.label}${active ? `<span class="tab-sub">: ${active.label}</span>` : ''}</span>${flagHtml(sum, !!active)}<span class="caret">${ICON.caret}</span></summary><div class="menu" role="menu">${items
      .map((i) => menuItem({ label: i.label, hint: i.hint, action, data: { v: i.id }, flag: i.flag, current: i.id === current }))
      .join('')}</div></details>`
  })
  return `<div class="seg tabbar ${cls}" role="${grouped ? 'group' : 'tablist'}">${html.join('')}</div>`
}

export function objectOf(c, inst) {
  return c.ctx.objectsById.get(inst.objectId) || { name: 'Objekt', short: 'Objekt', color: 10 }
}

export function dayClass(c, date) {
  return [isoWeekday(date) > 5 ? 'weekend' : '', c.holidays.has(date) ? 'holiday' : ''].join(' ')
}

export function dayHeads(c, days = c.days, { compact = false } = {}) {
  return days
    .map((d) => {
      const h = c.holidays.get(d)
      return `<th class="day-head ${dayClass(c, d)}"><span class="dname">${WEEKDAY_SHORT[isoWeekday(d) - 1]}</span><span class="ddate">${compact ? d.slice(8) : formatDate(d, { weekday: false })}</span>${h && !compact ? `<span class="hol-tag">${esc(h.name)}</span>` : ''}</th>`
    })
    .join('')
}

export function issueList(issues) {
  if (!issues.length) return '<ul class="issue-list"><li class="ok">Keine Einwände</li></ul>'
  return `<ul class="issue-list">${issues.map((i) => `<li class="${i.severity}">${esc(i.message)}</li>`).join('')}</ul>`
}

export function modalFrame({ title, subtitle = '', color = null, body, foot = '', wide = false }) {
  return `<div class="modal ${wide ? 'wide' : ''}" role="dialog" aria-modal="true" aria-label="${esc(title)}" ${color ? `style="--obj:var(--o${color})"` : ''}>
    <header><h2>${esc(title)}${subtitle ? `<small>${subtitle}</small>` : ''}</h2><button class="btn icon" data-action="close-modal" aria-label="Schließen">${ICON.close}</button></header>
    <div class="modal-body">${body}</div>${foot ? `<div class="modal-foot">${foot}</div>` : ''}</div>`
}

export function checkboxes(name, options, selected) {
  return options.map(([value, label]) => `<label class="check"><input type="checkbox" name="${name}" value="${esc(value)}" ${selected.includes(value) ? 'checked' : ''}><span>${esc(label)}</span></label>`).join('')
}

/** Begründung eines Vorschlags als kleine Liste: ✓ dafür, ✗ dagegen. */
export function reasonsHtml(factors, opts) {
  if (!factors?.length) return ''
  const { pro, contra } = explain(factors, opts)
  if (!pro.length && !contra.length) return ''
  return `<span class="reasons">${pro.map((t) => `<span class="why pro">${esc(t)}</span>`).join('')}${contra.map((t) => `<span class="why contra">${esc(t)}</span>`).join('')}</span>`
}

export const reasonsText = (factors) => {
  const { pro, contra } = explain(factors || [])
  return [...pro.map((t) => `✓ ${t}`), ...contra.map((t) => `✗ ${t}`)].join('\n')
}

export function rhythmText(task, today = todayISO()) {
  const r = task.recurrence
  if (r.type === 'once') return `einmalig ${formatDate(r.date)}`
  const season = seasonText(r.months)
  return season ? `${baseRhythm(task, today)} (${season})` : baseRhythm(task, today)
}

function baseRhythm(task, today) {
  const r = task.recurrence
  if (r.type === 'monthly') {
    const when = r.mode === 'day' ? (r.day >= 31 ? 'am Monatsletzten' : `am ${r.day}.`) : `${NTH_LABEL[r.nth] || '1.'} ${WEEKDAY_LONG[(r.weekday || 1) - 1]}`
    const from = (r.everyMonths || 1) > 1 && r.anchor && !r.months?.length ? ` ab ${MONTH_LONG[Number(r.anchor.slice(5, 7)) - 1]}` : ''
    return `${when}, ${rhythmCategory(task)}${from}`
  }
  const days = r.weekdays.length === 7 ? 'täglich' : r.weekdays.map((d) => WEEKDAY_SHORT[d - 1]).join(', ')
  return `${days}${r.everyWeeks > 1 ? `, alle ${r.everyWeeks} Wochen${nextWeekText(r, today)}` : ''}`
}

/** Bei mehrwöchigem Rhythmus: in welcher Kalenderwoche der Einsatz (wieder) dran ist, z. B. „ (wieder KW 48)“. */
function nextWeekText(r, today) {
  if (!r.anchor || !(r.everyWeeks > 1) || !today) return ''
  const now = mondayOf(today)
  const since = weeksBetween(r.anchor, now)
  const wait = since <= 0 ? -since : (r.everyWeeks - (since % r.everyWeeks)) % r.everyWeeks
  const week = isoWeek(addDays(now, wait * 7)).week
  return wait === 0 ? ` (diese Woche, KW ${week})` : ` (wieder KW ${week})`
}

export function availabilitySummary(emp) {
  const groups = []
  for (let d = 1; d <= 7; d++) {
    const w = emp.availability?.[d]
    const text = w ? `${w.from}–${w.to}` : null
    const last = groups.at(-1)
    if (last && last.text === text && last.to === d - 1) last.to = d
    else groups.push({ from: d, to: d, text })
  }
  return groups
    .filter((g) => g.text)
    .map((g) => `${WEEKDAY_SHORT[g.from - 1]}${g.to > g.from ? `–${WEEKDAY_SHORT[g.to - 1]}` : ''} ${g.text}`)
    .join(', ')
}

export function options(list, selected, { empty } = {}) {
  return `${empty !== undefined ? `<option value="">${esc(empty)}</option>` : ''}${list.map(([v, l]) => `<option value="${esc(v)}" ${String(v) === String(selected) ? 'selected' : ''}>${esc(l)}</option>`).join('')}`
}

// Formularwerte lesen
export const val = (id) => document.getElementById(id)?.value ?? ''
export const num = (id) => {
  const n = parseFloat(String(val(id)).replace(',', '.'))
  return Number.isFinite(n) ? n : null
}
export const checked = (id) => !!document.getElementById(id)?.checked
export const checkedValues = (name) => [...document.querySelectorAll(`input[name="${name}"]:checked`)].map((el) => el.value)

// „Per E-Mail senden“ (mailer.js): Exporte werden dann nicht heruntergeladen, sondern als Anhang gesammelt
let capture = null
export function captureDownloads(fn) {
  capture = fn
}

/** Datei im Browser speichern (auf der eigenen Domain; in eingebetteten Vorschauen ggf. blockiert). */
export function download(filename, blob) {
  if (capture) return capture(filename, blob)
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.append(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 2000)
}

export function hoursCell(min) {
  return min ? formatHours(min) : ''
}
