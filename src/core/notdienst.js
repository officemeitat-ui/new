// Notdienstprotokoll (Objekte → Kunde Liegenschaftsbetreuung → Notdienstprotokoll): jeder Notruf mit Anruf, Objekt,
// meldender Person, Art, Ausrücken, Ankunft, Ende, Maßnahmen, Fremdfirma und ob er verrechnet wird.
// Reine Funktionen ohne Browser (test/notdienst.test.js); Ansicht: ui/views/notdienst.js, PDF: export/notdienst-pdf.js.
//
// Datei notdienst/notdienst.json:
//   { schema: 1, entries: [{ id, no, objectId, callAt, caller: { name, role, phone }, category, subtype, description,
//       measures, employeeIds, arrivedAt, doneAt, external: { trade, company, calledAt, orderNo, note }, followUp, billable, status,
//       createdAt, createdBy, updatedAt, updatedBy }], guides: { [Objekt]: Notfall-Anleitung (core/notfall.js) }, settings: {} }
//   callAt, arrivedAt, doneAt: „JJJJ-MM-TTTHH:MM“ (Ortszeit); status offen | erledigt
//   no: ND-<Jahr>-<laufende Nummer>, fortlaufend je Jahr des Anrufs

export const CATEGORIES = {
  wasser: 'Wasserschaden / Rohrbruch',
  abfluss: 'Verstopfung / Abfluss',
  heizung: 'Heizung / Warmwasser',
  strom: 'Strom / Licht',
  tuer: 'Tür, Tor, Schloss',
  lift: 'Lift',
  brand: 'Brandalarm / Brandmeldeanlage',
  gas: 'Gasgeruch',
  unwetter: 'Sturm / Unwetter',
  glas: 'Glasbruch',
  einbruch: 'Einbruch / Vandalismus',
  sonstiges: 'Sonstiges',
}
export const STATUS = { offen: 'offen', erledigt: 'erledigt' }

const TIME = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/
const clean = (v) => String(v ?? '').trim()
const ms = (t) => (TIME.test(t || '') ? Date.parse(`${t}:00Z`) : NaN)

/** Minuten zwischen zwei Zeitpunkten (oder null). */
export function minutesBetween(a, b) {
  const x = ms(a)
  const y = ms(b)
  return Number.isNaN(x) || Number.isNaN(y) ? null : Math.round((y - x) / 60000)
}

/** Reaktionszeit (Anruf bis Ankunft) und Einsatzdauer (Ankunft bis Ende) in Minuten. */
export function times(e) {
  return { reaction: minutesBetween(e.callAt, e.arrivedAt), duration: minutesBetween(e.arrivedAt, e.doneAt) }
}

/** „1 h 25 min“, „40 min“, „–“ */
export function durationText(min) {
  if (min == null || min < 0) return '–'
  const h = Math.floor(min / 60)
  const m = min % 60
  return h ? `${h} h${m ? ` ${m} min` : ''}` : `${m} min`
}

/** Nächste Nummer im Jahr: ND-2026-001, ND-2026-002 … (Lücken bleiben, gezählt wird ab der höchsten). */
export function nextNo(entries = [], year) {
  const prefix = `ND-${year}-`
  const max = entries.reduce((m, e) => (String(e.no || '').startsWith(prefix) ? Math.max(m, Number(e.no.slice(prefix.length)) || 0) : m), 0)
  return `${prefix}${String(max + 1).padStart(3, '0')}`
}

/** Prüft einen Eintrag vor dem Speichern: Fehlertext oder ''. */
export function entryProblem(e) {
  if (!e.objectId) return 'Bitte das Objekt wählen.'
  if (!TIME.test(e.callAt || '')) return 'Bitte Datum und Uhrzeit des Anrufs eintragen.'
  if (!clean(e.description)) return 'Bitte kurz beschreiben, was gemeldet wurde.'
  if (e.arrivedAt && !TIME.test(e.arrivedAt)) return 'Die Ankunftszeit ist unvollständig.'
  if (e.doneAt && !TIME.test(e.doneAt)) return 'Die Endzeit ist unvollständig.'
  if (e.arrivedAt && minutesBetween(e.callAt, e.arrivedAt) < 0) return 'Die Ankunft liegt vor dem Anruf.'
  if (e.doneAt && minutesBetween(e.arrivedAt || e.callAt, e.doneAt) < 0) return 'Das Ende liegt vor der Ankunft.'
  if (e.status === 'erledigt' && !clean(e.measures)) return 'Zum Abschließen bitte eintragen, was gemacht wurde.'
  return ''
}

