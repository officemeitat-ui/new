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
		'linkedin'       => '',
		'facebook'       => '',
		'instagram'      => '',
		'google_profile' => '',
		'cf7_id'         => '',
		'seo_fallback'   => true,
		'schema'         => true,
		'cta_band'       => true,
		'effects'        => true,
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
			'google_profile' => __( 'Google-Unternehmensprofil (URL)', 'meit' ),
			'linkedin'       => __( 'LinkedIn (URL)', 'meit' ),
			'facebook'       => __( 'Facebook (URL)', 'meit' ),
			'instagram'      => __( 'Instagram (URL)', 'meit' ),
			'cf7_id'         => __( 'Contact Form 7: Formular-ID (leer = erstes Formular)', 'meit' ),
		);
		$defaults    = meit_defaults();

		foreach ( $text_fields as $key => $label ) {
			$is_url = in_array( $key, array( 'maps_url', 'google_profile', 'linkedin', 'facebook', 'instagram' ), true );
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
			'schema'       => __( 'Strukturierte Daten ausgeben (LocalBusiness, Service, FAQ, Brotkrumen)', 'meit' ),
			'cta_band'     => __( 'Kontaktband über der Fußzeile auf allen Seiten', 'meit' ),
			'effects'      => __( 'Zoom- und Scroll-Effekte (bei „Bewegung reduzieren“ im System immer aus)', 'meit' ),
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
