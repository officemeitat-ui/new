/**
 * ME-IT E-Mail- und Website-Check: Formular ohne Neuladen absenden, Fortschritt zeigen, Ergebnis einsetzen.
 * Die eigentliche Prüfung läuft am Server – siehe inc/mailcheck.php (SPF, DKIM, DMARC) und inc/webcheck.php
 * (HTTPS, Zertifikat, Schutz-Header).
 * Ohne JavaScript schickt das Formular ganz normal ab und das Ergebnis kommt mit der Seite.
 */
(function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function init(root) {
		var form = root.querySelector('[data-mc-form]');
		var input = root.querySelector('[data-mc-input]');
		var sel = root.querySelector('[data-mc-selector]');
		var out = root.querySelector('[data-mc-out]');
		var prog = root.querySelector('[data-mc-progress]');
		var live = root.querySelector('[data-mc-live]');
		var explain = root.querySelector('[data-mc-explain]');
		var go = root.querySelector('[data-mc-go]');
		var steps = prog ? [].slice.call(prog.querySelectorAll('li')) : [];
		var labels = {};
		var busy = false;
		var timer = null;

		if (!form || !input || !out) { return; }
		try { labels = JSON.parse(root.getAttribute('data-mc-labels') || '{}'); } catch (e) { labels = {}; }

		/* Kopieren-Knopf an vorgeschlagenen DNS-Werten. */
		function enhance(scope) {
			if (!navigator.clipboard || !window.isSecureContext) { return; }
			[].forEach.call(scope.querySelectorAll('[data-mc-copy]'), function (code) {
				if (code.parentNode.querySelector('.meit-mc__copy')) { return; }
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'meit-mc__copy';
				b.textContent = labels.copy || 'Kopieren';
				b.addEventListener('click', function () {
					navigator.clipboard.writeText(code.textContent).then(function () {
						b.textContent = labels.copied || 'Kopiert';
						b.classList.add('is-done');
						setTimeout(function () {
							b.textContent = labels.copy || 'Kopieren';
							b.classList.remove('is-done');
						}, 1800);
					});
				});
				code.parentNode.appendChild(b);
			});
		}

		function progress(on) {
			if (!prog) { return; }
			clearInterval(timer);
			steps.forEach(function (li) { li.classList.remove('is-active', 'is-done'); });
			prog.hidden = !on;
			if (!on) { return; }
			var i = 0;
			steps[0] && steps[0].classList.add('is-active');
			timer = setInterval(function () {
				if (i < steps.length - 1) {
					steps[i].classList.remove('is-active');
					steps[i].classList.add('is-done');
					i++;
					steps[i].classList.add('is-active');
				}
			}, 320);
		}

		// Ergebnis an das Sicherheitsprofil melden (gemerkt wird nur auf Wunsch, nur im Browser).
		function profil(res) {
			var map = { good: 'good', warn: 'mid', bad: 'bad' };
			var level = map[res.getAttribute('data-grade')];
			if (!level) { return; }
			var txt = function (el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; };
			var todo = [];
			['bad', 'warn'].forEach(function (st) {
				Array.prototype.forEach.call(res.querySelectorAll('.meit-mc__item[data-status="' + st + '"]'), function (it) {
					var head = it.querySelector('.meit-mc__item-title');
					var name = head && head.firstChild ? txt(head.firstChild) : '';
					var badge = txt(it.querySelector('.meit-mc__badge'));
					if (name) { todo.push(name + (badge ? ' – ' + badge : '')); }
				});
			});
			(window.meitProfilQ = window.meitProfilQ || []).push([res, root.hasAttribute('data-meit-webcheck') ? 'webcheck' : 'mailcheck', {
				level: level,
				title: txt(res.querySelector('.meit-mc__grade')),
				label: txt(res.querySelector('.meit-mc__for strong')),
				todo: todo.slice(0, 4)
			}]);
		}

		function finish(d) {
			progress(false);
			busy = false;
			root.removeAttribute('aria-busy');
			if (go) { go.disabled = false; }

			if (!d || !d.html) {
				out.innerHTML = '<p class="meit-mc__error" role="alert">' + esc(labels.failed || '') + '</p>';
				return;
			}
			out.innerHTML = d.html;
			enhance(out);
			var res = out.querySelector('.meit-mc__result');
			if (d.ok && explain) { explain.hidden = true; }
			if (res) {
				var grade = res.querySelector('.meit-mc__grade');
				if (live) { live.textContent = (labels.done || '%s').replace('%s', grade ? grade.textContent : ''); }
				requestAnimationFrame(function () { res.classList.add('is-in'); });
				profil(res);
				try { res.focus({ preventScroll: true }); } catch (e) { res.focus(); }
				out.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
			} else {
				input.focus();
			}
		}

		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			if (busy) { return; }
			var v = input.value.trim();
			if (!v || v.indexOf('.') < 0) {
				out.innerHTML = '<p class="meit-mc__error" role="alert">' + esc(labels.empty || '') + '</p>';
				input.setAttribute('aria-invalid', 'true');
				input.focus();
				return;
			}
			input.removeAttribute('aria-invalid');
			busy = true;
			root.setAttribute('aria-busy', 'true');
			if (go) { go.disabled = true; }
			out.innerHTML = '';
			if (live) { live.textContent = labels.busy || ''; }
			progress(true);

			var started = Date.now();
			var min = reduce ? 0 : 1300; // Der Scan ist kurz zu sehen, auch wenn das DNS sehr schnell antwortet.
			fetch(root.getAttribute('data-mc-rest'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
				body: JSON.stringify({
					domain: v,
					selector: sel ? sel.value.trim() : '',
					level: parseInt(root.getAttribute('data-mc-level'), 10) === 3 ? 3 : 2,
					cta: root.getAttribute('data-mc-cta') === '1'
				})
			})
				.then(function (r) { return r.json().catch(function () { return null; }); })
				.then(function (d) {
					setTimeout(function () { finish(d); }, Math.max(0, min - (Date.now() - started)));
				})
				.catch(function () { finish(null); });
		});

		input.addEventListener('input', function () {
			if (input.getAttribute('aria-invalid')) {
				input.removeAttribute('aria-invalid');
				var err = out.querySelector('.meit-mc__error');
				if (err) { out.innerHTML = ''; }
			}
		});

		// Ergebnis, das ohne JavaScript mit der Seite kam (?mailcheck=…).
		enhance(out);
		var first = out.querySelector('.meit-mc__result');
		if (first) { first.classList.add('is-in'); }
	}

	function boot() {
		[].forEach.call(document.querySelectorAll('[data-meit-mailcheck], [data-meit-webcheck]'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
