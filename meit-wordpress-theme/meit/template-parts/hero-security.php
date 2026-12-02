<?php
/**
 * Security-Seitenkopf (EDR / MDR / SOC): Radar mit Erkennungen, die neutralisiert werden,
 * und ein Live-Protokoll des Security Operations Centers.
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

		<div class="hero__visual" aria-hidden="true">
			<div class="radar" data-tilt>
				<div class="radar__rings"></div>
				<div class="radar__sweep"></div>
				<span class="radar__blip" style="--x:28%;--y:34%;--t:0s"></span>
				<span class="radar__blip" style="--x:68%;--y:26%;--t:1.6s"></span>
				<span class="radar__blip" style="--x:62%;--y:70%;--t:3.1s"></span>
				<span class="radar__blip" style="--x:22%;--y:66%;--t:4.4s"></span>
				<span class="radar__core"><?php echo meit_logo_mark( 'radar__mark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</div>
			<div class="soc-feed">
				<div class="soc-feed__head"><span class="pulse-dot"></span><?php esc_html_e( 'SOC · Ereignisprotokoll', 'meit' ); ?></div>
				<ol class="soc-feed__list">
					<li style="--d:0"><time>02:14</time><span><?php esc_html_e( 'Verdächtiger PowerShell-Aufruf · Laptop-07', 'meit' ); ?></span><b class="warn"><?php esc_html_e( 'erkannt', 'meit' ); ?></b></li>
					<li style="--d:1"><time>02:14</time><span><?php esc_html_e( 'Gerät vom Netzwerk isoliert', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'gestoppt', 'meit' ); ?></b></li>
					<li style="--d:2"><time>02:31</time><span><?php esc_html_e( 'Analyse abgeschlossen, Ursache entfernt', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'bereinigt', 'meit' ); ?></b></li>
					<li style="--d:3"><time>07:30</time><span><?php esc_html_e( 'Bericht an Ihre Geschäftsführung', 'meit' ); ?></span><b class="info"><?php esc_html_e( 'gesendet', 'meit' ); ?></b></li>
				</ol>
			</div>
		</div>
	</div>
</section>
