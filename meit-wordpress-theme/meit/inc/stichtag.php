<?php
/**
 * Stichtag-Automatik: Texte, die sich an einem Datum von selbst umstellen.
 *
 * Wozu: Ein Satz wie „Registrierung bis 4. Jänner 2027“ ist am Tag danach veraltet. Damit niemand daran
 * denken muss, stehen beide Fassungen im Text – die Website zeigt je nach Datum die richtige.
 *
 * Zwei Wege:
 * 1. Im Fließtext (auch in Tabellen und FAQ-Antworten), innerhalb eines Absatzes:
 *      [meit_bis tag="12.1.2027"]Updates gibt es bis 12. Jänner 2027.[/meit_bis]
 *      [meit_ab tag="13.1.2027"]Der Support ist am 12. Jänner 2027 ausgelaufen.[/meit_ab]
 *    „bis“ gilt einschließlich des genannten Tages, „ab“ vom genannten Tag an. Datum als TT.MM.JJJJ
 *    oder JJJJ-MM-TT, gerechnet wird in österreichischer Zeit.
 * 2. Für ganze Blöcke: im Editor rechts unter „ME-IT: Animation & Sichtbarkeit“ die Felder
 *    „Anzeigen ab“ und „Anzeigen bis“.
 *
 * Was gerade nicht gilt, wird gar nicht ausgegeben (nicht bloß versteckt) und fehlt auch in FAQ-Schema,
 * Beschreibung, llms.txt, Suche und im Wissen des KI-Chats. Am Tag eines Wechsels leert das Theme seine
 * Zwischenspeicher und nimmt die betroffenen Seiten aus gängigen Cache-Plugins.
 *
 * Vorschau für Redakteure: „?stichtag=13.1.2027“ an die Adresse hängen (nur angemeldet; die Admin-Leiste
 * bietet die Termine der Seite an). Titel, Auszug und SEO-Felder bitte ohne Zeitform schreiben – dort
 * wirken die Kurzbefehle nur im Auszug.
 *
 * Filter: `meit_stichtag_timezone` (Standard „Europe/Vienna“), `meit_stichtag_post_types`,
 * `meit_stichtag_real_today` (zum Testen ein anderes „Heute“ vorgeben).
 * Aktion: `meit_stichtag_switch` ( Seiten-IDs, Datum ) nach einem Wechsel.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Datum lesen: „12.1.2027“, „12. 01. 2027“ oder „2027-01-12“ (auch mitten in einem Text).
 *
 * @param mixed $raw Eingabe.
 * @return string JJJJ-MM-TT oder '' (nicht lesbar).
 */
function meit_stichtag_parse( $raw ) {
	$raw = is_scalar( $raw ) ? (string) $raw : '';
	if ( preg_match( '/(\d{4})-(\d{1,2})-(\d{1,2})/', $raw, $m ) ) {
		$y  = (int) $m[1];
		$mo = (int) $m[2];
		$d  = (int) $m[3];
	} elseif ( preg_match( '/(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})/', $raw, $m ) ) {
		$d  = (int) $m[1];
		$mo = (int) $m[2];
		$y  = (int) $m[3];
	} else {
		return '';
	}
	return checkdate( $mo, $d, $y ) ? sprintf( '%04d-%02d-%02d', $y, $mo, $d ) : '';
}

/**
 * Heutiges Datum in österreichischer Zeit – unabhängig davon, welche Zeitzone in WordPress eingestellt ist.
 *
 * @return string JJJJ-MM-TT.
 */
function meit_stichtag_real_today() {
	try {
		$tz = new DateTimeZone( (string) apply_filters( 'meit_stichtag_timezone', 'Europe/Vienna' ) );
	} catch ( Exception $e ) {
		$tz = wp_timezone();
	}
	$today = wp_date( 'Y-m-d', null, $tz );
	// Für Tests: ein anderes „Heute“ vorgeben (JJJJ-MM-TT). Gilt dann für die ganze Website samt Zwischenspeichern.
	$test = meit_stichtag_parse( apply_filters( 'meit_stichtag_real_today', $today ) );
	return '' !== $test ? $test : $today;
}

