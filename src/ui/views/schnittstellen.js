// Schnittstellen (Einstellungen, nur Vollzugriff): alles auf einer Seite verbinden und testen. Oben, was andere Programme
// geschickt haben (ein Klick übernimmt es), dann die Verbindungen (KI, Google Maps, OpenRouteService, SMS, WhatsApp), die
// eigene Schnittstelle für andere Programme (api.php, Schlüssel mit Rechten) und was als Datei geht (Bank, Lohn, Steuer).
// Schlüssel liegen nur am Webspace (privat/, dienste.php und routing.php) und kommen nie zurück. Kürzel ss-

import { createTask } from '../../core/aufgaben.js'
import { addDays, mondayOf, todayISO } from '../../core/dates.js'
import { uniqueShort } from '../../core/importer.js'
import { caseFields, entrySummary, entryTargetId, example, KINDS, objectFields, READ_RIGHTS, RIGHTS, rightsText, signature, snapshot, taskFields, WRITE_RIGHTS } from '../../core/schnittstellen.js'
import { ACTIONS, app, closeModal, computeRange, confirmStep, ensureRange, openModal, persist, registerActions, registerModal, registerView, renderModal, renderModalKeepingInput, renderNow, toast } from '../context.js'
import { dienste, diensteVerfuegbar } from '../dienste.js'
import { google, ors, providerStatus } from '../matten-routing.js'
import { invalidateTodo, registerTodo } from '../modals/todo.js'
import { esc, ICON, modalFrame, options, val } from '../shared.js'
import { openObject } from './objekt-blatt.js'
import { addLead } from './vertrieb.js'

const fullAccess = () => !app.access || !!app.access.all
/** Stand vom Webspace: data = Verbindungen, entries = wartende Einträge, checks = Ergebnis der Tests, fresh = neuer Schlüssel. */
const S = { data: null, error: '', loading: false, at: 0, entries: [], checks: {}, busy: '' }
const PROVIDERS = {
  google: {
    p: google,
    name: 'Google Maps',
    pattern: /^AIza[0-9A-Za-z_-]{35}$/,
    bad: 'Der Schlüssel von Google hat 39 Zeichen und beginnt mit AIza.',
    steps: ['Auf console.cloud.google.com mit dem Firmenkonto ein Projekt mit Abrechnung anlegen.', 'Unter „APIs und Dienste“ die „Geocoding API“ und die „Routes API“ einschalten.', 'Einen API-Schlüssel erstellen und auf diese zwei beschränken.', 'Den Schlüssel hier einfügen.'],
    note: 'An Google gehen nur Adressen und Koordinaten, keine Namen. Die App stoppt bei der Monatsgrenze, damit die Gratis-Menge reicht.',
  },
  ors: {
    p: ors,
    name: 'OpenRouteService',
    pattern: /^\S{40,200}$/,
    bad: 'Der Schlüssel von OpenRouteService hat 40 bis 200 Zeichen ohne Leerzeichen.',
    steps: ['Auf openrouteservice.org kostenlos mit der Firmen-E-Mail registrieren.', 'Im Dashboard einen Schlüssel erzeugen und kopieren.', 'Den Schlüssel hier einfügen.'],
    note: 'Kostenlos, ohne Kreditkarte. Bitte beim Anbieter prüfen, ob die Gratis-Nutzung für Firmen erlaubt ist.',
  },
}
const SMS_WAYS = { handy: 'Eigenes Android-Handy (nur der SMS-Tarif)', seven: 'seven.io (Dienst, einige Cent je SMS)' }

const redraw = () => {
  if (app.ui.view === 'schnittstellen' && !app.ui.modal) renderNow()
}

// ---------------------------------------------------------------- Stand lesen

async function load() {
  if (S.loading || !diensteVerfuegbar()) return
  S.loading = true
  S.error = ''
  try {
    S.data = await dienste('verbindungen')
    S.entries = S.data.api.wartend ? (await dienste('api-eingang')).eintraege : []
  } catch (err) {
    S.error = err.message || 'Fehler'
  }
  S.loading = false
  S.at = Date.now()
  invalidateTodo()
  redraw()
}

// ---------------------------------------------------------------- Kopie für andere Programme, Eingang im Hintergrund

let syncing = false
/**
 * Wartende Einträge holen und die Kopie zum Lesen erneuern, wenn sich etwas geändert hat (kurz nach dem Start und alle
 * zehn Minuten, solange die App mit Vollzugriff offen ist). Ohne Schlüssel mit Leserecht geht nichts an den Webspace.
 */
