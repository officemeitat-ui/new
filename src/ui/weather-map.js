// Kleine Karte für das Niederschlagsradar: Kacheln (OpenStreetMap oder
// basemap.at), darüber das Radarbild auf einem <canvas>, Orte und Objekte als
// Punkte. Ziehen, Mausrad, Doppelklick, zwei Finger und +/− zum Zoomen.
// Ohne Bibliothek; Kacheln im Web-Mercator-Raster (256 px). Zoom auch in
// Zwischenstufen (Kacheln der nächsten Stufe, gestreckt), damit der Ausschnitt
// genau in die Karte passt.

import { framePixels } from '../core/nowcast.js'

export const TILE_SOURCES = {
  osm: { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attribution: 'Karte © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-Mitwirkende</a>', maxZoom: 13 },
  // Verwaltungsgrundkarte Österreich (grau): nur Österreich, außerhalb leer
  basemap: { url: 'https://mapsneu.wien.gv.at/basemap/bmapgrau/normal/google3857/{z}/{y}/{x}.png', attribution: 'Karte: <a href="https://basemap.at" target="_blank" rel="noopener">basemap.at</a> (CC BY 4.0)', maxZoom: 13 },
}

const TILE = 256
const MIN_ZOOM = 6
const escape = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
const worldX = (lon, z) => ((lon + 180) / 360) * TILE * 2 ** z
const worldY = (lat, z) => {
  const s = Math.sin((Math.max(-85, Math.min(85, lat)) * Math.PI) / 180)
  return (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * TILE * 2 ** z
}
// Punkt in Vieleck (Bildschirm-Pixel) und Abstand zu einer Linie – für das Antippen von Flächen im Lageplan
function inside(x, y, pts) {
  let hit = false
  for (let i = 0, j = pts.length - 1; i < pts.length; j = i++) {
    const [xi, yi] = pts[i]
    const [xj, yj] = pts[j]
    if (yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi || 1e-9) + xi) hit = !hit
  }
  return hit
}
function nearLine(x, y, pts, max) {
  for (let i = 1; i < pts.length; i++) {
    const [ax, ay] = pts[i - 1]
    const [bx, by] = pts[i]
    const l2 = (bx - ax) ** 2 + (by - ay) ** 2 || 1e-9
    const t = Math.max(0, Math.min(1, ((x - ax) * (bx - ax) + (y - ay) * (by - ay)) / l2))
    if (Math.hypot(x - (ax + t * (bx - ax)), y - (ay + t * (by - ay))) <= max) return true
  }
  return false
}
const hexAlpha = (hex, a) => {
  const m = /^#([0-9a-f]{6})$/i.exec(hex || '')
  if (!m) return `rgba(239, 68, 68, ${a})`
  const n = parseInt(m[1], 16)
  return `rgba(${n >> 16}, ${(n >> 8) & 255}, ${n & 255}, ${a})`
}

export class RadarMap {
  /** tiles: Schlüssel aus TILE_SOURCES oder { url, attribution, maxZoom } */
  constructor(root, { tiles = 'osm' } = {}) {
    this.src = typeof tiles === 'string' ? TILE_SOURCES[tiles] || TILE_SOURCES.osm : { ...TILE_SOURCES.osm, ...tiles }
    this.root = root
    this.root.classList.add('wx-map')
    this.root.innerHTML = `<div class="wx-map-tiles"></div><canvas class="wx-map-radar"></canvas><div class="wx-map-marks"></div>
      <div class="wx-map-zoom"><button type="button" class="btn small" data-zoom="1" aria-label="Vergrößern">+</button><button type="button" class="btn small" data-zoom="-1" aria-label="Verkleinern">−</button></div>
      <div class="wx-map-attr"></div>`
    this.tilesEl = root.querySelector('.wx-map-tiles')
    this.canvas = root.querySelector('.wx-map-radar')
    this.marksEl = root.querySelector('.wx-map-marks')
    this.attrEl = root.querySelector('.wx-map-attr')
    this.tileImgs = new Map()
    this.z = 9 // auch Zwischenstufen
    this.cx = 0 // Mitte in Weltpixeln bei Stufe z
    this.cy = 0
    this.frame = null
    this.marks = []
    this.paths = []
    this.areas = []
    /** onTap(lat, lon): Antippen ohne Ziehen (Lageplan: Ecke setzen oder Fläche wählen) */
    this.onTap = null
    this.#bind()
    this.resizer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(() => this.draw()) : null
    this.resizer?.observe(root)
  }

