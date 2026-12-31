// Objekt von Hand anlegen (ui/views/objekt-blatt.js) und Excel-Import in den Einstellungen (ui/views/excel-import.js),
// App im SharePoint-Betrieb (Graph-Attrappe), als Büro:
//  1. Leere Liste → „Erstes Objekt anlegen“, Name, Adresse (Google Maps mit der Adresse), Ansprechperson.
//  2. Häkchen: Unterhaltsreinigung mit Tagen, Uhrzeit und Person; Fenster mit Vorschlag; Winterdienst mit Team; Müllplan.
//     Alles steht ohne „Speichern“ in SharePoint, im Wochenplan, im Winterdienst und im Müllplan.
//  3. Häkchen weg: erst der zweite Klick löscht. Tippen geht beim Neuzeichnen nicht verloren.
//  4. Keine Import-Knöpfe auf den Arbeitsseiten; Excel-Import liest eine echte .xlsx mit zwei Blättern.
//  5. Handy 390 px ohne Querscrollen.
// Port 19955.
import { createRequire } from 'node:module'
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19955
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const monday = mondayOf(todayVienna())
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(monday)
  const [anna, bert] = data.employees.filter((e) => !e.exitDate)
  Object.assign(data, { objects: [], tasks: [], assignments: [] })
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const { emptyStore, readPlanFile, storePlan } = await import('../src/core/abfuhrplan.js')
  const plan = readPlanFile(JSON.stringify({ format: 'cleanos-muellplan', version: 1, title: 'Musterplan', places: [{ town: 'Musterdorf', address: 'Lindenweg 3–7', backWhen: 'folgetag', streams: [{ type: 'Restmüll', dates: [addDays(monday, 7)] }] }] }), 'plan.json')
  const stored = storePlan(emptyStore(), plan, { id: 'p1', at: new Date().toISOString(), by: 'Test' })
  SP.seed({ 'muellplan/abfuhrplaene.json': stored.store || stored })
  const O = await SP.open(browser, APP, { errors, hash: '#sites' })
  const { page } = O
  const objects = () => SP.json('objekte/objekte.json')?.objects || []
  const tasks = () => SP.json('daten/stammdaten.json')?.tasks || []

  // ------------------------------------------------ 1. Name, Adresse, Karte
  await page.waitForSelector('main .ob-start', { timeout: 30000 })
  await page.click('main [data-action="ob-new"]')
  await page.waitForSelector('#ob-name')
  check('Ohne Namen: Hinweis, noch nichts gespeichert', /sobald ein Name/.test(await O.text('main')) && !objects().length)
  await page.fill('#ob-name', 'Wohnanlage Lindenweg')
  await page.keyboard.press('Tab')
  await page.keyboard.type('Lindenweg 5, 5400 Musterdorf')
  await page.keyboard.press('Tab')
  const src = await page.getAttribute('main .gmap iframe', 'src')
  check('Google Maps zeigt die Adresse', /^https:\/\/www\.google\.com\/maps\?/.test(src || '') && decodeURIComponent(src).replace(/\+/g, ' ').includes('Lindenweg 5'), src)
  await page.fill('#ob-contact', 'Frau Muster')
  await page.fill('#ob-phone', '+43 662 000')
  await page.keyboard.press('Tab')
  const o1 = await O.waitFor(() => objects().find((o) => o.name === 'Wohnanlage Lindenweg' && o.address && JSON.stringify(o).includes('+43 662 000')), 15000)
  check('In SharePoint: Name, Adresse, Ansprechperson, ohne „Speichern“', o1?.address === 'Lindenweg 5, 5400 Musterdorf' && /Frau Muster/.test(JSON.stringify(o1)), JSON.stringify(objects()))

  // ------------------------------------------------ 2. Häkchen
  await page.click('#ob-a-unterhalt')
  const row = page.locator('main .ob-task').first()
  await row.locator('.ob-days label').nth(0).click()
  await page.locator('main .ob-task').first().locator('.ob-days label').nth(3).click()
  await page.selectOption('main .ob-task [id$="-start"]', '06:00')
  await page.selectOption('main .ob-task [id$="-end"]', '08:00')
  await page.selectOption('main .ob-task .ob-people select', anna.id)
  const t1 = await O.waitFor(() => tasks().find((t) => t.regulars?.includes(anna.id)), 15000)
  check('Einsatzzeit: Mo und Do, 06:00–08:00, feste Person', t1?.start === '06:00' && t1.end === '08:00' && t1.recurrence.weekdays.join() === '1,4' && t1.objectId === o1?.id, JSON.stringify(t1))
  await page.click('#ob-a-liegenschaft')
  await page.click('#ob-a-fenster')
  const t2 = await O.waitFor(() => tasks().find((t) => t.service === 'fenster'), 15000)
  check('Fensterreinigung: Vorschlag ab diesem oder nächstem Monat', t2?.recurrence?.everyMonths > 1 && t2.recurrence.anchor >= `${todayVienna().slice(0, 7)}-01`, JSON.stringify(t2))
  await page.click('#ob-a-winter')
  await page.waitForSelector('#ob-winter .ob-people select')
  await page.selectOption('#ob-winter .ob-people select', bert.id)
  await page.click('#ob-a-muell')
  await page.waitForSelector('#ob-m-Restmll')
  check('Abfuhrplan des Orts aus der Adresse', (await page.inputValue('#ob-m-town')) === 'Musterdorf')
  await page.click('#ob-m-Restmll')
  await page.selectOption('#ob-m-who', anna.id)
  const o2 = await O.waitFor(() => objects().find((o) => o.waste?.responsible === anna.id && o.winter?.team?.length), 15000)
  check('Winterdienst mit Team, Müllplan mit Termin und Person', o2?.winter.active && o2.winter.team.join() === bert.id && o2.waste.streams[0]?.recurrence?.dates?.join() === addDays(monday, 7), JSON.stringify(o2))
  const seen = await O.state(async ([id, from]) => {
    const { app } = await import('/src/ui/context.js')
    const { isDue } = await import('/src/core/recurrence.js')
    const w = await import('/src/core/waste.js')
    const o = app.data.objects.find((x) => x.id === id)
    const t = app.data.tasks.find((x) => x.objectId === id && !x.service)
    return { due: t && isDue ? Array.from({ length: 7 }, (_, i) => isDue(t, new Date(Date.parse(`${from}T12:00:00Z`) + i * 864e5).toISOString().slice(0, 10))) : null, duties: w.wasteDuties([o], from, new Date(Date.parse(`${from}T12:00:00Z`) + 13 * 864e5).toISOString().slice(0, 10), new Map()).length }
  }, [o1?.id, monday]).catch((e) => String(e))
  check('Müll-Gänge entstehen (raus und rein)', seen.duties === 2, JSON.stringify(seen))
  await O.view('lb-winter')
  check('Steht beim Winterdienst', /Wohnanlage Lindenweg/.test(await O.text('main')))
  await O.view('waste')
  check('Steht im Müllplan', /Wohnanlage Lindenweg/.test(await O.text('main')))
  await O.view('objektplanung')
  check('Steht in der Objektplanung', /Wohnanlage Lindenweg/.test(await O.text('main')))

  // ------------------------------------------------ 3. Häkchen weg, Tippen bleibt
  await O.view('sites')
  if (!(await page.$('#ob-name'))) await page.click('main .ob-row')
  await page.click('#ob-a-fenster')
  await wait(300)
  check('Erster Klick fragt nach', !!tasks().find((t) => t.service === 'fenster') && /löschen|1 Einsatzzeit/i.test(await O.text('main .ob-tick.ask')), await O.text('main .ob-tick.ask').catch(() => ''))
  await page.click('#ob-a-fenster')
  check('Zweiter Klick löscht', !!(await O.waitFor(() => !tasks().some((t) => t.service === 'fenster'), 15000)))
  await page.click('#ob-email')
  await page.keyboard.type('haus@')
  await O.state(async () => (await import('/src/ui/context.js')).renderNow())
  await page.keyboard.type('beispiel.at')
  check('Tippen übersteht das Neuzeichnen', (await page.inputValue('#ob-email')) === 'haus@beispiel.at', await page.inputValue('#ob-email'))
  await page.click('main [data-action="ob-close"]')
  await page.waitForSelector('main .ob-list')
  check('Liste: Zeiten und Person', /06:00–08:00/.test(await O.text('main .ob-list')) && (await O.text('main .ob-list')).includes(anna.name))

  // ------------------------------------------------ 4. Excel nur in den Einstellungen
  const found = []
  for (const v of ['home', 'week', 'sites', 'staff', 'absences', 'unterweisungen', 'schluessel', 'fahrzeuge', 'material', 'geraete', 'mw-liegeplaetze', 'ur-kontakte']) {
    await O.view(v).catch(() => {})
    if (await page.$('main [data-action*="import-open"], main [data-action="keys-paste-open"], main [data-action="mw-imp-paste-open"]')) found.push(v)
  }
  check('Keine Import-Knöpfe auf den Arbeitsseiten', !found.length, found.join())
  const ExcelJS = createRequire(import.meta.url)('exceljs')
  const wb = new ExcelJS.Workbook()
  const a = wb.addWorksheet('Personal')
  a.addRow(['Unsere Leute 2026'])
  a.addRow(['Name', 'Wochenstunden', 'Telefon'])
  a.addRow(['Testperson Eins', 20, '+43 660 1'])
  const b = wb.addWorksheet('Objekte')
  b.addRow(['Objekt', 'Straße', 'Tage', 'Von', 'Bis', 'Stammkraft'])
  b.addRow(['Büro Nordweg', 'Nordweg 1, 5020 Salzburg', 'Mo, Mi', new Date(Date.UTC(1899, 11, 30, 17)), new Date(Date.UTC(1899, 11, 30, 19)), 'Testperson Eins'])
  b.addRow(['Lager Südweg', 'Südweg 2', '', '', '', ''])
  const buffer = Buffer.from(await wb.xlsx.writeBuffer())
  await O.view('excel-import')
  await page.setInputFiles('#xl-file', { name: 'liste.xlsx', mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', buffer })
  await page.waitForSelector('.xl-item', { timeout: 20000 })
  const pv = await O.text('#xl-result')
  check('Vorschau: beide Blätter erkannt', (await page.locator('.xl-item').count()) === 2 && /Testperson Eins/.test(pv) && /Büro Nordweg/.test(pv) && /17:00–19:00/.test(pv) && /nur Objekt/.test(pv), pv.slice(0, 600))
  await page.click('[data-action="xl-run"][data-i="0"]')
  await page.waitForFunction(() => document.querySelectorAll('.xl-item').length === 1)
  await page.click('[data-action="xl-run"][data-i="0"]')
  const imp = await O.waitFor(() => objects().filter((o) => /Nordweg|Südweg/.test(o.name)).length === 2 && tasks().find((t) => t.start === '17:00'), 15000)
  const eins = SP.json('daten/stammdaten.json')?.employees?.find((e) => e.name === 'Testperson Eins')
  check('Übernommen: zwei Objekte, eine Einsatzzeit mit der neuen Person', !!imp && !!eins && imp.regulars.join() === eins.id, JSON.stringify([imp, eins?.id]))
  await page.setInputFiles('[data-of="abs-import-open"]', { name: 'urlaub.csv', mimeType: 'text/csv', buffer: Buffer.from('Name;Art;Von;Bis\nTestperson Eins;Urlaub;01.02.2027;05.02.2027\n') })
  await page.waitForSelector('.modal #abs-imp-text', { timeout: 10000 })
  await wait(200)
  check('Andere Liste: Datei füllt den Dialog', /Testperson Eins\tUrlaub/.test(await page.inputValue('#abs-imp-text')), await page.inputValue('#abs-imp-text'))
  await O.closeModals()

  // ------------------------------------------------ 5. Handy
  await page.setViewportSize({ width: 390, height: 844 })
  const wide = []
  const fits = async (name) => { await wait(250); if (!(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))) wide.push(name) }
  await O.view('excel-import'); await fits('Excel-Import')
  await O.view('sites'); await fits('Liste')
  await page.click('main .ob-row:last-child'); await page.waitForSelector('#ob-name'); await fits('Objektblatt')
  await O.view('objektordner'); await fits('Objektakte')
  check('Handy 390 px ohne Querscrollen', !wide.length, wide.join())
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
