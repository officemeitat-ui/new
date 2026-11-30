// Hinweis zur Bankverbindung im Kundenbereich (kunden.php) gegen den eingebauten PHP-Server mit eigenem Ordner:
//  1. Offene Rechnung (invoiceEntry aus der App, Einstellung bankNotice Standard) → bei den Zahlungsdaten steht
//     „Unsere Bankverbindung ändert sich nie per E-Mail …“.
//  2. Einstellung leer → kein Hinweis. Handy 390 px ohne Querscrollen.
// Port 19914.
import { spawn } from 'node:child_process'
import { createHash } from 'node:crypto'
import { mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { chromium, check, finish, wait, R, P } from './ablauf-lib.mjs'

const PORT = 19914
const dir = join(P, 'kunden-bankhinweis-php')
rmSync(dir, { recursive: true, force: true })
mkdirSync(dir, { recursive: true })
const KEY = 'b'.repeat(40)
const TOKEN = 'Bh12Ab34Cd56Ef78Gh90'
writeFileSync(join(dir, 'kundenbereich.json'), JSON.stringify({ version: 1, schluessel: KEY, adresse: `http://127.0.0.1:${PORT}/` }))
const php = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', R], { env: { ...process.env, KUNDEN_ORDNER: dir }, stdio: 'ignore' })
await wait(1200)
const browser = await chromium.launch()
const errors = []
try {
  const { linkPayload } = await import('../src/core/customer-portal.js')
  const { invoiceEntry } = await import('../src/core/customer-invoices.js')
  const { BANK_NOTICE, finalize } = await import('../src/core/invoicing.js')
  const today = new Date().toISOString().slice(0, 10)
  const SETTINGS = { sender: { name: 'Gebäudereinigung Beispiel GmbH', address: 'Musterstraße 1\n5020 Salzburg', uid: 'ATU12345678' }, bank: { iban: 'AT611904300234573201', bic: 'BKAUATWW', name: 'Beispielbank' }, paymentDays: 14 }
  const draft = { id: 'r1', kind: 'rechnung', date: today, serviceFrom: today, dueDate: today, customerId: 'c1', recipient: { name: 'Hausverwaltung Beispiel GmbH', address: 'Ringstraße 2\n5020 Salzburg' }, lines: [{ id: 'l1', text: 'Unterhaltsreinigung', qty: 1, unit: 'Pausch.', price: 980, vat: 20 }] }
  const inv = finalize(draft, [], SETTINGS)
  const hash = createHash('sha256').update(TOKEN).digest('hex')
  const objectsById = new Map([['o1', { id: 'o1', name: 'Büro Muster', address: 'Musterstraße 1' }]])
  const link = { id: 'kb0123456789', token: TOKEN, title: 'Büro Muster', objectIds: ['o1'], show: { nachweise: false, winter: false, leistungen: false, termine: false, reklamation: false, rechnungen: true }, invoices: { customerIds: ['c1'], months: 13 } }
  const api = async (aktion, body, extra = '', type = 'application/json') => {
    const r = await fetch(`http://127.0.0.1:${PORT}/kunden.php?aktion=${aktion}${extra}`, { method: 'POST', headers: { 'X-Schluessel': KEY, 'Content-Type': type }, body })
    return { status: r.status, json: await r.json().catch(() => null) }
  }
  const pdf = Buffer.from(`%PDF-1.4\n${'%'.repeat(300)}\n%%EOF\n`)
  const publish = async (settings) => {
    const entry = invoiceEntry(inv, [inv], { today, settings, sig: 'a'.repeat(32) })
    const r = await api('speichern', JSON.stringify({ links: [linkPayload({ link, hash, objectsById, rechnungen: [entry] })], entfernen: [] }))
    const up = await api('datei', pdf, `&link=${link.id}&datei=${encodeURIComponent(entry.datei)}`, 'application/pdf')
    return { r, up, entry }
  }
  let res = await publish(SETTINGS)
  check('Link und PDF übertragen', res.r.status === 200 && res.up.status === 200, JSON.stringify([res.r.json, res.up.json]))
  check('App: Hinweis in den Zahlungsdaten', res.entry.zahlung?.hinweis === BANK_NOTICE, JSON.stringify(res.entry.zahlung))

  // ------------------------------------------------ 1. als Kunde
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } })
  const page = await ctx.newPage()
  page.on('pageerror', (e) => errors.push(String(e)))
  await page.goto(`http://127.0.0.1:${PORT}/kunden.php?k=${TOKEN}`)
  await page.waitForSelector('.zahlen', { timeout: 15000 })
  const box = await page.innerText('.zahlen')
  check('Kundenbereich: IBAN und Hinweis', /AT61 1904 3002 3457 3201/.test(box) && box.includes('Unsere Bankverbindung ändert sich nie per E-Mail'), box.slice(0, 300))
  const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
  check('Handy 390 px ohne Querscrollen', over <= 1, `${over}px`)

  // ------------------------------------------------ 2. abgeschaltet
  res = await publish({ ...SETTINGS, bankNotice: '' })
  await page.reload()
  await page.waitForSelector('.zahlen', { timeout: 15000 })
  check('Einstellung leer: kein Hinweis', !(await page.innerText('.zahlen')).includes('nie per E-Mail'))
  await ctx.close()
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
php.kill()
await finish(browser, [], errors)
