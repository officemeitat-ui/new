<?php
/**
 * Support-Ende-Check: Bekommt Ihre Software noch Sicherheitsupdates?
 *
 * Besucher wählen aus, was im Betrieb läuft – Windows, Windows Server, Office, Exchange, SharePoint,
 * SQL Server, VMware – und sehen sofort, ob es dafür noch Sicherheitsupdates gibt: mit Datum,
 * Zeitstrahl, dem nächsten Schritt und Terminen zum Eintragen in den Kalender.
 * Alles läuft im Browser; es wird nichts übertragen oder gespeichert.
 *
 * Daten Stand Dezember 2026, abgeglichen mit Microsoft Lifecycle und Windows Release Health
 * (Windows 11 26H2: Home/Pro 10.10.2028, Enterprise/Education 9.10.2029; Windows 10 ESU für Firmen bis
 * 10.10.2028, für Privatgeräte bis 12.10.2027; Windows Server 2016: 12.1.2027; Exchange 2016/2019:
 * ESU im Oktober 2026 ausgelaufen; SQL Server 2016 und SharePoint 2016/2019: 14.7.2026).
 * VMware ESXi 7 laut Broadcom (2.10.2025); ESXi 8 (11.10.2027) laut Lifecycle-Tabellen – vor Ort prüfen.
 * Pflege: Filter `meit_lifecycle_products`.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Produkte und Gruppen. Datumsangaben im Format JJJJ-MM-TT: `end` = letzter Tag mit Sicherheitsupdates,
 * `esu` = Ende der bezahlten Zusatz-Updates (optional), `rolling` = laufend unterstützt (kein festes Ende).
 *
 * @return array{stand:string,groups:array,items:array}
 */
