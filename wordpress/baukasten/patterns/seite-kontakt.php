<?php
/**
 * Title: Seite: Kontakt
 * Slug: baukasten/seite-kontakt
 * Categories: baukasten-seiten, baukasten
 * Keywords: kontakt, anfrage, formular, anfahrt
 * Description: Kontaktseite: kleines Startbild, Kontaktdaten neben dem Formular und häufige Fragen.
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
		'ueberschrift'  => __( 'Kontakt', 'baukasten' ),
		'text'          => __( 'Schreiben Sie uns oder rufen Sie an – wir freuen uns auf Ihre Anfrage.', 'baukasten' ),
		'hoehe'         => 'klein',
		'knopf1Text'    => '',
		'knopf1Link'    => '',
	)
);

echo baukasten_muster_kontakt();

echo baukasten_muster_fragen(
	array(
		'titel'  => __( 'Bevor Sie schreiben', 'baukasten' ),
		'fragen' => array(
			array(
				'frage'   => __( 'Wie schnell antworten Sie?', 'baukasten' ),
				'antwort' => __( 'In der Regel am selben oder am nächsten Werktag.', 'baukasten' ),
			),
			array(
				'frage'   => __( 'Was sollte in der Anfrage stehen?', 'baukasten' ),
				'antwort' => __( 'Ort, ungefähre Fläche, gewünschte Leistung und wie oft sie gebraucht wird. Fotos können Sie gern später per E-Mail schicken.', 'baukasten' ),
			),
		),
	)
);
// phpcs:enable
