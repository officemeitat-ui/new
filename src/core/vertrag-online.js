// Verträge digital (Fakturierung → Verträge, Kürzel fvo-): Fassungen (Versionen), Vertragsdokument als PDF, Online-Unterschrift
// über den Kundenbereich und Indexzahlen (VPI) von Statistik Austria. Rein rechnend (test/vertrag-online.test.js);
// Oberfläche: ui/views/invoicing-vertrag-online.js, PDF: export/vertrag-pdf.js, Webspace: kunden.php (Angebot mit
// art „vertrag“) und vpi.php (Indexzahlen).
//
// Fassungen: contracts[].versions [{ v, at, by, reason, hash, data, signed? }] – data ist der Stand der Vertragsbedingungen
// (Titel, Kunde, Laufzeit, Fristen, Klausel, Leistungsumfang, Objekte, Positionen der Daueraufträge, Monatswert). Eine
// neue Fassung entsteht, wenn sich die Bedingungen ändern (Speichern im Vertrag) oder der Vertrag zur Unterschrift geht.
// Unterschrieben wird immer eine bestimmte Fassung; signed { via, at, name, role, signature, pdfSha256, pdfOk } hängt an
// ihr, contracts[].signed zeigt auf die zuletzt unterschriebene.
//
// Online-Unterschrift: wie die Online-Annahme der Angebote (core/customer-invoices.js): eigener Code im Kundenbereich
// (kundenbereich.json → offers mit contractId), Kopfdaten und PDF an kunden.php (aktion=angebot mit art „vertrag“); der
// Kunde unterschreibt dort (Name, Funktion, Unterschrift mit dem Finger bzw. der Maus, Häkchen). Die App holt die
// Unterschrift mit den Annahmen ab. Nachweis: Zeitpunkt, Name, Funktion, Unterschrift und SHA-256 genau des PDF.

import { round2 } from './invoicing.js'

const pad = (n) => String(n).padStart(2, '0')

// ---------------------------------------------------------------- Fassungen

/** Stand der Vertragsbedingungen (ohne Verlauf, Zeitstempel, Dokument). */
export function contractSnapshot(c = {}, { recurring = [], customerName = '', objectName = (id) => id } = {}) {
  const recs = recurring.filter((r) => r.contractId === c.id && r.active !== false)
  return {
    no: c.no || '',
    title: c.title || '',
    customer: customerName,
    start: c.start || '',
    minMonths: Number(c.minMonths) || 0,
    end: c.end || '',
    renewMonths: Number(c.renewMonths) || 0,
    notice: c.notice ? { n: Number(c.notice.n) || 0, unit: c.notice.unit || 'monat' } : null,
    term: c.term || '',
    clause: c.clause || 'keine',
    kvShare: c.kvShare ?? null,
    scope: String(c.scope || '').trim(),
    objects: (c.objectIds || []).map(objectName),
    lines: recs.flatMap((r) => (r.lines || []).filter((l) => (l.type || 'item') === 'item').map((l) => ({ text: String(l.text || '').trim(), qty: Number(l.qty) || 0, unit: l.unit || '', price: round2(Number(String(l.price ?? 0).replace(',', '.')) || 0), vat: Number(l.vat ?? 20), interval: r.interval || 'monat' }))),
    volume: c.volume ? round2(Number(c.volume) || 0) : null,
  }
}

/** Fester Hash eines Stands (FNV-1a über JSON). */
export function snapHash(data) {
  const text = JSON.stringify(data)
  let h = 0x811c9dc5
  for (let i = 0; i < text.length; i++) {
    h ^= text.charCodeAt(i)
    h = Math.imul(h, 0x01000193) >>> 0
  }
  return h.toString(16).padStart(8, '0')
}

export const versionsOf = (c) => (Array.isArray(c?.versions) ? c.versions : [])
export const lastVersion = (c) => versionsOf(c).at(-1) || null

/** Neue Fassung nötig? (keine bisher oder Bedingungen anders als in der letzten) */
export const versionNeeded = (c, snap) => !lastVersion(c) || lastVersion(c).hash !== snapHash(snap)

/** Fassung anhängen, wenn nötig: liefert { contract, version, added }. */
export function addVersion(c, snap, { at = new Date().toISOString(), by = '', reason = '' } = {}) {
  if (!versionNeeded(c, snap)) return { contract: c, version: lastVersion(c), added: false }
  const version = { v: versionsOf(c).length + 1, at, by, reason, hash: snapHash(snap), data: snap }
  return { contract: { ...c, versions: [...versionsOf(c), version] }, version, added: true }
}

