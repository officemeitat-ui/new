/**
 * Block „Anruf-Knopf und Handy-Leiste“ (Editor).
 * Im Editor gibt es nur eine ruhige Vorschau – auf der Website schwebt der Knopf.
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
		var blockProps = be.useBlockProps( { className: 'is-editor-vorschau' } );

		function schalter( schluessel, label, help ) {
			return el( c.ToggleControl, {
				label: label,
				help: help,
				checked: a[ schluessel ] !== false,
				onChange: function ( wert ) {
					var neu = {};
					neu[ schluessel ] = wert;
					set( neu );
				},
				__nextHasNoMarginBottom: true,
			} );
		}

		function textfeld( schluessel, label, platzhalter ) {
			return el( c.TextControl, {
				label: label,
				placeholder: platzhalter,
				value: a[ schluessel ] || '',
				onChange: function ( wert ) {
					var neu = {};
					neu[ schluessel ] = wert;
					set( neu );
				},
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} );
		}

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Anzeige', 'baukasten' ) },
					schalter(
						'zeigeSchwebend',
						__( 'Schwebender Anruf-Knopf', 'baukasten' ),
						__( 'Unten rechts auf großen Bildschirmen, erscheint beim Scrollen.', 'baukasten' )
					),
					schalter(
						'zeigeLeiste',
						__( 'Leiste am Handy', 'baukasten' ),
						__( 'Fest am unteren Rand auf kleinen Bildschirmen.', 'baukasten' )
					),
					textfeld( 'anrufenText', __( 'Text „Anrufen“', 'baukasten' ), __( 'Anrufen', 'baukasten' ) ),
					textfeld( 'anfragenText', __( 'Text „Anfragen“', 'baukasten' ), __( 'Anfragen', 'baukasten' ) ),
					el( h.LinkFeld, {
						label: __( 'Link für „Anfragen“', 'baukasten' ),
						help: __( 'Leer lassen für /kontakt/.', 'baukasten' ),
						value: a.anfragenLink,
						onChange: function ( url ) {
							set( { anfragenLink: url } );
						},
					} ),
					el( h.FirmendatenHinweis, {
						text: __( 'Die Telefonnummer kommt aus den Firmendaten. Ohne Nummer wird nichts angezeigt.', 'baukasten' ),
					} )
				)
			),
			el(
				'div',
				blockProps,
				el(
					'div',
					{ className: 'bk-editor-anrufen' },
					el( h.Icon, { name: 'telefon' } ),
					el(
						'div',
						null,
						el( 'strong', null, __( 'Anruf-Knopf und Handy-Leiste', 'baukasten' ) ),
						el(
							'p',
							null,
							__( 'Erscheint auf der Website unten rechts bzw. am Handy als Leiste am unteren Rand.', 'baukasten' )
						)
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/anrufen', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
