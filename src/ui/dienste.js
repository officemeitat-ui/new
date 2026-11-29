// Anfrage an dienste.php am Webspace (Fehlerprotokoll, Webhooks) mit dem Microsoft-Token der angemeldeten Person.
// Wirft einen Fehler mit lesbarer Meldung (status am Fehler).

import { app } from './context.js'

export const diensteVerfuegbar = () => app.store?.kind === 'sharepoint' && !!app.auth?.getToken

export async function dienste(aktion, body) {
  const token = app.auth?.getToken ? await app.auth.getToken() : ''
  const r = await fetch(`dienste.php?aktion=${encodeURIComponent(aktion)}`, { method: body ? 'POST' : 'GET', cache: 'no-store', headers: { 'Content-Type': 'application/json', 'X-Microsoft-Token': token }, body: body ? JSON.stringify(body) : undefined })
  const data = await r.json().catch(() => null)
  if (!r.ok) throw Object.assign(new Error(data?.error?.message || (r.status === 404 ? 'dienste.php fehlt am Webspace (Paket neu hochladen).' : `Antwort ${r.status}`)), { status: r.status })
  return data
}
