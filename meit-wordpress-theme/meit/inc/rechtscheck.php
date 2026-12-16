<?php
/**
 * Rechtstexte prüfen: Design → ME-IT Rechtstexte.
 *
 * Zeigt nach dem Wechsel auf dieses Theme, welche Rechtsseite (Impressum, Datenschutz,
 * Cookie-Richtlinie, AGB) technisch noch nicht in Ordnung ist:
 * - Bausteine des früheren Themes (Colibri) oder eines anderen Seiten-Baukastens im Text
 * - Platzhalter „[Hier: …]“ und andere Texte in eckigen Klammern, die kein Plugin verarbeitet
 * - Verweise auf deutsche Gesetze (§ 5 DDG/TMG, BDSG …) – ME-IT ist ein österreichisches Unternehmen
 * - interne Links, die zu keiner Seite führen
 * - Vorlage „Rechtstext (schmale Spalte)“ nicht eingestellt
 * - Impressum/Datenschutz ohne die Blöcke, die Firmendaten und Website-Technik aktuell halten
 *
 * Geprüft wird nur der Aufbau. Ob der Inhalt rechtlich stimmt, beurteilt diese Seite nicht.
 * Pflege: Filter `meit_rechtscheck_pages`, `meit_rechtscheck_hosts`, `meit_rechtscheck_findings`.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/** Vorlage für Rechtstexte. */
defined( 'MEIT_LEGAL_TEMPLATE' ) || define( 'MEIT_LEGAL_TEMPLATE', 'page-templates/template-legal.php' );

/**
 * Welche Seiten geprüft werden.
 *
 * @return array Slug => array( title, required ).
 */
function meit_rechtscheck_pages() {
	return (array) apply_filters(
		'meit_rechtscheck_pages',
		array(
			'impressum'         => array(
				'title'    => __( 'Impressum', 'meit' ),
				'required' => true,
			),
			'dsgvo'             => array(
				'title'    => __( 'Datenschutzerklärung', 'meit' ),
				'required' => true,
			),
			'cookie-richtlinie' => array(
				'title'    => __( 'Cookie-Richtlinie', 'meit' ),
				'required' => false,
			),
			'agb-unternehmen'   => array(
				'title'    => __( 'AGB für Unternehmen', 'meit' ),
				'required' => false,
			),
			'agb-privatkunden'  => array(
				'title'    => __( 'AGB für Privatkunden', 'meit' ),
				'required' => false,
			),
		)
	);
}

/**
 * Eigene Adressen der Website (ohne „www.“) – Links dorthin gelten als intern.
 *
 * @return string[]
 */
function meit_rechtscheck_hosts() {
	$hosts = array( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'meit.at' );
	$hosts = (array) apply_filters( 'meit_rechtscheck_hosts', $hosts );
	$clean = array();
	foreach ( $hosts as $host ) {
		$host = preg_replace( '/^www\./', '', strtolower( trim( (string) $host ) ) );
		if ( '' !== $host ) {
			$clean[ $host ] = true;
		}
	}
	return array_keys( $clean );
}

/**
 * Führt ein interner Pfad zu einer veröffentlichten Seite, einem Archiv oder einer Datei?
 *
 * @param string $path Pfad, z. B. /dsgvo/.
 * @return bool
 */
function meit_rechtscheck_path_exists( $path ) {
	$rel = trim( rawurldecode( (string) $path ), '/' );
	// WordPress in einem Unterordner (z. B. Testkopie): Ordner am Anfang abziehen.
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $rel . '/', $home . '/' ) ) {
		$rel = trim( substr( $rel, strlen( $home ) ), '/' );
	}
	if ( '' === $rel ) {
		return true;
	}
	if ( false !== strpos( $rel, '..' ) ) {
		return false;
	}
	if ( file_exists( ABSPATH . $rel ) ) {
		return true;
	}
	$id = url_to_postid( home_url( '/' . $rel . '/' ) );
	if ( $id ) {
		return 'publish' === get_post_status( $id );
	}
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		if ( ! $type->has_archive ) {
			continue;
		}
		$link = get_post_type_archive_link( $type->name );
		if ( $link && trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' ) === ( '' !== $home ? $home . '/' . $rel : $rel ) ) {
			return true;
		}
	}
	$posts_page = (int) get_option( 'page_for_posts' );
	if ( $posts_page && trim( (string) wp_parse_url( (string) get_permalink( $posts_page ), PHP_URL_PATH ), '/' ) === ( '' !== $home ? $home . '/' . $rel : $rel ) ) {
		return true;
	}
	return false;
}

/**
 * Interne Links im Text sammeln, die ins Leere führen.
 *
 * @param string $content Seiteninhalt.
 * @return string[] Pfade.
 */
