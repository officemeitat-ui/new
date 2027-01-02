// Baut die Website www.cleanos.at aus website/ nach dist-website/ (statisch, ohne WordPress).
//
//   npm run website                 bauen, offene Angaben (⟨…⟩) werden gemeldet
//   npm run website -- --streng     bricht ab, solange eine Seite noch ⟨…⟩ enthält
//   npm run website:vorschau        bauen und unter http://localhost:8090 ansehen
//
// Was beim Bau passiert (alles ohne zusätzliche Pakete außer esbuild zum Minimieren des CSS):
// - Seiten aus website/seiten/ in die Vorlage website/vorlage/seite.html setzen,
//   Platzhalter {{firma.…}}, {{seite.…}}, {{symbol:…}}, {{baustein:…}}, {{> teil}}, <bild …> und <grafik …> ersetzen.
// - CSS minimieren und in jede Seite einbetten (keine zusätzliche Anfrage); sein Hash kommt in die
//   Content-Security-Policy, so ist kein anderes Stylesheet und kein Skript erlaubt.
// - Bilder und Schrift (Open Sans, selbst ausgeliefert, nichts von Google) mit Inhalts-Hash im Namen
//   kopieren (ein Jahr cachebar), Fotos als AVIF mit WebP als Rückfall. Dateinamen und Alt-Texte der Fotos
//   aus website/bildtexte.json, eigene Grafiken als SVG aus scripts/website-grafiken.js.
// - .htaccess (HTTPS, Weiterleitungen der alten WordPress-Adressen, Cache, Kompression, Sicherheit),
//   sitemap.xml (mit Fotos je Seite und echtem Änderungsdatum), robots.txt und das Formular (anfrage.php mit privat/einstellungen.php).
import { createHash } from 'node:crypto'
import { copyFileSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { execFileSync } from 'node:child_process'
import { createServer } from 'node:http'
import { dirname, extname, join, relative, resolve, sep } from 'node:path'
import { fileURLToPath } from 'node:url'
import { gzipSync } from 'node:zlib'
import { symbol } from '../website/vorlage/symbole.js'
import { GRAFIK_FASSUNGEN, GRAFIKEN, grafikSvg, svgMasse } from './website-grafiken.js'

const root = join(fileURLToPath(new URL('.', import.meta.url)), '..')
export const QUELLE = join(root, 'website')
export const ZIEL = join(root, 'dist-website')
export const MARKE = 'Website www.cleanos.at (statisch)'
const PLATZHALTER = /⟨[^⟩]*⟩/g
const IST_PLATZHALTER = /⟨[^⟩]*⟩/

export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
const wert = (obj, pfad) => pfad.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj)
const hash8 = (buf) => createHash('sha256').update(buf).digest('hex').slice(0, 8)

// ---------- Quellen lesen ----------

function dateienIn(dir, basis = dir) {
  if (!existsSync(dir)) return []
  const out = []
  for (const e of readdirSync(dir, { withFileTypes: true })) {
    const p = join(dir, e.name)
    if (e.isDirectory()) out.push(...dateienIn(p, basis))
    else if (e.isFile()) out.push(relative(basis, p).split(sep).join('/'))
  }
  return out.sort()
}

/** Adresse einer Seite aus ihrem Dateinamen: index.html → /, a/index.html → /a/, a/b.html → /a/b/, 404.html → /404.html */
export function adresseVon(datei) {
  if (datei === '404.html') return '/404.html'
  if (datei === 'index.html') return '/'
  if (datei.endsWith('/index.html')) return `/${datei.slice(0, -'index.html'.length)}`
  return `/${datei.slice(0, -'.html'.length)}/`
}
/** Datei im Bau zu einer Adresse */
export const dateiVon = (url) => (url.endsWith('/') ? `${url.slice(1)}index.html` : url.slice(1))

/** Kopf einer Seitendatei: <!--seite { … } --> */
export function leseSeite(text, datei = '') {
  const m = text.match(/^\s*<!--seite\s+([\s\S]*?)-->\s*/)
  if (!m) throw new Error(`${datei}: Am Anfang fehlt <!--seite { "titel": …, "beschreibung": … } -->`)
  let meta
  try {
    meta = JSON.parse(m[1])
  } catch (err) {
    throw new Error(`${datei}: Kopf ist kein gültiges JSON (${err.message})`)
  }
  for (const k of ['titel', 'beschreibung']) if (!meta[k]) throw new Error(`${datei}: Im Kopf fehlt „${k}“`)
  return { meta, html: text.slice(m[0].length) }
}

// ---------- Bürozeiten ----------
const WOCHE = [['Mo', 'Montag', 'Monday'], ['Di', 'Dienstag', 'Tuesday'], ['Mi', 'Mittwoch', 'Wednesday'], ['Do', 'Donnerstag', 'Thursday'], ['Fr', 'Freitag', 'Friday'], ['Sa', 'Samstag', 'Saturday'], ['So', 'Sonntag', 'Sunday']]

/** firma.json → oeffnungszeiten { "Mo": "08:00-17:00", … }: alle sieben Tage (ohne Eintrag geschlossen) und
 *  die Gruppen aufeinanderfolgender Tage mit gleichen Zeiten (Mo–Do 8–17 Uhr, Fr 8–14 Uhr) */
export function buerozeiten(eintrag) {
  if (!eintrag || typeof eintrag !== 'object' || Array.isArray(eintrag)) return { tage: [], gruppen: [] }
  for (const k of Object.keys(eintrag)) if (!WOCHE.some(([w]) => w === k)) throw new Error(`firma.json → oeffnungszeiten: unbekannter Tag „${k}“ (Mo Di Mi Do Fr Sa So)`)
  const tage = WOCHE.map(([k, name, en], nr) => {
    const z = eintrag[k]
    if (z == null || z === '') return { k, name, en, nr }
    const m = String(z).match(/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/)
    if (!m || +m[1] > 23 || +m[3] > 24 || +m[2] > 59 || +m[4] > 59 || +m[1] * 60 + +m[2] >= +m[3] * 60 + +m[4]) throw new Error(`firma.json → oeffnungszeiten.${k}: „${z}“ ist keine Zeit wie „08:00-17:00“`)
    return { k, name, en, nr, von: `${m[1].padStart(2, '0')}:${m[2]}`, bis: `${m[3].padStart(2, '0')}:${m[4]}` }
  })
  const gruppen = []
  for (const t of tage) {
    if (!t.von) continue
    const g = gruppen.at(-1)
    if (g && g.von === t.von && g.bis === t.bis && g.tage.at(-1).nr + 1 === t.nr) g.tage.push(t)
    else gruppen.push({ von: t.von, bis: t.bis, tage: [t] })
  }
  return { tage, gruppen }
}
const stunden = (z) => { const [h, m] = z.split(':'); return +h + +m / 60 }
// 08:00 → 8, 08:30 → 8.30 (so schreibt man Uhrzeiten in Österreich)
const uhr = (z) => { const [h, m] = z.split(':'); return `${+h}${m === '00' ? '' : `.${m}`}` }
const spanne = (g) => `${uhr(g.von)}–${uhr(g.bis)}${NB}Uhr`
const tageKurz = (g) => (g.tage.length > 1 ? `${g.tage[0].k}–${g.tage.at(-1).k}` : g.tage[0].k)
const tageLang = (g) => (g.tage.length > 1 ? `${g.tage[0].name} bis ${g.tage.at(-1).name}` : g.tage[0].name)
/** „Mo–Do 8–17 Uhr, Fr 8–14 Uhr“ */
export const zeitenKurz = (zeiten) => zeiten.gruppen.map((g) => `${tageKurz(g)}${NB}${spanne(g)}`).join(', ')

export function ladeQuellen(quelle = QUELLE) {
  const json = (p) => JSON.parse(readFileSync(join(quelle, p), 'utf8'))
  const firma = json('firma.json')
  firma.telefonLink = String(firma.telefon || '').replace(/[^\d+]/g, '')
  const teile = Object.fromEntries(dateienIn(join(quelle, 'vorlage', 'teile')).map((d) => [d.replace(/\.html$/, ''), readFileSync(join(quelle, 'vorlage', 'teile', d), 'utf8')]))
  const seiten = dateienIn(join(quelle, 'seiten'))
    .filter((d) => d.endsWith('.html'))
    .map((d) => ({ datei: d, url: adresseVon(d), ...leseSeite(readFileSync(join(quelle, 'seiten', d), 'utf8'), d) }))
  return {
    quelle,
    firma,
    leistungen: json('leistungen.json'),
    bilder: json('bilder/bilder.json'),
    bildtexte: json('bildtexte.json'),
    css: readFileSync(join(quelle, 'vorlage', 'stil.css'), 'utf8'),
    vorlage: readFileSync(join(quelle, 'vorlage', 'seite.html'), 'utf8'),
    teile,
    seiten,
  }
}

// ---------- Bausteine ----------

/** Symbole der Website (aus dem Logo, erzeugt von werkzeug/bilder.py): ohne Hash im Stammordner */
export const SYMBOLE = ['favicon.ico', 'icon-192.png', 'apple-touch-icon.png']

/** Bilder mit Hash im Namen: { 'held-wischen-640.avif': 'bilder/unterhaltsreinigung-buero-boden-wischen-640.1a2b3c4d.avif', … }
 *  Der Name auf der Website kommt aus bildtexte.json → datei (sprechend, für die Google-Bildersuche). */
