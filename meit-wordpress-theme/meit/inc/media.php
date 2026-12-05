<?php
/**
 * Bilder des Themes (content/media): Verzeichnis, Suche in der Mediathek, Import.
 *
 * Die Bilder stammen von der bisherigen Website www.meit.at, sind als WebP optimiert
 * (max. 1600 px, sprechende Dateinamen) und haben beschreibende Alt-Texte (media.json).
 * Beim Import werden sie einmalig in die Mediathek übernommen und über den Schlüssel
 * (_meit_media_key) wiedergefunden – doppelte Uploads entstehen nicht.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Verzeichnis der Theme-Bilder.
 *
 * @return array key => [ file, alt, title, symbolbild, width, height ]
 */
function meit_media_manifest() {
	static $manifest = null;
	if ( null === $manifest ) {
		$file     = MEIT_DIR . '/content/media/media.json';
		$manifest = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$manifest = is_array( $manifest ) ? $manifest : array();
	}
	return $manifest;
}

/**
 * Anhang-ID eines Theme-Bilds (0, wenn noch nicht importiert).
 *
 * @param string $key Schlüssel aus media.json.
 * @return int
 */
function meit_media_id( $key ) {
	static $cache = array();
	if ( ! empty( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	// Nur Treffer zwischenspeichern: beim Import kommen Bilder während der Anfrage dazu.
	$ids           = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_meit_media_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$cache[ $key ] = $ids ? (int) $ids[0] : 0;
	return $cache[ $key ];
}

/**
 * URL eines Theme-Bilds (aus der Mediathek, sonst direkt aus dem Theme).
 *
 * @param string $key  Schlüssel.
 * @param string $size Bildgröße.
 * @return string
 */
function meit_media_url( $key, $size = 'large' ) {
	$id = meit_media_id( $key );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, $size );
		if ( $url ) {
			return $url;
		}
	}
	$manifest = meit_media_manifest();
	return isset( $manifest[ $key ] ) ? MEIT_URI . '/content/media/' . $manifest[ $key ]['file'] : '';
}

/**
 * Theme-Bilder in die Mediathek übernehmen (fehlende hochladen, Alt-Texte aktualisieren).
 *
 * @param bool $update_alt Alt-Text/Titel bestehender Theme-Bilder überschreiben.
 * @return array Protokoll.
 */
function meit_import_media( $update_alt = true ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$log   = array();
	$added = 0;
	foreach ( meit_media_manifest() as $key => $item ) {
		$id = meit_media_id( $key );
		if ( ! $id ) {
			$source = MEIT_DIR . '/content/media/' . $item['file'];
			if ( ! file_exists( $source ) ) {
				continue;
			}
			$tmp = wp_tempnam( $item['file'] );
			if ( ! $tmp || ! copy( $source, $tmp ) ) {
				$log[] = sprintf( '✗ Bild %s: konnte nicht kopiert werden.', $item['file'] );
				continue;
			}
			$id = media_handle_sideload(
				array(
					'name'     => $item['file'],
					'tmp_name' => $tmp,
				),
				0,
				$item['title'],
				// Eigene Adresse aus dem Dateinamen: verhindert, dass ein Bild die Adresse einer Seite belegt.
				array( 'post_name' => sanitize_title( pathinfo( $item['file'], PATHINFO_FILENAME ) ) )
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $tmp );
				$log[] = sprintf( '✗ Bild %s: %s', $item['file'], $id->get_error_message() );
				continue;
			}
			update_post_meta( $id, '_meit_media_key', $key );
			++$added;
			$update = true;
		} else {
			$update = $update_alt;
		}
		if ( $update ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $item['alt'] );
			wp_update_post(
				array(
					'ID'           => $id,
					'post_title'   => $item['title'],
					'post_content' => ! empty( $item['symbolbild'] ) ? 'Symbolbild.' : '',
				)
			);
		}
	}
	$log[] = sprintf( '✓ Bilder: %d neu in der Mediathek, %d insgesamt mit Alt-Text.', $added, count( meit_media_manifest() ) );
	return $log;
}

/**
 * Neue Unterformate von JPEG-Uploads als WebP speichern (kleiner, gleich scharf).
 * Greift nur, wenn der Server WebP schreiben kann.
 */
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/jpeg'] = 'image/webp';
		}
		return $formats;
	}
);

/*
 * Bilder im Inhalt liegen bei diesem Theme unter dem eigenen Seitenkopf – nie ganz oben. WordPress hält
 * sonst die ersten drei Inhaltsbilder für sichtbar: Sie laden sofort (kein lazy), das erste sogar mit
 * fetchpriority="high", und bremsen Schriften und Text des Seitenkopfs. Seiten ohne Theme-Kopf
 * (Vorlage „Landingpage“, Kopfbereich „Kein“) behalten die WordPress-Regel.
 */
add_filter(
	'wp_omit_loading_attr_threshold',
	function ( $threshold ) {
		if ( is_singular() && function_exists( 'meit_hero_style' ) && 'none' === meit_hero_style( get_queried_object_id() ) ) {
			return $threshold;
		}
		return 0;
	}
);
