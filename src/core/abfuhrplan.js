// Hochgeladene Abfuhrpläne (Müllplan → „Abfuhrplan einlesen“): eine Datei mit vielen Adressen, je Adresse die
// Abfuhrtage je Tonne und Gänge, die vom Üblichen abweichen (raus nicht am Vorabend, zurück nicht am Abholtag).
// Die Adressen bleiben in muellplan/abfuhrplaene.json. So lässt sich jede Adresse einem Objekt zuweisen, auch gleich
// beim Anlegen, und ein neuer Plan (nächstes Jahr) kommt mit einem Klick in alle zugewiesenen Objekte.
// Reine Funktionen ohne Browser (test/abfuhrplan.test.js); Oberfläche: ui/views/waste.js und ui/waste-form.js.
//
// Datei (JSON): { format: 'cleanos-muellplan', version: 1, title, from, to, notes: [],
//   places: [{ town, address, backWhen: 'abholtag' | 'folgetag', streams: [{ type, dates: [], moves?: { Abholtag: { out?, back? } } }] }] }
//   back: '' heißt: an diesem Termin nicht zurückstellen.
// Oder Tabelle (CSV, ; oder Tab): Ort; Adresse; Abholung; Tonne[; Raus; Zurück] – eine Zeile je Abholung und Tonne.
//
// Ablage: { schema: 1, plans: [{ id, title, from, to, notes, places, at, by }],
//   places: { key: { key, town, address, backWhen, from, to, plan, streams } } }
// Beim Objekt: je Tonne source = key der Adresse, von der die Termine stammen (für den Plan des nächsten Jahres).

import { detectWasteType, WASTE_TYPES } from './waste.js'

export const FORMAT = 'cleanos-muellplan'
const ISO = /^\d{4}-\d{2}-\d{2}$/
const text = (v) => String(v ?? '').trim()

/** Schlüssel einer Adresse: Ort und Adresse, klein, ohne doppelte Leerzeichen. */
export const placeKey = (town, address) => `${text(town)}|${text(address)}`.toLowerCase().replace(/\s+/g, ' ')

/** Art der Tonne aus dem Plan: bekannte Arten bleiben, sonst erkannt („Papier“ → Altpapier, „Plastik/Metall“ → Leichtverpackung). */
export function wasteType(name) {
  const t = text(name)
  if (WASTE_TYPES.includes(t)) return t
  if (/plastik|gelb|leichtverpack|kunststoff/i.test(t)) return 'Leichtverpackung'
  return detectWasteType(t)
}

const deDate = (s) => {
  const m = text(s).match(/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/)
  return m ? `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}` : text(s)
}
const isoOrEmpty = (s) => {
  const d = deDate(s)
  return ISO.test(d) ? d : ''
}

/** Eine Adresse bereinigen: Tonnen zusammenführen, Termine sortiert und eindeutig, abweichende Gänge nur zu Terminen. */
function cleanPlace(p) {
  const byType = new Map()
  for (const s of p.streams || []) {
    const type = wasteType(s.type)
    const cur = byType.get(type) || { type, dates: new Set(), moves: {} }
    for (const d of s.dates || []) if (ISO.test(d)) cur.dates.add(d)
    for (const [d, mv] of Object.entries(s.moves || {})) {
      if (!ISO.test(d) || !mv || typeof mv !== 'object') continue
      const m = {}
      if (mv.out !== undefined && (ISO.test(mv.out) || mv.out === '')) m.out = mv.out
      if (mv.back !== undefined && (ISO.test(mv.back) || mv.back === '')) m.back = mv.back
      if (Object.keys(m).length) cur.moves[d] = m
    }
    byType.set(type, cur)
  }
  const streams = [...byType.values()]
    .map((s) => {
      const dates = [...s.dates].sort()
      const moves = Object.fromEntries(Object.entries(s.moves).filter(([d]) => s.dates.has(d)).sort(([a], [b]) => a.localeCompare(b)))
      return { type: s.type, dates, ...(Object.keys(moves).length ? { moves } : {}) }
    })
    .filter((s) => s.dates.length)
    .sort((a, b) => WASTE_TYPES.indexOf(a.type) - WASTE_TYPES.indexOf(b.type))
  const town = text(p.town)
  const address = text(p.address)
  return { key: placeKey(town, address), town, address, backWhen: p.backWhen === 'folgetag' ? 'folgetag' : 'abholtag', streams }
}

