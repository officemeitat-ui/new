// Testbetrieb (core/testbetrieb.js): Ordner, Regeln für Anfragen (Graph simulieren, Webspace sperren, Rest durchlassen),
// Ein- und Ausschalten über die Adresse.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { testFolder, testRule, testWanted, TEST_TEXT } from '../src/core/testbetrieb.js'

const O = 'https://app.cleanos.at'

test('Ordner und Schalter', () => {
  assert.equal(testFolder('Plattform'), 'Plattform-Test')
  assert.equal(testFolder(''), 'Plattform-Test')
  assert.deepEqual(testWanted('?testbetrieb=1', ''), { on: true, merken: '1' })
  assert.deepEqual(testWanted('?testbetrieb=0', '1'), { on: false, merken: '' })
  assert.deepEqual(testWanted('', '1'), { on: true, merken: null })
  assert.deepEqual(testWanted('?x=1', ''), { on: false, merken: null })
})

test('Graph: E-Mail, Termin, Teams simuliert; SharePoint durchgelassen', () => {
  assert.deepEqual(testRule('https://graph.microsoft.com/v1.0/me/sendMail', 'POST', O), { art: 'mail', status: 202, body: null, text: 'E-Mail nicht gesendet (Testbetrieb).' })
  assert.equal(testRule('https://graph.microsoft.com/v1.0/users/buero@firma.at/sendMail', 'POST', O).art, 'mail')
  const ev = testRule('https://graph.microsoft.com/v1.0/me/events', 'POST', O)
  assert.equal(ev.status, 201)
  assert.match(ev.body.id, /^test-/)
  assert.equal(testRule('https://graph.microsoft.com/v1.0/me/events/abc', 'DELETE', O).status, 204)
  assert.equal(testRule('https://graph.microsoft.com/v1.0/me/events?$top=5', 'GET', O), null)
  assert.equal(testRule('https://graph.microsoft.com/v1.0/chats/19:x/messages', 'POST', O).art, 'teams')
  assert.equal(testRule('https://graph.microsoft.com/v1.0/drives/d1/root:/Plattform-Test/a.json:/content', 'PUT', O), null)
})

test('Webspace: Portale gesperrt (außer Status), Webhooks nicht gesendet, KI und Fehlerprotokoll durchgelassen', () => {
  for (const u of ['kunden.php?aktion=angebote', 'mein-plan.php?aktion=plan', 'wetter-alarm.php?aktion=senden', 'mattentour.php?aktion=touren', 'unterweisung.php?aktion=x']) {
    const r = testRule(u, 'POST', O)
    assert.equal(r?.status, 503, u)
    assert.equal(r.body.error.message, TEST_TEXT)
  }
  assert.equal(testRule('mein-plan.php?aktion=antraege', 'GET', O)?.status, 503, 'auch Lesen: keine echten Anträge in die Testdaten')
  assert.equal(testRule('kunden.php?aktion=status', 'GET', O), null)
  assert.deepEqual(testRule('dienste.php?aktion=webhook-senden', 'POST', O).body, { gesendet: 0, ziele: 0, testbetrieb: true })
  assert.equal(testRule('dienste.php?aktion=webhooks-einrichten', 'POST', O).status, 503)
  assert.equal(testRule('dienste.php?aktion=fehler', 'POST', O), null)
  assert.equal(testRule('dienste.php?aktion=verbindungen', 'GET', O), null, 'Stand der Anbindungen ansehen geht')
  for (const a of ['sms-einrichten', 'sms-test', 'api-schluessel', 'api-eingang', 'api-erledigt', 'api-stand']) assert.equal(testRule(`dienste.php?aktion=${a}`, 'POST', O)?.status, 503, a)
  assert.equal(testRule('dienste.php?aktion=api-eingang', 'GET', O).status, 503, 'keine echten Einträge in die Testdaten')
  assert.equal(testRule('ki.php/v1/messages', 'POST', O), null)
  assert.equal(testRule('vpi.php', 'GET', O), null)
  assert.equal(testRule('https://andere.example/kunden.php', 'POST', O), null, 'fremde Seiten: nicht betroffen')
})

test('Portale für Mandanten in einem anderen Ordner: gesperrt mit eigener Meldung, Status frei', async () => {
  const { portalBlock } = await import('../src/core/testbetrieb.js')
  const r = portalBlock('mein-plan.php?aktion=plan', 'POST', O, 'Für Süd nicht eingerichtet')
  assert.deepEqual([r.status, r.body.error.message], [503, 'Für Süd nicht eingerichtet'])
  assert.equal(portalBlock('kunden.php?aktion=status', 'GET', O), null)
  assert.equal(portalBlock('ki.php/v1/messages', 'POST', O), null)
  assert.equal(portalBlock('https://graph.microsoft.com/v1.0/me/sendMail', 'POST', O), null)
})
