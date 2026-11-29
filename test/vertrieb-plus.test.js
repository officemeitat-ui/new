// Kundenempfehlungen (core/empfehlungen.js) und Ausschreibungen (core/ausschreibungen.js): Prüfung, Stand aus dem Vertriebsfall,
// Prämie nach der Mindestlaufzeit, Auswertung; Fristen, Prüfliste, Hinweise, Quote. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { referralProblem, referralSettings, referralStats, rewardLine, rewardState, statusOf } from '../src/core/empfehlungen.js'
import { checklistState, CHECKLIST, newTender, nextDeadline, tenderAlerts, tenderProblem, tenderStats } from '../src/core/ausschreibungen.js'

const TODAY = '2026-11-29'
const cases = { f1: { id: 'f1', stage: 'angenommen', closedAt: '2026-07-15T10:00:00Z' }, f2: { id: 'f2', stage: 'angebot' }, f3: { id: 'f3', stage: 'abgelehnt' }, f4: { id: 'f4', stage: 'angenommen', closedAt: '2026-10-20T10:00:00Z' } }
const caseOf = (id) => cases[id] || null

test('Empfehlungen: Prüfung, Stand, Prämie, Auswertung', () => {
  assert.match(referralProblem({ leadName: 'X', date: TODAY }), /wer empfohlen hat/)
  assert.match(referralProblem({ referrerName: 'A', date: TODAY }), /Interessenten/)
  assert.equal(referralProblem({ referrerCustomerId: 'c1', leadName: 'B', date: TODAY }), '')
  assert.deepEqual(['f1', 'f2', 'f3'].map((id) => statusOf({ caseId: id }, caseOf)), ['gewonnen', 'angebot', 'verloren'])
  assert.equal(statusOf({ status: 'kontakt' }), 'kontakt')
  const s = referralSettings({ minMonths: 3, amount: '150' })
  assert.deepEqual([s.minMonths, s.amount, s.kind], [3, 150, 'gutschrift'])
  assert.deepEqual(rewardState({ caseId: 'f1' }, { today: TODAY, settings: s, caseOf }), { state: 'faellig', dueAt: '2026-10-15' })
  assert.deepEqual(rewardState({ caseId: 'f4' }, { today: TODAY, settings: s, caseOf }), { state: 'wartet', dueAt: '2027-01-20' })
  assert.equal(rewardState({ caseId: 'f2' }, { today: TODAY, settings: s, caseOf }).state, 'keine')
  assert.equal(rewardState({ caseId: 'f1', rewardStatus: 'erledigt' }, { today: TODAY, settings: s, caseOf }).state, 'erledigt')
  const list = [{ referrerCustomerId: 'c1', caseId: 'f1' }, { referrerCustomerId: 'c1', caseId: 'f3' }, { referrerName: 'Hausmeister Huber', caseId: 'f2' }]
  const st = referralStats(list, { today: TODAY, settings: s, caseOf, nameOf: (r) => r.referrerName || 'Kanzlei' })
  assert.deepEqual([st.count, st.won, st.rate, st.due], [3, 1, 50, 1])
  assert.deepEqual(st.top[0], { name: 'Kanzlei', count: 2, won: 1 })
  assert.deepEqual(rewardLine({}, s, 'Autohaus'), { text: 'Danke für Ihre Empfehlung (Autohaus): Gutschrift', qty: 1, unit: 'Pauschale', price: -150 })
})

test('Ausschreibungen: neu mit Prüfliste, Prüfung, Fristen, Hinweise, Quote', () => {
  const t = newTender({ title: 'Unterhaltsreinigung Amtsgebäude', authority: 'Stadtgemeinde' }, { id: 't1', newId: (i) => `c${i}` })
  assert.equal(t.checklist.length, CHECKLIST.length)
  assert.equal(tenderProblem(t), '')
  assert.match(tenderProblem({ ...t, title: '' }), /Titel/)
  assert.match(tenderProblem({ ...t, questionsUntil: '2026-12-10', submitUntil: '2026-12-01' }), /Fragenfrist/)
  assert.match(tenderProblem({ ...t, link: 'http://x' }), /https/)
  const open = { ...t, status: 'teilnahme', questionsUntil: '2026-12-01', submitUntil: '2026-12-04', bindingUntil: '2027-03-01' }
  assert.deepEqual(nextDeadline(open, TODAY), { key: 'questionsUntil', label: 'Fragen bis', date: '2026-12-01', days: 2 })
  assert.equal(nextDeadline({ ...open, status: 'zuschlag' }, TODAY), null)
  open.checklist[0].done = true
  assert.deepEqual([checklistState(open).done, checklistState(open).total], [1, CHECKLIST.length])
  const alerts = tenderAlerts([open], TODAY)
  assert.deepEqual(alerts.map((a) => [a.level, a.text.replace(/\d+ Punkte/, 'n Punkte')]), [['rot', 'Unterhaltsreinigung Amtsgebäude: Abgabe in 5 Tagen – n Punkte der Prüfliste offen'], ['gelb', 'Unterhaltsreinigung Amtsgebäude: Fragen nur noch 2 Tage']])
  assert.deepEqual(tenderAlerts([{ ...open, submitUntil: '2026-11-20', questionsUntil: '' }], TODAY).map((a) => a.level), ['rot'], 'Frist vorbei, nicht abgegeben')
  const stats = tenderStats([{ status: 'zuschlag', volume: 48000, submitUntil: '2026-03-01' }, { status: 'absage', submitUntil: '2026-05-01' }, { status: 'absage', submitUntil: '2026-06-01' }, { status: 'teilnahme', submitUntil: '2026-12-04' }], '2026')
  assert.deepEqual([stats.count, stats.open, stats.submitted, stats.won, stats.rate, stats.volume], [4, 1, 3, 1, 33, 48000])
})
