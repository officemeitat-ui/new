<?php
/**
 * Grafik im Security-Seitenkopf: Übersicht „IT-Sicherheit selbst testen“ – der Werkzeugkasten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_tools = array(
	array( 'target', __( 'Sicherheits-Check', 'meit' ), __( '2 Min.', 'meit' ) ),
	array( 'file-check', __( 'NIS2-Check', 'meit' ), __( '2 Min.', 'meit' ) ),
	array( 'mail-check', __( 'E-Mail-Check', 'meit' ), __( 'Sekunden', 'meit' ) ),
	array( 'hook', __( 'Phishing-Test', 'meit' ), __( '3 Min.', 'meit' ) ),
	array( 'key', __( 'Passwort-Check', 'meit' ), __( 'sofort', 'meit' ) ),
	array( 'calculator', __( 'Ausfallkosten', 'meit' ), __( '1 Min.', 'meit' ) ),
);
?>
<div class="hero__visual hv hv--tools" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Ihr Werkzeugkasten', 'meit' ); ?></span>
			<span class="hv-badge hv-badge--ok"><?php esc_html_e( 'kostenlos', 'meit' ); ?></span>
		</div>
		<ul class="hv-tools">
			<?php foreach ( $meit_tools as $i => $meit_tool ) : ?>
				<li style="--d:<?php echo (int) $i; ?>"><?php echo meit_icon( $meit_tool[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( $meit_tool[1] ); ?></strong><span><?php echo esc_html( $meit_tool[2] ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<div class="status-panel__foot"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Ohne Anmeldung · nichts wird gespeichert', 'meit' ); ?></span></div>
	</div>
	<div class="float-chip float-chip--a hv-chip--call"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Im Ernstfall: IT-Notfall', 'meit' ); ?></div>
</div>
