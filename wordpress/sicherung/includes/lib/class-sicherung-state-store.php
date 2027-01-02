<?php
/**
 * JSON state file with an exclusive lock.
 *
 * With $guard the file starts with "<?php exit; ?>" so it can live inside a
 * web root (installer) without being readable through the web server.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * State file handling.
 */
class Sicherung_State_Store {

	const GUARD = "<?php exit; ?>\n";

	/**
	 * Path of the state file.
	 *
	 * @var string
	 */
	private $path;

	/**
	 * Whether a PHP exit guard is written in front of the JSON.
	 *
	 * @var bool
	 */
	private $guard;

	/**
	 * Lock handle.
	 *
	 * @var resource|null
	 */
	private $lock = null;

	/**
	 * Constructor.
	 *
	 * @param string $path  File path.
	 * @param bool   $guard Write PHP exit guard.
	 */
	public function __construct( $path, $guard = false ) {
		$this->path  = $path;
		$this->guard = (bool) $guard;
	}

	/**
	 * Path of the state file.
	 *
	 * @return string
	 */
	public function path() {
		return $this->path;
	}

	/**
	 * Whether the state file exists.
	 *
	 * @return bool
	 */
	public function exists() {
		return is_file( $this->path );
	}

	/**
	 * Loads the state.
	 *
	 * @return array|null Null if missing or unreadable.
	 */
	public function load() {
		if ( ! is_file( $this->path ) ) {
			return null;
		}
		$raw = @file_get_contents( $this->path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		if ( false === $raw ) {
			return null;
		}
		if ( 0 === strpos( $raw, self::GUARD ) ) {
			$raw = substr( $raw, strlen( self::GUARD ) );
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Saves the state atomically.
	 *
	 * @param array $state State.
	 * @return bool
	 */
	public function save( array $state ) {
		$json = json_encode( $state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );
		if ( false === $json ) {
			return false;
		}
		return Sicherung_Util::atomic_write( $this->path, ( $this->guard ? self::GUARD : '' ) . $json );
	}

	/**
	 * Deletes the state file.
	 *
	 * @return void
	 */
	public function delete() {
		if ( is_file( $this->path ) ) {
			@unlink( $this->path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}

	/**
	 * Takes the exclusive lock without waiting.
	 *
	 * @return bool False if another request holds the lock.
	 */
	public function lock() {
		if ( $this->lock ) {
			return true;
		}
		$fh = @fopen( $this->path . '.lock', 'c' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			return false;
		}
		if ( ! flock( $fh, LOCK_EX | LOCK_NB ) ) {
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			return false;
		}
		$this->lock = $fh;
		return true;
	}

	/**
	 * Releases the lock.
	 *
	 * @return void
	 */
	public function unlock() {
		if ( $this->lock ) {
			flock( $this->lock, LOCK_UN );
			fclose( $this->lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$this->lock = null;
		}
	}

	/**
	 * Removes the lock file (after a job is finished).
	 *
	 * @return void
	 */
	public function remove_lock_file() {
		$this->unlock();
		if ( is_file( $this->path . '.lock' ) ) {
			@unlink( $this->path . '.lock' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}
}
