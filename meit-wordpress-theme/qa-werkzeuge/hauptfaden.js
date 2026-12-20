// Seitenaufbau am Handy mit gedrosseltem Prozessor: lange Aufgaben im Hauptfaden (über 50 ms), Stellen
// im Skript, die den Browser zu einer Zwischenberechnung von Stil oder Layout zwingen, und die Auslöser
// großer Stil-Neuberechnungen (ab 300 Elementen).
//   node hauptfaden.js <pfad> [drossel=4] [warten_ms=6000]
// Die ersten zwei Zeilen fassen zusammen (für Vorher/Nachher-Reihen: mehrere Läufe, Median nehmen –
// die langen Aufgaben streuen von Lauf zu Lauf stark, die erzwungenen Berechnungen kaum).
// Die Skripte kommen dabei lesbar aus assets/js (statt verkleinert aus assets/dist), damit die
// Zeilennummern stimmen. JSDIR=<ordner> nimmt sie aus einem anderen Ordner (z. B. den Stand vor einer
// Änderung, zum Vergleich); SRC=0 lässt die Seite, wie sie ausgeliefert wird.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const BASE = process.env.BASE || 'http://localhost:8890';
const JSDIR = process.env.JSDIR || path.join(__dirname, '..', 'meit', 'assets', 'js');
const pfad = process.argv[2] || '/';
const rate = Number(process.argv[3] || 4);
const warten = Number(process.argv[4] || 6000);
const QUELLE = process.env.SRC !== '0';
(async () => {
	const browser = await chromium.launch();
	const ctx = await browser.newContext({
		viewport: { width: 412, height: 823 }, deviceScaleFactor: 1.75, isMobile: true, hasTouch: true,
		userAgent: 'Mozilla/5.0 (Linux; Android 11; moto g power (2022)) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36',
	});
	const page = await ctx.newPage();
	if (QUELLE) {
		await page.route(/\/assets\/dist\/js\/[a-z0-9-]+\.js/, route => {
			const name = route.request().url().match(/\/dist\/js\/([a-z0-9-]+\.js)/)[1];
			route.fulfill({ contentType: 'application/javascript', body: fs.readFileSync(path.join(JSDIR, name)) });
		});
	}
	const cdp = await ctx.newCDPSession(page);
	await cdp.send('Emulation.setCPUThrottlingRate', { rate });
	await browser.startTracing(page, { categories: ['devtools.timeline', 'v8.execute', 'blink.user_timing', 'loading', 'disabled-by-default-devtools.timeline', 'disabled-by-default-devtools.timeline.stack', 'disabled-by-default-devtools.timeline.invalidationTracking'] });
	await page.goto(BASE + pfad, { waitUntil: 'load' });
	await page.waitForTimeout(warten);
	const buf = await browser.stopTracing();
	await browser.close();
	const ev = JSON.parse(buf.toString()).traceEvents;
	const namen = {};
	ev.forEach(e => { if (e.name === 'thread_name' && e.args && e.args.name === 'CrRendererMain') namen[e.pid + ':' + e.tid] = 0; });
	ev.forEach(e => { const k = e.pid + ':' + e.tid; if (k in namen && e.ph === 'X') namen[k]++; });
	const haupt = Object.keys(namen).sort((a, b) => namen[b] - namen[a])[0];
	const alle = ev.filter(e => (e.pid + ':' + e.tid) === haupt);
	const mt = alle.filter(e => e.ph === 'X' && e.dur != null);
	const nav = alle.find(e => e.name === 'navigationStart') || mt[0];
	const t0 = nav.ts;
	const ms = x => Math.round(x / 1000);
	const stelle = st => {
		if (!st || !st.length) return '';
		return st.slice(0, 3).map(f => (f.functionName || '(anonym)') + ' ' + String(f.url || '').replace(/^.*\//, '').replace(/\?.*$/, '') + ':' + f.lineNumber).join(' < ');
	};
	const tasks = mt.filter(e => e.name === 'RunTask' && e.dur >= 50000).sort((a, b) => a.ts - b.ts);
	let tbt = 0;
	tasks.forEach(t => { tbt += t.dur / 1000 - 50; });
	console.log(pfad, 'Drossel', rate, '– lange Aufgaben:', tasks.length, 'Summe über 50 ms:', Math.round(tbt), 'ms');
	// Kennzahlen, die weniger vom Zufall abhängen als die langen Aufgaben: was Skripte dem Browser an
	// Zwischenberechnungen abverlangen, und die großen Stil-Neuberechnungen (ab 300 Elementen).
	const mitStapel = e => !!(e.args && e.args.beginData && e.args.beginData.stackTrace && e.args.beginData.stackTrace.length);
	const zahl = l => l.length + '× ' + Math.round(l.reduce((s, e) => s + e.dur, 0) / 1000) + ' ms';
	console.log('   Aus Skripten erzwungen: Stil', zahl(mt.filter(e => e.name === 'UpdateLayoutTree' && mitStapel(e))) + ', Layout',
		zahl(mt.filter(e => e.name === 'Layout' && mitStapel(e))) + '; große Stil-Neuberechnungen:',
		zahl(mt.filter(e => e.name === 'UpdateLayoutTree' && e.args && e.args.elementCount >= 300)));
	// Alle erzwungenen Stil-/Layout-Berechnungen (mit Aufrufstelle), auch außerhalb langer Aufgaben
	console.log('\n-- Erzwungene Berechnungen aus Skripten (ab 3 ms)');
	mt.filter(e => (e.name === 'UpdateLayoutTree' || e.name === 'Layout') && e.dur >= 3000).forEach(e => {
		const st = (e.args.beginData && e.args.beginData.stackTrace) || null;
		if (!st) return;
		const info = e.name === 'Layout' ? 'dirty ' + e.args.beginData.dirtyObjects + '/' + e.args.beginData.totalObjects : 'Elemente ' + e.args.elementCount;
		console.log('  ' + String(ms(e.ts - t0)).padStart(5), String(ms(e.dur)).padStart(4) + ' ms', e.name.padEnd(16), info.padEnd(18), stelle(st));
	});
	console.log('\n-- Große Stil-Neuberechnungen (ab 300 Elemente) und ihre Auslöser');
	const inval = alle.filter(e => e.name === 'StyleRecalcInvalidationTracking' || e.name === 'ScheduleStyleRecalculation');
	let letzte = 0;
	mt.filter(e => e.name === 'UpdateLayoutTree').sort((a, b) => a.ts - b.ts).forEach(e => {
		const vor = inval.filter(i => i.ts > letzte && i.ts <= e.ts);
		letzte = e.ts;
		if ((e.args.elementCount || 0) < 300) return;
		console.log('  ' + String(ms(e.ts - t0)).padStart(5), String(ms(e.dur)).padStart(4) + ' ms Elemente', e.args.elementCount);
		const gruende = {};
		vor.forEach(i => {
			const d = i.args.data || {};
			if (i.name !== 'StyleRecalcInvalidationTracking') return;
			const k = [d.reason, d.extraData, d.nodeName].filter(Boolean).join(' | ') + (d.stackTrace ? '  ← ' + stelle(d.stackTrace) : '');
			gruende[k] = (gruende[k] || 0) + 1;
		});
		Object.keys(gruende).sort((a, b) => gruende[b] - gruende[a]).slice(0, 8).forEach(k => console.log('         ' + String(gruende[k]).padStart(5) + '× ' + k.slice(0, 230)));
	});
	console.log('\n-- Lange Aufgaben');
	tasks.forEach(t => {
		const kinder = mt.filter(e => e !== t && e.ts >= t.ts && e.ts + e.dur <= t.ts + t.dur && e.dur >= 4000 && /EvaluateScript|FunctionCall|UpdateLayoutTree|^Layout$|Paint$|PrePaint|TimerFire|FireAnimationFrame|EventDispatch|FireIdleCallback|ParseHTML|IntersectionObserver/.test(e.name));
		const teile = kinder.sort((a, b) => a.ts - b.ts).map(k => {
			const d = (k.args && (k.args.data || k.args.beginData)) || {};
			let info = '';
			if (d.functionName || d.url) info = ' ' + (d.functionName || '') + '@' + String(d.url || '').replace(/^.*\//, '').replace(/\?.*$/, '') + (d.lineNumber != null ? ':' + d.lineNumber : '');
			if (k.name === 'UpdateLayoutTree') info = ' ' + k.args.elementCount;
			if (k.name === 'EventDispatch') info = ' ' + d.type;
			return k.name + info + ' ' + ms(k.dur);
		});
		console.log('  ' + String(ms(t.ts - t0)).padStart(5), String(ms(t.dur)).padStart(4) + ' ms:', teile.join(', '));
	});
})();
