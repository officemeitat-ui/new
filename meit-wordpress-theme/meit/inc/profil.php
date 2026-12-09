<?php
/**
 * Sicherheitsprofil: Ergebnisse der Selbsttests gesammelt ansehen.
 *
 * Nur auf ausdrücklichen Wunsch merkt sich der Browser der Besucher die Ergebnisse (localStorage) –
 * auf dem eigenen Gerät, ohne Übertragung an den Server. Der Block meit/sicherheitsprofil zeigt sie
 * zusammen: Stand je Test, Gesamtbild, nächste Schritte, Drucken und „Mit ME-IT besprechen“.
 * Die Tools melden ihr Ergebnis über window.meitProfilQ; profil.js übernimmt Anzeige und Speicherung.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Die Tests, die im Profil erscheinen (Reihenfolge = Anzeige).
 *
 * @return array<string,array{title:string,slug:string,icon:string,desc:string,time:string}>
 */
function meit_profil_tools() {
	return (array) apply_filters(
		'meit_profil_tools',
		array(
			'sicherheitscheck' => array(
				'title' => 'IT-Sicherheits-Check',
				'slug'  => 'it-sicherheitscheck',
				'icon'  => 'target',
				'desc'  => 'Zehn Fragen zu Backup, Updates, Firewall und Anmeldung',
				'time'  => 'rund 2 Minuten',
			),
			'backup'           => array(
				'title' => 'Backup-Check',
				'slug'  => 'backup-check',
				'icon'  => 'backup',
				'desc'  => 'Übersteht die Datensicherung Trojaner, Brand und Defekt?',
				'time'  => 'rund 2 Minuten',
			),
			'lifecycle'        => array(
				'title' => 'Support-Ende-Check',
				'slug'  => 'support-ende-check',
				'icon'  => 'calendar-check',
				'desc'  => 'Bekommen Windows, Server und Office noch Updates?',
				'time'  => '1 Minute',
			),
			'mailcheck'        => array(
				'title' => 'E-Mail-Check',
				'slug'  => 'e-mail-check',
				'icon'  => 'mail-check',
				'desc'  => 'Kann man Ihre Absenderadresse fälschen?',
				'time'  => 'Sekunden',
			),
			'webcheck'         => array(
				'title' => 'Website-Check',
				'slug'  => 'website-check',
				'icon'  => 'web-check',
				'desc'  => 'Zertifikat, HTTPS und Schutz-Header Ihrer Website',
				'time'  => 'Sekunden',
			),
			'phishing'         => array(
				'title' => 'Phishing-Test',
				'slug'  => 'phishing-test',
				'icon'  => 'hook',
				'desc'  => 'Neun Mails und SMS: echt oder Falle?',
				'time'  => 'rund 3 Minuten',
			),
			'nis2'             => array(
				'title' => 'NIS2-Check',
				'slug'  => 'nis2-check',
				'icon'  => 'file-check',
				'desc'  => 'Fällt Ihr Betrieb unter das NISG 2026?',
				'time'  => 'rund 2 Minuten',
			),
			'cyber'            => array(
				'title' => 'Cyberversicherungs-Check',
				'slug'  => 'cyberversicherung',
				'icon'  => 'umbrella',
				'desc'  => 'Bereit für den Fragebogen der Versicherung?',
				'time'  => 'rund 3 Minuten',
			),
			'm365'             => array(
				'title' => 'Microsoft-365-Check',
				'slug'  => 'microsoft-365-check',
				'icon'  => 'cloud',
				'desc'  => 'Ist Ihr Microsoft 365 richtig eingestellt?',
				'time'  => 'rund 3 Minuten',
			),
			'netz'             => array(
				'title' => 'Netzwerk- & WLAN-Check',
				'slug'  => 'netzwerk-check',
				'icon'  => 'wifi',
				'desc'  => 'Wie sicher sind Router, Firewall und WLAN?',
				'time'  => 'rund 3 Minuten',
			),
		)
	);
}

/**
 * Adresse des Profils: die Seite mit dem Block (Standard: „IT-Sicherheit selbst testen“).
 * Leer, wenn es keine solche Seite gibt – dann bieten die Tools das Merken gar nicht erst an.
 *
 * @return string
 */
function meit_profil_url() {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$url  = '';
	$slug = (string) apply_filters( 'meit_profil_page', 'it-sicherheit-testen' );
	$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $slug ) : get_page_by_path( $slug );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status && has_block( 'meit/sicherheitsprofil', $page ) ) {
		$url = get_permalink( $page ) . '#sicherheitsprofil';
	}
	$url = (string) apply_filters( 'meit_profil_url', $url );
	return $url;
}

