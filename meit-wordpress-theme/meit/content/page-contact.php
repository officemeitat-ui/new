<?php
/**
 * Kontakt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Kontakt',
	'excerpt' => 'Am schnellsten erreichen Sie uns telefonisch. Für Anfragen und Angebote nutzen Sie gerne das Formular – wir melden uns innerhalb der Öffnungszeiten zurück.',
	'meta'    => array(
		'_meit_kicker'     => 'Kontakt',
		'_meit_hero_title' => 'Wir helfen Ihnen gerne!',
		'_meit_hero_style' => 'default',
		'_meit_cta1_text'  => 'Zum Anfrageformular',
		'_meit_cta1_url'   => '#anfrage',
		'_meit_hide_cta'   => '1',
		'_meit_seo_title'  => 'Kontakt | ME-IT IT-Dienstleister Hallein',
		'_meit_meta_desc'  => 'Fragen zur IT-Betreuung? ME-IT in Hallein erreichen Sie unter +43 6245 21911 oder per Formular – Mo bis Do 7:30 bis 16:30, Fr bis 13:30 Uhr.',
	),
	'content' => meit_b_join(
		meit_b_section(
			array(
				meit_b_answer( 'Sie erreichen ME-IT in Hallein unter <a href="tel:+43624521911">+43 6245 21911</a> (Montag bis Donnerstag 7:30–16:30 Uhr, Freitag bis 13:30 Uhr) oder per E-Mail an office@meit.at. Unser Büro ist in der Wiestal Landesstraße 45, 5400 Hallein.' ),
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Schreiben Sie uns', 'eyebrow' ),
								meit_b_h( 'Ihre Anfrage' ),
								meit_b_p( 'Beschreiben Sie kurz, worum es geht – zum Beispiel „Server zu langsam“, „Angebot für Microsoft 365“ oder „Laptop startet nicht“. Wir melden uns innerhalb der Öffnungszeiten zurück.' ),
								meit_b_dynamic( 'meit/formular' ),
							),
							'58%',
						),
						array(
							array(
								meit_b_dynamic( 'meit/kontakt' ),
								meit_b_dynamic( 'meit/google' ),
							),
							'42%',
						),
					),
					'',
					'wide',
					'top'
				),
			),
			'',
			'',
			'anfrage'
		),
		meit_b_section(
			array(
				meit_b_head( 'Anfahrt', 'So finden Sie uns', 'Unser Büro liegt in der Wiestal Landesstraße 45 in Hallein. Die Karte wird erst geladen, wenn Sie sie anklicken.', 'center' ),
				meit_b_dynamic( 'meit/karte', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'',
			'wave-top'
		),
		meit_b_section(
			array(
				meit_b_head( 'So geht es weiter', 'Nach Ihrer Anfrage' ),
				meit_b_steps(
					array(
						array( 'Rückmeldung', 'Wir melden uns telefonisch oder per E-Mail und klären die wichtigsten Fragen.' ),
						array( 'Lösung oder Termin', 'Kleine Probleme lösen wir oft gleich per Fernwartung, sonst vereinbaren wir einen Termin vor Ort.' ),
						array( 'Klare Kosten', 'Bei größeren Vorhaben bekommen Sie vorher ein schriftliches Angebot.' ),
					),
					'15rem'
				),
			)
		)
	),
);
