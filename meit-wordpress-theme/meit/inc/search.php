<?php
/**
 * Schnellsuche (Strg+K oder Lupe im Kopf): durchsucht Seiten, häufige Fragen und Ratgeber-Artikel
 * direkt im Browser und bietet Aktionen wie Anrufen, KI-Assistent oder Rückruf an.
 *
 * Der Suchindex kommt einmalig über /wp-json/meit/v1/suche (zwischengespeichert, wird bei
 * Änderungen an Seiten, Beiträgen, Menüs oder Firmendaten neu gebaut). Ohne JavaScript
 * bleibt der Such-Knopf verborgen; die normale WordPress-Suche funktioniert weiterhin.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Suchindex bauen.
 *
 * @return array
 */
function meit_search_build_index() {
	$items   = array();
	$catalog = function_exists( 'meit_service_catalog' ) ? meit_service_catalog() : array();
	$front   = (int) get_option( 'page_on_front' );
	$ids     = array( $front => true );
	foreach ( wp_get_nav_menus() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			if ( isset( $item->object, $item->object_id ) && 'page' === $item->object ) {
				$ids[ (int) $item->object_id ] = true;
			}
		}
	}
	unset( $ids[0] );
	$clean = function ( $text, $len ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		return function_exists( 'meit_chat_cut' ) ? meit_chat_cut( $text, $len ) : mb_substr( $text, 0, $len );
	};

	foreach ( array_keys( $ids ) as $id ) {
		$page = get_post( $id );
		if ( ! $page || 'publish' !== $page->post_status || 'page' !== $page->post_type || '' !== (string) $page->post_password ) {
			continue;
		}
		$slug  = $page->post_name;
		$title = isset( $catalog[ $slug ] ) ? $catalog[ $slug ][0] : $clean( get_the_title( $page ), 80 );
		$desc  = isset( $catalog[ $slug ] ) ? $catalog[ $slug ][2] : (string) get_post_meta( $id, '_meit_meta_desc', true );
		if ( '' === $desc ) {
			$desc = has_excerpt( $page ) ? get_the_excerpt( $page ) : '';
		}
		$items[] = array(
			't' => $id === $front ? __( 'Startseite', 'meit' ) : $title,
			'd' => $clean( $desc, 150 ),
			'u' => get_permalink( $page ),
			'k' => 'Seite',
			'i' => isset( $catalog[ $slug ] ) ? $catalog[ $slug ][1] : ( meit_page_icon( $page ) ? meit_page_icon( $page ) : 'file-check' ),
		);
		// Häufige Fragen der Seite.
		if ( preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#si', meit_stichtag_content( $page->post_content ), $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $qa ) {
				$question = $clean( $qa[1], 120 );
				$items[]  = array(
					't' => $question,
					'd' => $clean( $qa[2], 160 ),
					// Textfragment: der Browser springt direkt zur Frage und hebt sie hervor.
					'u' => get_permalink( $page ) . '#:~:text=' . str_replace( array( '-', ',', '&' ), array( '%2D', '%2C', '%26' ), rawurlencode( $question ) ),
					'k' => 'Frage',
					'p' => $title,
					'i' => 'search',
				);
			}
		}
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 40,
			'has_password'   => false,
		)
	);
	foreach ( $posts as $post ) {
		$cat     = function_exists( 'meit_post_category' ) ? meit_post_category( $post ) : null;
		$body    = meit_stichtag_content( $post->post_content );
		$items[] = array(
			't'   => $clean( get_the_title( $post ), 120 ),
			'd'   => $clean( has_excerpt( $post ) ? get_the_excerpt( $post ) : $body, 150 ),
			'u'   => get_permalink( $post ),
			'k'   => 'Ratgeber',
			'p'   => $cat ? $cat->name : '',
			'i'   => 'graduation',
			// Zwischenüberschriften als zusätzliche Suchbegriffe (klein, ohne Umlaute wie in search.js).
			'key' => preg_match_all( '#<h[23][^>]*>(.*?)</h[23]>#si', $body, $hm ) ? meit_search_norm( $clean( implode( ' ', $hm[1] ), 600 ) ) : '',
		);
	}
	/**
	 * Weitere Einträge für die Schnellsuche (z. B. Begriffe aus dem IT-Lexikon).
	 *
	 * @param array $items Einträge (t Titel, d Beschreibung, u Adresse, k Art, p Bereich, i Symbol, key Suchwörter).
	 */
	return (array) apply_filters( 'meit_search_items', $items );
}

/**
 * Text so vereinfachen wie norm() in search.js (klein, ä → ae …, ohne Akzente).
 *
 * @param string $text Text.
 * @return string
 */
