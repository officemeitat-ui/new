// Datenschutz (Verwaltung → Datenschutz, nur Vollzugriff; Kürzel dsg-): drei Reiter.
//  Löschfristen: Fristen je Bereich (core/datenschutz.js → RETENTION), fällige Ausgeschiedene mit „Daten kürzen“ (nach
//                Bestätigung: Kontakt, Notiz, Lohn, Fähigkeiten weg; Name und Dienstzeit bleiben; Vermerke und Gespräche
//                der Personalakte weg), fällige Bewerbungen mit Sprung in „Bewerbungen“. Erinnerung in „Zu erledigen“.
//  Auskunft:     Person wählen → Übersicht der Bereiche mit Daten zu ihr → ZIP (uebersicht.txt, daten.json) nach Art. 15.
//  Verzeichnis:  Verzeichnis der Verarbeitungstätigkeiten (Art. 30) zum Herunterladen als Text.

import { akteWithout, auskunft, auskunftText, exitDue, RETENTION, reduceEmployee, VERZEICHNIS, verzeichnisText } from '../../core/datenschutz.js'
import { deleteMonthsOf, deletionsDue } from '../../core/bewerber.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { app, confirmStep, persist, registerActions, registerView, renderNow, toast } from '../context.js'
import { loadScript } from '../load-script.js'
import { invalidateTodo, refreshBell, registerTodo } from '../modals/todo.js'
import { download, esc, ICON, options, tabBar } from '../shared.js'

const VIEW = 'datenschutz'
const mayUse = () => !app.access || !!app.access.all
const firma = () => app.data?.fakturierung?.settings?.sender?.name || app.config?.brand?.name || ''
const by = () => app.user?.name || 'Browser'
const S = { tab: 'fristen', person: '' }
const safe = (s) => String(s || '').replace(/[^\p{L}\p{N}_-]+/gu, '-').replace(/^-+|-+$/g, '')

function fristenTab(today) {
  const due = exitDue(app.data.employees || [], today)
  const bew = app.data.bewerbung ? deletionsDue(app.data.bewerbung.applicants || [], today, deleteMonthsOf(app.data.bewerbung)) : []
  const ro = app.readOnly
  const status = (r) => {
    if (r.id === 'ausgeschieden') return due.length ? `<span class="pill warning">${due.length} fällig</span>` : '<span class="pill ok">nichts fällig</span>'
    if (r.id === 'bewerbungen') return bew.length ? `<span class="pill warning">${bew.length} fällig</span> <button class="btn small" data-action="view" data-view="bewerber">Bewerbungen öffnen</button>` : '<span class="pill ok">nichts fällig</span>'
    return r.art === 'auto' ? '<span class="pill ok">löscht von selbst</span>' : '<span class="pill">von Hand</span>'
  }
  const rows = RETENTION.map((r) => `<tr><td><strong>${esc(r.label)}</strong><br><span class="muted">${esc(r.grundlage)}</span></td><td>${esc(r.frist)}</td><td>${status(r)}</td></tr>`).join('')
  const list = due.length
    ? `<h3>Ausgeschiedene: Aufbewahrung abgelaufen</h3><ul class="dsg-list">${due
        .map(({ emp, since }) => {
          const ask = app.ui.confirm === `dsg-reduce:${emp.id}`
          return `<li><div><strong>${esc(emp.name)}</strong> <span class="muted">ausgetreten ${esc(formatDate(emp.exitDate, { weekday: false, year: true }))}, fällig seit ${esc(formatDate(since, { weekday: false, year: true }))}</span></div>${ro ? '' : `<button class="btn small ${ask ? 'danger' : ''}" data-action="dsg-reduce" data-id="${esc(emp.id)}">${ask ? 'Wirklich kürzen?' : 'Daten kürzen'}</button>`}</li>`
        })
        .join('')}</ul><p class="note">„Daten kürzen“ löscht Kontakt, Adresse, Notiz, Sprache, Lohnangaben und Fähigkeiten sowie Vermerke und Gespräche der Personalakte. Name, Personalnummer und Dienstzeit bleiben für ein Dienstzeugnis und damit alte Pläne lesbar bleiben. Die Lohnzettel liegen bei der Steuerberatung.</p>`
    : ''
  return `<div class="table-wrap"><table class="data"><thead><tr><th>Bereich</th><th>Frist</th><th>Stand</th></tr></thead><tbody>${rows}</tbody></table></div>${list}
    <p class="note">Vorgaben nach österreichischem Recht; bitte mit der Steuerberatung bzw. Rechtsberatung abstimmen. Gelöscht wird nie von selbst, außer bei Chat (12 Monate) und Fehlerprotokoll (6 Monate).</p>`
}

