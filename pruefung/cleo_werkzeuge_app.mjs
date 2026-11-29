// Werkzeuge des KI-Assistenten für die Geschäftsführung (src/ai/tools-cleo.js) in der echten App (SharePoint-Betrieb mit
// Graph-Attrappe, Demo-Daten), ohne KI: die Werkzeuge werden direkt aufgerufen wie vom Assistenten.
//  1. ueberstunden_abfragen: Monat, Personen sortiert nach Plus-Stunden.
//  2. angebot_kalkulieren: 850 m² Büro, 3× pro Woche → Preis netto > 0; angebot_entwurf_oeffnen öffnet den Angebotsdialog
//     mit Titel und Position zum kalkulierten Preis (nichts gespeichert).
//  3. geschaeftsfuehrer_bericht: Kacheln, Handlungsbedarf, Umsatz; liquiditaet_abfragen: 13 Wochen.
//  4. mahnlauf_oeffnen: Dialog „Mahnlauf“.
// Port 19890.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19890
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
  const O = await SP.open(browser, APP, { email: 'office@cleanos.at', name: 'Petra Leitner', errors, hash: '#home' })
  await O.page.waitForSelector('main')
  const run = (name, input = {}) =>
    O.page.evaluate(
      async ([n, i]) => {
        await import('/src/ai/tools.js')
        await import('/src/ai/tools-cleo.js')
        const reg = await import('/src/ai/registry.js')
        const t = reg.availableTools().find((x) => x.name === n)
        if (!t) return { fehlt: n }
        try {
          return await t.run(i)
        } catch (e) {
          return { fehler: String(e.message || e) }
        }
      },
      [name, input],
    )

  // ------------------------------------------------ 1. Überstunden
  const ue = await run('ueberstunden_abfragen', { ab_stunden: 0 })
  check('Überstunden: Monat und Personen (absteigend)', !!ue.monat && Array.isArray(ue.personen) && ue.personen.every((p, i, a) => !i || a[i - 1].plus_h >= p.plus_h), JSON.stringify(ue).slice(0, 300))

  // ------------------------------------------------ 2. Angebot
  const k = await run('angebot_kalkulieren', { flaechen: [{ art: 'buero', m2: 850, pro_woche: 3 }] })
  check('Angebot kalkuliert: Preis, Stunden, je m²', k.preis_netto_monat > 0 && k.stunden_im_monat > 0 && k.preis_je_m2_netto > 0, JSON.stringify(k).slice(0, 300))
  const e = await run('angebot_entwurf_oeffnen', { titel: 'Unterhaltsreinigung Büro 850 m²', flaechen: [{ art: 'buero', m2: 850, pro_woche: 3 }] })
  check('Entwurf geöffnet', e.geoeffnet === true && e.preis_netto_monat === k.preis_netto_monat, JSON.stringify(e))
  await O.page.waitForSelector('.modal')
  const draft = await O.page.evaluate(async () => {
    const c = await import('/src/ui/context.js')
    const m = c.app.ui.modal
    return { type: m?.type, kind: m?.draft?.kind, title: m?.draft?.title, price: m?.draft?.lines?.find((l) => l.unit === 'Monat')?.price, saved: (c.app.data.fakturierung.documents || []).some((d) => d.id === m?.draft?.id) }
  })
  check('Dialog: Angebot mit Titel und Monatspreis, nicht gespeichert', draft.type === 'fak-edit' && draft.kind === 'angebot' && draft.title === 'Unterhaltsreinigung Büro 850 m²' && draft.price === k.preis_netto_monat && !draft.saved, JSON.stringify(draft))
  await O.closeModals()

  // ------------------------------------------------ 3. Bericht, Liquidität
  const b = await run('geschaeftsfuehrer_bericht', {})
  check('GF-Bericht: Kacheln, Handlungsbedarf, Umsatz', Array.isArray(b.kacheln) && b.kacheln.length >= 3 && Array.isArray(b.handlungsbedarf) && b.umsatz_netto?.length === 2, JSON.stringify(b).slice(0, 400))
  const l = await run('liquiditaet_abfragen', { spaeter_tage: 14 })
  check('Liquidität: 13 Wochen', l.wochen?.length === 13 && typeof l.kontostand_heute === 'number', JSON.stringify(l).slice(0, 300))

  // ------------------------------------------------ 4. Mahnlauf
  const ml = await run('mahnlauf_oeffnen', {})
  await O.waitFor(async () => /Mahnlauf/.test(await O.text('.modal')), 10000)
  check('Mahnlauf geöffnet', ml.geoeffnet === true && /Mahnlauf/.test(await O.text('.modal')), JSON.stringify(ml))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
