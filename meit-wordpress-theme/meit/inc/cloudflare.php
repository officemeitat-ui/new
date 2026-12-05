<?php
/**
 * Cloudflare: Spam-Schutz mit Turnstile und echte Besucher-IP hinter dem Cloudflare-Proxy.
 *
 * - Turnstile schützt den Anfrage-Assistenten, das Rückruf-Formular und den KI-Chat (eine Prüfung beim
 *   Beginn eines Gesprächs, danach gilt das Gesprächs-Token). Aktiv, sobald im Customizer
 *   (ME-IT Spam-Schutz) Websiteschlüssel und Geheimschlüssel eingetragen sind – oder in der wp-config.php
 *   die Konstanten MEIT_TURNSTILE_SITEKEY und MEIT_TURNSTILE_SECRET stehen (empfohlen für den Geheimschlüssel).
 * - Das Cloudflare-Skript lädt erst, wenn jemand ein Formular benutzt oder den Chat startet (assets/js/turnstile.js).
 * - Der Server prüft jeden Token bei Cloudflare (Siteverify). Ist Cloudflare nicht erreichbar oder der
 *   Geheimschlüssel falsch, geht die Anfrage trotzdem durch (die übrigen Schutzmaßnahmen bleiben aktiv),
 *   die Mail trägt dann einen Hinweis – so geht keine Kundenanfrage verloren.
 * - Läuft die Website hinter Cloudflare, kommt jede Verbindung von einer Cloudflare-Adresse. Dann gilt
 *   der Kopf CF-Connecting-IP als Besucher-IP – aber nur, wenn die Verbindung wirklich aus einem
 *   Cloudflare-Netz kommt (sonst ließe sich die Adresse fälschen). Wichtig für alle Limits pro Besucher.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

const MEIT_TS_VERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

/* ---------- Einstellungen ---------- */

/**
 * Websiteschlüssel (öffentlich, steht im Quelltext).
 *
 * @return string
 */
function meit_turnstile_sitekey() {
	$key = defined( 'MEIT_TURNSTILE_SITEKEY' ) ? (string) MEIT_TURNSTILE_SITEKEY : (string) meit_opt( 'turnstile_site' );
	return (string) apply_filters( 'meit_turnstile_sitekey', trim( $key ) );
}

/**
 * Geheimschlüssel (nur für den Server).
 *
 * @return string
 */
function meit_turnstile_secret() {
	$key = defined( 'MEIT_TURNSTILE_SECRET' ) ? (string) MEIT_TURNSTILE_SECRET : (string) meit_opt( 'turnstile_secret' );
	return (string) apply_filters( 'meit_turnstile_secret', trim( $key ) );
}

/**
 * Ist Turnstile eingeschaltet? (Beide Schlüssel vorhanden.)
 *
 * @return bool
 */
function meit_turnstile_active() {
	return (bool) apply_filters( 'meit_turnstile_active', '' !== meit_turnstile_sitekey() && '' !== meit_turnstile_secret() );
}

/**
 * Schlüssel bereinigen: nur Zeichen, die in Cloudflare-Schlüsseln vorkommen.
 *
 * @param string $value Eingabe.
 * @return string
 */
function meit_turnstile_sanitize_key( $value ) {
	return substr( preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) $value ), 0, 200 );
}

/* ---------- Prüfung auf dem Server ---------- */

/**
 * Token bei Cloudflare prüfen.
 *
 * @param mixed  $token  Token aus dem Formular (Feld cf-turnstile-response).
 * @param string $action Erwartete Aktion (anfrage, rueckruf, chat).
 * @return string ok | off | missing | invalid | unreachable | config
 */
