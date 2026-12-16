<?php
/**
 * Importer: Design → ME-IT Inhalte.
 *
 * Legt alle Seiten der Website mit den bisherigen Adressen (Slugs) an bzw. aktualisiert sie,
 * setzt Seitenkopf- und SEO-Felder, baut die Menüs und stellt Rechtstexte auf die Vorlage
 * „Rechtstext“. Bestehender Inhalt wird nur überschrieben, wenn das ausdrücklich gewählt ist –
 * der alte Stand bleibt dann als Revision erhalten (Seite bearbeiten → Revisionen).
 *
 * Ratgeber-Artikel (Beiträge) werden als Entwurf angelegt, außer „sofort veröffentlichen“ ist gewählt.
 *
 * Auch per WP-CLI: wp meit import [--overwrite] [--pages=edr-mdr-soc,contact] [--skip-menus] [--skip-media]
 *                  [--posts|--skip-posts] [--publish-posts] [--overwrite-posts] [--impressum]
 *                  [--glossary|--skip-glossary] [--overwrite-glossary]
 * (Mit --pages werden Artikel nur zusammen mit --posts angelegt, Lexikon-Begriffe nur mit
 * --glossary oder wenn it-lexikon unter den Seiten ist.)
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rechtstexte: Inhalt wird nie angefasst, nur die Vorlage gesetzt.
 *
 * @return string[]
 */
function meit_legal_slugs() {
	return array( 'impressum', 'dsgvo', 'cookie-richtlinie', 'agb-unternehmen', 'agb-privatkunden' );
}

/**
 * Seiten-Definitionen laden.
 *
 * @return array
 */
function meit_import_definitions() {
	require_once MEIT_DIR . '/content/pages.php';
	return meit_content_pages();
}

/**
 * Bestehende Seite zu einer Definition finden.
 *
 * @param string $key Slug oder "__front".
 * @return WP_Post|null
 */
function meit_import_find_page( $key ) {
	if ( '__front' === $key ) {
		$front = (int) get_option( 'page_on_front' );
		if ( 'page' === get_option( 'show_on_front' ) && $front ) {
			$post = get_post( $front );
			if ( $post && 'trash' !== $post->post_status ) {
				return $post;
			}
		}
		foreach ( array( 'startseite', 'home' ) as $slug ) {
			$post = meit_find_page( $slug );
			if ( $post && 'trash' !== $post->post_status ) {
				return $post;
			}
		}
		return null;
	}
	$post = meit_find_page( $key );
	return ( $post && 'trash' !== $post->post_status ) ? $post : null;
}

/**
 * Import ausführen.
 *
 * @param array $args overwrite (bool), pages (array|null), menus (bool), legal (bool), front (bool), meta (bool),
 *                    media (bool), posts (bool), publish_posts (bool), overwrite_posts (bool), impressum (bool).
 * @return array Protokoll (Zeilen).
 */
