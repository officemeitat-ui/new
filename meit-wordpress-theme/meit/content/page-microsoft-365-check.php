<?php
/**
 * Neue Seite: Microsoft-365-Check – zwölf Einstellungen zum Grundschutz im Selbsttest.
 *
 * Fakten und Quellen (Stand Dezember 2026, alle Microsoft Learn):
 * - Sicherheitsstandards kostenlos; verlangen MFA, blockieren veraltete Anmeldeverfahren, schützen
 *   privilegierte Aktionen; nicht zusammen mit bedingtem Zugriff nutzbar. Bedingter Zugriff braucht
 *   Microsoft Entra ID P1 (z. B. in Microsoft 365 Business Premium).
 * - Weniger als fünf globale Administratoren (Best Practices für Entra-Rollen).
 * - Zwei Notfall-Zugänge (reine Cloud-Konten), von blockierenden Regeln ausgenommen, Prüfung mindestens
 *   alle 90 Tage.
 * - Externe Weiterleitung: „Automatisch – systemgesteuert“ entspricht seit 2021 meist „Aus“, in manchen
 *   älteren Umgebungen aber weiter „Ein“; Microsoft empfiehlt, die Einstellung ausdrücklich zu setzen. Weiterleitungen über Power Automate deckt sie nicht ab.
 * - Benutzerzustimmung: empfohlen „Apps verifizierter Herausgeber, ausgewählte Berechtigungen“.
 * - „Jeder“-Links laufen ohne eigene Einstellung nicht ab; ein Ablauf in Tagen lässt sich vorschreiben.
 * - Secure Score im Defender-Portal zeigt empfohlene Maßnahmen.
 * - App-Zustimmung: Passwort zurücksetzen oder MFA wirkt nicht gegen eine erteilte Zustimmung (Microsoft Learn,
 *   unzulässige Zustimmungserteilungen).
 * - MFA-Pflicht für Admin-Portale: Azure-Portal, Entra- und Intune-Admin-Center ab Oktober 2024,
 *   Microsoft-365-Admin-Center ab Februar 2025 (schrittweise je Mandant).
 * - Fristen: endgültig gelöschte Mails 14 Tage (bis 30), OneDrive/SharePoint 93 Tage.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_sources = array(
	array( 'Microsoft Learn: Sicherheitsstandards in Microsoft Entra ID', 'https://learn.microsoft.com/entra/fundamentals/security-defaults' ),
	array( 'Microsoft Learn: Best Practices für Microsoft-Entra-Rollen (weniger als fünf globale Administratoren)', 'https://learn.microsoft.com/entra/identity/role-based-access-control/best-practices' ),
	array( 'Microsoft Learn: Konten für den Notfallzugriff verwalten', 'https://learn.microsoft.com/entra/identity/role-based-access-control/security-emergency-access' ),
	array( 'Microsoft Learn: Automatische externe Weiterleitung steuern', 'https://learn.microsoft.com/defender-office-365/outbound-spam-policies-external-email-forwarding' ),
	array( 'Microsoft Learn: Benutzerzustimmung für Apps konfigurieren', 'https://learn.microsoft.com/entra/identity/enterprise-apps/configure-user-consent' ),
	array( 'Microsoft Learn: Unzulässige Zustimmungserteilungen erkennen und beheben', 'https://learn.microsoft.com/defender-office-365/detect-and-remediate-illicit-consent-grants' ),
	array( 'Microsoft Learn: Best Practices für das Teilen ohne Anmeldung („Jeder“-Links)', 'https://learn.microsoft.com/microsoft-365/solutions/best-practices-anonymous-sharing' ),
	array( 'Microsoft Learn: Microsoft Secure Score', 'https://learn.microsoft.com/defender-xdr/microsoft-secure-score' ),
	array( 'Microsoft Learn: Übersicht über die Sicherheit von Microsoft 365 Business', 'https://learn.microsoft.com/microsoft-365/admin/security-and-compliance/m365b-security-overview' ),
	array( 'Microsoft Learn: Verpflichtende MFA für Azure und die Admin-Portale', 'https://learn.microsoft.com/entra/identity/authentication/concept-mandatory-multifactor-authentication' ),
	array( 'Microsoft Learn: Ordner „Wiederherstellbare Elemente“ in Exchange Online (14 Tage)', 'https://learn.microsoft.com/exchange/security-and-compliance/recoverable-items-folder/recoverable-items-folder' ),
	array( 'Microsoft Learn: Löschen von Daten in SharePoint (93 Tage)', 'https://learn.microsoft.com/sharepoint/sharepoint-data-deletion' ),
	array( 'Microsoft Support: Wiederherstellen gelöschter Dateien oder Ordner in OneDrive (93 Tage bei Geschäftskonten)', 'https://support.microsoft.com/onedrive/restore-deleted-files-or-folders-in-onedrive' ),
);
$meit_source_items = array();
foreach ( $meit_sources as $meit_s ) {
	$meit_source_items[] = $meit_s[0] . ': <a href="' . esc_attr( $meit_s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $meit_s[1] ) ) . '</a>';
}

return array(
	'title'   => 'Microsoft-365-Check',
	'excerpt' => 'Ist Ihr Microsoft 365 richtig eingestellt? Kostenloser Selbsttest mit zwölf Fragen zu Zwei-Faktor-Anmeldung, Admin-Konten, Weiterleitungen, Freigaben und Sicherung, mit Auswertung und Checkliste zum Ausdrucken.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Microsoft 365 · Selbsttest',
		'_meit_hero_title' => 'Microsoft 365: <em>richtig eingestellt?</em>',
		'_meit_hero_lead'  => 'Microsoft 365 ist so sicher, wie es eingestellt ist. Unser Check fragt die zwölf Punkte ab, die jeder Betrieb kennen sollte: von der Zwei-Faktor-Anmeldung bis zur eigenen Sicherung. In drei Minuten wissen Sie, wo Sie stehen.',
		'_meit_cta1_text'  => 'Check starten',
		'_meit_cta1_url'   => '#check',
		'_meit_cta2_text'  => 'Prüfen lassen',
		'_meit_cta2_url'   => meit_c_url( 'contact' ) . '?thema=microsoft',
		'_meit_seo_title'  => 'Microsoft-365-Check: Ist Ihr Tenant sicher eingestellt? | ME-IT',
		'_meit_meta_desc'  => 'Kostenloser Microsoft-365-Check: 12 Fragen zu MFA, Admin-Konten, Weiterleitungen, Freigaben und Backup samt Auswertung und Checkliste. ME-IT, Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Ein sicheres <strong>Microsoft 365</strong> braucht vor allem fünf Dinge: <strong>Zwei-Faktor-Anmeldung für alle Konten</strong>, die eingeschalteten <strong>Sicherheitsstandards</strong> oder gleichwertige Regeln für den bedingten Zugriff, <strong>eigene Konten für die Verwaltung</strong>, keine <strong>automatische Weiterleitung nach außen</strong> und eine <strong>eigene Sicherung</strong> von Postfächern und Dateien. Der Check unten fragt diese und sieben weitere Punkte ab und zeigt, was Sie zuerst angehen sollten.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/m365-check', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Sicherheitsstandards oder bedingter Zugriff?', 'Microsoft bietet zwei Wege, die Zwei-Faktor-Anmeldung und weitere Grundregeln durchzusetzen. Welcher passt, hängt vor allem von Ihrer Lizenz ab.' ),
				meit_b_table(
					array( 'Merkmal', 'Sicherheitsstandards', 'Bedingter Zugriff' ),
					array(
						array( 'Kosten', 'kostenlos, in jedem Microsoft 365 enthalten', 'braucht Microsoft Entra ID P1 (etwa in Microsoft 365 Business Premium)' ),
						array( 'Zwei-Faktor-Anmeldung', 'für alle Benutzer verpflichtend', 'nach eigenen Regeln, zum Beispiel für alle Benutzer und alle Apps' ),
						array( 'Veraltete Anmeldeverfahren', 'blockiert', 'blockiert, wenn eine Regel das vorsieht' ),
						array( 'Feinsteuerung', 'keine: gleiche Regeln für alle', 'etwa nur betreute Geräte oder Anmeldungen aus bestimmten Ländern zulassen' ),
						array( 'Passt für', 'die meisten kleinen Betriebe als solider Grundschutz', 'Betriebe mit mobilen Teams, eigenen Geräten oder höheren Anforderungen' ),
					),
					'Beides gleichzeitig geht nicht: Wer bedingten Zugriff einsetzt, schaltet die Sicherheitsstandards ab und muss deren Schutz mit Regeln für den bedingten Zugriff abbilden. Microsoft stellt dafür auch fertige, von Microsoft verwaltete Regeln bereit.',
					'meit-compare meit-compare--plain',
					''
				),
				meit_b_tip( 'Wenn Sie nur eine Sache umsetzen, dann die Zwei-Faktor-Anmeldung für wirklich alle Konten. Ein einziges vergessenes Konto ohne zweiten Faktor reicht Angreifern als Einstieg.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Was der Check nicht sieht', 'Der Selbsttest fragt Einstellungen ab, die Sie kennen sollten. Drei Dinge lohnen einen zweiten Blick.' ),
				meit_b_grid(
					array(
						meit_b_card( 'mail-check', 'Ihre Mail-Domain', array( 'Ob SPF, DKIM und DMARC wirklich stimmen, zeigt der E-Mail-Check in Sekunden, direkt mit Ihrer Domain.' ), 'Zum E-Mail-Check', meit_c_url( 'e-mail-check' ) ),
						meit_b_card( 'backup', 'Ihre Datensicherung', array( 'Wie gut Ihre Sicherung insgesamt aufgestellt ist (auch außerhalb von Microsoft 365), prüft der Backup-Check nach der 3-2-1-1-0-Regel.' ), 'Zum Backup-Check', meit_c_url( 'backup-check' ) ),
						meit_b_card( 'hook', 'Ihr Team', array( 'Die beste Einstellung hilft wenig, wenn jemand sein Passwort auf einer gefälschten Anmeldeseite eintippt. Der Phishing-Test zeigt die Warnzeichen.' ), 'Zum Phishing-Test', meit_c_url( 'phishing-test' ) ),
					),
					'16rem'
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zum Microsoft-365-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was prüft der Microsoft-365-Check?', 'Zwölf Einstellungen in fünf Bereichen: Anmeldung, Admin-Konten, E-Mail, Dateien und Kontrolle. Fünf davon gehören zum Grundschutz: Zwei-Faktor-Anmeldung für alle, Sicherheitsstandards oder bedingter Zugriff, eigene Admin-Konten, keine Weiterleitung nach außen und eine eigene Sicherung. Lücken dort stehen in der Auswertung ganz oben.' ),
						array( 'Brauchen wir dafür Microsoft 365 Business Premium?', 'Nein. Die Sicherheitsstandards sind kostenlos und schaffen bereits einen guten Grundschutz. Business Premium bringt unter anderem den bedingten Zugriff (über Microsoft Entra ID P1). Das ist sinnvoll, wenn Sie Anmeldungen etwa auf betreute Geräte beschränken wollen.' ),
						array( 'Sind die Sicherheitsstandards bei uns schon eingeschaltet?', 'In neueren Microsoft-365-Umgebungen sind sie oft schon aktiv, verlassen sollten Sie sich darauf aber nicht. Ob sie eingeschaltet sind, sieht Ihr Administrator im Microsoft Entra Admin Center. Wurden sie abgeschaltet, ohne dass Regeln für den bedingten Zugriff ihren Platz eingenommen haben, fehlt der Grundschutz.' ),
						array( 'Verlangt Microsoft nicht ohnehin schon eine Zwei-Faktor-Anmeldung?', 'Nur für die Verwaltung: Für die Anmeldung an den Admin-Portalen (etwa dem Azure-Portal seit Oktober 2024 und dem Microsoft-365-Admin-Center seit Februar 2025) setzt Microsoft die Zwei-Faktor-Anmeldung schrittweise durch. Für das tägliche Arbeiten mit Outlook, Teams oder OneDrive müssen Sie sie selbst einschalten.' ),
						array( 'Was ist ein Notfallzugang?', 'Ein Admin-Konto nur für den Ernstfall, etwa wenn eine falsch gesetzte Regel alle Administratoren aussperrt. Microsoft empfiehlt zwei solche Konten, die nur in der Cloud bestehen, sicher verwahrt und von Sperrregeln ausgenommen sind. Mindestens alle 90 Tage sollte jemand prüfen, ob die Anmeldung noch funktioniert.' ),
						array( 'Microsoft speichert doch alles doppelt. Warum dann eine eigene Sicherung?', 'Weil Microsoft den Dienst absichert, nicht Ihre Daten vor Ihren eigenen Änderungen. Endgültig gelöschte Mails lassen sich standardmäßig 14 Tage zurückholen, Dateien in OneDrive und SharePoint 93 Tage. Was später auffällt oder was ein Angreifer gelöscht hat, ist ohne eigene Sicherung weg.' ),
						array( 'Werden meine Antworten gespeichert?', 'Nein. Der Check läuft vollständig in Ihrem Browser, an uns wird nichts übertragen. Nur wenn Sie „Im Profil merken“ wählen, bleibt das Ergebnis im Sicherheitsprofil (ebenfalls nur in Ihrem Browser).' ),
						array( 'Kann ME-IT die Einstellungen für uns prüfen?', 'Ja. Für Betriebe in Hallein, Salzburg und im Tennengau sehen wir uns Ihre Microsoft-365-Umgebung an, setzen die offenen Punkte um und erklären verständlich, was sich für Ihr Team ändert.' ),
					)
				),
			)
		),
		meit_b_section(
			meit_b_text(
				array(
					meit_b_h( 'Quellen zum Nachlesen', 3 ),
					meit_b_list( $meit_source_items, 'meit-sources', true ),
					meit_b_p( 'Stand: Dezember 2026. Microsoft ändert Standards, Lizenzen und Menüs laufend. Maßgeblich ist der aktuelle Stand in Ihrer Umgebung.', 'meit-cite' ),
				)
			),
			'',
			'',
			'quellen'
		),
		meit_c_tools_row( 'mail,backup,phish', 'Nach dem Check: weiter selbst prüfen', 'mist' ),
		meit_c_related( array( 'windows-server-office-365', 'cloud-backup-disaster-recovery', 'edr-mdr-soc' ) )
	),
);
