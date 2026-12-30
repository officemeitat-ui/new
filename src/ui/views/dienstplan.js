// Dialog „Dienstplan-Assistent“ (Kopfleiste und Menü „⋯“ → Diese Woche): ein bis vier Wochen auf einmal planen, mit
// Vorgaben der Disposition (von Hand oder aus Text mit KI: „Anna hat Mittwoch frei, Bert nicht in Wals“) und einem
// Ziel. Erst eine Vorschau mit Bewertung vorher/nachher, offenen Einsätzen samt Grund, Änderungen je Person und
// Konflikten; übernommen wird mit „Übernehmen“ (Rückgängig wie bei „Woche planen“).
// Rechenkern core/dienstplan.js (Regeln der App, Arbeitszeitgesetz); die KI übersetzt nur Text in Vorgaben
// (ai/extract.js readDienstplanVorgaben, nur mit eingerichteter KI, ui/kix.js).

import { addDays, formatDate, formatHours, isoWeek, mondayOf, todayISO } from '../../core/dates.js'
import { cleanVorgabe, dienstplanErstellen, gruendeText, MAX_WOCHEN, VORGABE_ARTEN, vorgabeText, zeitraum, ZIELE, zusammenfassung } from '../../core/dienstplan.js'
import { addLog, app, canEdit, closeModal, computeRange, dataStamp, empName, ensureRange, openModal, persist, recordUndo, registerActions, registerModal, renderModal, renderNow, toast } from '../context.js'
import { kixBox, kixButton, kixConsent, kixFailed, kixSet, kixSetupHint } from '../kix.js'
import { esc, modalFrame, options, uid, val } from '../shared.js'

const editable = () => canEdit('planung')
const objName = (id) => app.data.objects.find((o) => o.id === id)?.name || 'Objekt (gelöscht)'
const names = { empName, objName }
const activeEmployees = () => app.data.employees.filter((e) => !e.inactive && (!e.exitDate || e.exitDate >= todayISO())).sort((a, b) => a.name.localeCompare(b.name, 'de'))
const objects = () => [...app.data.objects].sort((a, b) => a.name.localeCompare(b.name, 'de'))
const pct = (x) => `${Math.round(x * 100)} %`
const day = (d) => formatDate(d, { weekday: true })

function current(m) {
  return zeitraum(m.monday, m.wochen, { today: todayISO(), abHeute: m.abHeute })
}

/** Felder des Dialogs in den Zustand übernehmen (vor jedem Neuzeichnen, sonst wäre Getipptes weg). */
function readForm(m) {
  if (typeof document === 'undefined') return
  const get = (id) => document.getElementById(id)
  if (get('dp-text')) m.text = get('dp-text').value
  if (get('dp-art')) m.draft = { art: val('dp-art'), empId: val('dp-emp'), objectId: val('dp-obj'), from: val('dp-from'), to: val('dp-to'), hours: val('dp-hours') }
  if (get('dp-ab-heute')) m.abHeute = get('dp-ab-heute').checked
  if (get('dp-neu')) m.neuPlanen = get('dp-neu').checked
  if (get('dp-ziel')) m.ziel = val('dp-ziel')
}

/** Vorschau veraltet: andere Einstellungen oder Daten geändert. */
const settingsKey = (m) => JSON.stringify([m.monday, m.wochen, m.abHeute, m.neuPlanen, m.ziel, m.vorgaben])
const stale = (m) => !m.result || m.result.key !== settingsKey(m) || m.result.stamp !== dataStamp()

