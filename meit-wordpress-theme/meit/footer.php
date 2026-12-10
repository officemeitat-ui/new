<?php
/**
 * Fußbereich: Kontaktband, Fußzeile mit NAP, Leistungen und Rechtlichem.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

if ( meit_show_cta_band() ) {
	get_template_part( 'template-parts/cta-band' );
}
?>
<footer class="site-footer">
	<div class="site-footer__inner">
		<div class="site-footer__brand">
			<?php meit_logo( 'footer' ); ?>
			<p><?php esc_html_e( 'IT-Betreuung, IT-Sicherheit und Managed Security für Unternehmen und Privatkunden in Hallein, Salzburg und im Tennengau.', 'meit' ); ?></p>
			<p class="site-footer__area"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Hallein · Tennengau · Stadt Salzburg', 'meit' ); ?></p>
			<?php
			$socials = array_filter(
				array(
					'linkedin'  => meit_opt( 'linkedin' ),
					'facebook'  => meit_opt( 'facebook' ),
					'instagram' => meit_opt( 'instagram' ),
				)
			);
			if ( $socials ) :
				?>
				<ul class="site-footer__social">
					<?php foreach ( $socials as $net => $url ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank" aria-label="<?php echo esc_attr( ucfirst( $net ) ); ?>"><?php echo meit_icon( $net ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php
		// Linklisten: am Handy zum Aufklappen (main.js schließt sie dort), sonst und ohne JavaScript offen.
		$folds = array(
			'footer'       => __( 'Leistungen', 'meit' ),
			'footer_tools' => __( 'Selbst testen & Wissen', 'meit' ),
		);
		foreach ( $folds as $location => $title ) :
			?>
			<details class="site-footer__col site-footer__fold" open>
				<summary class="site-footer__sum"><h2 class="site-footer__title"><?php echo esc_html( $title ); ?></h2><span class="site-footer__chev" aria-hidden="true"></span></summary>
				<?php meit_footer_menu( $location ); ?>
			</details>
		<?php endforeach; ?>

		<div class="site-footer__col">
			<h2 class="site-footer__title"><?php esc_html_e( 'Kontakt', 'meit' ); ?></h2>
			<address class="site-footer__address">
				<strong><?php echo esc_html( meit_opt( 'company' ) ); ?></strong><br>
				<?php echo esc_html( meit_opt( 'street' ) ); ?><br>
				<?php echo esc_html( meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) ); ?>, <?php esc_html_e( 'Österreich', 'meit' ); ?><br>
				<a href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo esc_html( meit_opt( 'phone' ) ); ?></a><br>
				<a href="mailto:<?php echo esc_attr( antispambot( meit_opt( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( meit_opt( 'email' ) ) ); ?></a>
			</address>
			<p class="site-footer__hours"><?php echo meit_hours_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php echo meit_open_status( 'meit-open--card site-footer__open-status' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( meit_maps_href() ) : ?>
				<a class="site-footer__maps" href="<?php echo esc_url( meit_maps_href() ); ?>" target="_blank" rel="noopener"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Route planen', 'meit' ); ?></a><br>
			<?php endif; ?>
			<?php if ( meit_opt( 'google_profile' ) ) : ?>
				<a class="site-footer__maps" href="<?php echo esc_url( meit_opt( 'google_profile' ) ); ?>" target="_blank" rel="noopener"><?php echo meit_icon( 'sparkles' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Bewertungen auf Google', 'meit' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<div class="site-footer__bottom">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . meit_opt( 'company' ) . ' · ' . meit_opt( 'city' ) . ' | ' . meit_opt( 'region' ) ); ?> <span class="site-footer__rights"><span class="site-footer__dot" aria-hidden="true">· </span><?php esc_html_e( 'Alle Rechte vorbehalten', 'meit' ); ?></span></p>
		<div class="site-footer__legal">
			<?php meit_footer_menu( 'legal' ); ?>
			<?php if ( 'off' !== meit_scheme_mode() ) : ?>
				<button type="button" class="fx-switch" role="switch" aria-checked="false" data-scheme-switch hidden>
					<span class="fx-switch__track" aria-hidden="true"><span class="fx-switch__thumb"></span></span>
					<?php esc_html_e( 'Dunkle Ansicht', 'meit' ); ?>
				</button>
			<?php endif; ?>
			<?php if ( meit_opt( 'effects' ) ) : ?>
				<button type="button" class="fx-switch" role="switch" aria-checked="true" data-fx-toggle hidden>
					<span class="fx-switch__track" aria-hidden="true"><span class="fx-switch__thumb"></span></span>
					<?php esc_html_e( 'Animationen', 'meit' ); ?>
				</button>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php
if ( meit_opt( 'quick_contact' ) && ! is_page( 'contact' ) ) {
	get_template_part( 'template-parts/quick-contact' ); // bringt das Assistenz-Fenster mit.
} elseif ( meit_assistant_needed() ) {
	get_template_part( 'template-parts/assistant' ); // Rückruf-Fenster für Kontaktband und Kontakt-Grafik.
}
wp_footer();
?>
</body>
</html>
