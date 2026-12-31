// Exportierte Seite per file:// öffnen: JS-Fehler, nicht geladene Bilder, Ziele interner Links.
const { chromium } = require('playwright');
const fs = require('fs'); const path = require('path');
(async () => {
  const f = process.argv[2];
  const b = await chromium.launch();
  const p = await (await b.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
  await p.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); } catch (e) {} });
  await p.goto('file://' + f, { waitUntil: 'load' });
  const H = await p.evaluate(() => document.documentElement.scrollHeight);
  for (let y = 0; y < H; y += 600) { await p.evaluate(v => scrollTo(0, v), y); await p.waitForTimeout(80); }
  await p.waitForTimeout(600);
  const r = await p.evaluate(() => ({
    badImg: [...document.images].filter(i => i.complete && i.naturalWidth === 0).map(i => (i.getAttribute('src') || i.currentSrc || i.outerHTML).slice(0, 120)),
    links: [...document.querySelectorAll('a[href]')].map(a => a.getAttribute('href')).filter(h => !/^(https?:|mailto:|tel:|#|javascript:|data:)/.test(h)),
  }));
  const dir = path.dirname(f);
  const missing = [...new Set(r.links)].filter(h => !fs.existsSync(path.resolve(dir, h.split('#')[0].split('?')[0])));
  await p.evaluate(() => scrollTo(0, 0)); await p.waitForTimeout(400);
  await p.screenshot({ path: process.argv[3] });
  console.log('Fehler', errs.length, errs.slice(0, 3), '| Bilder kaputt', r.badImg.length, r.badImg.slice(0, 3), '| Links', r.links.length, 'fehlend', missing.length, missing.slice(0, 5));
  await b.close();
})();