function meit_run_import( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'overwrite' => false,
			'pages'     => null,
			'menus'     => true,
			'legal'     => true,
			'front'     => true,
			'meta'      => true,
			'media'         => true,
			'posts'         => true,
			'publish_posts' => false,
			// Bearbeitete Artikel nie versehentlich überschreiben: eigener Schalter.
			'overwrite_posts' => false,
			'impressum'     => false,
			// IT-Lexikon: fehlende Begriffe anlegen; vorhandene nur mit eigenem Schalter überschreiben.
			'glossary'           => true,
			'overwrite_glossary' => false,
		)
	);
	$log  = array();
	$home = untrailingslashit( home_url() );

	// Bilder zuerst, damit die Seiteninhalte sie einbinden können.
	if ( $args['media'] ) {
		$log = array_merge( $log, meit_import_media() );
	}
	$defs = meit_import_definitions();

	foreach ( $defs as $key => $def ) {
		if ( is_array( $args['pages'] ) && ! in_array( $key, $args['pages'], true ) ) {
			continue;
		}
		$content  = str_replace( '{{home}}', $home, $def['content'] );
		$existing = meit_import_find_page( $key );
		$label    = '__front' === $key ? 'Startseite' : $key;

		if ( $existing ) {
			if ( ! $args['overwrite'] ) {
				$log[] = sprintf( '• %s: vorhanden (ID %d) – Inhalt nicht verändert.', $label, $existing->ID );
				$id    = $existing->ID;
			} else {
				$id    = wp_update_post(
					array(
						'ID'           => $existing->ID,
						'post_content' => wp_slash( $content ),
						'post_excerpt' => wp_slash( $def['excerpt'] ),
					),
					true
				);
				$log[] = is_wp_error( $id )
					? sprintf( '✗ %s: Fehler – %s', $label, $id->get_error_message() )
					: sprintf( '✓ %s: Inhalt aktualisiert (ID %d, alter Stand als Revision gesichert).', $label, $existing->ID );
			}
		} else {
			$id    = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => wp_slash( $def['title'] ),
					'post_name'    => '__front' === $key ? 'startseite' : $key,
					'post_content' => wp_slash( $content ),
					'post_excerpt' => wp_slash( $def['excerpt'] ),
				),
				true
			);
			$log[] = is_wp_error( $id )
				? sprintf( '✗ %s: Fehler – %s', $label, $id->get_error_message() )
				: sprintf( '✓ %s: neu angelegt (ID %d).', $label, $id );
		}

		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}

		// Felder setzen: bei neuen/überschriebenen Seiten immer, sonst nur leere Felder füllen.
		if ( $args['meta'] ) {
			$force = ! $existing || $args['overwrite'];
			foreach ( $def['meta'] as $meta_key => $value ) {
				$value = str_replace( '{{home}}', $home, $value );
				if ( $force || '' === (string) get_post_meta( $id, $meta_key, true ) ) {
					update_post_meta( $id, $meta_key, $value );
				}
			}
			if ( $force ) {
				update_post_meta( $id, '_wp_page_template', 'default' );
			}
		}

		// Beitragsbild = Hintergrund im Seitenkopf (mit langsamem Zoom).
		if ( ! empty( $def['image'] ) ) {
			$thumb = meit_media_id( $def['image'] );
			if ( $thumb && ( ! $existing || $args['overwrite'] || ! has_post_thumbnail( $id ) ) ) {
				set_post_thumbnail( $id, $thumb );
			}
		}

		if ( '__front' === $key && $args['front'] && ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== (int) $id ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $id );
			$log[] = '✓ Startseite als statische Seite festgelegt.';
		}

		// Ratgeber = Beitragsseite, aber nur, wenn noch keine andere festgelegt ist.
		if ( 'ratgeber' === $key && $args['front'] ) {
			$blog = (int) get_option( 'page_for_posts' );
			if ( ! $blog ) {
				update_option( 'page_for_posts', (int) $id );
				$log[] = '✓ ratgeber: als Beitragsseite (Blog) festgelegt.';
			} elseif ( $blog !== (int) $id ) {
				$log[] = sprintf( '• ratgeber: Beitragsseite ist bereits „%s“ – nicht geändert (Einstellungen → Lesen).', get_the_title( $blog ) );
			}
		}
	}

	if ( $args['posts'] ) {
		$log = array_merge( $log, meit_import_posts( $args['overwrite_posts'], $args['publish_posts'], $home ) );
	}

	if ( $args['glossary'] && function_exists( 'meit_lexikon_terms' ) ) {
		$log = array_merge( $log, meit_import_glossary( $args['overwrite_glossary'] ) );
	}

	// Impressum-Entwurf nach österreichischem Recht (nur auf ausdrücklichen Wunsch).
	if ( $args['impressum'] ) {
		require_once MEIT_DIR . '/content/legal.php';
		$page    = meit_find_page( 'impressum' );
		$content = meit_content_impressum();
		if ( $page ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => wp_slash( $content ),
				)
			);
			$log[] = sprintf( '✓ impressum: Entwurf eingesetzt (ID %d, alter Stand als Revision gesichert) – bitte prüfen.', $page->ID );
		} else {
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => 'Impressum',
					'post_name'    => 'impressum',
					'post_content' => wp_slash( $content ),
				)
			);
			$log[] = '✓ impressum: als Entwurf angelegt (nicht veröffentlicht) – bitte prüfen und veröffentlichen.';
		}
	}

	if ( $args['legal'] ) {
		foreach ( meit_legal_slugs() as $slug ) {
			$page = meit_find_page( $slug );
			if ( $page ) {
				update_post_meta( $page->ID, '_wp_page_template', 'page-templates/template-legal.php' );
				$log[] = sprintf( '✓ %s: Vorlage „Rechtstext“ gesetzt.', $slug );
			} else {
				$log[] = sprintf( '• %s: nicht vorhanden – bitte Rechtstext selbst anlegen.', $slug );
			}
		}
	}

	if ( $args['menus'] ) {
		$log = array_merge( $log, meit_import_menus() );
	}

	return $log;
}

/**
 * Begriffe für das IT-Lexikon anlegen (vorhandene bleiben unverändert, außer $overwrite).
 *
 * @param bool $overwrite Vorhandene Begriffe mit dem Startbestand überschreiben.
 * @return array Protokoll.
 */