/** Eintrag fürs Speichern: Texte bereinigt, Nummer beim ersten Speichern, Status vorgeschlagen. */
export function prepare(e, { entries = [], now = '', user = '' } = {}) {
  const out = {
    ...e,
    caller: { name: clean(e.caller?.name), role: clean(e.caller?.role), phone: clean(e.caller?.phone) },
    category: CATEGORIES[e.category] ? e.category : 'sonstiges',
    subtype: clean(e.subtype) || undefined,
    description: clean(e.description),
    measures: clean(e.measures),
    followUp: clean(e.followUp),
    // Fachfirma: Art (core/notfall.js TRADES), Firma, wann angerufen, Auftragsnummer
    external: Object.fromEntries(Object.entries({ trade: clean(e.external?.trade), company: clean(e.external?.company), calledAt: clean(e.external?.calledAt), orderNo: clean(e.external?.orderNo), note: clean(e.external?.note) }).filter(([k, v]) => v || k === 'company' || k === 'note')),
    employeeIds: [...new Set(e.employeeIds || [])],
    billable: !!e.billable,
    status: STATUS[e.status] ? e.status : 'offen',
    updatedAt: now,
    updatedBy: user,
  }
  if (!out.subtype) delete out.subtype
  if (!out.no) out.no = nextNo(entries.filter((x) => x.id !== e.id), String(e.callAt).slice(0, 4))
  if (!out.createdAt) Object.assign(out, { createdAt: now, createdBy: user })
  return out
}

/** Liste gefiltert: status 'offen' | 'erledigt' | '' (alle), objectId, year ('JJJJ'). Neueste zuerst. */
export function filterEntries(entries = [], { status = '', objectId = '', year = '' } = {}) {
  return entries
    .filter((e) => (!status || e.status === status) && (!objectId || e.objectId === objectId) && (!year || String(e.callAt).startsWith(year)))
    .sort((a, b) => String(b.callAt).localeCompare(String(a.callAt)))
}

/** Jahreszahlen: Einsätze, offen, verrechenbar, mittlere Reaktionszeit, Nacht/Wochenende (außerhalb 7–18 Uhr Mo–Fr). */
export function yearStats(entries = [], year) {
  const list = entries.filter((e) => String(e.callAt).startsWith(year))
  const reactions = list.map((e) => times(e).reaction).filter((m) => m != null && m >= 0)
  const offHours = list.filter((e) => {
    const d = new Date(`${String(e.callAt).slice(0, 10)}T12:00:00Z`).getUTCDay()
    const h = Number(String(e.callAt).slice(11, 13))
    return d === 0 || d === 6 || h < 7 || h >= 18
  }).length
  const byCategory = Object.entries(list.reduce((m, e) => ({ ...m, [e.category]: (m[e.category] || 0) + 1 }), {}))
    .map(([id, count]) => ({ id, label: CATEGORIES[id] || id, count }))
    .sort((a, b) => b.count - a.count)
  return {
    count: list.length,
    open: list.filter((e) => e.status !== 'erledigt').length,
    billable: list.filter((e) => e.billable).length,
    avgReaction: reactions.length ? Math.round(reactions.reduce((s, m) => s + m, 0) / reactions.length) : null,
    offHours,
    byCategory,
  }
}

/** Offene Einträge für „Zu erledigen“: älter als hours Stunden ohne Abschluss. */
export function overdue(entries = [], nowTime, hours = 24) {
  return entries.filter((e) => e.status !== 'erledigt' && minutesBetween(e.callAt, nowTime) >= hours * 60)
}
