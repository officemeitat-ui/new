// Verschlüsselte Kopie im Gerät (storage/geraet-verschluesselung.js): docs, pending und blobs liegen verschlüsselt im
// Speicher, lesen liefert den Klartext, alte unverschlüsselte Einträge bleiben lesbar, Abmelden behält den Schlüssel.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { webcrypto } from 'node:crypto'
import { memoryCache } from '../src/storage/offline.js'
import { encryptedCache, isSealed, KEY_ID, plainCount } from '../src/storage/geraet-verschluesselung.js'

test('verschlüsselt docs, pending, blobs; meta bleibt lesbar', async () => {
  const inner = memoryCache()
  const c = encryptedCache(inner, { crypto: webcrypto })
  const doc = { data: { employees: [{ name: 'Erika Beispiel', iban: 'AT00 0000' }] }, etag: 'e1', modifiedAt: null }
  await c.put('docs', 'Plan/a.json', doc)
  await c.put('pending', 'Plan/a.json', { doc: doc.data, base: null, etag: 'e1' })
  await c.put('meta', 'init', { driveId: 'd1' })
  const raw = await inner.get('docs', 'Plan/a.json')
  assert.ok(isSealed(raw), 'verschlüsselt abgelegt')
  assert.ok(!JSON.stringify(raw).includes('Erika'), 'kein Klartext')
  assert.deepEqual(await c.get('docs', 'Plan/a.json'), doc)
  assert.deepEqual((await c.all('pending'))[0][1].doc, doc.data)
  assert.deepEqual(await inner.get('meta', 'init'), { driveId: 'd1' }, 'meta im Klartext')
  assert.deepEqual(await c.status(), { aktiv: true, grund: '' })
  assert.equal(await plainCount(inner), 0)
})

test('Fotos: Inhalt verschlüsselt, Blob zurück mit Typ', async () => {
  const inner = memoryCache()
  const c = encryptedCache(inner, { crypto: webcrypto })
  await c.put('blobs', 'Fotos/x.jpg', { blob: new Blob(['GEHEIMES-FOTO'], { type: 'image/jpeg' }), type: 'image/jpeg', at: '2026-11-01' })
  const raw = await inner.get('blobs', 'Fotos/x.jpg')
  assert.ok(isSealed(raw) && raw.bdata && !raw.blob)
  assert.ok(!Buffer.from(raw.bdata).toString().includes('GEHEIM'))
  const back = await c.get('blobs', 'Fotos/x.jpg')
  assert.equal(back.type, 'image/jpeg')
  assert.equal(back.blob.type, 'image/jpeg')
  assert.equal(await back.blob.text(), 'GEHEIMES-FOTO')
  assert.equal((await c.all('blobs')).length, 1)
})

test('alte Einträge lesbar, Abmelden behält Schlüssel, fremder Schlüssel: nicht vorhanden', async () => {
  const inner = memoryCache()
  await inner.put('docs', 'alt.json', { data: { a: 1 }, etag: 'x' })
  const c = encryptedCache(inner, { crypto: webcrypto })
  assert.deepEqual(await c.get('docs', 'alt.json'), { data: { a: 1 }, etag: 'x' })
  assert.equal(await plainCount(inner), 1)
  await c.put('pending', 'p.json', { doc: { b: 2 } })
  await c.put('meta', 'init', { driveId: 'd' })
  await c.clear('meta')
  assert.equal(await inner.get('meta', 'init'), undefined)
  assert.ok(await inner.get('meta', KEY_ID), 'Schlüssel bleibt')
  // neue Hülle (Neuladen) liest mit dem gemerkten Schlüssel
  assert.deepEqual(await encryptedCache(inner, { crypto: webcrypto }).get('pending', 'p.json'), { doc: { b: 2 } })
  // Schlüssel weg: Eintrag gilt als nicht vorhanden, all lässt ihn aus
  await inner.del('meta', KEY_ID)
  const d = encryptedCache(inner, { crypto: webcrypto })
  assert.equal(await d.get('pending', 'p.json'), undefined)
  assert.deepEqual(await d.all('pending'), [])
  assert.ok(!(await d.all('meta')).some(([k]) => k === KEY_ID), 'Schlüssel nie in all(meta)')
})

test('ohne Web Crypto: unverschlüsselt mit Grund', async () => {
  const inner = memoryCache()
  const c = encryptedCache(inner, { crypto: {} })
  await c.put('docs', 'a.json', { data: 1 })
  assert.deepEqual(await inner.get('docs', 'a.json'), { data: 1 })
  const st = await c.status()
  assert.equal(st.aktiv, false)
  assert.match(st.grund, /Web Crypto/)
})
