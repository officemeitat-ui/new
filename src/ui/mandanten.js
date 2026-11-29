// Mandanten im Browser (core/mandanten.js): gemerkt in localStorage, Auswahl beim Start (Seite mit je einem Knopf),
// Wechsel im Kontomenü (Merker weg, neu laden). Die Aktionen mandant-pick und mandant-switch stehen in app.js.

import { applyMandant, chooseMandant, mandantenOf } from '../core/mandanten.js'

const KEY = 'cleanos-mandant'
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
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])

/**
 * Mandant beim Start: null = keine Mandanten eingerichtet (wie bisher), false = Auswahl zeigen, sonst der Mandant
 * ({ id, name, folder, … }).
 */
export function selectMandant(config) {
  const list = mandantenOf(config)
  if (list.length < 2) return list[0] || null
  const pick = chooseMandant(list, { search: globalThis.location?.search || '', stored: read() })
  if (pick.merken !== null) write(pick.merken)
  return pick.mandant || false
}

export const applyMandantConfig = (config, m) => applyMandant(config, m)

/** Seite „Firma wählen“. */
export function mandantPicker(config) {
  const list = mandantenOf(config)
  return `<h2>Firma wählen</h2><p>Diese App führt mehrere Firmen getrennt. Mit welcher möchtest du arbeiten?</p>
    <div class="mandant-list">${list.map((m) => `<button type="button" class="btn" data-action="mandant-pick" data-id="${esc(m.id)}">${esc(m.name)}</button>`).join('')}</div>
    <p class="note">Später wechseln: Menü „⋯“ → Konto → „Mandant wechseln“.</p>`
}

/** Mandant merken (bzw. vergessen) und ohne ?mandant neu laden. */
export function pickMandant(id) {
  write(id || '')
  // bewusstes Neuladen (Wechsel nach dem Speichern): ohne Rückfrage des Browsers
  globalThis.cleanosUnloadOk = true
  const u = new URL(globalThis.location.href)
  u.searchParams.delete('mandant')
  if (u.href === globalThis.location.href) globalThis.location.reload()
  else globalThis.location.replace(u.href)
}
