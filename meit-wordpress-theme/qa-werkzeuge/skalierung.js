// Prüft jede Seite in vielen Skalierungen: Handys hoch/quer, Tablets, PC-Bildschirme bis 4K, Browser-Zoom 50–400 %,
// Windows-Skalierung, große Standardschrift, vergrößerte Textabstände (WCAG 1.4.12), dunkle Ansicht, Effekte an –
// und einen Breiten-Durchlauf am PC von 320 bis 2560 px inklusive jeder Bruchstelle der Stylesheets (±1 px).
//
// Je Seite und Einstellung: seitliches Scrollen, Elemente über dem Bildschirmrand, sich überlappende Texte,
// abgeschnittener Text, kaputte/verzerrte/unscharfe Bilder, zu kleine Tippflächen, nie eingeblendete Inhalte,
// Konsolen- und Seitenfehler, fehlgeschlagene Anfragen, PHP-Meldungen. Auf der Startseite zusätzlich Menü, Suche,
// Schnellkontakt, Chat und Rückruf öffnen: passt das Fenster, ist jedes Bedienelement erreichbar, geht es wieder zu?
//
//   node skalierung.js seiten.txt ausgabe/ [teil/anzahl] [nur=ID,ID]      (BASE=http://… für einen anderen Server,
//                                                                           NODIST=1 für das Quell-CSS mit dem Test-Plugin)
//   python3 skalierung_bericht.py ausgabe/ [ausgabe2/]                      Zusammenfassung, mit zweitem Lauf: Vergleich
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://localhost:8890';
const [listFile, outDir, part = '1/1', ...rest] = process.argv.slice(2);
const only = (rest.find((a) => a.startsWith('nur=')) || '').slice(4).split(',').filter(Boolean);
const pages = fs.readFileSync(listFile, 'utf8').split('\n').map((s) => s.trim()).filter(Boolean);
fs.mkdirSync(outDir, { recursive: true });
const [partNo, partCount] = part.split('/').map(Number);

