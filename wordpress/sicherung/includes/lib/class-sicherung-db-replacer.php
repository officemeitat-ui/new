<?php
/**
 * Step-by-step search and replace over database tables.
 *
 * Tables with a primary key are read with keyset pagination and a LIKE
 * pre-filter (only rows that can contain a search string are fetched).
 * Tables without a primary key are read with LIMIT/OFFSET and rows are
 * updated by comparing all columns.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Database search and replace.
 */
class Sicherung_Db_Replacer {

	/**
	 * Database.
	 *
	 * @var Sicherung_Db_Interface
	 */
	private $db;

	/**
	 * Replacer.
	 *
	 * @var Sicherung_Search_Replace
	 */
	private $sr;

	/**
	 * Constructor.
	 *
	 * @param Sicherung_Db_Interface   $db Database.
	 * @param Sicherung_Search_Replace $sr Replacer.
	 */
	public function __construct( Sicherung_Db_Interface $db, Sicherung_Search_Replace $sr ) {
		$this->db = $db;
		$this->sr = $sr;
	}

	/**
	 * Initial state.
	 *
	 * @param string[] $tables Tables.
	 * @return array
	 */
	public static function initial_state( array $tables ) {
		return array(
			'tables'  => array_values( $tables ),
			'index'   => 0,
			'info'    => null,
			'last'    => null,
			'offset'  => 0,
			'rows'    => 0,
			'changed' => 0,
			'skipped' => 0,
			'done'    => false,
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
		return min( 0.99, $st['index'] / max( 1, count( $st['tables'] ) ) );
	}

	/**
	 * Runs until the budget is used up.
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
		if ( $this->sr->is_empty() ) {
			$st['done'] = true;
			return true;
		}
		$saved = Sicherung_Db_Tools::save_session( $this->db );
		Sicherung_Db_Tools::prepare_session( $this->db );
		try {
			while ( $st['index'] < count( $st['tables'] ) ) {
				$table = $st['tables'][ $st['index'] ];
				if ( null === $st['info'] ) {
					$st['info']   = Sicherung_Db_Tools::table_info( $this->db, $table );
					$st['last']   = null;
					$st['offset'] = 0;
				}
				$finished = empty( $st['info']['text'] ) ? true : $this->table( $table, $st, $budget );
				if ( $finished ) {
					$st['index']++;
					$st['info'] = null;
				}
				if ( $budget->exceeded() ) {
					break;
				}
			}
		} catch ( Exception $e ) {
			Sicherung_Db_Tools::restore_session( $this->db, $saved );
			throw $e;
		}
		Sicherung_Db_Tools::restore_session( $this->db, $saved );
		$st['skipped'] = $this->sr->skipped_serialized + (int) $st['skipped'];
		$this->sr->skipped_serialized = 0;
		if ( $st['index'] >= count( $st['tables'] ) ) {
			$st['done'] = true;
		}
		return ! empty( $st['done'] );
	}

	/**
	 * LIKE filter for the text columns.
	 *
	 * @param array $columns Text columns.
	 * @return string
	 */
	private function like_filter( array $columns ) {
		$parts = array();
		foreach ( $columns as $c ) {
			foreach ( $this->sr->search_strings() as $s ) {
				$parts[] = Sicherung_Sql::ident( $c ) . ' LIKE ' . Sicherung_Sql::value( '%' . Sicherung_Sql::like_escape( $s ) . '%' );
			}
		}
		return '(' . implode( ' OR ', $parts ) . ')';
	}

	/**
	 * Processes one table.
	 *
	 * @param string           $table  Table.
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True when the table is done.
	 * @throws RuntimeException On errors.
	 */
	private function table( $table, array &$st, Sicherung_Budget $budget ) {
		$info  = $st['info'];
		$keyed = ! empty( $info['key'] );
		$batch = 500;
		if ( $keyed ) {
			$cols = array_values( array_unique( array_merge( $info['key'], $info['text'] ) ) );
		} else {
			$cols = $info['columns'];
		}
		$bin = array();
		foreach ( $info['columns'] as $i => $c ) {
			$bin[ $c ] = ! empty( $info['binary'][ $i ] );
		}
		$select = 'SELECT ' . implode( ',', array_map( array( 'Sicherung_Sql', 'ident' ), $cols ) ) . ' FROM ' . Sicherung_Sql::ident( $table );
		$filter = $this->like_filter( $info['text'] );
		while ( true ) {
			if ( $keyed ) {
				$where = array( $filter );
				if ( null !== $st['last'] ) {
					$where[] = Sicherung_Sql::keyset_condition( $info['key'], $st['last'], $info['key_binary'] );
				}
				$sql = $select . ' WHERE ' . implode( ' AND ', $where ) . ' ' . Sicherung_Sql::order_by( $info['key'] ) . ' LIMIT ' . $batch;
			} else {
				$sql = $select . ' LIMIT ' . (int) $st['offset'] . ', ' . $batch;
			}
			$rows = $this->db->rows( $sql );
			if ( false === $rows ) {
				throw new RuntimeException( 'Suchen/Ersetzen in ' . $table . ' fehlgeschlagen: ' . $this->db->error() );
			}
			foreach ( $rows as $row ) {
				$set = array();
				foreach ( $info['text'] as $c ) {
					if ( null === $row[ $c ] ) {
						continue;
					}
					$new = $this->sr->replace( $row[ $c ] );
					if ( $new !== $row[ $c ] ) {
						$set[] = Sicherung_Sql::ident( $c ) . ' = ' . Sicherung_Sql::value( $new );
					}
				}
				$st['rows']++;
				if ( $set ) {
					$cond = array();
					if ( $keyed ) {
						foreach ( $info['key'] as $k ) {
							$cond[] = Sicherung_Sql::ident( $k ) . ' = ' . Sicherung_Sql::value( $row[ $k ], $bin[ $k ] );
						}
						$limit = '';
					} else {
						foreach ( $cols as $c ) {
							$cond[] = Sicherung_Sql::ident( $c ) . ' <=> ' . Sicherung_Sql::value( $row[ $c ], $bin[ $c ] );
						}
						$limit = ' LIMIT 1';
					}
					$update = 'UPDATE ' . Sicherung_Sql::ident( $table ) . ' SET ' . implode( ', ', $set ) . ' WHERE ' . implode( ' AND ', $cond ) . $limit;
					if ( ! $this->db->execute( $update ) ) {
						throw new RuntimeException( 'Aktualisierung in ' . $table . ' fehlgeschlagen: ' . $this->db->error() );
					}
					$st['changed']++;
				}
			}
			$count = count( $rows );
			if ( $keyed && $count > 0 ) {
				$last = array();
				foreach ( $info['key'] as $k ) {
					$last[] = $rows[ $count - 1 ][ $k ];
				}
				$st['last'] = $last;
			} else {
				$st['offset'] += $count;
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
