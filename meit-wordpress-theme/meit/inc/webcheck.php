<?php
/**
 * Website-Sicherheits-Check: Prüft, wie sicher eine Website ausgeliefert wird – HTTPS und Zertifikat,
 * Weiterleitung von http:// auf https://, HSTS, Schutz-Header, sichtbare Software-Versionen und security.txt.
 *
 * - Ruft nur die Startseite und /.well-known/security.txt ab, so wie ein Browser. Gespeichert wird nichts.
 * - Schutz vor Missbrauch: nur Ports 80 und 443, nur öffentliche IP-Adressen. Die Verbindung geht direkt an die
 *   vorher geprüfte IP-Adresse (kein zweites Auflösen), jede Weiterleitung wird neu geprüft. Höchstens 10 Abrufe
 *   und 15 Sekunden je Prüfung, Begrenzung pro Besucher und Stunde sowie insgesamt pro Tag.
 * - Ergebnis-Anzeige, Stil und Skript teilt sich der Check mit dem E-Mail-Check (inc/mailcheck.php).
 * - Für Tests ohne Internet: Filter `meit_webcheck_fetch` liefert Antworten statt echter Verbindungen,
 *   `meit_webcheck_resolve` die IP-Adressen, `meit_webcheck_ip_allowed` und `meit_webcheck_cafile` für eigene Testserver.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Eingabe und Adressen ---------- */

/**
 * Host aus der Eingabe: Web-Adresse, Domain oder E-Mail-Adresse. „www.“ bleibt erhalten, wenn es eingegeben wurde.
 *
 * @param string $input Eingabe.
 * @return string Host (ASCII, Kleinbuchstaben) oder ''.
 */
function meit_webcheck_normalize( $input ) {
	$raw = strtolower( trim( wp_strip_all_tags( (string) $input ) ) );
	$raw = (string) preg_replace( array( '#^[a-z][a-z0-9+.-]*://#', '~[/?\#].*$~s' ), '', $raw );
	$www = false === strpos( $raw, '@' ) && 0 === strpos( $raw, 'www.' );
	$d   = meit_mailcheck_normalize( $input );
	if ( '' === $d ) {
		return '';
	}
	return $www ? 'www.' . $d : $d;
}

/**
 * Host aus einer Weiterleitung prüfen.
 *
 * @param string $host Host.
 * @return string Host oder ''.
 */
function meit_webcheck_host( $host ) {
	$host = strtolower( trim( (string) $host, '. ' ) );
	if ( '' === $host || filter_var( $host, FILTER_VALIDATE_IP ) || false !== strpos( $host, '[' ) ) {
		return '';
	}
	$www = 0 === strpos( $host, 'www.' );
	$d   = meit_mailcheck_normalize( $host );
	if ( '' === $d ) {
		return '';
	}
	return $www ? 'www.' . $d : $d;
}

/**
 * Ist die IP-Adresse öffentlich erreichbar (keine internen, reservierten oder Sonder-Netze)?
 *
 * @param string $ip IP-Adresse.
 * @return bool
 */
function meit_webcheck_ip_public( $ip ) {
	$ok = meit_webcheck_ip_public_raw( (string) $ip );
	return (bool) apply_filters( 'meit_webcheck_ip_allowed', $ok, (string) $ip );
}

/**
 * Prüfung ohne Filter.
 *
 * @param string $ip IP-Adresse.
 * @return bool
 */
