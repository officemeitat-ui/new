<?php
/**
 * Microsoft-365-Check (Block meit/m365-check).
 *
 * Zwölf Fragen zu den Einstellungen, die jeder Betrieb in Microsoft 365 prüfen sollte – passend zum Artikel
 * „Microsoft 365 absichern“. Aufbau, Stil und Auswertung teilt der Check mit dem Cyberversicherungs-Check
 * (inc/fragebogen.php). Ausgewertet wird nur im Browser.
 *
 * Fakten (Stand Dezember 2026, Quellen auf der Seite /microsoft-365-check/):
 * - Sicherheitsstandards: kostenlos, verlangen MFA, blockieren veraltete Anmeldeverfahren; nicht zusammen
 *   mit bedingtem Zugriff nutzbar. Bedingter Zugriff braucht Microsoft Entra ID P1 (z. B. in Business Premium).
 * - Weniger als fünf globale Administratoren; zwei Notfall-Zugänge, Prüfung mindestens alle 90 Tage.
 * - Externe Weiterleitung: Microsoft empfiehlt, die Einstellung in der Richtlinie für ausgehenden Spam
 *   ausdrücklich zu setzen.
 * - „Jeder“-Links laufen ohne eigene Einstellung nicht ab.
 * - Benutzerzustimmung: empfohlen sind Apps verifizierter Herausgeber mit ausgewählten Berechtigungen.
 * - Fristen: endgültig gelöschte Mails 14 Tage, Dateien in OneDrive und SharePoint 93 Tage (Standard).
 * Bewusst ohne Klickpfade – die Menüs ändert Microsoft laufend.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bereiche und Fragen. „core“ markiert den Grundschutz – Lücken dort stehen in der Auswertung oben.
 * „slug“ verweist auf eine Seite oder mit „post:“ auf einen Ratgeber (optional mit #Anker), „label“ kürzt den Linktext.
 *
 * @return array
 */
