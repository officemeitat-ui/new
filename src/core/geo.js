// Fahrzeit aus Adressen: Koordinaten je Objekt (von Hand oder über OpenStreetMap/Nominatim gesucht)
// und eine Schätzung aus der Entfernung. Ohne Routing-Dienst: Luftlinie × Umwegfaktor, geteilt durch
// eine Durchschnittsgeschwindigkeit, plus Zuschlag (Parken, Gehen, Laden), auf 5 Minuten aufgerundet.
// Eine eingetragene Strecke (Regeln → Fahrzeiten) geht immer vor.

export const DETOUR = 1.35 // Straße statt Luftlinie (typisch 1,2–1,4)

/** Entfernung in km (Haversine). */
export function haversineKm(a, b) {
  const rad = (d) => (d * Math.PI) / 180
  const dLat = rad(b.lat - a.lat)
  const dLon = rad(b.lon - a.lon)
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLon / 2) ** 2
  return 2 * 6371 * Math.asin(Math.sqrt(h))
}

export const hasCoords = (o) => Number.isFinite(o?.lat) && Number.isFinite(o?.lon)

/** „47.8095, 13.055“ oder „47,8095 13,055“ → { lat, lon } (nur Österreich und Umgebung), sonst null. */
export function parseCoords(text) {
  const m = String(text || '').trim().match(/^(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)$/)
  if (!m) return null
  const lat = Number(m[1].replace(',', '.'))
  const lon = Number(m[2].replace(',', '.'))
  return lat >= 45 && lat <= 50 && lon >= 8 && lon <= 18 ? { lat, lon } : null
}

export const coordsText = (o) => (hasCoords(o) ? `${o.lat.toFixed(5)}, ${o.lon.toFixed(5)}` : '')

/**
 * Geschätzte Fahrzeit in Minuten zwischen zwei Objekten mit Koordinaten (sonst null).
 * Gleiche Stelle (unter 100 m): 0 Minuten.
 */
export function estimateTravel(a, b, { speedKmh = 35, baseMin = 5, detour = DETOUR } = {}) {
  if (!hasCoords(a) || !hasCoords(b)) return null
  const km = haversineKm(a, b)
  if (km < 0.1) return { minutes: 0, km: 0 }
  const road = km * detour
  const minutes = Math.ceil((baseMin + (road / Math.max(5, speedKmh)) * 60) / 5) * 5
  return { minutes, km: Math.round(road * 10) / 10 }
}

/** Adresse für die Suche (Österreich). limit > 1: mehrere Treffer samt Straße, PLZ und Ort. */
export const nominatimUrl = (address, limit = 1) =>
  `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=${limit}&countrycodes=at${limit > 1 ? '&addressdetails=1' : ''}&q=${encodeURIComponent(address)}`

/** Antwort von Nominatim → { lat, lon, label } oder null. */
export function parseNominatim(json) {
  const hit = Array.isArray(json) ? json[0] : null
  const lat = Number(hit?.lat)
  const lon = Number(hit?.lon)
  return Number.isFinite(lat) && Number.isFinite(lon) ? { lat: Math.round(lat * 1e6) / 1e6, lon: Math.round(lon * 1e6) / 1e6, label: String(hit.display_name || '') } : null
}

const round6 = (n) => Math.round(n * 1e6) / 1e6

/** „Getreidegasse 9, 5020 Salzburg“ aus den Einzelteilen von Nominatim; ohne Straße der Ort, sonst ''. */
export function addressLabel(a = {}) {
  const town = a.city || a.town || a.village || a.municipality || ''
  const road = a.road || a.pedestrian || a.square || a.hamlet || a.neighbourhood || ''
  return [[road, road ? a.house_number : ''].filter(Boolean).join(' '), [a.postcode, town].filter(Boolean).join(' ')].filter(Boolean).join(', ')
}

/** Antwort von Nominatim → Treffer [{ lat, lon, label }], gleiche Anschrift nur einmal. */
export function parseNominatimList(json) {
  const seen = new Set()
  const out = []
  for (const hit of Array.isArray(json) ? json : []) {
    const one = parseNominatim([hit])
    if (!one) continue
    const label = addressLabel(hit.address) || one.label
    if (seen.has(label)) continue
    seen.add(label)
    out.push({ lat: one.lat, lon: one.lon, label })
  }
  return out
}

// ---------------------------------------------------------------- Google Maps (ohne Schlüssel)

/** Was Google suchen soll: die Koordinaten, sonst die Adresse; '' ohne beides. */
const mapsQuery = ({ lat, lon, address } = {}) => (hasCoords({ lat, lon }) ? `${lat},${lon}` : String(address || '').trim())

/** Karte zum Einbetten (iframe). satellite: Luftbild mit Straßennamen; byAddress: Adresse vor Koordinaten. '' ohne beides. */
export function mapsEmbedUrl(place, { satellite = false, zoom = 18, byAddress = false } = {}) {
  const q = (byAddress && String(place?.address || '').trim()) || mapsQuery(place)
  return q ? `https://www.google.com/maps?q=${encodeURIComponent(q)}&z=${zoom}&t=${satellite ? 'h' : 'm'}&hl=de&output=embed` : ''
}

/** Link, der Google Maps öffnet (am Handy die App). */
export function mapsLink(place) {
  const q = mapsQuery(place)
  return q ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(q)}` : ''
}

/** Steht im Feld ein Link von Google Maps statt einer Adresse? */
export const isMapsLink = (text) => /^\s*https?:\/\/(?:(?:www\.|maps\.)?google\.[a-z.]{2,6}\/|maps\.app\.goo\.gl\/|goo\.gl\/maps)/i.test(String(text || ''))

/**
 * Link aus Google Maps → { lat, lon, address } (address '' wenn keine drinsteht) oder null. Der Stecknadel-Punkt
 * (!3d…!4d…) geht vor der Bildmitte (@…). Kurzlinks (maps.app.goo.gl) enthalten keine Koordinaten → null.
 */
export function parseMapsLink(text) {
  if (!isMapsLink(text)) return null
  let link = String(text).trim()
  try {
    link = decodeURIComponent(link.replace(/\+/g, ' '))
  } catch {
    // unvollständig kodiert: so lesen, wie es dasteht
  }
  const num = '(-?\\d+\\.\\d+)'
  const m = link.match(new RegExp(`!3d${num}!4d${num}`)) || link.match(new RegExp(`[?&](?:q|query|ll|destination)=${num}\\s*,\\s*${num}`)) || link.match(new RegExp(`@${num},${num}`))
  const at = m && parseCoords(`${m[1]}, ${m[2]}`)
  if (!at) return null
  const place = link.match(/\/maps\/place\/([^/@]+)/)?.[1]?.trim() || ''
  // nur Text mit Hausnummer oder PLZ ist eine Adresse; Koordinaten („47°48'…“) und reine Namen nicht
  const address = /\d/.test(place) && !/°|^-?\d+\.\d+,/.test(place) ? place.replace(/,?\s*(Österreich|Austria)$/i, '') : ''
  return { lat: round6(at.lat), lon: round6(at.lon), address }
}
