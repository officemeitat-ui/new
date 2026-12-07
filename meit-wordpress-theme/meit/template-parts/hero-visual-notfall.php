<?php
/**
 * Grafik im Security-Seitenkopf: IT-Notfall – die drei ersten Schritte zum Abhaken.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--notfall" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'IT-Notfall · die ersten Minuten', 'meit' ); ?></span>
			<span class="hv-badge hv-badge--alert"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Jetzt', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<li style="--d:0"><span class="hv-steps__num">1</span><span><?php esc_html_e( 'Vom Netz trennen – nicht ausschalten', 'meit' ); ?></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:1"><span class="hv-steps__num">2</span><span><?php esc_html_e( 'Nichts löschen, nichts bezahlen', 'meit' ); ?></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:2" class="is-current"><span class="hv-steps__num">3</span><span><?php esc_html_e( 'Hilfe holen – sofort', 'meit' ); ?></span><b class="info"><?php esc_html_e( 'jetzt', 'meit' ); ?></b></li>
		</ol>
		<div class="hv-progress" style="--p:66%"><span></span></div>
		<p class="hv-progress__label"><?php esc_html_e( '2 von 3 erledigt', 'meit' ); ?></p>
		<div class="status-panel__foot"><?php echo meit_logo_badge( 'status-panel__mark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Hilfe aus Hallein', 'meit' ); ?></span></div>
	</div>
	<div class="float-chip float-chip--a hv-chip--call"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( meit_opt( 'phone' ) ); ?></div>
	<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Datenschutz-Meldung: 72 h', 'meit' ); ?></div>
</div>