// ---------- Einstellungen ----------
const UA_PHONE = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';
const UA_TAB = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
const phone = (id, w, h, dpr, extra = {}) => ({ id, w, h, dpr, mobile: true, touch: true, ua: UA_PHONE, ...extra });
const tab = (id, w, h, dpr, extra = {}) => ({ id, w, h, dpr, mobile: true, touch: true, ua: UA_TAB, ...extra });
const pc = (id, w, h, dpr, extra = {}) => ({ id, w, h, dpr, mobile: false, touch: false, ...extra });
const zoom = (win, z) => pc(`zoom${Math.round(z * 100)}-${win[0]}`, Math.round(win[0] / z), Math.round(win[1] / z), z, { note: `Fenster ${win[0]}×${win[1]}, Browser-Zoom ${Math.round(z * 100)} %` });
const CONFIGS = [
  phone('h320', 320, 568, 2, { note: 'kleines Handy (iPhone SE 1)' }),
  phone('h360', 360, 780, 3), phone('h375', 375, 667, 2, { note: 'iPhone SE 2/3' }), phone('h390', 390, 844, 3),
  phone('h414', 414, 896, 2), phone('h430', 430, 932, 3, { note: 'großes Handy' }),
  phone('q568', 568, 320, 2, { note: 'kleines Handy quer' }), phone('q667', 667, 375, 2, { note: 'Handy quer' }),
  phone('q844', 844, 390, 3, { note: 'Handy quer' }), phone('q932', 932, 430, 3, { note: 'großes Handy quer' }),
  tab('t768', 768, 1024, 2, { note: 'iPad mini hoch' }), tab('t820', 820, 1180, 2, { note: 'iPad Air hoch' }),
  tab('t1024', 1024, 768, 2, { note: 'iPad mini quer' }), tab('t1180', 1180, 820, 2, { note: 'iPad Air quer' }),
  tab('t1366', 1366, 1024, 2, { note: 'iPad Pro quer' }),
  pc('p1024', 1024, 768, 1), pc('p1280', 1280, 720, 1.5, { note: '1920er Bildschirm mit 150 % Windows-Skalierung' }),
  pc('p1366', 1366, 768, 1, { note: 'Laptop' }), pc('p1440', 1440, 900, 2, { note: 'MacBook' }),
  pc('p1536', 1536, 864, 1.25, { note: '1920er Bildschirm mit 125 % Windows-Skalierung' }),
  pc('p1920', 1920, 1080, 1), pc('p2560', 2560, 1440, 1), pc('p3840', 3840, 2160, 1, { note: '4K ohne Skalierung' }),
  ...[0.5, 0.67, 0.8, 0.9, 1.1, 1.25, 1.5, 1.75, 2, 3, 4].map((z) => zoom([1920, 1080], z)),
  zoom([1366, 768], 1.25), zoom([1366, 768], 1.5),
  phone('schrift20-h390', 390, 844, 3, { font: 20, note: 'Systemschrift „groß“' }),
  phone('schrift24-h390', 390, 844, 3, { font: 24, extrem: true, note: 'Systemschrift „sehr groß“ am Handy – entspricht etwa 260 px Breite, unter der WCAG-Grenze von 320 px' }),
  tab('schrift24-t768', 768, 1024, 2, { font: 24, note: 'Systemschrift „sehr groß“ am Tablet' }),
  pc('schrift20-p1280', 1280, 800, 1, { font: 20 }), pc('schrift24-p1280', 1280, 800, 1, { font: 24 }),
  phone('abstand-h390', 390, 844, 3, { spacing: true, note: 'WCAG 1.4.12 Textabstände' }),
  pc('abstand-p1280', 1280, 800, 1, { spacing: true, note: 'WCAG 1.4.12 Textabstände' }),
  phone('dunkel-h320', 320, 568, 2, { scheme: 'dark' }), phone('dunkel-h390', 390, 844, 3, { scheme: 'dark' }),
  tab('dunkel-t768', 768, 1024, 2, { scheme: 'dark' }), pc('dunkel-p1440', 1440, 900, 2, { scheme: 'dark' }),
  phone('fx-h320', 320, 568, 2, { fx: true, note: 'Effekte an' }), phone('fx-h390', 390, 844, 3, { fx: true }),
  tab('fx-t768', 768, 1024, 2, { fx: true }), pc('fx-p1920', 1920, 1080, 1, { fx: true }), pc('fx-p2560', 2560, 1440, 1, { fx: true }),
];
// Breiten-Durchlauf am PC: alle 10 px bis 1440, dann alle 40 px bis 2560, dazu jede Bruchstelle ±1 px.
function sweepWidths() {
  const set = new Set();
  for (let w = 320; w <= 1440; w += 10) set.add(w);
  for (let w = 1480; w <= 2560; w += 40) set.add(w);
  const cssDir = path.join(__dirname, '..', 'meit', 'assets', 'css');
  const files = fs.readdirSync(cssDir).filter((f) => f.endsWith('.css')).map((f) => path.join(cssDir, f));
  for (const f of files) {
    const css = fs.readFileSync(f, 'utf8');
    for (const m of css.matchAll(/@media[^{]*/g)) {
      for (const n of m[0].matchAll(/(?:min|max)-width\s*:\s*([\d.]+)(px|em|rem)|width\s*[<>]=?\s*([\d.]+)(px|em|rem)/g)) {
        const v = parseFloat(n[1] || n[3]) * ((n[2] || n[4]) === 'px' ? 1 : 16);
        const b = Math.floor(v);
        for (const w of [b - 1, b, b + 1, b + 2]) if (w >= 320 && w <= 2560) set.add(w);
      }
    }
  }
  return [...set].sort((a, b) => a - b);
}
const SWEEP = { id: 'breiten', sweep: true, h: 900, dpr: 1, mobile: false, touch: false };

// ---------- Prüfung im Browser ----------
async function CHECK(opts) {
  // Abschnitte mit content-visibility:auto haben außerhalb des Bildes nur eine
  // Platzhalter-Höhe; für die Messung alles wirklich auslegen (so sieht es der
  // Besucher, sobald er hinscrollt).
  if (!document.getElementById('prf-cv')) {
    const s = document.createElement('style');
    s.id = 'prf-cv';
    s.textContent = '*{content-visibility:visible!important}';
    document.head.appendChild(s);
    await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
  }
  const W = document.documentElement.clientWidth;
  const out = { ovf: [], edge: [], overlap: [], clip: [], img: [], taps: [], hidden: [] };
  const docW = document.documentElement.scrollWidth;
  if (docW > W + 0.5) out.ovf.push(`Seite ${docW} px breit bei ${W} px Fenster (seitliches Scrollen)`);
  if (opts.mobile && innerWidth !== opts.vw) out.ovf.push(`Handy rechnet die Seite ${innerWidth} statt ${opts.vw} px breit (zoomt heraus)`);
  const name = (e) => {
    const c = typeof e.className === 'string' ? e.className.trim().split(/\s+/).filter((x) => !/^(is-|has-|wp-container|wp-elements)/.test(x)).slice(0, 2).join('.') : '';
    return e.tagName.toLowerCase() + (c ? '.' + c : '');
  };
  const where = (e) => { const p = []; for (let n = e; n && n !== document.body && p.length < 3; n = n.parentElement) p.unshift(name(n)); return p.join(' > '); };
  const txt = (e) => (e.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 40);
  const styles = new Map();
  const st = (e) => { let s = styles.get(e); if (!s) { s = getComputedStyle(e); styles.set(e, s); } return s; };
  const opCache = new Map();
  const effOp = (e) => {
    if (!e || e.nodeType !== 1) return 1;
    if (opCache.has(e)) return opCache.get(e);
    const cs = st(e);
    let o = cs.display === 'none' ? 0 : parseFloat(cs.opacity);
    o *= effOp(e.parentElement);
    opCache.set(e, o);
    return o;
  };
  const SKIP = 'script,style,noscript,template,[hidden],[aria-hidden="true"],.screen-reader-text,.meit-intro,dialog:not([open]),[inert],.meit-marquee-wrap,.skip-link,.is-style-ticker';
  // Sichtbarer Ausschnitt eines Elements: alle Vorfahren mit overflow ≠ visible (ohne scrollbare), body/Viewport waagrecht.
  const clipCache = new Map();
  const clipsOf = (el, self = false) => {
    const key = self ? el : el.parentElement || el;
    if (clipCache.has(key)) return clipCache.get(key);
    let box = { l: -Infinity, t: -Infinity, r: Infinity, b: Infinity, scroll: false, fixed: false };
    let escaping = false;
    let fixed = false;
    for (let a = el, first = true; a && a !== document.documentElement; a = a.parentElement, first = false) {
      const cs = st(a);
      if (!first || self) {
        const positioned = cs.position !== 'static' || cs.transform !== 'none' || cs.filter !== 'none' || /paint|layout|strict|content/.test(cs.contain);
        const skip = escaping && !positioned;
        if (positioned) escaping = false;
        if (!skip && a !== document.body) {
          const cx = cs.overflowX !== 'visible', cy = cs.overflowY !== 'visible' || /paint|strict|content/.test(cs.contain);
          if (cx || cy) {
            const r = a.getBoundingClientRect();
            const l = r.left + a.clientLeft, t = r.top + a.clientTop;
            const scroll = /auto|scroll/.test(cs.overflowX + cs.overflowY);
            if (cx) { box.l = Math.max(box.l, l); box.r = Math.min(box.r, l + (a.clientWidth || r.width)); }
            if (cy) { box.t = Math.max(box.t, t); box.b = Math.min(box.b, t + (a.clientHeight || r.height)); }
            if (scroll) box.scroll = true;
          }
        }
      }
      if (cs.position === 'fixed') { fixed = true; break; }
      if (cs.position === 'absolute') escaping = true;
    }
    box = { ...box, rawL: box.l, rawR: box.r, l: Math.max(box.l, 0), r: Math.min(box.r, W), fixed };
    clipCache.set(key, box);
    return box;
  };
  const isec = (r, c) => ({ l: Math.max(r.left, c.l), t: Math.max(r.top, c.t), r: Math.min(r.right, c.r), b: Math.min(r.bottom, c.b) });
  const stickyOrFixed = (e) => { for (let a = e; a && a !== document.body; a = a.parentElement) { const p = st(a).position; if (p === 'fixed' || p === 'sticky') return true; } return false; };
  const ellipsis = (e) => { for (let a = e, i = 0; a && i < 4; a = a.parentElement, i++) { const cs = st(a); if (cs.textOverflow === 'ellipsis' || (cs.webkitLineClamp && cs.webkitLineClamp !== 'none')) return true; } return false; };

  const srOnly = (e) => { for (let a = e, i = 0; a && i < 3; a = a.parentElement, i++) { const cs = st(a); if (cs.position === 'absolute' && (cs.clip !== 'auto' || cs.clipPath !== 'none')) { const r = a.getBoundingClientRect(); if (r.width <= 2 && r.height <= 2) return true; } } return false; };

  // Texte: abgeschnitten / überlappend
  const frags = [];
  const tw = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, { acceptNode: (n) => (/\S/.test(n.nodeValue) ? 1 : 2) });
  const range = document.createRange();
  const clipSeen = new Set();
  while (tw.nextNode()) {
    const t = tw.currentNode, e = t.parentElement;
    if (!e || e.closest(SKIP)) continue;
    const det = e.closest('details');
    if (det && !det.open && !e.closest('summary')) continue; // eingeklappt – gewollt verborgen
    const cs = st(e);
    if (cs.visibility !== 'visible' || effOp(e) < 0.2) continue;
    if (srOnly(e)) continue; // absichtlich nur für Screenreader (1×1 px mit clip)
    range.selectNodeContents(t);
    const rects = [...range.getClientRects()].filter((r) => r.width > 1 && r.height > 1);
    if (!rects.length) continue;
    const c = clipsOf(e, true);
    const fixed = c.fixed || stickyOrFixed(e);
    for (const r of rects) {
      const v = isec(r, c);
      const vw = v.r - v.l, vh = v.b - v.t;
      if (vw <= 0.5 || vh <= 0.5) continue; // ganz verborgen (eingeklappt, außerhalb) – gewollt
      const cutX = r.width - vw > 1.5, cutY = (r.height - vh) > 0.22 * r.height;
      // Gepinnter Querlauf (.meit-hs__track): Die nächste Karte schaut absichtlich angeschnitten herein und
      // fährt beim Scrollen ganz ins Bild – seitlicher Anschnitt dort ist kein Fehler.
      const hsPeek = cutX && !cutY && e.closest('.meit-hs__track');
      if ((cutX || cutY) && !hsPeek && !c.scroll && !ellipsis(e) && !clipSeen.has(e)) {
        clipSeen.add(e);
        out.clip.push(`${where(e)} „${t.nodeValue.trim().slice(0, 30)}“ ${cutX ? `${Math.round(r.width - vw)} px seitlich` : `${Math.round(r.height - vh)} von ${Math.round(r.height)} px Höhe`} abgeschnitten`);
      }
      if (!fixed) frags.push({ e, l: v.l, t: v.t, r: v.r, b: v.b, h: r.height });
    }
  }
  if (opts.overlap !== false) {
    frags.sort((a, b) => a.t - b.t);
    const seen = new Set();
    for (let i = 0; i < frags.length && out.overlap.length < 8; i++) {
      const a = frags[i];
      for (let j = i + 1; j < frags.length && frags[j].t < a.b; j++) {
        const b = frags[j];
        if (a.e === b.e || a.e.contains(b.e) || b.e.contains(a.e)) continue;
        const w = Math.min(a.r, b.r) - Math.max(a.l, b.l), h = Math.min(a.b, b.b) - Math.max(a.t, b.t);
        if (w <= 2 || h <= 0.3 * Math.min(a.h, b.h)) continue;
        const key = where(a.e) + '|' + where(b.e);
        if (seen.has(key)) continue;
        seen.add(key);
        out.overlap.push(`„${txt(a.e)}“ (${where(a.e)}) überdeckt „${txt(b.e)}“ (${where(b.e)}), ${Math.round(w)}×${Math.round(h)} px`);
      }
    }
  }
  // Elemente über dem Rand, die nur der body abschneidet
  for (const e of document.querySelectorAll('body *')) {
    if (out.edge.length >= 6) break;
    if (e.closest(SKIP + ',.site-header,.site-nav')) continue;
    const cs = st(e);
    if (cs.position === 'fixed' || cs.display === 'none' || cs.visibility === 'hidden') continue;
    const r = e.getBoundingClientRect();
    if (!r.width || !r.height || (r.right <= W + 0.5 && r.left >= -0.5)) continue;
    const c = clipsOf(e);
    if (c.fixed || c.rawL > -Infinity || c.rawR < Infinity) continue; // ein Vorfahr schneidet waagrecht ab
    const par = e.parentElement, pr = par.getBoundingClientRect();
    if (par !== document.body && (pr.right > W + 0.5 || pr.left < -0.5)) continue; // nur das äußerste melden
    out.edge.push(`${where(e)} ${r.left.toFixed(1)}…${r.right.toFixed(1)} px bei ${W} px „${txt(e)}“`);
  }
  if (opts.full) {
    // Bilder – echte Pixelmaße der geladenen Datei (naturalWidth ist bei srcset schon durch die Dichte geteilt)
    const realCache = new Map();
    const real = async (src) => {
      if (realCache.has(src)) return realCache.get(src);
      const im = new Image();
      im.src = src;
      try { await Promise.race([im.decode(), new Promise((r) => setTimeout(r, 4000))]); } catch (e) {}
      const v = [im.naturalWidth, im.naturalHeight];
      realCache.set(src, v);
      return v;
    };
    for (const img of document.images) {
      if (out.img.length >= 8) break;
      if (img.closest(SKIP)) continue;
      const r = img.getBoundingClientRect();
      if (r.width < 24 || r.height < 24 || effOp(img) < 0.2 || st(img).visibility !== 'visible') continue;
      const src = img.currentSrc || img.src || '';
      if (!img.complete) { out.img.push(`lädt nicht fertig: ${src.split('/').pop()}`); continue; }
      if (!img.naturalWidth) { out.img.push(`kaputt: ${src.split('/').pop()} (${where(img)})`); continue; }
      if (/\.svg(\?|$)/.test(src) || src.startsWith('data:image/svg')) continue;
      const [nw, nh] = await real(src);
      if (!nw || !nh) continue;
      const fit = st(img).objectFit;
      const cw = img.clientWidth || r.width, ch = img.clientHeight || r.height;
      if ((fit === 'fill' || !fit) && Math.abs(cw / ch - nw / nh) / (nw / nh) > 0.03) out.img.push(`verzerrt: ${src.split('/').pop()} ${nw}×${nh} gezeigt als ${Math.round(cw)}×${Math.round(ch)} (${where(img)})`);
      const scale = fit === 'contain' || fit === 'scale-down' ? Math.min(cw / nw, ch / nh) : Math.max(cw / nw, ch / nh);
      // Maßstab: bis zu doppelter Pixeldichte soll ein Foto scharf sein, darüber ist es Luxus
      const need = scale * Math.min(opts.dpr, 2);
      if (need > 1.3) out.img.push(`unscharf ×${need.toFixed(1)}: ${src.split('/').pop()} ${nw}×${nh} px für ${Math.round(cw)}×${Math.round(ch)} CSS-px bei DPR ${opts.dpr} (${where(img)})`);
    }
    // Tippflächen
    if (opts.touch) {
      for (const e of document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, [role="button"], summary')) {
        if (out.taps.length >= 8) break;
        if (e.closest(SKIP + ', p, td, dd, figcaption, .entry-content li')) continue;
        if (e.matches('input') && e.closest('label')) continue;
        if (e.getAttribute('tabindex') === '-1' || e.matches(':disabled')) continue; // kein Bedienelement (z. B. Fuß-Überschrift am Tablet)
        const cs = st(e);
        if (cs.visibility !== 'visible' || cs.display === 'inline' || effOp(e) < 0.2) continue;
        const r = e.getBoundingClientRect();
        if (r.width < 1 || r.height < 1) continue;
        const c = clipsOf(e);
        const v = isec(r, c);
        if (v.r - v.l < 1 || v.b - v.t < 1) continue;
        if (r.width < 24 || r.height < 24) out.taps.push(`${where(e)} ${Math.round(r.width)}×${Math.round(r.height)} px „${txt(e) || e.getAttribute('aria-label') || ''}“`);
      }
    }
  }
  for (const k of Object.keys(out)) if (!out[k].length) delete out[k];
  return out;
}

