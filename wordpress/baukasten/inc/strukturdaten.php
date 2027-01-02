<?php
/**
 * Strukturdaten (JSON-LD): LocalBusiness auf der Startseite, FAQPage aus dem Fragen-Block.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gibt ein JSON-LD-Skript aus.
 *
 * @param array $daten Strukturdaten.
 */
function baukasten_json_ld_ausgeben( $daten ) {
	$json = wp_json_encode( $daten, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );

	if ( ! $json ) {
		return;
	}

	wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
}

/**
 * LocalBusiness-Daten aus den Einstellungen – nur ausgefüllte Felder.
 *
 * @return array Leer, wenn keine Firmendaten eingetragen sind.
 */
function baukasten_localbusiness_daten() {
	$e = baukasten_einstellungen();

	$hat_daten = false;
	foreach ( array( 'firma', 'telefon', 'email', 'strasse', 'plz', 'ort', 'oeffnungszeiten' ) as $feld ) {
		if ( '' !== $e[ $feld ] ) {
			$hat_daten = true;
			break;
		}
	}

	if ( ! $hat_daten ) {
		return array();
	}

	$typen = baukasten_schema_typen();
	$daten = array(
		'@context' => 'https://schema.org',
		'@type'    => isset( $typen[ $e['typ'] ] ) ? $e['typ'] : 'LocalBusiness',
		'name'     => baukasten_firmenname(),
		'url'      => home_url( '/' ),
	);

	if ( '' !== $e['telefon'] ) {
		$daten['telephone'] = $e['telefon'];
	}

	if ( '' !== $e['email'] ) {
		$daten['email'] = $e['email'];
	}

	$adresse = array_filter(
		array(
			'streetAddress'   => $e['strasse'],
			'postalCode'      => $e['plz'],
			'addressLocality' => $e['ort'],
		),
		'strlen'
	);

	if ( $adresse ) {
		$adresse['addressCountry'] = $e['land'];
		$daten['address']          = array( '@type' => 'PostalAddress' ) + $adresse;
	}

	$zeiten = baukasten_oeffnungszeiten_schema( $e['oeffnungszeiten'] );
	if ( $zeiten ) {
		$daten['openingHours'] = $zeiten;
	}

	$logo_id = (int) get_option( 'site_logo' );
	if ( ! $logo_id ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
	}
	if ( $logo_id ) {
		$logo = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( $logo ) {
			$daten['logo']  = $logo;
			$daten['image'] = $logo;
		}
	}

	/**
	 * Filtert die LocalBusiness-Strukturdaten vor der Ausgabe.
	 *
	 * @param array $daten Strukturdaten.
	 */
	return (array) apply_filters( 'baukasten_localbusiness_daten', $daten );
}

/**
 * LocalBusiness nur auf der Startseite ausgeben.
 */
function baukasten_localbusiness_ausgeben() {
	if ( ! is_front_page() ) {
		return;
	}

	$daten = baukasten_localbusiness_daten();
	if ( $daten ) {
		baukasten_json_ld_ausgeben( $daten );
	}
}
add_action( 'wp_head', 'baukasten_localbusiness_ausgeben', 20 );

/**
 * Sammelt Fragen aus dem Fragen-Block (wird beim Rendern aufgerufen).
 *
 * @param string|null $frage   Frage als Text. Null liefert die Sammlung zurück.
 * @param string      $antwort Antwort als Text.
 * @return array<string,string> Alle gesammelten Fragen (Frage => Antwort).
 */
function baukasten_faq_sammeln( $frage = null, $antwort = '' ) {
	static $fragen = array();

	if ( null !== $frage && '' !== $frage && '' !== $antwort && ! isset( $fragen[ $frage ] ) ) {
		$fragen[ $frage ] = $antwort;
	}

	return $fragen;
}

/**
 * FAQPage aus genau den Fragen, die auf dieser Seite gerendert wurden.
 */
function baukasten_faq_ausgeben() {
	if ( ! is_singular() && ! is_front_page() ) {
		return;
	}

	$fragen = baukasten_faq_sammeln();
	if ( empty( $fragen ) ) {
		return;
	}

	$eintraege = array();
	foreach ( $fragen as $frage => $antwort ) {
		$eintraege[] = array(
			'@type'          => 'Question',
			'name'           => $frage,
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $antwort,
			),
		);
	}

	baukasten_json_ld_ausgeben(
		array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $eintraege,
		)
	);
}
add_action( 'wp_footer', 'baukasten_faq_ausgeben' );
