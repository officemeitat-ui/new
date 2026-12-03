<?php
/**
 * Seitenvorlagen für den Baukasten: ganze Seiten im ME-IT-Aufbau, die mit einem Klick als
 * Entwurf angelegt werden. Alle Stellen zum Ausfüllen sind als „[Hier: …]“ markiert – der
 * Editor warnt, solange noch welche drin sind.
 *
 * Aufbau nach dem, was bei Google und KI-Assistenten zählt: zuerst die kurze Antwort
 * (wer, was, wo), dann Nutzen, Ablauf, ein persönlicher Tipp und echte Fragen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/helpers.php';

/**
 * Der Ablauf, so wie ME-IT tatsächlich startet (gleich wie auf der Startseite).
 *
 * @param string $title Überschrift.
 * @return string Block-Markup.
 */
function meit_tpl_steps( $title = 'In vier Schritten zu einer betreuten IT' ) {
	return meit_b_section(
		array(
			meit_b_head( 'So starten wir', $title ),
			meit_b_steps(
				array(
					array( 'Kennenlernen', 'Ein kurzes Gespräch, telefonisch oder bei Ihnen: Was läuft, was nervt, was ist geplant?' ),
					array( 'IT-Check vor Ort', 'Wir sehen uns Geräte, Netzwerk, Sicherung und Lizenzen an – unverbindlich.' ),
					array( 'Klares Angebot', 'Was übernommen wird, was ersetzt gehört und was es monatlich kostet – schriftlich.' ),
					array( 'Laufende Betreuung', 'Monitoring, Updates, Support und ein Ansprechpartner, der Ihre IT kennt.' ),
				)
			),
		)
	);
}

/**
 * Häufige Fragen mit Platzhaltern.
 *
 * @param int $count Anzahl.
 * @return string Block-Markup.
 */
function meit_tpl_faq( $count = 3 ) {
	$faq = array();
	for ( $i = 1; $i <= $count; $i++ ) {
		$faq[] = array(
			1 === $i ? '[Hier: Eine Frage, so wie Kunden sie am Telefon stellen – z. B. „Was kostet …?“ oder „Wie lange dauert …?“]' : '[Hier: Frage ' . $i . ']',
			1 === $i ? '[Hier: Antwort in zwei, drei Sätzen. Ehrlich und konkret – wenn es „kommt darauf an“, dann sagen, worauf.]' : '[Hier: Antwort auf Frage ' . $i . ']',
		);
	}
	return meit_b_section(
		array(
			meit_b_head( 'Häufige Fragen', 'Gut zu wissen', '', 'center' ),
			meit_b_faq( $faq ),
		)
	);
}

/**
 * Alle Seitenvorlagen.
 *
 * @return array slug => [ title, description, icon, page_title, meta, content ].
 */
