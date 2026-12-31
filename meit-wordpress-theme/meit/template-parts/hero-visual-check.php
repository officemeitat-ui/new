<?php
/**
 * Grafik im Security-Seitenkopf: IT-Sicherheits-Check – Beispiel-Ergebnis mit Punkte-Ring.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--check" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'IT-Sicherheits-Check', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<div class="hv-score">
			<svg class="hv-score__ring" viewBox="0 0 120 120">
				<circle class="hv-score__track" cx="60" cy="60" r="52" />
				<circle class="hv-score__bar" cx="60" cy="60" r="52" pathLength="100" style="--v:64" />
			</svg>
			<div class="hv-score__num"><strong>64</strong><span><?php esc_html_e( 'von 100', 'meit' ); ?></span></div>
		</div>
		<ul class="status-panel__rows">
			<li style="--d:0"><?php echo meit_icon( 'backup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Backup außer Haus', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'ja', 'meit' ); ?></b></li>
			<li style="--d:1"><?php echo meit_icon( 'fingerprint' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Zwei-Faktor-Anmeldung', 'meit' ); ?></span><b class="warn"><?php esc_html_e( 'teilweise', 'meit' ); ?></b></li>
			<li style="--d:2"><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Notfallplan', 'meit' ); ?></span><b class="warn"><?php esc_html_e( 'fehlt', 'meit' ); ?></b></li>
		</ul>
	</div>
	<div class="float-chip float-chip--b"><?php echo meit_icon( 'target' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( '10 Fragen · 2 Minuten', 'meit' ); ?></div>
</div>
