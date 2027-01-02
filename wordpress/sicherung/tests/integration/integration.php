<?php
/**
 * Integration test with a real MariaDB/MySQL server (started by run.sh).
 *
 * 1. Creates a source database with WordPress-like tables, serialised data,
 *    JSON, binary data, emoji, rows without primary key, generated columns.
 * 2. Creates a fake WordPress folder and runs the backup engine in many
 *    small steps (dump + files + ZIP).
 * 3. Builds the migration installer, copies installer.php + archive into a
 *    new folder and runs the real installer through PHP's built-in web
 *    server (HTTP requests like a browser) into a second database with a
 *    new URL and path.
 * 4. Compares the target database with the source (after expected
 *    replacements) and checks files, wp-config.php, lock and clean-up.
 * 5. Same-site restore: changes the source after the backup, restores
 *    it with the restore engine and compares again.
 * 6. Import of a dump with MySQL 8 collations into MariaDB (fallback).
 *
 * @package Sicherung
 */

require dirname( __DIR__ ) . '/bootstrap.php';

$socket = getenv( 'SIC_SOCKET' );
$tmp    = getenv( 'SIC_TMP' );
if ( ! $socket || ! $tmp ) {
	fwrite( STDERR, "SIC_SOCKET und SIC_TMP fehlen (bitte über run.sh starten).\n" );
	exit( 2 );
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
	if ( $ok ) {
		echo "  ok   $what\n";
	} else {
		echo "  FAIL $what\n";
		$fails[] = $what;
	}
}

/**
 * Connects.
 *
 * @param string $user User.
 * @param string $pass Password.
 * @param string $db   Database.
 * @return Sicherung_Db_Mysqli
 */
function connect( $user, $pass, $db ) {
	global $socket;
	$c = Sicherung_Db_Mysqli::connect( 'localhost:' . $socket, $user, $pass, $db, $err );
	if ( ! $c ) {
		fwrite( STDERR, "Verbindung fehlgeschlagen: $err\n" );
		exit( 2 );
	}
	return $c;
}

/**
 * Runs SQL or stops.
 *
 * @param Sicherung_Db_Mysqli $db  DB.
 * @param string              $sql SQL.
 */
function q( $db, $sql ) {
	if ( ! $db->execute( $sql ) ) {
		fwrite( STDERR, 'SQL-Fehler: ' . $db->error() . "\n$sql\n" );
		exit( 2 );
	}
}

/**
 * Canonical snapshot of all tables with a prefix.
 *
 * @param Sicherung_Db_Mysqli $db     DB.
 * @param string              $prefix Prefix.
 * @return array table => sorted rows (JSON strings, binary as hex)
 */
function snapshot( $db, $prefix ) {
	$out = array();
	foreach ( Sicherung_Db_Tools::list_tables( $db, $prefix ) as $t ) {
		$info = Sicherung_Db_Tools::table_info( $db, $t['name'] );
		$rows = $db->rows( 'SELECT * FROM ' . Sicherung_Sql::ident( $t['name'] ) );
		$list = array();
		foreach ( $rows as $r ) {
			foreach ( $info['columns'] as $i => $c ) {
				if ( $info['binary'][ $i ] && null !== $r[ $c ] ) {
					$r[ $c ] = 'hex:' . bin2hex( $r[ $c ] );
				}
			}
			$list[] = json_encode( $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		sort( $list );
		$out[ $t['name'] ] = $list;
	}
	ksort( $out );
	return $out;
}

/**
 * HTTP POST to the installer.
 *
 * @param string $url  URL.
 * @param array  $data Fields.
 * @return array array( status, json )
 */
function post( $url, array $data ) {
	$ctx  = stream_context_create(
		array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
				'content'       => http_build_query( $data ),
				'ignore_errors' => true,
				'timeout'       => 120,
			),
		)
	);
	$body = @file_get_contents( $url, false, $ctx );
	$code = 0;
	if ( isset( $http_response_header[0] ) && preg_match( '/\s(\d{3})\s/', $http_response_header[0], $m ) ) {
		$code = (int) $m[1];
	}
	return array( $code, json_decode( (string) $body, true ), $body );
}

$old_url  = 'https://alt.example.at';
$old_root = $tmp . '/alt/public_html';
$prefix   = 'wp_';

// ---------------------------------------------------------------- setup DB.
$root_db = connect( 'root', '', '' );
$db_pass = 'Ge$he\'im";1\\x';
q( $root_db, 'DROP DATABASE IF EXISTS sic_src' );
q( $root_db, 'DROP DATABASE IF EXISTS sic_dst' );
q( $root_db, 'CREATE DATABASE sic_src CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' );
q( $root_db, 'CREATE DATABASE sic_dst CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' );
$root_db->execute( "DROP USER IF EXISTS 'sic'@'localhost'" );
q( $root_db, "CREATE USER 'sic'@'localhost' IDENTIFIED BY " . Sicherung_Sql::value( $db_pass ) );
q( $root_db, "GRANT ALL ON sic_src.* TO 'sic'@'localhost'" );
q( $root_db, "GRANT ALL ON sic_dst.* TO 'sic'@'localhost'" );
$root_db->close();