export function bilderPlan(quelle, bildtexte = {}) {
  const dir = join(quelle, 'bilder')
  const fest = new Set(['bilder.json', ...SYMBOLE])
  const plan = {}
  for (const d of dateienIn(dir)) {
    if (fest.has(d)) continue
    const ext = extname(d)
    const m = /^(.+?)(-\d+)?$/.exec(d.slice(0, -ext.length))
    // Vorschaubild zum Teilen: Name des Fotos, aus dem es geschnitten ist (teilen-glas → glasfassade-reinigen-seil-vorschau)
    const teilen = /^teilen(?:-(.+))?$/.exec(m[1])
    const vonFoto = teilen && bildtexte[teilen[1] ? `held-${teilen[1]}` : 'held-start']?.datei
    // Ausschnitt für Handys im Hochformat: held-start-hoch → gebaeudereinigung-reinigungskraefte-eingang-hochformat
    const hoch = /^(.+)-hoch$/.exec(m[1])
    const vonHoch = hoch && bildtexte[hoch[1]]?.datei
    const name = vonFoto ? `${vonFoto}-vorschau` : vonHoch ? `${vonHoch}-hochformat` : bildtexte[m[1]]?.datei || m[1]
    if (!/^[a-z0-9-]+$/.test(name)) throw new Error(`bildtexte.json → ${m[1]}.datei: „${name}“ nur Kleinbuchstaben, Ziffern und Bindestrich`)
    plan[d] = `bilder/${name}${m[2] || ''}.${hash8(readFileSync(join(dir, d)))}${ext}`
  }
  return plan
}

/** Schriften mit Hash im Namen: { 'open-sans.woff2': 'schrift/open-sans.1a2b3c4d.woff2' } */
export function schriftPlan(quelle) {
  const dir = join(quelle, 'schrift')
  const plan = {}
  for (const d of dateienIn(dir).filter((d) => d.endsWith('.woff2'))) plan[d] = `schrift/${d.slice(0, -'.woff2'.length)}.${hash8(readFileSync(join(dir, d)))}.woff2`
  return plan
}

/** {{schrift:open-sans.woff2}} im CSS durch die Adresse mit Hash ersetzen */
export function schriftenEinsetzen(css, plan) {
  return css.replace(/\{\{schrift:([a-z0-9.-]+)\}\}/g, (_, d) => {
    if (!plan[d]) throw new Error(`Schrift ${d} fehlt in website/schrift/`)
    return `/${plan[d]}`
  })
}

function bildPfad(ctx, datei) {
  const p = ctx.plan[datei]
  if (!p) throw new Error(`Bild ${datei} fehlt in website/bilder/ (website/werkzeug/bilder.py laufen lassen)`)
  return `/${p}`
}

/** Fotos über die ganze Breite (oben und am Seitenende): auf dem Handy hochkant mit object-fit: cover beschnitten,
 *  dort ist das Foto etwa 2½-mal so breit wie der Bildschirm. Mit 100vw wäre es auf Handys unscharf. */
// Bildausschnitt der Kopffotos, wenn nur ein schmaler Streifen zu sehen ist (Handy, Tablet hochkant):
// Prozent von links (Klasse .fokus-70 usw. in stil.css), damit Gesicht oder Motiv im Bild bleiben.
// Steht in website/werkzeug/bilder.py (HOCHKANT_FOKUS) und kommt über bilder.json → hoch.fokus,
// weil der quadratische Handy-Ausschnitt mit genau diesem Fokus geschnitten ist.
// Handys im Hochformat: Das Kopffoto ist dort höchstens so breit wie hoch (siehe .held/.seitenkopf in stil.css),
// also reicht der quadratische Ausschnitt. Bei breiteren Fenstern bleibt es beim ganzen Foto.
export const HOCHKANT = '(max-width: 540px) and (max-aspect-ratio: 3/4)'
export const GROESSEN_KOPF = '(max-width: 760px) 250vw, (max-width: 1100px) and (orientation: portrait) 200vw, 100vw'

/** <bild name="team" alt="…" groessen="(min-width: 900px) 50vw, 100vw"> → <picture> mit AVIF und WebP */
export function bildHtml(ctx, attr) {
  const info = ctx.bilder[attr.name]
  if (!info) throw new Error(`<bild name="${attr.name}">: unbekanntes Bild (website/bilder/bilder.json)`)
  // alt="" = reine Zierde; ohne alt gilt der Text aus bildtexte.json
  const alt = attr.alt ?? ctx.bildtexte?.[attr.name]?.alt
  if (alt == null) throw new Error(`<bild name="${attr.name}">: alt fehlt (in website/bildtexte.json eintragen; leer nur bei reiner Zierde: alt="")`)
  const [vb, vh] = info.verhaeltnis
  const breiten = info.breiten
  const mitte = breiten[Math.min(1, breiten.length - 1)]
  const hoehe = Math.round((vh * mitte) / vb)
  const sizes = attr.groessen || '100vw'
  const set = (ext) => breiten.map((b) => `${bildPfad(ctx, `${attr.name}-${b}.${ext}`)} ${b}w`).join(', ')
  const laden = 'sofort' in attr ? ' fetchpriority="high"' : ' loading="lazy"'
  const klasse = attr.klasse ? ` class="${esc(attr.klasse)}"` : ''
  const img = `<img src="${bildPfad(ctx, `${attr.name}-${mitte}.webp`)}" srcset="${set('webp')}" sizes="${esc(sizes)}" width="${mitte}" height="${hoehe}" alt="${esc(alt)}"${laden} decoding="async"${klasse}>`
  return `<picture>${hochkantQuellen(ctx, attr, info)}<source type="image/avif" srcset="${set('avif')}" sizes="${esc(sizes)}">${img}</picture>`
}

/** hoch="100vh": für Handys im Hochformat der quadratische Ausschnitt (bilder.json → hoch), so breit wie das Foto hoch ist */
function hochkantQuellen(ctx, attr, info) {
  if (!('hoch' in attr)) return ''
  if (!info.hoch) throw new Error(`<bild name="${attr.name}" hoch>: kein Hochformat-Ausschnitt (website/werkzeug/bilder.py → hochkant)`)
  const fokus = Number(/\bfokus-(\d+)/.exec(attr.klasse || '')?.[1] ?? 50)
  if (fokus !== info.hoch.fokus) throw new Error(`<bild name="${attr.name}">: Fokus ${fokus} passt nicht zum Hochformat-Ausschnitt (Fokus ${info.hoch.fokus}); in website/werkzeug/bilder.py → HOCHKANT_FOKUS ändern und bilder.hochkant laufen lassen`)
  const b = info.hoch.breiten
  const set = (ext) => b.map((x) => `${bildPfad(ctx, `${attr.name}-hoch-${x}.${ext}`)} ${x}w`).join(', ')
  const gross = b.at(-1)
  return ['avif', 'webp'].map((ext) => `<source media="${HOCHKANT}" type="image/${ext}" srcset="${set(ext)}" sizes="${esc(attr.hoch || '100vh')}" width="${gross}" height="${gross}">`).join('')
}

/** Grafiken aus scripts/website-grafiken.js: { name: { breit: { pfad, b, h, svg }, schmal: { … } } } */
export function grafikPlan() {
  const plan = {}
  for (const name of Object.keys(GRAFIKEN)) {
    plan[name] = {}
    for (const fassung of Object.keys(GRAFIK_FASSUNGEN)) {
      const svg = grafikSvg(name, fassung)
      const [b, h] = svgMasse(svg)
      plan[name][fassung] = { pfad: `grafiken/${name}${fassung === 'breit' ? '' : `-${fassung}`}.${hash8(svg)}.svg`, b, h, svg }
    }
  }
  return plan
}

/** <grafik name="…"> → <figure> mit Handy- und PC-Fassung, Alt-Text, Bildunterschrift und Quelle; mit "tabelle" auch die Zahlen */
export function grafikHtml(ctx, attr) {
  const g = GRAFIKEN[attr.name]
  const p = ctx.grafiken?.[attr.name]
  if (!g || !p) throw new Error(`<grafik name="${attr.name}">: unbekannte Grafik (scripts/website-grafiken.js)`)
  const { breit, schmal } = p
  const quelle = g.quelle ? ` <span class="quelle">Quelle: <a href="${esc(g.quelle[1])}">${esc(g.quelle[0])}</a></span>` : ''
  const tabelle = 'tabelle' in attr && g.tabelle ? `\n<details class="zahlen"><summary>Die Werte als Tabelle</summary>${g.tabelle()}</details>` : ''
  return `<figure class="grafik"><picture><source media="(max-width: 640px)" srcset="/${schmal.pfad}" width="${schmal.b}" height="${schmal.h}"><img src="/${breit.pfad}" width="${breit.b}" height="${breit.h}" alt="${esc(g.alt)}" loading="lazy" decoding="async"></picture><figcaption>${esc(g.unterschrift)}${quelle}</figcaption></figure>${tabelle}`
}

/** Grafiken einer Seite als ImageObject (eigene Werke: Urheber und Rechte bei Cleanos) */
function grafikDaten(ctx, seite) {
  const { firma } = ctx
  return [...seite.html.matchAll(/<grafik\s+name="([^"]+)"/g)].map(([, name]) => {
    const g = GRAFIKEN[name]
    const { pfad, b, h } = ctx.grafiken[name].breit
    const url = `${firma.domain}/${pfad}`
    return { '@type': 'ImageObject', contentUrl: url, url, name: g.titel, caption: g.unterschrift, description: g.alt, width: b, height: h, encodingFormat: 'image/svg+xml', creator: { '@type': 'Organization', name: firma.name, url: `${firma.domain}/` }, creditText: firma.name, copyrightNotice: `© ${firma.name}` }
  })
}

