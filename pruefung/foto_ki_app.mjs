// KI-Objektkontrolle per Foto (ui/foto-ki.js, core/foto-ki.js) im SharePoint-Betrieb (Graph-Attrappe) mit nachgestellter KI
// (ki.php beantwortet die Statusfrage und schickt einen festen Befund zurück – kein echter KI-Aufruf):
//  1. Formular mit Foto: „Foto mit KI prüfen“ → Hinweis vor dem ersten Senden → Befund mit Verschmutzung und Schaden; an
//     die KI gehen nur das Foto und der Bereich (kein Objekt- oder Personenname).
//  2. „Befund übernehmen“ schreibt den Text in die Anmerkung; „Schadensfall anlegen“ öffnet den Schadensfall vorausgefüllt.
//  3. Zwei Fotos: „Erstes und letztes Foto vergleichen“ schickt zwei Bilder.
// Port 19900.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19900
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
const answer = { bewertung: 3, befunde: [{ art: 'verschmutzung', ort: 'Waschbecken', text: 'Kalkflecken am Armaturenfuß', sicher: true }, { art: 'schaden', ort: 'Spiegel', text: 'Sprung in der rechten Ecke', sicher: true }], gereinigt: [], zusammenfassung: 'Insgesamt mittel.', bildqualitaet: '' }
const sent = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#formulare' })
  await O.ctx.route(/\/ki\.php/, async (route) => {
    const req = route.request()
    if (/aktion=status/.test(req.url())) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ aktiv: true, php: { postMax: 8e6 } }) })
    const body = JSON.parse(req.postData() || '{}')
    sent.push(body)
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ id: 'msg_test', type: 'message', role: 'assistant', model: 'test', content: [{ type: 'text', text: JSON.stringify(answer) }], stop_reason: 'end_turn', usage: { input_tokens: 1, output_tokens: 1 } }) })
  })

  // Vorlage aus der Vorgabe (mit Fotofeld), Formular ausfüllen
  await O.page.waitForSelector('main .tabs', { timeout: 30000 })
  await O.page.click('main [data-action="frm-tab"][data-tab="vorlagen"]')
  await O.page.click('main [data-action="frm-tpl-preset"][data-i="0"]')
  await O.page.waitForSelector('.modal #frm-t-name')
  await O.page.click('.modal [data-action="frm-tpl-save"]')
  await O.toastWait(/gespeichert/)
  await O.page.click('main .section-head [data-action="frm-new"]')
  await O.page.waitForSelector('.modal #frm-n-obj')
  await O.page.selectOption('#frm-n-obj', await O.page.$eval('#frm-n-obj option:nth-child(2)', (o) => o.value))
  await O.page.click('.modal [data-action="frm-n-start"]')
  await O.page.waitForSelector('.modal input[data-change="frm-photo"]', { state: 'attached' })
  await O.page.setInputFiles('.modal input[data-change="frm-photo"]', { name: 'wc.png', mimeType: 'image/png', buffer: PNG })
  const btn = await O.waitFor(() => O.page.$('.modal [data-action="fki-run"]:not([hidden])').then((b) => b && b.isVisible().then((v) => v && b)), 15000)
  check('Knopf „Foto mit KI prüfen“ (KI eingerichtet)', !!btn)

  // ------------------------------------------------ 1. Prüfen
  await O.page.click('.modal [data-action="fki-run"]')
  await O.waitFor(async () => /wird zur Auswertung an den KI-Dienst/.test(await O.text('.modal')), 5000)
  check('Hinweis vor dem ersten Senden', /wird zur Auswertung an den KI-Dienst/.test(await O.text('.modal')))
  await O.page.click('.modal [data-action="kix-ok"]')
  await O.waitFor(async () => /Kalkflecken/.test(await O.text('.modal .fki-result')), 15000)
  check('Befund: Zustand, Verschmutzung, Schaden', /Zustand 3 von 5/.test(await O.text('.modal .fki-result')) && /Sprung in der rechten Ecke/.test(await O.text('.modal .fki-result')))
  const req = JSON.stringify(sent[0] || {})
  const objName = await O.page.evaluate(async () => { const c = await import('/src/ui/context.js'); return c.app.data.objects.find((o) => o.id === c.app.ui.modal.draft.objectId)?.name || '' })
  check('An die KI: ein Foto, Bereich, kein Objekt- oder Personenname', (sent[0]?.messages?.[0]?.content || []).filter((c) => c.type === 'image').length === 1 && !req.includes(objName) && !req.includes('Petra'), req.slice(0, 200))

  // ------------------------------------------------ 2. Übernehmen, Schadensfall
  await O.page.click('.modal [data-action="fki-take"]')
  await O.toastWait(/Befund übernommen/)
  check('Anmerkung enthält den Befund', /KI-Befund: Zustand 3 von 5/.test(await O.page.inputValue('#frm-note')))
  await O.page.click('.modal [data-action="fki-damage"]')
  await O.page.waitForSelector('.modal #sch-title', { timeout: 15000 })
  check('Schadensfall vorausgefüllt', (await O.page.inputValue('#sch-title')) === 'Sprung in der rechten Ecke' && /Kalkflecken/.test(await O.page.inputValue('#sch-desc')))
  await O.closeModals()

  // ------------------------------------------------ 3. Vergleich
  await O.page.click('main .section-head [data-action="frm-new"]')
  await O.page.waitForSelector('.modal #frm-n-obj')
  await O.page.click('.modal [data-action="frm-n-start"]')
  await O.page.waitForSelector('.modal input[data-change="frm-photo"]', { state: 'attached' })
  await O.page.setInputFiles('.modal input[data-change="frm-photo"]', { name: 'vorher.png', mimeType: 'image/png', buffer: PNG })
  await O.page.waitForSelector('.modal [data-action="frm-photo-open"]')
  await O.page.setInputFiles('.modal input[data-change="frm-photo"]', { name: 'nachher.png', mimeType: 'image/png', buffer: PNG })
  await O.waitFor(async () => /Erstes und letztes Foto vergleichen/.test(await O.text('.modal')), 10000)
  await O.page.click('.modal [data-action="fki-run"][data-v="1"]')
  await O.waitFor(() => sent.length >= 2, 15000)
  check('Vergleich: zwei Bilder, vorher/nachher', (sent[1]?.messages?.[0]?.content || []).filter((c) => c.type === 'image').length === 2 && /VORHER/.test(JSON.stringify(sent[1]?.system || '')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
