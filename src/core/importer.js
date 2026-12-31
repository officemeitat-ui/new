// Import aus Excel: Datei (.xlsx, .csv; ui/excel-datei.js liest die Zellen, tableFromRows findet die Überschrift)
// oder in Excel markierte Zeilen, kopiert und eingefügt (Tabulator-getrennt, CSV mit Semikolon). Spalten werden
// über die Überschriften erkannt, die Reihenfolge ist egal. Eine reine Objektliste ohne Tage und Uhrzeiten geht auch.

import { addDays, isoWeek, WEEKDAY_SHORT } from './dates.js'
import { DEFAULT_HOLIDAY_RULE } from './plan.js'
import { langInfo, LANGUAGES } from './sprachen.js'

export const EMPLOYEE_TEMPLATE = ['Name', 'Personalnummer', 'Beschäftigung', 'Wochenstunden', 'E-Mail', 'Team', 'Qualifikationen', 'Tage', 'Von', 'Bis', 'Sprache', 'Handy', 'Resturlaub', 'Zeitkonto']
export const TASK_TEMPLATE = ['Objekt', 'Adresse', 'Revier', 'Leistung', 'Tage', 'Von', 'Bis', 'Personen', 'Stammkraft', 'Intervall', 'An Feiertagen', 'Art', 'Fahrzeit danach', 'Fahrtnotiz', 'Pause']

const norm = (s) => String(s ?? '').trim().toLowerCase().replace(/ß/g, 'ss').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]/g, '')

const ALIASES = {
  name: ['name', 'mitarbeiter', 'mitarbeiterin', 'mitarbeiterinnen'],
  personnelNo: ['personalnummer', 'persnr', 'pnr', 'nr'],
  type: ['beschaftigung', 'beschaeftigung', 'art', 'anstellung'],
  weeklyHours: ['wochenstunden', 'stunden', 'soll', 'stdwoche'],
  email: ['email', 'mail'],
  phone: ['handy', 'mobil', 'telefon', 'tel', 'handynummer', 'mobilnummer', 'telefonnummer', 'whatsapp'],
  team: ['team', 'revier', 'gruppe', 'region'],
  skills: ['qualifikationen', 'qualifikation', 'skills'],
  days: ['tage', 'wochentage'],
  from: ['von', 'beginn', 'start'],
  to: ['bis', 'ende'],
  object: ['objekt', 'objektname', 'kunde', 'standort', 'liegenschaft', 'bezeichnungobjekt', 'name'],
  address: ['adresse', 'anschrift', 'objektadresse', 'strasse', 'strassehausnummer', 'strassenr', 'strasseundhausnummer'],
  zip: ['plz', 'postleitzahl'],
  town: ['ort', 'stadt', 'gemeinde'],
  label: ['leistung', 'tatigkeit', 'taetigkeit', 'bezeichnung'],
  staff: ['personen', 'anzahl', 'kopfe'],
  regulars: ['stammkraft', 'stammkrafte', 'stammpersonal'],
  every: ['intervall', 'rhythmus'],
  holiday: ['anfeiertagen', 'feiertag', 'feiertagsregel'],
  category: ['art', 'kategorie'],
  travel: ['fahrzeit', 'fahrzeitdanach', 'fahrzeitmin', 'fahrt'],
  travelNote: ['fahrtnotiz', 'notizfahrt', 'fahrthinweis'],
  pause: ['pause', 'pausemin', 'pauseminuten', 'pausen'],
  vacationRest: ['resturlaub', 'urlaubrest', 'resturlaubstage', 'urlaubsrest'],
  startBalance: ['zeitkonto', 'startsaldo', 'zeitkontostartsaldo', 'zeitguthaben', 'gutstunden'],
  lang: ['sprache', 'sprachehandy', 'sprachamhandy', 'muttersprache', 'language'],
}

