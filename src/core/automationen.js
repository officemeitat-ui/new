// Automatisierungen (Cleo KI → Automatisierungen, Kürzel aut-): Wenn-Dann-Regeln ohne Programmieren. „Wenn“ ist ein Auslöser
// aus den Daten der App (Rechnung überfällig, Krankmeldung, neue Reklamation, Vertragsfrist, Geräteprüfung, Frist einer
// Person, Eingangsrechnung fällig, Liquiditätsengpass), „Dann“ legt eine interne Aufgabe an oder zeigt einen Hinweis in
// „Zu erledigen“ – sofort oder erst nach Freigabe. Nichts wird gebucht, an Kunden geschickt o. Ä.: Aufgaben und Hinweise führen zur
// passenden Stelle der App, dort entscheidet die Person. Reine Funktionen (test/automationen.test.js); Oberfläche und
// Ausführung: ui/views/automationen.js. Gespeichert in assistenz/entscheidungen.json → automations { rules[], log[] }.
//
// „Dann“ kann auch einen Webhook senden (dienste.php am Webspace an Power Automate, Make, Zapier …; nur Regel und Fall).
// Regel: { id, name, active, trigger, param (Zahl je Auslöser), then: 'aufgabe' | 'hinweis' | 'webhook', approval (erst Freigabe),
//          assignee { name, email } | null, dueDays (Aufgabe fällig in Tagen), priority, createdAt/By, updatedAt/By }
// Vermerk: { id: `${ruleId}|${key}`, ruleId, key, state: 'freigegeben' | 'verworfen' | 'erledigt' | 'angelegt' | 'gesendet'
//            | 'kein-ziel', at, by,
//            taskId? } – je Regel und Fall einmal; ein Fall (key) kommt wieder, wenn sich sein Schlüssel ändert (z. B. die
//            nächste Mahnstufe, eine neue Prüfung).

const dayIndex = (iso) => Math.round(Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1, Number(iso.slice(8, 10))) / 864e5)
const addDays = (iso, n) => new Date((dayIndex(iso) + n) * 864e5).toISOString().slice(0, 10)
const de = (iso) => (iso ? `${Number(iso.slice(8, 10))}.${Number(iso.slice(5, 7))}.${iso.slice(0, 4)}` : '')
const eur = (n) => `${(Math.round((Number(n) || 0) * 100) / 100).toFixed(2).replace('.', ',')} €`
const text = (v) => String(v ?? '').trim()

/**
 * Auslöser: label, Parameter (Zahl mit Bedeutung und Vorgabe), Modul (wer die Regel sieht bzw. anlegt), items(ctx, p, today)
 * → [{ key, title, text, ref: { view, action?, data? } }]. ctx enthält nur, was die Rolle lesen darf (fehlende Teile: leer).
 */
