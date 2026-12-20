<?php
/**
 * Grafik im Seitenkopf des Ratgebers: die drei neuesten Artikel als kleine Leseliste.
 * Alles kommt aus den veröffentlichten Beiträgen (Titel, Thema, Lesezeit) – nichts ist ausgedacht.
 * Ohne Beiträge bleibt die Grafik leer (dann zeigt der Kopf nur den Text).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_neu = get_posts(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( ! $meit_neu ) {
	return;
}
$meit_alle = (int) wp_count_posts( 'post' )->publish;
?>
<nav class="hero__visual hv hv--ratgeber" aria-label="<?php esc_attr_e( 'Neu im Ratgeber', 'meit' ); ?>">
	<div class="status-panel hv-card">
		<div class="status-panel__head">
			<span class="status-panel__dots" aria-hidden="true"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Neu im Ratgeber', 'meit' ); ?></span>
			<span class="hv-badge hv-badge--ok"><?php echo esc_html( sprintf( /* translators: %d: Anzahl Artikel */ _n( '%d Artikel', '%d Artikel', $meit_alle, 'meit' ), $meit_alle ) ); ?></span>
		</div>
		<ol class="hv-lese">
			<?php foreach ( $meit_neu as $i => $meit_p ) : ?>
				<?php $meit_cat = get_the_category( $meit_p->ID ); ?>
				<li style="--d:<?php echo (int) $i; ?>">
					<a href="<?php echo esc_url( get_permalink( $meit_p ) ); ?>">
						<span class="hv-lese__meta"><?php echo esc_html( $meit_cat ? $meit_cat[0]->name : __( 'Ratgeber', 'meit' ) ); ?> · <?php echo esc_html( meit_reading_time_text( $meit_p ) ); ?></span>
						<strong><?php echo esc_html( meit_lexikon_link_title( $meit_p ) ); ?></strong>
					</a>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="status-panel__foot"><?php echo meit_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Aus dem Alltag in Hallein, ohne Fachchinesisch', 'meit' ); ?></span></div>
	</div>
</nav>
