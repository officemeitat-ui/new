// Website www.cleanos.at (website/, scripts/website.js): Bau, Seiten, Links, Sicherheit, Formular.
import assert from 'node:assert/strict'
import { spawnSync } from 'node:child_process'
import { createHash } from 'node:crypto'
import { existsSync, mkdtempSync, readFileSync, readdirSync, rmSync, statSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, relative, sep } from 'node:path'
import { after, before, test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { gzipSync } from 'node:zlib'
import { adresseVon, baue, buerozeiten, bewertungsLink, cssTeile, dateiVon, googleBewertung, einstellungenPhp, feinsatz, fragenAus, htaccessFuer, leseSeite, nurText, QUELLE, vorschauServer, zeitenKurz } from '../scripts/website.js'
import { reihenfolge, websiteZugang, zielPruefen } from '../scripts/website-hochladen.js'
import { karteHtml, qrPng, qrRaster, qrSvg } from '../scripts/website-bewertung.js'
import { MARKE as APP_MARKE } from '../scripts/htaccess.js'
import { GRAFIKEN, grafikSvg, textBreite } from '../scripts/website-grafiken.js'

const root = join(fileURLToPath(new URL('.', import.meta.url)), '..')
let ziel
let ergebnis
const alle = (dir, basis = dir) =>
  readdirSync(dir, { withFileTypes: true }).flatMap((e) => (e.isDirectory() ? alle(join(dir, e.name), basis) : [relative(basis, join(dir, e.name)).split(sep).join('/')]))
const html = (url) => readFileSync(join(ziel, dateiVon(url)), 'utf8')

before(async () => {
  ziel = mkdtempSync(join(tmpdir(), 'website-'))
  ergebnis = await baue({ ziel, leise: true, datum: '2026-12-07' })
})
after(() => rmSync(ziel, { recursive: true, force: true }))

test('Website: Adressen aus Dateinamen', () => {
  assert.equal(adresseVon('index.html'), '/')
  assert.equal(adresseVon('kontakt/index.html'), '/kontakt/')
  assert.equal(adresseVon('leistungen/winterdienst.html'), '/leistungen/winterdienst/')
  assert.equal(adresseVon('404.html'), '/404.html')
  assert.equal(dateiVon('/leistungen/winterdienst/'), 'leistungen/winterdienst/index.html')
  assert.throws(() => leseSeite('<h1>x</h1>', 'x.html'), /seite/)
  assert.throws(() => leseSeite('<!--seite {"titel":"x"} -->', 'x.html'), /beschreibung/)
})

test('Website: alle Seiten gebaut, alte Leistungen alle vorhanden', () => {
  const urls = ergebnis.seiten.map((s) => s.url)
  for (const u of ['/', '/leistungen/', '/leistungen/unterhaltsreinigung/', '/leistungen/hausbetreuung/', '/leistungen/glas-und-fassadenreinigung/', '/leistungen/sonderreinigung/', '/leistungen/winterdienst/', '/leistungen/schmutzmatten/', '/unternehmen/', '/karriere/', '/kontakt/', '/impressum/', '/datenschutzerklaerung/', '/danke/', '/karriere/danke/', '/fehler/', '/404.html', '/gebaeudereinigung-salzburg/', '/gebaeudereinigung-hallein/', '/gebaeudereinigung-tennengau/', '/bewertung/', '/ratgeber/', '/ratgeber/raeum-und-streupflicht/', '/ratgeber/reinigungsarten/', '/ratgeber/kosten-gebaeudereinigung/', '/ratgeber/reinigungsunternehmen-auswaehlen/', '/ratgeber/reinigungsqualitaet/', '/ratgeber/hausbetreuung-betriebskosten/'])
    assert.ok(urls.includes(u), `fehlt: ${u}`)
  // sichtbarer Text ohne Auszeichnung (Feinsatz setzt z. B. <span class="zus"> um Wörter mit Bindestrich)
  const text = urls.map(html).join(' ').replace(/<span class="zus">|<\/span>/g, '')
  // Inhalte der bisherigen WordPress-Seite dürfen nicht verloren gehen
  for (const w of ['Stiegenhausreinigung', 'Aufzugswart', '24/7', 'HVLP', 'Bauendreinigung', 'Industriereinigung', 'Kristallisation', 'Tiefgarage', 'Photovoltaik', 'HACCP', 'Mietmatten', 'flooros.at', 'Mitarbeiterakademie', 'Raphael Wodnar', 'Carina Auer-Janschitz', 'Eva Sturm', 'Wiestal Landesstraße 45', 'ATU81157427'])
    assert.ok(text.includes(w), `Inhalt fehlt: ${w}`)
})

test('Website: jede Seite mit Titel, Beschreibung, einer h1, Sprache und passender robots-Angabe', () => {
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    assert.match(h, /^<!doctype html>\n<html lang="de-AT">/, url)
    assert.match(h, /<title>[^<]{10,}<\/title>/, url)
    assert.match(h, /<meta name="description" content="[^"]{30,}">/, url)
    assert.equal(h.match(/<h1[ >]/g)?.length, 1, `${url}: genau eine h1`)
    const noindex = /noindex/.test(h.match(/<meta name="robots" content="([^"]+)"/)[1])
    assert.equal(noindex, ['/danke/', '/karriere/danke/', '/fehler/', '/404.html', '/bewertung/'].includes(url), `${url}: robots`)
    assert.equal(h.includes('rel="canonical"'), !noindex, `${url}: canonical`)
    // Google kürzt Titel ab etwa 600 Pixeln und Beschreibungen ab etwa 155 Zeichen
    const roh = (s) => s.replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>')
    const titel = roh(h.match(/<title>([^<]+)</)[1])
    const beschreibung = roh(h.match(/<meta name="description" content="([^"]+)"/)[1])
    if (!noindex) {
      assert.ok(titel.length <= 65, `${url}: Titel zu lang (${titel.length})`)
      assert.ok(beschreibung.length <= 155, `${url}: Beschreibung zu lang (${beschreibung.length})`)
    }
  }
})

test('Website: keine fremden Quellen, kein Skript, kein style-Attribut, Bilder mit Maßen und alt', () => {
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    // erlaubt: Daten für Suchmaschinen und die Regeln zum Vorladen eigener Seiten (beides kein JavaScript)
    assert.doesNotMatch(h, /<script(?! type="(application\/ld\+json|speculationrules)")/, `${url}: Skript`)
    const regeln = [...h.matchAll(/<script type="speculationrules">([\s\S]*?)<\/script>/g)]
    assert.equal(regeln.length, 1, `${url}: Vorlade-Regeln`)
    const r = JSON.parse(regeln[0][1])
    assert.deepEqual(Object.keys(r), ['prerender'], url)
    assert.equal(r.prerender[0].eagerness, 'moderate')
    // nur eigene Seiten, nie das Formular-Skript, den privaten Ordner oder die Weiterleitung zu Google
    assert.deepEqual(r.prerender[0].where.and[1].not.href_matches, ['/anfrage.php', '/privat/*', '/bewertung/*'])
    assert.doesNotMatch(h, /\sstyle="/, `${url}: style-Attribut (CSP)`)
    assert.doesNotMatch(h, /\s(src|srcset)="(https?:)?\/\//, `${url}: fremde Quelle`)
    assert.doesNotMatch(h, /<link[^>]+href="https?:\/\/(?!www\.cleanos\.at)/, `${url}: fremdes Stylesheet/Font`)
    assert.doesNotMatch(h.replace(/<style>[\s\S]*?<\/style>|<script type="(application\/ld\+json|speculationrules)">[\s\S]*?<\/script>/g, ''), /\{\{|\}\}|<bild\s/, `${url}: Platzhalter nicht ersetzt`)
    for (const img of h.match(/<img [^>]+>/g) || []) {
      assert.match(img, / width="\d+" height="\d+"/, `${url}: ${img}`)
      assert.match(img, / alt="/, `${url}: ${img}`)
    }
  }
})

test('Website: Bilder für Google Bilder – Alt-Text und sprechender Dateiname je Foto', () => {
  const bilder = JSON.parse(readFileSync(join(QUELLE, 'bilder', 'bilder.json'), 'utf8'))
  const texte = JSON.parse(readFileSync(join(QUELLE, 'bildtexte.json'), 'utf8'))
  const dateien = []
  for (const name of Object.keys(bilder)) {
    const t = texte[name]
    assert.ok(t?.alt?.length >= 10 && t.alt.length <= 125, `${name}: Alt-Text fehlt oder zu lang`)
    assert.match(t.datei, /^[a-z0-9]+(-[a-z0-9]+)+$/, `${name}: Dateiname`)
    assert.ok(!dateien.includes(t.datei), `${name}: Dateiname doppelt`)
    dateien.push(t.datei)
  }
  // Fotos im Inhalt beschreiben, was zu sehen ist; nur das Rasenbild im Fuß ist reiner Schmuck
  for (const { url } of ergebnis.seiten) {
    const main = html(url).split('<main')[1].split('</main>')[0]
    for (const img of main.match(/<img [^>]+>/g) || []) assert.doesNotMatch(img, / alt=""/, `${url}: ${img}`)
  }
  assert.match(html('/'), /<img [^>]*gebaeudereinigung-reinigungskraefte-eingang-[^>]*alt="[^"]{10,}"/)
})

test('Website: Vorschau in Google und beim Teilen – Symbol, Bildbeschreibung, Bilder in den Daten', () => {
  const vorhanden = new Set(alle(ziel))
  for (const d of ['favicon.ico', 'icon-192.png', 'apple-touch-icon.png']) assert.ok(vorhanden.has(d), d)
  // Symbol = Logo unverändert (aus dem App-Symbol); favicon.ico mit 16, 32 und 48 px (Google: Vielfaches von 48)
  const ico = readFileSync(join(ziel, 'favicon.ico'))
  assert.deepEqual([0, 1, 2].map((i) => ico[6 + 16 * i] || 256).sort((a, b) => a - b), [16, 32, 48])
  assert.ok(!vorhanden.has('icon.svg'))
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    assert.match(h, /<link rel="icon" href="\/favicon\.ico" sizes="48x48">\n<link rel="icon" href="\/icon-192\.png" type="image\/png" sizes="192x192">/, url)
    const alt = h.match(/<meta property="og:image:alt" content="([^"]+)">/)?.[1]
    assert.ok(alt?.length >= 10, `${url}: og:image:alt`)
    assert.ok(h.includes(`<meta name="twitter:image:alt" content="${alt}">`), `${url}: twitter:image:alt`)
  }
  const daten = (url) => [...html(url).matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]))
  const firma = daten('/').find((d) => d['@type'] === 'LocalBusiness')
  assert.equal(firma.logo['@type'], 'ImageObject')
  assert.ok(firma.logo.width >= 112 && firma.logo.height >= 112)
  assert.ok(Array.isArray(firma.image) && firma.image.every((u) => u.startsWith('https://www.cleanos.at/bilder/')))
  assert.match(daten('/leistungen/winterdienst/').find((d) => d['@type'] === 'Service').image, /\/bilder\/winterdienst-traktor-schneepflug-1920\.[0-9a-f]{8}\.webp$/)
  const artikel = daten('/ratgeber/reinigungsarten/').find((d) => d['@type'] === 'Article')
  const adressen = artikel.image.map((u) => (typeof u === 'string' ? u : u.contentUrl))
  assert.ok(adressen.length >= 2 && adressen.every((u) => vorhanden.has(u.replace('https://www.cleanos.at/', ''))))
})