export const TRIGGERS = {
  rechnung_ueberfaellig: {
    label: 'Rechnung überfällig',
    param: { label: 'seit mindestens … Tagen', default: 14, min: 1, max: 365 },
    module: 'fakturierung',
    items: (ctx, p) =>
      (ctx.invoices || [])
        .filter((i) => i.overdueDays >= p)
        .map((i) => ({ key: `re:${i.id}:${i.level || 0}`, title: `Rechnung ${i.number} seit ${i.overdueDays} Tagen überfällig`, text: `${i.customer || ''}, offen ${eur(i.open)}${i.level ? `, ${i.level}. Mahnstufe erledigt` : ''}`.replace(/^, /, ''), ref: { view: 'fakturierung', action: 'fak-remind-open', data: { id: i.id }, label: 'Erinnerung vorbereiten' } })),
  },
  krankmeldung: {
    label: 'Krankmeldung',
    param: { label: 'beginnt in höchstens … Tagen', default: 7, min: 0, max: 60 },
    module: 'planung',
    items: (ctx, p, today) =>
      (ctx.absences || [])
        .filter((a) => /krank/i.test(a.type || '') && a.to >= today && a.from <= addDays(today, p))
        .map((a) => ({ key: `kr:${a.id}`, title: `${a.name || 'Person'} krank ${de(a.from)}${a.to !== a.from ? ` – ${de(a.to)}` : ''}`, text: 'Vertretung für die Einsätze einteilen.', ref: { view: 'coverage', label: 'Vertretung öffnen' } })),
  },
  reklamation_neu: {
    label: 'Reklamation ohne Maßnahme',
    param: { label: 'offen seit mindestens … Tagen', default: 0, min: 0, max: 60 },
    module: 'reklamationen',
    items: (ctx, p, today) =>
      (ctx.complaints || [])
        .filter((c) => c.status !== 'erledigt' && !text(c.measure) && c.date && dayIndex(today) - dayIndex(c.date) >= p)
        .map((c) => ({ key: `rk:${c.id}`, title: `Reklamation ${c.object || ''}: ${text(c.kind) || 'ohne Art'}`.trim(), text: `${de(c.date)} · ${text(c.text).slice(0, 120)}`, ref: { view: 'reklamationen', label: 'Reklamationen öffnen' } })),
  },
  vertrag_frist: {
    label: 'Vertrag: Kündigungsfrist oder Ende naht',
    param: { label: 'in höchstens … Tagen', default: 90, min: 1, max: 365 },
    module: 'fakturierung',
    items: (ctx, p, today) =>
      (ctx.contracts || [])
        .filter((r) => r.date && r.date <= addDays(today, p))
        .map((r) => ({ key: `vt:${r.id}`, title: r.text, text: r.detail || '', ref: { view: 'fakturierung', action: 'fvt-goto', data: { id: r.contractId }, label: 'Vertrag öffnen' } })),
  },
  geraet_pruefung: {
    label: 'Gerät: Prüfung fällig',
    param: { label: 'fällig in höchstens … Tagen', default: 14, min: 0, max: 180 },
    module: 'geraete',
    items: (ctx, p, today) =>
      (ctx.devices || [])
        .filter((d) => d.next && d.next <= addDays(today, p))
        .map((d) => ({ key: `ge:${d.id}:${d.next}`, title: `Prüfung ${d.name} ${d.next < today ? 'überfällig' : 'fällig'} (${de(d.next)})`, text: d.location || '', ref: { view: 'geraete', label: 'Geräte öffnen' } })),
  },
  frist_person: {
    label: 'Unterweisung oder Frist einer Person läuft ab',
    param: { label: 'in höchstens … Tagen', default: 30, min: 0, max: 180 },
    module: 'unterweisungen',
    items: (ctx, p, today) =>
      (ctx.trainings || [])
        .filter((t) => t.state === 'abgelaufen' || t.state === 'fehlt' || (t.until && t.until <= addDays(today, p)))
        .map((t) => ({ key: `fr:${t.empId}:${t.typeId}:${t.until || t.state}`, title: `${t.name}: ${t.type} ${t.state === 'fehlt' ? 'fehlt' : t.state === 'abgelaufen' ? 'abgelaufen' : `bis ${de(t.until)}`}`, text: '', ref: { view: 'unterweisungen', label: 'Fristen öffnen' } })),
  },
  eingangsrechnung_faellig: {
    label: 'Eingangsrechnung zu zahlen',
    param: { label: 'fällig in höchstens … Tagen', default: 3, min: 0, max: 60 },
    module: 'einkauf',
    items: (ctx, p, today) =>
      (ctx.payables || [])
        .filter((x) => x.deadline && x.deadline <= addDays(today, p))
        .map((x) => ({ key: `er:${x.id}:${x.deadline}`, title: `${x.supplier || 'Eingangsrechnung'} ${x.number || ''}: ${eur(x.amount)} bis ${de(x.deadline)}`.replace(/\s+/g, ' '), text: x.skonto ? 'mit Skonto' : '', ref: { view: 'einkauf', label: 'Einkauf öffnen' } })),
  },
  liquiditaet_engpass: {
    label: 'Liquidität unter dem Mindestbestand',
    param: { label: 'in den nächsten … Wochen', default: 4, min: 1, max: 13 },
    module: 'fakturierung',
    items: (ctx, p, today) => {
      const fb = ctx.liquidity?.firstBelow
      if (!fb || fb.from > addDays(today, p * 7)) return []
      return [{ key: `liq:${fb.from}`, title: `Liquidität: ab KW ${fb.kw.week} unter dem Mindestbestand`, text: `Kontostand dann ${eur(fb.balance)}`, ref: { view: 'liquiditaet', label: 'Liquidität öffnen' } }]
    },
  },
}

