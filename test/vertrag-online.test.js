// Verträge digital (core/vertrag-online.js): Fassungen mit Vergleich, Monatswert, Online-Unterschrift (Kopfdaten für
// kunden.php, Unterschrift übernehmen, nur passende Fassung), Indexzahlen aus der Open-Data-Datei von Statistik Austria und
// aus einfachen Zeilen, PDF-Aufbau. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { addVersion, applySignature, contractSnapshot, monthOf, monthlyOf, newSignatures, parseVpi, signCheck, signPayload, signValidUntil, signatureOf, versionChanges, versionNeeded, vpiChanges } from '../src/core/vertrag-online.js'
import { clauseText, contractDocument, contractPdfName } from '../src/export/vertrag-pdf.js'

const contract = { id: 'k1', no: 'V-2026-007', customerId: 'c1', title: 'Unterhaltsreinigung Büro', start: '2026-12-01', minMonths: 12, renewMonths: 12, notice: { n: 3, unit: 'monat' }, term: 'quartal', clause: 'vpi', scope: 'Büro 2× wöchentlich', objectIds: ['o1'] }
const recurring = [
  { id: 'r1', contractId: 'k1', interval: 'monat', lines: [{ id: 'l1', type: 'item', text: 'Unterhaltsreinigung', qty: 1, unit: 'Pauschale', price: 1000, vat: 20 }] },
  { id: 'r2', contractId: 'k1', interval: 'quartal', lines: [{ id: 'l2', text: 'Glasreinigung', qty: 1, price: 300, vat: 20 }] },
  { id: 'r3', contractId: 'anderer', interval: 'monat', lines: [{ id: 'l3', text: 'X', qty: 1, price: 999, vat: 20 }] },
]
const snap = (c = contract) => contractSnapshot(c, { recurring, customerName: 'Kanzlei Muster', objectName: (id) => ({ o1: 'Büro Schallmoos' })[id] })

test('Fassung: Stand der Bedingungen, neue Fassung nur bei Änderung, Vergleich', () => {
  const s1 = snap()
  assert.deepEqual(s1.objects, ['Büro Schallmoos'])
  assert.deepEqual(s1.lines.map((l) => [l.text, l.price, l.interval]), [['Unterhaltsreinigung', 1000, 'monat'], ['Glasreinigung', 300, 'quartal']])
  const a = addVersion(contract, s1, { at: '2026-11-29T10:00:00Z', by: 'Petra', reason: 'angelegt' })
  assert.ok(a.added)
  assert.equal(a.version.v, 1)
  assert.ok(!versionNeeded(a.contract, snap()), 'gleiche Bedingungen: keine neue Fassung')
  assert.equal(addVersion(a.contract, snap()).added, false)
  const changed = { ...a.contract, notice: { n: 6, unit: 'monat' }, scope: 'Büro 3× wöchentlich' }
  const b = addVersion(changed, snap(changed), { at: '2026-11-30T10:00:00Z', by: 'Petra', reason: 'geändert' })
  assert.equal(b.version.v, 2)
  assert.deepEqual(versionChanges(a.version.data, b.version.data).map((d) => [d.label, d.from, d.to]), [['Kündigungsfrist', '3 Monate', '6 Monate'], ['Leistungsumfang', 'Büro 2× wöchentlich', 'Büro 3× wöchentlich']])
})

test('Monatswert: Quartalszeilen auf den Monat umgelegt, mit Umsatzsteuer', () => {
  assert.deepEqual(monthlyOf(snap()), { net: 1100, vat: 220, gross: 1320 })
  assert.deepEqual(monthlyOf({ lines: [], volume: 500 }), { net: 500, vat: 0, gross: 500 })
})

