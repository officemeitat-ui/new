// Nachhaltigkeitsbericht (Betriebsmittel → Nachhaltigkeit, core/nachhaltigkeit.js) im SharePoint-Betrieb (Graph-Attrappe) mit
// den Demo-Daten, als Vollzugriff:
//  1. Ansicht mit Kacheln (CO₂, Reinigungsmittel, Umweltzeichen, km) nach Ausgaben von Reinigungsmitteln im Jahr.
//  2. Umweltzeichen anhaken → Anteil steigt; Antrieb eines Fahrzeugs ändern; Werte des Betriebs → material.json.
//  3. PDF; Handy 390 px ohne Querscrollen; Buchhaltung sieht den Bereich nicht.
// Port 19899.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19899
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const docs = splitData(createDemoData(mondayOf(today)), [])
  const mat = docs['material/material.json']
  mat.articles.push({ id: 'nh-a1', name: 'Allzweckreiniger Öko', category: 'Reinigungsmittel', unit: 'l', active: true }, { id: 'nh-a2', name: 'Sanitärreiniger 10 l', category: 'Reinigungsmittel', unit: 'Kanister', active: true, haz: { on: true, ghs: ['GHS05'] } })
  const obj = docs['objekte/objekte.json'].objects[0].id
  mat.moves.push({ id: 'nh-m1', kind: 'ausgabe', articleId: 'nh-a1', qty: -20, date: `${today.slice(0, 4)}-02-01`, objectId: obj, loc: 'lager' }, { id: 'nh-m2', kind: 'ausgabe', articleId: 'nh-a2', qty: -3, date: `${today.slice(0, 4)}-03-01`, objectId: obj, loc: 'lager' })
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { buchhaltung: ['bh@cleanos.at'] } } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#nachhaltigkeit' })
  const sus = () => SP.json('material/material.json')?.settings?.sustainability || {}

  // ------------------------------------------------ 1. Ansicht
  await O.page.waitForSelector('main .impact-stats', { timeout: 30000 })
  const tiles = (await O.text('main .impact-stats')).replace(/\s/g, ' ')
  check('Kacheln: CO₂, Reinigungsmittel, Umweltzeichen, km', /CO₂ gesamt/.test(tiles) && /Reinigungsmittel \d/.test(tiles) && /Umweltzeichen/.test(tiles) && /Gefahrene km/.test(tiles), tiles)
  check('Reinigungsmittel je Objekt', /Reinigungsmittel je Objekt/.test(await O.text('main')) && /Sanitärreiniger 10 l/.test(await O.text('main')))

  // ------------------------------------------------ 2. Umweltzeichen, Antrieb, Betrieb
  await O.page.click('main [data-action="nh-eco"]')
  await O.page.waitForSelector('.modal input[name="nh-eco"][value="nh-a1"]')
  await O.page.check('.modal input[name="nh-eco"][value="nh-a1"]')
  await O.page.click('.modal [data-action="nh-eco-save"]')
  check('Umweltzeichen gespeichert', !!(await O.toastWait(/Mittel mit Umweltzeichen/)))
  check('In material.json', !!(await O.waitFor(() => (sus().eco || []).includes('nh-a1'), 15000)))
  check('Anteil Umweltzeichen > 0 %', /Umweltzeichen\s*[1-9]\d* %/.test((await O.text('main .impact-stats')).replace(/\s/g, ' ')), await O.text('main .impact-stats'))
  const sel = await O.page.$('main select[data-change="nh-fuel"]')
  if (sel) {
    const vid = await sel.getAttribute('data-id')
    await sel.selectOption('elektro')
    check('Antrieb gespeichert', !!(await O.waitFor(() => sus().fuel?.[vid] === 'elektro', 15000)))
  }
  await O.page.click('main [data-action="nh-manual"]')
  await O.page.waitForSelector('.modal #nh-power')
  await O.page.fill('#nh-water', '120')
  await O.page.fill('#nh-power', '10.000')
  await O.page.click('.modal [data-action="nh-manual-save"]')
  check('Werte des Betriebs gespeichert', !!(await O.waitFor(() => sus().manual?.[today.slice(0, 4)]?.power === 10000, 15000)))
  check('Ansicht: Strom 10 000 kWh', /Strom 10[ .]000 kWh/.test((await O.text('main')).replace(/\s/g, ' ')))

  // ------------------------------------------------ 3. PDF, Handy, Buchhaltung
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('main [data-action="nh-pdf"]')])
  check('PDF', dl.suggestedFilename() === `Nachhaltigkeitsbericht_${today.slice(0, 4)}.pdf`, dl.suggestedFilename())
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const B = await SP.open(browser, APP, { email: 'bh@cleanos.at', name: 'Berta Buch', errors, hash: '#nachhaltigkeit' })
  await wait(1500)
  check('Buchhaltung: kein Bereich', !(await B.page.$('.sidebar [data-view="nachhaltigkeit"]')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