/** Zeitraum über alle Termine. */
function spanOf(places) {
  const all = places.flatMap((p) => p.streams.flatMap((s) => s.dates)).sort()
  return { from: all[0] || '', to: all.at(-1) || '' }
}

/** Tabelle (CSV mit ; , oder Tab): Ort, Adresse, Abholung, Tonne, optional Raus und Zurück. */
function readTable(raw) {
  const lines = String(raw).replace(/\r\n?/g, '\n').split('\n').filter((l) => l.trim())
  if (!lines.length) throw new Error('Die Datei ist leer.')
  const sep = [';', '\t', ','].find((s) => lines[0].includes(s)) || ';'
  const cells = (l) => l.split(sep).map((c) => c.trim().replace(/^"(.*)"$/, '$1'))
  const head = cells(lines[0]).map((h) => h.toLowerCase())
  const col = (re) => head.findIndex((h) => re.test(h))
  const idx = { town: col(/^ort|gemeinde|stadt/), address: col(/adress|straße|strasse|objekt/), date: col(/abhol|abfuhr|datum/), type: col(/tonne|art|fraktion|müll/), out: col(/raus/), back: col(/zurück|rein/) }
  if (idx.address < 0 || idx.date < 0) throw new Error('In der ersten Zeile fehlen die Spalten „Adresse“ und „Abholung“ (Datum).')
  const places = new Map()
  for (const l of lines.slice(1)) {
    const c = cells(l)
    const date = isoOrEmpty(c[idx.date])
    if (!date) continue
    const town = idx.town >= 0 ? c[idx.town] : ''
    const address = c[idx.address]
    if (!text(address)) continue
    const k = placeKey(town, address)
    const p = places.get(k) || { town, address, streams: [] }
    const type = wasteType(idx.type >= 0 ? c[idx.type] : '')
    let s = p.streams.find((x) => x.type === type)
    if (!s) p.streams.push((s = { type, dates: [], moves: {} }))
    s.dates.push(date)
    const mv = {}
    if (idx.out >= 0 && text(c[idx.out])) mv.out = isoOrEmpty(c[idx.out])
    if (idx.back >= 0 && c[idx.back] !== undefined) {
      const b = text(c[idx.back])
      mv.back = b === '-' || b === '–' ? '' : isoOrEmpty(b)
    }
    // Standard (raus am Vortag, zurück am Abholtag) nicht als Abweichung speichern
    const prev = new Date(`${date}T12:00:00Z`)
    prev.setUTCDate(prev.getUTCDate() - 1)
    if (mv.out === prev.toISOString().slice(0, 10)) delete mv.out
    if (mv.back === date) delete mv.back
    if (mv.out === '') delete mv.out
    if (Object.keys(mv).length) s.moves[date] = mv
    places.set(k, p)
  }
  return { title: '', notes: [], places: [...places.values()] }
}

/**
 * Datei des Abfuhrplans lesen (JSON im Format cleanos-muellplan oder Tabelle). Liefert
 * { title, from, to, notes, places: [{ key, town, address, backWhen, streams }] } oder wirft einen Fehler mit Hinweis.
 */
