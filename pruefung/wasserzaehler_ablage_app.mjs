// Wasserzähler-Ablesung (ab 1.16) eigenständig (wie wasserzaehler.cleanos.at), mit nachgebildeter Microsoft-Anmeldung und
// SharePoint (Graph). Erfundene Daten.
//  1. Liste mit Eingaben, die seit 20 Minuten nicht in SharePoint liegen, Schreiben verweigert (403 Access denied):
//     Leiste rot „Seit … nicht in SharePoint … keine Schreibrechte … Büro anrufen“; Gerätemeldung in
//     Stammdaten/Geraete/<Gerät>.json mit Fassung (1.17), wartender Liste und Fehler 403.
//  2. Schreiben wieder erlaubt, App verlassen (Handy gesperrt): sofort hochgeladen, Leiste „Alles in SharePoint“,
//     „wartet seit“ gelöscht, neue Gerätemeldung ohne Wartendes.
//  3. Revier-Ordner vorhanden, Liste ohne Revier: Leiste rot „Nur auf diesem Handy“ mit Knopf „Revier wählen“.
// Port 19919.
import { chromium, check, finish, startServer, wait } from './ablauf-lib.mjs'

const APP = 19919
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const BASIS = 'Wasserzähler - Ablesung'
const JAHR = new Date().getFullYear()
const liste = (jahr = JAHR) => ({ id: `L-musterort-${jahr}`, art: 'wasserablesung', schema: 1, version: '1.15', ort: 'Musterort', auftragsnummer: '', jahr: String(jahr), verteiler: '', stellen: [{ id: 'S-1', objektNr: '900001', anschrift: 'Musterweg 1', zaehlerNr: 'X1000' }], runden: { Q1: { datum: '', ableser: '', bemerkung: '', status: 'offen', werte: {} }, Q2: { datum: '', ableser: '', bemerkung: '', status: 'offen', werte: {} }, Q3: { datum: '', ableser: '', bemerkung: '', status: 'offen', werte: {} }, Q4: { datum: `${jahr}-12-10`, ableser: 'Test', bemerkung: '', status: 'offen', werte: { 'S-1': { stand: '123', grund: '', bem: '', fotos: [], tausch: null, zeit: `${jahr}-12-10T08:00:00.000Z` } } } }, aktiv: 'Q4', geaendert: new Date().toISOString() })

