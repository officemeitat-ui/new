/**
 * ME-IT Baukasten – Bearbeiten direkt auf der Website (nur für eingeloggte Redakteure).
 * Beim Überfahren eines Abschnitts erscheint „Abschnitt bearbeiten“; der Klick öffnet
 * den Editor genau an diesem Block.
 */
(function () {
	'use strict';

	var cfg = window.meitFrontEdit;
	if (!cfg || !document.querySelector) {
		return;
	}
	var KEY = 'meitFrontEditOff';
	var off = false;
	try { off = localStorage.getItem(KEY) === '1'; } catch (e) {}

	var btn = document.createElement('a');
	btn.className = 'meit-fe-btn';
	btn.hidden = true;
	btn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg><span class="meit-fe-btn__label"></span><span class="meit-fe-btn__ctx"></span>';
	var label = btn.querySelector('.meit-fe-btn__label');
	var ctx = btn.querySelector('.meit-fe-btn__ctx');
	document.body.appendChild(btn);

	var current = null;
	var hideTimer = 0;
	var raf = 0;

	function headerBottom() {
		var h = document.querySelector('.site-header__bar') || document.querySelector('.site-header');
		var r = h ? h.getBoundingClientRect() : null;
		return r && r.bottom > 0 ? r.bottom : 0;
	}

	function headingOf(el) {
		var h = el.matches('h1, h2, h3, h4') ? el : (el.querySelector('h1, h2, h3, h4') || el.querySelector('.is-style-statement-text, p:not(.eyebrow):not(.meit-answer__label)'));
		var t = h ? (h.getAttribute('aria-label') || h.textContent || '') : '';
		t = t.replace(/\s+/g, ' ').trim();
		return t.length > 42 ? t.slice(0, 40).trim() + '…' : t;
	}

	function place() {
		raf = 0;
		if (!current) {
			return;
		}
		var r = current.getBoundingClientRect();
		var bw = btn.offsetWidth;
		var bh = btn.offsetHeight;
		var top = Math.max(r.top + 14, headerBottom() + 10);
		top = Math.min(top, r.bottom - bh - 14, window.innerHeight - bh - 14);
		var right = Math.min(r.right, document.documentElement.clientWidth);
		var left = Math.max(r.left + 14, right - bw - 14);
		btn.style.transform = 'translate(' + Math.round(left) + 'px,' + Math.round(top) + 'px)';
	}

	function schedule() {
		if (!raf) {
			raf = requestAnimationFrame(place);
		}
	}

	function show(el) {
		clearTimeout(hideTimer);
		if (el === current) {
			return;
		}
		if (current) {
			current.classList.remove('is-meit-fe-hover');
		}
		current = el;
		el.classList.add('is-meit-fe-hover');
		var isHero = el.hasAttribute('data-hero');
		label.textContent = isHero ? cfg.hero : cfg.section;
		var t = isHero ? '' : headingOf(el);
		ctx.textContent = t ? '„' + t + '“' : '';
		ctx.hidden = !t;
		btn.href = cfg.edit + (isHero ? (cfg.isPage ? '&meit_focus=kopf' : '') : '&meit_block=' + el.getAttribute('data-meit-edit'));
		btn.setAttribute('aria-label', label.textContent + (t ? ': ' + t : ''));
		btn.hidden = false;
		place();
	}

	function hide() {
		if (current) {
			current.classList.remove('is-meit-fe-hover');
		}
		current = null;
		btn.hidden = true;
	}

	function target(node) {
		if (!node || !node.closest) {
			return null;
		}
		return node.closest('[data-meit-edit], [data-hero]');
	}

	document.addEventListener('mouseover', function (e) {
		if (off) {
			return;
		}
		if (btn.contains(e.target)) {
			clearTimeout(hideTimer);
			return;
		}
		var el = target(e.target);
		if (el) {
			show(el);
		} else if (current) {
			clearTimeout(hideTimer);
			hideTimer = setTimeout(hide, 350);
		}
	}, { passive: true });

	document.addEventListener('mouseleave', function () {
		clearTimeout(hideTimer);
		hideTimer = setTimeout(hide, 350);
	});

	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule, { passive: true });

	// Schalter in der Admin-Leiste.
	var toggle = document.querySelector('#wp-admin-bar-meit-fe-toggle > a');
	function syncToggle() {
		document.documentElement.classList.toggle('meit-fe-off', off);
		if (toggle) {
			toggle.textContent = off ? cfg.on : cfg.off;
			toggle.setAttribute('aria-pressed', off ? 'false' : 'true');
		}
	}
	if (toggle) {
		toggle.setAttribute('role', 'button');
		toggle.addEventListener('click', function (e) {
			e.preventDefault();
			off = !off;
			try {
				if (off) { localStorage.setItem(KEY, '1'); } else { localStorage.removeItem(KEY); }
			} catch (err) {}
			if (off) {
				hide();
			}
			syncToggle();
		});
	}
	syncToggle();
}());
