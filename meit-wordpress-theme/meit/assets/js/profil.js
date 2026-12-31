/**
 * ME-IT Sicherheitsprofil: Ergebnisse der Selbsttests zusammen ansehen.
 *
 * Gespeichert wird nur, wenn Besucher bei einem Test „Im Profil merken“ wählen – und nur im eigenen Browser
 * (localStorage, Schlüssel meitProfil / meitProfilOn). Nichts davon geht an den Server.
 *
 * Tools melden ihr Ergebnis so (Reihenfolge beim Laden egal):
 *   (window.meitProfilQ = window.meitProfilQ || []).push([ergebnisBereich, 'backup', { level, title, label, todo }]);
 * level: good | mid | bad | info · todo: kurze nächste Schritte (höchstens 5).
 */
(function () {
	'use strict';

	var cfg = window.meitProfilCfg || {};
	var T = cfg.t || {};
	var TOOLS = cfg.tools || {};
	var KEY = 'meitProfil';
	var ON = 'meitProfilOn';
	var OLD = 183 * 864e5;
	var LEVELS = ['good', 'mid', 'bad', 'info'];
	var RANK = { bad: 0, mid: 1, info: 2, good: 3 };
	var doc = document;
	var html = doc.documentElement;

	var esc = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var fmt = function (s) {
		var args = arguments;
		var i = 0;
		return String(s || '').replace(/%(\d)\$[sd]|%[sd]/g, function (m, n) { return n ? args[+n] : args[++i]; });
	};
	var cut = function (s, n) {
		s = String(s == null ? '' : s).replace(/\s+/g, ' ').trim();
		return s.length > n ? s.slice(0, n - 1) + '…' : s;
	};

	var ICON_CHECK = '<svg class="meit-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var ICON_SAVE = '<svg class="meit-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V6l-8-3Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var ICON_ARROW = '<svg class="meit-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	/* ---------- Speicher (nur im Browser) ---------- */

	var store = {
		on: function () {
			try { return localStorage.getItem(ON) === '1'; } catch (e) { return false; }
		},
		load: function () {
			try {
				var p = JSON.parse(localStorage.getItem(KEY) || '{}');
				return p && typeof p === 'object' && !Array.isArray(p) ? p : {};
			} catch (e) { return {}; }
		},
		save: function (key, data) {
			try {
				var p = store.load();
				p[key] = clean(data);
				localStorage.setItem(KEY, JSON.stringify(p));
				localStorage.setItem(ON, '1');
				return true;
			} catch (e) { return false; }
		},
		clear: function () {
			try { localStorage.removeItem(KEY); localStorage.removeItem(ON); } catch (e) {}
		}
	};

	function clean(d) {
		d = d || {};
		var todo = Array.isArray(d.todo) ? d.todo : [];
		return {
			level: LEVELS.indexOf(d.level) !== -1 ? d.level : 'info',
			title: cut(d.title, 140),
			label: cut(d.label, 90),
			todo: todo.filter(Boolean).slice(0, 5).map(function (t) { return cut(t, 220); }),
			at: Date.now()
		};
	}

	/* ---------- Angebot im Ergebnis der Tests ---------- */

	function offer(box, key, data) {
		if (!cfg.url || !box || !TOOLS[key] || !data) { return; }
		var bar = null;
		Array.prototype.some.call(box.children, function (c) {
			if (c.classList && c.classList.contains('meit-pf-offer')) { bar = c; return true; }
			return false;
		});
		if (!bar) {
			bar = doc.createElement('div');
			bar.className = 'meit-pf-offer';
			box.appendChild(bar);
		}
		bar._pf = { key: key, data: data };
		if (store.on()) {
			if (store.save(key, data)) { saved(bar, false); } else { failed(bar); }
			return;
		}
		if (bar.classList.contains('is-ask')) { return; }
		bar.className = 'meit-pf-offer is-ask';
		bar.innerHTML = '<span class="meit-pf-offer__icon">' + ICON_SAVE + '</span>' +
			'<p class="meit-pf-offer__text"><strong>' + esc(T.offerTitle) + '</strong> ' + esc(T.offerText) + '</p>' +
			'<button type="button" class="meit-pf-offer__btn">' + esc(T.offerBtn) + '</button>';
		bar.querySelector('button').addEventListener('click', function () {
			if (store.save(bar._pf.key, bar._pf.data)) { saved(bar, true); } else { failed(bar); }
		});
	}

	function saved(bar, focus) {
		if (bar.classList.contains('is-saved')) { return; }
		bar.className = 'meit-pf-offer is-saved';
		bar.innerHTML = '<span class="meit-pf-offer__icon">' + ICON_CHECK + '</span>' +
			'<p class="meit-pf-offer__text"' + (focus ? ' role="status"' : '') + '>' + esc(T.saved) + '</p>' +
			'<a class="meit-pf-offer__link" href="' + esc(cfg.url) + '">' + esc(T.open) + ICON_ARROW + '</a>';
		if (focus) {
			var a = bar.querySelector('a');
			try { a.focus({ preventScroll: true }); } catch (e) { a.focus(); }
		}
	}

	function failed(bar) {
		bar.className = 'meit-pf-offer is-failed';
		bar.innerHTML = '<p class="meit-pf-offer__text" role="status">' + esc(T.failed) + '</p>';
	}

	var handle = function (a) {
		try { if (a && a.length === 3) { offer(a[0], a[1], a[2]); } } catch (e) {}
	};
	var queued = window.meitProfilQ;
	window.meitProfilQ = { push: handle };
	if (Array.isArray(queued)) { queued.forEach(handle); }

	/* ---------- Profil-Block ---------- */

	var dayStart = function (ms) { var d = new Date(ms); d.setHours(0, 0, 0, 0); return d.getTime(); };
	var when = function (at) {
		var days = Math.round((dayStart(Date.now()) - dayStart(at)) / 864e5);
		if (days <= 0) { return T.today; }
		if (days === 1) { return T.yesterday; }
		if (days < 14) { return fmt(T.daysAgo, days); }
		return fmt(T.on, new Date(at).toLocaleDateString('de-AT', { day: '2-digit', month: '2-digit', year: 'numeric' }));
	};

	function entries(p) {
		return Object.keys(TOOLS).filter(function (k) { return p[k] && p[k].at; }).map(function (k) {
			return { key: k, d: p[k], order: Object.keys(TOOLS).indexOf(k) };
		});
	}

	function overall(list) {
		if (!list.length) { return 'none'; }
		var lv = list.map(function (e) { return e.d.level; });
		if (lv.indexOf('bad') !== -1) { return 'bad'; }
		if (lv.indexOf('mid') !== -1) { return 'mid'; }
		if (lv.indexOf('good') === -1) { return 'start'; }
		return list.length >= Object.keys(TOOLS).length ? 'good' : 'partial';
	}

	// Nächste Schritte reihum: zuerst der wichtigste Punkt jedes Tests (ernste Lücken vorn), dann der zweite …
	function todos(list) {
		var out = [];
		var seen = {};
		var sorted = list.slice().sort(function (a, b) { return (RANK[a.d.level] - RANK[b.d.level]) || (a.order - b.order); });
		for (var round = 0; round < 5 && out.length < 8; round++) {
			sorted.forEach(function (e) {
				var t = (e.d.todo || [])[round];
				if (!t || seen[t] || out.length >= 8) { return; }
				seen[t] = 1;
				out.push({ text: t, key: e.key, level: e.d.level });
			});
		}
		return out;
	}

	function render(root) {
		var p = store.load();
		var list = entries(p);
		var total = Object.keys(TOOLS).length;
		var state = overall(list);
		var q = function (s) { return root.querySelector(s); };

		Object.keys(TOOLS).forEach(function (k) {
			var li = q('[data-pf-tool="' + k + '"]');
			if (!li) { return; }
			var d = p[k];
			var chip = li.querySelector('[data-pf-chip]');
			var label = li.querySelector('[data-pf-label]');
			var title = li.querySelector('[data-pf-title]');
			var link = li.querySelector('[data-pf-link-text]');
			if (!label.hasAttribute('data-desc')) { label.setAttribute('data-desc', label.textContent); }
			var old = d && d.at && Date.now() - d.at > OLD;
			li.classList.toggle('is-old', !!old);
			if (d && d.at) {
				li.setAttribute('data-level', d.level);
				chip.textContent = (T.levels || {})[d.level] || '';
				label.textContent = [d.label, when(d.at)].filter(Boolean).join(' · ') + (old ? ' · ' + T.old : '');
				var showTitle = d.title && d.title.toLowerCase() !== String(chip.textContent).toLowerCase();
				title.textContent = showTitle ? d.title : '';
				title.hidden = !showTitle;
				if (link) { link.textContent = T.again; }
			} else {
				li.setAttribute('data-level', 'open');
				chip.textContent = (T.levels || {}).open || '';
				label.textContent = label.getAttribute('data-desc');
				title.hidden = true;
				if (link) { link.textContent = T.start; }
			}
		});

		var sum = q('[data-pf-summary]');
		sum.setAttribute('data-state', state);
		q('[data-pf-done]').textContent = String(list.length);
		q('[data-pf-ring]').style.strokeDasharray = (list.length / total * 100).toFixed(1) + ' 100';
		q('[data-pf-progress]').textContent = fmt(T.progress, list.length, total);
		var v = (T.overall || {})[state] || ['', ''];
		q('[data-pf-vtitle]').textContent = v[0];
		q('[data-pf-vtext]').textContent = v[1];

		var tl = todos(list);
		var box = q('[data-pf-todo-box]');
		box.hidden = !list.length;
		q('[data-pf-todo]').innerHTML = tl.length ? tl.map(function (t) {
			var tool = TOOLS[t.key] || {};
			var from = fmt(T.todoFrom, tool.title || '');
			return '<li data-level="' + esc(t.level) + '"><span>' + esc(t.text) + '</span> ' +
				(tool.url ? '<a href="' + esc(tool.url) + '">' + esc(from) + '</a>' : '<small>' + esc(from) + '</small>') + '</li>';
		}).join('') : '<li class="is-none">' + esc(T.todoNone) + '</li>';

		q('[data-pf-actions]').hidden = !list.length;
		root.classList.toggle('has-data', list.length > 0);
		root._pfList = list;
	}

	function mailText(list) {
		var lines = [T.mailIntro, ''];
		list.forEach(function (e) {
			var tool = TOOLS[e.key] || {};
			var lv = (T.levels || {})[e.d.level];
			var bits = [lv, e.d.title && String(e.d.title).toLowerCase() !== String(lv).toLowerCase() ? e.d.title : '', e.d.label].filter(Boolean);
			lines.push('– ' + tool.title + ': ' + bits.join(' · ') + ' (' + when(e.d.at) + ')');
		});
		var tl = todos(list);
		if (tl.length) {
			lines.push('', T.mailTodo);
			tl.forEach(function (t) { lines.push('– ' + t.text); });
		}
		lines.push('', T.mailNote);
		return lines.join('\n').slice(0, 2900);
	}

	function init(root) {
		var status = root.querySelector('[data-pf-status]');
		var clearBtn = root.querySelector('[data-pf-clear]');
		var talk = root.querySelector('[data-pf-talk]');
		var printBtn = root.querySelector('[data-pf-print]');
		var dateEl = root.querySelector('[data-pf-date]');
		var armed = 0;

		root.classList.add('is-ready');
		render(root);

		if (talk) {
			if (!cfg.contact) {
				talk.hidden = true;
			} else {
				talk.href = cfg.contact;
				talk.addEventListener('click', function () {
					try { sessionStorage.setItem('meitAnfrageText', mailText(root._pfList || [])); } catch (e) {}
				});
			}
		}

		if (printBtn) {
			printBtn.addEventListener('click', function () {
				if (dateEl) {
					dateEl.textContent = fmt(T.printDate, new Date().toLocaleDateString('de-AT', { day: '2-digit', month: '2-digit', year: 'numeric' }));
					dateEl.hidden = false;
				}
				html.classList.add('meit-pf-printing');
				window.print();
				// Manche Browser kennen kein afterprint – Aufräumen dann beim nächsten Klick oder Scrollen.
				window.setTimeout(function () { window.addEventListener('scroll', done, { once: true }); }, 500);
			});
			var done = function () {
				html.classList.remove('meit-pf-printing');
				if (dateEl) { dateEl.hidden = true; }
			};
			window.addEventListener('afterprint', done);
		}

		if (clearBtn) {
			var reset = function () {
				armed = 0;
				clearBtn.classList.remove('is-armed');
				clearBtn.textContent = T.clear;
			};
			clearBtn.addEventListener('click', function () {
				if (!armed) {
					armed = window.setTimeout(reset, 5000);
					clearBtn.classList.add('is-armed');
					clearBtn.textContent = T.clearAsk;
					return;
				}
				window.clearTimeout(armed);
				reset();
				store.clear();
				render(root);
				status.textContent = T.cleared;
				var title = root.querySelector('.meit-pf__title');
				if (title) {
					title.setAttribute('tabindex', '-1');
					try { title.focus({ preventScroll: true }); } catch (e) { title.focus(); }
				}
			});
			clearBtn.addEventListener('blur', function () { if (armed) { window.clearTimeout(armed); reset(); } });
		}
	}

	var roots = Array.prototype.slice.call(doc.querySelectorAll('[data-meit-profil]'));
	roots.forEach(init);
	// Sprungziel #sicherheitsprofil auch dann, wenn der Abschnitt keinen HTML-Anker hat
	if (roots.length && !doc.getElementById('sicherheitsprofil')) {
		roots[0].id = 'sicherheitsprofil';
		if (window.location.hash === '#sicherheitsprofil') { roots[0].scrollIntoView(); }
	}
	var renderAll = function () { roots.forEach(render); };
	// Andere Tabs (Test in neuem Tab gemacht) und Zurück-Taste (Seite aus dem Zwischenspeicher).
	window.addEventListener('storage', function (e) { if (e.key === null || e.key === KEY || e.key === ON) { renderAll(); } });
	window.addEventListener('pageshow', function (e) { if (e.persisted) { renderAll(); } });
}());