function meit_lifecycle_data() {
	$win_old   = __( 'Nicht mehr mit dem Internet verbinden. Meist ist ein neues Gerät die günstigste Lösung, betriebsbereit eingerichtet und mit Ihren Programmen.', 'meit' );
	$win11_up  = __( 'Das kostenlose Funktionsupdate auf Version 25H2 oder 26H2 über Windows Update installieren. Daten und Programme bleiben erhalten.', 'meit' );
	$server_go = __( 'Dringend ablösen: auf Windows Server 2025 umziehen (als neuer Server oder als virtuelle Maschine) oder Dienste in Microsoft 365 verlagern.', 'meit' );
	$keep      = __( 'Gut versorgt. Die monatlichen Updates weiter einspielen und das Support-Ende im Kalender vormerken.', 'meit' );
	$office_up = __( 'Auf Microsoft 365 Apps (im Abo) oder Office 2024 umsteigen. Dateien, Vorlagen und Gewohnheiten bleiben.', 'meit' );
	$sql_up    = __( 'Mit dem Hersteller der Branchensoftware klären, welche SQL-Server-Version er unterstützt, und die Datenbank umziehen.', 'meit' );
	$esxi_up   = __( 'Auf eine unterstützte Version aktualisieren oder auf Hyper-V umsteigen. Wir rechnen beides durch.', 'meit' );

	$data = array(
		'stand'  => __( 'Dezember 2026', 'meit' ),
		'groups' => array(
			'windows' => array( __( 'Windows auf PCs und Laptops', 'meit' ), 'laptop' ),
			'server'  => array( __( 'Windows Server', 'meit' ), 'server' ),
			'office'  => array( __( 'Office', 'meit' ), 'file-check' ),
			'apps'    => array( __( 'Exchange, SharePoint und SQL Server', 'meit' ), 'layers' ),
			'virt'    => array( __( 'Virtualisierung', 'meit' ), 'cpu' ),
		),
		'items'  => array(
			/* Windows auf Arbeitsplätzen */
			array(
				'id'    => 'win7',
				'group' => 'windows',
				'name'  => 'Windows 7',
				'end'   => '2020-01-14',
				'next'  => $win_old,
				'link'  => 'hardware-verkauf',
			),
			array(
				'id'    => 'win81',
				'group' => 'windows',
				'name'  => 'Windows 8.1',
				'end'   => '2023-01-10',
				'next'  => $win_old,
				'link'  => 'hardware-verkauf',
			),
			array(
				'id'    => 'win10',
				'group' => 'windows',
				'name'  => 'Windows 10',
				'end'   => '2025-10-14',
				'esu'   => '2028-10-10',
				'note'  => __( 'Die Zusatz-Updates (ESU) kosten für Firmen pro Gerät und Jahr und lassen sich höchstens bis 10. Oktober 2028 verlängern. Für Privatgeräte enden sie am 12. Oktober 2027.', 'meit' ),
				'next'  => __( 'Auf Windows 11 umsteigen. Das Upgrade ist kostenlos, braucht aber TPM 2.0 und einen unterstützten Prozessor. Ältere Geräte ersetzen. ESU überbrückt nur.', 'meit' ),
				'link'  => 'hardware-verkauf',
			),
			array(
				'id'    => 'win11-23h2',
				'group' => 'windows',
				'name'  => 'Windows 11 23H2',
				'sub'   => __( 'Home und Pro', 'meit' ),
				'end'   => '2025-11-11',
				'note'  => __( 'Enterprise und Education: bis 10. November 2026.', 'meit' ),
				'next'  => $win11_up,
			),
			array(
				'id'    => 'win11-24h2',
				'group' => 'windows',
				'name'  => 'Windows 11 24H2',
				'sub'   => __( 'Home und Pro', 'meit' ),
				'end'   => '2026-10-13',
				'note'  => __( 'Enterprise und Education: bis 12. Oktober 2027.', 'meit' ),
				'next'  => $win11_up,
			),
			array(
				'id'    => 'win11-25h2',
				'group' => 'windows',
				'name'  => 'Windows 11 25H2',
				'sub'   => __( 'Home und Pro', 'meit' ),
				'end'   => '2027-10-12',
				'note'  => __( 'Enterprise und Education: bis 10. Oktober 2028.', 'meit' ),
				'next'  => __( 'Rechtzeitig auf die nächste Version wechseln. Windows Update bietet sie kostenlos an.', 'meit' ),
			),
			array(
				'id'    => 'win11-26h2',
				'group' => 'windows',
				'name'  => 'Windows 11 26H2',
				'sub'   => __( 'Home und Pro', 'meit' ),
				'end'   => '2028-10-10',
				'note'  => __( 'Enterprise und Education: bis 9. Oktober 2029.', 'meit' ),
				'next'  => $keep,
			),

			/* Windows Server */
			array(
				'id'    => 'ws2008',
				'group' => 'server',
				'name'  => 'Windows Server 2008',
				'sub'   => __( 'auch 2008 R2', 'meit' ),
				'end'   => '2020-01-14',
				'next'  => $server_go,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'ws2012',
				'group' => 'server',
				'name'  => 'Windows Server 2012',
				'sub'   => __( 'auch 2012 R2', 'meit' ),
				'end'   => '2023-10-10',
				'esu'   => '2026-10-13',
				'next'  => $server_go,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'ws2016',
				'group' => 'server',
				'name'  => 'Windows Server 2016',
				'end'   => '2027-01-12',
				'esu'   => '2030-01-08',
				'note'  => __( 'Microsoft bietet danach bezahlte Zusatz-Updates (ESU) für bis zu drei Jahre an. Das ist eine Überbrückung, keine Dauerlösung.', 'meit' ),
				'next'  => __( 'Jetzt den Umstieg auf Windows Server 2025 planen: Hardware, Lizenzen und Branchensoftware prüfen, dann in einer Randzeit umziehen.', 'meit' ),
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'ws2019',
				'group' => 'server',
				'name'  => 'Windows Server 2019',
				'end'   => '2029-01-09',
				'note'  => __( 'Neue Funktionen gibt es seit 9. Jänner 2024 nicht mehr, Sicherheitsupdates schon.', 'meit' ),
				'next'  => __( 'Den Umstieg rechtzeitig vor 2029 einplanen, am besten zusammen mit der nächsten Hardware-Erneuerung.', 'meit' ),
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'ws2022',
				'group' => 'server',
				'name'  => 'Windows Server 2022',
				'end'   => '2031-10-14',
				'next'  => $keep,
			),
			array(
				'id'    => 'ws2025',
				'group' => 'server',
				'name'  => 'Windows Server 2025',
				'end'   => '2034-11-14',
				'next'  => $keep,
			),

			/* Office */
			array(
				'id'    => 'office2013',
				'group' => 'office',
				'name'  => 'Office 2013',
				'end'   => '2023-04-11',
				'next'  => $office_up,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'office2016',
				'group' => 'office',
				'name'  => 'Office 2016',
				'end'   => '2025-10-14',
				'next'  => $office_up,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'office2019',
				'group' => 'office',
				'name'  => 'Office 2019',
				'end'   => '2025-10-14',
				'next'  => $office_up,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'office2021',
				'group' => 'office',
				'name'  => 'Office 2021',
				'sub'   => __( 'auch LTSC 2021', 'meit' ),
				'end'   => '2026-10-13',
				'next'  => $office_up,
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'office2024',
				'group' => 'office',
				'name'  => 'Office 2024',
				'sub'   => __( 'auch LTSC 2024', 'meit' ),
				'end'   => '2029-10-09',
				'next'  => $keep,
			),
			array(
				'id'      => 'm365apps',
				'group'   => 'office',
				'name'    => 'Microsoft 365 Apps',
				'sub'     => __( 'im Abo', 'meit' ),
				'rolling' => true,
				'note'    => __( 'Bleibt mit dem Abo laufend aktuell. Auf Windows 10 gibt es dafür nur noch bis 10. Oktober 2028 Sicherheitsupdates.', 'meit' ),
				'next'    => __( 'Updates nicht dauerhaft zurückhalten. Unterstützt wird nur eine aktuelle Version.', 'meit' ),
			),

			/* Exchange, SharePoint, SQL Server */
			array(
				'id'    => 'ex2013',
				'group' => 'apps',
				'name'  => 'Exchange Server 2013',
				'end'   => '2023-04-11',
				'next'  => __( 'Postfächer zu Exchange Online (Microsoft 365) umziehen. Ein Mailserver am Internet ohne Updates ist ein bevorzugtes Angriffsziel.', 'meit' ),
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'ex2016',
				'group' => 'apps',
				'name'  => 'Exchange Server 2016',
				'sub'   => __( 'auch 2019', 'meit' ),
				'end'   => '2025-10-14',
				'note'  => __( 'Das bezahlte Zusatzprogramm (ESU) ist im Oktober 2026 ausgelaufen. Seither gibt es gar keine Updates mehr.', 'meit' ),
				'next'  => __( 'Postfächer zu Exchange Online (Microsoft 365) umziehen oder auf Exchange Server SE aktualisieren. Ein Mailserver am Internet ohne Updates ist ein bevorzugtes Angriffsziel.', 'meit' ),
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'      => 'exse',
				'group'   => 'apps',
				'name'    => 'Exchange Server SE',
				'rolling' => true,
				'note'    => __( 'Der Nachfolger von Exchange 2019 wird laufend unterstützt, vorausgesetzt, die Updates werden eingespielt.', 'meit' ),
				'next'    => __( 'Kumulative Updates und Sicherheitsupdates zeitnah einspielen.', 'meit' ),
			),
			array(
				'id'    => 'sp2016',
				'group' => 'apps',
				'name'  => 'SharePoint Server 2016',
				'sub'   => __( 'auch 2019', 'meit' ),
				'end'   => '2026-07-14',
				'next'  => __( 'Auf SharePoint in Microsoft 365 umziehen oder, wenn es im Haus bleiben muss, auf SharePoint Server Subscription Edition.', 'meit' ),
				'link'  => 'windows-server-office-365',
			),
			array(
				'id'    => 'sql2012',
				'group' => 'apps',
				'name'  => 'SQL Server 2012',
				'end'   => '2022-07-12',
				'next'  => $sql_up,
			),
			array(
				'id'    => 'sql2014',
				'group' => 'apps',
				'name'  => 'SQL Server 2014',
				'end'   => '2024-07-09',
				'esu'   => '2027-07-12',
				'next'  => $sql_up,
			),
			array(
				'id'    => 'sql2016',
				'group' => 'apps',
				'name'  => 'SQL Server 2016',
				'end'   => '2026-07-14',
				'esu'   => '2029-07-17',
				'note'  => __( 'Bezahlte Zusatz-Updates (ESU) sind für bis zu drei Jahre möglich.', 'meit' ),
				'next'  => $sql_up,
			),
			array(
				'id'    => 'sql2017',
				'group' => 'apps',
				'name'  => 'SQL Server 2017',
				'end'   => '2027-10-12',
				'next'  => $sql_up,
			),
			array(
				'id'    => 'sql2019',
				'group' => 'apps',
				'name'  => 'SQL Server 2019',
				'end'   => '2030-01-08',
				'next'  => $keep,
			),
			array(
				'id'    => 'sql2022',
				'group' => 'apps',
				'name'  => 'SQL Server 2022',
				'end'   => '2033-01-11',
				'next'  => $keep,
			),

			/* Virtualisierung */
			array(
				'id'    => 'esxi6',
				'group' => 'virt',
				'name'  => 'VMware ESXi 6.5',
				'sub'   => __( 'auch 6.7', 'meit' ),
				'end'   => '2022-10-15',
				'next'  => $esxi_up,
				'link'  => 'virtualisierung',
			),
			array(
				'id'    => 'esxi7',
				'group' => 'virt',
				'name'  => 'VMware ESXi 7',
				'end'   => '2025-10-02',
				'next'  => $esxi_up,
				'link'  => 'virtualisierung',
			),
			array(
				'id'    => 'esxi8',
				'group' => 'virt',
				'name'  => 'VMware ESXi 8',
				'end'   => '2027-10-11',
				'next'  => __( 'Rechtzeitig vor Herbst 2027 entscheiden: auf die nächste VMware-Version oder auf Hyper-V.', 'meit' ),
				'link'  => 'virtualisierung',
			),
		),
	);

	/**
	 * Produkte und Termine des Support-Ende-Checks anpassen oder ergänzen.
	 *
	 * @param array $data stand, groups (Schlüssel => [Name, Symbol]), items.
	 */
	$data = (array) apply_filters( 'meit_lifecycle_products', $data );

	// Unvollständige Einträge aussortieren, damit ein Tippfehler im Filter nichts zerschießt.
	$data['items'] = array_values(
		array_filter(
			(array) $data['items'],
			function ( $it ) use ( $data ) {
				if ( empty( $it['id'] ) || empty( $it['name'] ) || empty( $it['group'] ) || ! isset( $data['groups'][ $it['group'] ] ) ) {
					return false;
				}
				return ! empty( $it['rolling'] ) || meit_lifecycle_valid_date( isset( $it['end'] ) ? $it['end'] : '' );
			}
		)
	);
	return $data;
}

