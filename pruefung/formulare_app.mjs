// Formulare & Protokolle (Objektservice → Formulare, core/formulare.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten, als Objektleitung:
//  1. Vorlagen: Vorgabe „Abnahmeprotokoll Grundreinigung“ übernehmen, ein Auswahlfeld dazu → gespeichert in
//     formulare/formulare.json.
//  2. Ausfüllen für ein Objekt: Abschließen ohne Pflichtfelder → Hinweis; Ja/Nein mit Mangel, Text, Foto, Unterschrift →
//     abgeschlossen mit Ergebnis; Foto in formulare/fotos/ hochgeladen.
//  3. PDF herunterladen; Mängel als Aufgabe (aufgaben/aufgaben.json).
//  4. Handy 390 px: Dialog ohne Querscrollen. Buchhaltung sieht den Bereich nicht.
// Port 19892.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19892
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
  const O = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#formulare' })
  const doc = () => SP.json('formulare/formulare.json') || { templates: [], entries: [] }
  const modal = () => O.text('.modal')

  // ------------------------------------------------ 1. Vorlage
  await O.page.waitForSelector('main .tabs', { timeout: 30000 })
  check('Ohne Vorlage: Hinweis', /Zuerst unter „Vorlagen“/.test(await O.text('main')))
  await O.page.click('main [data-action="frm-tab"][data-tab="vorlagen"]')
  await O.page.click('main [data-action="frm-tpl-preset"][data-i="0"]')
  await O.page.waitForSelector('.modal #frm-t-name')
  check('Vorgabe übernommen', (await O.page.inputValue('#frm-t-name')) === 'Abnahmeprotokoll Grundreinigung')
  await O.page.click('.modal [data-action="frm-tpl-field-add"]')
  const last = (await O.page.$$('.modal .frm-tpl-field')).length - 1
  await O.page.selectOption(`#frm-t-type-${last}`, 'auswahl')
  await O.page.waitForSelector(`#frm-t-opts-${last}`)
  await O.page.fill(`#frm-t-label-${last}`, 'Zustand Boden')
  await O.page.fill(`#frm-t-opts-${last}`, 'gut')
  await O.page.click('.modal [data-action="frm-tpl-save"]')
  check('Auswahl mit nur einer Möglichkeit: Hinweis', !!(await O.toastWait(/zwei Auswahlmöglichkeiten/)))
  await O.page.fill(`#frm-t-opts-${last}`, 'gut\nmittel\nschlecht')
  await O.page.click('.modal [data-action="frm-tpl-save"]')
  check('Vorlage gespeichert', !!(await O.toastWait(/Vorlage „Abnahmeprotokoll Grundreinigung“ gespeichert/)))
  const t = await O.waitFor(() => doc().templates[0], 15000)
  check('In formulare.json: Felder mit Auswahl', !!t && t.fields.some((f) => f.type === 'auswahl' && f.options.length === 3) && t.fields.some((f) => f.type === 'unterschrift' && f.required), JSON.stringify(t?.fields?.map((f) => f.type)))

  // ------------------------------------------------ 2. Ausfüllen
  await O.page.click('main .section-head [data-action="frm-new"]')
  await O.page.waitForSelector('.modal #frm-n-obj')
  const obj = await O.page.$eval('#frm-n-obj option:nth-child(2)', (o) => o.value)
  await O.page.selectOption('#frm-n-obj', obj)
  await wait(200)
  await O.page.click('.modal [data-action="frm-n-start"]')
  await O.page.waitForSelector('.modal .frm-fields')
  await O.page.click('.modal [data-action="frm-close"]')
  check('Abschließen ohne Pflichtfelder: Hinweis', !!(await O.toastWait(/Noch auszufüllen/)))
  const f = Object.fromEntries(t.fields.map((x) => [x.label, x]))
  await O.page.fill(`#frm-v-${f['Bereich bzw. Räume'].id}`, 'Erdgeschoss')
  await O.page.check(`input[name="frm-v-${f['Böden gereinigt und trocken'].id}"][value="ja"]`)
  await O.page.check(`input[name="frm-v-${f['Glasflächen streifenfrei'].id}"][value="nein"]`)
  await O.page.selectOption(`#frm-v-${f['Zustand Boden'].id}`, 'mittel')
  await O.page.fill(`#frm-v-${f['Name des Kunden'].id}`, 'Eva Muster')
  await O.page.setInputFiles(`.modal input[data-change="frm-photo"][data-f="${f.Fotos.id}"]`, { name: 'foto.png', mimeType: 'image/png', buffer: PNG })
  await O.page.waitForSelector('.modal [data-action="frm-photo-open"]', { timeout: 15000 })
  const canvas = O.page.locator(`.modal canvas[data-sig="frm-sig-${f['Unterschrift Kunde'].id}"]`)
  await canvas.scrollIntoViewIfNeeded()
  const box = await canvas.boundingBox()
  await O.page.mouse.move(box.x + 10, box.y + 20)
  await O.page.mouse.down()
  for (let i = 1; i < 8; i++) await O.page.mouse.move(box.x + 10 + i * 25, box.y + 20 + (i % 2) * 25)
  await O.page.mouse.up()
  await O.page.click('.modal [data-action="frm-close"]')
  check('Abgeschlossen mit Ergebnis und Mangel', !!(await O.toastWait(/Abgeschlossen: 50 % in Ordnung, 1 Mangel/)))
  const e = await O.waitFor(() => doc().entries.find((x) => x.status === 'abgeschlossen'), 15000)
  check('In formulare.json: Werte, Foto, Unterschrift, Ergebnis', !!e && e.objectId === obj && e.values[f['Zustand Boden'].id] === 'mittel' && e.photos[f.Fotos.id]?.length === 1 && /<svg/.test(e.signatures[f['Unterschrift Kunde'].id]?.svg || '') && e.score?.pct === 50, JSON.stringify(e).slice(0, 400))
  check('Foto in formulare/fotos/ hochgeladen', !!e && SP.drive.log.some((l) => /formulare\/fotos\//.test(JSON.stringify(l))), '')

  // ------------------------------------------------ 3. PDF, Aufgabe
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('.modal [data-action="frm-pdf"]')])
  check('PDF', /\.pdf$/.test(dl.suggestedFilename()), dl.suggestedFilename())
  await O.page.click('.modal [data-action="frm-task"]')
  check('Mängel als Aufgabe', !!(await O.toastWait(/Aufgabe „Mängel beheben“ angelegt/)))
  check('In aufgaben.json', !!(await O.waitFor(() => (SP.json('aufgaben/aufgaben.json')?.items || []).find((x) => /Mängel beheben: Abnahmeprotokoll/.test(x.title) && /Glasflächen/.test(x.note)), 15000)))

  // ------------------------------------------------ 4. Handy, Buchhaltung
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: Dialog ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const B = await SP.open(browser, APP, { email: 'bh@cleanos.at', name: 'Berta Buch', errors, hash: '#formulare' })
  await wait(1500)
  check('Buchhaltung: kein Bereich Formulare', !(await B.page.$('.sidebar [data-view="formulare"]')) && !/Abnahmeprotokoll/.test(await B.text('main')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
