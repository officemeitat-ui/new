<?php
/**
 * Tests for wp-config.php / .htaccess rewriting and the installer build.
 *
 * @package Sicherung
 */

/**
 * Loads a wp-config.php in a separate PHP process and returns its values.
 *
 * @param string $content wp-config.php content.
 * @return array
 */
function wpconfig_test_eval( $content ) {
	$dir = T::tmpdir();
	file_put_contents( $dir . '/wp-config.php', $content );
	file_put_contents( $dir . '/wp-settings.php', '<?php' );
	file_put_contents(
		$dir . '/check.php',
		'<?php include $argv[1]; echo json_encode( array( "name" => DB_NAME, "user" => DB_USER, "pass" => DB_PASSWORD, "host" => DB_HOST, "prefix" => $table_prefix, "home" => defined( "WP_HOME" ) ? WP_HOME : null, "content" => defined( "WP_CONTENT_DIR" ) ? WP_CONTENT_DIR : null ) );'
	);
	$lint = shell_exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $dir . '/wp-config.php' ) . ' 2>&1' );
	T::contains( 'No syntax errors', $lint );
	$out = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $dir . '/check.php' ) . ' ' . escapeshellarg( $dir . '/wp-config.php' ) . ' 2>&1' );
	$res = json_decode( (string) $out, true );
	T::ok( is_array( $res ), 'Ausgabe: ' . $out );
	return $res;
}

/**
 * Typical wp-config.php.
 *
 * @return string
 */
