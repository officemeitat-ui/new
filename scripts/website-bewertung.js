// Bewertungskarte und QR-Code für www.cleanos.at/bewertung/ (leitet zur Google-Bewertung weiter).
//
//   npm run website:bewertungskarte
//
// Schreibt nach website/druck/:
// - bewertung-qr.svg       QR-Code als Vektor (Druckerei, Word, Rechnungsvorlage, Fahrzeug)
// - bewertung-qr.png       QR-Code als Bild, rund 1200 × 1200 px (E-Mail-Signatur, Rechnung)
// - bewertungskarte.pdf    A4 mit vier Karten im Format A6 zum Ausschneiden (Bürodrucker)
//
// Der QR-Code enthält nur die feste Adresse www.cleanos.at/bewertung/, nicht den Link von Google.
// Wohin sie führt, steht in website/firma.json → bewertung (Weiterleitung in der .htaccess).
// So bleiben gedruckte Karten gültig, auch wenn sich der Google-Link ändert.
//
// Den QR-Code berechnet pdfmake (ist schon für die App installiert), das PDF druckt Chromium (Playwright).
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { crc32, deflateSync } from 'node:zlib'
import { esc, QUELLE } from './website.js'

const require = createRequire(import.meta.url)
const root = join(fileURLToPath(new URL('.', import.meta.url)), '..')
export const DRUCK = join(QUELLE, 'druck')
const RAND = 4 // Ruhezone rund um den Code in Modulen (so verlangt es die Norm)

/** QR-Code als Raster (true = dunkles Modul), Fehlerkorrektur M (15 %) */
export function qrRaster(text) {
  const { measure } = require('pdfmake/src/qrEnc.js')
  // pdfmake zeichnet jedes dunkle Modul als Rechteck mit 5 Punkten Kantenlänge (erstes Rechteck: Hintergrund)
  const knoten = measure({ qr: text, eccLevel: 'M' })
  const n = knoten._width / 5
  const raster = Array.from({ length: n }, () => Array(n).fill(false))
  for (const r of knoten._canvas.slice(1)) raster[r.y / 5][r.x / 5] = true
  return raster
}

/** QR-Code als SVG: ein Pfad, waagrechte Läufe zusammengefasst, mit Ruhezone und weißem Hintergrund */
export function qrSvg(raster, { farbe = '#000', titel = '' } = {}) {
  const n = raster.length + 2 * RAND
  const pfad = []
  raster.forEach((zeile, y) => {
    for (let x = 0; x < zeile.length; x++) {
      if (!zeile[x]) continue
      let lauf = 1
      while (zeile[x + lauf]) lauf++
      pfad.push(`M${x + RAND} ${y + RAND}h${lauf}v1h-${lauf}z`)
      x += lauf - 1
    }
  })
  const t = titel ? `<title>${esc(titel)}</title>` : ''
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${n} ${n}" shape-rendering="crispEdges">${t}<rect width="${n}" height="${n}" fill="#fff"/><path fill="${farbe}" d="${pfad.join('')}"/></svg>\n`
}

/** QR-Code als PNG (Graustufen, ohne Kantenglättung): so viele Pixel je Modul, dass er etwa `breite` Pixel breit ist */
export function qrPng(raster, breite = 1200) {
  const n = raster.length + 2 * RAND
  const px = Math.max(1, Math.floor(breite / n))
  const seite = n * px
  const zeilen = Buffer.alloc((seite + 1) * seite, 255)
  for (let y = 0; y < seite; y++) {
    zeilen[y * (seite + 1)] = 0 // Filter: keiner
    const ry = Math.floor(y / px) - RAND
    for (let x = 0; x < seite; x++) {
      const rx = Math.floor(x / px) - RAND
      if (raster[ry]?.[rx]) zeilen[y * (seite + 1) + 1 + x] = 0
    }
  }
  const block = (typ, daten) => {
    const laenge = Buffer.alloc(4)
    laenge.writeUInt32BE(daten.length)
    const td = Buffer.concat([Buffer.from(typ, 'ascii'), daten])
    const pruef = Buffer.alloc(4)
    pruef.writeUInt32BE(crc32(td))
    return Buffer.concat([laenge, td, pruef])
  }
  const kopf = Buffer.alloc(13)
  kopf.writeUInt32BE(seite, 0)
  kopf.writeUInt32BE(seite, 4)
  kopf.set([8, 0, 0, 0, 0], 8) // 8 Bit, Graustufen, Standard-Kompression, -Filter, kein Interlace
  return Buffer.concat([Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]), block('IHDR', kopf), block('IDAT', deflateSync(zeilen, { level: 9 })), block('IEND', Buffer.alloc(0))])
}

