/**
 * Block „Kontaktformular“ (Editor). Die Vorschau kommt vom Server (render.php).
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
		var blockProps = be.useBlockProps();

		function schalter( schluessel, label, help ) {
			return el( c.ToggleControl, {
				label: label,
				help: help,
				checked: !! a[ schluessel ],
				onChange: function ( wert ) {
					var neu = {};
					neu[ schluessel ] = wert;
					set( neu );
				},
				__nextHasNoMarginBottom: true,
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
					{ title: __( 'Formular', 'baukasten' ) },
					el( c.TextControl, {
						label: __( 'Text auf dem Knopf', 'baukasten' ),
						placeholder: __( 'Anfrage senden', 'baukasten' ),
						value: a.knopfText || '',
						onChange: function ( wert ) {
							set( { knopfText: wert } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					schalter( 'zeigeTelefon', __( 'Feld „Telefon“ anzeigen', 'baukasten' ) ),
					a.zeigeTelefon ? schalter( 'telefonPflicht', __( 'Telefon ist Pflichtfeld', 'baukasten' ) ) : null,
					el( c.TextareaControl, {
						label: __( 'Auswahl „Worum geht es?“', 'baukasten' ),
						help: __( 'Eine Leistung pro Zeile. Leer lassen, um kein Auswahlfeld zu zeigen.', 'baukasten' ),
						value: a.auswahl || '',
						onChange: function ( wert ) {
							set( { auswahl: wert } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					schalter(
						'einwilligung',
						__( 'Einwilligungs-Häkchen anzeigen', 'baukasten' ),
						__( 'Verlinkt automatisch die Datenschutzerklärung (Einstellungen › Datenschutz).', 'baukasten' )
					)
				),
				el(
					c.PanelBody,
					{ title: __( 'Nach dem Absenden', 'baukasten' ), initialOpen: false },
					el( h.LinkFeld, {
						label: __( 'Eigene Danke-Seite (optional)', 'baukasten' ),
						help: __( 'Leer lassen: Die Bestätigung erscheint direkt über dem Formular.', 'baukasten' ),
						value: a.dankeLink,
						onChange: function ( url ) {
							set( { dankeLink: url } );
						},
					} ),
					el( h.FirmendatenHinweis, {
						text: __( 'Anfragen gehen an den Empfänger aus den Firmendaten.', 'baukasten' ),
					} )
				)
			),
			el( h.AnkerFeld, props ),
			el(
				'div',
				blockProps,
				el(
					c.Disabled,
					null,
					el( ServerSideRender, {
						block: 'baukasten/formular',
						attributes: a,
						skipBlockSupportAttributes: true,
					} )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'baukasten/formular', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
