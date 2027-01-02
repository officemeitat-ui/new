<?php
/**
 * Bausteine für die Muster (patterns/*.php).
 *
 * Die Muster-Dateien rufen diese Funktionen auf, damit Abschnitte wie „Leistungen“
 * auf der Startseite und auf der Leistungsseite gleich aufgebaut sind, aber eigene
 * Texte haben können. Alle Texte werden hier maskiert; Block-Attribute laufen über
 * serialize_block_attributes() wie im Editor.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse eines Platzhalterbilds aus assets/bilder/.
 *
 * @param string $datei Dateiname.
 * @return string
 */
function baukasten_bild_url( $datei ) {
	return get_theme_file_uri( 'assets/bilder/' . $datei );
}

/**
 * Interner Link relativ zur Startseite (funktioniert auch in Unterordner-Installationen).
 *
 * @param string $pfad Pfad, z. B. „/kontakt/“.
 * @return string
 */
function baukasten_link( $pfad ) {
	return home_url( $pfad );
}

/**
 * Block-Kommentar mit optionalem Inhalt.
 *
 * @param string      $name  Blockname ohne „core/“.
 * @param array       $attrs Attribute.
 * @param string|null $inner Inneres Markup; null = selbstschließend.
 * @return string
 */
function baukasten_m_block( $name, $attrs = array(), $inner = null ) {
	$json = empty( $attrs ) ? '' : ' ' . serialize_block_attributes( $attrs );

	if ( null === $inner ) {
		return '<!-- wp:' . $name . $json . ' /-->' . "\n";
	}

	return '<!-- wp:' . $name . $json . ' -->' . "\n" . $inner . "\n" . '<!-- /wp:' . $name . ' -->' . "\n";
}

/**
 * Überschrift (core/heading).
 *
 * @param string $text   Text (wird maskiert).
 * @param int    $ebene  1–6.
 * @param string $klasse Zusätzliche Klasse.
 * @return string
 */
function baukasten_m_ueberschrift( $text, $ebene = 2, $klasse = '' ) {
	$ebene   = max( 1, min( 6, (int) $ebene ) );
	$attrs   = array();
	$klassen = array( 'wp-block-heading' );

	if ( 2 !== $ebene ) {
		$attrs['level'] = $ebene;
	}
	if ( '' !== $klasse ) {
		$attrs['className'] = $klasse;
		$klassen[]          = $klasse;
	}

	return baukasten_m_block(
		'heading',
		$attrs,
		'<h' . $ebene . ' class="' . esc_attr( implode( ' ', $klassen ) ) . '">' . esc_html( $text ) . '</h' . $ebene . '>'
	);
}

/**
 * Absatz (core/paragraph).
 *
 * @param string $text   Text (wird maskiert).
 * @param string $klasse Zusätzliche Klasse.
 * @return string
 */
function baukasten_m_absatz( $text, $klasse = '' ) {
	return baukasten_m_absatz_html( esc_html( $text ), $klasse );
}

/**
 * Absatz mit bereits sicherem HTML (z. B. Links).
 *
 * @param string $html   HTML, läuft durch wp_kses_post().
 * @param string $klasse Zusätzliche Klasse.
 * @return string
 */
function baukasten_m_absatz_html( $html, $klasse = '' ) {
	$attrs = array();
	$tag   = '<p>';

	if ( '' !== $klasse ) {
		$attrs['className'] = $klasse;
		$tag                = '<p class="' . esc_attr( $klasse ) . '">';
	}

	return baukasten_m_block( 'paragraph', $attrs, $tag . wp_kses_post( $html ) . '</p>' );
}

/**
 * Knopfgruppe (core/buttons).
 *
 * @param array  $knoepfe Liste aus [ text, link, stil ].
 * @param string $klasse  Zusätzliche Klasse der Gruppe.
 * @return string
 */
