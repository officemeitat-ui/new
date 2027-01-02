<?php
/**
 * Smoke test of the plugin inside a real WordPress (started by run.sh).
 *
 * Needs SIC_SOCKET, SIC_TMP and SIC_WP_CORE (folder with WordPress core
 * files, e.g. from the composer package johnpbloch/wordpress-core).
 * Installs WordPress into a fresh database, activates the plugin, logs in
 * through wp-login.php, and drives the admin page and AJAX actions like
 * the browser does: backup, migration package, download, restore,
 * scheduled backup through WP-Cron, retention, deactivation, uninstall.
 *
 * @package Sicherung
 */

require dirname( __DIR__ ) . '/bootstrap.php';

$socket = getenv( 'SIC_SOCKET' );
$tmp    = getenv( 'SIC_TMP' );
$core   = getenv( 'SIC_WP_CORE' );
if ( ! $socket || ! $tmp || ! $core || ! is_file( $core . '/wp-settings.php' ) ) {
	fwrite( STDERR, "SIC_SOCKET, SIC_TMP und SIC_WP_CORE (WordPress-Kern) werden benötigt.\n" );
	exit( 3 );
}
@mkdir( $tmp, 0777, true );

$checks = 0;
$fails  = array();

/**
 * Records a check.
 *
 * @param bool   $ok   Result.
 * @param string $what Description.
 */
function check( $ok, $what ) {
	global $checks, $fails;
	$checks++;
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $what . "\n";
	if ( ! $ok ) {
		$fails[] = $what;
	}
}

/**
 * Copies a folder.
 *
 * @param string $from From.
 * @param string $to   To.
 */
function copy_tree( $from, $to ) {
	@mkdir( $to, 0777, true );
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
	foreach ( $it as $f ) {
		$rel = substr( $f->getPathname(), strlen( $from ) + 1 );
		if ( $f->isDir() ) {
			@mkdir( $to . '/' . $rel, 0777, true );
		} else {
			copy( $f->getPathname(), $to . '/' . $rel );
		}
	}
}

/**
 * Runs PHP code inside WordPress in a separate CLI process.
 *
 * @param string $code PHP code (without <?php); its output is returned.
 * @return string
 */
function in_wp( $code, $pre = '' ) {
	global $site, $tmp;
	$file = $tmp . '/cli-' . bin2hex( random_bytes( 4 ) ) . '.php';
	file_put_contents( $file, "<?php\n\$_SERVER['HTTP_HOST'] = '127.0.0.1';\n" . $pre . 'require ' . var_export( $site . '/wp-load.php', true ) . ";\n" . $code );
	$out = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $file ) . ' 2>&1' );
	unlink( $file );
	return $out;
}

/**
 * Tiny HTTP client with a cookie jar.
 */
class Browser {
	/** @var array */
	public $cookies = array();

