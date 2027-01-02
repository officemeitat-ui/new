/**
 * Block „Bild und Text“ (Editor). Der Inhalt rechts/links besteht aus normalen Blöcken.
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

		var klassen = [ 'is-bild-' + ( a.bildSeite === 'rechts' ? 'rechts' : 'links' ) ];
		if ( a.schraeg !== false ) {
			klassen.push( 'is-schraeg' );
		}
		if ( ! a.bildUrl ) {
			klassen.push( 'is-ohne-bild' );
		}

		var blockProps = be.useBlockProps( { className: klassen.join( ' ' ) } );
		var innerProps = be.useInnerBlocksProps( { className: 'wp-block-baukasten-bild-text__inhalt' } );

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
					el( h.AltFeld, props ),
					el( c.SelectControl, {
						label: __( 'Bild steht', 'baukasten' ),
						value: a.bildSeite || 'links',
						options: [
							{ label: __( 'links', 'baukasten' ), value: 'links' },
							{ label: __( 'rechts', 'baukasten' ), value: 'rechts' },
						],
						onChange: function ( wert ) {
							set( { bildSeite: wert } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.ToggleControl, {
						label: __( 'Schräge Bildkante', 'baukasten' ),
						checked: a.schraeg !== false,
						onChange: function ( wert ) {
							set( { schraeg: wert } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				el(
					'figure',
					{ className: 'wp-block-baukasten-bild-text__bild' + ( a.bildUrl ? '' : ' is-leer' ) },
					a.bildUrl
						? el( 'img', { className: 'wp-block-baukasten-bild-text__foto', src: a.bildUrl, alt: '' } )
						: el( h.BildAuswahl, props )
				),
				el( 'div', innerProps )
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/bild-text', {
		edit: Edit,
		save: function () {
			return el( be.InnerBlocks.Content );
		},
	} );
} )( window.wp );