function meit_webcheck_ip_public_raw( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return false;
	}
	if ( false !== strpos( $ip, ':' ) ) {
		$bin = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false === $bin || 16 !== strlen( $bin ) ) {
			return false;
		}
		$b0 = ord( $bin[0] );
		$b1 = ord( $bin[1] );
		if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $bin, 0, 12 ) || "\x00\x64\xff\x9b" . str_repeat( "\0", 8 ) === substr( $bin, 0, 12 ) ) {
			return meit_webcheck_ip_public_raw( (string) inet_ntop( substr( $bin, 12 ) ) ); // IPv4 in IPv6 (mapped, NAT64).
		}
		if ( "\x20\x02" === substr( $bin, 0, 2 ) ) {
			return meit_webcheck_ip_public_raw( (string) inet_ntop( substr( $bin, 2, 4 ) ) ); // 6to4.
		}
		if ( str_repeat( "\0", 12 ) === substr( $bin, 0, 12 ) || 0xfc === ( $b0 & 0xfe ) || ( 0xfe === $b0 && 0x80 === ( $b1 & 0xc0 ) ) || 0xff === $b0 ) {
			return false;
		}
		return true;
	}
	$long = ip2long( $ip );
	if ( false === $long ) {
		return false;
	}
	$blocked = array( '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4' );
	foreach ( $blocked as $net ) {
		list( $base, $bits ) = explode( '/', $net );
		$mask                = -1 << ( 32 - (int) $bits );
		if ( ( $long & $mask ) === ( ip2long( $base ) & $mask ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Host auflösen: öffentliche IPv4-Adressen, sonst IPv6.
 *
 * @param string $host Host.
 * @return array [ 'ips' => string[], 'blocked' => bool (aufgelöst, aber nur interne Adressen) ]
 */
function meit_webcheck_resolve( $host ) {
	$pre = apply_filters( 'meit_webcheck_resolve', null, $host );
	if ( is_array( $pre ) ) {
		$ips = $pre;
	} else {
		$ips = @gethostbynamel( $host . '.' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$ips = is_array( $ips ) ? $ips : array();
		if ( ! $ips && function_exists( 'dns_get_record' ) ) {
			$recs = @dns_get_record( $host . '.', DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			foreach ( (array) $recs as $rec ) {
				if ( ! empty( $rec['ipv6'] ) ) {
					$ips[] = $rec['ipv6'];
				}
			}
		}
	}
	$public = array_values( array_filter( $ips, 'meit_webcheck_ip_public' ) );
	return array(
		'ips'     => $public,
		'blocked' => $ips && ! $public,
	);
}

/**
 * Ziel einer Weiterleitung bestimmen.
 *
 * @param string $loc Location-Kopfzeile.
 * @param array  $cur Aktuelle Adresse (scheme, host, path).
 * @return array|null
 */
function meit_webcheck_next_url( $loc, $cur ) {
	$loc = trim( (string) $loc );
	if ( '' === $loc || strlen( $loc ) > 2000 ) {
		return null;
	}
	if ( 0 === strpos( $loc, '//' ) ) {
		$loc = $cur['scheme'] . ':' . $loc;
	}
	if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $loc ) ) {
		$p = wp_parse_url( $loc );
		if ( ! $p || empty( $p['host'] ) || empty( $p['scheme'] ) ) {
			return null;
		}
		$scheme = strtolower( $p['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return null;
		}
		if ( isset( $p['port'] ) && (int) $p['port'] !== ( 'https' === $scheme ? 443 : 80 ) ) {
			return null;
		}
		$host = meit_webcheck_host( $p['host'] );
		if ( '' === $host ) {
			return null;
		}
		$path = ( isset( $p['path'] ) && '' !== $p['path'] ? $p['path'] : '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
	} else {
		$scheme = $cur['scheme'];
		$host   = $cur['host'];
		$loc    = (string) preg_replace( '/#.*$/', '', $loc );
		if ( '/' === substr( $loc, 0, 1 ) ) {
			$path = $loc;
		} else {
			$dir  = (string) preg_replace( '#[^/]*(\?.*)?$#', '', $cur['path'] );
			$path = ( '' === $dir ? '/' : $dir ) . $loc;
		}
	}
	$path = (string) preg_replace( '/[\x00-\x20\x7f]/', '', $path );
	if ( '' === $path || '/' !== $path[0] ) {
		$path = '/' . $path;
	}
	return array(
		'scheme' => $scheme,
		'host'   => $host,
		'path'   => substr( $path, 0, 1000 ),
	);
}

/**
 * Adresse als Text.
 *
 * @param array $u scheme, host, path.
 * @return string
 */
function meit_webcheck_url( $u ) {
	return $u['scheme'] . '://' . $u['host'] . $u['path'];
}

/* ---------- Abruf ---------- */

/**
 * HTTP-Antwort zerlegen.
 *
 * @param string $raw Rohdaten.
 * @return array|null status, headers (Name in Kleinbuchstaben => Werte), body
 */
function meit_webcheck_parse( $raw ) {
	$pos = strpos( $raw, "\r\n\r\n" );
	$sep = 4;
	if ( false === $pos ) {
		$pos = strpos( $raw, "\n\n" );
		$sep = 2;
	}
	$head  = false === $pos ? $raw : substr( $raw, 0, $pos );
	$body  = false === $pos ? '' : (string) substr( $raw, $pos + $sep );
	$lines = preg_split( "/\r?\n/", $head );
	$first = (string) array_shift( $lines );
	if ( ! preg_match( '#^HTTP/\d(?:\.\d)?\s+(\d{3})#', $first, $m ) ) {
		return null;
	}
	$headers = array();
	foreach ( $lines as $line ) {
		if ( false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $n, $v )                        = explode( ':', $line, 2 );
		$headers[ strtolower( trim( $n ) ) ][] = trim( $v );
	}
	if ( isset( $headers['transfer-encoding'] ) && false !== stripos( implode( ',', $headers['transfer-encoding'] ), 'chunked' ) ) {
		$body = meit_webcheck_dechunk( $body );
	}
	return array(
		'status'  => (int) $m[1],
		'headers' => $headers,
		'body'    => $body,
	);
}

/**
 * „Chunked“ übertragene Daten zusammensetzen (auch wenn sie abgeschnitten sind).
 *
 * @param string $s Daten.
 * @return string
 */
function meit_webcheck_dechunk( $s ) {
	$out = '';
	$ok  = false;
	while ( '' !== $s ) {
		$nl = strpos( $s, "\r\n" );
		if ( false === $nl || $nl > 20 ) {
			break;
		}
		$size = trim( (string) preg_replace( '/;.*$/', '', substr( $s, 0, $nl ) ) );
		if ( ! preg_match( '/^[0-9a-f]+$/i', $size ) ) {
			break;
		}
		$len = hexdec( $size );
		if ( $len <= 0 ) {
			$ok = true;
			break;
		}
		$out .= substr( $s, $nl + 2, $len );
		$ok   = true;
		$s    = (string) substr( $s, $nl + 2 + $len + 2 );
	}
	return $ok ? $out : $s;
}

/**
 * Letzter Wert einer Kopfzeile.
 *
 * @param array  $res  Antwort.
 * @param string $name Name (Kleinbuchstaben).
 * @return string
 */
function meit_webcheck_h( $res, $name ) {
	if ( empty( $res['headers'][ $name ] ) ) {
		return '';
	}
	$v = $res['headers'][ $name ];
	return (string) ( is_array( $v ) ? end( $v ) : $v );
}

/**
 * Verbindungen der Prüfung: zählt Abrufe und achtet auf die Zeit.
 */
final class Meit_Webcheck_Client {

	/**
	 * Bisherige Abrufe.
	 *
	 * @var int
	 */
	public $count = 0;

	/**
	 * Höchstzahl.
	 *
	 * @var int
	 */
	public $limit = 10;

	/**
	 * Ende des Zeitrahmens (microtime).
	 *
	 * @var float
	 */
	public $deadline = 0.0;

	/**
	 * Abbruch wegen Grenze.
	 *
	 * @var bool
	 */
	public $exhausted = false;

	/**
	 * Konstruktor.
	 */
	public function __construct() {
		$this->limit    = max( 3, (int) apply_filters( 'meit_webcheck_fetch_limit', 10 ) );
		$this->deadline = microtime( true ) + 15;
	}

	/**
	 * Leere Antwort.
	 *
	 * @return array
	 */
	private function blank() {
		return array(
			'error'        => '',
			'status'       => 0,
			'headers'      => array(),
			'body'         => '',
			'cert'         => null,
			'tls'          => array(),
			'verify_error' => '',
			'ip'           => '',
		);
	}

	/**
	 * Adresse abrufen.
	 *
	 * @param string $scheme    http oder https.
	 * @param string $host      Host.
	 * @param string $path      Pfad.
	 * @param bool   $head_only Nur Kopfzeilen lesen.
	 * @return array error ('' | budget | dns | blocked | connect | tls | http), status, headers, body, cert, tls, verify_error
	 */
	public function get( $scheme, $host, $path = '/', $head_only = false ) {
		$res = $this->blank();
		if ( $this->count >= $this->limit || microtime( true ) > $this->deadline ) {
			$this->exhausted = true;
			$res['error']    = 'budget';
			return $res;
		}
		++$this->count;

		$pre = apply_filters( 'meit_webcheck_fetch', null, $scheme, $host, $path );
		if ( null !== $pre ) {
			if ( ! is_array( $pre ) ) {
				$res['error'] = 'connect';
				return $res;
			}
			$res = array_merge( $res, $pre );
			$hdr = array();
			foreach ( (array) $res['headers'] as $n => $v ) {
				$hdr[ strtolower( $n ) ] = (array) $v;
			}
			$res['headers'] = $hdr;
			return $res;
		}

		$dns = meit_webcheck_resolve( $host );
		if ( ! $dns['ips'] ) {
			$res['error'] = $dns['blocked'] ? 'blocked' : 'dns';
			return $res;
		}
		$ip        = $dns['ips'][0];
		$res['ip'] = $ip;

		$fp = $this->connect( $scheme, $host, $ip, true, $res );
		if ( ! $fp && 'tls' === $res['error'] ) {
			// Zertifikat ungültig? Ohne Prüfung noch einmal verbinden, um es lesen und die Seite trotzdem prüfen zu können.
			$verify = $res['verify_error'];
			$fp     = $this->connect( $scheme, $host, $ip, false, $res );
			if ( $fp ) {
				$res['error']        = '';
				$res['verify_error'] = '' !== $verify ? $verify : 'verify';
			}
		}
		if ( ! $fp ) {
			return $res;
		}

		$req = 'GET ' . $path . " HTTP/1.1\r\n"
			. 'Host: ' . $host . "\r\n"
			. 'User-Agent: Mozilla/5.0 (compatible; ME-IT Website-Check; +' . esc_url_raw( home_url( '/' ) ) . ")\r\n"
			. "Accept: text/html,application/xhtml+xml,*/*;q=0.8\r\n"
			. "Accept-Language: de-AT,de;q=0.9\r\n"
			. "Accept-Encoding: identity\r\n"
			. "Connection: close\r\n\r\n";
		$buf = '';
		if ( false !== @fwrite( $fp, $req ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$max = $head_only ? 32768 : 196608;
			while ( ! feof( $fp ) && strlen( $buf ) < $max && microtime( true ) < $this->deadline ) {
				$chunk = @fread( $fp, 8192 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( false === $chunk || '' === $chunk ) {
					break;
				}
				$buf .= $chunk;
				if ( $head_only && false !== strpos( $buf, "\r\n\r\n" ) ) {
					break;
				}
			}
		}
		fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$parsed = meit_webcheck_parse( $buf );
		if ( ! $parsed ) {
			$res['error'] = 'http';
			return $res;
		}
		return array_merge( $res, $parsed );
	}

	/**
	 * Verbindung aufbauen, bei https mit TLS.
	 *
	 * @param string $scheme Schema.
	 * @param string $host   Host (für SNI und Zertifikat).
	 * @param string $ip     Geprüfte IP-Adresse.
	 * @param bool   $verify Zertifikat prüfen.
	 * @param array  $res    Antwort (wird ergänzt).
	 * @return resource|false
	 */
	private function connect( $scheme, $host, $ip, $verify, &$res ) {
		$timeout = max( 1.0, min( 5.0, $this->deadline - microtime( true ) ) );
		$ssl     = array(
			'peer_name'           => $host,
			'verify_peer'         => $verify,
			'verify_peer_name'    => $verify,
			'allow_self_signed'   => ! $verify,
			'capture_peer_cert'   => true,
			'SNI_enabled'         => true,
			'disable_compression' => true,
		);
		$cafile  = (string) apply_filters( 'meit_webcheck_cafile', ABSPATH . WPINC . '/certificates/ca-bundle.crt' );
		if ( $verify && '' !== $cafile && is_readable( $cafile ) ) {
			$ssl['cafile'] = $cafile;
		}
		$ctx    = stream_context_create( array( 'ssl' => $ssl ) );
		$target = 'tcp://' . ( false !== strpos( $ip, ':' ) ? '[' . $ip . ']' : $ip ) . ':' . ( 'https' === $scheme ? 443 : 80 );
		$errno  = 0;
		$errstr = '';
		$fp     = @stream_socket_client( $target, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $fp ) {
			$res['error'] = 'connect';
			return false;
		}
		stream_set_timeout( $fp, (int) ceil( $timeout ) );
		if ( 'https' !== $scheme ) {
			return $fp;
		}

		$method = STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
		if ( defined( 'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT' ) ) {
			$method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
		}
		$err = '';
		set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			function ( $no, $str ) use ( &$err ) {
				$err .= $str . ' ';
				return true;
			}
		);
		$ok = stream_socket_enable_crypto( $fp, true, $method );
		restore_error_handler();
		if ( function_exists( 'openssl_error_string' ) ) {
			$n = 0;
			while ( $n++ < 10 && ( $e = openssl_error_string() ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
				$err .= $e . ' ';
			}
		}
		if ( true !== $ok ) {
			fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$res['error']        = 'tls';
			$res['verify_error'] = trim( $err );
			return false;
		}
		$meta       = stream_get_meta_data( $fp );
		$res['tls'] = isset( $meta['crypto'] ) ? (array) $meta['crypto'] : array();
		$params     = stream_context_get_params( $fp );
		if ( ! empty( $params['options']['ssl']['peer_certificate'] ) ) {
			$res['cert'] = meit_webcheck_cert_info( $params['options']['ssl']['peer_certificate'] );
		}
		return $fp;
	}
}

/**
 * Zertifikat auslesen.
 *
 * @param mixed $cert OpenSSL-Zertifikat.
 * @return array|null from, to, cn, san, issuer, self, bits, type
 */
function meit_webcheck_cert_info( $cert ) {
	if ( ! function_exists( 'openssl_x509_parse' ) ) {
		return null;
	}
	$x = openssl_x509_parse( $cert );
	if ( ! is_array( $x ) ) {
		return null;
	}
	$san = array();
	if ( ! empty( $x['extensions']['subjectAltName'] ) ) {
		foreach ( explode( ',', $x['extensions']['subjectAltName'] ) as $part ) {
			$part = trim( $part );
			if ( 0 === stripos( $part, 'DNS:' ) ) {
				$san[] = strtolower( substr( $part, 4 ) );
			}
		}
	}
	$pick   = function ( $arr, $key ) {
		if ( ! isset( $arr[ $key ] ) ) {
			return '';
		}
		return is_array( $arr[ $key ] ) ? (string) end( $arr[ $key ] ) : (string) $arr[ $key ];
	};
	$bits   = 0;
	$type   = '';
	$pub    = function_exists( 'openssl_pkey_get_public' ) ? @openssl_pkey_get_public( $cert ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$detail = $pub ? openssl_pkey_get_details( $pub ) : false;
	if ( is_array( $detail ) ) {
		$bits = (int) $detail['bits'];
		$map  = array(
			OPENSSL_KEYTYPE_RSA => 'RSA',
			OPENSSL_KEYTYPE_EC  => 'EC',
		);
		$type = isset( $map[ $detail['type'] ] ) ? $map[ $detail['type'] ] : '';
	}
	$subject = isset( $x['subject'] ) ? (array) $x['subject'] : array();
	$issuer  = isset( $x['issuer'] ) ? (array) $x['issuer'] : array();
	return array(
		'from'   => isset( $x['validFrom_time_t'] ) ? (int) $x['validFrom_time_t'] : 0,
		'to'     => isset( $x['validTo_time_t'] ) ? (int) $x['validTo_time_t'] : 0,
		'cn'     => strtolower( $pick( $subject, 'CN' ) ),
		'san'    => array_values( array_unique( $san ) ),
		'issuer' => '' !== $pick( $issuer, 'O' ) ? $pick( $issuer, 'O' ) : $pick( $issuer, 'CN' ),
		'self'   => $subject === $issuer,
		'bits'   => $bits,
		'type'   => $type,
	);
}

/**
 * Gilt das Zertifikat für den Host?
 *
 * @param array  $cert Zertifikat.
 * @param string $host Host.
 * @return bool
 */
function meit_webcheck_name_match( $cert, $host ) {
	$names = ! empty( $cert['san'] ) ? $cert['san'] : ( '' !== $cert['cn'] ? array( $cert['cn'] ) : array() );
	foreach ( $names as $n ) {
		if ( $n === $host ) {
			return true;
		}
		$dot = strpos( $host, '.' );
		if ( 0 === strpos( $n, '*.' ) && false !== $dot && $dot > 0 && substr( $n, 1 ) === substr( $host, $dot ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Warum wurde das Zertifikat abgelehnt?
 *
 * @param array|null $cert Zertifikat.
 * @param string     $host Host.
 * @return string expired | notyet | name | self | chain | unknown
 */
function meit_webcheck_cert_problem( $cert, $host ) {
	if ( ! $cert ) {
		return 'unknown';
	}
	$now = time();
	if ( $cert['to'] && $cert['to'] < $now ) {
		return 'expired';
	}
	if ( $cert['from'] && $cert['from'] > $now + 300 ) {
		return 'notyet';
	}
	if ( ! meit_webcheck_name_match( $cert, $host ) ) {
		return 'name';
	}
	if ( $cert['self'] ) {
		return 'self';
	}
	return 'chain';
}

/**
 * Ende der Sicherheitsupdates für PHP-Versionen (Filter `meit_webcheck_php_eol`). Stand Dezember 2026 laut php.net.
 *
 * @return array Version => Datum (Y-m-d, letzter Tag mit Unterstützung)
 */
function meit_webcheck_php_eol() {
	return (array) apply_filters(
		'meit_webcheck_php_eol',
		array(
			'5.6' => '2018-12-31',
			'7.0' => '2019-01-10',
			'7.1' => '2019-12-01',
			'7.2' => '2020-11-30',
			'7.3' => '2021-12-06',
			'7.4' => '2022-11-28',
			'8.0' => '2023-11-26',
			'8.1' => '2025-12-31',
			'8.2' => '2026-12-31',
			'8.3' => '2027-12-31',
			'8.4' => '2028-12-31',
			'8.5' => '2029-12-31',
		)
	);
}

/**
 * Datum lesbar, immer auf Deutsch (österreichisch: Jänner).
 *
 * @param int $ts Zeitstempel.
 * @return string
 */
function meit_webcheck_date( $ts ) {
	$months = array( 1 => 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	$parts  = explode( ' ', function_exists( 'wp_date' ) ? (string) wp_date( 'j n Y', $ts ) : gmdate( 'j n Y', $ts ) );
	return $parts[0] . '. ' . $months[ (int) $parts[1] ] . ' ' . $parts[2];
}

/* ---------- Prüfpunkte ---------- */

/**
 * Verschlüsselung und Zertifikat.
 *
 * @param array|null $res   Antwort über https (oder null, wenn es kein HTTPS gibt).
 * @param string     $host  Host.
 * @param array      $final Letzte Antwort (für nachgeladene Inhalte und Cookies).
 * @return array Prüfpunkt
 */
function meit_webcheck_check_tls( $res, $host, $final ) {
	$it = meit_mailcheck_item( 'tls', 'HTTPS', __( 'Ist die Verbindung verschlüsselt und das Zertifikat gültig?', 'meit' ) );

	if ( null === $res ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlt', 'meit' );
		$it['summary'] = __( 'Die Website ist nur unverschlüsselt über http:// erreichbar. Browser zeigen „Nicht sicher“ an, und Eingaben, etwa im Kontaktformular, gehen im Klartext durchs Netz.', 'meit' );
		$it['fix']     = __( 'Ein kostenloses Zertifikat, etwa von Let’s Encrypt, lässt sich bei fast jedem Webhoster im Kundenmenü einschalten. Danach eine dauerhafte Weiterleitung von http:// auf https:// einrichten.', 'meit' );
		return $it;
	}
	if ( 'tls' === $res['error'] ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehler', 'meit' );
		$it['summary'] = __( 'Unter https:// antwortet der Server, aber eine sichere Verbindung kommt nicht zustande. Meist ist kein passendes Zertifikat eingerichtet oder der Server bietet nur veraltete Verschlüsselung an.', 'meit' );
		$it['fix']     = __( 'Beim Webhoster ein gültiges Zertifikat einrichten lassen und prüfen, ob TLS 1.2 und TLS 1.3 eingeschaltet sind.', 'meit' );
		return $it;
	}

	$cert = $res['cert'];
	$now  = time();
	$prot = isset( $res['tls']['protocol'] ) ? (string) $res['tls']['protocol'] : '';
	$prot = str_replace( 'TLSv', 'TLS ', $prot );
	if ( 'TLS 1' === $prot ) {
		$prot = 'TLS 1.0';
	}

	if ( $cert ) {
		$names = ! empty( $cert['san'] ) ? $cert['san'] : array( $cert['cn'] );
		$raw   = array(
			/* translators: %s: Namen */
			sprintf( __( 'Ausgestellt für: %s', 'meit' ), implode( ', ', array_slice( $names, 0, 6 ) ) . ( count( $names ) > 6 ? ' …' : '' ) ),
			/* translators: %s: Aussteller */
			sprintf( __( 'Aussteller: %s', 'meit' ), $cert['issuer'] ),
			/* translators: 1: Datum, 2: Datum */
			sprintf( __( 'Gültig: %1$s bis %2$s', 'meit' ), meit_webcheck_date( $cert['from'] ), meit_webcheck_date( $cert['to'] ) ),
		);
		if ( $cert['bits'] ) {
			$raw[] = trim( $cert['type'] . ' ' . $cert['bits'] . ' Bit' );
		}
		if ( '' !== $prot ) {
			$raw[] = $prot . ( ! empty( $res['tls']['cipher_name'] ) ? ' · ' . $res['tls']['cipher_name'] : '' );
		}
		$it['raw'] = array(
			'label'  => __( 'Zertifikat anzeigen', 'meit' ),
			'name'   => 'https://' . $host . '/',
			'values' => $raw,
		);
	}

	if ( '' !== $res['verify_error'] ) {
		$problem = meit_webcheck_cert_problem( $cert, $host );
		$texts   = array(
			/* translators: %s: Datum */
			'expired' => array( 'bad', __( 'Abgelaufen', 'meit' ), $cert ? sprintf( __( 'Das Zertifikat ist am %s abgelaufen. Besucher sehen eine ganzseitige Warnung, und die meisten verlassen die Seite sofort.', 'meit' ), meit_webcheck_date( $cert['to'] ) ) : '', __( 'Zertifikat beim Webhoster erneuern lassen und die automatische Verlängerung prüfen, damit das nicht wieder passiert.', 'meit' ) ),
			'notyet'  => array( 'bad', __( 'Noch nicht gültig', 'meit' ), __( 'Das Zertifikat gilt erst ab einem späteren Datum. Browser zeigen bis dahin eine Warnung. Oft stimmt die Uhrzeit am Server nicht.', 'meit' ), __( 'Uhrzeit am Server prüfen und das Zertifikat neu ausstellen lassen.', 'meit' ) ),
			/* translators: 1: Namen im Zertifikat, 2: Host */
			'name'    => array( 'bad', __( 'Falscher Name', 'meit' ), $cert ? sprintf( __( 'Das Zertifikat gilt für %1$s, nicht für %2$s. Browser zeigen deshalb eine Warnung.', 'meit' ), implode( ', ', array_slice( ! empty( $cert['san'] ) ? $cert['san'] : array( $cert['cn'] ), 0, 3 ) ), $host ) : '', __( 'Ein Zertifikat ausstellen lassen, das alle Adressen abdeckt: mit und ohne „www.“.', 'meit' ) ),
			'self'    => array( 'bad', __( 'Selbst ausgestellt', 'meit' ), __( 'Das Zertifikat ist selbst ausgestellt und nicht von einer anerkannten Stelle bestätigt. Browser zeigen eine Warnung.', 'meit' ), __( 'Ein Zertifikat einer anerkannten Stelle verwenden, etwa das kostenlose von Let’s Encrypt, das fast jeder Webhoster anbietet.', 'meit' ) ),
			'chain'   => array( 'warn', __( 'Kette prüfen', 'meit' ), __( 'Das Zertifikat selbst passt, ließ sich aber nicht bis zu einer vertrauenswürdigen Stelle zurückverfolgen. Meist fehlt auf dem Server das Zwischenzertifikat. Viele Browser gleichen das aus, manche Geräte und Programme zeigen aber eine Warnung.', 'meit' ), __( 'Beim Webhoster das Zertifikat samt Zwischenzertifikat („Full Chain“) einspielen lassen.', 'meit' ) ),
			'unknown' => array( 'bad', __( 'Ungültig', 'meit' ), __( 'Das Zertifikat wurde nicht als gültig erkannt. Browser zeigen eine Warnung.', 'meit' ), __( 'Beim Webhoster ein gültiges Zertifikat einrichten lassen.', 'meit' ) ),
		);
		$t             = $texts[ $problem ];
		$it['status']  = $t[0];
		$it['label']   = $t[1];
		$it['summary'] = '' !== $t[2] ? $t[2] : $texts['unknown'][2];
		$it['fix']     = $t[3];
		return $it;
	}

	if ( in_array( $prot, array( 'TLS 1.0', 'TLS 1.1' ), true ) ) {
		$it['status'] = 'bad';
		$it['label']  = __( 'Veraltet', 'meit' );
		/* translators: %s: TLS-Version */
		$it['summary'] = sprintf( __( 'Der Server verschlüsselt nur mit %s. Diese Version gilt seit Jahren als unsicher, aktuelle Browser lehnen sie ab.', 'meit' ), $prot );
		$it['fix']     = __( 'Beim Webhoster TLS 1.2 und TLS 1.3 einschalten und die alten Versionen abschalten lassen.', 'meit' );
		return $it;
	}

	$days     = $cert ? (int) floor( ( $cert['to'] - $now ) / DAY_IN_SECONDS ) : 0;
	$lifetime = $cert && $cert['from'] ? (int) round( ( $cert['to'] - $cert['from'] ) / DAY_IN_SECONDS ) : 0;
	$issuer   = $cert && '' !== $cert['issuer'] ? $cert['issuer'] : __( 'einer anerkannten Stelle', 'meit' );

	$it['status'] = 'good';
	$it['label']  = __( 'Gültig', 'meit' );
	if ( $cert ) {
		$it['summary'] = sprintf(
			/* translators: 1: TLS-Version, 2: Aussteller, 3: Datum, 4: Tage */
			_n( 'Die Verbindung ist mit %1$s verschlüsselt. Das Zertifikat von %2$s gilt bis %3$s (noch %4$d Tag).', 'Die Verbindung ist mit %1$s verschlüsselt. Das Zertifikat von %2$s gilt bis %3$s (noch %4$d Tage).', $days, 'meit' ),
			'' !== $prot ? $prot : 'TLS',
			$issuer,
			meit_webcheck_date( $cert['to'] ),
			$days
		);
	} else {
		$it['summary'] = __( 'Die Verbindung ist verschlüsselt und das Zertifikat gültig.', 'meit' );
	}

	if ( $cert && ( $days < 7 || ( $days < 14 && $lifetime > 30 ) ) ) {
		$it['status'] = $days < 7 && $lifetime > 14 ? 'bad' : 'warn';
		$it['label']  = __( 'Läuft bald ab', 'meit' );
		$it['notes'][] = array( 'warn', __( 'Bei automatischer Verlängerung wäre das Zertifikat um diese Zeit meist schon erneuert. Bitte prüfen, ob die Verlängerung läuft. Sonst sehen Besucher bald eine Warnung.', 'meit' ) );
		$it['fix']     = __( 'Beim Webhoster die automatische Verlängerung prüfen oder das Zertifikat jetzt erneuern lassen.', 'meit' );
	}
	if ( $lifetime > 0 && $lifetime <= 100 && 'good' === $it['status'] ) {
		/* translators: %d: Tage */
		$it['notes'][] = array( 'good', sprintf( __( 'Kurze Laufzeit von %d Tagen. Das spricht für eine automatische Verlängerung.', 'meit' ), $lifetime ) );
	} elseif ( $lifetime > 200 ) {
		// Stichtag 15. März 2027 (CA/Browser-Forum): Der Hinweis stellt sich an dem Tag selbst um.
		$short = function_exists( 'meit_stichtag_real_today' ) && meit_stichtag_real_today() >= '2027-03-15';
		$it['notes'][] = array(
			'info',
			$short
				/* translators: %d: Tage */
				? sprintf( __( 'Das Zertifikat hat eine Laufzeit von %d Tagen. Seit 15. März 2027 werden öffentliche Zertifikate höchstens 100 Tage ausgestellt. Die Verlängerung sollte deshalb automatisch laufen.', 'meit' ), $lifetime )
				/* translators: %d: Tage */
				: sprintf( __( 'Das Zertifikat hat eine Laufzeit von %d Tagen. Seit 15. März 2026 werden öffentliche Zertifikate höchstens 200 Tage ausgestellt, ab März 2027 höchstens 100 Tage. Spätestens dann sollte die Verlängerung automatisch laufen.', 'meit' ), $lifetime ),
		);
	}
	if ( $cert && 'RSA' === $cert['type'] && $cert['bits'] && $cert['bits'] < 2048 ) {
		/* translators: %d: Bit */
		$it['notes'][] = array( 'warn', sprintf( __( 'Der Schlüssel hat nur %d Bit. Üblich sind heute mindestens 2048 Bit.', 'meit' ), $cert['bits'] ) );
	}

	// Unverschlüsselt nachgeladene Inhalte und Formulare.
	$body  = (string) $final['body'];
	$mixed = array();
	if ( '' !== $body && preg_match_all( '#<(?:script|img|iframe|audio|video|source|embed)\b[^>]*?\ssrc\s*=\s*["\']?http://([^"\'\s>]+)#i', $body, $m ) ) {
		$mixed = array_merge( $mixed, $m[1] );
	}
	if ( '' !== $body && preg_match_all( '#<link\b(?=[^>]*\brel\s*=\s*["\']?stylesheet)[^>]*\shref\s*=\s*["\']?http://([^"\'\s>]+)#i', $body, $m ) ) {
		$mixed = array_merge( $mixed, $m[1] );
	}
	$mixed = array_values( array_unique( $mixed ) );
	if ( $mixed ) {
		$it['notes'][] = array(
			'warn',
			sprintf(
				/* translators: 1: Anzahl, 2: Beispiel */
				_n( '%1$d Inhalt wird unverschlüsselt über http:// nachgeladen (%2$s). Browser blockieren so etwas oder zeigen das Schloss nicht mehr vollständig an.', '%1$d Inhalte werden unverschlüsselt über http:// nachgeladen (z. B. %2$s). Browser blockieren so etwas oder zeigen das Schloss nicht mehr vollständig an.', count( $mixed ), 'meit' ),
				count( $mixed ),
				mb_strimwidth( 'http://' . $mixed[0], 0, 70, '…' )
			),
		);
		if ( 'good' === $it['status'] ) {
			$it['status'] = 'warn';
			$it['label']  = __( 'Lücken', 'meit' );
		}
	}
	if ( '' !== $body && preg_match( '#<form\b[^>]*\saction\s*=\s*["\']?http://#i', $body ) ) {
		$it['notes'][] = array( 'bad', __( 'Ein Formular schickt seine Eingaben an eine http://-Adresse, also unverschlüsselt.', 'meit' ) );
		if ( 'good' === $it['status'] ) {
			$it['status'] = 'warn';
			$it['label']  = __( 'Lücken', 'meit' );
		}
	}

	// Cookies ohne „Secure“.
	$insecure = 0;
	foreach ( isset( $final['headers']['set-cookie'] ) ? (array) $final['headers']['set-cookie'] : array() as $c ) {
		if ( ! preg_match( '/;\s*secure\s*(;|$)/i', $c ) ) {
			++$insecure;
		}
	}
	if ( $insecure ) {
		$it['notes'][] = array(
			'warn',
			/* translators: %d: Anzahl */
			sprintf( _n( '%d Cookie ohne „Secure“-Kennzeichen: Es könnte auch über eine unverschlüsselte Verbindung mitgeschickt werden.', '%d Cookies ohne „Secure“-Kennzeichen: Sie könnten auch über eine unverschlüsselte Verbindung mitgeschickt werden.', $insecure, 'meit' ), $insecure ),
		);
	}
	if ( ( $mixed || $insecure ) && '' === $it['fix'] ) {
		$it['fix'] = __( 'Alle eingebundenen Adressen auf https:// umstellen (bei WordPress hilft ein Suchen-und-Ersetzen in der Datenbank) und Cookies mit dem Kennzeichen „Secure“ setzen lassen.', 'meit' );
	}
	return $it;
}

/**
 * Weiterleitung von http:// auf https://.
 *
 * @param Meit_Webcheck_Client $c     Client.
 * @param string               $host  Host.
 * @param array                $chain Weiterleitungen über https (Status, Ziel).
 * @param bool                 $down  Unterwegs kommt eine Weiterleitung von https:// zurück auf http://.
 * @param bool                 $plain Besucher landen am Ende auf http://.
 * @return array Prüfpunkt
 */
function meit_webcheck_check_redirect( $c, $host, $chain, $down, $plain = false ) {
	$it = meit_mailcheck_item( 'redirect', __( 'Weiterleitung', 'meit' ), __( 'Landen Besucher automatisch auf der sicheren Seite?', 'meit' ) );

	$cur   = array(
		'scheme' => 'http',
		'host'   => $host,
		'path'   => '/',
	);
	$res   = $c->get( 'http', $host, '/', true );
	$first = $res;
	$to    = null;
	for ( $i = 0; $i < 3 && '' === $res['error'] && in_array( $res['status'], array( 301, 302, 303, 307, 308 ), true ); $i++ ) {
		$next = meit_webcheck_next_url( meit_webcheck_h( $res, 'location' ), $cur );
		if ( ! $next ) {
			break;
		}
		if ( 'https' === $next['scheme'] ) {
			$to = $next;
			break;
		}
		$cur = $next;
		$res = $c->get( 'http', $next['host'], $next['path'], true );
	}

	$snippets = array(
		array( __( 'Apache (.htaccess)', 'meit' ), "RewriteEngine On\nRewriteCond %{HTTPS} !=on\nRewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]" ),
		array( __( 'nginx (Server-Konfiguration)', 'meit' ), "server {\n    listen 80;\n    server_name " . preg_replace( '/^www\./', '', $host ) . ' www.' . preg_replace( '/^www\./', '', $host ) . ";\n    return 301 https://\$host\$request_uri;\n}" ),
	);

	if ( 'connect' === $first['error'] ) {
		$it['status']  = 'good';
		$it['label']   = __( 'Nur HTTPS', 'meit' );
		$it['summary'] = __( 'Unter http:// antwortet die Website gar nicht. Besucher kommen nur verschlüsselt auf die Seite.', 'meit' );
		$it['notes'][] = array( 'info', __( 'Alte Links und Lesezeichen mit http:// führen dann allerdings ins Leere. Eine Weiterleitung auf https:// wäre besucherfreundlicher.', 'meit' ) );
	} elseif ( $to ) {
		$it['status'] = 'good';
		$it['label']  = __( 'Aktiv', 'meit' );
		/* translators: 1: http-Adresse, 2: Ziel */
		$it['summary'] = sprintf( __( 'Wer %1$s aufruft, landet automatisch auf %2$s.', 'meit' ), 'http://' . $host, meit_webcheck_url( $to ) );
		if ( in_array( $first['status'], array( 302, 303, 307 ), true ) ) {
			/* translators: %d: HTTP-Status */
			$it['notes'][] = array( 'info', sprintf( __( 'Die Weiterleitung ist als vorübergehend markiert (%d). Eine dauerhafte Weiterleitung (301 oder 308) ist für Suchmaschinen eindeutiger.', 'meit' ), $first['status'] ) );
		}
	} elseif ( '' === $first['error'] ) {
		$it['status']  = 'warn';
		$it['label']   = __( 'Fehlt', 'meit' );
		$it['summary'] = __( 'Die Website ist auch unverschlüsselt über http:// erreichbar. Wer einen alten Link öffnet oder die Adresse ohne https:// aufruft, surft ungeschützt.', 'meit' );
		$it['fix']     = __( 'Eine dauerhafte Weiterleitung (301) von http:// auf https:// einrichten. Bei vielen Webhostern gibt es dafür einen Schalter wie „HTTPS erzwingen“, sonst genügen ein paar Zeilen:', 'meit' );
		$it['code']    = $snippets;
	} else {
		$it['status']  = 'unknown';
		$it['label']   = __( 'Nicht geprüft', 'meit' );
		$it['summary'] = __( 'Der Aufruf über http:// ließ sich nicht prüfen.', 'meit' );
	}

	foreach ( $chain as $hop ) {
		/* translators: %s: Adresse */
		$it['notes'][] = array( 'good', sprintf( __( 'Weiter zur Hauptadresse: %s', 'meit' ), $hop[1] ) );
	}
	if ( $plain ) {
		// Eine Weiterleitung auf https:// allein würde hier eine Endlosschleife ergeben: zuerst die alte entfernen.
		$it['status']  = 'bad';
		$it['label']   = __( 'Zurück auf http', 'meit' );
		$it['summary'] = __( 'Die sichere Adresse leitet zurück auf http:// weiter. Besucher landen dadurch immer auf der unverschlüsselten Seite.', 'meit' );
		$it['notes']   = array();
		$it['fix']     = __( 'Zuerst die Weiterleitung von https:// auf http:// entfernen lassen. Bei WordPress steht dafür oft noch http:// in den Adressen unter Einstellungen → Allgemein. Erst danach eine dauerhafte Weiterleitung (301) von http:// auf https:// einrichten:', 'meit' );
		$it['code']    = $snippets;
	} elseif ( $down ) {
		$it['notes'][] = array( 'bad', __( 'Die sichere Adresse leitet zurück auf http:// weiter. Damit geht die Verschlüsselung unterwegs wieder verloren.', 'meit' ) );
		if ( 'good' === $it['status'] ) {
			$it['status'] = 'warn';
			$it['label']  = __( 'Lücke', 'meit' );
		}
	}
	return $it;
}

/**
 * HSTS.
 *
 * @param array  $res  Antwort über https.
 * @param string $host Host.
 * @return array Prüfpunkt
 */
function meit_webcheck_check_hsts( $res, $host ) {
	$it  = meit_mailcheck_item( 'hsts', 'HSTS', __( 'Merkt sich der Browser, nur verschlüsselt zu verbinden?', 'meit' ) );
	$val = meit_webcheck_h( $res, 'strict-transport-security' );
	$age = preg_match( '/max-age\s*=\s*"?(\d+)/i', $val, $m ) ? (int) $m[1] : 0;

	$snippets = array(
		array( __( 'Apache (.htaccess)', 'meit' ), "<IfModule mod_headers.c>\n    Header always set Strict-Transport-Security \"max-age=31536000\"\n</IfModule>" ),
		array( __( 'nginx (im HTTPS-Server-Block)', 'meit' ), 'add_header Strict-Transport-Security "max-age=31536000" always;' ),
	);

	if ( '' !== $val ) {
		$it['raw'] = array(
			'label'  => __( 'Kopfzeile anzeigen', 'meit' ),
			'name'   => 'Strict-Transport-Security',
			'values' => array( $val ),
		);
	}

	if ( $age >= 15552000 ) {
		$it['status'] = 'good';
		$it['label']  = __( 'Aktiv', 'meit' );
		$days         = (int) round( $age / DAY_IN_SECONDS );
		/* translators: %d: Tage */
		$span          = $days >= 365 ? ( $days >= 730 ? sprintf( __( '%d Jahre', 'meit' ), (int) floor( $days / 365 ) ) : __( 'ein Jahr', 'meit' ) ) : sprintf( __( '%d Tage', 'meit' ), $days );
		/* translators: %s: Zeitraum */
		$it['summary'] = sprintf( __( 'Der Browser merkt sich für %s, diese Website nur verschlüsselt aufzurufen, auch wenn jemand http:// eintippt oder einen alten Link öffnet.', 'meit' ), $span );
		if ( preg_match( '/includesubdomains/i', $val ) ) {
			$it['notes'][] = array( 'good', __( 'Gilt auch für alle Subdomains (includeSubDomains).', 'meit' ) );
		}
		if ( preg_match( '/preload/i', $val ) ) {
			$it['notes'][] = array( 'good', __( 'Zur Aufnahme in die Preload-Liste der Browser vorgesehen (preload).', 'meit' ) );
		}
	} elseif ( $age > 0 ) {
		$it['status'] = 'warn';
		$it['label']  = __( 'Kurz', 'meit' );
		$days         = max( 0, (int) round( $age / DAY_IN_SECONDS ) );
		if ( $days >= 1 ) {
			/* translators: %d: Tage */
			$span = sprintf( _n( '%d Tag', '%d Tage', $days, 'meit' ), $days );
		} else {
			$span = $age < HOUR_IN_SECONDS ? __( 'wenige Minuten', 'meit' ) : __( 'wenige Stunden', 'meit' );
		}
		/* translators: %s: Zeitraum */
		$it['summary'] = sprintf( __( 'HSTS ist eingeschaltet, gilt aber nur %s. Empfohlen sind mindestens sechs Monate, besser ein Jahr.', 'meit' ), $span );
		$it['fix']     = __( 'Den Wert „max-age“ auf 31536000 (ein Jahr) erhöhen.', 'meit' );
	} else {
		$it['status']  = 'warn';
		$it['label']   = '' !== $val ? __( 'Aus', 'meit' ) : __( 'Fehlt', 'meit' );
		$it['summary'] = __( 'Die Website sagt dem Browser nicht, dass sie nur verschlüsselt aufgerufen werden soll. Mit HSTS (Strict-Transport-Security) merkt er sich das und schützt Besucher etwa im offenen WLAN vor umgeleiteten Verbindungen.', 'meit' );
		$it['fix']     = __( 'Erst einschalten, wenn die ganze Website zuverlässig über https:// läuft. „includeSubDomains“ nur ergänzen, wenn auch alle Subdomains ein gültiges Zertifikat haben.', 'meit' );
		$it['code']    = $snippets;
	}
	return $it;
}

/**
 * Schutz-Header.
 *
 * @param array $res Antwort.
 * @return array Prüfpunkt, zusätzlich 'score'
 */
function meit_webcheck_check_headers( $res ) {
	$it  = meit_mailcheck_item( 'headers', __( 'Schutz-Header', 'meit' ), __( 'Schützt die Website Besucher vor Tricks im Browser?', 'meit' ) );
	$csp = meit_webcheck_h( $res, 'content-security-policy' );
	$xfo = strtolower( meit_webcheck_h( $res, 'x-frame-options' ) );
	$ref = strtolower( meit_webcheck_h( $res, 'referrer-policy' ) );

	$checks = array(
		'nosniff' => array(
			'ok'      => 'nosniff' === strtolower( trim( meit_webcheck_h( $res, 'x-content-type-options' ) ) ),
			'good'    => __( 'X-Content-Type-Options: Der Browser führt keine Dateien aus, die sich als etwas anderes ausgeben.', 'meit' ),
			'missing' => __( 'X-Content-Type-Options fehlt: Browser könnten getarnte Dateien als Skript ausführen.', 'meit' ),
			'apache'  => 'Header always set X-Content-Type-Options "nosniff"',
			'nginx'   => 'add_header X-Content-Type-Options "nosniff" always;',
		),
		'frame'   => array(
			'ok'      => in_array( trim( $xfo ), array( 'deny', 'sameorigin' ), true ) || (bool) preg_match( '/frame-ancestors/i', $csp ),
			'good'    => __( 'Schutz vor Einbetten (X-Frame-Options oder frame-ancestors): Fremde Seiten können Ihre Website nicht unsichtbar einbetten.', 'meit' ),
			'missing' => __( 'Schutz vor Einbetten fehlt: Fremde Seiten könnten Ihre Website unsichtbar einbetten und Klicks abfangen (Clickjacking).', 'meit' ),
			'apache'  => 'Header always set X-Frame-Options "SAMEORIGIN"',
			'nginx'   => 'add_header X-Frame-Options "SAMEORIGIN" always;',
		),
		'referrer' => array(
			'ok'      => '' !== $ref && false === strpos( $ref, 'unsafe-url' ),
			'good'    => __( 'Referrer-Policy: Beim Klick auf fremde Links wird nicht die ganze Adresse weitergegeben.', 'meit' ),
			'missing' => __( 'Referrer-Policy fehlt: Wie viel von der Adresse an fremde Seiten weitergegeben wird, entscheidet dann allein der Browser.', 'meit' ),
			'apache'  => 'Header always set Referrer-Policy "strict-origin-when-cross-origin"',
			'nginx'   => 'add_header Referrer-Policy "strict-origin-when-cross-origin" always;',
		),
		'csp'     => array(
			'ok'      => '' !== $csp,
			'good'    => __( 'Content-Security-Policy: Die Website legt fest, woher Skripte geladen werden dürfen. Das bremst eingeschleusten Schadcode.', 'meit' ),
			'missing' => '' !== meit_webcheck_h( $res, 'content-security-policy-report-only' )
				? __( 'Content-Security-Policy nur im Testmodus (Report-Only): Sie meldet Verstöße, blockiert aber noch nichts.', 'meit' )
				: __( 'Content-Security-Policy fehlt: Eingeschleuster Schadcode (Cross-Site-Scripting) würde nicht zusätzlich gebremst. Sie muss zur Website passen und wird am besten mit der Webagentur eingerichtet.', 'meit' ),
			'apache'  => '',
			'nginx'   => '',
		),
		'perms'   => array(
			'ok'      => '' !== meit_webcheck_h( $res, 'permissions-policy' ),
			'good'    => __( 'Permissions-Policy: Die Website legt fest, welche Browser-Funktionen wie Kamera, Mikrofon oder Standort genutzt werden dürfen.', 'meit' ),
			'missing' => __( 'Permissions-Policy fehlt: Es ist nicht festgelegt, welche Browser-Funktionen wie Kamera, Mikrofon oder Standort die Website und eingebundene Inhalte nutzen dürfen.', 'meit' ),
			'apache'  => 'Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"',
			'nginx'   => 'add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;',
		),
	);

	$score  = 0;
	$apache = array();
	$nginx  = array();
	foreach ( $checks as $chk ) {
		if ( $chk['ok'] ) {
			++$score;
			$it['notes'][] = array( 'good', $chk['good'] );
		} else {
			$it['notes'][] = array( 'warn', $chk['missing'] );
			if ( '' !== $chk['apache'] ) {
				$apache[] = '    ' . $chk['apache'];
				$nginx[]  = $chk['nginx'];
			}
		}
	}
	$it['score'] = $score;
	/* translators: %d: Anzahl */
	$it['label']   = sprintf( __( '%d von 5', 'meit' ), $score );
	$it['status']  = $score >= 4 ? 'good' : 'warn';
	$it['summary'] = $score >= 4
		/* translators: %d: Anzahl */
		? sprintf( __( '%d von 5 empfohlenen Schutz-Headern sind gesetzt. Der Browser bekommt klare Regeln, was er auf dieser Website darf.', 'meit' ), $score )
		: ( 0 === $score
			? __( 'Keiner der fünf empfohlenen Schutz-Header ist gesetzt. Das ist bei kleineren Websites häufig und mit ein paar Zeilen behoben.', 'meit' )
			/* translators: %d: Anzahl */
			: sprintf( __( 'Nur %d von 5 empfohlenen Schutz-Headern sind gesetzt. Die fehlenden sind meist mit ein paar Zeilen ergänzt.', 'meit' ), $score ) );

	if ( $apache ) {
		$it['fix']  = __( 'Die fehlenden Header in der Server-Einstellung ergänzen: bei Apache in der .htaccess, bei nginx in der Server-Konfiguration, bei manchen Webhostern und bei Cloudflare auch im Kundenmenü. Danach die Website einmal durchklicken, ob alles funktioniert.', 'meit' );
		$it['code'] = array(
			array( __( 'Apache (.htaccess)', 'meit' ), "<IfModule mod_headers.c>\n" . implode( "\n", $apache ) . "\n</IfModule>" ),
			array( __( 'nginx (Server-Konfiguration)', 'meit' ), implode( "\n", $nginx ) ),
		);
	} elseif ( ! $checks['csp']['ok'] ) {
		$it['fix'] = __( 'Eine Content-Security-Policy am besten zuerst als „Content-Security-Policy-Report-Only“ einführen, die Meldungen auswerten und dann scharf schalten.', 'meit' );
	}

	$shown = array();
	foreach ( array( 'strict-transport-security', 'content-security-policy', 'content-security-policy-report-only', 'x-frame-options', 'x-content-type-options', 'referrer-policy', 'permissions-policy', 'server', 'x-powered-by' ) as $h ) {
		$v = meit_webcheck_h( $res, $h );
		if ( '' !== $v ) {
			$shown[] = $h . ': ' . $v;
		}
	}
	if ( $shown ) {
		$it['raw'] = array(
			'label'  => __( 'Empfangene Kopfzeilen anzeigen', 'meit' ),
			/* translators: %d: HTTP-Status */
			'name'   => sprintf( __( 'Antwort HTTP %d', 'meit' ), (int) $res['status'] ),
			'values' => $shown,
		);
	}
	return $it;
}

/**
 * Sichtbare Software-Versionen.
 *
 * @param array $res Antwort.
 * @return array Prüfpunkt
 */
function meit_webcheck_check_software( $res ) {
	$it   = meit_mailcheck_item( 'software', __( 'Software', 'meit' ), __( 'Verrät die Website veraltete Software?', 'meit' ) );
	$worst = 'good';
	$rank  = array(
		'good' => 0,
		'info' => 0,
		'warn' => 1,
		'bad'  => 2,
	);
	$add  = function ( $type, $text ) use ( &$it, &$worst, $rank ) {
		$it['notes'][] = array( $type, $text );
		if ( $rank[ $type ] > $rank[ $worst ] ) {
			$worst = $type;
		}
	};
	$now  = time();

	// PHP.
	foreach ( array( meit_webcheck_h( $res, 'x-powered-by' ), meit_webcheck_h( $res, 'server' ) ) as $src ) {
		if ( preg_match( '#PHP/(\d+)\.(\d+)(?:\.(\d+))?#i', $src, $m ) ) {
			$ver  = $m[1] . '.' . $m[2];
			$full = $ver . ( isset( $m[3] ) && '' !== $m[3] ? '.' . $m[3] : '' );
			$eol  = meit_webcheck_php_eol();
			$end  = isset( $eol[ $ver ] ) ? strtotime( $eol[ $ver ] . ' 23:59:59 UTC' ) : ( version_compare( $ver, '5.6', '<' ) ? 1 : 0 );
			if ( $end && $end < $now ) {
				/* translators: 1: Version, 2: Datum */
				$add( 'bad', $end > 1 ? sprintf( __( 'PHP %1$s: Für diese Version gibt es seit %2$s keine Sicherheitsupdates mehr.', 'meit' ), $full, meit_webcheck_date( $end ) ) : sprintf( __( 'PHP %s: Diese Version bekommt seit vielen Jahren keine Sicherheitsupdates mehr.', 'meit' ), $full ) );
			} elseif ( $end && $end - $now < 90 * DAY_IN_SECONDS ) {
				/* translators: 1: Version, 2: Datum */
				$add( 'warn', sprintf( __( 'PHP %1$s: Sicherheitsupdates gibt es nur noch bis %2$s. Jetzt das Update auf eine neuere Version planen.', 'meit' ), $full, meit_webcheck_date( $end ) ) );
			} else {
				/* translators: %s: Version */
				$add( 'warn', sprintf( __( 'Die PHP-Version %s ist öffentlich sichtbar (X-Powered-By). Das erspart Angreifern die Suche nach passenden Lücken.', 'meit' ), $full ) );
			}
			break;
		}
	}

	// Webserver.
	$server = meit_webcheck_h( $res, 'server' );
	if ( preg_match( '#Apache/2\.2(?:\.\d+)?#i', $server, $m ) ) {
		/* translators: %s: Server */
		$add( 'bad', sprintf( __( 'Der Webserver meldet %s. Apache 2.2 bekommt seit 2017 keine Updates mehr.', 'meit' ), $m[0] ) );
	} elseif ( preg_match( '#Microsoft-IIS/(\d+)\.(\d+)#i', $server, $m ) && (int) $m[1] < 10 ) {
		/* translators: %s: Server */
		$add( 'bad', sprintf( __( 'Der Webserver meldet %s. Das läuft auf Windows Server 2012 R2 oder älter. Dafür gibt es keine regulären Sicherheitsupdates mehr.', 'meit' ), $m[0] ) );
	} elseif ( preg_match( '#^[^\s/]+/\d+(?:\.\d+)+#', $server, $m ) && ! preg_match( '#^PHP/#i', $server ) ) {
		/* translators: %s: Server */
		$add( 'warn', sprintf( __( 'Der Webserver nennt seine Version: %s. Das erspart Angreifern die Suche nach passenden Lücken.', 'meit' ), $server ) );
	}
	$asp = meit_webcheck_h( $res, 'x-aspnet-version' );
	if ( '' !== $asp ) {
		/* translators: %s: Version */
		$add( 'warn', sprintf( __( 'Die ASP.NET-Version %s ist öffentlich sichtbar.', 'meit' ), $asp ) );
	}

	// Seitenbaukasten (meta generator).
	$gens = array();
	if ( preg_match_all( '#<meta\b[^>]*>#i', (string) $res['body'], $metas ) ) {
		foreach ( $metas[0] as $tag ) {
			if ( preg_match( '#\bname\s*=\s*["\']?generator\b#i', $tag ) && preg_match( '#\bcontent\s*=\s*(["\'])(.*?)\1#i', $tag, $c ) ) {
				$gens[] = trim( html_entity_decode( $c[2], ENT_QUOTES, 'UTF-8' ) );
			}
		}
	}
	$gens = array_slice( array_values( array_unique( array_filter( $gens ) ) ), 0, 4 );
	foreach ( $gens as $g ) {
		$g = mb_strimwidth( $g, 0, 80, '…' );
		if ( preg_match( '#^WordPress\s+(\d+\.\d+(?:\.\d+)?)#i', $g, $m ) ) {
			/* translators: %s: Version */
			$add( 'info', sprintf( __( 'Im Quelltext steht die WordPress-Version %s. Wichtiger als das Verstecken ist, dass WordPress, Plugins und Theme laufend aktualisiert werden.', 'meit' ), $m[1] ) );
		} else {
			/* translators: %s: Angabe */
			$add( 'info', sprintf( __( 'Im Quelltext steht „%s“.', 'meit' ), $g ) );
		}
	}

	$it['status'] = $worst;
	if ( 'bad' === $worst ) {
		$it['label']   = __( 'Veraltet', 'meit' );
		$it['summary'] = __( 'Die Website meldet Software, für die es keine Sicherheitsupdates mehr gibt. Bekannte Lücken bleiben damit offen. Das sollte rasch aktualisiert werden.', 'meit' );
	} elseif ( 'warn' === $worst ) {
		$it['label']   = __( 'Version sichtbar', 'meit' );
		$it['summary'] = __( 'Die Website verrät Versionsnummern ihrer Software. Das ist keine Lücke an sich, erspart Angreifern aber die Suche.', 'meit' );
	} else {
		$it['label']   = __( 'Unauffällig', 'meit' );
		$it['summary'] = $gens
			? __( 'Webserver und PHP halten sich mit Versionsangaben bedeckt. Nur der Seitenbaukasten ist im Quelltext erkennbar. Das ist üblich.', 'meit' )
			: __( 'Webserver, PHP und Seitenbaukasten halten sich mit Versionsangaben bedeckt.', 'meit' );
	}
	if ( 'bad' === $worst ) {
		$it['fix'] = __( 'Veraltete Software beim Webhoster aktualisieren lassen. Die PHP-Version lässt sich meist im Kundenmenü umstellen. Danach die Versionsangaben abschalten: bei PHP mit „expose_php = Off“, bei Apache mit „ServerTokens Prod“, bei nginx mit „server_tokens off;“.', 'meit' );
	} elseif ( 'warn' === $worst ) {
		$it['fix'] = __( 'Versionsangaben abschalten. Meist kann das der Webhoster: bei PHP mit „expose_php = Off“, bei Apache mit „ServerTokens Prod“, bei nginx mit „server_tokens off;“.', 'meit' );
	}
	return $it;
}

/**
 * security.txt (RFC 9116).
 *
 * @param Meit_Webcheck_Client $c    Client.
 * @param string               $host Host.
 * @return array Prüfpunkt
 */
function meit_webcheck_check_securitytxt( $c, $host ) {
	$it  = meit_mailcheck_item( 'securitytxt', 'security.txt', __( 'Wissen Finder, wem sie eine Lücke melden können?', 'meit' ) );
	$res = $c->get( 'https', $host, '/.well-known/security.txt' );
	$ok  = '' === $res['error'] && 200 === $res['status']
		&& false !== stripos( meit_webcheck_h( $res, 'content-type' ), 'text/plain' )
		&& preg_match( '/^\s*contact\s*:/mi', (string) $res['body'] );

	if ( $ok ) {
		$it['status']  = 'good';
		$it['label']   = __( 'Vorhanden', 'meit' );
		$it['summary'] = __( 'Unter /.well-known/security.txt steht, an wen man Hinweise auf Sicherheitslücken schicken kann.', 'meit' );
		if ( preg_match( '/^\s*expires\s*:\s*(.+)$/mi', (string) $res['body'], $m ) ) {
			$ts = strtotime( trim( $m[1] ) );
			if ( $ts && $ts < time() ) {
				$it['status']  = 'warn';
				$it['label']   = __( 'Abgelaufen', 'meit' );
				$it['notes'][] = array( 'warn', __( 'Das Ablaufdatum (Expires) ist überschritten. Bitte die Datei prüfen und das Datum erneuern.', 'meit' ) );
			}
		}
		$lines = array_slice( array_filter( array_map( 'trim', preg_split( '/\r?\n/', mb_substr( (string) $res['body'], 0, 2000 ) ) ) ), 0, 8 );
		$it['raw'] = array(
			'label'  => __( 'Datei anzeigen', 'meit' ),
			'name'   => 'https://' . $host . '/.well-known/security.txt',
			'values' => $lines,
		);
		return $it;
	}

	$base          = preg_replace( '/^www\./', '', $host );
	$it['status']  = 'info';
	$it['label']   = __( 'Nicht vorhanden', 'meit' );
	$it['summary'] = __( 'Es gibt keine security.txt. Sie ist freiwillig, sagt aber, wohin Hinweise auf Sicherheitslücken gehen sollen, statt ins Leere oder an die allgemeine Adresse.', 'meit' );
	$it['fix']     = __( 'Eine Textdatei unter /.well-known/security.txt anlegen (RFC 9116). Das Ablaufdatum höchstens ein Jahr in die Zukunft setzen und rechtzeitig erneuern.', 'meit' );
	$it['code']    = array(
		array( '/.well-known/security.txt', 'Contact: mailto:security@' . $base . "\nExpires: " . gmdate( 'Y-m-d', time() + 360 * DAY_IN_SECONDS ) . "T23:00:00.000Z\nPreferred-Languages: de, en" ),
	);
	return $it;
}

/* ---------- Ablauf ---------- */

/**
 * Website prüfen.
 *
 * @param string $host Host (bereits geprüft).
 * @return array Ergebnis wie beim E-Mail-Check (domain, grade, items, notes) plus url.
 */
function meit_webcheck_run( $host ) {
	$c = new Meit_Webcheck_Client();
	$r = array(
		'domain' => $host,
		'grade'  => 'unknown',
		'mode'   => 'web',
		'items'  => array(),
		'notes'  => array(),
		'url'    => '',
	);

	// Welche Adressen gibt es? Wie eingegeben, dazu mit bzw. ohne „www.“.
	$cands   = 0 === strpos( $host, 'www.' ) ? array( $host, substr( $host, 4 ) ) : array( $host, 'www.' . $host );
	$hosts   = array();
	$blocked = false;
	foreach ( $cands as $h ) {
		$dns = meit_webcheck_resolve( $h );
		if ( $dns['ips'] ) {
			$hosts[] = $h;
		} elseif ( $dns['blocked'] ) {
			$blocked = true;
		}
	}
	if ( ! $hosts ) {
		$r['grade'] = $blocked ? 'blocked' : 'missing';
		return $r;
	}

	// HTTPS.
	$https = null;
	$base  = $hosts[0];
	$tls_e = null;
	foreach ( $hosts as $h ) {
		$res = $c->get( 'https', $h, '/' );
		if ( '' === $res['error'] ) {
			$https = $res;
			$base  = $h;
			break;
		}
		if ( 'tls' === $res['error'] && ! $tls_e ) {
			$tls_e = $res;
			$base  = $h;
		}
	}

	if ( ! $https ) {
		// Gibt es die Website wenigstens über http://?
		$plain = null;
		foreach ( $hosts as $h ) {
			$res = $c->get( 'http', $h, '/' );
			if ( '' === $res['error'] ) {
				$plain = $res;
				$base  = $tls_e ? $base : $h;
				break;
			}
		}
		if ( ! $plain && ! $tls_e ) {
			$r['grade'] = 'error';
			return $r;
		}
		$r['domain'] = $base;
		$r['url']    = 'http://' . $base . '/';
		$page        = $plain ? $plain : array(
			'status'  => 0,
			'headers' => array(),
			'body'    => '',
		);
		$r['items'][] = meit_webcheck_check_tls( $tls_e, $base, $page );
		if ( $plain ) {
			$r['items'][] = meit_webcheck_check_headers( $plain );
			$r['items'][] = meit_webcheck_check_software( $plain );
		}
		$r['grade'] = 'bad';
		return $r;
	}

	// Weiterleitungen über https folgen (z. B. firma.at → www.firma.at).
	$cur   = array(
		'scheme' => 'https',
		'host'   => $base,
		'path'   => '/',
	);
	$first = $https;
	$final = $https;
	$chain = array();
	$down  = false;
	$last  = $https; // Letzte Antwort über https.
	$tls_r = $first;
	$tls_h = $base;
	for ( $i = 0; $i < 4 && in_array( $final['status'], array( 301, 302, 303, 307, 308 ), true ); $i++ ) {
		$next = meit_webcheck_next_url( meit_webcheck_h( $final, 'location' ), $cur );
		if ( ! $next ) {
			break;
		}
		if ( 'http' === $next['scheme'] ) {
			// Zurück auf http://: der Spur folgen, denn für Besucher zählt die Seite, auf der sie landen.
			$down = true;
			$cur  = $next;
			$res  = $c->get( 'http', $next['host'], $next['path'] );
			if ( '' !== $res['error'] ) {
				break;
			}
			$final = $res;
			continue;
		}
		$res = $c->get( 'https', $next['host'], $next['path'] );
		if ( '' !== $res['error'] ) {
			break;
		}
		$last = $res;
		if ( $next['host'] !== $cur['host'] ) {
			$chain[] = array( $final['status'], meit_webcheck_url( $next ) );
			if ( '' !== $res['verify_error'] && '' === $tls_r['verify_error'] ) {
				$tls_r = $res;
				$tls_h = $next['host'];
			}
		}
		$cur   = $next;
		$final = $res;
	}
	$r['domain'] = $base;
	$r['url']    = meit_webcheck_url( $cur );

	$plain    = 'http' === $cur['scheme'];
	$tls      = meit_webcheck_check_tls( $tls_r, $tls_h, $last );
	$redirect = meit_webcheck_check_redirect( $c, $base, $chain, $down, $plain );
	$hsts     = ! $plain && '' === $final['verify_error'] ? meit_webcheck_check_hsts( $final, $cur['host'] ) : null;
	$headers  = meit_webcheck_check_headers( $final );
	$software = meit_webcheck_check_software( $final );
	$sectxt   = meit_webcheck_check_securitytxt( $c, $cur['host'] );

	if ( $plain && 'good' === $tls['status'] ) {
		$tls['status']  = 'warn';
		$tls['label']   = __( 'Ungenutzt', 'meit' );
		$tls['summary'] = __( 'Ein gültiges Zertifikat ist eingerichtet, es nützt aber nichts: Die Website leitet von https:// zurück auf http:// weiter.', 'meit' );
	}

	$r['items'] = array_values( array_filter( array( $tls, $redirect, $hsts, $headers, $software, $sectxt ) ) );

	if ( $plain || 'bad' === $tls['status'] || 'bad' === $software['status'] ) {
		$r['grade'] = 'bad';
	} elseif ( 'good' === $tls['status'] && 'good' === $redirect['status'] && $hsts && 'good' === $hsts['status'] && $headers['score'] >= 3 ) {
		$r['grade'] = 'good';
	} else {
		$r['grade'] = 'warn';
	}

	if ( $final['status'] >= 400 ) {
		/* translators: %d: HTTP-Status */
		$r['notes'][] = sprintf( __( 'Die Startseite hat mit dem Fehlercode %d geantwortet. Manche Websites sperren automatische Abrufe. Kopfzeilen und Software-Angaben können dann von der normalen Seite abweichen.', 'meit' ), (int) $final['status'] );
	}
	if ( $c->exhausted ) {
		$r['notes'][] = __( 'Nicht alles konnte im Zeitrahmen geprüft werden. Das Ergebnis kann unvollständig sein.', 'meit' );
	}
	return $r;
}

/* ---------- Anzeige ---------- */

/**
 * Texte für die gemeinsame Ergebnis-Anzeige.
 *
 * @return array Argumente für meit_mailcheck_render_result()
 */
function meit_webcheck_render_args() {
	return array(
		'verdicts'  => array(
			'good' => array( __( 'Gut abgesichert', 'meit' ), __( 'Die Website verbindet verschlüsselt, schickt Besucher zuverlässig auf HTTPS und setzt die wichtigsten Schutz-Header. So sieht eine gepflegte Website aus.', 'meit' ), 'shield' ),
			'warn' => array( __( 'Solide, mit Lücken', 'meit' ), __( 'Die Verbindung ist verschlüsselt, aber einige Schutzmaßnahmen fehlen noch. Das meiste ist mit ein paar Zeilen in der Server-Einstellung erledigt.', 'meit' ), 'shield-alert' ),
			'bad'  => array( __( 'Handlungsbedarf', 'meit' ), __( 'Hier ist etwas nicht in Ordnung: Die Verbindung ist nicht sicher, Besucher bekommen eine Warnung oder die Website meldet Software ohne Sicherheitsupdates. Die Details stehen unten.', 'meit' ), 'alert' ),
		),
		'empty'     => array(
			/* translators: %s: Domain */
			'missing' => array( __( 'Keine Website gefunden', 'meit' ), __( 'Unter %s ist keine Website eingetragen, auch nicht mit „www.“ davor. Bitte prüfen Sie die Schreibweise, zum Beispiel firma.at statt firma.com.', 'meit' ) ),
			/* translators: %s: Domain */
			'blocked' => array( __( 'Adresse nicht prüfbar', 'meit' ), __( '%s zeigt auf eine interne oder reservierte Adresse. Solche Ziele prüft der Check aus Sicherheitsgründen nicht.', 'meit' ) ),
			/* translators: %s: Domain */
			'error'   => array( __( 'Keine Antwort', 'meit' ), __( 'Die Website unter %s hat nicht geantwortet. Vielleicht ist sie gerade nicht erreichbar oder sperrt automatische Abrufe. Bitte später noch einmal versuchen.', 'meit' ) ),
		),
		'cta_texts' => array(
			'good'  => array(
				__( 'Gut gemacht. Und hinter der Website?', 'meit' ),
				__( 'Die Website ist nur ein Teil. Wir prüfen auch E-Mail, Microsoft 365, Firewall und Backup.', 'meit' ),
				__( 'Sicherheit besprechen', 'meit' ),
			),
			'other' => array(
				__( 'Sollen wir das für Sie in Ordnung bringen?', 'meit' ),
				__( 'Wir sehen uns das Ergebnis mit Ihnen an und stimmen die Änderungen mit Ihrem Webhoster oder Ihrer Webagentur ab.', 'meit' ),
				__( 'Hilfe anfragen', 'meit' ),
			),
		),
		'lights'    => array( 'tls', 'headers', 'software' ),
		'info_icon' => 'globe',
	);
}

/**
 * Prüfung mit Begrenzung (für REST und Formular ohne JavaScript).
 *
 * @param string $input Eingabe.
 * @param array  $args  Anzeige (level, cta).
 * @return array [ 'ok' => bool, 'status' => HTTP-Code, 'html' => …, 'grade' => … ]
 */
function meit_webcheck_handle( $input, $args = array() ) {
	if ( ! function_exists( 'stream_socket_client' ) || ! function_exists( 'openssl_x509_parse' ) ) {
		if ( ! has_filter( 'meit_webcheck_fetch' ) ) {
			return array(
				'ok'     => false,
				'status' => 503,
				'html'   => meit_mailcheck_render_message( __( 'Der Website-Check ist auf diesem Server gerade nicht verfügbar. Rufen Sie uns gerne an, wir sehen uns Ihre Website an.', 'meit' ) ),
			);
		}
	}
	$host = meit_webcheck_normalize( $input );
	if ( '' === $host ) {
		return array(
			'ok'     => false,
			'status' => 400,
			'html'   => meit_mailcheck_render_message( __( 'Bitte geben Sie die Adresse Ihrer Website ein, zum Beispiel firma.at oder www.firma.at.', 'meit' ) ),
		);
	}
	$limits = (array) apply_filters(
		'meit_webcheck_limits',
		array(
			'hour' => 10,
			'day'  => 500,
		)
	);
	if ( ! meit_rate_hit( 'webcheck-' . gmdate( 'YmdH' ), (int) $limits['hour'], HOUR_IN_SECONDS ) || ! meit_rate_hit( 'webcheck-all-' . gmdate( 'Ymd' ), (int) $limits['day'], DAY_IN_SECONDS, false ) ) {
		return array(
			'ok'     => false,
			'status' => 429,
			'html'   => meit_mailcheck_render_message( __( 'Für den Moment sind genug Prüfungen gelaufen. Bitte versuchen Sie es in einer Stunde noch einmal, oder rufen Sie uns an.', 'meit' ) ),
		);
	}
	$result = meit_webcheck_run( $host );
	return array(
		'ok'     => true,
		'status' => 200,
		'domain' => $result['domain'],
		'grade'  => $result['grade'],
		'html'   => meit_mailcheck_render_result( $result, array_merge( meit_webcheck_render_args(), $args ) ),
	);
}

/* ---------- Block ---------- */

/**
 * Block „Website-Check“ ausgeben.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_webcheck( $a ) {
	static $count = 0;
	++$count;
	$a   = wp_parse_args(
		(array) $a,
		array(
			'title' => 'Wie sicher ist Ihre Website eingerichtet?',
			'intro' => 'Geben Sie die Adresse Ihrer Website ein. Der Check ruft die Startseite ab wie ein Browser und prüft Verschlüsselung, Zertifikat, Weiterleitung und Schutz-Header. Das Ergebnis wird in einfachen Worten erklärt.',
			'level' => 2,
			'cta'   => true,
		)
	);
	$tag = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$uid = wp_unique_id( 'meitwc-' );

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-mailcheck' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	// Ohne JavaScript: Formular schickt ?webcheck=… – Ergebnis gleich mit der Seite (nur im ersten Block).
	$value  = '';
	$result = '';
	if ( 1 === $count && isset( $_GET['webcheck'] ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$value = sanitize_text_field( wp_unslash( $_GET['webcheck'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		// Von einer fremden Seite hierher geschickt: Adresse nur vorausfüllen, die Prüfung startet der Besucher selbst.
		if ( meit_same_site_request() ) {
			$res    = meit_webcheck_handle(
				$value,
				array(
					'level' => $a['level'],
					'cta'   => $a['cta'],
				)
			);
			$result = $res['html'];
		}
	}
	$action = is_singular() ? get_permalink() : home_url( '/' );

	ob_start();
	?>
	<div class="meit-mc__head">
		<p class="meit-mc__eyebrow"><?php echo meit_icon( 'globe' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Website-Sicherheits-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-mc__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-mc__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<form class="meit-mc__form" method="get" action="<?php echo esc_url( $action ); ?>#<?php echo esc_attr( $uid ); ?>-out" data-mc-form novalidate>
		<label class="meit-mc__label" for="<?php echo esc_attr( $uid ); ?>-in"><?php esc_html_e( 'Adresse Ihrer Website', 'meit' ); ?></label>
		<div class="meit-mc__field">
			<span class="meit-mc__at meit-mc__at--icon" aria-hidden="true"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<input id="<?php echo esc_attr( $uid ); ?>-in" name="webcheck" type="text" inputmode="url" autocomplete="url" autocapitalize="none" spellcheck="false" enterkeyhint="go" maxlength="254" required placeholder="<?php esc_attr_e( 'firma.at', 'meit' ); ?>" value="<?php echo esc_attr( $value ); ?>" data-mc-input aria-describedby="<?php echo esc_attr( $uid ); ?>-privacy">
			<button type="submit" class="btn meit-mc__go" data-mc-go><span><?php esc_html_e( 'Prüfen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<p class="meit-mc__privacy" id="<?php echo esc_attr( $uid ); ?>-privacy"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Abgerufen werden nur die Startseite und die öffentliche Datei security.txt, so wie bei jedem Besuch. Es werden keine Lücken ausprobiert und nichts gespeichert.', 'meit' ); ?></span></p>
	</form>

	<div class="meit-mc__progress" data-mc-progress hidden aria-hidden="true">
		<span class="meit-mc__scan"></span>
		<ol>
			<li><?php esc_html_e( 'Verbindung', 'meit' ); ?></li>
			<li><?php esc_html_e( 'Zertifikat', 'meit' ); ?></li>
			<li><?php esc_html_e( 'Weiterleitung', 'meit' ); ?></li>
			<li><?php esc_html_e( 'Schutz-Header', 'meit' ); ?></li>
		</ol>
	</div>
	<p class="screen-reader-text" role="status" aria-live="polite" data-mc-live></p>
	<div class="meit-mc__out" id="<?php echo esc_attr( $uid ); ?>-out" data-mc-out><?php echo $result; // phpcs:ignore WordPress.Security.EscapeOutput -- in meit_mailcheck_render_result() maskiert ?></div>

	<div class="meit-mc__explain"<?php echo '' !== $result ? ' hidden' : ''; ?> data-mc-explain>
		<div>
			<p class="meit-mc__explain-name">HTTPS</p>
			<p><?php esc_html_e( 'Das Schloss: Ist die Verbindung verschlüsselt und das Zertifikat gültig und rechtzeitig verlängert?', 'meit' ); ?></p>
		</div>
		<div>
			<p class="meit-mc__explain-name"><?php esc_html_e( 'Schutz-Header', 'meit' ); ?></p>
			<p><?php esc_html_e( 'Die Hausregeln: Was darf der Browser auf Ihrer Website und was nicht?', 'meit' ); ?></p>
		</div>
		<div>
			<p class="meit-mc__explain-name"><?php esc_html_e( 'Software', 'meit' ); ?></p>
			<p><?php esc_html_e( 'Der Wartungsstand: Verrät die Website veraltete Versionen, für die es keine Updates mehr gibt?', 'meit' ); ?></p>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-mc meit-mc--web' ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-mc meit-mc--web"';
	}
	$labels = array(
		'empty'  => __( 'Bitte geben Sie eine Adresse wie firma.at ein.', 'meit' ),
		'busy'   => __( 'Prüfe die Website …', 'meit' ),
		/* translators: %s: Ergebnis */
		'done'   => __( 'Prüfung fertig: %s', 'meit' ),
		'failed' => __( 'Die Prüfung hat nicht geklappt. Bitte versuchen Sie es noch einmal.', 'meit' ),
		'copy'   => __( 'Kopieren', 'meit' ),
		'copied' => __( 'Kopiert', 'meit' ),
	);
	return '<div ' . $attrs . ' data-meit-webcheck data-mc-rest="' . esc_url( rest_url( 'meit/v1/webcheck' ) ) . '" data-mc-level="' . (int) $a['level'] . '" data-mc-cta="' . ( $a['cta'] ? '1' : '0' ) . '" data-mc-labels="' . esc_attr( wp_json_encode( $labels ) ) . '">' . $html . '</div>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/webcheck',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie sicher ist Ihre Website eingerichtet?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Geben Sie die Adresse Ihrer Website ein. Der Check ruft die Startseite ab wie ein Browser und prüft Verschlüsselung, Zertifikat, Weiterleitung und Schutz-Header. Das Ergebnis wird in einfachen Worten erklärt.',
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
					'cta'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_webcheck',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/webcheck';
		return $blocks;
	}
);

/* ---------- REST ---------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meit/v1',
			'/webcheck',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'domain' => array(
						'type'     => 'string',
						'required' => true,
					),
					'level'  => array(
						'type'    => 'integer',
						'default' => 2,
					),
					'cta'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					if ( ! meit_same_origin( $request ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 403 );
					}
					$res      = meit_webcheck_handle(
						meit_scalar( $request->get_param( 'domain' ) ),
						array(
							'level' => 3 === (int) $request->get_param( 'level' ) ? 3 : 2,
							'cta'   => (bool) $request->get_param( 'cta' ),
						)
					);
					$response = new WP_REST_Response( $res, $res['status'] );
					$response->header( 'Cache-Control', 'no-store' );
					return $response;
				},
			)
		);
	}
);

/* Ergebnis-Adressen (?webcheck=…) nicht in Suchmaschinen. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( isset( $_GET['webcheck'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
