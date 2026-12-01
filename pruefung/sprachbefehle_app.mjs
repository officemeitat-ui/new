// Sprachbefehle über Cleo (core/sprachbefehle.js, ui/help.js) im SharePoint-Betrieb (Graph-Attrappe; die Spracheingabe
// des Browsers ist nachgebildet: sie „hört“ den Satz aus window.__say):
//  1. Cleo begrüßt mit Befehls-Vorschlägen; Mikrofon-Knopf da.
//  2. Getippt „Öffne Einkauf“ → Ansicht Einkauf, Cleo zu, Meldung. Getippt „Rechnung schreiben“ → Anleitung (kein Formular).
//  3. Gesprochen „Neue Reklamation“ → Dialog Reklamation. Gesprochen „nächste Woche“ aus dem Einkauf → Wochenübersicht, +7 Tage.
//  4. Vorschlag-Knopf führt den Befehl aus. Frage gesprochen („Wer arbeitet morgen?“) bleibt eine Frage.
//  5. Handy 390 px ohne Querscrollen.
// Port 19916.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19916
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const FAKE_SPEECH = () => {
  class FakeRec {
    start() {
      setTimeout(() => {
        const text = window.__say || ''
        this.onresult?.({ resultIndex: 0, results: [Object.assign([{ transcript: text }], { isFinal: true })] })
        this.onend?.()
      }, 50)
    }
    stop() {
      this.onend?.()
    }
  }
  window.SpeechRecognition = FakeRec
  window.webkitSpeechRecognition = FakeRec
}
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#home' })
  await O.page.evaluate(FAKE_SPEECH)
  const ui = () => O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    return { view: c.app.ui.view, modal: c.app.ui.modal?.type || '', monday: c.app.ui.monday }
  })
  const say = async (text) => {
    await O.page.evaluate((t) => (window.__say = t), text)
    if (!(await O.page.$('.cleo-panel'))) await O.page.click('.cleo-fab')
    await O.page.waitForSelector('.cleo-panel .cleo-mic')
    await O.page.click('.cleo-panel .cleo-mic')
  }
  const type = async (text) => {
    if (!(await O.page.$('.cleo-panel'))) await O.page.click('.cleo-fab')
    await O.page.waitForSelector('#cleo-q')
    await O.page.fill('#cleo-q', text)
    await O.page.click('.cleo-panel [data-action="help-send"]')
  }

  // ------------------------------------------------ 1. Begrüßung
  await O.page.waitForSelector('.cleo-fab', { timeout: 30000 })
  await O.page.click('.cleo-fab')
  await O.page.waitForSelector('.cleo-panel')
  const hello = await O.text('.cleo-panel .cleo-log')
  check('Begrüßung mit Befehlen und Mikrofon', /Oder sag mir, was ich tun soll \(auch übers Mikrofon\)/.test(hello) && !!(await O.page.$('.cleo-panel [data-action="help-cmd"]')) && !!(await O.page.$('.cleo-panel .cleo-mic')), hello.slice(0, 300))

  // ------------------------------------------------ 2. getippt
  await type('Öffne Einkauf')
  await O.waitFor(async () => (await ui()).view === 'einkauf', 10000)
  check('getippt „Öffne Einkauf“: Ansicht Einkauf, Cleo zu', (await ui()).view === 'einkauf' && !(await O.page.$('.cleo-panel')))
  check('Meldung „Cleo: „Einkauf“ geöffnet.“', /Cleo: „Einkauf“ geöffnet/.test(await O.text('#toast')), await O.text('#toast'))
  await type('Rechnung schreiben')
  await O.waitFor(async () => /Rechnung/.test(await O.text('.cleo-panel .cleo-log .msg.cleo:last-child')), 10000)
  const u1 = await ui()
  check('getippt „Rechnung schreiben“: Anleitung, kein Formular', u1.view === 'einkauf' && !u1.modal && !!(await O.page.$('.cleo-panel')), JSON.stringify(u1))

  // ------------------------------------------------ 3. gesprochen
  const monday = (await ui()).monday
  await say('nächste Woche')
  await O.waitFor(async () => (await ui()).view === 'week', 10000)
  const u2 = await ui()
  check('gesprochen „nächste Woche“ aus dem Einkauf: Wochenübersicht, eine Woche weiter', u2.view === 'week' && u2.monday === addDays(monday, 7), JSON.stringify(u2))
  await say('Neue Reklamation bitte')
  await O.waitFor(async () => (await ui()).modal === 'complaint', 10000)
  check('gesprochen „Neue Reklamation bitte“: Dialog Reklamation', (await ui()).modal === 'complaint')
  await O.closeModals()

  // ------------------------------------------------ 4. Vorschlag und Frage
  await O.page.click('.cleo-fab')
  await O.page.waitForSelector('.cleo-panel')
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.ACTIONS['help-cmd']({ dataset: { q: 'Öffne Übersicht' } })
  })
  await O.waitFor(async () => (await ui()).view === 'home', 10000)
  check('Befehls-Vorschlag führt aus („Öffne Übersicht“)', (await ui()).view === 'home')
  await say('Wer arbeitet morgen?')
  await O.waitFor(async () => (await O.text('.cleo-panel .cleo-log')).includes('Wer arbeitet morgen?') && !(await O.page.$('.cleo-panel .typing')), 10000)
  check('gesprochene Frage bleibt eine Frage', !!(await O.page.$('.cleo-panel')) && (await ui()).view === 'home' && !(await ui()).modal)

  // ------------------------------------------------ 5. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#home', mobile: true })
  await M.page.evaluate(FAKE_SPEECH)
  await M.page.waitForFunction(() => (document.body.innerText || '').length > 200, null, { timeout: 30000 })
  await M.act('help-open')
  await M.page.waitForSelector('.cleo-panel .cleo-mic', { timeout: 15000 })
  const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px: Cleo mit Mikrofon ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
