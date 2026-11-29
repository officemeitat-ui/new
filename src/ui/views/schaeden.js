// Schadensfälle (Objektservice → Schadensfälle, Kürzel sch-): Liste mit Auswertung des Jahres, Schadensfall erfassen und
// bearbeiten (Hergang, Ursache, Beteiligte, Fotos und Belege, Versicherungsfall, Kosten, Maßnahme), nächste Schritte,
// Schadensmeldung als PDF bzw. per E-Mail an die Versicherung. Offene Meldungen stehen in „Zu erledigen“. Rechenkern:
// core/schaeden.js, PDF: export/schaden-pdf.js, Dateien: ui/files.js. Gespeichert in schaeden/schaeden.json.

import { todayISO } from '../../core/dates.js'
import { amountOf, CAUSES, caseProblem, COST_KINDS, filterCases, nextNo, nextSteps, STATUS, suggestStatus, totals, withHistory, yearStats } from '../../core/schaeden.js'
import { damageDocument, damagePdfName } from '../../export/schaden-pdf.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { openCompose } from '../mailer.js'
import { fileBlob, openFile, removeFile, safeName, storeFile } from '../files.js'
import { registerTodo } from '../modals/todo.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, euro, ICON, modalFrame, options, uid, val } from '../shared.js'
import { fotoKiBlock, registerFotoKi } from '../foto-ki.js'

// KI-Befund zum letzten Foto: in den Hergang übernehmen
registerFotoKi('sch', {
  photos: (m) => [(m.draft?.photos || []).at(-1)],
  area: (m) => m.draft?.title || 'Schaden',
  apply: (m, text) => {
    readDraft(m)
    m.draft.description = [m.draft.description, text].filter(Boolean).join('\n')
  },
})

const MODULE = 'schaeden'
const D = () => {
  const d = (app.data.schaeden ||= { schema: 1, cases: [], settings: {} })
  d.cases ||= []
  d.settings ||= {}
  return d
}
const editable = () => canEdit(MODULE) && !app.readOnly
const by = () => app.user?.name || 'Browser'
const objOf = (id) => (app.data.objects || []).find((o) => o.id === id)
const caseOf = (id) => D().cases.find((c) => c.id === id)
const de = (iso) => (iso ? iso.split('-').reverse().join('.') : '')
const num = (v) => String(v ?? '').replace('.', ',')
const NO_EDIT = 'Ändern nur mit Recht auf die Schadensfälle.'
const STATUS_PILL = { gemeldet: 'warning', pruefung: 'warning', versicherung: 'warning', reguliert: 'ok', abgelehnt: 'error', abgeschlossen: 'ok' }

