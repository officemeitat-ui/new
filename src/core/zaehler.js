// Zählerstände des eigenen Betriebs (Betriebsmittel → Nachhaltigkeit, Kürzel nh-): Wasser, Strom, Gas und Fernwärme mit
// Ablesungen (auch Zählertausch), Verbrauch je Jahr und Monat (zwischen den Ablesungen gleichmäßig verteilt, am Rand
// hochgerechnet), Prüfung neuer Stände, Erinnerung zum Ablesen und Ablesen vom Foto (KI, nur ein Vorschlag).
// Der Nachhaltigkeitsbericht nimmt Wasser, Strom und Heizung von hier, solange für das Jahr kein Wert von Hand eingetragen ist.
// Rein (test/zaehler.test.js); Oberfläche: ui/views/nachhaltigkeit.js.
// Daten in material/material.json → settings.sustainability.meters [{ id, kind, label, number, unit, factor, interval,
// active, readings [{ id, date, value, swap (Zählertausch), old (Endstand des alten Zählers), by, at, note, photo, ki }] }].

import { addDays, dayIndex, lastOfMonth } from './dates.js'

export const METER_KINDS = {
  water: { label: 'Wasser', unit: 'm³', site: 'water' },
  power: { label: 'Strom', unit: 'kWh', site: 'power' },
  gas: { label: 'Gas', unit: 'm³', site: 'heat', factor: 10.5 }, // m³ → kWh (Brennwert × Zustandszahl, Mittelwert; laut Gasrechnung anpassen)
  heat: { label: 'Fernwärme', unit: 'kWh', site: 'heat' },
}
export const DEFAULT_INTERVAL = 30 // Tage bis zur Erinnerung „Zählerstand ablesen“

