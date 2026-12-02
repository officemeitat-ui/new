<?php
/**
 * Standard-Seitenkopf: dunkel, Beitragsbild mit langsamem Zoom (Ken Burns) oder
 * abstraktes Raster, Symbol der Leistung, Brotkrumen.
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;

$has_image = $hero['post'] && has_post_thumbnail( $hero['post'] );
?>
<section class="hero hero--default<?php echo $has_image ? ' has-image' : ''; ?>" data-hero>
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
			<div class="hero__ring"><?php echo meit_logo_mark( 'hero__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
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
			<?php meit_buttons( $hero['buttons'] ); ?>
		</div>
		<?php if ( $hero['icon'] ) : ?>
			<div class="hero__icon-tile" aria-hidden="true" data-tilt>
				<span class="hero__icon-orbit"></span>
				<?php echo meit_icon( $hero['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endif; ?>
	</div>
</section>
