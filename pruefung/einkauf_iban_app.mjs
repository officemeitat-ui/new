// IBAN-Schutz im Einkauf (core/purchase.js noteIbanChange, ibanMismatch, transferPayments) im SharePoint-Betrieb:
//  1. Lieferant: IBAN geändert → Hinweis, Vermerk „noch nicht bestätigt“, Warnung auf der Startseite.
//  2. Überweisungslauf: Rechnung des Lieferanten wird nicht überwiesen.
//  3. „Telefonisch bestätigt“ mit Vermerk → gespeichert, Warnung weg.
//  4. Rechnung mit anderer IBAN auf dem Beleg: Warnung im Dialog, „Gespeicherte IBAN gilt“ → geklärt.
//  5. Handy 390 px ohne Querscrollen.
// Port 19913.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19913
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  const SUP = { id: 'sup1', supplierNo: '70001', name: 'Hygiene-Großhandel Beispiel GmbH', street: 'Industriestraße 4', zip: '5020', city: 'Salzburg', country: 'AT', uid: 'ATU12345675', iban: 'AT611904300234573201', bic: 'BKAUATWW', paymentDays: 30 }
  const inv = (id, number, extra = {}) => ({ id, no: `ER-2026-00${id.slice(-1)}`, supplierId: 'sup1', supplier: { name: SUP.name, address: 'Industriestraße 4\n5020 Salzburg', uid: SUP.uid }, number, date: addDays(today, -5), serviceFrom: addDays(today, -6), text: '20 Kanister Allzweckreiniger', groups: [{ rate: 20, net: 100, vat: 20 }], dueDate: addDays(today, 10), checks: { recipient: true }, payments: [], history: [], ...extra })
  data.einkauf = { suppliers: [SUP], invoices: [inv('inv1', 'RE-4711'), inv('inv2', 'RE-4712', { ibanOnDoc: 'DE89370400440532013000' }), inv('inv3', 'RE-4713', { ibanOnDoc: 'DE02120300000000202051' })], bankIgnored: {}, sepaRuns: [], settings: {} }
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#einkauf' })
  await O.page.waitForSelector('main .section-head', { timeout: 30000 })
  const flush = () => O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  const einkauf = () => SP.json('einkauf/einkauf.json') || {}

  // ------------------------------------------------ 4a. Beleg mit anderer IBAN: Warnung auf der Startseite
  await O.waitFor(async () => /IBAN prüfen/.test(await O.text('main')), 10000)
  check('Startseite: Rechnung mit anderer IBAN gemeldet', /IBAN prüfen:.*RE-4712.*DE89 … 3000.*AT61 … 3201/s.test(await O.text('main')))

  // ------------------------------------------------ 1. Lieferant: IBAN ändern
  await O.page.click('main .tabbar [data-v="lieferanten"]')
  await O.page.waitForSelector('main tr[data-id="sup1"]')
  await O.page.click('main tr[data-id="sup1"]')
  await O.page.waitForSelector('.modal #es-iban')
  await O.page.fill('#es-iban', 'AT48 3200 0000 1234 5864')
  await O.page.click('.modal [data-action="ek-sup-save"]')
  await O.toastWait(/erst nach telefonischer Bestätigung/)
  await flush()
  await O.waitFor(() => (einkauf().suppliers?.[0]?.ibanChanges || []).length === 1, 15000)
  const ch = einkauf().suppliers[0].ibanChanges[0]
  check('Vermerk gespeichert: von, nach, wer, unbestätigt', ch.from === 'AT61 … 3201' && ch.to === 'AT48 … 5864' && ch.by === 'Petra Leitner' && ch.confirmed === null, JSON.stringify(ch))
  await O.page.click('main .tabbar [data-v="start"]')
  await O.waitFor(async () => /IBAN von Hygiene-Großhandel Beispiel GmbH geändert/.test(await O.text('main')), 10000)
  check('Startseite: IBAN-Wechsel zum Bestätigen', /IBAN von Hygiene-Großhandel Beispiel GmbH geändert \(AT61 … 3201 → AT48 … 5864\)/.test(await O.text('main')))

  // ------------------------------------------------ 2. Überweisungslauf sperrt
  const run = await O.page.evaluate(async () => {
    const { transferPayments } = await import('/src/core/purchase.js')
    const c = await import('/src/ui/context.js')
    return transferPayments(['inv1', 'inv2'], c.app.data.einkauf, new Date().toISOString().slice(0, 10))
  })
  check('Überweisung gesperrt (Wechsel offen, Beleg-IBAN anders)', run.payments.length === 0 && run.problems.length === 2 && run.problems.every((p) => /nicht überwiesen/.test(p)), JSON.stringify(run.problems))

  // ------------------------------------------------ 3. telefonisch bestätigen
  await O.page.click('main .tabbar [data-v="lieferanten"]')
  await O.page.waitForSelector('main tr[data-id="sup1"]')
  await O.page.click('main tr[data-id="sup1"]')
  await O.page.waitForSelector('.modal .ek-iban #es-iban-how')
  check('Dialog: Hinweis „noch nicht bestätigt“', /noch nicht bestätigt/.test(await O.text('.modal')))
  await O.page.click('.modal [data-action="ek-iban-ok"]')
  await O.toastWait(/eintragen, wie bestätigt/)
  await O.page.fill('#es-phone', '+43 662 99 88 77')
  await O.page.fill('#es-iban-how', 'Rückruf bei Frau Muster, Nummer aus dem Vertrag')
  await O.page.click('.modal [data-action="ek-iban-ok"]')
  await O.toastWait(/IBAN-Wechsel bestätigt/)
  check('Bestätigen: ungespeicherte Eingabe im Dialog bleibt', (await O.page.inputValue('#es-phone')) === '+43 662 99 88 77')
  await O.waitFor(async () => /bestätigt von Petra Leitner/.test(await O.text('.modal')), 5000)
  check('Dialog: „bestätigt von …“', /bestätigt von Petra Leitner: Rückruf bei Frau Muster/.test(await O.text('.modal')))
  await flush()
  await O.waitFor(() => !!einkauf().suppliers?.[0]?.ibanChanges?.[0]?.confirmed, 15000)
  check('Bestätigung gespeichert', einkauf().suppliers[0].ibanChanges[0].confirmed.how === 'Rückruf bei Frau Muster, Nummer aus dem Vertrag')
  await O.closeModals()

  // ------------------------------------------------ 4b. Rechnung: Beleg-IBAN ≠ (neue) gespeicherte → klären
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.ui.ekTab = 'start'
    c.renderNow()
  })
  await O.waitFor(async () => /IBAN prüfen:.*RE-4712/s.test(await O.text('main')), 10000)
  await O.page.click('main .todo-item [data-action="ek-inv-open"][data-id="inv2"]')
  await O.page.waitForSelector('.modal .ek-iban')
  check('Rechnung: Warnung mit beiden IBANs', /DE89 … 3000.*AT48 … 5864/s.test(await O.text('.modal .ek-iban')))
  await O.page.fill('#ei-iban-how', 'Rückruf beim Lieferanten: Konto laut Stammdaten gilt')
  await O.page.click('.modal [data-action="ek-iban-keep"]')
  await O.toastWait(/Es gilt die gespeicherte/)
  await flush()
  await O.waitFor(() => !!einkauf().invoices?.find((x) => x.id === 'inv2')?.ibanOk, 15000)
  const i2 = einkauf().invoices.find((x) => x.id === 'inv2')
  check('Rechnung geklärt gespeichert (mit Verlauf)', i2.ibanOk.kept && i2.ibanOk.by === 'Petra Leitner' && /gespeicherte gilt/.test(i2.history.at(-1).text), JSON.stringify(i2.ibanOk))
  await O.closeModals()
  const run2 = await O.page.evaluate(async () => {
    const { transferPayments } = await import('/src/core/purchase.js')
    const c = await import('/src/ui/context.js')
    return transferPayments(['inv1', 'inv2'], c.app.data.einkauf, new Date().toISOString().slice(0, 10))
  })
  check('danach Überweisung an die bestätigte IBAN', run2.payments.length === 2 && run2.payments.every((p) => p.iban === 'AT483200000012345864'), JSON.stringify(run2.problems))

  // ------------------------------------------------ 4c. Rechnung mit neuer IBAN: übernehmen → BIC und Bank leer
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).openModal({ type: 'ek-inv', id: 'inv3' }))
  await O.page.waitForSelector('.modal .ek-iban #ei-iban-how')
  await O.page.fill('#ei-iban-how', 'Rückruf beim Lieferanten: neue Bank bestätigt')
  await O.page.click('.modal [data-action="ek-iban-take"]')
  await O.toastWait(/BIC und Bank der neuen Bankverbindung bitte/)
  await flush()
  await O.waitFor(() => einkauf().suppliers?.[0]?.iban === 'DE02120300000000202051', 15000)
  const sup = einkauf().suppliers[0]
  check('Neue IBAN übernommen: BIC und Bank geleert, Wechsel bestätigt vermerkt', sup.iban === 'DE02120300000000202051' && sup.bic === '' && sup.bank === '' && sup.ibanChanges.at(-1).confirmed?.how === 'Rückruf beim Lieferanten: neue Bank bestätigt', JSON.stringify({ iban: sup.iban, bic: sup.bic, bank: sup.bank }))
  await O.closeModals()
  check('Startseite ohne IBAN-Warnung', !/IBAN prüfen/.test(await O.text('main')))

  // ------------------------------------------------ 5. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#einkauf', mobile: true })
  await M.page.waitForSelector('main .section-head', { timeout: 30000 })
  await M.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.data.einkauf.suppliers[0].ibanChanges.push({ at: new Date().toISOString(), by: 'Test', from: 'AT48 … 5864', to: 'AT61 … 3201', confirmed: null })
    c.app.data.einkauf.suppliers[0].iban = 'AT611904300234573201'
    c.openModal({ type: 'ek-sup', id: 'sup1' })
  })
  await M.page.waitForSelector('.modal .ek-iban')
  const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
