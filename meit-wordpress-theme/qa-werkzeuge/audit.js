// Prüflauf über alle Seiten: Kontrast (Schrift vs. nächste Hintergrundfarbe), nie eingeblendete
// Inhalte, horizontaler Überlauf, zu kleine Tippflächen (Handy).
// [SCHEME=dark] node audit.js urls.txt out.json [mobile|desktop|both]
const fs = require('fs');
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://localhost:8890';
const [list, out, which = 'both'] = process.argv.slice(2);
const urls = fs.readFileSync(list, 'utf8').split('\n').map((s) => s.trim()).filter((s) => s && !/sample-page/.test(s));
const VPS = { mobile: { width: 390, height: 844, isMobile: true, hasTouch: true }, desktop: { width: 1440, height: 900 } };

(async () => {
  const b = await chromium.launch();
  const res = [];
  for (const name of which === 'both' ? ['mobile', 'desktop'] : [which]) {
    const vp = VPS[name];
    const ctx = await b.newContext({ viewport: { width: vp.width, height: vp.height }, isMobile: !!vp.isMobile, hasTouch: !!vp.hasTouch, deviceScaleFactor: 1 });
    await ctx.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); } catch (e) {} });
    // SCHEME=dark|light: Farbstil wie nach Klick auf den Hell/Dunkel-Schalter
    if (process.env.SCHEME) { await ctx.addInitScript((s) => { try { localStorage.setItem('meitScheme', s); } catch (e) {} }, process.env.SCHEME); }
    for (const u of urls) {
      const p = await ctx.newPage();
      const errs = [];
      p.on('pageerror', (e) => errs.push(e.message));
      try {
        await p.goto(BASE + u, { waitUntil: 'networkidle', timeout: 60000 });
      } catch (e) { res.push({ u, vp: name, err: String(e).slice(0, 120) }); await p.close(); continue; }
      const H = await p.evaluate(() => document.documentElement.scrollHeight);
      for (let y = 0; y < H + vp.height; y += Math.round(vp.height * 0.55)) { await p.evaluate((y) => scrollTo(0, y), y); await p.waitForTimeout(90); }
      // Wischleisten / Scroller seitlich durchlaufen
      await p.evaluate(async () => {
        const sc = [...document.querySelectorAll('*')].filter((e) => { const cs = getComputedStyle(e); return /(auto|scroll)/.test(cs.overflowX) && e.scrollWidth > e.clientWidth + 20; });
        for (const s of sc) {
          s.scrollIntoView({ block: 'center' });
          for (let x = 0; x <= s.scrollWidth; x += Math.max(100, s.clientWidth * 0.6)) { s.scrollLeft = x; await new Promise((r) => setTimeout(r, 120)); }
          s.scrollLeft = 0;
        }
      });
      await p.waitForTimeout(1300);
      const r = await p.evaluate((isMobile) => {
        const parse = (c) => { const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null; const v = m[1].split(/[ ,\/]+/).filter(Boolean).map(Number); return { r: v[0], g: v[1], b: v[2], a: v.length > 3 ? v[3] : 1 }; };
        const lum = (c) => { const f = (x) => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b); };
        const over = (top, bot) => ({ r: top.r * top.a + bot.r * (1 - top.a), g: top.g * top.a + bot.g * (1 - top.a), b: top.b * top.a + bot.b * (1 - top.a), a: 1 });
        const ratio = (a, b) => { const l1 = lum(a), l2 = lum(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); };
        const path = (e) => { const out = []; while (e && e.nodeType === 1 && out.length < 4) { out.unshift(e.tagName.toLowerCase() + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\s+/).slice(0, 2).join('.') : '')); e = e.parentElement; } return out.join(' > '); };
        const effOpacity = (e) => { let o = 1; while (e && e.nodeType === 1) { o *= parseFloat(getComputedStyle(e).opacity); e = e.parentElement; } return o; };
        const bgOf = (e) => {
          const layers = [];
          let n = e;
          while (n && n.nodeType === 1) {
            const cs = getComputedStyle(n);
            if (cs.backgroundImage && /url\(/.test(cs.backgroundImage)) return { img: true };
            const c = parse(cs.backgroundColor);
            if (c && c.a > 0) { layers.push(c); if (c.a >= 0.99) break; }
            n = n.parentElement;
          }
          let base = { r: 255, g: 255, b: 255, a: 1 };
          for (let i = layers.length - 1; i >= 0; i--) base = over(layers[i], base);
          return { c: base };
        };
        const low = [];
        const seen = new Set();
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
          const t = walker.currentNode;
          if (!t.nodeValue.trim()) continue;
          if (/^[^\p{L}\p{N}]{1,2}$/u.test(t.nodeValue.trim())) continue; // Zier-Zeichen wie ✦ · →
          const e = t.parentElement;
          if (!e || seen.has(e)) continue;
          seen.add(e);
          if (e.closest('script,style,noscript,svg,.screen-reader-text,[hidden],template,.meit-intro,.meit-lex__az > span')) continue;
          const rect = e.getBoundingClientRect();
          if (rect.width < 2 || rect.height < 2) continue;
          const cs = getComputedStyle(e);
          if (cs.visibility === 'hidden' || cs.display === 'none') continue;
          const col = parse(cs.color);
          if (!col || col.a < 0.05) continue; // Verlaufsschrift (background-clip: text)
          if (cs.webkitTextFillColor && /rgba\(0, 0, 0, 0\)/.test(cs.webkitTextFillColor)) continue;
          if (effOpacity(e) < 0.6) continue;
          const bg = bgOf(e);
          if (bg.img) continue;
          const fg = col.a < 1 ? over(col, bg.c) : col;
          const cr = ratio(fg, bg.c);
          const size = parseFloat(cs.fontSize);
          const bold = parseInt(cs.fontWeight, 10) >= 700;
          const large = size >= 24 || (size >= 18.66 && bold);
          const need = large ? 3 : 4.5;
          if (cr < need) low.push({ cr: Math.round(cr * 100) / 100, need, txt: t.nodeValue.trim().slice(0, 50), fg: cs.color, bg: `rgb(${Math.round(bg.c.r)},${Math.round(bg.c.g)},${Math.round(bg.c.b)})`, at: path(e) });
        }
        // Inhalte, die nie eingeblendet wurden
        const hidden = [...document.querySelectorAll('[data-reveal]:not([data-reveal="none"])')].filter((e) => {
          const r = e.getBoundingClientRect();
          return r.width > 0 && r.height > 0 && !e.classList.contains('is-visible') && !e.closest('[hidden]');
        }).map((e) => ({ at: path(e), txt: e.textContent.trim().replace(/\s+/g, ' ').slice(0, 50) }));
        const ghost = [...document.querySelectorAll('main h1, main h2, main h3, main p, main li, main img, main figure, main a, main button')].filter((e) => {
          const r = e.getBoundingClientRect();
          if (r.width < 4 || r.height < 4) return false;
          const cs = getComputedStyle(e);
          if (cs.visibility === 'hidden') return false;
          return effOpacity(e) < 0.15 && !e.closest('[aria-hidden="true"], .screen-reader-text, [hidden], .meit-intro, .hero.is-offscreen, .meit-shot__zoom');
        }).slice(0, 10).map((e) => ({ at: path(e), txt: e.textContent.trim().replace(/\s+/g, ' ').slice(0, 50) }));
        // kleine Tippflächen (nur Handy, nicht im Fließtext)
        const taps = isMobile ? [...document.querySelectorAll('a[href], button, input, select, [role="button"]')].filter((e) => {
          const r = e.getBoundingClientRect();
          if (r.width < 1 || r.height < 1) return false;
          if (e.closest('p, li > p, .entry-content p, td, dd, figcaption, .screen-reader-text')) return false;
          if (e.matches('input') && e.closest('label')) return false;
          const cs = getComputedStyle(e);
          if (cs.visibility === 'hidden' || cs.display === 'inline') return false;
          return r.width < 24 || r.height < 24;
        }).slice(0, 8).map((e) => ({ at: path(e), w: Math.round(e.getBoundingClientRect().width), h: Math.round(e.getBoundingClientRect().height), txt: (e.textContent || e.getAttribute('aria-label') || '').trim().slice(0, 30) })) : [];
        // innerWidth > screen.width heißt: Das Handy hat die ganze Seite herausgezoomt, weil etwas zu breit ist.
        return { overflow: Math.max(document.documentElement.scrollWidth - innerWidth, innerWidth - screen.width), low, hidden, ghost, taps };
      }, !!vp.isMobile);
      res.push({ u, vp: name, ...r, errs });
      process.stdout.write(`${name} ${u} low:${r.low.length} hidden:${r.hidden.length} ghost:${r.ghost.length} taps:${r.taps.length} ovf:${r.overflow} err:${errs.length}\n`);
      await p.close();
    }
    await ctx.close();
  }
  fs.writeFileSync(out, JSON.stringify(res, null, 1));
  await b.close();
})();
