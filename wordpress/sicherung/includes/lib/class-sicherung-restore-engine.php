<?php
/**
 * Restore of a stored backup on the same site.
 *
 * The database is imported into temporary tables ("sict_<table>") while the
 * site keeps running on its current tables. After the files are restored all
 * tables are swapped with one atomic RENAME TABLE statement and the old
 * tables are dropped. This keeps the WordPress requests that drive the steps
 * working during the import.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Restore engine.
 */
class Sicherung_Restore_Engine {

	const TMP_PREFIX = 'sict_';
	const OLD_PREFIX = 'sico_';

	/**
	 * Database.
	 *
	 * @var Sicherung_Db_Interface|null
	 */
	private $db;

	/**
	 * Called right after the tables were swapped (same request).
	 *
	 * @var callable|null
	 */
	private $after_swap;

	/**
	 * Constructor.
	 *
	 * @param Sicherung_Db_Interface|null $db         Database.
	 * @param callable|null               $after_swap Callback( array $state ).
	 */
	public function __construct( $db = null, $after_swap = null ) {
		$this->db         = $db;
		$this->after_swap = $after_swap;
	}

	/**
	 * Name of a temporary table.
	 *
	 * @param string $prefix Temp prefix.
	 * @param string $table  Original name.
	 * @return string
	 */
	public static function temp_name( $prefix, $table ) {
		$name = $prefix . $table;
		if ( strlen( $name ) > 64 ) {
			$name = $prefix . substr( md5( $table ), 0, 20 );
		}
		return $name;
	}

