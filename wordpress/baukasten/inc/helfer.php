<?php
/**
 * Kleine Helfer, die Blöcke, Muster und Einstellungen gemeinsam nutzen.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standardwerte der Theme-Einstellungen (Design > Baukasten).
 *
 * @return array<string,string>
 */
function baukasten_einstellungen_standard() {
	return array(
		'firma'           => '',
		'telefon'         => '',
		'email'           => '',
		'strasse'         => '',
		'plz'             => '',
		'ort'             => '',
		'land'            => 'AT',
		'oeffnungszeiten' => '',
		'empfaenger'      => '',
		'bewertung_url'   => '',
		'typ'             => 'LocalBusiness',
	);
}

/**
 * Alle gespeicherten Einstellungen, ergänzt um Standardwerte.
 *
 * @return array<string,string>
 */
function baukasten_einstellungen() {
	$standard    = baukasten_einstellungen_standard();
	$gespeichert = get_option( 'baukasten_einstellungen', array() );

	if ( ! is_array( $gespeichert ) ) {
		$gespeichert = array();
	}

	$werte = array_merge( $standard, array_intersect_key( $gespeichert, $standard ) );

	foreach ( $werte as $schluessel => $wert ) {
		$werte[ $schluessel ] = is_scalar( $wert ) ? (string) $wert : '';
	}

	return $werte;
}

/**
 * Ein einzelner Einstellungswert.
 *
 * @param string $schluessel Name des Feldes.
 * @return string
 */
function baukasten_einstellung( $schluessel ) {
	$werte = baukasten_einstellungen();
	return isset( $werte[ $schluessel ] ) ? $werte[ $schluessel ] : '';
}

/**
 * Firmenname aus den Einstellungen, sonst der Website-Titel.
 *
 * @return string
 */
function baukasten_firmenname() {
	$firma = baukasten_einstellung( 'firma' );
	return '' !== $firma ? $firma : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}

/**
 * Bereinigt eine Telefonnummer für die Anzeige (Ziffern, Leerzeichen, + ( ) / -).
 *
 * @param string $nummer Eingabe.
 * @return string
 */
function baukasten_telefon_bereinigen( $nummer ) {
	$nummer = sanitize_text_field( (string) $nummer );
	$nummer = preg_replace( '/[^0-9+()\/\-\s]/', '', $nummer );
	$nummer = preg_replace( '/\s+/', ' ', (string) $nummer );
	return trim( substr( (string) $nummer, 0, 40 ) );
}

/**
 * Macht aus einer Telefonnummer einen tel:-Link („+43 1 234 56 78“ → „tel:+4312345678“).
 *
 * @param string $nummer Telefonnummer wie angezeigt.
 * @return string Leer, wenn keine Ziffern enthalten sind.
 */
function baukasten_tel_href( $nummer ) {
	$nummer = trim( (string) $nummer );
	if ( '' === $nummer ) {
		return '';
	}

	$plus    = ( 0 === strpos( $nummer, '+' ) );
	$ziffern = preg_replace( '/\D+/', '', $nummer );

	if ( '' === $ziffern ) {
		return '';
	}

	if ( ! $plus && 0 === strpos( $ziffern, '00' ) ) {
		$ziffern = substr( $ziffern, 2 );
		$plus    = true;
	}

	return 'tel:' . ( $plus ? '+' : '' ) . $ziffern;
}

/**
 * Adresse als Zeilen („Musterstraße 1“, „1010 Wien“).
 *
 * @return string[]
 */
function baukasten_adresse_zeilen() {
	$e      = baukasten_einstellungen();
	$zeilen = array();

	if ( '' !== $e['strasse'] ) {
		$zeilen[] = $e['strasse'];
	}

	$ort = trim( $e['plz'] . ' ' . $e['ort'] );
	if ( '' !== $ort ) {
		$zeilen[] = $ort;
	}

	return $zeilen;
}

/**
 * Öffnungszeiten als Zeilen, so wie sie eingetragen wurden.
 *
 * @param string|null $text Optionaler Text, sonst aus den Einstellungen.
 * @return string[]
 */
function baukasten_oeffnungszeiten_zeilen( $text = null ) {
	if ( null === $text ) {
		$text = baukasten_einstellung( 'oeffnungszeiten' );
	}

	$zeilen = preg_split( '/\r\n|\r|\n/', (string) $text );
	$zeilen = array_map( 'trim', is_array( $zeilen ) ? $zeilen : array() );

	return array_values( array_filter( $zeilen, 'strlen' ) );
}

