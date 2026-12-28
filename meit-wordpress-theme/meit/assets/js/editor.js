/*!
 * ME-IT Baukasten für den Block-Editor (ohne Build-Schritt).
 * - Panel „ME-IT: Animation & Sichtbarkeit“ an jedem Block
 * - Symbol-Auswahl für Karten
 * - Eigene Blöcke mit Live-Vorschau (serverseitig gerendert)
 */
(function (wp, data) {
	'use strict';
	if (!wp || !wp.blocks || !wp.element) { return; }

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var addFilter = wp.hooks.addFilter;
	var be = wp.blockEditor;
	var c = wp.components;
	var createHOC = wp.compose.createHigherOrderComponent;
	var SSR = wp.serverSideRender;
	var ICONS = (data && data.icons) || [];
	var BASE = (data && data.iconBase) || '';

	var ANIMS = [
		{ label: 'Automatisch (Standard)', value: '' },
		{ label: 'Von unten einblenden', value: 'up' },
		{ label: 'Zoom-in einblenden', value: 'zoom' },
		{ label: 'Nur einblenden', value: 'fade' },
		{ label: 'Von links', value: 'left' },
		{ label: 'Von rechts', value: 'right' },
		{ label: 'Wörter nacheinander (Überschriften)', value: 'words' },
		{ label: 'Enthüllen mit Maske (Bilder)', value: 'mask' },
		{ label: 'Text füllt sich beim Scrollen', value: 'fill' },
		{ label: 'Magnetisch (Buttons, folgt der Maus)', value: 'magnetic' },
		{ label: 'Zoom beim Scrollen', value: 'scroll-zoom' },
		{ label: 'Parallax (schwebt beim Scrollen)', value: 'parallax' },
		{ label: 'Keine Animation', value: 'none' }
	];
	var HIDE = [
		{ label: 'Auf allen Geräten', value: '' },
		{ label: 'Nur Desktop (am Handy ausblenden)', value: 'mobile' },
		{ label: 'Nur Handy (am Desktop ausblenden)', value: 'desktop' }
	];

	function supported(name) {
		return name.indexOf('core/') === 0 || name.indexOf('meit/') === 0;
	}

	/* ---------- Attribute registrieren ---------- */

	addFilter('blocks.registerBlockType', 'meit/attributes', function (settings, name) {
		if (!supported(name)) { return settings; }
		settings.attributes = Object.assign({}, settings.attributes, {
			meitAnim: { type: 'string', default: '' },
			meitDelay: { type: 'number', default: 0 },
			meitHide: { type: 'string', default: '' },
			meitShape: { type: 'string', default: '' },
			meitAb: { type: 'string', default: '' },
			meitBis: { type: 'string', default: '' }
		});
		return settings;
	});

	/* Stichtag: „2027-01-13“ als „13.1.2027“ anzeigen; nur vollständige Datumsangaben übernehmen. */
	function dayLabel(iso) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
		return m ? (parseInt(m[3], 10) + '.' + parseInt(m[2], 10) + '.' + m[1]) : '';
	}
	function cleanDay(v) {
		return /^\d{4}-\d{2}-\d{2}$/.test(v || '') ? v : '';
	}
	function timeLabel(a) {
		var ab = dayLabel(a.meitAb);
		var bis = dayLabel(a.meitBis);
		if (ab && bis) { return 'Sichtbar ' + ab + ' bis ' + bis; }
		if (ab) { return 'Sichtbar ab ' + ab; }
		if (bis) { return 'Sichtbar bis ' + bis; }
		return '';
	}

	var SHAPES = [
		{ label: 'Kein Übergang', value: '' },
		{ label: 'Welle oben', value: 'wave-top' },
		{ label: 'Welle unten', value: 'wave-bottom' },
		{ label: 'Schräge oben', value: 'tilt-top' },
		{ label: 'Schräge unten', value: 'tilt-bottom' },
		{ label: 'Bogen oben', value: 'curve-top' },
		{ label: 'Bogen unten', value: 'curve-bottom' }
	];

	/* ---------- Symbol-Auswahl für Karten ---------- */

	function currentIcon(className) {
		var m = (className || '').match(/(?:^|\s)meit-icon-([a-z0-9-]+)/);
		return m ? m[1] : '';
	}
	function setIcon(className, icon) {
		var cls = (className || '').replace(/(?:^|\s)meit-icon-[a-z0-9-]+/g, '').trim();
		return (icon ? (cls + ' meit-icon-' + icon) : cls).trim() || undefined;
	}

	function IconPicker(props) {
		var active = currentIcon(props.className);
		return el('div', { className: 'meit-icon-picker' },
			el('button', {
				type: 'button',
				className: 'meit-icon-picker__item' + (active === '' ? ' is-active' : ''),
				onClick: function () { props.onChange(setIcon(props.className, '')); },
				title: 'Kein Symbol'
			}, '–'),
			ICONS.map(function (name) {
				return el('button', {
					key: name,
					type: 'button',
					title: name,
					className: 'meit-icon-picker__item' + (active === name ? ' is-active' : ''),
					onClick: function () { props.onChange(setIcon(props.className, name)); }
				}, el('img', { src: BASE + name + '.svg', alt: name, width: 22, height: 22 }));
			})
		);
	}

	/* ---------- Seitenleisten-Panel ---------- */

	var withPanel = createHOC(function (BlockEdit) {
		return function (props) {
			if (!supported(props.name) || !props.isSelected) {
				return el(BlockEdit, props);
			}
			var a = props.attributes;
			var set = props.setAttributes;
			var isCard = props.name === 'core/group' && /is-style-card/.test(a.className || '');
			var showDelay = a.meitAnim && ['none', 'scroll-zoom', 'parallax'].indexOf(a.meitAnim) === -1;

			return el(Fragment, null,
				el(BlockEdit, props),
				el(be.InspectorControls, null,
					isCard && el(c.PanelBody, { title: 'ME-IT: Symbol der Karte', initialOpen: true },
						el(IconPicker, {
							className: a.className,
							onChange: function (cls) { set({ className: cls }); }
						})
					),
					el(c.PanelBody, { title: 'ME-IT: Animation & Sichtbarkeit', initialOpen: false },
						el(c.SelectControl, {
							label: 'Animation',
							help: 'Wird beim Scrollen abgespielt. Bei „Bewegung reduzieren“ im System automatisch aus.',
							value: a.meitAnim || '',
							options: ANIMS,
							onChange: function (v) { set({ meitAnim: v }); }
						}),
						showDelay && el(c.RangeControl, {
							label: 'Verzögerung (Millisekunden)',
							min: 0,
							max: 1500,
							step: 50,
							value: a.meitDelay || 0,
							onChange: function (v) { set({ meitDelay: v || 0 }); }
						}),
						el(c.SelectControl, {
							label: 'Anzeigen',
							value: a.meitHide || '',
							options: HIDE,
							onChange: function (v) { set({ meitHide: v }); }
						}),
						el(c.TextControl, {
							label: 'Anzeigen ab (Datum)',
							type: 'date',
							value: a.meitAb || '',
							onChange: function (v) { set({ meitAb: cleanDay(v) }); }
						}),
						el(c.TextControl, {
							label: 'Anzeigen bis einschließlich (Datum)',
							type: 'date',
							help: 'Stichtag: Der Block erscheint auf der Website nur in diesem Zeitraum – zum Beispiel eine Fassung „bis 12.1.“ und eine zweite „ab 13.1.“. Leer lassen = immer. Im Editor bleibt er immer sichtbar.',
							value: a.meitBis || '',
							onChange: function (v) { set({ meitBis: cleanDay(v) }); }
						}),
						a.meitAb && a.meitBis && a.meitAb > a.meitBis && el(c.Notice, { status: 'warning', isDismissible: false },
							'„Anzeigen ab“ liegt nach „Anzeigen bis“ – so wird der Block nie angezeigt.'
						),
						props.name === 'core/group' && el(c.SelectControl, {
							label: 'Übergang zur Nachbar-Sektion (Form)',
							help: 'Welle, Schräge oder Bogen – die Farbe passt sich der angrenzenden Sektion an.',
							value: a.meitShape || '',
							options: SHAPES,
							onChange: function (v) { set({ meitShape: v }); }
						})
					)
				)
			);
		};
	}, 'withMeitPanel');
	addFilter('editor.BlockEdit', 'meit/panel', withPanel);

	/* Kennzeichnung im Editor: kleines Etikett mit der gewählten Animation/Sichtbarkeit */
	var withBadge = createHOC(function (BlockListBlock) {
		return function (props) {
			var a = props.attributes || {};
			var zeit = timeLabel(a);
			if (!supported(props.name) || (!a.meitAnim && !a.meitHide && !zeit)) {
				return el(BlockListBlock, props);
			}
			var wrapperProps = Object.assign({}, props.wrapperProps, {
				'data-meit-anim': a.meitAnim || '',
				'data-meit-hide': a.meitHide || ''
			});
			if (zeit) {
				wrapperProps['data-meit-zeit'] = zeit;
			}
			return el(BlockListBlock, Object.assign({}, props, { wrapperProps: wrapperProps }));
		};
	}, 'withMeitBadge');
	addFilter('editor.BlockListBlock', 'meit/badge', withBadge);

	/* ---------- Eigene Blöcke ---------- */

	function dynamicBlock(name, title, icon, description, attributes, controls, supports) {
		wp.blocks.registerBlockType(name, {
			apiVersion: 2,
			title: title,
			icon: icon,
			category: 'meit',
			description: description,
			attributes: attributes,
			supports: supports || { html: false, align: ['wide'] },
			edit: function (props) {
				var blockProps = be.useBlockProps();
				return el(Fragment, null,
					controls && el(be.InspectorControls, null,
						el(c.PanelBody, { title: 'Einstellungen', initialOpen: true }, controls(props))
					),
					el('div', blockProps, el(SSR, { block: name, attributes: props.attributes }))
				);
			},
			save: function () { return null; }
		});
	}

	dynamicBlock('meit/ansprechpartner', 'Ansprechpartner (Foto & Kontakt)', 'businessperson',
		'Foto, Name, persönlicher Satz, Telefon und E-Mail – schafft Vertrauen.',
		{ text: { type: 'string', default: 'Bei ME-IT sprechen Sie nicht mit einer Hotline, sondern mit mir. Ich kenne Ihre IT, weil ich sie selbst eingerichtet habe.' } },
		function (props) {
			return el(c.TextareaControl, {
				label: 'Persönlicher Satz',
				value: props.attributes.text,
				onChange: function (v) { props.setAttributes({ text: v }); }
			});
		});

	dynamicBlock('meit/kontakt', 'Kontaktkarte', 'phone',
		'Telefon, E-Mail, Adresse und Öffnungszeiten aus den Firmendaten (Customizer).',
		{ titel: { type: 'string', default: 'So erreichen Sie uns' } },
		function (props) {
			return el(c.TextControl, {
				label: 'Überschrift',
				value: props.attributes.titel,
				onChange: function (v) { props.setAttributes({ titel: v }); }
			});
		});

	dynamicBlock('meit/formular', 'Kontaktformular', 'email',
		'Zeigt das Contact-Form-7-Formular (oder E-Mail/Telefon, wenn kein Formular-Plugin aktiv ist).', {}, null);

	dynamicBlock('meit/google', 'Google-Bewertungen', 'location-alt',
		'Buttons „Bewertungen auf Google“ und „Bewertung schreiben“ – Links im Customizer eintragen.', {}, null);

	dynamicBlock('meit/impressum', 'Impressum-Angaben', 'id',
		'Pflichtangaben nach § 5 ECG, § 63 GewO und § 25 MedienG aus den Firmendaten im Customizer.', {}, null);

	dynamicBlock('meit/urheberrecht', 'Urheberrecht und Nutzungsrechte', 'shield',
		'Fürs Impressum: was mit Texten, Schaubildern und Fotos erlaubt ist und was nicht. Ist im Customizer „KI-Training untersagen“ gesetzt, steht der Nutzungsvorbehalt automatisch dabei.',
		{ stufe: { type: 'number', default: 3 } },
		function (props) {
			return el(c.SelectControl, {
				label: 'Überschrift',
				value: String(props.attributes.stufe),
				options: [{ label: 'Zwischenüberschrift (H3)', value: '3' }, { label: 'Abschnittsüberschrift (H2)', value: '2' }],
				onChange: function (v) { props.setAttributes({ stufe: parseInt(v, 10) === 2 ? 2 : 3 }); }
			});
		});

	dynamicBlock('meit/datenschutz-technik', 'Datenschutz: Technik dieser Website', 'privacy',
		'Für die Datenschutzerklärung: was diese Website technisch tut (Schriften, Speicher im Browser, Karten, Formulare, Selbsttests, Chat, Spam-Schutz). Bleibt von selbst aktuell – Absätze zu Chat, Rückruf, WhatsApp und Spam-Schutz erscheinen nur, solange die Funktion eingeschaltet ist.',
		{ stufe: { type: 'number', default: 3 } },
		function (props) {
			return el(c.SelectControl, {
				label: 'Überschrift',
				value: String(props.attributes.stufe),
				options: [{ label: 'Zwischenüberschrift (H3)', value: '3' }, { label: 'Abschnittsüberschrift (H2)', value: '2' }],
				onChange: function (v) { props.setAttributes({ stufe: parseInt(v, 10) === 2 ? 2 : 3 }); }
			});
		});

	dynamicBlock('meit/leistungsliste', 'Leistungsliste groß (mit Bildvorschau)', 'list-view',
		'Große Zeilen mit Nummer, Titel und Kurztext. Am Computer folgt ein Vorschaubild der Maus, am Handy steht ein kleines Bild daneben. Bilder = Beitragsbilder der Seiten.',
		{ slugs: { type: 'string', default: '' } },
		function (props) {
			return el(c.TextareaControl, {
				label: 'Seiten (Titelform/Slugs, mit Komma getrennt)',
				help: 'Leer = Standardauswahl. Beispiele: edr-mdr-soc, securepoint-firewall-it-security, cloud-backup-disaster-recovery, windows-server-office-365, ki-im-betrieb, netzwerk-wlan-loesungen, virtualisierung, voip-video-kommunikation, hardware-verkauf, drucker-plotter-service-hallein-salzburg, it-risikoanalyse-fuer-unternehmen, it-fuer-ordinationen, neugruender, pc-laptop-service',
				value: props.attributes.slugs,
				onChange: function (v) { props.setAttributes({ slugs: v }); }
			});
		});

	dynamicBlock('meit/einzugsgebiet', 'Einzugsgebiet-Karte', 'location-alt',
		'Gezeichnete Karte mit den Orten rund um Hallein, Entfernungsringen und der Salzach – dazu eine Liste mit der Luftlinie. Ohne Google, ohne Cookies.',
		{
			title: { type: 'string', default: '' },
			note: { type: 'string', default: '' }
		},
		function (props) {
			return el(Fragment, null,
				el(c.TextControl, {
					label: 'Überschrift der Liste (leer = „Unser Einzugsgebiet“)',
					value: props.attributes.title,
					onChange: function (v) { props.setAttributes({ title: v }); }
				}),
				el(c.TextareaControl, {
					label: 'Hinweis unter der Liste (leer = Standardtext)',
					value: props.attributes.note,
					onChange: function (v) { props.setAttributes({ note: v }); }
				})
			);
		});

	dynamicBlock('meit/ratgeber', 'Ratgeber-Artikel', 'welcome-learn-more',
		'Die neuesten Ratgeber-Artikel als Karten – auf Wunsch nur aus einem Thema. Ohne veröffentlichte Artikel bleibt der Block auf der Website unsichtbar.',
		{
			count: { type: 'number', default: 3 },
			category: { type: 'string', default: '' },
			title: { type: 'string', default: '' },
			eyebrow: { type: 'string', default: '' },
			link: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			return el(Fragment, null,
				el(c.RangeControl, {
					label: 'Anzahl Artikel', min: 1, max: 12, value: a.count,
					onChange: function (v) { props.setAttributes({ count: v || 3 }); }
				}),
				el(c.TextControl, {
					label: 'Nur Thema (Titelform der Kategorie, z. B. it-sicherheit – leer = alle)',
					value: a.category,
					onChange: function (v) { props.setAttributes({ category: v }); }
				}),
				el(c.TextControl, {
					label: 'Überschrift (leer = keine, <em>…</em> für Türkis)',
					value: a.title,
					onChange: function (v) { props.setAttributes({ title: v }); }
				}),
				el(c.TextControl, {
					label: 'Kleine Zeile über der Überschrift',
					value: a.eyebrow,
					onChange: function (v) { props.setAttributes({ eyebrow: v }); }
				}),
				el(c.ToggleControl, {
					label: 'Link „Alle Artikel“ anzeigen',
					checked: !!a.link,
					onChange: function (v) { props.setAttributes({ link: v }); }
				})
			);
		});

	dynamicBlock('meit/lexikon', 'IT-Lexikon (A–Z)', 'book-alt',
		'Alle Begriffe aus dem IT-Lexikon mit A–Z-Leiste und Suchfeld. Die Begriffe selbst bearbeiten Sie links im Menü unter „IT-Lexikon“.',
		{ search: { type: 'boolean', default: true } },
		function (props) {
			return el(c.ToggleControl, {
				label: 'Suchfeld anzeigen',
				checked: !!props.attributes.search,
				onChange: function (v) { props.setAttributes({ search: v }); }
			});
		});

	dynamicBlock('meit/ausfallrechner', 'Ausfallkosten-Rechner', 'calculator',
		'Interaktiver Rechner: Was kostet ein IT-Ausfall? Schieberegler für Mitarbeitende, Dauer, Personalkosten und Umsatz – das Ergebnis rechnet live mit.',
		{
			title: { type: 'string', default: 'Was kostet eine Stunde Stillstand?' },
			intro: { type: 'string', default: 'Rechnen Sie es für Ihren Betrieb grob durch: Wie viele Leute können nicht arbeiten, wie lange, und was kostet Sie eine Arbeitsstunde? Die Werte bleiben in Ihrem Browser.' },
			level: { type: 'number', default: 2 },
			people: { type: 'number', default: 10 },
			hours: { type: 'number', default: 4 },
			rate: { type: 'number', default: 40 },
			revenue: { type: 'number', default: 0 },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.RangeControl, { label: 'Startwert: Mitarbeitende', min: 1, max: 100, value: a.people, onChange: set('people') }),
				el(c.SelectControl, {
					label: 'Startwert: Dauer', value: String(a.hours),
					options: [0.5, 1, 2, 3, 4, 6, 8, 16, 24, 40].map(function (h) { return { label: h < 1 ? '30 Minuten' : h + ' Stunden', value: String(h) }; }),
					onChange: function (v) { props.setAttributes({ hours: parseFloat(v) }); }
				}),
				el(c.RangeControl, { label: 'Startwert: Personalkosten pro Stunde (€)', min: 15, max: 120, step: 5, value: a.rate, onChange: set('rate') }),
				el(c.RangeControl, { label: 'Startwert: Umsatz pro Stunde (€, 0 = aus)', min: 0, max: 5000, step: 50, value: a.revenue, onChange: set('revenue') }),
				el(c.ToggleControl, { label: 'Button „Ausfallrisiko prüfen lassen“', checked: !!a.cta, onChange: set('cta') })
			);
		});

	dynamicBlock('meit/phishing-test', 'Phishing-Test', 'email-alt',
		'Quiz mit neun nachgebauten Mails und SMS: echt oder Phishing? Danach werden die Warnzeichen in der Nachricht markiert und erklärt.',
		{
			title: { type: 'string', default: 'Echt oder Falle?' },
			intro: { type: 'string', default: 'Neun Nachrichten, wie sie täglich in Postfächern landen. Entscheiden Sie bei jeder: echt oder Phishing? Danach sehen Sie, woran man es erkennt.' },
			level: { type: 'number', default: 2 },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Button „Schulung für Ihr Team anfragen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Die Nachrichten stehen in inc/phishing.php und lassen sich über den Filter meit_phishing_items anpassen.')
			);
		});

	dynamicBlock('meit/passwort-check', 'Passwort-Check', 'lock',
		'Besucher testen, wie lange ein Passwort zum Knacken bräuchte, und erzeugen sichere Passphrasen. Alles bleibt im Browser.',
		{
			title: { type: 'string', default: 'Wie sicher ist Ihr Passwort?' },
			intro: { type: 'string', default: 'Tippen Sie ein Passwort ein und sehen Sie sofort, wie lange ein Angreifer bräuchte, um es zu knacken, und was es stärker macht.' },
			level: { type: 'number', default: 2 },
			generator: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Passphrasen-Generator anzeigen', checked: !!a.generator, onChange: set('generator') })
			);
		});

	dynamicBlock('meit/nis2-check', 'NIS2-Check', 'clipboard',
		'Fällt der Betrieb unter das NISG 2026? Fragt Branche und Größe ab und zeigt Einstufung, Fristen, Mindestmaßnahmen und Meldepflichten.',
		{
			title: { type: 'string', default: 'Fällt Ihr Betrieb unter NIS2?' },
			intro: { type: 'string', default: 'Drei kurze Fragen zu Branche und Größe. Danach wissen Sie, wie das NISG 2026 Ihren Betrieb voraussichtlich einstuft und welche Pflichten und Fristen gelten.' },
			level: { type: 'number', default: 2 },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Button „Technische Umsetzung besprechen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Branchen und Regeln stehen in inc/nis2.php (Filter meit_nis2_sectors). Fristen und Texte bitte bei Gesetzesänderungen prüfen.')
			);
		});

	dynamicBlock('meit/mailcheck', 'E-Mail-Check', 'email',
		'Prüft SPF, DKIM und DMARC einer Domain: Kann man die Absenderadresse fälschen? Mit verständlicher Erklärung und Lösungsvorschlag.',
		{
			title: { type: 'string', default: 'Wie gut ist Ihre E-Mail-Domain gegen Fälschung geschützt?' },
			intro: { type: 'string', default: 'Geben Sie Ihre Domain oder E-Mail-Adresse ein. Der Check liest die öffentlichen DNS-Einträge für SPF, DKIM und DMARC und sagt Ihnen in einfachen Worten, was passt und was fehlt.' },
			level: { type: 'number', default: 2 },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Button „Einrichtung anfragen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Die Prüfung liest öffentliche DNS-Einträge am Server. Die Vorschau im Editor zeigt nur das Formular – testen Sie den Check auf der Seite selbst.')
			);
		});

	dynamicBlock('meit/webcheck', 'Website-Check', 'admin-site-alt3',
		'Prüft eine Website von außen: HTTPS und Zertifikat, Weiterleitung, HSTS, Schutz-Header und sichtbare Software-Versionen – mit Erklärung und Lösung.',
		{
			title: { type: 'string', default: 'Wie sicher ist Ihre Website eingerichtet?' },
			intro: { type: 'string', default: 'Geben Sie die Adresse Ihrer Website ein. Der Check ruft die Startseite ab wie ein Browser und prüft Verschlüsselung, Zertifikat, Weiterleitung und Schutz-Header. Das Ergebnis wird in einfachen Worten erklärt.' },
			level: { type: 'number', default: 2 },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Button „Hilfe anfragen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Die Prüfung ruft die Startseite der eingegebenen Website vom Server aus ab. Die Vorschau im Editor zeigt nur das Formular – testen Sie den Check auf der Seite selbst.')
			);
		});

	dynamicBlock('meit/backup', 'Backup-Check', 'backup',
		'Besucher haken an, wo ihre Sicherungen liegen, und beantworten ein paar kurze Fragen. Ergebnis: 3-2-1-1-0-Regel, vier Ernstfälle (Defekt, Verschlüsselungstrojaner, Brand, spät bemerkter Fehler), Dauer der Wiederherstellung und Empfehlungen.',
		{
			title: { type: 'string', default: 'Wären Ihre Daten morgen wieder da?' },
			intro: { type: 'string', default: 'Haken Sie an, wo Ihre Sicherungen liegen, und beantworten Sie ein paar kurze Fragen. Sie sehen sofort, welche Ernstfälle Ihre Datensicherung übersteht und wie lange das Zurückholen dauert.' },
			level: { type: 'number', default: 2 },
			m365: { type: 'boolean', default: true },
			table: { type: 'boolean', default: true },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Frage zu Microsoft 365', help: 'Für Privatkunden-Seiten ausschalten.', checked: !!a.m365, onChange: set('m365') }),
				el(c.ToggleControl, { label: 'Tabelle „Wie lange dauert das Zurückholen?“', checked: !!a.table, onChange: set('table') }),
				el(c.ToggleControl, { label: 'Kasten „Backup-Prüfung anfragen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Der Check läuft im Browser der Besucher – testen Sie ihn auf der Seite selbst. Es wird nichts übertragen oder gespeichert.')
			);
		});

	dynamicBlock('meit/cyber-check', 'Cyberversicherungs-Check', 'clipboard',
		'Zwölf typische Fragen aus dem Risiko-Fragebogen der Versicherer (Zwei-Faktor, Backup, Updates, EDR, Notfallplan …). Die Auswertung läuft beim Ausfüllen mit und zeigt die offenen Punkte vor dem Antrag – mit Drucken als Checkliste.',
		{
			title: { type: 'string', default: 'Bereit für den Fragebogen der Versicherung?' },
			intro: { type: 'string', default: 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie vor dem Antrag klären sollten.' },
			partner: { type: 'boolean', default: true },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Kasten „Wir kennen eine gute Cyberversicherung“', help: 'Nennt auf Nachfrage nur einen Kontakt – ME-IT vermittelt keine Versicherungen.', checked: !!a.partner, onChange: set('partner') }),
				el('p', { className: 'components-base-control__help' }, 'Der Check läuft im Browser der Besucher – es wird nichts übertragen oder gespeichert. Die Fragen sind in inc/cyber.php hinterlegt (Filter meit_cyber_groups).')
			);
		});

	dynamicBlock('meit/m365-check', 'Microsoft-365-Check', 'cloud',
		'Zwölf Fragen zu den Einstellungen in Microsoft 365, die jeder Betrieb prüfen sollte (Zwei-Faktor, Sicherheitsstandards, Admin-Konten, Weiterleitung, Freigaben, Sicherung …). Die Auswertung läuft beim Ausfüllen mit – mit Drucken als Checkliste.',
		{
			title: { type: 'string', default: 'Wie gut ist Ihr Microsoft 365 abgesichert?' },
			intro: { type: 'string', default: 'Zwölf Fragen zu den Einstellungen, die jeder Betrieb in Microsoft 365 prüfen sollte. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.' },
			guide: { type: 'boolean', default: true },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.ToggleControl, { label: 'Kasten „Alle Einstellungen erklärt“', help: 'Verweist auf den Ratgeber „Microsoft 365 absichern“ – erscheint nur, wenn der Artikel veröffentlicht ist.', checked: !!a.guide, onChange: set('guide') }),
				el('p', { className: 'components-base-control__help' }, 'Der Check läuft im Browser der Besucher – es wird nichts übertragen oder gespeichert. Die Fragen sind in inc/m365.php hinterlegt (Filter meit_m365_groups).')
			);
		});

	dynamicBlock('meit/netz-check', 'Netzwerk- & WLAN-Check', 'networking',
		'Zwölf Fragen zu Router, Firewall und WLAN (Werkspasswort, Updates, WPA3, WPS, Gäste-WLAN, eigenes Netz für Geräte, VPN statt offenem Remotedesktop …). Die Auswertung läuft beim Ausfüllen mit – mit Drucken als Checkliste.',
		{
			title: { type: 'string', default: 'Wie sicher ist Ihr Netzwerk?' },
			intro: { type: 'string', default: 'Zwölf Fragen zu Router, Firewall und WLAN. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.' },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el('p', { className: 'components-base-control__help' }, 'Der Check läuft im Browser der Besucher – es wird nichts übertragen oder gespeichert. Die Fragen sind in inc/netzwerk.php hinterlegt (Filter meit_netz_groups).')
			);
		});

	dynamicBlock('meit/sicherheitsprofil', 'Sicherheitsprofil (alle Tests)', 'shield',
		'Zeigt die Ergebnisse aller Selbsttests zusammen: Stand je Test, Gesamtbild, nächste Schritte, Drucken und „Mit ME-IT besprechen“. Gemerkt wird nur auf Wunsch der Besucher und nur in deren Browser.',
		{
			title: { type: 'string', default: 'Ihr Sicherheitsprofil' },
			intro: { type: 'string', default: 'Alle Ihre Selbsttests auf einen Blick: wo es passt, wo es hakt und was zuerst drankommt. Das Profil entsteht nur, wenn Sie bei einem Test „Im Profil merken“ wählen. Es liegt nur in Ihrem Browser.' },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el('p', { className: 'components-base-control__help' }, 'Die Tests bieten „Im Profil merken“ nur an, wenn dieser Block auf der Seite „IT-Sicherheit selbst testen“ steht (Filter meit_profil_page für eine andere Seite). Das Profil liegt nur im Browser der Besucher – im Editor sehen Sie den leeren Zustand.')
			);
		});

	dynamicBlock('meit/scroll-story', 'Scroll-Story (Grafik bleibt stehen)', 'video-alt3',
		'Eine Grafik bleibt beim Scrollen stehen, daneben ziehen die Schritte vorbei – die Grafik zeigt jeweils, was gerade passiert. Szene „Angriff stoppen“: Alarm, Prüfung im SOC, Isolieren, Wiederherstellen, Bericht.',
		{
			scene: { type: 'string', default: 'mdr' },
			eyebrow: { type: 'string', default: 'Im Ernstfall' },
			title: { type: 'string', default: 'Was passiert bei einem Angriff um 2 Uhr nachts?' },
			intro: { type: 'string', default: 'Ein Mitarbeiter hat am Abend auf einen Link geklickt. In der Nacht startet auf seinem Laptop ein verdächtiges Skript. So läuft es mit MDR:' },
			note: { type: 'string', default: '' },
			steps: { type: 'string', default: [
				'Erkennen | Der EDR-Sensor meldet ungewöhnliches Verhalten: ein Skript, das Zugangsdaten ausliest und sich im Netzwerk umsieht.',
				'Bewerten | Security-Analysten prüfen den Alarm im Kontext: echter Angriff oder harmlose Software? Fehlalarme werden aussortiert.',
				'Eindämmen | Auch mitten in der Nacht wird das Gerät vom Netzwerk isoliert, der Prozess gestoppt und betroffene Konten werden gesperrt.',
				'Bereinigen & wiederherstellen | ME-IT entfernt die Ursache, setzt Passwörter zurück und stellt bei Bedarf aus dem Backup wieder her.',
				'Berichten & verbessern | Sie erhalten einen verständlichen Bericht: was passiert ist, was getan wurde und wie es künftig verhindert wird.'
			].join('\n') }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.SelectControl, {
					label: 'Szene (Grafik)', value: a.scene,
					options: [{ label: 'Angriff stoppen (EDR, MDR, SOC)', value: 'mdr' }],
					onChange: set('scene')
				}),
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.TextareaControl, {
					label: 'Schritte', rows: 8, value: a.steps,
					help: 'Eine Zeile pro Schritt: Titel | Text. Die Grafik hat 5 Zustände – ab dem 6. Schritt bleibt sie beim letzten. Erlaubt: <strong>, <em>, Links.',
					onChange: set('steps')
				}),
				el(c.TextareaControl, { label: 'Hinweis unter den Schritten (optional)', value: a.note, onChange: set('note') })
			);
		});

	dynamicBlock('meit/logo-szene', 'Logo-Szene (3D-Partikel beim Scrollen)', 'admin-site-alt3',
		'Das ME-IT-Logo als 3D-Wolke aus Partikeln: Beim Scrollen wird es zu Schild, Globus und Person und am Ende wieder zum Logo – passend zu „sicher | innovativ | persönlich“. Die Partikel weichen der Maus aus. Ohne Effekte steht das Logo als Bild über drei Karten.',
		{
			eyebrow: { type: 'string', default: 'Wofür ME-IT steht' },
			title: { type: 'string', default: 'Sicher, innovativ, persönlich' },
			intro: { type: 'string', default: 'Drei Wörter stehen in unserem Logo. Das bedeuten sie im Alltag Ihres Betriebs:' },
			steps: { type: 'string', default: [
				'Sicher | Firewall, Virenschutz bzw. EDR, Zwei-Faktor-Anmeldung und Backups greifen ineinander. Sicherungen werden nicht nur gemacht, sondern regelmäßig zurückgespielt und geprüft.',
				'Innovativ | Microsoft 365, Cloud-Backup, Virtualisierung und EDR mit 24/7-Überwachung durch ein Security Operations Center: moderne Technik dort, wo sie Ihrem Betrieb nützt. Wir setzen dabei auf bewährte Hersteller statt auf Experimente.',
				'Persönlich | IT-Betreuung direkt aus Hallein: Vieles lösen wir sofort per Fernwartung, die Sie selbst freigeben. Muss es vor Ort sein, sind die Wege im Tennengau kurz.'
			].join('\n') },
			outro: { type: 'string', default: '' },
			btnText: { type: 'string', default: '' },
			btnUrl: { type: 'string', default: '' },
			align: { type: 'string', default: 'full' }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift (dazu zeigt sich das Logo)', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.TextareaControl, {
					label: 'Drei Zeilen', rows: 8, value: a.steps,
					help: 'Eine Zeile pro Bild: Titel | Text. Zeile 1 = Schild, Zeile 2 = Globus, Zeile 3 = Person. Erlaubt: <strong>, <em>, Links.',
					onChange: set('steps')
				}),
				el(c.TextareaControl, { label: 'Schlusssatz (optional, erscheint beim Logo am Ende)', value: a.outro, onChange: set('outro') }),
				el(c.TextControl, { label: 'Knopf-Text (optional)', value: a.btnText, onChange: set('btnText') }),
				el(c.TextControl, { label: 'Knopf-Link', value: a.btnUrl, onChange: set('btnUrl') })
			);
		},
		{ html: false, align: ['full'] });

	dynamicBlock('meit/logo-video', 'Logo-Video (animiertes ME-IT-Logo)', 'format-video',
		'Das animierte ME-IT-Logo der bisherigen Startseite. Welches Video, legen Sie im Customizer unter „ME-IT SEO & Effekte“ → „Logo-Video“ fest (leer: das neueste Video der Mediathek mit „logo“ im Titel). Spielt ohne Ton, sobald es ins Bild kommt; im Editor und bei „Animationen aus“ steht das Logo als Bild da.',
		{
			loop: { type: 'boolean', default: false },
			frame: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			return el(Fragment, null,
				el(c.ToggleControl, {
					label: 'Endlos wiederholen', checked: !!a.loop,
					help: a.loop ? 'Läuft in Schleife, mit Knopf zum Anhalten.' : 'Spielt einmal und bleibt auf dem fertigen Logo stehen. Kommt es wieder ins Bild, spielt es noch einmal.',
					onChange: function (v) { props.setAttributes({ loop: v }); }
				}),
				el(c.ToggleControl, {
					label: 'Türkiser Rahmen (wie auf der bisherigen meit.at)', checked: a.frame !== false,
					onChange: function (v) { props.setAttributes({ frame: v }); }
				})
			);
		},
		{ html: false });

	/* ---------- Erlebnis-Bausteine (inc/erlebnis.php) ---------- */

	var setter = function (props) { return function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; }; };

	dynamicBlock('meit/wegweiser', 'Satz-Wegweiser', 'location',
		'Ein Satz zum Ausfüllen: „Ich suche IT-Hilfe für … und brauche …“. Darunter erscheint sofort die passende Seite (bzw. die Telefonnummer bei „schneller Hilfe“). Ziele kommen automatisch aus den Seiten.',
		{
			eyebrow: { type: 'string', default: '' },
			title: { type: 'string', default: 'Wobei dürfen wir helfen?' },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes, set = setter(props);
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') })
			);
		});

	dynamicBlock('meit/schutzschichten', 'Schutzschichten-Ring', 'shield',
		'Ringe um „Ihre Daten“: Menschen, Netzwerk, Konten, Geräte, Datensicherung. Ein Klick auf eine Schicht zeigt Gefahr, Abhilfe und passende Seiten. Die Ringe zeichnen sich beim Scrollen.',
		{
			eyebrow: { type: 'string', default: '' },
			title: { type: 'string', default: 'Fünf Schichten zwischen Angreifern und Ihren Daten' },
			intro: { type: 'string', default: 'Kein einzelnes Produkt schützt alles. Sicher wird es erst, wenn mehrere Schichten zusammenspielen: Fällt eine aus, hält die nächste. Tippen Sie auf eine Schicht.' },
			layers: { type: 'string', default: '' },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes, set = setter(props);
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.TextareaControl, {
					label: 'Schichten (optional)', rows: 8, value: a.layers,
					help: 'Leer = Standard aus dem IT-Sicherheits-Check. Eine Zeile pro Ring, von außen nach innen: Titel | Gefahr | Was hilft | Leistungsseite (Slug) | Selbsttest (Slug). Höchstens 6.',
					onChange: set('layers')
				})
			);
		});

	dynamicBlock('meit/rundum', 'Rundum-Kreis (alles aus einer Hand)', 'admin-site',
		'Leistungen kreisen langsam um das ME-IT-Logo – jede Blase führt zur passenden Seite. Hält bei Maus oder Fokus an, am Handy als Raster.',
		{
			eyebrow: { type: 'string', default: '' },
			title: { type: 'string', default: 'Was ME-IT für Sie übernimmt' },
			intro: { type: 'string', default: 'Von Microsoft 365 und IT-Sicherheit über Backup, Server und Netzwerk bis zur Telefonanlage und der passenden Hardware.' },
			center: { type: 'string', default: 'Ein Ansprechpartner' },
			items: { type: 'string', default: '' },
			btnText: { type: 'string', default: 'Alle Dienstleistungen' },
			btnUrl: { type: 'string', default: '' },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes, set = setter(props);
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.TextControl, { label: 'Text in der Mitte', value: a.center, onChange: set('center') }),
				el(c.TextareaControl, {
					label: 'Blasen (optional)', rows: 8, value: a.items,
					help: 'Leer = Standard. Eine Zeile pro Blase: Beschriftung | Seite (Slug oder Adresse) | Symbol (z. B. shield, backup, cloud, network, phone, laptop, printer, radar). Höchstens 10.',
					onChange: set('items')
				}),
				el(c.TextControl, { label: 'Knopf-Text', value: a.btnText, onChange: set('btnText') }),
				el(c.TextControl, { label: 'Knopf-Link (leer = Dienstleistungen)', value: a.btnUrl, onChange: set('btnUrl') })
			);
		});

	dynamicBlock('meit/wort-der-woche', 'IT-Wort der Woche', 'format-quote',
		'Jede Kalenderwoche ein anderes IT-Wort – mit Augenzwinkern erklärt und einem ernsten Tipp samt Link. Besucher können mit „Noch eins“ weiterblättern.',
		{
			eyebrow: { type: 'string', default: 'IT-Wort der Woche' },
			words: { type: 'string', default: '' },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes, set = setter(props);
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextareaControl, {
					label: 'Wörter (optional)', rows: 10, value: a.words,
					help: 'Leer = Standardliste. Eine Zeile pro Wort: Wort | Silben | Artikel | Augenzwinkern | Im Ernst | Seite (Slug oder Adresse) | Linktext. Die Reihenfolge wechselt jede Woche automatisch.',
					onChange: set('words')
				})
			);
		});

	dynamicBlock('meit/kundengeschichte', 'Kundengeschichte', 'testimonial',
		'Ein echter Fall: Ausgangslage → was wir gemacht haben → Ergebnis, dazu ein Zitat. Erscheint erst, wenn Kunde, Ausgangslage, Lösung und Ergebnis ausgefüllt sind und der Kunde zugestimmt hat.',
		{
			eyebrow: { type: 'string', default: 'Aus der Praxis' },
			title: { type: 'string', default: '' },
			kunde: { type: 'string', default: '' },
			branche: { type: 'string', default: '' },
			vorher: { type: 'string', default: '' },
			loesung: { type: 'string', default: '' },
			ergebnis: { type: 'string', default: '' },
			zitat: { type: 'string', default: '' },
			zitatName: { type: 'string', default: '' },
			logoUrl: { type: 'string', default: '' },
			linkText: { type: 'string', default: '' },
			linkUrl: { type: 'string', default: '' },
			freigabe: { type: 'boolean', default: false },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes, set = setter(props);
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift (leer = Name des Kunden)', value: a.title, onChange: set('title') }),
				el(c.TextControl, { label: 'Kunde *', value: a.kunde, onChange: set('kunde') }),
				el(c.TextControl, { label: 'Branche und Ort', value: a.branche, onChange: set('branche') }),
				el(c.TextareaControl, { label: 'Ausgangslage *', value: a.vorher, onChange: set('vorher') }),
				el(c.TextareaControl, { label: 'Was wir gemacht haben *', value: a.loesung, onChange: set('loesung') }),
				el(c.TextareaControl, { label: 'Ergebnis *', help: 'Nur belegbare Angaben – keine geschätzten Zahlen.', value: a.ergebnis, onChange: set('ergebnis') }),
				el(c.TextareaControl, { label: 'Zitat (wörtlich, vom Kunden freigegeben)', value: a.zitat, onChange: set('zitat') }),
				el(c.TextControl, { label: 'Zitat von (Name, Funktion)', value: a.zitatName, onChange: set('zitatName') }),
				el(c.TextControl, { label: 'Logo-Adresse (optional, nur mit Erlaubnis)', value: a.logoUrl, onChange: set('logoUrl') }),
				el(c.TextControl, { label: 'Link-Text (optional)', value: a.linkText, onChange: set('linkText') }),
				el(c.TextControl, { label: 'Link-Adresse', value: a.linkUrl, onChange: set('linkUrl') }),
				el(c.ToggleControl, { label: 'Kunde hat der Veröffentlichung zugestimmt *', checked: !!a.freigabe, onChange: set('freigabe') })
			);
		});

	dynamicBlock('meit/werkzeuge', 'Werkzeug-Vitrine (alle Selbsttests)', 'screenoptions',
		'Alle kostenlosen Selbsttests als Kachel-Raster mit kleinen Live-Vorschauen: Sicherheits-Check, E-Mail-, Website-, NIS2-, Backup-, Passwort- und Support-Ende-Check, Phishing-Test, Ausfallkosten-Rechner, Lexikon, Sicherheitsprofil und IT-Notfall. Mit „Nur diese Werkzeuge“ und Anordnung „Reihe“ auch als kurze, passende Auswahl auf einer Leistungsseite. Adressen kommen automatisch aus den Seiten.',
		{
			eyebrow: { type: 'string', default: 'Kostenlos · ohne Anmeldung' },
			title: { type: 'string', default: 'Wo steht Ihre IT? Finden Sie es selbst heraus.' },
			intro: { type: 'string', default: 'Jedes Werkzeug gibt sofort eine Antwort: vom Sicherheits-Check in zwei Minuten bis zum Phishing-Test fürs ganze Team. Fast alle werten nur in Ihrem Browser aus.' },
			button: { type: 'string', default: 'Alle Werkzeuge ansehen' },
			tools: { type: 'string', default: '' },
			layout: { type: 'string', default: '' }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Dachzeile', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.TextControl, { label: 'Knopf unter dem Raster (leer = kein Knopf)', value: a.button, onChange: set('button') }),
				el(c.TextControl, {
					label: 'Nur diese Werkzeuge (leer = alle)',
					help: 'Kürzel mit Komma, in gewünschter Reihenfolge: check (Sicherheits-Check), mail, web, phish, nis2, backup, m365 (Microsoft 365), pass (Passwort), eol (Support-Ende), cyber (Cyberversicherung), netz (Netzwerk & WLAN), cost (Ausfallkosten), lex (Lexikon), profil, notfall (IT-Notfall). Beispiel: backup,cost,check',
					value: a.tools,
					onChange: set('tools')
				}),
				el(c.SelectControl, {
					label: 'Anordnung',
					value: a.layout,
					options: [
						{ label: 'Vitrine (große und breite Kacheln)', value: '' },
						{ label: 'Reihe (gleich große Kacheln, z. B. 3 passende Tests)', value: 'row' }
					],
					onChange: set('layout')
				}),
				el('p', { className: 'components-base-control__help' }, 'Fehlt eine Werkzeug-Seite, fällt ihre Kachel automatisch weg. Die Vorschauen bewegen sich nur auf der Website und nur, solange das Raster im Bild ist.')
			);
		});

	dynamicBlock('meit/kurz-check', 'Kurz-Check (sechs Fragen)', 'yes-alt',
		'Links Überschrift und Text, rechts sechs kurze Fragen aus dem IT-Sicherheits-Check mit sofortigem Ergebnis. Steht der Mini-Check schon im Seitenkopf der Startseite, bleibt dieser Block dort leer.',
		{
			title: { type: 'string', default: 'Wie gut ist Ihr Betrieb geschützt?' },
			intro: { type: 'string', default: 'Sechs kurze Fragen aus unserem IT-Sicherheits-Check. Das Ergebnis sehen Sie sofort.' },
			align: { type: 'string', default: 'wide' }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Text darunter', value: a.intro, onChange: set('intro') })
			);
		},
		{ html: false, align: ['wide'] });

	dynamicBlock('meit/geraet', 'Gerät im Detail (zerlegt sich beim Scrollen)', 'laptop',
		'Der Abschnitt bleibt beim Scrollen stehen, das Gerät zerlegt sich in seine Bauteile, daneben steht zu jedem Teil, worauf es ankommt. Im Editor sehen Sie das zerlegte Gerät als stehendes Bild.',
		{
			geraet: { type: 'string', default: 'notebook' },
			title: { type: 'string', default: '' },
			steps: { type: 'string', default: '' },
			align: { type: 'string', default: 'full' }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.SelectControl, {
					label: 'Gerät', value: a.geraet,
					options: [{ label: 'Notebook', value: 'notebook' }, { label: 'Server', value: 'server' }],
					onChange: set('geraet')
				}),
				el(c.TextControl, { label: 'Überschrift (leer = Standard)', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, {
					label: 'Eigene Texte (optional)', rows: 6, value: a.steps,
					help: 'Eine Zeile je Bauteil, in der Reihenfolge der Grafik: Titel | Text. Leer = Standardtexte.',
					onChange: set('steps')
				})
			);
		},
		{ html: false, align: ['full'] });

	dynamicBlock('meit/szene', 'Szene (animierte Grafik in Schritten)', 'video-alt3',
		'Zeigt Schritt für Schritt, wie eine Leistung abläuft – z. B. wie ein Netzwerk entsteht oder wie aus drei Servern einer wird. Spielt sich von selbst ab, solange sie im Bild ist.',
		{
			scene: { type: 'string', default: 'netz' },
			eyebrow: { type: 'string', default: '' },
			title: { type: 'string', default: '' },
			steps: { type: 'string', default: '' }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.SelectControl, {
					label: 'Szene',
					value: a.scene,
					options: [
						{ label: 'Netzwerk & WLAN', value: 'netz' },
						{ label: 'Virtualisierung', value: 'virt' },
						{ label: 'Windows Server & Microsoft 365', value: 'm365' },
						{ label: 'KI im Betrieb', value: 'ki' },
						{ label: 'Firewall & IT-Security', value: 'firewall' },
						{ label: 'Cloud Backup & Disaster Recovery', value: 'backup' },
						{ label: 'VoIP & Video', value: 'voip' },
						{ label: 'Drucker & Plotter', value: 'drucker' },
						{ label: 'Hardware-Verkauf', value: 'hardware' },
						{ label: 'IT-Risikoanalyse', value: 'risiko' },
						{ label: 'Neugründer & Start-ups', value: 'gruender' },
						{ label: 'PC- & Laptop-Service', value: 'pc' },
						{ label: 'WLAN & Heimnetzwerk', value: 'wlan' },
						{ label: 'Backup privat', value: 'backup-privat' },
						{ label: 'Videoüberwachung', value: 'video' },
						{ label: 'Cyberversicherung', value: 'cyber' }
					],
					onChange: set('scene')
				}),
				el(c.TextControl, { label: 'Dachzeile (leer = Standard der Szene)', value: a.eyebrow, onChange: set('eyebrow') }),
				el(c.TextControl, { label: 'Überschrift (leer = Standard der Szene)', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, {
					label: 'Eigene Schritt-Texte (optional)',
					help: 'Eine Zeile je Schritt, Titel und Text mit | getrennt, z. B. „Planen | Wir nehmen auf, was am Netz hängt.“ Leere Zeilen oder fehlende Teile behalten den Standardtext. Die Anzahl der Schritte gibt die Grafik vor.',
					value: a.steps,
					rows: 6,
					onChange: set('steps')
				}),
				el('p', { className: 'components-base-control__help' }, 'Im Editor steht die Grafik im fertigen Zustand. Auf der Website spielt sie sich Schritt für Schritt ab (mit Anhalten-Knopf); bei „Bewegung reduzieren“ bleibt sie still.')
			);
		});

	dynamicBlock('meit/warnungen', 'Aktuelle Sicherheitswarnungen', 'warning',
		'Die neuesten Warnungen von CERT.at, stündlich automatisch abgerufen – mit Kennzeichen „wird ausgenutzt“, CVSS-Wert und „Update verfügbar“, Themen-Filter und Lagebild.',
		{
			title: { type: 'string', default: 'Aktuelle Sicherheitswarnungen aus Österreich' },
			intro: { type: 'string', default: 'Die neuesten Warnungen von CERT.at, dem nationalen Computer-Notfallteam, automatisch aktualisiert und auf einen Blick eingeordnet.' },
			level: { type: 'number', default: 2 },
			source: { type: 'string', default: 'all' },
			count: { type: 'number', default: 6 },
			topics: { type: 'string', default: '' },
			filter: { type: 'boolean', default: true },
			stats: { type: 'boolean', default: true },
			style: { type: 'string', default: 'full' },
			teaser: { type: 'boolean', default: true },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			var all = [['microsoft', 'Microsoft & Windows'], ['perimeter', 'Firewall & Fernzugang'], ['server', 'Server & Web'], ['virt', 'Virtualisierung & Backup'], ['network', 'Router & Netzwerk'], ['fraud', 'Betrug & Phishing'], ['apps', 'Browser & Programme']];
			var on = a.topics ? a.topics.split(',') : [];
			var toggle = function (key) {
				return function (checked) {
					var next = all.map(function (g) { return g[0]; }).filter(function (k) { return k === key ? checked : on.indexOf(k) !== -1; });
					props.setAttributes({ topics: next.join(',') });
				};
			};
			var compact = a.style === 'compact';
			return el(Fragment, null,
				el(c.SelectControl, {
					label: 'Darstellung', value: a.style,
					options: [{ label: 'Ausführlich (mit Lagebild, Filter und Auszügen)', value: 'full' }, { label: 'Kompakt (Kacheln, z. B. auf Leistungsseiten)', value: 'compact' }],
					onChange: set('style')
				}),
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				!compact && el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el(c.SelectControl, {
					label: 'Meldungen', value: a.source,
					options: [{ label: 'Warnungen und Aktuelles', value: 'all' }, { label: 'Nur Warnungen', value: 'warnung' }, { label: 'Nur Aktuelles', value: 'aktuelles' }],
					onChange: set('source')
				}),
				el(c.RangeControl, { label: 'Anzahl sichtbar', value: a.count, min: 1, max: 20, onChange: set('count') }),
				el('p', { className: 'components-base-control__label' }, 'Nur diese Themen (leer = alle)'),
				all.map(function (g) {
					return el(c.CheckboxControl, { key: g[0], label: g[1], checked: on.indexOf(g[0]) !== -1, onChange: toggle(g[0]) });
				}),
				!compact && el(c.ToggleControl, { label: 'Lagebild (Zahlen der letzten 90 Tage)', checked: !!a.stats, onChange: set('stats') }),
				!compact && el(c.ToggleControl, { label: 'Themen-Filter zum Anklicken', checked: !!a.filter, onChange: set('filter') }),
				!compact && el(c.ToggleControl, { label: 'Kurze Auszüge aus der Meldung', checked: !!a.teaser, onChange: set('teaser') }),
				!compact && el(c.ToggleControl, { label: 'Kasten „Prüfung anfragen“', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Die Meldungen holt die Website etwa stündlich selbst von CERT.at. Findet sich zu den gewählten Themen gerade nichts, werden alle gezeigt. Die fertige Liste sehen Sie auf der Seite selbst.')
			);
		});

	dynamicBlock('meit/lifecycle', 'Support-Ende-Check', 'calendar-alt',
		'Besucher wählen ihre Software aus (Windows, Server, Office, Exchange, SQL Server, VMware) und sehen, bis wann es Sicherheitsupdates gibt – mit Zeitstrahl und Kalender-Erinnerung.',
		{
			title: { type: 'string', default: 'Bekommt Ihre Software noch Sicherheitsupdates?' },
			intro: { type: 'string', default: 'Wählen Sie aus, was in Ihrem Betrieb läuft. Sie sehen sofort, wie lange es noch Updates gibt und was zu tun ist, wenn nicht.' },
			level: { type: 'number', default: 2 },
			groups: { type: 'string', default: '' },
			preset: { type: 'string', default: '' },
			table: { type: 'boolean', default: true },
			cta: { type: 'boolean', default: true }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			var all = [['windows', 'Windows auf PCs und Laptops'], ['server', 'Windows Server'], ['office', 'Office'], ['apps', 'Exchange, SharePoint und SQL Server'], ['virt', 'Virtualisierung']];
			var on = a.groups ? a.groups.split(',') : all.map(function (g) { return g[0]; });
			var toggle = function (key) {
				return function (checked) {
					var next = all.map(function (g) { return g[0]; }).filter(function (k) { return k === key ? checked : on.indexOf(k) !== -1; });
					if (!next.length) { return; }
					props.setAttributes({ groups: next.length === all.length ? '' : next.join(',') });
				};
			};
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el('p', { className: 'components-base-control__label' }, 'Diese Bereiche anzeigen'),
				all.map(function (g) {
					return el(c.CheckboxControl, { key: g[0], label: g[1], checked: on.indexOf(g[0]) !== -1, onChange: toggle(g[0]) });
				}),
				el(c.TextControl, {
					label: 'Schon angehakt (Kürzel, mit Komma getrennt)', value: a.preset, onChange: set('preset'),
					help: 'Zum Beispiel: win10,ws2016,office2019. Kürzel: win7, win81, win10, win11-23h2 … win11-26h2, ws2008, ws2012, ws2016, ws2019, ws2022, ws2025, office2013 … office2024, m365apps, ex2013, ex2016, exse, sp2016, sql2012 … sql2022, esxi6, esxi7, esxi8.'
				}),
				el(c.ToggleControl, { label: 'Tabelle „Alle Termine auf einen Blick“', checked: !!a.table, onChange: set('table') }),
				el(c.ToggleControl, { label: 'Button „Umstieg besprechen“ im Ergebnis', checked: !!a.cta, onChange: set('cta') }),
				el('p', { className: 'components-base-control__help' }, 'Die Termine pflegt das Theme (Stand Dezember 2026). Die Auswahl läuft im Browser – testen Sie den Check auf der Seite selbst.')
			);
		});

	dynamicBlock('meit/anfrage', 'Kontaktformular (Anfrage)', 'email-alt',
		'Kontaktformular mit Name, E-Mail und Nachricht, dazu freiwillig Telefon, Firma und Thema. Die Anfrage kommt per E-Mail an die Firmenadresse – ohne Plugin.',
		{
			title: { type: 'string', default: '' },
			intro: { type: 'string', default: '' },
			topic: { type: 'string', default: '' },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			var a = props.attributes;
			var set = function (k) { return function (v) { var o = {}; o[k] = v; props.setAttributes(o); }; };
			return el(Fragment, null,
				el(c.TextControl, { label: 'Überschrift (leer = keine)', value: a.title, onChange: set('title') }),
				el(c.TextareaControl, { label: 'Einleitung (leer = keine)', value: a.intro, onChange: set('intro') }),
				el(c.SelectControl, {
					label: 'Thema vorauswählen', value: a.topic,
					options: [
						{ label: 'Automatisch (nach der Seite, von der Besucher kommen)', value: '' },
						{ label: 'Störung oder Reparatur', value: 'stoerung' },
						{ label: 'Neue Geräte', value: 'hardware' },
						{ label: 'Netzwerk & WLAN', value: 'netzwerk' },
						{ label: 'Server & Microsoft 365', value: 'microsoft' },
						{ label: 'Backup & Datensicherung', value: 'backup' },
						{ label: 'Cyber Security', value: 'security' },
						{ label: 'Beratung oder Angebot', value: 'beratung' },
						{ label: 'Etwas anderes', value: 'anderes' }
					],
					onChange: set('topic')
				}),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene', value: String(a.level),
					options: [{ label: 'H2 (eigener Abschnitt)', value: '2' }, { label: 'H3 (unter einer Abschnitts-Überschrift)', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				}),
				el('p', { className: 'components-base-control__help' }, 'Empfänger ist die E-Mail-Adresse unter Design → Customizer → ME-IT Firmendaten. Links wie /contact/?thema=backup wählen das Thema ebenfalls vor.')
			);
		});

	dynamicBlock('meit/sicherheitscheck', 'IT-Sicherheits-Check', 'shield',
		'Interaktiver Check mit 10 Fragen, Punktewert und Empfehlungen – Antworten bleiben im Browser des Besuchers.',
		{
			title: { type: 'string', default: 'Wie sicher ist Ihre IT?' },
			intro: { type: 'string', default: 'Zehn Fragen, rund zwei Minuten. Am Ende sehen Sie, wo Ihr Betrieb steht und welche drei Schritte am meisten bringen.' },
			level: { type: 'number', default: 2 }
		},
		function (props) {
			return el(Fragment, null,
				el(c.TextControl, {
					label: 'Überschrift',
					value: props.attributes.title,
					onChange: function (v) { props.setAttributes({ title: v }); }
				}),
				el(c.TextareaControl, {
					label: 'Einleitung',
					value: props.attributes.intro,
					onChange: function (v) { props.setAttributes({ intro: v }); }
				}),
				el(c.SelectControl, {
					label: 'Überschrift-Ebene',
					help: 'H3, wenn darüber schon eine Abschnitts-Überschrift (H2) steht.',
					value: String(props.attributes.level),
					options: [{ label: 'H2', value: '2' }, { label: 'H3', value: '3' }],
					onChange: function (v) { props.setAttributes({ level: parseInt(v, 10) }); }
				})
			);
		});

	dynamicBlock('meit/karte', 'Google-Karte (2-Klick, DSGVO)', 'location',
		'Karte wird erst nach Klick von Google geladen. Ohne Angabe wird die Firmenadresse gezeigt.',
		{
			query: { type: 'string', default: '' },
			height: { type: 'number', default: 420 },
			zoom: { type: 'number', default: 15 }
		},
		function (props) {
			var a = props.attributes;
			return el(Fragment, null,
				el(c.TextControl, {
					label: 'Ort oder Adresse (leer = Firmenadresse)',
					value: a.query,
					onChange: function (v) { props.setAttributes({ query: v }); }
				}),
				el(c.RangeControl, {
					label: 'Höhe (Pixel)', min: 240, max: 900, step: 20, value: a.height,
					onChange: function (v) { props.setAttributes({ height: v || 420 }); }
				}),
				el(c.RangeControl, {
					label: 'Zoom', min: 5, max: 19, value: a.zoom,
					onChange: function (v) { props.setAttributes({ zoom: v || 15 }); }
				})
			);
		});

	/* ---------- Tabs: Container + einzelne Tabs mit beliebigem Inhalt ---------- */

	var InnerBlocks = be.InnerBlocks;

	wp.blocks.registerBlockType('meit/tabs', {
		apiVersion: 2,
		title: 'Tabs',
		icon: 'index-card',
		category: 'meit',
		description: 'Inhalte in Reitern. Ohne JavaScript und für Google stehen alle Reiter untereinander.',
		supports: { html: false, align: ['wide'] },
		edit: function () {
			var blockProps = be.useBlockProps({ className: 'meit-tabs' });
			return el('div', blockProps,
				el(InnerBlocks, {
					allowedBlocks: ['meit/tab'],
					template: [['meit/tab', { title: 'Erster Reiter' }], ['meit/tab', { title: 'Zweiter Reiter' }]],
					renderAppender: InnerBlocks.ButtonBlockAppender
				})
			);
		},
		save: function () {
			return el('div', be.useBlockProps.save({ className: 'meit-tabs' }), el(InnerBlocks.Content));
		}
	});

	wp.blocks.registerBlockType('meit/tab', {
		apiVersion: 2,
		title: 'Reiter',
		icon: 'excerpt-view',
		category: 'meit',
		parent: ['meit/tabs'],
		attributes: { title: { type: 'string', default: '' } },
		supports: { html: false, reusable: false },
		edit: function (props) {
			var blockProps = be.useBlockProps({ className: 'meit-tab' });
			return el('section', blockProps,
				el(c.TextControl, {
					className: 'meit-tab__title-input',
					label: 'Titel des Reiters',
					value: props.attributes.title,
					onChange: function (v) { props.setAttributes({ title: v }); }
				}),
				el('div', { className: 'meit-tab__panel' },
					el(InnerBlocks, { template: [['core/paragraph', { placeholder: 'Inhalt des Reiters …' }]] })
				)
			);
		},
		save: function (props) {
			return el('section', be.useBlockProps.save({ className: 'meit-tab' }),
				el('h3', { className: 'meit-tab__title' }, props.attributes.title),
				el('div', { className: 'meit-tab__panel' }, el(InnerBlocks.Content))
			);
		}
	});
	/* ---------- Von der Website kommend: Abschnitt auswählen oder Seitenkopf zeigen ---------- */
	(function () {
		if (!window.URLSearchParams) {
			return;
		}
		var q = new URLSearchParams(window.location.search);
		var idx = q.get('meit_block');
		var focus = q.get('meit_focus');
		if (idx === null && focus !== 'kopf') {
			return;
		}
		var tries = 0;
		function notice(t) {
			try { wp.data.dispatch('core/notices').createNotice('info', t, { type: 'snackbar', isDismissible: true }); } catch (e) {}
		}
		function clean() {
			q.delete('meit_block');
			q.delete('meit_focus');
			var s = q.toString();
			try { window.history.replaceState(window.history.state, '', window.location.pathname + (s ? '?' + s : '') + window.location.hash); } catch (e) {}
		}
		function canvasDoc() {
			var f = document.querySelector('iframe[name="editor-canvas"]');
			return f && f.contentDocument ? f.contentDocument : document;
		}
		function again() {
			if (++tries < 80) {
				setTimeout(tick, 250);
			} else {
				clean();
			}
		}
		function tick() {
			var store = wp.data.select('core/block-editor');
			var blocks = store ? store.getBlocks() : [];
			if (!blocks.length) {
				return again();
			}
			if (idx !== null) {
				var b = blocks[parseInt(idx, 10)];
				if (!b) {
					return clean();
				}
				var node = canvasDoc().querySelector('[data-block="' + b.clientId + '"]');
				if (!node) {
					return again();
				}
				wp.data.dispatch('core/block-editor').selectBlock(b.clientId);
				setTimeout(function () { node.scrollIntoView({ block: 'center' }); }, 120);
				notice('Abschnitt ausgewählt – Text direkt anklicken und ändern, dann „Speichern“ bzw. „Aktualisieren“.');
			} else {
				var box = document.getElementById('meit_page_settings');
				if (!box) {
					return again();
				}
				var opener = document.querySelector('.edit-post-meta-boxes-main__presenter[aria-expanded="false"], .edit-post-meta-boxes-main__presenter button[aria-expanded="false"]');
				if (opener) {
					opener.click();
				}
				box.classList.remove('closed');
				setTimeout(function () {
					box.scrollIntoView({ block: 'start', behavior: 'smooth' });
					var field = box.querySelector('input[type="text"], textarea');
					if (field) {
						field.focus({ preventScroll: true });
					}
				}, 350);
				notice('Hier steht der Seitenkopf: Überschrift, Dachzeile, Einleitung und Buttons.');
			}
			clean();
		}
		setTimeout(tick, 500);
	})();
})(window.wp, window.meitEditor);
