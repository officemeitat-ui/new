// Ruhezustand: Was rechnet der Browser, wenn die Seite geladen ist und niemand etwas tut? Zählt 4 Sekunden
// lang Stil-Neuberechnungen, Layout, Zeichnen und Skript-Aufrufe und nennt die Auslöser (meist
// Endlos-Animationen, die nicht im Grafikprozess laufen). Ziel: außerhalb des Seitenkopfs nahe null.
//   node ruhe.js <pfad> [drossel=1] [scrollY=0] [breite=412]
// WAIT=<ms> wartet nach dem Laden länger (Standard 4000; 13000, bis einmalige Start-Animationen vorbei sind).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const BASE = process.env.BASE || 'http://localhost:8890';
const JSDIR = process.env.JSDIR || path.join(__dirname, '..', 'meit', 'assets', 'js');
const pfad = process.argv[2] || '/';
const rate = Number(process.argv[3] || 1);
const sy = Number(process.argv[4] || 0);
const breite = Number(process.argv[5] || 412);
(async () => {
	const browser = await chromium.launch();
	const mobil = breite < 700;
	const ctx = await browser.newContext(mobil ? {
		viewport: { width: breite, height: 823 }, deviceScaleFactor: 1.75, isMobile: true, hasTouch: true,
		userAgent: 'Mozilla/5.0 (Linux; Android 11; moto g power (2022)) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36',
	} : { viewport: { width: breite, height: 900 } });
	const page = await ctx.newPage();
	if (process.env.SRC !== '0') {
		await page.route(/\/assets\/dist\/js\/[a-z0-9-]+\.js/, route => {
			const name = route.request().url().match(/\/dist\/js\/([a-z0-9-]+\.js)/)[1];
			route.fulfill({ contentType: 'application/javascript', body: fs.readFileSync(path.join(JSDIR, name)) });
		});
	}
	await page.addInitScript(() => { try { sessionStorage.setItem('meitIntro', '1'); } catch (e) {} });
	const cdp = await ctx.newCDPSession(page);
	await cdp.send('Emulation.setCPUThrottlingRate', { rate });
	await page.goto(BASE + pfad, { waitUntil: 'load' });
	await page.waitForTimeout(Number(process.env.WAIT || 4000));
	if (sy) { await page.evaluate(y => window.scrollTo(0, y), sy); await page.waitForTimeout(2500); }
	await browser.startTracing(page, { categories: ['devtools.timeline', 'disabled-by-default-devtools.timeline', 'disabled-by-default-devtools.timeline.stack', 'disabled-by-default-devtools.timeline.invalidationTracking'] });
	await page.waitForTimeout(4000);
	const buf = await browser.stopTracing();
	await browser.close();
	const ev = JSON.parse(buf.toString()).traceEvents;
	const namen = {};
	ev.forEach(e => { if (e.name === 'thread_name' && e.args && e.args.name === 'CrRendererMain') namen[e.pid + ':' + e.tid] = 0; });
	ev.forEach(e => { const k = e.pid + ':' + e.tid; if (k in namen && e.ph === 'X') namen[k]++; });
	const haupt = Object.keys(namen).sort((a, b) => namen[b] - namen[a])[0];
	const alle = ev.filter(e => (e.pid + ':' + e.tid) === haupt);
	const mt = alle.filter(e => e.ph === 'X' && e.dur != null);
	const summe = name => mt.filter(e => e.name === name).reduce((s, e) => s + e.dur, 0) / 1000;
	const ult = mt.filter(e => e.name === 'UpdateLayoutTree');
	const el = ult.reduce((s, e) => s + (e.args.elementCount || 0), 0);
	console.log(pfad, 'scrollY', sy, 'Breite', breite, '– 4 s Ruhe: Stil', ult.length + '×', Math.round(summe('UpdateLayoutTree')) + ' ms,', el, 'Elemente; Layout', mt.filter(e => e.name === 'Layout').length + '×', Math.round(summe('Layout')) + ' ms; Paint', Math.round(summe('Paint')) + ' ms; Skript', Math.round(summe('FunctionCall') + summe('EvaluateScript')) + ' ms; Aufgaben gesamt', Math.round(summe('RunTask')) + ' ms');
	const stelle = st => (!st || !st.length) ? '' : st.slice(0, 3).map(f => (f.functionName || '(anonym)') + ' ' + String(f.url || '').replace(/^.*\//, '').replace(/\?.*$/, '') + ':' + f.lineNumber).join(' < ');
	const gruende = {};
	alle.filter(e => e.name === 'StyleRecalcInvalidationTracking').forEach(i => {
		const d = i.args.data || {};
		const k = [d.reason, d.extraData, d.nodeName].filter(Boolean).join(' | ') + (d.stackTrace ? '  ← ' + stelle(d.stackTrace) : '');
		gruende[k] = (gruende[k] || 0) + 1;
	});
	Object.keys(gruende).sort((a, b) => gruende[b] - gruende[a]).slice(0, 14).forEach(k => console.log('   ' + String(gruende[k]).padStart(5) + '× ' + k.slice(0, 250)));
	const gross = {};
	ult.forEach(e => { const k = e.args.elementCount; gross[k] = (gross[k] || 0) + 1; });
	console.log('   Elemente je Berechnung (Anzahl×):', Object.keys(gross).sort((a, b) => gross[b] - gross[a]).slice(0, 8).map(k => k + ' (' + gross[k] + '×)').join(', '));
	const fn = {};
	mt.filter(e => e.name === 'FunctionCall').forEach(e => { const d = e.args.data || {}; const k = (d.functionName || '(anonym)') + ' ' + String(d.url || '').replace(/^.*\//, '').replace(/\?.*$/, '') + ':' + d.lineNumber; fn[k] = (fn[k] || 0) + e.dur / 1000; });
	console.log('   Skript-Aufrufe:', Object.keys(fn).sort((a, b) => fn[b] - fn[a]).slice(0, 6).map(k => k + ' ' + Math.round(fn[k]) + ' ms').join(', '));
})();
