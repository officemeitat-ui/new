// Subunternehmer (Personal → Subunternehmer, Kürzel sub-): Firmen, die für uns reinigen, mit Nachweisen (Gewerbeberechtigung,
// Haftpflichtversicherung, Unbedenklichkeit Finanzamt und Gesundheitskasse, HFU-Liste, Firmenbuch, Anmeldung des Personals),
// je mit „gültig bis“ bzw. Prüfdatum, Einsatzobjekten mit Leistung und Preis, Sperre und Kosten aus den Eingangsrechnungen
// (Lieferant im Einkauf). Reine Funktionen (test/subunternehmer.test.js); Oberfläche: ui/views/subunternehmer.js.
// Gespeichert in subunternehmer/subunternehmer.json { companies[] } (Nachweise unter subunternehmer/nachweise/).
// Ob die Auftraggeberhaftung (§ 67a ASVG, § 82a EStG) für die jeweilige Leistung gilt, prüft die Lohnverrechnung bzw.
// Steuerberatung (docs/RECHTSPRUEFUNG.md, Punkt 63); die App erinnert nur an die Nachweise.

export const DOC_TYPES = {
  gewerbe: { label: 'Gewerbeberechtigung (GISA-Auszug)', required: true, expires: false },
  haftpflicht: { label: 'Betriebshaftpflichtversicherung', required: true, expires: true },
  finanzamt: { label: 'Unbedenklichkeitsbescheinigung Finanzamt', required: false, expires: true },
  oegk: { label: 'Unbedenklichkeitsbescheinigung Gesundheitskasse', required: false, expires: true },
  hfu: { label: 'HFU-Liste (Abfrage)', required: false, expires: true, months: 1 },
  firmenbuch: { label: 'Firmenbuchauszug', required: false, expires: false },
  personal: { label: 'Anmeldung des eingesetzten Personals', required: false, expires: true },
  sonst: { label: 'Sonstiges (Vertrag, Rahmenvereinbarung)', required: false, expires: false },
}
export const WARN_DAYS = 30

const text = (v) => String(v ?? '').trim()
const isDate = (v) => /^\d{4}-\d{2}-\d{2}$/.test(String(v || ''))
const dayIndex = (iso) => Math.round(Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1, Number(iso.slice(8, 10))) / 864e5)
const addMonths = (iso, n) => {
  const [y, m, d] = iso.split('-').map(Number)
  const t = new Date(Date.UTC(y, m - 1 + n, 1))
  const last = new Date(Date.UTC(t.getUTCFullYear(), t.getUTCMonth() + 1, 0)).getUTCDate()
  return `${t.getUTCFullYear()}-${String(t.getUTCMonth() + 1).padStart(2, '0')}-${String(Math.min(d, last)).padStart(2, '0')}`
}
const uidOk = (u) => !text(u) || /^ATU\d{8}$/i.test(text(u).replace(/\s/g, '')) || /^[A-Z]{2}[0-9A-Z+*.]{2,12}$/i.test(text(u).replace(/\s/g, ''))

/** Firma prüfen: '' oder Hinweis. */
export function companyProblem(c = {}) {
  if (!text(c.name)) return 'Bitte den Namen der Firma angeben.'
  if (!uidOk(c.uid)) return 'Die UID-Nummer hat nicht das übliche Format (z. B. ATU12345678).'
  if (c.contact?.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(text(c.contact.email))) return 'Die E-Mail-Adresse ist ungültig.'
  return ''
}

/** Gültig bis eines Nachweises: eingetragen, sonst aus dem Prüfdatum (HFU-Liste: 1 Monat). */
export function docValidUntil(doc) {
  if (isDate(doc.validUntil)) return doc.validUntil
  const t = DOC_TYPES[doc.type]
  if (t?.months && isDate(doc.checkedAt)) return addMonths(doc.checkedAt, t.months)
  return ''
}

/**
 * Stand der Nachweise: { ok (alle Pflicht-Nachweise da und gültig), missing [Typ], expired [Typ], expiring [{ type, until }] }.
 * Je Typ zählt der jüngste Nachweis.
 */
export function compliance(company = {}, today, warnDays = WARN_DAYS) {
  const latest = new Map()
  for (const d of company.docs || []) {
    const cur = latest.get(d.type)
    if (!cur || String(d.at || '') > String(cur.at || '')) latest.set(d.type, d)
  }
  const missing = []
  const expired = []
  const expiring = []
  for (const [type, t] of Object.entries(DOC_TYPES)) {
    const d = latest.get(type)
    if (!d) {
      if (t.required) missing.push(type)
      continue
    }
    const until = docValidUntil(d)
    if (!until) continue
    const left = dayIndex(until) - dayIndex(today)
    if (left < 0) expired.push(type)
    else if (left <= warnDays) expiring.push({ type, until })
  }
  const requiredExpired = expired.filter((t) => DOC_TYPES[t].required)
  return { ok: !missing.length && !requiredExpired.length, missing, expired, expiring }
}

