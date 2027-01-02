<?php
/**
 * Step-by-step import of a dump created by Sicherung_Dumper.
 *
 * Only statement types that the dumper writes are accepted (SET, DROP TABLE,
 * CREATE TABLE, INSERT) and only for tables in the allowed list. Tables can
 * be renamed on the fly (restore into temporary tables). Unknown collations
 * of newer servers are mapped to older ones when the server rejects them.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * SQL importer.
 */
class Sicherung_Importer {

	/**
	 * Database.
	 *
	 * @var Sicherung_Db_Interface
	 */
	private $db;

	/**
	 * SQL file.
	 *
	 * @var string
	 */
	private $path;

	/**
	 * Options.
	 *
	 * @var array
	 */
	private $opts;

	/**
	 * Constructor.
	 *
	 * @param Sicherung_Db_Interface $db   Database.
	 * @param string                 $path SQL file.
	 * @param array                  $opts Options:
	 *   'prefix'  => only tables starting with this prefix are allowed,
	 *   'tables'  => optional list of allowed table names,
	 *   'map'     => original table name => name to import into.
	 */
	public function __construct( Sicherung_Db_Interface $db, $path, array $opts = array() ) {
		$this->db   = $db;
		$this->path = $path;
		$this->opts = array_merge(
			array(
				'prefix' => '',
				'tables' => null,
				'map'    => array(),
			),
			$opts
		);
	}

	/**
	 * Initial state.
	 *
	 * @param string $path SQL file.
	 * @return array
	 */
	public static function initial_state( $path ) {
		return array(
			'offset'     => 0,
			'size'       => is_file( $path ) ? (int) filesize( $path ) : 0,
			'statements' => 0,
			'tables'     => array(),
			'complete'   => self::is_complete_dump( $path ),
			'recovering' => false,
			'done'       => false,
		);
	}

	/**
	 * Progress 0..1.
	 *
	 * @param array $st State.
	 * @return float
	 */
	public static function progress( array $st ) {
		if ( ! empty( $st['done'] ) ) {
			return 1.0;
		}
		return $st['size'] > 0 ? min( 0.99, $st['offset'] / $st['size'] ) : 0.0;
	}

	/**
	 * Checks whether a dump file ends with the completion marker.
	 *
	 * @param string $path SQL file.
	 * @return bool
	 */
	public static function is_complete_dump( $path ) {
		$size = is_file( $path ) ? filesize( $path ) : 0;
		if ( $size < 10 ) {
			return false;
		}
		$fh = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			return false;
		}
		fseek( $fh, max( 0, $size - 200 ) );
		$tail = (string) fread( $fh, 200 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return false !== strpos( $tail, Sicherung_Dumper::COMPLETE_MARKER );
	}

	/**
	 * Checks a statement against the allow list.
	 *
	 * @param array $info From Sicherung_Sql::classify().
	 * @return string Empty if allowed, otherwise a reason.
	 */
	private function check( array $info ) {
		switch ( $info['type'] ) {
			case 'set':
			case 'unlock':
			case 'empty':
				return '';
			case 'drop':
			case 'create':
			case 'insert':
			case 'lock':
			case 'keys':
				$t = (string) $info['table'];
				if ( '' !== $this->opts['prefix'] && 0 !== strpos( $t, $this->opts['prefix'] ) ) {
					return 'Tabelle ' . $t . ' passt nicht zum Tabellenpräfix.';
				}
				if ( is_array( $this->opts['tables'] ) && ! in_array( $t, $this->opts['tables'], true ) ) {
					return 'Tabelle ' . $t . ' ist nicht im Manifest.';
				}
				return '';
		}
		return 'Unerwartete SQL-Anweisung.';
	}

	/**
	 * Imports statements until the budget is used up.
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True when finished.
	 * @throws RuntimeException On errors.
	 */
	public function run( array &$st, Sicherung_Budget $budget ) {
		if ( ! empty( $st['done'] ) ) {
			return true;
		}
		if ( empty( $st['complete'] ) ) {
			throw new RuntimeException( 'Die SQL-Datei ist unvollständig (Endmarke fehlt).' );
		}
		$reader = new Sicherung_Sql_Reader( $this->path, (int) $st['offset'] );
		$saved  = Sicherung_Db_Tools::save_session( $this->db );
		Sicherung_Db_Tools::prepare_session( $this->db );
		$recovering = ! empty( $st['recovering'] );
		$n          = 0;
		try {
			while ( true ) {
				$stmt = $reader->next();
				if ( null === $stmt ) {
					$st['done'] = true;
					break;
				}
				$info = Sicherung_Sql::classify( $stmt );
				if ( 'empty' === $info['type'] ) {
					$st['offset'] = $reader->offset();
					continue;
				}
				$reason = $this->check( $info );
				if ( '' !== $reason ) {
					throw new RuntimeException( 'Import abgebrochen: ' . $reason );
				}
				if ( 'set' === $info['type'] || 'lock' === $info['type'] || 'unlock' === $info['type'] ) {
					// Session settings are applied by prepare_session(); locks are not needed.
					$st['offset'] = $reader->offset();
					continue;
				}
				if ( ! empty( $this->opts['map'] ) ) {
					$stmt = Sicherung_Sql::rename_tables( $stmt, $this->opts['map'] );
				}
				if ( $recovering && 'insert' === $info['type'] ) {
					// The previous step was interrupted: rows may already exist.
					$stmt = preg_replace( '/^(\s*)INSERT\s+INTO/i', '$1INSERT IGNORE INTO', Sicherung_Sql::strip_leading_comments( $stmt ), 1 );
				}
				$this->exec( $stmt, $info );
				if ( 'create' === $info['type'] ) {
					$st['tables'][] = $info['table'];
				}
				$st['statements']++;
				$st['offset'] = $reader->offset();
				$n++;
				if ( $recovering && $n >= 50 ) {
					$recovering = false;
				}
				if ( $budget->exceeded() ) {
					break;
				}
			}
		} catch ( Exception $e ) {
			Sicherung_Db_Tools::restore_session( $this->db, $saved );
			throw $e;
		}
		$st['recovering'] = $recovering;
		Sicherung_Db_Tools::restore_session( $this->db, $saved );
		return ! empty( $st['done'] );
	}

	/**
	 * Executes one statement with collation fallbacks.
	 *
	 * @param string $stmt Statement.
	 * @param array  $info Classification.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	private function exec( $stmt, array $info ) {
		if ( $this->db->execute( $stmt ) ) {
			return;
		}
		$errno = $this->db->errno();
		$error = $this->db->error();
		// 1273 unknown collation, 1115 unknown character set.
		if ( 'create' === $info['type'] && ( 1273 === $errno || 1115 === $errno || false !== stripos( $error, 'collation' ) ) ) {
			for ( $level = 1; $level <= 3; $level++ ) {
				if ( $this->db->execute( Sicherung_Sql::collation_fallback( $stmt, $level ) ) ) {
					return;
				}
			}
			$error = $this->db->error();
		}
		throw new RuntimeException( 'Datenbankfehler bei Tabelle ' . (string) $info['table'] . ': ' . $error );
	}
}
