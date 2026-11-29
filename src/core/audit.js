// Änderungsprotokoll (System → Änderungsprotokoll, Kürzel aud-): Wer hat wann Lohnwerte, Rechnungen, Verträge, Kundendaten,
// Mitarbeitende, Regeln, Eingangsrechnungen oder das Kassenbuch geändert. Die Speicherschicht (storage/data-service.js)
// vergleicht beim Speichern jede überwachte Datei mit dem zuletzt gespeicherten Stand und schreibt je geändertem Eintrag
// einen Vermerk in die Jahresdatei des Bereichs – im selben Ordner wie die Daten, also mit denselben Rechten
// (fakturierung/aenderungen/2026.json, lohn/aenderungen/…, daten/aenderungen/…, einkauf/aenderungen/…). Wer die Daten
// nicht lesen darf, liest auch ihr Protokoll nicht. Die Versionsgeschichte von SharePoint bleibt die fälschungssichere
// Quelle; das Protokoll macht sie lesbar (Feld, alter und neuer Wert). Vertrauliches (IBAN, Sozialversicherungsnummer,
// Geburtsdatum, Codes) steht nur maskiert drin. Reine Funktionen (test/audit.test.js).
//
// Vermerk: { id, at, by, email, area, path, what, ref, label, kind ('neu' | 'geändert' | 'gelöscht' | 'Vorgang'),
//            fields: [{ f, label, from, to }], count? (zusammengefasst) }

export const AUDIT_KEYS = { auditFak: 'fakturierung/aenderungen/', auditLohn: 'lohn/aenderungen/', auditDaten: 'daten/aenderungen/', auditEinkauf: 'einkauf/aenderungen/' }
export const AUDIT_AREAS = { auditFak: 'Fakturierung', auditLohn: 'Lohn', auditDaten: 'Stammdaten & Rechte', auditEinkauf: 'Einkauf & Kasse' }

const DOC_KIND = { rechnung: 'Rechnung', angebot: 'Angebot', gutschrift: 'Gutschrift', storno: 'Storno', korrektur: 'Korrektur', lieferschein: 'Lieferschein', proforma: 'Proforma', auftrag: 'Auftrag' }
const nameOf = (x = {}) => x.name || [x.firstName, x.lastName].filter(Boolean).join(' ') || x.company || ''

/** Was je Datei überwacht wird: Listen mit id (lists), Zuordnungen id → Werte (maps), ganze Objekte (objects). */
export const AUDIT_SPECS = {
  'fakturierung/fakturierung.json': {
    key: 'auditFak',
    area: 'Fakturierung',
    lists: {
      customers: { what: 'Kunde', label: (x) => [x.customerNo, nameOf(x)].filter(Boolean).join(' ') },
      // Entwürfe ändern sich laufend: erst mit Nummer (festgeschrieben) zählt jede Änderung
      documents: { what: 'Beleg', label: (x) => `${DOC_KIND[x.kind] || 'Beleg'} ${x.number || ''}`.trim(), only: (x) => !!x?.number },
      contracts: { what: 'Vertrag', label: (x) => [x.no, x.title].filter(Boolean).join(' ') },
      recurring: { what: 'Dauerauftrag', label: (x) => x.title || 'Dauerauftrag' },
      articles: { what: 'Artikel', label: (x) => [x.no, x.name || x.text].filter(Boolean).join(' ') },
      paymentTerms: { what: 'Zahlungsbedingung', label: (x) => x.name || x.text || '' },
    },
    objects: { settings: 'Einstellungen der Fakturierung', indexValues: 'Indexwerte (Wertsicherung)' },
  },
  'lohn/zeitkonto.json': {
    key: 'auditLohn',
    area: 'Lohn',
    maps: { pay: { what: 'Lohn', label: (id, names) => names.employee(id) } },
    lists: {
      advances: { what: 'Lohnvorschuss', label: (x, names) => `${names.employee(x.empId || x.employeeId)} ${x.amount ?? ''} €`.trim() },
      allowances: { what: 'Zulage', label: (x) => x.name || '' },
    },
    objects: { payroll: 'Monatsabschlüsse', export: 'Lohnarten und Export' },
  },
  'daten/stammdaten.json': {
    key: 'auditDaten',
    area: 'Stammdaten',
    lists: { employees: { what: 'Mitarbeiter/in', label: (x) => nameOf(x) } },
    objects: { rules: 'Regeln & Feiertage', settings: 'Einstellungen der App' },
  },
  'einkauf/einkauf.json': {
    key: 'auditEinkauf',
    area: 'Einkauf',
    lists: {
      invoices: { what: 'Eingangsrechnung', label: (x) => [x.no, x.supplier?.name, x.number].filter(Boolean).join(' ') },
      suppliers: { what: 'Lieferant', label: (x) => [x.supplierNo, nameOf(x)].filter(Boolean).join(' ') },
    },
    objects: { settings: 'Einstellungen des Einkaufs' },
  },
  'einkauf/kassenbuch.json': {
    key: 'auditEinkauf',
    area: 'Kassenbuch',
    lists: {
      entries: { what: 'Kassenbuch-Eintrag', label: (x) => `Nr. ${x.no ?? ''} ${x.text || ''}`.trim() },
      closings: { what: 'Kassenabschluss', label: (x) => x.month || x.date || '' },
    },
  },
}
export const auditSpecOf = (path) => AUDIT_SPECS[path] || null
export const auditYearPath = (key, year) => `${AUDIT_KEYS[key]}${year}.json`

