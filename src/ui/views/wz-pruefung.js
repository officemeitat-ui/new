// Wasserzähler prüfen (Objektservice → Wasserzähler prüfen, Kürzel wzp-): liest alle Listen der Wasserzähler-Ablesung
// (Ablesung_<Ort>_<Jahr>.json unter „Wasserzähler - Ablesung“) direkt aus SharePoint, dazu ihre früheren Fassungen
// (Versionsverlauf). Zeigt je Ort und Jahr die Stände je Quartal, was in früheren Fassungen mehr da war und doppelte
// Listen. „Fehlende zurückholen“ ergänzt nur Lücken (core/wz-pruefung.js) und speichert als neue Fassung – nichts wird
// überschrieben, jede Änderung bleibt im Versionsverlauf umkehrbar. Danach im Werkzeug „Jetzt abgleichen“.

import { formatDate } from '../../core/dates.js'
import { groupFiles, istListe, listStats, mainFile, QUARTALE, restorePlan } from '../../core/wz-pruefung.js'
import { app, canEdit, confirmStep, registerActions, registerView, renderNow, toast } from '../context.js'
import { esc } from '../shared.js'

const GRAPH = 'https://graph.microsoft.com/v1.0'
export const WZ_BASIS = 'Wasserzähler - Ablesung'
const SKIP = /^(fotos|stammdaten)$/i
const MAX_ALT = 12 // so viele frühere Fassungen je Liste der Reihe nach, dazu die drei größten

const S = () => (app.ui.wzp ||= { running: false, text: '', error: '', result: null, done: {} })
const mayRepair = () => !app.readOnly && !app.testMode && (!app.access || app.access.all || canEdit('zaehler'))
const when = (iso) => (iso ? `${formatDate(String(iso).slice(0, 10), { weekday: false, year: true })} ${String(iso).slice(11, 16)}` : '')
const enc = (p) => p.split('/').map(encodeURIComponent).join('/')
/** SharePoint-Ablage unter der Gerätekopie (CachedDocStore.remote) bzw. direkt. */
const sp = () => app.store?.remote || app.store

async function gq(path, { method = 'GET', body, headers = {}, raw = false } = {}) {
  const token = await sp().getToken()
  const res = await (sp().fetch || fetch)(path.startsWith('http') ? path : GRAPH + path, { method, body, headers: { Authorization: `Bearer ${token}`, ...headers } })
  if (!res.ok) {
    let msg = ''
    try {
      msg = (await res.json())?.error?.message || ''
    } catch {
      /* kein JSON */
    }
    throw Object.assign(new Error(msg || `SharePoint antwortet ${res.status}`), { status: res.status })
  }
  return raw ? res : res.status === 204 ? null : res.json()
}
const asJson = async (res) => {
  try {
    return JSON.parse((await res.text()).replace(/^﻿/, ''))
  } catch {
    return null
  }
}

/** Alle Ablesung_*.json unter dem Grundordner (ohne Fotos/Stammdaten). */
async function listFiles(drive) {
  const out = []
  const walk = async (url, pfad, tiefe) => {
    let next = url
    while (next) {
      const r = await gq(next)
      for (const x of r.value || []) {
        if (x.folder && !SKIP.test(x.name) && tiefe < 5) await walk(`/drives/${drive}/items/${x.id}/children?$top=999`, `${pfad}/${x.name}`, tiefe + 1)
        else if (x.file && /^Ablesung_.+\.json$/i.test(x.name)) out.push({ id: x.id, name: x.name, path: `${pfad}/${x.name}`, size: x.size, modified: x.lastModifiedDateTime, by: x.lastModifiedBy?.user?.displayName || '', eTag: x.eTag, url: x['@microsoft.graph.downloadUrl'], web: x.webUrl })
      }
      next = r['@odata.nextLink'] || ''
    }
  }
  await walk(`/drives/${drive}/root:/${enc(WZ_BASIS)}:/children?$top=999`, WZ_BASIS, 0)
  return out
}

/** Frühere Fassungen einer Datei (neueste zuerst, ohne die jetzige), mit Inhalt. */
async function olderVersions(drive, f) {
  const r = await gq(`/drives/${drive}/items/${f.id}/versions`).catch(() => ({ value: [] }))
  const all = (r.value || []).slice(1)
  const pick = new Set([...all.slice(0, MAX_ALT), ...[...all].sort((a, b) => (b.size || 0) - (a.size || 0)).slice(0, 3)])
  const out = []
  for (const v of all.filter((x) => pick.has(x))) {
    const list = await gq(`/drives/${drive}/items/${f.id}/versions/${encodeURIComponent(v.id)}/content`, { raw: true }).then(asJson).catch(() => null)
    if (istListe(list)) out.push({ id: v.id, at: v.lastModifiedDateTime, by: v.lastModifiedBy?.user?.displayName || '', size: v.size, list, stats: listStats(list) })
  }
  return { versions: out, count: all.length }
}

