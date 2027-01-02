<?php
/**
 * Title: Titel der Beitragsübersicht
 * Slug: baukasten/teil-uebersicht-titel
 * Categories: baukasten
 * Description: Überschrift für Beitragsseite und Archive.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

if ( is_home() ) {
	$bk_seite = (int) get_option( 'page_for_posts' );
	$bk_titel = $bk_seite ? get_the_title( $bk_seite ) : __( 'Aktuelles', 'baukasten' );
	echo baukasten_m_ueberschrift( wp_strip_all_tags( $bk_titel ), 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
} else {
	echo baukasten_m_block( 'query-title', array( 'type' => 'archive' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block-Attribute, serialisiert.
	echo baukasten_m_block( 'term-description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block ohne Attribute.
}
