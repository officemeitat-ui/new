/**
 * ME-IT – Aktuelle Sicherheitswarnungen (Block meit/warnungen).
 * Themen-Filter, „Weitere anzeigen“ und Zeitangaben („vor 3 Tagen“), die auch bei zwischengespeicherten Seiten stimmen.
 */
(function () {
	'use strict';

	var DAY = 864e5;

	function fmt(s, n) {
		return String(s).replace('%d', n);
	}

	function days(iso) {
		var d = new Date(iso);
		if (isNaN(d)) {
			return -1;
		}
		var a = new Date(d.getFullYear(), d.getMonth(), d.getDate());
		var now = new Date();
		var b = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		return Math.max(0, Math.round((b - a) / DAY));
	}

	function rel(d, T) {
		if (d === 0) {
			return T.today;
		}
		if (d === 1) {
			return T.yesterday;
		}
		if (d < 14) {
			return fmt(T.days, d);
		}
		if (d < 60) {
			return fmt(T.weeks, Math.floor(d / 7));
		}
		var m = Math.floor(d / 30.44);
		if (m < 24) {
			return fmt(m === 1 ? T.month : T.months, m);
		}
		return fmt(T.years, Math.floor(d / 365.25));
	}

	function init(root) {
		var dataEl = root.querySelector('[data-cw-data]');
		if (!dataEl) {
			return;
		}
		var D;
		try {
			D = JSON.parse(dataEl.textContent);
		} catch (e) {
			return;
		}
		var T = D.txt;
		var count = D.count || 6;
		var items = [].slice.call(root.querySelectorAll('[data-cw-item]'));
		var chips = [].slice.call(root.querySelectorAll('[data-cw-topic]'));
		var filter = root.querySelector('[data-cw-filter]');
		var more = root.querySelector('[data-cw-more]');
		var empty = root.querySelector('[data-cw-empty]');
		var live = root.querySelector('[data-cw-live]');
		var fx = document.documentElement.classList.contains('fx');
		var topic = 'all';
		var open = false;

		// Zeitangaben und „Neu“ mit dem heutigen Datum des Besuchers neu berechnen.
		items.forEach(function (li) {
			var t = li.querySelector('time[datetime]');
			var r = li.querySelector('[data-cw-rel-of]');
			if (!t) {
				return;
			}
			var d = days(t.getAttribute('datetime'));
			if (d < 0) {
				return;
			}
			if (r) {
				r.textContent = rel(d, T);
			}
			li.classList.toggle('is-new', d < D.newDays);
		});
		[].forEach.call(root.querySelectorAll('time[data-cw-rel]'), function (t) {
			var d = days(t.getAttribute('datetime'));
			if (d >= 0) {
				t.textContent = rel(d, T);
			}
		});

		function apply(announce, focusFirstNew) {
			var match = 0;
			var shown = 0;
			var firstNew = null;
			var k = 0;
			items.forEach(function (li) {
				var topics = ' ' + (li.getAttribute('data-topics') || '') + ' ';
				var ok = topic === 'all' || topics.indexOf(' ' + topic + ' ') !== -1;
				if (ok) {
					match++;
				}
				var vis = ok && (open || match <= count);
				if (vis && li.hidden) {
					if (!firstNew) {
						firstNew = li;
					}
					if (fx) {
						li.style.setProperty('--i', k++);
						li.classList.remove('is-enter');
						void li.offsetWidth; // Animation neu starten.
						li.classList.add('is-enter');
					}
				}
				li.hidden = !vis;
				if (vis) {
					shown++;
				}
			});
			if (more) {
				more.hidden = open || match <= count;
				more.setAttribute('aria-expanded', open ? 'true' : 'false');
			}
			if (empty) {
				empty.hidden = match > 0;
			}
			if (announce && live) {
				live.textContent = fmt(T.shown, shown);
			}
			if (focusFirstNew && firstNew) {
				var a = firstNew.querySelector('a');
				if (a) {
					a.focus({ preventScroll: false });
				}
			}
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				topic = chip.getAttribute('data-cw-topic');
				open = false;
				chips.forEach(function (c) {
					c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
				});
				apply(true, false);
			});
		});
		if (more) {
			more.addEventListener('click', function () {
				open = true;
				apply(true, true);
			});
		}
		items.forEach(function (li) {
			li.addEventListener('animationend', function () {
				li.classList.remove('is-enter');
			});
		});

		if (filter) {
			filter.hidden = false;
		}
		apply(false, false);
		root.classList.add('is-ready');
	}

	function start() {
		[].forEach.call(document.querySelectorAll('[data-meit-warnungen]'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