	/**
	 * Request.
	 *
	 * @param string     $method GET or POST.
	 * @param string     $url    URL.
	 * @param array|null $data   POST fields.
	 * @return array array( code, body, headers )
	 */
	public function request( $method, $url, $data = null ) {
		$head = '';
		if ( $this->cookies ) {
			$pairs = array();
			foreach ( $this->cookies as $k => $v ) {
				$pairs[] = $k . '=' . $v;
			}
			$head .= 'Cookie: ' . implode( '; ', $pairs ) . "\r\n";
		}
		$opts = array(
			'method'          => $method,
			'header'          => $head,
			'ignore_errors'   => true,
			'follow_location' => 0,
			'timeout'         => 120,
		);
		if ( null !== $data ) {
			$opts['header' ] .= "Content-Type: application/x-www-form-urlencoded\r\n";
			$opts['content']  = http_build_query( $data );
		}
		$body = @file_get_contents( $url, false, stream_context_create( array( 'http' => $opts ) ) );
		$code = 0;
		$hdrs = isset( $http_response_header ) ? $http_response_header : array();
		foreach ( $hdrs as $h ) {
			if ( preg_match( '#^HTTP/\S+\s+(\d{3})#', $h, $m ) ) {
				$code = (int) $m[1];
			}
			if ( preg_match( '/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m ) ) {
				if ( 'deleted' === $m[2] || '' === $m[2] ) {
					unset( $this->cookies[ $m[1] ] );
				} else {
					$this->cookies[ $m[1] ] = $m[2];
				}
			}
		}
		return array( $code, (string) $body, $hdrs );
	}
}

// ------------------------------------------------------------- database.
$root_db = Sicherung_Db_Mysqli::connect( 'localhost:' . $socket, 'root', '', '', $err );
if ( ! $root_db ) {
	fwrite( STDERR, "Verbindung fehlgeschlagen: $err\n" );
	exit( 2 );
}
$db_pass = 'Wp$Pass\'"1';
$root_db->execute( 'DROP DATABASE IF EXISTS sic_wp' );
$root_db->execute( 'CREATE DATABASE sic_wp CHARACTER SET utf8mb4' );
$root_db->execute( "DROP USER IF EXISTS 'sicwp'@'localhost'" );
$root_db->execute( "CREATE USER 'sicwp'@'localhost' IDENTIFIED BY " . Sicherung_Sql::value( $db_pass ) );
$root_db->execute( "GRANT ALL ON sic_wp.* TO 'sicwp'@'localhost'" );
$root_db->close();

// ----------------------------------------------------------- WordPress.
$site = $tmp . '/wp';
Sicherung_Util::remove_tree( $site );
copy_tree( $core, $site );
copy_tree( dirname( __DIR__, 2 ), $site . '/wp-content/plugins/sicherung' );
$salts = substr( Sicherung_Wpconfig::fill_salts( "<?php\n" ), 6 );
file_put_contents(
	$site . '/wp-config.php',
	"<?php\ndefine( 'DB_NAME', 'sic_wp' );\ndefine( 'DB_USER', 'sicwp' );\ndefine( 'DB_PASSWORD', " . Sicherung_Wpconfig::php_string( $db_pass ) . " );\ndefine( 'DB_HOST', 'localhost:" . $socket . "' );\ndefine( 'DB_CHARSET', 'utf8mb4' );\ndefine( 'DB_COLLATE', '' );\n" . $salts . "\n\$table_prefix = 'wp_';\ndefine( 'WP_DEBUG', true );\ndefine( 'WP_DEBUG_LOG', true );\ndefine( 'WP_DEBUG_DISPLAY', false );\ndefine( 'WP_HTTP_BLOCK_EXTERNAL', true );\ndefine( 'AUTOMATIC_UPDATER_DISABLED', true );\ndefine( 'WP_AUTO_UPDATE_CORE', false );\n/* That's all, stop editing! Happy publishing. */\nif ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\nrequire_once ABSPATH . 'wp-settings.php';\n"
);

$port = 0;
for ( $try = 0; $try < 20 && ! $port; $try++ ) {
	$p    = random_int( 20000, 45000 );
	$sock = @stream_socket_server( 'tcp://127.0.0.1:' . $p );
	if ( $sock ) {
		fclose( $sock );
		$port = $p;
	}
}
$base = 'http://127.0.0.1:' . $port;

$out = in_wp(
	"require_once ABSPATH . 'wp-admin/includes/upgrade.php';\n" .
	"\$r = wp_install( 'Reinigung Test', 'chef', 'chef@example.at', false, '', 'Sehr-Geheim-123' );\n" .
	"update_option( 'siteurl', '$base' ); update_option( 'home', '$base' );\n" .
	"update_option( 'timezone_string', 'Europe/Vienna' );\n" .
	"wp_insert_post( array( 'post_title' => 'Grüß Gott', 'post_content' => 'Besuchen Sie $base/kontakt', 'post_status' => 'publish' ) );\n" .
	"update_option( 'sic_test_serial', array( 'url' => '$base/x', 'n' => array( 'y' => '$base' ) ) );\n" .
	"echo 'INSTALLIERT';\n",
	"define( 'WP_INSTALLING', true );\n"
);
check( false !== strpos( $out, 'INSTALLIERT' ), 'WordPress installiert ' . ( false !== strpos( $out, 'INSTALLIERT' ) ? '' : $out ) );
$out = in_wp(
	"require_once ABSPATH . 'wp-admin/includes/plugin.php';\n" .
	"\$a = activate_plugin( 'sicherung/sicherung.php' );\n" .
	"echo is_wp_error( \$a ) ? 'FEHLER ' . \$a->get_error_message() : 'OK';\n"
);
check( 'OK' === trim( substr( $out, -2 ) ), 'Plugin aktiviert ' . ( 'OK' === trim( substr( $out, -2 ) ) ? '' : $out ) );
$storage_name = trim( in_wp( "echo get_option( 'sicherung_storage' );" ) );
check( (bool) preg_match( '/^sicherung-[a-z0-9]{16}$/', $storage_name ) && is_file( $site . '/wp-content/' . $storage_name . '/.htaccess' ), 'Sicherungsordner mit Zufallsnamen angelegt' );

// PHP's web server with several workers so that loopback requests work.
putenv( 'PHP_CLI_SERVER_WORKERS=4' );
$cmd    = escapeshellarg( PHP_BINARY ) . ' -d max_execution_time=5 -d display_errors=0 -d memory_limit=256M -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg( $site );
$server = proc_open( 'exec ' . $cmd, array( 0 => array( 'pipe', 'r' ), 1 => array( 'file', $tmp . '/wp-server.log', 'a' ), 2 => array( 'file', $tmp . '/wp-server.log', 'a' ) ), $pipes );
for ( $i = 0; $i < 50; $i++ ) {
	usleep( 100000 );
	if ( @fsockopen( '127.0.0.1', $port ) ) {
		break;
	}
}

$all_responses = '';
try {
	$anon = new Browser();
	list( $code, $body ) = $anon->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_start', 'nonce' => 'x' ) );
	check( 400 === $code || '0' === trim( $body ) || false !== strpos( $body, '"success":false' ), 'AJAX ohne Anmeldung wird abgelehnt' );
	list( $code, $body ) = $anon->request( 'GET', $base . '/wp-admin/admin-post.php?action=sicherung_download&id=x' );
	check( 0 !== strpos( $body, 'PK' ), 'Download ohne Anmeldung nicht möglich' );

	// Log in.
	$b                                    = new Browser();
	$b->cookies['wordpress_test_cookie'] = 'WP%20Cookie%20check';
	list( $code ) = $b->request(
		'POST',
		$base . '/wp-login.php',
		array(
			'log'         => 'chef',
			'pwd'         => 'Sehr-Geheim-123',
			'wp-submit'   => 'Log In',
			'redirect_to' => $base . '/wp-admin/',
			'testcookie'  => '1',
		)
	);
	check( 302 === $code && count( $b->cookies ) >= 3, 'Anmeldung über wp-login.php' );

	list( $code, $page ) = $b->request( 'GET', $base . '/wp-admin/tools.php?page=sicherung' );
	$all_responses .= $page;
	check( 200 === $code && false !== strpos( $page, 'Sicherung' ) && false !== strpos( $page, 'admin.js' ), 'Seite Werkzeuge > Sicherung wird angezeigt' );
	$data  = preg_match( '/var SicherungData = (\{.*?\});\s*$/m', $page, $m ) ? json_decode( $m[1], true ) : null;
	check( is_array( $data ) && ! empty( $data['nonce'] ), 'Nonce für AJAX vorhanden' );
	$nonce = is_array( $data ) ? $data['nonce'] : '';
	list( $code, $spage ) = $b->request( 'GET', $base . '/wp-admin/tools.php?page=sicherung&tab=einstellungen' );
	$all_responses .= $spage;
	check( 200 === $code && false !== strpos( $spage, 'sicherung_settings[keep]' ), 'Einstellungen werden angezeigt' );

	list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_start', 'nonce' => 'falsch', 'type' => 'full' ) );
	check( 403 === $code, 'falsche Nonce wird abgelehnt (403)' );

	/**
	 * Runs a job through AJAX steps like admin.js.
	 *
	 * @param Browser $b     Browser.
	 * @param string  $nonce Nonce.
	 * @param array   $start Start request fields.
	 * @return array|null Last public state.
	 */
	$run_job = function ( $b, $nonce, array $start ) use ( $base, &$all_responses ) {
		list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array_merge( array( 'nonce' => $nonce ), $start ) );
		$all_responses     .= $body;
		$res                = json_decode( $body, true );
		if ( empty( $res['success'] ) ) {
			echo "       Start: $code $body\n";
			return null;
		}
		$state = $res['data']['state'];
		$steps = 0;
		$busy  = 0;
		while ( 'running' === $state['status'] && $steps < 2000 ) {
			list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_step', 'nonce' => $nonce ) );
			$all_responses     .= $body;
			$res                = json_decode( $body, true );
			$steps++;
			if ( empty( $res['success'] ) ) {
				echo "       Schritt: $code " . substr( $body, 0, 300 ) . "\n";
				return null;
			}
			if ( ! empty( $res['data']['busy'] ) ) {
				$busy++;
				usleep( 300000 );
			}
			$state = $res['data']['state'];
		}
		$state['steps'] = $steps;
		$state['busy']  = $busy;
		return $state;
	};

