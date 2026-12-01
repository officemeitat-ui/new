<?php
/**
 * Template Name: Rechtstext (schmale Spalte)
 * Template Post Type: page
 *
 * Impressum, Datenschutz, AGB: heller Kopf, gut lesbare Textspalte, kein Kontaktband.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="inhalt" class="site-main site-main--legal" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		meit_hero( array( 'style' => 'light' ) );
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--legal' ); ?>>
			<div class="entry-content is-layout-constrained has-global-padding">
				<?php the_content(); ?>
			</div>
			<p class="entry-updated">
				<?php
				/* translators: %s: Datum */
				printf( esc_html__( 'Stand: %s', 'meit' ), esc_html( get_the_modified_date() ) );
				?>
			</p>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