/**
 * Wandelt frei eingetippte Öffnungszeiten in das schema.org-Format „Mo-Fr 07:00-17:00“ um.
 *
 * Verstanden werden u. a. „Mo–Fr 7–17 Uhr“, „Mo. bis Fr.: 07:30 - 16:00“,
 * „Sa 8:00–12:00“, „Mo, Mi 8–12 und 13–17“ und „täglich 0–24“.
 * Zeilen ohne Uhrzeit (z. B. „Feiertage geschlossen“) werden übersprungen.
 *
 * @param string $text Öffnungszeiten, eine Angabe pro Zeile.
 * @return string[]
 */
function baukasten_oeffnungszeiten_schema( $text ) {
	$tage = array(
		'montag'     => 'Mo',
		'dienstag'   => 'Tu',
		'mittwoch'   => 'We',
		'donnerstag' => 'Th',
		'freitag'    => 'Fr',
		'samstag'    => 'Sa',
		'sonntag'    => 'Su',
		'mo'         => 'Mo',
		'di'         => 'Tu',
		'mi'         => 'We',
		'do'         => 'Th',
		'fr'         => 'Fr',
		'sa'         => 'Sa',
		'so'         => 'Su',
	);

	$ergebnis = array();

	foreach ( baukasten_oeffnungszeiten_zeilen( $text ) as $zeile ) {
		$z = function_exists( 'mb_strtolower' ) ? mb_strtolower( $zeile, 'UTF-8' ) : strtolower( $zeile );

		if ( preg_match( '/geschlossen|vereinbarung|feiertag/u', $z ) ) {
			continue;
		}

		// Gedankenstriche und „bis“ werden zu einem einfachen Bindestrich.
		$z = str_replace( array( "\xE2\x80\x93", "\xE2\x80\x94", "\xE2\x88\x92" ), '-', $z );
		$z = preg_replace( '/\bbis\b/u', '-', $z );
		$z = preg_replace( '/\buhr\b/u', ' ', $z );

		if ( ! preg_match( '/^([^0-9]*)([0-9].*)$/u', (string) $z, $teile ) ) {
			continue;
		}

		$tagteil  = preg_replace( '/[.:]/', ' ', $teile[1] );
		$zeitteil = $teile[2];

		// Tage lesen.
		$gruppen = array();
		if ( false !== strpos( $tagteil, 'täglich' ) || false !== strpos( $tagteil, 'taeglich' ) ) {
			$gruppen[] = 'Mo-Su';
		} else {
			preg_match_all( '/\b(montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag|mo|di|mi|do|fr|sa|so)\b|(-)/u', (string) $tagteil, $treffer, PREG_SET_ORDER );

			$bereich = false;
			foreach ( $treffer as $t ) {
				if ( isset( $t[2] ) && '-' === $t[2] ) {
					$bereich = ! empty( $gruppen );
					continue;
				}
				$tag = $tage[ $t[1] ];
				if ( $bereich ) {
					$gruppen[ count( $gruppen ) - 1 ] .= '-' . $tag;
					$bereich                           = false;
				} else {
					$gruppen[] = $tag;
				}
			}
		}

		if ( empty( $gruppen ) ) {
			continue;
		}

		// Uhrzeiten lesen (auch mehrere Bereiche pro Zeile).
		preg_match_all( '/(\d{1,2})(?:[:.](\d{2}))?\s*-\s*(\d{1,2})(?:[:.](\d{2}))?/', (string) $zeitteil, $zeiten, PREG_SET_ORDER );

		foreach ( $zeiten as $zeit ) {
			$von_h = (int) $zeit[1];
			$von_m = isset( $zeit[2] ) && '' !== $zeit[2] ? (int) $zeit[2] : 0;
			$bis_h = (int) $zeit[3];
			$bis_m = isset( $zeit[4] ) && '' !== $zeit[4] ? (int) $zeit[4] : 0;

			if ( $von_h > 24 || $bis_h > 24 || $von_m > 59 || $bis_m > 59 ) {
				continue;
			}
			if ( 24 === $bis_h ) {
				$bis_h = 23;
				$bis_m = 59;
			}
			if ( 24 === $von_h ) {
				continue;
			}

			$ergebnis[] = sprintf( '%s %02d:%02d-%02d:%02d', implode( ',', $gruppen ), $von_h, $von_m, $bis_h, $bis_m );
		}
	}

	return array_values( array_unique( $ergebnis ) );
}

/**
 * Pfade der eigenen Symbole (24×24, Strich). Werden in PHP und im Editor genutzt.
 *
 * @return array<string,string[]>
 */
