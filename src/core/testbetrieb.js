// Testbetrieb (Testumgebung): dieselbe App mit eigenem Ordner in SharePoint (<Ordner>-Test, z. B. Plattform-Test) und
// eigener Kopie im Gerät. Beim ersten Start ist der Testordner mit Beispieldaten gefüllt. Nach außen geht nichts:
// E-Mails, Termine und Teams-Nachrichten über Microsoft Graph werden nur simuliert (die App sieht „gesendet“), die
// Seiten am Webspace für Kunden, Mitarbeitende, Fahrer und Schnee-Alarm sowie Webhooks sind gesperrt (Statusabfragen
// ausgenommen). Ein- und ausschalten: Adresse mit ?testbetrieb=1 bzw. ?testbetrieb=0 oder Systemcheck.
// Reine Regeln (test/testbetrieb.test.js); Einbau: ui/testbetrieb.js.

export const TEST_SUFFIX = '-Test'
export const testFolder = (folder = 'Plattform') => `${String(folder || 'Plattform').replace(/\/+$/, '')}${TEST_SUFFIX}`

export const TEST_TEXT = 'Im Testbetrieb gesperrt: Es wird nichts an Kunden, Mitarbeitende oder den Webspace gesendet.'
const PORTALE = /(^|\/)(kunden|mein-plan|wetter-alarm|mattentour|unterweisung)\.php$/

/**
 * Was tun mit einer Anfrage im Testbetrieb? url (absolut oder relativ), method, origin (der App).
 * Liefert null (durchlassen) oder { art, status, body, text } – body ist die simulierte Antwort (JSON).
 */
export function testRule(url, method = 'GET', origin = 'https://app.example') {
  let u
  try {
    u = new URL(url, origin)
  } catch {
    return null
  }
  const m = String(method || 'GET').toUpperCase()
  if (u.hostname === 'graph.microsoft.com') {
    const p = u.pathname
    if (m === 'POST' && /\/sendMail$/.test(p)) return { art: 'mail', status: 202, body: null, text: 'E-Mail nicht gesendet (Testbetrieb).' }
    if (/\/(events|calendar\/events|calendars\/[^/]+\/events)(\/|$)/.test(p) && m !== 'GET') return { art: 'termin', status: m === 'POST' ? 201 : m === 'DELETE' ? 204 : 200, body: m === 'DELETE' ? null : { id: `test-${Date.now().toString(36)}`, testbetrieb: true }, text: 'Termin nicht eingetragen (Testbetrieb).' }
    if (m === 'POST' && /\/(chats|teams)\//.test(p) && /\/messages$/.test(p)) return { art: 'teams', status: 201, body: { id: `test-${Date.now().toString(36)}` }, text: 'Teams-Nachricht nicht gesendet (Testbetrieb).' }
    return null
  }
  if (u.origin !== new URL(origin).origin) return null
  const aktion = u.searchParams.get('aktion') || ''
  const portal = portalBlock(url, m, origin, TEST_TEXT)
  if (portal) return portal
  if (/(^|\/)dienste\.php$/.test(u.pathname)) {
    if (aktion === 'sms-test') return { art: 'sms', status: 503, body: { type: 'error', error: { type: 'testbetrieb', message: 'SMS nicht gesendet (Testbetrieb).' } }, text: 'SMS nicht gesendet (Testbetrieb).' }
    if (aktion === 'webhook-senden') return { art: 'webhook', status: 200, body: { gesendet: 0, ziele: 0, testbetrieb: true }, text: 'Webhook nicht gesendet (Testbetrieb).' }
    if (aktion === 'push') return { art: 'push', status: 200, body: { gesendet: 0, testbetrieb: true }, text: 'Push nicht gesendet (Testbetrieb).' }
    if (['webhooks-einrichten', 'webhook-test', 'fehler-leeren', 'sms-einrichten'].includes(aktion)) return { art: 'webspace', status: 503, body: { type: 'error', error: { type: 'testbetrieb', message: TEST_TEXT } }, text: TEST_TEXT }
  }
  return null
}

/**
 * Seiten am Webspace für Kunden, Mitarbeitende, Fahrer und Schnee-Alarm (je Installation einmal eingerichtet): außer der
 * Statusabfrage gesperrt, mit Meldung text. Für den Testbetrieb und für Mandanten in einem anderen Ordner (sonst
 * überschriebe ein Mandant die Einrichtung des anderen). Liefert null oder die Antwort wie testRule.
 */
export function portalBlock(url, method = 'GET', origin = 'https://app.example', text = TEST_TEXT) {
  let u
  try {
    u = new URL(url, origin)
  } catch {
    return null
  }
  const aktion = u.searchParams.get('aktion') || ''
  // die eigene Schnittstelle (api.php) gibt es je Installation einmal: Schlüssel, Eingang und Kopie nur im echten Betrieb
  const api = /(^|\/)dienste\.php$/.test(u.pathname) && aktion.startsWith('api-')
  if (u.origin !== new URL(origin).origin || (!api && !PORTALE.test(u.pathname))) return null
  if (aktion === 'status' && String(method || 'GET').toUpperCase() === 'GET') return null
  return { art: 'webspace', status: 503, body: { type: 'error', error: { type: 'gesperrt', message: text }, fehler: text, message: text }, text }
}

/** Testbetrieb laut Adresse (?testbetrieb=1/0) und gemerktem Wert: { on, merken } (merken: neuer Wert oder null). */
export function testWanted(search = '', stored = '') {
  const v = new URLSearchParams(search).get('testbetrieb')
  if (v === '1') return { on: true, merken: '1' }
  if (v === '0') return { on: false, merken: '' }
  return { on: stored === '1', merken: null }
}
