<?php
/**
 * Firmendaten und Schalter im Customizer (Design → Customizer → ME-IT Firmendaten).
 *
 * Alle Angaben, die mehrfach vorkommen (Kopf, Fußzeile, Kontaktband, strukturierte Daten),
 * kommen von hier. So bleibt NAP (Name, Adresse, Telefon) überall gleich – wichtig für Local SEO.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standardwerte (Stand der bisherigen Website www.meit.at).
 */
function meit_defaults() {
	return array(
		'company'        => 'ME-IT',
		'legal_name'     => 'ME-IT Inhaber Michael Esterbauer',
		'founder'        => 'Michael Esterbauer',
		'founding_year'  => '2024',
		'claim'          => 'sicher | innovativ | persönlich',
		'phone'          => '+43 6245 21911',
		'email'          => 'office@meit.at',
		'street'         => 'Wiestal Landesstraße 45',
		'zip'            => '5400',
		'city'           => 'Hallein',
		'region'         => 'Salzburg',
		'country'        => 'AT',
		'hours_text'     => "Mo – Do: 07:30 – 16:30 Uhr\nFr: 07:30 – 13:30 Uhr",
		'hours_mo_th'    => '07:30-16:30',
		'hours_fr'       => '07:30-13:30',
		'vat'            => 'ATU80908779',
		'area_served'    => 'Hallein, Salzburg, Tennengau, Golling, Kuchl, Puch, Oberalm, Adnet, Bad Vigaun, Abtenau, Grödig, Anif, Elsbethen',
		'geo_lat'        => '',
		'geo_lng'        => '',
		'maps_url'       => 'https://www.google.com/maps/search/?api=1&query=ME-IT+Wiestal+Landesstra%C3%9Fe+45+5400+Hallein',
		'linkedin'       => 'https://www.linkedin.com/in/michael-esterbauer-082147321/',
		'facebook'       => 'https://www.facebook.com/profile.php?id=61562105229158',
		'instagram'      => '',
		'google_profile' => '',
		'google_review'  => '',
		'business_purpose' => 'IT-Dienstleistungen: Beratung, Einrichtung, Betreuung und Absicherung von IT-Systemen für Unternehmen und Privatkunden',
		'trade'          => '',
		'authority'      => 'Bezirkshauptmannschaft Hallein',
		'chamber'        => 'Wirtschaftskammer Salzburg',
		'lang_at'        => true,
		'quick_contact'  => true,
		'whatsapp'       => '',
		'remote_support_url' => '',
		'callback'       => true,
		'cf7_id'         => '',
		'form_engine'    => 'meit',
		'turnstile_site' => '',
		'turnstile_secret' => '',
		'seo_fallback'   => true,
		'aioseo_bridge'  => true,
		'schema'         => true,
		'cta_band'       => true,
		'color_style'    => 'light',
		'brand_colors'   => 'soft',
		'look'           => 'natural',
		'hero_pattern'   => 'contour',
		'color_switch'   => 'switch',
		'effects'        => true,
		'smooth_scroll'  => true,
		'cursor'         => true,
		'intro'          => true,
		'decode'         => true,
		'lexikon_tips'   => true,
		'tdm_reserve'    => false,
		'closed_dates'   => '',
		'hero_video'     => 0,
		'logo_video'     => 0,
		'hero_card'      => 'check',
		'og_image'       => '',
	);
}

/**
 * Wert lesen.
 *
 * @param string $key Schlüssel aus meit_defaults().
 * @return mixed
 */
function meit_opt( $key ) {
	$defaults = meit_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'meit_' . $key, $default );
}

/**
 * Heller Farbstil aktiv? (Standard; Filter `meit_light_style` für Sonderfälle.)
 *
 * @return bool
 */
function meit_is_light() {
	return (bool) apply_filters( 'meit_light_style', 'dark' !== meit_opt( 'color_style' ) );
}

