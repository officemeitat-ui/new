<?php
/**
 * Kontaktband über der Fußzeile („Wir freuen uns, von Ihnen zu hören!“).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$contact = meit_page_by_slug( 'contact' );
?>
<section class="cta-band" id="kontakt" aria-labelledby="cta-band-title">
	<div class="cta-band__card" data-reveal="zoom">
		<div class="cta-band__ring" aria-hidden="true"><?php echo meit_logo_mark( 'cta-band__ring-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="cta-band__copy">
			<p class="eyebrow"><?php esc_html_e( 'Kontakt', 'meit' ); ?></p>
			<h2 id="cta-band-title"><?php esc_html_e( 'Wir freuen uns, von Ihnen zu hören!', 'meit' ); ?></h2>
			<p><?php esc_html_e( 'Ein kurzes Gespräch reicht meist, um zu sehen, wo Ihre IT steht und was sie braucht – unverbindlich und persönlich.', 'meit' ); ?></p>
			<div class="hero-actions">
				<a class="btn btn--primary" href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo meit_icon( 'phone', 'btn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( meit_opt( 'phone' ) ); ?></span></a>
				<?php if ( $contact && ! is_page( $contact->ID ) ) : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><span><?php esc_html_e( 'Anfrage senden', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
		</div>
		<ul class="cta-band__facts">
			<li><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="mailto:<?php echo esc_attr( antispambot( meit_opt( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( meit_opt( 'email' ) ) ); ?></a></li>
			<li><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( meit_address_line() ); ?></span></li>
			<li><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo meit_hours_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></li>
		</ul>
	</div>
</section>
