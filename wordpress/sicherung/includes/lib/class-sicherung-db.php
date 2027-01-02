<?php
/**
 * Minimal database access used by dumper, importer and search-replace.
 * Works with WordPress' own mysqli connection or with a new connection in
 * the standalone installer and the tests.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Database adapter interface.
 */
interface Sicherung_Db_Interface {

	/**
	 * Runs a statement without result set.
	 *
	 * @param string $sql SQL.
	 * @return bool
	 */
	public function execute( $sql );

	/**
	 * Runs a query and returns all rows as associative arrays.
	 *
	 * @param string $sql SQL.
	 * @return array|false
	 */
	public function rows( $sql );

	/**
	 * Last error message.
	 *
	 * @return string
	 */
	public function error();

	/**
	 * Last error number.
	 *
	 * @return int
	 */
	public function errno();

	/**
	 * Server version string.
	 *
	 * @return string
	 */
	public function server_version();
}

/**
 * Adapter for a mysqli connection.
 */
class Sicherung_Db_Mysqli implements Sicherung_Db_Interface {

	/**
	 * Connection.
	 *
	 * @var mysqli
	 */
	private $link;

	/**
	 * Error of the last query if mysqli threw an exception (strict report mode).
	 *
	 * @var array|null array( errno, message )
	 */
	private $exception = null;

	/**
	 * Constructor.
	 *
	 * @param mysqli $link Connection.
	 */
	public function __construct( $link ) {
		$this->link = $link;
	}

