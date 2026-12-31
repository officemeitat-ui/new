<?php
/**
 * Grafik im Security-Seitenkopf: Passwort-Check – typisches Passwort gegen Passphrase.
 * Bewertung und Zeit entsprechen dem, was der Passwort-Check für genau diese Eingaben anzeigt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--passwort" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Passwort-Check', 'meit' ); ?></span>
			<span class="hv-badge"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'nur im Browser', 'meit' ); ?></span>
		</div>
		<div class="hv-pw" style="--d:0">
			<span class="hv-pw__field"><?php echo meit_icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><code>Sommer2026!</code></span>
			<span class="hv-pw__meter" data-level="0"><i></i><i></i><i></i><i></i><i></i></span>
			<span class="hv-pw__verdict"><b class="warn"><?php esc_html_e( 'Sehr schwach', 'meit' ); ?></b><?php esc_html_e( 'geknackt: sofort', 'meit' ); ?></span>
		</div>
		<div class="hv-pw" style="--d:1">
			<span class="hv-pw__field"><?php echo meit_icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><code>Tanne-Kompass-Wolke7-Fluss-Rad</code></span>
			<span class="hv-pw__meter" data-level="4"><i></i><i></i><i></i><i></i><i></i></span>
			<span class="hv-pw__verdict"><b class="ok"><?php esc_html_e( 'Sehr stark', 'meit' ); ?></b><?php esc_html_e( 'über eine Milliarde Jahre', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--b"><?php echo meit_icon( 'sparkles' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Mit Passphrasen-Generator', 'meit' ); ?></div>
</div>