test('Online-Unterschrift: Prüfung, Kopfdaten, Übernahme nur für die übertragene Fassung', () => {
  assert.match(signCheck({ ...contract, customerId: '' }, { today: '2026-11-29' }).reason, /keinen Kunden/)
  assert.match(signCheck(contract, { today: '2026-11-29' }).reason, /Fassung festhalten/)
  const { contract: c1, version } = addVersion(contract, snap(), { at: '2026-11-29T10:00:00Z', by: 'Petra' })
  assert.ok(signCheck(c1, { today: '2026-11-29', version }).ok)
  assert.equal(signValidUntil('2026-11-29'), '2026-12-29')
  const p = signPayload({ contract: c1, version, id: 'an0123456789', hash: 'h'.repeat(64), sig: 'a'.repeat(32), customerName: 'Kanzlei Muster', validUntil: '2026-12-29', fileName: contractPdfName(c1, version) })
  assert.deepEqual([p.art, p.nummer, p.brutto, p.gueltigBis, p.name], ['vertrag', 'V-2026-007 · Fassung 1', 1320, '2026-12-29', 'Vertrag_V-2026-007_Fassung-1.pdf'])
  const online = { ...c1, online: { id: 'an0123456789', v: 1, pdfSha256: 'f'.repeat(64) } }
  const entry = { id: 'an0123456789', annahme: { zeit: 1764410400, name: 'Mag. Eva Muster', funktion: 'Geschäftsführung', unterschrift: 'M1,1L2,2', pdfSha256: 'f'.repeat(64) } }
  const found = newSignatures([entry, { id: 'an9999999999', annahme: { name: 'x' } }, { id: 'kaputt', annahme: {} }], [online])
  assert.equal(found.length, 1)
  const sig = signatureOf(entry, online)
  assert.deepEqual([sig.name, sig.role, sig.signature, sig.pdfOk, sig.v], ['Mag. Eva Muster', 'Geschäftsführung', true, true, 1])
  const signed = applySignature(online, sig)
  assert.equal(signed.versions[0].signed.name, 'Mag. Eva Muster')
  assert.deepEqual(signed.signed, { v: 1, at: sig.at, name: 'Mag. Eva Muster', role: 'Geschäftsführung', via: 'online' })
  assert.match(signed.history.at(-1).text, /Fassung 1 online unterschrieben von Mag. Eva Muster \(Geschäftsführung\)/)
  assert.deepEqual(newSignatures([entry], [signed]), [], 'schon unterschrieben: nicht noch einmal')
  assert.match(signCheck(signed, { today: '2026-11-29' }).reason, /schon unterschrieben/)
  assert.equal(signatureOf({ ...entry, annahme: { ...entry.annahme, pdfSha256: 'e'.repeat(64) } }, online).pdfOk, false)
})

test('VPI: Zeitangaben und Open-Data-Datei (nur Gesamtindex), einfache Zeilen, Änderungen', () => {
  assert.deepEqual(['2025-01', '01/2025', '1.2025', '2025M01', 'VPIZR-202501', 'Jänner 2025', 'März 2025', 'Okt 2025', 'xyz'].map(monthOf), ['2025-01', '2025-01', '2025-01', '2025-01', '2025-01', '2025-01', '2025-03', '2025-10', ''])
  const ogd = ['C-VPIZR-0;C-VPI5-0;F-VPIGEW;F-VPIMZ;F-VPIMZVM;F-VPIMZVJM', 'VPIZR-202509;VPI5-0;100;131,2;0,4;4,0', 'VPIZR-202509;VPI5-01;11,8;140,5;0,1;3,1', 'VPIZR-202510;VPI5-0;100;131,6;0,3;4,0', 'VPIZR-202510;VPI5-10;2,0;150,1;0;2'].join('\n')
  const p = parseVpi(ogd)
  assert.deepEqual(p.values, { '2025-09': 131.2, '2025-10': 131.6 })
  assert.deepEqual(parseVpi('Monat;Wert\n2025-09;131,2\n10/2025;131.6\nfalsch;1\n').values, { '2025-09': 131.2, '2025-10': 131.6 })
  assert.deepEqual(parseVpi('Jänner 2026\t132,4').values, { '2026-01': 132.4 })
  assert.equal(parseVpi('').count, 0)
  assert.deepEqual(vpiChanges({ '2025-09': 131.1, '2025-08': 130 }, { '2025-09': 131.2, '2025-10': 131.6, '2025-08': 130 }), { add: { '2025-10': 131.6 }, changed: [{ ym: '2025-09', from: 131.1, to: 131.2 }] })
})

test('Vertragsdokument: Abschnitte, Klausel, Prüfsumme', () => {
  const { contract: c1, version } = addVersion(contract, snap(), { at: '2026-11-29T10:00:00Z', by: 'Petra' })
  const doc = contractDocument({ contract: c1, version, customer: { name: 'Kanzlei Muster', address: 'Musterweg 1, 5020 Salzburg' }, company: { name: 'Reinigung Beispiel GmbH', address: 'Beispielstraße 2\n5400 Hallein' }, paymentDays: 14 })
  const text = JSON.stringify(doc.content)
  for (const s of ['1. Leistung', '2. Entgelt', '3. Preisanpassung', '4. Laufzeit und Kündigung', '5. Zahlung', '6. Schlussbestimmungen', 'Verbraucherpreisindex', 'Mindestlaufzeit beträgt 12 Monate', '3 Monaten zum Quartalsende', 'Büro Schallmoos', `Prüfsumme der Bedingungen ${version.hash}`]) assert.ok(text.includes(s), s)
  assert.match(clauseText({ clause: 'kv', kvShare: 75 }), /Lohnanteils am Entgelt \(75 %\)/)
  assert.match(clauseText({ clause: 'keine' }), /Festpreis/)
})