function vorgabenHtml(m) {
  const list = m.vorgaben.length
    ? `<ul class="dp-list">${m.vorgaben.map((v) => `<li><span class="pill ${VORGABE_ARTEN[v.art]?.hart ? 'warning' : 'info'}">${VORGABE_ARTEN[v.art]?.hart ? 'muss' : 'gern'}</span> ${esc(vorgabeText(v, names))}${v.quelle === 'ki' ? ' <span class="muted small">(KI)</span>' : ''}${editable() ? ` <button class="btn small ghost" data-action="dp-del" data-id="${esc(v.id)}" aria-label="Vorgabe entfernen">Entfernen</button>` : ''}</li>`).join('')}</ul>`
    : '<p class="muted">Noch keine Vorgaben: geplant wird nur mit den Regeln der App, den Stammkräften und den Wünschen.</p>'
  if (!editable()) return list
  const d = m.draft || {}
  const art = VORGABE_ARTEN[d.art] ? d.art : 'frei'
  const z = current(m)
  const form = `<div class="form-grid dp-form">
      <label class="field"><span>Person</span><select id="dp-emp">${options(activeEmployees().map((e) => [e.id, e.name]), d.empId || '', { empty: '–' })}</select></label>
      <label class="field"><span>Vorgabe</span><select id="dp-art" data-change="dp-draft">${options(Object.entries(VORGABE_ARTEN).map(([k, x]) => [k, x.label]), art)}</select></label>
      ${VORGABE_ARTEN[art].objekt ? `<label class="field"><span>Objekt</span><select id="dp-obj">${options(objects().map((o) => [o.id, o.name]), d.objectId || '', { empty: '–' })}</select></label>` : ''}
      ${VORGABE_ARTEN[art].zeitraum ? `<label class="field"><span>von (leer: ganzer Zeitraum)</span><input type="date" id="dp-from" value="${esc(d.from || '')}" min="${esc(z.from)}" max="${esc(z.to)}"></label><label class="field"><span>bis</span><input type="date" id="dp-to" value="${esc(d.to || '')}" min="${esc(z.from)}" max="${esc(z.to)}"></label>` : ''}
      ${VORGABE_ARTEN[art].stunden ? `<label class="field"><span>Stunden je Woche</span><input type="number" id="dp-hours" min="0" max="60" step="0.5" inputmode="decimal" value="${esc(d.hours || '')}"></label>` : ''}
    </div><div class="actions"><button class="btn" data-action="dp-add">Vorgabe hinzufügen</button></div>`
  const ki = kixButton(`<div class="dp-ki"><label class="field wide"><span>Was ist zu beachten? In eigenen Worten, die KI macht daraus Vorgaben</span><textarea id="dp-text" rows="3" maxlength="4000" placeholder="z. B. Anna hat Mittwoch bis Freitag frei, Bert nicht in der Halle Wals, Clara höchstens 20 Stunden, möglichst wenig Überstunden">${esc(m.text || '')}</textarea></label>
      <div class="actions"><button class="btn primary kix-btn" data-action="dp-ki">Mit KI planen</button><span class="muted small">Die KI liest nur diesen Text; Namen ordnet die App selbst zu. Danach rechnet die App gleich die Vorschau. Keine Krankheitsgründe eintragen.</span></div>${kixBox('dp')}</div>`)
  const setup = kixSetupHint(`<div class="dp-ki dp-ki-setup"><p><strong>Mit KI planen:</strong> Vorgaben einfach hinschreiben („Anna Mittwoch frei, Bert nicht in Wals“), die KI macht daraus Vorgaben. Dafür muss die KI einmal eingerichtet sein (Schlüssel von Anthropic, macht jemand mit Vollzugriff).</p>
      <div class="actions"><button class="btn" data-action="ai-settings">KI einrichten</button><span class="muted small">Ohne KI plant der Assistent genauso, nur die Vorgaben trägst du unten von Hand ein.</span></div></div>`)
  return `${ki}${setup}${list}<p class="muted small dp-hand">Vorgabe von Hand:</p>${form}`
}