/**
 * Ist das ein Datum im Format JJJJ-MM-TT?
 *
 * @param string $d Datum.
 * @return bool
 */
function meit_lifecycle_valid_date( $d ) {
	return is_string( $d ) && (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && checkdate( (int) substr( $d, 5, 2 ), (int) substr( $d, 8, 2 ), (int) substr( $d, 0, 4 ) );
}

/**
 * Datum auf Österreichisch: „12. Jänner 2027“.
 *
 * @param string $d JJJJ-MM-TT.
 * @return string
 */
function meit_lifecycle_date( $d ) {
	if ( ! meit_lifecycle_valid_date( $d ) ) {
		return '';
	}
	$months = array( 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return (int) substr( $d, 8, 2 ) . '. ' . $months[ (int) substr( $d, 5, 2 ) - 1 ] . ' ' . substr( $d, 0, 4 );
}

/**
 * Status eines Produkts zu einem Stichtag.
 *
 * @param array  $it    Produkt.
 * @param string $today JJJJ-MM-TT.
 * @return string bad|esu|soon|ok|live
 */
function meit_lifecycle_status( $it, $today ) {
	if ( ! empty( $it['rolling'] ) ) {
		return 'live';
	}
	if ( $it['end'] < $today ) {
		return ( ! empty( $it['esu'] ) && $it['esu'] >= $today ) ? 'esu' : 'bad';
	}
	$days = ( strtotime( $it['end'] . ' 00:00:00 UTC' ) - strtotime( $today . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS;
	return $days <= 365 ? 'soon' : 'ok';
}

/**
 * Bezeichnungen der Status.
 *
 * @return array
 */
function meit_lifecycle_status_labels() {
	return array(
		'bad'  => __( 'Keine Updates mehr', 'meit' ),
		'esu'  => __( 'Nur mit Zusatzvertrag', 'meit' ),
		'soon' => __( 'Läuft bald aus', 'meit' ),
		'ok'   => __( 'Unterstützt', 'meit' ),
		'live' => __( 'Laufend aktuell', 'meit' ),
	);
}

/**
 * Ausgabe des Blocks „Support-Ende-Check“.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_lifecycle( $a ) {
	$a = wp_parse_args(
		(array) $a,
		array(
			'title'  => 'Bekommt Ihre Software noch Sicherheitsupdates?',
			'intro'  => 'Wählen Sie aus, was in Ihrem Betrieb läuft. Sie sehen sofort, wie lange es noch Updates gibt und was zu tun ist, wenn nicht.',
			'level'  => 2,
			'groups' => '',
			'preset' => '',
			'table'  => true,
			'cta'    => true,
		)
	);
	$tag  = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$uid  = wp_unique_id( 'meitlc-' );
	$data = meit_lifecycle_data();

	// Nur bestimmte Gruppen zeigen (z. B. „server,apps“ auf der Server-Seite).
	$want = array_filter( array_map( 'sanitize_key', explode( ',', (string) $a['groups'] ) ) );
	if ( $want ) {
		$data['groups'] = array_intersect_key( $data['groups'], array_flip( $want ) );
		$data['items']  = array_values(
			array_filter(
				$data['items'],
				function ( $it ) use ( $data ) {
					return isset( $data['groups'][ $it['group'] ] );
				}
			)
		);
	}
	if ( ! $data['items'] ) {
		return '';
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-lifecycle' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	$today  = current_time( 'Y-m-d' );
	$labels = meit_lifecycle_status_labels();
	$icons  = array(
		'bad'  => 'close',
		'esu'  => 'alert',
		'soon' => 'clock',
		'ok'   => 'check',
		'live' => 'refresh',
	);
	$preset = array_filter( array_map( 'sanitize_key', explode( ',', (string) $a['preset'] ) ) );

	// Weiterführende Seiten (nur, wenn es sie gibt).
	$link_names = array(
		'hardware-verkauf'          => __( 'Hardware-Verkauf', 'meit' ),
		'windows-server-office-365' => __( 'Windows Server & Microsoft 365', 'meit' ),
		'virtualisierung'           => __( 'Virtualisierung', 'meit' ),
	);
	$links      = array();
	foreach ( $data['items'] as $it ) {
		if ( ! empty( $it['link'] ) && ! isset( $links[ $it['link'] ] ) && function_exists( 'meit_page_by_slug' ) ) {
			$p = meit_page_by_slug( $it['link'] );
			if ( $p && (int) $p->ID !== (int) get_the_ID() ) {
				$links[ $it['link'] ] = array(
					'url'  => get_permalink( $p ),
					'name' => isset( $link_names[ $it['link'] ] ) ? $link_names[ $it['link'] ] : get_the_title( $p ),
				);
			}
		}
	}

	$contact = '';
	if ( $a['cta'] && function_exists( 'meit_page_by_slug' ) ) {
		$cp = meit_page_by_slug( 'contact' );
		if ( $cp ) {
			$contact = add_query_arg( 'thema', 'microsoft', get_permalink( $cp ) ) . '#anfrage';
		}
	}

	// Daten für das Skript: nur, was es braucht.
	$items = array();
	foreach ( $data['items'] as $it ) {
		$items[] = array_filter(
			array(
				'id'      => (string) $it['id'],
				'group'   => (string) $it['group'],
				'name'    => (string) $it['name'],
				'sub'     => isset( $it['sub'] ) ? (string) $it['sub'] : '',
				'end'     => isset( $it['end'] ) ? (string) $it['end'] : '',
				'esu'     => isset( $it['esu'] ) && meit_lifecycle_valid_date( $it['esu'] ) ? (string) $it['esu'] : '',
				'rolling' => ! empty( $it['rolling'] ),
				'note'    => isset( $it['note'] ) ? (string) $it['note'] : '',
				'next'    => isset( $it['next'] ) ? (string) $it['next'] : '',
				'link'    => ! empty( $it['link'] ) && isset( $links[ $it['link'] ] ) ? (string) $it['link'] : '',
			)
		);
	}
	$txt = array(
		'status'   => $labels,
		'verdict'  => array(
			'bad'  => array( __( 'Handlungsbedarf', 'meit' ), __( 'Für %s gibt es keine Sicherheitsupdates mehr. Neu entdeckte Lücken bleiben dort offen, und genau solche Systeme suchen Angreifer gezielt.', 'meit' ) ),
			'warn' => array( __( 'Bald handeln', 'meit' ), __( 'Noch ist alles versorgt, aber für %s läuft die Zeit ab. Jetzt ist ein guter Moment, den Umstieg in Ruhe zu planen.', 'meit' ) ),
			'ok'   => array( __( 'Alles aktuell', 'meit' ), __( 'Alles, was Sie ausgewählt haben, bekommt noch Sicherheitsupdates. Tragen Sie sich die Termine in den Kalender, dann überrascht Sie kein Support-Ende.', 'meit' ) ),
		),
		/* translators: %d: Anzahl */
		'kicker'   => __( 'Ergebnis für %d Produkte', 'meit' ),
		'kicker1'  => __( 'Ergebnis für 1 Produkt', 'meit' ),
		'counts'   => array(
			'bad'  => __( 'ohne Updates', 'meit' ),
			'warn' => __( 'bald fällig', 'meit' ),
			'ok'   => __( 'versorgt', 'meit' ),
		),
		'and'      => __( 'und', 'meit' ),
		/* translators: %d: Anzahl */
		'yourN'    => __( '%d Ihrer Produkte', 'meit' ),
		'endPast'  => __( 'Support endete am %1$s (vor %2$s).', 'meit' ),
		'endFut'   => __( 'Sicherheitsupdates bis %1$s (noch %2$s).', 'meit' ),
		'endToday' => __( 'Heute, am %s, gibt es die letzten Sicherheitsupdates.', 'meit' ),
		'rolling'  => __( 'Laufend aktuell, solange die Updates eingespielt werden.', 'meit' ),
		'esuFut'   => __( 'Bezahlte Zusatz-Updates (ESU) gibt es noch bis %s.', 'meit' ),
		'esuPast'  => __( 'Auch die bezahlten Zusatz-Updates (ESU) sind am %s ausgelaufen.', 'meit' ),
		'next'     => __( 'Was tun:', 'meit' ),
		'more'     => __( 'Mehr dazu: %s', 'meit' ),
		'today'    => __( 'Heute', 'meit' ),
		'tlLabel'  => __( 'Zeitstrahl: Sicherheitsupdates der ausgewählten Produkte', 'meit' ),
		'tlLive'   => __( 'laufend', 'meit' ),
		'units'    => array(
			'fut'  => array( __( 'Tag', 'meit' ), __( 'Tage', 'meit' ), __( 'Monat', 'meit' ), __( 'Monate', 'meit' ), __( 'Jahr', 'meit' ), __( 'Jahre', 'meit' ) ),
			'past' => array( __( 'Tag', 'meit' ), __( 'Tagen', 'meit' ), __( 'Monat', 'meit' ), __( 'Monaten', 'meit' ), __( 'Jahr', 'meit' ), __( 'Jahren', 'meit' ) ),
		),
		'ics'      => __( 'Termine in den Kalender', 'meit' ),
		'icsNone'  => __( 'Keine künftigen Termine', 'meit' ),
		'icsEnd'   => __( 'Support-Ende: %s', 'meit' ),
		'icsEsu'   => __( 'Ende der Zusatz-Updates (ESU): %s', 'meit' ),
		'icsDesc'  => __( 'Ab heute gibt es für %s keine Sicherheitsupdates mehr.', 'meit' ),
		'icsDescEsu' => __( 'Ab heute gibt es für %s auch keine bezahlten Zusatz-Updates (ESU) mehr.', 'meit' ),
		'icsFrom'  => __( 'Erstellt mit dem Support-Ende-Check von ME-IT', 'meit' ),
		'share'    => __( 'Link zum Ergebnis kopieren', 'meit' ),
		'shared'   => __( 'Link kopiert', 'meit' ),
		'clear'    => __( 'Auswahl löschen', 'meit' ),
		/* translators: %s: Zusammenfassung */
		'live'     => __( 'Ergebnis: %s', 'meit' ),
		'none'     => __( 'Keine Auswahl.', 'meit' ),
		'cta'      => array(
			'bad'  => array( __( 'Umstieg ohne Stillstand planen', 'meit' ), __( 'Wir prüfen Hardware, Lizenzen und Branchensoftware, planen den Wechsel und stellen in einer Randzeit um.', 'meit' ), __( 'Umstieg besprechen', 'meit' ) ),
			'ok'   => array( __( 'Termine im Blick behalten, ohne daran zu denken', 'meit' ), __( 'Mit einem Wartungsvertrag kümmern wir uns um Updates und melden uns rechtzeitig vor jedem Support-Ende.', 'meit' ), __( 'Wartung anfragen', 'meit' ) ),
		),
		'contact'  => $contact,
		'host'     => wp_parse_url( home_url(), PHP_URL_HOST ),
	);

	ob_start();
	?>
	<div class="meit-lc__head">
		<p class="meit-lc__eyebrow"><?php echo meit_icon( 'calendar-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Support-Ende-Check', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-lc__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-lc__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<div class="meit-lc__pick" data-lc-pick hidden>
		<div class="meit-lc__groups">
			<?php foreach ( $data['groups'] as $gkey => $g ) : ?>
				<?php
				$opts = array_filter(
					$data['items'],
					function ( $it ) use ( $gkey ) {
						return $it['group'] === $gkey;
					}
				);
				if ( ! $opts ) {
					continue;
				}
				?>
				<fieldset class="meit-lc__group">
					<legend><?php echo meit_icon( $g[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $g[0] ); ?></legend>
					<div class="meit-lc__opts">
						<?php foreach ( $opts as $it ) : ?>
							<label class="meit-lc__opt">
								<input type="checkbox" value="<?php echo esc_attr( $it['id'] ); ?>" data-lc-opt<?php checked( in_array( $it['id'], $preset, true ) ); ?>>
								<span class="meit-lc__opt-box" aria-hidden="true"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span class="meit-lc__opt-name"><?php echo esc_html( $it['name'] ); ?><?php if ( ! empty( $it['sub'] ) ) : ?> <small><?php echo esc_html( $it['sub'] ); ?></small><?php endif; ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
		</div>
		<p class="meit-lc__tip"><?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php echo wp_kses( __( '<strong>Version herausfinden:</strong> Windows-Taste + R drücken, <kbd>winver</kbd> eingeben, Enter. In Word oder Excel: Datei → Konto → „Info zu Word“.', 'meit' ), array( 'strong' => array(), 'kbd' => array() ) ); ?></span></p>
	</div>

	<p class="screen-reader-text" role="status" aria-live="polite" data-lc-live></p>
	<div class="meit-lc__out" id="<?php echo esc_attr( $uid ); ?>-out" data-lc-out hidden></div>

	<?php if ( $a['table'] ) : ?>
		<details class="meit-lc__all" data-lc-all>
			<summary>
				<?php esc_html_e( 'Alle Termine auf einen Blick', 'meit' ); ?>
				<span>
				<?php
				/* translators: 1: Anzahl, 2: Monat und Jahr */
				echo esc_html( sprintf( __( '%1$d Produkte · Stand %2$s', 'meit' ), count( $data['items'] ), $data['stand'] ) );
				?>
				</span>
			</summary>
			<div class="meit-lc__table-wrap">
				<?php /* Rollen: Am Handy werden die Zeilen zu Karten (display: grid), die Rollen erhalten die Tabellen-Bedeutung für Screenreader. */ ?>
				<table class="meit-lc__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th scope="col" role="columnheader"><?php esc_html_e( 'Produkt', 'meit' ); ?></th>
							<th scope="col" role="columnheader"><?php esc_html_e( 'Sicherheitsupdates bis', 'meit' ); ?></th>
							<th scope="col" role="columnheader"><?php esc_html_e( 'Status', 'meit' ); ?></th>
						</tr>
					</thead>
					<?php foreach ( $data['groups'] as $gkey => $g ) : ?>
						<tbody role="rowgroup">
							<tr class="meit-lc__table-group" role="row"><th scope="rowgroup" colspan="3" role="rowheader"><?php echo esc_html( $g[0] ); ?></th></tr>
							<?php
							foreach ( $data['items'] as $it ) :
								if ( $it['group'] !== $gkey ) {
									continue;
								}
								$st = meit_lifecycle_status( $it, $today );
								?>
								<tr data-lc-row="<?php echo esc_attr( $it['id'] ); ?>" role="row">
									<th scope="row" role="rowheader"><?php echo esc_html( $it['name'] ); ?><?php if ( ! empty( $it['sub'] ) ) : ?> <small><?php echo esc_html( $it['sub'] ); ?></small><?php endif; ?></th>
									<td role="cell" data-label="<?php esc_attr_e( 'Updates bis', 'meit' ); ?>">
										<?php if ( ! empty( $it['rolling'] ) ) : ?>
											<?php esc_html_e( 'laufend', 'meit' ); ?>
										<?php else : ?>
											<time datetime="<?php echo esc_attr( $it['end'] ); ?>"><?php echo esc_html( meit_lifecycle_date( $it['end'] ) ); ?></time>
											<?php if ( ! empty( $it['esu'] ) ) : ?>
												<small>
												<?php
												/* translators: %s: Datum */
												echo esc_html( sprintf( __( 'mit ESU bis %s', 'meit' ), meit_lifecycle_date( $it['esu'] ) ) );
												?>
												</small>
											<?php endif; ?>
										<?php endif; ?>
									</td>
									<td role="cell"><span class="meit-lc__badge is-<?php echo esc_attr( $st ); ?>" data-lc-badge><?php echo meit_icon( $icons[ $st ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $labels[ $st ] ); ?></span></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					<?php endforeach; ?>
				</table>
			</div>
			<p class="meit-lc__source"><?php esc_html_e( 'Quellen: Microsoft Lifecycle und Windows Release Health, für VMware Broadcom. Alle Angaben ohne Gewähr. Maßgeblich sind die Seiten der Hersteller. Bei Windows 11 gelten die Termine für Home und Pro; Enterprise und Education laufen ein Jahr länger.', 'meit' ); ?></p>
		</details>
	<?php endif; ?>

	<p class="meit-lc__note"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Die Auswahl bleibt in Ihrem Browser. Es wird nichts an uns übertragen.', 'meit' ); ?></span></p>
	<?php
	$html  = ob_get_clean();
	$json  = wp_json_encode(
		array(
			'items'  => $items,
			'groups' => array_map(
				function ( $g ) {
					return $g[0];
				},
				$data['groups']
			),
			'icons'  => array_map( 'meit_icon', $icons ),
			'links'  => $links,
			'txt'    => $txt,
			'arrow'  => meit_icon( 'arrow-right', 'btn-arrow' ),
			'cal'    => meit_icon( 'calendar-check' ),
			'copy'   => meit_icon( 'copy' ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
	);
	$html .= '<script type="application/json" data-lc-data>' . $json . '</script>';

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-lc' ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-lc"';
	}
	return '<div ' . $attrs . ' data-meit-lifecycle data-lc-uid="' . esc_attr( $uid ) . '">' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-lifecycle',
			MEIT_URI . '/assets/js/lifecycle.js',
			array(),
			meit_asset_version( 'assets/js/lifecycle.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/lifecycle',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title'  => array(
						'type'    => 'string',
						'default' => 'Bekommt Ihre Software noch Sicherheitsupdates?',
					),
					'intro'  => array(
						'type'    => 'string',
						'default' => 'Wählen Sie aus, was in Ihrem Betrieb läuft. Sie sehen sofort, wie lange es noch Updates gibt und was zu tun ist, wenn nicht.',
					),
					'level'  => array(
						'type'    => 'number',
						'default' => 2,
					),
					'groups' => array(
						'type'    => 'string',
						'default' => '',
					),
					'preset' => array(
						'type'    => 'string',
						'default' => '',
					),
					'table'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'cta'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_lifecycle',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/lifecycle';
		return $blocks;
	}
);
