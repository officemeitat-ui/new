// Fehlerprotokoll im Gerät (core/fehler.js): unbehandelte Ausnahmen und abgelehnte Promises dieser Seite erfassen, im
// Browser merken (localStorage, höchstens 50) und – angemeldet mit SharePoint – jede Minute an dienste.php melden. Das
// Melden selbst wird nie protokolliert (keine Schleife); ohne Netz bleibt es im Gerät und geht später.

import { addError, deviceLabel, errorEntry, ignoreError } from '../core/fehler.js'
import { app } from './context.js'

const KEY = 'cleanos-fehler'
const EVERY_MS = 60e3
let list = load()
let sending = false

function load() {
  try {
    const v = JSON.parse(globalThis.localStorage?.getItem(KEY) || '[]')
    return Array.isArray(v) ? v : []
  } catch {
    return []
  }
}

function save() {
  try {
    globalThis.localStorage?.setItem(KEY, JSON.stringify(list))
  } catch {
    /* Speicher voll oder gesperrt: nur im Arbeitsspeicher */
  }
}

/** Version der App: Name des gebauten Einstiegs (app-<Hash>.js), im Quellcode „Quellcode“. */
function version() {
  const src = [...(globalThis.document?.querySelectorAll('script[type="module"][src]') || [])].map((s) => s.getAttribute('src') || '').find((s) => /(^|\/)app[-.]/.test(s)) || ''
  return /app-([A-Za-z0-9]+)\.js/.exec(src)?.[1] || 'Quellcode'
}

/** Fehler festhalten (auch von Hand, z. B. aus einem catch). */
export function recordError(err, { source = '', line = 0 } = {}) {
  const message = err?.message || (typeof err === 'string' ? err : String(err ?? ''))
  if (ignoreError({ message, source: `${source} ${err?.stack || ''}` })) return
  list = addError(list, errorEntry({ message: `${err?.name && err.name !== 'Error' ? `${err.name}: ` : ''}${message}`, stack: err?.stack || '', source, line, view: app.ui?.view || '', version: version(), device: deviceLabel(globalThis.navigator?.userAgent) }))
  save()
}

export const deviceErrors = () => [...list]
export function clearDeviceErrors() {
  list = []
  save()
}

/** Noch nicht gemeldete Einträge an den Webspace (nur angemeldet mit SharePoint). */
export async function reportErrors() {
  const open = list.filter((e) => !e.gemeldet)
  if (sending || !open.length || !app.auth?.getToken || app.store?.kind !== 'sharepoint' || globalThis.navigator?.onLine === false) return 0
  sending = true
  try {
    const token = await app.auth.getToken()
    const r = await fetch('dienste.php?aktion=fehler', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Microsoft-Token': token }, body: JSON.stringify({ eintraege: open.slice(0, 20).map(({ gemeldet, ...e }) => e) }) })
    if (!r.ok) return 0
    const sent = new Set(open.slice(0, 20))
    list = list.map((e) => (sent.has(e) ? { ...e, gemeldet: true } : e))
    save()
    return sent.size
  } catch {
    return 0
  } finally {
    sending = false
  }
}

let installed = false
/** Einmal beim Start: Ereignisse abhören, jede Minute melden. */
export function installErrorLog() {
  if (installed || !globalThis.addEventListener) return
  installed = true
  globalThis.addEventListener('error', (e) => {
    // Ladefehler von Bildern o. Ä. (kein Programmfehler) haben keine Meldung
    if (!e?.message) return
    recordError(e.error || e.message, { source: e.filename || '', line: e.lineno || 0 })
  })
  globalThis.addEventListener('unhandledrejection', (e) => recordError(e?.reason ?? 'Unbehandelter Fehler'))
  setInterval(() => reportErrors(), EVERY_MS)
}
