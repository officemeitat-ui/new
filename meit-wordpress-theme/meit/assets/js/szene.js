/*!
 * ME-IT Theme – Szene (Block meit/szene)
 * Spielt die Schritte einer Szene nacheinander ab, solange sie im Bild ist.
 * Nur mit Effekten (<html class="fx">); sonst bleibt die Grafik im Endzustand und die
 * Schritte sind eine normale Liste. Anhalten per Knopf; Pause, solange der Tab im Hintergrund
 * liegt oder ein Schritt den Tastatur-Fokus hat. Ein Klick auf einen Schritt springt dorthin
 * und hält an (weiter mit dem Abspiel-Knopf).
 */
(function () {
	'use strict';

	var doc = document;
	if (!doc.documentElement.classList.contains('fx')) { return; }
	var boxes = doc.querySelectorAll('[data-meit-szene]');
	if (!boxes.length) { return; }
	var each = function (list, fn) { Array.prototype.forEach.call(list, fn); };

	each(boxes, function (box) {
		var items = box.querySelectorAll('.sz__step');
		var stage = box.querySelector('.sz__stage');
		var n = items.length;
		if (n < 2 || !stage) { return; }

		var cur = 0;
		var seen = false;
		var state = { view: false, paused: false, focus: false };
		var btns = [];

		var hold = function () {
			box.classList.toggle('is-hold', state.paused || state.focus || !state.view || doc.visibilityState === 'hidden');
		};

		var go = function (i) {
			cur = i;
			box.setAttribute('data-step', String(i));
			each(items, function (li, k) {
				var on = k + 1 === i;
				li.classList.toggle('is-on', on);
				btns[k].setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			// Fortschritt des aktiven Schritts neu starten
			var bar = items[i - 1].querySelector('.sz__bar i');
			if (bar) {
				bar.style.animation = 'none';
				void bar.offsetWidth;
				bar.style.animation = '';
			}
		};

		// Schritt-Überschriften werden zu Knöpfen (Überschrift bleibt Überschrift)
		each(items, function (li, k) {
			var h = li.querySelector('.sz__name');
			var b = doc.createElement('button');
			b.type = 'button';
			b.className = 'sz__btn';
			while (h.firstChild) { b.appendChild(h.firstChild); }
			h.appendChild(b);
			b.addEventListener('click', function () { go(k + 1); setPaused(true); });
			btns.push(b);
			var bar = li.querySelector('.sz__bar i');
			if (bar) {
				bar.addEventListener('animationend', function () {
					if (cur === k + 1) { go(cur % n + 1); }
				});
			}
		});

		var pause = doc.createElement('button');
		pause.type = 'button';
		pause.className = 'sz__pause';
		pause.setAttribute('aria-pressed', 'false');
		pause.setAttribute('aria-label', 'Animation anhalten');
		pause.innerHTML = '<span aria-hidden="true"></span>';
		function setPaused(p) {
			state.paused = p;
			pause.setAttribute('aria-pressed', p ? 'true' : 'false');
			pause.setAttribute('aria-label', p ? 'Animation fortsetzen' : 'Animation anhalten');
			hold();
		}
		pause.addEventListener('click', function () { setPaused(!state.paused); });
		stage.appendChild(pause);

		// Ohne Übergang auf Schritt 1 stellen (die Szene liegt beim Laden meist noch unter dem Bildrand)
		box.classList.add('sz-instant', 'is-js');
		go(1);
		void box.offsetWidth;
		window.requestAnimationFrame(function () { box.classList.remove('sz-instant'); });

		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (e) {
					state.view = e.isIntersecting;
					box.classList.toggle('is-live', e.isIntersecting);
					// Beim ersten Hineinscrollen von vorne beginnen
					if (e.isIntersecting && !seen) {
						seen = true;
						go(1);
					}
					hold();
				});
			}, { threshold: 0.3 }).observe(box);
		} else {
			state.view = true;
			box.classList.add('is-live');
		}

		box.addEventListener('focusin', function (e) {
			var kb = false;
			try { kb = e.target.matches(':focus-visible'); } catch (x) { kb = false; }
			if (e.target !== pause && kb) { state.focus = true; hold(); }
		});
		box.addEventListener('focusout', function (e) {
			if (!box.contains(e.relatedTarget)) { state.focus = false; hold(); }
		});
		doc.addEventListener('visibilitychange', hold);
		hold();
	});
}());