export function parseTable(text) {
  const lines = String(text).replace(/\r/g, '').split('\n').filter((l) => l.trim())
  if (!lines.length) return []
  const sep = lines[0].includes('\t') ? '\t' : ';'
  const rows = lines.map((l) => l.split(sep).map((c) => c.trim().replace(/^"(.*)"$/, '$1')))
  const header = rows[0]
  return rows.slice(1).map((r) => Object.fromEntries(header.map((h, i) => [h, r[i] ?? ''])))
}

/** Zelle als Text: Uhrzeit „17:30“, Datum „31.12.2026“, Zeilenumbrüche und Tabulatoren als Leerzeichen. */
export function cellText(v) {
  if (v === null || v === undefined) return ''
  if (v instanceof Date) {
    if (Number.isNaN(v.getTime())) return ''
    // Excel legt die Wanduhrzeit als UTC ab; reine Uhrzeiten liegen auf dem 30.12.1899. Auf Minuten gerundet (17:29:59,999)
    const iso = new Date(Math.round(v.getTime() / 60000) * 60000).toISOString()
    return v.getUTCFullYear() < 1905 ? iso.slice(11, 16) : iso.slice(0, 10).split('-').reverse().join('.')
  }
  return String(v).replace(/\s+/g, ' ').trim()
}

const FIELDS = {
  employees: ['name', 'personnelNo', 'type', 'weeklyHours', 'email', 'phone', 'team', 'skills', 'days', 'from', 'to', 'lang', 'vacationRest', 'startBalance'],
  tasks: ['object', 'address', 'zip', 'town', 'team', 'label', 'days', 'from', 'to', 'staff', 'regulars', 'every', 'holiday', 'category', 'travel', 'travelNote', 'pause'],
}
const knows = (field, header) => ALIASES[field].includes(norm(header))

/**
 * Zeilen einer Datei ([{ no, cells }] oder [cells]) → { text, lines, columns, unknown } für importTasks/importEmployees.
 * Die Überschrift ist die Zeile (der ersten 20) mit den meisten bekannten Spalten samt Name bzw. Objekt; Titelzeilen
 * darüber zählen nicht. lines: Zeilennummer in der Datei je Datenzeile. Ohne Überschrift: null.
 */
export function tableFromRows(rows, kind = 'tasks') {
  const list = (rows || []).map((r, i) => (Array.isArray(r) ? { no: i + 1, cells: r } : r)).map((r) => ({ no: r.no, cells: Array.from(r.cells || [], cellText) }))
  const key = kind === 'employees' ? 'name' : 'object'
  let head = -1
  let best = 0
  for (let i = 0; i < Math.min(20, list.length); i++) {
    const cells = list[i].cells
    if (!cells.some((c) => knows(key, c))) continue
    const score = FIELDS[kind].filter((f) => cells.some((c) => knows(f, c))).length
    if (score > best) {
      best = score
      head = i
    }
  }
  if (head < 0) return null
  const header = list[head].cells
  const data = list.slice(head + 1).filter((r) => r.cells.some(Boolean))
  const line = (cells) => header.map((_, i) => cells[i] || '').join('\t')
  return {
    text: [line(header), ...data.map((r) => line(r.cells))].join('\n'),
    lines: data.map((r) => r.no),
    columns: header.filter((h) => h && FIELDS[kind].some((f) => knows(f, h))),
    unknown: header.filter((h) => h && !FIELDS[kind].some((f) => knows(f, h))),
  }
}

/** Sieht die eingefügte Tabelle nach der anderen Liste aus? (Mitarbeiterliste bei den Objekten und umgekehrt) */
export function wrongList(text, kind) {
  const header = Object.keys(parseTable(`${String(text).split('\n')[0]}\n-`)[0] || {})
  const has = (f) => header.some((h) => knows(f, h))
  const explicit = header.some((h) => ['objekt', 'objektname', 'kunde', 'standort', 'liegenschaft'].includes(norm(h)))
  if (kind === 'tasks') return !explicit && (has('personnelNo') || has('weeklyHours') || has('vacationRest'))
  return explicit && !header.some((h) => ['name', 'mitarbeiter', 'mitarbeiterin', 'mitarbeiterinnen'].includes(norm(h)))
}