/**
 * ME-IT-Farben kräftig (Türkis, Orange wie die bisherige meit.at)? Nur im hellen Farbstil.
 * Seit 2.40.1 nur noch auf Wunsch; Standard ist „Dezent“ (kräftiges Türkis nur in kleinen Kästen).
 * Filter `meit_brand_colors` (true/false) für Sonderfälle.
 *
 * @return bool
 */
function meit_brand_strong() {
	return (bool) apply_filters( 'meit_brand_colors', 'strong' === meit_opt( 'brand_colors' ) );
}

/**
 * Optik „Natürlich“ (seit 2.41.0 Standard): ruhigere Schrift und Formen, weniger Baukasten-Merkmale
 * (assets/css/natur.css, Body-Klasse meit-natur). Filter `meit_look_natural` (true/false) für Sonderfälle.
 *
 * @return bool
 */
function meit_look_natural() {
	return (bool) apply_filters( 'meit_look_natural', 'classic' !== meit_opt( 'look' ) );
}

/**
 * Muster im Seitenkopf der Startseite (und der Fehlerseite): 'contour' (Höhenlinien wie auf einer
 * Wanderkarte, Standard seit 2.45.0) oder 'network' (Punkte-Netzwerk wie bis 2.44).
 * Filter `meit_hero_pattern` für Sonderfälle.
 *
 * @return string
 */
function meit_hero_pattern() {
	$pattern = (string) apply_filters( 'meit_hero_pattern', meit_opt( 'hero_pattern' ) );
	return 'network' === $pattern ? 'network' : 'contour';
}

/**
 * Hell/Dunkel-Schalter für Besucher: 'off', 'switch' oder 'auto' (folgt ohne eigene Wahl dem Gerät).
 *
 * @return string
 */
function meit_scheme_mode() {
	$mode = (string) apply_filters( 'meit_color_switch', meit_opt( 'color_switch' ) );
	return in_array( $mode, array( 'off', 'switch', 'auto' ), true ) ? $mode : 'switch';
}

/**
 * Telefonnummer für tel:-Links (nur Ziffern und +).
 */