/**
 * Texte und Einstellungen für profil.js.
 *
 * @return array
 */
function meit_profil_config() {
	$tools = array();
	foreach ( meit_profil_tools() as $key => $t ) {
		$page          = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $t['slug'] ) : null;
		$tools[ $key ] = array(
			'title' => $t['title'],
			'url'   => $page ? get_permalink( $page ) : '',
		);
	}
	$contact = function_exists( 'meit_mailcheck_contact_url' ) ? meit_mailcheck_contact_url() : '';
	return array(
		'url'     => meit_profil_url(),
		'contact' => $contact,
		'tools'   => $tools,
		't'       => array(
			'offerTitle' => __( 'Ergebnis merken?', 'meit' ),
			'offerText'  => __( 'Im Sicherheitsprofil sehen Sie alle Ihre Tests zusammen – mit den nächsten Schritten. Gespeichert wird nur in diesem Browser, an uns wird nichts übertragen.', 'meit' ),
			'offerBtn'   => __( 'Im Profil merken', 'meit' ),
			'saved'      => __( 'Im Sicherheitsprofil gemerkt – nur in diesem Browser.', 'meit' ),
			'open'       => __( 'Profil ansehen', 'meit' ),
			'failed'     => __( 'Ihr Browser erlaubt das Speichern hier nicht (z. B. im privaten Modus).', 'meit' ),
			'levels'     => array(
				'good' => __( 'Gut', 'meit' ),
				'mid'  => __( 'Offene Punkte', 'meit' ),
				'bad'  => __( 'Handlungsbedarf', 'meit' ),
				'info' => __( 'Einstufung', 'meit' ),
				'open' => __( 'Noch nicht gemacht', 'meit' ),
			),
			'overall'    => array(
				'none'    => array( __( 'Noch keine Ergebnisse', 'meit' ), __( 'Machen Sie einen der Tests und merken Sie sich das Ergebnis – hier sehen Sie dann alles zusammen.', 'meit' ) ),
				'bad'     => array( __( 'Hier sollten Sie bald handeln', 'meit' ), __( 'Mindestens ein Test zeigt eine ernste Lücke. Die wichtigsten Schritte stehen unten – am besten fangen Sie oben an.', 'meit' ) ),
				'mid'     => array( __( 'Solide Basis mit offenen Punkten', 'meit' ), __( 'Vieles passt schon. Ein paar Punkte sind offen – unten sehen Sie, welche zuerst drankommen sollten.', 'meit' ) ),
				'good'    => array( __( 'Sehr gut aufgestellt', 'meit' ), __( 'Alle gemachten Tests sehen gut aus. Wiederholen Sie sie ab und zu – Software, Geräte und Angriffe ändern sich.', 'meit' ) ),
				'partial' => array( __( 'Bisher gut – machen Sie die restlichen Tests', 'meit' ), __( 'Was Sie getestet haben, sieht gut aus. Ein vollständiges Bild ergibt sich erst mit den übrigen Tests.', 'meit' ) ),
				'start'   => array( __( 'Ein guter Anfang', 'meit' ), __( 'Als Nächstes lohnt sich der IT-Sicherheits-Check: In zwei Minuten sehen Sie, wo Ihr Betrieb bei Backup, Updates und Anmeldung steht.', 'meit' ) ),
			),
			'progress'   => __( '%1$d von %2$d Tests', 'meit' ),
			'todoFrom'   => __( 'aus dem %s', 'meit' ),
			'todoNone'   => __( 'Keine offenen Schritte aus Ihren Tests.', 'meit' ),
			'start'      => __( 'Test starten', 'meit' ),
			'again'      => __( 'Wiederholen', 'meit' ),
			'old'        => __( 'älter als ein halbes Jahr – lieber wiederholen', 'meit' ),
			'today'      => __( 'heute', 'meit' ),
			'yesterday'  => __( 'gestern', 'meit' ),
			'daysAgo'    => __( 'vor %d Tagen', 'meit' ),
			'on'         => __( 'am %s', 'meit' ),
			'clear'      => __( 'Profil löschen', 'meit' ),
			'clearAsk'   => __( 'Wirklich alles löschen?', 'meit' ),
			'cleared'    => __( 'Gelöscht. Ihr Browser merkt sich keine Ergebnisse mehr, bis Sie es wieder einschalten.', 'meit' ),
			'printTitle' => __( 'IT-Sicherheitsprofil', 'meit' ),
			'printDate'  => sprintf( __( 'Stand: %%s · erstellt mit den Selbsttests auf %s', 'meit' ), preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ),
			/* translators: %s: Domain der Website */
			'mailIntro'  => sprintf( __( 'Hallo, ich habe die Selbsttests auf %s gemacht und möchte die Ergebnisse besprechen:', 'meit' ), preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ),
			'mailTodo'   => __( 'Offene Schritte:', 'meit' ),
			'mailNote'   => __( '(Übernommen aus meinem Sicherheitsprofil – vor dem Absenden änderbar.)', 'meit' ),
			'nis2Todo'   => array(
				'essential' => __( 'NIS2: Registrierung im Unternehmensserviceportal (USP) und Selbstdeklaration einplanen – Fristen im NIS2-Check', 'meit' ),
				'important' => __( 'NIS2: Registrierung im Unternehmensserviceportal (USP) und Selbstdeklaration einplanen – Fristen im NIS2-Check', 'meit' ),
				'supply'    => __( 'Grundlagen dokumentieren, die NIS2-pflichtige Kunden als Nachweis verlangen können', 'meit' ),
			),
			'phishTodo'  => __( 'Warnzeichen von Phishing im Team besprechen – der Phishing-Test eignet sich als Einstieg', 'meit' ),
			'lcBad'      => __( 'Ersetzen oder aktualisieren (keine Sicherheitsupdates mehr): %s', 'meit' ),
			'lcWarn'     => __( 'Umstieg planen (Support endet bald): %s', 'meit' ),
			'bkLabel'    => __( '%1$d von %2$d Regeln erfüllt', 'meit' ),
			'bkTodo'     => array(
				'sync' => __( 'Unabhängige Sicherung zusätzlich zu OneDrive & Co. einrichten', 'meit' ),
				'raid' => __( 'Echte Sicherung zusätzlich zur Spiegelung (RAID) einrichten', 'meit' ),
			),
			'checkLabel' => __( '%d von 100 Punkten', 'meit' ),
			'phishLabel' => __( '%1$d von %2$d richtig erkannt', 'meit' ),
			'lcLabel'    => array( __( '1 Produkt geprüft', 'meit' ), __( '%d Produkte geprüft', 'meit' ) ),
		),
	);
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-profil',
			MEIT_URI . '/assets/js/profil.js',
			array(),
			meit_asset_version( 'assets/js/profil.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'meit-profil', MEIT_URI . '/assets/css/profil.css', array( 'meit-main' ), meit_asset_version( 'assets/css/profil.css' ) );

		register_block_type(
			'meit/sicherheitsprofil',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Ihr Sicherheitsprofil',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Alle Ihre Selbsttests auf einen Blick: wo es passt, wo es hakt und was zuerst drankommt. Das Profil entsteht nur, wenn Sie bei einem Test „Im Profil merken“ wählen – und es liegt nur in Ihrem Browser.',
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
				'render_callback' => 'meit_render_profil',
			)
		);
	}
);

