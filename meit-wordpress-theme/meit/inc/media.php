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
 * Ist das Bild ein Schaubild mit eigener Schrift (media.json: "grafik": true)?
 *
 * Schaubilder stehen im Kopf eines Ratgeber-Artikels rechts neben dem Text statt dahinter –
 * sonst liest man ihre Schrift durch die Überschrift mit. Eigene Bilder lassen sich über den
 * Filter meit_media_is_graphic genauso kennzeichnen.
 *
 * @param int $attachment_id Anhang-ID.
 * @return bool
 */
function meit_media_is_graphic( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	$key           = $attachment_id ? (string) get_post_meta( $attachment_id, '_meit_media_key', true ) : '';
	$manifest      = meit_media_manifest();
	$is_graphic    = '' !== $key && ! empty( $manifest[ $key ]['grafik'] );
	return (bool) apply_filters( 'meit_media_is_graphic', $is_graphic, $attachment_id );
}

/**
 * Ausschnitt eines Schaubilds für kleine Vorschaubilder (Artikelkarten, Suchtreffer).
 *
 * Schaubilder sind für den Artikelkopf gezeichnet: der Inhalt steht rechts, links bleibt Platz für
 * die Überschrift. In einer Karte wäre er winzig – dort wird deshalb auf den Inhalt herangezoomt.
 * media.json: "karte": [links %, oben %, Breite %]; der Ausschnitt hat immer das Seitenverhältnis 3:2.
 * Eigene Bilder lassen sich über den Filter meit_media_card_crop genauso einstellen.
 *
 * @param int $attachment_id Anhang-ID.
 * @return array|null x, y, w (Anteile 0–1) und ar (Breite : Höhe des Bilds) oder null.
 */
