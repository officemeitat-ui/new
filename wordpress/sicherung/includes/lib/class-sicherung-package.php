<?php
/**
 * Builds the standalone installer.php of a migration package.
 *
 * The installer is created from installer/installer-template.php. The
 * library classes it needs are copied into it, together with a small
 * configuration (archive name, old URL and path, table prefix) and the hash
 * of a random access key. The key itself is not stored in the installer.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Migration package builder.
 */
class Sicherung_Package {

	const LIB_MARKER    = '// @@SICHERUNG_LIB@@';
	const CONFIG_MARKER = '@@SICHERUNG_CONFIG@@';

	/**
	 * Library files needed by the installer, in load order.
	 *
	 * @return string[]
	 */
	public static function lib_files() {
		return array(
			'class-sicherung-util.php',
			'class-sicherung-budget.php',
			'class-sicherung-state-store.php',
			'class-sicherung-sql.php',
			'class-sicherung-sql-reader.php',
			'class-sicherung-db.php',
			'class-sicherung-dumper.php',
			'class-sicherung-importer.php',
			'class-sicherung-search-replace.php',
			'class-sicherung-db-replacer.php',
			'class-sicherung-extractor.php',
			'class-sicherung-wpconfig.php',
		);
	}

	/**
	 * Installer configuration from backup meta data and manifest.
	 *
	 * @param array  $manifest Manifest of the archive.
	 * @param string $archive  Archive file name.
	 * @param string $key      Access key (plain).
	 * @return array
	 */
	public static function config( array $manifest, $archive, $key ) {
		$salt = Sicherung_Util::random_string( 24 );
		$site = isset( $manifest['site'] ) && is_array( $manifest['site'] ) ? $manifest['site'] : array();
		return array(
			'format'      => 1,
			'id'          => (string) $manifest['id'],
			'archive'     => basename( (string) $archive ),
			'created'     => (int) $manifest['created'],
			'key_salt'    => $salt,
			'key_hash'    => Sicherung_Util::key_hash( $key, $salt ),
			'home'        => isset( $site['home'] ) ? (string) $site['home'] : '',
			'siteurl'     => isset( $site['siteurl'] ) ? (string) $site['siteurl'] : '',
			'name'        => isset( $site['name'] ) ? (string) $site['name'] : '',
			'root_path'   => (string) $manifest['root_path'],
			'abspath_rel' => (string) $manifest['abspath_rel'],
			'prefix'      => (string) $manifest['prefix'],
			'tables'      => array_values( (array) $manifest['tables'] ),
			'wp_config'   => (string) $manifest['wp_config'],
			'wp_version'  => isset( $site['wp_version'] ) ? (string) $site['wp_version'] : '',
			'php_version' => isset( $site['php_version'] ) ? (string) $site['php_version'] : '',
			'multisite'   => ! empty( $site['multisite'] ),
			'generator'   => isset( $manifest['generator'] ) ? (string) $manifest['generator'] : '',
		);
	}

	/**
	 * Builds the installer source code.
	 *
	 * @param string $template Path of installer-template.php.
	 * @param string $lib_dir  Folder of the library classes.
	 * @param array  $config   Configuration from config().
	 * @return string
	 * @throws RuntimeException On errors.
	 */
	public static function build( $template, $lib_dir, array $config ) {
		$src = @file_get_contents( $template ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		if ( false === $src || false === strpos( $src, self::LIB_MARKER ) || false === strpos( $src, self::CONFIG_MARKER ) ) {
			throw new RuntimeException( 'Installer-Vorlage fehlt oder ist beschädigt.' );
		}
		$lib = '';
		foreach ( self::lib_files() as $file ) {
			$code = @file_get_contents( rtrim( $lib_dir, '/' ) . '/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			if ( false === $code ) {
				throw new RuntimeException( 'Bibliotheksdatei fehlt: ' . $file );
			}
			$code = preg_replace( '/^<\?php\s*/', '', $code );
			if ( false !== strpos( $code, '?>' . "\n" ) && preg_match( '/\?>\s*$/', $code ) ) {
				$code = preg_replace( '/\?>\s*$/', '', $code );
			}
			$lib .= "\n// ---- " . $file . " ----\n" . $code . "\n";
		}
		$json = json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			throw new RuntimeException( 'Installer-Konfiguration kann nicht erstellt werden.' );
		}
		$src = str_replace( self::CONFIG_MARKER, base64_encode( $json ), $src );
		$src = str_replace( self::LIB_MARKER, $lib, $src );
		return $src;
	}

	/**
	 * Creates the installer for a stored backup and records it in the meta data.
	 *
	 * @param Sicherung_Storage $storage  Storage.
	 * @param array             $meta     Backup meta data.
	 * @param string            $template Template path.
	 * @param string            $lib_dir  Library folder.
	 * @return string The access key (shown once to the user).
	 * @throws RuntimeException On errors.
	 */
	public static function create_installer( Sicherung_Storage $storage, array $meta, $template, $lib_dir ) {
		if ( empty( $meta['components']['db'] ) || empty( $meta['components']['files'] ) ) {
			throw new RuntimeException( 'Ein Umzugspaket braucht eine vollständige Sicherung (Dateien und Datenbank).' );
		}
		$archive = $storage->path( $meta['id'] . '.zip' );
		$raw     = Sicherung_Extractor::read_entry( $archive, Sicherung_Backup_Engine::DATA_DIR . '/manifest.json' );
		$manifest = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $manifest ) || ! isset( $manifest['id'] ) || $manifest['id'] !== $meta['id'] ) {
			throw new RuntimeException( 'Manifest im Archiv fehlt oder passt nicht zur Sicherung.' );
		}
		$key    = Sicherung_Util::access_key();
		$config = self::config( $manifest, $meta['id'] . '.zip', $key );
		$code   = self::build( $template, $lib_dir, $config );
		$file   = $storage->path( $meta['id'] . '-installer.php' );
		if ( ! Sicherung_Util::atomic_write( $file, $code ) ) {
			throw new RuntimeException( 'Installer kann nicht gespeichert werden.' );
		}
		$meta['installer'] = $meta['id'] . '-installer.php';
		$meta['key']       = $key;
		unset( $meta['size'] );
		$storage->save_meta( $meta );
		return $key;
	}
}
