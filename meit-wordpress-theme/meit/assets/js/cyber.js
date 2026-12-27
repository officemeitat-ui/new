/*!
 * ME-IT Theme – Fragebogen mit Auswertung: Cyberversicherungs-Check (meit/cyber-check),
 * Microsoft-365-Check (meit/m365-check) und Netzwerk- & WLAN-Check (meit/netz-check),
 * gemeinsame Ausgabe in inc/fragebogen.php.
 * Wertet die Antworten beim Ausfüllen aus – nur im Browser, nichts wird übertragen.
 * Offene Punkte: „Nein“, „Weiß nicht“ und „Teilweise“; besonders wichtige Punkte (data-core) stehen
 * oben. Ist ein solcher Punkt offen, auch nur „teilweise“, lautet das Ergebnis „Lücken beim Grundschutz“. Vollständig ausgefüllt meldet der Check sein Ergebnis ans Sicherheitsprofil (nur auf Wunsch,
 * siehe profil.js) – unter dem Schlüssel aus data-config „pf“, sonst „cyber“.
 */
(function () {
	'use strict';

	var doc = document;
	var html = doc.documentElement;
	var roots = doc.querySelectorAll('[data-meit-cyber]');
	if (!roots.length) { return; }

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
	// Reihenfolge der offenen Punkte: fehlt vor unklar vor teilweise
	var SEV = { '0': 0, u: 1, '1': 2 };

	Array.prototype.forEach.call(roots, function (root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
		var T = cfg.t || {};
		var L = T.levels || {};
		var form = root.querySelector('.meit-cyb__form');
		var qs = Array.prototype.slice.call(root.querySelectorAll('.meit-cyb__q'));
		var dots = root.querySelectorAll('.meit-cyb__dots li');
		var count = root.querySelector('[data-cyb-count]');
		var mini = root.querySelector('[data-cyb-mini]');
		var miniBar = root.querySelector('[data-cyb-minibar]');
		var levelEl = root.querySelector('[data-cyb-level]');
		var textEl = root.querySelector('[data-cyb-text]');
		var gapsBox = root.querySelector('[data-cyb-gaps]');
		var gapsList = gapsBox ? gapsBox.querySelector('ol') : null;
		var resetBtn = root.querySelector('[data-cyb-reset]');
		var printBtn = root.querySelector('[data-cyb-print]');
		var talk = root.querySelector('[data-cyb-talk]');
		var ask = root.querySelector('[data-cyb-ask]');
		var dateEl = root.querySelector('[data-cyb-date]');
		var pfBox = root.querySelector('[data-cyb-pf]');
		var total = qs.length;
		var last = { gaps: [], level: 'start' };
		if (!form || !total) { return; }

		root.classList.add('is-js');

		var stateText = function (v) {
			return v === 'u' ? T.unknown : (v === '1' ? T.part : T.no);
		};

		var update = function () {
			var answered = 0;
			var met = 0;
			var gaps = [];
			qs.forEach(function (q, i) {
				var c = q.querySelector('input:checked');
				var v = c ? c.value : '';
				q.setAttribute('data-a', v);
				q.classList.toggle('is-answered', !!v);
				if (dots[i]) { dots[i].className = v ? 'is-' + ({ '2': 'yes', '1': 'part', '0': 'no', u: 'unk' })[v] : ''; }
				if (!v) { return; }
				answered++;
				if (v === '2') { met++; return; }
				gaps.push({
					v: v,
					i: i,
					core: q.getAttribute('data-core') === '1',
					short: q.getAttribute('data-short'),
					rec: q.getAttribute('data-rec'),
					link: q.getAttribute('data-link'),
					linkText: q.getAttribute('data-link-text')
				});
			});
			gaps.sort(function (a, b) {
				return (b.core - a.core) || (SEV[a.v] - SEV[b.v]) || (a.i - b.i);
			});

			var level;
			if (!answered) {
				level = 'start';
			} else if (answered < total) {
				level = 'run';
			} else if (gaps.some(function (g) { return g.core; })) {
				// Auch „teilweise“ bei einem Grundschutz-Punkt ist eine Lücke (etwa MFA nur für manche Konten).
				level = 'bad';
			} else {
				level = gaps.length ? 'mid' : 'good';
			}
			var info = L[level] || ['', ''];

			count.textContent = fmt(T.count, answered, total) + (answered ? ' · ' + fmt(T.met, met, total) : '');
			if (mini) { mini.textContent = fmt(T.countMini, answered, total); }
			if (miniBar) { miniBar.style.width = (answered / total * 100).toFixed(1) + '%'; }
			root.setAttribute('data-level', level);
			levelEl.textContent = info[0];
			textEl.textContent = level === 'run' && gaps.length ? '' : info[1];
			textEl.hidden = level === 'run' && gaps.length > 0;

			if (gapsList) {
				gapsList.innerHTML = gaps.map(function (g) {
					return '<li class="is-' + ({ '1': 'part', '0': 'no', u: 'unk' })[g.v] + '">' +
						'<span class="meit-cyb__gstate">' + esc(stateText(g.v)) + '</span>' +
						'<span class="meit-cyb__gbody"><strong>' + esc(g.short) + '</strong>' + (g.core ? ' <em class="meit-cyb__core">' + esc(T.core) + '</em>' : '') +
						'<span class="meit-cyb__grec">' + esc(g.rec) + '</span>' +
						(g.link ? '<a href="' + esc(g.link) + '">' + esc(fmt(T.more, g.linkText)) + '</a>' : '') + '</span></li>';
				}).join('');
				gapsBox.hidden = !gaps.length;
			}
			if (resetBtn) { resetBtn.hidden = !answered; }
			last = { gaps: gaps, level: level };

			// Fertig ausgefüllt: Ergebnis dem Sicherheitsprofil anbieten (nur im Browser, nur auf Wunsch)
			if (answered === total && pfBox) {
				(window.meitProfilQ = window.meitProfilQ || []).push([pfBox, cfg.pf || 'cyber', {
					level: level,
					title: info[0],
					label: fmt(T.label, met, total),
					todo: gaps.slice(0, 5).map(function (g) { return g.rec; })
				}]);
			}
		};

		form.addEventListener('change', update);
		update();
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			update();
		});

		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				form.reset();
				update();
				try { qs[0].querySelector('input').focus({ preventScroll: true }); } catch (e) {}
			});
		}

		// Anfrage vorbereiten: offene Punkte bzw. die Frage nach dem Kontakt in den Anfrage-Assistenten übernehmen
		var remember = function (text) {
			try { sessionStorage.setItem('meitAnfrageText', text); } catch (e) {}
		};
		var gapText = function () {
			return last.gaps.map(function (g) { return '– ' + g.short + ' (' + stateText(g.v) + ')'; }).join('\n');
		};
		if (talk) {
			talk.addEventListener('click', function () {
				remember(last.gaps.length ? T.mailHead + '\n' + gapText() : T.mailAsk);
			});
		}
		if (ask) {
			ask.addEventListener('click', function () {
				remember(T.mailAsk + (last.gaps.length ? '\n\n' + T.mailHead + '\n' + gapText() : ''));
			});
		}

		if (printBtn) {
			var done = function () {
				html.classList.remove('meit-cyb-printing');
				root.classList.remove('is-printing');
				if (dateEl) { dateEl.hidden = true; }
			};
			printBtn.addEventListener('click', function () {
				if (dateEl) {
					dateEl.textContent = fmt(T.date, new Date().toLocaleDateString('de-AT', { day: '2-digit', month: '2-digit', year: 'numeric' }));
					dateEl.hidden = false;
				}
				html.classList.add('meit-cyb-printing');
				root.classList.add('is-printing');
				window.print();
				// Manche Browser kennen kein afterprint – Aufräumen dann beim nächsten Scrollen.
				window.setTimeout(function () { window.addEventListener('scroll', done, { once: true }); }, 500);
			});
			window.addEventListener('afterprint', done);
		}
	});
}());