function pick(row, field, exclude = []) {
  const keys = Object.keys(row)
  for (const alias of ALIASES[field]) {
    const key = keys.find((k) => norm(k) === alias && !exclude.includes(k))
    if (key !== undefined) return row[key]
  }
  return ''
}

const toNumber = (v) => {
  const n = parseFloat(String(v).replace(',', '.'))
  return Number.isFinite(n) ? n : null
}

const toTime = (v) => {
  const m = String(v).trim().match(/^(\d{1,2})(?:[:.](\d{2}))?$/)
  return m ? `${m[1].padStart(2, '0')}:${m[2] || '00'}` : null
}

/** "Mo-Fr", "Mo, Mi, Fr", "täglich", "Sa+So" → [1..7] */
export function parseWeekdays(text) {
  const t = String(text).toLowerCase().replace(/\s/g, '')
  if (!t) return []
  if (t.includes('taglich') || t.includes('täglich')) return [1, 2, 3, 4, 5, 6, 7]
  const idx = (s) => WEEKDAY_SHORT.findIndex((w) => s.startsWith(w.toLowerCase())) + 1
  const out = new Set()
  for (const part of t.split(/[,+/;]|und/)) {
    if (!part) continue
    const range = part.split(/[-–]/)
    if (range.length === 2) {
      const a = idx(range[0])
      const b = idx(range[1])
      // auch über das Wochenende: „Fr-Mo“ = Fr, Sa, So, Mo
      if (a && b) for (let i = 0, d = a; i < 7; i++, d = (d % 7) + 1) {
        out.add(d)
        if (d === b) break
      }
    } else {
      const a = idx(part)
      if (a) out.add(a)
    }
  }
  return [...out].sort()
}

/** Fahrzeit: "30", "30 min", "0,5 h", "0,5" (Stunden, wie im bisherigen Plan) → Minuten */
export function travelMinutes(text) {
  const t = String(text ?? '').trim().toLowerCase().replace(',', '.')
  if (!t) return null
  const n = parseFloat(t)
  if (!Number.isFinite(n)) return null
  if (t.includes('min') && !t.includes('h')) return Math.round(n) // „3 min“: ausdrücklich Minuten
  if (t.includes('h') || (n > 0 && n < 5)) return Math.round(n * 60)
  return Math.round(n)
}

/** "1", "wöchentlich", "14-tägig", "alle 2 Wochen", "monatlich" → Wochenintervall */
export function parseInterval(text) {
  const t = norm(text)
  if (!t) return 1
  if (t.includes('14') || t.includes('zweiwoch') || t.includes('alle2')) return 2
  if (t.includes('21') || t.includes('dreiwoch') || t.includes('alle3')) return 3
  if (t.includes('28') || t.includes('monat') || t.includes('vierwoch') || t.includes('alle4')) return 4
  const n = parseInt(t, 10)
  return n >= 1 && n <= 4 ? n : 1
}

/** „gerade“ / „ungerade“ im Intervall-Text → 'even' | 'odd' | null */
export function weekPhase(text) {
  const t = norm(text)
  return t.includes('ungerade') ? 'odd' : t.includes('gerade') ? 'even' : null
}

/** Montag der ersten Woche ab `monday`, deren Kalenderwoche gerade bzw. ungerade ist. */
export function phaseAnchor(monday, phase) {
  const odd = isoWeek(monday).week % 2 === 1
  return (phase === 'odd') === odd ? monday : addDays(monday, 7)
}