function meit_search_norm( $text ) {
	$text = mb_strtolower( (string) $text, 'UTF-8' );
	$text = strtr(
		$text,
		array(
			'ä' => 'ae',
			'ö' => 'oe',
			'ü' => 'ue',
			'ß' => 'ss',
		)
	);
	return remove_accents( $text );
}

/**
 * Suchindex aus dem Zwischenspeicher.
 *
 * @return array
 */
function meit_search_index() {
	$cached = get_option( 'meit_search_index' );
	if ( is_array( $cached ) && isset( $cached['v'], $cached['items'] ) && MEIT_VERSION === $cached['v'] ) {
		return $cached['items'];
	}
	$items = meit_search_build_index();
	update_option(
		'meit_search_index',
		array(
			'v'     => MEIT_VERSION,
			'items' => $items,
		),
		false
	);
	return $items;
}

/**
 * Index verwerfen.
 */
function meit_search_flush() {
	delete_option( 'meit_search_index' );
}
add_action( 'save_post', 'meit_search_flush' );
add_action( 'deleted_post', 'meit_search_flush' );
add_action( 'wp_update_nav_menu', 'meit_search_flush' );
add_action( 'customize_save_after', 'meit_search_flush' );

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meit/v1',
			'/suche',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$response = new WP_REST_Response( array( 'items' => meit_search_index() ), 200 );
					$response->header( 'Cache-Control', 'public, max-age=600' );
					return $response;
				},
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script(
			'meit-search',
			MEIT_URI . '/assets/js/search.js',
			array(),
			meit_asset_version( 'assets/js/search.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		meit_script_late( 'meit-search' );
		$page = function ( $slug ) {
			$p = meit_page_by_slug( $slug );
			return $p ? get_permalink( $p ) : '';
		};
		wp_localize_script(
			'meit-search',
			'meitSearch',
			array(
				'index'    => esc_url_raw( rest_url( 'meit/v1/suche' ) ),
				'site'     => esc_url_raw( home_url( '/' ) ),
				'phone'    => meit_opt( 'phone' ),
				'tel'      => meit_phone_href(),
				'email'    => meit_opt( 'email' ),
				'chat'     => function_exists( 'meit_chat_active' ) && meit_chat_active(),
				'callback' => function_exists( 'meit_callback_active' ) && meit_callback_active(),
				'check'    => $page( 'it-sicherheitscheck' ),
				'notfall'  => $page( 'it-notfall' ),
				'contact'  => $page( 'contact' ),
				'icons'    => MEIT_URI . '/assets/icons/',
			)
		);
	},
	25
);

/**
 * Such-Dialog am Seitenende.
 */
add_action(
	'wp_footer',
	function () {
		?>
		<dialog class="meit-search" aria-label="<?php esc_attr_e( 'Schnellsuche', 'meit' ); ?>" data-meit-search>
			<form class="meit-search__form" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
				<span class="meit-search__icon" aria-hidden="true"><?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<label class="screen-reader-text" for="meit-search-input"><?php esc_html_e( 'Wonach suchen Sie?', 'meit' ); ?></label>
				<input id="meit-search-input" class="meit-search__input" type="search" name="s" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Suchen: Backup, Phishing, Drucker …', 'meit' ); ?>" role="combobox" aria-expanded="true" aria-controls="meit-search-results" aria-autocomplete="list">
				<button class="meit-search__close" type="button" data-search-close><span><?php esc_html_e( 'Esc', 'meit' ); ?></span><span class="screen-reader-text"><?php esc_html_e( 'Suche schließen', 'meit' ); ?></span></button>
			</form>
			<ul class="meit-search__results" id="meit-search-results" role="listbox" aria-label="<?php esc_attr_e( 'Ergebnisse', 'meit' ); ?>" data-lenis-prevent></ul>
			<p class="meit-search__foot" aria-hidden="true"><span><kbd>↑</kbd><kbd>↓</kbd> <?php esc_html_e( 'auswählen', 'meit' ); ?></span><span><kbd>↵</kbd> <?php esc_html_e( 'öffnen', 'meit' ); ?></span><span><kbd>Esc</kbd> <?php esc_html_e( 'schließen', 'meit' ); ?></span></p>
			<p class="screen-reader-text" role="status" aria-live="polite" data-search-status></p>
		</dialog>
		<?php
	},
	5
);

/* ---------- Ergebnisseite der normalen Suche (/?s=…) ---------- */

/**
 * Begriffe aus dem IT-Lexikon, die zur Suchanfrage passen – für den Kasten „Kurz erklärt“
 * über den Treffern. Genaue Treffer (Begriff oder andere Schreibweise) stehen vorn.
 *
 * @param string $query Suchanfrage.
 * @param int    $max   Höchstzahl.
 * @return array
 */
