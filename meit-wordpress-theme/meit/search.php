<?php
/**
 * Suchergebnisse.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$meit_query = trim( (string) get_search_query( false ) );
$meit_found = '' !== $meit_query ? (int) $wp_query->found_posts : 0;
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<section class="hero hero--light hero--search">
		<div class="hero__inner">
			<div class="hero__copy">
				<p class="hero__kicker"><?php esc_html_e( 'Suche', 'meit' ); ?></p>
				<h1 class="hero__title">
					<?php
					if ( '' === $meit_query ) {
						esc_html_e( 'Website durchsuchen', 'meit' );
					} else {
						/* translators: %s: Suchbegriff */
						printf( esc_html__( 'Ergebnisse für „%s“', 'meit' ), esc_html( get_search_query() ) );
					}
					?>
				</h1>
				<?php if ( '' !== $meit_query ) : ?>
					<p class="hero__lead search-count" role="status">
						<?php
						if ( $meit_found ) {
							/* translators: %s: Anzahl der Treffer */
							echo esc_html( sprintf( _n( '%s Treffer', '%s Treffer', $meit_found, 'meit' ), number_format_i18n( $meit_found ) ) );
						} else {
							esc_html_e( 'Kein Treffer', 'meit' );
						}
						?>
					</p>
				<?php endif; ?>
				<?php get_search_form(); ?>
			</div>
		</div>
	</section>
	<?php get_template_part( 'template-parts/search-results' ); ?>
</main>
<?php
get_footer();
