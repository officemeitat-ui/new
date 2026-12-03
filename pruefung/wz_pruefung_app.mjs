// Wasserzähler prüfen (ui/views/wz-pruefung.js) gegen eine nachgebildete Ablage in SharePoint (Graph-Attrappe plus
// eigene Antworten für „Wasserzähler - Ablesung“: Ordner, Listen, Versionsverlauf, Speichern mit If-Match). Erfundene Daten.
//  1. „Prüfen“: Musterort 2026 hat jetzt nur Q1, früher (Fassung 2) Q1–Q3 → „früher mehr da“; doppelte Liste erkannt.
//  2. „Fehlende zurückholen“ (zweimal, Bestätigung) → PUT mit If-Match; Stände ergänzt, vorhandener (korrigierter) Stand
//     unverändert, Vermerk „wiederhergestellt“; danach keine Lücke mehr.
//  3. Liste ohne Lücke (2025): kein Knopf. Ordner „Fotos“ wird nicht gelesen.
//  4. Handy 390 px ohne Querscrollen.
// Port 19917.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19917
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const W = (stand, zeit = '2026-03-31T10:00:00.000Z') => ({ stand: String(stand), grund: '', bem: '', zeit, fotos: [] })
const stellen = [1, 2, 3, 4].map((i) => ({ id: `S-muster-${i}`, objektNr: `90000${i}`, anschrift: `Musterweg ${i}`, zaehlerNr: `X${i}000` }))
const liste = (id, jahr, runden, geaendert) => ({ id, art: 'wasserablesung', schema: 1, ort: 'Musterort', jahr, stellen, runden, geaendert })
const voll = liste('L-musterort-2026', '2026', { Q1: { datum: '2026-03-31', ableser: 'Test A', werte: Object.fromEntries(stellen.map((s, i) => [s.id, W(100 + i)])) }, Q2: { datum: '2026-06-30', ableser: 'Test A', werte: Object.fromEntries(stellen.map((s, i) => [s.id, W(200 + i)])) }, Q3: { datum: '2026-09-30', ableser: 'Test B', werte: Object.fromEntries(stellen.map((s, i) => [s.id, W(300 + i)])) }, Q4: { werte: {} } }, '2026-10-01T10:00:00.000Z')
// jetzt: nur Q1, ein Stand korrigiert (bleibt)
const jetzt = liste('L-musterort-2026', '2026', { Q1: { datum: '2026-03-31', ableser: 'Test A', werte: { ...voll.runden.Q1.werte, 'S-muster-1': W(111, '2026-12-02T09:00:00.000Z') } }, Q2: { werte: {} }, Q3: { werte: {} }, Q4: { werte: {} } }, '2026-12-02T09:00:00.000Z')
const doppelt = { ...liste('L-musterort-2026-b', '2026', { Q3: { werte: { 'S-muster-4': W(304) } } }, '2026-12-02T08:00:00.000Z') }
const alt2025 = liste('L-musterort-2025', '2025', { Q1: { werte: { 'S-muster-1': W(50) } } }, '2025-12-31T10:00:00.000Z')

