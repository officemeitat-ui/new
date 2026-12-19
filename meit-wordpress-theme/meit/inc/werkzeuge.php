<?php
/**
 * Werkzeug-Vitrine (Block meit/werkzeuge): alle kostenlosen Selbsttests auf einen Blick,
 * als Kachel-Raster mit kleinen Live-Vorschauen („was macht das Werkzeug?“).
 *
 * Die Vorschauen sind reine Dekoration (aria-hidden) und laufen nur mit Effekten (<html class="fx">)
 * und nur, solange das Raster im Bild ist. Ohne Effekte stehen sie still im Endzustand.
 * Adressen kommen aus den echten Seiten (Slug); fehlt eine Seite, fällt ihre Kachel weg.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Die Werkzeuge in Lese-Reihenfolge. „size“: big (2×2), wide (2×1), full (ganze Zeile) oder leer (1×1).
 * „opt“: erscheint nur, wenn der Block sie ausdrücklich nennt (Attribut „tools“).
 * Texte halten sich an das, was die Werkzeuge wirklich tun (siehe Seite „IT-Sicherheit selbst testen“).
 *
 * @return array
 */
function meit_tools_list() {
	return apply_filters(
		'meit_tools_list',
		array(
			array(
				'key'  => 'check',
				'slug' => 'it-sicherheitscheck',
				'name' => 'IT-Sicherheits-Check',
				'text' => 'Zehn Fragen zu Backup, Updates, Firewall und Zwei-Faktor-Anmeldung. Sie bekommen ein Ergebnis von 0 bis 100 und die drei wichtigsten nächsten Schritte.',
				'meta' => 'rund 2 Minuten',
				'size' => 'big',
			),
			array(
				'key'  => 'mail',
				'slug' => 'e-mail-check',
				'name' => 'E-Mail-Check',
				'text' => 'Kann man Ihre Absenderadresse fälschen? SPF, DKIM und DMARC Ihrer Domain im Test.',
				'meta' => 'in Sekunden',
			),
			array(
				'key'  => 'web',
				'slug' => 'website-check',
				'name' => 'Website-Check',
				'text' => 'Zertifikat, HTTPS, HSTS und Schutz-Header Ihrer Website geprüft.',
				'meta' => 'in Sekunden',
			),
			array(
				'key'  => 'phish',
				'slug' => 'phishing-test',
				'name' => 'Phishing-Test',
				'text' => 'Neun typische Mails und SMS: echt oder Falle? Danach sehen Sie die Warnzeichen direkt in der Nachricht markiert. Gut fürs ganze Team.',
				'meta' => 'rund 3 Minuten',
				'size' => 'wide',
			),
			array(
				'key'  => 'nis2',
				'slug' => 'nis2-check',
				'name' => 'NIS2-Check',
				'text' => 'Fällt Ihr Betrieb unter das NISG 2026? Einstufung, Fristen und Pflichten.',
				'meta' => 'rund 2 Minuten',
			),
			array(
				'key'  => 'backup',
				'slug' => 'backup-check',
				'name' => 'Backup-Check',
				'text' => 'Übersteht Ihre Datensicherung Trojaner, Brand und Defekt? Geprüft nach der 3-2-1-1-0-Regel.',
				'meta' => 'rund 2 Minuten',
			),
			array(
				'key'  => 'm365',
				'slug' => 'microsoft-365-check',
				'name' => 'Microsoft-365-Check',
				'text' => 'Zwölf Fragen zu den Einstellungen, die jeder Betrieb kennen sollte: Zwei-Faktor-Anmeldung, Admin-Konten, Weiterleitungen, Freigaben und Sicherung. Die Auswertung zeigt, was Sie zuerst angehen sollten.',
				'meta' => 'rund 3 Minuten',
				'size' => 'big',
			),
			array(
				'key'  => 'pass',
				'slug' => 'passwort-check',
				'name' => 'Passwort-Check',
				'text' => 'Wie lange bräuchte ein Angreifer? Mit Generator für sichere Passphrasen.',
				'meta' => 'sofort',
			),
			array(
				'key'  => 'eol',
				'slug' => 'support-ende-check',
				'name' => 'Support-Ende-Check',
				'text' => 'Bekommen Windows, Server und Office noch Sicherheitsupdates?',
				'meta' => '1 Minute',
			),
			array(
				'key'  => 'cyber',
				'slug' => 'cyberversicherung',
				'name' => 'Cyberversicherungs-Check',
				'text' => 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie vor dem Antrag klären sollten, auf Wunsch als Checkliste zum Ausdrucken.',
				'meta' => 'rund 3 Minuten',
				'size' => 'big',
			),
			array(
				'key'  => 'netz',
				'slug' => 'netzwerk-check',
				'name' => 'Netzwerk- & WLAN-Check',
				'text' => 'Zwölf Fragen zu Router, Firewall und WLAN: Werkspasswort, Updates, WPA3, Gäste-WLAN und Fernzugriff. Die Auswertung zeigt, was Sie zuerst angehen sollten.',
				'meta' => 'rund 3 Minuten',
				'size' => 'big',
			),
			array(
				'key'    => 'cost',
				'slug'   => 'it-sicherheit-testen',
				'anchor' => 'ausfallrechner',
				'name'   => 'Ausfallkosten-Rechner',
				'text'   => 'Was kostet eine Stunde Stillstand in Ihrem Betrieb? Mitarbeitende, Dauer und Stundensatz einstellen, das Ergebnis rechnet live mit.',
				'meta'   => '1 Minute',
				'size'   => 'wide',
			),
			array(
				'key'  => 'lex',
				'slug' => 'it-lexikon',
				'name' => 'IT-Lexikon',
				'text' => 'Fachbegriffe von 3-2-1-Regel bis Zero-Day, kurz und verständlich erklärt.',
				'meta' => 'zum Nachschlagen',
			),
			array(
				'key'    => 'profil',
				'slug'   => 'it-sicherheit-testen',
				'anchor' => 'sicherheitsprofil',
				'name'   => 'Sicherheitsprofil',
				'text'   => 'Auf Wunsch sammeln Sie alle Ergebnisse an einem Ort, mit Gesamtbild und nächsten Schritten. Gespeichert nur in Ihrem Browser.',
				'meta'   => 'alles auf einen Blick',
			),
			array(
				'key'  => 'notfall',
				'slug' => 'it-notfall',
				'name' => 'IT-Notfall',
				'text' => 'Hackerangriff, verschlüsselte Daten oder ein Klick auf einen Phishing-Link? Sofortmaßnahmen zum Abhaken und direkte Hilfe.',
				'meta' => 'im Ernstfall',
				'size' => 'full',
				'opt'  => true, // Nur, wenn ausdrücklich gewählt (Attribut „tools“).
			),
		)
	);
}

