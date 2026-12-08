<?php
/**
 * Passende Ratgeber-Artikel unter einer Leistungsseite oder einem Selbsttest.
 *
 * Welche Artikel zu welcher Seite gehören, legt meit_page_guides_map() in inc/blog.php fest.
 * Ohne passenden, veröffentlichten Artikel bleibt der Abschnitt unsichtbar.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_guides = function_exists( 'meit_page_guides' ) ? meit_page_guides( get_the_ID(), 3 ) : array();
if ( ! $meit_guides ) {
	return;
}
?>
<section class="section post-related page-guides" aria-labelledby="ratgeber-passend">
	<div class="meit-ratgeber__head">
		<p class="eyebrow"><?php esc_html_e( 'Aus dem Ratgeber', 'meit' ); ?></p>
		<h2 class="meit-ratgeber__title" id="ratgeber-passend"><?php esc_html_e( 'Passend dazu zum Nachlesen', 'meit' ); ?></h2>
		<a class="meit-ratgeber__all" href="<?php echo esc_url( meit_blog_url() ); ?>"><?php esc_html_e( 'Alle Artikel', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	</div>
	<div class="post-grid">
		<?php
		foreach ( $meit_guides as $meit_guide ) {
			meit_post_card(
				$meit_guide,
				array(
					'level'   => 3,
					'compact' => true,
				)
			);
		}
		?>
	</div>
</section>