function meit_turnstile_check( $token, $action ) {
	if ( ! meit_turnstile_active() ) {
		return 'off';
	}
	$token = is_string( $token ) ? trim( $token ) : '';
	if ( '' === $token || strlen( $token ) > 2048 ) {
		return 'missing';
	}

	$args = array(
		'timeout' => 8,
		'body'    => array(
			'secret'          => meit_turnstile_secret(),
			'response'        => $token,
			'remoteip'        => meit_client_ip(),
			// Gleicher Schlüssel bei der Wiederholung: Cloudflare zählt den Token dann nicht doppelt.
			'idempotency_key' => wp_generate_uuid4(),
		),
	);
	$res = null;
	for ( $try = 0; $try < 2 && null === $res; $try++ ) {
		$r = wp_remote_post( MEIT_TS_VERIFY, $args );
		if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) >= 500 ) {
			continue;
		}
		// Auch Fehlerantworten (z. B. HTTP 400 bei falschem Geheimschlüssel) enthalten die Begründung.
		$data  = json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$codes = is_array( $data ) && isset( $data['error-codes'] ) ? (array) $data['error-codes'] : array();
		if ( is_array( $data ) && array_key_exists( 'success', $data ) && ! ( empty( $data['success'] ) && in_array( 'internal-error', $codes, true ) ) ) {
			$res = $data;
		}
	}
	if ( null === $res ) {
		return 'unreachable';
	}

	$codes = isset( $res['error-codes'] ) ? (array) $res['error-codes'] : array();
	if ( empty( $res['success'] ) ) {
		if ( array_intersect( array( 'missing-input-secret', 'invalid-input-secret' ), $codes ) ) {
			set_transient( 'meit_ts_problem', 'secret', WEEK_IN_SECONDS );
			return 'config';
		}
		return 'invalid';
	}

	// Testschlüssel melden immer „example.com“ und keine Aktion – dort nichts weiter prüfen.
	if ( empty( $res['metadata']['result_with_testing_key'] ) ) {
		$hosts = (array) apply_filters( 'meit_turnstile_hostnames', array( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) );
		if ( ! empty( $res['hostname'] ) && ! in_array( strtolower( (string) $res['hostname'] ), $hosts, true ) ) {
			return 'invalid';
		}
		if ( ! empty( $res['action'] ) && $action !== $res['action'] ) {
			return 'invalid';
		}
	}
	delete_transient( 'meit_ts_problem' );
	return 'ok';
}

/**
 * Hinweiszeile für die Mail ans Büro.
 *
 * @param string $result Ergebnis von meit_turnstile_check().
 * @return string Leer, wenn Turnstile aus ist.
 */
function meit_turnstile_mail_note( $result ) {
	$notes = array(
		'ok'          => 'Spam-Schutz: Cloudflare Turnstile bestanden.',
		'unreachable' => 'Spam-Schutz: Cloudflare war bei der Prüfung nicht erreichbar – Anfrage trotzdem zugestellt, bitte kurz auf Spam achten.',
		'config'      => 'Spam-Schutz: Der Turnstile-Geheimschlüssel wird von Cloudflare abgelehnt – bitte im Customizer prüfen. Anfrage trotzdem zugestellt.',
	);
	return isset( $notes[ $result ] ) ? $notes[ $result ] : '';
}

/**
 * Muss die Anfrage abgelehnt werden?
 *
 * @param string $result Ergebnis von meit_turnstile_check().
 * @return bool
 */
function meit_turnstile_blocks( $result ) {
	return in_array( $result, array( 'missing', 'invalid' ), true );
}

/* ---------- Skript ---------- */

add_action(
	'init',
	function () {
		if ( ! meit_turnstile_active() ) {
			return;
		}
		wp_register_script(
			'meit-turnstile',
			MEIT_URI . '/assets/js/turnstile.js',
			array(),
			meit_asset_version( 'assets/js/turnstile.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'meit-turnstile',
			'window.meitTs=' . wp_json_encode(
				array(
					'sitekey' => meit_turnstile_sitekey(),
					'lang'    => 'de',
				)
			) . ';',
			'before'
		);
	},
	5
);

/**
 * Kleingedruckter Hinweis unter einem geschützten Formular.
 *
 * @return string HTML (leer, wenn Turnstile aus ist).
 */
function meit_turnstile_notice() {
	if ( ! meit_turnstile_active() ) {
		return '';
	}
	$privacy = function_exists( 'meit_privacy_url' ) ? meit_privacy_url() : '';
	$text    = esc_html__( 'Spam-Schutz durch Cloudflare Turnstile', 'meit' );
	if ( $privacy ) {
		$text .= ' (<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Datenschutz', 'meit' ) . '</a>)';
	}
	return $text . '.';
}

/* ---------- Echte Besucher-IP hinter Cloudflare ---------- */

/**
 * Netze von Cloudflare (Stand Dezember 2026, https://www.cloudflare.com/ips/).
 *
 * @return string[]
 */
function meit_cloudflare_ranges() {
	$ranges = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);
	return (array) apply_filters( 'meit_cloudflare_ranges', $ranges );
}

/**
 * Liegt eine IP-Adresse in einem Netz (CIDR)?
 *
 * @param string $ip   Adresse (IPv4 oder IPv6).
 * @param string $cidr Netz, z. B. 173.245.48.0/20.
 * @return bool
 */
