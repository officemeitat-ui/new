// Notdienstprotokoll (Objekte → Liegenschaftsbetreuung): Anruf aufnehmen, Einsatz dokumentieren (vor Ort, erledigt,
// Maßnahmen, Fremdfirma), Protokoll als PDF für die Hausverwaltung. Daten: notdienst/notdienst.json. Kürzel nd-.
// Rechenkern: core/notdienst.js.

import { CATEGORIES, durationText, entryProblem, filterEntries, overdue, prepare, times, yearStats } from '../../core/notdienst.js'
import { formatDate } from '../../core/dates.js'
import { hasKind, objectsOfKind } from '../../core/objekt-arten.js'
import { cleanGuide, DEFAULT_STEPS, guideFor, guideProblem, guideStatus, PLACES, SUBTYPES, telHref, TRADES } from '../../core/notfall.js'
import { stepsOf as techSteps, techOf } from '../../core/technik.js'
import { notdienstDocument, notdienstPdfName } from '../../export/notdienst-pdf.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { registerTodo } from '../modals/todo.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'

const MODULE = 'notdienst'
const D = () => {
  const d = (app.data.notdienst ||= { schema: 1, entries: [], settings: {} })
  d.entries ||= []
  d.settings ||= {}
  return d
}
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const pad = (n) => String(n).padStart(2, '0')
const nowLocal = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}
const objOf = (id) => (app.data.objects || []).find((o) => o.id === id)
const entryOf = (id) => D().entries.find((e) => e.id === id)
const when = (t) => (t ? `${formatDate(t.slice(0, 10))} ${t.slice(11, 16)}` : '–')
const objectChoices = () => {
  const list = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  return [...list.filter((o) => hasKind(o, 'liegenschaft')), ...list.filter((o) => !hasKind(o, 'liegenschaft'))]
}

function listView() {
  const d = D()
  const years = [...new Set([String(new Date().getFullYear()), ...d.entries.map((e) => String(e.callAt).slice(0, 4))])].sort().reverse()
  const year = years.includes(app.ui.ndYear) ? app.ui.ndYear : years[0]
  const status = app.ui.ndStatus || ''
  const objectId = app.ui.ndObj || ''
  const list = filterEntries(d.entries, { status, objectId, year })
  const st = yearStats(d.entries, year)
  const tile = (label, value, cls = '') => `<div class="op-total ${cls}"><span>${label}</span><b>${value}</b></div>`
  const rows = list
    .map((e) => {
      const o = objOf(e.objectId)
      const t = times(e)
      return `<tr><td><button class="link-btn" data-action="nd-open" data-id="${esc(e.id)}"><strong>${esc(e.no)}</strong></button><br><span class="muted">${esc(when(e.callAt))}</span></td>
        <td>${esc(o?.name || '–')}<br><span class="muted">${esc(CATEGORIES[e.category] || '')}</span></td>
        <td>${esc(e.description.length > 90 ? `${e.description.slice(0, 90)} …` : e.description)}</td>
        <td class="num">${t.reaction != null ? esc(durationText(t.reaction)) : '–'}</td>
        <td><span class="pill ${e.status === 'erledigt' ? 'ok' : 'warning'}">${e.status === 'erledigt' ? 'erledigt' : 'offen'}</span>${e.billable ? ' <span class="tag">verrechnen</span>' : ''}</td>
        <td><button class="btn small ghost" data-action="nd-pdf" data-id="${esc(e.id)}" title="Protokoll als PDF">${ICON.download || ''} PDF</button></td></tr>`
    })
    .join('')
  return `<div class="section-head"><div><h2>Notdienstprotokoll</h2><p>Jeder Notruf mit Uhrzeit, Anrufer, was gemacht wurde und Reaktionszeit. Das Protokoll geht als PDF an die Hausverwaltung.</p></div>
      <div class="actions">${editable() ? `<button class="btn primary" data-action="nd-new">${ICON.plus} Notdienst erfassen</button>` : ''}</div></div>
    <div class="op-totals">${tile(`Einsätze ${year}`, st.count)}${tile('noch offen', st.open, st.open ? 'miss' : 'ok')}${tile('Reaktionszeit im Schnitt', st.avgReaction != null ? durationText(st.avgReaction) : '–')}${tile('Nacht und Wochenende', st.offHours)}${tile('zu verrechnen', st.billable)}</div>
    <div class="ok-bar">
      <label class="field inline"><span>Jahr</span><select data-change="nd-year">${options(years.map((y) => [y, y]), year)}</select></label>
      <label class="field inline"><span>Status</span><select data-change="nd-status">${options([['', 'alle'], ['offen', 'offen'], ['erledigt', 'erledigt']], status)}</select></label>
      <label class="field inline"><span>Objekt</span><select data-change="nd-obj">${options([['', 'alle Objekte'], ...objectChoices().map((o) => [o.id, o.name])], objectId)}</select></label>
    </div>
    ${rows ? `<div class="table-wrap"><table class="data nd-list"><thead><tr><th>Nr. · Anruf</th><th>Objekt · Art</th><th>Gemeldet</th><th class="num">Reaktion</th><th>Status</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="empty">Noch kein Notdienst ${status ? `mit Status „${status}“ ` : ''}in ${year}.${editable() ? ' Mit „Notdienst erfassen“ den ersten Anruf aufnehmen.' : ''}</p>`}
    ${st.byCategory.length ? `<p class="muted">Am häufigsten: ${st.byCategory.slice(0, 4).map((x) => `${esc(x.label)} (${x.count})`).join(', ')}</p>` : ''}
    ${guidesBlock()}`
}

