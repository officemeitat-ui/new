// Neu beginnen (ui/views/neustart.js) gegen die SharePoint-Attrappe. Erfundene Daten.
//  1. Ansicht: Bereiche mit Häkchen, Wasserzähler und Einstellungen „bleibt immer“; „Umfang ermitteln“ zählt je Bereich.
//  2. Ohne Sicherung von heute: Hinweis, Eingabe gesperrt. Sicherung herunterladen → freigegeben.
//  3. Falsches Wort: Knopf gesperrt; „neu beginnen“ → ausführen → App lädt neu, Bericht steht da.
//  4. Ablage danach: Mitarbeitende, Objekte, Löhne, Einstellungen, Zählerstände bleiben; Wochen, Touren, Fahrtenbuch weg;
//     Rechnungen: versendete und übernommene bleiben; PDF bleibt; Vermerk in den Einstellungen und im Änderungsprotokoll.
//  5. Handy 390 px ohne Querscrollen.
// Port 19920.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19920
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []

try {
  const today = todayVienna()
  const monday = mondayOf(today)
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData, MODULE_DOCS } = await import('../src/storage/data-service.js')
  const data = createDemoData(monday)
  data.settings = { ...(data.settings || {}), sicherung: { datum: '2026-01-02', at: '2026-01-02T10:00:00.000Z', by: 'Test', dateien: 10, fehler: 0 } }
  data.fakturierung = {
    ...MODULE_DOCS.fakturierung.empty(),
    ...(data.fakturierung || {}),
    documents: [
      { id: 'nb-d1', kind: 'rechnung', number: 'RE-T-1', date: today, sent: [{ at: `${today}T08:00:00.000Z`, to: 'kunde@example.test' }] },
      { id: 'nb-d2', kind: 'rechnung', number: 'RE-T-2', date: today },
      { id: 'nb-d3', kind: 'angebot', date: today },
      { id: 'nb-d4', kind: 'rechnung', number: 'ALT-7', date: '2026-01-15', imported: { system: 'Altsoftware', ref: '7' } },
    ],
  }
  data.material = { ...MODULE_DOCS.material.empty(), ...(data.material || {}), settings: { ...(data.material?.settings || {}), sustainability: { meters: [{ id: 'nb-z1', kind: 'water', label: 'Hauptzähler', readings: [{ date: '2026-03-31', value: 120 }] }] } } }
  data.reklamationen = { items: [{ id: 'nb-r1', objectId: data.objects[0].id, text: 'Test' }] }
  const employees = data.employees.length
  const objects = data.objects.length
  const weeks = Object.keys(data.assignments || {}).length
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed({
    ...splitData(data, [monday]),
    [`matten/touren/${today.slice(0, 4)}/nb-tour.json`]: { id: 'nb-tour', stops: [] },
    [`fahrzeuge/fahrtenbuch/${today.slice(0, 4)}.json`]: { schema: 1, trips: [{ id: 'nb-f1', date: today }] },
  })
  SP.drive.items.set('Plattform/regie/pdf/nb.pdf', { id: 'itpdf', path: 'Plattform/regie/pdf/nb.pdf', name: 'nb.pdf', content: Buffer.from('%PDF-1.4 test'), type: 'application/pdf', eTag: '"{itpdf},1"', modified: new Date().toISOString(), by: 'Test', version: 1 })
  check('Vorbereitung: Woche mit Einteilungen in der Ablage', weeks > 0 && !!SP.json(`plaene/${monday.slice(0, 4)}/${monday}.json`))

  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#neustart' })
  await O.closeModals()
  await O.page.waitForSelector('main .neu-table', { timeout: 30000 })

  // ------------------------------------------------ 1. Ansicht und Umfang
  const tab = await O.text('main .neu-table')
  check('Wasserzähler und Einstellungen bleiben immer', /Wasserzähler und Zählerstände.*?bleibt immer/.test(tab) && /Einstellungen und Vorlagen.*?bleibt immer/.test(tab), tab.slice(0, 300))
  check('Vorgabe: Mitarbeitende bleiben, Wochenpläne werden geleert', /Mitarbeitende.*?bleibt/.test(tab) && /Wochenpläne und Zeiterfassung.*?wird geleert/.test(tab))
  check('feste Bereiche nicht abwählbar', await O.page.evaluate(() => document.querySelector('main input[data-change="neu-wahl"][value="zaehler"]').disabled && !document.querySelector('main input[data-change="neu-wahl"][value="plaene"]').disabled))
  await O.page.click('main [data-action="neu-ermitteln"]')
  await O.waitFor(async () => /Beim Ausführen/.test(await O.text('main .neu-summe')), 20000)
  const summe = await O.text('main .neu-summe')
  check('Umfang: Einträge werden geleert, Dateien gelöscht, Belege bleiben, PDF bleibt', /Einträge werden geleert/.test(summe) && /Dateien werden gelöscht/.test(summe) && /2 Belege bleiben/.test(summe) && /PDFs und Fotos \(1\)/.test(summe), summe)
  const row = await O.text('main .neu-table tbody tr:nth-child(3)')
  check('Mitarbeitende: Zahl der Personen steht da', new RegExp(`Mitarbeitende.*${employees} Einträge`).test(row), row)

  // ------------------------------------------------ 2. Sicherung von heute ist Pflicht
  const ohne = await O.text('main')
  check('ohne Sicherung von heute: Hinweis, Eingabe gesperrt', /nicht von heute/.test(ohne) && (await O.page.evaluate(() => document.querySelector('#neu-wort').disabled)))
  await O.page.click('main [data-view="sicherung"]')
  await O.page.waitForSelector('main [data-action="sich-liste"]', { timeout: 20000 })
  await O.page.click('main [data-action="sich-liste"]')
  await O.page.waitForSelector('main [data-action="sich-start"]:not([disabled])', { timeout: 20000 })
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('main [data-action="sich-start"]')])
  check('Sicherung heruntergeladen (ZIP)', /\.zip$/.test(dl.suggestedFilename()), dl.suggestedFilename())
  await O.toastWait(/Sicherung heruntergeladen/, 20000)
  await O.act('view', { view: 'neustart' })
  await O.page.waitForSelector('main .neu-table', { timeout: 20000 })
  await O.page.click('main [data-action="neu-ermitteln"]')
  await O.waitFor(async () => /Sicherung von heute vorhanden/.test(await O.text('main')), 20000)
  check('mit Sicherung von heute: Eingabe frei, Knopf noch gesperrt', await O.page.evaluate(() => !document.querySelector('#neu-wort').disabled && document.querySelector('[data-action="neu-los"]').disabled))

  // ------------------------------------------------ 3. Bestätigung und Ausführen
  await O.page.fill('#neu-wort', 'neu')
  check('falsches Wort: Knopf gesperrt', await O.page.evaluate(() => document.querySelector('[data-action="neu-los"]').disabled))
  await O.page.fill('#neu-wort', 'Neu beginnen')
  check('„Neu beginnen“: Knopf frei', await O.waitFor(() => O.page.evaluate(() => !document.querySelector('[data-action="neu-los"]').disabled), 3000))
  const reload = O.page.waitForEvent('load', { timeout: 60000 })
  await O.page.click('main [data-action="neu-los"]')
  await reload
  await O.page.waitForSelector('main .neu-bericht', { timeout: 30000 })
  const bericht = await O.text('main .neu-bericht')
  check('nach dem Neuladen: Bericht', /Neu begonnen/.test(bericht) && /Einträge geleert/.test(bericht) && /Wochenpläne und Zeiterfassung/.test(bericht) && /2 Belege sind geblieben/.test(bericht), bericht)

  // ------------------------------------------------ 4. Ablage danach
  const master = SP.json('daten/stammdaten.json')
  check('Mitarbeitende und Leistungen bleiben, Vermerk in den Einstellungen', master.employees.length === employees && master.tasks.length > 0 && master.settings.neustart?.by === 'Petra Leitner' && master.settings.neustart.zurueckgesetzt.includes('plaene'))
  check('Objekte bleiben', SP.json('objekte/objekte.json').objects.length === objects)
  const files = [...SP.drive.items.keys()]
  check('Wochen, Touren und Fahrtenbuch gelöscht', !files.some((p) => /^Plattform\/(plaene|matten\/touren|fahrzeuge\/fahrtenbuch)\//.test(p)), files.filter((p) => /plaene|touren|fahrtenbuch/.test(p)).join(', '))
  check('PDF bleibt', files.includes('Plattform/regie/pdf/nb.pdf'))
  const fak = SP.json('fakturierung/fakturierung.json')
  check('Rechnungen: versendete und übernommene bleiben', fak.documents.map((d) => d.id).sort().join(',') === 'nb-d1,nb-d4', fak.documents.map((d) => d.id).join(','))
  check('Reklamationen geleert', SP.json('reklamationen/reklamationen.json').items.length === 0)
  check('Zählerstände bleiben', SP.json('material/material.json').settings.sustainability.meters[0].readings[0].value === 120)
  check('Zeitkonto: veröffentlichte Wochen weg, Löhne bleiben', Object.keys(SP.json('lohn/zeitkonto.json').weeks || {}).length === 0 && !!SP.json('lohn/zeitkonto.json').pay)
  const audit = SP.json(`daten/aenderungen/${today.slice(0, 4)}.json`)
  check('Änderungsprotokoll: Vorgang „Neu beginnen“', !!audit?.entries?.some((e) => e.what === 'Neu beginnen' && /Wochenpläne/.test(JSON.stringify(e.fields))), JSON.stringify(audit?.entries?.slice(-1)))
  check('Sicherungs-Ordner unberührt (keine Kopien nötig)', !files.some((p) => p.startsWith('Plattform/_Sicherung/')))

  // ------------------------------------------------ 5. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#neustart', mobile: true })
  await M.closeModals()
  await M.page.waitForSelector('main .neu-table', { timeout: 30000 })
  check('Handy 390 px ohne Querscrollen', await M.page.evaluate(() => document.documentElement.scrollWidth <= 391), String(await M.page.evaluate(() => document.documentElement.scrollWidth)))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err))
}
await finish(browser, [server], errors)
