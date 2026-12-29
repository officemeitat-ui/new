// Module und Rollen: Ein Tool für mehrere Aufgaben (Dienstplan, Lohn,
// Wasserzähler, Objektkontrolle …). Jede Rolle sieht bestimmte Module und darf
// in bestimmten Modulen ändern. Rollen kommen aus Entra ID: App-Rollen (auch
// über Gruppen zugewiesen) oder Mitgliedschaft in Microsoft-Gruppen
// (config.json → access.groups), dazu E-Mail-Listen in config.json.
//
// Echte Trennung der Daten: Jedes Modul speichert in eigenen Ordnern
// (data-service.js, dataRights). Die App liest nur die Ordner, die die Rolle
// braucht; die Rechte in SharePoint sichern das zusätzlich ab.
//
// zaehler, kontrolle, objektmappe und matten sind die eigenen Werkzeuge
// (werkzeuge/, src/ui/views/tools.js): Sie speichern selbst in ihren Ordnern
// der Bibliothek; die Rolle entscheidet, wer sie in der App sieht.
// matten ist zugleich das Büro-Modul Mattenwechsel (Liegeplätze, Übernahme,
// Kalender, Touren planen und freigeben; Datei matten/matten.json), mattentour der
// Bereich der Fahrer (eigene Touren unter matten/touren/).

export const MODULES = {
  planung: 'Einsatzplanung',
  auswertung: 'Auswertung & Lohn',
  // Stammdaten = Mitarbeitende (Stammblatt, Einfügen aus Excel). Objekte, Leistungen, Zuweisung, Regeln und
  // Berechtigungen sind ein eigener Bereich (verwaltung): Wer Personal verwaltet, ändert damit nicht den Reinigungsplan,
  // die Arbeitszeit-Regeln oder die Rechte. Beides liegt in derselben Datei (daten/stammdaten.json): Die Trennung wirkt
  // in der App (Ansichten, Aktionen), SharePoint trennt nur nach Ordnern.
  stammdaten: 'Mitarbeitende (Stammdaten)',
  verwaltung: 'Objekte, Regeln & Berechtigungen',
  zaehler: 'Wasserzähler-Ablesung',
  kontrolle: 'Objektkontrolle',
  objektmappe: 'Objektdoku',
  matten: 'Mattenwechsel',
  // Fahrer: eigene Touren und Wechsel bestätigen – keine Preise, kein Kundenstamm, keine Liegeplätze bearbeiten
  mattentour: 'Mattenwechsel Fahrer',
  fahrzeuge: 'Fahrzeuge & Reifen',
  reklamationen: 'Reklamationen',
  material: 'Material & Lager',
  schluessel: 'Schlüsselbuch',
  unterweisungen: 'Unterweisungen & Fristen',
  anlagen: 'Anlagen & Prüffristen',
  // eigene Reinigungsgeräte der Firma (Inventar, Prüfungen, Reparaturen, Ausgabe); nicht die Anlagen beim Kunden
  geraete: 'Geräte & Maschinen',
  regie: 'Regieberichte',
  qualitaet: 'Qualitätsmessung',
  arbeitsschutz: 'Arbeitsschutz',
  // Angaben zu Gefahren und Sicherheitsdatenblatt am Material-Artikel (Arbeitsstoffverzeichnis), ohne Evaluierung
  arbeitsstoffe: 'Arbeitsstoffe',
  zufriedenheit: 'Kundenzufriedenheit',
  termine: 'Termine',
  fakturierung: 'Fakturierung',
  // Vertrieb: Anfrage → Besichtigung → Kalkulation → Angebot → Auftrag (Kunden und Angebote in der Fakturierung)
  vertrieb: 'Vertrieb',
  einkauf: 'Einkauf & Kasse',
  // Bewerbungen mit Unterlagen (eng: Personalverwaltung, Vollzugriff); Eintritt & Austritt auch für die Lohnverrechnung
  bewerber: 'Bewerbungen',
  eintritt: 'Eintritt & Austritt',
  // Mitteilungen an Mitarbeitende mit Lesebestätigung (verfassen, übersetzen, Übersicht); lesen und bestätigen kann
  // jede Person die eigenen, ohne dieses Modul (Postfach der Konten bzw. „Mein Plan“)
  mitteilungen: 'Mitteilungen',
  // Mitarbeiterakte: Vermerke (z. B. aus der Objektkontrolle) und Mitarbeitergespräche; eng: Personalverwaltung, Vollzugriff
  akte: 'Mitarbeiterakte',
  // Posteingang: E-Mails und Belege erkennen und als Entwurf übergeben. Nur Vollzugriff (Büro): Im Postfach landet
  // alles (Krankmeldungen, Bewerbungen, Rechnungen, Kündigungen); eigene Rollen über config.json → access.roles
  posteingang: 'Posteingang',
  // Interne Aufgaben (wer macht was bis wann): alle Büro-Rollen, damit man einander Aufgaben geben kann. Die Datei ist
  // für die Zusammenarbeit gedacht, nicht für Vertrauliches.
  aufgaben: 'Aufgaben',
  // Formulare & Protokolle: eigene Checklisten, Abnahme- und Kontrollprotokolle (Vorlagen mit Feldern, ausgefüllt mit
  // Fotos und Unterschrift); Objektordner: Dokumente und Angaben je Objekt an einem Ort; Schadensfälle: Schäden beim
  // Kunden mit Versicherungsfall; Subunternehmer: Firmen mit Nachweisen (Gewerbe, Versicherung, HFU-Liste) und Einsätzen
  formulare: 'Formulare & Protokolle',
  objektordner: 'Objektordner',
  schaeden: 'Schadensfälle',
  subunternehmer: 'Subunternehmer',
  // Notdienstprotokoll: Notrufe in der Liegenschaftsbetreuung (wer rief an, was war, wann vor Ort, was gemacht)
  notdienst: 'Notdienstprotokoll',
}

