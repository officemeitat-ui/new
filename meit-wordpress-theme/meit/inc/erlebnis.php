<?php
/**
 * Erlebnis-Bausteine (2.37): fünf Blöcke, die die Startseite persönlicher und anschaulicher machen.
 *
 * - meit/wegweiser         Satz-Wegweiser „Ich suche IT-Hilfe für … und brauche …“ mit passender Seite.
 * - meit/schutzschichten   Schutzschichten-Ring: fünf Ringe um „Ihre Daten“, je Ring Gefahr, Abhilfe, Links.
 * - meit/rundum            „Alles aus einer Hand“: Leistungen kreisen um das ME-IT-Logo.
 * - meit/wort-der-woche    Ein IT-Wort pro Kalenderwoche, mit Augenzwinkern und einem ernsten Tipp.
 * - meit/kundengeschichte  Ausgangslage → Lösung → Ergebnis mit Zitat. Erscheint nur mit allen Angaben
 *                          und dem Häkchen „Kunde hat zugestimmt“ – nur echte Fälle.
 *
 * Alle Texte sind normaler, lesbarer Inhalt; Grafiken sind Schmuck (aria-hidden). Ohne JavaScript
 * stehen die Inhalte als Listen bzw. im Ausgangszustand da. Stil: assets/css/erlebnis.css,
 * Verhalten: assets/js/erlebnis.js (beides nur auf Seiten mit einem dieser Blöcke).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Namen der Blöcke dieser Datei.
 *
 * @return string[]
 */
function meit_ex_blocks() {
	return array( 'meit/wegweiser', 'meit/schutzschichten', 'meit/rundum', 'meit/wort-der-woche', 'meit/kundengeschichte' );
}

/**
 * Adresse einer Seite (leer, wenn es die Seite nicht gibt).
 *
 * @param string $slug Titelform.
 * @return string
 */
function meit_ex_url( $slug ) {
	if ( 'contact' === $slug || '' === $slug ) {
		$slug = 'contact';
	}
	$page = meit_page_by_slug( $slug );
	return $page ? (string) get_permalink( $page ) : '';
}

/**
 * Zeilen „a | b | c“ in Felder zerlegen.
 *
 * @param string $text  Mehrzeiliger Text.
 * @param int    $count Mindestanzahl Felder (fehlende werden leer).
 * @return array[]
 */
function meit_ex_lines( $text, $count ) {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$rows[] = array_pad( array_map( 'trim', explode( '|', $line ) ), $count, '' );
	}
	return $rows;
}

/**
 * Erlaubtes HTML in kurzen Texten.
 *
 * @param string $s Text.
 * @return string
 */
function meit_ex_kses( $s ) {
	return wp_kses(
		(string) $s,
		array(
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'a'      => array( 'href' => true ),
		)
	);
}

/* ======================================================================
 * Standard-Inhalte (aus bestehenden Seitentexten, nichts erfunden)
 * ==================================================================== */

/**
 * Schutzschichten: Titel | Gefahr | Abhilfe | Leistungsseite | Selbsttest (außen → innen).
 * Gefahr und Abhilfe stammen aus dem IT-Sicherheits-Check (inc/check.php). Wo der Hinweis dort
 * den Schutz beschreibt statt der Gefahr, steht hier ein eigener Satz – sonst stünde unter
 * „Die Gefahr:“ eine Schutzwirkung.
 *
 * @return string
 */
function meit_ex_default_layers() {
	$q    = array();
	$data = function_exists( 'meit_check_questions' ) ? meit_check_questions() : array();
	foreach ( $data as $item ) {
		$q[ $item['id'] ] = $item;
	}
	$pick = function ( $id, $key ) use ( $q ) {
		return isset( $q[ $id ][ $key ] ) ? str_replace( '|', '/', $q[ $id ][ $key ] ) : '';
	};
	$risk_firewall = 'Ohne Firmen-Firewall kommt Schadsoftware ungefiltert herein, und ein befallenes Gerät erreicht alle anderen im Netz.';
	$risk_edr      = 'Für neue Angriffe gibt es noch keine Virensignatur. Ein Virenscanner allein erkennt sie deshalb oft nicht.';
	return implode(
		"\n",
		array(
			'Menschen | ' . $pick( 'awareness', 'hint' ) . ' | ' . $pick( 'awareness', 'rec' ) . ' | firewall-it-security | phishing-test',
			'Netzwerk & Firewall | ' . $risk_firewall . ' | ' . $pick( 'firewall', 'rec' ) . ' | firewall-it-security | netzwerk-check',
			'Konten & Anmeldung | ' . $pick( 'mfa', 'hint' ) . ' | ' . $pick( 'mfa', 'rec' ) . ' | windows-server-office-365 | microsoft-365-check',
			'Geräte & Server | ' . $risk_edr . ' | ' . $pick( 'edr', 'rec' ) . ' | edr-mdr-soc | it-sicherheitscheck',
			'Datensicherung | ' . $pick( 'backup', 'hint' ) . ' | ' . $pick( 'backup', 'rec' ) . ' | cloud-backup-disaster-recovery | backup-check',
		)
	);
}

/**
 * Rundum-Kreis: Beschriftung | Seite | Symbol.
 *
 * @return string
 */
