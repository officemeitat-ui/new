<?php
/**
 * Protected storage folder for backups.
 *
 * Layout:
 *   <id>.zip            archive (files + sicherung-data/database.sql + manifest)
 *   <id>.json           meta data for the list
 *   <id>-installer.php  installer of a migration package (optional)
 *   job.json            state of the running job
 *   work-<job>/         temporary files of a running job
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Storage folder.
 */
class Sicherung_Storage {

	const MARKER = '.sicherung-storage';

	/**
	 * Folder.
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * Constructor.
	 *
	 * @param string $dir Folder.
	 */
	public function __construct( $dir ) {
		$this->dir = rtrim( Sicherung_Util::normalize_path( $dir ), '/' );
	}

	/**
	 * Folder path.
	 *
	 * @return string
	 */
	public function dir() {
		return $this->dir;
	}

	/**
	 * Absolute path of a file in the folder.
	 *
	 * @param string $name File name (no folders).
	 * @return string
	 */
	public function path( $name ) {
		return $this->dir . '/' . basename( (string) $name );
	}

	/**
	 * Content of the protection files.
	 *
	 * @return array File name => content.
	 */
	public static function protection_files() {
		return array(
			'.htaccess'  => "# Sicherung: kein Zugriff über das Web\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\nOptions -Indexes\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t\t<security>\n\t\t\t<authorization>\n\t\t\t\t<remove users=\"*\" roles=\"\" verbs=\"\" />\n\t\t\t\t<add accessType=\"Deny\" users=\"*\" />\n\t\t\t</authorization>\n\t\t</security>\n\t</system.webServer>\n</configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
			'index.html' => '',
			self::MARKER => "Sicherung storage folder. Do not run installers from here.\n",
		);
	}

	/**
	 * Creates the folder and the protection files.
	 *
	 * @return bool
	 */
	public function ensure() {
		if ( ! is_dir( $this->dir ) && ! @mkdir( $this->dir, 0755, true ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return false;
		}
		foreach ( self::protection_files() as $name => $content ) {
			$file = $this->dir . '/' . $name;
			if ( ! is_file( $file ) || ( '' !== $content && file_get_contents( $file ) !== $content ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				if ( false === @file_put_contents( $file, $content ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
					return false;
				}
			}
		}
		return is_writable( $this->dir );
	}

	/**
	 * Whether an id has the allowed form.
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public static function valid_id( $id ) {
		return is_string( $id ) && (bool) preg_match( '/^[a-z0-9][a-z0-9\-]{5,120}$/', $id );
	}

	/**
	 * New backup id: sicherung-<host>-<date>-<random>.
	 *
	 * @param string $host Host name of the site.
	 * @param int    $time Time stamp.
	 * @return string
	 */
	public static function new_id( $host, $time ) {
		$host = strtolower( preg_replace( '/[^a-z0-9]+/i', '-', (string) $host ) );
		$host = trim( substr( $host, 0, 40 ), '-' );
		if ( '' === $host ) {
			$host = 'site';
		}
		return 'sicherung-' . $host . '-' . gmdate( 'Ymd-His', (int) $time ) . '-' . Sicherung_Util::random_string( 6 );
	}

	/**
	 * Meta data of one backup.
	 *
	 * @param string $id Id.
	 * @return array|null
	 */
	public function get( $id ) {
		if ( ! self::valid_id( $id ) ) {
			return null;
		}
		$file = $this->dir . '/' . $id . '.json';
		if ( ! is_file( $file ) ) {
			return null;
		}
		$meta = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $meta ) || ! isset( $meta['id'] ) || $meta['id'] !== $id ) {
			return null;
		}
		$archive = $this->dir . '/' . $id . '.zip';
		if ( ! is_file( $archive ) ) {
			return null;
		}
		$meta['size'] = (int) filesize( $archive );
		if ( ! empty( $meta['installer'] ) && ! is_file( $this->dir . '/' . basename( $meta['installer'] ) ) ) {
			$meta['installer'] = '';
		}
		return $meta;
	}

	/**
	 * Saves meta data.
	 *
	 * @param array $meta Meta (must contain a valid id).
	 * @return bool
	 */
	public function save_meta( array $meta ) {
		if ( empty( $meta['id'] ) || ! self::valid_id( $meta['id'] ) ) {
			return false;
		}
		return Sicherung_Util::atomic_write( $this->dir . '/' . $meta['id'] . '.json', json_encode( $meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );
	}

	/**
	 * All complete backups, newest first.
	 *
	 * @return array
	 */
	public function all() {
		$list = array();
		foreach ( (array) glob( $this->dir . '/*.json' ) as $file ) {
			$id = basename( (string) $file, '.json' );
			if ( 'job' === $id ) {
				continue;
			}
			$meta = $this->get( $id );
			if ( $meta ) {
				$list[] = $meta;
			}
		}
		usort(
			$list,
			function ( $a, $b ) {
				return (int) $b['created'] - (int) $a['created'];
			}
		);
		return $list;
	}

	/**
	 * Deletes a backup (archive, meta, installer).
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public function delete( $id ) {
		if ( ! self::valid_id( $id ) ) {
			return false;
		}
		$ok = true;
		foreach ( array( $id . '.zip', $id . '.json', $id . '-installer.php' ) as $name ) {
			$file = $this->dir . '/' . $name;
			if ( is_file( $file ) && ! @unlink( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$ok = false;
			}
		}
		return $ok;
	}

	/**
	 * Keeps the newest $keep backups and deletes older ones.
	 *
	 * @param int    $keep    Number to keep (0 = keep all).
	 * @param string $protect Id that is never deleted.
	 * @return string[] Deleted ids.
	 */
	public function apply_retention( $keep, $protect = '' ) {
		$keep = (int) $keep;
		if ( $keep <= 0 ) {
			return array();
		}
		$deleted = array();
		$all     = $this->all();
		$kept    = 0;
		foreach ( $all as $meta ) {
			if ( $meta['id'] === $protect || $kept < $keep ) {
				$kept++;
				continue;
			}
			if ( $this->delete( $meta['id'] ) ) {
				$deleted[] = $meta['id'];
			}
		}
		return $deleted;
	}

	/**
	 * Removes work folders that are not used by the given job.
	 *
	 * @param string $keep_job Job id whose folder stays.
	 * @return void
	 */
	public function cleanup_work( $keep_job = '' ) {
		foreach ( (array) glob( $this->dir . '/work-*', GLOB_ONLYDIR ) as $dir ) {
			if ( '' !== $keep_job && basename( (string) $dir ) === 'work-' . $keep_job ) {
				continue;
			}
			Sicherung_Util::remove_tree( (string) $dir );
		}
	}

	/**
	 * Free disk space in the folder (bytes) or null if unknown.
	 *
	 * @return float|null
	 */
	public function free_space() {
		if ( ! function_exists( 'disk_free_space' ) ) {
			return null;
		}
		$free = @disk_free_space( $this->dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false === $free ? null : (float) $free;
	}
}