/**
 * Vorschau-Datum eines angemeldeten Redakteurs („?stichtag=…“), sonst ''.
 * Gilt nur für die Anzeige der Seite – nie für REST, AJAX oder die Verwaltung.
 *
 * @return string JJJJ-MM-TT oder ''.
 */
function meit_stichtag_preview() {
	static $sim = null;
	if ( null !== $sim ) {
		return $sim;
	}
	if ( ! did_action( 'init' ) ) {
		return ''; // Benutzer noch nicht bekannt: später noch einmal prüfen.
	}
	$sim = '';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reine Ansicht, ändert nichts.
	if ( isset( $_GET['stichtag'] ) && ! is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		$sim = meit_stichtag_parse( sanitize_text_field( wp_unslash( $_GET['stichtag'] ) ) );
	}
	// phpcs:enable
	return $sim;
}

/**
 * Datum, nach dem sich die Anzeige richtet (heute oder das Vorschau-Datum).
 *
 * @return string JJJJ-MM-TT.
 */
function meit_stichtag_today() {
	// Solange WordPress einen Auszug berechnet, gilt das echte Datum (siehe unten bei „Auszug“).
	if ( ! empty( $GLOBALS['meit_stichtag_real'] ) ) {
		return meit_stichtag_real_today();
	}
	$sim = meit_stichtag_preview();
	return '' !== $sim ? $sim : meit_stichtag_real_today();
}

/**
 * Gilt etwas mit „ab“/„bis“ am gegebenen Tag?
 * Unlesbares „ab“ → nicht anzeigen, unlesbares „bis“ → anzeigen: Bei einem Tippfehler bleibt die
 * bisherige Fassung stehen und nie beide zugleich.
 *
 * @param mixed  $ab    Erster Tag (leer = ohne Anfang).
 * @param mixed  $bis   Letzter Tag (leer = ohne Ende).
 * @param string $today JJJJ-MM-TT; leer = Anzeige-Datum.
 * @return bool
 */
function meit_stichtag_visible( $ab, $bis, $today = '' ) {
	$today = $today ? $today : meit_stichtag_today();
	$ab    = is_scalar( $ab ) ? trim( (string) $ab ) : '';
	$bis   = is_scalar( $bis ) ? trim( (string) $bis ) : '';
	if ( '' !== $ab ) {
		$from = meit_stichtag_parse( $ab );
		if ( '' === $from || $today < $from ) {
			return false;
		}
	}
	if ( '' !== $bis ) {
		$to = meit_stichtag_parse( $bis );
		if ( '' !== $to && $today > $to ) {
			return false;
		}
	}
	return true;
}

/**
 * Kurzbefehle [meit_ab] und [meit_bis] in einem Text auflösen (alle anderen bleiben unberührt).
 *
 * @param string $text  Text oder HTML.
 * @param string $today JJJJ-MM-TT; leer = Anzeige-Datum.
 * @return string
 */
function meit_stichtag_inline( $text, $today = '' ) {
	$text = (string) $text;
	if ( false === strpos( $text, '[meit_' ) && false === strpos( $text, '[/meit_' ) ) {
		return $text;
	}
	$today = $today ? $today : meit_stichtag_today();
	static $regex = null;
	if ( null === $regex ) {
		$regex = '/' . get_shortcode_regex( array( 'meit_ab', 'meit_bis' ) ) . '/';
	}
	$out = preg_replace_callback(
		$regex,
		function ( $m ) use ( $today ) {
			// [[meit_ab …]] ist die WordPress-Schreibweise für „wörtlich anzeigen“.
			if ( '[' === $m[1] && ']' === $m[6] ) {
				return substr( $m[0], 1, -1 );
			}
			$show = 'meit_ab' === $m[2] ? meit_stichtag_visible( '' !== trim( $m[3] ) ? $m[3] : '?', '', $today ) : meit_stichtag_visible( '', $m[3], $today );
			return $m[1] . ( $show && isset( $m[5] ) ? meit_stichtag_inline( $m[5], $today ) : '' ) . $m[6];
		},
		$text
	);
	if ( null === $out ) {
		return $text;
	}
	// Ein Ende ohne Anfang (Kurzbefehl über zwei Absätze gezogen) nicht als Text stehen lassen.
	return false !== strpos( $out, '[/meit_' ) ? (string) preg_replace( '#\[/meit_(?:ab|bis)\]#', '', $out ) : $out;
}

