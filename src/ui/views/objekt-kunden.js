// Menü „Objekte“ → Kunde Unterhaltsreinigung (Ansprechpartner, Zutrittssysteme, Leistungsinhalt, Durchführungsintervall)
// und Kunde Liegenschaftsbetreuung (Leistungsintervall; Notdienstprotokoll in views/notdienst.js). Kürzel ok-.
// Alles liest aus den Objekten und Leistungen (objekte/objekte.json), dem Schlüsselbuch und den Anlagen; gespeichert wird
// am Objekt (contacts, access, kinds). Rechenkern: core/objekt-arten.js.

import { anlagenRows } from '../../core/anlagen.js'
import { customerForObject } from '../../core/invoicing.js'
import { ACCESS_KINDS, accessOf, CONTACT_ROLES, contactsOf, contactsProblem, hasKind, hoursPerMonth, KINDS, kindSet, objectLoad, objectsOfKind, rhythmClass, secretProblem, tasksOfObject, withAccess, withContacts } from '../../core/objekt-arten.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { wasteSummary } from '../../core/waste.js'
import { app, closeModal, mayEdit, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { esc, ICON, modalFrame, options, rhythmText, uid, val } from '../shared.js'

const editable = () => mayEdit(['verwaltung', 'planung']) && !app.readOnly
const objOf = (id) => (app.data.objects || []).find((o) => o.id === id)
const sees = (m) => !app.access || app.access.sees(m)
const hrs = (x) => `${String(Math.round(x * 10) / 10).replace('.', ',')} h`

/** Kopf jeder Seite: Titel, ein Satz, Auswahl „Objekt“ (alle der Art oder eines). */
function page(kind, { title, text, body, empty }) {
  const list = objectsOfKind(app.data.objects || [], kind)
  const pick = app.ui.okObj && list.some((o) => o.id === app.ui.okObj) ? app.ui.okObj : ''
  const shown = pick ? list.filter((o) => o.id === pick) : list
  const other = kind === 'unterhalt' ? 'liegenschaft' : 'unterhalt'
  const unset = (app.data.objects || []).filter((o) => !o.archived && !kindSet(o)).length
  return `<div class="section-head"><div><h2>${esc(title)}</h2><p>${text}</p></div>
      <div class="actions">${editable() ? `<button class="btn" data-action="ok-kinds">Objekte zuordnen</button>` : ''}</div></div>
    <div class="ok-bar"><label class="field inline"><span>Objekt</span><select data-change="ok-obj">${options([['', `Alle ${list.length} Objekte (${KINDS[kind]})`], ...list.map((o) => [o.id, o.name])], pick)}</select></label>
      <span class="muted">${unset ? `${unset} Objekte ohne Zuordnung zählen als Unterhaltsreinigung.` : ''}${objectsOfKind(app.data.objects || [], other).length ? '' : ` Noch kein Objekt in der ${KINDS[other]}.`}</span></div>
    ${shown.length ? body(shown) : `<p class="empty">${empty || `Noch kein Objekt in der ${KINDS[kind]}. Mit „Objekte zuordnen“ festlegen, welche Objekte dazugehören.`}</p>`}`
}

// ---------------------------------------------------------------- Ansprechpartner

function kontakteView() {
  const fak = sees('fakturierung') ? app.data.fakturierung : null
  return page('unterhalt', {
    title: 'Ansprechpartner',
    text: 'Wer ist beim Kunden für das Objekt zuständig: Hausverwaltung, Hausmeister, Empfang. Mit Telefon und E-Mail.',
    body: (list) =>
      `<div class="ok-cards">${list
        .map((o) => {
          const people = contactsOf(o)
          const cust = fak ? customerForObject(fak, o.id) : null
          const custPeople = (cust?.contacts || []).filter((p) => p.name || p.email || p.phone)
          return `<article class="ok-card"><header><h3>${esc(o.name)}</h3>${editable() ? `<button class="btn small" data-action="ok-contacts" data-id="${esc(o.id)}">${people.length ? 'Bearbeiten' : `${ICON.plus} Eintragen`}</button>` : ''}</header>
            ${people.length ? `<ul class="ok-people">${people.map((p) => `<li><strong>${esc(p.name)}</strong>${p.role ? ` <span class="muted">· ${esc(p.role)}</span>` : ''}<br>${p.phone ? `<a href="tel:${esc(p.phone.replace(/[^\d+]/g, ''))}">${esc(p.phone)}</a>` : ''}${p.phone && p.email ? ' · ' : ''}${p.email ? `<a href="mailto:${esc(p.email)}">${esc(p.email)}</a>` : ''}${p.note ? `<br><span class="muted">${esc(p.note)}</span>` : ''}</li>`).join('')}</ul>` : '<p class="muted">Noch niemand eingetragen.</p>'}
            ${custPeople.length ? `<p class="muted ok-cust">Aus der Fakturierung (${esc(cust.name || '')}): ${custPeople.map((p) => esc([p.name, p.role].filter(Boolean).join(', '))).join(' · ')}</p>` : ''}</article>`
        })
        .join('')}</div>`,
  })
}

function contactsModal(c, m) {
  const o = objOf(m.id)
  if (!o) return null
  m.draft ||= contactsOf(o).map((p) => ({ ...p }))
  if (!m.draft.length) m.draft.push({ id: '', name: '', role: '', phone: '', email: '', note: '' })
  const row = (p, i) => `<fieldset class="ok-person"><legend>Ansprechpartner ${i + 1}</legend><div class="form-grid">
      <label class="field"><span>Name</span><input type="text" id="okp-name-${i}" value="${esc(p.name)}" maxlength="80"></label>
      <label class="field"><span>Aufgabe</span><input type="text" id="okp-role-${i}" value="${esc(p.role)}" list="okp-roles" maxlength="60" placeholder="z. B. Hausverwaltung"></label>
      <label class="field"><span>Telefon</span><input type="tel" id="okp-phone-${i}" value="${esc(p.phone)}" maxlength="40"></label>
      <label class="field"><span>E-Mail</span><input type="email" id="okp-email-${i}" value="${esc(p.email)}" maxlength="120"></label>
      <label class="field wide"><span>Hinweis</span><input type="text" id="okp-note-${i}" value="${esc(p.note)}" maxlength="200" placeholder="z. B. erreichbar Mo–Fr bis 16 Uhr"></label>
    </div><button type="button" class="btn small ghost" data-action="ok-contact-del" data-i="${i}">Entfernen</button></fieldset>`
  return modalFrame({
    title: `Ansprechpartner · ${o.name}`,
    body: `${m.draft.map(row).join('')}<datalist id="okp-roles">${CONTACT_ROLES.map((r) => `<option value="${esc(r)}">`).join('')}</datalist>
      <p><button type="button" class="btn small" data-action="ok-contact-add">${ICON.plus} Weitere Person</button></p>`,
    foot: `<div class="actions"></div><div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="ok-contacts-save">Speichern</button></div>`,
  })
}
registerModal('ok-contacts', contactsModal, { module: 'planung' })

function readContacts(m) {
  if (!document.getElementById('okp-name-0')) return m.draft
  m.draft = m.draft.map((p, i) => ({ ...p, name: val(`okp-name-${i}`).trim(), role: val(`okp-role-${i}`).trim(), phone: val(`okp-phone-${i}`).trim(), email: val(`okp-email-${i}`).trim(), note: val(`okp-note-${i}`).trim() }))
  return m.draft
}

// ---------------------------------------------------------------- Zutrittssysteme

function zutrittView() {
  const book = app.data.schluessel?.keys || []
  return page('unterhalt', {
    title: 'Zutrittssysteme',
    text: 'Wie kommt das Personal ins Objekt: Schlüssel, Chip, Karte, Codeschloss, Alarmanlage. Codes und Passwörter stehen hier nie, nur wer sie hat.',
    body: (list) =>
      `<div class="table-wrap"><table class="data ok-access"><thead><tr><th>Objekt</th><th>Zutritt</th><th>Schlüssel im Schlüsselbuch</th><th>Hinweis</th><th></th></tr></thead><tbody>${list
        .map((o) => {
          const a = accessOf(o, book)
          return `<tr><td><strong>${esc(o.name)}</strong></td><td>${a.systems.length ? a.systems.map((s) => `<span class="tag">${esc(ACCESS_KINDS[s])}</span>`).join(' ') : '<span class="muted">nicht eingetragen</span>'}</td>
            <td>${a.keys.total ? `${a.keys.total} · ${a.keys.staff} beim Personal, ${a.keys.office} im Büro` : '<span class="muted">–</span>'}${a.keys.total && sees('schluessel') ? `<br><button class="link-btn" data-action="view" data-view="schluessel">Schlüsselbuch öffnen</button>` : ''}</td>
            <td>${a.note ? esc(a.note) : '<span class="muted">–</span>'}</td><td>${editable() ? `<button class="btn small" data-action="ok-access" data-id="${esc(o.id)}">Bearbeiten</button>` : ''}</td></tr>`
        })
        .join('')}</tbody></table></div>`,
  })
}

function accessModal(c, m) {
  const o = objOf(m.id)
  if (!o) return null
  const a = accessOf(o, app.data.schluessel?.keys || [])
  const own = o.access?.systems || []
  return modalFrame({
    title: `Zutrittssysteme · ${o.name}`,
    body: `<p class="note">Bitte keine Codes, PINs oder Passwörter eintragen: Diese Angaben sehen alle in der Planung und das Personal am Handy. Schreib stattdessen, wer den Code hat.</p>
      <div class="ok-checks">${Object.entries(ACCESS_KINDS).map(([id, label]) => `<label class="check"><input type="checkbox" name="ok-sys" value="${id}" ${own.includes(id) ? 'checked' : ''}><span>${esc(label)}</span></label>`).join('')}</div>
      ${a.keys.total ? `<p class="muted">Im Schlüsselbuch: ${a.keys.total} Schlüssel bzw. Chips (zählen automatisch mit).</p>` : ''}
      <label class="field wide"><span>Hinweis zum Zutritt</span><textarea id="ok-access-note" rows="3" maxlength="600" placeholder="z. B. Schlüsseltresor links neben dem Lieferanteneingang, Code hat die Objektleitung. Alarmanlage: Einschulung durch die Hausverwaltung.">${esc(o.access?.note || '')}</textarea></label>`,
    foot: `<div class="actions"></div><div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="ok-access-save" data-id="${esc(o.id)}">Speichern</button></div>`,
  })
}
registerModal('ok-access', accessModal, { module: 'planung' })

// ---------------------------------------------------------------- Leistungsinhalt

function leistungView() {
  return page('unterhalt', {
    title: 'Leistungsinhalt',
    text: 'Was in jedem Objekt gereinigt wird: die Leistungen mit ihren Punkten (Checkliste am Handy).',
    body: (list) =>
      `<div class="ok-cards">${list
        .map((o) => {
          const tasks = tasksOfObject(app.data.tasks || [], o.id)
          return `<article class="ok-card"><header><h3>${esc(o.name)}</h3>${editable() ? `<button class="btn small" data-action="task-edit" data-id="new" data-obj="${esc(o.id)}">${ICON.plus} Leistung</button>` : ''}</header>
            ${tasks.length ? tasks.map((t) => `<div class="ok-task"><div class="ok-task-head"><strong>${esc(t.label)}</strong>${t.category === 'sonder' ? ' <span class="tag special">Sonderleistung</span>' : ''}${editable() ? ` <button class="link-btn" data-action="task-edit" data-id="${esc(t.id)}">ändern</button>` : ''}</div>
              ${(t.checklist || []).length ? `<ul class="ok-points">${t.checklist.map((x) => `<li>${esc(x.text)}${x.photo ? ' <span class="muted">(Foto)</span>' : ''}${x.weekly ? ' <span class="muted">(1× pro Woche)</span>' : ''}</li>`).join('')}</ul>` : '<p class="muted">Noch keine Punkte. Unter „ändern“ → Checkliste eintragen.</p>'}</div>`).join('') : '<p class="muted">Noch keine Leistung.</p>'}
            ${o.instructions ? `<p class="ok-instr"><strong>Anweisung fürs Personal:</strong> ${esc(o.instructions)}</p>` : ''}</article>`
        })
        .join('')}</div>`,
  })
}

// ---------------------------------------------------------------- Intervalle

const CLASS_LABEL = { täglich: 'täglich (5 Tage und mehr)', wöchentlich: 'wöchentlich', '14-tägig': '14-tägig', monatlich: 'monatlich', seltener: 'seltener', einmalig: 'einmalig' }

function intervalTable(o, { extra = '' } = {}) {
  const tasks = tasksOfObject(app.data.tasks || [], o.id)
  const load = objectLoad(app.data.tasks || [], o.id)
  const emp = (id) => (app.data.employees || []).find((e) => e.id === id)?.name || ''
  const rows = tasks
    .map((t) => `<tr><td><strong>${esc(t.label)}</strong></td><td><span class="tag">${esc(CLASS_LABEL[rhythmClass(t)] || '')}</span><br><span class="muted">${esc(rhythmText(t))}</span></td><td>${esc(t.start || '')}–${esc(t.end || '')}${(t.staff || 1) > 1 ? `<br><span class="muted">${t.staff} Personen</span>` : ''}</td><td class="num">${rhythmClass(t) === 'einmalig' ? '–' : hrs(hoursPerMonth(t))}</td><td>${(t.regulars || []).map(emp).filter(Boolean).map(esc).join(', ') || '<span class="muted">offen</span>'}</td></tr>`)
    .join('')
  return `<article class="ok-card ok-wide"><header><h3>${esc(o.name)}</h3><span class="muted">${load.tasks} ${load.tasks === 1 ? 'Leistung' : 'Leistungen'} · ${hrs(load.hours)} im Monat${o.budgetHoursMonth ? ` (Budget ${o.budgetHoursMonth} h)` : ''}</span>${editable() ? `<button class="btn small" data-action="op-goto" data-obj="${esc(o.id)}">Planen</button>` : ''}</header>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Leistung</th><th>Intervall</th><th>Zeit</th><th class="num">h/Monat</th><th>Feste Person</th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="muted">Noch keine Leistung.</p>'}${extra}</article>`
}

function urIntervallView() {
  return page('unterhalt', {
    title: 'Durchführungsintervall',
    text: 'Wie oft und wann jede Leistung gemacht wird, mit Stunden im Monat und fester Person.',
    body: (list) => list.map((o) => intervalTable(o)).join(''),
  })
}

function lbIntervallView() {
  const today = todayISO()
  const anl = sees('anlagen') ? anlagenRows({ doc: app.data.anlagen, objects: app.data.objects || [], today }) : []
  return page('liegenschaft', {
    title: 'Leistungsintervall',
    text: 'Was in der Liegenschaft wie oft gemacht wird: Leistungen, Prüffristen der Anlagen, Müll und Winterdienst.',
    body: (list) =>
      list
        .map((o) => {
          const items = anl.filter((r) => r.item.objectId === o.id && r.item.active !== false)
          const waste = wasteSummary(o, today, new Map())
          const winter = o.winter?.enabled || o.winter?.active ? 'Winterdienst: ja' : ''
          const extra = `${items.length ? `<h4>Anlagen und Prüffristen</h4><ul class="ok-points">${items.map((r) => `<li>${esc(r.type?.name || '')}${r.item.label ? ` · ${esc(r.item.label)}` : ''}: nächste Prüfung ${r.next ? esc(formatDate(r.next, { year: true })) : 'offen'}${r.state && r.state !== 'ok' ? ` <span class="pill ${r.state === 'faellig' ? 'warning' : 'error'}">${esc(r.state === 'faellig' ? 'fällig' : r.state === 'ueberfaellig' ? 'überfällig' : r.state)}</span>` : ''}</li>`).join('')}</ul>` : ''}
            ${waste || winter ? `<h4>Müll und Winterdienst</h4><p>${esc([waste, winter].filter(Boolean).join(' · '))}</p>` : ''}`
          return intervalTable(o, { extra })
        })
        .join(''),
  })
}

// ---------------------------------------------------------------- Objekte zuordnen

function kindsModal(c, m) {
  const objects = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  m.draft ||= Object.fromEntries(objects.map((o) => [o.id, { unterhalt: hasKind(o, 'unterhalt'), liegenschaft: hasKind(o, 'liegenschaft') }]))
  return modalFrame({
    title: 'Objekte zuordnen',
    wide: true,
    body: `<p class="note">Je Objekt ankreuzen, was ihr dort macht. Ein Objekt kann beides sein.</p>
      <div class="table-wrap"><table class="data ok-kinds"><thead><tr><th>Objekt</th><th>${esc(KINDS.unterhalt)}</th><th>${esc(KINDS.liegenschaft)}</th></tr></thead><tbody>${objects
        .map((o) => `<tr><td>${esc(o.name)}</td>${['unterhalt', 'liegenschaft'].map((k) => `<td><label class="check"><input type="checkbox" name="ok-kind" data-obj="${esc(o.id)}" value="${k}" ${m.draft[o.id]?.[k] ? 'checked' : ''} aria-label="${esc(o.name)}: ${esc(KINDS[k])}"><span></span></label></td>`).join('')}</tr>`)
        .join('')}</tbody></table></div>`,
    foot: `<div class="actions"></div><div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="ok-kinds-save">Speichern</button></div>`,
  })
}
registerModal('ok-kinds', kindsModal, { module: 'planung' })

// ---------------------------------------------------------------- Ansichten

const ICONS = {
  kontakte: '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.8-3.2 3-5 5.5-5s4.7 1.8 5.5 5"/><path d="M16 6.5h5M16 10h5M17.5 13.5h3.5"/>',
  zutritt: '<circle cx="8" cy="12" r="3.5"/><path d="M11.5 12H21M18 12v3M15 12v2"/>',
  leistung: '<path d="M6 4.5h12v15H6z"/><path d="m9 9 1.5 1.5L13 8M9 14.5h6"/>',
  intervall: '<rect x="4" y="5.5" width="16" height="14" rx="1.5"/><path d="M4 9.5h16M8 3.5v4M16 3.5v4M8 13h2M12 13h2M8 16h2"/>',
}
const base = { group: 'stamm', section: 'objekte', module: 'planung', noWeek: true }
registerView({ ...base, id: 'ur-kontakte', order: 70, label: 'Ansprechpartner', icon: ICONS.kontakte, text: 'Wer beim Kunden zuständig ist, mit Telefon und E-Mail', render: kontakteView })
registerView({ ...base, id: 'ur-zutritt', order: 71, label: 'Zutrittssysteme', icon: ICONS.zutritt, text: 'Schlüssel, Chip, Karte, Alarmanlage je Objekt (ohne Codes)', render: zutrittView })
registerView({ ...base, id: 'ur-leistung', order: 72, label: 'Leistungsinhalt', icon: ICONS.leistung, text: 'Was in jedem Objekt gereinigt wird, mit Checkliste', render: leistungView })
registerView({ ...base, id: 'ur-intervall', order: 73, label: 'Durchführungsintervall', icon: ICONS.intervall, text: 'Wie oft und wann, Stunden im Monat, feste Person', render: urIntervallView })
registerView({ ...base, id: 'lb-intervall', order: 74, label: 'Leistungsintervall', icon: ICONS.intervall, text: 'Liegenschaft: Leistungen, Prüffristen, Müll, Winterdienst', render: lbIntervallView })

// ---------------------------------------------------------------- Aktionen

registerActions({
  'ok-obj': (el) => {
    app.ui.okObj = el.value
    renderNow()
  },
})

registerActions(
  {
    'ok-contacts': (el) => openModal({ type: 'ok-contacts', id: el.dataset.id }),
    'ok-contact-add': () => {
      const m = app.ui.modal
      readContacts(m).push({ id: '', name: '', role: '', phone: '', email: '', note: '' })
      renderModal()
    },
    'ok-contact-del': (el) => {
      const m = app.ui.modal
      m.draft = readContacts(m).filter((_, i) => i !== Number(el.dataset.i))
      renderModal()
    },
    'ok-contacts-save': () => {
      const m = app.ui.modal
      if (m?.type !== 'ok-contacts') return
      const list = readContacts(m).filter((p) => p.name || p.phone || p.email || p.role || p.note)
      const problem = contactsProblem(list) || secretProblem(list.map((p) => p.note).join(' '))
      if (problem) return toast(problem)
      const o = objOf(m.id)
      app.data.objects = app.data.objects.map((x) => (x.id === o.id ? withContacts(x, list, () => uid('p')) : x))
      persist()
      closeModal()
      renderNow()
      toast(`Ansprechpartner für ${o.name} gespeichert.`)
    },
    'ok-access': (el) => openModal({ type: 'ok-access', id: el.dataset.id }),
    'ok-access-save': (el) => {
      const note = val('ok-access-note').trim()
      const problem = secretProblem(note)
      if (problem) return toast(problem)
      const systems = [...document.querySelectorAll('input[name="ok-sys"]:checked')].map((x) => x.value)
      app.data.objects = app.data.objects.map((x) => (x.id === el.dataset.id ? withAccess(x, { systems, note }) : x))
      persist()
      closeModal()
      renderNow()
      toast('Zutrittssysteme gespeichert.')
    },
    'ok-kinds': () => openModal({ type: 'ok-kinds' }),
    'ok-kinds-save': () => {
      const picks = {}
      for (const x of document.querySelectorAll('input[name="ok-kind"]')) {
        picks[x.dataset.obj] ||= []
        if (x.checked) picks[x.dataset.obj].push(x.value)
      }
      app.data.objects = app.data.objects.map((o) => (picks[o.id] ? { ...o, kinds: picks[o.id].length ? picks[o.id] : ['unterhalt'] } : o))
      persist()
      closeModal()
      renderNow()
      toast('Zuordnung gespeichert.')
    },
  },
  { edit: ['verwaltung', 'planung'] },
)
