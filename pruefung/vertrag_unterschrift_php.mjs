// Online-Unterschrift eines Kundenvertrags (kunden.php, Angebot mit art „vertrag“) und Indexzahlen (vpi.php) gegen den
// eingebauten PHP-Server mit eigenem Ordner (KUNDEN_ORDNER):
//  1. Fassung 1 des Vertrags wie aus der App übertragen (signPayload) und PDF hochladen.
//  2. Als Kunde: Seite „Vertrag … unterschreiben“, Monatswert, PDF; ohne Unterschrift → Hinweis; mit Unterschrift →
//     „Unterschrieben“. Handy 390 px ohne Querscrollen.
//  3. App: aktion=annahmen liefert die Unterschrift; newSignatures/signatureOf/applySignature hängen sie an Fassung 1
//     (Prüfsumme des PDF stimmt).
//  4. vpi.php mit einer Datei im Format von Statistik Austria (VPI_QUELLE) → parseVpi; ohne Quelle 502.
// Port 19887 (kunden.php) und 19888 (vpi.php ohne Quelle).
import { spawn } from 'node:child_process'
import { createHash } from 'node:crypto'
import { mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { chromium, check, finish, wait, R, P } from './ablauf-lib.mjs'

const PORT = 19887
const PORT2 = 19888
const dir = join(P, 'vertrag-php')
rmSync(dir, { recursive: true, force: true })
mkdirSync(dir, { recursive: true })
const KEY = 'v'.repeat(40)
const TOKEN = 'Vt12Ab34Cd56Ef78Gh90'
writeFileSync(join(dir, 'kundenbereich.json'), JSON.stringify({ version: 1, schluessel: KEY, adresse: `http://127.0.0.1:${PORT}/` }))
const csv = join(dir, 'vpi.csv')
writeFileSync(csv, ['C-VPIZR-0;C-VPI5-0;F-VPIGEW;F-VPIMZ;F-VPIMZVM;F-VPIMZVJM', 'VPIZR-202509;VPI5-0;100;131,2;0,4;4,0', 'VPIZR-202509;VPI5-01;11,8;140,5;0,1;3,1', 'VPIZR-202510;VPI5-0;100;131,6;0,3;4,0'].join('\n'))
const php = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', R], { env: { ...process.env, KUNDEN_ORDNER: dir, VPI_QUELLE: csv, TMPDIR: dir }, stdio: 'ignore' })
const php2 = spawn('php', ['-S', `127.0.0.1:${PORT2}`, '-t', R], { env: { ...process.env, VPI_QUELLE: join(dir, 'gibt-es-nicht.csv'), TMPDIR: join(dir, 'leer') }, stdio: 'ignore' })
mkdirSync(join(dir, 'leer'), { recursive: true })
await wait(1200)
const browser = await chromium.launch()
const errors = []
const pdf = Buffer.from(`%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\n% Vertrag ${'x'.repeat(200)}\ntrailer<</Root 1 0 R>>\n%%EOF\n`)
try {
  const { addVersion, contractSnapshot, newSignatures, signatureOf, applySignature, signPayload, parseVpi } = await import('../src/core/vertrag-online.js')
  const contract = { id: 'k1', no: 'V-2026-007', customerId: 'c1', title: 'Unterhaltsreinigung Büro', start: '2026-12-01', notice: { n: 3, unit: 'monat' }, term: 'quartal', clause: 'vpi' }
  const recurring = [{ id: 'r1', contractId: 'k1', interval: 'monat', lines: [{ id: 'l1', text: 'Unterhaltsreinigung', qty: 1, price: 1000, vat: 20 }] }]
  const { contract: c1, version } = addVersion(contract, contractSnapshot(contract, { recurring, customerName: 'Kanzlei Muster' }), { at: '2026-11-29T10:00:00Z', by: 'Petra' })
  const sha = createHash('sha256').update(pdf).digest('hex')
  const api = async (aktion, { body, raw, query = '' } = {}) => {
    const r = await fetch(`http://127.0.0.1:${PORT}/kunden.php?aktion=${aktion}${query}`, { method: 'POST', headers: { 'X-Schluessel': KEY, 'Content-Type': raw ? 'application/pdf' : 'application/json' }, body: raw || JSON.stringify(body) })
    return { status: r.status, json: await r.json().catch(() => null) }
  }
  // ------------------------------------------------ 1. Übertragen
  const id = 'an0123456789'
  const payload = signPayload({ contract: c1, version, id, hash: createHash('sha256').update(TOKEN).digest('hex'), sig: sha.slice(0, 32), customerName: 'Kanzlei Muster', validUntil: '2099-12-31', fileName: 'Vertrag_V-2026-007_Fassung-1.pdf' })
  let r = await api('angebot', { body: payload })
  check('Vertrag übertragen, PDF fehlt noch', r.status === 200 && r.json?.pdf === true, JSON.stringify(r.json))
  r = await api('angebot-datei', { raw: pdf, query: `&angebot=${id}` })
  check('PDF hochgeladen (Prüfsumme)', r.status === 200 && r.json?.sha256 === sha, JSON.stringify(r.json))

  // ------------------------------------------------ 2. Als Kunde
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } })
  const page = await ctx.newPage()
  page.on('pageerror', (e) => errors.push(String(e)))
  await page.goto(`http://127.0.0.1:${PORT}/kunden.php?a=${TOKEN}`)
  const t = await page.textContent('main')
  check('Seite: Vertrag unterschreiben, Monatlich, PDF', /Vertrag V-2026-007/.test(t) && /Vertrag unterschreiben/.test(t) && /Monatlich/.test(t) && /Vertrag als PDF/.test(t) && !/Angebot annehmen/.test(t), t.replace(/\s+/g, ' ').slice(0, 400))
  check('Handy 390 px: ohne Querscrollen', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1))
  await page.fill('#a-name', 'Mag. Eva Muster')
  await page.fill('#a-funktion', 'Geschäftsführung')
  await page.check('input[name="zustimmung"]')
  await page.click('button[type="submit"]')
  await page.waitForLoadState('load')
  check('Ohne Unterschrift: Hinweis', /Bitte unterschreiben Sie im Feld/.test(await page.textContent('main')))
  // Unterschrift zeichnen
  await page.waitForSelector('.unterschrift canvas')
  await page.locator('.unterschrift canvas').scrollIntoViewIfNeeded()
  const box = await page.locator('.unterschrift canvas').boundingBox()
  await page.mouse.move(box.x + 20, box.y + box.height / 2)
  await page.mouse.down()
  for (let i = 1; i <= 10; i++) await page.mouse.move(box.x + 20 + i * 20, box.y + box.height / 2 + (i % 2 ? -15 : 15))
  await page.mouse.up()
  await page.fill('#a-name', 'Mag. Eva Muster')
  await page.fill('#a-funktion', 'Geschäftsführung')
  await page.check('input[name="zustimmung"]')
  await page.click('button[type="submit"]')
  await page.waitForLoadState('load')
  const done = `${(await page.$('.fehler')) ? `Fehler: ${await page.textContent('.fehler')} ` : ''}${await page.textContent('main')}`
  check('Unterschrieben', /Unterschrieben/.test(done) && /Ihre Unterschrift ist bei uns eingegangen/.test(done) && /Mag. Eva Muster/.test(done), done.replace(/\s+/g, ' ').slice(0, 400))
  await ctx.close()

  // ------------------------------------------------ 3. App übernimmt
  r = await api('annahmen', { body: {} })
  const list = r.json?.annahmen || []
  const online = { ...c1, online: { id, v: 1, pdfSha256: sha } }
  const found = newSignatures(list, [online])
  check('Annahmen: Unterschrift zum Vertrag', found.length === 1 && found[0].entry.annahme.name === 'Mag. Eva Muster' && !!found[0].entry.annahme.unterschrift, JSON.stringify(list).slice(0, 300))
  if (found.length) {
    const sig = signatureOf(found[0].entry, online)
    const signed = applySignature(online, sig)
    check('An Fassung 1, Prüfsumme des PDF stimmt', signed.versions[0].signed?.pdfOk === true && signed.signed?.v === 1 && sig.signature === true, JSON.stringify(sig))
  }

  // ------------------------------------------------ 4. vpi.php
  const v = await fetch(`http://127.0.0.1:${PORT}/vpi.php`).then((x) => x.json())
  const parsed = parseVpi(v.csv || '')
  check('vpi.php: Datei von Statistik Austria, Gesamtindex gelesen', parsed.values['2025-09'] === 131.2 && parsed.values['2025-10'] === 131.6 && parsed.count === 2, JSON.stringify(v).slice(0, 200))
  const bad = await fetch(`http://127.0.0.1:${PORT2}/vpi.php`)
  check('vpi.php ohne Quelle: 502 mit Hinweis', bad.status === 502 && /nicht erreichbar/.test((await bad.json()).fehler || ''))
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
php.kill()
php2.kill()
await finish(browser, [], errors)
