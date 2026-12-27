/**
 * ME-IT – Anfrage-Assistent.
 * Macht aus dem normalen Formular drei kurze Schritte mit Fortschritt, prüft jeden Schritt,
 * sendet ohne Neuladen und zeigt eine Bestätigung. Ohne JavaScript bleibt es ein normales Formular.
 */
(function () {
	'use strict';

	var roots = document.querySelectorAll('[data-anfrage]');
	if (!roots.length || !window.fetch || !window.FormData) { return; }

	var REDUCE = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Für wen? – nach der Seite, von der Besucher kommen (Wortteile der Adresse).
	var WHO = {
		ordination: ['ordination', 'praxis'],
		privat: ['privatkunden', 'heimnetz', 'zuhause'],
		firma: ['neugruender', 'unternehmen', 'nis2']
	};

	var MSG = {
		thema: 'Bitte wählen Sie mindestens ein Thema oder „Etwas anderes“.',
		wer: 'Bitte wählen Sie, für wen die Anfrage ist.',
		eile: 'Bitte sagen Sie uns, wie dringend es ist.',
		name: 'Bitte geben Sie Ihren Namen an.',
		email: 'Bitte geben Sie eine gültige E-Mail-Adresse an.',
		telNeed: 'Für einen Rückruf brauchen wir Ihre Telefonnummer.',
		telBad: 'Bitte prüfen Sie die Telefonnummer.',
		consent: 'Bitte bestätigen Sie die Einwilligung.'
	};
	var STEP_OF = { thema: 1, wer: 2, eile: 2, nachricht: 2, name: 3, email: 3, tel: 3, consent: 3 };

	Array.prototype.forEach.call(roots, init);

	function init(root) {
		var form = root.querySelector('[data-af-form]');
		if (!form || form.hidden) { return; }

		var $ = function (sel) { return form.querySelector(sel); };
		var $$ = function (sel) { return Array.prototype.slice.call(form.querySelectorAll(sel)); };

		var steps = $$('[data-af-step]');
		var total = steps.length;
		var titles = steps.map(function (s) { var l = s.querySelector('legend'); return l ? l.textContent.trim() : ''; });
		var live = $('[data-af-live]');
		var bar = $('[data-af-bar]');
		var dots = $$('[data-af-dot]');
		var btnBack = $('[data-af-back]');
		var btnNext = $('[data-af-next]');
		var btnSend = $('[data-af-send]');
		var alertBox = $('[data-af-alert]');
		var done = root.querySelector('[data-af-done]');
		var cur = 1;
		var wegTouched = false;
		var wegStart = $$('input[name="weg"]').reduce(function (v, i) { return i.defaultChecked ? i.value : v; }, 'email');

		// Cloudflare Turnstile (nur wenn eingerichtet): startet bei der ersten Eingabe, damit die
		// Prüfung beim Absenden längst fertig ist.
		var tsBox = $('[data-af-ts]');
		var ts = tsBox && window.meitTurnstile ? window.meitTurnstile.widget(tsBox, 'anfrage') : null;
		if (ts) {
			var primeTs = function () {
				['pointerdown', 'focusin', 'keydown'].forEach(function (t) { form.removeEventListener(t, primeTs); });
				ts.prime().catch(function () { /* Meldung erst beim Absenden */ });
			};
			['pointerdown', 'focusin', 'keydown'].forEach(function (t) { form.addEventListener(t, primeTs); });
		}

		root.classList.add('is-stepped');
		form.noValidate = true;

		/* ---------- Hilfen ---------- */

		// Höhe der schwebenden Kopfleiste (scroll-padding-top der Seite): darunter soll nichts verschwinden.
		function headerSpace() {
			return parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
		}

		function val(name) {
			var el = form.querySelector('input[name="' + name + '"]:checked');
			return el ? el.value : '';
		}
		function field(name) { return form.elements[name]; }
		function setRadio(name, value) {
			var el = form.querySelector('input[name="' + name + '"][value="' + value + '"]');
			if (el && !el.checked) { el.checked = true; el.dispatchEvent(new Event('change', { bubbles: true })); }
		}
		function labelOf(input) {
			var l = input.closest('label');
			if (!l) { return input.value; }
			var t = l.querySelector('.meit-anfrage__tile-title');
			if (t) { return t.textContent.trim(); }
			var s = l.querySelector('strong');
			var m = l.querySelector('small');
			if (s) { return s.textContent.trim() + (m ? ' – ' + m.textContent.trim() : ''); }
			return l.textContent.trim();
		}

		/* ---------- Schritte ---------- */

		function show(n, dir, focus) {
			cur = n;
			steps.forEach(function (s, i) {
				var on = i + 1 === n;
				s.hidden = !on;
				s.classList.remove('is-in', 'is-in-back');
				if (on && dir && !REDUCE) {
					void s.offsetWidth; // Animation neu starten
					s.classList.add(dir < 0 ? 'is-in-back' : 'is-in');
				}
			});
			dots.forEach(function (d) {
				var k = parseInt(d.getAttribute('data-af-dot'), 10);
				d.classList.toggle('is-current', k === n);
				d.classList.toggle('is-done', k < n);
			});
			if (bar) { bar.style.transform = 'scaleX(' + (n / total) + ')'; }
			btnBack.hidden = n === 1;
			btnNext.hidden = n === total;
			btnSend.hidden = n !== total;
			if (live && dir) { live.textContent = 'Schritt ' + n + ' von ' + total + ': ' + titles[n - 1]; }
			if (focus) {
				var top = form.getBoundingClientRect().top;
				if (top < headerSpace() || top > window.innerHeight * 0.6) {
					form.scrollIntoView({ behavior: REDUCE ? 'auto' : 'smooth', block: 'start' });
				}
				var first = steps[n - 1].querySelector('input:not([type="hidden"]):not([tabindex="-1"]), textarea');
				// Erstes Feld des Schritts; ist es eine Optionsgruppe, deren gewählte Option.
				var target = first;
				if (first && first.type === 'radio') {
					var picked = steps[n - 1].querySelector('input[type="radio"][name="' + first.name + '"]:checked');
					if (picked) { target = picked; }
				}
				if (target) { target.focus({ preventScroll: true }); }
			}
		}

		function clearErrors(n) {
			steps[n - 1].querySelectorAll('[data-af-err]').forEach(function (e) { e.hidden = true; e.textContent = ''; });
			steps[n - 1].querySelectorAll('[aria-invalid]').forEach(function (e) { e.removeAttribute('aria-invalid'); });
		}

		function showErrors(errs) {
			var keys = Object.keys(errs);
			keys.forEach(function (k) {
				var box = form.querySelector('[data-af-err="' + k + '"]');
				if (box) { box.textContent = errs[k]; box.hidden = false; }
				var inputs = k === 'thema' ? $$('input[name="thema[]"]') : $$('[name="' + k + '"]');
				inputs.forEach(function (i) { i.setAttribute('aria-invalid', 'true'); });
			});
			return keys;
		}

		function check(n) {
			clearErrors(n);
			var e = {};
			if (n === 1 && !form.querySelector('input[name="thema[]"]:checked')) { e.thema = MSG.thema; }
			if (n === 2) {
				if (!val('wer')) { e.wer = MSG.wer; }
				if (!val('eile')) { e.eile = MSG.eile; }
			}
			if (n === 3) {
				var name = field('name').value.trim();
				var mail = field('email').value.trim();
				var tel = field('tel').value.trim();
				if (name.length < 2) { e.name = MSG.name; }
				if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(mail)) { e.email = MSG.email; }
				if (tel && (!/^\+?[0-9 ()\/.-]{6,30}$/.test(tel) || tel.replace(/\D/g, '').length < 6)) { e.tel = MSG.telBad; }
				else if (!tel && val('weg') === 'telefon') { e.tel = MSG.telNeed; }
				if (!field('consent').checked) { e.consent = MSG.consent; }
			}
			var keys = showErrors(e);
			if (keys.length) {
				var first = keys[0] === 'thema' ? form.querySelector('input[name="thema[]"]') : form.querySelector('[name="' + keys[0] + '"]');
				if (first) { first.focus(); }
				if (live) { live.textContent = e[keys[0]]; }
				return false;
			}
			return true;
		}

		function goNext() {
			if (!check(cur)) { return; }
			show(Math.min(total, cur + 1), 1, true);
		}

		btnNext.addEventListener('click', goNext);
		btnBack.addEventListener('click', function () { show(Math.max(1, cur - 1), -1, true); });

		// Enter in einem Eingabefeld: weiter statt absenden (außer im letzten Schritt). Links und Knöpfe
		// behalten ihr eigenes Enter, etwa die Telefonnummer im Notfall-Kasten.
		form.addEventListener('keydown', function (ev) {
			if (ev.key !== 'Enter' || ev.target.tagName !== 'INPUT') { return; }
			if (cur < total) { ev.preventDefault(); goNext(); }
		});

		/* ---------- Antworten, die etwas verändern ---------- */

		function syncWho() {
			var privat = val('wer') === 'privat';
			var size = $('[data-af-size]');
			var company = $('[data-af-company]');
			if (size) { size.hidden = privat; }
			if (company) { company.hidden = privat; }
			if (privat) { $$('input[name="groesse"]').forEach(function (i) { i.checked = false; }); }
		}
		function syncUrgent() {
			var urgent = val('eile') === 'heute';
			var box = $('[data-af-urgent]');
			if (box) { box.hidden = !urgent; }
			// Automatik nur, solange niemand den Rückmeldeweg selbst gewählt hat – in beide Richtungen.
			if (!wegTouched) { setRadio('weg', urgent ? 'telefon' : wegStart); }
		}
		function syncTel() {
			var need = val('weg') === 'telefon';
			var opt = $('[data-af-tel-opt]');
			if (opt) { opt.hidden = need; }
			field('tel').required = need;
		}

		form.addEventListener('change', function (ev) {
			var n = ev.target.name;
			if (n === 'wer') { syncWho(); }
			if (n === 'eile') { syncUrgent(); }
			if (n === 'weg') {
				if (ev.isTrusted) { wegTouched = true; }
				syncTel();
			}
			// Fehler verschwinden, sobald etwas gewählt wird.
			var key = n === 'thema[]' ? 'thema' : n;
			var box = form.querySelector('[data-af-err="' + key + '"]');
			if (box && !box.hidden && (ev.target.checked || ev.target.type === 'text')) {
				box.hidden = true;
				(key === 'thema' ? $$('input[name="thema[]"]') : $$('[name="' + key + '"]')).forEach(function (i) { i.removeAttribute('aria-invalid'); });
			}
		});
		form.addEventListener('input', function (ev) {
			if (ev.target.getAttribute('aria-invalid') === 'true') {
				ev.target.removeAttribute('aria-invalid');
				var box = form.querySelector('[data-af-err="' + ev.target.name + '"]');
				if (box) { box.hidden = true; }
			}
		});

		/* ---------- Text aus dem Sicherheitsprofil übernehmen („Ergebnis mit ME-IT besprechen“) ---------- */

		(function () {
			var text = '';
			try {
				text = sessionStorage.getItem('meitAnfrageText') || '';
				sessionStorage.removeItem('meitAnfrageText');
			} catch (e) { return; }
			var box = form.querySelector('[data-af-message]');
			if (!text || !box || box.value.trim()) { return; }
			box.value = text.slice(0, parseInt(box.getAttribute('maxlength'), 10) || 3000);
			box.dispatchEvent(new Event('input', { bubbles: true }));
		}());

		/* ---------- Vorauswahl nach der Seite, von der Besucher kommen ---------- */

		(function () {
			var ref;
			try { ref = new URL(document.referrer); } catch (e) { return; }
			if (ref.host !== location.host || ref.pathname === location.pathname) { return; }
			var path = ref.pathname.toLowerCase();
			if (!form.querySelector('input[name="thema[]"]:checked')) {
				var map = {};
				try { map = JSON.parse(root.getAttribute('data-af-map') || '{}'); } catch (e) { map = {}; }
				Object.keys(map).some(function (slug) {
					var hit = (map[slug] || []).some(function (k) { return path.indexOf(k) !== -1; });
					if (hit) {
						var box = form.querySelector('input[name="thema[]"][value="' + slug + '"]');
						if (box) {
							box.checked = true;
							var note = $('[data-af-auto]');
							if (note) { note.hidden = false; }
						}
					}
					return hit;
				});
			}
			Object.keys(WHO).some(function (who) {
				var hit = WHO[who].some(function (k) { return path.indexOf(k) !== -1; });
				if (hit) { setRadio('wer', who); }
				return hit;
			});
		}());

		/* ---------- Senden ---------- */

		function summary() {
			var items = [];
			var topics = $$('input[name="thema[]"]:checked').map(labelOf);
			if (topics.length) { items.push(['Thema', topics.join(', ')]); }
			var who = form.querySelector('input[name="wer"]:checked');
			if (who) { items.push(['Für', labelOf(who)]); }
			var eile = form.querySelector('input[name="eile"]:checked');
			if (eile) { items.push(['Dringlichkeit', labelOf(eile)]); }
			var weg = form.querySelector('input[name="weg"]:checked');
			if (weg) { items.push(['Rückmeldung per', labelOf(weg)]); }
			return items;
		}

		function mailtoHref() {
			var lines = summary().map(function (i) { return i[0] + ': ' + i[1]; });
			lines.push('', field('nachricht').value.trim(), '', 'Name: ' + field('name').value.trim());
			if (field('firma').value.trim()) { lines.push('Firma: ' + field('firma').value.trim()); }
			if (field('tel').value.trim()) { lines.push('Telefon: ' + field('tel').value.trim()); }
			return 'mailto:' + (root.getAttribute('data-af-mail') || '') +
				'?subject=' + encodeURIComponent('Anfrage über die Website') +
				'&body=' + encodeURIComponent(lines.join('\n').slice(0, 1500));
		}

		function fail(text, offerMail) {
			alertBox.textContent = text || ('Das hat leider nicht geklappt. Bitte rufen Sie uns an: ' + (root.getAttribute('data-af-phone') || '') + '.');
			if (offerMail) {
				var a = document.createElement('a');
				a.href = mailtoHref();
				a.className = 'meit-anfrage__mailto';
				a.textContent = 'Anfrage stattdessen mit Ihrem E-Mail-Programm senden';
				alertBox.appendChild(document.createTextNode(' '));
				alertBox.appendChild(a);
			}
			alertBox.hidden = false;
		}

		function finish(data) {
			if (window.meitTrack) { window.meitTrack('generate_lead', { meit_formular: 'anfrage' }); }
			var title = done.querySelector('[data-af-done-title]');
			var text = done.querySelector('[data-af-done-text]');
			var list = done.querySelector('[data-af-summary]');
			if (title && data.reply) { title.textContent = data.reply; }
			if (text && data.next) { text.textContent = data.next; }
			if (list) {
				list.textContent = '';
				summary().forEach(function (i) {
					var li = document.createElement('li');
					var b = document.createElement('span');
					b.textContent = i[0];
					li.appendChild(b);
					li.appendChild(document.createTextNode(i[1]));
					list.appendChild(li);
				});
				list.hidden = !list.children.length;
			}
			form.hidden = true;
			var head = root.querySelector('.meit-anfrage__head');
			if (head) { head.hidden = true; }
			done.hidden = false;
			if (!REDUCE) { done.classList.add('is-in'); }
			var top = root.getBoundingClientRect().top;
			if (top < headerSpace()) { root.scrollIntoView({ behavior: REDUCE ? 'auto' : 'smooth', block: 'start' }); }
			done.focus({ preventScroll: true });
		}

		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			if (cur < total) { goNext(); return; }
			for (var n = 1; n <= total; n++) {
				if (!check(n)) { if (n !== cur) { show(n, -1, false); check(n); } return; }
			}
			alertBox.hidden = true;
			btnSend.disabled = true;
			btnSend.classList.add('is-busy');
			btnSend.setAttribute('aria-busy', 'true');

			var verify = ts
				? ts.token(25000).catch(function (err) { var e = new Error('turnstile'); e.ts = (err && err.message) || 'unknown'; throw e; })
				: Promise.resolve('');

			verify
				.then(function () {
					return fetch(root.getAttribute('data-af-rest'), {
						method: 'POST',
						body: new FormData(form),
						credentials: 'same-origin',
						headers: { Accept: 'application/json' }
					});
				})
				.then(function (r) { return r.json(); })
				.then(function (d) {
					if (d && d.ok) { finish(d); return; }
					// Token wurde am Server geprüft (verbraucht): für den nächsten Versuch neu holen.
					if (ts && !(d && d.errors && Object.keys(d.errors).length)) { ts.used(); }
					if (d && d.errors && Object.keys(d.errors).length) {
						var keys = Object.keys(d.errors);
						var step = Math.min.apply(null, keys.map(function (k) { return STEP_OF[k] || total; }));
						show(step, step < cur ? -1 : 0, false);
						steps.forEach(function (s, i) { clearErrors(i + 1); });
						showErrors(d.errors);
						var first = keys[0] === 'thema' ? form.querySelector('input[name="thema[]"]') : form.querySelector('[name="' + keys[0] + '"]');
						if (first) { first.focus(); }
						return;
					}
					fail(d && d.reply, !!(d && d.mailto));
				})
				.catch(function (e) {
					if (e && e.ts) {
						var tel = root.getAttribute('data-af-phone') || '';
						fail(e.ts === 'challenge'
							? 'Die Sicherheitsprüfung von Cloudflare hat Ihren Browser leider nicht bestätigt. Bitte laden Sie die Seite neu und versuchen Sie es noch einmal. Sie können uns auch anrufen: ' + tel + '.'
							: 'Die Sicherheitsprüfung von Cloudflare ließ sich nicht laden. Vielleicht blockiert ein Werbe- oder Skriptblocker sie. Bitte versuchen Sie es noch einmal oder rufen Sie uns an: ' + tel + '.', true);
						return;
					}
					fail('', true);
				})
				.then(function () {
					btnSend.disabled = false;
					btnSend.classList.remove('is-busy');
					btnSend.removeAttribute('aria-busy');
				});
		});

		// Weicht der Rückmeldeweg von der Automatik ab, war es eine eigene Wahl (wiederhergestellte Eingaben).
		function syncAll() {
			if (val('weg') !== (val('eile') === 'heute' ? 'telefon' : wegStart)) { wegTouched = true; }
			syncWho();
			syncUrgent();
			syncTel();
		}
		syncAll();
		show(1, 0, false);
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			syncAll();
		});
	}
}());
