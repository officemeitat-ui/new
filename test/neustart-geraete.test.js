// Neu beginnen und andere Geräte (storage/data-service.js): ein Gerät, das vor dem Neubeginn geladen hat, merkt ihn beim
// Abgleich bzw. beim Speichern (Konflikt), speichert nichts mehr, verwirft Ungespeichertes von davor und meldet
// „neustart“ (die App lädt dann neu). Beim nächsten Start kommen Änderungen von vor dem Neubeginn nicht zurück.
// freeze(): das zurücksetzende Gerät speichert nichts mehr aus dem Arbeitsspeicher. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { DataService, DOC, MODULE_DOCS } from '../src/storage/data-service.js'
import { LocalDocStore } from '../src/storage/docstore-local.js'
import { CachedDocStore, memoryCache } from '../src/storage/offline.js'

function memoryStorage() {
  const map = new Map()
  return { getItem: (k) => (map.has(k) ? map.get(k) : null), setItem: (k, v) => map.set(k, String(v)), removeItem: (k) => map.delete(k), key: (i) => [...map.keys()][i], get length() { return map.size } }
}

/** „SharePoint“, das mehrere Geräte teilen; net.offline[Gerät] schaltet das Netz je Gerät ab. */
function remoteStore() {
  const inner = new LocalDocStore({ storage: memoryStorage() })
  const net = { offline: new Set() }
  const remote = (name) => {
    const guard = (fn) => async (...args) => {
      if (net.offline.has(name)) throw new TypeError('Failed to fetch')
      return fn(...args)
    }
    return {
      kind: 'sharepoint',
      label: 'SharePoint · Test',
      driveId: 'drive1',
      init: guard(async () => ({ site: 'Test' })),
      read: guard((p) => inner.read(p)),
      etagOf: guard((p) => inner.etagOf(p)),
      write: guard((p, d, e) => inner.write(p, d, e)),
      remove: guard((p) => inner.remove(p)),
      upload: guard(async (path) => ({ webUrl: `https://sp/${path}` })),
    }
  }
  return { remote, inner, net }
}

const seed = () => ({ version: 1, employees: [{ id: 'e1', name: 'Ana' }], objects: [{ id: 'o1', name: 'Kanzlei' }], tasks: [], absences: [], assignments: {}, overrides: {}, logs: {}, published: {}, skills: [], rules: {}, settings: {} })
const FZ = MODULE_DOCS.fahrzeuge.path

async function geraet(remote, cache = memoryCache()) {
  const events = []
  const store = new CachedDocStore(remote, cache)
  await store.init()
  const svc = new DataService(store, { debounceMs: 0, local: cache, onRemoteChange: (kind, changed) => events.push({ kind, changed }) })
  const data = await svc.load(seed)
  return { svc, data, cache, events, store }
}

/** Neubeginn wie ui/views/neustart.js: Fahrzeug-Änderungen leeren (mit eTag), Vermerk zuletzt in die Stammdaten. */
async function neubeginn(inner, at) {
  const fz = await inner.read(FZ)
  await inner.write(FZ, { ...fz.data, changes: [] }, fz.etag)
  const m = await inner.read(DOC.master)
  await inner.write(DOC.master, { ...m.data, settings: { ...(m.data.settings || {}), neustart: { at, by: 'Petra' } } }, m.etag)
}

