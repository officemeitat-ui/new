<?php
/**
 * Importer: Design → ME-IT Inhalte.
 *
 * Legt alle Seiten der Website mit den bisherigen Adressen (Slugs) an bzw. aktualisiert sie,
 * setzt Seitenkopf- und SEO-Felder, baut die Menüs und stellt Rechtstexte auf die Vorlage
 * „Rechtstext“. Bestehender Inhalt wird nur überschrieben, wenn das ausdrücklich gewählt ist –
 * der alte Stand bleibt dann als Revision erhalten (Seite bearbeiten → Revisionen).
 *
 * Auch per WP-CLI: wp meit import [--overwrite] [--pages=edr-mdr-soc,contact] [--skip-menus] [--skip-media] [--impressum]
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
	return array( 'impressum', 'dsgvo', 'agb-unternehmen', 'agb-privatkunden' );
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
			$post = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $post && 'trash' !== $post->post_status ) {
				return $post;
			}
		}
		return null;
	}
	$post = get_page_by_path( $key, OBJECT, 'page' );
	return ( $post && 'trash' !== $post->post_status ) ? $post : null;
}

/**
 * Import ausführen.
 *
 * @param array $args overwrite (bool), pages (array|null), menus (bool), legal (bool), front (bool), meta (bool).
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
			'media'     => true,
			'impressum' => false,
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
						'post_content' => $content,
						'post_excerpt' => $def['excerpt'],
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
					'post_title'   => $def['title'],
					'post_name'    => '__front' === $key ? 'startseite' : $key,
					'post_content' => $content,
					'post_excerpt' => $def['excerpt'],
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
	}

	// Impressum-Entwurf nach österreichischem Recht (nur auf ausdrücklichen Wunsch).
	if ( $args['impressum'] ) {
		require_once MEIT_DIR . '/content/legal.php';
		$page    = get_page_by_path( 'impressum', OBJECT, 'page' );
		$content = meit_content_impressum();
		if ( $page ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => $content,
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
					'post_content' => $content,
				)
			);
			$log[] = '✓ impressum: als Entwurf angelegt (nicht veröffentlicht) – bitte prüfen und veröffentlichen.';
		}
	}

	if ( $args['legal'] ) {
		foreach ( meit_legal_slugs() as $slug ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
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
			$page = get_page_by_path( $entry['slug'], OBJECT, 'page' );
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
		'footer' => 'ME-IT Leistungen',
		'legal'  => 'ME-IT Rechtliches',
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
				'media'     => ! empty( $_POST['meit_media'] ),
				'impressum' => ! empty( $_POST['meit_impressum'] ),
			)
		);
	}
	$defs = meit_import_definitions();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ME-IT Inhalte einrichten', 'meit' ); ?></h1>
		<p style="max-width:760px"><?php esc_html_e( 'Legt alle Seiten der Website mit den bisherigen Adressen an, setzt Seitenkopf und SEO-Felder und baut die Menüs. Die Inhalte bestehen aus normalen Blöcken und lassen sich danach frei im Editor bearbeiten. Rechtstexte (Impressum, Datenschutz, AGB) werden nur überschrieben, wenn Sie das unten ausdrücklich wählen.', 'meit' ); ?></p>
		<p style="max-width:760px"><strong><?php esc_html_e( 'Empfehlung:', 'meit' ); ?></strong> <?php esc_html_e( 'Zuerst auf einer Kopie der Website (Staging) testen und vorher eine Sicherung machen.', 'meit' ); ?></p>

		<?php if ( $log ) : ?>
			<div class="notice notice-success"><p><strong><?php esc_html_e( 'Ergebnis', 'meit' ); ?></strong></p><ul style="list-style:none;margin-left:0">
				<?php foreach ( $log as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'meit_import', 'meit_import_nonce' ); ?>
			<h2><?php esc_html_e( 'Seiten', 'meit' ); ?></h2>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th style="width:2rem"></th><th><?php esc_html_e( 'Seite', 'meit' ); ?></th><th><?php esc_html_e( 'Adresse', 'meit' ); ?></th><th><?php esc_html_e( 'Status', 'meit' ); ?></th></tr></thead>
				<tbody>
				<?php
				foreach ( $defs as $key => $def ) :
					$page  = meit_import_find_page( $key );
					$value = '__front' === $key ? 'front' : $key;
					?>
					<tr>
						<td><input type="checkbox" name="meit_pages[]" value="<?php echo esc_attr( $value ); ?>" checked></td>
						<td><strong><?php echo esc_html( $def['title'] ); ?></strong><?php echo 'edr-mdr-soc' === $key ? ' <span style="color:#007a87;font-weight:600">(neu)</span>' : ''; ?></td>
						<td><code><?php echo esc_html( '__front' === $key ? '/' : '/' . $key . '/' ); ?></code></td>
						<td>
							<?php if ( $page ) : ?>
								<?php
								/* translators: %d: ID */
								printf( esc_html__( 'vorhanden (ID %d)', 'meit' ), (int) $page->ID );
								?>
								– <a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank"><?php esc_html_e( 'ansehen', 'meit' ); ?></a>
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
			<p><label><input type="checkbox" name="meit_legal" value="1" checked> <?php esc_html_e( 'Impressum, Datenschutz und AGB auf die Vorlage „Rechtstext“ stellen (Inhalt bleibt unverändert)', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_front" value="1" checked> <?php esc_html_e( 'Startseite als statische Seite festlegen', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_media" value="1" checked> <?php esc_html_e( 'Optimierte Bilder (WebP, mit Alt-Texten) in die Mediathek übernehmen und als Beitragsbilder setzen', 'meit' ); ?></label></p>
			<p><label><input type="checkbox" name="meit_impressum" value="1"> <?php esc_html_e( 'Impressum durch den neuen Entwurf nach österreichischem Recht ersetzen (alter Stand bleibt als Revision; vorher Firmendaten im Customizer prüfen)', 'meit' ); ?></label></p>
			<?php submit_button( __( 'Inhalte einrichten', 'meit' ) ); ?>
		</form>
	</div>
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
					'media'     => ! isset( $assoc['skip-media'] ),
					'impressum' => isset( $assoc['impressum'] ),
				)
			);
			foreach ( $log as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'ME-IT Inhalte eingerichtet.' );
		}
	);
}
