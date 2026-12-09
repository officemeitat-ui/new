<?php
/**
 * Jahres-Check: Erinnerung im Dashboard, Zahlen, Fristen und Rechtsstände zu prüfen.
 *
 * Erscheint
 * - jedes Jahr im Dezember und Jänner, sobald der Stand der Fakten im Theme älter als ein Jahr ist, und
 * - sobald eine Frist vorbei ist, die auf der Website in der Zukunft beschrieben wird („bis 4. Jänner 2027“) –
 *   außer die Seite stellt ihre Texte an dem Tag selbst um (Stichtag-Automatik, inc/stichtag.php).
 * Mit „Erledigt“ wird der Hinweis für alle Administratoren ausgeblendet, bis zum nächsten Termin.
 * Pflege: Konstante MEIT_FACTS_STAND und die Filter `meit_jahrescheck_items` und `meit_jahrescheck_deadlines`.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/** Stand der Zahlen und Fristen in diesem Theme (Jahr-Monat). Bei jedem Faktencheck mit anheben. */
defined( 'MEIT_FACTS_STAND' ) || define( 'MEIT_FACTS_STAND', '2026-12' );

/**
 * Was jedes Jahr zu prüfen ist.
 *
 * @return array Liste aus array( Seiten-Slug oder '', Titel, Was prüfen ).
 */
function meit_jahrescheck_items() {
	return (array) apply_filters(
		'meit_jahrescheck_items',
		array(
			array( 'edr-mdr-soc', __( 'EDR / MDR / SOC – Lagebild', 'meit' ), __( 'Zahlen und Quellen: Gibt es neue Ausgaben der zitierten Berichte? Zahlen, Jahreszahlen und „Stand“ anpassen.', 'meit' ) ),
			array( 'support-ende-check', __( 'Support-Ende-Check', 'meit' ), __( 'Neue Windows-Version, geänderte Support- und ESU-Termine (Microsoft Lifecycle, Windows Release Health), VMware.', 'meit' ) ),
			array( 'nis2-check', __( 'NIS2-Check', 'meit' ), __( 'Fristen, Strafrahmen, neue Verordnungen und Infos der WKO; Texte mit „bis …“ nach Ablauf umformulieren.', 'meit' ) ),
			array( 'website-check', __( 'Website-Check', 'meit' ), __( 'PHP-Versionen und Support-Ende (php.net), Laufzeit von Zertifikaten (CA/Browser-Forum).', 'meit' ) ),
			array( 'e-mail-check', __( 'E-Mail-Check', 'meit' ), __( 'Absender-Regeln von Google und Microsoft, neue Fassungen von SPF, DKIM und DMARC.', 'meit' ) ),
			array( 'backup-check', __( 'Backup-Check', 'meit' ), __( 'Empfehlungen und Aufbewahrungszeiten (z. B. Microsoft 365) noch aktuell?', 'meit' ) ),
			array( 'cyberversicherung', __( 'Cyberversicherung', 'meit' ), __( 'Rechtsstand (VersVG) und Hinweise der WKO.', 'meit' ) ),
			array( 'microsoft-365-check', __( 'Microsoft-365-Check', 'meit' ), __( 'Empfehlungen von Microsoft (Sicherheitsstandards, Admin-Rollen, Weiterleitung, Freigaben) und Fristen für gelöschte Daten noch aktuell?', 'meit' ) ),
			array( 'netzwerk-check', __( 'Netzwerk- & WLAN-Check', 'meit' ), __( 'Empfehlungen des BSI zu Router, WLAN-Verschlüsselung, Gäste-WLAN und Fernzugriff noch aktuell? Links zu den Quellen prüfen.', 'meit' ) ),
			array( '', __( 'Ratgeber-Artikel', 'meit' ), __( 'Artikel mit „Stand: …“ durchgehen – Zahlen, Menüpfade in Microsoft 365 und Links.', 'meit' ) ),
			array( 'impressum', __( 'Impressum und Firmendaten', 'meit' ), __( 'Adresse, Telefon, UID, Gewerbe, Kammer, Behörde – im Customizer unter „ME-IT Firmendaten“.', 'meit' ) ),
		)
	);
}

