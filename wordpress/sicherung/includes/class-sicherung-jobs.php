<?php
/**
 * WordPress glue for backup and restore jobs: storage folder, context from
 * the site, one job at a time, steps with lock, retention and e-mails.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job management.
 */
class Sicherung_Jobs {

	const STORAGE_OPTION = 'sicherung_storage';
	const LAST_OPTION    = 'sicherung_last';
	const STALLED_AFTER  = 600;

	/**
	 * Activation: create the storage folder and the schedule.
	 *
	 * @return void
	 */
	public static function activate() {
		self::storage();
		Sicherung_Scheduler::reschedule();
	}

	/**
	 * The storage folder (created on first use with a random name).
	 *
	 * @return Sicherung_Storage
	 */
	public static function storage() {
		$name = get_option( self::STORAGE_OPTION );
		if ( ! is_string( $name ) || ! preg_match( '/^sicherung-[a-z0-9]{12,32}$/', $name ) ) {
			$name = 'sicherung-' . Sicherung_Util::random_string( 16 );
			update_option( self::STORAGE_OPTION, $name, false );
		}
		$storage = new Sicherung_Storage( WP_CONTENT_DIR . '/' . $name );
		$storage->ensure();
		return $storage;
	}

	/**
	 * State file of the current job.
	 *
	 * @return Sicherung_State_Store
	 */
	public static function store() {
		return new Sicherung_State_Store( self::storage()->path( 'job.json' ) );
	}

	/**
	 * Current job state (or null).
	 *
	 * @return array|null
	 */
	public static function current() {
		return self::store()->load();
	}

	/**
	 * Database adapter using WordPress' connection.
	 *
	 * @return Sicherung_Db_Interface
	 */
	public static function db() {
		global $wpdb;
		if ( isset( $wpdb->dbh ) && $wpdb->dbh instanceof mysqli ) {
			return new Sicherung_Db_Mysqli( $wpdb->dbh );
		}
		return new Sicherung_Db_Wpdb( $wpdb );
	}

	/**
	 * Root folder of the site, WordPress folder and location of wp-config.php.
	 *
	 * @return array
	 */
	public static function site_paths() {
		$abspath = Sicherung_Util::normalize_path( ABSPATH );
		$root    = $abspath;
		$home    = untrailingslashit( set_url_scheme( (string) get_option( 'home' ), 'http' ) );
		$siteurl = untrailingslashit( set_url_scheme( (string) get_option( 'siteurl' ), 'http' ) );
		if ( $home !== $siteurl && 0 === stripos( $siteurl, $home . '/' ) ) {
			// WordPress in its own folder (e.g. /wp): back up the whole site folder.
			$sub = trim( substr( $siteurl, strlen( $home ) ), '/' );
			$len = strlen( $sub );
			if ( '' !== $sub && substr( $abspath, -$len - 1 ) === '/' . $sub ) {
				$candidate = substr( $abspath, 0, -$len - 1 );
				if ( '' !== $candidate && is_file( $candidate . '/index.php' ) ) {
					$root = $candidate;
				}
			}
		}
		$abspath_rel   = ( $root === $abspath ) ? '' : ltrim( substr( $abspath, strlen( $root ) ), '/' );
		$wp_config_rel = ltrim( $abspath_rel . '/wp-config.php', '/' );
		$extra         = array();
		if ( ! is_file( $abspath . '/wp-config.php' ) ) {
			$up = Sicherung_Util::normalize_path( dirname( $abspath ) );
			if ( is_file( $up . '/wp-config.php' ) && ! is_file( $up . '/wp-settings.php' ) ) {
				if ( $up === $root || 0 === strpos( $up . '/', $root . '/' ) ) {
					$wp_config_rel = ltrim( substr( $up, strlen( $root ) ) . '/wp-config.php', '/' );
				} else {
					// wp-config.php above the site folder: stored next to WordPress in the archive.
					$extra[ $wp_config_rel ] = $up . '/wp-config.php';
				}
			}
		}
		return array(
			'root'          => $root,
			'abspath_rel'   => $abspath_rel,
			'wp_config_rel' => $wp_config_rel,
			'extra'         => $extra,
		);
	}

