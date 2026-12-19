<?php
/**
 * Passwort-Check mit Passphrasen-Generator.
 *
 * Die Stärke wird nur im Browser geschätzt (Länge, Zeichenarten, häufige Passwörter, Wörter, Namen,
 * Jahreszahlen, Tastatur-Folgen, Wiederholungen). Es wird nichts gespeichert oder übertragen.
 * Der Generator erzeugt Passphrasen aus 1.024 Wörtern mit dem Zufallsgenerator des Browsers (Web Crypto).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link zu einem Begriff im IT-Lexikon – nur, wenn es den Begriff (veröffentlicht) gibt.
 *
 * @param string $slug Begriff.
 * @return string
 */
function meit_pw_term_url( $slug ) {
	if ( ! function_exists( 'meit_lexikon_terms' ) || ! function_exists( 'meit_lexikon_term_url' ) ) {
		return '';
	}
	foreach ( meit_lexikon_terms() as $term ) {
		if ( isset( $term['slug'] ) && $slug === $term['slug'] ) {
			return meit_lexikon_term_url( $term );
		}
	}
	return '';
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_passwort_check( $a ) {
	$a   = wp_parse_args(
		(array) $a,
		array(
			'title'     => 'Wie sicher ist Ihr Passwort?',
			'intro'     => 'Tippen Sie ein Passwort ein und sehen Sie sofort, wie lange ein Angreifer bräuchte, um es zu knacken, und was es stärker macht.',
			'level'     => 2,
			'generator' => true,
		)
	);
	$tag = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$sub = 3 === (int) $a['level'] ? 'h4' : 'h3';
	$uid = wp_unique_id( 'meitpw-' );

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-passwort' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	$lex = array(
		'manager' => meit_pw_term_url( 'passwort-manager' ),
		'mfa'     => meit_pw_term_url( 'zwei-faktor-authentifizierung' ),
	);

	ob_start();
	?>
	<div class="meit-pw__head">
		<p class="meit-pw__eyebrow"><?php echo meit_icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Passwort-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-pw__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-pw__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<div class="meit-pw__grid<?php echo $a['generator'] ? '' : ' meit-pw__grid--single'; ?>">
		<div class="meit-pw__check">
			<div class="meit-pw__js">
				<label class="meit-pw__label" for="<?php echo esc_attr( $uid ); ?>-in"><?php esc_html_e( 'Passwort zum Testen', 'meit' ); ?></label>
				<div class="meit-pw__field">
					<input id="<?php echo esc_attr( $uid ); ?>-in" type="password" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="128" placeholder="<?php esc_attr_e( 'z. B. Sommer2026!', 'meit' ); ?>" data-pw-input aria-describedby="<?php echo esc_attr( $uid ); ?>-privacy">
					<button type="button" class="meit-pw__eye" data-pw-toggle aria-pressed="false" aria-label="<?php esc_attr_e( 'Passwort anzeigen', 'meit' ); ?>"><?php echo meit_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
				<p class="meit-pw__privacy" id="<?php echo esc_attr( $uid ); ?>-privacy"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Wird nur in Ihrem Browser geprüft und nirgendwohin gesendet. Tipp: Testen Sie lieber ein ähnliches als Ihr echtes Passwort.', 'meit' ); ?></span></p>

				<div class="meit-pw__meter" data-pw-meter data-level="-1" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
				<div class="meit-pw__verdict">
					<p class="meit-pw__level" data-pw-level><?php esc_html_e( 'Noch nichts eingegeben', 'meit' ); ?></p>
					<p class="meit-pw__time"><span><?php esc_html_e( 'Geschätzte Zeit zum Knacken:', 'meit' ); ?></span> <strong data-pw-time>–</strong></p>
				</div>
				<ul class="meit-pw__facts" data-pw-facts aria-label="<?php esc_attr_e( 'Eigenschaften', 'meit' ); ?>">
					<li data-fact="len"><span data-pw-len>0</span> <?php esc_html_e( 'Zeichen', 'meit' ); ?></li>
					<li data-fact="lower"><?php esc_html_e( 'Kleinbuchstaben', 'meit' ); ?></li>
					<li data-fact="upper"><?php esc_html_e( 'Großbuchstaben', 'meit' ); ?></li>
					<li data-fact="digit"><?php esc_html_e( 'Ziffern', 'meit' ); ?></li>
					<li data-fact="symbol"><?php esc_html_e( 'Sonderzeichen', 'meit' ); ?></li>
				</ul>
				<ul class="meit-pw__tips" data-pw-tips></ul>
				<p class="screen-reader-text" role="status" aria-live="polite" data-pw-live></p>
				<p class="meit-pw__assume"><?php esc_html_e( 'Annahme: 10 Milliarden Versuche pro Sekunde. So schnell lassen sich gestohlene, schwach gespeicherte Passwörter mit moderner Hardware durchprobieren. Viele Online-Dienste bremsen Angreifer stärker; die Schätzung zeigt den ungünstigen Fall. Ein Passwort, das schon einmal in einem Datenleck aufgetaucht ist, gilt immer als unsicher.', 'meit' ); ?></p>
			</div>
			<p class="meit-pw__nojs"><?php esc_html_e( 'Für den Passwort-Check bitte JavaScript aktivieren. Die wichtigsten Regeln stehen gleich darunter.', 'meit' ); ?></p>
		</div>

		<?php if ( $a['generator'] ) : ?>
			<div class="meit-pw__gen" data-pw-gen>
				<p class="meit-pw__eyebrow meit-pw__eyebrow--light"><?php echo meit_icon( 'sparkles' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Passphrasen-Generator', 'meit' ); ?></p>
				<<?php echo esc_attr( $sub ); ?> class="meit-pw__gen-title"><?php esc_html_e( 'Lieber gleich eine starke Passphrase?', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
				<p class="meit-pw__gen-lead"><?php esc_html_e( 'Mehrere zufällige Wörter sind leichter zu merken als „X7#q!fZ“ und trotzdem sehr schwer zu knacken. Ideal als Hauptpasswort für den Passwort-Manager.', 'meit' ); ?></p>
				<div class="meit-pw__phrase-box">
					<p class="meit-pw__phrase" data-pw-phrase aria-live="polite">Tanne-Kompass-Wolke-Geige-Laterne-Ofen-73</p>
					<p class="meit-pw__phrase-note" data-pw-example><?php esc_html_e( 'Beispiel, bitte nicht verwenden.', 'meit' ); ?></p>
				</div>
				<div class="meit-pw__gen-controls meit-pw__js">
					<div class="meit-pw__row">
						<?php // Die Anzeige steht neben der Beschriftung, nicht darin: Ein <label> darf nur zu einem Feld gehören. ?>
						<div class="meit-pw__rowhead">
							<label for="<?php echo esc_attr( $uid ); ?>-words"><?php esc_html_e( 'Wörter', 'meit' ); ?></label>
							<output data-pw-words-out for="<?php echo esc_attr( $uid ); ?>-words">6</output>
						</div>
						<input id="<?php echo esc_attr( $uid ); ?>-words" type="range" min="5" max="8" step="1" value="6" data-pw-words style="--fill:33.3%">
					</div>
					<fieldset class="meit-pw__seps">
						<legend><?php esc_html_e( 'Trennzeichen', 'meit' ); ?></legend>
						<?php
						foreach ( array(
							'-' => '-',
							'.' => '.',
							'_' => '_',
							' ' => __( 'Leerzeichen', 'meit' ),
						) as $val => $label ) :
							?>
							<label><input type="radio" name="<?php echo esc_attr( $uid ); ?>-sep" value="<?php echo esc_attr( $val ); ?>" <?php checked( '-', $val ); ?> data-pw-sep><span><?php echo '-' === $label ? '&#45;' : esc_html( $label ); // Als Entität, sonst macht WordPress daraus einen Gedankenstrich. ?></span></label>
						<?php endforeach; ?>
					</fieldset>
					<label class="meit-pw__num"><input type="checkbox" checked data-pw-num> <span><?php esc_html_e( 'Zahl am Ende anhängen', 'meit' ); ?></span></label>
					<div class="meit-pw__gen-actions">
						<button type="button" class="meit-pw__btn meit-pw__btn--main" data-pw-new><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Neu erzeugen', 'meit' ); ?></span></button>
						<button type="button" class="meit-pw__btn" data-pw-copy><?php echo meit_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span data-pw-copy-label><?php esc_html_e( 'Kopieren', 'meit' ); ?></span></button>
						<button type="button" class="meit-pw__btn meit-pw__btn--text" data-pw-test><?php esc_html_e( 'Im Check testen', 'meit' ); ?></button>
					</div>
					<p class="meit-pw__gen-info" data-pw-gen-info></p>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<ul class="meit-pw__rules">
		<li>
			<strong><?php esc_html_e( 'Länge schlägt Komplexität', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Ab 12 Zeichen, besser 16 und mehr. Fünf oder sechs zufällige Wörter sind stärker als ein kurzes Passwort mit Sonderzeichen.', 'meit' ); ?></span>
		</li>
		<li>
			<strong><?php esc_html_e( 'Für jeden Dienst ein eigenes', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Wird ein Dienst gehackt, probieren Angreifer die Zugangsdaten überall aus. Ein Passwort, ein Konto.', 'meit' ); ?></span>
		</li>
		<li>
			<strong><?php esc_html_e( 'Passwort-Manager nutzen', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Er merkt sich alle Passwörter und erzeugt sichere neue. Sie brauchen nur noch eine starke Passphrase.', 'meit' ); ?></span>
			<?php if ( ! empty( $lex['manager'] ) ) : ?>
				<a href="<?php echo esc_url( $lex['manager'] ); ?>"><?php esc_html_e( 'Was ist ein Passwort-Manager?', 'meit' ); ?></a>
			<?php endif; ?>
		</li>
		<li>
			<strong><?php esc_html_e( 'Zwei-Faktor-Anmeldung einschalten', 'meit' ); ?></strong>
			<span><?php esc_html_e( 'Dann reicht ein gestohlenes Passwort allein nicht mehr. Besonders wichtig ist das bei E-Mail und Microsoft 365.', 'meit' ); ?></span>
			<?php if ( ! empty( $lex['mfa'] ) ) : ?>
				<a href="<?php echo esc_url( $lex['mfa'] ); ?>"><?php esc_html_e( 'Zwei-Faktor einfach erklärt', 'meit' ); ?></a>
			<?php endif; ?>
		</li>
	</ul>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes(
		array(
			'class'         => 'meit-pw',
			'data-no-terms' => '',
		)
	) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-pw" data-no-terms';
	}
	return '<div ' . $attrs . ' data-meit-pw>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-passwort',
			MEIT_URI . '/assets/js/passwort.js',
			array(),
			meit_asset_version( 'assets/js/passwort.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/passwort-check',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title'     => array(
						'type'    => 'string',
						'default' => 'Wie sicher ist Ihr Passwort?',
					),
					'intro'     => array(
						'type'    => 'string',
						'default' => 'Tippen Sie ein Passwort ein und sehen Sie sofort, wie lange ein Angreifer bräuchte, um es zu knacken, und was es stärker macht.',
					),
					'level'     => array(
						'type'    => 'number',
						'default' => 2,
					),
					'generator' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_passwort_check',
			)
		);
	}
);

/*
 * Stil für Phishing-Test und Passwort-Check: nur auf Seiten mit einem der Blöcke, und im <head>
 * (kein Nachladen im Fuß, kein Springen beim Aufbau).
 */
add_action(
	'init',
	function () {
		wp_register_style( 'meit-tools', MEIT_URI . '/assets/css/tools.css', array( 'meit-main' ), meit_asset_version( 'assets/css/tools.css' ) );
	}
);
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		foreach ( (array) apply_filters( 'meit_tools_blocks', array( 'meit/phishing-test', 'meit/passwort-check' ) ) as $block ) {
			if ( has_block( $block, $post ) ) {
				wp_enqueue_style( 'meit-tools' );
				return;
			}
		}
	},
	30
);