async function scan() {
  const s = S()
  if (s.running) return
  if (app.store?.kind !== 'sharepoint' || !sp()?.getToken) return toast('Nur im Betrieb mit SharePoint.')
  Object.assign(s, { running: true, error: '', text: 'Suche die Listen in SharePoint …', result: null, done: {} })
  renderNow()
  try {
    if (!sp().driveId) await app.store.init()
    const drive = sp().driveId
    const files = await listFiles(drive)
    let i = 0
    for (const f of files) {
      s.text = `Lese Liste ${++i} von ${files.length}: ${f.name} (mit früheren Fassungen) …`
      renderNow()
      f.list = await (f.url ? (sp().fetch || fetch)(f.url) : gq(`/drives/${drive}/items/${f.id}/content`, { raw: true })).then(asJson).catch(() => null)
      if (!istListe(f.list)) continue
      f.stats = listStats(f.list)
      Object.assign(f, await olderVersions(drive, f))
    }
    s.result = { at: new Date().toISOString(), files, groups: groupFiles(files) }
  } catch (err) {
    s.error = err.status === 404 ? `Den Ordner „${WZ_BASIS}“ gibt es in der Bibliothek nicht (oder dein Konto sieht ihn nicht).` : err.status === 403 ? `Dein Konto darf den Ordner „${WZ_BASIS}“ nicht lesen.` : err.message
  } finally {
    s.running = false
    s.text = ''
    renderNow()
  }
}

/** Plan je Gruppe: Hauptdatei ergänzt aus ihren früheren Fassungen und aus doppelten Dateien (samt deren Fassungen). */
function planFor(g) {
  const main = mainFile(g)
  const others = g.dateien.filter((f) => f !== main)
  const sources = [...(main.versions || []), ...others.flatMap((f) => [{ id: f.path, at: f.modified, list: f.list }, ...(f.versions || [])])]
  return { main, others, ...restorePlan(main.list, sources) }
}

/** Doppelte Zählstellen in einer Liste (gleiche Anschrift und Zählernummer). */
const doubleStellen = (l) => {
  const seen = new Map()
  let n = 0
  for (const s of l?.stellen || []) {
    const k = `${String(s.anschrift || '').toLowerCase().replace(/\s+/g, '')}|${String(s.zaehlerNr || '').replace(/\s+/g, '')}`
    if (k === '|') continue
    if (seen.has(k)) n++
    else seen.set(k, 1)
  }
  return n
}

async function repair(key) {
  const s = S()
  const g = s.result?.groups.find((x) => x.key === key)
  if (!g || !mayRepair()) return
  const p = planFor(g)
  if (!p.fehlend && !p.stellen) return toast('Hier fehlt nichts.')
  try {
    const drive = sp().driveId
    const list = { ...p.list, geaendert: new Date().toISOString() }
    const res = await gq(`/drives/${drive}/items/${p.main.id}/content`, { method: 'PUT', body: JSON.stringify(list, null, 2), headers: { 'Content-Type': 'application/json', ...(p.main.eTag ? { 'If-Match': p.main.eTag } : {}) } })
    Object.assign(p.main, { list, stats: listStats(list), eTag: res?.eTag || p.main.eTag, modified: list.geaendert })
    s.result.groups = groupFiles(s.result.files)
    s.done[key] = { fehlend: p.fehlend, stellen: p.stellen, at: list.geaendert }
    toast(`${g.ort} ${g.jahr}: ${p.fehlend} Stände${p.stellen ? ` und ${p.stellen} Zählstellen` : ''} zurückgeholt. Jetzt im Werkzeug „Jetzt abgleichen“.`)
  } catch (err) {
    toast(err.status === 412 ? 'Die Liste wurde inzwischen geändert. Bitte noch einmal „Prüfen“ und dann zurückholen.' : `Nicht gespeichert: ${err.message}`)
  }
  renderNow()
}

function q4(stats) {
  return QUARTALE.map((q) => `<td class="num">${stats ? stats.quartale[q] : '–'}</td>`).join('')
}

