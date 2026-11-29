// Ausgefülltes Formular als PDF (core/formulare.js): Kopf mit Art, Objekt und Datum, je Feld Bezeichnung und Wert, Fotos
// (verkleinert, als data:-URL übergeben), Unterschriften (SVG), Ergebnis und Mängel.

import { formatDate } from '../core/dates.js'
import { defects, KINDS, valueText } from '../core/formulare.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

const UMLAUT = { ä: 'ae', ö: 'oe', ü: 'ue', Ä: 'Ae', Ö: 'Oe', Ü: 'Ue', ß: 'ss' }
const fileSafe = (s) => String(s || '').replace(/[äöüÄÖÜß]/g, (c) => UMLAUT[c]).replace(/[^A-Za-z0-9-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50)

/** entry, objectName, photos { feldId: [dataUrl] }, brand, logo. */
export function formDocument({ entry, objectName = '', photos = {}, brand = {}, logo = null, createdAt = new Date() }) {
  const colors = inkColors(brand)
  const rows = []
  const content = [...header({ title: entry.name, subtitle: `${KINDS[entry.kind] || 'Formular'} · ${objectName ? `${objectName} · ` : ''}${formatDate(entry.date, { year: true })}`, brand, logo, colors })]
  const flush = () => {
    if (!rows.length) return
    content.push({ table: { headerRows: 0, widths: [180, '*'], body: rows.splice(0) }, layout: tableLayout(colors), margin: [0, 0, 0, 8] })
  }
  for (const f of entry.fields || []) {
    if (f.type === 'abschnitt') {
      flush()
      content.push({ text: f.label, style: 'section' })
      continue
    }
    if (f.type === 'foto') {
      const list = photos[f.id] || []
      rows.push([{ text: f.label, bold: true }, list.length ? `${list.length} ${list.length === 1 ? 'Foto' : 'Fotos'} (siehe unten)` : '–'])
      continue
    }
    if (f.type === 'unterschrift') {
      const s = entry.signatures?.[f.id]
      rows.push([{ text: f.label, bold: true }, s?.svg ? { stack: [{ svg: s.svg, width: 180 }, s.name ? { text: s.name, fontSize: 8 } : ''] } : '–'])
      continue
    }
    rows.push([{ text: f.label, bold: true }, valueText(f, entry.values?.[f.id])])
  }
  flush()
  const d = defects(entry)
  if (entry.score) content.push({ text: `Ergebnis: ${entry.score.ok} von ${entry.score.total} in Ordnung (${entry.score.pct} %)${entry.score.avg ? `, Bewertung im Schnitt ${String(entry.score.avg).replace('.', ',')}` : ''}`, bold: true, margin: [0, 4, 0, 4] })
  if (d.length) content.push({ text: `Mängel: ${d.join(', ')}`, margin: [0, 0, 0, 8] })
  if (entry.note) content.push({ text: entry.note, margin: [0, 0, 0, 8] })
  const all = (entry.fields || []).filter((f) => f.type === 'foto').flatMap((f) => (photos[f.id] || []).map((url) => ({ label: f.label, url })))
  if (all.length) {
    content.push({ text: 'Fotos', style: 'section', pageBreak: all.length > 2 ? 'before' : undefined })
    for (let i = 0; i < all.length; i += 2) content.push({ columns: all.slice(i, i + 2).map((p) => ({ stack: [{ image: p.url, fit: [240, 200] }, { text: p.label, fontSize: 8, color: colors.grey }] })), columnGap: 12, margin: [0, 0, 0, 10] })
  }
  content.push({ text: `${entry.status === 'abgeschlossen' ? `Abgeschlossen${entry.closedBy ? ` von ${entry.closedBy}` : ''}` : 'Entwurf'} · Vorlage Fassung ${entry.version || 1}`, fontSize: 7, color: colors.grey, margin: [0, 12, 0, 0] })
  return docShell(content, { brand, colors, createdAt, title: `${entry.name} ${entry.date}` })
}

export const formPdfName = (entry, objectName = '') => `${fileSafe(entry.name) || 'Formular'}_${fileSafe(objectName) || 'Objekt'}_${entry.date}.pdf`
