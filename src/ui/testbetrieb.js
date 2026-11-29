// Testbetrieb im Browser (core/testbetrieb.js): gemerkt in localStorage, Ordner und Gerätekopie umstellen, alle Anfragen
// über eine Hülle um fetch prüfen (simulieren bzw. sperren), Leiste oben „Testbetrieb“ mit „Beenden“. Kürzel test-.

import { testFolder, testRule, testWanted } from '../core/testbetrieb.js'
import { app } from './context.js'

const KEY = 'cleanos-testbetrieb'
const read = () => {
  try {
    return globalThis.localStorage?.getItem(KEY) || ''
  } catch {
    return ''
  }
}
const write = (v) => {
  try {
    if (v) globalThis.localStorage?.setItem(KEY, v)
    else globalThis.localStorage?.removeItem(KEY)
  } catch {
    /* gesperrt: nur für diese Seite */
  }
}

/** Beim Start: ist Testbetrieb gewünscht? Merkt ?testbetrieb=1/0. */
export function testModeOn() {
  const w = testWanted(globalThis.location?.search || '', read())
  if (w.merken !== null) write(w.merken)
  return w.on
}

let installed = false
/** config für den Testbetrieb umstellen und die Hülle um fetch legen. onBlocked(text) meldet Simuliertes bzw. Gesperrtes. */
export function enterTestMode(config, { onBlocked = () => {} } = {}) {
  if (config.sharepoint) config.sharepoint = { ...config.sharepoint, folder: testFolder(config.sharepoint.folder) }
  if (installed) return
  installed = true
  const orig = globalThis.fetch.bind(globalThis)
  globalThis.fetch = async (input, init = {}) => {
    const url = typeof input === 'string' ? input : input?.url || String(input)
    const method = init?.method || (typeof input === 'object' && input?.method) || 'GET'
    const rule = testRule(url, method, globalThis.location?.origin || 'https://app.example')
    if (!rule) return orig(input, init)
    onBlocked(rule.text, rule)
    const body = rule.body === null || [204, 205, 304].includes(rule.status) ? null : JSON.stringify(rule.body)
    return new Response(body, { status: rule.status, headers: body ? { 'Content-Type': 'application/json' } : {} })
  }
  document.documentElement.classList.add('testbetrieb')
  document.title = `Test · ${document.title}`
  const bar = document.createElement('div')
  bar.className = 'test-banner'
  bar.setAttribute('role', 'status')
  bar.innerHTML = `<strong>Testbetrieb</strong><span>Ordner ${escapeHtml(config.sharepoint?.folder || '')} · nichts wird gesendet</span><button type="button" class="btn small" data-test-end>Beenden</button>`
  bar.querySelector('[data-test-end]').addEventListener('click', () => leaveTestMode())
  document.body.prepend(bar)
}

/** Testbetrieb beenden: Merker weg, ohne Parameter neu laden. */
export function leaveTestMode() {
  write('')
  restart()
}

/** Erst speichern, dann ohne ?testbetrieb neu laden (gleiche Adresse: reload, sonst wäre es nur ein Sprung im Dokument). */
async function restart() {
  await app.service?.flush?.().catch(() => {})
  const u = new URL(globalThis.location.href)
  u.searchParams.delete('testbetrieb')
  if (u.href === globalThis.location.href) globalThis.location.reload()
  else globalThis.location.replace(u.href)
}

/** Testbetrieb starten (Systemcheck): merken und neu laden. */
export function startTestMode() {
  write('1')
  restart()
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
}
