/**
 * Logo-Video (Block meit/logo-video): lädt erst, wenn der Block ins Bild kommt, und spielt dann.
 * Ohne Effekte („Animationen aus“, „Bewegung reduzieren“) oder bei „Datensparen“ bleibt das Logo-Bild stehen.
 */
(function () {
	'use strict';
	var root = document.documentElement;
	var calm = root.classList.contains('fx-off') ||
		(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ||
		(navigator.connection && navigator.connection.saveData);
	var boxes = document.querySelectorAll('[data-logo-video]');
	if (calm || !boxes.length || !('IntersectionObserver' in window)) { return; }

	Array.prototype.forEach.call(boxes, function (box) {
		var video = box.querySelector('video');
		if (!video || !video.canPlayType || !video.canPlayType('video/mp4')) { return; }
		var loop = box.hasAttribute('data-loop');
		var toggle = box.querySelector('.meit-logovideo__toggle');
		var loaded = false, visible = false, failed = false, paused = false;

		function start() {
			if (failed || paused) { return; }
			if (!loop && video.ended) { video.currentTime = 0; }
			var p = video.play();
			if (p && p.catch) { p.catch(function () { /* Autoplay verweigert: Logo-Bild bleibt */ }); }
		}

		video.addEventListener('playing', function () { box.classList.add('is-playing'); });
		video.addEventListener('error', function () { failed = true; box.classList.remove('is-playing'); }, true);

		if (toggle) {
			toggle.hidden = false;
			toggle.addEventListener('click', function () {
				paused = !paused;
				toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
				toggle.textContent = paused ? 'Animation abspielen' : 'Animation anhalten';
				if (paused) { video.pause(); } else if (visible) { start(); }
			});
		}

		new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting && e.intersectionRatio >= 0.45) {
					if (visible) { return; }
					visible = true;
					if (!loaded) {
						loaded = true;
						video.src = video.getAttribute('data-logo-src');
						video.load();
					}
					start();
				} else if (!e.isIntersecting) {
					visible = false;
					if (loop) { video.pause(); }
				}
			});
		}, { threshold: [0, 0.45] }).observe(box);
	});
})();