	/**
	 * Relative path of $path below $root (with trailing slash) or ''.
	 *
	 * @param string $path Absolute path.
	 * @param string $root Root.
	 * @return string
	 */
	private static function rel_dir( $path, $root ) {
		$path = Sicherung_Util::normalize_path( $path );
		$root = Sicherung_Util::normalize_path( $root );
		if ( 0 !== strpos( $path . '/', $root . '/' ) || $path === $root ) {
			return '';
		}
		return ltrim( substr( $path, strlen( $root ) ), '/' ) . '/';
	}

	/**
	 * Site information for the manifest.
	 *
	 * @return array
	 */
	public static function site_info() {
		return array(
			'home'        => (string) get_option( 'home' ),
			'siteurl'     => (string) get_option( 'siteurl' ),
			'name'        => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'wp_version'  => (string) get_bloginfo( 'version' ),
			'php_version' => PHP_VERSION,
			'multisite'   => is_multisite(),
			'charset'     => defined( 'DB_CHARSET' ) ? DB_CHARSET : '',
			'locale'      => get_locale(),
		);
	}

	/**
	 * Starts a backup.
	 *
	 * @param string $type   full, db or package.
	 * @param string $origin manual or scheduled.
	 * @return array|WP_Error State.
	 */
	public static function start_backup( $type = 'full', $origin = 'manual' ) {
		global $wpdb;
		if ( ! in_array( $type, array( 'full', 'db', 'package' ), true ) ) {
			$type = 'full';
		}
		if ( 'package' === $type && is_multisite() ) {
			return new WP_Error( 'sicherung_multisite', __( 'Umzugspakete werden für Multisite-Netzwerke nicht unterstützt.', 'sicherung' ) );
		}
		if ( ! Sicherung_Archiver::available() ) {
			return new WP_Error( 'sicherung_zip', __( 'Die PHP-Erweiterungen zip (ZipArchive) und zlib werden benötigt. Bitte beim Hoster aktivieren lassen.', 'sicherung' ) );
		}
		$storage = self::storage();
		if ( ! is_writable( $storage->dir() ) ) {
			return new WP_Error( 'sicherung_storage', __( 'Der Sicherungsordner ist nicht beschreibbar.', 'sicherung' ) );
		}
		$free = $storage->free_space();
		if ( null !== $free && $free < 104857600 ) {
			return new WP_Error( 'sicherung_space', __( 'Zu wenig freier Speicherplatz (unter 100 MB).', 'sicherung' ) );
		}
		$store = self::store();
		if ( ! $store->lock() ) {
			return new WP_Error( 'sicherung_busy', __( 'Es läuft gerade ein anderer Vorgang.', 'sicherung' ) );
		}
		$current = $store->load();
		if ( is_array( $current ) && 'running' === $current['status'] ) {
			$store->unlock();
			return new WP_Error( 'sicherung_busy', __( 'Es läuft gerade ein anderer Vorgang.', 'sicherung' ) );
		}
		$settings   = Sicherung_Settings::get();
		$paths      = self::site_paths();
		$exclusions = array_merge( Sicherung_Exclusions::defaults(), Sicherung_Exclusions::parse_lines( $settings['exclusions'] ) );
		$host       = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$ctx        = array(
			'job_id'         => Sicherung_Util::random_string( 12 ),
			'backup_id'      => Sicherung_Storage::new_id( $host, time() ),
			'storage_dir'    => $storage->dir(),
			'root'           => $paths['root'],
			'abspath_rel'    => $paths['abspath_rel'],
			'wp_config_rel'  => $paths['wp_config_rel'],
			'extra_files'    => $paths['extra'],
			'prefix'         => $wpdb->base_prefix,
			'db'             => true,
			'files'          => 'db' !== $type,
			'exclusions'     => $exclusions,
			'max_file_size'  => (int) $settings['max_file_mb'] * 1048576,
			'skip_paths'     => array( $storage->dir() ),
			'site'           => self::site_info(),
			'origin'         => $origin,
			'package'        => 'package' === $type,
			'template'       => SICHERUNG_DIR . '/installer/installer-template.php',
			'lib_dir'        => SICHERUNG_DIR . '/includes/lib',
			'plugin_version' => SICHERUNG_VERSION,
		);
		$state               = Sicherung_Backup_Engine::create( $ctx );
		$state['cron_token'] = Sicherung_Util::random_string( 32 );
		$state['factor']     = 1.0;
		$labels              = array(
			'full'    => __( 'Vollständige Sicherung', 'sicherung' ),
			'db'      => __( 'Datenbank-Sicherung', 'sicherung' ),
			'package' => __( 'Umzugspaket', 'sicherung' ),
		);
		$state['label']      = $labels[ $type ];
		Sicherung_Backup_Engine::log( $state, $state['label'] . ' gestartet (' . ( 'scheduled' === $origin ? 'geplant' : 'manuell' ) . ').' );
		$storage->cleanup_work();
		$store->save( $state );
		$store->unlock();
		return $state;
	}

