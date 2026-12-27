/**
 * ME-IT: Erlebnis-Bausteine (inc/erlebnis.php) – Wegweiser, Schutzschichten, Rundum-Kreis, Wort der Woche.
 * Ohne dieses Script stehen alle Inhalte als Listen bzw. im Ausgangszustand da.
 */
(function () {
	'use strict';

	var doc = document;
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); };
	var esc = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var json = function (el, attr) {
		try { return JSON.parse(el.getAttribute(attr) || 'null'); } catch (e) { return null; }
	};
	var replay = function (el, cls) {
		el.classList.remove(cls);
		void el.offsetWidth; // Animation neu starten
		el.classList.add(cls);
	};

	/* ---------- Sichtbarkeit: einblenden, Ringe zeichnen, Umlauf nur im Bild ---------- */

	var blocks = $$('.meit-weg, .meit-sch, .meit-wort, .meit-case, .meit-rund');
	if ('IntersectionObserver' in window) {
		var seen = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) {
					e.target.classList.add('is-in');
					seen.unobserve(e.target);
				}
			});
		}, { rootMargin: '0px 0px -12% 0px', threshold: 0.12 });
		var live = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { e.target.classList.toggle('is-off', !e.isIntersecting); });
		});
		blocks.forEach(function (b) {
			seen.observe(b);
			if (b.classList.contains('meit-rund')) { live.observe(b); }
		});
	} else {
		blocks.forEach(function (b) { b.classList.add('is-in'); });
	}

	/* ---------- 1. Satz-Wegweiser ---------- */

	$$('[data-meit-weg]').forEach(function (root) {
		var targets = json(root, 'data-targets') || {};
		var icons = json(root, 'data-icons') || {};
		var who = root.querySelector('[data-weg="who"]');
		var need = root.querySelector('[data-weg="need"]');
		var card = root.querySelector('.meit-weg__card');
		if (!who || !need || !card) { return; }
		var update = function () {
			var t = targets[who.value + ':' + need.value];
			if (!t) { return; }
			var html = '<span class="meit-weg__icon" aria-hidden="true">' + (icons[t[2]] || '') + '</span>' +
				'<div class="meit-weg__body"><p class="meit-weg__rtitle">' + esc(t[0]) + '</p>' +
				'<p class="meit-weg__rtext">' + esc(t[1]) + '</p>' +
				'<p class="meit-weg__acts"><a class="btn" href="' + esc(t[3]) + '"><span>' + esc(t[4]) + '</span></a>';
			if (t[5]) {
				html += ' <a class="meit-weg__more" href="' + esc(t[5]) + '">Auch interessant: ' + esc(t[6]) + ' ' + (icons['arrow-right'] || '') + '</a>';
			}
			card.innerHTML = html + '</p></div>';
			replay(card, 'is-swap');
		};
		// Auswahlfeld so breit wie der gewählte Text (sonst so breit wie die längste Möglichkeit).
		var sentence = root.querySelector('.meit-weg__sentence');
		var sizer = doc.createElement('span');
		sizer.className = 'meit-weg__sizer';
		sizer.setAttribute('aria-hidden', 'true');
		sentence.appendChild(sizer);
		var fit = function (sel) {
			sizer.textContent = sel.options[sel.selectedIndex].text;
			var fs = parseFloat(window.getComputedStyle(sel).fontSize) || 16;
			sel.style.width = (sizer.getBoundingClientRect().width / fs + 1.32).toFixed(3) + 'em';
		};
		var fitAll = function () { fit(who); fit(need); };
		fitAll();
		if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(fitAll); }
		who.addEventListener('change', function () { fit(who); update(); });
		need.addEventListener('change', function () { fit(need); update(); });
		// Nach „Zurück“ im Browser kann die Auswahl erhalten bleiben – Karte passend zeigen.
		if (who.selectedIndex > 0 || need.selectedIndex > 0) { update(); }
		// Manche Browser stellen die Auswahl erst nach dem Start wieder her.
		var start = who.value + ':' + need.value;
		window.addEventListener('pageshow', function (e) {
			if (e.persisted || who.value + ':' + need.value === start) { return; }
			fitAll();
			update();
		});
	});

	/* ---------- 2. Schutzschichten-Ring ---------- */

	$$('[data-meit-sch]').forEach(function (root) {
		var tabs = $$('.meit-sch__tab', root);
		var panels = $$('.meit-sch__panel', root);
		var rings = $$('.meit-sch__ring', root);
		var show = function (i, focusTab) {
			tabs.forEach(function (t, n) { t.setAttribute('aria-expanded', n === i ? 'true' : 'false'); });
			panels.forEach(function (p, n) {
				var on = n === i;
				p.classList.toggle('is-active', on);
				if (on) { replay(p, 'is-swap'); }
			});
			rings.forEach(function (r, n) { r.classList.toggle('is-active', n === i); });
			if (focusTab && tabs[i]) { tabs[i].focus(); }
		};
		tabs.forEach(function (t, n) {
			t.addEventListener('click', function () { show(n); });
			t.addEventListener('keydown', function (e) {
				var k = e.key;
				if (k === 'ArrowRight' || k === 'ArrowDown') { e.preventDefault(); show((n + 1) % tabs.length, true); }
				if (k === 'ArrowLeft' || k === 'ArrowUp') { e.preventDefault(); show((n - 1 + tabs.length) % tabs.length, true); }
			});
		});
		// Ringe in der Grafik sind zusätzlich mit Maus/Finger wählbar (die Knöpfe bleiben der Weg für Tastatur).
		rings.forEach(function (r, n) {
			r.addEventListener('click', function () { show(n); });
		});
	});

	/* ---------- 4. Wort der Woche ---------- */

	$$('[data-meit-wort]').forEach(function (root) {
		var words = json(root, 'data-words') || [];
		if (!words.length) { return; }
		var field = function (k) { return root.querySelector('[data-wort="' + k + '"]'); };
		var render = function (w) {
			var map = { w: w.w, s: w.s, g: w.g, d: w.d, e: w.e, l: w.l };
			Object.keys(map).forEach(function (k) {
				var el = field(k);
				if (el) { el.textContent = map[k] || ''; }
			});
			var link = field('u');
			if (link) {
				if (w.u) { link.setAttribute('href', w.u); link.hidden = false; } else { link.hidden = true; }
			}
		};
		// Woche wie auf dem Server (ISO, Montag bis Sonntag) – falls die Seite aus einem Zwischenspeicher kommt.
		var now = Date.now() / 1000 - new Date().getTimezoneOffset() * 60;
		var week = Math.floor((now - 4 * 86400) / (7 * 86400));
		var idx = ((week % words.length) + words.length) % words.length;
		if (String(week) !== root.getAttribute('data-week')) {
			render(words[idx]);
			var kw = root.querySelector('[data-wort-kw]');
			if (kw) {
				var d = new Date();
				var t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
				var day = t.getUTCDay() || 7;
				t.setUTCDate(t.getUTCDate() + 4 - day);
				var y0 = new Date(Date.UTC(t.getUTCFullYear(), 0, 1));
				kw.textContent = '· KW ' + Math.ceil(((t - y0) / 86400000 + 1) / 7);
			}
		}
		var next = root.querySelector('[data-wort-next]');
		if (next && words.length > 1) {
			next.hidden = false;
			next.addEventListener('click', function () {
				idx = (idx + 1) % words.length;
				render(words[idx]);
				replay(root, 'is-swap');
			});
		}
	});
}());
