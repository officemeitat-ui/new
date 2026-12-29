// Lageplan je Objekt: Flächen auf dem Luftbild eingezeichnet (Winterdienst: räumen und streuen, Grünflächen: Rasen,
// Hecken, Beete, Außenanlagen: Wege kehren, Parkplatz, Spielplatz …) mit Fläche in m². Reine Funktionen ohne Browser
// (test/flaechen.test.js); Karte und Zeichnen: ui/lageplan.js, Seiten: ui/views/aussen.js.
//
// Am Objekt (objekte/objekte.json): areas: [{ id, kind, label, points: [[lat, lon], …], note }]
//   Fläche: mindestens 3 Punkte (Vieleck), Strecke (Gehsteig, Weg): 2 und mehr Punkte mit Breite width (m).

export const AREA_GROUPS = { winter: 'Winterdienst', gruen: 'Grünflächenbetreuung', aussen: 'Außenanlagenbetreuung' }

/** Arten von Flächen: Bereich, Farbe (auf dem Luftbild gut sichtbar), Strecke statt Fläche? */
export const AREA_KINDS = {
  raeumen: { label: 'Schnee räumen', group: 'winter', color: '#2f7bf5' },
  streuen: { label: 'Streuen', group: 'winter', color: '#a855f7' },
  gehsteig: { label: 'Gehsteig (räumen und streuen)', group: 'winter', color: '#0ea5e9', line: true },
  rasen: { label: 'Rasen mähen', group: 'gruen', color: '#22c55e' },
  hecke: { label: 'Hecke, Sträucher', group: 'gruen', color: '#15803d', line: true },
  beet: { label: 'Beete', group: 'gruen', color: '#eab308' },
  baum: { label: 'Bäume, Laub', group: 'gruen', color: '#84cc16' },
  kehren: { label: 'Wege und Plätze kehren', group: 'aussen', color: '#f97316' },
  parkplatz: { label: 'Parkplatz, Garage', group: 'aussen', color: '#64748b' },
  spielplatz: { label: 'Spielplatz', group: 'aussen', color: '#ec4899' },
  muellplatz: { label: 'Müllplatz', group: 'aussen', color: '#78716c' },
  sonstiges: { label: 'Sonstige Fläche', group: 'aussen', color: '#ef4444' },
}

const R = 6371008.8 // mittlerer Erdradius in m
const rad = (d) => (d * Math.PI) / 180

/** Punkte in Meter um den ersten Punkt (für kleine Flächen genau genug). */
function local(points) {
  const [lat0, lon0] = points[0]
  const k = Math.cos(rad(lat0))
  return points.map(([lat, lon]) => [rad(lon - lon0) * R * k, rad(lat - lat0) * R])
}

/** Fläche eines Vielecks in m² (Gauß'sche Trapezformel auf der lokalen Ebene). */
export function polygonArea(points = []) {
  if (points.length < 3) return 0
  const p = local(points)
  let s = 0
  for (let i = 0; i < p.length; i++) {
    const [x1, y1] = p[i]
    const [x2, y2] = p[(i + 1) % p.length]
    s += x1 * y2 - x2 * y1
  }
  return Math.abs(s) / 2
}

/** Länge einer Strecke in m. */
export function lineLength(points = []) {
  const p = points.length > 1 ? local(points) : []
  let s = 0
  for (let i = 1; i < p.length; i++) s += Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1])
  return s
}

/** Maß einer Fläche: { m2, m (Länge bei Strecken) } – Strecken mit Breite zählen als Fläche Länge × Breite. */
export function measure(area) {
  const kind = AREA_KINDS[area.kind] || AREA_KINDS.sonstiges
  if (kind.line) {
    const m = lineLength(area.points)
    return { m: Math.round(m), m2: Math.round(m * (Number(area.width) || 0)) }
  }
  return { m: 0, m2: Math.round(polygonArea(area.points)) }
}

const text = (v) => String(v ?? '').trim()
const valid = ([lat, lon] = []) => Number.isFinite(lat) && Number.isFinite(lon) && Math.abs(lat) <= 90 && Math.abs(lon) <= 180

/** Fläche bereinigt: bekannte Art, gültige Punkte (auf 7 Stellen), Mindestzahl Punkte – sonst null. */
export function cleanArea(a = {}) {
  const kind = AREA_KINDS[a.kind] ? a.kind : 'sonstiges'
  const points = (a.points || []).filter(valid).map(([lat, lon]) => [Math.round(lat * 1e7) / 1e7, Math.round(lon * 1e7) / 1e7])
  if (points.length < (AREA_KINDS[kind].line ? 2 : 3)) return null
  const out = { id: text(a.id), kind, label: text(a.label).slice(0, 80), points }
  if (AREA_KINDS[kind].line && Number(a.width) > 0) out.width = Math.min(50, Math.round(Number(a.width) * 10) / 10)
  if (text(a.note)) out.note = text(a.note).slice(0, 300)
  return out
}

/** Flächen eines Objekts in einem Bereich (winter | gruen | aussen), sonst alle. */
export const areasOf = (object = {}, group = '') => (object.areas || []).filter((a) => !group || (AREA_KINDS[a.kind] || AREA_KINDS.sonstiges).group === group)

/** Summen je Art: [{ kind, label, color, count, m2, m }] in der Reihenfolge von AREA_KINDS. */
export function totals(areas = []) {
  return Object.entries(AREA_KINDS)
    .map(([kind, k]) => {
      const list = areas.filter((a) => a.kind === kind)
      const ms = list.map(measure)
      return { kind, label: k.label, color: k.color, count: list.length, m2: ms.reduce((s, x) => s + x.m2, 0), m: ms.reduce((s, x) => s + x.m, 0) }
    })
    .filter((t) => t.count)
}

/** Ausschnitt, der alle Flächen zeigt: { n, s, e, w } oder null. */
export function bboxOf(areas = []) {
  const pts = areas.flatMap((a) => a.points || [])
  if (!pts.length) return null
  const lats = pts.map((p) => p[0])
  const lons = pts.map((p) => p[1])
  return { n: Math.max(...lats), s: Math.min(...lats), e: Math.max(...lons), w: Math.min(...lons) }
}

/** „1.250 m²“ bzw. „85 m“ */
export const m2Text = (n) => `${Math.round(n).toLocaleString('de-AT')} m²`
export const mText = (n) => `${Math.round(n).toLocaleString('de-AT')} m`