function listView() {
  const today = todayISO()
  const year = app.ui.schYear || today.slice(0, 4)
  const status = app.ui.schStatus || 'offen'
  const list = filterCases(D().cases, { status, year: status === 'offen' ? '' : year })
  const st = yearStats(D().cases, year)
  const tile = (label, value, cls = '') => `<div class="stat ${cls}"><div class="label">${label}</div><div class="value">${value}</div></div>`
  const rows = list
    .map((c) => {
      const t = totals(c)
      const steps = nextSteps(c, { today, settings: D().settings })
      return `<tr class="clickable" data-action="sch-open" data-id="${esc(c.id)}"><td><strong>${esc(c.no)} · ${esc(c.title)}</strong><br><span class="muted">${esc(objOf(c.objectId)?.name || 'ohne Objekt')} · ${esc(de(c.date))} · ${esc(CAUSES[c.cause] || '')}</span>${steps.length ? `<br><span class="${steps[0].level === 'rot' ? 'warn-text' : 'muted'}">${esc(steps[0].text)}</span>` : ''}</td>
        <td><span class="pill ${STATUS_PILL[c.status] || ''}">${esc(STATUS[c.status] || c.status)}</span></td><td class="num">${t.costs ? euro(t.costs) : t.estimate ? `ca. ${euro(t.estimate)}` : '–'}${t.paid ? `<br><span class="muted">Versicherung ${euro(t.paid)}</span>` : ''}</td></tr>`
    })
    .join('')
  const years = [0, 1, 2].map((d) => String(Number(today.slice(0, 4)) - d))
  return `<div class="section-head"><div><h2>Schadensfälle</h2><p>Schäden beim Kunden erfassen und bis zum Abschluss begleiten: Hergang, Fotos, Versicherungsfall, Kosten, Maßnahme gegen Wiederholung, Schadensmeldung als PDF.</p></div>
      <div class="actions">${editable() ? `<button class="btn primary" data-action="sch-open">${ICON.plus} Schaden erfassen</button>` : ''}</div></div>
    <div class="impact-stats tc-stats">${tile(`Fälle ${esc(year)}`, String(st.count))}${tile('davon offen', String(st.open), st.open ? 'warn' : '')}${tile('Kosten', euro(st.costs))}${tile('eigener Anteil', euro(st.own), st.own ? 'warn' : '')}</div>
    ${st.byCause.length ? `<p class="muted">Nach Ursache: ${st.byCause.map((x) => `${esc(x.label)} ${x.count}× (${euro(x.own)})`).join(' · ')}</p>` : ''}
    <div class="filters" role="group" aria-label="Filter">${[['offen', 'Offen'], ['alle', 'Alle'], ['abgeschlossen', 'Abgeschlossen']].map(([id, label]) => `<button class="filter" data-action="sch-status" data-v="${id}" aria-pressed="${status === id}">${label}</button>`).join('')}
      <label class="field inline"><span>Jahr</span><select id="sch-year" data-change="sch-year">${options(years.map((y) => [y, y]), year)}</select></label></div>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Schaden</th><th>Stand</th><th class="num">Kosten</th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="empty">${status === 'offen' ? 'Kein offener Schadensfall.' : 'Keine Schadensfälle.'}</p>`}`
}

registerView({
  id: 'schaeden',
  order: 94,
  label: 'Schadensfälle',
  group: 'service',
  section: 'objekte',
  module: MODULE,
  noWeek: true,
  icon: '<path d="M12 3.5 3 20h18z"/><path d="M12 10v4.5"/><circle cx="12" cy="17.2" r=".7"/>',
  text: 'Schäden beim Kunden mit Versicherungsfall und Kosten',
  render: listView,
})

// ---------------------------------------------------------------- Dialog

function editModal(c, m) {
  const today = todayISO()
  const s = D().settings.insurer || {}
  m.draft ||= m.id ? structuredClone(caseOf(m.id)) : { id: uid('sch'), no: '', objectId: '', date: today, title: '', description: '', cause: '', employeeIds: [], estimate: '', photos: [], docs: [], status: 'gemeldet', insurance: { insurer: s.name || '', policyNo: s.policyNo || '', claimNo: '', reportedAt: '', deductible: s.deductible ?? '', paid: '', paidAt: '' }, costs: [], customerInformedAt: '', measure: '', history: [] }
  const d = m.draft
  const ed = editable()
  const dis = ed ? '' : 'disabled'
  const ins = d.insurance || {}
  const objects = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const emps = (app.data.employees || []).filter((e) => !e.exitDate).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const steps = m.id ? nextSteps(d, { today, settings: D().settings }) : []
  const t = totals(d)
  const files = (list, kind) => (list || []).map((f, i) => `<span class="pill"><button type="button" class="link-btn" data-action="sch-file-open" data-kind="${kind}" data-i="${i}">${kind === 'photos' ? ICON.camera : ICON.download} ${esc(f.name)}</button>${ed ? ` <button type="button" class="btn small ghost" data-action="sch-file-del" data-kind="${kind}" data-i="${i}" aria-label="${esc(f.name)} entfernen">${ICON.close}</button>` : ''}</span>`).join(' ')
  const costRows = (d.costs || []).map((x, i) => `<tr><td>${esc(de(x.date))}</td><td>${esc(COST_KINDS[x.kind] || '')}</td><td>${esc(x.text || '')}</td><td class="num">${euro(amountOf(x.amount))}</td><td>${ed ? `<button type="button" class="btn small ghost" data-action="sch-cost-del" data-i="${i}" aria-label="Kosten entfernen">${ICON.close}</button>` : ''}</td></tr>`).join('')
  const ask = app.ui.confirm === `sch-del:${d.id}`
  return modalFrame({
    title: m.id ? `${d.no} · ${d.title}` : 'Schaden erfassen',
    wide: true,
    body: `${steps.length ? `<div class="banner ${steps.some((x) => x.level === 'rot') ? 'error-banner' : 'warn-banner'}"><ul class="sch-steps">${steps.map((x) => `<li>${esc(x.text)}</li>`).join('')}</ul></div>` : ''}
      <div class="form-grid">
        <label class="field"><span>Tag des Schadens</span><input type="date" id="sch-date" value="${esc(d.date)}" ${dis}></label>
        <label class="field wide"><span>Objekt</span><select id="sch-obj" ${dis}>${options([['', '– Objekt –'], ...objects.map((o) => [o.id, o.name])], d.objectId)}</select></label>
        <label class="field wide"><span>Was wurde beschädigt?</span><input type="text" id="sch-title" maxlength="120" value="${esc(d.title)}" placeholder="z. B. Parkettboden verfärbt, Glastür gesprungen" ${dis}></label>
        <label class="field"><span>Ursache</span><select id="sch-cause" ${dis}>${options([['', '– Ursache –'], ...Object.entries(CAUSES)], d.cause)}</select></label>
        <label class="field"><span>Geschätzte Höhe (€)</span><input type="text" inputmode="decimal" id="sch-est" value="${esc(num(d.estimate))}" ${dis}></label>
        <label class="field"><span>Stand</span><select id="sch-status" ${dis}>${options(Object.entries(STATUS), d.status)}</select></label>
        <label class="field wide"><span>Hergang</span><textarea id="sch-desc" rows="3" maxlength="3000" ${dis}>${esc(d.description)}</textarea></label>
        <label class="field"><span>Kunde schriftlich informiert am</span><input type="date" id="sch-informed" value="${esc(d.customerInformedAt || '')}" ${dis}></label>
      </div>
      <details ${(d.employeeIds || []).length ? 'open' : ''}><summary>Beteiligte Personen (${(d.employeeIds || []).length})</summary><ul class="fvt-picks">${emps.map((e) => `<li><label class="check"><input type="checkbox" name="sch-emp" value="${esc(e.id)}" ${(d.employeeIds || []).includes(e.id) ? 'checked' : ''} ${dis}><span>${esc(e.name)}</span></label></li>`).join('')}</ul></details>
      <h3>Fotos und Belege</h3>
      <div class="filters">${files(d.photos, 'photos')} ${files(d.docs, 'docs')}${ed ? `<label class="btn small">${ICON.camera} Foto<input type="file" accept="image/*" capture="environment" data-change="sch-file" data-kind="photos" hidden></label><label class="btn small">${ICON.plus} Beleg (PDF)<input type="file" accept=".pdf,image/*" data-change="sch-file" data-kind="docs" hidden></label>` : ''}</div>
      ${ed && (d.photos || []).length ? fotoKiBlock('sch', { label: 'Schaden auf dem Foto mit KI beschreiben' }) : ''}
      <h3>Versicherung</h3>
      <div class="form-grid">
        <label class="field"><span>Versicherer</span><input type="text" id="sch-ins-name" value="${esc(ins.insurer || '')}" ${dis}></label>
        <label class="field"><span>Polizze</span><input type="text" id="sch-ins-pol" value="${esc(ins.policyNo || '')}" ${dis}></label>
        <label class="field"><span>Schadennummer</span><input type="text" id="sch-ins-claim" value="${esc(ins.claimNo || '')}" ${dis}></label>
        <label class="field"><span>Gemeldet am</span><input type="date" id="sch-ins-rep" value="${esc(ins.reportedAt || '')}" ${dis}></label>
        <label class="field"><span>Selbstbehalt (€)</span><input type="text" inputmode="decimal" id="sch-ins-ded" value="${esc(num(ins.deductible))}" ${dis}></label>
        <label class="field"><span>Zahlung Versicherung (€)</span><input type="text" inputmode="decimal" id="sch-ins-paid" value="${esc(num(ins.paid))}" ${dis}></label>
        <label class="field"><span>Zahlung am</span><input type="date" id="sch-ins-paidat" value="${esc(ins.paidAt || '')}" ${dis}></label>
      </div>
      <h3>Kosten</h3>
      ${costRows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Datum</th><th>Art</th><th>Text</th><th class="num">Betrag</th><th></th></tr></thead><tbody>${costRows}</tbody></table></div>` : '<p class="muted">Noch keine Kosten.</p>'}
      ${ed ? `<div class="form-grid sch-cost"><label class="field"><span>Art</span><select id="sch-c-kind">${options(Object.entries(COST_KINDS), 'reparatur')}</select></label><label class="field wide"><span>Text</span><input type="text" id="sch-c-text" maxlength="120"></label><label class="field"><span>Betrag (€)</span><input type="text" inputmode="decimal" id="sch-c-amt"></label><label class="field"><span>Datum</span><input type="date" id="sch-c-date" value="${esc(today)}"></label><div class="actions"><button type="button" class="btn small" data-action="sch-cost-add">${ICON.plus} Kosten</button></div></div>` : ''}
      <p class="muted">Kosten ${euro(t.costs)} · Versicherung ${euro(t.paid)} · eigener Anteil ${euro(t.own)}</p>
      <div class="form-grid"><label class="field wide"><span>Maßnahme gegen Wiederholung</span><textarea id="sch-measure" rows="2" maxlength="1000" placeholder="z. B. Einschulung Reinigungsmittel auf Naturstein, Gerät zur Prüfung" ${dis}>${esc(d.measure || '')}</textarea></label></div>
      ${(d.history || []).length ? `<details><summary>Verlauf</summary><ul class="muted">${d.history.slice(-12).reverse().map((h) => `<li>${esc(de(String(h.at).slice(0, 10)))} ${esc(h.by || '')}: ${esc(h.text)}</li>`).join('')}</ul></details>` : ''}`,
    foot: `<div class="actions">${ed && m.id ? `<button class="btn danger" data-action="sch-del" data-id="${esc(d.id)}">${ask ? 'Wirklich löschen?' : 'Löschen'}</button>` : ''}</div>
      <div class="actions">${m.id ? `<button class="btn" data-action="sch-pdf">${ICON.download} Schadensmeldung</button><button class="btn" data-action="sch-mail">E-Mail an Versicherung</button>` : ''}${ed ? '<button class="btn primary" data-action="sch-save">Speichern</button>' : '<button class="btn" data-action="close-modal">Schließen</button>'}</div>`,
  })
}
registerModal('sch-edit', editModal, { module: MODULE })

