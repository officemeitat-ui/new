// Koordinaten zu einer Adresse über OpenStreetMap (Nominatim). Nutzungsbedingungen: höchstens eine
// Anfrage pro Sekunde, nur für einzelne Adressen bzw. einmalig für die Objektliste.

import { nominatimUrl, parseNominatim, parseNominatimList } from '../core/geo.js'

let last = 0

async function ask(url) {
  const wait = last + 1100 - Date.now()
  if (wait > 0) await new Promise((r) => setTimeout(r, wait))
  last = Date.now()
  const res = await fetch(url, { headers: { Accept: 'application/json', 'Accept-Language': 'de' } })
  if (!res.ok) throw new Error(`OpenStreetMap antwortet ${res.status}`)
  return res.json()
}

/** Sucht eine Adresse; liefert { lat, lon, label } oder null. Wartet, damit höchstens 1 Anfrage je Sekunde läuft. */
export const geocode = async (address) => parseNominatim(await ask(nominatimUrl(address)))

/** Bis zu fünf passende Adressen zur Auswahl: [{ lat, lon, label }]. */
export const geocodeChoices = async (address) => parseNominatimList(await ask(nominatimUrl(address, 5)))