	/**
	 * Starts a restore of a stored backup.
	 *
	 * @param string $id   Backup id.
	 * @param array  $opts array( 'db' => bool, 'files' => bool, 'wp_config' => bool ).
	 * @return array|WP_Error
	 */
	public static function start_restore( $id, array $opts ) {
		global $wpdb;
		$storage = self::storage();
		$meta    = $storage->get( $id );
		if ( ! $meta ) {
			return new WP_Error( 'sicherung_missing', __( 'Die Sicherung wurde nicht gefunden.', 'sicherung' ) );
		}
		$db    = ! empty( $opts['db'] ) && ! empty( $meta['components']['db'] );
		$files = ! empty( $opts['files'] ) && ! empty( $meta['components']['files'] );
		if ( ! $db && ! $files ) {
			return new WP_Error( 'sicherung_nothing', __( 'Bitte Dateien und/oder Datenbank auswählen.', 'sicherung' ) );
		}
		if ( is_multisite() ) {
			return new WP_Error( 'sicherung_multisite', __( 'Die Wiederherstellung wird in Multisite-Netzwerken nicht unterstützt.', 'sicherung' ) );
		}
		$store = self::store();
		if ( ! $store->lock() ) {
			return new WP_Error( 'sicherung_busy', __( 'Es läuft gerade ein anderer Vorgang.', 'sicherung' ) );
		}
		$current = $store->load();
		if ( is_array( $current ) && 'running' === $current['status'] ) {
			$store->unlock();
			return new WP_Error( 'sicherung_busy', __( 'Es läuft gerade ein anderer Vorgang.', 'sicherung' ) );
		}
		$paths = self::site_paths();
		$skip  = array_filter(
			array(
				self::rel_dir( SICHERUNG_DIR, $paths['root'] ),
				self::rel_dir( $storage->dir(), $paths['root'] ),
			)
		);
		$ctx   = array(
			'job_id'         => Sicherung_Util::random_string( 12 ),
			'backup_id'      => $id,
			'archive'        => $storage->path( $id . '.zip' ),
			'storage_dir'    => $storage->dir(),
			'root'           => $paths['root'],
			'prefix'         => $wpdb->base_prefix,
			'home'           => (string) get_option( 'home' ),
			'db'             => $db,
			'files'          => $files,
			'skip'           => array_values( $skip ),
			'keep_wp_config' => empty( $opts['wp_config'] ),
			'wp_config'      => $paths['wp_config_rel'],
			'origin'         => 'manual',
		);
		$state               = Sicherung_Restore_Engine::create( $ctx );
		$state['cron_token'] = Sicherung_Util::random_string( 32 );
		$state['factor']     = 1.0;
		$state['label']      = __( 'Wiederherstellung', 'sicherung' );
		$uid                 = get_current_user_id();
		$state['user']       = array(
			'id'     => $uid,
			'tokens' => $uid ? get_user_meta( $uid, 'session_tokens', true ) : array(),
		);
		Sicherung_Backup_Engine::log( $state, 'Wiederherstellung von ' . $id . ' gestartet.' );
		$storage->cleanup_work();
		$store->save( $state );
		$store->unlock();
		return $state;
	}