/** Einsetzbar? aktiv und Pflicht-Nachweise gültig; Grund, wenn nicht. */
export function usable(company, today) {
  if (company.status === 'gesperrt') return { ok: false, reason: `gesperrt${company.blockReason ? `: ${company.blockReason}` : ''}` }
  const c = compliance(company, today)
  if (c.missing.length) return { ok: false, reason: `fehlt: ${c.missing.map((t) => DOC_TYPES[t].label).join(', ')}` }
  const req = c.expired.filter((t) => DOC_TYPES[t].required)
  if (req.length) return { ok: false, reason: `abgelaufen: ${req.map((t) => DOC_TYPES[t].label).join(', ')}` }
  return { ok: true, reason: '' }
}

/** Einsätze, die heute laufen: [{ company, assignment }]. */
export function activeAssignments(companies = [], today) {
  return companies.flatMap((c) => (c.assignments || []).filter((a) => (!a.from || a.from <= today) && (!a.to || a.to >= today)).map((a) => ({ company: c, assignment: a })))
}

/** Hinweise für „Zu erledigen“: Nachweis läuft ab bzw. ist abgelaufen, während die Firma eingesetzt ist. */
export function alerts(companies = [], today) {
  const out = []
  for (const c of companies) {
    if (c.status === 'gesperrt') continue
    const active = (c.assignments || []).some((a) => (!a.from || a.from <= today) && (!a.to || a.to >= today))
    const st = compliance(c, today)
    for (const t of st.expired) out.push({ id: `sub:${c.id}:${t}:abgelaufen`, companyId: c.id, level: active && DOC_TYPES[t].required ? 'rot' : 'gelb', text: `${c.name}: ${DOC_TYPES[t].label} abgelaufen${active ? ' – Firma ist eingesetzt' : ''}` })
    for (const e of st.expiring) out.push({ id: `sub:${c.id}:${e.type}:${e.until}`, companyId: c.id, level: 'gelb', text: `${c.name}: ${DOC_TYPES[e.type].label} gültig bis ${e.until.split('-').reverse().join('.')}` })
    if (active) for (const t of st.missing) out.push({ id: `sub:${c.id}:${t}:fehlt`, companyId: c.id, level: 'rot', text: `${c.name}: ${DOC_TYPES[t].label} fehlt – Firma ist eingesetzt` })
  }
  return out.sort((a, b) => (a.level === b.level ? a.text.localeCompare(b.text, 'de') : a.level === 'rot' ? -1 : 1))
}

/** Kosten aus den Eingangsrechnungen (Lieferant im Einkauf) je Jahr: { year: brutto }. */
export function costsByYear(company, invoices = []) {
  if (!company.supplierId) return {}
  const out = {}
  for (const inv of invoices) {
    if (inv.supplierId !== company.supplierId || inv.cancelled) continue
    const y = String(inv.date || '').slice(0, 4)
    if (!y) continue
    const gross = (inv.groups || []).reduce((s, g) => s + (Number(g.net) || 0) + (Number(g.vat) || 0), 0)
    out[y] = Math.round(((out[y] || 0) + gross) * 100) / 100
  }
  return out
}

// ---------------------------------------------------------------- in der Planung (Einsätze mit Leistungen der Planung)

/**
 * Leistungen der Planung, die eine Firma übernimmt: aus den Einsätzen mit taskIds, nur nicht gesperrte Firmen (eine
 * gesperrte Firma gibt die Einsätze an die eigene Planung zurück: sie erscheinen wieder als offen).
 * Liefert [{ taskId, companyId, name, from, to }].
 */
export function plannedExternals(companies = []) {
  return companies
    .filter((c) => c && c.status !== 'gesperrt')
    .flatMap((c) => (c.assignments || []).flatMap((a) => (Array.isArray(a.taskIds) ? a.taskIds : []).map((taskId) => ({ taskId, companyId: c.id, name: c.name || '', from: a.from || '', to: a.to || '' }))))
}

/** Übernimmt eine Firma diese Leistung an diesem Tag? Eintrag aus plannedExternals oder null. */
export const externalOn = (externals = [], taskId, date) => externals.find((x) => x.taskId === taskId && (!x.from || x.from <= date) && (!x.to || x.to >= date)) || null
