/**
 * ME-IT – Cloudflare Turnstile (Spam-Schutz) für die eigenen Formulare.
 * Das Cloudflare-Skript lädt erst, wenn jemand ein Formular benutzt. Die Prüfung läuft meist unsichtbar;
 * nur wenn Cloudflare unsicher ist, erscheint im Formular ein kurzes Kästchen zum Anklicken.
 *
 * window.meitTurnstile.widget(box, action, opts) liefert:
 *   prime()      – Skript laden und Prüfung starten (bei der ersten Eingabe aufrufen)
 *   token(ms)    – Promise mit dem Token; wartet, bis die Prüfung fertig ist
 *   used()       – nach dem Absenden: Token verbraucht, neue Prüfung vorbereiten
 *   drop()       – Token verbraucht, Prüfung entfernen; erst der nächste token()-Aufruf prüft neu
 *                  (für den Chat: Eine Prüfung pro Gespräch reicht, im Hintergrund läuft nichts weiter)
 * opts.interactive(on) – wird aufgerufen, wenn das Kästchen zum Anklicken erscheint bzw. wieder verschwindet.
 */
(function () {
	'use strict';

	var cfg = window.meitTs || {};
	if (!cfg.sitekey || !window.Promise) { return; }

	var SRC = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=meitTsReady';
	var loading = null;

	function load() {
		if (window.turnstile && window.turnstile.render) { return Promise.resolve(window.turnstile); }
		if (loading) { return loading; }
		loading = new Promise(function (resolve, reject) {
			var timer = window.setTimeout(function () { loading = null; reject(new Error('load-timeout')); }, 15000);
			window.meitTsReady = function () { window.clearTimeout(timer); resolve(window.turnstile); };
			var s = document.createElement('script');
			s.src = SRC;
			s.async = true;
			s.onerror = function () { window.clearTimeout(timer); loading = null; s.remove(); reject(new Error('load')); };
			document.head.appendChild(s);
		});
		return loading;
	}

	function widget(box, action, opts) {
		opts = opts || {};
		var id = null;
		var tok = '';
		var failed = false;
		var waiters = [];

		function settle(ok, value) {
			var list = waiters;
			waiters = [];
			list.forEach(function (w) { w[ok ? 0 : 1](value); });
		}

		function render(ts) {
			if (id !== null) { return ts; }
			id = ts.render(box, {
				sitekey: cfg.sitekey,
				action: action,
				language: cfg.lang || 'de',
				theme: 'light',
				size: 'flexible',
				appearance: 'interaction-only',
				callback: function (t) {
					tok = t;
					failed = false;
					box.classList.remove('is-interactive');
					settle(true, t);
				},
				'error-callback': function () {
					tok = '';
					failed = true;
					settle(false, new Error('challenge'));
					return true; // selbst behandelt
				},
				'expired-callback': function () { tok = ''; },
				'timeout-callback': function () { tok = ''; },
				'before-interactive-callback': function () {
					box.classList.add('is-interactive');
					if (opts.interactive) { opts.interactive(true); }
				},
				'after-interactive-callback': function () {
					box.classList.remove('is-interactive');
					if (opts.interactive) { opts.interactive(false); }
				}
			});
			return ts;
		}

		function prime() {
			return load().then(render);
		}

		function token(ms) {
			if (tok) { return Promise.resolve(tok); }
			return prime().then(function (ts) {
				var t = ts.getResponse(id);
				if (t && !(ts.isExpired && ts.isExpired(id))) { tok = t; return t; }
				if (failed) { failed = false; ts.reset(id); }
				return new Promise(function (resolve, reject) {
					var entry;
					var timer = window.setTimeout(function () {
						// Wartet die Person gerade auf das Kästchen? Dann nicht abbrechen.
						if (box.classList.contains('is-interactive')) { return; }
						waiters = waiters.filter(function (w) { return w !== entry; });
						reject(new Error('timeout'));
					}, ms || 20000);
					entry = [
						function (v) { window.clearTimeout(timer); resolve(v); },
						function (e) { window.clearTimeout(timer); reject(e); }
					];
					waiters.push(entry);
				});
			});
		}

		function used() {
			tok = '';
			if (id !== null && window.turnstile) {
				try { window.turnstile.reset(id); } catch (e) { /* Widget schon entfernt */ }
			}
		}

		function drop() {
			tok = '';
			failed = false;
			box.classList.remove('is-interactive');
			if (id !== null && window.turnstile) {
				try { window.turnstile.remove(id); } catch (e) { /* schon entfernt */ }
			}
			id = null;
		}

		return { prime: prime, token: token, used: used, drop: drop };
	}

	window.meitTurnstile = { widget: widget };
}());
