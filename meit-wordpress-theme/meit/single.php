<?php
/**
 * Einzelner Beitrag.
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
		meit_hero(
			array(
				'style'   => 'default',
				'kicker'  => get_the_date(),
				'buttons' => array(),
			)
		);
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
			<div class="entry-content is-layout-constrained has-global-padding">
				<?php the_content(); ?>
			</div>
		</article>
		<?php
		the_post_navigation(
			array(
				'prev_text' => '<span class="nav-label">' . esc_html__( 'Vorheriger Beitrag', 'meit' ) . '</span> %title',
				'next_text' => '<span class="nav-label">' . esc_html__( 'Nächster Beitrag', 'meit' ) . '</span> %title',
			)
		);
	endwhile;
	?>
</main>
<?php
get_footer();
