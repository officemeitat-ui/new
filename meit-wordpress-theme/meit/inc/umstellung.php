<?php
/**
 * Einmalige Umstellung von der früheren Website (2.57.0), damit nach dem Hochladen nichts von Hand zu tun bleibt.
 *
 * - DSGVO und AGB: gleicher Wortlaut ohne die Bausteine des früheren Themes (content/recht/).
 * - Impressum: Entwurf nach österreichischem Recht mit den Firmendaten aus dem Customizer.
 * - Logo-Video ohne Wasserzeichen.
 *
 * Läuft nur für Administratoren. Texte, die seither geändert wurden, bleiben stehen; die alte Fassung
 * liegt als Revision bei der Seite.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nur Buchstaben und Ziffern – zum Vergleichen ohne Formatierung, Umbrüche und Bausteine.
 *
 * @param string $html Text oder HTML.
 * @return string
 */
function meit_umstellung_kern( $html ) {
	$html = preg_replace( '#<(script|style)\b.*?</\1>#si', '', (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return mb_strtolower( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', $text ) );
}

/**
 * Steht auf der Seite noch derselbe Wortlaut wie in der neuen Fassung?
 *
 * @param string $alt Bisheriger Inhalt.
 * @param string $neu Neue Fassung.
 * @return bool
 */
function meit_umstellung_gleich( $alt, $neu ) {
	$kern = meit_umstellung_kern( $alt );
	$sum  = 0;
	foreach ( parse_blocks( $neu ) as $i => $block ) {
		$html = serialize_block( $block );
		$text = meit_umstellung_kern( $html );
		$sum += strlen( $text );
		// Der Kopf ist neu geordnet, die Überschriften sind in der DSGVO neu nummeriert, 8.2 hat einen neuen Link.
		if ( 0 === $i || '' === $text || false !== strpos( $html, 'meit.at/dsgvo' ) ) {
			continue;
		}
		$text = 'core/heading' === $block['blockName'] ? ltrim( $text, '0123456789' ) : $text;
		if ( false === strpos( $kern, $text ) ) {
			return false;
		}
	}
	// Deutlich mehr Text als erwartet: Jemand hat etwas ergänzt.
	return strlen( $kern ) - $sum < 700;
}

/**
 * Inhalt einer Seite ersetzen und die alte Fassung aufheben.
 *
 * @param WP_Post $page Seite.
 * @param string  $neu  Neuer Inhalt.
 * @return bool
 */
function meit_umstellung_ersetzen( $page, $neu ) {
	if ( wp_revisions_enabled( $page ) ) {
		wp_save_post_revision( $page->ID );
	} else {
		$kopie = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => wp_slash( $page->post_title . ' (alte Fassung)' ),
				'post_content' => wp_slash( $page->post_content ),
			)
		);
		if ( ! $kopie || is_wp_error( $kopie ) ) {
			return false;
		}
	}
	$id = wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $neu ),
		),
		true
	);
	return $id && ! is_wp_error( $id );
}

/**
 * Umstellung ausführen (einmal).
 */
function meit_umstellung() {
	if ( get_option( 'meit_umstellung' ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) ) {
		return;
	}
	// Sofort merken: Bricht etwas ab, soll es nicht bei jedem Aufruf wieder anlaufen.
	update_option( 'meit_umstellung', MEIT_VERSION, false );
	$ok    = array();
	$offen = array();

	require_once MEIT_DIR . '/content/helpers.php';
	require_once MEIT_DIR . '/content/legal.php';
	foreach ( array( 'impressum', 'dsgvo', 'agb-unternehmen', 'agb-privatkunden' ) as $slug ) {
		$page = meit_find_page( $slug );
		// Nur Seiten, in denen noch Bausteine des früheren Themes stecken.
		if ( ! $page || ! preg_match( '/data-colibri-|\bh-section\b|\bh-row-container\b|wp:extendstudio\//i', $page->post_content ) ) {
			continue;
		}
		$neu = 'impressum' === $slug ? meit_content_impressum() : (string) file_get_contents( MEIT_DIR . '/content/recht/' . $slug . '.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Datei des Themes.
		if ( '' === trim( $neu ) || ( 'impressum' !== $slug && ! meit_umstellung_gleich( $page->post_content, $neu ) && ! meit_umstellung_gleich( do_shortcode( do_blocks( $page->post_content ) ), $neu ) ) || ! meit_umstellung_ersetzen( $page, $neu ) ) {
			$offen[] = $page->post_title;
			continue;
		}
		$ok[] = $page->post_title;
	}

	// Logo-Video: nur wenn gerade die Fassung mit Wasserzeichen läuft.
	if ( false !== stripos( meit_logo_video_url(), 'hailuo' ) ) {
		$id = meit_media_add(
			'logo-animation',
			array(
				'file'  => 'me-it-logo-animation.mp4',
				'title' => 'ME-IT Logo-Animation',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			set_theme_mod( 'meit_logo_video', (int) $id );
			$ok[] = __( 'Logo-Video ohne Wasserzeichen', 'meit' );
		} else {
			$offen[] = __( 'Logo-Video', 'meit' );
		}
	}
	update_option( 'meit_umstellung_log', array( $ok, $offen ), false );
}
add_action( 'admin_init', 'meit_umstellung', 20 );

// Einmal zeigen, was gemacht wurde.
add_action(
	'admin_notices',
	function () {
		$log = get_option( 'meit_umstellung_log' );
		if ( ! is_array( $log ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_option( 'meit_umstellung_log' );
		if ( $log[0] ) {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'ME-IT: Umstellung erledigt.', 'meit' ) . '</strong> ' . esc_html( implode( ', ', $log[0] ) ) . '. ' . esc_html__( 'Die alten Texte liegen bei der jeweiligen Seite unter „Revisionen“.', 'meit' ) . '</p></div>';
		}
		if ( $log[1] ) {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' . esc_html__( 'ME-IT: Nicht verändert:', 'meit' ) . '</strong> ' . esc_html( implode( ', ', $log[1] ) ) . '. ' . esc_html__( 'Der Text weicht von der erwarteten Fassung ab. Bitte selbst ansehen.', 'meit' ) . '</p></div>';
		}
	}
);