// Zusatzleistungen, die Kunden im Kundenbereich anfragen (core/zusatzleistungen.js), sind kein eigenes Modul: abholen,
// ablehnen und den Stand zurückmelden darf, wer den Kundenbereich verwaltet (Reklamationen oder Einsatzplanung bearbeiten),
// das Angebot daraus, wer die Fakturierung bearbeitet (requestRights); Ordner zusatzleistungen/ in storage/data-service.js.

/** Die eigenen Werkzeuge (werkzeuge/): speichern selbst in ihren Ordnern, die Rolle braucht dafür keinen Ordner der App. */
export const TOOL_MODULES = ['zaehler', 'kontrolle', 'objektmappe']

/** Modul einer Ansicht, wenn sie keines angibt: nach ihrer Gruppe im Register. */
export const GROUP_MODULE = { plan: 'planung', auswertung: 'auswertung', stamm: 'stammdaten', service: 'kontrolle', fuhrpark: 'fahrzeuge', lager: 'material' }

// Rollen-IDs = App-Rollen in Entra ID (Wert z. B. „Dienstplan.Ableser“ oder „ableser“)
export const DEFAULT_ROLES = {
  disposition: { label: 'Vollzugriff (Büro, IT)', modules: '*', edit: '*' },
  // Qualitätsmessung: Objektmanagement und Objektleitung messen beim Kunden (der Objektservice misst sich nicht selbst)
  // Arbeitsschutz: Objektmanagement und Objektleitung lesen (Arbeitsstoffe, Betriebsanweisungen drucken, Evaluierung);
  // bearbeiten nur der Vollzugriff; die Angaben am Artikel (Gefahren, Sicherheitsdatenblatt) pflegt das Lager
  // Kundenzufriedenheit: Objektmanagement und Objektleitung lesen die Auswertung ihrer Objekte; Fragen, Rhythmus und
  // Einladungen nur Vollzugriff (bzw. eine eigene Rolle mit Bearbeiten, die auch den Kundenbereich bearbeitet)
  objektmanagement: { label: 'Objektmanagement', modules: ['planung', 'kontrolle', 'objektmappe', 'reklamationen', 'material', 'schluessel', 'termine', 'anlagen', 'regie', 'qualitaet', 'arbeitsschutz', 'zufriedenheit', 'aufgaben', 'formulare', 'objektordner', 'schaeden', 'notdienst'], edit: ['kontrolle', 'objektmappe', 'reklamationen', 'material', 'schluessel', 'termine', 'anlagen', 'regie', 'qualitaet', 'aufgaben', 'formulare', 'objektordner', 'schaeden', 'notdienst'] },
  vorarbeiter: { label: 'Vorarbeiter/in', modules: ['zaehler'], edit: ['zaehler'] },
  // Mattenwechsel Büro (Rollen-ID bleibt „mattenwechsel“, damit die Gruppe in config.json weiter gilt): Werkzeug,
  // Liegeplätze, Kalender, Touren planen und freigeben; Rechnungsentwürfe nur mit Recht auf die Fakturierung
  mattenwechsel: { label: 'Mattenwechsel Büro', modules: ['matten', 'mattentour', 'aufgaben'], edit: ['matten', 'mattentour', 'aufgaben'] },
  // Fahrer Mattenwechsel: nur die eigenen Touren (matten/touren/), keine Preise, kein Kundenstamm
  mattenfahrer: { label: 'Fahrer Mattenwechsel', modules: ['mattentour'], edit: ['mattentour'] },
  // Eintritt & Austritt: Checklisten (Anmeldung, Abmeldung, Zeitkonto); Bewerbungsunterlagen sieht sie nicht
  lohnverrechnung: { label: 'Lohnverrechnung', modules: ['auswertung', 'eintritt', 'aufgaben'], edit: ['auswertung', 'eintritt', 'aufgaben'] },
  // Bewerbungen bis zur Zusage, Mitarbeitende anlegen (Stammdaten), Unterweisungen und Gesprächstermine; das
  // Schlüsselbuch nur lesen (Ausgabe und Rückgabe in der Checkliste sehen, Quittung drucken)
  // Mitteilungen an Mitarbeitende: verfassen, übersetzen, Lesebestätigungen und Nachweis
  personalverwaltung: { label: 'Personalverwaltung', modules: ['bewerber', 'eintritt', 'stammdaten', 'unterweisungen', 'termine', 'schluessel', 'mitteilungen', 'akte', 'aufgaben'], edit: ['bewerber', 'eintritt', 'stammdaten', 'unterweisungen', 'termine', 'mitteilungen', 'akte', 'aufgaben'] },
  // Geräte & Maschinen: Objektleitung und Lager & Einkauf pflegen die Geräte (Prüfungen, Reparaturen, Ausgabe)
  // Vertrieb: Objektleitung nimmt Anfragen auf und besichtigt; Kalkulation, Angebote und Kunden bleiben beim Büro bzw.
  // bei der Fakturierung (Übergabe im Fall)
  objektleitung: { label: 'Objektleitung', modules: ['planung', 'zaehler', 'kontrolle', 'objektmappe', 'reklamationen', 'material', 'schluessel', 'unterweisungen', 'termine', 'anlagen', 'geraete', 'regie', 'qualitaet', 'arbeitsschutz', 'zufriedenheit', 'vertrieb', 'aufgaben', 'formulare', 'objektordner', 'schaeden', 'subunternehmer', 'notdienst'], edit: ['zaehler', 'kontrolle', 'objektmappe', 'reklamationen', 'material', 'schluessel', 'unterweisungen', 'termine', 'anlagen', 'geraete', 'regie', 'qualitaet', 'vertrieb', 'aufgaben', 'formulare', 'objektordner', 'schaeden', 'notdienst'] },
  // Anlagen & Prüffristen: Objektservice (Hausbetreuung) prüft vor Ort und trägt die Prüfungen ein;
  // Regieberichte: erfasst Sonderleistungen vor Ort und lässt sie am Handy unterschreiben
  objektservice: { label: 'Objektservice', modules: ['zaehler', 'kontrolle', 'objektmappe', 'reklamationen', 'material', 'schluessel', 'anlagen', 'regie', 'aufgaben', 'formulare', 'objektordner', 'schaeden', 'notdienst'], edit: ['zaehler', 'kontrolle', 'reklamationen', 'material', 'anlagen', 'regie', 'aufgaben', 'formulare', 'schaeden', 'notdienst'] },
  // Lager und Einkauf: Bestand, Bestellungen, Ausgabe an die Objekte; im Arbeitsschutz die Angaben am Artikel
  // (Arbeitsstoffe: Gefahren, Sicherheitsdatenblatt), Evaluierung und Betriebsanweisungen nur lesen; Geräte & Maschinen
  lager: { label: 'Lager & Einkauf', modules: ['material', 'arbeitsschutz', 'arbeitsstoffe', 'geraete', 'aufgaben'], edit: ['material', 'arbeitsstoffe', 'geraete', 'aufgaben'] },
  ableser: { label: 'Ableser', modules: ['zaehler'], edit: ['zaehler'] },
  pruefer: { label: 'Prüfer/in', modules: ['kontrolle', 'objektmappe'], edit: ['kontrolle'] },
  fuhrpark: { label: 'Fuhrpark', modules: ['fahrzeuge', 'aufgaben'], edit: ['fahrzeuge', 'aufgaben'] },
  // Angebote, Rechnungen, Zahlungseingänge, Mahnungen (Fakturierung); Lieferanten, Eingangsrechnungen, Kassenbuch (Einkauf & Kasse)
  buchhaltung: { label: 'Buchhaltung', modules: ['fakturierung', 'einkauf', 'aufgaben', 'schaeden', 'subunternehmer', 'notdienst'], edit: ['fakturierung', 'einkauf', 'aufgaben', 'subunternehmer'] },
  lesen: { label: 'Nur lesen', modules: ['planung'], edit: [] },
}

