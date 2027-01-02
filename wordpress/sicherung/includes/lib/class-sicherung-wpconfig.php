<?php
/**
 * Rewrites wp-config.php and .htaccess for a moved site.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * wp-config.php editor.
 */
class Sicherung_Wpconfig {

	/**
	 * Regex for the value part of define(): PHP string literals or other
	 * expressions (e.g. getenv('X')), up to the closing ");".
	 */
	const VALUE_RE = '((?:\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|[^;\'"])*?)';

	/**
	 * Quotes a PHP string literal with single quotes.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function php_string( $value ) {
		return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $value ) . "'";
	}

	/**
	 * Sets (or adds) a constant in wp-config.php content.
	 *
	 * @param string           $content File content.
	 * @param string           $name    Constant name (A-Z, 0-9, _).
	 * @param string|bool|int  $value   Value.
	 * @return string
	 */
	public static function set_define( $content, $name, $value ) {
		if ( ! preg_match( '/^[A-Z_][A-Z0-9_]*$/', $name ) ) {
			return $content;
		}
		if ( is_bool( $value ) ) {
			$literal = $value ? 'true' : 'false';
		} elseif ( is_int( $value ) ) {
			$literal = (string) $value;
		} else {
			$literal = self::php_string( $value );
		}
		$re    = '/(define\s*\(\s*([\'"])' . $name . '\2\s*,\s*)' . self::VALUE_RE . '(\s*\)\s*;)/';
		$count = 0;
		$new   = preg_replace_callback(
			$re,
			function ( $m ) use ( $literal ) {
				return $m[1] . $literal . $m[4];
			},
			$content,
			-1,
			$count
		);
		if ( null === $new ) {
			return $content;
		}
		if ( $count > 0 ) {
			return $new;
		}
		return self::insert_line( $content, 'define( ' . self::php_string( $name ) . ', ' . $literal . ' );' );
	}

	/**
	 * Reads the literal string value of a constant (only plain string literals).
	 *
	 * @param string $content Content.
	 * @param string $name    Constant.
	 * @return string|null
	 */
	public static function get_define( $content, $name ) {
		if ( ! preg_match( '/^[A-Z_][A-Z0-9_]*$/', $name ) ) {
			return null;
		}
		$re = '/define\s*\(\s*([\'"])' . $name . '\1\s*,\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")\s*\)\s*;/';
		if ( ! preg_match( $re, $content, $m ) ) {
			return null;
		}
		$lit = $m[2];
		$raw = substr( $lit, 1, -1 );
		if ( "'" === $lit[0] ) {
			return str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $raw );
		}
		return stripcslashes( $raw );
	}

	/**
	 * Whether a constant is defined in the content.
	 *
	 * @param string $content Content.
	 * @param string $name    Constant.
	 * @return bool
	 */
	public static function has_define( $content, $name ) {
		return (bool) preg_match( '/define\s*\(\s*([\'"])' . preg_quote( $name, '/' ) . '\1\s*,/', $content );
	}

	/**
	 * Sets $table_prefix.
	 *
	 * @param string $content Content.
	 * @param string $prefix  Prefix.
	 * @return string
	 */
	public static function set_table_prefix( $content, $prefix ) {
		$prefix = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $prefix );
		$count  = 0;
		$new    = preg_replace_callback(
			'/(\$table_prefix\s*=\s*)' . self::VALUE_RE . '(\s*;)/',
			function ( $m ) use ( $prefix ) {
				return $m[1] . Sicherung_Wpconfig::php_string( $prefix ) . $m[3];
			},
			$content,
			1,
			$count
		);
		if ( null === $new ) {
			return $content;
		}
		return $count > 0 ? $new : self::insert_line( $content, '$table_prefix = ' . self::php_string( $prefix ) . ';' );
	}

	/**
	 * Inserts a line before the "stop editing" comment or before the
	 * wp-settings.php require, or after the opening tag.
	 *
	 * @param string $content Content.
	 * @param string $line    Line.
	 * @return string
	 */
	private static function insert_line( $content, $line ) {
		$markers = array(
			'/^.*That\'s all, stop editing.*$/mi',
			'/^.*Das war\'s, Schluss mit dem Bearbeiten.*$/mi',
			'/^.*require_once\s*\(?\s*ABSPATH\s*\.\s*[\'"]wp-settings\.php.*$/mi',
			'/^.*Absolute path to the WordPress directory.*$/mi',
		);
		foreach ( $markers as $re ) {
			if ( preg_match( $re, $content, $m, PREG_OFFSET_CAPTURE ) ) {
				$pos = $m[0][1];
				return substr( $content, 0, $pos ) . $line . "\n\n" . substr( $content, $pos );
			}
		}
		if ( preg_match( '/<\?php[^\n]*\n/', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$pos = $m[0][1] + strlen( $m[0][0] );
			return substr( $content, 0, $pos ) . $line . "\n" . substr( $content, $pos );
		}
		return "<?php\n" . $line . "\n" . $content;
	}

	/**
	 * Applies the new database settings and replaces old URL/path strings.
	 *
	 * @param string $content Original content.
	 * @param array  $db      array( name, user, password, host ).
	 * @param array  $replace Plain string map old => new (URLs, paths).
	 * @return string
	 */
	public static function rewrite( $content, array $db, array $replace = array() ) {
		if ( $replace ) {
			$content = strtr( $content, $replace );
		}
		$content = self::set_define( $content, 'DB_NAME', (string) $db['name'] );
		$content = self::set_define( $content, 'DB_USER', (string) $db['user'] );
		$content = self::set_define( $content, 'DB_PASSWORD', (string) $db['password'] );
		$content = self::set_define( $content, 'DB_HOST', (string) $db['host'] );
		return $content;
	}

	/**
	 * Fresh salts for a wp-config.php created from wp-config-sample.php.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function fill_salts( $content ) {
		$names = array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
		$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_[]{}<>~+=,.;:/?|';
		foreach ( $names as $n ) {
			$content = self::set_define( $content, $n, Sicherung_Util::random_string( 64, $chars ) );
		}
		return $content;
	}

	/**
	 * Adjusts RewriteBase and the index.php rule inside the WordPress block
	 * of an .htaccess file when the site moves to another folder.
	 *
	 * @param string $content  .htaccess content.
	 * @param string $old_base Old base path, e.g. "/alt/" or "/".
	 * @param string $new_base New base path.
	 * @return string
	 */
	public static function rewrite_htaccess( $content, $old_base, $new_base ) {
		$old_base = '/' . trim( (string) $old_base, '/' ) . '/';
		$new_base = '/' . trim( (string) $new_base, '/' ) . '/';
		$old_base = str_replace( '//', '/', $old_base );
		$new_base = str_replace( '//', '/', $new_base );
		if ( $old_base === $new_base ) {
			return $content;
		}
		return preg_replace_callback(
			'/(# BEGIN WordPress.*?# END WordPress)/s',
			function ( $m ) use ( $old_base, $new_base ) {
				$block    = $m[1];
				$new_base = str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $new_base );
				$block = preg_replace( '/^(\s*RewriteBase\s+)' . preg_quote( $old_base, '/' ) . '\s*$/mi', '${1}' . $new_base, $block );
				$block = preg_replace( '/^(\s*RewriteRule\s+\.\s+)' . preg_quote( $old_base, '/' ) . 'index\.php(.*)$/mi', '${1}' . $new_base . 'index.php$2', $block );
				return $block;
			},
			$content
		);
	}
}
