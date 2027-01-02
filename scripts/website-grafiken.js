// Eigene Grafiken für die Ratgeber (www.cleanos.at): SVG aus geprüften Zahlen, beim Bau erzeugt.
//
// Jede Grafik gibt es zweimal: "breit" (720 px, Spalte am PC) und "schmal" (360 px, Handy), damit die
// Schrift im Bild nicht auf Fußnotengröße schrumpft. Auf der Seite: <grafik name="…"> im Text, daraus wird
// <figure> mit <picture>, Alt-Text, Bildunterschrift und Quelle (und, wo es Zahlen gibt, eine Tabelle).
//
// Regeln: nur Zahlen und Aussagen, die im Artikel mit Quelle stehen; Text nie in Datenfarbe; keine
// style-Attribute (die Sicherheitsregeln der Website würden sie sperren), nur fill="…" usw.; Schrift
// aus dem System (ein Bild lädt keine Webschrift), daher großzügig Platz für breitere Schriften.

const SCHRIFT = 'Open Sans, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif'
const F = {
  text: '#1d3946',
  leise: '#46707f',
  linie: '#c5d3db',
  flaeche: '#eef3f7',
  blau: '#0f6fb7',
  gruen: '#a1c854',
  gruenHell: '#e6f0d3',
  // Stufen eines Blaus, hell → dunkel (Sicht-, Teil-, Vollreinigung); geprüft als geordnete Reihe
  stufen: ['#7fb3e3', '#3d8ccf', '#0b5a95'],
}
const NB = ' ' // geschütztes Leerzeichen: hier wird nie umbrochen

const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const z = (n) => Math.round(n * 10) / 10