function meit_m365_groups() {
	$g = array(
		array(
			'title' => 'Anmeldung',
			'icon'  => 'fingerprint',
			'q'     => array(
				array(
					'id'    => 'mfa',
					'short' => 'Zwei-Faktor für alle Konten',
					'q'     => 'Melden sich alle Benutzer in Microsoft 365 mit einem zweiten Faktor an, ohne Ausnahmen für einzelne Konten?',
					'why'   => 'Ein per Phishing gestohlenes Passwort reicht sonst für Mails, Dateien und Teams. Gerade vergessene Konten wie ein altes Sammelpostfach oder der Zugang einer Aushilfe sind das Einfallstor.',
					'rec'   => 'Zwei-Faktor-Anmeldung für wirklich alle Konten erzwingen, am besten mit der Authenticator-App oder einem Passkey.',
					'slug'  => 'post:zwei-faktor-anmeldung',
					'label' => 'Zwei-Faktor-Anmeldung',
					'core'  => true,
				),
				array(
					'id'    => 'standards',
					'short' => 'Sicherheitsstandards oder bedingter Zugriff',
					'q'     => 'Sind die Sicherheitsstandards (Security Defaults) eingeschaltet oder, etwa mit Business Premium, gleichwertige Regeln für den bedingten Zugriff?',
					'why'   => 'Die kostenlosen Sicherheitsstandards verlangen Zwei-Faktor und blockieren veraltete Anmeldeverfahren, die keinen zweiten Faktor kennen. Bedingter Zugriff braucht Microsoft Entra ID P1. Beides gleichzeitig geht nicht.',
					'rec'   => 'Sicherheitsstandards einschalten oder mit Business Premium Regeln für den bedingten Zugriff einrichten, die mindestens dasselbe abdecken.',
					'slug'  => 'post:microsoft-365-absichern#sicherheitsstandards-oder-bedingter-zugriff',
					'label' => 'Sicherheitsstandards',
					'core'  => true,
				),
				array(
					'id'    => 'offboarding',
					'short' => 'Konten Ausgeschiedener gesperrt',
					'q'     => 'Wird das Konto einer Person, die den Betrieb verlässt, spätestens am letzten Arbeitstag gesperrt?',
					'why'   => 'Ein vergessenes Konto mit gültigem Passwort bleibt ein offener Zugang zu Mails und Dateien, oft monatelang unbemerkt.',
					'rec'   => 'Konten Ausgeschiedener am letzten Tag sperren, die Daten vorher sichern oder übergeben, die Lizenz danach freigeben.',
					'slug'  => 'post:it-offboarding-checkliste',
					'label' => 'IT-Offboarding',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Admin-Konten',
			'icon'  => 'shield',
			'q'     => array(
				array(
					'id'    => 'adminsep',
					'short' => 'Eigene Konten für die Verwaltung',
					'q'     => 'Haben Administratoren ein eigenes Admin-Konto, das nicht für Mails und die tägliche Arbeit verwendet wird?',
					'why'   => 'Wer mit globalen Adminrechten Mails liest, öffnet einen Phishing-Link mit allen Rechten. Ein getrenntes Admin-Konto begrenzt den Schaden.',
					'rec'   => 'Für die Verwaltung eigene Admin-Konten anlegen; die Alltagskonten bekommen keine Adminrechte.',
					'slug'  => 'windows-server-office-365',
					'core'  => true,
				),
				array(
					'id'    => 'fewadmins',
					'short' => 'Weniger als fünf globale Administratoren',
					'q'     => 'Haben weniger als fünf Konten die Rolle „Globaler Administrator“?',
					'why'   => 'Microsoft empfiehlt weniger als fünf globale Administratoren. Jedes weitere Konto mit allen Rechten ist ein weiteres lohnendes Ziel.',
					'rec'   => 'Globale Adminrechte auf wenige Konten beschränken; für einzelne Aufgaben gibt es Rollen mit weniger Rechten.',
					'slug'  => 'post:microsoft-365-absichern#eigene-konten-fur-die-verwaltung',
					'label' => 'Admin-Konten',
					'core'  => false,
				),
				array(
					'id'    => 'notfall',
					'short' => 'Notfallzugang angelegt und getestet',
					'q'     => 'Gibt es einen Notfallzugang, also Admin-Konten nur für den Ernstfall, sicher verwahrt und regelmäßig getestet?',
					'why'   => 'Sperrt eine falsch gesetzte Regel alle Admins aus, kommen Sie nur so wieder hinein. Microsoft empfiehlt zwei solche Konten und eine Prüfung mindestens alle 90 Tage.',
					'rec'   => 'Zwei Notfall-Konten anlegen, sicher verwahren, von Sperrregeln ausnehmen und regelmäßig testen.',
					'slug'  => 'post:microsoft-365-absichern#eigene-konten-fur-die-verwaltung',
					'label' => 'Notfallzugang',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'E-Mail',
			'icon'  => 'mail',
			'q'     => array(
				array(
					'id'    => 'forward',
					'short' => 'Keine Weiterleitung nach außen',
					'q'     => 'Ist die automatische Weiterleitung an externe Adressen ausdrücklich abgeschaltet?',
					'why'   => 'Nach einer Kontoübernahme richten Angreifer gern heimlich eine Weiterleitung ein und lesen wochenlang mit. Microsoft empfiehlt, die Einstellung ausdrücklich zu setzen, statt sie der Automatik zu überlassen.',
					'rec'   => 'Externe Weiterleitung in der Richtlinie für ausgehenden Spam auf „Aus“ stellen und nötige Ausnahmen gezielt freigeben.',
					'slug'  => 'post:microsoft-365-absichern#keine-automatischen-weiterleitungen-nach-ausen',
					'label' => 'Weiterleitungen',
					'core'  => true,
				),
				array(
					'id'    => 'mailauth',
					'short' => 'SPF, DKIM und DMARC',
					'q'     => 'Sind für Ihre Mail-Domain SPF, DKIM und DMARC eingerichtet?',
					'why'   => 'Ohne diese drei Einträge lässt sich Ihre Absenderadresse leichter fälschen, etwa für gefälschte Rechnungen in Ihrem Namen.',
					'rec'   => 'SPF, DKIM und DMARC einrichten; ob alles stimmt, zeigt der E-Mail-Check in Sekunden.',
					'slug'  => 'e-mail-check',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Dateien & Daten',
			'icon'  => 'cloud',
			'q'     => array(
				array(
					'id'    => 'sharing',
					'short' => '„Jeder“-Links eingeschränkt',
					'q'     => 'Sind Freigabe-Links, die jeder öffnen kann („Jeder mit dem Link“), abgeschaltet, oder laufen sie nach einigen Tagen ab?',
					'why'   => 'Solche Links werden weitergeleitet und laufen ohne eigene Einstellung nicht ab. Wer den Link hat, öffnet die Datei ganz ohne Anmeldung.',
					'rec'   => 'Als Standard Links für bestimmte Personen oder den eigenen Betrieb wählen; „Jeder“-Links abschalten oder mit Ablaufdatum versehen.',
					'slug'  => 'post:microsoft-365-absichern#freigabe-links-mit-bedacht',
					'label' => 'Freigabe-Links',
					'core'  => false,
				),
				array(
					'id'    => 'backup',
					'short' => 'Eigene Sicherung von Microsoft 365',
					'q'     => 'Werden Postfächer, OneDrive, SharePoint und Teams zusätzlich gesichert, getrennt von Microsoft 365?',
					'why'   => 'Microsoft hält den Dienst am Laufen. Endgültig gelöschte Mails lassen sich standardmäßig aber nur 14 Tage zurückholen, Dateien in OneDrive und SharePoint 93 Tage.',
					'rec'   => 'Exchange, OneDrive, SharePoint und Teams bei einem zweiten Anbieter sichern, mit eigener Aufbewahrungsdauer.',
					'slug'  => 'post:microsoft-365-backup',
					'label' => 'Microsoft 365 sichern',
					'core'  => true,
				),
			),
		),
		array(
			'title' => 'Kontrolle',
			'icon'  => 'eye',
			'q'     => array(
				array(
					'id'    => 'consent',
					'short' => 'App-Zustimmung eingeschränkt',
					'q'     => 'Ist eingeschränkt, welchen Apps Benutzer selbst Zugriff auf Postfach und Dateien geben dürfen?',
					'why'   => 'Statt nach dem Passwort fragen Angreifer auch nach Zustimmung für eine harmlos klingende App. Dieser Zugriff bleibt auch nach einer Passwortänderung bestehen.',
					'rec'   => 'Zustimmung nur für Apps verifizierter Herausgeber mit wenigen Berechtigungen erlauben, alles andere von der IT freigeben lassen.',
					'slug'  => 'post:microsoft-365-absichern#apps-von-drittanbietern-kontrollieren',
					'label' => 'App-Berechtigungen',
					'core'  => false,
				),
				array(
					'id'    => 'review',
					'short' => 'Secure Score und Anmeldungen im Blick',
					'q'     => 'Sieht jemand regelmäßig in die Sicherheitsbewertung (Microsoft Secure Score) und die Anmeldeprotokolle?',
					'why'   => 'Die Sicherheitsbewertung im Defender-Portal listet fehlende Einstellungen, sortiert nach Wirkung. Anmeldungen aus ungewöhnlichen Ländern fallen nur auf, wenn jemand hinsieht.',
					'rec'   => 'Einmal im Monat Secure Score und Anmeldungen ansehen oder diese Kontrolle Ihrer IT-Betreuung übergeben.',
					'slug'  => 'windows-server-office-365',
					'core'  => false,
				),
			),
		),
	);
	return (array) apply_filters( 'meit_m365_groups', $g );
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_m365_check( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'title' => 'Wie gut ist Ihr Microsoft 365 abgesichert?',
			'intro' => 'Zwölf Fragen zu den Einstellungen, die jeder Betrieb in Microsoft 365 prüfen sollte. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.',
			'guide' => true,
			'level' => 2,
		)
	);
	$guide = $a['guide'] ? meit_fb_link( 'post:microsoft-365-absichern' ) : array( '', '' );
	return meit_render_fragebogen(
		array(
			'groups'       => meit_m365_groups(),
			'title'        => $a['title'],
			'intro'        => $a['intro'],
			'level'        => $a['level'],
			'eyebrow'      => __( 'Microsoft-365-Check', 'meit' ),
			'eyebrow_icon' => 'cloud',
			'uid'          => 'meitm365-',
			'core'         => __( 'Grundschutz', 'meit' ),
			'pf'           => 'm365',
			'class'        => 'meit-cyb--m365',
			't'            => array(
				'count'     => __( '%1$d von %2$d beantwortet', 'meit' ),
				'countMini' => __( '%1$d/%2$d', 'meit' ),
				'met'       => __( '%1$d von %2$d erfüllt', 'meit' ),
				'more'      => __( 'Mehr zu %s', 'meit' ),
				'core'      => __( 'Grundschutz', 'meit' ),
				'unknown'   => __( 'unklar', 'meit' ),
				'part'      => __( 'teilweise', 'meit' ),
				'no'        => __( 'fehlt', 'meit' ),
				'date'      => __( 'Stand: %s', 'meit' ),
				'label'     => __( '%1$d von %2$d Punkten erfüllt', 'meit' ),
				'mailHead'  => __( 'Ich habe den Microsoft-365-Check gemacht. Diese Punkte sind bei uns offen:', 'meit' ),
				'mailAsk'   => __( 'Bitte sehen Sie sich unsere Microsoft-365-Einstellungen an.', 'meit' ),
				'levels'    => array(
					'start' => array( __( 'Noch keine Antworten', 'meit' ), __( 'Beantworten Sie die Fragen links. Die Auswertung läuft mit.', 'meit' ) ),
					'run'   => array( __( 'Auswertung läuft', 'meit' ), __( 'Die offenen Punkte erscheinen hier, sobald Sie antworten.', 'meit' ) ),
					'good'  => array( __( 'Gut eingestellt', 'meit' ), __( 'Ihre Antworten decken die wichtigsten Einstellungen ab. Sehen Sie trotzdem regelmäßig nach, denn Microsoft ändert Standards und Menüs laufend.', 'meit' ) ),
					'mid'   => array( __( 'Grundschutz steht', 'meit' ), __( 'Die wichtigsten Einstellungen passen. Diese Punkte sollten Sie noch angehen:', 'meit' ) ),
					'bad'   => array( __( 'Lücken beim Grundschutz', 'meit' ), __( 'Bei Einstellungen, die zum Grundschutz gehören, gibt es Lücken oder Unklarheiten. Diese Punkte zuerst:', 'meit' ) ),
				),
			),
			'side'         => meit_fb_side( 'book', __( 'Alle Einstellungen erklärt.', 'meit' ), __( 'Was hinter jedem Punkt steckt, steht in unserem Ratgeber.', 'meit' ), $guide[0], __( 'Zum Ratgeber', 'meit' ) ),
			'note'         => __( 'Ihre Antworten bleiben in Ihrem Browser, an uns wird nichts übertragen. Der Check ersetzt keinen Blick in Ihre Microsoft-365-Umgebung: Welche Einstellungen es gibt, hängt von Ihren Lizenzen ab, und Microsoft ändert Standards und Menüs laufend.', 'meit' ),
		)
	);
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/m365-check',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-cyber',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie gut ist Ihr Microsoft 365 abgesichert?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Zwölf Fragen zu den Einstellungen, die jeder Betrieb in Microsoft 365 prüfen sollte. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.',
					),
					'guide' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_m365_check',
			)
		);
	}
);
