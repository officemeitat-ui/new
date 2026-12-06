<?php
/**
 * Block „Einzugsgebiet-Karte“ (meit/einzugsgebiet).
 *
 * Gezeichnete Karte (SVG) mit den Orten im Einzugsgebiet nach echten Koordinaten,
 * Entfernungsringen um Hallein, der Salzach und Linien, die sich beim Hineinscrollen zeichnen.
 * Daneben eine Liste mit der Luftlinie zu jedem Ort – lesbar für Besucher, Screenreader und Google.
 * Keine externen Dienste, keine Cookies.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Orte mit Koordinaten (Ortszentrum, gerundet). Mit dem Filter „meit_area_places“ erweiterbar.
 *
 * @return array name => [ Breite, Länge ]
 */
function meit_area_places() {
	return apply_filters(
		'meit_area_places',
		array(
			'Hallein'          => array( 47.6833, 13.0969 ),
			'Oberalm'          => array( 47.7008, 13.1019 ),
			'Puch bei Hallein' => array( 47.7167, 13.0917 ),
			'Adnet'            => array( 47.6967, 13.1314 ),
			'Bad Vigaun'       => array( 47.6597, 13.1392 ),
			'Kuchl'            => array( 47.6264, 13.1458 ),
			'Golling'          => array( 47.5978, 13.1658 ),
			'Abtenau'          => array( 47.5633, 13.3456 ),
			'Elsbethen'        => array( 47.7631, 13.0814 ),
			'Anif'             => array( 47.7453, 13.0703 ),
			'Grödig'           => array( 47.7383, 13.0367 ),
			'Stadt Salzburg'   => array( 47.8095, 13.0550 ),
		)
	);
}

/**
 * Luftlinie in km (Haversine).
 */
function meit_area_km( $a, $b ) {
	$r    = 6371;
	$dlat = deg2rad( $b[0] - $a[0] );
	$dlng = deg2rad( $b[1] - $a[1] );
	$h    = sin( $dlat / 2 ) ** 2 + cos( deg2rad( $a[0] ) ) * cos( deg2rad( $b[0] ) ) * sin( $dlng / 2 ) ** 2;
	return 2 * $r * asin( min( 1, sqrt( $h ) ) );
}