export const THEN_LABELS = { aufgabe: 'Aufgabe anlegen', hinweis: 'Hinweis in „Zu erledigen“', webhook: 'Webhook senden (Power Automate, Make …)' }

/** Vorlagen (die Beispiele der Geschäftsführung). */
export const TEMPLATES = [
  { name: 'Zahlungserinnerung vorbereiten', trigger: 'rechnung_ueberfaellig', param: 14, then: 'aufgabe', approval: true, dueDays: 2 },
  { name: 'Ersatz für Krankmeldung', trigger: 'krankmeldung', param: 7, then: 'hinweis', approval: false },
  { name: 'Reklamation an Objektleitung', trigger: 'reklamation_neu', param: 0, then: 'aufgabe', approval: false, dueDays: 1, priority: 'hoch' },
  { name: 'Gerät prüfen lassen', trigger: 'geraet_pruefung', param: 14, then: 'aufgabe', approval: false, dueDays: 7 },
  { name: 'Vertrag läuft aus', trigger: 'vertrag_frist', param: 90, then: 'hinweis', approval: false },
  { name: 'Liquidität sichern', trigger: 'liquiditaet_engpass', param: 4, then: 'aufgabe', approval: true, dueDays: 1, priority: 'hoch' },
]

export const paramOf = (rule) => {
  const t = TRIGGERS[rule.trigger]
  const n = Number(rule.param)
  return !t ? 0 : Number.isFinite(n) ? Math.min(t.param.max, Math.max(t.param.min, Math.round(n))) : t.param.default
}

/** Satz der Regel: „Wenn Rechnung überfällig (seit mindestens 14 Tagen), dann Aufgabe anlegen für Petra – nach Freigabe“. */
export function ruleText(rule) {
  const t = TRIGGERS[rule.trigger]
  if (!t) return 'Unbekannter Auslöser'
  const who = rule.then === 'aufgabe' && rule.assignee ? ` für ${rule.assignee.name || rule.assignee.email}` : ''
  return `Wenn ${t.label} (${t.param.label.replace('…', String(paramOf(rule)))}), dann ${THEN_LABELS[rule.then] || '?'}${who}${rule.approval ? ' – nach Freigabe' : ''}`
}

/** Fehlt etwas? '' = in Ordnung. */
export function ruleProblem(rule = {}) {
  if (!text(rule.name)) return 'Bitte der Regel einen Namen geben.'
  if (!TRIGGERS[rule.trigger]) return 'Bitte einen Auslöser („Wenn“) wählen.'
  if (!THEN_LABELS[rule.then]) return 'Bitte wählen, was passieren soll („Dann“).'
  const n = Number(rule.param)
  const p = TRIGGERS[rule.trigger].param
  if (!Number.isFinite(n) || n < p.min || n > p.max) return `Bitte für „${p.label.replace('…', 'x')}“ eine Zahl von ${p.min} bis ${p.max} angeben.`
  return ''
}

/** Neue Regel aus Feldern bzw. Vorlage. */
export function newRule(fields = {}, { id, now = new Date().toISOString(), by = '' } = {}) {
  const t = TRIGGERS[fields.trigger]
  return {
    id,
    name: text(fields.name),
    active: fields.active !== false,
    trigger: fields.trigger || '',
    param: fields.param ?? t?.param.default ?? 0,
    then: fields.then || 'hinweis',
    approval: !!fields.approval,
    assignee: fields.assignee?.name || fields.assignee?.email ? { name: text(fields.assignee.name) || text(fields.assignee.email), ...(fields.assignee.email ? { email: text(fields.assignee.email).toLowerCase() } : {}) } : null,
    dueDays: Math.max(0, Math.min(60, Math.round(Number(fields.dueDays) || 0))),
    priority: fields.priority === 'hoch' ? 'hoch' : 'normal',
    createdAt: now,
    createdBy: by,
  }
}

