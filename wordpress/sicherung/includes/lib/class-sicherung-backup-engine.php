<?php
/**
 * Backup job: database dump, file scan, ZIP archive, finalisation and
 * (optionally) the installer of a migration package. Each call of step()
 * does as much work as the budget allows and stores everything it needs to
 * continue in the state array.
 *
 * The engine itself does not use WordPress functions; the plugin passes a
 * context with paths and site data, so the engine also runs in the tests.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Backup engine.
 */
class Sicherung_Backup_Engine {

	const DATA_DIR = 'sicherung-data';

	/**
	 * Database (null for file-only backups).
	 *
	 * @var Sicherung_Db_Interface|null
	 */
	private $db;

	/**
	 * Constructor.
	 *
	 * @param Sicherung_Db_Interface|null $db Database.
	 */
	public function __construct( $db = null ) {
		$this->db = $db;
	}

	/**
	 * Creates the state of a new backup job.
	 *
	 * @param array $ctx Context: job_id, backup_id, storage_dir, root, abspath_rel,
	 *                   prefix, db (bool), files (bool), exclusions (array),
	 *                   max_file_size (bytes), extra_files (entry => source),
	 *                   site (array), origin, package (bool), template, lib_dir,
	 *                   plugin_version.
	 * @return array
	 */
	public static function create( array $ctx ) {
		$ctx = array_merge(
			array(
				'db'            => true,
				'files'         => true,
				'exclusions'    => Sicherung_Exclusions::defaults(),
				'max_file_size' => 0,
				'extra_files'   => array(),
				'skip_paths'    => array(),
				'abspath_rel'   => '',
				'prefix'        => '',
				'site'          => array(),
				'origin'        => 'manual',
				'package'       => false,
				'template'      => '',
				'lib_dir'       => '',
				'plugin_version' => '',
				'wp_config_rel'  => '',
			),
			$ctx
		);
		$phases = array();
		if ( $ctx['db'] ) {
			$phases[] = 'db';
		}
		if ( $ctx['files'] ) {
			$phases[] = 'scan';
		}
		$phases[] = 'zip';
		$phases[] = 'finalize';
		if ( $ctx['package'] ) {
			$phases[] = 'package';
		}
		$work = rtrim( $ctx['storage_dir'], '/' ) . '/work-' . $ctx['job_id'];
		return array(
			'type'     => 'backup',
			'job_id'   => $ctx['job_id'],
			'status'   => 'running',
			'phase'    => $phases[0],
			'phases'   => $phases,
			'started'  => time(),
			'updated'  => time(),
			'ctx'      => $ctx,
			'work'     => $work,
			'db'       => null,
			'scan'     => null,
			'zip'      => null,
			'log'      => array(),
			'error'    => '',
			'message'  => '',
			'result'   => null,
			'steps'    => 0,
		);
	}

	/**
	 * Adds a log line.
	 *
	 * @param array  $state State.
	 * @param string $text  Text.
	 * @return void
	 */
	public static function log( array &$state, $text ) {
		$state['log'][] = gmdate( 'H:i:s' ) . ' ' . $text;
		if ( count( $state['log'] ) > 300 ) {
			$state['log'] = array_slice( $state['log'], -300 );
		}
	}

	/**
	 * Overall progress in percent.
	 *
	 * @param array $state State.
	 * @return int
	 */
	public static function progress( array $state ) {
		if ( 'done' === $state['status'] ) {
			return 100;
		}
		$weights = array(
			'db'       => 30,
			'scan'     => 5,
			'zip'      => 55,
			'finalize' => 5,
			'package'  => 5,
		);
		if ( ! in_array( 'scan', $state['phases'], true ) ) {
			$weights['zip'] = 10;
		}
		$total = 0;
		$done  = 0;
		$seen  = false;
		foreach ( $state['phases'] as $p ) {
			$w      = $weights[ $p ];
			$total += $w;
			if ( $p === $state['phase'] ) {
				$seen = true;
				$frac = 0.0;
				if ( 'db' === $p && $state['db'] ) {
					$frac = Sicherung_Dumper::progress( $state['db'] );
				} elseif ( 'scan' === $p && $state['scan'] ) {
					$frac = min( 0.95, $state['scan']['dirs'] / max( 1, $state['scan']['dirs'] + count( $state['scan']['stack'] ) ) );
				} elseif ( 'zip' === $p && $state['zip'] ) {
					$frac = Sicherung_Archiver::progress( $state['zip'] );
				}
				$done += $w * $frac;
			} elseif ( ! $seen ) {
				$done += $w;
			}
		}
		return (int) min( 99, floor( 100 * $done / max( 1, $total ) ) );
	}