function meit_media_card_crop( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	$key           = $attachment_id ? (string) get_post_meta( $attachment_id, '_meit_media_key', true ) : '';
	$manifest      = meit_media_manifest();
	$crop          = '' !== $key && isset( $manifest[ $key ]['karte'] ) ? $manifest[ $key ]['karte'] : null;
	$crop          = apply_filters( 'meit_media_card_crop', $crop, $attachment_id );
	$meta          = $attachment_id ? wp_get_attachment_metadata( $attachment_id ) : array();
	if ( ! is_array( $crop ) || 3 !== count( $crop ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return null;
	}
	list( $x, $y, $w ) = array_map( 'floatval', array_values( $crop ) );
	$ar                = (float) $meta['width'] / (float) $meta['height'];
	$h                 = $w * $ar * 2 / 3;
	if ( $w < 10 || $x < 0 || $y < 0 || $x + $w > 100.01 || $y + $h > 100.01 ) {
		return null;
	}
	return array(
		'x'  => round( $x / 100, 4 ),
		'y'  => round( $y / 100, 4 ),
		'w'  => round( $w / 100, 4 ),
		'ar' => round( $ar, 4 ),
	);
}

/**
 * Vorschaubild eines Artikels für Karten und Listen – Schaubilder herangezoomt (siehe meit_media_card_crop).
 *
 * @param WP_Post|int $post  Artikel.
 * @param string      $class Klasse der Hülle.
 * @param array       $o     size (Bildgröße), sizes, sizes_zoom (sizes-Angabe für den Ausschnitt), loading, tag.
 * @return string HTML oder ''.
 */
function meit_post_thumb( $post, $class, $o = array() ) {
	$o  = wp_parse_args(
		$o,
		array(
			'size'       => 'meit-card',
			'sizes'      => '(min-width: 56.25em) 33vw, 100vw',
			'sizes_zoom' => '(min-width: 56.25em) 60vw, 180vw',
			'loading'    => 'lazy',
			'tag'        => 'div',
		)
	);
	$id = (int) get_post_thumbnail_id( $post );
	if ( ! $id ) {
		return '';
	}
	$crop  = meit_media_card_crop( $id );
	$style = '';
	if ( $crop ) {
		$class .= ' is-zoom';
		$style  = sprintf( ' style="--zx:%s;--zy:%s;--zw:%s;--zar:%s"', $crop['x'], $crop['y'], $crop['w'], $crop['ar'] );
	}
	$img = wp_get_attachment_image(
		$id,
		// Der Ausschnitt braucht das ganze Bild im ursprünglichen Seitenverhältnis (nicht den Karten-Zuschnitt).
		$crop ? 'large' : $o['size'],
		false,
		array(
			'alt'     => '',
			'loading' => $o['loading'],
			'sizes'   => $crop ? $o['sizes_zoom'] : $o['sizes'],
		)
	);
	$tag = 'span' === $o['tag'] ? 'span' : 'div';
	return $img ? sprintf( '<%1$s class="%2$s"%3$s aria-hidden="true">%4$s</%1$s>', $tag, esc_attr( $class ), $style, $img ) : '';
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
 * Ein Theme-Bild neu in die Mediathek übernehmen.
 *
 * @param string $key  Schlüssel aus media.json.
 * @param array  $item Eintrag aus media.json.
 * @return int|WP_Error Anhang-ID, 0 wenn die Datei im Theme fehlt.
 */
function meit_media_add( $key, $item ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$source = MEIT_DIR . '/content/media/' . $item['file'];
	if ( ! file_exists( $source ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $item['file'] );
	if ( ! $tmp || ! copy( $source, $tmp ) ) {
		return new WP_Error( 'meit_media_copy', 'konnte nicht kopiert werden.' );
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
		return $id;
	}
	update_post_meta( $id, '_meit_media_key', $key );
	return (int) $id;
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

	$log      = array();
	$added    = 0;
	$upgraded = 0;
	foreach ( meit_media_manifest() as $key => $item ) {
		$id = meit_media_id( $key );
		if ( ! $id ) {
			$id = meit_media_add( $key, $item );
			if ( is_wp_error( $id ) ) {
				$log[] = sprintf( '✗ Bild %s: %s', $item['file'], $id->get_error_message() );
				continue;
			}
			if ( ! $id ) {
				continue;
			}
			++$added;
			$update = true;
		} else {
			$update = $update_alt;
			if ( meit_media_upgrade_file( $id, $item ) ) {
				++$upgraded;
			}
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
	if ( $upgraded ) {
		$log[] = sprintf( '✓ Bilder: %d in höherer Auflösung ersetzt (gleicher Dateiname, Unterformate neu erzeugt).', $upgraded );
	}
	return $log;
}

/**
 * Theme-Bild in der Mediathek durch die größere Fassung aus dem Theme ersetzen.
 *
 * Nur wenn es eindeutig die ältere Fassung desselben Theme-Bilds ist: gleicher Dateiname (ggf. mit
 * WordPress-Zähler -1, -2 …), gleiches Seitenverhältnis und kleiner als die Fassung im Theme. Ein in
 * der Mediathek selbst ausgetauschtes Bild bleibt unberührt. Der Dateiname bleibt gleich, die
 * Unterformate werden neu erzeugt; Verweise in Seiten funktionieren weiter.
 *
 * @param int   $id   Anhang-ID.
 * @param array $item Eintrag aus media.json.
 * @return bool Ersetzt.
 */
function meit_media_upgrade_file( $id, $item ) {
	if ( empty( $item['width'] ) || empty( $item['height'] ) ) {
		return false;
	}
	$meta   = wp_get_attachment_metadata( $id );
	$file   = get_attached_file( $id );
	$source = MEIT_DIR . '/content/media/' . $item['file'];
	if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) || ! $file || ! file_exists( $file ) || ! file_exists( $source ) ) {
		return false;
	}
	if ( (int) $item['width'] <= (int) $meta['width'] ) {
		return false;
	}
	if ( preg_replace( '/-\d+(\.[a-z0-9]+)$/i', '$1', wp_basename( $file ) ) !== $item['file'] && wp_basename( $file ) !== $item['file'] ) {
		return false;
	}
	$ratio_old = $meta['width'] / $meta['height'];
	$ratio_new = $item['width'] / $item['height'];
	if ( abs( $ratio_old / $ratio_new - 1 ) > 0.01 ) {
		return false;
	}
	if ( ! wp_is_writable( dirname( $file ) ) || ! copy( $source, $file ) ) {
		return false;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return true;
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

/*
 * Karten „Für wen wir arbeiten“ (Gruppe mit Klasse meit-spot): Das Bild füllt eine hohe, schmale
 * Karte (object-fit: cover). Der Browser wählt aus srcset aber nach der Breite der Karte und lädt so
 * eine zu kleine Variante (z. B. 1024 px breit, 349 px hoch für eine 558 px hohe Karte) – das Bild
 * wird hochgezogen und unscharf. Hier bekommt das Bild die Originaldatei ohne srcset. Gilt auch für
 * bereits angelegte Seiten, ohne neuen Import.
 */
add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		$cls = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		if ( ! preg_match( '/(^|\s)meit-spot(\s|$)/', $cls ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( ! $tags->next_tag( 'img' ) ) {
			return $html;
		}
		$img_cls = (string) $tags->get_attribute( 'class' );
		if ( ! preg_match( '/wp-image-(\d+)/', $img_cls, $m ) ) {
			return $html;
		}
		$full = wp_get_attachment_image_src( (int) $m[1], 'full' );
		if ( ! $full ) {
			return $html;
		}
		$foto = meit_foto_karte( (int) $m[1] ); // echtes Foto statt des mitgelieferten Bilds (inc/fotos.php)
		if ( $foto ) {
			$full = $foto;
			$tags->set_attribute( 'alt', $foto[3] );
		}
		$tags->set_attribute( 'src', $full[0] );
		$tags->set_attribute( 'width', (string) $full[1] );
		$tags->set_attribute( 'height', (string) $full[2] );
		$tags->remove_attribute( 'srcset' );
		$tags->remove_attribute( 'sizes' );
		$tags->add_class( 'meit-spot__img' );
		return $tags->get_updated_html();
	},
	10,
	2
);
add_filter(
	'wp_img_tag_add_srcset_and_sizes_attr',
	function ( $add, $image ) {
		return false !== strpos( $image, 'meit-spot__img' ) ? false : $add;
	},
	10,
	2
);
