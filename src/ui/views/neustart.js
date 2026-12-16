// Neu beginnen (nur Vollzugriff, Verwaltung → „Neu beginnen“): Daten aus der Testphase zurücksetzen. Je Bereich wählen,
// was bleibt (Wasserzähler, Einstellungen und Änderungsprotokoll bleiben immer), „Umfang ermitteln“ liest die Dateien und
// zeigt je Bereich die Einträge, dann: Datensicherung von heute (Pflicht), „neu beginnen“ eintippen, ausführen.
// Beim Ausführen: Ungespeichertes speichern, ab dann nichts mehr aus dem Arbeitsspeicher speichern, den aktuellen Stand
// frisch lesen und neu planen, jede Datei vor der Änderung nach _Sicherung/<Datum>-neubeginn/ kopieren (zweiter Rückweg
// neben der heruntergeladenen Sicherung; ohne Kopie keine Änderung), mit eTag schreiben (hat inzwischen jemand
// gespeichert: Fehler statt Überschreiben). Danach lädt die App immer neu; der Bericht bleibt bis zum Schließen stehen.
// PDFs und Fotos bleiben. Rechenkern: core/neustart.js. Kürzel neu-.

import { auditEvent, appendAudit, auditYearPath } from '../../core/audit.js'
import { todayISO } from '../../core/dates.js'
import { NEU_BEREICHE, NEU_WORT, neuBereichsText, neuBereit, neuBestaetigt, neuPlan, neuVorgabe, neuZuLesen } from '../../core/neustart.js'
import { sichRechte, sichRueckwegPfad, SICH_RUECKWEG } from '../../core/sicherung.js'
import { app, registerActions, registerView, renderNow, toast } from '../context.js'
import { esc, ICON, uid } from '../shared.js'

const VIEW = 'neustart'
const PARALLEL = 4
const MASTER = 'daten/stammdaten.json'
const BERICHT_KEY = 'cleanos.neustart.bericht'
// Zustand dieser Sitzung (nichts davon wird gespeichert, außer dem Vermerk beim Ausführen)
const S = { behalten: neuVorgabe(), fest: true, lesen: false, fehler: '', liste: null, docs: null, lesefehler: [], wort: '', lauf: null, bericht: null, neuLaden: false }