const LABELS = { no: 'Nummer', title: 'Bezeichnung', customer: 'Kunde', start: 'Beginn', minMonths: 'Mindestlaufzeit (Monate)', end: 'befristet bis', renewMonths: 'Verlängerung (Monate)', notice: 'Kündigungsfrist', term: 'Kündigung zum', clause: 'Preisklausel', kvShare: 'Lohnanteil (%)', scope: 'Leistungsumfang', objects: 'Objekte', lines: 'Positionen', volume: 'Monatswert' }
const show = (k, v) => {
  if (v === null || v === undefined || v === '') return '–'
  if (k === 'notice') return v ? `${v.n} ${({ monat: ['Monat', 'Monate'], woche: ['Woche', 'Wochen'], tag: ['Tag', 'Tage'] })[v.unit]?.[v.n === 1 ? 0 : 1] || v.unit}` : '–'
  if (k === 'objects') return v.join(', ') || '–'
  if (k === 'lines') return v.map((l) => `${l.text} ${String(l.price).replace('.', ',')} €`).join('; ') || '–'
  const t = String(v)
  return t.length > 80 ? `${t.slice(0, 77)}…` : t
}

/** Was sich zwischen zwei Fassungen geändert hat: [{ key, label, from, to }]. */
export function versionChanges(a = {}, b = {}) {
  return Object.keys(LABELS)
    .filter((k) => JSON.stringify(a?.[k] ?? null) !== JSON.stringify(b?.[k] ?? null))
    .map((k) => ({ key: k, label: LABELS[k], from: show(k, a?.[k]), to: show(k, b?.[k]) }))
}

// ---------------------------------------------------------------- Online-Unterschrift

/** Monatswert brutto aus den Positionen einer Fassung (Zeilen anderer Rhythmen auf den Monat umgelegt). */
export function monthlyOf(snap = {}) {
  const per = { monat: 1, quartal: 3, halbjahr: 6, jahr: 12 }
  let net = 0
  let vat = 0
  for (const l of snap.lines || []) {
    const n = (l.qty * l.price) / (per[l.interval] || 1)
    net += n
    vat += (n * (Number(l.vat) || 0)) / 100
  }
  if (!(snap.lines || []).length && snap.volume) net = snap.volume
  return { net: round2(net), vat: round2(vat), gross: round2(net + vat) }
}

/** Unterschrift online möglich? { ok, reason } */
export function signCheck(c, { today, version = lastVersion(c) } = {}) {
  const no = (reason) => ({ ok: false, reason })
  if (!c?.customerId) return no('Der Vertrag hat keinen Kunden.')
  if (!version) return no('Zuerst eine Fassung festhalten.')
  if (version.signed) return no(`Fassung ${version.v} ist schon unterschrieben (${String(version.signed.at || '').slice(0, 10)}).`)
  if (c.cancel?.to && c.cancel.to < today) return no('Der Vertrag ist beendet.')
  return { ok: true, reason: '' }
}

/** Was kunden.php zum Vertrag speichert (aktion=angebot, art „vertrag“): Kopfdaten der Fassung, PDF extra. */
export function signPayload({ contract, version, id, hash, sig, customerName = '', validUntil, fileName }) {
  const m = monthlyOf(version.data)
  return {
    id,
    hash,
    art: 'vertrag',
    nummer: `${contract.no || 'Vertrag'} · Fassung ${version.v}`.slice(0, 40),
    datum: String(version.at || '').slice(0, 10),
    gueltigBis: validUntil,
    titel: String(contract.title || 'Reinigungsvertrag').slice(0, 160),
    empfaenger: String(customerName).slice(0, 120),
    netto: m.net,
    ust: m.vat,
    brutto: m.gross,
    verbraucher: false,
    name: fileName,
    sig,
  }
}

export const SIGN_DAYS = 30
export const signValidUntil = (today, days = SIGN_DAYS) => {
  const d = new Date(`${today}T12:00:00Z`)
  d.setUTCDate(d.getUTCDate() + days)
  return d.toISOString().slice(0, 10)
}

/** Neue Unterschriften aus den abgeholten Annahmen: [{ contract, entry }] (nur Verträge mit diesem Code, noch ohne Unterschrift). */
export function newSignatures(list = [], contracts = []) {
  const byOnline = new Map(contracts.filter((c) => c.online?.id && !c.online.revokedAt).map((c) => [c.online.id, c]))
  return list
    .filter((x) => x && /^an[a-f0-9]{10}$/.test(String(x.id)) && x.annahme && byOnline.has(x.id))
    .map((entry) => ({ contract: byOnline.get(entry.id), entry }))
    .filter(({ contract, entry }) => !versionsOf(contract).find((v) => v.v === contract.online.v)?.signed && entry)
}

/** Unterschrift aus dem Webspace → signed an der Fassung. pdfOk: SHA-256 des PDF wie beim Übertragen. */
export function signatureOf(entry, contract, { now = new Date().toISOString() } = {}) {
  const a = entry.annahme || {}
  const at = Number(a.zeit) ? new Date(Number(a.zeit) * 1000).toISOString() : now
  const sha = /^[a-f0-9]{64}$/.test(String(a.pdfSha256 || '')) ? a.pdfSha256 : ''
  return { via: 'online', at, name: String(a.name || '').slice(0, 80), role: String(a.funktion || '').slice(0, 80), signature: !!a.unterschrift, pdfSha256: sha, pdfOk: !!sha && sha === contract.online?.pdfSha256, v: contract.online?.v }
}

