<?php
/**
 * Neue Seite: Übersicht der kostenlosen Selbsttests und Rechner.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'IT-Sicherheit selbst testen',
	'excerpt' => 'Kostenlose Online-Tools von ME-IT: IT-Sicherheits-Check, NIS2-Check, E-Mail-Check, Website-Check, Support-Ende-Check, Backup-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner und IT-Lexikon – ohne Anmeldung. Auf Wunsch alle Ergebnisse im Sicherheitsprofil, nur in Ihrem Browser.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Kostenlos · ohne Anmeldung',
		'_meit_hero_title' => 'IT-Sicherheit selbst testen. <em>Kostenlos und in Minuten.</em>',
		'_meit_hero_lead'  => 'Wo steht Ihr Betrieb bei der IT-Sicherheit? Betrifft Sie NIS2? Kann man Ihren E-Mail-Absender fälschen? Ist Ihre Website sicher eingerichtet? Bekommt Ihre Software noch Updates? Übersteht Ihr Backup den Ernstfall? Erkennen Sie Phishing? Wie stark sind Ihre Passwörter – und was würde ein Ausfall kosten? Hier finden Sie die Antworten, ohne Anmeldung.',
		'_meit_cta1_text'  => 'Zu den Tools',
		'_meit_cta1_url'   => '#tools',
		'_meit_seo_title'  => 'Kostenlose IT-Sicherheits-Tools & Selbsttests | ME-IT Hallein',
		'_meit_meta_desc'  => 'IT-Sicherheit selbst testen: Sicherheits-Check, NIS2-Check, E-Mail- und Website-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner. Kostenlos, ohne Anmeldung.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Hier finden Sie alle kostenlosen Selbsttests von ME-IT: den <strong>IT-Sicherheits-Check</strong> mit zehn Fragen für Betriebe, den <strong>NIS2-Check</strong> zum NISG 2026, den <strong>E-Mail-Check</strong> für SPF, DKIM und DMARC Ihrer Domain, den <strong>Website-Check</strong> für Zertifikat, HTTPS und Schutz-Header, den <strong>Support-Ende-Check</strong> für Windows, Server und Office, den <strong>Backup-Check</strong> nach der 3-2-1-1-0-Regel, den <strong>Phishing-Test</strong> mit neun typischen Mails und SMS, den <strong>Passwort-Check</strong> mit Passphrasen-Generator, den <strong>Ausfallkosten-Rechner</strong> und das <strong>IT-Lexikon</strong> zum Nachschlagen. Alle Tools funktionieren ohne Anmeldung, und auf unserem Server wird nichts gespeichert. Wer möchte, sammelt die Ergebnisse im <strong>Sicherheitsprofil</strong> – mit Gesamtbild und den nächsten Schritten, gespeichert nur im eigenen Browser.' )
		),
		meit_b_section(
			array(
				meit_b_head( 'Selbst testen', 'Elf Werkzeuge, ein Ziel: weniger Risiko' ),
				meit_b_grid(
					array(
						meit_b_card( 'target', 'IT-Sicherheits-Check', array( 'Zehn Fragen zu Backup, Updates, Firewall und Zwei-Faktor-Anmeldung. Ergebnis von 0 bis 100 und die drei wichtigsten nächsten Schritte.', '<strong>Dauer:</strong> rund 2 Minuten' ), 'Check starten', meit_c_url( 'it-sicherheitscheck' ) ),
						meit_b_card( 'file-check', 'NIS2-Check', array( 'Fällt Ihr Betrieb unter das NISG 2026? Branche und Größe angeben – Einstufung, Fristen und Pflichten sehen.', '<strong>Dauer:</strong> rund 2 Minuten' ), 'Jetzt prüfen', meit_c_url( 'nis2-check' ) ),
						meit_b_card( 'mail-check', 'E-Mail-Check', array( 'Kann man Ihre Absenderadresse fälschen? Domain eingeben – SPF, DKIM und DMARC werden geprüft, mit Lösungsvorschlag.', '<strong>Ergebnis:</strong> in Sekunden' ), 'Domain prüfen', meit_c_url( 'e-mail-check' ) ),
						meit_b_card( 'web-check', 'Website-Check', array( 'Wie sicher ist Ihre Website eingerichtet? Adresse eingeben – Zertifikat, HTTPS, HSTS und Schutz-Header werden geprüft.', '<strong>Ergebnis:</strong> in Sekunden' ), 'Website prüfen', meit_c_url( 'website-check' ) ),
						meit_b_card( 'calendar-check', 'Support-Ende-Check', array( 'Bekommen Windows, Server und Office noch Sicherheitsupdates? Software anhaken – Termine, Zeitstrahl und nächster Schritt.', '<strong>Dauer:</strong> 1 Minute' ), 'Jetzt prüfen', meit_c_url( 'support-ende-check' ) ),
						meit_b_card( 'backup', 'Backup-Check', array( 'Übersteht Ihre Datensicherung Trojaner, Brand und Defekt? Speicherorte anhaken – Ergebnis nach 3-2-1-1-0 und Dauer der Wiederherstellung.', '<strong>Dauer:</strong> rund 2 Minuten' ), 'Backup prüfen', meit_c_url( 'backup-check' ) ),
						meit_b_card( 'hook', 'Phishing-Test', array( 'Neun typische Mails und SMS: echt oder Falle? Danach sehen Sie die Warnzeichen direkt in der Nachricht markiert.', '<strong>Dauer:</strong> rund 3 Minuten' ), 'Test starten', meit_c_url( 'phishing-test' ) ),
						meit_b_card( 'key', 'Passwort-Check', array( 'Wie lange bräuchte ein Angreifer für Ihr Passwort? Mit konkreten Tipps und einem Generator für sichere Passphrasen.', '<strong>Ergebnis:</strong> sofort' ), 'Passwort testen', meit_c_url( 'passwort-check' ) ),
						meit_b_card( 'calculator', 'Ausfallkosten-Rechner', array( 'Was kostet eine Stunde Stillstand in Ihrem Betrieb? Mitarbeitende, Dauer und Stundensatz einstellen – das Ergebnis rechnet live mit.', '<strong>Dauer:</strong> 1 Minute' ), 'Jetzt rechnen', '#ausfallrechner' ),
						meit_b_card( 'book', 'IT-Lexikon', array( 'Fachbegriffe von 3-2-1-Regel bis Zero-Day, kurz und verständlich erklärt – mit Links zu den passenden Themen.', '<strong>Zum Nachschlagen</strong>' ), 'Begriffe nachschlagen', meit_c_url( 'it-lexikon' ) ),
						meit_b_card( 'alert', 'IT-Notfall', array( 'Hackerangriff, verschlüsselte Daten, Phishing-Klick oder Datenverlust: Sofortmaßnahmen zum Abhaken – und direkte Hilfe.', '<strong>Im Ernstfall:</strong> sofort' ), 'Erste Hilfe', meit_c_url( 'it-notfall' ) ),
					)
				),
			),
			'',
			'',
			'tools'
		),
		meit_b_section(
			array(
				meit_b_dynamic(
					'meit/sicherheitsprofil',
					array(
						'align' => 'wide',
					)
				),
			),
			'mist',
			'',
			'sicherheitsprofil'
		),
		meit_b_section(
			array(
				meit_b_dynamic(
					'meit/ausfallrechner',
					array(
						'align' => 'wide',
						'title' => 'Was würde ein Ausfall Ihren Betrieb kosten?',
					)
				),
			),
			'mist',
			'',
			'ausfallrechner'
		),
		meit_b_section(
			array(
				meit_b_head( 'Und dann?', 'Ein Test ersetzt keinen Blick vor Ort', 'Online-Tools zeigen, wo es haken könnte. Ob Backup, Firewall und Microsoft 365 wirklich passen, sieht man erst, wenn man nachsieht – das übernehmen wir gerne.' ),
				meit_b_steps(
					array(
						array( 'Selbst testen', 'Mit den Tools auf dieser Seite sehen Sie in wenigen Minuten, wo Sie stehen.' ),
						array( 'Kurzes Gespräch', 'Wir besprechen Ihre Ergebnisse am Telefon – kostenlos und unverbindlich.' ),
						array( 'IT-Risikoanalyse', 'Auf Wunsch prüfen wir Ihre IT vor Ort und zeigen, was wirklich zählt.' ),
						array( 'Klarer Plan', 'Sie bekommen eine Liste mit Maßnahmen, Aufwand und Reihenfolge.' ),
					)
				),
				meit_b_buttons(
					array(
						array( 'IT-Risikoanalyse ansehen', meit_c_url( 'it-risikoanalyse-fuer-unternehmen' ) ),
						array( 'Kontakt aufnehmen', meit_c_url( 'contact' ), 'outline' ),
					)
				),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zu den Tools', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Kosten die Tools etwas?', 'Nein. Alle Tools auf dieser Seite sind kostenlos und ohne Anmeldung nutzbar.' ),
						array( 'Werden meine Eingaben gespeichert?', 'Auf unserem Server nicht. Fast alle Tools – auch der Support-Ende- und der Backup-Check – werten nur in Ihrem Browser aus, es wird nichts übertragen. Ausnahmen sind der E-Mail- und der Website-Check: Sie schicken die eingegebene Domain an unseren Server, der damit öffentliche DNS-Einträge abfragt beziehungsweise die Startseite abruft – gespeichert wird dabei nichts. Die Tools setzen keine Cookies.' ),
						array( 'Was ist das Sicherheitsprofil?', 'Eine Übersicht über alle Ihre Selbsttests: welcher Test wie ausgefallen ist, ein Gesamtbild und die wichtigsten nächsten Schritte – zum Ausdrucken oder als PDF. Es entsteht nur, wenn Sie bei einem Test auf „Im Profil merken“ klicken. Gespeichert wird dann ausschließlich im Speicher Ihres Browsers (localStorage), nicht bei uns; andere Geräte sehen es nicht. Mit „Profil löschen“ ist es wieder weg.' ),
						array( 'Für wen sind die Tools gedacht?', 'Sicherheits-Check und Ausfallkosten-Rechner richten sich an kleine und mittlere Betriebe, Ordinationen, Kanzleien und Vereine. Der NIS2-Check hilft Geschäftsführungen bei der Frage, ob das NISG 2026 gilt, E-Mail- und Website-Check allen, die eine eigene Domain für Mails oder Website nutzen, der Support-Ende-Check allen, die Windows-PCs oder einen Server betreiben. Phishing-Test und Passwort-Check passen genauso für zuhause.' ),
						array( 'Kann ich die Tools mit meinem Team nutzen?', 'Gerne – schicken Sie den Link einfach weiter. Der Phishing-Test eignet sich gut als Einstieg für eine Teambesprechung. Wenn Sie tiefer gehen wollen, bieten wir Awareness-Schulungen für Ihr Team an.' ),
					)
				),
			),
			'mist'
		)
	),
);