/** A4-Seite mit vier Karten (A6 hochkant), Schnittlinien in der Mitte; alles mit Abstand zum Rand (Bürodrucker) */
export function karteHtml({ firma, qr, logo, schrift }) {
  const kurz = `${firma.domain.replace(/^https:\/\//, '')}/bewertung`
  const karte = `<section class="karte">
  <img class="logo" src="${logo}" alt="${esc(firma.kurzname)} – ${esc(firma.slogan)}">
  <h1>Wie zufrieden waren Sie mit uns?</h1>
  <p>Wir freuen uns über Ihre ehrliche Bewertung auf Google. Sie hilft uns, besser zu werden – und anderen bei der Suche nach einem verlässlichen Reinigungsunternehmen.</p>
  <div class="qr">${qr}</div>
  <p class="hinweis">Mit der Handykamera scannen<br>oder <b>${esc(kurz)}</b> aufrufen</p>
  <p class="fuss">${esc(firma.name)} · ${esc(firma.telefon).replace(/ /g, '&nbsp;')}<br>${esc(firma.adresse.strasse)}, ${esc(firma.adresse.plz)}&nbsp;${esc(firma.adresse.ort)}</p>
</section>`
  return `<!doctype html>
<html lang="de-AT">
<head>
<meta charset="utf-8">
<title>Bewertungskarte ${esc(firma.name)}</title>
<style>
@font-face { font-family: "Open Sans"; src: url("${schrift}") format("woff2"); font-weight: 300 800; }
@page { size: A4; margin: 0; }
* { box-sizing: border-box; margin: 0; }
html, body { width: 210mm; height: 297mm; }
body { font-family: "Open Sans", sans-serif; color: #1d3946; display: grid; grid-template-columns: 105mm 105mm; grid-template-rows: 148.5mm 148.5mm; position: relative; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body::before, body::after { content: ""; position: absolute; border: 0 dashed #b9c6ce; }
body::before { left: 105mm; top: 6mm; bottom: 6mm; border-left-width: 0.2mm; }
body::after { top: 148.5mm; left: 6mm; right: 6mm; border-top-width: 0.2mm; }
.karte { padding: 11mm 11mm 9mm; display: flex; flex-direction: column; align-items: center; text-align: center; }
.logo { width: 46mm; height: auto; }
h1 { margin-top: 5mm; font-size: 15pt; line-height: 1.2; font-weight: 700; color: #3d6616; text-wrap: balance; }
p { font-size: 9pt; line-height: 1.45; margin-top: 2.5mm; text-wrap: pretty; }
.qr { margin-top: 4mm; width: 38mm; height: 38mm; }
.qr svg { display: block; width: 100%; height: 100%; }
.hinweis { margin: 1mm 0 5mm; font-size: 8.5pt; color: #46707f; }
.hinweis b { color: #0f6fb7; font-weight: 700; }
.fuss { margin-top: auto; padding-top: 2.5mm; border-top: 0.6mm solid #a1c854; font-size: 7.5pt; color: #46707f; width: 100%; }
</style>
</head>
<body>
${[1, 2, 3, 4].map(() => karte).join('\n')}
</body>
</html>
`
}

export async function erzeuge({ quelle = QUELLE, ziel = DRUCK, leise = false } = {}) {
  const firma = JSON.parse(readFileSync(join(quelle, 'firma.json'), 'utf8'))
  const adresse = `${firma.domain}/bewertung/`
  const raster = qrRaster(adresse)
  const svg = qrSvg(raster, { titel: `QR-Code: ${adresse}` })
  mkdirSync(ziel, { recursive: true })
  writeFileSync(join(ziel, 'bewertung-qr.svg'), svg)
  writeFileSync(join(ziel, 'bewertung-qr.png'), qrPng(raster))

  const daten = (datei, typ) => `data:${typ};base64,${readFileSync(datei).toString('base64')}`
  const html = karteHtml({
    firma,
    qr: qrSvg(raster, { farbe: '#0e2433' }),
    logo: daten(join(quelle, 'bilder', 'logo-480.png'), 'image/png'),
    schrift: daten(join(quelle, 'schrift', 'open-sans.woff2'), 'font/woff2'),
  })
  const { chromium } = require('playwright')
  const browser = await chromium.launch()
  try {
    const seite = await browser.newPage()
    await seite.setContent(html, { waitUntil: 'load' })
    await seite.evaluate(() => document.fonts.ready)
    writeFileSync(join(ziel, 'bewertungskarte.pdf'), await seite.pdf({ format: 'A4', printBackground: true, preferCSSPageSize: true }))
  } finally {
    await browser.close()
  }
  if (!leise) {
    console.log(`QR-Code für ${adresse} (${raster.length} × ${raster.length} Module) und Bewertungskarte nach ${relative(root, ziel)}/:`)
    for (const d of ['bewertung-qr.svg', 'bewertung-qr.png', 'bewertungskarte.pdf']) console.log(`  ${d}`)
    if (!String(firma.bewertung || '').trim()) console.log('\nHinweis: firma.json → bewertung ist noch leer. Der Code führt bis dahin zum Eintrag in Google Maps; mit dem Link „Rezensionen anfordern“ aus dem Google-Profil öffnet sich gleich das Bewertungsfenster.')
  }
  return { adresse, raster }
}

if (process.argv[1] && fileURLToPath(import.meta.url) === join(process.argv[1])) {
  erzeuge().catch((err) => {
    console.error(`\nBewertungskarte nicht erzeugt: ${err.message}`)
    process.exitCode = 1
  })
}
