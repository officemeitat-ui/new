// Nachhaltigkeitsbericht (Betriebsmittel → Nachhaltigkeit, Kürzel nh-): Reinigungsmittel (Verbrauch aus den Ausgaben von
// Material & Lager, Anteil mit Umweltzeichen, Anteil mit Gefahrenkennzeichnung, je Objekt und je m²), Fahrten und CO₂ (km aus
// Fahrtenbuch bzw. km-Ständen, Treibstoff in Litern, Faktoren je Antrieb) sowie Wasser, Strom, Heizung und Abfall des eigenen
// Betriebs (von Hand je Jahr). Ergebnis je Jahr mit Vergleich zum Vorjahr, als PDF für Kunden und Ausschreibungen.
// Reine Funktionen (test/nachhaltigkeit.test.js); Oberfläche: ui/views/nachhaltigkeit.js, PDF: export/nachhaltigkeit-pdf.js.
// Einstellungen in material/material.json → settings.sustainability { eco: [Artikel-ID], fuel: { Fahrzeug: Antrieb },
// manual: { Jahr: { water, power, heat, waste } }, factors }.
//
// CO₂-Faktoren (Vorgaben, änderbar; Quelle: Umweltbundesamt Österreich, Durchschnittswerte, ohne Gewähr): Diesel 2,65 kg je
// Liter bzw. 0,17 kg je km (Transporter), Benzin 2,37 kg je Liter bzw. 0,15 kg je km, Elektro 0,03 kg je km
// (österreichischer Strommix), Strom 0,13 kg je kWh, Heizung (Gas) 0,20 kg je kWh.

export const FUELS = { diesel: 'Diesel', benzin: 'Benzin', elektro: 'Elektro', hybrid: 'Hybrid' }
export const FACTORS = { dieselL: 2.65, benzinL: 2.37, dieselKm: 0.17, benzinKm: 0.15, elektroKm: 0.03, hybridKm: 0.11, powerKwh: 0.13, heatKwh: 0.2 }
const VOLUME_UNITS = { l: 1, liter: 1, ml: 0.001, kg: 1, g: 0.001 }

const r1 = (n) => Math.round((Number(n) || 0) * 10) / 10
const num = (v) => Number(String(v ?? '').replace(/\s/g, '').replace(',', '.')) || 0

/** Menge eines Artikels in Litern bzw. kg: Einheit l/kg direkt, sonst Gebinde (packSize, z. B. „10 l“) × Anzahl. */
export function volumeOf(article = {}, qty) {
  const q = Math.abs(Number(qty) || 0)
  const unit = String(article.unit || '').trim().toLowerCase()
  if (VOLUME_UNITS[unit] !== undefined) return q * VOLUME_UNITS[unit]
  const m = /([\d.,]+)\s*(l|liter|ml|kg|g)\b/i.exec(String(article.packSize || article.name || ''))
  if (m) return q * num(m[1]) * VOLUME_UNITS[m[2].toLowerCase()]
  return 0
}

/** Ist der Artikel ein Reinigungsmittel? (Kategorie bzw. Gefahrenangaben am Artikel) */
export const isChemical = (a = {}) => /reinig|chemie|desinf|mittel|pflege|seife|konzentrat/i.test(`${a.category || ''} ${a.name || ''}`) || !!(a.haz?.ghs || []).length

/**
 * Reinigungsmittel eines Zeitraums aus den Ausgaben: { liters, eco, ecoShare, hazardous, hazardShare, byObject [{ objectId,
 * liters }], byArticle [{ articleId, name, liters }], unknown (Ausgaben ohne Liter-Angabe) }.
 */