function readDraft(m) {
  const d = m.draft
  if (!document.getElementById('sch-title')) return d
  Object.assign(d, {
    date: val('sch-date'),
    objectId: val('sch-obj'),
    title: val('sch-title').trim(),
    cause: val('sch-cause'),
    estimate: val('sch-est').trim() ? amountOf(val('sch-est')) : '',
    status: val('sch-status'),
    description: val('sch-desc').trim(),
    customerInformedAt: val('sch-informed'),
    employeeIds: [...document.querySelectorAll('input[name="sch-emp"]:checked')].map((x) => x.value),
    measure: val('sch-measure').trim(),
    insurance: { insurer: val('sch-ins-name').trim(), policyNo: val('sch-ins-pol').trim(), claimNo: val('sch-ins-claim').trim(), reportedAt: val('sch-ins-rep'), deductible: val('sch-ins-ded').trim() ? amountOf(val('sch-ins-ded')) : '', paid: val('sch-ins-paid').trim() ? amountOf(val('sch-ins-paid')) : '', paidAt: val('sch-ins-paidat') },
  })
  return d
}

async function pdfOf(c) {
  const o = objOf(c.objectId) || {}
  const sender = app.data.fakturierung?.settings?.sender || {}
  const photos = []
  for (const p of (c.photos || []).slice(0, 8)) {
    const blob = await fileBlob(p)
    if (blob) photos.push(await new Promise((r) => { const fr = new FileReader(); fr.onload = () => r(fr.result); fr.readAsDataURL(blob) }))
  }
  return pdfBlob(damageDocument({ c, object: { name: o.name, address: o.address }, company: { name: sender.name || app.config.brand?.name || '', address: sender.address || '' }, photos, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) }))
}

