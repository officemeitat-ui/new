/**
 * ME-IT: IT-Sicherheits-Check (Block meit/sicherheitscheck).
 * Eine Frage nach der anderen, Auswertung nur im Browser.
 */
(function () {
	'use strict';

	var doc = document;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var RING = 2 * Math.PI * 52;

	var esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};

	var init = function (root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-config')) || {}; } catch (e) { cfg = {}; }
		var levels = cfg.levels || {};
		var form = root.querySelector('.meit-check-tool__form');
		var qs = Array.prototype.slice.call(root.querySelectorAll('.meit-check-q'));
		var bar = root.querySelector('.meit-check-tool__bar span');
		var count = root.querySelector('.meit-check-tool__count');
		var back = root.querySelector('[data-check-back]');
		var nav = root.querySelector('.meit-check-tool__nav');
		var result = root.querySelector('[data-check-result]');
		if (!form || !qs.length || !result) { return; }

		var next = doc.createElement('button');
		next.type = 'button';
		next.className = 'meit-check-tool__next';
		nav.appendChild(next);

		var idx = 0;
		root.classList.add('is-ready');

		var answered = function (q) { return !!q.querySelector('input:checked'); };

		var go = function (i, focus) {
			idx = Math.max(0, Math.min(qs.length - 1, i));
			qs.forEach(function (q, n) {
				q.hidden = n !== idx;
			});
			count.textContent = 'Frage ' + (idx + 1) + ' von ' + qs.length;
			bar.style.width = ((idx + (answered(qs[idx]) ? 1 : 0)) / qs.length * 100) + '%';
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
				if (v < 2) {
					gaps.push({
						gap: (2 - v) * w,
						order: n,
						rec: q.getAttribute('data-rec'),
						link: q.getAttribute('data-link'),
						linkText: q.getAttribute('data-link-text')
					});
				}
			});
			var score = Math.round(got / max * 100);
			var level = score >= 80 ? 'good' : (score >= 50 ? 'mid' : 'bad');
			var info = levels[level] || { title: '', text: '' };
			gaps.sort(function (a, b) { return (b.gap - a.gap) || (a.order - b.order); });
			gaps = gaps.slice(0, 3);

			var recs = '';
			if (gaps.length) {
				recs = (level === 'good' ? '<p class="meit-check-result__sub">Noch offen:</p>' : '') + '<ol class="meit-check-result__recs">' + gaps.map(function (g) {
					return '<li><span>' + esc(g.rec) + '</span>' + (g.link ? ' <a href="' + esc(g.link) + '">Mehr zu ' + esc(g.linkText) + '</a>' : '') + '</li>';
				}).join('') + '</ol>';
			}
			var actions = '<div class="wp-block-buttons meit-check-result__actions">';
			if (cfg.contact) {
				actions += '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' + esc(cfg.contact) + '">Ergebnis besprechen</a></div>';
			}
			if (cfg.callback) {
				actions += '<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#rueckruf">Rückruf anfordern</a></div>';
			}
			actions += '<button type="button" class="meit-check-tool__restart" data-check-restart>Check wiederholen</button></div>';

			result.className = 'meit-check-tool__result meit-check-result meit-check-result--' + level;
			result.innerHTML =
				'<div class="meit-check-result__score" role="img" aria-label="' + score + ' von 100 Punkten">' +
					'<svg viewBox="0 0 120 120" aria-hidden="true"><circle class="meit-check-result__track" cx="60" cy="60" r="52"/>' +
					'<circle class="meit-check-result__value" cx="60" cy="60" r="52" style="stroke-dasharray:' + RING.toFixed(1) + ';stroke-dashoffset:' + RING.toFixed(1) + '"/></svg>' +
					'<span class="meit-check-result__num" aria-hidden="true"><strong>0</strong><small>von 100</small></span>' +
				'</div>' +
				'<div class="meit-check-result__text">' +
					'<p class="meit-check-result__level">' + esc(info.title) + '</p>' +
					'<p>' + esc(info.text) + '</p>' + recs + actions +
				'</div>';

			// Sicherheitsprofil (nur auf Wunsch, nur im Browser).
			var pfCfg = window.meitProfilCfg && window.meitProfilCfg.t;
			(window.meitProfilQ = window.meitProfilQ || []).push([result.querySelector('.meit-check-result__text'), 'sicherheitscheck', {
				level: level,
				title: info.title,
				label: pfCfg ? pfCfg.checkLabel.replace('%d', score) : score + '/100',
				todo: gaps.map(function (g) { return g.rec; })
			}]);

			form.hidden = true;
			bar.style.width = '100%';
			result.hidden = false;
			root.classList.add('is-done');
			try { result.focus({ preventScroll: true }); } catch (e) { result.focus(); }
			var top = root.getBoundingClientRect().top;
			if (top < 0 || top > window.innerHeight * 0.5) {
				root.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
			}

			var circle = result.querySelector('.meit-check-result__value');
			var num = result.querySelector('.meit-check-result__num strong');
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
				var p = Math.min(1, (t - start) / 1200);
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

		// Mit Maus oder Finger geht es nach der Wahl automatisch weiter; mit der Tastatur über „Weiter“.
		var viaPointer = false;
		root.addEventListener('pointerdown', function () { viaPointer = true; });
		root.addEventListener('keydown', function () { viaPointer = false; });
		qs.forEach(function (q) {
			q.addEventListener('change', function () {
				go(idx);
				clearTimeout(timer);
				if (viaPointer) { timer = window.setTimeout(advance, reduce ? 0 : 280); }
			});
		});
		next.addEventListener('click', advance);
		back.addEventListener('click', function () {
			clearTimeout(timer);
			go(idx - 1, true);
		});
		result.addEventListener('click', function (e) {
			if (e.target.closest('[data-check-restart]')) {
				clearTimeout(timer);
				form.reset();
				result.hidden = true;
				result.innerHTML = '';
				form.hidden = false;
				root.classList.remove('is-done');
				go(0, true);
			}
		});
		go(0);
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			go(idx);
		});
	};

	Array.prototype.forEach.call(doc.querySelectorAll('[data-meit-check]'), init);
}());
