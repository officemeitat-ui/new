<?php
/**
 * Sicherung – Installer für Umzugspakete (läuft ohne WordPress).
 *
 * Diese Datei ist eine Vorlage. Das Plugin erzeugt daraus beim Erstellen
 * eines Umzugspakets eine fertige installer.php mit eingebauter
 * Konfiguration und den benötigten Bibliotheksklassen. Die Vorlage selbst
 * tut nichts (keine Konfiguration => sofortiger Abbruch).
 *
 * Ablauf: Zugangsschlüssel -> Prüfung -> neue Datenbank und Adresse ->
 * Archiv entpacken -> SQL einspielen -> Adressen und Pfade ersetzen
 * (serialisierungssicher) -> wp-config.php anpassen -> sperren -> aufräumen.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

define( 'SICHERUNG_STANDALONE', true );
define( 'SICHERUNG_INSTALLER', true );

@ini_set( 'display_errors', '0' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet
error_reporting( E_ALL & ~E_DEPRECATED ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions

$sicherung_config = json_decode( base64_decode( '@@SICHERUNG_CONFIG@@' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
if ( ! is_array( $sicherung_config ) || empty( $sicherung_config['key_hash'] ) || empty( $sicherung_config['key_salt'] ) ) {
	header( 'HTTP/1.1 403 Forbidden' );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'Dieser Installer ist nicht konfiguriert.';
	exit;
}

// @@SICHERUNG_LIB@@

/**
 * The installer application.
 */
class Sicherung_Installer {

	/**
	 * Installer file.
	 *
	 * @var string
	 */
	private $file;

	/**
	 * Folder of the installer (= target folder of the site).
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * Configuration.
	 *
	 * @var array
	 */
	private $config;

	/**
	 * Hash used for file names of this installer.
	 *
	 * @var string
	 */
	private $tag;

	/**
	 * State store.
	 *
	 * @var Sicherung_State_Store
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param string $file   Installer file.
	 * @param array  $config Configuration.
	 */
	public function __construct( $file, array $config ) {
		$this->file   = Sicherung_Util::normalize_path( $file );
		$this->dir    = Sicherung_Util::normalize_path( dirname( $file ) );
		$this->config = $config;
		$this->tag    = substr( hash( 'sha256', $config['key_salt'] . '|' . $config['id'] ), 0, 12 );
		$this->store  = new Sicherung_State_Store( $this->dir . '/sicherung-installer-state-' . $this->tag . '.php', true );
	}

	/**
	 * Path of the lock file.
	 *
	 * @return string
	 */
	private function lock_file() {
		return $this->dir . '/sicherung-installer.lock';
	}

	/**
	 * Path of the temporary SQL file.
	 *
	 * @return string
	 */
	private function sql_file() {
		return $this->dir . '/sicherung-tmp-' . $this->tag . '.sql.php';
	}

	/**
	 * Path of the failed-login counter.
	 *
	 * @return string
	 */
	private function fail_file() {
		return $this->dir . '/sicherung-installer-fail-' . $this->tag . '.php';
	}

	/**
	 * Whether the installer is locked after a successful install.
	 *
	 * @return bool
	 */
	private function locked() {
		return is_file( $this->lock_file() );
	}

