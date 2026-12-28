<?php
/**
 * Seitenkopf der Startseite: großes Statement, daneben das leuchtende Logo mit Höhenlinien (assets/js/linien.js, seit 2.58.0
 * wieder Standard, am Handy über dem Text). Im Customizer stattdessen wählbar: Kurz-Check oder Status-Karte vor einem Hintergrund, der beim
 * Scrollen heranzoomt (Höhenlinien oder Netzwerk).
 * Dort steht das ruhende Bild sofort da; motion.js blendet die bewegte Fassung darüber ein.
 *
 * @package meit
 * @var array $hero
 */

defined( 'ABSPATH' ) || exit;

$meit_card   = function_exists( 'meit_hero_card' ) ? meit_hero_card() : 'linien';
$meit_ruhig  = 'check' === $meit_card; // Kurz-Check: kein Logo und keine Linien im Hintergrund.
$meit_linien = 'linien' === $meit_card; // Ganzes Logo als Gipfel; alles andere tritt zurück.
if ( $meit_linien ) {
	wp_enqueue_script( 'meit-linien', MEIT_URI . '/assets/js/linien.js', array(), meit_asset_version( 'assets/js/linien.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
?>
<section class="hero hero--home<?php echo $meit_linien ? ' hero--linien' : ( $meit_ruhig ? ' hero--ruhig' : '' ); ?>" data-hero>
	<div class="hero__bg" data-zoom-scroll aria-hidden="true">
		<?php if ( ! $meit_ruhig ) : ?>
		<div class="hero__grid"></div>
		<?php endif; ?>
		<?php
		$meit_video = meit_opt( 'hero_video' ) ? wp_get_attachment_url( (int) meit_opt( 'hero_video' ) ) : '';
		if ( $meit_video ) :
			?>
			<video class="hero__video" data-src="<?php echo esc_url( $meit_video ); ?>" muted loop playsinline preload="none" tabindex="-1"></video>
		<?php endif; ?>
		<?php if ( ! $meit_linien && ! $meit_ruhig ) : ?>
		<?php $meit_pattern = meit_hero_pattern(); ?>
		<canvas class="hero__canvas" data-net="<?php echo esc_attr( $meit_pattern ); ?>" aria-hidden="true"></canvas>
		<div class="hero__ring"><?php echo meit_logo_mark( 'hero__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php if ( 'contour' === $meit_pattern ) : ?>
			<div class="hero__contours"></div>
		<?php else : ?>
			<svg class="hero__network" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice">
				<g class="net-lines">
					<path d="M120 520 L330 380 L560 450 L760 300 L980 360 L1120 220" />
					<path d="M200 180 L330 380 L470 250 L760 300 L860 120" />
					<path d="M560 450 L640 620 L900 560 L980 360" />
					<path d="M470 250 L620 140 L860 120 L1050 90" />
					<path d="M60 330 L200 180 L330 380" />
				</g>
				<g class="net-nodes">
					<circle cx="120" cy="520" r="4" /><circle cx="330" cy="380" r="6" /><circle cx="560" cy="450" r="4" />
					<circle cx="760" cy="300" r="7" /><circle cx="980" cy="360" r="5" /><circle cx="1120" cy="220" r="4" />
					<circle cx="200" cy="180" r="5" /><circle cx="470" cy="250" r="4" /><circle cx="860" cy="120" r="5" />
					<circle cx="640" cy="620" r="4" /><circle cx="900" cy="560" r="5" /><circle cx="620" cy="140" r="3" />
					<circle cx="1050" cy="90" r="3" /><circle cx="60" cy="330" r="3" />
				</g>
				<g class="net-pulses">
					<circle r="3"><animateMotion dur="7s" repeatCount="indefinite" path="M120 520 L330 380 L560 450 L760 300 L980 360 L1120 220" /></circle>
					<circle r="3"><animateMotion dur="9s" begin="2s" repeatCount="indefinite" path="M200 180 L330 380 L470 250 L760 300 L860 120" /></circle>
					<circle r="3"><animateMotion dur="6s" begin="1s" repeatCount="indefinite" path="M560 450 L640 620 L900 560 L980 360" /></circle>
				</g>
			</svg>
		<?php endif; ?>
			<div class="hero__glow"></div>
		<?php endif; ?>
	</div>

	<?php if ( $meit_linien ) : ?>
		<canvas class="linien" aria-hidden="true"></canvas>
	<?php endif; ?>

	<div class="hero__inner">
		<div class="hero__copy">
			<?php if ( $hero['kicker'] && ! $meit_linien && ! $meit_ruhig ) : ?>
				<p class="hero__kicker"><span class="pulse-dot" aria-hidden="true"></span><?php echo esc_html( $hero['kicker'] ); ?></p>
			<?php endif; ?>
			<h1 class="hero__title" aria-label="<?php echo esc_attr( wp_strip_all_tags( $hero['title'] ) ); ?>"><?php echo meit_hero_title_html( $hero['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $hero['lead'] ) : ?>
				<p class="hero__lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
			<?php meit_buttons( $hero['buttons'] ); ?>
			<?php if ( $meit_linien || $meit_ruhig ) : ?>
				<p class="kopf-status"><?php echo meit_open_status(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php else : ?>
			<ul class="hero__trust" aria-label="<?php esc_attr_e( 'Unsere Stärken', 'meit' ); ?>">
				<li><?php echo meit_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Persönlicher Ansprechpartner', 'meit' ); ?></li>
				<li><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Vor Ort im Tennengau', 'meit' ); ?></li>
				<li><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Security & Backup im Blick', 'meit' ); ?></li>
			</ul>
			<?php endif; ?>
		</div>

		<?php if ( $meit_linien ) : ?>
		<div class="hero__visual kopf" aria-hidden="true">
			<?php // Lichtschein hinter Ring und Strich; das Logo selbst bleibt unverändert. ?>
			<svg class="kopf__schein" viewBox="0 0 800 586" focusable="false"><path class="kopf__schein-weit" d="M486 448A259 259 0 1 1 496 192M275 22V130"/><path class="kopf__schein-nah" d="M486 448A259 259 0 1 1 496 192M275 22V130"/></svg>
			<?php
			// Das ganze Original-Logo in drei Teilen (Ring, Strich, Schrift), damit es sich beim Laden zusammensetzen kann.
			// Zweite Fassung für die dunkle Ansicht: dasselbe Logo als Negativ.
			foreach ( array( 'hell' => 'me-it-logo-800.png', 'dunkel' => 'me-it-logo-dunkel-800.png' ) as $meit_k => $meit_f ) :
				$meit_img = '<image href="' . esc_url( MEIT_URI . '/assets/img/' . $meit_f ) . '" width="800" height="586"';
				$meit_id  = 'kopf-' . $meit_k;
				?>
				<svg class="kopf__logo kopf__logo--<?php echo esc_attr( $meit_k ); ?>" viewBox="0 0 800 586" focusable="false">
					<defs>
						<mask id="<?php echo esc_attr( $meit_id ); ?>-zug" maskUnits="userSpaceOnUse" x="0" y="0" width="800" height="586"><path class="kopf__zug" pathLength="100" d="M486 448A259 259 0 1 1 496 192" fill="none" stroke="#fff" stroke-width="90"/></mask>
						<clipPath id="<?php echo esc_attr( $meit_id ); ?>-ring"><path d="M0 0H254V204H150V466H800V586H0ZM297 0H800V204H297Z"/></clipPath>
						<clipPath id="<?php echo esc_attr( $meit_id ); ?>-strich"><path d="M254 0H297V150H254Z"/></clipPath>
						<clipPath id="<?php echo esc_attr( $meit_id ); ?>-wort"><path d="M150 204H800V466H150Z"/></clipPath>
					</defs>
					<?php // phpcs:disable WordPress.Security.EscapeOutput ?>
					<g clip-path="url(#<?php echo $meit_id; ?>-ring)"><?php echo $meit_img; ?> mask="url(#<?php echo $meit_id; ?>-zug)"/></g>
					<g class="kopf__strich"><?php echo $meit_img; ?> clip-path="url(#<?php echo $meit_id; ?>-strich)"/></g>
					<g class="kopf__wort"><?php echo $meit_img; ?> clip-path="url(#<?php echo $meit_id; ?>-wort)"/></g>
					<?php // phpcs:enable ?>
				</svg>
			<?php endforeach; ?>
		</div>
		<?php elseif ( 'check' === $meit_card ) : ?>
		<div class="hero__visual hero__visual--check">
			<?php meit_herocheck_html(); ?>
		</div>
		<?php else : ?>
		<div class="hero__visual" aria-hidden="true">
			<div class="status-panel" data-tilt>
				<div class="status-panel__head">
					<span class="status-panel__dots"><i></i><i></i><i></i></span>
					<span><?php esc_html_e( 'IT-Status · Ihr Betrieb', 'meit' ); ?></span>
					<span class="status-panel__live"><?php esc_html_e( 'Live', 'meit' ); ?></span>
				</div>
				<ul class="status-panel__rows">
					<li style="--d:0"><?php echo meit_icon( 'radar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'EDR & Virenschutz', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'aktiv', 'meit' ); ?></b></li>
					<li style="--d:1"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Firewall', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'geschützt', 'meit' ); ?></b></li>
					<li style="--d:2"><?php echo meit_icon( 'backup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Backup 02:00 Uhr', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'geprüft', 'meit' ); ?></b></li>
					<li style="--d:3"><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Windows-Updates', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'aktuell', 'meit' ); ?></b></li>
					<li style="--d:4"><?php echo meit_icon( 'cloud' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Microsoft 365', 'meit' ); ?></span><b class="ok"><?php esc_html_e( 'gesichert', 'meit' ); ?></b></li>
				</ul>
				<svg class="status-panel__graph" viewBox="0 0 300 60" preserveAspectRatio="none">
					<path class="area" d="M0 45 C30 40 45 20 70 28 S120 50 150 30 S210 8 240 22 S285 30 300 18 V60 H0Z" />
					<path class="line" d="M0 45 C30 40 45 20 70 28 S120 50 150 30 S210 8 240 22 S285 30 300 18" />
				</svg>
				<div class="status-panel__foot"><?php echo meit_logo_badge( 'status-panel__mark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Betreut aus Hallein', 'meit' ); ?></span></div>
			</div>
			<div class="float-chip float-chip--a"><?php echo meit_icon( 'check-circle' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Wiederherstellung getestet', 'meit' ); ?></div>
			<div class="float-chip float-chip--b"><?php echo meit_icon( 'zap' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Bedrohung isoliert', 'meit' ); ?></div>
		</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $meit_linien ) : ?>
	<a class="hero__scroll" href="#inhalt" aria-label="<?php esc_attr_e( 'Zum Inhalt scrollen', 'meit' ); ?>"><span></span></a>
	<?php endif; ?>
</section>
