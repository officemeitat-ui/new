<?php
/**
 * Database adapter on top of $wpdb for sites where $wpdb does not expose a
 * mysqli connection (custom db.php drop-ins). Normally the plugin uses the
 * mysqli connection of $wpdb directly (see Sicherung_Jobs::db()).
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adapter for wpdb.
 */
class Sicherung_Db_Wpdb implements Sicherung_Db_Interface {

	/**
	 * Database object.
	 *
	 * @var wpdb
	 */
	private $wpdb;

	/**
	 * Constructor.
	 *
	 * @param wpdb $wpdb Database object.
	 */
	public function __construct( $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return bool
	 */
	public function execute( $sql ) {
		// Skip wpdb's charset check; the dump is written and read as utf8mb4.
		$this->wpdb->check_current_query = false;
		$suppress                        = $this->wpdb->suppress_errors( true );
		$res                             = $this->wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->wpdb->suppress_errors( $suppress );
		return false !== $res;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $sql SQL.
	 * @return array|false
	 */
	public function rows( $sql ) {
		$this->wpdb->check_current_query = false;
		$suppress                        = $this->wpdb->suppress_errors( true );
		$rows                            = $this->wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->wpdb->suppress_errors( $suppress );
		if ( '' !== (string) $this->wpdb->last_error ) {
			return false;
		}
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function error() {
		return (string) $this->wpdb->last_error;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return int
	 */
	public function errno() {
		return 0;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function server_version() {
		return (string) $this->wpdb->db_server_info();
	}
}