function view() {
  const s = S()
  const r = s.result
  const head = `<div class="section-head"><div><h2>Wasserzähler prüfen</h2><p>Liest alle Listen der Wasserzähler-Ablesung direkt aus SharePoint, samt früheren Fassungen. Zeigt je Ort und Jahr, wie viele Stände jetzt da sind, was früher mehr da war und ob eine Liste doppelt liegt. „Fehlende zurückholen“ füllt nur Lücken, nichts wird überschrieben.</p></div>
    <div class="actions"><button class="btn primary" data-action="wzp-scan" ${s.running ? 'disabled' : ''}>${r ? 'Neu prüfen' : 'Prüfen'}</button></div></div>`
  if (s.running) return `${head}<p class="note" role="status">${esc(s.text)}</p>`
  if (s.error) return `${head}<div class="banner warn-banner"><p>${esc(s.error)}</p></div>`
  if (!r) return `${head}<p class="muted">Dauert je nach Anzahl der Listen und Fassungen eine bis drei Minuten. Es wird nur gelesen, bis du bei einer Liste „Fehlende zurückholen“ tippst.</p>`
  const plans = r.groups.map((g) => ({ g, p: planFor(g) }))
  const missing = plans.filter((x) => x.p.fehlend || x.p.stellen)
  const doubles = plans.filter((x) => x.g.doppelt)
  const years = [...new Set(r.groups.map((g) => g.jahr))].sort().reverse()
  const sumYear = (y) => r.groups.filter((g) => g.jahr === y).reduce((a, g) => a + listStats(mainFile(g).list).gesamt, 0)
  const rows = plans
    .map(({ g, p }) => {
      const done = s.done[g.key]
      const ds = doubleStellen(p.main.list)
      const hint = [
        g.doppelt ? `<span class="pill warning">doppelt: ${g.dateien.length} Dateien</span>` : '',
        ds ? `<span class="pill warning">${ds} Zählstellen doppelt</span>` : '',
        done ? `<span class="pill ok">${done.fehlend} zurückgeholt</span>` : '',
      ].join(' ')
      const old = p.fehlend || p.stellen ? `<strong>${p.fehlend}</strong> Stände${p.stellen ? `, ${p.stellen} Zählstellen` : ''}<br><span class="muted small">aus ${p.quellen.map((x) => esc(when(x.at) || 'doppelter Datei')).slice(0, 3).join(', ')}${p.quellen.length > 3 ? ' …' : ''}</span>` : '<span class="muted">–</span>'
      return `<tr><td><strong>${esc(g.ort)}</strong>${g.bereich ? ` <span class="muted">(${esc(g.bereich)})</span>` : ''} ${hint}<br><span class="muted small">${esc(p.main.path.replace(`${WZ_BASIS}/`, ''))} · geändert ${esc(when(p.main.modified))}${p.main.by ? ` von ${esc(p.main.by)}` : ''} · ${p.main.count || 0} frühere Fassungen</span></td><td>${esc(g.jahr)}</td>${q4(p.main.stats)}<td>${old}</td><td>${(p.fehlend || p.stellen) && mayRepair() ? `<button class="btn small ${app.ui.confirm === `wzp:${g.key}` ? 'danger confirm' : 'primary'}" data-action="wzp-repair" data-key="${esc(g.key)}">${app.ui.confirm === `wzp:${g.key}` ? 'Wirklich zurückholen?' : 'Fehlende zurückholen'}</button>` : ''}</td></tr>`
    })
    .join('')
  return `${head}
    <div class="impact-stats tc-stats">${years.slice(0, 3).map((y) => `<div class="stat"><div class="label">Stände ${esc(y)}</div><div class="value">${sumYear(y)}</div><small class="muted">${r.groups.filter((g) => g.jahr === y).length} Listen</small></div>`).join('')}<div class="stat ${missing.length ? 'warn' : 'ok'}"><div class="label">Listen mit Lücken</div><div class="value">${missing.length}</div><small class="muted">in früheren Fassungen mehr da</small></div><div class="stat ${doubles.length ? 'warn' : 'ok'}"><div class="label">Doppelte Listen</div><div class="value">${doubles.length}</div></div></div>
    ${app.testMode ? '<div class="banner warn-banner"><p>Im Testbetrieb wird nur geprüft. Zurückholen geht nur im normalen Betrieb, weil die Wasserzähler-Listen echte Daten sind.</p></div>' : ''}
    <p class="muted">Geprüft ${esc(when(r.at))}: ${r.files.length} Dateien. Zurückholen speichert eine neue Fassung in SharePoint (im Versionsverlauf umkehrbar). Danach im Werkzeug „Wasserzähler-Ablesung“ auf „Jetzt abgleichen“ tippen.${doubles.length ? ' Bei doppelten Listen kommt alles in die Datei mit den meisten Ständen; die zweite Datei bleibt liegen.' : ''}</p>
    <div class="table-wrap"><table class="data wzp-table"><thead><tr><th>Ort</th><th>Jahr</th>${QUARTALE.map((q) => `<th class="num">${q}</th>`).join('')}<th>früher mehr da</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>`
}

registerView({
  id: 'wz-pruefen',
  order: 74,
  label: 'Wasserzähler prüfen',
  group: 'service',
  section: 'objekte',
  module: 'zaehler',
  noWeek: true,
  available: () => app.store?.kind === 'sharepoint' && (!app.access || !!app.access.all || canEdit('zaehler')),
  icon: '<path d="M12 3.5c3 4 5.5 7 5.5 10a5.5 5.5 0 0 1-11 0c0-3 2.5-6 5.5-10z"/><path d="m9.5 14 1.8 1.8 3.2-3.6"/>',
  text: 'Listen der Wasserzähler-Ablesung in SharePoint prüfen, Fehlendes aus früheren Fassungen zurückholen',
  render: view,
})

registerActions({
  'wzp-scan': () => scan(),
  'wzp-repair': (el) => {
    if (!mayRepair()) return toast('Zurückholen nur mit Recht auf die Wasserzähler-Ablesung.')
    if (!confirmStep(`wzp:${el.dataset.key}`)) return
    repair(el.dataset.key)
  },
})
