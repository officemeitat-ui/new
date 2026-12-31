/*!
 * ME-IT Theme – Motion 2.0
 * Weiches Scrollen (Lenis), Cursor-Begleiter, magnetische Buttons, Wort-Masken für Überschriften,
 * Statements, die sich beim Scrollen füllen, Farbwechsel-Sektionen, Riesen-Laufschrift mit
 * Scroll-Tempo, Horizontal-Scroll, Stapel-Karten, Leistungsliste mit Bildvorschau,
 * Netzwerk-Animation im Seitenkopf und Fußzeile als Vorhang.
 *
 * Läuft nur mit <html class="fx"> (Effekte an, „Bewegung reduzieren“ aus). Ohne JavaScript
 * bleiben alle Inhalte normal lesbar; auf dem Handy werden Effekte vereinfacht.
 *
 * Start erst nach dem ersten gezeichneten Bild: So erscheint der Seitenkopf am Handy sofort,
 * die Effekte kommen einen Augenblick später dazu (alle Startzustände regelt das CSS).
 */
(function (boot) {
	if (!document.documentElement.classList.contains('fx')) { return; }
	window.requestAnimationFrame(function () { window.setTimeout(boot, 0); });
}(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;
	var cfg = window.meitMotion || {};
	if (!root.classList.contains('fx')) { return; }

	var mq = function (q) { return !!(window.matchMedia && window.matchMedia(q).matches); };
	var FINE = mq('(hover: hover) and (pointer: fine)');
	var $ = function (s, c) { return (c || doc).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || doc).querySelectorAll(s)); };
	var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
	var lerp = function (a, b, t) { return a + (b - a) * t; };
	var vh = window.innerHeight;
	var vw = window.innerWidth;
	// Stellt der Browser gerade eine alte Scroll-Position wieder her? („Zurück“, Neu laden, ohne Sprungziel)
	var restoring = (function () {
		if (window.location.hash) { return false; }
		var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
		return !!nav && (nav.type === 'back_forward' || nav.type === 'reload');
	}());

	/* ------------------------------------------------------------------ Takt */

	var scrollHandlers = [];
	var frameHandlers = [];
	var lastY = window.scrollY;
	var velocity = 0;
	var running = false;
	var dirty = true;

	var kick = function () {
		if (!running) {
			running = true;
			window.requestAnimationFrame(frame);
		}
	};
	function frame(t) {
		running = false;
		var y = window.scrollY;
		var dy = y - lastY;
		lastY = y;
		velocity = velocity * 0.82 + dy * 0.18;
		if (dy !== 0 || dirty) {
			dirty = false;
			for (var i = 0; i < scrollHandlers.length; i++) { scrollHandlers[i](y); }
		}
		var keep = Math.abs(velocity) > 0.02 || dy !== 0;
		for (var j = 0; j < frameHandlers.length; j++) {
			if (frameHandlers[j](t, velocity)) { keep = true; }
		}
		if (keep) { kick(); }
	}
	window.addEventListener('scroll', kick, { passive: true });
	window.addEventListener('resize', function () {
		vh = window.innerHeight;
		vw = window.innerWidth;
		dirty = true;
		measureAll();
		kick();
	});
	var measurers = [];
	function measureAll() { measurers.forEach(function (fn) { fn(); }); }

	/* ------------------------------------------------------------------ Weiches Scrollen */

	if (cfg.smooth && cfg.lenis && FINE) {
		var s = doc.createElement('script');
		s.src = cfg.lenis;
		s.async = true;
		s.onload = function () {
			if (!window.Lenis) { return; }
			// Ziel des letzten Klicks auf eine Sprungmarke – zum Nachführen, siehe onComplete.
			var aim = null;
			doc.addEventListener('click', function (e) {
				var a = e.target && e.target.closest ? e.target.closest('a[href^="#"], a[href^="/#"], a[href^="./#"]') : null;
				var id = a ? (a.getAttribute('href').split('#')[1] || '') : '';
				try { id = decodeURIComponent(id); } catch (x) { /* Marke bleibt, wie sie ist */ }
				aim = id && id !== 'top' ? doc.getElementById(id) : null;
			}, true);
			window.meitLenis = new window.Lenis({
				autoRaf: true,
				lerp: 0.1,
				allowNestedScroll: true,
				// Sprungmarken: Den Platz für den Seitenkopf zieht Lenis selbst ab (scroll-padding-top von <html>
				// plus scroll-margin-top des Ziels, siehe main.css) – ein eigener Abzug hier käme doppelt dazu.
				anchors: {
					// Lenis misst das Ziel beim Klick. Verschiebt sich die Seite unterwegs (Einblend-Effekte,
					// nachgeladene Bilder – im IT-Lexikon mehrere hundert Pixel), wird einmal nachgeführt.
					onComplete: function (lenis) {
						var t = aim;
						aim = null;
						if (!t || !t.isConnected) { return; }
						var want = (parseFloat(getComputedStyle(doc.documentElement).scrollPaddingTop) || 0) + (parseFloat(getComputedStyle(t).scrollMarginTop) || 0);
						if (Math.abs(t.getBoundingClientRect().top - want) > 40) {
							lenis.scrollTo(t, { duration: 0.5 });
						}
					}
				},
				prevent: function (node) {
					return !!(node && node.closest && node.closest('.meit-assistant, .meit-search, .site-nav, .main-nav, .mega, [data-lenis-prevent], select, textarea'));
				}
			});
			window.meitLenis.on('scroll', kick);
		};
		doc.head.appendChild(s);
	}

	/* ------------------------------------------------------------------ Wörter aufteilen */

	function splitWords(el, cls) {
		if (el.getAttribute('data-split')) { return el._words || []; }
		var words = [];
		var inner = cls === 'fw' ? 'fw' : 'wi';
		var walk = function (node) {
			Array.prototype.slice.call(node.childNodes).forEach(function (n) {
				if (n.nodeType === 3) {
					// Nur an normalen Leerzeichen teilen. Geschützte Leerzeichen (Feinsatz: „12. Jänner 2027“,
					// „Microsoft 365“) halten Wörter zusammen – zwischen einzelnen Wort-Kästchen wirken sie aber
					// nicht, deshalb kommen solche Wörter in eine gemeinsame Gruppe (.wg), die nicht umbricht.
					var parts = n.textContent.split(/([ \t\n\r\f]+)/);
					var frag = doc.createDocumentFragment();
					var add = function (host, text) {
						var wi = doc.createElement('span');
						wi.className = inner;
						wi.textContent = text;
						if (inner === 'wi') {
							var w = doc.createElement('span');
							w.className = 'w';
							w.appendChild(wi);
							host.appendChild(w);
						} else {
							host.appendChild(wi);
						}
						words.push(wi);
					};
					parts.forEach(function (p) {
						if (!p) { return; }
						if (/^[ \t\n\r\f]+$/.test(p)) { frag.appendChild(doc.createTextNode(p)); return; }
						var bits = p.split(/(\u00a0+)/).filter(Boolean);
						var count = bits.filter(function (b) { return b.charAt(0) !== '\u00a0'; }).length;
						var group = count > 1 && p.length <= 18;
						var host = frag;
						var seen = 0;
						bits.forEach(function (b) {
							if (b.charAt(0) === '\u00a0') {
								// Am Rand (neben einem Nachbar-Element) bleibt das geschützte Leerzeichen, wie es ist.
								(group && seen && seen < count ? host : frag).appendChild(doc.createTextNode(group && seen && seen < count ? ' ' : b));
								return;
							}
							if (group && !seen) {
								host = doc.createElement('span');
								host.className = 'wg';
								frag.appendChild(host);
							}
							add(host, b);
							seen++;
						});
					});
					n.parentNode.replaceChild(frag, n);
				} else if (n.nodeType === 1 && !/^(BR|SVG|IMG|SCRIPT|STYLE|SUP)$/i.test(n.tagName) && !n.classList.contains('w')) {
					walk(n);
				}
			});
		};
		if (inner === 'wi' && /^H[1-6]$/.test(el.tagName) && !el.querySelector('a, button')) {
			el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim());
		}
		walk(el);
		words.forEach(function (w, i) { w.style.setProperty('--i', i); });
		el.setAttribute('data-split', inner);
		el._words = words;
		return words;
	}

	/* ------------------------------------------------------------------ Einblenden: Wörter und Maske */

	// Wie in main.js: auch sehr lange Elemente werden eingeblendet (Stück im Bild statt Anteil).
	var revealIO = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (e) {
			if (e.isIntersecting && (e.intersectionRatio >= 0.1 || e.intersectionRect.height >= window.innerHeight * 0.15)) {
				e.target.classList.add('is-visible');
				revealIO.unobserve(e.target);
			}
		});
	}, { rootMargin: '0px 0px -10% 0px', threshold: [0, 0.01, 0.02, 0.05, 0.1] }) : null;

	function observeReveal(el) {
		if (revealIO) { revealIO.observe(el); } else { el.classList.add('is-visible'); }
	}

	// Aufwendige Vorbereitung erst, wenn ein Element in die Nähe des Bildschirms kommt
	// (spart Rechenzeit beim Laden und hält die Seite schnell).
	var nearIO = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (e) {
			if (!e.isIntersecting) { return; }
			nearIO.unobserve(e.target);
			var fns = e.target._meitInit || [];
			e.target._meitInit = null;
			fns.forEach(function (fn) { fn(); });
			dirty = true;
			kick();
		});
	}, { rootMargin: '0px 0px 120% 0px' }) : null;
	function whenNear(el, fn) {
		if (!nearIO) { fn(); return; }
		(el._meitInit = el._meitInit || []).push(fn);
		nearIO.observe(el);
	}

	// Überschriften der Abschnitte: Wörter steigen nacheinander aus einer Maske.
	var headingSel = [
		'.entry-content .meit-head h2',
		'.entry-content > .is-style-section > h2',
		'.entry-content .is-style-section > .wp-block-heading:not(.has-text-align-center)',
		'.cta-band__title',
		'[data-reveal="words"]'
	].join(',');
	$$(headingSel).forEach(function (h) {
		if (h.closest('.meit-card, .meit-tab, details, .meit-check-tool, .is-style-hscroll, .is-style-stack')) { return; }
		if (!/^H[1-6]$/.test(h.tagName) && h.getAttribute('data-reveal') !== 'words') { return; }
		whenNear(h, function () {
			splitWords(h, 'wi');
			h.setAttribute('data-reveal', 'words');
			h.classList.remove('is-visible');
			observeReveal(h);
		});
	});

	// Bilder in Inhalten: Enthüllen mit Maske statt Zoom.
	$$('.entry-content .wp-block-image[data-reveal="zoom"], .entry-content figure.wp-block-image:not([data-reveal]), [data-reveal="mask"]').forEach(function (img) {
		if (img.closest('.meit-card, .meit-logos, .meit-person, .meit-spot')) { return; }
		img.setAttribute('data-reveal', 'mask');
		img.classList.remove('is-visible');
		observeReveal(img);
	});

	/* ------------------------------------------------------------------ Bild-Bühne */
	// Fotos im Inhalt (Rahmen aus main.js): Sucher-Ecken und Lichtlinie beim Erscheinen,
	// das Bild schwebt beim Scrollen leicht mit und neigt sich am Computer zur Maus.

	var shots = [];
	$$('.entry-content figure.meit-shot').forEach(function (fig) {
		var stage = $('.meit-shot__stage', fig);
		var frame = $('.meit-shot__frame', fig);
		if (!stage || !frame) { return; }
		['scan', 'glare'].forEach(function (n) {
			var el = doc.createElement('span');
			el.className = 'meit-shot__' + n;
			el.setAttribute('aria-hidden', 'true');
			frame.appendChild(el);
		});
		var corners = doc.createElement('span');
		corners.className = 'meit-shot__corners';
		corners.setAttribute('aria-hidden', 'true');
		corners.innerHTML = '<i></i><i></i><i></i><i></i>';
		stage.appendChild(corners);
		var shot = { fig: fig, stage: stage, vis: false, amp: FINE ? 16 : 9 };
		shots.push(shot);
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) {
				var e = es[0];
				shot.vis = e.isIntersecting;
				if (e.isIntersecting && (e.intersectionRatio >= 0.3 || e.intersectionRect.height >= vh * 0.3)) { fig.classList.add('is-shot-in'); }
				if (shot.vis) { dirty = true; kick(); }
			}, { threshold: [0, 0.3, 0.6] }).observe(fig);
		} else {
			fig.classList.add('is-shot-in');
		}
		if (!FINE) { return; }
		var raf = 0;
		var pe = null;
		stage.addEventListener('pointermove', function (e) {
			pe = e;
			if (raf) { return; }
			raf = requestAnimationFrame(function () {
				raf = 0;
				var r = frame.getBoundingClientRect();
				var px = clamp((pe.clientX - r.left) / r.width, 0, 1) - 0.5;
				var py = clamp((pe.clientY - r.top) / r.height, 0, 1) - 0.5;
				stage.style.transform = 'perspective(1100px) rotateX(' + (-py * 5).toFixed(2) + 'deg) rotateY(' + (px * 6).toFixed(2) + 'deg) scale(1.012)';
				stage.style.setProperty('--gx', ((px + 0.5) * 100).toFixed(1) + '%');
				stage.style.setProperty('--gy', ((py + 0.5) * 100).toFixed(1) + '%');
				stage.classList.add('is-tilt');
			});
		});
		stage.addEventListener('pointerleave', function () {
			if (raf) { cancelAnimationFrame(raf); raf = 0; }
			stage.style.transform = '';
			stage.classList.remove('is-tilt');
		});
	});
	if (shots.length) {
		scrollHandlers.push(function () {
			shots.forEach(function (s) {
				if (!s.vis) { return; }
				var r = s.fig.getBoundingClientRect();
				var p = clamp((r.top + r.height / 2 - vh / 2) / vh, -1, 1);
				s.stage.style.setProperty('--shot-y', (p * s.amp).toFixed(1) + 'px');
			});
		});
	}

	/* ------------------------------------------------------------------ Hintergrundvideo (nur Computer/Tablet) */

	$$('video[data-src]').forEach(function (v) {
		var conn = navigator.connection || {};
		if (conn.saveData || /(^|-)2g$/.test(conn.effectiveType || '') || vw < 700) { return; }
		var hero = v.closest('.hero') || v.parentNode;
		v.addEventListener('playing', function () {
			v.classList.add('is-playing');
			hero.classList.add('has-video');
		});
		var go = function () {
			v.muted = true;
			v.src = v.getAttribute('data-src');
			var pr = v.play();
			if (pr && pr.catch) { pr.catch(function () {}); }
		};
		var later = function () { window.setTimeout(go, 400); };
		if (doc.readyState === 'complete') { later(); } else { window.addEventListener('load', later); }
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) {
				if (!v.src) { return; }
				if (es[0].isIntersecting) {
					var pr = v.play();
					if (pr && pr.catch) { pr.catch(function () {}); }
				} else {
					v.pause();
				}
			}).observe(v);
		}
	});

	/* ------------------------------------------------------------------ Statements blenden ein */
	// Seit 2.24 einmalig und kurz: Beim Hineinscrollen erscheinen die Wörter nacheinander (gut 1 s),
	// danach steht der Satz voll lesbar da. Vorher war er über zwei Bildschirmhöhen an den Scroll
	// gekoppelt und lange blass – schlecht lesbar.

	$$('.meit-fill, .is-style-statement-text, [data-reveal="fill"]').forEach(function (el) { whenNear(el.closest('.is-style-statement') || el, function () {
		var words = splitWords(el, 'fw');
		el.setAttribute('data-reveal', 'none');
		words.forEach(function (w, i) { w.style.setProperty('--fi', Math.min(i, 36)); });
		el.classList.add('is-filling');
		var show = function () {
			el.classList.add('is-filled');
			words.forEach(function (w) { w.classList.add('on'); });
		};
		if (!('IntersectionObserver' in window)) { show(); return; }
		var fio = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) { show(); fio.disconnect(); }
			});
		}, { rootMargin: '0px 0px -18% 0px', threshold: 0 });
		fio.observe(el);
	}); });

	/* ------------------------------------------------------------------ Farbwechsel-Sektionen */

	var tones = $$('.is-style-switch-dark, [data-tone="dark"]');
	if (tones.length && 'IntersectionObserver' in window) {
		var toneIO = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { e.target.classList.toggle('is-dark', e.isIntersecting); });
		}, { rootMargin: '-42% 0px -42% 0px', threshold: 0 });
		tones.forEach(function (t) {
			t.classList.add('has-tone');
			toneIO.observe(t);
		});
	}

	/* ------------------------------------------------------------------ Riesen-Laufschrift */

	var tickerList = [];
	var tickerEls = $$('.meit-ticker, .is-style-ticker');
	tickerEls.forEach(function (el) { whenNear(el, function () {
		var text = el.textContent.replace(/\s+/g, ' ').trim();
		var items = text.split(/\s*[·•✦|]\s*/).filter(Boolean);
		if (!items.length) { return; }
		var sr = doc.createElement('span');
		sr.className = 'screen-reader-text';
		sr.textContent = items.join(', ');
		var track = doc.createElement('span');
		track.className = 'meit-ticker__track';
		track.setAttribute('aria-hidden', 'true');
		var group = doc.createElement('span');
		group.className = 'meit-ticker__group';
		items.forEach(function (it) {
			var a = doc.createElement('span');
			a.className = 'meit-ticker__item';
			a.textContent = it;
			var sep = doc.createElement('span');
			sep.className = 'meit-ticker__sep';
			/* Ring mit Strich wie im ME-IT-Logo */
			sep.innerHTML = '<svg viewBox="0 0 24 24" focusable="false"><path d="M7.4 6.2a8 8 0 1 0 9.2 0"/><path d="M12 2.6v8"/></svg>';
			sep.setAttribute('aria-hidden', 'true');
			group.appendChild(a);
			group.appendChild(sep);
		});
		track.appendChild(group);
		el.textContent = '';
		el.appendChild(sr);
		el.appendChild(track);
		el.classList.add('is-ticking');
		var t = { el: el, track: track, group: group, x: 0, w: 0, f: 1, hover: false, visible: false, dir: el.getAttribute('data-direction') === 'right' ? 1 : -1, speed: parseFloat(el.getAttribute('data-speed')) || 55 };
		/* Maus darüber: fast anhalten, damit man in Ruhe lesen kann */
		el.addEventListener('mouseenter', function () { t.hover = true; kick(); });
		el.addEventListener('mouseleave', function () { t.hover = false; kick(); });
		t.measure = function () {
			Array.prototype.slice.call(track.children).slice(1).forEach(function (c) { c.remove(); });
			t.w = group.getBoundingClientRect().width || 1;
			var copies = Math.ceil(el.clientWidth / t.w) + 1;
			for (var i = 0; i < copies; i++) { track.appendChild(group.cloneNode(true)); }
		};
		t.measure();
		measurers.push(t.measure);
		tickerList.push(t);
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) {
				t.visible = es[0].isIntersecting;
				if (t.visible) { kick(); }
			}, { rootMargin: '120px 0px' }).observe(el);
		} else {
			t.visible = true;
		}
	}); });
	if (tickerEls.length) {
		var lastT = 0;
		frameHandlers.push(function (time, v) {
			var dt = lastT ? Math.min(64, time - lastT) / 1000 : 0.016;
			lastT = time;
			var any = false;
			var dirSign = v < -0.5 ? -1 : 1;
			tickerList.forEach(function (t) {
				if (!t.visible) { return; }
				any = true;
				/* beim Scrollen nur leicht schneller (früher bis 13-fach – dann war nichts mehr lesbar) */
				var boost = 1 + Math.min(Math.abs(v) * 0.2, 1.2);
				t.f += ((t.hover ? 0.08 : 1) - t.f) * 0.08;
				t.x += t.dir * dirSign * t.speed * boost * t.f * dt;
				if (t.x <= -t.w) { t.x += t.w; }
				if (t.x > 0) { t.x -= t.w; }
				var skew = clamp(v * -0.12, -2.5, 2.5);
				t.track.style.transform = 'translate3d(' + t.x.toFixed(2) + 'px,0,0) skewX(' + skew.toFixed(2) + 'deg)';
			});
			if (!any) { lastT = 0; }
			return any;
		});
		kick();
	}

	/* ------------------------------------------------------------------ Horizontal-Scroll */

	// Breite Bildschirme: ganze Reihe samt Einleitung gepinnt. Handy und Tablet hochkant: Einleitung läuft normal
	// durch, nur die Karten bleiben stehen und fahren beim Scrollen nach links; seitlich wischen geht auch.
	// Sonst (Handy quer, sehr große Schrift) bleibt die Wischleiste aus main.js.
	$$('.is-style-hscroll').forEach(function (el) {
		var mode = '';
		var sticky;
		var track;
		var lane;
		var dist = 0;
		var tooTall = 0;
		var touch = null;
		// Vertikaler Scrollweg je Pixel seitlicher Bewegung: unter 1 = Karten laufen etwas schneller, die Seite wird kürzer.
		var SPEED = 0.7;
		var pin = function (next) {
			// Wischleiste vom Handy (main.js) erst auflösen.
			if (el._meitUnrow) { el._meitUnrow(); }
			track = doc.createElement('div');
			track.className = 'meit-hs__track';
			var intro = next === 'schmal' ? $(':scope > .meit-hs-intro', el) : null;
			Array.prototype.slice.call(el.childNodes).forEach(function (c) { if (c !== intro) { track.appendChild(c); } });
			sticky = doc.createElement('div');
			sticky.className = 'meit-hs__sticky';
			sticky.appendChild(track);
			lane = el;
			if (next === 'schmal') {
				lane = doc.createElement('div');
				lane.className = 'meit-hs__lane';
				el.appendChild(lane);
				el.classList.add('is-schmal');
			}
			lane.appendChild(sticky);
			el.classList.add('is-pinned');
			mode = next;
		};
		var unpin = function () {
			while (track.firstChild) { el.appendChild(track.firstChild); }
			sticky.remove();
			if (lane !== el) { lane.remove(); }
			el.classList.remove('is-pinned', 'is-schmal');
			el.style.height = '';
			mode = '';
			touch = null;
			if (el._meitRow) { el._meitRow(); }
		};
		var pick = function () {
			if (vw >= 1000) { return 'breit'; }
			// Ein- und ausfahrende Adressleiste darf nicht hin- und herschalten.
			return vh > vw && vh >= (mode === 'schmal' ? 440 : 520) && tooTall !== vw ? 'schmal' : '';
		};
		var measure = function () {
			var next = pick();
			if (mode && next !== mode) { unpin(); }
			if (next && !mode) { pin(next); }
			if (!mode) { return; }
			if (mode === 'schmal' && track.offsetHeight > sticky.clientHeight + 2) {
				tooTall = vw;
				unpin();
				return;
			}
			dist = Math.max(0, track.scrollWidth - sticky.clientWidth);
			lane.style.height = ((mode === 'schmal' ? sticky.offsetHeight : vh) + dist * SPEED) + 'px';
		};
		var init = function () {
			measure();
			measurers.push(measure);
		};
		if (restoring) {
			// Nach „Zurück“ oder Neu laden setzt der Browser die alte Scroll-Position, die zur fertig gemessenen
			// Seite gehört. Deshalb sofort messen – ohne Scroll-Verankerung, damit der Inhalt an diese Stelle rückt.
			root.style.overflowAnchor = 'none';
			doc.body.style.overflowAnchor = 'none';
			init();
			void root.offsetHeight;
			root.style.overflowAnchor = '';
			doc.body.style.overflowAnchor = '';
		} else {
			whenNear(el, init);
		}
		var laneTop = function () { return lane.getBoundingClientRect().top + window.scrollY; };
		scrollHandlers.push(function () {
			if (!mode) { return; }
			var r = lane.getBoundingClientRect();
			var p = dist ? clamp(-r.top / (dist * SPEED), 0, 1) : 0;
			track.style.transform = 'translate3d(' + (-p * dist).toFixed(1) + 'px,0,0)';
			el.style.setProperty('--hp', p.toFixed(3));
		});
		// Karte, die links steht, als Scroll-Position der Seite.
		var stops = function () {
			var kids = Array.prototype.slice.call(track.children);
			var first = kids[0].offsetLeft;
			return kids.map(function (c) { return laneTop() + clamp(c.offsetLeft - first, 0, dist) * SPEED; });
		};
		// Handy: seitlich wischen bewegt dieselbe Reihe (senkrecht scrollt der Browser selbst).
		el.addEventListener('touchstart', function (e) {
			touch = mode === 'schmal' && e.touches.length === 1 && sticky.contains(e.target) ?
				{ x: e.touches[0].clientX, y: e.touches[0].clientY, side: 0, from: window.scrollY } : null;
		}, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!touch) { return; }
			var dx = e.touches[0].clientX - touch.x;
			var dy = e.touches[0].clientY - touch.y;
			if (!touch.side) {
				if (Math.abs(dx) < 8 && Math.abs(dy) < 8) { return; }
				if (Math.abs(dy) >= Math.abs(dx)) { touch = null; return; }
				touch.side = 1;
			}
			touch.dx = dx;
			var top = laneTop();
			window.scrollTo({ top: clamp(touch.from - dx * SPEED, top, top + dist * SPEED), behavior: 'instant' });
		}, { passive: true });
		var release = function () {
			var t = touch;
			touch = null;
			if (!t || !t.side || !mode || Math.abs(t.dx) < 24) { return; }
			var list = stops().filter(function (s) { return t.dx < 0 ? s > t.from + 4 : s < t.from - 4; });
			if (list.length) { window.scrollTo({ top: t.dx < 0 ? list[0] : list[list.length - 1], behavior: 'smooth' }); }
		};
		el.addEventListener('touchend', release, { passive: true });
		el.addEventListener('touchcancel', function () { touch = null; }, { passive: true });
		// Tastatur: fokussierte Karte sichtbar scrollen.
		el.addEventListener('focusin', function (e) {
			if (!mode) { return; }
			var panel = e.target.closest('.meit-hs__track > *');
			if (!panel) { return; }
			sticky.scrollLeft = 0;
			var x = clamp(panel.offsetLeft - (mode === 'schmal' ? 16 : 60), 0, dist);
			window.scrollTo(0, laneTop() + x * SPEED);
		});
	});

	/* ------------------------------------------------------------------ Stapel-Karten */

	$$('.is-style-stack').forEach(function (stack) { whenNear(stack, function () {
		var cards = Array.prototype.slice.call(stack.children).filter(function (c) { return !c.matches('script, style'); });
		cards.forEach(function (c, i) { c.style.setProperty('--si', i); });
		scrollHandlers.push(function () {
			for (var i = 0; i < cards.length - 1; i++) {
				var cur = cards[i].getBoundingClientRect();
				var next = cards[i + 1].getBoundingClientRect();
				var p = clamp(1 - (next.top - cur.top) / (vh * 0.45), 0, 1);
				cards[i].style.setProperty('--sp', p.toFixed(3));
			}
		});
	}); });

	/* ------------------------------------------------------------------ Kennzahlen: riesig und gestaffelt */

	$$('.meit-stats--giant .meit-stat, .is-style-giant > *').forEach(function (s, i) { s.style.setProperty('--stagger', i); });

	/* ------------------------------------------------------------------ Leistungsliste mit Bildvorschau */

	var preview = null;
	var pv = { x: 0, y: 0, tx: 0, ty: 0, on: false };
	if (FINE) {
		$$('[data-meit-biglist]').forEach(function (list) {
			if (!preview) {
				preview = doc.createElement('div');
				preview.className = 'meit-biglist__preview';
				preview.setAttribute('aria-hidden', 'true');
				preview.innerHTML = '<img alt="" decoding="async">';
				doc.body.appendChild(preview);
			}
			var img = preview.firstChild;
			list.addEventListener('pointerenter', function () {
				// Bilder vorladen, sobald die Liste berührt wird.
				$$('[data-img]', list).forEach(function (row) { var i = new Image(); i.src = row.getAttribute('data-img'); });
			}, { once: true });
			$$('[data-img]', list).forEach(function (row) {
				row.addEventListener('pointerenter', function (e) {
					img.src = row.getAttribute('data-img');
					pv.tx = e.clientX;
					pv.ty = e.clientY;
					if (!pv.on) { pv.x = pv.tx; pv.y = pv.ty; }
					pv.on = true;
					preview.classList.add('is-on');
					list.classList.add('is-hovering');
					kick();
				});
				row.addEventListener('pointerleave', function () {
					pv.on = false;
					preview.classList.remove('is-on');
					list.classList.remove('is-hovering');
				});
			});
			list.addEventListener('pointermove', function (e) {
				pv.tx = e.clientX;
				pv.ty = e.clientY;
				kick();
			});
		});
		if (preview) {
			frameHandlers.push(function () {
				if (!pv.on) { return false; }
				pv.x = lerp(pv.x, pv.tx, 0.16);
				pv.y = lerp(pv.y, pv.ty, 0.16);
				var rot = clamp((pv.tx - pv.x) * 0.06, -8, 8);
				preview.style.transform = 'translate3d(' + pv.x.toFixed(1) + 'px,' + pv.y.toFixed(1) + 'px,0) translate(-50%,-50%) rotate(' + rot.toFixed(2) + 'deg)';
				return Math.abs(pv.tx - pv.x) > 0.3 || Math.abs(pv.ty - pv.y) > 0.3;
			});
		}
	}

	/* ------------------------------------------------------------------ Cursor-Begleiter */

	if (FINE && cfg.cursor) {
		var cur = doc.createElement('div');
		cur.className = 'meit-cursor';
		cur.setAttribute('aria-hidden', 'true');
		cur.innerHTML = '<span class="meit-cursor__ring"></span><span class="meit-cursor__label"></span>';
		doc.body.appendChild(cur);
		var label = cur.lastChild;
		var c = { x: -100, y: -100, tx: -100, ty: -100 };
		var lastLabel = '';
		doc.addEventListener('pointermove', function (e) {
			if (e.pointerType !== 'mouse') { return; }
			c.tx = e.clientX;
			c.ty = e.clientY;
			if (!cur.classList.contains('is-on')) {
				c.x = c.tx;
				c.y = c.ty;
				cur.classList.add('is-on');
			}
			var t = e.target;
			var lab = t.closest ? t.closest('[data-cursor]') : null;
			var txt = lab ? lab.getAttribute('data-cursor') : '';
			if (txt !== lastLabel) {
				label.textContent = txt;
				lastLabel = txt;
			}
			cur.classList.toggle('is-label', !!txt);
			cur.classList.toggle('is-link', !txt && !!(t.closest && t.closest('a, button, summary, label, [role="tab"]')));
			cur.classList.toggle('is-text', !!(t.closest && t.closest('input, textarea, select, iframe, .meit-assistant')));
			kick();
		}, { passive: true });
		doc.addEventListener('pointerleave', function () { cur.classList.remove('is-on'); });
		doc.addEventListener('pointerdown', function () { cur.classList.add('is-down'); });
		doc.addEventListener('pointerup', function () { cur.classList.remove('is-down'); });
		frameHandlers.push(function () {
			c.x = lerp(c.x, c.tx, 0.2);
			c.y = lerp(c.y, c.ty, 0.2);
			cur.style.transform = 'translate3d(' + c.x.toFixed(1) + 'px,' + c.y.toFixed(1) + 'px,0)';
			return Math.abs(c.tx - c.x) > 0.2 || Math.abs(c.ty - c.y) > 0.2;
		});
	}

	/* ------------------------------------------------------------------ Magnetische Buttons */

	if (FINE) {
		$$('.btn, .wp-block-button__link, .cta-band__circle, [data-magnetic]').forEach(function (m) {
			if (m.closest('.meit-assistant, .quick-contact, .site-nav, .main-nav')) { return; }
			var strength = m.classList.contains('cta-band__circle') ? 0.4 : 0.22;
			m.addEventListener('pointermove', function (e) {
				var r = m.getBoundingClientRect();
				var x = e.clientX - (r.left + r.width / 2);
				var y = e.clientY - (r.top + r.height / 2);
				m.style.transform = 'translate3d(' + (x * strength).toFixed(1) + 'px,' + (y * strength * 1.3).toFixed(1) + 'px,0)';
				m.classList.add('is-magnet');
			});
			m.addEventListener('pointerleave', function () {
				m.style.transform = '';
				m.classList.remove('is-magnet');
			});
		});
	}

	/* ------------------------------------------------------------------ Knopf-Beschriftung rollt */

	// Beim Überfahren rollt die Beschriftung nach oben und kommt von unten neu herein. Die zweite Zeile
	// ist nur ein Textschatten – Screenreader lesen den Text also weiterhin genau einmal.
	if (FINE) {
		// Gehört zur Beschriftung: Fett/Kursiv und zusammengehaltene Wörter (<meit-nw> aus inc/typo.php).
		var inlineOnly = /^(STRONG|EM|B|I|MEIT-NW)$/;
		$$('a.btn, a.wp-block-button__link').forEach(function (a) {
			if (a.closest('.meit-assistant, .quick-contact, .site-nav, .main-nav') || a.querySelector('.roll')) { return; }
			var host = a;
			var label = Array.prototype.filter.call(a.children, function (c) { return c.tagName === 'SPAN' && !c.className; });
			if (label.length === 1) { host = label[0]; }
			var text = host.textContent.replace(/\s+/g, ' ').trim();
			if (!text || text.length > 42) { return; }
			var nodes = Array.prototype.filter.call(host.childNodes, function (n) {
				return n.nodeType === 3 ? n.nodeValue.trim() !== '' : !inlineOnly.test(n.tagName);
			});
			// Nur reiner Text (gern mit Fett/Kursiv); Knöpfe mit Symbolen mitten im Text bleiben, wie sie sind.
			var parts = Array.prototype.slice.call(host.childNodes);
			if (host === a) {
				// Die Beschriftung reicht vom ersten bis zum letzten Textstück; Symbole davor oder danach
				// bleiben außerhalb. Steht ein Symbol mittendrin, bleibt der Knopf, wie er ist.
				var isLabel = function (n) { return n.nodeType === 3 ? n.nodeValue.trim() !== '' : inlineOnly.test(n.tagName); };
				var from = -1;
				var to = -1;
				parts.forEach(function (n, i) { if (isLabel(n)) { if (from < 0) { from = i; } to = i; } });
				if (from < 0) { return; }
				parts = parts.slice(from, to + 1);
				if (parts.some(function (n) { return n.nodeType === 1 && !inlineOnly.test(n.tagName); })) { return; }
			} else if (nodes.some(function (n) { return n.nodeType === 1; })) {
				return;
			}
			var roll = doc.createElement('span');
			roll.className = 'roll';
			var inner = doc.createElement('span');
			inner.className = 'roll__in';
			roll.appendChild(inner);
			host.insertBefore(roll, parts[0]);
			parts.forEach(function (n) { inner.appendChild(n); });
			if (inner.firstChild && inner.firstChild.nodeType === 3) { inner.firstChild.nodeValue = inner.firstChild.nodeValue.replace(/^\s+/, ''); }
			if (inner.lastChild && inner.lastChild.nodeType === 3) { inner.lastChild.nodeValue = inner.lastChild.nodeValue.replace(/\s+$/, ''); }
		});
	}

	/* ------------------------------------------------------------------ Klickbare Karten neigen sich */

	if (FINE) {
		$$('.is-style-card, .is-style-card-glass, .post-card').forEach(function (card) {
			if (!card.classList.contains('post-card') && !card.querySelector('.card-link a')) { return; }
			if (card.closest('.is-style-stack, .is-style-hscroll')) { return; }
			var frame = 0;
			var last = null;
			card.addEventListener('pointermove', function (e) {
				last = e;
				if (frame) { return; }
				frame = requestAnimationFrame(function () {
					frame = 0;
					var r = card.getBoundingClientRect();
					var px = clamp((last.clientX - r.left) / r.width, 0, 1) - 0.5;
					var py = clamp((last.clientY - r.top) / r.height, 0, 1) - 0.5;
					card.style.transform = 'perspective(1100px) translateY(-6px) rotateX(' + (-py * 7).toFixed(2) + 'deg) rotateY(' + (px * 7).toFixed(2) + 'deg)';
					card.classList.add('is-tilt');
				});
			});
			card.addEventListener('pointerleave', function () {
				if (frame) { cancelAnimationFrame(frame); frame = 0; }
				card.style.transform = '';
				card.classList.remove('is-tilt');
			});
		});
	}

	/* ------------------------------------------------------------------ Leuchtende Karten */
	// Am Computer folgt eine Lichtkante der Maus über ein ganzes Karten-Raster: Die Karte unter
	// dem Zeiger leuchtet am Rand am stärksten, Nachbarkarten an der zugewandten Kante.

	if (FINE) {
		var glowSel = '.is-style-card, .is-style-card-glass, .post-card';
		var glowGroups = [];
		$$(glowSel).forEach(function (card) {
			var g = card.parentElement;
			if (!g || glowGroups.indexOf(g) >= 0) { return; }
			if (g.classList.contains('meit-steps') || g.closest('.is-style-stack, .is-style-hscroll')) { return; }
			glowGroups.push(g);
		});
		glowGroups.forEach(function (g) {
			var cards = Array.prototype.filter.call(g.children, function (c) { return c.matches(glowSel); });
			if (!cards.length) { return; }
			g.classList.add('meit-glow');
			var frame = 0;
			var last = null;
			g.addEventListener('pointermove', function (e) {
				last = e;
				if (frame) { return; }
				frame = requestAnimationFrame(function () {
					frame = 0;
					cards.forEach(function (c) {
						var r = c.getBoundingClientRect();
						c.style.setProperty('--gx', Math.round(last.clientX - r.left) + 'px');
						c.style.setProperty('--gy', Math.round(last.clientY - r.top) + 'px');
					});
				});
			}, { passive: true });
			g.addEventListener('pointerenter', function () { g.classList.add('is-glowing'); });
			g.addEventListener('pointerleave', function () { g.classList.remove('is-glowing'); });
		});
	}

	/* ------------------------------------------------------------------ Werkzeug-Vitrine */
	// Vorschauen laufen nur, solange das Raster im Bild ist (spart Akku); am Computer folgt
	// eine Lichtkante der Maus über alle Kacheln.

	$$('[data-meit-tools]').forEach(function (box) {
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (e) { box.classList.toggle('is-live', e.isIntersecting); });
			}, { rootMargin: '80px 0px' }).observe(box);
		} else {
			box.classList.add('is-live');
		}
		if (!FINE) { return; }
		var grid = $('.meit-tools__grid', box);
		var tiles = $$('.meit-tools__tile', box);
		if (!grid || !tiles.length) { return; }
		var raf = 0;
		var pe = null;
		grid.addEventListener('pointermove', function (e) {
			pe = e;
			if (raf) { return; }
			raf = requestAnimationFrame(function () {
				raf = 0;
				box.classList.add('has-glow');
				tiles.forEach(function (t) {
					var r = t.getBoundingClientRect();
					t.style.setProperty('--mx', Math.round(pe.clientX - r.left) + 'px');
					t.style.setProperty('--my', Math.round(pe.clientY - r.top) + 'px');
				});
			});
		});
		grid.addEventListener('pointerleave', function () { box.classList.remove('has-glow'); });
	});

	/* ------------------------------------------------------------------ Netzwerk im Seitenkopf */

	function startNet(canvas) {
		var ctx = canvas.getContext && canvas.getContext('2d');
		if (!ctx) { return; }
		var hero = canvas.closest('.hero') || canvas.parentNode;
		var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		var W = 0;
		var H = 0;
		var pts = [];
		var mouse = { x: -9999, y: -9999 };
		var visible = true;
		var raf = 0;
		var LINK = 130;
		/* Farben aus dem CSS (heller Farbstil setzt --net-line / --net-node), sonst Türkis auf Dunkel */
		var cLine = '0,188,212';
		var cNode = '142,240,244';
		var boost = 1;
		var colors = function () {
			var css = window.getComputedStyle(hero);
			cLine = (css.getPropertyValue('--net-line') || '').trim() || '0,188,212';
			cNode = (css.getPropertyValue('--net-node') || '').trim() || '142,240,244';
			boost = cNode === '142,240,244' ? 1 : 1.35;
		};
		colors();
		// Wechsel zwischen heller und dunkler Ansicht: Farben neu lesen
		doc.addEventListener('meit:scheme', colors);
		var resize = function () {
			W = canvas.clientWidth;
			H = canvas.clientHeight;
			canvas.width = Math.round(W * dpr);
			canvas.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = Math.round(clamp((W * H) / 15000, 22, 95) * (W < 700 ? 0.55 : 1));
			LINK = W < 700 ? 100 : 135;
			pts = [];
			for (var i = 0; i < n; i++) {
				pts.push({ x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - 0.5) * 0.28, vy: (Math.random() - 0.5) * 0.28, r: Math.random() * 1.5 + 0.7 });
			}
		};
		var draw = function () {
			raf = 0;
			ctx.clearRect(0, 0, W, H);
			var i;
			var j;
			for (i = 0; i < pts.length; i++) {
				var p = pts[i];
				p.x += p.vx;
				p.y += p.vy;
				if (p.x < 0 || p.x > W) { p.vx *= -1; }
				if (p.y < 0 || p.y > H) { p.vy *= -1; }
				var mx = mouse.x - p.x;
				var my = mouse.y - p.y;
				var md = mx * mx + my * my;
				if (md < 32000) {
					p.x -= mx * 0.006;
					p.y -= my * 0.006;
				}
			}
			ctx.lineWidth = 1;
			for (i = 0; i < pts.length; i++) {
				var a = pts[i];
				for (j = i + 1; j < pts.length; j++) {
					var b = pts[j];
					var dx = a.x - b.x;
					var dy = a.y - b.y;
					var d2 = dx * dx + dy * dy;
					if (d2 < LINK * LINK) {
						var al = (1 - Math.sqrt(d2) / LINK) * 0.32 * boost;
						ctx.strokeStyle = 'rgba(' + cLine + ',' + al.toFixed(3) + ')';
						ctx.beginPath();
						ctx.moveTo(a.x, a.y);
						ctx.lineTo(b.x, b.y);
						ctx.stroke();
					}
				}
				var ex = a.x - mouse.x;
				var ey = a.y - mouse.y;
				var e2 = ex * ex + ey * ey;
				if (e2 < 190 * 190) {
					ctx.strokeStyle = 'rgba(' + cNode + ',' + ((1 - Math.sqrt(e2) / 190) * 0.55).toFixed(3) + ')';
					ctx.beginPath();
					ctx.moveTo(a.x, a.y);
					ctx.lineTo(mouse.x, mouse.y);
					ctx.stroke();
				}
				ctx.fillStyle = 'rgba(' + cNode + ',0.75)';
				ctx.beginPath();
				ctx.arc(a.x, a.y, a.r, 0, 6.2832);
				ctx.fill();
			}
			if (visible && !doc.hidden) { raf = window.requestAnimationFrame(draw); }
		};
		resize();
		hero.classList.add('has-net-canvas');
		window.addEventListener('resize', function () { resize(); });
		hero.addEventListener('pointermove', function (e) {
			var r = canvas.getBoundingClientRect();
			mouse.x = e.clientX - r.left;
			mouse.y = e.clientY - r.top;
		}, { passive: true });
		hero.addEventListener('pointerleave', function () { mouse.x = -9999; mouse.y = -9999; });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) {
				visible = es[0].isIntersecting;
				if (visible && !raf) { raf = window.requestAnimationFrame(draw); }
			}).observe(canvas);
		}
		doc.addEventListener('visibilitychange', function () {
			if (!doc.hidden && visible && !raf) { raf = window.requestAnimationFrame(draw); }
		});
		raf = window.requestAnimationFrame(draw);
	}
	/* ------------------------------------------------------------------ Höhenlinien im Seitenkopf */

	// Ein ruhiges Gelände aus wenigen Hügeln, gezeichnet als Höhenlinien wie auf einer Wanderkarte
	// (jede fünfte Linie kräftiger). Die Hügel wandern sehr langsam; unter dem Mauszeiger hebt sich
	// sanft eine kleine Kuppe. Koordinaten im Bildfeld 1200 × 700, das wie ein Hintergrundbild den
	// Seitenkopf füllt. Dasselbe Feld erzeugt das ruhende Ersatzbild assets/img/hoehenlinien.svg
	// (qa-werkzeuge/hoehenlinien.mjs liest Feld und Rechnung zwischen den Markierungen aus).
	/* HOEHENLINIEN-FELD:START */
	var CONTOUR = {
		w: 1200,
		h: 700,
		levels: [0.05, 1.6, 0.085],
		index: 5,
		// x, y, Breite, Tiefe, Drehung (Grad), Höhe, Wanderweite x, y, Dauer (s), Phase
		hills: [
			[930, 300, 150, 105, -30, 1.15, 30, 20, 46, 0],
			[1085, 565, 120, 90, 20, 0.85, 24, 26, 38, 1.7],
			[720, 150, 130, 85, 10, 0.62, 34, 16, 52, 3.1],
			[1190, 110, 170, 95, 0, 0.72, 26, 14, 60, 4.4],
			[290, 600, 230, 130, -15, 0.5, 30, 18, 56, 2.2],
			[1010, 440, 210, 55, 55, 0.35, 20, 20, 64, 0.9],
			[520, 340, 170, 130, 0, -0.25, 22, 24, 44, 5.3]
		],
		tilt: 0.1,
		waves: [[0.0125, 0.0068, 0.05, 0], [0.0041, -0.0165, 0.04, 1.3], [-0.0092, 0.0031, 0.03, 2.6], [0.027, 0.019, 0.018, 0.7], [-0.021, 0.031, 0.014, 4.1]]
	};

	function contourField(F, t) {
		var hs = F.hills.map(function (h) {
			var a = t * 6.2832 / h[8] + h[9];
			var r = h[4] * Math.PI / 180;
			var ix = 1 / (2 * h[2] * h[2]);
			var iy = 1 / (2 * h[3] * h[3]);
			return { x: h[0] + h[6] * Math.sin(a), y: h[1] + h[7] * Math.cos(a * 0.8), c: Math.cos(r), s: Math.sin(r), ix: ix, iy: iy, m: Math.min(ix, iy), h: h[5] * (1 + 0.04 * Math.sin(a * 1.3)) };
		});
		var nw = F.waves.length;
		var tl = F.tilt / F.w;
		var f = function (u, v) {
			var z = tl * u;
			for (var i = 0; i < hs.length; i++) {
				var q = hs[i];
				var dx = u - q.x;
				var dy = v - q.y;
				var ru = dx * q.c + dy * q.s;
				var rv = dy * q.c - dx * q.s;
				z += q.h * Math.exp(-(ru * ru * q.ix + rv * rv * q.iy));
			}
			for (var k = 0; k < nw; k++) {
				var w = F.waves[k];
				z += w[2] * Math.sin(u * w[0] + v * w[1] + w[3] + t * 0.02);
			}
			return z;
		};
		// Ganzes Gitter auf einmal (für die Animation): Wellen je Spalte und Zeile vorberechnet
		// (sin(a + b) = sin a · cos b + cos a · sin b), Hügel nur dort, wo sie noch messbar beitragen
		// (Fehler unter 0,003 – weit unter einer Höhenstufe).
		f.grid = function (g, nx, ny, u0, v0, du) {
			var i;
			var j;
			var k;
			var su = [];
			var cu = [];
			var sv = [];
			var cv = [];
			for (k = 0; k < nw; k++) {
				var w = F.waves[k];
				var s1 = new Float32Array(nx);
				var c1 = new Float32Array(nx);
				var s2 = new Float32Array(ny);
				var c2 = new Float32Array(ny);
				for (i = 0; i < nx; i++) {
					var aa = (u0 + i * du) * w[0] + w[3] + t * 0.02;
					s1[i] = w[2] * Math.sin(aa);
					c1[i] = w[2] * Math.cos(aa);
				}
				for (j = 0; j < ny; j++) {
					var bb = (v0 + j * du) * w[1];
					s2[j] = Math.sin(bb);
					c2[j] = Math.cos(bb);
				}
				su.push(s1);
				cu.push(c1);
				sv.push(s2);
				cv.push(c2);
			}
			for (j = 0; j < ny; j++) {
				var v = v0 + j * du;
				var act = [];
				for (k = 0; k < hs.length; k++) {
					var ey = v - hs[k].y;
					if (ey * ey * hs[k].m <= 6.2) { act.push(hs[k]); }
				}
				for (i = 0; i < nx; i++) {
					var u = u0 + i * du;
					var z = tl * u;
					for (var n = 0; n < act.length; n++) {
						var q = act[n];
						var dx = u - q.x;
						var dy = v - q.y;
						if ((dx * dx + dy * dy) * q.m > 6.2) { continue; }
						var ru = dx * q.c + dy * q.s;
						var rv = dy * q.c - dx * q.s;
						z += q.h * Math.exp(-(ru * ru * q.ix + rv * rv * q.iy));
					}
					for (k = 0; k < nw; k++) {
						z += su[k][i] * cv[k][j] + cu[k][i] * sv[k][j];
					}
					g[j * nx + i] = z;
				}
			}
		};
		return f;
	}

	// Marching Squares: Gitterwerte g (nx × ny, Abstand step, Ursprung ox/oy) → Strecken je Höhenstufe
	// (je Stufe ein flaches Feld x1, y1, x2, y2, …).
	function contourSegments(g, nx, ny, step, ox, oy, lv) {
		var out = [];
		var L0 = lv[0];
		var dL = lv[2];
		var n = Math.round((lv[1] - lv[0]) / dL) + 1;
		var k;
		for (k = 0; k < n; k++) { out.push([]); }
		for (var j = 0; j < ny - 1; j++) {
			for (var i = 0; i < nx - 1; i++) {
				var a = g[j * nx + i];
				var b = g[j * nx + i + 1];
				var c = g[(j + 1) * nx + i + 1];
				var d = g[(j + 1) * nx + i];
				var lo = Math.min(a, b, c, d);
				var hi = Math.max(a, b, c, d);
				var k0 = Math.max(0, Math.ceil((lo - L0) / dL));
				var k1 = Math.min(n - 1, Math.floor((hi - L0) / dL));
				if (k0 > k1) { continue; }
				var x0 = ox + i * step;
				var y0 = oy + j * step;
				for (k = k0; k <= k1; k++) {
					var L = L0 + k * dL;
					var m = (a > L ? 8 : 0) | (b > L ? 4 : 0) | (c > L ? 2 : 0) | (d > L ? 1 : 0);
					if (m === 0 || m === 15) { continue; }
					// Schnittpunkte an den Kanten oben (T), rechts (R), unten (B), links (W)
					var tx = x0 + (L - a) / (b - a) * step;
					var ry = y0 + (L - b) / (c - b) * step;
					var bx = x0 + (L - d) / (c - d) * step;
					var wy = y0 + (L - a) / (d - a) * step;
					var xr = x0 + step;
					var yb = y0 + step;
					var s = out[k];
					if (m === 5 || m === 10) {
						if ((m === 5) === ((a + b + c + d) / 4 > L)) {
							s.push(x0, wy, tx, y0, bx, yb, xr, ry);
						} else {
							s.push(x0, wy, bx, yb, tx, y0, xr, ry);
						}
					} else if (m === 1 || m === 14) {
						s.push(x0, wy, bx, yb);
					} else if (m === 2 || m === 13) {
						s.push(bx, yb, xr, ry);
					} else if (m === 3 || m === 12) {
						s.push(x0, wy, xr, ry);
					} else if (m === 4 || m === 11) {
						s.push(tx, y0, xr, ry);
					} else if (m === 6 || m === 9) {
						s.push(tx, y0, bx, yb);
					} else {
						s.push(x0, wy, tx, y0);
					}
				}
			}
		}
		return out;
	}
	/* HOEHENLINIEN-FELD:END */

	function startContour(canvas) {
		var ctx = canvas.getContext && canvas.getContext('2d');
		if (!ctx) { return; }
		var hero = canvas.closest('.hero') || canvas.parentNode;
		var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		var F = CONTOUR;
		var W = 0;
		var H = 0;
		var sc = 1;
		var ox = 0;
		var oy = 0;
		var step = 12;
		var nx = 0;
		var ny = 0;
		var grid = null;
		var visible = true;
		var raf = 0;
		var last = 0;
		var t0 = 0;
		var mouse = { u: -9999, v: -9999, on: 0, lift: 0 };
		var cLine = '0,188,212';
		var colors = function () {
			var css = window.getComputedStyle(hero);
			cLine = (css.getPropertyValue('--contour') || css.getPropertyValue('--net-line') || '').trim() || '0,188,212';
			last = 0;
		};
		colors();
		// Wechsel zwischen heller und dunkler Ansicht: Linienfarbe neu lesen
		doc.addEventListener('meit:scheme', colors);
		var resize = function () {
			W = canvas.clientWidth;
			H = canvas.clientHeight;
			canvas.width = Math.round(W * dpr);
			canvas.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			// wie „cover“: das Bildfeld füllt den Seitenkopf, mittig
			sc = Math.max(W / F.w, H / F.h);
			ox = (W - F.w * sc) / 2;
			oy = (H - F.h * sc) / 2;
			step = W < 700 ? 15 : 13;
			nx = Math.ceil(W / step) + 2;
			ny = Math.ceil(H / step) + 2;
			grid = new Float32Array(nx * ny);
		};
		var draw = function (now) {
			raf = 0;
			if (visible && !doc.hidden) { raf = window.requestAnimationFrame(draw); }
			// ruhige Bewegung braucht keine 60 Bilder pro Sekunde
			if (now - last < 42) { return; }
			last = now;
			if (!t0) { t0 = now; }
			var t = (now - t0) / 1000;
			var u0 = (-step - ox) / sc;
			var v0 = (-step - oy) / sc;
			var du = step / sc;
			contourField(F, t).grid(grid, nx, ny, u0, v0, du);
			// kleine Kuppe unter dem Mauszeiger, sanft ein- und ausgeblendet (nur im Umkreis gerechnet)
			mouse.lift += ((mouse.on ? 0.3 : 0) - mouse.lift) * 0.08;
			var lift = mouse.lift;
			if (lift > 0.002) {
				var R = 245;
				var i0 = Math.max(0, Math.floor((mouse.u - R - u0) / du));
				var i1 = Math.min(nx - 1, Math.ceil((mouse.u + R - u0) / du));
				var j0 = Math.max(0, Math.floor((mouse.v - R - v0) / du));
				var j1 = Math.min(ny - 1, Math.ceil((mouse.v + R - v0) / du));
				for (var j = j0; j <= j1; j++) {
					var dv = v0 + j * du - mouse.v;
					for (var i = i0; i <= i1; i++) {
						var dw = u0 + i * du - mouse.u;
						grid[j * nx + i] += lift * Math.exp(-(dw * dw + dv * dv) / 9800);
					}
				}
			}
			var segs = contourSegments(grid, nx, ny, step, -step, -step, F.levels);
			ctx.clearRect(0, 0, W, H);
			ctx.lineJoin = 'round';
			for (var k = 0; k < segs.length; k++) {
				var s = segs[k];
				if (!s.length) { continue; }
				var strong = (k + 1) % F.index === 0;
				ctx.lineWidth = strong ? 1.5 : 1;
				ctx.strokeStyle = 'rgba(' + cLine + ',' + (strong ? 0.4 : 0.22) + ')';
				ctx.beginPath();
				for (var n = 0; n < s.length; n += 4) {
					ctx.moveTo(s[n], s[n + 1]);
					ctx.lineTo(s[n + 2], s[n + 3]);
				}
				ctx.stroke();
			}
		};
		resize();
		hero.classList.add('has-net-canvas');
		window.addEventListener('resize', function () { resize(); last = 0; });
		if (FINE) {
			hero.addEventListener('pointermove', function (e) {
				var r = canvas.getBoundingClientRect();
				mouse.u = (e.clientX - r.left - ox) / sc;
				mouse.v = (e.clientY - r.top - oy) / sc;
				// nur über freiem Hintergrund, nicht unter Text oder Karte
				mouse.on = e.target.closest && e.target.closest('.hero__copy, .hero-check, .status-panel') ? 0 : 1;
			}, { passive: true });
			hero.addEventListener('pointerleave', function () { mouse.on = 0; });
		}
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) {
				visible = es[0].isIntersecting;
				if (visible && !raf) { raf = window.requestAnimationFrame(draw); }
			}).observe(canvas);
		}
		doc.addEventListener('visibilitychange', function () {
			if (!doc.hidden && visible && !raf) { raf = window.requestAnimationFrame(draw); }
		});
		raf = window.requestAnimationFrame(draw);
	}

	var nets = $$('canvas[data-net]');
	if (nets.length) {
		var go = function () { nets.forEach(function (c) { if (c.getAttribute('data-net') === 'contour') { startContour(c); } else { startNet(c); } }); };
		var later = function () {
			if ('requestIdleCallback' in window) { window.requestIdleCallback(go, { timeout: 1500 }); } else { window.setTimeout(go, 600); }
		};
		if (doc.readyState === 'complete') { later(); } else { window.addEventListener('load', later); }
	}

	/* ------------------------------------------------------------------ Ablauf-Linie (Schritte) */

	// Eine Linie verbindet die nummerierten Schritte und füllt sich beim Scrollen.
	// Nebeneinander (Desktop) läuft sie über den Karten, untereinander (Handy) links daneben;
	// bei gemischten Rastern (z. B. 2 × 2) bleibt sie weg.
	$$('.meit-steps').forEach(function (grid) { whenNear(grid, function () {
		var cards = Array.prototype.slice.call(grid.children).filter(function (c) { return c.classList.contains('is-style-card'); });
		if (cards.length < 2) { return; }
		var line = doc.createElement('span');
		line.className = 'meit-steps__line';
		line.setAttribute('aria-hidden', 'true');
		var fill = doc.createElement('span');
		fill.className = 'meit-steps__fill';
		line.appendChild(fill);
		var dots = cards.map(function () {
			var d = doc.createElement('i');
			line.appendChild(d);
			return d;
		});
		grid.classList.add('has-steps-line');
		grid.appendChild(line);

		var mode = '';
		var start = 0;
		var len = 0;
		var marks = [];
		var numberCenter = function (card, axis) {
			var cs = window.getComputedStyle(card, '::before');
			if (axis === 'x') {
				var l = parseFloat(cs.left) || 24;
				var w = parseFloat(cs.width);
				return l + (w > 0 && w < 120 ? w / 2 : 16);
			}
			var t = parseFloat(cs.top) || 19;
			var h = parseFloat(cs.height);
			return t + (h > 0 && h < 120 ? h / 2 : 14);
		};
		var measure = function () {
			grid.classList.remove('has-line', 'has-line--row', 'has-line--col');
			var tops = cards.map(function (c) { return c.offsetTop; });
			var lefts = cards.map(function (c) { return c.offsetLeft; });
			var same = function (arr) { return arr.every(function (v) { return Math.abs(v - arr[0]) < 4; }); };
			mode = same(tops) ? 'row' : (same(lefts) ? 'col' : '');
			if (!mode) { return; }
			grid.classList.add('has-line', 'has-line--' + mode);
			var pos = cards.map(function (c) {
				return mode === 'row' ? c.offsetLeft + numberCenter(c, 'x') : c.offsetTop + numberCenter(c, 'y');
			});
			start = pos[0];
			len = Math.max(1, pos[pos.length - 1] - start);
			marks = pos.map(function (v) { return (v - start) / len; });
			if (mode === 'row') {
				line.style.cssText = 'left:' + start + 'px;width:' + len + 'px;top:0.9rem;height:2px';
			} else {
				line.style.cssText = 'top:' + start + 'px;height:' + len + 'px;left:0.45rem;width:2px';
			}
			dots.forEach(function (d, i) {
				d.style.cssText = mode === 'row' ? 'left:' + (marks[i] * 100) + '%' : 'top:' + (marks[i] * 100) + '%';
			});
			dirty = true;
			kick();
		};
		measure();
		measurers.push(measure);
		scrollHandlers.push(function () {
			if (!mode) { return; }
			var r = grid.getBoundingClientRect();
			var p = mode === 'row' ?
				clamp((vh * 0.85 - r.top) / (vh * 0.45), 0, 1) :
				clamp((vh * 0.62 - r.top - start) / len, 0, 1);
			fill.style.transform = (mode === 'row' ? 'scaleX(' : 'scaleY(') + p.toFixed(4) + ')';
			for (var i = 0; i < marks.length; i++) {
				var on = p >= marks[i] - 0.001;
				dots[i].classList.toggle('is-on', on);
				cards[i].classList.toggle('is-reached', on);
			}
		});
	}); });

	/* ------------------------------------------------------------------ Fußzeile als Vorhang */

	var footer = $('.site-footer');
	if (footer) {
		var curtain = function () {
			var ok = vw >= 900 && footer.offsetHeight < vh * 0.9;
			doc.body.classList.toggle('has-footer-reveal', ok);
		};
		curtain();
		measurers.push(curtain);
	}

	/* ------------------------------------------------------------------ Start */

	measureAll();
	kick();
	var afterLoad = function () {
		measureAll();
		dirty = true;
		kick();
	};
	if (doc.readyState === 'complete') { window.setTimeout(afterLoad, 0); } else { window.addEventListener('load', afterLoad); }
}));
