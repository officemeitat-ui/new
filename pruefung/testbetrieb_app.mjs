// Testbetrieb (ui/testbetrieb.js, core/testbetrieb.js) im SharePoint-Betrieb (Graph-Attrappe):
//  1. ?testbetrieb=1: Leiste „Testbetrieb“, Daten im Ordner Plattform-Test (mit Beispieldaten), echter Ordner unverändert.
//  2. E-Mail über Graph nur simuliert (kommt nicht an), Kundenbereich am Webspace gesperrt, KI und SharePoint gehen.
//  3. Gemerkt nach dem Neuladen ohne Parameter; Systemcheck „Testbetrieb beenden“ → wieder die echten Daten.
//  4. Handy 390 px: Leiste ohne Querscrollen.
// Port 19907.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19907
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const real = createDemoData(mondayOf(today))
  real.employees = real.employees.slice(0, 3).map((e, i) => ({ ...e, name: `Echt Person ${i + 1}` }))
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(real, []))
  const before = JSON.stringify(SP.json('daten/stammdaten.json'))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#week' })
  await O.page.waitForSelector('main', { timeout: 30000 })
  check('Echtbetrieb: echte Daten, keine Leiste', /Echt Person 1/.test(await O.text('main')) && !(await O.page.$('.test-banner')))

  // ------------------------------------------------ 1. Testbetrieb starten
  await O.page.goto(`http://localhost:${APP}/?testbetrieb=1#week`)
  await O.page.waitForSelector('.test-banner', { timeout: 30000 })
  await O.page.waitForFunction(() => (document.body.innerText || '').includes('Woche planen') || !!document.querySelector('main .section-head'), null, { timeout: 30000 })
  const banner = await O.text('.test-banner')
  check('Leiste „Testbetrieb“ mit Ordner', /Testbetrieb/.test(banner) && /Plattform-Test/.test(banner) && /nichts wird gesendet/.test(banner), banner)
  const testData = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.employees.map((e) => e.name))
  check('Testordner mit Beispieldaten (nicht die echten)', testData.length > 3 && !testData.some((n) => /^Echt Person/.test(n)), testData.slice(0, 4).join(', '))
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.data.employees[0].note = 'Testnotiz'
    c.persist()
    await c.app.service.flush()
  })
  await O.waitFor(() => !!SP.drive.items.get('Plattform-Test/daten/stammdaten.json'), 15000)
  await O.waitFor(() => SP.drive.items.get('Plattform-Test/daten/stammdaten.json').content.toString().includes('Testnotiz'), 15000)
  check('gespeichert im Ordner Plattform-Test', SP.drive.items.get('Plattform-Test/daten/stammdaten.json').content.toString().includes('Testnotiz'))
  check('echter Ordner unverändert', JSON.stringify(SP.json('daten/stammdaten.json')) === before)

  // ------------------------------------------------ 2. Nichts nach außen
  const mail = await O.page.evaluate(async () => (await fetch('https://graph.microsoft.com/v1.0/me/sendMail', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ message: { subject: 'Test' } }) })).status)
  check('E-Mail nur simuliert (202, kommt nicht an)', mail === 202 && SP.sent.length === 0)
  await O.toastWait(/nicht gesendet \(Testbetrieb\)/)
  const portal = await O.page.evaluate(async () => {
    const r = await fetch('kunden.php?aktion=angebot', { method: 'POST', body: '{}' })
    return { status: r.status, text: (await r.json()).error.message }
  })
  check('Kundenbereich am Webspace gesperrt', portal.status === 503 && /Testbetrieb gesperrt/.test(portal.text))

  // ------------------------------------------------ 3. gemerkt, beenden
  await O.page.goto(`http://localhost:${APP}/#week`)
  await O.page.waitForFunction(() => (document.body.innerText || '').includes('Woche planen') || !!document.querySelector('main .section-head'), null, { timeout: 30000 }).catch(async (e) => {
    console.log((await O.page.evaluate(() => document.body.innerText)).slice(0, 1500))
    throw e
  })
  check('nach dem Neuladen ohne Parameter: weiter Testbetrieb', !!(await O.page.$('.test-banner')))
  await O.view('system')
  await O.page.waitForSelector('main [data-action="system-test"]', { timeout: 15000 })
  check('Systemcheck: „Testbetrieb beenden“', /Testbetrieb beenden/.test(await O.text('main [data-action="system-test"]')))
  await O.waitFor(async () => /Testbetrieb\s*aktiv: Ordner Plattform-Test/.test(await O.text('main')), 20000)
  check('Systemcheck: Testbetrieb aktiv', /Testbetrieb\s*aktiv: Ordner Plattform-Test/.test(await O.text('main')))
  // Beenden speichert erst und lädt dann neu. Die App öffnet nach dem Start von selbst „Zu erledigen“, wenn es neue
  // Punkte gibt – der Dialog kann genau jetzt über dem Knopf liegen: Aktion direkt auslösen statt klicken
  await Promise.all([O.page.waitForNavigation({ timeout: 60000 }), O.act('system-test')])
  await O.page.waitForFunction(() => (document.body.innerText || '').includes('Woche planen') || !!document.querySelector('main .section-head'), null, { timeout: 30000 })
  await O.view('week')
  await O.waitFor(async () => /Echt Person 1/.test(await O.text('main')), 20000)
  check('beendet: echte Daten, keine Leiste', /Echt Person 1/.test(await O.text('main')) && !(await O.page.$('.test-banner')), `${O.page.url()} | ${(await O.page.evaluate(() => document.body.innerText)).slice(0, 300)}`)

  // ------------------------------------------------ 4. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#week', mobile: true })
  await M.page.goto(`http://localhost:${APP}/?testbetrieb=1#week`)
  await M.page.waitForSelector('.test-banner', { timeout: 30000 })
  await M.page.waitForFunction(() => (document.querySelector('main')?.innerText || '').length > 50, null, { timeout: 30000 })
  const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px: Leiste ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