/** "monatlich", "quartalsweise", "halbjährlich", "jährlich", "alle 2 Monate" → Monatsintervall, sonst null */
export function parseMonthInterval(text) {
  const t = norm(text)
  if (t.includes('quartal') || t.includes('viertelj')) return 3 // vor „jahr“: vierteljährlich ist nicht jährlich
  if (t.includes('halbjahr') || t.includes('halbjaehr') || t.includes('halbjahrl')) return 6
  if (t.includes('jahr') || t.includes('jaehr') || t.includes('jahrl')) return 12
  const m = t.match(/alle(\d+)monat/)
  if (m) return Number(m[1])
  if (t.includes('zweimonat')) return 2
  if (t.includes('monat') && !/4|vierwoch/.test(t)) return 1
  return null
}

// Sprache am Handy (employees[].lang, Kennungen aus core/sprachen.js): Bezeichnung auf Deutsch, Name in der Sprache selbst,
// Kennung oder übliche Kürzel. „BKS/Bosnisch/Kroatisch/Serbisch“ zählt einmal (alle Teile meinen dieselbe Sprache).
const LANG_WORDS = {
  de: ['deutsch', 'de', 'deu', 'ger', 'german', 'osterreichisch', 'oesterreichisch'],
  bks: ['bks', 'bosnisch', 'kroatisch', 'serbisch', 'serbokroatisch', 'bosanski', 'hrvatski', 'srpski', 'bs', 'hr', 'sr', 'hbs', 'bos', 'hrv', 'srp', 'bosnian', 'croatian', 'serbian', 'jugoslawisch'],
  ro: ['rumanisch', 'rumaenisch', 'romana', 'romaneste', 'ro', 'ron', 'rum', 'romanian', 'moldawisch'],
  tr: ['turkisch', 'tuerkisch', 'turkce', 'tr', 'tur', 'turkish'],
  hu: ['ungarisch', 'magyar', 'hu', 'hun', 'ung', 'hungarian'],
  en: ['englisch', 'english', 'en', 'eng'],
}
const LANG_BY_WORD = new Map(Object.entries(LANG_WORDS).flatMap(([id, words]) => words.map((w) => [w, id])))
for (const l of LANGUAGES) for (const w of [l.label, l.own]) LANG_BY_WORD.set(norm(w), l.id)

/**
 * Sprache aus einer Zelle: Kennung aus core/sprachen.js ('de' für Deutsch), '' (leer) oder null (nicht erkannt).
 * Mehrere Teile („BKS/Bosnisch“, „Türkisch (Türkçe)“) müssen dieselbe Sprache meinen.
 */
export function parseLanguage(value) {
  const text = String(value ?? '').trim()
  if (!text) return ''
  const whole = LANG_BY_WORD.get(norm(text))
  if (whole) return whole
  const parts = text.split(/[\s/,;+()|-]+/).map(norm).filter(Boolean)
  const ids = new Set(parts.map((p) => LANG_BY_WORD.get(p) || '?'))
  return ids.size === 1 && !ids.has('?') ? [...ids][0] : null
}
const LANG_HINT = LANGUAGES.map((l) => l.label).join(', ')

const TYPES = ['Vollzeit', 'Teilzeit', 'Geringfügig', 'Lehrling']
const normalizeType = (v) => TYPES.find((t) => norm(t) === norm(v) || norm(v).startsWith(norm(t).slice(0, 5))) || 'Teilzeit'

const weekdaysOf = (r) => (r.type === 'monthly' ? !!r.weekday : r.weekdays.length > 0)

/**
 * Mitarbeitende aus Tabelle. Liefert { items, errors }. Spalte „Sprache“ (optional): erkannte Sprache als lang
 * ('' = Deutsch); leere Zelle oder unbekannter Wert: kein lang (bestehende Personen behalten ihre Sprache), ein
 * unbekannter Wert steht als Hinweis in errors.
 */
