<?php
/**
 * Neue Seite: IT-Notfall – Sofortmaßnahmen und abhakbare Checklisten.
 *
 * Bewusst allgemein gehalten (Erste Hilfe, keine Forensik-Anleitung). Bitte vor dem Livegang
 * prüfen, ob es eine eigene Notfall-Rufnummer oder Bereitschaft gibt, und ggf. ergänzen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_todo = function ( $items ) {
	return meit_b_list( $items, 'is-style-todo' );
};

return array(
	'title'   => 'IT-Notfall',
	'excerpt' => 'Verdacht auf Hackerangriff, Erpressungstrojaner, geklickter Phishing-Link oder Serverausfall? Die wichtigsten Sofortmaßnahmen als Checkliste und der direkte Draht zu ME-IT in Hallein.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'IT-Notfall · Sofort-Hilfe',
		'_meit_hero_title' => 'IT-Notfall? <em>Ruhe bewahren.</em> Wir helfen.',
		'_meit_hero_lead'  => 'Die ersten Minuten entscheiden, wie groß der Schaden wird. Hier stehen die wichtigsten Schritte zum Abhaken. Am schnellsten geht es aber mit einem Anruf.',
		'_meit_cta1_text'  => 'Sofortmaßnahmen',
		'_meit_cta1_url'   => '#sofort',
		'_meit_seo_title'  => 'IT-Notfall in Hallein & Salzburg: Sofortmaßnahmen | ME-IT',
		'_meit_meta_desc'  => 'IT-Notfall im Betrieb? Sofortmaßnahmen bei Hackerangriff, Erpressungstrojaner, Phishing oder Serverausfall als Checkliste, dazu Hilfe von ME-IT aus Hallein.',
		'_meit_service_name' => 'IT-Notfallhilfe',
	),
	'content' => meit_b_join(
		meit_b_section(
			array(
				meit_b_answer( 'Bei einem IT-Notfall gilt: <strong>betroffene Geräte vom Netzwerk trennen</strong>, bei verschlüsselten Dateien <strong>alle Computer, Server und Backups ausschalten</strong>, nichts löschen, kein Lösegeld zahlen und sofort Hilfe holen. ME-IT unterstützt Betriebe in Hallein, Salzburg und im Tennengau bei Hackerangriffen, Erpressungstrojanern, Phishing und Ausfällen: telefonisch, per Fernwartung oder vor Ort.' ),
				meit_b_head( '', 'Drei Dinge, die Sie sofort tun sollten', 'Egal, was genau passiert ist: Diese drei Schritte begrenzen fast immer den Schaden.' ),
				meit_b_stack(
					array(
						array( '01', 'Vom Netz trennen, bei Verschlüsselung ausschalten', 'Netzwerkkabel ziehen und WLAN abschalten, damit sich Schadsoftware nicht weiter ausbreitet. Sind schon Dateien verschlüsselt, etwa an ungewohnten Endungen wie „.crypt“ zu erkennen, rät die Cyber-Security-Hotline der WKO: den betroffenen und alle anderen Computer, Server und Backups sofort ausschalten. Server geordnet herunterfahren und nicht einfach den Stecker ziehen, das kann Folgeschäden verursachen.' ),
						array( '02', 'Nichts löschen, nichts bezahlen', 'Keine Dateien löschen, keine „Reparatur-Tools“ aus dem Internet starten und kein Lösegeld zahlen. Notieren Sie stattdessen, was Sie gesehen haben, und machen Sie Fotos vom Bildschirm.' ),
						array( '03', 'Sofort Hilfe holen', 'Rufen Sie uns an. Je früher jemand mit Erfahrung draufschaut, desto mehr lässt sich retten. Informieren Sie intern die Geschäftsführung und halten Sie andere vom betroffenen Gerät fern.' ),
					)
				),
			),
			'',
			'',
			'sofort'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Was ist passiert?', 'Wählen Sie Ihre Situation und haken Sie die Punkte ab. Ihr Fortschritt bleibt erhalten, solange der Tab offen ist.' ),
				meit_b_tabs(
					array(
						array(
							'Erpressungstrojaner',
							array(
								meit_b_p( '<strong>Anzeichen:</strong> Dateien lassen sich nicht mehr öffnen, haben seltsame Endungen, oder auf dem Bildschirm steht eine Lösegeldforderung.' ),
								$meit_todo(
									array(
										'Betroffene Geräte vom Netzwerk trennen (Kabel ziehen, WLAN aus)',
										'Den betroffenen und alle anderen Computer, Server und Backups ausschalten, Server geordnet herunterfahren statt den Stecker zu ziehen (Empfehlung der WKO-Hotline)',
										'Netzlaufwerke und angeschlossene Sicherungsfestplatten abstecken',
										'Lösegeldforderung fotografieren, nicht darauf antworten und nicht zahlen',
										'ME-IT anrufen und schildern, welche Geräte betroffen sind',
										'Mitarbeitende informieren: ausgeschaltete Geräte nicht wieder einschalten, nichts löschen',
										'Anzeige bei der Polizei erstatten (jede Dienststelle nimmt sie auf)',
										'Prüfen, ob personenbezogene Daten betroffen sind (Meldung an die Datenschutzbehörde unverzüglich, möglichst binnen 72 Stunden ab Kenntnis)',
									)
								),
							),
						),
						array(
							'Phishing-Link geklickt',
							array(
								meit_b_p( '<strong>Anzeichen:</strong> Sie haben auf einen Link in einer verdächtigen E-Mail oder SMS geklickt, eine Datei geöffnet oder Zugangsdaten eingegeben.' ),
								$meit_todo(
									array(
										'Die Seite schließen und nichts weiter eingeben',
										'Wenn Sie Zugangsdaten eingegeben haben: das Passwort sofort von einem anderen, sauberen Gerät aus ändern',
										'Wenn Sie eine Datei geöffnet haben: das Gerät vom Netzwerk trennen',
										'Die verdächtige E-Mail nicht löschen, denn sie hilft bei der Analyse',
										'ME-IT informieren, damit Postfach und Anmeldungen geprüft werden',
										'Kolleginnen und Kollegen warnen: Oft bekommen mehrere dieselbe Mail',
									)
								),
							),
						),
						array(
							'E-Mail-Konto gehackt',
							array(
								meit_b_p( '<strong>Anzeichen:</strong> Kontakte bekommen seltsame Mails von Ihnen, Sie finden unbekannte Weiterleitungen oder Regeln im Postfach, oder Sie kommen nicht mehr hinein.' ),
								$meit_todo(
									array(
										'Passwort von einem sauberen Gerät aus ändern',
										'Zwei-Faktor-Anmeldung einschalten (oder prüfen, ob sie verändert wurde)',
										'Weiterleitungen und Posteingangsregeln prüfen und unbekannte entfernen',
										'Alle Sitzungen abmelden lassen (bei Microsoft 365 über das Konto)',
										'Kontakte warnen, dass Mails in Ihrem Namen nicht von Ihnen stammen',
										'Bei Rechnungen: Bankverbindungen telefonisch bestätigen lassen, bevor jemand zahlt',
									)
								),
							),
						),
						array(
							'Gerät verloren oder gestohlen',
							array(
								meit_b_p( '<strong>Anzeichen:</strong> Laptop oder Handy mit Firmendaten ist weg, ob im Zug, im Auto oder nach einem Einbruch.' ),
								$meit_todo(
									array(
										'ME-IT informieren: Wenn möglich, wird das Gerät gesperrt oder aus der Ferne gelöscht',
										'Passwörter für E-Mail, Microsoft 365 und VPN ändern',
										'Prüfen, ob das Gerät verschlüsselt war (BitLocker bzw. Geräteverschlüsselung)',
										'Bei Diebstahl: Anzeige bei der Polizei',
										'Prüfen, ob personenbezogene Daten betroffen sind: War das Gerät verschlüsselt, ist laut WKO in der Regel keine Meldung nötig',
									)
								),
							),
						),
						array(
							'Server oder Netzwerk fällt aus',
							array(
								meit_b_p( '<strong>Anzeichen:</strong> Niemand kommt auf Laufwerke, Programme oder ins Internet, oder der Server meldet Fehler.' ),
								$meit_todo(
									array(
										'Prüfen, ob Strom da ist und alle Geräte (Router, Switch, Server) leuchten',
										'Router bzw. Firewall einmal aus- und wieder einschalten, den Server aber nicht',
										'Notieren, seit wann der Fehler besteht und was zuletzt geändert wurde',
										'ME-IT anrufen: Viele Ausfälle lassen sich per Fernwartung klären',
										'Wichtige Termine verschieben und Kunden informieren, falls die Störung länger dauert',
									)
								),
							),
						),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Wen Sie außerdem informieren sollten' ),
				meit_b_grid(
					array(
						meit_b_card( 'phone', 'ME-IT', array( 'Ihr erster Anruf: Wir sagen Ihnen, was sofort zu tun ist, und kümmern uns um Eindämmung, Bereinigung und Wiederherstellung.' ), meit_opt( 'phone' ), meit_phone_href() ),
						meit_b_card( 'shield-alert', 'Polizei', array( 'Cyberangriffe und Betrug sind Straftaten. Eine Anzeige nimmt jede Polizeidienststelle auf. Bei akuter Gefahr: Notruf 133.' ) ),
						meit_b_card( 'file-check', 'Datenschutzbehörde', array( 'Sind personenbezogene Daten betroffen, muss die Verletzung in der Regel unverzüglich, möglichst binnen 72 Stunden ab Kenntnis gemeldet werden (Art. 33 DSGVO).' ), 'dsb.gv.at', 'https://www.dsb.gv.at/' ),
						meit_b_card( 'key', 'Bank und Versicherung', array( 'Bei verdächtigen Zahlungen sofort die Bank anrufen. Haben Sie eine Cyberversicherung, melden Sie den Vorfall dort früh, denn oft gibt es Fristen.' ) ),
					),
					'15rem'
				),
				meit_b_note( 'Diese Seite ersetzt keine Rechtsberatung. Ob und wann ein Vorfall meldepflichtig ist, hängt vom Einzelfall ab. Wir helfen bei der Einschätzung und Dokumentation.' ),
			)
		),
		meit_b_statement(
			'',
			'Der beste Notfall ist der, der nie passiert. <em>EDR, geprüfte Backups und Zwei-Faktor-Anmeldung</em> verhindern viele Vorfälle und machen den Rest beherrschbar.',
			'',
			meit_b_buttons(
				array(
					array( 'IT-Sicherheits-Check (2 Min.)', meit_c_url( 'it-sicherheitscheck' ) ),
					array( 'EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ), true ),
				),
				'',
				''
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen im Ernstfall', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Soll ich das Lösegeld zahlen?', 'Nein. Es gibt keine Garantie, dass Sie Ihre Daten zurückbekommen, Sie finanzieren damit weitere Angriffe, und oft wird später erneut gefordert. Mit funktionierenden Backups, die der Angreifer nicht erreicht hat, lässt sich ein Betrieb ohne Zahlung wiederherstellen.' ),
						array( 'Soll ich die Geräte ausschalten?', 'Wenn schon Dateien verschlüsselt sind: ja. Die Cyber-Security-Hotline der WKO rät dann, den betroffenen und alle anderen Computer, Server und Backups sofort auszuschalten. Server bitte geordnet herunterfahren, denn einfach den Stecker zu ziehen kann Folgeschäden verursachen. Ist noch nichts verschlüsselt, trennen Sie das betroffene Gerät vom Netzwerk und rufen Sie uns an.' ),
						array( 'Hilft ME-IT auch, wenn wir noch kein Kunde sind?', 'Ja. Rufen Sie an und schildern Sie, was passiert ist. Wir sagen Ihnen offen, was wir tun können und was es voraussichtlich kostet, bevor wir loslegen.' ),
						array( 'Muss ich einen Vorfall melden?', 'Sind personenbezogene Daten betroffen, ist meist eine Meldung an die Datenschutzbehörde nötig, unverzüglich und möglichst binnen 72 Stunden ab Kenntnis. Unternehmen, die unter das NISG 2026 fallen, haben zusätzliche Meldepflichten (Frühwarnung binnen 24 Stunden). Ob das für Sie gilt, zeigt der <a href="' . esc_attr( meit_c_url( 'nis2-check' ) ) . '">NIS2-Check</a>. Wir helfen bei der Einschätzung und Dokumentation.' ),
					)
				),
			),
			'mist'
		),
		meit_c_sources_section(
			array(
				array( 'Datenschutz-Grundverordnung (EU) 2016/679, Art. 33: Meldung an die Aufsichtsbehörde (72 Stunden)', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
				array( 'Österreichische Datenschutzbehörde', 'https://www.dsb.gv.at/' ),
				array( 'WKO: Cyber-Security-Hotline (Sofortmaßnahmen bei Verschlüsselungstrojanern)', 'https://www.wko.at/it-sicherheit/cyber-security-hotline' ),
				array( 'Österreichische Datenschutzbehörde: Tätigkeitsbericht 2025 (Art. 33 DSGVO: unverzüglich und möglichst binnen 72 Stunden)', 'https://dsb.gv.at/sites/site0344/media/downloads/taetigkeitsbericht_2025_v4.pdf' ),
				array( 'WKO: EU-Datenschutz-Grundverordnung – FAQ für IT-Dienstleister (gestohlener Laptop, Verschlüsselung)', 'https://www.wko.at/information-consulting/unternehmensberatung-buchhaltung-informationstechnologie/it-dienstleistung/eu-datenschutz-grundverordnung-faq-fuer-it-dienstleister' ),
				array( 'Netz- und Informationssystemsicherheitsgesetz 2026 (NISG 2026), BGBl. I Nr. 94/2025: Meldepflichten', 'https://www.ris.bka.gv.at/eli/bgbl/i/2025/94/P0/NOR40277627' ),
			),
			'Stand: Dezember 2026. Erste Hilfe im Notfall, keine Rechtsberatung. Ob und wie gemeldet werden muss, hängt vom Einzelfall ab.'
		),
		meit_c_related( array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'it-sicherheitscheck' ) )
	),
);
