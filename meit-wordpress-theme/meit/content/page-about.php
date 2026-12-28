<?php
/**
 * Über uns – der Mensch hinter ME-IT.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Über uns',
	'excerpt' => 'ME-IT wurde 2024 von Michael Esterbauer in Hallein gegründet. Wir betreuen Unternehmen, Ordinationen und Privatkunden im Tennengau und in Salzburg: persönlich, verständlich und verlässlich.',
	'meta'    => array(
		'_meit_kicker'     => 'Über ME-IT',
		'_meit_hero_title' => 'Hinter ME-IT steht ein Mensch, kein Callcenter',
		'_meit_hero_style' => 'default',
		'_meit_seo_title'  => 'Über ME-IT | Michael Esterbauer, IT-Betreuung aus Hallein',
		'_meit_meta_desc'  => 'ME-IT wurde 2024 von Michael Esterbauer in Hallein gegründet und betreut Unternehmen, Ordinationen und Privatkunden im Tennengau und in Salzburg persönlich.',
	),
	'content' => meit_b_join(
		meit_b_section(
			array(
				meit_b_answer( 'ME-IT ist ein IT-Dienstleister aus Hallein im Tennengau, gegründet 2024 von Michael Esterbauer. Wir betreuen kleine und mittlere Unternehmen, Ordinationen und Privatkunden in Hallein, im Tennengau und in der Stadt Salzburg. Das reicht von der IT-Einrichtung über die laufende Wartung bis zur IT-Sicherheit.' ),
				meit_b_dynamic( 'meit/ansprechpartner', array( 'align' => 'wide', 'text' => 'Ich habe ME-IT gegründet, weil gute IT für kleine Betriebe nicht kompliziert sein muss. Was es braucht, ist jemand, der zuhört, mitdenkt und erreichbar ist, wenn es darauf ankommt.' ) ),
			)
		),
		meit_b_section(
			meit_b_columns(
				array(
					array(
						array(
							meit_b_h( 'Zuhören, ehrlich sagen, sauber umsetzen' ),
							meit_b_p( 'Bevor wir etwas empfehlen, sehen wir uns an, was schon da ist. Vieles kann bleiben. Was ersetzt gehört, erklären wir so, dass man es auch ohne IT-Studium versteht, schriftlich und mit Preis.' ),
							meit_b_p( 'Weil wir selbst gegründet haben, wissen wir, wie wichtig klare Entscheidungen und planbare Kosten sind. Deshalb gibt es bei ME-IT nachvollziehbare Angebote, Wartung außerhalb Ihrer Kernzeiten und einen Ansprechpartner, der Ihre IT wirklich kennt.' ),
						),
						'55%',
					),
					array(
						meit_b_group(
							array(
								meit_b_h( 'ME-IT auf einen Blick', 3 ),
								meit_b_list(
									array(
										'<strong>Gegründet:</strong> 2024 von Michael Esterbauer',
										'<strong>Sitz:</strong> Wiestal Landesstraße 45, 5400 Hallein',
										'<strong>Für:</strong> Unternehmen, Ordinationen, Gründer, Privatkunden',
										'<strong>Region:</strong> Tennengau und Stadt Salzburg',
										'<strong>Schwerpunkte:</strong> IT-Betreuung, IT-Sicherheit, Backup, Microsoft 365, Netzwerk',
										'<strong>Erreichbar:</strong> Mo–Do 7:30–16:30, Fr 7:30–13:30',
									),
									'meit-checklist'
								),
							),
							array(
								'layout' => 'flow',
								'class'  => 'is-style-card meit-icon-building',
							)
						),
						'45%',
					),
				),
				'meit-split'
			),
			'mist'
		),
		meit_b_ticker( 'Persönlich · Vorausschauend · Ehrlich · Aus Hallein · Für den Tennengau', 'dark' ),
		meit_b_zoom( 'Wir kümmern uns um Ihre IT. <em>Sie sich um Ihr Geschäft.</em>' ),
		// Wofür ME-IT steht: das Logo als 3D-Partikelwolke, passend zu „sicher | innovativ | persönlich“ (bis 2.26.4 auf der Startseite).
		meit_b_dynamic( 'meit/logo-szene', array( 'align' => 'full' ) ),
		meit_b_section(
			array(
				meit_b_head( '', 'Worauf Sie sich verlassen können' ),
				meit_b_grid(
					array(
						meit_b_card( 'user', 'Persönliche Betreuung', 'Direkter Kontakt und Lösungen, die zu Ihrem Betrieb passen, nicht zu einem Prospekt.' ),
						meit_b_card( 'graduation', 'Kompetenz & Weiterbildung', 'IT ändert sich ständig. Laufende Weiterbildung gehört deshalb zum Handwerk.' ),
						meit_b_card( 'file-check', 'Transparenz', 'Klare Angebote, nachvollziehbare Rechnungen, keine versteckten Kosten.' ),
						meit_b_card( 'rocket', 'Ihr Erfolg zählt', 'Gute IT merkt man daran, dass man sie im Alltag nicht bemerkt.' ),
					),
					'14rem'
				),
				meit_b_p( 'Unter anderem betreuen wir', 'eyebrow', 'center' ),
				meit_b_logos( array( 'logo-stangl', 'logo-cleanos' ) ),
			)
		),
		// Großer Satz, der sich beim Scrollen füllt (bis 2.55 auf der Startseite).
		meit_b_statement(
			'',
			'Mit Servern, Backup und Microsoft 365 müssen Sie sich nicht auskennen. <em>Wir schon.</em> Und wenn doch einmal etwas klemmt, rufen Sie direkt bei uns an statt bei einer Hotline.'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Aus Hallein für den Tennengau und die Stadt Salzburg', 'Kurze Wege, wenn es vor Ort sein muss, und sichere Fernwartung für alles andere.', 'center' ),
				meit_b_dynamic( 'meit/einzugsgebiet', array( 'align' => 'wide' ) ),
				meit_b_p( '<a href="{{home}}/it-betreuung-tennengau/">Alle Orte und was wir vor Ort erledigen</a>', 'card-link', 'center' ),
				meit_b_head( '', 'Bewährte Hersteller statt Experimente', '', 'center' ),
				meit_b_list( array( 'Microsoft 365', 'Windows Server', 'Hyper-V', 'Entra ID', 'Microsoft Teams', 'HP DesignJet' ), 'meit-marquee' ),
			),
			'mist'
		)
	),
);
