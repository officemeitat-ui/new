// Einfache Objektplanung (Planung → Objektplanung): Soll-Stunden je Objekt aus den fixen Einsatzzeiten der Woche, davon
// eingeteilt, was fehlt; dazu je Person Vertrag und Einsätze der Woche. Reine Funktionen ohne Browser
// (test/objektplanung.test.js); Ansicht: ui/views/objektplanung.js, Hinweis in der Wochenübersicht: ui/views/week.js.
//
// instances: Einsätze der Woche (core/plan.js), state: PlanState (assigned(key) → [{ employeeId, locked }]).
// Gezählt werden Netto-Minuten (ohne Pause) × Personen; entfallene Einsätze und an Subunternehmer vergebene zählen nicht.

const counts = (inst) => inst.status !== 'cancelled' && (inst.staff || 0) > 0

/** Je Objekt: { objectId, soll, ist, missing, open: [{ inst, missing }] } in Minuten. */
export function objectHours(instances = [], state) {
  const out = new Map()
  for (const inst of instances) {
    if (!counts(inst)) continue
    const row = out.get(inst.objectId) || { objectId: inst.objectId, soll: 0, ist: 0, missing: 0, open: [] }
    const have = Math.min(inst.staff, state.assigned(inst.key).length)
    row.soll += inst.net * inst.staff
    row.ist += inst.net * have
    if (have < inst.staff) row.open.push({ inst, missing: inst.staff - have })
    out.set(inst.objectId, row)
  }
  for (const row of out.values()) {
    row.missing = row.soll - row.ist
    row.open.sort((a, b) => a.inst.start - b.inst.start)
  }
  return out
}

/** Objekte mit fehlenden Stunden, die meisten zuerst. */
export function missingByObject(instances, state) {
  return [...objectHours(instances, state).values()].filter((r) => r.missing > 0).sort((a, b) => b.missing - a.missing)
}

/** Summe über alle Objekte: { soll, ist, missing, objects } (objects = Anzahl mit fehlenden Stunden). */
export function weekTotals(instances, state) {
  const rows = [...objectHours(instances, state).values()]
  const soll = rows.reduce((s, r) => s + r.soll, 0)
  const ist = rows.reduce((s, r) => s + r.ist, 0)
  return { soll, ist, missing: soll - ist, objects: rows.filter((r) => r.missing > 0).length }
}

/** Einsätze einer Person in der Woche (nach Beginn) und ihre Minuten. */
export function personWeek(instances = [], state, empId) {
  const list = instances.filter((i) => counts(i) && state.assigned(i.key).some((a) => a.employeeId === empId)).sort((a, b) => a.start - b.start)
  return { list, minutes: list.reduce((s, i) => s + i.net, 0) }
}

/** Ist die Person an dem Tag abwesend? Gibt die Abwesenheit zurück (Urlaub, Krankenstand …) oder null. */
export function absenceOn(absences = [], empId, date) {
  return absences.find((a) => a.employeeId === empId && date >= a.from && date <= (a.to || a.from)) || null
}

/**
 * Stammkraft-Plätze einer Leistung für die Auswahllisten: so viele Plätze wie Personen gebraucht werden
 * (mindestens so viele wie schon eingetragen), jeder Platz mit der eingetragenen Person oder ''.
 */
export function regularSlots(task) {
  const regs = task?.regulars || []
  const n = Math.max(task?.staff || 1, regs.length)
  return Array.from({ length: n }, (_, i) => regs[i] || '')
}

/** Neue Stammkräfte nach der Auswahl in Platz i: leer = Platz frei, doppelte Personen fallen weg. */
export function withRegularAt(task, i, empId) {
  const slots = regularSlots(task)
  slots[i] = empId || ''
  return [...new Set(slots.filter(Boolean))]
}
