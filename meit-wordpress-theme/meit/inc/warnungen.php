<?php
/**
 * Aktuelle Sicherheitswarnungen von CERT.at (Block meit/warnungen).
 *
 * Die Website holt die RSS-Feeds „Warnungen“ und „Aktuelles“ von CERT.at selbst ab (etwa einmal pro Stunde,
 * im Hintergrund über WP-Cron) und speichert nur die ausgewerteten Felder in der Option `meit_cw_cache`.
 * Besucher laden nichts von cert.at nach – ihr Browser verbindet sich erst, wenn sie eine Warnung anklicken.
 *
 * Pro Eintrag wird ausgewertet: Datum, Titel, Link, CVE-Nummern, höchster genannter CVSS-Wert,
 * „aktiv ausgenutzt“ und „Update verfügbar“ (aus dem Titel), die betroffenen Systeme und ein kurzer Anriss.
 * Themen (Microsoft, Firewall & Fernzugang …) ordnet das Theme selbst nach Stichwörtern zu.
 *
 * Filter: `meit_cw_feeds` (Adressen), `meit_cw_ttl` (Abstand der Abrufe), `meit_cw_topics` (Themen und Stichwörter),
 * `meit_cw_new_days` (wie lange „Neu“), `meit_cw_stats_days` (Zeitraum des Lagebilds).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

const MEIT_CW_V = 2;

/**
 * Feeds von CERT.at (Typ => Adresse).
 *
 * @return array
 */
function meit_cw_feeds() {
	return (array) apply_filters(
		'meit_cw_feeds',
		array(
			'warnung'   => 'https://www.cert.at/cert-at.de.warnings.rss_2.0.xml',
			'aktuelles' => 'https://www.cert.at/cert-at.de.current.rss_2.0.xml',
		)
	);
}

/**
 * Themen mit Stichwörtern (regulärer Ausdruck ohne Begrenzer, Groß-/Kleinschreibung egal).
 *
 * @return array Schlüssel => array( Name, Muster ).
 */
function meit_cw_topics() {
	return (array) apply_filters(
		'meit_cw_topics',
		array(
			'microsoft' => array( __( 'Microsoft & Windows', 'meit' ), 'microsoft|windows|exchange|outlook|sharepoint|office|azure|entra|teams|iis|defender|ms-?sql' ),
			'perimeter' => array( __( 'Firewall & Fernzugang', 'meit' ), 'forti\w*|citrix|netscaler|palo alto|pan-os|globalprotect|ivanti|pulse secure|sonicwall|cisco|check ?point|f5|big-ip|sophos|juniper|watchguard|securepoint|vpn|firewall|gateway|zyxel|rdp|remote desktop|anydesk|teamviewer|screenconnect|n-able|n-central' ),
			'server'    => array( __( 'Server & Web', 'meit' ), 'php|nginx|apache|java|tomcat|openssl|openssh|ssh|linux|wordpress|joomla|drupal|typo3|jira|confluence|atlassian|gitlab|jenkins|oracle|sap|keycloak|elasticsearch|kafka|solr|redis|docker|kubernetes|sql server|mysql|postgres\w*|cpanel|whm|plesk' ),
			'virt'      => array( __( 'Virtualisierung & Backup', 'meit' ), 'vmware|esxi|vcenter|vsphere|proxmox|veeam|backup|nas|synology|qnap|hyper-v' ),
			'network'   => array( __( 'Router & Netzwerk', 'meit' ), 'router|mikrotik|tp-link|ubiquiti|unifi|fritz\w*|avm|d-link|netgear|switch\w*|wlan|wi-?fi|dns|glasfaser\w*' ),
			'fraud'     => array( __( 'Betrug & Phishing', 'meit' ), 'phishing|betrug\w*|bec|business e-?mail compromise|fraud|fake\w*|scam|erpress\w*|social engineering|spam|smishing' ),
			'apps'      => array( __( 'Browser & Programme', 'meit' ), 'chrome|chromium|firefox|edge|safari|adobe|acrobat|7-zip|winrar|notepad\+\+|zoom|apple|ios|macos|android|webex' ),
		)
	);
}

/**
 * Text kürzen, an einer Wortgrenze.
 *
 * @param string $s   Text.
 * @param int    $max Höchstlänge in Zeichen.
 * @return string
 */
function meit_cw_trim( $s, $max ) {
	$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	if ( mb_strlen( $s ) <= $max ) {
		return $s;
	}
	$cut = mb_substr( $s, 0, $max );
	$sp  = mb_strrpos( $cut, ' ' );
	if ( $sp && $sp > $max * 0.6 ) {
		$cut = mb_substr( $cut, 0, $sp );
	}
	return rtrim( $cut, " ,;:-–(" ) . '…';
}

/**
 * Text eines HTML-Knotens, verschachtelte Listen auf Wunsch ausgelassen, <br> als Zeilenumbruch.
 *
 * @param DOMNode $node        Knoten.
 * @param bool    $skip_lists  Verschachtelte Listen überspringen.
 * @return string
 */
