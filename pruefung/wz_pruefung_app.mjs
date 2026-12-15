// Wasserzähler prüfen (ui/views/wz-pruefung.js) gegen eine nachgebildete Ablage in SharePoint (Graph-Attrappe plus
// eigene Antworten für „Wasserzähler - Ablesung“: Ordner, Listen, Versionsverlauf, Speichern mit If-Match). Erfundene Daten.
//  0. Wächter: gestern mehr Stände bzw. eine Liste mehr → „Zu erledigen“ (weniger, verschwunden, doppelt).
//  1. „Prüfen“: Musterort 2026 hat jetzt nur Q1, früher (Fassung 2) Q1–Q3 → „früher mehr da“; doppelte Liste erkannt.
//     Verlauf je Liste (Fassungen, wer, Stände je Quartal); Bericht als CSV ohne Anschriften.
//  2. „Alles zurückholen“ (zweimal, Bestätigung) → PUT mit If-Match; Stände ergänzt, vorhandener (korrigierter) Stand
//     unverändert, Vermerk „wiederhergestellt“; doppelte Liste ebenfalls vervollständigt; danach keine Lücke mehr.
//  2b. Offene Ablesungen je Jahr/Quartal: vorher 4 fehlen + 8 zurückholbar, danach nur Q4; Filter, PDF und CSV.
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
// Gerätemeldung eines Handys (ab Wasserzähler-Ablesung 1.16): 1 Liste und 2 Fotos hängen, Schreibrecht fehlt
const GERAET = { art: 'wasserzaehler-geraet', geraet: 'G-test-1', wer: 'Test Ableser', version: '1.16', zeit: new Date().toISOString(), wartet: { listen: 1, fotos: 2, pdf: 0 }, seit: new Date(Date.now() - 3 * 3600e3).toISOString(), fehler: 'Access denied', fehlerStatus: 403, inApp: false, art2: 'Handy' }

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
  await O.ctx.route(/download\.test\/wz\//, (route) => {
    const id = route.request().url().split('/').pop()
    return json(route, id === 'g1' ? GERAET : files[id].list)
  })
  await O.ctx.route(/graph\.microsoft\.com\/v1\.0\/drives\/drive1\/(root:\/Wasserz|items\/(wz|f\d))/, async (route) => {
    const req = route.request()
    const url = decodeURIComponent(req.url())
    reads.push(url)
    if (/root:\/Wasserzähler - Ablesung:\/children/.test(url)) return json(route, { value: tree.root })
    if (/root:\/Wasserzähler - Ablesung\/Stammdaten\/Geraete:\/children/.test(url)) return json(route, { value: [{ id: 'g1', name: 'G-test-1.json', file: {}, '@microsoft.graph.downloadUrl': 'https://download.test/wz/g1' }] })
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

  // ------------------------------------------------ 0. Wächter: gestern mehr Stände bzw. eine Liste mehr
  await O.page.waitForSelector('main [data-action="wzp-scan"]', { timeout: 30000 })
  await O.page.evaluate(() => {
    const B = 'Wasserzähler - Ablesung/'
    localStorage.setItem('cleanos-app.wz-stand', JSON.stringify({ at: new Date(Date.now() - 86400e3).toISOString(), files: { [`${B}EBG/Musterort/Ablesung_Musterort_2026.json`]: { ort: 'Musterort', jahr: '2026', gesamt: 12 }, [`${B}EBG/Musterort/Ablesung_Musterort_2025.json`]: { ort: 'Musterort', jahr: '2025', gesamt: 1 }, [`${B}EBG/Verschwunden/Ablesung_Verschwunden_2026.json`]: { ort: 'Verschwunden', jahr: '2026', gesamt: 20 } } }))
  })
  await O.act('wzp-watch')
  await O.waitFor(() => O.page.evaluate(() => !!localStorage.getItem('cleanos-app.wz-alarm')), 15000)
  await O.act('open-todo')
  await O.waitFor(async () => /Wasserzähler Musterort 2026/.test(await O.text('#modal-root')), 15000)
  const todo = await O.text('#modal-root')
  check('Wächter: Handy mit hängenden Ablesungen in „Zu erledigen“', /Wasserzähler: Test Ableser \(Handy\) – 1 Liste, 2 Fotos nicht in SharePoint seit .*: keine Schreibrechte \(Access denied\)/.test(todo), todo.slice(0, 600))
  check('Wächter: weniger Stände, verschwundene Liste, doppelte Liste in „Zu erledigen“', /Wasserzähler Musterort 2026: vorher 12 Stände, jetzt 4/.test(todo) && /Wasserzähler Verschwunden 2026: Liste nicht mehr in SharePoint \(vorher 20 Stände\)/.test(todo) && /Musterort 2026 liegt doppelt in SharePoint \(2 Dateien\)/.test(todo) && !/Musterort 2025/.test(todo), todo.slice(0, 500))
  await O.closeModals()

  // ------------------------------------------------ 1. Prüfen
  const ROW = 'main .wzp-table > tbody > tr'
  await O.page.waitForSelector('main [data-action="wzp-scan"]', { timeout: 30000 })
  await O.page.click('main [data-action="wzp-scan"]')
  await O.page.waitForSelector('main .wzp-table', { timeout: 30000 })
  const row = await O.text(`${ROW}:first-child`)
  check('Musterort 2026: doppelt, jetzt Q1 = 4, früher mehr da', /Musterort/.test(row) && /doppelt: 2 Dateien/.test(row) && /8 Stände/.test(row) && /doppelte Liste: \d+ Stände ergänzen/.test(row), row.slice(0, 400))
  check('Ordner „Fotos“ nicht gelesen', !reads.some((u) => /items\/wzFotos/.test(u)))
  check('nach „Prüfen“: Hinweise erledigt, nur das hängende Handy bleibt', await O.page.evaluate(() => {
    const a = JSON.parse(localStorage.getItem('cleanos-app.wz-alarm') || 'null')
    return !!a && !a.drops.length && !a.doppelt.length && a.geraete.length === 1 && !!JSON.parse(localStorage.getItem('cleanos-app.wz-stand')).files['Wasserzähler - Ablesung/EBG/Musterort/Ablesung_Musterort_2026.json']
  }))
  const dev = await O.text('main .wzp-geraete')
  check('Geräte der Ableser: wer, Fassung, was wartet, Fehler', /Test Ableser/.test(dev) && /Handy · eigenständig/.test(dev) && /1\.16/.test(dev) && /1 Liste, 2 Fotos/.test(dev) && /keine Schreibrechte/.test(dev), dev)
  check('Kacheln: Listen mit Lücken 1, doppelte Listen 1', /Listen mit Lücken 1/.test(await O.text('main .impact-stats')) && /Doppelte Listen 1/.test(await O.text('main .impact-stats')))
  await O.page.click(`${ROW}:first-child .wzp-hist summary`)
  const hist = await O.text(`${ROW}:first-child .wzp-hist`)
  check('Verlauf: Fassungen mit Datum, wer und Ständen je Quartal', /jetzt/.test(hist) && /Fassung 2\.0/.test(hist) && /30\.11\.2026/.test(hist) && /Test A/.test(hist), hist.slice(0, 300))
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 10000 }), O.page.click('main [data-action="wzp-csv"]')])
  const csv = await (await import('node:fs/promises')).readFile(await dl.path(), 'utf8')
  check('Bericht (CSV): je Datei und Fassung, ohne Anschriften', /Ort;"?Jahr/.test(csv.replace(/"/g, '')) && /Musterort;2026;EBG\/Musterort\/Ablesung_Musterort_2026\.json;2\.0/.test(csv.replace(/"/g, '')) && !/Musterweg/.test(csv), csv.slice(0, 200))

  // ------------------------------------------------ 1b. Offene Ablesungen 2026 (vor dem Zurückholen)
  await O.page.selectOption('#wzp-offen-jahr', '2026')
  await O.waitFor(async () => /Offene Ablesungen/.test(await O.text('main .wzp-offen-sec')), 5000)
  const off1 = await O.text('main .wzp-offen-sec .impact-stats')
  check('Offen 2026: 4 fehlen (Q4), 8 zurückholbar (Q2, Q3)', /Fehlen 4/.test(off1) && /Zurückholbar 8/.test(off1), off1)
  await O.page.click('main .wzp-offen summary')
  const det = await O.text('main .wzp-offen')
  check('je Zählstelle: Quartal, Objekt-Nr., Anschrift, Zähler-Nr., Grund', /Q4 900001 Musterweg 1 X1000 fehlt/.test(det) && /Q2 900001 Musterweg 1 X1000 zurückholen/.test(det), det.slice(0, 300))

  // ------------------------------------------------ 2. Alles zurückholen
  await O.page.click('main [data-action="wzp-all"]')
  await O.waitFor(async () => /Wirklich alles zurückholen/.test(await O.text('main .section-head')), 5000)
  check('Bestätigung nötig, noch nichts gespeichert', puts.length === 0)
  await O.page.click('main [data-action="wzp-all"]')
  await O.toastWait(/Stände in \d+ Listen? zurückgeholt/, 20000)
  const put = puts.find((x) => x.id === 'f1')
  const r = put?.body?.runden || {}
  check('Hauptliste gespeichert mit If-Match der jetzigen Fassung', put?.ifMatch === '"{f1},3"', JSON.stringify(puts.map((x) => [x.id, x.ifMatch])))
  check('Q2 und Q3 zurück, korrigierter Q1-Stand bleibt', Object.keys(r.Q2?.werte || {}).length === 4 && Object.keys(r.Q3?.werte || {}).length === 4 && r.Q1?.werte?.['S-muster-1']?.stand === '111' && r.Q2.datum === '2026-06-30', JSON.stringify(r).slice(0, 300))
  check('Vermerk „wiederhergestellt“ am Stand', /Fassung vom 2026-11-30/.test(r.Q2?.werte?.['S-muster-2']?.wiederhergestellt || ''))
  const dup = puts.find((x) => x.id === 'f3')?.body?.runden || {}
  check('doppelte Liste ebenfalls vervollständigt, ihr eigener Stand bleibt', Object.keys(dup.Q1?.werte || {}).length === 4 && Object.keys(dup.Q2?.werte || {}).length === 4 && dup.Q3?.werte?.['S-muster-4']?.stand === '304' && puts.find((x) => x.id === 'f3')?.body?.id === 'L-musterort-2026-b', JSON.stringify(dup).slice(0, 200))
  check('Meldung mit Hinweis auf „Jetzt abgleichen“', /Jetzt abgleichen/.test(await O.text('#toast')), await O.text('#toast'))
  const row2 = await O.text(`${ROW}:first-child`)
  check('danach: keine Lücke mehr, „zurückgeholt“, kein Knopf', /\d+ zurückgeholt/.test(row2) && !(await O.page.$(`${ROW}:first-child [data-action="wzp-repair"]`)) && !(await O.page.$('main [data-action="wzp-all"]')), row2.slice(0, 300))

  // ------------------------------------------------ 2b. Offene danach, nur Q4, PDF und CSV für die Ableser
  const off2 = await O.text('main .wzp-offen-sec .impact-stats')
  check('nach dem Zurückholen: nur noch Q4 fehlt (4), nichts zurückholbar', /Fehlen 4/.test(off2) && /Zurückholbar 0/.test(off2), off2)
  await O.page.selectOption('#wzp-offen-q', 'Q2')
  await O.waitFor(async () => /fehlt kein Stand/.test(await O.text('main .wzp-offen-sec')), 5000)
  check('Filter Q2: vollständig', /Für 2026 Q2 fehlt kein Stand/.test(await O.text('main .wzp-offen-sec')))
  await O.page.selectOption('#wzp-offen-q', '')
  await O.page.waitForSelector('main [data-action="wzp-offen-pdf"]')
  const [pdf] = await Promise.all([O.page.waitForEvent('download', { timeout: 20000 }), O.page.click('main [data-action="wzp-offen-pdf"]')])
  const pdfBuf = await (await import('node:fs/promises')).readFile(await pdf.path())
  check('Liste als PDF', pdf.suggestedFilename() === 'Wasserzaehler_offen_2026.pdf' && pdfBuf.slice(0, 5).toString() === '%PDF-' && pdfBuf.length > 2000, `${pdf.suggestedFilename()} ${pdfBuf.length}`)
  const [c2] = await Promise.all([O.page.waitForEvent('download', { timeout: 10000 }), O.page.click('main [data-action="wzp-offen-csv"]')])
  const offCsv = (await (await import('node:fs/promises')).readFile(await c2.path(), 'utf8')).replace(/"/g, '')
  check('Liste als CSV mit Anschrift und Zähler-Nr.', /Musterort;;Q4;900001;Musterweg 1;X1000;;fehlt/.test(offCsv) && offCsv.split('\n').length === 5, offCsv.slice(0, 200))

  // ------------------------------------------------ 3. 2025 ohne Lücke
  const r2025 = await O.text(`${ROW}:last-child`)
  check('2025: nichts fehlt, kein Knopf', /2025/.test(r2025) && !(await O.page.$(`${ROW}:last-child [data-action="wzp-repair"]`)), r2025.slice(0, 200))

  // ------------------------------------------------ 4. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  await wait(300)
  const over = await O.page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px ohne Querscrollen', over <= 1, `${over}px`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