export function readPlanFile(raw, name = '') {
  const src = String(raw || '').replace(/^\uFEFF/, '')
  let doc
  if (/^\s*[{[]/.test(src)) {
    try {
      doc = JSON.parse(src)
    } catch {
      throw new Error('Die Datei ist kein gültiger Abfuhrplan (JSON nicht lesbar).')
    }
    if (doc?.format !== FORMAT || !Array.isArray(doc.places)) throw new Error('Die Datei ist kein Abfuhrplan für die App (Format „cleanos-muellplan“ fehlt).')
  } else doc = readTable(src)
  const places = doc.places.map(cleanPlace).filter((p) => p.address && p.streams.length)
  if (!places.length) throw new Error('Im Abfuhrplan steht keine Adresse mit Abholterminen.')
  const span = spanOf(places)
  return {
    title: text(doc.title) || text(name).replace(/\.(json|csv|txt)$/i, '') || 'Abfuhrplan',
    from: ISO.test(doc.from) ? doc.from : span.from,
    to: ISO.test(doc.to) ? doc.to : span.to,
    notes: (doc.notes || []).map(text).filter(Boolean).slice(0, 20),
    places,
  }
}

export const emptyStore = () => ({ schema: 1, plans: [], places: {} })

/**
 * Plan in die Ablage übernehmen. Je Adresse: Termine im Zeitraum des Plans werden ersetzt, frühere und spätere
 * bleiben. Liefert die neue Ablage (die alte bleibt unverändert).
 */
export function storePlan(store = emptyStore(), plan, { id, at = '', by = '' } = {}) {
  const out = { schema: 1, plans: [...(store.plans || [])], places: { ...(store.places || {}) } }
  for (const p of plan.places) {
    const old = out.places[p.key]
    out.places[p.key] = { ...p, streams: mergeStreams(old?.streams || [], p.streams, plan.from, plan.to), from: [old?.from, plan.from].filter(Boolean).sort()[0], to: [old?.to, plan.to].filter(Boolean).sort().at(-1), plan: plan.title }
  }
  out.plans.push({ id, title: plan.title, from: plan.from, to: plan.to, notes: plan.notes, places: plan.places.length, at, by })
  return out
}

/** Termine zusammenführen: alte Termine außerhalb [from, to] bleiben, im Zeitraum gilt der neue Plan. */
function mergeStreams(old, fresh, from, to) {
  const inside = (d) => d >= from && d <= to
  const types = [...new Set([...old.map((s) => s.type), ...fresh.map((s) => s.type)])]
  return types
    .map((type) => {
      const o = old.find((s) => s.type === type) || { dates: [], moves: {} }
      const n = fresh.find((s) => s.type === type) || { dates: [], moves: {} }
      const dates = [...new Set([...o.dates.filter((d) => !inside(d)), ...n.dates])].sort()
      const moves = { ...Object.fromEntries(Object.entries(o.moves || {}).filter(([d]) => !inside(d))), ...(n.moves || {}) }
      return { type, dates, ...(Object.keys(moves).length ? { moves } : {}) }
    })
    .filter((s) => s.dates.length)
    .sort((a, b) => WASTE_TYPES.indexOf(a.type) - WASTE_TYPES.indexOf(b.type))
}

/** Kurztext einer Adresse: „Biomüll 52 · Altpapier 26 · Restmüll 52“. */
export const placeText = (p) => p.streams.map((s) => `${s.type} ${s.dates.length}`).join(' · ')

// ---------------------------------------------------------------- Adresse ↔ Objekt

const norm = (s) =>
  text(s)
    .toLowerCase()
    .replace(/ß/g, 'ss')
    .replace(/ä/g, 'ae')
    .replace(/ö/g, 'oe')
    .replace(/ü/g, 'ue')
    .replace(/strasse\b/g, 'str')
    .replace(/str\./g, 'str')
    .replace(/[–—]/g, '-')
/** Wörter einer Straße (ohne Hausnummern) und die Hausnummern. */
function parts(s) {
  const n = norm(s)
  const nums = new Set()
  for (const m of n.matchAll(/(\d+)\s*-\s*(\d+)/g)) for (let i = Number(m[1]); i <= Math.min(Number(m[2]), Number(m[1]) + 40); i++) nums.add(String(i))
  for (const m of n.matchAll(/\d+/g)) nums.add(String(Number(m[0])))
  const words = n
    .replace(/\d+[a-z]?/g, ' ')
    .split(/[^a-z]+/)
    .filter((w) => w.length > 2)
  return { words, nums }
}

/**
 * Wie gut passt eine Adresse aus dem Plan zu einem Objekt (0 = gar nicht): Straße im Namen oder in der Adresse des
 * Objekts (Pflicht), gleiche Hausnummer, Ort.
 */
export function matchScore(place, object) {
  const p = parts(place.address)
  if (!p.words.length) return 0
  const hay = `${object.name || ''} ${object.short || ''} ${object.address || ''} ${object.city || ''}`
  // anderer Ort: steht in der Adresse des Objekts ein Ort (nach Komma oder Postleitzahl) und nicht der Ort des Plans
  const addr = `${object.address || ''} ${object.city || ''}`
  if (place.town && /,\s*\p{L}|\d{4}\s+\p{L}/u.test(addr) && !norm(hay).includes(norm(place.town))) return 0
  const o = parts(hay)
  const street = p.words.filter((w) => o.words.some((x) => x === w || (w.length > 5 && (x.startsWith(w) || w.startsWith(x)))))
  if (street.length < Math.min(1, p.words.length)) return 0
  let score = 2 * street.length
  if (p.nums.size && o.nums.size) {
    const common = [...p.nums].some((n) => o.nums.has(n))
    if (!common) return 0
    score += 3
  }
  if (place.town && norm(hay).includes(norm(place.town))) score += 1
  return score
}

/** Bestes Objekt für eine Adresse (oder ''): zuerst, wem die Adresse schon zugewiesen ist, sonst der beste Treffer. */
export function suggestObject(place, objects = []) {
  const linked = objects.find((o) => !o.inactive && (o.waste?.streams || []).some((s) => s.source === place.key))
  if (linked) return linked.id
  let best = null
  for (const o of objects) {
    if (o.inactive || o.archived) continue
    const s = matchScore(place, o)
    if (s > 0 && (!best || s > best.s)) best = { id: o.id, s }
  }
  return best?.id || ''
}

// ---------------------------------------------------------------- in den Müllplan eines Objekts

/** Eine Tonne aus dem Plan in die Tonnen eines Objekts mischen (Termine im Zeitraum ersetzt), mit Herkunft source. */
function mergeInto(streams, s, source, newId, replaced) {
  const from = s.dates[0]
  const to = s.dates.at(-1)
  const inside = (d) => d >= from && d <= to
  for (const r of streams.filter((x) => x.type === s.type && x.recurrence?.type !== 'dates')) {
    replaced.add(s.type)
    streams.splice(streams.indexOf(r), 1)
  }
  let target = streams.find((x) => x.type === s.type && x.recurrence?.type === 'dates')
  if (!target) streams.push((target = { id: newId('w'), type: s.type, recurrence: { type: 'dates', dates: [] } }))
  target.recurrence = { type: 'dates', dates: [...new Set([...(target.recurrence.dates || []).filter((d) => !inside(d)), ...s.dates])].sort() }
  const moves = { ...Object.fromEntries(Object.entries(target.moves || {}).filter(([d]) => !inside(d))), ...(s.moves || {}) }
  if (Object.keys(moves).length) target.moves = moves
  else delete target.moves
  if (source) target.source = source
  return s.dates.length
}

/**
 * Tonnen aus der Ablage in den Müllplan eines Objekts: picks [{ key (Adresse), type }]. Je Tonne gelten im Zeitraum
 * des Plans dessen Termine; hatte die Tonne einen Rhythmus, gilt jetzt der Plan. Zurückstellen wie im Plan (am
 * Abholtag oder am Tag danach). Liefert { waste, dates, replaced: [Arten mit Rhythmus], missing: [Arten ohne Termine] }.
 */
export function applyPicks(waste = {}, store = emptyStore(), picks = [], { newId }) {
  const streams = (waste.streams || []).map((s) => structuredClone(s))
  const replaced = new Set()
  const missing = []
  let dates = 0
  let back = ''
  for (const pick of picks) {
    const place = store.places?.[pick.key]
    const s = place?.streams.find((x) => x.type === pick.type)
    if (!s) {
      missing.push(pick.type)
      continue
    }
    dates += mergeInto(streams, s, pick.key, newId, replaced)
    back ||= place.backWhen
  }
  const out = { ...waste, streams, outWhen: waste.outWhen || 'vortag' }
  if (back) out.backWhen = back
  return { waste: out, dates, replaced: [...replaced], missing }
}

/** Alle Tonnen einer Adresse: picks für applyPicks. */
export const picksOfPlace = (place) => place.streams.map((s) => ({ key: place.key, type: s.type }))

/** Objekte, deren Müllplan Termine von dieser Adresse hat. */
export const linkedTo = (objects = [], key) => objects.filter((o) => (o.waste?.streams || []).some((s) => s.source === key))

/**
 * Nach einem neuen Plan: Objekte, deren Tonnen aus Adressen dieses Plans stammen, mit dem neuen Müllplan:
 * [{ object, waste, dates }]. Nur Tonnen mit Herkunft (source) werden erneuert, eigene Eingaben bleiben.
 */
export function refreshObjects(objects = [], store, plan, { newId }) {
  const keys = new Set(plan.places.map((p) => p.key))
  const out = []
  for (const object of objects) {
    const picks = (object.waste?.streams || []).filter((s) => s.source && keys.has(s.source)).map((s) => ({ key: s.source, type: s.type }))
    if (!picks.length) continue
    const res = applyPicks(object.waste, store, picks, { newId })
    if (res.dates) out.push({ object, waste: res.waste, dates: res.dates })
  }
  return out
}

// ---------------------------------------------------------------- Ort wählen, Tonnen anhaken (neue Liegenschaft)

/** Orte in der Ablage: [{ town, count (Adressen), types: [Arten] }] nach Name. */
export function townsOf(store = emptyStore()) {
  const m = new Map()
  for (const p of Object.values(store.places || {})) {
    const t = m.get(p.town) || { town: p.town, count: 0, types: new Set() }
    t.count++
    for (const s of p.streams) t.types.add(s.type)
    m.set(p.town, t)
  }
  return [...m.values()].map((t) => ({ ...t, types: WASTE_TYPES.filter((x) => t.types.has(x)) })).sort((a, b) => a.town.localeCompare(b.town, 'de'))
}

/**
 * Tonnen eines Orts mit ihren Terminvarianten: [{ type, variants: [{ key, addresses, count, first, back }] }].
 * Adressen mit gleichen Terminen (und gleichen Abweichungen) sind eine Variante; key ist die erste Adresse.
 */
export function townTypes(store = emptyStore(), town) {
  const places = Object.values(store.places || {}).filter((p) => p.town === town).sort((a, b) => a.address.localeCompare(b.address, 'de'))
  const out = []
  for (const type of WASTE_TYPES) {
    const groups = new Map()
    for (const p of places) {
      const s = p.streams.find((x) => x.type === type)
      if (!s) continue
      const sig = `${s.dates.join(',')}|${JSON.stringify(s.moves || {})}|${p.backWhen}`
      const g = groups.get(sig) || { key: p.key, addresses: [], count: s.dates.length, first: s.dates[0], back: p.backWhen }
      g.addresses.push(p.address)
      groups.set(sig, g)
    }
    if (groups.size) out.push({ type, variants: [...groups.values()].sort((a, b) => b.addresses.length - a.addresses.length) })
  }
  return out
}

/** Ort eines Objekts: der Ort aus der Ablage, der in Adresse oder Name vorkommt (sonst ''). */
export function townOfObject(object = {}, towns = []) {
  const hay = norm(`${object.address || ''} ${object.city || ''} ${object.name || ''}`)
  return towns.map((t) => t.town || t).find((t) => t && new RegExp(`\\b${norm(t).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\b`).test(hay)) || ''
}

/** Passende Variante für ein Objekt: gleiche Straße, sonst die mit den meisten Adressen. */
export function suggestVariant(variants = [], object = {}) {
  let best = null
  for (const v of variants) {
    const s = Math.max(0, ...v.addresses.map((address) => matchScore({ address }, object)))
    if (s > 0 && (!best || s > best.s)) best = { key: v.key, s }
  }
  return best?.key || variants[0]?.key || ''
}
