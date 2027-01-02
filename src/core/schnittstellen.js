// Schnittstellen (Einstellungen → Schnittstellen, api.php): reine Logik ohne Oberfläche. Rechte eines Schlüssels, die Kopie
// zum Lesen (nur, was nötig ist: keine Löhne, Abwesenheiten, Zutrittscodes, Preise) und die Übernahme dessen, was andere
// Programme schicken (Anfrage → Vertrieb, Objekt → Objektliste, Aufgabe → Aufgaben). Die Listen der Bereiche stehen auch in
// webspace-lib.php (API_LESEN, API_SCHREIBEN); test/schnittstellen.test.js vergleicht sie.

import { contactsOf } from './objekt-arten.js'

/** Was ein Schlüssel darf: [Recht, Name im Dialog, Erklärung]. */
export const READ_RIGHTS = [
  ['lesen.objekte', 'Objekte', 'Name, Adresse, Ansprechperson, Leistungen'],
  ['lesen.mitarbeitende', 'Mitarbeitende', 'Name, Personalnummer, Wochenstunden'],
  ['lesen.dienstplan', 'Dienstplan', 'letzte Woche bis 5 Wochen voraus'],
  ['lesen.aufgaben', 'Aufgaben', 'offene Aufgaben mit Fälligkeit'],
]
export const WRITE_RIGHTS = [
  ['schreiben.anfragen', 'Anfragen', 'z. B. vom Formular der Homepage, landen im Vertrieb'],
  ['schreiben.objekte', 'Neue Objekte', 'landen in der Objektliste'],
  ['schreiben.aufgaben', 'Aufgaben', 'landen in den Aufgaben'],
]
export const RIGHTS = [...READ_RIGHTS, ...WRITE_RIGHTS]
/** Rechte als Text: „darf lesen: Objekte, Dienstplan · darf schicken: Anfragen“. */
export function rightsText(list = []) {
  const names = (rights) => rights.filter(([id]) => list.includes(id)).map(([, name]) => name)
  const read = names(READ_RIGHTS)
  const write = names(WRITE_RIGHTS)
  return [read.length ? `liest ${read.join(', ')}` : '', write.length ? `schickt ${write.join(', ')}` : ''].filter(Boolean).join(' · ')
}

/** Art eines wartenden Eintrags: Überschrift und wohin er kommt. */
export const KINDS = {
  anfragen: { one: 'Anfrage', target: 'Vertrieb' },
  objekte: { one: 'Neues Objekt', target: 'Objekte' },
  aufgaben: { one: 'Aufgabe', target: 'Aufgaben' },
}

const text = (v) => String(v ?? '').trim()
const num = (v) => (Number.isFinite(Number(v)) && v !== '' && v !== null && v !== undefined ? Number(v) : null)

// ---------------------------------------------------------------- Kopie zum Lesen

/**
 * Kopie für die Bereiche in scopes (['objekte', 'dienstplan' …]). plan: { instances, state, from, to } (computeRange),
 * nur nötig für den Dienstplan. published: veröffentlichte Wochen (Montag → …), mondayOf kommt vom Aufrufer.
 */
export function snapshot(data, scopes, { plan = null, mondayOf = (d) => d } = {}) {
  const out = {}
  const objects = (data.objects || []).filter((o) => !o.archived)
  const names = new Map((data.employees || []).map((e) => [e.id, e.name]))
  if (scopes.includes('objekte')) {
    const services = new Map()
    for (const t of data.tasks || []) if (!t.archived && t.label) services.set(t.objectId, new Set([...(services.get(t.objectId) || []), t.label]))
    out.objekte = objects.map((o) => ({ id: o.id, name: text(o.name), kuerzel: text(o.short), adresse: text(o.address), region: text(o.region), lat: num(o.lat), lon: num(o.lon), ansprechperson: contactsOf(o)[0]?.name || '', leistungen: [...(services.get(o.id) || [])] }))
  }
  if (scopes.includes('mitarbeitende')) {
    out.mitarbeitende = (data.employees || []).filter((e) => !e.archived).map((e) => ({ id: e.id, personalnummer: text(e.personnelNo), name: text(e.name), wochenstunden: num(e.weeklyHours) }))
  }
  if (scopes.includes('dienstplan') && plan) {
    const byId = new Map((data.objects || []).map((o) => [o.id, o.name]))
    out.dienstplan = plan.instances
      .filter((i) => i.status !== 'cancelled' && i.date >= plan.from && i.date <= plan.to)
      .map((i) => ({
        id: i.key,
        datum: i.date,
        beginn: i.startTime,
        ende: i.endTime,
        objektId: i.objectId,
        objekt: byId.get(i.objectId) || '',
        leistung: text(i.label),
        personen: plan.state.assigned(i.key).filter((a) => names.has(a.employeeId)).map((a) => ({ id: a.employeeId, name: names.get(a.employeeId) })),
        veroeffentlicht: !!data.published?.[mondayOf(i.date)],
      }))
      .sort((a, b) => `${a.datum}${a.beginn}${a.objekt}`.localeCompare(`${b.datum}${b.beginn}${b.objekt}`))
  }
  if (scopes.includes('aufgaben')) {
    out.aufgaben = (data.aufgaben?.items || [])
      .filter((t) => t.status !== 'erledigt')
      .map((t) => ({ id: t.id, titel: text(t.title), status: text(t.status) || 'offen', faellig: text(t.due), dringend: t.priority === 'hoch', zustaendig: text(t.assignee?.name) || names.get(t.assignee?.employeeId) || '', objektId: text(t.objectId) }))
  }
  return out
}

