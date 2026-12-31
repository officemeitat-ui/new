/**
 * ME-IT Gerät im Detail: Der Abschnitt bleibt stehen, das Gerät zerlegt sich mit dem Scrollweg, zu jedem Teil
 * führt eine Linie vom Text. Maße und Zeiten stehen in inc/geraet.php (data-meit-geraet).
 * Ohne Effekte oder bei sehr wenig Höhe tut das Skript nichts, dann gilt das stehende Bild aus geraet.css.
 */
(function () {
	'use strict';

	var html = document.documentElement;
	var roots = document.querySelectorAll('[data-meit-geraet]');
	if (!roots.length || !html.classList.contains('fx') || !window.matchMedia) {
		return;
	}
	var hoch = window.matchMedia('(min-height: 520px)');
	var schmal = window.matchMedia('(max-width: 899px)');
	var NS = 'http://www.w3.org/2000/svg';

	// Weicher Anfang, weiches Ende
	function weich(x) {
		return x < 0 ? 0 : x > 1 ? 1 : x * x * x * (x * (6 * x - 15) + 10);
	}

	Array.prototype.forEach.call(roots, function (root) {
		var d;
		try { d = JSON.parse(root.getAttribute('data-meit-geraet')); } catch (e) { return; }
		var innen = root.querySelector('.geraet__innen');
		var modell = root.querySelector('.geraet__modell');
		var schatten = root.querySelector('.geraet__schatten');
		var kopf = document.querySelector('[data-header]');
		var namen = Object.keys(d.teile);
		var bild = {};
		namen.forEach(function (k) { bild[k] = modell.querySelector('[data-teil="' + k + '"]'); });

		var punkte = Array.prototype.map.call(root.querySelectorAll('.geraet__liste li'), function (li) {
			var g = document.createElementNS(NS, 'g');
			var linie = document.createElementNS(NS, 'path');
			var kreis = document.createElementNS(NS, 'circle');
			linie.setAttribute('pathLength', '1');
			kreis.setAttribute('r', '5');
			g.appendChild(linie);
			g.appendChild(kreis);
			root.querySelector(li.hasAttribute('data-hinten') ? '.geraet__linien--hinten' : '.geraet__linien--vorn').appendChild(g);
			return {
				li: li, h: li.querySelector('h3'), g: g, linie: linie, kreis: kreis, teil: li.getAttribute('data-teil'),
				ab: parseFloat(li.getAttribute('data-ab')), x: parseFloat(li.getAttribute('data-x')), y: parseFloat(li.getAttribute('data-y'))
			};
		});

		var W = 0, H = 0, B = 0, kante = 0, handy = false, aktiv = false, ist = -1, gemalt = -1, laeuft = false, geladen = false;

		function messen() {
			aktiv = hoch.matches;
			gemalt = -1;
			if (!aktiv) {
				// Zurück zum stehenden Bild
				[modell, schatten].concat(namen.map(function (k) { return bild[k]; })).forEach(function (el) { el.style.transform = ''; el.style.visibility = ''; el.style.opacity = ''; });
				modell.style.width = '';
				return;
			}
			W = innen.clientWidth;
			H = innen.clientHeight;
			handy = schmal.matches;
			// Platz unter der Kopfleiste (sie kommt beim Zurückscrollen wieder)
			kante = Math.max(H * 0.07, (kopf ? kopf.offsetHeight : 0) + 10);
			B = handy ? Math.min(W * 1.02, H * 0.4) : Math.min(W * 0.64, (H - 90) / 1.27);
			modell.style.width = B + 'px';
			var o = innen.getBoundingClientRect();
			punkte.forEach(function (p) {
				p.li.style.transition = 'none';
				p.li.style.transform = 'none';
				var r = p.h.getBoundingClientRect();
				p.sx = r.right - o.left + 14;
				p.sy = r.top + r.height / 2 - o.top;
				p.li.style.transform = '';
				void p.li.offsetWidth;
				p.li.style.transition = '';
			});
		}

		function malen(p) {
			var q = {};
			namen.forEach(function (k) {
				var w = d.teile[k].weg;
				q[k] = weich((p - w[0]) / (w[1] - w[0]));
			});
			// Der Ausschnitt folgt der aktuellen Höhe des Geräts, damit nie etwas aus dem Bild fährt.
			var oben = d.rand[0] + d.teile[d.oben].weg[3] * q[d.oben];
			var unten = d.rand[1] + d.teile[d.unten].weg[3] * q[d.unten];
			var platz = handy ? H * 0.52 : H * 0.965 - kante;
			var zHoch = platz / ((unten - oben) * B);
			var zMax = handy ? Math.min(W * 1.1 / B, 1.3) : Math.min(1.36, W * 0.7 / B);
			var z = Math.pow(Math.pow(zMax, -7) + Math.pow(zHoch, -7), -1 / 7);
			var x = (handy ? W / 2 : W * 0.7) - 0.525 * B * z;
			var y = (handy ? H * 0.465 : kante + platz / 2) - (oben + unten) / 2 * B * z;
			modell.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0) scale(' + z + ')';

			var lage = {};
			function weg(k) {
				var t = d.teile[k];
				return [t.weg[2] * q[k] * (handy ? t.handy : 1) * B, t.weg[3] * q[k] * B];
			}
			namen.forEach(function (k) {
				var t = d.teile[k];
				var v = weg(k);
				if (t.mit) {
					var m = weg(t.mit);
					v = [v[0] + m[0], v[1] + m[1]];
				}
				var s = 1 + (t.weg[4] - 1) * q[k];
				lage[k] = [v[0], v[1], s];
				bild[k].style.transform = 'translate3d(' + v[0] + 'px,' + v[1] + 'px,0) scale(' + s + ')';
				if (t.ab) { bild[k].style.visibility = p > t.ab ? 'visible' : 'hidden'; }
			});
			var a = weich((p - 0.04) / 0.8);
			schatten.style.transform = 'translate3d(0,' + (lage[d.unten][1] + d.schatten * B * a) + 'px,0) rotate(-8deg)';
			schatten.style.opacity = 1 - 0.35 * a;

			var letzter = -1;
			punkte.forEach(function (n, i) {
				var an = p >= n.ab;
				if (an) { letzter = i; }
				n.li.classList.toggle('is-an', an);
				n.g.classList.toggle('is-an', an && !handy);
			});
			punkte.forEach(function (n, i) {
				n.li.classList.toggle('is-jetzt', i === letzter);
				if (handy) { return; }
				var r = d.teile[n.teil].r;
				var l = lage[n.teil];
				var w = r[2] * B;
				var h = w * r[3];
				var ex = x + z * (r[0] * B + l[0] + w / 2 + (n.x - 0.5) * w * l[2]);
				var ey = y + z * (r[1] * B + l[1] + h / 2 + (n.y - 0.5) * h * l[2]);
				// Knick höchstens 45° steil, liegt das Teil weit unter dem Text
				var knick = Math.max(n.sx + 20, ex - Math.max(Math.abs(ey - n.sy), Math.min(90, (ex - n.sx) * 0.4)));
				n.linie.setAttribute('d', 'M' + n.sx + ' ' + n.sy + 'H' + knick + 'L' + ex + ' ' + ey);
				n.kreis.setAttribute('cx', ex);
				n.kreis.setAttribute('cy', ey);
			});
		}

		function takt() {
			laeuft = false;
			if (!aktiv) { return; }
			var r = root.getBoundingClientRect();
			// Alle Teile gemeinsam laden, kurz bevor der Abschnitt ins Bild kommt (sonst fehlt beim schnellen Scrollen eines)
			if (!geladen && r.top < H * 2.5) {
				geladen = true;
				namen.forEach(function (k) { bild[k].loading = 'eager'; });
			}
			var ziel = Math.min(1, Math.max(0, -r.top / (r.height - H)));
			// Beim ersten Mal und außerhalb des Bildes ohne Nachlauf direkt an die richtige Stelle
			if (ist < 0 || r.bottom < 0 || r.top > H) { ist = ziel; }
			ist += (ziel - ist) * 0.14;
			if (Math.abs(ziel - ist) < 0.0004) { ist = ziel; }
			if (ist !== gemalt) { malen(ist); gemalt = ist; }
			if (ist !== ziel) { los(); }
		}
		function los() {
			if (!laeuft) { laeuft = true; window.requestAnimationFrame(takt); }
		}
		function neu() { messen(); los(); }

		window.addEventListener('resize', neu, { passive: true });
		window.addEventListener('scroll', los, { passive: true });
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(neu); }
		neu();
	});
}());
