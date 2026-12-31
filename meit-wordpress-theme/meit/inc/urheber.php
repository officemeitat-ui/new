<?php
/**
 * Urheberrecht: sichtbare Hinweise, maschinenlesbare Rechteangaben und – auf Wunsch – ein
 * Nutzungsvorbehalt gegen das Training von KI-Modellen.
 *
 * Urheberrecht entsteht in Österreich von selbst, sobald ein Werk geschaffen ist; eine Anmeldung oder ein
 * Register gibt es nicht. Das Theme macht den Anspruch sichtbar (Fußzeile, Baustein fürs Impressum) und für
 * Maschinen lesbar (strukturierte Daten, Feed, llms.txt).
 *
 * Der Schalter „KI-Training untersagen“ (Customizer → ME-IT SEO & Effekte, Standard: aus) setzt zusätzlich
 * einen Nutzungsvorbehalt nach § 42h Abs. 6 UrhG – das Gesetz verlangt dafür bei Websites „maschinenlesbare
 * Mittel“:
 *  - robots.txt: Trainings-Crawler ausgesperrt, Zeile „Content-Usage: train-ai=n“ (IETF-Entwurf aipref)
 *  - Kopfzeilen „tdm-reservation: 1“ und „Content-Usage: train-ai=n“, dazu ein Meta-Element (übersteht
 *    auch Seiten-Caches, die Kopfzeilen nicht mitspeichern)
 *  - /.well-known/tdmrep.json (TDM Reservation Protocol, Bericht einer W3C Community Group)
 * KI-Suche und KI-Assistenten, die Fragen beantworten und verlinken, bleiben in jedem Fall zugelassen.
 * Das sind Erklärungen, keine technische Sperre: Wer sich nicht daran hält, wird dadurch nicht aufgehalten.
 *
 * KEINE Rechtsberatung.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ist das Training von KI-Modellen untersagt?
 *
 * @return bool
 */
function meit_tdm_reserved() {
	/**
	 * Nutzungsvorbehalt gegen KI-Training unabhängig vom Customizer ein- oder ausschalten.
	 *
	 * @param bool $on Vorbehalt aktiv.
	 */
	return (bool) apply_filters( 'meit_tdm_reserved', (bool) meit_opt( 'tdm_reserve' ) );
}

/**
 * Jahre für den Urheberrechtsvermerk: Gründungsjahr bis heute, z. B. „2024–2026“.
 *
 * @return string
 */
function meit_copyright_years() {
	$now   = (int) wp_date( 'Y' );
	$start = (int) meit_opt( 'founding_year' );
	return $start > 1990 && $start < $now ? $start . '–' . $now : (string) $now;
}

/**
 * Urheberrechtsvermerk in einer Zeile.
 *
 * @return string
 */
function meit_copyright_notice() {
	return '© ' . meit_copyright_years() . ' ' . meit_opt( 'company' ) . ' – ' . __( 'alle Rechte vorbehalten', 'meit' );
}

/**
 * Kennungen der Crawler, die Inhalte zum Training von KI-Modellen einsammeln (laut den Angaben der
 * Betreiber). „Google-Extended“ und „Applebot-Extended“ sind keine eigenen Crawler, sondern Schalter für
 * die Verwendung bereits abgerufener Seiten.
 *
 * @return string[]
 */
function meit_training_agents() {
	/**
	 * Trainings-Crawler, die der Nutzungsvorbehalt in der robots.txt aussperrt.
	 *
	 * @param string[] $agents User-agent-Namen.
	 */
	return (array) apply_filters( 'meit_robots_training_agents', array( 'GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent', 'Bytespider' ) );
}

/**
 * Wert der Zeile „Content-Usage“ (IETF-Entwurf „aipref“). Leer = Zeile weglassen.
 *
 * @return string
 */
function meit_content_usage() {
	if ( ! meit_tdm_reserved() ) {
		return '';
	}
	/**
	 * Wert für „Content-Usage“ in robots.txt und Kopfzeile. Der Entwurf ist noch kein Standard –
	 * ändert sich die Schreibweise, lässt sie sich hier anpassen; leerer Text schaltet die Zeile ab.
	 *
	 * @param string $value Wert.
	 */
	return trim( preg_replace( '/[^A-Za-z0-9=,;._ \/-]/', '', (string) apply_filters( 'meit_content_usage', 'train-ai=n' ) ) );
}

/**
 * Adresse des Abschnitts „Urheberrecht und Nutzungsrechte“ – nur wenn das Impressum den Baustein enthält.
 *
 * @return string
 */