function baukasten_m_knoepfe( $knoepfe, $klasse = '' ) {
	$inner = '';

	foreach ( $knoepfe as $knopf ) {
		$attrs   = array();
		$klassen = 'wp-block-button';

		if ( ! empty( $knopf['stil'] ) ) {
			$attrs['className'] = 'is-style-' . $knopf['stil'];
			$klassen           .= ' is-style-' . $knopf['stil'];
		}

		$inner .= baukasten_m_block(
			'button',
			$attrs,
			'<div class="' . esc_attr( $klassen ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $knopf['link'] ) . '">' . esc_html( $knopf['text'] ) . '</a></div>'
		);
	}

	$attrs   = array();
	$klassen = 'wp-block-buttons';
	if ( '' !== $klasse ) {
		$attrs['className'] = $klasse;
		$klassen           .= ' ' . $klasse;
	}

	return baukasten_m_block( 'buttons', $attrs, '<div class="' . esc_attr( $klassen ) . '">' . $inner . '</div>' );
}

/**
 * Aufzählung (core/list) mit Häkchen-Stil.
 *
 * @param string[] $punkte Listenpunkte.
 * @return string
 */
function baukasten_m_liste( $punkte ) {
	$inner = '';
	foreach ( $punkte as $punkt ) {
		$inner .= baukasten_m_block( 'list-item', array(), '<li>' . esc_html( $punkt ) . '</li>' );
	}

	return baukasten_m_block(
		'list',
		array( 'className' => 'is-style-haken' ),
		'<ul class="wp-block-list is-style-haken">' . $inner . '</ul>'
	);
}

/**
 * Gruppe (core/group).
 *
 * @param string $inner Inneres Markup.
 * @param array  $args  tagName, className, align, backgroundColor, textColor, layout.
 * @return string
 */
function baukasten_m_gruppe( $inner, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'tagName'         => 'div',
			'className'       => '',
			'align'           => '',
			'backgroundColor' => '',
			'textColor'       => '',
			'layout'          => array( 'type' => 'constrained' ),
		)
	);

	$attrs   = array();
	$klassen = array( 'wp-block-group' );

	if ( 'div' !== $args['tagName'] ) {
		$attrs['tagName'] = $args['tagName'];
	}
	if ( '' !== $args['align'] ) {
		$attrs['align'] = $args['align'];
		$klassen[]      = 'align' . $args['align'];
	}
	if ( '' !== $args['className'] ) {
		$attrs['className'] = $args['className'];
		$klassen[]          = $args['className'];
	}
	if ( '' !== $args['backgroundColor'] ) {
		$attrs['backgroundColor'] = $args['backgroundColor'];
		$klassen[]                = 'has-' . $args['backgroundColor'] . '-background-color';
		$klassen[]                = 'has-background';
	}
	if ( '' !== $args['textColor'] ) {
		$attrs['textColor'] = $args['textColor'];
		$klassen[]          = 'has-' . $args['textColor'] . '-color';
		$klassen[]          = 'has-text-color';
	}
	if ( ! empty( $args['layout'] ) ) {
		$attrs['layout'] = $args['layout'];
	}

	$tag = tag_escape( $args['tagName'] );

	return baukasten_m_block(
		'group',
		$attrs,
		'<' . $tag . ' class="' . esc_attr( implode( ' ', $klassen ) ) . '">' . "\n" . $inner . '</' . $tag . '>'
	);
}

/**
 * Vollbreiter Abschnitt mit einheitlichem Abstand.
 *
 * @param string $inner       Inhalt.
 * @param string $hintergrund Farb-Slug oder leer.
 * @param string $extra       Zusätzliche Klasse.
 * @return string
 */
function baukasten_m_abschnitt( $inner, $hintergrund = '', $extra = '' ) {
	return baukasten_m_gruppe(
		$inner,
		array(
			'tagName'         => 'section',
			'align'           => 'full',
			'className'       => trim( 'bk-abschnitt ' . $extra ),
			'backgroundColor' => $hintergrund,
		)
	);
}