	/**
	 * Runs a query; works with and without mysqli exceptions (PHP 8.1 default).
	 *
	 * @param string $sql SQL.
	 * @return mysqli_result|bool
	 */
	private function query( $sql ) {
		$this->exception = null;
		try {
			return @mysqli_query( $this->link, $sql ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.DB.RestrictedFunctions
		} catch ( Exception $e ) {
			$this->exception = array( (int) $e->getCode(), (string) $e->getMessage() );
			return false;
		}
	}

	/**
	 * Splits "host", "host:port", "host:/path/to/socket", "[::1]:3307".
	 *
	 * @param string $host Host string as used in DB_HOST.
	 * @return array array( host, port|null, socket|null )
	 */
	public static function parse_host( $host ) {
		$host   = trim( (string) $host );
		$port   = null;
		$socket = null;
		if ( preg_match( '/^\[([^\]]+)\](?::(\d+))?$/', $host, $m ) ) {
			return array( $m[1], isset( $m[2] ) ? (int) $m[2] : null, null );
		}
		$colon = strpos( $host, ':' );
		if ( false !== $colon && substr_count( $host, ':' ) === 1 ) {
			$rest = substr( $host, $colon + 1 );
			$host = substr( $host, 0, $colon );
			if ( '' !== $rest && ctype_digit( $rest ) ) {
				$port = (int) $rest;
			} elseif ( '' !== $rest ) {
				$socket = $rest;
			}
		} elseif ( '' !== $host && '/' === $host[0] ) {
			$socket = $host;
			$host   = 'localhost';
		}
		if ( '' === $host ) {
			$host = 'localhost';
		}
		return array( $host, $port, $socket );
	}

	/**
	 * Opens a new connection with utf8mb4.
	 *
	 * @param string $host  Host (DB_HOST syntax).
	 * @param string $user  User.
	 * @param string $pass  Password.
	 * @param string $name  Database name.
	 * @param string $error Filled with an error message on failure.
	 * @return Sicherung_Db_Mysqli|null
	 */
	public static function connect( $host, $user, $pass, $name, &$error ) {
		$error = '';
		if ( ! function_exists( 'mysqli_init' ) ) {
			$error = 'Die PHP-Erweiterung mysqli fehlt.';
			return null;
		}
		mysqli_report( MYSQLI_REPORT_OFF );
		list( $h, $port, $socket ) = self::parse_host( $host );
		$link                      = mysqli_init();
		$link->options( MYSQLI_OPT_CONNECT_TIMEOUT, 10 );
		try {
			$ok = @$link->real_connect( $h, $user, $pass, $name, $port, $socket ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		} catch ( Exception $e ) {
			$error = $e->getMessage();
			return null;
		}
		if ( ! $ok ) {
			$error = mysqli_connect_error();
			if ( '' === (string) $error ) {
				$error = 'Verbindung fehlgeschlagen.';
			}
			return null;
		}
		if ( ! $link->set_charset( 'utf8mb4' ) ) {
			$link->set_charset( 'utf8' );
		}
		return new self( $link );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return bool
	 */
	public function execute( $sql ) {
		$res = $this->query( $sql );
		if ( $res instanceof mysqli_result ) {
			mysqli_free_result( $res ); // phpcs:ignore WordPress.DB.RestrictedFunctions
			return true;
		}
		return (bool) $res;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return array|false
	 */
	public function rows( $sql ) {
		$res = $this->query( $sql );
		if ( ! ( $res instanceof mysqli_result ) ) {
			return $res ? array() : false;
		}
		$rows = array();
		while ( null !== ( $row = mysqli_fetch_assoc( $res ) ) ) { // phpcs:ignore WordPress.DB.RestrictedFunctions, WordPress.CodeAnalysis.AssignmentInCondition
			$rows[] = $row;
		}
		mysqli_free_result( $res ); // phpcs:ignore WordPress.DB.RestrictedFunctions
		return $rows;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function error() {
		if ( null !== $this->exception ) {
			return $this->exception[1];
		}
		return (string) mysqli_error( $this->link ); // phpcs:ignore WordPress.DB.RestrictedFunctions
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return int
	 */
	public function errno() {
		if ( null !== $this->exception ) {
			return $this->exception[0];
		}
		return (int) mysqli_errno( $this->link ); // phpcs:ignore WordPress.DB.RestrictedFunctions
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function server_version() {
		return (string) mysqli_get_server_info( $this->link ); // phpcs:ignore WordPress.DB.RestrictedFunctions
	}

	/**
	 * Closes the connection.
	 *
	 * @return void
	 */
	public function close() {
		@mysqli_close( $this->link ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.DB.RestrictedFunctions
	}
}

/**
 * Helpers that only need the interface.
 */
class Sicherung_Db_Tools {

	/**
	 * Saves session settings that the dump/import changes.
	 *
	 * @param Sicherung_Db_Interface $db Database.
	 * @return array
	 */
	public static function save_session( Sicherung_Db_Interface $db ) {
		$rows = $db->rows( 'SELECT @@SESSION.sql_mode AS sql_mode, @@SESSION.time_zone AS tz, @@SESSION.foreign_key_checks AS fk, @@SESSION.character_set_client AS cs, @@SESSION.collation_connection AS coll' );
		return ( is_array( $rows ) && isset( $rows[0] ) ) ? $rows[0] : array();
	}

	/**
	 * Prepares a session for dumping or importing.
	 *
	 * @param Sicherung_Db_Interface $db Database.
	 * @return void
	 */
	public static function prepare_session( Sicherung_Db_Interface $db ) {
		if ( ! $db->execute( 'SET NAMES utf8mb4' ) ) {
			$db->execute( 'SET NAMES utf8' );
		}
		$db->execute( "SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'" );
		$db->execute( "SET SESSION time_zone = '+00:00'" );
		$db->execute( 'SET SESSION foreign_key_checks = 0' );
	}

	/**
	 * Restores saved session settings.
	 *
	 * @param Sicherung_Db_Interface $db    Database.
	 * @param array                  $saved From save_session().
	 * @return void
	 */
	public static function restore_session( Sicherung_Db_Interface $db, array $saved ) {
		if ( empty( $saved ) ) {
			return;
		}
		if ( ! empty( $saved['cs'] ) && preg_match( '/^[a-z0-9_]+$/i', $saved['cs'] ) ) {
			$sql = 'SET NAMES ' . $saved['cs'];
			if ( ! empty( $saved['coll'] ) && preg_match( '/^[a-z0-9_]+$/i', $saved['coll'] ) ) {
				$sql .= ' COLLATE ' . $saved['coll'];
			}
			$db->execute( $sql );
		}
		$db->execute( 'SET SESSION sql_mode = ' . Sicherung_Sql::value( (string) $saved['sql_mode'] ) );
		$db->execute( 'SET SESSION time_zone = ' . Sicherung_Sql::value( (string) $saved['tz'] ) );
		$db->execute( 'SET SESSION foreign_key_checks = ' . ( (int) $saved['fk'] ? 1 : 0 ) );
	}

	/**
	 * Lists base tables (no views) whose names start with $prefix.
	 *
	 * @param Sicherung_Db_Interface $db     Database.
	 * @param string                 $prefix Prefix.
	 * @return array List of array( 'name' => string, 'rows' => int, 'bytes' => int ).
	 */
	public static function list_tables( Sicherung_Db_Interface $db, $prefix ) {
		$sql = 'SHOW TABLE STATUS';
		if ( '' !== $prefix ) {
			$sql .= ' LIKE ' . Sicherung_Sql::value( Sicherung_Sql::like_escape( $prefix ) . '%' );
		}
		$rows = $db->rows( $sql );
		if ( false === $rows ) {
			throw new RuntimeException( 'Tabellen können nicht gelesen werden: ' . $db->error() );
		}
		$tables = array();
		foreach ( $rows as $r ) {
			$name = isset( $r['Name'] ) ? $r['Name'] : '';
			if ( '' === $name || ( '' !== $prefix && 0 !== strpos( $name, $prefix ) ) ) {
				continue;
			}
			if ( null === $r['Engine'] || ( isset( $r['Comment'] ) && 'VIEW' === strtoupper( (string) $r['Comment'] ) ) ) {
				continue;
			}
			$tables[] = array(
				'name'  => $name,
				'rows'  => (int) $r['Rows'],
				'bytes' => (int) $r['Data_length'],
			);
		}
		return $tables;
	}

	/**
	 * Reads column information of a table.
	 *
	 * @param Sicherung_Db_Interface $db    Database.
	 * @param string                 $table Table.
	 * @return array array( 'columns' => [], 'binary' => [], 'text' => [], 'key' => [], 'key_binary' => [] )
	 * @throws RuntimeException On errors.
	 */
	public static function table_info( Sicherung_Db_Interface $db, $table ) {
		$cols = $db->rows( 'SHOW FULL COLUMNS FROM ' . Sicherung_Sql::ident( $table ) );
		if ( false === $cols ) {
			throw new RuntimeException( 'Spalten von ' . $table . ' können nicht gelesen werden: ' . $db->error() );
		}
		$info = array(
			'columns'    => array(),
			'binary'     => array(),
			'text'       => array(),
			'key'        => array(),
			'key_binary' => array(),
		);
		$bin  = array();
		foreach ( $cols as $c ) {
			$extra = isset( $c['Extra'] ) ? strtoupper( (string) $c['Extra'] ) : '';
			if ( false !== strpos( $extra, 'GENERATED' ) ) {
				continue;
			}
			$info['columns'][]  = $c['Field'];
			$is_bin             = Sicherung_Sql::is_binary_type( $c['Type'] );
			$info['binary'][]   = $is_bin;
			$bin[ $c['Field'] ] = $is_bin;
			if ( ! $is_bin && Sicherung_Sql::is_text_type( $c['Type'] ) ) {
				$info['text'][] = $c['Field'];
			}
		}
		$keys = $db->rows( 'SHOW KEYS FROM ' . Sicherung_Sql::ident( $table ) . " WHERE Key_name = 'PRIMARY'" );
		if ( is_array( $keys ) ) {
			usort(
				$keys,
				function ( $a, $b ) {
					return (int) $a['Seq_in_index'] - (int) $b['Seq_in_index'];
				}
			);
			foreach ( $keys as $k ) {
				if ( ! isset( $bin[ $k['Column_name'] ] ) || ! empty( $k['Sub_part'] ) ) {
					// Key on a generated column or a prefix key: no keyset paging.
					$info['key']        = array();
					$info['key_binary'] = array();
					break;
				}
				$info['key'][]        = $k['Column_name'];
				$info['key_binary'][] = $bin[ $k['Column_name'] ];
			}
		}
		return $info;
	}
}
