<?php
/**
 * Grafik im Seitenkopf des IT-Lexikons: eine Karteikarte mit einem Begriff der Woche
 * (Kurz-Erklärung aus dem Lexikon) und der Zahl der erklärten Begriffe.
 * Der Begriff wechselt jede Kalenderwoche von selbst.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_terms = function_exists( 'meit_lexikon_terms' ) ? array_values( array_filter( meit_lexikon_terms(), function ( $t ) { return '' !== $t['short']; } ) ) : array();
if ( ! $meit_terms ) {
	return;
}
$meit_now  = current_datetime();
$meit_week = (int) floor( ( (int) $meit_now->format( 'U' ) + (int) $meit_now->getOffset() - 4 * DAY_IN_SECONDS ) / WEEK_IN_SECONDS );
$meit_term = $meit_terms[ ( ( $meit_week * 7 ) % count( $meit_terms ) + count( $meit_terms ) ) % count( $meit_terms ) ];
$meit_zahl = count( meit_lexikon_terms() );
?>
<div class="hero__visual hv hv--lexikon">
	<div class="status-panel hv-card hv-karte">
		<div class="status-panel__head">
			<span class="status-panel__dots" aria-hidden="true"><i></i><i></i><i></i></span>
			<span><?php echo esc_html( sprintf( /* translators: %d: Kalenderwoche */ __( 'Begriff der Woche · KW %d', 'meit' ), (int) $meit_now->format( 'W' ) ) ); ?></span>
		</div>
		<p class="hv-karte__wort"><?php echo esc_html( $meit_term['title'] ); ?></p>
		<p class="hv-karte__text"><?php echo esc_html( wp_html_excerpt( wp_strip_all_tags( $meit_term['short'] ), 150, ' …' ) ); ?></p>
		<a class="hv-karte__link" href="<?php echo esc_url( '#begriff-' . $meit_term['slug'] ); ?>"><?php esc_html_e( 'Ganze Erklärung lesen', 'meit' ); ?> <span aria-hidden="true">→</span></a>
		<div class="status-panel__foot"><?php echo meit_icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( sprintf( /* translators: %d: Anzahl Begriffe */ __( '%d Begriffe von A bis Z', 'meit' ), $meit_zahl ) ); ?></span></div>
	</div>
</div>