	/**
	 * Runs one step of the current job.
	 *
	 * @param float $seconds Seconds (0 = from settings/PHP limit).
	 * @return array array( 'state' => array|null, 'busy' => bool )
	 */
	public static function run_step( $seconds = 0 ) {
		$store = self::store();
		if ( ! $store->lock() ) {
			return array(
				'state' => $store->load(),
				'busy'  => true,
			);
		}
		$state = $store->load();
		if ( ! is_array( $state ) || 'running' !== $state['status'] ) {
			$store->unlock();
			return array(
				'state' => $state,
				'busy'  => false,
			);
		}
		$settings = Sicherung_Settings::get();
		$factor   = isset( $state['factor'] ) ? (float) $state['factor'] : 1.0;
		if ( ! empty( $state['step_open'] ) ) {
			// The previous step did not finish (time limit or server stop).
			$factor              = max( 0.25, $factor / 2 );
			$state['recovering'] = true;
			Sicherung_Backup_Engine::log( $state, 'Der letzte Schritt wurde unterbrochen, es geht mit kürzeren Schritten weiter.' );
		}
		$state['factor']    = $factor;
		$state['step_open'] = true;
		$store->save( $state );

		$secs = $seconds > 0 ? (float) $seconds : Sicherung_Util::step_seconds( (int) $settings['step_seconds'] );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( (int) max( 60, $secs * 3 ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		ignore_user_abort( true );
		$budget = new Sicherung_Budget( $secs * $factor );

		if ( 'restore' === $state['type'] ) {
			$engine = new Sicherung_Restore_Engine( self::db(), array( __CLASS__, 'after_swap' ) );
		} else {
			$engine = new Sicherung_Backup_Engine( self::db() );
		}
		$engine->step( $state, $budget );
		unset( $state['recovering'] );
		$state['step_open'] = false;
		if ( 'running' !== $state['status'] ) {
			self::finish( $state );
		}
		$store->save( $state );
		$store->unlock();
		return array(
			'state' => $state,
			'busy'  => false,
		);
	}

	/**
	 * Called right after the restored tables became active: keeps the
	 * current login session and clears caches.
	 *
	 * @param array $state State.
	 * @return void
	 */
	public static function after_swap( array $state ) {
		global $wpdb;
		wp_cache_flush();
		$uid    = isset( $state['user']['id'] ) ? (int) $state['user']['id'] : 0;
		$tokens = isset( $state['user']['tokens'] ) ? $state['user']['tokens'] : array();
		if ( $uid > 0 && is_array( $tokens ) && $tokens ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID = %d", $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $exists ) {
				$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->usermeta,
					array(
						'user_id'  => $uid,
						'meta_key' => 'session_tokens', // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				);
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->usermeta,
					array(
						'user_id'    => $uid,
						'meta_key'   => 'session_tokens', // phpcs:ignore WordPress.DB.SlowDBQuery
						'meta_value' => maybe_serialize( $tokens ), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				);
			}
		}
		wp_cache_flush();
	}

	/**
	 * Work after a job ended (done, failed).
	 *
	 * @param array $state State.
	 * @return void
	 */
	private static function finish( array &$state ) {
		$settings = Sicherung_Settings::get();
		$origin   = isset( $state['ctx']['origin'] ) ? $state['ctx']['origin'] : 'manual';
		if ( 'done' === $state['status'] && 'backup' === $state['type'] ) {
			$deleted = self::storage()->apply_retention( (int) $settings['keep'], $state['ctx']['backup_id'] );
			if ( $deleted ) {
				Sicherung_Backup_Engine::log( $state, 'Alte Sicherungen gelöscht: ' . implode( ', ', $deleted ) );
			}
		}
		if ( 'failed' === $state['status'] && 'backup' === $state['type'] ) {
			Sicherung_Backup_Engine::cleanup( $state );
		}
		if ( 'restore' === $state['type'] ) {
			wp_cache_flush();
		}
		if ( 'failed' === $state['status'] && 'scheduled' === $origin ) {
			self::notify_failure( $state );
		}
		update_option(
			self::LAST_OPTION,
			array(
				'type'   => $state['type'],
				'status' => $state['status'],
				'time'   => time(),
				'error'  => $state['error'],
				'id'     => isset( $state['result']['id'] ) ? $state['result']['id'] : '',
				'origin' => $origin,
			),
			false
		);
	}

	/**
	 * Sends the failure e-mail (if enabled).
	 *
	 * @param array|string $state State or message.
	 * @return void
	 */
	public static function notify_failure( $state ) {
		$settings = Sicherung_Settings::get();
		if ( empty( $settings['mail_on_failure'] ) ) {
			return;
		}
		$error = is_array( $state ) ? (string) $state['error'] : (string) $state;
		$log   = is_array( $state ) ? implode( "\n", array_slice( $state['log'], -20 ) ) : '';
		$site  = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Geplante Sicherung fehlgeschlagen', 'sicherung' ), $site );
		$body    = sprintf(
			/* translators: 1: site address, 2: error message */
			__( "Die geplante Sicherung der Website %1\$s ist fehlgeschlagen.\n\nFehler: %2\$s", 'sicherung' ),
			home_url(),
			$error
		);
		if ( '' !== $log ) {
			$body .= "\n\n" . __( 'Protokoll:', 'sicherung' ) . "\n" . $log;
		}
		$body .= "\n\n" . admin_url( 'tools.php?page=sicherung' );
		wp_mail( (string) get_option( 'admin_email' ), $subject, $body );
	}

	/**
	 * Cancels the current job.
	 *
	 * @return true|WP_Error
	 */
	public static function cancel() {
		$store = self::store();
		if ( ! $store->lock() ) {
			return new WP_Error( 'sicherung_busy', __( 'Ein Schritt läuft gerade. Bitte in ein paar Sekunden noch einmal versuchen.', 'sicherung' ) );
		}
		$state = $store->load();
		if ( is_array( $state ) && 'running' === $state['status'] ) {
			if ( 'restore' === $state['type'] && ! empty( $state['swapped'] ) ) {
				$store->unlock();
				return new WP_Error( 'sicherung_late', __( 'Die Datenbank ist bereits ausgetauscht; der Vorgang wird fertig ausgeführt.', 'sicherung' ) );
			}
			$state['status'] = 'cancelled';
			$state['error']  = __( 'Abgebrochen.', 'sicherung' );
			Sicherung_Backup_Engine::log( $state, 'Vorgang abgebrochen.' );
			if ( 'restore' === $state['type'] ) {
				$engine = new Sicherung_Restore_Engine( self::db() );
				$engine->drop_temp_tables( $state );
			}
			Sicherung_Backup_Engine::cleanup( $state );
			$store->save( $state );
		}
		$store->unlock();
		return true;
	}

	/**
	 * Fires a non-blocking request that continues a job in the background.
	 *
	 * @param array $state State.
	 * @return void
	 */
	public static function continue_async( array $state ) {
		if ( empty( $state['cron_token'] ) ) {
			return;
		}
		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
				'body'      => array(
					'action' => 'sicherung_continue',
					'job'    => $state['job_id'],
					'token'  => $state['cron_token'],
				),
			)
		);
	}