$src = connect( 'sic', $db_pass, 'sic_src' );
echo 'Server: ' . $src->server_version() . "\n";

q( $src, "CREATE TABLE wp_options (option_id bigint unsigned NOT NULL AUTO_INCREMENT, option_name varchar(191) NOT NULL DEFAULT '', option_value longtext NOT NULL, autoload varchar(20) NOT NULL DEFAULT 'yes', PRIMARY KEY (option_id), UNIQUE KEY option_name (option_name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci" );
q( $src, 'CREATE TABLE wp_posts (ID bigint unsigned NOT NULL AUTO_INCREMENT, post_title text NOT NULL, post_content longtext NOT NULL, guid varchar(255) NOT NULL DEFAULT \'\', post_date datetime NOT NULL DEFAULT \'0000-00-00 00:00:00\', PRIMARY KEY (ID)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' );
q( $src, 'CREATE TABLE wp_postmeta (meta_id bigint unsigned NOT NULL AUTO_INCREMENT, post_id bigint unsigned NOT NULL DEFAULT 0, meta_key varchar(255) DEFAULT NULL, meta_value longtext, PRIMARY KEY (meta_id), KEY post_id (post_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' );
q( $src, 'CREATE TABLE wp_termmeta (term_id bigint NOT NULL, meta_key varchar(100) NOT NULL, meta_value text, PRIMARY KEY (term_id, meta_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' );
q( $src, 'CREATE TABLE wp_nopk (name varchar(50), payload text, num int) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' );
q( $src, 'CREATE TABLE wp_binary (id int NOT NULL AUTO_INCREMENT, data longblob, hash binary(16), PRIMARY KEY (id)) ENGINE=InnoDB' );
q( $src, 'CREATE TABLE wp_gen (id int NOT NULL, price decimal(10,2) NOT NULL, gross decimal(10,2) AS (price * 1.2) VIRTUAL, PRIMARY KEY (id)) ENGINE=InnoDB' );
q( $src, 'CREATE TABLE wp_zero (id int NOT NULL AUTO_INCREMENT, v varchar(10), PRIMARY KEY (id)) ENGINE=InnoDB' );
q( $src, 'CREATE TABLE wp_parent (id int NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB' );
q( $src, 'CREATE TABLE wp_child (id int NOT NULL, parent_id int NOT NULL, PRIMARY KEY (id), CONSTRAINT fk_wp_child_parent FOREIGN KEY (parent_id) REFERENCES wp_parent (id)) ENGINE=InnoDB' );
q( $src, 'CREATE TABLE andere_tabelle (id int) ENGINE=InnoDB' );
q( $src, 'INSERT INTO andere_tabelle VALUES (1)' );

