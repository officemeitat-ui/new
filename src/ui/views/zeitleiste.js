// Wochen-Zeitleiste in der Objektplanung: Montag bis Sonntag untereinander, jeder Einsatz als Balken auf der Uhrzeit.
// Nach Objekt: oben die Personen (nach Eignung), eine Person auf einen Balken ziehen = einteilen. Nach Mitarbeiter:in:
// oben die offenen Einsätze der Woche, auf die Zeitleiste ziehen = übernehmen. Ohne Maus (Handy): Person antippen, dann
// den Balken antippen; offenen Einsatz antippen = übernehmen. Danach „An allen Tagen“ = derselbe Einsatz die ganze Woche.
// Dazu „Vorwoche kopieren“: wer letzte Woche im selben Einsatz war, kommt wieder hin (wenn frei und erlaubt).

import { addDays, formatDate, isoWeekday, todayISO, WEEKDAY_SHORT } from '../../core/dates.js'
import { absenceOn, personWeek } from '../../core/objektplanung.js'
import { rankCandidates } from '../../core/scheduler.js'
import { app, computeRange, empName, ensureRange, mayEdit, mutateAssignments, registerActions, renderNow, toast } from '../context.js'
import { esc } from '../shared.js'

const editWeek = () => mayEdit('planung') && !app.readOnly
const mins = (t) => {
  const [hh, mm] = String(t || '0:0').split(':').map(Number)
  return (hh || 0) * 60 + (mm || 0)
}
const span = (inst) => {
  const s = mins(inst.startTime)
  let e = mins(inst.endTime)
  if (e <= s) e += 1440
  return [s, e]
}
const hrs = (m) => `${(Math.round((m || 0) / 6) / 10).toLocaleString('de-AT', { maximumFractionDigits: 1 })} h`
const objOf = (c, id) => c.ctx.objectsById.get(id) || app.data.objects.find((o) => o.id === id) || {}
const live = (inst) => inst.status !== 'cancelled' && inst.staff > 0

/** Achse in ganzen Stunden, mindestens 6–18 Uhr. */
function axisOf(list) {
  let from = 6 * 60
  let to = 18 * 60
  for (const i of list) {
    const [s, e] = span(i)
    from = Math.min(from, Math.floor(s / 60) * 60)
    to = Math.max(to, Math.ceil(e / 60) * 60)
  }
  return { from, to: Math.min(to, 30 * 60) }
}
const pos = (axis, inst) => {
  const [s, e] = span(inst)
  const w = axis.to - axis.from
  return `left:${(((s - axis.from) / w) * 100).toFixed(2)}%;width:${Math.max(3, ((Math.min(e, axis.to) - s) / w) * 100).toFixed(2)}%`
}

function axisHead(axis) {
  const marks = []
  for (let m = axis.from; m <= axis.to; m += 120) marks.push(`<span style="left:${(((m - axis.from) / (axis.to - axis.from)) * 100).toFixed(2)}%">${String((m / 60) % 24).padStart(2, '0')}</span>`)
  return `<div class="tlw-row tlw-axis" aria-hidden="true"><span class="tlw-day"></span><div class="tlw-track">${marks.join('')}</div></div>`
}

/** Spuren, damit sich überlappende Balken nicht verdecken. */
function lanes(list) {
  const ends = []
  const out = new Map()
  for (const i of [...list].sort((a, b) => span(a)[0] - span(b)[0])) {
    const [s, e] = span(i)
    let lane = ends.findIndex((x) => x <= s)
    if (lane < 0) lane = ends.length
    ends[lane] = e
    out.set(i.key, lane)
  }
  return { lane: out, count: Math.max(1, ends.length) }
}

function dayRows(c, axis, byDay, block, { track = () => '' } = {}) {
  const today = todayISO()
  return c.days
    .map((d) => {
      const list = byDay.get(d) || []
      const l = lanes(list)
      const hol = c.holidays?.get?.(d)
      return `<div class="tlw-row${d === today ? ' today' : ''}${isoWeekday(d) > 5 || hol?.legal ? ' off' : ''}"><span class="tlw-day"><b>${WEEKDAY_SHORT[isoWeekday(d) - 1]}</b> ${esc(formatDate(d).replace(/^\w+,?\s*/, ''))}${hol?.legal ? `<small>${esc(hol.name || 'Feiertag')}</small>` : ''}</span>
        <div class="tlw-track" style="--lanes:${l.count}" ${track(d)}>${list.map((i) => block(i, l.lane.get(i.key))).join('')}</div></div>`
    })
    .join('')
}

