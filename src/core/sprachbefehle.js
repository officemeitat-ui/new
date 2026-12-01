// Sprachbefehle (gesprochen über das Mikrofon bei Cleo oder getippt): „Öffne Einkauf“, „Zeig mir die Wochenübersicht“,
// „Neue Reklamation“, „Nächste Woche“, „Zu erledigen“, „Rückgängig“. Ein Befehl muss den ganzen Satz ausmachen
// (Höflichkeit wie „bitte“ oder „Cleo“ ausgenommen); alles andere bleibt eine Frage an Cleo („Wer arbeitet nächste Woche?“).
// Ausgeführt wird nur, was die Rolle auch per Klick dürfte (Ansicht sichtbar, Bereich bearbeitbar).
// Rein (test/sprachbefehle.test.js); Einbau: ui/help.js.

import { normalize } from '../help/match.js'

/**
 * Befehle mit fester Wortfolge. action: Aktion der App (wie ein Knopf), data: dataset des Knopfs, module: Bereich, der
 * bearbeitbar sein muss (create), view: Ansicht, die sichtbar sein muss (Navigation in der Woche).
 */
export const COMMANDS = [
  { id: 'todo', say: ['zu erledigen', 'was ist zu erledigen', 'was muss ich erledigen', 'aufgabenliste', 'offene punkte'], action: 'open-todo', done: '„Zu erledigen“ geöffnet' },
  { id: 'undo', say: ['rueckgaengig', 'rueckgaengig machen', 'mach das rueckgaengig', 'letzte aenderung rueckgaengig'], action: 'undo', done: 'Rückgängig gemacht' },
  { id: 'next-week', say: ['naechste woche', 'woche vor', 'eine woche weiter', 'woche weiter', 'zur naechsten woche', 'zeig die naechste woche'], action: 'nav', data: { delta: '7' }, week: true, done: 'Nächste Woche' },
  { id: 'prev-week', say: ['vorige woche', 'letzte woche', 'woche zurueck', 'eine woche zurueck', 'vorherige woche', 'zur vorigen woche', 'zeig die vorige woche'], action: 'nav', data: { delta: '-7' }, week: true, done: 'Vorige Woche' },
  { id: 'this-week', say: ['diese woche', 'aktuelle woche', 'zurueck zu heute', 'zu heute'], action: 'nav-today', week: true, done: 'Diese Woche' },
  { id: 'complaint', say: ['neue reklamation', 'reklamation erfassen', 'reklamation aufnehmen', 'reklamation anlegen', 'neue beschwerde', 'beschwerde aufnehmen'], action: 'complaint-new', module: 'reklamationen', done: 'Neue Reklamation' },
  { id: 'task', say: ['neue aufgabe', 'aufgabe anlegen', 'aufgabe erstellen', 'aufgabe erfassen'], action: 'aufg-new', module: 'aufgaben', done: 'Neue Aufgabe' },
  { id: 'purchase', say: ['neue eingangsrechnung', 'eingangsrechnung erfassen', 'eingangsrechnung anlegen', 'lieferantenrechnung erfassen', 'beleg erfassen'], action: 'ek-inv-new', module: 'einkauf', done: 'Neue Eingangsrechnung' },
  { id: 'invoice', say: ['neue rechnung', 'rechnung schreiben', 'rechnung erstellen', 'rechnung anlegen'], action: 'fak-new', data: { kind: 'rechnung' }, module: 'fakturierung', done: 'Neue Rechnung' },
  { id: 'offer', say: ['neues angebot', 'angebot schreiben', 'angebot erstellen', 'angebot anlegen'], action: 'fak-new', data: { kind: 'angebot' }, module: 'fakturierung', done: 'Neues Angebot' },
  { id: 'appointment', say: ['neuer termin', 'termin anlegen', 'termin eintragen', 'termin erstellen'], action: 'appt-new', module: 'termine', done: 'Neuer Termin' },
  { id: 'damage', say: ['neuer schaden', 'neuer schadensfall', 'schaden melden', 'schaden erfassen', 'schadensfall anlegen'], action: 'sch-open', module: 'schaeden', done: 'Neuer Schadensfall' },
]

