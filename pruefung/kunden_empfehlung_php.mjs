// Weiterempfehlen im Kundenbereich (kunden.php) gegen den eingebauten PHP-Server mit eigenem Ordner (KUNDEN_ORDNER):
//  1. Link mit „Weiterempfehlen“ (linkPayload aus der App); als Kunde: Abschnitt „Weiterempfehlen“ mit Text aus den
//     Einstellungen; ohne Häkchen „einverstanden“ → Hinweis; ausgefüllt → „Danke“, Eintrag mit Stand „eingegangen“.
//  2. App: aktion=empfehlungen liefert die Empfehlung; newWebReferrals/referralFromWeb machen daraus eine Empfehlung;
//     empfehlung-status meldet „übernommen“ und Stand „Angebot“ → Kontaktdaten am Webspace gelöscht, Kunde sieht den Stand.
//  3. Ohne den Schalter am Link: kein Abschnitt, Absenden abgewiesen (403). Handy 390 px ohne Querscrollen.
// Port 19910.
import { spawn } from 'node:child_process'
import { createHash } from 'node:crypto'
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { chromium, check, finish, wait, R, P } from './ablauf-lib.mjs'

const PORT = 19910
const dir = join(P, 'kunden-empfehlung-php')
rmSync(dir, { recursive: true, force: true })
mkdirSync(dir, { recursive: true })
const KEY = 'e'.repeat(40)
const TOKEN = 'Em12Ab34Cd56Ef78Gh90'
writeFileSync(join(dir, 'kundenbereich.json'), JSON.stringify({ version: 1, schluessel: KEY, adresse: `http://127.0.0.1:${PORT}/`, empfehlung: { text: 'Empfehlen Sie uns weiter – wir bedanken uns mit 100 € Gutschrift.' } }))
const php = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', R], { env: { ...process.env, KUNDEN_ORDNER: dir }, stdio: 'ignore' })
await wait(1200)
const browser = await chromium.launch()
const errors = []
try {
  const { linkPayload } = await import('../src/core/customer-portal.js')
  const { newWebReferrals, referralFromWeb, webReferralStatus } = await import('../src/core/empfehlungen.js')
  const hash = createHash('sha256').update(TOKEN).digest('hex')
  const objectsById = new Map([['o1', { id: 'o1', name: 'Büro Muster', address: 'Musterstraße 1' }]])
  const link = (on) => ({ id: 'kb0123456789', token: TOKEN, title: 'Büro Muster', objectIds: ['o1'], show: { nachweise: false, winter: false, leistungen: false, termine: false, reklamation: false, empfehlung: on } })
  const api = async (aktion, body) => {
    const r = await fetch(`http://127.0.0.1:${PORT}/kunden.php?aktion=${aktion}`, { method: 'POST', headers: { 'X-Schluessel': KEY, 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) })
    return { status: r.status, json: await r.json().catch(() => null) }
  }
  let r = await api('speichern', { links: [linkPayload({ link: link(true), hash, objectsById })], entfernen: [] })
  check('Link übertragen', r.status === 200, JSON.stringify(r.json))

  // ------------------------------------------------ 1. als Kunde
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } })
  const page = await ctx.newPage()
  page.on('pageerror', (e) => errors.push(String(e)))
  await page.goto(`http://127.0.0.1:${PORT}/kunden.php?k=${TOKEN}`)
  const sec = page.locator('#empfehlung')
  check('Abschnitt „Weiterempfehlen“ mit Text aus den Einstellungen', /Weiterempfehlen/.test(await sec.textContent()) && /100 € Gutschrift/.test(await sec.textContent()))
  await page.fill('#e-firma', 'Kanzlei Beispiel')
  await page.fill('#e-tel', '0662 123456')
  await page.fill('#e-von', 'Max Kunde')
  await wait(3200) // Mindestzeit zum Ausfüllen
  // Häkchen fehlt: Browser verhindert das Absenden (required); serverseitig prüfen wir das direkt
  await page.evaluate(() => document.querySelector('#empfehlung input[name="einverstanden"]').removeAttribute('required'))
  await page.click('#empfehlung button[type="submit"]')
  await page.waitForLoadState('load')
  check('ohne Einverständnis: Hinweis', /einverstanden ist/.test(await page.locator('#empfehlung .fehler').textContent().catch(() => '')))
  await wait(3200)
  await page.check('#empfehlung input[name="einverstanden"]')
  await page.fill('#e-text', 'Büro mit 300 m²')
  await page.click('#empfehlung button[type="submit"]')
  await page.waitForURL(/empfohlen=1/)
  const after = await page.locator('#empfehlung').textContent()
  check('Danke, Eintrag mit Stand „eingegangen“', /Danke für Ihre Empfehlung/.test(after) && /Kanzlei Beispiel/.test(after) && /eingegangen/.test(after), after.slice(0, 300))
  check('Handy 390 px ohne Querscrollen', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))

  // ------------------------------------------------ 2. App holt ab
  r = await api('empfehlungen')
  const web = r.json?.empfehlungen || []
  check('aktion=empfehlungen: eine Empfehlung mit Kontakt', web.length === 1 && web[0].telefon === '0662 123456' && web[0].von === 'Max Kunde' && web[0].link === 'kb0123456789', JSON.stringify(web))
  const fresh = newWebReferrals(web, [])
  const ref = referralFromWeb(fresh[0], { id: 'emp1', customerId: 'c1', today: '2026-12-01' })
  check('in der App: Empfehlung mit Kunde und Kontakt', ref.leadName === 'Kanzlei Beispiel' && /0662 123456/.test(ref.leadContact) && ref.note === 'Büro mit 300 m²')
  const updates = webReferralStatus([{ ...ref, caseId: 'f1' }], () => ({ stage: 'angebot' }))
  r = await api('empfehlung-status', { uebernommen: [ref.webId], updates })
  check('Übernahme und Stand gemeldet', r.status === 200 && r.json.aktualisiert === 2, JSON.stringify(r.json))
  const stored = JSON.parse(readFileSync(join(dir, 'kundenbereich', 'empfehlungen.json'), 'utf8'))
  check('am Webspace nur noch Firma, Datum, Stand (Kontakt gelöscht)', stored.length === 1 && !('telefon' in stored[0]) && !('text' in stored[0]) && stored[0].firma === 'Kanzlei Beispiel' && stored[0].status === 'angebot', JSON.stringify(stored[0]))
  check('neu abholen: nichts Neues', newWebReferrals((await api('empfehlungen')).json.empfehlungen, [ref]).length === 0)
  await page.goto(`http://127.0.0.1:${PORT}/kunden.php?k=${TOKEN}`)
  check('Kunde sieht den Stand „Angebot gesendet“', /Angebot gesendet/.test(await page.locator('#empfehlung').textContent()))

  // ------------------------------------------------ 3. Schalter aus
  r = await api('speichern', { links: [linkPayload({ link: link(false), hash, objectsById })], entfernen: [] })
  await page.goto(`http://127.0.0.1:${PORT}/kunden.php?k=${TOKEN}`)
  check('ohne Schalter: kein Abschnitt', (await page.locator('#empfehlung').count()) === 0)
  const post = await fetch(`http://127.0.0.1:${PORT}/kunden.php?aktion=empfehlen`, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Origin: `http://127.0.0.1:${PORT}` }, body: `k=${TOKEN}&firma=X&telefon=0662&von=Y&einverstanden=1` })
  check('ohne Schalter: Absenden abgewiesen (403)', post.status === 403, `${post.status}`)
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
php.kill()
await finish(browser, [], errors)