/**
 * Kopf eines Abschnitts: kleine Vorzeile, Überschrift, Einleitung.
 *
 * @param string $vorzeile Kleine Zeile über der Überschrift.
 * @param string $titel    Überschrift (h2).
 * @param string $text     Einleitung.
 * @return string
 */
function baukasten_m_abschnitt_kopf( $vorzeile, $titel, $text = '' ) {
	$inner  = '' !== $vorzeile ? baukasten_m_absatz( $vorzeile, 'bk-vorzeile' ) : '';
	$inner .= baukasten_m_ueberschrift( $titel, 2 );
	$inner .= '' !== $text ? baukasten_m_absatz( $text, 'bk-einleitung' ) : '';

	return baukasten_m_gruppe(
		$inner,
		array(
			'className' => 'bk-abschnitt-kopf',
			'layout'    => array( 'type' => 'default' ),
		)
	);
}

/**
 * Abschnitt: Held (Startbild).
 *
 * @param array $args Attribute für baukasten/held.
 * @return string
 */
function baukasten_muster_held( $args = array() ) {
	$attrs = wp_parse_args(
		$args,
		array(
			'ueberschrift'  => __( 'Sauberkeit, auf die Sie sich verlassen können', 'baukasten' ),
			'text'          => __( 'Reinigung für Büro, Stiegenhaus und Zuhause – pünktlich, gründlich und mit fixen Ansprechpartnern.', 'baukasten' ),
			'bildUrl'       => baukasten_bild_url( 'held.svg' ),
			'bildAlt'       => '',
			'bildBreite'    => 1920,
			'bildHoehe'     => 1080,
			'knopf1Text'    => __( 'Angebot anfragen', 'baukasten' ),
			'knopf1Link'    => baukasten_link( '/kontakt/' ),
			'knopf2Text'    => __( 'Jetzt anrufen', 'baukasten' ),
			'knopf2Telefon' => true,
			'hoehe'         => 'gross',
			'align'         => 'full',
		)
	);

	return baukasten_m_block( 'baukasten/held', $attrs );
}

/**
 * Abschnitt: Leistungen als Karten.
 *
 * @param array $args vorzeile, titel, text, karten (Liste aus titel, text, link, bild).
 * @return string
 */
function baukasten_muster_leistungen( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile' => __( 'Leistungen', 'baukasten' ),
			'titel'    => __( 'Was wir für Sie erledigen', 'baukasten' ),
			'text'     => __( 'Wählen Sie eine Leistung – wir beraten Sie gern persönlich und unverbindlich.', 'baukasten' ),
			'karten'   => array(
				array(
					'titel' => __( 'Büroreinigung', 'baukasten' ),
					'text'  => __( 'Saubere Arbeitsplätze, Küchen und Sanitärräume – regelmäßig oder nach Bedarf.', 'baukasten' ),
					'link'  => baukasten_link( '/leistungen/bueroreinigung/' ),
					'bild'  => 'karte-1.svg',
				),
				array(
					'titel' => __( 'Stiegenhausreinigung', 'baukasten' ),
					'text'  => __( 'Gepflegte Stiegenhäuser und Allgemeinflächen für Hausverwaltungen und Eigentümer.', 'baukasten' ),
					'link'  => baukasten_link( '/leistungen/stiegenhausreinigung/' ),
					'bild'  => 'karte-2.svg',
				),
				array(
					'titel' => __( 'Fensterreinigung', 'baukasten' ),
					'text'  => __( 'Streifenfreie Fenster, Rahmen und Glasflächen – auch dort, wo es hoch hinaufgeht.', 'baukasten' ),
					'link'  => baukasten_link( '/leistungen/fensterreinigung/' ),
					'bild'  => 'karte-3.svg',
				),
			),
		)
	);

	$karten = '';
	foreach ( $args['karten'] as $karte ) {
		$karten .= baukasten_m_block(
			'baukasten/leistung',
			array(
				'titel'      => $karte['titel'],
				'text'       => $karte['text'],
				'linkUrl'    => $karte['link'],
				'linkText'   => __( 'Mehr erfahren', 'baukasten' ),
				'bildUrl'    => baukasten_bild_url( $karte['bild'] ),
				'bildAlt'    => '',
				'bildBreite' => 800,
				'bildHoehe'  => 600,
			)
		);
	}

	$inner  = baukasten_m_abschnitt_kopf( $args['vorzeile'], $args['titel'], $args['text'] );
	$inner .= baukasten_m_block(
		'baukasten/leistungen',
		array(
			'spalten' => min( 4, max( 2, count( $args['karten'] ) ) ),
			'align'   => 'wide',
		),
		$karten
	);

	return baukasten_m_abschnitt( $inner );
}