// Felder, die sich bei jedem Speichern ändern oder nur Verlauf sind: nicht protokollieren
const IGNORE = new Set(['at', 'by', 'updatedAt', 'updatedBy', 'createdAt', 'createdBy', 'changedAt', 'changedBy', 'history', 'log', 'lastRun', 'seenAt', 'readAt', 'version', 'schema', 'sync', 'etag'])
// vertraulich: nur maskiert (IBAN: letzte 4 Stellen)
const SECRET = /iban|bic|svnr|sv_?nummer|sozialvers|social|birth|geburt|\bpin\b|passw|token|secret|hash|code$|schluessel|apikey|api_key/i
const FIELD_LABELS = {
  name: 'Name', firstName: 'Vorname', lastName: 'Nachname', hourlyWage: 'Stundenlohn', wageGroup: 'Lohngruppe', weeklyHours: 'Wochenstunden', hoursHistory: 'Wochenstunden (Verlauf)', iban: 'IBAN', bic: 'BIC',
  email: 'E-Mail', phone: 'Telefon', address: 'Adresse', street: 'Straße', zip: 'PLZ', city: 'Ort', uid: 'UID', status: 'Status', number: 'Nummer', date: 'Datum', dueDate: 'Fällig',
  lines: 'Positionen', total: 'Summe', payments: 'Zahlungen', reminders: 'Mahnungen', cancelled: 'storniert', amount: 'Betrag', price: 'Preis', start: 'Beginn', end: 'Ende', clause: 'Wertsicherung',
  notice: 'Kündigungsfrist', cancel: 'Kündigung', steps: 'Preisstufen', index: 'Index', active: 'aktiv', interval: 'Intervall', entryDate: 'Eintritt', exitDate: 'Austritt', paymentDays: 'Zahlungsziel',
  reducedAt: 'Daten gekürzt (Datenschutz)', mandate: 'SEPA-Mandat', discount: 'Rabatt', rate: 'Betrag je Einheit', wageType: 'Lohnart', approval: 'Freigabe', groups: 'Beträge', category: 'Kategorie', text: 'Text', kind: 'Art',
}
export const fieldLabel = (f) => FIELD_LABELS[f] || f