/*
 * Die Kurzbefehle auch bei WordPress anmelden: für Inhalte ohne Blöcke, Widgets und damit die
 * Typografie-Filter von WordPress die eckigen Klammern in Ruhe lassen.
 */
add_shortcode(
	'meit_ab',
	function ( $atts, $content = '' ) {
		$tag = is_array( $atts ) ? implode( ' ', $atts ) : (string) $atts;
		return meit_stichtag_visible( '' !== trim( $tag ) ? $tag : '?', '' ) ? do_shortcode( (string) $content ) : '';
	}
);
add_shortcode(
	'meit_bis',
	function ( $atts, $content = '' ) {
		$tag = is_array( $atts ) ? implode( ' ', $atts ) : (string) $atts;
		return meit_stichtag_visible( '', $tag ) ? do_shortcode( (string) $content ) : '';
	}
);

/**
 * Läuft gerade die Block-Vorschau des Editors (dynamische Blöcke lässt er vom Server zeichnen)?
 * Dort bleibt jeder Block sichtbar, sonst stünde im Editor ein leerer Kasten.
 *
 * @return bool
 */
function meit_stichtag_in_editor() {
	if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
		return false;
	}
	$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
	return false !== strpos( $route, '/block-renderer/' );
}

/**
 * Hat der Block eine Zeit-Einstellung, die gerade nicht gilt?
 *
 * @param array  $block Block (aus parse_blocks).
 * @param string $today JJJJ-MM-TT; leer = Anzeige-Datum.
 * @return bool
 */
function meit_stichtag_block_hidden( $block, $today = '' ) {
	$a = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( empty( $a['meitAb'] ) && empty( $a['meitBis'] ) ) {
		return false;
	}
	if ( '' === $today && meit_stichtag_in_editor() ) {
		return false;
	}
	return ! meit_stichtag_visible( isset( $a['meitAb'] ) ? $a['meitAb'] : '', isset( $a['meitBis'] ) ? $a['meitBis'] : '', $today );
}

/*
 * Blöcke außerhalb ihres Zeitraums gar nicht erst berechnen …
 */
add_filter(
	'pre_render_block',
	function ( $pre, $block, $parent = null ) {
		if ( null !== $pre || ! meit_stichtag_block_hidden( $block ) ) {
			return $pre;
		}
		// Der Bearbeiten-Stift auf der Website zählt die Blöcke wie der Editor – der verborgene zählt mit.
		if ( function_exists( 'meit_edit_count_skip' ) ) {
			meit_edit_count_skip( $parent );
		}
		return '';
	},
	10,
	3
);

/*
 * … und auf jeden Fall nicht ausgeben. Kurzbefehle im Text des Blocks werden hier aufgelöst,
 * also bevor WordPress Anführungszeichen und Gedankenstriche setzt.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( meit_stichtag_block_hidden( $block ) ) {
			return '';
		}
		return is_string( $html ) && false !== strpos( $html, '[meit_' ) ? meit_stichtag_inline( $html ) : $html;
	},
	5,
	2
);

/**
 * Blöcke außerhalb ihres Zeitraums aus einer Block-Liste nehmen (auch verschachtelte).
 *
 * @param array  $blocks Blöcke aus parse_blocks().
 * @param string $today  JJJJ-MM-TT.
 * @return array
 */
function meit_stichtag_filter_blocks( array $blocks, $today ) {
	$out = array();
	foreach ( $blocks as $block ) {
		if ( meit_stichtag_block_hidden( $block, $today ) ) {
			continue;
		}
		if ( ! empty( $block['innerBlocks'] ) && isset( $block['innerContent'] ) && is_array( $block['innerContent'] ) ) {
			$inner   = array();
			$content = array();
			$i       = 0;
			foreach ( $block['innerContent'] as $chunk ) {
				if ( is_string( $chunk ) ) {
					$content[] = $chunk;
					continue;
				}
				$child = isset( $block['innerBlocks'][ $i ] ) ? $block['innerBlocks'][ $i ] : null;
				++$i;
				if ( ! is_array( $child ) ) {
					continue;
				}
				$kept = meit_stichtag_filter_blocks( array( $child ), $today );
				if ( $kept ) {
					$inner[]   = $kept[0];
					$content[] = null;
				}
			}
			$block['innerBlocks']  = $inner;
			$block['innerContent'] = $content;
		}
		$out[] = $block;
	}
	return $out;
}

