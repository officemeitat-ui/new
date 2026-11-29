// Schadensfälle (Objektservice → Schadensfälle, Kürzel sch-): Schaden beim Kunden erfassen (Objekt, Tag, Hergang, Ursache,
// beteiligte Personen, Fotos), Versicherungsfall (Versicherer, Polizze, Schadennummer, gemeldet am, Selbstbehalt,
// Zahlung), Kosten (Reparatur, Ersatz, Gutachten), Stand vom Melden bis zum Abschluss, Schadensmeldung als PDF und
// Auswertung je Jahr und Ursache. Reine Funktionen (test/schaeden.test.js); Oberfläche: ui/views/schaeden.js, PDF:
// export/schaden-pdf.js. Gespeichert in schaeden/schaeden.json { cases[], settings { insurer } } (Dateien unter
// schaeden/dateien/<Jahr>/).
//
// case: { id, no, objectId, complaintId?, date, title, description, cause, employeeIds[], estimate, photos[], docs[],
//         status, insurance { insurer, policyNo, claimNo, reportedAt, deductible, paid, paidAt } | null, costs [{ id, kind,
//         text, amount, date }], customerInformedAt, measure, createdAt/By, updatedAt/By, history [{ at, by, text }] }

export const CAUSES = {
  reinigungsmittel: 'Reinigungsmittel (Verfärbung, Ätzung)',
  geraet: 'Gerät oder Maschine',
  missgeschick: 'Missgeschick (umgestoßen, fallen gelassen)',
  wasser: 'Wasserschaden',
  glas: 'Glasbruch',
  schluessel: 'Schlüssel verloren',
  diebstahl: 'Diebstahl bzw. Verlust',
  sonst: 'Sonstiges',
}
export const STATUS = {
  gemeldet: 'gemeldet',
  pruefung: 'in Prüfung',
  versicherung: 'bei der Versicherung',
  reguliert: 'reguliert',
  abgelehnt: 'abgelehnt',
  abgeschlossen: 'abgeschlossen',
}
export const COST_KINDS = { reparatur: 'Reparatur', ersatz: 'Ersatz bzw. Neukauf', gutachten: 'Gutachten', sonst: 'Sonstiges' }
/** Erinnerung: so viele Tage nach dem Schadenstag ohne Meldung an die Versicherung (Obliegenheit: unverzüglich melden). */
export const REPORT_DAYS = 3