$serial_obj = 'O:8:"stdClass":2:{s:3:"url";s:' . strlen( $old_url . '/shop' ) . ':"' . $old_url . '/shop";s:4:"pfad";s:' . strlen( $old_root . '/wp-content' ) . ':"' . $old_root . '/wp-content";}';
$options    = array(
	'siteurl'         => $old_url,
	'home'            => $old_url,
	'blogname'        => 'Reinigung Grüß Gott 😀',
	'widget_text'     => serialize(
		array(
			2              => array( 'title' => 'Kontakt', 'text' => '<a href="' . $old_url . '/kontakt">Kontakt</a> – Jänner' ),
			'_multiwidget' => 1,
		)
	),
	'theme_mods_x'    => serialize( array( 'header' => serialize( array( 'logo' => $old_url . '/logo.png' ) ), 'obj' => 'x' ) ) ,
	'elementor_json'  => json_encode( array( 'bg' => $old_url . '/wp-content/uploads/bg.jpg', 'txt' => 'Größe' ) ),
	'upload_path'     => $old_root . '/wp-content/uploads',
	'objekt'          => 'a:1:{s:1:"o";' . $serial_obj . '}',
	'kaputt'          => 'a:1:{s:3:"url";s:5:"' . $old_url . '";}',
	'rewrite_rules'   => serialize( array( 'a' => 'b' ) ),
	'nur_text'        => 'Besuchen Sie ' . $old_url . ' oder http://alt.example.at/alt',
	'escaped'         => "Zeile1\nZeile2\r\n\t'\"\\ \0 Ende",
	'mail'            => 'office@alt.example.at',
);
foreach ( $options as $k => $v ) {
	q( $src, 'INSERT INTO wp_options (option_name, option_value) VALUES (' . Sicherung_Sql::value( $k ) . ',' . Sicherung_Sql::value( $v ) . ')' );
}
// Many rows for keyset paging across batches.
for ( $i = 1; $i <= 1500; $i++ ) {
	$content = 'Beitrag ' . $i . ' <img src="' . $old_url . '/wp-content/uploads/' . $i . '.jpg"> Ümlaut ' . str_repeat( 'x', $i % 50 );
	q( $src, 'INSERT INTO wp_posts (post_title, post_content, guid, post_date) VALUES (' . Sicherung_Sql::value( "Titel $i" ) . ',' . Sicherung_Sql::value( $content ) . ',' . Sicherung_Sql::value( $old_url . '/?p=' . $i ) . ", '2024-01-0" . ( 1 + $i % 9 ) . " 10:00:00')" );
	if ( 0 === $i % 3 ) {
		q( $src, 'INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (' . $i . ", '_data', " . Sicherung_Sql::value( serialize( array( 'i' => $i, 'link' => $old_url . '/p/' . $i, 'nested' => array( 'img' => $old_url . '/i.png' ) ) ) ) . ')' );
	}
}
// A big row (2 MB) to test statement splitting.
q( $src, "INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (1, 'gross', " . Sicherung_Sql::value( str_repeat( 'Daten ' . $old_url . ' ', 60000 ) ) . ')' );
q( $src, "INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (2, NULL, NULL)" );
q( $src, "INSERT INTO wp_termmeta VALUES (1, 'a', " . Sicherung_Sql::value( $old_url . '/t' ) . "), (1, 'b', 'x'), (2, 'a', NULL)" );
q( $src, "INSERT INTO wp_nopk VALUES ('eins', " . Sicherung_Sql::value( serialize( array( $old_url ) ) ) . ", 1), ('eins', " . Sicherung_Sql::value( serialize( array( $old_url ) ) ) . ", 1), (NULL, NULL, NULL), ('zwei', 'ohne', 2)" );
$blob = '';
for ( $i = 0; $i < 256; $i++ ) {
	$blob .= chr( $i );
}
$blob .= "'\\\"\0" . $old_url;
q( $src, 'INSERT INTO wp_binary (data, hash) VALUES (' . Sicherung_Sql::value( $blob, true ) . ', ' . Sicherung_Sql::value( md5( 'x', true ), true ) . '), (NULL, NULL), (' . Sicherung_Sql::value( '', true ) . ', ' . Sicherung_Sql::value( str_repeat( "\0", 16 ), true ) . ')' );
q( $src, 'INSERT INTO wp_gen (id, price) VALUES (1, 10.00), (2, 99.99)' );
q( $src, "SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'" );
q( $src, "INSERT INTO wp_zero (id, v) VALUES (0, 'null'), (5, 'fünf')" );
q( $src, "SET SESSION sql_mode = ''" );
q( $src, 'INSERT INTO wp_parent VALUES (1), (2)' );
q( $src, 'INSERT INTO wp_child VALUES (10, 1), (11, 2)' );

$before = snapshot( $src, $prefix );
check( 10 === count( $before ), 'Quelldatenbank hat 10 wp_-Tabellen' );

// ------------------------------------------------------------ fake site.
Sicherung_Util::remove_tree( $tmp . '/alt' );
$wpconfig = "<?php\ndefine( 'DB_NAME', 'sic_src' );\ndefine( 'DB_USER', 'sic' );\ndefine( 'DB_PASSWORD', " . Sicherung_Wpconfig::php_string( $db_pass ) . " );\ndefine( 'DB_HOST', 'localhost:" . $socket . "' );\ndefine( 'DB_CHARSET', 'utf8mb4' );\ndefine( 'WP_CONTENT_DIR', '" . $old_root . "/wp-content' );\n\$table_prefix = 'wp_';\n/* That's all, stop editing! Happy publishing. */\nif ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\nrequire_once ABSPATH . 'wp-settings.php';\n";
T::put( $old_root . '/wp-config.php', $wpconfig );
T::put( $old_root . '/wp-settings.php', "<?php\n// stub\n" );
T::put( $old_root . '/index.php', "<?php\necho 'WordPress-Startseite';\n" );
T::put( $old_root . '/.htaccess', "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase /\nRewriteRule . /index.php [L]\n</IfModule>\n# END WordPress\nAddHandler application/x-httpd-php81 .php\n" );
T::put( $old_root . '/.user.ini', "auto_prepend_file = '" . $old_root . "/wordfence-waf.php'\n" );
T::put( $old_root . '/wordfence-waf.php', "<?php\n// include '" . $old_root . "/wp-content/wflogs/x';\n" );
T::put( $old_root . '/wp-content/uploads/2024/01/bild.jpg', random_bytes( 20000 ) );
T::put( $old_root . '/wp-content/uploads/2024/01/Grüße.txt', 'Umlaute' );
T::put( $old_root . '/wp-content/uploads/video.mp4', random_bytes( 2 * 1048576 ) );
T::put( $old_root . '/wp-content/plugins/demo/demo.php', "<?php // Demo\n" );
T::put( $old_root . '/wp-content/plugins/sicherung/sicherung.php', "<?php // Plugin v1\n" );
T::put( $old_root . '/wp-content/cache/seite.html', 'Cache' );
T::put( $old_root . '/wp-content/updraft/alt.zip', 'fremde Sicherung' );
for ( $i = 0; $i < 120; $i++ ) {
	T::put( $old_root . '/wp-content/themes/demo/teil-' . $i . '.php', "<?php // Teil $i " . str_repeat( 'x', $i * 10 ) . "\n" );
}
mkdir( $old_root . '/wp-content/leer', 0777, true );

