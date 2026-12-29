// Objektakte (Objekte → Übersicht → Objektakte): ein Objekt suchen (Name oder Adresse), sehen, welche Bereiche dort
// bedient werden, und mit einem Klick in die Akte: alles zum Objekt je Bereich, die Foto-Doku vom Handy und was bei
// einem neuen Objekt noch fehlt. Reine Funktionen ohne Browser (test/objekt-akte.test.js); Ansicht:
// ui/views/objektordner.js. Foto-Doku: objektordner/objektordner.json → docs[] (Fotos unter objektordner/<Objekt>/doku/).

import { kindsOf } from './objekt-arten.js'
import { areasOf } from './flaechen.js'
import { areaOfTask } from './leistungsarten.js'

/** Bereiche eines Objekts (für Abzeichen, Abschnitte der Akte und die Foto-Doku). */
export const BEREICHE = {
  unterhalt: { label: 'Unterhaltsreinigung', short: 'Reinigung' },
  liegenschaft: { label: 'Liegenschaftsbetreuung', short: 'Liegenschaft' },
  winter: { label: 'Winterdienst', short: 'Winter' },
  gruen: { label: 'Grünflächenbetreuung', short: 'Grünfläche' },
  aussen: { label: 'Außenanlagenbetreuung', short: 'Außenanlage' },
  muell: { label: 'Müll', short: 'Müll' },
  notdienst: { label: 'Notdienst', short: 'Notdienst' },
  matten: { label: 'Mattenservice', short: 'Matten' },
  sonstiges: { label: 'Sonstiges', short: 'Sonstiges' },
}
/** Bereiche, zu denen man eine Foto-Doku anlegen kann (ohne „Liegenschaft“ als Sammelbegriff). */
export const DOC_BEREICHE = ['unterhalt', 'winter', 'gruen', 'aussen', 'muell', 'notdienst', 'matten', 'sonstiges']

const text = (v) => String(v ?? '').trim()
const low = (v) => text(v).toLowerCase().replace(/ß/g, 'ss')

/**
 * Welche Bereiche im Objekt bedient werden: ['unterhalt', 'winter', …]. data: { tasks, guides (Notfall-Anleitungen
 * je Objekt), notdienst (Einträge), placements (Matten-Liegeplätze) } – fehlende Teile zählen nicht.
 */
export function servedAreas(object = {}, data = {}) {
  const id = object.id
  const tasks = (data.tasks || []).filter((t) => t.objectId === id && !t.archived)
  const out = new Set()
  const kinds = kindsOf(object)
  if (kinds.includes('unterhalt') && tasks.some((t) => areaOfTask(t) === 'innen')) out.add('unterhalt')
  if (kinds.includes('liegenschaft')) out.add('liegenschaft')
  if (object.winter?.active || areasOf(object, 'winter').length) out.add('winter')
  if (tasks.some((t) => areaOfTask(t) === 'gruen') || areasOf(object, 'gruen').length) out.add('gruen')
  if (tasks.some((t) => areaOfTask(t) === 'aussen') || areasOf(object, 'aussen').length) out.add('aussen')
  if (object.waste?.streams?.length) out.add('muell')
  if (data.guides?.[id] || (data.notdienst || []).some((e) => e.objectId === id)) out.add('notdienst')
  if ((data.placements || []).some((p) => p.objectId === id && !p.archived && p.active !== false)) out.add('matten')
  // ein Objekt ohne Leistungen, aber als Unterhaltsreinigung angelegt
  if (!out.size && kinds.includes('unterhalt')) out.add('unterhalt')
  return Object.keys(BEREICHE).filter((k) => out.has(k))
}

/**
 * Suche nach Name, Kurzname oder Adresse (alle Wörter müssen vorkommen, Groß/klein und ß/ss egal). Liefert
 * [{ object, areas, hit: 'name' | 'adresse' }] – Treffer im Namen zuerst, archivierte zuletzt.
 */
