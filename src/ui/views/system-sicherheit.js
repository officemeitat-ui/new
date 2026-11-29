// Systemcheck (nur Vollzugriff): Punkte zur IT-Sicherheit und der Reiter „Fehler“.
// Sicherheit: Kopie im Gerät verschlüsselt (storage/geraet-verschluesselung.js), Anmeldung mit MFA (amr im Token von
// Microsoft), Änderungsprotokoll, Datensicherung mit Wiederherstellungstest, Dienste am Webspace (dienste.php) für
// Fehlerprotokoll und Webhooks.
// Fehler: Einträge dieses Geräts (ui/fehlerprotokoll.js) und – mit SharePoint – aller Geräte vom Webspace
// (dienste.php?aktion=fehler-liste). Kürzel sys-err-.

import { errorReport, recentErrors } from '../../core/fehler.js'
import { sichFaellig, sichTestFaellig } from '../../core/sicherung.js'
import { app, registerActions, renderNow, toast } from '../context.js'
import { dienste } from '../dienste.js'
import { clearDeviceErrors, deviceErrors, reportErrors } from '../fehlerprotokoll.js'
import { esc, ICON } from '../shared.js'

/** Nutzlast eines JWT (ohne Prüfung, nur zum Anzeigen); null, wenn nicht lesbar. */
export function tokenClaims(token) {
  try {
    const part = String(token || '').split('.')[1]
    if (!part) return null
    const bin = atob(part.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(part.length / 4) * 4, '='))
    return JSON.parse(new TextDecoder().decode(Uint8Array.from(bin, (c) => c.charCodeAt(0))))
  } catch {
    return null
  }
}

/** Punkte der Gruppe „Sicherheit“ (add wie in runChecks). */
export async function securityChecks(add) {
  const S = 'Sicherheit'
  const sp = app.store?.kind === 'sharepoint'
  // Kopie im Gerät
  if (app.offline?.status) {
    const st = await app.offline.status()
    add(S, 'Kopie im Gerät verschlüsselt', st.aktiv ? 'ok' : 'warn', st.aktiv ? 'AES-256, Schlüssel nicht auslesbar im Gerät' : st.grund, 'Einen aktuellen Browser verwenden (Edge, Chrome, Safari). Unabhängig davon: Geräteverschlüsselung und Bildschirmsperre an allen Firmengeräten einschalten (z. B. über Intune).')
  } else add(S, 'Kopie im Gerät verschlüsselt', 'info', sp ? 'ohne Gerätespeicher' : 'Browser-Modus: Daten nur in diesem Browser')
  // Mehrstufige Anmeldung: amr im Token von Microsoft (pwd, mfa, …)
  if (app.auth?.getToken) {
    let claims = null
    try {
      claims = tokenClaims(await app.auth.getToken())
    } catch {
      claims = null
    }
    const amr = Array.isArray(claims?.amr) ? claims.amr : null
    const fix = 'In Microsoft Entra ID mehrstufige Anmeldung (MFA) für alle Konten erzwingen: Sicherheitsstandards einschalten oder mit Entra ID P1 eine Richtlinie für bedingten Zugriff „MFA für alle Benutzer“ anlegen. Für Konten mit Vollzugriff unbedingt.'
    if (!amr) add(S, 'Anmeldung mit MFA', 'info', 'aus der Anmeldung nicht feststellbar', fix)
    else add(S, 'Anmeldung mit MFA', amr.includes('mfa') ? 'ok' : 'warn', amr.includes('mfa') ? 'diese Anmeldung mit zweitem Faktor' : `diese Anmeldung ohne zweiten Faktor (${amr.join(', ')})`, fix)
  } else add(S, 'Anmeldung mit MFA', 'info', 'Browser-Modus: ohne Microsoft-Anmeldung')
  if (app.mandant) add(S, 'Mandant', 'info', `${app.mandant.name}: Ordner ${app.config?.sharepoint?.folder || ''} (eigene Daten und Gerätekopie)`)
  if (sp) add(S, 'Testbetrieb', 'info', app.testMode ? `aktiv: Ordner ${app.config?.sharepoint?.folder || ''}, nichts wird gesendet` : 'aus – zum Ausprobieren und für Schulungen „Testbetrieb starten“ (eigener Ordner mit Beispieldaten)')
  add(S, 'Änderungsprotokoll', 'ok', 'kritische Änderungen (Rechnungen, Löhne, Stammdaten, Rechte, Einkauf) werden mit Person und Zeit festgehalten')
  // Datensicherung und Wiederherstellungstest
  const s = app.data?.settings?.sicherung || {}
  const today = new Date().toISOString().slice(0, 10)
  const f = sichFaellig(s, today)
  const t = sichTestFaellig(s, today)
  add(S, 'Datensicherung', !sp ? 'info' : f.faellig ? 'warn' : 'ok', f.datum ? `letzte vor ${f.tage} Tagen` : 'noch keine', 'Verwaltung → Datensicherung: ZIP-Datei herunterladen und an einem sicheren Ort ablegen (nicht nur auf diesem Gerät).')
  add(S, 'Wiederherstellungstest', !sp ? 'info' : t.faellig ? 'warn' : 'ok', t.datum ? `${t.ok ? 'bestanden' : 'mit Fehlern'}, vor ${t.tage} Tagen` : 'noch keiner', 'Vierteljährlich in Datensicherung → „Sicherung prüfen“ eine ZIP-Datei wählen: jede Datei wird geöffnet und geprüft.')
  // Fehler dieses Geräts, Dienste am Webspace
  const recent = recentErrors(deviceErrors(), 7)
  add(S, 'Programmfehler (7 Tage, dieses Gerät)', recent.length ? 'warn' : 'ok', recent.length ? `${recent.reduce((n, e) => n + (e.anzahl || 1), 0)} – siehe Reiter „Fehler“` : 'keine', 'Reiter „Fehler“ ansehen und den Bericht an die IT schicken.')
  if (sp) {
    try {
      const w = await dienste('webhooks')
      add(S, 'Fehlerprotokoll und Webhooks am Webspace', 'ok', `dienste.php antwortet${w.ziele?.length ? `, ${w.ziele.length} Webhook-${w.ziele.length === 1 ? 'Ziel' : 'Ziele'}` : ''}`)
    } catch (err) {
      add(S, 'Fehlerprotokoll und Webhooks am Webspace', err.status === 404 ? 'warn' : 'info', err.message, 'dienste.php mit dem Paket hochladen; Ordner privat/ muss beschreibbar sein.')
    }
  }
}