function meit_ex_default_orbit() {
	return implode(
		"\n",
		array(
			'Cyber Security | edr-mdr-soc | radar',
			'Firewall | firewall-it-security | shield',
			'Backup | cloud-backup-disaster-recovery | backup',
			'Microsoft 365 | windows-server-office-365 | cloud',
			'Netzwerk & WLAN | netzwerk-wlan-loesungen | network',
			'Telefonie | voip-video-kommunikation | phone',
			'Hardware | hardware-verkauf | laptop',
			'Drucker & Plotter | drucker-plotter-service-hallein-salzburg | printer',
		)
	);
}

/**
 * Wort der Woche: Wort | Silben | Artikel | Augenzwinkern | Im Ernst | Seite | Linktext.
 * Die ernsten Sätze stammen aus den Seiten- und Check-Texten der Website.
 *
 * @return string
 */
function meit_ex_default_words() {
	return implode(
		"\n",
		array(
			'Drucker | Dru·cker | der | Gerät, das genau dann streikt, wenn’s pressiert. | Drucker und Plotter: Beratung, Verkauf und Einrichtung, dazu die Reparatur von HP-DesignJet-Plottern. | drucker-plotter-service-hallein-salzburg | Drucker- & Plotter-Service',
			'Passwort | Pass·wort | das | Geheimes Wort, das auf einem Zettel am Bildschirm klebt. | Wie lange bräuchte ein Angreifer für Ihr Passwort? Der Passwort-Check zeigt es, samt Generator für sichere Passphrasen. | passwort-check | Zum Passwort-Check',
			'Backup | Back·up | das | Wird erst vermisst, wenn es fehlt. | Viele Sicherungen scheitern erst im Ernstfall: an fehlenden Dateien oder an der Zeit, die das Zurückspielen dauert. | backup-check | Zum Backup-Check',
			'Update | Up·date | das | Die Meldung, die seit drei Wochen auf „Später“ wartet. | Zwischen dem Auffinden einer Lücke und ihrer Ausnutzung können laut KPMG heute wenige Stunden liegen. | support-ende-check | Zum Support-Ende-Check',
			'WLAN | W·LAN | das | Funktioniert überall. Nur nicht im Besprechungszimmer. | Wie sicher sind Router, Firewall und WLAN? Zwölf Fragen zu Werkspasswort, Updates, WPA3, Gäste-WLAN und Fernzugriff. | netzwerk-check | Zum Netzwerk-Check',
			'Phishing | Phi·shing | das | Mail vom „Chef“, der ganz dringend Gutscheinkarten braucht. | Gefälschte Rechnungen und angebliche „Chef-Mails“ gehören zu den häufigsten Betrugsmaschen gegen Betriebe. | phishing-test | Zum Phishing-Test',
			'Cloud | Cloud | die | Der Computer von jemand anderem. | Ist Ihr Microsoft 365 richtig eingestellt? Zwölf Fragen zu Zwei-Faktor-Anmeldung, Admin-Konten, Weiterleitungen, Freigaben und Sicherung. | microsoft-365-check | Zum Microsoft-365-Check',
			'Neustart | Neu·start | der | Das Erste, was jeder IT-Profi fragt. Und meistens hilft er. | Klemmt es öfter? Vieles lösen wir sofort per Fernwartung, die Sie selbst freigeben. | contact | Kontakt aufnehmen',
			'Zwei-Faktor-Anmeldung | Zwei-Fak·tor-An·mel·dung | die | Der zweite Schlüssel, den Diebe nicht haben. | Gestohlene Passwörter sind einer der häufigsten Einstiege. Laut einer Studie senkt MFA das Risiko einer Kontoübernahme um über 99 Prozent. | microsoft-365-check | Zum Microsoft-365-Check',
		)
	);
}

/* ======================================================================
 * Registrierung
 * ==================================================================== */

