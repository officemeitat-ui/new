<?php
/**
 * Fenster für KI-Assistent und Rückruf-Wunsch (öffnet über den Kontakt-Button,
 * über Links auf #ki-assistent bzw. #rueckruf oder über Elemente mit data-chat-open / data-callback-open).
 *
 * Ohne JavaScript bleibt das Fenster verborgen; dann gilt der Anruf-Link im Kontakt-Button.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_privacy = meit_privacy_url();
$meit_chat_on = meit_chat_active();
$meit_ts_on   = function_exists( 'meit_turnstile_active' ) && meit_turnstile_active();
?>
<div class="meit-assistant" id="meit-assistant" role="dialog" aria-modal="false" aria-labelledby="meit-assistant-title" data-meit-assistant hidden>
	<div class="meit-assistant__head">
		<span class="meit-assistant__avatar" aria-hidden="true"><?php echo meit_icon( 'sparkles', 'meit-assistant__ai' ) . meit_icon( 'phone-callback', 'meit-assistant__cb' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<div class="meit-assistant__title">
			<strong id="meit-assistant-title" data-title-chat="<?php esc_attr_e( 'ME-IT Assistent', 'meit' ); ?>" data-title-callback="<?php esc_attr_e( 'Rückruf anfordern', 'meit' ); ?>"><?php esc_html_e( 'ME-IT Assistent', 'meit' ); ?></strong>
			<small data-sub-chat="<?php esc_attr_e( 'KI · antwortet automatisch', 'meit' ); ?>" data-sub-callback="<?php echo esc_attr( sprintf( __( 'Oder direkt anrufen: %s', 'meit' ), meit_opt( 'phone' ) ) ); ?>"><?php esc_html_e( 'KI · antwortet automatisch', 'meit' ); ?></small>
		</div>
		<button class="meit-assistant__icon-btn" type="button" data-chat-reset hidden title="<?php esc_attr_e( 'Neues Gespräch', 'meit' ); ?>">
			<?php echo meit_icon( 'rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Neues Gespräch beginnen', 'meit' ); ?></span>
		</button>
		<button class="meit-assistant__icon-btn" type="button" data-assistant-close title="<?php esc_attr_e( 'Schließen', 'meit' ); ?>">
			<?php echo meit_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Fenster schließen', 'meit' ); ?></span>
		</button>
	</div>

	<div class="meit-assistant__body" data-assistant-body>
		<?php if ( $meit_chat_on ) : ?>
			<div class="meit-assistant__view meit-assistant__intro" data-view="intro">
				<div class="meit-assistant__hello">
					<span class="meit-assistant__badge"><?php esc_html_e( 'KI', 'meit' ); ?></span>
					<p><strong><?php esc_html_e( 'Hallo! Ich bin der digitale Assistent von ME-IT – eine künstliche Intelligenz, kein Mensch.', 'meit' ); ?></strong></p>
					<p><?php esc_html_e( 'Ich beantworte Fragen zu unseren Leistungen und zu allgemeinen IT-Themen, rund um die Uhr. Ich kann mich irren: Verbindlich ist nur, was wir Ihnen persönlich sagen.', 'meit' ); ?></p>
				</div>
				<div class="meit-assistant__consent">
					<p>
						<?php esc_html_e( 'Ihre Nachrichten werden zur Beantwortung an unseren KI-Dienstleister Anthropic (USA) übermittelt und bei uns höchstens 2 Stunden gespeichert, damit der Chat zusammenhängt. Bitte geben Sie keine Passwörter, Gesundheits- oder Bankdaten ein.', 'meit' ); ?>
						<?php if ( $meit_privacy ) : ?>
							<a href="<?php echo esc_url( $meit_privacy ); ?>"><?php esc_html_e( 'Mehr in der Datenschutzerklärung', 'meit' ); ?></a>
						<?php endif; ?>
					</p>
					<button class="meit-assistant__primary" type="button" data-chat-consent><?php esc_html_e( 'Einverstanden – Chat starten', 'meit' ); ?></button>
					<p class="meit-assistant__alt">
						<?php esc_html_e( 'Lieber persönlich?', 'meit' ); ?>
						<a href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo esc_html( meit_opt( 'phone' ) ); ?></a>
						<?php if ( meit_callback_active() ) : ?>
							· <button type="button" class="meit-assistant__link" data-callback-open><?php esc_html_e( 'Rückruf anfordern', 'meit' ); ?></button>
						<?php endif; ?>
					</p>
					<?php if ( $meit_ts_on ) : ?>
						<p class="meit-assistant__fineprint"><?php echo meit_turnstile_notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="meit-assistant__view meit-assistant__chat" data-view="chat" hidden>
				<div class="meit-assistant__log" data-chat-log role="log" aria-live="polite" aria-relevant="additions"></div>
				<div class="meit-assistant__chips" data-chat-chips></div>
				<?php if ( $meit_ts_on ) : ?>
					<div class="meit-assistant__ts meit-assistant__ts--chat" data-chat-ts></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( meit_callback_active() ) : ?>
			<form class="meit-assistant__view meit-assistant__callback" data-view="callback" data-callback-form hidden novalidate>
				<p class="meit-assistant__lead"><?php esc_html_e( 'Hinterlassen Sie Name und Nummer – wir rufen Sie während unserer Öffnungszeiten zurück.', 'meit' ); ?></p>
				<p class="meit-field">
					<label for="meit-cb-name"><?php esc_html_e( 'Name', 'meit' ); ?> <span aria-hidden="true">*</span></label>
					<input id="meit-cb-name" name="name" type="text" autocomplete="name" required maxlength="80">
					<span class="meit-field__error" data-error="name" hidden></span>
				</p>
				<p class="meit-field">
					<label for="meit-cb-tel"><?php esc_html_e( 'Telefonnummer', 'meit' ); ?> <span aria-hidden="true">*</span></label>
					<input id="meit-cb-tel" name="tel" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel">
					<span class="meit-field__error" data-error="tel" hidden></span>
				</p>
				<p class="meit-field">
					<label for="meit-cb-topic"><?php esc_html_e( 'Worum geht es? (optional)', 'meit' ); ?></label>
					<textarea id="meit-cb-topic" name="topic" rows="2" maxlength="600"></textarea>
				</p>
				<p class="meit-field">
					<label for="meit-cb-when"><?php esc_html_e( 'Wann passt es Ihnen?', 'meit' ); ?></label>
					<select id="meit-cb-when" name="when">
						<option value="asap"><?php esc_html_e( 'So bald wie möglich', 'meit' ); ?></option>
						<option value="vormittag"><?php esc_html_e( 'Vormittag', 'meit' ); ?></option>
						<option value="nachmittag"><?php esc_html_e( 'Nachmittag', 'meit' ); ?></option>
					</select>
				</p>
				<?php if ( $meit_chat_on ) : ?>
					<p class="meit-check" data-with-chat hidden>
						<input id="meit-cb-chat" name="with_chat" type="checkbox" value="1" checked>
						<label for="meit-cb-chat"><?php esc_html_e( 'Bisherigen Chat-Verlauf mitschicken, damit wir gleich Bescheid wissen', 'meit' ); ?></label>
					</p>
				<?php endif; ?>
				<p class="meit-check">
					<input id="meit-cb-consent" name="consent" type="checkbox" value="1" required>
					<label for="meit-cb-consent">
						<?php esc_html_e( 'Ich bin einverstanden, dass ME-IT meine Angaben verwendet, um mich zurückzurufen.', 'meit' ); ?>
						<?php if ( $meit_privacy ) : ?>
							<a href="<?php echo esc_url( $meit_privacy ); ?>"><?php esc_html_e( 'Datenschutz', 'meit' ); ?></a>
						<?php endif; ?>
						<span aria-hidden="true">*</span>
					</label>
				</p>
				<span class="meit-field__error" data-error="consent" hidden></span>
				<p class="meit-hp" aria-hidden="true">
					<label for="meit-cb-website">Website</label>
					<input id="meit-cb-website" name="website" type="text" tabindex="-1" autocomplete="off">
				</p>
				<?php if ( $meit_ts_on ) : ?>
					<div class="meit-assistant__ts" data-callback-ts></div>
				<?php endif; ?>
				<div class="meit-assistant__actions">
					<button class="meit-assistant__primary" type="submit"><?php esc_html_e( 'Rückruf anfordern', 'meit' ); ?></button>
					<?php if ( $meit_chat_on ) : ?>
						<button class="meit-assistant__link" type="button" data-back-chat hidden><?php esc_html_e( 'Zurück zum Chat', 'meit' ); ?></button>
					<?php endif; ?>
				</div>
				<p class="meit-assistant__status" data-callback-status role="status" aria-live="polite"></p>
				<?php if ( $meit_ts_on ) : ?>
					<p class="meit-assistant__fineprint"><?php echo meit_turnstile_notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</div>

	<?php if ( $meit_chat_on ) : ?>
		<form class="meit-assistant__composer" data-chat-form hidden>
			<label class="screen-reader-text" for="meit-chat-input"><?php esc_html_e( 'Ihre Nachricht', 'meit' ); ?></label>
			<textarea id="meit-chat-input" name="message" rows="1" maxlength="800" placeholder="<?php esc_attr_e( 'Ihre Frage …', 'meit' ); ?>" enterkeyhint="send"></textarea>
			<input class="meit-hp" name="website" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
			<button class="meit-assistant__send" type="submit" title="<?php esc_attr_e( 'Senden', 'meit' ); ?>">
				<?php echo meit_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Senden', 'meit' ); ?></span>
			</button>
		</form>
		<p class="meit-assistant__foot" data-chat-foot hidden>
			<?php esc_html_e( 'KI-Antworten können Fehler enthalten.', 'meit' ); ?>
			<?php if ( meit_callback_active() ) : ?>
				<button type="button" class="meit-assistant__link" data-callback-open><?php esc_html_e( 'Rückruf anfordern', 'meit' ); ?></button>
			<?php else : ?>
				<a href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo esc_html( meit_opt( 'phone' ) ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</div>
