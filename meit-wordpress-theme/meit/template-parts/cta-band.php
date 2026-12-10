<?php
/**
 * Großer Abschluss über der Fußzeile: „Reden wir über Ihre IT.“
 * Riesige Überschrift, Foto des Ansprechpartners mit rundem Anruf-Button (umlaufende Schrift)
 * und Kontaktdaten als anklickbare Karten: E-Mail öffnet das Mailprogramm, die Adresse
 * Google Maps (neues Fenster), „Rückruf“ das Rückruf-Formular.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$contact   = meit_page_by_slug( 'contact' );
$phone     = meit_opt( 'phone' );
$mail      = antispambot( sanitize_email( (string) meit_opt( 'email' ) ) );
$addr      = meit_address_line();
$maps      = meit_maps_href();
$callback  = function_exists( 'meit_callback_active' ) && meit_callback_active();
$photo_id  = meit_opt( 'cta_photo' ) ? meit_media_id( 'michael' ) : 0;
// Auf Seiten, die den Ansprechpartner schon groß zeigen, nicht noch einmal.
if ( $photo_id && is_singular() && has_block( 'meit/ansprechpartner', get_queried_object_id() ) ) {
	$photo_id = 0;
}
$photo = $photo_id ? wp_get_attachment_image(
	$photo_id,
	'medium_large',
	false,
	array(
		'class'    => 'cta-band__photo',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => '(min-width: 900px) 20rem, 1px',
		'alt'      => sprintf( /* translators: %s: Name */ __( '%s, Ihr Ansprechpartner', 'meit' ), meit_opt( 'founder' ) ),
	)
) : '';
?>
<section class="cta-band<?php echo $photo ? ' cta-band--photo' : ''; ?>" id="kontakt" aria-labelledby="cta-band-title">
	<div class="cta-band__glow" aria-hidden="true"></div>
	<div class="cta-band__ring" aria-hidden="true"><?php echo meit_logo_mark( 'cta-band__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<div class="cta-band__inner">
		<div class="cta-band__main">
			<p class="eyebrow"><?php esc_html_e( 'Kontakt', 'meit' ); ?></p>
			<h2 id="cta-band-title" class="cta-band__title"><?php echo wp_kses( __( 'Reden wir über <em>Ihre IT.</em>', 'meit' ), array( 'em' => array() ) ); ?></h2>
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
		</div>
		<div class="cta-band__aside">
			<?php if ( $photo ) : ?>
				<figure class="cta-band__person">
					<div class="cta-band__frame"><?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<figcaption><strong><?php echo esc_html( meit_opt( 'founder' ) ); ?></strong><span><?php esc_html_e( 'Ihr Ansprechpartner', 'meit' ); ?></span></figcaption>
				</figure>
			<?php endif; ?>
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
			<?php if ( $mail ) : ?>
				<li>
					<a class="cta-fact" href="<?php echo esc_attr( 'mailto:' . $mail ); ?>">
						<span class="cta-fact__icon" aria-hidden="true"><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="cta-fact__label"><?php esc_html_e( 'E-Mail', 'meit' ); ?></span>
						<span class="cta-fact__value"><?php echo esc_html( $mail ); ?></span>
						<span class="cta-fact__go" aria-hidden="true"><?php esc_html_e( 'Nachricht schreiben', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					</a>
				</li>
			<?php endif; ?>
			<?php if ( '' !== $addr ) : ?>
				<li>
					<?php if ( $maps ) : ?>
						<a class="cta-fact" href="<?php echo esc_url( $maps ); ?>" target="_blank" rel="noopener">
					<?php else : ?>
						<div class="cta-fact cta-fact--static">
					<?php endif; ?>
						<span class="cta-fact__icon" aria-hidden="true"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="cta-fact__label"><?php esc_html_e( 'Adresse', 'meit' ); ?></span>
						<span class="cta-fact__value"><?php echo esc_html( (string) meit_opt( 'street' ) ); ?><br><?php echo esc_html( trim( meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) ) ); ?></span>
					<?php if ( $maps ) : ?>
						<span class="cta-fact__go"><?php esc_html_e( 'Route in Google Maps', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( '(neues Fenster)', 'meit' ); ?></span></span>
						</a>
					<?php else : ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endif; ?>
			<li>
				<div class="cta-fact cta-fact--static">
					<span class="cta-fact__icon" aria-hidden="true"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="cta-fact__label"><?php esc_html_e( 'Erreichbar', 'meit' ); ?></span>
					<span class="cta-fact__value"><?php echo meit_hours_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</div>
			</li>
			<?php if ( $callback ) : ?>
				<li>
					<button type="button" class="cta-fact" data-callback-open>
						<span class="cta-fact__icon" aria-hidden="true"><?php echo meit_icon( 'phone-callback' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="cta-fact__label"><?php esc_html_e( 'Rückruf', 'meit' ); ?></span>
						<span class="cta-fact__value"><?php esc_html_e( 'Wir melden uns bei Ihnen', 'meit' ); ?></span>
						<span class="cta-fact__go"><?php esc_html_e( 'Rückruf anfordern', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					</button>
				</li>
			<?php endif; ?>
		</ul>
	</div>
</section>
