// Müllplan mit Abfuhrplänen der Gemeinden (core/abfuhrplan.js, ui/views/waste.js, ui/waste-form.js) im SharePoint-
// Betrieb (Graph-Attrappe) mit Demo-Daten, als Büro:
//  1. „Abfuhrplan einlesen“: Datei mit zwei Orten; die Adresse wird dem passenden Objekt vorgeschlagen; Übernehmen
//     → muellplan/abfuhrplaene.json, Termine samt abweichender Gänge beim Objekt.
//  2. Woche mit Abholung: raus schon am Freitag (laut Plan), zurück am Tag danach.
//  3. Neues Objekt: Ort wählen, Tonnen anhaken (Bio ab), Wer und Müllort → Termine im Müllplan des Objekts.
//  4. Falsche Datei: Hinweis. Handy 390 px ohne Querscrollen.
// Port 19923.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19923
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const today = todayVienna()
  const monday = mondayOf(today)
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(monday)
  const L = data.objects[1]
  Object.assign(L, { address: 'Lindenweg 5, 5400 Musterdorf', waste: undefined })
  const emp = data.employees.find((e) => !e.archived)
  // Abholung am Montag der nächsten Woche, raus laut Plan schon am Freitag davor; zweite Abholung am Mittwoch
  const nextMon = addDays(monday, 7)
  const fri = addDays(monday, 4)
  const wed = addDays(monday, 9)
  const plan = {
    format: 'cleanos-muellplan',
    version: 1,
    title: 'Abfuhrplan Testorte',
    notes: ['Papier vorläufig.'],
    places: [
      { town: 'Musterdorf', address: 'Lindenweg 3–7', backWhen: 'folgetag', streams: [{ type: 'Restmüll', dates: [nextMon], moves: { [nextMon]: { out: fri } } }, { type: 'Papier', dates: [wed] }, { type: 'Bio', dates: [wed] }] },
      { town: 'Bergheim', address: 'Markt 1', streams: [{ type: 'Restmüll', dates: [wed] }] },
    ],
  }
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { errors, hash: '#waste' })
  const objects = () => SP.json('objekte/objekte.json')?.objects || []
  const store = () => SP.json('muellplan/abfuhrplaene.json')

  // ------------------------------------------------ 1. Einlesen
  await O.page.waitForSelector('main [data-action="ap-open"]', { timeout: 30000 })
  await O.page.click('main [data-action="ap-open"]')
  await O.page.waitForSelector('.modal #ap-file')
  await O.page.setInputFiles('#ap-file', { name: 'falsch.json', mimeType: 'application/json', buffer: Buffer.from('{"a":1}') })
  check('Falsche Datei: Hinweis', !!(await O.toastWait(/kein Abfuhrplan/)))
  await O.page.setInputFiles('#ap-file', { name: 'plan.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify(plan)) })
  await O.page.waitForSelector('.modal #ap-obj-0')
  check('Hinweise des Plans sichtbar', /Papier vorläufig/.test(await O.text('.modal')))
  check('Adresse dem passenden Objekt vorgeschlagen', (await O.page.inputValue('#ap-obj-0')) === L.id, await O.page.inputValue('#ap-obj-0'))
  check('Andere Adresse: nur speichern', (await O.page.inputValue('#ap-obj-1')) === '')
  await O.page.click('.modal [data-action="ap-save"]')
  check('Eingelesen (Hinweis)', !!(await O.toastWait(/1 Objekt mit 3 Abfuhrterminen/)), await O.text('#toast'))
  const st = await O.waitFor(() => store()?.plans?.length === 1 && store(), 15000)
  check('In muellplan/abfuhrplaene.json: beide Orte', !!st && Object.values(st.places).map((p) => p.town).sort().join() === 'Bergheim,Musterdorf', JSON.stringify(st?.places && Object.keys(st.places)))
  const w = (await O.waitFor(() => objects().find((o) => o.id === L.id)?.waste, 15000)) || {}
  const rest = (w.streams || []).find((s) => s.type === 'Restmüll')
  check('Objekt: Tonnen mit Herkunft und Abweichung', w.backWhen === 'folgetag' && rest?.source === 'musterdorf|lindenweg 3–7' && rest?.moves?.[nextMon]?.out === fri && w.streams.length === 3, JSON.stringify(w))
  check('Seite: Abfuhrpläne der Gemeinden', /Abfuhrpläne der Gemeinden: Bergheim, Musterdorf/.test(await O.text('main')))
  check('Karte: aus dem Abfuhrplan, rein am Tag danach', /aus dem Abfuhrplan/.test(await O.text('main .objects')) && /rein am Tag danach/.test(await O.text('main .objects')))

  // ------------------------------------------------ 2. Gänge der Woche: raus am Freitag
  const duties = await O.state(async ([id, a]) => {
    const c = await import('/src/ui/context.js')
    const w = await import('/src/core/waste.js')
    const o = c.app.data.objects.find((x) => x.id === id)
    return w.wasteDuties([o], a.from, a.to, new Map()).map((d) => [d.action, d.date])
  }, [L.id, { from: monday, to: addDays(monday, 13) }])
  const want = [['out', fri], ['in', addDays(nextMon, 1)], ['out', addDays(wed, -1)], ['in', addDays(wed, 1)]]
  check('Gänge: raus schon am Freitag (laut Plan), zurück jeweils am Tag danach', JSON.stringify(duties) === JSON.stringify(want), JSON.stringify(duties))

  // ------------------------------------------------ 3. Neues Objekt mit Häkchen
  await O.act('obj-edit', { id: 'new' })
  await O.page.waitForSelector('.modal #obj-name')
  await O.page.fill('#obj-name', 'Wohnanlage Neu')
  await O.page.fill('#obj-address', 'Lindenweg 9, Musterdorf')
  await O.page.selectOption('#ws-town', 'Musterdorf')
  await O.page.waitForSelector('.modal #ws-pt-Biomll')
  await O.page.uncheck('#ws-pt-Biomll')
  await O.page.click('.modal [data-action="waste-plan-apply"]')
  check('Termine übernommen (Hinweis)', !!(await O.toastWait(/Restmüll, Altpapier: 2 Abfuhrtermine/)), await O.text('#toast'))
  await O.page.selectOption('#ws-resp', emp.id)
  await O.page.fill('#ws-place', 'Müllraum Hof')
  check('Zurückstellen am Tag danach (aus dem Plan)', (await O.page.inputValue('#ws-backwhen')) === 'folgetag')
  await O.page.click('.modal [data-action="obj-save"]')
  const neu = await O.waitFor(() => objects().find((o) => o.name === 'Wohnanlage Neu'), 15000)
  check('Neues Objekt: Restmüll und Papier, ohne Bio, Wer und Müllort', !!neu && neu.waste.streams.map((s) => s.type).join() === 'Restmüll,Altpapier' && neu.waste.responsible === emp.id && neu.waste.place === 'Müllraum Hof' && neu.waste.streams.every((s) => s.source), JSON.stringify(neu?.waste))
  await O.closeModals()

  // ------------------------------------------------ 4. Handy
  await O.view('waste')
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(300)
  check('Handy 390 px ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
