// dienste.php (zentrales Fehlerprotokoll, Webhooks) gegen den eingebauten PHP-Server mit eigenem Ordner (DIENSTE_ORDNER),
// Attrappe für Microsoft Graph (/me, Gruppen) und einem Empfänger für Webhooks (DIENSTE_LOKAL=1 erlaubt http://127.0.0.1):
//  1. Anmeldung: ohne Token 401, fremder Tenant 403, Gast 403, ohne Rolle 403.
//  2. Fehler melden (Rolle genügt): E-Mail und lange Ziffern unkenntlich, höchstens 20 je Anfrage; Liste nur mit Vollzugriff.
//  3. Webhooks einrichten (nur Vollzugriff): http nur im Testbetrieb, Geheimnis nur beim Anlegen ganz, Adresse gekürzt.
//  4. Senden: nur aktive Ziele mit passendem Ereignis, Signatur HMAC-SHA256 stimmt, Vermerk in der Liste; Test an ein Ziel.
//  5. Push bei Erwähnung: nur gültige Themen, fester Text; interne Adresse ohne Testbetrieb abgewiesen (zweiter Server).
// Port 19901 (dienste.php), 19902 (Graph-Attrappe), 19903 (Empfänger), 19904 (dienste.php ohne Testbetrieb).
import { spawn } from 'node:child_process'
import { createHmac } from 'node:crypto'
import { createServer } from 'node:http'
import { mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { check, finish, wait, R, P } from './ablauf-lib.mjs'

const [PORT, GRAPH, HOOK, PORT2] = [19901, 19902, 19903, 19904]
const dir = join(P, 'dienste-php')
rmSync(dir, { recursive: true, force: true })
mkdirSync(join(dir, 'privat'), { recursive: true })
const TENANT = '11111111-2222-3333-4444-555555555555'
const CLIENT = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee'
writeFileSync(join(dir, 'config.json'), JSON.stringify({ sharepoint: { tenantId: TENANT, clientId: CLIENT }, access: { planners: ['chef@firma.at'], members: { objektleitung: ['ol@firma.at'] } } }))
const b64 = (o) => Buffer.from(JSON.stringify(o)).toString('base64url')
const token = (who, { tid = TENANT } = {}) => `${b64({ alg: 'none' })}.${b64({ tid, appid: CLIENT, exp: Math.floor(Date.now() / 1000) + 3600, who })}.sig`
const PEOPLE = { chef: { userPrincipalName: 'chef@firma.at', displayName: 'Chefin Test', userType: 'Member' }, ol: { userPrincipalName: 'ol@firma.at', displayName: 'Objektleitung Test', userType: 'Member' }, fremd: { userPrincipalName: 'x@firma.at', displayName: 'Ohne Rolle', userType: 'Member' }, gast: { userPrincipalName: 'g_ext#ext#@firma.at', displayName: 'Gast', userType: 'Guest' } }
const graph = createServer((req, res) => {
  const t = String(req.headers.authorization || '').replace('Bearer ', '')
  const who = JSON.parse(Buffer.from(t.split('.')[1] || '', 'base64url').toString() || '{}').who
  const me = PEOPLE[who]
  res.writeHead(me ? 200 : 401, { 'Content-Type': 'application/json' })
  res.end(JSON.stringify(req.url.includes('transitiveMemberOf') ? { value: [] } : me || {}))
}).listen(GRAPH)
const received = []
let hookStatus = 200
const hook = createServer((req, res) => {
  let body = ''
  req.on('data', (c) => (body += c))
  req.on('end', () => {
    received.push({ url: req.url, headers: req.headers, body })
    res.writeHead(hookStatus)
    res.end('ok')
  })
}).listen(HOOK)
const env = { ...process.env, DIENSTE_ORDNER: join(dir, 'privat'), DIENSTE_CONFIG: join(dir, 'config.json'), DIENSTE_GRAPH_URL: `http://127.0.0.1:${GRAPH}/v1.0/me`, DIENSTE_GRAPH_GRUPPEN_URL: `http://127.0.0.1:${GRAPH}/v1.0/me/transitiveMemberOf`, NO_PROXY: '127.0.0.1,localhost', no_proxy: '127.0.0.1,localhost', TMPDIR: dir }
const php = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', R], { env: { ...env, DIENSTE_LOKAL: '1', DIENSTE_NTFY: `http://127.0.0.1:${HOOK}/ntfy` }, stdio: 'ignore' })
const php2 = spawn('php', ['-S', `127.0.0.1:${PORT2}`, '-t', R], { env, stdio: 'ignore' })
await wait(1200)
const api = async (aktion, { who, body, port = PORT, tok } = {}) => {
  const r = await fetch(`http://127.0.0.1:${port}/dienste.php?aktion=${aktion}`, { method: body ? 'POST' : 'GET', headers: { 'Content-Type': 'application/json', ...(tok || who ? { 'X-Microsoft-Token': tok || token(who) } : {}) }, body: body ? JSON.stringify(body) : undefined })
  return { status: r.status, data: await r.json().catch(() => null) }
}
try {
  // ------------------------------------------------ 1. Anmeldung
  check('ohne Token: 401', (await api('fehler', { body: { eintraege: [] } })).status === 401)
  check('fremder Tenant: 403', (await api('fehler', { tok: token('chef', { tid: 'ffffffff-0000-0000-0000-000000000000' }), body: { eintraege: [] } })).status === 403)
  check('Gastkonto: 403', /Gastkonten/.test((await api('fehler', { who: 'gast', body: { eintraege: [] } })).data?.error?.message || ''))
  check('ohne Rolle: 403', (await api('fehler', { who: 'fremd', body: { eintraege: [] } })).status === 403)
  check('unbekannte Aktion: 404', (await api('xyz', { who: 'chef' })).status === 404)

  // ------------------------------------------------ 2. Fehler melden
  const many = Array.from({ length: 25 }, (_, i) => ({ at: '2026-11-29T10:00:00Z', meldung: `Fehler ${i} bei test.person@firma.at mit AT61 1904 3002 3457 3201`, quelle: 'app.js:12', ansicht: 'week', version: '1.0', geraet: 'Handy' }))
  const sent = await api('fehler', { who: 'ol', body: { eintraege: many } })
  check('Fehler melden mit Rolle: höchstens 20 je Anfrage', sent.status === 200 && sent.data.gespeichert === 20, JSON.stringify(sent.data))
  check('Liste ohne Vollzugriff: 403', (await api('fehler-liste', { who: 'ol' })).status === 403)
  const list = await api('fehler-liste', { who: 'chef' })
  const first = list.data?.eintraege?.[0] || {}
  check('Liste mit Vollzugriff: Einträge mit Person', list.status === 200 && list.data.eintraege.length === 20 && first.wer === 'Objektleitung Test', JSON.stringify(first))
  check('E-Mail und lange Ziffern unkenntlich', /\[E-Mail\]/.test(first.meldung) && /\[Ziffern\]/.test(first.meldung) && !/firma\.at|3457/.test(JSON.stringify(list.data)), first.meldung)
  check('leeren nur mit Vollzugriff', (await api('fehler-leeren', { who: 'ol', body: {} })).status === 403 && (await api('fehler-leeren', { who: 'chef', body: {} })).status === 200 && (await api('fehler-liste', { who: 'chef' })).data.eintraege.length === 0)

  // ------------------------------------------------ 3. Webhooks einrichten
  check('Einrichten ohne Vollzugriff: 403', (await api('webhooks-einrichten', { who: 'ol', body: { ziele: [] } })).status === 403)
  const url = `http://127.0.0.1:${HOOK}/flow/abc?sig=GEHEIM123`
  const setup = await api('webhooks-einrichten', { who: 'chef', body: { ziele: [{ name: 'Power Automate', url, ereignisse: ['reklamation_neu'], aktiv: true }, { name: 'Aus', url, ereignisse: [], aktiv: false }] } })
  const secret = setup.data?.geheimnis || ''
  check('Einrichten: Geheimnis beim Anlegen ganz, Adresse gekürzt', setup.status === 200 && secret.length === 48 && setup.data.ziele[0].url === 'http://127.0.0.1/…' && !JSON.stringify(setup.data.ziele).includes('GEHEIM'), JSON.stringify(setup.data).slice(0, 300))
  const st = await api('webhooks', { who: 'chef' })
  check('Status: nur Ende des Geheimnisses, kein Link', st.data?.geheimnisEnde === secret.slice(-4) && !st.data.geheimnis && !JSON.stringify(st.data).includes('GEHEIM'))
  const id = st.data.ziele[0].id
  const keep = await api('webhooks-einrichten', { who: 'chef', body: { ziele: [{ id, name: 'Power Automate', ereignisse: ['reklamation_neu'], aktiv: true }] } })
  check('ohne neue Adresse bleibt die alte; ohne Wunsch kein neues Geheimnis', keep.status === 200 && !keep.data.geheimnis && keep.data.ziele.length === 1 && keep.data.geheimnisEnde === secret.slice(-4))

  // ------------------------------------------------ 4. Senden
  const none = await api('webhook-senden', { who: 'ol', body: { ereignis: 'rechnung_ueberfaellig', daten: { a: 1 } } })
  check('anderes Ereignis: an kein Ziel', none.data?.ziele === 0 && received.length === 0)
  const ok = await api('webhook-senden', { who: 'ol', body: { ereignis: 'reklamation_neu', daten: { titel: 'Reklamation Büro', fall: 'aut1|rk:1' } } })
  const got = received[0] || { headers: {}, body: '' }
  const sig = `sha256=${createHmac('sha256', secret).update(got.body).digest('hex')}`
  check('gesendet an das passende Ziel', ok.data?.gesendet === 1 && got.url === '/flow/abc?sig=GEHEIM123', JSON.stringify(ok.data))
  check('Signatur HMAC-SHA256 stimmt, Ereignis im Kopf', got.headers['x-cleanos-signatur'] === sig && got.headers['x-cleanos-ereignis'] === 'reklamation_neu')
  const payload = JSON.parse(got.body || '{}')
  check('Inhalt: Ereignis, Daten, von', payload.ereignis === 'reklamation_neu' && payload.daten?.titel === 'Reklamation Büro' && payload.von === 'Objektleitung Test')
  check('ungültiges Ereignis: 400', (await api('webhook-senden', { who: 'ol', body: { ereignis: 'Böse Sache!', daten: {} } })).status === 400)
  hookStatus = 500
  const bad = await api('webhook-test', { who: 'chef', body: { id } })
  check('Test an ein Ziel, Fehler des Empfängers gemeldet', bad.data?.gesendet === 0 && /Antwort 500/.test(bad.data?.ergebnis?.[0]?.fehler || ''), JSON.stringify(bad.data))
  check('Test nur mit Vollzugriff', (await api('webhook-test', { who: 'ol', body: { id } })).status === 403)
  const log = (await api('webhooks', { who: 'chef' })).data?.log || []
  check('Vermerk der Sendungen (neueste zuerst)', log.length === 2 && log[0].ereignis === 'test' && log[0].ok === false && log[1].ok === true, JSON.stringify(log))

  // ------------------------------------------------ Push bei Erwähnung im Chat (ntfy-Attrappe)
  hookStatus = 200
  const before = received.length
  const push = await api('push', { who: 'ol', body: { an: ['mp-aaaa1111', 'mp-bbbb2222', 'böse thema', 'mp-aaaa1111'], klick: 'https://fremd.example/x' } })
  const pushes = received.slice(before).filter((x) => x.url === '/ntfy')
  const p0 = JSON.parse(pushes[0]?.body || '{}')
  check('Push: zwei gültige Themen, fester Text ohne Namen, fremder Link weg', push.data?.gesendet === 2 && pushes.length === 2 && p0.title === 'Erwähnung im Chat' && !/Objektleitung/.test(pushes.map((x) => x.body).join()) && !p0.click, JSON.stringify(push.data) + ' ' + (pushes[0]?.body || ''))
  check('Push ohne Rolle: 403', (await api('push', { who: 'fremd', body: { an: ['mp-aaaa1111'] } })).status === 403)

  // ------------------------------------------------ 5. ohne Testbetrieb: nur https, keine internen Adressen
  const http = await api('webhooks-einrichten', { port: PORT2, who: 'chef', body: { ziele: [{ name: 'X', url: 'http://example.com/a', aktiv: true }] } })
  check('ohne Testbetrieb: http abgewiesen', http.status === 400 && /https/.test(http.data?.error?.message || ''))
  const intern = await api('webhooks-einrichten', { port: PORT2, who: 'chef', body: { ziele: [{ name: 'X', url: 'https://127.0.0.1/a', aktiv: true }] } })
  check('ohne Testbetrieb: interne Adresse abgewiesen', intern.status === 400 && /Interne Adressen/.test(intern.data?.error?.message || ''), JSON.stringify(intern.data))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
php.kill()
php2.kill()
graph.close()
hook.close()
await finish(null, [], [])