/**
 * Kleine Live-Vorschau je Werkzeug (nur Dekoration, ohne Zahlen- oder Ergebnis-Behauptungen).
 *
 * @param string $key Werkzeug.
 * @return string HTML.
 */
function meit_tools_demo( $key ) {
	$tick = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	switch ( $key ) {
		case 'check':
			return '<div class="td td--check"><svg class="td-gauge" viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle class="td-gauge__track" cx="60" cy="60" r="48"/><circle class="td-gauge__arc" cx="60" cy="60" r="48" pathLength="100"/></svg>'
				. '<span class="td-gauge__label"><b>0–100</b><small>Punkte</small></span>'
				. '<ul class="td-rows"><li style="--r:0">' . $tick . 'Backup</li><li style="--r:1">' . $tick . 'Updates</li><li style="--r:2">' . $tick . 'Firewall</li><li style="--r:3">' . $tick . 'Zwei-Faktor</li></ul></div>';
		case 'mail':
			return '<div class="td td--mail"><span style="--r:0">SPF' . $tick . '</span><span style="--r:1">DKIM' . $tick . '</span><span style="--r:2">DMARC' . $tick . '</span></div>';
		case 'web':
			return '<div class="td td--web"><span class="td-url"><svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="3.5" y="7" width="9" height="6.5" rx="1.5" fill="currentColor"/><path d="M5.5 7V5.5a2.5 2.5 0 0 1 5 0V7" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>https://</span><span class="td-bars"><i style="--r:0"></i><i style="--r:1"></i><i style="--r:2"></i></span></div>';
		case 'phish':
			return '<div class="td td--phish"><div class="td-mail"><span class="td-mail__from"><i class="td-mark" style="--r:0"></i></span><span class="td-mail__line"></span><span class="td-mail__line td-mail__line--s"></span><span class="td-mail__btn"><i class="td-mark" style="--r:1"></i></span></div><span class="td-flag">' . meit_icon( 'hook' ) . '</span></div>';
		case 'nis2':
			return '<div class="td td--nis2"><span class="td-chip" style="--r:0">Branche</span><span class="td-chip" style="--r:1">Größe</span><span class="td-stamp">NISG</span></div>';
		case 'backup':
			return '<div class="td td--backup"><b style="--r:0">3</b><i>-</i><b style="--r:1">2</b><i>-</i><b style="--r:2">1</b><i>-</i><b style="--r:3">1</b><i>-</i><b style="--r:4">0</b></div>';
		case 'pass':
			return '<div class="td td--pass"><span class="td-dots"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><span class="td-meter"><i></i></span></div>';
		case 'eol':
			return '<div class="td td--eol"><span class="td-line"><i class="td-line__end"></i><i class="td-line__dot"></i></span><span class="td-ticks"><i></i><i></i><i></i><i></i><i></i></span></div>';
		case 'cost':
			return '<div class="td td--cost"><span class="td-slider"><i class="td-slider__fill"></i><i class="td-slider__knob"></i></span><span class="td-cols"><i style="--r:0"></i><i style="--r:1"></i><i style="--r:2"></i><i style="--r:3"></i><i style="--r:4"></i><i style="--r:5"></i></span></div>';
		case 'cyber':
			$qs = array( array( 'Zwei-Faktor', 'ok', 'Ja' ), array( 'Backup offline', 'ok', 'Ja' ), array( 'Updates', 'warn', 'Teilweise' ), array( 'EDR', 'bad', 'Nein' ) );
			$o  = '<div class="td td--cyber"><div class="td-sheet"><span class="td-sheet__head">' . meit_icon( 'file-check' ) . 'Fragebogen</span><ul class="td-qs">';
			foreach ( $qs as $i => $q ) {
				$o .= '<li style="--r:' . $i . '"><span>' . $q[0] . '</span><b class="is-' . $q[1] . '">' . $q[2] . '</b></li>';
			}
			return $o . '</ul></div></div>';
		case 'm365':
			// Einstellungen schalten nacheinander auf „sicher“ (Grundbild: alle an).
			$rows = array( 'Zwei-Faktor für alle', 'Sicherheitsstandards', 'Weiterleitung blockiert', 'Eigene Sicherung' );
			$o    = '<div class="td td--m365"><div class="td-sheet"><span class="td-sheet__head">' . meit_icon( 'cloud' ) . 'Microsoft 365</span><ul class="td-tg">';
			foreach ( $rows as $i => $r ) {
				$o .= '<li style="--r:' . $i . '"><span>' . $r . '</span><i class="td-sw"></i></li>';
			}
			return $o . '</ul></div></div>';
		case 'netz':
			// Die Firewall trennt Büro, Gäste und Geräte – die Bereiche bekommen nacheinander ihr Häkchen.
			$zones = array( array( 'laptop', 'Büro' ), array( 'users', 'Gäste' ), array( 'camera', 'Geräte' ) );
			$o     = '<div class="td td--netz"><div class="td-net"><span class="td-net__wan">' . meit_icon( 'globe' ) . 'Internet</span><span class="td-net__fw">' . meit_icon( 'shield' ) . 'Firewall</span><ul class="td-net__zones">';
			foreach ( $zones as $i => $z ) {
				$o .= '<li style="--r:' . $i . '">' . meit_icon( $z[0] ) . '<span>' . $z[1] . '</span><i class="td-net__ok">' . $tick . '</i></li>';
			}
			return $o . '</ul></div></div>';
		case 'lex':
			return '<div class="td td--lex"><span class="td-words"><b>Phishing</b><b>Backup</b><b>Zero-Day</b><b>Firewall</b></span></div>';
		case 'notfall':
			return '<div class="td td--notfall"><span class="td-alarm">' . meit_icon( 'alert' ) . 'Notfall</span><ul class="td-rows"><li style="--r:0">' . $tick . 'Vom Netz trennen</li><li style="--r:1">' . $tick . 'Nichts löschen</li><li style="--r:2">' . $tick . 'Hilfe holen</li></ul></div>';
		case 'profil':
			return '<div class="td td--profil"><span style="--r:0"><i></i></span><span style="--r:1"><i></i></span><span style="--r:2"><i></i></span><span style="--r:3"><i></i></span></div>';
	}
	return '';
}