/**
 * Gespeicherten Inhalt so aufbereiten, wie er am Stichtag gilt – für alles, was Text direkt aus der
 * Datenbank ableitet (Beschreibung, FAQ-Schema, llms.txt, Suche, KI-Chat, Lesezeit).
 * Rechnet mit dem echten Datum, damit eine Vorschau nie in einen Zwischenspeicher gerät.
 *
 * @param string $content Beitragsinhalt (Block-Markup).
 * @param bool   $preview true: Vorschau-Datum eines Redakteurs berücksichtigen (nur für die Seite selbst).
 * @return string
 */
function meit_stichtag_content( $content, $preview = false ) {
	$content = (string) $content;
	$blocks  = false !== strpos( $content, '"meitAb"' ) || false !== strpos( $content, '"meitBis"' );
	$codes   = false !== strpos( $content, '[meit_' );
	if ( ! $blocks && ! $codes ) {
		return $content;
	}
	$today = $preview ? meit_stichtag_today() : meit_stichtag_real_today();
	if ( $blocks ) {
		$content = serialize_blocks( meit_stichtag_filter_blocks( parse_blocks( $content ), $today ) );
	}
	return $codes ? meit_stichtag_inline( $content, $today ) : $content;
}

/*
 * Auszug: Kurzbefehle in einem eigenen Auszug auflösen (immer mit dem echten Datum, weil Auszüge in
 * Suche, llms.txt und KI-Chat zwischengespeichert werden). Erzeugt WordPress den Auszug selbst aus dem
 * Inhalt, würde es beide Fassungen samt Text streichen – deshalb bleiben die zwei Kurzbefehle dafür stehen
 * und werden gleich danach beim Aufbereiten des Inhalts aufgelöst; solange das läuft, rechnet auch
 * meit_stichtag_today() mit dem echten Datum.
 */
function meit_stichtag_keep_tags( $tags ) {
	return array_values( array_diff( (array) $tags, array( 'meit_ab', 'meit_bis' ) ) );
}
add_filter(
	'get_the_excerpt',
	function ( $excerpt ) {
		add_filter( 'strip_shortcodes_tagnames', 'meit_stichtag_keep_tags' );
		$GLOBALS['meit_stichtag_real'] = ( isset( $GLOBALS['meit_stichtag_real'] ) ? (int) $GLOBALS['meit_stichtag_real'] : 0 ) + 1;
		return is_string( $excerpt ) ? meit_stichtag_inline( $excerpt, meit_stichtag_real_today() ) : $excerpt;
	},
	9
);
add_filter(
	'get_the_excerpt',
	function ( $excerpt ) {
		remove_filter( 'strip_shortcodes_tagnames', 'meit_stichtag_keep_tags' );
		$GLOBALS['meit_stichtag_real'] = max( 0, ( isset( $GLOBALS['meit_stichtag_real'] ) ? (int) $GLOBALS['meit_stichtag_real'] : 0 ) - 1 );
		return is_string( $excerpt ) ? meit_stichtag_inline( $excerpt, meit_stichtag_real_today() ) : $excerpt;
	},
	11
);

/* ---------- Wechseltage: finden, vormerken, Zwischenspeicher leeren ---------- */

/**
 * Tage, an denen sich die Anzeige eines Inhalts ändert.
 * „ab 13.1.“ wechselt am 13.1., „bis 12.1.“ am Tag danach.
 *
 * @param string $content Beitragsinhalt.
 * @return array Liste JJJJ-MM-TT (aufsteigend, ohne Doppelte).
 */