function wpconfig_test_sample() {
	return <<<'PHP'
<?php
/**
 * Konfiguration
 */
define( 'DB_NAME', 'alte_db' );
define('DB_USER', "alter_user");
define( 'DB_PASSWORD', 'a\'b"c);d$x\\' );
define( 'DB_HOST', getenv( 'DB_HOST_ALT' ) ?: 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'WP_HOME', 'https://alt.example.at' );
define( 'WP_CONTENT_DIR', '/home/alt/public_html/wp-content' );
// define( 'DB_NAME', 'auskommentiert' );
$table_prefix = 'wp_';
/* That's all, stop editing! Happy publishing. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
PHP;
}

return array(
	'original sample is valid'            => function () {
		$res = wpconfig_test_eval( wpconfig_test_sample() );
		T::eq( 'a\'b"c);d$x\\', $res['pass'] );
		T::eq( 'alter_user', $res['user'] );
	},
	'rewrite database settings'           => function () {
		$db  = array(
			'name'     => 'neue_db',
			'user'     => "neu'er",
			'password' => 'p\'w"$1);\\n\\',
			'host'     => 'db.example.at:3307',
		);
		$new = Sicherung_Wpconfig::rewrite(
			wpconfig_test_sample(),
			$db,
			array(
				'/home/alt/public_html'  => '/var/www/neu',
				'https://alt.example.at' => 'https://neu.example.at',
			)
		);
		$res = wpconfig_test_eval( $new );
		T::eq( 'neue_db', $res['name'] );
		T::eq( "neu'er", $res['user'] );
		T::eq( 'p\'w"$1);\\n\\', $res['pass'] );
		T::eq( 'db.example.at:3307', $res['host'] );
		T::eq( 'wp_', $res['prefix'] );
		T::eq( 'https://neu.example.at', $res['home'] );
		T::eq( '/var/www/neu/wp-content', $res['content'] );
		T::not_contains( 'getenv', $new );
		T::contains( "define( 'DB_CHARSET', 'utf8mb4' );", $new, 'andere Konstanten bleiben' );
	},
	'missing define is inserted'          => function () {
		$content = "<?php\n\$table_prefix = 'wp_';\n/* That's all, stop editing! Happy publishing. */\nrequire_once ABSPATH . 'wp-settings.php';\n";
		$content = "<?php\nif ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }\n" . substr( $content, 6 );
		$new     = Sicherung_Wpconfig::rewrite(
			$content,
			array(
				'name'     => 'n',
				'user'     => 'u',
				'password' => 'p',
				'host'     => 'h',
			)
		);
		$pos_define = strpos( $new, "define( 'DB_NAME', 'n' );" );
		T::ok( false !== $pos_define );
		T::ok( $pos_define < strpos( $new, "That's all" ) );
		$res = wpconfig_test_eval( $new );
		T::eq( 'h', $res['host'] );
	},
	'get and has define'                  => function () {
		$c = wpconfig_test_sample();
		T::eq( 'alte_db', Sicherung_Wpconfig::get_define( $c, 'DB_NAME' ) );
		T::eq( 'alter_user', Sicherung_Wpconfig::get_define( $c, 'DB_USER' ) );
		T::eq( 'a\'b"c);d$x\\', Sicherung_Wpconfig::get_define( $c, 'DB_PASSWORD' ) );
		T::eq( null, Sicherung_Wpconfig::get_define( $c, 'DB_HOST' ) );
		T::ok( Sicherung_Wpconfig::has_define( $c, 'DB_HOST' ) );
		T::ok( ! Sicherung_Wpconfig::has_define( $c, 'WP_DEBUG' ) );
	},
	'table prefix and salts'              => function () {
		$c = Sicherung_Wpconfig::set_table_prefix( wpconfig_test_sample(), 'neu_' );
		T::contains( "\$table_prefix = 'neu_';", $c );
		$sample = "<?php\ndefine( 'AUTH_KEY',         'put your unique phrase here' );\ndefine( 'NONCE_SALT', 'put your unique phrase here' );\n";
		$salted = Sicherung_Wpconfig::fill_salts( $sample );
		T::not_contains( 'put your unique phrase here', $salted );
		T::contains( "define( 'LOGGED_IN_KEY', '", $salted, 'fehlende Salts werden ergänzt' );
		$lint = Sicherung_Wpconfig::fill_salts( "<?php\n" );
		T::eq( 8, substr_count( $lint, 'define(' ) );
	},
	'htaccess base rewrite'               => function () {
		$ht  = "RewriteBase /bleibt/\n# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase /alt/\nRewriteRule ^index\\.php$ - [L]\nRewriteRule . /alt/index.php [L]\n</IfModule>\n# END WordPress\n";
		$new = Sicherung_Wpconfig::rewrite_htaccess( $ht, '/alt', '/' );
		T::contains( "RewriteBase /\n", $new );
		T::contains( 'RewriteRule . /index.php [L]', $new );
		T::contains( 'RewriteBase /bleibt/', $new, 'außerhalb des WordPress-Blocks unverändert' );
		$back = Sicherung_Wpconfig::rewrite_htaccess( $new, '/', '/neu/unter' );
		T::contains( 'RewriteBase /neu/unter/', $back );
		T::contains( 'RewriteRule . /neu/unter/index.php [L]', $back );
		T::eq( $ht, Sicherung_Wpconfig::rewrite_htaccess( $ht, '/alt/', '/alt' ) );
	},
	'installer build'                     => function () {
		$dir      = T::tmpdir();
		$plugin   = dirname( __DIR__, 2 );
		$manifest = array(
			'id'          => 'sicherung-test-20240101-000000-abcdef',
			'created'     => 1700000000,
			'root_path'   => '/home/alt/public_html',
			'abspath_rel' => '',
			'prefix'      => 'wp_',
			'tables'      => array( 'wp_options' ),
			'wp_config'   => 'wp-config.php',
			'site'        => array(
				'home'    => 'https://alt.example.at',
				'siteurl' => 'https://alt.example.at',
				'name'    => 'Testseite',
			),
		);
		$config   = Sicherung_Package::config( $manifest, 'x.zip', 'ABCD-EFGH-JKLM-NPQR-STUV' );
		T::eq( Sicherung_Util::key_hash( 'abcd efgh jklm npqr stuv', $config['key_salt'] ), $config['key_hash'] );
		T::not_contains( 'ABCD', json_encode( $config ), 'Schlüssel nicht im Klartext' );
		$code = Sicherung_Package::build( $plugin . '/installer/installer-template.php', $plugin . '/includes/lib', $config );
		T::not_contains( Sicherung_Package::LIB_MARKER, $code );
		T::not_contains( Sicherung_Package::CONFIG_MARKER, $code );
		T::contains( 'class Sicherung_Search_Replace', $code );
		file_put_contents( $dir . '/installer.php', $code );
		$lint = shell_exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $dir . '/installer.php' ) . ' 2>&1' );
		T::contains( 'No syntax errors', $lint );
		// A GET request renders the key form (CLI run: no REQUEST_METHOD).
		$html = shell_exec( 'cd ' . escapeshellarg( $dir ) . ' && ' . escapeshellarg( PHP_BINARY ) . ' installer.php 2>&1' );
		T::contains( 'Zugangsschlüssel', $html );
		T::contains( 'Testseite', $html );
		// Refuses to run inside the storage folder.
		touch( $dir . '/' . Sicherung_Storage::MARKER );
		$out = shell_exec( 'cd ' . escapeshellarg( $dir ) . ' && ' . escapeshellarg( PHP_BINARY ) . ' installer.php 2>&1' );
		T::contains( 'Sicherungsordner', $out );
	},
	'installer template alone does nothing' => function () {
		$plugin = dirname( __DIR__, 2 );
		$out    = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $plugin . '/installer/installer-template.php' ) . ' 2>&1' );
		T::eq( 'Dieser Installer ist nicht konfiguriert.', trim( (string) $out ) );
	},
);