add_action(
	'init',
	function () {
		// meit-main gibt es nur auf der Website; im Editor kommen die Grundstile über add_editor_style.
		wp_register_style( 'meit-werkzeuge', MEIT_URI . '/assets/css/werkzeuge.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/werkzeuge.css' ) );

		register_block_type(
			'meit/werkzeuge',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-werkzeuge',
				'attributes'      => array(
					'eyebrow' => array(
						'type'    => 'string',
						'default' => 'Kostenlos · ohne Anmeldung',
					),
					'title'   => array(
						'type'    => 'string',
						'default' => 'Wo steht Ihre IT? Finden Sie es selbst heraus.',
					),
					'intro'   => array(
						'type'    => 'string',
						'default' => 'Jedes Werkzeug gibt sofort eine Antwort: vom Sicherheits-Check in zwei Minuten bis zum Phishing-Test fürs ganze Team. Fast alle werten nur in Ihrem Browser aus.',
					),
					'button'  => array(
						'type'    => 'string',
						'default' => 'Alle Werkzeuge ansehen',
					),
					// Auswahl und Reihenfolge, z. B. „backup,cost,check“. Leer = alle (ohne Notfall).
					'tools'   => array(
						'type'    => 'string',
						'default' => '',
					),
					// „“ = Vitrine mit großen und breiten Kacheln, „row“ = schlichte Reihe gleich großer Kacheln.
					'layout'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_werkzeuge',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite die Vitrine enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/werkzeuge', $post ) ) {
			wp_enqueue_style( 'meit-werkzeuge' );
		}
	},
	30
);

