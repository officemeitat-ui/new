/**
 * ME-IT: Schnellsuche (Strg+K, „/“ oder Lupe im Kopf).
 * Sucht in Seiten, häufigen Fragen und Ratgeber-Artikeln – direkt im Browser, ohne externe Dienste.
 */
(function () {
	'use strict';

	var cfg = window.meitSearch;
	var doc = document;
	var dlg = doc.querySelector('[data-meit-search]');
	if (!cfg || !dlg || typeof dlg.showModal !== 'function') { return; }
	doc.documentElement.classList.add('has-search');

	var input = dlg.querySelector('.meit-search__input');
	var list = dlg.querySelector('.meit-search__results');
	var status = dlg.querySelector('[data-search-status]');
	var index = null;
	var loading = null;
	var results = [];
	var active = 0;
	var lastFocus = null;

	var esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var norm = function (s) {
		return String(s).toLowerCase()
			.replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
			.normalize('NFD').replace(/[̀-ͯ]/g, '');
	};

	/* ---------- Aktionen ---------- */

	var actions = function () {
		var a = [];
		if (cfg.tel) { a.push({ t: 'Anrufen: ' + cfg.phone, d: 'Direkt mit ME-IT sprechen', u: cfg.tel, k: 'Aktion', i: 'phone', key: 'anrufen telefon nummer kontakt' }); }
		if (cfg.chat) { a.push({ t: 'KI-Assistent fragen', d: 'Antworten rund um die Uhr', u: '#ki-assistent', k: 'Aktion', i: 'sparkles', key: 'ki chat assistent frage hilfe' }); }
		if (cfg.callback) { a.push({ t: 'Rückruf anfordern', d: 'Wir melden uns bei Ihnen', u: '#rueckruf', k: 'Aktion', i: 'phone-callback', key: 'rueckruf zurueckrufen termin' }); }
		if (cfg.notfall) { a.push({ t: 'IT-Notfall: Sofortmaßnahmen', d: 'Hackerangriff, Erpressungstrojaner, Ausfall', u: cfg.notfall, k: 'Aktion', i: 'alert', key: 'notfall hacker angriff virus trojaner gehackt ausfall hilfe' }); }
		if (cfg.check) { a.push({ t: 'IT-Sicherheits-Check starten', d: '10 Fragen, 2 Minuten', u: cfg.check, k: 'Aktion', i: 'target', key: 'check test sicherheit selbsttest' }); }
		if (cfg.email) { a.push({ t: 'E-Mail schreiben', d: cfg.email, u: 'mailto:' + cfg.email, k: 'Aktion', i: 'mail', key: 'mail email schreiben kontakt' }); }
		return a;
	};

	/* ---------- Suche ---------- */

	var score = function (item, terms, q) {
		var t = norm(item.t);
		var hay = t + ' ' + norm(item.d || '') + ' ' + norm(item.p || '') + ' ' + (item.key || '');
		var s = 0;
		for (var i = 0; i < terms.length; i++) {
			var term = terms[i];
			if (hay.indexOf(term) < 0) { return 0; }
			if (t.indexOf(term) === 0) { s += 6; } else if (new RegExp('(^|[^a-z0-9])' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).test(t)) { s += 4; } else if (t.indexOf(term) > -1) { s += 3; } else { s += 1; }
		}
		if (t.indexOf(q) === 0) { s += 5; }
		if (item.k === 'Aktion') { s += 1; }
		if (item.k === 'Frage') { s -= 0.5; }
		return s;
	};

	var highlight = function (text, terms) {
		var out = esc(text);
		terms.forEach(function (term) {
			if (term.length < 2) { return; }
			var re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
			// Nur in Text außerhalb von bereits gesetzten Markierungen.
			out = out.split(/(<mark>.*?<\/mark>)/).map(function (part) {
				return part.indexOf('<mark>') === 0 ? part : part.replace(re, '<mark>$1</mark>');
			}).join('');
		});
		return out;
	};

	var icon = function (name) {
		return '<span class="meit-search__ico" style="--ico:url(' + esc(cfg.icons + (name || 'file-check')) + '.svg)" aria-hidden="true"></span>';
	};

	var render = function () {
		var raw = input.value.trim();
		var q = norm(raw);
		var terms = q.split(/\s+/).filter(Boolean);
		var acts = actions();
		var hits = 0;
		if (!q) {
			results = acts.concat((index || []).filter(function (x) { return x.k === 'Seite'; }).slice(0, 6));
		} else {
			var pool = acts.concat(index || []);
			results = pool.map(function (x) { return { x: x, s: score(x, terms, q) }; })
				.filter(function (r) { return r.s > 0; })
				.sort(function (a, b) { return b.s - a.s; })
				.slice(0, 9)
				.map(function (r) { return r.x; });
			hits = results.length;
			if (cfg.chat) {
				results.push({ t: 'KI-Assistent fragen: „' + raw + '“', d: 'Die Frage wird im Chat vorbereitet', u: '#ki-assistent', k: 'KI', i: 'sparkles', draft: raw });
			}
			results.push({ t: 'Im gesamten Text suchen: „' + raw + '“', d: 'WordPress-Suche über alle Inhalte', u: cfg.site + '?s=' + encodeURIComponent(raw), k: 'Suche', i: 'search' });
		}
		active = 0;
		var html = '';
		var lastGroup = '';
		results.forEach(function (r, i) {
			var group = !q ? (r.k === 'Aktion' ? 'Schnellzugriff' : 'Seiten') : '';
			if (group && group !== lastGroup) {
				html += '<li class="meit-search__group" role="presentation">' + group + '</li>';
				lastGroup = group;
			}
			html += '<li role="option" id="meit-sr-' + i + '" class="meit-search__item" data-i="' + i + '"' + (i === 0 ? ' aria-selected="true"' : '') + '>'
				+ icon(r.i)
				+ '<span class="meit-search__text"><span class="meit-search__title">' + highlight(r.t, terms) + '</span>'
				+ (r.d ? '<span class="meit-search__desc">' + (r.p ? esc(r.p) + ' · ' : '') + highlight(r.d, terms) + '</span>' : '')
				+ '</span><span class="meit-search__kind">' + esc(r.k) + '</span></li>';
		});
		if (q && !hits) {
			html = '<li class="meit-search__empty" role="presentation">Keine direkten Treffer. Versuchen Sie ein anderes Wort oder fragen Sie den KI-Assistenten.</li>' + html;
		}
		list.innerHTML = html;
		input.setAttribute('aria-activedescendant', results.length ? 'meit-sr-0' : '');
		// Gezählt werden nur echte Treffer, nicht die Einträge „KI fragen“ und „Im gesamten Text suchen“.
		status.textContent = q ? (hits ? hits + ' Treffer' : 'Keine direkten Treffer') : '';
	};

	var setActive = function (i) {
		var items = list.querySelectorAll('.meit-search__item');
		if (!items.length) { return; }
		active = (i + items.length) % items.length;
		Array.prototype.forEach.call(items, function (el, j) {
			el.setAttribute('aria-selected', j === active ? 'true' : 'false');
		});
		var el = items[active];
		input.setAttribute('aria-activedescendant', el.id);
		el.scrollIntoView({ block: 'nearest' });
	};

	var go = function (i) {
		var r = results[i];
		if (!r) { return; }
		if (r.draft) {
			try { sessionStorage.setItem('meitChatDraft', r.draft); } catch (e) { /* privat */ }
		}
		close();
		if (r.u.charAt(0) === '#') {
			var a = doc.createElement('a');
			a.href = r.u;
			doc.body.appendChild(a);
			a.click();
			a.remove();
			return;
		}
		window.location.href = r.u;
	};

	/* ---------- Öffnen / Schließen ---------- */

	var load = function () {
		if (index || loading) { return loading; }
		loading = window.fetch(cfg.index, { credentials: 'omit' })
			.then(function (r) { return r.json(); })
			.then(function (d) { index = d && d.items ? d.items : []; render(); })
			.catch(function () { index = []; });
		return loading;
	};

	var open = function () {
		if (dlg.open) { return; }
		lastFocus = doc.activeElement;
		load();
		dlg.showModal();
		doc.documentElement.classList.add('search-open');
		if (window.meitLenis) { window.meitLenis.stop(); }
		input.value = '';
		render();
		input.focus();
	};
	var close = function () {
		if (!dlg.open) { return; }
		dlg.close();
	};
	dlg.addEventListener('close', function () {
		doc.documentElement.classList.remove('search-open');
		if (window.meitLenis) { window.meitLenis.start(); }
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	});

	doc.addEventListener('click', function (e) {
		if (e.target.closest('[data-search-open]')) {
			e.preventDefault();
			open();
		}
	});
	dlg.addEventListener('click', function (e) {
		if (e.target === dlg || e.target.closest('[data-search-close]')) { close(); return; }
		var item = e.target.closest('.meit-search__item');
		if (item) { go(parseInt(item.getAttribute('data-i'), 10)); }
	});
	list.addEventListener('mousemove', function (e) {
		var item = e.target.closest('.meit-search__item');
		if (item) {
			var i = parseInt(item.getAttribute('data-i'), 10);
			if (i !== active) { setActive(i); }
		}
	});
	input.addEventListener('input', render);
	input.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
		if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
		if (e.key === 'Enter') { e.preventDefault(); go(active); }
	});
	doc.addEventListener('keydown', function (e) {
		var typing = e.target.closest && e.target.closest('input, textarea, select, [contenteditable="true"]');
		if ((e.key === 'k' || e.key === 'K') && (e.ctrlKey || e.metaKey)) {
			e.preventDefault();
			if (dlg.open) { close(); } else { open(); }
		} else if (e.key === '/' && !typing && !dlg.open) {
			e.preventDefault();
			open();
		}
	});
	// Mac-Nutzer sehen ⌘ statt Strg.
	if (/Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent)) {
		Array.prototype.forEach.call(doc.querySelectorAll('[data-kbd-mod]'), function (k) { k.textContent = '⌘'; });
	}
}());
