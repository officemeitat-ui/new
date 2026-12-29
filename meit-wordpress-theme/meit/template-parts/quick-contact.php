<?php
/**
 * Zwei Zettel am rechten Rand (Anrufen, E-Mail; seit 2.60.1) und schwebender Kontakt-Button: Anrufen, KI-Assistent, Rückruf, WhatsApp, E-Mail,
 * Anfrage, Fernwartung.
 * Ohne externe Skripte, ohne Cookies – ersetzt Plugins wie Chaty.
 * Ohne JavaScript ist der Anruf-Link direkt sichtbar.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_mail    = antispambot( meit_opt( 'email' ) );
$meit_wa      = preg_replace( '/[^0-9]/', '', (string) meit_opt( 'whatsapp' ) );
$meit_contact = meit_page_by_slug( 'contact' );
$meit_wa_text = rawurlencode( __( 'Hallo ME-IT, ich habe eine Frage zu meiner IT:', 'meit' ) );
$meit_remote  = meit_opt( 'remote_support_url' );
?>
<div class="quick-contact" data-quick-contact>
	<div class="quick-contact__notes">
		<a class="quick-contact__note quick-contact__note--tel" href="<?php echo esc_url( meit_phone_href() ); ?>">
			<?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="quick-contact__note-text"><?php esc_html_e( 'Anrufen', 'meit' ); ?></span>
		</a>
		<a class="quick-contact__note" href="mailto:<?php echo esc_attr( $meit_mail ); ?>">
			<?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="quick-contact__note-text"><?php esc_html_e( 'E-Mail', 'meit' ); ?></span>
		</a>
	</div>
	<ul class="quick-contact__list" id="quick-contact-list">
		<li>
			<a class="quick-contact__item" href="<?php echo esc_url( meit_phone_href() ); ?>">
				<span class="quick-contact__icon"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="quick-contact__label"><?php esc_html_e( 'Anrufen', 'meit' ); ?><small><?php echo esc_html( meit_opt( 'phone' ) ); ?></small><?php echo meit_open_status( 'meit-open--small' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</a>
		</li>
		<?php if ( meit_chat_active() ) : ?>
			<li>
				<button class="quick-contact__item" type="button" data-chat-open>
					<span class="quick-contact__icon quick-contact__icon--ai"><?php echo meit_icon( 'sparkles' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="quick-contact__label"><?php esc_html_e( 'KI-Assistent', 'meit' ); ?><small><?php esc_html_e( 'Fragen rund um die Uhr', 'meit' ); ?></small></span>
				</button>
			</li>
		<?php endif; ?>
		<?php if ( meit_callback_active() ) : ?>
			<li>
				<button class="quick-contact__item" type="button" data-callback-open>
					<span class="quick-contact__icon"><?php echo meit_icon( 'phone-callback' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="quick-contact__label"><?php esc_html_e( 'Rückruf anfordern', 'meit' ); ?><small><?php esc_html_e( 'Wir melden uns bei Ihnen', 'meit' ); ?></small></span>
				</button>
			</li>
		<?php endif; ?>
		<?php if ( $meit_wa ) : ?>
			<li>
				<a class="quick-contact__item" href="<?php echo esc_url( 'https://wa.me/' . $meit_wa . '?text=' . $meit_wa_text ); ?>" target="_blank" rel="noopener">
					<span class="quick-contact__icon quick-contact__icon--wa"><svg class="meit-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2.2A9.7 9.7 0 0 0 3.6 16.8L2.3 21.7l5-1.3A9.7 9.7 0 1 0 12 2.2zm0 17.7a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8 1c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.7.3 2.8 2.8 0 0 0-.9 2.1 4.9 4.9 0 0 0 1 2.6 11.2 11.2 0 0 0 4.3 3.8c1.6.7 2.2.7 3 .6a2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .2-1.2c-.1-.1-.2-.2-.5-.3z"/></svg></span>
					<span class="quick-contact__label"><?php esc_html_e( 'WhatsApp', 'meit' ); ?><small><?php esc_html_e( 'Nachricht schreiben', 'meit' ); ?></small></span>
				</a>
			</li>
		<?php endif; ?>
		<li>
			<a class="quick-contact__item" href="mailto:<?php echo esc_attr( $meit_mail ); ?>">
				<span class="quick-contact__icon"><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="quick-contact__label"><?php esc_html_e( 'E-Mail', 'meit' ); ?><small><?php echo esc_html( $meit_mail ); ?></small></span>
			</a>
		</li>
		<?php if ( $meit_contact ) : ?>
			<li>
				<a class="quick-contact__item" href="<?php echo esc_url( get_permalink( $meit_contact ) ); ?>">
					<span class="quick-contact__icon"><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="quick-contact__label"><?php esc_html_e( 'Anfrage senden', 'meit' ); ?><small><?php esc_html_e( 'Formular', 'meit' ); ?></small></span>
				</a>
			</li>
		<?php endif; ?>
		<?php if ( $meit_remote ) : ?>
			<li>
				<a class="quick-contact__item" href="<?php echo esc_url( $meit_remote ); ?>" target="_blank" rel="noopener">
					<span class="quick-contact__icon"><?php echo meit_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="quick-contact__label"><?php esc_html_e( 'Fernwartung', 'meit' ); ?><small><?php esc_html_e( 'Nur nach Absprache starten', 'meit' ); ?></small></span>
				</a>
			</li>
		<?php endif; ?>
	</ul>
	<button class="quick-contact__toggle" type="button" aria-expanded="false" aria-controls="quick-contact-list">
		<span class="quick-contact__open"><?php echo meit_icon( 'headset' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="quick-contact__close"><?php echo meit_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="screen-reader-text"><?php esc_html_e( 'Kontakt aufnehmen', 'meit' ); ?></span>
	</button>
</div>
<?php
if ( meit_chat_active() || meit_callback_active() ) {
	get_template_part( 'template-parts/assistant' );
}