const mayUse = () => sichRechte(app.access).backup && !app.readOnly
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`
const message = (err) => String(err?.message || err || 'Fehler')
const rueckwegOrdner = (today) => `${today}-neubeginn`

function redraw() {
  if (app.ui.view === VIEW && !app.ui.modal) renderNow()
}

/**
 * SharePoint direkt bzw. die Ablage dieses Browsers: liste() → [{ path, size, etag }] ab dem App-Ordner;
 * kopie(datum, path, data) legt den Stand unter _Sicherung/<datum>/ ab (nie überschreiben: sonst „ (2)“ usw.).
 */
function ablage() {
  const sp = app.store?.remote || app.store
  if (sp?.kind === 'sharepoint' && typeof sp.listTree === 'function') {
    const base = sp.folder
    return {
      art: 'SharePoint',
      ordner: base,
      liste: async () => (await sp.listTree(base, { depth: 12, skip: [SICH_RUECKWEG] })).map((f) => ({ path: f.path.slice(base.length + 1), size: f.size || 0, etag: f.etag ?? null })),
      kopie: async (datum, path, data) => {
        const body = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
        for (let n = 1; n <= 20; n++) {
          const rel = sichRueckwegPfad(datum, path, n)
          if (await sp.writeRootNew(`${base}/${rel}`, body, 'application/json')) return rel
        }
        throw new Error('Kopie: schon 20 Kopien dieser Datei von heute')
      },
    }
  }
  const ls = app.store
  if (!ls || typeof ls.list !== 'function') return null
  return {
    art: 'Browser',
    ordner: 'dieser Browser',
    liste: async () => Promise.all((await ls.list('')).map(async (path) => ({ path, size: 0, etag: (await ls.etagOf?.(path)) ?? null }))),
    kopie: async (datum, path, data) => {
      for (let n = 1; n <= 20; n++) {
        const rel = sichRueckwegPfad(datum, path, n)
        try {
          await ls.write(rel, data)
          return rel
        } catch (err) {
          if (err?.name !== 'ConflictError') throw err
        }
      }
      throw new Error('Kopie: schon 20 Kopien dieser Datei von heute')
    },
  }
}

/** Liste und Inhalte der Dateien mit Feldern aus mehreren Bereichen; eine nicht lesbare Datei bleibt unverändert. */
async function lesenAlles(a) {
  const liste = await a.liste()
  const docs = {}
  const fehler = []
  const queue = neuZuLesen(liste)
  const worker = async () => {
    while (queue.length) {
      const path = queue.shift()
      try {
        const got = await app.store.read(path)
        if (got) docs[path] = { doc: got.data, etag: got.etag }
      } catch (err) {
        fehler.push({ path, fehler: message(err) })
      }
    }
  }
  await Promise.all(Array.from({ length: PARALLEL }, worker))
  return { liste, docs, fehler: fehler.sort((x, y) => x.path.localeCompare(y.path)) }
}

const optionen = (extra = {}) => ({ festgeschrieben: S.fest, ...extra })
const plan = () => (S.liste && S.docs ? neuPlan({ dateien: S.liste, docs: S.docs, behalten: S.behalten, optionen: optionen() }) : null)

async function ermitteln() {
  const a = ablage()
  if (!a || S.lesen || S.lauf) return
  S.lesen = true
  S.fehler = ''
  redraw()
  try {
    // Ungespeichertes zuerst speichern: der Plan soll den Stand in der Ablage zeigen
    await app.service?.flush?.().catch(() => {})
    const got = await lesenAlles(a)
    S.liste = got.liste
    S.docs = got.docs
    S.lesefehler = got.fehler
  } catch (err) {
    S.fehler = `Dateien nicht lesbar: ${message(err)}`
  }
  S.lesen = false
  redraw()
}

/** Bericht merken (übersteht das Neuladen) und neu laden: der Arbeitsspeicher hält noch den alten Stand. */
function fertig(bericht) {
  try {
    sessionStorage.setItem(BERICHT_KEY, JSON.stringify(bericht))
  } catch {
    /* ohne sessionStorage: Bericht nur bis zum Neuladen */
  }
  S.bericht = bericht
  S.lauf = null
  S.neuLaden = true
  redraw()
  toast(bericht.nFehler ? 'Fertig, mit Fehlern (siehe Bericht). Die App lädt neu …' : 'Fertig. Die App lädt neu …')
  app.unloadOk = true
  setTimeout(() => location.reload(), 1500)
}

/** Ausführen: frisch lesen und planen, je Datei erst kopieren, dann leeren bzw. löschen; Vermerk und Protokoll zuletzt. */
async function ausfuehren() {
  const a = ablage()
  const today = todayISO()
  if (!a || S.lauf || S.lesen || !S.docs) return
  if (!neuBereit(app.data?.settings?.sicherung, today).ok) return toast('Bitte zuerst eine Datensicherung von heute herunterladen.')
  if (!neuBestaetigt(S.wort)) return toast(`Bitte zur Bestätigung „${NEU_WORT}“ eintippen.`)
  const lauf = (S.lauf = { total: 0, done: 0, ok: 0, eintraege: 0, fehler: [], text: 'Ungespeichertes wird gespeichert …' })
  redraw()
  await app.service?.flush?.().catch(() => {})
  if (app.service?.hasPendingChanges?.()) {
    S.lauf = null
    redraw()
    return toast('Es gibt noch nicht gespeicherte Änderungen (ohne Verbindung?). Bitte warten, bis alles gespeichert ist.')
  }
  // Ab hier nichts mehr aus dem Arbeitsspeicher speichern (er hält den alten Stand); am Ende lädt die App neu
  app.readOnly = true
  app.service?.freeze?.()
  clearTimeout(app.service?.timer)
  const at = new Date().toISOString()
  const weg = NEU_BEREICHE.filter((b) => !b.fest && !S.behalten.has(b.id)).map((b) => b.id)
  const rueckweg = rueckwegOrdner(today)
  const bericht = { at, zurueckgesetzt: weg, rueckweg: `${a.ordner}/${SICH_RUECKWEG}/${rueckweg}`, weg: { eintraege: 0, dateien: 0 }, bleibenBelege: 0, anhaenge: 0, fehler: [], nFehler: 0 }
  lauf.text = 'Aktueller Stand wird gelesen …'
  redraw()
  let frisch
  try {
    frisch = await lesenAlles(a)
  } catch (err) {
    bericht.fehler = [{ path: a.ordner, fehler: `nicht lesbar, nichts verändert: ${message(err)}` }]
    bericht.nFehler = 1
    return fertig(bericht)
  }
  const vermerk = { at, by: app.user?.name || '', zurueckgesetzt: weg, behalten: [...S.behalten], festgeschriebeneBehalten: S.fest, rueckweg: bericht.rueckweg }
  const p = neuPlan({ dateien: frisch.liste, docs: frisch.docs, behalten: S.behalten, optionen: optionen({ heute: today, at, newId: () => uid('m') }), vermerk })
  for (const x of frisch.fehler) lauf.fehler.push({ path: x.path, fehler: `nicht lesbar, bleibt unverändert: ${x.fehler}` })
  const master = p.schreiben.find((w) => w.path === MASTER)
  // je Datei: erst die Kopie, dann die Änderung (ohne Kopie keine Änderung)
  const jobs = [
    ...p.schreiben
      .filter((w) => w !== master)
      .map((w) => ({
        path: w.path,
        run: async () => {
          await a.kopie(rueckweg, w.path, frisch.docs[w.path].doc)
          await app.store.write(w.path, w.doc, w.etag ?? undefined)
          lauf.eintraege += w.eintraege
        },
      })),
    ...[...p.leeren, ...p.loeschen].map((x) => ({
      path: x.path,
      run: async () => {
        const got = await app.store.read(x.path)
        if (!got) return
        await a.kopie(rueckweg, x.path, got.data)
        if (x.doc) await app.store.write(x.path, x.doc, got.etag ?? undefined)
        else await app.store.remove(x.path)
      },
    })),
  ]
  lauf.total = jobs.length + (master ? 1 : 0)
  lauf.text = ''
  redraw()
  const schritt = async (job) => {
    try {
      await job.run()
      lauf.ok++
    } catch (err) {
      lauf.fehler.push({ path: job.path, fehler: err?.name === 'ConflictError' ? 'inzwischen von jemandem geändert, bleibt unverändert' : message(err) })
    }
    lauf.done++
    redraw()
  }
  const queue = [...jobs]
  const worker = async () => {
    while (queue.length) await schritt(queue.shift())
  }
  await Promise.all(Array.from({ length: PARALLEL }, worker))
  // Stammdaten mit dem Vermerk zuletzt: andere Geräte sehen ihn und laden neu
  if (master) {
    master.doc.settings = { ...master.doc.settings, neustart: { ...vermerk, dateien: lauf.ok, fehler: lauf.fehler.length } }
    await schritt({
      path: master.path,
      run: async () => {
        await a.kopie(rueckweg, master.path, frisch.docs[master.path].doc)
        await app.store.write(master.path, master.doc, master.etag ?? undefined)
        lauf.eintraege += master.eintraege
      },
    })
  } else lauf.fehler.push({ path: MASTER, fehler: 'Vermerk nicht geschrieben: andere Geräte merken den Neubeginn erst beim nächsten Öffnen' })
  // Änderungsprotokoll (Stammdaten): die Datei dieses Jahres lesen, Vermerk mit den tatsächlichen Zahlen anhängen
  const geleert = p.leeren.length + p.loeschen.length
  try {
    const path = auditYearPath('auditDaten', at.slice(0, 4))
    const got = await app.store.read(path).catch(() => null)
    const doc = got?.data || { schema: 1, entries: [] }
    const text = `Zurückgesetzt: ${neuBereichsText(weg) || 'nichts'}. ${lauf.eintraege} Einträge geleert, ${lauf.ok} von ${lauf.total} Dateien geändert${lauf.fehler.length ? `, ${lauf.fehler.length} Fehler` : ''}. Kopie: ${bericht.rueckweg}.`
    doc.entries = appendAudit(doc.entries || [], [auditEvent({ at, who: { name: app.user?.name || '', email: app.user?.email || '' }, area: 'System', what: 'Neu beginnen', label: 'Daten zurückgesetzt', text })])
    await app.store.write(path, doc, got?.etag ?? undefined)
  } catch {
    /* Protokoll ist nur ein Zusatz: der Vermerk steht auch in den Einstellungen */
  }
  Object.assign(bericht, { weg: { eintraege: lauf.eintraege, dateien: geleert }, geplant: p.weg, bleibenBelege: p.bleibenBelege, anhaenge: p.anhaenge, geaendert: lauf.ok, total: lauf.total, fehler: lauf.fehler.slice(0, 50), nFehler: lauf.fehler.length })
  fertig(bericht)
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
    <label class="check neu-opt"><input type="checkbox" data-change="neu-fest" ${S.fest ? 'checked' : ''} ${S.lauf ? 'disabled' : ''}><span>Festgeschriebene Belege behalten: Rechnungen, Gutschriften und Angebote mit Nummer, versendete Briefe, Eingangsrechnungen, Kassenbuch, Bankabgleich <small class="muted">(Aufbewahrungspflicht 7 Jahre; Häkchen nur entfernen, wenn das alles nur Test war. Aus der Altsoftware übernommene Belege bleiben immer.)</small></span></label>`
}

