// Notfall-Anleitung je Objekt (Liegenschaftsbetreuung → Notdienstprotokoll und Objektakte): wen man anruft
// (Liftfirma, Installateur, Elektriker …), wo was ist (Haupthahn, Sicherungen, Lift-Maschinenraum …) und was zu tun
// ist – je Art des Notfalls. Ohne eigene Schritte gilt eine sichere Grundanleitung. Dazu Unterpunkte („Was ist
// passiert?“) und die Fachfirma für das Notdienstprotokoll. Reine Funktionen (test/notfall.test.js).
//
// notdienst/notdienst.json → guides: { objektId: { contacts: [{ trade, company, phone, note }],
//   places: { haupthahn, strom, lift, heizung, gas, schluessel, sonstiges }, steps: { Art: 'eine Zeile je Schritt' },
//   updatedAt, updatedBy } }
// Keine Codes, PINs oder Passwörter: die Anleitung lesen alle mit Zugriff auf den Notdienst.

/** Fachfirmen, die man ruft. */
export const TRADES = {
  liftfirma: 'Liftfirma',
  installateur: 'Installateur',
  elektriker: 'Elektriker',
  heizung: 'Heizungsfirma',
  kanal: 'Kanalservice',
  schluessel: 'Schlüsseldienst',
  glaser: 'Glaser',
  dachdecker: 'Dachdecker',
  brandschutz: 'Brandmeldeanlage (Errichter, Wartung)',
  hausverwaltung: 'Hausverwaltung',
  sonstige: 'Andere Firma',
}

/** Welche Fachfirma zur Art des Notfalls gehört (die erste ist die übliche). */
export const CATEGORY_TRADES = {
  lift: ['liftfirma'],
  brand: ['brandschutz', 'elektriker'],
  wasser: ['installateur'],
  abfluss: ['kanal', 'installateur'],
  heizung: ['heizung', 'installateur'],
  strom: ['elektriker'],
  gas: ['installateur', 'heizung'],
  tuer: ['schluessel'],
  glas: ['glaser'],
  unwetter: ['dachdecker'],
  einbruch: ['schluessel', 'glaser'],
  sonstiges: [],
}

/** „Was ist passiert?“ je Art. */
export const SUBTYPES = {
  lift: ['Person eingeschlossen', 'Lift steht / fährt nicht', 'Notruf ausgelöst', 'Tür schließt oder öffnet nicht', 'Lift hält nicht bündig (Stufe)', 'Geräusche, Ruckeln'],
  wasser: ['Rohrbruch', 'Wasser tritt aus (Decke, Wand, Boden)', 'Kein Wasser', 'Kein Warmwasser', 'Wasser im Keller'],
  abfluss: ['WC oder Abfluss verstopft', 'Rückstau im Keller', 'Geruch aus dem Kanal'],
  heizung: ['Heizung ausgefallen', 'Kein Warmwasser', 'Störung am Kessel', 'Heizung undicht'],
  strom: ['Stromausfall ganzes Haus', 'Stromausfall Teilbereich', 'Licht im Stiegenhaus aus', 'Sicherung oder FI fällt', 'Brandgeruch, Funken'],
  gas: ['Gasgeruch im Haus', 'Gasgeruch im Freien'],
  brand: ['Brandalarm ausgelöst', 'Fehlalarm', 'Störung an der Zentrale', 'Rauch oder Feuer gesehen'],
  tuer: ['Haustür schließt nicht', 'Tor defekt', 'Schloss defekt', 'Ausgesperrt'],
  glas: ['Scheibe gebrochen', 'Glastür beschädigt'],
  unwetter: ['Sturmschaden am Dach', 'Baum oder Ast umgestürzt', 'Wasser dringt ein', 'Hagel'],
  einbruch: ['Einbruch', 'Vandalismus, Graffiti', 'Tür aufgebrochen'],
  sonstiges: [],
}

/** Wo ist was? (für das Team vor Ort) */
export const PLACES = [
  ['haupthahn', 'Haupthahn Wasser'],
  ['strom', 'Sicherungen, Hauptschalter'],
  ['lift', 'Lift: Maschinenraum, Notruf, Anlagennummer'],
  ['heizung', 'Heizraum, Kessel'],
  ['gas', 'Gas-Absperrhahn'],
  ['brandmelder', 'Brandmeldezentrale, Feuerwehrschlüsseldepot'],
  ['schluessel', 'Schlüssel für Technikräume'],
  ['sonstiges', 'Sonstiges (Sammelplatz, Feuerlöscher …)'],
]
/** Welche Orte zu welcher Art gehören. */
const CATEGORY_PLACES = {
  lift: ['lift', 'schluessel'],
  wasser: ['haupthahn', 'strom', 'schluessel'],
  abfluss: ['haupthahn'],
  heizung: ['heizung', 'strom', 'schluessel'],
  strom: ['strom', 'schluessel'],
  gas: ['gas', 'sonstiges'],
  brand: ['brandmelder', 'sonstiges'],
  tuer: ['schluessel'],
  glas: [],
  unwetter: ['sonstiges'],
  einbruch: ['schluessel'],
  sonstiges: ['sonstiges'],
}

