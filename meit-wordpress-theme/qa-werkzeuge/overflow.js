// Seitlicher Überlauf am Handy: scrollWidth > Fensterbreite und Elemente, die über den Rand ragen
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://localhost:8890';
const pages = process.argv.slice(2);
(async () => {
  const b = await chromium.launch();
  for (const w of [360, 390]) {
    const ctx = await b.newContext({ viewport: { width: w, height: 800 }, deviceScaleFactor: 1, isMobile: true, hasTouch: true });
    await ctx.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); localStorage.setItem('meitIntroSeen', '1'); } catch (e) {} });
    const p = await ctx.newPage();
    for (const u of pages) {
      await p.goto(BASE + u, { waitUntil: 'load' });
      await p.waitForTimeout(400);
      const r = await p.evaluate(() => {
        const W = document.documentElement.clientWidth;
        const out = [];
        document.querySelectorAll('.sz__stage, .meit-story__screen, .cta-band__circle').forEach((el) => {
          const R = el.getBoundingClientRect();
          out.push(el.className.split(' ')[0] + ' ' + Math.round(R.left) + '…' + Math.round(R.right));
        });
        return { W, iw: innerWidth, sw: document.documentElement.scrollWidth, els: out.slice(0, 3) };
      });
      // iw > w: Das Handy zoomt die ganze Seite heraus (Layout breiter als das Gerät).
      console.log(w, u, r.sw > r.W ? 'ÜBERLAUF ' + r.sw : (r.iw > w ? 'HERAUSGEZOOMT ' + r.iw : 'ok'), JSON.stringify(r.els));
    }
    await ctx.close();
  }
  await b.close();
})();