const byDayOf = (list) => {
  const m = new Map()
  for (const i of list) m.set(i.date, [...(m.get(i.date) || []), i])
  return m
}

// ---------------------------------------------------------------- nach Objekt

export function objectTimeline(c, obj) {
  const week = c.week.filter((i) => i.objectId === obj.id && i.status !== 'cancelled')
  if (!week.length) return ''
  const axis = axisOf(week)
  const pick = app.ui.tlwPick?.kind === 'emp' ? app.ui.tlwPick.id : ''
  const edit = editWeek()
  const regulars = new Set(app.data.tasks.filter((t) => t.objectId === obj.id).flatMap((t) => t.regulars || []))
  const absences = app.data.absences || []
  // Personen oben: feste Personen des Objekts zuerst, dann wer noch am meisten Vertragszeit frei hat
  const people = c.ctx.employees
    .map((e) => ({ e, free: (e.weeklyHours || 0) * 60 - personWeek(c.week, c.state, e.id).minutes, fixed: regulars.has(e.id) }))
    .filter((x) => x.fixed || x.free > 0)
    .sort((a, b) => b.fixed - a.fixed || b.free - a.free)
    .slice(0, 12)
  const palette = edit
    ? `<div class="tlw-palette" aria-label="Personen zum Einteilen">${people.map(({ e, free, fixed }) => `<button class="tlw-chip${fixed ? ' fixed' : ''}" draggable="true" data-tlw-emp="${esc(e.id)}" data-action="tlw-pick" data-kind="emp" data-id="${esc(e.id)}" aria-pressed="${pick === e.id}" title="${esc(`${e.name}: ${fixed ? 'feste Person hier, ' : ''}noch ${hrs(Math.max(0, free))} frei diese Woche`)}"><b>${esc(e.name)}</b><small>${fixed ? 'fest · ' : ''}${free > 0 ? `${hrs(free)} frei` : 'voll'}</small></button>`).join('')}</div>
      <p class="tlw-hint">${pick ? `<b>${esc(empName(pick))}</b> gewählt: jetzt den Balken antippen. <button class="link-btn" data-action="tlw-pick" data-kind="" data-id="">Abbrechen</button>` : 'Person auf einen Balken ziehen oder antippen und dann den Balken antippen.'}</p>`
    : ''
  const block = (i, lane) => {
    const ids = c.state.assigned(i.key).map((a) => a.employeeId)
    const open = Math.max(0, i.staff - ids.length)
    const names = ids
      .map((id) => {
        const abs = absenceOn(absences, id, i.date)
        return `<span class="tlw-name${abs ? ' abs' : ''}">${esc(empName(id).split(' ')[0])}${abs ? ` (${esc(abs.type || 'abwesend')})` : ''}${edit ? `<button class="tlw-x" data-action="tlw-remove" data-key="${esc(i.key)}" data-emp="${esc(id)}" aria-label="${esc(empName(id))} austragen" title="austragen">×</button>` : ''}</span>`
      })
      .join('')
    const target = edit && pick ? ` data-action="tlw-place" data-key="${esc(i.key)}"` : ''
    return `<div class="tlw-block${open ? ' open' : ''}${pick ? ' pickable' : ''}" style="${pos(axis, i)};--lane:${lane};--obj:var(--o${obj.color})" data-tlw-drop="${esc(i.key)}"${target} title="${esc(`${i.label}\n${i.startTime}–${i.endTime} · ${hrs(i.net)}${open ? `\n${open} offen` : ''}`)}">
      <span class="tlw-time">${esc(i.startTime)}–${esc(i.endTime)}</span>${names}${open ? `<span class="tlw-open">${open === 1 ? 'offen' : `${open} offen`}</span>` : ''}</div>`
  }
  return `<section class="tlw" aria-label="Zeitleiste der Woche">${palette}<div class="tlw-board">${axisHead(axis)}${dayRows(c, axis, byDayOf(week), block)}</div></section>`
}

