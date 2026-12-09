<?php
/**
 * Grafik im Security-Seitenkopf: Microsoft-365-Check – Beispiel einer Auswertung mit Ampel.
 * Die Zeilen entsprechen Fragen aus inc/m365.php, das Ergebnis ist ein Beispiel.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_m3_rows = array(
	array( 'fingerprint', __( 'Zwei-Faktor für alle', 'meit' ), 'ok', __( 'aktiv', 'meit' ) ),
	array( 'mail', __( 'Weiterleitung nach außen', 'meit' ), 'ok', __( 'aus', 'meit' ) ),
	array( 'shield', __( 'Globale Admins', 'meit' ), 'warn', __( 'sechs', 'meit' ) ),
	array( 'cloud', __( '„Jeder“-Links', 'meit' ), 'warn', __( 'ohne Ablauf', 'meit' ) ),
	array( 'backup', __( 'Eigene Sicherung', 'meit' ), 'bad', __( 'fehlt', 'meit' ) ),
);
?>
<div class="hero__visual hv hv--m365" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Microsoft 365 · Einstellungen', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows">
			<?php foreach ( $meit_m3_rows as $meit_m3_i => $meit_m3_r ) : ?>
				<li style="--d:<?php echo (int) $meit_m3_i; ?>"><?php echo meit_icon( $meit_m3_r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $meit_m3_r[1] ); ?></span><b class="<?php echo esc_attr( $meit_m3_r[2] ); ?>"><?php echo esc_html( $meit_m3_r[3] ); ?></b></li>
			<?php endforeach; ?>
		</ol>
		<div class="hv-progress" style="--p:40%"><span></span></div>
		<p class="hv-progress__label"><?php esc_html_e( '2 von 5 erfüllt', 'meit' ); ?></p>
		<div class="hv-result" style="--d:5">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Lücken beim Grundschutz', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Eigene Sicherung fehlt, zu viele globale Admins', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Sicherheitsstandards sind kostenlos', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ein Konto ohne MFA reicht', 'meit' ); ?></div>
</div>
