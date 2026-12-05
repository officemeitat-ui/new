<?php
/**
 * Grafik im Security-Seitenkopf: Sicherheitslage live – die drei neuesten Warnungen von CERT.at.
 * Ohne Daten (Abruf noch nicht gelungen) zeigt sie, worauf die Einordnung achtet.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_cw_items = array();
$meit_cw_stats = null;
if ( function_exists( 'meit_cw_get' ) ) {
	$meit_cw_cache = meit_cw_get();
	foreach ( $meit_cw_cache['items'] as $meit_cw_it ) {
		if ( 'warnung' === $meit_cw_it['type'] ) {
			$meit_cw_items[] = $meit_cw_it;
		}
		if ( count( $meit_cw_items ) >= 3 ) {
			break;
		}
	}
	if ( $meit_cw_items ) {
		$meit_cw_stats = meit_cw_stats( $meit_cw_cache['items'] );
	}
}
?>
<div class="hero__visual hv hv--cw" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php echo meit_icon( 'shield-alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Sicherheitslage', 'meit' ); ?></span>
			<span class="hv-badge hv-badge--live"><?php esc_html_e( 'Live', 'meit' ); ?></span>
		</div>
		<ol class="status-panel__rows hv-steps">
			<?php if ( $meit_cw_items ) : ?>
				<?php foreach ( $meit_cw_items as $meit_cw_i => $meit_cw_it ) : ?>
					<?php
					$meit_cw_sub = array();
					if ( $meit_cw_it['cvss'] > 0 ) {
						/* translators: %s: CVSS-Wert */
						$meit_cw_sub[] = sprintf( __( 'CVSS %s', 'meit' ), meit_cw_num( $meit_cw_it['cvss'] ) );
					}
					if ( ! empty( $meit_cw_it['update'] ) ) {
						$meit_cw_sub[] = __( 'Update verfügbar', 'meit' );
					}
					if ( ! $meit_cw_sub ) {
						$meit_cw_sub[] = meit_cw_rel( $meit_cw_it['ts'] );
					}
					?>
					<li style="--d:<?php echo (int) $meit_cw_i; ?>">
						<span class="hv-steps__num hv-steps__num--tag"><?php echo esc_html( wp_date( 'd.m.', $meit_cw_it['ts'] ) ); ?></span>
						<span><span class="hv-cw__title"><?php echo esc_html( meit_cw_trim( $meit_cw_it['title'], 58 ) ); ?></span><small><?php echo esc_html( implode( ' · ', $meit_cw_sub ) ); ?></small></span>
						<?php if ( ! empty( $meit_cw_it['exploited'] ) ) : ?>
							<b class="bad"><?php esc_html_e( 'ausgenutzt', 'meit' ); ?></b>
						<?php elseif ( $meit_cw_it['cvss'] >= 9 ) : ?>
							<b class="warn"><?php esc_html_e( 'kritisch', 'meit' ); ?></b>
						<?php else : ?>
							<b class="ok"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></b>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			<?php else : ?>
				<li style="--d:0"><span class="hv-steps__num"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span><?php esc_html_e( 'Wird die Lücke schon ausgenutzt?', 'meit' ); ?><small><?php esc_html_e( 'Dann zählt jede Stunde', 'meit' ); ?></small></span></li>
				<li style="--d:1"><span class="hv-steps__num"><?php echo meit_icon( 'pulse' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span><?php esc_html_e( 'Wie schwer wiegt sie?', 'meit' ); ?><small><?php esc_html_e( 'CVSS-Wert von 0 bis 10', 'meit' ); ?></small></span></li>
				<li style="--d:2"><span class="hv-steps__num"><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span><?php esc_html_e( 'Gibt es ein Update?', 'meit' ); ?><small><?php esc_html_e( 'Dann rasch einspielen', 'meit' ); ?></small></span></li>
			<?php endif; ?>
		</ol>
		<div class="hv-result" style="--d:3">
			<?php if ( $meit_cw_stats ) : ?>
				<span class="hv-result__label">
				<?php
				/* translators: %d: Tage */
				echo esc_html( sprintf( __( 'Letzte %d Tage', 'meit' ), $meit_cw_stats['days'] ) );
				?>
				</span>
				<strong>
				<?php
				/* translators: %d: Anzahl */
				echo esc_html( sprintf( _n( '%d Warnung', '%d Warnungen', $meit_cw_stats['n'], 'meit' ), $meit_cw_stats['n'] ) );
				?>
				</strong>
				<span>
				<?php
				/* translators: %d: Anzahl */
				echo esc_html( sprintf( _n( 'davon %d bereits aktiv ausgenutzt', 'davon %d bereits aktiv ausgenutzt', $meit_cw_stats['exploited'], 'meit' ), $meit_cw_stats['exploited'] ) );
				?>
				</span>
			<?php else : ?>
				<span class="hv-result__label"><?php esc_html_e( 'Quelle', 'meit' ); ?></span>
				<strong><?php esc_html_e( 'CERT.at', 'meit' ); ?></strong>
				<span><?php esc_html_e( 'das nationale CERT Österreichs', 'meit' ); ?></span>
			<?php endif; ?>
		</div>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Stündlich aktualisiert', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Quelle: CERT.at', 'meit' ); ?></div>
</div>