// Wörter, die an einem Befehl nichts ändern
const FILLER = /\b(bitte|cleo|hey|hallo|danke|mal|doch|jetzt|gleich|schnell|kannst du|koenntest du|wuerdest du|ich moechte|ich will|ich brauche)\b/g
// „Öffne …“, „Zeig mir …“, „Geh zu …“ – danach der Name einer Ansicht
const OPEN = /^(oeffne|oeffnen|zeig|zeige|zeigen|geh|gehe|wechsle|wechseln|navigiere|bring|bringe|starte|aufmachen|mach|ruf|rufe)( mir| mich| uns)?( auf| zu| zur| zum| in| in die| in den| ins| nach)?( den| die| das| dem| der)?( bereich| ansicht| seite| modul)? (.+?)( auf| an| oeffnen| zeigen| aufmachen)?$/
// Namen, die Leute sagen, für Ansichten mit anderem Namen
const SYNONYMS = {
  wochenplan: 'week', dienstplan: 'week', einsatzplan: 'week', plan: 'week', woche: 'week', wochenuebersicht: 'week',
  start: 'home', startseite: 'home', uebersicht: 'home', cockpit: 'home',
  rechnungen: 'fakturierung', rechnung: 'fakturierung', angebote: 'fakturierung', kunden: 'fakturierung',
  eingangsrechnungen: 'einkauf', lieferanten: 'einkauf', kasse: 'kassenbuch',
  reklamationen: 'reklamationen', beschwerden: 'reklamationen', lager: 'material', material: 'material',
  schaeden: 'schaeden', schaden: 'schaeden', hilfe: 'anleitung', handbuch: 'anleitung', winterdienst: 'wetter', wetter: 'wetter',
  mitarbeiter: 'staff', mitarbeitende: 'staff', personal: 'staff', objekte: 'sites', objektplan: 'objects', mitteilungen: 'mit-postfach',
  urlaub: 'absences', urlaube: 'absences', krankenstaende: 'absences', abwesenheiten: 'absences', muell: 'waste', muellplan: 'waste',
  termine: 'termine', kalender: 'termine', zeiten: 'sheet', stundenzettel: 'sheet', lohn: 'payroll', zaehler: 'nachhaltigkeit', co2: 'nachhaltigkeit',
}

const clean = (text) => normalize(text).replace(FILLER, ' ').replace(/\s+/g, ' ').trim()

/** Ansicht zu einem gesprochenen Namen: genau, als Synonym, Anfang oder alle Wörter im Namen. views [{ id, label }]. */
export function matchView(name, views = []) {
  const n = clean(name)
  if (!n) return null
  const byId = new Map(views.map((v) => [v.id, v]))
  const lab = views.map((v) => ({ v, l: normalize(v.label) }))
  return (
    lab.find((x) => x.l === n)?.v ||
    (SYNONYMS[n.replace(/ /g, '')] && byId.get(SYNONYMS[n.replace(/ /g, '')])) ||
    (SYNONYMS[n] && byId.get(SYNONYMS[n])) ||
    lab.find((x) => x.l.replace(/ /g, '') === n.replace(/ /g, ''))?.v ||
    lab.find((x) => n.length >= 4 && x.l.startsWith(n))?.v ||
    lab.find((x) => n.split(' ').every((w) => w.length >= 3 && x.l.split(' ').some((lw) => lw.startsWith(w))))?.v ||
    null
  )
}

/**
 * Satz → Befehl oder null (dann ist es eine Frage an Cleo).
 * { kind: 'action', id, action, data, module, week, done } bzw. { kind: 'view', view, done }.
 * views: sichtbare Ansichten [{ id, label }].
 */
export function parseCommand(text, { views = [] } = {}) {
  const n = clean(text)
  if (!n || n.length > 80) return null
  for (const c of COMMANDS) if (c.say.includes(n)) return { kind: 'action', ...c, data: c.data || {} }
  const m = OPEN.exec(n)
  if (m) {
    const target = m[6].replace(/^(den|die|das|dem|der) /, '')
    for (const c of COMMANDS) if (c.say.includes(target)) return { kind: 'action', ...c, data: c.data || {} }
    const v = matchView(target, views)
    if (v) return { kind: 'view', view: v.id, done: `„${v.label}“ geöffnet` }
  }
  return null
}

/** Beispiele für die Hilfe (nur, was die Rolle kann). */
export function commandExamples({ views = [], canEdit = () => false } = {}) {
  const out = []
  if (views.length > 1) out.push(`Öffne ${views.find((v) => v.id !== 'home')?.label || 'Anleitung'}`)
  for (const c of COMMANDS) if (c.module && canEdit(c.module)) out.push(c.done)
  out.push('Zu erledigen')
  return [...new Set(out)].slice(0, 6)
}
