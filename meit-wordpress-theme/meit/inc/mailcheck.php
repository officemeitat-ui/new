<?php
/**
 * E-Mail-Sicherheits-Check: Prüft SPF, DKIM und DMARC einer Domain – also, ob Betrüger
 * E-Mails mit dieser Absenderadresse leicht fälschen können.
 *
 * - Liest nur öffentliche DNS-Einträge (MX, TXT). Die eingegebene Domain wird nicht gespeichert.
 * - Mit JavaScript: Prüfung ohne Neuladen über die REST-Schnittstelle meit/v1/mailcheck.
 *   Ohne JavaScript: normales Formular (GET), das Ergebnis kommt mit der Seite.
 * - Schutz vor Missbrauch: Begrenzung pro Besucher und Stunde sowie insgesamt pro Tag,
 *   höchstens 45 DNS-Abfragen und 15 Sekunden pro Prüfung.
 * - Für Tests ohne Internet: Filter `meit_mailcheck_dns` liefert Einträge statt des echten DNS.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Eingabe ---------- */

/**
 * Domain aus der Eingabe gewinnen: E-Mail-Adresse, Web-Adresse oder Domain.
 *
 * @param string $input Eingabe.
 * @return string Domain in Kleinbuchstaben (ASCII) oder '' wenn ungültig.
 */
