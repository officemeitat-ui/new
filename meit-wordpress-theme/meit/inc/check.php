<?php
/**
 * Interaktiver IT-Sicherheits-Check (Block meit/sicherheitscheck).
 *
 * Zehn Fragen, eine nach der anderen, danach ein Ergebnis mit Punkten und den drei
 * wichtigsten nächsten Schritten. Die Auswertung passiert nur im Browser – es wird nichts
 * gespeichert oder übertragen. Ohne JavaScript erscheinen die Fragen als Checkliste.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fragen mit Gewichtung und Empfehlung.
 *
 * @return array
 */
function meit_check_questions() {
	$q = array(
		array(
			'id'     => 'backup',
			'q'      => 'Werden Ihre Daten täglich gesichert, und liegt mindestens eine Kopie außer Haus oder offline?',
			'hint'   => 'Eine Kopie, die ständig mit dem Netzwerk verbunden ist, verschlüsselt ein Erpressungstrojaner gleich mit.',
			'weight' => 3,
			'rec'    => 'Backup nach der 3-2-1-Regel aufbauen: drei Kopien, zwei Medien, eine davon außer Haus oder unveränderbar.',
			'slug'   => 'cloud-backup-disaster-recovery',
		),
		array(
			'id'     => 'restore',
			'q'      => 'Wurde in den letzten 12 Monaten getestet, ob sich ein Backup wirklich zurückspielen lässt?',
			'hint'   => 'Viele Sicherungen scheitern erst im Ernstfall: an fehlenden Dateien oder an der Zeit, die das Zurückspielen dauert.',
			'weight' => 2,
			'rec'    => 'Wiederherstellung regelmäßig testen und messen, wie lange Sie im Ernstfall stillstehen würden.',
			'slug'   => 'cloud-backup-disaster-recovery',
		),
		array(
			'id'     => 'mfa',
			'q'      => 'Ist für E-Mail, Microsoft 365 und Fernzugänge eine Zwei-Faktor-Anmeldung (MFA) aktiv?',
			'hint'   => 'Gestohlene Passwörter sind einer der häufigsten Einstiege. Laut einer Studie mit Microsoft-Konten senkt MFA das Risiko einer Kontoübernahme um über 99 Prozent.',
			'weight' => 3,
			'rec'    => 'Zwei-Faktor-Anmeldung für alle Konten einschalten, zuerst für E-Mail, Microsoft 365 und VPN.',
			'slug'   => 'windows-server-office-365',
		),
		array(
			'id'     => 'updates',
			'q'      => 'Werden Windows, Programme, Server und Firewall mindestens monatlich aktualisiert?',
			'hint'   => 'Zwischen dem Auffinden einer Lücke und ihrer Ausnutzung können laut KPMG-Cybersecurity-Studie 2026 heute wenige Stunden liegen.',
			'weight' => 2,
			'rec'    => 'Updates zentral und automatisch einspielen lassen, inklusive Server, Firewall und Fachprogrammen.',
			'slug'   => 'services',
		),
		array(
			'id'     => 'firewall',
			'q'      => 'Schützt eine professionell gewartete Firewall Ihr Firmennetz, nicht nur der Router vom Provider?',
			'hint'   => 'Eine Firmen-Firewall filtert Schadsoftware, trennt Netzbereiche und meldet Auffälligkeiten.',
			'weight' => 2,
			'rec'    => 'Eine gewartete Firewall mit Virenfilter und getrennten Netzbereichen (z. B. Gäste-WLAN) einsetzen.',
			'slug'   => 'securepoint-firewall-it-security',
		),
		array(
			'id'     => 'edr',
			'q'      => 'Ist auf allen PCs und Servern ein moderner Endpoint-Schutz (EDR) installiert statt nur eines klassischen Virenscanners?',
			'hint'   => 'EDR erkennt verdächtiges Verhalten, auch bei Angriffen, für die es noch keine Virensignatur gibt.',
			'weight' => 2,
			'rec'    => 'Den klassischen Virenscanner durch EDR ersetzen, der Angriffe am Verhalten erkennt und Geräte isolieren kann.',
			'slug'   => 'edr-mdr-soc',
		),
		array(
			'id'     => 'monitoring',
			'q'      => 'Schaut jemand auch nachts und am Wochenende auf Sicherheitsalarme und greift sofort ein?',
			'hint'   => 'Ransomware wird meist außerhalb der Geschäftszeiten ausgelöst, wenn niemand hinsieht.',
			'weight' => 2,
			'rec'    => 'Alarme rund um die Uhr überwachen lassen (MDR), damit ein Angriff gestoppt wird, bevor er Schaden anrichtet.',
			'slug'   => 'edr-mdr-soc',
		),
		array(
			'id'     => 'admin',
			'q'      => 'Arbeiten alle im Alltag ohne Administratorrechte und mit eigenen, persönlichen Zugängen?',
			'hint'   => 'Mit Adminrechten darf Schadsoftware alles. Gemeinsame Konten machen es unmöglich, nachzuvollziehen, wer was getan hat.',
			'weight' => 1,
			'rec'    => 'Persönliche Konten für alle und Adminrechte nur dort, wo sie wirklich gebraucht werden.',
			'slug'   => 'services',
		),
		array(
			'id'     => 'awareness',
			'q'      => 'Wurden Ihre Mitarbeitenden in den letzten 12 Monaten zu Phishing und Betrugsmaschen geschult?',
			'hint'   => 'Gefälschte Rechnungen und angebliche „Chef-Mails“ gehören zu den häufigsten Betrugsmaschen gegen Betriebe.',
			'weight' => 2,
			'rec'    => 'Kurze, regelmäßige Schulungen zu Phishing und Betrugsmaschen, mit Beispielen aus dem eigenen Alltag.',
			'slug'   => 'securepoint-firewall-it-security',
		),
		array(
			'id'     => 'plan',
			'q'      => 'Gibt es einen schriftlichen Notfallplan: wen Sie anrufen, was abgeschaltet wird, wer Kunden und Behörden informiert?',
			'hint'   => 'Bei einer Datenpanne laufen gesetzliche Meldefristen, etwa 72 Stunden nach DSGVO.',
			'weight' => 1,
			'rec'    => 'Einen einseitigen Notfallplan erstellen: Ansprechpartner, Sofortmaßnahmen, Meldepflichten.',
			'slug'   => 'edr-mdr-soc',
		),
	);
	return apply_filters( 'meit_check_questions', $q );
}