$storage = new Sicherung_Storage( $old_root . '/wp-content/sicherung-test12345678' );
check( $storage->ensure(), 'Sicherungsordner angelegt und geschützt' );

// --------------------------------------------------------------- backup.
$state = Sicherung_Backup_Engine::create(
	array(
		'job_id'         => 'itjob0000001',
		'backup_id'      => Sicherung_Storage::new_id( 'alt.example.at', time() ),
		'storage_dir'    => $storage->dir(),
		'root'           => $old_root,
		'abspath_rel'    => '',
		'wp_config_rel'  => 'wp-config.php',
		'prefix'         => $prefix,
		'db'             => true,
		'files'          => true,
		'skip_paths'     => array( $storage->dir() ),
		'site'           => array(
			'home'        => $old_url,
			'siteurl'     => $old_url,
			'name'        => 'Integrationstest',
			'wp_version'  => '6.7',
			'php_version' => PHP_VERSION,
			'multisite'   => false,
		),
		'package'        => true,
		'template'       => dirname( __DIR__, 2 ) . '/installer/installer-template.php',
		'lib_dir'        => dirname( __DIR__, 2 ) . '/includes/lib',
		'plugin_version' => 'test',
	)
);
$state['ctx']['exclusions'] = Sicherung_Exclusions::defaults();
$engine = new Sicherung_Backup_Engine( $src );
$steps  = 0;
$t0     = microtime( true );
while ( 'running' === $state['status'] && $steps < 5000 ) {
	// Save and reload the state like the plugin does between requests.
	$state = json_decode( json_encode( $state ), true );
	$engine->step( $state, new Sicherung_Budget( 0 ) );
	$steps++;
}
check( 'done' === $state['status'], 'Sicherung fertig (' . $steps . ' Schritte, ' . round( microtime( true ) - $t0, 1 ) . ' s) ' . $state['error'] );
check( $steps > 20, 'Sicherung lief in vielen kleinen Schritten' );
$backup_id = $state['ctx']['backup_id'];
$meta      = $storage->get( $backup_id );
check( is_array( $meta ) && ! empty( $meta['installer'] ) && ! empty( $state['result']['key'] ), 'Umzugspaket mit Installer und Schlüssel' );
$key     = $state['result']['key'];
$archive = $storage->path( $backup_id . '.zip' );

$zip = new ZipArchive();
$zip->open( $archive );
$names = array();
for ( $i = 0; $i < $zip->numFiles; $i++ ) {
	$names[] = $zip->getNameIndex( $i );
}
$zip->close();
check( in_array( 'sicherung-data/database.sql', $names, true ), 'Archiv enthält database.sql' );
check( in_array( 'wp-content/uploads/2024/01/Grüße.txt', $names, true ), 'Archiv enthält Datei mit Umlaut' );
check( ! preg_grep( '#^wp-content/(cache|updraft|sicherung-)#', $names ), 'Cache, fremde Sicherungen und eigener Ordner ausgeschlossen' );
check( in_array( 'wp-content/leer/', $names, true ), 'leerer Ordner enthalten' );
$sql = Sicherung_Extractor::read_entry( $archive, 'sicherung-data/database.sql' );
check( false === strpos( $sql, 'andere_tabelle' ), 'Tabellen ohne Präfix nicht gesichert' );
check( false === strpos( $sql, 'INSERT INTO `wp_gen` (`id`,`price`,`gross`)' ) && false !== strpos( $sql, 'INSERT INTO `wp_gen` (`id`,`price`) VALUES' ), 'generierte Spalte nicht in INSERT' );

// -------------------------------------------------------- installer run.
$new_root = $tmp . '/neu/www';
Sicherung_Util::remove_tree( $tmp . '/neu' );
mkdir( $new_root, 0777, true );
copy( $storage->path( $backup_id . '-installer.php' ), $new_root . '/installer.php' );
copy( $archive, $new_root . '/' . $backup_id . '.zip' );

