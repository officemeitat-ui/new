<?php
/**
 * Test bootstrap: loads the library classes without WordPress.
 *
 * @package Sicherung
 */

define( 'SICHERUNG_STANDALONE', true );
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$sicherung_lib = dirname( __DIR__ ) . '/includes/lib/';
foreach ( array(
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
	'class-sicherung-exclusions.php',
	'class-sicherung-scanner.php',
	'class-sicherung-archiver.php',
	'class-sicherung-extractor.php',
	'class-sicherung-storage.php',
	'class-sicherung-wpconfig.php',
	'class-sicherung-package.php',
	'class-sicherung-backup-engine.php',
	'class-sicherung-restore-engine.php',
) as $sicherung_file ) {
	require_once $sicherung_lib . $sicherung_file;
}

/**
 * Minimal assertion helper.
 */
class T {

	/**
	 * Number of assertions.
	 *
	 * @var int
	 */
	public static $count = 0;

	/**
	 * Fails a test.
	 *
	 * @param string $msg Message.
	 * @throws Exception Always.
	 */
	public static function fail( $msg ) {
		throw new Exception( $msg );
	}

	/**
	 * Strict equality.
	 *
	 * @param mixed  $expected Expected.
	 * @param mixed  $actual   Actual.
	 * @param string $msg      Message.
	 */
	public static function eq( $expected, $actual, $msg = '' ) {
		self::$count++;
		if ( $expected !== $actual ) {
			self::fail( ( $msg ? $msg . ': ' : '' ) . 'erwartet ' . var_export( $expected, true ) . ', bekommen ' . var_export( $actual, true ) );
		}
	}

	/**
	 * Truthy.
	 *
	 * @param mixed  $value Value.
	 * @param string $msg   Message.
	 */
	public static function ok( $value, $msg = '' ) {
		self::$count++;
		if ( ! $value ) {
			self::fail( $msg ? $msg : 'Bedingung nicht erfüllt' );
		}
	}

	/**
	 * Substring.
	 *
	 * @param string $needle   Needle.
	 * @param string $haystack Haystack.
	 * @param string $msg      Message.
	 */
	public static function contains( $needle, $haystack, $msg = '' ) {
		self::$count++;
		if ( false === strpos( (string) $haystack, (string) $needle ) ) {
			self::fail( ( $msg ? $msg . ': ' : '' ) . var_export( $needle, true ) . ' fehlt in ' . var_export( substr( (string) $haystack, 0, 400 ), true ) );
		}
	}

	/**
	 * No substring.
	 *
	 * @param string $needle   Needle.
	 * @param string $haystack Haystack.
	 * @param string $msg      Message.
	 */
	public static function not_contains( $needle, $haystack, $msg = '' ) {
		self::$count++;
		if ( false !== strpos( (string) $haystack, (string) $needle ) ) {
			self::fail( ( $msg ? $msg . ': ' : '' ) . var_export( $needle, true ) . ' sollte fehlen in ' . var_export( substr( (string) $haystack, 0, 400 ), true ) );
		}
	}

	/**
	 * Expects an exception.
	 *
	 * @param callable $fn  Code.
	 * @param string   $msg Message.
	 * @return Exception
	 */
	public static function throws( $fn, $msg = '' ) {
		self::$count++;
		try {
			$fn();
		} catch ( Exception $e ) {
			return $e;
		}
		self::fail( $msg ? $msg : 'Exception erwartet' );
	}

	/**
	 * Temporary folder that is removed at the end.
	 *
	 * @return string
	 */
	public static function tmpdir() {
		$base = getenv( 'SICHERUNG_TEST_TMP' );
		if ( ! $base ) {
			$base = sys_get_temp_dir();
		}
		$dir = rtrim( $base, '/' ) . '/sicherung-test-' . bin2hex( random_bytes( 5 ) );
		mkdir( $dir, 0777, true );
		register_shutdown_function(
			function () use ( $dir ) {
				Sicherung_Util::remove_tree( $dir );
			}
		);
		return $dir;
	}

	/**
	 * Writes a file and creates parent folders.
	 *
	 * @param string $path    Path.
	 * @param string $content Content.
	 */
	public static function put( $path, $content ) {
		if ( ! is_dir( dirname( $path ) ) ) {
			mkdir( dirname( $path ), 0777, true );
		}
		file_put_contents( $path, $content );
	}
}

/**
 * In-memory database fake for dumper/importer/replacer unit tests.
 * Understands exactly the queries the library sends.
 */
class Fake_Db implements Sicherung_Db_Interface {

	/**
	 * Tables: name => array( 'columns' => [ [Field, Type, Extra] ], 'key' => [], 'rows' => [] ).
	 *
	 * @var array
	 */
	public $tables = array();

	/**
	 * Executed statements.
	 *
	 * @var string[]
	 */
	public $executed = array();

	/**
	 * Statements that should fail: substring => array( errno, message ).
	 *
	 * @var array
	 */
	public $fail = array();

