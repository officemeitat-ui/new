<?php
/**
 * Ratgeber-Übersicht, Themen (Kategorien), Archive und Fallback.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();

$meit_blog  = (int) get_option( 'page_for_posts' );
$meit_paged = max( 1, (int) get_query_var( 'paged' ) );
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<?php
	if ( is_home() && ! is_front_page() && $meit_blog ) {
		meit_hero(
			array(
				'post_id' => $meit_blog,
				'style'   => 'default',
				'buttons' => array(),
			)
		);
	} elseif ( is_category() ) {
		$meit_desc = wp_strip_all_tags( category_description() );
		meit_hero(
			array(
				'style'   => 'default',
				'kicker'  => __( 'Ratgeber · Thema', 'meit' ),
				'title'   => single_cat_title( '', false ),
				/* translators: %s: Thema */
				'lead'    => $meit_desc ? $meit_desc : sprintf( __( 'Alle Artikel zum Thema %s: verständlich erklärt, aus der Praxis in Hallein.', 'meit' ), single_cat_title( '', false ) ),
				'buttons' => array(),
			)
		);
	} else {
		meit_hero(
			array(
				'style'   => 'default',
				'title'   => is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : __( 'Ratgeber', 'meit' ),
				'lead'    => is_archive() ? wp_strip_all_tags( get_the_archive_description() ) : '',
				'buttons' => array(),
			)
		);
	}
	?>
	<section class="section post-list">
		<?php meit_blog_topics(); ?>
		<?php if ( have_posts() ) : ?>
			<?php
			/*
			 * Raster ohne Lücke in der letzten Zeile (drei Spalten am PC): Bleiben neben dem großen
			 * Aufmacher 4 Karten, stehen sie zu zweit nebeneinander. Bei einem Rest von 2 wird die erste
			 * Karte breit (2 + 1, dann 3), bei einem Rest von 1 zusätzlich die letzte.
			 */
			$meit_feat  = is_home() && 1 === $meit_paged;
			$meit_count = (int) $GLOBALS['wp_query']->post_count;
			$meit_rest  = $meit_count - ( $meit_feat ? 1 : 0 );
			$meit_pairs = 4 === $meit_rest;
			$meit_mod   = ( $meit_rest > 2 && ! $meit_pairs ) ? $meit_rest % 3 : 0;
			$meit_grid  = 'post-grid' . ( $meit_pairs ? ' post-grid--paare' : '' ) . ( $meit_mod ? ' post-grid--drei' : '' );
			$meit_i     = 0;
			?>
			<div class="<?php echo esc_attr( $meit_grid ); ?>">
				<?php
				$meit_first = true;
				while ( have_posts() ) :
					the_post();
					$meit_pos = $meit_i - ( $meit_feat ? 1 : 0 ); // Stelle unter den kleinen Karten (ab 0).
					++$meit_i;
					meit_post_card(
						get_post(),
						array(
							// Der neueste Artikel steht groß am Anfang der Übersicht.
							'featured' => $meit_first && $meit_feat,
							'wide'     => $meit_mod && $meit_pos >= 0 && ( 0 === $meit_pos || ( 1 === $meit_mod && $meit_rest - 1 === $meit_pos ) ),
							'eager'    => $meit_first,
							'reveal'   => $meit_first ? 'fade' : 'zoom',
						)
					);
					$meit_first = false;
				endwhile;
				?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'prev_text' => __( 'Zurück', 'meit' ),
					'next_text' => __( 'Weiter', 'meit' ),
					// Fest auf Deutsch, damit die Vorlese-Überschrift nicht von der eingestellten WordPress-Sprache abhängt.
					'screen_reader_text' => __( 'Seitennavigation', 'meit' ),
					'aria_label'         => __( 'Seiten', 'meit' ),
				)
			);
			?>
		<?php else : ?>
			<div class="post-list__empty">
				<p><strong><?php esc_html_e( 'Hier entstehen gerade die ersten Artikel.', 'meit' ); ?></strong></p>
				<p><?php esc_html_e( 'Bis dahin beantworten wir Ihre Fragen gern persönlich. Sie können auch unseren KI-Assistenten fragen.', 'meit' ); ?></p>
				<?php meit_buttons( array( array( meit_opt( 'phone' ), meit_phone_href(), 'primary phone' ) ) ); ?>
			</div>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