function umfangBlock(a, p) {
  if (S.lesen) return '<p class="muted" role="status">Dateien werden gelesen …</p>'
  const err = S.fehler ? `<div class="banner warn-banner" role="alert"><p>${esc(S.fehler)}</p></div>` : ''
  if (!p) return `${err}<div class="actions"><button class="btn primary" data-action="neu-ermitteln">${ICON.search} Umfang ermitteln</button></div><p class="note">Liest die Dateien in ${esc(a.ordner)} und zeigt je Bereich, was drin ist. Es wird noch nichts verändert.</p>`
  const unbekannt = p.unbekannt.length ? ` ${plural(p.unbekannt.length, 'weitere Datei bleibt', 'weitere Dateien bleiben')} unberührt (keinem Bereich zugeordnet).` : ''
  const lesefehler = S.lesefehler.length ? `<div class="banner warn-banner" role="alert"><p>${plural(S.lesefehler.length, 'Datei war', 'Dateien waren')} nicht lesbar und ${S.lesefehler.length === 1 ? 'bleibt' : 'bleiben'} unverändert: ${S.lesefehler.map((x) => `<code>${esc(x.path)}</code>`).join(', ')}</p></div>` : ''
  const dateien = p.leeren.length + p.loeschen.length
  return `${err}${lesefehler}<div class="banner ${p.weg.eintraege || p.weg.dateien ? 'warn-banner' : ''} neu-summe" role="status"><p><strong>Beim Ausführen:</strong> ${p.weg.eintraege || dateien ? `${plural(p.weg.eintraege, 'Eintrag wird', 'Einträge werden')} geleert, ${plural(dateien, 'Datei (Woche, Jahr, Tour) wird', 'Dateien (Wochen, Jahre, Touren) werden')} geleert bzw. gelöscht.` : 'nichts zu tun – alles bleibt.'}${p.bleibenBelege ? ` ${plural(p.bleibenBelege, 'Beleg bleibt', 'Belege bleiben')} (festgeschrieben oder übernommen).` : ''} PDFs und Fotos (${p.anhaenge}) bleiben in der Ablage. Vor jeder Änderung kommt der alte Stand der Datei nach ${esc(a.ordner)}/${SICH_RUECKWEG}/${esc(rueckwegOrdner(todayISO()))}/.${unbekannt}</p></div>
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
    <label class="field"><span>Zur Bestätigung „${NEU_WORT}“ eintippen</span><input type="text" id="neu-wort" data-input="neu-wort" value="${esc(S.wort)}" autocomplete="off" ${bereit.ok && !nichts && !S.lauf ? '' : 'disabled'}></label>
    <div class="actions"><button class="btn danger" data-action="neu-los" ${ok ? '' : 'disabled'}>Jetzt neu beginnen</button></div>
    <p class="note">Am besten die App vorher auf anderen Geräten schließen. Ein Gerät, das noch offen ist, merkt den Neubeginn beim nächsten Abgleich, verwirft dort nicht Gespeichertes und lädt neu.</p>`
}