	$t0    = microtime( true );
	$state = $run_job(
		$b,
		$nonce,
		array(
			'action' => 'sicherung_start',
			'type'   => 'package',
		)
	);
	check( is_array( $state ) && 'done' === $state['status'], 'Umzugspaket über AJAX erstellt (' . ( is_array( $state ) ? $state['steps'] . ' Schritte, ' . $state['busy'] . ' belegt, ' : '' ) . round( microtime( true ) - $t0, 1 ) . ' s) ' . ( is_array( $state ) ? $state['error'] : '' ) );
	$id  = is_array( $state ) ? $state['result']['id'] : '';
	$key = is_array( $state ) ? $state['result']['key'] : '';
	check( (bool) preg_match( '/^[A-Z2-9]{4}(-[A-Z2-9]{4}){4}$/', $key ), 'Zugangsschlüssel wird angezeigt' );
	if ( is_array( $state ) ) {
		echo '       Protokoll: ' . implode( ' | ', $state['log'] ) . "\n";
	}

	list( $code, $page ) = $b->request( 'GET', $base . '/wp-admin/tools.php?page=sicherung' );
	$all_responses .= $page;
	check( '' !== $id && false !== strpos( $page, $id ), 'Sicherung steht in der Liste' );
	preg_match( '#admin-post\.php\?action=sicherung_download&(?:amp;|\#038;)id=' . preg_quote( $id, '#' ) . '&(?:amp;|\#038;)file=archive&(?:amp;|\#038;)_wpnonce=([a-f0-9]+)#', $page, $dm );
	check( ! empty( $dm[1] ), 'Download-Link mit Nonce vorhanden' );
	$dl_nonce = isset( $dm[1] ) ? $dm[1] : '';
	list( $code, $zipdata, $hdrs ) = $b->request( 'GET', $base . '/wp-admin/admin-post.php?action=sicherung_download&id=' . $id . '&file=archive&_wpnonce=' . $dl_nonce );
	$archive_file = $site . '/wp-content/' . $storage_name . '/' . $id . '.zip';
	check( 200 === $code && 0 === strpos( $zipdata, 'PK' ) && strlen( $zipdata ) === filesize( $archive_file ), 'Archiv-Download (' . Sicherung_Util::format_bytes( strlen( $zipdata ) ) . ')' );
	check( (bool) preg_grep( '/^Content-Disposition: attachment; filename="' . preg_quote( $id, '/' ) . '\.zip"/i', $hdrs ), 'Download als Anhang mit Dateiname' );
	list( $code, $inst, $hdrs ) = $b->request( 'GET', $base . '/wp-admin/admin-post.php?action=sicherung_download&id=' . $id . '&file=installer&_wpnonce=' . $dl_nonce );
	check( 200 === $code && 0 === strpos( $inst, '<?php' ) && (bool) preg_grep( '/filename="installer\.php"/', $hdrs ), 'Installer-Download als installer.php' );
	list( $code, $body ) = $b->request( 'GET', $base . '/wp-admin/admin-post.php?action=sicherung_download&id=' . $id . '&file=archive&_wpnonce=falsch' );
	check( 0 !== strpos( $body, 'PK' ), 'Download mit falscher Nonce abgelehnt' );
	list( $code, $body ) = $b->request( 'GET', $base . '/wp-admin/admin-post.php?action=sicherung_download&id=..%2F..%2Fwp-config&file=archive&_wpnonce=' . $dl_nonce );
	check( false === strpos( $body, 'DB_PASSWORD' ), 'kein Zugriff auf andere Dateien über die ID' );
	list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_key', 'nonce' => $nonce, 'id' => $id ) );
	$res = json_decode( $body, true );
	check( ! empty( $res['success'] ) && $res['data']['key'] === $key, 'Schlüssel später erneut abrufbar' );