test('anderes Gerät merkt den Neubeginn beim Abgleich, speichert nichts mehr und verwirft Ungespeichertes', async () => {
  const { remote, inner, net } = remoteStore()
  const A = await geraet(remote('A'))
  A.data.fahrzeuge = { vehicles: [{ id: 'v1', plate: 'S-1' }], workshops: [], changes: [{ id: 'r1', vehicleId: 'v1', km: 10 }], settings: {} }
  await A.svc.flush()
  const B = await geraet(remote('B'))
  assert.equal(B.data.fahrzeuge.changes.length, 1)
  // B ändert etwas ohne Netz: bleibt im Gerät vorgemerkt
  net.offline.add('B')
  B.data.fahrzeuge.changes.push({ id: 'r2', vehicleId: 'v1', km: 20 })
  await B.svc.flush()
  assert.equal(B.svc.status, 'offline')
  assert.equal((await B.cache.all('pending')).length, 1, 'Änderung im Gerät vorgemerkt')
  // inzwischen: Neubeginn auf dem Gerät A
  await neubeginn(inner, new Date(Date.now() + 1000).toISOString())
  // B wieder online, gleicht ab: merkt den Neubeginn vor dem Nachholen
  net.offline.delete('B')
  await B.svc.refresh()
  assert.deepEqual(
    B.events.map((e) => e.kind),
    ['neustart'],
  )
  assert.equal(B.events[0].changed[0].by, 'Petra')
  assert.deepEqual((await inner.read(FZ)).data.changes, [], 'nichts zurückgespeichert')
  assert.equal((await B.cache.all('pending')).length, 0, 'Ungespeichertes von davor verworfen')
  // eingefroren: weitere Änderungen werden nicht gespeichert
  B.data.fahrzeuge.changes.push({ id: 'r3', vehicleId: 'v1', km: 30 })
  B.svc.schedule()
  await B.svc.flush()
  assert.deepEqual((await inner.read(FZ)).data.changes, [])
  // nach dem Neuladen: frischer Stand, kein weiterer Neubeginn gemeldet
  const B2 = await geraet(remote('B'), B.cache)
  assert.deepEqual(B2.data.fahrzeuge.changes, [])
  await B2.svc.refresh()
  assert.deepEqual(B2.events, [])
})

test('Konflikt beim Speichern nach dem Neubeginn: kein Zusammenführen, sondern Neubeginn melden', async () => {
  const { remote, inner } = remoteStore()
  const A = await geraet(remote('A'))
  A.data.fahrzeuge = { vehicles: [{ id: 'v1', plate: 'S-1' }], workshops: [], changes: [{ id: 'r1', vehicleId: 'v1', km: 10 }], settings: {} }
  await A.svc.flush()
  const B = await geraet(remote('B'))
  await neubeginn(inner, new Date().toISOString())
  B.data.fahrzeuge.changes.push({ id: 'r2', vehicleId: 'v1', km: 20 })
  await B.svc.flush().catch(() => {})
  assert.deepEqual((await inner.read(FZ)).data.changes, [], 'alte Änderung nicht in die geleerte Datei')
  assert.ok(B.events.some((e) => e.kind === 'neustart'))
  assert.ok(B.svc.frozen)
})

test('Start mit vorgemerkten Änderungen von vor dem Neubeginn: kommen nicht zurück', async () => {
  const { remote, inner, net } = remoteStore()
  const A = await geraet(remote('A'))
  A.data.fahrzeuge = { vehicles: [{ id: 'v1', plate: 'S-1' }], workshops: [], changes: [], settings: {} }
  await A.svc.flush()
  const cache = memoryCache()
  const B = await geraet(remote('B'), cache)
  net.offline.add('B')
  B.data.fahrzeuge.changes.push({ id: 'alt', vehicleId: 'v1', km: 5 })
  await B.svc.flush()
  assert.equal((await cache.all('pending')).length, 1)
  // Gerät B wird geschlossen; Neubeginn auf A; B startet mit Netz neu
  await neubeginn(inner, new Date(Date.now() + 1000).toISOString())
  net.offline.delete('B')
  const B2 = await geraet(remote('B'), cache)
  assert.deepEqual(B2.data.fahrzeuge.changes, [], 'vorgemerkte Änderung von davor verworfen')
  assert.equal((await cache.all('pending')).length, 0)
  assert.equal(B2.svc.restored, 0)
})

test('freeze: das zurücksetzende Gerät speichert nichts mehr aus dem Arbeitsspeicher', async () => {
  const { remote, inner } = remoteStore()
  const A = await geraet(remote('A'))
  A.data.fahrzeuge = { vehicles: [{ id: 'v1', plate: 'S-1' }], workshops: [], changes: [], settings: {} }
  await A.svc.flush()
  A.svc.freeze()
  A.data.fahrzeuge.changes.push({ id: 'r9', vehicleId: 'v1', km: 1 })
  A.svc.schedule()
  assert.equal(A.svc.timer, null)
  await A.svc.flush()
  await A.svc.flushNow()
  assert.deepEqual((await inner.read(FZ)).data.changes, [])
  assert.deepEqual(await A.svc.refresh(), [])
})
