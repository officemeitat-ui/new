// Interner Chat (Cleo KI → Chat, Kürzel cht-): Gespräche je Objekt oder Thema, Nachrichten mit @Erwähnung, ungelesen je
// Gerät (gemerkt im Browser), Hinweis bei Vertraulichem, „Chat zum Objekt“ aus dem Objektordner. Neue Nachrichten kommen
// mit dem Abgleich (alle 20 Sekunden, solange jemand arbeitet). Erwähnungen stehen in „Zu erledigen“.
// Rechenkern: core/chat.js. Gespeichert in chat/chat.json (alle Rollen mit App-Ordner).

import { todayISO } from '../../core/dates.js'
import { mentionTopics, messageProblem, messagesOf, mentionsMe, newMessage, newThread, pruneMessages, threadList, threadOfObject, unreadOf, isMe } from '../../core/chat.js'
import { app, closeModal, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { registerTodo } from '../modals/todo.js'
import { esc, ICON, modalFrame, options, uid, val } from '../shared.js'
import { dienste, diensteVerfuegbar } from '../dienste.js'
import { portalSettings } from '../staffplan.js'

const D = () => {
  const d = (app.data.chat ||= { schema: 1, threads: [], messages: [] })
  d.threads ||= []
  d.messages ||= []
  return d
}
const me = () => ({ name: app.user?.name || 'Browser', email: app.user?.email || '' })
const canWrite = () => !app.readOnly && (!app.service?.rights || app.service.rights.write('chat/chat.json'))
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || ''
const READS = 'cleanos-chat-gelesen'
function reads() {
  try {
    return JSON.parse(localStorage.getItem(READS) || '{}') || {}
  } catch {
    return {}
  }
}
function markRead(threadId) {
  try {
    const r = reads()
    r[threadId] = new Date().toISOString()
    localStorage.setItem(READS, JSON.stringify(r))
  } catch {
    /* ohne Speicher im Browser: bleibt ungelesen */
  }
}
const people = () => (app.data.employees || []).filter((e) => !e.exitDate && e.name).map((e) => ({ name: e.name, email: e.email || '' }))
const time = (iso) => new Date(iso).toLocaleString('de-AT', { timeZone: 'Europe/Vienna', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })

function chatView() {
  const d = D()
  const list = threadList(d.threads, d.messages, { reads: reads(), me: me(), q: app.ui.chtQ || '' })
  const cur = d.threads.find((t) => t.id === app.ui.chtThread) || list[0]?.thread || null
  if (cur) {
    app.ui.chtThread = cur.id
    if (unreadOf(d.messages, cur.id, reads()[cur.id], me()).length && app.ui.view === 'chat') markRead(cur.id)
  }
  const ed = canWrite()
  const side = list
    .map((x) => `<li><button class="cht-thread ${cur?.id === x.thread.id ? 'on' : ''}" data-action="cht-open" data-id="${esc(x.thread.id)}" aria-current="${cur?.id === x.thread.id}"><span class="cht-title">${esc(x.thread.title)}${x.thread.closed ? ' <span class="pill">erledigt</span>' : ''}</span>${x.unread && cur?.id !== x.thread.id ? `<span class="flag ${x.mentioned ? 'error' : 'info'}">${x.unread}</span>` : ''}<span class="muted cht-last">${x.last ? `${esc(x.last.by)}: ${esc(x.last.text.slice(0, 60))}` : 'noch keine Nachricht'}</span></button></li>`)
    .join('')
  const msgs = cur
    ? messagesOf(d.messages, cur.id)
        .slice(-200)
        .map((m) => `<li class="cht-msg ${isMe(m, me()) ? 'mine' : ''} ${mentionsMe(m, me()) ? 'mention' : ''}"><div class="cht-meta"><strong>${esc(m.by)}</strong> <span class="muted">${esc(time(m.at))}</span></div><div class="cht-text">${esc(m.text).replace(/\n/g, '<br>').replace(/@([\p{L}][\p{L} .-]{0,40}?)(?=[\s,.!?:;]|$)/gu, '<b>@$1</b>')}</div></li>`)
        .join('')
    : ''
  return `<div class="section-head"><div><h2>Chat</h2><p>Gespräche je Objekt oder Thema – statt privater WhatsApp-Gruppen. Mit @Name erwähnst du jemanden. Den Chat lesen alle im Büro: nichts Vertrauliches.</p></div>
      <div class="actions">${ed ? `<button class="btn primary" data-action="cht-new">${ICON.plus} Neues Gespräch</button>` : ''}</div></div>
    <div class="cht-layout">
      <aside class="cht-side"><input type="search" id="cht-q" value="${esc(app.ui.chtQ || '')}" placeholder="Gespräche suchen" data-input="cht-q" aria-label="Gespräche suchen"><ul class="cht-threads">${side || '<li class="muted">Noch kein Gespräch.</li>'}</ul></aside>
      <section class="cht-main">${cur ? `<div class="cht-head"><h3>${esc(cur.title)}</h3>${cur.objectId ? `<button class="btn small" data-action="cht-object" data-object="${esc(cur.objectId)}">Objektordner</button>` : ''}${ed ? `<button class="btn small ghost" data-action="cht-close" data-id="${esc(cur.id)}">${cur.closed ? 'Wieder öffnen' : 'Erledigt'}</button>` : ''}</div>
        <ul class="cht-msgs" id="cht-msgs">${msgs || '<li class="muted">Noch keine Nachricht.</li>'}</ul>
        ${ed && !cur.closed ? `<div class="cht-input"><textarea id="cht-text" rows="2" maxlength="2000" placeholder="Nachricht … (@Name erwähnt jemanden)" aria-label="Nachricht"></textarea><button class="btn primary" data-action="cht-send">Senden</button></div>` : ''}` : '<p class="empty">Wähle ein Gespräch oder lege eines an.</p>'}</section>
    </div>`
}

registerView({
  id: 'chat',
  order: 152,
  label: 'Chat',
  group: 'stamm',
  section: 'ki',
  module: '*',
  noWeek: true,
  available: () => !app.service?.rights || app.service.rights.read('chat/chat.json'),
  icon: '<path d="M4 5.5h16v10H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
  text: 'Gespräche je Objekt oder Thema',
  render: chatView,
})

function newModal(c, m) {
  const objects = (app.data.objects || []).filter((o) => !o.archived).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  return modalFrame({
    title: 'Neues Gespräch',
    body: `<div class="form-grid"><label class="field wide"><span>Objekt (optional)</span><select id="cht-n-obj">${options([['', '– ohne Objekt –'], ...objects.map((o) => [o.id, o.name])], m.objectId || '')}</select></label>
      <label class="field wide"><span>Thema</span><input type="text" id="cht-n-title" maxlength="80" placeholder="leer: Name des Objekts"></label></div>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="cht-n-save">Anlegen</button></div>`,
  })
}
registerModal('cht-new', newModal)

registerTodo({
  id: 'chat',
  module: null,
  title: 'Chat: du wurdest erwähnt',
  compute: () => {
    const d = D()
    const r = reads()
    return d.threads.flatMap((t) => unreadOf(d.messages, t.id, r[t.id], me()).filter((m) => mentionsMe(m, me())).map((m) => ({ id: `cht:${m.id}`, t, m })))
  },
  render: (items) => items.map((x) => `<div class="todo-item"><span class="flag error">@</span><div class="todo-text"><strong>${esc(x.t.title)}</strong><br><span class="muted">${esc(x.m.by)}: ${esc(x.m.text.slice(0, 120))}</span></div><button class="btn small primary" data-action="cht-open" data-id="${esc(x.t.id)}">Öffnen</button></div>`).join(''),
})

function openThread(id) {
  app.ui.chtThread = id
  app.ui.modal = null
  app.ui.view = 'chat'
  markRead(id)
  renderNow()
  setTimeout(() => {
    const box = document.getElementById('cht-msgs')
    if (box) box.scrollTop = box.scrollHeight
  }, 0)
}

registerActions({
  'cht-q': () => {
    app.ui.chtQ = val('cht-q')
    renderNow()
  },
  'cht-open': (el) => openThread(el.dataset.id),
  'cht-new': (el) => {
    if (!canWrite()) return toast('Schreiben im Chat ist für dich nicht freigegeben.')
    openModal({ type: 'cht-new', objectId: el?.dataset?.object || '' })
  },
  'cht-n-save': () => {
    if (!canWrite()) return
    const objectId = val('cht-n-obj')
    const d = D()
    const exists = objectId && !val('cht-n-title').trim() ? threadOfObject(d.threads, objectId) : null
    if (exists) {
      closeModal()
      return openThread(exists.id)
    }
    const t = newThread({ id: uid('cht'), title: val('cht-n-title'), objectId, objectName: objName(objectId), by: me().name })
    d.threads.push(t)
    persist()
    closeModal()
    openThread(t.id)
  },
  // aus dem Objektordner: Gespräch des Objekts öffnen bzw. anlegen
  'cht-for-object': (el) => {
    const d = D()
    const t = threadOfObject(d.threads, el.dataset.object)
    if (t) return openThread(t.id)
    if (!canWrite()) return toast('Zu diesem Objekt gibt es noch kein Gespräch.')
    const n = newThread({ id: uid('cht'), objectId: el.dataset.object, objectName: objName(el.dataset.object), by: me().name })
    d.threads.push(n)
    persist()
    openThread(n.id)
  },
  'cht-object': (el) => {
    app.ui.ooObj = el.dataset.object
    app.ui.view = 'objektordner'
    renderNow()
  },
  'cht-send': () => {
    if (!canWrite()) return
    const t = val('cht-text')
    const chk = messageProblem(t)
    if (chk.problem) return toast(chk.problem)
    const d = D()
    const msg = newMessage({ id: uid('m'), threadId: app.ui.chtThread, text: t, people: people(), by: me().name, email: me().email })
    d.messages.push(msg)
    // Erwähnte mit Push-Thema („Plan am Handy“) bekommen einen Push ohne Inhalt (dienste.php)
    const topics = mentionTopics(msg.mentions, app.data.employees || [], portalSettings().topics || {}, me())
    if (topics.length && diensteVerfuegbar()) dienste('push', { an: topics, klick: `${location.origin}${location.pathname}#chat` }).catch(() => {})
    if (d.messages.length > 5200) d.messages = pruneMessages(d.messages, todayISO())
    persist()
    markRead(app.ui.chtThread)
    if (chk.warn) toast(chk.warn)
    renderNow()
    const box = document.getElementById('cht-msgs')
    if (box) box.scrollTop = box.scrollHeight
    document.getElementById('cht-text')?.focus()
  },
  'cht-close': (el) => {
    if (!canWrite()) return
    const t = D().threads.find((x) => x.id === el.dataset.id)
    if (!t) return
    t.closed = !t.closed
    persist()
    renderNow()
  },
})
