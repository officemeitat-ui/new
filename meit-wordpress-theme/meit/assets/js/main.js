/*!
 * ME-IT Theme – Navigation und Effekte (ohne Abhängigkeiten, ~6 KB).
 * Effekte laufen nur, wenn <html> die Klasse "fx" hat (siehe inc/setup.php):
 * also mit JavaScript, eingeschalteten Effekten und ohne „Bewegung reduzieren“.
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;
	var FX = root.classList.contains('fx');
	var finePointer = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
	var $ = function (sel, ctx) { return (ctx || doc).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };

	/* ---------- Kopfbereich: Hintergrund, Ein-/Ausblenden, Fortschritt ---------- */

	var header = $('[data-header]');
	var progressBar = $('[data-scroll-progress]');
	var lastY = window.scrollY;

	function updateHeader(y) {
		if (!header) { return; }
		header.classList.toggle('is-scrolled', y > 12);
		var goingDown = y > lastY;
		if (Math.abs(y - lastY) > 6) {
			header.classList.toggle('is-hidden', goingDown && y > 420);
			lastY = y;
		}
		if (progressBar) {
			var max = root.scrollHeight - window.innerHeight;
			progressBar.style.setProperty('--scroll', max > 0 ? (y / max).toFixed(4) : 0);
		}
	}

	/* ---------- Navigation ---------- */

	var nav = $('[data-nav]');
	var navToggle = $('[data-nav-toggle]');

	function setNav(open) {
		if (!nav || !navToggle) { return; }
		nav.classList.toggle('is-open', open);
		navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		doc.body.classList.toggle('nav-open', open);
		if (header) { header.classList.toggle('is-menu-open', open); }
	}

	if (navToggle) {
		navToggle.addEventListener('click', function () {
			setNav(!nav.classList.contains('is-open'));
		});
	}

	function closeSubmenus(except) {
		$$('.site-nav .menu > li.is-open').forEach(function (li) {
			if (li === except) { return; }
			li.classList.remove('is-open');
			$$(':scope > button', li).forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
		});
	}

	$$('.site-nav .submenu-toggle, .site-nav .menu-parent').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			var li = btn.closest('li');
			var open = !li.classList.contains('is-open');
			closeSubmenus(li);
			li.classList.toggle('is-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	});

	doc.addEventListener('click', function (e) {
		if (!e.target.closest('.site-nav')) { closeSubmenus(); }
		var link = e.target.closest('.site-nav a');
		if (link && nav && nav.classList.contains('is-open')) { setNav(false); }
	});

	doc.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var openLi = $('.site-nav .menu > li.is-open');
		closeSubmenus();
		if (nav && nav.classList.contains('is-open')) {
			setNav(false);
			navToggle.focus();
		} else if (openLi) {
			var b = $(':scope > button', openLi);
			if (b) { b.focus(); }
		}
	});

	window.addEventListener('resize', function () {
		if (window.innerWidth >= 1100 && nav && nav.classList.contains('is-open')) { setNav(false); }
	});

	/* ---------- Schwebender Kontakt-Button ---------- */

	var qc = $('[data-quick-contact]');
	if (qc) {
		var qcBtn = $('.quick-contact__toggle', qc);
		var setQc = function (open) {
			qc.classList.toggle('is-open', open);
			qcBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
		};
		qcBtn.addEventListener('click', function () { setQc(!qc.classList.contains('is-open')); });
		doc.addEventListener('click', function (e) {
			if (!e.target.closest('[data-quick-contact]')) { setQc(false); }
		});
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && qc.classList.contains('is-open')) {
				setQc(false);
				qcBtn.focus();
			}
		});
	}

	/* ---------- Google-Karte mit 2-Klick-Lösung ---------- */

	var MAP_KEY = 'meitMapsConsent';
	$$('[data-meit-map]').forEach(function (box) {
		var load = function () {
			var frame = $('.meit-map__frame', box);
			var iframe = doc.createElement('iframe');
			iframe.src = box.getAttribute('data-src');
			iframe.title = box.getAttribute('data-title') || 'Google Maps';
			iframe.loading = 'lazy';
			iframe.setAttribute('allowfullscreen', '');
			iframe.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
			frame.innerHTML = '';
			frame.appendChild(iframe);
			box.classList.add('is-loaded');
		};
		var stored = false;
		try { stored = window.localStorage.getItem(MAP_KEY) === '1'; } catch (e) { stored = false; }
		if (stored) { load(); return; }
		var btn = $('[data-meit-map-load]', box);
		if (btn) {
			btn.addEventListener('click', function () {
				var remember = $('[data-meit-map-remember]', box);
				if (remember && remember.checked) {
					try { window.localStorage.setItem(MAP_KEY, '1'); } catch (e) { /* ohne Speicher einfach nur laden */ }
				}
				load();
			});
		}
	});

	/* ---------- Tabs (ohne JavaScript: alle Inhalte untereinander) ---------- */

	$$('.meit-tabs').forEach(function (tabs, ti) {
		var panels = $$(':scope > .meit-tab', tabs);
		if (panels.length < 2) { return; }
		var list = doc.createElement('div');
		list.className = 'meit-tabs__list';
		list.setAttribute('role', 'tablist');
		var buttons = panels.map(function (panel, i) {
			var title = $(':scope > .meit-tab__title', panel);
			var id = 'meit-tab-' + ti + '-' + i;
			var btn = doc.createElement('button');
			btn.type = 'button';
			btn.className = 'meit-tabs__tab';
			btn.id = id + '-tab';
			btn.setAttribute('role', 'tab');
			btn.setAttribute('aria-controls', id);
			btn.textContent = title ? title.textContent : 'Tab ' + (i + 1);
			panel.id = id;
			panel.setAttribute('role', 'tabpanel');
			panel.setAttribute('aria-labelledby', btn.id);
			panel.tabIndex = 0;
			list.appendChild(btn);
			return btn;
		});
		var select = function (index, focus) {
			panels.forEach(function (panel, j) {
				var on = j === index;
				panel.hidden = !on;
				buttons[j].setAttribute('aria-selected', on ? 'true' : 'false');
				buttons[j].tabIndex = on ? 0 : -1;
			});
			if (focus) { buttons[index].focus(); }
		};
		buttons.forEach(function (btn, i) {
			btn.addEventListener('click', function () { select(i); });
			btn.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowRight') { next = (i + 1) % buttons.length; }
				if (e.key === 'ArrowLeft') { next = (i - 1 + buttons.length) % buttons.length; }
				if (e.key === 'Home') { next = 0; }
				if (e.key === 'End') { next = buttons.length - 1; }
				if (next !== null) { e.preventDefault(); select(next, true); }
			});
		});
		tabs.insertBefore(list, tabs.firstChild);
		tabs.classList.add('is-enhanced');
		select(0);
	});

	/* ---------- Lichtkegel auf Karten (folgt dem Mauszeiger) ---------- */

	if (finePointer) {
		var spotFrame = 0;
		doc.addEventListener('pointermove', function (e) {
			if (spotFrame) { return; }
			spotFrame = requestAnimationFrame(function () {
				spotFrame = 0;
				var card = e.target.closest && e.target.closest('.is-style-card, .is-style-card-glass');
				if (!card) { return; }
				var r = card.getBoundingClientRect();
				card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
				card.style.setProperty('--my', (e.clientY - r.top) + 'px');
			});
		}, { passive: true });
	}

	/* ---------- Einzugsgebiet-Karte: Liste und Karte heben gemeinsam hervor ---------- */

	$$('[data-meit-area]').forEach(function (area) {
		var set = function (slug, on) {
			$$('[data-place="' + slug + '"]', area).forEach(function (el) { el.classList.toggle('is-active', on); });
			var place = $('.meit-area__place[data-place="' + slug + '"]', area);
			var n = place ? parseInt(place.style.getPropertyValue('--n'), 10) : -1;
			var line = n > 0 ? $$('.meit-area__line', area).filter(function (l) { return parseInt(l.style.getPropertyValue('--n'), 10) === n; })[0] : null;
			if (line) { line.classList.toggle('is-active', on); }
		};
		$$('[data-place]', area).forEach(function (el) {
			var slug = el.getAttribute('data-place');
			el.addEventListener('mouseenter', function () { set(slug, true); });
			el.addEventListener('mouseleave', function () { set(slug, false); });
			if (el.tagName === 'LI') {
				el.tabIndex = 0;
				el.addEventListener('focus', function () { set(slug, true); });
				el.addEventListener('blur', function () { set(slug, false); });
			}
		});
	});

	/* ---------- Live-Status „Jetzt erreichbar“ (Wiener Zeit, österreichische Feiertage) ---------- */

	(function () {
		var cfg = window.meitHours;
		var slots = $$('[data-meit-open]');
		var dots = $$('[data-meit-open-dot]');
		if (!cfg || !cfg.days || (!slots.length && !dots.length) || !window.Intl) { return; }
		var WD = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
		var WDL = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };
		var iso = function (d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); };
		var easter = function (y) {
			var a = y % 19, b = Math.floor(y / 100), c = y % 100, d = Math.floor(b / 4), e = b % 4;
			var f = Math.floor((b + 8) / 25), g = Math.floor((b - f + 1) / 3), h = (19 * a + b - d - g + 15) % 30;
			var i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7, m = Math.floor((a + 11 * h + 22 * l) / 451);
			var month = Math.floor((h + l - 7 * m + 114) / 31), day = ((h + l - 7 * m + 114) % 31) + 1;
			return Date.UTC(y, month - 1, day);
		};
		var holidays = {};
		var holidayName = function (d) {
			var y = d.getUTCFullYear();
			if (!holidays[y]) {
				var e = easter(y), DAY = 86400000, h = {};
				[['01-01', 'Neujahr'], ['01-06', 'Heilige Drei Könige'], ['05-01', 'Staatsfeiertag'], ['08-15', 'Mariä Himmelfahrt'], ['10-26', 'Nationalfeiertag'], ['11-01', 'Allerheiligen'], ['12-08', 'Mariä Empfängnis'], ['12-25', 'Christtag'], ['12-26', 'Stefanitag']].forEach(function (x) { h[y + '-' + x[0]] = x[1]; });
				[[1, 'Ostermontag'], [39, 'Christi Himmelfahrt'], [50, 'Pfingstmontag'], [60, 'Fronleichnam']].forEach(function (x) { h[iso(new Date(e + x[0] * DAY))] = x[1]; });
				holidays[y] = h;
			}
			return holidays[y][iso(d)] || '';
		};
		var closedDay = function (d) {
			var s = iso(d);
			return (cfg.closed || []).some(function (r) { return s >= r[0] && s <= r[1]; });
		};
		var toMin = function (t) { var p = t.split(':'); return parseInt(p[0], 10) * 60 + parseInt(p[1], 10); };
		var vienna = function () {
			var parts = {};
			new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Vienna', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
				.formatToParts(new Date()).forEach(function (p) { parts[p.type] = p.value; });
			return { date: new Date(Date.UTC(+parts.year, +parts.month - 1, +parts.day)), min: (+parts.hour) * 60 + (+parts.minute) };
		};
		var status = function () {
			var now = vienna();
			var reason = holidayName(now.date) || (closedDay(now.date) ? 'Betriebsurlaub' : '');
			for (var k = 0; k < 21; k++) {
				var d = new Date(now.date.getTime() + k * 86400000);
				var hours = cfg.days[d.getUTCDay()];
				if (!hours || holidayName(d) || closedDay(d)) { continue; }
				var o = toMin(hours[0]), c = toMin(hours[1]);
				if (k === 0 && now.min >= o && now.min < c) {
					return { open: true, text: 'Jetzt erreichbar · bis ' + hours[1] + ' Uhr' };
				}
				if (k === 0 && now.min < o) {
					return { open: false, text: 'Öffnet heute um ' + hours[0] + ' Uhr' };
				}
				if (k === 0) { continue; }
				var when = k === 1 ? 'morgen ab ' : (k < 7 ? WD[d.getUTCDay()] + ' ab ' : WDL[d.getUTCDay()] + ', ' + d.getUTCDate() + '.' + (d.getUTCMonth() + 1) + '. ab ');
				return { open: false, text: (reason ? 'Heute ' + (reason === 'Betriebsurlaub' ? 'Betriebsurlaub' : 'Feiertag') + ' · wieder ' : 'Geschlossen · wieder ') + when + hours[0] + ' Uhr' };
			}
			return null;
		};
		var render = function () {
			var s = status();
			if (!s) { return; }
			slots.forEach(function (el) {
				el.querySelector('.meit-open__text').textContent = s.text;
				el.classList.toggle('is-open', s.open);
				el.hidden = false;
			});
			dots.forEach(function (el) { el.classList.toggle('is-open', s.open); });
		};
		render();
		window.setInterval(render, 60000);
	}());

	if (!FX) {
		// Ohne Effekte: SVG-Animationen anhalten, Rest bleibt statisch.
		$$('svg').forEach(function (s) { if (s.pauseAnimations) { s.pauseAnimations(); } });
		window.addEventListener('scroll', function () { updateHeader(window.scrollY); }, { passive: true });
		updateHeader(window.scrollY);
		return;
	}

	/* ---------- Einblenden mit Zoom ---------- */

	var GRID_SELECTOR = '.is-layout-grid, .wp-block-columns, .meit-stats, .meit-steps, .meit-pricing, .meit-faq, .post-grid';

	function markReveal(el, mode, index) {
		if (el.hasAttribute('data-reveal') && index === undefined) { return; }
		if (!el.hasAttribute('data-reveal')) { el.setAttribute('data-reveal', mode || ''); }
		if (index !== undefined) { el.style.setProperty('--stagger', Math.min(index, 8)); }
	}

	function collect(container) {
		Array.prototype.forEach.call(container.children, function (el) {
			// Im Editor gewählte Animation (Baukasten) hat Vorrang vor der automatischen.
			if (el.hasAttribute('data-reveal')) { return; }
			if (el.matches('.meit-shape')) { return; }
			if (el.matches('.alignfull, .meit-zoom-statement, script, style')) {
				if (el.matches('.alignfull:not(.meit-zoom-statement)')) { collect(el); }
				return;
			}
			if (el.matches(GRID_SELECTOR)) {
				var items = el.matches('.wp-block-columns') ? $$(':scope > .wp-block-column', el) : Array.prototype.slice.call(el.children);
				items.forEach(function (child, i) { markReveal(child, 'zoom', i); });
				return;
			}
			if (el.matches('.wp-block-image, figure, .meit-zoom-image')) {
				markReveal(el, 'zoom');
				return;
			}
			markReveal(el, '');
		});
	}

	var content = $('.entry-content');
	if (content) { collect(content); }

	var revealTargets = $$('[data-reveal]:not([data-reveal="none"])');
	revealTargets.forEach(function (el) {
		var delay = el.getAttribute('data-reveal-delay');
		if (delay) { el.style.transitionDelay = parseInt(delay, 10) + 'ms'; }
	});
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-visible');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		revealTargets.forEach(function (el) { io.observe(el); });
	} else {
		revealTargets.forEach(function (el) { el.classList.add('is-visible'); });
	}

	/* ---------- Zahlen hochzählen ---------- */

	function countUp(el) {
		var text = el.textContent;
		var m = text.match(/^(\D*)(\d+(?:[.,]\d+)?)(.*)$/s);
		if (!m) { return; }
		var prefix = m[1];
		var raw = m[2];
		var suffix = m[3];
		var decimals = (raw.split(/[.,]/)[1] || '').length;
		var sep = raw.indexOf(',') > -1 ? ',' : '.';
		var target = parseFloat(raw.replace(',', '.'));
		var start = null;
		var dur = 1400;
		function step(ts) {
			if (!start) { start = ts; }
			var t = Math.min(1, (ts - start) / dur);
			var eased = 1 - Math.pow(1 - t, 4);
			var val = (target * eased).toFixed(decimals).replace('.', sep);
			el.textContent = prefix + val + suffix;
			if (t < 1) { requestAnimationFrame(step); }
		}
		requestAnimationFrame(step);
	}

	var counters = $$('.count-up');
	if (counters.length && 'IntersectionObserver' in window) {
		var cio = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					countUp(entry.target);
					cio.unobserve(entry.target);
				}
			});
		}, { threshold: 0.6 });
		counters.forEach(function (el) { cio.observe(el); });
	}

	/* ---------- Laufband ---------- */

	$$('ul.meit-marquee').forEach(function (list) {
		var wrap = doc.createElement('div');
		wrap.className = 'meit-marquee-wrap';
		list.parentNode.insertBefore(wrap, list);
		wrap.appendChild(list);
		Array.prototype.slice.call(list.children).forEach(function (li) {
			var clone = li.cloneNode(true);
			clone.setAttribute('aria-hidden', 'true');
			list.appendChild(clone);
		});
		list.classList.add('is-enhanced');
		list.style.setProperty('--marquee-duration', Math.max(20, list.children.length * 3) + 's');
	});

	/* ---------- Zoom-Statement vorbereiten ---------- */

	$$('.meit-zoom-statement').forEach(function (block) {
		var stage = doc.createElement('div');
		stage.className = 'zoom-stage';
		Array.prototype.slice.call(block.childNodes).forEach(function (node) {
			if (node.nodeType === 1 && node.classList.contains('meit-shape')) { return; }
			stage.appendChild(node);
		});
		block.appendChild(stage);
		block.classList.add('is-enhanced');
	});

	/* ---------- Scroll-gesteuerte Effekte (ein rAF für alles) ---------- */

	var heroes = $$('[data-hero]');
	var zoomBgs = $$('[data-zoom-scroll]');
	var statements = $$('.meit-zoom-statement.is-enhanced');
	var zoomImages = $$('.meit-zoom-image, .wp-block-image.is-style-zoom, .meit-scroll-zoom, .meit-parallax');
	var timelines = $$('.meit-timeline');
	var ticking = false;

	function clamp01(v) { return v < 0 ? 0 : (v > 1 ? 1 : v); }

	function onFrame() {
		ticking = false;
		var y = window.scrollY;
		var vh = window.innerHeight;
		updateHeader(y);

		zoomBgs.forEach(function (bg) {
			var hero = bg.closest('[data-hero]');
			var h = hero ? hero.offsetHeight : vh;
			bg.style.setProperty('--p', clamp01(y / h).toFixed(4));
		});

		statements.forEach(function (el) {
			var r = el.getBoundingClientRect();
			var p = clamp01(-r.top / (r.height - vh));
			el.style.setProperty('--p', p.toFixed(4));
		});

		zoomImages.forEach(function (el) {
			var r = el.getBoundingClientRect();
			el.style.setProperty('--p', clamp01((vh - r.top) / (vh + r.height)).toFixed(4));
		});

		timelines.forEach(function (el) {
			var r = el.getBoundingClientRect();
			el.style.setProperty('--tl-progress', clamp01((vh * 0.75 - r.top) / r.height).toFixed(4));
		});
	}

	function requestFrame() {
		if (!ticking) {
			ticking = true;
			requestAnimationFrame(onFrame);
		}
	}

	window.addEventListener('scroll', requestFrame, { passive: true });
	window.addEventListener('resize', requestFrame, { passive: true });
	onFrame();

	/* ---------- Hero: 3D-Neigung, Pause außerhalb des Bildschirms ---------- */

	heroes.forEach(function (hero) {
		var tilts = $$('[data-tilt]', hero);
		if (finePointer && tilts.length) {
			var frame = 0;
			hero.addEventListener('pointermove', function (e) {
				if (frame) { return; }
				frame = requestAnimationFrame(function () {
					frame = 0;
					var r = hero.getBoundingClientRect();
					var x = (e.clientX - r.left) / r.width - 0.5;
					var yy = (e.clientY - r.top) / r.height - 0.5;
					tilts.forEach(function (t) {
						t.style.setProperty('--ry', (x * 14 - 4).toFixed(2) + 'deg');
						t.style.setProperty('--rx', (-yy * 10 + 2).toFixed(2) + 'deg');
					});
				});
			});
			hero.addEventListener('pointerleave', function () {
				tilts.forEach(function (t) {
					t.style.removeProperty('--ry');
					t.style.removeProperty('--rx');
				});
			});
		}

		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					hero.classList.toggle('is-offscreen', !entry.isIntersecting);
					$$('svg', hero).forEach(function (s) {
						if (!s.pauseAnimations) { return; }
						if (entry.isIntersecting) { s.unpauseAnimations(); } else { s.pauseAnimations(); }
					});
				});
			}).observe(hero);
		}
	});
})();