export function chemicals({ articles = [], moves = [], from, to, eco = [] } = {}) {
  const art = new Map(articles.map((a) => [a.id, a]))
  const ecoSet = new Set(eco)
  let liters = 0
  let ecoL = 0
  let hazL = 0
  let unknown = 0
  const byObject = new Map()
  const byArticle = new Map()
  for (const m of moves) {
    if (m.kind !== 'ausgabe' || !m.date || m.date < from || m.date > to) continue
    const a = art.get(m.articleId)
    if (!a || !isChemical(a)) continue
    const v = volumeOf(a, m.qty)
    if (!v) {
      unknown++
      continue
    }
    liters += v
    if (ecoSet.has(a.id)) ecoL += v
    if ((a.haz?.ghs || []).length) hazL += v
    if (m.objectId) byObject.set(m.objectId, (byObject.get(m.objectId) || 0) + v)
    byArticle.set(a.id, (byArticle.get(a.id) || 0) + v)
  }
  return {
    liters: r1(liters),
    eco: r1(ecoL),
    ecoShare: liters ? Math.round((ecoL / liters) * 100) : null,
    hazardous: r1(hazL),
    hazardShare: liters ? Math.round((hazL / liters) * 100) : null,
    byObject: [...byObject].map(([objectId, l]) => ({ objectId, liters: r1(l) })).sort((a, b) => b.liters - a.liters),
    byArticle: [...byArticle].map(([articleId, l]) => ({ articleId, name: art.get(articleId)?.name || '', liters: r1(l) })).sort((a, b) => b.liters - a.liters),
    unknown,
  }
}

/** Liter je m² und Monat (Fläche aus der Kalkulation des Objekts), für den Vergleich der Objekte. */
export const perM2 = (liters, m2, months) => (m2 > 0 && months > 0 ? Math.round((liters / m2 / months) * 1000 * 100) / 100 : null) // ml je m² und Monat

/**
 * Fahrten und CO₂: vehicles [{ id, label, plate }], km je Fahrzeug { id: km }, liters je Fahrzeug { id: { diesel?, benzin? } }
 * (aus Tankrechnungen, falls bekannt), fuel { id: Antrieb }. Liter gehen vor km. Ergebnis { km, co2Kg, rows }.
 */
export function vehicleCo2({ vehicles = [], km = {}, liters = {}, fuel = {}, factors = FACTORS } = {}) {
  const f = { ...FACTORS, ...factors }
  const rows = vehicles.map((v) => {
    const kind = FUELS[fuel[v.id]] ? fuel[v.id] : 'diesel'
    const l = Number(liters[v.id]?.liters) || 0
    const k = Number(km[v.id]) || 0
    const byLiter = l && (kind === 'diesel' || kind === 'benzin') ? l * f[`${kind}L`] : 0
    const co2 = byLiter || k * (f[`${kind}Km`] ?? f.dieselKm)
    return { id: v.id, label: v.label || v.plate || '', fuel: kind, km: Math.round(k), liters: r1(l), co2Kg: Math.round(co2), basis: byLiter ? 'Liter' : 'km' }
  })
  return { km: rows.reduce((s, r) => s + r.km, 0), co2Kg: rows.reduce((s, r) => s + r.co2Kg, 0), rows }
}

/** Betrieb (von Hand): Wasser m³, Strom kWh, Heizung kWh, Abfall kg → CO₂ für Strom und Heizung. */
export function siteFootprint(manual = {}, factors = FACTORS) {
  const f = { ...FACTORS, ...factors }
  const water = num(manual.water)
  const power = num(manual.power)
  const heat = num(manual.heat)
  const waste = num(manual.waste)
  return { water, power, heat, waste, co2Kg: Math.round(power * f.powerKwh + heat * f.heatKwh) }
}

/** Vergleich zum Vorjahr in % (null ohne Vorjahr). */
export const change = (now, before) => (before > 0 ? Math.round(((now - before) / before) * 100) : null)

/** Kennzahlen für den Bericht: { chem, fleet, site, co2Kg (gesamt), co2PerEmployee } */
export function summary({ chem, fleet, site, employees = 0 }) {
  const co2Kg = (fleet?.co2Kg || 0) + (site?.co2Kg || 0)
  return { chem, fleet, site, co2Kg, co2PerEmployee: employees ? Math.round(co2Kg / employees) : null }
}
