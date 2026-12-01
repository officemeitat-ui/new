<?php
/**
 * SVG-Symbole aus assets/icons.
 *
 * Inline in PHP: meit_icon( 'shield' ).
 * Im Editor ohne Code: einer Gruppe die CSS-Klasse "meit-card meit-icon-shield" geben –
 * das Symbol wird dann über eine CSS-Maske gezeichnet (siehe main.css).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline-SVG zurückgeben.
 *
 * @param string $name  Dateiname ohne .svg.
 * @param string $class Zusätzliche Klassen.
 * @return string
 */
function meit_icon( $name, $class = '' ) {
	static $cache = array();
	$name = sanitize_key( $name );
	if ( ! isset( $cache[ $name ] ) ) {
		$file           = MEIT_DIR . '/assets/icons/' . $name . '.svg';
		$cache[ $name ] = file_exists( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( '' === $cache[ $name ] ) {
		return '';
	}
	$classes = trim( 'meit-svg meit-svg--' . $name . ' ' . $class );
	return preg_replace( '/^<svg /', '<svg class="' . esc_attr( $classes ) . '" focusable="false" ', $cache[ $name ], 1 );
}

/**
 * Liste aller verfügbaren Symbole (für Hilfe-Texte im Admin).
 *
 * @return string[]
 */
function meit_icon_names() {
	$files = glob( MEIT_DIR . '/assets/icons/*.svg' );
	return array_map(
		function ( $f ) {
			return basename( $f, '.svg' );
		},
		$files ? $files : array()
	);
}
