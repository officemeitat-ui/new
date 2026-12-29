<?php
/**
 * Kontaktseite im ME-IT-Stil (seit 2.60.0): Antwort mit türkisem Anruf-Feld, Formular und Kontaktkarte ruhig gerahmt.
 *
 * Der gespeicherte Inhalt bleibt unverändert, das Feld kommt erst beim Ausgeben dazu. Alle Angaben stammen aus
 * dem Customizer (Firmendaten). Aussehen: assets/css/kontakt.css.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/** Ist die aufgerufene Seite die Kontaktseite? */
function meit_ist_kontakt() {
	return ! is_admin() && did_action( 'wp' ) && is_page( array( 'contact', 'kontakt' ) );
}

/**
 * Kasten „Kurz gesagt“ in Text und Anruf-Feld teilen.
 *
 * @param string $html Fertiges HTML des Blocks.
 * @return string
 */
function meit_kontakt_kasten( $html ) {
	if ( ! preg_match( '#^(\s*<div\b[^>]*class="[^"]*\bmeit-answer\b)([^"]*"[^>]*>)(.*)(</div>\s*)$#s', $html, $m ) ) {
		return $html;
	}
	$mail = antispambot( meit_opt( 'email' ) );
	$feld = '<p class="kt-feld__kopf">' . esc_html__( 'Rufen Sie uns an', 'meit' ) . '</p>'
		. '<a class="kt-tel" href="' . esc_url( meit_phone_href() ) . '"><span class="kt-ring" aria-hidden="true">' . meit_icon( 'phone' ) . '</span><span>' . str_replace( ' ', '&nbsp;', esc_html( meit_opt( 'phone' ) ) ) . '</span></a>'
		. '<p class="kt-status">' . meit_open_status( 'kt-open' ) . '</p>'
		. '<ul class="kt-wege"><li><a href="mailto:' . esc_attr( $mail ) . '">' . meit_icon( 'mail' ) . '<span>' . esc_html__( 'E-Mail schreiben', 'meit' ) . '</span></a></li>';
	if ( meit_maps_href() ) {
		$feld .= '<li><a href="' . esc_url( meit_maps_href() ) . '" target="_blank" rel="noopener">' . meit_icon( 'map-pin' ) . '<span>' . esc_html__( 'Route in Google Maps', 'meit' ) . '</span></a></li>';
	}
	return $m[1] . ' kt-kasten' . $m[2] . '<div class="kt-text">' . $m[3] . '</div><div class="kt-feld">' . $feld . '</ul></div>' . $m[4];
}

add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		static $fertig = false;
		if ( $fertig || ! meit_ist_kontakt() || false === strpos( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '', 'meit-answer' ) ) {
			return $html;
		}
		$fertig = true;
		return meit_kontakt_kasten( $html );
	},
	10,
	2
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( meit_ist_kontakt() ) {
			$classes[] = 'meit-kt';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( meit_ist_kontakt() ) {
			$deps = array_values( array_filter( array( 'meit-main', 'meit-motion', 'meit-light', 'meit-brand', 'meit-natur' ), 'wp_style_is' ) );
			wp_enqueue_style( 'meit-kontakt', MEIT_URI . '/assets/css/kontakt.css', $deps, meit_asset_version( 'assets/css/kontakt.css' ) );
		}
	},
	25
);