function attribute(text) {
  const attr = {}
  for (const m of text.matchAll(/([a-z-]+)(?:="([^"]*)")?/g)) attr[m[1]] = m[2] ?? ''
  return attr
}

function minimiereHtml(html) {
  return html
    .replace(/<!--(?!\[)[\s\S]*?-->/g, '')
    .replace(/\n\s+/g, '\n')
    .replace(/\n{2,}/g, '\n')
    .trim()
}

function minimiereCssEinfach(css) {
  return css
    .replace(/\/\*[\s\S]*?\*\//g, '')
    .replace(/\s+/g, ' ')
    .replace(/\s*([{};,>])\s*/g, '$1')
    .replace(/:\s+/g, ':')
    .replace(/;}/g, '}')
    .trim()
}

async function minimiereCss(css) {
  try {
    const { transform } = await import('esbuild')
    const r = await transform(css, { loader: 'css', minify: true, target: ['chrome100', 'safari15', 'firefox100'] })
    return r.code.trim()
  } catch {
    return minimiereCssEinfach(css)
  }
}

// ---------- Sofort-Navigation ----------
// Speculation Rules: Zeigt jemand auf einen Link zu einer eigenen Seite (am Handy: Finger drauf), lädt der Browser
// sie schon im Hintergrund fertig; der Klick öffnet sie dann ohne Wartezeit. Kein JavaScript: die CSP erlaubt
// mit 'inline-speculation-rules' nur genau diese Regeln. Browser ohne Unterstützung laden ganz normal.
export const SOFORT = {
  prerender: [{ where: { and: [{ href_matches: '/*' }, { not: { href_matches: ['/anfrage.php', '/privat/*', '/bewertung/*'] } }] }, eagerness: 'moderate' }],
}

// ---------- CSS je Seite ----------
// stil.css hat Blöcke „/* nur mit: .a .b */ … /* ende */“: Sie kommen nur in Seiten, in denen eine dieser
// Klassen vorkommt (Formulare, Team, Startseiten-Kästen, Grafiken …). Die Reihenfolge bleibt wie in der Datei.
const CSS_BLOCK = /\/\* nur mit: ([^*]+?) \*\/([\s\S]*?)\/\* ende \*\//g
export const CSS_MARKE = '/*@css@*/'

/** stil.css in Teile zerlegen: { text } immer, { wenn: [Klassen], text } nur auf passenden Seiten */
export function cssTeile(css) {
  const teile = []
  let pos = 0
  for (const m of css.matchAll(CSS_BLOCK)) {
    const wenn = m[1].trim().split(/\s+/).map((k) => k.replace(/^\./, ''))
    // jede Regel im Block muss eine der Klassen brauchen, sonst fehlte sie auf Seiten ohne diese Klassen
    const ohneKommentar = m[2].replace(/\/\*[\s\S]*?\*\//g, '')
    for (const [, sel] of ohneKommentar.matchAll(/([^{}]+)\{/g)) {
      if (sel.trim().startsWith('@') || /^\s*(from|to|\d+%)(\s*,\s*(from|to|\d+%))*\s*$/.test(sel)) continue
      for (const einzeln of sel.split(/,(?![^(]*\))/)) {
        if (!wenn.some((k) => new RegExp(`\\.${k}(?![\\w-])`).test(einzeln))) throw new Error(`stil.css: „${einzeln.trim()}“ steht im Block „nur mit: ${m[1].trim()}“, braucht aber keine dieser Klassen`)
      }
    }
    teile.push({ text: css.slice(pos, m.index) }, { wenn, text: m[2] })
    pos = m.index + m[0].length
  }
  teile.push({ text: css.slice(pos) })
  if (teile.some((t) => /nur mit:|\/\* ende \*\//.test(t.text))) throw new Error('stil.css: „nur mit:“ und „ende“ passen nicht zusammen (verschachtelt?)')
  return teile
}

/** alle Klassen, die in einer Seite vorkommen */
export const klassenIn = (html) => new Set([...html.matchAll(/\bclass="([^"]*)"/g)].flatMap((m) => m[1].split(/\s+/)).filter(Boolean))

/** CSS-Lieferant für den Bau: je Auswahl von Blöcken einmal minimiert, mit Hash für die CSP */
function cssLieferant(css) {
  const teile = cssTeile(css)
  const fertig = new Map()
  return async (klassen) => {
    const auswahl = teile.map((t) => !t.wenn || !klassen || t.wenn.some((k) => klassen.has(k)))
    const schluessel = auswahl.map(Number).join('')
    if (!fertig.has(schluessel)) {
      const min = await minimiereCss(teile.filter((_, i) => auswahl[i]).map((t) => t.text).join(''))
      fertig.set(schluessel, { min, hash: `sha256-${createHash('sha256').update(min).digest('base64')}` })
    }
    return fertig.get(schluessel)
  }
}

const jahr = () => new Date().getFullYear()

/** Lesbarer Name eines Firmenprofils aus seiner Adresse */
/** Link zur Google-Bewertung (firma.json → bewertung): leer oder ein sicherer https-Link für die .htaccess */
const BEWERTUNG_LINK = /^https:\/\/[a-z0-9-]+(\.[a-z0-9-]+)+\/[A-Za-z0-9\-._~/?=&+]*$/
export function bewertungsLink(firma) {
  const link = String(firma?.bewertung || '').trim()
  if (link && !BEWERTUNG_LINK.test(link)) throw new Error(`firma.json → bewertung: „${link}“ ist kein gültiger Link (https://…, ohne Leerzeichen, Anführungszeichen, % oder $)`)
  return link
}

/** Ziel von /bewertung/ (QR-Code der Bewertungskarte): immer Google, nie eine eigene Bewertung. Mit dem Link aus
 *  firma.json → bewertung direkt das Bewertungsfenster, sonst der Eintrag in Google Maps (dort „Rezensionen“) */
export function googleBewertung(firma) {
  const suche = `${firma.name} ${firma.adresse.plz} ${firma.adresse.ort}`.replace(/[^A-Za-z0-9 ]/g, '').trim().replace(/ +/g, '+')
  return bewertungsLink(firma) || `https://www.google.com/maps/search/?api=1&query=${suche}`
}

export function profilName(url) {
  const host = new URL(url).host.replace(/^www\./, '')
  if (/(^|\.)google\.|goo\.gl$|g\.page$/.test(host)) return 'Google'
  return { 'facebook.com': 'Facebook', 'instagram.com': 'Instagram', 'linkedin.com': 'LinkedIn', 'youtube.com': 'YouTube', 'tiktok.com': 'TikTok' }[host] || host
}

function bausteine(ctx, seite) {
  const { firma, leistungen } = ctx
  const aktiv = (key) => (seite.meta.nav === key ? ' aria-current="page"' : '')
  const karte = (l) => {
    const bild = l.bild
      ? bildHtml(ctx, { name: l.bild, groessen: '(min-width: 1150px) 360px, (min-width: 700px) 45vw, 100vw' })
      : `<div class="bildersatz">${symbol(l.symbol)}</div>`
    return `<article class="karte">${bild}<div class="inhalt"><h3>${esc(l.titel)}</h3><p>${esc(l.kurz)}</p><a class="mehr" href="${l.pfad}">Mehr erfahren<span class="unsichtbar"> über ${esc(l.titel)}</span>${symbol('pfeil')}</a></div></article>`
  }
  const breadcrumb = () => {
    if (!seite.meta.pfad) return []
    // "pfadTitel": kürzerer Name für die Brotkrumen, wenn der Titel lang ist (am Handy sonst drei Zeilen)
    return [['Start', '/'], ...seite.meta.pfad, [seite.meta.pfadTitel ?? seite.meta.titel, seite.url]]
  }
  const regionen = firma.regionen || []
  const zeiten = buerozeiten(firma.oeffnungszeiten)
  const orte = firma.einsatzorte || {}
  // Einsatzgebiet für Suchmaschinen: der Bezirk Tennengau und jeder Ort einzeln
  const gebiet = [
    ...(orte.tennengau?.length ? [{ '@type': 'AdministrativeArea', name: 'Tennengau (Bezirk Hallein)' }] : []),
    ...[...(orte.salzburg || []), ...(orte.tennengau || [])].map((o) => ({ '@type': 'City', name: o.replace(/^Stadt /, '') })),
  ]
  const firmaKurz = { '@type': 'LocalBusiness', '@id': `${firma.domain}/#firma`, name: firma.name, telephone: firma.telefon, address: { '@type': 'PostalAddress', streetAddress: firma.adresse.strasse, postalCode: firma.adresse.plz, addressLocality: firma.adresse.ort, addressCountry: 'AT' } }
  const leistung = leistungen.find((l) => l.pfad === seite.url)
  const [logoB, logoH] = ctx.bilder.logo.verhaeltnis
  const logoBreite = Math.max(...ctx.bilder.logo.breiten)
  const logoDaten = { '@type': 'ImageObject', url: `${firma.domain}${bildPfad(ctx, `logo-${logoBreite}.png`)}`, width: logoBreite, height: Math.round((logoBreite * logoH) / logoB) }
  const jsonld = []
  if (seite.meta.firmendaten) {
    const a = firma.adresse
    const daten = {
      '@context': 'https://schema.org',
      '@type': 'LocalBusiness',
      '@id': `${firma.domain}/#firma`,
      name: firma.name,
      description: `${firma.slogan} in ${firma.einsatzgebiet}`,
      url: `${firma.domain}/`,
      logo: logoDaten,
      image: [`${firma.domain}${bildPfad(ctx, 'teilen.jpg')}`, fotoVoll(ctx, 'held-start')],
      telephone: firma.telefon,
      email: firma.email,
      address: { '@type': 'PostalAddress', streetAddress: a.strasse, postalCode: a.plz, addressLocality: a.ort, addressCountry: 'AT' },
      areaServed: gebiet.length ? gebiet : firma.einsatzgebiet,
      sameAs: firma.profile?.length ? firma.profile : undefined,
      slogan: firma.slogan,
      foundingDate: String(firma.gegruendet || ''),
      numberOfEmployees: firma.mitarbeitende ? { '@type': 'QuantitativeValue', value: firma.mitarbeitende } : undefined,
      knowsAbout: leistungen.map((l) => l.titel),
      founder: firma.gruender ? { '@type': 'Person', name: firma.gruender } : undefined,
      vatID: firma.recht?.uid,
      hasMap: a.karte,
      openingHoursSpecification: zeiten.gruppen.length ? zeiten.gruppen.map((g) => ({ '@type': 'OpeningHoursSpecification', dayOfWeek: g.tage.map((d) => `https://schema.org/${d.en}`), opens: g.von, closes: g.bis })) : undefined,
      makesOffer: leistungen.map((l) => ({ '@type': 'Offer', itemOffered: { '@type': 'Service', name: l.titel, url: `${firma.domain}${l.pfad}` } })),
    }
    // leere und noch offene Angaben (⟨…⟩) nicht an Suchmaschinen geben
    jsonld.push(JSON.parse(JSON.stringify(daten, (k, v) => (typeof v === 'string' && (v === '' || IST_PLATZHALTER.test(v)) ? undefined : v))))
  }
  // Seite einer Leistung: Dienstleistung mit Anbieter und Einsatzgebiet
  if (leistung) {
    jsonld.push({
      '@context': 'https://schema.org',
      '@type': 'Service',
      name: leistung.titel,
      serviceType: leistung.titel,
      description: seite.meta.beschreibung,
      url: `${firma.domain}${leistung.pfad}`,
      image: fotoVoll(ctx, heldName(seite)),
      provider: firmaKurz,
      areaServed: gebiet.length ? gebiet : firma.einsatzgebiet,
    })
  }
  // Ratgeber-Artikel: Datum, Herausgeber und Bild für Suchmaschinen und KI-Suchen
  const artikel = seite.meta.artikel
  if (artikel) {
    jsonld.push({
      '@context': 'https://schema.org',
      '@type': 'Article',
      headline: artikel.ueberschrift || seite.meta.titel,
      description: seite.meta.beschreibung,
      datePublished: artikel.veroeffentlicht,
      dateModified: artikel.geaendert || artikel.veroeffentlicht,
      inLanguage: 'de-AT',
      mainEntityOfPage: `${firma.domain}${seite.url}`,
      image: [fotoVoll(ctx, heldName(seite)), `${firma.domain}${bildPfad(ctx, teilenDatei(ctx, seite))}`, ...grafikDaten(ctx, seite)],
      author: { '@type': 'Organization', '@id': `${firma.domain}/#firma`, name: firma.name, url: `${firma.domain}/` },
      publisher: { '@type': 'Organization', name: firma.name, logo: logoDaten },
    })
  }
  // Ratgeber-Übersicht: alle Artikel als Liste
  if (seite.url === '/ratgeber/') {
    const liste = artikelListe(ctx)
    jsonld.push({
      '@context': 'https://schema.org',
      '@type': 'CollectionPage',
      name: seite.meta.vollerTitel || seite.meta.titel,
      description: seite.meta.beschreibung,
      url: `${firma.domain}${seite.url}`,
      inLanguage: 'de-AT',
      publisher: { '@type': 'Organization', '@id': `${firma.domain}/#firma`, name: firma.name },
      mainEntity: {
        '@type': 'ItemList',
        numberOfItems: liste.length,
        itemListElement: liste.map((a, i) => ({ '@type': 'ListItem', position: i + 1, name: a.meta.artikel.ueberschrift || a.meta.titel, url: `${firma.domain}${a.url}` })),
      },
    })
  }
  const pfad = breadcrumb()
  if (pfad.length) {
    jsonld.push({
      '@context': 'https://schema.org',
      '@type': 'BreadcrumbList',
      itemListElement: pfad.map(([name, url], i) => ({ '@type': 'ListItem', position: i + 1, name, item: `${firma.domain}${url}` })),
    })
  }
  const nav = [
    ['leistungen', '/leistungen/', 'Leistungen'],
    ['unternehmen', '/unternehmen/', 'Unternehmen'],
    ['ratgeber', '/ratgeber/', 'Ratgeber'],
    ['karriere', '/karriere/', 'Karriere'],
    ['kontakt', '/kontakt/', 'Kontakt'],
  ]
  const zahl = (dd, dt) => `<div><dt>${esc(dt)}</dt><dd>${esc(dd)}</dd></div>`
  return {
    css: () => ctx.cssMin,
    sofort: () => `<script type="speculationrules">${JSON.stringify(SOFORT)}</script>`,
    kanonisch: () => (seite.meta.noindex ? '' : `<link rel="canonical" href="${esc(seite.voll)}">`),
    jsonld: () => jsonld.map((j) => `<script type="application/ld+json">${JSON.stringify(j).replace(/</g, '\\u003c')}</script>`).join('\n'),
    schriftVorladen: () => `<link rel="preload" href="/${ctx.schriften['open-sans.woff2']}" as="font" type="font/woff2" crossorigin>`,
    // das ganze Logo wie auf der bisherigen Website (Dach, Tropfen, Schriftzug und Unterzeile)
    logoKopf: () => {
      const [b, h] = ctx.bilder.logo.verhaeltnis
      const [k, g] = ctx.bilder.logo.breiten
      return `<img src="${bildPfad(ctx, `logo-${k}.png`)}" srcset="${bildPfad(ctx, `logo-${k}.png`)} ${k}w, ${bildPfad(ctx, `logo-${g}.png`)} ${g}w" sizes="(max-width: 760px) 150px, 240px" width="240" height="${Math.round((240 * h) / b)}" alt="${esc(firma.kurzname)} – ${esc(firma.slogan)}" fetchpriority="high">`
    },
    // großes Foto oben auf der Seite (website/bilder/bilder.json, Name im Kopf der Seite: "held"); alt aus bildtexte.json
    heldBild: () => {
      const name = seite.meta.held ?? 'held-wasser'
      // Ausschnitt am Handy (schmaler Streifen): Prozent von links, aus bilder.json → hoch.fokus
      const fokus = ctx.bilder[name]?.hoch?.fokus
      const klasse = fokus && fokus !== 50 ? `fokus-${fokus}` : ''
      // Seitenkopf am Handy: mindestens min(34rem, 78vh) hoch (stil.css), so breit ist dort der Ausschnitt
      return name ? bildHtml(ctx, { name, groessen: GROESSEN_KOPF, sofort: '', klasse, hoch: '78vh' }) : ''
    },
    heldKnopf: () => {
      if (seite.meta.heldKnopf === false) return ''
      // Leistungsseiten haben das Anfrageformular selbst, der Knopf springt dorthin
      const [text, href] = seite.meta.heldKnopf || ['Kontaktieren Sie uns!', leistung ? '#anfrage' : '/kontakt/#anfrage']
      return `<a class="knopf pille" href="${esc(href)}">${esc(text)}</a>`
    },
    menueSymbole: () => `<span class="s-auf">${symbol('menue')}</span><span class="s-zu">${symbol('schliessen')}</span>`,
    // Menü: „Leistungen“ und „Einsatzgebiet“ klappen auf (details/summary, ohne JavaScript);
    // die Gruppe der aktuellen Seite ist offen
    menue: () => {
      const unter = (href, text) => `<a class="unter" href="${href}"${seite.url === href ? ' aria-current="page"' : ''}>${esc(text)}</a>`
      const gruppe = (titel, offen, links) => `<details class="gruppe"${offen ? ' open' : ''}><summary${offen ? ' class="aktiv"' : ''}>${titel}</summary>${links}</details>`
      const leistungsGruppe = gruppe('Leistungen', seite.meta.nav === 'leistungen', unter('/leistungen/', 'Alle Leistungen im Überblick') + leistungen.map((l) => unter(l.pfad, l.titel)).join(''))
      const gebiete = regionen.length
        ? gruppe('Einsatzgebiet', regionen.some((r) => r.pfad === seite.url), regionen.map((r) => unter(r.pfad, `Gebäudereinigung ${r.name}`)).join(''))
        : ''
      return `<nav aria-label="Menü"><a href="/"${aktiv('start')}>Start</a>${nav
        .map(([k, href, text]) => (k === 'leistungen' ? leistungsGruppe + gebiete : `<a href="${href}"${aktiv(k)}>${text}</a>`))
        .join('')}<a class="knopf" href="/kontakt/#anfrage">Kontaktieren Sie uns!</a><p><a href="tel:${firma.telefonLink}">${symbol('telefon')}${esc(firma.telefon)}</a><a href="mailto:${esc(firma.email)}">${symbol('mail')}${esc(firma.email)}</a></p></nav>`
    },
    fussRegionen: () => `<ul>${regionen.map((r) => `<li><a href="${r.pfad}">Gebäudereinigung ${esc(r.name)}</a></li>`).join('')}</ul>`,
    fussProfile: () => (firma.profile?.length ? `<p class="profile">${firma.profile.map((u) => `<a href="${esc(u)}" rel="noopener">${esc(profilName(u))}</a>`).join(' · ')}</p>` : ''),
    // /bewertung/: Knopf zu Google – direkt ins Bewertungsfenster oder (ohne eingetragenen Link) zum Eintrag in Google Maps
    bewertung: () =>
      `<div class="knoepfe"><a class="knopf" href="${esc(googleBewertung(firma))}" rel="noopener">Auf Google bewerten</a></div><p>${
        bewertungsLink(firma) ? 'Der Knopf öffnet das Bewertungsfenster von Google.' : 'Der Knopf öffnet unseren Eintrag in Google Maps. Dort vergeben Sie unter „Rezensionen“ Ihre Sterne.'
      } Zum Schreiben brauchen Sie ein Google-Konto.</p>`,
    fussLeistungen: () => `<ul>${leistungen.map((l) => `<li><a href="${l.pfad}">${esc(l.titel)}</a></li>`).join('')}</ul>`,
    jahr: () => String(jahr()),
    meisterZeile: () => (firma.meisterbetrieb ? '<br>Meisterbetrieb' : ''),
    leistungenKarten: () => `<div class="raster">${leistungen.map(karte).join('')}</div>`,
    // Startseite: je Gebiet eine Kachel mit Link auf die Seite des Gebiets
    regionenKarten: () =>
      `<div class="raster drei regionen">${regionen
        .map((r) => `<article class="kachel region"><h3>${symbol('ort')}<a href="${r.pfad}">Gebäudereinigung ${esc(r.name)}</a></h3><p>${esc(r.kurz)}</p></article>`)
        .join('')}</div>`,
    // Seite eines Gebiets: alle Leistungen kurz, mit Link
    leistungenKurz: () => `<ul class="liste">${leistungen.map((l) => `<li><a href="${l.pfad}"><strong>${esc(l.titel)}</strong><span>${esc(l.kurz)}</span></a></li>`).join('')}</ul>`,
    orteTennengau: () => `<ul class="orte">${(orte.tennengau || []).map((o) => `<li>${esc(o)}</li>`).join('')}</ul>`,
    orteSalzburg: () => `<ul class="orte">${(orte.salzburg || []).map((o) => `<li>${esc(o)}</li>`).join('')}</ul>`,
    // Seite einer Leistung: Einsatzgebiet mit Links auf die Gebiete
    einsatzgebiet: () => {
      if (!leistung || !regionen.length) return ''
      const beispiele = [...(orte.salzburg || []).slice(1, 3), ...(orte.tennengau || []).filter((o) => ['Kuchl', 'Golling an der Salzach', 'Abtenau'].includes(o))]
      return `<section class="abschnitt salbei einsatz"><div class="huelle"><div class="kopfzeile"><h2>${esc(leistung.titel)} in ${esc(firma.einsatzgebiet)}</h2><p>Von unserem Firmensitz in ${esc(firma.adresse.ort)} aus sind wir in der Stadt Salzburg und im ganzen Tennengau im Einsatz${beispiele.length ? `, zum Beispiel in ${esc(beispiele.slice(0, -1).join(', '))} und ${esc(beispiele.at(-1))}` : ''}.</p></div><ul class="gebiete">${regionen.map((r) => `<li><a href="${r.pfad}">${symbol('ort')}Gebäudereinigung ${esc(r.name)}</a></li>`).join('')}</ul></div></section>`
    },
    // Ratgeber: alle Artikel als Kacheln (Seiten mit "artikel" im Kopf, Reihenfolge nach artikel.nr)
    ratgeberKarten: () =>
      `<div class="raster drei regionen">${artikelListe(ctx)
        .map((a) => `<article class="kachel region"><h3>${symbol(a.meta.artikel.symbol || 'pfeil')}<a href="${a.url}">${esc(a.meta.artikel.ueberschrift || a.meta.titel)}</a></h3><p>${esc(a.meta.artikel.kurz)}</p></article>`)
        .join('')}</div>`,
    artikelStand: () => {
      const a = seite.meta.artikel
      const tag = a.geaendert || a.veroeffentlicht
      return `<p class="leise stand">Stand: <time datetime="${esc(tag)}">${esc(datumLang(tag))}</time> · ${esc(firma.name)}, Meisterbetrieb für Gebäudereinigung in ${esc(firma.adresse.ort)}</p>`
    },
    // Unternehmen: die wichtigsten Fakten auf einen Blick (für Leser, Suchmaschinen und KI-Suchen gleich)
    steckbrief: () => {
      const r = firma.recht || {}
      const a = firma.adresse
      const tennengau = orte.tennengau?.length ? ` und alle ${orte.tennengau.length} Gemeinden des Tennengaus (Bezirk ${esc(a.ort)})` : ''
      const zeilen = [
        ['Firma', esc(firma.name)],
        ['Sitz', `${esc(a.strasse)}, ${esc(a.plz)} ${esc(a.ort)}, ${esc(a.land)}`],
        ['Gegründet', esc(firma.gegruendet)],
        ['Geschäftsführung', esc(r.geschaeftsfuehrung)],
        ['Mitarbeitende', esc(firma.mitarbeitende)],
        ['Gewerbe', esc(r.gewerbe)],
        ['Leistungen', leistungen.map((l) => `<a href="${l.pfad}">${esc(l.titel)}</a>`).join(', ')],
        ['Einsatzgebiet', `${esc((orte.salzburg || []).join(', '))}${tennengau}`],
        ['Firmenbuch', [r.firmenbuchnummer, r.firmenbuchgericht].filter(Boolean).map(esc).join(', ')],
        ['Kontakt', `<a href="tel:${firma.telefonLink}">${esc(firma.telefon)}</a>, <a href="mailto:${esc(firma.email)}">${esc(firma.email)}</a>`],
      ].filter(([, w]) => w)
      return `<dl class="daten">${zeilen.map(([k, w]) => `<dt>${k}</dt><dd>${w}</dd>`).join('')}</dl>`
    },
    weitereLeistungen: () => `<div class="raster drei">${leistungen.filter((l) => l.pfad !== seite.url).slice(0, 3).map(karte).join('')}</div>`,
    pfad: () =>
      pfad.length
        ? `<nav class="pfad" aria-label="Sie sind hier"><ol>${pfad.map(([name, url], i) => (i === pfad.length - 1 ? `<li aria-current="page">${esc(name)}</li>` : `<li><a href="${url}">${esc(name)}</a></li>`)).join('')}</ol></nav>`
        : '',
    zahlen: () =>
      `<dl class="zahlen">${[
        firma.gegruendet ? zahl(`seit ${firma.gegruendet}`, 'für unsere Kunden im Einsatz') : '',
        firma.mitarbeitende ? zahl(String(firma.mitarbeitende), 'Mitarbeiterinnen und Mitarbeiter') : '',
        firma.meisterbetrieb ? zahl('Meisterbetrieb', 'Gebäudereinigung mit Meisterprüfung') : '',
        zahl('24/7', 'Notrufnummer für betreute Häuser'),
      ].join('')}</dl>`,
    team: () =>
      `<div class="team">${firma.team
        .map((p) => {
          const bild = p.bild
            ? bildHtml(ctx, { name: p.bild, alt: `Porträt ${p.name}`, groessen: '(min-width: 1100px) 280px, (min-width: 540px) 50vw, 100vw' })
            : `<div class="initialen" aria-hidden="true">${esc(
                p.name
                  .split(/[\s-]+/)
                  .map((w) => w[0])
                  .slice(0, 2)
                  .join(''),
              )}</div>`
          return `<article class="person">${bild}<div><h3>${esc(p.name)}</h3><p>${esc(p.rolle)}</p><a href="mailto:${esc(p.email)}">${esc(p.email)}</a><a href="tel:${firma.telefonLink}">${esc(firma.telefon)}</a></div></article>`
        })
        .join('')}</div>`,
    stellen: () => {
      const stellen = firma.stellen || []
      if (!stellen.length) return ''
      for (const s of stellen) if (!s.gehalt) throw new Error(`Stelle „${s.titel}“: gehalt fehlt (KV-Mindestentgelt und Überzahlungsbereitschaft, § 9 Abs. 2 GlBG)`)
      return `<div class="abstand-oben"><h2>Offene Stellen</h2><div class="raster">${stellen
        .map((s) => `<article class="kachel"><h3>${symbol('team')}${esc(s.titel)}</h3><p class="leise">${esc([s.ort, s.umfang].filter(Boolean).join(' · '))}</p><p>${esc(s.text)}</p><p class="klein leise">${esc(s.gehalt)}</p></article>`)
        .join('')}</div></div>`
    },
    // auf einer Leistungsseite ist diese Leistung schon angehakt
    leistungAuswahl: () => `<div class="wahl">${leistungen.map((l) => `<label><input type="checkbox" name="leistungen[]" value="${esc(l.titel)}"${l.pfad === leistung?.pfad ? ' checked' : ''}>${esc(l.titel)}</label>`).join('')}</div>`,
    // von welcher Seite die Anfrage kommt (steht in der Mail)
    herkunft: () => `<input type="hidden" name="seite" value="${esc(seite.url)}">`,
    adresseZeile: () => esc(`${firma.adresse.strasse}, ${firma.adresse.plz} ${firma.adresse.ort}`),
    // Bürozeiten neben Telefon und E-Mail (Kontakt, Leistungsseiten, Knopf unten rechts)
    oeffnungszeiten: () => (zeiten.gruppen.length ? `<p>${symbol('uhr')}<span>${zeiten.gruppen.map((g) => `${tageLang(g)} ${spanne(g)}`).join('<br>')}<br><span class="leise">Bürozeiten</span></span></p>` : ''),
    zeitenKurz: () => zeitenKurz(zeiten),
    fussZeiten: () => (zeiten.gruppen.length ? `<p>Bürozeiten<br>${zeiten.gruppen.map((g) => `${tageKurz(g)}${NB}${spanne(g)}`).join('<br>')}</p>` : ''),
    // Woche als Tabelle mit Balken: wann das Büro besetzt ist (Achse 6 bis 18 Uhr, bei längeren Zeiten breiter)
    woche: () => {
      if (!zeiten.gruppen.length) return ''
      const offen = zeiten.tage.filter((d) => d.von)
      const start = Math.min(6, Math.floor(Math.min(...offen.map((d) => stunden(d.von)))))
      const ende = start + 3 * Math.ceil((Math.max(18, Math.ceil(Math.max(...offen.map((d) => stunden(d.bis))))) - start) / 3)
      const breite = ende - start
      const zeile = (d) =>
        `<tr${d.von ? '' : ' class="zu"'}><th scope="row">${d.name}</th><td class="balken"><svg viewBox="0 0 ${breite} 1" preserveAspectRatio="none" aria-hidden="true">${d.von ? `<rect x="${+(stunden(d.von) - start).toFixed(3)}" width="${+(stunden(d.bis) - stunden(d.von)).toFixed(3)}" height="1"/>` : ''}</svg></td><td>${d.von ? spanne(d) : 'geschlossen'}</td></tr>`
      const skala = Array.from({ length: breite / 3 + 1 }, (_, i) => `<span>${start + 3 * i}</span>`).join('')
      return `<div class="woche-karte"><table class="woche"><caption>Bürozeiten</caption><tbody>${zeiten.tage.map(zeile).join('')}</tbody></table><div class="skala" aria-hidden="true">${skala}<span>Uhr</span></div></div>`
    },
    // alle Einsatzorte in einer Reihe (Startseite): zieht beim Scrollen seitlich vorbei
    orteBand: () => {
      const liste = [...(orte.tennengau || []), ...(orte.salzburg || [])].map((o) => o.replace(/^Stadt /, ''))
      return liste.length ? `<div class="orte-band"><ul aria-label="Unsere Einsatzorte">${liste.map((o) => `<li>${esc(o)}</li>`).join('')}</ul></div>` : ''
    },
    flooros: () => (firma.partner?.matten ? `<a href="${esc(firma.partner.matten.url)}" rel="noopener">${esc(firma.partner.matten.url.replace(/^https?:\/\//, ''))}</a>` : ''),
  }
}

// ---------- Seite zusammensetzen ----------

function teileEinsetzen(html, teile, tiefe = 0) {
  if (tiefe > 5) throw new Error('Teile verschachteln sich zu tief (Schleife?)')
  return html.replace(/\{\{>\s*([a-z0-9-]+)\s*\}\}/g, (_, name) => {
    if (!(name in teile)) throw new Error(`Teil „${name}“ fehlt (website/vorlage/teile/${name}.html)`)
    return teileEinsetzen(teile[name], teile, tiefe + 1)
  })
}

// ---------- Feinsatz: geschützte Leerzeichen und typografische Zeichen ----------
// Nur sichtbarer Text im <body> (nie Attribute, Skripte, Formularfelder), damit
// – kein Gedankenstrich eine Zeile beginnt („Mehrwert – Ihr …“ bricht vor dem Wort danach),
// – Telefonnummer, „z. B.“, „§ 14“, „Art. 6 Abs. 1“, „St. Koloman“, „ÖNORM D 2050“, „350 m²“, „5400 Hallein“,
//   „1. März 2026“ und „Cleanos GmbH“ nicht auseinandergerissen werden,
// – ein gerader Apostroph zum typografischen wird (geht’s),
// – kein Wort je über zwei Zeilen geht: Wörter mit Binde-, Gedanken- oder Schrägstrich kommen in
//   <span class="zus"> (nowrap), Silbentrennung gibt es im CSS nicht.
const NB = ' '
const MONATE = 'Jänner|Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember'
const FEINSATZ = [
  [/ – /g, `${NB}– `],
  [/§ (?=\d)/g, `§${NB}`],
  [/\b(z\.|u\.|d\.|o\.) (B\.|a\.|h\.|ä\.)/g, `$1${NB}$2`],
  [/\b(Art\.|Abs\.|lit\.|Nr\.|FN) (?=[\da-z])/g, `$1${NB}`],
  [/\bSt\. (?=[A-ZÄÖÜ])/g, `St.${NB}`],
  // Normen: „ÖNORM D 2050“, „EN 13549“, „ISO 9001“
  [/(ÖNORM|\bEN|\bISO)(?: ([A-Z]{1,2}))? (?=\d)/g, (_, n, b) => (b ? `${n}${NB}${b}${NB}` : `${n}${NB}`)],
  // Gesetzesstellen: „§ 93 Abs. 1 StVO“, „§ 21 Abs. 1 Z 8 MRG“, „§ 365e GewO“ bleiben in einer Zeile
  [/(\d[a-z]?) (?=(?:Abs\.|Z \d|lit\.|MRG|WEG|ABGB|StVO|GewO|UGB|ECG|MedienG|DSGVO|DSG|ASchG|AZG|KSchG|ArbVG|HbG)(?![\wäöüß]))/g, `$1${NB}`],
  [/\bZ (?=\d)/g, `Z${NB}`],
  // Zeitspannen: „von 6 bis 22 Uhr“
  [/(\d) bis (?=\d)/g, `$1${NB}bis${NB}`],
  [/\+\d{2}(?: \d+)+/g, (t) => t.replace(/ /g, NB)],
  [/(\d) (?=(?:m²|m2|m|cm|mm|km|kg|Uhr|%|€|Minuten|Stunden|Tage|Jahre|Jahren)(?![\wäöüß]))/g, `$1${NB}`],
  [/\b(\d{4}) (?=[A-ZÄÖÜ][a-zäöüß])/g, `$1${NB}`],
  [new RegExp(`\\b(\\d{1,2})\\. (?=(?:${MONATE})\\b)`, 'g'), `$1.${NB}`],
  [new RegExp(`\\b(${MONATE}) (?=\\d{4}\\b)`, 'g'), `$1${NB}`],
  [/ GmbH\b/g, `${NB}GmbH`],
  [/([A-Za-zÄÖÜäöüß])(?:'|&#39;)(?=[a-z])/g, '$1’'],
  // „Glas- und Fassaden…“: nach dem Ergänzungsstrich endet keine Zeile (der Browser bricht dort sonst sogar vor einem festen Leerzeichen)
  [/\p{L}+- (?:und|oder|bis) /gu, (t) => `<span class="zus">${t.trimEnd()}</span> `],
  // Wörter mit Binde-, Gedanken- oder Schrägstrich (HACCP-Standard, 24/7-Notrufnummer, 6–22) bleiben ganz
  [/[^\s<>]*[\p{L}\p{N}][-–/][\p{L}\p{N}][^\s<>]*/gu, '<span class="zus">$&</span>'],
]
export function feinsatz(html) {
  const start = html.search(/<body[\s>]/)
  if (start < 0) return html
  const teile = html.slice(start).split(/(<[^>]*>)/)
  let ueberspringen = null
  for (let i = 0; i < teile.length; i++) {
    const t = teile[i]
    if (i % 2 === 1) {
      const m = /^<(\/?)(script|style|textarea|select|pre|code)\b/i.exec(t)
      if (m) ueberspringen = m[1] ? null : m[2].toLowerCase()
      continue
    }
    if (ueberspringen || !t.trim()) continue
    teile[i] = FEINSATZ.reduce((s, [muster, ersatz]) => s.replace(muster, ersatz), t)
  }
  return html.slice(0, start) + teile.join('')
}

/** Ratgeber-Artikel (Seiten mit "artikel" im Kopf), sortiert nach artikel.nr */
export function artikelListe(ctx) {
  return ctx.seiten.filter((s) => s.meta.artikel).sort((a, b) => (a.meta.artikel.nr ?? 99) - (b.meta.artikel.nr ?? 99))
}

const datumLang = (iso) => new Date(`${iso}T12:00:00Z`).toLocaleDateString('de-AT', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' })

/** Text aus HTML: ohne Auszeichnung, Zeichen-Entitäten aufgelöst, Leerraum zusammengefasst */
export function nurText(html) {
  const zeichen = { amp: '&', lt: '<', gt: '>', quot: '"', nbsp: ' ', shy: '' }
  return html
    .replace(/<[^>]+>/g, ' ')
    .replace(/&(#x?[0-9a-f]+|[a-z]+);/gi, (m, e) => (e[0] === '#' ? String.fromCodePoint(parseInt(e.slice(1).replace(/^x/i, ''), /^#x/i.test(e) ? 16 : 10)) : (zeichen[e] ?? m)))
    .replace(/\s+/g, ' ')
    .replace(/ ([.,;:!?)])/g, '$1')
    .replace(/\( /g, '(')
    .trim()
}

/** Häufige Fragen einer Seite (<div class="fragen"> mit <details><summary>Frage</summary>Antwort</details>) */
export function fragenAus(html) {
  const fragen = []
  for (const block of html.matchAll(/<div class="fragen[^"]*">([\s\S]*?)<\/div>/g))
    for (const [, frage, antwort] of block[1].matchAll(/<details>\s*<summary>([\s\S]*?)<\/summary>([\s\S]*?)<\/details>/g)) fragen.push({ frage: nurText(frage), antwort: nurText(antwort) })
  return fragen
}

/** Foto oben auf der Seite (Startseite: held-start) */
const heldName = (seite) => (seite.url === '/' ? 'held-start' : seite.meta.held ?? 'held-wasser')

/** Vorschaubild beim Teilen: aus dem Foto oben auf der Seite (held-glas → teilen-glas.jpg), sonst teilen.jpg */
function teilenDatei(ctx, seite) {
  const held = heldName(seite)
  const datei = held === 'held-start' ? 'teilen.jpg' : `teilen-${held.replace(/^held-/, '')}.jpg`
  return ctx.plan[datei] ? datei : 'teilen.jpg'
}

/** Alt-Text des Vorschaubilds: der des Fotos, aus dem es geschnitten ist */
function teilenAlt(ctx, seite) {
  const datei = teilenDatei(ctx, seite)
  return ctx.bildtexte?.[datei === 'teilen.jpg' ? 'held-start' : `held-${datei.slice(7, -4)}`]?.alt
}

/** größte Fassung eines Fotos (WebP) als volle Adresse, für strukturierte Daten */
function fotoVoll(ctx, name) {
  const info = ctx.bilder[name]
  return `${ctx.firma.domain}${bildPfad(ctx, `${name}-${Math.max(...info.breiten)}.${info.nurPng ? 'png' : 'webp'}`)}`
}

export function rendereSeite(ctx, seite) {
  const { firma } = ctx
  const voll = `${firma.domain}${seite.url === '/404.html' ? '/' : seite.url}`
  const s = {
    ...seite,
    voll,
    meta: seite.meta,
  }
  const seiteDaten = {
    ...seite.meta,
    url: voll,
    vollerTitel: seite.meta.vollerTitel || `${seite.meta.titel} | ${firma.name}`,
    robots: seite.meta.noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large',
    teilenBild: `${firma.domain}${bildPfad(ctx, teilenDatei(ctx, seite))}`,
    teilenAlt: teilenAlt(ctx, seite),
  }
  const b = bausteine(ctx, s)
  let html = teileEinsetzen(ctx.vorlage.replace('{{inhalt}}', () => seite.html), ctx.teile)
  html = html.replace(/<bild\s([^>]*)>/g, (_, a) => bildHtml(ctx, attribute(a)))
  html = html.replace(/<grafik\s([^>]*)>/g, (_, a) => grafikHtml(ctx, attribute(a)))
  html = html.replace(/\{\{\s*([^{}]+?)\s*\}\}/g, (_, ausdruck) => {
    if (ausdruck.startsWith('symbol:')) return symbol(ausdruck.slice(7))
    if (ausdruck.startsWith('baustein:')) {
      const f = b[ausdruck.slice(9)]
      if (!f) throw new Error(`${seite.datei}: Baustein „${ausdruck.slice(9)}“ gibt es nicht`)
      return f()
    }
    const [bereich, ...rest] = ausdruck.split('.')
    const quelle = bereich === 'firma' ? firma : bereich === 'seite' ? seiteDaten : null
    if (!quelle) throw new Error(`${seite.datei}: unbekannter Platzhalter {{${ausdruck}}}`)
    const v = wert(quelle, rest.join('.'))
    if (v == null || typeof v === 'object') throw new Error(`${seite.datei}: {{${ausdruck}}} ist leer oder kein Text`)
    return esc(v)
  })
  // Häufige Fragen auch als Daten für Suchmaschinen und KI-Suchen (FAQPage): genau der sichtbare Text
  const fragen = fragenAus(html)
  if (fragen.length) {
    const faq = { '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: fragen.map((f) => ({ '@type': 'Question', name: f.frage, acceptedAnswer: { '@type': 'Answer', text: f.antwort } })) }
    html = html.replace('</head>', () => `<script type="application/ld+json">${JSON.stringify(faq).replace(/</g, '\\u003c')}</script>\n</head>`)
  }
  return feinsatz(minimiereHtml(html))
}

// ---------- Webspace-Dateien ----------

/** Pfad einer Weiterleitung als RewriteRule-Muster (ohne führenden Schrägstrich, Schrägstrich am Ende optional) */
const muster = (von) => `^${von.replace(/^\//, '').replace(/\/$/, '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}/?$`

export function htaccessFuer({ cssHash, weiterleitungen, domain, bewertung = '' }) {
  // cssHash: ein Hash oder eine Liste (jede Seite bekommt nur das CSS, das sie braucht)
  const styleHashes = [].concat(cssHash).map((h) => `'${h}'`).join(' ')
  const host = new URL(domain).host
  const ohneWww = host.replace(/^www\./, '')
  const hostMuster = `^(www\\.)?${ohneWww.replace(/\./g, '\\.')}$`
  const regeln = Object.entries(weiterleitungen || {})
    .filter(([von]) => !von.startsWith('_'))
    .map(([von, nach]) => {
      if (!von.startsWith('/') || !nach.startsWith('/') || /[\s"]/.test(von + nach)) throw new Error(`Weiterleitung ${von} → ${nach}: Pfade müssen mit / beginnen, ohne Leerzeichen`)
      return `  RewriteRule ${muster(von)} ${nach} [R=301,L,NE]`
    })
  const link = bewertungsLink({ bewertung })
  const nurHier = [
    ...regeln,
    ...(link ? ['  # Kurzadresse im QR-Code der Bewertungskarte → Bewertungsfenster bei Google (302: der Link darf sich ändern)', `  RewriteRule ^bewertung/?$ ${link} [R=302,L,NE]`] : []),
    '  # alte WordPress-Links wie /?page_id=123 oder /?p=45 auf die Startseite',
    '  RewriteCond %{QUERY_STRING} (^|&)(page_id|p|cat|s)= [NC]',
    '  RewriteRule ^$ / [R=301,L,QSD]',
    '  # WordPress gibt es hier nicht mehr: Anfragen an seine Dateien kurz mit „410 Gone“ beantworten',
    '  RewriteRule ^(wp-admin|wp-includes|wp-content|wp-json|wp-login\\.php|xmlrpc\\.php)(/|$) - [G,L]',
  ]
  // Anzahl der Regeln (nicht Bedingungen), die nur für die eigene Domain gelten: werden sonst übersprungen
  const anzahl = nurHier.filter((z) => z.trim().startsWith('RewriteRule')).length
  const csp = [
    "default-src 'none'",
    "script-src 'inline-speculation-rules'",
    `style-src ${styleHashes}`,
    "img-src 'self'",
    "font-src 'self'",
    "form-action 'self'",
    "base-uri 'none'",
    "frame-ancestors 'none'",
  ].join('; ')
  return `# Erzeugt von npm run website (scripts/website.js). Nicht von Hand ändern.
# ${MARKE}
# Gehört in den Ordner der Website, am besten ein eigener Ordner (nicht der Ordner über der App):
# Regeln dieser Datei gelten in Apache auch für alle Unterordner.
Options -Indexes
DirectoryIndex index.html
ErrorDocument 404 /404.html
AddType image/avif .avif
AddType image/webp .webp
AddType font/woff2 .woff2
AddType image/svg+xml .svg
AddCharset utf-8 .html .xml .txt

<IfModule mod_rewrite.c>
  RewriteEngine On
  # immer verschlüsselt
  RewriteCond %{HTTPS} !=on
  RewriteCond %{HTTP:X-Forwarded-Proto} !https
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L,NE]
  # ${ohneWww} → ${host}
  RewriteCond %{HTTP_HOST} ^${ohneWww.replace(/\./g, '\\.')}$ [NC]
  RewriteRule ^ https://${host}%{REQUEST_URI} [R=301,L,NE]
  # Die folgenden ${anzahl} Regeln nur unter ${host} (nicht in einer Vorschau-Subdomain oder in Unterordnern anderer Domains)
  RewriteCond %{HTTP_HOST} !${hostMuster} [NC]
  RewriteRule ^ - [S=${anzahl}]
${nurHier.join('\n')}
</IfModule>

<IfModule mod_headers.c>
  # Nur die eingebetteten Stylesheets (Hash), eigene Bilder, die eigene Schrift und die Regeln zum Vorladen eigener Seiten; keine Skripte, keine fremden Quellen
  Header always set Content-Security-Policy "${csp}"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()"
  Header always set Strict-Transport-Security "max-age=31536000"
  # Seiten immer frisch (mit ETag nur ein kurzer Abgleich), Bilder und Schrift mit Hash im Namen ein Jahr
  <FilesMatch "\\.(html|xml|txt)$">
    Header set Cache-Control "no-cache"
  </FilesMatch>
  <FilesMatch "\\.[0-9a-f]{8}\\.(avif|webp|png|jpg|svg|woff2)$">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </FilesMatch>
  <FilesMatch "^(favicon\\.ico|apple-touch-icon\\.png|icon-192\\.png)$">
    Header set Cache-Control "public, max-age=604800"
  </FilesMatch>
</IfModule>

# komprimiert ausliefern (HTML, Text und SVG; Fotos sind schon komprimiert)
<IfModule mod_brotli.c>
  AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/xml application/xml image/x-icon image/svg+xml
</IfModule>
<IfModule !mod_brotli.c>
  <IfModule mod_deflate.c>
    <IfModule mod_filter.c>
      AddOutputFilterByType DEFLATE text/html text/plain text/xml application/xml image/x-icon image/svg+xml
    </IfModule>
  </IfModule>
</IfModule>
`
}

export const HTACCESS_PRIVAT = `# Einstellungen des Formulars und Zähler gegen Spam: nie direkt abrufbar
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Order deny,allow
  Deny from all
</IfModule>
`

/** PHP-Einstellungen des Formulars aus firma.json */
export function einstellungenPhp(firma) {
  const f = firma.formular || {}
  const liste = (a) => (Array.isArray(a) ? a : [a]).filter(Boolean)
  const daten = {
    angebot: liste(f.angebot),
    bewerbung: liste(f.bewerbung),
    absender: f.absender || firma.email,
    absenderName: `${firma.kurzname || firma.name} Website`,
    firma: firma.name,
    proStundeJeAdresse: Number(f.proStundeJeAdresse) || 5,
    danke: { angebot: '/danke/', bewerbung: '/karriere/danke/' },
    fehler: '/fehler/',
  }
  for (const a of [...daten.angebot, ...daten.bewerbung, daten.absender]) if (!/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(a)) throw new Error(`firma.json → formular: „${a}“ ist keine E-Mail-Adresse`)
  // var_export-ähnlich, aber aus JSON: in PHP sicher als Literal lesbar
  return `<?php\n// Erzeugt von npm run website aus website/firma.json. Nicht von Hand ändern.\nreturn json_decode(${phpString(JSON.stringify(daten))}, true);\n`
}
const phpString = (s) => `'${s.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`

/** llms.txt: Kurzprofil und wichtigste Seiten als Markdown für KI-Assistenten und KI-Suchen (Vorschlag llmstxt.org) */
export function llmsTxt({ firma, leistungen, seiten }, datum) {
  const voll = (url) => `${firma.domain}${url}`
  const beschreibung = (url) => seiten.find((s) => s.url === url)?.meta.beschreibung || ''
  const orte = firma.einsatzorte || {}
  const r = firma.recht || {}
  const zeile = (titel, url, text = beschreibung(url)) => `- [${titel}](${voll(url)})${text ? `: ${text}` : ''}`
  const artikel = seiten.filter((s) => s.meta.artikel).sort((a, b) => (a.meta.artikel.nr ?? 99) - (b.meta.artikel.nr ?? 99))
  return [
    `# ${firma.name}`,
    '',
    `> ${firma.name}: ${firma.meisterbetrieb ? 'Meisterbetrieb für ' : ''}${firma.slogan} mit Sitz in ${firma.adresse.ort} (Land Salzburg, Österreich). Gegründet ${firma.gegruendet}, ${firma.mitarbeitende} Mitarbeiterinnen und Mitarbeiter. Einsatzgebiet: ${[...(orte.salzburg || []), ...(orte.tennengau || [])].join(', ')}.`,
    '',
    `- Adresse: ${firma.adresse.strasse}, ${firma.adresse.plz} ${firma.adresse.ort}, ${firma.adresse.land}`,
    `- Telefon: ${firma.telefon}`,
    `- E-Mail: ${firma.email}`,
    `- Geschäftsführung: ${r.geschaeftsfuehrung}`,
    `- Firmenbuch: ${[r.firmenbuchnummer, r.firmenbuchgericht].filter(Boolean).join(', ')}; UID: ${r.uid}`,
    `- Angebot: kostenlose Besichtigung vor Ort, danach ein schriftliches Angebot`,
    '',
    '## Leistungen',
    '',
    ...leistungen.map((l) => zeile(l.titel, l.pfad)),
    '',
    '## Einsatzgebiet',
    '',
    ...(firma.regionen || []).map((g) => zeile(`Gebäudereinigung ${g.name}`, g.pfad)),
    '',
    ...(artikel.length ? ['## Ratgeber', '', ...artikel.map((a) => zeile(a.meta.titel, a.url)), ''] : []),
    '## Unternehmen',
    '',
    zeile('Über Cleanos', '/unternehmen/'),
    zeile('Kontakt und Anfrage', '/kontakt/'),
    zeile('Karriere', '/karriere/'),
    zeile('Impressum', '/impressum/'),
    '',
    `Stand: ${datum}`,
    '',
  ].join('\n')
}

/** Bilder einer gebauten Seite für die Bild-Sitemap: alle Fotos und Grafiken im Inhalt (<main>) mit Beschreibung,
 *  jeweils die größte Datei aus srcset. Zierbilder (alt="") und Logo/Fuß bleiben draußen. */
export function bilderDerSeite(html) {
  const main = html.split('<main')[1]?.split('</main>')[0] || ''
  const urls = []
  for (const [img] of main.matchAll(/<img\s[^>]*>/g)) {
    if (/\salt=""/.test(img)) continue
    const srcset = /\ssrcset="([^"]+)"/.exec(img)?.[1]
    const kandidaten = srcset ? srcset.split(',').map((t) => t.trim().split(/\s+/)).map(([u, w]) => [u, parseInt(w, 10) || 0]) : []
    const url = kandidaten.sort((a, b) => b[1] - a[1])[0]?.[0] || /\ssrc="([^"]+)"/.exec(img)?.[1]
    if (url && !urls.includes(url)) urls.push(url)
  }
  return urls
}

/** Datum der letzten inhaltlichen Änderung: bei Ratgebern "geaendert"/"veroeffentlicht", sonst der letzte
 *  Git-Commit der Seitendatei (ohne Git: Tag des Baus). Google wertet lastmod nur, wenn es stimmt. */
function geaendertAm(quelle, seite, datum) {
  const a = seite.meta.artikel
  if (a) return a.geaendert || a.veroeffentlicht
  const git = (...args) => execFileSync('git', [...args, '--', join('seiten', seite.datei)], { cwd: quelle, stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim()
  try {
    // noch nicht eingecheckte Änderung: zählt ab heute
    if (git('status', '--porcelain')) return datum
    const tag = git('log', '-1', '--format=%cs')
    return /^\d{4}-\d{2}-\d{2}$/.test(tag) ? tag : datum
  } catch {
    return datum
  }
}

function sitemapFuer(firma, seiten, datum, quelle, bilderJeSeite = {}) {
  const urls = seiten
    .filter((s) => !s.meta.noindex && s.url !== '/404.html')
    .map((s) => {
      const bilder = (bilderJeSeite[s.url] || []).map((u) => `<image:image><image:loc>${esc(firma.domain + u)}</image:loc></image:image>`).join('')
      return `<url><loc>${esc(firma.domain + s.url)}</loc><lastmod>${geaendertAm(quelle, s, datum)}</lastmod><priority>${s.url === '/' ? '1.0' : s.meta.prioritaet || '0.7'}</priority>${bilder}</url>`
    })
  return `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">\n${urls.join('\n')}\n</urlset>\n`
}

// ---------- Bau ----------

export async function baue({ quelle = QUELLE, ziel = ZIEL, streng = false, leise = false, datum = new Date().toISOString().slice(0, 10) } = {}) {
  const q = ladeQuellen(quelle)
  const plan = bilderPlan(quelle, q.bildtexte)
  const schriften = schriftPlan(quelle)
  const cssFuer = cssLieferant(schriftenEinsetzen(q.css, schriften))
  const cssGesamt = (await cssFuer(null)).min
  const grafiken = grafikPlan()
  const ctx = { ...q, plan, schriften, cssMin: CSS_MARKE, grafiken }

  rmSync(ziel, { recursive: true, force: true })
  mkdirSync(ziel, { recursive: true })
  const schreibe = (pfad, inhalt) => {
    const p = join(ziel, ...pfad.split('/'))
    mkdirSync(dirname(p), { recursive: true })
    writeFileSync(p, inhalt)
  }

  const offen = new Map()
  const seiten = []
  const bilderJeSeite = {}
  const cssHashes = new Set()
  for (const seite of q.seiten) {
    const roh = rendereSeite(ctx, seite)
    const css = await cssFuer(klassenIn(roh))
    const html = roh.replace(CSS_MARKE, () => css.min)
    cssHashes.add(css.hash)
    const datei = dateiVon(seite.url)
    schreibe(datei, html)
    bilderJeSeite[seite.url] = bilderDerSeite(html)
    seiten.push({ url: seite.url, datei, bytes: Buffer.byteLength(html), gzip: gzipSync(html).length, css: Buffer.byteLength(css.min) })
    for (const m of html.matchAll(PLATZHALTER)) offen.set(m[0], [...(offen.get(m[0]) || []), seite.url])
  }

  mkdirSync(join(ziel, 'bilder'), { recursive: true })
  for (const [von, nach] of Object.entries(plan)) copyFileSync(join(quelle, 'bilder', von), join(ziel, ...nach.split('/')))
  for (const d of SYMBOLE) copyFileSync(join(quelle, 'bilder', d), join(ziel, d))
  for (const fassungen of Object.values(grafiken)) for (const { pfad, svg } of Object.values(fassungen)) schreibe(pfad, svg)
  mkdirSync(join(ziel, 'schrift'), { recursive: true })
  for (const [von, nach] of Object.entries(schriften)) copyFileSync(join(quelle, 'schrift', von), join(ziel, ...nach.split('/')))
  copyFileSync(join(quelle, 'schrift', 'OFL.txt'), join(ziel, 'schrift', 'OFL.txt'))

  schreibe('.htaccess', htaccessFuer({ cssHash: [...cssHashes], weiterleitungen: q.firma.weiterleitungen, domain: q.firma.domain, bewertung: googleBewertung(q.firma) }))
  schreibe('sitemap.xml', sitemapFuer(q.firma, q.seiten, datum, quelle, bilderJeSeite))
  const llms = llmsTxt(q, datum)
  for (const m of llms.matchAll(PLATZHALTER)) offen.set(m[0], [...(offen.get(m[0]) || []), '/llms.txt'])
  schreibe('llms.txt', llms)
  schreibe('robots.txt', `User-agent: *\nAllow: /\nDisallow: /anfrage.php\nDisallow: /privat/\n\nSitemap: ${q.firma.domain}/sitemap.xml\n`)
  schreibe('anfrage.php', readFileSync(join(quelle, 'php', 'anfrage.php')))
  schreibe('privat/einstellungen.php', einstellungenPhp(q.firma))
  schreibe('privat/.htaccess', HTACCESS_PRIVAT)

  const ergebnis = { ziel, seiten, offen: [...offen].map(([text, urls]) => ({ text, seiten: [...new Set(urls)] })), cssHashes: [...cssHashes], cssBytes: Math.max(...seiten.map((s) => s.css)), cssGesamt: Buffer.byteLength(cssGesamt) }
  if (!leise) {
    const kb = (n) => `${(n / 1024).toFixed(1)} KB`
    console.log(`Website gebaut: ${seiten.length} Seiten nach ${relative(root, ziel) || ziel}/ (CSS je Seite ${kb(Math.min(...seiten.map((s) => s.css)))} bis ${kb(ergebnis.cssBytes)} eingebettet, alles zusammen ${kb(ergebnis.cssGesamt)})`)
    for (const s of seiten) console.log(`  ${s.url.padEnd(42)} ${kb(s.bytes).padStart(9)}  gzip ${kb(s.gzip).padStart(8)}  CSS ${kb(s.css).padStart(8)}`)
    if (ergebnis.offen.length) {
      console.log('\nNoch offen (in website/firma.json eintragen):')
      for (const o of ergebnis.offen) console.log(`  ${o.text}  auf ${o.seiten.join(', ')}`)
    }
    if (!bewertungsLink(q.firma)) console.log('\nHinweis: firma.json → bewertung ist leer. /bewertung/ (QR-Code der Bewertungskarte) führt bis dahin zum Eintrag in Google Maps; mit dem Link „Rezensionen anfordern“ aus dem Google-Profil öffnet sich gleich das Bewertungsfenster.')
  }
  if (streng && ergebnis.offen.length) throw new Error(`Noch ${ergebnis.offen.length} offene Angabe(n) ⟨…⟩ auf den Seiten – vor dem Hochladen in website/firma.json eintragen.`)
  return ergebnis
}

// ---------- Vorschau ----------

const TYPEN = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.xml': 'application/xml', '.txt': 'text/plain; charset=utf-8', '.avif': 'image/avif', '.webp': 'image/webp', '.png': 'image/png', '.jpg': 'image/jpeg', '.ico': 'image/x-icon', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' }

export function vorschauServer(ziel = ZIEL) {
  return createServer((req, res) => {
    let pfad
    try {
      pfad = decodeURIComponent(new URL(req.url, 'http://x').pathname)
    } catch {
      return res.writeHead(400).end()
    }
    if (req.method === 'POST') return res.writeHead(200, { 'content-type': 'text/plain; charset=utf-8' }).end('Vorschau ohne PHP: Das Formular schickt erst am Webspace (anfrage.php).')
    if (pfad.split('/').some((t) => t === '..' || t.startsWith('.')) || pfad.startsWith('/privat')) return res.writeHead(403).end()
    let datei = resolve(ziel, `.${pfad.endsWith('/') ? `${pfad}index.html` : pfad}`)
    if (!datei.startsWith(resolve(ziel))) return res.writeHead(403).end()
    // Ordner ohne Schrägstrich am Ende (/leistungen/winterdienst): weiterleiten wie am Webspace
    const ordner = existsSync(datei) && statSync(datei).isDirectory()
    if (ordner && existsSync(join(datei, 'index.html'))) return res.writeHead(301, { location: `${pfad}/` }).end()
    let status = 200
    if (!existsSync(datei) || ordner) {
      status = 404
      datei = join(ziel, '404.html')
    }
    // Text komprimiert wie am Webspace (.htaccess: Brotli bzw. Deflate), damit Messungen in der Vorschau stimmen
    const text = /\.(html|xml|txt|svg)$/.test(datei) && /\bgzip\b/.test(req.headers['accept-encoding'] || '')
    const kopf = { 'content-type': TYPEN[extname(datei)] || 'application/octet-stream', 'cache-control': 'no-store', ...(text ? { 'content-encoding': 'gzip', vary: 'Accept-Encoding' } : {}) }
    res.writeHead(status, kopf).end(text ? gzipSync(readFileSync(datei)) : readFileSync(datei))
  })
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const args = process.argv.slice(2)
  baue({ streng: args.includes('--streng') })
    .then(() => {
      if (!args.includes('--vorschau')) return
      const port = Number(process.env.PORT) || 8090
      vorschauServer().listen(port, () => console.log(`\nVorschau: http://localhost:${port}`))
    })
    .catch((err) => {
      console.error(`\nWebsite nicht gebaut: ${err.message}`)
      process.exitCode = 1
    })
}