/** Kurze Kennung eines Inhalts (zweimal 32 Bit): nur bei einer Änderung wird neu übertragen. */
export function signature(value) {
  const s = JSON.stringify(value)
  let a = 0x811c9dc5
  let b = 5381
  for (let i = 0; i < s.length; i++) {
    const c = s.charCodeAt(i)
    a = Math.imul(a ^ c, 0x01000193)
    b = (Math.imul(b, 33) + c) | 0
  }
  return `${(a >>> 0).toString(36)}-${(b >>> 0).toString(36)}-${s.length.toString(36)}`
}

// ---------------------------------------------------------------- Einträge von anderen Programmen

/** Feste Kennung des neuen Datensatzes: zweimal übernommen (zwei Leute, Abbruch) ergibt keinen zweiten. */
export const entryTargetId = (entry) => `${{ anfragen: 'vf', objekte: 'o', aufgaben: 'au' }[entry.art] || 'x'}-api-${entry.id}`

/** Überschrift und Angaben eines Eintrags für die Liste: { title, lines: [Text] }. */
export function entrySummary(entry) {
  const d = entry.daten || {}
  const lines = [d.kontakt, d.telefon, d.email, d.adresse || [d.strasse, [d.plz, d.ort].map(text).filter(Boolean).join(' ')].map(text).filter(Boolean).join(', '), d.faellig ? `fällig am ${d.faellig.split('-').reverse().map(Number).join('. ')}` : '', d.dringend ? 'dringend' : '']
  return { title: text(d.titel || d.name), lines: lines.map(text).filter(Boolean), text: text(d.text || d.notiz || d.anweisungen) }
}

/** Anfrage → Felder für einen Fall im Vertrieb (vertrieb.js ergänzt Nummer, Stufe und nächsten Schritt). */
export function caseFields(entry) {
  const d = entry.daten || {}
  const web = /web|home|formular|site/i.test(entry.von || '')
  return {
    id: entryTargetId(entry),
    source: web ? 'website' : 'sonstiges',
    requestDate: text(entry.at).slice(0, 10),
    title: `Anfrage ${text(d.name)}`.slice(0, 120),
    lead: { name: text(d.name), contact: text(d.kontakt), phone: text(d.telefon), email: text(d.email), street: text(d.strasse), zip: text(d.plz), city: text(d.ort) },
    note: [text(d.text), `Über „${text(entry.von) || 'Schnittstelle'}“ eingegangen.`].filter(Boolean).join('\n\n'),
  }
}

/** Neues Objekt: Grunddaten; short kommt vom Aufrufer (uniqueShort), color von der Zahl der Objekte. */
export function objectFields(entry, { short = '', color = 1 } = {}) {
  const d = entry.daten || {}
  const contact = text(d.kontakt) || (text(d.telefon) || text(d.email) ? text(d.name) : '')
  return {
    id: entryTargetId(entry),
    name: text(d.name),
    ...(short ? { short } : {}),
    address: text(d.adresse),
    color,
    onlyTrained: false,
    keys: [],
    ...(text(d.anweisungen) ? { instructions: text(d.anweisungen) } : {}), // liest auch das Team am Handy
    ...(contact ? { contact, contacts: [{ id: `k-${entry.id}`, name: contact, role: '', phone: text(d.telefon), email: text(d.email), note: '' }] } : {}),
  }
}

/** Aufgabe: Felder für createTask (core/aufgaben.js); ein unbekanntes Objekt fällt weg. */
export function taskFields(entry, objectIds = new Set()) {
  const d = entry.daten || {}
  return { title: text(d.titel), note: [text(d.notiz), `Über „${text(entry.von) || 'Schnittstelle'}“ eingegangen.`].filter(Boolean).join('\n\n'), due: text(d.faellig), priority: d.dringend ? 'hoch' : 'normal', objectId: objectIds.has(d.objektId) ? d.objektId : '' }
}

// ---------------------------------------------------------------- Beispiele für die Anleitung

/** Ein Beispiel zum Kopieren (curl) je Recht. base: Adresse von api.php. */
export function example(right, base, key = 'DEIN-SCHLÜSSEL') {
  const [way, area] = right.split('.')
  if (way === 'lesen') return `curl -H "X-Api-Key: ${key}" "${base}/v1/${area}${area === 'dienstplan' ? '?von=2027-01-04&bis=2027-01-10' : ''}"`
  const body = {
    anfragen: { name: 'Muster GmbH', kontakt: 'Alex Muster', telefon: '0662 123456', email: 'alex@muster.example', strasse: 'Musterweg 1', plz: '5020', ort: 'Salzburg', text: 'Bitte um ein Angebot für 300 m² Büro.' },
    objekte: { name: 'Bürohaus Muster', adresse: 'Musterweg 1, 5020 Salzburg', kontakt: 'Alex Muster', telefon: '0662 123456', fremdId: 'K-1001' },
    aufgaben: { titel: 'Rückruf Muster GmbH', faellig: '2027-01-15', dringend: false, fremdId: 'A-55' },
  }[area]
  return `curl -X POST -H "X-Api-Key: ${key}" -H "Content-Type: application/json" \\\n  -d '${JSON.stringify(body)}' \\\n  "${base}/v1/${area}"`
}
