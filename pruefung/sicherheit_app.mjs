// IT-Sicherheit im SharePoint-Betrieb (Graph-Attrappe) mit nachgestelltem dienste.php:
//  1. Kopie im Gerät verschlüsselt: in IndexedDB nur verschlüsselte Einträge (enc 1), Schlüssel nicht auslesbar.
//  2. Systemcheck: „Kopie im Gerät verschlüsselt“, „Anmeldung mit MFA“ (amr im Token), dienste.php antwortet.
//  3. Fehlerprotokoll: ein Programmfehler erscheint im Reiter „Fehler“ (E-Mail unkenntlich) und geht an dienste.php.
//  4. Webhooks: Ziel anlegen (Geheimnis einmal sichtbar), Test senden; Regel „Dann: Webhook senden“ meldet eine neue
//     Reklamation einmal und vermerkt „Webhook gesendet“.
//  5. Datensicherung: ZIP herunterladen und prüfen → „Wiederherstellungstest bestanden“, Kachel mit Datum.
//  6. Neu laden ohne Netz: die App startet aus der verschlüsselten Kopie im Gerät.
// Port 19905.
import { readFileSync } from 'node:fs'
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19905
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const posted = { fehler: [], senden: [], einrichten: [] }
let hooks = { ziele: [], geheimnisEnde: '', log: [] }
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#week' })
  await O.ctx.route(/\/dienste\.php/, async (route) => {
    const req = route.request()
    const aktion = new URL(req.url()).searchParams.get('aktion')
    const body = JSON.parse(req.postData() || 'null')
    const json = (b) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(b) })
    if (aktion === 'fehler') {
      posted.fehler.push(...(body?.eintraege || []))
      return json({ gespeichert: body?.eintraege?.length || 0 })
    }
    if (aktion === 'fehler-liste') return json({ eintraege: posted.fehler.map((e) => ({ ...e, wer: 'Petra Leitner' })).reverse() })
    if (aktion === 'webhooks') return json(hooks)
    if (aktion === 'webhooks-einrichten') {
      posted.einrichten.push(body)
      const neu = !hooks.geheimnisEnde
      hooks = { ...hooks, ziele: body.ziele.map((z, i) => ({ id: z.id || `z${i + 1}abc`, name: z.name, url: 'https://prod.example/…', ereignisse: z.ereignisse, aktiv: z.aktiv })), geheimnisEnde: 'f00d' }
      return json({ ...hooks, ...(neu ? { geheimnis: 'a'.repeat(44) + 'f00d' } : {}) })
    }
    if (aktion === 'webhook-test') {
      hooks.log = [{ at: new Date().toISOString(), ziel: hooks.ziele[0]?.name, ereignis: 'test', ok: true, status: 200, fehler: '' }, ...hooks.log]
      return json({ gesendet: 1, ziele: 1, ergebnis: [{ ok: true }] })
    }
    if (aktion === 'webhook-senden') {
      posted.senden.push(body)
      return json({ gesendet: 1, ziele: 1, ergebnis: [{ ok: true }] })
    }
    return route.fulfill({ status: 404, body: '{}' })
  })
  await O.page.waitForSelector('main', { timeout: 30000 })
  const firstName = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.employees[0].name)

  // ------------------------------------------------ 1. Verschlüsselte Kopie im Gerät
  const raw = await O.waitFor(
    () =>
      O.page.evaluate(async () => {
        const dbs = (await indexedDB.databases()).filter((d) => /^dienstplan-offline:/.test(d.name) && !/mattentouren/.test(d.name))
        if (!dbs.length) return null
        const db = await new Promise((res, rej) => Object.assign(indexedDB.open(dbs[0].name), { onsuccess: (e) => res(e.target.result), onerror: rej }))
        const all = (store) => new Promise((res) => (db.transaction(store).objectStore(store).getAll().onsuccess = (e) => res(e.target.result)))
        const docs = await all('docs')
        const key = await new Promise((res) => (db.transaction('meta').objectStore('meta').get('schluessel').onsuccess = (e) => res(e.target.result)))
        db.close()
        if (!docs.length) return null
        const text = new TextDecoder('utf-8', { fatal: false })
        return { n: docs.length, sealed: docs.every((v) => v.enc === 1 && v.data instanceof ArrayBuffer), plain: docs.some((v) => JSON.stringify(v).includes('employees') || text.decode(v.data || new ArrayBuffer(0)).includes('employees')), keyType: key?.type, extractable: key?.extractable, alg: key?.algorithm?.name }
      }),
    20000,
  )
  check('Kopie im Gerät: nur verschlüsselte Einträge', raw?.n > 0 && raw.sealed && !raw.plain, JSON.stringify(raw))
  check('Schlüssel: AES-GCM, nicht auslesbar', raw?.keyType === 'secret' && raw.extractable === false && raw.alg === 'AES-GCM', JSON.stringify(raw))

  // ------------------------------------------------ 2. Systemcheck
  const b64 = (o) => Buffer.from(JSON.stringify(o)).toString('base64url')
  const jwt = `${b64({ alg: 'none' })}.${b64({ amr: ['pwd', 'mfa'], tid: 't' })}.x`
  await O.page.evaluate(async (t) => {
    const c = await import('/src/ui/context.js')
    c.app.auth.getToken = async () => t
  }, jwt)
  await O.view('system')
  await O.waitFor(async () => /Anmeldung mit MFA/.test(await O.text('main')), 20000)
  const sys = await O.text('main')
  check('Systemcheck: Kopie im Gerät verschlüsselt', /Kopie im Gerät verschlüsselt\s*AES-256/.test(sys), sys.slice(sys.indexOf('Sicherheit'), sys.indexOf('Sicherheit') + 300))
  check('Systemcheck: Anmeldung mit MFA erkannt', /Anmeldung mit MFA\s*diese Anmeldung mit zweitem Faktor/.test(sys))
  check('Systemcheck: dienste.php antwortet', /Fehlerprotokoll und Webhooks am Webspace\s*dienste\.php antwortet/.test(sys))
  check('Systemcheck: Wiederherstellungstest fehlt noch', /Wiederherstellungstest\s*noch keiner/.test(sys))

  // ------------------------------------------------ 3. Fehlerprotokoll
  await O.page.evaluate(() => {
    const err = new TypeError("Cannot read properties of undefined (reading 'x') für erika@firma.at")
    window.dispatchEvent(new ErrorEvent('error', { message: err.message, filename: 'http://localhost/src/ui/app.js', lineno: 12, error: err }))
    window.dispatchEvent(new ErrorEvent('error', { message: 'Failed to fetch', error: new TypeError('Failed to fetch') }))
  })
  await O.page.click('main [data-action="system-tab"][data-v="fehler"]')
  await O.waitFor(async () => posted.fehler.length > 0 && /Alle Geräte/.test(await O.text('main')) && /Petra Leitner/.test(await O.text('main')), 15000)
  const errText = await O.text('main')
  check('Reiter „Fehler“: Fehler dieses Geräts, E-Mail unkenntlich', /TypeError: Cannot read properties of undefined \(reading 'x'\) für \[E-Mail\]/.test(errText) && !/erika@firma/.test(errText))
  check('Netzfehler nicht protokolliert', !/Failed to fetch/.test(errText))
  check('an dienste.php gemeldet (ohne Klartext-Adresse)', posted.fehler.length === 1 && /\[E-Mail\]/.test(posted.fehler[0].meldung) && posted.fehler[0].ansicht === 'system' && !('gemeldet' in posted.fehler[0]), JSON.stringify(posted.fehler[0]))
  check('alle Geräte: Liste vom Webspace mit Person', /Alle Geräte[\s\S]*Petra Leitner/.test(errText))

  // ------------------------------------------------ 4. Webhooks
  await O.view('automationen')
  await O.waitFor(async () => /Noch kein Ziel/.test(await O.text('main')), 15000)
  await O.page.click('main [data-action="aut-hook-edit"]')
  await O.page.waitForSelector('.modal #aut-hook-name')
  await O.page.fill('#aut-hook-name', 'Power Automate Büro')
  await O.page.fill('#aut-hook-url', 'http://unsicher.example/a')
  await O.page.click('.modal [data-action="aut-hook-save"]')
  await O.toastWait(/https:\/\//)
  check('nur https erlaubt', posted.einrichten.length === 0)
  await O.page.fill('#aut-hook-url', 'https://prod.example/workflows/1?sig=GEHEIM')
  await O.page.check('.modal input[name="aut-hook-ev"][value="reklamation_neu"]')
  await O.page.click('.modal [data-action="aut-hook-save"]')
  await O.toastWait(/gespeichert/)
  const hookText = await O.text('main')
  check('Ziel angelegt: Geheimnis einmal sichtbar, Adresse gekürzt', /nur jetzt sichtbar/.test(hookText) && /prod\.example\/…/.test(hookText) && !/GEHEIM/.test(hookText) && posted.einrichten[0]?.ziele?.[0]?.url === 'https://prod.example/workflows/1?sig=GEHEIM' && posted.einrichten[0].ziele[0].ereignisse.join() === 'reklamation_neu', JSON.stringify(posted.einrichten[0]))
  await O.page.click('main [data-action="aut-hook-test"]')
  await O.toastWait(/Test angekommen/)
  check('Test senden', /Zuletzt gesendet/.test(await O.text('main')))
  // Regel: neue Reklamation → Webhook
  await O.page.click('main .section-head [data-action="aut-edit"]')
  await O.page.waitForSelector('.modal #aut-name')
  await O.page.fill('#aut-name', 'Reklamation an Power Automate')
  await O.page.selectOption('#aut-trigger', 'reklamation_neu')
  await O.page.waitForSelector('.modal #aut-param')
  await O.page.selectOption('#aut-then', 'webhook')
  await O.waitFor(async () => /dann Webhook senden/.test(await O.text('.modal #aut-sentence')), 5000)
  await O.page.click('.modal [data-action="aut-save"]')
  await O.toastWait(/gespeichert/)
  await O.page.evaluate(async (d) => {
    const c = await import('/src/ui/context.js')
    const r = (c.app.data.reklamationen ||= { items: [] })
    ;(r.items ||= []).push({ id: 'rkprobe', status: 'offen', received: d, date: d, kind: 'Reinigung', text: 'Boden im Eingang nicht gewischt', objectId: c.app.data.objects[0].id })
    const a = await import('/src/ui/views/automationen.js')
    a.runAutomations()
  }, today)
  await O.waitFor(() => posted.senden.some((x) => /rk:rkprobe$/.test(x.daten.fall)), 15000)
  const mine = posted.senden.find((x) => /rk:rkprobe$/.test(x.daten.fall)) || { daten: {} }
  check('Webhook gesendet: Auslöser, Fall, nur Regel und Fall', posted.senden.every((x) => x.ereignis === 'reklamation_neu') && /Reklamation/.test(mine.daten.titel) && mine.daten.regel === 'Reklamation an Power Automate' && Object.keys(mine.daten).join() === 'regel,ausloeser,ausloeserText,fall,titel,text,bereich', JSON.stringify(mine))
  const n = posted.senden.length
  await wait(500)
  await O.page.evaluate(async () => (await import('/src/ui/views/automationen.js')).runAutomations())
  await wait(800)
  check('einmal je Fall', posted.senden.length === n, `${n} → ${posted.senden.length}`)
  const logged = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.assistenz.automations.log.filter((e) => e.state === 'gesendet').length)
  check('Verlauf: „Webhook gesendet“ je Fall', logged === n, `${logged} von ${n}`)

  // ------------------------------------------------ 5. Datensicherung mit Wiederherstellungstest
  await O.view('sicherung')
  await O.page.click('main [data-action="sich-liste"]')
  await O.page.waitForSelector('main [data-action="sich-start"]', { timeout: 20000 })
  const [download] = await Promise.all([O.page.waitForEvent('download', { timeout: 60000 }), O.page.click('main [data-action="sich-start"]')])
  const zipPath = await download.path()
  await O.toastWait(/Sicherung|heruntergeladen/, 30000).catch(() => {})
  await O.page.setInputFiles('#sich-datei', { name: download.suggestedFilename(), mimeType: 'application/zip', buffer: readFileSync(zipPath) })
  await O.waitFor(async () => /Wiederherstellungstest (bestanden|nicht bestanden)/.test(await O.text('main')), 60000)
  const sich = await O.text('main')
  check('Wiederherstellungstest bestanden', /Wiederherstellungstest bestanden/.test(sich), sich.slice(sich.indexOf('Wiederherstellungstest'), sich.indexOf('Wiederherstellungstest') + 300))
  check('Kachel „Wiederherstellungstest“ mit Datum, Ergebnis gespeichert', /Wiederherstellungstest\s*\d{1,2}\.\s?\d{1,2}\.\s?\d{4}/.test(sich) && (await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.settings.sicherung.test?.ok)) === true)
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())

  // ------------------------------------------------ 6. Ohne Netz neu laden
  await O.ctx.unroute(/^https:\/\/graph\.microsoft\.com\//)
  await O.ctx.route(/^https:\/\/graph\.microsoft\.com\//, (r) => r.abort('internetdisconnected'))
  await O.page.goto(`http://localhost:${APP}/#week`)
  await O.page.waitForSelector('main .section-head', { timeout: 30000 })
  // die App öffnet die zuletzt benutzte Ansicht (Datensicherung): zur Woche wechseln
  await O.view('week')
  await O.waitFor(async () => (await O.text('main')).includes(firstName), 30000)
  check('ohne Netz: App startet aus der verschlüsselten Kopie', (await O.text('main')).includes(firstName), (await O.page.evaluate(() => document.body.innerText)).slice(0, 600))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors.filter((e) => !/internetdisconnected|Failed to fetch|ERR_INTERNET_DISCONNECTED/.test(e)))
