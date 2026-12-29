// Automatisierungen (Cleo KI → Automatisierungen, core/automationen.js) im SharePoint-Betrieb (Graph-Attrappe) mit den
// Demo-Daten (überfällige Rechnungen, Krankenstand):
//  1. Ansicht ohne Regel: Vorlagen; „Neue Regel“ ohne Namen → Hinweis.
//  2. Vorlage „Zahlungserinnerung vorbereiten“ (mit Freigabe) speichern → Fälle warten auf Freigabe; „Freigeben“ legt eine
//     Aufgabe an (aufgaben/aufgaben.json), „Verwerfen“ einen anderen Fall; beides in assistenz/entscheidungen.json vermerkt.
//  3. Regel „Ersatz für Krankmeldung“ (Hinweis ohne Freigabe) → Hinweis in „Zu erledigen“, „Erledigt“ blendet ihn aus.
//  4. Regel ohne Freigabe mit Aufgabe → Aufgabe von selbst angelegt, beim nächsten Lauf nicht doppelt.
//  5. Handy 390 px ohne Querscrollen.
// Port 19891.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19891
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
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#automationen' })
  const auto = () => SP.json('assistenz/entscheidungen.json')?.automations || { rules: [], log: [] }
  const tasks = () => SP.json('aufgaben/aufgaben.json')?.items || []

  // ------------------------------------------------ 1. Leer
  await O.page.waitForSelector('main .aut-templates', { timeout: 30000 })
  check('Ohne Regel: Vorlagen', /Noch keine Regel/.test(await O.text('main')) && /Zahlungserinnerung vorbereiten/.test(await O.text('main .aut-templates')))
  const kiPart = await O.state(async () => {
    const c = await import('/src/ui/context.js')
    return c.navSections().flatMap((s) => s.parts || []).find((p) => p.views.some((v) => v.id === 'automationen'))?.label || ''
  })
  check('Menü: unter Cleo KI', kiPart === 'Cleo KI' && (await O.page.evaluate(() => !!document.querySelector('.sidebar .sb-sub [data-view="automationen"]'))), kiPart)
  await O.page.click('main .section-head [data-action="aut-edit"]')
  await O.page.waitForSelector('.modal #aut-name')
  await O.page.click('.modal [data-action="aut-save"]')
  check('Ohne Namen: Hinweis', !!(await O.toastWait(/Namen/)))
  await O.closeModals()

  // ------------------------------------------------ 2. Vorlage mit Freigabe
  await O.page.click('main .aut-templates button:has-text("Zahlungserinnerung vorbereiten")')
  await O.page.waitForSelector('.modal #aut-name')
  check('Vorlage: Satz der Regel', /Wenn Rechnung überfällig \(seit mindestens 14 Tagen\), dann Aufgabe anlegen – nach Freigabe/.test(await O.text('.modal #aut-sentence')), await O.text('.modal #aut-sentence'))
  await O.page.fill('#aut-param', '1')
  await O.page.click('.modal [data-action="aut-save"]')
  check('Gespeichert', !!(await O.toastWait(/Regel „Zahlungserinnerung vorbereiten“ gespeichert/)))
  const r1 = await O.waitFor(() => auto().rules.find((r) => r.name === 'Zahlungserinnerung vorbereiten'), 15000)
  check('In assistenz/entscheidungen.json: Regel mit Freigabe', !!r1 && r1.approval === true && r1.then === 'aufgabe' && r1.param === 1, JSON.stringify(r1))
  await O.waitFor(async () => /Wartet auf Freigabe/.test(await O.text('main')), 10000)
  const cases = await O.page.$$('main .aut-cases [data-action="aut-approve"]')
  check('Fälle warten auf Freigabe', cases.length >= 1, String(cases.length))
  const n0 = tasks().length
  const firstId = await cases[0].getAttribute('data-id')
  await cases[0].click()
  check('Freigegeben: Aufgabe angelegt (Hinweis)', !!(await O.toastWait(/Freigegeben: Aufgabe/)))
  const t1 = await O.waitFor(() => tasks().length === n0 + 1 && tasks().find((t) => /überfällig/.test(t.title)), 15000)
  check('Aufgabe in aufgaben.json', !!t1 && /Automatisierung „Zahlungserinnerung vorbereiten“/.test(t1.note), JSON.stringify(t1).slice(0, 300))
  const logged = await O.waitFor(() => auto().log.find((e) => e.id === firstId && e.state === 'angelegt'), 15000)
  check('Vermerk „angelegt“', !!logged)
  if (cases.length > 1) {
    const second = await O.page.$('main .aut-cases [data-action="aut-reject"]')
    const id2 = await second.getAttribute('data-id')
    await second.click()
    check('Verworfen (Hinweis)', !!(await O.toastWait(/Verworfen/)))
    check('Vermerk „verworfen“', !!(await O.waitFor(() => auto().log.find((e) => e.id === id2 && e.state === 'verworfen'), 15000)))
  }

  // ------------------------------------------------ 3. Hinweis ohne Freigabe
  // aktueller Krankenstand (die Demo-Daten haben nur vergangene)
  await O.page.evaluate(async (d) => {
    const c = await import('/src/ui/context.js')
    const emp = c.app.data.employees.find((e) => !e.exitDate)
    c.app.data.absences.push({ id: 'abs-test-krank', employeeId: emp.id, type: 'Krankenstand', from: d, to: d })
    c.persist()
  }, today)
  await O.page.click('main .aut-templates button:has-text("Ersatz für Krankmeldung")')
  await O.page.waitForSelector('.modal #aut-name')
  await O.page.fill('#aut-param', '30')
  await O.page.click('.modal [data-action="aut-save"]')
  await O.toastWait(/gespeichert/)
  const hint = await O.waitFor(async () => /Hinweise \(\d+\)/.test(await O.text('main')) && /krank/.test(await O.text('main')), 10000)
  check('Hinweis: Krankmeldung', !!hint, (await O.text('main')).slice(0, 500))
  const todo = await O.page.evaluate(async () => {
    const t = await import('/src/ui/modals/todo.js')
    const c = await import('/src/core/dates.js')
    const src = t.SOURCES.find((s) => s.id === 'automationen')
    return src ? src.compute(c.todayISO()).map((x) => x.item.title) : null
  })
  check('„Zu erledigen“: Freigaben und Hinweis', Array.isArray(todo) && todo.some((x) => /krank/.test(x)), JSON.stringify(todo))
  const doneBtn = await O.page.$('main .aut-cases [data-action="aut-done"]')
  if (doneBtn) {
    const id3 = await doneBtn.getAttribute('data-id')
    await doneBtn.click()
    check('Erledigt: vermerkt', !!(await O.waitFor(() => auto().log.find((e) => e.id === id3 && e.state === 'erledigt'), 15000)))
  }

  // ------------------------------------------------ 4. Aufgabe ohne Freigabe (einmal)
  await O.page.click('main .section-head [data-action="aut-edit"]')
  await O.page.waitForSelector('.modal #aut-name')
  await O.page.fill('#aut-name', 'Rechnungen sofort nachfassen')
  await O.page.selectOption('#aut-trigger', 'rechnung_ueberfaellig')
  await wait(200)
  await O.page.fill('#aut-param', '1')
  await O.page.selectOption('#aut-then', 'aufgabe')
  await wait(200)
  await O.page.click('.modal [data-action="aut-save"]')
  await O.toastWait(/gespeichert/)
  const before = tasks().length
  await O.page.evaluate(async () => {
    const v = await import('/src/ui/views/automationen.js')
    v.runAutomations()
    v.runAutomations()
    const c = await import('/src/ui/context.js')
    await c.app.service.flush()
  })
  const after = await O.waitFor(() => tasks().filter((t) => /Rechnungen sofort nachfassen/.test(t.note)).length || 0, 15000)
  check('Ohne Freigabe: Aufgaben von selbst, nicht doppelt', after >= 1 && tasks().length === before + after, `${before} → ${tasks().length} (${after})`)

  // ------------------------------------------------ 5. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
