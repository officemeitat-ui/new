// Nachhaltigkeitsbericht als PDF (core/nachhaltigkeit.js): Jahr mit Vorjahr – Reinigungsmittel (Liter, Umweltzeichen,
// Gefahrenkennzeichnung, je Objekt), Fahrten (km, CO₂ je Fahrzeug), Betrieb (Wasser, Strom, Heizung, Abfall), CO₂ gesamt.

import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

const n = (v, d = 0) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('de-AT', { maximumFractionDigits: d, minimumFractionDigits: 0 }))
const delta = (v) => (v === null || v === undefined ? '' : `${v > 0 ? '+' : ''}${v} %`)

/** year, prev (Vorjahr, gleiche Form), data { chem, fleet, site, co2Kg, co2PerEmployee }, objectName(id), company. */
export function sustainabilityDocument({ year, data, prev = null, objectName = (id) => id, company = '', brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const pct = (a, b) => (b > 0 ? Math.round(((a - b) / b) * 100) : null)
  const row = (label, now, before, unit, d = 0) => [{ text: label, bold: true }, { text: `${n(now, d)} ${unit}`, alignment: 'right' }, { text: before === null || before === undefined ? '–' : `${n(before, d)} ${unit}`, alignment: 'right' }, { text: delta(pct(now, before)), alignment: 'right' }]
  const p = prev || {}
  const content = [
    ...header({ title: `Nachhaltigkeitsbericht ${year}`, subtitle: company || brand.name || '', brand, logo, colors }),
    { text: 'Überblick', style: 'section' },
    { table: { headerRows: 1, widths: ['*', 90, 90, 60], body: [['', `${year}`, `${year - 1}`, 'Veränderung'].map((t) => ({ text: t, style: 'th' })), row('CO₂ gesamt', data.co2Kg / 1000, p.co2Kg !== undefined ? p.co2Kg / 1000 : null, 't', 1), row('Reinigungsmittel', data.chem?.liters, p.chem?.liters, 'l bzw. kg', 0), row('Anteil mit Gefahrenkennzeichnung', data.chem?.hazardShare, p.chem?.hazardShare, '%'), row('Anteil mit Umweltzeichen', data.chem?.ecoShare, p.chem?.ecoShare, '%'), row('Gefahrene km', data.fleet?.km, p.fleet?.km, 'km'), row('Wasser (Betrieb)', data.site?.water, p.site?.water, 'm³'), row('Strom (Betrieb)', data.site?.power, p.site?.power, 'kWh'), row('Heizung (Betrieb)', data.site?.heat, p.site?.heat, 'kWh'), row('Abfall (Betrieb)', data.site?.waste, p.site?.waste, 'kg')] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] },
  ]
  if (data.chem?.byObject?.length) {
    content.push({ text: 'Reinigungsmittel je Objekt', style: 'section' })
    content.push({ table: { headerRows: 1, widths: ['*', 90], body: [['Objekt', 'l bzw. kg'].map((t) => ({ text: t, style: 'th' })), ...data.chem.byObject.slice(0, 25).map((o) => [objectName(o.objectId), { text: n(o.liters, 1), alignment: 'right' }])] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] })
  }
  if (data.fleet?.rows?.length) {
    content.push({ text: 'Fahrzeuge', style: 'section' })
    content.push({ table: { headerRows: 1, widths: ['*', 60, 70, 70], body: [['Fahrzeug', 'Antrieb', 'km', 'CO₂ (kg)'].map((t) => ({ text: t, style: 'th' })), ...data.fleet.rows.map((r) => [r.label, r.fuel, { text: n(r.km), alignment: 'right' }, { text: n(r.co2Kg), alignment: 'right' }])] }, layout: tableLayout(colors), margin: [0, 0, 0, 10] })
  }
  content.push({ text: 'Berechnung: Reinigungsmittel aus den Ausgaben von Material & Lager (Liter bzw. kg laut Einheit oder Gebinde); CO₂ der Fahrzeuge aus km bzw. Litern mit Durchschnittsfaktoren je Antrieb, Strom und Heizung mit Faktoren für Österreich. Werte des Betriebs (Wasser, Strom, Heizung, Abfall) laut eigener Eingabe. Schätzung ohne Gewähr, keine Zertifizierung.', fontSize: 7.5, color: colors.grey, margin: [0, 8, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `Nachhaltigkeitsbericht ${year}` })
}

export const sustainabilityPdfName = (year) => `Nachhaltigkeitsbericht_${year}.pdf`