export async function syncApi({ force = false } = {}) {
  if (syncing || !app.data || !fullAccess() || app.readOnly || app.testMode || !diensteVerfuegbar() || (typeof navigator !== 'undefined' && navigator.onLine === false)) return false
  syncing = true
  try {
    const r = await dienste('api-eingang')
    const before = S.entries.map((e) => e.id).join()
    S.entries = r.eintraege || []
    if (before !== S.entries.map((e) => e.id).join()) {
      invalidateTodo()
      if (!app.ui.modal) renderNow()
    }
    if (!r.lesbar?.length) return false
    let plan = null
    if (r.lesbar.includes('dienstplan')) {
      const from = addDays(mondayOf(todayISO()), -7)
      const to = addDays(from, 41)
      await ensureRange(from, to)
      plan = { ...computeRange(from, to), from, to }
    }
    const daten = snapshot(app.data, r.lesbar, { plan, mondayOf })
    const kennung = signature(daten)
    if (!force && kennung === r.kennung) return false
    await dienste('api-stand', { kennung, daten })
    return true
  } catch {
    return false // ohne Netz oder ohne api.php am Webspace: beim nächsten Mal wieder
  } finally {
    syncing = false
  }
}
if (typeof window !== 'undefined' && typeof setInterval === 'function') {
  setTimeout(() => syncApi(), 25e3)
  setInterval(() => syncApi(), 10 * 60e3)
}

// ---------------------------------------------------------------- Einträge übernehmen

/** Eintrag in die App übernehmen (feste Kennung: zweimal ergibt keinen zweiten). Liefert, wohin die Seite danach kann. */
function takeOver(entry) {
  const id = entryTargetId(entry)
  if (entry.art === 'anfragen') {
    addLead(caseFields(entry))
    return () => ACTIONS['vt-open']({ dataset: { id } })
  }
  if (entry.art === 'objekte') {
    const list = app.data.objects
    if (!list.some((o) => o.id === id)) list.push(objectFields(entry, { short: uniqueShort(entry.daten.name, list.map((o) => o.short), list.map((o) => o.name)), color: (list.length % 12) + 1 }))
    return () => openObject(id)
  }
  const items = ((app.data.aufgaben ||= { items: [] }).items ||= [])
  if (!items.some((t) => t.id === id)) items.push(createTask(taskFields(entry, new Set(app.data.objects.map((o) => o.id))), { by: app.user?.name || '', newId: () => id }))
  return () => ACTIONS.view({ dataset: { view: 'aufgaben' } })
}

async function finish(entry, stand) {
  S.entries = S.entries.filter((e) => e.id !== entry.id)
  if (S.data) S.data.api.wartend = S.entries.length
  invalidateTodo()
  renderNow()
  try {
    await dienste('api-erledigt', { ids: [{ id: entry.id, stand }] })
  } catch (err) {
    // bleibt am Webspace liegen; noch einmal übernehmen legt wegen der festen Kennung nichts doppelt an
    toast(`Am Webspace noch nicht erledigt: ${err.message}`)
  }
}

// ---------------------------------------------------------------- Seite

const pill = (ok, text) => `<span class="pill ${ok ? 'ok' : 'wait'}">${esc(text)}</span>`
const check = (id) => (S.checks[id] ? `<span class="ss-check ${S.checks[id].ok ? 'ok-text' : 'err-text'}" role="status">${esc(S.checks[id].text)}</span>` : '')

/** Eine Zeile: Name, wofür, Stand, Knöpfe. */
const row = ({ id, name, text, state, buttons = '' }) => `<li class="ss-row" id="ss-r-${id}">
    <span class="ss-what"><strong>${esc(name)}</strong><span class="muted">${esc(text)}</span>${check(id)}</span>
    <span class="ss-state">${state}</span><span class="ss-do">${buttons}</span></li>`
const btn = (action, label, data = '', cls = '') => `<button type="button" class="btn small ${cls}" data-action="${action}" ${data}>${label}</button>`