export function importEmployees(text, { today = '', lines = null } = {}) {
  const errors = []
  const items = parseTable(text).map((row, i) => {
    const line = lines?.[i] ?? i + 2
    const name = pick(row, 'name')
    if (!name) errors.push(`Zeile ${line}: Name fehlt`)
    const rawLang = pick(row, 'lang')
    const lang = parseLanguage(rawLang)
    if (lang === null) errors.push(`Zeile ${line}${name ? ` (${name})` : ''}: Sprache „${String(rawLang).trim()}“ nicht erkannt, bleibt unverändert (möglich: ${LANG_HINT})`)
    const days = parseWeekdays(pick(row, 'days') || 'Mo-Fr')
    const from = toTime(pick(row, 'from')) || '06:00'
    const to = toTime(pick(row, 'to')) || '20:00'
    // Welche Angaben stehen in dieser Zeile wirklich? Beim Aktualisieren einer bestehenden Person zählen nur diese
    // (eine Teilliste, z. B. nur Name und Handy, darf Stunden, E-Mail oder Qualifikationen nicht leeren).
    const has = (k) => String(pick(row, k) ?? '').trim() !== ''
    const given = ['personnelNo', 'type', 'weeklyHours', 'email', 'phone', 'team', 'skills'].filter(has)
    if (has('days') || has('from') || has('to')) given.push('availability')
    if (lang) given.push('lang')
    // Startwerte: Resturlaub (Tage, gilt ab heute als Stichtag) und Zeitkonto (Stunden)
    const start = {}
    const restDays = toNumber(pick(row, 'vacationRest'))
    if (has('vacationRest') && restDays !== null && today) {
      start.vacationBase = { date: today, days: restDays }
      given.push('vacationBase')
    }
    const saldo = toNumber(pick(row, 'startBalance'))
    if (has('startBalance') && saldo !== null) {
      start.startBalanceHours = saldo
      given.push('startBalanceHours')
    }
    return {
      ...start,
      given,
      givenTimes: has('from') || has('to'),
      name,
      personnelNo: pick(row, 'personnelNo') || undefined,
      // ohne Spalte „Beschäftigung“: ab 38 Wochenstunden Vollzeit, sonst Teilzeit (wichtig für Mehr- und Überstunden)
      type: has('type') ? normalizeType(pick(row, 'type')) : (toNumber(pick(row, 'weeklyHours')) ?? 0) >= 38 ? 'Vollzeit' : 'Teilzeit',
      weeklyHours: toNumber(pick(row, 'weeklyHours')) ?? 0,
      email: pick(row, 'email') || undefined,
      phone: pick(row, 'phone') || undefined,
      team: pick(row, 'team') || undefined,
      skills: pick(row, 'skills').split(/[,/]/).map((s) => s.trim()).filter(Boolean),
      availability: Object.fromEntries(days.map((d) => [d, { from, to }])),
      trained: [],
      ...(lang ? { lang: lang === 'de' ? '' : lang } : {}),
    }
  })
  return { items: items.filter((e) => e.name), errors }
}

/** Sprachen der erkannten Personen für die Vorschau: „2 × Türkisch, 1 × Deutsch“ (nur Zeilen mit Sprache). */
export function languageSummary(items = []) {
  const n = new Map()
  for (const e of items) if (e.lang !== undefined) n.set(e.lang || 'de', (n.get(e.lang || 'de') || 0) + 1)
  return LANGUAGES.filter((l) => n.has(l.id)).map((l) => `${n.get(l.id)} × ${langInfo(l.id).label}`).join(', ')
}

const HOLIDAY = { entfallt: 'entfaellt', entfaellt: 'entfaellt', nein: 'entfaellt', geschlossen: 'entfaellt', findetstatt: 'findet_statt', ja: 'findet_statt', arbeiten: 'findet_statt', verschieben: 'verschieben', verschoben: 'verschieben' }

