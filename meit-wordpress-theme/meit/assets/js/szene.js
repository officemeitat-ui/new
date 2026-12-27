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
	var boxes = doc.querySelectorAll('[data-meit-szene]');
	if (!boxes.length) { return; }
	var each = function (list, fn) { Array.prototype.forEach.call(list, fn); };

	// Pillen an die Schrift anpassen: Am Handy ist die Schrift größer (Klasse sz-fit, szene.css),
	// die Breite aus PHP ist für die kleinere Schrift gerechnet. Pillen werden nur breiter, nie schmaler;
	// mittige Pillen wachsen nach beiden Seiten, links verankerte (sz-pill--l) nach rechts.
	var fitPills = function () {
		each(boxes, function (box) {
			box.classList.add('sz-fit');
			each(box.querySelectorAll('.sz-pill'), function (g) {
				var r = g.querySelector('rect');
				var t = g.querySelector('.sz-pill-t');
				if (!r || !t || !t.getComputedTextLength) { return; }
				var ico = g.querySelector('svg');
				var d = g.dataset;
				if (!d.w) {
					d.w = r.getAttribute('width');
					d.x = r.getAttribute('x');
					d.tx = t.getAttribute('x');
					d.ix = ico ? ico.getAttribute('x') : '';
				}
				var w0 = parseFloat(d.w);
				var len = t.getComputedTextLength();
				var grow = len > 0 ? Math.max(0, Math.ceil(len + (ico ? 38 : 22)) - w0) : 0;
				var shift = g.classList.contains('sz-pill--l') ? 0 : grow / 2;
				var x = parseFloat(d.x) - shift;
				r.setAttribute('x', String(x));
				r.setAttribute('width', String(w0 + grow));
				if (ico) {
					ico.setAttribute('x', String(parseFloat(d.ix) - shift));
					t.setAttribute('x', String(parseFloat(d.tx) - shift));
				} else {
					t.setAttribute('x', String(x + (w0 + grow) / 2));
				}
			});
		});
	};
	if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(fitPills); } else { fitPills(); }
	if (window.matchMedia) {
		var mq = window.matchMedia('(max-width: 37.5em)');
		if (mq.addEventListener) { mq.addEventListener('change', fitPills); }
	}

	if (!doc.documentElement.classList.contains('fx')) { return; }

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
		// Druck: immer den fertigen Zustand (letzter Schritt) zeigen, danach dort weiter, wo die Szene war
		window.addEventListener('beforeprint', function () { box.setAttribute('data-step', String(n)); });
		window.addEventListener('afterprint', function () { box.setAttribute('data-step', String(cur)); });
		hold();
	});
}());