	/**
	 * Escapes for HTML.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private static function h( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Entry point.
	 *
	 * @return void
	 */
	public function handle() {
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Frame-Options: DENY' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate' );
		if ( is_file( $this->dir . '/' . Sicherung_Storage_Marker::NAME ) ) {
			header( 'HTTP/1.1 403 Forbidden' );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'Der Installer liegt noch im Sicherungsordner. Bitte installer.php und das Archiv auf den neuen Server kopieren.';
			exit;
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$this->ajax();
			return;
		}
		$this->page();
	}

	/**
	 * Sends a JSON response and stops.
	 *
	 * @param array $data   Data.
	 * @param int   $status HTTP status.
	 * @return void
	 */
	private function json( array $data, $status = 200 ) {
		if ( function_exists( 'http_response_code' ) ) {
			http_response_code( $status );
		}
		header( 'Content-Type: application/json; charset=utf-8' );
		echo json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR );
		exit;
	}

	/**
	 * POST value as string.
	 *
	 * @param string $name Field.
	 * @return string
	 */
	private static function post( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- standalone installer, protected by the access key.
		return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? trim( (string) $_POST[ $name ] ) : '';
	}

	/**
	 * Checks the access key with a simple brute force protection.
	 *
	 * @return void Sends an error response if the key is wrong.
	 */
	private function require_key() {
		$fail = new Sicherung_State_Store( $this->fail_file(), true );
		$data = $fail->load();
		$now  = time();
		if ( ! is_array( $data ) || $data['since'] < $now - 900 ) {
			$data = array(
				'since' => $now,
				'count' => 0,
			);
		}
		if ( $data['count'] >= 20 ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Zu viele falsche Versuche. Bitte 15 Minuten warten.',
				),
				429
			);
		}
		$key = self::post( 'key' );
		if ( '' === $key || ! hash_equals( (string) $this->config['key_hash'], Sicherung_Util::key_hash( $key, $this->config['key_salt'] ) ) ) {
			$data['count']++;
			$fail->save( $data );
			usleep( 1500000 );
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Der Zugangsschlüssel ist falsch.',
					'auth'  => false,
				),
				403
			);
		}
		if ( $data['count'] > 0 ) {
			$fail->delete();
		}
	}

	/**
	 * Finds the archive: configured name or any ZIP with the right manifest.
	 *
	 * @return string|null Absolute path.
	 */
	private function archive_path() {
		$named = $this->dir . '/' . basename( (string) $this->config['archive'] );
		if ( is_file( $named ) ) {
			return $named;
		}
		$candidates = glob( $this->dir . '/*.zip' );
		if ( ! $candidates ) {
			return null;
		}
		foreach ( array_slice( $candidates, 0, 20 ) as $zip ) {
			$raw = Sicherung_Extractor::read_entry( $zip, 'sicherung-data/manifest.json' );
			$man = is_string( $raw ) ? json_decode( $raw, true ) : null;
			if ( is_array( $man ) && isset( $man['id'] ) && $man['id'] === $this->config['id'] ) {
				return Sicherung_Util::normalize_path( $zip );
			}
		}
		return null;
	}

	/**
	 * Guess of the new site address from the current request.
	 *
	 * @return string
	 */
	private function guess_url() {
		$https = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== strtolower( (string) $_SERVER['HTTPS'] ) )
			|| ( isset( $_SERVER['SERVER_PORT'] ) && 443 === (int) $_SERVER['SERVER_PORT'] )
			|| ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) );
		$host  = isset( $_SERVER['HTTP_HOST'] ) ? preg_replace( '/[^A-Za-z0-9.\-:\[\]]/', '', (string) $_SERVER['HTTP_HOST'] ) : 'localhost';
		$path  = isset( $_SERVER['SCRIPT_NAME'] ) ? dirname( (string) $_SERVER['SCRIPT_NAME'] ) : '/';
		$path  = rtrim( str_replace( '\\', '/', $path ), '/' );
		return ( $https ? 'https' : 'http' ) . '://' . $host . $path;
	}

	/**
	 * Environment checks.
	 *
	 * @param string|null $archive Archive path.
	 * @return array
	 */
	private function checks( $archive ) {
		$checks   = array();
		$checks[] = array(
			'label' => 'PHP-Version',
			'ok'    => version_compare( PHP_VERSION, '7.4', '>=' ),
			'text'  => PHP_VERSION . ( '' !== $this->config['php_version'] ? ' (alte Website: ' . $this->config['php_version'] . ')' : '' ),
		);
		$checks[] = array(
			'label' => 'ZipArchive',
			'ok'    => class_exists( 'ZipArchive' ),
			'text'  => class_exists( 'ZipArchive' ) ? 'vorhanden' : 'fehlt – bitte beim Hoster aktivieren lassen',
		);
		$checks[] = array(
			'label' => 'MySQLi',
			'ok'    => function_exists( 'mysqli_init' ),
			'text'  => function_exists( 'mysqli_init' ) ? 'vorhanden' : 'fehlt',
		);
		$checks[] = array(
			'label' => 'Archiv',
			'ok'    => null !== $archive,
			'text'  => null !== $archive ? basename( $archive ) . ' (' . Sicherung_Util::format_bytes( filesize( $archive ) ) . ')' : 'nicht gefunden – bitte ' . $this->config['archive'] . ' in diesen Ordner hochladen',
		);
		$checks[] = array(
			'label' => 'Schreibrechte',
			'ok'    => is_writable( $this->dir ),
			'text'  => is_writable( $this->dir ) ? 'Ordner ist beschreibbar' : 'Ordner ist nicht beschreibbar',
		);
		$free = function_exists( 'disk_free_space' ) ? @disk_free_space( $this->dir ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false !== $free && null !== $archive ) {
			$need     = filesize( $archive ) * 2.5;
			$checks[] = array(
				'label' => 'Speicherplatz',
				'ok'    => $free > $need,
				'warn'  => true,
				'text'  => Sicherung_Util::format_bytes( $free ) . ' frei' . ( $free > $need ? '' : ' – eventuell zu wenig (ca. ' . Sicherung_Util::format_bytes( $need ) . ' empfohlen)' ),
			);
		}
		$checks[] = array(
			'label' => 'Zeitlimit',
			'ok'    => true,
			'text'  => ( (int) ini_get( 'max_execution_time' ) ) . ' s pro Aufruf, Speicher ' . ini_get( 'memory_limit' ),
		);
		if ( ! empty( $this->config['multisite'] ) ) {
			$checks[] = array(
				'label' => 'Multisite',
				'ok'    => false,
				'warn'  => true,
				'text'  => 'Die alte Website ist ein Multisite-Netzwerk. Umzüge von Multisite werden nicht unterstützt.',
			);
		}
		return $checks;
	}

	/**
	 * Files that would be overwritten.
	 *
	 * @return bool
	 */
	private function has_existing_site() {
		$rel = '' !== $this->config['abspath_rel'] ? $this->config['abspath_rel'] . '/' : '';
		return is_file( $this->dir . '/' . $rel . 'wp-config.php' ) || is_file( $this->dir . '/' . $rel . 'wp-settings.php' );
	}

	/**
	 * Summary of the state for the browser (never contains credentials).
	 *
	 * @param array|null $state State.
	 * @return array|null
	 */
	private function public_state( $state ) {
		if ( ! is_array( $state ) ) {
			return null;
		}
		return array(
			'status'   => $state['status'],
			'phase'    => $state['phase'],
			'progress' => $this->progress( $state ),
			'message'  => $state['message'],
			'error'    => $state['error'],
			'log'      => array_slice( $state['log'], -12 ),
			'result'   => isset( $state['result'] ) ? $state['result'] : null,
		);
	}

	/**
	 * Progress in percent.
	 *
	 * @param array $state State.
	 * @return int
	 */
	private function progress( array $state ) {
		if ( 'done' === $state['status'] ) {
			return 100;
		}
		$weights = array(
			'extract'  => 40,
			'sql'      => 5,
			'import'   => 35,
			'replace'  => 15,
			'config'   => 3,
			'finalize' => 2,
		);
		$done    = 0;
		$seen    = false;
		foreach ( $weights as $p => $w ) {
			if ( $p === $state['phase'] ) {
				$seen = true;
				$frac = 0;
				if ( 'extract' === $p && $state['extract'] ) {
					$frac = Sicherung_Extractor::progress( $state['extract'] );
				} elseif ( 'import' === $p && $state['import'] ) {
					$frac = Sicherung_Importer::progress( $state['import'] );
				} elseif ( 'replace' === $p && $state['replace'] ) {
					$frac = Sicherung_Db_Replacer::progress( $state['replace'] );
				} elseif ( 'sql' === $p && $state['sql'] && $state['sql']['size'] > 0 ) {
					$frac = $state['sql']['done'] / $state['sql']['size'];
				}
				$done += $w * $frac;
			} elseif ( ! $seen ) {
				$done += $w;
			}
		}
		return (int) min( 99, floor( $done ) );
	}

	/**
	 * Reads and validates the database fields of the request.
	 *
	 * @return array array( host, name, user, password )
	 */
	private function db_fields() {
		return array(
			'host'     => self::post( 'db_host' ),
			'name'     => self::post( 'db_name' ),
			'user'     => self::post( 'db_user' ),
			// Passwords are not trimmed.
			'password' => isset( $_POST['db_pass'] ) && is_string( $_POST['db_pass'] ) ? (string) $_POST['db_pass'] : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
	}

	/**
	 * Connects to the database.
	 *
	 * @param array  $db    Fields.
	 * @param string $error Error message.
	 * @return Sicherung_Db_Mysqli|null
	 */
	private function connect( array $db, &$error ) {
		if ( '' === $db['host'] || '' === $db['name'] || '' === $db['user'] ) {
			$error = 'Bitte Datenbank-Server, Datenbankname und Benutzer angeben.';
			return null;
		}
		$conn = Sicherung_Db_Mysqli::connect( $db['host'], $db['user'], $db['password'], $db['name'], $error );
		if ( ! $conn ) {
			$error = 'Verbindung zur Datenbank fehlgeschlagen: ' . $error;
		}
		return $conn;
	}

	/**
	 * Handles AJAX requests.
	 *
	 * @return void
	 */
	private function ajax() {
		$action = self::post( 'action' );
		$this->require_key();
		if ( 'auth' === $action ) {
			$archive = $this->archive_path();
			$this->json(
				array(
					'ok'       => true,
					'locked'   => $this->locked(),
					'info'     => array(
						'name'       => $this->config['name'],
						'home'       => $this->config['home'],
						'created'    => gmdate( 'd.m.Y H:i', (int) $this->config['created'] ) . ' UTC',
						'wp_version' => $this->config['wp_version'],
						'prefix'     => $this->config['prefix'],
						'tables'     => count( $this->config['tables'] ),
					),
					'checks'   => $this->checks( $archive ),
					'existing' => $this->has_existing_site(),
					'defaults' => array(
						'url'  => $this->guess_url(),
						'path' => $this->dir,
					),
					'state'    => $this->public_state( $this->store->load() ),
				)
			);
		}
		if ( 'cleanup' === $action ) {
			$this->cleanup( '1' === self::post( 'archive' ) );
		}
		if ( $this->locked() ) {
			$this->json(
				array(
					'ok'     => false,
					'locked' => true,
					'error'  => 'Die Installation ist abgeschlossen. Der Installer ist gesperrt.',
				),
				409
			);
		}
		switch ( $action ) {
			case 'dbcheck':
				$db   = $this->db_fields();
				$conn = $this->connect( $db, $error );
				if ( ! $conn ) {
					$this->json(
						array(
							'ok'    => false,
							'error' => $error,
						)
					);
				}
				$tables = Sicherung_Db_Tools::list_tables( $conn, (string) $this->config['prefix'] );
				$server = $conn->server_version();
				$conn->close();
				$this->json(
					array(
						'ok'       => true,
						'server'   => $server,
						'existing' => count( $tables ),
					)
				);
				break;
			case 'start':
				$this->start();
				break;
			case 'step':
				$this->step();
				break;
			case 'reset':
				$state = $this->store->load();
				if ( is_array( $state ) && 'running' === $state['status'] ) {
					$this->json(
						array(
							'ok'    => false,
							'error' => 'Der Vorgang läuft noch.',
						)
					);
				}
				$this->store->delete();
				@unlink( $this->sql_file() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$this->json( array( 'ok' => true ) );
				break;
		}
		$this->json(
			array(
				'ok'    => false,
				'error' => 'Unbekannte Aktion.',
			),
			400
		);
	}

	/**
	 * Validates the form and creates the state.
	 *
	 * @return void
	 */
	private function start() {
		$existing = $this->store->load();
		if ( is_array( $existing ) && 'running' === $existing['status'] ) {
			$this->json(
				array(
					'ok'    => true,
					'state' => $this->public_state( $existing ),
				)
			);
		}
		$archive = $this->archive_path();
		if ( null === $archive ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Das Archiv wurde nicht gefunden.',
				)
			);
		}
		foreach ( $this->checks( $archive ) as $c ) {
			if ( ! $c['ok'] && empty( $c['warn'] ) ) {
				$this->json(
					array(
						'ok'    => false,
						'error' => 'Voraussetzung fehlt: ' . $c['label'] . ' – ' . $c['text'],
					)
				);
			}
		}
		$url = rtrim( self::post( 'url' ), '/' );
		if ( ! preg_match( '#^https?://[^\s/?\#]+(/[^\s?\#]*)?$#i', $url ) ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Bitte eine gültige neue Adresse angeben, z. B. https://www.beispiel.at',
				)
			);
		}
		$db   = $this->db_fields();
		$conn = $this->connect( $db, $error );
		if ( ! $conn ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => $error,
				)
			);
		}
		$tables = Sicherung_Db_Tools::list_tables( $conn, (string) $this->config['prefix'] );
		$conn->close();
		if ( count( $tables ) > 0 && '1' !== self::post( 'confirm_db' ) ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'In der Datenbank gibt es schon Tabellen mit dem Präfix ' . $this->config['prefix'] . '. Bitte das Überschreiben bestätigen.',
				)
			);
		}
		if ( $this->has_existing_site() && '1' !== self::post( 'confirm_files' ) ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'In diesem Ordner liegt schon eine WordPress-Installation. Bitte das Überschreiben bestätigen.',
				)
			);
		}
		$old_home    = rtrim( (string) $this->config['home'], '/' );
		$old_siteurl = rtrim( (string) $this->config['siteurl'], '/' );
		$new_siteurl = $url;
		if ( '' !== $old_siteurl && 0 === strpos( $old_siteurl, $old_home ) ) {
			$new_siteurl = $url . substr( $old_siteurl, strlen( $old_home ) );
		}
		$state = array(
			'status'    => 'running',
			'phase'     => 'extract',
			'started'   => time(),
			'updated'   => time(),
			'archive'   => basename( $archive ),
			'db'        => $db,
			'new_home'  => $url,
			'new_siteurl' => $new_siteurl,
			'new_path'  => $this->dir,
			'htaccess'  => '1' === self::post( 'fresh_htaccess' ) ? 'fresh' : 'adjust',
			'extract'   => null,
			'sql'       => null,
			'import'    => null,
			'replace'   => null,
			'log'       => array(),
			'message'   => 'Start …',
			'error'     => '',
			'result'    => null,
			'step_open' => false,
			'factor'    => 1.0,
		);
		$this->log( $state, 'Umzug gestartet: ' . $old_home . ' → ' . $url );
		if ( ! $this->store->save( $state ) ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Statusdatei kann nicht geschrieben werden (Schreibrechte?).',
				)
			);
		}
		$this->json(
			array(
				'ok'    => true,
				'state' => $this->public_state( $state ),
			)
		);
	}

	/**
	 * Adds a log line.
	 *
	 * @param array  $state State.
	 * @param string $text  Text.
	 * @return void
	 */
	private function log( array &$state, $text ) {
		$state['log'][] = gmdate( 'H:i:s' ) . ' ' . $text;
		if ( count( $state['log'] ) > 200 ) {
			$state['log'] = array_slice( $state['log'], -200 );
		}
	}

	/**
	 * Runs one step.
	 *
	 * @return void
	 */
	private function step() {
		if ( ! $this->store->lock() ) {
			$this->json(
				array(
					'ok'   => true,
					'busy' => true,
				)
			);
		}
		$state = $this->store->load();
		if ( ! is_array( $state ) ) {
			$this->store->unlock();
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Kein laufender Vorgang.',
				)
			);
		}
		if ( 'running' === $state['status'] ) {
			if ( ! empty( $state['step_open'] ) ) {
				// The previous request was stopped by the server: be careful.
				$state['factor'] = max( 0.25, $state['factor'] / 2 );
				if ( is_array( $state['import'] ) ) {
					$state['import']['recovering'] = true;
				}
				$this->log( $state, 'Der letzte Schritt wurde unterbrochen, es geht mit kürzeren Schritten weiter.' );
			}
			$state['step_open'] = true;
			$this->store->save( $state );
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			ignore_user_abort( true );
			$secs = Sicherung_Util::step_seconds( 0 ) * $state['factor'];
			// The browser may ask for shorter steps (never longer ones).
			$want = self::post( 'seconds' );
			if ( '' !== $want && is_numeric( $want ) ) {
				$secs = max( 0.0, min( $secs, (float) $want ) );
			}
			$budget = new Sicherung_Budget( $secs );
			try {
				$first = true;
				while ( 'running' === $state['status'] && ( $first || ! $budget->exceeded() ) ) {
					$first = false;
					if ( ! $this->run_phase( $state, $budget ) ) {
						break;
					}
				}
			} catch ( Exception $e ) {
				$state['status'] = 'failed';
				$state['error']  = $e->getMessage();
				$this->log( $state, 'Fehler: ' . $e->getMessage() );
			}
			$state['step_open'] = false;
			$state['updated']   = time();
			$this->store->save( $state );
		}
		$this->store->unlock();
		$this->json(
			array(
				'ok'    => true,
				'state' => $this->public_state( $state ),
			)
		);
	}

	/**
	 * Database connection for the stored credentials.
	 *
	 * @param array $state State.
	 * @return Sicherung_Db_Mysqli
	 * @throws RuntimeException On errors.
	 */
	private function state_db( array $state ) {
		$conn = $this->connect( $state['db'], $error );
		if ( ! $conn ) {
			throw new RuntimeException( $error );
		}
		return $conn;
	}

	/**
	 * Replacement pairs for the move.
	 *
	 * @param array $state State.
	 * @return array
	 */
	private function pairs( array $state ) {
		$urls        = array();
		$old_home    = rtrim( (string) $this->config['home'], '/' );
		$old_siteurl = rtrim( (string) $this->config['siteurl'], '/' );
		if ( '' !== $old_siteurl && 0 !== strpos( $old_siteurl, $old_home ) ) {
			$urls[] = array( $old_siteurl, $state['new_siteurl'] );
		}
		$urls[]  = array( $old_home, $state['new_home'] );
		$paths   = array( array( (string) $this->config['root_path'], $state['new_path'] ) );
		return Sicherung_Search_Replace::build_pairs( $urls, $paths );
	}

	/**
	 * Whether an archive entry is not extracted.
	 *
	 * @param string $name Entry.
	 * @return bool
	 */
	public function skip_entry( $name ) {
		if ( 0 === strpos( $name, 'sicherung-data/' ) ) {
			return true;
		}
		$base = basename( $this->file );
		if ( $name === $base || $name === basename( (string) $this->config['archive'] ) ) {
			return true;
		}
		if ( false === strpos( $name, '/' ) && ( 0 === strpos( $name, 'sicherung-installer' ) || 0 === strpos( $name, 'sicherung-tmp-' ) ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Runs the current phase.
	 *
	 * @param array            $state  State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True if the phase is complete.
	 * @throws RuntimeException On errors.
	 */
	private function run_phase( array &$state, Sicherung_Budget $budget ) {
		$archive = $this->dir . '/' . $state['archive'];
		switch ( $state['phase'] ) {
			case 'extract':
				$state['message'] = 'Dateien werden entpackt …';
				if ( null === $state['extract'] ) {
					$state['extract'] = Sicherung_Extractor::initial_state();
					if ( is_file( $this->dir . '/.htaccess' ) ) {
						@copy( $this->dir . '/.htaccess', $this->dir . '/.htaccess.sicherung-vorher' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					}
				}
				$self      = $this;
				$extractor = new Sicherung_Extractor(
					$archive,
					$this->dir,
					function ( $name ) use ( $self ) {
						return $self->skip_entry( $name );
					}
				);
				if ( ! $extractor->run( $state['extract'], $budget ) ) {
					return false;
				}
				$this->log( $state, 'Dateien entpackt: ' . (int) $state['extract']['files'] . '.' );
				if ( $state['extract']['skipped_count'] > 0 ) {
					$this->log( $state, 'Übersprungen: ' . implode( ', ', array_slice( $state['extract']['skipped'], 0, 5 ) ) );
				}
				$state['phase'] = 'sql';
				return true;

			case 'sql':
				$state['message'] = 'Datenbank wird entpackt …';
				$zip   = Sicherung_Extractor::open( $archive );
				$entry = 'sicherung-data/database.sql';
				$stat  = $zip->statName( $entry );
				if ( false === $stat ) {
					$zip->close();
					throw new RuntimeException( 'Die Datenbank fehlt im Archiv.' );
				}
				if ( null === $state['sql'] ) {
					$state['sql'] = array(
						'done' => 0,
						'size' => (int) $stat['size'],
					);
				}
				$done     = (int) $state['sql']['done'];
				$complete = Sicherung_Extractor::copy_entry( $zip, $entry, $this->sql_file(), $done, $budget, "-- <?php exit; ?>\n", (int) $stat['size'] );
				$zip->close();
				$state['sql']['done'] = $done;
				if ( ! $complete ) {
					return false;
				}
				$state['phase'] = 'import';
				return true;

			case 'import':
				$state['message'] = 'Datenbank wird eingespielt …';
				if ( null === $state['import'] ) {
					$state['import'] = Sicherung_Importer::initial_state( $this->sql_file() );
				}
				$db       = $this->state_db( $state );
				$importer = new Sicherung_Importer(
					$db,
					$this->sql_file(),
					array(
						'prefix' => (string) $this->config['prefix'],
						'tables' => $this->config['tables'],
					)
				);
				$done = $importer->run( $state['import'], $budget );
				$db->close();
				if ( ! $done ) {
					return false;
				}
				$this->log( $state, 'Datenbank eingespielt: ' . (int) $state['import']['statements'] . ' Anweisungen.' );
				@unlink( $this->sql_file() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$state['phase'] = 'replace';
				return true;

			case 'replace':
				$state['message'] = 'Adressen und Pfade werden ersetzt …';
				$sr = new Sicherung_Search_Replace( $this->pairs( $state ) );
				if ( null === $state['replace'] ) {
					$state['replace'] = Sicherung_Db_Replacer::initial_state( $this->config['tables'] );
				}
				$db       = $this->state_db( $state );
				$replacer = new Sicherung_Db_Replacer( $db, $sr );
				$done     = $replacer->run( $state['replace'], $budget );
				$db->close();
				if ( ! $done ) {
					return false;
				}
				$this->log( $state, 'Suchen/Ersetzen: ' . (int) $state['replace']['changed'] . ' Zeilen geändert.' );
				if ( $state['replace']['skipped'] > 0 ) {
					$this->log( $state, 'Hinweis: ' . (int) $state['replace']['skipped'] . ' beschädigte serialisierte Werte wurden nicht verändert.' );
				}
				$state['phase'] = 'config';
				return true;

			case 'config':
				$state['message'] = 'wp-config.php wird angepasst …';
				$this->write_config( $state );
				$state['phase'] = 'finalize';
				return true;

			case 'finalize':
				$db     = $this->state_db( $state );
				$prefix = (string) $this->config['prefix'];
				$table  = Sicherung_Sql::ident( $prefix . 'options' );
				$db->execute( 'UPDATE ' . $table . ' SET option_value = ' . Sicherung_Sql::value( $state['new_home'] ) . " WHERE option_name = 'home'" );
				$db->execute( 'UPDATE ' . $table . ' SET option_value = ' . Sicherung_Sql::value( $state['new_siteurl'] ) . " WHERE option_name = 'siteurl'" );
				// Rewrite rules are rebuilt by WordPress on the next visit of the permalink settings.
				$db->execute( 'DELETE FROM ' . $table . " WHERE option_name = 'rewrite_rules'" );
				$db->close();
				@unlink( $this->sql_file() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				@file_put_contents( $this->lock_file(), 'Installiert am ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				$state['status']  = 'done';
				$state['phase']   = 'done';
				$state['message'] = 'Fertig.';
				$state['result']  = array(
					'home'  => $state['new_home'],
					'login' => rtrim( $state['new_siteurl'], '/' ) . '/wp-login.php',
				);
				$this->log( $state, 'Umzug abgeschlossen. Installer ist gesperrt.' );
				return true;
		}
		throw new RuntimeException( 'Unbekannter Schritt.' );
	}

	/**
	 * Updates wp-config.php, .htaccess and a few host specific files.
	 *
	 * @param array $state State.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	private function write_config( array &$state ) {
		$rel    = (string) $this->config['wp_config'];
		$rel    = ( '' !== $rel && Sicherung_Util::is_safe_relative_path( $rel ) ) ? $rel : 'wp-config.php';
		$file   = $this->dir . '/' . $rel;
		$plain  = array();
		$old_p  = rtrim( (string) $this->config['root_path'], '/' );
		if ( '' !== $old_p && $old_p !== $state['new_path'] ) {
			$plain[ $old_p ] = $state['new_path'];
		}
		$old_h = rtrim( (string) $this->config['home'], '/' );
		if ( '' !== $old_h && $old_h !== $state['new_home'] ) {
			$plain[ $old_h ] = $state['new_home'];
		}
		if ( is_file( $file ) ) {
			$content = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		} else {
			$sample = dirname( $file ) . '/wp-config-sample.php';
			if ( ! is_file( $sample ) ) {
				throw new RuntimeException( 'wp-config.php fehlt im Archiv und es gibt keine wp-config-sample.php.' );
			}
			$content = Sicherung_Wpconfig::fill_salts( (string) file_get_contents( $sample ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$content = Sicherung_Wpconfig::set_table_prefix( $content, (string) $this->config['prefix'] );
			$this->log( $state, 'wp-config.php wurde aus wp-config-sample.php neu erstellt.' );
		}
		$content = Sicherung_Wpconfig::rewrite( $content, $state['db'], $plain );
		if ( ! Sicherung_Util::atomic_write( $file, $content ) ) {
			throw new RuntimeException( 'wp-config.php kann nicht geschrieben werden.' );
		}
		$this->log( $state, 'wp-config.php angepasst (neue Datenbankdaten).' );

		// .htaccess: the old one may contain rules of the old host.
		$old_base = (string) parse_url( $old_h, PHP_URL_PATH );
		$new_base = (string) parse_url( $state['new_home'], PHP_URL_PATH );
		$ht       = $this->dir . '/.htaccess';
		if ( 'fresh' === $state['htaccess'] ) {
			if ( is_file( $ht ) ) {
				@copy( $ht, $this->dir . '/.htaccess.sicherung-alt' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$base = '/' . trim( $new_base, '/' ) . '/';
			$base = str_replace( '//', '/', $base );
			$rule = "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteBase " . $base . "\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . " . $base . "index.php [L]\n</IfModule>\n# END WordPress\n";
			@file_put_contents( $ht, $rule ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			$this->log( $state, '.htaccess neu angelegt (alte Datei: .htaccess.sicherung-alt).' );
		} elseif ( is_file( $ht ) ) {
			$content = (string) file_get_contents( $ht ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$new     = Sicherung_Wpconfig::rewrite_htaccess( strtr( $content, $plain ), $old_base, $new_base );
			if ( $new !== $content ) {
				@file_put_contents( $ht, $new ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				$this->log( $state, '.htaccess angepasst.' );
			}
		}
		// Files with absolute paths of the old server (e.g. Wordfence firewall).
		foreach ( array( '.user.ini', 'php.ini', 'wordfence-waf.php' ) as $name ) {
			$path = $this->dir . '/' . $name;
			if ( is_file( $path ) && $plain ) {
				$content = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				$new     = strtr( $content, $plain );
				if ( $new !== $content ) {
					@file_put_contents( $path, $new ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
					$this->log( $state, $name . ' angepasst (alter Pfad ersetzt).' );
				}
			}
		}
	}

	/**
	 * Deletes installer, state, temporary files and optionally the archive.
	 *
	 * @param bool $archive Also delete the archive.
	 * @return void
	 */
	private function cleanup( $archive ) {
		$state = $this->store->load();
		if ( is_array( $state ) && 'running' === $state['status'] && ! empty( $state['step_open'] ) && $state['updated'] > time() - 120 ) {
			$this->json(
				array(
					'ok'    => false,
					'error' => 'Der Vorgang läuft gerade. Bitte warten.',
				)
			);
		}
		$deleted = array();
		$files   = array( $this->store->path(), $this->store->path() . '.lock', $this->sql_file(), $this->fail_file(), $this->lock_file() );
		if ( $archive ) {
			$path = $this->archive_path();
			if ( $path ) {
				$files[] = $path;
			}
		}
		$files[] = $this->file;
		foreach ( $files as $f ) {
			if ( is_file( $f ) && @unlink( $f ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$deleted[] = basename( $f );
			}
		}
		foreach ( (array) glob( $this->dir . '/*' . Sicherung_Extractor::PART_SUFFIX ) as $part ) {
			@unlink( (string) $part ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$this->json(
			array(
				'ok'        => true,
				'deleted'   => $deleted,
				'remaining' => is_file( $this->file ),
			)
		);
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	private function page() {
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'" );
		$name = '' !== $this->config['name'] ? $this->config['name'] : $this->config['home'];
		?><!DOCTYPE html>
<html lang="de-AT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sicherung – Umzug</title>
<style>
*{box-sizing:border-box}
body{margin:0;font:16px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f0f2f5;color:#1d2327}
header{background:#1d2327;color:#fff;padding:18px 24px}
header h1{margin:0;font-size:20px;font-weight:600}
header p{margin:4px 0 0;color:#c3c4c7;font-size:14px}
main{max-width:760px;margin:24px auto;padding:0 16px}
.card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin-bottom:16px}
.card h2{margin:0 0 12px;font-size:18px}
label{display:block;font-weight:600;margin:12px 0 4px}
input[type=text],input[type=password],input[type=url]{width:100%;padding:9px 10px;border:1px solid #8c8f94;border-radius:4px;font-size:15px}
.check label{font-weight:400;display:flex;gap:8px;align-items:flex-start}
.btn{display:inline-block;background:#2271b1;color:#fff;border:0;border-radius:4px;padding:10px 18px;font-size:15px;cursor:pointer;margin-top:16px}
.btn:hover{background:#135e96}.btn[disabled]{opacity:.6;cursor:default}
.btn.secondary{background:#f6f7f7;color:#2271b1;border:1px solid #2271b1}
.btn.danger{background:#b32d2e}
table{width:100%;border-collapse:collapse;font-size:14px}
td{padding:6px 4px;border-bottom:1px solid #f0f0f1;vertical-align:top}
td:first-child{width:34%;color:#50575e}
.ok{color:#00a32a}.bad{color:#b32d2e}.warn{color:#996800}
.msg{padding:10px 12px;border-radius:4px;margin-top:12px;display:none}
.msg.error{display:block;background:#fcf0f1;border-left:4px solid #d63638}
.msg.info{display:block;background:#f0f6fc;border-left:4px solid #72aee6}
.msg.success{display:block;background:#edfaef;border-left:4px solid #00a32a}
.bar{height:22px;background:#f0f0f1;border-radius:11px;overflow:hidden;margin:12px 0}
.bar div{height:100%;width:0;background:#2271b1;transition:width .4s}
pre{background:#f6f7f7;padding:10px;border-radius:4px;font-size:12px;max-height:220px;overflow:auto;white-space:pre-wrap}
.hidden{display:none}
small{color:#646970}
</style>
</head>
<body>
<header>
	<h1>Sicherung – Website umziehen</h1>
	<p>Paket von <?php echo self::h( $name ); ?></p>
</header>
<main>
	<section class="card" id="s-key">
		<h2>1. Zugangsschlüssel</h2>
		<p>Den Schlüssel haben Sie beim Erstellen des Umzugspakets im WordPress-Backend gesehen (Werkzeuge → Sicherung).</p>
		<form id="f-key" autocomplete="off">
			<label for="key">Zugangsschlüssel</label>
			<input type="password" id="key" required placeholder="XXXX-XXXX-XXXX-XXXX-XXXX">
			<button class="btn" type="submit">Weiter</button>
		</form>
		<div class="msg" id="m-key"></div>
	</section>

	<section class="card hidden" id="s-check">
		<h2>2. Prüfung</h2>
		<table id="t-info"></table>
		<h3>Server</h3>
		<table id="t-checks"></table>
	</section>

	<section class="card hidden" id="s-form">
		<h2>3. Neue Datenbank und Adresse</h2>
		<p><small>Die Datenbank muss beim neuen Hoster schon angelegt sein. Die Zugangsdaten werden nur auf diesem Server gespeichert und nach dem Aufräumen gelöscht.</small></p>
		<form id="f-db" autocomplete="off">
			<label for="db_host">Datenbank-Server</label>
			<input type="text" id="db_host" value="localhost" required>
			<label for="db_name">Datenbankname</label>
			<input type="text" id="db_name" required>
			<label for="db_user">Benutzer</label>
			<input type="text" id="db_user" required>
			<label for="db_pass">Passwort</label>
			<input type="password" id="db_pass" autocomplete="new-password">
			<button class="btn secondary" type="button" id="b-dbtest">Verbindung testen</button>
			<div class="msg" id="m-db"></div>
			<label for="url">Neue Adresse der Website</label>
			<input type="url" id="url" required>
			<small>Bisher: <span id="old-url"></span></small>
			<div class="check">
				<label><input type="checkbox" id="fresh_htaccess" checked> .htaccess neu anlegen (empfohlen; die alte Datei wird als .htaccess.sicherung-alt aufgehoben)</label>
				<label id="l-confirm-db" class="hidden"><input type="checkbox" id="confirm_db"> Vorhandene Tabellen mit dem Präfix <strong id="prefix"></strong> in dieser Datenbank dürfen überschrieben werden.</label>
				<label id="l-confirm-files" class="hidden"><input type="checkbox" id="confirm_files"> In diesem Ordner liegt schon eine WordPress-Installation. Sie darf überschrieben werden.</label>
			</div>
			<button class="btn" type="submit" id="b-start">Umzug starten</button>
		</form>
		<div class="msg" id="m-form"></div>
	</section>

	<section class="card hidden" id="s-run">
		<h2>4. Umzug läuft</h2>
		<p id="run-text">Bitte dieses Fenster offen lassen.</p>
		<div class="bar"><div id="bar"></div></div>
		<pre id="log"></pre>
		<div class="msg" id="m-run"></div>
		<button class="btn secondary hidden" type="button" id="b-retry">Erneut versuchen</button>
		<button class="btn secondary hidden" type="button" id="b-reset">Von vorne beginnen</button>
	</section>

	<section class="card hidden" id="s-done">
		<h2>5. Fertig</h2>
		<div class="msg success" id="m-done">Die Website wurde erfolgreich umgezogen. Der Installer ist jetzt gesperrt.</div>
		<p>
			<a class="btn" id="a-home" href="#" target="_blank" rel="noopener">Website öffnen</a>
			<a class="btn secondary" id="a-login" href="#" target="_blank" rel="noopener">Anmelden</a>
		</p>
		<p><small>Tipp: Nach dem Anmelden unter Einstellungen → Permalinks einmal „Speichern“ klicken.</small></p>
		<h3>Aufräumen</h3>
		<p>Bitte löschen Sie jetzt den Installer und das Archiv von diesem Server.</p>
		<div class="check"><label><input type="checkbox" id="del_archive" checked> Archiv ebenfalls löschen</label></div>
		<button class="btn danger" type="button" id="b-cleanup">Installer jetzt löschen</button>
		<div class="msg" id="m-clean"></div>
	</section>
</main>
<script>
(function () {
	'use strict';
	var key = '';
	var running = false;
	var failures = 0;
	function $(id) { return document.getElementById(id); }
	function show(id, on) { $(id).classList.toggle('hidden', !on); }
	function msg(id, type, text) { var m = $(id); m.className = 'msg ' + (type || ''); m.textContent = text || ''; }
	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('key', key);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(window.location.pathname, { method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store' })
			.then(function (r) {
				return r.text().then(function (t) {
					var j;
					try { j = JSON.parse(t); } catch (e) { var err = new Error('Ungültige Antwort vom Server (HTTP ' + r.status + ').'); err.retry = true; throw err; }
					return j;
				});
			});
	}
	function row(table, a, b, cls) {
		var tr = document.createElement('tr');
		var td1 = document.createElement('td'); td1.textContent = a;
		var td2 = document.createElement('td'); td2.textContent = b; if (cls) { td2.className = cls; }
		tr.appendChild(td1); tr.appendChild(td2); table.appendChild(tr);
	}
	function dbData() {
		return { db_host: $('db_host').value, db_name: $('db_name').value, db_user: $('db_user').value, db_pass: $('db_pass').value };
	}
	function render(state) {
		if (!state) { return; }
		$('bar').style.width = state.progress + '%';
		$('run-text').textContent = (state.message || '') + ' ' + state.progress + ' %';
		$('log').textContent = (state.log || []).join('\n');
		$('log').scrollTop = $('log').scrollHeight;
		if (state.status === 'failed') {
			running = false;
			msg('m-run', 'error', 'Fehler: ' + state.error);
			show('b-retry', false);
			show('b-reset', true);
		}
		if (state.status === 'done') {
			running = false;
			showDone(state.result);
		}
	}
	function showDone(result) {
		show('s-form', false); show('s-check', false); show('s-run', true); show('s-done', true);
		$('bar').style.width = '100%';
		if (result) { $('a-home').href = result.home; $('a-login').href = result.login; }
	}
	function step() {
		if (!running) { return; }
		post('step', {}).then(function (j) {
			if (!j.ok) { throw new Error(j.error || 'Fehler'); }
			failures = 0;
			msg('m-run', '', '');
			if (j.busy) { setTimeout(step, 2000); return; }
			render(j.state);
			if (running && j.state && j.state.status === 'running') { setTimeout(step, 200); }
		}).catch(function (e) {
			failures++;
			if (failures <= 6) {
				msg('m-run', 'info', 'Verbindung unterbrochen, neuer Versuch (' + failures + ' von 6) …');
				setTimeout(step, 2000 * failures);
			} else {
				running = false;
				msg('m-run', 'error', e.message + ' Sie können es erneut versuchen.');
				show('b-retry', true);
			}
		});
	}
	function startRun(state) {
		show('s-form', false); show('s-run', true);
		render(state);
		running = true; failures = 0;
		step();
	}
	$('f-key').addEventListener('submit', function (ev) {
		ev.preventDefault();
		key = $('key').value;
		msg('m-key', 'info', 'Wird geprüft …');
		post('auth', {}).then(function (j) {
			if (!j.ok) { msg('m-key', 'error', j.error); return; }
			msg('m-key', 'success', 'Schlüssel ist richtig.');
			show('s-check', true);
			var ti = $('t-info'); ti.innerHTML = '';
			row(ti, 'Website', j.info.name || j.info.home);
			row(ti, 'Bisherige Adresse', j.info.home);
			row(ti, 'Erstellt', j.info.created);
			row(ti, 'WordPress', j.info.wp_version);
			row(ti, 'Tabellen', j.info.tables + ' (Präfix ' + j.info.prefix + ')');
			var tc = $('t-checks'); tc.innerHTML = ''; var fatal = false;
			j.checks.forEach(function (c) {
				row(tc, c.label, c.text, c.ok ? 'ok' : (c.warn ? 'warn' : 'bad'));
				if (!c.ok && !c.warn) { fatal = true; }
			});
			if (j.locked) { showDone(null); $('m-done').textContent = 'Die Installation ist bereits abgeschlossen. Der Installer ist gesperrt – bitte aufräumen.'; return; }
			$('old-url').textContent = j.info.home;
			$('prefix').textContent = j.info.prefix;
			$('url').value = j.defaults.url;
			show('l-confirm-files', j.existing);
			if (j.state && (j.state.status === 'running' || j.state.status === 'failed')) { show('s-key', false); startRun(j.state); return; }
			if (j.state && j.state.status === 'done') { showDone(j.state.result); return; }
			if (!fatal) { show('s-key', false); show('s-form', true); }
		}).catch(function (e) { msg('m-key', 'error', e.message); });
	});
	$('b-dbtest').addEventListener('click', function () {
		msg('m-db', 'info', 'Verbindung wird getestet …');
		post('dbcheck', dbData()).then(function (j) {
			if (!j.ok) { msg('m-db', 'error', j.error); return; }
			var t = 'Verbindung klappt (' + j.server + ').';
			if (j.existing > 0) { t += ' Achtung: ' + j.existing + ' Tabellen mit diesem Präfix sind schon vorhanden.'; show('l-confirm-db', true); }
			msg('m-db', 'success', t);
		}).catch(function (e) { msg('m-db', 'error', e.message); });
	});
	$('f-db').addEventListener('submit', function (ev) {
		ev.preventDefault();
		var d = dbData();
		d.url = $('url').value;
		d.fresh_htaccess = $('fresh_htaccess').checked ? '1' : '0';
		d.confirm_db = $('confirm_db').checked ? '1' : '0';
		d.confirm_files = $('confirm_files').checked ? '1' : '0';
		$('b-start').disabled = true;
		msg('m-form', 'info', 'Wird vorbereitet …');
		post('start', d).then(function (j) {
			$('b-start').disabled = false;
			if (!j.ok) {
				msg('m-form', 'error', j.error);
				if (/Tabellen/.test(j.error || '')) { show('l-confirm-db', true); }
				return;
			}
			msg('m-form', '', '');
			$('db_pass').value = '';
			startRun(j.state);
		}).catch(function (e) { $('b-start').disabled = false; msg('m-form', 'error', e.message); });
	});
	$('b-retry').addEventListener('click', function () { show('b-retry', false); running = true; failures = 0; step(); });
	$('b-reset').addEventListener('click', function () {
		post('reset', {}).then(function (j) {
			if (!j.ok) { msg('m-run', 'error', j.error); return; }
			show('s-run', false); show('b-reset', false); msg('m-run', '', ''); show('s-form', true);
		});
	});
	$('b-cleanup').addEventListener('click', function () {
		if (!window.confirm('Installer' + ($('del_archive').checked ? ' und Archiv' : '') + ' jetzt löschen?')) { return; }
		post('cleanup', { archive: $('del_archive').checked ? '1' : '0' }).then(function (j) {
			if (!j.ok) { msg('m-clean', 'error', j.error); return; }
			msg('m-clean', j.remaining ? 'error' : 'success', j.remaining ? 'Der Installer konnte nicht gelöscht werden. Bitte per FTP löschen.' : 'Gelöscht: ' + j.deleted.join(', '));
			$('b-cleanup').disabled = true;
		}).catch(function (e) { msg('m-clean', 'error', e.message); });
	});
}());
</script>
</body>
</html>
		<?php
	}
}

/**
 * Name of the marker file in the plugin's storage folder.
 */
class Sicherung_Storage_Marker {
	const NAME = '.sicherung-storage';
}

$sicherung_installer = new Sicherung_Installer( __FILE__, $sicherung_config );
$sicherung_installer->handle();