/** Unterschrift an die Fassung hängen: neuer Vertrag (unverändert, wenn es die Fassung nicht gibt). */
export function applySignature(contract, sig, { by = 'Kundenbereich' } = {}) {
  const versions = versionsOf(contract).map((v) => (v.v === sig.v && !v.signed ? { ...v, signed: sig } : v))
  if (!versions.some((v) => v.signed === sig)) return contract
  return { ...contract, versions, signed: { v: sig.v, at: sig.at, name: sig.name, role: sig.role, via: sig.via }, history: [...(contract.history || []), { at: sig.at, by, text: `Fassung ${sig.v} online unterschrieben von ${sig.name}${sig.role ? ` (${sig.role})` : ''}` }] }
}

// ---------------------------------------------------------------- VPI (Statistik Austria)

const MONTHS = { jänner: 1, januar: 1, jan: 1, februar: 2, feb: 2, 'mär': 3, märz: 3, maerz: 3, april: 4, apr: 4, mai: 5, juni: 6, jun: 6, juli: 7, jul: 7, august: 8, aug: 8, september: 9, sep: 9, oktober: 10, okt: 10, november: 11, nov: 11, dezember: 12, dez: 12 }
const numberOf = (t) => {
  const s = String(t ?? '').trim().replace(/\s/g, '')
  if (!s) return NaN
  return Number(s.includes(',') ? s.replace(/\./g, '').replace(',', '.') : s)
}

/** Monat aus einem Zeitfeld: 2025-01, 01/2025, 01.2025, 2025M01, VPIZR-202501, „Jänner 2025“ → '2025-01' oder ''. */
export function monthOf(text) {
  const t = String(text || '').trim().toLowerCase()
  let m
  if ((m = /(\d{4})(?:-|m|\/)(\d{1,2})(?!\d)/.exec(t)) && !/^\d{1,2}[./]/.test(t)) return `${m[1]}-${pad(m[2])}`
  if ((m = /^(\d{1,2})[./](\d{4})$/.exec(t))) return `${m[2]}-${pad(m[1])}`
  if ((m = /vpizr-?(\d{4})(\d{2})/.exec(t)) || (m = /^(\d{4})(\d{2})$/.exec(t))) return `${m[1]}-${m[2]}`
  if ((m = /^([a-zäöü]+)\.?\s+(\d{4})$/.exec(t)) && MONTHS[m[1]]) return `${m[2]}-${pad(MONTHS[m[1]])}`
  return ''
}

/**
 * Indexzahlen aus einer Datei bzw. eingefügtem Text: OGD-CSV von Statistik Austria (Spalte mit dem Zeitraum „VPIZR-…“, Spalte
 * mit der Messzahl „F-VPIMZ…“, nur die Zeile „Gesamtindex“ bzw. COICOP 0/00) oder einfache Zeilen „Monat;Wert“.
 * Liefert { values: { 'JJJJ-MM': Zahl }, count, skipped }; gültig sind Werte zwischen 10 und 1000, Monate ab 1990.
 */
export function parseVpi(text) {
  const rows = String(text || '').replace(/^﻿/, '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean)
  const values = {}
  let skipped = 0
  if (!rows.length) return { values, count: 0, skipped }
  const sep = (rows[0].match(/;/g) || []).length >= (rows[0].match(/,/g) || []).length ? ';' : rows[0].includes('\t') ? '\t' : ','
  const head = rows[0].split(sep).map((h) => h.trim().replace(/^"|"$/g, ''))
  const timeCol = head.findIndex((h) => /VPIZR|zeit|monat|period/i.test(h))
  const valCol = head.findIndex((h) => /F-VPIMZ$|F-VPIMZ[^V]|messzahl|indexwert|^wert$|^index$/i.test(h))
  const codeCol = head.findIndex((h) => /^C-VPI(?!ZR)|coicop|gruppe/i.test(h))
  const ogd = timeCol >= 0 && valCol >= 0
  for (const line of ogd ? rows.slice(1) : rows) {
    const cells = line.split(sep).map((c) => c.trim().replace(/^"|"$/g, ''))
    if (ogd && codeCol >= 0) {
      const code = String(cells[codeCol] || '').toLowerCase()
      // nur der Gesamtindex (OGD: COICOP 0 bzw. 00, „VPI-0“), nicht die Gruppen
      if (!/(^|[^0-9])0{1,2}$|gesamt/.test(code)) continue
    }
    const ym = monthOf(ogd ? cells[timeCol] : cells[0])
    const v = numberOf(ogd ? cells[valCol] : cells[cells.length - 1])
    if (!ym || ym < '1990-01' || !(v >= 10 && v <= 1000)) {
      skipped++
      continue
    }
    values[ym] = round2(v)
  }
  return { values, count: Object.keys(values).length, skipped }
}

/** Neue bzw. geänderte Indexzahlen gegenüber den eingetragenen: { add: { ym: v }, changed: [{ ym, from, to }] }. */
export function vpiChanges(current = {}, incoming = {}) {
  const add = {}
  const changed = []
  for (const [ym, v] of Object.entries(incoming)) {
    if (current[ym] === undefined) add[ym] = v
    else if (Math.abs(Number(current[ym]) - v) > 1e-9) changed.push({ ym, from: Number(current[ym]), to: v })
  }
  return { add, changed }
}
