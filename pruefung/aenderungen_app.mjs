// Änderungsprotokoll (System → Änderungsprotokoll, core/audit.js, storage/data-service.js → #audit) im SharePoint-Betrieb
// (Graph-Attrappe) mit den Demo-Daten:
//  1. Büro ändert den Namen eines Kunden und den Stundenlohn einer Person → Vermerke in
//     fakturierung/aenderungen/<Jahr>.json und lohn/aenderungen/<Jahr>.json (Person, Feld, alt → neu).
//  2. Ansicht: beide Einträge, Filter nach Bereich und Suche; IBAN-Änderung nur maskiert.
//  3. Buchhaltung sieht nur das Protokoll der Fakturierung (nicht den Lohn); Objektleitung sieht die Ansicht nicht.
//  4. Handy 390 px ohne Querscrollen.
// Port 19886.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19886
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const year = new Date().toISOString().slice(0, 4)
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const docs = splitData(createDemoData(mondayOf(today)), [])
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { buchhaltung: ['bh@cleanos.at'], objektleitung: ['ol@cleanos.at'] } } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#home' })
  await O.page.waitForSelector('main')

  // ------------------------------------------------ 1. Änderungen speichern
  const changed = await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    const cust = c.app.data.fakturierung.customers[0]
    const old = cust.name
    cust.name = `${old} (neu)`
    cust.iban = 'AT021100000123456789'
    const emp = c.app.data.employees.find((e) => !e.exitDate)
    emp.hourlyWage = 14.25
    c.persist()
    await c.app.service.flush()
    return { cust: cust.name, emp: emp.name }
  })
  const fakLog = () => SP.json(`fakturierung/aenderungen/${year}.json`)?.entries || []
  const lohnLog = () => SP.json(`lohn/aenderungen/${year}.json`)?.entries || []
  const f1 = await O.waitFor(() => fakLog().find((e) => e.label.includes(changed.cust)), 15000)
  check('Fakturierung: Vermerk mit Person und Feldern', !!f1 && f1.by === 'Petra Leitner' && f1.kind === 'geändert' && f1.fields.some((f) => f.label === 'Name' && f.to === changed.cust), JSON.stringify(f1))
  check('IBAN nur maskiert', !!f1 && f1.fields.some((f) => f.label === 'IBAN' && f.to === '•••• 6789') && !JSON.stringify(fakLog()).includes('AT021100000123456789'))
  const l1 = await O.waitFor(() => lohnLog().find((e) => e.label === changed.emp), 15000)
  check('Lohn: Stundenlohn mit altem und neuem Wert', !!l1 && l1.fields.some((f) => f.label === 'Stundenlohn' && f.to === '14,25'), JSON.stringify(l1))

  // ------------------------------------------------ 2. Ansicht
  await O.view('aenderungen')
  await O.waitFor(async () => /Stundenlohn/.test(await O.text('main')) && new RegExp(changed.cust.replace(/[()]/g, '.')).test(await O.text('main')), 15000)
  const main = await O.text('main')
  check('Ansicht: beide Einträge', /Stundenlohn/.test(main) && main.includes(changed.cust), main.slice(0, 600))
  check('Menü: unter Unternehmen → Einstellungen', await O.page.evaluate(() => !!document.querySelector('.sidebar [data-section="unternehmen"] .sb-sub [data-view="aenderungen"]')))
  await O.page.selectOption('#aud-area', 'Lohn')
  await O.waitFor(async () => !(await O.text('main .aud-table')).includes(changed.cust), 5000)
  check('Filter Bereich „Lohn“', /Stundenlohn/.test(await O.text('main .aud-table')) && !(await O.text('main .aud-table')).includes(changed.cust))
  await O.page.selectOption('#aud-area', '')
  await O.page.fill('#aud-q', 'IBAN')
  await O.waitFor(async () => !/Stundenlohn/.test(await O.text('main .aud-table')), 5000)
  check('Suche „IBAN“', !/Stundenlohn/.test(await O.text('main .aud-table')) && /•••• 6789/.test(await O.text('main .aud-table')))
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))

  // ------------------------------------------------ 3. Rollen
  const B = await SP.open(browser, APP, { email: 'bh@cleanos.at', name: 'Berta Buch', errors, hash: '#aenderungen' })
  await B.waitFor(async () => (await B.text('main')).includes(changed.cust), 20000)
  const bt = await B.text('main')
  check('Buchhaltung: Fakturierung ja, Lohn nein', bt.includes(changed.cust) && !/Stundenlohn/.test(bt), bt.slice(0, 500))
  const L = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#aenderungen' })
  await wait(2000)
  check('Objektleitung: keine Ansicht', !(await L.page.$('.sidebar [data-view="aenderungen"]')) && !/Stundenlohn|IBAN/.test(await L.text('main')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
