<?php
/**
 * Seite nicht gefunden.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<section class="hero hero--light hero--404">
		<div class="hero__inner">
			<div class="hero__copy">
				<p class="hero__kicker">404</p>
				<h1 class="hero__title"><?php esc_html_e( 'Diese Seite gibt es nicht (mehr).', 'meit' ); ?></h1>
				<p class="hero__lead"><?php esc_html_e( 'Vielleicht hilft die Suche – oder Sie rufen uns einfach an.', 'meit' ); ?></p>
				<?php get_search_form(); ?>
				<?php
				meit_buttons(
					array(
						array( __( 'Zur Startseite', 'meit' ), home_url( '/' ), 'primary' ),
						array( meit_opt( 'phone' ), meit_phone_href(), 'ghost phone' ),
					)
				);
				?>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