/** geschätzte Textbreite (Arial-Maße, 10 % Reserve für breitere Schriften wie Open Sans oder Segoe UI) */
export function textBreite(s, gr, fett = false) {
  let e = 0
  for (const c of s) {
    if (/[ilj.,:;'!|  ]/.test(c)) e += 0.28
    else if (/[ftrI()\-/]/.test(c)) e += 0.36
    else if (/[mwMW]/.test(c)) e += 0.86
    else if (/[A-ZÄÖÜ]/.test(c)) e += 0.68
    else if (/[0-9]/.test(c)) e += 0.56
    else if (c === '²') e += 0.36
    else e += 0.54
  }
  return e * gr * (fett ? 1.07 : 1) * 1.1
}

/** was zusammengehört, nie trennen: ÖNORM D 2050, § 93, 300 m², 6 bis 22 Uhr, Abs. 1, Z 8, 17 MRG, 30. Juni 1953 */
const binden = (s) =>
  s
    .replace(/ÖNORM D (?=\d)/g, `ÖNORM${NB}D${NB}`)
    .replace(/(§|Abs\.|Z) (?=\d)/g, `$1${NB}`)
    .replace(/(\d) (?=(?:MRG|WEG)(?![\wäöüß]))/g, `$1${NB}`)
    .replace(/(\d\.|Jänner|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember) (?=(?:Jänner|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember|\d{4})(?![\wäöüß]))/g, `$1${NB}`)
    .replace(/(\d) (?=(?:m²|m|h|min|Uhr|Stunden|Minuten|Termine)(?![\wäöüß])|%)/g, `$1${NB}`)

/** Zeilen umbrechen nach geschätzter Breite (nie an geschützten Leerzeichen) */
export function umbrechen(s, breite, gr, fett = false) {
  s = binden(s)
  const zeilen = []
  let zeile = ''
  for (const wort of s.split(' ')) {
    const neu = zeile ? `${zeile} ${wort}` : wort
    if (zeile && textBreite(neu, gr, fett) > breite) {
      zeilen.push(zeile)
      zeile = wort
    } else zeile = neu
  }
  if (zeile) zeilen.push(zeile)
  return zeilen
}

function text(x, y, s, { gr = 15, fett = false, farbe = F.text, anker, freistellen = false } = {}) {
  s = binden(s)
  // freistellen: weißes Feld hinter der Schrift, damit Rasterlinien sie nicht durchkreuzen
  let feld = ''
  if (freistellen) {
    const w = textBreite(s, gr, fett) + 10
    const x0 = anker === 'end' ? x - w + 5 : anker === 'middle' ? x - w / 2 : x - 5
    feld = `<rect x="${z(x0)}" y="${z(y - gr)}" width="${z(w)}" height="${z(gr * 1.4)}" fill="#fff"/>`
  }
  return `${feld}<text x="${z(x)}" y="${z(y)}" font-size="${gr}"${fett ? ' font-weight="700"' : ''} fill="${farbe}"${anker ? ` text-anchor="${anker}"` : ''}>${esc(s)}</text>`
}

/** Absatz: umbrochen ab y (Oberkante), gibt { svg, y } mit der Unterkante zurück */
function absatz(x, y, s, breite, { gr = 15, fett = false, farbe = F.text, zeilenhoehe = 1.35, anker } = {}) {
  const zeilen = umbrechen(s, breite, gr, fett)
  let svg = ''
  zeilen.forEach((l, i) => {
    svg += text(x, y + gr * 0.95 + i * gr * zeilenhoehe, l, { gr, fett, farbe, anker })
  })
  return { svg, y: y + gr * 0.95 + (zeilen.length - 1) * gr * zeilenhoehe + gr * 0.3 }
}

/** waagrechter Balken: an der Grundlinie eckig, am Ende 4 px rund */
function balken(x, y, laenge, dicke, farbe) {
  const r = Math.min(4, laenge / 2, dicke / 2)
  return `<path d="M${z(x)} ${z(y)}h${z(laenge - r)}a${r} ${r} 0 0 1 ${r} ${r}v${z(dicke - 2 * r)}a${r} ${r} 0 0 1 -${r} ${r}h-${z(laenge - r)}z" fill="${farbe}"/>`
}

/** Kopf jeder Grafik: Titel und Untertitel */
function kopf(g, b, rand) {
  const groesse = b > 500 ? 22 : 18
  const t = absatz(rand, rand - 4, g.titel, b - 2 * rand, { gr: groesse, fett: true })
  const u = absatz(rand, t.y + 4, g.untertitel, b - 2 * rand, { gr: b > 500 ? 15 : 14, farbe: F.leise })
  return { svg: t.svg + u.svg, y: u.y }
}

/** Fuß jeder Grafik: Quelle und Herkunft (bleibt am Bild, wenn es allein gezeigt wird) */
function fuss(g, b, rand, y) {
  const q = absatz(rand, y, `Quelle: ${g.quelleKurz}`, b - 2 * rand, { gr: 12, farbe: F.leise })
  const c = text(b - rand, q.y + 16, 'Grafik: Cleanos GmbH · cleanos.at', { gr: 12, farbe: F.leise, anker: 'end' })
  return { svg: q.svg + c, y: q.y + 16 + rand * 0.75 }
}

/** Legende: Farbfeld und Name, so viele in einer Zeile wie Platz haben */
function legende(eintraege, x0, y, breite, gr = 14) {
  let x = x0
  let svg = ''
  for (const [name, farbe] of eintraege) {
    const w = 14 + 7 + textBreite(name, gr) + 20
    if (x > x0 && x + w - 20 > x0 + breite) {
      x = x0
      y += gr + 12
    }
    svg += `<rect x="${z(x)}" y="${z(y)}" width="14" height="14" rx="3" fill="${farbe}"/>` + text(x + 21, y + 12, name, { gr })
    x += w
  }
  return { svg, y: y + gr + 4 }
}

function svgDatei(g, b, h, inhalt) {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${b} ${Math.ceil(h)}" width="${b}" height="${Math.ceil(h)}" font-family="${SCHRIFT}"><title>${esc(g.titel)}</title><desc>${esc(g.alt)}</desc><rect width="${b}" height="${Math.ceil(h)}" fill="#fff"/>${inhalt}</svg>\n`
}

// ---------- 1. ÖNORM D 2050: Höchstwerte pro Stunde ----------

const LEISTUNGSWERTE = {
  arten: ['Vollreinigung', 'Teilreinigung', 'Sichtreinigung'],
  bereiche: [
    ['Büro', [180, 250, 450]],
    ['Toiletten und Duschen', [60, 90, 120]],
    ['Stiegenhaus im Wohnhaus', [65, 140, 200]],
  ],
}

function leistungswerte(g, b) {
  const rand = b > 500 ? 32 : 18
  const k = kopf(g, b, rand)
  const farben = [F.stufen[2], F.stufen[1], F.stufen[0]] // Voll dunkel … Sicht hell
  const l = legende(LEISTUNGSWERTE.arten.map((a, i) => [a, farben[i]]), rand, k.y + 14, b - 2 * rand)
  const max = 450
  const platzWert = textBreite(`450${NB}m²`, 14) + 10
  const laenge = b - 2 * rand - platzWert
  const dicke = b > 500 ? 22 : 20
  let y = l.y + 18
  let svg = k.svg + l.svg
  for (const [bereich, werte] of LEISTUNGSWERTE.bereiche) {
    svg += text(rand, y + 14, bereich, { gr: 15, fett: true })
    y += 24
    const oben = y
    werte.forEach((w, i) => {
      const lw = (w / max) * laenge
      svg += balken(rand, y, lw, dicke, farben[i]) + text(rand + lw + 7, y + dicke / 2 + 5, `${w}${NB}m²`, { gr: 14 })
      y += dicke + 4
    })
    svg += `<path d="M${rand - 0.5} ${oben - 3}V${y - 1}" stroke="${F.text}" stroke-width="1"/>`
    y += 18
  }
  const f = fuss(g, b, rand, y + 2)
  return svgDatei(g, b, f.y, svg + f.svg)
}

function leistungswerteTabelle() {
  // kurze Spaltenköpfe, damit die Tabelle auch am Handy ohne Trennung passt
  const kopfzeile = LEISTUNGSWERTE.arten.map((a) => `<th scope="col">${a.replace('reinigung', '')}</th>`).join('')
  const zeilen = LEISTUNGSWERTE.bereiche.map(([b, w]) => `<tr><th scope="row">${b}</th>${w.map((v) => `<td>${v}&nbsp;m²</td>`).join('')}</tr>`).join('')
  return `<table class="tabelle"><caption>Höchstwerte nach ÖNORM&nbsp;D&nbsp;2050 in m² pro Stunde bei Voll-, Teil- und Sichtreinigung (Auswahl)</caption><thead><tr><td></td>${kopfzeile}</tr></thead><tbody>${zeilen}</tbody></table>`
}

// ---------- 2. Räum- und Streupflicht: welche Fläche? ----------

function raeumpflicht(g, b) {
  const rand = b > 500 ? 32 : 18
  const k = kopf(g, b, rand)
  const l = legende([['räumen und bei Glätte streuen', F.blau]], rand, k.y + 14, b - 2 * rand)
  const nebeneinander = b > 500
  const abstand = 24
  const pw = nebeneinander ? (b - 2 * rand - abstand) / 2 : b - 2 * rand
  let svg = k.svg + l.svg
  const y0 = l.y + 18

  // eine Skizze von oben: Liegenschaft mit Haus, darunter (Gehsteig und) Straße
  function skizze(x, y, mitGehsteig) {
    let s = text(x, y + 15, mitGehsteig ? 'Mit Gehsteig' : 'Ohne Gehsteig', { gr: 16, fett: true })
    y += 28
    const lh = 96 // Liegenschaft
    const lx = x + 14
    const lw = pw - 28
    s += `<rect x="${z(lx)}" y="${z(y)}" width="${z(lw)}" height="${lh}" fill="${F.gruenHell}"/>`
    s += `<rect x="${z(lx)}" y="${z(y)}" width="${z(lw)}" height="${lh}" fill="none" stroke="${F.leise}" stroke-width="1.5" stroke-dasharray="6 4"/>`
    const hw = Math.min(150, lw * 0.5)
    s += `<rect x="${z(lx + (lw - hw) / 2)}" y="${z(y + 18)}" width="${z(hw)}" height="58" rx="3" fill="#c9d4db"/>`
    s += text(lx + lw / 2, y + 53, 'Haus', { gr: 14, anker: 'middle' })
    s += text(lx + 8, y + 16, 'Liegenschaft', { gr: 12, farbe: F.leise })
    y += lh
    if (mitGehsteig) {
      // Streifen zwischen Grundgrenze und Gehsteig: höchstens 3 m
      const zw = 30
      s += `<rect x="${z(x)}" y="${z(y)}" width="${z(pw)}" height="${zw}" fill="#f6f8f9"/>`
      const px = lx + lw - 14
      s += `<path d="M${z(px)} ${z(y + 3)}v${zw - 6}M${z(px - 4)} ${z(y + 7)}l4 -4 4 4M${z(px - 4)} ${z(y + zw - 7)}l4 4 4 -4" stroke="${F.text}" stroke-width="1.5" fill="none"/>`
      s += text(px - 8, y + zw / 2 + 5, `höchstens 3${NB}m`, { gr: 13, anker: 'end' })
      y += zw
      const gh = 34
      s += `<rect x="${z(x)}" y="${z(y)}" width="${z(pw)}" height="${gh}" fill="#dfe6ea"/>`
      s += `<rect x="${z(lx)}" y="${z(y)}" width="${z(lw)}" height="${gh}" fill="${F.blau}"/>`
      s += text(lx + lw / 2, y + gh / 2 + 5, 'Gehsteig entlang der ganzen Liegenschaft', { gr: textBreite('Gehsteig entlang der ganzen Liegenschaft', 13) < lw - 16 ? 13 : 12, farbe: '#fff', anker: 'middle', fett: true })
      y += gh
    }
    // Straße
    const sh = 74
    s += `<rect x="${z(x)}" y="${z(y)}" width="${z(pw)}" height="${sh}" fill="#5f6f78"/>`
    if (!mitGehsteig) {
      s += `<rect x="${z(lx)}" y="${z(y)}" width="${z(lw)}" height="22" fill="${F.blau}"/>`
      s += text(lx + lw / 2, y + 16, `Straßenrand auf 1${NB}m Breite`, { gr: 12, farbe: '#fff', anker: 'middle', fett: true })
    }
    s += `<path d="M${z(x + 10)} ${z(y + 40)}H${z(x + pw - 10)}" stroke="#fff" stroke-width="2" stroke-dasharray="16 12"/>`
    s += text(x + 10, y + sh - 9, 'Straße', { gr: 12, farbe: '#fff' })
    y += sh
    return { s, y }
  }

  const a = skizze(rand, y0, true)
  const bb = nebeneinander ? skizze(rand + pw + abstand, y0, false) : skizze(rand, a.y + 26, false)
  svg += a.s + bb.s
  let y = Math.max(a.y, bb.y) + 20
  // zwei Merksätze darunter
  for (const satz of [`Zeit: von 6 bis 22${NB}Uhr geräumt und gestreut`, 'Gebäude an der Straße: Schneewächten und Eis vom Dach entfernen']) {
    const p = absatz(rand + 16, y, satz, b - 2 * rand - 16, { gr: 14 })
    svg += `<circle cx="${rand + 4}" cy="${z(y + 9)}" r="4" fill="${F.gruen}"/>` + p.svg
    y = p.y + 8
  }
  const f = fuss(g, b, rand, y + 6)
  return svgDatei(g, b, f.y, svg + f.svg)
}

// ---------- 3. Reinigungsarten: wie oft? ----------

const RHYTHMUS = ['täglich', 'wöchentlich', 'monatlich', 'jährlich', 'seltener']
const ARTEN = [
  { name: 'Unterhaltsreinigung', was: 'Alltagsschmutz: Böden, Sanitärräume, Arbeitsplätze, Abfall', von: 0, bis: 1, text: 'täglich bis wöchentlich' },
  { name: 'Grundreinigung', was: 'Festgesetzter Schmutz und alte Pflegeschichten', von: 2.5, bis: 4, text: 'alle paar Monate bis Jahre' },
  { name: 'Sonderreinigung', was: 'Bauende, Produktion, Tiefgarage, Veranstaltung', anlass: true, text: 'kein fester Rhythmus, zum Anlass' },
]

function reinigungsarten(g, b) {
  const rand = b > 500 ? 32 : 18
  const k = kopf(g, b, rand)
  const breit = b > 500
  const spalte = breit ? 200 : 0 // Namen links (breit) oder über dem Balken (schmal)
  const x0 = rand + spalte + 10
  const x1 = b - rand - 10
  const pos = (i) => x0 + (i / (RHYTHMUS.length - 1)) * (x1 - x0)
  let svg = k.svg
  let y = k.y + 22
  // Achse oben: die Abstände von häufig zu selten
  const gr = breit ? 13 : 12
  RHYTHMUS.forEach((r, i) => {
    const versetzt = !breit && i % 2 === 1
    const anker = i === 0 ? 'start' : i === RHYTHMUS.length - 1 ? 'end' : 'middle'
    const x = i === 0 ? pos(i) - 6 : i === RHYTHMUS.length - 1 ? pos(i) + 6 : pos(i)
    svg += text(x, y + 12 + (versetzt ? 16 : 0), r, { gr, farbe: F.leise, anker })
  })
  y += breit ? 24 : 40
  let zeilen = ''
  let raster = ''
  for (const a of ARTEN) {
    let yb
    if (breit) {
      zeilen += text(rand, y + 17, a.name, { gr: 15, fett: true })
      const w = absatz(rand, y + 23, a.was, spalte - 8, { gr: 12, farbe: F.leise, zeilenhoehe: 1.3 })
      zeilen += w.svg
      yb = y + 6
      y = Math.max(w.y, y + 44) + 16
    } else {
      zeilen += text(rand, y + 15, a.name, { gr: 15, fett: true })
      const w = absatz(rand, y + 21, a.was, b - 2 * rand, { gr: 12, farbe: F.leise, zeilenhoehe: 1.3 })
      zeilen += w.svg
      yb = w.y + 8
      y = yb + 24 + 20
    }
    const dicke = 22
    raster += RHYTHMUS.map((_, i) => `<path d="M${z(pos(i))} ${z(yb - 7)}v${dicke + 14}" stroke="#dde5ea" stroke-width="1"/>`).join('')
    if (a.anlass) {
      // ohne Rhythmus: gestrichelter Rahmen über die ganze Achse
      zeilen += `<rect x="${z(x0 - 6)}" y="${z(yb)}" width="${z(x1 - x0 + 12)}" height="${dicke}" rx="11" fill="#fff" stroke="${F.stufen[1]}" stroke-width="1.5" stroke-dasharray="5 4"/>`
      zeilen += text((x0 + x1) / 2, yb + 16, a.text, { gr: 13, anker: 'middle' })
    } else {
      const xa = pos(a.von) - 6
      const xe = pos(a.bis) + 6
      zeilen += `<rect x="${z(xa)}" y="${z(yb)}" width="${z(xe - xa)}" height="${dicke}" rx="11" fill="${F.stufen[2]}"/>`
      const tb = textBreite(a.text, 13, true)
      // Beschriftung im Balken, wenn sie reinpasst, sonst daneben
      if (tb + 24 < xe - xa) zeilen += text((xa + xe) / 2, yb + 16, a.text, { gr: 13, farbe: '#fff', anker: 'middle', fett: true })
      else if (xe + 8 + tb < b - rand) zeilen += text(xe + 8, yb + 16, a.text, { gr: 13, freistellen: true })
      else zeilen += text(xa - 8, yb + 16, a.text, { gr: 13, anker: 'end', freistellen: true })
    }
  }
  // feine senkrechte Linien je Abstand, nur auf Höhe der Balken
  svg += raster + zeilen
  const f = fuss(g, b, rand, y)
  return svgDatei(g, b, f.y, svg + f.svg)
}

// ---------- 4. Rechenbeispiel: 300 m² Büro ----------

function rechenbeispiel(g, b) {
  const rand = b > 500 ? 32 : 18
  const k = kopf(g, b, rand)
  const breit = b > 500
  const schritte = [
    ['300 m²', 'Bürofläche'],
    ['180 m² pro Stunde', 'höchstens, Vollreinigung im Büro (ÖNORM D 2050)'],
    [`1${NB}h 40${NB}min`, 'mindestens pro Termin'],
    ['× 2 pro Woche', `rund 8,7 Termine im Monat`],
    [`rund 14${NB}Stunden`, 'im Monat, nur für die Büroflächen'],
  ]
  const zeichen = ['', '÷', '=', '', '=']
  let svg = k.svg
  let y = k.y + 20
  if (breit) {
    // zwei Zeilen: 300 ÷ 180 = 1 h 40, dann 1 h 40 × 2 pro Woche = rund 14 Stunden
    const reihen = [
      [0, 1, 2],
      [2, 3, 4],
    ]
    const op = 34
    const kw = (b - 2 * rand - 2 * op) / 3
    for (const [ri, reihe] of reihen.entries()) {
      let x = rand
      let unten = y
      reihe.forEach((s, i) => {
        if (i > 0) {
          const z0 = ri === 1 && i === 1 ? '×' : zeichen[s]
          svg += text(x + op / 2, y + 36, z0, { gr: 24, fett: true, farbe: F.leise, anker: 'middle' })
          x += op
        }
        const ziel = s === 4
        const wert = s === 3 ? '2 pro Woche' : schritte[s][0]
        svg += `<rect x="${z(x)}" y="${z(y)}" width="${z(kw)}" height="92" rx="6" fill="${ziel ? F.blau : F.flaeche}"/>`
        const grW = textBreite(wert, 22, true) < kw - 24 ? 22 : 18
        svg += text(x + 12, y + 34, wert, { gr: grW, fett: true, farbe: ziel ? '#fff' : F.text })
        const e = absatz(x + 12, y + 46, schritte[s][1], kw - 24, { gr: 12.5, farbe: ziel ? '#fff' : F.leise, zeilenhoehe: 1.3 })
        svg += e.svg
        unten = Math.max(unten, e.y)
        x += kw
      })
      y += 92 + 16
    }
  } else {
    // untereinander, mit Rechenzeichen dazwischen
    const kw = b - 2 * rand
    const folge = [
      [0, ''],
      [1, '÷'],
      [2, '='],
      [3, '×'],
      [4, '='],
    ]
    for (const [s, zch] of folge) {
      if (zch) {
        svg += text(b / 2, y + 22, zch, { gr: 22, fett: true, farbe: F.leise, anker: 'middle' })
        y += 30
      }
      const ziel = s === 4
      const wert = s === 3 ? '2 pro Woche' : schritte[s][0]
      const e = umbrechen(schritte[s][1], kw - 24, 12.5)
      const h = 40 + e.length * 16 + 6
      svg += `<rect x="${z(rand)}" y="${z(y)}" width="${z(kw)}" height="${z(h)}" rx="6" fill="${ziel ? F.blau : F.flaeche}"/>`
      svg += text(rand + 12, y + 28, wert, { gr: 20, fett: true, farbe: ziel ? '#fff' : F.text })
      svg += absatz(rand + 12, y + 36, schritte[s][1], kw - 24, { gr: 12.5, farbe: ziel ? '#fff' : F.leise, zeilenhoehe: 1.3 }).svg
      y += h
    }
    y += 16
  }
  const n = absatz(rand, y, 'Sanitärräume, Teeküche und die Wege im Haus kommen noch dazu.', b - 2 * rand, { gr: 14 })
  svg += n.svg
  const f = fuss(g, b, rand, n.y + 14)
  return svgDatei(g, b, f.y, svg + f.svg)
}

// ---------- 5. Hausbetreuung oder Gebäudereiniger: wer darf was? ----------

// Ampelkarte „Der/die selbständige Hausbetreuer/in“ der Wirtschaftskammer (Stand 2023), Auswahl, nur Reinigung.
// Farben: feste Statusfarben (gut, Warnung, kritisch), immer mit Zeichen und Beschriftung, nie Farbe allein.
const AMPEL = [
  {
    name: 'Erlaubt',
    farbe: '#0aac23',
    zeichen: 'haken',
    punkte: [
      `Stiegenhäuser, Gänge, Keller und Lifte in Wohnhäusern laufend reinigen (keine${NB}Grundreinigung)`,
      'Fenster in Wohnhäusern, vom Boden aus oder mit Steighilfe',
      'Mit Vertrag über die ganze Hausbetreuung: Gehsteige und Höfe kehren, Schnee räumen, Rasen mähen',
    ],
  },
  {
    name: 'Nur eingeschränkt',
    farbe: '#fbb315',
    zeichen: 'ausruf',
    punkte: ['Stiegenhaus in Häusern mit Wohnungen und Büros, wenn die Büros nur einen kleinen Teil ausmachen (etwa 10 %)'],
  },
  {
    name: 'Nicht erlaubt',
    farbe: '#dc3c3d',
    zeichen: 'kreuz',
    punkte: ['Büroreinigung', 'Glasreinigung an Büros, Geschäften und Auslagen', 'Grundreinigung von Böden', 'Baureinigung', 'Arztpraxen, Kanzleien, Lokale und Schulen', 'Fassaden-, Sonder- und Industriereinigung'],
  },
]

/** Statuszeichen: Kreis in der Statusfarbe, Haken, Rufzeichen oder Kreuz darin (auf Gelb dunkel, sonst weiß) */
function statusZeichen(x, y, art, farbe) {
  const ink = art === 'ausruf' ? '#0b0b0b' : '#fff'
  const strich = `fill="none" stroke="${ink}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"`
  const innen = {
    haken: `<path d="M${z(x - 5)} ${z(y + 0.5)}l3.6 3.6l6.6 -7.2" ${strich}/>`,
    kreuz: `<path d="M${z(x - 4)} ${z(y - 4)}l8 8M${z(x + 4)} ${z(y - 4)}l-8 8" ${strich}/>`,
    ausruf: `<path d="M${z(x)} ${z(y - 5.5)}v6.5" ${strich}/><circle cx="${z(x)}" cy="${z(y + 5)}" r="1.5" fill="${ink}"/>`,
  }[art]
  return `<circle cx="${z(x)}" cy="${z(y)}" r="11" fill="${farbe}"/>${innen}`
}

function hausbetreuungAmpel(g, b) {
  const rand = b > 500 ? 32 : 18
  const breit = b > 500
  const k = kopf(g, b, rand)
  let svg = k.svg
  let y = k.y + 18
  const einzug = 34
  const gr = breit ? 14.5 : 13.5
  AMPEL.forEach((stufe, i) => {
    if (i > 0) {
      svg += `<path d="M${rand} ${z(y)}h${b - 2 * rand}" stroke="${F.linie}" stroke-width="1"/>`
      y += 16
    }
    svg += statusZeichen(rand + 11, y + 11, stufe.zeichen, stufe.farbe)
    svg += text(rand + einzug, y + 17, stufe.name, { gr: breit ? 17 : 16, fett: true })
    y += 32
    // „Nicht erlaubt“ am PC in zwei Spalten, sonst untereinander
    const spalten = breit && stufe.punkte.length > 3 ? 2 : 1
    const sb = (b - 2 * rand - einzug - (spalten - 1) * 24) / spalten
    const proSpalte = Math.ceil(stufe.punkte.length / spalten)
    let unten = y
    for (let sp = 0; sp < spalten; sp++) {
      let yy = y
      const x = rand + einzug + sp * (sb + 24)
      for (const punkt of stufe.punkte.slice(sp * proSpalte, (sp + 1) * proSpalte)) {
        svg += `<circle cx="${z(x + 3)}" cy="${z(yy + gr * 0.62)}" r="2.6" fill="${F.leise}"/>`
        const a = absatz(x + 14, yy, punkt, sb - 14, { gr, zeilenhoehe: 1.32 })
        svg += a.svg
        yy = a.y + 8
      }
      unten = Math.max(unten, yy)
    }
    y = unten + 8
  })
  // Hinweis: wem diese Arbeiten vorbehalten sind
  const hinweis = `Büro-, Glas-, Grund- und Fassadenreinigung gehören zum Handwerk der Gebäudereiniger (mit${NB}Befähigungsnachweis).`
  const zeilen = umbrechen(hinweis, b - 2 * rand - 28, 14)
  const hh = 18 + zeilen.length * 14 * 1.35
  svg += `<rect x="${rand}" y="${z(y)}" width="${b - 2 * rand}" height="${z(hh)}" rx="6" fill="${F.flaeche}"/>`
  svg += absatz(rand + 14, y + 8, hinweis, b - 2 * rand - 28, { gr: 14 }).svg
  const f = fuss(g, b, rand, y + hh + 14)
  return svgDatei(g, b, f.y, svg + f.svg)
}

// ---------- 6. Hausbetreuung: wer zahlt? ----------

// drei Fälle nach §§ 1, 17, 21, 23 MRG und § 32 WEG 2002 (im RIS geprüft), vereinfacht
const WER_ZAHLT = [
  {
    fall: 'Miethaus, in dem das MRG voll gilt',
    beispiel: 'zum Beispiel viele Altbauten',
    antwort: 'Die Mieter zahlen über die Betriebskosten, aufgeteilt nach Nutzfläche.',
    norm: '§ 21 Abs. 1 Z 8 und § 17 MRG',
  },
  {
    fall: 'Andere Mietwohnungen',
    beispiel: 'zum Beispiel frei finanzierte Neubauten, bewilligt nach dem 30. Juni 1953',
    antwort: 'Es gilt, was im Mietvertrag steht.',
    norm: '§ 1 Abs. 4 MRG',
  },
  {
    fall: 'Wohnungseigentum',
    beispiel: 'die Eigentümergemeinschaft einer Wohnanlage',
    antwort: 'Alle Wohnungseigentümer zahlen nach ihren Miteigentumsanteilen, außer alle vereinbaren schriftlich etwas anderes.',
    norm: '§ 32 WEG',
  },
]

function werZahlt(g, b) {
  const rand = b > 500 ? 32 : 18
  const breit = b > 500
  const k = kopf(g, b, rand)
  let svg = k.svg
  let y = k.y + 18
  const w = b - 2 * rand
  const innen = breit ? 18 : 14
  const xt = rand + innen + 10 // Text rechts vom Farbstreifen
  for (const f of WER_ZAHLT) {
    let teile = ''
    let unten
    if (breit) {
      // links der Fall, rechts wer zahlt, dazwischen ein Pfeil
      const lb = (w - innen - 10 - innen - 40) * 0.44
      const rx = xt + lb + 40
      const rb = rand + w - innen - rx
      const t = absatz(xt, y + innen - 3, f.fall, lb, { gr: 16, fett: true })
      const bsp = absatz(xt, t.y + 4, f.beispiel, lb, { gr: 13.5, farbe: F.leise })
      const a = absatz(rx, y + innen - 3, f.antwort, rb, { gr: 15 })
      const n = absatz(rx, a.y + 4, f.norm, rb, { gr: 13, farbe: F.leise })
      const py = y + innen + 8
      teile = t.svg + bsp.svg + a.svg + n.svg
      teile += `<path d="M${z(rx - 30)} ${z(py)}h16M${z(rx - 19)} ${z(py - 5)}l5 5 -5 5" stroke="${F.leise}" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>`
      unten = Math.max(bsp.y, n.y)
    } else {
      // am Handy untereinander, getrennt durch eine feine Linie
      const tb = rand + w - innen - xt
      const t = absatz(xt, y + innen - 3, f.fall, tb, { gr: 15, fett: true })
      const bsp = absatz(xt, t.y + 3, f.beispiel, tb, { gr: 13, farbe: F.leise })
      const ly = bsp.y + 9
      const a = absatz(xt, ly + 7, f.antwort, tb, { gr: 14 })
      const n = absatz(xt, a.y + 3, f.norm, tb, { gr: 12.5, farbe: F.leise })
      teile = t.svg + bsp.svg + `<path d="M${z(xt)} ${z(ly)}h${z(tb)}" stroke="${F.linie}" stroke-width="1"/>` + a.svg + n.svg
      unten = n.y
    }
    const h = unten - y + innen - 2
    svg += `<rect x="${rand}" y="${z(y)}" width="${w}" height="${z(h)}" rx="8" fill="${F.flaeche}"/>`
    svg += `<rect x="${rand}" y="${z(y)}" width="5" height="${z(h)}" rx="2.5" fill="${F.blau}"/>`
    svg += teile
    y += h + 12
  }
  const f = fuss(g, b, rand, y + 4)
  return svgDatei(g, b, f.y, svg + f.svg)
}

// ---------- Verzeichnis ----------

export const GRAFIKEN = {
  'oenorm-d-2050-flaeche-pro-stunde': {
    titel: 'Wie viel Fläche pro Stunde höchstens?',
    untertitel: 'Höchstwerte nach ÖNORM D 2050 in m² pro Stunde und Reinigungskraft (Auswahl)',
    alt: 'Balkendiagramm: Höchstwerte nach ÖNORM D 2050. Büro 180 m² pro Stunde bei Vollreinigung, 250 bei Teil- und 450 bei Sichtreinigung; Toiletten und Duschen 60, 90 und 120; Stiegenhaus im Wohnhaus 65, 140 und 200.',
    unterschrift: 'Je gründlicher die Reinigung, desto weniger Fläche pro Stunde. Wege, Vorbereitung und Fenster sind in den Werten nicht enthalten.',
    quelleKurz: 'ÖNORM D 2050:2017, Anhang C zum Rahmenkollektivvertrag für Denkmal-, Fassaden- und Gebäudereinigung',
    quelle: ['WKO – Rahmenkollektivvertrag mit ÖNORM D 2050 (Anhang C)', 'https://www.wko.at/kollektivvertrag/kollektivvertrag-denkmal-fassaden-gebaeudereinigung-2026'],
    svg: leistungswerte,
    tabelle: leistungswerteTabelle,
  },
  'raeumpflicht-gehsteig-skizze': {
    titel: 'Räum- und Streupflicht: welche Fläche?',
    untertitel: 'Skizze nach § 93 StVO für Liegenschaften im Ortsgebiet',
    alt: 'Skizze zur Räumpflicht nach § 93 StVO: Mit Gehsteig in höchstens 3 m Entfernung wird der Gehsteig entlang der ganzen Liegenschaft geräumt und gestreut, ohne Gehsteig der Straßenrand auf 1 m Breite, jeweils von 6 bis 22 Uhr.',
    unterschrift: 'Mit Gehsteig in höchstens 3 m Entfernung gehört der ganze Gehsteig entlang der Liegenschaft dazu, ohne Gehsteig ein 1 m breiter Streifen am Straßenrand.',
    quelleKurz: '§ 93 Abs. 1 und 2 StVO 1960 (vereinfachte Skizze, nicht maßstäblich)',
    quelle: ['§ 93 StVO im Rechtsinformationssystem des Bundes', 'https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10011336&Paragraf=93'],
    svg: raeumpflicht,
  },
  'reinigungsarten-wie-oft': {
    titel: 'Unterhalts-, Grund- und Sonderreinigung: wie oft?',
    untertitel: 'Übliche Abstände der drei Reinigungsarten im Vergleich',
    alt: 'Vergleich der Reinigungsarten: Unterhaltsreinigung täglich bis wöchentlich, Grundreinigung alle paar Monate bis Jahre, Sonderreinigung ohne festen Rhythmus zu einem Anlass wie Bauende oder Veranstaltung.',
    unterschrift: 'Die Unterhaltsreinigung hält den Alltagsschmutz in Grenzen, die Grundreinigung holt in größeren Abständen heraus, was sich trotzdem festsetzt, und die Sonderreinigung kommt bei einem bestimmten Anlass.',
    quelleKurz: 'Cleanos GmbH; übliche Abstände, im Einzelfall je nach Nutzung und Verschmutzung',
    svg: reinigungsarten,
  },
  'rechenbeispiel-bueroreinigung-300-m2': {
    titel: 'Rechenbeispiel: Büro mit 300 m²',
    untertitel: 'Vollreinigung zweimal pro Woche, gerechnet mit dem Höchstwert der ÖNORM D 2050',
    alt: 'Rechenbeispiel: 300 m² Büro geteilt durch höchstens 180 m² pro Stunde ergibt mindestens 1 Stunde 40 Minuten pro Termin, bei zwei Terminen pro Woche rund 14 Stunden im Monat.',
    unterschrift: 'Schon die Büroflächen allein brauchen bei zwei Terminen pro Woche rund 14 Stunden im Monat. Ein Angebot mit deutlich weniger Stunden geht sich nicht aus.',
    quelleKurz: 'Höchstwert für Büros bei Vollreinigung nach ÖNORM D 2050:2017 (Anhang C zum Rahmenkollektivvertrag); 52 Wochen ÷ 12 Monate',
    quelle: ['WKO – Rahmenkollektivvertrag mit ÖNORM D 2050 (Anhang C)', 'https://www.wko.at/kollektivvertrag/kollektivvertrag-denkmal-fassaden-gebaeudereinigung-2026'],
    svg: rechenbeispiel,
  },
  'hausbetreuung-oder-gebaeudereiniger-wer-darf-was': {
    titel: 'Hausbetreuung oder Gebäudereiniger: wer darf was?',
    untertitel: 'Was ein Unternehmen mit dem freien Gewerbe Hausbetreuung reinigen darf, nach der Ampelkarte der Wirtschaftskammer (Auswahl)',
    alt: 'Ampel zum Gewerbe Hausbetreuung: Erlaubt sind die laufende Reinigung von Stiegenhäusern, Gängen, Kellern und Liften in Wohnhäusern, Fenster in Wohnhäusern vom Boden aus oder mit Steighilfe und mit Vertrag über die ganze Hausbetreuung Gehsteige kehren, Schnee räumen und Rasen mähen. Nur eingeschränkt: Stiegenhäuser in Häusern mit kleinem Büroanteil. Nicht erlaubt: Büroreinigung, Glasreinigung an Büros und Geschäften, Grundreinigung von Böden, Baureinigung, Arztpraxen, Kanzleien, Lokale und Schulen sowie Fassaden-, Sonder- und Industriereinigung.',
    unterschrift: 'Eine Auswahl aus der Ampelkarte der Wirtschaftskammer. Dort stehen noch mehr Beispiele, etwa Krankenhäuser, Einkaufszentren und Schwimmbäder.',
    quelleKurz: 'Ampelkarte „Der/die selbständige Hausbetreuer/in“ der Wirtschaftskammer, Stand 2023 (Auswahl, vereinfacht)',
    quelle: ['WKO – Ampelkarte Hausbetreuung', 'https://www.wko.at/gewerbe-handwerk/chemische-gewerbe/denkmal-fassade-gebaeude/ampelkarte-hausbetreuung'],
    svg: hausbetreuungAmpel,
  },
  'hausbetreuung-wer-zahlt': {
    titel: 'Wer zahlt die Hausbetreuung?',
    untertitel: 'Drei Fälle nach Mietrechtsgesetz (MRG) und Wohnungseigentumsgesetz (WEG)',
    alt: 'Übersicht, wer die Hausbetreuung zahlt: In Miethäusern, in denen das Mietrechtsgesetz voll gilt, zahlen die Mieter über die Betriebskosten, aufgeteilt nach Nutzfläche. In anderen Mietwohnungen, etwa frei finanzierten Neubauten mit Baubewilligung nach dem 30. Juni 1953, gilt der Mietvertrag. Im Wohnungseigentum zahlen alle Wohnungseigentümer nach ihren Miteigentumsanteilen, außer alle vereinbaren schriftlich etwas anderes.',
    unterschrift: 'Ob das Mietrechtsgesetz voll gilt, hängt unter anderem vom Baujahr ab, von einer Förderung und davon, ob die Wohnung im Wohnungseigentum steht.',
    quelleKurz: '§§ 1, 17, 21 und 23 Mietrechtsgesetz, § 32 Wohnungseigentumsgesetz 2002 (vereinfacht)',
    quelle: ['§ 21 MRG im Rechtsinformationssystem des Bundes', 'https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10002531&Paragraf=21'],
    svg: werZahlt,
  },
}

export const GRAFIK_FASSUNGEN = { breit: 720, schmal: 360 }

/** SVG einer Grafik in einer Fassung */
export function grafikSvg(name, fassung = 'breit') {
  const g = GRAFIKEN[name]
  if (!g) throw new Error(`Grafik „${name}“ gibt es nicht (scripts/website-grafiken.js)`)
  return g.svg(g, GRAFIK_FASSUNGEN[fassung])
}

/** Breite und Höhe aus dem SVG */
export function svgMasse(svg) {
  const [, b, h] = /viewBox="0 0 (\d+) (\d+)"/.exec(svg)
  return [Number(b), Number(h)]
}
