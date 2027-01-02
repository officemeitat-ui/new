<?php
/**
 * Plugin settings (one option, sanitised on save).
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings.
 */
class Sicherung_Settings {

	const OPTION = 'sicherung_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'keep'                => 5,
			'schedule'            => 'off',
			'weekday'             => 1,
			'time'                => '03:00',
			'scheduled_type'      => 'full',
			'mail_on_failure'     => 1,
			'exclusions'          => '',
			'max_file_mb'         => 0,
			'step_seconds'        => 0,
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Registers the setting.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'sicherung',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitises submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$d   = self::defaults();
		$in  = is_array( $input ) ? $input : array();
		$out = array();

		$out['keep']     = isset( $in['keep'] ) ? max( 0, min( 100, absint( $in['keep'] ) ) ) : $d['keep'];
		$schedule        = isset( $in['schedule'] ) ? sanitize_key( $in['schedule'] ) : 'off';
		$out['schedule'] = in_array( $schedule, array( 'off', 'daily', 'weekly' ), true ) ? $schedule : 'off';
		$out['weekday']  = isset( $in['weekday'] ) ? max( 1, min( 7, absint( $in['weekday'] ) ) ) : 1;
		$time            = isset( $in['time'] ) ? sanitize_text_field( (string) $in['time'] ) : '03:00';
		$out['time']     = preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $time ) ? $time : '03:00';
		$type            = isset( $in['scheduled_type'] ) ? sanitize_key( $in['scheduled_type'] ) : 'full';
		$out['scheduled_type']      = in_array( $type, array( 'full', 'db' ), true ) ? $type : 'full';
		$out['mail_on_failure']     = empty( $in['mail_on_failure'] ) ? 0 : 1;
		$out['delete_on_uninstall'] = empty( $in['delete_on_uninstall'] ) ? 0 : 1;
		$excl                       = isset( $in['exclusions'] ) ? sanitize_textarea_field( (string) $in['exclusions'] ) : '';
		$out['exclusions']          = implode( "\n", Sicherung_Exclusions::parse_lines( $excl ) );
		$out['max_file_mb']         = isset( $in['max_file_mb'] ) ? max( 0, min( 100000, absint( $in['max_file_mb'] ) ) ) : 0;
		$out['step_seconds']        = isset( $in['step_seconds'] ) ? max( 0, min( 120, absint( $in['step_seconds'] ) ) ) : 0;
		return $out;
	}
}
