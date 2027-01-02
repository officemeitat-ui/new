<?php
/**
 * Title: Seite: Über uns
 * Slug: baukasten/seite-ueber-uns
 * Categories: baukasten-seiten, baukasten
 * Keywords: über uns, team, firma, geschichte
 * Description: Über-uns-Seite: Startbild, Geschichte mit Foto, Zahlen, Werte und Aufruf.
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1400
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- alle Bausteine maskieren selbst (inc/muster.php).
echo baukasten_muster_held(
	array(
		'ueberschrift' => __( 'Über uns', 'baukasten' ),
		'text'         => __( 'Ein Betrieb aus der Region – mit festen Teams, kurzen Wegen und viel Erfahrung.', 'baukasten' ),
		'hoehe'        => 'mittel',
		'bildUrl'      => baukasten_bild_url( 'team.svg' ),
		'bildBreite'   => 1000,
		'bildHoehe'    => 800,
	)
);

echo baukasten_muster_bild_text(
	array(
		'vorzeile' => __( 'Unsere Geschichte', 'baukasten' ),
		'titel'    => __( 'Wie alles begann', 'baukasten' ),
		'text'     => __( 'Erzählen Sie hier kurz, seit wann es den Betrieb gibt, wer dahintersteht und was Ihnen bei der Arbeit wichtig ist. Zwei bis vier Sätze reichen.', 'baukasten' ),
		'punkte'   => array(),
		'knopf'    => array(),
		'bild'     => 'karte-1.svg',
	)
);

echo baukasten_muster_zahlen( array( 'hintergrund' => 'contrast' ) );

echo baukasten_muster_vorteile(
	array(
		'vorzeile' => __( 'Unsere Werte', 'baukasten' ),
		'titel'    => __( 'Wofür wir stehen', 'baukasten' ),
	)
);

echo baukasten_muster_aufruf(
	array(
		'ueberschrift' => __( 'Lernen wir uns kennen', 'baukasten' ),
		'text'         => __( 'Wir kommen gern vorbei, sehen uns alles an und beraten Sie unverbindlich.', 'baukasten' ),
		'knopfText'    => __( 'Termin vereinbaren', 'baukasten' ),
	)
);
// phpcs:enable
