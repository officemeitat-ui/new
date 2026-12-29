// Notdienstprotokoll als PDF (core/notdienst.js): für den Kunden bzw. die Hausverwaltung – Objekt, Anruf, meldende Person,
// Art, Beschreibung, Ankunft, Ende, Reaktionszeit, Maßnahmen, Fremdfirma, offene Punkte, Einsatzkräfte (nur Anzahl).

import { formatDate } from '../core/dates.js'
import { CATEGORIES, durationText, times } from '../core/notdienst.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

const when = (t) => (t ? `${formatDate(t.slice(0, 10), { weekday: true, year: true })}, ${t.slice(11, 16)} Uhr` : '–')

/** e (Eintrag), object { name, address }, company { name }, people: Anzahl der Einsatzkräfte. */
export function notdienstDocument({ e, object = {}, company = {}, brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const t = times(e)
  const row = (label, value) => [{ text: label, bold: true }, value || '–']
  const caller = [e.caller?.name, e.caller?.role, e.caller?.phone].filter(Boolean).join(', ')
  const content = [
    ...header({ title: 'Notdienstprotokoll', subtitle: `${e.no || ''} · ${when(e.callAt)}`, brand, logo, colors }),
    { table: { widths: [150, '*'], body: [row('Objekt', [object.name, object.address].filter(Boolean).join(', ')), row('Meldung von', caller), row('Art', CATEGORIES[e.category] || ''), row('Gemeldet', e.description)] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] },
    { text: 'Einsatz', style: 'section' },
    { table: { widths: [150, '*'], body: [row('Anruf', when(e.callAt)), row('Vor Ort', when(e.arrivedAt)), row('Erledigt', when(e.doneAt)), row('Reaktionszeit', durationText(t.reaction)), row('Dauer vor Ort', durationText(t.duration)), row('Einsatzkräfte', (e.employeeIds || []).length ? `${e.employeeIds.length} ${e.employeeIds.length === 1 ? 'Person' : 'Personen'} von ${company.name || 'uns'}` : ''), row('Fremdfirma', [e.external?.company, e.external?.note].filter(Boolean).join(': '))] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] },
    { text: 'Maßnahmen', style: 'section' },
    { text: e.measures || '–', margin: [0, 0, 0, 10] },
  ]
  if (e.followUp) content.push({ text: 'Offen / Empfehlung', style: 'section' }, { text: e.followUp, margin: [0, 0, 0, 10] })
  content.push({ text: `Erstellt am ${formatDate(createdAt.toISOString().slice(0, 10), { weekday: false, year: true })}.${e.billable ? ' Der Einsatz wird nach Aufwand verrechnet.' : ''}`, fontSize: 8, color: colors.grey, margin: [0, 10, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `Notdienstprotokoll ${e.no || ''}` })
}

export const notdienstPdfName = (e) => `Notdienstprotokoll_${e.no || 'Notdienst'}_${String(e.callAt || '').slice(0, 10)}.pdf`
