/**
 * Block „Held – Startbild mit Farbband“ (Editor).
 * Die Ausgabe auf der Website erzeugt render.php.
 */
( function ( wp ) {
	'use strict';

	var h = window.baukastenEditor;
	var el = h.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var fokus = a.fokus || { x: 0.5, y: 0.5 };
		var telefon = a.knopf2Telefon !== false;

		var klassen = [ 'is-hoehe-' + ( a.hoehe || 'gross' ), 'is-band-' + ( a.band || 'primary' ) ];
		if ( a.keil ) {
			klassen.push( 'has-keil' );
		}
		if ( ! a.bildUrl ) {
			klassen.push( 'is-ohne-bild' );
		}

		var blockProps = be.useBlockProps( { className: klassen.join( ' ' ) } );

		var einstellungen = el(
			be.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: __( 'Bild', 'baukasten' ) },
				el( h.BildAuswahl, props ),
				a.bildUrl
					? el( c.FocalPointPicker, {
							label: __( 'Wichtigster Bildbereich', 'baukasten' ),
							url: a.bildUrl,
							value: fokus,
							onChange: function ( wert ) {
								set( { fokus: wert } );
							},
							__nextHasNoMarginBottom: true,
					  } )
					: null,
				el( h.AltFeld, props )
			),
			el(
				c.PanelBody,
				{ title: __( 'Knöpfe', 'baukasten' ) },
				el( h.LinkFeld, {
					label: __( 'Link für Knopf 1', 'baukasten' ),
					value: a.knopf1Link,
					onChange: function ( url ) {
						set( { knopf1Link: url } );
					},
				} ),
				el( c.ToggleControl, {
					label: __( 'Knopf 2 ist der Anruf-Knopf', 'baukasten' ),
					help: telefon
						? __( 'Die Nummer kommt aus den Firmendaten.', 'baukasten' )
						: __( 'Knopf 2 ist ein normaler Link.', 'baukasten' ),
					checked: telefon,
					onChange: function ( wert ) {
						set( { knopf2Telefon: wert } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				telefon
					? el( h.FirmendatenHinweis, {} )
					: el( h.LinkFeld, {
							label: __( 'Link für Knopf 2', 'baukasten' ),
							value: a.knopf2Link,
							onChange: function ( url ) {
								set( { knopf2Link: url } );
							},
					  } ),
				el( 'p', { className: 'bk-editor-hilfe' }, __( 'Ein Knopf ohne Text wird nicht angezeigt.', 'baukasten' ) )
			),
			el(
				c.PanelBody,
				{ title: __( 'Darstellung', 'baukasten' ) },
				el( c.SelectControl, {
					label: __( 'Höhe', 'baukasten' ),
					value: a.hoehe,
					options: [
						{ label: __( 'Klein (Unterseiten)', 'baukasten' ), value: 'klein' },
						{ label: __( 'Mittel', 'baukasten' ), value: 'mittel' },
						{ label: __( 'Groß', 'baukasten' ), value: 'gross' },
						{ label: __( 'Ganzer Bildschirm', 'baukasten' ), value: 'voll' },
					],
					onChange: function ( wert ) {
						set( { hoehe: wert } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( c.SelectControl, {
					label: __( 'Farbe des Bandes', 'baukasten' ),
					value: a.band,
					options: [
						{ label: __( 'Primärfarbe', 'baukasten' ), value: 'primary' },
						{ label: __( 'Dunkel', 'baukasten' ), value: 'contrast' },
					],
					onChange: function ( wert ) {
						set( { band: wert } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( c.ToggleControl, {
					label: __( 'Schräger Keil oben', 'baukasten' ),
					checked: !! a.keil,
					onChange: function ( wert ) {
						set( { keil: wert } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( c.SelectControl, {
					label: __( 'Überschrift-Ebene', 'baukasten' ),
					help: __( 'H1, wenn dies die Hauptüberschrift der Seite ist (empfohlen).', 'baukasten' ),
					value: String( a.ebene || 1 ),
					options: [
						{ label: 'H1', value: '1' },
						{ label: 'H2', value: '2' },
					],
					onChange: function ( wert ) {
						set( { ebene: parseInt( wert, 10 ) } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} )
			)
		);

		var bild = a.bildUrl
			? el(
					'div',
					{ className: 'wp-block-baukasten-held__bild' },
					el( 'img', {
						className: 'wp-block-baukasten-held__foto',
						src: a.bildUrl,
						alt: '',
						style: { objectPosition: fokus.x * 100 + '% ' + fokus.y * 100 + '%' },
					} )
			  )
			: el( 'div', { className: 'bk-editor-bildplatz' }, el( h.BildAuswahl, props ) );

		var knopf2 = el(
			'span',
			{ className: 'bk-knopf bk-knopf--rand' + ( telefon ? ' bk-knopf--telefon' : '' ) },
			telefon ? el( h.Icon, { name: 'telefon' } ) : null,
			el( be.RichText, {
				tagName: 'span',
				value: a.knopf2Text,
				allowedFormats: [],
				placeholder: telefon ? __( 'Jetzt anrufen', 'baukasten' ) : __( 'Knopf 2', 'baukasten' ),
				onChange: function ( wert ) {
					set( { knopf2Text: wert } );
				},
			} )
		);

		return el(
			h.Fragment,
			null,
			einstellungen,
			el( h.AnkerFeld, props ),
			el(
				'section',
				blockProps,
				bild,
				el(
					'div',
					{ className: 'wp-block-baukasten-held__band' },
					el(
						'div',
						{ className: 'wp-block-baukasten-held__inhalt' },
						el( be.RichText, {
							tagName: 'h' + ( a.ebene === 2 ? 2 : 1 ),
							className: 'wp-block-baukasten-held__titel',
							value: a.ueberschrift,
							allowedFormats: [ 'core/bold', 'core/italic' ],
							placeholder: __( 'Überschrift, z. B. „Sauberkeit, auf die Sie sich verlassen können“', 'baukasten' ),
							onChange: function ( wert ) {
								set( { ueberschrift: wert } );
							},
						} ),
						el( be.RichText, {
							tagName: 'p',
							className: 'wp-block-baukasten-held__text',
							value: a.text,
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							placeholder: __( 'Ein bis zwei Sätze, was Sie anbieten und für wen.', 'baukasten' ),
							onChange: function ( wert ) {
								set( { text: wert } );
							},
						} ),
						el(
							'div',
							{ className: 'wp-block-baukasten-held__knoepfe' },
							el(
								'span',
								{ className: 'bk-knopf bk-knopf--hell' },
								el( be.RichText, {
									tagName: 'span',
									value: a.knopf1Text,
									allowedFormats: [],
									placeholder: __( 'Knopf 1, z. B. „Angebot anfragen“', 'baukasten' ),
									onChange: function ( wert ) {
										set( { knopf1Text: wert } );
									},
								} )
							),
							knopf2
						)
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/held', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