/**
 * Alle Rollen: die eingebauten, ergänzt um config.json → access.roles. Je Rolle zusammengeführt: Ein
 * Eintrag für eine eingebaute Rolle ändert nur, was er angibt (z. B. nur „leiste“, die Vorgabe der
 * Leiste unten am Handy), Bereiche und Rechte bleiben dann wie eingebaut.
 */
export function allRoles(access = {}) {
  const out = { ...DEFAULT_ROLES }
  for (const [id, role] of Object.entries(access?.roles || {})) out[id] = { ...(DEFAULT_ROLES[id] || {}), ...(role || {}) }
  return out
}

const lower = (s) => String(s || '').trim().toLowerCase()
const includes = (list, m) => list === '*' || (Array.isArray(list) && list.includes(m))

/** Rolle aus einem Token-Wert: „disposition“, „Dienstplan.Disposition“ … */
function roleIdOf(claim, roles) {
  const c = lower(claim)
  return Object.keys(roles).find((id) => c === id || c.endsWith(`.${id}`)) || null
}

/** Gruppen-IDs je Rolle aus config.json → access.groups { rolle: [Gruppen-ID, …] } (auch einzelne ID als Text). */
const groupList = (v) => (Array.isArray(v) ? v : [v]).map(lower).filter(Boolean)