/**
 * Eingefügte Person auf eine bestehende übertragen: nur die Angaben, die in der Zeile standen (item.given). Geänderte
 * Wochenstunden gelten ab `from` (bisherige Wochen behalten ihr Soll). → neue Fassung der Person
 */
export function mergeEmployee(existing, item, { from, changeHours = (e, h) => ({ ...e, weeklyHours: h }) } = {}) {
  let out = { ...existing }
  for (const key of item.given || []) {
    if (key === 'weeklyHours') {
      if ((existing.weeklyHours || 0) !== item.weeklyHours) out = changeHours(out, item.weeklyHours, from)
    } else if (key === 'lang') {
      if (item.lang) out.lang = item.lang
      else delete out.lang // Deutsch = kein Feld
    } else if (key === 'availability') {
      // genannte Tage ersetzen die Verfügbarkeit; fehlen Von/Bis, bleiben die bisherigen Zeiten des Tages
      out.availability = Object.fromEntries(Object.entries(item.availability).map(([d, t]) => [d, existing.availability?.[d] && !item.givenTimes ? existing.availability[d] : t]))
    } else out[key] = item[key]
  }
  return out
}

/**
 * Objekte + Leistungen aus Tabelle. Stammkräfte werden über den Namen zugeordnet.
 * Monatliche Rhythmen ("monatlich", "quartalsweise") werden zum ersten Wochentag
 * aus "Tage" im Monat, ab dem Monat von `anchor`.
 */
export function importTasks(text, employees, { anchor, lines = null } = {}) {
  const errors = []
  const objects = []
  const items = parseTable(text).map((row, i) => {
    const line = lines?.[i] ?? i + 2
    const object = pick(row, 'object')
    // Straße, PLZ und Ort in eigenen Spalten werden zu einer Adresse
    const street = pick(row, 'address')
    const place = [pick(row, 'zip'), pick(row, 'town')].filter(Boolean).join(' ')
    const address = place && !street.includes(place) ? [street, place].filter(Boolean).join(', ') : street
    // Zeile ohne Tage und Uhrzeiten: nur das Objekt anlegen (Liste mit Name und Adresse)
    if (object && !['days', 'from', 'to'].some((k) => String(pick(row, k) ?? '').trim())) {
      objects.push({ object, address, region: pick(row, 'team') })
      if (pick(row, 'label')) errors.push(`Zeile ${line} (${object}): „${pick(row, 'label')}“ ohne Tage und Uhrzeit – nur das Objekt wird angelegt`)
      return null
    }
    const weekdays = parseWeekdays(pick(row, 'days'))
    const start = toTime(pick(row, 'from'))
    const end = toTime(pick(row, 'to'))
    if (!object) errors.push(`Zeile ${line}: Objekt fehlt`)
    if (!weekdays.length) errors.push(`Zeile ${line}: Tage nicht erkannt („${pick(row, 'days')}“)`)
    if (!start || !end) errors.push(`Zeile ${line}: Uhrzeit nicht erkannt`)
    const regularNames = pick(row, 'regulars').split(/[,/]/).map((s) => s.trim()).filter(Boolean)
    const regulars = []
    for (const n of regularNames) {
      const emp = employees.find((e) => norm(e.name) === norm(n)) || employees.find((e) => norm(e.name).startsWith(norm(n)))
      if (emp) regulars.push(emp.id)
      else errors.push(`Zeile ${line}: Stammkraft „${n}“ nicht gefunden`)
    }
    const every = parseInterval(pick(row, 'every'))
    // „14-tägig gerade“ / „14-tägig ungerade“: in geraden bzw. ungeraden Kalenderwochen (für Einsätze, die sich abwechseln)
    const phase = every === 2 ? weekPhase(pick(row, 'every')) : null
    const firstWeek = phase && anchor ? phaseAnchor(anchor, phase) : anchor
    const months = parseMonthInterval(pick(row, 'every'))
    const recurrence = months
      ? { type: 'monthly', mode: 'nth', nth: 1, weekday: weekdays[0], everyMonths: months, ...(anchor ? { anchor: `${anchor.slice(0, 7)}-01` } : {}) }
      : { type: 'weekly', weekdays, everyWeeks: every, ...(firstWeek && every > 1 ? { anchor: firstWeek } : {}) }
    const category = /sonder|blume|garten/i.test(pick(row, 'category') + pick(row, 'label')) ? 'sonder' : 'reinigung'
    // Welche Angaben stehen wirklich in der Zeile? Beim Aktualisieren einer vorhandenen Leistung zählen nur diese.
    const has = (k) => String(pick(row, k) ?? '').trim() !== ''
    return {
      given: ['staff', 'regulars', 'holiday', 'category'].filter(has),
      object,
      address,
      region: pick(row, 'team'),
      task: {
        label: pick(row, 'label') || 'Unterhaltsreinigung',
        category,
        recurrence,
        start,
        end,
        staff: Math.max(1, parseInt(pick(row, 'staff'), 10) || regulars.length || 1),
        regulars,
        skills: [],
        holidayRule: HOLIDAY[norm(pick(row, 'holiday'))] || DEFAULT_HOLIDAY_RULE,
        ...(travelMinutes(pick(row, 'travel')) !== null ? { travelAfterMin: travelMinutes(pick(row, 'travel')) } : {}),
        ...(pick(row, 'travelNote') ? { travelNote: pick(row, 'travelNote') } : {}),
        // Pause wie die Fahrzeit: „60“, „60 min“, „1 h“, „0,5“ (Stunden) → Minuten, unbezahlt; ohne Angabe gilt die Regel
        ...(travelMinutes(pick(row, 'pause')) > 0 ? { breakMin: Math.min(240, travelMinutes(pick(row, 'pause'))) } : {}),
      },
    }
  })
  return { items: items.filter((t) => t?.object && weekdaysOf(t.task.recurrence) && t.task.start && t.task.end), objects, errors }
}