function meit_cw_node_text( $node, $skip_lists = false ) {
	$t = '';
	foreach ( $node->childNodes as $c ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( XML_ELEMENT_NODE === $c->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			$tag = strtolower( $c->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			if ( 'br' === $tag ) {
				$t .= "\n";
				continue;
			}
			if ( $skip_lists && ( 'ul' === $tag || 'ol' === $tag ) ) {
				continue;
			}
			$t .= meit_cw_node_text( $c, $skip_lists );
			continue;
		}
		$t .= $c->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	}
	return trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', $t ) );
}

/**
 * Beschreibung einer Warnung in Abschnitte zerlegen (Überschrift => Liste aus [art, text]).
 *
 * @param string $html Beschreibung aus dem Feed (HTML).
 * @return array
 */
function meit_cw_sections( $html ) {
	$out = array( '_intro' => array() );
	if ( '' === trim( (string) $html ) ) {
		return $out;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		$out['_intro'][] = array( 'p', trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		return $out;
	}
	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><div id="meit-cw-root">' . $html . '</div>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="meit-cw-root"]' )->item( 0 );
	if ( ! $root ) {
		return $out;
	}
	$cur = '_intro';
	foreach ( $root->childNodes as $n ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( XML_ELEMENT_NODE !== $n->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			$txt = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $n->textContent ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			if ( '' !== $txt ) {
				$out[ $cur ][] = array( 'p', $txt );
			}
			continue;
		}
		$tag = strtolower( $n->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( in_array( $tag, array( 'h1', 'h2', 'h3', 'h4' ), true ) ) {
			$cur = rtrim( trim( meit_cw_node_text( $n ) ), ': ' );
			if ( ! isset( $out[ $cur ] ) ) {
				$out[ $cur ] = array();
			}
			continue;
		}
		if ( 'ul' === $tag || 'ol' === $tag ) {
			foreach ( $n->childNodes as $li ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				if ( XML_ELEMENT_NODE === $li->nodeType && 'li' === strtolower( $li->nodeName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
					$txt = meit_cw_node_text( $li, true );
					if ( '' !== $txt ) {
						$out[ $cur ][] = array( 'li', $txt );
					}
				}
			}
			continue;
		}
		$txt = meit_cw_node_text( $n );
		if ( '' !== $txt ) {
			$out[ $cur ][] = array( 'p', $txt );
		}
	}
	return $out;
}

/**
 * Abschnitt suchen, dessen Überschrift mit einem der Wörter beginnt.
 *
 * @param array $sections Abschnitte.
 * @param array $names    Mögliche Überschriften.
 * @return array
 */
function meit_cw_section( $sections, $names ) {
	foreach ( $sections as $head => $rows ) {
		foreach ( $names as $name ) {
			if ( 0 === stripos( (string) $head, $name ) ) {
				return $rows;
			}
		}
	}
	return array();
}

/**
 * Höchster CVSS-Wert aus Zeilen wie „CVSS v4.0 Base Score: 9.2“ oder „CVSS Base Score: jeweils 8.1 (CVSS v3.1) bzw. 9.2 (CVSS v4.0)“.
 *
 * @param array $lines Textzeilen.
 * @return float 0, wenn keiner genannt ist.
 */
function meit_cw_cvss( $lines ) {
	$max = 0.0;
	foreach ( $lines as $line ) {
		if ( ! preg_match( '/cvss/i', $line ) || ! preg_match( '/score/i', $line ) ) {
			continue;
		}
		$line = preg_replace( '/CVSS\s*v?\s*\d+(?:\.\d+)?/i', 'CVSS', $line );
		$line = preg_replace( '/CVE-\d{4}-\d+/i', '', $line );
		if ( preg_match_all( '/(?<![\d.,])(10[.,]0|\d[.,]\d)(?![\d])/', $line, $m ) ) {
			foreach ( $m[1] as $n ) {
				$v = (float) str_replace( ',', '.', $n );
				if ( $v > $max && $v <= 10 ) {
					$max = $v;
				}
			}
		}
	}
	return $max;
}

/**
 * Ein Feed-Eintrag → ausgewertete Felder.
 *
 * @param SimpleXMLElement $it   Eintrag.
 * @param string           $type warnung|aktuelles.
 * @return array|null
 */
function meit_cw_parse_item( $it, $type ) {
	$title = trim( html_entity_decode( wp_strip_all_tags( (string) $it->title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$link  = trim( (string) $it->link );
	if ( '' === $title || ! preg_match( '#^https://(www\.)?cert\.at/#i', $link ) ) {
		return null;
	}
	$ts = strtotime( (string) $it->pubDate ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	if ( ! $ts ) {
		$dc = $it->children( 'http://purl.org/dc/elements/1.1/' );
		$ts = isset( $dc->date ) ? strtotime( (string) $dc->date ) : 0;
	}
	if ( ! $ts ) {
		return null;
	}

	$desc     = (string) $it->description;
	$sections = meit_cw_sections( $desc );

	// Alle Textzeilen (für CVSS).
	$lines = array();
	foreach ( $sections as $rows ) {
		foreach ( $rows as $row ) {
			foreach ( explode( "\n", $row[1] ) as $l ) {
				$lines[] = $l;
			}
		}
	}

	// Anriss: erster richtiger Absatz der Beschreibung (ohne Datum, CVE- und CVSS-Zeilen).
	$teaser = '';
	$pool   = array_merge( meit_cw_section( $sections, array( 'Beschreibung' ) ), $sections['_intro'] );
	foreach ( $pool as $row ) {
		$t = trim( $row[1] );
		if ( '' === $t || mb_strlen( $t ) < 40 || preg_match( '/^(CVE-Nummer|CVSS)/i', $t ) || preg_match( '/^\d{1,2}\.\s*(\d{1,2}\.?|\p{L}+)\s*\d{4}$/u', $t ) ) {
			continue;
		}
		$teaser = meit_cw_trim( $t, 230 );
		break;
	}

	// Produkt aus dem Titel („Kritische Sicherheitslücke in Citrix NetScaler ADC – …“).
	$product = '';
	if ( preg_match( '/(?:Sicherheitsl(?:ü|ue)cke|Schwachstelle|L(?:ü|ue)cke)n?\s+in\s+(?:der\s+|den\s+|dem\s+)?(.+?)(?=\s+[-–]\s|\s+(?:wird|werden|ist|sind)\s|\s*\(|\s*:|$)/u', $title, $pm ) ) {
		$product = trim( $pm[1] );
	} elseif ( preg_match( '/Angriff(?:e|swelle)?\s+(?:gegen|auf)\s+(.+?)(?=\s+[-–]\s|\s+(?:wird|werden|ist|sind)\s|\s*\(|\s*:|\s*"|$)/u', $title, $pm ) ) {
		$product = trim( $pm[1] );
	}
	$product = trim( preg_replace( array( '/\s*,.*$/u', '/\s*CVE-\d{4}-\d+.*$/iu' ), '', $product ) );
	$product = preg_replace( '/Geräten\b/u', 'Geräte', $product );
	if ( '' === $product || mb_strlen( $product ) > 60 || preg_match( '/^\p{Ll}/u', $product ) ) {
		$product = '';
	}

	// Betroffene Versionen: kurze Listenpunkte aus „Betroffene Systeme“ – ohne Sätze und CVE-Aufzählungen.
	$affected = array();
	$more     = 0;
	foreach ( meit_cw_section( $sections, array( 'Betroffene Systeme', 'Betroffene Produkte', 'Betroffen' ) ) as $row ) {
		if ( 'li' !== $row[0] ) {
			continue;
		}
		$t = trim( preg_replace( '/\s+/u', ' ', $row[1] ) );
		$t = trim( preg_replace( '/\s*\((?=[^)]*CVE-)[^)]*(\)|$)/iu', '', $t ) );
		$t = rtrim( $t, ' :;,' );
		if ( '' === $t || mb_strlen( $t ) > 100 || preg_match( '/^(Betroffen|Laut|Der|Die|Das|Den|Für|Bei|Nicht|Hinweis|Es|Sofern|Wenn|Alle|Folgende|Siehe|Weitere|Auch|Nur)\b/u', $t ) ) {
			continue;
		}
		if ( ! preg_match( '/\d/', $t ) && mb_strlen( $t ) > 40 ) {
			continue;
		}
		if ( in_array( $t, $affected, true ) ) {
			continue;
		}
		if ( count( $affected ) < 3 ) {
			$affected[] = meit_cw_trim( $t, 70 );
		} else {
			++$more;
		}
	}

	preg_match_all( '/CVE-\d{4}-\d{4,7}/i', $title . ' ' . $desc, $cm );
	$cves = array_values( array_unique( array_map( 'strtoupper', $cm[0] ) ) );

	// Themen nach Stichwörtern in Titel und betroffenen Systemen.
	$hay    = $title . ' ' . $product . ' ' . implode( ' ', $affected );
	$topics = array();
	foreach ( meit_cw_topics() as $key => $topic ) {
		if ( @preg_match( '/(?<!\w)(?:' . $topic[1] . ')(?!\w)/iu', $hay ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$topics[] = $key;
		}
	}

	return array(
		'id'        => substr( md5( $link ), 0, 10 ),
		'type'      => $type,
		'title'     => $title,
		'link'      => esc_url_raw( $link ),
		'ts'        => (int) $ts,
		'cves'      => array_slice( $cves, 0, 12 ),
		'cvss'      => meit_cw_cvss( $lines ),
		'exploited' => (bool) preg_match( '/aktiv ausgenutzt|aktive(n)? Ausnutzung|bereits ausgenutzt|in the wild|Angriff(e|swelle)? (gegen|auf) /iu', $title ),
		'update'    => (bool) preg_match( '/(Updates?|Patch(es)?|Aktualisierungen?) (sind |ist )?verfügbar/iu', $title ),
		'product'   => $product,
		'affected'  => $affected,
		'more'      => $more,
		'teaser'    => $teaser,
		'topics'    => $topics,
	);
}

/**
 * Einen Feed abrufen und auswerten.
 *
 * @param string $url  Adresse.
 * @param string $type Typ.
 * @return array|null Einträge oder null bei Fehler.
 */
function meit_cw_fetch( $url, $type ) {
	if ( ! function_exists( 'simplexml_load_string' ) ) {
		return null;
	}
	// Feste Adressen aus dem Theme (Filter nur per Code) – daher wp_remote_get statt wp_safe_remote_get.
	$res = wp_remote_get(
		$url,
		array(
			'timeout'             => (int) apply_filters( 'meit_cw_timeout', 8 ),
			'redirection'         => 2,
			'limit_response_size' => 4 * MB_IN_BYTES,
			'headers'             => array( 'Accept' => 'application/rss+xml, application/xml;q=0.9, */*;q=0.5' ),
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$body = wp_remote_retrieve_body( $res );
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	if ( ! $xml || ! isset( $xml->channel->item ) ) {
		return null;
	}
	$items = array();
	foreach ( $xml->channel->item as $it ) {
		$row = meit_cw_parse_item( $it, $type );
		if ( $row ) {
			$items[] = $row;
		}
		if ( count( $items ) >= 30 ) {
			break;
		}
	}
	return $items;
}

/**
 * Feeds neu abrufen und den Zwischenspeicher aktualisieren. Fällt ein Feed aus, bleiben seine alten Einträge.
 *
 * @return array Zwischenspeicher.
 */
function meit_cw_refresh() {
	$old   = get_option( 'meit_cw_cache', array() );
	$old   = is_array( $old ) ? $old : array();
	$items = array();
	$ok    = array();
	$fail  = 0;
	$feeds = meit_cw_feeds();
	foreach ( $feeds as $type => $url ) {
		$got = meit_cw_fetch( $url, $type );
		if ( null === $got ) {
			++$fail;
			$ok[ $type ] = isset( $old['ok'][ $type ] ) ? (int) $old['ok'][ $type ] : 0;
			foreach ( isset( $old['items'] ) ? (array) $old['items'] : array() as $it ) {
				if ( isset( $it['type'] ) && $it['type'] === $type ) {
					$items[] = $it;
				}
			}
			continue;
		}
		$ok[ $type ] = time();
		$items       = array_merge( $items, $got );
	}

	// Doppelte (gleicher Link) entfernen, neueste zuerst.
	$seen  = array();
	$items = array_values(
		array_filter(
			$items,
			function ( $it ) use ( &$seen ) {
				if ( isset( $seen[ $it['link'] ] ) ) {
					return false;
				}
				$seen[ $it['link'] ] = true;
				return true;
			}
		)
	);
	usort(
		$items,
		function ( $a, $b ) {
			return $b['ts'] - $a['ts'];
		}
	);

	$ttl   = (int) apply_filters( 'meit_cw_ttl', HOUR_IN_SECONDS );
	$cache = array(
		'v'     => MEIT_CW_V,
		// Sind alle Feeds ausgefallen, in 15 Minuten erneut versuchen statt erst nach einer Stunde.
		'time'  => $fail === count( $feeds ) ? time() - max( 0, $ttl - 15 * MINUTE_IN_SECONDS ) : time(),
		'ok'    => $ok,
		'fail'  => $fail,
		'items' => array_slice( $items, 0, 60 ),
	);
	update_option( 'meit_cw_cache', $cache, false );

	// Neue Meldungen: Seiten mit dem Block aus dem Seiten-Cache nehmen, damit niemand eine alte Liste sieht.
	$old_links = wp_list_pluck( isset( $old['items'] ) ? array_slice( (array) $old['items'], 0, 20 ) : array(), 'link' );
	$new_links = wp_list_pluck( array_slice( $cache['items'], 0, 20 ), 'link' );
	if ( $old_links !== $new_links ) {
		meit_cw_purge_pages();
	}
	return $cache;
}
add_action( 'meit_cw_refresh', 'meit_cw_refresh' );

/**
 * Seiten mit dem Warnungs-Block aus gängigen Seiten-Caches löschen
 * (W3 Total Cache, WP Rocket, WP Super Cache, LiteSpeed Cache, SiteGround Optimizer).
 * Andere Caches können über die Aktion `meit_cw_purged` (Liste der Seiten-IDs) angebunden werden.
 */
function meit_cw_purge_pages() {
	global $wpdb;
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post') AND post_content LIKE %s",
			'%' . $wpdb->esc_like( '<!-- wp:meit/warnungen' ) . '%'
		)
	);
	$ids   = array_map( 'intval', (array) apply_filters( 'meit_cw_purge_ids', $ids ) );
	$front = (int) get_option( 'page_on_front' );
	foreach ( $ids as $id ) {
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
	do_action( 'meit_cw_purged', $ids );
}

/*
 * Fester Abruf etwa einmal pro Stunde – unabhängig davon, ob gerade jemand die Seite besucht
 * (mit Seiten-Cache läuft bei Besuchen oft gar kein PHP). Geplant wird erst, wenn der Block
 * einmal angezeigt wurde. Tipp: Ein echter Cronjob beim Hoster (wp-cron.php alle 15 Minuten) macht ihn pünktlich.
 */
add_action(
	'init',
	function () {
		if ( false !== get_option( 'meit_cw_cache', false ) && ! wp_next_scheduled( 'meit_cw_cron' ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'meit_cw_cron' );
		}
	}
);
add_action(
	'meit_cw_cron',
	function () {
		$cache = get_option( 'meit_cw_cache', array() );
		// Wurde gerade erst (durch einen Seitenaufruf) abgerufen, nicht doppelt abrufen.
		if ( ! is_array( $cache ) || empty( $cache['time'] ) || time() - (int) $cache['time'] > 50 * MINUTE_IN_SECONDS ) {
			meit_cw_refresh();
		}
	}
);
add_action(
	'switch_theme',
	function () {
		wp_clear_scheduled_hook( 'meit_cw_cron' );
	}
);

/**
 * Zwischenspeicher lesen. Ist er älter als eine Stunde, wird im Hintergrund neu abgerufen;
 * nur beim allerersten Mal (noch gar keine Daten) wird sofort abgerufen.
 *
 * @return array
 */
function meit_cw_get() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = get_option( 'meit_cw_cache', array() );
	$cache = is_array( $cache ) ? $cache : array();
	$ttl   = (int) apply_filters( 'meit_cw_ttl', HOUR_IN_SECONDS );
	$fresh = ! empty( $cache['time'] ) && isset( $cache['v'] ) && MEIT_CW_V === (int) $cache['v'] && ( time() - (int) $cache['time'] ) < $ttl;
	if ( ! $fresh && ! get_transient( 'meit_cw_lock' ) ) {
		set_transient( 'meit_cw_lock', 1, 5 * MINUTE_IN_SECONDS );
		if ( empty( $cache['items'] ) ) {
			$cache = meit_cw_refresh();
		} elseif ( ! wp_next_scheduled( 'meit_cw_refresh' ) ) {
			wp_schedule_single_event( time(), 'meit_cw_refresh' );
		}
	}
	if ( empty( $cache['items'] ) ) {
		$cache['items'] = array();
	}
	return $cache;
}

/**
 * Datum wie „19. November 2026“ (österreichisch: Jänner).
 *
 * @param int $ts Zeitstempel.
 * @return string
 */
function meit_cw_date( $ts ) {
	return function_exists( 'meit_lifecycle_date' ) ? meit_lifecycle_date( wp_date( 'Y-m-d', $ts ) ) : wp_date( 'j. F Y', $ts );
}

/**
 * Abstand in Tagen (Kalendertage in der Zeitzone der Website).
 *
 * @param int $ts Zeitstempel.
 * @return int
 */
function meit_cw_days( $ts ) {
	$tz  = wp_timezone();
	$a   = new DateTimeImmutable( '@' . (int) $ts );
	$b   = new DateTimeImmutable( 'now', $tz );
	$a   = $a->setTimezone( $tz )->setTime( 0, 0 );
	$b   = $b->setTime( 0, 0 );
	$dif = (int) round( ( $b->getTimestamp() - $a->getTimestamp() ) / DAY_IN_SECONDS );
	return max( 0, $dif );
}

/**
 * „heute“, „gestern“, „vor 5 Tagen“, „vor 3 Wochen“, „vor 2 Monaten“ …
 *
 * @param int $ts Zeitstempel.
 * @return string
 */
function meit_cw_rel( $ts ) {
	$d = meit_cw_days( $ts );
	if ( 0 === $d ) {
		return __( 'heute', 'meit' );
	}
	if ( 1 === $d ) {
		return __( 'gestern', 'meit' );
	}
	if ( $d < 14 ) {
		/* translators: %d: Tage */
		return sprintf( __( 'vor %d Tagen', 'meit' ), $d );
	}
	if ( $d < 60 ) {
		/* translators: %d: Wochen */
		return sprintf( __( 'vor %d Wochen', 'meit' ), (int) floor( $d / 7 ) );
	}
	$m = (int) floor( $d / 30.44 );
	if ( $m < 24 ) {
		/* translators: %d: Monate */
		return sprintf( _n( 'vor %d Monat', 'vor %d Monaten', $m, 'meit' ), $m );
	}
	/* translators: %d: Jahre */
	return sprintf( __( 'vor %d Jahren', 'meit' ), (int) floor( $d / 365.25 ) );
}

/**
 * Stufe eines CVSS-Werts.
 *
 * @param float $v Wert.
 * @return array array( Schlüssel, Name ).
 */
function meit_cw_severity( $v ) {
	if ( $v >= 9 ) {
		return array( 'crit', __( 'kritisch', 'meit' ) );
	}
	if ( $v >= 7 ) {
		return array( 'high', __( 'hoch', 'meit' ) );
	}
	if ( $v >= 4 ) {
		return array( 'mid', __( 'mittel', 'meit' ) );
	}
	return array( 'low', __( 'niedrig', 'meit' ) );
}

/**
 * Lagebild über einen Zeitraum (nur Warnungen).
 *
 * @param array $items Einträge.
 * @return array
 */
function meit_cw_stats( $items ) {
	$days  = max( 7, (int) apply_filters( 'meit_cw_stats_days', 90 ) );
	$since = time() - $days * DAY_IN_SECONDS;
	$s     = array(
		'days'      => $days,
		'n'         => 0,
		'exploited' => 0,
		'cvss'      => 0.0,
		'last'      => 0,
	);
	foreach ( $items as $it ) {
		if ( 'warnung' !== $it['type'] ) {
			continue;
		}
		if ( ! $s['last'] || $it['ts'] > $s['last'] ) {
			$s['last'] = $it['ts'];
		}
		if ( $it['ts'] < $since ) {
			continue;
		}
		++$s['n'];
		if ( ! empty( $it['exploited'] ) ) {
			++$s['exploited'];
		}
		if ( $it['cvss'] > $s['cvss'] ) {
			$s['cvss'] = (float) $it['cvss'];
		}
	}
	return $s;
}

/**
 * Zahl mit Komma (9,2).
 *
 * @param float $v Wert.
 * @return string
 */
function meit_cw_num( $v ) {
	return number_format( (float) $v, 1, ',', '' );
}

/**
 * Block „Aktuelle Sicherheitswarnungen“.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_warnungen( $a ) {
	$a = wp_parse_args(
		(array) $a,
		array(
			'title'  => 'Aktuelle Sicherheitswarnungen aus Österreich',
			'intro'  => 'Die neuesten Warnungen von CERT.at, dem nationalen Computer-Notfallteam – automatisch aktualisiert und auf einen Blick eingeordnet.',
			'level'  => 2,
			'source' => 'all',
			'count'  => 6,
			'topics' => '',
			'filter' => true,
			'stats'  => true,
			'style'  => 'full',
			'teaser' => true,
			'cta'    => true,
		)
	);
	$tag     = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$htag    = 'h3' === $tag ? 'h4' : 'h3';
	$compact = 'compact' === $a['style'];
	$count   = max( 1, min( 20, (int) $a['count'] ) );
	$uid     = wp_unique_id( 'meitcw-' );
	$cache   = meit_cw_get();
	$all     = $cache['items'];
	$topics  = meit_cw_topics();

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-warnungen' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	// Auswahl: Quelle, dann Themen (findet sich zu den Themen nichts, alle zeigen).
	$pool = array_values(
		array_filter(
			$all,
			function ( $it ) use ( $a ) {
				return 'all' === $a['source'] || $it['type'] === $a['source'];
			}
		)
	);
	$want = array_intersect( array_filter( array_map( 'sanitize_key', explode( ',', (string) $a['topics'] ) ) ), array_keys( $topics ) );
	if ( $want ) {
		$narrow = array_values(
			array_filter(
				$pool,
				function ( $it ) use ( $want ) {
					return (bool) array_intersect( $want, (array) $it['topics'] );
				}
			)
		);
		if ( $narrow ) {
			$pool = $narrow;
		}
	}
	$max  = $compact ? $count : max( $count, (int) apply_filters( 'meit_cw_max', 20 ) );
	$pool = array_slice( $pool, 0, $max );

	// Seite mit allen Warnungen (für die kompakte Ansicht).
	$page_url = '';
	if ( function_exists( 'meit_page_by_slug' ) ) {
		$wp = meit_page_by_slug( 'sicherheitswarnungen' );
		if ( $wp && (int) $wp->ID !== (int) get_the_ID() ) {
			$page_url = get_permalink( $wp );
		}
	}
	$contact = '';
	if ( $a['cta'] && ! $compact && function_exists( 'meit_page_by_slug' ) ) {
		$cp = meit_page_by_slug( 'contact' );
		if ( $cp ) {
			$contact = add_query_arg( 'thema', 'security', get_permalink( $cp ) ) . '#anfrage';
		}
	}
	$new_days = (int) apply_filters( 'meit_cw_new_days', 7 );
	$updated  = ! empty( $cache['ok'] ) ? max( array_map( 'intval', (array) $cache['ok'] ) ) : 0;
	$ext      = meit_icon( 'arrow-right', 'meit-cw__ext' );

	ob_start();
	?>
	<div class="meit-cw__head">
		<p class="meit-cw__eyebrow"><span class="meit-cw__pulse" aria-hidden="true"></span> <?php esc_html_e( 'Sicherheitslage live', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-cw__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] && ! $compact ) : ?>
			<p class="meit-cw__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( ! $pool ) : ?>
		<div class="meit-cw__fallback">
			<?php echo meit_icon( 'shield-alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><?php esc_html_e( 'Die Warnungen von CERT.at konnten gerade nicht geladen werden. Alle aktuellen Warnungen finden Sie direkt bei CERT.at.', 'meit' ); ?></p>
			<a class="btn btn--primary" href="https://www.cert.at/de/meldungen/warnungen/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Warnungen bei CERT.at', 'meit' ); ?><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
		<?php
		$html = ob_get_clean();
	else :
		if ( $a['stats'] && ! $compact ) :
			$st = meit_cw_stats( $all );
			?>
			<ul class="meit-cw__stats">
				<li>
					<strong data-cw-num><?php echo esc_html( (string) $st['n'] ); ?></strong>
					<span>
					<?php
					/* translators: %d: Tage */
					echo esc_html( sprintf( _n( 'Warnung in den letzten %d Tagen', 'Warnungen in den letzten %d Tagen', $st['n'], 'meit' ), $st['days'] ) );
					?>
					</span>
				</li>
				<li class="<?php echo $st['exploited'] ? 'is-bad' : ''; ?>">
					<strong data-cw-num><?php echo esc_html( (string) $st['exploited'] ); ?></strong>
					<span><?php esc_html_e( 'davon wurden bereits aktiv ausgenutzt', 'meit' ); ?></span>
				</li>
				<li class="<?php echo $st['cvss'] >= 9 ? 'is-warn' : ''; ?>">
					<strong><?php echo $st['cvss'] > 0 ? esc_html( meit_cw_num( $st['cvss'] ) ) : '–'; ?></strong>
					<span><?php esc_html_e( 'höchster CVSS-Wert (von 10)', 'meit' ); ?></span>
				</li>
				<li>
					<strong class="meit-cw__stat-text"><?php echo $st['last'] ? '<time datetime="' . esc_attr( gmdate( 'c', $st['last'] ) ) . '" data-cw-rel>' . esc_html( meit_cw_rel( $st['last'] ) ) . '</time>' : '–'; // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>
					<span><?php esc_html_e( 'kam die letzte Warnung', 'meit' ); ?></span>
				</li>
			</ul>
			<?php
		endif;

		// Themen-Filter: nur Themen, zu denen es Einträge gibt.
		$counts = array();
		foreach ( $pool as $it ) {
			foreach ( (array) $it['topics'] as $t ) {
				$counts[ $t ] = isset( $counts[ $t ] ) ? $counts[ $t ] + 1 : 1;
			}
		}
		if ( $a['filter'] && ! $compact && count( $counts ) > 1 ) :
			?>
			<div class="meit-cw__filter" role="group" aria-label="<?php esc_attr_e( 'Nach Thema filtern', 'meit' ); ?>" data-cw-filter hidden>
				<button type="button" class="meit-cw__chip" data-cw-topic="all" aria-pressed="true"><?php esc_html_e( 'Alle', 'meit' ); ?> <span><?php echo esc_html( (string) count( $pool ) ); ?></span></button>
				<?php foreach ( $topics as $key => $topic ) : ?>
					<?php
					if ( empty( $counts[ $key ] ) ) {
						continue;
					}
					?>
					<button type="button" class="meit-cw__chip" data-cw-topic="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $topic[0] ); ?> <span><?php echo esc_html( (string) $counts[ $key ] ); ?></span></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<ol class="meit-cw__list" id="<?php echo esc_attr( $uid ); ?>-list" data-no-terms>
			<?php
			foreach ( $pool as $i => $it ) :
				$sev   = $it['cvss'] > 0 ? meit_cw_severity( $it['cvss'] ) : array( '', '' );
				$level = ! empty( $it['exploited'] ) ? 'bad' : ( 'crit' === $sev[0] ? 'warn' : 'info' );
				$days  = meit_cw_days( $it['ts'] );
				?>
				<li class="meit-cw__item is-<?php echo esc_attr( $level ); ?><?php echo $days < $new_days ? ' is-new' : ''; ?>" data-cw-item data-topics="<?php echo esc_attr( implode( ' ', (array) $it['topics'] ) ); ?>"<?php echo $i >= $count ? ' hidden' : ''; ?>>
					<p class="meit-cw__meta">
						<time datetime="<?php echo esc_attr( gmdate( 'c', $it['ts'] ) ); ?>"><?php echo esc_html( meit_cw_date( $it['ts'] ) ); ?></time>
						<span class="meit-cw__rel" data-cw-rel-of><?php echo esc_html( meit_cw_rel( $it['ts'] ) ); ?></span>
						<span class="meit-cw__type"><?php echo 'warnung' === $it['type'] ? esc_html__( 'Warnung', 'meit' ) : esc_html__( 'Aktuelles', 'meit' ); ?></span>
						<span class="meit-cw__new" data-cw-new><?php esc_html_e( 'Neu', 'meit' ); ?></span>
					</p>
					<<?php echo esc_attr( $htag ); ?> class="meit-cw__item-title">
						<a href="<?php echo esc_url( $it['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $it['title'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(öffnet cert.at in neuem Tab)', 'meit' ); ?></span><?php echo $ext; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					</<?php echo esc_attr( $htag ); ?>>
					<?php if ( ! empty( $it['exploited'] ) || $it['cvss'] > 0 || ! empty( $it['update'] ) ) : ?>
						<p class="meit-cw__tags">
							<?php if ( ! empty( $it['exploited'] ) ) : ?>
								<span class="meit-cw__tag is-bad"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Wird bereits ausgenutzt', 'meit' ); ?></span>
							<?php endif; ?>
							<?php if ( $it['cvss'] > 0 ) : ?>
								<span class="meit-cw__tag is-<?php echo esc_attr( $sev[0] ); ?>">
								<?php
								/* translators: 1: CVSS-Wert, 2: Stufe */
								echo esc_html( sprintf( __( 'CVSS %1$s · %2$s', 'meit' ), meit_cw_num( $it['cvss'] ), $sev[1] ) );
								?>
								</span>
							<?php endif; ?>
							<?php if ( ! empty( $it['update'] ) ) : ?>
								<span class="meit-cw__tag is-ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Update verfügbar', 'meit' ); ?></span>
							<?php endif; ?>
						</p>
					<?php endif; ?>
					<?php if ( ! $compact ) : ?>
						<?php if ( ! empty( $it['product'] ) || $it['affected'] ) : ?>
							<p class="meit-cw__affected">
								<strong><?php esc_html_e( 'Betrifft:', 'meit' ); ?></strong>
								<?php echo esc_html( ! empty( $it['product'] ) ? $it['product'] : implode( ' · ', $it['affected'] ) ); ?>
								<?php if ( ! empty( $it['product'] ) && $it['affected'] ) : ?>
									<span class="meit-cw__versions">
									<?php
									echo esc_html( implode( ' · ', $it['affected'] ) );
									if ( $it['more'] ) {
										/* translators: %d: Anzahl */
										echo esc_html( ' ' . sprintf( __( '+ %d weitere', 'meit' ), $it['more'] ) );
									}
									?>
									</span>
								<?php endif; ?>
							</p>
						<?php endif; ?>
						<?php if ( $it['teaser'] && $a['teaser'] ) : ?>
							<p class="meit-cw__teaser"><?php echo esc_html( $it['teaser'] ); ?></p>
						<?php endif; ?>
						<?php if ( $it['cves'] ) : ?>
							<p class="meit-cw__cves">
								<?php echo esc_html( implode( ', ', array_slice( $it['cves'], 0, 3 ) ) ); ?>
								<?php
								if ( count( $it['cves'] ) > 3 ) {
									/* translators: %d: Anzahl */
									echo esc_html( sprintf( __( '+ %d weitere', 'meit' ), count( $it['cves'] ) - 3 ) );
								}
								?>
							</p>
						<?php endif; ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="meit-cw__empty" data-cw-empty hidden><?php esc_html_e( 'Zu diesem Thema gibt es gerade keine Warnung in der Liste.', 'meit' ); ?></p>
		<p class="screen-reader-text" role="status" aria-live="polite" data-cw-live></p>

		<div class="meit-cw__actions">
			<?php if ( count( $pool ) > $count ) : ?>
				<button type="button" class="btn meit-btn-line" data-cw-more aria-controls="<?php echo esc_attr( $uid ); ?>-list" hidden><?php echo meit_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Weitere Warnungen anzeigen', 'meit' ); ?></button>
			<?php endif; ?>
			<?php if ( $compact && $page_url ) : ?>
				<a class="btn meit-btn-line" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Alle Warnungen mit Einordnung', 'meit' ); ?><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php else : ?>
				<a class="meit-cw__all" href="https://www.cert.at/de/meldungen/warnungen/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Alle Warnungen bei CERT.at', 'meit' ); ?><?php echo $ext; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</div>

		<?php if ( $contact ) : ?>
			<div class="meit-cw__cta">
				<div>
					<strong><?php esc_html_e( 'Betrifft Sie eine dieser Warnungen?', 'meit' ); ?></strong>
					<p><?php esc_html_e( 'Schicken Sie uns den Link. Wir prüfen, ob Ihre Geräte betroffen sind, und kümmern uns um das Update – bei aktiv ausgenutzten Lücken auch um die Frage, ob schon jemand eingedrungen ist.', 'meit' ); ?></p>
				</div>
				<a class="btn btn--primary" href="<?php echo esc_url( $contact ); ?>"><?php esc_html_e( 'Prüfung anfragen', 'meit' ); ?><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		<?php endif; ?>

		<p class="meit-cw__note"><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span>
		<?php
		if ( $updated ) {
			/* translators: 1: Datum, 2: Uhrzeit */
			echo esc_html( sprintf( __( 'Quelle: CERT.at · Stand %1$s, %2$s Uhr.', 'meit' ), meit_cw_date( $updated ), wp_date( 'H:i', $updated ) ) ) . ' ';
		}
		esc_html_e( 'Titel und Auszüge stammen aus den Meldungen von CERT.at, die Einordnung (Kennzeichen, Themen) erstellt diese Website automatisch. Maßgeblich ist die vollständige Meldung auf cert.at.', 'meit' );
		?>
		</span></p>
		<?php
		$html = ob_get_clean();
		$html .= '<script type="application/json" data-cw-data>' . wp_json_encode(
			array(
				'count'   => $count,
				'newDays' => $new_days,
				'txt'     => array(
					'today'     => __( 'heute', 'meit' ),
					'yesterday' => __( 'gestern', 'meit' ),
					'days'      => __( 'vor %d Tagen', 'meit' ),
					'weeks'     => __( 'vor %d Wochen', 'meit' ),
					'month'     => __( 'vor %d Monat', 'meit' ),
					'months'    => __( 'vor %d Monaten', 'meit' ),
					'years'     => __( 'vor %d Jahren', 'meit' ),
					/* translators: %d: Anzahl */
					'shown'     => __( '%d Meldungen angezeigt', 'meit' ),
				),
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
		) . '</script>';
	endif;

	$class = 'meit-cw' . ( $compact ? ' is-compact' : '' );
	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $class ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="' . esc_attr( $class ) . '"';
	}
	return '<div ' . $attrs . ' data-meit-warnungen>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-warnungen',
			MEIT_URI . '/assets/js/warnungen.js',
			array(),
			meit_asset_version( 'assets/js/warnungen.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/warnungen',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title'  => array(
						'type'    => 'string',
						'default' => 'Aktuelle Sicherheitswarnungen aus Österreich',
					),
					'intro'  => array(
						'type'    => 'string',
						'default' => 'Die neuesten Warnungen von CERT.at, dem nationalen Computer-Notfallteam – automatisch aktualisiert und auf einen Blick eingeordnet.',
					),
					'level'  => array(
						'type'    => 'number',
						'default' => 2,
					),
					'source' => array(
						'type'    => 'string',
						'default' => 'all',
					),
					'count'  => array(
						'type'    => 'number',
						'default' => 6,
					),
					'topics' => array(
						'type'    => 'string',
						'default' => '',
					),
					'filter' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'stats'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'style'  => array(
						'type'    => 'string',
						'default' => 'full',
					),
					'teaser' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'cta'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_warnungen',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/warnungen';
		return $blocks;
	}
);
