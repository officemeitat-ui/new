<?php
/**
 * Serialisation-safe search and replace.
 *
 * Plain strings are replaced in one pass (strtr, longest match first, replaced
 * text is never scanned again). Serialised PHP values are walked by a small
 * parser that rewrites only string payloads and recalculates their byte
 * lengths; nested serialised strings are handled recursively. Objects are
 * never instantiated. Before a rewritten serialised value is returned it is
 * checked with unserialize( ..., array( 'allowed_classes' => false ) ); if that
 * check fails the original value is kept unchanged.
 *
 * JSON is handled through extra search variants with escaped slashes
 * ("https:\/\/example.at"), so JSON formatting stays byte-identical.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Search and replace engine.
 */
class Sicherung_Search_Replace {

	/**
	 * Search => replace map for strtr().
	 *
	 * @var array
	 */
	private $map = array();

	/**
	 * Search keys (for fast "contains" checks).
	 *
	 * @var string[]
	 */
	private $keys = array();

	/**
	 * Number of serialised values that could not be rewritten safely.
	 *
	 * @var int
	 */
	public $skipped_serialized = 0;

	/**
	 * Maximum nesting depth for serialised data.
	 *
	 * @var int
	 */
	const MAX_DEPTH = 256;

	/**
	 * Constructor.
	 *
	 * @param array $pairs List of array( from, to ) pairs or an associative from => to map.
	 */
	public function __construct( array $pairs ) {
		foreach ( $pairs as $k => $pair ) {
			if ( is_array( $pair ) ) {
				$from = (string) $pair[0];
				$to   = (string) $pair[1];
			} else {
				$from = (string) $k;
				$to   = (string) $pair;
			}
			if ( '' === $from || $from === $to || isset( $this->map[ $from ] ) ) {
				continue;
			}
			$this->map[ $from ] = $to;
		}
		$this->keys = array_keys( $this->map );
		// Longest first, so the cheap contains check finds specific variants first.
		usort(
			$this->keys,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
	}

	/**
	 * Builds the replacement pairs for a move from one URL/path to another.
	 * Adds variants: JSON escaped slashes, URL encoded, the other scheme and
	 * protocol relative URLs.
	 *
	 * @param array $urls  List of array( old_url, new_url ).
	 * @param array $paths List of array( old_path, new_path ).
	 * @return array List of array( from, to ).
	 */
	public static function build_pairs( array $urls, array $paths = array() ) {
		$pairs = array();
		foreach ( $urls as $u ) {
			$old = rtrim( (string) $u[0], '/' );
			$new = rtrim( (string) $u[1], '/' );
			if ( '' === $old || $old === $new ) {
				continue;
			}
			$variants = array( array( $old, $new ) );
			if ( preg_match( '#^(https?):(//.+)$#i', $old, $m ) ) {
				$other      = ( 'https' === strtolower( $m[1] ) ) ? 'http' : 'https';
				$variants[] = array( $other . ':' . $m[2], $new );
				$new_rel    = preg_replace( '#^https?:#i', '', $new );
				if ( 0 === strpos( $new_rel, '//' ) ) {
					$variants[] = array( $m[2], $new_rel );
				}
			}
			foreach ( $variants as $v ) {
				$pairs[] = $v;
				$pairs[] = array( str_replace( '/', '\\/', $v[0] ), str_replace( '/', '\\/', $v[1] ) );
				$pairs[] = array( rawurlencode( $v[0] ), rawurlencode( $v[1] ) );
			}
		}
		foreach ( $paths as $p ) {
			$old = rtrim( str_replace( '\\', '/', (string) $p[0] ), '/' );
			$new = rtrim( str_replace( '\\', '/', (string) $p[1] ), '/' );
			if ( '' === $old || $old === $new || strlen( $old ) < 2 ) {
				continue;
			}
			$pairs[] = array( $old, $new );
			$pairs[] = array( str_replace( '/', '\\/', $old ), str_replace( '/', '\\/', $new ) );
		}
		return $pairs;
	}

	/**
	 * Returns the search strings (longest first).
	 *
	 * @return string[]
	 */
	public function search_strings() {
		return $this->keys;
	}

	/**
	 * Whether there is anything to replace at all.
	 *
	 * @return bool
	 */
	public function is_empty() {
		return empty( $this->map );
	}

	/**
	 * Whether the value contains at least one search string.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public function contains_any( $value ) {
		foreach ( $this->keys as $k ) {
			if ( false !== strpos( $value, $k ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Replaces in a database value. Non-strings are returned unchanged.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function replace( $value ) {
		if ( ! is_string( $value ) || '' === $value || empty( $this->map ) ) {
			return $value;
		}
		if ( ! $this->contains_any( $value ) ) {
			return $value;
		}
		if ( self::looks_serialized( $value ) ) {
			$rewritten = $this->rewrite_serialized( $value, 0 );
			if ( false === $rewritten ) {
				$this->skipped_serialized++;
				return $value;
			}
			if ( $rewritten !== $value && ! self::is_valid_serialized( $rewritten ) ) {
				$this->skipped_serialized++;
				return $value;
			}
			return $rewritten;
		}
		return strtr( $value, $this->map );
	}

	/**
	 * Checks a serialised string with unserialize() without allowing classes.
	 *
	 * @param string $value Serialised string.
	 * @return bool
	 */
	public static function is_valid_serialized( $value ) {
		if ( 'b:0;' === $value ) {
			return true;
		}
		// Objects become __PHP_Incomplete_Class; no class code runs.
		$result = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions
		return false !== $result;
	}

	/**
	 * Quick structural test whether a string is serialised PHP data.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public static function looks_serialized( $value ) {
		$len = strlen( $value );
		if ( $len < 2 ) {
			return false;
		}
		if ( 'N;' === rtrim( $value ) ) {
			return true;
		}
		if ( $len < 4 || ':' !== $value[1] ) {
			return false;
		}
		$last = substr( rtrim( $value ), -1 );
		switch ( $value[0] ) {
			case 'a':
			case 'O':
			case 'C':
				return '}' === $last && (bool) preg_match( '/^[aOC]:[0-9]+:/', $value );
			case 's':
			case 'E':
				return ';' === $last && (bool) preg_match( '/^[sE]:[0-9]+:"/', $value );
			case 'b':
			case 'i':
			case 'd':
				return ';' === $last && (bool) preg_match( '/^[bid]:[0-9.E+\-INFA]+;\s*$/', $value );
		}
		return false;
	}

	/**
	 * Rewrites a serialised string.
	 *
	 * @param string $s     Serialised data.
	 * @param int    $depth Recursion depth of nested serialised strings.
	 * @return string|false False if the data could not be parsed.
	 */
	private function rewrite_serialized( $s, $depth ) {
		$pos = 0;
		$len = strlen( $s );
		$out = '';
		if ( ! $this->parse( $s, $pos, $len, $out, $depth, true ) ) {
			return false;
		}
		if ( $pos < $len ) {
			$rest = substr( $s, $pos );
			if ( '' !== trim( $rest ) ) {
				return false;
			}
			$out .= $rest;
		}
		return $out;
	}

	/**
	 * Replacement for a string payload inside serialised data.
	 *
	 * @param string $s     Payload.
	 * @param int    $depth Depth.
	 * @return string
	 */
	private function replace_payload( $s, $depth ) {
		if ( '' === $s || ! $this->contains_any( $s ) ) {
			return $s;
		}
		if ( $depth < 32 && self::looks_serialized( $s ) ) {
			$rewritten = $this->rewrite_serialized( $s, $depth + 1 );
			if ( false !== $rewritten ) {
				return $rewritten;
			}
		}
		return strtr( $s, $this->map );
	}

	/**
	 * Reads an integer terminated by $term starting at $pos.
	 *
	 * @param string $s    Data.
	 * @param int    $pos  Position (moved behind the terminator).
	 * @param string $term Terminator.
	 * @return int|false
	 */
	private static function read_int( $s, &$pos, $term ) {
		$end = strpos( $s, $term, $pos );
		if ( false === $end ) {
			return false;
		}
		$num = substr( $s, $pos, $end - $pos );
		if ( '' === $num || ! ctype_digit( $num ) ) {
			return false;
		}
		$pos = $end + 1;
		return (int) $num;
	}

	/**
	 * Recursive descent parser/rewriter for one serialised value.
	 *
	 * @param string $s       Data.
	 * @param int    $pos     Current position.
	 * @param int    $len     Length of data.
	 * @param string $out     Output buffer.
	 * @param int    $depth   Depth.
	 * @param bool   $replace Whether string payloads are replaced (false for keys).
	 * @return bool
	 */
	private function parse( $s, &$pos, $len, &$out, $depth, $replace ) {
		if ( $depth > self::MAX_DEPTH || $pos >= $len ) {
			return false;
		}
		$type = $s[ $pos ];
		if ( 'N' === $type ) {
			if ( ';' !== ( isset( $s[ $pos + 1 ] ) ? $s[ $pos + 1 ] : '' ) ) {
				return false;
			}
			$out .= 'N;';
			$pos += 2;
			return true;
		}
		if ( ! isset( $s[ $pos + 1 ] ) || ':' !== $s[ $pos + 1 ] ) {
			return false;
		}
		switch ( $type ) {
			case 'b':
			case 'i':
			case 'd':
			case 'r':
			case 'R':
				$end = strpos( $s, ';', $pos + 2 );
				if ( false === $end ) {
					return false;
				}
				$raw = substr( $s, $pos + 2, $end - $pos - 2 );
				if ( 'b' === $type ) {
					$ok = ( '0' === $raw || '1' === $raw );
				} elseif ( 'd' === $type ) {
					$ok = (bool) preg_match( '/^-?(INF|NAN|[0-9]*\.?[0-9]+([eE][+\-]?[0-9]+)?)$/', $raw );
				} else {
					$ok = (bool) preg_match( '/^-?[0-9]+$/', $raw );
				}
				if ( ! $ok ) {
					return false;
				}
				$out .= substr( $s, $pos, $end - $pos + 1 );
				$pos  = $end + 1;
				return true;

			case 's':
				$p = $pos + 2;
				$n = self::read_int( $s, $p, ':' );
				if ( false === $n || '"' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$start = $p + 1;
				if ( $start + $n + 2 > $len || '";' !== substr( $s, $start + $n, 2 ) ) {
					return false;
				}
				$payload = substr( $s, $start, $n );
				if ( $replace ) {
					$payload = $this->replace_payload( $payload, $depth );
				}
				$out .= 's:' . strlen( $payload ) . ':"' . $payload . '";';
				$pos  = $start + $n + 2;
				return true;

			case 'E':
				// Enum (PHP 8.1): E:len:"Class:Case"; copied unchanged.
				$p = $pos + 2;
				$n = self::read_int( $s, $p, ':' );
				if ( false === $n || '"' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$end = $p + 1 + $n;
				if ( '";' !== substr( $s, $end, 2 ) ) {
					return false;
				}
				$out .= substr( $s, $pos, $end + 2 - $pos );
				$pos  = $end + 2;
				return true;

			case 'a':
				$p     = $pos + 2;
				$count = self::read_int( $s, $p, ':' );
				if ( false === $count || '{' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$out .= 'a:' . $count . ':{';
				$p++;
				for ( $i = 0; $i < $count; $i++ ) {
					if ( $p >= $len || ( 'i' !== $s[ $p ] && 's' !== $s[ $p ] ) ) {
						return false;
					}
					if ( ! $this->parse( $s, $p, $len, $out, $depth + 1, false ) ) {
						return false;
					}
					if ( ! $this->parse( $s, $p, $len, $out, $depth + 1, $replace ) ) {
						return false;
					}
				}
				if ( '}' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$out .= '}';
				$pos  = $p + 1;
				return true;

			case 'O':
				$p    = $pos + 2;
				$clen = self::read_int( $s, $p, ':' );
				if ( false === $clen || '"' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$class = substr( $s, $p + 1, $clen );
				$p     = $p + 1 + $clen;
				if ( '":' !== substr( $s, $p, 2 ) ) {
					return false;
				}
				$p    += 2;
				$count = self::read_int( $s, $p, ':' );
				if ( false === $count || '{' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$out .= 'O:' . $clen . ':"' . $class . '":' . $count . ':{';
				$p++;
				for ( $i = 0; $i < $count; $i++ ) {
					if ( $p >= $len || ( 's' !== $s[ $p ] && 'i' !== $s[ $p ] ) ) {
						return false;
					}
					if ( ! $this->parse( $s, $p, $len, $out, $depth + 1, false ) ) {
						return false;
					}
					if ( ! $this->parse( $s, $p, $len, $out, $depth + 1, $replace ) ) {
						return false;
					}
				}
				if ( '}' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$out .= '}';
				$pos  = $p + 1;
				return true;

			case 'C':
				// Custom serialisation: opaque payload, copied unchanged.
				$p    = $pos + 2;
				$clen = self::read_int( $s, $p, ':' );
				if ( false === $clen ) {
					return false;
				}
				$p = $p + 1 + $clen;
				if ( '":' !== substr( $s, $p, 2 ) ) {
					return false;
				}
				$p   += 2;
				$plen = self::read_int( $s, $p, ':' );
				if ( false === $plen || '{' !== ( isset( $s[ $p ] ) ? $s[ $p ] : '' ) ) {
					return false;
				}
				$end = $p + 1 + $plen;
				if ( '}' !== ( isset( $s[ $end ] ) ? $s[ $end ] : '' ) ) {
					return false;
				}
				$out .= substr( $s, $pos, $end + 1 - $pos );
				$pos  = $end + 1;
				return true;
		}
		return false;
	}
}
