// Fehlerprotokoll (core/fehler.js): Text unkenntlich machen, Netz- und Fremdfehler übergehen, Stelle und Gerät kurz,
// gleiche Fehler zählen, Bericht. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { addError, deviceLabel, errorEntry, errorReport, ignoreError, maskText, recentErrors, sourceOf } from '../src/core/fehler.js'

test('unkenntlich: E-Mail, IBAN, SV-Nummer; Steuerzeichen; Länge', () => {
  assert.equal(maskText('Fehler bei erika.beispiel@firma.at, IBAN AT61 1904 3002 3457 3201'), 'Fehler bei [E-Mail], IBAN AT[Ziffern]')
  assert.equal(maskText('SV 1234 010180'), 'SV [Ziffern]')
  assert.equal(maskText('a\u0000b'), 'a b')
  assert.equal(maskText('x'.repeat(600)).length, 500)
})

test('übergehen: Netz, Erweiterungen, fremde Skripte, Abbruch', () => {
  for (const message of ['Failed to fetch', 'NetworkError when attempting to fetch resource.', 'Script error.', 'ResizeObserver loop limit exceeded', 'AbortError: The user aborted a request.', ''])
    assert.ok(ignoreError({ message }), message)
  assert.ok(ignoreError({ message: 'x is undefined', source: 'chrome-extension://abc/content.js' }))
  assert.ok(!ignoreError({ message: "Cannot read properties of undefined (reading 'id')" }))
})

test('Stelle, Gerät, Eintrag, zusammenfassen, Bericht', () => {
  assert.equal(sourceOf({ stack: 'TypeError: x\n    at render (https://app.cleanos.at/app/app-AB12.js?v=1:120:33)\n    at y' }), 'app-AB12.js:120')
  assert.equal(sourceOf({ source: 'https://app.cleanos.at/app/chunk-x.js?v=2', line: 7 }), 'chunk-x.js:7')
  assert.equal(deviceLabel('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36'), 'Android · Chrome 131')
  assert.equal(deviceLabel('Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1'), 'iPhone · Safari 18')
  assert.equal(deviceLabel('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0'), 'Windows · Edge 131')
  const a = errorEntry({ message: 'Fehler für test@firma.at', stack: 'at f (https://x/app/a.js:3:1)', view: 'week', version: 'AB12', device: 'Android · Chrome 131', at: '2026-11-29T10:00:00.000Z' })
  assert.deepEqual(a, { at: '2026-11-29T10:00:00.000Z', meldung: 'Fehler für [E-Mail]', quelle: 'a.js:3', ansicht: 'week', version: 'AB12', geraet: 'Android · Chrome 131', anzahl: 1, gemeldet: false })
  let list = addError([], a)
  list = addError(list.map((e) => ({ ...e, gemeldet: true })), { ...a, at: '2026-11-29T10:05:00.000Z' })
  assert.deepEqual([list.length, list[0].anzahl, list[0].gemeldet, list[0].at], [1, 2, false, '2026-11-29T10:05:00.000Z'], 'gleicher Fehler zählt mit, wird neu gemeldet')
  list = addError(list, { ...a, at: '2026-11-29T11:00:00.000Z' })
  assert.equal(list.length, 2, 'später: neuer Eintrag')
  let many = []
  for (let i = 0; i < 60; i++) many = addError(many, { ...a, meldung: `F${i}` })
  assert.equal(many.length, 50)
  assert.equal(many[0].meldung, 'F10')
  assert.equal(recentErrors(list, 7, Date.parse('2026-12-10T00:00:00Z')).length, 0)
  assert.equal(recentErrors(list, 7, Date.parse('2026-11-30T00:00:00Z')).length, 2)
  assert.match(errorReport(list), /Fehler für \[E-Mail\] \(2×\)\n {4}a\.js:3 · Ansicht week · Version AB12 · Android · Chrome 131/)
})