function connections(d) {
  const key = (x) => (x.eingerichtet ? pill(true, x.ende ? `Verbunden (…${x.ende})` : 'Verbunden') : pill(false, 'Nicht verbunden'))
  const connect = (x, action, data = '') => btn(action, x.eingerichtet ? 'Ändern' : 'Verbinden', data, x.eingerichtet ? '' : 'primary')
  const test = (id, on) => (on ? btn('ss-test', S.busy === id ? 'Testet …' : 'Testen', `data-id="${id}" ${S.busy ? 'disabled' : ''}`, 'ghost') : '')
  return [
    row({ id: 'm365', name: 'Microsoft 365', text: 'Anmeldung, Daten in SharePoint, E-Mail und Kalender', state: pill(true, 'Verbunden'), buttons: btn('ss-goto', 'Systemcheck', 'data-view="system"', 'ghost') }),
    row({ id: 'ki', name: 'KI (Claude von Anthropic)', text: 'Cleo, Dienstpläne erstellen, Belege lesen', state: d.ki.eingerichtet && !d.ki.aktiv ? pill(false, 'Ausgeschaltet') : key(d.ki), buttons: `${test('ki', d.ki.eingerichtet)}${connect(d.ki, 'ai-settings')}` }),
    row({ id: 'google', name: 'Google Maps', text: 'Adressen genau finden, echte Fahrzeiten. Die Karte beim Objekt geht auch ohne.', state: key(d.google), buttons: `${test('google', d.google.eingerichtet)}${connect(d.google, 'ss-provider', 'data-id="google"')}` }),
    row({ id: 'ors', name: 'OpenRouteService', text: 'Wie Google, kostenlos. Eines von beiden genügt.', state: key(d.ors), buttons: `${test('ors', d.ors.eingerichtet)}${connect(d.ors, 'ss-provider', 'data-id="ors"')}` }),
    row({ id: 'sms', name: 'SMS', text: d.sms.eingerichtet ? `Schnee-Alarm und Nachrichten, über ${d.sms.anbieter === 'seven' ? 'seven.io' : 'das eigene Handy'}` : 'Schnee-Alarm und Nachrichten aufs Handy', state: pill(d.sms.eingerichtet, d.sms.eingerichtet ? (d.sms.guthaben !== null && d.sms.guthaben !== undefined ? `Verbunden, Guthaben ${Number(d.sms.guthaben).toFixed(2).replace('.', ',')} €` : 'Verbunden') : 'Nicht verbunden'), buttons: connect(d.sms, 'ss-sms') }),
    row({ id: 'whatsapp', name: 'WhatsApp (Meta)', text: 'Schnee-Alarm per WhatsApp, mit einem Geschäftskonto von Meta', state: key(d.whatsapp), buttons: connect(d.whatsapp, 'wx-alarm-open') }),
  ].join('')
}

function apiKeys(d) {
  const list = d.api.schluessel
  if (!list.length) return '<p class="empty">Noch kein Programm verbunden. Für jedes Programm einen eigenen Schlüssel anlegen, z. B. „Homepage“.</p>'
  return `<ul class="ss-list">${list
    .map((k) => {
      const del = `ss-key-del:${k.id}`
      return `<li class="ss-row" id="ss-k-${esc(k.id)}"><span class="ss-what"><strong>${esc(k.name)}</strong><span class="muted">${esc(rightsText(k.rechte))}</span><span class="muted">${k.zuletzt ? `zuletzt benutzt am ${esc(new Date(k.zuletzt).toLocaleString('de-AT', { dateStyle: 'short', timeStyle: 'short' }))}` : 'noch nie benutzt'}</span></span>
        <span class="ss-state">${pill(k.aktiv, k.aktiv ? `Aktiv (…${k.ende})` : 'Ausgeschaltet')}</span>
        <span class="ss-do">${btn('ss-doc', 'Anleitung', `data-id="${esc(k.id)}"`, 'ghost')}${btn('ss-key-toggle', k.aktiv ? 'Ausschalten' : 'Einschalten', `data-id="${esc(k.id)}"`)}${btn('ss-key-del', app.ui.confirm === del ? 'Wirklich löschen?' : 'Löschen', `data-id="${esc(k.id)}"`, app.ui.confirm === del ? 'danger confirm' : 'ghost')}</span></li>`
    })
    .join('')}</ul>`
}

