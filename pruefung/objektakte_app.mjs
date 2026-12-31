// Objekte neu: Menü nur mit Unterpunkten, Liegenschaft (Grünflächen mit Vorlage und Saison, Lageplan auf dem Luftbild,
// Technische Anlagen mit Foto), Notdienst (Brandalarm mit Anleitung und technischer Anlage, Anleitung des Objekts),
// Objektakte (Suche nach Adresse mit Bereichen, Was fehlt noch, Stammdatenblatt mit PDF, Foto-Doku) und ein neues
// Objekt (öffnet gleich das Stammdatenblatt). SharePoint-Betrieb (Graph-Attrappe) mit Demo-Daten, als Büro.
// Port 19922.
import { chromium, check, finish, sharepoint, startServer, wait, mondayOf, todayVienna } from './ablauf-lib.mjs'

const APP = 19922
const server = startServer(APP)
await wait(800)
const browser = await chromium.launch()
const errors = []
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
try {
  const today = todayVienna()
  const { createDemoData } = await import('../src/data/demo.js')
  const { splitData } = await import('../src/storage/data-service.js')
  const data = createDemoData(mondayOf(today))
  const L = data.objects[1]
  Object.assign(L, { kinds: ['liegenschaft'], address: 'Lindenweg 5, 5400 Hallein', lat: 47.683, lon: 13.097 })
  const SP = sharepoint({ access: { planners: ['office@cleanos.at'] } })
  SP.seed(splitData(data, []))
  const O = await SP.open(browser, APP, { errors, hash: '#lb-gruen' })
  const objects = () => SP.json('objekte/objekte.json')?.objects || []
  const oo = () => SP.json('objektordner/objektordner.json') || {}
  const nd = () => SP.json('notdienst/notdienst.json') || {}

  // ------------------------------------------------ 1. Menü
  const nav = await O.state(async () => {
    const c = await import('/src/ui/context.js')
    return c.navSections().find((s) => s.id === 'objekte')?.parts.map((p) => [p.id, p.label, p.views.map((v) => v.id)])
  })
  check('Objekte: nur Unterpunkte', !!nav && nav.every(([id]) => id !== ''), JSON.stringify(nav))
  check('Unterpunkte Übersicht, Unterhalt, Liegenschaft, Facility', JSON.stringify(nav.map((p) => p[1]).slice(0, 4)) === JSON.stringify(['Übersicht & Planung', 'Unterhaltsreinigung', 'Liegenschaftsbetreuung', 'Facility Service']), JSON.stringify(nav.map((p) => p[1])))
  const lieg = nav.find((p) => p[0] === 'liegenschaft')?.[2] || []
  check('Liegenschaft: Innen, Grün, Außen, Winter, Technik', ['lb-innen', 'lb-gruen', 'lb-aussen', 'lb-winter', 'lb-technik'].every((id) => lieg.includes(id)), JSON.stringify(lieg))
  const fac = nav.find((p) => p[0] === 'facility')?.[2] || []
  check('Facility: Wasserzähler, Winterdienst nicht mehr dort', fac.includes('zaehler') && !fac.includes('wetter'), JSON.stringify(fac))
  check('Liegenschaft: Wetter & Winterdienst gleich nach Winterdienst', lieg.indexOf('wetter') === lieg.indexOf('lb-winter') + 1, JSON.stringify(lieg))
  const more = await O.state(async () => {
    const c = await import('/src/ui/context.js')
    return c.navSections().find((s) => s.id === 'weitere')?.parts.map((p) => [p.id, p.label, p.views.map((v) => v.id)])
  })
  check('Kein „Weitere“ mehr in den Hauptpunkten', !nav.some(([id]) => id === 'weitere'), JSON.stringify(nav.map((p) => p[0])))
  check('Weitere Funktionen: Objekte, Mitarbeiter, Unternehmensdaten', JSON.stringify((more || []).map((p) => p[1])) === JSON.stringify(['Objekte', 'Mitarbeiter', 'Unternehmensdaten']), JSON.stringify(more))
  check('Weitere Funktionen: Zeitlinie und Liquidität dort', (more || []).some((p) => p[2].includes('timeline')) && (more || []).some((p) => p[2].includes('liquiditaet')), JSON.stringify(more))

  // ------------------------------------------------ 2. Grünflächen: Vorlage Rasenschnitt mit Saison
  await O.page.waitForSelector(`main [data-action="task-edit"][data-service="rasen"][data-obj="${L.id}"]`, { timeout: 30000 })
  await O.page.click(`main [data-action="task-edit"][data-service="rasen"][data-obj="${L.id}"]`)
  await O.page.waitForSelector('.modal #task-interval')
  const form = await O.page.evaluate(() => ({ label: document.getElementById('task-label').value, interval: document.getElementById('task-interval').value, season: [...document.querySelectorAll('input[name="task-season"]:checked')].map((x) => x.value), service: document.getElementById('task-service').value }))
  check('Vorlage: Rasenschnitt, 14-tägig, April bis Oktober', form.label === 'Rasenschnitt' && form.interval === 'w2' && form.season.join() === '4,5,6,7,8,9,10' && form.service === 'rasen', JSON.stringify(form))
  await O.page.selectOption('#task-interval', 'm6')
  check('Intervall halbjährlich: Monatsfelder sichtbar', await O.page.isVisible('#task-mmode'))
  await O.page.selectOption('#task-interval', 'w2')
  await O.page.click('.modal [data-action="task-save"]')
  const task = await O.waitFor(() => (SP.json('daten/stammdaten.json')?.tasks || []).find((t) => t.objectId === L.id && t.service === 'rasen'), 15000)
  check('Leistung gespeichert mit Saison', !!task && task.recurrence.everyWeeks === 2 && task.recurrence.months?.length === 7, JSON.stringify(task?.recurrence))
  check('Seite zeigt Intervall mit Saison', /Apr–Okt/.test(await O.text('main .lb-card')), (await O.text('main .lb-card')).slice(0, 300))

  // ------------------------------------------------ 3. Lageplan: Fläche einzeichnen
  await O.page.click(`main [data-action="lp-open"][data-id="${L.id}"]`)
  await O.page.waitForSelector('.modal #lp-map .wx-map')
  await O.page.click('.modal [data-action="lp-start"]')
  const box = await O.page.locator('.modal #lp-map').boundingBox()
  for (const [dx, dy] of [[0.3, 0.3], [0.7, 0.3], [0.7, 0.7], [0.3, 0.7]]) {
    await O.page.mouse.click(box.x + box.width * dx, box.y + box.height * dy)
    await wait(120)
  }
  check('Vier Ecken gesetzt', /4 Punkte/.test(await O.text('.modal .lp-bar')), await O.text('.modal .lp-bar'))
  await O.page.click('.modal [data-action="lp-finish"]')
  check('Fläche mit m²', !!(await O.toastWait(/m²/)))
  await O.page.click('.modal [data-action="lp-save"]')
  const areas = await O.waitFor(() => objects().find((o) => o.id === L.id)?.areas, 15000)
  check('Lageplan am Objekt gespeichert', Array.isArray(areas) && areas.length === 1 && areas[0].points.length === 4, JSON.stringify(areas))
  check('Seite zeigt die Fläche', /Flächen laut Lageplan: Rasen/.test(await O.text('main .lb-card')), (await O.text('main .lb-card')).slice(0, 300))

  // ------------------------------------------------ 4. Technische Anlage mit Foto
  await O.view('lb-technik')
  await O.page.click(`main [data-action="tech-edit"][data-obj="${L.id}"]`)
  await O.page.waitForSelector('.modal #tech-name')
  await O.page.fill('#tech-name', 'Brandmeldeanlage')
  await O.page.fill('#tech-place', 'Erdgeschoß neben dem Haupteingang')
  await O.page.fill('#tech-howto', '1. Klappe öffnen\n2. Summer abstellen\n3. Melder ablesen')
  await O.page.fill('#tech-phone', 'abc')
  await O.page.click('.modal [data-action="tech-save"]')
  check('Falsche Telefonnummer: Hinweis', !!(await O.toastWait(/Telefonnummer/)))
  await O.page.fill('#tech-company', 'Brandschutz Muster')
  await O.page.fill('#tech-phone', '+43 662 000000')
  await O.page.setInputFiles('#tech-files', { name: 'zentrale.png', mimeType: 'image/png', buffer: PNG })
  await O.page.click('.modal [data-action="tech-save"]')
  const tech = await O.waitFor(() => oo().tech?.find((t) => t.name === 'Brandmeldeanlage'), 15000)
  check('Anlage in der Objektakte gespeichert, mit Foto', !!tech && tech.photos.length === 1 && tech.objectId === L.id, JSON.stringify(tech))
  check('Bedienung als Schritte', /Summer abstellen/.test(await O.text('main .tech-steps')))

  // ------------------------------------------------ 5. Notdienst: Brandalarm zeigt Anleitung und Anlage
  await O.view('notdienst')
  await O.act('nd-new')
  await O.page.waitForSelector('.modal #nd-obj')
  await O.page.selectOption('#nd-obj', L.id)
  await O.page.waitForSelector('.modal .nd-guide')
  await O.page.selectOption('#nd-cat', 'brand')
  await O.waitFor(async () => /Brandalarm/.test(await O.text('.modal .nd-guide h3')), 8000)
  const guide = await O.text('.modal .nd-guide')
  check('Anleitung Brandalarm mit Feuerwehr 122', /122/.test(guide) && /Brandmeldezentrale/.test(guide), guide.slice(0, 300))
  check('Technische Anlage im Notdienst', /Brandmeldeanlage/.test(guide) && /Summer abstellen/.test(guide), guide.slice(0, 400))
  const subs = await O.page.$$eval('#nd-sub option', (os) => os.map((o) => o.value))
  check('Was ist passiert: Fehlalarm', subs.includes('Fehlalarm'), JSON.stringify(subs))
  await O.page.fill('#nd-desc', 'Alarm im Stiegenhaus')
  await O.page.click('.modal [data-action="nf-guide"]')
  await O.page.waitForSelector('.modal #nf-trade-0')
  await O.page.selectOption('#nf-trade-0', 'brandschutz')
  await O.page.fill('#nf-company-0', 'Brandschutz Muster')
  await O.page.fill('#nf-phone-0', '+43 662 000000')
  await O.page.fill('#nf-place-haupthahn', 'Keller, Raum 0.04')
  await O.page.click('.modal [data-action="nf-save"]')
  await O.page.waitForSelector('.modal #nd-sub')
  check('Zurück im Erfassen, Eingabe bleibt', (await O.page.inputValue('#nd-desc')) === 'Alarm im Stiegenhaus')
  check('Anleitung: Firma zum Antippen', !!(await O.page.$('.modal .nd-calls a[href="tel:+43662000000"]')))
  check('Anleitung in notdienst.json', !!(await O.waitFor(() => nd().guides?.[L.id]?.contacts?.[0]?.trade === 'brandschutz', 15000)), JSON.stringify(nd().guides))
  await O.page.selectOption('#nd-sub', 'Fehlalarm')
  await O.page.selectOption('#nd-trade', 'brandschutz')
  await O.page.click('.modal [data-action="nd-save"]')
  const entry = await O.waitFor(() => nd().entries?.find((e) => e.objectId === L.id), 15000)
  check('Notdienst mit Art, Unterpunkt und Fachfirma', !!entry && entry.category === 'brand' && entry.subtype === 'Fehlalarm' && entry.external.trade === 'brandschutz', JSON.stringify(entry))

  // ------------------------------------------------ 6. Objektakte: Suche, Was fehlt, Stammdatenblatt, Foto-Doku
  await O.view('objektordner')
  await O.page.fill('#oo-q', 'lindenweg')
  await O.page.waitForSelector(`main .akte-hit[data-object="${L.id}"]`, { timeout: 8000 })
  const hit = await O.text(`main .akte-hit[data-object="${L.id}"]`)
  check('Suche nach Adresse: Bereiche des Objekts', /Liegenschaft/.test(hit) && /Grünfläche/.test(hit) && /Notdienst/.test(hit), hit)
  await O.page.click(`main .akte-hit[data-object="${L.id}"]`)
  await O.page.waitForSelector(`main .akte-head[data-object="${L.id}"]`)
  check('Was fehlt noch: Stammdatenblatt offen', /Was fehlt noch/.test(await O.text('main .akte-check')) && /Stammdatenblatt/.test(await O.text('main .akte-check')))
  check('Technische Anlagen in der Akte', /Brandmeldeanlage/.test(await O.text('main .akte-tech')))
  await O.page.click(`main .akte-sheet [data-action="sb-edit"]`)
  await O.page.waitForSelector('.modal #sb-kunde')
  await O.page.fill('#sb-kunde', 'WEG Lindenweg')
  await O.page.selectOption('#sb-objektart', 'Wohnanlage')
  await O.page.fill('#sb-zeiten', 'Mo–Fr ab 7 Uhr')
  await O.page.fill('#sb-c-name', 'Frau Muster')
  await O.page.fill('#sb-c-role', 'Hausverwaltung')
  await O.page.fill('#sb-c-phone', '+43 662 111111')
  await O.page.click('.modal [data-action="sb-save"]')
  const obj = await O.waitFor(() => objects().find((o) => o.id === L.id && o.sheet?.kunde), 15000)
  check('Stammdatenblatt und Ansprechpartner am Objekt', obj?.sheet?.objektart === 'Wohnanlage' && obj.contacts?.some((p) => p.name === 'Frau Muster'), JSON.stringify({ sheet: obj?.sheet, contacts: obj?.contacts }))
  check('Akte zeigt Stammdaten', /WEG Lindenweg/.test(await O.text('main .akte-sheet')) && /Frau Muster/.test(await O.text('main .akte-sheet')))
  const [dl] = await Promise.all([O.page.waitForEvent('download', { timeout: 30000 }), O.page.click('main .akte-sheet [data-action="sb-pdf"]')])
  check('Stammdatenblatt als PDF', /^Stammdatenblatt_.*\.pdf$/.test(dl.suggestedFilename()), dl.suggestedFilename())
  await O.page.click('main .akte-docs [data-action="od-new"]')
  await O.page.waitForSelector('.modal #od-area')
  await O.page.selectOption('#od-area', 'gruen')
  await O.page.setInputFiles('#od-files', [{ name: 'rasen1.png', mimeType: 'image/png', buffer: PNG }, { name: 'rasen2.png', mimeType: 'image/png', buffer: PNG }])
  await O.page.fill('#od-text', 'Rasen gemäht, Kanten geschnitten')
  await O.page.click('.modal [data-action="od-save"]')
  const doc = await O.waitFor(() => oo().docs?.find((d) => d.objectId === L.id), 15000)
  check('Foto-Doku beim Objekt im Bereich Grünfläche, 2 Fotos', doc?.area === 'gruen' && doc.photos.length === 2 && /\/doku\//.test(doc.photos[0].path), JSON.stringify(doc))
  check('Akte zeigt Foto-Doku', /Rasen gemäht/.test(await O.text('main .akte-docs')))

  // ------------------------------------------------ 7. Neues Objekt: Stammdatenblatt aus dem Objektblatt
  await O.act('obj-edit', { id: 'new' })
  await O.page.waitForSelector('main #ob-name')
  await O.page.fill('#ob-name', 'Neubau Testgasse')
  await O.page.keyboard.press('Tab')
  await O.page.waitForSelector('main [data-action="sb-edit"]')
  await O.page.click('main [data-action="sb-edit"]')
  await O.page.waitForSelector('.modal #sb-kunde', { timeout: 8000 })
  check('Neues Objekt: Stammdatenblatt öffnet sich', /Neubau Testgasse/.test(await O.text('.modal')))
  await O.page.fill('#sb-kunde', 'Testkunde')
  await O.page.click('.modal [data-action="sb-save"]')
  await O.page.click('main [data-action="oo-goto"]')
  await O.waitFor(async () => /Neubau Testgasse/.test(await O.text('main .akte-head h3')), 8000)
  check('Aus dem Objektblatt in die Akte, dort steht „Was fehlt noch“', /Neubau Testgasse/.test(await O.text('main .akte-head')) && /Was fehlt noch/.test(await O.text('main')))

  // ------------------------------------------------ 8. Handy
  await O.page.setViewportSize({ width: 390, height: 844 })
  for (const v of ['objektordner', 'lb-aussen', 'lb-technik', 'lb-winter']) {
    await O.view(v)
    check(`Handy 390 px ohne Querscrollen: ${v}`, await O.page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  }
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
await finish(browser, [server], errors)
