// Google Maps in der App: Karte oder Luftbild zu einer Adresse, ohne Schlüssel und ohne Kosten (eingebettete Karte,
// frame-src in staticwebapp.config.json). Geladen wird sie erst, wenn sie zu sehen ist; dabei geht die Adresse des
// Objekts an Google. Benutzt im Objektblatt (views/objekt-blatt.js), im Lageplan (ui/lageplan.js) und in der Objektakte.
// Zeichnen geht auf der eingebetteten Karte nicht: dafür ist das Luftbild im Lageplan da.

import { mapsEmbedUrl, mapsLink } from '../core/geo.js'
import { app, registerActions } from './context.js'
import { esc } from './shared.js'

const isSat = (fallback) => app.ui.gmSat ?? fallback

/** Karte mit Umschalter „Karte / Luftbild“ und Link. place: { lat, lon, address }; satellite: Luftbild als Vorgabe;
 * byAddress: nach der Adresse suchen (Google kennt das Haus genauer), Koordinaten nur ohne Adresse. */
export function googleMap(place, { satellite = false, byAddress = false, title = '', empty = 'Adresse eintragen, dann zeigt Google Maps hier das Objekt.' } = {}) {
  const sat = isSat(satellite)
  const url = mapsEmbedUrl(place, { satellite: sat, byAddress })
  if (!url) return `<div class="gmap gmap-empty"><p><strong>Google Maps</strong><br>${esc(empty)}</p></div>`
  const kind = (id, label, on) => `<button type="button" class="btn small${on ? ' primary' : ''}" data-action="gm-kind" data-kind="${id}" data-url="${esc(mapsEmbedUrl(place, { satellite: id === 'luftbild', byAddress }))}" aria-pressed="${on}">${label}</button>`
  return `<div class="gmap"><iframe src="${esc(url)}" title="Google Maps${title ? `: ${esc(title)}` : ''}" loading="lazy" referrerpolicy="no-referrer" allowfullscreen></iframe>
    <div class="gmap-bar"><span class="seg">${kind('karte', 'Karte', !sat)}${kind('luftbild', 'Luftbild', sat)}</span><a class="btn small" href="${esc(mapsLink(place))}" target="_blank" rel="noopener">In Google Maps öffnen</a></div></div>`
}

registerActions({
  'gm-kind': (el) => {
    app.ui.gmSat = el.dataset.kind === 'luftbild'
    const box = el.closest('.gmap')
    box.querySelector('iframe').src = el.dataset.url
    for (const b of box.querySelectorAll('[data-action="gm-kind"]')) {
      const on = b === el
      b.classList.toggle('primary', on)
      b.setAttribute('aria-pressed', String(on))
    }
  },
})
