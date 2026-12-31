<?php
/**
 * Seite nicht gefunden: dunkler Seitenkopf mit Netzwerk, „404“ mit Glitch-Effekt,
 * Vorschläge passend zur aufgerufenen Adresse, Suche, Telefon, KI-Assistent und die wichtigsten Seiten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();

$meit_links = array(
	'services'            => __( 'Dienstleistungen', 'meit' ),
	'edr-mdr-soc'         => __( 'EDR, MDR & SOC', 'meit' ),
	'it-sicherheitscheck' => __( 'IT-Sicherheits-Check', 'meit' ),
	'privatkunden'        => __( 'Privatkunden', 'meit' ),
	'contact'             => __( 'Kontakt', 'meit' ),
);
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<section class="hero hero--404" data-hero>
		<div class="hero__bg" aria-hidden="true">
			<div class="hero__grid"></div>
			<?php $meit_pattern = meit_hero_pattern(); ?>
			<canvas class="hero__canvas" data-net="<?php echo esc_attr( $meit_pattern ); ?>"></canvas>
			<?php if ( 'contour' === $meit_pattern ) : ?>
				<div class="hero__contours"></div>
			<?php endif; ?>
			<div class="hero__glow"></div>
		</div>
		<div class="hero__inner">
			<div class="hero__copy">
				<p class="hero__kicker"><span class="pulse-dot pulse-dot--warn" aria-hidden="true"></span><span class="e404__kicker-text"><?php esc_html_e( 'Fehler 404 · Verbindung unterbrochen', 'meit' ); ?></span></p>
				<p class="e404__code" data-text="404" aria-hidden="true">404</p>
				<h1 class="hero__title"><?php echo meit_hero_title_html( __( 'Diese Seite ist <em>nicht erreichbar.</em>', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
				<p class="hero__lead"><?php esc_html_e( 'Vielleicht wurde sie verschoben, oder in der Adresse hat sich ein Tippfehler eingeschlichen. Suchen Sie hier weiter oder fragen Sie uns direkt.', 'meit' ); ?></p>
				<?php $meit_guess = function_exists( 'meit_404_suggestions' ) ? meit_404_suggestions() : array(); ?>
				<?php if ( $meit_guess ) : ?>
					<div class="e404__guess">
						<p class="e404__guess-title" id="e404-guess"><?php esc_html_e( 'Meinten Sie vielleicht:', 'meit' ); ?></p>
						<ul class="e404__guess-list" aria-labelledby="e404-guess">
							<?php foreach ( $meit_guess as $meit_hit ) : ?>
								<li>
									<a href="<?php echo esc_url( $meit_hit['url'] ); ?>">
										<span class="e404__guess-icon" aria-hidden="true"><?php echo meit_icon( $meit_hit['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
										<span class="e404__guess-text"><small><?php echo esc_html( $meit_hit['kind'] ); ?></small><strong><?php echo esc_html( $meit_hit['title'] ); ?></strong></span>
										<?php echo meit_icon( 'arrow-right', 'e404__guess-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<?php get_search_form(); ?>
				<?php
				$meit_buttons = array(
					array( __( 'Zur Startseite', 'meit' ), home_url( '/' ), 'primary' ),
					array( meit_opt( 'phone' ), meit_phone_href(), 'ghost phone' ),
				);
				if ( function_exists( 'meit_chat_active' ) && meit_chat_active() ) {
					$meit_buttons[] = array( __( 'KI-Assistent fragen', 'meit' ), '#ki-assistent', 'ghost needs-js' );
				}
				meit_buttons( $meit_buttons );
				?>
				<ul class="e404__links" aria-label="<?php esc_attr_e( 'Beliebte Seiten', 'meit' ); ?>">
					<?php foreach ( $meit_links as $meit_slug => $meit_label ) : ?>
						<?php $meit_page = meit_page_by_slug( $meit_slug ); ?>
						<?php if ( $meit_page ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $meit_page ) ); ?>"><?php echo esc_html( $meit_label ); ?></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
