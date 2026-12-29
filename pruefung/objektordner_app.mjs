// Objektakte (früher Objektordner; Objekte → Übersicht & Planung → Objektakte, core/objektordner.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten, als Objektleitung:
//  1. Objekt wählen: Übersicht aus den Bereichen (Leistungen); Angaben mit Code → Hinweis; ohne Code gespeichert.
//  2. Dokument hochladen (Kategorie Sicherheit, gültig bis in 10 Tagen) → objektordner.json und Datei in SharePoint;
//     „Zu erledigen“ meldet es; Löschen mit Rückfrage.
//  3. Objektservice liest (ohne Bearbeiten); Handy 390 px ohne Querscrollen.
// Port 19893.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19893
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'], objektservice: ['os@cleanos.at'] } } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#objektordner' })
  const doc = () => SP.json('objektordner/objektordner.json') || { files: [], notes: {} }

  // ------------------------------------------------ 1. Objekt, Übersicht, Angaben
  await O.page.waitForSelector('main .akte-head', { timeout: 30000 })
  const obj = await O.page.$eval('main .akte-head', (el) => el.dataset.object)
  const objName = await O.text('main .akte-head h3')
  check('Übersicht aus den Bereichen: Leistungen', /Aus den Bereichen/.test(await O.text('main')) && /Leistungen/.test(await O.text('main .oo-sums')), (await O.text('main')).slice(0, 400))
  await O.page.click('main [data-action="oo-notes"]')
  await O.page.waitForSelector('.modal #oo-n-access')
  await O.page.fill('#oo-n-access', 'Alarmcode: 4711')
  await O.page.click('.modal [data-action="oo-notes-save"]')
  check('Angaben mit Code: Hinweis', !!(await O.toastWait(/keine Codes/)))
  await O.page.fill('#oo-n-access', 'Schlüssel beim Portier, Eingang Nord')
  await O.page.fill('#oo-n-emergency', 'Hausmeister 0664 0000000')
  await O.page.click('.modal [data-action="oo-notes-save"]')
  check('Angaben gespeichert', !!(await O.toastWait(/Angaben gespeichert/)))
  check('In objektordner.json', !!(await O.waitFor(() => doc().notes[obj]?.access === 'Schlüssel beim Portier, Eingang Nord', 15000)))
  check('Angaben in der Ansicht', /Eingang Nord/.test(await O.text('main .oo-notes')))

  // ------------------------------------------------ 2. Dokument
  await O.page.click('main [data-action="oo-upload"]')
  await O.page.waitForSelector('.modal #oo-u-file')
  await O.page.setInputFiles('#oo-u-file', { name: 'Sicherheitsdatenblatt.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n%%EOF\n') })
  await O.page.fill('#oo-u-title', 'SDB Bodenreiniger')
  await O.page.selectOption('#oo-u-cat', 'sicherheit')
  await O.page.fill('#oo-u-valid', addDays(today, 10))
  await O.page.click('.modal [data-action="oo-upload-save"]')
  check('Dokument abgelegt (Hinweis)', !!(await O.toastWait(/Dokument „SDB Bodenreiniger“ abgelegt/)))
  const f = await O.waitFor(() => doc().files.find((x) => x.title === 'SDB Bodenreiniger'), 15000)
  check('In objektordner.json mit Kategorie und gültig bis', !!f && f.category === 'sicherheit' && f.validUntil === addDays(today, 10) && /^objektordner\//.test(f.file.path), JSON.stringify(f))
  check('Datei in SharePoint', !!f && SP.drive.items.has(`${[...SP.drive.items.keys()].find((k) => k.endsWith(f.file.path)) || ''}`))
  check('Ansicht: läuft bald ab', /läuft bald ab/.test(await O.text('main .oo-docs')))
  const todo = await O.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    const c = await import('/src/core/dates.js')
    return t.SOURCES.find((s) => s.id === 'objektordner')?.compute(c.todayISO()).map((x) => x.title) || null
  })
  check('„Zu erledigen“: ablaufendes Dokument', Array.isArray(todo) && todo.includes('SDB Bodenreiniger'), JSON.stringify(todo))
  await O.page.click('main .oo-files [data-action="oo-del"]')
  check('Löschen fragt nach', /Wirklich löschen\?/.test(await O.text('main .oo-files')))
  await O.page.click('main .oo-files [data-action="oo-del"]')
  check('Gelöscht', !!(await O.waitFor(() => !doc().files.length, 15000)))

  // ------------------------------------------------ 3. Objektservice, Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const S = await SP.open(browser, APP, { email: 'os@cleanos.at', name: 'Otto Service', errors, hash: '#objektordner' })
  await S.page.waitForSelector('main #oo-q', { timeout: 30000 })
  await S.page.fill('#oo-q', objName)
  await S.page.waitForSelector(`main .akte-hit[data-object="${obj}"]`, { timeout: 10000 })
  await S.page.click(`main .akte-hit[data-object="${obj}"]`)
  await S.waitFor(async () => /Eingang Nord/.test(await S.text('main')), 10000)
  check('Objektservice: liest Angaben, kein Bearbeiten', /Eingang Nord/.test(await S.text('main')) && !(await S.page.$('main [data-action="oo-notes"]')) && !(await S.page.$('main [data-action="oo-upload"]')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
