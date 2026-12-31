// Excel-Import (Einstellungen): bestehende Listen einmalig übernehmen. Eine Excel- oder CSV-Datei mit Objekten oder
// Mitarbeitenden wählen oder hineinziehen, die App erkennt Tabellenblatt, Überschrift und Spalten (core/importer.js,
// ui/excel-datei.js) und zeigt eine Vorschau; übernommen wird erst mit dem Knopf. Weitere Listen (Abwesenheiten,
// Schlüssel, Geräte …) öffnen mit der gewählten Datei den Dialog ihres Bereichs. Im Alltag legt man alles von Hand an:
// auf den Arbeitsseiten gibt es deshalb keinen Import-Knopf. Kürzel xl-, Einfügen von Hand: Dialog „import“.

import { changeWeeklyHours } from '../../core/contract.js'
import { mondayOf, todayISO } from '../../core/dates.js'
import { cellText, importEmployees, importTasks, languageSummary, mergeEmployee, mergeTask, sameTask, tableFromRows, uniqueShort, wrongList } from '../../core/importer.js'
import { ACTIONS, app, canEdit, closeModal, ensureAction, mayEdit, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { readTableFile } from '../excel-datei.js'
import { clearImportUndo, importUndoBanner, recordImportUndo, setImportUndoLabel } from '../import-undo.js'
import { esc, ICON, modalFrame, options, rhythmText, uid, val } from '../shared.js'

const KINDS = { employees: 'Mitarbeitende', tasks: 'Objekte und Einsatzzeiten' }
const ACCEPT = '.xlsx,.xlsm,.csv,.txt,.tsv'
// Listen anderer Bereiche: Dialog des Bereichs, Recht; die Datei füllt dort das Textfeld
const OTHERS = [
  { action: 'abs-import-open', label: 'Abwesenheiten', hint: 'Name, Art, von, bis', edit: ['planung', 'stammdaten'] },
  { action: 'tr-import-open', label: 'Unterweisungen', hint: 'Name, Datum', edit: 'unterweisungen' },
  { action: 'keys-paste-open', label: 'Schlüssel', hint: 'Nummer, Objekt, wer ihn hat', edit: 'schluessel' },
  { action: 'gr-import-open', label: 'Geräte & Maschinen', hint: 'Bezeichnung, Hersteller, Seriennummer', edit: 'geraete' },
  { action: 'veh-import-open', label: 'Fahrzeuge', hint: 'Kennzeichen, Fahrzeug, Fahrer/in', edit: 'fahrzeuge' },
  { action: 'mat-import-open', label: 'Material', hint: 'Artikel, Einheit, Lieferant, Preis', edit: 'material' },
  { action: 'mw-imp-paste-open', label: 'Matten-Liegeplätze', hint: 'Kunde, Straße, Liegeplatz, Matten', edit: '*' },
]

/** Zustand der Seite: { file, busy, error, items: [{ kind, sheet, rows, text, lines, columns, unknown, result }] } */
const S = () => (app.ui.xl ||= { file: '', busy: false, error: '', items: [] })
/** Mitarbeitende übernimmt, wer die Stammdaten bearbeitet; Objekte nur mit dem Recht auf „Objekte & Leistungen“. */
const allowed = (kind) => !app.readOnly && canEdit(kind === 'employees' ? 'stammdaten' : 'verwaltung')
const deny = (kind) => toast(kind === 'employees' ? 'Mitarbeitende übernimmt, wer „Mitarbeitende“ bearbeitet.' : 'Objekte übernimmt, wer „Objekte & Leistungen“ bearbeitet.')

// ---------------------------------------------------------------- Übernehmen

/**
 * Liste prüfen (apply: false) oder übernehmen. lines: Zeilennummern in der Datei für die Hinweise.
 * Liefert { count, errors, summary, items, objects }.
 */
function runImport(kind, text, apply, lines = null) {
  const { data } = app
  if (kind === 'employees') {
    const { items, errors } = importEmployees(text, { today: todayISO(), lines })
    if (apply) {
      for (const item of items) {
        const existing = data.employees.find((e) => e.name.toLowerCase() === item.name.toLowerCase())
        const { given, givenTimes, ...fields } = item
        if (existing) {
          // nur was in der Zeile stand; Stunden gelten ab dieser Woche, vergangene Wochen bleiben
          const merged = mergeEmployee(existing, item, { from: mondayOf(todayISO()), changeHours: changeWeeklyHours })
          data.employees = data.employees.map((e) => (e === existing ? merged : e))
        } else {
          // Sprache: leer = Deutsch (kein Feld)
          const { lang, ...rest } = fields
          data.employees.push({ id: uid('e'), vacationDaysYear: 25, ...rest, ...(lang ? { lang } : {}) })
        }
      }
    }
    const known = items.filter((item) => data.employees.some((e) => e.name.toLowerCase() === item.name.toLowerCase())).length
    const langs = languageSummary(items)
    return { count: items.length, items, errors, summary: `${items.length} ${items.length === 1 ? 'Person' : 'Mitarbeitende'} erkannt${!apply && known ? ` – ${items.length - known} neu, ${known} schon vorhanden (nur die eingefügten Angaben werden geändert)` : ''}${langs ? `, Sprache am Handy: ${langs}` : ''}` }
  }
  const { items, objects: only, errors } = importTasks(text, data.employees, { anchor: app.cur.monday, lines })
  const objectNames = new Set([...items, ...only].map((i) => i.object))
  // Schon vorhandene Leistungen (gleiches Objekt, Bezeichnung, Zeit, Rhythmus) werden aktualisiert statt doppelt angelegt
  const objects = apply ? data.objects : data.objects.map((o) => ({ ...o }))
  const tasks = apply ? data.tasks : [...data.tasks]
  let added = 0
  let updated = 0
  const objectFor = (item) => {
    let obj = objects.find((o) => o.name.toLowerCase() === item.object.toLowerCase())
    if (!obj) {
      obj = { id: apply ? uid('o') : `neu-${objects.length}`, name: item.object, short: uniqueShort(item.object, objects.map((o) => o.short), [...objects.map((o) => o.name), ...objectNames]), address: item.address, region: item.region || undefined, color: (objects.length % 12) + 1, onlyTrained: false }
      objects.push(obj)
    } else if (apply) {
      if (!obj.address && item.address) obj.address = item.address
      if (!obj.region && item.region) obj.region = item.region
    }
    return obj
  }
  // Zeilen ohne Tage und Uhrzeiten: nur das Objekt
  for (const item of only) objectFor(item)
  for (const item of items) {
    const obj = objectFor(item)
    // Starttermin: die angezeigte Woche; bei „14-tägig gerade/ungerade“ die passende Woche aus der Liste
    const task = { objectId: obj.id, ...item.task, recurrence: { ...item.task.recurrence, anchor: item.task.recurrence.anchor || app.cur.monday } }
    const existing = tasks.find((t) => sameTask(t, task))
    if (existing) {
      updated++
      // Rhythmus und Starttermin der bestehenden Leistung bleiben (sonst verschiebt sich z. B. die 14-tägige Woche)
      if (apply) Object.assign(existing, mergeTask(existing, item))
    } else {
      added++
      tasks.push(apply ? { id: uid('t'), ...task } : task)
    }
    if (apply)
      for (const empId of item.task.regulars) {
        const emp = data.employees.find((e) => e.id === empId)
        if (emp && !(emp.trained || []).includes(obj.id)) emp.trained = [...(emp.trained || []), obj.id]
      }
  }
  const n = objectNames.size
  const tasksText = items.length ? `${items.length} ${items.length === 1 ? 'Einsatzzeit' : 'Einsatzzeiten'} in ${n} ${n === 1 ? 'Objekt' : 'Objekten'}` : `${n} ${n === 1 ? 'Objekt' : 'Objekte'}`
  return { count: items.length + only.length, items, objects: only, errors, summary: `${tasksText} erkannt${updated ? ` – ${added} neu, ${updated} schon vorhanden (${apply ? 'aktualisiert' : 'werden aktualisiert, nicht doppelt angelegt'})` : ''}` }
}

/** Stand merken („Einfügen zurücknehmen“, 30 Minuten), übernehmen, speichern. false: nichts erkannt. */
function applyList(kind, text, lines) {
  const employees = kind === 'employees'
  recordImportUndo(employees ? 'employees' : 'tasks', employees ? ['employees'] : ['objects', 'tasks'])
  const res = runImport(kind, text, true, lines)
  if (!res.count) {
    clearImportUndo()
    toast('Nichts erkannt. Die erste Zeile muss die Überschrift sein, z. B. „Name“ oder „Objekt“ und „Adresse“.')
    return false
  }
  setImportUndoLabel(res.summary.replace(' erkannt', ''))
  persist()
  toast(`Übernommen: ${res.summary}.${res.errors.length ? ` ${res.errors.length} Hinweise beachten.` : ''}`)
  return true
}

// ---------------------------------------------------------------- Datei lesen

/** Ein Tabellenblatt als Liste einer Art: mit Vorschau, oder null (keine passende Überschrift). */
function asList(sheet, kind) {
  const table = tableFromRows(sheet.rows, kind)
  if (!table?.lines.length) return null
  return { kind, sheet: sheet.name, rows: sheet.rows, ...table, result: runImport(kind, table.text, false, table.lines) }
}

/** Welche Art ist es? Die mit mehr erkannten Spalten; „Name“ allein kann beides sein, dann entscheiden die übrigen Spalten. */
function detect(sheet) {
  const both = ['employees', 'tasks'].filter(allowed).map((k) => asList(sheet, k)).filter(Boolean)
  return both.filter((x) => !wrongList(x.text, x.kind)).sort((a, b) => b.columns.length - a.columns.length)[0] || both[0] || null
}

async function readFile(file) {
  const st = S()
  Object.assign(st, { file: file.name, busy: true, error: '', items: [] })
  renderNow()
  try {
    const sheets = await readTableFile(file)
    // Mitarbeitende zuerst: die Objektliste findet dann die festen Personen
    st.items = sheets.map(detect).filter(Boolean).sort((a, b) => (a.kind === 'employees' ? 0 : 1) - (b.kind === 'employees' ? 0 : 1))
    if (!st.items.length) st.error = 'In dieser Datei steht keine Überschrift, die die App erkennt. Eine Spalte muss „Name“ (Mitarbeitende) oder „Objekt“ heißen, z. B. dazu „Adresse“.'
  } catch (err) {
    st.error = err.message
  }
  st.busy = false
  renderNow()
}

/** Datei für einen anderen Bereich: dessen Dialog öffnen und die Zeilen ins Textfeld geben. */
async function fillDialog(name, file) {
  let text = ''
  try {
    const sheets = await readTableFile(file)
    const rows = sheets.map((s) => s.rows.map((r) => r.cells.map(cellText).join('\t'))).sort((a, b) => b.length - a.length)[0] || []
    text = rows.join('\n')
  } catch (err) {
    return toast(err.message)
  }
  if (!text.trim()) return toast('Die Datei ist leer.')
  const open = await ensureAction(name)
  await open({ dataset: {} })
  const field = document.querySelector('#modal-root textarea')
  if (!field) return
  field.value = text
  field.dispatchEvent(new Event('input', { bubbles: true }))
  toast('Datei gelesen. Jetzt auf „Prüfen“ klicken.')
}

// ---------------------------------------------------------------- Seite

const drop = (id, label, action, data = '') => `<label class="xl-drop"><input type="file" id="${id}" accept="${ACCEPT}" data-change="${action}" ${data}><span>${ICON.upload}<strong>${label}</strong></span></label>`

function previewTable({ kind, result }) {
  const max = 30
  if (kind === 'employees') {
    const rows = result.items.slice(0, max).map((e) => `<tr><td><strong>${esc(e.name)}</strong></td><td>${esc(e.type || '')}</td><td class="num">${e.weeklyHours ? `${esc(String(e.weeklyHours).replace('.', ','))} h` : ''}</td><td>${esc(e.team || '')}</td><td>${esc(e.phone || '')}</td></tr>`)
    return table(['Name', 'Beschäftigung', 'Stunden', 'Revier', 'Telefon'], rows, result.items.length - max)
  }
  const all = [...result.objects.map((o) => ({ ...o, task: null })), ...result.items]
  const names = new Map(app.data.employees.map((e) => [e.id, e.name]))
  const rows = all.slice(0, max).map((x) => {
    const t = x.task
    return `<tr><td><strong>${esc(x.object)}</strong></td><td>${esc(x.address || '')}</td><td>${t ? esc(t.label) : '<span class="muted">nur Objekt</span>'}</td><td>${t ? esc(rhythmText(t)) : ''}</td><td>${t ? `${esc(t.start)}–${esc(t.end)}` : ''}</td><td>${t ? t.regulars.map((id) => esc(names.get(id) || '')).join(', ') : ''}</td></tr>`
  })
  return table(['Objekt', 'Adresse', 'Leistung', 'Wann', 'Uhrzeit', 'Wer'], rows, all.length - max)
}
const table = (head, rows, more) => `<div class="table-wrap"><table class="data"><thead><tr>${head.map((h) => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>${more > 0 ? `<p class="muted">und ${more} weitere Zeilen</p>` : ''}`

function itemHtml(x, i) {
  const { result } = x
  return `<section class="card xl-item"><header><h3>${esc(x.sheet)}</h3><label class="field inline"><span>Das sind</span><select id="xl-kind-${i}" data-change="xl-kind" data-i="${i}">${options(Object.entries(KINDS).filter(([k]) => allowed(k)), x.kind)}</select></label></header>
    <p><span class="pill ${result.count ? (result.errors.length ? 'warning' : 'ok') : 'error'}">${esc(result.count ? result.summary : 'Nichts erkannt')}</span></p>
    ${x.unknown.length ? `<p class="muted">Diese Spalten übernimmt die App nicht: ${esc(x.unknown.join(', '))}</p>` : ''}
    ${result.errors.length ? `<ul class="issue-list">${result.errors.slice(0, 15).map((e) => `<li class="warning">${esc(e)}</li>`).join('')}${result.errors.length > 15 ? `<li>und ${result.errors.length - 15} weitere Hinweise</li>` : ''}</ul>` : ''}
    ${result.count ? previewTable(x) : ''}
    <div class="actions"><button class="btn" data-action="xl-drop" data-i="${i}">Verwerfen</button><button class="btn primary" data-action="xl-run" data-i="${i}" ${result.count ? '' : 'disabled'}>Übernehmen</button></div></section>`
}

function importView() {
  const st = S()
  const others = OTHERS.filter((o) => ACTIONS[o.action] && !app.readOnly && mayEdit(o.edit))
  const main = allowed('tasks') || allowed('employees')
  return `<div class="section-head"><div><h2>Excel-Import</h2><p>Nur für den Umstieg: bestehende Listen einmal übernehmen. Danach legst du Objekte und Mitarbeitende direkt in der App an.</p></div></div>
    ${importUndoBanner('tasks')}${importUndoBanner('employees')}
    ${main ? `<section class="card xl-main"><h3>Objekte oder Mitarbeitende</h3>${drop('xl-file', st.busy ? 'Datei wird gelesen …' : 'Excel-Datei wählen oder hierher ziehen', 'xl-file')}
      <p class="muted">Die App erkennt die Spalten an der Überschrift und zeigt zuerst eine Vorschau. Vorhandene Einträge mit gleichem Namen werden ergänzt, nicht doppelt angelegt.</p>
      <p class="xl-paste">Zeilen von Hand einfügen: ${Object.entries({ tasks: 'Objekte', employees: 'Mitarbeitende' }).filter(([k]) => allowed(k)).map(([k, l]) => `<button type="button" class="link-btn" data-action="import-open" data-kind="${k}">${l}</button>`).join(' oder ')}</p></section>` : ''}
    <div id="xl-result">${st.error ? `<p class="check error" role="alert">${esc(st.file)}: ${esc(st.error)}</p>` : ''}${st.items.map(itemHtml).join('')}</div>
    ${others.length ? `<section class="card"><h3>Andere Listen</h3><ul class="xl-others">${others.map((o, i) => `<li><span><strong>${esc(o.label)}</strong><small class="muted">${esc(o.hint)}</small></span>${drop(`xl-o-${i}`, 'Datei wählen', 'xl-other', `data-of="${o.action}"`)}<button class="btn small ghost" data-action="${o.action}">Einfügen</button></li>`).join('')}</ul></section>` : ''}
    ${!main && !others.length ? '<p class="empty">Für den Import fehlt das Recht zum Bearbeiten.</p>' : ''}`
}

// ---------------------------------------------------------------- Zeilen von Hand einfügen

registerModal(
  'import',
  (c, { kind, text = '', preview = '' }) =>
    modalFrame({
      title: `${KINDS[kind]} einfügen`,
      wide: true,
      body: `<p class="note">In Excel die Zeilen mit der Überschrift markieren, kopieren und hier einfügen. Die Reihenfolge der Spalten ist egal.</p>
      <textarea id="import-text" rows="9" aria-label="Zeilen aus Excel">${esc(text)}</textarea>
      ${preview ? `<div class="import-preview">${preview}</div>` : ''}`,
      foot: `<span></span><div class="actions"><button class="btn" data-action="import-preview" data-kind="${esc(kind)}">Prüfen</button><button class="btn primary" data-action="import-run" data-kind="${esc(kind)}">Übernehmen</button></div>`,
    }),
  { module: ['stammdaten', 'verwaltung'] },
)

registerView({ id: 'excel-import', order: 129, label: 'Excel-Import', group: 'stamm', noWeek: true, icon: '<path d="M4 4.5h16v15H4z"/><path d="M4 9.5h16M4 14.5h16M10 9.5v10"/>', text: 'Bestehende Listen aus Excel übernehmen', render: importView })

registerActions(
  {
    'xl-file': async (el) => {
      const file = el.files?.[0]
      if (!file) return
      await readFile(file)
      el.value = ''
      document.getElementById('xl-result')?.scrollIntoView({ block: 'nearest' })
    },
    'xl-kind': (el) => {
      const st = S()
      const x = st.items[Number(el.dataset.i)]
      if (!x || !allowed(el.value)) return
      const next = asList({ name: x.sheet, rows: x.rows }, el.value)
      if (next) st.items[Number(el.dataset.i)] = next
      else toast(el.value === 'employees' ? 'Dafür fehlt eine Spalte „Name“.' : 'Dafür fehlt eine Spalte „Objekt“.')
      renderNow()
    },
    'xl-drop': (el) => {
      S().items.splice(Number(el.dataset.i), 1)
      renderNow()
    },
    'xl-run': (el) => {
      const st = S()
      const x = st.items[Number(el.dataset.i)]
      if (!x) return
      if (!allowed(x.kind)) return deny(x.kind)
      if (!applyList(x.kind, x.text, x.lines)) return
      st.items.splice(Number(el.dataset.i), 1)
      // übrige Blätter neu prüfen: feste Personen sind jetzt bekannt
      st.items = st.items.map((y) => asList({ name: y.sheet, rows: y.rows }, y.kind) || y)
      renderNow()
    },
    'import-open': (el) => (allowed(el.dataset.kind) ? openModal({ type: 'import', kind: el.dataset.kind }) : deny(el.dataset.kind)),
    'import-preview': (el) => {
      const { kind } = el.dataset
      if (!allowed(kind)) return deny(kind)
      const text = val('import-text')
      const res = runImport(kind, text, false)
      app.ui.modal = { type: 'import', kind, text, preview: `<p><span class="pill ${res.errors.length || !res.count ? 'warning' : 'ok'}">${esc(res.summary)}</span></p>${res.errors.length ? `<ul class="issue-list">${res.errors.slice(0, 15).map((e) => `<li class="warning">${esc(e)}</li>`).join('')}</ul>` : ''}` }
      renderModal()
    },
    'import-run': (el) => {
      if (!allowed(el.dataset.kind)) return deny(el.dataset.kind)
      if (!applyList(el.dataset.kind, val('import-text'), null)) return
      closeModal()
      renderNow()
    },
  },
  { edit: ['stammdaten', 'verwaltung'] },
)

// Rechte prüft der Dialog des jeweiligen Bereichs
registerActions({
  'xl-other': async (el) => {
    const file = el.files?.[0]
    if (!file) return
    await fillDialog(el.dataset.of, file)
    el.value = ''
  },
})
