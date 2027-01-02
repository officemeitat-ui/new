// Schnittstellen (Einstellungen → Schnittstellen) von Anfang bis Ende: die App (SharePoint-Attrappe) spricht mit den echten
// Seiten dienste.php und routing.php (PHP-Server mit eigenem Ordner), ein „anderes Programm“ mit der echten api.php.
//  1. Seite: alles nicht verbunden; Dialog Google mit falschem und richtigem Schlüssel (Google-Attrappe), Test in der Zeile.
//  2. SMS: eigenes Handy (SMS-Attrappe) verbinden, Probe-SMS, trennen; Schlüssel kommen nie zurück.
//  3. Programm verbinden: ohne Name und ohne Recht abgelehnt, Schlüssel einmal sichtbar, nur als Hashwert gespeichert.
//  4. api.php: ohne und mit falschem Schlüssel 401, fehlendes Recht 403, Lesen der Kopie ohne heikle Angaben, Zeitraum.
//  5. Schreiben: Anfrage, Objekt, Aufgabe; fremdId nicht doppelt, Prüfungen; Eingang in der App, „Zu erledigen“.
//  6. Übernehmen → Vertrieb, Objektliste, Aufgaben (SharePoint); verwerfen; Stand für das andere Programm.
//  7. Adresse beim Objekt: mit Google-Schlüssel über Google gesucht. 8. Ausschalten und löschen des Schlüssels.
//  9. Viele falsche Schlüssel: gesperrt. 10. Ohne Vollzugriff unsichtbar. 11. Handy 390 px, Browser-Modus.
// Port 19963 (App), 19964 (PHP), 19965 (Attrappe Graph, Google, SMS).
import { spawn } from 'node:child_process'
import { existsSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { createServer } from 'node:http'
import { join } from 'node:path'
import { addDays, check, chromium, finish, mondayOf, openApp, P, R, sharepoint, startServer, todayVienna, wait } from './ablauf-lib.mjs'

const [APP, PHP, STUB] = [19963, 19964, 19965]
const dir = join(P, 'schnittstellen')
rmSync(dir, { recursive: true, force: true })
mkdirSync(join(dir, 'privat'), { recursive: true })
const TENANT = '11111111-2222-3333-4444-555555555555'
const CLIENT = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee'
const GOOD = `AIza${'g'.repeat(35)}`
const BAD = `AIza${'b'.repeat(35)}`
writeFileSync(join(dir, 'config.json'), JSON.stringify({ sharepoint: { tenantId: TENANT, clientId: CLIENT }, access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'] } } }))
const b64 = (o) => Buffer.from(JSON.stringify(o)).toString('base64url')
const token = (who) => `${b64({ alg: 'none' })}.${b64({ tid: TENANT, appid: CLIENT, exp: Math.floor(Date.now() / 1000) + 3600, who })}.sig`
const googled = []
const smsSent = []
const stub = createServer((req, res) => {
  const u = new URL(req.url, 'http://x')
  const json = (status, body) => res.writeHead(status, { 'Content-Type': 'application/json' }).end(JSON.stringify(body))
  let body = ''
  req.on('data', (c) => (body += c))
  req.on('end', () => {
    if (u.pathname.startsWith('/v1.0/me')) {
      const who = JSON.parse(Buffer.from(String(req.headers.authorization || '').split('.')[1] || '', 'base64url').toString() || '{}').who
      return json(200, u.pathname.includes('transitiveMemberOf') ? { value: [] } : { userPrincipalName: who, displayName: 'Test', userType: 'Member' })
    }
    if (u.pathname === '/maps/api/geocode/json') {
      googled.push(u.searchParams.get('address'))
      if (u.searchParams.get('key') !== GOOD) return json(200, { status: 'REQUEST_DENIED', error_message: 'The provided API key is invalid.', results: [] })
      return json(200, { status: 'OK', results: [{ formatted_address: 'Musterweg 7, 5020 Salzburg, Österreich', geometry: { location: { lat: 47.8123, lng: 13.0456 }, location_type: 'ROOFTOP' } }] })
    }
    if (u.pathname.startsWith('/sms')) {
      smsSent.push({ auth: req.headers.authorization, body })
      return json(202, { id: 'sms1', state: 'Pending' })
    }
    json(404, {})
  })
}).listen(STUB)
const env = { ...process.env, PHP_CLI_SERVER_WORKERS: '4' }
for (const x of ['DIENSTE', 'ROUTING']) Object.assign(env, { [`${x}_ORDNER`]: join(dir, 'privat'), [`${x}_CONFIG`]: join(dir, 'config.json'), [`${x}_GRAPH_URL`]: `http://127.0.0.1:${STUB}/v1.0/me`, [`${x}_GRAPH_GRUPPEN_URL`]: `http://127.0.0.1:${STUB}/v1.0/me/transitiveMemberOf` })
Object.assign(env, { ROUTING_GOOGLE_URL: `http://127.0.0.1:${STUB}`, SMS_GATE_API: `http://127.0.0.1:${STUB}/sms` })
const php = spawn('php', ['-S', `127.0.0.1:${PHP}`, '-t', R], { env, stdio: 'ignore' })
const server = startServer(APP)
await wait(1200)

/** Das andere Programm: Anfrage an api.php. */
const program = async (path, { key, body, method, headers = {}, raw } = {}) => {
  const r = await fetch(`http://127.0.0.1:${PHP}/api.php${path}`, { method: method || (body || raw ? 'POST' : 'GET'), headers: { ...(key ? { 'X-Api-Key': key } : {}), ...(body ? { 'Content-Type': 'application/json' } : {}), ...headers }, body: raw ?? (body ? JSON.stringify(body) : undefined) })
  return { status: r.status, data: await r.json().catch(() => null) }
}
/** Seiten am Webspace: an den PHP-Server weiterreichen, mit dem Token der angemeldeten Person. */
const webspace = (ctx, email) =>
  ctx.route(/\/(dienste|routing)\.php(\?.*)?$/, async (route) => {
    const q = route.request()
    const u = new URL(q.url())
    const r = await fetch(`http://127.0.0.1:${PHP}${u.pathname}${u.search}`, { method: q.method(), headers: { 'Content-Type': 'application/json', 'X-Microsoft-Token': token(email) }, body: q.method() === 'POST' ? q.postData() : undefined })
    const text = await r.text()
    served.push(text)
    route.fulfill({ status: r.status, contentType: 'application/json', body: text })
  })
const served = []
const privat = (f) => readFileSync(join(dir, 'privat', f), 'utf8')
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'] } } })
  const demo = createDemoData(mondayOf(today))
  demo.assignments = { ...demo.assignments, [`${mondayOf(today)}|t2`]: [{ employeeId: 'e1', locked: true }] }
  SP.seed(splitData(demo, [mondayOf(today)]))
  const open = async (email, opts = {}) => {
    const O = await SP.open(browser, APP, { email, name: 'Petra Leitner', errors, ...opts })
    await webspace(O.ctx, email)
    O.ctx.setDefaultTimeout(8000)
    return O
  }
  const goto = async (O) => {
    await O.page.evaluate(async () => (await import('/src/ui/context.js')).ACTIONS.view({ dataset: { view: 'schnittstellen' } }))
    await O.page.waitForSelector('#ss-r-google', { timeout: 8000 }).catch(async (err) => {
      await O.page.screenshot({ path: join(dir, 'fehler.png') })
      throw new Error(`${err.message} ${(await O.text('main')).slice(0, 300)}`)
    })
  }
  const O = await open('office@cleanos.at')
  const { page } = O

  // ------------------------------------------------ 1. Seite, Google
  await goto(O)
  check('Seite: Verbindungen mit Stand „Nicht verbunden“', /Nicht verbunden/.test(await O.text('#ss-r-google')) && /Nicht verbunden/.test(await O.text('#ss-r-sms')) && /Verbunden/.test(await O.text('#ss-r-m365')), await O.text('#ss-r-google'))
  check('Menü: unter Einstellungen', await page.evaluate(() => !!document.querySelector('.sidebar [data-view="schnittstellen"]')))
  await page.click('#ss-r-google [data-action="ss-provider"]')
  await page.fill('#ss-pkey', 'falsch')
  await page.click('.modal [data-action="ss-provider-save"]')
  check('Google: falscher Aufbau gleich im Dialog', !!(await O.waitFor(async () => /39 Zeichen/.test(await O.text('.modal')), 5000)))
  await page.fill('#ss-pkey', BAD)
  await page.click('.modal [data-action="ss-provider-save"]')
  const denied = await O.waitFor(async () => (await page.$('#ss-r-google .err-text')) && O.text('#ss-r-google'), 15000)
  check('Google: gesperrter Schlüssel → Fehler in der Zeile', !!denied && !/Funktioniert/.test(denied), denied || '')
  await page.click('#ss-r-google [data-action="ss-provider"]')
  check('Dialog: gespeicherter Schlüssel nur mit den letzten Zeichen', (await page.getAttribute('#ss-pkey', 'placeholder')) === 'gespeichert, endet auf …bbbb' && (await page.inputValue('#ss-pkey')) === '')
  await page.fill('#ss-pkey', GOOD)
  await page.click('.modal [data-action="ss-provider-save"]')
  const works = await O.waitFor(async () => /Funktioniert/.test(await O.text('#ss-r-google')) && O.text('#ss-r-google'), 15000)
  check('Google: verbunden und getestet', !!works && /…gggg/.test(works), works || (await O.text('#ss-r-google')))

  // ------------------------------------------------ 2. SMS
  await page.click('#ss-r-sms [data-action="ss-sms"]')
  await page.click('.modal [data-action="ss-sms-save"]')
  check('SMS: ohne Zugang abgelehnt', !!(await O.waitFor(async () => /Benutzername und Passwort/.test(await O.text('.modal .err-text').catch(() => '')), 5000)))
  await page.fill('#ss-sms-user', 'HANDY1')
  await page.fill('#ss-sms-pass', 'geheim-pass-99')
  await page.click('.modal [data-action="ss-sms-save"]')
  check('SMS: gespeichert', !!(await O.waitFor(() => page.$('#ss-sms-to'), 8000)) && JSON.parse(privat('sms.json')).passwort === 'geheim-pass-99')
  await page.fill('#ss-sms-to', '+43 664 1234567')
  await page.click('.modal [data-action="ss-sms-test"]')
  const probe = await O.waitFor(async () => /Probe-SMS gesendet|err/.test(await O.text('.modal')) && O.text('.modal'), 8000)
  check('SMS: Probe kommt beim Dienst an', /Probe-SMS gesendet/.test(probe || '') && smsSent.length === 1 && /436641234567/.test(smsSent[0].body), `${probe} ${JSON.stringify(smsSent)}`)
  await page.click('.modal [data-action="ss-sms-del"]')
  await page.click('.modal [data-action="ss-sms-del"]')
  check('SMS: getrennt (nach Rückfrage)', !!(await O.waitFor(() => !existsSync(join(dir, 'privat', 'sms.json')), 8000)))
  await O.closeModals()

  // ------------------------------------------------ 3. Programm verbinden
  await page.click('[data-action="ss-key-new"]')
  await page.click('.modal [data-action="ss-key-save"]')
  check('Schlüssel: ohne Namen abgelehnt', !!(await O.waitFor(async () => /Namen eintragen/.test(await O.text('.modal')), 8000)))
  await page.fill('#ss-key-name', 'Homepage')
  await page.click('.modal [data-action="ss-key-save"]')
  check('Schlüssel: ohne Recht abgelehnt, Name bleibt', !!(await O.waitFor(async () => /Recht anhaken/.test(await O.text('.modal')), 8000)) && (await page.inputValue('#ss-key-name')) === 'Homepage')
  for (const r of ['schreiben.anfragen', 'schreiben.objekte', 'schreiben.aufgaben', 'lesen.objekte', 'lesen.dienstplan']) await page.check(`.modal input[value="${r}"]`)
  await page.click('.modal [data-action="ss-key-save"]')
  await page.waitForSelector('#ss-new-key', { timeout: 10000 })
  const key = await O.text('#ss-new-key')
  check('Schlüssel: einmal sichtbar, Anleitung mit Beispielen', /^cln_[0-9a-f]{40}$/.test(key) && (await page.$$('.modal .ss-ex')).length === 5, key.slice(0, 8))
  check('Schlüssel: am Webspace nur der Hashwert', !privat('api.json').includes(key) && /"hash":"[0-9a-f]{64}"/.test(privat('api.json')))
  await page.screenshot({ path: join(dir, 'schluessel.png') })
  await O.closeModals()
  check('Liste: Programm mit Rechten', /liest Objekte, Dienstplan · schickt Anfragen, Neue Objekte, Aufgaben/.test(await O.text('main')), (await O.text('main')).slice(0, 300))
  const again = served.length
  await page.click('.ss-row [data-action="ss-doc"]')
  check('Anleitung später: ohne ganzen Schlüssel', /Anleitung für „Homepage“/.test(await O.text('.modal')) && !(await O.text('.modal')).includes(key))
  await O.closeModals()

  // ------------------------------------------------ 4. Lesen
  check('api.php: ohne Schlüssel 401', (await program('/v1/objekte')).status === 401)
  check('api.php: falscher Schlüssel 401', (await program('/v1/objekte', { key: 'cln_falsch' })).status === 401)
  check('api.php: fehlendes Recht 403', (await program('/v1/mitarbeitende', { key })).status === 403)
  check('api.php: unbekannter Bereich 404, andere Methode 405', (await program('/v1/rechnungen', { key })).status === 404 && (await program('/v1/objekte', { key, method: 'DELETE' })).status === 405)
  const copied = await O.waitFor(() => existsSync(join(dir, 'privat', 'api', 'stand.json')), 20000)
  const objs = await program('/v1/objekte', { key })
  const sent = demo.objects.find((o) => o.id === objs.data?.objekte?.[0]?.id)
  check('Objekte lesen', !!copied && objs.status === 200 && objs.data.anzahl === demo.objects.filter((o) => !o.archived).length && objs.data.objekte[0].name === sent?.name, JSON.stringify(objs.data).slice(0, 300))
  check('Kopie: nur die erlaubten Bereiche', Object.keys(JSON.parse(privat('api/stand.json')).daten).sort().join() === 'dienstplan,objekte')
  check('Kopie ohne Stundensatz, Zutritt, Anweisungen', !/budget|hourly|access|instructions|wage|iban/i.test(privat('api/stand.json')))
  const from = mondayOf(today)
  const plan = await program(`/v1/dienstplan?von=${from}&bis=${addDays(from, 6)}`, { key })
  check('Dienstplan einer Woche lesen', plan.status === 200 && plan.data.anzahl > 5 && plan.data.dienstplan.every((x) => x.datum >= from && x.datum <= addDays(from, 6)) && plan.data.dienstplan.some((x) => x.personen.length), JSON.stringify(plan.data?.dienstplan?.[0]))
  check('Dienstplan: falsches Datum 400', (await program('/v1/dienstplan?von=morgen', { key })).status === 400)
  const bearer = await program('/v1', { headers: { Authorization: `Bearer ${key}` } })
  check('Anmeldung auch als Bearer, Übersicht ohne Bereich', bearer.status === 200 && bearer.data.name === 'Homepage' && bearer.data.rechte.length === 5, JSON.stringify(bearer.data))
  check('Weg auch als ?pfad=', (await program('?pfad=objekte', { key })).status === 200)

  // ------------------------------------------------ 5. Schreiben
  const a1 = await program('/v1/anfragen', { key, body: { name: 'Muster GmbH', kontakt: 'Alex Muster', telefon: '0662 123456', email: 'alex@muster.example', strasse: 'Musterweg 1', plz: '5020', ort: 'Salzburg', text: 'Angebot für <b>300 m²</b>\nBüro' } })
  const o1 = await program('/v1/objekte', { key, body: { name: 'Bürohaus Muster', adresse: 'Musterweg 7, 5020 Salzburg', kontakt: 'Alex Muster', telefon: '0662 123456', fremdId: 'K-1001' } })
  const o2 = await program('/v1/objekte', { key, body: { name: 'Bürohaus Muster', fremdId: 'K-1001' } })
  const t1 = await program('/v1/aufgaben', { key, headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, raw: new URLSearchParams({ titel: 'Rückruf Muster', faellig: addDays(today, 2), dringend: '1' }).toString() })
  const w1 = await program('/v1/aufgaben', { key, body: { titel: 'Weg damit' } })
  check('Schreiben: 201 mit Kennung, auch als Formular', [a1, o1, t1, w1].every((r) => r.status === 201 && /^[a-f0-9]{24}$/.test(r.data.id)), JSON.stringify([a1, o1, t1, w1]))
  check('fremdId: zweites Mal kein neuer Eintrag', o2.status === 200 && o2.data.schonDa === true && o2.data.id === o1.data.id && readdirSync(join(dir, 'privat', 'api', 'eingang')).length === 4)
  check('Prüfungen: Name fehlt, E-Mail, Datum, kein JSON, zu groß', (await program('/v1/anfragen', { key, body: { name: ' ' } })).status === 400 && (await program('/v1/anfragen', { key, body: { name: 'X', email: 'kein' } })).status === 400 && (await program('/v1/aufgaben', { key, body: { titel: 'X', faellig: '2027-02-31' } })).status === 400 && (await program('/v1/aufgaben', { key, raw: '{kaputt', headers: { 'Content-Type': 'application/json' } })).status === 400 && (await program('/v1/anfragen', { key, body: { name: 'X', text: 'y'.repeat(40000) } })).status === 413)
  check('Stand für das andere Programm: wartet', (await program(`/v1/eingang/${o1.data.id}`, { key })).data?.stand === 'wartet')
  const before = { c: demo.vertrieb.cases.length, o: demo.objects.length, t: demo.aufgaben.items.length }
  check('Nichts ändert sich von selbst', SP.json('vertrieb/vertrieb.json')?.cases.length === before.c)
  await page.evaluate(async () => (await import('/src/ui/views/schnittstellen.js')).syncApi())
  const inbox = await O.waitFor(async () => (await page.$('.ss-inbox')) && O.text('.ss-inbox'), 10000)
  check('Eingang in der App: vier Einträge, Text nicht als HTML', /Eingang \(4\)/.test(inbox || '') && /Muster GmbH/.test(inbox) && /<b>300 m²<\/b>/.test(inbox) && !(await page.$('.ss-inbox b')), inbox || '')
  const todo = await page.evaluate(async () => (await import('/src/ui/modals/todo.js')).computeTodo().extra.find((x) => x.source.id === 'schnittstellen')?.items.length || 0)
  check('In „Zu erledigen“', todo === 4, String(todo))
  await page.evaluate(() => scrollTo(0, 0))
  await page.screenshot({ path: join(dir, 'eingang.png') })

  // ------------------------------------------------ 6. Übernehmen, verwerfen
  await page.click(`#ss-e-${w1.data.id} [data-action="ss-drop"]`)
  await page.click(`#ss-e-${w1.data.id} [data-action="ss-drop"]`)
  await O.waitFor(async () => !(await page.$(`#ss-e-${w1.data.id}`)), 5000)
  await page.click(`#ss-e-${a1.data.id} [data-action="ss-take"]`)
  await O.waitFor(async () => !(await page.$(`#ss-e-${a1.data.id}`)), 5000)
  await page.click(`#ss-e-${t1.data.id} [data-action="ss-take"]`)
  await O.waitFor(async () => !(await page.$(`#ss-e-${t1.data.id}`)), 5000)
  await page.click(`#ss-e-${o1.data.id} [data-action="ss-take"]`)
  const sheet = await O.waitFor(async () => (await page.$('#ob-name')) && page.inputValue('#ob-name'), 10000)
  check('Letzter Eintrag: das neue Objekt geht gleich auf', sheet === 'Bürohaus Muster', String(sheet))
  const c1 = await O.waitFor(() => SP.json('vertrieb/vertrieb.json')?.cases.find((c) => c.id === `vf-api-${a1.data.id}`), 15000)
  check('Anfrage im Vertrieb: Nummer, Stufe, Kontakt, Quelle', !!c1 && c1.stage === 'anfrage' && !!c1.no && c1.lead.email === 'alex@muster.example' && c1.source === 'website' && /300 m²/.test(c1.note), JSON.stringify(c1))
  const obj = await O.waitFor(() => (SP.json('stammdaten.json')?.objects || SP.json('stammdaten/objekte.json')?.objects || Object.values([...SP.drive.items.keys()].filter((k) => /objekt|stamm/.test(k)).map((k) => JSON.parse(SP.drive.items.get(k).content))).flatMap((d) => d.objects || [])).find((o) => o.id === `o-api-${o1.data.id}`), 15000)
  check('Objekt in der Objektliste mit Ansprechperson', !!obj && obj.contacts?.[0]?.phone === '0662 123456' && !!obj.short, JSON.stringify(obj))
  const task = await O.waitFor(() => SP.json('aufgaben/aufgaben.json')?.items.find((t) => t.id === `au-api-${t1.data.id}`), 15000)
  check('Aufgabe angelegt, dringend', !!task && task.priority === 'hoch' && task.due === addDays(today, 2), JSON.stringify(task))
  check('Kein Eintrag mehr am Webspace', !!(await O.waitFor(() => !readdirSync(join(dir, 'privat', 'api', 'eingang')).length, 8000)))
  check('Stand für das andere Programm: übernommen bzw. verworfen', (await program(`/v1/eingang/${o1.data.id}`, { key })).data?.stand === 'uebernommen' && (await program(`/v1/eingang/${w1.data.id}`, { key })).data?.stand === 'verworfen')
  const o3 = await program('/v1/objekte', { key, body: { name: 'Bürohaus Muster', fremdId: 'K-1001' } })
  check('fremdId auch nach dem Übernehmen nicht doppelt', o3.status === 200 && o3.data.stand === 'uebernommen' && !readdirSync(join(dir, 'privat', 'api', 'eingang')).length)

  // ------------------------------------------------ 7. Adresse beim Objekt über Google
  const n = googled.length
  await page.fill('#ob-address', 'Musterweg 7, Salzburg')
  await page.press('#ob-address', 'Tab')
  const found = await O.waitFor(() => googled.slice(n).includes('Musterweg 7, Salzburg'), 10000)
  const coords = await O.waitFor(() => page.evaluate((id) => import('/src/ui/context.js').then((c) => c.app.data.objects.find((o) => o.id === id)?.lat === 47.8123), `o-api-${o1.data.id}`), 10000)
  check('Adresse beim Objekt: über Google gesucht, Koordinaten übernommen', !!found && !!coords, JSON.stringify(googled))

  // ------------------------------------------------ 8. Ausschalten, löschen
  await goto(O)
  await page.waitForSelector('.ss-row [data-action="ss-key-toggle"]')
  await page.click('.ss-row [data-action="ss-key-toggle"]')
  await O.toastWait(/ausgeschaltet/)
  check('Ausgeschaltet: kein Zugang, Kopie gelöscht', (await program('/v1/objekte', { key })).status === 401 && !existsSync(join(dir, 'privat', 'api', 'stand.json')))
  await page.click('.ss-row [data-action="ss-key-toggle"]')
  await O.toastWait(/eingeschaltet/)
  check('Wieder an: Kopie kommt neu', !!(await O.waitFor(() => existsSync(join(dir, 'privat', 'api', 'stand.json')), 15000)) && (await program('/v1/objekte', { key })).status === 200)
  await page.click('.ss-row [data-action="ss-key-del"]')
  await page.click('.ss-row [data-action="ss-key-del"]')
  await O.toastWait(/gelöscht/)
  check('Gelöscht: kein Zugang', (await program('/v1/objekte', { key })).status === 401 && JSON.parse(privat('api.json')).schluessel.length === 0)
  const all = served.slice(again).join('\n')
  check('Antworten an die App: nie ganze Schlüssel, Passwort oder Hashwert', ![GOOD, BAD, key, 'geheim-pass-99'].some((x) => all.includes(x)) && !/"hash"/.test(served.join('')))

  // ------------------------------------------------ 9. Falsche Schlüssel
  let last = 0
  for (let i = 0; i < 25; i++) last = (await program('/v1', { key: `cln_nein${i}` })).status
  check('Viele falsche Schlüssel: gesperrt (429)', last === 429)

  // ------------------------------------------------ 10. ohne Vollzugriff
  const L = await open('ol@cleanos.at')
  check('Objektleitung: keine Seite', await L.page.evaluate(async () => !(await import('/src/ui/context.js')).navSections().some((s) => JSON.stringify(s).includes('"schnittstellen"'))))
  const forbidden = await fetch(`http://127.0.0.1:${PHP}/dienste.php?aktion=verbindungen`, { headers: { 'X-Microsoft-Token': token('ol@cleanos.at') } })
  check('Objektleitung: auch am Webspace 403', forbidden.status === 403)
  await L.ctx.close()

  // ------------------------------------------------ 11. Handy, Browser-Modus
  const M = await open('office@cleanos.at', { mobile: true })
  await goto(M)
  check('Handy 390 px: kein Querscrollen', await M.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1))
  await M.page.screenshot({ path: join(dir, 'handy.png'), fullPage: true })
  await M.page.click('[data-action="ss-key-new"]')
  await wait(500)
  await M.page.screenshot({ path: join(dir, 'handy-dialog.png') })
  check('Handy: Dialog ohne Querscrollen', await M.page.evaluate(() => document.querySelector('.modal').scrollWidth <= innerWidth + 1))
  await M.ctx.close()
  await O.ctx.close()
  const D = await openApp(browser, APP, { errors, hash: '#schnittstellen' })
  const demoText = await D.waitFor(async () => /Als Datei/.test(await D.text('main')) && D.text('main'), 20000)
  check('Beispieldaten: ehrlicher Hinweis statt Fehler', /sobald die App mit SharePoint läuft/.test(demoText || ''), (demoText || '').slice(0, 200))
  await D.page.click('main [data-action="ss-goto"][data-tab="bank"]')
  check('Bank: öffnet den Reiter Bank', !!(await D.waitFor(async () => /Kontoauszug/.test(await D.text('main')), 15000)))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
php.kill()
stub.close()
await finish(browser, [server], errors)
