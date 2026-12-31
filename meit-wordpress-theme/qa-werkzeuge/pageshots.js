// Seite durchscrollen (Effekte auslösen) und in Bildschirm-Abschnitten fotografieren.
const { chromium } = require('playwright');
const [url, outDir, mode] = process.argv.slice(2);
(async () => {
  const proxy = url.startsWith('https:') ? (process.env.HTTPS_PROXY || process.env.https_proxy) : null;
  const b = await chromium.launch(proxy ? { proxy: { server: proxy } } : {});
  const vp = mode === 'mobile' ? { width: 390, height: 844 } : { width: 1440, height: 900 };
  const ctx = await b.newContext({ viewport: vp, deviceScaleFactor: 1, isMobile: mode === 'mobile', hasTouch: mode === 'mobile' });
  await ctx.addInitScript(() => { try { localStorage.setItem('meit-intro-seen', '1'); sessionStorage.setItem('meitIntro', '1'); } catch (e) {} });
  // SCHEME=dark|light: Farbstil wie nach Klick auf den Hell/Dunkel-Schalter
  if (process.env.SCHEME) { await ctx.addInitScript((s) => { try { localStorage.setItem('meitScheme', s); } catch (e) {} }, process.env.SCHEME); }
  const p = await ctx.newPage();
  const errs = [];
  p.on('pageerror', (e) => errs.push(e.message));
  await p.goto(url, { waitUntil: 'load', timeout: 60000 });
  await p.waitForTimeout(1200);
  const H = await p.evaluate(() => document.documentElement.scrollHeight);
  for (let y = 0; y < H; y += 300) { await p.evaluate((y) => window.scrollTo(0, y), y); await p.waitForTimeout(120); }
  await p.waitForTimeout(800);
  const H2 = await p.evaluate(() => document.documentElement.scrollHeight);
  let i = 0;
  for (let y = 0; y < H2; y += vp.height) {
    await p.evaluate((y) => window.scrollTo(0, y), y);
    await p.waitForTimeout(700);
    await p.screenshot({ path: `${outDir}/${mode}-${String(i++).padStart(2, '0')}.png` });
  }
  const ovf = await p.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  console.log(mode, 'Höhe', H2, 'Abschnitte', i, 'Überlauf', ovf, 'JS-Fehler', errs.length, errs.slice(0, 3).join(' | '));
  await b.close();
})();
