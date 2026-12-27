// Werkzeuge des KI-Assistenten für den Dienstplan-Assistenten (core/dienstplan.js): Vorschau für ein bis vier Wochen
// mit Vorgaben und Ziel (nur lesen) und „Dienstplan erstellen“ (schreibt erst nach „Ausführen“ im Chat, Rückgängig wie
// „Woche planen“). Eingeteilt wird immer mit den Regeln der App; die KI liefert nur die Vorgaben. Namen ordnet die App zu
// (eindeutig oder Rückfrage). Rückgaben ohne Löhne und ohne Abwesenheitsgründe.

import { addDays, formatDate, isoWeek, mondayOf, todayISO } from '../core/dates.js'
import { cleanVorgabe, dienstplanErstellen, findeObjekt, findePerson, gruendeText, MAX_WOCHEN, VORGABE_ARTEN, vorgabeText, zeitraum, ZIELE, zusammenfassung } from '../core/dienstplan.js'
import { addLog, app, computeRange, dataStamp, empName, ensureRange, persist, recordUndo, renderNow } from '../ui/context.js'
import { uid } from '../ui/shared.js'
import { registerAgentTool } from './registry.js'
import { ToolError } from './tools.js'

const objName = (id) => app.data.objects.find((o) => o.id === id)?.name || ''
const active = () => app.data.employees.filter((e) => !e.inactive && (!e.exitDate || e.exitDate >= todayISO()))
const h1 = (min) => Math.round((Number(min) || 0) / 6) / 10
// neu zeichnen, wenn die App gezeichnet ist (nicht beim Prüfen ohne Oberfläche)
const redraw = () => typeof document !== 'undefined' && document.getElementById('app') && renderNow()

const INPUT = {
  type: 'object',
  properties: {
    von: { type: 'string', format: 'date', description: 'erster Tag (JJJJ-MM-TT); geplant wird ab dem Montag dieser Woche' },
    wochen: { type: 'integer', minimum: 1, maximum: MAX_WOCHEN, description: `Anzahl Wochen (1–${MAX_WOCHEN}, Vorgabe 1)` },
    ziel: { type: 'string', enum: Object.keys(ZIELE), description: Object.entries(ZIELE).map(([k, z]) => `${k} = ${z.label} (${z.text})`).join('; ') },
    neu_planen: { type: 'boolean', description: 'nicht fixierte Einteilungen im Zeitraum verwerfen und neu planen (Vorgabe: nein, nur Offenes besetzen)' },
    ab_heute: { type: 'boolean', description: 'vergangene Tage der ersten Woche unverändert lassen (Vorgabe: ja)' },
    vorgaben: {
      type: 'array',
      description: 'Vorgaben der Disposition. art: ' + Object.entries(VORGABE_ARTEN).map(([k, a]) => `${k} = ${a.label}`).join('; '),
      items: {
        type: 'object',
        properties: {
          art: { type: 'string', enum: Object.keys(VORGABE_ARTEN) },
          person: { type: 'string' },
          objekt: { type: 'string', description: 'bei nicht_objekt und bevorzugt' },
          von: { type: 'string', format: 'date', description: 'bei frei' },
          bis: { type: 'string', format: 'date', description: 'bei frei' },
          stunden: { type: 'number', description: 'bei max_stunden' },
        },
        required: ['art', 'person'],
      },
    },
  },
  required: ['von'],
}

/** Vorgaben aus dem Werkzeug → saubere Vorgaben; mehrdeutige Namen als Fehler mit Auswahl (die KI fragt nach). */
function vorgabenOf(list = []) {
  const out = []
  for (const raw of list.slice(0, 40)) {
    if (!VORGABE_ARTEN[raw?.art]) throw new ToolError(`Unbekannte Vorgabe „${raw?.art}“.`)
    const p = findePerson(raw.person, active())
    if (!p.emp) throw new ToolError(p.auswahl ? `„${raw.person}“ ist nicht eindeutig: ${p.auswahl.map((e) => e.name).join(', ')}. Bitte genauer angeben.` : `Person „${raw.person}“ nicht gefunden.`)
    const input = { art: raw.art, empId: p.emp.id, from: raw.von || '', to: raw.bis || '', hours: raw.stunden, quelle: 'ki' }
    if (VORGABE_ARTEN[raw.art].objekt) {
      const o = findeObjekt(raw.objekt, app.data.objects)
      if (!o.obj) throw new ToolError(o.auswahl ? `Objekt „${raw.objekt}“ ist nicht eindeutig: ${o.auswahl.map((x) => x.name).join(', ')}.` : `Objekt „${raw.objekt}“ nicht gefunden.`)
      input.objectId = o.obj.id
    }
    const c = cleanVorgabe(input, { employees: app.data.employees, objects: app.data.objects, newId: () => uid('v') })
    if (c.error) throw new ToolError(`${p.emp.name}: ${c.error}`)
    out.push(c.vorgabe)
  }
  return out
}

let last = null

/** Vorschau rechnen (gemerkt für dieselbe Eingabe und denselben Datenstand: Bestätigung und Ausführen rechnen nicht doppelt). */
async function plan(input) {
  if (app.locked) throw new ToolError('Diese Woche ist ohne Verbindung nicht geladen.')
  const z = zeitraum(mondayOf(input.von), input.wochen || 1, { today: todayISO(), abHeute: input.ab_heute !== false })
  const vorgaben = vorgabenOf(input.vorgaben)
  await ensureRange(z.from, z.to)
  const key = JSON.stringify([z, input.ziel || 'ausgewogen', !!input.neu_planen, vorgaben.map((v) => [v.art, v.empId, v.objectId, v.from, v.to, v.hours]), dataStamp()])
  if (last?.key === key) return last
  const r = computeRange(z.from, z.to)
  const res = dienstplanErstellen(r.ctx, r.instances, app.data.assignments, { from: z.from, to: z.to, vorgaben, ziel: ZIELE[input.ziel] ? input.ziel : 'ausgewogen', neuPlanen: !!input.neu_planen, frist: 4000 })
  last = { key, z, vorgaben, res }
  return last
}