// Fenster/Overlay öffnen und prüfen: passt es, ist jedes Bedienelement erreichbar, schließt es wieder?
async function overlayChecks(p, cfg) {
  const res = [];
  const steps = [
    { name: 'Menü', open: '[data-nav-toggle]', box: '#site-nav' },
    { name: 'Suche', open: '[data-search-open]', box: '.meit-search' },
    { name: 'Schnellkontakt', open: '.quick-contact__toggle', box: '#quick-contact-list' },
    { name: 'Chat', open: '[data-chat-open]', box: '#meit-assistant', via: '.quick-contact__toggle' },
    { name: 'Rückruf', open: '[data-callback-open]', box: '#meit-assistant', via: '.quick-contact__toggle' },
  ];
  for (const s of steps) {
    try {
      await p.keyboard.press('Escape').catch(() => {});
      await p.evaluate(() => scrollTo(0, 0));
      await p.waitForTimeout(150);
      let btn = p.locator(s.open).filter({ visible: true }).first();
      if (!(await btn.count()) && s.via) {
        const via = p.locator(s.via).filter({ visible: true }).first();
        if (await via.count()) { await via.click({ timeout: 3000 }); await p.waitForTimeout(300); btn = p.locator(s.open).filter({ visible: true }).first(); }
      }
      if (!(await btn.count())) { if (s.name === 'Suche') res.push(`Suche: kein sichtbarer Knopf (${await p.evaluate(() => innerWidth)} px)`); continue; }
      if (s.name === 'Menü' && !(await p.evaluate(() => { const t = document.querySelector('[data-nav-toggle]'); return t && getComputedStyle(t).display !== 'none'; }))) continue;
      await btn.scrollIntoViewIfNeeded().catch(() => {});
      const cover = await btn.evaluate((e) => {
        const r = e.getBoundingClientRect();
        const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
        return hit && (hit === e || e.contains(hit)) ? '' : hit ? hit.tagName.toLowerCase() + '.' + String(hit.className).split(' ')[0] : 'nichts (liegt außerhalb des Bildes)';
      });
      if (cover) { res.push(`${s.name}: Knopf verdeckt von ${cover}`); continue; }
      // force: Manche Knöpfe schweben mit Effekten sanft auf und ab (z. B. „Rückruf auf Wunsch“ im Kontakt-Kopf);
      // Playwright hielte sie nie für „stabil“. Verdeckt-Prüfung ist oben schon gemacht.
      await btn.click({ timeout: 3000, force: true });
      await p.waitForTimeout(cfg.fx ? 1000 : 500);
      const r = await p.evaluate((boxSel) => {
        const W = document.documentElement.clientWidth, H = innerHeight;
        const box = [...document.querySelectorAll(boxSel)].find((b) => { const r = b.getBoundingClientRect(); const cs = getComputedStyle(b); return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && !b.hidden; });
        if (!box) return { err: 'öffnet nicht' };
        const br = box.getBoundingClientRect();
        const bad = [];
        if (br.left < -1 || br.right > W + 1) bad.push(`Fenster ${Math.round(br.left)}…${Math.round(br.right)} px bei ${W} px Breite`);
        const hiddenByDesign = (e) => {
          const rr = e.getBoundingClientRect();
          if (rr.right < -100 || rr.left > W + 100) return true; // Honigtopf-Feld außerhalb
          for (let a = e.parentElement; a && a !== box.parentElement; a = a.parentElement) {
            const cs = getComputedStyle(a);
            if (/hidden|clip/.test(cs.overflowX + cs.overflowY)) {
              const ar = a.getBoundingClientRect();
              if (rr.bottom <= ar.top + 1 || rr.top >= ar.bottom - 1 || rr.right <= ar.left + 1 || rr.left >= ar.right - 1) return true; // eingeklapptes Untermenü
            }
          }
          return false;
        };
        const items = [...box.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary')].filter((e) => { const cs = getComputedStyle(e); const rr = e.getBoundingClientRect(); return cs.visibility === 'visible' && cs.display !== 'none' && rr.width > 0 && rr.height > 0 && !e.closest('[hidden], [aria-hidden="true"]') && e.getAttribute('tabindex') !== '-1' && !hiddenByDesign(e); });
        for (const e of items) {
          e.scrollIntoView({ block: 'nearest', inline: 'nearest' });
          const rr = e.getBoundingClientRect();
          const x = Math.min(Math.max(rr.left + rr.width / 2, 1), W - 1), y = Math.min(Math.max(rr.top + rr.height / 2, 1), H - 1);
          const inView = rr.top >= -1 && rr.bottom <= H + 1 && rr.left >= -1 && rr.right <= W + 1;
          const hit = document.elementFromPoint(x, y);
          const covered = !hit || !(hit === e || e.contains(hit) || hit.contains(e) && hit !== document.body);
          if (!inView || covered) bad.push(`${e.tagName.toLowerCase()} „${(e.textContent || e.getAttribute('aria-label') || e.placeholder || '').trim().replace(/\s+/g, ' ').slice(0, 25)}“ ${!inView ? 'nicht erreichbar' : 'verdeckt von ' + (hit ? hit.tagName.toLowerCase() + '.' + String(hit.className).split(' ')[0] : '?')}`);
          if (bad.length > 5) break;
        }
        return { bad, n: items.length };
      }, s.box);
      if (r.err) res.push(`${s.name}: ${r.err}`);
      else r.bad.forEach((b) => res.push(`${s.name}: ${b}`));
      await p.keyboard.press('Escape');
      await p.waitForTimeout(400);
      const still = await p.evaluate((boxSel) => [...document.querySelectorAll(boxSel)].some((b) => { const r = b.getBoundingClientRect(); const cs = getComputedStyle(b); return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && !b.hidden && (b.matches('#site-nav') ? document.querySelector('[data-nav-toggle]').getAttribute('aria-expanded') === 'true' : true); }), s.box);
      if (still && s.name !== 'Schnellkontakt') res.push(`${s.name}: schließt mit Esc nicht`);
    } catch (e) { res.push(`${s.name}: Fehler ${String(e.message).split('\n')[0].slice(0, 100)}`); }
  }
  return res;
}

// Mit Effekten: Was beim Durchscrollen nie sichtbar wurde, wird einzeln in die Mitte geholt und nach 1,2 s nochmals gemessen.
async function neverShown(p) {
  const sus = await p.evaluate(() => window.__meitSus || []).catch(() => []);
  const out = [];
  for (const id of sus.slice(0, 15)) {
    const r = await p.evaluate(async (id) => {
      const e = document.querySelector(`[data-prf="${id}"]`);
      if (!e) return null;
      // An drei Stellen messen und die beste Deckkraft nehmen: Manche Abschnitte (Ablauf-Story) aktivieren einen
      // Schritt erst auf einer Lese-Linie, die am Handy unter der Bildmitte liegt. Ohne Glätten scrollen.
      let o = 0;
      for (const block of ['center', 'end', 'start']) {
        e.scrollIntoView({ block, inline: 'center', behavior: 'instant' });
        await new Promise((res) => setTimeout(res, 900));
        let oo = 1;
        for (let n = e; n && n.nodeType === 1; n = n.parentElement) { const cs = getComputedStyle(n); if (cs.display === 'none') { oo = 0; break; } oo *= parseFloat(cs.opacity); }
        o = Math.max(o, oo);
        if (o >= 0.5) break;
      }
      const name = (x) => x.tagName.toLowerCase() + (typeof x.className === 'string' && x.className.trim() ? '.' + x.className.trim().split(/\s+/).slice(0, 2).join('.') : '');
      const where = [name(e.parentElement.parentElement || e), name(e.parentElement), name(e)].join(' > ');
      // Nur melden, was auch in der Bildmitte unsichtbar bleibt (Klassen-Zustände allein sind kein Fehler).
      return o < 0.5 ? `${where} „${(e.textContent || e.alt || '').trim().replace(/\s+/g, ' ').slice(0, 40)}“ Deckkraft ${o.toFixed(2)}` : '';
    }, id).catch(() => null);
    if (r) out.push(r);
  }
  return out;
}

const NOISE = /GPU stall|GL Driver Message|Automatic fallback to software WebGL|WebGL.*performance/i;
async function openPage(ctx, cfg, u, errs) {
  const p = await ctx.newPage();
  p.on('pageerror', (e) => errs.push('Skriptfehler: ' + String(e.message).slice(0, 160)));
  // Die Testseite /gibt-es-nicht/ antwortet absichtlich mit 404 – diese eine Konsolenmeldung ist erwartet.
  p.on('console', (m) => { if (m.type() === 'error' && !NOISE.test(m.text()) && !(/gibt-es-nicht/.test(u) && /status of 404/.test(m.text()))) errs.push('Konsole: ' + m.text().slice(0, 160)); });
  p.on('requestfailed', (r) => { const f = r.failure() && r.failure().errorText; if (f && !/ERR_ABORTED/.test(f)) errs.push(`Anfrage fehlgeschlagen: ${r.url().replace(BASE, '')} (${f})`); });
  p.on('response', (r) => { if (r.status() >= 400 && r.url().startsWith(BASE) && !(r.url() === BASE + u && /gibt-es-nicht/.test(u))) errs.push(`HTTP ${r.status()}: ${r.url().replace(BASE, '')}`); });
  if (cfg.font) { const cdp = await ctx.newCDPSession(p); await cdp.send('Page.enable'); await cdp.send('Page.setFontSizes', { fontSizes: { standard: cfg.font, fixed: Math.round(cfg.font * 0.8) } }); }
  for (let attempt = 0; attempt < 4; attempt++) {
    const resp = await p.goto(BASE + u, { waitUntil: 'load', timeout: 90000 }).catch((e) => { errs.push('Laden: ' + String(e.message).slice(0, 100)); return null; });
    const html = resp ? await resp.text().catch(() => '') : '';
    if (/database is locked/i.test(html) && attempt < 3) { errs.length = 0; await p.waitForTimeout(800); continue; }
    const php = html.match(/<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:[^<]{0,160}|WordPress database error[^<]{0,160}|database is locked/i);
    if (php) errs.push('PHP: ' + php[0].replace(/<\/?b>/g, '').slice(0, 200));
    break;
  }
  return p;
}
async function scrollThrough(p, fx) {
  await p.evaluate(async (fx) => {
    const step = Math.max(200, Math.round(innerHeight * (fx ? 0.5 : 0.9)));
    // Mit Effekten: für jedes Inhaltselement die größte Deckkraft merken, solange es gut im Bild ist
    // .meit-shot__zoom: Lupen-Knopf erscheint am Computer absichtlich erst beim Darüberfahren oder mit Tastatur-Fokus.
    const SKIP = '[hidden],[aria-hidden="true"],.screen-reader-text,.meit-intro,dialog:not([open]),[inert],.meit-marquee-wrap,.is-style-ticker,template,.meit-shot__zoom';
    const cands = fx ? [...document.querySelectorAll('main h1, main h2, main h3, main p, main li, main img, main a.btn, main button, [data-reveal]:not([data-reveal="none"])')].filter((e) => !e.closest(SKIP) && !e.matches(':disabled, [aria-disabled="true"]') && !(e.closest('details') && !e.closest('details').open && !e.closest('summary'))) : [];
    const seen = new Map();
    const effOp = (e) => { let o = 1; for (let n = e; n && n.nodeType === 1; n = n.parentElement) { const cs = getComputedStyle(n); if (cs.display === 'none') return 0; o *= parseFloat(cs.opacity); if (o < 0.02) return 0; } return o; };
    const record = () => {
      const H = innerHeight;
      for (const e of cands) {
        const r = e.getBoundingClientRect();
        if (r.width < 4 || r.height < 4 || r.bottom < H * 0.1 || r.top > H * 0.9 || r.right < 0 || r.left > innerWidth) continue;
        if (getComputedStyle(e).visibility === 'hidden') continue;
        const s = seen.get(e) || { op: 0, rev: false };
        s.op = Math.max(s.op, effOp(e));
        if (e.classList.contains('is-visible')) s.rev = true;
        seen.set(e, s);
      }
    };
    for (let y = 0; y < document.documentElement.scrollHeight; y += step) {
      scrollTo(0, y);
      await new Promise((r) => setTimeout(r, fx ? 450 : 35));
      if (fx) record();
    }
    scrollTo(0, 0);
    if (fx) {
      let n = 0;
      window.__meitSus = [];
      for (const [e, s] of seen) if (s.op < 0.5 || (e.matches('[data-reveal]') && !s.rev)) { e.dataset.prf = ++n; window.__meitSus.push(n); }
    }
  }, !!fx).catch(() => {});
  await p.waitForTimeout(fx ? 1200 : 300);
  // Nur auf Bilder warten, die wirklich dargestellt werden (ausgeblendete Bilder mit loading=lazy laden nie).
  await p.evaluate(() => Promise.race([Promise.all([...document.images].filter((i) => !i.complete && i.getClientRects().length && i.getBoundingClientRect().width > 0).map((i) => new Promise((r) => { i.addEventListener('load', r); i.addEventListener('error', r); }))), new Promise((r) => setTimeout(r, 3000))])).catch(() => {});
}
async function newCtx(b, cfg) {
  const ctx = await b.newContext({ viewport: { width: cfg.w || 1280, height: cfg.h }, deviceScaleFactor: cfg.dpr, isMobile: cfg.mobile, hasTouch: cfg.touch, userAgent: cfg.ua, reducedMotion: cfg.fx ? 'no-preference' : 'reduce' });
  // NODIST=1: Quell-CSS statt dist laden (nur mit dem Test-Plugin, das das Cookie auswertet) – zum Prüfen vor dem Bauen
  if (process.env.NODIST) await ctx.addCookies([{ name: 'meit_nodist', value: '1', url: BASE }]);
  await ctx.addInitScript((c) => {
    try {
      sessionStorage.setItem('meitIntro', '1'); localStorage.setItem('meitIntroSeen', '1');
      if (!c.fx) localStorage.setItem('meitFx', 'off');
      localStorage.setItem('meitScheme', c.scheme || 'light');
    } catch (e) {}
    if (c.spacing) {
      document.addEventListener('DOMContentLoaded', () => {
        const s = document.createElement('style');
        s.textContent = '*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}p{margin-bottom:2em!important}';
        document.head.appendChild(s);
      });
    }
  }, { fx: !!cfg.fx, scheme: cfg.scheme, spacing: !!cfg.spacing });
  return ctx;
}

const withTimeout = (pr, ms, what) => {
  let t;
  return Promise.race([pr, new Promise((_, rej) => { t = setTimeout(() => rej(new Error(`Zeitüberschreitung nach ${Math.round(ms / 1000)} s: ${what}`)), ms); })]).finally(() => clearTimeout(t));
};

(async () => {
  const b = await chromium.launch();
  const jobs = [];
  for (const c of CONFIGS) if (!only.length || only.includes(c.id)) jobs.push({ cfg: c });
  if (!only.length || only.includes('breiten')) for (const u of pages) jobs.push({ cfg: SWEEP, u });
  const mine = jobs.filter((_, i) => i % partCount === partNo - 1);
  const outFile = path.join(outDir, `teil${partNo}.jsonl`);
  const log = (o) => fs.appendFileSync(outFile, JSON.stringify(o) + '\n');
  const widths = sweepWidths();
  for (const job of mine) {
    const cfg = job.cfg;
    const t0 = Date.now();
    let ctx = await newCtx(b, cfg);
    if (!cfg.sweep) {
      for (const u of pages) {
        const errs = [];
        let p = null;
        const one = async () => {
          p = await openPage(ctx, cfg, u, errs);
          await scrollThrough(p, cfg.fx);
          const r = await p.evaluate(CHECK, { mobile: cfg.mobile, touch: cfg.touch, vw: cfg.w, dpr: cfg.dpr, fx: !!cfg.fx, full: true }).catch((e) => ({ fehler: [String(e.message).slice(0, 120)] }));
          if (cfg.fx) { const h = await neverShown(p); if (h.length) r.hidden = h; await p.evaluate(() => scrollTo(0, 0)); await p.waitForTimeout(300); }
          if (u === '/' || u === '/contact/') {
            const ov = await overlayChecks(p, cfg);
            if (ov.length) r.fenster = ov;
          }
          await p.waitForTimeout(150);
          return r;
        };
        // Zeitbremse: hängt eine Seite (z. B. unter Last), wird sie als Fehler vermerkt und der Lauf geht weiter
        let r;
        try {
          r = await withTimeout(one(), 240000, u);
        } catch (e) {
          r = { fehler: ['Prüfung abgebrochen: ' + String(e.message).slice(0, 100)] };
          await withTimeout(ctx.close(), 15000, 'Kontext').catch(() => {});
          ctx = await newCtx(b, cfg);
          p = null;
        }
        if (errs.length) r.fehler = [...new Set([...(r.fehler || []), ...errs])].slice(0, 10);
        log({ cfg: cfg.id, note: cfg.note || '', extrem: !!cfg.extrem, w: cfg.w, h: cfg.h, dpr: cfg.dpr, u, ...r });
        if (p) await withTimeout(p.close(), 15000, 'Seite').catch(() => {});
      }
    } else {
      const u = job.u;
      const errs = [];
      let p = null;
      const sweep = async () => {
        p = await openPage(ctx, cfg, u, errs);
        await scrollThrough(p, false);
        for (const w of widths) {
          await p.setViewportSize({ width: w, height: cfg.h });
          await p.evaluate(() => new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(() => setTimeout(r, 60)))));
          const r = await p.evaluate(CHECK, { mobile: false, touch: false, vw: w, dpr: 1, full: false }).catch((e) => ({ fehler: [String(e.message).slice(0, 120)] }));
          if (Object.keys(r).length) log({ cfg: 'breiten', w, h: cfg.h, dpr: 1, u, ...r });
        }
      };
      await withTimeout(sweep(), 900000, u).catch((e) => errs.push('Prüfung abgebrochen: ' + String(e.message).slice(0, 100)));
      if (errs.length) log({ cfg: 'breiten', w: 0, u, fehler: [...new Set(errs)].slice(0, 10) });
      if (p) await withTimeout(p.close(), 15000, 'Seite').catch(() => {});
    }
    await withTimeout(ctx.close(), 15000, 'Kontext').catch(() => {});
    console.log(`${cfg.id}${job.u ? ' ' + job.u : ''} fertig in ${Math.round((Date.now() - t0) / 1000)} s`);
  }
  await b.close();
  fs.writeFileSync(path.join(outDir, `teil${partNo}.fertig`), String(Date.now()));
})();