/** Wert für das Protokoll: kurz, Vertrauliches maskiert. */
export function auditValue(field, v) {
  if (v === undefined || v === null || v === '') return '–'
  if (SECRET.test(field)) {
    if (/iban/i.test(field) && typeof v === 'string') return `•••• ${v.replace(/\s/g, '').slice(-4)}`
    return '•••'
  }
  if (typeof v === 'boolean') return v ? 'ja' : 'nein'
  if (typeof v === 'number') return String(Math.round(v * 100) / 100).replace('.', ',')
  if (typeof v === 'string') return v.length > 60 ? `${v.slice(0, 57)}…` : v
  if (Array.isArray(v)) return `${v.length} ${v.length === 1 ? 'Eintrag' : 'Einträge'}`
  const t = JSON.stringify(v)
  return t.length > 60 ? `${t.slice(0, 57)}…` : t
}

const same = (a, b) => JSON.stringify(a) === JSON.stringify(b)

/**
 * Geänderte Felder zweier Einträge (oberste Ebene, ohne Verlaufsfelder): [{ f, label, from, to }], höchstens 12. Wurde der
 * Eintrag aus Datenschutzgründen gekürzt (reducedAt neu, core/datenschutz.js), stehen die gelöschten Werte nicht im
 * Protokoll – sonst blieben sie dort erhalten.
 */
export function changedFields(a = {}, b = {}) {
  const reduced = !!b?.reducedAt && !a?.reducedAt
  const keys = [...new Set([...Object.keys(a || {}), ...Object.keys(b || {})])].filter((k) => !IGNORE.has(k))
  return keys
    .filter((k) => !same(a?.[k], b?.[k]))
    .slice(0, 12)
    .map((k) => ({ f: k, label: fieldLabel(k), from: reduced && k !== 'reducedAt' ? 'gelöscht (Datenschutz)' : auditValue(k, a?.[k]), to: auditValue(k, b?.[k]) }))
}

/** Kurzer, fester Hash (FNV-1a) für die Kennung eines Vermerks: dieselbe Änderung am selben Tag nur einmal. */
export function auditHash(text) {
  let h = 0x811c9dc5
  for (let i = 0; i < text.length; i++) {
    h ^= text.charCodeAt(i)
    h = Math.imul(h, 0x01000193) >>> 0
  }
  return h.toString(36)
}

const entry = (base, e) => {
  const x = { ...base, ...e }
  x.id = `au${auditHash(`${x.at.slice(0, 10)}|${x.path}|${x.what}|${x.ref}|${x.kind}|${JSON.stringify(x.fields)}|${x.by}|${x.count || ''}`)}`
  return x
}

/** Ab so vielen Vermerken einer Art in einem Speichern (z. B. Übernahme aus orgaMAX): ein zusammengefasster Vermerk. */
export const AUDIT_COLLAPSE = 25

/**
 * Vermerke für eine Datei: before (zuletzt gespeichert) → after (wird gespeichert). who { name, email }; names.employee(id).
 * Ohne überwachte Änderung: [].
 */