// ---------------------------------------------------------------- nach Mitarbeiter:in

export function personTimeline(c, emp) {
  const mine = personWeek(c.week, c.state, emp.id).list
  const edit = editWeek()
  const absences = app.data.absences || []
  const openList = edit
    ? c.week
        .filter((i) => live(i) && c.state.count(i.key) < i.staff && !c.state.assigned(i.key).some((a) => a.employeeId === emp.id) && !absenceOn(absences, emp.id, i.date))
        .sort((a, b) => a.date.localeCompare(b.date) || span(a)[0] - span(b)[0])
        .slice(0, 40)
    : []
  const axis = axisOf([...mine, ...openList])
  const palette = edit
    ? openList.length
      ? `<div class="tlw-palette" aria-label="Offene Einsätze der Woche">${openList.map((i) => `<button class="tlw-chip task" draggable="true" data-tlw-key="${esc(i.key)}" data-action="tlw-take" data-key="${esc(i.key)}" data-emp="${esc(emp.id)}" style="--obj:var(--o${objOf(c, i.objectId).color})" title="${esc(`${objOf(c, i.objectId).name}: ${i.label}`)}"><b>${WEEKDAY_SHORT[isoWeekday(i.date) - 1]} ${esc(i.startTime)}</b><small>${esc(objOf(c, i.objectId).short || objOf(c, i.objectId).name || '')}</small></button>`).join('')}</div>
        <p class="tlw-hint">Offenen Einsatz auf die Zeitleiste ziehen oder antippen: ${esc(emp.name.split(' ')[0])} übernimmt ihn.</p>`
      : '<p class="tlw-hint">Keine offenen Einsätze in dieser Woche.</p>'
    : ''
  const block = (i, lane) => {
    const o = objOf(c, i.objectId)
    return `<div class="tlw-block" style="${pos(axis, i)};--lane:${lane};--obj:var(--o${o.color})" title="${esc(`${o.name}: ${i.label}\n${i.startTime}–${i.endTime} · ${hrs(i.net)}`)}"><span class="tlw-time">${esc(i.startTime)}–${esc(i.endTime)}</span><button class="tlw-name link-btn" data-action="op-goto" data-obj="${esc(i.objectId)}">${esc(o.short || o.name || '')}</button>${edit ? `<button class="tlw-x" data-action="tlw-remove" data-key="${esc(i.key)}" data-emp="${esc(emp.id)}" aria-label="Einsatz abgeben" title="abgeben">×</button>` : ''}</div>`
  }
  const track = (d) => {
    const abs = absenceOn(absences, emp.id, d)
    return `data-tlw-person="${esc(emp.id)}" data-tlw-date="${d}"${abs ? ` data-abs="${esc(abs.type || 'abwesend')}"` : ''}`
  }
  return `<section class="tlw" aria-label="Zeitleiste der Woche">${palette}<div class="tlw-board">${axisHead(axis)}${dayRows(c, axis, byDayOf(mine), block, { track })}</div></section>`
}

// ---------------------------------------------------------------- einteilen

/** Person in einen Einsatz: prüft Regeln, Abwesenheit und freie Plätze. true = eingeteilt. */
function place(empId, key, { quiet = false } = {}) {
  const c = app.cur
  const inst = c?.state.instByKey.get(key)
  if (!inst) return false
  const ids = c.state.assigned(key).map((a) => a.employeeId)
  if (ids.includes(empId)) return toast(`${empName(empId)} ist hier schon eingeteilt.`), false
  const cand = rankCandidates(c.ctx, c.state, inst).find((x) => x.emp.id === empId)
  const err = cand?.issues.find((x) => x.severity === 'error')
  if (!cand || err) return toast(`${empName(empId)} geht hier nicht${err ? `: ${err.message}` : ''}.`), false
  const swap = ids.length >= inst.staff ? ids[ids.length - 1] : null
  const label = `${objOf(c, inst.objectId).short || objOf(c, inst.objectId).name || 'Einsatz'} ${inst.startTime}`
  mutateAssignments(
    (s) => {
      if (swap) s.unassign(swap, key)
      s.assign(empId, key, true)
    },
    { date: inst.origDate, text: swap ? `${label}: ${empName(swap)} → ${empName(empId)}` : `${empName(empId)} eingeteilt: ${label}` },
  )
  if (!quiet) offerAllDays(empId, inst, swap ? `${label}: ${empName(empId)} statt ${empName(swap)}.` : `${empName(empId)} eingeteilt: ${formatDate(inst.date)} ${label}.`)
  return true
}

