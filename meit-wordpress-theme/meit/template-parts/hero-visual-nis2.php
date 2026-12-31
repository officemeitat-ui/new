<?php
/**
 * Grafik im Security-Seitenkopf: NIS2-Check – Beispiel-Einstufung in drei Schritten.
 * Lebensmittel (Anlage 2) + mittleres Unternehmen = wichtige Einrichtung (§ 24 NISG 2026).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--nis2" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'NIS2-Check · NISG 2026', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<li style="--d:0"><span class="hv-steps__num">1</span><span><?php esc_html_e( 'Branche', 'meit' ); ?><small><?php esc_html_e( 'Lebensmittel · Anlage 2', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
			<li style="--d:1"><span class="hv-steps__num">2</span><span><?php esc_html_e( 'Größe', 'meit' ); ?><small><?php esc_html_e( '60 Mitarbeitende · mittleres Unternehmen', 'meit' ); ?></small></span><b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b></li>
		</ol>
		<div class="hv-result" style="--d:2">
			<span class="hv-result__label"><?php esc_html_e( '3 · Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Wichtige Einrichtung', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Registrieren · 10 Mindestmaßnahmen · Meldepflicht', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Gilt seit 1. Oktober 2026', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Frühwarnung binnen 24 h', 'meit' ); ?></div>
</div>