function meit_search_lexikon_hits( $query, $max = 2 ) {
	if ( ! function_exists( 'meit_lexikon_terms' ) || ! meit_lexikon_page() ) {
		return array();
	}
	$q = trim( meit_search_norm( $query ) );
	if ( mb_strlen( $q ) < 2 ) {
		return array();
	}
	$exact   = array();
	$partial = array();
	foreach ( meit_lexikon_terms() as $term ) {
		if ( '' === $term['short'] ) {
			continue;
		}
		$rank = 0;
		foreach ( array_merge( array( $term['title'] ), $term['also'] ) as $name ) {
			$n = trim( meit_search_norm( $name ) );
			if ( '' === $n ) {
				continue;
			}
			if ( $n === $q ) {
				$rank = 2;
				break;
			}
			// „passk“ findet „Passkey“; „was ist ein passkey“ findet ihn auch (nur als ganzes Wort).
			if ( mb_strlen( $q ) >= 3 && ( 0 === strpos( $n, $q ) || ( mb_strlen( $n ) >= 3 && preg_match( '/(^|[^a-z0-9])' . preg_quote( $n, '/' ) . '($|[^a-z0-9])/', $q ) ) ) ) {
				$rank = 1;
			}
		}
		if ( 2 === $rank ) {
			$exact[] = $term;
		} elseif ( 1 === $rank ) {
			$partial[] = $term;
		}
	}
	return array_slice( array_merge( $exact, $partial ), 0, max( 1, (int) $max ) );
}

/**
 * Bereich, Symbol und Kurztext eines Treffers.
 *
 * @param WP_Post $post Seite oder Artikel.
 * @return array kind, icon, text
 */
function meit_search_hit_meta( $post ) {
	$clean = function ( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	};
	if ( 'post' === $post->post_type ) {
		$cat = function_exists( 'meit_post_category' ) ? meit_post_category( $post ) : null;
		return array(
			/* translators: %s: Thema des Artikels */
			'kind' => $cat ? sprintf( __( 'Ratgeber · %s', 'meit' ), $cat->name ) : __( 'Ratgeber', 'meit' ),
			'icon' => 'graduation',
			'text' => $clean( get_the_excerpt( $post ) ),
		);
	}
	$catalog = function_exists( 'meit_service_catalog' ) ? meit_service_catalog() : array();
	$slug    = $post->post_name;
	$icon    = isset( $catalog[ $slug ] ) ? $catalog[ $slug ][1] : meit_page_icon( $post );
	$text    = (string) get_post_meta( $post->ID, '_meit_meta_desc', true );
	if ( '' === $text ) {
		$text = isset( $catalog[ $slug ] ) ? $catalog[ $slug ][2] : ( has_excerpt( $post ) ? get_the_excerpt( $post ) : '' );
	}
	$parent = 'page' === $post->post_type ? meit_breadcrumb_parent( $post ) : null;
	return array(
		'kind' => $parent && function_exists( 'meit_lexikon_link_title' ) ? meit_lexikon_link_title( $parent ) : __( 'Seite', 'meit' ),
		'icon' => $icon ? $icon : 'file-check',
		'text' => $clean( $text ),
	);
}

/**
 * Text sicher ausgeben und die gesuchten Wörter hervorheben.
 *
 * @param string $text  Text (ohne HTML).
 * @param string $query Suchanfrage.
 * @return string HTML
 */
function meit_search_mark( $text, $query ) {
	$words = array();
	foreach ( preg_split( '/\s+/u', trim( (string) $query ) ) as $word ) {
		if ( mb_strlen( $word ) >= 3 ) {
			$words[] = preg_quote( $word, '/' );
		}
	}
	$words = array_slice( array_unique( $words ), 0, 6 );
	if ( ! $words ) {
		return esc_html( $text );
	}
	$pieces = preg_split( '/(' . implode( '|', $words ) . ')/iu', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $pieces ) ) {
		return esc_html( $text );
	}
	$out = '';
	foreach ( $pieces as $i => $piece ) {
		$out .= ( $i % 2 ) ? '<mark>' . esc_html( $piece ) . '</mark>' : esc_html( $piece );
	}
	return $out;
}

/* ---------- Vorschläge auf der 404-Seite ---------- */

