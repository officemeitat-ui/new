/**
 * ME-IT: Mini-Check im Startbild (inc/herocheck.php).
 * Sechs Fragen nacheinander, Auswertung wie beim großen IT-Sicherheits-Check – nur im Browser.
 */
(function () {
	'use strict';

	var doc = document;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var RING = 2 * Math.PI * 36;

	var esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};

	var init = function (root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-config')) || {}; } catch (e) { cfg = {}; }
		var levels = cfg.levels || {};
		var form = root.querySelector('.hero-check__form');
		var qs = Array.prototype.slice.call(root.querySelectorAll('.hero-check__q'));
		var bars = Array.prototype.slice.call(root.querySelectorAll('.hero-check__bar i'));
		var count = root.querySelector('.hero-check__count');
		var back = root.querySelector('[data-hc-back]');
		var next = root.querySelector('[data-hc-next]');
		var result = root.querySelector('[data-hc-result]');
		var note = root.querySelector('.hero-check__note');
		if (!form || !qs.length || !result || !next) { return; }

		var idx = 0;
		var answered = function (q) { return !!q.querySelector('input:checked'); };

		var go = function (i, focus) {
			idx = Math.max(0, Math.min(qs.length - 1, i));
			qs.forEach(function (q, n) { q.hidden = n !== idx; });
			bars.forEach(function (b, n) {
				b.classList.toggle('is-done', answered(qs[n]) && n !== idx || n < idx);
				b.classList.toggle('is-cur', n === idx);
			});
			count.textContent = 'Frage ' + (idx + 1) + ' von ' + qs.length;
			back.hidden = idx === 0;
			next.textContent = idx === qs.length - 1 ? 'Auswerten' : 'Weiter';
			next.disabled = !answered(qs[idx]);
			if (focus) {
				var el = qs[idx].querySelector('input:checked') || qs[idx].querySelector('input');
				try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
			}
		};

		var finish = function () {
			var max = 0;
			var got = 0;
			var gaps = [];
			qs.forEach(function (q, n) {
				var w = parseFloat(q.getAttribute('data-weight')) || 1;
				var c = q.querySelector('input:checked');
				var v = c ? parseInt(c.value, 10) : 0;
				max += 2 * w;
				got += v * w;
				if (v < 2) { gaps.push({ gap: (2 - v) * w, order: n, rec: q.getAttribute('data-rec') }); }
			});
			var score = Math.round(got / max * 100);
			var level = score >= 80 ? 'good' : (score >= 50 ? 'mid' : 'bad');
			var info = levels[level] || ['', ''];
			gaps.sort(function (a, b) { return (b.gap - a.gap) || (a.order - b.order); });
			gaps = gaps.slice(0, level === 'good' ? 1 : 2);

			var html =
				'<div class="hero-check__ring" role="img" aria-label="' + score + ' von 100 Punkten">' +
					'<svg viewBox="0 0 84 84" aria-hidden="true"><circle class="track" cx="42" cy="42" r="36"/>' +
					'<circle class="value" cx="42" cy="42" r="36" style="stroke-dasharray:' + RING.toFixed(1) + ';stroke-dashoffset:' + RING.toFixed(1) + '"/></svg>' +
					'<span class="hero-check__num" aria-hidden="true"><span>0</span><small>von 100</small></span>' +
				'</div>' +
				'<div><p class="hero-check__level">' + esc(info[0]) + '</p><p>' + esc(info[1]) + '</p></div>';
			if (gaps.length) {
				html += '<ol class="hero-check__recs">' + gaps.map(function (g) { return '<li>' + esc(g.rec) + '</li>'; }).join('') + '</ol>';
			}
			html += '<div class="hero-check__acts">';
			if (cfg.full) {
				html += '<a class="btn" href="' + esc(cfg.full) + '"><span>Ausführlicher Check</span></a>';
			}
			if (cfg.contact) {
				html += '<a class="btn btn--ghost" href="' + esc(cfg.contact) + '"><span>Ergebnis besprechen</span></a>';
			}
			html += '<button type="button" class="hero-check__again" data-hc-again>Neu starten</button></div>';

			result.className = 'hero-check__result is-' + level;
			result.innerHTML = html;
			form.hidden = true;
			result.hidden = false;
			if (note) { note.lastChild.nodeValue = ' Grober Eindruck aus ' + qs.length + ' Fragen. Ihre Antworten bleiben in Ihrem Browser.'; }
			try { result.focus({ preventScroll: true }); } catch (e) { result.focus(); }

			var circle = result.querySelector('.value');
			var num = result.querySelector('.hero-check__num > span');
			var target = RING * (1 - score / 100);
			if (reduce) {
				circle.style.strokeDashoffset = target;
				num.textContent = score;
				return;
			}
			window.requestAnimationFrame(function () {
				window.requestAnimationFrame(function () { circle.style.strokeDashoffset = target; });
			});
			var start = null;
			var step = function (t) {
				if (!start) { start = t; }
				var p = Math.min(1, (t - start) / 1100);
				num.textContent = Math.round(score * (1 - Math.pow(1 - p, 3)));
				if (p < 1) { window.requestAnimationFrame(step); }
			};
			window.requestAnimationFrame(step);
		};

		var timer = 0;
		var advance = function () {
			clearTimeout(timer);
			if (!answered(qs[idx])) { return; }
			if (idx < qs.length - 1) { go(idx + 1, true); } else { finish(); }
		};

		// Mit Maus oder Finger geht es nach der Wahl von selbst weiter; mit der Tastatur über „Weiter“.
		var viaPointer = false;
		root.addEventListener('pointerdown', function () { viaPointer = true; });
		root.addEventListener('keydown', function () { viaPointer = false; });
		qs.forEach(function (q) {
			q.addEventListener('change', function () {
				go(idx);
				clearTimeout(timer);
				if (viaPointer) { timer = window.setTimeout(advance, reduce ? 0 : 260); }
			});
		});
		next.addEventListener('click', advance);
		back.addEventListener('click', function () {
			clearTimeout(timer);
			go(idx - 1, true);
		});
		form.addEventListener('submit', function (e) { e.preventDefault(); advance(); });
		result.addEventListener('click', function (e) {
			if (!e.target.closest('[data-hc-again]')) { return; }
			clearTimeout(timer);
			form.reset();
			result.hidden = true;
			result.innerHTML = '';
			form.hidden = false;
			if (note) { note.lastChild.nodeValue = ' Ihre Antworten bleiben in Ihrem Browser.'; }
			go(0, true);
		});
		go(0);
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			go(idx);
		});
	};

	Array.prototype.forEach.call(doc.querySelectorAll('[data-meit-herocheck]'), init);
}());
