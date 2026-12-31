/*!
 * ME-IT – Startbild beim ersten Besuch der Startseite (seit 2.62.0).
 *
 * Ein Schwarm aus Teilchen formt das Original-Logo, am Ende steht die unveränderte Logo-Datei scharf da.
 * HTML: header.php, Aussehen: main.css („Startbild“). Das Skript lädt nur, wenn <html class="intro"> gesetzt ist
 * (inc/setup.php): einmal pro Sitzung, nur auf der Startseite, nie bei „Bewegung reduzieren“.
 *
 * - Öffnen: Klick/Tipp irgendwo, Taste, Scrollen – oder nach 6 Sekunden von selbst.
 * - Fällt das Skript aus, verschwindet das Startbild sofort (onerror) bzw. spätestens nach 7 Sekunden (main.css).
 * - Die Teilchen werden aus dem Logo-Bild gelesen, keine weiteren Daten, kein fremder Server.
 */
(function () {
	'use strict';

	var html = document.documentElement;
	var OEFFNET = 6; // Sekunden bis zum Öffnen von selbst
	var box, cv, x, logo, balken, fuell, knopf;
	var W, H, dpr, nacht, P = [], LB, bildchen, schritt = 1, traege = 0, letzt = 0;
	var t0 = 0, klick = 0, fertig = false;

	function weich(u) { u = u < 0 ? 0 : u > 1 ? 1 : u; return u * u * (3 - 2 * u); }
	function flug(u) { u = u < 0 ? 0 : u > 1 ? 1 : u; return u < 0.5 ? 4 * u * u * u : 1 - Math.pow(-2 * u + 2, 3) / 2; }

	// Punkte direkt aus dem Original-Logo lesen (Tag- oder Nachtfassung), mit seinen echten Farben
	function laden() {
		var z = Math.random, lh, raster, k, y, d, i, j, q, g, nr = 0;
		P = [];
		LB = logo.offsetWidth; lh = logo.offsetHeight; raster = Math.max(1.6, LB / 190);
		k = document.createElement('canvas'); k.width = Math.round(LB / raster); k.height = Math.round(lh / raster);
		y = k.getContext('2d', { willReadFrequently: true });
		y.imageSmoothingQuality = 'high';
		y.drawImage(bildchen, 0, 0, k.width, k.height);
		d = y.getImageData(0, 0, k.width, k.height).data;
		for (j = 0; j < k.height; j++) {
			for (i = 0; i < k.width; i++) {
				q = (j * k.width + i) * 4;
				if (d[q + 3] < 90) { continue; }
				g = [d[q], d[q + 1], d[q + 2]].map(function (v) { return Math.round(v / 24) * 24; });
				P.push(teil((i + 0.5) * raster - LB / 2, (j + 0.5) * raster - lh / 2, 'rgb(' + g + ')', d[q + 3] / 255, raster * 0.86));
			}
		}
		for (nr = 0; nr < 170; nr++) { // einzelne Teilchen kreisen weiter um das Logo
			i = z() * 6.283; j = 0.62 + z() * 0.34;
			q = teil(Math.cos(i) * LB * j, Math.sin(i) * LB * j * 0.8, z() > 0.93 ? (nacht ? '#ffb05c' : '#e87716') : '#19c9d0', 0.28 + z() * 0.3, 1.8);
			q.frei = i; q.bahn = j; P.push(q);
		}
		P.sort(function (a, b) { return a.f < b.f ? -1 : a.f > b.f ? 1 : a.d - b.d; });
	}
	function teil(px, py, f, s, g) {
		var z = Math.random;
		return { x: px, y: py, f: f, s: s, g: g, a: z() * 6.283, r: 0.35 + z() * 0.9, h: z() * 2 - 1, v: 0.5 + z(), d: z(), k: z() };
	}

	function groesse() {
		W = box.clientWidth; H = box.clientHeight; dpr = Math.min(1.5, window.devicePixelRatio || 1); // Teilchen brauchen keine volle Auflösung, das scharfe Logo ist ein Bild
		cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
	}

	function male(t, auf) {
		var cx = W / 2, cy = H * 0.425, k = flug(auf), da = Math.min(1, t * 2.5), scharf = weich((t - 2.3) / 0.5) * (auf ? 0 : 1);
		var dreh = Math.sin(t * 1.35) * 0.5 * (1 - weich((t - 0.9) / 1.4)), cs = Math.cos(dreh), sn = Math.sin(dreh); // Schwarm dreht sich ein, das Logo steht gerade
		var i, p, e, w, X, Y, Z, px, py, s, pr, al, g, alt = '';
		x.setTransform(dpr, 0, 0, dpr, 0, 0);
		x.globalAlpha = 1;
		x.clearRect(0, 0, W, H);
		// Ring leuchtet einmal auf, wie eingeschaltet, und bleibt dann ganz leicht an
		s = scharf * (0.16 + 0.6 * Math.exp(-Math.pow((t - 2.95) / 0.4, 2)));
		if (s > 0.02) {
			w = LB * 0.309; X = cx - LB * 0.168; Y = cy + LB * 0.0325;
			g = x.createRadialGradient(X, Y, w * 0.72, X, Y, w * 1.3);
			g.addColorStop(0, 'rgba(25,201,208,0)'); g.addColorStop(0.48, 'rgba(25,201,208,1)'); g.addColorStop(1, 'rgba(25,201,208,0)');
			x.globalAlpha = s; x.strokeStyle = g; x.lineWidth = w * 0.58; x.lineCap = 'butt';
			x.beginPath(); x.arc(X, Y, w * 1.01, 0.92, 5.42); x.stroke();
		}
		for (i = 0; i < P.length; i += schritt) {
			p = P[i];
			if (p.frei !== undefined) { w = p.frei + t * 0.12 * p.v; p.x = Math.cos(w) * LB * p.bahn; p.y = Math.sin(w) * LB * p.bahn * 0.8; }
			else if (scharf > 0.99) { continue; }
			e = flug((t - 0.1 - p.d * 0.65 - (p.x / LB + 0.5) * 0.35) / 1.25);
			px = p.x * cs; Z = -p.x * sn; py = p.y;
			if (e < 1) { // Schwarm: Bahnen um die Mitte
				w = p.a + t * p.v * 0.9;
				X = Math.cos(w) * p.r * W * 0.55; Y = p.h * H * 0.42 + Math.sin(w * 1.3) * 40; Z = Z * e + Math.sin(w) * p.r * 160 * (1 - e);
				px = X + (px - X) * e; py = Y + (py - Y) * e;
			}
			if (k) { s = 1 + k * (2.2 + p.k * 6); w = k * 90 * (p.k - 0.5); px = px * s + Math.cos(p.a) * w; py = py * s + Math.sin(p.a) * w; }
			al = (0.7 * (1 - e) + p.s * e) * (1 - k) * da * (p.frei === undefined ? 1 - scharf : 1);
			if (al < 0.03) { continue; }
			pr = 620 / (620 - Z);
			g = (2.1 * (1 - e) + p.g * e) * pr * (1 + k * 1.2) * (schritt > 1 ? 1.35 : 1);
			if (p.f !== alt) { x.fillStyle = alt = p.f; }
			x.globalAlpha = al;
			x.fillRect(cx + px * pr - g / 2, cy + py * pr - g / 2, g, g);
		}
		logo.style.opacity = scharf;
	}

	function bild(t, z) {
		var a = z < 0 ? 0 : Math.min(1, z), da = weich((t - 2.35) / 0.35), u = weich((a - 0.12) / 0.88), r = Math.hypot(W, H) * 0.62 * u, maske;
		male(t, a);
		fuell.style.transform = 'scaleX(' + weich(t / 2.3) + ')';
		balken.style.opacity = 1 - da;
		knopf.style.opacity = da * (1 - weich(a * 3));
		knopf.style.transform = 'scaleX(' + (0.9 + 0.1 * da) + ')';
		if (u) {
			maske = 'radial-gradient(circle at 50% 42.5%,transparent ' + r + 'px,#000 ' + (r + 60) + 'px)';
			box.style.webkitMaskImage = maske;
			box.style.maskImage = maske;
		}
	}

	function ende() {
		fertig = true;
		['wheel', 'touchmove', 'keydown', 'resize'].forEach(function (n) { window.removeEventListener(n, n === 'resize' ? groesse : oeffnen); });
		box.parentNode.removeChild(box);
		html.classList.remove('intro', 'intro-auf');
		P = [];
	}

	function oeffnen() { if (!klick) { klick = performance.now(); html.classList.add('intro-auf'); box.style.pointerEvents = 'none'; } }

	function lauf(j) {
		var t, z, vor;
		if (fertig) { return; }
		if (!t0) { t0 = j; }
		t = (j - t0) / 1000;
		if (!klick && t > OEFFNET) { oeffnen(); }
		z = klick ? (performance.now() - klick) / 1000 : -1;
		if (z >= 1) { ende(); return; }
		vor = performance.now();
		bild(t, z);
		// Schwächere Geräte: bei langen Bildern oder großen Abständen nur jedes zweite Teilchen
		if (schritt === 1 && (performance.now() - vor > 9 || (letzt && j - letzt > 45)) && ++traege > 3) { schritt = 2; }
		letzt = j;
		requestAnimationFrame(lauf);
	}

	function los() {
		box = document.querySelector('.meit-intro');
		if (!box || !html.classList.contains('intro')) { return; }
		cv = box.querySelector('canvas'); x = cv && cv.getContext('2d');
		if (!x) { return; }
		logo = box.querySelector('.meit-intro__logo'); balken = box.querySelector('.meit-intro__bar'); fuell = balken.firstElementChild; knopf = box.querySelector('.meit-intro__knopf');
		box.classList.add('laeuft');
		nacht = html.getAttribute('data-scheme') === 'dark';
		bildchen = logo.querySelectorAll('img')[nacht ? 1 : 0] || logo.querySelector('img');
		logo.style.opacity = 0; bildchen.loading = 'eager';
		if (bildchen.complete && bildchen.naturalWidth) { start(); } else { bildchen.onload = start; bildchen.onerror = ende; }
	}

	function start() {
		laden(); groesse();
		box.addEventListener('click', oeffnen);
		window.addEventListener('wheel', oeffnen, { passive: true });
		window.addEventListener('touchmove', oeffnen, { passive: true });
		window.addEventListener('keydown', oeffnen);
		window.addEventListener('resize', groesse);
		requestAnimationFrame(lauf);
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', los); } else { los(); }
})();
