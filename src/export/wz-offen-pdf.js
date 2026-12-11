// Offene Wasserzähler-Ablesungen als PDF für die Ableser (core/wz-pruefung.js openReadings): je Ort eine Tabelle mit
// Quartal, Objekt-Nr., Anschrift, Zähler-Nr., Hinweis (Schlüssel o. Ä.), leerem Feld „Stand“ zum Eintragen und dem Stand
// (fehlt / kommt mit Zurückholen / nur Grund).

import { OFFEN_ART } from '../core/wz-pruefung.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

/** jahr, quartale [Q…], orte [{ ort, bereich, rows }], company, brand, logo. */
export function openReadingsDocument({ jahr, quartale = [], orte = [], company = '', brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const total = orte.reduce((a, o) => a + o.rows.length, 0)
  const content = [...header({ title: `Offene Wasserzähler-Ablesungen ${jahr}`, subtitle: `${quartale.join(', ')} · ${total} offen${company ? ` · ${company}` : ''}`, brand, logo, colors })]
  if (!total) content.push({ text: 'Keine offenen Ablesungen.', margin: [0, 10, 0, 0] })
  for (const o of orte) {
    if (!o.rows.length) continue
    content.push({ text: `${o.ort}${o.bereich ? ` (${o.bereich})` : ''} – ${o.rows.length} offen`, style: 'section' })
    content.push({
      table: {
        headerRows: 1,
        dontBreakRows: true,
        widths: [24, 52, '*', 62, 80, 56, 70],
        body: [
          ['Q', 'Objekt-Nr.', 'Anschrift', 'Zähler-Nr.', 'Hinweis', 'Stand', 'offen, weil'].map((t) => ({ text: t, style: 'th' })),
          ...o.rows.map((r) => [r.q, r.stelle.objektNr || '–', r.stelle.anschrift || '–', r.stelle.zaehlerNr || '–', { text: r.stelle.hinweis || '', fontSize: 7.5 }, '', { text: r.art === 'grund' ? r.grund : OFFEN_ART[r.art], fontSize: 7.5 }]),
        ],
      },
      layout: tableLayout(colors),
      fontSize: 8.5,
      margin: [0, 0, 0, 10],
    })
  }
  content.push({ text: '„kommt mit Zurückholen“: Der Stand steht in einer früheren Fassung in SharePoint; in der App unter „Wasserzähler prüfen“ mit „Alles zurückholen“ übernehmen statt neu ablesen. Stände, die nur auf einem Handy liegen und noch nicht hochgeladen sind, kennt diese Liste nicht.', fontSize: 7.5, color: colors.grey, margin: [0, 8, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `Offene Wasserzähler-Ablesungen ${jahr}` })
}

export const openReadingsPdfName = (jahr, quartale = []) => `Wasserzaehler_offen_${jahr}${quartale.length && quartale.length < 4 ? `_${quartale.join('-')}` : ''}.pdf`