function meit_phone_href() {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) meit_opt( 'phone' ) );
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'meit_company',
			array(
				'title'       => __( 'ME-IT Firmendaten', 'meit' ),
				'priority'    => 30,
				'description' => __( 'Diese Angaben erscheinen in Kopf, Fußzeile, Kontaktband und in den strukturierten Daten für Google (LocalBusiness).', 'meit' ),
			)
		);
		$wp_customize->add_section(
			'meit_features',
			array(
				'title'    => __( 'ME-IT SEO & Effekte', 'meit' ),
				'priority' => 31,
			)
		);

		$text_fields = array(
			'company'        => __( 'Firmenname (kurz)', 'meit' ),
			'legal_name'     => __( 'Firmenwortlaut (rechtlich)', 'meit' ),
			'founder'        => __( 'Inhaber / Gründer', 'meit' ),
			'founding_year'  => __( 'Gründungsjahr', 'meit' ),
			'claim'          => __( 'Claim', 'meit' ),
			'phone'          => __( 'Telefon', 'meit' ),
			'email'          => __( 'E-Mail', 'meit' ),
			'street'         => __( 'Straße', 'meit' ),
			'zip'            => __( 'PLZ', 'meit' ),
			'city'           => __( 'Ort', 'meit' ),
			'region'         => __( 'Bundesland', 'meit' ),
			'country'        => __( 'Land (ISO, z. B. AT)', 'meit' ),
			'hours_mo_th'    => __( 'Öffnungszeit Mo–Do (für Google, Format 07:30-16:30)', 'meit' ),
			'hours_fr'       => __( 'Öffnungszeit Fr (Format 07:30-13:30)', 'meit' ),
			'vat'            => __( 'UID-Nummer', 'meit' ),
			'area_served'    => __( 'Einzugsgebiet (Orte, mit Komma getrennt)', 'meit' ),
			'geo_lat'        => __( 'Breitengrad (optional, z. B. 47.68)', 'meit' ),
			'geo_lng'        => __( 'Längengrad (optional, z. B. 13.10)', 'meit' ),
			'maps_url'       => __( 'Link zu Google Maps', 'meit' ),
			'google_profile' => __( 'Google-Unternehmensprofil (URL, z. B. https://maps.app.goo.gl/…)', 'meit' ),
			'google_review'  => __( 'Google-Link „Bewertung schreiben“ (im Unternehmensprofil unter „Rezensionen erhalten“)', 'meit' ),
			'business_purpose' => __( 'Impressum: Unternehmensgegenstand', 'meit' ),
			'trade'          => __( 'Impressum: Gewerbe laut Gewerbeschein (z. B. „Dienstleistungen in der automatischen Datenverarbeitung und Informationstechnik“)', 'meit' ),
			'authority'      => __( 'Impressum: Gewerbebehörde', 'meit' ),
			'chamber'        => __( 'Impressum: Kammer / Fachgruppe', 'meit' ),
			'linkedin'       => __( 'LinkedIn (URL)', 'meit' ),
			'facebook'       => __( 'Facebook (URL)', 'meit' ),
			'instagram'      => __( 'Instagram (URL)', 'meit' ),
			'cf7_id'         => __( 'Contact Form 7: Formular-ID (nur wenn unter „Effekte“ das Kontaktformular auf Contact Form 7 steht; leer = erstes Formular)', 'meit' ),
			'whatsapp'       => __( 'WhatsApp-Nummer für den Kontakt-Button (z. B. +43 664 1234567; leer = kein WhatsApp)', 'meit' ),
			'remote_support_url' => __( 'Fernwartung: Link zum Support-Programm (z. B. TeamViewer QuickSupport oder AnyDesk; leer = ausblenden)', 'meit' ),
		);
		$defaults    = meit_defaults();

		foreach ( $text_fields as $key => $label ) {
			$is_url = in_array( $key, array( 'maps_url', 'google_profile', 'google_review', 'linkedin', 'facebook', 'instagram', 'remote_support_url' ), true );
			$wp_customize->add_setting(
				'meit_' . $key,
				array(
					'default'           => $defaults[ $key ],
					'sanitize_callback' => $is_url ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				'meit_' . $key,
				array(
					'label'   => $label,
					'section' => 'meit_company',
					'type'    => $is_url ? 'url' : 'text',
				)
			);
		}

		$wp_customize->add_setting(
			'meit_closed_dates',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'meit_closed_dates',
			array(
				'label'       => __( 'Zusätzlich geschlossen (Betriebsurlaub)', 'meit' ),
				'description' => __( 'Für die Anzeige „Jetzt erreichbar“. Einzelne Tage oder Zeiträume, mit Komma getrennt, z. B. „24.12.2026–06.01.2027, 14.02.2027“. Österreichische Feiertage sind schon eingerechnet.', 'meit' ),
				'section'     => 'meit_company',
				'type'        => 'text',
			)
		);

		$wp_customize->add_setting(
			'meit_hero_video',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'meit_hero_video',
				array(
					'label'       => __( 'Startseite: Hintergrundvideo (optional)', 'meit' ),
					'description' => __( 'Kurzes, stummes MP4 (10–20 Sekunden, max. ca. 8 MB, ohne erkennbare Personen ohne deren Einverständnis). Wird nur am Computer und Tablet geladen, nicht bei „Datensparen“ oder „Bewegung reduzieren“.', 'meit' ),
					'section'     => 'meit_features',
					'mime_type'   => 'video',
				)
			)
		);

		$wp_customize->add_setting(
			'meit_logo_video',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'meit_logo_video',
				array(
					'label'       => __( 'Logo-Video (Block „Logo-Video“, Startseite)', 'meit' ),
					'description' => __( 'Das animierte ME-IT-Logo neben „Kurz gesagt“ auf der Startseite. Leer lassen: Dann nimmt die Website das neueste Video aus der Mediathek, dessen Titel „logo“ enthält (das Logo-Video der bisherigen Startseite). Spielt ohne Ton, erst wenn es ins Bild kommt; bei „Animationen aus“ steht das Logo als Bild da.', 'meit' ),
					'section'     => 'meit_features',
					'mime_type'   => 'video',
				)
			)
		);

		$wp_customize->add_setting(
			'meit_hours_text',
			array(
				'default'           => $defaults['hours_text'],
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			'meit_hours_text',
			array(
				'label'   => __( 'Öffnungszeiten (Anzeige)', 'meit' ),
				'section' => 'meit_company',
				'type'    => 'textarea',
			)
		);

		$toggles = array(
			'seo_fallback' => __( 'Meta-Beschreibung, Open Graph und Canonical ausgeben, wenn kein SEO-Plugin (AIOSEO, Yoast, Rank Math, SEOPress) aktiv ist', 'meit' ),
			'aioseo_bridge' => __( 'All in One SEO: SEO-Titel und Beschreibung aus „ME-IT: Seitenkopf & SEO“ verwenden, wenn in AIOSEO für die Seite nichts Eigenes eingetragen ist', 'meit' ),
			'schema'       => __( 'Strukturierte Daten ausgeben (LocalBusiness, Service, FAQ, Brotkrumen)', 'meit' ),
			'cta_band'     => __( 'Kontaktband über der Fußzeile auf allen Seiten', 'meit' ),
			'effects'      => __( 'Zoom- und Scroll-Effekte (bei „Bewegung reduzieren“ im System immer aus)', 'meit' ),
			'smooth_scroll' => __( 'Weiches Scrollen am Computer (Maus/Trackpad; am Handy bleibt das normale Scrollen)', 'meit' ),
			'cursor'       => __( 'Cursor-Begleiter am Computer (Kreis folgt der Maus, Hinweise wie „Ansehen“)', 'meit' ),
			'intro'        => __( 'Intro-Animation beim ersten Besuch (Logo, ca. 1,5 Sekunden, einmal pro Sitzung)', 'meit' ),
			'decode'       => __( 'Dachzeilen „entschlüsseln“ sich beim Erscheinen (Cyber-Effekt)', 'meit' ),
			'lexikon_tips' => __( 'Fachbegriffe im Text erklären: Begriffe aus dem IT-Lexikon beim ersten Vorkommen unterstreichen, Klick zeigt die Kurz-Erklärung', 'meit' ),
			'lang_at'      => __( 'Sprache als Deutsch (Österreich) kennzeichnen (lang="de-AT", og:locale de_AT)', 'meit' ),
			'quick_contact' => __( 'Schwebender Kontakt-Button unten rechts (Anrufen, WhatsApp, E-Mail) – ersetzt Plugins wie Chaty', 'meit' ),
			'callback'     => __( 'Rückruf-Service im Kontakt-Button (Formular, kommt per E-Mail an die Firmenadresse)', 'meit' ),
		);
		foreach ( $toggles as $key => $label ) {
			$wp_customize->add_setting(
				'meit_' . $key,
				array(
					'default'           => $defaults[ $key ],
					'sanitize_callback' => 'rest_sanitize_boolean',
				)
			);
			$wp_customize->add_control(
				'meit_' . $key,
				array(
					'label'   => $label,
					'section' => 'meit_features',
					'type'    => 'checkbox',
				)
			);
		}

		$wp_customize->add_setting(
			'meit_tdm_reserve',
			array(
				'default'           => $defaults['tdm_reserve'],
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		$wp_customize->add_control(
			'meit_tdm_reserve',
			array(
				'label'       => __( 'KI-Training untersagen (Nutzungsvorbehalt nach § 42h Abs. 6 UrhG)', 'meit' ),
				'description' => __( 'Aus (empfohlen, wenn die Website in KI-Antworten gut gefunden werden soll): KI-Dienste dürfen die Seiten lesen, zitieren und zum Training verwenden. Ein: Die Website erklärt für Menschen und Maschinen, dass ihre Inhalte nicht zum Training von KI-Modellen verwendet werden dürfen – in der robots.txt (Trainings-Crawler von OpenAI, Anthropic, Google, Apple, Meta, Common Crawl und ByteDance), in den Kopfzeilen, unter /.well-known/tdmrep.json und im Baustein „Urheberrecht und Nutzungsrechte“ fürs Impressum. KI-Suche und KI-Assistenten, die Fragen beantworten und auf die Website verlinken, bleiben zugelassen. Bei Google sperrt dieselbe Kennung auch die Nutzung in der Gemini-App. Seriöse Anbieter halten sich an den Vorbehalt; technisch verhindern lässt sich das Auslesen nicht.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'checkbox',
			)
		);

		$wp_customize->add_setting(
			'meit_form_engine',
			array(
				'default'           => $defaults['form_engine'],
				'sanitize_callback' => static function ( $value ) {
					return 'cf7' === $value ? 'cf7' : 'meit';
				},
			)
		);
		$wp_customize->add_control(
			'meit_form_engine',
			array(
				'label'       => __( 'Kontaktformular', 'meit' ),
				'description' => __( 'Der Anfrage-Assistent ist eingebaut (kein Plugin nötig): drei kurze Schritte, die Anfrage kommt per E-Mail an die Firmenadresse. Contact Form 7 nur wählen, wenn das Plugin schon eingerichtet ist.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'meit' => __( 'ME-IT Anfrage-Assistent (empfohlen)', 'meit' ),
					'cf7'  => __( 'Contact Form 7 (Plugin)', 'meit' ),
				),
			)
		);

		$wp_customize->add_setting(
			'meit_color_style',
			array(
				'default'           => $defaults['color_style'],
				'sanitize_callback' => static function ( $value ) {
					return 'dark' === $value ? 'dark' : 'light';
				},
			)
		);
		$wp_customize->add_control(
			'meit_color_style',
			array(
				'label'       => __( 'Farbstil', 'meit' ),
				'description' => __( 'Hell: Weiß und Türkis wie die bisherige meit.at, große Momente in ME-IT-Türkis. Dunkel: Nachtblau – mit dem Hell/Dunkel-Schalter die ganze Website, ohne Schalter Seitenköpfe und Sektionen (Cyber-Look). Gilt für Besucher ohne eigene Wahl.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'light' => __( 'Hell (empfohlen)', 'meit' ),
					'dark'  => __( 'Dunkel', 'meit' ),
				),
			)
		);

		$wp_customize->add_setting(
			'meit_brand_colors',
			array(
				'default'           => $defaults['brand_colors'],
				'sanitize_callback' => static function ( $value ) {
					return 'strong' === $value ? 'strong' : 'soft';
				},
			)
		);
		$wp_customize->add_control(
			'meit_brand_colors',
			array(
				'label'       => __( 'Farbstärke (heller Farbstil)', 'meit' ),
				'description' => __( 'Dezent: ruhige Seiten, das kräftige ME-IT-Türkis nur in kleinen Abschnitten (ME-IT-Kasten neben dem Logo-Video, „Kurz gesagt“, Hinweise, Tipp). Kräftig: Türkis und Orange auf allen Seiten, türkise Überschriften, türkiser Abschluss „Reden wir über Ihre IT.“, türkise Rahmen um Fotos. Alle Schriften bleiben in beiden Fällen gut lesbar.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'soft'   => __( 'Dezent (empfohlen)', 'meit' ),
					'strong' => __( 'Kräftig', 'meit' ),
				),
			)
		);

		$wp_customize->add_setting(
			'meit_look',
			array(
				'default'           => $defaults['look'],
				'sanitize_callback' => static function ( $value ) {
					return 'classic' === $value ? 'classic' : 'natural';
				},
			)
		);
		$wp_customize->add_control(
			'meit_look',
			array(
				'label'       => __( 'Optik', 'meit' ),
				'description' => __( 'Natürlich: Überschriften in Libre Franklin, Beschriftungen in normaler Schreibweise statt Großbuchstaben, Knöpfe mit kleinen Ecken, Symbole ohne Kacheln, keine Rasterlinien. Wirkt weniger nach Baukasten oder KI. Verspielt: so wie bis Version 2.40 (Space Grotesk, Pillen-Knöpfe, Symbol-Kacheln). Inhalte, Bilder und Effekte bleiben in beiden Fällen gleich.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'natural' => __( 'Natürlich (empfohlen)', 'meit' ),
					'classic' => __( 'Verspielt (wie bis 2.40)', 'meit' ),
				),
			)
		);

		$wp_customize->add_setting(
			'meit_hero_pattern',
			array(
				'default'           => $defaults['hero_pattern'],
				'sanitize_callback' => static function ( $value ) {
					return 'network' === $value ? 'network' : 'contour';
				},
			)
		);
		$wp_customize->add_control(
			'meit_hero_pattern',
			array(
				'label'       => __( 'Muster im Seitenkopf der Startseite', 'meit' ),
				'description' => __( 'Höhenlinien: ruhiges Gelände wie auf einer Wanderkarte, das langsam wandert; unter dem Mauszeiger hebt sich eine kleine Kuppe. Netzwerk: Punkte und Linien wie bis Version 2.44. Gilt auch für die Fehlerseite (404).', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'contour' => __( 'Höhenlinien (empfohlen)', 'meit' ),
					'network' => __( 'Netzwerk (wie bis 2.44)', 'meit' ),
				),
			)
		);

		$wp_customize->add_setting(
			'meit_color_switch',
			array(
				'default'           => $defaults['color_switch'],
				'sanitize_callback' => static function ( $value ) {
					return in_array( $value, array( 'off', 'switch', 'auto' ), true ) ? $value : 'switch';
				},
			)
		);
		$wp_customize->add_control(
			'meit_color_switch',
			array(
				'label'       => __( 'Hell/Dunkel für Besucher', 'meit' ),
				'description' => __( 'Schalter mit Sonne/Mond im Seitenkopf und „Dunkle Ansicht“ in der Fußzeile. Die Wahl merkt sich der Browser. Ohne Wahl gilt der Farbstil oben – oder, mit „automatisch“, die Einstellung am Handy bzw. PC.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'switch' => __( 'Schalter anzeigen (empfohlen)', 'meit' ),
					'auto'   => __( 'Schalter anzeigen und automatisch der Geräte-Einstellung folgen', 'meit' ),
					'off'    => __( 'Kein Schalter', 'meit' ),
				),
			)
		);

		foreach ( array(
			'color_accent' => array( __( 'Markenfarbe (Akzent)', 'meit' ), '#00bcd4' ),
			'color_dark'   => array( __( 'Dunkle Grundfarbe', 'meit' ), '#0a1220' ),
		) as $key => $conf ) {
			$wp_customize->add_setting(
				'meit_' . $key,
				array(
					'default'           => $conf[1],
					'sanitize_callback' => 'sanitize_hex_color',
				)
			);
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					'meit_' . $key,
					array(
						'label'   => $conf[0],
						'section' => 'meit_features',
					)
				)
			);
		}

		$wp_customize->add_setting(
			'meit_og_image',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				'meit_og_image',
				array(
					'label'       => __( 'Standard-Vorschaubild für Social Media (1200 × 630 px)', 'meit' ),
					'description' => __( 'Wird verwendet, wenn eine Seite kein Beitragsbild hat.', 'meit' ),
					'section'     => 'meit_features',
				)
			)
		);
	}
);
