<?php
/**
 * Admin page (Werkzeuge > Sicherung), AJAX endpoints and downloads.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
class Sicherung_Admin {

	const CAP   = 'manage_options';
	const NONCE = 'sicherung_ajax';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( 'Sicherung_Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_sicherung_download', array( __CLASS__, 'download' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SICHERUNG_FILE ), array( __CLASS__, 'action_links' ) );
		foreach ( array( 'start', 'step', 'status', 'cancel', 'delete', 'installer', 'key', 'restore' ) as $a ) {
			add_action( 'wp_ajax_sicherung_' . $a, array( __CLASS__, 'ajax_' . $a ) );
		}
	}

	/**
	 * Adds the menu entry.
	 *
	 * @return void
	 */
	public static function menu() {
		self::$hook = (string) add_management_page(
			__( 'Sicherung', 'sicherung' ),
			__( 'Sicherung', 'sicherung' ),
			self::CAP,
			'sicherung',
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=sicherung' ) ) . '">' . esc_html__( 'Sicherungen', 'sicherung' ) . '</a>' );
		return $links;
	}

	/**
	 * Scripts and styles for our page only.
	 *
	 * @param string $hook Current page.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'sicherung-admin', plugins_url( 'assets/admin.css', SICHERUNG_FILE ), array(), SICHERUNG_VERSION );
		wp_enqueue_script( 'sicherung-admin', plugins_url( 'assets/admin.js', SICHERUNG_FILE ), array(), SICHERUNG_VERSION, true );
		wp_localize_script(
			'sicherung-admin',
			'SicherungData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'state'   => Sicherung_Jobs::public_state( Sicherung_Jobs::current() ),
				'confirm' => self::confirm_word(),
				'i18n'    => array(
					'running'       => __( 'Läuft …', 'sicherung' ),
					'done'          => __( 'Fertig.', 'sicherung' ),
					'failed'        => __( 'Fehlgeschlagen:', 'sicherung' ),
					'cancelled'     => __( 'Abgebrochen.', 'sicherung' ),
					'retry'         => __( 'Verbindung unterbrochen, neuer Versuch …', 'sicherung' ),
					'giveUp'        => __( 'Der Server antwortet nicht. Sie können den Vorgang fortsetzen oder abbrechen.', 'sicherung' ),
					'busy'          => __( 'Ein Schritt läuft gerade, bitte warten …', 'sicherung' ),
					'confirmDelete' => __( 'Diese Sicherung wirklich löschen?', 'sicherung' ),
					'confirmCancel' => __( 'Vorgang wirklich abbrechen?', 'sicherung' ),
					'keyTitle'      => __( 'Zugangsschlüssel für installer.php:', 'sicherung' ),
					'keyHint'       => __( 'Bitte notieren. Ohne diesen Schlüssel lässt sich der Installer nicht verwenden.', 'sicherung' ),
					'wrongConfirm'  => __( 'Bitte das Bestätigungswort genau eintippen.', 'sicherung' ),
					'restoreDone'   => __( 'Wiederherstellung abgeschlossen. Die Seite wird neu geladen; eventuell müssen Sie sich neu anmelden.', 'sicherung' ),
					'stalled'       => __( 'Dieser Vorgang hat länger keinen Fortschritt gemacht.', 'sicherung' ),
					'copy'          => __( 'Kopieren', 'sicherung' ),
					'copied'        => __( 'Kopiert.', 'sicherung' ),
					'error'         => __( 'Fehler', 'sicherung' ),
				),
			)
		);
	}

	/**
	 * Word that has to be typed to confirm a restore.
	 *
	 * @return string
	 */
	private static function confirm_word() {
		/* translators: word the user has to type to confirm a restore */
		return __( 'WIEDERHERSTELLEN', 'sicherung' );
	}

	/**
	 * Common checks for AJAX requests.
	 *
	 * @return void
	 */
	private static function guard() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'sicherung' ) ), 403 );
		}
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Die Sitzung ist abgelaufen. Bitte die Seite neu laden.', 'sicherung' ) ), 403 );
		}
	}

	/**
	 * Backup id from the request.
	 *
	 * @return string
	 */
	private static function request_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		return Sicherung_Storage::valid_id( $id ) ? $id : '';
	}

	/**
	 * Sends a state or an error.
	 *
	 * @param array|WP_Error $state State.
	 * @return void
	 */
	private static function send_state( $state ) {
		if ( is_wp_error( $state ) ) {
			wp_send_json_error( array( 'message' => $state->get_error_message() ) );
		}
		wp_send_json_success( array( 'state' => Sicherung_Jobs::public_state( $state ) ) );
	}

	/**
	 * AJAX: start a backup.
	 *
	 * @return void
	 */
	public static function ajax_start() {
		self::guard();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'full';
		$state = Sicherung_Jobs::start_backup( $type, 'manual' );
		if ( ! is_wp_error( $state ) ) {
			Sicherung_Scheduler::queue_fallback( $state );
		}
		self::send_state( $state );
	}

	/**
	 * AJAX: run one step.
	 *
	 * @return void
	 */
	public static function ajax_step() {
		self::guard();
		$result = Sicherung_Jobs::run_step();
		if ( is_array( $result['state'] ) ) {
			Sicherung_Scheduler::queue_fallback( $result['state'] );
		}
		wp_send_json_success(
			array(
				'state' => Sicherung_Jobs::public_state( $result['state'] ),
				'busy'  => ! empty( $result['busy'] ),
			)
		);
	}

	/**
	 * AJAX: status only.
	 *
	 * @return void
	 */
	public static function ajax_status() {
		self::guard();
		wp_send_json_success( array( 'state' => Sicherung_Jobs::public_state( Sicherung_Jobs::current() ) ) );
	}

	/**
	 * AJAX: cancel.
	 *
	 * @return void
	 */
	public static function ajax_cancel() {
		self::guard();
		$res = Sicherung_Jobs::cancel();
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_unschedule_hook( Sicherung_Scheduler::HOOK_STEP );
		wp_send_json_success( array( 'state' => Sicherung_Jobs::public_state( Sicherung_Jobs::current() ) ) );
	}

	/**
	 * AJAX: delete a backup.
	 *
	 * @return void
	 */
	public static function ajax_delete() {
		self::guard();
		$id = self::request_id();
		if ( '' === $id || ! Sicherung_Jobs::storage()->delete( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Die Sicherung konnte nicht gelöscht werden.', 'sicherung' ) ) );
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: create an installer for an existing full backup.
	 *
	 * @return void
	 */
	public static function ajax_installer() {
		self::guard();
		$id      = self::request_id();
		$storage = Sicherung_Jobs::storage();
		$meta    = '' !== $id ? $storage->get( $id ) : null;
		if ( ! $meta ) {
			wp_send_json_error( array( 'message' => __( 'Die Sicherung wurde nicht gefunden.', 'sicherung' ) ) );
		}
		try {
			$key = Sicherung_Package::create_installer( $storage, $meta, SICHERUNG_DIR . '/installer/installer-template.php', SICHERUNG_DIR . '/includes/lib' );
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
		wp_send_json_success( array( 'key' => $key ) );
	}

	/**
	 * AJAX: show the access key of a migration package again.
	 *
	 * @return void
	 */
	public static function ajax_key() {
		self::guard();
		$id   = self::request_id();
		$meta = '' !== $id ? Sicherung_Jobs::storage()->get( $id ) : null;
		if ( ! $meta || empty( $meta['key'] ) || empty( $meta['installer'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Für diese Sicherung gibt es keinen Installer.', 'sicherung' ) ) );
		}
		wp_send_json_success( array( 'key' => $meta['key'] ) );
	}

	/**
	 * AJAX: start a restore.
	 *
	 * @return void
	 */
	public static function ajax_restore() {
		self::guard();
		$id = self::request_id();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard().
		$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : '';
		$opts    = array(
			'db'        => ! empty( $_POST['db'] ) && '1' === $_POST['db'],
			'files'     => ! empty( $_POST['files'] ) && '1' === $_POST['files'],
			'wp_config' => ! empty( $_POST['wp_config'] ) && '1' === $_POST['wp_config'],
		);
		// phpcs:enable
		if ( $confirm !== self::confirm_word() ) {
			wp_send_json_error( array( 'message' => __( 'Bitte das Bestätigungswort genau eintippen.', 'sicherung' ) ) );
		}
		$state = Sicherung_Jobs::start_restore( $id, $opts );
		if ( ! is_wp_error( $state ) ) {
			Sicherung_Scheduler::queue_fallback( $state );
		}
		self::send_state( $state );
	}

	/**
	 * Streams a backup file after capability and nonce checks.
	 *
	 * @return void
	 */
	public static function download() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'sicherung' ), '', array( 'response' => 403 ) );
		}
		$id   = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
		$kind = ( isset( $_GET['file'] ) && 'installer' === $_GET['file'] ) ? 'installer' : 'archive';
		check_admin_referer( 'sicherung_download_' . $id );
		$storage = Sicherung_Jobs::storage();
		$meta    = Sicherung_Storage::valid_id( $id ) ? $storage->get( $id ) : null;
		if ( ! $meta ) {
			wp_die( esc_html__( 'Die Sicherung wurde nicht gefunden.', 'sicherung' ), '', array( 'response' => 404 ) );
		}
		if ( 'installer' === $kind ) {
			$path = $storage->path( $id . '-installer.php' );
			$name = 'installer.php';
			$type = 'application/octet-stream';
		} else {
			$path = $storage->path( $id . '.zip' );
			$name = $id . '.zip';
			$type = 'application/zip';
		}
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			wp_die( esc_html__( 'Die Datei wurde nicht gefunden.', 'sicherung' ), '', array( 'response' => 404 ) );
		}
		self::stream( $path, $name, $type );
	}

	/**
	 * Sends a file to the browser in chunks.
	 *
	 * @param string $path File.
	 * @param string $name Download name.
	 * @param string $type Content type.
	 * @return void
	 */
	private static function stream( $path, $name, $type ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', "\r", "\n" ), '', $name ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Transfer-Encoding: binary' );
		$fh = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( $fh ) {
			while ( ! feof( $fh ) ) {
				echo fread( $fh, 1048576 ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.WP.AlternativeFunctions
				flush();
			}
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		exit;
	}

	/**
	 * Download link with nonce.
	 *
	 * @param string $id   Backup id.
	 * @param string $kind archive or installer.
	 * @return string
	 */
	private static function download_url( $id, $kind ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'sicherung_download',
					'id'     => $id,
					'file'   => $kind,
				),
				admin_url( 'admin-post.php' )
			),
			'sicherung_download_' . $id
		);
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'sicherung' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects the tab.
		$tab = isset( $_GET['tab'] ) && 'einstellungen' === $_GET['tab'] ? 'einstellungen' : 'sicherungen';
		$url = admin_url( 'tools.php?page=sicherung' );
		echo '<div class="wrap sicherung-wrap">';
		echo '<h1>' . esc_html__( 'Sicherung', 'sicherung' ) . '</h1>';
		echo '<nav class="nav-tab-wrapper">';
		echo '<a href="' . esc_url( $url ) . '" class="nav-tab' . ( 'sicherungen' === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'Sicherungen', 'sicherung' ) . '</a>';
		echo '<a href="' . esc_url( add_query_arg( 'tab', 'einstellungen', $url ) ) . '" class="nav-tab' . ( 'einstellungen' === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'Zeitplan & Einstellungen', 'sicherung' ) . '</a>';
		echo '</nav>';
		if ( 'einstellungen' === $tab ) {
			self::settings_tab();
		} else {
			self::backups_tab();
		}
		echo '</div>';
	}

	/**
	 * Environment warnings.
	 *
	 * @return string[]
	 */
	private static function warnings() {
		$w = array();
		if ( ! Sicherung_Archiver::available() ) {
			$w[] = __( 'Die PHP-Erweiterungen zip (ZipArchive) und zlib werden benötigt. Ohne sie können keine Sicherungen erstellt werden.', 'sicherung' );
		}
		if ( is_multisite() ) {
			$w[] = __( 'Multisite-Netzwerke werden nur gesichert; Wiederherstellung und Umzug sind dafür nicht freigegeben.', 'sicherung' );
		}
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			$w[] = __( 'WP-Cron ist abgeschaltet (DISABLE_WP_CRON). Geplante Sicherungen laufen nur, wenn der Hoster wp-cron.php regelmäßig aufruft.', 'sicherung' );
		}
		return $w;
	}

	/**
	 * Tab with the backup list and actions.
	 *
	 * @return void
	 */
	private static function backups_tab() {
		$storage  = Sicherung_Jobs::storage();
		$backups  = $storage->all();
		$settings = Sicherung_Settings::get();
		$next     = wp_next_scheduled( Sicherung_Scheduler::HOOK_BACKUP );
		$free     = $storage->free_space();
		foreach ( self::warnings() as $w ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $w ) . '</p></div>';
		}
		?>
		<div class="sicherung-grid">
			<div class="sicherung-card sicherung-actions">
				<h2><?php esc_html_e( 'Neue Sicherung', 'sicherung' ); ?></h2>
				<p><?php esc_html_e( 'Die Sicherung läuft in kleinen Schritten. Bitte diese Seite offen lassen, bis sie fertig ist.', 'sicherung' ); ?></p>
				<p class="sicherung-buttons">
					<button type="button" class="button button-primary button-hero" data-sicherung-start="full"><?php esc_html_e( 'Sicherung erstellen', 'sicherung' ); ?></button>
					<button type="button" class="button button-hero" data-sicherung-start="db"><?php esc_html_e( 'Nur Datenbank', 'sicherung' ); ?></button>
					<button type="button" class="button button-hero" data-sicherung-start="package"><?php esc_html_e( 'Umzugspaket erstellen', 'sicherung' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Umzugspaket = vollständige Sicherung plus installer.php für den neuen Server.', 'sicherung' ); ?></p>
			</div>
			<div class="sicherung-card sicherung-info">
				<h2><?php esc_html_e( 'Überblick', 'sicherung' ); ?></h2>
				<table class="sicherung-facts">
					<tr><th><?php esc_html_e( 'Gespeicherte Sicherungen', 'sicherung' ); ?></th><td><?php echo esc_html( (string) count( $backups ) ); ?> <?php echo $settings['keep'] > 0 ? esc_html( sprintf( /* translators: %d: number of backups kept */ __( '(die letzten %d werden behalten)', 'sicherung' ), (int) $settings['keep'] ) ) : esc_html__( '(alle werden behalten)', 'sicherung' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Nächste geplante Sicherung', 'sicherung' ); ?></th><td><?php echo $next ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) : esc_html__( 'keine', 'sicherung' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Speicherort', 'sicherung' ); ?></th><td><code><?php echo esc_html( basename( WP_CONTENT_DIR ) . '/sicherung-' . str_repeat( '•', 6 ) ); ?></code> <?php esc_html_e( '(Ordnername zufällig und hier verborgen; geschützt, kein direkter Zugriff über das Web)', 'sicherung' ); ?></td></tr>
					<?php if ( null !== $free ) : ?>
					<tr><th><?php esc_html_e( 'Freier Speicher', 'sicherung' ); ?></th><td><?php echo esc_html( Sicherung_Util::format_bytes( $free ) ); ?></td></tr>
					<?php endif; ?>
				</table>
			</div>
		</div>

		<div class="sicherung-card sicherung-progress" id="sicherung-progress" hidden>
			<h2 id="sicherung-progress-title"><?php esc_html_e( 'Vorgang läuft', 'sicherung' ); ?></h2>
			<div class="sicherung-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="sicherung-bar-fill" id="sicherung-bar"></div></div>
			<p class="sicherung-status" id="sicherung-status" aria-live="polite"></p>
			<div id="sicherung-key" class="sicherung-key" hidden></div>
			<details><summary><?php esc_html_e( 'Protokoll', 'sicherung' ); ?></summary><pre id="sicherung-log"></pre></details>
			<p>
				<button type="button" class="button" id="sicherung-resume" hidden><?php esc_html_e( 'Fortsetzen', 'sicherung' ); ?></button>
				<button type="button" class="button" id="sicherung-cancel"><?php esc_html_e( 'Abbrechen', 'sicherung' ); ?></button>
				<button type="button" class="button button-primary" id="sicherung-reload" hidden><?php esc_html_e( 'Liste aktualisieren', 'sicherung' ); ?></button>
			</p>
		</div>

		<h2><?php esc_html_e( 'Vorhandene Sicherungen', 'sicherung' ); ?></h2>
		<?php if ( empty( $backups ) ) : ?>
			<p><?php esc_html_e( 'Noch keine Sicherungen vorhanden.', 'sicherung' ); ?></p>
		<?php else : ?>
		<table class="widefat striped sicherung-list">
			<thead><tr>
				<th><?php esc_html_e( 'Datum', 'sicherung' ); ?></th>
				<th><?php esc_html_e( 'Inhalt', 'sicherung' ); ?></th>
				<th><?php esc_html_e( 'Größe', 'sicherung' ); ?></th>
				<th><?php esc_html_e( 'Art', 'sicherung' ); ?></th>
				<th><?php esc_html_e( 'Aktionen', 'sicherung' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $backups as $b ) : ?>
				<?php
				$full    = ! empty( $b['components']['db'] ) && ! empty( $b['components']['files'] );
				$content = $full ? __( 'Dateien + Datenbank', 'sicherung' ) : ( ! empty( $b['components']['db'] ) ? __( 'Nur Datenbank', 'sicherung' ) : __( 'Nur Dateien', 'sicherung' ) );
				$origin  = ( 'scheduled' === $b['origin'] ) ? __( 'geplant', 'sicherung' ) : __( 'manuell', 'sicherung' );
				if ( ! empty( $b['installer'] ) ) {
					$origin .= ' · ' . __( 'Umzugspaket', 'sicherung' );
				}
				?>
				<tr data-id="<?php echo esc_attr( $b['id'] ); ?>">
					<td><strong><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $b['created'] ) ); ?></strong><br><small class="sicherung-id"><?php echo esc_html( $b['id'] ); ?></small></td>
					<td><?php echo esc_html( $content ); ?><?php if ( ! empty( $b['files'] ) ) : ?><br><small><?php echo esc_html( sprintf( /* translators: 1: files, 2: tables */ __( '%1$s Dateien, %2$s Tabellen', 'sicherung' ), number_format_i18n( (int) $b['files'] ), number_format_i18n( (int) $b['tables'] ) ) ); ?></small><?php endif; ?></td>
					<td><?php echo esc_html( Sicherung_Util::format_bytes( $b['size'] ) ); ?></td>
					<td><?php echo esc_html( $origin ); ?></td>
					<td class="sicherung-row-actions">
						<a class="button" href="<?php echo esc_url( self::download_url( $b['id'], 'archive' ) ); ?>"><?php esc_html_e( 'Herunterladen', 'sicherung' ); ?></a>
						<?php if ( ! empty( $b['installer'] ) ) : ?>
							<a class="button" href="<?php echo esc_url( self::download_url( $b['id'], 'installer' ) ); ?>"><?php esc_html_e( 'installer.php', 'sicherung' ); ?></a>
							<button type="button" class="button-link" data-sicherung-key="<?php echo esc_attr( $b['id'] ); ?>"><?php esc_html_e( 'Schlüssel anzeigen', 'sicherung' ); ?></button>
						<?php elseif ( $full ) : ?>
							<button type="button" class="button-link" data-sicherung-installer="<?php echo esc_attr( $b['id'] ); ?>"><?php esc_html_e( 'Installer erstellen', 'sicherung' ); ?></button>
						<?php endif; ?>
						<button type="button" class="button-link" data-sicherung-restore="<?php echo esc_attr( $b['id'] ); ?>" data-db="<?php echo empty( $b['components']['db'] ) ? '0' : '1'; ?>" data-files="<?php echo empty( $b['components']['files'] ) ? '0' : '1'; ?>"><?php esc_html_e( 'Wiederherstellen', 'sicherung' ); ?></button>
						<button type="button" class="button-link sicherung-danger" data-sicherung-delete="<?php echo esc_attr( $b['id'] ); ?>"><?php esc_html_e( 'Löschen', 'sicherung' ); ?></button>
						<div class="sicherung-inline-key" hidden></div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>

		<div class="sicherung-modal" id="sicherung-restore" hidden role="dialog" aria-modal="true" aria-labelledby="sicherung-restore-title">
			<div class="sicherung-modal-box">
				<h2 id="sicherung-restore-title"><?php esc_html_e( 'Sicherung wiederherstellen', 'sicherung' ); ?></h2>
				<div class="notice notice-error inline"><p><strong><?php esc_html_e( 'Achtung:', 'sicherung' ); ?></strong> <?php esc_html_e( 'Die aktuellen Inhalte dieser Website werden durch den Stand der Sicherung ersetzt. Alles, was seitdem geändert wurde (Beiträge, Bestellungen, Benutzer, Dateien), geht verloren. Erstellen Sie vorher am besten eine neue Sicherung.', 'sicherung' ); ?></p></div>
				<p><code id="sicherung-restore-id"></code></p>
				<fieldset>
					<label><input type="checkbox" id="sicherung-restore-db" checked> <?php esc_html_e( 'Datenbank wiederherstellen', 'sicherung' ); ?></label><br>
					<label><input type="checkbox" id="sicherung-restore-files" checked> <?php esc_html_e( 'Dateien wiederherstellen', 'sicherung' ); ?></label><br>
					<label><input type="checkbox" id="sicherung-restore-wpconfig"> <?php esc_html_e( 'wp-config.php aus der Sicherung übernehmen (normalerweise nicht nötig)', 'sicherung' ); ?></label>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Dateien, die nach der Sicherung neu hinzugekommen sind, bleiben erhalten. Das Plugin „Sicherung“ selbst wird nicht überschrieben.', 'sicherung' ); ?></p>
				<p>
					<label for="sicherung-restore-confirm">
						<?php
						/* translators: %s: confirmation word */
						echo esc_html( sprintf( __( 'Zum Bestätigen bitte %s eintippen:', 'sicherung' ), self::confirm_word() ) );
						?>
					</label><br>
					<input type="text" id="sicherung-restore-confirm" class="regular-text" autocomplete="off">
				</p>
				<p>
					<button type="button" class="button button-primary sicherung-danger-button" id="sicherung-restore-go" disabled><?php esc_html_e( 'Jetzt wiederherstellen', 'sicherung' ); ?></button>
					<button type="button" class="button" id="sicherung-restore-close"><?php esc_html_e( 'Abbrechen', 'sicherung' ); ?></button>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings tab.
	 *
	 * @return void
	 */
	private static function settings_tab() {
		$s    = Sicherung_Settings::get();
		$name = Sicherung_Settings::OPTION;
		$days = array(
			1 => __( 'Montag', 'sicherung' ),
			2 => __( 'Dienstag', 'sicherung' ),
			3 => __( 'Mittwoch', 'sicherung' ),
			4 => __( 'Donnerstag', 'sicherung' ),
			5 => __( 'Freitag', 'sicherung' ),
			6 => __( 'Samstag', 'sicherung' ),
			7 => __( 'Sonntag', 'sicherung' ),
		);
		foreach ( self::warnings() as $w ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $w ) . '</p></div>';
		}
		?>
		<form method="post" action="options.php" class="sicherung-settings">
			<?php settings_fields( 'sicherung' ); ?>
			<h2><?php esc_html_e( 'Zeitplan', 'sicherung' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sicherung-schedule"><?php esc_html_e( 'Automatische Sicherung', 'sicherung' ); ?></label></th>
					<td>
						<select id="sicherung-schedule" name="<?php echo esc_attr( $name ); ?>[schedule]">
							<option value="off" <?php selected( $s['schedule'], 'off' ); ?>><?php esc_html_e( 'Aus', 'sicherung' ); ?></option>
							<option value="daily" <?php selected( $s['schedule'], 'daily' ); ?>><?php esc_html_e( 'Täglich', 'sicherung' ); ?></option>
							<option value="weekly" <?php selected( $s['schedule'], 'weekly' ); ?>><?php esc_html_e( 'Wöchentlich', 'sicherung' ); ?></option>
						</select>
						<select name="<?php echo esc_attr( $name ); ?>[weekday]" aria-label="<?php esc_attr_e( 'Wochentag', 'sicherung' ); ?>">
							<?php foreach ( $days as $n => $label ) : ?>
								<option value="<?php echo esc_attr( (string) $n ); ?>" <?php selected( (int) $s['weekday'], $n ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<input type="time" name="<?php echo esc_attr( $name ); ?>[time]" value="<?php echo esc_attr( $s['time'] ); ?>" aria-label="<?php esc_attr_e( 'Uhrzeit', 'sicherung' ); ?>">
						<p class="description"><?php esc_html_e( 'Der Wochentag gilt nur für „Wöchentlich“. Die Uhrzeit richtet sich nach der Zeitzone der Website. WP-Cron startet die Sicherung beim ersten Seitenaufruf nach dieser Zeit.', 'sicherung' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sicherung-type"><?php esc_html_e( 'Umfang', 'sicherung' ); ?></label></th>
					<td>
						<select id="sicherung-type" name="<?php echo esc_attr( $name ); ?>[scheduled_type]">
							<option value="full" <?php selected( $s['scheduled_type'], 'full' ); ?>><?php esc_html_e( 'Dateien und Datenbank', 'sicherung' ); ?></option>
							<option value="db" <?php selected( $s['scheduled_type'], 'db' ); ?>><?php esc_html_e( 'Nur Datenbank', 'sicherung' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'E-Mail bei Fehler', 'sicherung' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[mail_on_failure]" value="1" <?php checked( ! empty( $s['mail_on_failure'] ) ); ?>> <?php echo esc_html( sprintf( /* translators: %s: e-mail address */ __( 'Wenn eine geplante Sicherung fehlschlägt, eine E-Mail an %s senden', 'sicherung' ), (string) get_option( 'admin_email' ) ) ); ?></label></td>
				</tr>
			</table>
			<h2><?php esc_html_e( 'Aufbewahrung', 'sicherung' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sicherung-keep"><?php esc_html_e( 'Sicherungen behalten', 'sicherung' ); ?></label></th>
					<td><input type="number" min="0" max="100" id="sicherung-keep" name="<?php echo esc_attr( $name ); ?>[keep]" value="<?php echo esc_attr( (string) $s['keep'] ); ?>" class="small-text"> <span class="description"><?php esc_html_e( 'Ältere werden nach jeder neuen Sicherung gelöscht. 0 = alle behalten.', 'sicherung' ); ?></span></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Beim Löschen des Plugins', 'sicherung' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[delete_on_uninstall]" value="1" <?php checked( ! empty( $s['delete_on_uninstall'] ) ); ?>> <?php esc_html_e( 'alle Sicherungen und den Sicherungsordner entfernen', 'sicherung' ); ?></label></td>
				</tr>
			</table>
			<h2><?php esc_html_e( 'Dateien', 'sicherung' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sicherung-exclusions"><?php esc_html_e( 'Zusätzlich ausschließen', 'sicherung' ); ?></label></th>
					<td>
						<textarea id="sicherung-exclusions" name="<?php echo esc_attr( $name ); ?>[exclusions]" rows="6" class="large-text code" placeholder="wp-content/uploads/videos&#10;*.log"><?php echo esc_textarea( $s['exclusions'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Eine Regel pro Zeile, relativ zum WordPress-Ordner. „*“ steht für beliebige Zeichen innerhalb eines Ordners, „**“ auch über Ordner hinweg. Regeln ohne „/“ gelten für den Namen überall (z. B. *.log).', 'sicherung' ); ?></p>
						<p class="description"><?php esc_html_e( 'Immer ausgeschlossen:', 'sicherung' ); ?> <code><?php echo esc_html( implode( ', ', array_slice( Sicherung_Exclusions::defaults(), 0, 8 ) ) ); ?></code> …</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sicherung-maxfile"><?php esc_html_e( 'Große Dateien überspringen', 'sicherung' ); ?></label></th>
					<td><input type="number" min="0" id="sicherung-maxfile" name="<?php echo esc_attr( $name ); ?>[max_file_mb]" value="<?php echo esc_attr( (string) $s['max_file_mb'] ); ?>" class="small-text"> MB <span class="description"><?php esc_html_e( '0 = keine Grenze', 'sicherung' ); ?></span></td>
				</tr>
				<tr>
					<th scope="row"><label for="sicherung-step"><?php esc_html_e( 'Dauer eines Schritts', 'sicherung' ); ?></label></th>
					<td><input type="number" min="0" max="120" id="sicherung-step" name="<?php echo esc_attr( $name ); ?>[step_seconds]" value="<?php echo esc_attr( (string) $s['step_seconds'] ); ?>" class="small-text"> <?php esc_html_e( 'Sekunden', 'sicherung' ); ?> <span class="description"><?php echo esc_html( sprintf( /* translators: %d: PHP time limit in seconds */ __( '0 = automatisch (PHP-Zeitlimit hier: %d s)', 'sicherung' ), (int) ini_get( 'max_execution_time' ) ) ); ?></span></td>
				</tr>
			</table>
			<?php submit_button( __( 'Einstellungen speichern', 'sicherung' ) ); ?>
		</form>
		<?php
	}
}