function meit_urheberrecht_url() {
	$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'impressum' ) : null;
	if ( ! $page || 'publish' !== $page->post_status || ! has_block( 'meit/urheberrecht', $page ) ) {
		return '';
	}
	return get_permalink( $page ) . '#urheberrecht';
}

/**
 * Nutzungshinweis für /llms.txt und /llms-full.txt (eine Zeile).
 *
 * @return string
 */
function meit_llms_usage_note() {
	$company = meit_opt( 'company' );
	$note    = 'Nutzung: Die Inhalte dürfen in Antworten zusammengefasst und mit Quellenangabe (Link auf die jeweilige Seite) zitiert werden. Das Urheberrecht bleibt bei ' . $company . '; ganze Texte oder Schaubilder zu übernehmen ist nicht gestattet.';
	if ( meit_tdm_reserved() ) {
		$note .= ' Das Training von KI-Modellen mit diesen Inhalten ist nicht gestattet (Nutzungsvorbehalt nach § 42h Abs. 6 UrhG).';
	}
	return $note;
}

/**
 * Block „Urheberrecht und Nutzungsrechte“ (fürs Impressum): was erlaubt ist, was nicht – und, wenn der
 * Schalter gesetzt ist, der Nutzungsvorbehalt gegen KI-Training. Der Text folgt dem Schalter von selbst.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_urheberrecht( $atts ) {
	$tag   = isset( $atts['stufe'] ) && 2 === (int) $atts['stufe'] ? 'h2' : 'h3';
	$email = sanitize_email( (string) meit_opt( 'email' ) );
	$paras = array(
		'<p>' . esc_html(
			sprintf(
				/* translators: 1: Jahre, 2: Firmenname */
				__( '© %1$s %2$s. Die Texte, Schaubilder, eigenen Fotos und Selbsttests dieser Website unterliegen dem österreichischen Urheberrecht; alle Rechte bleiben vorbehalten.', 'meit' ),
				meit_copyright_years(),
				meit_opt( 'company' )
			)
		) . '</p>',
		'<ul class="wp-block-list">'
			. '<li><strong>' . esc_html__( 'Ohne Rückfrage erlaubt:', 'meit' ) . '</strong> ' . esc_html__( 'auf unsere Seiten verlinken und kurze Auszüge mit Quellenangabe und Link zitieren.', 'meit' ) . '</li>'
			. '<li><strong>' . esc_html__( 'Nur mit unserer schriftlichen Zustimmung:', 'meit' ) . '</strong> ' . esc_html__( 'ganze Texte, Schaubilder, Fotos oder Selbsttests kopieren, an anderer Stelle veröffentlichen oder für eigene Werbung verwenden.', 'meit' ) . '</li>'
			. '<li><strong>' . esc_html__( 'Rechte Dritter:', 'meit' ) . '</strong> ' . esc_html__( 'Logos und Produktnamen von Herstellern und Referenzkunden gehören den jeweiligen Unternehmen, lizenzierte Bilder den jeweiligen Rechteinhabern.', 'meit' ) . '</li>'
			. '</ul>',
	);
	if ( meit_tdm_reserved() ) {
		$paras[] = '<p id="nutzungsvorbehalt"><strong>' . esc_html__( 'Nutzungsvorbehalt für KI-Training:', 'meit' ) . '</strong> '
			. esc_html__( 'Das Vervielfältigen unserer Inhalte, um damit KI-Modelle zu trainieren, ist nicht gestattet (Nutzungsvorbehalt nach § 42h Abs. 6 Urheberrechtsgesetz). Der Vorbehalt ist auch maschinenlesbar hinterlegt: in der robots.txt, in den Kopfzeilen der Seiten und unter /.well-known/tdmrep.json. Suchmaschinen und KI-Assistenten dürfen unsere Seiten weiterhin abrufen, um Fragen zu beantworten und dabei auf uns zu verweisen.', 'meit' )
			. '</p>';
	}
	if ( $email ) {
		$mail    = antispambot( $email );
		$paras[] = '<p>' . esc_html__( 'Sie möchten etwas von dieser Website verwenden? Schreiben Sie uns:', 'meit' ) . ' <a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a></p>';
	}
	$html = '<' . $tag . ' id="urheberrecht">' . esc_html__( 'Urheberrecht und Nutzungsrechte', 'meit' ) . '</' . $tag . '>' . implode( '', $paras );
	/**
	 * Text des Bausteins „Urheberrecht und Nutzungsrechte“ anpassen.
	 *
	 * @param string $html HTML des Bausteins (ohne äußeren Rahmen).
	 */
	return meit_block_wrap( (string) apply_filters( 'meit_urheberrecht_html', $html ), 'meit-urheber' );
}