	$zip   = new ZipArchive();
	$names = array();
	$sql   = '';
	if ( $id && true === $zip->open( $archive_file ) ) {
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$names[] = $zip->getNameIndex( $i );
		}
		$sql = (string) $zip->getFromName( 'sicherung-data/database.sql' );
		$zip->close();
	}
	check( in_array( 'wp-includes/version.php', $names, true ) && in_array( 'wp-content/plugins/sicherung/sicherung.php', $names, true ), 'Archiv enthält WordPress-Kern und Plugins' );
	check( ! preg_grep( '#^wp-content/sicherung-#', $names ), 'Sicherungsordner nicht im Archiv' );
	check( false !== strpos( $sql, 'CREATE TABLE `wp_options`' ) && false !== strpos( $sql, Sicherung_Dumper::COMPLETE_MARKER ), 'Datenbank-Dump vollständig' );

	// Move the site with installer.php to a new folder, URL and database.
	$root_db = Sicherung_Db_Mysqli::connect( 'localhost:' . $socket, 'root', '', '', $err );
	$root_db->execute( 'DROP DATABASE IF EXISTS sic_wp2' );
	$root_db->execute( 'CREATE DATABASE sic_wp2 CHARACTER SET utf8mb4' );
	$root_db->execute( "GRANT ALL ON sic_wp2.* TO 'sicwp'@'localhost'" );
	$root_db->close();
	$new_site = $tmp . '/umzug/html';
	Sicherung_Util::remove_tree( $tmp . '/umzug' );
	mkdir( $new_site, 0777, true );
	file_put_contents( $new_site . '/installer.php', $inst );
	file_put_contents( $new_site . '/' . $id . '.zip', $zipdata );
	$port2 = $port + 1;
	$new_base = 'http://127.0.0.1:' . $port2;
	$cmd2     = escapeshellarg( PHP_BINARY ) . ' -d max_execution_time=5 -d display_errors=0 -d memory_limit=256M -S 127.0.0.1:' . $port2 . ' -t ' . escapeshellarg( $new_site );
	$server2  = proc_open( 'exec ' . $cmd2, array( 0 => array( 'pipe', 'r' ), 1 => array( 'file', $tmp . '/wp-server2.log', 'a' ), 2 => array( 'file', $tmp . '/wp-server2.log', 'a' ) ), $pipes2 );
	for ( $i = 0; $i < 50; $i++ ) {
		usleep( 100000 );
		if ( @fsockopen( '127.0.0.1', $port2 ) ) {
			break;
		}
	}
	try {
		$ib = new Browser();
		$iu = $new_base . '/installer.php';
		$dbf = array(
			'key'     => $key,
			'db_host' => 'localhost:' . $socket,
			'db_name' => 'sic_wp2',
			'db_user' => 'sicwp',
			'db_pass' => $db_pass,
		);
		list( $code, $body ) = $ib->request( 'POST', $iu, array_merge( array( 'action' => 'dbcheck' ), $dbf ) );
		check( false !== strpos( $body, '"ok":true' ), 'Installer: Datenbanktest' );
		list( $code, $body ) = $ib->request( 'POST', $iu, array_merge( array( 'action' => 'start', 'url' => $new_base, 'fresh_htaccess' => '1' ), $dbf ) );
		$res    = json_decode( $body, true );
		$isteps = 0;
		while ( ! empty( $res['ok'] ) && $isteps < 3000 ) {
			list( $code, $body ) = $ib->request( 'POST', $iu, array( 'action' => 'step', 'key' => $key ) );
			$res = json_decode( $body, true );
			$isteps++;
			if ( empty( $res['ok'] ) || 'running' !== $res['state']['status'] ) {
				break;
			}
		}
		check( ! empty( $res['ok'] ) && 'done' === $res['state']['status'], 'Umzug mit installer.php (' . $isteps . ' Schritte) ' . ( isset( $res['state']['error'] ) ? $res['state']['error'] : substr( $body, 0, 300 ) ) );
		$ib->request( 'POST', $iu, array( 'action' => 'cleanup', 'key' => $key, 'archive' => '1' ) );
		check( ! is_file( $new_site . '/installer.php' ) && ! is_file( $new_site . '/' . $id . '.zip' ), 'Installer und Archiv nach dem Umzug gelöscht' );

		list( $code, $home ) = $ib->request( 'GET', $new_base . '/' );
		check( 200 === $code && false !== strpos( $home, 'Reinigung Test' ) && false !== strpos( $home, $new_base ) && false === strpos( $home, $base . '/' ), 'umgezogene Startseite lädt mit neuer Adresse' );
		$nb                                   = new Browser();
		$nb->cookies['wordpress_test_cookie'] = 'WP%20Cookie%20check';
		list( $code ) = $nb->request( 'POST', $new_base . '/wp-login.php', array( 'log' => 'chef', 'pwd' => 'Sehr-Geheim-123', 'wp-submit' => 'Log In', 'redirect_to' => $new_base . '/wp-admin/', 'testcookie' => '1' ) );
		check( 302 === $code, 'Anmeldung auf der umgezogenen Seite' );
		list( $code, $npage ) = $nb->request( 'GET', $new_base . '/wp-admin/tools.php?page=sicherung' );
		check( 200 === $code && false !== strpos( $npage, 'SicherungData' ), 'Plugin-Seite auf der umgezogenen Seite' );
		$cfg = file_get_contents( $new_site . '/wp-config.php' );
		check( 'sic_wp2' === Sicherung_Wpconfig::get_define( $cfg, 'DB_NAME' ), 'wp-config.php zeigt auf die neue Datenbank' );
		$dst  = Sicherung_Db_Mysqli::connect( 'localhost:' . $socket, 'sicwp', $db_pass, 'sic_wp2', $err );
		$rows = $dst->rows( "SELECT option_value FROM wp_options WHERE option_name = 'sic_test_serial'" );
		$val  = $rows ? unserialize( $rows[0]['option_value'], array( 'allowed_classes' => false ) ) : null;
		check( is_array( $val ) && $new_base . '/x' === $val['url'] && $new_base === $val['n']['y'], 'serialisierte Option auf neue Adresse umgestellt' );
		$rows = $dst->rows( "SELECT post_content FROM wp_posts WHERE post_title = 'Grüß Gott'" );
		check( $rows && 'Besuchen Sie ' . $new_base . '/kontakt' === $rows[0]['post_content'], 'Beitragsinhalt umgestellt' );
		$dst->close();
	} finally {
		proc_terminate( $server2 );
		proc_close( $server2 );
	}

	// Restore: change the site, restore the backup, check the session.
	in_wp( "update_option( 'blogname', 'Verändert' ); wp_insert_post( array( 'post_title' => 'Nach der Sicherung', 'post_status' => 'publish' ) );" );
	file_put_contents( $site . '/wp-content/plugins/sicherung/zusatz.txt', 'neu' );
	list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_restore', 'nonce' => $nonce, 'id' => $id, 'confirm' => 'falsch', 'db' => '1', 'files' => '1' ) );
	check( false !== strpos( $body, '"success":false' ), 'Wiederherstellung ohne Bestätigungswort abgelehnt' );
	$t0    = microtime( true );
	$state = $run_job(
		$b,
		$nonce,
		array(
			'action'  => 'sicherung_restore',
			'id'      => $id,
			'confirm' => 'WIEDERHERSTELLEN',
			'db'      => '1',
			'files'   => '1',
		)
	);
	check( is_array( $state ) && 'done' === $state['status'], 'Wiederherstellung über AJAX (' . ( is_array( $state ) ? $state['steps'] . ' Schritte, ' : '' ) . round( microtime( true ) - $t0, 1 ) . ' s) ' . ( is_array( $state ) ? $state['error'] : '' ) );
	check( 'Reinigung Test' === trim( in_wp( "echo get_option( 'blogname' );" ) ), 'Datenbank wiederhergestellt (Titel)' );
	check( '0' === trim( in_wp( "echo count( get_posts( array( 'title' => 'Nach der Sicherung', 'post_status' => 'any' ) ) );" ) ), 'später angelegter Beitrag ist weg' );
	check( '1' === trim( in_wp( "echo (int) in_array( 'sicherung/sicherung.php', (array) get_option( 'active_plugins' ), true );" ) ), 'Plugin bleibt aktiv' );
	list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_status', 'nonce' => $nonce ) );
	check( 200 === $code && false !== strpos( $body, '"success":true' ), 'Anmeldung und Nonce gelten nach der Wiederherstellung weiter' );

	// Scheduled backup through WP-Cron (database only), retention 2.
	$out = in_wp(
		"update_option( 'sicherung_settings', Sicherung_Settings::sanitize( array( 'keep' => 2, 'schedule' => 'daily', 'time' => '02:30', 'scheduled_type' => 'db', 'mail_on_failure' => 1 ) ) );\n" .
		"\$n = wp_next_scheduled( 'sicherung_scheduled_backup' );\n" .
		"echo \$n > time() ? wp_date( 'H:i', \$n ) : 'KEIN';"
	);
	check( '02:30' === trim( $out ), 'Zeitplan angelegt (nächster Lauf 02:30 Ortszeit): ' . trim( $out ) );
	in_wp( "do_action( 'sicherung_scheduled_backup' );" );
	$done = false;
	for ( $i = 0; $i < 200 && ! $done; $i++ ) {
		$out  = trim( in_wp( "do_action( 'sicherung_cron_step' ); \$s = Sicherung_Jobs::current(); echo \$s['status'] . '|' . \$s['ctx']['origin'] . '|' . ( \$s['ctx']['files'] ? 'full' : 'db' );" ) );
		$done = 0 !== strpos( $out, 'running' );
	}
	check( 'done|scheduled|db' === $out, 'geplante Sicherung über WP-Cron fertig (' . $out . ')' );
	check( '02:30' === trim( in_wp( "echo wp_date( 'H:i', wp_next_scheduled( 'sicherung_scheduled_backup' ) );" ) ), 'nächster geplanter Lauf wieder eingetragen' );
	in_wp( "Sicherung_Jobs::start_backup( 'db', 'manual' ); for ( \$i = 0; \$i < 100; \$i++ ) { \$r = Sicherung_Jobs::run_step(); if ( 'running' !== \$r['state']['status'] ) break; }" );
	$count = trim( in_wp( 'echo count( Sicherung_Jobs::storage()->all() );' ) );
	check( '2' === $count, 'nur die letzten 2 Sicherungen behalten (' . $count . ')' );

	// Delete through AJAX.
	$ids = json_decode( trim( in_wp( "echo json_encode( wp_list_pluck( Sicherung_Jobs::storage()->all(), 'id' ) );" ) ), true );
	list( $code, $body ) = $b->request( 'POST', $base . '/wp-admin/admin-ajax.php', array( 'action' => 'sicherung_delete', 'nonce' => $nonce, 'id' => $ids[0] ) );
	check( false !== strpos( $body, '"success":true' ) && ! is_file( $site . '/wp-content/' . $storage_name . '/' . $ids[0] . '.zip' ), 'Sicherung über AJAX gelöscht' );

	// Nothing secret in what the browser got.
	check( false === strpos( $all_responses, $db_pass ) && false === strpos( $all_responses, 'sicwp' ), 'keine Datenbank-Zugangsdaten im Browser' );
	$pos = strpos( $all_responses, $storage_name );
	check( false === $pos, 'Name des Sicherungsordners nie im Browser' );
	if ( false !== $pos ) {
		echo '       ' . substr( $all_responses, max( 0, $pos - 300 ), 400 ) . "\n";
	}
	check( false === strpos( $all_responses, $site ), 'kein Serverpfad im Browser' );
} finally {
	proc_terminate( $server );
	proc_close( $server );
}

