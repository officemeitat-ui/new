// Rundgang je Rolle im SharePoint-Betrieb (Graph-Attrappe, Beispieldaten): für jede Rolle aus DEFAULT_ROLES alle
// sichtbaren Ansichten öffnen, am PC und am Handy (390 px): keine Ausnahme, keine Fehlermeldung in der Konsole, Inhalt
// da, kein „undefined“/„NaN“/„[object Object]“, am Handy kein Querscrollen. Für Vollzugriff zusätzlich jeden Knopf
// oben in der Ansicht (section-head) einmal drücken und den Dialog wieder schließen: keine Ausnahme.
// Ergänzt alle_ansichten_app (Browser-Modus, nur Vollzugriff). Port 19918.
import { chromium, check, finish, note, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19918
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
// Knöpfe, die die Sitzung wechseln (Testbetrieb, Mandant, Abmelden) oder neu laden: nicht drücken
const SKIP = /system-test|mandant|logout|abmelden|reload|reauth|tool-reauth|sich-restore|test-leave|test-enter/
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const { DEFAULT_ROLES } = await import('../src/core/access.js')
  const roles = Object.keys(DEFAULT_ROLES)
  const members = Object.fromEntries(roles.filter((r) => r !== 'disposition').map((r) => [r, [`${r}@cleanos.at`]]))
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'], members } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))

  const tour = async (O, label, mobile) => {
    const views = await O.page.evaluate(async () => (await import('/src/ui/context.js')).visibleViews().map((v) => ({ id: v.id, label: v.label || v.id })))
    const bad = []
    for (const v of views) {
      const before = errors.length
      await O.page.evaluate(async (id) => {
        const c = await import('/src/ui/context.js')
        c.ACTIONS.view({ dataset: { view: id } })
      }, v.id)
      let t = ''
      const framed = () => O.page.evaluate(() => !!document.querySelector('main .tool-slot, main iframe'))
      await O.waitFor(async () => {
        const now = await O.text('main')
        const same = (now === t && now.length > 20 && !/wird geladen/i.test(now)) || (await framed())
        t = now
        return same
      }, 12000, 250)
      const problems = []
      if (t.length <= 20 && !(await framed())) problems.push('ohne Inhalt')
      if (/\bundefined\b|\bNaN\b|\[object Object\]/.test(t)) problems.push(`Text: ${(t.match(/.{0,40}(\bundefined\b|\bNaN\b|\[object Object\]).{0,40}/) || [''])[0]}`)
      if (errors.length > before) problems.push(`Fehler: ${errors.splice(before).join(' | ').slice(0, 300)}`)
      if (mobile) {
        const over = await O.page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
        if (over > 1) problems.push(`Querscrollen ${over} px`)
      }
      if (problems.length) bad.push(`${v.label} (${v.id}): ${problems.join('; ')}`)
    }
    check(`${label}: ${views.length} Ansichten ohne Fehler`, !bad.length, bad.join('\n        '))
    return views
  }

  // ------------------------------------------------ je Rolle (PC), dazu Handy für die Rollen vor Ort
  const handy = new Set(['objektleitung', 'objektservice', 'vorarbeiter', 'mattenfahrer', 'ableser', 'lesen'])
  for (const role of roles) {
    const email = role === 'disposition' ? 'office@cleanos.at' : `${role}@cleanos.at`
    for (const mobile of handy.has(role) ? [false, true] : [false]) {
      const O = await SP.open(browser, APP, { email, name: `Test ${role}`, errors, hash: '#home', mobile })
      await O.page.waitForFunction(() => (document.body.innerText || '').length > 50, null, { timeout: 30000 })
      await wait(400)
      await tour(O, `${DEFAULT_ROLES[role].label}${mobile ? ' (Handy)' : ''}`, mobile)
      await O.page.close()
    }
  }

  // ------------------------------------------------ Vollzugriff: jeden Knopf oben einmal drücken
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#home' })
  await O.page.waitForFunction(() => (document.body.innerText || '').length > 50, null, { timeout: 30000 })
  const views = await O.page.evaluate(async () => (await import('/src/ui/context.js')).visibleViews().map((v) => v.id))
  const bad = []
  let pressed = 0
  O.page.on('dialog', (d) => d.dismiss().catch(() => {}))
  for (const id of views) {
    await O.page.evaluate(async (v) => (await import('/src/ui/context.js')).ACTIONS.view({ dataset: { view: v } }), id)
    await wait(600)
    const buttons = await O.page.$$eval('main .section-head .actions button[data-action]', (bs) => bs.map((b, i) => ({ i, action: b.dataset.action, text: (b.innerText || b.getAttribute('aria-label') || '').trim().slice(0, 40) })))
    for (const b of buttons) {
      if (SKIP.test(b.action)) continue
      const before = errors.length
      const url = O.page.url()
      await O.page.evaluate(async (v) => (await import('/src/ui/context.js')).ACTIONS.view({ dataset: { view: v } }), id)
      await wait(150)
      const el = (await O.page.$$('main .section-head .actions button[data-action]'))[b.i]
      if (!el) continue
      await el.click({ timeout: 3000 }).catch(() => {})
      pressed++
      await wait(500)
      if (errors.length > before) bad.push(`${id} → „${b.text}“ (${b.action}): ${errors.splice(before).join(' | ').slice(0, 300)}`)
      if (O.page.url() !== url) await O.page.goto(url).catch(() => {})
      await O.closeModals().catch(() => {})
      await O.page.keyboard.press('Escape').catch(() => {})
    }
  }
  note(`${pressed} Knöpfe in ${views.length} Ansichten gedrückt`)
  check('Vollzugriff: Knöpfe oben in allen Ansichten ohne Fehler', !bad.length, bad.join('\n        '))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
