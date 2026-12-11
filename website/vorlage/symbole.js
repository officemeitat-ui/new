// Symbole der Website als eingebettetes SVG (keine Schriftart, keine Anfrage).
// 24 × 24, Linien in currentColor; die Farbe kommt aus dem CSS.
const linie = (inhalt) =>
  `<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${inhalt}</svg>`

export const SYMBOLE = {
  telefon: linie('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>'),
  mail: linie('<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>'),
  ort: linie('<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>'),
  pfeil: linie('<path d="M5 12h14M13 6l6 6-6 6"/>'),
  hoch: linie('<path d="m6 15 6-6 6 6"/>'),
  haken: linie('<circle cx="12" cy="12" r="10"/><path d="m8 12.5 2.7 2.7L16.5 9"/>'),
  menue: linie('<path d="M4 7h16M4 12h16M4 17h16"/>'),
  schliessen: linie('<path d="M6 6l12 12M18 6 6 18"/>'),
  gebaeude: linie('<rect x="4" y="2" width="16" height="20" rx="1"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>'),
  haus: linie('<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>'),
  fenster: linie('<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 3v18M3 12h18"/><path d="m6.5 8 2-2M15.5 17.5l2-2"/>'),
  funke: linie('<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>'),
  schnee: linie('<path d="M12 2v20M4.9 6.5l14.2 11M19.1 6.5 4.9 17.5"/><path d="m9 3.5 3 2 3-2M9 20.5l3-2 3 2M3.5 10.5l3.5.5-1 3.3M20.5 13.5 17 13l1-3.3M5.5 17.8 7 14.6l-3.5-.6M18.5 6.2 17 9.4l3.5.6"/>'),
  matte: linie('<rect x="2" y="8" width="20" height="10" rx="2"/><path d="M6 8v10M10 8v10M14 8v10M18 8v10"/><path d="M9 4.5c1-1 2-1 3 0s2 1 3 0"/>'),
  werkzeug: linie('<path d="M14.7 6.3a4 4 0 0 0 5 5L22 13.6 13.6 22l-2.3-2.3a4 4 0 0 0-5-5L2 10.4 10.4 2z"/>'),
  blatt: linie('<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10z"/><path d="M2 21c0-3 1.9-5.4 5.1-6"/>'),
  schild: linie('<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>'),
  team: linie('<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M16 3.1a4 4 0 0 1 0 7.8M22 21v-2a4 4 0 0 0-3-3.9"/>'),
  kamera: linie('<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>'),
  glocke: linie('<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>'),
  kalender: linie('<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'),
  uhr: linie('<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>'),
  sprache: linie('<path d="M5 8l6 6M4 14l6-6 2-3M2 5h12M7 2h1M22 22l-5-10-5 10M14 18h6"/>'),
  euro: linie('<path d="M4 10h12M4 14h9"/><path d="M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2"/>'),
  handy: linie('<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>'),
  stern: linie('<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>'),
}

export function symbol(name) {
  const s = SYMBOLE[name]
  if (!s) throw new Error(`Symbol „${name}“ gibt es nicht (website/vorlage/symbole.js).`)
  return s
}
