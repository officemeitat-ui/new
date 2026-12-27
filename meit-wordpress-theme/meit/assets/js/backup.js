/**
 * ME-IT Backup-Check: prüft die 3-2-1-1-0-Regel, spielt vier Ernstfälle durch und rechnet aus,
 * wie lange das Zurückholen dauert. Läuft komplett im Browser – es wird nichts übertragen oder gespeichert.
 */
(function () {
	'use strict';

	var RULES = ['copies', 'media', 'off', 'air', 'zero'];
	var SCENS = ['disk', 'crypto', 'fire', 'late'];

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
	var num = function (v) { return String(Math.round(v * 10) / 10).replace('.', ','); };
	var sizeLabel = function (gb) { return gb >= 1000 ? num(gb / 1000) + ' TB' : Math.round(gb) + ' GB'; };
	var netLabel = function (m) { return m >= 1000 ? num(m / 1000) + ' Gbit/s' : Math.round(m) + ' Mbit/s'; };

	// Gleiche Regeln wie meit_backup_duration() in PHP.
	var dur = function (sec) {
		sec = Math.max(1, Math.round(Math.max(0, sec) / 60)) * 60;
		if (sec < 3600) { return (sec / 60) + ' Min.'; }
		if (sec < 86400) {
			var h = Math.floor(sec / 3600);
			var m = Math.round((sec - h * 3600) / 60);
			if (m === 60) { h++; m = 0; }
			return h + ' Std.' + (m ? ' ' + m + ' Min.' : '');
		}
		var d = Math.floor(sec / 86400);
		var hh = Math.round((sec - d * 86400) / 3600);
		if (hh === 24) { d++; hh = 0; }
		return d + (d === 1 ? ' Tag' : ' Tage') + (hh ? ' ' + hh + ' Std.' : '');
	};

	Array.prototype.forEach.call(document.querySelectorAll('[data-meit-backup]'), function (root) {
		var dataEl = root.querySelector('[data-bk-data]');
		var app = root.querySelector('[data-bk-app]');
		var out = root.querySelector('[data-bk-result]');
		if (!dataEl || !app || !out) { return; }
		var D;
		try { D = JSON.parse(dataEl.textContent); } catch (e) { return; }
		var T = D.txt;
		var q = function (s) { return root.querySelector(s); };
		var qa = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };

		var nojs = q('[data-bk-nojs]');
		var form = q('[data-bk-form]');
		var locBoxes = qa('[data-bk-loc]');
		var radios = qa('[data-bk-q]');
		var ranges = { size: q('[data-bk-range="size"]'), net: q('[data-bk-range="net"]') };
		var defaults = { size: ranges.size.value, net: ranges.net.value };
		var sum = q('[data-bk-sum]');
		var ruleLis = {};
		qa('[data-bk-r]').forEach(function (li) { ruleLis[li.getAttribute('data-bk-r')] = li; });
		var vt = q('[data-bk-vt]');
		var vx = q('[data-bk-vx]');
		var lossEl = q('[data-bk-loss]');
		var backEl = q('[data-bk-back]');
		var jump = q('[data-bk-jump]');
		var scenEl = q('[data-bk-scen]');
		var barsEl = q('[data-bk-bars]');
		var recsEl = q('[data-bk-recs]');
		var live = q('[data-bk-live]');
		var copyBtn = q('[data-bk-copy]');
		var clearBtn = q('[data-bk-clear]');
		var fx = document.documentElement.classList.contains('fx');
		var prev = {};
		var liveTimer = 0;
		var lastVerdict = '';

		if (nojs) { nojs.hidden = true; }
		app.hidden = false;
		form.addEventListener('submit', function (e) { e.preventDefault(); });

		/* ---------- Zustand lesen ---------- */

		var read = function () {
			var s = { locs: [], q: {}, si: +ranges.size.value, ni: +ranges.net.value };
			locBoxes.forEach(function (b) { if (b.checked) { s.locs.push(b.value); } });
			radios.forEach(function (r) { if (r.checked) { s.q[r.getAttribute('data-bk-q')] = r.value; } });
			s.size = D.sizes[s.si] || D.sizes[0];
			s.net = D.nets[s.ni] || D.nets[0];
			return s;
		};

		var secs = function (id, s) {
			var l = D.locs[id];
			var mbps = l.speed === 'net' ? s.net / 8 : D.speeds[l.speed];
			return mbps > 0 ? s.size * 1000 / mbps : 0;
		};
		var fastest = function (list, s) {
			var best = null;
			list.forEach(function (id) {
				var t = secs(id, s);
				if (!best || t < best.sec) { best = { id: id, sec: t }; }
			});
			return best;
		};

		/* ---------- Auswertung ---------- */

		var evaluate = function (s) {
			var has = function (id) { return s.locs.indexOf(id) !== -1; };
			var B = s.locs.filter(function (id) { return !!D.locs[id]; });
			var off = B.filter(function (id) { return D.locs[id].off; });
			var air = B.filter(function (id) { return D.locs[id].air; });
			var media = {};
			B.forEach(function (id) { media[D.locs[id].media] = 1; });
			var nMedia = Object.keys(media).length;
			var R = T.ruleText;
			var r = {};
			var d = {};

			r.copies = B.length >= 2 ? 'ok' : 'bad';
			d.copies = B.length >= 2 ? fmt(R.copiesOk, B.length) : (B.length === 1 ? R.copies1 : R.copies0);
			r.media = nMedia >= 2 ? 'ok' : 'bad';
			d.media = nMedia >= 2 ? fmt(R.mediaOk, nMedia) : (B.length ? R.media1 : R.copies0);
			r.off = off.length ? 'ok' : 'bad';
			d.off = off.length ? R.offOk : R.offBad;
			r.air = air.length ? 'ok' : 'bad';
			d.air = air.length ? R.airOk : R.airBad;

			var t = s.q.t;
			var w = s.q.w;
			var tOk = t === 'q' || t === 'y';
			var wOk = w === 'yes';
			if (t && w) {
				r.zero = tOk && wOk ? 'ok' : (tOk || wOk ? 'warn' : 'bad');
				d.zero = tOk && wOk ? R.zeroOk : (tOk ? R.zeroTest : (wOk ? R.zeroWatch : R.zeroBad));
			} else if ((t && !tOk) || (w && !wOk)) {
				r.zero = 'bad';
				d.zero = t && !tOk ? R.zeroNoTest : R.zeroNoWatch;
			} else {
				r.zero = 'open';
				d.zero = R.open;
			}

			// Ernstfälle
			var S = T.scenText;
			var sc = {};
			if (B.length) {
				sc.disk = { st: 'ok', text: S.diskOk, from: fastest(B, s) };
			} else if (has('raid')) {
				sc.disk = { st: 'warn', text: S.diskRaid };
			} else if (has('sync')) {
				sc.disk = { st: 'warn', text: S.diskSync };
			} else {
				sc.disk = { st: 'bad', text: S.diskBad };
			}
			if (air.length) {
				sc.crypto = { st: 'ok', text: S.cryptoOk, from: fastest(air, s) };
			} else if (B.length) {
				sc.crypto = { st: 'warn', text: S.cryptoWarn, from: fastest(B, s), maybe: true };
			} else {
				sc.crypto = { st: 'bad', text: has('sync') ? S.cryptoBad : S.cryptoNone };
			}
			if (off.length) {
				sc.fire = { st: 'ok', text: S.fireOk, from: fastest(off, s) };
			} else if (has('sync')) {
				sc.fire = { st: 'warn', text: S.fireSync };
			} else {
				sc.fire = { st: 'bad', text: B.length ? S.fireBad : S.noneBad };
			}
			if (B.length) {
				var keep = s.q.r;
				sc.late = keep === 'month' || keep === 'long' ? { st: 'ok', text: S.lateOk } :
					(keep === 'last' || keep === 'week' ? { st: 'bad', text: S.lateBad } : { st: 'warn', text: S.lateUnk });
			} else {
				sc.late = has('sync') ? { st: 'warn', text: S.lateSync } : { st: 'bad', text: S.noneBad };
			}

			// Empfehlungen
			var recs = [];
			if (!B.length) { recs.push('none'); }
			if (has('sync')) { recs.push('sync'); }
			if (has('raid')) { recs.push('raid'); }
			if (B.length) {
				if (r.air !== 'ok') { recs.push('air'); }
				if (r.off !== 'ok') { recs.push('off'); }
				if (r.copies !== 'ok' || r.media !== 'ok') { recs.push('copies'); }
			}
			if (s.q.m === 'nobackup' || s.q.m === 'unk') { recs.push('m365'); }
			if (t && !tOk) { recs.push('test'); }
			if (s.q.f === 'weekly' || s.q.f === 'monthly' || s.q.f === 'manual') { recs.push('freq'); }
			if (B.length && (s.q.r === 'last' || s.q.r === 'week')) { recs.push('keep'); }
			if (w && !wOk) { recs.push('watch'); }
			var best = B.length ? fastest(B, s) : null;
			var local = B.filter(function (id) { return !D.locs[id].off; });
			if (best && !local.length && best.sec > 86400) { recs.push('local'); }

			// Urteil
			var score = RULES.filter(function (k) { return r[k] === 'ok'; }).length;
			var verdict;
			if (!s.locs.length) {
				verdict = 'none';
			} else if (!B.length || (r.off !== 'ok' && r.air !== 'ok')) {
				verdict = 'bad';
			} else if (score === 5 && SCENS.every(function (k) { return sc[k].st === 'ok'; }) && recs.indexOf('m365') === -1 && recs.indexOf('freq') === -1) {
				verdict = 'ok';
			} else {
				verdict = 'warn';
			}
			return { B: B, r: r, d: d, sc: sc, recs: recs, best: best, score: score, verdict: verdict };
		};

		/* ---------- Ausgabe ---------- */

		var fromLine = function (f, maybe) {
			if (!f) { return ''; }
			var l = D.locs[f.id];
			return '<p class="meit-bk__sc-from">' + esc(fmt(maybe ? T.scenText.fromMaybe : T.scenText.from, l.short, dur(f.sec))) +
				(l.fetch ? ' <small>' + esc(T.scenText.fetch) + '</small>' : '') + '</p>';
		};

		var renderScen = function (E, first) {
			scenEl.innerHTML = SCENS.map(function (k, i) {
				var c = E.sc[k];
				return '<li class="meit-bk__sc is-' + c.st + (first && fx ? ' is-new' : '') + '" style="--i:' + i + '">' +
					'<div class="meit-bk__sc-head"><span class="meit-bk__sc-icon">' + D.scenIcons[k] + '</span>' +
					'<strong>' + esc(T.scen[k][1]) + '</strong>' +
					'<span class="meit-bk__sc-state">' + D.icons[c.st] + '<span>' + esc(T.scenState[c.st]) + '</span></span></div>' +
					'<p>' + esc(c.text) + '</p>' + fromLine(c.from, c.maybe) + '</li>';
			}).join('');
		};

		var renderBars = function (E, s) {
			if (!E.B.length) {
				barsEl.hidden = true;
				barsEl.innerHTML = '';
				return;
			}
			barsEl.hidden = false;
			var rows = E.B.map(function (id) { return { id: id, sec: secs(id, s) }; }).sort(function (a, b) { return a.sec - b.sec; });
			var max = rows[rows.length - 1].sec || 1;
			var usesNet = rows.some(function (r) { return D.locs[r.id].speed === 'net'; });
			var title = fmt(T.barsTitle, sizeLabel(s.size)) + (usesNet ? ' ' + fmt(T.barsNet, netLabel(s.net)) : '');
			var list = barsEl.querySelector('ol');
			var same = list && list.getAttribute('data-ids') === rows.map(function (r) { return r.id; }).slice().sort().join(',');
			if (!same) {
				barsEl.innerHTML = '<p class="meit-bk__bars-title"></p><ol data-ids="' + esc(rows.map(function (r) { return r.id; }).slice().sort().join(',')) + '"></ol>' +
					'<p class="meit-bk__bars-note">' + esc(T.barsNote) + '</p>';
				list = barsEl.querySelector('ol');
				rows.forEach(function (r) {
					var li = document.createElement('li');
					li.setAttribute('data-id', r.id);
					li.innerHTML = '<span class="meit-bk__bar-name"></span><span class="meit-bk__bar-track"><i></i></span><b class="meit-bk__bar-time"></b>';
					list.appendChild(li);
				});
				if (fx) { barsEl.classList.add('is-new'); }
			} else {
				barsEl.classList.remove('is-new');
			}
			barsEl.querySelector('.meit-bk__bars-title').textContent = title;
			rows.forEach(function (r) {
				var li = list.querySelector('[data-id="' + r.id + '"]');
				var l = D.locs[r.id];
				li.querySelector('.meit-bk__bar-name').textContent = l.short;
				li.querySelector('i').style.width = Math.max(3, r.sec / max * 100).toFixed(1) + '%';
				li.querySelector('.meit-bk__bar-time').innerHTML = esc(dur(r.sec)) + (l.fetch ? ' <small>' + esc(T.scenText.fetch) + '</small>' : '');
				li.classList.toggle('is-best', r === rows[0]);
				list.appendChild(li); // Reihenfolge: schnellste zuerst.
			});
		};

		var renderRecs = function (E) {
			if (!E.recs.length) {
				recsEl.innerHTML = '<li class="meit-bk__rec is-done"><span class="meit-bk__rec-icon">' + D.icons.ok + '</span><div><p>' + esc(T.recNone) + '</p></div></li>';
				return;
			}
			recsEl.innerHTML = E.recs.map(function (k) {
				var r = T.recs[k];
				var text = k === 'local' ? fmt(r[2], dur(E.best.sec)) : r[2];
				var slug = k === 'm365' ? 'windows-server-office-365' : 'cloud-backup-disaster-recovery';
				var link = D.links[slug] ? '<a class="meit-bk__rec-link" href="' + esc(D.links[slug]) + '">' + esc(T.recLink[slug]) + ' ' + D.arrow + '</a>' : '';
				return '<li class="meit-bk__rec"><span class="meit-bk__rec-icon">' + D.recIcons[k] + '</span><div>' +
					'<p class="meit-bk__rec-title">' + esc(r[1]) + '</p><p>' + esc(text) + '</p>' + link + '</div></li>';
			}).join('');
		};

		var update = function (announce) {
			var s = read();
			var E = evaluate(s);

			// Regler beschriften
			var sl = sizeLabel(s.size);
			var nl = netLabel(s.net);
			q('[data-bk-out="size"]').textContent = sl;
			q('[data-bk-out="net"]').textContent = nl;
			ranges.size.setAttribute('aria-valuetext', sl);
			ranges.net.setAttribute('aria-valuetext', nl);
			['size', 'net'].forEach(function (k) {
				var r = ranges[k];
				r.style.setProperty('--fill', (+r.value / (+r.max || 1) * 100) + '%');
			});

			// Regel-Ziffern
			var any = s.locs.length > 0;
			RULES.forEach(function (k) {
				var li = ruleLis[k];
				if (!li) { return; }
				var st = any || k === 'zero' ? E.r[k] : 'open';
				li.className = 'is-' + st + (fx && prev[k] && prev[k] !== st ? ' is-flip' : '');
				li.title = any || k === 'zero' ? E.d[k] : T.ruleText.open;
				var rs = li.querySelector('[data-bk-rs]');
				if (rs) { rs.textContent = T.state[st] + ': ' + li.title; }
				prev[k] = st;
			});

			sum.className = 'meit-bk__side-in is-' + E.verdict;
			var pfBar = sum.querySelector('.meit-pf-offer');
			if (pfBar) { pfBar.hidden = E.verdict === 'none'; }
			if (E.verdict !== 'none') {
				var pfT = (window.meitProfilCfg && window.meitProfilCfg.t) || {};
				(window.meitProfilQ = window.meitProfilQ || []).push([sum, 'backup', {
					level: { ok: 'good', warn: 'mid', bad: 'bad' }[E.verdict],
					title: T.verdict[E.verdict][0],
					label: pfT.bkLabel ? fmt(pfT.bkLabel, E.score, RULES.length) : '',
					todo: E.recs.slice(0, 4).map(function (k) { return (pfT.bkTodo || {})[k] || (T.recs[k] ? T.recs[k][1] : ''); })
				}]);
			}
			vt.textContent = T.verdict[E.verdict][0];
			vx.textContent = T.verdict[E.verdict][1];
			lossEl.textContent = T.loss[s.q.f || ''] || '–';
			backEl.textContent = E.best ? dur(E.best.sec) : '–';

			var first = out.hidden;
			out.hidden = !any;
			if (jump) { jump.hidden = !any; }
			if (any) {
				renderScen(E, first || lastVerdict === 'none');
				renderBars(E, s);
				renderRecs(E);
			}
			lastVerdict = E.verdict;

			if (announce && live) {
				clearTimeout(liveTimer);
				liveTimer = setTimeout(function () {
					live.textContent = any ? fmt(T.live, T.verdict[E.verdict][0], fmt(T.score, E.score)) : '';
				}, 700);
			}
			return s;
		};

		/* ---------- Teilen per Link ---------- */

		var encode = function (s) {
			var parts = [];
			if (s.locs.length) { parts.push('l.' + s.locs.join('.')); }
			Object.keys(s.q).forEach(function (k) { parts.push(k + '.' + s.q[k]); });
			parts.push('s.' + s.si, 'n.' + s.ni);
			return parts.join('~');
		};
		var decode = function (str) {
			str.split('~').forEach(function (part) {
				var p = part.split('.');
				var k = p.shift();
				if (k === 'l') {
					locBoxes.forEach(function (b) { b.checked = p.indexOf(b.value) !== -1; });
				} else if (k === 's' || k === 'n') {
					var r = ranges[k === 's' ? 'size' : 'net'];
					var v = parseInt(p[0], 10);
					if (v >= 0 && v <= +r.max) { r.value = v; }
				} else {
					radios.forEach(function (r) {
						if (r.getAttribute('data-bk-q') === k) { r.checked = r.value === p[0]; }
					});
				}
			});
		};

		var m = /(?:^#|[#&])backup=([a-z0-9.~]+)/i.exec(location.hash);
		if (m) {
			decode(m[1]);
		}

		/* ---------- Ereignisse ---------- */

		locBoxes.forEach(function (b) {
			b.addEventListener('change', function () {
				if (!b.checked) { return; }
				if (b.hasAttribute('data-bk-none')) {
					locBoxes.forEach(function (o) { if (o !== b) { o.checked = false; } });
				} else {
					locBoxes.forEach(function (o) { if (o.hasAttribute('data-bk-none')) { o.checked = false; } });
				}
			});
		});
		form.addEventListener('change', function () { update(true); });
		form.addEventListener('input', function (e) {
			if (e.target && e.target.type === 'range') { update(false); }
		});

		if (copyBtn) {
			var label = copyBtn.querySelector('span');
			var orig = label ? label.textContent : '';
			copyBtn.addEventListener('click', function () {
				var url = location.href.split('#')[0] + '#backup=' + encode(read());
				try { history.replaceState(history.state, '', url); } catch (e) { /* egal */ }
				var done = function (ok) {
					if (label) { label.textContent = ok ? T.copied : orig; }
					if (live) { live.textContent = ok ? T.copied : T.copyFail; }
					if (!ok && window.prompt) { window.prompt(T.copyFail, url); }
					setTimeout(function () { if (label) { label.textContent = orig; } }, 2200);
				};
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(false); });
				} else {
					var ta = document.createElement('textarea');
					ta.value = url;
					ta.setAttribute('readonly', '');
					ta.style.position = 'fixed';
					ta.style.opacity = '0';
					document.body.appendChild(ta);
					ta.select();
					var ok = false;
					try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
					document.body.removeChild(ta);
					done(ok);
				}
			});
		}

		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				locBoxes.forEach(function (b) { b.checked = false; });
				radios.forEach(function (r) { r.checked = false; });
				ranges.size.value = defaults.size;
				ranges.net.value = defaults.net;
				prev = {};
				if (/backup=/.test(location.hash)) {
					try { history.replaceState(history.state, '', location.href.split('#')[0]); } catch (e) { /* egal */ }
				}
				update(true);
				if (locBoxes[0]) { locBoxes[0].focus(); }
			});
		}

		if (jump) {
			jump.addEventListener('click', function (e) {
				e.preventDefault();
				out.scrollIntoView({ behavior: fx ? 'smooth' : 'auto', block: 'start' });
				try { out.focus({ preventScroll: true }); } catch (err) { out.focus(); }
			});
		}

		update(false);
		root.classList.add('is-ready');
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			update(false);
		});
	});
}());