/**
 * Block meit/werkzeuge.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_werkzeuge( $a ) {
	$a = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'button'  => '',
			'tools'   => '',
			'layout'  => '',
		)
	);
	$row = 'row' === $a['layout'];

	// Auswahl: genannte Schlüssel in genau dieser Reihenfolge, sonst alle außer den optionalen.
	$all  = meit_tools_list();
	$pick = array_filter( array_map( 'sanitize_key', explode( ',', (string) $a['tools'] ) ) );
	if ( $pick ) {
		$by_key = array();
		foreach ( $all as $t ) {
			$by_key[ $t['key'] ] = $t;
		}
		$list = array();
		foreach ( $pick as $k ) {
			if ( isset( $by_key[ $k ] ) ) {
				$list[] = $by_key[ $k ];
			}
		}
	} else {
		$list = array_values(
			array_filter(
				$all,
				function ( $t ) {
					return empty( $t['opt'] );
				}
			)
		);
	}

	$tiles = array();
	foreach ( $list as $t ) {
		$page = meit_page_by_slug( $t['slug'] );
		if ( ! $page ) {
			continue;
		}
		$t['url'] = get_permalink( $page ) . ( empty( $t['anchor'] ) ? '' : '#' . $t['anchor'] );
		if ( $row ) {
			$t['size'] = '';
		}
		$tiles[] = $t;
	}
	if ( ! $tiles ) {
		return '';
	}
	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-werkzeuge' );
	}

	$overview = meit_page_by_slug( 'it-sicherheit-testen' );
	// Reihe: 1 bis 4 Kacheln stehen nebeneinander (vier nie als 3 + 1), ab fünf zu dritt je Zeile.
	$n        = count( $tiles );
	$class    = 'meit-tools' . ( $row ? ' meit-tools--row meit-tools--n' . ( $n > 4 ? 3 : $n ) : '' );
	$wrapper  = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $class ) ) : 'class="' . esc_attr( $class ) . '"';
	// Auf der Übersichtsseite selbst braucht es keinen Knopf „Alle Werkzeuge“.
	$on_overview = $overview && is_singular() && (int) get_queried_object_id() === (int) $overview->ID;

	ob_start();
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-tools>
		<?php if ( $a['eyebrow'] || $a['title'] || $a['intro'] ) : ?>
			<div class="meit-tools__head">
				<?php if ( $a['eyebrow'] ) : ?>
					<p class="eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( $a['title'] ) : ?>
					<h2 class="meit-tools__title"><?php echo wp_kses( $a['title'], array( 'em' => array(), 'br' => array() ) ); ?></h2>
				<?php endif; ?>
				<?php if ( $a['intro'] ) : ?>
					<p class="meit-tools__intro"><?php echo esc_html( $a['intro'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<ul class="meit-tools__grid" role="list">
			<?php foreach ( $tiles as $i => $t ) : ?>
				<li class="meit-tools__tile meit-tools__tile--<?php echo esc_attr( $t['key'] ); ?><?php echo empty( $t['size'] ) ? '' : ' is-' . esc_attr( $t['size'] ); ?>" style="--d:<?php echo (int) $i; ?>">
					<div class="meit-tools__demo" aria-hidden="true"><?php echo meit_tools_demo( $t['key'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<div class="meit-tools__body">
						<span class="meit-tools__meta"><?php echo esc_html( $t['meta'] ); ?></span>
						<h3 class="meit-tools__name"><a class="meit-tools__link" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['name'] ); ?></a></h3>
						<p class="meit-tools__text"><?php echo esc_html( $t['text'] ); ?></p>
					</div>
					<span class="meit-tools__go" aria-hidden="true"><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $a['button'] && $overview && ! $on_overview ) : ?>
			<p class="meit-tools__more"><a class="btn btn--primary" href="<?php echo esc_url( get_permalink( $overview ) ); ?>"><?php echo esc_html( $a['button'] ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
