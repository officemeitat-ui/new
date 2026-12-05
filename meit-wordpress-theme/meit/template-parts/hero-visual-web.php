<?php
/**
 * Grafik im Security-Seitenkopf: Website-Check – Beispiel-Ergebnis für eine gut abgesicherte Website.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--web" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> https://beispiel.at</span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<li style="--d:0"><span class="hv-steps__num hv-steps__num--tag">TLS</span><span><?php esc_html_e( 'Zertifikat gültig', 'meit' ); ?><small><?php esc_html_e( 'TLS 1.3 · noch 64 Tage · automatisch verlängert', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:1"><span class="hv-steps__num hv-steps__num--tag">HSTS</span><span><?php esc_html_e( 'Nur verschlüsselt', 'meit' ); ?><small><?php esc_html_e( 'http:// → https:// · max-age 1 Jahr', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:2"><span class="hv-steps__num hv-steps__num--tag"><?php esc_html_e( 'Header', 'meit' ); ?></span><span><?php esc_html_e( 'Schutz-Header', 'meit' ); ?><small><?php esc_html_e( '5 von 5 gesetzt · keine Versionen sichtbar', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
		</ol>
		<div class="hv-result" style="--d:3">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Gut abgesichert', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Schloss zu, Hintertüren auch', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'web-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'HTTPS · HSTS · Header', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( '„Nicht sicher“ im Browser? Muss nicht sein.', 'meit' ); ?></div>
</div>
