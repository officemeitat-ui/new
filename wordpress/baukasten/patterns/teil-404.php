<?php
/**
 * Title: Seite nicht gefunden (404)
 * Slug: baukasten/teil-404
 * Categories: baukasten
 * Description: Inhalt der Fehlerseite mit Suche und Link zur Startseite.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

$bk_inner  = baukasten_m_absatz( __( 'Fehler 404', 'baukasten' ), 'bk-vorzeile' );
$bk_inner .= baukasten_m_ueberschrift( __( 'Diese Seite gibt es nicht (mehr)', 'baukasten' ), 1 );
$bk_inner .= baukasten_m_absatz( __( 'Vielleicht hat sich die Adresse geändert. Suchen Sie hier weiter oder gehen Sie zur Startseite.', 'baukasten' ), 'bk-einleitung' );
$bk_inner .= baukasten_m_block(
	'search',
	array(
		'label'      => __( 'Suche', 'baukasten' ),
		'buttonText' => __( 'Suchen', 'baukasten' ),
	)
);
$bk_inner .= baukasten_m_knoepfe(
	array(
		array(
			'text' => __( 'Zur Startseite', 'baukasten' ),
			'link' => baukasten_link( '/' ),
		),
	)
);

echo baukasten_m_abschnitt( $bk_inner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in den Bausteinen maskiert.