// ---------------------------------------------------------------- Erfassen

function readDraft(m) {
  if (!document.getElementById('nd-obj')) return m.draft
  const t = (id) => {
    const v = val(id)
    return v ? v.slice(0, 16) : ''
  }
  m.draft = {
    ...m.draft,
    objectId: val('nd-obj'),
    callAt: t('nd-call'),
    caller: { name: val('nd-caller').trim(), role: val('nd-caller-role').trim(), phone: val('nd-caller-phone').trim() },
    category: val('nd-cat'),
    subtype: val('nd-sub'),
    description: val('nd-desc'),
    arrivedAt: t('nd-arrived'),
    doneAt: t('nd-done'),
    measures: val('nd-measures'),
    employeeIds: [...document.querySelectorAll('input[name="nd-emp"]:checked')].map((x) => x.value),
    external: { trade: val('nd-trade'), company: val('nd-ext').trim(), calledAt: t('nd-ext-called'), orderNo: val('nd-ext-order').trim(), note: val('nd-ext-note').trim() },
    followUp: val('nd-follow'),
    billable: document.getElementById('nd-bill')?.checked || false,
    status: document.getElementById('nd-closed')?.checked ? 'erledigt' : 'offen',
  }
  return m.draft
}

// Technische Anlagen (Objektakte → tech[]) passend zur Art des Notfalls
const TECH_WORDS = { lift: ['lift', 'aufzug'], brand: ['brand', 'rwa', 'rauch'], heizung: ['heizung', 'warmwasser', 'kessel'], wasser: ['wasser', 'haupthahn', 'hebeanlage', 'pumpe'], abfluss: ['hebeanlage', 'pumpe', 'kanal'], strom: ['strom', 'sicherung', 'notbeleuchtung', 'photovoltaik'], tuer: ['tor', 'schranke', 'tür', 'gegensprech'], gas: ['gas', 'heizung'] }
const guides = () => (D().guides ||= {})