/** Gleiche Aufgabe an anderen Tagen dieser Woche, wo die Person noch nicht ist. */
const sameTask = (c, inst, empId) => c.week.filter((i) => i.taskId === inst.taskId && i.key !== inst.key && live(i) && !c.state.assigned(i.key).some((a) => a.employeeId === empId))

/** Meldung mit Knopf „An allen Tagen“ (Kopieren auf die übrigen Tage der Woche). */
export function offerAllDays(empId, inst, message) {
  const rest = sameTask(app.cur, inst, empId)
  if (!rest.length || !editWeek()) return toast(message)
  toast(message, { button: { label: `An allen ${rest.length + 1} Tagen`, action: 'tlw-all', data: { emp: empId, key: inst.key } } })
}

function allDays(empId, key) {
  const c = app.cur
  const inst = c.state.instByKey.get(key)
  if (!inst) return
  let done = 0
  const skipped = []
  mutateAssignments(
    (s) => {
      for (const i of sameTask(c, inst, empId)) {
        const cand = rankCandidates(c.ctx, s, i).find((x) => x.emp.id === empId)
        if (!cand || cand.issues.some((x) => x.severity === 'error')) {
          skipped.push(WEEKDAY_SHORT[isoWeekday(i.date) - 1])
          continue
        }
        const ids = s.assigned(i.key).map((a) => a.employeeId)
        if (ids.length >= i.staff) s.unassign(ids[ids.length - 1], i.key)
        s.assign(empId, i.key, true)
        done++
      }
    },
    { date: inst.origDate, text: `${empName(empId)} an allen Tagen eingeteilt: ${inst.label}` },
  )
  toast(`${empName(empId)} an ${done} weiteren ${done === 1 ? 'Tag' : 'Tagen'} eingeteilt.${skipped.length ? ` Nicht möglich: ${skipped.join(', ')} (Abwesenheit oder Regel).` : ''}`)
}

/** Vorwoche kopieren: gleiche Aufgabe, gleicher Wochentag, gleiche Zeit. Nur freie Plätze, nur wer darf. */
export async function copyPrevWeek() {
  const c = app.cur
  const prev = addDays(c.monday, -7)
  try {
    await ensureRange(prev, addDays(c.monday, 6))
  } catch {
    return toast('Die Vorwoche ist ohne Verbindung nicht geladen. Bitte später noch einmal.')
  }
  const r = computeRange(prev, addDays(c.monday, 6))
  const sig = (i) => `${i.taskId}|${isoWeekday(i.date)}|${i.startTime}`
  const before = new Map()
  for (const i of r.instances) if (i.date >= prev && i.date < c.monday && live(i)) before.set(sig(i), r.state.assigned(i.key).map((a) => a.employeeId))
  if (![...before.values()].some((l) => l.length)) return toast('In der Vorwoche ist niemand eingeteilt: nichts zu kopieren.')
  let done = 0
  let blocked = 0
  mutateAssignments(
    (s) => {
      for (const i of c.week.filter(live).sort((a, b) => a.date.localeCompare(b.date))) {
        for (const empId of before.get(sig(i)) || []) {
          const ids = s.assigned(i.key).map((a) => a.employeeId)
          if (ids.includes(empId) || ids.length >= i.staff) continue
          const cand = rankCandidates(c.ctx, s, i).find((x) => x.emp.id === empId)
          if (!cand || cand.issues.some((x) => x.severity === 'error')) {
            blocked++
            continue
          }
          s.assign(empId, i.key, true)
          done++
        }
      }
    },
    { date: c.monday, text: 'Vorwoche kopiert' },
  )
  const open = c.week.filter((i) => live(i) && app.cur.state.count(i.key) < i.staff).length
  toast(`Vorwoche kopiert: ${done} ${done === 1 ? 'Einsatz' : 'Einsätze'} übernommen.${blocked ? ` ${blocked} nicht möglich (Urlaub, Krankenstand oder Regel).` : ''}${open ? ` ${open} noch offen.` : ' Alles besetzt.'}`)
}

