<?php
/**
 * Neue Seite: Support-Ende-Check (Windows, Windows Server, Office, Exchange, SQL Server, VMware).
 *
 * Fakten Stand Dezember 2026, abgeglichen mit Microsoft Lifecycle und Windows Release Health:
 * Windows 10 Support-Ende 14.10.2025, ESU für Firmen jahresweise bis 10.10.2028 (Preis verdoppelt sich
 * jedes Jahr), für Privatgeräte bis 12.10.2027; Windows Server 2016 bis 12.1.2027, danach bis zu drei
 * Jahre ESU; Office 2016/2019 bis 14.10.2025, Office 2021 bis 13.10.2026; Exchange 2016/2019 ESU im
 * Oktober 2026 ausgelaufen; Windows 11: Home/Pro 24 Monate pro Version, Enterprise/Education 36 Monate.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Support-Ende-Check',
	'excerpt' => 'Kostenloser Support-Ende-Check: Bekommen Windows, Windows Server, Office, Exchange und SQL Server in Ihrem Betrieb noch Sicherheitsupdates? Alle Termine auf einen Blick – mit Kalender-Erinnerung und dem nächsten Schritt.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · Windows, Server, Office',
		'_meit_hero_title' => 'Support-Ende-Check: <em>Bekommt Ihre Software noch Updates?</em>',
		'_meit_hero_lead'  => 'Windows 10, Server 2016, Office 2019: Wählen Sie aus, was bei Ihnen läuft, und sehen Sie sofort, bis wann es Sicherheitsupdates gibt. Mit Zeitstrahl, Terminen für den Kalender und dem passenden nächsten Schritt.',
		'_meit_cta1_text'  => 'Jetzt prüfen',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'Support-Ende: Windows 10, Server 2016 & Office prüfen | ME-IT',
		'_meit_meta_desc'  => 'Bis wann gibt es Updates für Windows 10, Windows Server 2016, Office 2019 oder Exchange? Kostenloser Support-Ende-Check mit allen Terminen – ME-IT, Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>Support-Ende-Check</strong> zeigt, ob die Software in Ihrem Betrieb noch Sicherheitsupdates bekommt. Die wichtigsten Termine: <strong>Windows 10</strong> bekommt seit 14. Oktober 2025 nur noch Zusatz-Updates (ESU): für Firmen gegen Bezahlung und höchstens bis 10. Oktober 2028, für Privatgeräte längstens bis 12. Oktober 2027. ' . meit_b_wechsel( '2027-01-12', 'Für <strong>Windows Server 2016</strong> gibt es Sicherheitsupdates bis 12. Jänner 2027.', 'Für <strong>Windows Server 2016</strong> ist der Support am 12. Jänner 2027 ausgelaufen; Sicherheitsupdates gibt es nur noch über das bezahlte Zusatzprogramm ESU.' ) . ' <strong>Office 2016 und 2019</strong> sind seit 14. Oktober 2025 ohne Support, <strong>Office 2021</strong> seit 13. Oktober 2026. <strong>Exchange Server 2016 und 2019</strong> bekommen seit Oktober 2026 gar keine Updates mehr. Der Check läuft in Ihrem Browser, es wird nichts gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/lifecycle', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( 'Gut zu wissen', 'Was nach dem letzten Update passiert', 'Die Software läuft weiter wie gewohnt – das macht das Support-Ende so tückisch.' ),
				meit_b_text(
					array(
						meit_b_p( 'Nach dem Support-Ende startet Windows wie immer, Office öffnet jede Datei, der Server liefert weiter Mails aus. Nur kommen keine Sicherheitsupdates mehr. Jede Lücke, die danach bekannt wird, bleibt offen – und Angreifer suchen gezielt nach solchen Systemen, weil eine bekannte Lücke dort dauerhaft funktioniert.' ),
						meit_b_p( 'Besonders heikel ist alles, was aus dem Internet erreichbar ist: ein eigener Mailserver, ein Fernzugang oder ein Server mit Freigaben nach außen. Bei Exchange Server 2016 und 2019 ist im Oktober 2026 auch das bezahlte Zusatzprogramm ausgelaufen.' ),
						meit_b_p( 'Für Windows 10, Windows Server 2016 und SQL Server 2016 bietet Microsoft bezahlte Extended Security Updates (ESU) an. Sie verschaffen Zeit, kosten aber pro Gerät und Jahr – bei Windows 10 verdoppelt sich der Preis mit jedem Jahr. Als Brücke sinnvoll, als Dauerlösung zu teuer.' ),
						meit_b_p( 'Wer personenbezogene Daten verarbeitet, muss sie nach Art. 32 DSGVO dem Stand der Technik entsprechend schützen. Mit Software, die keine Sicherheitsupdates mehr bekommt, lässt sich das kaum begründen.' ),
					)
				),
				meit_b_tip( 'Windows 11 hat kein festes Ende wie früher, sondern einen Termin pro Version: Home und Pro bekommen 24 Monate Updates, Enterprise und Education 36 Monate. Wer das jährliche Funktionsupdate einspielt, bleibt dauerhaft versorgt.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Schritt für Schritt', 'In vier Schritten raus aus dem Support-Ende', 'So gehen wir vor – vom einzelnen Arbeitsplatz bis zum Server mit Branchensoftware.', 'center' ),
				meit_b_steps(
					array(
						array( 'Bestand aufnehmen', 'Welche Geräte, Server und Programme laufen in welcher Version? Dazu gehört auch die Branchensoftware mit ihrer Datenbank.' ),
						array( 'Prioritäten setzen', 'Zuerst, was aus dem Internet erreichbar ist oder schon keine Updates mehr bekommt: Mailserver, Fernzugang, alte Server.' ),
						array( 'Umstieg planen', 'Hardware prüfen, Lizenzen klären, mit dem Softwarehersteller abstimmen und die Umstellung in eine Randzeit legen.' ),
						array( 'Termine im Blick behalten', 'Support-Enden in den Kalender eintragen und Updates laufend einspielen – oder das einem Wartungsvertrag überlassen.' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zum Support-Ende', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was bedeutet Support-Ende genau?', 'Ab diesem Tag liefert der Hersteller keine Sicherheitsupdates, keine Fehlerbehebungen und keine technische Hilfe mehr. Die Software läuft weiter, aber neu entdeckte Lücken bleiben offen. Microsoft nennt das „End of Support“, andere Hersteller „End of Life“.' ),
						array( 'Darf ich Windows 10 im Betrieb noch verwenden?', 'Verboten ist es nicht. Ohne Sicherheitsupdates ist ein Windows-10-PC aber angreifbar, und nach Art. 32 DSGVO müssen Sie personenbezogene Daten angemessen schützen. Für Firmen gibt es bezahlte Zusatz-Updates (ESU) jahresweise bis höchstens 10. Oktober 2028 – genug Zeit für einen geordneten Umstieg, aber keine Dauerlösung.' ),
						array( 'Wie finde ich heraus, welche Version ich habe?', 'Windows-Taste + R drücken, „winver“ eingeben und mit Enter bestätigen – das Fenster zeigt Version und Build, auch auf Servern. Bei Office: in Word oder Excel auf Datei → Konto → „Info zu Word“. Ob auf einem Server Exchange oder SQL Server läuft, steht in der Systemsteuerung unter „Programme und Features“.' ),
						array( 'Mein PC schafft Windows 11 nicht – was nun?', 'Windows 11 braucht unter anderem TPM 2.0 und einen unterstützten Prozessor. Ältere Geräte erfüllen das oft nicht. Dann lohnt der Vergleich: ESU für mehrere Jahre oder gleich ein neues Gerät, das wir fertig eingerichtet liefern – mit Ihren Programmen und eingebunden ins Netzwerk.' ),
						array( 'Was ist mit Windows Server 2016?', meit_b_wechsel( '2027-01-12', 'Sicherheitsupdates gibt es bis 12. Jänner 2027. Danach bietet Microsoft bezahlte Extended Security Updates für bis zu drei Jahre an.', 'Der Support ist am 12. Jänner 2027 ausgelaufen. Seither bietet Microsoft bezahlte Extended Security Updates für bis zu drei Jahre an.' ) . ' Planen Sie den Umstieg auf Windows Server 2025 – je nach Umgebung auf neuer Hardware oder als virtuelle Maschine mit Hyper-V.' ),
						array( 'Wie aktuell sind die Termine?', 'Wir haben die Termine im Dezember 2026 zusammengestellt, die Microsoft-Produkte abgeglichen mit den Lifecycle-Seiten von Microsoft. Maßgeblich sind immer die Angaben der Hersteller – bei VMware die von Broadcom. Verschiebt sich ein Termin, passen wir den Check an.' ),
						array( 'Wird meine Auswahl gespeichert?', 'Nicht auf unserem Server. Der Check läuft vollständig in Ihrem Browser, die Auswahl wird nicht übertragen. Nur wenn Sie „Link zum Ergebnis kopieren“ wählen, steht sie im Link – zum Weiterschicken an Kollegen oder an uns. Die Kalender-Datei entsteht ebenfalls in Ihrem Browser. Und wenn Sie „Im Profil merken“ wählen, bleibt das Ergebnis im Sicherheitsprofil in Ihrem Browser.' ),
					)
				),
			)
		),
		meit_c_tools_section( array( 'backup-check', 'website-check', 'it-sicherheitscheck' ) )
	),
);