add_action(
	'init',
	function () {
		wp_register_style( 'meit-erlebnis', MEIT_URI . '/assets/css/erlebnis.css', array( 'meit-main' ), meit_asset_version( 'assets/css/erlebnis.css' ) );
		wp_register_script(
			'meit-erlebnis',
			MEIT_URI . '/assets/js/erlebnis.js',
			array(),
			meit_asset_version( 'assets/js/erlebnis.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$str  = function ( $default = '' ) {
			return array(
				'type'    => 'string',
				'default' => $default,
			);
		};
		$base = array(
			'editor_script' => 'meit-editor',
			'supports'      => array(
				'html'  => false,
				'align' => array( 'wide' ),
			),
		);

		register_block_type(
			'meit/wegweiser',
			$base + array(
				'attributes'      => array(
					'eyebrow' => $str( '' ),
					'title'   => $str( 'Wobei dürfen wir helfen?' ),
					'align'   => $str( 'wide' ),
				),
				'render_callback' => 'meit_render_wegweiser',
			)
		);
		register_block_type(
			'meit/schutzschichten',
			$base + array(
				'attributes'      => array(
					'eyebrow' => $str( '' ),
					'title'   => $str( 'Fünf Schichten zwischen Angreifern und Ihren Daten' ),
					'intro'   => $str( 'Kein einzelnes Produkt schützt alles. Sicher wird es erst, wenn mehrere Schichten zusammenspielen: Fällt eine aus, hält die nächste. Tippen Sie auf eine Schicht.' ),
					'layers'  => $str( '' ),
					'align'   => $str( 'wide' ),
				),
				'render_callback' => 'meit_render_schutzschichten',
			)
		);
		register_block_type(
			'meit/rundum',
			$base + array(
				'attributes'      => array(
					'eyebrow' => $str( '' ),
					'title'   => $str( 'Was ME-IT für Sie übernimmt' ),
					'intro'   => $str( 'Von Microsoft 365 und IT-Sicherheit über Backup, Server und Netzwerk bis zur Telefonanlage und der passenden Hardware.' ),
					'center'  => $str( 'Ein Ansprechpartner' ),
					'items'   => $str( '' ),
					'btnText' => $str( 'Alle Dienstleistungen' ),
					'btnUrl'  => $str( '' ),
					'align'   => $str( 'wide' ),
				),
				'render_callback' => 'meit_render_rundum',
			)
		);
		register_block_type(
			'meit/wort-der-woche',
			$base + array(
				'attributes'      => array(
					'eyebrow' => $str( 'IT-Wort der Woche' ),
					'words'   => $str( '' ),
					'align'   => $str( 'wide' ),
				),
				'render_callback' => 'meit_render_wortwoche',
			)
		);
		register_block_type(
			'meit/kundengeschichte',
			$base + array(
				'attributes'      => array(
					'eyebrow'   => $str( 'Aus der Praxis' ),
					'title'     => $str( '' ),
					'kunde'     => $str( '' ),
					'branche'   => $str( '' ),
					'vorher'    => $str( '' ),
					'loesung'   => $str( '' ),
					'ergebnis'  => $str( '' ),
					'zitat'     => $str( '' ),
					'zitatName' => $str( '' ),
					'logoUrl'   => $str( '' ),
					'linkText'  => $str( '' ),
					'linkUrl'   => $str( '' ),
					'freigabe'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'align'     => $str( 'wide' ),
				),
				'render_callback' => 'meit_render_kundengeschichte',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite einen der Blöcke enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		foreach ( meit_ex_blocks() as $name ) {
			if ( has_block( $name, $post ) ) {
				wp_enqueue_style( 'meit-erlebnis' );
				return;
			}
		}
	},
	30
);

/**
 * Stil und Verhalten für einen gerenderten Block anfordern.
 */
function meit_ex_enqueue() {
	wp_enqueue_style( 'meit-erlebnis' );
	wp_enqueue_script( 'meit-erlebnis' );
}

/**
 * Klassen für die Ausrichtung.
 *
 * @param array  $a    Attribute.
 * @param string $base Grundklasse.
 * @return string
 */
function meit_ex_class( $a, $base ) {
	$class = $base;
	if ( ! empty( $a['align'] ) && in_array( $a['align'], array( 'wide', 'full' ), true ) ) {
		$class .= ' align' . $a['align'];
	}
	if ( ! empty( $a['className'] ) ) {
		$class .= ' ' . $a['className'];
	}
	return $class;
}

/**
 * Kopf eines Blocks (Dachzeile, Überschrift, Einleitung).
 *
 * @param string $prefix  Klassen-Präfix.
 * @param string $eyebrow Dachzeile.
 * @param string $title   Überschrift.
 * @param string $intro   Einleitung.
 * @param string $id      ID der Überschrift.
 * @return string
 */
function meit_ex_head( $prefix, $eyebrow, $title, $intro = '', $id = '' ) {
	$out = '';
	if ( '' !== trim( (string) $eyebrow ) ) {
		$out .= '<p class="eyebrow ' . esc_attr( $prefix ) . '__eyebrow">' . esc_html( $eyebrow ) . '</p>';
	}
	if ( '' !== trim( (string) $title ) ) {
		$out .= '<h2 class="' . esc_attr( $prefix ) . '__title"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . meit_ex_kses( $title ) . '</h2>';
	}
	if ( '' !== trim( (string) $intro ) ) {
		$out .= '<p class="' . esc_attr( $prefix ) . '__intro">' . meit_ex_kses( $intro ) . '</p>';
	}
	return $out;
}

/* ======================================================================
 * 1. Satz-Wegweiser
 * ==================================================================== */

/**
 * Auswahl und Ziele des Wegweisers.
 *
 * @return array
 */
function meit_wegweiser_data() {
	$data = array(
		'who'   => array(
			'betrieb'    => 'meinen Betrieb',
			'ordination' => 'meine Ordination',
			'gruender'   => 'meine Neugründung',
			'privat'     => 'zuhause',
		),
		'need'  => array(
			'betreuung'  => 'laufende Betreuung',
			'hilfe'      => 'schnelle Hilfe',
			'sicherheit' => 'mehr Sicherheit',
			'geraete'    => 'neue Geräte',
		),
		// Ziel je Kombination: Hauptseite (tel = Anruf), zweiter Link.
		'map'   => array(
			'betrieb'    => array(
				'betreuung'  => array( 'services', 'it-sicherheitscheck' ),
				'hilfe'      => array( 'tel', 'it-notfall' ),
				'sicherheit' => array( 'edr-mdr-soc', 'it-sicherheitscheck' ),
				'geraete'    => array( 'hardware-verkauf', 'support-ende-check' ),
			),
			'ordination' => array(
				'betreuung'  => array( 'it-fuer-ordinationen', 'services' ),
				'hilfe'      => array( 'tel', 'it-notfall' ),
				'sicherheit' => array( 'it-fuer-ordinationen', 'it-sicherheitscheck' ),
				'geraete'    => array( 'hardware-verkauf', 'it-fuer-ordinationen' ),
			),
			'gruender'   => array(
				'betreuung'  => array( 'neugruender', 'services' ),
				'hilfe'      => array( 'tel', 'neugruender' ),
				'sicherheit' => array( 'neugruender', 'it-sicherheitscheck' ),
				'geraete'    => array( 'hardware-verkauf', 'neugruender' ),
			),
			'privat'     => array(
				'betreuung'  => array( 'privatkunden', 'pc-laptop-service' ),
				'hilfe'      => array( 'tel', 'pc-laptop-service' ),
				'sicherheit' => array( 'backup-datensicherheit', 'passwort-check' ),
				'geraete'    => array( 'pc-laptop-service', 'privatkunden' ),
			),
		),
		'quick' => 'Rufen Sie direkt an: Vieles lösen wir sofort per Fernwartung, die Sie selbst freigeben. Muss es vor Ort sein, sind die Wege im Tennengau kurz.',
	);
	return apply_filters( 'meit_wegweiser_data', $data );
}

/**
 * Ziel-Karte als Daten (Titel, Text, Symbol, Link, zweiter Link).
 *
 * @param string $main   Hauptziel.
 * @param string $second Zweites Ziel.
 * @param array  $data   Wegweiser-Daten.
 * @return array|null
 */
function meit_wegweiser_target( $main, $second, $data ) {
	$cat = meit_service_catalog();
	if ( 'tel' === $main ) {
		$t = array(
			'title' => sprintf( /* translators: %s: Telefonnummer */ __( 'Anrufen: %s', 'meit' ), meit_opt( 'phone' ) ),
			'text'  => $data['quick'],
			'icon'  => 'phone',
			'url'   => meit_phone_href(),
			'btn'   => __( 'Jetzt anrufen', 'meit' ),
		);
	} else {
		$url = meit_ex_url( $main );
		if ( ! $url || ! isset( $cat[ $main ] ) ) {
			return null;
		}
		$t = array(
			'title' => $cat[ $main ][0],
			'text'  => $cat[ $main ][2],
			'icon'  => $cat[ $main ][1],
			'url'   => $url,
			'btn'   => sprintf( /* translators: %s: Seitentitel */ __( 'Zu „%s“', 'meit' ), $cat[ $main ][0] ),
		);
	}
	$t['url2'] = '';
	$t['btn2'] = '';
	if ( $second && isset( $cat[ $second ] ) ) {
		$u2 = meit_ex_url( $second );
		if ( $u2 ) {
			$t['url2'] = $u2;
			$t['btn2'] = $cat[ $second ][0];
		}
	}
	return $t;
}

/**
 * Karte eines Ziels.
 *
 * @param array $t Ziel.
 * @return string
 */
function meit_wegweiser_card( $t ) {
	$out  = '<span class="meit-weg__icon" aria-hidden="true">' . meit_icon( $t['icon'] ) . '</span>';
	$out .= '<div class="meit-weg__body"><p class="meit-weg__rtitle">' . esc_html( $t['title'] ) . '</p>';
	$out .= '<p class="meit-weg__rtext">' . esc_html( $t['text'] ) . '</p>';
	$out .= '<p class="meit-weg__acts"><a class="btn" href="' . esc_url( $t['url'] ) . '"><span>' . esc_html( $t['btn'] ) . '</span></a>';
	if ( $t['url2'] ) {
		$out .= ' <a class="meit-weg__more" href="' . esc_url( $t['url2'] ) . '">' . esc_html__( 'Auch interessant:', 'meit' ) . ' ' . esc_html( $t['btn2'] ) . ' ' . meit_icon( 'arrow-right' ) . '</a>';
	}
	return $out . '</p></div>';
}

/**
 * Block meit/wegweiser.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_wegweiser( $a ) {
	$a    = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
		)
	);
	$data = meit_wegweiser_data();
	$all  = array();
	$list = array();
	foreach ( $data['map'] as $who => $needs ) {
		foreach ( $needs as $need => $pair ) {
			$t = meit_wegweiser_target( $pair[0], $pair[1], $data );
			if ( $t ) {
				$all[ $who . ':' . $need ] = $t;
				$list[ $t['url'] ]         = $t['title'];
			}
		}
	}
	if ( ! $all ) {
		return '';
	}
	meit_ex_enqueue();
	$uid   = wp_unique_id( 'meitweg-' );
	$first = array_keys( $data['who'] )[0];
	$def   = array_keys( $data['need'] )[0];
	$start = isset( $all[ $first . ':' . $def ] ) ? $all[ $first . ':' . $def ] : reset( $all );

	$select = function ( $name, $opts, $label ) use ( $uid ) {
		$h = '<span class="meit-weg__pick"><label class="screen-reader-text" for="' . esc_attr( $uid . '-' . $name ) . '">' . esc_html( $label ) . '</label>';
		$h .= '<select id="' . esc_attr( $uid . '-' . $name ) . '" data-weg="' . esc_attr( $name ) . '">';
		foreach ( $opts as $k => $v ) {
			$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
		}
		return $h . '</select>' . meit_icon( 'chevron-down' ) . '</span>';
	};

	// Karten-Daten für das Script (ohne HTML).
	$json = array();
	foreach ( $all as $k => $t ) {
		$json[ $k ] = array( $t['title'], $t['text'], $t['icon'], $t['url'], $t['btn'], $t['url2'], $t['btn2'] );
	}
	$icons = array();
	foreach ( $all as $t ) {
		$icons[ $t['icon'] ] = meit_icon( $t['icon'] );
	}
	$icons['arrow-right'] = meit_icon( 'arrow-right' );

	ob_start();
	?>
	<div class="<?php echo esc_attr( meit_ex_class( $a, 'meit-weg' ) ); ?>" data-meit-weg data-targets="<?php echo esc_attr( wp_json_encode( $json ) ); ?>" data-icons="<?php echo esc_attr( wp_json_encode( $icons ) ); ?>">
		<div class="meit-weg__head">
			<?php echo meit_ex_head( 'meit-weg', $a['eyebrow'], $a['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<p class="meit-weg__sentence">
			<?php esc_html_e( 'Ich suche IT-Hilfe für', 'meit' ); ?>
			<?php echo $select( 'who', $data['who'], __( 'Für wen?', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php esc_html_e( 'und brauche', 'meit' ); ?>
			<?php echo $select( 'need', $data['need'], __( 'Was brauchen Sie?', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="meit-weg__dot">.</span>
		</p>
		<div class="meit-weg__result" aria-live="polite">
			<div class="meit-weg__card"><?php echo meit_wegweiser_card( $start ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</div>
		<ul class="meit-weg__list">
			<?php foreach ( $list as $url => $title ) : ?>
				<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ======================================================================
 * 2. Schutzschichten-Ring
 * ==================================================================== */

/**
 * Block meit/schutzschichten.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_schutzschichten( $a ) {
	$a      = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'layers'  => '',
		)
	);
	$text   = '' !== trim( (string) $a['layers'] ) ? $a['layers'] : meit_ex_default_layers();
	$layers = array_slice( meit_ex_lines( $text, 5 ), 0, 6 );
	if ( ! $layers ) {
		return '';
	}
	meit_ex_enqueue();
	$cat  = meit_service_catalog();
	$uid  = wp_unique_id( 'meitsch-' );
	$n    = count( $layers );
	$rmax = 184;
	$rmin = 64;
	$step = $n > 1 ? ( $rmax - $rmin ) / ( $n - 1 ) : 0;
	$sw   = min( 26, max( 14, $step - 5 ) );

	ob_start();
	?>
	<div class="<?php echo esc_attr( meit_ex_class( $a, 'meit-sch' ) ); ?>" data-meit-sch>
		<div class="meit-sch__head">
			<?php echo meit_ex_head( 'meit-sch', $a['eyebrow'], $a['title'], $a['intro'], $uid . '-t' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<div class="meit-sch__grid">
			<div class="meit-sch__visual">
				<svg class="meit-sch__svg" viewBox="0 0 400 400" aria-hidden="true" focusable="false">
					<defs>
						<?php
						foreach ( $layers as $i => $l ) :
							$r = $rmax - $i * $step;
							?>
							<path id="<?php echo esc_attr( $uid . '-p' . $i ); ?>" d="<?php echo esc_attr( sprintf( 'M %1$.1f 200 A %2$.1f %2$.1f 0 0 1 %3$.1f 200', 200 - $r, $r, 200 + $r ) ); ?>" />
						<?php endforeach; ?>
					</defs>
					<?php
					foreach ( $layers as $i => $l ) :
						$r = $rmax - $i * $step;
						?>
						<g class="meit-sch__ring<?php echo 0 === $i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $i; ?>" style="--d:<?php echo (int) $i; ?>">
							<circle class="meit-sch__track" cx="200" cy="200" r="<?php echo esc_attr( number_format( $r, 1, '.', '' ) ); ?>" stroke-width="<?php echo esc_attr( $sw ); ?>" pathLength="100" />
							<text class="meit-sch__label" dy="0.35em"><textPath href="#<?php echo esc_attr( $uid . '-p' . $i ); ?>" startOffset="50%" text-anchor="middle"><?php echo esc_html( $l[0] ); ?></textPath></text>
						</g>
					<?php endforeach; ?>
					<circle class="meit-sch__core" cx="200" cy="200" r="<?php echo esc_attr( max( 30, $rmin - $sw / 2 - 8 ) ); ?>" />
					<text class="meit-sch__core-text" x="200" y="196" text-anchor="middle"><?php esc_html_e( 'Ihre', 'meit' ); ?></text>
					<text class="meit-sch__core-text" x="200" y="214" text-anchor="middle"><?php esc_html_e( 'Daten', 'meit' ); ?></text>
				</svg>
			</div>
			<div class="meit-sch__side">
				<ol class="meit-sch__tabs" aria-label="<?php esc_attr_e( 'Schutzschichten, von außen nach innen', 'meit' ); ?>">
					<?php foreach ( $layers as $i => $l ) : ?>
						<li><button type="button" class="meit-sch__tab" data-i="<?php echo (int) $i; ?>" aria-controls="<?php echo esc_attr( $uid . '-l' . $i ); ?>" aria-expanded="<?php echo 0 === $i ? 'true' : 'false'; ?>"><span class="meit-sch__num" aria-hidden="true"><?php echo (int) ( $i + 1 ); ?></span><?php echo esc_html( $l[0] ); ?></button></li>
					<?php endforeach; ?>
				</ol>
				<?php
				foreach ( $layers as $i => $l ) :
					$page = '' !== $l[3] ? meit_ex_url( $l[3] ) : '';
					$test = '' !== $l[4] ? meit_ex_url( $l[4] ) : '';
					?>
					<section class="meit-sch__panel<?php echo 0 === $i ? ' is-active' : ''; ?>" id="<?php echo esc_attr( $uid . '-l' . $i ); ?>" data-i="<?php echo (int) $i; ?>" aria-labelledby="<?php echo esc_attr( $uid . '-h' . $i ); ?>">
						<h3 class="meit-sch__ptitle" id="<?php echo esc_attr( $uid . '-h' . $i ); ?>"><span class="meit-sch__num" aria-hidden="true"><?php echo (int) ( $i + 1 ); ?></span><?php echo esc_html( $l[0] ); ?></h3>
						<?php if ( '' !== $l[1] ) : ?>
							<p class="meit-sch__risk"><strong><?php esc_html_e( 'Die Gefahr:', 'meit' ); ?></strong> <?php echo meit_ex_kses( $l[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
						<?php if ( '' !== $l[2] ) : ?>
							<p class="meit-sch__fix"><strong><?php esc_html_e( 'Was hilft:', 'meit' ); ?></strong> <?php echo meit_ex_kses( $l[2] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
						<?php if ( $page || $test ) : ?>
							<p class="meit-sch__links">
								<?php if ( $page && isset( $cat[ $l[3] ] ) ) : ?>
									<a class="meit-sch__link" href="<?php echo esc_url( $page ); ?>"><?php echo meit_icon( $cat[ $l[3] ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $cat[ $l[3] ][0] ); ?></a>
								<?php endif; ?>
								<?php if ( $test && isset( $cat[ $l[4] ] ) ) : ?>
									<a class="meit-sch__link meit-sch__link--test" href="<?php echo esc_url( $test ); ?>"><?php echo meit_icon( $cat[ $l[4] ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( sprintf( /* translators: %s: Name des Selbsttests */ __( 'Selbst testen: %s', 'meit' ), $cat[ $l[4] ][0] ) ); ?></a>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ======================================================================
 * 3. Rundum-Kreis
 * ==================================================================== */

/**
 * Zahl mit Punkt statt Komma, unabhängig von der Spracheinstellung.
 *
 * @param float $z Zahl.
 * @return string
 */
function meit_rundum_zahl( $z ) {
	return number_format( $z, 2, '.', '' );
}

/**
 * Umriss eines Feldes der Wählscheibe (Mitte 200/200, Radius 122 bis 196).
 *
 * @param int $i Nummer des Feldes, 0 = oben.
 * @param int $n Anzahl der Felder.
 * @return string Pfad für SVG.
 */
function meit_rundum_feld( $i, $n ) {
	$halb  = M_PI / $n;
	$mitte = 2 * M_PI * $i / $n;
	$p     = array();
	// Fuge außen und innen gleich breit (6 Einheiten).
	foreach ( array( array( 196, -1 ), array( 196, 1 ), array( 122, 1 ), array( 122, -1 ) ) as $e ) {
		$w   = $mitte + $e[1] * ( $halb - asin( 3 / $e[0] ) );
		$p[] = meit_rundum_zahl( 200 + $e[0] * sin( $w ) ) . ' ' . meit_rundum_zahl( 200 - $e[0] * cos( $w ) );
	}
	$gross = $n < 2 ? 1 : 0;
	return "M{$p[0]}A196 196 0 {$gross} 1 {$p[1]}L{$p[2]}A122 122 0 {$gross} 0 {$p[3]}Z";
}

/**
 * Block meit/rundum.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_rundum( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'center'  => '',
			'items'   => '',
			'btnText' => '',
			'btnUrl'  => '',
		)
	);
	$text  = '' !== trim( (string) $a['items'] ) ? $a['items'] : meit_ex_default_orbit();
	$items = array();
	foreach ( array_slice( meit_ex_lines( $text, 3 ), 0, 10 ) as $row ) {
		$url = '' === $row[1] ? '' : ( preg_match( '#^(https?:)?/#', $row[1] ) ? $row[1] : meit_ex_url( $row[1] ) );
		if ( '' === $row[0] ) {
			continue;
		}
		$items[] = array(
			'label' => $row[0],
			'url'   => $url,
			'icon'  => '' !== $row[2] ? sanitize_key( $row[2] ) : 'check',
		);
	}
	if ( ! $items ) {
		return '';
	}
	meit_ex_enqueue();
	$btn_url = '' !== trim( (string) $a['btnUrl'] ) ? $a['btnUrl'] : meit_ex_url( 'services' );
	$n       = count( $items );

	ob_start();
	?>
	<div class="<?php echo esc_attr( meit_ex_class( $a, 'meit-rund' ) ); ?>" data-meit-rund>
		<div class="meit-rund__text">
			<?php echo meit_ex_head( 'meit-rund', $a['eyebrow'], $a['title'], $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( '' !== trim( (string) $a['btnText'] ) && $btn_url ) : ?>
				<p class="meit-rund__btn"><a class="btn" href="<?php echo esc_url( $btn_url ); ?>"><span><?php echo esc_html( $a['btnText'] ); ?></span> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
			<?php endif; ?>
		</div>
		<div class="meit-rund__stage" style="--n:<?php echo (int) $n; ?>">
			<?php // Scheibe und Symbole sind Schmuck; bedient wird über die Liste darunter. ?>
			<div class="meit-rund__dial" aria-hidden="true">
				<svg class="meit-rund__scheibe" viewBox="0 0 400 400" focusable="false">
					<?php foreach ( $items as $i => $it ) : ?>
						<path class="meit-rund__feld" data-rund="<?php echo (int) $i; ?>" d="<?php echo esc_attr( meit_rundum_feld( $i, $n ) ); ?>" />
						<path class="meit-rund__an" d="<?php echo esc_attr( meit_rundum_feld( $i, $n ) ); ?>" />
					<?php endforeach; ?>
					<circle class="meit-rund__nabe" cx="200" cy="200" r="114" />
					<path class="meit-rund__zeiger" d="M200 83l-8 13h16z" />
				</svg>
				<?php foreach ( $items as $i => $it ) : ?>
					<?php $w = 2 * M_PI * $i / $n; ?>
					<span class="meit-rund__symbol" style="--x:<?php echo esc_attr( meit_rundum_zahl( 50 + 39.8 * sin( $w ) ) ); ?>%;--y:<?php echo esc_attr( meit_rundum_zahl( 50 - 39.8 * cos( $w ) ) ); ?>%"><?php echo meit_icon( $it['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endforeach; ?>
			</div>
			<div class="meit-rund__center">
				<?php // Das ganze Original-Logo mit Schriftzug, für die dunkle Ansicht als Negativ. ?>
				<img class="meit-rund__logo meit-rund__logo--hell" src="<?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-400.png' ); ?>" srcset="<?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-400.png' ); ?> 1x, <?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-800.png' ); ?> 2x" width="400" height="293" alt="" loading="lazy" decoding="async">
				<img class="meit-rund__logo meit-rund__logo--dunkel" src="<?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-dunkel-400.png' ); ?>" srcset="<?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-dunkel-400.png' ); ?> 1x, <?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-dunkel-800.png' ); ?> 2x" width="400" height="293" alt="" loading="lazy" decoding="async">
				<?php if ( '' !== trim( (string) $a['center'] ) ) : ?>
					<p class="meit-rund__satz"><?php echo esc_html( $a['center'] ); ?><?php if ( 'Ein Ansprechpartner' === trim( (string) $a['center'] ) ) : ?><span class="meit-rund__fuer" aria-hidden="true" hidden>für <span class="meit-rund__wort"></span></span><?php endif; ?></p>
				<?php endif; ?>
			</div>
			<ul class="meit-rund__ring">
				<?php foreach ( $items as $i => $it ) : ?>
					<li class="meit-rund__item" style="--i:<?php echo (int) $i; ?>">
						<?php if ( $it['url'] ) : ?>
							<a class="meit-rund__bubble" href="<?php echo esc_url( $it['url'] ); ?>">
						<?php else : ?>
							<span class="meit-rund__bubble">
						<?php endif; ?>
							<span class="meit-rund__icon" aria-hidden="true"><?php echo meit_icon( $it['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="meit-rund__label"><?php echo esc_html( $it['label'] ); ?></span>
						<?php echo $it['url'] ? '</a>' : '</span>'; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ======================================================================
 * 4. Wort der Woche
 * ==================================================================== */

/**
 * Einträge des Worts der Woche.
 *
 * @param string $text Zeilen.
 * @return array[]
 */
function meit_wortwoche_entries( $text ) {
	$out = array();
	foreach ( meit_ex_lines( '' !== trim( (string) $text ) ? $text : meit_ex_default_words(), 7 ) as $r ) {
		if ( '' === $r[0] || '' === $r[3] ) {
			continue;
		}
		$url   = '' === $r[5] ? '' : ( preg_match( '#^(https?:)?/#', $r[5] ) ? $r[5] : meit_ex_url( $r[5] ) );
		$out[] = array(
			'w'  => $r[0],
			's'  => '' !== $r[1] ? $r[1] : $r[0],
			'g'  => $r[2],
			'd'  => $r[3],
			'e'  => $r[4],
			'u'  => $url,
			'l'  => '' !== $r[6] ? $r[6] : __( 'Mehr dazu', 'meit' ),
		);
	}
	return $out;
}

/**
 * Block meit/wort-der-woche.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_wortwoche( $a ) {
	$a       = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'words'   => '',
		)
	);
	$entries = meit_wortwoche_entries( $a['words'] );
	if ( ! $entries ) {
		return '';
	}
	meit_ex_enqueue();
	// Kalenderwoche nach ISO 8601 (Montag bis Sonntag), fortlaufend gezählt – das Script rechnet gleich.
	$now  = current_datetime();
	$week = (int) floor( ( (int) $now->format( 'U' ) + (int) $now->getOffset() - 4 * DAY_IN_SECONDS ) / WEEK_IN_SECONDS );
	$idx  = ( ( $week % count( $entries ) ) + count( $entries ) ) % count( $entries );
	$e    = $entries[ $idx ];
	$uid  = wp_unique_id( 'meitwort-' );

	ob_start();
	?>
	<figure class="<?php echo esc_attr( meit_ex_class( $a, 'meit-wort' ) ); ?>" data-meit-wort data-week="<?php echo (int) $week; ?>" data-words="<?php echo esc_attr( wp_json_encode( $entries ) ); ?>" aria-labelledby="<?php echo esc_attr( $uid ); ?>">
		<div class="meit-wort__top">
			<?php if ( '' !== trim( (string) $a['eyebrow'] ) ) : ?>
				<p class="eyebrow meit-wort__eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?> <span class="meit-wort__kw" data-wort-kw><?php echo esc_html( sprintf( /* translators: %d: Kalenderwoche */ __( '· KW %d', 'meit' ), (int) $now->format( 'W' ) ) ); ?></span></p>
			<?php endif; ?>
			<button type="button" class="meit-wort__next" data-wort-next hidden><?php echo meit_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Noch eins', 'meit' ); ?></span></button>
		</div>
		<div class="meit-wort__body" aria-live="polite">
			<p class="meit-wort__word" id="<?php echo esc_attr( $uid ); ?>" data-wort="w"><?php echo esc_html( $e['w'] ); ?></p>
			<p class="meit-wort__meta"><span data-wort="s"><?php echo esc_html( $e['s'] ); ?></span><?php if ( '' !== $e['g'] ) : ?>, <em data-wort="g"><?php echo esc_html( $e['g'] ); ?></em><?php endif; ?></p>
			<blockquote class="meit-wort__def"><p data-wort="d"><?php echo esc_html( $e['d'] ); ?></p></blockquote>
			<?php if ( '' !== $e['e'] ) : ?>
				<?php // Kein <figcaption>: Das wäre nur als direktes Kind von <figure> gültig. data-no-terms: keine Lexikon-Verweise in dieser Zeile. ?>
				<p class="meit-wort__serious" data-no-terms><strong><?php esc_html_e( 'Im Ernst:', 'meit' ); ?></strong> <span data-wort="e"><?php echo esc_html( $e['e'] ); ?></span>
					<?php if ( $e['u'] ) : ?>
						<a class="meit-wort__link" data-wort="u" href="<?php echo esc_url( $e['u'] ); ?>"><span data-wort="l"><?php echo esc_html( $e['l'] ); ?></span> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</figure>
	<?php
	return (string) ob_get_clean();
}

