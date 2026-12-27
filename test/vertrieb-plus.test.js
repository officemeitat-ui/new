// Kundenempfehlungen (core/empfehlungen.js) und Ausschreibungen (core/ausschreibungen.js): Prüfung, Stand aus dem Vertriebsfall,
// Prämie nach der Mindestlaufzeit, Auswertung; Fristen, Prüfliste, Hinweise, Quote. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { referralProblem, referralSettings, referralStats, rewardLine, rewardState, statusOf } from '../src/core/empfehlungen.js'
import { checklistState, CHECKLIST, newTender, nextDeadline, setTenderStatus, tenderAlerts, tenderProblem, tenderStats } from '../src/core/ausschreibungen.js'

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
  // Jahreswechsel: Zuschlag am 27.12.2026, Abgabefrist erst im Jänner 2027 → zählt zu 2026; offene zählen immer
  const late = setTenderStatus({ status: 'teilnahme', submitUntil: '2027-01-01', volume: 1000 }, 'zuschlag', '2026-12-27')
  assert.equal(late.decidedAt, '2026-12-27')
  const s2 = tenderStats([late, { status: 'teilnahme', submitUntil: '2027-02-01' }], '2026')
  assert.deepEqual([s2.count, s2.open, s2.won, s2.rate], [1, 1, 1, 100])
  assert.equal(setTenderStatus(late, 'zuschlag', '2027-01-05').decidedAt, '2026-12-27', 'gleicher Status: Tag bleibt')
  assert.equal(setTenderStatus(late, 'abgegeben', '2027-01-05').decidedAt, undefined, 'zurück auf offen: kein Entscheidungstag')
})

test('Empfehlungen aus dem Kundenbereich: neue übernehmen, Kontakt bündeln, Stand zurück', async () => {
  const { newWebReferrals, referralFromWeb, webReferralStatus } = await import('../src/core/empfehlungen.js')
  const web = [
    { id: 'aaaaaaaaaaaa', link: 'kb0123456789', titel: 'Büro Muster', firma: 'Kanzlei Beispiel', ansprech: 'Frau Test', telefon: '0662 000', email: 'office@example.at', ort: 'Salzburg', text: 'Büro 300 m²', von: 'Max Kunde', erstellt: 1796000000, status: 'neu', uebernommen: null },
    { id: 'bbbbbbbbbbbb', firma: 'Schon da', uebernommen: null },
    { id: 'cccccccccccc', firma: 'Am Webspace übernommen', uebernommen: 1796000100 },
    { id: 'kaputt', firma: 'x' },
  ]
  const fresh = newWebReferrals(web, [{ webId: 'bbbbbbbbbbbb' }])
  assert.deepEqual(fresh.map((w) => w.id), ['aaaaaaaaaaaa'])
  const r = referralFromWeb(web[0], { id: 'emp1', customerId: 'c1', today: '2026-12-01', at: 't', by: 'Kundenbereich' })
  assert.equal(r.leadName, 'Kanzlei Beispiel')
  assert.equal(r.leadContact, 'Frau Test, 0662 000, office@example.at, Salzburg')
  assert.equal(r.referrerCustomerId, 'c1')
  assert.equal(r.referrerName, '', 'mit Kunde: kein freier Name')
  assert.equal(r.referrerPerson, 'Max Kunde')
  assert.equal(r.date, new Date(1796000000 * 1000).toISOString().slice(0, 10))
  assert.equal(referralFromWeb(web[0], { id: 'x', today: '2026-12-01' }).referrerName, 'Max Kunde', 'ohne Kunde: Name der Person')
  const cases = { f1: { stage: 'angebot' } }
  assert.deepEqual(webReferralStatus([{ ...r, caseId: 'f1' }, { id: 'y', status: 'kontakt' }], (id) => cases[id]), [{ id: 'aaaaaaaaaaaa', status: 'angebot' }])
})