function meit_page_templates() {
	$templates = array();

	/* ---------------------------------------------------------------- Leistungsseite */

	$templates['leistung'] = array(
		'title'       => __( 'Leistungsseite', 'meit' ),
		'description' => __( 'Für eine Dienstleistung, z. B. „Managed Printing“ oder „IT-Schulungen“: Kurz gesagt, Leistungsumfang, Vorteile, Ablauf, Tipp und häufige Fragen.', 'meit' ),
		'icon'        => 'layers',
		'page_title'  => __( 'Neue Leistung', 'meit' ),
		'meta'        => array(
			'_meit_hero_style'   => 'default',
			'_meit_kicker'       => '[Hier: Dachzeile, z. B. „IT-Infrastruktur“]',
			'_meit_hero_title'   => '[Hier: Leistung] für Betriebe in Salzburg & Tennengau',
			'_meit_hero_lead'    => '[Hier: Ein Satz, der das Ergebnis für den Kunden beschreibt – nicht die Technik.]',
			'_meit_seo_title'    => '[Hier: Leistung] in Salzburg & Tennengau | ME-IT',
			'_meit_meta_desc'    => '[Hier: 140–160 Zeichen: Was, für wen, wo – und eine Einladung, z. B. „Jetzt Beratung anfragen“.]',
			'_meit_service_name' => '[Hier: Name der Leistung, z. B. „Managed Printing“]',
		),
		'content'     => meit_b_join(
			meit_b_section(
				array(
					meit_b_answer( '[Hier: In zwei, drei Sätzen: Was ist die Leistung, für wen ist sie gedacht und wo ist ME-IT dafür im Einsatz (Hallein, Tennengau, Salzburg)? Genau diesen Absatz zitieren Google und KI-Assistenten am liebsten.]' ),
					meit_b_columns(
						array(
							array(
								array(
									meit_b_p( '[Hier: Dachzeile]', 'eyebrow' ),
									meit_b_h( '[Hier: Worum es geht – als Satz, z. B. „Das Netzwerk ist die Grundlage für alles andere“]' ),
									meit_b_p( '[Hier: Die Ausgangslage aus Sicht des Kunden: Was nervt, was kostet Zeit, was ist riskant?]' ),
									meit_b_p( '[Hier: Wie ME-IT das löst – konkret, in der Sprache des Kunden, ohne Fachchinesisch.]' ),
								),
								'55%',
							),
							array(
								array(
									meit_b_group(
										array(
											meit_b_h( 'Das gehört dazu', 3 ),
											meit_b_list( array( '[Hier: Leistung 1]', '[Hier: Leistung 2]', '[Hier: Leistung 3]', '[Hier: Leistung 4]' ), 'meit-checklist' ),
										),
										array(
											'layout' => 'flow',
											'class'  => 'is-style-card',
										)
									),
								),
								'45%',
							),
						),
						'meit-split',
						'wide',
						'top'
					),
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Ihre Vorteile', '[Hier: Was sich für Sie ändert]' ),
					meit_b_grid(
						array(
							meit_b_card( 'shield', '[Hier: Vorteil 1]', '[Hier: Ein, zwei Sätze, was der Kunde davon hat.]' ),
							meit_b_card( 'clock', '[Hier: Vorteil 2]', '[Hier: Ein, zwei Sätze.]' ),
							meit_b_card( 'users', '[Hier: Vorteil 3]', '[Hier: Ein, zwei Sätze.]' ),
						),
						'15rem'
					),
					meit_b_tip( '[Hier: Ein praktischer Rat von Michael, der auch ohne Auftrag hilft – so etwas teilen Leser und zitieren KI-Assistenten.]' ),
				),
				'mist'
			),
			meit_tpl_steps( 'So kommen Sie zu [Hier: Leistung]' ),
			meit_tpl_faq( 3 )
		),
	);

	/* ---------------------------------------------------------------- Branchenseite */

	$templates['branche'] = array(
		'title'       => __( 'Branchenseite', 'meit' ),
		'description' => __( 'IT für eine Zielgruppe, z. B. Steuerberater, Handwerk oder Hotellerie: typische Probleme, was ME-IT übernimmt, Ablauf, Fragen und Einzugsgebiet-Karte.', 'meit' ),
		'icon'        => 'users',
		'page_title'  => __( 'IT für …', 'meit' ),
		'meta'        => array(
			'_meit_hero_style'   => 'default',
			'_meit_kicker'       => '[Hier: Für wen, z. B. „Für Steuerberater & Kanzleien“]',
			'_meit_hero_title'   => 'IT für [Hier: Branche] in Salzburg & Tennengau',
			'_meit_hero_lead'    => '[Hier: Ein Satz, der zeigt, dass Sie den Alltag dieser Branche kennen.]',
			'_meit_seo_title'    => 'IT für [Hier: Branche] in Salzburg | ME-IT',
			'_meit_meta_desc'    => '[Hier: 140–160 Zeichen: Welche IT-Probleme diese Branche hat, was ME-IT übernimmt, wo.]',
			'_meit_service_name' => 'IT-Betreuung für [Hier: Branche]',
		),
		'content'     => meit_b_join(
			meit_b_section(
				array(
					meit_b_answer( '[Hier: In zwei, drei Sätzen: Welche IT braucht diese Branche, was übernimmt ME-IT dafür und in welcher Gegend (Hallein, Tennengau, Salzburg)?]' ),
					meit_b_head( 'Ausgangslage', '[Hier: Die typische Situation als Satz, z. B. „Wenn der Server steht, steht die Kanzlei“]', '[Hier: Zwei Sätze zum Alltag der Branche: Programme, Geräte, Datenschutz, Termine.]' ),
					meit_b_grid(
						array(
							meit_b_card( 'alert', '[Hier: Problem 1]', '[Hier: Was in der Branche oft schiefgeht.]' ),
							meit_b_card( 'lock', '[Hier: Problem 2]', '[Hier: z. B. Datenschutz, Verschwiegenheit, Aufbewahrungspflichten.]' ),
							meit_b_card( 'clock', '[Hier: Problem 3]', '[Hier: z. B. Ausfallzeiten in der Hauptsaison.]' ),
						),
						'15rem'
					),
				)
			),
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Was wir übernehmen', 'eyebrow' ),
								meit_b_h( '[Hier: Lösung als Satz, z. B. „Sie arbeiten, wir kümmern uns um die Technik“]' ),
								meit_b_p( '[Hier: Wie die Betreuung für diese Branche konkret aussieht – mit den Programmen und Geräten, die dort üblich sind.]' ),
							),
							'50%',
						),
						array(
							meit_b_list( array( '[Hier: Leistung 1]', '[Hier: Leistung 2]', '[Hier: Leistung 3]', '[Hier: Leistung 4]', 'Ein persönlicher Ansprechpartner' ), 'meit-checklist' ),
							'50%',
						),
					),
					'meit-split'
				),
				'dark'
			),
			meit_tpl_steps(),
			meit_b_section( meit_b_tip( '[Hier: Ein praktischer Rat für diese Branche – z. B. was man selbst sofort prüfen kann.]' ), 'mist' ),
			meit_tpl_faq( 3 ),
			meit_b_section( array( meit_b_head( 'Einzugsgebiet', 'Vor Ort im Tennengau und in Salzburg', '', 'center' ), meit_b_dynamic( 'meit/einzugsgebiet', array( 'align' => 'wide' ) ) ), 'mist' )
		),
	);

	/* ---------------------------------------------------------------- Aktionsseite */

	$templates['aktion'] = array(
		'title'       => __( 'Aktions- oder Angebotsseite', 'meit' ),
		'description' => __( 'Für ein konkretes Angebot oder eine Kampagne, z. B. „Kostenloser Security-Check“: Nutzen, Ablauf, Fragen und Kontaktformular direkt auf der Seite.', 'meit' ),
		'icon'        => 'sparkles',
		'page_title'  => __( 'Neues Angebot', 'meit' ),
		'meta'        => array(
			'_meit_hero_style' => 'default',
			'_meit_kicker'     => '[Hier: Kurzer Aufhänger, z. B. „Nur für Betriebe im Tennengau“]',
			'_meit_hero_title' => '[Hier: Das Angebot als klare Überschrift]',
			'_meit_hero_lead'  => '[Hier: Für wen, was genau, bis wann – ohne Marktschreierei.]',
			'_meit_cta1_text'  => '[Hier: Button-Text, z. B. „Termin anfragen“]',
			'_meit_cta1_url'   => '#anfrage',
			'_meit_seo_title'  => '[Hier: Angebot] | ME-IT Hallein',
			'_meit_meta_desc'  => '[Hier: 140–160 Zeichen: Angebot, Nutzen, für wen, wo.]',
			'_meit_hide_cta'   => '1',
		),
		'content'     => meit_b_join(
			meit_b_section(
				array(
					meit_b_answer( '[Hier: In zwei, drei Sätzen: Was bekommt man, was kostet es (nur echte Angaben), für wen ist es gedacht?]' ),
					meit_b_grid(
						array(
							meit_b_card( 'check', '[Hier: Nutzen 1]', '[Hier: Ein Satz.]' ),
							meit_b_card( 'clock', '[Hier: Nutzen 2]', '[Hier: Ein Satz.]' ),
							meit_b_card( 'shield', '[Hier: Nutzen 3]', '[Hier: Ein Satz.]' ),
						),
						'15rem'
					),
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Ablauf', 'So einfach geht’s' ),
					meit_b_steps(
						array(
							array( 'Anfrage', '[Hier: Was der Kunde tun muss – z. B. Formular unten ausfüllen.]' ),
							array( '[Hier: Schritt 2]', '[Hier: Kurze Beschreibung.]' ),
							array( '[Hier: Ergebnis]', '[Hier: Was der Kunde am Ende in der Hand hat.]' ),
						),
						'15rem'
					),
				),
				'mist'
			),
			meit_tpl_faq( 2 ),
			meit_b_section(
				meit_b_columns(
					array(
						array( array( meit_b_h( 'Jetzt anfragen' ), meit_b_dynamic( 'meit/formular' ) ), '58%' ),
						array( array( meit_b_dynamic( 'meit/kontakt' ) ), '42%' ),
					),
					'',
					'wide',
					'top'
				),
				'mist',
				'',
				'anfrage'
			)
		),
	);

	/**
	 * Seitenvorlagen ergänzen oder ändern.
	 *
	 * @param array $templates Vorlagen.
	 */
	return apply_filters( 'meit_page_templates', $templates );
}
