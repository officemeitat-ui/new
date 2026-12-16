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
		// Im hellen Farbstil erscheinen die „dunklen“ Stile helltürkis bzw. türkis – die Namen sagen das auch.
		$light        = function_exists( 'meit_is_light' ) && meit_is_light();
		$group_styles = array(
			'section'      => __( 'Sektion (weiß)', 'meit' ),
			'section-mist' => __( 'Sektion (hellgrau)', 'meit' ),
			'section-dark' => $light ? __( 'Sektion (helltürkis)', 'meit' ) : __( 'Sektion (dunkel)', 'meit' ),
			'card'         => __( 'Karte', 'meit' ),
			'card-glass'   => $light ? __( 'Glas-Karte (für helltürkise Sektionen)', 'meit' ) : __( 'Glas-Karte (für dunkle Sektionen)', 'meit' ),
			'switch-dark'  => $light ? __( 'Farbwechsel: wird beim Hineinscrollen türkis', 'meit' ) : __( 'Farbwechsel: wird beim Hineinscrollen dunkel', 'meit' ),
			'statement'    => __( 'Statement: bleibt stehen, Text füllt sich', 'meit' ),
			'hscroll'      => __( 'Horizontal scrollen (Karten nebeneinander)', 'meit' ),
			'stack'        => __( 'Stapel-Karten (schieben sich übereinander)', 'meit' ),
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
			'core/paragraph',
			array(
				'name'  => 'ticker',
				'label' => __( 'Riesen-Laufschrift (Begriffe mit · trennen)', 'meit' ),
			)
		);
		register_block_style(
			'core/paragraph',
			array(
				'name'  => 'statement-text',
				'label' => __( 'Statement groß (füllt sich beim Scrollen)', 'meit' ),
			)
		);
		register_block_style(
			'core/list',
			array(
				'name'  => 'todo',
				'label' => __( 'Abhakliste (Besucher können abhaken)', 'meit' ),
			)
		);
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
			'urheberrecht'     => array(
				__( 'Impressum: Abschnitt „Urheberrecht und Nutzungsrechte“', 'meit' ),
				meit_b_dynamic( 'meit/urheberrecht' ),
			),
			'datenschutz-technik' => array(
				__( 'Datenschutz: Abschnitt „Technik dieser Website“', 'meit' ),
				meit_b_dynamic( 'meit/datenschutz-technik' ),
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
			'statement'        => array(
				$light ? __( 'Statement: Sektion wird türkis, Text füllt sich beim Scrollen', 'meit' ) : __( 'Statement: Sektion wird dunkel, Text füllt sich beim Scrollen', 'meit' ),
				meit_b_statement( 'Unser Versprechen', 'Ein starker Satz, der hängen bleibt. <em>Mit Akzent.</em> Er füllt sich Wort für Wort, während man scrollt.' ),
			),
			'laufschrift'      => array(
				__( 'Riesen-Laufschrift (läuft mit dem Scroll-Tempo)', 'meit' ),
				meit_b_ticker( 'IT-Betreuung · Cyber Security · Backup · Microsoft 365 · Netzwerk · Telefonie' ),
			),
			'laufschrift-dunkel' => array(
				$light ? __( 'Riesen-Laufschrift auf Türkis', 'meit' ) : __( 'Riesen-Laufschrift dunkel', 'meit' ),
				meit_b_ticker( 'Persönlich · Vorausschauend · Ehrlich · Aus Hallein', 'dark' ),
			),
			'leistungsliste'   => array(
				__( 'Leistungsliste groß mit Bildvorschau', 'meit' ),
				meit_b_section( array( meit_b_head( 'Unsere Leistungen', 'Alles aus einer Hand' ), meit_b_biglist() ), 'mist' ),
			),
			'horizontal'       => array(
				__( 'Horizontal-Scroll mit Bild-Karten (Spotlight)', 'meit' ),
				meit_b_hscroll(
					array( meit_b_p( 'Dachzeile', 'eyebrow' ), meit_b_h( 'Überschrift der Reihe' ), meit_b_p( 'Kurzer Einleitungstext. Am Computer läuft die Reihe beim Scrollen seitwärts, am Handy wischt man.' ) ),
					array(
						meit_b_spot( 'hero-services', 'Dachzeile', 'Erste Karte', 'Kurzer Text zur Karte.', 'Mehr erfahren', '#' ),
						meit_b_spot( 'hero-ordination', 'Dachzeile', 'Zweite Karte', 'Kurzer Text zur Karte.', 'Mehr erfahren', '#' ),
						meit_b_spot( 'hero-neugruender', 'Dachzeile', 'Dritte Karte', 'Kurzer Text zur Karte.', 'Mehr erfahren', '#' ),
					)
				),
			),
			'stapel'           => array(
				__( 'Stapel-Karten (schieben sich übereinander)', 'meit' ),
				meit_b_section(
					array(
						meit_b_head( 'Dachzeile', 'Überschrift' ),
						meit_b_stack(
							array(
								array( '01', 'Erster Punkt', 'Text zum ersten Punkt.' ),
								array( '02', 'Zweiter Punkt', 'Text zum zweiten Punkt.' ),
								array( '03', 'Dritter Punkt', 'Text zum dritten Punkt.' ),
							)
						),
					)
				),
			),
			'grosse-zahlen'    => array(
				__( 'Große Zahlen (nur echte Werte verwenden)', 'meit' ),
				meit_b_section(
					meit_b_stats(
						array(
							array( '1', 'Ansprechpartner für Ihre gesamte IT', true ),
							array( '24/7', 'Security-Überwachung mit MDR möglich' ),
						),
						'22rem',
						'meit-stats--giant'
					)
				),
			),
			'einzugsgebiet'    => array(
				__( 'Einzugsgebiet-Karte (animiert, ohne Google)', 'meit' ),
				meit_b_section( array( meit_b_head( 'Einzugsgebiet', 'Vor Ort im Tennengau und in Salzburg', '', 'center' ), meit_b_dynamic( 'meit/einzugsgebiet', array( 'align' => 'wide' ) ) ), 'mist' ),
			),
			'sicherheitscheck' => array(
				__( 'IT-Sicherheits-Check (interaktiv)', 'meit' ),
				meit_b_section( array( meit_b_head( 'Selbsttest', 'Wo steht Ihr Betrieb?', 'Zehn Fragen zeigen, wo die größten Lücken sind.', 'center' ), meit_b_dynamic( 'meit/sicherheitscheck', array( 'level' => 3 ) ) ), 'mist' ),
			),
			'ausfallrechner'   => array(
				__( 'Ausfallkosten-Rechner (interaktiv)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/ausfallrechner', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'phishing-test'    => array(
				__( 'Phishing-Test (Quiz mit Beispiel-Mails)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/phishing-test', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'passwort-check'   => array(
				__( 'Passwort-Check mit Generator', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/passwort-check', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'nis2-check'       => array(
				__( 'NIS2-Check (Betroffenheit nach NISG 2026)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/nis2-check', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'mailcheck'        => array(
				__( 'E-Mail-Check (SPF, DKIM, DMARC einer Domain)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/mailcheck', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'webcheck'         => array(
				__( 'Website-Check (HTTPS, Zertifikat, Schutz-Header)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/webcheck', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'lifecycle'        => array(
				__( 'Support-Ende-Check (Windows, Server, Office)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/lifecycle', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'backup'           => array(
				__( 'Backup-Check (3-2-1-1-0, Wiederherstellungszeit)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/backup', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'cyber-check'      => array(
				__( 'Cyberversicherungs-Check (Fragebogen-Vorbereitung)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/cyber-check', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'm365-check'       => array(
				__( 'Microsoft-365-Check (zwölf Einstellungen)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/m365-check', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'netz-check'       => array(
				__( 'Netzwerk- & WLAN-Check (Router, Firewall, WLAN)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/netz-check', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'warnungen'        => array(
				__( 'Aktuelle Sicherheitswarnungen (CERT.at, live)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/warnungen', array( 'align' => 'wide' ) ), 'mist' ),
			),
			'warnungen-kurz'   => array(
				__( 'Sicherheitswarnungen kompakt (3 neueste)', 'meit' ),
				meit_b_section(
					meit_b_dynamic(
						'meit/warnungen',
						array(
							'align' => 'wide',
							'style' => 'compact',
							'count' => 3,
							'title' => 'Gerade aktuell: Warnungen von CERT.at',
						)
					)
				),
			),
			'lexikon'          => array(
				__( 'IT-Lexikon (A–Z mit Suche)', 'meit' ),
				meit_b_section( meit_b_dynamic( 'meit/lexikon', array( 'align' => 'wide' ) ) ),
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
