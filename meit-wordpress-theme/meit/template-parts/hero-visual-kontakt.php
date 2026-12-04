<?php
/**
 * Grafik im Seitenkopf: Kontakt – Wochenplan mit den Öffnungszeiten, Live-Status und Kontaktwegen.
 * Zeiten, Telefon, E-Mail und Adresse kommen aus den Firmendaten im Customizer.
 * Der heutige Tag und die aktuelle Uhrzeit (Wiener Zeit) werden per JavaScript markiert.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_cfg   = meit_open_config();
$meit_days  = array( 1 => __( 'Mo', 'meit' ), 2 => __( 'Di', 'meit' ), 3 => __( 'Mi', 'meit' ), 4 => __( 'Do', 'meit' ), 5 => __( 'Fr', 'meit' ), 6 => __( 'Sa', 'meit' ), 0 => __( 'So', 'meit' ) );
$meit_start = 6 * 60; // Wochenplan zeigt 06:00 bis 19:00 Uhr.
$meit_span  = 13 * 60;
$meit_min   = function ( $t ) {
	$p = explode( ':', $t );
	return (int) $p[0] * 60 + (int) $p[1];
};
$meit_hours = array_filter( array_map( 'trim', explode( "\n", (string) meit_opt( 'hours_text' ) ) ) );
?>
<div class="hero__visual hv hv--kontakt" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'So erreichen Sie uns', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Wiener Zeit', 'meit' ); ?></span>
		</div>
		<?php echo meit_open_status( 'hv-open' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="hv-week" data-meit-week data-start="<?php echo (int) $meit_start; ?>" data-span="<?php echo (int) $meit_span; ?>">
			<?php
			$meit_i = 0;
			foreach ( $meit_days as $meit_wd => $meit_label ) :
				$meit_h = isset( $meit_cfg['days'][ $meit_wd ] ) ? $meit_cfg['days'][ $meit_wd ] : null;
				?>
				<span class="hv-week__day" data-wd="<?php echo (int) $meit_wd; ?>">
					<span class="hv-week__label"><?php echo esc_html( $meit_label ); ?></span>
					<span class="hv-week__col">
						<?php
						if ( $meit_h ) :
							$meit_top = max( 0, ( $meit_min( $meit_h[0] ) - $meit_start ) / $meit_span * 100 );
							$meit_len = min( 100 - $meit_top, ( $meit_min( $meit_h[1] ) - $meit_min( $meit_h[0] ) ) / $meit_span * 100 );
							?>
							<i class="hv-week__bar" style="--t:<?php echo esc_attr( round( $meit_top, 2 ) ); ?>%;--h:<?php echo esc_attr( round( $meit_len, 2 ) ); ?>%;--d:<?php echo (int) $meit_i; ?>"></i>
						<?php endif; ?>
						<i class="hv-week__now"></i>
					</span>
				</span>
				<?php
				++$meit_i;
			endforeach;
			?>
		</div>
		<?php if ( $meit_hours ) : ?>
			<p class="hv-week__legend">
				<?php foreach ( $meit_hours as $meit_line ) : ?>
					<span><?php echo esc_html( $meit_line ); ?></span>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
		<ul class="status-panel__rows hv-facts">
			<li style="--d:0"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Telefon', 'meit' ); ?><small><?php echo esc_html( meit_opt( 'phone' ) ); ?></small></span><b class="ok"><?php esc_html_e( 'am schnellsten', 'meit' ); ?></b></li>
			<li style="--d:1"><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'E-Mail', 'meit' ); ?><small><?php echo esc_html( meit_opt( 'email' ) ); ?></small></span></li>
		</ul>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( meit_address_line() ); ?></div>
	<?php if ( meit_opt( 'callback' ) ) : ?>
		<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'phone-callback' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Rückruf auf Wunsch', 'meit' ); ?></div>
	<?php else : ?>
		<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Sichere Fernwartung', 'meit' ); ?></div>
	<?php endif; ?>
</div>
