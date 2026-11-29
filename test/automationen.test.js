// Automatisierungen (core/automationen.js): Auslöser je Bereich, Regeln mit Parameter, Freigabe, Aufgaben einmal je Fall,
// Hinweise, Verwerfen, Rechte (nur sichtbare Bereiche), Prüfung der Regel, Vermerke aufräumen. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { autoTasks, evaluate, logEntry, newRule, notices, paramOf, pendingApproval, pruneLog, ruleProblem, ruleText, taskFields, TEMPLATES, TRIGGERS } from '../src/core/automationen.js'

const TODAY = '2026-11-29'
const ctx = {
  invoices: [
    { id: 'd1', number: 'RE-2026-0101', customer: 'Kanzlei Muster', overdueDays: 20, open: 480, level: 0 },
    { id: 'd2', number: 'RE-2026-0102', customer: 'Autohaus', overdueDays: 5, open: 120, level: 0 },
  ],
  absences: [
    { id: 'a1', name: 'Ana', type: 'Krankenstand', from: '2026-11-30', to: '2026-12-02' },
    { id: 'a2', name: 'Ivo', type: 'Urlaub', from: '2026-11-30', to: '2026-12-02' },
    { id: 'a3', name: 'Eva', type: 'Krankenstand', from: '2026-12-20', to: '2026-12-21' },
  ],
  complaints: [
    { id: 'k1', status: 'offen', measure: '', date: '2026-11-28', kind: 'Sanitär', text: 'WC nicht gereinigt', object: 'Büro Schallmoos' },
    { id: 'k2', status: 'offen', measure: 'Nachreinigung', date: '2026-11-20', kind: 'Glas', text: '', object: 'Autohaus' },
    { id: 'k3', status: 'erledigt', measure: '', date: '2026-11-10', kind: 'Boden', text: '', object: 'X' },
  ],
  contracts: [{ id: 'frist:c1:2027-01-31', contractId: 'c1', date: '2027-01-31', text: 'Vertrag Büro kündbar bis 31.01.2027', detail: 'zum 30.04.2027' }],
  devices: [{ id: 'g1', name: 'G-001 Scheuersaugmaschine', next: '2026-12-05', location: 'Lager' }, { id: 'g2', name: 'G-002', next: '2027-06-01' }],
  trainings: [{ empId: 'e1', typeId: 't1', name: 'Ana', type: 'Erste Hilfe', state: 'bald', until: '2026-12-15' }],
  payables: [{ id: 'i1', supplier: 'Reinigungsmittel GmbH', number: 'L-77', amount: 588, deadline: '2026-12-01', skonto: true }],
  liquidity: { firstBelow: { from: '2026-12-14', kw: { year: 2026, week: 51 }, balance: 4000 }, minBalance: 10000 },
}
const rule = (trigger, extra = {}) => newRule({ name: TRIGGERS[trigger].label, trigger, ...extra }, { id: `r-${trigger}`, now: '2026-11-01T00:00:00Z', by: 'Petra' })

test('Auslöser: je Bereich mit Parameter', () => {
  const titles = (r) => evaluate([r], ctx, { today: TODAY }).map((h) => h.item.title)
  assert.deepEqual(titles(rule('rechnung_ueberfaellig', { param: 14 })), ['Rechnung RE-2026-0101 seit 20 Tagen überfällig'])
  assert.equal(titles(rule('rechnung_ueberfaellig', { param: 3 })).length, 2)
  assert.deepEqual(titles(rule('krankmeldung', { param: 7 })), ['Ana krank 30.11.2026 – 2.12.2026'], 'Urlaub und spätere Krankmeldung nicht')
  assert.deepEqual(titles(rule('reklamation_neu', { param: 0 })), ['Reklamation Büro Schallmoos: Sanitär'], 'mit Maßnahme bzw. erledigt nicht')
  assert.deepEqual(titles(rule('vertrag_frist', { param: 90 })).length, 1)
  assert.deepEqual(titles(rule('vertrag_frist', { param: 30 })), [])
  assert.deepEqual(titles(rule('geraet_pruefung', { param: 14 })), ['Prüfung G-001 Scheuersaugmaschine fällig (5.12.2026)'])
  assert.deepEqual(titles(rule('frist_person', { param: 30 })), ['Ana: Erste Hilfe bis 15.12.2026'])
  assert.match(titles(rule('eingangsrechnung_faellig', { param: 3 }))[0], /Reinigungsmittel GmbH L-77: 588,00 € bis 1.12.2026/)
  assert.deepEqual(titles(rule('liquiditaet_engpass', { param: 4 })), ['Liquidität: ab KW 51 unter dem Mindestbestand'])
  assert.deepEqual(titles(rule('liquiditaet_engpass', { param: 1 })), [], 'erst in 2 Wochen')
  assert.deepEqual(evaluate([{ ...rule('rechnung_ueberfaellig'), active: false }], ctx, { today: TODAY }), [], 'ausgeschaltet')
  assert.deepEqual(evaluate([rule('rechnung_ueberfaellig')], ctx, { today: TODAY, sees: (m) => m !== 'fakturierung' }), [], 'ohne Recht auf den Bereich')
})

