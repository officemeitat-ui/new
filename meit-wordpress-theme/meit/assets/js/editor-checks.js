/**
 * ME-IT Baukasten – Editor-Hilfe für Seitenvorlagen: erinnert an offene Platzhalter
 * „[Hier: …]“ (Hinweis oben und im Schritt „Veröffentlichen“) und springt auf Wunsch hin.
 */
(function (wp) {
	'use strict';

	if (!wp || !wp.data || !wp.plugins) {
		return;
	}
	var el = wp.element.createElement;
	var PrePublish = (wp.editor && wp.editor.PluginPrePublishPanel) || (wp.editPost && wp.editPost.PluginPrePublishPanel);
	var RE = /\[Hier:[^\]]*\]/g;
	var NOTICE = 'meit-placeholders';

	function metaFields() {
		return Array.prototype.slice.call(document.querySelectorAll('#meit_page_settings input[type="text"], #meit_page_settings input[type="url"], #meit_page_settings textarea'));
	}

	function count() {
		var content = wp.data.select('core/editor').getEditedPostContent() || '';
		var title = wp.data.select('core/editor').getEditedPostAttribute('title') || '';
		var n = (content.match(RE) || []).length + (title.match(RE) || []).length;
		metaFields().forEach(function (f) {
			n += (String(f.value).match(RE) || []).length;
		});
		return n;
	}

	function attrText(v) {
		if (typeof v === 'string') {
			return v;
		}
		if (v && typeof v.toHTMLString === 'function') {
			return v.toHTMLString();
		}
		if (v && v.constructor && v.constructor !== Object && typeof v.toString === 'function') {
			return String(v);
		}
		return '';
	}

	function jump() {
		var be = wp.data.select('core/block-editor');
		var ids = be.getClientIdsWithDescendants();
		for (var i = 0; i < ids.length; i++) {
			var b = be.getBlock(ids[i]);
			if (!b) {
				continue;
			}
			var attrs = b.attributes || {};
			for (var k in attrs) {
				if (Object.prototype.hasOwnProperty.call(attrs, k) && attrText(attrs[k]).indexOf('[Hier:') !== -1) {
					wp.data.dispatch('core/block-editor').selectBlock(ids[i]);
					var f = document.querySelector('iframe[name="editor-canvas"]');
					var doc = f && f.contentDocument ? f.contentDocument : document;
					var node = doc.querySelector('[data-block="' + ids[i] + '"]');
					if (node) {
						node.scrollIntoView({ block: 'center', behavior: 'smooth' });
					}
					return;
				}
			}
		}
		var field = metaFields().filter(function (x) { return String(x.value).indexOf('[Hier:') !== -1; })[0];
		if (field) {
			var opener = document.querySelector('.edit-post-meta-boxes-main__presenter[aria-expanded="false"], .edit-post-meta-boxes-main__presenter button[aria-expanded="false"]');
			if (opener) {
				opener.click();
			}
			setTimeout(function () {
				field.scrollIntoView({ block: 'center', behavior: 'smooth' });
				field.focus({ preventScroll: true });
			}, 300);
		}
	}

	var last = -1;
	function update() {
		var n = count();
		if (n === last) {
			return;
		}
		last = n;
		var notices = wp.data.dispatch('core/notices');
		if (n > 0) {
			notices.createNotice('warning', 'Noch ' + n + (n === 1 ? ' Platzhalter' : ' Platzhalter') + ' „[Hier: …]“ auf dieser Seite – bitte vor dem Veröffentlichen durch echte Texte ersetzen.', {
				id: NOTICE,
				isDismissible: false,
				actions: [{ label: 'Zum nächsten Platzhalter', onClick: jump }]
			});
		} else {
			notices.removeNotice(NOTICE);
		}
	}

	var timer = 0;
	var lastContent = null;
	wp.data.subscribe(function () {
		var c = wp.data.select('core/editor').getEditedPostContent();
		if (c === lastContent) {
			return;
		}
		lastContent = c;
		clearTimeout(timer);
		timer = setTimeout(update, 900);
	});
	document.addEventListener('input', function (e) {
		if (e.target && e.target.closest && e.target.closest('#meit_page_settings')) {
			clearTimeout(timer);
			timer = setTimeout(update, 900);
		}
	});

	// Neu aus einer Vorlage angelegt: kurzer Hinweis und Adresse aufräumen.
	if (window.URLSearchParams) {
		var q = new URLSearchParams(window.location.search);
		if (q.get('meit_new')) {
			setTimeout(function () {
				wp.data.dispatch('core/notices').createNotice('info', 'Vorlage angelegt. Die markierten Stellen „[Hier: …]“ ersetzen – die große Überschrift oben steht ganz unten im Feld „ME-IT: Seitenkopf & SEO“.', { type: 'snackbar', isDismissible: true });
			}, 1200);
			q.delete('meit_new');
			var s = q.toString();
			try { window.history.replaceState(window.history.state, '', window.location.pathname + (s ? '?' + s : '') + window.location.hash); } catch (err) {}
		}
	}

	if (PrePublish) {
		wp.plugins.registerPlugin('meit-placeholder-check', {
			render: function () {
				var content = wp.data.useSelect(function (select) {
					return select('core/editor').getEditedPostContent();
				}, []);
				var n = content !== null ? count() : 0;
				return el(PrePublish, { title: n ? 'ME-IT: ' + n + ' Platzhalter offen' : 'ME-IT: Texte vollständig', initialOpen: n > 0 },
					n
						? el('div', null,
							el('p', null, 'Auf der Seite stehen noch Stellen „[Hier: …]“. Diese wären nach dem Veröffentlichen für alle sichtbar.'),
							el('button', { type: 'button', className: 'components-button is-secondary', onClick: jump }, 'Zum nächsten Platzhalter')
						)
						: el('p', null, 'Keine Platzhalter mehr gefunden.')
				);
			}
		});
	}
}(window.wp));