test('Website: eigene Grafiken in den Ratgebern – Handy und PC, Alt-Text, Quelle, Bilddaten', () => {
  const vorhanden = new Set(alle(ziel))
  const sm = readFileSync(join(ziel, 'sitemap.xml'), 'utf8')
  const seiten = {
    'oenorm-d-2050-flaeche-pro-stunde': '/ratgeber/reinigungsqualitaet/',
    'rechenbeispiel-bueroreinigung-300-m2': '/ratgeber/kosten-gebaeudereinigung/',
    'raeumpflicht-gehsteig-skizze': '/ratgeber/raeum-und-streupflicht/',
    'hausbetreuung-oder-gebaeudereiniger-wer-darf-was': '/ratgeber/reinigungsunternehmen-auswaehlen/',
    'reinigungsarten-wie-oft': '/ratgeber/reinigungsarten/',
    'hausbetreuung-wer-zahlt': '/ratgeber/hausbetreuung-betriebskosten/',
  }
  assert.deepEqual(Object.keys(GRAFIKEN).sort(), Object.keys(seiten).sort())
  for (const [name, url] of Object.entries(seiten)) {
    const h = html(url)
    const fig = h.match(new RegExp(`<figure class="grafik"><picture><source media="\\(max-width: 640px\\)" srcset="/(grafiken/${name}-schmal\\.[0-9a-f]{8}\\.svg)" width="360" height="\\d+"><img src="/(grafiken/${name}\\.[0-9a-f]{8}\\.svg)" width="720" height="\\d+" alt="([^"]{40,})" loading="lazy" decoding="async"></picture><figcaption>`))
    assert.ok(fig, `${url}: Grafik ${name}`)
    for (const d of [fig[1], fig[2]]) {
      assert.ok(vorhanden.has(d), d)
      const svg = readFileSync(join(ziel, d), 'utf8')
      // als Bild ohne Skript und ohne style (CSP), mit Titel und Beschreibung, Herkunft im Bild
      assert.doesNotMatch(svg, /<script|style=|<style|href=/, d)
      assert.match(svg, /^<svg xmlns="http:\/\/www\.w3\.org\/2000\/svg" viewBox="0 0 \d+ \d+"[^>]*><title>[^<]+<\/title><desc>[^<]+<\/desc>/, d)
      assert.match(svg, /Quelle: [^<]{10,}<\/text>/, d)
      assert.match(svg, /cleanos\.at<\/text>/, d)
    }
    assert.ok(sm.includes(`<image:loc>https://www.cleanos.at/${fig[2]}</image:loc>`), `${name} in der Sitemap`)
    const artikel = [...h.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1])).find((d) => d['@type'] === 'Article')
    const bild = artikel.image.find((i) => i.contentUrl === `https://www.cleanos.at/${fig[2]}`)
    assert.ok(bild, `${url}: ImageObject`)
    assert.equal(bild.creator.name, 'Cleanos GmbH')
    assert.ok(bild.creditText && bild.copyrightNotice && bild.caption && bild.width === 720)
  }
  // Zahlen auch als Tabelle (für Screenreader und KI-Suchen) und genau dieselben wie im Bild
  const q = html('/ratgeber/reinigungsqualitaet/')
  assert.match(q, /<details class="zahlen"><summary>Die Werte als Tabelle<\/summary><table class="tabelle">/)
  const svg = grafikSvg('oenorm-d-2050-flaeche-pro-stunde')
  for (const w of ['180', '250', '450', '60', '90', '120', '65', '140', '200']) {
    assert.ok(svg.includes(`>${w}\u00a0m²<`), `Grafik: ${w}`)
    assert.ok(q.includes(`<td>${w}&nbsp;m²</td>`), `Tabelle: ${w}`)
  }
  // Rechenbeispiel stimmt: 300 m² ÷ 180 m²/h = 100 min; × 2 je Woche × 52/12 ≈ 14 h
  assert.equal((300 / 180) * 60, 100)
  assert.equal(Math.round(((100 * 2 * 52) / 12 / 60) * 10) / 10, 14.4)
  // keine Beschriftung ragt aus dem Bild (geschätzte Breite, Arial-Maße mit Reserve)
  for (const name of Object.keys(GRAFIKEN)) {
    for (const fassung of ['breit', 'schmal']) {
      const s = grafikSvg(name, fassung)
      const b = Number(/viewBox="0 0 (\d+)/.exec(s)[1])
      for (const [, x, gr, fett, anker, t] of s.matchAll(/<text x="([\d.]+)" y="[\d.]+" font-size="([\d.]+)"( font-weight="700")?[^>]*?(?: text-anchor="(\w+)")?>([^<]*)<\/text>/g)) {
        const w = textBreite(t.replace(/&amp;/g, '&'), Number(gr), !!fett)
        const links = anker === 'end' ? x - w : anker === 'middle' ? x - w / 2 : Number(x)
        assert.ok(links >= 0 && links + w <= b + 0.5, `${name} (${fassung}): „${t}“ ragt hinaus`)
      }
    }
  }
})