/**
 * Termine, ab denen Texte auf der Website veraltet klingen (dort in der Zukunft beschrieben).
 *
 * @return array Liste aus array( 'JJJJ-MM-TT', Was passiert ist, Was anpassen, Seiten-Slug ).
 */
function meit_jahrescheck_deadlines() {
	return (array) apply_filters(
		'meit_jahrescheck_deadlines',
		array(
			array( '2027-01-05', __( 'NIS2: Die Registrierungsfrist (4. Jänner 2027) ist vorbei.', 'meit' ), __( 'NIS2-Check, Lexikon und FAQ sprechen noch von „bis 4. Jänner 2027“.', 'meit' ), 'nis2-check' ),
			array( '2027-01-13', __( 'Windows Server 2016 bekommt seit 12. Jänner 2027 keine Sicherheitsupdates mehr.', 'meit' ), __( 'Texte, die das Datum noch als bevorstehend nennen (Leistungsseiten, Lexikon).', 'meit' ), 'support-ende-check' ),
			array( '2027-03-15', __( 'Zertifikate: Seit 15. März 2027 gelten öffentliche SSL-Zertifikate höchstens 100 Tage.', 'meit' ), __( 'Website-Check und Lexikon („ab März 2027“).', 'meit' ), 'website-check' ),
			array( '2027-10-01', __( 'NIS2: Die Frist für die Selbstdeklaration (Ende September 2027) ist vorbei.', 'meit' ), __( 'NIS2-Check und Fristen-Übersicht.', 'meit' ), 'nis2-check' ),
			array( '2027-10-13', __( 'Windows 10: Die Zusatz-Updates (ESU) für Privatgeräte sind am 12. Oktober 2027 ausgelaufen.', 'meit' ), __( 'Support-Ende-Check und Texte zu Windows 10.', 'meit' ), 'support-ende-check' ),
			array( '2028-10-11', __( 'Windows 10 (ESU für Firmen) und Windows 11 26H2 Home/Pro sind am 10. Oktober 2028 ausgelaufen.', 'meit' ), __( 'Support-Ende-Check und alle Texte zu Windows 10.', 'meit' ), 'support-ende-check' ),
		)
	);
}

/**
 * Bestätigungsstand (für die ganze Website).
 *
 * @return array{season:int,deadline:string}
 */
function meit_jahrescheck_ack() {
	$ack = get_option( 'meit_jahrescheck_ack', array() );
	return wp_parse_args(
		is_array( $ack ) ? $ack : array(),
		array(
			'season'   => 0,
			'deadline' => '',
		)
	);
}

/**
 * Was gerade fällig ist.
 *
 * @return array{season:int,yearly:bool,deadlines:array}
 */
function meit_jahrescheck_due() {
	$now    = time();
	$month  = (int) wp_date( 'n', $now );
	$year   = (int) wp_date( 'Y', $now );
	$today  = wp_date( 'Y-m-d', $now );
	$season = 12 === $month ? $year : ( 1 === $month ? $year - 1 : 0 );
	$ack    = meit_jahrescheck_ack();
	$stand  = strtotime( MEIT_FACTS_STAND . '-01' );
	// Im Dezember/Jänner, wenn die Fakten im Theme aus einem früheren Jahr stammen und noch nicht bestätigt.
	$yearly = $season && $season > (int) $ack['season'] && $stand && (int) gmdate( 'Y', $stand ) < $season;

	$deadlines = array();
	foreach ( meit_jahrescheck_deadlines() as $d ) {
		if ( $d[0] <= $today && $d[0] > $ack['deadline'] && strtotime( $d[0] ) > $stand && ! meit_jahrescheck_automatic( $d ) ) {
			$deadlines[] = $d;
		}
	}
	return array(
		'season'    => $season,
		'yearly'    => $yearly,
		'deadlines' => $deadlines,
	);
}

/**
 * Hat sich die betroffene Seite an diesem Tag von selbst umgestellt (Stichtag-Automatik, inc/stichtag.php)?
 * Dann braucht es keine Erinnerung.
 *
 * @param array $deadline Eintrag aus meit_jahrescheck_deadlines().
 * @return bool
 */
