<?php
/**
 * Small helpers that work with and without WordPress.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Static helper collection.
 */
class Sicherung_Util {

	/**
	 * Length of a string in bytes, independent of mbstring.func_overload.
	 *
	 * @param string $value Value.
	 * @return int
	 */
	public static function byte_len( $value ) {
		if ( function_exists( 'mb_strlen' ) && ( (int) ini_get( 'mbstring.func_overload' ) & 2 ) ) {
			return mb_strlen( $value, '8bit' );
		}
		return strlen( $value );
	}

	/**
	 * Cryptographically secure random string from an unambiguous alphabet.
	 *
	 * @param int    $length   Length.
	 * @param string $alphabet Characters to use.
	 * @return string
	 */
	public static function random_string( $length, $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789' ) {
		$out = '';
		$max = strlen( $alphabet ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$out .= $alphabet[ random_int( 0, $max ) ];
		}
		return $out;
	}

	/**
	 * Access key for the installer: groups of letters and digits, easy to type.
	 *
	 * @return string e.g. "K7QM-2XPA-9RTW-H4ZE-B6NC".
	 */
	public static function access_key() {
		$chars  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$groups = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$groups[] = self::random_string( 4, $chars );
		}
		return implode( '-', $groups );
	}

	/**
	 * Normalises an access key typed by a person (case, spaces, dashes).
	 *
	 * @param string $key Raw key.
	 * @return string
	 */
	public static function normalize_key( $key ) {
		return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $key ) );
	}

	/**
	 * Hash of an access key with a salt, for storage inside the installer.
	 *
	 * @param string $key  Key (raw or normalised).
	 * @param string $salt Salt.
	 * @return string
	 */
	public static function key_hash( $key, $salt ) {
		return hash( 'sha256', $salt . '|' . self::normalize_key( $key ) );
	}

	/**
	 * Converts backslashes to slashes and removes a trailing slash.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function normalize_path( $path ) {
		$path = str_replace( '\\', '/', (string) $path );
		$path = preg_replace( '#/{2,}#', '/', $path );
		if ( strlen( $path ) > 1 ) {
			$path = rtrim( $path, '/' );
		}
		return $path;
	}

	/**
	 * Checks that a relative path from an archive is safe to extract.
	 * Rejects absolute paths, drive letters, "..", NUL bytes and empty names.
	 *
	 * @param string $name Entry name.
	 * @return bool
	 */
	public static function is_safe_relative_path( $name ) {
		$name = (string) $name;
		if ( '' === $name || false !== strpos( $name, "\0" ) ) {
			return false;
		}
		$name = str_replace( '\\', '/', $name );
		if ( '/' === $name[0] || preg_match( '#^[A-Za-z]:#', $name ) ) {
			return false;
		}
		foreach ( explode( '/', $name ) as $part ) {
			if ( '..' === $part ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Human readable byte size (German decimal comma).
	 *
	 * @param int|float $bytes Bytes.
	 * @return string
	 */
	public static function format_bytes( $bytes ) {
		$bytes = (float) $bytes;
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		$i     = 0;
		while ( $bytes >= 1024 && $i < count( $units ) - 1 ) {
			$bytes /= 1024;
			$i++;
		}
		$decimals = ( 0 === $i ) ? 0 : 1;
		return number_format( $bytes, $decimals, ',', '.' ) . ' ' . $units[ $i ];
	}

	/**
	 * Writes a file atomically (temp file + rename).
	 *
	 * @param string $path    Target path.
	 * @param string $content Content.
	 * @return bool
	 */
	public static function atomic_write( $path, $content ) {
		$tmp = $path . '.tmp-' . self::random_string( 6 );
		if ( false === @file_put_contents( $tmp, $content, LOCK_EX ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return false;
		}
		if ( ! @rename( $tmp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return false;
		}
		return true;
	}

	/**
	 * Removes a directory tree. Only used for the plugin's own work folders
	 * and the installer's temporary files.
	 *
	 * @param string $dir Directory.
	 * @return void
	 */
	public static function remove_tree( $dir ) {
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			if ( is_file( $dir ) || is_link( $dir ) ) {
				@unlink( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			return;
		}
		$items = scandir( $dir );
		if ( false === $items ) {
			return;
		}
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			self::remove_tree( $dir . '/' . $item );
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * Next run of a daily or weekly schedule in the site's time zone.
	 *
	 * @param int          $now     Current Unix time.
	 * @param DateTimeZone $tz      Site time zone.
	 * @param string       $freq    "daily" or "weekly".
	 * @param string       $time    "HH:MM".
	 * @param int          $weekday 1 (Monday) .. 7 (Sunday), for weekly.
	 * @return int Unix time.
	 */
	public static function next_run( $now, DateTimeZone $tz, $freq, $time, $weekday = 1 ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', (string) $time, $m ) ) {
			$m = array( '', '3', '00' );
		}
		$date = new DateTime( '@' . (int) $now );
		$date->setTimezone( $tz );
		$date->setTime( (int) $m[1], (int) $m[2], 0 );
		if ( 'weekly' === $freq ) {
			$weekday = max( 1, min( 7, (int) $weekday ) );
			$diff    = ( $weekday - (int) $date->format( 'N' ) + 7 ) % 7;
			if ( $diff > 0 ) {
				$date->modify( '+' . $diff . ' days' );
				$date->setTime( (int) $m[1], (int) $m[2], 0 );
			}
			if ( $date->getTimestamp() <= $now ) {
				$date->modify( '+7 days' );
				$date->setTime( (int) $m[1], (int) $m[2], 0 );
			}
		} elseif ( $date->getTimestamp() <= $now ) {
			$date->modify( '+1 day' );
			$date->setTime( (int) $m[1], (int) $m[2], 0 );
		}
		return $date->getTimestamp();
	}

	/**
	 * Reads the PHP time limit and derives a safe budget for one step.
	 *
	 * @param int $configured Configured seconds (0 = automatic).
	 * @return float Seconds.
	 */
	public static function step_seconds( $configured = 0 ) {
		$configured = (int) $configured;
		if ( $configured > 0 ) {
			return (float) max( 2, min( 120, $configured ) );
		}
		$limit = (int) ini_get( 'max_execution_time' );
		if ( $limit <= 0 ) {
			return 20.0;
		}
		return (float) max( 3, min( 20, floor( $limit * 0.4 ) ) );
	}
}