// ---------------------------------------------------------------- Übernehmen ohne Doppelte

const GENERIC = new Set(['objekt', 'dr', 'fa', 'firma', 'stiegenhaus', 'privathaus', 'buro', 'ordination', 'container', 'tankstelle', 'haus', 'wohnanlage', 'am', 'im', 'zum', 'zur', 'der', 'die', 'das'])

/**
 * Kurzname eines Objekts für den Plan: so viele Wörter vom Namen, bis er aussagt, was es ist, noch frei ist und kein
 * anderes Objekt genauso beginnt („Leikermoser Tankstelle Wals“ und „Leikermoser Tankstelle Anif“ bleiben unterscheidbar).
 * taken: schon vergebene Kurznamen; others: Namen der anderen Objekte (bestehende und mit eingefügte). Höchstens
 * 32 Zeichen, bei Bedarf mit üblichen Abkürzungen; zur Not mit Nummer.
 */
export function uniqueShort(name, taken = [], others = []) {
  const MAX = 32
  const low = (x) => String(x || '').trim().toLowerCase()
  const used = new Set([...taken].map(low).filter(Boolean))
  // Unterstriche wie Leerzeichen („Firma_Strabag_…“); Zusätze nach Komma, Klammer, Schrägstrich oder „ - “ weglassen
  const strict = (x) => String(x || '').replace(/_/g, ' ').replace(/[,;(/].*$/, '').replace(/\s+-\s*.*$/, '').replace(/-\s+.*$/, '').replace(/\s+/g, ' ').trim()
  // Unterscheiden sich zwei Objekte erst im Zusatz („Tankstelle Anif / Büro“ und „… / Shop“), zählt der Zusatz mit
  const loose = (x) => String(x || '').replace(/[_/,;()+]/g, ' ').replace(/\s-\s*|-\s/g, ' ').replace(/\s+/g, ' ').trim()
  const twin = [...others].some((o) => low(loose(o)) !== low(loose(name)) && low(strict(o)) === low(strict(name)))
  const clean = twin ? loose : strict
  const short = (w) => w.replace(/stra(ß|ss)e$/i, 'str.').replace(/^Tankstelle$/i, 'Tankst.').replace(/^Stiegenhaus$/i, 'Stgh.')
  const full = low(clean(name))
  if (!full) return ''
  const rivalNames = [...others].map(clean).filter((o) => o && low(o) !== full)
  const weak = (w) => GENERIC.has(norm(w)) || /^\d+[.)]?$/.test(w) || w.length < 3
  // kürzester Anfang, der etwas aussagt, frei ist und mit dem kein anderes Objekt beginnt
  const attempt = (map) => {
    const words = clean(name).split(' ').filter(Boolean)
    const rivals = rivalNames.map((o) => low(o.split(' ').map(map).join(' ')))
    const shared = (p) => rivals.some((o) => o === p || o.startsWith(`${p} `))
    let last = ''
    let free = ''
    for (let n = 1; n <= words.length; n++) {
      const next = words.slice(0, n).map(map).join(' ')
      if (next.length > MAX && last) break
      last = next.slice(0, MAX).trim()
      if (words.slice(0, n).every(weak) || used.has(low(last))) continue
      free ||= last
      if (!shared(low(last))) return { unique: last, last, free }
    }
    return { unique: '', last, free }
  }
  const plain = attempt((w) => w)
  if (plain.unique) return plain.unique
  // zu lang für eine eindeutige Fassung: mit üblichen Abkürzungen noch einmal („Leikermoser Tankst. Sterneckstr.“)
  const abbr = attempt(short)
  if (abbr.unique) return abbr.unique
  if (!used.has(low(plain.last))) return plain.last // ganzer (gekürzter) Name: so genau wie möglich
  if (plain.free) return plain.free
  if (abbr.last && !used.has(low(abbr.last))) return abbr.last
  for (let i = 2; ; i++) {
    const numbered = `${plain.last.slice(0, MAX - 3).trim()} ${i}`
    if (!used.has(low(numbered))) return numbered
  }
}