function meit_rechtscheck_dead_links( $content ) {
	$hosts = meit_rechtscheck_hosts();
	$urls  = array();
	if ( preg_match_all( '/\shref\s*=\s*(["\'])(.*?)\1/is', $content, $m ) ) {
		$urls = $m[2];
	}
	// Ausgeschriebene Adressen im Fließtext („www.meit.at/dsgvo/“), auch ohne Link.
	$text = wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', ' ', $content ) );
	foreach ( $hosts as $host ) {
		if ( preg_match_all( '~(?<![\w@.\-/])(?:https?://)?(?:www\.)?' . preg_quote( $host, '~' ) . '(/[^\s"\'<>()\[\]]*)~iu', $text, $m ) ) {
			foreach ( $m[1] as $path ) {
				$urls[] = 'https://' . $host . rtrim( $path, '.,;:!?' );
			}
		}
	}
	$dead = array();
	$seen = array();
	foreach ( $urls as $url ) {
		$url = trim( html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url || '#' === $url[0] || preg_match( '/^(mailto|tel|sms|javascript|data|whatsapp):/i', $url ) ) {
			continue;
		}
		if ( '/' === $url[0] && 0 !== strpos( $url, '//' ) ) {
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		} else {
			$parts = wp_parse_url( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url );
			if ( empty( $parts['host'] ) ) {
				continue;
			}
			if ( ! in_array( preg_replace( '/^www\./', '', strtolower( $parts['host'] ) ), $hosts, true ) ) {
				continue;
			}
			$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		}
		$path = '/' . trim( $path, '/' );
		if ( '/' === $path || isset( $seen[ $path ] ) ) {
			continue;
		}
		$seen[ $path ] = true;
		if ( ! meit_rechtscheck_path_exists( $path ) ) {
			$dead[] = $path;
		}
	}
	return $dead;
}

/**
 * Verweise auf deutsche Gesetze im Text finden.
 *
 * @param string $text Text ohne HTML.
 * @return string[] Fundstellen (jede einmal).
 */
function meit_rechtscheck_german_law( $text ) {
	$found = array();
	$rules = '/§+\s*\d+[a-z]?(?:\s*(?:Abs\.?|Absatz)\s*\d+)?(?:\s*(?:S\.|Satz|Nr\.|Z)\s*\d+)?\s*(?:DDG|TMG|MStV|RStV|BDSG|TTDSG|TDDDG|VSBG)\b'
		. '|\b(?:TMG|DDG|MStV|RStV|BDSG|TTDSG|TDDDG|VSBG)\b'
		. '|Telemediengesetz|Digitale-Dienste-Gesetz|Rundfunkstaatsvertrag|Medienstaatsvertrag|Bundesdatenschutzgesetz'
		. '|deutsche[nmsr]?\s+(?:Urheberrecht|Recht\b)/u';
	if ( preg_match_all( $rules, $text, $m ) ) {
		foreach ( $m[0] as $hit ) {
			$hit = trim( preg_replace( '/\s+/u', ' ', $hit ) );
			// „§ 5 DDG“ deckt das einzelne „DDG“ mit ab.
			$found[ $hit ] = true;
		}
		foreach ( array_keys( $found ) as $hit ) {
			if ( false === strpos( $hit, ' ' ) ) {
				foreach ( array_keys( $found ) as $other ) {
					if ( $other !== $hit && false !== strpos( $other, $hit ) ) {
						unset( $found[ $hit ] );
						break;
					}
				}
			}
		}
	}
	return array_keys( $found );
}

/**
 * Text einer Seite ohne Block-Kommentare und HTML.
 *
 * @param string $content Inhalt.
 * @return string
 */
