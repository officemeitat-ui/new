// Leistungsarten der Liegenschaftsbetreuung: Innenreinigung und Fensterreinigung, Grünflächen (Rasenschnitt,
// Heckenschnitt, Unkrautentfernung) und Außenanlagen. Jede Leistung
// (task) kann eine Art haben (task.service); daraus ergibt sich der Bereich (innen | gruen | aussen). Außenanlagen:
// Reinigung, Kanal, Rigolen, Regenrinnen, Mülltonnen und Müllraum. Saison: im
// Rhythmus months [4 … 10] – außerhalb fällt die Leistung weg (core/recurrence.js). Vorlagen legen typische Leistungen
// mit einem Klick an (Rhythmus, Saison, Dauer). Reine Funktionen (test/leistungsarten.test.js); Seiten:
// ui/views/aussen.js.

export const SERVICE_AREAS = { innen: 'Innenreinigung', gruen: 'Grünflächenbetreuung', aussen: 'Außenanlagenbetreuung' }

export const SERVICES = {
  innen: { label: 'Innenreinigung', area: 'innen' },
  fenster: { label: 'Fensterreinigung', area: 'innen' },
  rasen: { label: 'Rasenschnitt', area: 'gruen' },
  hecke: { label: 'Heckenschnitt', area: 'gruen' },
  unkraut: { label: 'Unkrautentfernung', area: 'gruen' },
  aussenreinigung: { label: 'Reinigung (Wege, Plätze, Zufahrt)', area: 'aussen' },
  kanal: { label: 'Kanal, Schächte', area: 'aussen' },
  rigolen: { label: 'Rigolen', area: 'aussen' },
  regenrinnen: { label: 'Regenrinnen', area: 'aussen' },
  muellraum: { label: 'Mülltonnen, Müllraum', area: 'aussen' },
}

export const MONTHS_SHORT = ['Jän', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez']
const SEASON_GREEN = [4, 5, 6, 7, 8, 9, 10]

/** Vorlagen je Art: was beim Anlegen vorausgefüllt wird (Rhythmus, Saison, Uhrzeit, Dauer). */
export const TEMPLATES = {
  innen: { label: 'Stiegenhausreinigung', recurrence: { type: 'weekly', weekdays: [2], everyWeeks: 1 }, start: '08:00', minutes: 90 },
  fenster: { label: 'Fensterreinigung Stiegenhaus', recurrence: { type: 'monthly', mode: 'nth', nth: 1, weekday: 3, everyMonths: 3 }, start: '08:00', minutes: 180 },
  rasen: { label: 'Rasenschnitt', recurrence: { type: 'weekly', weekdays: [3], everyWeeks: 2, months: SEASON_GREEN }, start: '08:00', minutes: 90 },
  hecke: { label: 'Heckenschnitt', recurrence: { type: 'monthly', mode: 'nth', nth: 2, weekday: 2, everyMonths: 1, months: [6, 9] }, start: '08:00', minutes: 180 },
  unkraut: { label: 'Unkrautentfernung', recurrence: { type: 'monthly', mode: 'nth', nth: 1, weekday: 4, everyMonths: 1, months: [4, 5, 6, 7, 8, 9] }, start: '08:00', minutes: 60 },
  aussenreinigung: { label: 'Außenanlage reinigen (Wege, Plätze, Zufahrt)', recurrence: { type: 'weekly', weekdays: [1], everyWeeks: 1 }, start: '07:00', minutes: 45 },
  kanal: { label: 'Kanal und Schächte kontrollieren, reinigen', recurrence: { type: 'monthly', mode: 'nth', nth: 1, weekday: 2, everyMonths: 1, months: [4, 10] }, start: '08:00', minutes: 60 },
  rigolen: { label: 'Rigolen reinigen', recurrence: { type: 'monthly', mode: 'nth', nth: 2, weekday: 2, everyMonths: 1, months: [4, 10] }, start: '08:00', minutes: 60 },
  regenrinnen: { label: 'Regenrinnen reinigen', recurrence: { type: 'monthly', mode: 'nth', nth: 3, weekday: 2, everyMonths: 1, months: [4, 11] }, start: '08:00', minutes: 120 },
  muellraum: { label: 'Mülltonnen und Müllraum reinigen', recurrence: { type: 'weekly', weekdays: [5], everyWeeks: 2 }, start: '07:00', minutes: 30 },
}

/** Art einer Leistung ('' = keine, d. h. Reinigung wie bisher). */
export const serviceOf = (task) => (SERVICES[task?.service] ? task.service : '')
/** Bereich einer Leistung: innen | gruen | aussen (ohne Art: innen). */
export const areaOfTask = (task) => SERVICES[serviceOf(task)]?.area || 'innen'
/** Arten eines Bereichs: [[id, label]]. */
export const servicesIn = (area) => Object.entries(SERVICES).filter(([, s]) => s.area === area).map(([id, s]) => [id, s.label])

const pad = (n) => String(n).padStart(2, '0')
const addMinutes = (hhmm, min) => {
  const [h, m] = hhmm.split(':').map(Number)
  const t = (h * 60 + m + min) % 1440
  return `${pad(Math.floor(t / 60))}:${pad(t % 60)}`
}

/**
 * Neue Leistung aus der Vorlage einer Art: { label, service, category, recurrence (mit anchor), start, end, staff,
 * regulars }. anchor: erster Tag (Montag der Woche), regulars: feste Person (optional).
 */
export function fromTemplate(service, { objectId, anchor, regulars = [] } = {}) {
  const t = TEMPLATES[service] || TEMPLATES.aussenreinigung
  const recurrence = { ...structuredClone(t.recurrence), anchor }
  if (recurrence.type === 'monthly') recurrence.anchor = `${String(anchor).slice(0, 7)}-01`
  return { objectId, label: t.label, service, category: 'reinigung', recurrence, start: t.start, end: addMinutes(t.start, t.minutes), staff: 1, regulars, skills: [], holidayRule: 'entfaellt', ...(SERVICES[service]?.area !== 'innen' ? { outdoor: true } : {}) }
}

/** Saison als Text: „Apr–Okt“, „Jun, Sep“ oder '' (ganzjährig). */
export function seasonText(months) {
  const list = [...new Set((months || []).map(Number).filter((m) => m >= 1 && m <= 12))].sort((a, b) => a - b)
  if (!list.length || list.length === 12) return ''
  const runs = []
  for (const m of list) {
    const last = runs.at(-1)
    if (last && m === last[1] + 1) last[1] = m
    else runs.push([m, m])
  }
  return runs.map(([a, b]) => (b - a >= 2 ? `${MONTHS_SHORT[a - 1]}–${MONTHS_SHORT[b - 1]}` : a === b ? MONTHS_SHORT[a - 1] : `${MONTHS_SHORT[a - 1]}, ${MONTHS_SHORT[b - 1]}`)).join(', ')
}

/** Leistungen eines Objekts in einem Bereich, optional nur eine Art. */
export const tasksIn = (tasks = [], objectId, area, service = '') => tasks.filter((t) => t.objectId === objectId && !t.archived && areaOfTask(t) === area && (!service || serviceOf(t) === service))
