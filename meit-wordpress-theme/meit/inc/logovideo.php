<?php
/**
 * Logo-Video (Block meit/logo-video): das animierte ME-IT-Logo aus der Mediathek.
 *
 * Auf der bisherigen meit.at lief neben „Unsere Leistungen“ ein kurzes Video, in dem sich das Logo
 * aufbaut. Dieser Block zeigt es wieder:
 * - Quelle: Customizer → „ME-IT SEO & Effekte“ → „Logo-Video“. Ist dort nichts gewählt, nimmt der
 *   Block das neueste Video der Mediathek, dessen Titel oder Dateiname „logo“ oder „Log-Animation“
 *   enthält (so wird das Video der alten Startseite bzw. ME-IT_Log_Animation.mp4 ohne weiteres
 *   Zutun gefunden). Filter: meit_logo_video_url.
 * - Geladen wird erst, wenn der Block ins Bild kommt (preload="none"), ohne Ton, auch am Handy.
 *   Es spielt einmal und bleibt am Ende auf dem fertigen Logo stehen; kommt der Block später
 *   wieder ins Bild, spielt es noch einmal. Mit „Endlos wiederholen“ läuft es in Schleife und
 *   bekommt einen Pause-Knopf.
 * - Bei „Animationen aus“, „Bewegung reduzieren“, „Datensparen“, ohne JavaScript oder ohne
 *   Video steht das Logo als Bild da. Nichts fehlt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse des Logo-Videos ('' = keins gefunden).
 *
 * @return string
 */
function meit_logo_video_url() {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$url = '';
	$id  = (int) meit_opt( 'logo_video' );
	if ( ! $id ) {
		$id = (int) get_transient( 'meit_logo_video_auto' );
		if ( ! $id ) {
			$id     = -1;
			$videos = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'post_mime_type' => 'video',
					'posts_per_page' => 50,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			// Titel oder Dateiname mit „logo“ bzw. „Log-Animation“ (z. B. ME-IT_Log_Animation.mp4).
			foreach ( $videos as $vid ) {
				$name = get_the_title( $vid ) . ' ' . wp_basename( (string) get_attached_file( $vid ) );
				if ( preg_match( '/logo|log[\s_-]*anim/i', $name ) ) {
					$id = (int) $vid;
					break;
				}
			}
			set_transient( 'meit_logo_video_auto', $id, 12 * HOUR_IN_SECONDS );
		}
	}
	if ( $id > 0 && 0 === strpos( (string) get_post_mime_type( $id ), 'video/' ) ) {
		$url = (string) wp_get_attachment_url( $id );
	}
	$url = (string) apply_filters( 'meit_logo_video_url', $url );
	return $url;
}

// Neue oder gelöschte Videos: automatische Suche beim nächsten Aufruf neu machen.
add_action(
	'add_attachment',
	function () {
		delete_transient( 'meit_logo_video_auto' );
	}
);
add_action(
	'delete_attachment',
	function () {
		delete_transient( 'meit_logo_video_auto' );
	}
);

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-logovideo',
			MEIT_URI . '/assets/js/logovideo.js',
			array(),
			meit_asset_version( 'assets/js/logovideo.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/logo-video',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'loop'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'frame' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => 'meit_render_logo_video',
			)
		);
	}
);

/**
 * Block meit/logo-video.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_logo_video( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'loop'  => false,
			'frame' => true,
		)
	);
	$url   = meit_logo_video_url();
	$still = MEIT_URI . '/assets/img/me-it-logo-800.png';
	$alt   = __( 'ME-IT Logo: sicher | innovativ | persönlich', 'meit' );
	$loop  = ! empty( $a['loop'] );

	if ( $url && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-logovideo' );
	}

	$cls = 'meit-logovideo' . ( ! empty( $a['frame'] ) ? ' meit-logovideo--frame' : '' ) . ( $url ? '' : ' is-still' );
	$out = '<figure class="' . esc_attr( $cls ) . '"' . ( $url ? ' data-logo-video' . ( $loop ? ' data-loop' : '' ) : '' ) . '>';
	// 2x-Variante aus dem Original (1000 px) für scharfe Darstellung auf Handy, Tablet und Retina-Bildschirmen.
	$still2 = MEIT_URI . '/assets/img/me-it-logo.png';
	$out .= '<img class="meit-logovideo__still" src="' . esc_url( $still ) . '" srcset="' . esc_url( $still ) . ' 1x, ' . esc_url( $still2 ) . ' 2x" width="800" height="586" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
	if ( $url ) {
		$out .= '<video class="meit-logovideo__video" data-logo-src="' . esc_url( $url ) . '" muted playsinline preload="none" disablepictureinpicture aria-hidden="true" tabindex="-1"' . ( $loop ? ' loop' : '' ) . '></video>';
		if ( $loop ) {
			$out .= '<button type="button" class="meit-logovideo__toggle" aria-pressed="false" hidden>' . esc_html__( 'Animation anhalten', 'meit' ) . '</button>';
		}
	}
	$out .= '</figure>';
	return $out;
}