function meit_import_glossary( $overwrite = false ) {
	require_once MEIT_DIR . '/content/glossary.php';
	$new  = 0;
	$upd  = 0;
	$kept = 0;
	foreach ( meit_content_glossary() as $slug => $def ) {
		$found    = get_posts(
			array(
				'post_type'        => MEIT_LEX_TYPE,
				'name'             => $slug,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'trash' ),
				'posts_per_page'   => 1,
				'suppress_filters' => true,
			)
		);
		$existing = $found ? $found[0] : null;
		if ( $existing && ( ! $overwrite || 'trash' === $existing->post_status ) ) {
			++$kept;
			continue;
		}
		$link = 0;
		if ( ! empty( $def['link'] ) ) {
			if ( 0 === strpos( $def['link'], 'post:' ) ) {
				$posts = get_posts(
					array(
						'post_type'      => 'post',
						'name'           => substr( $def['link'], 5 ),
						'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
						'posts_per_page' => 1,
					)
				);
				$link  = $posts ? (int) $posts[0]->ID : 0;
			} else {
				$page = meit_find_page( $def['link'] );
				$link = $page ? (int) $page->ID : 0;
			}
		}
		$data = array(
			'post_type'    => MEIT_LEX_TYPE,
			'post_status'  => 'publish',
			'post_title'   => wp_slash( $def['title'] ),
			'post_name'    => $slug,
			'post_excerpt' => wp_slash( $def['short'] ),
			'post_content' => wp_slash( $def['text'] ),
			'meta_input'   => array(
				'_meit_term_also' => $def['also'],
				'_meit_term_link' => $link,
			),
		);
		// Sehr häufige Wörter („Cloud“) stehen im Lexikon, bekommen im Fließtext aber kein Erklär-Kästchen.
		if ( isset( $def['tip'] ) && false === $def['tip'] ) {
			$data['meta_input']['_meit_term_notip'] = '1';
		}
		if ( $existing ) {
			$data['ID'] = $existing->ID;
			$id         = wp_update_post( $data, true );
			$upd       += is_wp_error( $id ) ? 0 : 1;
		} else {
			$id   = wp_insert_post( $data, true );
			$new += is_wp_error( $id ) ? 0 : 1;
		}
	}
	if ( function_exists( 'meit_lexikon_flush' ) ) {
		meit_lexikon_flush();
	}
	return array(
		sprintf( '✓ IT-Lexikon: %1$d Begriffe angelegt, %2$d aktualisiert, %3$d vorhanden und unverändert – Begriffe bearbeiten unter „IT-Lexikon“.', $new, $upd, $kept ),
	);
}

/**
 * Ratgeber-Artikel anlegen bzw. aktualisieren.
 *
 * @param bool   $overwrite Vorhandene Artikel überschreiben.
 * @param bool   $publish   Sofort veröffentlichen (sonst Entwurf).
 * @param string $home      Website-Adresse ohne Schrägstrich.
 * @return array Protokoll.
 */
