<?php
/**
 * Cyberversicherungs-Check (Block meit/cyber-check).
 *
 * Bevor eine Cyberversicherung abgeschlossen wird, fragen Versicherer in einem Risiko-Fragebogen nach
 * den Schutzmaßnahmen im Betrieb. Dieser Check stellt typische Fragen vorab – als Fragebogen mit vier
 * Bereichen und einer Auswertung, die beim Ausfüllen mitläuft. Ausgewertet wird nur im Browser.
 *
 * Rechtliches (Stand Dezember 2026):
 * - § 16 und § 17 VersVG: Wer bei Vertragsabschluss erhebliche Umstände verschweigt oder unrichtig angibt,
 *   riskiert den Rücktritt des Versicherers; ausdrücklich und schriftlich erfragte Umstände gelten im Zweifel
 *   als erheblich. Deshalb gibt es „Weiß nicht“ und den Hinweis, im echten Fragebogen ehrlich zu antworten.
 * - ME-IT vermittelt keine Versicherungen und berät nicht zu Versicherungsprodukten; auf Wunsch wird nur
 *   ein Kontakt genannt (siehe WKO, Tippgeber). Die Fragen sind Beispiele, jeder Versicherer fragt anders.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bereiche und Fragen. „core“ markiert Punkte, nach denen Fragebögen besonders oft fragen.
 *
 * @return array
 */