$port = 0;
for ( $try = 0; $try < 20 && ! $port; $try++ ) {
	$p    = random_int( 20000, 45000 );
	$sock = @stream_socket_server( 'tcp://127.0.0.1:' . $p );
	if ( $sock ) {
		fclose( $sock );
		$port = $p;
	}
}
$cmd    = escapeshellarg( PHP_BINARY ) . ' -d max_execution_time=8 -d display_errors=0 -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg( $new_root );
$server = proc_open( 'exec ' . $cmd, array( 0 => array( 'pipe', 'r' ), 1 => array( 'file', $tmp . '/server.log', 'a' ), 2 => array( 'file', $tmp . '/server.log', 'a' ) ), $pipes );
$url    = 'http://127.0.0.1:' . $port . '/installer.php';
for ( $i = 0; $i < 50; $i++ ) {
	usleep( 100000 );
	if ( @fsockopen( '127.0.0.1', $port ) ) {
		break;
	}
}
$new_url = 'http://127.0.0.1:' . $port . '/neu';

try {
	$page = @file_get_contents( $url );
	check( false !== strpos( (string) $page, 'Zugangsschlüssel' ), 'Installer-Seite wird angezeigt' );
	list( $code, $res ) = post( $url, array( 'action' => 'auth', 'key' => 'FALSCH' ) );
	check( 403 === $code && empty( $res['ok'] ), 'falscher Schlüssel wird abgelehnt (403)' );
	list( $code, $res ) = post( $url, array( 'action' => 'auth', 'key' => strtolower( $key ) ) );
	check( 200 === $code && ! empty( $res['ok'] ) && empty( $res['locked'] ), 'richtiger Schlüssel (auch klein geschrieben)' );
	check( $res['info']['home'] === $old_url, 'Installer kennt alte Adresse' );
	$db_fields = array(
		'db_host' => 'localhost:' . $socket,
		'db_name' => 'sic_dst',
		'db_user' => 'sic',
		'db_pass' => $db_pass,
	);
	list( $code, $res, $raw ) = post( $url, array_merge( array( 'action' => 'dbcheck', 'key' => $key ), $db_fields ) );
	check( ! empty( $res['ok'] ) && 0 === $res['existing'], 'Datenbanktest ok' );
	check( false === strpos( (string) $raw, $db_pass ), 'Antwort enthält kein Passwort' );
	list( $code, $res ) = post( $url, array_merge( array( 'action' => 'dbcheck', 'key' => $key ), $db_fields, array( 'db_pass' => 'falsch' ) ) );
	check( empty( $res['ok'] ) && false !== strpos( $res['error'], 'fehlgeschlagen' ), 'falsches DB-Passwort wird gemeldet' );
	list( $code, $res, $raw ) = post( $url, array_merge( array( 'action' => 'start', 'key' => $key, 'url' => $new_url, 'fresh_htaccess' => '1' ), $db_fields ) );
	check( ! empty( $res['ok'] ), 'Umzug gestartet ' . ( isset( $res['error'] ) ? $res['error'] : '' ) );
	$isteps      = 0;
	$last        = null;
	$interrupted = false;
	$phases      = array();
	while ( $isteps < 5000 ) {
		list( $code, $res, $raw ) = post( $url, array( 'action' => 'step', 'key' => $key, 'seconds' => '0' ) );
		$isteps++;
		if ( ! empty( $res['state']['phase'] ) ) {
			$phases[ $res['state']['phase'] ] = true;
		}
		if ( ! $interrupted && ! empty( $res['state'] ) && 'import' === $res['state']['phase'] ) {
			// Simulate a step that was killed by the server: step_open stays set.
			$files = glob( $new_root . '/sicherung-installer-state-*.php' );
			$store = new Sicherung_State_Store( $files[0], true );
			$st    = $store->load();
			$st['step_open'] = true;
			$store->save( $st );
			$interrupted = true;
		}
		if ( empty( $res['ok'] ) ) {
			echo "  Antwort: $raw\n";
			break;
		}
		$last = $res['state'];
		if ( 'running' !== $last['status'] ) {
			break;
		}
	}
	check( is_array( $last ) && 'done' === $last['status'], 'Installer fertig nach ' . $isteps . ' Schritten ' . ( is_array( $last ) ? $last['error'] : '' ) );
	if ( is_array( $last ) ) {
		echo '  Protokoll: ' . implode( ' | ', $last['log'] ) . "\n";
	}
	check( false === strpos( json_encode( $last ), $db_pass ), 'Status enthält kein Passwort' );
	check( $isteps > 20 && count( $phases ) >= 4, 'Installer lief in vielen kleinen Schritten durch alle Phasen (' . implode( ', ', array_keys( $phases ) ) . ')' );
	check( $interrupted && false !== strpos( implode( ' ', $last['log'] ), 'unterbrochen' ), 'unterbrochener Schritt wurde erkannt und fortgesetzt' );
	$state_files = glob( $new_root . '/sicherung-installer-state-*.php' );
	check( 1 === count( $state_files ) && '' === (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $state_files[0] ) ), 'Statusdatei mit Zugangsdaten gibt beim Aufruf nichts aus' );

	// Compare databases.
	$dst   = connect( 'sic', $db_pass, 'sic_dst' );
	$after = snapshot( $dst, $prefix );
	$sr    = new Sicherung_Search_Replace(
		Sicherung_Search_Replace::build_pairs( array( array( $old_url, $new_url ) ), array( array( $old_root, $new_root ) ) )
	);
	$expected = array();
	foreach ( $before as $table => $rows ) {
		$info = Sicherung_Db_Tools::table_info( $src, $table );
		$list = array();
		foreach ( $rows as $json ) {
			$r = json_decode( $json, true );
			if ( 'wp_options' === $table && 'rewrite_rules' === $r['option_name'] ) {
				continue;
			}
			foreach ( $info['text'] as $c ) {
				$r[ $c ] = $sr->replace( $r[ $c ] );
			}
			if ( 'wp_options' === $table && in_array( $r['option_name'], array( 'home', 'siteurl' ), true ) ) {
				$r['option_value'] = $new_url;
			}
			$list[] = json_encode( $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		sort( $list );
		$expected[ $table ] = $list;
	}
	check( array_keys( $expected ) === array_keys( $after ), 'gleiche Tabellen in der Zieldatenbank' );
	foreach ( $expected as $table => $rows ) {
		$same = isset( $after[ $table ] ) && $after[ $table ] === $rows;
		check( $same, "Tabelle $table entspricht Quelle (nach Ersetzen), " . count( $rows ) . ' Zeilen' );
		if ( ! $same && isset( $after[ $table ] ) ) {
			$diff = array_slice( array_values( array_diff( $rows, $after[ $table ] ) ), 0, 2 );
			echo '       erwartet: ' . substr( implode( "\n", $diff ), 0, 600 ) . "\n";
			$diff = array_slice( array_values( array_diff( $after[ $table ], $rows ) ), 0, 2 );
			echo '       bekommen: ' . substr( implode( "\n", $diff ), 0, 600 ) . "\n";
		}
	}
	// Independent checks of single values.
	$opt = array();
	foreach ( $dst->rows( 'SELECT option_name, option_value FROM wp_options' ) as $r ) {
		$opt[ $r['option_name'] ] = $r['option_value'];
	}
	$w = unserialize( $opt['widget_text'], array( 'allowed_classes' => false ) );
	check( is_array( $w ) && false !== strpos( $w[2]['text'], $new_url . '/kontakt' ) && false !== strpos( $w[2]['text'], 'Jänner' ), 'serialisiertes Widget: neue Adresse, Umlaute' );
	$tm = unserialize( $opt['theme_mods_x'], array( 'allowed_classes' => false ) );
	check( is_array( $tm ) && unserialize( $tm['header'] ) === array( 'logo' => $new_url . '/logo.png' ), 'doppelt serialisiert ersetzt' );
	check( json_decode( $opt['elementor_json'], true ) === array( 'bg' => $new_url . '/wp-content/uploads/bg.jpg', 'txt' => 'Größe' ), 'JSON mit \/ ersetzt' );
	check( $opt['upload_path'] === $new_root . '/wp-content/uploads', 'Pfad ersetzt' );
	$ob = unserialize( $opt['objekt'], array( 'allowed_classes' => false ) );
	$oa = (array) $ob['o'];
	check( $oa['url'] === $new_url . '/shop' && $oa['pfad'] === $new_root . '/wp-content', 'Objekt (ohne Klasse) ersetzt' );
	check( $opt['kaputt'] === $options['kaputt'], 'beschädigter serialisierter Wert unverändert' );
	check( $opt['blogname'] === 'Reinigung Grüß Gott 😀', 'Emoji/utf8mb4 erhalten' );
	check( $opt['escaped'] === $options['escaped'], 'Sonderzeichen erhalten' );
	check( $opt['mail'] === 'office@alt.example.at', 'E-Mail-Adresse nicht verändert' );
	check( $opt['nur_text'] === 'Besuchen Sie ' . $new_url . ' oder ' . $new_url . '/alt', 'http-Variante ersetzt' );
	check( ! isset( $opt['rewrite_rules'] ), 'rewrite_rules entfernt' );
	$b = $dst->rows( 'SELECT data FROM wp_binary WHERE id = 1' );
	check( $b[0]['data'] === $blob, 'Binärdaten unverändert (auch alte Adresse im BLOB)' );
	$g = $dst->rows( 'SELECT gross FROM wp_gen WHERE id = 2' );
	check( '119.99' === $g[0]['gross'], 'generierte Spalte neu berechnet' );
	$z = $dst->rows( 'SELECT id FROM wp_zero ORDER BY id' );
	check( '0' === $z[0]['id'], 'Zeile mit id 0 erhalten' );
	$np = $dst->rows( "SELECT payload FROM wp_nopk WHERE name = 'eins'" );
	check( 2 === count( $np ) && unserialize( $np[0]['payload'] ) === array( $new_url ) && unserialize( $np[1]['payload'] ) === array( $new_url ), 'Tabelle ohne Primärschlüssel ersetzt (doppelte Zeilen)' );
	$fk = $dst->rows( "SELECT COUNT(*) AS n FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'sic_dst' AND CONSTRAINT_TYPE = 'FOREIGN KEY'" );
	check( '1' === $fk[0]['n'], 'Fremdschlüssel übernommen' );
	$dst->close();

	// Files.
	check( md5_file( $old_root . '/wp-content/uploads/video.mp4' ) === md5_file( $new_root . '/wp-content/uploads/video.mp4' ), 'Dateien entpackt (Video identisch)' );
	check( is_file( $new_root . '/wp-content/uploads/2024/01/Grüße.txt' ), 'Datei mit Umlaut entpackt' );
	check( ! is_dir( $new_root . '/sicherung-data' ), 'sicherung-data nicht entpackt' );
	check( 0 === count( glob( $new_root . '/sicherung-tmp-*' ) ), 'temporäre SQL-Datei gelöscht' );
	$cfg = file_get_contents( $new_root . '/wp-config.php' );
	check( 'sic_dst' === Sicherung_Wpconfig::get_define( $cfg, 'DB_NAME' ) && $db_pass === Sicherung_Wpconfig::get_define( $cfg, 'DB_PASSWORD' ), 'wp-config.php: neue DB-Daten, Passwort mit Sonderzeichen korrekt' );
	check( $new_root . '/wp-content' === Sicherung_Wpconfig::get_define( $cfg, 'WP_CONTENT_DIR' ), 'wp-config.php: alter Pfad ersetzt' );
	$lint = shell_exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $new_root . '/wp-config.php' ) . ' 2>&1' );
	check( false !== strpos( $lint, 'No syntax errors' ), 'wp-config.php ist gültiges PHP' );
	$ht = file_get_contents( $new_root . '/.htaccess' );
	check( false !== strpos( $ht, 'RewriteBase /neu/' ) && false !== strpos( $ht, 'RewriteRule . /neu/index.php [L]' ) && false === strpos( $ht, 'x-httpd-php81' ), '.htaccess neu angelegt mit RewriteBase /neu/' );
	check( is_file( $new_root . '/.htaccess.sicherung-alt' ), 'alte .htaccess aufgehoben' );
	check( false !== strpos( file_get_contents( $new_root . '/.user.ini' ), $new_root . '/wordfence-waf.php' ), '.user.ini: Pfad angepasst' );
	check( is_file( $new_root . '/sicherung-installer.lock' ), 'Installer gesperrt (Lock-Datei)' );

	list( $code, $res ) = post( $url, array_merge( array( 'action' => 'start', 'key' => $key, 'url' => $new_url ), $db_fields ) );
	check( 409 === $code && ! empty( $res['locked'] ), 'nach dem Umzug gesperrt (409)' );
	list( $code, $res ) = post( $url, array( 'action' => 'auth', 'key' => $key ) );
	check( ! empty( $res['locked'] ), 'Anmeldung zeigt gesperrten Zustand' );
	list( $code, $res ) = post( $url, array( 'action' => 'cleanup', 'key' => $key, 'archive' => '1' ) );
	check( ! empty( $res['ok'] ) && empty( $res['remaining'] ), 'Aufräumen ok' );
	check( ! is_file( $new_root . '/installer.php' ) && ! is_file( $new_root . '/' . $backup_id . '.zip' ) && ! glob( $new_root . '/sicherung-installer*' ), 'Installer, Archiv, Status und Lock gelöscht' );
} finally {
	proc_terminate( $server );
	proc_close( $server );
}