/** Notrufnummern in Österreich. */
export const NUMBERS = [
  ['122', 'Feuerwehr'],
  ['133', 'Polizei'],
  ['144', 'Rettung'],
  ['112', 'Euro-Notruf'],
  ['128', 'Gas-Notruf'],
  ['141', 'Ärztenotdienst'],
]

/** Sichere Grundanleitung je Art (gilt, solange das Objekt keine eigenen Schritte hat). */
export const DEFAULT_STEPS = {
  lift: [
    'Mit der eingeschlossenen Person sprechen und beruhigen. Ist jemand verletzt oder fühlt sich schlecht: sofort Rettung 144.',
    'Notdienst der Liftfirma anrufen und die Anlagennummer sagen (steht im Lift oder unten bei „Wo ist was?“).',
    'Nicht selbst befreien: Türen nicht aufhebeln, keine Hebel oder Handräder im Maschinenraum bedienen. Das darf nur die Liftfirma oder eine eingewiesene Person.',
    'Bis die Liftfirma kommt, bei der Person bleiben und in Kontakt sein.',
    'Lift sperren und „Außer Betrieb“ anbringen, bis die Liftfirma ihn freigibt.',
    'Uhrzeiten notieren (Anruf, Ankunft, Befreiung) und die Hausverwaltung informieren.',
  ],
  wasser: [
    'Wasser abdrehen: Absperrventil beim Schaden oder den Haupthahn (siehe „Wo ist was?“).',
    'Kommt Wasser an Steckdosen, Lampen oder Verteiler: Sicherung dieses Bereichs ausschalten, nicht ins Wasser treten.',
    'Installateur anrufen.',
    'Wasser aufnehmen, Sachen in Sicherheit bringen, Fotos machen.',
    'Betroffene Bewohner und die Hausverwaltung informieren. Größerer Schaden: Schadensfall anlegen (Versicherung).',
  ],
  abfluss: [
    'Aushang: Abfluss bzw. WC nicht benutzen.',
    'Kanalservice oder Installateur anrufen.',
    'Bei Rückstau im Keller: Sachen hochstellen, Fotos machen, Hausverwaltung informieren.',
  ],
  heizung: [
    'Anzeige oder Störmeldung am Kessel ablesen und fotografieren.',
    'Störung nur quittieren, wenn du dafür eingewiesen bist, und nur einmal.',
    'Heizungsfirma anrufen.',
    'Riecht es nach Gas: sofort wie bei „Gasgeruch“ vorgehen.',
    'Hausverwaltung informieren, bei Kälte Bewohner benachrichtigen.',
  ],
  strom: [
    'Ganzes Haus oder nur ein Teil? Sind auch die Nachbarhäuser dunkel, ist es eine Störung im Netz: Netzbetreiber melden.',
    'Sicherungskasten prüfen (siehe „Wo ist was?“). Ausgelösten FI oder Sicherung einmal einschalten. Fällt er wieder: Elektriker anrufen.',
    'Brandgeruch, Rauch oder Funken: nichts einschalten, Feuerwehr 122.',
    'Steckt jemand im Lift fest: wie bei „Lift“ vorgehen.',
  ],
  gas: [
    'Keine Lichtschalter, Klingeln oder Elektrogeräte bedienen, nicht rauchen, kein Feuer.',
    'Fenster und Türen öffnen.',
    'Gas-Absperrhahn schließen, wenn das gefahrlos geht.',
    'Haus verlassen und Bewohner warnen (klopfen, nicht läuten).',
    'Von draußen den Gas-Notruf 128 anrufen.',
  ],
  brand: [
    'Bei Rauch oder Feuer: Menschen warnen, Gebäude verlassen, Feuerwehr 122 rufen. Nicht selbst löschen, wenn es gefährlich ist.',
    'Zur Brandmeldezentrale gehen (wo sie ist, steht unten) und ablesen, welcher Melder ausgelöst hat.',
    'Ist die Feuerwehr alarmiert (Übertragung), auf sie warten und ihr den Weg zeigen.',
    'Alarm nur quittieren oder zurückstellen, wenn ihr dafür eingeschult seid und kein Feuer vorliegt.',
    'Fehlalarm oder Störung: die Firma der Brandmeldeanlage und die Hausverwaltung anrufen.',
    'Uhrzeit, Melder und Ursache hier notieren.',
  ],
  tuer: [
    'Tür oder Tor sichern, damit niemand Unbefugter hinein kann.',
    'Schlüsseldienst anrufen, Schlüssel im Schlüsselbuch prüfen.',
    'Hausverwaltung informieren.',
  ],
  glas: [
    'Scherben absperren oder wegräumen (Handschuhe), Gefahr für Personen vermeiden.',
    'Glaser für eine Notverglasung anrufen.',
    'Fotos machen, Hausverwaltung informieren, Schadensfall anlegen.',
  ],
  unwetter: [
    'Nicht aufs Dach steigen. Gefährdete Bereiche absperren (Dachziegel, Äste).',
    'Akute Gefahr: Feuerwehr 122.',
    'Dachdecker oder passende Firma anrufen, Fotos machen.',
    'Hausverwaltung informieren, Schadensfall anlegen.',
  ],
  einbruch: [
    'Nichts berühren, Spuren nicht verändern.',
    'Polizei 133 anrufen.',
    'Hausverwaltung informieren, Tür bzw. Fenster notdürftig sichern lassen (Schlüsseldienst, Glaser).',
    'Fotos machen, Schadensfall anlegen.',
  ],
  sonstiges: ['Lage einschätzen. Gefahr für Menschen: Euro-Notruf 112.', 'Passende Firma und die Hausverwaltung informieren.'],
}

