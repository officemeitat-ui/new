<?php
/**
 * Grafik im Security-Seitenkopf: Support-Ende-Check – Beispiel-Ergebnis für drei typische Produkte.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

// Stichtag 12. Jänner 2027: Ab dem Tag danach zeigt das Beispiel Windows Server 2016 als abgelaufen.
$meit_lc_over = function_exists( 'meit_stichtag_today' ) && meit_stichtag_today() > '2027-01-12'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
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
			<li style="--d:1"><span class="hv-steps__num hv-steps__num--tag">2016</span><span><?php esc_html_e( 'Windows Server 2016', 'meit' ); ?><small><?php echo esc_html( $meit_lc_over ? __( 'Support endete am 12.01.2027', 'meit' ) : __( 'Sicherheitsupdates bis 12.01.2027', 'meit' ) ); ?></small></span><b class="<?php echo $meit_lc_over ? 'bad' : 'warn'; ?>"><?php echo esc_html( $meit_lc_over ? __( 'keine Updates', 'meit' ) : __( 'läuft aus', 'meit' ) ); ?></b></li>
			<li style="--d:2"><span class="hv-steps__num hv-steps__num--tag">26H2</span><span><?php esc_html_e( 'Windows 11', 'meit' ); ?><small><?php esc_html_e( 'Sicherheitsupdates bis 10.10.2028', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
		</ol>
		<div class="hv-result" style="--d:3">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Handlungsbedarf', 'meit' ); ?></strong>
			<span><?php echo esc_html( $meit_lc_over ? __( 'Windows 10 und Server 2016 ablösen', 'meit' ) : __( 'Windows 10 ablösen, Server-Umstieg planen', 'meit' ) ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'calendar-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Windows · Server · Office', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Kein Update mehr? Offene Tür.', 'meit' ); ?></div>
</div>
