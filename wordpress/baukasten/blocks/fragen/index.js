/**
 * Block „Häufige Fragen (FAQ)“ (Editor).
 * Im Editor sind alle Antworten offen, damit man sie bearbeiten kann.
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
		var liste = Array.isArray( a.fragen ) ? a.fragen : [];

		function neueListe( wert ) {
			props.setAttributes( { fragen: wert } );
		}

		function schalter( schluessel, label, help ) {
			return el( c.ToggleControl, {
				label: label,
				help: help,
				checked: !! a[ schluessel ],
				onChange: function ( wert ) {
					var neu = {};
					neu[ schluessel ] = wert;
					props.setAttributes( neu );
				},
				__nextHasNoMarginBottom: true,
			} );
		}

		var blockProps = be.useBlockProps( { className: 'is-editor' } );

		return el(
			h.Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Einstellungen', 'baukasten' ) },
					schalter( 'ersteOffen', __( 'Erste Antwort geöffnet anzeigen', 'baukasten' ) ),
					schalter( 'einzeln', __( 'Immer nur eine Antwort offen', 'baukasten' ) ),
					schalter(
						'strukturdaten',
						__( 'FAQ-Strukturdaten ausgeben', 'baukasten' ),
						__( 'Für Suchmaschinen. Nur einschalten, wenn die Antworten von Ihrem Betrieb stammen.', 'baukasten' )
					)
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				liste.map( function ( eintrag, i ) {
					return el(
						'div',
						{ className: 'wp-block-baukasten-fragen__eintrag', key: i },
						el(
							'div',
							{ className: 'wp-block-baukasten-fragen__frage' },
							el( be.RichText, {
								tagName: 'span',
								value: eintrag.frage,
								allowedFormats: [],
								placeholder: __( 'Frage, z. B. „Wie schnell bekomme ich ein Angebot?“', 'baukasten' ),
								onChange: function ( wert ) {
									neueListe( h.liste.aendern( liste, i, 'frage', wert ) );
								},
							} ),
							el( h.EintragWerkzeuge, { index: i, liste: liste, minimum: 1, onChange: neueListe } )
						),
						el( be.RichText, {
							tagName: 'div',
							className: 'wp-block-baukasten-fragen__antwort',
							value: eintrag.antwort,
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							placeholder: __( 'Antwort in ein paar Sätzen.', 'baukasten' ),
							onChange: function ( wert ) {
								neueListe( h.liste.aendern( liste, i, 'antwort', wert ) );
							},
						} )
					);
				} ),
				el( h.HinzufuegenKnopf, {
					liste: liste,
					maximum: 30,
					neu: { frage: '', antwort: '' },
					onChange: neueListe,
					text: __( 'Frage hinzufügen', 'baukasten' ),
				} )
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/fragen', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
