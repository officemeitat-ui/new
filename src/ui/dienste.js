// Anfrage an dienste.php am Webspace (Fehlerprotokoll, Webhooks) mit dem Microsoft-Token der angemeldeten Person.
// Wirft einen Fehler mit lesbarer Meldung (status am Fehler).

import { app } from './context.js'

export const diensteVerfuegbar = () => app.store?.kind === 'sharepoint' && !!app.auth?.getToken

export async function dienste(aktion, body) {
  const token = app.auth?.getToken ? await app.auth.getToken() : ''
  // höchstens 45 Sekunden warten, damit keine Ansicht ewig „lädt“
  const signal = typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(45_000) : undefined
  const r = await fetch(`dienste.php?aktion=${encodeURIComponent(aktion)}`, { signal, method: body ? 'POST' : 'GET', cache: 'no-store', headers: { 'Content-Type': 'application/json', 'X-Microsoft-Token': token }, body: body ? JSON.stringify(body) : undefined }).catch((err) => {
    throw Object.assign(new Error(err?.name === 'TimeoutError' ? 'Der Webspace antwortet nicht. Bitte noch einmal versuchen.' : 'Webspace nicht erreichbar (Internet?).'), { status: 0 })
  })
  const data = await r.json().catch(() => null)
  if (!r.ok) throw Object.assign(new Error(data?.error?.message || (r.status === 404 ? 'dienste.php fehlt am Webspace (Paket neu hochladen).' : `Antwort ${r.status}`)), { status: r.status })
  // keine JSON-Antwort (z. B. PHP am Webspace aus, die Datei kommt als Text): als Fehler melden, nicht als leere Daten
  if (!data || typeof data !== 'object') throw Object.assign(new Error('dienste.php antwortet nicht richtig (PHP am Webspace eingeschaltet?).'), { status: 502 })
  return data
}
