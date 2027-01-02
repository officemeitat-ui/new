<?php
/**
 * Step-by-step scan of the WordPress folder.
 *
 * Writes one relative path per line into a list file ("dir/" lines for
 * empty folders). The list file size is stored in the state so an
 * interrupted step can be cut back.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * File scanner.
 */
class Sicherung_Scanner {

	/**
	 * Root folder.
	 *
	 * @var string
	 */
	private $root;

	/**
	 * Exclusions.
	 *
	 * @var Sicherung_Exclusions
	 */
	private $exclusions;

	/**
	 * List file.
	 *
	 * @var string
	 */
	private $list;

	/**
	 * Options.
	 *
	 * @var array
	 */
	private $opts;

	/**
	 * Constructor.
	 *
	 * @param string               $root       Root folder.
	 * @param Sicherung_Exclusions $exclusions Exclusions.
	 * @param string               $list       List file.
	 * @param array                $opts       Options: 'max_file_size' (bytes, 0 = no limit),
	 *                                         'abspath_rel' (WordPress core folder relative to root),
	 *                                         'skip_nested_wp' (bool), 'skip_paths' (absolute paths).
	 */
	public function __construct( $root, Sicherung_Exclusions $exclusions, $list, array $opts = array() ) {
		$this->root       = rtrim( Sicherung_Util::normalize_path( $root ), '/' );
		$this->exclusions = $exclusions;
		$this->list       = $list;
		$this->opts       = array_merge(
			array(
				'max_file_size'  => 0,
				'abspath_rel'    => '',
				'skip_nested_wp' => true,
				'skip_paths'     => array(),
			),
			$opts
		);
		$this->opts['skip_paths'] = array_map( array( 'Sicherung_Util', 'normalize_path' ), (array) $this->opts['skip_paths'] );
	}

	/**
	 * Initial state.
	 *
	 * @return array
	 */
	public static function initial_state() {
		return array(
			'stack'   => array( '' ),
			'files'   => 0,
			'dirs'    => 0,
			'bytes'   => 0,
			'size'    => 0,
			'skipped' => array(),
			'skipped_count' => 0,
			'done'    => false,
		);
	}

	/**
	 * Records a skipped path (only the first 200 are kept).
	 *
	 * @param array  $st     State.
	 * @param string $rel    Path.
	 * @param string $reason Reason.
	 * @return void
	 */
	private static function skip( array &$st, $rel, $reason ) {
		$st['skipped_count']++;
		if ( count( $st['skipped'] ) < 200 ) {
			$st['skipped'][] = $rel . ' (' . $reason . ')';
		}
	}

	/**
	 * Runs the scan until the budget is used up.
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True when finished.
	 * @throws RuntimeException If the list file cannot be written.
	 */
	public function run( array &$st, Sicherung_Budget $budget ) {
		if ( ! empty( $st['done'] ) ) {
			return true;
		}
		clearstatcache( true, $this->list );
		if ( is_file( $this->list ) && filesize( $this->list ) !== (int) $st['size'] ) {
			$fh = fopen( $this->list, 'r+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $fh || ! ftruncate( $fh, (int) $st['size'] ) ) {
				throw new RuntimeException( 'Dateiliste kann nicht korrigiert werden.' );
			}
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$out = fopen( $this->list, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $out ) {
			throw new RuntimeException( 'Dateiliste kann nicht geschrieben werden.' );
		}
		while ( ! empty( $st['stack'] ) ) {
			$rel = array_pop( $st['stack'] );
			$this->scan_dir( $rel, $st, $out );
			if ( $budget->exceeded() ) {
				break;
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		clearstatcache( true, $this->list );
		$st['size'] = (int) filesize( $this->list );
		if ( empty( $st['stack'] ) ) {
			$st['done'] = true;
		}
		return ! empty( $st['done'] );
	}

	/**
	 * Scans one folder (not recursive; sub folders are pushed on the stack).
	 *
	 * @param string   $rel Folder relative to root ('' = root).
	 * @param array    $st  State.
	 * @param resource $out List file handle.
	 * @return void
	 * @throws RuntimeException On write errors.
	 */
	private function scan_dir( $rel, array &$st, $out ) {
		$abs = ( '' === $rel ) ? $this->root : $this->root . '/' . $rel;
		$dh  = @opendir( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $dh ) {
			self::skip( $st, $rel . '/', 'nicht lesbar' );
			return;
		}
		$st['dirs']++;
		$lines = '';
		$subs  = array();
		$count = 0;
		while ( false !== ( $name = readdir( $dh ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			$child_rel = ( '' === $rel ) ? $name : $rel . '/' . $name;
			$child_abs = $abs . '/' . $name;
			if ( false !== strpbrk( $name, "\r\n\\" ) ) {
				self::skip( $st, $child_rel, 'ungültiger Name' );
				continue;
			}
			if ( in_array( $child_abs, $this->opts['skip_paths'], true ) ) {
				continue;
			}
			$is_link = is_link( $child_abs );
			$is_dir  = is_dir( $child_abs );
			if ( $is_dir ) {
				if ( $is_link ) {
					self::skip( $st, $child_rel . '/', 'Verknüpfung' );
					continue;
				}
				if ( $this->exclusions->is_excluded( $child_rel, true ) ) {
					continue;
				}
				if ( $this->opts['skip_nested_wp'] && $child_rel !== $this->opts['abspath_rel']
					&& ( is_file( $child_abs . '/wp-config.php' ) || is_file( $child_abs . '/wp-settings.php' ) ) ) {
					self::skip( $st, $child_rel . '/', 'eigene WordPress-Installation' );
					continue;
				}
				$subs[] = $child_rel;
				$count++;
				continue;
			}
			if ( ! is_file( $child_abs ) ) {
				continue;
			}
			if ( $this->exclusions->is_excluded( $child_rel, false ) ) {
				continue;
			}
			if ( ! is_readable( $child_abs ) ) {
				self::skip( $st, $child_rel, 'nicht lesbar' );
				continue;
			}
			$size = (int) @filesize( $child_abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $this->opts['max_file_size'] > 0 && $size > $this->opts['max_file_size'] ) {
				self::skip( $st, $child_rel, 'zu groß' );
				continue;
			}
			$lines .= $child_rel . "\n";
			$st['files']++;
			$st['bytes'] += $size;
			$count++;
		}
		closedir( $dh );
		if ( 0 === $count && '' !== $rel ) {
			$lines .= $rel . "/\n";
		}
		if ( '' !== $lines && false === fwrite( $out, $lines ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			throw new RuntimeException( 'Dateiliste kann nicht geschrieben werden.' );
		}
		// Sorted in reverse so that the stack pops them in alphabetical order.
		rsort( $subs, SORT_STRING );
		foreach ( $subs as $s ) {
			$st['stack'][] = $s;
		}
	}
}