  get size() {
    return { w: this.root.clientWidth || 600, h: this.root.clientHeight || 360 }
  }

  setAttribution(html) {
    this.attrEl.innerHTML = [html, this.src.attribution].filter(Boolean).join(' · ')
  }

  /** Ausschnitt genau einpassen (mit etwas Rand). */
  fit(bbox, pad = 0.96) {
    const { w, h } = this.size
    const dx = worldX(bbox.e, 0) - worldX(bbox.w, 0)
    const dy = worldY(bbox.s, 0) - worldY(bbox.n, 0)
    const z = Math.log2(Math.min((w * pad) / dx, (h * pad) / dy))
    this.z = Math.max(MIN_ZOOM, Math.min(this.src.maxZoom, z))
    this.cx = (worldX(bbox.w, this.z) + worldX(bbox.e, this.z)) / 2
    this.cy = (worldY(bbox.n, this.z) + worldY(bbox.s, this.z)) / 2
    this.draw()
  }

  /**
   * Punkte: [{ lat, lon, label, kind: 'ort'|'objekt'|'stopp'|'depot', title, text?, color?, done? }] – text steht im
   * Punkt (z. B. die Nummer des Stopps), color färbt ihn (Touren im Mattenwechsel, ui/matten-karte.js).
   */
  setMarks(marks) {
    this.marks = marks || []
    this.#drawMarks()
  }

  /** Linien über den Kacheln: [{ color, points: [{ lat, lon }] }] (z. B. die Reihenfolge einer Tour). */
  setPaths(paths) {
    this.paths = paths || []
    this.#drawRadar()
  }

  /** Mitte auf einen Punkt setzen, optional mit Zoomstufe. */
  center(lat, lon, z = this.z) {
    this.z = Math.max(MIN_ZOOM, Math.min(this.src.maxZoom, z))
    this.cx = worldX(lon, this.z)
    this.cy = worldY(lat, this.z)
    this.draw()
  }

  /**
   * Flächen und Linien (Lageplan): [{ points: [[lat, lon]], color, line, label, selected, draft }] – Flächen halb
   * durchsichtig gefüllt, Linien dick, der Entwurf gestrichelt mit Eckpunkten.
   */
  setAreas(areas) {
    this.areas = areas || []
    this.#drawRadar()
  }