try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(createDemoData(mondayOf(today)), []))
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#wz-pruefen' })

  // ---- nachgebildete Ablage „Wasserzähler - Ablesung“
  const files = {
    f1: { name: 'Ablesung_Musterort_2026.json', list: jetzt, eTag: '"{f1},3"', versions: [{ id: '3.0', at: '2026-12-02T09:00:00Z', list: jetzt }, { id: '2.0', at: '2026-11-30T10:00:00Z', list: voll }, { id: '1.0', at: '2026-10-01T10:00:00Z', list: liste('L-musterort-2026', '2026', { Q1: voll.runden.Q1 }, '2026-04-01T10:00:00.000Z') }] },
    f2: { name: 'Ablesung_Musterort_2025.json', list: alt2025, eTag: '"{f2},1"', versions: [{ id: '1.0', at: '2025-12-31T10:00:00Z', list: alt2025 }] },
    f3: { name: 'Ablesung_Musterort_2026.json', list: doppelt, eTag: '"{f3},1"', versions: [{ id: '1.0', at: '2026-12-02T08:00:00Z', list: doppelt }] },
  }
  const meta = (id) => ({ id, name: files[id].name, size: JSON.stringify(files[id].list).length, file: {}, eTag: files[id].eTag, lastModifiedDateTime: files[id].versions[0].at, lastModifiedBy: { user: { displayName: 'Test A' } }, '@microsoft.graph.downloadUrl': `https://download.test/wz/${id}` })
  const folder = (id, name) => ({ id, name, folder: { childCount: 1 } })
  const tree = { root: [folder('wzEBG', 'EBG'), folder('wzFotos', 'Fotos'), folder('wzAlt', 'Musterort')], wzEBG: [folder('wzMus', 'Musterort')], wzMus: [meta('f1'), meta('f2')], wzAlt: [meta('f3')], wzFotos: [] }
  const reads = []
  const puts = []
  const json = (route, body, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) })
  await O.ctx.route(/download\.test\/wz\//, (route) => json(route, files[route.request().url().split('/').pop()].list))
  await O.ctx.route(/graph\.microsoft\.com\/v1\.0\/drives\/drive1\/(root:\/Wasserz|items\/(wz|f\d))/, async (route) => {
    const req = route.request()
    const url = decodeURIComponent(req.url())
    reads.push(url)
    if (/root:\/Wasserzähler - Ablesung:\/children/.test(url)) return json(route, { value: tree.root })
    let m = url.match(/items\/(wz\w+)\/children/)
    if (m) return json(route, { value: tree[m[1]] || [] })
    m = url.match(/items\/(f\d)\/versions\/([\d.]+)\/content/)
    if (m) return json(route, files[m[1]].versions.find((v) => v.id === m[2]).list)
    m = url.match(/items\/(f\d)\/versions$/)
    if (m) return json(route, { value: files[m[1]].versions.map((v) => ({ id: v.id, lastModifiedDateTime: v.at, size: JSON.stringify(v.list).length, lastModifiedBy: { user: { displayName: 'Test A' } } })) })
    m = url.match(/items\/(f\d)\/content/)
    if (m && req.method() === 'PUT') {
      const f = files[m[1]]
      if (req.headers()['if-match'] !== f.eTag) return json(route, { error: { message: 'eTag' } }, 412)
      const body = JSON.parse(req.postData())
      puts.push({ id: m[1], ifMatch: req.headers()['if-match'], body })
      f.list = body
      f.eTag = `"{${m[1]}},9"`
      f.versions.unshift({ id: '9.0', at: new Date().toISOString(), list: body })
      return json(route, { ...meta(m[1]) })
    }
    if (m) return json(route, files[m[1]].list)
    return json(route, { error: { message: 'unbekannt' } }, 404)
  })

  // ------------------------------------------------ 1. Prüfen
  await O.page.waitForSelector('main [data-action="wzp-scan"]', { timeout: 30000 })
  await O.page.click('main [data-action="wzp-scan"]')
  await O.page.waitForSelector('main .wzp-table', { timeout: 30000 })
  const row = await O.text('main .wzp-table tbody tr:first-child')
  check('Musterort 2026: doppelt, jetzt Q1 = 4, früher mehr da', /Musterort/.test(row) && /doppelt: 2 Dateien/.test(row) && /2026 4 0 0 0/.test(row) && /8 Stände/.test(row), row.slice(0, 300))
  check('Ordner „Fotos“ nicht gelesen', !reads.some((u) => /items\/wzFotos/.test(u)))
  check('Kacheln: Listen mit Lücken 1, doppelte Listen 1', /Listen mit Lücken 1/.test(await O.text('main .impact-stats')) && /Doppelte Listen 1/.test(await O.text('main .impact-stats')))

  // ------------------------------------------------ 2. Zurückholen
  await O.page.click('main .wzp-table tbody tr:first-child [data-action="wzp-repair"]')
  await O.waitFor(async () => /Wirklich zurückholen/.test(await O.text('main .wzp-table')), 5000)
  check('Bestätigung nötig, noch nichts gespeichert', puts.length === 0)
  await O.page.click('main .wzp-table tbody tr:first-child [data-action="wzp-repair"]')
  await O.toastWait(/zurückgeholt/, 15000)
  const put = puts[0]
  const r = put?.body?.runden || {}
  check('Gespeichert mit If-Match der jetzigen Fassung', put?.id === 'f1' && put.ifMatch === '"{f1},3"', JSON.stringify(put && { id: put.id, m: put.ifMatch }))
  check('Q2 und Q3 zurück (8 Stände), korrigierter Q1-Stand bleibt', Object.keys(r.Q2?.werte || {}).length === 4 && Object.keys(r.Q3?.werte || {}).length === 4 && r.Q1?.werte?.['S-muster-1']?.stand === '111' && r.Q2.datum === '2026-06-30', JSON.stringify(r).slice(0, 300))
  check('Vermerk „wiederhergestellt“ am Stand', /Fassung vom 2026-11-30/.test(r.Q2?.werte?.['S-muster-2']?.wiederhergestellt || ''))
  check('Meldung mit Hinweis auf „Jetzt abgleichen“', /Jetzt abgleichen/.test(await O.text('#toast')))
  const row2 = await O.text('main .wzp-table tbody tr:first-child')
  check('danach: keine Lücke mehr, „8 zurückgeholt“', /8 zurückgeholt/.test(row2) && !(await O.page.$('main .wzp-table tbody tr:first-child [data-action="wzp-repair"]')), row2.slice(0, 300))

  // ------------------------------------------------ 3. 2025 ohne Lücke
  const r2025 = await O.text('main .wzp-table tbody tr:last-child')
  check('2025: nichts fehlt, kein Knopf', /2025/.test(r2025) && !(await O.page.$('main .wzp-table tbody tr:last-child [data-action="wzp-repair"]')), r2025)

  // ------------------------------------------------ 4. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(300)
  const over = await O.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
