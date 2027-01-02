<?php
/**
 * Title: Seite: Leistung
 * Slug: baukasten/seite-leistung
 * Categories: baukasten-seiten, baukasten
 * Keywords: leistung, service, dienstleistung, unterseite
 * Description: Unterseite für eine Leistung: kurzes Startbild, Beschreibung mit Leistungsumfang, Ablauf, Fragen und Aufruf.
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
		'ueberschrift' => __( 'Stiegenhausreinigung', 'baukasten' ),
		'text'         => __( 'Saubere Stiegenhäuser, gepflegte Eingänge und klare Intervalle – für Hausverwaltungen, Eigentümergemeinschaften und Betriebe.', 'baukasten' ),
		'hoehe'        => 'mittel',
	)
);

echo baukasten_muster_bild_text(
	array(
		'vorzeile' => __( 'Die Leistung', 'baukasten' ),
		'titel'    => __( 'Das ist bei uns enthalten', 'baukasten' ),
		'text'     => __( 'Hier beschreiben Sie in zwei, drei Sätzen, was die Leistung umfasst und für wen sie gedacht ist.', 'baukasten' ),
		'punkte'   => array(
			__( 'Stufen, Podeste und Geländer reinigen', 'baukasten' ),
			__( 'Eingangsbereich, Lift und Briefkästen', 'baukasten' ),
			__( 'Fenster im Stiegenhaus nach Vereinbarung', 'baukasten' ),
			__( 'Reinigungsplan zum Aushängen', 'baukasten' ),
		),
		'knopf'    => array(
			'text' => __( 'Angebot anfragen', 'baukasten' ),
			'link' => baukasten_link( '/kontakt/' ),
		),
		'bild'     => 'karte-2.svg',
		'seite'    => 'rechts',
	)
);

echo baukasten_muster_ablauf();

echo baukasten_muster_fragen(
	array(
		'titel'  => __( 'Fragen zur Stiegenhausreinigung', 'baukasten' ),
		'fragen' => array(
			array(
				'frage'   => __( 'Wie oft sollte ein Stiegenhaus gereinigt werden?', 'baukasten' ),
				'antwort' => __( 'Das hängt von der Nutzung ab. Üblich ist eine Reinigung pro Woche; bei viel Verkehr auch öfter.', 'baukasten' ),
			),
			array(
				'frage'   => __( 'Wer bekommt den Reinigungsplan?', 'baukasten' ),
				'antwort' => __( 'Wir hängen den Plan im Haus aus und schicken ihn auf Wunsch auch an die Hausverwaltung.', 'baukasten' ),
			),
			array(
				'frage'   => __( 'Was passiert, wenn ein Termin ausfällt?', 'baukasten' ),
				'antwort' => __( 'Wir holen den Termin so rasch wie möglich nach und informieren Sie vorab.', 'baukasten' ),
			),
		),
	)
);

echo baukasten_muster_aufruf();
// phpcs:enable
