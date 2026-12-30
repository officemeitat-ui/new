// Dienstplan-Assistent (ui/views/dienstplan.js, core/dienstplan.js) im SharePoint-Betrieb (Graph-Attrappe) mit nachgestellter
// KI (ki.php beantwortet die Statusfrage und schickt feste Vorgaben zurück – kein echter KI-Aufruf):
//  1. Kopfleiste „Plan mit KI“ öffnet den Dialog; nächste Woche, 2 Wochen, Ziel „Wenig Überstunden“.
//  2. Vorgabe von Hand (Person frei im ganzen Zeitraum); Vorgaben aus Text mit KI: Hinweis vor dem ersten Senden, an die KI
//     nur Text und Zeitraum (keine Namensliste), erkannte Vorgabe übernommen, unbekannte Person als „nicht übernommen“, Vorschau gleich danach.
//  3. Vorschau: Bewertung, Besetzt, offene Einsätze; Übernehmen schreibt die Einteilungen (Vorgaben eingehalten), Protokoll,
//     „Rückgängig“ stellt den Stand davor wieder her.
//  4. Handy 390 px: im Menü „Mehr“, Dialog ohne Querscrollen.
// Port 19921.
import { chromium, check, finish, sharepoint, startServer, wait, addDays, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19921
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const sent = []
let answer = null
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors })
  await O.ctx.route(/\/ki\.php/, async (route) => {
    const req = route.request()
    if (/aktion=status/.test(req.url())) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ aktiv: true, php: { postMax: 8e6 } }) })
    sent.push(JSON.parse(req.postData() || '{}'))
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ id: 'msg_test', type: 'message', role: 'assistant', model: 'test', content: [{ type: 'text', text: JSON.stringify(answer) }], stop_reason: 'end_turn', usage: { input_tokens: 1, output_tokens: 1 } }) })
  })

  // ------------------------------------------------ 1. Öffnen, Zeitraum, Ziel
  await O.page.waitForSelector('[data-action="dp-open"]', { timeout: 30000 })
  const info = await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    const emps = c.app.data.employees.filter((e) => !e.inactive)
    return { a: { id: emps[0].id, name: emps[0].name }, b: { id: emps[1].id, name: emps[1].name }, obj: { id: c.app.data.objects[0].id, name: c.app.data.objects[0].name }, names: emps.map((e) => e.name) }
  })
  await O.page.click('[data-action="dp-open"]')
  await O.page.waitForSelector('.modal #dp-ziel')
  check('Dialog „Dienstplan-Assistent“ offen', /Dienstplan-Assistent/.test(await O.text('.modal header')))
  await O.page.click('.modal [data-action="dp-week"][data-v="7"]')
  await O.page.click('.modal [data-action="dp-wochen"][data-v="2"]')
  // erster Montag im Dialog (am Sonntag zeigt die App schon die nächste Woche)
  const monday = await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.ui.modal.monday)
  const to = addDays(monday, 13)
  await O.page.selectOption('#dp-ziel', 'ueberstunden')
  await O.waitFor(async () => /möglichst wenig Überstunden|Überstunden/i.test(await O.text('.modal .dp-head')), 5000)
  const sub = await O.text('.modal header small')
  check('Zeitraum: 2 Wochen ab nächster Woche', /KW \d+–\d+/.test(sub), sub)

  // ------------------------------------------------ 2. Vorgaben: von Hand und mit KI
  await O.page.selectOption('#dp-emp', info.b.id)
  await O.page.selectOption('#dp-art', 'frei')
  await O.page.click('.modal [data-action="dp-add"]')
  await O.waitFor(async () => (await O.text('.modal .dp-list')).includes(info.b.name), 5000)
  check('Vorgabe von Hand in der Liste', /nicht einteilen/.test(await O.text('.modal .dp-list')))

  answer = { vorgaben: [{ art: 'nicht_objekt', person: info.a.name, objekt: info.obj.name, von: '', bis: '', stunden: 0 }, { art: 'frei', person: 'Zacharias Niemand', objekt: '', von: monday, bis: monday, stunden: 0 }], ziel: 'ueberstunden', unklar: [] }
  await O.page.fill('#dp-text', `${info.a.name.split(' ')[0]} nicht im ${info.obj.name}, Zacharias Montag frei, wenig Überstunden`)
  await O.page.click('.modal [data-action="dp-ki"]')
  await O.waitFor(async () => /an den KI-Dienst/.test(await O.text('.modal')), 5000)
  check('Hinweis vor dem ersten Senden', /an den KI-Dienst/.test(await O.text('.modal')))
  await O.page.click('.modal [data-action="kix-ok"]')
  await O.waitFor(async () => /von der KI erkannt/.test(await O.text('.modal')), 15000)
  const listText = await O.text('.modal .dp-list')
  check('KI-Vorgabe übernommen (nicht im Objekt)', listText.includes(info.a.name) && listText.includes(info.obj.name) && /\(KI\)/.test(listText), listText.slice(0, 300))
  check('Unbekannte Person: nicht übernommen', /Nicht übernommen:.*Zacharias/.test(await O.text('.modal')))
  // „Mit KI planen“: nach dem Lesen rechnet die App gleich die Vorschau (übernommen ist noch nichts)
  await O.page.waitForSelector('.modal .dp-tiles', { timeout: 30000 })
  check('Mit KI planen: Vorschau kommt von selbst', /Bewertung/.test(await O.text('.modal .dp-tiles')))
  const wire = JSON.stringify(sent[0] || {})
  const others = info.names.filter((n) => wire.includes(n))
  check('An die KI: Text und Zeitraum, keine Namensliste, strukturierte Ausgabe', wire.includes(monday) && !others.length && /json_schema/.test(wire), others.join(', '))

  // ------------------------------------------------ 3. Vorschau, Übernehmen, Rückgängig
  const before = await O.page.evaluate(async () => JSON.stringify((await import('/src/ui/context.js')).app.data.assignments))
  await O.page.click('.modal [data-action="dp-preview"]')
  await O.page.waitForSelector('.modal .dp-tiles', { timeout: 30000 })
  const tiles = await O.text('.modal .dp-tiles')
  check('Vorschau: Bewertung, Besetzt, Überstunden', /Bewertung/.test(tiles) && /Besetzt/.test(tiles) && /Überstunden/.test(tiles), tiles.slice(0, 200))
  check('Vorschau ändert noch nichts', before === (await O.page.evaluate(async () => JSON.stringify((await import('/src/ui/context.js')).app.data.assignments))))
  await O.page.click('.modal [data-action="dp-apply"]')
  await O.toastWait(/Übernommen/)
  const res = await O.page.evaluate(
    async ({ monday, second, to, a, b, obj }) => {
      const c = await import('/src/ui/context.js')
      const entries = Object.entries(c.app.data.assignments).filter(([k]) => k.slice(0, 10) >= monday && k.slice(0, 10) <= to)
      const r = c.computeRange(monday, to)
      const objOf = (k) => r.instances.find((i) => i.key === k)?.objectId
      return {
        filled: entries.filter(([, l]) => l.length).length,
        secondWeek: entries.some(([k, l]) => k.slice(0, 10) >= second && l.length),
        bFree: !entries.some(([, l]) => l.some((x) => x.employeeId === b.id && !x.locked)),
        aNotObj: !entries.some(([k, l]) => objOf(k) === obj.id && l.some((x) => x.employeeId === a.id && !x.locked)),
        log: (c.app.data.logs?.[monday] || []).at(-1)?.text || '',
      }
    },
    { monday, second: addDays(monday, 7), to, a: info.a, b: info.b, obj: info.obj },
  )
  check('Übernommen: Einsätze in beiden Wochen besetzt', res.filled > 20 && res.secondWeek, String(res.filled))
  check('Vorgaben eingehalten (frei, nicht im Objekt)', res.bFree && res.aNotObj)
  check('Protokoll in der Woche', /Dienstplan-Assistent \(Wenig Überstunden, 2 Vorgaben\)/.test(res.log), res.log)
  await O.page.click('#toast [data-action="undo"]')
  await wait(400)
  check('Rückgängig: Stand davor', before === (await O.page.evaluate(async () => JSON.stringify((await import('/src/ui/context.js')).app.data.assignments))))

  // ------------------------------------------------ 4. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(300)
  // am Handy: Menü „Mehr“ unten
  await O.page.click('.bn-more[data-action="open-more"]')
  await O.page.click('.modal [data-action="dp-open"]')
  await O.page.waitForSelector('.modal #dp-ziel')
  await O.page.click('.modal [data-action="dp-preview"]')
  await O.page.waitForSelector('.modal .dp-tiles', { timeout: 30000 })
  await wait(300)
  check(
    'Handy 390 px: Dialog ohne Querscrollen',
    await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1 && [...document.querySelectorAll('.modal .modal-body > *')].every((el) => el.scrollWidth <= el.clientWidth + 1 || el.classList.contains('table-wrap'))),
  )
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
