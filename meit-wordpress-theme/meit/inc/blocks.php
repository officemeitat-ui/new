<?php
/**
 * Block-Stile und Block-Vorlagen (Patterns) für den Editor.
 *
 * Block-Stile erscheinen in der Seitenleiste des Blocks unter „Stile“.
 * Vorlagen findet man im Inserter (+) unter „Vorlagen“ → „ME-IT“.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$group_styles = array(
			'section'      => __( 'Sektion (weiß)', 'meit' ),
			'section-mist' => __( 'Sektion (hellgrau)', 'meit' ),
			'section-dark' => __( 'Sektion (dunkel)', 'meit' ),
			'card'         => __( 'Karte', 'meit' ),
			'card-glass'   => __( 'Glas-Karte (für dunkle Sektionen)', 'meit' ),
		);
		foreach ( $group_styles as $name => $label ) {
			register_block_style(
				'core/group',
				array(
					'name'  => $name,
					'label' => $label,
				)
			);
		}
		register_block_style(
			'core/list',
			array(
				'name'  => 'checklist',
				'label' => __( 'Häkchen-Liste', 'meit' ),
			)
		);
		register_block_style(
			'core/image',
			array(
				'name'  => 'zoom',
				'label' => __( 'Zoom beim Scrollen', 'meit' ),
			)
		);
		register_block_style(
			'core/quote',
			array(
				'name'  => 'testimonial',
				'label' => __( 'Kundenstimme', 'meit' ),
			)
		);

		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		// Vorlagen nur im Admin bzw. für den Editor (REST) laden – spart Abfragen auf der Website.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! is_admin() && false === strpos( $uri, '/wp-json/' ) && ! isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		register_block_pattern_category( 'meit', array( 'label' => 'ME-IT' ) );

		require_once MEIT_DIR . '/content/helpers.php';
		require_once MEIT_DIR . '/content/legal.php';
		$home    = untrailingslashit( home_url() );
		$contact = $home . '/contact/';

		$patterns = array(
			'leistungs-karten' => array(
				__( 'Leistungs-Karten (Raster)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Leistungen', 'Überschrift der Sektion', 'Kurze Einleitung in ein bis zwei Sätzen.' ),
						meit_b_grid(
							array(
								meit_b_card( 'shield', 'Erste Leistung', 'Beschreibung der Leistung in ein bis zwei Sätzen.', 'Mehr erfahren', $contact ),
								meit_b_card( 'backup', 'Zweite Leistung', 'Beschreibung der Leistung in ein bis zwei Sätzen.', 'Mehr erfahren', $contact ),
								meit_b_card( 'cloud', 'Dritte Leistung', 'Beschreibung der Leistung in ein bis zwei Sätzen.', 'Mehr erfahren', $contact ),
							)
						),
					)
				),
			),
			'zoom-statement'   => array(
				__( 'Zoom-Statement (großer Satz mit Scroll-Zoom)', 'meit' ),
				meit_b_zoom( 'Ein starker Satz, <em>der heranzoomt.</em>', 'Ein kurzer Satz zur Erklärung, der beim Scrollen eingeblendet wird.' ),
			),
			'kennzahlen'       => array(
				__( 'Kennzahlen (zählen hoch)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'In Zahlen', 'Überschrift' ),
						meit_b_stats(
							array(
								array( '24', 'Beschreibung der ersten Zahl', true ),
								array( '72', 'Beschreibung der zweiten Zahl', true ),
								array( '3', 'Beschreibung der dritten Zahl', true ),
							),
							'14rem'
						),
					),
					'dark'
				),
			),
			'ablauf'           => array(
				__( 'Ablauf in Schritten', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Ablauf', 'So läuft es ab' ),
						meit_b_steps(
							array(
								array( 'Schritt eins', 'Kurze Beschreibung.' ),
								array( 'Schritt zwei', 'Kurze Beschreibung.' ),
								array( 'Schritt drei', 'Kurze Beschreibung.' ),
								array( 'Schritt vier', 'Kurze Beschreibung.' ),
							)
						),
					),
					'mist'
				),
			),
			'faq'              => array(
				__( 'Häufige Fragen (mit FAQ-Schema für Google)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Häufige Fragen', 'Gut zu wissen', '', 'center' ),
						meit_b_faq(
							array(
								array( 'Erste Frage?', 'Antwort auf die erste Frage.' ),
								array( 'Zweite Frage?', 'Antwort auf die zweite Frage.' ),
							)
						),
					)
				),
			),
			'text-liste'       => array(
				__( 'Text mit Häkchen-Liste', 'meit' ),
				meit_b_section(
					meit_b_columns(
						array(
							array( array( meit_b_p( 'Dachzeile', 'eyebrow' ), meit_b_h( 'Überschrift' ), meit_b_p( 'Fließtext …' ) ), '55%' ),
							array(
								meit_b_group(
									array( meit_b_h( 'Leistungen', 3 ), meit_b_list( array( 'Punkt eins', 'Punkt zwei', 'Punkt drei' ), 'meit-checklist' ) ),
									array(
										'layout' => 'flow',
										'class'  => 'is-style-card',
									)
								),
								'45%',
							),
						),
						'meit-split'
					)
				),
			),
			'kurz-gesagt'      => array(
				__( '„Kurz gesagt“ – direkte Antwort (für Google und KI-Suche)', 'meit' ),
				meit_b_section( meit_b_answer( 'In zwei, drei Sätzen: Was bieten Sie, für wen, wo? Diese Antwort zitieren Suchmaschinen und KI-Assistenten am liebsten.' ) ),
			),
			'ansprechpartner'  => array(
				__( 'Ansprechpartner mit Foto', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/ansprechpartner', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'tipp'             => array(
				__( 'Tipp von Michael (mit Porträt)', 'meit' ),
				meit_b_section( meit_b_tip( 'Ein konkreter, praktischer Rat, der auch ohne Auftrag hilft.' ) ),
			),
			'referenzen'       => array(
				__( 'Referenzen (Logos)', 'meit' ),
				meit_b_section( array( meit_b_p( 'Unter anderem betreuen wir', 'eyebrow', 'center' ), meit_b_logos( array( 'logo-stangl', 'logo-cleanos' ) ) ) ),
			),
			'google'           => array(
				__( 'Google: Route & Bewertungen', 'meit' ),
				meit_b_section( array( meit_b_head( 'Bewertungen', 'Was Kunden über uns sagen', '', 'center' ), meit_b_dynamic( 'meit/google' ) ) ),
			),
			'impressum'        => array(
				__( 'Impressum-Angaben (aus den Firmendaten)', 'meit' ),
				meit_b_dynamic( 'meit/impressum' ),
			),
			'datenschutz-technik' => array(
				__( 'Datenschutz: Abschnitt „Technik dieser Website“', 'meit' ),
				meit_content_privacy_section(),
			),
			'tabs'             => array(
				__( 'Tabs (Reiter)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Im Überblick', 'Überschrift der Sektion' ),
						meit_b_tabs(
							array(
								array( 'Erster Reiter', array( meit_b_p( 'Inhalt des ersten Reiters – Text, Listen, Bilder oder Buttons.' ) ) ),
								array( 'Zweiter Reiter', array( meit_b_p( 'Inhalt des zweiten Reiters.' ) ) ),
								array( 'Dritter Reiter', array( meit_b_p( 'Inhalt des dritten Reiters.' ) ) ),
							)
						),
					)
				),
			),
			'kundenstimmen'    => array(
				__( 'Kundenstimmen (nur echte Zitate mit Einverständnis verwenden)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Kundenstimmen', 'Was Kunden über uns sagen', '', 'center' ),
						meit_b_grid(
							array(
								meit_b_testimonial( 'Hier steht ein echtes Zitat eines Kunden – kurz, konkret, in seinen eigenen Worten.', 'Vorname Nachname, Firma, Ort' ),
								meit_b_testimonial( 'Zweites echtes Zitat. Bitte vor der Veröffentlichung das Einverständnis einholen.', 'Vorname Nachname, Firma, Ort' ),
								meit_b_testimonial( 'Drittes echtes Zitat.', 'Vorname Nachname, Firma, Ort' ),
							),
							'17rem'
						),
						meit_b_dynamic( 'meit/google' ),
					),
					'mist'
				),
			),
			'sicherheitscheck' => array(
				__( 'IT-Sicherheits-Check (interaktiv)', 'meit' ),
				meit_b_section( array( meit_b_head( 'Selbsttest', 'Wo steht Ihr Betrieb?', 'Zehn Fragen zeigen, wo die größten Lücken sind.', 'center' ), meit_b_dynamic( 'meit/sicherheitscheck', array( 'level' => 3 ) ) ), 'mist' ),
			),
			'karte'            => array(
				__( 'Google-Karte (2-Klick, DSGVO)', 'meit' ),
				meit_b_section( array( meit_b_head( 'Anfahrt', 'So finden Sie uns', '', 'center' ), meit_b_dynamic( 'meit/karte', array( 'align' => 'wide' ) ) ) ),
			),
			'welle'            => array(
				__( 'Sektion mit Welle (Übergang)', 'meit' ),
				meit_b_section( array( meit_b_head( 'Dachzeile', 'Sektion mit Wellen-Übergang', 'Die Form wählen Sie in der Seitenleiste unter „ME-IT: Animation & Sichtbarkeit“.' ) ), 'dark', '', '', 'wave-top' ),
			),
			'kontakt'          => array(
				__( 'Kontakt: Formular und Kontaktkarte', 'meit' ),
				meit_b_section(
					meit_b_columns(
						array(
							array( array( meit_b_h( 'Ihre Anfrage' ), meit_b_dynamic( 'meit/formular' ) ), '58%' ),
							array( array( meit_b_dynamic( 'meit/kontakt' ), meit_b_dynamic( 'meit/google' ) ), '42%' ),
						),
						'',
						'wide',
						'top'
					)
				),
			),
		);

		foreach ( $patterns as $slug => $pattern ) {
			register_block_pattern(
				'meit/' . $slug,
				array(
					'title'      => $pattern[0],
					'categories' => array( 'meit' ),
					'content'    => $pattern[1],
				)
			);
		}
	}
);
