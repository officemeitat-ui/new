// Kundenempfehlungen (Vertrieb → Empfehlungen, Kürzel rfl-): Wer hat uns wen empfohlen, was ist daraus geworden (Stand aus dem
// Vertriebsfall), und wann ist die Prämie fällig (z. B. Gutschrift nach drei Monaten Vertragslaufzeit). Reine Funktionen
// (test/empfehlungen.test.js); Oberfläche: ui/views/vertrieb-plus.js. Gespeichert in vertrieb/vertrieb.json → referrals[] und
// settings.referral { kind, amount, minMonths, text }.
//
// referral: { id, date, referrerCustomerId | referrerName, leadName, leadContact, caseId?, status, reward { kind, amount },
//             wonAt?, rewardStatus ('offen' | 'faellig' | 'erledigt'), rewardDoneAt?, rewardDocId?, note, at, by,
//             aus dem Kundenbereich (kunden.php, „Weiterempfehlen“): webId, linkId, referrerPerson, source 'kundenbereich' }

export const STATUS = { neu: 'neu', kontakt: 'in Kontakt', angebot: 'Angebot', gewonnen: 'gewonnen', verloren: 'verloren' }
export const REWARD_KINDS = { gutschrift: 'Gutschrift auf die nächste Rechnung', rabatt: 'Rabatt in %', geschenk: 'Geschenk bzw. Gutschein' }
export const REFERRAL_DEFAULTS = { kind: 'gutschrift', amount: 100, minMonths: 3, text: 'Danke für Ihre Empfehlung! Kommt ein Auftrag zustande, erhalten Sie nach drei Monaten eine Gutschrift.' }

const text = (v) => String(v ?? '').trim()
const isDate = (v) => /^\d{4}-\d{2}-\d{2}$/.test(String(v || ''))
const monthsBetween = (a, b) => {
  const [ya, ma, da] = a.split('-').map(Number)
  const [yb, mb, db] = b.split('-').map(Number)
  return (yb - ya) * 12 + (mb - ma) - (db < da ? 1 : 0)
}

export const referralSettings = (s = {}) => ({ ...REFERRAL_DEFAULTS, ...s, amount: Math.max(0, Number(s.amount ?? REFERRAL_DEFAULTS.amount) || 0), minMonths: Math.max(0, Math.round(Number(s.minMonths ?? REFERRAL_DEFAULTS.minMonths) || 0)) })

/** Empfehlung prüfen: '' oder Hinweis. */
export function referralProblem(r = {}) {
  if (!r.referrerCustomerId && !text(r.referrerName)) return 'Bitte angeben, wer empfohlen hat.'
  if (!text(r.leadName) && !r.caseId) return 'Bitte den empfohlenen Interessenten angeben.'
  if (!isDate(r.date)) return 'Bitte das Datum der Empfehlung angeben.'
  return ''
}

/** Stand aus dem Vertriebsfall (Stufe), sonst der eingetragene. */
export function statusOf(r, caseOf = () => null) {
  const c = r.caseId ? caseOf(r.caseId) : null
  if (!c) return STATUS[r.status] ? r.status : 'neu'
  if (c.stage === 'angenommen') return 'gewonnen'
  if (c.stage === 'abgelehnt') return 'verloren'
  if (c.stage === 'angebot') return 'angebot'
  return c.stage === 'anfrage' ? 'neu' : 'kontakt'
}

/**
 * Prämie: 'keine' (nicht gewonnen), 'wartet' (gewonnen, Mindestlaufzeit läuft), 'faellig', 'erledigt'. wonAt: Tag des
 * Abschlusses (eingetragen oder aus dem Fall), dueAt: ab wann fällig.
 */
