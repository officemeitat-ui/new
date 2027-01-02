<?php
/**
 * Step-by-step database dump.
 *
 * The dump consists of DROP TABLE IF EXISTS, CREATE TABLE and INSERT
 * statements, each ending with ";\n". Rows are read in batches with keyset
 * pagination over the primary key (or LIMIT/OFFSET without a key). The file
 * size is stored in the state after every step; a step that was interrupted
 * is detected and the file is cut back to the last saved size.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Database dumper.
 */
class Sicherung_Dumper {

	const COMPLETE_MARKER = '-- sicherung-dump-complete';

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
	 * Constructor.
	 *
	 * @param Sicherung_Db_Interface $db   Database.
	 * @param string                 $path Target SQL file.
	 */
	public function __construct( Sicherung_Db_Interface $db, $path ) {
		$this->db   = $db;
		$this->path = $path;
	}

	/**
	 * Initial state for a dump of the given tables.
	 *
	 * @param array $tables From Sicherung_Db_Tools::list_tables().
	 * @return array
	 */
	public static function initial_state( array $tables ) {
		$total = 0;
		foreach ( $tables as $t ) {
			$total += max( 0, (int) $t['rows'] );
		}
		return array(
			'tables'     => array_values( $tables ),
			'index'      => 0,
			'stage'      => 'header',
			'last'       => null,
			'offset'     => 0,
			'info'       => null,
			'rows_done'  => 0,
			'rows_total' => $total,
			'batch'      => 1000,
			'size'       => 0,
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
		$tables = max( 1, count( $st['tables'] ) );
		$by_tab = $st['index'] / $tables;
		if ( $st['rows_total'] > 0 ) {
			$by_rows = min( 1.0, $st['rows_done'] / $st['rows_total'] );
			return min( 0.99, max( $by_tab, $by_rows * 0.9 + $by_tab * 0.1 ) );
		}
		return min( 0.99, $by_tab );
	}

	/**
	 * Header of the dump.
	 *
	 * @param array $meta Free-form info (site, prefix).
	 * @return string
	 */
	public function header( array $meta ) {
		$lines   = array();
		$lines[] = '-- Sicherung SQL-Dump';
		$lines[] = '-- Erstellt: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC';
		$lines[] = '-- Server: ' . str_replace( array( "\r", "\n" ), ' ', $this->db->server_version() );
		foreach ( $meta as $k => $v ) {
			$lines[] = '-- ' . preg_replace( '/[^a-z0-9_]/i', '', (string) $k ) . ': ' . str_replace( array( "\r", "\n" ), ' ', (string) $v );
		}
		$lines[] = '';
		$lines[] = 'SET NAMES utf8mb4;';
		$lines[] = 'SET foreign_key_checks = 0;';
		$lines[] = "SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';";
		$lines[] = "SET time_zone = '+00:00';";
		$lines[] = '';
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Runs the dump until the budget is used up.
	 *
	 * @param array            $st     State (modified).
	 * @param Sicherung_Budget $budget Budget.
	 * @param array            $meta   Header info.
	 * @return bool True when finished.
	 * @throws RuntimeException On database or file errors.
	 */
	public function run( array &$st, Sicherung_Budget $budget, array $meta = array() ) {
		if ( ! empty( $st['done'] ) ) {
			return true;
		}
		clearstatcache( true, $this->path );
		if ( is_file( $this->path ) && filesize( $this->path ) !== (int) $st['size'] ) {
			// The last step was interrupted after writing: cut back.
			$fh = fopen( $this->path, 'r+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $fh || ! ftruncate( $fh, (int) $st['size'] ) ) {
				throw new RuntimeException( 'SQL-Datei kann nicht korrigiert werden.' );
			}
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$fh = fopen( $this->path, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			throw new RuntimeException( 'SQL-Datei kann nicht geschrieben werden.' );
		}
		$saved = Sicherung_Db_Tools::save_session( $this->db );
		Sicherung_Db_Tools::prepare_session( $this->db );
		try {
			$this->work( $fh, $st, $budget, $meta );
		} catch ( Exception $e ) {
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			Sicherung_Db_Tools::restore_session( $this->db, $saved );
			throw $e;
		}
		fflush( $fh );
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		Sicherung_Db_Tools::restore_session( $this->db, $saved );
		clearstatcache( true, $this->path );
		$st['size'] = (int) filesize( $this->path );
		return ! empty( $st['done'] );
	}

	/**
	 * Writes to the file.
	 *
	 * @param resource $fh   Handle.
	 * @param string   $data Data.
	 * @return void
	 * @throws RuntimeException If the disk is full.
	 */
	private function write( $fh, $data ) {
		$len = strlen( $data );
		if ( 0 === $len ) {
			return;
		}
		$written = fwrite( $fh, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( $written !== $len ) {
			throw new RuntimeException( 'Schreiben der SQL-Datei fehlgeschlagen (Speicherplatz voll?).' );
		}
	}

	/**
	 * Main loop.
	 *
	 * @param resource         $fh     Handle.
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @param array            $meta   Header info.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	private function work( $fh, array &$st, Sicherung_Budget $budget, array $meta ) {
		if ( 'header' === $st['stage'] ) {
			$this->write( $fh, $this->header( $meta ) );
			$st['stage'] = 'create';
		}
		while ( $st['index'] < count( $st['tables'] ) ) {
			$table = $st['tables'][ $st['index'] ]['name'];
			if ( 'create' === $st['stage'] ) {
				$rows = $this->db->rows( 'SHOW CREATE TABLE ' . Sicherung_Sql::ident( $table ) );
				if ( false === $rows || empty( $rows[0] ) ) {
					throw new RuntimeException( 'Tabelle ' . $table . ' kann nicht gelesen werden: ' . $this->db->error() );
				}
				$create = isset( $rows[0]['Create Table'] ) ? $rows[0]['Create Table'] : array_values( $rows[0] )[1];
				$this->write(
					$fh,
					"\n-- Tabelle " . str_replace( array( "\r", "\n" ), ' ', $table ) . "\n"
					. 'DROP TABLE IF EXISTS ' . Sicherung_Sql::ident( $table ) . ";\n"
					. $create . ";\n"
				);
				$st['info']   = Sicherung_Db_Tools::table_info( $this->db, $table );
				$st['last']   = null;
				$st['offset'] = 0;
				$st['stage']  = 'rows';
			}
			if ( 'rows' === $st['stage'] ) {
				$finished = $this->dump_rows( $fh, $table, $st, $budget );
				if ( ! $finished ) {
					return;
				}
				$st['index']++;
				$st['stage'] = 'create';
				$st['info']  = null;
			}
			if ( $budget->exceeded() ) {
				return;
			}
		}
		$this->write( $fh, "\nSET foreign_key_checks = 1;\n" . self::COMPLETE_MARKER . "\n" );
		$st['done']  = true;
		$st['stage'] = 'done';
	}

	/**
	 * Dumps rows of one table until finished or out of time.
	 *
	 * @param resource         $fh     Handle.
	 * @param string           $table  Table.
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True if the table is complete.
	 * @throws RuntimeException On errors.
	 */
	private function dump_rows( $fh, $table, array &$st, Sicherung_Budget $budget ) {
		$info = $st['info'];
		if ( empty( $info['columns'] ) ) {
			return true;
		}
		$select = 'SELECT ' . implode( ',', array_map( array( 'Sicherung_Sql', 'ident' ), $info['columns'] ) ) . ' FROM ' . Sicherung_Sql::ident( $table );
		$keyed  = ! empty( $info['key'] );
		$key_ix = array();
		if ( $keyed ) {
			foreach ( $info['key'] as $k ) {
				$key_ix[] = array_search( $k, $info['columns'], true );
			}
		}
		while ( true ) {
			$batch = max( 10, (int) $st['batch'] );
			if ( $keyed ) {
				$sql = $select;
				if ( null !== $st['last'] ) {
					$sql .= ' WHERE ' . Sicherung_Sql::keyset_condition( $info['key'], $st['last'], $info['key_binary'] );
				}
				$sql .= ' ' . Sicherung_Sql::order_by( $info['key'] ) . ' LIMIT ' . $batch;
			} else {
				$sql = $select . ' LIMIT ' . (int) $st['offset'] . ', ' . $batch;
			}
			$rows = $this->db->rows( $sql );
			if ( false === $rows ) {
				throw new RuntimeException( 'Daten von ' . $table . ' können nicht gelesen werden: ' . $this->db->error() );
			}
			$count = count( $rows );
			if ( $count > 0 ) {
				$bytes = 0;
				foreach ( Sicherung_Sql::insert_batches( $table, $info['columns'], $rows, $info['binary'] ) as $stmt ) {
					$bytes += strlen( $stmt );
					$this->write( $fh, $stmt );
				}
				if ( $keyed ) {
					$last_row = array_values( $rows[ $count - 1 ] );
					$last     = array();
					foreach ( $key_ix as $ix ) {
						$last[] = $last_row[ $ix ];
					}
					$st['last'] = $last;
				} else {
					$st['offset'] += $count;
				}
				$st['rows_done'] += $count;
				// Adapt the batch size to the row size.
				if ( $bytes > 8388608 && $batch > 10 ) {
					$st['batch'] = max( 10, (int) ( $batch / 2 ) );
				} elseif ( $bytes < 1048576 && $batch < 5000 ) {
					$st['batch'] = min( 5000, $batch * 2 );
				}
				unset( $rows );
			}
			if ( $count < $batch ) {
				return true;
			}
			if ( $budget->exceeded() ) {
				return false;
			}
		}
	}
}
