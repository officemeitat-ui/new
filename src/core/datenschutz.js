// Datenschutz (Verwaltung → Datenschutz, nur Vollzugriff; Kürzel dsg-): Löschfristen im Blick, Daten Ausgeschiedener nach
// Ablauf der Aufbewahrung auf das Nötige kürzen, Auskunft je Person (Art. 15 DSGVO) und das Verzeichnis der
// Verarbeitungstätigkeiten (Art. 30 DSGVO). Reine Funktionen (test/datenschutz.test.js); Oberfläche: ui/views/datenschutz.js.
//
// Fristen sind Vorgaben nach österreichischem Recht (BAO, UGB, ABGB, GlBG); sie ersetzen keine Rechtsberatung und sind in
// RETENTION an einer Stelle beschrieben. Gelöscht wird nie von selbst: Die App zeigt, was fällig ist, und kürzt nur nach
// Bestätigung.

const text = (v) => String(v ?? '').trim()
const year = (iso) => Number(String(iso || '').slice(0, 4)) || 0

/** Aufbewahrung nach dem Austritt: Lohn- und Personalunterlagen 7 Jahre ab Ende des Austrittsjahres (§ 132 BAO). */
export const EXIT_YEARS = 7

/** Fristen je Bereich: Frist, Grundlage, wie gelöscht wird (auto: von der App bzw. dem Webspace; manuell: Hinweis). */
export const RETENTION = [
  { id: 'ausgeschieden', label: 'Ausgeschiedene Mitarbeitende', frist: `${EXIT_YEARS} Jahre ab Ende des Austrittsjahres`, grundlage: '§ 132 BAO (Lohnunterlagen); Name und Dienstzeit bleiben für ein Dienstzeugnis (§ 1163 ABGB, Anspruch 30 Jahre)', art: 'pruefen' },
  { id: 'bewerbungen', label: 'Abgelehnte und zurückgezogene Bewerbungen', frist: 'laut Einstellung in „Bewerbungen“ (Vorgabe 7 Monate)', grundlage: '§ 15 GlBG, § 29 BEinstG: Frist für Ansprüche aus dem Bewerbungsverfahren', art: 'pruefen', view: 'bewerber' },
  { id: 'chat', label: 'Chatnachrichten', frist: '12 Monate', grundlage: 'interne Abstimmung, keine Aufbewahrungspflicht', art: 'auto' },
  { id: 'fehler', label: 'Fehlerprotokoll am Webspace', frist: '6 Monate', grundlage: 'Betrieb und Sicherheit der App (Art. 32 DSGVO)', art: 'auto' },
  { id: 'audit', label: 'Änderungsprotokoll', frist: '7 Jahre', grundlage: '§ 132 BAO (Nachvollziehbarkeit von Rechnungen und Löhnen); Jahresdateien danach in SharePoint löschen', art: 'manuell' },
  { id: 'kunden', label: 'Kunden, Verträge, Rechnungen, Einkauf, Kasse', frist: '7 Jahre ab Ende des Kalenderjahres', grundlage: '§ 132 BAO, § 212 UGB', art: 'manuell' },
  { id: 'fotos', label: 'Kontrollfotos, Fotonachweise, Schadensfotos', frist: 'bis 3 Jahre nach Ende des Auftrags bzw. des Schadensfalls', grundlage: '§ 1489 ABGB (Verjährung von Schadenersatz 3 Jahre)', art: 'manuell' },
  { id: 'ki', label: 'Anfragen an den KI-Assistenten', frist: 'keine Speicherung in der App (nur Zähler je Monat am Webspace)', grundlage: 'Anthropic als Auftragsverarbeiter; Inhalte laut dessen Bedingungen', art: 'auto' },
]

/**
 * Verzeichnis der Verarbeitungstätigkeiten (Art. 30 DSGVO) für die Bereiche der App. keys: Schlüssel in den Daten der App
 * (für die Auskunft je Person). Rechtsgrundlagen: b Vertrag, c rechtliche Pflicht, f berechtigtes Interesse (Art. 6 Abs. 1).
 */