// ---------------------------------------------------------------- Zu erledigen

registerTodo({
  id: 'schaeden',
  module: MODULE,
  title: 'Schadensfälle',
  compute: (today) => D().cases.flatMap((c) => nextSteps(c, { today, settings: D().settings }).filter((s) => s.level === 'rot').map((s) => ({ id: `sch:${c.id}:${s.kind}`, c, s }))),
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag error">!</span><div class="todo-text"><strong>${esc(x.c.no)} · ${esc(x.c.title)}</strong><br><span class="muted">${esc(x.s.text)}</span></div><button class="btn small primary" data-action="sch-open" data-id="${esc(x.c.id)}">Öffnen</button></div>`).join(''),
})

// ---------------------------------------------------------------- Aktionen

registerActions({
  'sch-status': (el) => {
    app.ui.schStatus = el.dataset.v
    renderNow()
  },
  'sch-year': () => {
    app.ui.schYear = val('sch-year')
    renderNow()
  },
  'sch-open': (el) => {
    if (!el?.dataset?.id && !editable()) return toast(NO_EDIT)
    openModal({ type: 'sch-edit', id: el?.dataset?.id || '' })
  },
  'sch-file': async (el) => {
    const m = app.ui.modal
    const file = el.files?.[0]
    if (m?.type !== 'sch-edit' || !file || !editable()) return
    const d = readDraft(m)
    const kind = el.dataset.kind === 'docs' ? 'docs' : 'photos'
    const ext = (String(file.name).match(/\.(\w{2,5})$/)?.[1] || (kind === 'photos' ? 'jpg' : 'pdf')).toLowerCase()
    const meta = await storeFile(file, `schaeden/dateien/${(d.date || todayISO()).slice(0, 4)}/${d.id}-${kind}-${Date.now().toString(36)}-${safeName(file.name.replace(/\.\w+$/, ''))}.${ext}`, { image: kind === 'photos', maxMb: 20 })
    el.value = ''
    if (!meta) return
    d[kind] = [...(d[kind] || []), meta]
    renderModal()
  },
  'sch-file-open': (el) => openFile(app.ui.modal?.draft?.[el.dataset.kind]?.[Number(el.dataset.i)]),
  'sch-file-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit' || !editable()) return
    const d = readDraft(m)
    const list = [...(d[el.dataset.kind] || [])]
    const [gone] = list.splice(Number(el.dataset.i), 1)
    d[el.dataset.kind] = list
    if (gone && !caseOf(d.id)?.[el.dataset.kind]?.some((f) => f.path === gone.path)) removeFile(gone)
    renderModal()
  },
  'sch-cost-add': () => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit' || !editable()) return
    const d = readDraft(m)
    const amount = amountOf(val('sch-c-amt'))
    if (!(amount > 0)) return toast('Bitte einen Betrag angeben.')
    d.costs = [...(d.costs || []), { id: uid('k'), kind: val('sch-c-kind'), text: val('sch-c-text').trim(), amount, date: val('sch-c-date') || todayISO() }]
    renderModal()
  },
  'sch-cost-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit' || !editable()) return
    const d = readDraft(m)
    d.costs = (d.costs || []).filter((_, i) => i !== Number(el.dataset.i))
    renderModal()
  },
  'sch-save': () => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit' || !editable()) return toast(NO_EDIT)
    let d = readDraft(m)
    const problem = caseProblem(d, todayISO())
    if (problem) return toast(problem)
    const old = caseOf(d.id)
    if (!d.no) d.no = nextNo(D().cases, d.date.slice(0, 4))
    if (!old || old.status === d.status) d.status = suggestStatus(d)
    const changes = !old ? ['erfasst'] : [old.status !== d.status ? `Stand: ${STATUS[d.status]}` : '', !old.insurance?.reportedAt && d.insurance?.reportedAt ? 'an die Versicherung gemeldet' : '', amountOf(old.insurance?.paid) !== amountOf(d.insurance?.paid) ? `Zahlung Versicherung ${euro(amountOf(d.insurance?.paid))}` : '', (old.costs || []).length !== (d.costs || []).length ? 'Kosten geändert' : ''].filter(Boolean)
    d = withHistory(d, changes.join(', ') || 'geändert', { by: by() })
    d = { ...d, ...(old ? { createdAt: old.createdAt, createdBy: old.createdBy } : { createdAt: new Date().toISOString(), createdBy: by() }), updatedAt: new Date().toISOString(), updatedBy: by() }
    const list = D().cases
    const i = list.findIndex((x) => x.id === d.id)
    if (i >= 0) list[i] = d
    else list.push(d)
    // Vorgaben der Versicherung für den nächsten Fall merken
    if (d.insurance?.insurer && !D().settings.insurer?.name) D().settings.insurer = { name: d.insurance.insurer, policyNo: d.insurance.policyNo, deductible: d.insurance.deductible }
    persist()
    closeModal()
    toast(`Schadensfall ${d.no} gespeichert.`)
    renderNow()
  },
  'sch-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    if (!confirmStep(`sch-del:${el.dataset.id}`, renderModal)) return
    const c = caseOf(el.dataset.id)
    for (const f of [...(c?.photos || []), ...(c?.docs || [])]) removeFile(f)
    D().cases = D().cases.filter((x) => x.id !== el.dataset.id)
    persist()
    closeModal()
    toast('Schadensfall gelöscht.')
    renderNow()
  },
  'sch-pdf': async () => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit') return
    const d = readDraft(m)
    toast('PDF wird erstellt …')
    download(damagePdfName(d), await pdfOf(d))
  },
  'sch-mail': async () => {
    const m = app.ui.modal
    if (m?.type !== 'sch-edit') return
    const d = readDraft(m)
    const blob = await pdfOf(d)
    const ins = d.insurance || {}
    openCompose({ to: D().settings.insurer?.email || '', subject: `Schadensmeldung ${d.no}${ins.policyNo ? ` · Polizze ${ins.policyNo}` : ''}`, text: `Sehr geehrte Damen und Herren,\n\nwir melden einen Schaden vom ${de(d.date)} (${d.title}${objOf(d.objectId)?.name ? `, ${objOf(d.objectId).name}` : ''}). Die Schadensmeldung mit Hergang und Fotos liegt bei.\n\nMit freundlichen Grüßen\n${by()}`, files: [{ name: damagePdfName(d), blob, type: 'application/pdf' }], origin: `Schadensfall ${d.no}` })
  },
})
