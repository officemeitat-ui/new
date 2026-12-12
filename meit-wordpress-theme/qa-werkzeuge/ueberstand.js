// Inhalte, die am Handy über den Bildschirmrand ragen – auch wenn `body` sie abschneidet (overflow-x: clip),
// also kein seitliches Scrollen entsteht, der Rand einer Karte oder ein Wort aber angeschnitten ist.
// Meldet außerdem, wenn das Handy die Seite breiter rechnet als das Gerät (dann zoomt es heraus).
// Pseudo-Elemente (::before/::after) sieht die Elementsuche nicht – sie fallen über die Gerätebreite auf.
//   node ueberstand.js / /about/ …        oder        node ueberstand.js seiten.txt   (eine Adresse je Zeile)
const { chromium, devices } = require('playwright');
const fs = require('fs');
const BASE = process.env.BASE || 'http://localhost:8890';
let pages = process.argv.slice(2);
if (pages.length === 1 && fs.existsSync(pages[0])) pages = fs.readFileSync(pages[0], 'utf8').split('\n').map((s) => s.trim()).filter(Boolean);
(async () => {
  const b = await chromium.launch();
  let total = 0;
  for (const dev of ['Galaxy S9+', 'iPhone 13']) {
    for (const scheme of ['light', 'dark']) {
      const c = await b.newContext({ ...devices[dev], reducedMotion: 'reduce' });
      await c.addInitScript((s) => { try { localStorage.setItem('meitFx', 'off'); localStorage.setItem('meitScheme', s); sessionStorage.setItem('meitIntro', '1'); } catch (e) {} }, scheme);
      for (const u of pages) {
        const p = await c.newPage();
        await p.goto(BASE + u, { waitUntil: 'load' }).catch(() => {});
        // einmal durchscrollen, damit nachgeladene Bilder und eingeblendete Abschnitte ihre Größe haben
        await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 40)); } scrollTo(0, 0); }).catch(() => {});
        await p.waitForTimeout(400);
        const r = await p.evaluate(() => {
          const W = document.documentElement.clientWidth;
          const out = [];
          if (innerWidth !== screen.width) out.push('Seite ' + innerWidth + ' px breit, Gerät ' + screen.width + ' px (Handy zoomt heraus)');
          const clipped = (e) => {
            for (let a = e.parentElement; a && a !== document.body; a = a.parentElement) {
              const cs = getComputedStyle(a);
              if (cs.overflowX !== 'visible' || /paint|strict|content/.test(cs.contain) || cs.position === 'fixed') return true;
            }
            return false;
          };
          for (const e of document.querySelectorAll('body *')) {
            if (e.closest('[hidden], .site-nav, .site-header, dialog:not([open]), [aria-hidden="true"]')) continue;
            const cs = getComputedStyle(e);
            if (cs.position === 'fixed' || cs.display === 'none' || cs.visibility === 'hidden') continue;
            const R = e.getBoundingClientRect();
            if (!R.width || !R.height || (R.right <= W + 0.5 && R.left >= -0.5) || clipped(e)) continue;
            const P = e.parentElement.getBoundingClientRect(); // nur das äußerste überstehende Element
            if (e.parentElement !== document.body && (P.right > W + 0.5 || P.left < -0.5)) continue;
            out.push(e.tagName.toLowerCase() + '.' + String(e.className).split(' ').slice(0, 2).join('.') + ' ' + R.left.toFixed(1) + '…' + R.right.toFixed(1) + ' px „' + (e.textContent || '').trim().slice(0, 30) + '“');
          }
          return out.slice(0, 6);
        }).catch((err) => ['Fehler: ' + err.message]);
        if (r.length) { total++; console.log(dev, scheme, u); r.forEach((x) => console.log('     ', x)); }
        await p.close();
      }
      await c.close();
    }
  }
  console.log(total ? total + ' Funde' : 'Kein Überstand (' + pages.length + ' Seiten, Galaxy S9+ und iPhone 13, hell und dunkel).');
  await b.close();
})();
