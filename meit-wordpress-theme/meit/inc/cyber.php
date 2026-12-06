<?php
/**
 * Cyberversicherungs-Check (Block meit/cyber-check).
 *
 * Bevor eine Cyberversicherung abgeschlossen wird, fragen Versicherer in einem Risiko-Fragebogen nach
 * den Schutzmaßnahmen im Betrieb. Dieser Check stellt typische Fragen vorab – als Fragebogen mit vier
 * Bereichen und einer Auswertung, die beim Ausfüllen mitläuft. Ausgewertet wird nur im Browser.
 *
 * Rechtliches (Stand Dezember 2026):
 * - § 16 und § 17 VersVG: Wer bei Vertragsabschluss erhebliche Umstände verschweigt oder unrichtig angibt,
 *   riskiert den Rücktritt des Versicherers; ausdrücklich und schriftlich erfragte Umstände gelten im Zweifel
 *   als erheblich. Deshalb gibt es „Weiß nicht“ und den Hinweis, im echten Fragebogen ehrlich zu antworten.
 * - ME-IT vermittelt keine Versicherungen und berät nicht zu Versicherungsprodukten; auf Wunsch wird nur
 *   ein Kontakt genannt (siehe WKO, Tippgeber). Die Fragen sind Beispiele, jeder Versicherer fragt anders.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bereiche und Fragen. „core“ markiert Punkte, nach denen Fragebögen besonders oft fragen.
 *
 * @return array
 */