/** Notfall-Anleitung im Erfassen: so gehst du vor, wen anrufen, wo ist was, technische Anlagen, Notrufnummern. */
function guidePanel(e) {
  if (!e.objectId) return ''
  const g = guideFor(guides()[e.objectId] || {}, e.category)
  const words = TECH_WORDS[e.category] || []
  const tech = techOf(app.data.objektordner?.tech || [], e.objectId).filter((t) => words.some((w) => t.name.toLowerCase().includes(w)))
  const ed = editable()
  return `<section class="nd-guide" aria-label="Notfall-Anleitung"><div class="oo-card-head"><h3>So gehst du vor: ${esc(CATEGORIES[e.category] || '')}</h3>${ed ? `<button class="btn small" data-action="nf-guide" data-obj="${esc(e.objectId)}">Anleitung des Objekts bearbeiten</button>` : ''}</div>
    <ol class="tech-steps">${g.steps.map((x) => `<li>${esc(x)}</li>`).join('')}</ol>
    ${g.contacts.length ? `<h4>Anrufen</h4><ul class="nd-calls">${g.contacts.map((c) => `<li><strong>${esc(TRADES[c.trade] || '')}</strong>${c.company ? `: ${esc(c.company)}` : ''}${c.phone ? ` <a class="btn small" href="${esc(telHref(c.phone))}">${esc(c.phone)}</a>` : ''}${c.note ? `<br><span class="muted">${esc(c.note)}</span>` : ''}</li>`).join('')}</ul>` : ''}
    ${g.missingTrade ? `<p class="muted">Für dieses Objekt ist noch keine Firma „${esc(g.missingTrade)}“ eingetragen.</p>` : ''}
    ${g.places.length ? `<h4>Wo ist was?</h4><dl class="oo-dl">${g.places.map(([l, v]) => `<dt>${esc(l)}</dt><dd>${esc(v)}</dd>`).join('')}</dl>` : ''}
    ${tech.map((t) => `<h4>${esc(t.name)}</h4><dl class="oo-dl">${t.place ? `<dt>Wo</dt><dd>${esc(t.place)}</dd>` : ''}${t.howto ? `<dt>Bedienung</dt><dd><ol class="tech-steps">${techSteps(t.howto).map((x) => `<li>${esc(x)}</li>`).join('')}</ol></dd>` : ''}${t.fault ? `<dt>Bei Störung</dt><dd>${esc(t.fault)}</dd>` : ''}${t.company || t.phone ? `<dt>Firma</dt><dd>${esc(t.company)}${t.phone ? ` <a class="btn small" href="${esc(telHref(t.phone))}">${esc(t.phone)}</a>` : ''}</dd>` : ''}</dl>`).join('')}
    <p class="nd-numbers">${g.numbers.map(([n, l]) => `<a class="pill" href="tel:${n}">${esc(l)} ${n}</a>`).join(' ')}</p></section>`
}

function guideModal(c, m) {
  const o = objOf(m.id)
  if (!o) return null
  const g = m.draft
  while (g.contacts.length < 3 || g.contacts.at(-1)?.company || g.contacts.at(-1)?.phone) g.contacts.push({ trade: '', company: '', phone: '', note: '' })
  return modalFrame({
    title: `Notfall-Anleitung: ${o.name}`,
    subtitle: 'Wen anrufen, wo ist was, eigene Schritte – erscheint beim Erfassen eines Notdienstes',
    wide: true,
    body: `<section><h3>Firmen und Telefon</h3>${g.contacts.map((x, i) => `<div class="form-grid nf-contact">
        <label class="field"><span>Für</span><select id="nf-trade-${i}">${options([['', '– wählen –'], ...Object.entries(TRADES)], x.trade)}</select></label>
        <label class="field"><span>Firma</span><input type="text" id="nf-company-${i}" value="${esc(x.company)}" maxlength="120"></label>
        <label class="field"><span>Telefon</span><input type="tel" id="nf-phone-${i}" value="${esc(x.phone)}" maxlength="40"></label>
        <label class="field"><span>Hinweis</span><input type="text" id="nf-note-${i}" value="${esc(x.note)}" maxlength="200" placeholder="z. B. Anlagennummer am Lift angeben"></label></div>`).join('')}
        <button class="btn small" data-action="nf-more">Weitere Firma</button></section>
      <section><h3>Wo ist was?</h3><div class="form-grid">${PLACES.map(([k, label]) => `<label class="field wide"><span>${esc(label)}</span><input type="text" id="nf-place-${k}" value="${esc(g.places?.[k] || '')}" maxlength="200"></label>`).join('')}</div></section>
      <details><summary>Eigene Schritte je Art (sonst gilt die Grundanleitung)</summary><div class="form-grid">${Object.entries(CATEGORIES).map(([k, label]) => `<label class="field wide"><span>${esc(label)}</span><textarea id="nf-steps-${k}" rows="3" maxlength="2000" placeholder="${esc((DEFAULT_STEPS[k] || []).slice(0, 2).join('\n'))}">${esc(g.steps?.[k] || '')}</textarea></label>`).join('')}</div></details>
      <p class="note">Bitte keine Codes, PINs oder Passwörter eintragen. Technische Anlagen (z. B. Brandmeldeanlage mit Bedienung) trägst du unter „Liegenschaftsbetreuung“ → „Technische Anlagen“ ein; sie erscheinen hier automatisch.</p>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="nf-save">Speichern</button></div>`,
  })
}
registerModal('nf-guide', guideModal, { module: MODULE })

