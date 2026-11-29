// Subunternehmer (Personal → Subunternehmer, core/subunternehmer.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten, als Buchhaltung (bearbeitet) und Objektleitung (liest):
//  1. Firma ohne Namen → Hinweis; mit Name, falscher UID → Hinweis; richtig → gespeichert, „nicht einsetzbar (fehlt …)“.
//  2. Nachweise Gewerbe und Haftpflicht (gültig bis in 10 Tagen) hochladen, Einsatz im Objekt → einsetzbar, Haftpflicht
//     „läuft bald ab“; „Zu erledigen“ meldet es.
//  3. Objektleitung liest ohne Bearbeiten; Handy 390 px ohne Querscrollen.
// Port 19895.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19895
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const PDF = Buffer.from('%PDF-1.4\n%%EOF\n')
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { buchhaltung: ['bh@cleanos.at'], objektleitung: ['ol@cleanos.at'] } } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const B = await SP.open(browser, APP, { email: 'bh@cleanos.at', name: 'Berta Buch', errors, hash: '#subunternehmer' })
  const firms = () => SP.json('subunternehmer/subunternehmer.json')?.companies || []

  // ------------------------------------------------ 1. Firma
  await B.page.waitForSelector('main .section-head [data-action="sub-open"]', { timeout: 30000 })
  await B.page.click('main .section-head [data-action="sub-open"]')
  await B.page.waitForSelector('.modal #sub-name')
  await B.page.click('.modal [data-action="sub-save"]')
  check('Ohne Namen: Hinweis', !!(await B.toastWait(/Namen der Firma/)))
  await B.page.fill('#sub-name', 'Glas Profi GmbH')
  await B.page.fill('#sub-uid', '12345')
  await B.page.click('.modal [data-action="sub-save"]')
  check('Falsche UID: Hinweis', !!(await B.toastWait(/UID-Nummer/)))
  await B.page.fill('#sub-uid', 'ATU12345678')
  await B.page.fill('#sub-services', 'Glasreinigung')
  await B.page.click('.modal [data-action="sub-save"]')
  check('Gespeichert, noch nicht einsetzbar', !!(await B.toastWait(/Glas Profi GmbH gespeichert – noch nicht einsetzbar \(fehlt/)))
  const f1 = await B.waitFor(() => firms()[0], 15000)
  check('In subunternehmer.json', !!f1 && f1.uid === 'ATU12345678')

  // ------------------------------------------------ 2. Nachweise, Einsatz
  await B.page.click('main [data-action="sub-open"][data-id]')
  await B.page.waitForSelector('.modal #sub-d-type')
  await B.page.selectOption('#sub-d-type', 'gewerbe')
  await B.page.setInputFiles('#sub-d-file', { name: 'gisa.pdf', mimeType: 'application/pdf', buffer: PDF })
  await B.page.click('.modal [data-action="sub-doc-add"]')
  await B.toastWait(/Gewerbeberechtigung .* hinzugefügt/)
  await B.page.selectOption('#sub-d-type', 'haftpflicht')
  await B.page.setInputFiles('#sub-d-file', { name: 'polizze.pdf', mimeType: 'application/pdf', buffer: PDF })
  await B.page.click('.modal [data-action="sub-doc-add"]')
  check('Haftpflicht ohne „gültig bis“: Hinweis', !!(await B.toastWait(/gültig bis/)))
  await B.page.fill('#sub-d-valid', addDays(today, 10))
  await B.page.click('.modal [data-action="sub-doc-add"]')
  await B.toastWait(/Betriebshaftpflicht.* hinzugefügt/)
  const obj = await B.page.$eval('#sub-a-obj option:nth-child(2)', (o) => o.value) // erste Option: „– wählen –“
  await B.page.selectOption('#sub-a-obj', obj)
  await B.page.fill('#sub-a-scope', 'Glasreinigung außen')
  await B.page.fill('#sub-a-price', '450')
  await B.page.click('.modal [data-action="sub-asg-add"]')
  await B.waitFor(async () => /Glasreinigung außen/.test(await B.text('.modal')), 5000)
  await B.page.click('.modal [data-action="sub-save"]')
  check('Gespeichert, einsetzbar', !!(await B.toastWait(/Glas Profi GmbH gespeichert\.$/)))
  const f2 = await B.waitFor(() => firms()[0]?.docs?.length === 2 && firms()[0], 15000)
  check('Nachweise und Einsatz in subunternehmer.json', !!f2 && f2.docs.some((d) => d.type === 'haftpflicht' && d.validUntil === addDays(today, 10)) && f2.assignments[0].price === 450, JSON.stringify(f2).slice(0, 300))
  check('Liste: einsetzbar, Nachweis läuft bald ab', /einsetzbar/.test(await B.text('main')) && /läuft bald ab/.test(await B.text('main')))
  const todo = await B.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    const c = await import('/src/core/dates.js')
    return t.SOURCES.find((s) => s.id === 'subunternehmer')?.compute(c.todayISO()).map((x) => x.text) || null
  })
  check('„Zu erledigen“: Haftpflicht läuft ab', Array.isArray(todo) && todo.some((x) => /Betriebshaftpflichtversicherung gültig bis/.test(x)), JSON.stringify(todo))

  // ------------------------------------------------ 3. Objektleitung, Handy
  await B.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await B.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const L = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#subunternehmer' })
  await L.waitFor(async () => /Glas Profi GmbH/.test(await L.text('main')), 20000)
  check('Objektleitung: liest, ohne Anlegen', /Glas Profi GmbH/.test(await L.text('main')) && !(await L.page.$('main .section-head [data-action="sub-open"]')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
