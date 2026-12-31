/**
 * ME-IT Phishing-Test: eine Nachricht nach der anderen, „Echt“ oder „Phishing“,
 * danach Auflösung mit markierten Warnzeichen. Alles bleibt im Browser.
 */
(function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function fmt(str, args) {
		var i = 0;
		return String(str || '').replace(/%(\d)\$d|%d/g, function (m, n) {
			var v = n ? args[Number(n) - 1] : args[i++];
			return v === undefined ? m : String(v);
		});
	}

	function headerOffset() {
		var v = getComputedStyle(document.documentElement).getPropertyValue('--header-space');
		var n = parseFloat(v);
		return (isNaN(n) ? 90 : n) + 16;
	}

	function bringIntoView(el) {
		var r = el.getBoundingClientRect();
		var top = headerOffset();
		if (r.top < top || r.top > window.innerHeight * 0.6) {
			window.scrollTo({ top: window.pageYOffset + r.top - top, behavior: reduce ? 'auto' : 'smooth' });
		}
	}

	function init(root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-config')) || {}; } catch (e) { cfg = {}; }
		var items = [].slice.call(root.querySelectorAll('.meit-phish__item'));
		if (!items.length) { return; }

		var total = items.length;
		var progress = root.querySelector('[data-phish-progress]');
		var countEl = root.querySelector('[data-phish-count]');
		var bar = root.querySelector('.meit-phish__bar span');
		var result = root.querySelector('[data-phish-result]');
		var idx = 0;
		var score = 0;
		var answered = 0;

		root.classList.add('is-quiz');
		if (progress) { progress.hidden = false; }

		function update() {
			if (countEl) { countEl.textContent = fmt(cfg.count, [Math.min(idx + 1, total), total, score]); }
			if (bar) { bar.style.width = (answered / total * 100) + '%'; }
		}

		function reset(item) {
			var sol = item.querySelector('.meit-phish__solution');
			var acts = item.querySelector('[data-phish-actions]');
			var next = item.querySelector('[data-phish-next]');
			var fb = item.querySelector('[data-phish-feedback]');
			item.classList.remove('is-solved', 'is-right', 'is-wrong', 'is-in');
			if (sol) { sol.open = false; }
			if (acts) { acts.hidden = false; }
			if (next) { next.hidden = true; }
			if (fb) { fb.textContent = ''; }
			[].forEach.call(item.querySelectorAll('[data-pick]'), function (b) {
				b.disabled = false;
				b.classList.remove('is-picked');
				b.removeAttribute('aria-pressed');
			});
		}

		function show(i, focus) {
			items.forEach(function (item, n) {
				item.hidden = n !== i;
			});
			var item = items[i];
			if (!item) { return; }
			if (!reduce) {
				item.classList.remove('is-in');
				void item.offsetWidth; // Animation neu starten
				item.classList.add('is-in');
			}
			update();
			if (focus) {
				var ctx = item.querySelector('.meit-phish__context');
				bringIntoView(item);
				if (ctx) { ctx.focus({ preventScroll: true }); }
			}
		}

		function pick(item, btn) {
			if (item.classList.contains('is-solved')) { return; }
			var choice = btn.getAttribute('data-pick');
			var right = choice === item.getAttribute('data-answer');
			answered++;
			if (right) { score++; }
			item.classList.add('is-solved', right ? 'is-right' : 'is-wrong');
			[].forEach.call(item.querySelectorAll('[data-pick]'), function (b) {
				b.disabled = true;
				if (b === btn) {
					b.classList.add('is-picked');
					b.setAttribute('aria-pressed', 'true');
				}
			});
			var fb = item.querySelector('[data-phish-feedback]');
			if (fb) { fb.textContent = right ? cfg.right : cfg.wrong; }
			var sol = item.querySelector('.meit-phish__solution');
			if (sol) { sol.open = true; }
			var next = item.querySelector('[data-phish-next]');
			if (next) {
				next.hidden = false;
				if (items.indexOf(item) === total - 1 && cfg.last) {
					next.firstChild.nodeValue = cfg.last + ' ';
				}
			}
			update();
			var inner = item.querySelector('.meit-phish__solution-inner');
			if (inner) {
				// Auf kleinen Bildschirmen zur Auflösung scrollen, Fokus für Screenreader dorthin.
				if (!window.matchMedia('(min-width: 56.25em)').matches) { bringIntoView(inner); }
				inner.focus({ preventScroll: true });
			}
		}

		function finish() {
			items.forEach(function (item) { item.hidden = true; });
			var list = root.querySelector('.meit-phish__list');
			if (list) { list.hidden = true; }
			if (progress) { progress.hidden = true; }
			if (!result) { return; }
			var rating = (cfg.ratings || []).filter(function (r) { return score >= r.min; })[0] || {};
			var set = function (sel, txt) {
				var el = result.querySelector(sel);
				if (el) { el.textContent = txt; }
			};
			set('[data-phish-score]', fmt(cfg.score, [score, total]));
			set('[data-phish-score-num]', score + '/' + total);
			set('[data-phish-rating]', rating.title || '');
			set('[data-phish-rating-text]', rating.text || '');
			result.style.setProperty('--score', String(Math.round(score / total * 100)));
			result.classList.toggle('is-good', score >= total - 2);
			result.classList.toggle('is-bad', score < Math.ceil(total / 2));
			var pfT = (window.meitProfilCfg && window.meitProfilCfg.t) || {};
			var pfLevel = score >= total - 2 ? 'good' : (score < Math.ceil(total / 2) ? 'bad' : 'mid');
			(window.meitProfilQ = window.meitProfilQ || []).push([result, 'phishing', {
				level: pfLevel,
				title: rating.title || '',
				label: fmt(pfT.phishLabel || '%1$d/%2$d', [score, total]),
				todo: pfLevel === 'good' ? [] : [pfT.phishTodo]
			}]);
			result.hidden = false;
			if (!reduce) {
				result.classList.remove('is-in');
				void result.offsetWidth;
				result.classList.add('is-in');
			}
			bringIntoView(result);
			result.focus({ preventScroll: true });
		}

		function restart() {
			idx = 0;
			score = 0;
			answered = 0;
			items.forEach(reset);
			var list = root.querySelector('.meit-phish__list');
			if (list) { list.hidden = false; }
			if (result) { result.hidden = true; }
			if (progress) { progress.hidden = false; }
			show(0, true);
		}

		items.forEach(function (item, i) {
			reset(item);
			item.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-pick]');
				if (btn && item.contains(btn)) {
					pick(item, btn);
					return;
				}
				if (e.target.closest('[data-phish-next]')) {
					if (i < total - 1) {
						idx = i + 1;
						show(idx, true);
					} else {
						finish();
					}
				}
			});
			// In der Quiz-Ansicht lässt sich die Auflösung nicht vorab aufklappen.
			var sum = item.querySelector('.meit-phish__solution > summary');
			if (sum) {
				sum.addEventListener('click', function (e) {
					if (!item.classList.contains('is-solved')) { e.preventDefault(); }
				});
			}
		});

		var again = root.querySelector('[data-phish-restart]');
		if (again) { again.addEventListener('click', restart); }

		// Link-Ziel am Handy: Antippen zeigt das Ziel, nochmal antippen blendet es aus.
		root.addEventListener('click', function (e) {
			var link = e.target.closest('.meit-phish__link');
			if (!link) { return; }
			var wrap = link.parentNode;
			if (wrap.classList.contains('is-peek') && document.activeElement === link) {
				wrap.classList.remove('is-peek');
				link.blur();
			} else {
				wrap.classList.add('is-peek');
				link.focus();
			}
		});
		root.addEventListener('focusout', function (e) {
			var link = e.target.closest && e.target.closest('.meit-phish__link');
			if (link) { link.parentNode.classList.remove('is-peek'); }
		});
		root.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				var link = e.target.closest && e.target.closest('.meit-phish__link');
				if (link) { link.blur(); }
			}
		});

		show(0, false);
	}

	function boot() {
		[].forEach.call(document.querySelectorAll('[data-meit-phish]'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