function readGuide(m) {
  const g = m.draft
  g.contacts = g.contacts.map((x, i) => (document.getElementById(`nf-trade-${i}`) ? { trade: val(`nf-trade-${i}`), company: val(`nf-company-${i}`).trim(), phone: val(`nf-phone-${i}`).trim(), note: val(`nf-note-${i}`).trim() } : x))
  g.places = Object.fromEntries(PLACES.map(([k]) => [k, document.getElementById(`nf-place-${k}`) ? val(`nf-place-${k}`).trim() : g.places?.[k] || '']))
  g.steps = Object.fromEntries(Object.keys(CATEGORIES).map((k) => [k, document.getElementById(`nf-steps-${k}`) ? val(`nf-steps-${k}`).trim() : g.steps?.[k] || '']))
  return g
}

/** Übersicht unter der Liste: Anleitung je Liegenschaft, wie vollständig. */
function guidesBlock() {
  const list = objectsOfKind(app.data.objects || [], 'liegenschaft')
  if (!list.length) return ''
  const ed = editable()
  return `<h3>Notfall-Anleitungen je Objekt</h3><p class="muted">Wen anrufen (Installateur, Elektriker, Liftfirma …), wo Haupthahn und Sicherungen sind. Die Anleitung erscheint beim Erfassen.</p>
    <div class="table-wrap"><table class="data nd-guides"><thead><tr><th>Objekt</th><th>Eingetragen</th><th>Es fehlt</th><th></th></tr></thead><tbody>${list
      .map((o) => {
        const g = guides()[o.id] || {}
        const st = guideStatus(g, { lift: (app.data.objektordner?.tech || []).some((t) => t.objectId === o.id && /lift|aufzug/i.test(t.name)) || !!g.places?.lift })
        return `<tr><td>${esc(o.name)}</td><td>${st.done} von ${st.total}</td><td>${st.missing.length ? esc(st.missing.join(', ')) : '<span class="pill ok">vollständig</span>'}</td><td>${ed ? `<button class="btn small" data-action="nf-guide" data-obj="${esc(o.id)}">Anleitung</button>` : ''}</td></tr>`
      })
      .join('')}</tbody></table></div>`
}

