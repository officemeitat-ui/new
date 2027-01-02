<?php
/**
 * Plugin Name:       Sicherung
 * Description:       Sicherungen (Dateien und Datenbank), Wiederherstellung, Zeitplan und Umzugspakete mit eigenständigem Installer.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Sicherung
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sicherung
 * Domain Path:       /languages
 *
 * @package Sicherung
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SICHERUNG_VERSION', '1.0.0' );
define( 'SICHERUNG_FILE', __FILE__ );
define( 'SICHERUNG_DIR', __DIR__ );

require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-util.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-budget.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-state-store.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-sql.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-sql-reader.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-db.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-dumper.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-importer.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-search-replace.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-db-replacer.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-exclusions.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-scanner.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-archiver.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-extractor.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-storage.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-wpconfig.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-package.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-backup-engine.php';
require_once SICHERUNG_DIR . '/includes/lib/class-sicherung-restore-engine.php';
require_once SICHERUNG_DIR . '/includes/class-sicherung-db-wpdb.php';
require_once SICHERUNG_DIR . '/includes/class-sicherung-settings.php';
require_once SICHERUNG_DIR . '/includes/class-sicherung-jobs.php';
require_once SICHERUNG_DIR . '/includes/class-sicherung-scheduler.php';
require_once SICHERUNG_DIR . '/includes/class-sicherung-admin.php';

add_action( 'plugins_loaded', array( 'Sicherung_Scheduler', 'init' ) );
add_action( 'plugins_loaded', array( 'Sicherung_Admin', 'init' ) );
add_action(
	'init',
	function () {
		load_plugin_textdomain( 'sicherung', false, dirname( plugin_basename( SICHERUNG_FILE ) ) . '/languages' );
	}
);

register_activation_hook( __FILE__, array( 'Sicherung_Jobs', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Sicherung_Scheduler', 'deactivate' ) );
