<?php
/**
 * Exclusion rules for the file backup.
 *
 * Rules are relative to the WordPress folder and use "/" as separator:
 * - "wp-content/cache"            the folder (or file) and everything below
 * - "wp-content/cache/"           only if it is a folder
 * - "*.log"                       rule without "/": matches the name anywhere
 * - "wp-content/uploads/*.zip"    "*" stays inside one folder level
 * - "wp-content/**\/node_modules" "**" matches any number of folder levels
 * - "wp-content/sicherung-*"      e.g. all storage folders of this plugin
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Exclusion matcher.
 */
class Sicherung_Exclusions {

	/**
	 * Compiled rules.
	 *
	 * @var array List of array( regex, dir_only, name_only ).
	 */
	private $rules = array();

	/**
	 * Default rules for WordPress sites.
	 *
	 * @return string[]
	 */
	public static function defaults() {
		return array(
			// Own storage folders.
			'wp-content/sicherung-*/',
			// Caches.
			'wp-content/cache/',
			'wp-content/et-cache/',
			'wp-content/litespeed/',
			'wp-content/wpo-cache/',
			'wp-content/upgrade/',
			'wp-content/upgrade-temp-backup/',
			// Other backup plugins.
			'wp-content/backups-dup-lite/',
			'wp-content/backups-dup-pro/',
			'wp-snapshots/',
			'wp-content/updraft/',
			'wp-content/ai1wm-backups/',
			'wp-content/backwpup-*/',
			'wp-content/uploads/backwpup-*/',
			'wp-content/wpvividbackups/',
			'wp-content/backuply/',
			'wp-content/uploads/backup-guard/',
			'wp-content/backup-db/',
			'wp-content/uploads/wp-clone/',
			'wp-content/uploads/wpcli-backups/',
			// Leftovers of our own installer.
			'sicherung-installer*',
			'sicherung-tmp-*',
			// Version control and system files.
			'.git/',
			'.svn/',
			'.DS_Store',
		);
	}

	/**
	 * Parses a textarea with one rule per line. Lines starting with "#" are ignored.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function parse_lines( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( str_replace( '\\', '/', $line ) );
			if ( '' === $line || '#' === $line[0] ) {
				continue;
			}
			if ( ! Sicherung_Util::is_safe_relative_path( ltrim( $line, '/' ) ) ) {
				continue;
			}
			$out[] = $line;
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Constructor.
	 *
	 * @param string[] $patterns Rules.
	 */
	public function __construct( array $patterns ) {
		foreach ( $patterns as $p ) {
			$p = trim( str_replace( '\\', '/', (string) $p ) );
			if ( '' === $p ) {
				continue;
			}
			$dir_only = ( '/' === substr( $p, -1 ) );
			$p        = trim( $p, '/' );
			if ( '' === $p ) {
				continue;
			}
			$name_only     = ( false === strpos( $p, '/' ) );
			$this->rules[] = array( self::to_regex( $p, $name_only ), $dir_only, $name_only );
		}
	}

	/**
	 * Converts a rule into a regular expression.
	 *
	 * @param string $pattern   Rule without leading/trailing slash.
	 * @param bool   $name_only Whether the rule matches single names.
	 * @return string
	 */
	private static function to_regex( $pattern, $name_only ) {
		$re  = '';
		$len = strlen( $pattern );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $pattern[ $i ];
			if ( '*' === $c ) {
				if ( $i + 1 < $len && '*' === $pattern[ $i + 1 ] ) {
					$i++;
					// "**/" also matches zero folder levels.
					if ( $i + 1 < $len && '/' === $pattern[ $i + 1 ] ) {
						$i++;
						$re .= '(?:.*/)?';
					} else {
						$re .= '.*';
					}
				} else {
					$re .= '[^/]*';
				}
			} elseif ( '?' === $c ) {
				$re .= '[^/]';
			} else {
				$re .= preg_quote( $c, '#' );
			}
		}
		return $name_only ? '#^' . $re . '$#' : '#^' . $re . '$#';
	}

	/**
	 * Whether a relative path is excluded.
	 *
	 * The scanner calls this for every folder before descending, so a match
	 * on a folder also excludes everything inside it.
	 *
	 * @param string $rel    Relative path with "/" separators.
	 * @param bool   $is_dir Whether the path is a folder.
	 * @return bool
	 */
	public function is_excluded( $rel, $is_dir ) {
		$rel = trim( str_replace( '\\', '/', (string) $rel ), '/' );
		if ( '' === $rel ) {
			return false;
		}
		$name = basename( $rel );
		foreach ( $this->rules as $rule ) {
			list( $re, $dir_only, $name_only ) = $rule;
			if ( $dir_only && ! $is_dir ) {
				continue;
			}
			if ( preg_match( $re, $name_only ? $name : $rel ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a path or one of its parent folders is excluded. Used where
	 * paths are checked without walking the tree (e.g. restore filters).
	 *
	 * @param string $rel    Relative path.
	 * @param bool   $is_dir Whether the path itself is a folder.
	 * @return bool
	 */
	public function is_excluded_deep( $rel, $is_dir ) {
		$parts = explode( '/', trim( str_replace( '\\', '/', (string) $rel ), '/' ) );
		$path  = '';
		$count = count( $parts );
		foreach ( $parts as $i => $part ) {
			$path  = ( '' === $path ) ? $part : $path . '/' . $part;
			$isdir = ( $i < $count - 1 ) ? true : $is_dir;
			if ( $this->is_excluded( $path, $isdir ) ) {
				return true;
			}
		}
		return false;
	}
}