// ------------------------------------------------------ same-site restore.
q( $src, "UPDATE wp_options SET option_value = 'geändert' WHERE option_name = 'blogname'" );
q( $src, "DELETE FROM wp_posts WHERE ID <= 10" );
q( $src, "INSERT INTO wp_options (option_name, option_value) VALUES ('neu_nach_sicherung', 'x')" );
q( $src, 'CREATE TABLE wp_neu_nach_sicherung (id int) ENGINE=InnoDB' );
file_put_contents( $old_root . '/index.php', 'verändert' );
file_put_contents( $old_root . '/neue-datei.txt', 'bleibt' );
file_put_contents( $old_root . '/wp-content/plugins/sicherung/sicherung.php', "<?php // Plugin v2\n" );
file_put_contents( $old_root . '/wp-config.php', $wpconfig . "// lokal geändert\n" );

$rstate = Sicherung_Restore_Engine::create(
	array(
		'job_id'      => 'itrestore001',
		'backup_id'   => $backup_id,
		'archive'     => $archive,
		'storage_dir' => $storage->dir(),
		'root'        => $old_root,
		'prefix'      => $prefix,
		'home'        => $old_url,
		'db'          => true,
		'files'       => true,
		'skip'        => array( 'wp-content/plugins/sicherung/', 'wp-content/sicherung-test12345678/' ),
	)
);
$swapped  = false;
$rengine  = new Sicherung_Restore_Engine(
	$src,
	function () use ( &$swapped ) {
		$swapped = true;
	}
);
$rsteps   = 0;
$mid_ok   = true;
while ( 'running' === $rstate['status'] && $rsteps < 5000 ) {
	$rstate = json_decode( json_encode( $rstate ), true );
	$rengine->step( $rstate, new Sicherung_Budget( 0 ) );
	$rsteps++;
	if ( 'running' === $rstate['status'] && ! $rstate['swapped'] ) {
		// While importing, the live tables stay untouched.
		$bn = $src->rows( "SELECT option_value FROM wp_options WHERE option_name = 'blogname'" );
		if ( ! $bn || 'geändert' !== $bn[0]['option_value'] ) {
			$mid_ok = false;
		}
	}
}
check( 'done' === $rstate['status'], 'Wiederherstellung fertig (' . $rsteps . ' Schritte) ' . $rstate['error'] );
check( $rsteps > 20, 'Wiederherstellung lief in vielen kleinen Schritten' );
check( $mid_ok, 'Live-Tabellen bleiben bis zum Austausch unverändert' );
check( $swapped, 'Rückruf nach dem Tabellentausch aufgerufen' );
$restored = snapshot( $src, $prefix );
unset( $restored['wp_neu_nach_sicherung'] );
check( $restored === $before, 'Datenbank entspricht wieder dem Stand der Sicherung' );
$tmp_tables = $src->rows( "SHOW TABLES LIKE 'sic%'" );
check( 0 === count( $tmp_tables ), 'keine temporären Tabellen übrig' );
check( "<?php\necho 'WordPress-Startseite';\n" === file_get_contents( $old_root . '/index.php' ), 'Datei wiederhergestellt' );
check( 'bleibt' === file_get_contents( $old_root . '/neue-datei.txt' ), 'neue Datei bleibt erhalten' );
check( "<?php // Plugin v2\n" === file_get_contents( $old_root . '/wp-content/plugins/sicherung/sicherung.php' ), 'Plugin selbst nicht überschrieben' );
check( false !== strpos( file_get_contents( $old_root . '/wp-config.php' ), '// lokal geändert' ), 'wp-config.php bleibt (Standard)' );
check( ! is_dir( $rstate['work'] ), 'Arbeitsordner entfernt' );