/**
 * Regeln gegen die Daten: je aktiver Regel und Fall { rule, item, id, state } mit state 'neu' (noch nichts geschehen),
 * 'freigegeben', 'verworfen', 'erledigt' oder 'angelegt' (Aufgabe angelegt). modules(m): darf die Person den Bereich sehen.
 */
export function evaluate(rules = [], ctx = {}, { today, log = [], sees = () => true } = {}) {
  const state = new Map(log.map((e) => [e.id, e]))
  const out = []
  for (const rule of rules) {
    const t = TRIGGERS[rule.trigger]
    if (!rule.active || !t || !sees(t.module)) continue
    for (const item of t.items(ctx, paramOf(rule), today)) {
      const id = `${rule.id}|${item.key}`
      out.push({ rule, item, id, state: state.get(id)?.state || 'neu', entry: state.get(id) || null })
    }
  }
  return out
}

/** Aufgaben, die jetzt ohne Freigabe anzulegen sind. */
export const autoTasks = (hits) => hits.filter((h) => h.rule.then === 'aufgabe' && !h.rule.approval && h.state === 'neu')
/** Warten auf Freigabe. */
export const pendingApproval = (hits) => hits.filter((h) => h.rule.approval && h.state === 'neu')
/** Hinweise für „Zu erledigen“ (ohne Freigabe sofort, sonst nach der Freigabe), bis erledigt. */
export const notices = (hits) => hits.filter((h) => h.rule.then === 'hinweis' && ((!h.rule.approval && h.state === 'neu') || h.state === 'freigegeben'))

/** Webhooks, die jetzt zu senden sind (ohne Freigabe sofort, sonst nach der Freigabe); einmal je Fall. */
export const webhooksDue = (hits) => hits.filter((h) => h.rule.then === 'webhook' && ((!h.rule.approval && h.state === 'neu') || h.state === 'freigegeben'))

/** Inhalt eines Webhooks: Regel, Auslöser und der Fall (Titel, Text, Bereich der App) – keine weiteren Daten. */
export function webhookData(hit) {
  return { regel: hit.rule.name, ausloeser: hit.rule.trigger, ausloeserText: TRIGGERS[hit.rule.trigger]?.label || '', fall: hit.id, titel: hit.item.title, text: hit.item.text || '', bereich: hit.item.ref?.view || '' }
}

/** Felder der Aufgabe zu einem Fall (core/aufgaben.js → createTask). */
export function taskFields(rule, item, { today }) {
  return {
    title: `${item.title}`.slice(0, 200),
    note: [item.text, `Automatisierung „${rule.name}“${item.ref?.label ? ` – in der App: ${item.ref.label}` : ''}.`].filter(Boolean).join('\n'),
    assignee: rule.assignee || null,
    due: addDays(today, rule.dueDays || 0),
    priority: rule.priority === 'hoch' ? 'hoch' : 'normal',
  }
}

/** Vermerk anlegen bzw. ersetzen (je Regel und Fall einer). */
export function logEntry(log = [], hit, state, { at = new Date().toISOString(), by = '', taskId = '' } = {}) {
  const entry = { id: hit.id, ruleId: hit.rule.id, key: hit.item.key, title: hit.item.title, state, at, by, ...(taskId ? { taskId } : {}) }
  return [...log.filter((e) => e.id !== hit.id), entry]
}

/** Alte Vermerke aufräumen: nur die letzten max Einträge, aber nie solche, deren Fall noch aktiv ist. */
export function pruneLog(log = [], activeIds = new Set(), max = 500) {
  if (log.length <= max) return log
  const keep = log.filter((e) => activeIds.has(e.id))
  const rest = log.filter((e) => !activeIds.has(e.id)).sort((a, b) => String(b.at).localeCompare(String(a.at)))
  return [...keep, ...rest.slice(0, Math.max(0, max - keep.length))]
}
