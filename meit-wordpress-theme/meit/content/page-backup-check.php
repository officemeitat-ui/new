<?php
/**
 * Neue Seite: Backup-Check (3-2-1-1-0-Regel, Ernstfälle, Dauer der Wiederherstellung).
 *
 * Fakten: Exchange Online hält gelöschte Elemente standardmäßig 14 Tage (einstellbar bis 30 Tage),
 * der Papierkorb von OneDrive und SharePoint 93 Tage. Art. 32 Abs. 1 lit. c und d DSGVO: rasche
 * Wiederherstellung nach einem Zwischenfall, regelmäßige Überprüfung der Maßnahmen. § 132 BAO:
 * Bücher, Aufzeichnungen und Belege sind in der Regel sieben Jahre aufzubewahren.
 * Rechenbeispiel: 1 TB über 100 Mbit/s = 8.000.000 Mbit / 100 Mbit/s = 80.000 s ≈ 22 Std. 13 Min.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Backup-Check',
	'excerpt' => 'Kostenloser Backup-Check: Übersteht Ihre Datensicherung einen Verschlüsselungstrojaner, einen Brand oder einen Defekt? Prüfung nach der 3-2-1-1-0-Regel, mit Wiederherstellungszeit und konkreten Empfehlungen.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · Datensicherung',
		'_meit_hero_title' => 'Backup-Check: <em>Übersteht Ihre Datensicherung den Ernstfall?</em>',
		'_meit_hero_lead'  => 'Haken Sie an, wo Ihre Sicherungen liegen. Sie sehen sofort, ob ein Verschlüsselungstrojaner, ein Brand oder ein Defekt Ihre Daten kosten würde und wie lange es dauert, alles zurückzuholen.',
		'_meit_cta1_text'  => 'Jetzt prüfen',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'Backup-Check: 3-2-1-Regel und Wiederherstellung prüfen | ME-IT',
		'_meit_meta_desc'  => 'Übersteht Ihr Backup Ransomware, Brand und Defekt? Kostenloser Backup-Check nach der 3-2-1-1-0-Regel mit Wiederherstellungszeit, von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>Backup-Check</strong> zeigt in zwei Minuten, ob Ihre Datensicherung den Ernstfall übersteht. Geprüft wird nach der <strong>3-2-1-1-0-Regel</strong>: <strong>3</strong> Kopien Ihrer Daten, auf <strong>2</strong> verschiedenen Speicherarten, <strong>1</strong> davon außer Haus, <strong>1</strong> offline oder unveränderbar und <strong>0</strong> Fehler beim Test der Wiederherstellung. Dazu spielt der Check vier Ernstfälle durch und rechnet aus, wie lange das Zurückholen dauert: 1 TB über eine 100-Mbit/s-Leitung braucht zum Beispiel mindestens 22 Stunden. Der Check läuft in Ihrem Browser, es wird nichts gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/backup', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Die 3-2-1-1-0-Regel einfach erklärt', 'Fünf Ziffern, die den Unterschied zwischen „ärgerlich“ und „existenzbedrohend“ machen.' ),
				meit_b_grid(
					array(
						meit_b_card( 'backup', '3 Kopien', array( 'Das Original und zwei Sicherungen. Fällt eine Kopie aus oder streikt sie beim Zurückholen, gibt es noch eine zweite.' ) ),
						meit_b_card( 'layers', '2 Speicherarten', array( 'Zum Beispiel ein NAS im Büro und die Cloud. Ein Fehler, der eine Art von Speicher trifft, erwischt so nicht beide Sicherungen.' ) ),
						meit_b_card( 'building', '1 außer Haus', array( 'Brand, Wasser oder Einbruch treffen alles im selben Gebäude. Eine Kopie im Rechenzentrum oder an einem zweiten Ort bleibt davon unberührt.' ) ),
						meit_b_card( 'unplug', '1 offline oder unveränderbar', array( 'Verschlüsselungstrojaner suchen gezielt nach Sicherungen. Was abgesteckt ist oder sich für eine festgelegte Zeit nicht löschen lässt, übersteht den Angriff.' ) ),
						meit_b_card( 'rotate', '0 Fehler', array( 'Erst das Zurückholen zeigt, ob eine Sicherung taugt. Wer regelmäßig testet und die Fehlermeldungen liest, erlebt im Ernstfall keine Überraschung.' ) ),
					),
					'13rem'
				),
				meit_b_tip( 'Die beste Kombination für die meisten Betriebe: eine Kopie vor Ort für das schnelle Zurückholen und eine Kopie in der Cloud mit Löschschutz für den Ernstfall. So sind Sie bei einem Defekt in Stunden wieder da und bei einem Angriff trotzdem auf der sicheren Seite.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Was kein Backup ist', 'Drei Dinge, die sich nach Sicherung anfühlen, es aber nicht sind.' ),
				meit_b_text(
					array(
						meit_b_p( '<strong>Gespiegelte Festplatten (RAID)</strong> fangen den Ausfall einer einzelnen Platte ab, damit der Server weiterläuft. Löscht jemand einen Ordner oder verschlüsselt ein Trojaner die Daten, passiert das auf beiden Platten gleichzeitig.' ),
						meit_b_p( '<strong>OneDrive, Dropbox und Google Drive</strong> synchronisieren Ordner. Das ist praktisch, überträgt aber auch Löschungen und verschlüsselte Dateien in die Cloud. Der Versionsverlauf hilft im Einzelfall, ersetzt aber keine unabhängige Sicherung.' ),
						meit_b_p( '<strong>Microsoft 365</strong> sorgt dafür, dass der Dienst läuft. Gelöschte Daten holen Sie aber nur begrenzt zurück: Gelöschte Mails sind in Exchange Online standardmäßig 14 Tage wiederherstellbar (einstellbar bis 30 Tage), Dateien aus dem Papierkorb von OneDrive und SharePoint 93 Tage. Was danach fehlt, ist weg. Ein eigenes Backup sichert Mails, OneDrive, SharePoint und Teams unabhängig davon.' ),
						meit_b_p( 'Und noch etwas: Die DSGVO verlangt in Art. 32 die Fähigkeit, personenbezogene Daten nach einem Zwischenfall <strong>rasch wiederherzustellen</strong>, und ein Verfahren, die Schutzmaßnahmen <strong>regelmäßig zu überprüfen</strong>. Eine Sicherung, die nie getestet wurde, erfüllt das kaum.' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'So bauen wir Ihre Datensicherung auf', 'Vom ersten Gespräch bis zum getesteten Wiederanlauf.', 'center' ),
				meit_b_steps(
					array(
						array( 'Klären, was zählt', 'Welche Daten und Systeme sind unverzichtbar? Wie viel Arbeit dürfen Sie im Ernstfall höchstens verlieren, wie lange darf es dauern? Daraus folgen Intervall und Aufbau.' ),
						array( 'Nach 3-2-1-1-0 sichern', 'Automatisch und verschlüsselt: eine Kopie vor Ort für das schnelle Zurückholen, eine außer Haus mit Löschschutz (inklusive Microsoft 365, wenn Sie es nutzen).' ),
						array( 'Überwachen', 'Jede Sicherung meldet sich. Schlägt eine fehl, kümmern wir uns darum, und zwar nicht erst, wenn Sie die Daten brauchen.' ),
						array( 'Wiederherstellung testen', 'Regelmäßig holen wir testweise Dateien und ganze Systeme zurück und halten im Notfallplan fest, was in welcher Reihenfolge wieder laufen muss.' ),
					)
				),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zur Datensicherung', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was ist die 3-2-1-1-0-Regel?', 'Eine Faustregel für Datensicherungen, die den Ernstfall überstehen: 3 Kopien Ihrer Daten (das Original und zwei Sicherungen), auf 2 verschiedenen Speicherarten, 1 Kopie außer Haus, 1 Kopie offline oder unveränderbar und 0 Fehler bei der regelmäßig getesteten Wiederherstellung. Sie erweitert die bekannte 3-2-1-Regel um den Schutz vor Verschlüsselungstrojanern und den Test.' ),
						array( 'Wie oft sollte ein Betrieb sichern?', 'So oft, wie Sie Arbeit verlieren dürfen: Alles seit der letzten Sicherung ist im Ernstfall weg. Für die meisten Betriebe heißt das mindestens täglich und automatisch, für Systeme mit vielen Änderungen (etwa Warenwirtschaft oder Praxissoftware) auch mehrmals am Tag.' ),
						array( 'Reichen OneDrive oder Dropbox als Backup?', 'Nein. Sie synchronisieren Ordner und damit auch Löschungen und verschlüsselte Dateien. Der Versionsverlauf hilft im Einzelfall, ersetzt aber keine Sicherung, die unabhängig vom Original ist und sich nicht mitverändert.' ),
						array( 'Sichert Microsoft meine Daten in Microsoft 365?', 'Microsoft sorgt dafür, dass der Dienst läuft und Ihre Daten nicht durch einen Fehler im Rechenzentrum verloren gehen. Was Sie oder ein Angreifer löschen, holen Sie aber nur begrenzt zurück: Mails standardmäßig 14 Tage (höchstens 30), Dateien aus dem Papierkorb von OneDrive und SharePoint 93 Tage. Für alles darüber hinaus braucht es ein eigenes Backup.' ),
						array( 'Wie lange dauert eine Wiederherstellung aus der Cloud?', 'Das hängt vor allem von Datenmenge und Internetleitung ab. 1 TB über eine 100-Mbit/s-Leitung braucht rein rechnerisch mindestens 22 Stunden, über das Netzwerk im Büro (1 Gbit/s) gut 2 Stunden. In der Praxis dauert es länger, weil Geräte neu aufgesetzt und Daten geprüft werden. Deshalb empfehlen wir eine Kopie vor Ort für das schnelle Zurückholen.' ),
						array( 'Ist ein Backup dasselbe wie ein Archiv?', 'Nein. Ein Backup soll den aktuellen Stand nach einem Ausfall schnell zurückbringen und wird regelmäßig überschrieben. Ein Archiv bewahrt Unterlagen unverändert über Jahre auf, etwa Bücher, Aufzeichnungen und Belege, die nach § 132 BAO in der Regel sieben Jahre aufzubewahren sind. Beides hat seinen Platz, eines ersetzt das andere nicht.' ),
						array( 'Werden meine Angaben gespeichert?', 'Nicht auf unserem Server. Der Check läuft vollständig in Ihrem Browser, Ihre Angaben werden nicht übertragen. Nur wenn Sie „Link zum Ergebnis kopieren“ wählen, stehen sie im Link, damit Sie ihn an Kollegen oder an uns weiterschicken können. Und wenn Sie „Im Profil merken“ wählen, bleiben Urteil und Empfehlungen im Sicherheitsprofil in Ihrem Browser.' ),
					)
				),
			)
		),
		meit_c_sources_section(
			array(
				array( 'Microsoft Learn: Ordner „Wiederherstellbare Elemente“ in Exchange Online (14 Tage, bis 30 Tage einstellbar)', 'https://learn.microsoft.com/exchange/security-and-compliance/recoverable-items-folder/recoverable-items-folder' ),
				array( 'Microsoft Learn: Löschen von Daten in SharePoint (93 Tage)', 'https://learn.microsoft.com/sharepoint/sharepoint-data-deletion' ),
				array( 'Microsoft Support: Wiederherstellen gelöschter Dateien oder Ordner in OneDrive (93 Tage bei Geschäftskonten)', 'https://support.microsoft.com/onedrive/restore-deleted-files-or-folders-in-onedrive' ),
				array( 'Datenschutz-Grundverordnung (EU) 2016/679, Art. 32: Sicherheit der Verarbeitung', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
				array( 'Bundesabgabenordnung (BAO), § 132: Aufbewahrung von Büchern, Aufzeichnungen und Belegen', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10003940' ),
			),
			'Stand: Dezember 2026. Die Zeiten für die Wiederherstellung sind reine Rechenwerte (1 TB = 1.000 GB, volle Leitung); in der Praxis dauert es länger.'
		),
		meit_c_tools_section( array( 'it-sicherheitscheck', 'support-ende-check', 'sicherheitswarnungen' ) )
	),
);