function meit_stichtag_days( $content ) {
	$content = (string) $content;
	$days    = array();
	$add     = function ( $kind, $raw ) use ( &$days ) {
		$date = meit_stichtag_parse( $raw );
		if ( '' === $date ) {
			return;
		}
		$days[] = 'ab' === $kind ? $date : gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + DAY_IN_SECONDS );
	};
	if ( false !== strpos( $content, '[meit_' ) && preg_match_all( '/\[meit_(ab|bis)\b([^\]]*)\]/', $content, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $hit ) {
			$add( $hit[1], $hit[2] );
		}
	}
	if ( false !== strpos( $content, '"meit' ) && preg_match_all( '/"meit(Ab|Bis)":"([^"]*)"/', $content, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $hit ) {
			$add( strtolower( $hit[1] ), $hit[2] );
		}
	}
	$days = array_values( array_unique( $days ) );
	sort( $days );
	return $days;
}

/**
 * Alle veröffentlichten Inhalte mit Stichtag suchen.
 *
 * @return array Seiten-ID => Liste der Wechseltage.
 */
function meit_stichtag_scan() {
	global $wpdb;
	$types = array( 'page', 'post' );
	if ( defined( 'MEIT_LEX_TYPE' ) ) {
		$types[] = MEIT_LEX_TYPE;
	}
	$types = array_values( array_filter( array_map( 'sanitize_key', (array) apply_filters( 'meit_stichtag_post_types', $types ) ) ) );
	if ( ! $types ) {
		return array();
	}
	$where = array();
	$args  = $types;
	foreach ( array( '[meit_ab', '[meit_bis', '"meitAb"', '"meitBis"' ) as $needle ) {
		$like    = '%' . $wpdb->esc_like( $needle ) . '%';
		$where[] = 'post_content LIKE %s OR post_excerpt LIKE %s';
		$args[]  = $like;
		$args[]  = $like;
	}
	$in = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) AND (" . implode( ' OR ', $where ) . ') ORDER BY ID LIMIT 500',
			$args
		)
	);
	// phpcs:enable
	$found = array();
	foreach ( (array) $rows as $row ) {
		$days = meit_stichtag_days( $row->post_content . ' ' . $row->post_excerpt );
		if ( $days ) {
			$found[ (int) $row->ID ] = $days;
		}
	}
	return $found;
}

/**
 * Merkzettel: nächster Wechseltag und die Seiten mit Stichtag.
 *
 * @param bool $refresh true: neu suchen.
 * @return array{v:string,next:string,pages:array}
 */
function meit_stichtag_plan( $refresh = false ) {
	$plan = get_option( 'meit_stichtag_plan' );
	if ( ! $refresh && is_array( $plan ) && isset( $plan['v'], $plan['next'], $plan['pages'] ) && MEIT_VERSION === $plan['v'] && empty( $plan['alt'] ) ) {
		return $plan;
	}
	$today = meit_stichtag_real_today();
	$pages = meit_stichtag_scan();
	$next  = '';
	foreach ( $pages as $days ) {
		foreach ( $days as $day ) {
			if ( $day > $today && ( '' === $next || $day < $next ) ) {
				$next = $day;
			}
		}
	}
	$plan = array(
		'v'     => MEIT_VERSION,
		'next'  => $next,
		'pages' => $pages,
	);
	update_option( 'meit_stichtag_plan', $plan, true );
	return $plan;
}

/**
 * Merkzettel als überholt kennzeichnen (nach dem Speichern oder Löschen von Inhalten); er wird beim
 * nächsten Aufruf neu erstellt. Der vorgemerkte Termin bleibt bis dahin stehen, damit ein Wechsel
 * auch dann nicht verloren geht, wenn knapp vor Mitternacht gespeichert wird.
 *
 * @param int $post_id Beitrag.
 */
function meit_stichtag_forget( $post_id = 0 ) {
	if ( $post_id && ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) ) {
		return;
	}
	$plan = get_option( 'meit_stichtag_plan' );
	if ( is_array( $plan ) && empty( $plan['alt'] ) ) {
		$plan['alt'] = 1;
		update_option( 'meit_stichtag_plan', $plan, true );
	}
}
add_action( 'save_post', 'meit_stichtag_forget' );
add_action( 'deleted_post', 'meit_stichtag_forget' );

/**
 * Seiten aus gängigen Seiten-Caches löschen
 * (W3 Total Cache, WP Rocket, WP Super Cache, LiteSpeed Cache, SiteGround Optimizer).
 *
 * @param array $ids Beitrags-IDs.
 */