/**
 * Zugriff der angemeldeten Person.
 *  roleClaims:  App-Rollen aus dem Entra-Token (Claim „roles“)
 *  groupClaims: Objekt-IDs der Microsoft-Gruppen aus dem Token (Claim „groups“)
 *  email:       Anmeldename
 *  access:      config.json → access { planners[], members{ rolle: [E-Mails] }, groups{ rolle: [Gruppen-IDs] }, roles{ eigene Rollen } }
 *  preview:     Rolle zur Vorschau (nur Browser-Modus)
 *  strict:      ohne Rolle kein Zugriff (Betrieb mit SharePoint); sonst wie bisher
 */
export function resolveAccess({ roleClaims = [], groupClaims = [], email = '', access = {}, preview = null, strict = false } = {}) {
  const roles = allRoles(access)
  const found = new Set()
  if (preview && roles[preview]) found.add(preview)
  else {
    for (const claim of roleClaims) {
      const id = roleIdOf(claim, roles)
      if (id) found.add(id)
    }
    const groups = new Set(groupClaims.map(lower))
    for (const [id, list] of Object.entries(access.groups || {})) if (roles[id] && groupList(list).some((g) => groups.has(g))) found.add(id)
    for (const [id, list] of Object.entries(access.members || {})) if (roles[id] && (list || []).map(lower).includes(lower(email))) found.add(id)
    const planners = (access.planners || []).map(lower)
    if (planners.includes(lower(email))) found.add('disposition')
    const configured = planners.length || Object.keys(access.members || {}).length || Object.keys(access.groups || {}).length || roleClaims.length
    // Betrieb: wer keiner Gruppe zugeordnet ist, sieht nichts. Sonst wie bisher (Probe, Browser-Modus).
    if (!found.size && !strict) found.add(configured ? 'lesen' : 'disposition')
  }
  const list = [...found].map((id) => ({ id, ...roles[id] }))
  const sees = (m) => list.some((r) => includes(r.modules, m))
  const canEdit = (m) => list.some((r) => includes(r.edit, m)) && sees(m)
  return {
    roles: list.map((r) => r.id),
    label: list.map((r) => r.label).join(', ') || 'Keine Berechtigung',
    all: list.some((r) => r.modules === '*' && r.edit === '*'),
    sees,
    canEdit,
  }
}

/**
 * Block „access“ für config.json (Verwaltung → Berechtigungen → „Ausschnitt für config.json“). Er ersetzt den ganzen
 * Block: Darum bleibt alles Übrige aus dem bisherigen access (planners, members, eigene Rollen, …) erhalten; nur
 * groups und reviere kommen aus dem Entwurf. Rollen bzw. Reviere ohne Gruppe fallen weg.
 */
export function accessSnippet(access = {}, groups = {}, reviere = {}) {
  const { groups: _g, reviere: _r, ...rest } = access || {}
  const nonEmpty = (o) => Object.fromEntries(Object.entries(o || {}).filter(([, g]) => Array.isArray(g) && g.length))
  const rev = nonEmpty(reviere)
  return { access: { ...rest, groups: nonEmpty(groups), ...(Object.keys(rev).length ? { reviere: rev } : {}) } }
}

export const roleOptions = (access = {}) => Object.entries(allRoles(access)).map(([id, r]) => [id, r.label])
