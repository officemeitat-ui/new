// Österreich (ui/views/oesterreich.js, core/oesterreich.js) im SharePoint-Betrieb (Graph-Attrappe), Uhr am 30.12.2026:
//  1. Lohntafeln: neue Tafel ab 1.1.2027 eintragen → Verlauf mit „kommt“, heute noch die alte; gespeichert in SharePoint.
//  2. Prüfung gegen den KV: Person mit eigenem Lohn unter dem KV erscheint (Reiter mit Zahl, „Zu erledigen“).
//  3. Uhr auf den 2.1.2027: die neue Tafel gilt von selbst (rules.wages), Monatsabrechnung Jänner mit neuem KV-Lohn.
//  4. Sonderzahlungen: Kacheln, Monate mit Auszahlung Juni/November, CSV.
//  5. Prüfmappe: Liste, ZIP mit Beschäftigten, Lohntafeln, Sonderzahlungen, Liste. Handy 390 px ohne Querscrollen.
// Port 19908.
import JSZip from 'jszip'
import { readFileSync } from 'node:fs'
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf } from './ablauf-lib.mjs'

const APP = 19908
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = '2026-12-30'
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  const low = data.employees[0]
  low.wageGroup = '6'
  low.hourlyWage = 12
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#oesterreich', clock: `${today}T09:00:00+01:00` })
  await O.page.waitForSelector('main .tabbar', { timeout: 30000 })

  // ------------------------------------------------ 1. + 2. Lohntafeln, Prüfung
  const t1 = await O.text('main')
  check('Prüfung gegen den KV: Person unter dem KV', t1.includes(low.name) && /unter dem KV-Lohn: € ?12,00 statt € ?12,37/.test(t1.replace(/ | /g, ' ')), t1.slice(t1.indexOf('Prüfung gegen'), t1.indexOf('Prüfung gegen') + 200))
  check('Reiter „Lohntafeln“ mit Zahl', /Lohntafeln\s*1/.test(await O.text('main .tabbar')))
  const groups = await O.page.$$eval('main [data-group]', (els) => els.map((e) => e.dataset.group))
  for (const g of groups) await O.page.fill(`#at-w-${g}`, String(Number(await O.page.inputValue(`#at-w-${g}`).then((v) => v.replace(',', '.'))) + 0.5).replace('.', ','))
  await O.page.fill('#at-note', 'KV-Abschluss 2027')
  await O.page.click('main [data-action="at-add"]')
  await O.toastWait(/gilt ab 1\. ?1\. ?2027|gilt ab/)
  const t2 = await O.text('main')
  check('Verlauf: neue Tafel „kommt“, alte „gilt jetzt“', /kommt/.test(t2) && /gilt jetzt/.test(t2) && /KV-Abschluss 2027/.test(t2))
  const r1 = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.rules)
  check('heute noch die alte Tafel, Jahr geprüft 2027', r1.wages['6'] === 12.37 && r1.wageHistory.length === 2 && r1.yearChecked === 2027, JSON.stringify(r1.wages))
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  await O.waitFor(() => (SP.json('daten/stammdaten.json')?.rules?.wageHistory || []).length === 2, 15000)
  check('in SharePoint gespeichert', SP.json('daten/stammdaten.json').rules.wageHistory[1].from === '2027-01-01')

  // ------------------------------------------------ 3. ab 1.1.2027 von selbst
  const P = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#oesterreich', clock: '2027-01-02T09:00:00+01:00' })
  await P.page.waitForSelector('main .tabbar', { timeout: 30000 })
  await P.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    t.invalidateTodo?.()
    await t.computeTodo?.()
  }).catch(() => {})
  await P.waitFor(() => P.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.rules.wages['6'] === 12.87), 20000)
  const r2 = await P.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.rules.wages)
  check('ab 1.1.2027: neue Tafel gilt von selbst', r2['6'] === 12.87, JSON.stringify(r2))
  const wage = await P.page.evaluate(async () => {
    const o = await import('/src/core/overtime.js')
    const c = await import('/src/ui/context.js')
    const e = { wageGroup: '6' }
    return [o.hourlyWage(e, c.app.data.rules, '2026-12-01'), o.hourlyWage(e, c.app.data.rules, '2027-01-01')]
  })
  check('Abrechnung: Dezember alter, Jänner neuer KV-Lohn', wage[0] === 12.37 && wage[1] === 12.87, JSON.stringify(wage))
  const t3 = await P.text('main')
  check('Prüfung nach der Erhöhung: Abstand größer', /statt € ?12,87/.test(t3.replace(/ | /g, ' ')))

  // ------------------------------------------------ 4. Sonderzahlungen
  await P.page.click('main [data-action="at-tab"][data-v="sonderzahlungen"]')
  await P.page.waitForSelector('main .at-tiles')
  const t4 = await P.text('main')
  check('Sonderzahlungen: Kacheln und Monate', /Urlaubszuschuss 2027/.test(t4) && /Weihnachtsremuneration 2027/.test(t4) && /Urlaubsrückstellung heute/.test(t4))
  const months = await P.page.$$eval('main .at-months tbody tr', (rows) => rows.map((r) => [...r.querySelectorAll('td')].map((td) => td.innerText.trim())))
  check('Auszahlung im Juni und November, sonst keine', months.length === 12 && months[5][2] !== '' && months[10][2] !== '' && months.filter((m) => m[2] !== '').length === 2, JSON.stringify(months.slice(4, 7)))
  const [csvDl] = await Promise.all([P.page.waitForEvent('download', { timeout: 20000 }), P.page.click('main [data-action="at-csv"]')])
  const csvText = readFileSync(await csvDl.path(), 'utf8')
  check('CSV mit Personen und Monaten', /^﻿Person;Wochenstunden;Stundenlohn;Monatslohn;Anteil;Urlaubszuschuss;Weihnachtsremuneration/.test(csvText) && /Monat;Aufwand;Auszahlung;Rückstellung/.test(csvText))

  // ------------------------------------------------ 5. Prüfmappe
  await P.page.click('main [data-action="at-tab"][data-v="pruefmappe"]')
  await P.page.waitForSelector('main .at-mappe')
  check('Prüfmappe: Arbeitszeitaufzeichnungen, Evaluierung, KV', /Arbeitszeitaufzeichnungen je Person/.test(await P.text('main')) && /Arbeitsplatzevaluierung/.test(await P.text('main')))
  await P.page.selectOption('#at-kind', 'gplb')
  await P.waitFor(async () => !/Arbeitsplatzevaluierung/.test(await P.text('main')), 5000)
  check('Filter GPLB: ohne Evaluierung, mit Anmeldung', !/Arbeitsplatzevaluierung/.test(await P.text('main')) && /Anmeldung zur Sozialversicherung/.test(await P.text('main')))
  const [zipDl] = await Promise.all([P.page.waitForEvent('download', { timeout: 30000 }), P.page.click('main [data-action="at-zip"]')])
  const zip = await JSZip.loadAsync(readFileSync(await zipDl.path()))
  const names = Object.keys(zip.files).sort()
  const staff = await zip.file('Beschaeftigte.csv').async('string')
  check('ZIP: vier Dateien', names.join() === 'Beschaeftigte.csv,Lohntafeln.csv,Pruefmappe.txt,Sonderzahlungen-2027.csv', names.join())
  check('Beschäftigte: KV-Vergleich „Unter KV“', staff.includes(low.name) && new RegExp(`${low.name}[^\\n]*;ja`).test(staff))
  check('Lohntafeln: beide Fassungen', (await zip.file('Lohntafeln.csv').async('string')).split('\r\n').length === 3)

  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#oesterreich', mobile: true, clock: '2027-01-02T09:00:00+01:00' })
  await M.page.waitForSelector('main .tabbar', { timeout: 30000 })
  for (const tab of ['lohntafeln', 'sonderzahlungen', 'pruefmappe']) {
    await M.page.click(`main [data-action="at-tab"][data-v="${tab}"]`)
    await wait(300)
    const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    check(`Handy 390 px ohne Querscrollen (${tab})`, over <= 1, `${over}px`)
  }
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