function meit_ip_in_cidr( $ip, $cidr ) {
	$parts = explode( '/', (string) $cidr, 2 );
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) || ! filter_var( $parts[0], FILTER_VALIDATE_IP ) ) {
		return false;
	}
	$ip_bin  = inet_pton( $ip );
	$net_bin = inet_pton( $parts[0] );
	if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
		return false;
	}
	$bits  = isset( $parts[1] ) ? max( 0, min( strlen( $ip_bin ) * 8, (int) $parts[1] ) ) : strlen( $ip_bin ) * 8;
	$bytes = intdiv( $bits, 8 );
	$rest  = $bits % 8;
	if ( substr( $ip_bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) {
		return false;
	}
	if ( 0 === $rest ) {
		return true;
	}
	$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
	return ( ord( $ip_bin[ $bytes ] ) & $mask ) === ( ord( $net_bin[ $bytes ] ) & $mask );
}

add_filter(
	'meit_client_ip',
	function ( $ip ) {
		if ( empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			return $ip;
		}
		$visitor = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		// IPv4 in IPv6-Schreibweise (::ffff:1.2.3.4) wie IPv4 behandeln.
		$peer = preg_replace( '/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', '$1', (string) $ip );
		if ( ! filter_var( $visitor, FILTER_VALIDATE_IP ) || ! filter_var( $peer, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}
		foreach ( meit_cloudflare_ranges() as $range ) {
			if ( meit_ip_in_cidr( $peer, $range ) ) {
				return $visitor;
			}
		}
		return $ip;
	},
	5
);

/* ---------- Customizer ---------- */

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'meit_spam',
			array(
				'title'       => __( 'ME-IT Spam-Schutz (Cloudflare)', 'meit' ),
				'priority'    => 32,
				'description' => __( 'Cloudflare Turnstile prüft unauffällig, ob ein Mensch das Anfrage- oder Rückruf-Formular abschickt oder den KI-Chat beginnt – ohne Bilderrätsel. Kostenlos: im Cloudflare-Dashboard unter „Turnstile“ → „Add widget“ ein Widget anlegen (Region „Rest of World“, Ihre Domain unter „Hostname management“, Modus „Managed“) und die beiden Schlüssel hier eintragen. Sind beide Felder leer, ist der Schutz aus; die übrigen Schutzmaßnahmen (Lockfeld, Zeitfalle, Begrenzung pro Tag) gelten immer.', 'meit' ),
			)
		);

		$wp_customize->add_setting(
			'meit_turnstile_site',
			array(
				'default'           => '',
				'sanitize_callback' => 'meit_turnstile_sanitize_key',
			)
		);
		$wp_customize->add_control(
			'meit_turnstile_site',
			array(
				'label'       => __( 'Websiteschlüssel (Site Key)', 'meit' ),
				'description' => defined( 'MEIT_TURNSTILE_SITEKEY' ) ? __( 'Wird in der wp-config.php festgelegt (MEIT_TURNSTILE_SITEKEY) – dieses Feld ist dann ohne Wirkung.', 'meit' ) : __( 'Beginnt meist mit „0x4…“.', 'meit' ),
				'section'     => 'meit_spam',
				'type'        => 'text',
			)
		);

		if ( ! defined( 'MEIT_TURNSTILE_SECRET' ) ) {
			$wp_customize->add_setting(
				'meit_turnstile_secret',
				array(
					'default'           => '',
					'sanitize_callback' => 'meit_turnstile_sanitize_key',
					'capability'        => 'manage_options',
				)
			);
			$wp_customize->add_control(
				'meit_turnstile_secret',
				array(
					'label'       => __( 'Geheimschlüssel (Secret Key)', 'meit' ),
					'description' => __( 'Bleibt auf dem Server und wird nie im Quelltext gezeigt. Noch sicherer: in der wp-config.php als MEIT_TURNSTILE_SECRET eintragen.', 'meit' ),
					'section'     => 'meit_spam',
					'type'        => 'password',
					'input_attrs' => array( 'autocomplete' => 'off' ),
				)
			);
		}
	}
);

/* ---------- Hinweis im Admin bei falschem Schlüssel ---------- */

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || 'secret' !== get_transient( 'meit_ts_problem' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Cloudflare Turnstile:', 'meit' ),
			esc_html__( 'Cloudflare lehnt den Geheimschlüssel ab. Anfragen kommen weiter an, sind aber nicht geschützt.', 'meit' ),
			esc_url( admin_url( 'customize.php?autofocus[section]=meit_spam' ) ),
			esc_html__( 'Schlüssel prüfen', 'meit' )
		);
	}
);