/**
 * Block-Ausgabe.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_einzugsgebiet( $atts ) {
	$places = meit_area_places();
	$home   = isset( $places['Hallein'] ) ? $places['Hallein'] : reset( $places );
	$home_n = isset( $places['Hallein'] ) ? 'Hallein' : key( $places );

	// Ausschnitt und Maßstab: Breite/Länge → Pixel (Länge mit cos(Breite) entzerrt).
	$lat0 = 47.548;
	$lat1 = 47.832;
	$lng0 = 12.995;
	$lng1 = 13.385;
	$kx   = cos( deg2rad( 47.69 ) );
	$w    = 640;
	$s    = $w / ( ( $lng1 - $lng0 ) * $kx );
	$h    = round( ( $lat1 - $lat0 ) * $s );
	$xy   = function ( $p ) use ( $lng0, $lat1, $kx, $s ) {
		return array( round( ( $p[1] - $lng0 ) * $kx * $s, 1 ), round( ( $lat1 - $p[0] ) * $s, 1 ) );
	};
	$km_px = $s / 111.2; // Pixel je Kilometer in Nord-Süd-Richtung.
	$c     = $xy( $home );

	// Salzach (vereinfacht, von Süd nach Nord).
	$river = array( array( 47.548, 13.180 ), array( 47.584, 13.172 ), array( 47.603, 13.160 ), array( 47.622, 13.139 ), array( 47.645, 13.122 ), array( 47.666, 13.106 ), array( 47.684, 13.092 ), array( 47.703, 13.087 ), array( 47.722, 13.082 ), array( 47.745, 13.075 ), array( 47.770, 13.064 ), array( 47.800, 13.047 ), array( 47.832, 13.035 ) );
	$river_d = '';
	foreach ( $river as $i => $p ) {
		$q        = $xy( $p );
		$river_d .= ( $i ? ' L' : 'M' ) . $q[0] . ' ' . $q[1];
	}

	// Ring-Beschriftung rechts oben im Winkel von 30° – dort liegt kein Ort (bei 45° verdeckte „Puch bei Hallein“ die „5 km“).
	$rings = '';
	foreach ( array( 5, 10, 15, 20 ) as $km ) {
		$r      = round( $km * $km_px, 1 );
		$rings .= '<circle class="meit-area__ring" cx="' . $c[0] . '" cy="' . $c[1] . '" r="' . $r . '" />';
		$rings .= '<text class="meit-area__ring-label" x="' . round( $c[0] + $r * 0.866 + 4, 1 ) . '" y="' . round( $c[1] - $r * 0.5 - 4, 1 ) . '">' . $km . ' km</text>';
	}

	$lines = '';
	$dots  = '';
	$items = '';
	$rows  = array();
	foreach ( $places as $name => $p ) {
		$rows[] = array( $name, $p, meit_area_km( $home, $p ) );
	}
	usort(
		$rows,
		function ( $a, $b ) {
			return $a[2] <=> $b[2];
		}
	);
	$n = 0;
	foreach ( $rows as $row ) {
		list( $name, $p, $km ) = $row;
		$q       = $xy( $p );
		$is_home = $name === $home_n;
		$slug    = sanitize_title( $name );
		$km_txt  = $is_home ? __( 'Unser Sitz', 'meit' ) : sprintf( __( 'ca. %s km', 'meit' ), number_format_i18n( max( 1, round( $km ) ) ) );
		if ( ! $is_home ) {
			$lines .= '<path class="meit-area__line" style="--n:' . $n . '" pathLength="1" d="M' . $c[0] . ' ' . $c[1] . ' L' . $q[0] . ' ' . $q[1] . '" />';
		}
		// Beschriftung links oder rechts vom Punkt, damit nahe Orte sich nicht überlappen.
		$side    = array(
			'Oberalm' => array( true, -5 ),
			'Grödig'  => array( 'below', 0 ),
			'Adnet'   => array( false, 7 ),
			'Anif'    => array( false, -3 ),
		);
		$below   = isset( $side[ $name ] ) && 'below' === $side[ $name ][0];
		$left    = isset( $side[ $name ] ) ? true === $side[ $name ][0] : $q[0] > $w * 0.72;
		$dy      = $below ? 22 : ( isset( $side[ $name ] ) ? $side[ $name ][1] : 0 );
		$label_x = $below ? $q[0] : ( $left ? $q[0] - 12 : $q[0] + 12 );
		$tight   = in_array( $name, array( 'Oberalm', 'Adnet', 'Puch bei Hallein', 'Anif' ), true );
		$dots   .= '<g class="meit-area__place' . ( $is_home ? ' is-home' : '' ) . ( $tight ? ' is-tight' : '' ) . '" data-place="' . esc_attr( $slug ) . '" style="--n:' . $n . '">'
			. ( $is_home ? '<circle class="meit-area__pulse" cx="' . $q[0] . '" cy="' . $q[1] . '" r="10" /><circle class="meit-area__pulse meit-area__pulse--2" cx="' . $q[0] . '" cy="' . $q[1] . '" r="10" />' : '' )
			. '<circle class="meit-area__dot" cx="' . $q[0] . '" cy="' . $q[1] . '" r="' . ( $is_home ? 7 : 4.5 ) . '" />'
			. '<text class="meit-area__label" x="' . $label_x . '" y="' . round( $q[1] + 4 + $dy, 1 ) . '"' . ( $below ? ' text-anchor="middle"' : ( $left ? ' text-anchor="end"' : '' ) ) . '>' . esc_html( $name ) . '</text>'
			. '<text class="meit-area__km" x="' . $label_x . '" y="' . round( $q[1] + 19 + $dy, 1 ) . '"' . ( $below ? ' text-anchor="middle"' : ( $left ? ' text-anchor="end"' : '' ) ) . '>' . esc_html( $km_txt ) . '</text>'
			. '</g>';
		$items  .= '<li data-place="' . esc_attr( $slug ) . '"' . ( $is_home ? ' class="is-home"' : '' ) . '><span>' . esc_html( $name ) . '</span><span>' . esc_html( $km_txt ) . '</span></li>';
		++$n;
	}

	$title = isset( $atts['title'] ) && '' !== $atts['title'] ? $atts['title'] : __( 'Unser Einzugsgebiet', 'meit' );
	$note  = isset( $atts['note'] ) && '' !== $atts['note'] ? $atts['note'] : __( 'Entfernungen als Luftlinie ab Hallein. Vieles erledigen wir zusätzlich per sicherer Fernwartung – auch über diese Orte hinaus.', 'meit' );

	$uid = 'meit-area-title-' . wp_unique_id();
	$svg = '<svg class="meit-area__svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-labelledby="' . esc_attr( $uid ) . '" focusable="false">'
		. '<title id="' . esc_attr( $uid ) . '">' . esc_html__( 'Karte: Einzugsgebiet von ME-IT rund um Hallein, vom Tennengau bis zur Stadt Salzburg', 'meit' ) . '</title>'
		. '<defs><pattern id="meit-area-grid" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M32 0H0V32" fill="none" class="meit-area__grid" /></pattern>'
		. '<radialGradient id="meit-area-glow"><stop offset="0" style="stop-color:var(--cyan,#00bcd4);stop-opacity:.28"/><stop offset="1" style="stop-color:var(--cyan,#00bcd4)" stop-opacity="0"/></radialGradient></defs>'
		. '<rect width="100%" height="100%" fill="url(#meit-area-grid)" />'
		. '<circle cx="' . $c[0] . '" cy="' . $c[1] . '" r="' . round( 12 * $km_px ) . '" fill="url(#meit-area-glow)" />'
		. $rings
		. '<path class="meit-area__river" d="' . $river_d . '" />'
		. '<text class="meit-area__river-label" x="' . round( $xy( array( 47.765, 13.066 ) )[0] - 44 ) . '" y="' . round( $xy( array( 47.765, 13.066 ) )[1] ) . '">Salzach</text>'
		. '<g class="meit-area__lines">' . $lines . '</g>'
		. '<g class="meit-area__radar"><circle cx="' . $c[0] . '" cy="' . $c[1] . '" r="' . round( 21 * $km_px ) . '" /></g>'
		. $dots
		. '</svg>';

	$html = '<div class="meit-area__map">' . $svg . '</div>'
		. '<div class="meit-area__panel">'
		. '<p class="meit-area__title">' . esc_html( $title ) . '</p>'
		. '<ul class="meit-area__list">' . $items . '</ul>'
		. '<p class="meit-area__note">' . esc_html( $note ) . '</p>'
		. '</div>';

	$attrs = function_exists( 'get_block_wrapper_attributes' )
		? get_block_wrapper_attributes( array( 'class' => 'meit-area' ) )
		: 'class="meit-area"';
	return '<div ' . $attrs . ' data-meit-area data-reveal="fade">' . $html . '</div>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/einzugsgebiet',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => '',
					),
					'note'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_einzugsgebiet',
			)
		);
	}
);
