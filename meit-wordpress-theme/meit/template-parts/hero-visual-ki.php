<?php
/**
 * Grafik im Seitenkopf: KI im Betrieb – Beispiel für einfache Regeln, was in die KI darf.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_ki_rows = array(
	array( 'message', __( 'Stelleninserat, Textidee', 'meit' ), 'ok', __( 'ja', 'meit' ) ),
	array( 'file-check', __( 'Notizen ohne Namen', 'meit' ), 'ok', __( 'Firmenkonto', 'meit' ) ),
	array( 'users', __( 'Kundendaten', 'meit' ), 'warn', __( 'erst klären', 'meit' ) ),
	array( 'user', __( 'Lohnliste', 'meit' ), 'bad', __( 'nein', 'meit' ) ),
	array( 'key', __( 'Passwörter', 'meit' ), 'bad', __( 'nie', 'meit' ) ),
);
?>
<div class="hero__visual hv hv--ki" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Was darf in die KI?', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows">
			<?php foreach ( $meit_ki_rows as $meit_ki_i => $meit_ki_r ) : ?>
				<li style="--d:<?php echo (int) $meit_ki_i; ?>"><?php echo meit_icon( $meit_ki_r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $meit_ki_r[1] ); ?></span><b class="<?php echo esc_attr( $meit_ki_r[2] ); ?>"><?php echo esc_html( $meit_ki_r[3] ); ?></b></li>
			<?php endforeach; ?>
		</ol>
		<div class="hv-result" style="--d:5">
			<span class="hv-result__label"><?php esc_html_e( 'Vor dem Abschicken', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Ein Mensch liest drüber', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Zahlen, Namen und Termine prüfen', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Zuerst die Zugriffsrechte', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Firmenkonto statt Privatkonto', 'meit' ); ?></div>
</div>