function meit_jahrescheck_automatic( $deadline ) {
	if ( empty( $deadline[3] ) || ! function_exists( 'meit_stichtag_plan' ) ) {
		return false;
	}
	$page = get_page_by_path( $deadline[3] );
	$plan = $page ? meit_stichtag_plan() : array();
	return $page && isset( $plan['pages'][ $page->ID ] ) && in_array( $deadline[0], (array) $plan['pages'][ $page->ID ], true );
}

/**
 * Link zu einer Seite (oder leer, wenn es sie nicht gibt).
 *
 * @param string $slug Slug.
 * @return string
 */
function meit_jahrescheck_link( $slug ) {
	if ( ! $slug ) {
		return admin_url( 'edit.php' );
	}
	$page = get_page_by_path( $slug );
	return $page ? get_edit_post_link( $page->ID, 'raw' ) : '';
}

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'appearance_page_meit-import' ), true ) ) {
			return;
		}
		$due = meit_jahrescheck_due();
		if ( ! $due['yearly'] && ! $due['deadlines'] ) {
			return;
		}
		$done = wp_nonce_url( admin_url( 'admin-post.php?action=meit_jahrescheck_done' ), 'meit_jahrescheck_done' );
		$months = array( 1 => 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
		$parts  = array_map( 'intval', explode( '-', MEIT_FACTS_STAND ) );
		$plus   = ( isset( $months[ $parts[1] ] ) ? $months[ $parts[1] ] . ' ' : '' ) . $parts[0];
		?>
		<div class="notice notice-warning meit-jahrescheck">
			<?php if ( $due['yearly'] ) : ?>
				<p><strong><?php esc_html_e( 'Jahres-Check der Website: Zahlen, Fristen und Rechtsstände prüfen', 'meit' ); ?></strong><br>
				<?php
				/* translators: %s: Monat und Jahr */
				printf( esc_html__( 'Die Fakten im ME-IT-Theme haben den Stand %s. Einmal im Jahr lohnt ein Blick, ob Zahlen und Termine noch stimmen – veraltete Angaben kosten Vertrauen.', 'meit' ), esc_html( $plus ) );
				?>
				</p>
				<ul style="list-style:disc;margin-left:1.5em">
					<?php
					foreach ( meit_jahrescheck_items() as $item ) :
						$link = meit_jahrescheck_link( $item[0] );
						?>
						<li><strong><?php echo $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $item[1] ) . '</a>' : esc_html( $item[1] ); ?></strong> – <?php echo esc_html( $item[2] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $due['deadlines'] ) : ?>
				<p><strong><?php esc_html_e( 'Frist vorbei – Texte auf der Website klingen jetzt veraltet:', 'meit' ); ?></strong></p>
				<ul style="list-style:disc;margin-left:1.5em">
					<?php
					foreach ( $due['deadlines'] as $d ) :
						$link = meit_jahrescheck_link( $d[3] );
						?>
						<li><?php echo esc_html( $d[1] ); ?> <?php esc_html_e( 'Anpassen:', 'meit' ); ?> <?php echo $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $d[2] ) . '</a>' : esc_html( $d[2] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p><?php esc_html_e( 'Viele Angaben stecken im Theme selbst (Selbsttests, Fristen-Tabellen). Dann bringt ein Theme-Update den neuen Stand; danach unter „Design → ME-IT Inhalte“ die betroffenen Seiten mit „überschreiben“ neu einrichten.', 'meit' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $done ); ?>"><?php esc_html_e( 'Erledigt – ausblenden', 'meit' ); ?></a></p>
		</div>
		<?php
	}
);

add_action(
	'admin_post_meit_jahrescheck_done',
	function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'meit' ) );
		}
		check_admin_referer( 'meit_jahrescheck_done' );
		$due = meit_jahrescheck_due();
		$ack = meit_jahrescheck_ack();
		if ( $due['yearly'] ) {
			$ack['season'] = $due['season'];
		}
		$ack['deadline'] = wp_date( 'Y-m-d' );
		update_option( 'meit_jahrescheck_ack', $ack, false );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
);
