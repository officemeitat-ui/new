// Vertragsdokument als PDF (core/vertrag-online.js): eine Fassung des Kundenvertrags mit Vertragsparteien, Leistung und
// Objekten, Entgelt (Positionen der Daueraufträge), Preisklausel (Wertsicherung nach VPI bzw. Lohnkostenklausel), Laufzeit
// und Kündigung, Zahlung, Unterschriften. Am Fuß Fassung und Prüfsumme der Bedingungen. Vorlage ohne Gewähr: vor dem
// ersten Einsatz rechtlich prüfen lassen (docs/RECHTSPRUEFUNG.md, Punkt 62).

import { formatDate } from '../core/dates.js'
import { monthlyOf } from '../core/vertrag-online.js'
import { docShell, header, inkColors, tableLayout } from './pdf-parts.js'

const UMLAUT = { ä: 'ae', ö: 'oe', ü: 'ue', Ä: 'Ae', Ö: 'Oe', Ü: 'Ue', ß: 'ss' }
const fileSafe = (s) => String(s || '').replace(/[äöüÄÖÜß]/g, (c) => UMLAUT[c]).replace(/[^A-Za-z0-9-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50)
const eur = (v) => (Number(v) || 0).toLocaleString('de-AT', { style: 'currency', currency: 'EUR' })
const date = (d) => (d ? formatDate(d, { weekday: false, year: true }) : '')
const INTERVAL = { monat: 'monatlich', quartal: 'vierteljährlich', halbjahr: 'halbjährlich', jahr: 'jährlich' }
const TERM = { monat: 'Monatsende', quartal: 'Quartalsende', jahr: 'Jahresende', vertragsjahr: 'Ende des Vertragsjahres' }
const UNIT = { monat: ['Monat', 'Monaten'], woche: ['Woche', 'Wochen'], tag: ['Tag', 'Tagen'] }

/** Text der Preisklausel je Vertrag (Vorschlag ohne Gewähr). */
export function clauseText(d, { indexName = 'VPI 2020', threshold = 3 } = {}) {
  const vpi = `Das Entgelt ist wertgesichert. Als Maß dient der von Statistik Austria verlautbarte Verbraucherpreisindex (${indexName}) oder ein an seine Stelle tretender Index. Ausgangsbasis ist die für den Monat des Vertragsbeginns verlautbarte Indexzahl. Schwankungen bis einschließlich ${threshold} % bleiben unberücksichtigt; wird dieser Spielraum überschritten, ändert sich das Entgelt im vollen Ausmaß, und die neue Indexzahl ist die Basis für die nächste Anpassung.`
  const kv = `Ändern sich die Löhne laut Kollektivvertrag für Denkmal-, Fassaden- und Gebäudereiniger, ändert sich das Entgelt ab dem Monat der Lohnänderung im Verhältnis des Lohnanteils am Entgelt (${d.kvShare ?? 80} %) zur Lohnänderung.`
  if (d.clause === 'vpi') return vpi
  if (d.clause === 'kv') return kv
  if (d.clause === 'beides') return `${vpi} Alternativ kann die Auftragnehmerin das Entgelt nach der folgenden Lohnkostenklausel anpassen; innerhalb von 12 Monaten wird nur einmal angepasst. ${kv}`
  return 'Das Entgelt ist ein Festpreis ohne Preisklausel.'
}

/** contract, version ({ v, at, hash, data }), customer { name, address }, company { name, address, uid }, paymentDays. */
export function contractDocument({ contract, version, customer = {}, company = {}, paymentDays = 14, indexName = 'VPI 2020', threshold = 3, brand = {}, logo = null, createdAt = new Date() }) {
  const d = version.data
  const colors = inkColors(brand)
  const lines = (t) => String(t || '').split(/\n|,\s*(?=\d{4}\s)/).map((x) => x.trim()).filter(Boolean)
  const sign = (label) => ({ stack: [{ text: ' ', margin: [0, 34, 0, 0] }, { canvas: [{ type: 'line', x1: 0, y1: 2, x2: 220, y2: 2, lineWidth: 0.7, lineColor: colors.grey }] }, { text: label, fontSize: 8, color: colors.grey }] })
  const m = monthlyOf(d)
  let n = 0
  const section = (title) => ({ text: `${++n}. ${title}`, style: 'section' })
  const notice = d.notice?.n ? `${d.notice.n} ${UNIT[d.notice.unit]?.[d.notice.n === 1 ? 0 : 1] || d.notice.unit}` : ''
  const runtime = [
    `Der Vertrag beginnt am ${date(d.start) || '…'}${d.end ? ` und endet am ${date(d.end)}` : ' und wird auf unbestimmte Zeit geschlossen'}.`,
    d.minMonths ? `Die Mindestlaufzeit beträgt ${d.minMonths} Monate.` : '',
    d.renewMonths ? `Er verlängert sich jeweils um ${d.renewMonths} Monate, wenn er nicht fristgerecht gekündigt wird.` : '',
    notice ? `Jede Vertragspartei kann den Vertrag unter Einhaltung einer Frist von ${notice}${d.term ? ` zum ${TERM[d.term] || d.term}` : ''} schriftlich kündigen.` : '',
    'Das Recht zur Kündigung aus wichtigem Grund bleibt unberührt.',
  ].filter(Boolean).join(' ')
  const body = [
    ...header({ title: d.title || 'Reinigungsvertrag', subtitle: `${d.no ? `${d.no} · ` : ''}Fassung ${version.v} vom ${date(String(version.at).slice(0, 10))}`, brand, logo, colors }),
    { columns: [{ stack: [{ text: 'Auftraggeber', fontSize: 8, color: colors.grey }, { text: customer.name || d.customer || '', bold: true }, ...lines(customer.address).map((t) => ({ text: t }))] }, { stack: [{ text: 'Auftragnehmerin', fontSize: 8, color: colors.grey }, { text: company.name || brand.name || '', bold: true }, ...lines(company.address).map((t) => ({ text: t })), company.uid ? { text: `UID ${company.uid}`, fontSize: 8, color: colors.grey } : ''] }], columnGap: 30, margin: [0, 0, 0, 12] },
    section('Leistung'),
    { text: d.scope || 'Die Auftragnehmerin übernimmt die Reinigung laut den folgenden Positionen und dem Leistungsverzeichnis.', margin: [0, 0, 0, 4] },
    d.objects?.length ? { text: [{ text: 'Objekte: ', bold: true }, d.objects.join(', ')], margin: [0, 0, 0, 8] } : '',
    section('Entgelt'),
    d.lines?.length
      ? { table: { headerRows: 1, widths: ['*', 50, 80, 80], body: [['Leistung', 'Menge', 'Preis netto', 'Rhythmus'].map((text) => ({ text, style: 'th' })), ...d.lines.map((l) => [l.text || '', { text: String(l.qty).replace('.', ','), alignment: 'right' }, { text: eur(l.price), alignment: 'right' }, INTERVAL[l.interval] || l.interval])] }, layout: tableLayout(colors), margin: [0, 0, 0, 4] }
      : '',
    { text: `Monatlich ${eur(m.net)} netto${m.vat ? `, ${eur(m.gross)} inklusive Umsatzsteuer` : ''}. Preise zuzüglich der gesetzlichen Umsatzsteuer.`, margin: [0, 0, 0, 8] },
    section('Preisanpassung'),
    { text: clauseText(d, { indexName, threshold }), margin: [0, 0, 0, 8] },
    section('Laufzeit und Kündigung'),
    { text: runtime, margin: [0, 0, 0, 8] },
    section('Zahlung'),
    { text: `Die Rechnungen sind binnen ${paymentDays} Tagen ab Rechnungsdatum ohne Abzug zu bezahlen.`, margin: [0, 0, 0, 8] },
    section('Schlussbestimmungen'),
    { text: 'Änderungen und Ergänzungen bedürfen der Schriftform; das gilt auch für das Abgehen von diesem Formerfordernis. Eine elektronische Unterschrift im Kundenbereich gilt als schriftlich. Es gilt österreichisches Recht.', margin: [0, 0, 0, 12] },
    { columns: [sign(`Auftraggeber: ${customer.name || d.customer || ''}`), sign(`Auftragnehmerin: ${company.name || brand.name || ''}`)], columnGap: 30 },
    { text: `Fassung ${version.v} · Prüfsumme der Bedingungen ${version.hash}`, fontSize: 7, color: colors.grey, margin: [0, 18, 0, 0] },
  ]
  return docShell(body, { brand, colors, createdAt, title: `${d.title || 'Reinigungsvertrag'} ${d.no || ''} Fassung ${version.v}` })
}

export const contractPdfName = (contract, version) => `Vertrag_${fileSafe(contract.no || contract.title) || 'Vertrag'}_Fassung-${version.v}.pdf`
