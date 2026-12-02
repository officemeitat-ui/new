<?php
/**
 * Großer Abschluss über der Fußzeile: „Reden wir über Ihre IT.“
 * Riesige Überschrift, runder Anruf-Button mit umlaufender Schrift, Kontaktdaten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$contact = meit_page_by_slug( 'contact' );
$phone   = meit_opt( 'phone' );
$mail    = antispambot( meit_opt( 'email' ) );
?>
<section class="cta-band" id="kontakt" aria-labelledby="cta-band-title">
	<div class="cta-band__glow" aria-hidden="true"></div>
	<div class="cta-band__ring" aria-hidden="true"><?php echo meit_logo_mark( 'cta-band__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<div class="cta-band__inner">
		<p class="eyebrow"><?php esc_html_e( 'Kontakt', 'meit' ); ?></p>
		<h2 id="cta-band-title" class="cta-band__title"><?php echo wp_kses( __( 'Reden wir über <em>Ihre IT.</em>', 'meit' ), array( 'em' => array() ) ); ?></h2>
		<div class="cta-band__grid">
			<div class="cta-band__copy">
				<?php echo meit_open_status( 'meit-open--cta' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p><?php esc_html_e( 'Ein kurzes Gespräch reicht meist, um zu sehen, wo Ihre IT steht und was sie braucht – unverbindlich, persönlich und ohne Fachchinesisch.', 'meit' ); ?></p>
				<div class="hero-actions">
					<a class="btn btn--primary" href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo meit_icon( 'phone', 'btn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $phone ); ?></span></a>
					<?php if ( $contact && ! is_page( $contact->ID ) ) : ?>
						<a class="btn btn--ghost" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><span><?php esc_html_e( 'Anfrage senden', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
				</div>
			</div>
			<a class="cta-band__circle" href="<?php echo esc_url( meit_phone_href() ); ?>">
				<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Jetzt anrufen: %s', 'meit' ), $phone ) ); ?></span>
				<svg class="cta-band__circle-text" viewBox="0 0 200 200" aria-hidden="true" focusable="false">
					<defs><path id="meit-cta-circle" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0" /></defs>
					<text><textPath href="#meit-cta-circle" startOffset="0"><?php esc_html_e( 'Jetzt anrufen · Persönlich · Aus Hallein · ', 'meit' ); ?></textPath></text>
				</svg>
				<span class="cta-band__circle-icon" aria-hidden="true"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</a>
		</div>
		<ul class="cta-band__facts">
			<li><span><?php esc_html_e( 'E-Mail', 'meit' ); ?></span><a href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo esc_html( $mail ); ?></a></li>
			<li><span><?php esc_html_e( 'Adresse', 'meit' ); ?></span><?php if ( meit_opt( 'maps_url' ) ) : ?><a href="<?php echo esc_url( meit_opt( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( meit_address_line() ); ?></a><?php else : ?><p><?php echo esc_html( meit_address_line() ); ?></p><?php endif; ?></li>
			<li><span><?php esc_html_e( 'Erreichbar', 'meit' ); ?></span><p><?php echo meit_hours_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p></li>
		</ul>
	</div>
</section>
