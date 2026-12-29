// Objekt-Stammdatenblatt als PDF (core/stammblatt.js): Objekt, Ansprechpartner, Auftraggeber, Flächen, Zeiten vor Ort,
// Hinweise; dazu die bediente Leistung je Bereich und die technischen Anlagen (nur wo und Firma, ohne Bedienung).

import { formatDate } from '../core/dates.js'
import { sheetRows } from '../core/stammblatt.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

/** object { name, address, sheet }, contacts [{ name, role, phone, email }], areas: Bereich-Bezeichnungen, tech [{ name, place, company, phone }] */
export function stammblattDocument({ object = {}, contacts = [], areas = [], tech = [], brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const row = (label, value) => [{ text: label, bold: true }, value || '–']
  const content = [...header({ title: 'Objekt-Stammdatenblatt', subtitle: [object.name, object.address].filter(Boolean).join(', '), brand, logo, colors })]
  if (areas.length) content.push({ text: `Leistungen: ${areas.join(', ')}`, margin: [0, 0, 0, 8] })
  content.push({ text: 'Ansprechpartner', style: 'section' })
  content.push(
    contacts.length
      ? { table: { widths: ['*', 110, 100, 140], body: [['Name', 'Funktion', 'Telefon', 'E-Mail'].map((t) => ({ text: t, bold: true })), ...contacts.map((c) => [c.name || '', c.role || '', c.phone || '', c.email || ''])] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] }
      : { text: '–', margin: [0, 0, 0, 10] },
  )
  for (const g of sheetRows(object.sheet || {})) {
    content.push({ text: g.group, style: 'section' })
    content.push({ table: { widths: [170, '*'], body: g.rows.map(([l, v]) => row(l, v)) }, layout: tableLayout(colors), margin: [0, 0, 0, 10] })
  }
  if (tech.length) {
    content.push({ text: 'Technische Anlagen', style: 'section' })
    content.push({ table: { widths: [140, '*', 150], body: [['Anlage', 'Wo', 'Firma'].map((t) => ({ text: t, bold: true })), ...tech.map((t) => [t.name, t.place || '', [t.company, t.phone].filter(Boolean).join(', ')])] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] })
  }
  const upd = object.sheet?.updatedAt ? ` Zuletzt geändert am ${formatDate(object.sheet.updatedAt.slice(0, 10), { weekday: false, year: true })}.` : ''
  content.push({ text: `Erstellt am ${formatDate(createdAt.toISOString().slice(0, 10), { weekday: false, year: true })}.${upd}`, fontSize: 8, color: colors.grey, margin: [0, 6, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `Stammdatenblatt ${object.name || ''}` })
}

export const stammblattPdfName = (object = {}) => `Stammdatenblatt_${String(object.name || 'Objekt').replace(/[^\wäöüÄÖÜß-]+/g, '_')}.pdf`
