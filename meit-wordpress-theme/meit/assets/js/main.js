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
	// Gleich am Anfang lesen: Nach den ersten Änderungen an der Seite müsste der Browser dafür
	// das Layout zwischenrechnen (gebraucht wird der Wert erst im Abschnitt „Kopfbereich“).
	var lastY = window.scrollY;
	var $ = function (sel, ctx) { return (ctx || doc).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };

	/* ---------- Ereignisse für Statistik und Google Ads ---------- */
	// Schreibt Kontakt-Ereignisse in window.dataLayer – aber nur, wenn es den schon gibt (Google Tag Manager,
	// Cookie-Banner mit Consent Mode). Ohne Tag-Manager passiert nichts. Abgeholt und gesendet wird erst, wenn
	// der Tag-Manager nach der Einwilligung läuft. Keine personenbezogenen Daten: nur Art und Ort des Kontakts.
	// Ereignisse: generate_lead (Anfrage, Rückruf), meit_kontakt_klick (Telefon, E-Mail, WhatsApp), meit_chat_start.
	window.meitTrack = function (name, params) {
		var dl = window.dataLayer;
		if (!dl || typeof dl.push !== 'function') { return; }
		var ev = { event: name };
		if (params) { Object.keys(params).forEach(function (k) { ev[k] = params[k]; }); }
		try { dl.push(ev); } catch (e) { /* nie die Seite stören */ }
	};
	doc.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!a) { return; }
		var href = a.getAttribute('href') || '';
		var kanal = /^tel:/i.test(href) ? 'telefon'
			: (/^mailto:/i.test(href) ? 'email'
				: (/^https?:\/\/(wa\.me|api\.whatsapp\.com|web\.whatsapp\.com)\//i.test(href) ? 'whatsapp' : ''));
		if (!kanal) { return; }
		var ort = a.closest('.site-header') ? 'kopfzeile'
			: (a.closest('[data-quick-contact]') ? 'kontakt-button'
				: (a.closest('.site-footer') ? 'fusszeile' : 'inhalt'));
		window.meitTrack('meit_kontakt_klick', { meit_kanal: kanal, meit_ort: ort });
	}, true);

	// Weiches Scrollen zu Ankern erst, wenn die Seite geladen und die Scroll-Position wiederhergestellt ist
	// (main.css: html.meit-loaded). Davor springt der Browser sofort an die richtige Stelle.
	(function () {
		var on = function () { window.setTimeout(function () { root.classList.add('meit-loaded'); }, 300); };
		if (doc.readyState === 'complete') { on(); } else { window.addEventListener('load', on); }
	}());

	/* ---------- Vergleichstabellen: am Handy als Karten ---------- */
	// Jede Zelle bekommt ihren Spaltenkopf als Beschriftung (content.css: .meit-compare, Handy-Ansicht).
	// Nur im Browser – der gespeicherte Block bleibt unverändert und im Editor gültig.
	$$('.meit-compare table').forEach(function (t) {
		var heads = $$('thead th', t).map(function (th) { return th.textContent.trim(); });
		var shortCells = true;
		$$('tbody tr', t).forEach(function (tr) {
			Array.prototype.forEach.call(tr.children, function (td, i) {
				if (heads[i]) { td.setAttribute('data-label', heads[i]); }
				if (i > 0 && td.textContent.trim().length > 12) { shortCells = false; }
			});
		});
		// Häkchen-Tabellen (✓/–, kurze Werte): am Handy Beschriftung und Wert nebeneinander statt untereinander.
		if (shortCells && t.parentNode) { t.parentNode.classList.add('meit-compare--matrix'); }
	});

	/* ---------- Wischbare Leisten: weicher Rand zeigt, dass es weitergeht ---------- */
	// Reiter (IT-Notfall), Themenfilter (Warnungen), A–Z-Leiste (Lexikon): Der Rand blendet nur dort aus,
	// wo noch etwas verborgen ist (main.css: .meit-scrollhint).
	(function () {
		var bars = [];
		var update = function (el) {
			var max = el.scrollWidth - el.clientWidth;
			el.classList.toggle('has-more-left', max > 4 && el.scrollLeft > 4);
			el.classList.toggle('has-more-right', max > 4 && el.scrollLeft < max - 4);
		};
		var init = function () {
			$$('.meit-tabs__list, .meit-cw__filter, .meit-lex__az').forEach(function (el) {
				if (bars.indexOf(el) !== -1) { return; }
				bars.push(el);
				el.classList.add('meit-scrollhint');
				el.addEventListener('scroll', function () { update(el); }, { passive: true });
				update(el);
			});
		};
		init();
		window.addEventListener('load', init);
		window.addEventListener('resize', function () { bars.forEach(update); }, { passive: true });
	}());

	/* ---------- Später nachladen: Suche, Chat, Erklär-Kästchen ---------- */
	// Diese Skripte braucht das erste Bild nicht (siehe meit_script_late() in inc/setup.php).
	// Sie laden nach dem Seitenaufbau in einer Ruhephase – oder sofort, wenn jemand die Seite bedient.
	// Ein Klick auf Chat oder Suche bzw. Strg+K vor dem Laden wird danach nachgeholt.
	(function () {
		var late = $$('script[data-meit-late]');
		if (!late.length) { return; }
		var state = 0; // 0 = wartet, 1 = lädt, 2 = fertig
		var replay = null;
		var TRIGGER = '[data-chat-open], [data-callback-open], [data-search-open], a[href$="#ki-assistent"], a[href$="#rueckruf"]';
		var start = function () {
			if (state) { return; }
			state = 1;
			var left = late.length;
			late.forEach(function (ph) {
				var s = doc.createElement('script');
				s.src = ph.getAttribute('data-meit-late');
				s.async = false; // parallel laden, in Reihenfolge ausführen
				s.onload = s.onerror = function () {
					left -= 1;
					if (left) { return; }
					state = 2;
					if (replay) { var r = replay; replay = null; r(); }
				};
				// In den <head>: Ein neues Element im <body> ließe den Browser die Stile der ganzen Seite
				// neu berechnen (Regeln der Form body:has(…)), mitten im Lesen.
				doc.head.appendChild(s);
			});
		};
		doc.addEventListener('click', function (e) {
			if (state === 2) { return; }
			var t = e.target.closest && e.target.closest(TRIGGER);
			if (!t) { return; }
			e.preventDefault();
			e.stopPropagation();
			replay = function () { t.click(); };
			start();
		}, true);
		doc.addEventListener('keydown', function (e) {
			if (state === 2) { return; }
			if ((e.key === 'k' || e.key === 'K') && (e.ctrlKey || e.metaKey)) {
				e.preventDefault();
				replay = function () { var b = $('[data-search-open]'); if (b) { b.click(); } };
			}
			start();
		}, true);
		['pointerdown', 'touchstart', 'focusin', 'scroll'].forEach(function (ev) {
			window.addEventListener(ev, start, { once: true, passive: true, capture: true });
		});
		var idle = function () {
			if ('requestIdleCallback' in window) { window.requestIdleCallback(start, { timeout: 2500 }); } else { window.setTimeout(start, 800); }
		};
		if (doc.readyState === 'complete') { idle(); } else { window.addEventListener('load', idle); }
	}());

	/* ---------- Seitenwechsel: alte Seite für die Überblendung vorbereiten ---------- */
	// Gegenstück im <head> (inc/setup.php, „pagereveal“): Dort öffnet sich die neue Seite vom Klickpunkt aus.
	doc.addEventListener('click', function (e) {
		if (!FX || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !e.detail) { return; }
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || a.target === '_blank' || a.hasAttribute('download') || a.origin !== window.location.origin) { return; }
		try {
			sessionStorage.setItem('meitVt', JSON.stringify({
				x: Math.round(e.clientX / window.innerWidth * 100),
				y: Math.round(e.clientY / window.innerHeight * 100),
				t: Date.now()
			}));
		} catch (x) {}
	});
	window.addEventListener('pageswap', function (e) {
		if (!e.viewTransition) { return; }
		if (!root.classList.contains('fx')) { e.viewTransition.skipTransition(); return; }
		var hd = $('[data-header]');
		if (hd) { hd.style.viewTransitionName = 'meit-header'; }
	});
	// Zurück aus dem Browser-Cache: Namen wieder entfernen (sonst bleibt der Kopf eine eigene Ebene).
	window.addEventListener('pageshow', function (e) {
		var hd = e.persisted && $('[data-header]');
		if (hd) { hd.style.viewTransitionName = ''; }
	});

	/* ---------- Kopfbereich: Hintergrund, Ein-/Ausblenden, Fortschritt ---------- */

	var header = $('[data-header]');
	var progressBar = $('[data-scroll-progress]');

	// max: Scroll-Weg der Seite. Wer ihn schon gemessen hat, gibt ihn mit (siehe onFrame).
	function updateHeader(y, max) {
		if (!header) { return; }
		// Erst messen, dann schreiben – sonst rechnet der Browser nach dem Klassenwechsel sofort neu.
		if (progressBar && max === undefined) { max = root.scrollHeight - window.innerHeight; }
		header.classList.toggle('is-scrolled', y > 12);
		var goingDown = y > lastY;
		if (Math.abs(y - lastY) > 6) {
			header.classList.toggle('is-hidden', goingDown && y > 420);
			lastY = y;
		}
		if (progressBar) {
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
		if (window.matchMedia('(min-width: 68.75em)').matches && nav && nav.classList.contains('is-open')) { setNav(false); }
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
		/* Beim Tippen in ein Feld (Handy-Tastatur offen) tritt der Knopf zur Seite, statt Feld oder Absenden-Knopf zu verdecken. */
		var typing = 'input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="button"]):not([type="submit"]), textarea, select';
		doc.addEventListener('focusin', function (e) {
			if (e.target.matches && e.target.matches(typing) && !qc.contains(e.target)) { qc.classList.add('is-typing'); }
		});
		doc.addEventListener('focusout', function () { qc.classList.remove('is-typing'); });
		/* Solange die Knöpfe im Seitenkopf zu sehen sind, braucht es den schwebenden nicht (main.css: am Handy ausgeblendet). */
		var heroBtns = $('.hero .hero-actions');
		if (heroBtns && 'IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				qc.classList.toggle('is-hero', entries[entries.length - 1].isIntersecting);
			}).observe(heroBtns);
		}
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
		// Mit Cookie-Banner (Real Cookie Banner): Erlaubnis für den Dienst dort gilt – auch wenn sie erst später kommt.
		var cmp = box.getAttribute('data-cmp-service');
		if (cmp) {
			var loaded = false;
			var once = function () { if (!loaded && !box.classList.contains('is-loaded')) { loaded = true; load(); } };
			var ask = function () {
				var api = window.consentApi;
				if (!api || typeof api.consent !== 'function') { return false; }
				try {
					var sync = typeof api.consentSync === 'function' ? api.consentSync(cmp) : null;
					if (sync && sync.cookieOptIn) { once(); return true; }
					var p = api.consent(cmp);
					if (p && typeof p.then === 'function') { p.then(once, function () { /* keine Erlaubnis */ }); }
				} catch (e) { /* Banner-API anders als erwartet: 2-Klick bleibt */ }
				return true;
			};
			if (!ask()) { window.addEventListener('load', ask, { once: true }); }
		} else {
			var stored = false;
			try { stored = window.localStorage.getItem(MAP_KEY) === '1'; } catch (e) { stored = false; }
			if (stored) { load(); return; }
		}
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
			// Gewählten Reiter in der wischbaren Zeile sichtbar machen (ohne die Seite zu scrollen).
			var b = buttons[index];
			if (list.scrollWidth > list.clientWidth) {
				list.scrollTo({ left: Math.max(0, b.offsetLeft - 16), behavior: 'smooth' });
			}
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

	/* ---------- Abhakliste: Punkte anklicken, Fortschritt bleibt im Tab erhalten ---------- */

	$$('ul.is-style-todo').forEach(function (list, n) {
		var items = Array.prototype.slice.call(list.children).filter(function (li) { return li.tagName === 'LI'; });
		if (!items.length) { return; }
		var key = 'meitTodo:' + location.pathname + ':' + n;
		var saved = [];
		try { saved = JSON.parse(sessionStorage.getItem(key)) || []; } catch (e) { saved = []; }
		list.classList.add('meit-todo');
		var bar = doc.createElement('div');
		bar.className = 'meit-todo-bar';
		bar.innerHTML = '<span class="meit-todo-bar__track" aria-hidden="true"><span class="meit-todo-bar__fill"></span></span><span class="meit-todo-bar__text" role="status" aria-live="polite"></span><button type="button" class="meit-todo-bar__reset" hidden>Zurücksetzen</button>';
		list.parentNode.insertBefore(bar, list);
		var fill = $('.meit-todo-bar__fill', bar);
		var text = $('.meit-todo-bar__text', bar);
		var reset = $('.meit-todo-bar__reset', bar);
		var boxes = [];
		var isOn = function (i) { return boxes[i].getAttribute('aria-checked') === 'true'; };
		var update = function () {
			var done = items.filter(function (li, i) { return isOn(i); }).length;
			fill.style.width = (done / items.length * 100) + '%';
			text.textContent = done === items.length ? 'Alles erledigt. Gut gemacht.' : done + ' von ' + items.length + ' erledigt';
			bar.classList.toggle('is-done', done === items.length);
			reset.hidden = !done;
			try { sessionStorage.setItem(key, JSON.stringify(items.map(function (li, i) { return isOn(i); }))); } catch (e) { /* privat */ }
		};
		var set = function (i, on) {
			boxes[i].setAttribute('aria-checked', on ? 'true' : 'false');
			items[i].classList.toggle('is-checked', on);
		};
		// Jeder Punkt bekommt einen echten Schalter (Button mit Rolle „checkbox“), der die ganze
		// Zeile abdeckt – Links im Text bleiben darüber klickbar.
		items.forEach(function (li, i) {
			var label = doc.createElement('span');
			label.className = 'meit-todo__text';
			label.id = 'todo-' + n + '-' + i;
			while (li.firstChild) { label.appendChild(li.firstChild); }
			var box = doc.createElement('button');
			box.type = 'button';
			box.className = 'meit-todo__box';
			box.setAttribute('role', 'checkbox');
			box.setAttribute('aria-labelledby', label.id);
			li.appendChild(box);
			li.appendChild(label);
			boxes.push(box);
			set(i, !!saved[i]);
			box.addEventListener('click', function () {
				set(i, !isOn(i));
				update();
			});
		});
		reset.addEventListener('click', function () {
			items.forEach(function (li, i) { set(i, false); });
			update();
		});
		update();
	});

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
		var weeks = $$('[data-meit-week]');
		var bis = $$('[data-meit-bis]');
		if (!cfg || !cfg.days || (!slots.length && !dots.length && !weeks.length && !bis.length) || !window.Intl) { return; }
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
			var hit = (cfg.closed || []).filter(function (r) { return s >= r[0] && s <= r[1]; })[0];
			return hit ? (hit[2] || 'Betriebsurlaub') : '';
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
			var reason = holidayName(now.date) ? 'Heute Feiertag' : closedDay(now.date);
			// Nur „Betriebsurlaub“ steht im Klartext da; eigene Bezeichnungen wären für den kleinen Platz oft zu lang.
			if (reason && reason !== 'Heute Feiertag') { reason = /urlaub/i.test(reason) ? 'Heute Betriebsurlaub' : 'Heute geschlossen'; }
			for (var k = 0; k < 90; k++) {
				var d = new Date(now.date.getTime() + k * 86400000);
				var hours = cfg.days[d.getUTCDay()];
				if (!hours || holidayName(d) || closedDay(d)) { continue; }
				var o = toMin(hours[0]), c = toMin(hours[1]);
				if (k === 0 && now.min >= o && now.min < c) {
					return { open: true, text: 'Jetzt erreichbar\u00a0· bis\u00a0' + hours[1] + '\u00a0Uhr' };
				}
				if (k === 0 && now.min < o) {
					return { open: false, text: 'Öffnet heute um\u00a0' + hours[0] + '\u00a0Uhr' };
				}
				if (k === 0) { continue; }
				// Geschützte Leerzeichen: „ab 07:30 Uhr“ bricht nicht mitten in der Angabe um.
				var when = k === 1 ? 'morgen ab\u00a0' : (k < 7 ? WD[d.getUTCDay()] + ' ab\u00a0' : WDL[d.getUTCDay()] + ', ' + d.getUTCDate() + '.' + (d.getUTCMonth() + 1) + '. ab\u00a0');
				return { open: false, text: (reason || 'Geschlossen') + '\u00a0· wieder ' + when + hours[0] + '\u00a0Uhr' };
			}
			return null;
		};
		var markWeek = function () {
			var now = vienna(), wd = now.date.getUTCDay();
			weeks.forEach(function (w) {
				var start = +w.getAttribute('data-start') || 360, span = +w.getAttribute('data-span') || 780;
				var pos = (now.min - start) / span;
				w.classList.toggle('has-now', pos > 0 && pos < 1);
				w.style.setProperty('--now', (pos * 100).toFixed(2) + '%');
				$$('[data-wd]', w).forEach(function (d) { d.classList.toggle('is-today', +d.getAttribute('data-wd') === wd); });
			});
		};
		var render = function () {
			markWeek();
			// Vergangene Schließtage ausblenden, auch wenn die Seite aus einem Zwischenspeicher kommt.
			var heute = iso(vienna().date);
			bis.forEach(function (el) { el.hidden = el.getAttribute('data-meit-bis') < heute; });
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

	/* ---------- Wisch-Karten (Horizontal-Scroll) auf Handy und Tablet ---------- */

	// Die Einleitung bleibt oben stehen, die Karten liegen darunter in einer Wischleiste mit
	// Fortschrittsbalken und Pfeilen. Auf großen Bildschirmen mit Effekten übernimmt motion.js
	// (gepinnter Horizontal-Scroll) und ruft _meitUnrow/_meitRow beim Umschalten auf.
	$$('.is-style-hscroll').forEach(function (el) {
		var row = null;
		var ui = null;
		var prev;
		var next;
		// Neu messen, sobald sich die Leiste ändert (z. B. wenn motion.css verzögert geladen ist).
		var ro = 'ResizeObserver' in window ? new ResizeObserver(function () { update(); }) : null;
		var arrow = function (dir) {
			return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' +
				(dir < 0 ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7') +
				'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		};
		var update = function () {
			if (!row) { return; }
			// Erst alle Maße lesen, dann schreiben (sonst rechnet der Browser dazwischen jedes Mal neu).
			var sw = row.scrollWidth;
			var cw = row.clientWidth;
			var sl = row.scrollLeft;
			var max = sw - cw;
			var hw = sw ? Math.min(1, cw / sw) : 1;
			var p = max > 0 ? Math.min(1, Math.max(0, sl / max)) : 0;
			ui.hidden = max <= 4;
			el.style.setProperty('--hw', hw.toFixed(3));
			el.style.setProperty('--hx', (hw < 1 ? p * (1 - hw) / hw * 100 : 0).toFixed(1) + '%');
			prev.disabled = sl <= 4;
			next.disabled = sl >= max - 4;
		};
		var step = function (dir) {
			var card = row.firstElementChild;
			var gap = parseFloat(window.getComputedStyle(row).columnGap) || 0;
			var w = card ? card.getBoundingClientRect().width + gap : row.clientWidth * 0.8;
			row.scrollBy({ left: dir * w, behavior: FX ? 'smooth' : 'auto' });
		};
		var up = function () {
			if (row || el.classList.contains('is-pinned')) { return; }
			var intro = $(':scope > .meit-hs-intro', el);
			row = doc.createElement('div');
			row.className = 'meit-hs__row';
			Array.prototype.slice.call(el.children).forEach(function (c) {
				if (c !== intro && !c.matches('script, style')) { row.appendChild(c); }
			});
			ui = doc.createElement('div');
			ui.className = 'meit-hs__ui';
			ui.innerHTML = '<span class="meit-hs__bar" aria-hidden="true"><i></i></span>' +
				'<button type="button" class="meit-hs__btn" aria-label="Vorherige Karte">' + arrow(-1) + '</button>' +
				'<button type="button" class="meit-hs__btn" aria-label="Nächste Karte">' + arrow(1) + '</button>';
			prev = ui.children[1];
			next = ui.children[2];
			prev.addEventListener('click', function () { step(-1); });
			next.addEventListener('click', function () { step(1); });
			el.appendChild(row);
			el.appendChild(ui);
			el.classList.add('has-row');
			row.addEventListener('scroll', update, { passive: true });
			if (ro) { ro.observe(row); }
			update();
		};
		var down = function () {
			if (!row) { return; }
			if (ro) { ro.disconnect(); }
			while (row.firstChild) { el.insertBefore(row.firstChild, row); }
			row.remove();
			ui.remove();
			row = null;
			ui = null;
			el.classList.remove('has-row');
		};
		var want = function () { return !FX || !window.matchMedia('(min-width: 62.5em)').matches; };
		el._meitRow = function () { if (want()) { up(); } };
		el._meitUnrow = down;
		el._meitRow();
		window.addEventListener('load', update);
		window.addEventListener('resize', function () {
			if (want()) { up(); update(); } else { down(); }
		});
	});

	/* ---------- Drucken: Aufklapper öffnen, alle Bilder laden ---------- */

	(function () {
		var opened = [];
		window.addEventListener('beforeprint', function () {
			opened = $$('details:not([open])');
			opened.forEach(function (d) { d.open = true; });
			$$('img[loading="lazy"]').forEach(function (img) { img.loading = 'eager'; });
			// Nur Links auf fremde Seiten (Quellen, Behörden) zeigen auf Papier ihre Adresse –
			// egal, unter welcher Domain die Website gerade läuft (auch auf Staging).
			$$('.entry-content a[href^="http"]').forEach(function (a) {
				if (a.hostname && a.hostname !== location.hostname) { a.classList.add('meit-print-ext'); }
			});
		});
		window.addEventListener('afterprint', function () {
			opened.forEach(function (d) { d.open = false; });
			opened = [];
		});
		// Druck-Knopf (Rechtstexte): öffnet den Druckdialog – dort lässt sich auch „Als PDF speichern“ wählen.
		$$('[data-print]').forEach(function (btn) {
			btn.addEventListener('click', function () { window.print(); });
		});
	}());

	/* ---------- Ratgeber-Artikel: Lesefortschritt und mitlaufendes Inhaltsverzeichnis ---------- */

	(function () {
		var article = $('[data-article]');
		if (!article) { return; }
		var body = $('.article__body', article);
		var bar = $('[data-article-progress]', article);
		var toc = $('[data-toc]', article);
		var wide = window.matchMedia('(min-width: 68.75em)');
		var links = toc ? $$('a[href^="#"]', toc) : [];
		var idOf = function (a) { return decodeURIComponent(a.getAttribute('href').slice(1)); };
		var heads = links.map(function (a) { return doc.getElementById(idOf(a)); });
		var active = -1;
		var ticking = false;

		// Langes Inhaltsverzeichnis: Der Kasten scrollt in sich. Damit der aktive Eintrag nicht unter
		// dem Rand verschwindet, wandert der Kasten mit – nur er, nicht die Seite.
		var keepInView = function (a) {
			if (!toc || !wide.matches || toc.scrollHeight <= toc.clientHeight + 1) { return; }
			var box = toc.getBoundingClientRect();
			var r = a.getBoundingClientRect();
			var pad = Math.min(48, box.height / 4);
			if (r.top < box.top + pad) {
				toc.scrollTop += r.top - box.top - pad;
			} else if (r.bottom > box.bottom - pad) {
				toc.scrollTop += r.bottom - box.bottom + pad;
			}
		};

		// Geht das Verzeichnis oben oder unten weiter? Dann läuft es dort weich aus (CSS-Maske).
		var markCut = function () {
			if (!toc) { return; }
			var over = wide.matches && toc.scrollHeight > toc.clientHeight + 1;
			toc.classList.toggle('is-cut-top', over && toc.scrollTop > 2);
			toc.classList.toggle('is-cut-bottom', over && toc.scrollTop + toc.clientHeight < toc.scrollHeight - 2);
		};

		var update = function () {
			ticking = false;
			var vh = window.innerHeight;
			if (bar && body) {
				var r = body.getBoundingClientRect();
				var total = r.height - vh * 0.5;
				var p = total > 0 ? Math.min(1, Math.max(0, (vh * 0.25 - r.top) / total)) : 0;
				bar.style.transform = 'scaleX(' + p.toFixed(4) + ')';
			}
			// Aktiver Abschnitt = letzte Überschrift oberhalb von 30 % der Fensterhöhe.
			var now = links.length ? 0 : -1;
			heads.forEach(function (h, i) { if (h && h.getBoundingClientRect().top < vh * 0.3) { now = i; } });
			if (now !== active) {
				active = now;
				links.forEach(function (a, i) {
					a.classList.toggle('is-active', i === now);
					if (i === now) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
				});
				if (now > -1) { keepInView(links[now]); }
			}
			markCut();
		};
		var request = function () {
			if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
		};
		window.addEventListener('scroll', request, { passive: true });
		window.addEventListener('resize', request);
		update();

		if (!toc) { return; }
		// Am Computer steht das Inhaltsverzeichnis offen daneben, am Handy ist es eingeklappt.
		var sync = function () { toc.open = wide.matches; markCut(); };
		sync();
		if (wide.addEventListener) { wide.addEventListener('change', sync); }
		toc.addEventListener('scroll', markCut, { passive: true });
		// Die Seitenleiste wird höher, wenn die Kopfleiste ausblendet: danach neu messen.
		var aside = toc.parentNode;
		if (aside) { aside.addEventListener('transitionend', markCut); }
		$('summary', toc).addEventListener('click', function (e) {
			if (wide.matches) { e.preventDefault(); }
		});
		links.forEach(function (a) {
			a.addEventListener('click', function () {
				if (!wide.matches) { toc.open = false; }
			});
		});
	}());

	/* ---------- Hell/Dunkel (Sonne/Mond im Kopf, Schalter im Fußbereich) ---------- */

	(function () {
		var toggles = $$('[data-scheme-toggle]');
		var sw = $('[data-scheme-switch]');
		if (!toggles.length && !sw) { return; }
		var body = document.body;
		var html = document.documentElement;
		var first = toggles[0];
		var mode = first ? first.getAttribute('data-scheme-mode') : 'switch';
		var hours = first ? (first.getAttribute('data-scheme-hours') || '').split(',').map(Number) : [];
		var menu = $('[data-scheme-menu]');
		var tip = $('[data-scheme-tip]');
		var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
		var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		function isDark() { return html.getAttribute('data-scheme') === 'dark'; }

		function stored() {
			var s = null;
			try { s = localStorage.getItem('meitScheme'); } catch (e) { /* egal */ }
			return s === 'dark' || s === 'light' ? s : null;
		}

		// Ohne eigene Wahl: nach Uhrzeit (Uhr des Besuchers, wie im <head>) oder nach dem Gerät.
		function autoDark() {
			if (mode === 'time') {
				var u = new Date().getHours();
				return hours[0] > hours[1] ? u >= hours[0] || u < hours[1] : u >= hours[0] && u < hours[1];
			}
			return !!(mq && mq.matches);
		}

		function sync() {
			var dark = isDark();
			toggles.forEach(function (b) {
				b.hidden = false;
				b.classList.toggle('is-dark', dark);
				if (menu) {
					// Mit Auswahl: Der Knopf öffnet sie, statt gleich umzuschalten.
					b.removeAttribute('aria-pressed');
					b.setAttribute('aria-haspopup', 'true');
					b.setAttribute('aria-controls', 'scheme-menu');
					b.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
					b.setAttribute('aria-label', 'Helle oder dunkle Ansicht wählen');
					b.setAttribute('title', 'Hell oder dunkel');
				} else {
					b.setAttribute('aria-pressed', dark ? 'true' : 'false');
					b.setAttribute('aria-label', 'Dunkle Ansicht');
					b.setAttribute('title', dark ? 'Zur hellen Ansicht wechseln' : 'Zur dunklen Ansicht wechseln');
				}
			});
			if (menu) {
				$$('[data-scheme-set]', menu).forEach(function (b) {
					b.setAttribute('aria-pressed', b.getAttribute('data-scheme-set') === (stored() || 'auto') ? 'true' : 'false');
				});
			}
			if (sw) {
				sw.hidden = false;
				sw.setAttribute('aria-checked', dark ? 'true' : 'false');
			}
			var meta = $('meta[name="theme-color"]');
			if (meta) { meta.setAttribute('content', dark ? '#0a1220' : '#ffffff'); }
		}

		function apply(dark) {
			body.classList.toggle('meit-light', !dark);
			html.setAttribute('data-scheme', dark ? 'dark' : 'light');
			sync();
			document.dispatchEvent(new CustomEvent('meit:scheme', { detail: { dark: dark } }));
		}

		// wahl: 'dark', 'light' oder 'auto' (eigene Wahl vergessen)
		function choose(wahl, from) {
			try {
				if (wahl === 'auto') { localStorage.removeItem('meitScheme'); } else { localStorage.setItem('meitScheme', wahl); }
			} catch (e) { /* gilt dann nur für diesen Aufruf */ }
			var dark = wahl === 'auto' ? autoDark() : wahl === 'dark';
			if (dark === isDark()) { apply(dark); return; }
			if (!FX || reduced || !document.startViewTransition) { apply(dark); return; }
			// Die neue Ansicht öffnet sich kreisförmig vom Schalter aus (wie beim Seitenwechsel).
			if (from) {
				var r = from.getBoundingClientRect();
				html.style.setProperty('--vt-x', ((r.left + r.width / 2) / window.innerWidth * 100).toFixed(1) + '%');
				html.style.setProperty('--vt-y', ((r.top + r.height / 2) / window.innerHeight * 100).toFixed(1) + '%');
			}
			html.classList.add('vt-scheme');
			var t = document.startViewTransition(function () { apply(dark); });
			// then(fertig, fertig) statt finally: Ein abgebrochener Übergang (etwa beim Drehen des Handys)
			// hinterlässt so keinen unbehandelten Fehler in der Konsole.
			var fertig = function () {
				html.classList.remove('vt-scheme');
				html.style.removeProperty('--vt-x');
				html.style.removeProperty('--vt-y');
			};
			t.finished.then(fertig, fertig);
		}

		// Auswahl bzw. Hinweis unter dem Knopf ausrichten
		function place(el) {
			var bar = el.offsetParent.getBoundingClientRect();
			var r = first.getBoundingClientRect();
			var mid = r.left + r.width / 2 - bar.left;
			var left = Math.max(8, Math.min(mid - el.offsetWidth / 2, bar.width - el.offsetWidth - 8));
			el.style.left = left.toFixed(0) + 'px';
			el.style.top = (r.bottom - bar.top + 10).toFixed(0) + 'px';
			el.style.setProperty('--pfeil', (mid - left).toFixed(0) + 'px');
		}
		function hideTip() {
			if (tip) { tip.hidden = true; }
		}
		function toggleMenu(open, focus) {
			hideTip();
			menu.hidden = !open;
			first.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				place(menu);
				$('[aria-pressed="true"]', menu).focus({ preventScroll: true });
			} else if (focus) {
				first.focus({ preventScroll: true });
			}
		}

		if (menu && first) {
			first.addEventListener('click', function () { toggleMenu(menu.hidden); });
			menu.addEventListener('click', function (e) {
				var b = e.target.closest('[data-scheme-set]');
				if (!b) { return; }
				toggleMenu(false, true);
				choose(b.getAttribute('data-scheme-set'), first);
			});
			document.addEventListener('click', function (e) {
				if (!menu.hidden && !menu.contains(e.target) && !first.contains(e.target)) { toggleMenu(false); }
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && !menu.hidden) { toggleMenu(false, true); }
			});
			menu.addEventListener('focusout', function (e) {
				if (e.relatedTarget && !menu.contains(e.relatedTarget) && e.relatedTarget !== first) { toggleMenu(false); }
			});
			window.addEventListener('resize', function () {
				hideTip();
				if (!menu.hidden) { toggleMenu(false); }
			});
		} else {
			toggles.forEach(function (b) {
				b.addEventListener('click', function () { choose(isDark() ? 'light' : 'dark', b); });
			});
		}
		if (sw) {
			sw.addEventListener('click', function () { choose(isDark() ? 'light' : 'dark', sw); });
		}

		// Automatik: folgt Uhrzeit oder Gerät, solange der Besucher nichts selbst gewählt hat.
		var follow = function () {
			var s = stored();
			var dark = s ? s === 'dark' : autoDark();
			if ((s || mode !== 'switch') && dark !== isDark()) { apply(dark); }
		};
		if (mode === 'auto' && mq) {
			if (mq.addEventListener) { mq.addEventListener('change', follow); } else if (mq.addListener) { mq.addListener(follow); }
		}
		if (mode === 'time') {
			window.setInterval(follow, 60000);
			document.addEventListener('visibilitychange', function () { if (!document.hidden) { follow(); } });
		}
		// Zurück aus dem Browser-Cache: Inzwischen kann auf einer anderen Seite umgeschaltet worden sein.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { follow(); sync(); }
		});

		// Einmaliger Hinweis unter dem Symbol, bis der Besucher ihn gesehen oder selbst gewählt hat.
		if (tip && first) {
			var seen = true;
			try { seen = !!localStorage.getItem('meitSchemeTip'); } catch (e) { /* ohne Speicher kein Hinweis */ }
			if (!seen && !stored()) {
				window.setTimeout(function () {
					if (document.hidden || !menu.hidden || document.querySelector('dialog[open]') || !first.offsetParent || document.querySelector('[data-nav-toggle][aria-expanded="true"]')) { return; }
					try { localStorage.setItem('meitSchemeTip', '1'); } catch (e) { return; }
					tip.hidden = false;
					place(tip);
					tip.addEventListener('click', hideTip);
					window.setTimeout(hideTip, 7000);
				}, 3500);
			}
		}
		sync();
	}());

	/* ---------- Schalter „Animationen“ im Fußbereich ---------- */

	(function () {
		var sw = $('[data-fx-toggle]');
		if (!sw) { return; }
		// Wer im System „Bewegung reduzieren“ eingestellt hat, bekommt ohnehin keine Animationen.
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
		sw.hidden = false;
		sw.setAttribute('aria-checked', FX ? 'true' : 'false');
		sw.addEventListener('click', function () {
			try {
				if (FX) { localStorage.setItem('meitFx', 'off'); } else { localStorage.removeItem('meitFx'); }
			} catch (e) { return; }
			sw.setAttribute('aria-checked', FX ? 'false' : 'true');
			// Neu laden, damit alle Effekte sauber ein- bzw. ausgeschaltet starten (Position bleibt erhalten).
			window.setTimeout(function () { window.location.reload(); }, 180);
		});
	}());

	/* ---------- Fußbereich am Handy: Linklisten zum Aufklappen ---------- */
	// footer.php liefert die Listen offen (<details open>) – ohne JavaScript und am großen Bildschirm bleibt
	// alles sichtbar. Am Handy klappen sie zu, damit Kontakt und Rechtliches nicht drei Bildschirme tiefer liegen.

	(function () {
		var folds = $$('.site-footer__fold');
		if (!folds.length || !window.matchMedia) { return; }
		var mq = window.matchMedia('(max-width: 35em)');
		var apply = function () {
			folds.forEach(function (d) {
				d.open = !mq.matches;
				// Am großen Bildschirm ist die Überschrift kein Bedienelement.
				var sum = $('summary', d);
				if (sum) { sum.tabIndex = mq.matches ? 0 : -1; }
			});
		};
		folds.forEach(function (d) {
			var sum = $('summary', d);
			if (sum) { sum.addEventListener('click', function (e) { if (!mq.matches) { e.preventDefault(); } }); }
		});
		apply();
		if (mq.addEventListener) { mq.addEventListener('change', apply); } else if (mq.addListener) { mq.addListener(apply); }
	}());

	/* ---------- Fotos im Inhalt: Rahmen und Vergrößern ---------- */
	// Jedes größere Bild bekommt einen Rahmen (darauf setzen die Bild-Effekte in motion.js auf)
	// und lässt sich per Klick, Tipp oder Tastatur groß ansehen. Ohne JavaScript bleibt es ein normales Bild.

	(function () {
		var figs = $$('.entry-content figure.wp-block-image').filter(function (fig) {
			if (fig.classList.contains('meit-tip__photo') || fig.closest('.meit-card, .meit-logos, .meit-person, .meit-spot, .meit-tip, .is-style-hscroll, .is-style-stack')) { return false; }
			var img = $('img', fig);
			return !!img && (parseInt(img.getAttribute('width'), 10) || 0) >= 400;
		});
		if (!figs.length) { return; }

		var box = null;
		var boxImg = null;
		var boxCap = null;
		var boxClose = null;
		var from = null;
		var lastFocus = null;

		// Größte Fassung aus srcset (das Bild im Text ist oft nur eine verkleinerte).
		function largest(img) {
			var best = { url: img.currentSrc || img.src, w: parseInt(img.getAttribute('width'), 10) || 0 };
			(img.getAttribute('srcset') || '').split(',').forEach(function (c) {
				var m = c.trim().match(/^(\S+)\s+(\d+)w$/);
				if (m && +m[2] > best.w) { best = { url: m[1], w: +m[2] }; }
			});
			return best;
		}
		function fly(toThumb) {
			if (!FX || !from) { return; }
			var a = from.getBoundingClientRect();
			boxImg.style.transition = 'none';
			boxImg.style.transform = '';
			var b = boxImg.getBoundingClientRect();
			if (!b.width || !a.width) { return; }
			var t = 'translate(' + (a.left - b.left).toFixed(1) + 'px,' + (a.top - b.top).toFixed(1) + 'px) scale(' + (a.width / b.width).toFixed(4) + ')';
			if (toThumb) {
				boxImg.style.transition = '';
				boxImg.style.transform = t;
			} else {
				boxImg.style.transform = t;
				void boxImg.offsetWidth;
				boxImg.style.transition = '';
				boxImg.style.transform = '';
			}
		}
		function close() {
			if (!box || !box.classList.contains('is-on')) { return; }
			box.classList.remove('is-big');
			fly(true);
			box.classList.remove('is-open');
			root.classList.remove('meit-lightbox-open');
			if (window.meitLenis) { window.meitLenis.start(); }
			window.setTimeout(function () {
				box.classList.remove('is-on');
				boxImg.removeAttribute('src');
				boxImg.style.transform = '';
			}, FX ? 320 : 0);
			if (lastFocus && lastFocus.focus) { lastFocus.focus({ preventScroll: true }); }
		}
		function build() {
			box = doc.createElement('div');
			box.className = 'meit-lightbox';
			box.setAttribute('role', 'dialog');
			box.setAttribute('aria-modal', 'true');
			box.setAttribute('aria-label', 'Bild in groß');
			boxImg = doc.createElement('img');
			boxImg.className = 'meit-lightbox__img';
			boxCap = doc.createElement('p');
			boxCap.className = 'meit-lightbox__cap';
			boxClose = doc.createElement('button');
			boxClose.type = 'button';
			boxClose.className = 'meit-lightbox__close';
			boxClose.setAttribute('aria-label', 'Schließen');
			boxClose.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
			box.appendChild(boxImg);
			box.appendChild(boxCap);
			box.appendChild(boxClose);
			doc.body.appendChild(box);
			box.addEventListener('click', function (e) {
				// Am Handy: Tipp aufs Bild zeigt es in voller Größe zum Verschieben, noch ein Tipp schließt.
				if (e.target === boxImg && box._canBig && !box.classList.contains('is-big')) {
					box.classList.add('is-big');
					return;
				}
				close();
			});
			doc.addEventListener('keydown', function (e) {
				if (!box.classList.contains('is-on')) { return; }
				if (e.key === 'Escape') { close(); }
				if (e.key === 'Tab') { e.preventDefault(); boxClose.focus(); }
			});
		}
		function open(fig, img) {
			if (!box) { build(); }
			from = img;
			lastFocus = doc.activeElement;
			var big = largest(img);
			boxImg.alt = img.alt || '';
			boxImg.width = parseInt(img.getAttribute('width'), 10) || img.naturalWidth || 0;
			boxImg.height = parseInt(img.getAttribute('height'), 10) || img.naturalHeight || 0;
			boxImg.src = img.currentSrc || img.src;
			if (big.url !== boxImg.src) {
				var pre = new Image();
				pre.onload = function () { if (from === img && box.classList.contains('is-open')) { boxImg.src = big.url; } };
				pre.src = big.url;
			}
			var cap = $('figcaption', fig);
			boxCap.textContent = cap ? cap.textContent : '';
			boxCap.hidden = !cap;
			box.classList.add('is-on');
			var shown = boxImg.getBoundingClientRect().width || 1;
			box._canBig = big.w > shown * 1.3;
			box.style.setProperty('--big-w', Math.min(big.w, Math.round(window.innerWidth * 2.4)) + 'px');
			box.classList.toggle('can-big', box._canBig);
			fly(false);
			void box.offsetWidth;
			box.classList.add('is-open');
			root.classList.add('meit-lightbox-open');
			if (window.meitLenis) { window.meitLenis.stop(); }
			boxClose.focus({ preventScroll: true });
		}

		figs.forEach(function (fig) {
			var img = $('img', fig);
			var holder = img.parentNode === fig ? img : img.parentNode;
			if (holder.parentNode !== fig) { return; }
			var linked = holder.tagName === 'A';
			var stage = doc.createElement('span');
			stage.className = 'meit-shot__stage';
			var frame = doc.createElement('span');
			frame.className = 'meit-shot__frame';
			fig.insertBefore(stage, holder);
			stage.appendChild(frame);
			frame.appendChild(holder);
			fig.classList.add('meit-shot');
			if (linked) { return; } // Bild ist schon ein Link – der Link gewinnt
			var btn = doc.createElement('button');
			btn.type = 'button';
			btn.className = 'meit-shot__zoom';
			btn.setAttribute('aria-label', 'Bild vergrößern');
			btn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7"/></g></svg>';
			stage.appendChild(btn);
			fig.classList.add('is-zoomable');
			stage.addEventListener('click', function (e) {
				e.preventDefault();
				open(fig, img);
			});
		});
	}());

	if (!FX) {
		// Ohne Effekte: SVG-Animationen anhalten, Rest bleibt statisch.
		$$('svg').forEach(function (s) { if (s.pauseAnimations) { s.pauseAnimations(); } });
		window.addEventListener('scroll', function () { updateHeader(window.scrollY); }, { passive: true });
		updateHeader(window.scrollY);
		return;
	}

	/* ---------- Endlosschleifen außerhalb des Bildes anhalten ---------- */
	// Puls-Punkte, laufende Linien und Kachel-Vorschauen kosten Rechenzeit und Akku, auch wenn sie
	// niemand sieht. Liegt ein Abschnitt (oder eine Werkzeug-Kachel) nicht im Bild, bekommen seine
	// Endlosschleifen die Klasse is-loop-off (main.css: angehalten); kurz vor dem Bild laufen sie weiter.
	// Einmalige Animationen bleiben unberührt: Was sich nur einblendet, muss auch ungesehen fertig werden.
	if ('IntersectionObserver' in window && typeof doc.getAnimations === 'function') {
		var holdQueued = false;
		// Ein Durchgang für die ganze Seite, sobald der Browser Luft hat: Die Abfrage der Animationen
		// lässt ihn offene Stil-Änderungen sofort berechnen. Je Abschnitt einzeln und mitten im Laden
		// oder Scrollen wäre das selbst eine Bremse.
		var holdLoops = function () {
			holdQueued = false;
			doc.getAnimations().forEach(function (a) {
				var target = a.effect && a.effect.target;
				if (target && a.animationName && target.closest('.is-away') &&
					a.effect.getComputedTiming().iterations === Infinity) {
					target.classList.add('is-loop-off');
				}
			});
		};
		var queueHold = function () {
			if (holdQueued) { return; }
			holdQueued = true;
			if ('requestIdleCallback' in window) { window.requestIdleCallback(holdLoops, { timeout: 600 }); } else { window.setTimeout(holdLoops, 300); }
		};
		var awayIO = new IntersectionObserver(function (entries) {
			var away = false;
			entries.forEach(function (entry) {
				var host = entry.target;
				host.classList.toggle('is-away', !entry.isIntersecting);
				if (!entry.isIntersecting) {
					away = true;
					return;
				}
				// Wieder im Bild: sofort weiterlaufen lassen – außer in einer Kachel, die selbst noch außerhalb liegt.
				$$('.is-loop-off', host).concat(host).forEach(function (el) {
					if (!el.closest('.is-away')) { el.classList.remove('is-loop-off'); }
				});
			});
			if (away) { queueHold(); }
		}, { rootMargin: '120px 0px' });
		$$('.entry-content > *, .meit-tools__tile, .cta-band, .site-footer').forEach(function (el) {
			if (!el.matches('script, style, link')) { awayIO.observe(el); }
		});
		// Schleifen, die erst später starten (Vitrine wird sichtbar, Warnungen sind geladen …)
		doc.addEventListener('animationstart', function (e) {
			var t = e.target;
			if (t && t.nodeType === 1 && t.closest('.is-away')) { queueHold(); }
		}, true);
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
		// Sichtbar ab 8 % des Elements – oder sobald ein ordentliches Stück davon im Bild ist.
		// Sonst würden sehr lange Blöcke (z. B. das Lexikon am Handy) nie eingeblendet:
		// Ein Bildschirm zeigt dort nie 8 % des ganzen Blocks.
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting && (entry.intersectionRatio >= 0.08 || entry.intersectionRect.height >= window.innerHeight * 0.15)) {
					entry.target.classList.add('is-visible');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: [0, 0.01, 0.02, 0.04, 0.08] });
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
		// Erst alles messen, dann alles schreiben. Abwechselnd müsste der Browser nach jedem
		// Schreiben neu rechnen – bei jedem Bild, das beim Scrollen entsteht.
		var y = window.scrollY;
		var vh = window.innerHeight;
		var max = progressBar ? root.scrollHeight - vh : 0;
		var heroP = heroes.map(function (hero) { return clamp01(y / (hero.offsetHeight || vh)); });
		var bgP = zoomBgs.map(function (bg) {
			var hero = bg.closest('[data-hero]');
			return clamp01(y / (hero ? hero.offsetHeight : vh));
		});
		var statementP = statements.map(function (el) {
			var r = el.getBoundingClientRect();
			return clamp01(-r.top / (r.height - vh));
		});
		var imageP = zoomImages.map(function (el) {
			var r = el.getBoundingClientRect();
			return clamp01((vh - r.top) / (vh + r.height));
		});
		var timelineP = timelines.map(function (el) {
			var r = el.getBoundingClientRect();
			return clamp01((vh * 0.75 - r.top) / r.height);
		});

		updateHeader(y, max);

		// Seitenkopf: Fortschritt 0–1, solange er zu sehen ist (Tiefe beim Wegscrollen, Ring-Zoom).
		heroes.forEach(function (hero, i) {
			if (heroP[i] !== hero._hp) {
				hero._hp = heroP[i];
				hero.style.setProperty('--hp', heroP[i].toFixed(4));
			}
		});
		zoomBgs.forEach(function (bg, i) { bg.style.setProperty('--p', bgP[i].toFixed(4)); });
		statements.forEach(function (el, i) { el.style.setProperty('--p', statementP[i].toFixed(4)); });
		zoomImages.forEach(function (el, i) { el.style.setProperty('--p', imageP[i].toFixed(4)); });
		timelines.forEach(function (el, i) { el.style.setProperty('--tl-progress', timelineP[i].toFixed(4)); });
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
