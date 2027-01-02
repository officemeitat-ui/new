/**
 * Block „Leistungen – Karten-Raster“ (Editor).
 * Die Karten sind eigene Blöcke (baukasten/leistung) und lassen sich frei anordnen.
 * Drei leere Karten beim Einfügen kommen aus der Standard-Variante in block.json.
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
		var spalten = a.spalten || 3;

		var blockProps = be.useBlockProps( { className: 'is-spalten-' + spalten } );
		var innerProps = be.useInnerBlocksProps( blockProps, {
			allowedBlocks: [ 'baukasten/leistung' ],
			orientation: 'horizontal',
			renderAppender: be.InnerBlocks.ButtonBlockAppender,
		} );

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Raster', 'baukasten' ) },
					el( c.RangeControl, {
						label: __( 'Karten pro Reihe (höchstens)', 'baukasten' ),
						help: __( 'Auf kleinen Bildschirmen stehen die Karten automatisch untereinander.', 'baukasten' ),
						min: 2,
						max: 4,
						value: spalten,
						onChange: function ( wert ) {
							props.setAttributes( { spalten: wert } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} )
				)
			),
			el( h.AnkerFeld, props ),
			el( 'div', innerProps )
		);
	}

	wp.blocks.registerBlockType( 'baukasten/leistungen', {
		edit: Edit,
		save: function () {
			return el( be.InnerBlocks.Content );
		},
	} );
} )( window.wp );