/**
 * Eingefügte Leistung auf eine vorhandene übertragen: nur was in der Zeile stand (item.given) – eine Liste ohne
 * Spalte „Stammkraft“ leert die Stammkräfte nicht. Rhythmus, Starttermin und Qualifikationen bleiben immer.
 */
export function mergeTask(existing, item) {
  const given = item.given || []
  const t = item.task
  const out = { ...existing }
  if (given.includes('regulars')) out.regulars = t.regulars
  if (given.includes('staff') || given.includes('regulars')) out.staff = given.includes('staff') ? t.staff : Math.max(existing.staff || 1, t.regulars.length)
  if (given.includes('holiday')) out.holidayRule = t.holidayRule
  if (given.includes('category')) out.category = t.category
  for (const k of ['travelAfterMin', 'travelNote', 'breakMin']) if (t[k] !== undefined) out[k] = t[k]
  return out
}

/** Dieselbe Leistung? Gleiches Objekt, gleiche Bezeichnung, gleiche Zeit und gleicher Rhythmus (ohne Starttermin). */
export function sameTask(a, b) {
  const rhythm = (r = {}) => (r.type === 'monthly' ? `m${r.everyMonths || 1}:${r.mode || ''}:${r.nth || ''}:${r.weekday || ''}:${r.day || ''}` : `w${r.everyWeeks || 1}:${[...(r.weekdays || [])].sort().join('')}`)
  return a.objectId === b.objectId && norm(a.label) === norm(b.label) && a.start === b.start && a.end === b.end && (a.recurrence?.type || 'weekly') === (b.recurrence?.type || 'weekly') && rhythm(a.recurrence) === rhythm(b.recurrence)
}