export const VERZEICHNIS = [
  { id: 'planung', name: 'Einsatz- und Dienstplanung', keys: ['assignments', 'absences', 'overrides', 'travel', 'tasks', 'extraFreeDays', 'weeks', 'absent'], zweck: 'Einsätze planen, Vertretungen, Abwesenheiten (Krankenstand ohne Diagnose)', betroffene: 'Mitarbeitende', daten: 'Name, Verfügbarkeit, Einsätze, Abwesenheiten', grundlage: 'Art. 6 Abs. 1 lit. b und c DSGVO, Art. 9 Abs. 2 lit. b (Krankenstand)', empfaenger: 'Büro, Objektleitung; Mitarbeitende sehen den eigenen Plan', frist: '7 Jahre (Arbeitszeitaufzeichnungen als Lohnunterlage)' },
  { id: 'lohn', name: 'Zeiterfassung und Lohnvorbereitung', keys: ['zeiten', 'account', 'payOther', 'lohn', 'vorschuss', 'zulagen'], zweck: 'Arbeitszeit, Zeitkonto, Lohnexport an die Steuerberatung', betroffene: 'Mitarbeitende', daten: 'Arbeitszeiten, Stundenlohn, Lohngruppe, Vorschüsse, Zulagen', grundlage: 'Art. 6 Abs. 1 lit. b und c DSGVO (AZG, ASVG, EStG)', empfaenger: 'Buchhaltung, Steuerberatung, ÖGK, Finanzamt', frist: '7 Jahre (§ 132 BAO)' },
  { id: 'personal', name: 'Personalverwaltung und Personalakte', keys: ['employees', 'akte', 'eintritt', 'mitteilungen', 'mitPostfach', 'mitBestaetigt'], zweck: 'Stammdaten, Vermerke, Gespräche, Ein- und Austritt, Mitteilungen', betroffene: 'Mitarbeitende', daten: 'Name, Kontakt, Sprache, Vermerke, Gespräche, Checklisten', grundlage: 'Art. 6 Abs. 1 lit. b und f DSGVO', empfaenger: 'Personalverwaltung, Geschäftsführung', frist: `${EXIT_YEARS} Jahre ab Ende des Austrittsjahres; Name und Dienstzeit für das Dienstzeugnis länger` },
  { id: 'bewerbung', name: 'Bewerbungen', keys: ['bewerbung'], zweck: 'Auswahl von Bewerberinnen und Bewerbern', betroffene: 'Bewerbende', daten: 'Name, Kontakt, Sprachen, Verlauf', grundlage: 'Art. 6 Abs. 1 lit. b DSGVO', empfaenger: 'Personalverwaltung', frist: 'laut Einstellung (Vorgabe 7 Monate nach Absage)' },
  { id: 'schulung', name: 'Unterweisungen und Schulungsakademie', keys: ['unterweisungen', 'arbeitsschutz'], zweck: 'Nachweis der Unterweisung (ASchG), Kurse, Zertifikate', betroffene: 'Mitarbeitende', daten: 'Name, Kurs, Datum, Unterschrift, Ergebnis', grundlage: 'Art. 6 Abs. 1 lit. c DSGVO (ASchG)', empfaenger: 'Büro, Arbeitsinspektorat auf Verlangen', frist: 'Dauer des Dienstverhältnisses und 7 Jahre danach' },
  { id: 'kunden', name: 'Kunden, Verträge und Fakturierung', keys: ['fakturierung', 'kundenbereich', 'zusatz', 'nachweise', 'termine'], zweck: 'Angebote, Verträge, Rechnungen, Mahnungen, Kundenbereich', betroffene: 'Kunden und ihre Ansprechpersonen', daten: 'Name, Anschrift, Kontakt, Leistungen, Zahlungen', grundlage: 'Art. 6 Abs. 1 lit. b und c DSGVO', empfaenger: 'Buchhaltung, Steuerberatung, Bank', frist: '7 Jahre (§ 132 BAO, § 212 UGB)' },
  { id: 'vertrieb', name: 'Vertrieb, Empfehlungen und Ausschreibungen', keys: ['vertrieb', 'empfehlungen', 'ausschreibungen'], zweck: 'Anfragen, Angebote, Empfehlungen', betroffene: 'Interessenten, Empfehlende', daten: 'Name, Kontakt, Bedarf', grundlage: 'Art. 6 Abs. 1 lit. b und f DSGVO', empfaenger: 'Vertrieb, Geschäftsführung', frist: '3 Jahre nach dem letzten Kontakt ohne Auftrag' },
  { id: 'qualitaet', name: 'Reklamationen, Qualität, Formulare, Schäden', keys: ['reklamationen', 'qualitaet', 'zufriedenheit', 'formulare', 'schaeden', 'regie', 'notdienst'], zweck: 'Qualitätssicherung, Nachweise, Versicherungsfälle', betroffene: 'Kunden, Mitarbeitende', daten: 'Meldungen, Fotos, Bewertungen, beteiligte Personen', grundlage: 'Art. 6 Abs. 1 lit. b und f DSGVO', empfaenger: 'Objektleitung, Versicherung im Schadensfall', frist: '3 Jahre (§ 1489 ABGB); Schadensfälle 7 Jahre' },
  { id: 'betrieb', name: 'Fahrzeuge, Geräte, Schlüssel, Material, Mattenwechsel', keys: ['fahrzeuge', 'geraete', 'anlagen', 'schluessel', 'material', 'matten', 'mattenJobs', 'mattenBestand'], zweck: 'Betriebsmittel, Fahrtenbuch, Schlüsselausgabe, Touren', betroffene: 'Mitarbeitende (Fahrer, Schlüsselträger)', daten: 'Name, Fahrten, Ausgaben, Unterschriften', grundlage: 'Art. 6 Abs. 1 lit. b, c und f DSGVO', empfaenger: 'Büro', frist: '7 Jahre (Fahrtenbuch als Beleg)' },
  { id: 'einkauf', name: 'Einkauf und Kasse', keys: ['einkauf', 'kasse'], zweck: 'Lieferanten, Eingangsrechnungen, Kassenbuch', betroffene: 'Ansprechpersonen der Lieferanten', daten: 'Name, Kontakt, Belege', grundlage: 'Art. 6 Abs. 1 lit. b und c DSGVO', empfaenger: 'Buchhaltung, Steuerberatung', frist: '7 Jahre (§ 132 BAO)' },
  { id: 'subunternehmer', name: 'Subunternehmer', keys: ['subunternehmer'], zweck: 'Nachweise (Auftraggeberhaftung, Gewerbeberechtigung), Einsätze', betroffene: 'Ansprechpersonen der Firmen', daten: 'Name, Kontakt, Nachweise', grundlage: 'Art. 6 Abs. 1 lit. b und c DSGVO (§ 67a ASVG)', empfaenger: 'Buchhaltung', frist: '7 Jahre' },
  { id: 'kommunikation', name: 'Chat, Aufgaben, Posteingang, Automatisierungen', keys: ['chat', 'aufgaben', 'posteingang', 'assistenz', 'objektordner', 'berichte'], zweck: 'interne Abstimmung und Abläufe', betroffene: 'Mitarbeitende, Kunden', daten: 'Nachrichten, Aufgaben, E-Mails, Dokumente', grundlage: 'Art. 6 Abs. 1 lit. b und f DSGVO', empfaenger: 'Büro; Webhooks an eingerichtete Ziele (Power Automate o. Ä.)', frist: 'Chat 12 Monate; sonst wie der jeweilige Vorgang' },
  { id: 'it', name: 'Betrieb der App', keys: ['settings', 'auditFak', 'auditLohn', 'auditDaten', 'auditEinkauf'], zweck: 'Anmeldung, Änderungsprotokoll, Fehlerprotokoll, Datensicherung, KI-Assistent', betroffene: 'Nutzerinnen und Nutzer der App', daten: 'Name, E-Mail, Zeitpunkt und Inhalt von Änderungen, Fehlermeldungen (unkenntlich gemacht)', grundlage: 'Art. 6 Abs. 1 lit. c und f DSGVO (Art. 32)', empfaenger: 'IT; Microsoft (SharePoint, Entra ID), World4You (Webspace), Anthropic (KI) als Auftragsverarbeiter', frist: 'Änderungsprotokoll 7 Jahre, Fehlerprotokoll 6 Monate' },
]