// ---------------------------------------------------------------- Ziehen und Ablegen

/** Einmal am Dokument: Personen auf Balken (nach Objekt), offene Einsätze auf die Zeitleiste (nach Person). */
export function bindTimelineDrag(target) {
  let drag = null
  const clear = () => {
    for (const el of document.querySelectorAll('.tlw-drop-ok, .tlw-drop-hover')) el.classList.remove('tlw-drop-ok', 'tlw-drop-hover')
    document.body.classList.remove('tlw-dragging')
  }
  target.addEventListener('dragstart', (e) => {
    const chip = e.target.closest?.('.tlw-chip[draggable="true"]')
    if (!chip || !editWeek()) return
    drag = chip.dataset.tlwEmp ? { emp: chip.dataset.tlwEmp } : { key: chip.dataset.tlwKey }
    e.dataTransfer.effectAllowed = 'copy'
    e.dataTransfer.setData('text/plain', drag.emp || drag.key)
    if (drag.emp) for (const b of document.querySelectorAll('[data-tlw-drop]')) b.classList.add('tlw-drop-ok')
    else {
      const inst = app.cur?.state.instByKey.get(drag.key)
      for (const t of document.querySelectorAll(`[data-tlw-person][data-tlw-date="${inst?.date}"]:not([data-abs])`)) t.classList.add('tlw-drop-ok')
    }
    document.body.classList.add('tlw-dragging')
  })
  // gültiges Ziel: dragenter und dragover abbrechen, sonst lässt der Browser nicht ablegen
  target.addEventListener('dragenter', (e) => {
    if (drag && e.target.closest?.('.tlw-drop-ok')) e.preventDefault()
  })
  target.addEventListener('dragover', (e) => {
    const el = drag && e.target.closest?.('.tlw-drop-ok')
    if (!el) return
    e.preventDefault()
    e.dataTransfer.dropEffect = 'copy'
    for (const o of document.querySelectorAll('.tlw-drop-hover')) if (o !== el) o.classList.remove('tlw-drop-hover')
    el.classList.add('tlw-drop-hover')
  })
  target.addEventListener('drop', (e) => {
    const el = drag && e.target.closest?.('.tlw-drop-ok')
    const d = drag
    clear()
    drag = null
    if (!el) return
    e.preventDefault()
    if (d.emp) place(d.emp, el.dataset.tlwDrop)
    else place(el.dataset.tlwPerson, d.key)
  })
  target.addEventListener('dragend', () => {
    clear()
    drag = null
  })
  // „Als Liste mit Auswahl“ bleibt offen, auch wenn die Seite nach einer Änderung neu gezeichnet wird
  target.addEventListener('toggle', (e) => {
    if (e.target?.matches?.('details.op-list')) app.ui.opList = e.target.open
  }, true)
}

registerActions(
  {
    'tlw-pick': (el) => {
      const same = app.ui.tlwPick?.id === el.dataset.id
      app.ui.tlwPick = el.dataset.id && !same ? { kind: el.dataset.kind, id: el.dataset.id } : null
      renderNow()
    },
    'tlw-place': (el) => {
      const p = app.ui.tlwPick
      if (p?.kind !== 'emp') return
      if (place(p.id, el.dataset.key)) app.ui.tlwPick = null
    },
    'tlw-take': (el) => place(el.dataset.emp, el.dataset.key),
    'tlw-remove': (el) => {
      const c = app.cur
      const inst = c.state.instByKey.get(el.dataset.key)
      if (!inst) return
      const label = `${objOf(c, inst.objectId).short || objOf(c, inst.objectId).name || 'Einsatz'} ${inst.startTime}`
      mutateAssignments((s) => s.unassign(el.dataset.emp, el.dataset.key), { date: inst.origDate, text: `${empName(el.dataset.emp)} ausgetragen: ${label}` })
      toast(`${empName(el.dataset.emp)} ausgetragen: ${formatDate(inst.date)} ${label} ist jetzt offen.`)
    },
    'tlw-all': (el) => allDays(el.dataset.emp, el.dataset.key),
    'tlw-copy-prev': () => copyPrevWeek(),
  },
  { edit: 'planung' },
)
