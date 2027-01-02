/**
 * Baukasten – gemeinsame Editor-Bausteine.
 *
 * Reines JavaScript ohne Build-Schritt: nutzt nur die globalen wp.*-Pakete.
 * Stellt window.baukastenEditor bereit (Bildauswahl, Link-Feld, Anker-Feld,
 * Symbole, Listenwerkzeuge), das die Blöcke in blocks/* verwenden.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	var PFADE = window.baukastenIcons || {};

	/**
	 * Symbol als SVG.
	 *
	 * @param {Object} props name, className.
	 * @return {Object|null} Element.
	 */
	function Icon( props ) {
		var pfade = PFADE[ props.name ];
		if ( ! pfade ) {
			return null;
		}
		return el(
			'svg',
			{
				className: 'bk-icon bk-icon--' + props.name + ( props.className ? ' ' + props.className : '' ),
				viewBox: '0 0 24 24',
				width: 24,
				height: 24,
				'aria-hidden': 'true',
				focusable: 'false',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
			},
			pfade.map( function ( d, i ) {
				return el( 'path', { d: d, key: i } );
			} )
		);
	}

	/**
	 * Bildattribute aus einem Mediathek-Objekt.
	 *
	 * @param {Object} media Auswahl aus dem Medien-Dialog.
	 * @return {Object} Attribute.
	 */
	function bildAttribute( media ) {
		var groesse = media.sizes && ( media.sizes.large || media.sizes.full );
		return {
			bildId: media.id,
			bildUrl: groesse ? groesse.url : media.url,
			bildAlt: media.alt || '',
			bildBreite: groesse ? groesse.width : media.width,
			bildHoehe: groesse ? groesse.height : media.height,
		};
	}

	/**
	 * Knopf zum Wählen, Ersetzen und Entfernen eines Bildes.
	 *
	 * @param {Object} props attributes, setAttributes, kompakt.
	 * @return {Object} Element.
	 */
	function BildAuswahl( props ) {
		var a = props.attributes;

		function waehlen( media ) {
			if ( media && media.url ) {
				props.setAttributes( bildAttribute( media ) );
			}
		}

		function entfernen() {
			props.setAttributes( {
				bildId: undefined,
				bildUrl: '',
				bildAlt: '',
				bildBreite: undefined,
				bildHoehe: undefined,
			} );
		}

		return el(
			be.MediaUploadCheck,
			null,
			el( be.MediaUpload, {
				onSelect: waehlen,
				allowedTypes: [ 'image' ],
				value: a.bildId,
				render: function ( o ) {
					return el(
						'div',
						{ className: 'bk-editor-bildauswahl' + ( props.kompakt ? ' is-kompakt' : '' ) },
						el(
							c.Button,
							{ variant: a.bildUrl ? 'secondary' : 'primary', onClick: o.open },
							a.bildUrl ? __( 'Bild ersetzen', 'baukasten' ) : __( 'Bild wählen', 'baukasten' )
						),
						a.bildUrl && ! props.kompakt
							? el(
									c.Button,
									{ variant: 'link', isDestructive: true, onClick: entfernen },
									__( 'Bild entfernen', 'baukasten' )
							  )
							: null
					);
				},
			} )
		);
	}

	/**
	 * Feld für den Alternativtext.
	 *
	 * @param {Object} props attributes, setAttributes.
	 * @return {Object} Element.
	 */
	function AltFeld( props ) {
		return el( c.TextareaControl, {
			label: __( 'Alternativtext', 'baukasten' ),
			help: __( 'Beschreibt das Bild für Menschen, die es nicht sehen. Leer lassen, wenn das Bild nur Dekoration ist.', 'baukasten' ),
			value: props.attributes.bildAlt || '',
			onChange: function ( wert ) {
				props.setAttributes( { bildAlt: wert } );
			},
			__nextHasNoMarginBottom: true,
		} );
	}

	/**
	 * Link-Feld mit Vorschlägen aus den eigenen Seiten.
	 *
	 * @param {Object} props label, value, onChange, help.
	 * @return {Object} Element.
	 */
	function LinkFeld( props ) {
		return el(
			'div',
			{ className: 'bk-editor-linkfeld' },
			el( be.URLInput, {
				label: props.label,
				value: props.value || '',
				onChange: function ( url ) {
					props.onChange( url );
				},
				__nextHasNoMarginBottom: true,
			} ),
			props.help ? el( 'p', { className: 'bk-editor-hilfe' }, props.help ) : null
		);
	}

	/**
	 * Feld „HTML-Anker“ im Bereich „Erweitert“.
	 *
	 * @param {Object} props attributes, setAttributes.
	 * @return {Object} Element.
	 */
	function AnkerFeld( props ) {
		return el(
			be.InspectorAdvancedControls,
			null,
			el( c.TextControl, {
				label: __( 'HTML-Anker', 'baukasten' ),
				help: __( 'Für Sprungmarken, z. B. „kontakt“ → Link auf #kontakt.', 'baukasten' ),
				value: props.attributes.anker || '',
				onChange: function ( wert ) {
					props.setAttributes( { anker: wert.replace( /[^A-Za-z0-9_-]/g, '-' ) } );
				},
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	/**
	 * Hinweis mit Link zu den Firmendaten.
	 *
	 * @param {Object} props text.
	 * @return {Object} Element.
	 */
	function FirmendatenHinweis( props ) {
		return el(
			'p',
			{ className: 'bk-editor-hilfe' },
			props.text || __( 'Telefon, E-Mail, Adresse und Öffnungszeiten kommen aus den Firmendaten.', 'baukasten' ),
			' ',
			el(
				'a',
				{ href: 'themes.php?page=baukasten', target: '_blank', rel: 'noopener' },
				__( 'Firmendaten bearbeiten (Design › Baukasten)', 'baukasten' )
			)
		);
	}

	/* Listenwerkzeuge für Blöcke mit Einträgen (Zahlen, Ablauf, Fragen). */

	function aendern( liste, index, schluessel, wert ) {
		return liste.map( function ( eintrag, i ) {
			if ( i !== index ) {
				return eintrag;
			}
			var neu = Object.assign( {}, eintrag );
			neu[ schluessel ] = wert;
			return neu;
		} );
	}

	function entfernen( liste, index ) {
		return liste.filter( function ( eintrag, i ) {
			return i !== index;
		} );
	}

	function verschieben( liste, index, richtung ) {
		var ziel = index + richtung;
		if ( ziel < 0 || ziel >= liste.length ) {
			return liste;
		}
		var neu = liste.slice();
		var tmp = neu[ ziel ];
		neu[ ziel ] = neu[ index ];
		neu[ index ] = tmp;
		return neu;
	}

	/**
	 * Kleine Werkzeugleiste je Eintrag: nach oben, nach unten, entfernen.
	 *
	 * @param {Object} props index, anzahl, minimum, onChange (neue Liste), liste.
	 * @return {Object} Element.
	 */
	function EintragWerkzeuge( props ) {
		var i = props.index;
		return el(
			'div',
			{ className: 'bk-editor-eintrag-werkzeuge' },
			el( c.Button, {
				icon: 'arrow-up-alt2',
				label: __( 'Nach vorne', 'baukasten' ),
				size: 'small',
				disabled: i === 0,
				onClick: function () {
					props.onChange( verschieben( props.liste, i, -1 ) );
				},
			} ),
			el( c.Button, {
				icon: 'arrow-down-alt2',
				label: __( 'Nach hinten', 'baukasten' ),
				size: 'small',
				disabled: i === props.liste.length - 1,
				onClick: function () {
					props.onChange( verschieben( props.liste, i, 1 ) );
				},
			} ),
			el( c.Button, {
				icon: 'trash',
				label: __( 'Entfernen', 'baukasten' ),
				size: 'small',
				isDestructive: true,
				disabled: props.liste.length <= ( props.minimum || 1 ),
				onClick: function () {
					props.onChange( entfernen( props.liste, i ) );
				},
			} )
		);
	}

	/**
	 * Knopf „Eintrag hinzufügen“.
	 *
	 * @param {Object} props liste, maximum, neu (Objekt), onChange, text.
	 * @return {Object|null} Element.
	 */
	function HinzufuegenKnopf( props ) {
		if ( props.liste.length >= props.maximum ) {
			return null;
		}
		return el(
			c.Button,
			{
				className: 'bk-editor-hinzufuegen',
				variant: 'secondary',
				icon: 'plus-alt2',
				onClick: function () {
					props.onChange( props.liste.concat( [ Object.assign( {}, props.neu ) ] ) );
				},
			},
			props.text
		);
	}

	window.baukastenEditor = {
		el: el,
		Fragment: Fragment,
		Icon: Icon,
		BildAuswahl: BildAuswahl,
		AltFeld: AltFeld,
		LinkFeld: LinkFeld,
		AnkerFeld: AnkerFeld,
		FirmendatenHinweis: FirmendatenHinweis,
		EintragWerkzeuge: EintragWerkzeuge,
		HinzufuegenKnopf: HinzufuegenKnopf,
		liste: {
			aendern: aendern,
			entfernen: entfernen,
			verschieben: verschieben,
		},
	};
} )( window.wp );
