/*
 * Startseite: Höhenlinien um das ganze Logo. Innen folgen sie seinem Umriss, nach außen werden sie zu Gelände.
 * Rastet der Strich im Logo ein, läuft einmal eine Lichtwelle nach außen; danach wandern die Linien nur sehr langsam.
 * Ohne Effekte (Schalter der Website, reduzierte Bewegung) stehen sie still.
 */
(function () {
	var cv = document.querySelector('.linien'), hero = cv && cv.closest('.hero'), logo = hero && hero.querySelector('.kopf');
	if (!logo || !cv.getContext || !window.ResizeObserver) { return; }
	var ctx = cv.getContext('2d'), html = document.documentElement;
	var ruhe = matchMedia('(prefers-reduced-motion: reduce)');
	var istRuhig = function () { return !html.classList.contains('fx') || ruhe.matches; };
	var ruhig = istRuhig();
	var N = 220, W, H, cx, cy, s, ringe = [], farbe, welle, start = performance.now(), klick = start + 1500, maus = { x: 0, y: 0, a: 0, z: 0 }, sicht = true, letzte = 0, laeuft = false;

	// Abstand zum Umriss des Logos (Kreis und Schriftblock, weich verbunden), in Pixeln
	function abstand(x, y) {
		var a = Math.hypot(x, y) - 259 * s;
		var dx = Math.max(Math.abs(x - 245 * s) - 285 * s, 0), dy = Math.max(Math.abs(y - 8 * s) - 118 * s, 0), b = Math.hypot(dx, dy);
		var k = 150 * s, h = Math.max(k - Math.abs(a - b), 0) / k;
		return Math.min(a, b) - h * h * k * 0.25;
	}
	function messen() {
		var r = hero.getBoundingClientRect(), l = logo.getBoundingClientRect(), dpr = Math.min(window.devicePixelRatio || 1, 2);
		W = r.width; H = r.height; cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr); ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		s = l.width / 800; cx = l.left - r.left + 270 * s; cy = l.top - r.top + 326 * s;
		cv.style.setProperty('--logo-oben', Math.round(l.top - r.top) + 'px');
		ringe = [];
		var weit = Math.hypot(Math.max(cx, W - cx), Math.max(cy, H - cy)) + 120, d = 34 + 40 * s, schritt = 15 + 9 * s, i;
		for (i = 0; d < weit; i++) {
			var p = [];
			for (var j = 0; j < N; j++) {
				var w = j / N * Math.PI * 2, c = Math.cos(w), q = Math.sin(w), lo = 0, hi = weit * 1.6;
				for (var n = 0; n < 18; n++) { var m = (lo + hi) / 2; if (abstand(m * c, m * q) < d) { lo = m; } else { hi = m; } }
				p.push(lo * c, lo * q);
			}
			ringe.push({ d: d, p: p, haupt: i % 5 === 4 });
			d += schritt; schritt *= 1.035;
		}
		farben();
	}
	function farben() {
		var c = getComputedStyle(hero); farbe = c.getPropertyValue('--linie').trim(); welle = c.getPropertyValue('--welle').trim();
	}
	function weg(ring, t) {
		var p = ring.p, a = Math.max(0, Math.min(1, (ring.d - 34 - 40 * s) / 400)), o = [], i, x, y;
		a = a * a * (3 - 2 * a) * 74;
		for (i = 0; i < p.length; i += 2) {
			x = p[i]; y = p[i + 1];
			o.push(
				cx + x + a * (Math.sin(y * 0.0074 + 1.3 + t * 0.11) + 0.55 * Math.sin(x * 0.0061 - y * 0.0088 + 4 - t * 0.08)),
				cy + y + a * (Math.sin(x * 0.0069 + 0.4 - t * 0.09) + 0.55 * Math.sin(x * 0.0092 + y * 0.0057 + 2.2 + t * 0.07))
			);
		}
		var g = new Path2D(), n = o.length, mx = (o[n - 2] + o[0]) / 2, my = (o[n - 1] + o[1]) / 2;
		g.moveTo(mx, my);
		for (i = 0; i < n; i += 2) { g.quadraticCurveTo(o[i], o[i + 1], (o[i] + o[(i + 2) % n]) / 2, (o[i + 1] + o[(i + 3) % n]) / 2); }
		g.closePath();
		return g;
	}
	function malen(jetzt) {
		var t = ruhig ? 0 : (jetzt - start) / 1000, seit = (jetzt - klick) / 1000, front = ruhig ? 1e5 : seit * 620, i, r;
		ctx.clearRect(0, 0, W, H);
		var m = null;
		if (maus.a > 0.01) {
			m = ctx.createRadialGradient(maus.x, maus.y, 0, maus.x, maus.y, 230);
			m.addColorStop(0, 'rgba(' + welle + ',' + 0.75 * maus.a + ')'); m.addColorStop(1, 'rgba(' + welle + ',0)');
		}
		for (i = 0; i < ringe.length; i++) {
			r = ringe[i];
			var g = weg(r, t), an = Math.max(0, Math.min(1, (front - r.d) / 160)), blitz = ruhig ? 0 : Math.exp(-Math.pow((front - r.d - 60) / 110, 2)) * Math.max(0, 1 - r.d / 1500);
			var auf = ruhig ? 1 : Math.max(0, Math.min(1, t * 1.6 - i * 0.03));
			ctx.lineWidth = r.haupt ? 1.5 : 1;
			ctx.strokeStyle = 'rgba(' + farbe + ',' + auf * (0.13 + an * (r.haupt ? 0.42 : 0.2)) + ')'; ctx.stroke(g);
			if (blitz > 0.02) { ctx.lineWidth = 1 + blitz * 1.6; ctx.strokeStyle = 'rgba(' + welle + ',' + blitz + ')'; ctx.stroke(g); }
			if (m) { ctx.lineWidth = r.haupt ? 1.7 : 1.2; ctx.strokeStyle = m; ctx.stroke(g); }
		}
	}
	function lauf(jetzt) {
		if (!sicht || ruhig || document.hidden) { laeuft = false; return; }
		// In Ruhe reichen 30 Bilder je Sekunde
		if ((klick < Infinity && jetzt - klick < 3500) || maus.a > 0.01 || jetzt - letzte > 32) { maus.a += (maus.z - maus.a) * 0.12; malen(jetzt); letzte = jetzt; }
		requestAnimationFrame(lauf);
	}
	function los() { if (!laeuft && !ruhig) { laeuft = true; requestAnimationFrame(lauf); } }
	messen(); malen(performance.now());
	new ResizeObserver(function () { messen(); malen(performance.now()); }).observe(hero);
	// Helle und dunkle Ansicht, Effekte an und aus
	new MutationObserver(function () {
		var neu = istRuhig();
		farben();
		if (neu !== ruhig) { ruhig = neu; los(); }
		malen(performance.now());
	}).observe(html, { attributes: true, attributeFilter: ['data-scheme', 'class'] });
	// Liegt das Logo noch unter dem Bildrand, warten Logo und Welle, bis es zu sehen ist
	var l = logo.getBoundingClientRect();
	if (!ruhig && l.top + l.height * 0.6 > window.innerHeight) {
		klick = Infinity;
		hero.classList.add('kopf-wartet');
		new IntersectionObserver(function (e, io) {
			if (!e[e.length - 1].isIntersecting) { return; }
			io.disconnect(); hero.classList.remove('kopf-wartet'); klick = performance.now() + 1100; los();
		}, { threshold: 0.6 }).observe(logo);
	}
	if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
		hero.addEventListener('pointermove', function (e) { var r = hero.getBoundingClientRect(); maus.x = e.clientX - r.left; maus.y = e.clientY - r.top; maus.z = 1; }, { passive: true });
		hero.addEventListener('pointerleave', function () { maus.z = 0; });
	}
	new IntersectionObserver(function (e) { sicht = e[e.length - 1].isIntersecting; los(); }).observe(cv);
	document.addEventListener('visibilitychange', los);
	los();
})();
