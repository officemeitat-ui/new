// Subunternehmer in der Planung (core/subunternehmer.js plannedExternals, core/plan.js) im SharePoint-Betrieb (Graph-Attrappe):
//  1. Firma anlegen, Einsatz mit Objekt und einer Leistung der Planung ab heute → gespeichert mit taskIds.
//  2. Wochenübersicht: Zeile „Subunternehmer“ mit dem Einsatz, Einsatz nicht mehr offen, Dialog „vergeben an …“.
//  3. Firma sperren → Leistung wieder bei uns (Zeile weg).
//  4. Handy 390 px ohne Querscrollen.
// Port 19912.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna, addDays } from './ablauf-lib.mjs'

const APP = 19912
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
  // eine Leistung, die in dieser Woche an einem Tag ab heute vorkommt, ohne Einteilung
  const { taskOccursOn } = await import('../src/core/recurrence.js')
  const days = [0, 1, 2, 3, 4, 5, 6].map((n) => addDays(monday, n)).filter((d) => d >= today)
  const task = data.tasks.find((t) => days.some((d) => taskOccursOn(t, d)))
  const day = days.find((d) => taskOccursOn(task, d))
  for (const k of Object.keys(data.assignments)) if (k.endsWith(`|${task.id}`)) delete data.assignments[k]
  const obj = data.objects.find((o) => o.id === task.objectId)
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#subunternehmer' })
  await O.page.waitForSelector('main .section-head', { timeout: 30000 })
  const openBefore = await O.page.evaluate(async (key) => {
    const c = await import('/src/ui/context.js')
    const r = c.compute(c.app.ui.monday)
    const i = r.instances.find((x) => x.key === key)
    return i ? i.staff - r.state.count(key) : -1
  }, `${day}|${task.id}`)
  check('vorher: Einsatz offen', openBefore > 0, String(openBefore))

  // ------------------------------------------------ 1. Firma mit Leistung der Planung
  await O.page.click('main .section-head [data-action="sub-open"]')
  await O.page.waitForSelector('.modal #sub-name')
  await O.page.fill('#sub-name', 'Glasreinigung Beispiel GmbH')
  await O.page.selectOption('#sub-a-obj', obj.id)
  await O.page.waitForSelector(`.modal input[name="sub-a-task"][value="${task.id}"]`, { timeout: 10000 })
  await O.page.fill('#sub-a-scope', task.label || 'Leistung')
  await O.page.fill('#sub-a-from', today)
  await O.page.check(`.modal input[name="sub-a-task"][value="${task.id}"]`)
  await O.page.click('.modal [data-action="sub-asg-add"]')
  await O.waitFor(async () => /in der Planung/.test(await O.text('.modal')), 5000)
  check('Einsatz mit „in der Planung“', /in der Planung/.test(await O.text('.modal')))
  await O.page.click('.modal [data-action="sub-save"]')
  await O.toastWait(/gespeichert/)
  await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.service.flush())
  await O.waitFor(() => (SP.json('subunternehmer/subunternehmer.json')?.companies || []).some((c) => c.assignments?.[0]?.taskIds?.includes(task.id)), 15000)
  check('gespeichert mit taskIds', SP.json('subunternehmer/subunternehmer.json').companies[0].assignments[0].taskIds[0] === task.id)

  // ------------------------------------------------ 2. Wochenübersicht
  await O.view('week')
  await O.page.waitForSelector('.extern-row', { timeout: 15000 })
  const row = await O.text('.extern-row')
  check('Zeile „Subunternehmer“ mit der Firma', /Subunternehmer/.test(row) && /Glasreinigung Beispiel GmbH/.test(row), row.slice(0, 200))
  const after = await O.page.evaluate(async (key) => {
    const c = await import('/src/ui/context.js')
    const r = c.compute(c.app.ui.monday)
    const i = r.instances.find((x) => x.key === key)
    return { staff: i.staff, ext: i.external?.name, open: r.validation.issues.some((x) => x.code === 'OPEN' && x.keys.includes(key)) }
  }, `${day}|${task.id}`)
  check('Einsatz nicht offen, vergeben', after.staff === 0 && after.ext === 'Glasreinigung Beispiel GmbH' && !after.open, JSON.stringify(after))
  await O.page.click('.extern-row [data-action="open-shift"]')
  await O.page.waitForSelector('.modal', { timeout: 10000 })
  check('Dialog: „vergeben an …“', /vergeben an Glasreinigung Beispiel GmbH/.test(await O.text('.modal')))
  await O.closeModals()

  // ------------------------------------------------ 3. gesperrt → wieder bei uns
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.data.subunternehmer.companies[0].status = 'gesperrt'
    c.persist()
  })
  await O.view('week')
  await wait(500)
  check('Firma gesperrt: Zeile weg, Einsatz wieder offen', !(await O.page.$('.extern-row')) && (await O.page.evaluate(async (key) => {
    const c = await import('/src/ui/context.js')
    return c.compute(c.app.ui.monday).instances.find((x) => x.key === key).staff > 0
  }, `${day}|${task.id}`)))
  await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    c.app.data.subunternehmer.companies[0].status = 'aktiv'
    c.persist()
    await c.app.service.flush()
  })

  // ------------------------------------------------ 4. Handy
  const M = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#week', mobile: true })
  await M.page.waitForFunction(() => (document.body.innerText || '').length > 200, null, { timeout: 30000 })
  await M.page.evaluate(async (d) => {
    const c = await import('/src/ui/context.js')
    c.app.ui.mDay = d
  }, day)
  const over = await M.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
