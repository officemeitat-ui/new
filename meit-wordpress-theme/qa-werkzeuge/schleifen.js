// Endlosschleifen außerhalb des Bildes (main.js hält sie mit der Klasse is-loop-off an):
//   node schleifen.js <pfade.txt> [teil/anzahl]
// Scrollt jede Seite am Handy und am PC ab und wieder hinauf. Prüft an jedem Halt:
//   steht   – angehaltene Schleife (is-loop-off), obwohl das Element im Bild ist
//   läuft   – Endlosschleife läuft, obwohl ihr Abschnitt weit außerhalb des Bildes liegt
// und sammelt Skriptfehler.
const { chromium } = require('playwright');
const fs = require('fs');
const [teil, anzahl] = (process.argv[3] || '1/1').split('/').map(Number);
const BASE = process.env.BASE || 'http://localhost:8890';
const pfade = fs.readFileSync(process.argv[2], 'utf8').split('\n').map(s => s.trim()).filter(Boolean).filter((p, i) => i % anzahl === teil - 1);
const HOSTS = '.entry-content > *, .meit-tools__tile, .cta-band, .site-footer';
(async () => {
	const browser = await chromium.launch();
	for (const pfad of pfade) {
		for (const vp of [{ n: 'handy', o: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 1 } }, { n: 'pc', o: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 } }]) {
			const ctx = await browser.newContext(vp.o);
			const page = await ctx.newPage();
			const fehler = [];
			page.on('pageerror', e => fehler.push(String(e).slice(0, 160)));
			page.on('console', m => { if (m.type() === 'error') fehler.push('console: ' + m.text().slice(0, 160)); });
			await page.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); } catch (e) {} });
			try {
				await page.goto(BASE + pfad, { waitUntil: 'load', timeout: 60000 });
				await page.waitForTimeout(2500);
				const hoehe = await page.evaluate(() => document.documentElement.scrollHeight);
				const vh = vp.o.viewport.height;
				const halte = [];
				for (let y = 0; y < hoehe - vh; y += Math.round(vh * 0.8)) halte.push(y);
				halte.push(hoehe - vh);
				const zurueck = halte.filter((y, i) => i % 3 === 0).reverse();
				const steht = {}, laeuft = {};
				let maxAus = 0, maxAn = 0;
				for (const y of halte.concat(zurueck)) {
					await page.evaluate(yy => window.scrollTo({ top: yy, behavior: 'instant' }), y);
					await page.waitForTimeout(400);
					const messen = () => page.evaluate((HOSTS) => {
						const name = el => el.tagName.toLowerCase() + (el.getAttribute('class') ? '.' + String(el.getAttribute('class')).trim().split(/\s+/).filter(c => c !== 'is-loop-off').slice(0, 2).join('.') : '');
						const steht = [], laeuft = [];
						document.querySelectorAll('.is-loop-off').forEach(el => {
							const b = el.getBoundingClientRect();
							const host = el.closest(HOSTS);
							const hb = host ? host.getBoundingClientRect() : null;
							// im Bild, wenn der eigene Kasten sichtbar ist UND der Abschnitt (Kachel) das Bild schneidet
							if (b.width > 0 && b.height > 0 && b.bottom > 0 && b.top < innerHeight && b.right > 0 && b.left < innerWidth && hb && hb.bottom > 0 && hb.top < innerHeight && hb.right > 0 && hb.left < innerWidth) steht.push(name(el));
						});
						let an = 0;
						document.getAnimations().forEach(a => {
							const t = a.effect && a.effect.target;
							if (!t || !a.animationName || a.playState !== 'running' || a.effect.getComputedTiming().iterations !== Infinity) return;
							an++;
							const host = t.closest(HOSTS);
							if (!host) return;
							const hb = host.getBoundingClientRect();
							if (hb.bottom < -300 || hb.top > innerHeight + 300) laeuft.push(a.animationName + ' ' + name(t));
						});
						return { steht, laeuft, aus: document.querySelectorAll('.is-loop-off').length, an };
					}, HOSTS);
					let r = await messen();
					// main.js hält die Schleifen erst an, wenn der Browser Luft hat (höchstens 0,6 s später).
					// Ein Treffer zählt deshalb nur, wenn er nach einer weiteren Sekunde noch besteht.
					if (r.steht.length || r.laeuft.length) {
						await page.waitForTimeout(1000);
						r = await messen();
					}
					r.steht.forEach(k => { steht[k] = (steht[k] || 0) + 1; });
					r.laeuft.forEach(k => { laeuft[k] = (laeuft[k] || 0) + 1; });
					maxAus = Math.max(maxAus, r.aus); maxAn = Math.max(maxAn, r.an);
				}
				const s = Object.keys(steht), l = Object.keys(laeuft);
				console.log([pfad, vp.n, 'Halte ' + (halte.length + zurueck.length), 'angehalten max ' + maxAus, 'laufend max ' + maxAn, 'steht ' + s.length, 'läuft ' + l.length, 'Fehler ' + fehler.length].join('\t'));
				s.forEach(k => console.log('\tSTEHT ' + steht[k] + '× ' + k));
				l.forEach(k => console.log('\tLÄUFT ' + laeuft[k] + '× ' + k));
				fehler.slice(0, 4).forEach(k => console.log('\tFEHLER ' + k));
			} catch (e) { console.log(pfad + '\t' + vp.n + '\tABBRUCH ' + String(e).slice(0, 140)); }
			await ctx.close();
		}
	}
	await browser.close();
})();