$log = @file_get_contents( $site . '/wp-content/debug.log' );
$own = array();
foreach ( explode( "\n", (string) $log ) as $line ) {
	if ( false !== strpos( $line, 'plugins/sicherung/' ) ) {
		$own[] = $line;
	}
}
check( ! $own, 'keine PHP-Warnungen/Fehler aus dem Plugin im debug.log' );
if ( $own ) {
	echo '       ' . implode( "\n       ", array_slice( array_unique( $own ), 0, 10 ) ) . "\n";
}

// Deactivate and uninstall.
$out = in_wp( "require_once ABSPATH . 'wp-admin/includes/plugin.php'; deactivate_plugins( 'sicherung/sicherung.php' ); echo wp_next_scheduled( 'sicherung_scheduled_backup' ) ? 'NOCH' : 'WEG';" );
check( 'WEG' === trim( $out ), 'Deaktivieren entfernt geplante Ereignisse' );
$out = in_wp( "\$s = get_option( 'sicherung_settings' ); \$s['delete_on_uninstall'] = 1; update_option( 'sicherung_settings', \$s ); define( 'WP_UNINSTALL_PLUGIN', 'sicherung/sicherung.php' ); include WP_PLUGIN_DIR . '/sicherung/uninstall.php'; echo get_option( 'sicherung_settings' ) ? 'NOCH' : 'WEG';" );
check( 'WEG' === trim( $out ) && ! is_dir( $site . '/wp-content/' . $storage_name ), 'Deinstallieren löscht Einstellungen und (auf Wunsch) Sicherungen' );

echo "\n" . ( $checks - count( $fails ) ) . ' von ' . $checks . " WordPress-Prüfungen bestanden.\n";
exit( $fails ? 1 : 0 );
