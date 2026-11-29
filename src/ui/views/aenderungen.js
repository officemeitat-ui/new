// Änderungsprotokoll (System → Änderungsprotokoll, Kürzel aud-): wer hat wann Lohnwerte, Rechnungen, Verträge, Kunden,
// Mitarbeitende, Regeln, Eingangsrechnungen oder das Kassenbuch geändert – mit Feld, altem und neuem Wert. Geschrieben
// beim Speichern von der Speicherschicht (storage/data-service.js → #audit, core/audit.js), je Bereich eine Jahresdatei
// im Ordner der Daten: Jede Rolle sieht nur das Protokoll der Bereiche, deren Daten sie lesen darf.

import { AUDIT_AREAS, AUDIT_KEYS, auditYearPath, filterAudit } from '../../core/audit.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { toCSV } from '../../core/reports.js'
import { app, registerActions, registerView, render, renderNow } from '../context.js'
import { download, esc, ICON, menu, options, val } from '../shared.js'

const PAGE = 200
const year = () => /^\d{4}$/.test(app.ui.audYear || '') ? app.ui.audYear : todayISO().slice(0, 4)
const readable = (key, y = year()) => !app.service?.rights || app.service.rights.read(auditYearPath(key, y))
const keys = () => Object.keys(AUDIT_KEYS).filter((k) => readable(k))
const loading = new Set()

/** Jahresdateien der lesbaren Bereiche laden (einmal je Jahr), danach neu zeichnen. */
function ensureLoaded(y) {
  const svc = app.service
  if (!svc?.ensureYears) return true
  const missing = keys().filter((k) => !svc.yearLoaded(k, y))
  if (!missing.length) return true
  const tag = `${y}:${missing.join()}`
  if (!loading.has(tag)) {
    loading.add(tag)
    Promise.all(missing.map((k) => svc.ensureYears(k, [y]).catch(() => false)))
      .then(() => app.ui.view === 'aenderungen' && render())
      .finally(() => loading.delete(tag))
  }
  return false
}

const entries = (y) => keys().flatMap((k) => (app.data[k] || []).filter((e) => String(e.at || '').startsWith(y)))
const when = (at) => {
  const d = new Date(at)
  return Number.isNaN(d.getTime()) ? at : `${formatDate(at.slice(0, 10), { year: true })} ${d.toLocaleTimeString('de-AT', { hour: '2-digit', minute: '2-digit', timeZone: 'Europe/Vienna' })}`
}
const KIND_PILL = { neu: 'ok', geändert: 'warning', gelöscht: 'error', Vorgang: '' }

