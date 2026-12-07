<?php
/**
 * Brücke zu All in One SEO (AIOSEO).
 *
 * Ist AIOSEO aktiv, gibt das Theme selbst keine Titel, Beschreibungen und Social-Media-Vorschauen aus.
 * Damit die Texte aus „ME-IT: Seitenkopf & SEO“ (SEO-Titel, Meta-Beschreibung) trotzdem bei Google
 * ankommen, reicht diese Brücke sie an AIOSEO weiter – aber nur, wo in AIOSEO für die Seite nichts
 * Eigenes eingetragen ist. Eigene AIOSEO-Texte haben immer Vorrang.
 *
 * „Eigenes“ heißt: In der AIOSEO-Tabelle steht für die Seite ein Text ohne Platzhalter wie #post_title.
 * Lässt sich die Tabelle nicht lesen, ändert die Brücke nichts.
 * Abschalten: Customizer → ME-IT SEO & Effekte, oder Filter `meit_aioseo_bridge` (false).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brücke aktiv?
 *
 * @return bool
 */
function meit_aioseo_bridge_active() {
	return defined( 'AIOSEO_VERSION' ) && (bool) apply_filters( 'meit_aioseo_bridge', (bool) meit_opt( 'aioseo_bridge' ) );
}

/**
 * Seite, um die es gerade geht (Einzelseite/Beitrag oder die Ratgeber-Übersicht).
 *
 * @return int 0, wenn nicht zutreffend.
 */
function meit_aioseo_current_id() {
	if ( is_paged() ) {
		return 0;
	}
	if ( is_singular() ) {
		return (int) get_queried_object_id();
	}
	if ( is_home() && ! is_front_page() ) {
		return (int) get_option( 'page_for_posts' );
	}
	return 0;
}

/**
 * Gespeicherte AIOSEO-Werte einer Seite.
 *
 * @param int $post_id Seite.
 * @return array|null Zeile (Spalte => Wert), leeres Array ohne Eintrag, null wenn nicht lesbar.
 */
function meit_aioseo_row( $post_id ) {
	static $cache = array();
	if ( array_key_exists( $post_id, $cache ) ) {
		return $cache[ $post_id ];
	}
	global $wpdb;
	$table    = $wpdb->prefix . 'aioseo_posts';
	$suppress = $wpdb->suppress_errors( true );
	$wpdb->last_error = '';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d LIMIT 1", $post_id ), ARRAY_A );
	$error = $wpdb->last_error;
	$wpdb->suppress_errors( $suppress );
	$cache[ $post_id ] = $error ? null : ( is_array( $row ) ? $row : array() );
	return $cache[ $post_id ];
}

/**
 * Steht in AIOSEO ein eigener Text (nicht leer, keine reine Vorlage mit Platzhaltern)?
 *
 * @param array|null $row  AIOSEO-Zeile.
 * @param string     $col  Spalte.
 * @param array      $tags Platzhalter, die auf die Standard-Vorlage hinweisen.
 * @return bool|null null, wenn unbekannt (Tabelle nicht lesbar).
 */
function meit_aioseo_has_custom( $row, $col, $tags ) {
	if ( null === $row ) {
		return null;
	}
	$value = isset( $row[ $col ] ) ? trim( (string) $row[ $col ] ) : '';
	if ( '' === $value ) {
		return false;
	}
	foreach ( $tags as $tag ) {
		if ( false !== strpos( $value, $tag ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Text aus dem Theme für eine Seite, falls AIOSEO dafür nichts Eigenes hat.
 *
 * @param string       $kind 'title' oder 'description'.
 * @param string|array $cols AIOSEO-Spalte(n), deren eigener Wert Vorrang hat.
 * @return string Leer, wenn AIOSEO seinen Wert behalten soll.
 */
function meit_aioseo_theme_value( $kind, $cols ) {
	if ( ! meit_aioseo_bridge_active() ) {
		return '';
	}
	$id = meit_aioseo_current_id();
	if ( ! $id ) {
		return '';
	}
	$meta  = 'title' === $kind ? '_meit_seo_title' : '_meit_meta_desc';
	$value = trim( wp_strip_all_tags( (string) get_post_meta( $id, $meta, true ) ) );
	if ( '' === $value ) {
		return '';
	}
	$tags   = 'title' === $kind ? array( '#post_title', '#site_title', '#separator' ) : array( '#post_excerpt', '#post_content', '#tagline', '#post_title' );
	$row = meit_aioseo_row( $id );
	foreach ( (array) $cols as $col ) {
		if ( false !== meit_aioseo_has_custom( $row, $col, $tags ) ) {
			// Eigener AIOSEO-Text (true) oder Tabelle nicht lesbar (null): nichts ändern.
			return '';
		}
	}
	$value = preg_replace( '/\s+/', ' ', $value );
	return 'title' === $kind ? $value : meit_shorten_description( $value );
}

add_filter(
	'aioseo_title',
	function ( $title ) {
		$theme = meit_aioseo_theme_value( 'title', 'title' );
		return $theme ? $theme : $title;
	},
	20
);

add_filter(
	'aioseo_description',
	function ( $description ) {
		$theme = meit_aioseo_theme_value( 'description', 'description' );
		return $theme ? $theme : $description;
	},
	20
);

// Social-Media-Vorschau (Facebook, LinkedIn, WhatsApp …): gleiche Texte, sofern dort nichts Eigenes steht.
add_filter(
	'aioseo_facebook_tags',
	function ( $tags ) {
		if ( ! is_array( $tags ) ) {
			return $tags;
		}
		// Ohne eigenen Social-Text nimmt AIOSEO den eigenen SEO-Text – der hat dann ebenfalls Vorrang.
		$title = meit_aioseo_theme_value( 'title', array( 'og_title', 'title' ) );
		$desc  = meit_aioseo_theme_value( 'description', array( 'og_description', 'description' ) );
		if ( $title && array_key_exists( 'og:title', $tags ) ) {
			$tags['og:title'] = $title;
		}
		if ( $desc && array_key_exists( 'og:description', $tags ) ) {
			$tags['og:description'] = $desc;
		}
		return $tags;
	},
	20
);

add_filter(
	'aioseo_twitter_tags',
	function ( $tags ) {
		if ( ! is_array( $tags ) ) {
			return $tags;
		}
		// Übernimmt AIOSEO für X/Twitter die Facebook-Texte, zählen deren eigene Werte.
		$row     = meit_aioseo_current_id() ? meit_aioseo_row( meit_aioseo_current_id() ) : null;
		$use_og  = is_array( $row ) && ! empty( $row['twitter_use_og'] );
		$title   = meit_aioseo_theme_value( 'title', array( $use_og ? 'og_title' : 'twitter_title', 'title' ) );
		$desc    = meit_aioseo_theme_value( 'description', array( $use_og ? 'og_description' : 'twitter_description', 'description' ) );
		if ( $title && array_key_exists( 'twitter:title', $tags ) ) {
			$tags['twitter:title'] = $title;
		}
		if ( $desc && array_key_exists( 'twitter:description', $tags ) ) {
			$tags['twitter:description'] = $desc;
		}
		return $tags;
	},
	20
);
