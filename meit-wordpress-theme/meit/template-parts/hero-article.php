<?php
/**
 * Seitenkopf eines Ratgeber-Artikels: Thema, Titel, Einleitung, Autor, Datum, Lesezeit.
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;

$has_image = $hero['post'] && has_post_thumbnail( $hero['post'] );
$photo     = function_exists( 'meit_media_id' ) ? meit_media_id( 'michael' ) : 0;
$published = get_the_date( 'U', $hero['post'] );
$modified  = get_the_modified_date( 'U', $hero['post'] );
?>
<section class="hero hero--default hero--article<?php echo $has_image ? ' has-image' : ''; ?>" data-hero>
	<div class="hero__bg" data-zoom-scroll aria-hidden="true">
		<?php if ( $has_image ) : ?>
			<div class="hero__image">
				<?php
				echo get_the_post_thumbnail(
					$hero['post'],
					'meit-hero',
					array(
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'alt'           => '',
						'sizes'         => '100vw',
					)
				);
				?>
			</div>
		<?php else : ?>
			<div class="hero__grid"></div>
		<?php endif; ?>
		<div class="hero__glow"></div>
	</div>

	<div class="hero__inner">
		<div class="hero__copy">
			<?php meit_breadcrumbs(); ?>
			<?php if ( $hero['kicker'] ) : ?>
				<p class="hero__kicker"><?php echo esc_html( $hero['kicker'] ); ?></p>
			<?php endif; ?>
			<h1 class="hero__title" aria-label="<?php echo esc_attr( wp_strip_all_tags( $hero['title'] ) ); ?>"><?php echo meit_hero_title_html( $hero['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $hero['lead'] ) : ?>
				<p class="hero__lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
			<p class="hero__meta">
				<?php
				if ( $photo ) {
					echo wp_get_attachment_image(
						$photo,
						'thumbnail',
						false,
						array(
							'alt'     => '',
							'class'   => 'hero__meta-photo',
							'loading' => 'eager',
						)
					);
				}
				?>
				<span class="hero__meta-author"><?php echo esc_html( meit_opt( 'founder' ) ); ?></span>
				<time datetime="<?php echo esc_attr( get_the_date( 'c', $hero['post'] ) ); ?>"><?php echo esc_html( get_the_date( 'j. F Y', $hero['post'] ) ); ?></time>
				<?php if ( $modified - $published > DAY_IN_SECONDS ) : ?>
					<span>
						<?php
						/* translators: %s: Datum */
						printf( esc_html__( 'aktualisiert am %s', 'meit' ), esc_html( get_the_modified_date( 'j. F Y', $hero['post'] ) ) );
						?>
					</span>
				<?php endif; ?>
				<span><?php echo esc_html( meit_reading_time_text( $hero['post'] ) ); ?></span>
			</p>
		</div>
	</div>
</section>
