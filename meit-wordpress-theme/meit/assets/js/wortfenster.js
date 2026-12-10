/**
 * ME-IT Wort-Fenster: Foto im Riesenwort, beim Scrollen fliegt die Kamera durch einen Buchstaben ins Foto.
 *
 * Ablauf (Fortschritt p = 0 … 1, während der Abschnitt stehen bleibt):
 *   0,00–0,08  Wort steht
 *   0,08–0,58  Flug: Die Wort-Maske wird um den Punkt vergrößert, an dem der Strich am dicksten ist
 *              (aus der Schrift berechnet, klappt also mit jedem Wort); der Punkt wandert dabei zur Mitte
 *              Jeder Buchstabe ist ein eigenes Element: Browser zeichnen sehr große Textzeilen in Masken
 *              nicht mehr (Chrome ab rund 32 000 Pixel Breite). Buchstaben außerhalb des Bildschirms
 *              werden ausgeblendet, und ein Kreis im dicksten Strich deckt am Ende sicher alles ab.
 *   0,30–0,48  Zeile oben (Bereich und Leitsatz) blendet aus
 *   0,50–0,60  das echte Foto blendet über (danach ist sicher alles bedeckt)
 *   0,60–0,78  Überschrift, Text und Knopf kommen herein
 * Ohne JavaScript, bei „Bewegung reduzieren“ oder ausgeschalteten Animationen bleibt die
 * statische Fassung stehen (Foto mit Text, siehe wortfenster.css).
 */
