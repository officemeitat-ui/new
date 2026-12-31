<?php
/**
 * Template Name: Rechtstext (schmale Spalte)
 * Template Post Type: page
 *
 * Impressum, Datenschutz, AGB: heller Kopf, gut lesbare Textspalte, kein Kontaktband.
 * Lange Texte (ab vier Zwischenüberschriften) bekommen ein Inhaltsverzeichnis, das am Computer
 * neben dem Text mitläuft und am Handy eingeklappt darüber steht, dazu einen Druck-Knopf.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$meit_html = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	$meit_html = str_replace( ']]>', ']]&gt;', $meit_html );
	$meit_toc  = meit_article_toc( $meit_html );
	/** Ab wie vielen Zwischenüberschriften (H2) ein Rechtstext ein Inhaltsverzeichnis bekommt; 0 = nie. */
	$meit_min     = (int) apply_filters( 'meit_legal_toc_min', 4, get_the_ID() );
	$meit_has_toc = $meit_min > 0 && count( $meit_toc ) >= $meit_min;
	// Sind Überschriften selbst nummeriert („1. Geltungsbereich“), keine zweite Zählung davor.
	$meit_numbered = (bool) array_filter(
		$meit_toc,
		function ( $meit_item ) {
			return (bool) preg_match( '/^(?:§\s*)?\d+[.)]?\s/u', $meit_item[1] );
		}
	);
	?>
	<main id="inhalt" class="site-main site-main--legal<?php echo $meit_has_toc ? ' site-main--legal-toc' : ''; ?>" tabindex="-1">
		<?php meit_hero( array( 'style' => 'light' ) ); ?>
		<div class="legal<?php echo $meit_has_toc ? ' legal--toc' : ''; ?>"<?php echo $meit_has_toc ? ' data-article' : ''; ?>>
			<?php if ( $meit_has_toc ) : ?>
				<aside class="legal__aside article__aside">
					<details class="article__toc<?php echo $meit_numbered ? ' article__toc--plain' : ''; ?>" data-toc>
						<summary><?php esc_html_e( 'Inhalt', 'meit' ); ?><?php echo meit_icon( 'chevron-down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
						<nav aria-label="<?php esc_attr_e( 'Inhalt dieser Seite', 'meit' ); ?>">
							<ol>
								<?php foreach ( $meit_toc as $meit_item ) : ?>
									<li><a href="#<?php echo esc_attr( $meit_item[0] ); ?>"><?php echo esc_html( $meit_item[1] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
					</details>
					<button type="button" class="legal__print" data-print><?php echo meit_icon( 'printer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Drucken oder als PDF sichern', 'meit' ); ?></span></button>
				</aside>
			<?php endif; ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--legal' ); ?>>
				<div class="entry-content is-layout-constrained has-global-padding">
					<?php echo $meit_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
				<p class="entry-updated">
					<?php
					/* translators: %s: Datum */
					printf( esc_html__( 'Stand: %s', 'meit' ), esc_html( meit_date( null, true ) ) );
					?>
				</p>
			</article>
		</div>
	</main>
	<?php
endwhile;

get_footer();
