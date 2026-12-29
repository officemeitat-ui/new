// Liquiditätsvorschau (Finanzen → Liquidität, core/liquiditaet.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten:
//  1. Ohne Kontostand: Hinweis „Noch kein Kontostand“; 13 Wochen mit Kontostand, Diagramm.
//  2. „Kontostand & Annahmen“: Text statt Zahl → Hinweis; Girokonto 5.000 €, Mindestbestand 20.000 € → gespeichert in
//     fakturierung.json (settings.liquiditaet), Warnung „Engpass ab KW …“.
//  3. Feste Zahlung ohne Angaben → Hinweis; „Miete Büro“ 1.500 € monatlich → in der Woche mit dem Termin; löschen mit
//     Rückfrage.
//  4. Woche aufklappen: Posten mit Art und Betrag; Szenario „30 Tage später“ ändert den Verlauf der Wochen.
//  5. Cockpit (Kennzahlen): „Liquidität: ab KW … unter dem Mindestbestand“, „Öffnen“ führt zur Liquidität.
//  6. Handy 390 px ohne Querscrollen; Objektleitung sieht die Ansicht nicht.
// Port 19885.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19885
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const docs = splitData(createDemoData(mondayOf(today)), [])
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'] } } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#liquiditaet' })
  const liq = () => SP.json('fakturierung/fakturierung.json')?.settings?.liquiditaet || {}
  const modal = () => O.text('.modal')

  // ------------------------------------------------ 1. Ohne Kontostand
  await O.page.waitForSelector('main .liq-weeks', { timeout: 30000 })
  check('Ohne Kontostand: Hinweis', /Noch kein Kontostand/.test(await O.text('main')))
  check('13 Wochen', (await O.page.$$('main .liq-week')).length === 13)
  check('Diagramm „Kontostand je Woche“', !!(await O.page.$('main .kpi-card[data-chart="liq"] svg polyline')))
  check('Menü: „Liquidität“ unter Weitere Funktionen → Unternehmensdaten', await O.page.evaluate(() => !!document.querySelector('.sidebar [data-section="weitere"] .sb-sub [data-view="liquiditaet"]')))

  // ------------------------------------------------ 2. Kontostand & Annahmen
  await O.page.click('main .section-head [data-action="liq-settings"]')
  await O.page.waitForSelector('.modal #liq-acc-amount-0')
  await O.page.fill('#liq-acc-amount-0', 'viel')
  await O.page.click('.modal [data-action="liq-settings-save"]')
  check('Text statt Zahl: Hinweis', !!(await O.toastWait(/als Zahl angeben/)))
  await O.page.fill('#liq-acc-name-0', 'Girokonto Sparkasse')
  await O.page.fill('#liq-acc-amount-0', '5.000,00')
  await O.page.fill('#liq-min', '20.000')
  await O.page.click('.modal [data-action="liq-settings-save"]')
  check('Gespeichert (Hinweis)', !!(await O.toastWait(/Gespeichert: 1 Konto, Mindestbestand/)))
  const s1 = await O.waitFor(() => liq().accounts?.length && liq(), 15000)
  check('In fakturierung.json: Konto 5000, Mindestbestand 20000', !!s1 && s1.accounts[0].amount === 5000 && s1.accounts[0].name === 'Girokonto Sparkasse' && s1.minBalance === 20000, JSON.stringify(s1))
  await O.waitFor(async () => /Engpass ab KW \d+/.test(await O.text('main')), 10000)
  check('Warnung „Engpass ab KW …“', /Engpass ab KW \d+/.test(await O.text('main')), (await O.text('main')).slice(0, 500))
  // Girokonto plus Kassa aus dem Kassenbuch der Demo-Daten
  const cash = await O.page.evaluate(async () => (await import('/src/core/cashbook.js')).balanceAt((await import('/src/ui/context.js')).app.data.kasse))
  const startNow = await O.page.evaluate(async () => (await import('/src/ui/views/liquiditaet.js')).liqResult().start)
  check('Kontostand heute: Girokonto plus Kassa', startNow.amount === Math.round((5000 + cash) * 100) / 100 && startNow.count === (cash ? 2 : 1) && /Kontostand heute/.test(await O.text('main .impact-stats')), JSON.stringify(startNow))

  // ------------------------------------------------ 3. Feste Zahlung
  await O.page.click('main .section-head [data-action="liq-fixed"]')
  await O.page.waitForSelector('.modal [data-action="liq-fixed-new"]')
  check('Noch keine feste Zahlung', /Noch keine feste Zahlung/.test(await modal()))
  await O.page.click('.modal [data-action="liq-fixed-new"]')
  await O.page.waitForSelector('.modal #liq-f-text')
  await O.page.click('.modal [data-action="liq-fixed-save"]')
  check('Ohne Angaben: Hinweis', !!(await O.toastWait(/Bezeichnung/)))
  const start = addDays(today, 10)
  await O.page.fill('#liq-f-text', 'Miete Büro')
  await O.page.fill('#liq-f-amount', '1500')
  await O.page.fill('#liq-f-start', start)
  await O.page.click('.modal [data-action="liq-fixed-save"]')
  check('Feste Zahlung gespeichert', !!(await O.toastWait(/Gespeichert: Miete Büro \(monatlich\)/)))
  const f1 = await O.waitFor(() => (liq().fixed || []).find((f) => f.text === 'Miete Büro'), 15000)
  check('In fakturierung.json: 1500, monatlich, ab Datum', !!f1 && f1.amount === 1500 && f1.interval === 'monat' && f1.start === start && f1.dir === 'aus', JSON.stringify(f1))
  // zweite, gleich wieder löschen (mit Rückfrage)
  await O.page.click('.modal [data-action="liq-fixed-new"]')
  await O.page.fill('#liq-f-text', 'Testposten')
  await O.page.fill('#liq-f-amount', '10')
  await O.page.selectOption('#liq-f-interval', 'einmal')
  await O.page.fill('#liq-f-start', addDays(today, 3))
  await O.page.click('.modal [data-action="liq-fixed-save"]')
  await O.waitFor(() => (liq().fixed || []).length === 2, 15000)
  const delId = (liq().fixed || []).find((f) => f.text === 'Testposten').id
  await O.page.click(`.modal [data-action="liq-fixed-del"][data-id="${delId}"]`)
  check('Löschen fragt nach', /Wirklich löschen\?/.test(await modal()))
  await O.page.click(`.modal [data-action="liq-fixed-del"][data-id="${delId}"]`)
  check('Gelöscht', !!(await O.waitFor(() => (liq().fixed || []).length === 1, 15000)))
  await O.closeModals()

  // ------------------------------------------------ 4. Woche aufklappen, Szenario
  const weekOf = await O.page.evaluate((d) => {
    const heads = [...document.querySelectorAll('main .liq-head')]
    return heads.map((h) => h.dataset.from).filter((f) => f <= d).at(-1)
  }, start)
  await O.page.click(`main .liq-head[data-from="${weekOf}"]`)
  await O.page.waitForSelector('main .liq-items')
  check('Woche aufgeklappt: Miete Büro mit −1.500', /Feste Zahlung Miete Büro/.test(await O.text('main .liq-items')) && /-\s*€\s*1\.500|−\s*€\s*1\.500|€\s*-1\.500/.test((await O.text('main .liq-items')).replace(/\s/g, ' ')), await O.text('main .liq-items'))
  // Verlauf je Woche: Eingänge rücken 30 Tage nach hinten (der Endstand ändert sich nur, wenn einer aus den 13 Wochen fällt)
  const curve = () => O.page.evaluate(async () => (await import('/src/ui/views/liquiditaet.js')).liqResult().weeks.map((w) => w.balance).join('|'))
  const before = await curve()
  await O.page.click('main [data-action="liq-delay"][data-v="30"]')
  await wait(300)
  const after = await curve()
  check('Szenario „30 Tage später“: anderer Verlauf der Wochen', before !== after, `${before.slice(0, 80)} → ${after.slice(0, 80)}`)
  await O.page.click('main [data-action="liq-delay"][data-v="0"]')

  // ------------------------------------------------ 5. Cockpit
  await O.view('kennzahlen')
  const ckOk = await O.waitFor(async () => /Liquidität: ab KW \d+ unter dem Mindestbestand/.test(await O.text('main .ck')), 20000)
  check('Cockpit: Liquidität unter dem Mindestbestand', !!ckOk, (await O.text('main .ck')).slice(0, 600))
  if (ckOk) {
    await O.page.click('main .ck-item:has-text("Liquidität: ab KW") [data-action="ck-go"]')
    check('„Öffnen“ → Liquidität', !!(await O.waitFor(async () => (await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.ui.view)) === 'liquiditaet', 10000)))
  }

  // ------------------------------------------------ 6. Handy, Objektleitung
  await O.view('liquiditaet')
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  await O.page.setViewportSize({ width: 1400, height: 950 })
  const L = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#liquiditaet' })
  await wait(2000)
  check('Objektleitung: keine Liquidität', !/Kontostand je Woche|Kontostand heute/.test(await L.text('main')) && !(await L.page.$('.sidebar [data-view="liquiditaet"]')))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