async function open({ deny, revier, jahr }) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })
  const state = { deny, puts: [] }
  await ctx.route(/login\.microsoftonline\.com\/.*\/token/, (r) => r.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ access_token: 'AT', refresh_token: 'RT', expires_in: 3600, token_type: 'Bearer' }) }))
  await ctx.route(/graph\.microsoft\.com\/v1\.0\//, async (route) => {
    const req = route.request()
    const url = decodeURIComponent(req.url())
    const ok = (b, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(b) })
    const p = url.replace(/^https:\/\/graph\.microsoft\.com\/v1\.0/, '')
    if (p === '/me') return ok({ displayName: 'Test Ableser', userPrincipalName: 'ableser@example.test' })
    if (/^\/sites\/[^/]+$/.test(p)) return ok({ id: 'site1' })
    if (p === '/sites/site1/drives') return ok({ value: [{ id: 'drive1', name: 'Cleanos_Daten', webUrl: 'https://cleanconcept1.sharepoint.com/Cleanos_Daten' }] })
    if (req.method() === 'PUT' && /:\/content/.test(p)) {
      const path = p.match(/root:\/(.+?):\/content/)?.[1] || ''
      state.puts.push({ path, body: JSON.parse(req.postData() || 'null') })
      if (state.deny && /Ablesung_/.test(path)) return ok({ error: { code: 'accessDenied', message: 'Access denied' } }, 403)
      return ok({ id: `f${state.puts.length}`, cTag: `"c${state.puts.length}"`, eTag: `"e${state.puts.length}"` })
    }
    if (req.method() === 'POST') return ok({ id: 'neu', folder: {} }, 201)
    if (/:\/children/.test(p)) {
      const path = p.match(/root:\/(.+?):\/children/)?.[1] || ''
      if (revier && path === BASIS) return ok({ value: [{ id: 'rv1', name: 'Revier Nord', folder: { childCount: 0 } }] })
      return ok({ value: [] })
    }
    if (/\/items\/[^/]+\/children/.test(p)) return ok({ value: [] })
    if (/root:\/.+\.json$/.test(p)) return ok({ error: { code: 'itemNotFound', message: 'nicht gefunden' } }, 404)
    if (/root:\//.test(p)) return ok({ id: 'ordner', name: p.split('/').pop(), folder: {} })
    return ok({ value: [] })
  })
  await ctx.addInitScript(([l, seit]) => {
    if (sessionStorage.getItem('vorbereitet')) return
    sessionStorage.setItem('vorbereitet', '1')
    localStorage.setItem('cleanos.wasser.graph.tok', JSON.stringify({ refresh: 'R0' }))
    localStorage.setItem('cleanos.wasserablesung.v1', JSON.stringify({ listen: [l], version: '1.15' }))
    if (seit) localStorage.setItem('cleanos.wasser.wartetseit', seit)
  }, [liste(jahr), revier ? '' : new Date(Date.now() - 20 * 60000).toISOString()])
  const page = await ctx.newPage()
  page.on('pageerror', (e) => errors.push(`Ausnahme: ${e.message}`))
  page.on('dialog', (d) => d.dismiss().catch(() => {}))
  await page.goto(`http://localhost:${APP}/werkzeuge/wasserzaehler/index.html`)
  return { ctx, page, state }
}
const ablage = (page) => page.$eval('#ablage', (e) => (e.innerText || '').replace(/\s+/g, ' ').trim()).catch(() => '')
const until = async (fn, ms) => {
  const end = Date.now() + ms
  while (Date.now() < end) {
    if (await fn()) return true
    await wait(300)
  }
  return false
}

