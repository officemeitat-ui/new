/**
 * Block „Aufruf mit Hintergrundbild“ (Editor).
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
		var blockProps = be.useBlockProps( { className: a.bildUrl ? '' : 'is-ohne-bild' } );

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Hintergrundbild', 'baukasten' ) },
					el( h.BildAuswahl, props ),
					el( h.AltFeld, props )
				),
				el(
					c.PanelBody,
					{ title: __( 'Knopf und Kontakt', 'baukasten' ) },
					el( h.LinkFeld, {
						label: __( 'Link des Knopfs', 'baukasten' ),
						value: a.knopfLink,
						onChange: function ( url ) {
							set( { knopfLink: url } );
						},
					} ),
					el( c.ToggleControl, {
						label: __( 'Telefon und Öffnungszeiten anzeigen', 'baukasten' ),
						checked: !! a.kontaktZeile,
						onChange: function ( wert ) {
							set( { kontaktZeile: wert } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( h.FirmendatenHinweis, {} )
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'section',
				blockProps,
				a.bildUrl
					? el(
							'div',
							{ className: 'wp-block-baukasten-aufruf__bild' },
							el( 'img', { className: 'wp-block-baukasten-aufruf__foto', src: a.bildUrl, alt: '' } )
					  )
					: null,
				el(
					'div',
					{ className: 'wp-block-baukasten-aufruf__inhalt' },
					a.bildUrl ? null : el( 'div', { className: 'bk-editor-bildplatz is-inline' }, el( h.BildAuswahl, props ) ),
					el( be.RichText, {
						tagName: 'h2',
						className: 'wp-block-baukasten-aufruf__titel',
						value: a.ueberschrift,
						allowedFormats: [ 'core/bold', 'core/italic' ],
						placeholder: __( 'Überschrift, z. B. „Bereit für mehr Sauberkeit?“', 'baukasten' ),
						onChange: function ( wert ) {
							set( { ueberschrift: wert } );
						},
					} ),
					el( be.RichText, {
						tagName: 'p',
						className: 'wp-block-baukasten-aufruf__text',
						value: a.text,
						allowedFormats: [ 'core/bold', 'core/italic' ],
						placeholder: __( 'Ein Satz, warum man sich jetzt melden sollte.', 'baukasten' ),
						onChange: function ( wert ) {
							set( { text: wert } );
						},
					} ),
					el(
						'p',
						{ className: 'wp-block-baukasten-aufruf__knopf' },
						el(
							'span',
							{ className: 'bk-knopf bk-knopf--akzent' },
							el( be.RichText, {
								tagName: 'span',
								value: a.knopfText,
								allowedFormats: [],
								placeholder: __( 'Knopftext', 'baukasten' ),
								onChange: function ( wert ) {
									set( { knopfText: wert } );
								},
							} )
						)
					),
					a.kontaktZeile
						? el(
								'p',
								{ className: 'wp-block-baukasten-aufruf__kontakt' },
								el(
									'span',
									{ className: 'wp-block-baukasten-aufruf__kontakt-teil' },
									el( h.Icon, { name: 'telefon' } ),
									el( 'span', null, __( 'Telefon und Öffnungszeiten aus den Firmendaten', 'baukasten' ) )
								)
						  )
						: null
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/aufruf', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
