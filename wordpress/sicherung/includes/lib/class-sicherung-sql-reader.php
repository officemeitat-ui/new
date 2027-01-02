<?php
/**
 * Streaming reader that splits an SQL file into statements.
 *
 * Understands single, double and backtick quotes, backslash escapes, doubled
 * quotes, "-- " / "#" line comments and block comments. Reading can be
 * resumed at any statement boundary via a byte offset.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * SQL statement reader.
 */
class Sicherung_Sql_Reader {

	/**
	 * File handle.
	 *
	 * @var resource
	 */
	private $fh;

	/**
	 * Buffer.
	 *
	 * @var string
	 */
	private $buf = '';

	/**
	 * File offset of $buf[0].
	 *
	 * @var int
	 */
	private $base = 0;

	/**
	 * Start of the next statement inside $buf.
	 *
	 * @var int
	 */
	private $bpos = 0;

	/**
	 * End of file reached.
	 *
	 * @var bool
	 */
	private $eof = false;

	/**
	 * Read chunk size.
	 *
	 * @var int
	 */
	private $chunk;

	/**
	 * Largest statement accepted (bytes).
	 *
	 * @var int
	 */
	const MAX_STATEMENT = 268435456;

	/**
	 * Constructor.
	 *
	 * @param string $path   SQL file.
	 * @param int    $offset Byte offset of a statement boundary.
	 * @param int    $chunk  Read size.
	 * @throws RuntimeException If the file cannot be opened.
	 */
	public function __construct( $path, $offset = 0, $chunk = 1048576 ) {
		$fh = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			throw new RuntimeException( 'SQL-Datei kann nicht geöffnet werden.' );
		}
		$this->fh    = $fh;
		$this->chunk = max( 16, (int) $chunk );
		$offset      = max( 0, (int) $offset );
		if ( $offset > 0 ) {
			fseek( $fh, $offset );
		}
		$this->base = $offset;
	}

	/**
	 * Destructor closes the file.
	 */
	public function __destruct() {
		if ( is_resource( $this->fh ) ) {
			fclose( $this->fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	/**
	 * Byte offset where the next statement starts.
	 *
	 * @return int
	 */
	public function offset() {
		return $this->base + $this->bpos;
	}

	/**
	 * Reads more data into the buffer.
	 *
	 * @return void
	 */
	private function fill() {
		if ( $this->eof ) {
			return;
		}
		$data = fread( $this->fh, $this->chunk ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( false === $data || '' === $data ) {
			$this->eof = true;
			return;
		}
		$this->buf .= $data;
	}

	/**
	 * Drops consumed bytes from the buffer.
	 *
	 * @return void
	 */
	private function compact() {
		if ( $this->bpos > 1048576 ) {
			$this->buf   = (string) substr( $this->buf, $this->bpos );
			$this->base += $this->bpos;
			$this->bpos  = 0;
		}
	}

	/**
	 * Whether a statement consists only of comments and whitespace.
	 *
	 * @param string $sql Statement.
	 * @return bool
	 */
	public static function is_empty_statement( $sql ) {
		return '' === trim( Sicherung_Sql::strip_leading_comments( $sql ) );
	}

	/**
	 * Returns the next statement (without the trailing semicolon) or null
	 * at the end of the file.
	 *
	 * @return string|null
	 * @throws RuntimeException On oversized statements.
	 */
	public function next() {
		$i     = $this->bpos;
		$quote = '';
		while ( true ) {
			$blen = strlen( $this->buf );
			if ( $i + 2 >= $blen && ! $this->eof ) {
				$this->fill();
				continue;
			}
			if ( $i - $this->bpos > self::MAX_STATEMENT ) {
				throw new RuntimeException( 'SQL-Anweisung ist zu groß.' );
			}
			if ( $i >= $blen ) {
				$rest       = (string) substr( $this->buf, $this->bpos );
				$this->bpos = $blen;
				$this->compact();
				if ( self::is_empty_statement( $rest ) ) {
					return null;
				}
				return $rest;
			}
			if ( '' !== $quote ) {
				$skip = strcspn( $this->buf, $quote . '\\', $i );
				if ( $skip > 0 ) {
					$i += $skip;
					continue;
				}
				$c = $this->buf[ $i ];
				if ( '\\' === $c && '`' !== $quote ) {
					$i += 2;
					continue;
				}
				if ( '\\' === $c ) {
					$i++;
					continue;
				}
				if ( isset( $this->buf[ $i + 1 ] ) && $this->buf[ $i + 1 ] === $quote ) {
					$i += 2;
					continue;
				}
				$quote = '';
				$i++;
				continue;
			}
			$skip = strcspn( $this->buf, "'\"`;-#/", $i );
			if ( $skip > 0 ) {
				$i += $skip;
				continue;
			}
			$c = $this->buf[ $i ];
			if ( "'" === $c || '"' === $c || '`' === $c ) {
				$quote = $c;
				$i++;
				continue;
			}
			if ( ';' === $c ) {
				$stmt       = (string) substr( $this->buf, $this->bpos, $i - $this->bpos );
				$this->bpos = $i + 1;
				$this->compact();
				$i = $this->bpos;
				if ( self::is_empty_statement( $stmt ) ) {
					continue;
				}
				return $stmt;
			}
			$next = isset( $this->buf[ $i + 1 ] ) ? $this->buf[ $i + 1 ] : '';
			$line = ( '#' === $c );
			if ( '-' === $c && '-' === $next ) {
				$after = isset( $this->buf[ $i + 2 ] ) ? $this->buf[ $i + 2 ] : '';
				$line  = ( '' === $after || ctype_space( $after ) );
			}
			if ( $line ) {
				$nl = strpos( $this->buf, "\n", $i );
				while ( false === $nl && ! $this->eof ) {
					$this->fill();
					$nl = strpos( $this->buf, "\n", $i );
				}
				$i = ( false === $nl ) ? strlen( $this->buf ) : $nl + 1;
				continue;
			}
			if ( '/' === $c && '*' === $next ) {
				$end = strpos( $this->buf, '*/', $i + 2 );
				while ( false === $end && ! $this->eof ) {
					$this->fill();
					$end = strpos( $this->buf, '*/', $i + 2 );
				}
				$i = ( false === $end ) ? strlen( $this->buf ) : $end + 2;
				continue;
			}
			$i++;
		}
	}
}