try {
  // ------------------------------------------------ 1. Schreiben verweigert
  const A = await open({ deny: true })
  const rot = await until(async () => /Seit .* nicht in SharePoint.*keine Schreibrechte/.test(await ablage(A.page)), 45000)
  const t1 = await ablage(A.page)
  check('Leiste rot: seit wann, was, Grund „keine Schreibrechte … Büro anrufen“', rot && /keine Schreibrechte in SharePoint \(Access denied\)\. Bitte das Büro anrufen/.test(t1) && (await A.page.$eval('#ablage', (e) => e.className)).includes('rot'), t1)
  const meldung = await until(async () => A.state.puts.some((x) => /Stammdaten\/Geraete\/G-.*\.json$/.test(x.path) && x.body?.fehlerStatus === 403), 30000)
  const g1 = A.state.puts.filter((x) => /Stammdaten\/Geraete\//.test(x.path)).at(-1)?.body || {}
  check('Gerätemeldung in SharePoint: Fassung 1.17, 1 Liste wartet, Fehler 403, wer', meldung && g1.art === 'wasserzaehler-geraet' && g1.version === '1.17' && g1.wartet?.listen === 1 && g1.fehlerStatus === 403 && g1.wer === 'Test Ableser' && !!g1.seit, JSON.stringify(g1))

  // ------------------------------------------------ 2. erlaubt, App verlassen → sofort hoch
  A.state.deny = false
  const vorher = A.state.puts.length
  await A.page.evaluate(() => {
    Object.defineProperty(document, 'visibilityState', { value: 'hidden', configurable: true })
    document.dispatchEvent(new Event('visibilitychange'))
  })
  const hoch = await until(async () => A.state.puts.slice(vorher).some((x) => x.path.endsWith(`Ablesung_Musterort_${JAHR}.json`)), 15000)
  check('App verlassen: Liste sofort hochgeladen', hoch, JSON.stringify(A.state.puts.slice(vorher).map((x) => x.path)))
  await A.page.evaluate(() => {
    Object.defineProperty(document, 'visibilityState', { value: 'visible', configurable: true })
  })
  const gruen = await until(async () => /Alles in SharePoint/.test(await ablage(A.page)), 15000)
  check('Leiste: „Alles in SharePoint“, „wartet seit“ gelöscht', gruen && (await A.page.evaluate(() => !localStorage.getItem('cleanos.wasser.wartetseit'))), await ablage(A.page))
  const neu = await until(async () => A.state.puts.slice(vorher).some((x) => /Stammdaten\/Geraete\//.test(x.path) && x.body?.wartet?.listen === 0), 20000)
  check('neue Gerätemeldung: nichts wartet, kein Fehler', neu && A.state.puts.filter((x) => /Stammdaten\/Geraete\//.test(x.path)).at(-1).body.fehler === '')
  await A.ctx.close()

  // ------------------------------------------------ 3. Revier fehlt
  const B = await open({ deny: false, revier: true })
  const rv = await until(async () => /Nur auf diesem Handy/.test(await ablage(B.page)), 30000)
  check('Revier fehlt: Leiste rot „Nur auf diesem Handy“ mit Knopf „Revier wählen“', rv && !!(await B.page.$('#abRevier')) && (await B.page.$eval('#ablage', (e) => e.className)).includes('rot'), await ablage(B.page))
  check('ohne Revier nichts in SharePoint geschrieben', !B.state.puts.some((x) => /Ablesung_/.test(x.path)))
  // 1.17: neue, leere Liste – nicht gespeichert, nicht rot; die andere Liste ohne Revier wird als Grund genannt
  B.page.removeAllListeners('dialog')
  B.page.on('dialog', (d) => d.accept().catch(() => {}))
  await B.page.click('#btnNeu')
  const leer = await until(async () => /Neue Liste – noch nichts erfasst|fehlt das Revier/.test(await ablage(B.page)), 10000)
  const t3 = await ablage(B.page)
  check('neue leere Liste: nicht rot, Grund „bei 1 Liste fehlt das Revier“', leer && /bei 1 Liste fehlt das Revier/.test(t3) && !(await B.page.$eval('#ablage', (e) => e.className)).includes('rot'), t3)
  await wait(1500)
  check('neue leere Liste nicht im Speicher abgelegt', await B.page.evaluate(() => JSON.parse(localStorage.getItem('cleanos.wasserablesung.v1')).listen.length === 1))
  await B.ctx.close()

  // ------------------------------------------------ 4. Jahreswechsel: Vorjahr bleibt, neues Jahr beginnt mit dem letzten Stand
  const C = await open({ deny: false, jahr: JAHR - 1 })
  const listen = () => C.page.evaluate(() => JSON.parse(localStorage.getItem('cleanos.wasserablesung.v1')).listen)
  await until(async () => (await listen()).length === 2, 15000)
  const alt = (await listen()).find((l) => l.jahr === String(JAHR - 1))
  const frisch = (await listen()).find((l) => l.jahr === String(JAHR))
  check('Jahreswechsel: Ablesung des Vorjahres unverändert', alt?.runden.Q4.werte['S-1']?.stand === '123' && alt.runden.Q4.datum === `${JAHR - 1}-12-10`, JSON.stringify(alt?.runden?.Q4))
  check('Jahreswechsel: neues Jahr mit Anfangsstand aus Q4, ohne Ablesungen', frisch?.stellen[0]?.startstand === '123' && frisch.stellen[0].startQuelle === `Q4 ${JAHR - 1}` && Object.values(frisch.runden).every((r) => !Object.keys(r.werte).length), JSON.stringify(frisch?.stellen))
  const altHoch = await until(async () => C.state.puts.some((x) => x.path.endsWith(`Ablesung_Musterort_${JAHR - 1}.json`)), 45000)
  check('Jahreswechsel: Vorjahr mit Stand in SharePoint', altHoch && C.state.puts.filter((x) => x.path.endsWith(`Ablesung_Musterort_${JAHR - 1}.json`)).every((x) => JSON.stringify(x.body).includes('"stand":"123"')), JSON.stringify(C.state.puts.map((x) => x.path)))
  await C.ctx.close()
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
