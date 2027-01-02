/**
 * Block „Kontaktdaten“ (Editor). Vorschau über ServerSideRender, damit
 * im Editor genau das erscheint, was auch auf der Website steht.
 */
( function ( wp ) {
	'use strict';

	var h = window.baukastenEditor;
	var el = h.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var ansicht = a.ansicht || 'box';
		var blockProps = be.useBlockProps();

		function schalter( schluessel, label ) {
			return el( c.ToggleControl, {
				label: label,
				checked: a[ schluessel ] !== false,
				onChange: function ( wert ) {
					var neu = {};
					neu[ schluessel ] = wert;
					set( neu );
				},
				__nextHasNoMarginBottom: true,
			} );
		}

		var felder = [];
		if ( ansicht !== 'copyright' ) {
			felder.push( schalter( 'zeigeTelefon', __( 'Telefon', 'baukasten' ) ) );
			felder.push( schalter( 'zeigeZeiten', __( 'Öffnungszeiten', 'baukasten' ) ) );
			if ( ansicht !== 'leiste' ) {
				felder.push( schalter( 'zeigeEmail', __( 'E-Mail', 'baukasten' ) ) );
				felder.push( schalter( 'zeigeAdresse', __( 'Adresse', 'baukasten' ) ) );
			}
			if ( ansicht === 'box' ) {
				felder.push( schalter( 'zeigeBewertung', __( 'Link zu Google-Bewertungen', 'baukasten' ) ) );
			}
		}

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Kontaktdaten', 'baukasten' ) },
					el( c.SelectControl, {
						label: __( 'Ansicht', 'baukasten' ),
						value: ansicht,
						options: [
							{ label: __( 'Box (Kontaktseite)', 'baukasten' ), value: 'box' },
							{ label: __( 'Leiste (Kopfbereich)', 'baukasten' ), value: 'leiste' },
							{ label: __( 'Fußbereich', 'baukasten' ), value: 'fusszeile' },
							{ label: __( 'Copyright-Zeile', 'baukasten' ), value: 'copyright' },
						],
						onChange: function ( wert ) {
							set( { ansicht: wert } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					ansicht === 'box'
						? el( c.TextControl, {
								label: __( 'Überschrift', 'baukasten' ),
								value: a.ueberschrift || '',
								onChange: function ( wert ) {
									set( { ueberschrift: wert } );
								},
								__nextHasNoMarginBottom: true,
								__next40pxDefaultSize: true,
						  } )
						: null,
					felder,
					el( h.FirmendatenHinweis, {} )
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: 'baukasten/kontakt',
					attributes: a,
					skipBlockSupportAttributes: true,
				} )
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/kontakt', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