function meit_rechtscheck_plain( $content ) {
	$content = preg_replace( '/<!--.*?-->/s', ' ', (string) $content );
	$content = preg_replace( '#<(script|style)\b.*?</\1>#is', ' ', $content );
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * Eine Rechtsseite prüfen.
 *
 * @param string $slug Slug.
 * @param array  $def  Eintrag aus meit_rechtscheck_pages().
 * @param bool   $deep Auch den fertig ausgegebenen Text prüfen (Texte, die Plugins erzeugen).
 * @return array{slug:string,title:string,required:bool,page:?WP_Post,findings:array,state:string}
 */
function meit_rechtscheck_page( $slug, $def, $deep = false ) {
	$page     = meit_find_page( $slug );
	$required = ! empty( $def['required'] );
	$findings = array();
	$add      = function ( $level, $key, $text, $fix = '', $link = array() ) use ( &$findings ) {
		$findings[] = array(
			'level' => $level,
			'key'   => $key,
			'text'  => $text,
			'fix'   => $fix,
			'link'  => $link,
		);
	};
	$result   = array(
		'slug'     => $slug,
		'title'    => isset( $def['title'] ) ? $def['title'] : $slug,
		'required' => $required,
		'page'     => $page,
		'findings' => array(),
		'state'    => 'ok',
	);

	if ( ! $page ) {
		if ( $required ) {
			$add(
				'fehler',
				'missing',
				/* translators: %s: Adresse */
				sprintf( __( 'Die Seite fehlt (Adresse %s).', 'meit' ), '/' . $slug . '/' ),
				'impressum' === $slug
					? __( 'Unter „ME-IT Inhalte“ das Häkchen „Impressum durch den neuen Entwurf ersetzen“ setzen – die Seite wird dann angelegt.', 'meit' )
					: __( 'Seite mit genau dieser Adresse anlegen und den Text einfügen.', 'meit' )
			);
			$result['state'] = 'fehler';
		} else {
			$result['state'] = 'none';
		}
		$result['findings'] = $findings;
		return $result;
	}

	$content = (string) $page->post_content;
	$plain   = meit_rechtscheck_plain( $content );
	$edit    = get_edit_post_link( $page->ID, 'raw' );

	// 1) Veröffentlicht?
	if ( 'publish' !== $page->post_status ) {
		$status = get_post_status_object( $page->post_status );
		$add(
			$required ? 'fehler' : 'hinweis',
			'status',
			/* translators: %s: Status */
			sprintf( __( 'Die Seite ist nicht veröffentlicht (Status: %s). Besucher sehen sie nicht, der Link in der Fußzeile fehlt.', 'meit' ), $status ? $status->label : $page->post_status ),
			__( 'Im Editor auf „Veröffentlichen“ klicken, sobald der Text passt.', 'meit' )
		);
	}

	// 2) Leer?
	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $plain ) : strlen( $plain );
	if ( $length < 200 && false === strpos( $content, '<!-- wp:meit/' ) && ! preg_match( '/\[[a-z][\w-]*[\s\]]/i', $content ) ) {
		$add( 'fehler', 'empty', __( 'Die Seite ist leer oder fast leer.', 'meit' ), __( 'Text einfügen.', 'meit' ) );
	}

	// 3) Bausteine des früheren Themes oder eines Seiten-Baukastens
	$builders = array(
		'Colibri'   => '/data-colibri-|\bh-section\b|\bh-row-container\b|\bh-column__inner\b|\[colibri|wp:extendstudio\//i',
		'Kubio'     => '/wp:kubio\/|\bwp-block-kubio-/i',
		'Elementor' => '/\belementor-(?:element|section|widget)\b/i',
		'Divi'      => '/\[et_pb_/i',
		'WPBakery'  => '/\[vc_row/i',
	);
	$has_builder = false;
	foreach ( $builders as $name => $pattern ) {
		if ( preg_match( $pattern, $content ) ) {
			$has_builder = true;
			$add(
				'fehler',
				'builder',
				/* translators: %s: Name des Baukastens */
				sprintf( __( 'Der Text enthält noch Bausteine von %s. Deren Formatierung fehlt in diesem Theme: Abstände, Spalten und Schriftgrößen stimmen nicht mehr.', 'meit' ), $name ),
				__( 'Alte Fassung als PDF sichern, dann den Text neu als normale Überschriften und Absätze einfügen (Editor → „Code-Editor“ → alles ersetzen).', 'meit' )
			);
			break;
		}
	}

	// 4) Platzhalter
	if ( preg_match_all( '/\[Hier:[^\]]*\]/u', $plain, $m ) ) {
		$samples = array();
		foreach ( array_slice( array_unique( $m[0] ), 0, 4 ) as $sample ) {
			$samples[] = wp_html_excerpt( $sample, 80, '…]' );
		}
		$add(
			'fehler',
			'placeholder',
			sprintf(
				/* translators: 1: Anzahl, 2: Beispiele */
				_n( '%1$d Platzhalter steht noch im Text: %2$s', '%1$d Platzhalter stehen noch im Text: %2$s', count( $m[0] ), 'meit' ),
				count( $m[0] ),
				implode( ' · ', $samples )
			),
			__( 'Jede Klammer durch die richtige Angabe ersetzen oder den Satz streichen. Im Editor sind die Stellen gelb markiert.', 'meit' )
		);
	}

	// 5) Andere Texte in eckigen Klammern, die kein Plugin verarbeitet
	if ( preg_match_all( '/\[(?!\/)([A-Za-zÄÖÜäöü][\w-]*)(?:\s[^\[\]]*)?\]/u', $plain, $m, PREG_SET_ORDER ) ) {
		$unknown = array();
		foreach ( $m as $hit ) {
			if ( 'Hier' === $hit[1] || shortcode_exists( $hit[1] ) || shortcode_exists( strtolower( $hit[1] ) ) ) {
				continue;
			}
			$unknown[ wp_html_excerpt( $hit[0], 50, '…]' ) ] = true;
		}
		if ( $unknown ) {
			$add(
				'hinweis',
				'brackets',
				/* translators: %s: Fundstellen */
				sprintf( __( 'Text in eckigen Klammern, den kein aktives Plugin verarbeitet – er erscheint genau so auf der Seite: %s', 'meit' ), implode( ' · ', array_slice( array_keys( $unknown ), 0, 4 ) ) ),
				__( 'Platzhalter ausfüllen. Ist es der Kurzcode eines abgeschalteten Plugins: Plugin wieder einschalten oder die Zeile löschen.', 'meit' )
			);
		}
	}

	// 6) Verweise auf deutsches Recht
	$german = meit_rechtscheck_german_law( $plain );
	if ( $german ) {
		$add(
			'fehler',
			'german',
			/* translators: %s: Fundstellen */
			sprintf( __( 'Verweis auf deutsches Recht: %s. Für ein österreichisches Unternehmen gelten andere Gesetze (etwa ECG, MedienG, UrhG, DSG, TKG 2021).', 'meit' ), '„' . implode( '“, „', array_slice( $german, 0, 5 ) ) . '“' ),
			'impressum' === $slug
				? __( 'Unter „ME-IT Inhalte“ das Impressum durch den Entwurf nach österreichischem Recht ersetzen oder die Stellen von Hand anpassen.', 'meit' )
				: __( 'Die Stellen prüfen und an österreichisches Recht anpassen.', 'meit' )
		);
	} elseif ( $deep && 'publish' === $page->post_status ) {
		// Texte, die erst ein Plugin beim Anzeigen erzeugt (z. B. die Cookie-Richtlinie von Real Cookie Banner).
		$rendered = '';
		try {
			ob_start();
			$rendered = (string) do_shortcode( do_blocks( $content ) );
			ob_end_clean();
		} catch ( \Throwable $e ) {
			if ( ob_get_level() ) {
				ob_end_clean();
			}
			$rendered = '';
		}
		$german = $rendered ? meit_rechtscheck_german_law( meit_rechtscheck_plain( $rendered ) ) : array();
		if ( $german ) {
			$add(
				'hinweis',
				'german-plugin',
				/* translators: %s: Fundstellen */
				sprintf( __( 'Der Text, den ein Plugin auf dieser Seite erzeugt, verweist auf deutsches Recht: %s.', 'meit' ), '„' . implode( '“, „', array_slice( $german, 0, 5 ) ) . '“' ),
				__( 'In den Einstellungen des Plugins (z. B. Real Cookie Banner) nachsehen, ob als Land des Betreibers Österreich eingetragen ist, oder den Text durch einen eigenen ersetzen.', 'meit' )
			);
		}
	}

	// 7) Link zur eingestellten EU-Streitbeilegungs-Plattform
	if ( preg_match( '~ec\.europa\.eu/(?:consumers/)?odr~i', $content ) ) {
		$add(
			'hinweis',
			'odr',
			__( 'Link zur EU-Plattform für Online-Streitbeilegung: Die Plattform wurde am 20. Juli 2025 eingestellt, der Link führt ins Leere.', 'meit' ),
			__( 'Link und Hinweis auf die Plattform entfernen.', 'meit' )
		);
	}

	// 8) Interne Links ins Leere
	$dead = meit_rechtscheck_dead_links( $content );
	if ( $dead ) {
		$add(
			'hinweis',
			'links',
			sprintf(
				/* translators: %s: Adressen */
				_n( 'Ein interner Link führt zu keiner veröffentlichten Seite: %s', 'Interne Links führen zu keiner veröffentlichten Seite: %s', count( $dead ), 'meit' ),
				implode( ' · ', array_slice( $dead, 0, 5 ) )
			),
			__( 'Adresse im Text korrigieren (die Datenschutzerklärung liegt z. B. unter /dsgvo/) oder die fehlende Seite anlegen.', 'meit' )
		);
	}

	// 9) Zweite Hauptüberschrift (bei alten Bausteinen erledigt sich das mit dem neuen Text)
	if ( ! $has_builder && preg_match( '/<h1\b/i', $content ) ) {
		$add(
			'hinweis',
			'h1',
			__( 'Im Text steht eine weitere Hauptüberschrift (H1). Den Seitentitel zeigt das Theme schon im Seitenkopf.', 'meit' ),
			__( 'Überschrift im Text löschen oder auf „H2“ stellen.', 'meit' )
		);
	}

	// 10) Vorlage
	$template = (string) get_page_template_slug( $page->ID );
	if ( MEIT_LEGAL_TEMPLATE !== $template ) {
		if ( '' !== $template && 'default' !== $template && '' === locate_template( $template ) ) {
			/* translators: %s: Dateiname der Vorlage */
			$text = sprintf( __( 'Die eingestellte Vorlage (%s) stammt vom früheren Theme und fehlt hier. WordPress nimmt die Standardvorlage.', 'meit' ), $template );
		} else {
			$text = __( 'Die Vorlage „Rechtstext (schmale Spalte)“ ist nicht eingestellt. Ohne sie fehlen die ruhige Textspalte, das Inhaltsverzeichnis und der Druck-Knopf.', 'meit' );
		}
		$add( 'hinweis', 'template', $text, __( 'Oben auf „Vorlage einstellen“ klicken – der Text bleibt unverändert.', 'meit' ) );
	}

	// 11) Besonderheiten je Seite
	if ( 'impressum' === $slug ) {
		if ( ! has_block( 'meit/impressum', $content ) ) {
			$add(
				'hinweis',
				'impressum-block',
				__( 'Das Impressum ist fester Text. Der Entwurf des Themes zieht Firmendaten, UID, Behörde und Kammer aus dem Customizer und bleibt so überall gleich.', 'meit' ),
				__( 'Unter „ME-IT Inhalte“ das Häkchen „Impressum durch den neuen Entwurf ersetzen“ setzen. Der alte Stand bleibt als Revision erhalten.', 'meit' ),
				array( admin_url( 'themes.php?page=meit-import' ), __( 'ME-IT Inhalte', 'meit' ) )
			);
		} elseif ( '' === trim( (string) meit_opt( 'trade' ) ) ) {
			$add(
				'hinweis',
				'trade',
				__( 'Im Impressum fehlt das Gewerbe laut Gewerbeschein – das Feld im Customizer ist leer.', 'meit' ),
				__( 'Customizer → „ME-IT Firmendaten“ → „Impressum: Gewerbe laut Gewerbeschein“ ausfüllen (Wortlaut wie im GISA-Auszug).', 'meit' ),
				array( admin_url( 'customize.php?autofocus[section]=meit_company' ), __( 'Firmendaten öffnen', 'meit' ) )
			);
		}
	}
	if ( 'dsgvo' === $slug ) {
		if ( ! has_block( 'meit/datenschutz-technik', $content ) ) {
			$add(
				'hinweis',
				'technik-block',
				__( 'Der Block „Datenschutz: Technik dieser Website“ fehlt. Er beschreibt Formulare, Chat, Spam-Schutz, Karte und lokale Speicherung und passt sich an, wenn Sie Funktionen ein- oder ausschalten.', 'meit' ),
				__( 'Im Editor an passender Stelle den Block „Datenschutz: Technik dieser Website“ einfügen und einen gleichlautenden festen Abschnitt löschen.', 'meit' )
			);
		}
		if ( 'publish' === $page->post_status && (int) get_option( 'wp_page_for_privacy_policy' ) !== (int) $page->ID ) {
			$add(
				'hinweis',
				'privacy-option',
				__( 'WordPress kennt diese Seite nicht als Datenschutzerklärung (Einstellungen → Datenschutz). Formulare, Anmeldeseite und Plugins verlinken dann nichts oder eine andere Seite.', 'meit' ),
				__( 'Oben auf „Als Datenschutzseite eintragen“ klicken.', 'meit' )
			);
		}
	}

	$findings = (array) apply_filters( 'meit_rechtscheck_findings', $findings, $slug, $page );
	foreach ( $findings as $finding ) {
		if ( 'fehler' === $finding['level'] ) {
			$result['state'] = 'fehler';
			break;
		}
		$result['state'] = 'hinweis';
	}
	$result['findings'] = $findings;
	$result['edit']     = $edit;
	return $result;
}

