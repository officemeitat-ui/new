// Mandanten (ui/mandanten.js, core/mandanten.js) im SharePoint-Betrieb (Graph-Attrappe) mit zwei Firmen in config.json:
//  1. ?mandant=sued: Daten aus Mandanten/Sued, Name in der Seitenleiste.
//  2. Neu laden: gemerkt, keine Auswahl mehr; Speichern landet nur im Ordner des Mandanten.
//  3. „Mandant wechseln“ → Seite „Firma wählen“ → „Cleanos“ → Daten aus Plattform.
//  4. Testbetrieb im Mandanten: Ordner Mandanten/Sued-Test.
// Port 19909.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19909
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.config.mandanten = [
    { id: 'haupt', name: 'Cleanos', folder: 'Plattform' },
    { id: 'sued', name: 'Cleanos Süd GmbH', folder: 'Mandanten/Sued' },
  ]
  const a = createDemoData(mondayOf(today))
  a.employees = a.employees.slice(0, 2).map((e, i) => ({ ...e, name: `Haupt Person ${i + 1}` }))
  const b = createDemoData(mondayOf(today))
  b.employees = b.employees.slice(0, 2).map((e, i) => ({ ...e, name: `Süd Person ${i + 1}` }))
  SP.seed(splitData(a, []))
  for (const [p, d] of Object.entries(splitData(b, []))) SP.drive.items.set(`Mandanten/Sued/${p}`, { id: `s-${p}`, path: `Mandanten/Sued/${p}`, name: p.split('/').pop(), content: Buffer.from(JSON.stringify(d)), type: 'application/json', eTag: `"{s-${p}},1"`, modified: new Date().toISOString(), by: 'Vorbereitung', version: 1 })
  const beforeA = SP.drive.items.get('Plattform/daten/stammdaten.json').content.toString()

  // ------------------------------------------------ 1. ?mandant=sued springt direkt
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '?mandant=sued#week' })
  const page = O.page
  await page.waitForFunction(() => document.body.innerText.includes('Süd Person 1'), null, { timeout: 30000 })
  const side = await page.evaluate(() => document.querySelector('.sb-brand')?.innerText || '')
  check('?mandant=sued: Daten aus Mandanten/Sued, Name in der Seitenleiste', /Cleanos Süd GmbH/.test(side) && !(await page.evaluate(() => document.body.innerText)).includes('Haupt Person 1'), side)

  // ------------------------------------------------ 2. gemerkt, Speichern nur im Ordner des Mandanten
  await page.goto(`http://localhost:${APP}/#week`)
  await page.waitForFunction(() => document.body.innerText.includes('Süd Person 1'), null, { timeout: 30000 })
  check('neu laden: gemerkt, keine Auswahl', !(await page.$('[data-action="mandant-pick"]')))
  await page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.data.employees[0].note = 'Notiz Süd'
    c.persist()
    await c.app.service.flush()
  })
  await wait(500)
  check('gespeichert in Mandanten/Sued, Plattform unverändert', SP.drive.items.get('Mandanten/Sued/daten/stammdaten.json').content.toString().includes('Notiz Süd') && SP.drive.items.get('Plattform/daten/stammdaten.json').content.toString() === beforeA)

  // ------------------------------------------------ 3. wechseln über die Auswahl
  await page.evaluate(async () => (await import('/src/ui/context.js')).ACTIONS['mandant-switch']())
  await page.waitForSelector('[data-action="mandant-pick"]', { timeout: 30000 })
  const picker = await page.evaluate(() => document.body.innerText)
  check('„Mandant wechseln“: Seite „Firma wählen“ mit beiden Firmen', /Firma wählen/.test(picker) && /Cleanos Süd GmbH/.test(picker) && /\bCleanos\b/.test(picker))
  await page.click('[data-action="mandant-pick"][data-id="haupt"]')
  await page.waitForFunction(() => document.body.innerText.includes('Haupt Person 1'), null, { timeout: 30000 })
  check('gewechselt: Daten aus Plattform', !(await page.evaluate(() => document.body.innerText)).includes('Süd Person 1'))
  const menu = await page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    return !!c.app.mandant && c.app.mandant.id === 'haupt'
  })
  check('Mandant gemerkt (haupt)', menu)

  // ------------------------------------------------ 4. ?mandant=sued, Testbetrieb im Mandanten
  await page.goto(`http://localhost:${APP}/?mandant=sued&testbetrieb=1#week`)
  await page.waitForSelector('.test-banner', { timeout: 30000 })
  const banner = await page.evaluate(() => document.querySelector('.test-banner').innerText)
  check('?mandant=sued mit Testbetrieb: Ordner Mandanten/Sued-Test', /Mandanten\/Sued-Test/.test(banner), banner)
  await page.evaluate(() => {
    localStorage.removeItem('cleanos-testbetrieb')
  })
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
