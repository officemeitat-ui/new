// Zertifikat der Schulungsakademie (core/akademie.js → certificateData): A4 quer mit Name, Kurs, Stufe, Datum, Ergebnis,
// gültig bis, erworbener Qualifikation, Nummer und Unterschriftslinie. Mehrere Zertifikate in einem PDF (je Seite eines).

import { formatDate } from '../core/dates.js'
import { inkColors } from './pdf-parts.js'

const date = (d) => (d ? formatDate(d, { weekday: false, year: true }) : '')
const UMLAUT = { ä: 'ae', ö: 'oe', ü: 'ue', Ä: 'Ae', Ö: 'Oe', Ü: 'Ue', ß: 'ss' }
const fileSafe = (s) => String(s || '').replace(/[äöüÄÖÜß]/g, (c) => UMLAUT[c]).replace(/[^A-Za-z0-9-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50)

export function certificateDocument(list = [], { brand = {}, logo = null, signer = '' } = {}) {
  const colors = inkColors(brand)
  const pages = list.map((c, i) => ({
    stack: [
      logo ? (logo.svg ? { svg: logo.svg, width: 150, alignment: 'center' } : { image: logo.image, fit: [170, 70], alignment: 'center' }) : { text: brand.name || c.company || '', fontSize: 18, bold: true, alignment: 'center' },
      { text: 'Zertifikat', fontSize: 40, bold: true, color: colors.ink, alignment: 'center', margin: [0, 24, 0, 6] },
      { text: 'Hiermit wird bestätigt, dass', alignment: 'center', margin: [0, 6, 0, 6] },
      { text: c.name, fontSize: 26, bold: true, alignment: 'center', margin: [0, 2, 0, 10] },
      { text: `den Kurs „${c.course}“ (${c.level}${c.minutes ? `, ${c.minutes} Minuten` : ''}) am ${date(c.date)} erfolgreich abgeschlossen hat${c.score !== null && c.score !== undefined ? ` (${c.score} % der Fragen richtig)` : ''}.`, alignment: 'center', margin: [60, 0, 60, 8] },
      c.skill ? { text: `Damit erworben: Qualifikation „${c.skill}“.`, alignment: 'center', margin: [0, 0, 0, 6] } : '',
      c.until ? { text: `Gültig bis ${date(c.until)}.`, alignment: 'center', margin: [0, 0, 0, 6] } : '',
      { columns: [{ width: '*', text: '' }, { width: 220, stack: [{ text: ' ', margin: [0, 34, 0, 0] }, { canvas: [{ type: 'line', x1: 0, y1: 2, x2: 220, y2: 2, lineWidth: 0.7, lineColor: colors.grey }] }, { text: signer || c.company || brand.name || 'Geschäftsführung', fontSize: 9, color: colors.grey, alignment: 'center' }] }, { width: '*', text: '' }], margin: [0, 10, 0, 0] },
      { text: `Nr. ${c.no} · ${c.category}`, fontSize: 8, color: colors.grey, alignment: 'center', margin: [0, 20, 0, 0] },
    ],
    ...(i < list.length - 1 ? { pageBreak: 'after' } : {}),
  }))
  return { pageSize: 'A4', pageOrientation: 'landscape', pageMargins: [50, 50, 50, 40], info: { title: list.length === 1 ? `Zertifikat ${list[0].name} ${list[0].course}` : 'Zertifikate' }, defaultStyle: { fontSize: 12, color: colors.ink }, content: pages }
}

export const certificatePdfName = (list) => (list.length === 1 ? `Zertifikat_${fileSafe(list[0].name)}_${fileSafe(list[0].course)}.pdf` : `Zertifikate_${list.length}.pdf`)