export function searchObjects(objects = [], q = '', data = {}) {
  const words = low(q).split(/\s+/).filter(Boolean)
  return objects
    .filter((o) => {
      const hay = low(`${o.name} ${o.short || ''} ${o.address || ''} ${o.city || ''} ${o.region || ''}`)
      return words.every((w) => hay.includes(w))
    })
    .map((o) => ({ object: o, areas: servedAreas(o, data), hit: words.length && words.every((w) => low(`${o.name} ${o.short || ''}`).includes(w)) ? 'name' : 'adresse' }))
    .sort((a, b) => Number(!!a.object.archived) - Number(!!b.object.archived) || (a.hit === 'name' ? 0 : 1) - (b.hit === 'name' ? 0 : 1) || String(a.object.name).localeCompare(String(b.object.name), 'de', { numeric: true }))
}

/**
 * Was bei einem Objekt noch fehlt (Übernahme eines neuen Objekts): [{ id, label, done, action, hint }] in der
 * Reihenfolge, in der man es einträgt. Was das Objekt nicht braucht (kein Lift, keine Liegenschaft), fehlt nicht.
 */
export function akteChecklist(object = {}, data = {}) {
  const id = object.id
  const tasks = (data.tasks || []).filter((t) => t.objectId === id && !t.archived)
  const kinds = kindsOf(object)
  const lieg = kinds.includes('liegenschaft')
  const items = [
    { id: 'adresse', label: 'Adresse und Art des Objekts', done: !!text(object.address) && Array.isArray(object.kinds) && object.kinds.length > 0, action: 'obj-edit' },
    { id: 'kontakte', label: 'Ansprechpartner', done: (object.contacts || []).length > 0 || !!text(object.contact), action: 'ok-contacts' },
    { id: 'zutritt', label: 'Zutritt (Schlüssel, Chip …)', done: (object.access?.systems || []).length > 0 || (data.keys || []).some((k) => k.objectId === id), action: 'ok-access' },
    { id: 'leistungen', label: 'Leistungen mit Einsatzzeiten', done: tasks.length > 0, action: 'task-edit' },
    { id: 'person', label: 'Feste Person je Einsatz', done: tasks.length > 0 && tasks.every((t) => (t.regulars || []).length > 0), action: 'task-edit' },
  ]
  if (lieg) {
    items.push(
      { id: 'muell', label: 'Müllplan (Tonnen, wer stellt raus)', done: !!object.waste?.streams?.length, action: 'obj-edit', focus: 'waste-form' },
      { id: 'notfall', label: 'Notfall-Anleitung (Firmen, Haupthahn, Sicherungen)', done: !!data.guides?.[id], action: 'nf-guide' },
    )
  }
  if (object.winter?.active || lieg) items.push({ id: 'lageplan', label: 'Lageplan (Flächen)', done: (object.areas || []).length > 0, action: 'lp-open' })
  return items
}

/** Foto-Doku bereinigt: { id, objectId, area, date, text, photos, at, by } (ohne Fotos und Text: null). */
export function docEntry({ id, objectId, area, date, text: t = '', photos = [], at = new Date().toISOString(), by = '' } = {}) {
  const note = text(t).slice(0, 2000)
  const files = (photos || []).filter((p) => p && p.path)
  if (!objectId || (!note && !files.length)) return null
  return { id, objectId, area: BEREICHE[area] ? area : 'sonstiges', date: /^\d{4}-\d{2}-\d{2}$/.test(date || '') ? date : at.slice(0, 10), text: note, photos: files, at, by }
}

/** Foto-Doku eines Objekts (optional nur ein Bereich), neueste zuerst. */
export const docsOf = (docs = [], objectId, area = '') =>
  docs.filter((d) => d.objectId === objectId && (!area || d.area === area)).sort((a, b) => String(b.date).localeCompare(String(a.date)) || String(b.at).localeCompare(String(a.at)))
