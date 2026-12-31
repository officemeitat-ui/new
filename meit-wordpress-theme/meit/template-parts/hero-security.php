<?php
/**
 * Security-Seitenkopf: Text links, rechts eine Grafik passend zur Seite
 * (Radar + SOC-Protokoll, IT-Notfall, Sicherheits-Check, Phishing-Mail, Passwort, NIS2, Werkzeugkasten).
 * Welche Grafik erscheint, bestimmt meit_hero_visual().
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="hero hero--security" data-hero>
	<div class="hero__bg" data-zoom-scroll aria-hidden="true">
		<div class="hero__grid"></div>
		<div class="hero__glow"></div>
	</div>

	<div class="hero__inner">
		<div class="hero__copy">
			<?php meit_breadcrumbs(); ?>
			<?php if ( $hero['kicker'] ) : ?>
				<p class="hero__kicker"><span class="pulse-dot" aria-hidden="true"></span><?php echo esc_html( $hero['kicker'] ); ?></p>
			<?php endif; ?>
			<h1 class="hero__title" aria-label="<?php echo esc_attr( wp_strip_all_tags( $hero['title'] ) ); ?>"><?php echo meit_hero_title_html( $hero['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $hero['lead'] ) : ?>
				<p class="hero__lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
			<?php meit_buttons( $hero['buttons'] ); ?>
		</div>

		<?php meit_hero_visual_part( $hero['post'] ); ?>
	</div>
</section>
