// Symbole der Website aus werkzeug/symbol.svg: favicon.ico (16, 32, 48), icon.svg, icon-192.png, apple-touch-icon.png.
// Das Symbol ist das Logozeichen ohne Schrift (Dach, Fenster, Tropfen, grüner Schwung) in den Farben des Logos,
// damit es in den Google-Ergebnissen und im Browser-Tab auch bei 16 px erkennbar bleibt.
// Aufruf: node website/werkzeug/symbole.mjs   (braucht Playwright mit Chromium)
import { readFileSync, writeFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const hier = dirname(fileURLToPath(import.meta.url))
const ziel = join(hier, '..', 'bilder')
const { chromium } = createRequire(import.meta.url)('playwright')

const svg = readFileSync(join(hier, 'symbol.svg'), 'utf8').trim()
// Handy-Startbildschirm: das System rundet selbst ab, daher ganz weißes Quadrat
const eckig = svg.replace(/ rx="[\d.]+"/, '')

const browser = await chromium.launch()
async function png(quelle, n) {
  const seite = await browser.newPage({ viewport: { width: n, height: n }, deviceScaleFactor: 1 })
  await seite.setContent(`<style>html,body{margin:0}svg{display:block;width:${n}px;height:${n}px}</style>${quelle}`)
  const bild = await seite.screenshot({ omitBackground: true })
  await seite.close()
  return bild
}

/** ICO mit PNG-Einträgen (von allen heutigen Browsern gelesen) */
function ico(bilder) {
  const kopf = Buffer.alloc(6 + 16 * bilder.length)
  kopf.writeUInt16LE(1, 2)
  kopf.writeUInt16LE(bilder.length, 4)
  let versatz = kopf.length
  bilder.forEach(([n, daten], i) => {
    const e = 6 + 16 * i
    kopf.writeUInt8(n % 256, e)
    kopf.writeUInt8(n % 256, e + 1)
    kopf.writeUInt16LE(1, e + 4)
    kopf.writeUInt16LE(32, e + 6)
    kopf.writeUInt32LE(daten.length, e + 8)
    kopf.writeUInt32LE(versatz, e + 12)
    versatz += daten.length
  })
  return Buffer.concat([kopf, ...bilder.map(([, d]) => d)])
}

const klein = []
for (const n of [16, 32, 48]) klein.push([n, await png(svg, n)])
writeFileSync(join(ziel, 'favicon.ico'), ico(klein))
writeFileSync(join(ziel, 'icon-192.png'), await png(eckig, 192))
writeFileSync(join(ziel, 'apple-touch-icon.png'), await png(eckig, 180))
writeFileSync(join(ziel, 'icon.svg'), `${svg.replace(/\n/g, '')}\n`)
await browser.close()
console.log('favicon.ico, icon.svg, icon-192.png, apple-touch-icon.png → website/bilder/')