/**
 * Profil-Skript und Stil laden, sobald auf der Seite ein Test steckt, der Ergebnisse meldet.
 */
add_action(
	'wp_footer',
	function () {
		if ( ! meit_profil_url() ) {
			return;
		}
		foreach ( array( 'meit-check', 'meit-phishing', 'meit-nis2', 'meit-mailcheck', 'meit-lifecycle', 'meit-backup', 'meit-cyber' ) as $h ) {
			if ( wp_script_is( $h, 'enqueued' ) ) {
				meit_profil_enqueue();
				return;
			}
		}
	},
	1
);

/**
 * Stil im Kopf laden, wenn die Seite den Profil-Block enthält (kein Aufflackern).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/sicherheitsprofil', $post ) ) {
			wp_enqueue_style( 'meit-profil' );
		}
	},
	30
);

/**
 * Skript, Konfiguration und Stil einbinden (einmal pro Seite).
 */
function meit_profil_enqueue() {
	static $done = false;
	if ( $done || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$done = true;
	wp_enqueue_style( 'meit-profil' );
	wp_enqueue_script( 'meit-profil' );
	wp_add_inline_script( 'meit-profil', 'window.meitProfilCfg=' . wp_json_encode( meit_profil_config() ) . ';', 'before' );
}

/**
 * Block meit/sicherheitsprofil.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_profil( $a ) {
	$a   = wp_parse_args(
		$a,
		array(
			'title' => 'Ihr Sicherheitsprofil',
			'intro' => '',
			'level' => 2,
		)
	);
	$tag = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$sub = 'h3' === $tag ? 'h4' : 'h3';
	$uid = wp_unique_id( 'meitpf-' );

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		meit_profil_enqueue();
	}

	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-pf' ) ) : '';
	if ( '' === $wrapper ) {
		$wrapper = 'class="meit-pf"';
	}

	ob_start();
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-profil data-no-terms role="region" aria-labelledby="<?php echo esc_attr( $uid ); ?>">
		<div class="meit-pf__head">
			<p class="meit-pf__eyebrow"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Nur in Ihrem Browser', 'meit' ); ?></p>
			<<?php echo esc_attr( $tag ); ?> class="meit-pf__title" id="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
			<?php if ( $a['intro'] ) : ?>
				<p class="meit-pf__intro"><?php echo esc_html( $a['intro'] ); ?></p>
			<?php endif; ?>
			<p class="meit-pf__print-date" data-pf-date hidden></p>
		</div>

		<div class="meit-pf__summary" data-pf-summary data-state="none">
			<div class="meit-pf__ring" aria-hidden="true">
				<svg viewBox="0 0 120 120"><circle class="meit-pf__ring-track" cx="60" cy="60" r="52"/><circle class="meit-pf__ring-value" cx="60" cy="60" r="52" pathLength="100" data-pf-ring/></svg>
				<span class="meit-pf__ring-num"><strong data-pf-done>0</strong><small data-pf-of>/ <?php echo (int) count( meit_profil_tools() ); ?></small></span>
			</div>
			<div class="meit-pf__verdict" aria-live="polite">
				<p class="meit-pf__progress" data-pf-progress></p>
				<<?php echo esc_attr( $sub ); ?> class="meit-pf__verdict-title" data-pf-vtitle><?php esc_html_e( 'Noch keine Ergebnisse', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
				<p data-pf-vtext><?php esc_html_e( 'Machen Sie einen der Tests und merken Sie sich das Ergebnis – hier sehen Sie dann alles zusammen.', 'meit' ); ?></p>
			</div>
		</div>

		<ul class="meit-pf__tools" data-pf-tools>
			<?php
			foreach ( meit_profil_tools() as $key => $t ) :
				$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $t['slug'] ) : null;
				$url  = $page ? get_permalink( $page ) : '';
				?>
				<li class="meit-pf__tool" data-pf-tool="<?php echo esc_attr( $key ); ?>" data-level="open">
					<span class="meit-pf__tool-icon" aria-hidden="true"><?php echo meit_icon( $t['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<div class="meit-pf__tool-body">
						<p class="meit-pf__tool-name"><?php echo esc_html( $t['title'] ); ?></p>
						<p class="meit-pf__tool-state"><span class="meit-pf__chip" data-pf-chip><?php esc_html_e( 'Noch nicht gemacht', 'meit' ); ?></span> <span data-pf-label><?php echo esc_html( $t['desc'] ); ?></span></p>
						<p class="meit-pf__tool-title" data-pf-title hidden></p>
					</div>
					<?php if ( $url ) : ?>
						<a class="meit-pf__tool-link" href="<?php echo esc_url( $url ); ?>" data-pf-link><span data-pf-link-text><?php esc_html_e( 'Test starten', 'meit' ); ?></span><span class="screen-reader-text">: <?php echo esc_html( $t['title'] ); ?></span> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="meit-pf__todo" data-pf-todo-box hidden>
			<<?php echo esc_attr( $sub ); ?> class="meit-pf__todo-title"><?php esc_html_e( 'Ihre nächsten Schritte', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
			<ol class="meit-pf__todo-list" data-pf-todo></ol>
		</div>

		<div class="meit-pf__actions" data-pf-actions hidden>
			<a class="btn" href="#" data-pf-talk><span><?php echo str_replace( 'ME-IT', '<span class="meit-pf__nowrap">ME-IT</span>', esc_html__( 'Ergebnis mit ME-IT besprechen', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<button type="button" class="btn meit-btn-line" data-pf-print><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Drucken oder als PDF sichern', 'meit' ); ?></span></button>
			<button type="button" class="meit-pf__clear" data-pf-clear><?php esc_html_e( 'Profil löschen', 'meit' ); ?></button>
		</div>
		<p class="meit-pf__status" data-pf-status role="status"></p>

		<p class="meit-pf__note"><?php esc_html_e( 'Datenschutz: Das Profil liegt nur im Speicher Ihres Browsers (localStorage) und wird nie an uns übertragen. Es entsteht erst, wenn Sie bei einem Test „Im Profil merken“ wählen, und Sie können es hier jederzeit löschen. Andere Geräte und Browser sehen es nicht.', 'meit' ); ?></p>
		<noscript><p class="meit-pf__note"><?php esc_html_e( 'Das Sicherheitsprofil braucht JavaScript. Die Tests selbst erreichen Sie über die Links oben.', 'meit' ); ?></p></noscript>
	</div>
	<?php
	return (string) ob_get_clean();
}