/* ======================================================================
 * 5. Kundengeschichte
 * ==================================================================== */

/**
 * Block meit/kundengeschichte. Ohne vollständige Angaben oder ohne Freigabe erscheint nichts
 * (im Editor ein Hinweis).
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_kundengeschichte( $a ) {
	$a       = wp_parse_args(
		$a,
		array(
			'eyebrow'   => '',
			'title'     => '',
			'kunde'     => '',
			'branche'   => '',
			'vorher'    => '',
			'loesung'   => '',
			'ergebnis'  => '',
			'zitat'     => '',
			'zitatName' => '',
			'logoUrl'   => '',
			'linkText'  => '',
			'linkUrl'   => '',
			'freigabe'  => false,
		)
	);
	$missing = array();
	foreach ( array(
		'kunde'    => __( 'Kunde', 'meit' ),
		'vorher'   => __( 'Ausgangslage', 'meit' ),
		'loesung'  => __( 'Lösung', 'meit' ),
		'ergebnis' => __( 'Ergebnis', 'meit' ),
	) as $k => $label ) {
		if ( '' === trim( (string) $a[ $k ] ) ) {
			$missing[] = $label;
		}
	}
	if ( $missing || empty( $a['freigabe'] ) ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$note = __( 'Kundengeschichte – erscheint auf der Website erst, wenn alles ausgefüllt ist.', 'meit' );
			if ( $missing ) {
				$note .= ' ' . sprintf( /* translators: %s: fehlende Felder */ __( 'Es fehlt: %s.', 'meit' ), implode( ', ', $missing ) );
			}
			if ( empty( $a['freigabe'] ) ) {
				$note .= ' ' . __( 'Und das Häkchen „Kunde hat der Veröffentlichung zugestimmt“. Bitte nur echte Fälle, am besten mit schriftlicher Zustimmung.', 'meit' );
			}
			return '<p class="meit-note">' . esc_html( $note ) . '</p>';
		}
		return '';
	}
	meit_ex_enqueue();
	$steps = array(
		array( __( 'Ausgangslage', 'meit' ), $a['vorher'], 'alert' ),
		array( __( 'Was wir gemacht haben', 'meit' ), $a['loesung'], 'tool' ),
		array( __( 'Ergebnis', 'meit' ), $a['ergebnis'], 'check-circle' ),
	);
	$who   = trim( $a['kunde'] . ( '' !== trim( (string) $a['branche'] ) ? ' · ' . $a['branche'] : '' ) );

	ob_start();
	?>
	<article class="<?php echo esc_attr( meit_ex_class( $a, 'meit-case' ) ); ?>">
		<header class="meit-case__head">
			<div>
				<?php echo meit_ex_head( 'meit-case', $a['eyebrow'], '' !== trim( (string) $a['title'] ) ? $a['title'] : $a['kunde'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="meit-case__who"><?php echo esc_html( $who ); ?></p>
			</div>
			<?php if ( '' !== trim( (string) $a['logoUrl'] ) ) : ?>
				<img class="meit-case__logo" src="<?php echo esc_url( $a['logoUrl'] ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: Kunde */ __( 'Logo %s', 'meit' ), $a['kunde'] ) ); ?>" loading="lazy" decoding="async">
			<?php endif; ?>
		</header>
		<ol class="meit-case__steps">
			<?php foreach ( $steps as $i => $s ) : ?>
				<li class="meit-case__step" style="--d:<?php echo (int) $i; ?>">
					<span class="meit-case__icon" aria-hidden="true"><?php echo meit_icon( $s[2] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3><?php echo esc_html( $s[0] ); ?></h3>
					<p><?php echo meit_ex_kses( $s[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( '' !== trim( (string) $a['zitat'] ) ) : ?>
			<figure class="meit-case__quote">
				<blockquote><p><?php echo esc_html( $a['zitat'] ); ?></p></blockquote>
				<?php if ( '' !== trim( (string) $a['zitatName'] ) ) : ?>
					<figcaption><?php echo esc_html( $a['zitatName'] ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
		<?php if ( '' !== trim( (string) $a['linkText'] ) && '' !== trim( (string) $a['linkUrl'] ) ) : ?>
			<p class="meit-case__more"><a href="<?php echo esc_url( $a['linkUrl'] ); ?>"><?php echo esc_html( $a['linkText'] ); ?> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
		<?php endif; ?>
	</article>
	<?php
	return (string) ob_get_clean();
}
