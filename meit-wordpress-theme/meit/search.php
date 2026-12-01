<?php
/**
 * Suchergebnisse.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<section class="hero hero--light">
		<div class="hero__inner">
			<div class="hero__copy">
				<p class="hero__kicker"><?php esc_html_e( 'Suche', 'meit' ); ?></p>
				<h1 class="hero__title">
					<?php
					/* translators: %s: Suchbegriff */
					printf( esc_html__( 'Ergebnisse für „%s“', 'meit' ), esc_html( get_search_query() ) );
					?>
				</h1>
				<?php get_search_form(); ?>
			</div>
		</div>
	</section>
	<?php get_template_part( 'template-parts/post-list' ); ?>
</main>
<?php
get_footer();