function meit_cache_purge_posts( $ids ) {
	$front = (int) get_option( 'page_on_front' );
	foreach ( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) as $id ) {
		$url = get_permalink( $id );
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $id );
			if ( $id === $front && function_exists( 'w3tc_flush_url' ) ) {
				w3tc_flush_url( home_url( '/' ) );
			}
		}
		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $id );
		}
		if ( function_exists( 'wpsc_delete_post_cache' ) ) {
			wpsc_delete_post_cache( $id );
		}
		if ( $url && function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache( $url );
		}
		do_action( 'litespeed_purge_post', $id );
	}
}

/*
 * Bei jedem Aufruf (ein Vergleich mit einer ohnehin geladenen Option): Ist ein Wechseltag erreicht,
 * werden Suchindex, Chat-Wissen, llms-full.txt und die betroffenen Seiten in Cache-Plugins geleert.
 * Die Seiten selbst zeigen die neue Fassung ohnehin sofort, weil sie beim Ausgeben entschieden wird.
 */
add_action(
	'init',
	function () {
		$old   = get_option( 'meit_stichtag_plan' );
		$valid = is_array( $old ) && isset( $old['v'], $old['next'], $old['pages'] );
		$due   = $valid && '' !== $old['next'] && $old['next'] <= meit_stichtag_real_today();
		if ( $valid && ! $due && MEIT_VERSION === $old['v'] && empty( $old['alt'] ) ) {
			return;
		}
		meit_stichtag_plan( true ); // Zuerst den nächsten Termin vormerken, damit parallele Aufrufe nicht doppelt leeren.
		if ( ! $due ) {
			return; // Nur neu vorgemerkt (nach Speichern, Theme-Update oder beim ersten Aufruf).
		}
		foreach ( array( 'meit_search_flush', 'meit_chat_flush_knowledge', 'meit_llms_full_flush', 'meit_lexikon_flush' ) as $flush ) {
			if ( function_exists( $flush ) ) {
				$flush();
			}
		}
		$ids = array_keys( (array) $old['pages'] );
		meit_cache_purge_posts( $ids );
		do_action( 'meit_stichtag_switch', $ids, $old['next'] );
	},
	20
);

/* ---------- Vorschau für Redakteure ---------- */

/**
 * Datum zum Lesen: „13. Jänner 2027“.
 *
 * @param string $day JJJJ-MM-TT.
 * @return string
 */