	/**
	 * Creates the state of a restore job.
	 *
	 * @param array $ctx Context: job_id, archive, storage_dir, root, prefix, home,
	 *                   db (bool), files (bool), skip (list of relative paths or
	 *                   prefixes ending with "/"), keep_wp_config (bool), backup_id.
	 * @return array
	 */
	public static function create( array $ctx ) {
		$ctx    = array_merge(
			array(
				'db'             => true,
				'files'          => true,
				'skip'           => array(),
				'keep_wp_config' => true,
				'wp_config'      => 'wp-config.php',
				'check_home'     => true,
			),
			$ctx
		);
		$phases = array( 'check' );
		if ( $ctx['db'] ) {
			$phases[] = 'sql';
			$phases[] = 'import';
		}
		if ( $ctx['files'] ) {
			$phases[] = 'files';
		}
		if ( $ctx['db'] ) {
			$phases[] = 'swap';
		}
		$phases[] = 'finalize';
		return array(
			'type'     => 'restore',
			'job_id'   => $ctx['job_id'],
			'status'   => 'running',
			'phase'    => 'check',
			'phases'   => $phases,
			'started'  => time(),
			'updated'  => time(),
			'ctx'      => $ctx,
			'work'     => rtrim( $ctx['storage_dir'], '/' ) . '/work-' . $ctx['job_id'],
			'manifest' => null,
			'map'      => array(),
			'sql'      => null,
			'import'   => null,
			'files'    => null,
			'swapped'  => false,
			'log'      => array(),
			'error'    => '',
			'message'  => '',
			'result'   => null,
			'steps'    => 0,
		);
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
			'check'    => 2,
			'sql'      => 8,
			'import'   => 45,
			'files'    => 40,
			'swap'     => 3,
			'finalize' => 2,
		);
		$total   = 0;
		$done    = 0;
		$seen    = false;
		foreach ( $state['phases'] as $p ) {
			$total += $weights[ $p ];
			if ( $p === $state['phase'] ) {
				$seen = true;
				$frac = 0.0;
				if ( 'import' === $p && $state['import'] ) {
					$frac = Sicherung_Importer::progress( $state['import'] );
				} elseif ( 'files' === $p && $state['files'] ) {
					$frac = Sicherung_Extractor::progress( $state['files'] );
				} elseif ( 'sql' === $p && $state['sql'] && $state['sql']['size'] > 0 ) {
					$frac = min( 0.99, $state['sql']['done'] / $state['sql']['size'] );
				}
				$done += $weights[ $p ] * $frac;
			} elseif ( ! $seen ) {
				$done += $weights[ $p ];
			}
		}
		return (int) min( 99, floor( 100 * $done / max( 1, $total ) ) );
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
			// After the swap the finalisation runs in the same request, because the
			// restored database may not know the current login session.
			$first = true;
			while ( 'running' === $state['status'] && ( $first || ! $budget->exceeded() || 'finalize' === $state['phase'] ) ) {
				$first = false;
				if ( ! $this->run_phase( $state['phase'], $state, $budget ) ) {
					break;
				}
				$i = array_search( $state['phase'], $state['phases'], true );
				if ( $i + 1 >= count( $state['phases'] ) ) {
					$state['phase']  = 'done';
					$state['status'] = 'done';
				} else {
					$state['phase'] = $state['phases'][ $i + 1 ];
				}
			}
		} catch ( Exception $e ) {
			$state['status'] = 'failed';
			$state['error']  = $e->getMessage();
			Sicherung_Backup_Engine::log( $state, 'Fehler: ' . $e->getMessage() );
			if ( ! $state['swapped'] ) {
				$this->drop_temp_tables( $state );
			}
		}
		$state['updated'] = time();
	}

	/**
	 * Whether an archive entry is skipped during the file restore.
	 *
	 * @param array  $ctx  Context.
	 * @param string $name Entry name.
	 * @return bool
	 */
	public static function skip_entry( array $ctx, $name ) {
		if ( 0 === strpos( $name, Sicherung_Backup_Engine::DATA_DIR . '/' ) ) {
			return true;
		}
		if ( ! empty( $ctx['keep_wp_config'] ) && $name === $ctx['wp_config'] ) {
			return true;
		}
		foreach ( (array) $ctx['skip'] as $skip ) {
			$skip = (string) $skip;
			if ( '' === $skip ) {
				continue;
			}
			if ( $name === $skip || ( '/' === substr( $skip, -1 ) && 0 === strpos( $name, $skip ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Runs one phase.
	 *
	 * @param string           $phase  Phase.
	 * @param array            $state  State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool
	 * @throws RuntimeException On errors.
	 */
	private function run_phase( $phase, array &$state, Sicherung_Budget $budget ) {
		$ctx  = $state['ctx'];
		$work = $state['work'];
		switch ( $phase ) {
			case 'check':
				$state['message'] = 'Sicherung wird geprüft …';
				$raw      = Sicherung_Extractor::read_entry( $ctx['archive'], Sicherung_Backup_Engine::DATA_DIR . '/manifest.json' );
				$manifest = is_string( $raw ) ? json_decode( $raw, true ) : null;
				if ( ! is_array( $manifest ) || empty( $manifest['id'] ) ) {
					throw new RuntimeException( 'Das Archiv enthält kein gültiges Manifest.' );
				}
				if ( (string) $manifest['prefix'] !== (string) $ctx['prefix'] ) {
					throw new RuntimeException( 'Das Tabellenpräfix der Sicherung passt nicht zu dieser Website.' );
				}
				if ( $ctx['check_home'] && isset( $manifest['site']['home'] ) && rtrim( (string) $manifest['site']['home'], '/' ) !== rtrim( (string) $ctx['home'], '/' ) ) {
					throw new RuntimeException( 'Die Sicherung stammt von einer anderen Adresse (' . $manifest['site']['home'] . '). Für einen Umzug bitte das Umzugspaket mit installer.php verwenden.' );
				}
				if ( $ctx['db'] && empty( $manifest['components']['db'] ) ) {
					throw new RuntimeException( 'Die Sicherung enthält keine Datenbank.' );
				}
				if ( $ctx['files'] && empty( $manifest['components']['files'] ) ) {
					throw new RuntimeException( 'Die Sicherung enthält keine Dateien.' );
				}
				$state['manifest'] = array(
					'id'        => $manifest['id'],
					'tables'    => array_values( (array) $manifest['tables'] ),
					'wp_config' => isset( $manifest['wp_config'] ) ? $manifest['wp_config'] : 'wp-config.php',
				);
				$state['ctx']['wp_config'] = $state['manifest']['wp_config'] ? $state['manifest']['wp_config'] : 'wp-config.php';
				if ( $ctx['db'] ) {
					if ( ! $this->db ) {
						throw new RuntimeException( 'Keine Datenbankverbindung.' );
					}
					$map = array();
					foreach ( $state['manifest']['tables'] as $t ) {
						if ( 0 !== strpos( $t, (string) $ctx['prefix'] ) ) {
							throw new RuntimeException( 'Unerwartete Tabelle im Manifest: ' . $t );
						}
						$map[ $t ] = self::temp_name( self::TMP_PREFIX, $t );
					}
					$state['map'] = $map;
					$this->drop_temp_tables( $state );
				}
				Sicherung_Backup_Engine::log( $state, 'Sicherung ' . $manifest['id'] . ' geprüft.' );
				return true;

			case 'sql':
				$state['message'] = 'Datenbank wird entpackt …';
				$zip = Sicherung_Extractor::open( $ctx['archive'] );
				$entry = Sicherung_Backup_Engine::DATA_DIR . '/database.sql';
				$stat  = $zip->statName( $entry );
				if ( false === $stat ) {
					$zip->close();
					throw new RuntimeException( 'Datenbank fehlt im Archiv.' );
				}
				if ( null === $state['sql'] ) {
					$state['sql'] = array(
						'done' => 0,
						'size' => (int) $stat['size'],
					);
				}
				$done     = (int) $state['sql']['done'];
				$complete = Sicherung_Extractor::copy_entry( $zip, $entry, $work . '/database.sql', $done, $budget, '', (int) $stat['size'] );
				$zip->close();
				$state['sql']['done'] = $done;
				return $complete;

			case 'import':
				$state['message'] = 'Datenbank wird eingespielt …';
				$path             = $work . '/database.sql';
				if ( null === $state['import'] ) {
					$state['import'] = Sicherung_Importer::initial_state( $path );
				}
				if ( ! empty( $state['recovering'] ) ) {
					$state['import']['recovering'] = true;
				}
				$importer = new Sicherung_Importer(
					$this->db,
					$path,
					array(
						'prefix' => (string) $ctx['prefix'],
						'tables' => $state['manifest']['tables'],
						'map'    => $state['map'],
					)
				);
				$done = $importer->run( $state['import'], $budget );
				if ( $done ) {
					Sicherung_Backup_Engine::log( $state, 'Datenbank eingespielt (' . (int) $state['import']['statements'] . ' Anweisungen, noch nicht aktiv).' );
				}
				return $done;

			case 'files':
				$state['message'] = 'Dateien werden wiederhergestellt …';
				if ( null === $state['files'] ) {
					$state['files'] = Sicherung_Extractor::initial_state();
				}
				$c2        = $state['ctx'];
				$extractor = new Sicherung_Extractor(
					$ctx['archive'],
					$ctx['root'],
					function ( $name ) use ( $c2 ) {
						return Sicherung_Restore_Engine::skip_entry( $c2, $name );
					}
				);
				$done = $extractor->run( $state['files'], $budget );
				if ( $done ) {
					Sicherung_Backup_Engine::log( $state, 'Dateien wiederhergestellt: ' . (int) $state['files']['files'] . '.' );
				}
				return $done;

			case 'swap':
				$state['message'] = 'Tabellen werden ausgetauscht …';
				$this->swap( $state );
				$state['swapped'] = true;
				Sicherung_Backup_Engine::log( $state, 'Datenbank ist jetzt aktiv.' );
				if ( $this->after_swap ) {
					call_user_func( $this->after_swap, $state );
				}
				return true;

			case 'finalize':
				Sicherung_Util::remove_tree( $work );
				$state['result'] = array( 'id' => $state['manifest']['id'] );
				Sicherung_Backup_Engine::log( $state, 'Wiederherstellung abgeschlossen.' );
				return true;
		}
		throw new RuntimeException( 'Unbekannter Schritt: ' . $phase );
	}

	/**
	 * Existing table names.
	 *
	 * @return array Name => true.
	 * @throws RuntimeException On errors.
	 */
	private function existing_tables() {
		$rows = $this->db->rows( 'SHOW TABLES' );
		if ( false === $rows ) {
			throw new RuntimeException( 'Tabellen können nicht gelesen werden: ' . $this->db->error() );
		}
		$out = array();
		foreach ( $rows as $r ) {
			$out[ (string) reset( $r ) ] = true;
		}
		return $out;
	}

	/**
	 * Swaps the temporary tables in with one RENAME TABLE statement.
	 *
	 * @param array $state State.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	private function swap( array &$state ) {
		$existing = $this->existing_tables();
		$parts    = array();
		$old      = array();
		foreach ( $state['map'] as $orig => $tmp ) {
			if ( ! isset( $existing[ $tmp ] ) ) {
				throw new RuntimeException( 'Temporäre Tabelle fehlt: ' . $tmp );
			}
			if ( isset( $existing[ $orig ] ) ) {
				$o       = self::temp_name( self::OLD_PREFIX, $orig );
				$old[]   = $o;
				$parts[] = Sicherung_Sql::ident( $orig ) . ' TO ' . Sicherung_Sql::ident( $o );
				if ( isset( $existing[ $o ] ) ) {
					$this->db->execute( 'DROP TABLE IF EXISTS ' . Sicherung_Sql::ident( $o ) );
				}
			}
			$parts[] = Sicherung_Sql::ident( $tmp ) . ' TO ' . Sicherung_Sql::ident( $orig );
		}
		if ( empty( $parts ) ) {
			return;
		}
		$this->db->execute( 'SET SESSION foreign_key_checks = 0' );
		if ( ! $this->db->execute( 'RENAME TABLE ' . implode( ', ', $parts ) ) ) {
			throw new RuntimeException( 'Tabellen können nicht ausgetauscht werden: ' . $this->db->error() );
		}
		foreach ( $old as $o ) {
			$this->db->execute( 'DROP TABLE IF EXISTS ' . Sicherung_Sql::ident( $o ) );
		}
		$this->db->execute( 'SET SESSION foreign_key_checks = 1' );
	}

	/**
	 * Drops the temporary tables of this job.
	 *
	 * @param array $state State.
	 * @return void
	 */
	public function drop_temp_tables( array $state ) {
		if ( ! $this->db || empty( $state['map'] ) ) {
			return;
		}
		$this->db->execute( 'SET SESSION foreign_key_checks = 0' );
		foreach ( $state['map'] as $tmp ) {
			if ( 0 === strpos( $tmp, self::TMP_PREFIX ) ) {
				$this->db->execute( 'DROP TABLE IF EXISTS ' . Sicherung_Sql::ident( $tmp ) );
			}
		}
		$this->db->execute( 'SET SESSION foreign_key_checks = 1' );
	}
}