	/**
	 * Moves to the next phase.
	 *
	 * @param array $state State.
	 * @return void
	 */
	private static function next_phase( array &$state ) {
		$i = array_search( $state['phase'], $state['phases'], true );
		if ( false === $i || $i + 1 >= count( $state['phases'] ) ) {
			$state['phase']  = 'done';
			$state['status'] = 'done';
			return;
		}
		$state['phase'] = $state['phases'][ $i + 1 ];
	}

	/**
	 * Manifest stored in the archive.
	 *
	 * @param array $state State.
	 * @return array
	 */
	public static function manifest( array $state ) {
		$ctx    = $state['ctx'];
		$tables = array();
		if ( $state['db'] ) {
			foreach ( $state['db']['tables'] as $t ) {
				$tables[] = $t['name'];
			}
		}
		return array(
			'format'         => 1,
			'generator'      => 'Sicherung ' . $ctx['plugin_version'],
			'id'             => $ctx['backup_id'],
			'created'        => $state['started'],
			'components'     => array(
				'db'    => (bool) $ctx['db'],
				'files' => (bool) $ctx['files'],
			),
			'root_path'      => Sicherung_Util::normalize_path( $ctx['root'] ),
			'abspath_rel'    => $ctx['abspath_rel'],
			'prefix'         => $ctx['prefix'],
			'tables'         => $tables,
			'rows'           => $state['db'] ? (int) $state['db']['rows_done'] : 0,
			'files'          => $state['scan'] ? (int) $state['scan']['files'] : 0,
			'bytes'          => $state['scan'] ? (int) $state['scan']['bytes'] : 0,
			'wp_config'      => ! empty( $ctx['wp_config_rel'] ) ? $ctx['wp_config_rel'] : ltrim( $ctx['abspath_rel'] . '/wp-config.php', '/' ),
			'site'           => $ctx['site'],
			'db_server'      => ( $state['db'] && isset( $state['db']['server'] ) ) ? $state['db']['server'] : '',
		);
	}

