// Schulungsakademie (Personal → Akademie, Kürzel aka-): Kurse, Lernpfade, Zertifikate und Qualifikationen. Ein Kurs ist eine
// Art unter „Unterweisungen & Fristen“ mit academy.on (Inhalt, Video und Verständnisfragen am Handy wie die Unterweisung am
// Handy, core/unterweisung-online.js; Gültigkeit über months). Bestanden = gültiger Eintrag bei der Person. Ein Kurs kann
// eine Qualifikation vergeben (academy.skill, z. B. „Glasreinigung“): Die Einteilung setzt nur Personen mit der
// Qualifikation auf Leistungen, die sie verlangen. Lernpfade (settings.academy.paths) sind Kurse in fester Reihenfolge,
// z. B. die Einarbeitung neuer Mitarbeitender. Reine Funktionen (test/akademie.test.js); Oberfläche: ui/views/akademie.js,
// Zertifikat: export/zertifikat-pdf.js. Gespeichert in unterweisungen/unterweisungen.json.

import { latest, statusOf, typesOf } from './trainings.js'

export const LEVELS = { grund: 'Grundkurs', aufbau: 'Aufbaukurs', profi: 'Fortgeschritten', pflicht: 'Pflichtschulung' }

const text = (v) => String(v ?? '').trim()

/** Kurse (Arten mit academy.on), nach Kategorie und Name. */
export function courses(doc = {}) {
  return typesOf(doc)
    .filter((t) => t.academy?.on && t.active !== false)
    .sort((a, b) => text(a.academy.category).localeCompare(text(b.academy.category), 'de') || text(a.name).localeCompare(text(b.name), 'de'))
}

/** Einstellungen des Kurses mit Vorgaben. */
export function academyOf(type = {}) {
  const a = type.academy || {}
  return { on: !!a.on, category: text(a.category) || 'Allgemein', level: LEVELS[a.level] ? a.level : 'grund', skill: text(a.skill), certificate: a.certificate !== false, minutes: Math.max(0, Math.round(Number(a.minutes) || 0)), description: text(a.description) }
}

/** Stand einer Person in einem Kurs: 'bestanden' | 'bald' (läuft ab) | 'abgelaufen' | 'offen'. */
export function courseState(type, emp, doc, today, warnDays = 30) {
  const st = statusOf({ type, emp, records: doc.records || [], today, warnDays })
  if (st.state === 'ok') return { state: 'bestanden', until: st.until, record: latest(doc.records || [], emp.id, type.id) }
  if (st.state === 'bald') return { state: 'bald', until: st.until, record: latest(doc.records || [], emp.id, type.id) }
  if (st.state === 'abgelaufen') return { state: 'abgelaufen', until: st.until, record: latest(doc.records || [], emp.id, type.id) }
  return { state: 'offen', until: '', record: null }
}

/** Zahlen je Kurs: Teilnehmende (aktive Personen, für die der Kurs gilt bzw. die ihn gemacht haben), bestanden, offen. */
export function courseStats(type, doc, employees = [], today) {
  const relevant = employees.filter((e) => !e.exitDate || e.exitDate >= today)
  const rows = relevant.map((e) => ({ emp: e, ...courseState(type, e, doc, today) }))
  const counted = rows.filter((r) => r.record || isAssigned(type, r.emp, doc))
  const passed = counted.filter((r) => r.state === 'bestanden' || r.state === 'bald').length
  return { total: counted.length, passed, open: counted.length - passed, pct: counted.length ? Math.round((passed / counted.length) * 100) : null, rows: counted }
}

/** Ist der Kurs der Person zugewiesen? (Pflicht laut Art, Lernpfad der Person oder Aufforderung) */
export function isAssigned(type, emp, doc = {}) {
  const who = String(type.who || '')
  if (who === 'alle') return true
  if (who.startsWith('skill:') && (emp.skills || []).includes(who.slice(6))) return true
  if ((doc.requests || []).some((r) => r.empId === emp.id && r.typeId === type.id)) return true
  return pathsOf(doc).some((p) => (p.members || []).includes(emp.id) && p.typeIds.includes(type.id))
}

/** Lernpfade aus den Einstellungen. */
export const pathsOf = (doc = {}) => (Array.isArray(doc.settings?.academy?.paths) ? doc.settings.academy.paths : [])

/** Fortschritt einer Person in einem Lernpfad: { steps [{ type, state }], done, total, pct, next }. */
export function pathProgress(path, emp, doc, today) {
  const types = new Map(typesOf(doc).map((t) => [t.id, t]))
  const steps = (path.typeIds || []).map((id) => types.get(id)).filter(Boolean).map((t) => ({ type: t, ...courseState(t, emp, doc, today) }))
  const done = steps.filter((s) => s.state === 'bestanden' || s.state === 'bald').length
  return { steps, done, total: steps.length, pct: steps.length ? Math.round((done / steps.length) * 100) : 0, next: steps.find((s) => s.state === 'offen' || s.state === 'abgelaufen')?.type || null }
}

/** Lernpfad prüfen: '' oder Hinweis. */
export function pathProblem(p = {}) {
  if (!text(p.name)) return 'Bitte dem Lernpfad einen Namen geben.'
  if (!(p.typeIds || []).length) return 'Bitte mindestens einen Kurs wählen.'
  return ''
}

/**
 * Qualifikationen, die eine Person durch einen bestandenen Kurs hat, aber noch nicht eingetragen sind (zum Übernehmen in
 * die Stammdaten): [{ emp, skill, type }]. Abgelaufene Kurse vergeben nichts.
 */
export function skillSuggestions(doc, employees = [], today) {
  const out = []
  for (const t of courses(doc)) {
    const skill = academyOf(t).skill
    if (!skill) continue
    for (const e of employees) {
      if (e.exitDate && e.exitDate < today) continue
      const s = courseState(t, e, doc, today)
      if ((s.state === 'bestanden' || s.state === 'bald') && !(e.skills || []).includes(skill)) out.push({ emp: e, skill, type: t })
    }
  }
  return out
}

/** Daten für das Zertifikat: Name, Kurs, Datum, Ergebnis, gültig bis, Nummer. */
export function certificateData({ record, type, emp, company = '' }) {
  const a = academyOf(type)
  const score = record?.online?.total ? Math.round((record.online.score / record.online.total) * 100) : null
  return {
    no: `Z-${String(record?.date || '').slice(0, 4)}-${String(record?.id || '').slice(-6).toUpperCase()}`,
    name: emp?.name || '',
    course: type?.name || '',
    category: a.category,
    level: LEVELS[a.level],
    date: record?.date || '',
    until: record?.until || '',
    score,
    minutes: a.minutes,
    skill: a.skill,
    company,
  }
}
