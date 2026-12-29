// Müllplan: Abfuhrtage der Woche je Objekt und wer die Tonnen raus- und
// reinstellt (mit einem Einsatz im Objekt oder als eigener Gang).

import { formatDate, todayISO } from '../../core/dates.js'
import { personWastePlan } from '../../core/muellplan.js'
import { autoPlan } from '../../core/scheduler.js'
import { expiringCalendars, movesText, streamText, wasteSettings } from '../../core/waste.js'
import { applyPicks, emptyStore, linkedTo, picksOfPlace, placeText, readPlanFile, refreshObjects, storePlan, suggestObject, townsOf } from '../../core/abfuhrplan.js'
import { wastePlanDocument, wastePlanPdfName } from '../../export/muellplan-pdf.js'
import { addLog, app, closeModal, empName, openModal, persist, recordUndo, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'
import { waNumber } from '../../core/whatsapp.js'
import { sendFileWhatsApp } from '../whatsapp.js'
import { registerTodo } from '../modals/todo.js'
import { regionFilter } from './objects.js'

/** Alle Gänge der Woche: { duty, inst, attached } */
export function weekDuties(c) {
  const out = []
  for (const inst of c.instances) {
    if (inst.date < c.monday || inst.date > c.sunday) continue
    for (const duty of inst.addOns || []) out.push({ duty, inst, attached: true })
    if (inst.waste) out.push({ duty: inst.waste, inst, attached: false })
  }
  return out.sort((a, b) => a.duty.date.localeCompare(b.duty.date) || (a.duty.action === 'out') - (b.duty.action === 'out'))
}

const openDuties = (c, list) => list.filter((d) => !d.attached && d.inst.status !== 'cancelled' && c.state.count(d.inst.key) < d.inst.staff)

/** Müll-Gänge der Woche je Person (nur eingeteilte, nicht abgesagte): Map employeeId → [Gang] */
export function dutiesByPerson(c, list = weekDuties(c)) {
  const out = new Map()
  for (const { duty, inst } of list) {
    if (inst.status === 'cancelled') continue
    for (const a of c.state.assigned(inst.key)) {
      if (!out.has(a.employeeId)) out.set(a.employeeId, [])
      out.get(a.employeeId).push(duty)
    }
  }
  return out
}

function dutyRow(c, { duty, inst, attached }) {
  const names = c.state.assigned(inst.key).map((a) => empName(a.employeeId))
  const how = attached
    ? `mit Einsatz ${inst.startTime}–${inst.endTime} ${esc(inst.label)} <span class="muted">(+${duty.minutes} min)</span>`
    : `eigener Gang ${inst.startTime}–${inst.endTime}`
  const who =
    inst.status === 'cancelled'
      ? '<span class="pill info">entfällt</span>'
      : names.length
        ? `<span class="pill ok name">${esc(names.join(', '))}</span>`
        : '<span class="pill error">offen</span>'
  return `<tr>
    <td>${formatDate(duty.date)}</td>
    <td><strong>${duty.action === 'out' ? 'Rausstellen' : 'Reinstellen'}</strong><br><span class="muted">${esc(duty.types.join(', '))}${duty.action === 'out' ? ` · Abfuhr ${formatDate(duty.collection)}` : ''}</span></td>
    <td>${how}</td><td>${who}</td>
    <td><button class="btn small" data-action="open-shift" data-key="${esc(inst.key)}">Öffnen</button></td></tr>`
}

function wasteView(c) {
  const region = app.ui.region
  const objects = app.data.objects.filter((o) => !region || o.region === region)
  const withPlan = objects.filter((o) => o.waste?.streams?.length)
  const without = objects.filter((o) => !o.waste?.streams?.length)
  // Abfuhrkalender, die auslaufen: Warnung oben und beim Objekt
  const expiring = expiringCalendars(objects, todayISO())
  const endOf = new Map(expiring.map((x) => [x.object.id, x]))
  const all = weekDuties(c)
  const open = openDuties(c, all)
  const cards = withPlan
    .map((obj) => {
      const list = all.filter((d) => d.duty.objectId === obj.id)
      const s = wasteSettings(obj)
      return `<article class="object-card" style="--obj:var(--o${obj.color})">
        <header><h3>${esc(obj.name)}</h3><span class="addr">${esc(obj.waste.streams.map(streamText).join(' · '))} · ${esc(movesText(s))}</span>
          <span class="edit-only"><button class="btn small" data-action="obj-edit" data-id="${esc(obj.id)}" data-focus="waste-form">Müllplan bearbeiten</button></span></header>
        <div class="folder-line waste-who-line"><span>Wer: <strong>${s.responsible ? esc(empName(s.responsible)) : 'automatisch (Stammkraft im Objekt)'}</strong></span>${s.place ? `<span>Müllort: <strong>${esc(s.place)}</strong></span>` : ''}${obj.waste.streams.some((x) => x.source) ? '<span class="pill info">aus dem Abfuhrplan</span>' : ''}</div>
        ${obj.waste.note ? `<div class="folder-line"><span>${esc(obj.waste.note)}</span></div>` : ''}
        ${endOf.has(obj.id) ? `<p class="check ${endOf.get(obj.id).past ? 'error' : 'warning'} waste-end">${esc(endText(endOf.get(obj.id)))}</p>` : ''}
        ${list.length ? `<div class="table-wrap"><table class="data"><thead><tr><th>Tag</th><th>Gang</th><th>Wie</th><th>Wer</th><th></th></tr></thead><tbody>${list.map((d) => dutyRow(c, d)).join('')}</tbody></table></div>` : '<p class="note" style="padding:10px 14px;margin:0">Diese Woche keine Abfuhr.</p>'}
      </article>`
    })
    .join('')
  const attached = all.filter((d) => d.attached).length
  return `<div class="section-head"><div><h2>${ICON.trash} Müllplan <span class="muted">(${all.length} Gänge diese Woche)</span></h2><p>Abfuhrtage je Objekt und wer die Tonnen raus- und reinstellt. ${attached} Gänge laufen mit einem Einsatz mit, ${all.length - attached} als eigener Gang.${open.length ? ` <span class="err-text">${open.length} noch offen.</span>` : ''}</p></div>
    <div class="actions"><button class="btn" data-action="waste-sheets-open" ${all.length ? '' : 'disabled'} title="Eine Seite je Person: Tage, Orte, was raus und was zurück kommt – als PDF oder per WhatsApp">${ICON.download || ''} Müllpläne je Person</button><span class="edit-only"><button class="btn" data-action="ap-open" title="Abfuhrplan der Gemeinde (Datei) einlesen und den Objekten zuweisen">Abfuhrplan einlesen</button></span><span class="edit-only"><button class="btn primary" data-action="waste-plan" ${open.length ? '' : 'disabled'}>Müll-Gänge einteilen</button></span></div></div>
    ${expiring.length ? `<div class="banner warn-banner waste-end-banner"><p><strong>${esc(endTitle(expiring))}:</strong> ${esc(endNames(expiring))}. Den neuen Abfuhrkalender der Gemeinde beim Objekt einlesen („Müllplan bearbeiten“), sonst entstehen nach dem letzten Termin keine Müll-Gänge mehr.</p></div>` : ''}
    ${regionFilter()}
    ${plansBlock()}
    ${withPlan.length ? `<div class="objects">${cards}</div>` : '<p class="note">Noch kein Objekt mit Müllplan. Unter „Objekte & Leistungen“ beim Objekt die Abfuhrtage eintragen oder den Abfuhrkalender einlesen.</p>'}
    ${without.length ? `<details class="waste-without-box"><summary>${without.length} ${without.length === 1 ? 'Objekt' : 'Objekte'} ohne Müllplan</summary><div class="waste-without">${without.map((o) => `<button class="btn small" data-action="obj-edit" data-id="${esc(o.id)}" data-focus="waste-form" ${app.readOnly ? 'disabled' : ''}>${esc(o.short || o.name)}</button>`).join('')}</div></details>` : ''}`
}

// ---------------------------------------------------------------- Abfuhrpläne der Gemeinden

const store = () => app.data.abfuhrplaene || emptyStore()

/** Eingelesene Pläne und Orte; je Ort, wie viele Objekte Termine daraus haben. */
function plansBlock() {
  const st = store()
  if (!st.plans?.length) return ''
  const towns = townsOf(st)
  const linked = (town) => new Set(Object.values(st.places).filter((p) => p.town === town).flatMap((p) => linkedTo(app.data.objects, p.key).map((o) => o.id))).size
  return `<details class="waste-plans"><summary>Abfuhrpläne der Gemeinden: ${esc(towns.map((t) => t.town).join(', '))}</summary>
    <div class="table-wrap"><table class="data"><thead><tr><th>Ort</th><th>Adressen</th><th>Tonnen</th><th>Objekte</th></tr></thead><tbody>${towns
      .map((t) => `<tr><td>${esc(t.town)}</td><td>${t.count}</td><td>${esc(t.types.join(', '))}</td><td>${linked(t.town)}</td></tr>`)
      .join('')}</tbody></table></div>
    <ul class="waste-plan-list">${st.plans
      .slice()
      .reverse()
      .map((p) => `<li><strong>${esc(p.title)}</strong> · ${formatDate(p.from, { year: true })} bis ${formatDate(p.to, { year: true })} · ${p.places} Adressen${p.by ? ` · eingelesen von ${esc(p.by)}` : ''}${(p.notes || []).length ? `<br><span class="muted">${esc(p.notes.join(' '))}</span>` : ''}</li>`)
      .join('')}</ul>
    <p class="note">Beim Objekt unter „Müllplan bearbeiten“ → „Abfuhrplan der Gemeinde“ den Ort wählen und die Tonnen anhaken (auch beim Anlegen eines neuen Objekts).</p></details>`
}

registerModal('ap-import', (c, m) => {
  const plan = m.plan
  const objects = (app.data.objects || []).filter((o) => !o.inactive && !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const body = !plan
    ? `<p>Abfuhrplan als Datei wählen (aus dem Büro aufbereitet, Format „cleanos-muellplan“, oder Tabelle mit Ort; Adresse; Abholung; Tonne). Die Adressen werden den Objekten zugewiesen, die Termine kommen in deren Müllplan.</p>
      <label class="field"><span>Datei</span><input type="file" id="ap-file" accept=".json,.csv,.txt,application/json,text/csv,text/plain" data-change="ap-file"></label>`
    : `<p><strong>${esc(plan.title)}</strong> · ${formatDate(plan.from, { year: true })} bis ${formatDate(plan.to, { year: true })} · ${plan.places.length} Adressen</p>
      ${plan.notes.length ? `<div class="banner warn-banner"><p>${plan.notes.map(esc).join('<br>')}</p></div>` : ''}
      <div class="table-wrap"><table class="data ap-map"><thead><tr><th>Adresse</th><th>Tonnen</th><th>Objekt</th></tr></thead><tbody>${plan.places
        .map((p, i) => `<tr><td><strong>${esc(p.address)}</strong><br><span class="muted">${esc(p.town)}${p.backWhen === 'folgetag' ? ' · zurück am Tag danach' : ''}</span></td><td>${esc(placeText(p))}${p.streams.some((s) => s.moves) ? '<br><span class="muted">mit abweichenden Gängen</span>' : ''}</td>
          <td><select id="ap-obj-${i}" aria-label="Objekt für ${esc(p.address)}">${options(objects.map((o) => [o.id, o.name]), m.picks?.[i] ?? suggestObject(p, objects), { empty: '– nur speichern –' })}</select></td></tr>`)
        .join('')}</tbody></table></div>
      <p class="note">Ohne Objekt wird die Adresse nur gespeichert: dann beim Objekt Ort und Tonnen anhaken. Termine im Zeitraum des Plans ersetzen die bisherigen, frühere bleiben.</p>`
  return modalFrame({
    title: 'Abfuhrplan einlesen',
    wide: !!plan,
    body,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button>${plan ? '<div class="actions"><button class="btn primary" data-action="ap-save">Übernehmen</button></div>' : ''}`,
  })
})

registerActions(
  {
    'ap-open': () => openModal({ type: 'ap-import' }),
    'ap-file': async (el) => {
      const file = el.files?.[0]
      if (!file) return
      try {
        app.ui.modal.plan = readPlanFile(await file.text(), file.name)
      } catch (err) {
        return toast(err.message)
      }
      renderModal()
    },
    'ap-save': () => {
      const m = app.ui.modal
      if (m?.type !== 'ap-import' || !m.plan) return
      const plan = m.plan
      const picks = plan.places.map((_, i) => val(`ap-obj-${i}`))
      recordUndo('Abfuhrplan einlesen')
      const st = storePlan(store(), plan, { id: uid('ap'), at: new Date().toISOString(), by: app.user?.name || '' })
      app.data.abfuhrplaene = st
      const done = new Map()
      plan.places.forEach((p, i) => {
        const o = app.data.objects.find((x) => x.id === picks[i])
        if (!o) return
        const res = applyPicks(o.waste || { bringBack: true }, st, picksOfPlace(st.places[p.key]), { newId: uid })
        o.waste = { bringBack: true, ...res.waste }
        done.set(o.id, (done.get(o.id) || 0) + res.dates)
      })
      // Objekte, die schon Termine von diesen Adressen hatten, bekommen den neuen Plan auch
      for (const r of refreshObjects(app.data.objects.filter((o) => !done.has(o.id)), st, plan, { newId: uid })) {
        r.object.waste = r.waste
        done.set(r.object.id, r.dates)
      }
      addLog(app.cur.monday, `Abfuhrplan eingelesen: ${plan.title} (${plan.places.length} Adressen, ${done.size} Objekte)`)
      persist()
      closeModal()
      renderNow()
      toast(`Abfuhrplan „${plan.title}“ eingelesen: ${plan.places.length} Adressen, ${done.size} ${done.size === 1 ? 'Objekt' : 'Objekte'} mit ${[...done.values()].reduce((a, b) => a + b, 0)} Abfuhrterminen.`)
    },
  },
  { edit: ['verwaltung', 'planung'] },
)

// ---------------------------------------------------------------- Abfuhrkalender läuft aus

const endTitle = (list) => (list.some((x) => x.past) ? 'Abfuhrkalender abgelaufen' : 'Abfuhrkalender läuft aus')
const endText = (x) => `${x.types.join(', ')}: ${x.past ? 'letzter Abfuhrtermin war am' : 'letzter Abfuhrtermin am'} ${formatDate(x.last, { year: true })}. Neuen Abfuhrkalender einlesen.`
const endNames = (list, max = 6) => `${list.slice(0, max).map((x) => `${x.object.short || x.object.name} (bis ${formatDate(x.last, { weekday: false, year: true })})`).join(', ')}${list.length > max ? ` und ${list.length - max} weitere` : ''}`

registerTodo({
  id: 'abfuhrkalender',
  module: 'planung',
  title: 'Müllplan',
  compute: (today) => {
    const list = expiringCalendars(app.data.objects, today)
    return list.length ? [{ id: `${list.length}:${list[0].last}:${list.filter((x) => x.past).length}`, list }] : []
  },
  render: (items) =>
    items
      .map(({ list }) => `<div class="todo-item"><span class="flag ${list.some((x) => x.past) ? 'error' : 'warning'}">${list.length}</span><div class="todo-text"><strong>${esc(endTitle(list))}:</strong> ${esc(endNames(list))}<br><span class="muted">Nach dem letzten Termin entstehen keine Müll-Gänge mehr. Den neuen Abfuhrkalender der Gemeinde beim Objekt einlesen.</span></div><button class="btn small primary" data-action="view" data-view="waste">Müllplan</button></div>`)
      .join(''),
})

registerView({ id: 'waste', order: 47, label: 'Müllplan', group: 'plan', render: wasteView })

/** Pläne der Woche je Person: [{ id, name, plan }] nach Namen. */
function sheetsOf(c) {
  return [...dutiesByPerson(c)].map(([id, duties]) => ({ id, name: empName(id), plan: personWastePlan(duties, app.data.objects, c.monday) })).sort((a, b) => a.name.localeCompare(b.name, 'de'))
}
const wasteBlob = async (c, sheets) => pdfBlob(wastePlanDocument({ sheets, monday: c.monday, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) }))

/** Dialog: je Person PDF oder WhatsApp, dazu alle als ein PDF. */
registerModal('waste-sheets', (c) => {
  const sheets = sheetsOf(c)
  const open = openDuties(c, weekDuties(c)).length
  const phoneOf = (id) => (app.data.employees || []).find((e) => e.id === id)?.phone || ''
  const rows = sheets
    .map((x) => {
      const n = x.plan.days.reduce((k, d) => k + d.groups.reduce((m, g) => m + g.lines.length, 0), 0)
      return `<tr><td><strong>${esc(x.name)}</strong><br><span class="muted">${esc(x.plan.towns.join(', ') || 'ohne Ort')} · ${n} ${n === 1 ? 'Zeile' : 'Zeilen'}</span></td>
        <td class="send-acts"><button class="btn small" data-action="waste-person-pdf" data-emp="${esc(x.id)}">${ICON.sheet} PDF</button><button class="btn small" data-action="waste-person-wa" data-emp="${esc(x.id)}" title="${esc(waNumber(phoneOf(x.id)) ? `Per WhatsApp an ${phoneOf(x.id)}` : 'Per WhatsApp (Handy-Nummer im Stammblatt fehlt: Kontakt in WhatsApp wählen)')}">${ICON.chat} WhatsApp</button></td></tr>`
    })
    .join('')
  return modalFrame({
    title: 'Müllpläne je Person',
    subtitle: `Woche ab ${formatDate(c.monday, { year: true })}`,
    body: sheets.length
      ? `<div class="table-wrap"><table class="data"><thead><tr><th>Person</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>${open ? `<p class="note">${open} ${open === 1 ? 'Gang ist' : 'Gänge sind'} noch ohne Person und stehen auf keinem Plan.</p>` : ''}`
      : '<p class="empty">Diese Woche ist noch kein Müll-Gang einer Person zugeteilt: zuerst „Müll-Gänge einteilen“.</p>',
    foot: `<button class="btn" data-action="close-modal">Schließen</button>${sheets.length ? `<button class="btn primary" data-action="waste-person-pdf">${ICON.download} Alle als ein PDF</button>` : ''}`,
  })
})

registerActions({
  'waste-sheets-open': () => openModal({ type: 'waste-sheets' }),
  // ohne data-emp: alle Personen in einem PDF (eine Seite je Person)
  'waste-person-pdf': async (el) => {
    const c = app.cur
    const all = sheetsOf(c)
    const sheets = el?.dataset?.emp ? all.filter((x) => x.id === el.dataset.emp) : all
    if (!sheets.length) return toast('Diese Woche ist noch kein Müll-Gang einer Person zugeteilt: zuerst „Müll-Gänge einteilen“.')
    const open = openDuties(c, weekDuties(c)).length
    download(wastePlanPdfName(c.monday, sheets.length === 1 ? sheets[0].name : ''), await wasteBlob(c, sheets))
    toast(`${sheets.length} ${sheets.length === 1 ? 'Müllplan' : 'Müllpläne'} erstellt${open && sheets.length > 1 ? ` · ${open} ${open === 1 ? 'Gang ist' : 'Gänge sind'} noch ohne Person` : ''}.`)
  },
  'waste-person-wa': async (el) => {
    const c = app.cur
    const x = sheetsOf(c).find((s) => s.id === el.dataset.emp)
    if (!x) return
    const emp = (app.data.employees || []).find((e) => e.id === x.id) || {}
    try {
      await sendFileWhatsApp({ kind: 'muellplan', makeBlob: () => wasteBlob(c, [x]), name: wastePlanPdfName(c.monday, x.name), phone: emp.phone, title: 'Müllplan', text: `Hallo ${String(x.name).split(' ')[0]}, dein Müllplan für die Woche ab ${formatDate(c.monday, { weekday: false, year: true })}.` })
    } catch (err) {
      toast(`WhatsApp fehlgeschlagen: ${err.message}`)
    }
  },
})

registerActions(
  {
    'waste-plan': () => {
      const c = app.cur
      const open = openDuties(c, weekDuties(c))
      if (!open.length) return toast('Alle Müll-Gänge sind eingeteilt.')
      recordUndo('Müll-Gänge einteilen')
      const res = autoPlan(c.ctx, c.instances, app.data.assignments, { from: c.monday, to: c.sunday, only: new Set(open.map((d) => d.inst.key)) })
      app.data.assignments = res.assignments
      addLog(c.monday, `Müll-Gänge eingeteilt: ${open.length - res.open.length} von ${open.length}`)
      persist()
      renderNow()
      toast(res.open.length ? `${open.length - res.open.length} Gänge eingeteilt, ${res.open.length} bleiben offen.` : `${open.length} Müll-Gänge eingeteilt.`)
    },
  },
  { edit: 'planung' },
)
