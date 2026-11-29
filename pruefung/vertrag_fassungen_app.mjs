// Verträge digital in der App (Fakturierung → Verträge, views/invoicing-vertrag-online.js) im SharePoint-Betrieb
// (Graph-Attrappe) mit den Demo-Daten und einem Vertrag mit Dauerauftrag:
//  1. Vertrag öffnen → Abschnitt „Fassungen & Unterschrift“: noch keine Fassung; „Fassung festhalten“ → Fassung 1.
//  2. Kündigungsfrist ändern und speichern → Fassung 2 mit Vergleich („Kündigungsfrist: 3 Monate → 6 Monate“).
//  3. PDF der Fassung 2 herunterladen (Dateiname, PDF).
//  4. „Online unterschreiben lassen“ ohne eingerichteten Kundenbereich → Hinweis.
//  5. Daueraufträge → Indexzahlen: CSV im Format von Statistik Austria einlesen → neue Indexzahlen in fakturierung.json.
//  6. Handy 390 px: Dialog ohne Querscrollen.
// Port 19889.
import { writeFileSync, mkdirSync } from 'node:fs'
import { join } from 'node:path'
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, P } from './ablauf-lib.mjs'

const APP = 19889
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
  const cust = fak.customers.find((c) => !c.consumer) || fak.customers[0]
  fak.contracts = [...(fak.contracts || []), { id: 'vt-neu', no: 'V-2026-050', customerId: cust.id, title: 'Unterhaltsreinigung Kanzlei', start: '2026-12-01', clause: 'vpi', notice: { n: 3, unit: 'monat' }, term: 'quartal', history: [] }]
  fak.recurring = [...(fak.recurring || []), { id: 'dr-neu', contractId: 'vt-neu', customerId: cust.id, interval: 'monat', startMonth: '2026-12', active: true, lines: [{ id: 'l1', type: 'item', text: 'Unterhaltsreinigung', qty: 1, unit: 'Pauschale', price: 850, vat: 20 }] }]
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(docs)
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#fakturierung' })
  const stored = () => (SP.json('fakturierung/fakturierung.json')?.contracts || []).find((c) => c.id === 'vt-neu')
  await O.page.waitForSelector('main')

  // ------------------------------------------------ 1. Fassung festhalten
  await O.act('fvt-open', { id: 'vt-neu' })
  await O.page.waitForSelector('.modal #fvt-title')
  check('Abschnitt „Fassungen & Unterschrift“: noch keine Fassung', /Fassungen & Unterschrift/.test(await O.text('.modal')) && /Noch keine Fassung/.test(await O.text('.modal')))
  await O.page.click('.modal [data-action="fvo-version"]')
  check('Fassung 1 festgehalten (Hinweis)', !!(await O.toastWait(/Fassung 1 festgehalten/)))
  const s1 = await O.waitFor(() => stored()?.versions?.length === 1 && stored(), 15000)
  check('In fakturierung.json: Fassung 1 mit Bedingungen', !!s1 && s1.versions[0].data.lines[0].price === 850 && s1.versions[0].data.notice.n === 3 && /^[0-9a-f]{8}$/.test(s1.versions[0].hash), JSON.stringify(s1?.versions?.[0]).slice(0, 300))

  // ------------------------------------------------ 2. Ändern und speichern → Fassung 2
  await O.page.fill('#fvt-notice-n', '6')
  await O.page.click('.modal [data-action="fvt-save"]')
  await O.toastWait(/Vertrag gespeichert/)
  const s2 = await O.waitFor(() => stored()?.versions?.length === 2 && stored(), 15000)
  check('Speichern mit geänderter Frist: Fassung 2', !!s2 && s2.versions[1].data.notice.n === 6 && s2.versions[1].reason === 'geändert', JSON.stringify(s2?.versions?.map((v) => [v.v, v.reason])))
  await O.act('fvt-open', { id: 'vt-neu' })
  await O.page.waitForSelector('.modal .fvo-table')
  await O.page.click('.modal .fvo-table details summary')
  check('Vergleich: Kündigungsfrist 3 Monate → 6 Monate', /Kündigungsfrist: 3 Monate → 6 Monate/.test(await O.text('.modal .fvo-table')), await O.text('.modal .fvo-table'))

  // ------------------------------------------------ 3. PDF
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('.modal [data-action="fvo-pdf"][data-v="2"]')])
  const path = await dl.path()
  const { readFileSync } = await import('node:fs')
  const head = readFileSync(path).subarray(0, 5).toString()
  check('PDF der Fassung 2', dl.suggestedFilename() === 'Vertrag_V-2026-050_Fassung-2.pdf' && head === '%PDF-', `${dl.suggestedFilename()} ${head}`)

  // ------------------------------------------------ 4. Online ohne Kundenbereich
  await O.page.click('.modal [data-action="fvo-sign"]')
  check('Ohne Kundenbereich: Hinweis', !!(await O.toastWait(/Zuerst den Kundenbereich einrichten/)))

  // ------------------------------------------------ 6. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: Dialog ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  await O.page.setViewportSize({ width: 1400, height: 950 })
  await O.closeModals()

  // ------------------------------------------------ 5. VPI-Datei einlesen
  const dir = join(P, 'vertrag-app')
  mkdirSync(dir, { recursive: true })
  const csv = join(dir, 'OGD_vpi20_VPI_2020_1.csv')
  writeFileSync(csv, ['C-VPIZR-0;C-VPI5-0;F-VPIGEW;F-VPIMZ', 'VPIZR-202509;VPI5-0;100;131,2', 'VPIZR-202509;VPI5-01;11,8;140,5', 'VPIZR-202510;VPI5-0;100;131,6'].join('\n'))
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.ui.fakTab = 'dauer'
    await c.render()
  })
  const input = await O.waitFor(() => O.page.$('main input[data-change="fvo-vpi-file"]'), 10000)
  check('Daueraufträge: „CSV einlesen“ bei den Indexzahlen', !!input)
  if (input) {
    await input.setInputFiles(csv)
    check('Eingelesen (Hinweis)', !!(await O.toastWait(/neue Indexzahl/)))
    const idx = await O.waitFor(() => { const v = SP.json('fakturierung/fakturierung.json')?.indexValues || {}; return v['2025-10'] === 131.6 && v }, 15000)
    check('In fakturierung.json: 2025-09 und 2025-10 (nur Gesamtindex)', !!idx && idx['2025-09'] === 131.2, JSON.stringify(idx))
  }
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
