<?php
/**
 * Anfrage-Assistent: Kontaktformular in drei kurzen Schritten (Thema → Situation → Kontakt).
 *
 * - Eingebaut, kein Plugin nötig. Die Anfrage kommt per E-Mail an die Firmenadresse (Customizer),
 *   mit „Antworten an“ = Besucher. Auf der Website wird nichts gespeichert.
 * - Mit JavaScript: Schritte mit Fortschritt, Prüfung je Schritt, Senden ohne Neuladen.
 *   Ohne JavaScript: ein normales Formular, das ganz klassisch abgeschickt wird.
 * - Schutz vor Spam ohne Captcha: verstecktes Feld, Zeitfalle, Begrenzung pro IP und Stunde.
 * - Vorauswahl des Themas: Block-Einstellung, Adresse mit ?thema=backup oder automatisch nach
 *   der Leistungsseite, von der der Besucher kommt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Themen zur Auswahl (Filter `meit_anfrage_topics`).
 * Je Thema: Titel, Kurzbeschreibung, Symbol und Wortteile von Seitenadressen für die automatische Vorauswahl.
 *
 * @return array
 */
function meit_anfrage_topics() {
	return (array) apply_filters(
		'meit_anfrage_topics',
		array(
			'stoerung'  => array(
				'label' => 'Störung oder Reparatur',
				'desc'  => 'Etwas funktioniert nicht',
				'icon'  => 'tool',
				'match' => array( 'pc-laptop-service', 'drucker', 'it-notfall' ),
			),
			'hardware'  => array(
				'label' => 'Neue Geräte',
				'desc'  => 'PC, Laptop, Drucker, Server',
				'icon'  => 'laptop',
				'match' => array( 'hardware' ),
			),
			'netzwerk'  => array(
				'label' => 'Netzwerk & WLAN',
				'desc'  => 'Verkabelung, WLAN, Telefonie',
				'icon'  => 'wifi',
				'match' => array( 'netzwerk', 'wlan', 'voip', 'video-kommunikation', 'videoueberwachung' ),
			),
			'microsoft' => array(
				'label' => 'Server & Microsoft 365',
				'desc'  => 'Windows Server, E-Mail, Teams',
				'icon'  => 'server',
				'match' => array( 'windows-server', 'office-365', 'microsoft-365', 'virtualisierung', 'support-ende-check' ),
			),
			'backup'    => array(
				'label' => 'Backup & Datensicherung',
				'desc'  => 'Sichern und wiederherstellen',
				'icon'  => 'backup',
				'match' => array( 'backup', 'datensicherheit', 'disaster-recovery', 'backup-check' ),
			),
			'security'  => array(
				'label' => 'Cyber Security',
				'desc'  => 'EDR, Firewall, Sicherheits-Check',
				'icon'  => 'shield',
				'match' => array( 'edr-mdr-soc', 'securepoint', 'firewall', 'it-sicherheit', 'sicherheitscheck', 'risikoanalyse', 'nis2', 'phishing', 'passwort', 'e-mail-check', 'website-check', 'sicherheitswarnungen', 'cyberversicherung' ),
			),
			'beratung'  => array(
				'label' => 'Beratung oder Angebot',
				'desc'  => 'Neues Projekt, Gründung, Umstieg',
				'icon'  => 'message',
				'match' => array( 'neugruender', 'it-fuer-ordinationen', 'ki-im-betrieb' ),
			),
			'anderes'   => array(
				'label' => 'Etwas anderes',
				'desc'  => 'Einfach beschreiben',
				'icon'  => 'sparkles',
				'match' => array(),
			),
		)
	);
}

/**
 * Auswahl-Listen der zweiten Stufe.
 *
 * @return array
 */
function meit_anfrage_choices() {
	return array(
		'wer'     => array(
			'firma'      => 'Unternehmen',
			'ordination' => 'Ordination / Praxis',
			'privat'     => 'Privat',
		),
		'groesse' => array(
			'1-5'   => '1–5',
			'6-15'  => '6–15',
			'16-50' => '16–50',
			'50+'   => 'über 50',
		),
		'eile'    => array(
			'heute'   => array( 'Heute', 'Etwas steht still' ),
			'woche'   => array( 'In den nächsten Tagen', 'Bald, aber kein Notfall' ),
			'planung' => array( 'Ohne Eile', 'Zum Planen oder Vergleichen' ),
		),
		'weg'     => array(
			'telefon' => 'Rückruf',
			'email'   => 'E-Mail',
		),
	);
}

