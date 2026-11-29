// Interner Chat (Cleo KI → Chat, core/chat.js) im SharePoint-Betrieb (Graph-Attrappe) mit den Demo-Daten, zwei Personen:
//  1. Büro legt aus dem Objektordner „Chat zum Objekt“ an und schreibt eine Nachricht mit @Erwähnung → chat/chat.json.
//  2. Objektleitung bekommt die Nachricht mit dem Abgleich, „Zu erledigen“ meldet die Erwähnung, antwortet.
//  3. Hinweis bei Vertraulichem; Leere Nachricht → Hinweis; Handy 390 px ohne Querscrollen.
// Port 19896.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19896
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const docs = splitData(createDemoData(mondayOf(today)), [])
  // Olga als Person in den Stammdaten (für @Erwähnung)
  docs['daten/stammdaten.json'].employees.push({ id: 'e-olga', name: 'Olga Leitung', email: 'ol@cleanos.at', employmentType: 'Vollzeit', hoursHistory: [{ from: '2026-01-01', weeklyHours: 40 }] })
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'] } } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#objektordner' })
  const chat = () => SP.json('chat/chat.json') || { threads: [], messages: [] }

  // ------------------------------------------------ 1. Büro
  await O.page.waitForSelector('main [data-action="cht-for-object"]', { timeout: 30000 })
  await O.page.click('main [data-action="cht-for-object"]')
  await O.page.waitForSelector('main #cht-text')
  check('Gespräch zum Objekt angelegt', /^Objekt /.test(await O.text('main .cht-head h3')), await O.text('main .cht-head h3'))
  await O.page.click('main [data-action="cht-send"]')
  check('Leere Nachricht: Hinweis', !!(await O.toastWait(/Bitte eine Nachricht schreiben/)))
  await O.page.fill('#cht-text', '@Olga bitte morgen den Schlüssel beim Portier abholen.')
  await O.page.click('main [data-action="cht-send"]')
  const m1 = await O.waitFor(() => chat().messages.find((m) => /Schlüssel beim Portier/.test(m.text)), 15000)
  check('In chat.json mit Erwähnung', !!m1 && m1.by === 'Petra Leitner' && m1.mentions?.[0]?.name === 'Olga Leitung', JSON.stringify(m1))
  await O.page.fill('#cht-text', 'Ana ist im Krankenstand bis Freitag')
  await O.page.click('main [data-action="cht-send"]')
  check('Vertrauliches: Hinweis', !!(await O.toastWait(/Krankmeldungen, Löhne und Codes/)))

  // ------------------------------------------------ 2. Objektleitung
  const L = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#home', todo: true })
  await L.page.waitForSelector('main')
  const todo = await L.waitFor(async () => {
    const r = await L.page.evaluate(async () => {
      await (await import('/src/ui/context.js')).ensureView('chat').catch(() => {})
      const t = await import('/src/ui/modals/todo.js')
      return t.SOURCES.find((s) => s.id === 'chat')?.compute().map((x) => x.m.text) || null
    })
    return r?.length ? r : null
  }, 20000)
  check('„Zu erledigen“: Erwähnung', Array.isArray(todo) && todo.some((x) => /Schlüssel beim Portier/.test(x)), JSON.stringify(todo))
  await L.view('chat')
  await L.page.waitForSelector('main .cht-thread', { timeout: 15000 })
  await L.page.click('main .cht-thread')
  await L.waitFor(async () => /Schlüssel beim Portier/.test(await L.text('main .cht-msgs')), 10000)
  check('Nachricht sichtbar, Erwähnung hervorgehoben', !!(await L.page.$('main .cht-msg.mention')))
  await L.page.fill('#cht-text', 'Mach ich, danke!')
  await L.page.click('main [data-action="cht-send"]')
  check('Antwort gespeichert', !!(await L.waitFor(() => chat().messages.find((m) => m.text === 'Mach ich, danke!' && m.by === 'Olga Leitung'), 15000)))
  // Büro bekommt die Antwort mit dem Abgleich
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.refresh())
  await O.waitFor(async () => /Mach ich, danke!/.test(await O.text('main .cht-msgs')), 15000)
  check('Büro sieht die Antwort', /Mach ich, danke!/.test(await O.text('main .cht-msgs')))

  // ------------------------------------------------ 3. Handy
  await L.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await L.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