/**
 * Block-Ausgabe.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_sicherheitscheck( $atts ) {
	$atts    = wp_parse_args(
		$atts,
		array(
			'title' => 'Wie sicher ist Ihre IT?',
			'intro' => 'Zehn Fragen, rund zwei Minuten. Am Ende sehen Sie, wo Ihr Betrieb steht und welche drei Schritte am meisten bringen.',
			'level' => 2,
		)
	);
	$tag     = 3 === (int) $atts['level'] ? 'h3' : 'h2';
	$uid     = wp_unique_id( 'meitcheck-' );
	$contact = meit_page_by_slug( 'contact' );
	$config  = array(
		'contact'  => $contact ? get_permalink( $contact ) : '',
		'callback' => function_exists( 'meit_callback_active' ) && meit_callback_active(),
		'chat'     => function_exists( 'meit_chat_active' ) && meit_chat_active(),
		'phone'    => meit_opt( 'phone' ),
		'levels'   => array(
			'good' => array(
				'title' => 'Gut aufgestellt',
				'text'  => 'Die wichtigsten Grundlagen sind da. Lassen Sie die Details trotzdem regelmäßig prüfen. Angreifer suchen gezielt nach der einen Lücke.',
			),
			'mid'  => array(
				'title' => 'Ausbaufähig',
				'text'  => 'Einiges ist vorhanden, aber es gibt Lücken, die Angreifer gezielt ausnutzen. Diese Schritte bringen am meisten:',
			),
			'bad'  => array(
				'title' => 'Dringender Handlungsbedarf',
				'text'  => 'Ein Angriff hätte derzeit leichtes Spiel, und ohne verlässliches Backup drohen tagelange Ausfälle. Fangen Sie hier an:',
			),
		),
	);

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-check' );
	}

	ob_start();
	?>
	<div class="meit-check-tool__head">
		<p class="meit-check-tool__eyebrow"><?php echo meit_icon( 'target' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'IT-Sicherheits-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-check-tool__title"><?php echo esc_html( $atts['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $atts['intro'] ) : ?>
			<p class="meit-check-tool__intro"><?php echo esc_html( $atts['intro'] ); ?></p>
		<?php endif; ?>
	</div>
	<div class="meit-check-tool__bar" aria-hidden="true"><span></span></div>
	<form class="meit-check-tool__form" novalidate>
		<p class="meit-check-tool__count" aria-live="polite"></p>
		<?php foreach ( meit_check_questions() as $i => $q ) : ?>
			<?php $page = meit_page_by_slug( $q['slug'] ); ?>
			<fieldset class="meit-check-q" data-weight="<?php echo esc_attr( (string) $q['weight'] ); ?>" data-rec="<?php echo esc_attr( $q['rec'] ); ?>" data-link="<?php echo esc_url( $page ? get_permalink( $page ) : '' ); ?>" data-link-text="<?php echo esc_attr( $page ? html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES, 'UTF-8' ) : '' ); ?>">
				<legend><span class="meit-check-q__num"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span><span class="meit-check-q__text"><?php echo esc_html( $q['q'] ); ?></span></legend>
				<p class="meit-check-q__hint"><?php echo esc_html( $q['hint'] ); ?></p>
				<div class="meit-check-q__answers">
					<?php
					foreach ( array(
						'2' => __( 'Ja', 'meit' ),
						'1' => __( 'Teilweise / weiß nicht', 'meit' ),
						'0' => __( 'Nein', 'meit' ),
					) as $val => $label ) :
						?>
						<label class="meit-check-a meit-check-a--<?php echo esc_attr( $val ); ?>">
							<input type="radio" name="<?php echo esc_attr( $uid . '-' . $q['id'] ); ?>" value="<?php echo esc_attr( $val ); ?>">
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>
		<div class="meit-check-tool__nav">
			<button type="button" class="meit-check-tool__back" data-check-back hidden><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Zurück', 'meit' ); ?></button>
		</div>
	</form>
	<div class="meit-check-tool__result" data-check-result hidden tabindex="-1"></div>
	<p class="meit-check-tool__note">
		<?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="meit-check-tool__note-js"><?php esc_html_e( 'Ihre Antworten bleiben in Ihrem Browser, an uns wird nichts übertragen. Der Check ersetzt keine Prüfung vor Ort.', 'meit' ); ?></span>
		<span class="meit-check-tool__note-nojs"><?php esc_html_e( 'Für die automatische Auswertung bitte JavaScript aktivieren oder die Fragen als Checkliste nutzen.', 'meit' ); ?></span>
	</p>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' )
		? get_block_wrapper_attributes(
			array(
				'class'       => 'meit-check-tool',
				'data-config' => wp_json_encode( $config ),
			)
		)
		: 'class="meit-check-tool" data-config="' . esc_attr( wp_json_encode( $config ) ) . '"';
	return '<div ' . $attrs . ' data-meit-check>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-check',
			MEIT_URI . '/assets/js/check.js',
			array(),
			meit_asset_version( 'assets/js/check.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/sicherheitscheck',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie sicher ist Ihre IT?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Zehn Fragen, rund zwei Minuten. Am Ende sehen Sie, wo Ihr Betrieb steht und welche drei Schritte am meisten bringen.',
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
				'render_callback' => 'meit_render_sicherheitscheck',
			)
		);
	}
);