/**
 * Alle Rechtsseiten prüfen.
 *
 * @param bool $deep Auch ausgegebene Texte prüfen.
 * @return array Slug => Ergebnis.
 */
function meit_rechtscheck_run( $deep = false ) {
	$results = array();
	foreach ( meit_rechtscheck_pages() as $slug => $def ) {
		$results[ $slug ] = meit_rechtscheck_page( $slug, (array) $def, $deep );
	}
	return $results;
}

/**
 * Fehler und Hinweise zählen.
 *
 * @param array $results Ergebnis von meit_rechtscheck_run().
 * @return array{fehler:int,hinweis:int,pages:int}
 */
function meit_rechtscheck_counts( $results ) {
	$counts = array(
		'fehler'  => 0,
		'hinweis' => 0,
		'pages'   => 0,
	);
	foreach ( $results as $result ) {
		$has = false;
		foreach ( $result['findings'] as $finding ) {
			if ( isset( $counts[ $finding['level'] ] ) ) {
				++$counts[ $finding['level'] ];
			}
			$has = $has || 'fehler' === $finding['level'];
		}
		if ( $has ) {
			++$counts['pages'];
		}
	}
	return $counts;
}

/**
 * Welche Sofort-Korrekturen möglich sind.
 *
 * @param array $results Ergebnis.
 * @return array{template:int[],privacy:int}
 */
