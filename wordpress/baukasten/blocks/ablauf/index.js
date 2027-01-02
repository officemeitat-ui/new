/**
 * Block „Ablauf in Schritten“ (Editor).
 */
( function ( wp ) {
	'use strict';

	var h = window.baukastenEditor;
	var el = h.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	function Edit( props ) {
		var liste = Array.isArray( props.attributes.schritte ) ? props.attributes.schritte : [];

		function neueListe( wert ) {
			props.setAttributes( { schritte: wert } );
		}

		var blockProps = be.useBlockProps( { className: 'is-anzahl-' + liste.length } );

		return el(
			h.Fragment,
			null,
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				el(
					'ol',
					{ className: 'wp-block-baukasten-ablauf__liste', role: 'list' },
					liste.map( function ( schritt, i ) {
						return el(
							'li',
							{ className: 'wp-block-baukasten-ablauf__schritt', key: i },
							el( be.RichText, {
								tagName: 'h3',
								className: 'wp-block-baukasten-ablauf__titel',
								value: schritt.titel,
								allowedFormats: [],
								placeholder: __( 'Schritt, z. B. „Anfrage senden“', 'baukasten' ),
								onChange: function ( wert ) {
									neueListe( h.liste.aendern( liste, i, 'titel', wert ) );
								},
							} ),
							el( be.RichText, {
								tagName: 'p',
								className: 'wp-block-baukasten-ablauf__text',
								value: schritt.text,
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
								placeholder: __( 'Kurz erklären, was in diesem Schritt passiert.', 'baukasten' ),
								onChange: function ( wert ) {
									neueListe( h.liste.aendern( liste, i, 'text', wert ) );
								},
							} ),
							el( h.EintragWerkzeuge, { index: i, liste: liste, minimum: 2, onChange: neueListe } )
						);
					} )
				),
				el( h.HinzufuegenKnopf, {
					liste: liste,
					maximum: 6,
					neu: { titel: '', text: '' },
					onChange: neueListe,
					text: __( 'Schritt hinzufügen', 'baukasten' ),
				} )
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/ablauf', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
