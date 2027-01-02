/**
 * Block „Leistungskarte“ (Editor). Nur innerhalb von „Leistungen – Karten-Raster“.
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
		var blockProps = be.useBlockProps( { className: a.linkUrl ? 'has-link' : '' } );

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Bild', 'baukasten' ) },
					el( h.BildAuswahl, props ),
					el( h.AltFeld, props )
				),
				el(
					c.PanelBody,
					{ title: __( 'Link', 'baukasten' ) },
					el( h.LinkFeld, {
						label: __( 'Link zur Leistungsseite', 'baukasten' ),
						help: __( 'Die ganze Karte wird anklickbar.', 'baukasten' ),
						value: a.linkUrl,
						onChange: function ( url ) {
							set( { linkUrl: url } );
						},
					} )
				)
			),
			el(
				'article',
				blockProps,
				el(
					'div',
					{ className: 'wp-block-baukasten-leistung__bild' + ( a.bildUrl ? '' : ' is-leer' ) },
					a.bildUrl
						? el( 'img', { className: 'wp-block-baukasten-leistung__foto', src: a.bildUrl, alt: '' } )
						: el( h.BildAuswahl, props )
				),
				el(
					'div',
					{ className: 'wp-block-baukasten-leistung__inhalt' },
					el( be.RichText, {
						tagName: 'h3',
						className: 'wp-block-baukasten-leistung__titel',
						value: a.titel,
						allowedFormats: [],
						placeholder: __( 'Name der Leistung', 'baukasten' ),
						onChange: function ( wert ) {
							set( { titel: wert } );
						},
					} ),
					el( be.RichText, {
						tagName: 'p',
						className: 'wp-block-baukasten-leistung__text',
						value: a.text,
						allowedFormats: [ 'core/bold', 'core/italic' ],
						placeholder: __( 'Ein, zwei Sätze zur Leistung.', 'baukasten' ),
						onChange: function ( wert ) {
							set( { text: wert } );
						},
					} ),
					el(
						'span',
						{ className: 'wp-block-baukasten-leistung__mehr' },
						el( be.RichText, {
							tagName: 'span',
							value: a.linkText,
							allowedFormats: [],
							placeholder: __( 'Mehr erfahren', 'baukasten' ),
							onChange: function ( wert ) {
								set( { linkText: wert } );
							},
						} ),
						el( h.Icon, { name: 'pfeil' } )
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/leistung', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