const KEY_AREA = new Map(VERZEICHNIS.flatMap((v) => v.keys.map((k) => [k, v])))
/** Eintrag des Verzeichnisses zu einem Schlüssel der Daten (sonst „Sonstige Daten“). */
export const areaOf = (key) => KEY_AREA.get(key) || { id: 'sonst', name: `Sonstige Daten (${key})`, zweck: 'laut Bereich', empfaenger: 'Büro', frist: 'wie der jeweilige Vorgang' }

// ---------------------------------------------------------------- Ausgeschiedene: kürzen

/** Felder, die nach Ablauf der Aufbewahrung bleiben (Dienstzeugnis, Zuordnung alter Einträge). */
export const KEEP_FIELDS = ['id', 'name', 'personnelNo', 'type', 'team', 'weeklyHours', 'entryDate', 'exitDate', 'reducedAt']

/** Ausgeschiedene, deren Aufbewahrung abgelaufen ist (Ende von Austrittsjahr + years vor heute), noch nicht gekürzt. */
export function exitDue(employees = [], today, years = EXIT_YEARS) {
  const y = year(today)
  return employees.filter((e) => e.exitDate && !e.reducedAt && year(e.exitDate) + years < y).map((e) => ({ emp: e, since: `${year(e.exitDate) + years + 1}-01-01` }))
}

