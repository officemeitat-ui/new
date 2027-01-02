<?php
/**
 * Time and memory budget for one step.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * Keeps track of how much time a step may still use.
 */
class Sicherung_Budget {

	/**
	 * Start time.
	 *
	 * @var float
	 */
	private $start;

	/**
	 * Seconds available.
	 *
	 * @var float
	 */
	private $seconds;

	/**
	 * Memory limit in bytes (0 = unknown/unlimited).
	 *
	 * @var int
	 */
	private $memory_limit;

	/**
	 * Constructor.
	 *
	 * @param float $seconds Seconds for this step.
	 */
	public function __construct( $seconds ) {
		$this->start        = microtime( true );
		$this->seconds      = max( 0.0, (float) $seconds );
		$this->memory_limit = self::parse_size( (string) ini_get( 'memory_limit' ) );
	}

	/**
	 * Converts "256M" and similar into bytes.
	 *
	 * @param string $value Value from php.ini.
	 * @return int
	 */
	public static function parse_size( $value ) {
		$value = trim( $value );
		if ( '' === $value || '-1' === $value ) {
			return 0;
		}
		$unit   = strtolower( substr( $value, -1 ) );
		$number = (float) $value;
		switch ( $unit ) {
			case 'g':
				$number *= 1024;
				// Fall through.
			case 'm':
				$number *= 1024;
				// Fall through.
			case 'k':
				$number *= 1024;
		}
		return (int) $number;
	}

	/**
	 * Seconds used so far.
	 *
	 * @return float
	 */
	public function elapsed() {
		return microtime( true ) - $this->start;
	}

	/**
	 * Seconds left.
	 *
	 * @return float
	 */
	public function remaining() {
		return $this->seconds - $this->elapsed();
	}

	/**
	 * Total seconds of this budget.
	 *
	 * @return float
	 */
	public function total() {
		return $this->seconds;
	}

	/**
	 * Whether the step should stop now (time or memory).
	 *
	 * @return bool
	 */
	public function exceeded() {
		if ( $this->elapsed() >= $this->seconds ) {
			return true;
		}
		if ( $this->memory_limit > 0 && memory_get_usage( true ) > $this->memory_limit * 0.75 ) {
			return true;
		}
		return false;
	}
}