function baukasten_icon_pfade() {
	return array(
		'telefon' => array( 'M5.2 3.8h3.3l1.6 4.1-2.1 1.4a11.3 11.3 0 0 0 6.7 6.7l1.4-2.1 4.1 1.6v3.3a1.9 1.9 0 0 1-2 1.9A16.7 16.7 0 0 1 3.3 5.8a1.9 1.9 0 0 1 1.9-2z' ),
		'mail'    => array( 'M3.5 6h17v12h-17z', 'M4 6.6l8 6.4 8-6.4' ),
		'ort'     => array( 'M12 21s-6.5-5.7-6.5-11a6.5 6.5 0 0 1 13 0c0 5.3-6.5 11-6.5 11z', 'M12 7.6a2.4 2.4 0 1 0 0 4.8 2.4 2.4 0 1 0 0-4.8z' ),
		'uhr'     => array( 'M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 1 0 0-17z', 'M12 7.5V12l3 2' ),
		'stern'   => array( 'M12 3.6l2.6 5.2 5.7.8-4.1 4 1 5.7-5.2-2.7-5.2 2.7 1-5.7-4.1-4 5.7-.8z' ),
		'pfeil'   => array( 'M4.5 12h15', 'M13.5 6l6 6-6 6' ),
		'anfrage' => array( 'M4 5h16v10.5H9.5L5 19.5v-4H4z', 'M8 9.2h8', 'M8 12.2h5' ),
		'haken'   => array( 'M5 12.5l4.5 4.5L19 7.5' ),
		'plus'    => array( 'M12 5v14', 'M5 12h14' ),
	);
}

/**
 * Erlaubte SVG-Elemente für wp_kses().
 *
 * @return array<string,array<string,bool>>
 */
function baukasten_svg_kses() {
	return array(
		'svg'  => array(
			'class'           => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'xmlns'           => true,
		),
		'path' => array(
			'd' => true,
		),
	);
}

/**
 * Liefert ein Symbol als SVG-Markup.
 *
 * @param string $name   Schlüssel aus baukasten_icon_pfade().
 * @param string $klasse Zusätzliche CSS-Klasse.
 * @return string
 */
function baukasten_icon( $name, $klasse = '' ) {
	$pfade = baukasten_icon_pfade();
	if ( ! isset( $pfade[ $name ] ) ) {
		return '';
	}

	$inhalt = '';
	foreach ( $pfade[ $name ] as $d ) {
		$inhalt .= '<path d="' . esc_attr( $d ) . '"/>';
	}

	$svg = sprintf(
		'<svg class="%1$s" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%2$s</svg>',
		esc_attr( trim( 'bk-icon bk-icon--' . $name . ' ' . $klasse ) ),
		$inhalt
	);

	return wp_kses( $svg, baukasten_svg_kses() );
}

/**
 * HTML-Anker aus den Blockattributen (Feld „HTML-Anker“).
 *
 * @param array $attributes Blockattribute.
 * @return string
 */
function baukasten_anker( $attributes ) {
	if ( empty( $attributes['anker'] ) || ! is_string( $attributes['anker'] ) ) {
		return '';
	}
	return sanitize_title( $attributes['anker'] );
}

/**
 * Wandelt den Fokuspunkt eines Bildes in CSS um („50% 30%“).
 *
 * @param mixed $fokus Array mit x und y zwischen 0 und 1.
 * @return string
 */
function baukasten_fokus_css( $fokus ) {
	$x = 0.5;
	$y = 0.5;

	if ( is_array( $fokus ) ) {
		if ( isset( $fokus['x'] ) && is_numeric( $fokus['x'] ) ) {
			$x = max( 0, min( 1, (float) $fokus['x'] ) );
		}
		if ( isset( $fokus['y'] ) && is_numeric( $fokus['y'] ) ) {
			$y = max( 0, min( 1, (float) $fokus['y'] ) );
		}
	}

	return sprintf( '%s%% %s%%', round( $x * 100, 1 ), round( $y * 100, 1 ) );
}

/**
 * Baut ein <img> aus den Bildattributen eines Blocks (bildId, bildUrl, bildAlt, bildBreite, bildHoehe).
 *
 * Mediathek-Bilder laufen über wp_get_attachment_image() (srcset, Breite/Höhe).
 * Bilder ohne ID (z. B. Platzhalter aus dem Theme) bekommen die gespeicherte Breite/Höhe.
 *
 * @param array $attrs Blockattribute.
 * @param array $opt   groesse, klasse, lazy (bool), prioritaet (bool), sizes, style.
 * @return string
 */
