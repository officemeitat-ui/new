// Tagesband für die Übersicht: wie viele Leute an einem Tag zu welcher Uhrzeit im Einsatz sind,
// je halbe Stunde, dazu wie viele es laut Plan sein sollten. Reinigung passiert an den Rändern
// des Tages (früh vor Büroöffnung, abends nach Schluss): das Band zeigt genau diese Form.
// Rein rechnerisch, ohne Oberfläche (ui/views/home.js zeichnet es).

const toMin = (hhmm = '00:00') => {
  const [h, m] = String(hhmm).split(':').map(Number)
  return (h || 0) * 60 + (m || 0)
}

/**
 * @param {Array} instances Einsätze (core/plan.js buildInstances)
 * @param {{ assigned(key: string): Array<{ employeeId: string }> }} state Einteilungen (PlanState)
 * @param {string} date Tag (JJJJ-MM-TT)
 * @param {{ from?: number, to?: number, step?: number }} [opt] Minuten ab Mitternacht; Nachtdienste über Mitternacht werden am Tagesende abgeschnitten
 * @returns {{ date: string, from: number, to: number, step: number, slots: Array<{ t: number, need: number, have: number }>, einsaetze: number, objekte: number, personen: number, offen: number, spitze: { t: number, have: number } | null }}
 */
export function tagesband(instances, state, date, { from = 4 * 60, to = 24 * 60, step = 30 } = {}) {
  const today = (instances || []).filter((i) => i.date === date && i.status !== 'cancelled' && !i.external && (i.staff || 0) > 0)
  const slots = []
  for (let t = from; t < to; t += step) slots.push({ t, need: 0, have: 0 })
  const people = new Set()
  const objects = new Set()
  let offen = 0
  for (const i of today) {
    const list = state?.assigned?.(i.key) || []
    const have = Math.min(list.length, i.staff)
    for (const a of list) people.add(a.employeeId)
    objects.add(i.objectId)
    offen += Math.max(0, i.staff - have)
    const s = toMin(i.startTime)
    let e = toMin(i.endTime)
    if (e <= s) e = 24 * 60
    for (const slot of slots) {
      // zählt, wenn der Einsatz in die halbe Stunde hineinreicht
      if (s < slot.t + step && e > slot.t) {
        slot.need += i.staff
        slot.have += have
      }
    }
  }
  const top = slots.reduce((best, x) => (x.have > (best?.have || 0) ? x : best), null)
  return { date, from, to, step, slots, einsaetze: today.length, objekte: objects.size, personen: people.size, offen, spitze: top ? { t: top.t, have: top.have } : null }
}

/** „06:30“ aus Minuten ab Mitternacht. */
export const uhrzeit = (min) => `${String(Math.floor(min / 60)).padStart(2, '0')}:${String(min % 60).padStart(2, '0')}`