function entryModal(c, m) {
  const src = m.id ? entryOf(m.id) : null
  m.draft ||= src ? structuredClone(src) : { id: '', objectId: app.ui.ndObj || '', callAt: nowLocal(), caller: {}, category: 'wasser', description: '', employeeIds: [], external: {}, status: 'offen' }
  const e = m.draft
  const ro = !editable()
  const dis = ro ? 'disabled' : ''
  const emps = (app.data.employees || []).filter((x) => !x.archived && !x.exitDate).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const t = times(e)
  return modalFrame({
    title: src ? `Notdienst ${src.no}` : 'Notdienst erfassen',
    wide: true,
    body: `<fieldset class="nd-step"><legend>1 · Anruf</legend><div class="form-grid">
        <label class="field"><span>Objekt</span><select id="nd-obj" data-change="nd-redraw" ${dis}>${options([['', '– bitte wählen –'], ...objectChoices().map((o) => [o.id, o.name])], e.objectId)}</select></label>
        <label class="field"><span>Anruf am</span><input type="datetime-local" id="nd-call" value="${esc(e.callAt || '')}" ${dis}></label>
        <label class="field"><span>Wer hat angerufen</span><input type="text" id="nd-caller" value="${esc(e.caller?.name || '')}" maxlength="80" ${dis}></label>
        <label class="field"><span>Funktion</span><input type="text" id="nd-caller-role" value="${esc(e.caller?.role || '')}" maxlength="60" placeholder="z. B. Mieter, Hausverwaltung" ${dis}></label>
        <label class="field"><span>Telefon</span><input type="tel" id="nd-caller-phone" value="${esc(e.caller?.phone || '')}" maxlength="40" ${dis}></label>
        <label class="field"><span>Art</span><select id="nd-cat" data-change="nd-redraw" ${dis}>${options(Object.entries(CATEGORIES), e.category)}</select></label>
        <label class="field"><span>Was ist passiert?</span><select id="nd-sub" ${dis}>${options([['', '– bitte wählen –'], ...(SUBTYPES[e.category] || []).map((x) => [x, x]), ...(e.subtype && !(SUBTYPES[e.category] || []).includes(e.subtype) ? [[e.subtype, e.subtype]] : [])], e.subtype || '')}</select></label>
        <label class="field wide"><span>Was wurde gemeldet</span><textarea id="nd-desc" rows="2" maxlength="1000" placeholder="z. B. Wasser tritt im Keller aus, Hauptleitung" ${dis}>${esc(e.description || '')}</textarea></label>
      </div></fieldset>
      ${guidePanel(e)}
      <fieldset class="nd-step"><legend>2 · Einsatz</legend><div class="form-grid">
        <label class="field"><span>Vor Ort um</span><input type="datetime-local" id="nd-arrived" value="${esc(e.arrivedAt || '')}" ${dis}></label>
        <label class="field"><span>Erledigt um</span><input type="datetime-local" id="nd-done" value="${esc(e.doneAt || '')}" ${dis}></label>
        <p class="field muted">${t.reaction != null ? `Reaktionszeit ${esc(durationText(t.reaction))}` : 'Reaktionszeit: nach „Vor Ort um“'}${t.duration != null ? ` · vor Ort ${esc(durationText(t.duration))}` : ''}</p>
        <div class="field wide"><span>Wer war im Einsatz</span><div class="ok-checks">${emps.map((x) => `<label class="check"><input type="checkbox" name="nd-emp" value="${esc(x.id)}" ${(e.employeeIds || []).includes(x.id) ? 'checked' : ''} ${dis}><span>${esc(x.name)}</span></label>`).join('')}</div></div>
        <label class="field wide"><span>Was wurde gemacht</span><textarea id="nd-measures" rows="3" maxlength="2000" placeholder="z. B. Hauptwasser abgedreht, Wasser aufgesaugt, Installateur verständigt" ${dis}>${esc(e.measures || '')}</textarea></label>
        <label class="field"><span>Fachfirma</span><select id="nd-trade" ${dis}>${options([['', '– keine –'], ...Object.entries(TRADES)], e.external?.trade || '')}</select></label>
        <label class="field"><span>Firma (Name)</span><input type="text" id="nd-ext" value="${esc(e.external?.company || '')}" maxlength="80" placeholder="z. B. Installateur Muster" ${dis}></label>
        <label class="field"><span>Angerufen um</span><input type="datetime-local" id="nd-ext-called" value="${esc(e.external?.calledAt || '')}" ${dis}></label>
        <label class="field"><span>Auftrags- oder Störungsnummer</span><input type="text" id="nd-ext-order" value="${esc(e.external?.orderNo || '')}" maxlength="60" ${dis}></label>
        <label class="field"><span>Hinweis zur Fremdfirma</span><input type="text" id="nd-ext-note" value="${esc(e.external?.note || '')}" maxlength="200" ${dis}></label>
        <label class="field wide"><span>Offen / Empfehlung</span><textarea id="nd-follow" rows="2" maxlength="1000" placeholder="z. B. Leitung muss getauscht werden, Angebot folgt" ${dis}>${esc(e.followUp || '')}</textarea></label>
        <label class="check"><input type="checkbox" id="nd-bill" ${e.billable ? 'checked' : ''} ${dis}><span>Nach Aufwand verrechnen</span></label>
        <label class="check"><input type="checkbox" id="nd-closed" ${e.status === 'erledigt' ? 'checked' : ''} ${dis}><span>Einsatz abgeschlossen</span></label>
      </div></fieldset>`,
    foot: `<div class="actions">${src && editable() ? `<button class="btn ghost danger" data-action="nd-delete" data-id="${esc(src.id)}">${app.ui.confirm === `nd-del:${src.id}` ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}${src ? `<button class="btn" data-action="nd-pdf" data-id="${esc(src.id)}">PDF</button>` : ''}</div>
      <div class="actions"><button class="btn" data-action="close-modal">${ro ? 'Schließen' : 'Abbrechen'}</button>${ro ? '' : '<button class="btn primary" data-action="nd-save">Speichern</button>'}</div>`,
  })
}
registerModal('nd-entry', entryModal, { module: MODULE })

async function pdfOf(e) {
  const o = objOf(e.objectId) || {}
  const sender = app.data.fakturierung?.settings?.sender || {}
  return pdfBlob(notdienstDocument({ e, object: { name: o.name, address: o.address }, company: { name: sender.name || app.config.brand?.name || '' }, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) }))
}

registerView({
  id: 'notdienst',
  order: 75,
  label: 'Notdienstprotokoll',
  group: 'service',
  section: 'objekte',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M12 3.5a6 6 0 0 1 6 6v4l1.5 3h-15L6 13.5v-4a6 6 0 0 1 6-6z"/><path d="M10 19.5a2 2 0 0 0 4 0"/><path d="M12 7.5v3.5"/>',
  text: 'Notrufe mit Uhrzeit, Maßnahmen und Reaktionszeit, PDF für die Hausverwaltung',
  render: listView,
})

registerTodo({
  id: 'notdienst',
  module: MODULE,
  title: 'Notdienst',
  compute: () => overdue(D().entries, nowLocal(), 24).map((e) => ({ id: `nd:${e.id}`, e })),
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag warning">!</span><div class="todo-text"><strong>${esc(x.e.no)} · ${esc(objOf(x.e.objectId)?.name || '')}</strong><br><span class="muted">Seit ${esc(when(x.e.callAt))} offen: bitte abschließen</span></div><button class="btn small primary" data-action="nd-open" data-id="${esc(x.e.id)}">Öffnen</button></div>`).join(''),
})

