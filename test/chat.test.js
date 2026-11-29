// Interner Chat (core/chat.js): Gespräche, Erwähnungen, ungelesen je Gerät, Hinweis bei Vertraulichem, Liste sortiert,
// Aufräumen. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { isMe, mentionsIn, mentionsMe, messageProblem, newMessage, newThread, pruneMessages, threadList, threadOfObject, unreadOf } from '../src/core/chat.js'

const people = [{ name: 'Ana Popescu', email: 'ana@example.test' }, { name: 'Ivo Test' }, { name: 'Anabel Muster' }]

test('Gespräch und Nachricht, Erwähnungen, Prüfung', () => {
  assert.equal(newThread({ id: 't1', objectName: 'Büro Schallmoos' }).title, 'Objekt Büro Schallmoos')
  assert.equal(newThread({ id: 't2', title: ' Urlaubsplanung ' }).title, 'Urlaubsplanung')
  assert.deepEqual(mentionsIn('@Ana bitte Schlüssel holen', people).map((p) => p.name), ['Ana Popescu'], '@Ana ist nicht @Anabel')
  assert.deepEqual(mentionsIn('@Ivo Test und @Anabel Muster', people).map((p) => p.name), ['Ivo Test', 'Anabel Muster'])
  const m = newMessage({ id: 'm1', threadId: 't1', text: '  @Ana passt das? ', people, by: 'Petra', email: 'PETRA@example.test', at: '2026-11-29T10:00:00Z' })
  assert.deepEqual([m.text, m.email, m.mentions[0].email], ['@Ana passt das?', 'petra@example.test', 'ana@example.test'])
  assert.match(messageProblem('').problem, /Nachricht/)
  assert.match(messageProblem('x'.repeat(2001)).problem, /2000/)
  assert.match(messageProblem('Ivo ist im Krankenstand bis Freitag').warn, /Krankmeldungen/)
  assert.equal(messageProblem('Schlüssel liegt beim Portier').warn, '')
})

test('Ungelesen, erwähnt, Liste, Objekt, Aufräumen', () => {
  const threads = [newThread({ id: 't1', title: 'A', at: '2026-11-01T00:00:00Z' }), newThread({ id: 't2', title: 'B', objectId: 'o1', at: '2026-11-02T00:00:00Z' }), { ...newThread({ id: 't3', title: 'Alt', at: '2026-01-01T00:00:00Z' }), closed: true }]
  const msgs = [
    newMessage({ id: 'm1', threadId: 't1', text: 'Hallo', by: 'Petra', email: 'petra@example.test', at: '2026-11-28T08:00:00Z' }),
    newMessage({ id: 'm2', threadId: 't1', text: '@Ana kannst du?', people, by: 'Petra', email: 'petra@example.test', at: '2026-11-29T08:00:00Z' }),
    newMessage({ id: 'm3', threadId: 't1', text: 'Ja', by: 'Ana Popescu', email: 'ana@example.test', at: '2026-11-29T09:00:00Z' }),
    newMessage({ id: 'm4', threadId: 't2', text: 'Neu', by: 'Ivo Test', at: '2026-11-29T10:00:00Z' }),
  ]
  const ana = { name: 'Ana Popescu', email: 'ana@example.test' }
  assert.deepEqual(unreadOf(msgs, 't1', '2026-11-28T12:00:00Z', ana).map((m) => m.id), ['m2'], 'eigene Nachricht zählt nicht')
  assert.ok(isMe(msgs[2], ana) && mentionsMe(msgs[1], ana))
  const list = threadList(threads, msgs, { reads: { t1: '2026-11-28T12:00:00Z' }, me: ana })
  assert.deepEqual(list.map((x) => [x.thread.id, x.unread, x.mentioned]), [['t2', 1, false], ['t1', 1, true], ['t3', 0, false]], 'neueste zuerst, erledigte zuletzt')
  assert.deepEqual(threadList(threads, msgs, { q: 'neu' }).map((x) => x.thread.id), ['t2'])
  assert.equal(threadOfObject(threads, 'o1').id, 't2')
  const old = [{ id: 'x', at: '2025-10-01T00:00:00Z' }, ...msgs]
  assert.deepEqual(pruneMessages(old, '2026-11-29').map((m) => m.id), ['m1', 'm2', 'm3', 'm4'])
  assert.deepEqual(pruneMessages(msgs, '2026-11-29', { max: 2 }).map((m) => m.id), ['m4', 'm3'])
})

test('Push bei Erwähnung: Themen der Erwähnten, nicht ich selbst, je Thema einmal', async () => {
  const { mentionTopics } = await import('../src/core/chat.js')
  const emps = [{ id: 'e1', email: 'Anna@firma.at' }, { id: 'e2', email: 'ben@firma.at' }, { id: 'e3', email: 'ich@firma.at' }]
  const topics = { e1: 'mp-aaaa1111', e3: 'mp-ich00000' }
  assert.deepEqual(mentionTopics([{ name: 'Anna', email: 'anna@firma.at' }, { name: 'Ben', email: 'ben@firma.at' }, { name: 'Ich', email: 'ich@firma.at' }, { name: 'Anna', email: 'anna@firma.at' }], emps, topics, { email: 'ICH@firma.at' }), ['mp-aaaa1111'])
  assert.deepEqual(mentionTopics([], emps, topics), [])
})
