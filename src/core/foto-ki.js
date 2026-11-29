// KI-Objektkontrolle per Foto (Kürzel fki-): ein Foto beurteilen (Sauberkeit, sichtbare Verschmutzung, offensichtlich nicht
// erledigte Leistung, Schaden) oder Vorher/Nachher vergleichen (was wurde gereinigt, was nicht). Nur ein Vorschlag: die
// Person übernimmt den Befund als Text bzw. legt einen Schadensfall oder eine Aufgabe an. An die KI gehen nur die Fotos und
// der Bereich (z. B. „Sanitär“) – keine Namen von Personen, kein Objektname. Rein (test/foto-ki.test.js); Oberfläche:
// ui/foto-ki.js (Formulare, Regieberichte, Schadensfälle). Gesendet wird über ki.php (src/ai/client.js).

export const FINDING_KINDS = { verschmutzung: 'Verschmutzung', nicht_erledigt: 'nicht erledigt', schaden: 'Schaden', ordnung: 'Ordnung', sicherheit: 'Sicherheit' }
export const RATING = { 1: 'sehr schlecht', 2: 'schlecht', 3: 'mittel', 4: 'gut', 5: 'sehr gut' }

export const FOTO_KI_SCHEMA = {
  type: 'object',
  properties: {
    bewertung: { type: 'integer', enum: [0, 1, 2, 3, 4, 5] },
    befunde: {
      type: 'array',
      items: {
        type: 'object',
        properties: { art: { type: 'string', enum: Object.keys(FINDING_KINDS) }, ort: { type: 'string' }, text: { type: 'string' }, sicher: { type: 'boolean' } },
        required: ['art', 'ort', 'text', 'sicher'],
        additionalProperties: false,
      },
    },
    gereinigt: { type: 'array', items: { type: 'string' } },
    zusammenfassung: { type: 'string' },
    bildqualitaet: { type: 'string' },
  },
  required: ['bewertung', 'befunde', 'gereinigt', 'zusammenfassung', 'bildqualitaet'],
  additionalProperties: false,
}

const SYSTEM_ZUSTAND = `Du hilfst bei der Objektkontrolle in der Gebäudereinigung. Du siehst ein Foto eines Bereichs.
Beurteile nur, was sichtbar ist: Sauberkeit (1 = sehr schlecht bis 5 = sehr gut; 0 = nicht beurteilbar), sichtbare Verschmutzungen,
offensichtlich nicht erledigte Reinigung (z. B. voller Mülleimer, Staubschicht), Schäden (Kratzer, Bruch, Verfärbung), Ordnung und Sicherheit
(z. B. nasser Boden ohne Warnschild). Je Befund: Art, Ort im Bild ("links am Waschbecken"), ein kurzer Satz, "sicher" nur wenn deutlich sichtbar.
Keine Aussagen über Personen; Personen und Dokumente im Bild ignorieren. Nichts erfinden: im Zweifel weglassen und in "bildqualitaet" sagen,
was nicht beurteilbar ist. "gereinigt" bleibt leer. Antworte nur mit JSON nach dem Schema, Texte auf Deutsch.`

const SYSTEM_VERGLEICH = `Du hilfst bei der Objektkontrolle in der Gebäudereinigung. Du siehst zwei Fotos desselben Bereichs: zuerst VORHER, dann NACHHER.
Vergleiche: "gereinigt" = was sichtbar gereinigt bzw. verbessert wurde (kurze Punkte); "befunde" = was NACHHER noch verschmutzt, nicht erledigt
oder beschädigt ist (Art, Ort, kurzer Satz, "sicher" nur wenn deutlich). "bewertung" = Zustand NACHHER (1–5; 0 = nicht vergleichbar, z. B. anderer
Bereich oder Winkel). Keine Aussagen über Personen. Nichts erfinden. Antworte nur mit JSON nach dem Schema, Texte auf Deutsch.`

const cut = (s, n) => {
  const t = String(s || '').replace(/\s+/g, ' ').trim()
  return t.length > n ? `${t.slice(0, n - 1).trimEnd()}…` : t
}
const img = (p) => ({ type: 'image', source: { type: 'base64', media_type: p?.mediaType || 'image/jpeg', data: p?.data || '' } })

/** Anfrage an ki.php. mode 'zustand' (ein Foto) oder 'vergleich' (vorher, nachher); area: Bereich, task: Leistung (optional). */
export function fotoKiRequest({ mode = 'zustand', photos = [], area = '', task = '' }) {
  const vergleich = mode === 'vergleich' && photos.length >= 2
  const content = vergleich ? [{ type: 'text', text: 'VORHER:' }, img(photos[0]), { type: 'text', text: 'NACHHER:' }, img(photos[1])] : [img(photos[0])]
  content.push({ type: 'text', text: `Bereich: ${cut(area, 60) || 'unbekannt'}${task ? `\nLeistung: ${cut(task, 80)}` : ''}` })
  return { system: [{ type: 'text', text: vergleich ? SYSTEM_VERGLEICH : SYSTEM_ZUSTAND }], messages: [{ role: 'user', content }], output_config: { format: { type: 'json_schema', schema: FOTO_KI_SCHEMA } } }
}

/** Antwort prüfen: { rating (0–5), findings [{ kind, where, text, sure }], cleaned [Text], summary, quality, problems }. */
export function checkFotoKi(data) {
  const problems = []
  const rating = [0, 1, 2, 3, 4, 5].includes(Number(data?.bewertung)) ? Number(data.bewertung) : 0
  const findings = (Array.isArray(data?.befunde) ? data.befunde : [])
    .filter((b) => FINDING_KINDS[b?.art] && cut(b.text, 200))
    .slice(0, 12)
    .map((b) => ({ kind: b.art, where: cut(b.ort, 60), text: cut(b.text, 200), sure: !!b.sicher }))
  const cleaned = (Array.isArray(data?.gereinigt) ? data.gereinigt : []).map((x) => cut(x, 120)).filter(Boolean).slice(0, 12)
  if (!rating && !findings.length && !cleaned.length) problems.push('Auf dem Foto war nichts zu beurteilen.')
  return { rating, findings, cleaned, summary: cut(data?.zusammenfassung, 300), quality: cut(data?.bildqualitaet, 200), problems }
}

/** Befund als Text (für ein Textfeld, die Anmerkung, den Hergang eines Schadens). */
export function findingText(r, { vergleich = false } = {}) {
  const lines = []
  if (r.rating) lines.push(`KI-Befund${vergleich ? ' (Vorher/Nachher)' : ''}: Zustand ${r.rating} von 5 (${RATING[r.rating]}).`)
  if (r.cleaned?.length) lines.push(`Gereinigt: ${r.cleaned.join('; ')}.`)
  for (const f of r.findings || []) lines.push(`${FINDING_KINDS[f.kind]}${f.where ? ` (${f.where})` : ''}: ${f.text}${f.sure ? '' : ' (unsicher)'}`)
  if (r.summary) lines.push(r.summary)
  return lines.join('\n')
}

/** Gibt es einen sicheren Schaden? (dann bietet die Oberfläche „Schadensfall anlegen“ an) */
export const hasDamage = (r) => (r.findings || []).some((f) => f.kind === 'schaden' && f.sure)
