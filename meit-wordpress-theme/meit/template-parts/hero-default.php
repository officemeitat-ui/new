<?php
/**
 * Standard-Seitenkopf: Beitragsbild mit langsamem Zoom (Ken Burns) oder Raster mit Logo-Ring,
 * Brotkrumen. Rechts eine Grafik passend zur Seite (z. B. Über uns, Kontakt) oder das Symbol der Leistung.
 * Foto-Kopf (Grafik „Foto frei zeigen“): kein Symbol, das Foto bleibt rechts klar sichtbar,
 * am Handy steht es als ganzer Bildstreifen unter dem Text.
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;

$has_image  = $hero['post'] && has_post_thumbnail( $hero['post'] );
$is_photo   = $has_image && meit_hero_is_photo( $hero['post'] );
$is_ring    = 'ring' === meit_hero_visual( $hero['post'], 'default' );
$has_image  = $has_image && ! $is_ring; // Der Ring ersetzt das blasse Hintergrundbild.
$has_visual = ! $is_photo && '' !== meit_hero_visual( $hero['post'], 'default' );
?>
<section class="hero hero--default<?php echo $has_image ? ' has-image' : ''; ?><?php echo $is_photo ? ' has-photo' : ''; ?><?php echo $has_visual ? ' has-visual' : ''; ?><?php echo $is_ring ? ' hero--ring' : ''; ?>" data-hero>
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
		<?php elseif ( ! $is_ring ) : ?>
			<div class="hero__grid"></div>
			<div class="hero__ring"><?php echo meit_logo_mark( 'hero__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
		<?php if ( ! $is_ring ) : ?>
			<div class="hero__glow"></div>
		<?php endif; ?>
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
		<?php if ( $has_visual ) : ?>
			<?php meit_hero_visual_part( $hero['post'], 'default' ); ?>
		<?php elseif ( $hero['icon'] && ! $is_photo ) : ?>
			<div class="hero__icon-tile" aria-hidden="true" data-tilt>
				<span class="hero__icon-orbit"></span>
				<?php echo meit_icon( $hero['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endif; ?>
	</div>
</section>