function meit_rechtscheck_fixable( $results ) {
	$fix = array(
		'template' => array(),
		'privacy'  => 0,
	);
	foreach ( $results as $result ) {
		foreach ( $result['findings'] as $finding ) {
			if ( 'template' === $finding['key'] && $result['page'] ) {
				$fix['template'][] = (int) $result['page']->ID;
			}
			if ( 'privacy-option' === $finding['key'] && $result['page'] ) {
				$fix['privacy'] = (int) $result['page']->ID;
			}
		}
	}
	return $fix;
}

/* ---------- Admin-Seite ---------- */

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'ME-IT Rechtstexte prüfen', 'meit' ), __( 'ME-IT Rechtstexte', 'meit' ), 'edit_theme_options', 'meit-rechtscheck', 'meit_render_rechtscheck_page' );
	},
	11
);

/**
 * Sofort-Korrekturen ausführen (Vorlage einstellen, Datenschutzseite eintragen).
 */
function meit_rechtscheck_handle_fix() {
	if ( empty( $_POST['meit_rechtscheck_fix'] ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	check_admin_referer( 'meit_rechtscheck_fix' );
	$what    = sanitize_key( wp_unslash( $_POST['meit_rechtscheck_fix'] ) );
	$fixable = meit_rechtscheck_fixable( meit_rechtscheck_run() );
	$done    = 0;
	if ( 'template' === $what ) {
		foreach ( $fixable['template'] as $id ) {
			if ( current_user_can( 'edit_page', $id ) ) {
				update_post_meta( $id, '_wp_page_template', MEIT_LEGAL_TEMPLATE );
				++$done;
			}
		}
	} elseif ( 'privacy' === $what && $fixable['privacy'] && current_user_can( 'manage_privacy_options' ) ) {
		update_option( 'wp_page_for_privacy_policy', $fixable['privacy'] );
		$done = 1;
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'meit-rechtscheck',
				'meit_fixed' => $what,
				'meit_count' => $done,
			),
			admin_url( 'themes.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'meit_rechtscheck_handle_fix' );

/**
 * Admin-Seite ausgeben.
 */
function meit_render_rechtscheck_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$results = meit_rechtscheck_run( true );
	$counts  = meit_rechtscheck_counts( $results );
	$fixable = meit_rechtscheck_fixable( $results );
	$fixed   = isset( $_GET['meit_fixed'] ) ? sanitize_key( wp_unslash( $_GET['meit_fixed'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$count   = isset( $_GET['meit_count'] ) ? absint( $_GET['meit_count'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$labels  = array(
		'fehler'  => array( '#d63638', __( 'Fehler', 'meit' ) ),
		'hinweis' => array( '#996800', __( 'Hinweis', 'meit' ) ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Rechtstexte prüfen', 'meit' ); ?></h1>
		<p style="max-width:760px"><?php esc_html_e( 'Diese Seite zeigt, ob Impressum, Datenschutzerklärung, Cookie-Richtlinie und AGB nach dem Wechsel auf dieses Theme technisch in Ordnung sind: Bausteine des früheren Themes, Platzhalter, Verweise auf deutsches Recht, Links ins Leere, fehlende Vorlage.', 'meit' ); ?></p>
		<p style="max-width:760px"><strong><?php esc_html_e( 'Wichtig:', 'meit' ); ?></strong> <?php esc_html_e( 'Geprüft wird nur der Aufbau, nicht der Inhalt. Ob ein Text rechtlich stimmt und zu Ihrem Betrieb passt, kann nur eine fachkundige Prüfung klären (Rechtsanwalt, WKO).', 'meit' ); ?></p>

		<?php if ( 'template' === $fixed ) : ?>
			<div class="notice notice-success"><p>
				<?php
				/* translators: %d: Anzahl Seiten */
				echo esc_html( sprintf( _n( 'Vorlage „Rechtstext“ bei %d Seite eingestellt. Der Text wurde nicht verändert.', 'Vorlage „Rechtstext“ bei %d Seiten eingestellt. Die Texte wurden nicht verändert.', $count, 'meit' ), $count ) );
				?>
			</p></div>
		<?php elseif ( 'privacy' === $fixed && $count ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Die Datenschutzerklärung ist jetzt in WordPress als Datenschutzseite eingetragen.', 'meit' ); ?></p></div>
		<?php endif; ?>

		<p style="margin:1.2em 0;font-size:14px">
			<?php if ( ! $counts['fehler'] && ! $counts['hinweis'] ) : ?>
				<strong style="color:#008a20">✓ <?php esc_html_e( 'Alles in Ordnung – nichts gefunden.', 'meit' ); ?></strong>
			<?php else : ?>
				<strong style="color:<?php echo $counts['fehler'] ? '#d63638' : '#996800'; ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: Anzahl Fehler, 2: Anzahl Hinweise */
							__( 'Gefunden: %1$s, %2$s.', 'meit' ),
							/* translators: %d: Anzahl */
							sprintf( _n( '%d Fehler', '%d Fehler', $counts['fehler'], 'meit' ), $counts['fehler'] ),
							/* translators: %d: Anzahl */
							sprintf( _n( '%d Hinweis', '%d Hinweise', $counts['hinweis'], 'meit' ), $counts['hinweis'] )
						)
					);
					?>
				</strong>
				<?php esc_html_e( 'Fehler sollten vor dem Livegang behoben sein, Hinweise sind Empfehlungen.', 'meit' ); ?>
			<?php endif; ?>
		</p>

		<?php if ( $fixable['template'] || ( $fixable['privacy'] && current_user_can( 'manage_privacy_options' ) ) ) : ?>
			<form method="post" style="margin:0 0 1.2em;display:flex;flex-wrap:wrap;gap:.6em;align-items:center">
				<?php wp_nonce_field( 'meit_rechtscheck_fix' ); ?>
				<strong><?php esc_html_e( 'Sofort beheben:', 'meit' ); ?></strong>
				<?php if ( $fixable['template'] ) : ?>
					<button type="submit" class="button button-primary" name="meit_rechtscheck_fix" value="template">
						<?php
						/* translators: %d: Anzahl Seiten */
						echo esc_html( sprintf( _n( 'Vorlage bei %d Seite einstellen', 'Vorlage bei %d Seiten einstellen', count( $fixable['template'] ), 'meit' ), count( $fixable['template'] ) ) );
						?>
					</button>
				<?php endif; ?>
				<?php if ( $fixable['privacy'] && current_user_can( 'manage_privacy_options' ) ) : ?>
					<button type="submit" class="button" name="meit_rechtscheck_fix" value="privacy"><?php esc_html_e( 'Als Datenschutzseite eintragen', 'meit' ); ?></button>
				<?php endif; ?>
				<span class="description"><?php esc_html_e( 'Beides ändert keinen Text.', 'meit' ); ?></span>
			</form>
		<?php endif; ?>

		<table class="widefat striped" style="max-width:1100px">
			<thead><tr>
				<th style="width:15rem"><?php esc_html_e( 'Seite', 'meit' ); ?></th>
				<th style="width:9rem"><?php esc_html_e( 'Zustand', 'meit' ); ?></th>
				<th><?php esc_html_e( 'Was auffällt und wie es behoben wird', 'meit' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $results as $result ) : ?>
				<?php
				$page   = $result['page'];
				$errors = count( wp_list_filter( $result['findings'], array( 'level' => 'fehler' ) ) );
				$hints  = count( $result['findings'] ) - $errors;
				?>
				<tr>
					<td>
						<strong><?php echo esc_html( $result['title'] ); ?></strong><br>
						<code>/<?php echo esc_html( $result['slug'] ); ?>/</code>
						<?php if ( $page ) : ?>
							<br>
							<?php if ( ! empty( $result['edit'] ) ) : ?>
								<a href="<?php echo esc_url( $result['edit'] ); ?>"><?php esc_html_e( 'Bearbeiten', 'meit' ); ?></a> ·
							<?php endif; ?>
							<a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ansehen', 'meit' ); ?></a>
							<br><span class="description">
								<?php
								/* translators: %s: Datum */
								echo esc_html( sprintf( __( 'Zuletzt geändert: %s', 'meit' ), get_the_modified_date( 'j. F Y', $page ) ) );
								?>
							</span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( 'none' === $result['state'] ) : ?>
							<em><?php esc_html_e( 'nicht vorhanden', 'meit' ); ?></em>
						<?php elseif ( 'ok' === $result['state'] ) : ?>
							<span style="color:#008a20;font-weight:600">✓ <?php esc_html_e( 'in Ordnung', 'meit' ); ?></span>
						<?php else : ?>
							<?php if ( $errors ) : ?>
								<span style="color:#d63638;font-weight:600">●
									<?php
									/* translators: %d: Anzahl */
									echo esc_html( sprintf( _n( '%d Fehler', '%d Fehler', $errors, 'meit' ), $errors ) );
									?>
								</span><br>
							<?php endif; ?>
							<?php if ( $hints ) : ?>
								<span style="color:#996800;font-weight:600">●
									<?php
									/* translators: %d: Anzahl */
									echo esc_html( sprintf( _n( '%d Hinweis', '%d Hinweise', $hints, 'meit' ), $hints ) );
									?>
								</span>
							<?php endif; ?>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( 'none' === $result['state'] ) : ?>
							<span class="description"><?php esc_html_e( 'Keine Pflichtseite. Solange sie fehlt, zeigt die Fußzeile keinen Link darauf.', 'meit' ); ?></span>
						<?php elseif ( ! $result['findings'] ) : ?>
							<span class="description"><?php esc_html_e( 'Nichts gefunden.', 'meit' ); ?></span>
						<?php else : ?>
							<ul style="margin:0">
								<?php foreach ( $result['findings'] as $finding ) : ?>
									<?php $label = isset( $labels[ $finding['level'] ] ) ? $labels[ $finding['level'] ] : $labels['hinweis']; ?>
									<li style="margin:0 0 .9em">
										<strong style="color:<?php echo esc_attr( $label[0] ); ?>"><?php echo esc_html( $label[1] ); ?>:</strong>
										<?php echo esc_html( $finding['text'] ); ?>
										<?php if ( $finding['fix'] ) : ?>
											<br><span class="description">→ <?php echo esc_html( $finding['fix'] ); ?></span>
										<?php endif; ?>
										<?php if ( ! empty( $finding['link'][0] ) ) : ?>
											<a href="<?php echo esc_url( $finding['link'][0] ); ?>"><?php echo esc_html( $finding['link'][1] ); ?></a>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<details style="max-width:760px;margin-top:1.5em">
			<summary style="cursor:pointer;font-weight:600"><?php esc_html_e( 'Was genau geprüft wird', 'meit' ); ?></summary>
			<ul style="list-style:disc;margin:.8em 0 0 1.5em">
				<li><?php esc_html_e( 'Seite vorhanden und veröffentlicht (Impressum und Datenschutzerklärung sind Pflicht).', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Bausteine des früheren Themes (Colibri) oder anderer Seiten-Baukästen im Text.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Platzhalter „[Hier: …]“ und andere Texte in eckigen Klammern ohne zuständiges Plugin.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Verweise auf deutsche Gesetze (DDG, TMG, BDSG, TDDDG, Medienstaatsvertrag, „deutsches Urheberrecht“) – auch in Texten, die ein Plugin erzeugt.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Link zur eingestellten EU-Plattform für Online-Streitbeilegung.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Interne Links und ausgeschriebene eigene Adressen, die zu keiner veröffentlichten Seite führen.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Vorlage „Rechtstext (schmale Spalte)“, zweite Hauptüberschrift im Text.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Impressum: Block mit den Firmendaten und Gewerbe laut Gewerbeschein. Datenschutzerklärung: Block „Technik dieser Website“ und Eintrag als Datenschutzseite in WordPress.', 'meit' ); ?></li>
			</ul>
		</details>
	</div>
	<?php
}

/* ---------- Hinweis im Dashboard ---------- */

/**
 * Kennung der aktuellen Fehler – ändert sich etwas, erscheint ein ausgeblendeter Hinweis wieder.
 *
 * @param array $results Ergebnis.
 * @return string
 */
function meit_rechtscheck_signature( $results ) {
	$keys = array();
	foreach ( $results as $slug => $result ) {
		foreach ( $result['findings'] as $finding ) {
			if ( 'fehler' === $finding['level'] ) {
				$keys[] = $slug . ':' . $finding['key'];
			}
		}
	}
	return $keys ? md5( implode( '|', $keys ) ) : '';
}

/**
 * Hinweis ausblenden („Später“).
 */
function meit_rechtscheck_handle_hide() {
	if ( empty( $_GET['meit_rechtscheck_hide'] ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	check_admin_referer( 'meit_rechtscheck_hide' );
	update_user_meta( get_current_user_id(), 'meit_rechtscheck_hidden', sanitize_key( wp_unslash( $_GET['meit_rechtscheck_hide'] ) ) );
	wp_safe_redirect( remove_query_arg( array( 'meit_rechtscheck_hide', '_wpnonce' ) ) );
	exit;
}
add_action( 'admin_init', 'meit_rechtscheck_handle_hide' );

/**
 * Hinweis im Dashboard, unter „Themes“ und bei „ME-IT Inhalte“, solange Fehler offen sind.
 */
function meit_rechtscheck_notice() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'appearance_page_meit-import' ), true ) ) {
		return;
	}
	$results   = meit_rechtscheck_run();
	$signature = meit_rechtscheck_signature( $results );
	if ( '' === $signature || get_user_meta( get_current_user_id(), 'meit_rechtscheck_hidden', true ) === $signature ) {
		return;
	}
	$names = array();
	foreach ( $results as $result ) {
		if ( 'fehler' === $result['state'] ) {
			$names[] = $result['title'];
		}
	}
	$hide = wp_nonce_url( add_query_arg( 'meit_rechtscheck_hide', $signature ), 'meit_rechtscheck_hide' );
	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'ME-IT Rechtstexte:', 'meit' ) . '</strong> '
		. esc_html(
			sprintf(
				/* translators: %s: Seitentitel */
				_n( 'Bei dieser Seite ist noch etwas offen: %s.', 'Bei diesen Seiten ist noch etwas offen: %s.', count( $names ), 'meit' ),
				implode( ', ', $names )
			)
		)
		. '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'themes.php?page=meit-rechtscheck' ) ) . '">' . esc_html__( 'Rechtstexte prüfen', 'meit' ) . '</a> '
		. '<a class="button-link" style="margin-left:.8em" href="' . esc_url( $hide ) . '">' . esc_html__( 'Später – ausblenden, bis sich etwas ändert', 'meit' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'meit_rechtscheck_notice' );

/* ---------- Website-Zustand (Werkzeuge → Website-Zustand) ---------- */

add_filter(
	'site_status_tests',
	function ( $tests ) {
		$tests['direct']['meit_rechtstexte'] = array(
			'label' => __( 'Rechtstexte', 'meit' ),
			'test'  => 'meit_rechtscheck_site_health',
		);
		return $tests;
	}
);

/**
 * Ergebnis für „Website-Zustand“.
 *
 * @return array
 */
function meit_rechtscheck_site_health() {
	$results = meit_rechtscheck_run();
	$counts  = meit_rechtscheck_counts( $results );
	$open    = array();
	foreach ( $results as $result ) {
		if ( 'fehler' === $result['state'] ) {
			$open[] = $result['title'];
		}
	}
	$status = $counts['fehler'] ? 'critical' : ( $counts['hinweis'] ? 'recommended' : 'good' );
	if ( 'good' === $status ) {
		$label = __( 'Die Rechtstexte sind technisch in Ordnung', 'meit' );
		$text  = __( 'Impressum, Datenschutzerklärung, Cookie-Richtlinie und AGB enthalten keine Platzhalter, keine Bausteine des früheren Themes und keine Links ins Leere.', 'meit' );
	} elseif ( 'critical' === $status ) {
		$label = __( 'Bei den Rechtstexten ist noch etwas offen', 'meit' );
		/* translators: %s: Seitentitel */
		$text = sprintf( __( 'Betroffen: %s. Die Prüfseite zeigt, was fehlt und wie es behoben wird.', 'meit' ), implode( ', ', $open ) );
	} else {
		$label = __( 'Zu den Rechtstexten gibt es Empfehlungen', 'meit' );
		$text  = __( 'Es gibt keine Fehler, aber Hinweise – etwa zur Vorlage oder zu den Blöcken, die Firmendaten und Website-Technik aktuell halten.', 'meit' );
	}
	return array(
		'label'       => $label,
		'status'      => $status,
		'badge'       => array(
			'label' => __( 'ME-IT Theme', 'meit' ),
			'color' => 'blue',
		),
		'description' => '<p>' . esc_html( $text ) . '</p><p>' . esc_html__( 'Geprüft wird nur der Aufbau, nicht der rechtliche Inhalt.', 'meit' ) . '</p>',
		'actions'     => '<p><a href="' . esc_url( admin_url( 'themes.php?page=meit-rechtscheck' ) ) . '">' . esc_html__( 'Rechtstexte prüfen', 'meit' ) . '</a></p>',
		'test'        => 'meit_rechtstexte',
	);
}

/* ---------- WP-CLI: wp meit rechtscheck ---------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'meit rechtscheck',
		function () {
			$results = meit_rechtscheck_run( true );
			foreach ( $results as $result ) {
				WP_CLI::line( sprintf( '%s (/%s/): %s', $result['title'], $result['slug'], $result['state'] ) );
				foreach ( $result['findings'] as $finding ) {
					WP_CLI::line( sprintf( '  [%s] %s', $finding['level'], $finding['text'] ) );
				}
			}
			$counts = meit_rechtscheck_counts( $results );
			if ( $counts['fehler'] ) {
				WP_CLI::warning( sprintf( '%d Fehler, %d Hinweise.', $counts['fehler'], $counts['hinweis'] ) );
			} else {
				WP_CLI::success( sprintf( 'Keine Fehler, %d Hinweise.', $counts['hinweis'] ) );
			}
		}
	);
}
