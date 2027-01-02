// Zählerstände in der Nachhaltigkeit (core/zaehler.js) im SharePoint-Betrieb (Graph-Attrappe; ki.php beantwortet die
// Statusfrage und liefert einen festen Zählerstand – kein echter KI-Aufruf):
//  1. Wasserzähler mit zwei Ablesungen: Karte mit „ablesen“, Verbrauch hochgerechnet, Bericht „Aus Zählerständen“.
//  2. Ablesen: kleinerer Stand → Fehler; Foto → „Stand vom Foto lesen (KI)“ → Stand vorbelegt, an die KI nur das Foto;
//     Speichern → Ablesung mit Foto im Ordner material/zaehler, Vermerk KI.
//  3. Gaszähler anlegen (Feld kWh je m³), noch ohne Ablesung → „Zu erledigen“: Zählerstand ablesen.
//  4. Handy 390 px ohne Querscrollen (Karte und Dialog).
// Port 19915.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19915
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
const sent = []
try {
  // feste Uhr im September: hochgerechnet wird erst, wenn 30 % des Jahres durch Ablesungen belegt sind
  const year = Number(todayVienna().slice(0, 4))
  const today = `${year}-09-16`
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  data.material ||= { articles: [], moves: [], settings: {} }
  data.material.settings ||= {}
  const mid = addDays(today, -60)
  data.material.settings.sustainability = { meters: [{ id: 'mw1', kind: 'water', label: 'Wasser Büro', number: 'W-4711', interval: 30, active: true, readings: [{ id: 'r1', date: `${year - 1}-12-31`, value: 100, by: 'Test' }, { id: 'r2', date: mid, value: 190, by: 'Test' }] }] }
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#nachhaltigkeit', clock: `${today}T10:00:00+02:00` })
  await O.ctx.route(/\/ki\.php/, async (route) => {
    const req = route.request()
    if (/aktion=status/.test(req.url())) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ aktiv: true, php: { postMax: 8e6 } }) })
    sent.push(JSON.parse(req.postData() || '{}'))
    const answer = { stand: '214,37', zaehlernummer: 'W-4711', einheit: 'm³', sicher: true, hinweis: '' }
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ id: 'msg_test', type: 'message', role: 'assistant', model: 'test', content: [{ type: 'text', text: JSON.stringify(answer) }], stop_reason: 'end_turn', usage: { input_tokens: 1, output_tokens: 1 } }) })
  })
  await O.page.waitForSelector('main .nh-meters', { timeout: 30000 })
  const mat = () => SP.json('material/material.json') || {}
  const meters = () => mat().settings?.sustainability?.meters || []

  // ------------------------------------------------ 1. Karte und Bericht
  const card = await O.text('main .nh-meters')
  check('Karte: Zähler mit „ablesen“ und Verbrauch hochgerechnet', /Wasser Büro/.test(card) && /ablesen/.test(card) && /hochgerechnet/.test(card), card.slice(0, 300))
  check('Bericht: Wasser aus Zählerständen', /Aus Zählerständen: Wasser \(hochgerechnet/.test(await O.text('main')))

  // ------------------------------------------------ 2. Ablesen
  await O.page.click('main .nh-meters [data-action="nh-read-open"][data-id="mw1"]')
  await O.page.waitForSelector('.modal #nh-r-value')
  await O.page.fill('#nh-r-value', '150')
  await O.page.click('.modal [data-action="nh-read-save"]')
  await O.toastWait(/Kleiner als der Stand/)
  check('kleinerer Stand: Fehler mit Hinweis auf Zählertausch', /Zählertausch/.test(await O.text('#toast')), await O.text('#toast'))
  await O.page.setInputFiles('.modal input[data-change="nh-read-photo"]', { name: 'zaehler.png', mimeType: 'image/png', buffer: PNG })
  const btn = await O.waitFor(() => O.page.$('.modal [data-action="nh-read-ki"]').then((b) => b && b.isVisible().then((v) => v && b)), 15000)
  check('Knopf „Stand vom Foto lesen (KI)“', !!btn)
  await O.page.click('.modal [data-action="nh-read-ki"]')
  await O.waitFor(async () => /wird zur Auswertung an den KI-Dienst/.test(await O.text('.modal')), 5000)
  if (await O.page.$('.modal [data-action="kix-ok"]')) await O.page.click('.modal [data-action="kix-ok"]')
  await O.waitFor(async () => (await O.page.inputValue('#nh-r-value').catch(() => '')) === '214,37', 15000)
  check('KI: Stand vorbelegt', (await O.page.inputValue('#nh-r-value')) === '214,37')
  const req = JSON.stringify(sent[0] || {})
  check('An die KI: nur Foto und Art, keine Bezeichnung', (sent[0]?.messages?.[0]?.content || []).filter((c) => c.type === 'image').length === 1 && !req.includes('Büro') && !req.includes('Petra'), req.slice(0, 160))
  await O.page.click('.modal [data-action="nh-read-save"]')
  await O.toastWait(/Zählerstand gespeichert/, 15000)
  check('Meldung mit Verbrauch des Jahres', new RegExp(`Verbrauch ${year}: `).test(await O.text('#toast')), await O.text('#toast'))
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  await O.waitFor(() => (meters()[0]?.readings || []).length === 3, 15000)
  const last = meters()[0].readings.at(-1)
  check('Ablesung gespeichert: Stand, KI, Foto im Ordner', last.value === 214.37 && last.ki === true && /^material\/zaehler\/mw1\//.test(last.photo?.path || '') && last.by === 'Petra Leitner', JSON.stringify(last))
  check('Karte: nicht mehr „ablesen“', !/ablesen\b/.test((await O.text('main .nh-meters tbody')).replace(/Ablesen/g, '')))

  // ------------------------------------------------ 3. Gaszähler anlegen → Zu erledigen
  await O.page.click('main .nh-meters [data-action="nh-meter-open"]:not([data-id])')
  await O.page.waitForSelector('.modal #nh-m-kind')
  await O.page.fill('#nh-m-label', 'Gas Lager')
  await O.page.selectOption('#nh-m-kind', 'gas')
  await O.page.waitForSelector('.modal #nh-m-factor', { timeout: 5000 })
  check('Gas: Feld „kWh je m³“ mit 10,5', (await O.page.inputValue('#nh-m-factor')) === '10,5' && (await O.page.inputValue('#nh-m-label')) === 'Gas Lager')
  await O.page.click('.modal [data-action="nh-meter-save"]')
  await O.toastWait(/Zähler angelegt/)
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  await O.waitFor(() => meters().some((m) => m.kind === 'gas'), 15000)
  check('Gaszähler gespeichert', meters().find((m) => m.kind === 'gas')?.factor === 10.5)
  await O.act('open-todo')
  check('„Zu erledigen“: Zählerstand ablesen (Gas Lager)', !!(await O.waitFor(async () => /Zählerstand ablesen:.*Gas Lager/s.test(await O.text('#modal-root')), 15000)), (await O.text('#modal-root')).slice(0, 300))
  await O.closeModals()

  // ------------------------------------------------ 4. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#nachhaltigkeit', mobile: true })
  await M.page.waitForSelector('main .nh-meters', { timeout: 30000 })
  let over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy: Karte ohne Querscrollen', over <= 1, `${over}px`)
  await M.page.click('main .nh-meters tr[data-id="mw1"]')
  await M.page.waitForSelector('.modal .nh-bars')
  over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy: Zähler mit Monaten und Ablesungen ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