const text = (v) => String(v ?? '').trim()
const r2 = (n) => Math.round((Number(n) || 0) * 100) / 100
const num = (v) => {
  const n = Number(String(v ?? '').replace(/\s/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.'))
  return Number.isFinite(n) ? n : 0
}
const isDate = (v) => /^\d{4}-\d{2}-\d{2}$/.test(String(v || ''))
const dayIndex = (iso) => Math.round(Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1, Number(iso.slice(8, 10))) / 864e5)
export const amountOf = num

/** Nächste Nummer SCH-JJJJ-NNN. */
export function nextNo(cases = [], year) {
  const nums = cases.map((c) => (String(c.no || '').match(new RegExp(`^SCH-${year}-(\\d+)$`)) || [])[1]).filter(Boolean).map(Number)
  return `SCH-${year}-${String((nums.length ? Math.max(...nums) : 0) + 1).padStart(3, '0')}`
}

/** Schadensfall prüfen: '' oder Hinweis. */
export function caseProblem(c = {}, today = '') {
  if (!text(c.title)) return 'Bitte kurz beschreiben, was beschädigt wurde.'
  if (!isDate(c.date)) return 'Bitte den Tag des Schadens angeben.'
  if (today && c.date > today) return 'Der Tag des Schadens liegt in der Zukunft.'
  if (!CAUSES[c.cause]) return 'Bitte die Ursache wählen.'
  if (c.estimate !== undefined && c.estimate !== '' && num(c.estimate) < 0) return 'Die geschätzte Schadenshöhe kann nicht negativ sein.'
  return ''
}

/** Summen: Kosten, Zahlung der Versicherung, Selbstbehalt, eigener Anteil (Kosten − Zahlung). */
export function totals(c = {}) {
  const costs = r2((c.costs || []).reduce((s, x) => s + num(x.amount), 0))
  const paid = r2(num(c.insurance?.paid))
  const deductible = r2(num(c.insurance?.deductible))
  return { costs, paid, deductible, own: r2(Math.max(0, costs - paid)), estimate: r2(num(c.estimate)) }
}

/** Lohnt eine Meldung an die Versicherung? (geschätzte Höhe bzw. Kosten über dem Selbstbehalt) */
export function worthClaim(c = {}, settings = {}) {
  const t = totals(c)
  const ded = num(c.insurance?.deductible ?? settings.insurer?.deductible)
  return Math.max(t.estimate, t.costs) > ded
}

/** Was jetzt zu tun ist: [{ kind, text, level }] – Meldung an die Versicherung offen, Kunde nicht informiert, lange offen. */
export function nextSteps(c = {}, { today, settings = {} } = {}) {
  const out = []
  if (['abgeschlossen', 'abgelehnt'].includes(c.status)) return out
  const age = isDate(c.date) ? dayIndex(today) - dayIndex(c.date) : 0
  if (!c.insurance?.reportedAt && worthClaim(c, settings) && age >= REPORT_DAYS) out.push({ kind: 'melden', level: 'rot', text: `Seit ${age} Tagen nicht an die Versicherung gemeldet (Schaden über dem Selbstbehalt).` })
  if (!c.customerInformedAt) out.push({ kind: 'kunde', level: 'gelb', text: 'Kunde noch nicht schriftlich informiert.' })
  if (c.status === 'versicherung' && c.insurance?.reportedAt && dayIndex(today) - dayIndex(c.insurance.reportedAt) > 30 && !num(c.insurance?.paid)) out.push({ kind: 'nachfragen', level: 'gelb', text: 'Seit über 30 Tagen bei der Versicherung ohne Zahlung: nachfragen.' })
  if (c.status === 'reguliert' && !c.measure) out.push({ kind: 'massnahme', level: 'gelb', text: 'Maßnahme gegen Wiederholung eintragen (Einschulung, Gerät prüfen).' })
  return out
}

/** Stand aus den Angaben vorschlagen (wenn nicht ausdrücklich gesetzt). */
export function suggestStatus(c = {}) {
  if (['abgeschlossen', 'abgelehnt'].includes(c.status)) return c.status
  if (num(c.insurance?.paid) > 0) return 'reguliert'
  if (c.insurance?.reportedAt) return 'versicherung'
  return c.status || 'gemeldet'
}

/** Auswertung eines Jahres: Anzahl, Kosten, Zahlung, eigener Anteil, je Ursache, offene Fälle. */
export function yearStats(cases = [], year) {
  const list = cases.filter((c) => String(c.date || '').startsWith(String(year)))
  const sum = (f) => r2(list.reduce((s, c) => s + f(totals(c)), 0))
  const byCause = Object.entries(CAUSES)
    .map(([id, label]) => {
      const l = list.filter((c) => c.cause === id)
      return { id, label, count: l.length, own: r2(l.reduce((s, c) => s + totals(c).own, 0)) }
    })
    .filter((x) => x.count)
    .sort((a, b) => b.own - a.own || b.count - a.count)
  return { count: list.length, open: list.filter((c) => !['abgeschlossen', 'abgelehnt'].includes(c.status)).length, costs: sum((t) => t.costs), paid: sum((t) => t.paid), own: sum((t) => t.own), byCause }
}

/** Eintrag im Verlauf. */
export const withHistory = (c, text, { at = new Date().toISOString(), by = '' } = {}) => ({ ...c, history: [...(c.history || []), { at, by, text }] })

/** Filter der Liste: { status: 'offen' | 'alle' | Stand, objectId, year }; neueste zuerst. */
export function filterCases(cases = [], { status = 'offen', objectId = '', year = '' } = {}) {
  return cases
    .filter((c) => (status === 'alle' ? true : status === 'offen' ? !['abgeschlossen', 'abgelehnt'].includes(c.status) : c.status === status) && (!objectId || c.objectId === objectId) && (!year || String(c.date).startsWith(String(year))))
    .sort((a, b) => String(b.date).localeCompare(String(a.date)) || String(b.no).localeCompare(String(a.no)))
}