// ---------------------------------------------------------------- Reiter „Fehler“

const E = { remote: null, loading: false, error: '' }
const when = (iso) => {
  const d = new Date(iso)
  return Number.isNaN(d.getTime()) ? '' : d.toLocaleString('de-AT', { day: 'numeric', month: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

const row = (e, who = false) =>
  `<li class="sys-warn"><span class="flag warning">!</span><div><strong>${esc(e.meldung)}</strong>${e.anzahl > 1 ? ` <span class="pill info">${e.anzahl}×</span>` : ''}<br><small class="muted">${esc([when(e.at), who && e.wer, e.ansicht && `Ansicht ${e.ansicht}`, e.quelle, e.geraet, e.version && `Version ${e.version}`].filter(Boolean).join(' · '))}</small></div></li>`

async function loadRemote() {
  E.loading = true
  E.error = ''
  try {
    await reportErrors()
    E.remote = (await dienste('fehler-liste')).eintraege || []
  } catch (err) {
    E.error = err.message || 'Fehler'
  }
  E.loading = false
  if (app.ui.view === 'system') renderNow()
}

/** Inhalt des Reiters „Fehler“. */
export function errorTab() {
  const mine = [...deviceErrors()].reverse()
  const sp = app.store?.kind === 'sharepoint' && app.auth
  if (sp && !E.remote && !E.loading && !E.error) loadRemote()
  const local = `<section><h3>Dieses Gerät</h3>${mine.length ? `<ul class="sys-list">${mine.map((e) => row(e)).join('')}</ul>` : '<p class="muted">Keine Programmfehler auf diesem Gerät.</p>'}
    <div class="actions"><button class="btn" data-action="sys-err-copy" ${mine.length ? '' : 'disabled'}>${ICON.copy} Bericht kopieren</button><button class="btn ghost" data-action="sys-err-clear" ${mine.length ? '' : 'disabled'}>Liste leeren</button></div></section>`
  const remote = !sp
    ? '<p class="note">Im Betrieb mit SharePoint melden alle Geräte ihre Fehler an den Webspace (dienste.php); sie erscheinen dann hier gesammelt.</p>'
    : `<section><h3>Alle Geräte (letzte zwei Monate)</h3>${E.loading ? '<p class="muted" role="status">Lädt …</p>' : E.error ? `<div class="banner warn-banner" role="alert"><p>${esc(E.error)}</p></div>` : E.remote?.length ? `<ul class="sys-list">${E.remote.slice(0, 100).map((e) => row(e, true)).join('')}</ul>${E.remote.length > 100 ? `<p class="note">… und ${E.remote.length - 100} weitere.</p>` : ''}` : '<p class="muted">Keine gemeldeten Fehler.</p>'}
      <div class="actions"><button class="btn" data-action="sys-err-reload">${ICON.refresh} Neu laden</button>${E.remote?.length ? '<button class="btn ghost" data-action="sys-err-clear-all">Alle löschen</button>' : ''}</div></section>`
  return `<p class="note">Programmfehler der App (keine Netzprobleme). E-Mail-Adressen und lange Ziffernfolgen werden unkenntlich gemacht; am Webspace nach 6 Monaten gelöscht.</p>${local}${remote}`
}

export const errorCount = () => recentErrors(deviceErrors(), 7).length

registerActions({
  'sys-err-copy': async () => {
    try {
      await navigator.clipboard.writeText(`Fehlerprotokoll ${location.origin}, ${new Date().toLocaleString('de-AT')}\n${errorReport(deviceErrors())}`)
      toast('Bericht kopiert.')
    } catch {
      toast('Kopieren nicht möglich.')
    }
  },
  'sys-err-clear': () => {
    clearDeviceErrors()
    toast('Liste geleert.')
    renderNow()
  },
  'sys-err-reload': () => {
    E.remote = null
    loadRemote()
    renderNow()
  },
  'sys-err-clear-all': async () => {
    try {
      await dienste('fehler-leeren', {})
      E.remote = []
      toast('Gemeldete Fehler gelöscht.')
    } catch (err) {
      toast(err.message)
    }
    renderNow()
  },
})