/** Datensatz auf das Nötige kürzen: Kontakt, Notiz, Sprache, Lohn, Fähigkeiten weg; Name und Dienstzeit bleiben. */
export function reduceEmployee(e, at = new Date().toISOString()) {
  return Object.fromEntries(Object.entries({ ...e, reducedAt: at }).filter(([k, v]) => KEEP_FIELDS.includes(k) && v !== undefined && v !== ''))
}

/** Personalakte ohne Vermerke und Gespräche dieser Person. */
export function akteWithout(doc, empId) {
  if (!doc) return doc
  return { ...doc, entries: (doc.entries || []).filter((x) => x.employeeId !== empId), talks: (doc.talks || []).filter((x) => x.employeeId !== empId) }
}

// ---------------------------------------------------------------- Auskunft (Art. 15)

const REF_KEY = /(employee|emp$|empid|person|staff|driver|fahrer|assignee|mitarbeiter|member|owner|user|who|author|participant|teilnehm|signer|holder|traeger|team|stamm|crew)/i
const SKIP = new Set(['employees', 'settings', 'version', 'rules', 'skills'])

/**
 * Alle Einträge, die eine Person betreffen: je Bereich der Daten die Datensätze (das nächste Objekt), in denen die
 * Kennung der Person in einem Personenfeld steht (employeeId, employeeIds, driver …), ihre E-Mail oder ihr Name als Wert
 * vorkommt, oder die unter ihrer Kennung abgelegt sind (z. B. pay[e1]). Liefert { [schlüssel]: [{ pfad, eintrag }] }.
 * max: höchstens so viele Einträge je Bereich (Rest gezählt in mehr[schlüssel]).
 */
export function personRecords(data = {}, { id, email = '', name = '' } = {}, { max = 2000 } = {}) {
  const mail = text(email).toLowerCase()
  const nm = text(name)
  const out = {}
  const mehr = {}
  const hitValue = (k, v) => {
    if (typeof v === 'string') {
      if (id && v === id && REF_KEY.test(k)) return true
      if (mail && v.toLowerCase() === mail) return true
      if (nm && v === nm) return true
    }
    if (Array.isArray(v) && REF_KEY.test(k) && id && v.includes(id)) return true
    return false
  }
  const add = (top, pfad, eintrag) => {
    const list = (out[top] ||= [])
    if (list.length < max) list.push({ pfad, eintrag })
    else mehr[top] = (mehr[top] || 0) + 1
  }
  const walk = (node, pfad, top, depth) => {
    if (depth > 12 || node === null || typeof node !== 'object') return
    if (Array.isArray(node)) {
      node.forEach((x, i) => walk(x, `${pfad}[${i}]`, top, depth + 1))
      return
    }
    if (Object.entries(node).some(([k, v]) => hitValue(k, v))) return add(top, pfad, node)
    for (const [k, v] of Object.entries(node)) {
      if (id && k === id && v && typeof v === 'object') add(top, `${pfad}.${k}`, v)
      else walk(v, `${pfad}.${k}`, top, depth + 1)
    }
  }
  for (const [top, v] of Object.entries(data)) if (!SKIP.has(top)) walk(v, top, top, 0)
  return { bereiche: out, mehr }
}

