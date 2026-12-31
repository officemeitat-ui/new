/**
 * ME-IT: KI-Assistent und Rückruf-Wunsch.
 *
 * Öffnen über den Kontakt-Button, über Elemente mit data-chat-open / data-callback-open
 * oder über Links auf #ki-assistent bzw. #rueckruf (z. B. ein normaler Button im Editor).
 * Der Verlauf liegt nur in dieser Browser-Sitzung (sessionStorage) und höchstens
 * 2 Stunden auf dem Server; der API-Schlüssel bleibt auf dem Server.
 * Mit Cloudflare Turnstile prüft der Chat einmal beim Beginn eines Gesprächs, ob ein Mensch schreibt.
 */
(function () {
	'use strict';

	var cfg = window.meitChat;
	var doc = document;
	var box = doc.querySelector('[data-meit-assistant]');
	if (!cfg || !box || !window.fetch) { return; }

	var $ = function (sel, ctx) { return (ctx || doc).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };

	var KEY = 'meitChat';
	var store = {
		get: function () { try { return JSON.parse(window.sessionStorage.getItem(KEY)); } catch (e) { return null; } },
		set: function (v) { try { window.sessionStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privater Modus */ } }
	};
	var state = store.get() || {};
	state.consent = !!state.consent;
	state.token = state.token || '';
	state.log = Array.isArray(state.log) ? state.log : [];
	var save = function () { store.set(state); };

	var views = $$('[data-view]', box);
	var logEl = $('[data-chat-log]', box);
	var chipsEl = $('[data-chat-chips]', box);
	var form = $('[data-chat-form]', box);
	var input = form ? $('textarea', form) : null;
	var sendBtn = form ? $('button[type="submit"]', form) : null;
	var foot = $('[data-chat-foot]', box);
	var resetBtn = $('[data-chat-reset]', box);
	var cbForm = $('[data-callback-form]', box);
	var title = $('#meit-assistant-title', box);
	var sub = $('.meit-assistant__title small', box);
	var bodyEl = $('[data-assistant-body]', box);
	var toggle = $('.quick-contact__toggle');
	var busy = false;

	/* ---------- Text sicher formatieren (fett, Listen, Links) ---------- */

	var esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var safeUrl = function (u) {
		return /^(tel:|mailto:)/i.test(u) || /^https:\/\//i.test(u) || /^\/(?!\/)/.test(u) || u.indexOf(cfg.home) === 0;
	};
	var inline = function (s) {
		s = esc(s);
		s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
		s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (m, label, url) {
			url = url.replace(/&amp;/g, '&');
			if (!safeUrl(url)) { return label; }
			var external = /^https:/i.test(url) && url.indexOf(cfg.home) !== 0;
			return '<a href="' + esc(url) + '"' + (external ? ' target="_blank" rel="noopener"' : '') + '>' + label + '</a>';
		});
		return s;
	};
	var format = function (text) {
		var html = '';
		var list = null;
		var para = [];
		var flushPara = function () {
			if (para.length) { html += '<p>' + para.map(inline).join('<br>') + '</p>'; para = []; }
		};
		var flushList = function () {
			if (list) { html += '</' + list + '>'; list = null; }
		};
		String(text).replace(/\r/g, '').split('\n').forEach(function (line) {
			var m = line.match(/^\s*[-*•]\s+(.*)$/);
			var n = line.match(/^\s*\d+[.)]\s+(.*)$/);
			if (m || n) {
				var type = m ? 'ul' : 'ol';
				flushPara();
				if (list !== type) { flushList(); html += '<' + type + '>'; list = type; }
				html += '<li>' + inline((m || n)[1]) + '</li>';
			} else if (!line.trim()) {
				flushPara();
				flushList();
			} else {
				flushList();
				para.push(line.replace(/^#+\s*/, ''));
			}
		});
		flushPara();
		flushList();
		return html;
	};

	/* ---------- Ansichten ---------- */

	var closeQuick = function () {
		var qc = $('[data-quick-contact]');
		if (qc && qc.classList.contains('is-open')) {
			qc.classList.remove('is-open');
			if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
		}
	};

	var show = function (view) {
		views.forEach(function (v) { v.hidden = v.getAttribute('data-view') !== view; });
		var isChat = view === 'chat';
		var mode = view === 'callback' ? 'callback' : 'chat';
		if (form) { form.hidden = !isChat; }
		if (foot) { foot.hidden = !isChat; }
		if (resetBtn) { resetBtn.hidden = !(isChat && state.log.length); }
		title.textContent = title.getAttribute('data-title-' + mode);
		sub.textContent = sub.getAttribute('data-sub-' + mode);
		box.setAttribute('data-mode', view);
		var back = $('[data-back-chat]', box);
		if (back) { back.hidden = !(cfg.chat && state.consent); }
		var withChat = $('[data-with-chat]', box);
		if (withChat) { withChat.hidden = !(state.token && state.log.length); }
		if (view === 'callback' && cbForm && cbForm.classList.contains('is-done') && !box.classList.contains('is-open')) {
			cbForm.classList.remove('is-done');
			$('[data-callback-status]', cbForm).textContent = '';
		}
	};

	var focusView = function (view) {
		if (view === 'chat' && input) {
			try {
				var draft = sessionStorage.getItem('meitChatDraft');
				if (draft) {
					input.value = draft;
					sessionStorage.removeItem('meitChatDraft');
					autosize();
				}
			} catch (e) { /* privat */ }
		}
		window.setTimeout(function () {
			var el = view === 'chat' ? input : (view === 'intro' ? $('[data-chat-consent]', box) : $('input[name="name"]', box));
			if (el) { try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); } }
		}, 80);
	};

	var open = function (view) {
		if (!view) { view = cfg.chat ? 'chat' : 'callback'; }
		if (view === 'chat' && !cfg.chat) { view = 'callback'; }
		if (view === 'chat' && !state.consent) { view = 'intro'; }
		closeQuick();
		show(view);
		box.hidden = false;
		doc.documentElement.classList.add('assistant-open');
		window.requestAnimationFrame(function () { box.classList.add('is-open'); });
		if (view === 'chat') { renderLog(); }
		focusView(view);
	};

	var close = function () {
		box.classList.remove('is-open');
		doc.documentElement.classList.remove('assistant-open');
		window.setTimeout(function () {
			if (!box.classList.contains('is-open')) { box.hidden = true; }
		}, 260);
		if (toggle) { toggle.focus(); }
	};

	/* ---------- Chat ---------- */

	var scrollDown = function () {
		bodyEl.scrollTop = bodyEl.scrollHeight;
	};

	var bubble = function (role, text) {
		var el = doc.createElement('div');
		el.className = 'meit-msg meit-msg--' + role;
		if (role === 'u') {
			el.textContent = text;
		} else {
			el.innerHTML = format(text);
		}
		logEl.appendChild(el);
		return el;
	};

	var renderChips = function () {
		chipsEl.innerHTML = '';
		var hasQuestion = state.log.some(function (m) { return m.r === 'u'; });
		if (hasQuestion || !cfg.suggestions || !cfg.suggestions.length) { chipsEl.hidden = true; return; }
		chipsEl.hidden = false;
		cfg.suggestions.forEach(function (q) {
			var b = doc.createElement('button');
			b.type = 'button';
			b.className = 'meit-chip';
			b.textContent = q;
			b.addEventListener('click', function () { send(q); });
			chipsEl.appendChild(b);
		});
	};

	var renderLog = function () {
		if (!logEl) { return; }
		logEl.innerHTML = '';
		if (cfg.greeting) { bubble('a', cfg.greeting); }
		state.log.forEach(function (m) { bubble(m.r, m.t); });
		renderChips();
		window.requestAnimationFrame(scrollDown);
	};

	var setBusy = function (on) {
		busy = on;
		if (sendBtn) { sendBtn.disabled = on; }
		logEl.setAttribute('aria-busy', on ? 'true' : 'false');
	};

	var post = function (route, data) {
		return window.fetch(cfg.rest + route, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify(data)
		}).then(function (r) {
			if (!r.ok) { throw new Error('HTTP ' + r.status); }
			return r.json();
		});
	};

	/* Cloudflare Turnstile (nur wenn eingerichtet): eine Prüfung pro Gespräch, meist unsichtbar. */
	var chatTsBox = $('[data-chat-ts]', box);
	var chatTs = chatTsBox && window.meitTurnstile ? window.meitTurnstile.widget(chatTsBox, 'chat', {
		interactive: function (on) { if (on) { window.requestAnimationFrame(scrollDown); } }
	}) : null;
	var primeChatTs = function () {
		if (chatTs && !state.token) { chatTs.prime().catch(function () { /* Meldung erst beim Senden */ }); }
	};
	var tsMessage = function (code) {
		var call = '[' + cfg.phone + '](' + cfg.phoneHref + ')';
		return code === 'challenge'
			? 'Die Sicherheitsprüfung von Cloudflare hat Ihren Browser leider nicht bestätigt. Bitte laden Sie die Seite neu und versuchen Sie es noch einmal. Sie können uns auch anrufen: ' + call
			: 'Die Sicherheitsprüfung von Cloudflare ließ sich nicht laden. Vielleicht blockiert ein Werbe- oder Skriptblocker sie. Bitte versuchen Sie es noch einmal oder rufen Sie uns an: ' + call;
	};

	var offline = function () {
		return 'Die Verbindung hat gerade nicht geklappt. Bitte versuchen Sie es noch einmal oder rufen Sie uns an: [' + cfg.phone + '](' + cfg.phoneHref + ')';
	};

	var autosize = function () {
		if (!input) { return; }
		input.style.height = 'auto';
		input.style.height = Math.min(input.scrollHeight, 140) + 'px';
	};

	var send = function (text) {
		text = String(text || '').trim().slice(0, 800);
		if (!text || busy) { return; }
		setBusy(true);
		state.log.push({ r: 'u', t: text });
		save();
		bubble('u', text);
		chipsEl.hidden = true;
		if (input) { input.value = ''; autosize(); }
		if (resetBtn) { resetBtn.hidden = false; }

		var typing = doc.createElement('div');
		typing.className = 'meit-msg meit-msg--a meit-msg--typing';
		typing.innerHTML = '<span></span><span></span><span></span><span class="screen-reader-text">Der Assistent schreibt …</span>';
		logEl.appendChild(typing);
		scrollDown();

		var hp = form ? form.querySelector('[name="website"]') : null;
		var payload = {
			message: text,
			token: state.token,
			page: window.location.pathname,
			website: hp ? hp.value : ''
		};
		var ask = function (retry) {
			// Neues Gespräch: erst die (meist unsichtbare) Prüfung abwarten.
			var needTs = !!chatTs && !payload.token;
			var verify = needTs
				? chatTs.token(25000).then(function (t) { payload.turnstile = t; }, function (err) {
					var er = new Error('turnstile');
					er.ts = (err && err.message) || 'unknown';
					throw er;
				})
				: Promise.resolve();
			return verify.then(function () { return post('chat', payload); }).then(function (res) {
				if (needTs) { chatTs.drop(); }
				// Gespräch auf dem Server abgelaufen oder Prüfung abgelehnt: einmal neu prüfen und nachsenden.
				if (res && res.code === 'turnstile' && chatTs && !retry) {
					payload.token = '';
					delete payload.turnstile;
					return ask(true);
				}
				return res;
			}, function (er) {
				if (needTs) { chatTs.drop(); }
				throw er;
			});
		};
		ask(false).then(function (res) {
			if (res && res.token) { state.token = res.token; }
			if (res && res.code === 'turnstile') { state.token = ''; }
			var reply = res && res.reply ? res.reply : offline();
			var role = res && res.ok ? 'a' : 'e';
			typing.remove();
			state.log.push({ r: role, t: reply });
			save();
			bubble(role, reply);
		}).catch(function (er) {
			typing.remove();
			var t = er && er.ts ? tsMessage(er.ts) : offline();
			state.log.push({ r: 'e', t: t });
			save();
			bubble('e', t);
		}).then(function () {
			setBusy(false);
			scrollDown();
			if (input && box.classList.contains('is-open')) { input.focus(); }
		});
	};

	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			send(input.value);
		});
		input.addEventListener('input', autosize);
		input.addEventListener('focus', primeChatTs);
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
				e.preventDefault();
				send(input.value);
			}
		});
	}

	var consentBtn = $('[data-chat-consent]', box);
	if (consentBtn) {
		consentBtn.addEventListener('click', function () {
			if (!state.consent && window.meitTrack) { window.meitTrack('meit_chat_start'); }
			state.consent = true;
			save();
			primeChatTs();
			show('chat');
			renderLog();
			focusView('chat');
		});
	}

	if (resetBtn) {
		resetBtn.addEventListener('click', function () {
			state.token = '';
			state.log = [];
			save();
			renderLog();
			primeChatTs();
			resetBtn.hidden = true;
			focusView('chat');
		});
	}

	var backBtn = $('[data-back-chat]', box);
	if (backBtn) {
		backBtn.addEventListener('click', function () {
			show('chat');
			renderLog();
			focusView('chat');
		});
	}

	/* ---------- Rückruf ---------- */

	if (cbForm) {
		var status = $('[data-callback-status]', cbForm);
		var submit = $('button[type="submit"]', cbForm);
		// Cloudflare Turnstile (nur wenn eingerichtet): startet, sobald jemand das Formular benutzt.
		var tsBox = $('[data-callback-ts]', cbForm);
		var ts = tsBox && window.meitTurnstile ? window.meitTurnstile.widget(tsBox, 'rueckruf') : null;
		if (ts) {
			var primeTs = function () {
				cbForm.removeEventListener('focusin', primeTs);
				cbForm.removeEventListener('pointerdown', primeTs);
				ts.prime().catch(function () { /* Meldung erst beim Absenden */ });
			};
			cbForm.addEventListener('focusin', primeTs);
			cbForm.addEventListener('pointerdown', primeTs);
		}
		var setError = function (name, msg) {
			var slot = $('[data-error="' + name + '"]', cbForm);
			var field = cbForm.elements[name];
			if (slot) { slot.textContent = msg || ''; slot.hidden = !msg; }
			if (field && field.setAttribute) { field.setAttribute('aria-invalid', msg ? 'true' : 'false'); }
		};
		cbForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var el = cbForm.elements;
			var data = {
				name: el.name.value.trim(),
				tel: el.tel.value.trim(),
				topic: el.topic.value.trim(),
				when: el.when.value,
				consent: el.consent.checked,
				with_chat: !!(el.with_chat && el.with_chat.checked && !$('[data-with-chat]', cbForm).hidden),
				token: state.token,
				page: window.location.pathname,
				website: el.website.value
			};
			var errors = {};
			if (data.name.length < 2) { errors.name = 'Bitte geben Sie Ihren Namen an.'; }
			if (!/^\+?[0-9 ()\/.\-]{6,30}$/.test(data.tel)) { errors.tel = 'Bitte geben Sie eine gültige Telefonnummer an.'; }
			if (!data.consent) { errors.consent = 'Bitte bestätigen Sie die Einwilligung.'; }
			['name', 'tel', 'consent'].forEach(function (k) { setError(k, errors[k]); });
			var first = Object.keys(errors)[0];
			if (first) {
				try { cbForm.elements[first].focus({ preventScroll: true }); } catch (err) { cbForm.elements[first].focus(); }
				return;
			}
			submit.disabled = true;
			status.textContent = 'Wird gesendet …';
			var verify = ts
				? ts.token(25000).then(function (t) { data.turnstile = t; }, function (err) { var er = new Error('turnstile'); er.ts = (err && err.message) || 'unknown'; throw er; })
				: Promise.resolve();
			verify.then(function () { return post('rueckruf', data); }).then(function (res) {
				if (res && res.ok) {
					if (window.meitTrack) { window.meitTrack('generate_lead', { meit_formular: 'rueckruf' }); }
					cbForm.classList.add('is-done');
					status.textContent = res.reply;
					cbForm.reset();
					status.setAttribute('tabindex', '-1');
					try { status.focus({ preventScroll: true }); } catch (err) { status.focus(); }
				} else {
					var errs = (res && res.errors) || {};
					Object.keys(errs).forEach(function (k) { setError(k, errs[k]); });
					status.textContent = (res && res.reply) || '';
					if (ts && !Object.keys(errs).length) { ts.used(); }
				}
			}).catch(function (er) {
				status.textContent = !(er && er.ts)
					? 'Das hat leider nicht geklappt. Bitte rufen Sie uns direkt an: ' + cfg.phone
					: (er.ts === 'challenge'
						? 'Die Sicherheitsprüfung von Cloudflare hat Ihren Browser leider nicht bestätigt. Bitte laden Sie die Seite neu und versuchen Sie es noch einmal. Sie können uns auch direkt anrufen: ' + cfg.phone
						: 'Die Sicherheitsprüfung von Cloudflare ließ sich nicht laden. Vielleicht blockiert ein Werbe- oder Skriptblocker sie. Bitte versuchen Sie es noch einmal oder rufen Sie uns direkt an: ' + cfg.phone);
			}).then(function () {
				submit.disabled = false;
			});
		});
	}

	/* ---------- Öffnen und Schließen ---------- */

	doc.addEventListener('click', function (e) {
		var t = e.target.closest('[data-chat-open], [data-callback-open], a[href$="#ki-assistent"], a[href$="#rueckruf"]');
		if (t) {
			var href = t.getAttribute('href') || '';
			var wantsCallback = t.hasAttribute('data-callback-open') || /#rueckruf$/.test(href);
			if ((wantsCallback && !cfg.callback) || (!wantsCallback && !cfg.chat)) { return; }
			e.preventDefault();
			open(wantsCallback ? 'callback' : 'chat');
			return;
		}
		if (e.target.closest('[data-assistant-close]')) {
			close();
		}
	});

	// Klick auf den runden Kontakt-Button schließt das Fenster, statt die Liste zu öffnen.
	if (toggle) {
		toggle.addEventListener('click', function (e) {
			if (!box.hidden) {
				e.stopImmediatePropagation();
				close();
			}
		}, true);
	}

	doc.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !box.hidden) {
			close();
		}
	});

	var fromHash = function () {
		if (window.location.hash === '#ki-assistent' && cfg.chat) { open('chat'); }
		if (window.location.hash === '#rueckruf' && cfg.callback) { open('callback'); }
	};
	window.addEventListener('hashchange', fromHash);
	fromHash();
}());