function laufBlock() {
  const l = S.lauf
  if (!l) return ''
  if (l.text) return `<div class="sich-progress" role="status" aria-live="polite"><p>${esc(l.text)}</p></div>`
  return `<div class="sich-progress" role="status" aria-live="polite"><progress max="${l.total || 1}" value="${l.done}" aria-label="Fortschritt"></progress><p>${l.done} von ${l.total} Dateien${l.fehler.length ? `, ${l.fehler.length} mit Fehler` : ''} …</p></div>`
}

function berichtBlock() {
  const b = S.bericht
  if (!b) return ''
  const fehler = b.nFehler
    ? `<p><strong>${plural(b.nFehler, 'Datei', 'Dateien')} nicht geändert:</strong></p><ul class="sich-list">${(b.fehler || []).map((x) => `<li><span class="flag error">!</span><div><code>${esc(x.path)}</code> <span class="muted">${esc(x.fehler)}</span></div></li>`).join('')}</ul><p class="note">Diese Dateien sind unverändert. „Umfang ermitteln“ und noch einmal ausführen setzt sie nachträglich zurück.</p>`
    : ''
  const geaendert = b.total ? ` ${b.geaendert} von ${plural(b.total, 'Datei', 'Dateien')} geändert.` : ''
  const zu = S.neuLaden ? '' : '<div class="actions"><button class="btn small" data-action="neu-bericht-zu">Bericht schließen</button></div>'
  return `<div class="banner ${b.nFehler ? 'warn-banner' : ''} neu-bericht" role="status"><p><strong>Neu begonnen</strong> am ${esc(new Date(b.at).toLocaleString('de-AT', { timeZone: 'Europe/Vienna' }))}: ${plural(b.weg?.eintraege || 0, 'Eintrag', 'Einträge')} geleert, ${plural(b.weg?.dateien || 0, 'Datei', 'Dateien')} geleert bzw. gelöscht${b.zurueckgesetzt?.length ? ` (${esc(neuBereichsText(b.zurueckgesetzt))})` : ''}.${geaendert}${b.bleibenBelege ? ` ${plural(b.bleibenBelege, 'Beleg ist', 'Belege sind')} geblieben.` : ''} Rückweg: die Datensicherung von heute und die Kopien in ${esc(b.rueckweg || SICH_RUECKWEG)}.</p>${fehler}${zu}</div>`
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
  const intro = `<div class="section-head"><div><h2>Neu beginnen</h2><p>Setzt die Daten aus der Testphase zurück. Was bleibt, wählst du je Bereich; die Wasserzähler, die Einstellungen und das Änderungsprotokoll bleiben immer. Vorher ist eine Datensicherung von heute Pflicht – sie ist der Rückweg.</p></div></div>`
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
    'neu-fest': (el) => {
      if (S.lauf) return
      S.fest = !!el.checked
      redraw()
    },
    'neu-ermitteln': () => ermitteln(),
    'neu-wort': (el) => {
      const before = neuBestaetigt(S.wort)
      S.wort = el.value
      // nur den Knopf umschalten (neu zeichnen ließe den Cursor springen)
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
