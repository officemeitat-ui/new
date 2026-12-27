// Geschäftsführer-Cockpit oben in „Kennzahlen“ (core/cockpit.js) im SharePoint-Betrieb (Graph-Attrappe) mit den Demo-Daten
// und einem alten Vertrag mit Wertsicherung (letzte Anpassung vor über 12 Monaten):
//  1. Kacheln: Umsatz letzter Monat, Personalkostenquote (ohne Einteilung „–“), unrentable Objekte, offene Forderungen,
//     offene Punkte im Betrieb (aus „Zu erledigen“).
//  2. Handlungsbedarf: überfällige Forderungen, Preisanpassung des alten Vertrags; „Öffnen“ führt in die Fakturierung
//     (Reiter Offene Posten bzw. Verträge).
//  3. Cleo: Werkzeug „handlungsbedarf_abfragen“ liefert dieselbe Liste (ohne Namen von Mitarbeitenden).
//  4. Objektleitung: keine Finanzzahlen im Cockpit. Handy 390 px ohne Querscrollen.
// Port 19884.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19884
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const docs = splitData(createDemoData(mondayOf(today)), [])
  const fak = docs['fakturierung/fakturierung.json']
  const cust = fak.customers[0]
  fak.contracts = [...(fak.contracts || []), { id: 'vt-alt', no: 'V-2024-099', customerId: cust.id, title: 'Unterhaltsreinigung', start: '2024-01-01', clause: 'vpi', notice: { n: 3, unit: 'monat' }, term: 'quartal', history: [] }]
  fak.recurring = [...(fak.recurring || []), { id: 'dr-alt', contractId: 'vt-alt', customerId: cust.id, interval: 'monat', startMonth: '2024-01', active: true, lines: [{ id: 'l1', type: 'item', text: 'Unterhaltsreinigung', qty: 1, unit: 'Pauschale', price: 900, vat: 20 }], history: [{ kind: 'vpi', ym: '2025-02', text: 'Wertsicherung 2025' }] }]
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members: { objektleitung: ['ol@cleanos.at'] } } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#kennzahlen' })

  // ------------------------------------------------ 1. Kacheln
  await O.page.waitForSelector('main .ck .ck-tile', { timeout: 30000 })
  // „Zu erledigen“ rechnet im Hintergrund: die Kachel „Offene Punkte im Betrieb“ kommt danach dazu
  await O.waitFor(async () => (await O.page.$$('main .ck .ck-tile')).length >= 5, 20000)
  const tiles = await O.page.$$eval('main .ck .ck-tile .kpi-tile-label', (els) => els.map((e) => e.textContent))
  check('Kacheln: Finanzen und Betrieb', tiles.join('|') === 'Umsatz letzter Monat|Personalkostenquote|Unrentable Objekte|Offene Forderungen|Offene Punkte im Betrieb', tiles.join('|'))
  check('Personalkostenquote ohne Einteilung: „–“', /Personalkostenquote\s*–\s*keine eingeteilten Stunden/.test(await O.text('main .ck-tiles')), await O.text('main .ck-tiles'))

  // ------------------------------------------------ 2. Handlungsbedarf
  // Verträge rechnet das Modul der Fakturierung (wird im Hintergrund nachgeladen)
  await O.waitFor(async () => /Preisanpassung möglich/.test(await O.text('main .ck')), 20000)
  const ck = await O.text('main .ck')
  check('Handlungsbedarf: überfällige Forderungen', /überfällig \(\d+ Rechnung/.test(ck), ck.slice(0, 600))
  check('Handlungsbedarf: Preisanpassung des alten Vertrags', /Preisanpassung möglich: V-2024-099/.test(ck) && /Letzte Anpassung 02\/2025/.test(ck), ck.slice(0, 900))
  await O.page.click('main .ck-item:has-text("Preisanpassung möglich: V-2024-099") [data-action="ck-go"]')
  check('„Öffnen“ → Fakturierung, Reiter Verträge', !!(await O.waitFor(async () => (await O.page.evaluate(async () => { const c = await import('/src/ui/context.js'); return c.app.ui.view === 'fakturierung' && c.app.ui.fakTab === 'vertraege' })) && /V-2024-099/.test(await O.text('main')), 15000)), await O.page.evaluate(async () => { const c = await import('/src/ui/context.js'); return `${c.app.ui.view} ${c.app.ui.fakTab} ${document.querySelector('main')?.innerText.slice(0, 200)}` }))
  await O.view('kennzahlen')
  await O.page.waitForSelector('main .ck .ck-item')

  // ------------------------------------------------ 3. Cleo
  const cleo = await O.page.evaluate(async () => {
    await import('/src/ai/tools-auswertung.js')
    const reg = await import('/src/ai/registry.js')
    const tool = reg.availableTools().find((t) => t.name === 'handlungsbedarf_abfragen')
    return tool ? await tool.run({}) : null
  })
  check('Cleo: Werkzeug „handlungsbedarf_abfragen“ mit derselben Liste', !!cleo && cleo.kacheln.length === 5 && cleo.handlungsbedarf.some((h) => /Preisanpassung möglich: V-2024-099/.test(h.titel) && h.ansicht === 'fakturierung'), JSON.stringify(cleo).slice(0, 400))

  // ------------------------------------------------ 4. Handy, Objektleitung
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  const L = await SP.open(browser, APP, { email: 'ol@cleanos.at', name: 'Olga Leitung', errors, hash: '#kennzahlen' })
  await wait(2500)
  const lt = await L.text('main')
  check('Objektleitung: keine Finanzzahlen im Cockpit', !/Offene Forderungen|Umsatz letzter Monat|Preisanpassung/.test(lt), lt.slice(0, 300))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
