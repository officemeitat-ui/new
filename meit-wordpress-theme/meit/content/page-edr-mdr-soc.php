<?php
/**
 * Neue Seite: EDR, MDR & SOC (Managed Security).
 *
 * Bitte vor dem Livegang prüfen und anpassen:
 * - Welche Lösung/welcher Partner das 24/7-SOC stellt (Text bewusst herstellerneutral).
 * - Ob Mac/Linux unterstützt werden, Mindestlaufzeiten, Preise pro Gerät.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_contact = meit_c_url( 'contact' );

return array(
	'title'   => 'EDR, MDR & SOC',
	'excerpt' => 'Moderner Endpunktschutz mit Rund-um-die-Uhr-Überwachung durch Security-Analysten – eingerichtet und betreut von ME-IT aus Hallein. Für Unternehmen und Ordinationen in Salzburg und im Tennengau.',
	'meta'    => array(
		'_meit_hero_style'   => 'security',
		'_meit_kicker'       => 'Managed Security · 24/7',
		'_meit_hero_title'   => 'EDR, MDR & SOC: Angriffe erkennen und <em>stoppen, bevor Schaden entsteht</em>',
		'_meit_cta1_text'    => 'Kostenlosen Security-Check anfragen',
		'_meit_cta1_url'     => $meit_contact,
		'_meit_seo_title'    => 'EDR, MDR & SOC für KMU in Salzburg | ME-IT Hallein',
		'_meit_meta_desc'    => 'EDR, MDR & SOC für KMU in Salzburg & Tennengau: Angriffe rund um die Uhr erkennen, Geräte isolieren, sauber wiederherstellen. Jetzt Security-Check anfragen.',
		'_meit_service_name' => 'Managed Detection and Response (MDR) mit EDR und SOC',
	),
	'content' => meit_b_join(
		// 1. Warum Virenschutz allein nicht reicht.
		meit_b_section(
			meit_b_columns(
				array(
					array(
						array(
							meit_b_p( 'Die Ausgangslage', 'eyebrow' ),
							meit_b_h( 'Virenschutz allein reicht heute nicht mehr' ),
							meit_b_p( 'Klassischer Virenschutz vergleicht Dateien mit bekannten Mustern. Viele Angriffe kommen aber ganz ohne „Virus“ aus: Angreifer melden sich mit gestohlenen Zugangsdaten an, nutzen Bordmittel von Windows wie PowerShell oder legitime Fernwartungs-Tools – und bleiben so unter dem Radar.' ),
							meit_b_p( 'Bis jemand etwas bemerkt, sind Daten oft schon abgeflossen oder verschlüsselt. Genau hier setzen <strong>EDR</strong>, <strong>MDR</strong> und ein <strong>Security Operations Center (SOC)</strong> an: Sie achten auf <em>Verhalten</em> statt nur auf bekannte Schadsoftware – und reagieren sofort.' ),
						),
						'56%',
					),
					array(
						meit_b_group(
							array(
								meit_b_h( 'Typische Angriffswege bei KMU', 3 ),
								meit_b_list(
									array(
										'Phishing-Mail mit gefälschter Microsoft-365-Anmeldung',
										'Gestohlene Passwörter ohne Mehr-Faktor-Schutz',
										'Ransomware, die nachts oder am Wochenende verschlüsselt',
										'Missbrauch von PowerShell und Fernwartungs-Tools',
										'Ungepatchte Firewalls, VPNs und Server',
									),
									'meit-checklist'
								),
							),
							array(
								'layout' => 'flow',
								'class'  => 'is-style-card meit-icon-shield-alert',
							)
						),
						'44%',
					),
				),
				'meit-split'
			)
		),

		// 2. Begriffe.
		meit_b_section(
			array(
				meit_b_head( 'Kurz erklärt', 'EDR, MDR und SOC – was ist was?', 'Drei Begriffe, die aufeinander aufbauen: Technik, die erkennt. Menschen, die bewerten. Und ein Team, das rund um die Uhr reagiert.' ),
				meit_b_grid(
					array(
						meit_b_card(
							'radar',
							'EDR – Endpoint Detection & Response',
							array(
								'Ein Sensor auf jedem Rechner und Server zeichnet auf, was passiert: Prozesse, Anmeldungen, Netzwerkverbindungen. Verdächtiges Verhalten wird erkannt – etwa wenn ein Programm in Sekunden hunderte Dateien verschlüsselt.',
								'<strong>Reagiert automatisch:</strong> Prozess stoppen, Datei in Quarantäne, Gerät vom Netz isolieren.',
							)
						),
						meit_b_card(
							'eye',
							'MDR – Managed Detection & Response',
							array(
								'EDR liefert Alarme – MDR sorgt dafür, dass sich jemand darum kümmert. Security-Analysten prüfen jeden Alarm, unterscheiden echte Angriffe von Fehlalarmen und greifen ein.',
								'<strong>Rund um die Uhr:</strong> auch nachts, am Wochenende und an Feiertagen.',
							)
						),
						meit_b_card(
							'building',
							'SOC – Security Operations Center',
							array(
								'Das Team und die Plattform dahinter: Ein SOC überwacht viele Datenquellen gleichzeitig – Endgeräte, Microsoft 365, Firewall, E-Mail – und erkennt Zusammenhänge, die ein einzelnes System übersieht.',
								'<strong>Für Sie:</strong> Enterprise-Sicherheit, ohne eigenes Security-Team aufbauen zu müssen.',
							)
						),
					),
					'17rem'
				),
			),
			'mist'
		),

		// 3. Vergleich.
		meit_b_section(
			array(
				meit_b_head( 'Im Vergleich', 'Was leistet welcher Schutz?' ),
				meit_b_table(
					array( 'Fähigkeit', 'Virenschutz', 'EDR', 'MDR', 'SOC / XDR' ),
					array(
						array( 'Erkennt bekannte Schadsoftware', '✓', '✓', '✓', '✓' ),
						array( 'Erkennt verdächtiges Verhalten (z. B. Verschlüsselung, PowerShell-Missbrauch)', '–', '✓', '✓', '✓' ),
						array( 'Zeichnet Ereignisse für die Analyse auf', '–', '✓', '✓', '✓' ),
						array( 'Automatische Isolation eines Geräts', '–', '✓', '✓', '✓' ),
						array( 'Security-Analysten prüfen jeden Alarm', '–', '–', '✓', '✓' ),
						array( 'Reaktion rund um die Uhr (24/7)', '–', '–', '✓', '✓' ),
						array( 'Aktive Suche nach versteckten Angreifern (Threat Hunting)', '–', '–', '✓', '✓' ),
						array( 'Bezieht Microsoft 365, Firewall und Server-Logs mit ein', '–', '–', 'teilweise', '✓' ),
						array( 'Berichte für Geschäftsführung, Versicherung und Audits', '–', 'einfach', '✓', '✓' ),
					),
					'Je nach eingesetzter Lösung können einzelne Funktionen abweichen. Wir beraten Sie, welche Stufe zu Ihrem Risiko passt.'
				),
			)
		),

		// 4. Zoom-Statement.
		meit_b_zoom(
			'Ransomware schläft nicht. <em>Ihr Schutz auch nicht.</em>',
			'Angreifer wählen bewusst Nächte, Wochenenden und Feiertage – dann, wenn niemand hinsieht. Mit MDR sieht jemand hin.'
		),

		// 5. Ablauf bei einem Angriff.
		meit_b_section(
			meit_b_columns(
				array(
					array(
						array(
							meit_b_p( 'Im Ernstfall', 'eyebrow' ),
							meit_b_h( 'Was passiert bei einem Angriff um 2 Uhr nachts?' ),
							meit_b_p( 'Ein Mitarbeiter hat am Abend auf einen Link geklickt. In der Nacht startet auf seinem Laptop ein verdächtiges Skript. So läuft es mit MDR:' ),
							meit_b_note( 'Welche Sofortmaßnahmen ohne Rückfrage erlaubt sind – etwa ein Gerät isolieren oder ein Konto sperren –, legen wir vorab schriftlich fest. Unsere AGB für Unternehmen sehen solche Schutzmaßnahmen bei akuten Sicherheitsvorfällen ausdrücklich vor (Punkt 8.5).' ),
						),
						'45%',
					),
					array(
						array(
							meit_b_list(
								array(
									'<strong>Erkennen</strong> Der EDR-Sensor meldet ungewöhnliches Verhalten: ein Skript, das Zugangsdaten ausliest und sich im Netzwerk umsieht.',
									'<strong>Bewerten</strong> Security-Analysten prüfen den Alarm im Kontext: echter Angriff oder harmlose Software? Fehlalarme werden aussortiert.',
									'<strong>Eindämmen</strong> Das Gerät wird vom Netzwerk isoliert, der Prozess gestoppt, betroffene Konten werden gesperrt – auch mitten in der Nacht.',
									'<strong>Bereinigen &amp; wiederherstellen</strong> ME-IT entfernt die Ursache, setzt Passwörter zurück und stellt bei Bedarf aus dem Backup wieder her.',
									'<strong>Berichten &amp; verbessern</strong> Sie erhalten einen verständlichen Bericht: was passiert ist, was getan wurde und wie es künftig verhindert wird.',
								),
								'meit-timeline',
								true
							),
						),
						'55%',
					),
				),
				'meit-split'
			),
			'dark'
		),

		// 6. Pakete.
		meit_b_section(
			array(
				meit_b_head( 'Pakete', 'Drei Stufen – passend zu Ihrem Risiko', 'Abgerechnet wird pro geschütztem Gerät und Monat. Den genauen Preis erhalten Sie nach dem kostenlosen Security-Check – schriftlich und ohne versteckte Kosten.' ),
				meit_b_grid(
					array(
						meit_b_group(
							array(
								meit_b_h( 'EDR Protect', 3 ),
								meit_b_p( 'Erkennen &amp; automatisch reagieren', 'price-note' ),
								meit_b_p( 'Für kleine Betriebe, die mehr als klassischen Virenschutz wollen.' ),
								meit_b_list(
									array(
										'EDR auf allen Arbeitsplätzen und Servern',
										'Automatische Reaktion: Quarantäne, Prozess-Stopp, Isolation',
										'Zentral verwaltet und gewartet durch ME-IT',
										'Bearbeitung von Alarmen in unseren Supportzeiten',
										'Monatlicher Statusbericht',
									),
									'meit-checklist'
								),
								meit_b_buttons( array( array( 'Angebot anfragen', $meit_contact, true ) ) ),
							),
							array(
								'layout' => 'flow',
								'class'  => 'is-style-card',
							)
						),
						meit_b_group(
							array(
								meit_b_p( 'Empfehlung', 'badge' ),
								meit_b_h( 'MDR 24/7', 3 ),
								meit_b_p( 'Rund um die Uhr überwacht', 'price-note' ),
								meit_b_p( 'Für Unternehmen und Ordinationen, die sich keinen nächtlichen Ausfall leisten können.' ),
								meit_b_list(
									array(
										'Alles aus EDR Protect',
										'24/7-Überwachung durch Security-Analysten (SOC)',
										'Eindämmung rund um die Uhr nach vereinbartem Ablauf',
										'Threat Hunting: aktive Suche nach versteckten Angreifern',
										'Bereinigung und Wiederherstellung durch ME-IT',
										'Quartals-Review mit Empfehlungen',
									),
									'meit-checklist'
								),
								meit_b_buttons( array( array( 'Security-Check anfragen', $meit_contact ) ) ),
							),
							array(
								'layout' => 'flow',
								'class'  => 'is-style-card is-featured',
							)
						),
						meit_b_group(
							array(
								meit_b_h( 'SOC / XDR', 3 ),
								meit_b_p( 'Das ganze Unternehmen im Blick', 'price-note' ),
								meit_b_p( 'Für Betriebe mit höheren Anforderungen, NIS2-Bezug oder mehreren Standorten.' ),
								meit_b_list(
									array(
										'Alles aus MDR 24/7',
										'Einbindung von Microsoft 365 / Entra ID, Firewall und E-Mail',
										'Korrelation über alle Quellen (XDR / SIEM)',
										'Regelmäßige Schwachstellen-Scans',
										'Notfallplan und Übung für den Ernstfall',
										'Berichte für Geschäftsführung, Audits und Versicherung',
									),
									'meit-checklist'
								),
								meit_b_buttons( array( array( 'Beratung anfragen', $meit_contact, true ) ) ),
							),
							array(
								'layout' => 'flow',
								'class'  => 'is-style-card',
							)
						),
					),
					'17rem',
					'meit-pricing'
				),
			),
			'mist'
		),

		// 7. Warum ME-IT.
		meit_b_section(
			array(
				meit_b_head( 'Warum mit ME-IT', 'Weltklasse-Erkennung. Hilfe aus Hallein.', 'Das Security Operations Center überwacht rund um die Uhr. ME-IT ist Ihr Ansprechpartner vor Ort: richtet ein, stimmt ab, räumt auf und stellt wieder her.' ),
				meit_b_grid(
					array(
						meit_b_card( 'map-pin', 'Vor Ort, wenn es zählt', 'Nach einem Vorfall reicht ein Alarm nicht. Wir kommen vorbei, bereinigen Geräte und bringen Ihren Betrieb wieder zum Laufen.' ),
						meit_b_card( 'user', 'Ein Ansprechpartner', 'Kein Ticket-Pingpong zwischen Hersteller, SOC und IT-Betreuer – wir koordinieren alles für Sie.' ),
						meit_b_card( 'file-check', 'Klare Spielregeln', 'Welche Maßnahmen sofort erlaubt sind und wer wann informiert wird, steht vorher fest – schriftlich.' ),
						meit_b_card( 'backup', 'Backup aus einer Hand', 'EDR und Backup ergänzen sich: Was gestoppt wurde, stellen wir aus geprüften Sicherungen wieder her.' ),
					),
					'14rem'
				),
			)
		),

		// 8. Pflichten & Versicherung.
		meit_b_section(
			array(
				meit_b_head( 'Pflichten & Versicherung', 'Wenn es passiert, zählt jede Stunde', 'Bei einem Sicherheitsvorfall laufen Fristen. Wer früh erkennt, kann sauber dokumentieren und rechtzeitig melden.' ),
				meit_b_stats(
					array(
						array( '24 h', 'Frühwarnung bei erheblichen Sicherheitsvorfällen für Einrichtungen, die unter die EU-Richtlinie NIS2 fallen', true ),
						array( '72 h', 'Frist zur Meldung einer Datenschutzverletzung an die Datenschutzbehörde (Art. 33 DSGVO)', true ),
						array( '24/7', 'Überwachung mit MDR – auch dann, wenn im Betrieb niemand da ist' ),
					),
					'14rem'
				),
				meit_b_text( meit_b_note( 'Auch wer nicht direkt unter NIS2 fällt, spürt die Anforderungen oft als Zulieferer: Größere Kunden verlangen zunehmend Nachweise zur IT-Sicherheit. Und viele Cyber-Versicherer fragen bei Abschluss nach Mehr-Faktor-Anmeldung, Backups und EDR. Mit MDR haben Sie darauf eine dokumentierte Antwort.' ) ),
			),
			'dark'
		),

		// 9. Einführung.
		meit_b_section(
			array(
				meit_b_head( 'Einführung', 'In vier Schritten geschützt' ),
				meit_b_steps(
					array(
						array( 'Security-Check', 'Kostenlos und unverbindlich: Geräte, Konten, Firewall, Backup und Microsoft 365 – wo stehen Sie?' ),
						array( 'Rollout', 'Die Sensoren werden zentral verteilt, in der Randzeit und ohne Unterbrechung Ihres Betriebs.' ),
						array( 'Feinabstimmung', 'In der Lernphase stimmen wir Ausnahmen für Ihre Branchensoftware ab – damit Alarme echt sind.' ),
						array( 'Laufender Schutz', 'Überwachung, Reaktion, Berichte und regelmäßige Reviews mit konkreten Empfehlungen.' ),
					)
				),
				meit_b_buttons( array( array( 'Kostenlosen Security-Check anfragen', $meit_contact ) ) ),
			),
			'mist'
		),

		// 10. FAQ.
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'EDR, MDR & SOC – Fragen und Antworten', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was ist der Unterschied zwischen EDR und Virenschutz?', 'Virenschutz erkennt vor allem bekannte Schadsoftware anhand von Mustern. EDR beobachtet zusätzlich das Verhalten von Programmen und Benutzern, zeichnet Ereignisse auf und kann ein Gerät bei einem Angriff automatisch isolieren. EDR erkennt damit auch Angriffe ohne klassische Schadsoftware.' ),
						array( 'Brauchen kleine Unternehmen wirklich MDR?', 'Gerade kleine Unternehmen haben selten jemanden, der nachts oder am Wochenende Alarme bearbeitet – und genau dann schlagen viele Angreifer zu. MDR schließt diese Lücke, ohne dass Sie ein eigenes Security-Team brauchen.' ),
						array( 'Was passiert nachts, wenn ein Alarm ausgelöst wird?', 'Security-Analysten prüfen den Alarm. Ist es ein echter Angriff, wird er nach dem vereinbarten Ablauf eingedämmt, zum Beispiel durch Isolation des Geräts. Sie und ME-IT werden informiert; Bereinigung und Wiederherstellung übernehmen wir.' ),
						array( 'Darf ein Gerät ohne Rückfrage isoliert werden?', 'Das legen wir vorab gemeinsam fest. Üblich ist, dass Arbeitsplätze bei eindeutigen Angriffen sofort isoliert werden dürfen, während bei kritischen Servern zuerst eine Ansprechperson angerufen wird.' ),
						array( 'Macht EDR die Computer langsamer?', 'Moderne EDR-Sensoren sind auf geringen Ressourcenverbrauch ausgelegt. In der Lernphase stimmen wir Ausnahmen für Ihre Branchensoftware ab, damit nichts ausgebremst oder fälschlich blockiert wird.' ),
						array( 'Welche Geräte werden geschützt?', 'Windows-Arbeitsplätze und Windows-Server sind der Kern. Je nach eingesetzter Lösung lassen sich auch macOS, Linux und Cloud-Dienste wie Microsoft 365 einbinden – das klären wir beim Security-Check.' ),
						array( 'Hilft MDR bei NIS2 oder der Cyber-Versicherung?', 'MDR deckt wichtige Anforderungen ab: Erkennung von Vorfällen, rasche Reaktion und Dokumentation. Es ersetzt aber kein vollständiges Sicherheitskonzept. Wir helfen Ihnen, die Nachweise für Versicherung oder Kunden zusammenzustellen.' ),
						array( 'Ersetzt MDR das Backup?', 'Nein. MDR soll Angriffe stoppen, bevor Schaden entsteht. Gelingt einem Angreifer trotzdem etwas, brauchen Sie ein geprüftes Backup – idealerweise mit einer Kopie, die nicht mitverschlüsselt werden kann.' ),
						array( 'Was kostet EDR bzw. MDR?', 'Abgerechnet wird pro geschütztem Gerät und Monat; die Höhe hängt von der Stufe und der Zahl der Geräte ab. Nach dem kostenlosen Security-Check erhalten Sie ein schriftliches Angebot.' ),
						array( 'Wie schnell ist das eingerichtet?', 'Bei den meisten kleinen und mittleren Betrieben ist der Schutz nach wenigen Tagen aktiv. Danach folgt eine kurze Lernphase, in der wir die Erkennung auf Ihre Umgebung abstimmen.' ),
					)
				),
			)
		),

		// 11. Querverweise.
		meit_c_related( array( 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery', 'it-fuer-ordinationen' ) )
	),
);