test('Ablauf: Aufgabe sofort bzw. nach Freigabe, einmal je Fall; Hinweis bis erledigt; verwerfen', () => {
  const auto = rule('rechnung_ueberfaellig', { then: 'aufgabe', approval: false, dueDays: 2, assignee: { name: 'Petra', email: 'petra@example.test' } })
  let hits = evaluate([auto], ctx, { today: TODAY })
  assert.equal(autoTasks(hits).length, 1)
  const f = taskFields(auto, hits[0].item, { today: TODAY })
  assert.deepEqual([f.due, f.assignee.name, f.priority], ['2026-12-01', 'Petra', 'normal'])
  assert.match(f.note, /Automatisierung „Rechnung überfällig“ – in der App: Erinnerung vorbereiten/)
  let log = logEntry([], hits[0], 'angelegt', { at: '2026-11-29T08:00:00Z', by: 'Petra', taskId: 't1' })
  hits = evaluate([auto], ctx, { today: TODAY, log })
  assert.deepEqual(autoTasks(hits), [], 'nicht noch einmal')
  // nächste Mahnstufe ist ein neuer Fall
  hits = evaluate([auto], { invoices: [{ ...ctx.invoices[0], level: 1 }] }, { today: TODAY, log })
  assert.equal(autoTasks(hits).length, 1)

  const approve = rule('rechnung_ueberfaellig', { then: 'aufgabe', approval: true })
  hits = evaluate([approve], ctx, { today: TODAY })
  assert.equal(pendingApproval(hits).length, 1)
  assert.deepEqual(autoTasks(hits), [], 'mit Freigabe: nichts von selbst')
  log = logEntry([], hits[0], 'verworfen', { by: 'Petra' })
  assert.deepEqual(pendingApproval(evaluate([approve], ctx, { today: TODAY, log })), [], 'verworfen kommt nicht wieder')

  const hint = rule('krankmeldung', { then: 'hinweis', approval: false })
  hits = evaluate([hint], ctx, { today: TODAY })
  assert.equal(notices(hits).length, 1)
  log = logEntry([], hits[0], 'erledigt')
  assert.deepEqual(notices(evaluate([hint], ctx, { today: TODAY, log })), [])
  const hintApproval = rule('krankmeldung', { then: 'hinweis', approval: true })
  hits = evaluate([hintApproval], ctx, { today: TODAY })
  assert.deepEqual(notices(hits), [], 'Hinweis mit Freigabe erst danach')
  log = logEntry([], hits[0], 'freigegeben')
  assert.equal(notices(evaluate([hintApproval], ctx, { today: TODAY, log })).length, 1)
})

test('Regel: Satz, Prüfung, Parameter begrenzt, Vorlagen gültig, Vermerke aufräumen', () => {
  const r = rule('rechnung_ueberfaellig', { then: 'aufgabe', approval: true, param: 14, assignee: { name: 'Petra' } })
  assert.equal(ruleText(r), 'Wenn Rechnung überfällig (seit mindestens 14 Tagen), dann Aufgabe anlegen für Petra – nach Freigabe')
  assert.match(ruleProblem({ ...r, name: '' }), /Namen/)
  assert.match(ruleProblem({ ...r, trigger: 'x' }), /Auslöser/)
  assert.match(ruleProblem({ ...r, param: 999 }), /von 1 bis 365/)
  assert.equal(ruleProblem(r), '')
  assert.equal(paramOf({ ...r, param: 5000 }), 365)
  for (const t of TEMPLATES) assert.equal(ruleProblem(newRule(t, { id: 'x' })), '', t.name)
  const log = Array.from({ length: 12 }, (_, i) => ({ id: `r|k${i}`, at: `2026-11-${String(i + 1).padStart(2, '0')}T00:00:00Z` }))
  const pruned = pruneLog(log, new Set(['r|k0']), 5)
  assert.equal(pruned.length, 5)
  assert.ok(pruned.some((e) => e.id === 'r|k0'), 'aktiver Fall bleibt')
  assert.ok(pruned.some((e) => e.id === 'r|k11'), 'neueste bleiben')
})

test('Webhook als „Dann“: fällig ohne Freigabe sofort, sonst nach Freigabe; Inhalt nur Regel und Fall', async () => {
  const { evaluate, ruleProblem, ruleText, webhookData, webhooksDue, notices, autoTasks } = await import('../src/core/automationen.js')
  const rule = { id: 'r1', name: 'An Power Automate', active: true, trigger: 'reklamation_neu', param: 0, then: 'webhook', approval: false }
  assert.equal(ruleProblem(rule), '')
  assert.match(ruleText(rule), /dann Webhook senden/)
  const ctx = { complaints: [{ id: 'c1', status: 'offen', date: '2026-11-29', kind: 'reinigung', text: 'Boden nicht gewischt', object: 'Büro Muster' }] }
  const hits = evaluate([rule], ctx, { today: '2026-11-29' })
  assert.ok(hits.length >= 1)
  assert.equal(webhooksDue(hits).length, hits.length)
  assert.equal(notices(hits).length + autoTasks(hits).length, 0, 'kein Hinweis, keine Aufgabe')
  const sent = evaluate([rule], ctx, { today: '2026-11-29', log: hits.map((h) => ({ id: h.id, state: 'gesendet' })) })
  assert.equal(webhooksDue(sent).length, 0, 'einmal je Fall')
  const wait = evaluate([{ ...rule, approval: true }], ctx, { today: '2026-11-29' })
  assert.equal(webhooksDue(wait).length, 0, 'wartet auf Freigabe')
  const ok = evaluate([{ ...rule, approval: true }], ctx, { today: '2026-11-29', log: wait.map((h) => ({ id: h.id, state: 'freigegeben' })) })
  assert.equal(webhooksDue(ok).length, wait.length)
  const d = webhookData(hits[0])
  assert.deepEqual(Object.keys(d), ['regel', 'ausloeser', 'ausloeserText', 'fall', 'titel', 'text', 'bereich'])
  assert.equal(d.ausloeser, 'reklamation_neu')
})