export function rewardState(r, { today, settings = {}, caseOf = () => null } = {}) {
  if (r.rewardStatus === 'erledigt') return { state: 'erledigt', dueAt: '' }
  if (statusOf(r, caseOf) !== 'gewonnen') return { state: 'keine', dueAt: '' }
  const c = r.caseId ? caseOf(r.caseId) : null
  const wonAt = r.wonAt || (c?.closedAt ? String(c.closedAt).slice(0, 10) : '') || (c?.stageAt ? String(c.stageAt).slice(0, 10) : '')
  const s = referralSettings(settings)
  if (!isDate(wonAt)) return { state: 'faellig', dueAt: today }
  const [y, m, d] = wonAt.split('-').map(Number)
  const due = new Date(Date.UTC(y, m - 1 + s.minMonths, d)).toISOString().slice(0, 10)
  return { state: monthsBetween(wonAt, today) >= s.minMonths ? 'faellig' : 'wartet', dueAt: due }
}

/** Auswertung: Empfehlungen, gewonnen, Quote, je empfehlendem Kunden (Anzahl, gewonnen), Prämien fällig. */
export function referralStats(list = [], { today, settings = {}, caseOf = () => null, nameOf = (r) => r.referrerName || '' } = {}) {
  const won = list.filter((r) => statusOf(r, caseOf) === 'gewonnen')
  const closed = list.filter((r) => ['gewonnen', 'verloren'].includes(statusOf(r, caseOf)))
  const by = new Map()
  for (const r of list) {
    const k = r.referrerCustomerId || `n:${text(r.referrerName).toLowerCase()}`
    const cur = by.get(k) || { name: nameOf(r), count: 0, won: 0 }
    cur.count++
    if (statusOf(r, caseOf) === 'gewonnen') cur.won++
    by.set(k, cur)
  }
  return {
    count: list.length,
    won: won.length,
    rate: closed.length ? Math.round((won.length / closed.length) * 100) : null,
    due: list.filter((r) => rewardState(r, { today, settings, caseOf }).state === 'faellig').length,
    top: [...by.values()].sort((a, b) => b.won - a.won || b.count - a.count).slice(0, 5),
  }
}

/** Text der Gutschrift-Zeile für die Rechnung. */
export const rewardLine = (r, settings = {}, leadName = '') => {
  const s = referralSettings(settings)
  return { text: `Danke für Ihre Empfehlung${leadName ? ` (${leadName})` : ''}: Gutschrift`, qty: 1, unit: 'Pauschale', price: -Math.abs(Number(r.reward?.amount ?? s.amount) || 0) }
}

// ---------------------------------------------------------------- aus dem Kundenbereich (kunden.php → Weiterempfehlen)

/** Empfehlungen vom Webspace, die noch nicht übernommen sind (weder hier vermerkt noch am Webspace als übernommen). */
export function newWebReferrals(web = [], referrals = []) {
  const known = new Set(referrals.map((r) => r.webId).filter(Boolean))
  return web.filter((w) => w && /^[a-f0-9]{12}$/.test(String(w.id || '')) && !known.has(String(w.id)) && !w.uebernommen)
}

/** Empfehlung aus dem Kundenbereich: empfehlender Kunde (falls bekannt), empfohlene Firma mit Kontakt, Notiz. */
export function referralFromWeb(w, { id, customerId = '', today, at = new Date().toISOString(), by = '' } = {}) {
  const t = (v, n) => text(v).slice(0, n)
  const created = Number(w.erstellt) > 0 ? new Date(Number(w.erstellt) * 1000).toISOString().slice(0, 10) : today
  return {
    id,
    date: created,
    referrerCustomerId: customerId,
    referrerName: customerId ? '' : t(w.von, 80) || t(w.titel, 80),
    referrerPerson: t(w.von, 80),
    leadName: t(w.firma, 120),
    leadContact: [t(w.ansprech, 80), t(w.telefon, 40), t(w.email, 120), t(w.ort, 80)].filter(Boolean).join(', '),
    caseId: '',
    status: 'neu',
    rewardStatus: 'offen',
    note: t(w.text, 1000),
    webId: String(w.id),
    linkId: t(w.link, 20),
    source: 'kundenbereich',
    at,
    by,
  }
}

/** Stand je Empfehlung aus dem Kundenbereich für den Webspace: [{ id: webId, status }]. */
export const webReferralStatus = (referrals = [], caseOf = () => null) => referrals.filter((r) => r.webId).map((r) => ({ id: r.webId, status: statusOf(r, caseOf) }))