function inbox() {
  if (!S.entries.length) return ''
  return `<section class="card ss-inbox"><h3>Eingang (${S.entries.length})</h3><p class="note">Das haben andere Programme geschickt. Erst mit „Übernehmen“ kommt es in die App.</p><ul class="ss-list">${S.entries
    .map((e) => {
      const s = entrySummary(e)
      const drop = `ss-drop:${e.id}`
      return `<li class="ss-row" id="ss-e-${esc(e.id)}"><span class="ss-what"><strong>${esc(s.title)}</strong><span class="muted">${esc([`${KINDS[e.art]?.one || e.art} von ${e.von || 'unbekannt'}`, new Date(e.at).toLocaleString('de-AT', { dateStyle: 'short', timeStyle: 'short' })].join(', '))}</span>${s.lines.length ? `<span>${esc(s.lines.join(' · '))}</span>` : ''}${s.text ? `<span class="ss-text">${esc(s.text)}</span>` : ''}</span>
        <span class="ss-do">${btn('ss-take', 'Übernehmen', `data-id="${esc(e.id)}"`, 'primary')}${btn('ss-drop', app.ui.confirm === drop ? 'Wirklich verwerfen?' : 'Verwerfen', `data-id="${esc(e.id)}"`, app.ui.confirm === drop ? 'danger confirm' : 'ghost')}</span></li>`
    })
    .join('')}</ul></section>`
}

const FILES = [
  { name: 'Bank', text: 'Kontoauszug einlesen (camt.053, CSV), Zahlungen als SEPA-Datei', view: 'fakturierung', tab: 'bank' },
  { name: 'Lohnverrechnung', text: 'Stunden und Zulagen für BMD und RZL', view: 'payroll' },
  { name: 'Steuerberatung', text: 'Belege und Listen eines Zeitraums als ein Paket', action: 'stb-open' },
  { name: 'E-Rechnung', text: 'ebInterface für Bund und große Kunden, je Rechnung', view: 'fakturierung', tab: 'rechnungen' },
]

function filesSection() {
  const rows = FILES.map((f) => `<li class="ss-row"><span class="ss-what"><strong>${esc(f.name)}</strong><span class="muted">${esc(f.text)}</span></span><span class="ss-state"></span><span class="ss-do">${f.action ? btn(f.action, 'Öffnen') : btn('ss-goto', 'Öffnen', `data-view="${f.view}" ${f.tab ? `data-tab="${f.tab}"` : ''}`)}</span></li>`).join('')
  return `<section class="card"><h3>Als Datei, ohne Schlüssel</h3><p class="note">Hier tauscht man Dateien aus. Eine direkte Verbindung zur Bank braucht einen eigenen Vertrag mit einem Anbieter.</p><ul class="ss-list">${rows}</ul></section>`
}

function page() {
  const head = '<div class="section-head"><div><h2>Schnittstellen</h2><p>Hier wird die App mit anderen Diensten verbunden. Schlüssel liegen nur am Webspace und werden nie wieder angezeigt.</p></div></div>'
  if (!fullAccess()) return `${head}<p class="empty">Nur mit Vollzugriff.</p>`
  if (!diensteVerfuegbar()) return `${head}<div class="banner"><p>Verbinden geht, sobald die App mit SharePoint läuft. In dieser Ansicht mit Beispieldaten ist nichts verbunden.</p></div>${filesSection()}`
  if (!S.at && !S.loading) load()
  if (S.error && !S.data) return `${head}<div class="banner warn-banner" role="alert"><p>${esc(S.error)}</p></div><div class="actions">${btn('ss-reload', `${ICON.refresh} Neu laden`)}</div>${filesSection()}`
  const d = S.data
  if (!d) return `${head}<p class="muted" role="status">Stand wird gelesen …</p>`
  const hooks = d.webhooks.ziele
  return `${head}
    ${S.error ? `<div class="banner warn-banner" role="alert"><p>${esc(S.error)}</p></div>` : ''}
    ${d.beschreibbar ? '' : '<div class="banner warn-banner" role="alert"><p>Der Ordner privat/ am Webspace ist nicht beschreibbar. Ohne ihn kann nichts gespeichert werden.</p></div>'}
    ${inbox()}
    <section class="card"><h3>Verbindungen</h3><ul class="ss-list">${connections(d)}</ul></section>
    <section class="card"><div class="ss-head"><h3>Andere Programme</h3>${btn('ss-key-new', `${ICON.plus} Programm verbinden`, '', 'primary')}</div>
      <p class="note">Homepage, Zeiterfassung, Buchhaltung, Make oder Zapier: Jedes Programm bekommt einen Schlüssel und darf nur, was angehakt ist.</p>
      ${apiKeys(d)}
      <ul class="ss-list">${row({ id: 'webhooks', name: 'Webhooks', text: 'Die App meldet von selbst, wenn etwas passiert, z. B. an Power Automate, Make oder Zapier', state: pill(hooks.some((z) => z.aktiv), hooks.length ? `${hooks.length} ${hooks.length === 1 ? 'Ziel' : 'Ziele'}` : 'Kein Ziel'), buttons: btn('ss-goto', 'Öffnen', 'data-view="automationen"') })}</ul></section>
    ${filesSection()}`
}