(function () {
	'use strict';

	var roots = document.querySelectorAll('[data-meit-wf]');
	if (!roots.length) {
		return;
	}
	var html = document.documentElement;
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
	if (reduce.matches || !html.classList.contains('fx') || html.classList.contains('fx-off') || !('IntersectionObserver' in window) || !window.requestAnimationFrame) {
		return;
	}
	var testCanvas = document.createElement('canvas');
	var testCtx = testCanvas.getContext ? testCanvas.getContext('2d') : null;
	if (!testCtx) {
		return;
	}
	// Engere Laufweite wie bei den Überschriften – nur, wenn die Leinwand sie auch kann
	// (sonst läge der berechnete Punkt neben dem Strich).
	var LS = 'letterSpacing' in testCtx ? -0.03 : 0;

	var SVGNS = 'http://www.w3.org/2000/svg';

	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function seg(p, a, b) { return clamp((p - a) / (b - a), 0, 1); }
	function smooth(t) { return t * t * (3 - 2 * t); }

	/**
	 * Dickste Stelle im Wort: Wort in eine kleine Leinwand zeichnen, für jeden Schriftpunkt den Abstand zum
	 * nächsten leeren Punkt bestimmen (Chamfer-Abstand) und den größten Wert nehmen.
	 * Liefert Mittelpunkt und Radius in Bildschirm-Pixeln.
	 */
	function thickest(text, font, fs, W, H, baseline, ls) {
		var k = Math.min(1, 520 / W);
		var cw = Math.max(8, Math.round(W * k));
		var ch = Math.max(8, Math.round(H * k));
		var cv = document.createElement('canvas');
		cv.width = cw;
		cv.height = ch;
		var ctx = cv.getContext('2d');
		ctx.font = font.replace('{fs}', (fs * k).toFixed(2) + 'px');
		if (ls) { ctx.letterSpacing = (ls * fs * k).toFixed(2) + 'px'; }
		ctx.textAlign = 'center';
		ctx.textBaseline = 'alphabetic';
		ctx.fillStyle = '#000';
		ctx.fillText(text, cw / 2, baseline * k);
		var px = ctx.getImageData(0, 0, cw, ch).data;
		var n = cw * ch;
		var d = new Float32Array(n);
		var i, x, y, v;
		for (i = 0; i < n; i++) {
			d[i] = px[i * 4 + 3] > 127 ? 1e6 : 0;
		}
		var D = 1.4142;
		for (y = 0; y < ch; y++) {
			for (x = 0; x < cw; x++) {
				i = y * cw + x;
				if (!d[i]) { continue; }
				v = d[i];
				v = Math.min(v, x > 0 ? d[i - 1] + 1 : 1, y > 0 ? d[i - cw] + 1 : 1,
					x > 0 && y > 0 ? d[i - cw - 1] + D : D, x < cw - 1 && y > 0 ? d[i - cw + 1] + D : D);
				d[i] = v;
			}
		}
		var best = -1, bx = cw / 2, by = ch / 2, score, cx = cw / 2, cy = ch / 2;
		for (y = ch - 1; y >= 0; y--) {
			for (x = cw - 1; x >= 0; x--) {
				i = y * cw + x;
				if (!d[i]) { continue; }
				v = d[i];
				v = Math.min(v, x < cw - 1 ? d[i + 1] + 1 : 1, y < ch - 1 ? d[i + cw] + 1 : 1,
					x < cw - 1 && y < ch - 1 ? d[i + cw + 1] + D : D, x > 0 && y < ch - 1 ? d[i + cw - 1] + D : D);
				d[i] = v;
				// Bei gleich dicken Stellen die nehmen, die näher an der Mitte liegt.
				score = v - 0.004 * (Math.abs(x - cx) + Math.abs(y - cy));
				if (score > best) { best = score; bx = x; by = y; }
			}
		}
		var r = best > 0 ? d[by * cw + bx] : 0;
		return { x: bx / k, y: by / k, r: Math.max(1, r / k) };
	}

	Array.prototype.forEach.call(roots, function (root) {
		var stage = root.querySelector('[data-wf-stage]');
		var svg = root.querySelector('[data-wf-svg]');
		var mask = root.querySelector('[data-wf-mask]');
		var mrect = root.querySelector('[data-wf-mrect]');
		var zoom = root.querySelector('[data-wf-zoom]');
		var word = root.querySelector('[data-wf-word]');
		var pic = root.querySelector('[data-wf-pic]');
		if (!stage || !svg || !mask || !mrect || !zoom || !word || !pic) {
			return;
		}

		var W = 0, H = 0, ox = 0, oy = 0, sMax = 1, rDisk = 1, reach = 1, ready = false, ticking = false, visible = false, lastP = -1;
		var parts = [];
		var disk = document.createElementNS(SVGNS, 'circle');
		disk.setAttribute('fill', '#fff');
		zoom.appendChild(disk);

		// Wort in einzelne Buchstaben zerlegen (Positionen aus dem fertig gesetzten Wort, inkl. Unterschneidung).
		function split(fs) {
			parts.forEach(function (q) { if (q.el.parentNode) { q.el.parentNode.removeChild(q.el); } });
			parts = [];
			var txt = word.textContent;
			var n = word.getNumberOfChars();
			try {
				for (var i = 0; i < n; i++) {
					var code = txt.charCodeAt(i);
					if (code >= 0xDC00 && code <= 0xDFFF) { continue; }
					var ch = txt.charAt(i) + (code >= 0xD800 && code <= 0xDBFF ? txt.charAt(i + 1) : '');
					if (!ch.trim()) { continue; }
					var pos = word.getStartPositionOfChar(i);
					var ext = word.getExtentOfChar(i);
					var t = document.createElementNS(SVGNS, 'text');
					t.setAttribute('class', 'meit-wf__word');
					t.setAttribute('fill', '#fff');
					t.setAttribute('font-size', fs.toFixed(2));
					t.setAttribute('x', pos.x.toFixed(2));
					t.setAttribute('y', pos.y.toFixed(2));
					t.textContent = ch;
					zoom.insertBefore(t, disk);
					parts.push({ el: t, x: ext.x, y: ext.y, w: ext.width, h: ext.height, on: true });
				}
			} catch (err) {
				parts.forEach(function (q) { if (q.el.parentNode) { q.el.parentNode.removeChild(q.el); } });
				parts = [];
			}
			// Hat das Zerlegen geklappt, zeichnet nur noch die Buchstaben-Fassung.
			word.setAttribute('visibility', parts.length ? 'hidden' : 'visible');
		}

		root.classList.add('is-wf-live');

		function layout() {
			W = stage.clientWidth;
			H = stage.clientHeight;
			if (!W || !H) { return; }
			svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
			[mask, mrect].forEach(function (el) {
				el.setAttribute('x', -10); el.setAttribute('y', -10);
				el.setAttribute('width', W + 20); el.setAttribute('height', H + 20);
			});
			pic.setAttribute('x', 0); pic.setAttribute('y', 0);
			pic.setAttribute('width', W); pic.setAttribute('height', H);

			// Schriftgröße: Das Wort füllt gut vier Fünftel der Breite, ist aber nie höher als 60 % der Bühne.
			var cs = window.getComputedStyle(word);
			var family = cs.fontFamily;
			var weight = cs.fontWeight;
			word.setAttribute('visibility', 'visible');
			word.setAttribute('font-size', '100');
			word.setAttribute('letter-spacing', String(LS * 100));
			word.setAttribute('x', String(W / 2));
			word.setAttribute('y', String(H / 2));
			var len = word.getComputedTextLength() || 300;
			var fs = Math.min(100 * W * (W < 700 ? 0.9 : 0.82) / len, H * 0.6);
			// Grundlinie so, dass die Großbuchstaben-Höhe (~0,7 × Schriftgröße) mittig sitzt.
			var base = H / 2 + fs * 0.35;
			word.setAttribute('font-size', fs.toFixed(2));
			word.setAttribute('letter-spacing', (LS * fs).toFixed(2));
			word.setAttribute('y', base.toFixed(2));

			var t = thickest(word.textContent, weight + ' {fs} ' + family, fs, W, H, base, LS);
			ox = t.x;
			oy = t.y;
			split(fs);
			// Kreis im dicksten Strich (sicher innerhalb des Buchstabens). Am Ende des Flugs bedeckt er allein den
			// ganzen Bildschirm – gemessen von der Bildschirmmitte, wohin der Punkt während des Flugs wandert.
			rDisk = t.r * 0.85;
			disk.setAttribute('cx', ox.toFixed(2));
			disk.setAttribute('cy', oy.toFixed(2));
			disk.setAttribute('r', rDisk.toFixed(2));
			reach = Math.sqrt(W * W + H * H) / 2 + 8;
			sMax = clamp(reach / rDisk * 1.03, 2, 800);
			ready = true;
			lastP = -1;
			render();
		}

		function progress() {
			var r = root.getBoundingClientRect();
			var total = root.offsetHeight - H;
			return total > 0 ? clamp(-r.top / total, 0, 1) : 0;
		}

		function render() {
			ticking = false;
			if (!ready) { return; }
			var p = progress();
			if (Math.abs(p - lastP) < 0.0004) { return; }
			lastP = p;

			var e = smooth(seg(p, 0.08, 0.58));
			var s = Math.exp(Math.log(sMax) * e);
			var px = ox + (W / 2 - ox) * e;
			var py = oy + (H / 2 - oy) * e;
			zoom.setAttribute('transform', 'translate(' + px.toFixed(2) + ' ' + py.toFixed(2) + ') scale(' + s.toFixed(4) + ') translate(' + (-ox).toFixed(2) + ' ' + (-oy).toFixed(2) + ')');

			// Nur Buchstaben zeichnen, die (fast) im Bild sind; deckt der Kreis alles ab, keinen mehr.
			var covered = rDisk * s >= reach;
			parts.forEach(function (q) {
				var x0 = px + (q.x - ox) * s, y0 = py + (q.y - oy) * s;
				var on = !covered && x0 + q.w * s > -W * 0.5 && x0 < W * 1.5 && y0 + q.h * s > -H * 0.5 && y0 < H * 1.5;
				if (on !== q.on) {
					q.on = on;
					q.el.style.display = on ? '' : 'none';
				}
			});

			// Das Foto selbst rückt leicht nach (1,12 → 1), am Überblenden steht es genau wie das echte Foto.
			var k = 1.12 - 0.12 * seg(p, 0, 0.5);
			pic.setAttribute('transform', 'translate(' + (W / 2) + ' ' + (H / 2) + ') scale(' + k.toFixed(4) + ') translate(' + (-W / 2) + ' ' + (-H / 2) + ')');
			// Auf dunklem Grund das Foto im Wort aufhellen (--wf-boost aus dem Stylesheet), bis zum Überblenden zurück auf normal.
			var boost = parseFloat(window.getComputedStyle(root).getPropertyValue('--wf-boost')) || 0;
			var b = 1 + boost * (1 - seg(p, 0.25, 0.5));
			pic.style.filter = b > 1.001 ? 'brightness(' + b.toFixed(3) + ')' : '';

			root.style.setProperty('--wf-bar', (1 - seg(p, 0.3, 0.48)).toFixed(3));
			root.style.setProperty('--wf-photo', seg(p, 0.5, 0.6).toFixed(3));
			root.style.setProperty('--wf-in', smooth(seg(p, 0.6, 0.78)).toFixed(3));
			root.classList.toggle('is-wf-open', p >= 0.6);
		}

		function onScroll() {
			if (visible && !ticking) {
				ticking = true;
				window.requestAnimationFrame(render);
			}
		}

		var io = new IntersectionObserver(function (entries) {
			visible = entries[0].isIntersecting;
			if (visible) { onScroll(); }
		}, { rootMargin: '200px 0px' });
		io.observe(root);

		window.addEventListener('scroll', onScroll, { passive: true });
		var rt = 0, lastW = 0;
		window.addEventListener('resize', function () {
			clearTimeout(rt);
			rt = setTimeout(function () {
				// Handy: Die Adressleiste ändert nur die Höhe – dann reicht neu zeichnen.
				if (stage.clientWidth === lastW && Math.abs(stage.clientHeight - H) < 120) { lastP = -1; render(); return; }
				lastW = stage.clientWidth;
				layout();
			}, 150);
		});

		// Bei „Bewegung reduzieren“ (jetzt eingeschaltet) oder Animationen-aus: statische Fassung.
		function stop() {
			root.classList.remove('is-wf-live', 'is-wf-open');
			['--wf-bar', '--wf-photo', '--wf-in'].forEach(function (v) { root.style.removeProperty(v); });
			pic.style.filter = '';
			ready = false;
			io.disconnect();
		}
		if (reduce.addEventListener) { reduce.addEventListener('change', function (m) { if (m.matches) { stop(); } }); }
		new MutationObserver(function () {
			if (html.classList.contains('fx-off') || !html.classList.contains('fx')) { stop(); }
		}).observe(html, { attributes: true, attributeFilter: ['class'] });

		var go = function () { lastW = stage.clientWidth; layout(); };
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(go, go);
			// Falls die Display-Schrift erst später kommt: neu vermessen.
			document.fonts.addEventListener && document.fonts.addEventListener('loadingdone', function () { if (ready) { layout(); } });
		} else {
			go();
		}
	});
}());
