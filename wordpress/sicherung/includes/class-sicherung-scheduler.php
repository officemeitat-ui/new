<?php
/**
 * Scheduled backups with WP-Cron.
 *
 * The next run is always scheduled as a single event at the configured
 * local time (no fixed 24 h interval, so daylight saving time does not shift
 * it). A running job continues with a non-blocking loopback request and,
 * as a fallback, with a single cron event a minute later.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scheduler.
 */
class Sicherung_Scheduler {

	const HOOK_BACKUP = 'sicherung_scheduled_backup';
	const HOOK_STEP   = 'sicherung_cron_step';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::HOOK_BACKUP, array( __CLASS__, 'run_scheduled' ) );
		add_action( self::HOOK_STEP, array( __CLASS__, 'cron_step' ) );
		add_action( 'wp_ajax_sicherung_continue', array( __CLASS__, 'ajax_continue' ) );
		add_action( 'wp_ajax_nopriv_sicherung_continue', array( __CLASS__, 'ajax_continue' ) );
		add_action( 'update_option_' . Sicherung_Settings::OPTION, array( __CLASS__, 'reschedule' ) );
		add_action( 'add_option_' . Sicherung_Settings::OPTION, array( __CLASS__, 'reschedule' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_scheduled' ) );
	}

	/**
	 * Next run according to the settings (or 0 if off).
	 *
	 * @return int
	 */
	public static function next_time() {
		$s = Sicherung_Settings::get();
		if ( 'off' === $s['schedule'] ) {
			return 0;
		}
		return Sicherung_Util::next_run( time(), wp_timezone(), $s['schedule'], $s['time'], (int) $s['weekday'] );
	}

	/**
	 * Schedules the next backup according to the settings.
	 *
	 * @return void
	 */
	public static function reschedule() {
		wp_clear_scheduled_hook( self::HOOK_BACKUP );
		$next = self::next_time();
		if ( $next > 0 ) {
			wp_schedule_single_event( $next, self::HOOK_BACKUP );
		}
	}

	/**
	 * Makes sure an event exists when the schedule is on.
	 *
	 * @return void
	 */
	public static function ensure_scheduled() {
		$s = Sicherung_Settings::get();
		if ( 'off' !== $s['schedule'] && ! wp_next_scheduled( self::HOOK_BACKUP ) ) {
			self::reschedule();
		}
	}

	/**
	 * Cron: start the scheduled backup.
	 *
	 * @return void
	 */
	public static function run_scheduled() {
		self::reschedule();
		$s       = Sicherung_Settings::get();
		$current = Sicherung_Jobs::current();
		if ( is_array( $current ) && 'running' === $current['status'] ) {
			if ( (int) $current['updated'] > time() - 3 * HOUR_IN_SECONDS ) {
				// A job is still running; this run is skipped.
				return;
			}
			Sicherung_Jobs::cancel();
		}
		$state = Sicherung_Jobs::start_backup( 'db' === $s['scheduled_type'] ? 'db' : 'full', 'scheduled' );
		if ( is_wp_error( $state ) ) {
			Sicherung_Jobs::notify_failure( $state->get_error_message() );
			return;
		}
		self::cron_step();
	}

	/**
	 * Cron / loopback: run one step and queue the next one.
	 *
	 * @return void
	 */
	public static function cron_step() {
		$result = Sicherung_Jobs::run_step();
		if ( ! empty( $result['busy'] ) ) {
			// Another request is working on the job and queues the next step itself.
			return;
		}
		$state = $result['state'];
		if ( is_array( $state ) && 'running' === $state['status'] ) {
			self::queue_next( $state );
		} else {
			wp_unschedule_hook( self::HOOK_STEP );
		}
	}

	/**
	 * Queues the next background step (loopback plus cron fallback).
	 *
	 * @param array $state State.
	 * @return void
	 */
	public static function queue_next( array $state ) {
		wp_unschedule_hook( self::HOOK_STEP );
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK_STEP, array( (string) $state['job_id'], (int) $state['steps'] ) );
		Sicherung_Jobs::continue_async( $state );
	}

	/**
	 * Fallback for jobs started in the browser: if the page is closed the
	 * job continues through WP-Cron.
	 *
	 * @param array $state State.
	 * @return void
	 */
	public static function queue_fallback( array $state ) {
		wp_unschedule_hook( self::HOOK_STEP );
		if ( 'running' === $state['status'] ) {
			wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, self::HOOK_STEP, array( (string) $state['job_id'], (int) $state['steps'] ) );
		}
	}

	/**
	 * Loopback handler (no login, protected by the job token).
	 *
	 * @return void
	 */
	public static function ajax_continue() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- authenticated by the random job token.
		$job   = isset( $_POST['job'] ) ? sanitize_key( wp_unslash( $_POST['job'] ) ) : '';
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		// phpcs:enable
		$state = Sicherung_Jobs::current();
		if ( ! is_array( $state ) || 'running' !== $state['status'] || empty( $state['cron_token'] )
			|| '' === $token || ! hash_equals( (string) $state['cron_token'], $token ) || $state['job_id'] !== $job ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		self::cron_step();
		wp_die( '', '', array( 'response' => 200 ) );
	}

	/**
	 * Deactivation: remove all events.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::HOOK_BACKUP );
		wp_unschedule_hook( self::HOOK_STEP );
	}
}