registerActions({
  'nd-year': (el) => {
    app.ui.ndYear = el.value
    renderNow()
  },
  'nd-status': (el) => {
    app.ui.ndStatus = el.value
    renderNow()
  },
  'nd-obj': (el) => {
    app.ui.ndObj = el.value
    renderNow()
  },
  'nd-open': (el) => openModal({ type: 'nd-entry', id: el.dataset.id }),
  'nd-pdf': async (el) => {
    const e = entryOf(el.dataset.id)
    if (!e) return
    try {
      download(notdienstPdfName(e), await pdfOf(e))
    } catch {
      toast('Das PDF konnte nicht erstellt werden.')
    }
  },
})

registerActions(
  {
    'nd-new': () => openModal({ type: 'nd-entry' }),
    // Objekt oder Art geändert: Unterpunkte und Anleitung neu zeigen, Eingaben bleiben
    'nd-redraw': () => {
      const m = app.ui.modal
      if (m?.type !== 'nd-entry') return
      readDraft(m)
      renderModal()
    },
    'nf-guide': (el) => {
      const id = el.dataset.obj || el.dataset.id
      if (!objOf(id)) return
      // aus dem Erfassen: dorthin zurück, wenn gespeichert
      const back = app.ui.modal?.type === 'nd-entry' ? (readDraft(app.ui.modal), app.ui.modal) : null
      const g = structuredClone(guides()[id] || {})
      openModal({ type: 'nf-guide', id, back, draft: { contacts: g.contacts || [], places: g.places || {}, steps: g.steps || {} } })
    },
    'nf-more': () => {
      const m = app.ui.modal
      if (m?.type !== 'nf-guide') return
      readGuide(m).contacts.push({ trade: '', company: '', phone: '', note: '' })
      renderModal()
    },
    'nf-save': () => {
      const m = app.ui.modal
      if (m?.type !== 'nf-guide') return
      const g = cleanGuide(readGuide(m))
      const problem = guideProblem(g)
      if (problem) return toast(problem)
      guides()[m.id] = { ...g, at: new Date().toISOString(), by: by() }
      persist()
      if (m.back) {
        app.ui.modal = m.back
        renderModal()
      } else closeModal()
      renderNow()
      toast(`Notfall-Anleitung für ${objOf(m.id)?.name || ''} gespeichert.`)
    },
    'nd-save': () => {
      const m = app.ui.modal
      if (m?.type !== 'nd-entry') return
      const draft = readDraft(m)
      const problem = entryProblem({ ...draft, description: draft.description?.trim(), measures: draft.measures?.trim() })
      if (problem) return toast(problem)
      const d = D()
      const e = prepare({ ...draft, id: draft.id || uid('nd') }, { entries: d.entries, now: new Date().toISOString(), user: by() })
      d.entries = draft.id ? d.entries.map((x) => (x.id === e.id ? e : x)) : [...d.entries, e]
      persist()
      closeModal()
      renderNow()
      toast(draft.id ? `Notdienst ${e.no} gespeichert.` : `Notdienst ${e.no} erfasst.`)
    },
    'nd-delete': (el) => {
      const e = entryOf(el.dataset.id)
      if (!e || !confirmStep(`nd-del:${e.id}`, renderModal)) return
      D().entries = D().entries.filter((x) => x.id !== e.id)
      persist()
      closeModal()
      renderNow()
      toast(`Notdienst ${e.no} gelöscht.`)
    },
  },
  { edit: MODULE },
)