/**
 * Soll der eingebaute Assistent statt Contact Form 7 verwendet werden?
 *
 * @return bool
 */
function meit_anfrage_active() {
	return 'cf7' !== meit_opt( 'form_engine' ) || ! shortcode_exists( 'contact-form-7' );
}

/**
 * Zeitstempel mit Signatur für die Zeitfalle.
 *
 * @return string
 */
function meit_anfrage_stamp() {
	$t = (string) time();
	return $t . '.' . substr( hash_hmac( 'sha256', 'meit-anfrage|' . $t, wp_salt( 'nonce' ) ), 0, 16 );
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_anfrage( $a = array() ) {
	static $count = 0;
	++$count;

	$a       = wp_parse_args(
		(array) $a,
		array(
			'title' => '',
			'intro' => '',
			'topic' => '',
			'level' => 2,
		)
	);
	$topics  = meit_anfrage_topics();
	$choices = meit_anfrage_choices();
	$uid     = wp_unique_id( 'meitaf-' );
	$tag     = 3 === (int) $a['level'] ? 'h3' : 'h2';

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-anfrage' );
		if ( ! wp_style_is( 'meit-anfrage', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-anfrage' );
		}
	}

	// Vorauswahl: Adresse (?thema=…) vor Block-Einstellung.
	$preset = isset( $_GET['thema'] ) ? sanitize_key( wp_unslash( $_GET['thema'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! isset( $topics[ $preset ] ) ) {
		$preset = isset( $topics[ $a['topic'] ] ) ? $a['topic'] : '';
	}
	$state = isset( $_GET['anfrage'] ) ? sanitize_key( wp_unslash( $_GET['anfrage'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$done  = 'danke' === $state;

	$map = array();
	foreach ( $topics as $slug => $t ) {
		if ( ! empty( $t['match'] ) ) {
			$map[ $slug ] = array_values( (array) $t['match'] );
		}
	}

	$phone     = meit_opt( 'phone' );
	$phone_url = meit_phone_href();
	$privacy   = function_exists( 'meit_privacy_url' ) ? meit_privacy_url() : '';
	$remote    = meit_opt( 'remote_support_url' );
	$page_url  = is_singular() ? get_permalink() : home_url( '/' );

	$id = function ( $s ) use ( $uid ) {
		return esc_attr( $uid . '-' . $s );
	};

	// Sprungmarke #anfrage: nur setzen, wenn sie der Abschnitt rundherum nicht schon trägt – sonst stünde die ID doppelt auf der Seite.
	$anchor = '';
	if ( 1 === $count ) {
		$host   = get_post();
		$anchor = ( $host && false !== strpos( (string) $host->post_content, 'id="anfrage"' ) ) ? '' : ' id="anfrage"';
	}

	ob_start();
	?>
	<div class="meit-anfrage"<?php echo $anchor; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-anfrage data-af-rest="<?php echo esc_url( rest_url( 'meit/v1/anfrage' ) ); ?>" data-af-map="<?php echo esc_attr( wp_json_encode( $map ) ); ?>" data-af-phone="<?php echo esc_attr( $phone ); ?>" data-af-mail="<?php echo esc_attr( meit_opt( 'email' ) ); ?>">
		<?php if ( '' !== trim( (string) $a['title'] ) || '' !== trim( (string) $a['intro'] ) ) : ?>
			<div class="meit-anfrage__head">
				<?php if ( '' !== trim( (string) $a['title'] ) ) : ?>
					<<?php echo esc_attr( $tag ); ?> class="meit-anfrage__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
				<?php endif; ?>
				<?php if ( '' !== trim( (string) $a['intro'] ) ) : ?>
					<p class="meit-anfrage__intro"><?php echo esc_html( $a['intro'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="meit-anfrage__done" data-af-done tabindex="-1"<?php echo $done ? '' : ' hidden'; ?>>
			<span class="meit-anfrage__done-icon" aria-hidden="true"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<p class="meit-anfrage__done-title" data-af-done-title><?php esc_html_e( 'Danke! Ihre Anfrage ist bei uns angekommen.', 'meit' ); ?></p>
			<p class="meit-anfrage__done-text" data-af-done-text><?php esc_html_e( 'Wir melden uns innerhalb der Öffnungszeiten bei Ihnen.', 'meit' ); ?></p>
			<ul class="meit-anfrage__summary" data-af-summary hidden></ul>
			<p class="meit-anfrage__done-call">
				<?php esc_html_e( 'Ist es eilig?', 'meit' ); ?>
				<a href="<?php echo esc_url( $phone_url ); ?>"><?php echo esc_html( sprintf( /* translators: %s: Telefonnummer */ __( 'Rufen Sie an: %s', 'meit' ), $phone ) ); ?></a>
			</p>
		</div>

		<?php if ( 'pruefung' === $state ) : ?>
			<p class="meit-anfrage__alert" role="alert">
				<?php
				printf(
					/* translators: 1: Telefonnummer, 2: E-Mail-Adresse */
					esc_html__( 'Die Anfrage konnte nicht gesendet werden: Die Sicherheitsprüfung von Cloudflare hat nicht geklappt (sie braucht JavaScript). Bitte versuchen Sie es noch einmal, rufen Sie uns an (%1$s) oder schreiben Sie an %2$s.', 'meit' ),
					'<a href="' . esc_url( $phone_url ) . '">' . esc_html( $phone ) . '</a>', // phpcs:ignore WordPress.Security.EscapeOutput
					'<a href="' . esc_url( 'mailto:' . meit_opt( 'email' ) ) . '">' . esc_html( meit_opt( 'email' ) ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( 'fehler' === $state ) : ?>
			<p class="meit-anfrage__alert" role="alert">
				<?php
				printf(
					/* translators: %s: Telefonnummer */
					esc_html__( 'Die Anfrage konnte nicht gesendet werden. Bitte prüfen Sie Name, E-Mail und die Einwilligung. Sie können uns auch anrufen: %s.', 'meit' ),
					'<a href="' . esc_url( $phone_url ) . '">' . esc_html( $phone ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput
				);
				?>
			</p>
		<?php endif; ?>

		<form class="meit-anfrage__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-af-form<?php echo $done ? ' hidden' : ''; ?>>
			<input type="hidden" name="action" value="meit_anfrage">
			<input type="hidden" name="ts" value="<?php echo esc_attr( meit_anfrage_stamp() ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_url( $page_url ); ?>">
			<div class="meit-anfrage__hp" aria-hidden="true">
				<label><?php esc_html_e( 'Website (bitte leer lassen)', 'meit' ); ?> <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
			</div>

			<div class="meit-anfrage__progress" aria-hidden="true">
				<ol class="meit-anfrage__steps">
					<li data-af-dot="1"><span>1</span> <?php esc_html_e( 'Thema', 'meit' ); ?></li>
					<li data-af-dot="2"><span>2</span> <?php esc_html_e( 'Situation', 'meit' ); ?></li>
					<li data-af-dot="3"><span>3</span> <?php esc_html_e( 'Kontakt', 'meit' ); ?></li>
				</ol>
				<span class="meit-anfrage__bar"><i data-af-bar></i></span>
			</div>
			<p class="screen-reader-text" aria-live="polite" data-af-live></p>

			<fieldset class="meit-anfrage__step" data-af-step="1">
				<legend class="meit-anfrage__legend"><?php esc_html_e( 'Worum geht es?', 'meit' ); ?></legend>
				<p class="meit-anfrage__hint" id="<?php echo $id( 'thema-hint' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Mehrfachauswahl möglich.', 'meit' ); ?> <span data-af-auto hidden><?php esc_html_e( 'Passend zur Seite, von der Sie kommen, schon ausgewählt.', 'meit' ); ?></span></p>
				<div class="meit-anfrage__tiles">
					<?php foreach ( $topics as $slug => $t ) : ?>
						<label class="meit-anfrage__tile">
							<input type="checkbox" name="thema[]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( $preset, $slug ); ?> aria-describedby="<?php echo $id( 'thema-hint' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo $id( 'err-thema' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
							<span class="meit-anfrage__tile-icon" aria-hidden="true"><?php echo meit_icon( $t['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="meit-anfrage__tile-title"><?php echo esc_html( $t['label'] ); ?></span>
							<?php if ( ! empty( $t['desc'] ) ) : ?>
								<span class="meit-anfrage__tile-desc"><?php echo esc_html( $t['desc'] ); ?></span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="meit-anfrage__err" id="<?php echo $id( 'err-thema' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="thema" hidden></p>
			</fieldset>

			<fieldset class="meit-anfrage__step" data-af-step="2">
				<legend class="meit-anfrage__legend"><?php esc_html_e( 'Ihre Situation', 'meit' ); ?></legend>

				<div class="meit-anfrage__row" role="radiogroup" aria-labelledby="<?php echo $id( 'wer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" aria-describedby="<?php echo $id( 'err-wer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="meit-anfrage__label" id="<?php echo $id( 'wer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Für wen?', 'meit' ); ?></p>
					<div class="meit-anfrage__pills">
						<?php foreach ( $choices['wer'] as $v => $l ) : ?>
							<label class="meit-anfrage__pill"><input type="radio" name="wer" value="<?php echo esc_attr( $v ); ?>" required> <span><?php echo esc_html( $l ); ?></span></label>
						<?php endforeach; ?>
					</div>
					<p class="meit-anfrage__err" id="<?php echo $id( 'err-wer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="wer" hidden></p>
				</div>

				<div class="meit-anfrage__row" role="radiogroup" aria-labelledby="<?php echo $id( 'groesse' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-size>
					<p class="meit-anfrage__label" id="<?php echo $id( 'groesse' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Wie viele Arbeitsplätze?', 'meit' ); ?> <span class="meit-anfrage__opt"><?php esc_html_e( '(freiwillig)', 'meit' ); ?></span></p>
					<div class="meit-anfrage__pills">
						<?php foreach ( $choices['groesse'] as $v => $l ) : ?>
							<label class="meit-anfrage__pill"><input type="radio" name="groesse" value="<?php echo esc_attr( $v ); ?>"> <span><?php echo esc_html( $l ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="meit-anfrage__row" role="radiogroup" aria-labelledby="<?php echo $id( 'eile' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" aria-describedby="<?php echo $id( 'err-eile' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="meit-anfrage__label" id="<?php echo $id( 'eile' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Wie dringend ist es?', 'meit' ); ?></p>
					<div class="meit-anfrage__pills meit-anfrage__pills--wide">
						<?php foreach ( $choices['eile'] as $v => $l ) : ?>
							<label class="meit-anfrage__pill meit-anfrage__pill--<?php echo esc_attr( $v ); ?>"><input type="radio" name="eile" value="<?php echo esc_attr( $v ); ?>" required> <span><strong><?php echo esc_html( $l[0] ); ?></strong> <small><?php echo esc_html( $l[1] ); ?></small></span></label>
						<?php endforeach; ?>
					</div>
					<p class="meit-anfrage__err" id="<?php echo $id( 'err-eile' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="eile" hidden></p>
				</div>

				<div class="meit-anfrage__urgent" data-af-urgent hidden>
					<span class="meit-anfrage__urgent-icon" aria-hidden="true"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<div>
						<p><strong><?php esc_html_e( 'Steht etwas still? Anrufen ist am schnellsten.', 'meit' ); ?></strong> <?php echo meit_open_status( 'meit-anfrage__open' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<p class="meit-anfrage__urgent-links">
							<a class="meit-anfrage__call" href="<?php echo esc_url( $phone_url ); ?>"><?php echo esc_html( $phone ); ?></a>
							<?php if ( $remote ) : ?>
								<a href="<?php echo esc_url( $remote ); ?>" rel="noopener"><?php esc_html_e( 'Fernwartung starten', 'meit' ); ?></a>
							<?php endif; ?>
						</p>
						<p class="meit-anfrage__urgent-note"><?php esc_html_e( 'Sie können die Anfrage trotzdem schicken. Dann haben wir alle Details gleich vor uns.', 'meit' ); ?></p>
					</div>
				</div>

				<div class="meit-anfrage__field">
					<label for="<?php echo $id( 'nachricht' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Ihre Nachricht', 'meit' ); ?> <span class="meit-anfrage__opt"><?php esc_html_e( '(freiwillig)', 'meit' ); ?></span></label>
					<textarea id="<?php echo $id( 'nachricht' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" name="nachricht" rows="4" maxlength="3000" placeholder="<?php esc_attr_e( 'z. B. „Server seit heute früh sehr langsam“ oder „Angebot für 8 neue Laptops mit Microsoft 365“', 'meit' ); ?>" data-af-message></textarea>
				</div>
			</fieldset>

			<fieldset class="meit-anfrage__step" data-af-step="3">
				<legend class="meit-anfrage__legend"><?php esc_html_e( 'Wie erreichen wir Sie?', 'meit' ); ?></legend>
				<div class="meit-anfrage__grid">
					<div class="meit-anfrage__field">
						<label for="<?php echo $id( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Name', 'meit' ); ?></label>
						<input id="<?php echo $id( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" type="text" name="name" autocomplete="name" maxlength="80" required aria-describedby="<?php echo $id( 'err-name' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
						<p class="meit-anfrage__err" id="<?php echo $id( 'err-name' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="name" hidden></p>
					</div>
					<div class="meit-anfrage__field" data-af-company>
						<label for="<?php echo $id( 'firma' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Firma oder Ordination', 'meit' ); ?> <span class="meit-anfrage__opt"><?php esc_html_e( '(freiwillig)', 'meit' ); ?></span></label>
						<input id="<?php echo $id( 'firma' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" type="text" name="firma" autocomplete="organization" maxlength="120">
					</div>
					<div class="meit-anfrage__field">
						<label for="<?php echo $id( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'E-Mail', 'meit' ); ?></label>
						<input id="<?php echo $id( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" type="email" name="email" autocomplete="email" maxlength="120" required aria-describedby="<?php echo $id( 'err-email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
						<p class="meit-anfrage__err" id="<?php echo $id( 'err-email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="email" hidden></p>
					</div>
					<div class="meit-anfrage__field">
						<label for="<?php echo $id( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Telefon', 'meit' ); ?> <span class="meit-anfrage__opt" data-af-tel-opt><?php esc_html_e( '(freiwillig)', 'meit' ); ?></span></label>
						<input id="<?php echo $id( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" type="tel" name="tel" autocomplete="tel" maxlength="30" aria-describedby="<?php echo $id( 'err-tel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
						<p class="meit-anfrage__err" id="<?php echo $id( 'err-tel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="tel" hidden></p>
					</div>
				</div>

				<div class="meit-anfrage__row" role="radiogroup" aria-labelledby="<?php echo $id( 'weg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="meit-anfrage__label" id="<?php echo $id( 'weg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Wie sollen wir uns melden?', 'meit' ); ?></p>
					<div class="meit-anfrage__pills">
						<?php foreach ( $choices['weg'] as $v => $l ) : ?>
							<label class="meit-anfrage__pill"><input type="radio" name="weg" value="<?php echo esc_attr( $v ); ?>"<?php checked( 'email', $v ); ?>> <span><?php echo esc_html( $l ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</div>

				<label class="meit-anfrage__consent">
					<input type="checkbox" name="consent" value="1" required aria-describedby="<?php echo $id( 'err-consent' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<span>
						<?php esc_html_e( 'Ich bin einverstanden, dass ME-IT meine Angaben zur Bearbeitung dieser Anfrage verwendet.', 'meit' ); ?>
						<?php if ( $privacy ) : ?>
							<a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Datenschutz', 'meit' ); ?></a>
						<?php endif; ?>
					</span>
				</label>
				<p class="meit-anfrage__err" id="<?php echo $id( 'err-consent' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-af-err="consent" hidden></p>
			</fieldset>

			<?php if ( function_exists( 'meit_turnstile_active' ) && meit_turnstile_active() ) : ?>
				<div class="meit-anfrage__ts" data-af-ts></div>
				<noscript>
					<p class="meit-anfrage__alert">
						<?php
						printf(
							/* translators: 1: Telefonnummer, 2: E-Mail-Adresse */
							esc_html__( 'Zum Absenden braucht der Spam-Schutz (Cloudflare Turnstile) JavaScript. Ohne JavaScript erreichen Sie uns telefonisch unter %1$s oder per E-Mail an %2$s.', 'meit' ),
							'<a href="' . esc_url( $phone_url ) . '">' . esc_html( $phone ) . '</a>', // phpcs:ignore WordPress.Security.EscapeOutput
							'<a href="' . esc_url( 'mailto:' . meit_opt( 'email' ) ) . '">' . esc_html( meit_opt( 'email' ) ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput
						);
						?>
					</p>
				</noscript>
			<?php endif; ?>
			<p class="meit-anfrage__alert" role="alert" data-af-alert hidden></p>

			<div class="meit-anfrage__nav">
				<button type="button" class="btn btn--ghost meit-anfrage__back" data-af-back><?php esc_html_e( 'Zurück', 'meit' ); ?></button>
				<button type="button" class="btn btn--primary meit-anfrage__next" data-af-next><?php esc_html_e( 'Weiter', 'meit' ); ?> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<button type="submit" class="btn btn--primary meit-anfrage__send" data-af-send><?php esc_html_e( 'Anfrage senden', 'meit' ); ?> <?php echo meit_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
			<p class="meit-anfrage__fineprint">
				<?php esc_html_e( 'Kein Newsletter, keine Weitergabe. Ihre Anfrage geht direkt per E-Mail an unser Büro in Hallein.', 'meit' ); ?>
				<?php echo function_exists( 'meit_turnstile_notice' ) ? meit_turnstile_notice() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ---------- Verarbeitung ---------- */

/**
 * Anfrage prüfen und per E-Mail senden.
 *
 * @param array $in Rohdaten (ungeschützt, wie gesendet).
 * @return array { ok: bool, errors: array, reply: string }
 */
function meit_anfrage_handle( array $in ) {
	$phone = meit_opt( 'phone' );
	$fail  = sprintf( 'Das hat leider nicht geklappt. Bitte rufen Sie uns an (%s) oder schreiben Sie an %s.', $phone, meit_opt( 'email' ) );
	$pass  = array(
		'ok'     => true,
		'errors' => array(),
		'reply'  => 'Danke!',
	);

	// Spam: verstecktes Feld ausgefüllt oder schneller als ein Mensch. So tun, als hätte es geklappt.
	if ( '' !== trim( meit_scalar( isset( $in['website'] ) ? $in['website'] : '' ) ) ) {
		return $pass;
	}
	// Das Formular schickt immer einen Zeitstempel mit. Fehlt er, kam die Anfrage nicht aus dem Formular.
	// Die Signatur zählt nur für „zu schnell“: Ein alter Stempel aus einem Seiten-Cache bleibt gültig.
	$ts = isset( $in['ts'] ) ? meit_scalar( $in['ts'] ) : '';
	if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{16})$/', $ts, $m ) ) {
		return array(
			'ok'     => false,
			'errors' => array(),
			'code'   => 'stamp',
			'reply'  => sprintf( 'Das Formular ist nicht mehr aktuell. Bitte laden Sie die Seite neu und senden Sie noch einmal. Sie können uns auch anrufen: %s.', $phone ),
		);
	}
	if ( hash_equals( substr( hash_hmac( 'sha256', 'meit-anfrage|' . $m[1], wp_salt( 'nonce' ) ), 0, 16 ), $m[2] ) && time() - (int) $m[1] < 3 ) {
		return $pass;
	}

	$topics  = meit_anfrage_topics();
	$choices = meit_anfrage_choices();

	$picked = array();
	foreach ( (array) ( isset( $in['thema'] ) ? $in['thema'] : array() ) as $t ) {
		$t = sanitize_key( meit_scalar( $t ) );
		if ( isset( $topics[ $t ] ) ) {
			$picked[ $t ] = $topics[ $t ]['label'];
		}
	}
	$get = function ( $key, $list ) use ( $in ) {
		$v = isset( $in[ $key ] ) ? sanitize_key( meit_scalar( $in[ $key ] ) ) : '';
		return isset( $list[ $v ] ) ? $v : '';
	};
	$wer     = $get( 'wer', $choices['wer'] );
	$groesse = $get( 'groesse', $choices['groesse'] );
	$eile    = $get( 'eile', $choices['eile'] );
	$weg     = $get( 'weg', $choices['weg'] );
	$weg     = $weg ? $weg : 'email';
	$name    = mb_substr( sanitize_text_field( meit_scalar( isset( $in['name'] ) ? $in['name'] : '' ) ), 0, 80 );
	$firma   = mb_substr( sanitize_text_field( meit_scalar( isset( $in['firma'] ) ? $in['firma'] : '' ) ), 0, 120 );
	$email   = sanitize_email( meit_scalar( isset( $in['email'] ) ? $in['email'] : '' ) );
	$tel     = mb_substr( sanitize_text_field( meit_scalar( isset( $in['tel'] ) ? $in['tel'] : '' ) ), 0, 30 );
	$text    = mb_substr( sanitize_textarea_field( meit_scalar( isset( $in['nachricht'] ) ? $in['nachricht'] : '' ) ), 0, 3000 );
	$consent = ! empty( $in['consent'] ) && is_scalar( $in['consent'] ) && '0' !== (string) $in['consent'] && 'false' !== (string) $in['consent'];

	$errors = array();
	if ( ! $picked ) {
		$errors['thema'] = 'Bitte wählen Sie mindestens ein Thema oder „Etwas anderes“.';
	}
	if ( ! $wer ) {
		$errors['wer'] = 'Bitte wählen Sie, für wen die Anfrage ist.';
	}
	if ( ! $eile ) {
		$errors['eile'] = 'Bitte sagen Sie uns, wie dringend es ist.';
	}
	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = 'Bitte geben Sie Ihren Namen an.';
	}
	if ( ! is_email( $email ) ) {
		$errors['email'] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
	}
	$tel_ok = (bool) preg_match( '/^\+?[0-9 ()\/.-]{6,30}$/', $tel ) && strlen( preg_replace( '/\D/', '', $tel ) ) >= 6;
	if ( '' !== $tel && ! $tel_ok ) {
		$errors['tel'] = 'Bitte prüfen Sie die Telefonnummer.';
	} elseif ( 'telefon' === $weg && '' === $tel ) {
		$errors['tel'] = 'Für einen Rückruf brauchen wir Ihre Telefonnummer.';
	}
	if ( ! $consent ) {
		$errors['consent'] = 'Bitte bestätigen Sie die Einwilligung.';
	}
	if ( preg_match_all( '#https?://#i', $text ) > 3 ) {
		$errors['nachricht'] = 'Bitte schicken Sie höchstens drei Links mit.';
	}
	if ( $errors ) {
		return array(
			'ok'     => false,
			'errors' => $errors,
			'reply'  => 'Bitte prüfen Sie die markierten Felder.',
		);
	}

	// Cloudflare Turnstile (wenn eingerichtet). Erst nach den Feldern prüfen: so bleibt der Token bei Tippfehlern gültig.
	$ts = function_exists( 'meit_turnstile_check' ) ? meit_turnstile_check( isset( $in['cf-turnstile-response'] ) ? $in['cf-turnstile-response'] : '', 'anfrage' ) : 'off';
	if ( meit_turnstile_blocks( $ts ) ) {
		return array(
			'ok'     => false,
			'errors' => array(),
			'code'   => 'turnstile',
			'reply'  => sprintf( 'Die Sicherheitsprüfung hat nicht geklappt. Bitte senden Sie noch einmal oder rufen Sie uns an: %s.', $phone ),
		);
	}

	// Je Adresse zehn am Tag. Die Grenze für alle zusammen (40 je Stunde) gilt nur ohne bestandene
	// Turnstile-Prüfung: Sonst könnte eine Spam-Welle das Formular für echte Besucher sperren.
	if ( ! meit_rate_hit( 'anfrage-day-' . wp_date( 'Ymd' ), 10, DAY_IN_SECONDS ) || ( 'ok' !== $ts && ! meit_rate_hit( 'anfrage-hour-' . wp_date( 'YmdH' ), 40, HOUR_IN_SECONDS, false ) ) ) {
		return array(
			'ok'     => false,
			'errors' => array(),
			'reply'  => $fail,
		);
	}

	$wer_text = $choices['wer'][ $wer ] . ( $groesse && 'privat' !== $wer ? ' (' . $choices['groesse'][ $groesse ] . ' Arbeitsplätze)' : '' );
	$eile_txt = $choices['eile'][ $eile ][0] . ' – ' . $choices['eile'][ $eile ][1];
	$page     = isset( $in['page'] ) ? esc_url_raw( meit_scalar( $in['page'] ) ) : '';
	if ( $page && strtolower( (string) wp_parse_url( $page, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		$page = '';
	}

	$lines   = array();
	$lines[] = 'Neue Anfrage über die Website';
	$lines[] = '';
	$lines[] = 'Thema: ' . implode( ', ', $picked );
	$lines[] = 'Für: ' . $wer_text;
	$lines[] = 'Dringlichkeit: ' . $eile_txt;
	$lines[] = '';
	$lines[] = 'Nachricht:';
	$lines[] = '' !== $text ? $text : '–';
	$lines[] = '';
	$lines[] = 'Name: ' . $name;
	if ( '' !== $firma && 'privat' !== $wer ) {
		$lines[] = 'Firma: ' . $firma;
	}
	$lines[] = 'E-Mail: ' . $email;
	$lines[] = 'Telefon: ' . ( '' !== $tel ? $tel : '–' );
	$lines[] = 'Bitte melden per: ' . $choices['weg'][ $weg ];
	$lines[] = '';
	if ( $page ) {
		$lines[] = 'Gesendet von: ' . $page;
	}
	$lines[] = 'Gesendet am ' . wp_date( 'd.m.Y \u\m H:i' ) . ' Uhr. Einwilligung zur Verarbeitung der Anfrage wurde erteilt.';
	$ts_note = function_exists( 'meit_turnstile_mail_note' ) ? meit_turnstile_mail_note( $ts ) : '';
	if ( '' !== $ts_note ) {
		$lines[] = $ts_note;
	}

	$subject = sprintf(
		'%sAnfrage: %s – %s',
		'heute' === $eile ? '[Dringend] ' : '',
		implode( ', ', $picked ),
		'' !== $firma && 'privat' !== $wer ? $firma : $name
	);
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . str_replace( array( '"', '<', '>', ',' ), '', $name ) . ' <' . $email . '>',
	);

	$sent = wp_mail( meit_opt( 'email' ), $subject, implode( "\n", $lines ), $headers );
	if ( ! $sent ) {
		return array(
			'ok'     => false,
			'errors' => array(),
			'reply'  => $fail,
			'mailto' => true,
		);
	}

	$first = trim( (string) strtok( $name, ' ' ) );
	return array(
		'ok'     => true,
		'errors' => array(),
		'reply'  => sprintf(
			'Danke, %s! Ihre Anfrage ist bei uns angekommen.',
			'' !== $first ? $first : $name
		),
		'next'   => 'telefon' === $weg
			? sprintf( 'Wir rufen Sie innerhalb der Öffnungszeiten unter %s zurück.', $tel )
			: sprintf( 'Wir melden uns innerhalb der Öffnungszeiten per E-Mail an %s.', $email ),
	);
}

/**
 * REST-Handler.
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function meit_anfrage_rest( WP_REST_Request $request ) {
	if ( ! meit_same_origin( $request ) ) {
		$out = array(
			'ok'     => false,
			'errors' => array(),
			'reply'  => sprintf( 'Das hat leider nicht geklappt. Bitte rufen Sie uns an: %s.', meit_opt( 'phone' ) ),
		);
	} else {
		$out = meit_anfrage_handle( (array) $request->get_params() );
	}
	$response = new WP_REST_Response( $out, 200 );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Ohne JavaScript: klassisch abgeschickt, danach zurück zur Seite.
 */
function meit_anfrage_post() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$same = function ( $url ) use ( $host ) {
		return '' !== (string) $url && strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) === $host;
	};
	// Zurück auf die Seite mit dem Formular: gesendete Seitenadresse, sonst Referer, sonst Startseite.
	$page = isset( $_POST['page'] ) ? esc_url_raw( meit_scalar( wp_unslash( $_POST['page'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ref  = (string) wp_get_referer();
	$back = $same( $page ) ? $page : ( $same( $ref ) ? $ref : home_url( '/' ) );
	// Herkunft: nur von dieser Website (Sec-Fetch-Site, sonst Origin, sonst Referer).
	$ok_src = meit_same_site_request();
	// phpcs:ignore WordPress.Security.NonceVerification -- öffentliches Formular; Schutz über Herkunft, Zeitfalle und Begrenzung.
	$res  = $ok_src ? meit_anfrage_handle( wp_unslash( $_POST ) ) : array( 'ok' => false );
	$back = remove_query_arg( array( 'anfrage', 'thema' ), preg_replace( '/#.*$/', '', $back ) );
	$state = $res['ok'] ? 'danke' : ( isset( $res['code'] ) && 'turnstile' === $res['code'] ? 'pruefung' : 'fehler' );
	wp_safe_redirect( add_query_arg( 'anfrage', $state, $back ) . '#anfrage', 303 );
	exit;
}
add_action( 'admin_post_nopriv_meit_anfrage', 'meit_anfrage_post' );
add_action( 'admin_post_meit_anfrage', 'meit_anfrage_post' );

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meit/v1',
			'/anfrage',
			array(
				'methods'             => 'POST',
				'callback'            => 'meit_anfrage_rest',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/* ---------- Block, Skript, Stil ---------- */

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-anfrage',
			MEIT_URI . '/assets/js/anfrage.js',
			function_exists( 'meit_turnstile_active' ) && meit_turnstile_active() ? array( 'meit-turnstile' ) : array(),
			meit_asset_version( 'assets/js/anfrage.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'meit-anfrage', MEIT_URI . '/assets/css/anfrage.css', array( 'meit-main' ), meit_asset_version( 'assets/css/anfrage.css' ) );

		$topic_slugs = array_merge( array( '' ), array_keys( meit_anfrage_topics() ) );
		register_block_type(
			'meit/anfrage',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => '',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => '',
					),
					'topic' => array(
						'type'    => 'string',
						'default' => '',
						'enum'    => $topic_slugs,
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_anfrage',
			)
		);
	}
);

// Stil im <head>, wenn die Seite den Assistenten enthält (auch über den Block „Kontaktformular“).
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( has_block( 'meit/anfrage', $post ) || ( meit_anfrage_active() && ( has_block( 'meit/formular', $post ) || has_shortcode( $post->post_content, 'meit_formular' ) ) ) ) {
			wp_enqueue_style( 'meit-anfrage' );
		}
	},
	30
);