function audView() {
  if (!keys().length) return '<p class="empty">Das Änderungsprotokoll sieht, wer Fakturierung, Löhne, Stammdaten oder Einkauf verwaltet.</p>'
  const y = year()
  const ready = ensureLoaded(y)
  const all = entries(y)
  const f = { q: app.ui.audQ || '', area: app.ui.audArea || '', by: app.ui.audBy || '', kind: app.ui.audKind || '' }
  const list = filterAudit(all, f)
  const shown = list.slice(0, app.ui.audMore ? list.length : PAGE)
  const areas = [...new Set(all.map((e) => e.area))].sort((a, b) => a.localeCompare(b, 'de'))
  const people = [...new Set(all.map((e) => e.by))].sort((a, b) => a.localeCompare(b, 'de'))
  const years = [0, 1, 2].map((d) => String(Number(todayISO().slice(0, 4)) - d))
  const rows = shown
    .map((e) => `<tr><td class="nowrap">${esc(when(e.at))}</td><td>${esc(e.by)}</td><td>${esc(e.area)}</td><td><strong>${esc(e.what)}</strong>${e.label && e.label !== e.what ? `<br>${esc(e.label)}` : ''}</td>
      <td><span class="pill ${KIND_PILL[e.kind] ?? ''}">${esc(e.kind)}</span>${(e.fields || []).length ? `<ul class="aud-fields">${e.fields.map((x) => `<li>${esc(x.label)}: ${x.from ? `<span class="muted">${esc(x.from)}</span> → ` : ''}${esc(x.to)}</li>`).join('')}</ul>` : ''}</td></tr>`)
    .join('')
  const exportMenu = menu({ label: 'Export', icon: ICON.download, single: false, items: [{ label: 'CSV', action: 'aud-csv', hint: 'gefilterte Einträge, Strichpunkt' }] })
  return `<div class="section-head"><div><h2>Änderungsprotokoll</h2>
      <p>Wer hat wann Lohnwerte, Rechnungen, Verträge, Kunden, Mitarbeitende, Regeln, Eingangsrechnungen oder das Kassenbuch geändert – mit Feld, altem und neuem Wert. Du siehst die Bereiche, deren Daten du lesen darfst (${esc(keys().map((k) => AUDIT_AREAS[k]).join(', '))}).</p></div>
      <div class="actions">${exportMenu}</div></div>
    <div class="filters aud-filters" role="group" aria-label="Filter">
      <label class="field"><span>Jahr</span><select id="aud-year" data-change="aud-filter">${options(years.map((x) => [x, x]), y)}</select></label>
      <label class="field"><span>Bereich</span><select id="aud-area" data-change="aud-filter">${options([['', 'alle'], ...areas.map((a) => [a, a])], f.area)}</select></label>
      <label class="field"><span>Person</span><select id="aud-by" data-change="aud-filter">${options([['', 'alle'], ...people.map((p) => [p, p])], f.by)}</select></label>
      <label class="field"><span>Art</span><select id="aud-kind" data-change="aud-filter">${options([['', 'alle'], ['neu', 'neu'], ['geändert', 'geändert'], ['gelöscht', 'gelöscht'], ['Vorgang', 'Vorgang']], f.kind)}</select></label>
      <label class="field aud-q"><span>Suche</span><input type="search" id="aud-q" value="${esc(f.q)}" placeholder="z. B. Stundenlohn, RE-2026, Kundenname" data-input="aud-filter"></label>
    </div>
    ${!ready ? '<p class="muted">Protokoll wird geladen …</p>' : ''}
    <p class="muted">${list.length} ${list.length === 1 ? 'Eintrag' : 'Einträge'}${list.length !== all.length ? ` von ${all.length}` : ''} im Jahr ${esc(y)}</p>
    ${rows ? `<div class="table-wrap"><table class="data aud-table"><thead><tr><th>Wann</th><th>Wer</th><th>Bereich</th><th>Was</th><th>Änderung</th></tr></thead><tbody>${rows}</tbody></table></div>` : ready ? '<p class="empty">Keine Änderungen gefunden.</p>' : ''}
    ${list.length > shown.length ? `<button class="btn" data-action="aud-more">Alle ${list.length} zeigen</button>` : ''}
    <details class="aud-method"><summary>So entsteht das Protokoll</summary><ul>
      <li>Beim Speichern vergleicht die App jede überwachte Datei mit dem zuletzt gespeicherten Stand und vermerkt je geändertem Eintrag Feld, alten und neuen Wert. Rechnungsentwürfe zählen erst ab der Nummer (festgeschrieben).</li>
      <li>Vertrauliches (IBAN, Sozialversicherungsnummer, Geburtsdatum, Codes) steht nur maskiert drin. Große Übernahmen (z. B. aus orgaMAX) stehen als ein zusammengefasster Eintrag drin.</li>
      <li>Das Protokoll liegt je Bereich und Jahr im Ordner der Daten (z. B. fakturierung/aenderungen/${esc(y)}.json) und hat dieselben Rechte. Jeder gespeicherte Stand jeder Datei steht zusätzlich in der Versionsgeschichte von SharePoint.</li>
    </ul></details>`
}

registerView({
  id: 'aenderungen',
  order: 132,
  label: 'Änderungsprotokoll',
  group: 'stamm',
  section: 'verwaltung',
  module: '*',
  noWeek: true,
  available: () => !app.access || app.access.all || ['fakturierung', 'auswertung', 'stammdaten', 'verwaltung', 'einkauf'].some((m) => app.access.sees(m)),
  icon: '<path d="M6 3.5h9l3 3v14H6z"/><path d="M9 9.5h6M9 13h6M9 16.5h3"/><circle cx="17" cy="17" r="3.2"/><path d="M17 15.6V17l1 .8"/>',
  text: 'Wer hat wann Löhne, Rechnungen, Verträge oder Kundendaten geändert',
  render: audView,
})

registerActions({
  'aud-filter': () => {
    app.ui.audYear = val('aud-year') || app.ui.audYear
    app.ui.audArea = val('aud-area')
    app.ui.audBy = val('aud-by')
    app.ui.audKind = val('aud-kind')
    app.ui.audQ = val('aud-q')
    app.ui.audMore = false
    renderNow()
  },
  'aud-more': () => {
    app.ui.audMore = true
    renderNow()
  },
  'aud-csv': () => {
    const y = year()
    const list = filterAudit(entries(y), { q: app.ui.audQ || '', area: app.ui.audArea || '', by: app.ui.audBy || '', kind: app.ui.audKind || '' })
    const cols = [
      ['Zeitpunkt', (e) => e.at],
      ['Person', (e) => e.by],
      ['E-Mail', (e) => e.email],
      ['Bereich', (e) => e.area],
      ['Was', (e) => e.what],
      ['Eintrag', (e) => e.label],
      ['Art', (e) => e.kind],
      ['Änderung', (e) => (e.fields || []).map((x) => `${x.label}: ${x.from} → ${x.to}`).join(' | ')],
      ['Datei', (e) => e.path],
    ]
    download(`Aenderungsprotokoll_${y}.csv`, new Blob([`﻿${toCSV(list, cols)}\r\n`], { type: 'text/csv;charset=utf-8' }))
  },
})