	/**
	 * State prepared for the admin page (no paths, no tokens).
	 *
	 * @param array|null $state State.
	 * @return array|null
	 */
	public static function public_state( $state ) {
		if ( ! is_array( $state ) ) {
			return null;
		}
		$progress = ( 'restore' === $state['type'] ) ? Sicherung_Restore_Engine::progress( $state ) : Sicherung_Backup_Engine::progress( $state );
		$result   = is_array( $state['result'] ) ? $state['result'] : array();
		return array(
			'type'     => $state['type'],
			'label'    => isset( $state['label'] ) ? $state['label'] : '',
			'status'   => $state['status'],
			'phase'    => $state['phase'],
			'progress' => $progress,
			'message'  => $state['message'],
			'error'    => $state['error'],
			'log'      => array_slice( (array) $state['log'], -15 ),
			'result'   => array(
				'id'        => isset( $result['id'] ) ? $result['id'] : '',
				'key'       => isset( $result['key'] ) ? $result['key'] : '',
				'installer' => ! empty( $result['installer'] ),
			),
			'origin'   => isset( $state['ctx']['origin'] ) ? $state['ctx']['origin'] : 'manual',
			'stalled'  => 'running' === $state['status'] && (int) $state['updated'] < time() - self::STALLED_AFTER,
			'started'  => (int) $state['started'],
		);
	}
}
