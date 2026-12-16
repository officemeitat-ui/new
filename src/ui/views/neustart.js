// Neu beginnen (nur Vollzugriff, Verwaltung → „Neu beginnen“): Daten aus der Testphase zurücksetzen. Je Bereich wählen,
// was bleibt (Wasserzähler und Einstellungen bleiben immer), „Umfang ermitteln“ liest die Dateien und zeigt je Bereich die
// Einträge, dann: Datensicherung von heute (Pflicht), „neu beginnen“ eintippen, ausführen. Danach lädt die App neu.
// Geschrieben wird mit eTag (hat inzwischen jemand gespeichert: Fehler statt Überschreiben); PDFs und Fotos bleiben.
// Rechenkern: core/neustart.js. Kürzel neu-.

import { auditEvent, appendAudit, auditYearPath } from '../../core/audit.js'
import { todayISO } from '../../core/dates.js'
import { NEU_BEREICHE, NEU_WORT, neuBereichsText, neuBereit, neuBestaetigt, neuPlan, neuVorgabe, neuZuLesen } from '../../core/neustart.js'
import { sichRechte } from '../../core/sicherung.js'
import { app, registerActions, registerView, renderNow, toast } from '../context.js'
import { esc, ICON } from '../shared.js'

const VIEW = 'neustart'
const PARALLEL = 4
const BERICHT_KEY = 'cleanos.neustart.bericht'
// Zustand dieser Sitzung (nichts davon wird gespeichert, außer dem Vermerk beim Ausführen)
const S = { behalten: neuVorgabe(), versendete: true, lesen: false, fehler: '', liste: null, docs: null, wort: '', lauf: null, bericht: null, neuLaden: false }