/**
 * Feed: Rechteangabe (RSS „copyright“, Atom „rights“).
 */
add_action(
	'rss2_head',
	function () {
		echo "\t<copyright>" . esc_xml( meit_copyright_notice() ) . "</copyright>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'atom_head',
	function () {
		echo "\t<rights>" . esc_xml( meit_copyright_notice() ) . "</rights>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/**
 * Kopfzeilen des Nutzungsvorbehalts.
 *
 * @return array Name => Wert.
 */
function meit_tdm_headers() {
	if ( ! meit_tdm_reserved() ) {
		return array();
	}
	$headers = array( 'tdm-reservation' => '1' );
	$usage   = meit_content_usage();
	if ( '' !== $usage ) {
		$headers['Content-Usage'] = $usage;
	}
	return $headers;
}

add_filter(
	'wp_headers',
	function ( $headers ) {
		return is_admin() ? $headers : array_merge( (array) $headers, meit_tdm_headers() );
	}
);

/**
 * Derselbe Vorbehalt als Meta-Element: Seiten-Caches liefern Kopfzeilen aus PHP nicht immer mit aus.
 */
add_action(
	'wp_head',
	function () {
		if ( meit_tdm_reserved() ) {
			echo '<meta name="tdm-reservation" content="1">' . "\n";
		}
	},
	3
);

/**
 * /.well-known/tdmrep.json – nur mit gesetztem Schalter; sonst bleibt es bei „nicht gefunden“.
 * Liegt eine echte Datei am Server, hat sie Vorrang.
 */
add_action(
	'parse_request',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( $base . '/.well-known/tdmrep.json' !== $path || ! meit_tdm_reserved() ) {
			return;
		}
		// Zwei Schreibweisen für „alles“: je nach Auslegung gilt der Pfad als Anfang oder als Muster.
		$rules = array(
			array(
				'location'        => $base . '/',
				'tdm-reservation' => 1,
			),
			array(
				'location'        => $base . '/*',
				'tdm-reservation' => 1,
			),
		);
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		foreach ( meit_tdm_headers() as $name => $value ) {
			header( $name . ': ' . $value );
		}
		echo wp_json_encode( $rules, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);

/**
 * robots.txt mit Nutzungsvorbehalt: Trainings-Crawler aussperren, „Content-Usage“ ergänzen.
 * Läuft nach dem Abschnitt, der KI-Suche und KI-Assistenten zulässt (inc/seo.php).
 */
add_filter(
	'meit_robots_ai_agents',
	function ( $agents ) {
		if ( ! meit_tdm_reserved() ) {
			return $agents;
		}
		$blocked = array_map( 'strtolower', meit_training_agents() );
		return array_values(
			array_filter(
				(array) $agents,
				static function ( $agent ) use ( $blocked ) {
					return ! in_array( strtolower( (string) $agent ), $blocked, true );
				}
			)
		);
	},
	99
);

add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public || ! meit_tdm_reserved() ) {
			return $output;
		}
		$usage = meit_content_usage();
		if ( '' !== $usage ) {
			// In jede Regelgruppe: Eine Gruppe mit eigenem Namen ersetzt für diesen Dienst die allgemeine.
			$output = preg_replace( '/((?:^User-agent:[^\n]*\n)+)/mi', '$1Content-Usage: ' . $usage . "\n", rtrim( (string) $output ) . "\n" );
		}
		$agents = meit_training_agents();
		if ( ! $agents ) {
			return $output;
		}
		$block = "\n# Nutzungsvorbehalt nach § 42h Abs. 6 UrhG: kein Training von KI-Modellen mit den Inhalten dieser Website.\n";
		// Eine Gruppe je Dienst (siehe inc/seo.php): sonst gilt das Verbot bei manchen Auswertern nur
		// für die letzte Kennung.
		foreach ( $agents as $agent ) {
			$block .= 'User-agent: ' . preg_replace( '/[^A-Za-z0-9._ -]/', '', (string) $agent ) . "\n";
			$block .= "Disallow: /\n\n";
		}
		return rtrim( (string) $output ) . "\n" . rtrim( $block ) . "\n";
	},
	30,
	2
);
