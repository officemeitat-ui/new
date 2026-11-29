// Schulungsakademie (Personal → Akademie, core/akademie.js) im SharePoint-Betrieb (Graph-Attrappe) mit den Demo-Daten, als
// Vollzugriff:
//  1. Kurs anlegen ohne Namen → Hinweis; „Glasreinigung Grundkurs“ mit Qualifikation → in unterweisungen.json (types[].academy).
//  2. „Inhalt & Fragen“ öffnet den Editor der Unterweisung am Handy.
//  3. Eintrag „bestanden“ für eine Person (wie vom Handy) → Teilnehmende: bestanden, Zertifikat als PDF.
//  4. Qualifikationen: Vorschlag „Glasreinigung“ eintragen → Stammdaten (employees[].skills).
//  5. Lernpfad anlegen mit Kurs und Person → Fortschritt 100 %. Handy 390 px ohne Querscrollen.
// Port 19897.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19897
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
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#akademie' })
  const unt = () => SP.json('unterweisungen/unterweisungen.json') || {}

  // ------------------------------------------------ 1. Kurs
  await O.page.waitForSelector('main .tabs', { timeout: 30000 })
  check('Ohne Kurs: Hinweis', /Noch kein Kurs/.test(await O.text('main')))
  await O.page.click('main [data-action="aka-course"]')
  await O.page.waitForSelector('.modal #aka-name')
  await O.page.click('.modal [data-action="aka-course-save"]')
  check('Ohne Namen: Hinweis', !!(await O.toastWait(/Namen/)))
  await O.page.fill('#aka-name', 'Glasreinigung Grundkurs')
  await O.page.fill('#aka-cat', 'Glas')
  await O.page.fill('#aka-min', '45')
  await O.page.fill('#aka-months', '24')
  await O.page.fill('#aka-skill', 'Glasreinigung')
  await O.page.click('.modal [data-action="aka-course-save"]')
  check('Kurs gespeichert', !!(await O.toastWait(/Kurs „Glasreinigung Grundkurs“ gespeichert/)))
  const k = await O.waitFor(() => (unt().types || []).find((t) => t.name === 'Glasreinigung Grundkurs'), 15000)
  check('In unterweisungen.json: Akademie, Qualifikation, 24 Monate', !!k && k.academy?.on && k.academy.skill === 'Glasreinigung' && k.months === 24 && (unt().types || []).length > 1, JSON.stringify(k))

  // ------------------------------------------------ 2. Inhalt & Fragen
  await O.page.click(`main [data-action="aka-content"][data-type="${k.id}"]`)
  check('Editor der Unterweisung am Handy', !!(await O.waitFor(async () => (await O.page.evaluate(async () => (await import('/src/ui/context.js')).app.ui.modal?.type)) === 'tr-online-edit', 15000)))
  await O.closeModals()

  // ------------------------------------------------ 3. Bestanden, Zertifikat
  const emp = await O.page.evaluate(async (typeId) => {
    const c = await import('/src/ui/context.js')
    const e = c.app.data.employees.find((x) => !x.exitDate && !(x.skills || []).includes('Glasreinigung'))
    c.app.data.unterweisungen.records.push({ id: 'rec-test-1', empId: e.id, typeId, date: new Date().toISOString().slice(0, 10), source: 'handy', online: { score: 9, total: 10 } })
    c.persist()
    c.renderNow()
    return { id: e.id, name: e.name }
  }, k.id)
  await O.page.click(`main [data-action="aka-open"][data-id="${k.id}"]`)
  await O.waitFor(async () => new RegExp(emp.name).test(await O.text('main .aka-course')), 10000)
  check('Teilnehmende: bestanden', /bestanden/.test(await O.text('main .aka-course')) && /100 %/.test(await O.text('main .aka-course .aka-pct')), await O.text('main .aka-course'))
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click(`main [data-action="aka-cert"][data-emp="${emp.id}"]`)])
  check('Zertifikat als PDF', /^Zertifikat_.*Glasreinigung-Grundkurs\.pdf$/.test(dl.suggestedFilename()), dl.suggestedFilename())

  // ------------------------------------------------ 4. Qualifikation
  await O.page.click('main [data-action="aka-tab"][data-tab="qualifikationen"]')
  await O.page.waitForSelector(`main [data-action="aka-skill"][data-emp="${emp.id}"]`)
  await O.page.click(`main [data-action="aka-skill"][data-emp="${emp.id}"]`)
  check('Qualifikation eingetragen (Hinweis)', !!(await O.toastWait(/Qualifikation „Glasreinigung“ bei/)))
  check('In stammdaten.json', !!(await O.waitFor(() => (SP.json('daten/stammdaten.json')?.employees || []).find((e) => e.id === emp.id)?.skills?.includes('Glasreinigung'), 15000)))

  // ------------------------------------------------ 5. Lernpfad
  await O.page.click('main [data-action="aka-tab"][data-tab="pfade"]')
  await O.page.click('main [data-action="aka-path"]')
  await O.page.waitForSelector('.modal #aka-p-name')
  await O.page.fill('#aka-p-name', 'Einarbeitung Glas')
  await O.page.check(`.modal input[name="aka-p-type"][value="${k.id}"]`)
  await O.page.check(`.modal input[name="aka-p-emp"][value="${emp.id}"]`)
  await O.page.click('.modal [data-action="aka-path-save"]')
  check('Lernpfad gespeichert', !!(await O.toastWait(/Lernpfad „Einarbeitung Glas“ gespeichert/)))
  check('Fortschritt 1/1, fertig', /1\/1 · fertig/.test(await O.text('main .aka-path')), await O.text('main .aka-path'))
  check('In unterweisungen.json: settings.academy.paths', !!(await O.waitFor(() => unt().settings?.academy?.paths?.[0]?.members?.includes(emp.id), 15000)))
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(400)
  check('Handy 390 px: ohne Querscrollen', await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