function baukasten_bild_html( $attrs, $opt = array() ) {
	$opt = wp_parse_args(
		$opt,
		array(
			'groesse'    => 'large',
			'klasse'     => '',
			'lazy'       => true,
			'prioritaet' => false,
			'sizes'      => '',
			'style'      => '',
		)
	);

	$id  = isset( $attrs['bildId'] ) ? absint( $attrs['bildId'] ) : 0;
	$alt = isset( $attrs['bildAlt'] ) && is_string( $attrs['bildAlt'] ) ? wp_strip_all_tags( $attrs['bildAlt'] ) : '';

	if ( $id && wp_attachment_is_image( $id ) ) {
		$bild_attr = array(
			'class'    => $opt['klasse'],
			'decoding' => 'async',
			'loading'  => $opt['lazy'] ? 'lazy' : false,
		);
		if ( '' !== $alt ) {
			$bild_attr['alt'] = $alt;
		}
		if ( $opt['prioritaet'] ) {
			$bild_attr['fetchpriority'] = 'high';
		}
		if ( '' !== $opt['sizes'] ) {
			$bild_attr['sizes'] = $opt['sizes'];
		}
		if ( '' !== $opt['style'] ) {
			$bild_attr['style'] = $opt['style'];
		}

		$html = wp_get_attachment_image( $id, $opt['groesse'], false, $bild_attr );
		if ( $html ) {
			return $html;
		}
	}

	$url = isset( $attrs['bildUrl'] ) && is_string( $attrs['bildUrl'] ) ? $attrs['bildUrl'] : '';
	if ( '' === $url ) {
		return '';
	}

	$breite = isset( $attrs['bildBreite'] ) ? absint( $attrs['bildBreite'] ) : 0;
	$hoehe  = isset( $attrs['bildHoehe'] ) ? absint( $attrs['bildHoehe'] ) : 0;

	$html = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"';
	if ( $breite && $hoehe ) {
		$html .= ' width="' . esc_attr( (string) $breite ) . '" height="' . esc_attr( (string) $hoehe ) . '"';
	}
	if ( '' !== $opt['klasse'] ) {
		$html .= ' class="' . esc_attr( $opt['klasse'] ) . '"';
	}
	$html .= ' decoding="async"';
	if ( $opt['lazy'] ) {
		$html .= ' loading="lazy"';
	}
	if ( $opt['prioritaet'] ) {
		$html .= ' fetchpriority="high"';
	}
	if ( '' !== $opt['style'] ) {
		$html .= ' style="' . esc_attr( $opt['style'] ) . '"';
	}

	return $html . ' />';
}

/**
 * Liest eine Link-Adresse aus den Block-Attributen.
 *
 * Gibt nur Adressen mit erlaubtem Protokoll zurück (http, https, mailto, tel
 * und relative Pfade), sonst einen leeren Text – der Knopf wird dann nicht
 * ausgegeben.
 *
 * @param array  $attrs     Block-Attribute.
 * @param string $schluessel Name des Attributs.
 * @return string Unmaskierte, aber geprüfte Adresse.
 */
function baukasten_link_attribut( $attrs, $schluessel ) {
	if ( ! isset( $attrs[ $schluessel ] ) || ! is_string( $attrs[ $schluessel ] ) ) {
		return '';
	}
	$url = trim( $attrs[ $schluessel ] );
	if ( '' === $url ) {
		return '';
	}
	return '' === esc_url( $url ) ? '' : $url;
}

/**
 * Text aus einem Rich-Text-Attribut, ohne HTML (für Knöpfe und Beschriftungen).
 *
 * @param array  $attributes Blockattribute.
 * @param string $schluessel Attributname.
 * @return string Unmaskierter Text – beim Ausgeben esc_html() verwenden.
 */
function baukasten_klartext( $attributes, $schluessel ) {
	if ( empty( $attributes[ $schluessel ] ) || ! is_string( $attributes[ $schluessel ] ) ) {
		return '';
	}
	return trim( html_entity_decode( wp_strip_all_tags( $attributes[ $schluessel ] ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Inline-HTML, das in Überschriften und Texten der Blöcke erlaubt ist.
 *
 * @return array
 */
function baukasten_inline_kses() {
	return array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'mark'   => array( 'class' => true ),
		'span'   => array( 'class' => true ),
		'a'      => array(
			'href'   => true,
			'rel'    => true,
			'target' => true,
		),
	);
}

/**
 * Prüft, ob gerade eine Vorschau im Editor gerendert wird (REST-Anfrage).
 *
 * @return bool
 */
function baukasten_ist_editor_vorschau() {
	if ( function_exists( 'wp_is_serving_rest_request' ) ) {
		return wp_is_serving_rest_request();
	}
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}