function meit_import_posts( $overwrite, $publish, $home ) {
	require_once MEIT_DIR . '/content/posts.php';
	$log    = array();
	$ids    = array();
	$author = get_current_user_id();
	if ( ! $author ) {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		$author = $admins ? (int) $admins[0] : 0;
	}
	$n = 0;
	foreach ( meit_content_posts() as $slug => $def ) {
		$found    = get_posts(
			array(
				'post_type'      => 'post',
				'name'           => $slug,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 1,
			)
		);
		$existing = $found ? $found[0] : null;

		$cat = term_exists( $def['category'][1], 'category' );
		if ( ! $cat ) {
			$cat = wp_insert_term( $def['category'][0], 'category', array( 'slug' => $def['category'][1] ) );
		}
		$cat_id  = ( $cat && ! is_wp_error( $cat ) ) ? (int) ( is_array( $cat ) ? $cat['term_id'] : $cat ) : 0;
		$content = str_replace( '{{home}}', $home, $def['content'] );
		// {{post:slug}} vorläufig als Sprungmarke speichern: Ohne das Recht „unfiltered_html“
		// (WP-CLI ohne --user, Multisite) hielte der HTML-Filter „post:“ für ein Protokoll und striche es.
		$content = preg_replace( '/\{\{post:([a-z0-9-]+)\}\}/', '#meit-post--$1', $content );

		if ( $existing && ! $overwrite ) {
			$log[]        = sprintf( '• Ratgeber %s: vorhanden (ID %d) – nicht verändert.', $slug, $existing->ID );
			$ids[ $slug ] = $existing->ID;
			continue;
		}
		$data = array(
			'post_type'     => 'post',
			'post_title'    => wp_slash( $def['title'] ),
			'post_name'     => $slug,
			'post_content'  => wp_slash( $content ),
			'post_excerpt'  => wp_slash( $def['excerpt'] ),
			'post_category' => $cat_id ? array( $cat_id ) : array(),
		);
		if ( $existing ) {
			$data['ID'] = $existing->ID;
			$id         = wp_update_post( $data, true );
		} else {
			$data['post_status'] = $publish ? 'publish' : 'draft';
			$data['post_author'] = $author;
			if ( $publish ) {
				// Reihenfolge wie in content/posts.php (neueste zuerst).
				$data['post_date'] = wp_date( 'Y-m-d H:i:s', time() - 60 * $n );
			}
			$id = wp_insert_post( $data, true );
		}
		++$n;
		if ( is_wp_error( $id ) || ! $id ) {
			$log[] = sprintf( '✗ Ratgeber %s: Fehler – %s', $slug, is_wp_error( $id ) ? $id->get_error_message() : '?' );
			continue;
		}
		$ids[ $slug ] = (int) $id;
		foreach ( $def['meta'] as $meta_key => $value ) {
			update_post_meta( $id, $meta_key, str_replace( '{{home}}', $home, $value ) );
		}
		$thumb = ! empty( $def['image'] ) ? meit_media_id( $def['image'] ) : 0;
		if ( $thumb ) {
			set_post_thumbnail( $id, $thumb );
		}
		if ( $existing ) {
			$log[] = sprintf( '✓ Ratgeber %s: aktualisiert (ID %d, alter Stand als Revision gesichert).', $slug, $id );
		} else {
			$log[] = $publish
				? sprintf( '✓ Ratgeber %s: veröffentlicht (ID %d).', $slug, $id )
				: sprintf( '✓ Ratgeber %s: als Entwurf angelegt (ID %d) – bitte prüfen und veröffentlichen.', $slug, $id );
		}
	}

	// Verweise zwischen Artikeln ({{post:slug}}) auflösen – auch für Entwürfe die spätere Adresse.
	$link = function ( $id ) {
		$p = get_post( $id );
		if ( ! $p ) {
			return home_url( '/' );
		}
		if ( 'publish' !== $p->post_status ) {
			$p              = clone $p;
			$p->post_status = 'publish';
		}
		return get_permalink( $p );
	};
	foreach ( $ids as $id ) {
		$content = (string) get_post_field( 'post_content', $id, 'raw' );
		if ( false === strpos( $content, '#meit-post--' ) ) {
			continue;
		}
		$content = preg_replace_callback(
			'/#meit-post--([a-z0-9-]+)/',
			function ( $m ) use ( $ids, $link ) {
				return isset( $ids[ $m[1] ] ) ? $link( $ids[ $m[1] ] ) : home_url( '/' );
			},
			$content
		);
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $content ),
			)
		);
	}
	return $log;
}

/**
 * Menü leeren oder anlegen.
 *
 * @param string $name Name.
 * @return int Menü-ID.
 */
function meit_import_menu_reset( $name ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $item ) {
			wp_delete_post( $item->ID, true );
		}
		return (int) $menu->term_id;
	}
	$id = wp_create_nav_menu( $name );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/**
 * Menüpunkte rekursiv anlegen.
 *
 * @param int   $menu_id Menü.
 * @param array $items   Struktur.
 * @param int   $parent  Eltern-Menüpunkt.
 */
function meit_import_menu_items( $menu_id, $items, $parent = 0 ) {
	$position = 0;
	foreach ( $items as $entry ) {
		$data = array(
			'menu-item-title'       => $entry['title'],
			'menu-item-status'      => 'publish',
			'menu-item-parent-id'   => $parent,
			'menu-item-position'    => ++$position,
			'menu-item-classes'     => isset( $entry['classes'] ) ? $entry['classes'] : '',
			'menu-item-description' => isset( $entry['desc'] ) ? $entry['desc'] : '',
		);
		if ( ! empty( $entry['slug'] ) ) {
			$page = meit_find_page( $entry['slug'] );
			if ( ! $page || 'publish' !== $page->post_status ) {
				continue;
			}
			$data['menu-item-type']      = 'post_type';
			$data['menu-item-object']    = 'page';
			$data['menu-item-object-id'] = $page->ID;
		} else {
			$data['menu-item-type'] = 'custom';
			$data['menu-item-url']  = isset( $entry['url'] ) ? $entry['url'] : '#';
		}
		$item_id = wp_update_nav_menu_item( $menu_id, 0, $data );
		if ( ! is_wp_error( $item_id ) && ! empty( $entry['children'] ) ) {
			meit_import_menu_items( $menu_id, $entry['children'], $item_id );
		}
	}
}

/**
 * Menüs anlegen und zuweisen.
 *
 * @return array Protokoll.
 */