test('Website: alle internen Links und Bilder zeigen auf vorhandene Dateien', () => {
  const vorhanden = new Set(alle(ziel))
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    for (const [, ziel2] of h.matchAll(/\s(?:href|src)="(\/[^"#?]*)/g)) {
      const datei = ziel2.endsWith('/') ? `${ziel2.slice(1)}index.html` : ziel2.slice(1)
      assert.ok(vorhanden.has(datei) || ziel2 === '/anfrage.php', `${url}: Link ins Leere ${ziel2}`)
    }
    for (const [, set] of h.matchAll(/srcset="([^"]+)"/g))
      for (const teil of set.split(',')) assert.ok(vorhanden.has(teil.trim().split(' ')[0].slice(1)), `${url}: ${teil}`)
    for (const [, pfad, id] of h.matchAll(/href="(\/[^"#]*)#([a-z-]+)"/g))
      assert.match(readFileSync(join(ziel, dateiVon(pfad)), 'utf8'), new RegExp(`id="${id}"`), `${url}: Sprungmarke ${pfad}#${id} fehlt`)
    for (const [, id] of h.matchAll(/href="#([a-z-]+)"/g)) assert.match(h, new RegExp(`id="${id}"`), `${url}: Sprungmarke #${id} fehlt`)
  }
})

test('Website: bei Google für Salzburg, Hallein und Tennengau aufgestellt', () => {
  const firma = JSON.parse(readFileSync(join(QUELLE, 'firma.json'), 'utf8'))
  const sitemap = readFileSync(join(ziel, 'sitemap.xml'), 'utf8')
  // jede Gebietsseite: eigene Seite, in der Sitemap, im Menü und in der Fußzeile jeder Seite
  for (const r of firma.regionen) {
    assert.ok(ergebnis.seiten.some((s) => s.url === r.pfad), `Seite fehlt: ${r.pfad}`)
    assert.ok(sitemap.includes(`${firma.domain}${r.pfad}<`), `Sitemap: ${r.pfad}`)
    const h = html(r.pfad)
    assert.match(h, new RegExp(`<h1>Gebäudereinigung (in|im) [^<]*${r.name}`), `${r.pfad}: h1`)
    assert.match(h.match(/<title>([^<]+)</)[1], new RegExp(`^Gebäudereinigung ${r.name}`), `${r.pfad}: Titel`)
    assert.match(h, /class="fragen"/, `${r.pfad}: häufige Fragen`)
  }
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    for (const r of firma.regionen) assert.ok(h.includes(`<a class="unter" href="${r.pfad}"`) && h.includes(`<li><a href="${r.pfad}">`), `${url}: Link auf ${r.pfad} in Menü und Fußzeile`)
  }
  // Menü: „Leistungen“ und „Einsatzgebiet“ klappen auf (ohne JavaScript); offen ist nur die Gruppe der aktuellen Seite
  const gruppen = (url) => [...html(url).matchAll(/<details class="gruppe"( open)?><summary[^>]*>([^<]+)<\/summary>/g)].map((m) => `${m[2]}${m[1] ? ' offen' : ''}`)
  assert.deepEqual(gruppen('/'), ['Leistungen', 'Einsatzgebiet'])
  assert.deepEqual(gruppen('/leistungen/winterdienst/'), ['Leistungen offen', 'Einsatzgebiet'])
  assert.deepEqual(gruppen('/gebaeudereinigung-hallein/'), ['Leistungen', 'Einsatzgebiet offen'])
  assert.match(html('/leistungen/'), /<summary class="aktiv">Leistungen<\/summary><a class="unter" href="\/leistungen\/" aria-current="page">Alle Leistungen im Überblick<\/a>/)
  assert.match(html('/leistungen/winterdienst/'), /<a class="unter" href="\/leistungen\/winterdienst\/" aria-current="page">/)
  // Startseite: Suchbegriffe in Titel und h1, Kacheln auf die Gebiete
  const start = html('/')
  assert.match(start.match(/<title>([^<]+)</)[1], /^Gebäudereinigung Salzburg, Hallein &amp; Tennengau/)
  assert.match(start.match(/<h1>([\s\S]*?)<\/h1>/)[1], /Gebäudereinigung in Salzburg, Hallein und im Tennengau/)
  for (const r of firma.regionen) assert.ok(start.includes(`<a href="${r.pfad}">Gebäudereinigung ${r.name}</a></h3>`), `Start: Kachel ${r.name}`)
  // strukturierte Daten: Einsatzgebiet als Bezirk und Orte; jede Leistung als Dienstleistung mit Anbieter
  const daten = (h) => [...h.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]))
  const firmaLd = daten(start).find((d) => d['@type'] === 'LocalBusiness')
  const gebiete = firmaLd.areaServed.map((a) => a.name)
  for (const o of ['Tennengau (Bezirk Hallein)', 'Salzburg', 'Hallein', 'Kuchl', 'Abtenau', 'Anif']) assert.ok(gebiete.includes(o), `areaServed: ${o}`)
  for (const l of JSON.parse(readFileSync(join(QUELLE, 'leistungen.json'), 'utf8'))) {
    const h = html(l.pfad)
    const dienst = daten(h).find((d) => d['@type'] === 'Service')
    assert.equal(dienst?.name, l.titel, `${l.pfad}: Service`)
    assert.equal(dienst.provider['@id'], `${firma.domain}/#firma`)
    assert.ok(dienst.areaServed.length > 10, `${l.pfad}: areaServed`)
    const ohneZus = h.replace(/<span class="zus">([^<]*)<\/span>/g, '$1')
    assert.match(ohneZus, new RegExp(`<h2>${l.titel} in Salzburg, Hallein und im Tennengau</h2>`), `${l.pfad}: Einsatzgebiet`)
    assert.match(h.match(/<meta name="description" content="([^"]+)"/)[1], /Salzburg/, `${l.pfad}: Beschreibung ohne Ort`)
  }
})

test('Website: Logo und Aufbau wie die bisherige Seite, Schrift vom eigenen Server', () => {
  const vorhanden = new Set(alle(ziel))
  const css = html('/').match(/<style>([\s\S]*?)<\/style>/)[1]
  const schrift = css.match(/url\(\/?(schrift\/open-sans\.[0-9a-f]{8}\.woff2)\)/)
  assert.ok(schrift && vorhanden.has(schrift[1]), 'Open Sans fehlt im CSS oder im Bau')
  assert.ok(vorhanden.has('schrift/OFL.txt'), 'Lizenz der Schrift fehlt')
  assert.match(readFileSync(join(ziel, '.htaccess'), 'utf8'), /font-src 'self'/)
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    // ganzes Logo (mit Unterzeile) oben, Schrift vorgeladen, großes Foto oben, Kontaktbereich mit Rasenfoto am Ende
    assert.match(h, /<a class="marke"[^>]*><img src="\/bilder\/cleanos-logo-240\.[0-9a-f]{8}\.png"[^>]*alt="Cleanos – Gebäudereinigung &amp; Facility Service"/, url)
    assert.ok(h.includes(`<link rel="preload" href="/${schrift[1]}" as="font" type="font/woff2" crossorigin>`), `${url}: Schrift nicht vorgeladen`)
    assert.match(h, /<section class="(held|seitenkopf)">\s*<picture>/, `${url}: großes Foto oben`)
    assert.equal(h.match(/Wir freuen uns, von(?: |&nbsp;)Ihnen zu(?: |&nbsp;)hören!/g)?.length, 1, `${url}: Kontaktbereich am Ende`)
    assert.match(h, /gruenflaechenpflege-rasen-maehen-\d+\.[0-9a-f]{8}\.(avif|webp)/, url)
  }
  // Winterdienst: KI-Bild mit Räumtraktor oben, am Handy etwas rechts der Mitte; ohne eingeblendeten Fotonachweis
  assert.match(html('/leistungen/winterdienst/'), /<section class="seitenkopf">\s*<picture>[^]*?<img [^>]*winterdienst-traktor-schneepflug-1280[^>]*class="fokus-57"/)
  assert.match(css, /\.fokus-57 ?\{ ?object-position: ?57% 50%;? ?\}/)
  for (const url of ['/', '/leistungen/winterdienst/', '/ratgeber/raeum-und-streupflicht/']) {
    assert.doesNotMatch(html(url), /bildnachweis|creativecommons\.org/, url)
  }
  assert.match(html('/impressum/'), /<h2>Bildnachweis<\/h2>\s*<p>[^<]*einzelne Bilder sind mit KI erzeugt\.<\/p>/)
})

test('Website: klein und schnell (eingebettetes CSS, sichtbarer Teil im ersten Datenpaket)', () => {
  // eingebettet, komprimiert etwa ein Viertel davon; die Seite als Ganzes bleibt unter 15 KB (unten)
  assert.ok(ergebnis.cssBytes < 33000, `CSS ${ergebnis.cssBytes} B`)
  for (const s of ergebnis.seiten) {
    assert.ok(s.gzip < 18000, `${s.url}: ${s.gzip} B komprimiert`)
    // Kopf, CSS und Kopfbild bis zum Ende des ersten Abschnitts passen in das erste Datenpaket (rund 14 KB):
    // der Browser zeichnet das Erste, was man sieht, ohne auf den Rest zu warten
    const h = html(s.url)
    const bisKopfende = h.slice(0, h.indexOf('</section>', h.indexOf('<main')))
    assert.ok(gzipSync(bisKopfende, { level: 9 }).length < 14000, `${s.url}: sichtbarer Teil zu groß`)
  }
  // Bild im sichtbaren Bereich: sofort und mit Vorrang, die übrigen erst beim Scrollen
  const start = html('/')
  assert.match(start, /<img [^>]*gebaeudereinigung-reinigungskraefte-eingang-1280[^>]*fetchpriority="high"/)
  assert.ok((start.match(/loading="lazy"/g) || []).length >= 6)
  for (const d of alle(join(ziel, 'bilder'))) assert.ok(statSync(join(ziel, 'bilder', d)).size < 150000, `Bild zu groß: ${d}`)
})