  /** Nummer der Fläche unter dem Punkt (Entwurf ausgenommen) oder null; Linien gelten bis 12 px daneben. */
  areaAt(lat, lon) {
    const [x, y] = this.#screen(lat, lon)
    for (let i = this.areas.length - 1; i >= 0; i--) {
      const a = this.areas[i]
      if (a.draft || !a.points?.length) continue
      const pts = a.points.map(([la, lo]) => this.#screen(la, lo))
      if (!a.line && pts.length >= 3 && inside(x, y, pts)) return i
      if (nearLine(x, y, a.line ? pts : [...pts, pts[0]], 12)) return i
    }
    return null
  }

  /** Radarbild zeigen (oder null). Das Bild wird einmal je Zeitpunkt in Rastergröße gemalt. */
  show(frame) {
    if (frame && !frame.bitmap) {
      const { w, h } = frame.raster
      const off = document.createElement('canvas')
      off.width = w
      off.height = h
      off.getContext('2d').putImageData(new ImageData(framePixels(frame), w, h), 0, 0)
      frame.bitmap = off
    }
    this.frame = frame
    this.#drawRadar()
  }

  /** Zoomen um dz Stufen (auch halbe); der Punkt unter (px, py) bleibt stehen. */
  zoomBy(dz, px, py) {
    const z = Math.max(MIN_ZOOM, Math.min(this.src.maxZoom, this.z + dz))
    if (Math.abs(z - this.z) < 1e-6) return
    const { w, h } = this.size
    const ax = px ?? w / 2
    const ay = py ?? h / 2
    const f = 2 ** (z - this.z)
    const wx = this.cx - w / 2 + ax
    const wy = this.cy - h / 2 + ay
    this.cx = wx * f - ax + w / 2
    this.cy = wy * f - ay + h / 2
    this.z = z
    this.draw()
  }

  draw() {
    this.#drawTiles()
    this.#drawRadar()
    this.#drawMarks()
  }

  destroy() {
    this.resizer?.disconnect()
  }

  #screen(lat, lon) {
    const { w, h } = this.size
    return [worldX(lon, this.z) - this.cx + w / 2, worldY(lat, this.z) - this.cy + h / 2]
  }