/**
 * Passende Seiten und Artikel zur aufgerufenen, nicht gefundenen Adresse.
 *
 * Die Wörter der Adresse (/leistungen/firewall-angebot/ → „leistungen“, „firewall“, „angebot“) werden mit
 * Adresse, Titel und Zwischenüberschriften aller Seiten und Ratgeber-Artikel verglichen – auch mit kleinem
 * Tippfehler. So landet niemand in der Sackgasse, wenn ein alter Link oder ein Verschreiber nicht mehr passt.
 *
 * @param int $max Höchstzahl.
 * @return array[] Je Vorschlag: title, url, kind, icon.
 */
function meit_404_suggestions( $max = 3 ) {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return array();
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = meit_search_norm( rawurldecode( $path ) );
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( strlen( $base ) > 1 && 0 === strpos( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	// Füllwörter und technische Reste, die nichts über das gesuchte Thema sagen.
	$stop  = array( 'www', 'html', 'htm', 'php', 'asp', 'aspx', 'index', 'home', 'seite', 'seiten', 'page', 'pages', 'und', 'oder', 'der', 'die', 'das', 'den', 'dem', 'ein', 'eine', 'fuer', 'mit', 'von', 'bei', 'zum', 'zur', 'the', 'and', 'for', 'category', 'kategorie', 'tag', 'author', 'feed', 'amp', 'content', 'uploads', 'themes', 'plugins', 'includes', 'admin', 'login', 'meit' );
	$words = array();
	foreach ( preg_split( '/[^a-z0-9]+/', $path, -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
		if ( strlen( $w ) >= 3 && ! ctype_digit( $w ) && ! in_array( $w, $stop, true ) ) {
			$words[ $w ] = true;
		}
	}
	$words = array_slice( array_keys( $words ), 0, 6 );
	if ( ! $words ) {
		return array();
	}

	$found = array();
	foreach ( meit_search_index() as $n => $item ) {
		if ( ! isset( $item['k'], $item['u'], $item['t'] ) || ! in_array( $item['k'], array( 'Seite', 'Ratgeber' ), true ) ) {
			continue;
		}
		$slug   = preg_split( '/[^a-z0-9]+/', meit_search_norm( (string) wp_parse_url( $item['u'], PHP_URL_PATH ) ), -1, PREG_SPLIT_NO_EMPTY );
		$title  = preg_split( '/[^a-z0-9]+/', meit_search_norm( $item['t'] ), -1, PREG_SPLIT_NO_EMPTY );
		$tokens = array_merge( $slug, $title );
		$more   = meit_search_norm( ( isset( $item['d'] ) ? $item['d'] : '' ) . ' ' . ( isset( $item['key'] ) ? $item['key'] : '' ) );
		$score  = 0;
		foreach ( $words as $w ) {
			$best = 0;
			foreach ( $tokens as $t ) {
				if ( $t === $w ) {
					$best = 4;
					break;
				}
				// Wortanfang („firewall“ ↔ „firewalls“, „backup“ ↔ „backups“) oder Teil eines zusammengesetzten Worts.
				if ( strlen( $w ) >= 4 && strlen( $t ) >= 4 && ( 0 === strpos( $t, $w ) || 0 === strpos( $w, $t ) ) ) {
					$best = max( $best, 3 );
				} elseif ( strlen( $w ) >= 5 && false !== strpos( $t, $w ) ) {
					$best = max( $best, 2 );
				} elseif ( strlen( $w ) >= 5 && abs( strlen( $t ) - strlen( $w ) ) <= 2 && levenshtein( $w, $t ) <= ( strlen( $w ) >= 8 ? 2 : 1 ) ) {
					// Tippfehler: ein vertauschter, fehlender oder falscher Buchstabe.
					$best = max( $best, 2 );
				}
			}
			if ( ! $best && strlen( $w ) >= 5 && false !== strpos( $more, $w ) ) {
				$best = 1;
			}
			$score += $best;
		}
		if ( $score >= 2 ) {
			$found[] = array(
				'score' => $score * 100 - $n, // bei gleicher Punktzahl gilt die Reihenfolge des Index (Menüseiten zuerst)
				'title' => $item['t'],
				'url'   => $item['u'],
				'kind'  => 'Ratgeber' === $item['k'] ? __( 'Ratgeber', 'meit' ) : __( 'Seite', 'meit' ),
				'icon'  => isset( $item['i'] ) ? $item['i'] : 'file-check',
			);
		}
	}
	usort(
		$found,
		function ( $a, $b ) {
			return $b['score'] - $a['score'];
		}
	);
	/**
	 * Vorschläge auf der 404-Seite anpassen oder abschalten (leere Liste).
	 *
	 * @param array[] $found Vorschläge, beste zuerst.
	 * @param string[] $words Ausgewertete Wörter der Adresse.
	 */
	return (array) apply_filters( 'meit_404_suggestions', array_slice( $found, 0, max( 0, (int) $max ) ), $words );
}
