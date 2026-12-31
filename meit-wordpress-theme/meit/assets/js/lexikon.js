/**
 * ME-IT IT-Lexikon
 * 1. Lexikon-Seite: Suchfeld filtert die Begriffe, A–Z-Leiste zeigt nur vorhandene Buchstaben.
 * 2. Andere Seiten: Fachbegriffe werden beim ersten Vorkommen unterstrichen; Klick, Tastatur
 *    oder Überfahren mit der Maus zeigt die Kurz-Erklärung in einem kleinen Kästchen.
 * Ohne JavaScript bleibt alles normal lesbar.
 */
(function () {
	'use strict';

	var cfg = window.meitLex || { terms: [], max: 6, i18n: {} };
	var t = cfg.i18n || {};

	function norm(s) {
		return String(s || '').toLowerCase()
			.replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
			.normalize('NFD').replace(/[̀-ͯ]/g, '')
			.replace(/\s+/g, ' ').trim();
	}

	/* ---------- 1. Lexikon-Seite ---------- */

	var lex = document.querySelector('[data-meit-lex]');
	if (lex) {
		var box = lex.querySelector('[data-lex-search]');
		var input = lex.querySelector('[data-lex-input]');
		var status = lex.querySelector('[data-lex-status]');
		var none = lex.querySelector('[data-lex-none]');
		var terms = Array.prototype.slice.call(lex.querySelectorAll('[data-lex-term]'));
		var groups = Array.prototype.slice.call(lex.querySelectorAll('[data-lex-group]'));
		var timer = 0;

		var apply = function () {
			var q = norm(input.value);
			var words = q ? q.split(' ') : [];
			var shown = 0;
			terms.forEach(function (el) {
				var k = el.getAttribute('data-k') || '';
				var m = el.getAttribute('data-m') || '';
				var ok = words.every(function (w) { return k.indexOf(w) > -1 || m.indexOf(w) > -1; });
				// Treffer im Begriff selbst zuerst: bei Suchwörtern nur im Text nachrangig, aber sichtbar.
				el.hidden = !ok;
				el.classList.toggle('is-title-hit', ok && words.length > 0 && words.every(function (w) { return k.indexOf(w) > -1; }));
				if (ok) { shown++; }
			});
			groups.forEach(function (g) {
				var any = g.querySelector('[data-lex-term]:not([hidden])');
				g.hidden = !any;
				var link = lex.querySelector('[data-lex-letter="' + g.id + '"]');
				if (link) { link.classList.toggle('is-off', !any); }
			});
			if (none) { none.hidden = shown > 0; }
			if (status) {
				status.textContent = !q ? '' : (shown === 0 ? (t.none || 'Kein Begriff gefunden') : (shown === 1 ? (t.one || '1 Begriff') : (t.count || '%d Begriffe').replace('%d', shown)));
			}
		};

		if (box && input) {
			box.hidden = false;
			input.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 90);
			});
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && input.value) {
					input.value = '';
					apply();
				}
			});
		}

		// Sprung zu einem Begriff (#begriff-…): Filter leeren, Begriff kurz hervorheben.
		var reveal = function () {
			var id = decodeURIComponent(location.hash.slice(1));
			if (!id || id.indexOf('begriff-') !== 0) { return; }
			var el = document.getElementById(id);
			if (!el) { return; }
			if (input && input.value) {
				input.value = '';
				apply();
			}
			el.classList.remove('is-flash');
			void el.offsetWidth;
			el.classList.add('is-flash');
		};
		window.addEventListener('hashchange', reveal);
		reveal();
	}

	/* ---------- 2. Erklärungen im Text ---------- */

	var list = cfg.terms || [];
	var root = document.querySelector('.site-main .entry-content');
	if (!list.length || !root || !window.NodeFilter) {
		return;
	}

	var SKIP = 'a, button, h1, h2, h3, h4, h5, h6, summary, details, label, legend, input, textarea, select, code, pre, kbd, script, style, svg, th, figcaption, nav, form, '
		+ '.eyebrow, [data-split], .is-style-statement-text, .meit-fill, [data-reveal="fill"], [data-reveal="words"], .meit-ticker, .is-style-ticker, '
		+ '.meit-lex, .meit-check-tool, .meit-ausfall, .meit-stat, .wp-block-buttons, .meit-term, .meit-term-pop, .screen-reader-text, [aria-hidden="true"], [hidden], '
		+ '.meit-answer__label, .meit-tabs__list, [data-meit-biglist], .sz__step, .meit-tools, .is-style-todo, .meit-sources, [data-no-terms]';

	var map = {};
	var aliases = [];
	list.forEach(function (term) {
		(term.a || []).forEach(function (a) {
			if (a && !map[a]) {
				map[a] = term;
				aliases.push(a);
			}
		});
	});
	aliases.sort(function (x, y) { return y.length - x.length; });
	var esc = function (s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); };
	var re;
	var word;
	try {
		re = new RegExp('(' + aliases.map(esc).join('|') + ')', 'gu');
		word = new RegExp('[\\p{L}\\p{N}]', 'u');
	} catch (err) {
		re = new RegExp('(' + aliases.map(esc).join('|') + ')', 'g');
		word = /[A-Za-z0-9ÄÖÜäöüß]/;
	}

	var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
		acceptNode: function (n) {
			if (!n.nodeValue || n.nodeValue.length < 2) { return NodeFilter.FILTER_REJECT; }
			var p = n.parentElement;
			if (!p || p.closest(SKIP)) { return NodeFilter.FILTER_REJECT; }
			// Karten, die als Ganzes ein Link sind: Der Begriff läge unter der Klickfläche und ließe sich nicht öffnen
			var card = p.closest('.is-style-card');
			if (card && card.querySelector('.card-link a')) { return NodeFilter.FILTER_REJECT; }
			return NodeFilter.FILTER_ACCEPT;
		}
	});
	var nodes = [];
	while (walker.nextNode()) { nodes.push(walker.currentNode); }

	var used = {};
	var count = 0;
	var max = cfg.max || 6;
	var buttons = [];

	function wrapFirst(node) {
		var text = node.nodeValue;
		var m;
		re.lastIndex = 0;
		while ((m = re.exec(text)) !== null) {
			var term = map[m[1]];
			if (!term || used[term.s]) { continue; }
			var before = m.index > 0 ? text.charAt(m.index - 1) : '';
			var after = text.charAt(m.index + m[1].length);
			if ((before && (word.test(before) || before === '-')) || (after && word.test(after))) { continue; }
			used[term.s] = true;
			count++;
			var hit = node.splitText(m.index);
			hit.splitText(m[1].length);
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'meit-term';
			b.setAttribute('aria-expanded', 'false');
			b.setAttribute('data-term', term.s);
			b.textContent = m[1];
			hit.parentNode.replaceChild(b, hit);
			buttons.push(b);
			// Satzzeichen direkt nach dem Begriff an ihn binden: Ein <button> lässt sonst
			// einen Zeilenumbruch vor dem Komma oder Punkt zu („Backup⏎, Microsoft 365“).
			var rest = b.nextSibling;
			var punct = rest && rest.nodeType === 3 ? /^[.,;:!?)\]»“”"'…]+/.exec(rest.nodeValue) : null;
			// Ebenso öffnende Klammern und Anführungszeichen davor („(⏎DSGVO)“).
			var open = /[(\[„‚«]+$/.exec(node.nodeValue);
			if (punct || open) {
				var keep = document.createElement('meit-nw');
				keep.className = 'meit-term-nw';
				b.parentNode.insertBefore(keep, b);
				if (open) { keep.appendChild(node.splitText(open.index)); }
				keep.appendChild(b);
				if (punct) {
					var tail = rest.splitText(punct[0].length);
					keep.appendChild(rest);
					return tail;
				}
				return rest && rest.nodeType === 3 ? rest : null;
			}
			// Im Rest des Textstücks weitersuchen.
			return b.nextSibling && b.nextSibling.nodeType === 3 ? b.nextSibling : null;
		}
		return null;
	}

	// Erst messen, dann einsetzen: Welche Textstücke einen Begriff enthalten und sichtbar sind, wird
	// in einem Zug abgefragt. Abwechselnd mit dem Einsetzen müsste der Browser nach jedem Begriff
	// das Layout der Seite neu berechnen.
	var usable = nodes.map(function (n) {
		re.lastIndex = 0;
		// Unsichtbare Bereiche (z. B. nur am Handy) überspringen.
		return re.test(n.nodeValue) && n.parentElement.getClientRects().length > 0;
	});

	for (var i = 0; i < nodes.length && count < max; i++) {
		if (!usable[i]) { continue; }
		var next = nodes[i];
		while (next && count < max) {
			next = wrapFirst(next);
		}
	}
	if (!buttons.length) {
		return;
	}

	var byslug = {};
	list.forEach(function (x) { byslug[x.s] = x; });

	/* Kästchen (ein gemeinsames, wird jeweils hinter den Begriff verschoben – Lesereihenfolge bleibt erhalten) */
	var hasPopover = typeof HTMLElement !== 'undefined' && Object.prototype.hasOwnProperty.call(HTMLElement.prototype, 'popover');
	var pop = document.createElement('span');
	pop.className = 'meit-term-pop';
	pop.id = 'meit-term-pop';
	pop.setAttribute('role', 'group');
	if (hasPopover) {
		pop.setAttribute('popover', 'manual');
	} else {
		pop.hidden = true;
	}
	pop.innerHTML = '<span class="meit-term-pop__kicker"></span><strong class="meit-term-pop__title"></strong><span class="meit-term-pop__text"></span><span class="meit-term-pop__links"></span>'
		+ '<button type="button" class="meit-term-pop__close"><span aria-hidden="true">×</span></button>';
	var elKicker = pop.querySelector('.meit-term-pop__kicker');
	var elTitle = pop.querySelector('.meit-term-pop__title');
	var elText = pop.querySelector('.meit-term-pop__text');
	var elLinks = pop.querySelector('.meit-term-pop__links');
	var elClose = pop.querySelector('.meit-term-pop__close');
	elKicker.textContent = t.kicker || 'IT-Lexikon';
	elClose.setAttribute('aria-label', t.close || 'Schließen');

	var current = null;
	var pinned = false;
	var openTimer = 0;
	var closeTimer = 0;
	var raf = 0;

	function link(href, label, cls) {
		var a = document.createElement('a');
		a.href = href;
		a.className = cls;
		a.textContent = label;
		return a;
	}

	function place() {
		raf = 0;
		if (!current) { return; }
		var r = current.getBoundingClientRect();
		var vw = document.documentElement.clientWidth;
		var vh = window.innerHeight;
		if (r.bottom < 0 || r.top > vh) {
			close(false);
			return;
		}
		var w = pop.offsetWidth;
		var h = pop.offsetHeight;
		var left = Math.max(12, Math.min(r.left + r.width / 2 - w / 2, vw - w - 12));
		var below = r.bottom + 12;
		var top = below + h > vh - 12 && r.top - h - 12 > 12 ? r.top - h - 12 : below;
		pop.classList.toggle('is-above', top < r.top);
		pop.style.setProperty('--arrow', Math.round(Math.max(18, Math.min(w - 18, r.left + r.width / 2 - left))) + 'px');
		pop.style.left = Math.round(left) + 'px';
		pop.style.top = Math.round(top) + 'px';
	}

	function schedule() {
		if (current && !raf) { raf = requestAnimationFrame(place); }
	}

	function open(btn, pin) {
		clearTimeout(closeTimer);
		clearTimeout(openTimer);
		var term = byslug[btn.getAttribute('data-term')];
		if (!term) { return; }
		if (current === btn) {
			pinned = pinned || pin;
			return;
		}
		if (current) { close(false); }
		current = btn;
		pinned = !!pin;
		elTitle.textContent = term.t;
		elText.textContent = term.d;
		elLinks.textContent = '';
		if (term.u) { elLinks.appendChild(link(term.u, (t.read || 'Im Lexikon lesen') + ' →', 'meit-term-pop__read')); }
		if (term.l) { elLinks.appendChild(link(term.l, (t.more || 'Mehr dazu:') + ' ' + term.lt, 'meit-term-pop__more')); }
		pop.setAttribute('aria-label', (t.explain || 'Erklärung:') + ' ' + term.t);
		btn.after(pop);
		if (hasPopover) {
			try { pop.showPopover(); } catch (err) {}
		} else {
			pop.hidden = false;
		}
		/* Verweis erst setzen, wenn das Kästchen wirklich im Dokument steht */
		btn.setAttribute('aria-controls', pop.id);
		btn.setAttribute('aria-expanded', 'true');
		btn.classList.add('is-open');
		place();
		requestAnimationFrame(function () { pop.classList.add('is-in'); });
	}

	function close(focusBack) {
		clearTimeout(openTimer);
		clearTimeout(closeTimer);
		if (!current) { return; }
		var btn = current;
		current = null;
		pinned = false;
		pop.classList.remove('is-in');
		if (hasPopover) {
			try { pop.hidePopover(); } catch (err) {}
		} else {
			pop.hidden = true;
		}
		btn.removeAttribute('aria-controls');
		btn.setAttribute('aria-expanded', 'false');
		btn.classList.remove('is-open');
		if (focusBack) { btn.focus(); }
	}

	buttons.forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			if (current === btn && pinned) {
				close(false);
			} else {
				open(btn, true);
			}
		});
	});

	// Maus: kurz verweilen öffnet, wegbewegen schließt (außer nach Klick).
	var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	if (fine) {
		document.addEventListener('mouseover', function (e) {
			var btn = e.target.closest && e.target.closest('.meit-term');
			if (btn) {
				clearTimeout(closeTimer);
				if (btn !== current) {
					clearTimeout(openTimer);
					openTimer = setTimeout(function () { open(btn, false); }, 180);
				}
				return;
			}
			if (e.target.closest && e.target.closest('.meit-term-pop')) {
				clearTimeout(closeTimer);
				return;
			}
			clearTimeout(openTimer);
			if (current && !pinned) {
				clearTimeout(closeTimer);
				closeTimer = setTimeout(function () { close(false); }, 260);
			}
		}, { passive: true });
	}

	elClose.addEventListener('click', function () { close(true); });
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && current) {
			var back = document.activeElement === current || pop.contains(document.activeElement);
			close(back);
		}
	});
	document.addEventListener('click', function (e) {
		if (current && !pop.contains(e.target) && !(e.target.closest && e.target.closest('.meit-term'))) {
			close(false);
		}
	});
	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule, { passive: true });
}());