  /** Bildschirm-Pixel → { lat, lon } */
  #latLon(x, y) {
    const { w, h } = this.size
    const n = TILE * 2 ** this.z
    const wx = this.cx - w / 2 + x
    const wy = this.cy - h / 2 + y
    return { lat: (Math.atan(Math.sinh(Math.PI - (2 * Math.PI * wy) / n)) * 180) / Math.PI, lon: (wx / n) * 360 - 180 }
  }

  #drawAreas(ctx) {
    ctx.lineJoin = 'round'
    ctx.lineCap = 'round'
    for (const a of this.areas) {
      const pts = (a.points || []).map(([la, lo]) => this.#screen(la, lo))
      if (!pts.length) continue
      const trace = (close) => {
        ctx.beginPath()
        pts.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)))
        if (close) ctx.closePath()
      }
      const closed = !a.line && pts.length >= 3
      if (a.draft) ctx.setLineDash([6, 5])
      if (closed) {
        trace(true)
        ctx.fillStyle = hexAlpha(a.color, a.selected ? 0.5 : 0.32)
        ctx.fill()
      }
      for (const [width, style] of [[a.line ? 9 : a.selected ? 6 : 4, 'rgba(255, 255, 255, 0.9)'], [a.line ? 5 : a.selected ? 3.5 : 2, a.color || '#ef4444']]) {
        trace(closed)
        ctx.lineWidth = width
        ctx.strokeStyle = style
        ctx.stroke()
      }
      ctx.setLineDash([])
      if (a.draft || a.selected)
        for (const [x, y] of pts) {
          ctx.beginPath()
          ctx.arc(x, y, 5, 0, Math.PI * 2)
          ctx.fillStyle = '#fff'
          ctx.fill()
          ctx.lineWidth = 2
          ctx.strokeStyle = a.color || '#ef4444'
          ctx.stroke()
        }
      if (a.label && !a.draft) {
        const cx = pts.reduce((s, p) => s + p[0], 0) / pts.length
        const cy = pts.reduce((s, p) => s + p[1], 0) / pts.length
        ctx.font = '600 13px system-ui, sans-serif'
        ctx.textAlign = 'center'
        ctx.textBaseline = 'middle'
        ctx.lineWidth = 4
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.95)'
        ctx.strokeText(a.label, cx, cy)
        ctx.fillStyle = '#111827'
        ctx.fillText(a.label, cx, cy)
      }
    }
  }

  #drawTiles() {
    const { w, h } = this.size
    const tz = Math.max(0, Math.min(this.src.maxZoom, Math.round(this.z)))
    const scale = 2 ** (this.z - tz)
    const size = TILE * scale
    const x0 = this.cx - w / 2
    const y0 = this.cy - h / 2
    const n = 2 ** tz
    const want = new Set()
    for (let ty = Math.floor(y0 / size); ty <= Math.floor((y0 + h) / size); ty++) {
      if (ty < 0 || ty >= n) continue
      for (let tx = Math.floor(x0 / size); tx <= Math.floor((x0 + w) / size); tx++) {
        const key = `${tz}/${tx}/${ty}`
        want.add(key)
        let img = this.tileImgs.get(key)
        if (!img) {
          img = document.createElement('img')
          img.alt = ''
          img.decoding = 'async'
          img.draggable = false
          img.referrerPolicy = 'origin' // OpenStreetMap verlangt die Herkunft der Seite
          const wrap = ((tx % n) + n) % n
          img.src = this.src.url.replace('{z}', tz).replace('{x}', wrap).replace('{y}', ty)
          img.addEventListener('error', () => img.classList.add('missing'))
          this.tileImgs.set(key, img)
          this.tilesEl.append(img)
        }
        // eine Spur größer, damit zwischen gestreckten Kacheln keine Haarlinien bleiben
        img.style.transform = `translate(${(tx * size - x0).toFixed(1)}px, ${(ty * size - y0).toFixed(1)}px) scale(${((size + 0.6) / TILE).toFixed(4)})`
      }
    }
    for (const [key, img] of this.tileImgs) {
      if (want.has(key)) continue
      img.remove()
      this.tileImgs.delete(key)
    }
  }

  #drawRadar() {
    const { w, h } = this.size
    const dpr = Math.min(2, globalThis.devicePixelRatio || 1)
    if (this.canvas.width !== Math.round(w * dpr) || this.canvas.height !== Math.round(h * dpr)) {
      this.canvas.width = Math.round(w * dpr)
      this.canvas.height = Math.round(h * dpr)
      this.canvas.style.width = `${w}px`
      this.canvas.style.height = `${h}px`
    }
    const ctx = this.canvas.getContext('2d')
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
    ctx.clearRect(0, 0, w, h)
    const f = this.frame
    if (f?.bitmap) {
      const b = f.raster.bbox
      const [x1, y1] = this.#screen(b.n, b.w)
      const [x2, y2] = this.#screen(b.s, b.e)
      ctx.imageSmoothingEnabled = true
      ctx.imageSmoothingQuality = 'high'
      ctx.drawImage(f.bitmap, x1, y1, x2 - x1, y2 - y1)
      // Rand des Ausschnitts (außerhalb gibt es keine Daten)
      ctx.strokeStyle = 'rgba(90, 100, 120, 0.45)'
      ctx.setLineDash([4, 4])
      ctx.strokeRect(x1 + 0.5, y1 + 0.5, x2 - x1 - 1, y2 - y1 - 1)
      ctx.setLineDash([])
    }
    if (this.areas.length) this.#drawAreas(ctx)
    // Linien (weiß unterlegt, damit sie auf jeder Karte lesbar bleiben)
    for (const path of this.paths) {
      const pts = (path.points || []).map((p) => this.#screen(p.lat, p.lon))
      if (pts.length < 2) continue
      ctx.lineJoin = 'round'
      ctx.lineCap = 'round'
      for (const [width, style] of [[6, 'rgba(255, 255, 255, 0.85)'], [3, path.color || '#1d5fd0']]) {
        ctx.beginPath()
        pts.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)))
        ctx.lineWidth = width
        ctx.strokeStyle = style
        ctx.stroke()
      }
    }
  }

  #drawMarks() {
    const { w, h } = this.size
    this.marksEl.innerHTML = this.marks
      .map((m) => {
        const [x, y] = this.#screen(m.lat, m.lon)
        if (x < -40 || y < -20 || x > w + 40 || y > h + 20) return ''
        const label = m.kind === 'ort' ? `<span class="wx-mark-label">${escape(m.label)}</span>` : ''
        const dot = `<i${/^#[0-9a-f]{3,8}$/i.test(m.color || '') ? ` style="background:${m.color}"` : ''}>${m.text ? escape(m.text) : ''}</i>`
        return `<span class="wx-mark ${escape(m.kind)}${m.done ? ' done' : ''}" style="transform:translate(${Math.round(x)}px, ${Math.round(y)}px)" title="${escape(m.title || m.label)}">${dot}${label}</span>`
      })
      .join('')
  }

  #bind() {
    const el = this.root
    const pointers = new Map()
    let pinch = null
    el.addEventListener('click', (e) => {
      const b = e.target.closest('[data-zoom]')
      if (b) this.zoomBy(Number(b.dataset.zoom))
    })
    el.addEventListener('pointerdown', (e) => {
      if (e.target.closest('button, a')) return
      el.setPointerCapture?.(e.pointerId)
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY, sx: e.clientX, sy: e.clientY, multi: pointers.size > 0 })
      if (pointers.size === 2) {
        const [a, b] = [...pointers.values()]
        pinch = { d: Math.hypot(a.x - b.x, a.y - b.y) }
      }
      el.classList.add('dragging')
    })
    el.addEventListener('pointermove', (e) => {
      const p = pointers.get(e.pointerId)
      if (!p) return
      if (pointers.size === 1) {
        this.cx -= e.clientX - p.x
        this.cy -= e.clientY - p.y
        p.x = e.clientX
        p.y = e.clientY
        this.draw()
        return
      }
      p.x = e.clientX
      p.y = e.clientY
      const [a, b] = [...pointers.values()]
      const d = Math.hypot(a.x - b.x, a.y - b.y)
      if (pinch && pinch.d > 0 && Math.abs(Math.log2(d / pinch.d)) > 0.05) {
        // zwei Finger: stufenlos
        const r = el.getBoundingClientRect()
        this.zoomBy(Math.log2(d / pinch.d), (a.x + b.x) / 2 - r.left, (a.y + b.y) / 2 - r.top)
        pinch.d = d
      }
    })
    const up = (e) => {
      const p = pointers.get(e.pointerId)
      // Antippen ohne Ziehen (höchstens 6 px, ein Finger)
      if (e.type === 'pointerup' && p && !p.multi && pointers.size === 1 && this.onTap && Math.hypot(e.clientX - p.sx, e.clientY - p.sy) <= 6) {
        const r = el.getBoundingClientRect()
        const { lat, lon } = this.#latLon(e.clientX - r.left, e.clientY - r.top)
        this.onTap(lat, lon)
      }
      pointers.delete(e.pointerId)
      if (pointers.size < 2) pinch = null
      if (!pointers.size) el.classList.remove('dragging')
    }
    el.addEventListener('pointerup', up)
    el.addEventListener('pointercancel', up)
    el.addEventListener(
      'wheel',
      (e) => {
        e.preventDefault()
        const r = el.getBoundingClientRect()
        this.zoomBy(Math.max(-0.5, Math.min(0.5, -e.deltaY / 240)), e.clientX - r.left, e.clientY - r.top)
      },
      { passive: false },
    )
    el.addEventListener('dblclick', (e) => {
      if (this.onTap) return // beim Einzeichnen setzt jedes Tippen eine Ecke
      const r = el.getBoundingClientRect()
      this.zoomBy(1, e.clientX - r.left, e.clientY - r.top)
    })
    el.addEventListener('keydown', (e) => {
      const step = 60
      const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }
      if (moves[e.key]) {
        e.preventDefault()
        this.cx += moves[e.key][0]
        this.cy += moves[e.key][1]
        this.draw()
      } else if (e.key === '+' || e.key === '=') this.zoomBy(1)
      else if (e.key === '-') this.zoomBy(-1)
    })
  }
}
