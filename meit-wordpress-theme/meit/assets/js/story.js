/**
 * ME-IT Scroll-Story: Der Schritt, der gerade die Bildschirmmitte kreuzt, wird aktiv –
 * die stehende Grafik zeigt dazu den passenden Zustand (data-step).
 * Ohne JavaScript stehen alle Schritte gut lesbar untereinander.
 */
(function () {
	'use strict';

	var roots = document.querySelectorAll('[data-meit-story]');
	if (!roots.length || !('IntersectionObserver' in window)) {
		return;
	}
	var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || !document.documentElement.classList.contains('fx');

	Array.prototype.forEach.call(roots, function (root) {
		var stage = root.querySelector('[data-story-stage]');
		var steps = Array.prototype.slice.call(root.querySelectorAll('[data-story-step]'));
		if (!stage || !steps.length) {
			return;
		}
		var svg = stage.querySelector('svg');
		var num = stage.querySelector('[data-story-num]');
		var title = stage.querySelector('[data-story-title]');
		var bars = stage.querySelectorAll('[data-story-bar]');
		var states = 5;
		var current = -1;

		function set(i) {
			if (i === current || i < 0) {
				return;
			}
			current = i;
			stage.setAttribute('data-step', String(Math.min(i + 1, states)));
			steps.forEach(function (s, k) {
				s.classList.toggle('is-active', k === i);
			});
			Array.prototype.forEach.call(bars, function (b, k) {
				b.classList.toggle('is-on', k <= i);
			});
			if (num) { num.textContent = String(i + 1); }
			if (title) { title.textContent = steps[i].getAttribute('data-title') || ''; }
		}

		root.classList.add('is-live');
		set(0);

		// Aktiv ist der Schritt auf Höhe einer Lese-Linie: am Computer die Bildschirmmitte, wenn die Bühne
		// über dem Text steht (Handy/Tablet), die Mitte des freien Bereichs darunter.
		var io = null;
		function watch() {
			if (io) { io.disconnect(); }
			var vh = window.innerHeight;
			var line = vh / 2;
			if (stage.getBoundingClientRect().width > root.getBoundingClientRect().width * 0.8) {
				var below = (parseFloat(window.getComputedStyle(stage).top) || 0) + stage.offsetHeight;
				line = Math.min(vh * 0.8, below + (vh - below) * 0.45);
			}
			var top = Math.max(0, Math.round(line - 2));
			var bottom = Math.max(0, Math.round(vh - line - 2));
			var inside = steps.map(function () { return false; });
			io = new IntersectionObserver(function (entries) {
				var entered = -1;
				entries.forEach(function (e) {
					var k = steps.indexOf(e.target);
					inside[k] = e.isIntersecting;
					if (e.isIntersecting) {
						entered = k;
					}
				});
				// Liegt die Grenze zweier Schritte genau auf der Lese-Linie und geht es dann zurück, meldet der
				// Browser nur den Schritt, der die Linie verlässt. Dann gilt der Schritt, der noch auf ihr liegt –
				// sonst bliebe der gerade gelesene Schritt abgeblendet.
				if (entered < 0 && !inside[current]) {
					entered = inside.indexOf(true);
				}
				set(entered);
			}, { rootMargin: '-' + top + 'px 0px -' + bottom + 'px 0px' });
			steps.forEach(function (s) { io.observe(s); });
		}
		watch();
		var resizeTimer = 0;
		window.addEventListener('resize', function () {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(watch, 200);
		}, { passive: true });

		// Laufende SVG-Animationen nur, solange die Bühne zu sehen ist.
		if (svg && svg.pauseAnimations) {
			if (still) {
				svg.pauseAnimations();
			} else {
				new IntersectionObserver(function (entries) {
					if (entries[0].isIntersecting) { svg.unpauseAnimations(); } else { svg.pauseAnimations(); }
				}).observe(stage);
			}
		}
	});
}());
