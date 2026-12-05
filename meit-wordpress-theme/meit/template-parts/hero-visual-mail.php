<?php
/**
 * Grafik im Security-Seitenkopf: E-Mail-Check – Beispiel-Ergebnis für eine gut geschützte Domain.
 * Werte wie bei einer Domain mit Microsoft 365 (SPF-include, DKIM selector1, DMARC p=reject).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--mail" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'E-Mail-Check · beispiel.at', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<li style="--d:0"><span class="hv-steps__num hv-steps__num--tag">SPF</span><span><?php esc_html_e( 'Erlaubte Server', 'meit' ); ?><small>include:spf.protection.outlook.com -all</small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:1"><span class="hv-steps__num hv-steps__num--tag">DKIM</span><span><?php esc_html_e( 'Digitale Unterschrift', 'meit' ); ?><small><?php esc_html_e( 'selector1 · 2048 Bit', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:2"><span class="hv-steps__num hv-steps__num--tag">DMARC</span><span><?php esc_html_e( 'Regel für Fälschungen', 'meit' ); ?><small><?php esc_html_e( 'p=reject · Berichte aktiv', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
		</ol>
		<div class="hv-result" style="--d:3">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Gut geschützt', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Gefälschte Absender werden abgewiesen', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'mail-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'SPF · DKIM · DMARC', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Fake-Rechnung „von Ihnen“? Abgelehnt.', 'meit' ); ?></div>
</div>