function meit_mailcheck_normalize( $input ) {
	$s = strtolower( trim( wp_strip_all_tags( (string) $input ) ) );
	if ( '' === $s || strlen( $s ) > 300 ) {
		return '';
	}
	// Schema und Pfad zuerst weg: Ein „@“ im Pfad („firma.at/@team“) gehört nicht zu einer E-Mail-Adresse.
	$s = (string) preg_replace( array( '#^[a-z][a-z0-9+.-]*://#', '~[/?\#].*$~s' ), '', $s );
	if ( false !== strpos( $s, '@' ) ) {
		$s = (string) substr( strrchr( $s, '@' ), 1 );
	}
	$s = (string) preg_replace( '#[:\s].*$#', '', $s );
	$s = trim( $s, '.' );
	if ( 0 === strpos( $s, 'www.' ) && substr_count( $s, '.' ) >= 2 ) {
		$s = substr( $s, 4 );
	}
	if ( preg_match( '/[^\x21-\x7e]/', $s ) ) {
		if ( ! function_exists( 'idn_to_ascii' ) ) {
			return '';
		}
		$ascii = idn_to_ascii( $s, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
		$s     = $ascii ? strtolower( $ascii ) : '';
	}
	if ( strlen( $s ) > 253 || ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/', $s ) ) {
		return '';
	}
	// Interne und reservierte Namen nicht abfragen.
	$tld = substr( strrchr( $s, '.' ), 1 );
	if ( in_array( $tld, array( 'local', 'localhost', 'internal', 'lan', 'home', 'corp', 'intranet', 'private', 'arpa', 'test', 'invalid', 'example', 'onion', 'alt' ), true ) ) {
		return '';
	}
	return $s;
}

/**
 * DKIM-Selektor aus der Eingabe (optional).
 *
 * @param string $input Eingabe.
 * @return string
 */
function meit_mailcheck_selector( $input ) {
	$s = strtolower( trim( (string) $input ) );
	$s = (string) preg_replace( '/\._domainkey.*$/', '', $s );
	return preg_match( '/^[a-z0-9](?:[a-z0-9._-]{0,62})$/', $s ) ? $s : '';
}

/**
 * Übliche DKIM-Selektoren der verbreiteten Mail-Dienste (Filter `meit_mailcheck_selectors`).
 *
 * @return string[]
 */
function meit_mailcheck_default_selectors() {
	return (array) apply_filters(
		'meit_mailcheck_selectors',
		array( 'selector1', 'selector2', 'google', 'default', 'dkim', 'mail', 'k1', 's1', 's2', 'key1', 'smtp', 'protonmail', 'fm1', 'mxvault' )
	);
}

/* ---------- DNS ---------- */

/**
 * DNS-Abfragen einer Prüfung: mit Zwischenspeicher, Obergrenze und Zeitlimit.
 */
final class Meit_Mailcheck_DNS {

	/** @var int Anzahl Abfragen. */
	public $count = 0;

	/** @var int Höchstzahl Abfragen. */
	public $limit = 45;

	/** @var bool Obergrenze oder Zeitlimit erreicht. */
	public $exhausted = false;

	/** @var int Fehlgeschlagene Abfragen (Server hat nicht geantwortet). */
	public $errors = 0;

	/** @var float Startzeit. */
	private $start;

	/** @var array Zwischenspeicher. */
	private $cache = array();

	/** @var array Abfragen ohne Antwort (Fehler oder Grenze erreicht). */
	private $failed = array();

	/** Konstruktor. */
	public function __construct() {
		$this->start = microtime( true );
		$this->limit = (int) apply_filters( 'meit_mailcheck_dns_limit', $this->limit );
	}

	/**
	 * Rohabfrage.
	 *
	 * @param string $name Name.
	 * @param string $type TXT, MX, A oder AAAA.
	 * @return array Datensätze wie dns_get_record().
	 */
	private function raw( $name, $type ) {
		$key = $type . ' ' . $name;
		if ( isset( $this->cache[ $key ] ) ) {
			return $this->cache[ $key ];
		}
		if ( $this->count >= $this->limit || microtime( true ) - $this->start > 15 ) {
			$this->exhausted      = true;
			$this->failed[ $key ] = true;
			return array();
		}
		++$this->count;
		$pre = apply_filters( 'meit_mailcheck_dns', null, $name, $type );
		if ( null !== $pre ) {
			$res = false === $pre ? false : (array) $pre;
		} else {
			$types = array(
				'TXT'  => DNS_TXT,
				'MX'   => DNS_MX,
				'A'    => DNS_A,
				'AAAA' => DNS_AAAA,
			);
			$res   = @dns_get_record( $name . '.', $types[ $type ] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		if ( false === $res ) {
			++$this->errors;
			$this->failed[ $key ] = true;
			$res                  = array();
		}
		$this->cache[ $key ] = $res;
		return $res;
	}

	/**
	 * Blieb die Abfrage ohne Antwort? Dann ist offen, ob es den Eintrag gibt.
	 *
	 * @param string $name Name.
	 * @param string $type TXT, MX, A oder AAAA.
	 * @return bool
	 */
	public function failed( $name, $type = 'TXT' ) {
		return ! empty( $this->failed[ $type . ' ' . $name ] );
	}

	/**
	 * TXT-Einträge als Texte (aufgeteilte Zeichenketten zusammengefügt).
	 *
	 * @param string $name Name.
	 * @return string[]
	 */
	public function txt( $name ) {
		$out = array();
		foreach ( $this->raw( $name, 'TXT' ) as $r ) {
			if ( isset( $r['type'] ) && 'TXT' !== $r['type'] ) {
				continue;
			}
			if ( ! empty( $r['entries'] ) && is_array( $r['entries'] ) ) {
				$out[] = implode( '', $r['entries'] );
			} elseif ( isset( $r['txt'] ) ) {
				$out[] = (string) $r['txt'];
			}
		}
		return $out;
	}

	/**
	 * MX-Einträge, nach Priorität sortiert.
	 *
	 * @param string $name Name.
	 * @return array[] [ 'host' => …, 'pri' => … ]
	 */
	public function mx( $name ) {
		$out = array();
		foreach ( $this->raw( $name, 'MX' ) as $r ) {
			if ( isset( $r['type'] ) && 'MX' !== $r['type'] ) {
				continue;
			}
			$out[] = array(
				'host' => strtolower( rtrim( isset( $r['target'] ) ? (string) $r['target'] : '', '.' ) ),
				'pri'  => isset( $r['pri'] ) ? (int) $r['pri'] : 0,
			);
		}
		usort(
			$out,
			function ( $a, $b ) {
				return $a['pri'] - $b['pri'];
			}
		);
		return $out;
	}

	/**
	 * Gibt es eine Adresse (A oder AAAA)?
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	public function has_address( $name ) {
		return array() !== $this->raw( $name, 'A' ) || array() !== $this->raw( $name, 'AAAA' );
	}
}

/**
 * Bekannte Mail-Anbieter, erkannt am Ende des MX- oder SPF-Namens (Filter `meit_mailcheck_providers`).
 *
 * @return array Endung => Anbieter.
 */
function meit_mailcheck_providers() {
	return (array) apply_filters(
		'meit_mailcheck_providers',
		array(
			'mail.protection.outlook.com' => 'Microsoft 365',
			'mx.microsoft'                => 'Microsoft 365',
			'spf.protection.outlook.com'  => 'Microsoft 365',
			'google.com'                  => 'Google Workspace',
			'googlemail.com'              => 'Google Workspace',
			'_spf.google.com'             => 'Google Workspace',
			'kundenserver.de'             => 'IONOS',
			'ionos.de'                    => 'IONOS',
			'ionos.com'                   => 'IONOS',
			'rzone.de'                    => 'Strato',
			'world4you.com'               => 'World4You',
			'kasserver.com'               => 'All-Inkl',
			'your-server.de'              => 'Hetzner',
			'protonmail.ch'               => 'Proton Mail',
			'zoho.eu'                     => 'Zoho Mail',
			'zoho.com'                    => 'Zoho Mail',
			'mailbox.org'                 => 'mailbox.org',
			'hornetsecurity.com'          => 'Hornetsecurity',
			'mimecast.com'                => 'Mimecast',
			'pphosted.com'                => 'Proofpoint',
			'secureserver.net'            => 'GoDaddy',
			'mailgun.org'                 => 'Mailgun',
			'sendgrid.net'                => 'SendGrid',
			'mcsv.net'                    => 'Mailchimp',
			'servers.mcsv.net'            => 'Mailchimp',
			'amazonses.com'               => 'Amazon SES',
			'brevo.com'                   => 'Brevo',
			'sendinblue.com'              => 'Brevo',
			'hubspotemail.net'            => 'HubSpot',
		)
	);
}

/**
 * Anbieter zu einem Namen.
 *
 * @param string $host Name.
 * @return string
 */
function meit_mailcheck_provider_of( $host ) {
	$host = strtolower( rtrim( (string) $host, '.' ) );
	foreach ( meit_mailcheck_providers() as $suffix => $name ) {
		if ( $host === $suffix || substr( $host, -strlen( '.' . $suffix ) ) === '.' . $suffix ) {
			return $name;
		}
	}
	return '';
}

/* ---------- Prüfungen ---------- */

/**
 * SPF-Einträge einer Domain.
 *
 * @param Meit_Mailcheck_DNS $dns    DNS.
 * @param string             $domain Domain.
 * @return string[]
 */
function meit_mailcheck_spf_records( $dns, $domain ) {
	$out = array();
	foreach ( $dns->txt( $domain ) as $t ) {
		$t = trim( $t );
		if ( preg_match( '/^v=spf1(\s|$)/i', $t ) ) {
			$out[] = $t;
		}
	}
	return $out;
}

/**
 * SPF-Eintrag samt eingebundener Einträge durchgehen und DNS-Abfragen zählen (RFC 7208, 4.6.4).
 *
 * @param Meit_Mailcheck_DNS $dns    DNS.
 * @param string             $domain Domain.
 * @param array              $st     Zustand (wird ergänzt).
 * @param int                $depth  Tiefe.
 * @return string|null Kennzeichen vor „all“ (+ - ~ ?) oder null.
 */
function meit_mailcheck_spf_walk( $dns, $domain, &$st, $depth ) {
	$recs = meit_mailcheck_spf_records( $dns, $domain );
	if ( 1 !== count( $recs ) ) {
		if ( $depth > 0 ) {
			$st[ $dns->failed( $domain ) ? 'open' : 'broken' ][] = $domain;
		}
		return null;
	}
	$st['path'][] = $domain;
	$all          = null;
	$redirect     = '';
	$terms        = preg_split( '/\s+/', $recs[0] );
	array_shift( $terms );
	foreach ( $terms as $term ) {
		if ( '' === $term ) {
			continue;
		}
		$q = '+';
		if ( false !== strpos( '+-~?', $term[0] ) ) {
			$q    = $term[0];
			$term = (string) substr( $term, 1 );
		}
		$lower = strtolower( $term );
		if ( 0 === strpos( $lower, 'redirect=' ) ) {
			++$st['lookups'];
			$redirect = substr( $lower, 9 );
			continue;
		}
		if ( preg_match( '/^[a-z][a-z0-9_.-]*=/', $lower ) ) {
			continue; // exp= und unbekannte Zusätze zählen nicht.
		}
		if ( ! preg_match( '/^([a-z0-9]+)(?::([^\/]*))?(\/.*)?$/', $lower, $m ) ) {
			$st['unknown'][] = $term;
			continue;
		}
		$arg = isset( $m[2] ) ? $m[2] : '';
		if ( false !== strpos( $arg, '%' ) ) {
			$st['macros'] = true;
		}
		switch ( $m[1] ) {
			case 'all':
				if ( null === $all ) {
					$all = $q;
				}
				break;
			case 'include':
				++$st['lookups'];
				if ( 0 === $depth ) {
					$st['includes'][] = $arg;
				}
				if ( '' !== $arg && false === strpos( $arg, '%' ) && ! in_array( $arg, $st['path'], true ) && $depth < 8 && $st['lookups'] <= 20 ) {
					meit_mailcheck_spf_walk( $dns, $arg, $st, $depth + 1 );
				}
				break;
			case 'ptr':
				++$st['lookups'];
				$st['ptr'] = true;
				break;
			case 'a':
			case 'mx':
			case 'exists':
				++$st['lookups'];
				if ( 0 === $depth ) {
					$st['senders'] = true;
				}
				break;
			case 'ip4':
			case 'ip6':
				if ( 0 === $depth ) {
					$st['senders'] = true;
				}
				break;
			default:
				if ( 0 === $depth ) {
					$st['unknown'][] = $term;
				}
		}
	}
	if ( null === $all && '' !== $redirect && false === strpos( $redirect, '%' ) && ! in_array( $redirect, $st['path'], true ) && $depth < 8 ) {
		if ( 0 === $depth ) {
			$st['redirect'] = $redirect;
		}
		$all = meit_mailcheck_spf_walk( $dns, $redirect, $st, $depth + 1 );
	}
	array_pop( $st['path'] );
	return $all;
}

/**
 * Prüfpunkt anlegen.
 *
 * @param string $key      Schlüssel.
 * @param string $name     Kurzname.
 * @param string $question Wofür?
 * @return array
 */
function meit_mailcheck_item( $key, $name, $question ) {
	return array(
		'key'      => $key,
		'name'     => $name,
		'question' => $question,
		'status'   => 'info',
		'label'    => '',
		'summary'  => '',
		'notes'    => array(),
		'fix'      => '',
		'record'   => null,
		'code'     => array(),
		'raw'      => array(),
	);
}

/**
 * SPF prüfen.
 *
 * @param Meit_Mailcheck_DNS $dns      DNS.
 * @param string             $domain   Domain.
 * @param string             $provider Mail-Anbieter laut MX.
 * @param bool               $sends    Nimmt die Domain am Mailverkehr teil (MX vorhanden)?
 * @return array Prüfpunkt, zusätzlich 'strict' (nur „-all“, nichts erlaubt) und 'includes'.
 */
function meit_mailcheck_check_spf( $dns, $domain, $provider, $sends ) {
	$it   = meit_mailcheck_item( 'spf', 'SPF', __( 'Welche Server dürfen in Ihrem Namen senden?', 'meit' ) );
	$recs = meit_mailcheck_spf_records( $dns, $domain );

	$it['strict']   = false;
	$it['includes'] = array();
	$it['raw']      = array(
		'name'   => $domain,
		'values' => $recs,
	);

	if ( array() === $recs && $dns->failed( $domain ) ) {
		$it['status']  = 'unknown';
		$it['label']   = __( 'Nicht geprüft', 'meit' );
		$it['summary'] = __( 'Der DNS-Server hat nicht rechtzeitig geantwortet. Ob es einen SPF-Eintrag gibt, ist deshalb offen.', 'meit' );
		return $it;
	}

	if ( array() === $recs ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlt', 'meit' );
		$it['summary'] = __( 'Es gibt keinen SPF-Eintrag. Empfänger können nicht prüfen, ob eine Mail mit Ihrer Absenderadresse von einem erlaubten Server kommt. Fälschungen fallen so kaum auf.', 'meit' );
		if ( ! $sends ) {
			$it['fix']    = __( 'Wenn über diese Domain keine E-Mails verschickt werden, sagen Sie das mit diesem Eintrag ausdrücklich:', 'meit' );
			$it['record'] = array( $domain, 'TXT', 'v=spf1 -all' );
		} elseif ( 'Microsoft 365' === $provider ) {
			$it['fix']    = __( 'Für Microsoft 365 lautet der Grundeintrag so. Versenden weitere Dienste in Ihrem Namen (Newsletter, Shop, Buchhaltung), kommen deren Angaben dazu:', 'meit' );
			$it['record'] = array( $domain, 'TXT', 'v=spf1 include:spf.protection.outlook.com -all' );
		} elseif ( 'Google Workspace' === $provider ) {
			$it['fix']    = __( 'Für Google Workspace lautet der Grundeintrag so. Versenden weitere Dienste in Ihrem Namen (Newsletter, Shop, Buchhaltung), kommen deren Angaben dazu:', 'meit' );
			$it['record'] = array( $domain, 'TXT', 'v=spf1 include:_spf.google.com ~all' );
		} else {
			$it['fix'] = __( 'Legen Sie einen TXT-Eintrag an, der mit „v=spf1“ beginnt, alle Server und Dienste nennt, die Mails für Sie verschicken, und mit „-all“ oder „~all“ endet. Die genauen Angaben nennt Ihr Mail-Anbieter.', 'meit' );
		}
		return $it;
	}

	if ( count( $recs ) > 1 ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlerhaft', 'meit' );
		/* translators: %d: Anzahl SPF-Einträge */
		$it['summary'] = sprintf( __( 'Es gibt %d SPF-Einträge. Erlaubt ist genau einer. Bei mehreren werten Empfänger SPF als Fehler, und der Schutz fällt ganz weg.', 'meit' ), count( $recs ) );
		$it['fix']     = __( 'Fassen Sie die Einträge zu einem einzigen zusammen: ein „v=spf1“ am Anfang, alle Angaben dazwischen, ein „-all“ oder „~all“ am Ende.', 'meit' );
		return $it;
	}

	$st  = array(
		'lookups'  => 0,
		'includes' => array(),
		'broken'   => array(),
		'open'     => array(),
		'unknown'  => array(),
		'path'     => array(),
		'ptr'      => false,
		'macros'   => false,
		'senders'  => false,
		'redirect' => '',
	);
	$all = meit_mailcheck_spf_walk( $dns, $domain, $st, 0 );

	$bad  = array();
	$warn = array();

	switch ( $all ) {
		case '-':
			$it['notes'][] = array( 'good', __( 'Endet mit „-all“: Alle anderen Server sind ausdrücklich nicht erlaubt.', 'meit' ) );
			break;
		case '~':
			$it['notes'][] = array( 'good', __( 'Endet mit „~all“ (Softfail): Mails von anderen Servern gelten als verdächtig. Zusammen mit einer strengen DMARC-Regel ist das üblich und in Ordnung.', 'meit' ) );
			break;
		case '?':
			$warn[]        = 'all';
			$it['notes'][] = array( 'warn', __( 'Endet mit „?all“ (neutral): Der Eintrag lässt offen, was mit Mails von fremden Servern passieren soll. So schützt SPF kaum.', 'meit' ) );
			break;
		case '+':
			$bad[]         = 'all';
			$it['notes'][] = array( 'bad', __( 'Endet mit „+all“: Damit darf ausdrücklich jeder Server der Welt in Ihrem Namen senden. Bitte rasch ändern.', 'meit' ) );
			break;
		default:
			if ( '' !== $st['redirect'] && $st['open'] ) {
				break; // Das Ende steht im Eintrag, auf den „redirect“ verweist, und der ließ sich nicht abfragen.
			}
			$warn[]        = 'all';
			$it['notes'][] = array( 'warn', __( 'Ohne „-all“ oder „~all“ am Ende bleibt offen, was mit Mails von fremden Servern passiert.', 'meit' ) );
	}

	foreach ( array_unique( $st['broken'] ) as $b ) {
		$bad[]         = 'broken';
		/* translators: %s: eingebundene Domain */
		$it['notes'][] = array( 'bad', sprintf( __( 'Eingebunden ist „%s“, dort gibt es aber keinen gültigen SPF-Eintrag. Das macht den ganzen Eintrag ungültig.', 'meit' ), $b ) );
	}
	foreach ( array_unique( $st['open'] ) as $o ) {
		/* translators: %s: eingebundene Domain */
		$it['notes'][] = array( 'info', sprintf( __( 'Eingebunden ist „%s“. Dieser Eintrag konnte gerade nicht geprüft werden, weil der DNS-Server nicht rechtzeitig geantwortet hat.', 'meit' ), $o ) );
	}

	if ( $st['lookups'] > 10 ) {
		$bad[]         = 'lookups';
		/* translators: %d: Anzahl DNS-Abfragen */
		$it['notes'][] = array( 'bad', sprintf( __( 'Der Eintrag braucht %d DNS-Abfragen, erlaubt sind höchstens 10. Empfänger werten SPF dann als Fehler. Er wirkt damit für niemanden. Abhilfe: nicht mehr genutzte Dienste entfernen oder Angaben zusammenfassen.', 'meit' ), $st['lookups'] ) );
	} elseif ( $st['lookups'] >= 8 ) {
		/* translators: %d: Anzahl DNS-Abfragen */
		$it['notes'][] = array( 'warn', sprintf( __( '%d von höchstens 10 DNS-Abfragen sind belegt. Es bleibt nur wenig Reserve für weitere Dienste.', 'meit' ), $st['lookups'] ) );
	} elseif ( $st['lookups'] > 0 && ! $st['open'] ) {
		/* translators: %d: Anzahl DNS-Abfragen */
		$it['notes'][] = array( 'info', sprintf( __( '%d von höchstens 10 erlaubten DNS-Abfragen belegt.', 'meit' ), $st['lookups'] ) );
	}

	if ( $st['includes'] ) {
		$names = array();
		foreach ( array_unique( $st['includes'] ) as $inc ) {
			$p              = meit_mailcheck_provider_of( $inc );
			$names[]        = $p ? $inc . ' (' . $p . ')' : $inc;
			$it['includes'][] = $inc;
		}
		/* translators: %s: Liste eingebundener Dienste */
		$it['notes'][] = array( 'info', sprintf( __( 'Eingebunden: %s', 'meit' ), implode( ', ', $names ) ) );
	}
	if ( $st['redirect'] ) {
		/* translators: %s: Domain */
		$it['notes'][] = array( 'info', sprintf( __( 'Verweist mit „redirect“ auf den Eintrag von %s.', 'meit' ), $st['redirect'] ) );
	}
	if ( $st['ptr'] ) {
		$warn[]        = 'ptr';
		$it['notes'][] = array( 'warn', __( 'Enthält „ptr“: Diese Angabe ist veraltet und soll laut SPF-Standard nicht mehr verwendet werden.', 'meit' ) );
	}
	if ( $st['unknown'] ) {
		$warn[]        = 'unknown';
		/* translators: %s: unbekannte Angaben */
		$it['notes'][] = array( 'warn', sprintf( __( 'Unbekannte Angabe: %s (vermutlich ein Tippfehler).', 'meit' ), implode( ' ', array_slice( array_unique( $st['unknown'] ), 0, 5 ) ) ) );
	}
	if ( $st['macros'] ) {
		$it['notes'][] = array( 'info', __( 'Enthält Makros (%{…}). Diese Teile prüft der Check nicht.', 'meit' ) );
	}

	$it['strict'] = '-' === $all && ! $st['includes'] && ! $st['senders'] && ! $st['redirect'];

	if ( $bad ) {
		$it['status'] = 'bad';
		$it['label']  = __( 'Fehlerhaft', 'meit' );
	} elseif ( $warn ) {
		$it['status'] = 'warn';
		$it['label']  = __( 'Verbesserbar', 'meit' );
	} elseif ( $st['open'] ) {
		$it['status'] = 'unknown';
		$it['label']  = __( 'Teilweise geprüft', 'meit' );
	} else {
		$it['status'] = 'good';
		$it['label']  = __( 'In Ordnung', 'meit' );
	}

	if ( 'bad' === $it['status'] ) {
		$it['summary'] = __( 'Ein SPF-Eintrag ist da, aber er hat einen Fehler. Empfänger können sich darauf so nicht verlassen.', 'meit' );
	} elseif ( 'unknown' === $it['status'] ) {
		$it['summary'] = __( 'Ein SPF-Eintrag ist da, ließ sich aber nicht vollständig prüfen.', 'meit' );
	} elseif ( $it['strict'] ) {
		$it['summary'] = __( 'Der Eintrag sagt: Von dieser Domain kommen keine E-Mails. Für eine Domain, die nichts verschickt, ist das genau richtig.', 'meit' );
	} elseif ( 'warn' === $it['status'] ) {
		$it['summary'] = __( 'Ein SPF-Eintrag ist da, lässt aber eine Lücke. Mit einer kleinen Änderung wird er wirksam.', 'meit' );
	} else {
		$it['summary'] = __( 'Ein gültiger SPF-Eintrag nennt die Server, die in Ihrem Namen senden dürfen. Empfänger können das bei jeder Mail prüfen.', 'meit' );
	}
	return $it;
}

/**
 * DMARC-Einträge unter einem Namen.
 *
 * @param Meit_Mailcheck_DNS $dns  DNS.
 * @param string             $name Domain (ohne _dmarc).
 * @return string[]
 */
function meit_mailcheck_dmarc_records( $dns, $name ) {
	$out = array();
	foreach ( $dns->txt( '_dmarc.' . $name ) as $t ) {
		$t = trim( $t );
		if ( preg_match( '/^v\s*=\s*DMARC1\s*(;|$)/i', $t ) ) {
			$out[] = $t;
		}
	}
	return $out;
}

/**
 * DMARC prüfen (mit Suche bei der übergeordneten Domain, wie in RFC 9989 vorgesehen).
 *
 * @param Meit_Mailcheck_DNS $dns    DNS.
 * @param string             $domain Domain.
 * @param bool               $sends  Nimmt die Domain am Mailverkehr teil?
 * @return array Prüfpunkt, zusätzlich 'policy'.
 */
function meit_mailcheck_check_dmarc( $dns, $domain, $sends ) {
	$it    = meit_mailcheck_item( 'dmarc', 'DMARC', __( 'Was passiert mit gefälschten Mails?', 'meit' ) );
	$found = $domain;
	$recs  = meit_mailcheck_dmarc_records( $dns, $domain );

	$it['policy'] = '';

	$open = $dns->failed( '_dmarc.' . $domain );
	if ( array() === $recs && ! $open ) {
		$labels = explode( '.', $domain );
		for ( $i = 1; count( $labels ) - $i >= 2; $i++ ) {
			$parent = implode( '.', array_slice( $labels, $i ) );
			$recs   = meit_mailcheck_dmarc_records( $dns, $parent );
			if ( $recs ) {
				$found = $parent;
				break;
			}
			if ( $dns->failed( '_dmarc.' . $parent ) ) {
				$open = true;
				break;
			}
		}
	}
	$it['raw'] = array(
		'name'   => '_dmarc.' . $found,
		'values' => $recs,
	);

	if ( $open ) {
		$it['status']  = 'unknown';
		$it['label']   = __( 'Nicht geprüft', 'meit' );
		$it['summary'] = __( 'Der DNS-Server hat nicht rechtzeitig geantwortet. Ob es einen DMARC-Eintrag gibt, ist deshalb offen.', 'meit' );
		return $it;
	}

	if ( array() === $recs ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlt', 'meit' );
		$it['summary'] = __( 'Es gibt keinen DMARC-Eintrag. Damit entscheidet jeder Empfänger selbst, was mit gefälschten Mails in Ihrem Namen passiert. Oft landen sie trotzdem im Posteingang. Und Sie erfahren nicht davon.', 'meit' );
		if ( $sends ) {
			$it['fix']    = __( 'Starten Sie mit „p=none“ (nur beobachten) und Berichten an ein eigenes Postfach. Zeigen die Berichte nach ein paar Wochen, dass alle eigenen Mails sauber ankommen, stellen Sie schrittweise auf „p=quarantine“ und dann „p=reject“ um. Das Berichts-Postfach vorher anlegen.', 'meit' );
			$it['record'] = array( '_dmarc.' . $domain, 'TXT', 'v=DMARC1; p=none; rua=mailto:dmarc@' . $domain );
		} else {
			$it['fix']    = __( 'Für eine Domain, die keine E-Mails verschickt, gilt gleich die strengste Regel:', 'meit' );
			$it['record'] = array( '_dmarc.' . $domain, 'TXT', 'v=DMARC1; p=reject;' );
		}
		return $it;
	}

	if ( count( $recs ) > 1 ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlerhaft', 'meit' );
		/* translators: %d: Anzahl DMARC-Einträge */
		$it['summary'] = sprintf( __( 'Es gibt %d DMARC-Einträge. Erlaubt ist genau einer. Bei mehreren ignorieren Empfänger DMARC.', 'meit' ), count( $recs ) );
		$it['fix']     = __( 'Löschen Sie alle bis auf einen Eintrag und übernehmen Sie die gewünschten Angaben in diesen.', 'meit' );
		return $it;
	}

	$tags = array();
	foreach ( explode( ';', $recs[0] ) as $part ) {
		$kv = explode( '=', $part, 2 );
		if ( 2 === count( $kv ) ) {
			$tags[ strtolower( trim( $kv[0] ) ) ] = trim( $kv[1] );
		}
	}
	$inherited = $found !== $domain;
	$p         = isset( $tags['p'] ) ? strtolower( $tags['p'] ) : '';
	$policy    = $inherited && isset( $tags['sp'] ) ? strtolower( $tags['sp'] ) : $p;
	if ( ! in_array( $policy, array( 'none', 'quarantine', 'reject' ), true ) ) {
		$policy = '';
	}
	$it['policy'] = $policy;

	if ( $inherited ) {
		/* translators: %s: übergeordnete Domain */
		$it['notes'][] = array( 'info', sprintf( __( 'Kein eigener Eintrag: Es gilt der Eintrag der übergeordneten Domain %s.', 'meit' ), $found ) );
	}

	if ( '' === $policy ) {
		$it['status']  = 'bad';
		$it['label']   = __( 'Fehlerhaft', 'meit' );
		$it['summary'] = __( 'Ein DMARC-Eintrag ist da, aber die wichtigste Angabe „p=“ fehlt oder ist ungültig. Erlaubt sind none, quarantine und reject.', 'meit' );
	} elseif ( 'none' === $policy ) {
		$it['status']  = 'warn';
		$it['label']   = __( 'Nur Beobachtung', 'meit' );
		$it['summary'] = __( 'DMARC ist eingerichtet, steht aber auf „p=none“: Empfänger melden Fälschungen nur, stellen sie aber trotzdem zu. Das ist ein guter erster Schritt. Ziel ist „quarantine“ oder „reject“.', 'meit' );
		if ( $sends ) {
			$it['notes'][] = array( 'info', __( 'Für Großversender (ab etwa 5.000 Mails am Tag an Gmail- oder Outlook.com-Adressen) verlangen Google und Microsoft mindestens DMARC mit „p=none“. Das ist erfüllt.', 'meit' ) );
		}
	} elseif ( 'quarantine' === $policy ) {
		$it['status']  = 'good';
		$it['label']   = __( 'Schützt', 'meit' );
		$it['summary'] = __( 'Mit „p=quarantine“ landen gefälschte Mails in Ihrem Namen beim Empfänger im Spam-Ordner. Die nächste Stufe wäre „p=reject“.', 'meit' );
	} else {
		$it['status']  = 'good';
		$it['label']   = __( 'Schützt', 'meit' );
		$it['summary'] = __( 'Mit „p=reject“ weisen Empfänger gefälschte Mails in Ihrem Namen ab. Das ist die strengste und beste Stufe.', 'meit' );
	}

	if ( '' !== $policy ) {
		if ( ! empty( $tags['rua'] ) ) {
			$rua = array_slice( array_filter( array_map( 'trim', explode( ',', $tags['rua'] ) ) ), 0, 4 );
			$rua = array_map(
				function ( $u ) {
					return preg_replace( '/^mailto:/i', '', $u );
				},
				$rua
			);
			/* translators: %s: Adressen */
			$it['notes'][] = array( 'good', sprintf( __( 'Berichte gehen an: %s', 'meit' ), implode( ', ', $rua ) ) );
		} elseif ( $sends ) {
			$it['notes'][] = array( 'warn', __( 'Keine Berichtsadresse („rua“): Sie erfahren nicht, welche Server in Ihrem Namen senden, und merken Fehler erst, wenn Mails fehlen.', 'meit' ) );
		}
		if ( isset( $tags['pct'] ) && is_numeric( $tags['pct'] ) && (int) $tags['pct'] < 100 && 'none' !== $policy ) {
			/* translators: %d: Prozent */
			$it['notes'][] = array( 'warn', sprintf( __( '„pct=%d“: Ältere Empfänger wenden die Regel nur auf einen Teil der Mails an. Im aktuellen DMARC-Standard (RFC 9989) ist „pct“ gestrichen. Besser weglassen.', 'meit' ), (int) $tags['pct'] ) );
		}
		if ( isset( $tags['t'] ) && 'y' === strtolower( $tags['t'] ) && 'none' !== $policy ) {
			$it['notes'][] = array( 'info', __( 'Testmodus („t=y“): Empfänger wenden die Regel nur abgeschwächt an.', 'meit' ) );
		}
		if ( ! $inherited && isset( $tags['sp'] ) && 'none' === strtolower( $tags['sp'] ) && 'none' !== $policy ) {
			/* translators: %s: Beispiel-Subdomain */
			$it['notes'][] = array( 'warn', sprintf( __( '„sp=none“: Subdomains sind nicht geschützt. Absender wie %s ließen sich weiter fälschen.', 'meit' ), 'rechnung.' . $domain ) );
		}
		if ( ( isset( $tags['adkim'] ) && 's' === strtolower( $tags['adkim'] ) ) || ( isset( $tags['aspf'] ) && 's' === strtolower( $tags['aspf'] ) ) ) {
			$it['notes'][] = array( 'info', __( 'Strenge Zuordnung (adkim/aspf=s): Absender-Domain und geprüfte Domain müssen genau übereinstimmen, Subdomains zählen nicht.', 'meit' ) );
		}
	}
	return $it;
}

/**
 * Schlüssellänge eines DKIM-Schlüssels.
 *
 * @param string $p Schlüssel (Base64).
 * @param string $k Verfahren.
 * @return int Bit (0 = unbekannt).
 */
function meit_mailcheck_dkim_bits( $p, $k ) {
	if ( 'ed25519' === $k ) {
		return 256;
	}
	$der = base64_decode( (string) preg_replace( '/\s+/', '', $p ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	if ( false === $der || '' === $der ) {
		return 0;
	}
	if ( function_exists( 'openssl_pkey_get_public' ) ) {
		$pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $der ), 64, "\n" ) . "-----END PUBLIC KEY-----\n"; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		$key = @openssl_pkey_get_public( $pem ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $key ) {
			$d = openssl_pkey_get_details( $key );
			if ( ! empty( $d['bits'] ) ) {
				return (int) $d['bits'];
			}
		}
	}
	$len = strlen( $der );
	if ( $len > 520 ) {
		return 4096;
	}
	if ( $len > 380 ) {
		return 3072;
	}
	if ( $len > 250 ) {
		return 2048;
	}
	return $len > 130 ? 1024 : 512;
}

/**
 * DKIM prüfen: übliche Selektoren (und auf Wunsch einen eigenen) abfragen.
 *
 * @param Meit_Mailcheck_DNS $dns      DNS.
 * @param string             $domain   Domain.
 * @param string             $selector Eigener Selektor.
 * @param string             $provider Mail-Anbieter.
 * @param bool               $sends    Nimmt die Domain am Mailverkehr teil?
 * @return array Prüfpunkt.
 */
function meit_mailcheck_check_dkim( $dns, $domain, $selector, $provider, $sends ) {
	$it  = meit_mailcheck_item( 'dkim', 'DKIM', __( 'Tragen Ihre Mails eine digitale Unterschrift?', 'meit' ) );
	$sel = meit_mailcheck_default_selectors();
	if ( '' !== $selector ) {
		array_unshift( $sel, $selector );
	}
	$sel = array_values( array_unique( $sel ) );

	$found  = array();
	$values = array();
	foreach ( $sel as $s ) {
		foreach ( $dns->txt( $s . '._domainkey.' . $domain ) as $t ) {
			if ( ! preg_match( '/(^|;)\s*p\s*=/i', $t ) ) {
				continue;
			}
			$tags = array();
			foreach ( explode( ';', $t ) as $part ) {
				$kv = explode( '=', $part, 2 );
				if ( 2 === count( $kv ) ) {
					$tags[ strtolower( trim( $kv[0] ) ) ] = trim( $kv[1] );
				}
			}
			$k       = isset( $tags['k'] ) ? strtolower( $tags['k'] ) : 'rsa';
			$p       = isset( $tags['p'] ) ? $tags['p'] : '';
			$found[] = array(
				'sel'  => $s,
				'k'    => $k,
				'bits' => '' === $p ? -1 : meit_mailcheck_dkim_bits( $p, $k ),
			);
			$values[ $s ] = strlen( $t ) > 90 ? substr( $t, 0, 90 ) . '…' : $t;
			break;
		}
	}

	$it['raw'] = array(
		'name'   => '…._domainkey.' . $domain,
		'values' => array_map(
			function ( $s, $v ) {
				return $s . ': ' . $v;
			},
			array_keys( $values ),
			array_values( $values )
		),
	);

	$active = array_filter(
		$found,
		function ( $f ) {
			return $f['bits'] >= 0;
		}
	);

	if ( ! $sends && ! $active ) {
		$it['status']  = 'na';
		$it['label']   = __( 'Nicht nötig', 'meit' );
		$it['summary'] = __( 'Solange über diese Domain keine E-Mails verschickt werden, braucht sie keinen DKIM-Schlüssel.', 'meit' );
		return $it;
	}

	if ( $active ) {
		$weak  = array();
		$names = array();
		foreach ( $active as $f ) {
			$names[] = $f['bits'] > 0 ? sprintf( '%s (%s, %d Bit)', $f['sel'], strtoupper( $f['k'] ), $f['bits'] ) : $f['sel'];
			if ( 'rsa' === $f['k'] && $f['bits'] > 0 && $f['bits'] < 2048 ) {
				$weak[] = $f['sel'];
			}
		}
		/* translators: %s: Liste der Selektoren */
		$it['notes'][] = array( 'good', sprintf( __( 'Gefundene Schlüssel: %s', 'meit' ), implode( ', ', $names ) ) );
		if ( count( $weak ) === count( $active ) ) {
			$it['status']  = 'warn';
			$it['label']   = __( 'Schlüssel zu kurz', 'meit' );
			$it['summary'] = __( 'DKIM ist eingerichtet, der Schlüssel ist aber kürzer als 2048 Bit. Der Standard (RFC 8301) empfiehlt mindestens 2048 Bit. Ein neuer Schlüssel lässt sich beim Mail-Anbieter meist mit wenigen Klicks erzeugen.', 'meit' );
		} else {
			$it['status']  = 'good';
			$it['label']   = __( 'Gefunden', 'meit' );
			$it['summary'] = __( 'Ihre Mails können eine digitale Unterschrift tragen. Empfänger erkennen damit, dass eine Mail wirklich von Ihnen kommt und unterwegs nicht verändert wurde.', 'meit' );
			if ( $weak ) {
				/* translators: %s: Selektoren */
				$it['notes'][] = array( 'warn', sprintf( __( 'Kürzer als 2048 Bit: %s. Bei Gelegenheit erneuern.', 'meit' ), implode( ', ', $weak ) ) );
			}
		}
		$it['notes'][] = array( 'info', __( 'Ob jede einzelne Mail tatsächlich unterschrieben wird, zeigt nur ein Blick in den Kopf einer gesendeten Mail (DKIM-Signature).', 'meit' ) );
		return $it;
	}

	$it['status'] = 'unknown';
	$it['label']  = __( 'Nicht gefunden', 'meit' );
	if ( $found ) {
		$it['notes'][] = array( 'info', __( 'Es gibt nur widerrufene Schlüssel (leeres „p=“).', 'meit' ) );
	}
	$asked = function ( $s ) use ( $dns, $domain ) {
		return ! $dns->failed( $s . '._domainkey.' . $domain );
	};
	if ( 'Microsoft 365' === $provider && '' === $selector && $asked( 'selector1' ) && $asked( 'selector2' ) ) {
		$it['status']  = 'warn';
		$it['label']   = __( 'Vermutlich aus', 'meit' );
		$it['summary'] = __( 'Bei Microsoft 365 heißen die DKIM-Einträge „selector1“ und „selector2“. Diese Einträge fehlen. Dann ist DKIM für diese Domain sehr wahrscheinlich nicht eingeschaltet.', 'meit' );
		$it['fix']     = __( 'DKIM wird im Microsoft Defender-Portal bei den Einstellungen zur E-Mail-Authentifizierung eingeschaltet. Vorher kommen zwei CNAME-Einträge (selector1 und selector2) in die DNS-Verwaltung Ihrer Domain. Die genauen Werte zeigt Microsoft dort an.', 'meit' );
	} elseif ( 'Google Workspace' === $provider && '' === $selector && $asked( 'google' ) ) {
		$it['status']  = 'warn';
		$it['label']   = __( 'Vermutlich aus', 'meit' );
		$it['summary'] = __( 'Bei Google Workspace heißt der übliche DKIM-Eintrag „google“. Dieser Eintrag fehlt. Dann ist DKIM für diese Domain sehr wahrscheinlich nicht eingerichtet.', 'meit' );
		$it['fix']     = __( 'In der Google Admin-Konsole bei Gmail unter „E-Mail authentifizieren“ einen Schlüssel erzeugen, den angezeigten TXT-Eintrag in Ihre DNS-Verwaltung übernehmen und dann die Authentifizierung starten.', 'meit' );
	} else {
		$it['summary'] = __( 'Unter den üblichen Namen haben wir keinen DKIM-Schlüssel gefunden. DKIM kann trotzdem aktiv sein, wenn Ihr Anbieter einen eigenen Namen (Selektor) verwendet.', 'meit' );
		$it['fix']     = __( 'Den Selektor finden Sie im Kopf einer gesendeten Mail: In der Zeile „DKIM-Signature“ steht er nach „s=“. Tragen Sie ihn unter „Eigenen DKIM-Selektor prüfen“ ein.', 'meit' );
	}
	return $it;
}

/**
 * Zusätzliche Einträge für verschlüsselte Zustellung: MTA-STS und TLS-RPT.
 *
 * @param Meit_Mailcheck_DNS $dns    DNS.
 * @param string             $domain Domain.
 * @return array Prüfpunkt.
 */
function meit_mailcheck_check_transport( $dns, $domain ) {
	$it   = meit_mailcheck_item( 'tls', 'MTA-STS / TLS-RPT', __( 'Kommen Mails an Sie nur verschlüsselt an?', 'meit' ) );
	$sts  = array_values(
		array_filter(
			$dns->txt( '_mta-sts.' . $domain ),
			function ( $t ) {
				return (bool) preg_match( '/^v=STSv1/i', trim( $t ) );
			}
		)
	);
	$rpt  = array_values(
		array_filter(
			$dns->txt( '_smtp._tls.' . $domain ),
			function ( $t ) {
				return (bool) preg_match( '/^v=TLSRPTv1/i', trim( $t ) );
			}
		)
	);
	$vals = array();
	if ( $sts ) {
		$vals[] = '_mta-sts: ' . $sts[0];
	}
	if ( $rpt ) {
		$vals[] = '_smtp._tls: ' . $rpt[0];
	}
	$it['raw'] = array(
		'name'   => '_mta-sts / _smtp._tls.' . $domain,
		'values' => $vals,
	);

	if ( $sts ) {
		$it['status']  = 'good';
		$it['label']   = __( 'Aktiv', 'meit' );
		$it['summary'] = __( 'MTA-STS ist angekündigt: Absender sollen Mails an Sie nur verschlüsselt zustellen. Die zugehörige Richtlinien-Datei auf der Subdomain „mta-sts“ prüft dieser Check nicht.', 'meit' );
		$it['notes'][] = $rpt
			? array( 'good', __( 'TLS-Berichte (TLS-RPT) sind eingerichtet: Sie erfahren, wenn eine Zustellung nicht verschlüsselt klappt.', 'meit' ) )
			: array( 'info', __( 'Tipp: Mit TLS-RPT bekommen Sie Berichte, wenn eine verschlüsselte Zustellung scheitert.', 'meit' ) );
	} else {
		$it['status']  = 'info';
		$it['label']   = __( 'Optional', 'meit' );
		$it['summary'] = __( 'Nicht eingerichtet. Das ist kein Fehler: MTA-STS und TLS-RPT sind eine Kür für Betriebe, die sicherstellen wollen, dass Mails an sie nur verschlüsselt ankommen.', 'meit' );
		if ( $rpt ) {
			$it['notes'][] = array( 'good', __( 'TLS-Berichte (TLS-RPT) sind bereits eingerichtet.', 'meit' ) );
		}
	}
	return $it;
}

/**
 * Prüfung durchführen.
 *
 * @param string $domain   Domain (bereits geprüft).
 * @param string $selector Eigener DKIM-Selektor (optional).
 * @return array Ergebnis.
 */
function meit_mailcheck_run( $domain, $selector = '' ) {
	$dns = new Meit_Mailcheck_DNS();
	$r   = array(
		'domain'   => $domain,
		'grade'    => 'unknown',
		'mode'     => 'mail',
		'provider' => '',
		'items'    => array(),
		'notes'    => array(),
	);

	// Posteingang (MX).
	$mx       = $dns->mx( $domain );
	$null_mx  = 1 === count( $mx ) && '' === $mx[0]['host'];
	$receives = $mx && ! $null_mx;
	$provider = '';
	foreach ( $mx as $m ) {
		$provider = meit_mailcheck_provider_of( $m['host'] );
		if ( $provider ) {
			break;
		}
	}

	$spf_recs = meit_mailcheck_spf_records( $dns, $domain );
	if ( ! $receives && array() === $spf_recs && array() === meit_mailcheck_dmarc_records( $dns, $domain ) && ! $dns->has_address( $domain ) && array() === $dns->txt( $domain ) ) {
		$r['grade'] = $dns->errors ? 'error' : 'missing';
		return $r;
	}

	// Verschickt die Domain Mails? Ja, wenn sie Mails empfängt oder SPF Server erlaubt.
	// Ohne Antwort auf MX oder SPF ist das offen: dann nicht als „verschickt nichts“ einstufen.
	$mx_open = ! $mx && $dns->failed( $domain, 'MX' );
	$sends   = $receives || $mx_open || $dns->failed( $domain );
	if ( ! $sends && 1 === count( $spf_recs ) && ! preg_match( '/^v=spf1\s+-all\s*$/i', $spf_recs[0] ) ) {
		$sends = true;
	}
	$r['mode'] = $sends ? 'mail' : 'nomail';

	$mx_item = meit_mailcheck_item( 'mx', 'MX', __( 'Wohin werden Mails an Sie zugestellt?', 'meit' ) );
	$mx_item['raw'] = array(
		'name'   => $domain,
		'values' => array_map(
			function ( $m ) {
				return $m['pri'] . ' ' . ( '' === $m['host'] ? '.' : $m['host'] );
			},
			array_slice( $mx, 0, 6 )
		),
	);
	if ( $receives ) {
		$mx_item['label'] = __( 'Vorhanden', 'meit' );
		$hosts            = array_slice( wp_list_pluck( $mx, 'host' ), 0, 3 );
		$mx_item['summary'] = $provider
			/* translators: 1: Anbieter, 2: Server */
			? sprintf( __( 'Mails an diese Domain gehen an %1$s (%2$s).', 'meit' ), $provider, implode( ', ', $hosts ) )
			/* translators: %s: Server */
			: sprintf( __( 'Mails an diese Domain gehen an: %s', 'meit' ), implode( ', ', $hosts ) );
	} elseif ( $mx_open ) {
		$mx_item['status']  = 'unknown';
		$mx_item['label']   = __( 'Nicht geprüft', 'meit' );
		$mx_item['summary'] = __( 'Der DNS-Server hat nicht rechtzeitig geantwortet. Wohin Mails an diese Domain gehen, ist deshalb offen.', 'meit' );
	} elseif ( $null_mx ) {
		$mx_item['label']   = __( 'Kein Empfang', 'meit' );
		$mx_item['summary'] = __( 'Die Domain sagt ausdrücklich, dass sie keine E-Mails empfängt (Null-MX). Für eine reine Website-Domain ist das sauber.', 'meit' );
	} else {
		$mx_item['label']   = __( 'Kein MX', 'meit' );
		$mx_item['summary'] = $sends
			? __( 'Es gibt keinen MX-Eintrag, an diese Domain lassen sich also keine Mails zustellen. Für eine reine Versand-Domain, etwa für Newsletter, kann das gewollt sein. Antworten an diese Absenderadresse kommen dann aber nicht an.', 'meit' )
			: __( 'Es gibt keinen MX-Eintrag, die Domain empfängt also keine E-Mails. Für eine reine Website-Domain ist das in Ordnung.', 'meit' );
	}
	$r['provider'] = $provider;

	$spf   = meit_mailcheck_check_spf( $dns, $domain, $provider, $sends );
	$dkim  = meit_mailcheck_check_dkim( $dns, $domain, $selector, $provider, $sends );
	$dmarc = meit_mailcheck_check_dmarc( $dns, $domain, $sends );

	$r['items'] = array( $spf, $dkim, $dmarc, $mx_item );
	if ( $receives ) {
		$r['items'][] = meit_mailcheck_check_transport( $dns, $domain );
	}

	// Gesamturteil. Kam weder auf SPF noch auf DMARC eine Antwort, gibt es kein Urteil.
	if ( ! $spf['raw']['values'] && 'unknown' === $spf['status'] && 'unknown' === $dmarc['status'] ) {
		$r['grade'] = 'error';
		return $r;
	}
	if ( 'bad' === $spf['status'] || 'bad' === $dmarc['status'] ) {
		$r['grade'] = 'bad';
	} elseif ( 'good' === $spf['status'] && 'good' === $dmarc['status'] && ( 'good' === $dkim['status'] || 'na' === $dkim['status'] ) ) {
		$r['grade'] = 'good';
	} else {
		$r['grade'] = 'warn';
	}

	if ( $dns->errors ) {
		$r['notes'][] = __( 'Der DNS-Server hat nicht auf jede Abfrage geantwortet. Das Ergebnis kann unvollständig sein. Bitte in ein paar Minuten noch einmal prüfen.', 'meit' );
	}
	if ( $dns->exhausted ) {
		$r['notes'][] = __( 'Nicht alle Einträge konnten im Zeitrahmen geprüft werden. Das Ergebnis kann unvollständig sein.', 'meit' );
	}
	return $r;
}

/* ---------- Anzeige ---------- */

/**
 * Link zur Anfrage mit Thema Sicherheit.
 *
 * @return string
 */
function meit_mailcheck_contact_url() {
	$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'contact' ) : null;
	if ( ! $page ) {
		return '';
	}
	return add_query_arg( 'thema', 'security', get_permalink( $page ) ) . '#anfrage';
}

/**
 * Ergebnis als HTML. Wird auch vom Website-Check (inc/webcheck.php) verwendet – Texte über $args.
 *
 * @param array $r    Ergebnis aus meit_mailcheck_run() (oder meit_webcheck_run()).
 * @param array $args level (2/3), cta (bool); optional verdicts, empty, cta_texts, lights (Schlüssel der Ampel),
 *                    info_icon, fix_hint.
 * @return string
 */
function meit_mailcheck_render_result( $r, $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'level'     => 2,
			'cta'       => true,
			'verdicts'  => null,
			'empty'     => null,
			'cta_texts' => null,
			'lights'    => null,
			'info_icon' => 'mail',
			'fix_hint'  => __( 'Manche Anbieter wollen beim Namen nur den vorderen Teil, etwa „_dmarc“ statt „_dmarc.firma.at“ oder „@“ für die Domain selbst. Änderungen im DNS wirken meist nach wenigen Minuten, manchmal erst nach Stunden.', 'meit' ),
		)
	);
	$h_res  = 3 === (int) $args['level'] ? 'h4' : 'h3';
	$h_item = 3 === (int) $args['level'] ? 'h5' : 'h4';
	$domain = $r['domain'];

	$empty = is_array( $args['empty'] ) ? $args['empty'] : array(
		/* translators: %s: Domain */
		'error'   => array( __( 'Keine Antwort vom DNS', 'meit' ), __( 'Für %s kam keine Antwort. Bitte in ein paar Minuten noch einmal versuchen.', 'meit' ) ),
		/* translators: %s: Domain */
		'missing' => array( __( 'Keine Einträge gefunden', 'meit' ), __( 'Für %s gibt es weder Mail- noch Website-Einträge. Bitte prüfen Sie die Schreibweise, zum Beispiel firma.at statt firma.com.', 'meit' ) ),
	);
	if ( isset( $empty[ $r['grade'] ] ) ) {
		ob_start();
		?>
		<div class="meit-mc__result meit-mc__result--empty" data-grade="unknown" tabindex="-1">
			<<?php echo esc_attr( $h_res ); ?> class="meit-mc__grade"><?php echo esc_html( $empty[ $r['grade'] ][0] ); ?></<?php echo esc_attr( $h_res ); ?>>
			<p class="meit-mc__lead"><?php echo esc_html( sprintf( $empty[ $r['grade'] ][1], $domain ) ); ?></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	$verdicts = is_array( $args['verdicts'] ) ? $args['verdicts'] : array(
		'good' => array( __( 'Gut geschützt', 'meit' ), __( 'Ihre Domain ist gut gegen Fälschung geschützt: Empfänger können prüfen, ob eine Mail wirklich von Ihnen kommt, und gefälschte Mails werden aussortiert.', 'meit' ), 'shield' ),
		'warn' => array( __( 'Ausbaufähig', 'meit' ), __( 'Die Grundlagen sind da, aber noch nicht dicht: Gefälschte Mails in Ihrem Namen kommen je nach Empfänger noch durch, und eigene Mails landen leichter im Spam.', 'meit' ), 'shield-alert' ),
		'bad'  => array( __( 'Fälschen leicht gemacht', 'meit' ), __( 'Betrüger können derzeit recht einfach E-Mails verschicken, die aussehen, als kämen sie von Ihnen. Das können etwa gefälschte Rechnungen an Ihre Kunden sein. Das lässt sich mit ein paar DNS-Einträgen beheben.', 'meit' ), 'alert' ),
	);
	if ( 'nomail' === $r['mode'] && ! is_array( $args['verdicts'] ) ) {
		$verdicts['good'][1] = __( 'Diese Domain verschickt keine E-Mails und sagt das auch ausdrücklich. So kann niemand glaubwürdig in ihrem Namen Mails fälschen.', 'meit' );
		$verdicts['warn'][1] = __( 'Diese Domain verschickt offenbar keine E-Mails. Damit niemand das ausnutzt, sollte sie das mit zwei kurzen Einträgen ausdrücklich sagen.', 'meit' );
		$verdicts['bad'][1]  = __( 'Diese Domain verschickt offenbar keine E-Mails, sagt das aber nicht. Betrüger können sie so für gefälschte Mails nutzen. Zwei kurze Einträge schließen die Lücke.', 'meit' );
	}
	if ( 'warn' === $r['grade'] && ! is_array( $args['verdicts'] ) ) {
		// Blieb SPF oder DMARC nur ohne Antwort und ist sonst nichts zu beanstanden, wird auch kein Mangel behauptet.
		$st = array();
		foreach ( $r['items'] as $item ) {
			$st[ $item['key'] ] = $item['status'];
		}
		$core = array_intersect_key( $st, array_flip( array( 'spf', 'dkim', 'dmarc' ) ) );
		if ( ( 'unknown' === ( $st['spf'] ?? '' ) || 'unknown' === ( $st['dmarc'] ?? '' ) ) && ! array_intersect( array( 'warn', 'bad' ), $core ) ) {
			$verdicts['warn'] = array( __( 'Nicht vollständig geprüft', 'meit' ), __( 'Ein Teil der Abfragen blieb ohne Antwort. Was geprüft werden konnte, passt. Bitte versuchen Sie es in ein paar Minuten noch einmal.', 'meit' ), 'shield-alert' );
		}
	}
	$v = isset( $verdicts[ $r['grade'] ] ) ? $verdicts[ $r['grade'] ] : $verdicts['warn'];

	$status_icon = array(
		'good'    => 'check',
		'warn'    => 'alert',
		'bad'     => 'close',
		'unknown' => 'search',
		'info'    => $args['info_icon'],
		'na'      => 'check',
	);

	$lights = array_slice( $r['items'], 0, 3 );
	if ( is_array( $args['lights'] ) ) {
		$by_key = array();
		foreach ( $r['items'] as $it ) {
			$by_key[ $it['key'] ] = $it;
		}
		$lights = array();
		foreach ( $args['lights'] as $k ) {
			if ( isset( $by_key[ $k ] ) ) {
				$lights[] = $by_key[ $k ];
			}
		}
	}

	$cta_texts = is_array( $args['cta_texts'] ) ? $args['cta_texts'] : array(
		'good'  => array(
			__( 'Gut gemacht. Wollen Sie den Rest auch so sicher haben?', 'meit' ),
			__( 'Gefälschte Absender sind nur ein Weg für Betrüger. Wir prüfen auch Postfächer, Anmeldung und Geräte.', 'meit' ),
			__( 'Sicherheit besprechen', 'meit' ),
		),
		'other' => array(
			__( 'Wir richten SPF, DKIM und DMARC für Sie ein.', 'meit' ),
			__( 'Sauber und Schritt für Schritt, ohne dass Ihre eigenen Mails hängen bleiben. Das geht bei Microsoft 365, Google Workspace und anderen Anbietern.', 'meit' ),
			__( 'Einrichtung anfragen', 'meit' ),
		),
	);
	$cta_text = 'good' === $r['grade'] ? $cta_texts['good'] : $cta_texts['other'];

	$contact = $args['cta'] ? meit_mailcheck_contact_url() : '';
	$uid     = wp_unique_id( 'meitmcr-' );

	ob_start();
	?>
	<div class="meit-mc__result" data-grade="<?php echo esc_attr( $r['grade'] ); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr( $uid ); ?>">
		<div class="meit-mc__verdict">
			<span class="meit-mc__seal" aria-hidden="true"><?php echo meit_icon( $v[2] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<div class="meit-mc__verdict-text">
				<p class="meit-mc__for"><?php esc_html_e( 'Ergebnis für', 'meit' ); ?> <strong><?php echo esc_html( $domain ); ?></strong></p>
				<<?php echo esc_attr( $h_res ); ?> class="meit-mc__grade" id="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $v[0] ); ?></<?php echo esc_attr( $h_res ); ?>>
				<p class="meit-mc__lead"><?php echo esc_html( $v[1] ); ?></p>
			</div>
			<ul class="meit-mc__lights" aria-label="<?php esc_attr_e( 'Überblick', 'meit' ); ?>">
				<?php foreach ( $lights as $i => $it ) : ?>
					<li data-status="<?php echo esc_attr( $it['status'] ); ?>" style="--i:<?php echo (int) $i; ?>">
						<span class="meit-mc__light" aria-hidden="true"><?php echo meit_icon( $status_icon[ $it['status'] ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<strong><?php echo esc_html( $it['name'] ); ?></strong>
						<span><?php echo esc_html( $it['label'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<?php foreach ( $r['notes'] as $note ) : ?>
			<p class="meit-mc__warning"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php echo esc_html( $note ); ?></span></p>
		<?php endforeach; ?>

		<div class="meit-mc__items">
			<?php foreach ( $r['items'] as $i => $it ) : ?>
				<article class="meit-mc__item" data-status="<?php echo esc_attr( $it['status'] ); ?>" data-key="<?php echo esc_attr( $it['key'] ); ?>" style="--i:<?php echo (int) $i; ?>">
					<div class="meit-mc__item-head">
						<<?php echo esc_attr( $h_item ); ?> class="meit-mc__item-title"><?php echo esc_html( $it['name'] ); ?> <span><?php echo esc_html( $it['question'] ); ?></span></<?php echo esc_attr( $h_item ); ?>>
						<span class="meit-mc__badge"><?php echo meit_icon( $status_icon[ $it['status'] ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $it['label'] ); ?></span>
					</div>
					<p class="meit-mc__summary"><?php echo esc_html( $it['summary'] ); ?></p>
					<?php if ( $it['notes'] ) : ?>
						<ul class="meit-mc__notes">
							<?php foreach ( $it['notes'] as $n ) : ?>
								<li data-type="<?php echo esc_attr( $n[0] ); ?>"><?php echo esc_html( $n[1] ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( $it['fix'] || $it['record'] || ! empty( $it['code'] ) ) : ?>
						<div class="meit-mc__fix">
							<p class="meit-mc__fix-title"><?php echo meit_icon( 'tool' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'So beheben Sie das', 'meit' ); ?></p>
							<?php if ( $it['fix'] ) : ?>
								<p><?php echo esc_html( $it['fix'] ); ?></p>
							<?php endif; ?>
							<?php if ( $it['record'] ) : ?>
								<dl class="meit-mc__rec">
									<div><dt><?php esc_html_e( 'Name', 'meit' ); ?></dt><dd><code><?php echo esc_html( $it['record'][0] ); ?></code></dd></div>
									<div><dt><?php esc_html_e( 'Typ', 'meit' ); ?></dt><dd><code><?php echo esc_html( $it['record'][1] ); ?></code></dd></div>
									<div class="meit-mc__rec-value"><dt><?php esc_html_e( 'Wert', 'meit' ); ?></dt><dd><code data-mc-copy><?php echo esc_html( $it['record'][2] ); ?></code></dd></div>
								</dl>
								<p class="meit-mc__fix-hint"><?php echo esc_html( $args['fix_hint'] ); ?></p>
							<?php endif; ?>
							<?php foreach ( (array) ( isset( $it['code'] ) ? $it['code'] : array() ) as $snip ) : ?>
								<div class="meit-mc__snippet">
									<p class="meit-mc__snippet-label"><?php echo esc_html( $snip[0] ); ?></p>
									<div class="meit-mc__snippet-body"><code data-mc-copy><?php echo esc_html( $snip[1] ); ?></code></div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $it['raw']['values'] ) ) : ?>
						<details class="meit-mc__raw">
							<summary><?php echo esc_html( isset( $it['raw']['label'] ) ? $it['raw']['label'] : __( 'Gefundene Einträge anzeigen', 'meit' ) ); ?></summary>
							<p class="meit-mc__raw-name"><?php echo esc_html( $it['raw']['name'] ); ?></p>
							<?php foreach ( array_slice( $it['raw']['values'], 0, 8 ) as $val ) : ?>
								<code><?php echo esc_html( mb_strimwidth( (string) $val, 0, 600, '…' ) ); ?></code>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ( $contact ) : ?>
			<div class="meit-mc__cta">
				<div>
					<p class="meit-mc__cta-title"><?php echo esc_html( $cta_text[0] ); ?></p>
					<p><?php echo esc_html( $cta_text[1] ); ?></p>
				</div>
				<a class="btn" href="<?php echo esc_url( $contact ); ?>"><span><?php echo esc_html( $cta_text[2] ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Hinweis statt Ergebnis (ungültige Eingabe, Limit, Fehler).
 *
 * @param string $msg Text.
 * @return string
 */
function meit_mailcheck_render_message( $msg ) {
	return '<p class="meit-mc__error" role="alert">' . meit_icon( 'alert' ) . ' <span>' . esc_html( $msg ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Prüfung mit Begrenzung (für REST und Formular ohne JavaScript).
 *
 * @param string $input    Eingabe.
 * @param string $selector Selektor.
 * @param array  $args     Anzeige.
 * @return array [ 'ok' => bool, 'status' => HTTP-Code, 'html' => …, 'grade' => … ]
 */
function meit_mailcheck_handle( $input, $selector, $args = array() ) {
	if ( ! function_exists( 'dns_get_record' ) && ! has_filter( 'meit_mailcheck_dns' ) ) {
		return array(
			'ok'     => false,
			'status' => 503,
			'html'   => meit_mailcheck_render_message( __( 'Der E-Mail-Check ist auf diesem Server gerade nicht verfügbar. Rufen Sie uns gerne an, wir sehen uns Ihre Domain an.', 'meit' ) ),
		);
	}
	$domain = meit_mailcheck_normalize( $input );
	if ( '' === $domain ) {
		return array(
			'ok'     => false,
			'status' => 400,
			'html'   => meit_mailcheck_render_message( __( 'Bitte geben Sie eine Domain wie firma.at oder eine E-Mail-Adresse wie office@firma.at ein.', 'meit' ) ),
		);
	}
	$limits = (array) apply_filters(
		'meit_mailcheck_limits',
		array(
			'hour' => 20,
			'day'  => 1500,
		)
	);
	if ( ! meit_rate_hit( 'mailcheck-' . gmdate( 'YmdH' ), (int) $limits['hour'], HOUR_IN_SECONDS ) || ! meit_rate_hit( 'mailcheck-all-' . gmdate( 'Ymd' ), (int) $limits['day'], DAY_IN_SECONDS, false ) ) {
		return array(
			'ok'     => false,
			'status' => 429,
			'html'   => meit_mailcheck_render_message( __( 'Für den Moment sind genug Prüfungen gelaufen. Bitte versuchen Sie es in einer Stunde noch einmal, oder rufen Sie uns an.', 'meit' ) ),
		);
	}
	$result = meit_mailcheck_run( $domain, meit_mailcheck_selector( $selector ) );
	return array(
		'ok'     => true,
		'status' => 200,
		'domain' => $domain,
		'grade'  => $result['grade'],
		'html'   => meit_mailcheck_render_result( $result, $args ),
	);
}

/* ---------- Block ---------- */

/**
 * Block „E-Mail-Check“ ausgeben.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_mailcheck( $a ) {
	static $count = 0;
	++$count;
	$a   = wp_parse_args(
		(array) $a,
		array(
			'title' => 'Wie gut ist Ihre E-Mail-Domain gegen Fälschung geschützt?',
			'intro' => 'Geben Sie Ihre Domain oder E-Mail-Adresse ein. Der Check liest die öffentlichen DNS-Einträge für SPF, DKIM und DMARC und sagt Ihnen in einfachen Worten, was passt und was fehlt.',
			'level' => 2,
			'cta'   => true,
		)
	);
	$tag = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$uid = wp_unique_id( 'meitmc-' );

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-mailcheck' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	// Ohne JavaScript: Formular schickt ?mailcheck=… – Ergebnis gleich mit der Seite (nur im ersten Block).
	$value  = '';
	$sel    = '';
	$result = '';
	if ( 1 === $count && isset( $_GET['mailcheck'] ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$value = sanitize_text_field( wp_unslash( $_GET['mailcheck'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$sel   = isset( $_GET['dkim'] ) ? meit_mailcheck_selector( sanitize_text_field( wp_unslash( $_GET['dkim'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		// Von einer fremden Seite hierher geschickt: Domain nur vorausfüllen, die Prüfung startet der Besucher selbst.
		if ( meit_same_site_request() ) {
			$res    = meit_mailcheck_handle(
				$value,
				$sel,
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
		<p class="meit-mc__eyebrow"><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'E-Mail-Sicherheits-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-mc__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-mc__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<form class="meit-mc__form" method="get" action="<?php echo esc_url( $action ); ?>#<?php echo esc_attr( $uid ); ?>-out" data-mc-form novalidate>
		<label class="meit-mc__label" for="<?php echo esc_attr( $uid ); ?>-in"><?php esc_html_e( 'Domain oder E-Mail-Adresse', 'meit' ); ?></label>
		<div class="meit-mc__field">
			<span class="meit-mc__at" aria-hidden="true">@</span>
			<input id="<?php echo esc_attr( $uid ); ?>-in" name="mailcheck" type="text" inputmode="email" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="go" maxlength="254" required placeholder="<?php esc_attr_e( 'firma.at oder office@firma.at', 'meit' ); ?>" value="<?php echo esc_attr( $value ); ?>" data-mc-input aria-describedby="<?php echo esc_attr( $uid ); ?>-privacy">
			<button type="submit" class="btn meit-mc__go" data-mc-go><span><?php esc_html_e( 'Prüfen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<details class="meit-mc__more"<?php echo '' !== $sel ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Eigenen DKIM-Selektor prüfen (optional)', 'meit' ); ?></summary>
			<label class="meit-mc__label meit-mc__label--small" for="<?php echo esc_attr( $uid ); ?>-sel"><?php esc_html_e( 'Selektor (steht im Mail-Kopf bei „DKIM-Signature“ nach „s=“)', 'meit' ); ?></label>
			<input id="<?php echo esc_attr( $uid ); ?>-sel" class="meit-mc__sel" name="dkim" type="text" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="63" placeholder="<?php esc_attr_e( 'z. B. selector1', 'meit' ); ?>" value="<?php echo esc_attr( $sel ); ?>" data-mc-selector>
		</details>
		<p class="meit-mc__privacy" id="<?php echo esc_attr( $uid ); ?>-privacy"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Geprüft werden nur öffentliche DNS-Einträge. Es wird keine Mail verschickt und die Domain nicht gespeichert.', 'meit' ); ?></span></p>
	</form>

	<div class="meit-mc__progress" data-mc-progress hidden aria-hidden="true">
		<span class="meit-mc__scan"></span>
		<ol>
			<li><?php esc_html_e( 'Postfach (MX)', 'meit' ); ?></li>
			<li><?php esc_html_e( 'SPF', 'meit' ); ?></li>
			<li><?php esc_html_e( 'DKIM', 'meit' ); ?></li>
			<li><?php esc_html_e( 'DMARC', 'meit' ); ?></li>
		</ol>
	</div>
	<p class="screen-reader-text" role="status" aria-live="polite" data-mc-live></p>
	<div class="meit-mc__out" id="<?php echo esc_attr( $uid ); ?>-out" data-mc-out><?php echo $result; // phpcs:ignore WordPress.Security.EscapeOutput -- in meit_mailcheck_render_result() maskiert ?></div>

	<div class="meit-mc__explain"<?php echo '' !== $result ? ' hidden' : ''; ?> data-mc-explain>
		<div>
			<p class="meit-mc__explain-name">SPF</p>
			<p><?php esc_html_e( 'Die Gästeliste: Welche Server dürfen Mails mit Ihrer Absenderadresse verschicken?', 'meit' ); ?></p>
		</div>
		<div>
			<p class="meit-mc__explain-name">DKIM</p>
			<p><?php esc_html_e( 'Das Siegel: Eine digitale Unterschrift beweist, dass die Mail von Ihnen kommt und unverändert ist.', 'meit' ); ?></p>
		</div>
		<div>
			<p class="meit-mc__explain-name">DMARC</p>
			<p><?php esc_html_e( 'Die Hausordnung: Was soll der Empfänger mit Mails tun, die beides nicht bestehen: zustellen, Spam oder ablehnen?', 'meit' ); ?></p>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-mc' ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-mc"';
	}
	$labels = array(
		'empty'   => __( 'Bitte geben Sie eine Domain wie firma.at oder eine E-Mail-Adresse ein.', 'meit' ),
		'busy'    => __( 'Prüfe DNS-Einträge …', 'meit' ),
		/* translators: %s: Ergebnis */
		'done'    => __( 'Prüfung fertig: %s', 'meit' ),
		'failed'  => __( 'Die Prüfung hat nicht geklappt. Bitte versuchen Sie es noch einmal.', 'meit' ),
		'copy'    => __( 'Kopieren', 'meit' ),
		'copied'  => __( 'Kopiert', 'meit' ),
	);
	return '<div ' . $attrs . ' data-meit-mailcheck data-mc-rest="' . esc_url( rest_url( 'meit/v1/mailcheck' ) ) . '" data-mc-level="' . (int) $a['level'] . '" data-mc-cta="' . ( $a['cta'] ? '1' : '0' ) . '" data-mc-labels="' . esc_attr( wp_json_encode( $labels ) ) . '">' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-mailcheck',
			MEIT_URI . '/assets/js/mailcheck.js',
			array(),
			meit_asset_version( 'assets/js/mailcheck.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/mailcheck',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie gut ist Ihre E-Mail-Domain gegen Fälschung geschützt?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Geben Sie Ihre Domain oder E-Mail-Adresse ein. Der Check liest die öffentlichen DNS-Einträge für SPF, DKIM und DMARC und sagt Ihnen in einfachen Worten, was passt und was fehlt.',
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
				'render_callback' => 'meit_render_mailcheck',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/mailcheck';
		return $blocks;
	}
);

/* ---------- REST ---------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meit/v1',
			'/mailcheck',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'domain'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'selector' => array(
						'type'    => 'string',
						'default' => '',
					),
					'level'    => array(
						'type'    => 'integer',
						'default' => 2,
					),
					'cta'      => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					if ( ! meit_same_origin( $request ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 403 );
					}
					$res = meit_mailcheck_handle(
						meit_scalar( $request->get_param( 'domain' ) ),
						meit_scalar( $request->get_param( 'selector' ) ),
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

/* Ergebnis-Adressen (?mailcheck=…) nicht in Suchmaschinen. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( isset( $_GET['mailcheck'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