function meit_cyber_groups() {
	$g = array(
		array(
			'title' => 'Zugänge & Konten',
			'icon'  => 'key',
			'q'     => array(
				array(
					'id'    => 'mfa',
					'short' => 'Zwei-Faktor für E-Mail und Cloud',
					'q'     => 'Ist für E-Mail, Microsoft 365 und andere Cloud-Dienste eine Zwei-Faktor-Anmeldung (MFA) aktiv?',
					'why'   => 'Gestohlene Passwörter sind ein häufiger Einstieg. Mit einem zweiten Faktor reicht das Passwort allein nicht mehr.',
					'rec'   => 'Zwei-Faktor-Anmeldung für alle Konten in E-Mail und Microsoft 365 einschalten.',
					'slug'  => 'windows-server-office-365',
					'core'  => true,
				),
				array(
					'id'    => 'remote',
					'short' => 'Zwei-Faktor für Fernzugang und Admins',
					'q'     => 'Brauchen Fernzugänge (VPN, Fernwartung) und Administrator-Konten ebenfalls einen zweiten Faktor?',
					'why'   => 'Über Fernzugänge und Admin-Konten erreicht ein Angreifer alles auf einmal. Viele Fragebögen fragen das eigens ab.',
					'rec'   => 'VPN, Fernwartung und Admin-Konten zusätzlich mit einem zweiten Faktor absichern.',
					'slug'  => 'securepoint-firewall-it-security',
					'core'  => true,
				),
				array(
					'id'    => 'admin',
					'short' => 'Alltag ohne Adminrechte',
					'q'     => 'Arbeiten alle im Alltag mit persönlichen Konten und ohne Administratorrechte?',
					'why'   => 'Mit Adminrechten darf Schadsoftware alles. Gemeinsame Konten machen unklar, wer was getan hat.',
					'rec'   => 'Persönliche Konten für alle, Adminrechte nur für die Verwaltung und getrennt vom Alltagskonto.',
					'slug'  => 'services',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Datensicherung',
			'icon'  => 'backup',
			'q'     => array(
				array(
					'id'    => 'backup',
					'short' => 'Tägliche, automatische Sicherung',
					'q'     => 'Werden alle wichtigen Daten mindestens täglich automatisch gesichert?',
					'why'   => 'Was seit der letzten Sicherung dazugekommen ist, ist nach einem Angriff verloren – egal, was die Versicherung zahlt.',
					'rec'   => 'Automatische, tägliche Sicherung aller wichtigen Daten einrichten und überwachen.',
					'slug'  => 'cloud-backup-disaster-recovery',
					'core'  => true,
				),
				array(
					'id'    => 'offline',
					'short' => 'Kopie offline oder unveränderbar',
					'q'     => 'Liegt mindestens eine Kopie offline oder ist sie gegen Löschen und Verändern geschützt?',
					'why'   => 'Erpressungstrojaner suchen gezielt nach Sicherungen. Fragebögen wollen deshalb wissen, ob sich das Backup verändern oder vernichten lässt.',
					'rec'   => 'Eine Kopie mit Löschschutz (unveränderbar) in der Cloud oder offline aufbewahren.',
					'slug'  => 'backup-check',
					'core'  => true,
				),
				array(
					'id'    => 'restore',
					'short' => 'Wiederherstellung getestet',
					'q'     => 'Wurde in den letzten 12 Monaten getestet, ob sich die Sicherung wirklich zurückspielen lässt?',
					'why'   => 'Erst das Zurückholen zeigt, ob eine Sicherung taugt – und wie lange Sie im Ernstfall stillstehen.',
					'rec'   => 'Wiederherstellung regelmäßig testen und das Ergebnis festhalten.',
					'slug'  => 'backup-check',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Systeme & Schutz',
			'icon'  => 'shield',
			'q'     => array(
				array(
					'id'    => 'updates',
					'short' => 'Updates zeitnah',
					'q'     => 'Werden Sicherheitsupdates für Windows, Server, Firewall und Programme zeitnah eingespielt?',
					'why'   => 'Bekannte Lücken werden oft wenige Tage nach ihrer Veröffentlichung ausgenutzt. Fragebögen fragen deshalb nach dem Update-Rhythmus.',
					'rec'   => 'Updates zentral und automatisch einspielen – inklusive Server, Firewall und Fachprogrammen.',
					'slug'  => 'services',
					'core'  => true,
				),
				array(
					'id'    => 'eol',
					'short' => 'Keine Systeme ohne Hersteller-Support',
					'q'     => 'Bekommen alle Systeme noch Sicherheitsupdates vom Hersteller?',
					'why'   => 'Für Systeme ohne Support werden Lücken nicht mehr geschlossen. Ob das bei Ihnen zutrifft, zeigt der Support-Ende-Check in einer Minute.',
					'rec'   => 'Systeme ohne Hersteller-Support ersetzen, aktualisieren oder vom Netz trennen.',
					'slug'  => 'support-ende-check',
					'core'  => false,
				),
				array(
					'id'    => 'edr',
					'short' => 'Virenschutz oder EDR überall',
					'q'     => 'Ist auf allen PCs, Laptops und Servern ein aktueller Virenschutz oder Endpoint-Schutz (EDR) aktiv?',
					'why'   => 'Ein einziges ungeschütztes Gerät reicht als Einstieg. EDR erkennt Angriffe auch am Verhalten, nicht nur an bekannten Signaturen.',
					'rec'   => 'Auf allen Geräten einen zentral verwalteten Schutz einsetzen, am besten EDR.',
					'slug'  => 'edr-mdr-soc',
					'core'  => true,
				),
				array(
					'id'    => 'firewall',
					'short' => 'Gewartete Firewall',
					'q'     => 'Schützt eine gewartete Firewall den Übergang ins Internet – nicht nur der Router vom Provider?',
					'why'   => 'Eine Firmen-Firewall filtert Schadsoftware, trennt Netzbereiche und meldet Auffälliges.',
					'rec'   => 'Eine gewartete Firewall mit Virenfilter und getrennten Netzbereichen einsetzen.',
					'slug'  => 'securepoint-firewall-it-security',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Menschen & Notfall',
			'icon'  => 'users',
			'q'     => array(
				array(
					'id'    => 'awareness',
					'short' => 'Schulung zu Phishing',
					'q'     => 'Wurden Ihre Mitarbeitenden in den letzten 12 Monaten zu Phishing und Betrugsmaschen geschult?',
					'why'   => 'Gefälschte Rechnungen und angebliche Chef-Mails richten sich an Menschen, nicht an Technik.',
					'rec'   => 'Kurze, regelmäßige Schulungen zu Phishing und Betrugsmaschen – mit Beispielen aus Ihrem Alltag.',
					'slug'  => 'phishing-test',
					'core'  => false,
				),
				array(
					'id'    => 'plan',
					'short' => 'Notfallplan',
					'q'     => 'Gibt es einen Notfallplan: wer bei einem Angriff was tut und wen Sie anrufen?',
					'why'   => 'Im Ernstfall zählen Stunden. Mit Plan sind die ersten Schritte klar, und Meldefristen – etwa 72 Stunden nach DSGVO – gehen nicht unter.',
					'rec'   => 'Einen kurzen Notfallplan erstellen: Ansprechpartner, Sofortmaßnahmen, Meldepflichten.',
					'slug'  => 'it-notfall',
					'core'  => false,
				),
			),
		),
	);
	return (array) apply_filters( 'meit_cyber_groups', $g );
}

/**
 * Adresse einer Seite oder leer.
 *
 * @param string $slug Seitenadresse.
 * @return array{0:string,1:string} URL und Titel.
 */
function meit_cyber_link( $slug ) {
	$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $slug ) : null;
	if ( ! $page ) {
		return array( '', '' );
	}
	return array( get_permalink( $page ), html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_cyber_check( $a ) {
	$a = wp_parse_args(
		$a,
		array(
			'title'   => 'Bereit für den Fragebogen der Versicherung?',
			'intro'   => 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit – und zeigt, was Sie vor dem Antrag klären sollten.',
			'partner' => true,
			'level'   => 2,
		)
	);
	$tag     = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$gtag    = 'h2' === $tag ? 'h3' : 'h4';
	$uid     = wp_unique_id( 'meitcyb-' );
	$contact = meit_cyber_link( 'contact' );
	$groups  = meit_cyber_groups();
	$total   = 0;
	foreach ( $groups as $g ) {
		$total += count( $g['q'] );
	}
	$config = array(
		'contact' => $contact[0],
		'total'   => $total,
		't'       => array(
			'count'     => __( '%1$d von %2$d beantwortet', 'meit' ),
			'countMini' => __( '%1$d/%2$d', 'meit' ),
			'met'       => __( '%1$d von %2$d erfüllt', 'meit' ),
			'more'      => __( 'Mehr zu %s', 'meit' ),
			'core'      => __( 'oft gefragt', 'meit' ),
			'unknown'   => __( 'unklar', 'meit' ),
			'part'      => __( 'teilweise', 'meit' ),
			'no'        => __( 'fehlt', 'meit' ),
			'date'      => __( 'Stand: %s', 'meit' ),
			'label'     => __( '%1$d von %2$d Punkten erfüllt', 'meit' ),
			'mailHead'  => __( 'Ich bereite mich auf eine Cyberversicherung vor. Laut Cyberversicherungs-Check sind diese Punkte offen:', 'meit' ),
			'mailAsk'   => __( 'Sie kennen eine gute Cyberversicherung – bitte nennen Sie mir den Kontakt. Außerdem möchte ich besprechen, wie wir die IT auf den Fragebogen vorbereiten.', 'meit' ),
			'levels'    => array(
				'start' => array( __( 'Noch keine Antworten', 'meit' ), __( 'Beantworten Sie die Fragen links – die Auswertung läuft mit.', 'meit' ) ),
				'run'   => array( __( 'Auswertung läuft', 'meit' ), __( 'Die offenen Punkte erscheinen hier, sobald Sie antworten.', 'meit' ) ),
				'good'  => array( __( 'Gut vorbereitet', 'meit' ), __( 'Ihre Antworten decken die Punkte ab, nach denen Versicherer typischerweise fragen. Halten Sie den Stand aktuell und belegbar.', 'meit' ) ),
				'mid'   => array( __( 'Fast bereit', 'meit' ), __( 'Die Grundlagen stehen. Diese Punkte sollten Sie noch schließen oder belegen können:', 'meit' ) ),
				'bad'   => array( __( 'Vor dem Antrag klären', 'meit' ), __( 'Bei Punkten, nach denen Versicherer besonders oft fragen, gibt es Lücken oder Unklarheiten. Klären Sie sie, bevor Sie den Fragebogen ausfüllen:', 'meit' ) ),
			),
		),
	);

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-cyber' );
		wp_enqueue_script( 'meit-cyber' );
		if ( function_exists( 'meit_profil_enqueue' ) && function_exists( 'meit_profil_url' ) && meit_profil_url() ) {
			meit_profil_enqueue();
		}
	}

	$answers = array(
		'2' => __( 'Ja', 'meit' ),
		'1' => __( 'Teilweise', 'meit' ),
		'0' => __( 'Nein', 'meit' ),
		'u' => __( 'Weiß nicht', 'meit' ),
	);

	ob_start();
	?>
	<div class="meit-cyb__head">
		<p class="meit-cyb__eyebrow"><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Cyberversicherungs-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-cyb__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-cyb__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
		<p class="meit-cyb__date" data-cyb-date hidden></p>
	</div>
	<div class="meit-cyb__grid">
		<form class="meit-cyb__form" novalidate>
			<div class="meit-cyb__mini" aria-hidden="true"><span class="meit-cyb__mini-bar"><i data-cyb-minibar></i></span><span data-cyb-mini><?php echo esc_html( sprintf( '0/%d', $total ) ); ?></span><a href="#<?php echo esc_attr( $uid ); ?>-panel" tabindex="-1"><?php esc_html_e( 'Auswertung', 'meit' ); ?></a></div>
			<?php
			$n = 0;
			foreach ( $groups as $gi => $g ) :
				$gid = $uid . '-g' . $gi;
				?>
				<section class="meit-cyb__group" aria-labelledby="<?php echo esc_attr( $gid ); ?>">
					<<?php echo esc_attr( $gtag ); ?> class="meit-cyb__gtitle" id="<?php echo esc_attr( $gid ); ?>"><span class="meit-cyb__gicon"><?php echo meit_icon( $g['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $g['title'] ); ?></<?php echo esc_attr( $gtag ); ?>>
					<?php
					foreach ( $g['q'] as $q ) :
						++$n;
						$link = meit_cyber_link( $q['slug'] );
						?>
						<fieldset class="meit-cyb__q" data-q="<?php echo esc_attr( $q['id'] ); ?>" data-core="<?php echo $q['core'] ? '1' : '0'; ?>" data-short="<?php echo esc_attr( $q['short'] ); ?>" data-rec="<?php echo esc_attr( $q['rec'] ); ?>" data-link="<?php echo esc_url( $link[0] ); ?>" data-link-text="<?php echo esc_attr( $link[1] ); ?>">
							<legend class="meit-cyb__legend"><span class="meit-cyb__num"><?php echo esc_html( sprintf( '%02d', $n ) ); ?></span><span class="meit-cyb__qt"><?php echo esc_html( $q['q'] ); ?><?php if ( $q['core'] ) : ?> <span class="meit-cyb__core"><?php esc_html_e( 'oft gefragt', 'meit' ); ?></span><?php endif; ?></span></legend>
							<p class="meit-cyb__why"><?php echo esc_html( $q['why'] ); ?></p>
							<div class="meit-cyb__ans">
								<?php foreach ( $answers as $val => $label ) : ?>
									<label class="meit-cyb__a meit-cyb__a--<?php echo esc_attr( $val ); ?>">
										<input type="radio" name="<?php echo esc_attr( $uid . '-' . $q['id'] ); ?>" value="<?php echo esc_attr( $val ); ?>">
										<span><?php echo esc_html( $label ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
		</form>
		<aside class="meit-cyb__panel" id="<?php echo esc_attr( $uid ); ?>-panel" aria-label="<?php esc_attr_e( 'Auswertung', 'meit' ); ?>" tabindex="-1">
			<div class="meit-cyb__card">
				<p class="meit-cyb__plabel"><?php esc_html_e( 'Auswertung', 'meit' ); ?></p>
				<ol class="meit-cyb__dots" aria-hidden="true">
					<?php for ( $i = 0; $i < $total; $i++ ) : ?>
						<li></li>
					<?php endfor; ?>
				</ol>
				<p class="meit-cyb__count" data-cyb-count><?php echo esc_html( sprintf( '0 von %d beantwortet', $total ) ); ?></p>
				<div class="meit-cyb__status" data-cyb-status aria-live="polite">
					<p class="meit-cyb__level" data-cyb-level><?php esc_html_e( 'Noch keine Antworten', 'meit' ); ?></p>
					<p class="meit-cyb__text" data-cyb-text>
						<span class="meit-cyb__js"><?php esc_html_e( 'Beantworten Sie die Fragen – die Auswertung läuft mit.', 'meit' ); ?></span>
						<span class="meit-cyb__nojs"><?php esc_html_e( 'Für die automatische Auswertung bitte JavaScript aktivieren – oder nutzen Sie die Fragen als Checkliste.', 'meit' ); ?></span>
					</p>
				</div>
				<div class="meit-cyb__gaps" data-cyb-gaps hidden>
					<ol></ol>
				</div>
				<div class="meit-cyb__actions">
					<?php if ( $contact[0] ) : ?>
						<a class="meit-cyb__btn meit-cyb__btn--main" href="<?php echo esc_url( $contact[0] ); ?>" data-cyb-talk><?php esc_html_e( 'Lücken mit ME-IT schließen', 'meit' ); ?></a>
					<?php endif; ?>
					<button type="button" class="meit-cyb__btn" data-cyb-print><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Als Checkliste drucken', 'meit' ); ?></button>
					<button type="button" class="meit-cyb__reset" data-cyb-reset hidden><?php esc_html_e( 'Antworten zurücksetzen', 'meit' ); ?></button>
				</div>
				<div class="meit-cyb__pf" data-cyb-pf></div>
			</div>
			<?php if ( $a['partner'] && $contact[0] ) : ?>
				<div class="meit-cyb__partner">
					<span class="meit-cyb__partner-icon"><?php echo meit_icon( 'umbrella' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<p><strong><?php esc_html_e( 'Wir kennen eine gute Cyberversicherung.', 'meit' ); ?></strong> <?php esc_html_e( 'Fragen Sie nach – wir nennen Ihnen gern den Kontakt.', 'meit' ); ?></p>
					<a href="<?php echo esc_url( $contact[0] ); ?>" data-cyb-ask><?php esc_html_e( 'Kontakt erfragen', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				</div>
			<?php endif; ?>
		</aside>
	</div>
	<p class="meit-cyb__note">
		<?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span><?php esc_html_e( 'Ihre Antworten bleiben in Ihrem Browser, an uns wird nichts übertragen. Die Fragen sind typische Beispiele, jeder Versicherer fragt anders. Im echten Fragebogen gilt: wahrheitsgemäß antworten – falsche oder fehlende Angaben können den Versicherungsschutz kosten. ME-IT vermittelt keine Versicherungen und berät nicht zu Tarifen.', 'meit' ); ?></span>
	</p>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' )
		? get_block_wrapper_attributes(
			array(
				'class'       => 'meit-cyb',
				'data-config' => wp_json_encode( $config ),
			)
		)
		: 'class="meit-cyb" data-config="' . esc_attr( wp_json_encode( $config ) ) . '"';
	return '<div ' . $attrs . ' data-meit-cyber>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		// meit-main gibt es nur auf der Website; im Editor kommen die Grundstile über add_editor_style.
		wp_register_style( 'meit-cyber', MEIT_URI . '/assets/css/cyber.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/cyber.css' ) );
		wp_register_script(
			'meit-cyber',
			MEIT_URI . '/assets/js/cyber.js',
			array(),
			meit_asset_version( 'assets/js/cyber.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/cyber-check',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-cyber',
				'attributes'      => array(
					'title'   => array(
						'type'    => 'string',
						'default' => 'Bereit für den Fragebogen der Versicherung?',
					),
					'intro'   => array(
						'type'    => 'string',
						'default' => 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit – und zeigt, was Sie vor dem Antrag klären sollten.',
					),
					'partner' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'level'   => array(
						'type'    => 'number',
						'default' => 2,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_cyber_check',
			)
		);
	}
);

/**
 * Stil schon im Kopf laden, wenn die Seite den Block enthält (kein Aufflackern).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/cyber-check', $post ) ) {
			wp_enqueue_style( 'meit-cyber' );
		}
	},
	30
);