function resultHtml(m) {
  const r = m.result
  if (!r) return ''
  const n = r.nachher
  const v = r.vorher
  const old = stale(m)
  const tile = (label, value, sub = '') => `<div class="stat"><div class="label">${esc(label)}</div><div class="value">${value}</div>${sub ? `<div class="muted small">${sub}</div>` : ''}</div>`
  const tiles = `<div class="summary dp-tiles">
      ${tile('Bewertung', `${v.punkte} → <strong>${n.punkte}</strong>`, 'von 100')}
      ${tile('Besetzt', `${n.besetzt} / ${n.plaetze}`, pct(n.besetzung))}
      ${tile('Offen', String(n.offen.length), n.offen.length ? 'siehe unten' : 'alles besetzt')}
      ${tile('Stammkräfte', n.stamm === null ? '–' : pct(n.stamm), 'eingeteilt')}
      ${tile('Überstunden', `${formatHours(n.ueberMin)} h`, `vorher ${formatHours(v.ueberMin)} h`)}
      ${tile('Mehrstunden', `${formatHours(n.mehrMin)} h`, 'über Vertrag')}
      ${tile('Verstöße', String(n.fehler), `${n.hinweise} Hinweise`)}
      ${tile('Gleichmäßig', `± ${n.streuung} %`, 'Auslastung')}
    </div>`
  const abz = n.abzuege.length ? `<p class="muted small">Abzüge: ${n.abzuege.map((a) => `${esc(a.text)} −${a.punkte}`).join(', ')}</p>` : ''
  const ch = r.unterschiede
  const change = `<p>${ch.neu || ch.weg ? `<strong>${ch.neu}</strong> neu eingeteilt${ch.weg ? `, <strong>${ch.weg}</strong> ausgetragen` : ''}` : 'Keine Änderungen an den Einteilungen.'}${r.verbesserungen.length ? ` · ${r.verbesserungen.length} Vertretung${r.verbesserungen.length === 1 ? '' : 'en'} im Verbesserungsdurchlauf umgestellt` : ''}${r.freigegeben.length ? ` · ${r.freigegeben.length} wegen Vorgaben freigegeben` : ''}${r.abgebrochen ? ' · Verbesserung nach Zeitlimit beendet' : ''}</p>`
  const konf = r.konflikte.length
    ? `<div class="dp-warn" role="alert"><strong>Fixierte Einteilungen gegen Vorgaben</strong> (bleiben, bitte selbst entscheiden):<ul>${r.konflikte.slice(0, 10).map((k) => `<li>${esc(empName(k.empId))}, ${esc(day(k.inst.date))} ${esc(k.inst.startTime)} ${esc(objName(k.inst.objectId))}: ${esc(k.text)}</li>`).join('')}</ul></div>`
    : ''
  const open = n.offen.length
    ? `<h3>Offene Einsätze</h3><div class="table-wrap"><table class="data"><thead><tr><th>Wann</th><th>Objekt</th><th>fehlt</th><th>Warum niemand (Personen)</th></tr></thead><tbody>${n.offen
        .slice(0, 25)
        .map((o) => `<tr><td>${esc(day(o.inst.date))}<br><span class="muted small">${esc(o.inst.startTime)}–${esc(o.inst.endTime)}</span></td><td>${esc(objName(o.inst.objectId))}<br><span class="muted small">${esc(o.inst.label || '')}</span></td><td class="num">${o.fehlt}</td><td>${esc(gruendeText(o) || '–')}${o.tipp ? `<br><span class="muted small">${esc(o.tipp)}</span>` : ''}</td></tr>`)
        .join('')}</tbody></table></div>${n.offen.length > 25 ? `<p class="muted small">… und ${n.offen.length - 25} weitere (Prüfbericht).</p>` : ''}`
    : ''
  const people = n.personen
    .filter((p) => p.geplant || p.vertrag)
    .map((p) => ({ ...p, d: ch.personen.get(p.empId) || { neu: 0, weg: 0 } }))
    .sort((a, b) => b.d.neu + b.d.weg - (a.d.neu + a.d.weg) || b.ueber - a.ueber || a.name.localeCompare(b.name, 'de'))
  const table = `<details class="dp-people"><summary>Stunden je Person (${people.length})</summary><div class="table-wrap"><table class="data"><thead><tr><th>Person</th><th class="num">Einsätze</th><th class="num">geplant</th><th class="num">Vertrag</th><th class="num">Überstunden</th><th>Änderung</th></tr></thead><tbody>${people
    .map((p) => `<tr><td>${esc(p.name)}</td><td class="num">${p.einsaetze}</td><td class="num">${formatHours(p.geplant)} h</td><td class="num">${formatHours(p.vertrag)} h</td><td class="num ${p.ueber ? 'warn-text' : ''}">${p.ueber ? `${formatHours(p.ueber)} h` : '–'}</td><td>${p.d.neu ? `+${p.d.neu}` : ''}${p.d.weg ? ` −${p.d.weg}` : ''}</td></tr>`)
    .join('')}</tbody></table></div><p class="muted small">Stunden der ganzen Wochen im Zeitraum. Überstunden: über ${esc(String(app.data.rules?.pay?.fullTimeWeeklyH ?? 40))} h in der Woche.</p></details>`
  return `<section class="dp-result${old ? ' dp-old' : ''}" aria-live="polite"><h3>Vorschau${old ? ' <span class="pill warning">veraltet – neu berechnen</span>' : ''}</h3>${tiles}${abz}${change}${konf}${open}${table}</section>`
}

