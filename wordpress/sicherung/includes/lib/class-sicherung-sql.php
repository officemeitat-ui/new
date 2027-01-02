<?php
/**
 * SQL helpers: quoting, escaping and INSERT batching.
 *
 * Escaping is done in PHP so the dump does not depend on a connection and
 * does not go through wpdb's placeholder escaping. The dump is always written
 * and read with "SET NAMES utf8mb4" and without NO_BACKSLASH_ESCAPES, for
 * which this escaping is exact (utf8mb4 has no multibyte sequences that
 * contain a backslash or quote byte). Binary columns are written as hex.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Static SQL helpers.
 */
class Sicherung_Sql {

	/**
	 * Quotes an identifier (table or column name) with backticks.
	 *
	 * @param string $name Identifier.
	 * @return string
	 */
	public static function ident( $name ) {
		return '`' . str_replace( '`', '``', (string) $name ) . '`';
	}

	/**
	 * Escapes a string for use inside single quotes.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function escape( $value ) {
		return strtr(
			(string) $value,
			array(
				'\\'   => '\\\\',
				"\0"   => '\\0',
				"\n"   => '\\n',
				"\r"   => '\\r',
				"'"    => "\\'",
				'"'    => '\\"',
				"\x1a" => '\\Z',
			)
		);
	}

	/**
	 * Quotes a value for SQL.
	 *
	 * @param mixed $value  Value (null, string, int, float, bool).
	 * @param bool  $binary Write as hex literal (binary/blob columns).
	 * @return string
	 */
	public static function value( $value, $binary = false ) {
		if ( null === $value ) {
			return 'NULL';
		}
		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}
		if ( is_int( $value ) ) {
			return (string) $value;
		}
		$value = (string) $value;
		if ( $binary ) {
			return '' === $value ? "''" : '0x' . bin2hex( $value );
		}
		return "'" . self::escape( $value ) . "'";
	}

	/**
	 * Escapes a string for a LIKE pattern (wildcards and the escape char).
	 * The result still has to be passed through value().
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function like_escape( $value ) {
		return addcslashes( (string) $value, '\\%_' );
	}

	/**
	 * Whether a column type (from SHOW COLUMNS) holds binary data.
	 *
	 * @param string $type Column type, e.g. "longblob" or "varbinary(255)".
	 * @return bool
	 */
	public static function is_binary_type( $type ) {
		return (bool) preg_match( '/^(tiny|medium|long)?blob|^(var)?binary|^bit|^geometry|^point|^linestring|^polygon|^multi|^geometrycollection/i', trim( (string) $type ) );
	}

	/**
	 * Whether a column type holds text that may contain URLs.
	 *
	 * @param string $type Column type.
	 * @return bool
	 */
	public static function is_text_type( $type ) {
		return (bool) preg_match( '/^(var)?char|^(tiny|medium|long)?text|^json/i', trim( (string) $type ) );
	}

	/**
	 * One row as "(v1,v2,...)".
	 *
	 * @param array $row    Row values in column order (numeric or associative).
	 * @param array $binary Binary flags in the same order.
	 * @return string
	 */
	public static function row_tuple( array $row, array $binary ) {
		$parts = array();
		$i     = 0;
		foreach ( $row as $v ) {
			$parts[] = self::value( $v, ! empty( $binary[ $i ] ) );
			$i++;
		}
		return '(' . implode( ',', $parts ) . ')';
	}

	/**
	 * Builds INSERT statements for rows, split so that no statement is much
	 * larger than $max_bytes (a single huge row becomes its own statement).
	 *
	 * @param string $table     Table name.
	 * @param array  $columns   Column names.
	 * @param array  $rows      Rows (each in column order).
	 * @param array  $binary    Binary flags per column.
	 * @param int    $max_bytes Target maximum size of one statement.
	 * @param int    $max_rows  Maximum rows per statement.
	 * @return string[] Statements, each ending with ";\n".
	 */
	public static function insert_batches( $table, array $columns, array $rows, array $binary, $max_bytes = 524288, $max_rows = 200 ) {
		$head       = 'INSERT INTO ' . self::ident( $table ) . ' (' . implode( ',', array_map( array( __CLASS__, 'ident' ), $columns ) ) . ') VALUES ';
		$statements = array();
		$current    = array();
		$size       = strlen( $head );
		foreach ( $rows as $row ) {
			$tuple = self::row_tuple( array_values( $row ), $binary );
			$tlen  = strlen( $tuple ) + 1;
			if ( $current && ( $size + $tlen > $max_bytes || count( $current ) >= $max_rows ) ) {
				$statements[] = $head . implode( ',', $current ) . ";\n";
				$current      = array();
				$size         = strlen( $head );
			}
			$current[] = $tuple;
			$size     += $tlen;
		}
		if ( $current ) {
			$statements[] = $head . implode( ',', $current ) . ";\n";
		}
		return $statements;
	}

	/**
	 * WHERE condition for keyset pagination: rows after $last in key order.
	 *
	 * @param array $key_columns Key column names.
	 * @param array $last        Last key values (same order).
	 * @param array $binary      Binary flags for the key columns.
	 * @return string
	 */
	public static function keyset_condition( array $key_columns, array $last, array $binary = array() ) {
		$vals = array();
		foreach ( array_values( $last ) as $i => $v ) {
			$vals[] = self::value( $v, ! empty( $binary[ $i ] ) );
		}
		if ( 1 === count( $key_columns ) ) {
			return self::ident( $key_columns[0] ) . ' > ' . $vals[0];
		}
		return '(' . implode( ',', array_map( array( __CLASS__, 'ident' ), $key_columns ) ) . ') > (' . implode( ',', $vals ) . ')';
	}

	/**
	 * ORDER BY clause for key columns.
	 *
	 * @param array $key_columns Key columns.
	 * @return string
	 */
	public static function order_by( array $key_columns ) {
		return 'ORDER BY ' . implode( ',', array_map( array( __CLASS__, 'ident' ), $key_columns ) );
	}

	/**
	 * Makes a CREATE TABLE statement importable on servers with other
	 * collations (MySQL 8 "utf8mb4_0900_*", MariaDB 11 "uca1400").
	 *
	 * @param string $sql   Statement.
	 * @param int    $level 1 = map new collations to utf8mb4_unicode_520_ci,
	 *                      2 = to utf8mb4_unicode_ci, 3 = utf8mb4 to utf8.
	 * @return string
	 */
	public static function collation_fallback( $sql, $level ) {
		if ( $level >= 1 ) {
			$sql = preg_replace( '/utf8mb4_(0900|uca1400)_[a-z0-9_]+/i', 'utf8mb4_unicode_520_ci', $sql );
		}
		if ( $level >= 2 ) {
			$sql = str_replace( 'utf8mb4_unicode_520_ci', 'utf8mb4_unicode_ci', $sql );
		}
		if ( $level >= 3 ) {
			$sql = str_replace( 'utf8mb4', 'utf8', $sql );
		}
		return $sql;
	}

	/**
	 * Removes comments and whitespace at the start of a statement.
	 *
	 * @param string $sql Statement.
	 * @return string
	 */
	public static function strip_leading_comments( $sql ) {
		$sql = ltrim( $sql );
		while ( '' !== $sql ) {
			if ( 0 === strpos( $sql, '--' ) || 0 === strpos( $sql, '#' ) ) {
				$nl  = strpos( $sql, "\n" );
				$sql = ( false === $nl ) ? '' : ltrim( substr( $sql, $nl + 1 ) );
				continue;
			}
			if ( 0 === strpos( $sql, '/*' ) && 0 !== strpos( $sql, '/*!' ) ) {
				$end = strpos( $sql, '*/', 2 );
				$sql = ( false === $end ) ? '' : ltrim( substr( $sql, $end + 2 ) );
				continue;
			}
			break;
		}
		return $sql;
	}

	/**
	 * Classifies a statement from a dump and returns its table name.
	 *
	 * @param string $sql Statement without leading comments.
	 * @return array array( 'type' => set|drop|create|insert|lock|unlock|empty|other, 'table' => string|null )
	 */
	public static function classify( $sql ) {
		$sql = self::strip_leading_comments( $sql );
		if ( '' === trim( $sql ) ) {
			return array(
				'type'  => 'empty',
				'table' => null,
			);
		}
		$patterns = array(
			'drop'   => '/^DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?`((?:[^`]|``)+)`\s*$/i',
			'create' => '/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`((?:[^`]|``)+)`/i',
			'insert' => '/^INSERT\s+(?:IGNORE\s+)?INTO\s+`((?:[^`]|``)+)`/i',
			'lock'   => '/^LOCK\s+TABLES\s+`((?:[^`]|``)+)`/i',
			'keys'   => '/^ALTER\s+TABLE\s+`((?:[^`]|``)+)`\s+(?:DISABLE|ENABLE)\s+KEYS\s*$/i',
		);
		foreach ( $patterns as $type => $re ) {
			if ( preg_match( $re, $sql, $m ) ) {
				return array(
					'type'  => $type,
					'table' => str_replace( '``', '`', $m[1] ),
				);
			}
		}
		if ( preg_match( '/^SET\s+(?:NAMES\s+[a-z0-9_]+(?:\s+COLLATE\s+[a-z0-9_]+)?|(?:SESSION\s+|@@SESSION\.)?(?:foreign_key_checks|unique_checks|sql_mode|time_zone|autocommit|sql_notes|character_set_client|character_set_results|collation_connection)\s*=\s*[^;]*)$/is', trim( $sql ) ) ) {
			return array(
				'type'  => 'set',
				'table' => null,
			);
		}
		if ( preg_match( '/^UNLOCK\s+TABLES\s*$/i', trim( $sql ) ) ) {
			return array(
				'type'  => 'unlock',
				'table' => null,
			);
		}
		return array(
			'type'  => 'other',
			'table' => null,
		);
	}

	/**
	 * Replaces table names in a dump statement according to $map
	 * (original name => new name). In CREATE TABLE, REFERENCES to mapped
	 * tables are renamed too and constraint names are dropped, so a copy of a
	 * table can be created next to the original without name clashes.
	 *
	 * @param string $sql Statement.
	 * @param array  $map Table map.
	 * @return string
	 */
	public static function rename_tables( $sql, array $map ) {
		$info = self::classify( $sql );
		if ( null === $info['table'] || ! isset( $map[ $info['table'] ] ) ) {
			return $sql;
		}
		$body   = self::strip_leading_comments( $sql );
		$prefix = substr( $sql, 0, strlen( $sql ) - strlen( $body ) );
		$old    = self::ident( $info['table'] );
		$new    = self::ident( $map[ $info['table'] ] );
		$pos    = strpos( $body, $old );
		if ( false === $pos ) {
			return $sql;
		}
		$body = substr( $body, 0, $pos ) . $new . substr( $body, $pos + strlen( $old ) );
		if ( 'create' === $info['type'] ) {
			$body = preg_replace( '/\bCONSTRAINT\s+`(?:[^`]|``)+`\s+(?=FOREIGN\s+KEY)/i', '', $body );
			$body = preg_replace_callback(
				'/\bREFERENCES\s+`((?:[^`]|``)+)`/i',
				function ( $m ) use ( $map ) {
					$t = str_replace( '``', '`', $m[1] );
					return isset( $map[ $t ] ) ? 'REFERENCES ' . Sicherung_Sql::ident( $map[ $t ] ) : $m[0];
				},
				$body
			);
		}
		return $prefix . $body;
	}
}