function meit_import_menus() {
	$log       = array();
	$locations = get_theme_mod( 'nav_menu_locations', array() );

	$main = meit_import_menu_reset( 'ME-IT Hauptmenü' );
	if ( $main ) {
		meit_import_menu_items( $main, meit_menu_structure() );
		$locations['primary'] = $main;
		$log[]                = '✓ Hauptmenü „ME-IT Hauptmenü“ angelegt und zugewiesen.';
	}
	foreach ( array(
		'footer'       => 'ME-IT Leistungen',
		'footer_tools' => 'ME-IT Selbst testen & Wissen',
		'legal'        => 'ME-IT Rechtliches',
	) as $loc => $name ) {
		$id = meit_import_menu_reset( $name );
		if ( $id ) {
			meit_import_menu_items( $id, meit_footer_structure( $loc ) );
			$locations[ $loc ] = $id;
			$log[]             = sprintf( '✓ Menü „%s“ angelegt und zugewiesen.', $name );
		}
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	return $log;
}

/**
 * Stand einer vorhandenen Seite gegenüber dem Inhalt dieser Theme-Version.
 *
 * @param WP_Post $page    Vorhandene Seite.
 * @param string  $content Neuer Inhalt (mit eingesetzter Adresse).
 * @return string 'current' (entspricht dieser Version), 'theme' (Theme-Inhalt, aber anderer Stand) oder 'old' (kein Theme-Inhalt).
 */
function meit_import_page_state( $page, $content ) {
	$norm = function ( $s ) {
		return trim( preg_replace( '/\s+/', ' ', (string) $s ) );
	};
	if ( $norm( $page->post_content ) === $norm( $content ) ) {
		return 'current';
	}
	if ( false !== strpos( $page->post_content, 'is-style-section' ) || false !== strpos( $page->post_content, '<!-- wp:meit/' ) ) {
		return 'theme';
	}
	return 'old';
}

/**
 * Einmalige Reparatur (ab 2.35.1): Bis 2.35.0 hat WordPress beim Import die Hervorhebung
 * (<em>…</em>) aus den Überschriften im Seitenkopf entfernt. Steht in einer Seite noch genau
 * dieser bereinigte Text, kommt die Fassung mit Hervorhebung zurück. Selbst geänderte
 * Überschriften bleiben unberührt.
 *
 * @return int Anzahl reparierter Seiten.
 */
function meit_import_repair_hero_titles() {
	$fixed = 0;
	$plain = function ( $s ) {
		$s = html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $s ) );
	};
	foreach ( meit_import_definitions() as $key => $def ) {
		$want = isset( $def['meta']['_meit_hero_title'] ) ? (string) $def['meta']['_meit_hero_title'] : '';
		if ( '' === $want || $want === wp_strip_all_tags( $want ) ) {
			continue;
		}
		$page = meit_import_find_page( $key );
		if ( ! $page ) {
			continue;
		}
		$have = (string) get_post_meta( $page->ID, '_meit_hero_title', true );
		if ( '' !== $have && $have === wp_strip_all_tags( $have ) && $plain( $have ) === $plain( $want ) ) {
			update_post_meta( $page->ID, '_meit_hero_title', $want );
			++$fixed;
		}
	}
	return $fixed;
}

add_action(
	'admin_init',
	function () {
		if ( get_option( 'meit_repair_hero_em' ) || ! current_user_can( 'edit_pages' ) || wp_doing_ajax() ) {
			return;
		}
		update_option( 'meit_repair_hero_em', MEIT_VERSION, false );
		meit_import_repair_hero_titles();
	}
);

/* ---------- Admin-Seite ---------- */

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'ME-IT Inhalte', 'meit' ), __( 'ME-IT Inhalte', 'meit' ), 'edit_theme_options', 'meit-import', 'meit_render_import_page' );
	}
);

/**
 * Admin-Seite ausgeben.
 */