/**
 * Abschnitt: Zahlen & Fakten.
 *
 * @param array $args Attribute für baukasten/zahlen.
 * @return string
 */
function baukasten_muster_zahlen( $args = array() ) {
	$attrs = wp_parse_args(
		$args,
		array(
			'eintraege'   => array(
				array(
					'wert' => __( '15+', 'baukasten' ),
					'text' => __( 'Jahre Erfahrung', 'baukasten' ),
				),
				array(
					'wert' => __( '24 h', 'baukasten' ),
					'text' => __( 'Rückmeldung auf Anfragen', 'baukasten' ),
				),
				array(
					'wert' => __( '100 %', 'baukasten' ),
					'text' => __( 'versichert und geschult', 'baukasten' ),
				),
				array(
					'wert' => __( '1', 'baukasten' ),
					'text' => __( 'fixe Ansprechperson', 'baukasten' ),
				),
			),
			'hintergrund' => 'primary',
			'align'       => 'full',
		)
	);

	return baukasten_m_block( 'baukasten/zahlen', $attrs );
}

/**
 * Abschnitt: Ablauf in Schritten.
 *
 * @param array $args vorzeile, titel, text, schritte.
 * @return string
 */
function baukasten_muster_ablauf( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile' => __( 'So läuft es ab', 'baukasten' ),
			'titel'    => __( 'In drei Schritten zur sauberen Lösung', 'baukasten' ),
			'text'     => '',
			'schritte' => array(
				array(
					'titel' => __( 'Anfrage senden', 'baukasten' ),
					'text'  => __( 'Rufen Sie an oder schreiben Sie uns kurz, worum es geht.', 'baukasten' ),
				),
				array(
					'titel' => __( 'Besichtigung und Angebot', 'baukasten' ),
					'text'  => __( 'Wir sehen uns die Räume an und schicken Ihnen ein klares Fixpreis-Angebot.', 'baukasten' ),
				),
				array(
					'titel' => __( 'Loslegen', 'baukasten' ),
					'text'  => __( 'Zum vereinbarten Termin startet Ihr festes Team – Sie lehnen sich zurück.', 'baukasten' ),
				),
			),
		)
	);

	$inner  = baukasten_m_abschnitt_kopf( $args['vorzeile'], $args['titel'], $args['text'] );
	$inner .= baukasten_m_block(
		'baukasten/ablauf',
		array(
			'schritte' => $args['schritte'],
			'align'    => 'wide',
		)
	);

	return baukasten_m_abschnitt( $inner, 'base-2' );
}

/**
 * Abschnitt: Häufige Fragen.
 *
 * @param array $args vorzeile, titel, fragen.
 * @return string
 */