function modal(c, m) {
  const z = current(m)
  const kwA = isoWeek(z.monday).week
  const kwB = isoWeek(addDays(z.monday, z.wochen * 7 - 1)).week
  const weeks = Array.from({ length: MAX_WOCHEN }, (_, i) => i + 1)
  const busy = m.busy ? `<p class="kix-busy"><span class="ai-dots"></span> ${esc(m.busy)}</p>` : ''
  const body = `<section class="dp-head">
      <div class="toolbar"><div class="seg" role="group" aria-label="Erste Woche"><button class="btn small" data-action="dp-week" data-v="-7" aria-label="Eine Woche früher">‹</button><button class="btn small" data-action="dp-week" data-v="7" aria-label="Eine Woche später">›</button></div>
        <div class="seg" role="radiogroup" aria-label="Wochen">${weeks.map((n) => `<button type="button" class="btn small ${m.wochen === n ? 'primary' : ''}" role="radio" aria-checked="${m.wochen === n}" data-action="dp-wochen" data-v="${n}">${n} ${n === 1 ? 'Woche' : 'Wochen'}</button>`).join('')}</div></div>
      <div class="form-grid">
        <label class="field"><span>Ziel</span><select id="dp-ziel" data-change="dp-draft">${options(Object.entries(ZIELE).map(([k, x]) => [k, x.label]), m.ziel)}</select><small class="muted">${esc(ZIELE[m.ziel]?.text || '')}</small></label>
        <label class="check"><input type="checkbox" id="dp-ab-heute" data-change="dp-draft" ${m.abHeute ? 'checked' : ''}><span>erst ab heute planen (vergangene Tage bleiben)</span></label>
        <label class="check"><input type="checkbox" id="dp-neu" data-change="dp-draft" ${m.neuPlanen ? 'checked' : ''}><span>nicht fixierte Einteilungen neu planen</span></label>
      </div></section>
    <section><h3>Vorgaben</h3>${vorgabenHtml(m)}</section>
    ${busy}${resultHtml(m)}
    <p class="note">Geplant wird immer mit den Regeln der App: Arbeitszeitgesetz, Ruhezeiten, Abwesenheiten, Qualifikation und Einschulung gehen jeder Vorgabe vor. Fixierte Einteilungen bleiben. „Muss“-Vorgaben gelten auch für Stammkräfte, „gern“-Vorgaben sind ein Grund dafür oder dagegen. Übernommen wird erst mit „Übernehmen“, danach geht „Rückgängig“.</p>`
  const canApply = editable() && m.result && !stale(m) && (m.result.unterschiede.neu || m.result.unterschiede.weg)
  return modalFrame({
    title: 'Dienstplan-Assistent',
    subtitle: `KW ${kwA}${z.wochen > 1 ? `–${kwB}` : ''} · ${formatDate(z.from, { weekday: false })} – ${formatDate(z.to, { weekday: false, year: true })}`,
    wide: true,
    body,
    foot: `<button class="btn" data-action="close-modal">Schließen</button><div class="actions">${editable() ? `<button class="btn ${canApply ? '' : 'primary'}" data-action="dp-preview" ${m.busy ? 'disabled' : ''}>${m.result ? 'Neu berechnen' : 'Vorschau berechnen'}</button>` : ''}${canApply ? '<button class="btn primary" data-action="dp-apply">Übernehmen</button>' : ''}</div>`,
  })
}
registerModal('dienstplan', modal, { module: 'planung' })

const wait = () => new Promise((r) => setTimeout(r, 30))

async function preview(m) {
  const z = current(m)
  m.busy = `Plane ${z.wochen === 1 ? 'die Woche' : `${z.wochen} Wochen`} …`
  renderModal()
  await wait() // Hinweis zeichnen lassen, bevor gerechnet wird
  try {
    await ensureRange(z.from, z.to)
    const r = computeRange(z.from, z.to)
    const res = dienstplanErstellen(r.ctx, r.instances, app.data.assignments, { from: z.from, to: z.to, vorgaben: m.vorgaben, ziel: m.ziel, neuPlanen: m.neuPlanen, frist: 4000 })
    if (app.ui.modal !== m) return
    m.result = { ...res, z, key: settingsKey(m), stamp: dataStamp() }
  } catch (err) {
    toast(`Planen ging nicht: ${err.message || err}`)
  } finally {
    m.busy = ''
    if (app.ui.modal === m) renderModal()
  }
}

