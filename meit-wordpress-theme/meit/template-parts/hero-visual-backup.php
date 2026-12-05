<?php
/**
 * Grafik im Security-Seitenkopf: Backup-Check – Beispiel mit NAS im Büro und Cloud-Backup.
 * Die Zeiten sind gerechnet: 1 TB über 1 Gbit/s (Netzwerk) bzw. 100 Mbit/s (Internet).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_bk_rows = array(
	array( '3', __( 'Kopien', 'meit' ), 'ok' ),
	array( '2', __( 'Speicher', 'meit' ), 'ok' ),
	array( '1', __( 'außer Haus', 'meit' ), 'ok' ),
	array( '1', __( 'offline', 'meit' ), 'bad' ),
	array( '0', __( 'Fehler', 'meit' ), 'warn' ),
);
$meit_bk_lan   = function_exists( 'meit_backup_seconds' ) ? meit_backup_duration( meit_backup_seconds( 1000, 125 ) ) : '2 Std. 13 Min.';
$meit_bk_cloud = function_exists( 'meit_backup_seconds' ) ? meit_backup_duration( meit_backup_seconds( 1000, 12.5 ) ) : '22 Std. 13 Min.';
?>
<div class="hero__visual hv hv--bk" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php echo meit_icon( 'backup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Backup-Check', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Beispiel', 'meit' ); ?></span>
		</div>
		<ol class="hv-bk__rule">
			<?php foreach ( $meit_bk_rows as $meit_bk_i => $meit_bk_r ) : ?>
				<li class="is-<?php echo esc_attr( $meit_bk_r[2] ); ?>" style="--d:<?php echo (int) $meit_bk_i; ?>"><b><?php echo esc_html( $meit_bk_r[0] ); ?></b><span><?php echo esc_html( $meit_bk_r[1] ); ?></span></li>
			<?php endforeach; ?>
		</ol>
		<div class="hv-bk__bars">
			<p><?php esc_html_e( '1 TB zurückholen', 'meit' ); ?></p>
			<div class="hv-bk__bar" style="--d:0;--w:10%"><span><?php esc_html_e( 'NAS im Büro', 'meit' ); ?></span><i><i></i></i><b><?php echo esc_html( $meit_bk_lan ); ?></b></div>
			<div class="hv-bk__bar" style="--d:1;--w:100%"><span><?php esc_html_e( 'Cloud · 100 Mbit/s', 'meit' ); ?></span><i><i></i></i><b><?php echo esc_html( $meit_bk_cloud ); ?></b></div>
		</div>
		<div class="hv-result" style="--d:3">
			<span class="hv-result__label"><?php esc_html_e( 'Ergebnis', 'meit' ); ?></span>
			<strong><?php esc_html_e( 'Gute Basis, aber Lücken', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Kopie offline fehlt, Wiederherstellung nie getestet', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'backup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( '3-2-1-1-0-Regel', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ungetestet ist nur Hoffnung', 'meit' ); ?></div>
</div>
