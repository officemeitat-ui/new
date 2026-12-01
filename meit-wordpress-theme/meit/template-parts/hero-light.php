<?php
/**
 * Heller, schlichter Seitenkopf (z. B. für Rechtstexte oder Blog).
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="hero hero--light">
	<div class="hero__inner">
		<div class="hero__copy">
			<?php meit_breadcrumbs(); ?>
			<?php if ( $hero['kicker'] ) : ?>
				<p class="hero__kicker"><?php echo esc_html( $hero['kicker'] ); ?></p>
			<?php endif; ?>
			<h1 class="hero__title"><?php echo wp_kses( $hero['title'], array( 'br' => array(), 'em' => array() ) ); ?></h1>
			<?php if ( $hero['lead'] ) : ?>
				<p class="hero__lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>
