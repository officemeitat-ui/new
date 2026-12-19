<?php
/**
 * Beitragsliste als Karten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="section post-list">
	<?php if ( have_posts() ) : ?>
		<div class="post-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'post-card' ); ?> data-reveal="zoom">
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'meit-card' ); ?></a>
					<?php endif; ?>
					<div class="post-card__body">
						<p class="post-card__meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( meit_date() ); ?></time></p>
						<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					</div>
				</article>
			<?php endwhile; ?>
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
		<p class="post-list__empty"><?php esc_html_e( 'Noch keine Beiträge vorhanden.', 'meit' ); ?></p>
	<?php endif; ?>
</section>