function baukasten_muster_fragen( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile' => __( 'Fragen und Antworten', 'baukasten' ),
			'titel'    => __( 'Das werden wir oft gefragt', 'baukasten' ),
			'fragen'   => array(
				array(
					'frage'   => __( 'Wie schnell bekomme ich ein Angebot?', 'baukasten' ),
					'antwort' => __( 'In der Regel innerhalb von zwei Werktagen nach der Besichtigung.', 'baukasten' ),
				),
				array(
					'frage'   => __( 'Bringen Sie Reinigungsmittel und Geräte mit?', 'baukasten' ),
					'antwort' => __( 'Ja, wir bringen alles mit, was wir für die Arbeit brauchen. Auf Wunsch verwenden wir besonders umweltschonende Mittel.', 'baukasten' ),
				),
				array(
					'frage'   => __( 'Kann ich die Intervalle später ändern?', 'baukasten' ),
					'antwort' => __( 'Ja. Wir passen die Intervalle jederzeit an Ihren Bedarf an – ein kurzer Anruf genügt.', 'baukasten' ),
				),
				array(
					'frage'   => __( 'Sind Sie versichert?', 'baukasten' ),
					'antwort' => __( 'Ja, wir haben eine Betriebshaftpflichtversicherung für Schäden, die bei der Arbeit entstehen können.', 'baukasten' ),
				),
			),
		)
	);

	$inner  = baukasten_m_abschnitt_kopf( $args['vorzeile'], $args['titel'] );
	$inner .= baukasten_m_block(
		'baukasten/fragen',
		array(
			'fragen'     => $args['fragen'],
			'ersteOffen' => true,
		)
	);

	return baukasten_m_abschnitt( $inner );
}

/**
 * Abschnitt: Aufruf mit Hintergrundbild.
 *
 * @param array $args Attribute für baukasten/aufruf.
 * @return string
 */
function baukasten_muster_aufruf( $args = array() ) {
	$attrs = wp_parse_args(
		$args,
		array(
			'ueberschrift' => __( 'Bereit für mehr Sauberkeit?', 'baukasten' ),
			'text'         => __( 'Schicken Sie uns eine kurze Anfrage – wir melden uns rasch mit einem unverbindlichen Angebot.', 'baukasten' ),
			'knopfText'    => __( 'Angebot anfragen', 'baukasten' ),
			'knopfLink'    => baukasten_link( '/kontakt/' ),
			'kontaktZeile' => true,
			'bildUrl'      => baukasten_bild_url( 'aufruf.svg' ),
			'bildAlt'      => '',
			'bildBreite'   => 1920,
			'bildHoehe'    => 900,
			'align'        => 'full',
		)
	);

	return baukasten_m_block( 'baukasten/aufruf', $attrs );
}

/**
 * Abschnitt: Bild und Text.
 *
 * @param array $args vorzeile, titel, text, punkte, knopf (text, link), bild, seite, hintergrund.
 * @return string
 */
function baukasten_muster_bild_text( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile'    => __( 'Über uns', 'baukasten' ),
			'titel'       => __( 'Ein Team aus der Region', 'baukasten' ),
			'text'        => __( 'Wir sind ein Betrieb aus der Umgebung und kennen unsere Kundinnen und Kunden persönlich. Hier steht in zwei, drei Sätzen, was Ihren Betrieb ausmacht.', 'baukasten' ),
			'punkte'      => array(
				__( 'Fixe Teams statt ständig neuer Gesichter', 'baukasten' ),
				__( 'Klare Preise ohne versteckte Kosten', 'baukasten' ),
				__( 'Kurze Wege und rasche Hilfe', 'baukasten' ),
			),
			'knopf'       => array(
				'text' => __( 'Mehr über uns', 'baukasten' ),
				'link' => baukasten_link( '/ueber-uns/' ),
			),
			'bild'        => 'team.svg',
			'seite'       => 'links',
			'hintergrund' => '',
		)
	);

	$inner  = '' !== $args['vorzeile'] ? baukasten_m_absatz( $args['vorzeile'], 'bk-vorzeile' ) : '';
	$inner .= baukasten_m_ueberschrift( $args['titel'], 2 );
	$inner .= baukasten_m_absatz( $args['text'] );
	$inner .= $args['punkte'] ? baukasten_m_liste( $args['punkte'] ) : '';
	$inner .= $args['knopf'] ? baukasten_m_knoepfe( array( $args['knopf'] ) ) : '';

	$block = baukasten_m_block(
		'baukasten/bild-text',
		array(
			'bildUrl'    => baukasten_bild_url( $args['bild'] ),
			'bildAlt'    => '',
			'bildBreite' => 1000,
			'bildHoehe'  => 800,
			'bildSeite'  => $args['seite'],
			'align'      => 'wide',
		),
		$inner
	);

	return baukasten_m_abschnitt( $block, $args['hintergrund'] );
}

