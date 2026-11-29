// Schadensmeldung als PDF (core/schaeden.js): für die Versicherung bzw. den Kunden – Versicherungsnehmer, Polizze, Schadentag,
// Ort (Objekt, Adresse), Hergang, Ursache, geschätzte Höhe, Kosten, beteiligte Personen (nur Anzahl, Namen auf Wunsch),
// Fotos (verkleinert), Kontakt. Ohne Gewähr: Formulare der eigenen Versicherung haben Vorrang.

import { formatDate } from '../core/dates.js'
import { CAUSES, COST_KINDS, totals } from '../core/schaeden.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

const eur = (v) => (Number(v) || 0).toLocaleString('de-AT', { style: 'currency', currency: 'EUR' })
const date = (d) => (d ? formatDate(d, { weekday: false, year: true }) : '–')

/** c (Schadensfall), object { name, address }, company { name, address }, people [Namen] (nur wenn gewünscht), photos [dataUrl]. */
export function damageDocument({ c, object = {}, company = {}, people = [], photos = [], brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const t = totals(c)
  const ins = c.insurance || {}
  const row = (label, value) => [{ text: label, bold: true }, value || '–']
  const content = [
    ...header({ title: 'Schadensmeldung', subtitle: `${c.no || ''} · ${date(c.date)}`, brand, logo, colors }),
    { table: { widths: [170, '*'], body: [row('Versicherungsnehmer', [company.name, company.address].filter(Boolean).join(', ')), row('Versicherer', ins.insurer), row('Polizze', ins.policyNo), row('Schadennummer', ins.claimNo), row('Gemeldet am', ins.reportedAt ? date(ins.reportedAt) : '')] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] },
    { text: 'Schaden', style: 'section' },
    { table: { widths: [170, '*'], body: [row('Tag des Schadens', date(c.date)), row('Ort', [object.name, object.address].filter(Boolean).join(', ')), row('Beschädigt', c.title), row('Ursache', CAUSES[c.cause] || ''), row('Hergang', c.description), row('Geschätzte Höhe', t.estimate ? eur(t.estimate) : ''), row('Beteiligte Personen', people.length ? people.join(', ') : (c.employeeIds || []).length ? `${c.employeeIds.length} Mitarbeiter:in(nen) der Reinigung` : '')] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] },
  ]
  if ((c.costs || []).length) {
    content.push({ text: 'Kosten', style: 'section' })
    content.push({ table: { headerRows: 1, widths: [70, 90, '*', 80], body: [['Datum', 'Art', 'Text', 'Betrag'].map((x) => ({ text: x, style: 'th' })), ...c.costs.map((x) => [date(x.date), COST_KINDS[x.kind] || '', x.text || '', { text: eur(x.amount), alignment: 'right' }]), ['', '', { text: 'Summe', bold: true }, { text: eur(t.costs), alignment: 'right', bold: true }]] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] })
  }
  if (c.measure) content.push({ text: [{ text: 'Maßnahme gegen Wiederholung: ', bold: true }, c.measure], margin: [0, 0, 0, 10] })
  if (photos.length) {
    content.push({ text: 'Fotos', style: 'section' })
    for (let i = 0; i < photos.length; i += 2) content.push({ columns: photos.slice(i, i + 2).map((url) => ({ image: url, fit: [240, 190] })), columnGap: 12, margin: [0, 0, 0, 8] })
  }
  content.push({ text: `Erstellt am ${date(createdAt.toISOString().slice(0, 10))}. Angaben nach bestem Wissen; Belege und weitere Fotos auf Anfrage.`, fontSize: 8, color: colors.grey, margin: [0, 10, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `Schadensmeldung ${c.no || ''}` })
}

export const damagePdfName = (c) => `Schadensmeldung_${c.no || 'Schaden'}_${c.date}.pdf`