registerActions({
  'dp-open': () => {
    if (!editable()) return toast('Nur Leserechte.')
    openModal({ type: 'dienstplan', monday: mondayOf(app.ui.monday), wochen: 1, abHeute: true, neuPlanen: false, ziel: 'ausgewogen', vorgaben: [], draft: { art: 'frei' }, text: '', result: null })
  },
  'dp-week': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan') return
    readForm(m)
    m.monday = addDays(m.monday, Number(el.dataset.v) || 0)
    renderModal()
  },
  'dp-wochen': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan') return
    readForm(m)
    m.wochen = Math.max(1, Math.min(MAX_WOCHEN, Number(el.dataset.v) || 1))
    renderModal()
  },
  'dp-draft': () => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan') return
    readForm(m)
    renderModal()
  },
  'dp-add': () => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan' || !editable()) return
    readForm(m)
    const res = cleanVorgabe({ ...m.draft, quelle: 'hand' }, { employees: app.data.employees, objects: app.data.objects, newId: () => uid('v') })
    if (res.error) return toast(res.error)
    m.vorgaben = [...m.vorgaben, res.vorgabe]
    m.draft = { art: m.draft.art }
    renderModal()
  },
  'dp-del': (el) => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan') return
    readForm(m)
    m.vorgaben = m.vorgaben.filter((v) => v.id !== el.dataset.id)
    renderModal()
  },
  'dp-ki': async (el) => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan' || !editable()) return
    readForm(m)
    const text = String(m.text || '').trim()
    if (!text) return kixSet('dp', { error: 'Bitte zuerst die Vorgaben eintippen.' })
    if (!el?.dataset?.consent && !kixConsent('dp', 'Der Text der Vorgaben', { action: 'dp-ki' })) return
    kixSet('dp', { busy: 'Die KI liest die Vorgaben …' })
    try {
      const z = current(m)
      const { readDienstplanVorgaben } = await import('../../ai/extract.js')
      const res = await readDienstplanVorgaben(text, { from: z.from, to: z.to, today: todayISO(), employees: activeEmployees(), objects: app.data.objects, newId: () => uid('v') })
      if (app.ui.modal !== m) return
      const known = new Set(m.vorgaben.map((v) => JSON.stringify([v.art, v.empId, v.objectId, v.from, v.to, v.hours])))
      const fresh = res.vorgaben.filter((v) => !known.has(JSON.stringify([v.art, v.empId, v.objectId, v.from, v.to, v.hours])))
      m.vorgaben = [...m.vorgaben, ...fresh]
      if (res.ziel !== 'ausgewogen') m.ziel = res.ziel
      renderModal()
      const items = [
        ...fresh.map((v) => ({ level: 'info', text: vorgabeText(v, names) })),
        ...(res.ziel !== 'ausgewogen' ? [{ level: 'info', text: `Ziel: ${ZIELE[res.ziel].label}` }] : []),
        ...res.offen.map((o) => ({ level: 'warning', text: `Nicht übernommen: ${o.text} – ${o.grund}. Bitte von Hand eintragen.` })),
        ...res.unklar.map((t) => ({ level: 'warning', text: `Keine Vorgabe für die Planung: ${t}` })),
      ]
      kixSet('dp', { notice: { title: fresh.length ? `${fresh.length} Vorgabe${fresh.length === 1 ? '' : 'n'} von der KI erkannt – bitte prüfen.` : 'Die KI hat keine neuen Vorgaben erkannt.', items } })
    } catch (err) {
      if (app.ui.modal === m) kixSet('dp', { error: kixFailed(err) })
      return
    }
    // gleich weiter: Vorschau mit den Vorgaben rechnen (übernommen wird erst mit „Übernehmen“)
    if (app.ui.modal === m && !app.locked) await preview(m)
  },
  'dp-preview': () => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan' || !editable()) return
    if (app.locked) return toast('Diese Woche ist ohne Verbindung nicht geladen.')
    readForm(m)
    return preview(m)
  },
  'dp-apply': () => {
    const m = app.ui.modal
    if (m?.type !== 'dienstplan' || !editable()) return
    readForm(m)
    if (stale(m)) {
      toast('Seit der Vorschau hat sich etwas geändert – die Vorschau wird neu berechnet.')
      return preview(m)
    }
    const r = m.result
    recordUndo('Dienstplan-Assistent')
    app.data.assignments = r.assignments
    const text = `Dienstplan-Assistent (${ZIELE[m.ziel]?.label || 'Ausgewogen'}${m.vorgaben.length ? `, ${m.vorgaben.length} Vorgaben` : ''}): ${zusammenfassung(r)}`
    const published = []
    for (let mon = mondayOf(r.z.from); mon <= r.z.to; mon = addDays(mon, 7)) {
      addLog(mon, text)
      if (app.data.published?.[mon]?.status === 'veroeffentlicht') published.push(isoWeek(mon).week)
    }
    persist()
    closeModal()
    renderNow()
    toast(`Übernommen: ${zusammenfassung(r)}.${published.length ? ` KW ${published.join(', ')} war veröffentlicht – bitte neu veröffentlichen.` : ''}`)
  },
})
