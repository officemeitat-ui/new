// Kundenempfehlungen und Ausschreibungen (Vertrieb, views/vertrieb-plus.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten, als Vollzugriff:
//  1. Empfehlung ohne Angaben → Hinweis; Kunde empfiehlt Interessent, „gewonnen am“ vor 4 Monaten → Prämie fällig;
//     „Zu erledigen“ meldet sie; „Prämie“ legt eine Aufgabe „Gutschrift … auf die nächste Rechnung“ an.
//  2. Ausschreibung mit Abgabe in 5 Tagen → Liste mit nächster Frist; Prüfliste abhaken; „Zu erledigen“ meldet die Abgabe;
//     Stand „Zuschlag“ → Quote 100 %.
//  3. Handy 390 px ohne Querscrollen.
// Port 19898.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19898
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#empfehlungen' })
  const vt = () => SP.json('vertrieb/vertrieb.json') || {}
  const todo = (id) => O.page.evaluate(async (src) => { const t = await import('/src/ui/modals/todo.js'); const c = await import('/src/core/dates.js'); return t.SOURCES.find((s) => s.id === src)?.compute(c.todayISO()) || null }, id)

  // ------------------------------------------------ 1. Empfehlung
  await O.page.waitForSelector('main .impact-stats', { timeout: 30000 })
  await O.page.click('main .section-head [data-action="rfl-edit"]')
  await O.page.waitForSelector('.modal #rfl-lead')
  await O.page.click('.modal [data-action="rfl-save"]')
  check('Ohne Angaben: Hinweis', !!(await O.toastWait(/wer empfohlen hat/)))
  const cust = await O.page.$eval('#rfl-cust option:nth-child(2)', (o) => ({ id: o.value, name: o.textContent }))
  await O.page.selectOption('#rfl-cust', cust.id)
  await O.page.fill('#rfl-lead', 'Autohaus Muster')
  await O.page.selectOption('#rfl-status', 'gewonnen')
  await O.page.fill('#rfl-won', addDays(today, -125))
  await O.page.click('.modal [data-action="rfl-save"]')
  check('Gespeichert', !!(await O.toastWait(/Empfehlung gespeichert/)))
  const r = await O.waitFor(() => (vt().referrals || [])[0], 15000)
  check('In vertrieb.json', !!r && r.referrerCustomerId === cust.id && r.leadName === 'Autohaus Muster')
  check('Liste: Prämie fällig', /Prämie fällig/.test(await O.text('main')))
  const t1 = await todo('empfehlungen')
  check('„Zu erledigen“: Prämie', Array.isArray(t1) && t1.length === 1, JSON.stringify(t1).slice(0, 200))
  await O.page.click('main [data-action="rfl-reward"]')
  check('Prämie: Aufgabe angelegt', !!(await O.toastWait(/Aufgabe angelegt: Gutschrift/)))
  check('Aufgabe in aufgaben.json', !!(await O.waitFor(() => (SP.json('aufgaben/aufgaben.json')?.items || []).find((x) => /Gutschrift €\s100,00 für .* auf die nächste Rechnung/.test(x.title)), 15000)))

  // ------------------------------------------------ 2. Ausschreibung
  await O.view('ausschreibungen')
  await O.page.click('main .section-head [data-action="aus-edit"]')
  await O.page.waitForSelector('.modal #aus-title')
  await O.page.fill('#aus-title', 'Unterhaltsreinigung Amtsgebäude')
  await O.page.click('.modal [data-action="aus-save"]')
  check('Ohne Auftraggeber: Hinweis', !!(await O.toastWait(/Auftraggeber/)))
  await O.page.fill('#aus-auth', 'Stadtgemeinde Beispiel')
  await O.page.selectOption('#aus-status', 'teilnahme')
  await O.page.fill('#aus-submitUntil', addDays(today, 5))
  await O.page.fill('#aus-volume', '48.000')
  await O.page.check('.modal input[name="aus-check"] >> nth=0')
  await O.page.fill('#aus-check-new', 'Besichtigung vor Ort am Mittwoch')
  await O.page.click('.modal [data-action="aus-check-add"]')
  await O.waitFor(async () => /Besichtigung vor Ort/.test(await O.text('.modal')), 5000)
  check('Häkchen bleibt nach neuem Punkt', await O.page.isChecked('.modal input[name="aus-check"] >> nth=0'))
  await O.page.click('.modal [data-action="aus-save"]')
  check('Ausschreibung gespeichert', !!(await O.toastWait(/Ausschreibung „Unterhaltsreinigung Amtsgebäude“ gespeichert/)))
  const t = await O.waitFor(() => (vt().tenders || [])[0], 15000)
  check('In vertrieb.json: Fristen, Prüfliste', !!t && t.submitUntil === addDays(today, 5) && t.volume === 48000 && t.checklist[0].done && t.checklist.at(-1).text === 'Besichtigung vor Ort am Mittwoch', JSON.stringify(t).slice(0, 300))
  check('Liste: nächste Frist „Abgabe bis“', /Abgabe bis/.test(await O.text('main')))
  const t2 = await todo('ausschreibungen')
  check('„Zu erledigen“: Abgabe in 5 Tagen', Array.isArray(t2) && t2.some((x) => /Abgabe in 5 Tagen/.test(x.text)), JSON.stringify(t2))
  await O.page.click('main [data-action="aus-edit"][data-id]')
  await O.page.waitForSelector('.modal #aus-status')
  await O.page.selectOption('#aus-status', 'zuschlag')
  await O.page.click('.modal [data-action="aus-save"]')
  await O.toastWait(/gespeichert/)
  await O.page.click('main [data-action="aus-filter"][data-v="alle"]')
  await wait(300)
  check('Quote 100 %', /Quote\s*100 %/.test(await O.text('main .impact-stats')), await O.text('main .impact-stats'))
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
