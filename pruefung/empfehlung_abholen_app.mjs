// Empfehlungen aus dem Kundenbereich in der App (ui/views/vertrieb-plus.js → syncReferrals) im SharePoint-Betrieb
// (Graph-Attrappe) mit nachgestelltem kunden.php:
//  1. Kundenbereich eingeschaltet, Link mit Objekt eines Kunden; kunden.php liefert eine Empfehlung → in „Empfehlungen“
//     mit empfehlendem Kunden, Kontakt, „aus dem Kundenbereich (Name)“; gespeichert in vertrieb/vertrieb.json.
//  2. Erst gespeichert, dann am Webspace „übernommen“ gemeldet (mit Stand „neu“); beim nächsten Abholen nicht doppelt.
//  3. Link-Dialog: Schalter „Weiterempfehlen“ vorhanden (Standard aus).
// Port 19911.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19911
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const calls = []
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const obj = data.objects[0]
  const cust = (data.fakturierung?.customers || []).find((c) => (c.objectIds || []).includes(obj.id))
  SP.seed({ 'kundenbereich/kundenbereich.json': { links: [{ id: 'kb0123456789', title: 'Büro Muster', objectIds: [obj.id], show: { empfehlung: true }, token: 'Em12Ab34Cd56Ef78Gh90', createdAt: '2026-11-01T00:00:00Z' }], settings: { enabled: true, key: 'e'.repeat(40) } } })
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#empfehlungen' })
  const web = [{ id: 'aaaaaaaaaaaa', link: 'kb0123456789', titel: 'Büro Muster', firma: 'Kanzlei Beispiel', ansprech: 'Frau Test', telefon: '0662 123456', email: '', ort: 'Salzburg', text: 'Büro 300 m²', von: 'Max Kunde', erstellt: Math.floor(Date.now() / 1000), status: 'neu', uebernommen: null }]
  await O.ctx.route(/\/kunden\.php/, async (route) => {
    const u = new URL(route.request().url())
    const aktion = u.searchParams.get('aktion')
    calls.push({ aktion, body: route.request().postData() })
    const json = (b) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(b) })
    if (aktion === 'empfehlungen') return json({ empfehlungen: web, jetzt: 0 })
    if (aktion === 'empfehlung-status') {
      const b = JSON.parse(route.request().postData() || '{}')
      for (const w of web) if (b.uebernommen?.includes(w.id)) w.uebernommen = 1
      return json({ aktualisiert: 1 })
    }
    return json({ meldungen: [], anfragen: [], annahmen: [], jetzt: 0 })
  })
  await O.page.waitForSelector('main', { timeout: 30000 })
  const n = await O.page.evaluate(async () => (await import('/src/ui/views/vertrieb-plus.js')).syncReferrals({ force: true }))
  check('eine neue Empfehlung übernommen', n === 1, String(n))
  await O.toastWait(/Neue Empfehlung aus dem Kundenbereich: Kanzlei Beispiel/)
  await O.view('empfehlungen')
  const t = await O.text('main')
  check('Liste: Kunde empfahl Kanzlei, aus dem Kundenbereich (Max Kunde)', /Kanzlei Beispiel/.test(t) && /aus dem Kundenbereich \(Max Kunde\)/.test(t) && (!cust || t.includes(cust.name)), t.slice(0, 400))
  await O.waitFor(() => (SP.json('vertrieb/vertrieb.json')?.referrals || []).some((r) => r.webId === 'aaaaaaaaaaaa'), 15000)
  const saved = SP.json('vertrieb/vertrieb.json').referrals.find((r) => r.webId === 'aaaaaaaaaaaa')
  check('gespeichert in vertrieb/vertrieb.json mit Kontakt und Kunde', saved.leadContact === 'Frau Test, 0662 123456, Salzburg' && saved.source === 'kundenbereich' && (!cust || saved.referrerCustomerId === cust.id), JSON.stringify(saved))
  const status = calls.filter((c) => c.aktion === 'empfehlung-status').map((c) => JSON.parse(c.body))
  check('am Webspace übernommen gemeldet, Stand „neu“', status.length === 1 && status[0].uebernommen.join() === 'aaaaaaaaaaaa' && status[0].updates.length === 0, JSON.stringify(status))
  const n2 = await O.page.evaluate(async () => (await import('/src/ui/views/vertrieb-plus.js')).syncReferrals({ force: true }))
  check('erneut abholen: nicht doppelt', n2 === 0 && SP.json('vertrieb/vertrieb.json').referrals.filter((r) => r.webId === 'aaaaaaaaaaaa').length === 1)

  // Link-Dialog: Schalter vorhanden
  const show = await O.page.evaluate(async () => {
    const c = await import('/src/core/customer-portal.js')
    return { label: c.SHOW.empfehlung, def: c.showDefaults().empfehlung }
  })
  check('Schalter „Weiterempfehlen“ am Link, Standard aus', /Weiterempfehlen/.test(show.label) && show.def === false)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
