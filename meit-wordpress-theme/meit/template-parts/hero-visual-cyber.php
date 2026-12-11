<?php
/**
 * Grafik im Security-Seitenkopf: Cyberversicherung – Beispiel eines Risiko-Fragebogens mit Ampel.
 * Die Zeilen entsprechen typischen Fragen (siehe inc/cyber.php), das Ergebnis ist ein Beispiel.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_cy_rows = array(
	array( 'key', __( 'Zwei-Faktor für E-Mail', 'meit' ), 'ok', __( 'ja', 'meit' ) ),
	array( 'backup', __( 'Backup offline', 'meit' ), 'ok', __( 'ja', 'meit' ) ),
	array( 'refresh', __( 'Updates zeitnah', 'meit' ), 'warn', __( 'teilweise', 'meit' ) ),
	array( 'shield', __( 'EDR auf allen Geräten', 'meit' ), 'bad', __( 'nein', 'meit' ) ),
	array( 'file-check', __( 'Notfallplan', 'meit' ), 'bad', __( 'weiß nicht', 'meit' ) ),
);
?>
<div class="hero__visual hv hv--cyb" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Fragebogen der Versicherung', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows">
			<?php foreach ( $meit_cy_rows as $meit_cy_i => $meit_cy_r ) : ?>
				<li style="--d:<?php echo (int) $meit_cy_i; ?>"><?php echo meit_icon( $meit_cy_r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $meit_cy_r[1] ); ?></span><b class="<?php echo esc_attr( $meit_cy_r[2] ); ?>"><?php echo esc_html( $meit_cy_r[3] ); ?></b></li>
			<?php endforeach; ?>
		</ol>
		<div class="hv-progress" style="--p:40%"><span></span></div>
		<p class="hv-progress__label"><?php esc_html_e( '2 von 5 erfüllt', 'meit' ); ?></p>
		<div class="hv-result" style="--d:5">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Vor dem Antrag klären', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'EDR und Notfallplan fehlen, Updates nur teilweise', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ehrlich antworten zahlt sich aus', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Falsche Angaben können den Schutz kosten', 'meit' ); ?></div>
</div>
