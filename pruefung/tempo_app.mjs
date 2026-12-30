// Tempo-Umbauten: Anleitung und Vertretungen zeichnen nur, was zu sehen ist – Sprung zum Thema, Drucken und „Alle
// anzeigen“ müssen trotzdem alles zeigen; Tabellen am Handy beschriftet; Schrift von Google nur im Schema „Standard“.
// Demo-Daten und SharePoint-Betrieb (Graph-Attrappe). Port 19931.
import { chromium, check, finish, mondayOf, openApp, sharepoint, startServer, todayVienna, wait } from './ablauf-lib.mjs'

const APP = 19931
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
try {
  const O = await openApp(browser, APP, { errors, hash: '#anleitung' })
  const { page } = O
  const fonts = []
  page.on('request', (r) => /fonts\.(googleapis|gstatic)\.com/.test(r.url()) && fonts.push(r.url()))

  // ------------------------------------------------ 1. Anleitung
  await page.waitForSelector('.guide-topic')
  const topics = await page.locator('.guide-topic').count()
  check('Anleitung: alle Themen da', topics > 50, String(topics))
  const id = await page.evaluate(() => [...document.querySelectorAll('.guide-topic[id]')].at(-3).id)
  // Knopf gleich wieder entfernen: ein fremdes Element in der Ansicht ließe beim nächsten Zeichnen alles neu aufbauen
  await page.evaluate((x) => {
    const a = document.createElement('button')
    a.dataset.action = 'guide-jump'
    a.dataset.id = x.replace(/^hilfe-/, '')
    document.querySelector('main').append(a)
    a.click()
    a.remove()
  }, id)
  await wait(1500)
  const top = await page.evaluate((x) => Math.round(document.getElementById(x).getBoundingClientRect().top), id)
  check('Sprung zu einem Thema weit unten landet dort', Math.abs(top - 80) <= 2, `${id} bei ${top} px`)
  await page.emulateMedia({ media: 'print' })
  const hidden = await page.evaluate(() => [...document.querySelectorAll('.guide-topic')].filter((el) => getComputedStyle(el).contentVisibility !== 'visible').length)
  check('Drucken: jedes Thema wird gezeichnet', hidden === 0, String(hidden))
  await page.emulateMedia({ media: 'screen' })

  // ------------------------------------------------ 2. Vertretungen (SharePoint-Betrieb ohne gespeicherte Pläne: fast alles offen)
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(todayVienna())), []))
  const V = await SP.open(browser, APP, { errors, hash: '#coverage' })
  await V.page.waitForSelector('.cover-more')
  const rows = () => V.page.locator('.cover-block').last().locator('tbody tr').count()
  const total = Number(/von (\d+)/.exec(await V.page.locator('.cover-more').innerText())[1])
  check('Vertretungen: zuerst 40 Zeilen, die Gesamtzahl steht dabei', (await rows()) === 40 && total > 40, `${await rows()} von ${total}`)
  await V.page.locator('[data-action="cover-more"]').click()
  await wait(400)
  check('„Alle anzeigen“ holt den Rest', (await rows()) === total && (await V.page.locator('.cover-more').count()) === 0, `${await rows()} von ${total}`)

  // ------------------------------------------------ 3. Schrift
  check('Marken-Schema: nichts von Google geladen', fonts.length === 0 && (await page.locator('link[href*="fonts.g"]').count()) === 0, fonts.join(' '))
  await O.state(async () => {
    const t = await import('/src/ui/theme.js')
    const { app } = await import('/src/ui/context.js')
    t.applyTheme({ ...app.ui, skin: 'standard' }, { ...app.config.brand, builtinThemes: true })
  })
  check('Schema „Standard“: Schrift wird geholt', (await page.locator('link[data-webfont]').count()) === 1)

  // ------------------------------------------------ 4. Tabellen am Handy
  const H = await openApp(browser, APP, { errors, mobile: true, viewport: { width: 390, height: 844 }, hash: '#coverage' })
  await H.page.waitForSelector('table.data tbody td')
  const labels = await H.page.evaluate(() => ({ ohne: [...document.querySelectorAll('table.data:not([data-labelled])')].length, erste: document.querySelector('table.data tbody td').getAttribute('data-label'), breit: document.documentElement.scrollWidth }))
  check('Handy: Zeilen beschriftet, nichts läuft über', labels.ohne === 0 && labels.erste === 'Tag' && labels.breit <= 390, JSON.stringify(labels))
} catch (err) {
  check('Ablauf ohne Abbruch', false, err.stack)
}
await finish(browser, [server], errors)
