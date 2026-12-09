<?php
/**
 * Grafik im Security-Seitenkopf: Netzwerk- & WLAN-Check – Beispiel einer Auswertung mit Ampel.
 * Die Zeilen entsprechen Fragen aus inc/netzwerk.php, das Ergebnis ist ein Beispiel.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_nz_rows = array(
	array( 'key', __( 'Router-Passwort', 'meit' ), 'ok', __( 'eigenes', 'meit' ) ),
	array( 'wifi', __( 'WLAN-Verschlüsselung', 'meit' ), 'ok', __( 'WPA3', 'meit' ) ),
	array( 'refresh', __( 'Updates', 'meit' ), 'warn', __( 'von Hand', 'meit' ) ),
	array( 'users', __( 'Gäste-WLAN', 'meit' ), 'warn', __( 'nicht getrennt', 'meit' ) ),
	array( 'lock', __( 'Fernzugriff', 'meit' ), 'bad', __( 'RDP offen', 'meit' ) ),
);
?>
<div class="hero__visual hv hv--netz" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Netzwerk & WLAN · Prüfung', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows">
			<?php foreach ( $meit_nz_rows as $meit_nz_i => $meit_nz_r ) : ?>
				<li style="--d:<?php echo (int) $meit_nz_i; ?>"><?php echo meit_icon( $meit_nz_r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $meit_nz_r[1] ); ?></span><b class="<?php echo esc_attr( $meit_nz_r[2] ); ?>"><?php echo esc_html( $meit_nz_r[3] ); ?></b></li>
			<?php endforeach; ?>
		</ol>
		<div class="hv-progress" style="--p:40%"><span></span></div>
		<p class="hv-progress__label"><?php esc_html_e( '2 von 5 erfüllt', 'meit' ); ?></p>
		<div class="hv-result" style="--d:5">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Lücken beim Grundschutz', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Remotedesktop offen im Internet, Gäste im Firmennetz', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'wifi' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'WPA3, sonst WPA2', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Fernzugriff nur per VPN', 'meit' ); ?></div>
</div>
