<?php
/**
 * Uninstall: removes options and scheduled events. Backups are only deleted
 * if this was enabled in the settings.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$sicherung_settings = get_option( 'sicherung_settings', array() );
$sicherung_folder   = get_option( 'sicherung_storage', '' );

wp_clear_scheduled_hook( 'sicherung_scheduled_backup' );
wp_unschedule_hook( 'sicherung_cron_step' );

if ( is_array( $sicherung_settings ) && ! empty( $sicherung_settings['delete_on_uninstall'] )
	&& is_string( $sicherung_folder ) && preg_match( '/^sicherung-[a-z0-9]{12,32}$/', $sicherung_folder ) ) {
	$sicherung_dir = WP_CONTENT_DIR . '/' . $sicherung_folder;
	if ( is_dir( $sicherung_dir ) && is_file( $sicherung_dir . '/.sicherung-storage' ) ) {
		$sicherung_items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $sicherung_dir, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $sicherung_items as $sicherung_item ) {
			if ( $sicherung_item->isDir() && ! $sicherung_item->isLink() ) {
				@rmdir( $sicherung_item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			} else {
				@unlink( $sicherung_item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		@rmdir( $sicherung_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	delete_option( 'sicherung_storage' );
}

delete_option( 'sicherung_settings' );
delete_option( 'sicherung_last' );