// Restore refuses a backup of another address.
$other = Sicherung_Restore_Engine::create(
	array(
		'job_id'      => 'itrestore002',
		'archive'     => $archive,
		'storage_dir' => $storage->dir(),
		'root'        => $old_root,
		'prefix'      => $prefix,
		'home'        => 'https://andere.at',
	)
);
$rengine->step( $other, new Sicherung_Budget( 5 ) );
check( 'failed' === $other['status'] && false !== strpos( $other['error'], 'anderen Adresse' ), 'Wiederherstellung von fremder Adresse abgelehnt' );

// --------------------------------------------- MySQL 8 collation fallback.
$dump = "SET NAMES utf8mb4;\nDROP TABLE IF EXISTS `wp_mysql8`;\nCREATE TABLE `wp_mysql8` (\n  `id` int NOT NULL,\n  `t` varchar(20) COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,\n  PRIMARY KEY (`id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;\nINSERT INTO `wp_mysql8` (`id`,`t`) VALUES ('1','Grüße');\n" . Sicherung_Dumper::COMPLETE_MARKER . "\n";
file_put_contents( $tmp . '/mysql8.sql', $dump );
$imp = new Sicherung_Importer( $src, $tmp . '/mysql8.sql', array( 'prefix' => 'wp_' ) );
$ist = Sicherung_Importer::initial_state( $tmp . '/mysql8.sql' );
try {
	$imp->run( $ist, new Sicherung_Budget( 10 ) );
	$r = $src->rows( 'SELECT t FROM wp_mysql8' );
	check( 'Grüße' === $r[0]['t'], 'Dump mit MySQL-8-Sortierung importiert (Ersatz-Sortierung)' );
} catch ( Exception $e ) {
	check( false, 'MySQL-8-Sortierung: ' . $e->getMessage() );
}
$src->close();

echo "\n" . ( $checks - count( $fails ) ) . ' von ' . $checks . " Integrationsprüfungen bestanden.\n";
exit( $fails ? 1 : 0 );