const r = (n, d = 1) => Math.round((Number(n) || 0) * 10 ** d) / 10 ** d
export const num = (v) => {
  if (typeof v === 'number') return Number.isFinite(v) ? v : NaN
  const t = String(v ?? '').trim().replace(/\s/g, '')
  if (!t) return NaN
  // 12.345,6 bzw. 12345,6 bzw. 12345.6
  const n = Number(/,/.test(t) ? t.replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.') : /^\d{1,3}(\.\d{3})+$/.test(t) ? t.replace(/\./g, '') : t)
  return Number.isFinite(n) ? n : NaN
}

export const meterKind = (m = {}) => METER_KINDS[m.kind] || METER_KINDS.water
export const meterUnit = (m = {}) => m.unit || meterKind(m).unit
/** Umrechnung auf die Einheit des Berichts (Gas: m³ → kWh). */
export const meterFactor = (m = {}) => (Number(m.factor) > 0 ? Number(m.factor) : meterKind(m).factor || 1)
export const meterLabel = (m = {}) => m.label || `${meterKind(m).label}${m.number ? ` ${m.number}` : ''}`

const sorted = (m) => [...(m.readings || [])].filter((x) => x.date && Number.isFinite(num(x.value))).sort((a, b) => (a.date === b.date ? String(a.at || '').localeCompare(String(b.at || '')) : a.date < b.date ? -1 : 1))

/**
 * Punkte des fortlaufenden Verbrauchs: [{ day, date, cum }], Zählertausch eingerechnet (Endstand alt = Anfang neu).
 * Mehrere Ablesungen am selben Tag: die letzte gilt.
 */
export function meterPoints(m = {}) {
  let offset = 0
  const pts = []
  for (const x of sorted(m)) {
    const v = num(x.value)
    if (x.swap) {
      const old = num(x.old)
      const before = Number.isFinite(old) ? old + offset : pts.at(-1)?.cum ?? v
      offset = before - v
    }
    const p = { day: dayIndex(x.date), date: x.date, cum: v + offset }
    if (pts.at(-1)?.day === p.day) pts[pts.length - 1] = p
    else pts.push(p)
  }
  return pts
}

/** Stand (fortlaufend) am Ende des Tages: innen gleichmäßig verteilt, außen mit dem Durchschnitt hochgerechnet. */
function cumAt(pts, day) {
  const first = pts[0]
  const last = pts.at(-1)
  const rate = last.day > first.day ? (last.cum - first.cum) / (last.day - first.day) : 0
  if (day <= first.day) return first.cum - (first.day - day) * rate
  if (day >= last.day) return last.cum + (day - last.day) * rate
  let i = 1
  while (pts[i].day < day) i++
  const a = pts[i - 1]
  const b = pts[i]
  return a.cum + ((b.cum - a.cum) * (day - a.day)) / (b.day - a.day)
}

/**
 * Verbrauch vom Tag from bis to (je einschließlich) in der Einheit des Zählers: { amount, estimated (teils hochgerechnet),
 * coverage (0–1: Anteil durch Ablesungen belegt) } oder null (weniger als zwei Ablesungen bzw. unter 14 Tage Abstand).
 */
export function consumption(m, from, to, { noForward = m?.active === false, noBackward = false } = {}) {
  const pts = meterPoints(m)
  if (pts.length < 2 || pts.at(-1).day - pts[0].day < 14) return null
  let a = dayIndex(from) - 1
  let b = dayIndex(to)
  // Zähler außer Betrieb: nach der letzten Ablesung nichts mehr; Nachfolger eines Zählers: vor der ersten nichts
  if (noForward) b = Math.min(b, pts.at(-1).day)
  if (noBackward) a = Math.max(a, pts[0].day)
  if (b <= a) return null
  const covered = Math.max(0, Math.min(b, pts.at(-1).day) - Math.max(a, pts[0].day))
  const coverage = covered / (b - a)
  return { amount: Math.max(0, cumAt(pts, b) - cumAt(pts, a)), estimated: coverage < 0.999, coverage: r(coverage, 2) }
}

/** Verbrauch je Monat eines Jahres: 12 Einträge { month (1–12), amount, estimated } bzw. null ohne Ablesungen. */
export function monthly(m, year) {
  return Array.from({ length: 12 }, (_, i) => {
    const from = `${year}-${String(i + 1).padStart(2, '0')}-01`
    const c = consumption(m, from, lastOfMonth(from))
    return c ? { month: i + 1, amount: c.amount, estimated: c.estimated } : null
  })
}

/**
 * Summen je Bereich des Berichts für ein Jahr (aktive und inaktive Zähler mit Ablesungen im Zeitraum):
 * { water, power, heat } je { amount (Einheit des Berichts), estimated, coverage (kleinste), meters } oder null.
 * Hochgerechnet wird nur bei mindestens 30 % Abdeckung, sonst zählt der Zähler nicht.
 */
export function yearTotals(meters = [], year) {
  const out = { water: null, power: null, heat: null }
  const span = (m) => {
    const p = meterPoints(m)
    return p.length ? { first: p[0].day, last: p.at(-1).day } : null
  }
  for (const m of meters) {
    // Nachfolger eines Zählers außer Betrieb (gleicher Bereich, beginnt nach dessen letzter Ablesung): nicht zurückrechnen
    const s = span(m)
    const follows = !!s && meters.some((o) => o !== m && o.active === false && meterKind(o).site === meterKind(m).site && span(o) && span(o).last <= s.first + 31)
    const c = consumption(m, `${year}-01-01`, `${year}-12-31`, { noBackward: follows })
    if (!c || c.coverage < 0.3) continue
    const site = meterKind(m).site
    const t = (out[site] ||= { amount: 0, estimated: false, coverage: 1, meters: 0 })
    t.amount += c.amount * meterFactor(m)
    t.estimated ||= c.estimated
    t.coverage = Math.min(t.coverage, c.coverage)
    t.meters++
  }
  for (const k of Object.keys(out)) if (out[k]) out[k].amount = Math.round(out[k].amount * (k === 'water' ? 10 : 1)) / (k === 'water' ? 10 : 1)
  return out
}

/** Letzte Ablesung oder null. */
export const lastReading = (m = {}) => sorted(m).at(-1) || null

/**
 * Neuen Stand prüfen (vor dem Speichern): [{ level 'error' | 'warning', text }]. reading { date, value, swap, old }, today.
 * Fehler: kein Datum/Stand, in der Zukunft, kleiner als der Stand davor (ohne Zählertausch), größer als der danach.
 * Warnung: Verbrauch je Tag mehr als dreimal so hoch wie bisher im Schnitt (Ablesefehler, Komma, Leck).
 */
export function readingProblems(m = {}, reading = {}, today) {
  const out = []
  const v = num(reading.value)
  if (!reading.date) out.push({ level: 'error', text: 'Bitte das Datum der Ablesung eintragen.' })
  if (!Number.isFinite(v) || v < 0) out.push({ level: 'error', text: 'Bitte den Zählerstand als Zahl eintragen.' })
  if (out.length) return out
  if (today && reading.date > today) out.push({ level: 'error', text: 'Das Datum liegt in der Zukunft.' })
  const list = sorted(m).filter((x) => x.id !== reading.id)
  if (reading.swap) {
    const old = num(reading.old)
    if (!Number.isFinite(old)) out.push({ level: 'error', text: 'Beim Zählertausch bitte den Endstand des alten Zählers eintragen.' })
    // Endstand des alten Zählers wie ein normaler Stand gegen den Stand davor prüfen (vertippte Stelle)
    const prev = [...list].reverse().find((x) => x.date <= reading.date)
    if (Number.isFinite(old) && prev && old < num(prev.value)) {
      const de = (d) => `${d.slice(8, 10)}.${d.slice(5, 7)}.${d.slice(0, 4)}`
      out.push({ level: 'error', text: `Endstand des alten Zählers ist kleiner als der Stand vom ${de(prev.date)} (${Number(num(prev.value)).toLocaleString('de-AT', { maximumFractionDigits: 3 })} ${meterUnit(m)}).` })
    }
    return out
  }
  const before = [...list].reverse().find((x) => x.date <= reading.date)
  const after = list.find((x) => x.date > reading.date)
  const unit = meterUnit(m)
  const fmt = (n) => `${Number(n).toLocaleString('de-AT', { maximumFractionDigits: 3 })} ${unit}`
  const de = (d) => `${d.slice(8, 10)}.${d.slice(5, 7)}.${d.slice(0, 4)}`
  // vor einem späteren Zählertausch gilt der Endstand des alten Zählers als Obergrenze
  if (before && v < num(before.value)) out.push({ level: 'error', text: `Kleiner als der Stand vom ${de(before.date)} (${fmt(num(before.value))}). Wurde der Zähler getauscht? Dann „Zählertausch“ anhaken.` })
  const limit = after ? num(after.swap ? after.old : after.value) : NaN
  if (Number.isFinite(limit) && v > limit) out.push({ level: 'error', text: `Größer als der spätere Stand vom ${de(after.date)} (${fmt(limit)}).` })
  if (!out.length && before && before.date < reading.date) {
    const pts = meterPoints({ ...m, readings: list.filter((x) => x.date <= before.date) })
    const span = pts.length >= 2 ? pts.at(-1).day - pts[0].day : 0
    const avg = span >= 28 ? (pts.at(-1).cum - pts[0].cum) / span : 0
    const now = (v - num(before.value)) / (dayIndex(reading.date) - dayIndex(before.date))
    if (avg > 0 && now > avg * 3) out.push({ level: 'warning', text: `Ungewöhnlich hoher Verbrauch: ${fmt(Math.round(now * 10) / 10)} je Tag, sonst ${fmt(Math.round(avg * 10) / 10)}. Stand und Komma prüfen (bei Wasser auch an ein Leck denken).` })
  }
  return out
}

/** Zähler, die abzulesen sind: aktiv und letzte Ablesung älter als interval Tage (bzw. noch keine). */
export function dueMeters(meters = [], today) {
  return meters
    .filter((m) => m.active !== false)
    .map((m) => {
      const last = lastReading(m)
      const due = last ? addDays(last.date, Number(m.interval) || DEFAULT_INTERVAL) : today
      return { meter: m, last, due }
    })
    .filter((x) => x.due <= today)
}

// ---------------------------------------------------------------- Ablesen vom Foto (KI über ki.php)

export const METER_KI_SCHEMA = {
  type: 'object',
  properties: {
    stand: { type: 'string' },
    zaehlernummer: { type: 'string' },
    einheit: { type: 'string' },
    sicher: { type: 'boolean' },
    hinweis: { type: 'string' },
  },
  required: ['stand', 'zaehlernummer', 'einheit', 'sicher', 'hinweis'],
  additionalProperties: false,
}

const SYSTEM_METER = `Du liest den Stand eines Verbrauchszählers (Wasser, Strom, Gas oder Wärme) von einem Foto ab.
"stand": die Zahl im Zählwerk, mit Nachkommastellen, wenn sie erkennbar sind (bei Wasser und Gas oft rote Ziffern oder Ziffern nach einem Komma;
bei Rollenzählwerken die gerade sichtbare Ziffer). Dezimaltrennzeichen Komma, keine Tausenderpunkte, keine Einheit. Bei elektronischen Zählern
den angezeigten Bezug (1.8.0 bzw. Gesamtverbrauch), nicht Leistung oder Uhrzeit. Leer lassen, wenn nicht lesbar.
"zaehlernummer": die Zählernummer, wenn auf dem Foto lesbar, sonst leer. "einheit": z. B. m³ oder kWh, wenn ablesbar.
"sicher" nur, wenn alle Ziffern eindeutig lesbar sind. "hinweis": kurz, was unklar ist (Spiegelung, verdeckte Ziffer), sonst leer.
Nichts erfinden. Antworte nur mit JSON nach dem Schema.`

/** Anfrage an ki.php: photo { mediaType, data }, Art und Einheit des Zählers als Hilfe (keine Namen, keine Anschrift). */
export function meterKiRequest(photo, m = {}) {
  const k = meterKind(m)
  return {
    system: [{ type: 'text', text: SYSTEM_METER }],
    messages: [{ role: 'user', content: [{ type: 'image', source: { type: 'base64', media_type: photo?.mediaType || 'image/jpeg', data: photo?.data || '' } }, { type: 'text', text: `Zähler: ${k.label}, Einheit ${meterUnit(m)}.` }] }],
    output_config: { format: { type: 'json_schema', schema: METER_KI_SCHEMA } },
  }
}

/**
 * Antwort prüfen: { value (Zahl oder null), number, unit, sure, hint, problems [Text] } – Zählernummer mit der
 * gespeicherten verglichen (anderer Zähler fotografiert?), Stand mit der Prüfung wie von Hand.
 */
export function checkMeterKi(data, m = {}, { date, today } = {}) {
  const problems = []
  const raw = String(data?.stand ?? '').trim()
  const value = raw ? num(raw) : NaN
  const number = String(data?.zaehlernummer ?? '').replace(/\s+/g, ' ').trim().slice(0, 40)
  if (!Number.isFinite(value)) problems.push('Die KI konnte keinen Stand lesen. Bitte von Hand eintragen oder ein schärferes Foto nehmen.')
  const clean = (s) => String(s || '').replace(/[^0-9A-Za-z]/g, '').toUpperCase()
  if (number && m.number && clean(number) !== clean(m.number) && !clean(number).includes(clean(m.number)) && !clean(m.number).includes(clean(number))) problems.push(`Auf dem Foto steht die Zählernummer ${number}, gespeichert ist ${m.number}. Richtigen Zähler fotografiert?`)
  if (Number.isFinite(value) && date) for (const p of readingProblems(m, { date, value }, today)) problems.push(p.text)
  if (data?.sicher === false) problems.push('Die KI ist sich nicht sicher. Bitte die Ziffern mit dem Foto vergleichen.')
  return { value: Number.isFinite(value) ? value : null, number, unit: String(data?.einheit || '').slice(0, 10), sure: !!data?.sicher, hint: String(data?.hinweis || '').slice(0, 200), problems }
}