function meit_cyber_groups() {
	$g = array(
		array(
			'title' => 'Zugänge & Konten',
			'icon'  => 'key',
			'q'     => array(
				array(
					'id'    => 'mfa',
					'short' => 'Zwei-Faktor für E-Mail und Cloud',
					'q'     => 'Ist für E-Mail, Microsoft 365 und andere Cloud-Dienste eine Zwei-Faktor-Anmeldung (MFA) aktiv?',
					'why'   => 'Gestohlene Passwörter sind ein häufiger Einstieg. Mit einem zweiten Faktor reicht das Passwort allein nicht mehr.',
					'rec'   => 'Zwei-Faktor-Anmeldung für alle Konten in E-Mail und Microsoft 365 einschalten.',
					'slug'  => 'windows-server-office-365',
					'core'  => true,
				),
				array(
					'id'    => 'remote',
					'short' => 'Zwei-Faktor für Fernzugang und Admins',
					'q'     => 'Brauchen Fernzugänge (VPN, Fernwartung) und Administrator-Konten ebenfalls einen zweiten Faktor?',
					'why'   => 'Über Fernzugänge und Admin-Konten erreicht ein Angreifer alles auf einmal. Viele Fragebögen fragen das eigens ab.',
					'rec'   => 'VPN, Fernwartung und Admin-Konten zusätzlich mit einem zweiten Faktor absichern.',
					'slug'  => 'securepoint-firewall-it-security',
					'core'  => true,
				),
				array(
					'id'    => 'admin',
					'short' => 'Alltag ohne Adminrechte',
					'q'     => 'Arbeiten alle im Alltag mit persönlichen Konten und ohne Administratorrechte?',
					'why'   => 'Mit Adminrechten darf Schadsoftware alles. Gemeinsame Konten machen unklar, wer was getan hat.',
					'rec'   => 'Persönliche Konten für alle, Adminrechte nur für die Verwaltung und getrennt vom Alltagskonto.',
					'slug'  => 'services',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Datensicherung',
			'icon'  => 'backup',
			'q'     => array(
				array(
					'id'    => 'backup',
					'short' => 'Tägliche, automatische Sicherung',
					'q'     => 'Werden alle wichtigen Daten mindestens täglich automatisch gesichert?',
					'why'   => 'Was seit der letzten Sicherung dazugekommen ist, ist nach einem Angriff verloren, egal, was die Versicherung zahlt.',
					'rec'   => 'Automatische, tägliche Sicherung aller wichtigen Daten einrichten und überwachen.',
					'slug'  => 'cloud-backup-disaster-recovery',
					'core'  => true,
				),
				array(
					'id'    => 'offline',
					'short' => 'Kopie offline oder unveränderbar',
					'q'     => 'Liegt mindestens eine Kopie offline oder ist sie gegen Löschen und Verändern geschützt?',
					'why'   => 'Erpressungstrojaner suchen gezielt nach Sicherungen. Fragebögen wollen deshalb wissen, ob sich das Backup verändern oder vernichten lässt.',
					'rec'   => 'Eine Kopie mit Löschschutz (unveränderbar) in der Cloud oder offline aufbewahren.',
					'slug'  => 'backup-check',
					'core'  => true,
				),
				array(
					'id'    => 'restore',
					'short' => 'Wiederherstellung getestet',
					'q'     => 'Wurde in den letzten 12 Monaten getestet, ob sich die Sicherung wirklich zurückspielen lässt?',
					'why'   => 'Erst das Zurückholen zeigt, ob eine Sicherung taugt und wie lange Sie im Ernstfall stillstehen.',
					'rec'   => 'Wiederherstellung regelmäßig testen und das Ergebnis festhalten.',
					'slug'  => 'backup-check',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Systeme & Schutz',
			'icon'  => 'shield',
			'q'     => array(
				array(
					'id'    => 'updates',
					'short' => 'Updates zeitnah',
					'q'     => 'Werden Sicherheitsupdates für Windows, Server, Firewall und Programme zeitnah eingespielt?',
					'why'   => 'Laut KPMG-Cybersecurity-Studie 2026 war in 40 Prozent der Angriffsfälle ineffektives Patch-Management das Einfallstor. Zeitnahe Updates schließen genau diese Lücken.',
					'rec'   => 'Updates zentral und automatisch einspielen, inklusive Server, Firewall und Fachprogrammen.',
					'slug'  => 'services',
					'core'  => true,
				),
				array(
					'id'    => 'eol',
					'short' => 'Keine Systeme ohne Hersteller-Support',
					'q'     => 'Bekommen alle Systeme noch Sicherheitsupdates vom Hersteller?',
					'why'   => 'Für Systeme ohne Support werden Lücken nicht mehr geschlossen. Ob das bei Ihnen zutrifft, zeigt der Support-Ende-Check in einer Minute.',
					'rec'   => 'Systeme ohne Hersteller-Support ersetzen, aktualisieren oder vom Netz trennen.',
					'slug'  => 'support-ende-check',
					'core'  => false,
				),
				array(
					'id'    => 'edr',
					'short' => 'Virenschutz oder EDR überall',
					'q'     => 'Ist auf allen PCs, Laptops und Servern ein aktueller Virenschutz oder Endpoint-Schutz (EDR) aktiv?',
					'why'   => 'Ein einziges ungeschütztes Gerät reicht als Einstieg. EDR erkennt Angriffe auch am Verhalten, nicht nur an bekannten Signaturen.',
					'rec'   => 'Auf allen Geräten einen zentral verwalteten Schutz einsetzen, am besten EDR.',
					'slug'  => 'edr-mdr-soc',
					'core'  => true,
				),
				array(
					'id'    => 'firewall',
					'short' => 'Gewartete Firewall',
					'q'     => 'Schützt eine gewartete Firewall den Übergang ins Internet, nicht nur der Router vom Provider?',
					'why'   => 'Eine Firmen-Firewall filtert Schadsoftware, trennt Netzbereiche und meldet Auffälliges.',
					'rec'   => 'Eine gewartete Firewall mit Virenfilter und getrennten Netzbereichen einsetzen.',
					'slug'  => 'securepoint-firewall-it-security',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Menschen & Notfall',
			'icon'  => 'users',
			'q'     => array(
				array(
					'id'    => 'awareness',
					'short' => 'Schulung zu Phishing',
					'q'     => 'Wurden Ihre Mitarbeitenden in den letzten 12 Monaten zu Phishing und Betrugsmaschen geschult?',
					'why'   => 'Gefälschte Rechnungen und angebliche Chef-Mails richten sich an Menschen, nicht an Technik.',
					'rec'   => 'Kurze, regelmäßige Schulungen zu Phishing und Betrugsmaschen mit Beispielen aus Ihrem Alltag.',
					'slug'  => 'phishing-test',
					'core'  => false,
				),
				array(
					'id'    => 'plan',
					'short' => 'Notfallplan',
					'q'     => 'Gibt es einen Notfallplan: wer bei einem Angriff was tut und wen Sie anrufen?',
					'why'   => 'Im Ernstfall zählen Stunden. Mit Plan sind die ersten Schritte klar, und Meldefristen (etwa 72 Stunden nach DSGVO) gehen nicht unter.',
					'rec'   => 'Einen kurzen Notfallplan erstellen: Ansprechpartner, Sofortmaßnahmen, Meldepflichten.',
					'slug'  => 'it-notfall',
					'core'  => false,
				),
			),
		),
	);
	return (array) apply_filters( 'meit_cyber_groups', $g );
}

/**
 * Adresse einer Seite oder leer (bleibt für eigene Erweiterungen; siehe meit_fb_link()).
 *
 * @param string $slug Seitenadresse.
 * @return array{0:string,1:string} URL und Titel.
 */
function meit_cyber_link( $slug ) {
	return meit_fb_link( $slug );
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_cyber_check( $a ) {
	$a       = wp_parse_args(
		$a,
		array(
			'title'   => 'Bereit für den Fragebogen der Versicherung?',
			'intro'   => 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie vor dem Antrag klären sollten.',
			'partner' => true,
			'level'   => 2,
		)
	);
	$contact = meit_fb_link( 'contact' );
	return meit_render_fragebogen(
		array(
			'groups'       => meit_cyber_groups(),
			'title'        => $a['title'],
			'intro'        => $a['intro'],
			'level'        => $a['level'],
			'eyebrow'      => __( 'Cyberversicherungs-Check', 'meit' ),
			'eyebrow_icon' => 'file-check',
			'uid'          => 'meitcyb-',
			'core'         => __( 'oft gefragt', 'meit' ),
			't'            => array(
				'count'     => __( '%1$d von %2$d beantwortet', 'meit' ),
				'countMini' => __( '%1$d/%2$d', 'meit' ),
				'met'       => __( '%1$d von %2$d erfüllt', 'meit' ),
				'more'      => __( 'Mehr zu %s', 'meit' ),
				'core'      => __( 'oft gefragt', 'meit' ),
				'unknown'   => __( 'unklar', 'meit' ),
				'part'      => __( 'teilweise', 'meit' ),
				'no'        => __( 'fehlt', 'meit' ),
				'date'      => __( 'Stand: %s', 'meit' ),
				'label'     => __( '%1$d von %2$d Punkten erfüllt', 'meit' ),
				'mailHead'  => __( 'Ich bereite mich auf eine Cyberversicherung vor. Laut Cyberversicherungs-Check sind diese Punkte offen:', 'meit' ),
				'mailAsk'   => __( 'Sie kennen eine gute Cyberversicherung. Bitte nennen Sie mir den Kontakt. Außerdem möchte ich besprechen, wie wir die IT auf den Fragebogen vorbereiten.', 'meit' ),
				'levels'    => array(
					'start' => array( __( 'Noch keine Antworten', 'meit' ), __( 'Beantworten Sie die Fragen links. Die Auswertung läuft mit.', 'meit' ) ),
					'run'   => array( __( 'Auswertung läuft', 'meit' ), __( 'Die offenen Punkte erscheinen hier, sobald Sie antworten.', 'meit' ) ),
					'good'  => array( __( 'Gut vorbereitet', 'meit' ), __( 'Ihre Antworten decken die Punkte ab, nach denen Versicherer typischerweise fragen. Halten Sie den Stand aktuell und belegbar.', 'meit' ) ),
					'mid'   => array( __( 'Fast bereit', 'meit' ), __( 'Die Grundlagen stehen. Diese Punkte sollten Sie noch schließen oder belegen können:', 'meit' ) ),
					'bad'   => array( __( 'Vor dem Antrag klären', 'meit' ), __( 'Bei Punkten, nach denen Versicherer besonders oft fragen, gibt es Lücken oder Unklarheiten. Klären Sie sie, bevor Sie den Fragebogen ausfüllen:', 'meit' ) ),
				),
			),
			'side'         => $a['partner'] ? meit_fb_side( 'umbrella', __( 'Wir kennen eine gute Cyberversicherung.', 'meit' ), __( 'Fragen Sie nach, wir nennen Ihnen gern den Kontakt.', 'meit' ), $contact[0], __( 'Kontakt erfragen', 'meit' ), 'data-cyb-ask' ) : '',
			'note'         => __( 'Ihre Antworten bleiben in Ihrem Browser, an uns wird nichts übertragen. Die Fragen sind typische Beispiele, jeder Versicherer fragt anders. Im echten Fragebogen gilt: wahrheitsgemäß antworten. Falsche oder fehlende Angaben können den Versicherungsschutz kosten. ME-IT vermittelt keine Versicherungen und berät nicht zu Tarifen.', 'meit' ),
		)
	);
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/cyber-check',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-cyber',
				'attributes'      => array(
					'title'   => array(
						'type'    => 'string',
						'default' => 'Bereit für den Fragebogen der Versicherung?',
					),
					'intro'   => array(
						'type'    => 'string',
						'default' => 'Zwölf Fragen, wie sie Versicherer vor einer Cyberversicherung typischerweise stellen. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie vor dem Antrag klären sollten.',
					),
					'partner' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'level'   => array(
						'type'    => 'number',
						'default' => 2,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_cyber_check',
			)
		);
	}
);
