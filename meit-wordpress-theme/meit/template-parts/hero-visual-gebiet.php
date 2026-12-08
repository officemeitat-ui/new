<?php
/**
 * Grafik im Seitenkopf: Einsatzgebiet – Umkreis ab Hallein mit den Orten der Einzugsgebiet-Karte.
 * Orte und Lage kommen aus meit_area_places() (inc/area-map.php); hier stehen keine eigenen Angaben.
 * Der äußere Ring entspricht 25 km Luftlinie, die Ringe liegen alle 5 km.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_places = function_exists( 'meit_area_places' ) ? (array) meit_area_places() : array();
$meit_home_n = isset( $meit_places['Hallein'] ) ? 'Hallein' : (string) key( $meit_places );
$meit_home   = $meit_places ? $meit_places[ $meit_home_n ] : array( 0, 0 );
$meit_range  = 25; // km bis zum äußeren Ring.
$meit_labels = array( 'Stadt Salzburg', 'Golling', 'Abtenau' ); // nur wenige beschriften, sonst wird es eng.
$meit_dots   = array();
foreach ( $meit_places as $meit_name => $meit_p ) {
	if ( $meit_name === $meit_home_n ) {
		continue;
	}
	$meit_dx = ( $meit_p[1] - $meit_home[1] ) * cos( deg2rad( $meit_home[0] ) ) * 111.32;
	$meit_dy = ( $meit_p[0] - $meit_home[0] ) * 111.2;
	if ( sqrt( $meit_dx * $meit_dx + $meit_dy * $meit_dy ) > $meit_range ) {
		continue;
	}
	$meit_deg    = fmod( rad2deg( atan2( $meit_dx, $meit_dy ) ) + 360, 360 ); // Richtung ab Norden, im Uhrzeigersinn.
	$meit_dots[] = array(
		'name'  => $meit_name,
		'x'     => round( 50 + $meit_dx / $meit_range * 50, 2 ),
		'y'     => round( 50 - $meit_dy / $meit_range * 50, 2 ),
		'a'     => round( $meit_deg / 360, 3 ),
		'label' => in_array( $meit_name, $meit_labels, true ),
		'left'  => $meit_dx < 0,
	);
}
?>
<div class="hero__visual hv hv--geo" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Einsatzgebiet', 'meit' ); ?></span>
			<span class="hv-badge"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( sprintf( /* translators: %s: Ort des Firmensitzes */ __( 'ab %s', 'meit' ), $meit_home_n ) ); ?></span>
		</div>
		<div class="hv-geo">
			<span class="hv-geo__rings"></span>
			<span class="hv-geo__sweep"></span>
			<span class="hv-geo__km" style="--r:20%">10 km</span>
			<span class="hv-geo__km" style="--r:40%">20 km</span>
			<?php foreach ( $meit_dots as $meit_d ) : ?>
				<span class="hv-geo__dot" style="--x:<?php echo esc_attr( $meit_d['x'] ); ?>%;--y:<?php echo esc_attr( $meit_d['y'] ); ?>%;--a:<?php echo esc_attr( $meit_d['a'] ); ?>"></span>
				<?php if ( $meit_d['label'] ) : ?>
					<span class="hv-geo__label<?php echo $meit_d['left'] ? ' is-left' : ''; ?>" style="--x:<?php echo esc_attr( $meit_d['x'] ); ?>%;--y:<?php echo esc_attr( $meit_d['y'] ); ?>%"><?php echo esc_html( $meit_d['name'] ); ?></span>
				<?php endif; ?>
			<?php endforeach; ?>
			<span class="hv-geo__home"></span>
			<span class="hv-geo__label hv-geo__label--home"><?php echo esc_html( $meit_home_n ); ?></span>
		</div>
		<ul class="status-panel__rows hv-facts">
			<li style="--d:0"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Vor Ort', 'meit' ); ?><small><?php esc_html_e( 'Tennengau und Stadt Salzburg', 'meit' ); ?></small></span><b class="ok"><?php echo esc_html( sprintf( /* translators: %d: Anzahl der Orte */ __( '%d Orte', 'meit' ), count( $meit_places ) ) ); ?></b></li>
			<li style="--d:1"><?php echo meit_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Fernwartung', 'meit' ); ?><small><?php esc_html_e( 'sicher – auch darüber hinaus', 'meit' ); ?></small></span></li>
		</ul>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( meit_address_line() ); ?></div>
	<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Kurze Wege', 'meit' ); ?></div>
</div>
