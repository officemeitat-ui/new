<?php
/**
 * Seite: Seitenkopf aus den Seitenfeldern, danach der Inhalt aus dem Block-Editor.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		meit_hero();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
			<?php if ( 'none' === meit_hero_style( get_the_ID() ) && ! is_front_page() ) : ?>
				<h1 class="screen-reader-text"><?php the_title(); ?></h1>
			<?php endif; ?>
			<div class="entry-content is-layout-constrained has-global-padding">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		</article>
		<?php
		// Passende Ratgeber-Artikel (Zuordnung: meit_page_guides_map() in inc/blog.php).
		if ( ! is_front_page() ) {
			get_template_part( 'template-parts/page-guides' );
		}
		if ( ! is_front_page() && ! get_post_meta( get_the_ID(), '_meit_hide_cta', true ) && in_array( meit_hero_style( get_the_ID() ), array( 'default', 'security' ), true ) ) {
			get_template_part( 'template-parts/author-box' );
		}
		?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
