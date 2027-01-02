/**
 * Block „Zahlen und Fakten“ (Editor).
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
		var liste = Array.isArray( a.eintraege ) ? a.eintraege : [];
		var hintergrund = a.hintergrund || 'primary';

		function neueListe( wert ) {
			props.setAttributes( { eintraege: wert } );
		}

		var blockProps = be.useBlockProps( {
			className: 'is-hintergrund-' + hintergrund + ' is-anzahl-' + liste.length,
		} );

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Darstellung', 'baukasten' ) },
					el( c.SelectControl, {
						label: __( 'Hintergrund', 'baukasten' ),
						value: hintergrund,
						options: [
							{ label: __( 'Primärfarbe', 'baukasten' ), value: 'primary' },
							{ label: __( 'Helle Fläche', 'baukasten' ), value: 'base-2' },
							{ label: __( 'Dunkel', 'baukasten' ), value: 'contrast' },
							{ label: __( 'Keiner', 'baukasten' ), value: 'keiner' },
						],
						onChange: function ( wert ) {
							props.setAttributes( { hintergrund: wert } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( 'p', { className: 'bk-editor-hilfe' }, __( '2 bis 4 Einträge. Nur echte, belegbare Angaben verwenden.', 'baukasten' ) )
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				el(
					'ul',
					{ className: 'wp-block-baukasten-zahlen__liste', role: 'list' },
					liste.map( function ( eintrag, i ) {
						return el(
							'li',
							{ className: 'wp-block-baukasten-zahlen__eintrag', key: i },
							el( be.RichText, {
								tagName: 'span',
								className: 'wp-block-baukasten-zahlen__wert',
								value: eintrag.wert,
								allowedFormats: [],
								placeholder: __( 'Wert', 'baukasten' ),
								onChange: function ( wert ) {
									neueListe( h.liste.aendern( liste, i, 'wert', wert ) );
								},
							} ),
							el( be.RichText, {
								tagName: 'span',
								className: 'wp-block-baukasten-zahlen__text',
								value: eintrag.text,
								allowedFormats: [],
								placeholder: __( 'Beschriftung', 'baukasten' ),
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
					maximum: 4,
					neu: { wert: '', text: '' },
					onChange: neueListe,
					text: __( 'Eintrag hinzufügen', 'baukasten' ),
				} )
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/zahlen', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