// ---------------------------------------------------------------- Dialoge

/** Schlüssel von Google bzw. OpenRouteService: ein Feld, kurze Anleitung. */
registerModal('ss-provider', (c, m) => {
  const x = PROVIDERS[m.id]
  const st = S.data?.[m.id] || {}
  const del = `ss-provider-del:${m.id}`
  return modalFrame({
    title: `${x.name} verbinden`,
    body: `<ol class="ss-steps">${x.steps.map((s) => `<li>${esc(s)}</li>`).join('')}</ol>
      <label class="field wide"><span>Schlüssel</span><input type="password" id="ss-pkey" autocomplete="off" spellcheck="false" placeholder="${st.eingerichtet ? `gespeichert, endet auf …${esc(st.ende)}` : ''}"></label>
      ${m.error ? `<p class="err-text" role="alert">${esc(m.error)}</p>` : ''}<p class="note">${esc(x.note)}</p>`,
    foot: `${st.eingerichtet ? btn('ss-provider-del', app.ui.confirm === del ? 'Wirklich trennen?' : 'Trennen', '', app.ui.confirm === del ? 'danger confirm' : 'ghost') : '<span></span>'}<div class="actions"><button class="btn" data-action="close-modal">Abbrechen</button><button class="btn primary" data-action="ss-provider-save">Speichern und testen</button></div>`,
  })
})

registerModal('ss-sms', (c, m) => {
  const st = S.data?.sms || {}
  const way = m.way || st.anbieter || 'handy'
  const same = st.eingerichtet && st.anbieter === way
  const fields =
    way === 'seven'
      ? `<label class="field wide"><span>Schlüssel von seven.io</span><input type="password" id="ss-sms-key" autocomplete="off" placeholder="${same ? `gespeichert, endet auf …${esc(st.schluesselEnde || '')}` : ''}"></label>
        <label class="field wide"><span>Absender</span><input type="text" id="ss-sms-sender" maxlength="20" value="${esc(same ? st.absender || '' : '')}" placeholder="höchstens 11 Zeichen, leer: Nummer des Dienstes"></label>`
      : `<label class="field"><span>Benutzername</span><input type="text" id="ss-sms-user" autocomplete="off" value="${esc(same ? st.benutzer || '' : '')}"></label>
        <label class="field"><span>Passwort</span><input type="password" id="ss-sms-pass" autocomplete="off" placeholder="${same ? 'gespeichert' : ''}"></label>`
  const help = way === 'seven' ? 'Auf seven.io ein Konto anlegen, Guthaben laden und unter „Entwickler“ einen Schlüssel erzeugen.' : 'Auf einem Android-Handy mit SIM-Karte die App „SMS Gateway for Android“ installieren und „Cloud Server“ einschalten. Benutzername und Passwort stehen dann in der App.'
  const del = 'ss-sms-del'
  return modalFrame({
    title: 'SMS verbinden',
    body: `<div class="form-grid"><label class="field wide"><span>Womit senden?</span><select id="ss-sms-way" data-change="ss-sms-way">${options(Object.entries(SMS_WAYS), way)}</select></label>${fields}</div><p class="note">${esc(help)}</p>
      ${m.error ? `<p class="err-text" role="alert">${esc(m.error)}</p>` : ''}
      ${st.eingerichtet ? `<div class="ss-probe"><label class="field"><span>Probe-SMS an</span><input type="tel" id="ss-sms-to" placeholder="+43 664 1234567"></label><button class="btn" data-action="ss-sms-test">Probe senden</button></div>${m.info ? `<p class="ok-text" role="status">${esc(m.info)}</p>` : ''}` : ''}`,
    foot: `${st.eingerichtet ? btn('ss-sms-del', app.ui.confirm === del ? 'Wirklich trennen?' : 'Trennen', '', app.ui.confirm === del ? 'danger confirm' : 'ghost') : '<span></span>'}<div class="actions"><button class="btn" data-action="close-modal">Schließen</button><button class="btn primary" data-action="ss-sms-save">Speichern</button></div>`,
  })
})

