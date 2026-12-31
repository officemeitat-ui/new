/**
 * ME-IT NIS2-Check: Einstufung nach § 24 und § 25 NISG 2026.
 * Alles läuft nur hier im Browser: Es wird nichts gespeichert, gesendet oder protokolliert.
 *
 * Größe: groß ab 250 Mitarbeitenden oder Umsatz > 50 Mio. € und Bilanzsumme > 43 Mio. €,
 * mittel ab 50 Mitarbeitenden oder Umsatz und Bilanzsumme jeweils > 10 Mio. €. Es zählt die höhere Stufe.
 */
(function () {
	'use strict';

	var RANK = { small: 0, medium: 1, large: 2 };
	var NAMES = ['small', 'medium', 'large'];
	var SIZED = { a1: 1, a2: 1, telko: 1, tsp: 1 };

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function classify(rule, size) {
		switch (rule) {
			case 'qtsp': return 'essential';
			case 'public': return 'public';
			case 'telko': return size === 'small' ? 'important' : 'essential';
			case 'tsp': return size === 'large' ? 'essential' : 'important';
			case 'a1': return size === 'large' ? 'essential' : (size === 'medium' ? 'important' : 'none');
			case 'a2': return size === 'small' ? 'none' : 'important';
			default: return 'none';
		}
	}

	function init(root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }

		var form = $('[data-nis2-form]', root);
		var steps = $$('[data-step]', root);
		var back = $('[data-nis2-back]', root);
		var next = $('[data-nis2-next]', root);
		var result = $('[data-nis2-result]', root);
		var find = $('[data-nis2-find]', root);
		var nomatch = $('[data-nis2-nomatch]', root);
		var phases = $$('.meit-nis2__phases li', root);
		if (!form || !result || !steps.length) { return; }

		var history = [];
		var current = 'sector';
		var pointer = false;
		var timer = 0;

		function value(name) {
			var el = $('[data-step="' + name + '"] input[type="radio"]:checked', root);
			return el ? el.value : '';
		}
		function picked(name) { return $('[data-step="' + name + '"] input[type="radio"]:checked', root); }

		function setPhase(n, done) {
			phases.forEach(function (li) {
				var p = parseInt(li.getAttribute('data-phase'), 10);
				li.classList.toggle('is-active', p === n && !done);
				li.classList.toggle('is-done', p < n || (done && p <= n));
			});
		}

		function show(name, focus) {
			current = name;
			steps.forEach(function (s) {
				var on = s.getAttribute('data-step') === name;
				s.hidden = !on;
				if (on) {
					s.classList.remove('is-in');
					void s.offsetWidth;
					s.classList.add('is-in');
					setPhase(parseInt(s.getAttribute('data-phase'), 10), false);
				}
			});
			form.hidden = false;
			result.hidden = true;
			root.removeAttribute('data-result');
			back.hidden = history.length === 0;
			next.disabled = !picked(name);
			if (focus) {
				var q = $('[data-step="' + name + '"] .meit-nis2__q', root);
				if (q) { q.focus({ preventScroll: true }); }
				var top = root.getBoundingClientRect().top;
				if (top < 0) { root.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); }
			}
		}

		function size() {
			var emp = value('emp');
			var fin = value('fin');
			var r = RANK[emp] !== undefined ? RANK[emp] : 0;
			if (emp !== 'large' && RANK[fin] !== undefined) { r = Math.max(r, RANK[fin]); }
			return NAMES[r];
		}

		function sectorRule() {
			var s = picked('sector');
			return s ? s.getAttribute('data-rule') : 'none';
		}

		/* Welcher Schritt kommt als Nächstes? '' = Ergebnis. */
		function following(name) {
			var rule = sectorRule();
			if (name === 'sector') {
				if (rule === 'none') { return 'supply'; }
				return SIZED[rule] ? 'emp' : '';
			}
			if (name === 'emp') {
				if (value('emp') !== 'large') { return 'fin'; }
				return '';
			}
			if (name === 'fin') {
				return classify(rule, size()) === 'none' ? 'supply' : '';
			}
			return '';
		}

		function toggleFor(kind) {
			$$('[data-for]', root).forEach(function (el) {
				el.hidden = (' ' + el.getAttribute('data-for') + ' ').indexOf(' ' + kind + ' ') === -1;
			});
		}

		function badges() {
			var now = new Date();
			var today = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
			var items = $$('[data-nis2-timeline] li', root);
			var marked = false;
			items.forEach(function (li, i) {
				var parts = (li.getAttribute('data-date') || '').split('-');
				var badge = $('[data-badge]', li);
				if (parts.length !== 3 || !badge) { return; }
				var day = new Date(+parts[0], +parts[1] - 1, +parts[2]).getTime();
				var diff = Math.round((day - today) / 86400000);
				var deadline = i === 1 || i === 2;
				var text = '';
				li.classList.remove('is-past', 'is-next', 'is-late');
				if (diff < 0 || (!deadline && diff === 0)) {
					li.classList.add('is-past');
					if (deadline) {
						li.classList.add('is-late');
						text = cfg.overdue || '';
					} else {
						text = cfg.done || '';
					}
				} else if (deadline) {
					text = diff === 0 ? (cfg.today || '') : (diff === 1 ? (cfg.tomorrow || '') : (cfg.daysLeft || '%d').replace('%d', String(diff)));
					if (!marked) { li.classList.add('is-next'); marked = true; }
				}
				badge.textContent = text;
				badge.hidden = !text;
			});
		}

		function finish() {
			var rule = sectorRule();
			var sz = size();
			var kind = classify(rule, sz);
			var sector = picked('sector');
			var notes = sector ? (sector.getAttribute('data-notes') || '').split(' ') : [];
			if (kind === 'none' && value('supply') === 'yes') { kind = 'supply'; }

			root.setAttribute('data-result', kind);
			toggleFor(kind);

			$$('[data-note]', root).forEach(function (li) {
				var n = li.getAttribute('data-note');
				var on = n === 'group' || notes.indexOf(n) !== -1;
				if (n === 'finance') { on = !!SIZED[rule] && value('emp') !== 'large' && value('fin') === 'unknown'; }
				if (n === 'small') { on = (rule === 'a1' || rule === 'a2') && sz === 'small'; }
				if (n === 'group') { on = rule !== 'public'; }
				li.hidden = !on;
			});

			var reason = $('[data-nis2-reason]', root);
			if (reason && sector) {
				var parts = [sector.getAttribute('data-title') || sector.value];
				var group = cfg.groups && cfg.groups[rule];
				if (group) { parts[0] += ' (' + group + ')'; }
				if (SIZED[rule] && cfg.sizes && cfg.sizes[sz]) { parts.push(cfg.sizes[sz]); }
				reason.textContent = (cfg.yours ? cfg.yours + ' ' : '') + parts.join(' · ');
			}

			badges();
			var pfT = (window.meitProfilCfg && window.meitProfilCfg.t) || {};
			var pfTitle = $('.meit-nis2__verdict-title [data-for="' + kind + '"]', root);
			(window.meitProfilQ = window.meitProfilQ || []).push([result, 'nis2', {
				level: 'info',
				title: pfTitle ? pfTitle.textContent.trim() : '',
				label: sector ? (sector.getAttribute('data-title') || '') : '',
				todo: (pfT.nis2Todo || {})[kind] ? [pfT.nis2Todo[kind]] : []
			}]);
			history.push(current);
			form.hidden = true;
			result.hidden = false;
			result.classList.remove('is-in');
			void result.offsetWidth;
			result.classList.add('is-in');
			setPhase(3, true);
			result.focus({ preventScroll: true });
			var top = root.getBoundingClientRect().top;
			if (top < 0) { root.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); }
		}

		function go() {
			clearTimeout(timer);
			if (!picked(current)) { return; }
			var to = following(current);
			if (!to) { finish(); return; }
			history.push(current);
			show(to, true);
		}

		function goBack() {
			clearTimeout(timer);
			var prev = history.pop();
			if (!prev) { return; }
			show(prev, true);
		}

		function restart() {
			clearTimeout(timer);
			form.reset();
			history = [];
			if (find) { find.value = ''; filter(); }
			show('sector', true);
		}

		/* Branchen-Suche */
		function filter() {
			var q = (find.value || '').toLowerCase().trim();
			var terms = q ? q.split(/\s+/) : [];
			var hits = 0;
			$$('[data-step="sector"] .meit-nis2__opt', root).forEach(function (opt) {
				var input = $('input', opt);
				var hay = opt.getAttribute('data-search') || '';
				var ok = input && input.value === 'none';
				if (!ok) {
					ok = terms.every(function (t) { return hay.indexOf(t) !== -1; });
					if (ok) { hits++; }
				}
				opt.hidden = !ok;
			});
			$$('[data-nis2-group]', root).forEach(function (g) {
				g.hidden = !$$('.meit-nis2__opt', g).some(function (o) { return !o.hidden; });
			});
			if (nomatch) {
				nomatch.hidden = !terms.length || hits > 0;
				nomatch.textContent = nomatch.hidden ? '' : (cfg.noMatch || '');
			}
		}

		if (find) {
			find.addEventListener('input', filter);
			find.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = $$('[data-step="sector"] .meit-nis2__opt', root).filter(function (o) { return !o.hidden; })[0];
					if (first) { $('input', first).focus(); }
				}
			});
		}

		form.addEventListener('submit', function (e) { e.preventDefault(); });
		form.addEventListener('pointerdown', function (e) {
			pointer = !!(e.target.closest && e.target.closest('.meit-nis2__opt'));
		});
		form.addEventListener('keydown', function (e) {
			pointer = false;
			if (e.key === 'Enter' && e.target.type === 'radio') {
				e.preventDefault();
				if (!e.target.checked) { e.target.checked = true; }
				next.disabled = false;
				go();
			}
		});
		form.addEventListener('change', function (e) {
			if (e.target.type !== 'radio') { return; }
			next.disabled = false;
			if (pointer) {
				pointer = false;
				clearTimeout(timer);
				timer = setTimeout(go, 280);
			}
		});
		next.addEventListener('click', go);
		back.addEventListener('click', goBack);
		var re = $('[data-nis2-restart]', root);
		if (re) { re.addEventListener('click', restart); }
		var ed = $('[data-nis2-edit]', root);
		if (ed) { ed.addEventListener('click', goBack); }

		/* Im Ergebnis: Zurück zur letzten Frage per Escape */
		result.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { goBack(); }
		});

		show('sector', false);
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			next.disabled = !picked(current);
		});
	}

	function boot() {
		$$('[data-meit-nis2]').forEach(function (root) {
			if (root.getAttribute('data-ready')) { return; }
			root.setAttribute('data-ready', '1');
			init(root);
		});
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
}());