export function auditDiff(path, before, after, { at = new Date().toISOString(), who = {}, names = {} } = {}) {
  const spec = AUDIT_SPECS[path]
  if (!spec || !after) return []
  const nm = { employee: names.employee || ((id) => id) }
  const base = { at, by: who.name || 'unbekannt', email: who.email || '', area: spec.area, path }
  const out = []
  for (const [key, l] of Object.entries(spec.lists || {})) {
    const a = new Map((before?.[key] || []).filter((x) => x && x.id !== undefined).map((x) => [x.id, x]))
    const b = new Map((after?.[key] || []).filter((x) => x && x.id !== undefined).map((x) => [x.id, x]))
    const only = l.only || (() => true)
    const label = (x) => l.label(x, nm) || x.id
    const group = []
    for (const [id, x] of b) {
      const old = a.get(id)
      if (!old) {
        if (only(x)) group.push({ what: l.what, ref: id, label: label(x), kind: 'neu', fields: [] })
        continue
      }
      if (!only(x) && !only(old)) continue
      if (same(old, x)) continue
      // Entwurf bekommt seine Nummer: „festgeschrieben“ statt aller Felder
      if (!only(old) && only(x)) {
        group.push({ what: l.what, ref: id, label: label(x), kind: 'neu', fields: [] })
        continue
      }
      const fields = changedFields(old, x)
      if (fields.length) group.push({ what: l.what, ref: id, label: label(x), kind: 'geändert', fields })
    }
    for (const [id, x] of a) if (!b.has(id) && only(x)) group.push({ what: l.what, ref: id, label: label(x), kind: 'gelöscht', fields: [] })
    out.push(...collapse(group, l.what))
  }
  for (const [key, m] of Object.entries(spec.maps || {})) {
    const a = before?.[key] || {}
    const b = after?.[key] || {}
    const group = []
    for (const id of new Set([...Object.keys(a), ...Object.keys(b)])) {
      if (same(a[id], b[id])) continue
      const kind = !a[id] ? 'neu' : !b[id] ? 'gelöscht' : 'geändert'
      group.push({ what: m.what, ref: id, label: m.label(id, nm) || id, kind, fields: changedFields(a[id] || {}, b[id] || {}) })
    }
    out.push(...collapse(group, m.what))
  }
  for (const [key, what] of Object.entries(spec.objects || {})) {
    const a = before?.[key]
    const b = after?.[key]
    if (same(a ?? null, b ?? null)) continue
    const fields = changedFields(a && typeof a === 'object' ? a : {}, b && typeof b === 'object' ? b : {})
    if (fields.length) out.push({ what, ref: key, label: what, kind: a === undefined ? 'neu' : 'geändert', fields })
  }
  return out.map((e) => entry(base, e))
}

function collapse(group, what) {
  if (group.length < AUDIT_COLLAPSE) return group
  const byKind = new Map()
  for (const g of group) byKind.set(g.kind, (byKind.get(g.kind) || 0) + 1)
  return [...byKind].map(([kind, count]) => ({ what, ref: `*${kind}`, label: `${count} × ${what}`, kind, fields: [], count }))
}

/** Vorgang ohne Datei-Vergleich (z. B. Rechte in SharePoint geändert, Sicherung zurückgespielt). */
export function auditEvent({ at = new Date().toISOString(), who = {}, area = 'System', what = 'Vorgang', label = '', text = '', path = '' } = {}) {
  return entry({ at, by: who.name || 'unbekannt', email: who.email || '', area, path }, { what, ref: label, label, kind: 'Vorgang', fields: text ? [{ f: 'text', label: 'Beschreibung', from: '', to: String(text).slice(0, 200) }] : [] })
}

/** Neue Vermerke an die Liste hängen, ohne doppelte (gleiche Kennung). */
export function appendAudit(list = [], entries = []) {
  const have = new Set(list.map((x) => x.id))
  const add = entries.filter((e) => !have.has(e.id) && have.add(e.id))
  return add.length ? [...list, ...add] : list
}

/** Filter für die Ansicht: { q, area, by, from, to, kind }. Neueste zuerst. */
export function filterAudit(list = [], { q = '', area = '', by = '', from = '', to = '', kind = '' } = {}) {
  const words = String(q).toLowerCase().split(/\s+/).filter(Boolean)
  return list
    .filter((e) => (!area || e.area === area) && (!by || e.by === by) && (!kind || e.kind === kind) && (!from || e.at.slice(0, 10) >= from) && (!to || e.at.slice(0, 10) <= to))
    .filter((e) => {
      if (!words.length) return true
      const text = `${e.what} ${e.label} ${e.by} ${e.area} ${(e.fields || []).map((f) => `${f.label} ${f.from} ${f.to}`).join(' ')}`.toLowerCase()
      return words.every((w) => text.includes(w))
    })
    .sort((a, b) => b.at.localeCompare(a.at) || a.id.localeCompare(b.id))
}