const rightBoxes = (rights, picked) => rights.map(([id, name, hint]) => `<label class="check ss-right"><input type="checkbox" name="ss-right" value="${id}" ${picked.includes(id) ? 'checked' : ''}><span><strong>${esc(name)}</strong> <span class="muted">${esc(hint)}</span></span></label>`).join('')
const baseUrl = () => new URL('api.php', location.href).href.split(/[?#]/)[0]

/** Ein Programm verbinden: Name und Häkchen; danach zeigt derselbe Dialog einmal den Schlüssel. */
registerModal('ss-key', (c, m) => {
  if (m.key) {
    return modalFrame({
      title: `Schlüssel für „${m.name}“`,
      body: `<p>Diesen Schlüssel jetzt im anderen Programm eintragen. <strong>Er wird nur dieses eine Mal angezeigt.</strong></p>
        <div class="ss-copy"><code id="ss-new-key">${esc(m.key)}</code>${btn('ss-copy', `${ICON.copy} Kopieren`, 'data-copy="ss-new-key"')}</div>${howTo(m.rights, m.key)}`,
      foot: '<span></span><div class="actions"><button class="btn primary" data-action="close-modal">Fertig, Schlüssel ist eingetragen</button></div>',
      wide: true,
    })
  }
  return modalFrame({
    title: 'Programm verbinden',
    body: `<label class="field wide"><span>Name des Programms</span><input type="text" id="ss-key-name" maxlength="60" value="${esc(m.name || '')}" placeholder="z. B. Homepage"></label>
      <fieldset class="ss-rights"><legend>Darf schicken</legend>${rightBoxes(WRITE_RIGHTS, m.rights || [])}</fieldset>
      <fieldset class="ss-rights"><legend>Darf lesen</legend>${rightBoxes(READ_RIGHTS, m.rights || [])}</fieldset>
      ${m.error ? `<p class="err-text" role="alert">${esc(m.error)}</p>` : ''}
      <p class="note">Was ein Programm schickt, wartet hier im Eingang, bis es jemand übernimmt. Löhne, Krankenstände, Zutrittscodes und Rechnungen gibt die Schnittstelle nicht heraus.</p>`,
    foot: '<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="ss-key-save">Schlüssel erstellen</button></div>',
  })
})

/** Adresse, Kopf und ein Beispiel je Recht. */
function howTo(rights, key) {
  const base = baseUrl()
  return `<h4>So wird es eingetragen</h4>
    <dl class="ss-how"><dt>Adresse</dt><dd><code>${esc(base)}/v1/…</code></dd><dt>Kopfzeile</dt><dd><code>X-Api-Key</code> mit dem Schlüssel</dd><dt>Format</dt><dd>JSON, beim Schicken auch Formularfelder</dd></dl>
    ${RIGHTS.filter(([id]) => rights.includes(id))
      .map(([id, name]) => `<div class="ss-ex"><div class="ss-head"><strong>${esc(name)} ${id.startsWith('lesen') ? 'lesen' : 'schicken'}</strong>${btn('ss-copy', `${ICON.copy} Kopieren`, `data-copy="ss-ex-${id.replace('.', '-')}"`, 'ghost')}</div><pre id="ss-ex-${id.replace('.', '-')}">${esc(example(id, base, key))}</pre></div>`)
      .join('')}
    <p class="note">Den Schlüssel nie in den sichtbaren Teil einer Homepage (HTML, JavaScript) schreiben, sonst kann ihn jeder lesen. Das Formular schickt an den eigenen Server, und der ruft die Adresse auf. Mit „fremdId“ entsteht derselbe Eintrag nicht zweimal.</p>`
}

registerModal(
  'ss-doc',
  (c, m) => {
    const k = S.data?.api.schluessel.find((x) => x.id === m.id)
    return modalFrame({ title: `Anleitung für „${k?.name || ''}“`, body: `<p>Diese Seite kann an die Person gehen, die das andere Programm betreut. Der Schlüssel endet auf …${esc(k?.ende || '')}. Ist er verloren, einen neuen anlegen und den alten löschen.</p>${howTo(k?.rechte || [])}`, foot: '<span></span><div class="actions"><button class="btn" data-action="close-modal">Schließen</button></div>', wide: true })
  },
)

registerView({
  id: 'schnittstellen',
  order: 128,
  label: 'Schnittstellen',
  group: 'stamm',
  module: 'verwaltung',
  noWeek: true,
  available: fullAccess,
  icon: '<path d="M9 3.5v4M15 3.5v4M6.5 7.5h11v4a5.5 5.5 0 0 1-11 0z"/><path d="M12 17v3.5"/>',
  text: 'KI, Karten, SMS und andere Programme verbinden',
  render: page,
})

registerTodo({
  id: 'schnittstellen',
  module: 'verwaltung',
  title: 'Von anderen Programmen',
  compute: () => (fullAccess() ? S.entries.map((e) => ({ id: e.id, title: entrySummary(e).title, art: e.art, von: e.von })) : []),
  render: (items) =>
    `<div class="todo-item"><span class="flag info">${items.length}</span><div class="todo-text"><strong>${items.length === 1 ? 'Ein neuer Eintrag' : `${items.length} neue Einträge`}</strong><br><span class="muted">${esc(
      items
        .slice(0, 3)
        .map((i) => `${KINDS[i.art]?.one || ''}: ${i.title}`)
        .join(', '),
    )}</span></div><div class="actions"><button class="btn small primary" data-action="ss-goto" data-view="schnittstellen">Ansehen</button></div></div>`,
})

// ---------------------------------------------------------------- Aktionen

/** Fehler im offenen Dialog zeigen (Eingaben bleiben). */
const fail = (m, text) => {
  m.error = text
  renderModalKeepingInput()
}

/** Verbindung prüfen; das Ergebnis steht in der Zeile. */
async function runTest(id) {
  S.busy = id
  redraw()
  try {
    if (id === 'ki') {
      const { kiSend } = await import('../../ai/client.js')
      await kiSend({ messages: [{ role: 'user', content: 'Antworte nur mit: ok' }] }, { maxTokens: 1024 })
      S.checks[id] = { ok: true, text: 'Funktioniert: Claude hat geantwortet.' }
    } else {
      const { p } = PROVIDERS[id]
      await providerStatus(p)
      const hit = await p.geocode('Residenzplatz 1, 5020 Salzburg')
      S.checks[id] = hit ? { ok: true, text: `Funktioniert: „Residenzplatz 1, 5020 Salzburg“ gefunden.` } : { ok: false, text: 'Antwortet, findet aber die Testadresse nicht.' }
    }
  } catch (err) {
    S.checks[id] = { ok: false, text: err.message || 'Fehler' }
  }
  S.busy = ''
  redraw()
}

registerActions({
  'ss-goto': (el) => {
    closeModal()
    ACTIONS.view({ dataset: { view: el.dataset.view } })
    if (el.dataset.tab) ACTIONS['fak-tab']?.({ dataset: { v: el.dataset.tab } })
  },
  'ss-reload': () => {
    S.at = 0
    renderNow()
  },
  'ss-copy': async (el) => {
    try {
      await navigator.clipboard.writeText(document.getElementById(el.dataset.copy)?.textContent || '')
      toast('Kopiert.')
    } catch {
      toast('Kopieren nicht möglich. Bitte den Text markieren.')
    }
  },
})

const only = (fn) => (el) => (fullAccess() ? fn(el) : toast('Nur mit Vollzugriff.'))
const own = (type, fn) =>
  only(async (el) => {
    const m = app.ui.modal
    if (m?.type === type) await fn(m, el)
  })

registerActions(
  {
    'ss-test': only((el) => runTest(el.dataset.id)),
    'ss-provider': only((el) => openModal({ type: 'ss-provider', id: el.dataset.id })),
    'ss-provider-save': own('ss-provider', async (m) => {
      const x = PROVIDERS[m.id]
      const key = val('ss-pkey').trim()
      if (!key) return fail(m, 'Bitte den Schlüssel einfügen.')
      if (!x.pattern.test(key)) return fail(m, x.bad)
      try {
        await x.p.setup({ schluessel: key })
      } catch (err) {
        return fail(m, `Nicht gespeichert: ${err.message}`)
      }
      closeModal()
      await load()
      await runTest(m.id)
    }),
    'ss-provider-del': own('ss-provider', async (m) => {
      if (!confirmStep(`ss-provider-del:${m.id}`, renderModalKeepingInput)) return
      try {
        await PROVIDERS[m.id].p.setup({ entfernen: true })
      } catch (err) {
        return fail(m, err.message)
      }
      delete S.checks[m.id]
      closeModal()
      toast(`${PROVIDERS[m.id].name} getrennt.`)
      await load()
    }),
    'ss-sms': only(() => openModal({ type: 'ss-sms' })),
    'ss-sms-way': own('ss-sms', (m, el) => {
      Object.assign(m, { way: el.value, error: '', info: '' })
      renderModal()
    }),
    'ss-sms-save': own('ss-sms', async (m) => {
      const way = val('ss-sms-way')
      try {
        S.data = await dienste('sms-einrichten', way === 'seven' ? { anbieter: way, schluessel: val('ss-sms-key').trim(), absender: val('ss-sms-sender').trim() } : { anbieter: way, benutzer: val('ss-sms-user').trim(), passwort: val('ss-sms-pass').trim() })
      } catch (err) {
        return fail(m, err.message)
      }
      Object.assign(m, { error: '', info: 'Gespeichert. Jetzt eine Probe-SMS senden.' })
      renderNow()
      renderModal()
    }),
    'ss-sms-test': own('ss-sms', async (m) => {
      const to = val('ss-sms-to').trim()
      if (!to) return fail(m, 'Bitte eine Handynummer mit Ländervorwahl eintragen, z. B. +43 664 1234567.')
      try {
        S.data = await dienste('sms-test', { an: to })
      } catch (err) {
        m.info = ''
        return fail(m, err.message)
      }
      Object.assign(m, { error: '', info: 'Probe-SMS gesendet.' })
      renderModalKeepingInput()
    }),
    'ss-sms-del': own('ss-sms', async (m) => {
      if (!confirmStep('ss-sms-del', renderModalKeepingInput)) return
      try {
        S.data = await dienste('sms-einrichten', { entfernen: true })
      } catch (err) {
        return fail(m, err.message)
      }
      closeModal()
      toast('SMS getrennt.')
      renderNow()
    }),
    'ss-key-new': only(() => {
      openModal({ type: 'ss-key', rights: [] })
      document.getElementById('ss-key-name')?.focus()
    }),
    'ss-key-save': own('ss-key', async (m) => {
      m.name = val('ss-key-name').trim()
      m.rights = [...document.querySelectorAll('input[name="ss-right"]:checked')].map((x) => x.value)
      try {
        const r = await dienste('api-schluessel', { neu: { name: m.name, rechte: m.rights } })
        m.key = r.neuerSchluessel
        S.data = r
        delete S.data.neuerSchluessel
      } catch (err) {
        return fail(m, err.message)
      }
      m.error = ''
      renderNow() // die Liste hinter dem Dialog
      renderModal()
      if (m.rights.some((r) => r.startsWith('lesen.'))) syncApi({ force: true })
    }),
    'ss-doc': only((el) => openModal({ type: 'ss-doc', id: el.dataset.id })),
    'ss-key-toggle': only(async (el) => {
      const k = S.data?.api.schluessel.find((x) => x.id === el.dataset.id)
      if (!k) return
      try {
        S.data = await dienste('api-schluessel', { aendern: { id: k.id, aktiv: !k.aktiv } })
        toast(`„${k.name}“ ${k.aktiv ? 'ausgeschaltet' : 'eingeschaltet'}.`)
        if (!k.aktiv) syncApi()
      } catch (err) {
        toast(err.message)
      }
      renderNow()
    }),
    'ss-key-del': only(async (el) => {
      if (!confirmStep(`ss-key-del:${el.dataset.id}`)) return
      try {
        S.data = await dienste('api-schluessel', { loeschen: el.dataset.id })
        toast('Schlüssel gelöscht. Das Programm hat keinen Zugang mehr.')
      } catch (err) {
        toast(err.message)
      }
      renderNow()
    }),
    'ss-take': only(async (el) => {
      const entry = S.entries.find((e) => e.id === el.dataset.id)
      if (!entry) return
      const open = takeOver(entry)
      persist()
      toast(`${KINDS[entry.art]?.one || 'Eintrag'} übernommen.`)
      await finish(entry, 'uebernommen')
      if (!S.entries.length) open()
    }),
    'ss-drop': only(async (el) => {
      const entry = S.entries.find((e) => e.id === el.dataset.id)
      if (!entry || !confirmStep(`ss-drop:${entry.id}`)) return
      await finish(entry, 'verworfen')
    }),
  },
  { edit: 'verwaltung' },
)
