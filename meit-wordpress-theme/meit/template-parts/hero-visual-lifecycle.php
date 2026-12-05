<?php
/**
 * Grafik im Security-Seitenkopf: Support-Ende-Check – Beispiel-Ergebnis für drei typische Produkte.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--lc" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php echo meit_icon( 'calendar-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Support-Ende-Check', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<li style="--d:0"><span class="hv-steps__num hv-steps__num--tag">WIN 10</span><span><?php esc_html_e( 'Windows 10', 'meit' ); ?><small><?php esc_html_e( 'Support endete am 14.10.2025', 'meit' ); ?></small></span><b class="bad"><?php esc_html_e( 'keine Updates', 'meit' ); ?></b></li>
			<li style="--d:1"><span class="hv-steps__num hv-steps__num--tag">2016</span><span><?php esc_html_e( 'Windows Server 2016', 'meit' ); ?><small><?php esc_html_e( 'Sicherheitsupdates bis 12.01.2027', 'meit' ); ?></small></span><b class="warn"><?php esc_html_e( 'läuft aus', 'meit' ); ?></b></li>
			<li style="--d:2"><span class="hv-steps__num hv-steps__num--tag">26H2</span><span><?php esc_html_e( 'Windows 11', 'meit' ); ?><small><?php esc_html_e( 'Sicherheitsupdates bis 10.10.2028', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
		</ol>
		<div class="hv-result" style="--d:3">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Handlungsbedarf', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Windows 10 ablösen, Server-Umstieg planen', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'calendar-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Windows · Server · Office', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Kein Update mehr? Offene Tür.', 'meit' ); ?></div>
</div>