function report({ z, vorgaben, res }) {
  const n = res.nachher
  return {
    zeitraum: `${formatDate(z.from, { year: true })} – ${formatDate(z.to, { year: true })} (KW ${isoWeek(z.monday).week}${z.wochen > 1 ? `–${isoWeek(addDays(z.monday, z.wochen * 7 - 1)).week}` : ''})`,
    vorgaben: vorgaben.map((v) => vorgabeText(v, { empName, objName })),
    bewertung: { vorher: res.vorher.punkte, nachher: n.punkte, abzuege: n.abzuege.map((a) => `${a.text} −${a.punkte}`) },
    besetzt: `${n.besetzt} von ${n.plaetze} Plätzen`,
    stammkraefte_quote: n.stamm === null ? null : Math.round(n.stamm * 100),
    ueberstunden_h: h1(n.ueberMin),
    mehrstunden_h: h1(n.mehrMin),
    verstoesse: n.fehler,
    aenderungen: { neu: res.unterschiede.neu, ausgetragen: res.unterschiede.weg, verbessert: res.verbesserungen.length, wegen_vorgaben_freigegeben: res.freigegeben.length },
    offen: n.offen.slice(0, 15).map((o) => ({ wann: `${formatDate(o.inst.date)} ${o.inst.startTime}–${o.inst.endTime}`, objekt: objName(o.inst.objectId), fehlt: o.fehlt, warum: gruendeText(o), tipp: o.tipp })),
    offen_gesamt: n.offen.length,
    konflikte: res.konflikte.slice(0, 10).map((k) => `${empName(k.empId)} ${formatDate(k.inst.date)} ${k.inst.startTime} ${objName(k.inst.objectId)}: ${k.text} (fixiert, bleibt)`),
    personen_mit_ueberstunden: n.personen.filter((p) => p.ueber > 0).map((p) => ({ name: p.name, ueberstunden_h: h1(p.ueber) })),
  }
}

registerAgentTool({
  name: 'dienstplan_vorschau',
  label: 'Dienstplan durchgerechnet',
  modules: ['planung'],
  description:
    'Dienstplan für 1–4 Wochen durchrechnen, ohne etwas zu ändern: Vorgaben der Disposition (z. B. Person an Tagen nicht einteilen, nicht in einem Objekt, höchstens Stunden je Woche) und ein Ziel. Eingeteilt wird mit den Regeln der App (Arbeitszeitgesetz, Abwesenheiten, Einschulung). Liefert Bewertung vorher/nachher, offene Einsätze mit Grund, Überstunden und Änderungen. Zum Übernehmen danach dienstplan_erstellen mit denselben Angaben.',
  input_schema: INPUT,
  async run(input) {
    return report(await plan(input))
  },
})

registerAgentTool({
  name: 'dienstplan_erstellen',
  label: 'Dienstplan',
  modules: ['planung'],
  write: true,
  description: 'Dienstplan für 1–4 Wochen mit Vorgaben und Ziel erstellen und übernehmen (wie der Dienstplan-Assistent in der App; Rückgängig möglich). Die App zeigt vorher selbst die Vorschau zur Bestätigung. Veröffentlichen macht das Büro in der App.',
  input_schema: INPUT,
  async summary(input) {
    const p = await plan(input)
    const r = report(p)
    if (!p.res.unterschiede.neu && !p.res.unterschiede.weg) throw new ToolError(`Keine Änderungen: ${zusammenfassung(p.res)}.`)
    return {
      title: 'Dienstplan übernehmen',
      lines: [r.zeitraum, ...r.vorgaben.map((t) => `Vorgabe: ${t}`), `${r.besetzt}, ${r.offen_gesamt} offen`, `${r.aenderungen.neu} neu eingeteilt${r.aenderungen.ausgetragen ? `, ${r.aenderungen.ausgetragen} ausgetragen` : ''}`, `Bewertung ${r.bewertung.vorher} → ${r.bewertung.nachher}`, ...r.konflikte.slice(0, 3).map((k) => `Konflikt: ${k}`)],
    }
  },
  async run(input) {
    const p = await plan(input)
    const { z, res } = p
    recordUndo('Dienstplan-Assistent (KI)')
    app.data.assignments = res.assignments
    const text = `Dienstplan-Assistent (KI-Assistent, ${ZIELE[input.ziel]?.label || 'Ausgewogen'}): ${zusammenfassung(res)}`
    const published = []
    for (let mon = mondayOf(z.from); mon <= z.to; mon = addDays(mon, 7)) {
      addLog(mon, text)
      if (app.data.published?.[mon]?.status === 'veroeffentlicht') published.push(isoWeek(mon).week)
    }
    last = null
    persist()
    redraw()
    return { erledigt: true, ...report(p), hinweis: published.length ? `KW ${published.join(', ')} war veröffentlicht: im Plan neu veröffentlichen, damit die Mitarbeitenden die Änderung am Handy sehen.` : 'Noch nicht veröffentlicht: Veröffentlichen macht das Büro in der App.' }
  },
})