/**
 * Abschnitt: Drei Vorteile nebeneinander.
 *
 * @param array $args vorzeile, titel, vorteile (titel, text).
 * @return string
 */
function baukasten_muster_vorteile( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile' => __( 'Warum wir', 'baukasten' ),
			'titel'    => __( 'Darauf können Sie zählen', 'baukasten' ),
			'vorteile' => array(
				array(
					'titel' => __( 'Verlässlich', 'baukasten' ),
					'text'  => __( 'Wir kommen zum vereinbarten Termin. Wenn etwas dazwischenkommt, sagen wir es rechtzeitig.', 'baukasten' ),
				),
				array(
					'titel' => __( 'Gründlich', 'baukasten' ),
					'text'  => __( 'Checklisten für jeden Auftrag sorgen dafür, dass nichts vergessen wird.', 'baukasten' ),
				),
				array(
					'titel' => __( 'Persönlich', 'baukasten' ),
					'text'  => __( 'Sie haben eine fixe Ansprechperson, die Ihr Objekt und Ihre Wünsche kennt.', 'baukasten' ),
				),
			),
		)
	);

	$spalten = '';
	foreach ( $args['vorteile'] as $vorteil ) {
		$spalten .= baukasten_m_block(
			'column',
			array(),
			'<div class="wp-block-column">' . "\n" . baukasten_m_ueberschrift( $vorteil['titel'], 3 ) . baukasten_m_absatz( $vorteil['text'] ) . '</div>'
		);
	}

	$inner  = baukasten_m_abschnitt_kopf( $args['vorzeile'], $args['titel'] );
	$inner .= baukasten_m_block(
		'columns',
		array(
			'align'     => 'wide',
			'className' => 'bk-vorteile',
		),
		'<div class="wp-block-columns alignwide bk-vorteile">' . "\n" . $spalten . '</div>'
	);

	return baukasten_m_abschnitt( $inner );
}

/**
 * Abschnitt: Kontaktdaten und Formular nebeneinander.
 *
 * @param array $args titel, text.
 * @return string
 */
function baukasten_muster_kontakt( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'vorzeile' => __( 'Kontakt', 'baukasten' ),
			'titel'    => __( 'Wir freuen uns auf Ihre Nachricht', 'baukasten' ),
			'text'     => __( 'Rufen Sie an oder schreiben Sie uns – wir antworten in der Regel am selben Werktag.', 'baukasten' ),
		)
	);

	$links = baukasten_m_block(
		'column',
		array( 'width' => '40%' ),
		'<div class="wp-block-column" style="flex-basis:40%">' . "\n" . baukasten_m_block(
			'baukasten/kontakt',
			array(
				'ansicht'      => 'box',
				'ueberschrift' => __( 'So erreichen Sie uns', 'baukasten' ),
			)
		) . '</div>'
	);

	$rechts = baukasten_m_block(
		'column',
		array( 'width' => '60%' ),
		'<div class="wp-block-column" style="flex-basis:60%">' . "\n" . baukasten_m_ueberschrift( __( 'Schreiben Sie uns', 'baukasten' ), 3 ) . baukasten_m_block( 'baukasten/formular', array() ) . '</div>'
	);

	$inner  = baukasten_m_abschnitt_kopf( $args['vorzeile'], $args['titel'], $args['text'] );
	$inner .= baukasten_m_block(
		'columns',
		array(
			'align'     => 'wide',
			'className' => 'bk-kontakt-raster',
		),
		'<div class="wp-block-columns alignwide bk-kontakt-raster">' . "\n" . $links . $rechts . '</div>'
	);

	return baukasten_m_abschnitt( $inner, '', 'bk-abschnitt--kontakt' );
}
