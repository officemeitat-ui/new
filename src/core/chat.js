// Interner Chat (Cleo KI → Chat bzw. im Objektordner, Kürzel cht-): Gespräche je Objekt oder Thema statt WhatsApp-Gruppen.
// Nachrichten mit Erwähnung (@Name), ungelesen je Gerät, Aufräumen nach 12 Monaten. Rein (test/chat.test.js); Oberfläche:
// ui/views/chat.js. Gespeichert in chat/chat.json { threads[], messages[] } – lesen und schreiben alle Rollen mit App-Ordner,
// darum nichts Vertrauliches (keine Gesundheitsdaten, keine Löhne, keine Codes).

export const MAX_TEXT = 2000
export const KEEP_DAYS = 365
export const MAX_MESSAGES = 5000

const text = (v) => String(v ?? '').trim()
const dayIndex = (iso) => Math.round(Date.parse(`${String(iso).slice(0, 10)}T12:00:00Z`) / 864e5)
// Gesundheitsdaten, Codes und Löhne gehören nicht in einen Chat, den alle lesen
const SENSITIVE = /\b(krankenstand|krank\s?gemeldet|diagnose|arzt(besuch)?|attest|pin|passwort|kennwort|alarmcode|stundenlohn|gehalt)\b/i

/** Neues Gespräch: Titel (bzw. Objektname), optional ein Objekt. */
export function newThread({ id, title = '', objectId = '', objectName = '', at = new Date().toISOString(), by = '' }) {
  return { id, title: text(title) || (objectName ? `Objekt ${objectName}` : 'Gespräch'), objectId, at, by, closed: false }
}

/** Nachricht prüfen: '' oder Hinweis; warn: Text enthält wohl Vertrauliches (nur Hinweis, keine Sperre). */
export function messageProblem(t) {
  const s = text(t)
  if (!s) return { problem: 'Bitte eine Nachricht schreiben.', warn: '' }
  if (s.length > MAX_TEXT) return { problem: `Höchstens ${MAX_TEXT} Zeichen je Nachricht.`, warn: '' }
  return { problem: '', warn: SENSITIVE.test(s) ? 'Den Chat lesen alle im Büro: Krankmeldungen, Löhne und Codes bitte nicht hier, sondern im jeweiligen Bereich.' : '' }
}

/** Erwähnte Personen: „@Vorname“ bzw. „@Vorname Nachname“ gegen die bekannten Namen; [{ name, email }]. */
export function mentionsIn(t, people = []) {
  const s = text(t)
  const out = []
  for (const p of people) {
    const name = text(p.name)
    if (!name) continue
    const first = name.split(/\s+/)[0]
    const hit = s.includes(`@${name}`) || new RegExp(`@${first.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}(?![\\p{L}])`, 'u').test(s)
    if (hit && !out.some((x) => x.name === name)) out.push({ name, ...(p.email ? { email: String(p.email).toLowerCase() } : {}) })
  }
  return out
}

/** Neue Nachricht. */
export function newMessage({ id, threadId, text: t, people = [], at = new Date().toISOString(), by = '', email = '' }) {
  return { id, threadId, text: text(t).slice(0, MAX_TEXT), at, by, ...(email ? { email: String(email).toLowerCase() } : {}), mentions: mentionsIn(t, people) }
}

/** Nachrichten eines Gesprächs, älteste zuerst. */
export const messagesOf = (messages = [], threadId) => messages.filter((m) => m.threadId === threadId).sort((a, b) => String(a.at).localeCompare(String(b.at)) || String(a.id).localeCompare(String(b.id)))

/** Ungelesen: Nachrichten anderer nach lastRead (ISO-Zeit). */
export const unreadOf = (messages = [], threadId, lastRead = '', me = {}) => messagesOf(messages, threadId).filter((m) => String(m.at) > String(lastRead || '') && !isMe(m, me))

/** Ist die Nachricht von mir? (E-Mail, sonst Name) */
export const isMe = (m, me = {}) => (me.email && m.email ? m.email === String(me.email).toLowerCase() : !!me.name && m.by === me.name)

/** Werde ich erwähnt? */
export const mentionsMe = (m, me = {}) => (m.mentions || []).some((x) => (me.email && x.email ? x.email === String(me.email).toLowerCase() : x.name === me.name))

/**
 * Gespräche mit letzter Nachricht und Zahl der ungelesenen, neueste zuerst: [{ thread, last, unread, mentioned }].
 * reads: { threadId: ISO-Zeit } (je Gerät).
 */
export function threadList(threads = [], messages = [], { reads = {}, me = {}, q = '' } = {}) {
  const words = text(q).toLowerCase().split(/\s+/).filter(Boolean)
  return threads
    .map((t) => {
      const list = messagesOf(messages, t.id)
      const unread = unreadOf(messages, t.id, reads[t.id], me)
      return { thread: t, last: list.at(-1) || null, unread: unread.length, mentioned: unread.some((m) => mentionsMe(m, me)) }
    })
    .filter((x) => !words.length || words.every((w) => `${x.thread.title} ${x.last?.text || ''}`.toLowerCase().includes(w)))
    .sort((a, b) => Number(a.thread.closed) - Number(b.thread.closed) || String(b.last?.at || b.thread.at).localeCompare(String(a.last?.at || a.thread.at)))
}

/** Aufräumen: Nachrichten älter als KEEP_DAYS weg, höchstens MAX_MESSAGES (die neuesten bleiben). */
export function pruneMessages(messages = [], today, { keepDays = KEEP_DAYS, max = MAX_MESSAGES } = {}) {
  const limit = dayIndex(today) - keepDays
  const kept = messages.filter((m) => dayIndex(m.at) >= limit)
  if (kept.length <= max) return kept
  return [...kept].sort((a, b) => String(b.at).localeCompare(String(a.at))).slice(0, max)
}

/** Gespräch zu einem Objekt (das erste offene) oder null. */
export const threadOfObject = (threads = [], objectId) => threads.find((t) => t.objectId === objectId && !t.closed) || null

/**
 * Push-Themen der erwähnten Personen (Plan am Handy → topics je Mitarbeiter-Kennung), ohne mich selbst: mentions
 * [{ name, email }], employees [{ id, email }], topics { id: Thema }. Liefert die Themen (je höchstens einmal).
 */
export function mentionTopics(mentions = [], employees = [], topics = {}, me = {}) {
  const mine = String(me.email || '').toLowerCase()
  const out = []
  for (const m of mentions || []) {
    const mail = String(m?.email || '').toLowerCase()
    if (!mail || mail === mine) continue
    const emp = employees.find((e) => String(e.email || '').toLowerCase() === mail)
    const t = emp && topics?.[emp.id]
    if (t && !out.includes(t)) out.push(t)
  }
  return out
}
