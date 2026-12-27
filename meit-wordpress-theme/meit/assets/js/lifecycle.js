/**
 * ME-IT Support-Ende-Check: zeigt zu ausgewählter Software, ob es noch Sicherheitsupdates gibt –
 * mit Zeitstrahl, nächstem Schritt, Kalender-Datei (.ics) und Link zum Teilen.
 * Läuft komplett im Browser: Es wird nichts übertragen oder gespeichert.
 */
(function () {
	'use strict';

	var MONTHS = ['Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
	var DAY = 864e5;
	var RANK = { bad: 0, esu: 1, soon: 2, ok: 3, live: 4 };
	var BUCKET = { bad: 'bad', esu: 'warn', soon: 'warn', ok: 'ok', live: 'ok' };

	var esc = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	// Platzhalter wie in PHP: %s, %d, %1$s, %2$s
	var fmt = function (s) {
		var args = arguments;
		var i = 0;
		return String(s).replace(/%(\d)\$[sd]|%[sd]/g, function (m, n) { return n ? args[+n] : args[++i]; });
	};
	var parse = function (s) {
		var p = String(s).split('-');
		return Date.UTC(+p[0], +p[1] - 1, +p[2]);
	};
	var today = function () {
		var d = new Date();
		return Date.UTC(d.getFullYear(), d.getMonth(), d.getDate());
	};
	var human = function (s) {
		var p = String(s).split('-');
		return (+p[2]) + '. ' + MONTHS[+p[1] - 1] + ' ' + p[0];
	};
	var yearOf = function (s) { return +String(s).slice(0, 4); };

	var status = function (it, t) {
		if (it.rolling) { return 'live'; }
		var e = parse(it.end);
		if (e < t) { return it.esu && parse(it.esu) >= t ? 'esu' : 'bad'; }
		return (e - t) / DAY <= 365 ? 'soon' : 'ok';
	};

	Array.prototype.forEach.call(document.querySelectorAll('[data-meit-lifecycle]'), function (root) {
		var dataEl = root.querySelector('[data-lc-data]');
		var pick = root.querySelector('[data-lc-pick]');
		var out = root.querySelector('[data-lc-out]');
		var live = root.querySelector('[data-lc-live]');
		if (!dataEl || !pick || !out) { return; }

		var D;
		try { D = JSON.parse(dataEl.textContent); } catch (e) { return; }
		var T = D.txt;
		var byId = {};
		D.items.forEach(function (it) { byId[it.id] = it; });
		var boxes = Array.prototype.slice.call(root.querySelectorAll('[data-lc-opt]'));
		var shown = {};
		var still = !document.documentElement.classList.contains('fx');

		var span = function (days, kind) {
			var u = T.units[kind];
			days = Math.abs(Math.round(days));
			if (days < 60) { return days + ' ' + (days === 1 ? u[0] : u[1]); }
			var m = Math.floor(days / 30.4375);
			if (m < 12) { return m + ' ' + (m === 1 ? u[2] : u[3]); }
			var y = Math.floor(m / 12);
			var r = m % 12;
			return y + ' ' + (y === 1 ? u[4] : u[5]) + (r ? ' ' + T.and + ' ' + r + ' ' + (r === 1 ? u[2] : u[3]) : '');
		};
		var names = function (list) {
			if (list.length > 3) { return fmt(T.yourN, list.length); }
			var n = list.map(function (r) { return r.it.name; });
			return n.length > 1 ? n.slice(0, -1).join(', ') + ' ' + T.and + ' ' + n[n.length - 1] : n[0];
		};
		var selected = function () {
			return boxes.filter(function (b) { return b.checked && byId[b.value]; }).map(function (b) { return b.value; });
		};

		/* ---------- Tabelle: Status zum heutigen Tag (die Seite kann aus dem Cache kommen) ---------- */

		var t0 = today();
		Array.prototype.forEach.call(root.querySelectorAll('[data-lc-row]'), function (row) {
			var it = byId[row.getAttribute('data-lc-row')];
			var badge = row.querySelector('[data-lc-badge]');
			if (!it || !badge) { return; }
			var st = status(it, t0);
			badge.className = 'meit-lc__badge is-' + st;
			badge.innerHTML = D.icons[st] + '<span>' + esc(T.status[st]) + '</span>';
		});

		/* ---------- Zeitstrahl ---------- */

		var timeline = function (rows, t) {
			var now = new Date(t).getUTCFullYear();
			var minY = now - 1;
			var maxY = now + 2;
			rows.forEach(function (r) {
				if (r.it.rolling) { return; }
				minY = Math.min(minY, yearOf(r.it.end));
				maxY = Math.max(maxY, yearOf(r.it.end) + 1, r.it.esu ? yearOf(r.it.esu) + 1 : 0);
			});
			minY = Math.max(minY, now - 6);
			maxY = Math.min(maxY, now + 10);
			var a0 = Date.UTC(minY, 0, 1);
			var a1 = Date.UTC(maxY, 0, 1);
			var pos = function (ms) { return Math.max(0, Math.min(100, (ms - a0) / (a1 - a0) * 100)); };
			var step = maxY - minY > 9 ? 2 : 1;

			var grid = '';
			var axis = '';
			for (var y = minY; y < maxY; y++) {
				if (y > minY) { grid += '<i style="left:' + pos(Date.UTC(y, 0, 1)).toFixed(2) + '%"></i>'; }
				if ((y - minY) % step === 0) {
					axis += '<span style="left:' + pos(Date.UTC(y, 6, 1)).toFixed(2) + '%">' + y + '</span>';
				}
			}
			var body = rows.map(function (r, i) {
				var it = r.it;
				var bar;
				if (it.rolling) {
					bar = '<span class="meit-lc__tl-bar is-live" style="width:100%"></span><em class="meit-lc__tl-live">' + esc(T.tlLive) + '</em>';
				} else {
					var e = pos(parse(it.end));
					bar = '<span class="meit-lc__tl-bar" style="width:' + e.toFixed(2) + '%"></span>';
					if (it.esu) {
						var x = pos(parse(it.esu));
						bar += '<span class="meit-lc__tl-esu" style="left:' + e.toFixed(2) + '%;width:' + Math.max(0, x - e).toFixed(2) + '%"></span>';
					}
					bar += '<span class="meit-lc__tl-dot" style="left:' + e.toFixed(2) + '%"></span>';
				}
				return '<div class="meit-lc__tl-row is-' + r.st + (shown[it.id] ? '' : ' is-new') + '" style="--i:' + i + '">' +
					'<span class="meit-lc__tl-name">' + esc(it.name) + '</span>' +
					'<span class="meit-lc__tl-track">' + bar + '</span></div>';
			}).join('');

			return '<div class="meit-lc__tl" aria-hidden="true">' +
				'<div class="meit-lc__tl-axis">' + axis + '</div>' +
				'<div class="meit-lc__tl-rows">' +
				'<div class="meit-lc__tl-lines">' + grid + '<b class="meit-lc__tl-today" style="left:' + pos(t).toFixed(2) + '%"><span>' + esc(T.today) + '</span></b></div>' +
				body + '</div></div>';
		};

		/* ---------- Karten ---------- */

		var card = function (r, t) {
			var it = r.it;
			var st = r.st;
			var when;
			if (it.rolling) {
				when = esc(T.rolling);
			} else {
				var d = (parse(it.end) - t) / DAY;
				var date = '<strong>' + esc(human(it.end)) + '</strong>';
				when = d < 0 ? fmt(esc(T.endPast), date, esc(span(d, 'past'))) : (d < 1 ? fmt(esc(T.endToday), date) : fmt(esc(T.endFut), date, esc(span(d, 'fut'))));
			}
			var esu = '';
			if (it.esu && !it.rolling && parse(it.end) < t) {
				esu = '<p class="meit-lc__card-esu">' + fmt(esc(parse(it.esu) >= t ? T.esuFut : T.esuPast), '<strong>' + esc(human(it.esu)) + '</strong>') + '</p>';
			}
			var link = it.link && D.links[it.link] ?
				'<a class="meit-lc__card-link" href="' + esc(D.links[it.link].url) + '">' + esc(fmt(T.more, D.links[it.link].name)) + D.arrow + '</a>' : '';
			return '<li class="meit-lc__card is-' + st + (shown[it.id] ? '' : ' is-new') + '">' +
				'<div class="meit-lc__card-head"><p class="meit-lc__card-name">' + esc(it.name) + (it.sub ? ' <small>' + esc(it.sub) + '</small>' : '') + '</p>' +
				'<span class="meit-lc__badge is-' + st + '">' + D.icons[st] + '<span>' + esc(T.status[st]) + '</span></span></div>' +
				'<p class="meit-lc__card-date">' + when + '</p>' + esu +
				(it.note ? '<p class="meit-lc__card-note">' + esc(it.note) + '</p>' : '') +
				(it.next ? '<p class="meit-lc__card-next"><strong>' + esc(T.next) + '</strong> ' + esc(it.next) + '</p>' : '') +
				link + '</li>';
		};

		/* ---------- Kalender-Datei ---------- */

		var icsEvents = function (rows, t) {
			var ev = [];
			rows.forEach(function (r) {
				var it = r.it;
				if (it.rolling) { return; }
				if (parse(it.end) >= t) { ev.push({ it: it, date: it.end, kind: 'end' }); }
				if (it.esu && parse(it.esu) >= t) { ev.push({ it: it, date: it.esu, kind: 'esu' }); }
			});
			return ev;
		};
		var icsText = function (s) {
			return String(s).replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\r?\n/g, '\\n');
		};
		var fold = function (line) {
			var chars = line.match(/[\s\S]/gu) || [];
			var res = '';
			var cur = '';
			var bytes = 0;
			chars.forEach(function (c) {
				var cp = c.codePointAt(0);
				var b = cp < 0x80 ? 1 : (cp < 0x800 ? 2 : (cp < 0x10000 ? 3 : 4));
				if (bytes + b > 75) {
					res += cur + '\r\n ';
					cur = '';
					bytes = 1;
				}
				cur += c;
				bytes += b;
			});
			return res + cur;
		};
		var ymd = function (ms) { return new Date(ms).toISOString().slice(0, 10).replace(/-/g, ''); };
		var download = function (rows) {
			var ev = icsEvents(rows, today());
			if (!ev.length) { return; }
			var stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+/, '');
			var page = location.href.split('#')[0];
			var lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ME-IT//Support-Ende-Check//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
			ev.forEach(function (e) {
				var start = parse(e.date);
				var title = fmt(e.kind === 'esu' ? T.icsEsu : T.icsEnd, e.it.name);
				var desc = fmt(e.kind === 'esu' ? T.icsDescEsu : T.icsDesc, e.it.name) + '\n' + T.next + ' ' + (e.it.next || '') + '\n\n' + T.icsFrom + ': ' + page;
				lines.push(
					'BEGIN:VEVENT',
					'UID:' + e.it.id + '-' + e.kind + '-' + ymd(start) + '@' + (T.host || location.hostname),
					'DTSTAMP:' + stamp,
					'DTSTART;VALUE=DATE:' + ymd(start),
					'DTEND;VALUE=DATE:' + ymd(start + DAY),
					'SUMMARY:' + icsText(title),
					'DESCRIPTION:' + icsText(desc),
					'TRANSP:TRANSPARENT'
				);
				['-P90D', '-P14D'].forEach(function (tr) {
					lines.push('BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' + icsText(title), 'TRIGGER:' + tr, 'END:VALARM');
				});
				lines.push('END:VEVENT');
			});
			lines.push('END:VCALENDAR');
			var blob = new Blob([lines.map(fold).join('\r\n') + '\r\n'], { type: 'text/calendar;charset=utf-8' });
			var url = URL.createObjectURL(blob);
			var a = document.createElement('a');
			a.href = url;
			a.download = 'support-ende.ics';
			document.body.appendChild(a);
			a.click();
			window.setTimeout(function () { URL.revokeObjectURL(url); a.remove(); }, 1500);
		};

		var copy = function (text, done) {
			var fallback = function () {
				var ta = document.createElement('textarea');
				ta.value = text;
				ta.setAttribute('readonly', '');
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild(ta);
				ta.select();
				try { document.execCommand('copy'); } catch (e) { /* nichts */ }
				ta.remove();
				done();
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(done, fallback);
			} else {
				fallback();
			}
		};

		/* ---------- Ergebnis ---------- */

		var render = function () {
			var ids = selected();
			var t = today();
			boxes.forEach(function (b) {
				var lab = b.closest('.meit-lc__opt');
				if (lab) {
					if (b.checked && byId[b.value]) { lab.setAttribute('data-st', BUCKET[status(byId[b.value], t)]); } else { lab.removeAttribute('data-st'); }
				}
			});
			if (!ids.length) {
				out.hidden = true;
				out.innerHTML = '';
				shown = {};
				if (live) { live.textContent = T.none; }
				return;
			}

			var rows = ids.map(function (id) { return { it: byId[id], st: status(byId[id], t) }; });
			rows.sort(function (a, b) {
				if (RANK[a.st] !== RANK[b.st]) { return RANK[a.st] - RANK[b.st]; }
				return (a.it.end || '9999') < (b.it.end || '9999') ? -1 : 1;
			});

			var groups = { bad: [], warn: [], ok: [] };
			rows.forEach(function (r) { groups[BUCKET[r.st]].push(r); });
			var grade = groups.bad.length ? 'bad' : (groups.warn.length ? 'warn' : 'ok');
			var v = T.verdict[grade];
			var vText = grade === 'ok' ? v[1] : fmt(v[1], names(groups[grade]));
			var counts = ['bad', 'warn', 'ok'].filter(function (k) { return groups[k].length; }).map(function (k) {
				return '<li class="is-' + k + '"><b>' + groups[k].length + '</b> ' + esc(T.counts[k]) + '</li>';
			}).join('');
			var vIcon = { bad: D.icons.bad, warn: D.icons.soon, ok: D.icons.ok }[grade];

			var ev = icsEvents(rows, t);
			var cta = '';
			if (T.contact) {
				var c = T.cta[grade === 'ok' ? 'ok' : 'bad'];
				cta = '<div class="meit-lc__cta"><div><p class="meit-lc__cta-title">' + esc(c[0]) + '</p><p>' + esc(c[1]) + '</p></div>' +
					'<a class="btn" href="' + esc(T.contact) + '"><span>' + esc(c[2]) + '</span>' + D.arrow + '</a></div>';
			}

			var first = out.hidden;
			out.className = 'meit-lc__out is-' + grade;
			out.innerHTML =
				'<div class="meit-lc__verdict' + (first ? ' is-new' : '') + '">' +
				'<span class="meit-lc__verdict-icon">' + vIcon + '</span>' +
				'<div class="meit-lc__verdict-text"><p class="meit-lc__verdict-kicker">' + esc(rows.length === 1 ? T.kicker1 : fmt(T.kicker, rows.length)) + '</p>' +
				'<p class="meit-lc__verdict-title">' + esc(v[0]) + '</p><p>' + esc(vText) + '</p></div>' +
				'<ul class="meit-lc__counts">' + counts + '</ul></div>' +
				timeline(rows, t) +
				'<ol class="meit-lc__cards">' + rows.map(function (r) { return card(r, t); }).join('') + '</ol>' +
				'<div class="meit-lc__actions">' +
				'<button type="button" class="btn meit-btn-line" data-lc-ics' + (ev.length ? '' : ' disabled') + '>' + D.cal + '<span>' + esc(ev.length ? T.ics : T.icsNone) + '</span></button>' +
				'<button type="button" class="btn meit-btn-line" data-lc-share>' + D.copy + '<span>' + esc(T.share) + '</span></button>' +
				'<button type="button" class="meit-lc__clear" data-lc-clear>' + esc(T.clear) + '</button>' +
				'</div>' + cta;
			out.hidden = false;

			var pfT = (window.meitProfilCfg && window.meitProfilCfg.t) || {};
			var pfTodo = [];
			var pfNames = function (list) { return list.slice(0, 6).map(function (r) { return r.it.name; }).join(', ') + (list.length > 6 ? ' …' : ''); };
			if (groups.bad.length && pfT.lcBad) { pfTodo.push(fmt(pfT.lcBad, pfNames(groups.bad))); }
			if (groups.warn.length && pfT.lcWarn) { pfTodo.push(fmt(pfT.lcWarn, pfNames(groups.warn))); }
			var pfLabel = pfT.lcLabel ? (rows.length === 1 ? pfT.lcLabel[0] : fmt(pfT.lcLabel[1], rows.length)) : '';
			(window.meitProfilQ = window.meitProfilQ || []).push([out, 'lifecycle', {
				level: { bad: 'bad', warn: 'mid', ok: 'good' }[grade],
				title: v[0],
				label: pfLabel,
				todo: pfTodo
			}]);

			if (!still) {
				// Neue Zeilen wachsen im Zeitstrahl ein, schon gezeigte bleiben ruhig.
				window.requestAnimationFrame(function () {
					window.requestAnimationFrame(function () {
						Array.prototype.forEach.call(out.querySelectorAll('.meit-lc__tl-row.is-new'), function (row) { row.classList.add('is-in'); });
					});
				});
			} else {
				Array.prototype.forEach.call(out.querySelectorAll('.meit-lc__tl-row.is-new'), function (row) { row.classList.add('is-in'); });
			}
			shown = {};
			ids.forEach(function (id) { shown[id] = true; });

			if (live) {
				var sum = ['bad', 'warn', 'ok'].filter(function (k) { return groups[k].length; }).map(function (k) { return groups[k].length + ' ' + T.counts[k]; }).join(', ');
				live.textContent = fmt(T.live, v[0] + '. ' + sum + '.');
			}
		};

		var timer = 0;
		pick.addEventListener('change', function (e) {
			if (!e.target.matches('[data-lc-opt]')) { return; }
			window.clearTimeout(timer);
			timer = window.setTimeout(render, 60);
		});

		out.addEventListener('click', function (e) {
			var btn = e.target.closest('button');
			if (!btn) { return; }
			var rows = selected().map(function (id) { return { it: byId[id], st: status(byId[id], today()) }; });
			if (btn.hasAttribute('data-lc-ics')) {
				download(rows);
			} else if (btn.hasAttribute('data-lc-share')) {
				var url = location.href.split('#')[0] + '#support=' + selected().join(',');
				var label = btn.querySelector('span');
				copy(url, function () {
					if (label) {
						label.textContent = T.shared;
						window.setTimeout(function () { label.textContent = T.share; }, 2200);
					}
				});
			} else if (btn.hasAttribute('data-lc-clear')) {
				boxes.forEach(function (b) { b.checked = false; });
				render();
				if (boxes[0]) { boxes[0].focus(); }
			}
		});

		/* ---------- Start: Auswahl aus dem Link (#support=…) oder Voreinstellung im Block ---------- */

		pick.hidden = false;
		var m = /(?:^#|[#&])support=([a-z0-9,-]+)/i.exec(location.hash);
		if (m) {
			var want = m[1].toLowerCase().split(',');
			boxes.forEach(function (b) { b.checked = want.indexOf(b.value) !== -1; });
		}
		if (selected().length) {
			render();
			if (m && root === document.querySelector('[data-meit-lifecycle]')) {
				window.setTimeout(function () {
					out.scrollIntoView({ behavior: still ? 'auto' : 'smooth', block: 'start' });
				}, 200);
			}
		}
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			if (selected().join() !== Object.keys(shown).join()) { render(); }
		});
	});
}());