	/**
	 * Last error.
	 *
	 * @var array
	 */
	private $err = array( 0, '' );

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return bool
	 */
	public function execute( $sql ) {
		$this->executed[] = $sql;
		foreach ( $this->fail as $needle => $e ) {
			if ( false !== strpos( $sql, $needle ) ) {
				$this->err = $e;
				return false;
			}
		}
		$this->err = array( 0, '' );
		if ( preg_match( '/^UPDATE `([^`]+)` SET (.+) WHERE `([^`]+)` = \'?([^\']*)\'?$/s', $sql, $m ) && isset( $this->tables[ $m[1] ] ) ) {
			foreach ( $this->tables[ $m[1] ]['rows'] as &$row ) {
				if ( (string) $row[ $m[3] ] === $m[4] ) {
					preg_match_all( "/`([^`]+)` = '((?:[^'\\\\]|\\\\.)*)'/s", $m[2], $sets, PREG_SET_ORDER );
					foreach ( $sets as $s ) {
						$row[ $s[1] ] = stripcslashes( $s[2] );
					}
				}
			}
			unset( $row );
		}
		return true;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return array|false
	 */
	public function rows( $sql ) {
		if ( 0 === strpos( $sql, 'SELECT @@SESSION' ) ) {
			return array(
				array(
					'sql_mode' => '',
					'tz'       => 'SYSTEM',
					'fk'       => '1',
					'cs'       => 'utf8mb4',
					'coll'     => 'utf8mb4_unicode_ci',
				),
			);
		}
		if ( 0 === strpos( $sql, 'SHOW TABLE STATUS' ) ) {
			$out = array();
			foreach ( $this->tables as $name => $t ) {
				$out[] = array(
					'Name'        => $name,
					'Engine'      => 'InnoDB',
					'Rows'        => (string) count( $t['rows'] ),
					'Data_length' => '16384',
					'Comment'     => '',
				);
			}
			return $out;
		}
		if ( preg_match( '/^SHOW CREATE TABLE `([^`]+)`$/', $sql, $m ) ) {
			return array(
				array(
					'Table'        => $m[1],
					'Create Table' => "CREATE TABLE `{$m[1]}` (\n  `id` int NOT NULL\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
				),
			);
		}
		if ( preg_match( '/^SHOW FULL COLUMNS FROM `([^`]+)`$/', $sql, $m ) ) {
			$out = array();
			foreach ( $this->tables[ $m[1] ]['columns'] as $c ) {
				$out[] = array(
					'Field' => $c[0],
					'Type'  => $c[1],
					'Extra' => isset( $c[2] ) ? $c[2] : '',
				);
			}
			return $out;
		}
		if ( preg_match( '/^SHOW KEYS FROM `([^`]+)`/', $sql, $m ) ) {
			$out = array();
			foreach ( $this->tables[ $m[1] ]['key'] as $i => $k ) {
				$out[] = array(
					'Column_name'  => $k,
					'Seq_in_index' => (string) ( $i + 1 ),
					'Sub_part'     => null,
				);
			}
			return $out;
		}
		if ( preg_match( '/^SELECT (.+?) FROM `([^`]+)`(.*)$/s', $sql, $m ) ) {
			$t    = $this->tables[ $m[2] ];
			$cols = array_map(
				function ( $c ) {
					return trim( $c, '` ' );
				},
				explode( ',', $m[1] )
			);
			$rows = $t['rows'];
			$rest = $m[3];
			if ( preg_match( '/`' . preg_quote( isset( $t['key'][0] ) ? $t['key'][0] : 'x', '/' ) . '` > \'?(-?\d+)\'?/', $rest, $k ) ) {
				$key  = $t['key'][0];
				$rows = array_values(
					array_filter(
						$rows,
						function ( $r ) use ( $key, $k ) {
							return (int) $r[ $key ] > (int) $k[1];
						}
					)
				);
			}
			if ( ! empty( $t['key'] ) ) {
				$key = $t['key'][0];
				usort(
					$rows,
					function ( $a, $b ) use ( $key ) {
						return (int) $a[ $key ] - (int) $b[ $key ];
					}
				);
			}
			$offset = 0;
			$limit  = PHP_INT_MAX;
			if ( preg_match( '/LIMIT (\d+), (\d+)$/', $rest, $l ) ) {
				$offset = (int) $l[1];
				$limit  = (int) $l[2];
			} elseif ( preg_match( '/LIMIT (\d+)$/', $rest, $l ) ) {
				$limit = (int) $l[1];
			}
			$rows = array_slice( $rows, $offset, $limit );
			$out  = array();
			foreach ( $rows as $r ) {
				$o = array();
				foreach ( $cols as $c ) {
					$o[ $c ] = $r[ $c ];
				}
				$out[] = $o;
			}
			return $out;
		}
		return array();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function error() {
		return $this->err[1];
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return int
	 */
	public function errno() {
		return $this->err[0];
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function server_version() {
		return 'fake-1.0';
	}
}