	/**
	 * Runs the job for one step.
	 *
	 * @param array            $state  State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return void
	 */
	public function step( array &$state, Sicherung_Budget $budget ) {
		if ( 'running' !== $state['status'] ) {
			return;
		}
		$state['steps']++;
		try {
			if ( ! is_dir( $state['work'] ) && ! @mkdir( $state['work'], 0755, true ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				throw new RuntimeException( 'Arbeitsordner kann nicht angelegt werden.' );
			}
			// At least one unit of work per step, even with a tiny budget.
			$first = true;
			while ( 'running' === $state['status'] && ( $first || ! $budget->exceeded() ) ) {
				$first = false;
				$phase = $state['phase'];
				$done  = $this->run_phase( $phase, $state, $budget );
				if ( ! $done ) {
					break;
				}
				self::next_phase( $state );
			}
		} catch ( Exception $e ) {
			$state['status'] = 'failed';
			$state['error']  = $e->getMessage();
			self::log( $state, 'Fehler: ' . $e->getMessage() );
		}
		$state['updated'] = time();
	}

	/**
	 * Runs one phase.
	 *
	 * @param string           $phase  Phase.
	 * @param array            $state  State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True if the phase is complete.
	 * @throws RuntimeException On errors.
	 */
	private function run_phase( $phase, array &$state, Sicherung_Budget $budget ) {
		$ctx  = $state['ctx'];
		$work = $state['work'];
		switch ( $phase ) {
			case 'db':
				if ( ! $this->db ) {
					throw new RuntimeException( 'Keine Datenbankverbindung.' );
				}
				if ( null === $state['db'] ) {
					$tables = Sicherung_Db_Tools::list_tables( $this->db, $ctx['prefix'] );
					if ( empty( $tables ) ) {
						throw new RuntimeException( 'Keine Tabellen mit dem Präfix ' . $ctx['prefix'] . ' gefunden.' );
					}
					$state['db']           = Sicherung_Dumper::initial_state( $tables );
					$state['db']['server'] = $this->db->server_version();
					self::log( $state, 'Datenbank: ' . count( $tables ) . ' Tabellen werden gesichert.' );
				}
				$state['message'] = 'Datenbank wird gesichert …';
				$dumper           = new Sicherung_Dumper( $this->db, $work . '/database.sql' );
				$done             = $dumper->run(
					$state['db'],
					$budget,
					array(
						'Website'        => isset( $ctx['site']['home'] ) ? $ctx['site']['home'] : '',
						'Tabellenpraefix' => $ctx['prefix'],
					)
				);
				if ( $done ) {
					self::log( $state, 'Datenbank fertig: ' . (int) $state['db']['rows_done'] . ' Zeilen, ' . Sicherung_Util::format_bytes( $state['db']['size'] ) . '.' );
				}
				return $done;

			case 'scan':
				if ( null === $state['scan'] ) {
					$state['scan'] = Sicherung_Scanner::initial_state();
					@unlink( $work . '/files.txt' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
				$state['message'] = 'Dateien werden gesucht …';
				$scanner          = new Sicherung_Scanner(
					$ctx['root'],
					new Sicherung_Exclusions( $ctx['exclusions'] ),
					$work . '/files.txt',
					array(
						'max_file_size'  => (int) $ctx['max_file_size'],
						'abspath_rel'    => $ctx['abspath_rel'],
						'skip_nested_wp' => true,
						'skip_paths'     => $ctx['skip_paths'],
					)
				);
				$done             = $scanner->run( $state['scan'], $budget );
				if ( $done ) {
					if ( ! empty( $ctx['extra_files'] ) ) {
						$lines = '';
						foreach ( $ctx['extra_files'] as $entry => $source ) {
							if ( is_file( $source ) ) {
								$lines .= $entry . "\n";
								$state['scan']['files']++;
								$state['scan']['bytes'] += (int) filesize( $source );
							}
						}
						file_put_contents( $work . '/files.txt', $lines, FILE_APPEND ); // phpcs:ignore WordPress.WP.AlternativeFunctions
						$state['scan']['size'] = (int) filesize( $work . '/files.txt' );
					}
					self::log( $state, 'Dateien gefunden: ' . (int) $state['scan']['files'] . ' (' . Sicherung_Util::format_bytes( $state['scan']['bytes'] ) . ').' );
					if ( $state['scan']['skipped_count'] > 0 ) {
						self::log( $state, 'Übersprungen: ' . (int) $state['scan']['skipped_count'] . ' – ' . implode( ', ', array_slice( $state['scan']['skipped'], 0, 10 ) ) );
					}
				}
				return $done;

			case 'zip':
				$archive  = $work . '/archive.zip';
				$archiver = new Sicherung_Archiver( $archive, $ctx['root'], $work . '/files.txt' );
				$worked   = false;
				if ( null === $state['zip'] ) {
					$worked = true;
					$archiver->reset();
					$state['zip']               = Sicherung_Archiver::initial_state(
						$state['scan'] ? $state['scan']['files'] : 0,
						$state['scan'] ? $state['scan']['bytes'] : 0
					);
					$state['zip']['data_added'] = ! $ctx['db'];
					$archiver->add_string( $state['zip'], json_encode( self::manifest( $state ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ), self::DATA_DIR . '/manifest.json' );
				}
				if ( empty( $state['zip']['data_added'] ) ) {
					if ( $worked && $budget->exceeded() ) {
						return false;
					}
					$state['message'] = 'Datenbank wird ins Archiv gepackt …';
					$worked           = true;
					if ( ! $archiver->add_file( $state['zip'], $work . '/database.sql', self::DATA_DIR . '/database.sql', $budget ) ) {
						return false;
					}
					$state['zip']['data_added'] = true;
				}
				if ( $ctx['files'] && empty( $state['zip']['done'] ) ) {
					if ( $worked && $budget->exceeded() ) {
						return false;
					}
					$state['message'] = 'Dateien werden gepackt …';
					if ( ! $archiver->run( $state['zip'], $budget, $ctx['extra_files'] ) ) {
						return false;
					}
					self::log( $state, 'Archiv fertig: ' . (int) $state['zip']['files'] . ' Dateien.' );
					if ( $state['zip']['skipped_count'] > 0 ) {
						self::log( $state, 'Nicht lesbar (übersprungen): ' . implode( ', ', array_slice( $state['zip']['skipped'], 0, 10 ) ) );
					}
				}
				$state['zip']['done'] = true;
				$archiver->finish( $state['zip'] );
				return true;

			case 'finalize':
				return $this->finalize( $state );

			case 'package':
				$storage = new Sicherung_Storage( $ctx['storage_dir'] );
				$meta    = $storage->get( $ctx['backup_id'] );
				if ( ! $meta ) {
					throw new RuntimeException( 'Sicherung für das Umzugspaket fehlt.' );
				}
				$key  = Sicherung_Package::create_installer( $storage, $meta, $ctx['template'], $ctx['lib_dir'] );
				$state['result']['key']       = $key;
				$state['result']['installer'] = $meta['id'] . '-installer.php';
				self::log( $state, 'Installer für das Umzugspaket erstellt.' );
				return true;
		}
		throw new RuntimeException( 'Unbekannter Schritt: ' . $phase );
	}

	/**
	 * Checks the archive, moves it into the storage folder and writes meta data.
	 *
	 * @param array $state State.
	 * @return bool
	 * @throws RuntimeException On errors.
	 */
	private function finalize( array &$state ) {
		$ctx     = $state['ctx'];
		$work    = $state['work'];
		$archive = $work . '/archive.zip';
		$state['message'] = 'Archiv wird geprüft …';
		$zip = Sicherung_Extractor::open( $archive );
		$num      = $zip->numFiles;
		$manifest = $zip->getFromName( self::DATA_DIR . '/manifest.json' );
		if ( false === $manifest || ! is_array( json_decode( $manifest, true ) ) ) {
			$zip->close();
			throw new RuntimeException( 'Archiv ist unvollständig (Manifest fehlt).' );
		}
		if ( $state['zip'] && isset( $state['zip']['entries'] ) && (int) $state['zip']['entries'] !== (int) $num ) {
			$zip->close();
			throw new RuntimeException( 'Archiv ist beschädigt (Anzahl der Einträge stimmt nicht).' );
		}
		if ( $ctx['db'] ) {
			$stat = $zip->statName( self::DATA_DIR . '/database.sql' );
			if ( false === $stat || (int) $stat['size'] !== (int) filesize( $work . '/database.sql' ) ) {
				$zip->close();
				throw new RuntimeException( 'Archiv ist unvollständig (Datenbank fehlt).' );
			}
		}
		$zip->close();
		$storage = new Sicherung_Storage( $ctx['storage_dir'] );
		$target  = $storage->path( $ctx['backup_id'] . '.zip' );
		if ( ! @rename( $archive, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			throw new RuntimeException( 'Archiv kann nicht in den Sicherungsordner verschoben werden.' );
		}
		$meta = array(
			'id'         => $ctx['backup_id'],
			'created'    => $state['started'],
			'finished'   => time(),
			'archive'    => $ctx['backup_id'] . '.zip',
			'components' => array(
				'db'    => (bool) $ctx['db'],
				'files' => (bool) $ctx['files'],
			),
			'origin'     => $ctx['origin'],
			'entries'    => $num,
			'tables'     => $state['db'] ? count( $state['db']['tables'] ) : 0,
			'rows'       => $state['db'] ? (int) $state['db']['rows_done'] : 0,
			'files'      => $state['zip'] ? (int) $state['zip']['files'] : 0,
			'bytes'      => $state['scan'] ? (int) $state['scan']['bytes'] : 0,
			'skipped'    => ( $state['scan'] ? (int) $state['scan']['skipped_count'] : 0 ) + ( $state['zip'] ? (int) $state['zip']['skipped_count'] : 0 ),
			'site'       => $ctx['site'],
			'prefix'     => $ctx['prefix'],
			'installer'  => '',
			'key'        => '',
			'version'    => $ctx['plugin_version'],
		);
		if ( ! $storage->save_meta( $meta ) ) {
			throw new RuntimeException( 'Metadaten können nicht gespeichert werden.' );
		}
		Sicherung_Util::remove_tree( $work );
		$state['result'] = array(
			'id'   => $ctx['backup_id'],
			'size' => (int) filesize( $target ),
		);
		self::log( $state, 'Sicherung gespeichert: ' . $ctx['backup_id'] . ' (' . Sicherung_Util::format_bytes( filesize( $target ) ) . ').' );
		return true;
	}

	/**
	 * Removes temporary files of a cancelled or failed job.
	 *
	 * @param array $state State.
	 * @return void
	 */
	public static function cleanup( array $state ) {
		if ( ! empty( $state['work'] ) && false !== strpos( basename( $state['work'] ), 'work-' ) ) {
			Sicherung_Util::remove_tree( $state['work'] );
		}
	}
}