const mayUse = () => sichRechte(app.access).backup && !app.readOnly
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`
const message = (err) => String(err?.message || err || 'Fehler')

function redraw() {
  if (app.ui.view === VIEW && !app.ui.modal) renderNow()
}

/** SharePoint direkt bzw. die Ablage dieses Browsers: liste() → [{ path, size }] ab dem App-Ordner. */
function ablage() {
  const sp = app.store?.remote || app.store
  if (sp?.kind === 'sharepoint' && typeof sp.listTree === 'function') {
    const base = sp.folder
    return { art: 'SharePoint', ordner: base, liste: async () => (await sp.listTree(base, { depth: 12, skip: ['_Sicherung'] })).map((f) => ({ path: f.path.slice(base.length + 1), size: f.size || 0 })) }
  }
  const ls = app.store
  if (!ls || typeof ls.list !== 'function') return null
  return { art: 'Browser', ordner: 'dieser Browser', liste: async () => (await ls.list('')).map((path) => ({ path, size: 0 })) }
}

const plan = () => (S.liste && S.docs ? neuPlan({ dateien: S.liste, docs: S.docs, behalten: S.behalten, optionen: { versendete: S.versendete } }) : null)

async function ermitteln() {
  const a = ablage()
  if (!a || S.lesen || S.lauf) return
  S.lesen = true
  S.fehler = ''
  redraw()
  try {
    // Ungespeichertes zuerst speichern: der Plan soll den Stand in der Ablage zeigen
    await app.service?.flush?.().catch(() => {})
    const liste = await a.liste()
    const docs = {}
    const pfade = neuZuLesen(liste)
    const queue = [...pfade]
    const worker = async () => {
      while (queue.length) {
        const path = queue.shift()
        const got = await app.store.read(path)
        if (got) docs[path] = { doc: got.data, etag: got.etag }
      }
    }
    await Promise.all(Array.from({ length: PARALLEL }, worker))
    S.liste = liste
    S.docs = docs
  } catch (err) {
    S.fehler = `Dateien nicht lesbar: ${message(err)}`
  }
  S.lesen = false
  redraw()
}

/** Ausführen: Felder leeren (mit eTag), Dateien löschen, Vermerk ins Protokoll, Bericht merken, neu laden. */
async function ausfuehren() {
  const a = ablage()
  const today = todayISO()
  if (!a || S.lauf || !S.docs) return
  if (!neuBereit(app.data?.settings?.sicherung, today).ok) return toast('Bitte zuerst eine Datensicherung von heute herunterladen.')
  if (!neuBestaetigt(S.wort)) return toast(`Bitte zur Bestätigung „${NEU_WORT}“ eintippen.`)
  await app.service?.flush?.().catch(() => {})
  if (app.service?.hasPendingChanges?.()) return toast('Es gibt noch nicht gespeicherte Änderungen (ohne Verbindung?). Bitte warten, bis alles gespeichert ist.')
  const at = new Date().toISOString()
  const weg = NEU_BEREICHE.filter((b) => !b.fest && !S.behalten.has(b.id)).map((b) => b.id)
  const vermerk = { at, by: app.user?.name || '', zurueckgesetzt: weg, behalten: [...S.behalten], versendeteBehalten: S.versendete }
  const p = neuPlan({ dateien: S.liste, docs: S.docs, behalten: S.behalten, optionen: { versendete: S.versendete }, vermerk })
  // Während des Zurücksetzens nichts aus dem Arbeitsspeicher speichern (er hält noch den alten Stand)
  const wasReadOnly = app.readOnly
  app.readOnly = true
  clearTimeout(app.service?.timer)
  const lauf = (S.lauf = { total: p.schreiben.length + p.loeschen.length, done: 0, fehler: [] })
  redraw()
  const schritt = async (fn, path) => {
    try {
      await fn()
    } catch (err) {
      lauf.fehler.push({ path, fehler: err?.name === 'ConflictError' ? 'inzwischen von jemandem geändert – bitte „Umfang ermitteln“ und noch einmal' : message(err) })
    }
    lauf.done++
    redraw()
  }
  // erst die Module, die Stammdaten mit dem Vermerk zuletzt (neuPlan sortiert so)
  for (const w of p.schreiben) await schritt(() => app.store.write(w.path, w.doc, w.etag ?? undefined), w.path)
  const queue = [...p.loeschen]
  const worker = async () => {
    while (queue.length) {
      const x = queue.shift()
      await schritt(() => app.store.remove(x.path), x.path)
    }
  }
  await Promise.all(Array.from({ length: PARALLEL }, worker))
  // Änderungsprotokoll (Stammdaten): die Datei dieses Jahres lesen, Vermerk anhängen
  try {
    const path = auditYearPath('auditDaten', at.slice(0, 4))
    const got = await app.store.read(path).catch(() => null)
    const doc = got?.data || { schema: 1, entries: [] }
    const text = `Zurückgesetzt: ${neuBereichsText(weg) || 'nichts'}. ${p.weg.eintraege} Einträge, ${p.weg.dateien} Dateien${lauf.fehler.length ? `, ${lauf.fehler.length} Fehler` : ''}.`
    doc.entries = appendAudit(doc.entries || [], [auditEvent({ at, who: { name: app.user?.name || '', email: app.user?.email || '' }, area: 'System', what: 'Neu beginnen', label: 'Daten zurückgesetzt', text })])
    await app.store.write(path, doc, got?.etag ?? undefined)
  } catch {
    /* Protokoll ist nur ein Zusatz: der Vermerk steht auch in den Einstellungen */
  }
  const bericht = { at, weg: p.weg, bleibenBelege: p.bleibenBelege, anhaenge: p.anhaenge, zurueckgesetzt: weg, fehler: lauf.fehler.slice(0, 50), nFehler: lauf.fehler.length }
  try {
    sessionStorage.setItem(BERICHT_KEY, JSON.stringify(bericht))
  } catch {
    /* ohne sessionStorage: Bericht nur bis zum Neuladen */
  }
  S.bericht = bericht
  S.lauf = null
  redraw()
  if (lauf.fehler.length) {
    // mit Fehlern nicht von selbst neu laden: erst lesen, dann „Neu laden“
    app.readOnly = wasReadOnly
    return
  }
  S.neuLaden = true
  redraw()
  toast('Fertig. Die App lädt neu …')
  app.unloadOk = true
  setTimeout(() => location.reload(), 1500)
}

// ---------------------------------------------------------------- Ansicht

function bereicheBlock(p) {
  const rows = NEU_BEREICHE.map((b) => {
    const z = p?.bereiche?.[b.id]
    const inhalt = !p || b.fest ? '' : [z.eintraege ? plural(z.eintraege, 'Eintrag', 'Einträge') : '', z.dateien ? plural(z.dateien, 'Datei', 'Dateien') : ''].filter(Boolean).join(', ') || 'leer'
    const keep = b.fest || S.behalten.has(b.id)
    const state = b.fest ? '<span class="pill ok">bleibt immer</span>' : keep ? '<span class="pill ok">bleibt</span>' : '<span class="pill warning">wird geleert</span>'
    return `<tr class="${keep ? '' : 'neu-weg'}"><td><label class="check"><input type="checkbox" data-change="neu-wahl" value="${b.id}" ${keep ? 'checked' : ''} ${b.fest || S.lauf ? 'disabled' : ''} aria-label="${esc(b.label)} behalten"><span><strong>${esc(b.label)}</strong><br><small class="muted">${esc(b.text)}</small></span></label></td><td>${state}</td><td class="num">${esc(inhalt)}</td></tr>`
  }).join('')
  return `<div class="table-wrap"><table class="neu-table"><thead><tr><th>Bereich (Häkchen = bleibt)</th><th>Beim Ausführen</th><th class="num">Jetzt drin</th></tr></thead><tbody>${rows}</tbody></table></div>
    <label class="check neu-opt"><input type="checkbox" data-change="neu-versendete" ${S.versendete ? 'checked' : ''} ${S.lauf ? 'disabled' : ''}><span>Rechnungen mit Nummer, die schon an Kunden gingen, behalten <small class="muted">(Aufbewahrungspflicht 7 Jahre; Häkchen nur entfernen, wenn alles nur Test war)</small></span></label>`
}

function umfangBlock(a, p) {
  if (S.lesen) return '<p class="muted" role="status">Dateien werden gelesen …</p>'
  const err = S.fehler ? `<div class="banner warn-banner" role="alert"><p>${esc(S.fehler)}</p></div>` : ''
  if (!p) return `${err}<div class="actions"><button class="btn primary" data-action="neu-ermitteln">${ICON.search} Umfang ermitteln</button></div><p class="note">Liest die Dateien in ${esc(a.ordner)} und zeigt je Bereich, was drin ist. Es wird noch nichts verändert.</p>`
  const unbekannt = p.unbekannt.length ? ` ${plural(p.unbekannt.length, 'weitere Datei bleibt', 'weitere Dateien bleiben')} unberührt (keinem Bereich zugeordnet).` : ''
  return `${err}<div class="banner ${p.weg.eintraege || p.weg.dateien ? 'warn-banner' : ''} neu-summe" role="status"><p><strong>Beim Ausführen:</strong> ${p.weg.eintraege || p.weg.dateien ? `${plural(p.weg.eintraege, 'Eintrag wird', 'Einträge werden')} geleert und ${plural(p.weg.dateien, 'Datei wird', 'Dateien werden')} gelöscht.` : 'nichts zu tun – alles bleibt.'}${p.bleibenBelege ? ` ${plural(p.bleibenBelege, 'Beleg bleibt', 'Belege bleiben')} (übernommen oder versendet).` : ''} PDFs und Fotos (${p.anhaenge}) bleiben in der Ablage.${unbekannt}</p></div>
    <div class="actions"><button class="btn" data-action="neu-ermitteln">${ICON.refresh} Neu ermitteln</button></div>`
}

function ausfuehrenBlock(p, today) {
  if (!p) return '<p class="muted">Zuerst den Umfang ermitteln.</p>'
  const bereit = neuBereit(app.data?.settings?.sicherung, today)
  const sich = bereit.ok
    ? '<p class="neu-ok"><span class="pill ok">Sicherung von heute vorhanden</span></p>'
    : `<div class="banner warn-banner" role="alert"><p>${esc(bereit.grund)}</p><div class="actions"><button class="btn" data-action="view" data-view="sicherung">${ICON.download} Zur Datensicherung</button></div></div>`
  const nichts = !p.weg.eintraege && !p.weg.dateien
  const ok = bereit.ok && neuBestaetigt(S.wort) && !nichts && !S.lauf
  return `${sich}
    <label class="field"><span>Zur Bestätigung „${NEU_WORT}“ eintippen</span><input type="text" id="neu-wort" data-input="neu-wort" value="${esc(S.wort)}" autocomplete="off" ${bereit.ok && !nichts ? '' : 'disabled'}></label>
    <div class="actions"><button class="btn danger" data-action="neu-los" ${ok ? '' : 'disabled'}>Jetzt neu beginnen</button></div>
    <p class="note">Vorher die App auf anderen Geräten und in anderen Fenstern schließen und danach dort neu öffnen – sonst kann ein offenes Gerät alte Wochen zurückspeichern.</p>`
}

function laufBlock() {
  const l = S.lauf
  if (!l) return ''
  return `<div class="sich-progress" role="status" aria-live="polite"><progress max="${l.total || 1}" value="${l.done}" aria-label="Fortschritt"></progress><p>${l.done} von ${l.total} Dateien${l.fehler.length ? `, ${l.fehler.length} mit Fehler` : ''} …</p></div>`
}

function berichtBlock() {
  const b = S.bericht
  if (!b) return ''
  const fehler = b.nFehler
    ? `<p><strong>${plural(b.nFehler, 'Datei', 'Dateien')} nicht geändert:</strong></p><ul class="sich-list">${b.fehler.map((x) => `<li><span class="flag error">!</span><div><code>${esc(x.path)}</code> <span class="muted">${esc(x.fehler)}</span></div></li>`).join('')}</ul><div class="actions"><button class="btn" data-action="neu-reload">${ICON.refresh} Neu laden</button></div>`
    : ''
  return `<div class="banner ${b.nFehler ? 'warn-banner' : ''} neu-bericht" role="status"><p><strong>Neu begonnen</strong> am ${esc(new Date(b.at).toLocaleString('de-AT', { timeZone: 'Europe/Vienna' }))}: ${plural(b.weg.eintraege, 'Eintrag', 'Einträge')} geleert, ${plural(b.weg.dateien, 'Datei', 'Dateien')} gelöscht${b.zurueckgesetzt.length ? ` (${esc(neuBereichsText(b.zurueckgesetzt))})` : ''}.${b.bleibenBelege ? ` ${plural(b.bleibenBelege, 'Beleg ist', 'Belege sind')} geblieben.` : ''} Die Datensicherung von heute ist der Rückweg.</p>${S.neuLaden || b.nFehler ? '' : '<div class="actions"><button class="btn small" data-action="neu-bericht-zu">Hinweis schließen</button></div>'}</div>${fehler}`
}

function neustartView() {
  if (!sichRechte(app.access).backup) return '<p class="muted">„Neu beginnen“ ist nur mit Vollzugriff möglich.</p>'
  if (!S.bericht) {
    try {
      const saved = sessionStorage.getItem(BERICHT_KEY)
      if (saved) S.bericht = JSON.parse(saved)
    } catch {
      /* ohne sessionStorage */
    }
  }
  const a = ablage()
  const today = todayISO()
  const intro = `<div class="section-head"><div><h2>Neu beginnen</h2><p>Setzt die Daten aus der Testphase zurück. Was bleibt, wählst du je Bereich; die Wasserzähler und die Einstellungen bleiben immer. Vorher ist eine Datensicherung von heute Pflicht – sie ist der Rückweg.</p></div></div>`
  if (!a) return `${intro}<p class="muted">Keine Ablage verbunden.</p>`
  if (S.neuLaden) return `${intro}${berichtBlock()}<p class="muted" role="status">Die App lädt neu …</p>`
  if (app.readOnly && !S.lauf) return `${intro}${berichtBlock()}<p class="muted">Nur lesen: hier lässt sich nichts zurücksetzen.</p>`
  const p = plan()
  const last = app.data?.settings?.neustart
  const vorher = last?.at ? `<p class="note">Zuletzt neu begonnen am ${esc(new Date(last.at).toLocaleString('de-AT', { timeZone: 'Europe/Vienna' }))}${last.by ? ` von ${esc(last.by)}` : ''}.</p>` : ''
  return `${intro}${berichtBlock()}${vorher}
    <section class="sich-teil"><h3>1. Was bleibt?</h3>${bereicheBlock(p)}${umfangBlock(a, p)}</section>
    <section class="sich-teil"><h3>2. Sicherung und Bestätigung</h3>${ausfuehrenBlock(p, today)}${laufBlock()}</section>`
}

registerView({ id: 'neustart', order: 132, label: 'Neu beginnen', group: 'stamm', module: 'verwaltung', noWeek: true, available: () => !app.access || !!app.access.all, text: 'Daten der Testphase zurücksetzen', render: neustartView })

registerActions(
  {
    'neu-wahl': (el) => {
      if (S.lauf) return
      const id = el.value
      if (NEU_BEREICHE.find((b) => b.id === id)?.fest) return
      if (el.checked) S.behalten.add(id)
      else S.behalten.delete(id)
      redraw()
    },
    'neu-versendete': (el) => {
      S.versendete = !!el.checked
      redraw()
    },
    'neu-ermitteln': () => ermitteln(),
    'neu-wort': (el) => {
      const before = neuBestaetigt(S.wort)
      S.wort = el.value
      // nur neu zeichnen, wenn sich der Knopf ändert (sonst springt der Cursor)
      if (before !== neuBestaetigt(S.wort)) {
        const btn = document.querySelector('[data-action="neu-los"]')
        if (btn) btn.disabled = !neuBestaetigt(S.wort) || !mayUse()
      }
    },
    'neu-los': () => ausfuehren(),
    'neu-reload': () => {
      app.unloadOk = true
      location.reload()
    },
    'neu-bericht-zu': () => {
      S.bericht = null
      try {
        sessionStorage.removeItem(BERICHT_KEY)
      } catch {
        /* ohne sessionStorage */
      }
      redraw()
    },
  },
  { edit: true },
)