function auskunftTab(today) {
  const emps = [...(app.data.employees || [])].sort((a, b) => String(a.name).localeCompare(String(b.name), 'de'))
  const pick = `<label class="field"><span>Person</span><select id="dsg-person" data-change="dsg-person">${options([['', '– bitte wählen –'], ...emps.map((e) => [e.id, `${e.name}${e.exitDate ? ' (ausgetreten)' : ''}`])], S.person)}</select></label>`
  const emp = emps.find((e) => e.id === S.person)
  if (!emp) return `<p class="note">Auskunft nach Art. 15 DSGVO: Welche Daten speichert die App über eine Person, wozu, an wen gehen sie, wie lange? Die ZIP-Datei enthält eine Übersicht zum Weitergeben und alle Einträge (daten.json). Innerhalb eines Monats zu beantworten.</p>${pick}`
  const a = auskunft(app.data, emp, { today, by: by(), firma: firma() })
  const rows = a.bereiche.map((b) => `<tr><td><strong>${esc(b.bereich)}</strong><br><span class="muted">${esc(b.schluessel)}</span></td><td class="num">${b.anzahl}</td><td>${esc(b.frist)}</td></tr>`).join('')
  return `${pick}<p>${a.bereiche.length ? `Daten zu <strong>${esc(emp.name)}</strong> in ${a.bereiche.length} ${a.bereiche.length === 1 ? 'Bereich' : 'Bereichen'} (dazu die Stammdaten).` : `Außer den Stammdaten keine Einträge zu <strong>${esc(emp.name)}</strong>.`}</p>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Bereich</th><th class="num">Einträge</th><th>Speicherdauer</th></tr></thead><tbody>${rows}</tbody></table></div>` : ''}
    <div class="actions"><button class="btn primary" data-action="dsg-zip">${ICON.download} Auskunft als ZIP</button></div>
    <p class="note">Gesucht wird in allen Daten, die jetzt geladen sind (Pläne der geladenen Wochen, Module, Jahresdateien rund um das laufende Jahr). Fotos und PDFs liegen in SharePoint in den Ordnern der Bereiche.</p>`
}

function verzeichnisTab() {
  const rows = VERZEICHNIS.map((v) => `<tr><td><strong>${esc(v.name)}</strong><br><span class="muted">${esc(v.zweck)}</span></td><td>${esc(v.betroffene)}<br><span class="muted">${esc(v.daten)}</span></td><td>${esc(v.empfaenger)}</td><td>${esc(v.frist)}</td></tr>`).join('')
  return `<p class="note">Verzeichnis der Verarbeitungstätigkeiten (Art. 30 DSGVO) für die Bereiche der App – als Grundlage; bitte um Verarbeitungen außerhalb der App (z. B. Lohnverrechnung, Website) ergänzen.</p>
    <div class="table-wrap"><table class="data dsg-vz"><thead><tr><th>Tätigkeit</th><th>Betroffene und Daten</th><th>Empfänger</th><th>Löschfrist</th></tr></thead><tbody>${rows}</tbody></table></div>
    <div class="actions"><button class="btn" data-action="dsg-vz">${ICON.download} Als Textdatei</button></div>`
}

function view() {
  if (!mayUse()) return '<p class="muted">Datenschutz ist nur mit Vollzugriff möglich.</p>'
  const today = todayISO()
  const due = exitDue(app.data.employees || [], today).length
  const tabs = tabBar({ action: 'dsg-tab', current: S.tab, tabs: [{ id: 'fristen', label: 'Löschfristen', flag: due }, { id: 'auskunft', label: 'Auskunft' }, { id: 'verzeichnis', label: 'Verzeichnis' }] })
  const body = S.tab === 'auskunft' ? auskunftTab(today) : S.tab === 'verzeichnis' ? verzeichnisTab() : fristenTab(today)
  return `<div class="section-head"><div><h2>Datenschutz</h2><p>Löschfristen im Blick, Auskunft je Person in Minuten, Verzeichnis der Verarbeitungstätigkeiten aus der App.</p></div></div>${tabs}${body}`
}

registerView({ id: 'datenschutz', order: 133, label: 'Datenschutz', group: 'stamm', section: 'verwaltung', module: 'verwaltung', noWeek: true, available: () => !app.access || !!app.access.all, icon: '<path d="M12 3.5 5 6.5v5c0 4.5 3 8 7 9 4-1 7-4.5 7-9v-5z"/><rect x="9" y="11" width="6" height="5" rx="1"/><path d="M10.5 11V9.5a1.5 1.5 0 0 1 3 0V11"/>', text: 'Löschfristen, Auskunft je Person, Verarbeitungsverzeichnis', render: view })

registerTodo({
  id: 'datenschutz',
  module: 'verwaltung',
  title: 'Datenschutz',
  compute: (today) => {
    if (!mayUse()) return []
    const due = exitDue(app.data.employees || [], today)
    return due.length ? [{ id: `dsg:${due.map((d) => d.emp.id).join(',')}`, n: due.length }] : []
  },
  render: (items) =>
    items
      .map((x) => `<div class="todo-item"><span class="flag warning">!</span><div class="todo-text"><strong>${x.n === 1 ? 'Daten einer ausgeschiedenen Person' : `Daten von ${x.n} ausgeschiedenen Personen`} kürzen</strong><br><span class="muted">Aufbewahrung (7 Jahre nach dem Austrittsjahr) abgelaufen.</span></div><button class="btn small" data-action="view" data-view="${VIEW}">Ansehen</button></div>`)
      .join(''),
})

registerActions({
  'dsg-tab': (el) => {
    S.tab = ['fristen', 'auskunft', 'verzeichnis'].includes(el.dataset.v) ? el.dataset.v : 'fristen'
    renderNow()
  },
  'dsg-person': (el) => {
    S.person = el.value
    renderNow()
  },
  'dsg-reduce': (el) => {
    if (app.readOnly || !mayUse()) return toast('Nur mit Vollzugriff.')
    const id = el.dataset.id
    const i = (app.data.employees || []).findIndex((e) => e.id === id)
    if (i < 0) return
    if (!confirmStep(`dsg-reduce:${id}`)) return
    const name = app.data.employees[i].name
    app.data.employees[i] = reduceEmployee(app.data.employees[i])
    if (app.data.akte) app.data.akte = akteWithout(app.data.akte, id)
    persist()
    invalidateTodo()
    refreshBell()
    toast(`Daten von ${name} gekürzt.`)
    renderNow()
  },
  'dsg-zip': async () => {
    const emp = (app.data.employees || []).find((e) => e.id === S.person)
    if (!emp) return
    try {
      await loadScript('vendor/jszip.min.js')
      const today = todayISO()
      const a = auskunft(app.data, emp, { today, by: by(), firma: firma() })
      const zip = new globalThis.JSZip()
      zip.file('uebersicht.txt', auskunftText(a))
      zip.file('daten.json', JSON.stringify(a, null, 1))
      download(`Auskunft-${safe(emp.name)}-${today}.zip`, await zip.generateAsync({ type: 'blob' }))
      toast('Auskunft erstellt. Bitte sicher übergeben (nicht unverschlüsselt per E-Mail).')
    } catch (err) {
      toast(`Auskunft nicht erstellt: ${err.message}`)
    }
  },
  'dsg-vz': () => {
    const today = todayISO()
    download(`Verarbeitungsverzeichnis-${today}.txt`, new Blob([verzeichnisText({ firma: firma(), today })], { type: 'text/plain;charset=utf-8' }))
  },
})