function meit_stichtag_label( $day ) {
	if ( '' === meit_stichtag_parse( $day ) ) {
		return '';
	}
	$months = array( 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return (int) substr( $day, 8, 2 ) . '. ' . $months[ (int) substr( $day, 5, 2 ) - 1 ] . ' ' . substr( $day, 0, 4 );
}

add_action(
	'template_redirect',
	function () {
		if ( '' !== meit_stichtag_preview() ) {
			nocache_headers(); // Eine Vorschau darf in keinem Seiten-Cache landen.
		}
	},
	1
);

/*
 * Admin-Leiste auf der Website: die Wechseltage der Seite zum Anklicken.
 */
add_action(
	'admin_bar_menu',
	function ( WP_Admin_Bar $bar ) {
		if ( is_admin() || ! is_singular() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$days = meit_stichtag_days( $post->post_content . ' ' . $post->post_excerpt );
		$sim  = meit_stichtag_preview();
		if ( ! $days && '' === $sim ) {
			return;
		}
		$url = get_permalink( $post );
		$bar->add_node(
			array(
				'id'    => 'meit-stichtag',
				/* translators: %s: Datum */
				'title' => '' !== $sim ? sprintf( __( 'Vorschau: %s', 'meit' ), meit_stichtag_label( $sim ) ) : __( 'Stichtag-Vorschau', 'meit' ),
				'href'  => $url,
				'meta'  => array( 'title' => __( 'Diese Seite hat Texte, die sich an einem Datum umstellen. Hier lässt sich ansehen, wie sie dann aussieht.', 'meit' ) ),
			)
		);
		$bar->add_node(
			array(
				'id'     => 'meit-stichtag-heute',
				'parent' => 'meit-stichtag',
				'title'  => __( 'Heute (wie Besucher sie sehen)', 'meit' ),
				'href'   => $url,
			)
		);
		foreach ( $days as $day ) {
			$bar->add_node(
				array(
					'id'     => 'meit-stichtag-' . $day,
					'parent' => 'meit-stichtag',
					/* translators: %s: Datum */
					'title'  => sprintf( __( 'Stand ab %s', 'meit' ), meit_stichtag_label( $day ) ),
					'href'   => add_query_arg( 'stichtag', $day, $url ),
				)
			);
		}
	},
	90
);

/*
 * Deutlicher Hinweis, solange eine Vorschau läuft (auch wenn die Admin-Leiste ausgeblendet ist).
 */
add_action(
	'wp_footer',
	function () {
		$sim = meit_stichtag_preview();
		if ( '' === $sim ) {
			return;
		}
		$back = remove_query_arg( 'stichtag' );
		// Nur in der Vorschau, deshalb hier und nicht im Stylesheet für alle Besucher.
		echo '<style>.meit-stichtag-vorschau{position:fixed;left:50%;bottom:1rem;transform:translateX(-50%);z-index:99990;margin:0;padding:.55rem 1rem;max-width:calc(100vw - 2rem);border-radius:999px;background:#6d28d9;color:#fff;font:600 .9rem/1.4 system-ui,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.3);text-align:center}.meit-stichtag-vorschau a{color:#fff;text-decoration:underline;margin-left:.4rem}@media print{.meit-stichtag-vorschau{display:none}}</style>';
		echo '<p class="meit-stichtag-vorschau" role="status">';
		/* translators: %s: Datum */
		echo esc_html( sprintf( __( 'Vorschau: So sieht diese Seite am %s aus.', 'meit' ), meit_stichtag_label( $sim ) ) );
		echo ' <a href="' . esc_url( $back ) . '">' . esc_html__( 'Zurück zu heute', 'meit' ) . '</a></p>';
	},
	50
);

/*
 * Übersicht im Dashboard: Welche Seite stellt sich wann um?
 */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$plan = meit_stichtag_plan();
		if ( empty( $plan['pages'] ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'meit_stichtag',
			__( 'ME-IT: Texte mit Stichtag', 'meit' ),
			function () {
				$plan  = meit_stichtag_plan();
				$today = meit_stichtag_real_today();
				$rows  = array();
				foreach ( (array) $plan['pages'] as $id => $days ) {
					foreach ( (array) $days as $day ) {
						$rows[] = array( $day, (int) $id );
					}
				}
				sort( $rows );
				echo '<p>' . esc_html__( 'Diese Seiten stellen Texte an einem Datum von selbst um – zum Beispiel, sobald eine Frist abgelaufen ist. „Ansehen“ zeigt die Seite so, wie sie ab dem Tag aussieht.', 'meit' ) . '</p>';
				echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Wechsel am', 'meit' ) . '</th><th>' . esc_html__( 'Seite', 'meit' ) . '</th><th></th></tr></thead><tbody>';
				foreach ( $rows as $row ) {
					$title = get_the_title( $row[1] );
					$link  = get_permalink( $row[1] );
					$done  = $row[0] <= $today;
					echo '<tr><td>' . esc_html( meit_stichtag_label( $row[0] ) ) . ( $done ? ' <span aria-hidden="true">✓</span><span class="screen-reader-text">' . esc_html__( 'schon umgestellt', 'meit' ) . '</span>' : '' ) . '</td>';
					echo '<td><a href="' . esc_url( (string) get_edit_post_link( $row[1], 'raw' ) ) . '">' . esc_html( $title ) . '</a></td>';
					echo '<td>' . ( $link && ! $done ? '<a href="' . esc_url( add_query_arg( 'stichtag', $row[0], $link ) ) . '">' . esc_html__( 'Ansehen', 'meit' ) . '</a>' : '' ) . '</td></tr>';
				}
				echo '</tbody></table>';
				echo '<p class="description">' . esc_html__( 'Einstellen: im Editor rechts unter „ME-IT: Animation & Sichtbarkeit“ (Anzeigen ab / bis) oder im Text mit [meit_bis tag="12.1.2027"]…[/meit_bis] und [meit_ab tag="13.1.2027"]…[/meit_ab].', 'meit' ) . '</p>';
			}
		);
	}
);