function meit_render_import_page() {
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Keine Berechtigung.', 'meit' ) );
	}
	$log = array();
	if ( isset( $_POST['meit_import_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['meit_import_nonce'] ), 'meit_import' ) ) {
		$pages = isset( $_POST['meit_pages'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['meit_pages'] ) ) : array();
		$pages = array_map(
			function ( $p ) {
				return 'front' === $p ? '__front' : $p;
			},
			$pages
		);
		$log   = meit_run_import(
			array(
				'overwrite' => ! empty( $_POST['meit_overwrite'] ),
				'pages'     => $pages,
				'menus'     => ! empty( $_POST['meit_menus'] ),
				'legal'     => ! empty( $_POST['meit_legal'] ),
				'front'     => ! empty( $_POST['meit_front'] ),
				'meta'      => true,
				'media'         => ! empty( $_POST['meit_media'] ),
				'posts'         => ! empty( $_POST['meit_posts'] ),
				'publish_posts' => ! empty( $_POST['meit_publish_posts'] ),
				'overwrite_posts' => ! empty( $_POST['meit_overwrite_posts'] ),
				'impressum'     => ! empty( $_POST['meit_impressum'] ),
				'glossary'      => ! empty( $_POST['meit_glossary'] ),
				'overwrite_glossary' => ! empty( $_POST['meit_overwrite_glossary'] ),
			)
		);
	}
	$defs   = meit_import_definitions();
	$home   = untrailingslashit( home_url() );
	$states = array();
	foreach ( $defs as $key => $def ) {
		$page = meit_import_find_page( $key );
		if ( $page ) {
			$states[ $key ] = array(
				'page'  => $page,
				'state' => meit_import_page_state( $page, str_replace( '{{home}}', $home, $def['content'] ) ),
			);
		}
	}
	$outdated = array_filter(
		$states,
		function ( $s ) {
			return 'current' !== $s['state'];
		}
	);
	$skipped  = array_filter(
		$log,
		function ( $line ) {
			return false !== strpos( $line, 'Inhalt nicht verändert' );
		}
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ME-IT Inhalte einrichten', 'meit' ); ?></h1>
		<p style="max-width:760px"><?php esc_html_e( 'Legt alle Seiten der Website mit den bisherigen Adressen an, setzt Seitenkopf und SEO-Felder und baut die Menüs. Die Inhalte bestehen aus normalen Blöcken und lassen sich danach frei im Editor bearbeiten. Rechtstexte (Impressum, Datenschutz, AGB) werden nur überschrieben, wenn Sie das unten ausdrücklich wählen.', 'meit' ); ?></p>
		<p style="max-width:760px"><strong><?php esc_html_e( 'Empfehlung:', 'meit' ); ?></strong> <?php esc_html_e( 'Zuerst auf einer Kopie der Website (Staging) testen und vorher eine Sicherung machen.', 'meit' ); ?></p>
		<p style="max-width:760px"><?php esc_html_e( 'Impressum, Datenschutzerklärung und AGB bleiben beim Einrichten unverändert. Ob sie zum neuen Theme passen, zeigt eine eigene Seite:', 'meit' ); ?> <a href="<?php echo esc_url( admin_url( 'themes.php?page=meit-rechtscheck' ) ); ?>"><?php esc_html_e( 'Rechtstexte prüfen', 'meit' ); ?></a></p>

		<?php if ( $log ) : ?>
			<div class="notice notice-success"><p><strong><?php esc_html_e( 'Ergebnis', 'meit' ); ?></strong></p><ul style="list-style:none;margin-left:0">
				<?php foreach ( $log as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>

		<?php if ( $skipped ) : ?>
			<div class="notice notice-warning"><p><strong><?php esc_html_e( 'Achtung: Bei vorhandenen Seiten wurde der Inhalt nicht ersetzt – dort steht noch der alte Text.', 'meit' ); ?></strong><br>
			<?php esc_html_e( 'Damit diese Seiten das neue Design bekommen: unten nur diese Seiten anhaken, „Vorhandene Seiten mit dem neuen Inhalt überschreiben“ wählen und noch einmal „Inhalte einrichten“ klicken. Der alte Inhalt bleibt als Revision erhalten.', 'meit' ); ?></p></div>
		<?php elseif ( $outdated && ! $log ) : ?>
			<div class="notice notice-info"><p>
				<?php
				printf(
					/* translators: %d: Anzahl Seiten */
					esc_html( _n( '%d vorhandene Seite hat nicht den Inhalt dieser Theme-Version (siehe Spalte „Status“).', '%d vorhandene Seiten haben nicht den Inhalt dieser Theme-Version (siehe Spalte „Status“).', count( $outdated ), 'meit' ) ),
					count( $outdated )
				);
				?>
				<?php esc_html_e( 'Neuer Inhalt kommt nur mit dem Häkchen „Vorhandene Seiten mit dem neuen Inhalt überschreiben“. Tipp: Mit „nur nicht aktuelle“ werden genau diese Seiten ausgewählt. Seiten, die Sie selbst bearbeitet haben, besser abwählen.', 'meit' ); ?>
			</p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'meit_import', 'meit_import_nonce' ); ?>
			<h2><?php esc_html_e( 'Seiten', 'meit' ); ?></h2>
			<p class="meit-import-select"><?php esc_html_e( 'Auswählen:', 'meit' ); ?>
				<a href="#" data-sel="all"><?php esc_html_e( 'alle', 'meit' ); ?></a> ·
				<a href="#" data-sel="outdated"><?php esc_html_e( 'nur nicht aktuelle', 'meit' ); ?></a> ·
				<a href="#" data-sel="none"><?php esc_html_e( 'keine', 'meit' ); ?></a>
			</p>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th style="width:2rem"></th><th><?php esc_html_e( 'Seite', 'meit' ); ?></th><th><?php esc_html_e( 'Adresse', 'meit' ); ?></th><th><?php esc_html_e( 'Status', 'meit' ); ?></th></tr></thead>
				<tbody>
				<?php
				foreach ( $defs as $key => $def ) :
					$page  = isset( $states[ $key ] ) ? $states[ $key ]['page'] : null;
					$state = isset( $states[ $key ] ) ? $states[ $key ]['state'] : 'missing';
					$value = '__front' === $key ? 'front' : $key;
					?>
					<tr>
						<td><input type="checkbox" name="meit_pages[]" value="<?php echo esc_attr( $value ); ?>" data-state="<?php echo esc_attr( $state ); ?>" checked></td>
						<td><strong><?php echo esc_html( $def['title'] ); ?></strong><?php echo 'edr-mdr-soc' === $key ? ' <span style="color:#007a87;font-weight:600">(neu)</span>' : ''; ?></td>
						<td><code><?php echo esc_html( '__front' === $key ? '/' : '/' . $key . '/' ); ?></code></td>
						<td>
							<?php if ( $page ) : ?>
								<?php
								/* translators: %d: ID */
								printf( esc_html__( 'vorhanden (ID %d)', 'meit' ), (int) $page->ID );
								?>
								– <a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank"><?php esc_html_e( 'ansehen', 'meit' ); ?></a><br>
								<?php if ( 'current' === $state ) : ?>
									<span style="color:#008a20">✓ <?php esc_html_e( 'aktuell', 'meit' ); ?></span>
								<?php elseif ( 'theme' === $state ) : ?>
									<span style="color:#996800">● <?php esc_html_e( 'älterer Stand oder selbst bearbeitet', 'meit' ); ?></span>
								<?php else : ?>
									<span style="color:#d63638;font-weight:600">● <?php esc_html_e( 'alter Inhalt – nur mit „überschreiben“ ersetzt', 'meit' ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								<em><?php esc_html_e( 'fehlt – wird angelegt', 'meit' ); ?></em>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Optionen', 'meit' ); ?></h2>
			<p><label><input type="checkbox" name="meit_overwrite" value="1"> <?php esc_html_e( 'Vorhandene Seiten mit dem neuen Inhalt überschreiben (alter Inhalt bleibt als Revision erhalten)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_menus" value="1" checked> <?php esc_html_e( 'Hauptmenü (Mega-Menü) und Fußzeilen-Menüs anlegen und zuweisen', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_legal" value="1" checked> <?php esc_html_e( 'Impressum, Datenschutz, Cookie-Richtlinie und AGB auf die Vorlage „Rechtstext“ stellen (Inhalt bleibt unverändert)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_front" value="1" checked> <?php esc_html_e( 'Startseite als statische Seite festlegen', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_media" value="1" checked> <?php esc_html_e( 'Optimierte Bilder (WebP, mit Alt-Texten) in die Mediathek übernehmen und als Beitragsbilder setzen – liefert das Theme ein Bild in höherer Auflösung, wird die ältere Fassung in der Mediathek ersetzt (gleicher Dateiname)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_posts" value="1" checked> <?php esc_html_e( 'Ratgeber-Artikel (Phishing, 3-2-1-Backup, Microsoft 365 absichern & sichern, Zwei-Faktor-Anmeldung, IT-Betreuer finden, IT-Offboarding, Windows 10 nach dem Support-Ende, CEO-Fraud & Rechnungsbetrug, Windows Server 2016: Support-Ende, IT-Jahrescheck, Videoüberwachung: was erlaubt ist) als Entwurf anlegen – vorhandene Artikel bleiben unverändert; bitte lesen und dann veröffentlichen', 'meit' ); ?></label></p>
			<p style="margin-left:1.6rem"><label><input type="checkbox" name="meit_publish_posts" value="1"> <?php esc_html_e( 'Ratgeber-Artikel sofort veröffentlichen statt als Entwurf', 'meit' ); ?></label></p>
			<p style="margin-left:1.6rem"><label><input type="checkbox" name="meit_overwrite_posts" value="1"> <?php esc_html_e( 'Vorhandene Ratgeber-Artikel mit dem neuen Text überschreiben (alter Stand bleibt als Revision; nur wenn Sie die Artikel nicht selbst geändert haben)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_glossary" value="1" checked> <?php
			require_once MEIT_DIR . '/content/glossary.php';
			/* translators: %d: Anzahl der Begriffe */
			echo esc_html( sprintf( __( 'IT-Lexikon: %d fertige Begriffe anlegen (Phishing, EDR, NIS2, DMARC, Passkey, ESU, CAL, 3-2-1-Regel, Air Gap …) – vorhandene Begriffe bleiben unverändert, neue kommen dazu', 'meit' ), count( meit_content_glossary() ) ) );
			?></label></p>
			<p style="margin-left:1.6rem"><label><input type="checkbox" name="meit_overwrite_glossary" value="1"> <?php esc_html_e( 'Vorhandene Begriffe mit dem neuen Text überschreiben (nur wenn Sie die Begriffe nicht selbst geändert haben; Begriffe im Papierkorb bleiben dort)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_impressum" value="1"> <?php esc_html_e( 'Impressum durch den neuen Entwurf nach österreichischem Recht ersetzen (alter Stand bleibt als Revision; vorher Firmendaten im Customizer prüfen)', 'meit' ); ?></label></p>
			<?php submit_button( __( 'Inhalte einrichten', 'meit' ) ); ?>
		</form>
	</div>
	<script>
	( function () {
		document.querySelectorAll( '.meit-import-select a' ).forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var sel = a.getAttribute( 'data-sel' );
				document.querySelectorAll( 'input[name="meit_pages[]"]' ).forEach( function ( box ) {
					var st = box.getAttribute( 'data-state' );
					box.checked = 'all' === sel || ( 'outdated' === sel && 'current' !== st );
				} );
			} );
		} );
	} )();
	</script>
	<?php
}

/* ---------- WP-CLI ---------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'meit import',
		function ( $args, $assoc ) {
			$pages = isset( $assoc['pages'] ) ? array_map(
				function ( $p ) {
					$p = trim( $p );
					return 'front' === $p ? '__front' : $p;
				},
				explode( ',', $assoc['pages'] )
			) : null;
			$log   = meit_run_import(
				array(
					'overwrite' => isset( $assoc['overwrite'] ),
					'pages'     => $pages,
					'menus'     => ! isset( $assoc['skip-menus'] ),
					'media'         => ! isset( $assoc['skip-media'] ),
					'posts'           => ! isset( $assoc['skip-posts'] ) && ( null === $pages || isset( $assoc['posts'] ) ),
					'publish_posts'   => isset( $assoc['publish-posts'] ),
					'overwrite_posts' => isset( $assoc['overwrite-posts'] ),
					'impressum'     => isset( $assoc['impressum'] ),
					'glossary'           => ! isset( $assoc['skip-glossary'] ) && ( null === $pages || isset( $assoc['glossary'] ) || in_array( 'it-lexikon', $pages, true ) ),
					'overwrite_glossary' => isset( $assoc['overwrite-glossary'] ),
				)
			);
			foreach ( $log as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'ME-IT Inhalte eingerichtet.' );
		},
		array(
			'shortdesc' => 'Spielt die Inhalte des ME-IT-Themes ein: Seiten, Menüs, Bilder, Ratgeber-Artikel und IT-Lexikon. Vorhandenes bleibt ohne --overwrite… unverändert.',
			'synopsis'  => array(
				array(
					'type'        => 'assoc',
					'name'        => 'pages',
					'optional'    => true,
					'description' => 'Nur diese Seiten einspielen: Kurzadressen mit Komma getrennt, „front“ für die Startseite. Ohne Angabe: alle.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'overwrite',
					'optional'    => true,
					'description' => 'Vorhandene Seiten mit dem Stand des Themes überschreiben (eigene Änderungen an diesen Seiten gehen verloren).',
				),
				array(
					'type'        => 'flag',
					'name'        => 'skip-menus',
					'optional'    => true,
					'description' => 'Menüs nicht anlegen oder zuweisen.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'skip-media',
					'optional'    => true,
					'description' => 'Mitgelieferte Bilder nicht in die Mediathek laden.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'posts',
					'optional'    => true,
					'description' => 'Ratgeber-Artikel auch dann einspielen, wenn mit --pages nur einzelne Seiten gewählt sind.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'skip-posts',
					'optional'    => true,
					'description' => 'Keine Ratgeber-Artikel einspielen.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'publish-posts',
					'optional'    => true,
					'description' => 'Neue Ratgeber-Artikel sofort veröffentlichen statt als Entwurf anzulegen.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'overwrite-posts',
					'optional'    => true,
					'description' => 'Vorhandene Ratgeber-Artikel mit dem Stand des Themes überschreiben.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'glossary',
					'optional'    => true,
					'description' => 'IT-Lexikon auch dann einspielen, wenn mit --pages nur einzelne Seiten gewählt sind.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'skip-glossary',
					'optional'    => true,
					'description' => 'Keine Lexikon-Begriffe einspielen.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'overwrite-glossary',
					'optional'    => true,
					'description' => 'Vorhandene Lexikon-Begriffe mit dem neuen Text überschreiben.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'impressum',
					'optional'    => true,
					'description' => 'Impressum-Entwurf nach österreichischem Recht einsetzen. Achtung: ersetzt den Text einer vorhandenen Impressum-Seite (der alte Stand bleibt als Revision erhalten); ohne vorhandene Seite entsteht ein Entwurf.',
				),
			),
			'longdesc'  => "## BEISPIELE\n\n    # Nach einem Theme-Update: neue Seiten, Artikel und Begriffe ergänzen, Menüs nicht anfassen\n    wp meit import --skip-menus --publish-posts\n\n    # Nur eine Seite neu einspielen\n    wp meit import --pages=it-notfall --overwrite --skip-menus",
		)
	);
}
