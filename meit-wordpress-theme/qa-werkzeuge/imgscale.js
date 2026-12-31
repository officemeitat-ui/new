// Bild-Skalierung auf allen Seiten messen: Schärfe (Pixel je CSS-Pixel × DPR), Verzerrung,
// Zuschnitt (object-fit/background-size: cover), geladene Größe, Beschriftung in SVG-Schaubildern.
// node imgscale.js <urls.txt> <out.json> [m|d|both]
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://localhost:8890';
const fs = require('fs');
const [list, out, which = 'both'] = process.argv.slice(2);
const urls = fs.readFileSync(list, 'utf8').split('\n').map((s) => s.trim()).filter(Boolean).map((s) => (s.startsWith('/') ? BASE + s : s));
const modes = { m: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true }, d: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 } };

async function measure(p) {
  return p.evaluate(async () => {
    const dpr = window.devicePixelRatio;
    const vis = (el) => {
      const r = el.getBoundingClientRect();
      if (r.width < 8 || r.height < 8) return false;
      const cs = getComputedStyle(el);
      if (cs.visibility === 'hidden' || cs.display === 'none') return false;
      for (let e = el; e; e = e.parentElement) { const c = getComputedStyle(e); if (c.display === 'none' || c.visibility === 'hidden' || (c.opacity === '0' && !e.matches('[data-anim],[data-meit-anim],.reveal,[class*="fx-"]'))) return false; }
      return true;
    };
    const sel = (el) => {
      const parts = [];
      for (let e = el, i = 0; e && i < 3; e = e.parentElement, i++) parts.push(e.tagName.toLowerCase() + (e.classList.length ? '.' + [...e.classList].slice(0, 2).join('.') : ''));
      return parts.join(' < ');
    };
    const load = (src) => new Promise((res) => { const im = new Image(); im.onload = () => res([im.naturalWidth, im.naturalHeight]); im.onerror = () => res(null); im.src = src; });
    const out = [];
    for (const img of document.querySelectorAll('img')) {
      if (!img.complete || !vis(img)) continue;
      const src = img.currentSrc || img.src;
      if (!src || /\.svg(\?|$)/i.test(src) || src.startsWith('data:image/svg')) continue;
      const nat = await load(src);
      if (!nat) continue;
      const cs = getComputedStyle(img);
      const w = img.clientWidth, h = img.clientHeight;
      if (!w || !h) continue;
      const fit = cs.objectFit;
      const arN = nat[0] / nat[1], arB = w / h;
      let need, crop = 0, distort = 0;
      if (fit === 'cover') {
        const sc = Math.max(w / nat[0], h / nat[1]);
        need = sc; // CSS-Pixel je Bildpixel
        crop = 1 - (w * h) / (nat[0] * sc * nat[1] * sc);
      } else if (fit === 'contain' || fit === 'scale-down') {
        need = Math.min(w / nat[0], h / nat[1]);
      } else {
        need = Math.max(w / nat[0], h / nat[1]);
        distort = Math.abs(arB / arN - 1);
      }
      out.push({ k: 'img', s: sel(img), src: src.replace(location.origin, '').replace(/^.*\/(wp-content\/uploads|wp-content\/themes\/meit\/assets)\//, ''), nat, box: [w, h], fit, pos: cs.objectPosition, q: +(1 / (need * dpr)).toFixed(2), crop: +crop.toFixed(2), distort: +distort.toFixed(3), sizes: img.getAttribute('sizes') || '', srcset: !!img.getAttribute('srcset') });
    }
    // Hintergrundbilder
    for (const el of document.querySelectorAll('body *')) {
      const bg = getComputedStyle(el).backgroundImage;
      if (!bg || bg === 'none' || !bg.includes('url(')) continue;
      if (!vis(el)) continue;
      const m = bg.match(/url\("?([^")]+)"?\)/);
      if (!m || /\.svg|data:image\/svg/i.test(m[1])) continue;
      const nat = await load(m[1]);
      if (!nat) continue;
      const w = el.clientWidth, h = el.clientHeight, size = getComputedStyle(el).backgroundSize;
      let sc = Math.max(w / nat[0], h / nat[1]);
      if (size === 'contain') sc = Math.min(w / nat[0], h / nat[1]);
      out.push({ k: 'bg', s: sel(el), src: m[1].replace(/^.*\/(uploads|assets)\//, ''), nat, box: [w, h], fit: size, q: +(1 / (sc * dpr)).toFixed(2), crop: size === 'cover' ? +(1 - (w * h) / (nat[0] * sc * nat[1] * sc)).toFixed(2) : 0 });
    }
    // SVG-Schaubilder: Beschriftung in Bildschirm-Pixeln
    const svgs = [];
    for (const svg of document.querySelectorAll('svg')) {
      if (!vis(svg)) continue;
      const texts = [...svg.querySelectorAll('text')].filter((t) => t.textContent.trim());
      if (!texts.length) continue;
      let min = 99, minT = '';
      for (const t of texts) {
        const ctm = t.getScreenCTM();
        if (!ctm) continue;
        const fsz = parseFloat(getComputedStyle(t).fontSize) * Math.hypot(ctm.a, ctm.b);
        const r = t.getBoundingClientRect();
        if (r.width < 1) continue;
        if (fsz < min) { min = fsz; minT = t.textContent.trim().slice(0, 30); }
      }
      const r = svg.getBoundingClientRect();
      svgs.push({ k: 'svg', s: sel(svg), box: [Math.round(r.width), Math.round(r.height)], texts: texts.length, minPx: +min.toFixed(1), minT });
    }
    return { dpr, items: out.concat(svgs) };
  });
}

(async () => {
  const b = await chromium.launch();
  const res = {};
  for (const mode of which === 'both' ? ['m', 'd'] : [which]) {
    const ctx = await b.newContext(modes[mode]);
    await ctx.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); localStorage.setItem('meitIntroSeen', '1'); } catch (e) {} });
    const p = await ctx.newPage();
    for (const u of urls) {
      try {
        const T0 = Date.now();
        await p.goto(u, { waitUntil: 'load', timeout: 60000 });
        const T1 = Date.now();
        // durchscrollen, damit Lazy-Bilder laden und Effekte ihren Endzustand erreichen
        const H = await p.evaluate(() => document.documentElement.scrollHeight);
        for (let y = 0; y < H; y += 800) { await p.evaluate((v) => window.scrollTo(0, v), y); await p.waitForTimeout(35); }
        await p.waitForTimeout(600);
        await p.evaluate(() => Promise.all([...document.images].filter((i) => !i.complete).map((i) => new Promise((r) => { i.onload = i.onerror = r; setTimeout(r, 3000); }))));
        const T2 = Date.now();
        const r = await measure(p);
        if (process.env.T) console.log(u, 'load', T1 - T0, 'scroll', T2 - T1, 'measure', Date.now() - T2);
        res[mode + ' ' + u.replace(BASE, '')] = r.items;
        process.stdout.write('.');
      } catch (e) { console.log('\nERR', mode, u, e.message.slice(0, 120)); }
    }
    await ctx.close();
  }
  fs.writeFileSync(out, JSON.stringify(res, null, 1));
  console.log('\nok', Object.keys(res).length);
  await b.close();
})();