test('Website: Kopffoto am Handy hochkant als quadratischer Ausschnitt, gleicher Fokus, Querformat unverändert', () => {
  const vorhanden = new Set(alle(ziel))
  const bilder = JSON.parse(readFileSync(join(QUELLE, 'bilder', 'bilder.json'), 'utf8'))
  let gezaehlt = 0
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    const kopf = h.match(/<section class="(?:held|seitenkopf)">\s*<picture>([^]*?)<\/picture>/)?.[1]
    if (!kopf) continue
    const quellen = [...kopf.matchAll(/<source ([^>]+)>/g)].map((m) => m[1])
    // zuerst AVIF und WebP für Handys im Hochformat, dann das ganze Foto wie bisher
    assert.equal(quellen.length, 3, `${url}: drei Quellen im Kopffoto`)
    for (const [i, typ] of [[0, 'avif'], [1, 'webp']]) {
      assert.match(quellen[i], new RegExp(`^media="\\(max-width: 540px\\) and \\(max-aspect-ratio: 3/4\\)" type="image/${typ}" srcset="[^"]+" sizes="\\d+vh" width="(\\d+)" height="\\1"$`), `${url}: Hochformat ${typ}`)
      for (const [, datei] of quellen[i].matchAll(/\/(bilder\/[a-z0-9-]+-hochformat-\d+\.[0-9a-f]{8}\.(?:avif|webp)) \d+w/g)) assert.ok(vorhanden.has(datei), `${url}: ${datei} fehlt`)
    }
    assert.doesNotMatch(quellen[2], /media=/, `${url}: ganzes Foto ohne media`)
    // der Ausschnitt stammt vom selben Foto wie das Querformat
    const foto = kopf.match(/<img src="\/bilder\/([a-z0-9-]+?)-\d+\.[0-9a-f]{8}\.webp"/)[1]
    assert.ok(quellen[0].includes(`/bilder/${foto}-hochformat-`) && quellen[1].includes(`/bilder/${foto}-hochformat-`), `${url}: Ausschnitt von einem anderen Foto`)
    gezaehlt++
  }
  assert.ok(gezaehlt >= 20, `nur ${gezaehlt} Seiten mit Kopffoto`)
  for (const [name, v] of Object.entries(bilder)) {
    if (!name.startsWith('held-') || name === 'held-rasen') continue
    assert.ok(v.hoch, `${name}: kein Hochformat-Ausschnitt (website/werkzeug/bilder.py → hochkant)`)
    // höchstens so groß wie die Höhe des größten Querformats: gleiche Schärfe, nicht mehr Daten
    assert.equal(v.hoch.breiten.at(-1), Math.round((Math.max(...v.breiten) * v.verhaeltnis[1]) / v.verhaeltnis[0]), name)
  }
  // Fokus aus bilder.json landet als Klasse am Bild (Kontakt 85 %, Winterdienst 57 %), Mitte ohne Klasse
  assert.match(html('/kontakt/'), /<img [^>]*class="fokus-85"/)
  assert.match(html('/ratgeber/raeum-und-streupflicht/'), /<img [^>]*class="fokus-57"/)
  assert.doesNotMatch(html('/'), /class="fokus-/)
})

test('Website: Bewegung nur ohne „Bewegung reduzieren“, Kopffoto nie ausgeblendet, Leseleiste nur in Artikeln', () => {
  // Blöcke @media (prefers-reduced-motion:no-preference){…} herausnehmen; im Rest darf keine Bewegung stehen.
  // (::details-content fängt die Regel *::before im reduce-Block nicht ein, darum muss das hier stimmen.)
  const ohneBewegung = (css) => {
    let aus = ''
    let i = 0
    const marke = '@media(prefers-reduced-motion:no-preference){'
    while (i < css.length) {
      const j = css.indexOf(marke, i)
      if (j < 0) { aus += css.slice(i); break }
      aus += css.slice(i, j)
      let tiefe = 1
      let k = j + marke.length
      for (; k < css.length && tiefe; k++) tiefe += css[k] === '{' ? 1 : css[k] === '}' ? -1 : 0
      i = k
    }
    return aus
  }
  for (const { url } of ergebnis.seiten) {
    const css = /<style>([\s\S]*?)<\/style>/.exec(html(url))[1]
    const rest = ohneBewegung(css)
    assert.match(css, /@view-transition\{navigation:auto\}/, `${url}: Seitenwechsel`)
    assert.doesNotMatch(rest, /@view-transition|view-transition-name|::view-transition/, `${url}: Seitenwechsel außerhalb`)
    assert.doesNotMatch(rest, /::details-content\{[^}]*transition/, `${url}: Aufklappen außerhalb`)
    assert.doesNotMatch(rest, /allow-discrete/, `${url}: Aufklappen (Popover, Menü) außerhalb`)
    assert.doesNotMatch(rest, /animation:[^;}]*\b(abdunkeln|einschweben|wischen|heben|zurueckbleiben|aufdecken|glanz|vorbeiziehen|tupfen|klingeln|ziehen|wachsen)\b/, `${url}: Bewegung außerhalb`)
    // Auftritt: das Kopffoto wird nur gezoomt, nie ausgeblendet (es ist das größte Element der Seite)
    assert.doesNotMatch(css, /@keyframes einschweben\{[^}]*opacity/, `${url}: Foto ausgeblendet`)
    const artikel = url.startsWith('/ratgeber/') && url !== '/ratgeber/'
    assert.equal(html(url).includes('class="leise stand"'), artikel, `${url}: Stand-Zeile`)
    assert.equal(/\.stand:+before\{[^}]*animation:lesen/.test(css), artikel, `${url}: Leseleiste`)
  }
})

test('Website: Bürozeiten aus firma.json (Gruppen, Fehler bei falscher Angabe), in Text und strukturierten Daten', () => {
  const z = buerozeiten({ Mo: '08:00-17:00', Di: '08:00-17:00', Mi: '08:00-17:00', Do: '8:00-17:00', Fr: '08:00-14:00' })
  assert.deepEqual(z.gruppen.map((g) => [g.tage.map((d) => d.k).join(','), g.von, g.bis]), [['Mo,Di,Mi,Do', '08:00', '17:00'], ['Fr', '08:00', '14:00']])
  assert.equal(z.tage.length, 7)
  // geschützte Leerzeichen: „8–17 Uhr“ bricht nicht um
  const leer = (s) => s.replace(/\u00a0/g, ' ')
  assert.equal(leer(zeitenKurz(z)), 'Mo–Do 8–17 Uhr, Fr 8–14 Uhr')
  assert.ok(zeitenKurz(z).includes('17\u00a0Uhr'))
  // gleiche Zeiten, aber nicht nebeneinander: zwei Gruppen; halbe Stunden österreichisch mit Punkt
  assert.equal(leer(zeitenKurz(buerozeiten({ Mo: '07:30-12:00', Mi: '07:30-12:00' }))), 'Mo 7.30–12 Uhr, Mi 7.30–12 Uhr')
  assert.deepEqual(buerozeiten(''), { tage: [], gruppen: [] })
  assert.throws(() => buerozeiten({ Mo: '8-17' }), /keine Zeit/)
  assert.throws(() => buerozeiten({ Mo: '17:00-08:00' }), /keine Zeit/)
  assert.throws(() => buerozeiten({ Montag: '08:00-17:00' }), /unbekannter Tag/)

  const firma = JSON.parse(readFileSync(join(QUELLE, 'firma.json'), 'utf8'))
  const echt = buerozeiten(firma.oeffnungszeiten)
  const start = html('/')
  const daten = [...start.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1])).find((d) => d['@type'] === 'LocalBusiness')
  assert.deepEqual(daten.openingHoursSpecification, echt.gruppen.map((g) => ({ '@type': 'OpeningHoursSpecification', dayOfWeek: g.tage.map((d) => `https://schema.org/${d.en}`), opens: g.von, closes: g.bis })))
  // Text auf der Seite (ohne Tags): im Band, im Kontakt-Knopf und in der Fußzeile
  const text = nurText(start).replace(/\u00a0/g, ' ')
  assert.ok((text.match(new RegExp(zeitenKurz(echt).replace(/\u00a0/g, ' '), 'g')) || []).length >= 2, 'Bürozeiten im Text')
  // Wochenübersicht: sieben Zeilen, Balken so lang wie die Zeit (Achse ab 6 Uhr)
  const woche = start.match(/<table class="woche">[\s\S]*?<\/table>/)[0]
  assert.equal((woche.match(/<tr/g) || []).length, 7)
  assert.match(start, /<\/table><div class="skala" aria-hidden="true"><span>6<\/span>/)
  assert.match(woche, /<th scope="row">Montag<\/th><td class="balken"><svg viewBox="0 0 12 1"[^>]*><rect x="2" width="9" height="1"\/>/)
  assert.match(woche, /<th scope="row">Samstag<\/th><td class="balken"><svg[^>]*><\/svg><\/td><td>geschlossen<\/td>/)
})