/** Auskunft als Datenpaket: Stammdaten, Bereiche mit Zweck, Empfängern und Frist, Einträge. */
export function auskunft(data = {}, emp, { today, by = '', firma = '' } = {}) {
  const { bereiche, mehr } = personRecords(data, emp)
  const list = Object.entries(bereiche)
    .map(([key, eintraege]) => {
      const a = areaOf(key)
      return { schluessel: key, bereich: a.name, zweck: a.zweck, empfaenger: a.empfaenger, frist: a.frist, anzahl: eintraege.length + (mehr[key] || 0), eintraege }
    })
    .sort((x, y) => x.bereich.localeCompare(y.bereich, 'de') || x.schluessel.localeCompare(y.schluessel))
  return { art: 'Auskunft nach Art. 15 DSGVO', erstellt: today, von: by, verantwortlich: firma, person: emp, bereiche: list }
}

/** Übersicht der Auskunft als Text (liegt der ZIP-Datei bei). */
export function auskunftText(a) {
  const p = a.person || {}
  const lines = [
    `${a.art}`,
    `Verantwortlich: ${a.verantwortlich || '–'}`,
    `Erstellt am ${a.erstellt}${a.von ? ` von ${a.von}` : ''}`,
    '',
    `Betroffene Person: ${p.name || ''}${p.personnelNo ? ` (Personalnummer ${p.personnelNo})` : ''}`,
    '',
    'Gespeicherte Stammdaten:',
    ...Object.entries(p)
      .filter(([k]) => !['id'].includes(k))
      .map(([k, v]) => `  ${k}: ${typeof v === 'object' ? JSON.stringify(v) : v}`),
    '',
    'Bereiche mit Daten zu Ihrer Person:',
    ...a.bereiche.flatMap((b) => [`- ${b.bereich} (${b.schluessel}): ${b.anzahl} ${b.anzahl === 1 ? 'Eintrag' : 'Einträge'}`, `    Zweck: ${b.zweck}`, `    Empfänger: ${b.empfaenger}`, `    Speicherdauer: ${b.frist}`]),
    '',
    'Alle Einträge stehen in der Datei daten.json.',
    '',
    'Ihre Rechte: Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung (Art. 18), Datenübertragbarkeit (Art. 20) und',
    'Widerspruch (Art. 21 DSGVO). Beschwerde bei der Österreichischen Datenschutzbehörde, Barichgasse 40–42, 1030 Wien,',
    'dsb.gv.at.',
  ]
  return lines.join('\n')
}

/** Verzeichnis als Text (Art. 30), z. B. für die Ablage oder die Prüfung. */
export function verzeichnisText({ firma = '', today = '' } = {}) {
  return [
    `Verzeichnis der Verarbeitungstätigkeiten (Art. 30 DSGVO)${firma ? ` – ${firma}` : ''}`,
    `Stand ${today} (aus der App erzeugt; bitte prüfen und um Verarbeitungen außerhalb der App ergänzen)`,
    '',
    ...VERZEICHNIS.flatMap((v, i) => [`${i + 1}. ${v.name}`, `   Zweck: ${v.zweck}`, `   Betroffene: ${v.betroffene}`, `   Daten: ${v.daten}`, `   Rechtsgrundlage: ${v.grundlage}`, `   Empfänger: ${v.empfaenger}`, `   Löschfrist: ${v.frist}`, '']),
    'Technische und organisatorische Maßnahmen: Anmeldung über Microsoft Entra ID (MFA empfohlen), Rechte je Rolle und',
    'Ordner in SharePoint, verschlüsselte Übertragung (HTTPS), verschlüsselte Kopie im Gerät, Änderungsprotokoll,',
    'Datensicherung mit Wiederherstellungstest, Fehlerprotokoll ohne Klartext-Adressen.',
  ].join('\n')
}
