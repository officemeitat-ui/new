/**
 * ME-IT – Kontaktformular.
 * Prüft die Angaben, sendet ohne Neuladen und zeigt eine Bestätigung. Ohne JavaScript bleibt es ein normales Formular.
 */
(function () {
	'use strict';

	var roots = document.querySelectorAll('[data-anfrage]');
	if (!roots.length || !window.fetch || !window.FormData) { return; }

	var REDUCE = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	var MSG = {
		name: 'Bitte geben Sie Ihren Namen an.',
		email: 'Bitte geben Sie eine gültige E-Mail-Adresse an.',
		telBad: 'Bitte prüfen Sie die Telefonnummer.',
		nachricht: 'Bitte schreiben Sie uns kurz, worum es geht.',
		consent: 'Bitte bestätigen Sie die Einwilligung.'
	};
	Array.prototype.forEach.call(roots, init);

	function init(root) {
		var form = root.querySelector('[data-af-form]');
		if (!form || form.hidden) { return; }

		var $ = function (sel) { return form.querySelector(sel); };
		var $$ = function (sel) { return Array.prototype.slice.call(form.querySelectorAll(sel)); };

		var live = $('[data-af-live]');
		var btnSend = $('[data-af-send]');
		var alertBox = $('[data-af-alert]');
		var done = root.querySelector('[data-af-done]');
		var topic = $('[data-af-topic]');
		var eile = $('[data-af-eile]');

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

		form.noValidate = true;

		/* ---------- Hilfen ---------- */

		// Höhe der schwebenden Kopfleiste (scroll-padding-top der Seite): darunter soll nichts verschwinden.
		function headerSpace() {
			return parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
		}

		function field(name) { return form.elements[name]; }

		function clearErrors() {
			$$('[data-af-err]').forEach(function (e) { e.hidden = true; e.textContent = ''; });
			$$('[aria-invalid]').forEach(function (e) { e.removeAttribute('aria-invalid'); });
		}

		// Meldungen unter den Feldern zeigen und zum ersten betroffenen Feld (in der Reihenfolge der Seite) springen.
		function showErrors(errs) {
			clearErrors();
			var first = null;
			$$('[data-af-err]').forEach(function (box) {
				var k = box.getAttribute('data-af-err');
				if (!errs[k]) { return; }
				box.textContent = errs[k];
				box.hidden = false;
				field(k).setAttribute('aria-invalid', 'true');
				if (!first) { first = field(k); if (live) { live.textContent = errs[k]; } }
			});
			if (first) { first.focus(); }
			return !!first;
		}

		function check() {
			var e = {};
			var tel = field('tel').value.trim();
			if (field('name').value.trim().length < 2) { e.name = MSG.name; }
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(field('email').value.trim())) { e.email = MSG.email; }
			if (tel && (!/^\+?[0-9 ()\/.-]{6,30}$/.test(tel) || tel.replace(/\D/g, '').length < 6)) { e.tel = MSG.telBad; }
			if (field('nachricht').value.trim().length < 3) { e.nachricht = MSG.nachricht; }
			if (!field('consent').checked) { e.consent = MSG.consent; }
			return !showErrors(e);
		}

		/* ---------- Antworten, die etwas verändern ---------- */

		function syncUrgent() {
			var box = $('[data-af-urgent]');
			if (box) { box.hidden = !eile.checked; }
		}
		eile.addEventListener('change', syncUrgent);

		// Fehler verschwinden, sobald das Feld geändert wird.
		['input', 'change'].forEach(function (type) {
			form.addEventListener(type, function (ev) {
				if (ev.target.getAttribute('aria-invalid') !== 'true') { return; }
				ev.target.removeAttribute('aria-invalid');
				var box = form.querySelector('[data-af-err="' + ev.target.name + '"]');
				if (box) { box.hidden = true; }
			});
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
			if (topic.value) { return; }
			var map = {};
			try { map = JSON.parse(root.getAttribute('data-af-map') || '{}'); } catch (e) { map = {}; }
			Object.keys(map).some(function (slug) {
				var hit = (map[slug] || []).some(function (k) { return path.indexOf(k) !== -1; });
				if (hit) { topic.value = slug; }
				return hit;
			});
		}());

		/* ---------- Senden ---------- */

		function summary() {
			var items = [];
			if (topic.value) { items.push(['Thema', topic.options[topic.selectedIndex].text]); }
			if (eile.checked) { items.push(['Dringend', 'Ja, etwas steht still']); }
			if (field('tel').value.trim()) { items.push(['Telefon', field('tel').value.trim()]); }
			items.push(['E-Mail', field('email').value.trim()]);
			return items;
		}

		function mailtoHref() {
			var lines = summary().map(function (i) { return i[0] + ': ' + i[1]; });
			lines.push('', field('nachricht').value.trim(), '', 'Name: ' + field('name').value.trim());
			if (field('firma').value.trim()) { lines.push('Firma: ' + field('firma').value.trim()); }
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
			if (!check()) { return; }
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
					if (d && d.errors && showErrors(d.errors)) { return; }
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

		syncUrgent();
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (!e.persisted) { syncUrgent(); }
		});
	}
}());
