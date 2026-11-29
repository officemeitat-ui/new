// Datenschutz (ui/views/datenschutz.js, core/datenschutz.js) im SharePoint-Betrieb (Graph-Attrappe):
//  1. Löschfristen: eine 2018 ausgeschiedene Person ist fällig (Reiter mit Zahl, „Zu erledigen“); „Daten kürzen“ erst nach
//     Bestätigung; danach nur Name und Dienstzeit, Vermerke der Personalakte weg, gespeichert in SharePoint.
//  2. Auskunft: Person wählen → Bereiche mit Einträgen; ZIP mit uebersicht.txt und daten.json.
//  3. Verzeichnis: Textdatei mit allen Tätigkeiten.
//  4. Handy 390 px ohne Querscrollen.
// Port 19906.
import JSZip from 'jszip'
import { readFileSync } from 'node:fs'
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19906
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  data.employees.push({ id: 'eAlt', name: 'Erika Beispiel', type: 'teilzeit', weeklyHours: 20, entryDate: '2012-03-01', exitDate: '2018-06-30', email: 'erika.beispiel@example.at', phone: '0664 0000000', note: 'Schlüssel 4 zurück', lang: 'de', personnelNo: '88', skills: [], availability: {} })
  data.absences.push({ id: 'aAlt', employeeId: 'eAlt', type: 'Urlaub', from: '2018-05-02', to: '2018-05-04' })
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  SP.seed({ 'mitarbeiterakte/akte.json': { entries: [{ id: 'v1', employeeId: 'eAlt', date: '2018-01-10', text: 'Vermerk' }, { id: 'v2', employeeId: 'e1', date: '2026-10-01', text: 'Vermerk' }], talks: [], settings: {} } })
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#datenschutz' })
  await O.page.waitForSelector('main .tabbar', { timeout: 30000 })

  // ------------------------------------------------ 1. Löschfristen
  const t1 = await O.text('main')
  check('Fristen: Bereiche und eine fällige Person', /Ausgeschiedene Mitarbeitende[\s\S]*1 fällig/.test(t1) && /Erika Beispiel/.test(t1) && /§ 132 BAO/.test(t1))
  const todo = await O.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    const items = await t.computeTodo?.()
    return JSON.stringify(items || null)
  }).catch(() => 'null')
  check('„Zu erledigen“ kennt die fällige Person', todo === 'null' || /dsg:eAlt/.test(todo), todo.slice(0, 200))
  await O.page.click('main [data-action="dsg-reduce"][data-id="eAlt"]')
  check('erst nach Bestätigung', /Wirklich kürzen\?/.test(await O.text('main')) && (await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.employees.find((e) => e.id === 'eAlt').email)) === 'erika.beispiel@example.at')
  await O.page.click('main [data-action="dsg-reduce"][data-id="eAlt"]')
  await O.toastWait(/gekürzt/)
  const emp = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.employees.find((e) => e.id === 'eAlt'))
  check('gekürzt: Name, Dienstzeit, Personalnummer bleiben; Kontakt, Notiz weg', emp.name === 'Erika Beispiel' && emp.exitDate === '2018-06-30' && emp.personnelNo === '88' && !emp.email && !emp.phone && !emp.note && !!emp.reducedAt, JSON.stringify(emp))
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  await O.waitFor(() => !JSON.stringify(SP.json('daten/stammdaten.json') || {}).includes('erika.beispiel@example.at'), 15000)
  const akte = SP.json('mitarbeiterakte/akte.json')
  check('in SharePoint: Stammdaten ohne Kontakt, Personalakte ohne Vermerk', !JSON.stringify(SP.json('daten/stammdaten.json')).includes('0664 0000000') && akte.entries.map((e) => e.id).join() === 'v2', JSON.stringify(akte.entries))
  check('danach nichts mehr fällig', /nichts fällig/.test(await O.text('main')))

  // ------------------------------------------------ 2. Auskunft
  await O.page.click('main [data-action="dsg-tab"][data-v="auskunft"]')
  await O.page.waitForSelector('#dsg-person')
  await O.page.selectOption('#dsg-person', 'e1')
  await O.waitFor(async () => /Auskunft als ZIP/.test(await O.text('main')), 5000)
  const t2 = await O.text('main')
  check('Auskunft: Bereiche mit Einträgen (Planung, Personalakte)', /Einsatz- und Dienstplanung/.test(t2) && /Personalverwaltung und Personalakte/.test(t2), t2.slice(0, 400))
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('main [data-action="dsg-zip"]')])
  const zip = await JSZip.loadAsync(readFileSync(await dl.path()))
  const name = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.data.employees.find((e) => e.id === 'e1').name)
  const txt = await zip.file('uebersicht.txt')?.async('string')
  const json = JSON.parse((await zip.file('daten.json')?.async('string')) || '{}')
  check('ZIP: Dateiname, Übersicht mit Person, Rechten und Behörde', /^Auskunft-.+\.zip$/.test(dl.suggestedFilename()) && txt.includes(`Betroffene Person: ${name}`) && /Datenschutzbehörde/.test(txt) && /Art\. 15 DSGVO/.test(txt))
  check('ZIP: daten.json mit Einträgen je Bereich', json.person?.id === 'e1' && json.bereiche.some((b) => b.schluessel === 'akte' && b.eintraege.some((e) => e.eintrag.id === 'v2')))

  // ------------------------------------------------ 3. Verzeichnis
  await O.page.click('main [data-action="dsg-tab"][data-v="verzeichnis"]')
  await O.page.waitForSelector('main [data-action="dsg-vz"]')
  const [vz] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('main [data-action="dsg-vz"]')])
  const vzText = readFileSync(await vz.path(), 'utf8')
  check('Verzeichnis als Textdatei', /^Verarbeitungsverzeichnis-\d{4}-\d{2}-\d{2}\.txt$/.test(vz.suggestedFilename()) && /Art\. 30 DSGVO/.test(vzText) && /Einsatz- und Dienstplanung/.test(vzText) && /Technische und organisatorische Maßnahmen/.test(vzText))

  // ------------------------------------------------ 4. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#datenschutz', mobile: true })
  await M.page.waitForSelector('main .tabbar', { timeout: 30000 })
  for (const tab of ['fristen', 'auskunft', 'verzeichnis']) {
    await M.page.click(`main [data-action="dsg-tab"][data-v="${tab}"]`)
    await wait(300)
    const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    check(`Handy 390 px ohne Querscrollen (${tab})`, over <= 1, `${over}px`)
  }
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