test('Website: Kontakt-Knopf unten rechts auf jeder Seite (klappt ohne JavaScript auf), keine Leiste mehr', () => {
  for (const { url } of ergebnis.seiten) {
    const h = html(url)
    assert.doesNotMatch(h, /class="schnell"/, url)
    assert.equal((h.match(/popovertarget="direkt-menue"/g) || []).length, 2, `${url}: öffnen und schließen`)
    assert.match(h, /<div class="direkt-menue" id="direkt-menue" popover>/, url)
    const menue = h.match(/<div class="direkt-menue"[\s\S]*?<\/div>\s*<button/)[0]
    assert.deepEqual([...menue.matchAll(/href="([^"]+)"/g)].map((m) => m[1]), ['tel:+43624521901', 'mailto:office@cleanos.at', '/kontakt/#anfrage'], url)
    assert.match(h, /popovertargetaction="hide" aria-label="Schließen"/, url)
  }
})

test('Website: CSP erlaubt genau die eingebetteten Stylesheets (Hash je Seite), jede Seite nur mit dem CSS, das sie braucht', () => {
  const ht = readFileSync(join(ziel, '.htaccess'), 'utf8')
  const erlaubt = ht.match(/style-src ([^;"]+)/)[1].trim().split(/\s+/).map((h) => h.replace(/'/g, ''))
  const css = (url) => html(url).match(/<style>([\s\S]*?)<\/style>/)[1]
  const benutzt = new Set()
  for (const { url } of ergebnis.seiten) {
    const hash = `sha256-${createHash('sha256').update(css(url)).digest('base64')}`
    assert.ok(erlaubt.includes(hash), `${url}: Hash fehlt in der .htaccess`)
    benutzt.add(hash)
  }
  assert.equal(erlaubt.length, benutzt.size, 'keine Hashes für CSS, das keine Seite hat')
  assert.match(ht, /default-src 'none'/)
  assert.match(ht, /form-action 'self'/)
  // Skripte: nur die Vorlade-Regeln, kein JavaScript (kein 'self', kein Hash, kein 'unsafe-inline')
  assert.match(ht, /script-src 'inline-speculation-rules';/)
  // Blöcke nur, wo sie gebraucht werden
  assert.match(css('/kontakt/'), /\.formular\{display/)
  assert.doesNotMatch(css('/ratgeber/reinigungsarten/'), /\.formular\{display|\.person\{background|\.gruenbox\{position/)
  assert.match(css('/'), /\.gruenbox\{position/)
  assert.doesNotMatch(css('/'), /\.person\{background/)
  assert.match(css('/unternehmen/'), /\.person\{background/)
  assert.match(css('/ratgeber/reinigungsqualitaet/'), /\.tabelle\{/)
  // alles, was immer gebraucht wird, steht überall (Kopf, Menü, Fuß)
  for (const { url } of ergebnis.seiten) assert.match(css(url), /\.menue[^{]*\{[\s\S]*\.fuss-leiste\{/, url)
  // eine Regel, die keine Klasse des Blocks braucht, bricht den Bau ab
  assert.throws(() => cssTeile('a{color:red}/* nur mit: .team */.team{x:1}.person{y:2}/* ende */'), /\.person/)
  assert.equal(cssTeile('a{}/* nur mit: .team .person */.team{}@media (max-width: 9px){.person{}}/* ende */b{}').length, 3)
})

test('Website: .htaccess leitet alte WordPress-Adressen weiter, nur für die eigene Domain', () => {
  const ht = readFileSync(join(ziel, '.htaccess'), 'utf8')
  assert.match(ht, /RewriteRule \^unterhaltsreinigung1\/\?\$ \/leistungen\/unterhaltsreinigung\/ \[R=301,L,NE\]/)
  assert.match(ht, /RewriteRule \^team\/\?\$ \/unternehmen\/#team \[R=301,L,NE\]/)
  assert.match(ht, /RewriteRule \^schmutzmatten\/\?\$ \/leistungen\/schmutzmatten\/ /)
  assert.match(ht, /RewriteCond %\{HTTP_HOST\} \^cleanos\\\.at\$ \[NC\]\n {2}RewriteRule \^ https:\/\/www\.cleanos\.at%\{REQUEST_URI\}/)
  // Sprungmarke: genau so viele Regeln überspringen, wie danach nur für die Domain gelten
  const [, n] = ht.match(/\[S=(\d+)\]/)
  const danach = ht.slice(ht.indexOf('[S=')).split('</IfModule>')[0]
  assert.equal((danach.match(/^\s*RewriteRule /gm) || []).length, Number(n))
  // Kein X-Frame-Options und keine Sperre von .json: würde die App in einem Unterordner stören
  assert.doesNotMatch(ht, /X-Frame-Options|\.json/)
  assert.throws(() => htaccessFuer({ cssHash: 'sha256-x', weiterleitungen: { 'alt seite': '/' }, domain: 'https://www.cleanos.at' }), /Pfade/)
})

test('Website: sitemap.xml und robots.txt nur mit öffentlichen Seiten', () => {
  const sm = readFileSync(join(ziel, 'sitemap.xml'), 'utf8')
  // lastmod: echtes Änderungsdatum je Seite (Git bzw. Artikeldatum), nie in der Zukunft
  const tage = [...sm.matchAll(/<lastmod>([^<]+)<\/lastmod>/g)].map((m) => m[1])
  assert.ok(tage.length >= 20)
  for (const t of tage) assert.ok(/^\d{4}-\d{2}-\d{2}$/.test(t) && t <= new Date().toISOString().slice(0, 10), t)
  const { artikel } = leseSeite(readFileSync(join(QUELLE, 'seiten', 'ratgeber', 'raeum-und-streupflicht.html'), 'utf8'), 'x.html').meta
  assert.match(sm, new RegExp(`raeum-und-streupflicht/</loc><lastmod>${artikel.geaendert || artikel.veroeffentlicht}</lastmod>`))
  // Bilder je Seite in der Sitemap (Google Bilder), mit sprechenden Dateinamen
  assert.match(sm, /xmlns:image="http:\/\/www\.google\.com\/schemas\/sitemap-image\/1\.1"/)
  assert.match(sm, /<loc>https:\/\/www\.cleanos\.at\/leistungen\/winterdienst\/<\/loc>[^\n]*<image:loc>https:\/\/www\.cleanos\.at\/bilder\/winterdienst-traktor-schneepflug-1920\.[0-9a-f]{8}\.webp<\/image:loc>/)
  assert.doesNotMatch(sm, /gruenflaechenpflege-rasen-maehen/, 'Schmuckbild im Fuß gehört nicht in die Sitemap')
  assert.match(sm, /leistungen\/winterdienst\//)
  const seitenLocs = [...sm.matchAll(/<url><loc>([^<]+)<\/loc>/g)].map((m) => m[1]).join('\n')
  assert.doesNotMatch(seitenLocs, /danke|fehler|404|bewertung/)
  assert.match(sm, /ratgeber\/raeum-und-streupflicht\//)
  assert.match(readFileSync(join(ziel, 'robots.txt'), 'utf8'), /Sitemap: https:\/\/www\.cleanos\.at\/sitemap\.xml/)
})

test('Website: strukturierte Daten ohne offene Angaben', () => {
  const ld = JSON.parse(html('/').match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1])
  assert.equal(ld['@type'], 'LocalBusiness')
  assert.equal(ld.address.postalCode, '5400')
  assert.equal(ld.vatID, 'ATU81157427')
  assert.doesNotMatch(JSON.stringify(ld), /⟨/)
  const bc = [...html('/leistungen/winterdienst/').matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]))
  assert.deepEqual(bc.find((j) => j['@type'] === 'BreadcrumbList').itemListElement.map((i) => i.name), ['Start', 'Leistungen', 'Winterdienst'])
})

test('Website: offene Angaben (⟨…⟩) werden gemeldet, streng bricht ab', async () => {
  // In firma.json ist die Firmenbuchnummer noch offen: steht auf dem Impressum
  const offen = ergebnis.offen.map((o) => o.text)
  if (offen.length) {
    assert.ok(ergebnis.offen.every((o) => o.seiten.length > 0))
    const z2 = mkdtempSync(join(tmpdir(), 'website-'))
    try {
      await assert.rejects(baue({ ziel: z2, leise: true, streng: true }), /offene Angabe/)
    } finally {
      rmSync(z2, { recursive: true, force: true })
    }
  }
})

test('Website: Formular-Einstellungen aus firma.json, Adressen geprüft', () => {
  const php = einstellungenPhp({ name: 'Cleanos GmbH', kurzname: 'Cleanos', email: 'office@cleanos.at', formular: { angebot: ['office@cleanos.at'], bewerbung: 'verwaltung@cleanos.at' } })
  assert.match(php, /^<\?php\n/)
  assert.match(php, /verwaltung@cleanos\.at/)
  assert.throws(() => einstellungenPhp({ name: 'x', email: 'office@cleanos.at', formular: { angebot: ['kein-mail'] } }), /keine E-Mail/)
  assert.ok(existsSync(join(ziel, 'privat', '.htaccess')))
  assert.match(readFileSync(join(ziel, 'privat', '.htaccess'), 'utf8'), /Require all denied/)
})

test('Website: Feinsatz – keine Zeile beginnt mit Strich, Nummern und Abkürzungen bleiben zusammen', () => {
  const nb = '\u00a0'
  const roh = '<head><title>A – B</title></head><body id="x" data-t="a – b"><p>Cleanos GmbH – Ihr Partner, z. B. in St. Koloman: +43 6245 21 901, 5400 Hallein, 350 m², 3 m breit, ab 1. März, § 14 UGB, Art. 6 Abs. 1 lit. f, FN 637211a, so geht\'s, HACCP-Standard und 24/7-Notrufnummer von 6–22 Uhr, Glas- und Fassaden.</p><script>x = "a – b"</script><textarea>a – b</textarea></body>'
  const aus = feinsatz(roh)
  assert.ok(aus.includes(`<p>Cleanos${nb}GmbH${nb}– Ihr Partner, z.${nb}B. in St.${nb}Koloman: +43${nb}6245${nb}21${nb}901, 5400${nb}Hallein, 350${nb}m², 3${nb}m breit, ab 1.${nb}März, §${nb}14${nb}UGB, Art.${nb}6${nb}Abs.${nb}1${nb}lit.${nb}f, FN${nb}637211a, so geht’s, <span class="zus">HACCP-Standard</span> und <span class="zus">24/7-Notrufnummer</span> von <span class="zus">6–22</span>${nb}Uhr, <span class="zus">Glas- und</span> Fassaden.</p>`), aus)
  assert.ok(feinsatz('<body><p>laut ÖNORM D 2050, EN 13549 und ISO 9001</p></body>').includes(`laut ÖNORM${nb}D${nb}2050, EN${nb}13549 und ISO${nb}9001`))
  // Gesetzesstellen bleiben in einer Zeile
  assert.ok(feinsatz('<body><p>(§ 21 Abs. 1 Z 8 MRG, § 93 Abs. 1 StVO, § 365e GewO)</p></body>').includes(`(§${nb}21${nb}Abs.${nb}1${nb}Z${nb}8${nb}MRG, §${nb}93${nb}Abs.${nb}1${nb}StVO, §${nb}365e${nb}GewO)`))
  // Kopf, Attribute, Skripte und Formularfelder bleiben unverändert
  assert.ok(aus.startsWith('<head><title>A – B</title></head><body id="x" data-t="a – b">'))
  assert.ok(aus.includes('<script>x = "a – b"</script><textarea>a – b</textarea>'))
  // in Auswahllisten keine Auszeichnung (dort wäre <span> ungültig)
  assert.equal(feinsatz('<body><select><option>14-tägig</option></select></body>'), '<body><select><option>14-tägig</option></select></body>')

  // auf den gebauten Seiten: Telefonnummer und „§ 14“ bricht nicht um, kein Absatz beginnt eine Zeile mit „–“
  const impressum = html('/impressum/')
  assert.ok(impressum.includes(`+43${nb}6245${nb}21${nb}901`))
  assert.ok(impressum.includes(`§${nb}14`))
  for (const { url } of ergebnis.seiten) {
    const roh = html(url).split('<body')[1].replace(/<(script|select|textarea)[\s\S]*?<\/\1>/g, '')
    const body = roh.replace(/<[^>]+>/g, '')
    assert.ok(!body.includes(' – '), `${url}: Gedankenstrich ohne geschütztes Leerzeichen davor`)
    // kein Wort mit Binde-, Gedanken- oder Schrägstrich außerhalb von <span class="zus"> (könnte am Strich umbrechen)
    let ohneZus = roh
    for (let alt = ''; alt !== ohneZus; ) [alt, ohneZus] = [ohneZus, ohneZus.replace(/<span class="zus">[^<]*<\/span>/g, '')]
    const rest = ohneZus.replace(/<[^>]+>/g, ' ').match(/\S*[\p{L}\p{N}][-–/][\p{L}\p{N}]\S*/u)
    assert.equal(rest, null, `${url}: „${rest?.[0]}“ kann am Strich umbrechen`)
  }
  // keine Silbentrennung im CSS, keine weichen Trennstellen
  assert.doesNotMatch(readFileSync(join(QUELLE, 'vorlage', 'stil.css'), 'utf8'), /hyphens:\s*auto|overflow-wrap:\s*(anywhere|break-word)|word-break/)
  for (const { url } of ergebnis.seiten) assert.doesNotMatch(html(url), /&shy;|\u00ad/, url)
})

test('Website: Anfrageformular auf jeder Leistungsseite, Leistung schon angehakt', () => {
  const haken = (h) => [...h.matchAll(/<input type="checkbox" name="leistungen\[\]" value="([^"]+)"( checked)?>/g)].filter((m) => m[2]).map((m) => m[1])
  for (const l of JSON.parse(readFileSync(join(QUELLE, 'leistungen.json'), 'utf8'))) {
    const h = html(l.pfad)
    assert.equal((h.match(/<form /g) || []).length, 1, l.pfad)
    assert.match(h, /<section class="abschnitt(?: grau)?" id="anfrage">/, l.pfad)
    assert.deepEqual(haken(h), [l.titel], l.pfad)
    assert.ok(h.includes(`<input type="hidden" name="seite" value="${l.pfad}">`), l.pfad)
    assert.match(h, /<a class="knopf pille" href="#anfrage">/, l.pfad)
  }
  const kontakt = html('/kontakt/')
  assert.deepEqual(haken(kontakt), [])
  // Vorschaubild beim Teilen: Foto der Seite, Startseite und Seiten ohne eigenes Foto wie bisher
  const og = (url) => html(url).match(/<meta property="og:image" content="[^"]*\/bilder\/([a-z-]+)\.[0-9a-f]{8}\.jpg">/)?.[1]
  // (Dateiname wie das Foto, aus dem es geschnitten ist, mit -vorschau)
  assert.equal(og('/'), 'gebaeudereinigung-reinigungskraefte-eingang-vorschau')
  assert.equal(og('/leistungen/glas-und-fassadenreinigung/'), 'glasfassade-reinigen-seil-vorschau')
  assert.equal(og('/kontakt/'), 'kontakt-telefon-headset-vorschau')
  assert.equal(og('/impressum/'), 'fensterreinigung-abzieher-vorschau')
  assert.ok(kontakt.includes('<input type="hidden" name="seite" value="/kontakt/">'))
})

test('Website: /bewertung/ (QR-Code der Bewertungskarte) führt immer zu Google, nie zu einer eigenen Bewertung', () => {
  const link = 'https://g.page/r/CQxYz-12_ab/review'
  const ht = htaccessFuer({ cssHash: 'sha256-x', weiterleitungen: {}, domain: 'https://www.cleanos.at', bewertung: link })
  assert.match(ht, /RewriteRule \^bewertung\/\?\$ https:\/\/g\.page\/r\/CQxYz-12_ab\/review \[R=302,L,NE\]/)
  // nur unter www.cleanos.at: gehört zu den übersprungenen Regeln
  const [, n] = ht.match(/\[S=(\d+)\]/)
  const danach = ht.slice(ht.indexOf('[S=')).split('</IfModule>')[0]
  assert.equal((danach.match(/^\s*RewriteRule /gm) || []).length, Number(n))
  assert.ok(danach.includes('bewertung'))
  assert.match(htaccessFuer({ cssHash: 'sha256-x', weiterleitungen: {}, domain: 'https://www.cleanos.at', bewertung: 'https://search.google.com/local/writereview?placeid=ChIJ_ab-12' }), /writereview\?placeid=ChIJ_ab-12 \[R=302/)
  assert.doesNotMatch(htaccessFuer({ cssHash: 'sha256-x', weiterleitungen: {}, domain: 'https://www.cleanos.at' }), /bewertung/)
  // nichts, was die .htaccess verändern könnte
  for (const falsch of ['http://g.page/r/x/review', 'https://g.page/r/x y', 'https://g.page/r/%{HTTP_HOST}', 'https://g.page/r/$1', 'https://g.page/"x', 'javascript:alert(1)', 'https://g.page'])
    assert.throws(() => bewertungsLink({ bewertung: falsch }), /bewertung/, falsch)
  assert.equal(bewertungsLink({ bewertung: ` ${link} ` }), link)
  // ohne eingetragenen Link: Eintrag in Google Maps (nur sichere Zeichen für die .htaccess)
  const ohne = { name: 'Cleanos GmbH', adresse: { plz: '5400', ort: 'Hallein' }, bewertung: '' }
  assert.equal(googleBewertung(ohne), 'https://www.google.com/maps/search/?api=1&query=Cleanos+GmbH+5400+Hallein')
  assert.equal(googleBewertung({ ...ohne, bewertung: link }), link)
  assert.equal(bewertungsLink({ bewertung: googleBewertung(ohne) }), googleBewertung(ohne))
  // gebaute Seite und .htaccess: Knopf und Weiterleitung zu Google, nicht in der Sitemap, nicht im Index
  const google = googleBewertung(JSON.parse(readFileSync(join(QUELLE, 'firma.json'), 'utf8')))
  const h = html('/bewertung/')
  assert.ok(h.includes(`<a class="knopf" href="${google.replace(/&/g, '&amp;')}" rel="noopener">Auf Google bewerten</a>`))
  assert.doesNotMatch(h, /bald möglich|Rückmeldung per Telefon/)
  assert.ok(readFileSync(join(ziel, '.htaccess'), 'utf8').includes(`RewriteRule ^bewertung/?$ ${google} [R=302,L,NE]`))
  assert.match(h, /<meta name="robots" content="noindex, follow">/)
})

test('Bewertungskarte: QR-Code mit der festen Adresse /bewertung/, SVG und PNG', () => {
  const raster = qrRaster('https://www.cleanos.at/bewertung/')
  assert.equal(raster.length, 29) // Version 3, Fehlerkorrektur M
  // Suchmuster in drei Ecken: 7 × 7 mit dunklem Rand, hellem Ring und dunklem Kern
  for (const [y0, x0] of [[0, 0], [0, 22], [22, 0]]) {
    for (let i = 0; i < 7; i++) for (let j = 0; j < 7; j++) {
      const rand = i === 0 || i === 6 || j === 0 || j === 6
      const kern = i >= 2 && i <= 4 && j >= 2 && j <= 4
      assert.equal(raster[y0 + i][x0 + j], rand || kern, `Suchmuster bei ${y0},${x0}`)
    }
  }
  const svg = qrSvg(raster, { titel: 'QR <x>' })
  assert.match(svg, /^<svg xmlns="http:\/\/www\.w3\.org\/2000\/svg" viewBox="0 0 37 37"/) // 4 Module Ruhezone je Seite
  assert.match(svg, /<title>QR &lt;x&gt;<\/title>/)
  assert.match(svg, /d="M4 4h7v1h-7z/)
  const png = qrPng(raster, 1200)
  assert.deepEqual([...png.subarray(0, 8)], [0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a])
  assert.equal(png.readUInt32BE(16), 37 * 32)
  const firma = JSON.parse(readFileSync(join(QUELLE, 'firma.json'), 'utf8'))
  const html = karteHtml({ firma, qr: svg, logo: 'data:,', schrift: 'data:,' })
  assert.equal(html.match(/<section class="karte">/g).length, 4)
  assert.match(html, /<b>www\.cleanos\.at\/bewertung<\/b>/)
  assert.match(html, /@page \{ size: A4; margin: 0; \}/)
})

test('Website: für KI-Suchen lesbar – Fragen, Artikel, Fakten und llms.txt', () => {
  const daten = (url) => [...html(url).matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]))
  // Häufige Fragen: als FAQPage, genau so viele wie sichtbar, ohne HTML und Entitäten
  for (const url of ['/leistungen/winterdienst/', '/gebaeudereinigung-hallein/', '/ratgeber/raeum-und-streupflicht/']) {
    const faq = daten(url).find((j) => j['@type'] === 'FAQPage')
    assert.ok(faq, `${url}: FAQPage fehlt`)
    const sichtbar = html(url).split('<div class="fragen')[1]?.split('</div>')[0].match(/<summary>/g).length
    assert.equal(faq.mainEntity.length, sichtbar, url)
    for (const f of faq.mainEntity) {
      assert.doesNotMatch(f.name + f.acceptedAnswer.text, /[<>]|&[a-z]+;|\u00a0/, url)
      assert.ok(f.acceptedAnswer.text.length > 20, url)
    }
  }
  assert.ok(!daten('/kontakt/').some((j) => j['@type'] === 'FAQPage'), 'keine FAQPage ohne Fragen')
  assert.deepEqual(fragenAus('<div class="fragen text"><details><summary>Was &amp; wie?</summary><p>So, mit <a href="/x/">Link</a>.</p></details></div><details><summary>Menü</summary></details>'), [{ frage: 'Was & wie?', antwort: 'So, mit Link.' }])
  assert.equal(nurText('A&nbsp;B &#8211; C (<b>x</b>)'), 'A B – C (x)')
  // Ratgeber: Artikel mit Datum und Herausgeber, verlinkt aus Menü, Fußzeile, Startseite
  const art = daten('/ratgeber/raeum-und-streupflicht/').find((j) => j['@type'] === 'Article')
  assert.equal(art.headline, 'Räum- und Streupflicht für Hauseigentümer')
  assert.match(art.datePublished, /^\d{4}-\d{2}-\d{2}$/)
  assert.equal(art.publisher.name, 'Cleanos GmbH')
  // „Stand“ ist das letzte Änderungsdatum des Artikels
  const { artikel: ra } = leseSeite(readFileSync(join(QUELLE, 'seiten', 'ratgeber', 'raeum-und-streupflicht.html'), 'utf8'), 'x.html').meta
  const stand = ra.geaendert || ra.veroeffentlicht
  const [jahr, monat, tag] = stand.split('-').map(Number)
  const monatName = ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'][monat - 1]
  assert.match(html('/ratgeber/raeum-und-streupflicht/'), new RegExp(`Stand: <time datetime="${stand}">${tag}\\.(&nbsp;|\u00a0| )${monatName}(&nbsp;|\u00a0| )${jahr}</time>`))
  for (const url of ['/', '/kontakt/']) assert.match(html(url), /href="\/ratgeber\/"/, url)
  for (const a of ['raeum-und-streupflicht', 'reinigungsarten', 'kosten-gebaeudereinigung', 'reinigungsunternehmen-auswaehlen', 'reinigungsqualitaet', 'hausbetreuung-betriebskosten']) assert.match(html('/ratgeber/'), new RegExp(`href="/ratgeber/${a}/"`))
  assert.match(html('/'), /href="\/ratgeber\/raeum-und-streupflicht\/"/)
  // Übersicht: alle Artikel auch als Liste in den Daten, in derselben Reihenfolge wie die Karten
  const sammlung = daten('/ratgeber/').find((j) => j['@type'] === 'CollectionPage')
  const karten = [...html('/ratgeber/').matchAll(/<article class="kachel region"><h3>[\s\S]*?<a href="([^"]+)">/g)].map((m) => `https://www.cleanos.at${m[1]}`)
  assert.equal(sammlung.mainEntity['@type'], 'ItemList')
  assert.equal(sammlung.mainEntity.numberOfItems, karten.length)
  assert.deepEqual(sammlung.mainEntity.itemListElement.map((e) => e.url), karten)
  assert.ok(karten.length >= 6)
  // Firma: Fakten auf einen Blick und in den Daten für Google
  const ld = daten('/').find((j) => j['@type'] === 'LocalBusiness')
  assert.equal(ld.numberOfEmployees.value, 35)
  assert.ok(ld.knowsAbout.includes('Winterdienst'))
  const steckbrief = html('/unternehmen/').match(/<dl class="daten">([\s\S]*?)<\/dl>/)[1]
  for (const w of ['Gegründet', '2021', 'Raphael Wodnar', 'FN', '637211a', 'Tennengaus']) assert.ok(steckbrief.includes(w), `Steckbrief: ${w}`)
  // llms.txt: Kurzprofil mit Leistungen, Gebieten und Ratgeber, ohne offene Angaben
  const llms = readFileSync(join(ziel, 'llms.txt'), 'utf8')
  assert.match(llms, /^# Cleanos GmbH\n\n> /)
  assert.match(llms, /\[Winterdienst\]\(https:\/\/www\.cleanos\.at\/leistungen\/winterdienst\/\): /)
  assert.match(llms, /\[Gebäudereinigung Hallein\]\(https:\/\/www\.cleanos\.at\/gebaeudereinigung-hallein\/\)/)
  assert.match(llms, /## Ratgeber\n\n- \[Räum- und Streupflicht/)
  assert.doesNotMatch(llms, /⟨|undefined/)
})

test('Website: Vorschau-Server leitet Ordner weiter und stürzt nicht ab', async () => {
  const server = vorschauServer(ziel)
  await new Promise((r) => server.listen(0, '127.0.0.1', r))
  const basis = `http://127.0.0.1:${server.address().port}`
  try {
    const hol = (pfad) => fetch(basis + pfad, { redirect: 'manual' })
    const weiter = await hol('/leistungen/winterdienst')
    assert.equal(weiter.status, 301)
    assert.equal(weiter.headers.get('location'), '/leistungen/winterdienst/')
    assert.equal((await hol('/leistungen/winterdienst/')).status, 200)
    assert.equal((await hol('/gibt-es-nicht/')).status, 404)
    assert.equal((await hol('/bilder')).status, 404) // Ordner ohne index.html
    assert.equal((await hol('/privat/einstellungen.php')).status, 403)
  } finally {
    server.close()
  }
})

test('Website hochladen: Reihenfolge, eigener Ordner, App und WordPress erkannt', () => {
  const r = reihenfolge(['index.html', '.htaccess', 'kontakt/index.html', 'bilder/a.1234abcd.webp', 'anfrage.php', 'privat/einstellungen.php', 'favicon.ico', 'sitemap.xml'])
  assert.equal(r[0], 'bilder/a.1234abcd.webp')
  assert.deepEqual(r.slice(-3), ['kontakt/index.html', '.htaccess', 'index.html'])
  assert.ok(r.indexOf('anfrage.php') < r.indexOf('kontakt/index.html'))
  assert.throws(() => websiteZugang({ app: { host: 'ftp.x.at', benutzer: 'u', ordner: '/app' }, env: {} }), /Zielordner/)
  assert.throws(() => websiteZugang({ website: { host: 'ftp.x.at', benutzer: 'u', ordner: '/app/' }, app: { host: 'ftp.x.at', ordner: '/app' }, env: {} }), /Ordner der App/)
  const z = websiteZugang({ website: { ordner: '/website' }, app: { host: 'ftp.x.at', benutzer: 'u', ordner: '/app' }, env: {} })
  assert.deepEqual([z.host, z.benutzer, z.ordner, z.sicher], ['ftp.x.at', 'u', '/website', true])
  assert.deepEqual(zielPruefen(['wp-config.php', '.htaccess', 'index.php']), { app: false, wordpress: true, htaccess: true })
  assert.equal(zielPruefen(['.htaccess', 'index.html'], `# ${APP_MARKE}`).app, true)
})

// ---------- Formular (PHP), nur wenn PHP installiert ist ----------

const php = spawnSync('php', ['-v'], { encoding: 'utf8' })
const mitPhp = php.status === 0
const anfrage = join(QUELLE, 'php', 'anfrage.php')
function phpLauf(code, eingabe) {
  const r = spawnSync('php', ['-d', 'display_errors=stderr', '-r', `define('CLEANOS_TEST', 1); require ${JSON.stringify(anfrage)}; $in = json_decode(stream_get_contents(STDIN), true); ${code}`], { input: JSON.stringify(eingabe), encoding: 'utf8' })
  assert.equal(r.status, 0, r.stderr)
  assert.equal(r.stderr, '', r.stderr)
  return JSON.parse(r.stdout)
}

test('Formular (PHP): Syntax', { skip: !mitPhp && 'PHP nicht installiert' }, () => {
  const r = spawnSync('php', ['-l', anfrage], { encoding: 'utf8' })
  assert.equal(r.status, 0, r.stdout + r.stderr)
})

test('Formular (PHP): Pflichtfelder, Kontaktweg, Spam', { skip: !mitPhp && 'PHP nicht installiert' }, () => {
  const p = (post) => phpLauf('echo json_encode(cleanos_pruefen($in));', post)
  const gut = p({ art: 'angebot', name: 'Maria Huber', telefon: '0664 123 45 67', 'leistungen[]': [], leistungen: ['Winterdienst', 'Hausbetreuung'], nachricht: 'Zeile 1\r\nZeile 2' })
  assert.deepEqual(gut.fehler, [])
  assert.equal(gut.spam, false)
  assert.equal(gut.daten['Gewünschte Leistungen'], 'Winterdienst, Hausbetreuung')
  assert.equal(gut.daten.Nachricht, 'Zeile 1\nZeile 2')
  // Herkunft: nur ein Pfad der eigenen Website
  assert.equal(p({ art: 'angebot', name: 'M', email: 'm@example.at', seite: '/leistungen/winterdienst/' }).daten['Gesendet von der Seite'], '/leistungen/winterdienst/')
  for (const seite of ['https://example.com/', '/a b', ['/x/']]) assert.equal(p({ art: 'angebot', name: 'M', email: 'm@example.at', seite }).daten['Gesendet von der Seite'], undefined)
  assert.deepEqual(p({ art: 'angebot', name: 'Maria' }).fehler, ['kontakt'])
  assert.deepEqual(p({ art: 'angebot', name: '', email: 'kaputt' }).fehler.sort(), ['email', 'kontakt', 'name'])
  assert.deepEqual(p({ art: 'bewerbung', name: 'Ana', email: 'ana@example.at' }).fehler, ['telefon'])
  assert.deepEqual(p({ art: 'irgendwas', name: 'x' }).fehler, ['art'])
  assert.equal(p({ art: 'angebot', name: 'Bot', email: 'b@example.at', website: 'http://spam' }).spam, true)
  assert.equal(p({ art: 'angebot', name: 'Bot', email: 'b@example.at', nachricht: 'http://a http://b www.c http://d' }).spam, true)
  // Felder als Liste statt Text (manipuliert) werden leer, nicht zum Fehler
  assert.deepEqual(p({ art: 'angebot', name: ['x'], email: 'a@example.at' }).fehler, ['name'])
})

test('Formular (PHP): Mail ohne Kopfzeilen-Einschleusung, Antwort an die anfragende Person', { skip: !mitPhp && 'PHP nicht installiert' }, () => {
  const cfg = { angebot: ['office@cleanos.at'], bewerbung: ['verwaltung@cleanos.at'], absender: 'office@cleanos.at', absenderName: 'Cleanos Website' }
  const cfgPhp = `json_decode('${JSON.stringify(cfg)}', true)`
  const m = phpLauf(`echo json_encode(cleanos_mail(cleanos_pruefen($in), ${cfgPhp}, 'www.cleanos.at', '07.12.2026 um 10:00 Uhr'));`, {
    art: 'angebot',
    name: 'Eve\r\nBcc: opfer@example.com',
    email: 'eve@example.at\r\nBcc: opfer@example.com',
    telefon: '0662 123456',
  })
  // Die manipulierte E-Mail-Adresse ist ungültig, der Name ohne Zeilenumbruch
  assert.doesNotMatch(m.kopf, /\r\nBcc:/i)
  assert.doesNotMatch(m.kopf, /Reply-To/)
  const m2 = phpLauf(`echo json_encode(cleanos_mail(cleanos_pruefen($in), ${cfgPhp}, 'www.cleanos.at', '07.12.2026 um 10:00 Uhr'));`, {
    art: 'bewerbung',
    name: 'Ana Popescu',
    telefon: '0660 0001101',
    email: 'ana@example.at',
    zeiten: ['Früh', 'Abends'],
  })
  assert.equal(m2.an, 'verwaltung@cleanos.at')
  assert.match(m2.betreff, /^=\?UTF-8\?B\?/)
  assert.equal(Buffer.from(m2.betreff.slice(10, -2), 'base64').toString('utf8'), 'Bewerbung über die Website: Ana Popescu')
  assert.match(m2.kopf, /Reply-To: Ana Popescu <ana@example\.at>/)
  assert.match(m2.kopf, /From: Cleanos Website <office@cleanos\.at>/)
  assert.match(m2.text, /Mögliche Arbeitszeiten: +Früh, Abends/)
})

test('Formular (PHP): höchstens N Anfragen je Stunde und Adresse', { skip: !mitPhp && 'PHP nicht installiert' }, () => {
  const dir = mkdtempSync(join(tmpdir(), 'zaehler-'))
  try {
    const r = phpLauf(`$o=[]; foreach ([1000,1001,1002,1003] as $t) { $o[] = cleanos_darf($in['dir'], '203.0.113.5', 3, $t); } $o[] = cleanos_darf($in['dir'], '203.0.113.6', 3, 1003); $o[] = cleanos_darf($in['dir'], '203.0.113.5', 3, 1000 + 3601); echo json_encode($o);`, { dir })
    assert.deepEqual(r, [true, true, true, false, true, true])
    // gespeichert wird nur ein Hash, nie die IP-Adresse
    for (const f of readdirSync(dir)) assert.doesNotMatch(readFileSync(join(dir, f), 'utf8') + f, /203\.0\.113/)
  } finally {
    rmSync(dir, { recursive: true, force: true })
  }
})
