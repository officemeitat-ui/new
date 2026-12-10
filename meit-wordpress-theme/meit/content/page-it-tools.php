<?php
/**
 * Neue Seite: Übersicht der kostenlosen Selbsttests und Rechner.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'IT-Sicherheit selbst testen',
	'excerpt' => 'Kostenlose Online-Tools von ME-IT: IT-Sicherheits-Check, NIS2-Check, E-Mail-Check, Website-Check, Support-Ende-Check, Backup-Check, Microsoft-365-Check, Netzwerk- & WLAN-Check, Cyberversicherungs-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner und IT-Lexikon, alle ohne Anmeldung. Auf Wunsch alle Ergebnisse im Sicherheitsprofil, nur in Ihrem Browser.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Kostenlos · ohne Anmeldung',
		'_meit_hero_title' => 'IT-Sicherheit selbst testen. <em>Kostenlos und in Minuten.</em>',
		'_meit_hero_lead'  => 'Wo steht Ihr Betrieb bei der IT-Sicherheit? Betrifft Sie NIS2? Kann man Ihren E-Mail-Absender fälschen? Ist Ihre Website sicher eingerichtet? Bekommt Ihre Software noch Updates? Übersteht Ihr Backup den Ernstfall? Sind Sie bereit für den Fragebogen der Cyberversicherung? Erkennen Sie Phishing? Wie stark sind Ihre Passwörter? Was würde ein Ausfall kosten? Hier finden Sie die Antworten, ohne Anmeldung.',
		'_meit_cta1_text'  => 'Zu den Tools',
		'_meit_cta1_url'   => '#tools',
		'_meit_seo_title'  => 'Kostenlose IT-Sicherheits-Tools & Selbsttests | ME-IT Hallein',
		'_meit_meta_desc'  => 'IT-Sicherheit selbst testen: Sicherheits-Check, NIS2-Check, E-Mail- und Website-Check, Phishing-Test, Passwort-Check und mehr. Kostenlos, ohne Anmeldung.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Hier finden Sie alle kostenlosen Selbsttests von ME-IT: den <strong>IT-Sicherheits-Check</strong> mit zehn Fragen für Betriebe, den <strong>NIS2-Check</strong> zum NISG 2026, den <strong>E-Mail-Check</strong> für SPF, DKIM und DMARC Ihrer Domain, den <strong>Website-Check</strong> für Zertifikat, HTTPS und Schutz-Header, den <strong>Support-Ende-Check</strong> für Windows, Server und Office, den <strong>Backup-Check</strong> nach der 3-2-1-1-0-Regel, den <strong>Microsoft-365-Check</strong> für die wichtigsten Einstellungen in Microsoft 365, den <strong>Netzwerk- &amp; WLAN-Check</strong> für Router, Firewall und WLAN, den <strong>Cyberversicherungs-Check</strong> zur Vorbereitung auf den Fragebogen der Versicherung, den <strong>Phishing-Test</strong> mit neun typischen Mails und SMS, den <strong>Passwort-Check</strong> mit Passphrasen-Generator, den <strong>Ausfallkosten-Rechner</strong> und das <strong>IT-Lexikon</strong> zum Nachschlagen. Alle Tools funktionieren ohne Anmeldung, und auf unserem Server wird nichts gespeichert. Wer möchte, sammelt die Ergebnisse im <strong>Sicherheitsprofil</strong>. Es zeigt ein Gesamtbild und die nächsten Schritte und wird nur im eigenen Browser gespeichert.' )
		),
		// Alle Werkzeuge als Vitrine mit Live-Vorschauen (Block meit/werkzeuge), dazu der IT-Notfall als ganze Zeile.
		meit_b_section(
			meit_b_dynamic(
				'meit/werkzeuge',
				array(
					'align'   => 'wide',
					'eyebrow' => '',
					'title'   => 'Alle Werkzeuge, ein Ziel: weniger Risiko',
					'intro'   => 'Klicken Sie auf ein Werkzeug, um es zu starten. Fast alle werten nur in Ihrem Browser aus, auf unserem Server wird nichts gespeichert.',
					'button'  => '',
					'tools'   => 'check,mail,web,phish,nis2,backup,m365,pass,eol,cyber,netz,cost,lex,profil,notfall',
				)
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
				meit_b_head( '', 'Ein Test ersetzt keinen Blick vor Ort', 'Online-Tools zeigen, wo es haken könnte. Ob Backup, Firewall und Microsoft 365 wirklich passen, sieht man erst, wenn man nachsieht. Das übernehmen wir gerne.' ),
				meit_b_steps(
					array(
						array( 'Selbst testen', 'Mit den Tools auf dieser Seite sehen Sie in wenigen Minuten, wo Sie stehen.' ),
						array( 'Kurzes Gespräch', 'Wir besprechen Ihre Ergebnisse am Telefon, kostenlos und unverbindlich.' ),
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
				meit_b_head( '', 'Häufige Fragen zu den Tools', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Kosten die Tools etwas?', 'Nein. Alle Tools auf dieser Seite sind kostenlos und ohne Anmeldung nutzbar.' ),
						array( 'Werden meine Eingaben gespeichert?', 'Auf unserem Server nicht. Fast alle Tools, auch der Support-Ende- und der Backup-Check, werten nur in Ihrem Browser aus, es wird nichts übertragen. Ausnahmen sind der E-Mail- und der Website-Check: Sie schicken die eingegebene Domain an unseren Server, der damit öffentliche DNS-Einträge abfragt beziehungsweise die Startseite abruft. Gespeichert wird dabei nichts. Die Tools setzen keine Cookies.' ),
						array( 'Was ist das Sicherheitsprofil?', 'Eine Übersicht über alle Ihre Selbsttests zum Ausdrucken oder als PDF: welcher Test wie ausgefallen ist, ein Gesamtbild und die wichtigsten nächsten Schritte. Es entsteht nur, wenn Sie bei einem Test auf „Im Profil merken“ klicken. Gespeichert wird dann ausschließlich im Speicher Ihres Browsers (localStorage), nicht bei uns; andere Geräte sehen es nicht. Mit „Profil löschen“ ist es wieder weg.' ),
						array( 'Für wen sind die Tools gedacht?', 'Sicherheits-Check und Ausfallkosten-Rechner richten sich an kleine und mittlere Betriebe, Ordinationen, Kanzleien und Vereine. Der NIS2-Check hilft Geschäftsführungen bei der Frage, ob das NISG 2026 gilt, E-Mail- und Website-Check allen, die eine eigene Domain für Mails oder Website nutzen, der Support-Ende-Check allen, die Windows-PCs oder einen Server betreiben. Phishing-Test und Passwort-Check passen genauso für zuhause.' ),
						array( 'Kann ich die Tools mit meinem Team nutzen?', 'Gerne. Schicken Sie den Link einfach weiter. Der Phishing-Test eignet sich gut als Einstieg für eine Teambesprechung. Wenn Sie tiefer gehen wollen, bieten wir Awareness-Schulungen für Ihr Team an.' ),
					)
				),
			),
			'mist'
		)
	),
);