const text = (v) => String(v ?? '').trim()
const SECRET = /\b(pin|code|passwort|kennwort|password|alarmcode)\b\s*[:=]?\s*\d{3,}|\b\d{4,6}\s*#/i

/** Anleitung bereinigt (leere Kontakte und Felder weg). */
export function cleanGuide(g = {}) {
  const contacts = (g.contacts || [])
    .map((c) => ({ trade: TRADES[c.trade] ? c.trade : 'sonstige', company: text(c.company), phone: text(c.phone), note: text(c.note) }))
    .filter((c) => c.company || c.phone)
  const places = Object.fromEntries(PLACES.map(([k]) => [k, text(g.places?.[k])]).filter(([, v]) => v))
  const steps = Object.fromEntries(Object.entries(g.steps || {}).map(([k, v]) => [k, text(v)]).filter(([k, v]) => v && DEFAULT_STEPS[k]))
  return { contacts, places, steps }
}

/** Prüft vor dem Speichern: Fehlertext oder ''. */
export function guideProblem(g = {}) {
  const all = [...(g.contacts || []).flatMap((c) => [c.company, c.note]), ...Object.values(g.places || {}), ...Object.values(g.steps || {})]
  if (all.some((t) => SECRET.test(text(t)))) return 'Bitte keine Codes, PINs oder Passwörter eintragen: die Anleitung sehen alle mit Zugriff auf den Notdienst.'
  const bad = (g.contacts || []).find((c) => text(c.phone) && !/^[+\d][\d\s/()-]{4,}$/.test(text(c.phone)))
  if (bad) return `Die Telefonnummer bei „${text(bad.company) || TRADES[bad.trade] || 'Firma'}“ ist nicht lesbar.`
  return ''
}

/** Schritte als Liste: eigene (eine Zeile je Schritt) oder die Grundanleitung. */
export function stepsOf(guide = {}, category) {
  const own = text(guide.steps?.[category])
  if (own) return { own: true, list: own.split(/\n+/).map((l) => l.replace(/^\s*(\d+[.)]|[-•*])\s*/, '').trim()).filter(Boolean) }
  return { own: false, list: DEFAULT_STEPS[category] || DEFAULT_STEPS.sonstiges }
}

/**
 * Was im Notfall zu tun ist, für ein Objekt und eine Art: { contacts (passende Firmen zuerst, Hausverwaltung danach),
 * places [[Bezeichnung, Text]], steps, own (eigene Schritte?), numbers }.
 */
export function guideFor(guide = {}, category = 'sonstiges') {
  const trades = CATEGORY_TRADES[category] || []
  const contacts = (guide.contacts || []).filter((c) => c.company || c.phone)
  const rank = (c) => (trades.includes(c.trade) ? trades.indexOf(c.trade) : c.trade === 'hausverwaltung' ? 50 : 99)
  const matching = contacts.filter((c) => rank(c) < 99).sort((a, b) => rank(a) - rank(b))
  const wanted = CATEGORY_PLACES[category] || []
  const places = PLACES.filter(([k]) => wanted.includes(k) && text(guide.places?.[k])).map(([k, label]) => [label, text(guide.places[k])])
  const s = stepsOf(guide, category)
  const missingTrade = trades[0] && !matching.some((c) => c.trade === trades[0]) ? TRADES[trades[0]] : ''
  return { contacts: matching, places, steps: s.list, own: s.own, numbers: NUMBERS, missingTrade }
}

/** Wie vollständig ist die Anleitung? { done, total, missing: [Text] } – für die Objektakte. */
export function guideStatus(guide = {}, { lift = false } = {}) {
  const has = (t) => (guide.contacts || []).some((c) => c.trade === t && (c.phone || c.company))
  const checks = [
    ['Installateur', has('installateur')],
    ['Elektriker', has('elektriker')],
    ['Hausverwaltung', has('hausverwaltung')],
    ['Haupthahn Wasser', !!text(guide.places?.haupthahn)],
    ['Sicherungen', !!text(guide.places?.strom)],
  ]
  if (lift) checks.push(['Liftfirma', has('liftfirma')], ['Lift: Maschinenraum, Anlagennummer', !!text(guide.places?.lift)])
  return { done: checks.filter(([, ok]) => ok).length, total: checks.length, missing: checks.filter(([, ok]) => !ok).map(([t]) => t) }
}

/** Telefonnummer für einen tel:-Link. */
export const telHref = (phone) => `tel:${text(phone).replace(/[^\d+]/g, '')}`
