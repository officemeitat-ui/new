// Schadensfälle (Objektservice → Schadensfälle, core/schaeden.js) im SharePoint-Betrieb (Graph-Attrappe) mit den Demo-Daten,
// als Objektleitung:
//  1. Erfassen ohne Angaben → Hinweis; mit Objekt, Tag vor 5 Tagen, Ursache, Schätzung 1.800 €, Versicherung mit Selbstbehalt
//     300 €, Foto → gespeichert als SCH-<Jahr>-001; „Zu erledigen“ meldet „nicht an die Versicherung gemeldet“.
//  2. Kosten dazu, Meldung an die Versicherung und Zahlung → Stand „reguliert“, Verlauf.
//  3. Schadensmeldung als PDF; E-Mail an die Versicherung mit Anhang.
//  4. Auswertung des Jahres; Handy 390 px ohne Querscrollen; Buchhaltung liest, ohne Erfassen.
// Port 19894.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19894
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'], buchhaltung: ['bh@cleanos.at'] } } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#schaeden' })
  const cases = () => SP.json('schaeden/schaeden.json')?.cases || []

  // ------------------------------------------------ 1. Erfassen
  await O.page.waitForSelector('main .impact-stats', { timeout: 30000 })
  check('Ohne Fall: Hinweis', /Kein offener Schadensfall/.test(await O.text('main')))
  await O.page.click('main .section-head [data-action="sch-open"]')
  await O.page.waitForSelector('.modal #sch-title')
  await O.page.click('.modal [data-action="sch-save"]')
  check('Ohne Angaben: Hinweis', !!(await O.toastWait(/was beschädigt wurde/)))
  const obj = await O.page.$eval('#sch-obj option:nth-child(2)', (o) => o.value)
  await O.page.selectOption('#sch-obj', obj)
  await O.page.fill('#sch-date', addDays(today, -5))
  await O.page.fill('#sch-title', 'Parkett verfärbt')
  await O.page.selectOption('#sch-cause', 'reinigungsmittel')
  await O.page.fill('#sch-est', '1.800')
  await O.page.fill('#sch-desc', 'Falsches Mittel auf geöltem Eichenparkett')
  await O.page.fill('#sch-ins-name', 'Beispiel Versicherung')
  await O.page.fill('#sch-ins-pol', 'P-123')
  await O.page.fill('#sch-ins-ded', '300')
  await O.page.setInputFiles('.modal input[data-change="sch-file"][data-kind="photos"]', { name: 'schaden.png', mimeType: 'image/png', buffer: PNG })
  await O.page.waitForSelector('.modal [data-action="sch-file-open"]', { timeout: 15000 })
  check('Eingaben bleiben nach dem Foto', (await O.page.inputValue('#sch-title')) === 'Parkett verfärbt')
  await O.page.click('.modal [data-action="sch-save"]')
  // Nummer und Auswertung gehören zum Jahr des Schadens (Anfang Jänner das Vorjahr)
  const year = addDays(today, -5).slice(0, 4)
  check('Gespeichert mit Nummer', !!(await O.toastWait(new RegExp(`Schadensfall SCH-${year}-001 gespeichert`))))
  const c1 = await O.waitFor(() => cases()[0], 15000)
  check('In schaeden.json: Angaben, Foto, Stand gemeldet', !!c1 && c1.objectId === obj && c1.estimate === 1800 && c1.photos.length === 1 && c1.status === 'gemeldet' && c1.insurance.deductible === 300, JSON.stringify(c1).slice(0, 400))
  const todo = await O.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    const c = await import('/src/core/dates.js')
    return t.SOURCES.find((s) => s.id === 'schaeden')?.compute(c.todayISO()).map((x) => x.s.text) || null
  })
  check('„Zu erledigen“: nicht an die Versicherung gemeldet', Array.isArray(todo) && todo.some((x) => /nicht an die Versicherung gemeldet/.test(x)), JSON.stringify(todo))

  // ------------------------------------------------ 2. Kosten, Meldung, Zahlung
  await O.page.click('main [data-action="sch-open"][data-id]')
  await O.page.waitForSelector('.modal #sch-c-amt')
  check('Nächste Schritte im Dialog', /nicht an die Versicherung gemeldet/.test(await O.text('.modal .sch-steps')))
  await O.page.fill('#sch-c-text', 'Abschleifen und Ölen')
  await O.page.fill('#sch-c-amt', '1.650,00')
  await O.page.click('.modal [data-action="sch-cost-add"]')
  await O.waitFor(async () => /Abschleifen und Ölen/.test(await O.text('.modal')), 5000)
  await O.page.fill('#sch-ins-rep', addDays(today, -1))
  await O.page.fill('#sch-ins-paid', '1350')
  await O.page.fill('#sch-informed', addDays(today, -4))
  await O.page.fill('#sch-measure', 'Einschulung Holzböden')
  await O.page.click('.modal [data-action="sch-save"]')
  await O.toastWait(/gespeichert/)
  const c2 = await O.waitFor(() => cases()[0]?.status === 'reguliert' && cases()[0], 15000)
  check('Stand „reguliert“, Kosten, Verlauf', !!c2 && c2.costs[0].amount === 1650 && /Zahlung Versicherung/.test(c2.history.at(-1).text), JSON.stringify(c2?.history))

  // ------------------------------------------------ 3. PDF, E-Mail
  await O.page.click('main [data-action="sch-open"][data-id]')
  await O.page.waitForSelector('.modal [data-action="sch-pdf"]')
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('.modal [data-action="sch-pdf"]')])
  check('Schadensmeldung als PDF', dl.suggestedFilename() === `Schadensmeldung_SCH-${year}-001_${addDays(today, -5)}.pdf`, dl.suggestedFilename())
  await O.page.click('.modal [data-action="sch-mail"]')
  const mail = await O.waitFor(() => O.page.evaluate(async () => { const c = await import('/src/ui/context.js'); const m = c.app.ui.modal; return m?.type === 'mail-compose' ? { subject: m.subject, files: (m.files || []).map((f) => f.name) } : null }), 15000)
  check('E-Mail an die Versicherung mit PDF', !!mail && /Schadensmeldung SCH-.*Polizze P-123/.test(mail.subject) && mail.files.length === 1, JSON.stringify(mail))
  await O.closeModals()

  // ------------------------------------------------ 4. Auswertung, Handy, Buchhaltung
  const pickYear = async (X) => {
    await X.page.selectOption('#sch-year', year)
    await wait(300)
  }
  await pickYear(O)
  await O.page.click('main [data-action="sch-status"][data-v="alle"]')
  await wait(300)
  check('Auswertung: Kosten und eigener Anteil', /eigener Anteil\s*€\s*300/.test((await O.text('main .impact-stats')).replace(/\s/g, ' ')), await O.text('main .impact-stats'))
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const B = await SP.open(browser, APP, { email: 'bh@cleanos.at', name: 'Berta Buch', errors, hash: '#schaeden' })
  await B.page.waitForSelector('main .impact-stats', { timeout: 30000 })
  await B.page.click('main [data-action="sch-status"][data-v="alle"]')
  await pickYear(B)
  await wait(300)
  check('Buchhaltung: liest, ohne Erfassen', /Parkett verfärbt/.test(await B.text('main')) && !(await B.page.$('main .section-head [data-action="sch-open"]')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
