<?php
/**
 * Leistungsseite: KI im Betrieb – Copilot und ChatGPT einführen (neu in 2.51).
 *
 * Wortwahl: „Wir unterstützen Sie bei KI“. Keine Partnerschaft und kein Zertifikat behaupten, solange es
 * keine gibt. Keine Preise und keine Ersparnis in Zahlen.
 *
 * Fakten und Quellen (gelesen am 27. Dezember 2026):
 * - KI-Verordnung (EU) 2024/1689, geändert durch Verordnung (EU) 2026/1744 (in Kraft seit 27. Juli 2026).
 *   Art. 4 KI-Kompetenz gilt seit Februar 2025, seit der Änderung „fördern“ ohne garantiertes Niveau: KPMG
 *   Österreich. Schulen, dokumentieren, Regeln festlegen: WKO. Der Verordnungstext selbst war nicht abrufbar.
 * - Transparenzpflichten seit 2. August 2026, Deepfakes, Chatbots: WKO und WKO Tirol.
 * - Verantwortung, Auftragsverarbeitung, Gratis-Lizenzen, interne Richtlinien: WKO (17.11.2026) und
 *   Datenschutzbehörde (FAQ). Was nicht hineingehört: WKO, KI-Guideline #3.
 * - Betriebsrat: § 96a ArbVG, RIS.
 * - Copilot: Leserechte, kein Training, Fehler möglich, EU-Datengrenze mit Ausnahmen (Flex Routing,
 *   Websuche über Bing), Copilot Chat gegenüber Microsoft 365 Copilot, Lizenzen: Microsoft Learn (Dezember 2026).
 * - Nicht belegt und deshalb nicht behauptet: welche Business-Lizenz Voraussetzung ist, Trainings-Regeln
 *   einzelner ChatGPT-Tarife (openai.com war nicht abrufbar).
 * - 2027 nachsehen: österreichisches Durchführungsgesetz zur KI-Verordnung, Lizenznamen bei Microsoft.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_sources = array(
	array( 'WKO: AI Act – Die KI-Verordnung der EU', 'https://www.wko.at/digitalisierung/ai-act-eu' ),
	array( 'KPMG Österreich: Digital Omnibus on AI (Änderung der KI-Verordnung, Juli 2026)', 'https://kpmg.com/at/de/insights/2026/07/digital-omnibus-on-ai.html' ),
	array( 'WKO Tirol: EU AI Act für Agenturen (Chatbots, Deepfakes, KI-Servicestelle)', 'https://www.wko.at/tirol/information-consulting/werbung-marktkommunikation/eu-ai-act-fuer-agenturen-empfehlung-fg-werbung-tirol' ),
	array( 'WKO: KI und Datenschutz', 'https://www.wko.at/dsgvo4kmu/ki-datenschutz' ),
	array( 'WKO: Kundenbezogene Daten und KI', 'https://www.wko.at/digitalisierung/ki-guidelines/kundenbezogene-daten-und-ki' ),
	array( 'Österreichische Datenschutzbehörde: FAQ zu KI und Datenschutz', 'https://dsb.gv.at/faqs/faqs-zum-thema-ki-und-datenschutz' ),
	array( 'RIS: Arbeitsverfassungsgesetz, § 96a', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10008329' ),
	array( 'Microsoft Learn: Datenschutz und Sicherheit bei Copilot (englisch)', 'https://learn.microsoft.com/en-us/copilot/plan/microsoft-365-copilot-privacy' ),
	array( 'Microsoft Learn: SharePoint auf Copilot vorbereiten (englisch)', 'https://learn.microsoft.com/en-us/sharepoint/get-ready-copilot-sharepoint-advanced-management' ),
	array( 'Microsoft Learn: Copilot Chat und Microsoft 365 Copilot im Überblick (englisch)', 'https://learn.microsoft.com/en-us/copilot/plan/copilot-overview' ),
	array( 'Microsoft Learn: Lizenzen für Copilot (englisch)', 'https://learn.microsoft.com/en-us/copilot/plan/copilot-license-options' ),
	array( 'Microsoft Learn: Flex Routing für EU-Kunden (englisch)', 'https://learn.microsoft.com/en-us/copilot/manage/copilot-flex-routing' ),
	array( 'Microsoft Learn: Websuche in Copilot (englisch)', 'https://learn.microsoft.com/en-us/copilot/plan/manage-public-web-access' ),
);

return array(
	'title'   => 'KI im Betrieb',
	'excerpt' => 'Copilot oder ChatGPT in der Firma einführen: ME-IT räumt vorher die Zugriffsrechte auf, legt mit Ihnen einfache Regeln fest, richtet alles ein und schult Ihr Team ein.',
	'meta'    => array(
		'_meit_kicker'       => 'Für Unternehmen',
		'_meit_hero_title'   => 'KI im Betrieb: Copilot und ChatGPT richtig einführen',
		'_meit_hero_lead'    => 'Wir unterstützen Sie bei KI: Wir richten Copilot oder ChatGPT ein und schulen Ihr Team ein. Bevor die KI in Ihren Ordnern liest, räumen wir dort die Zugriffsrechte auf.',
		'_meit_cta1_text'    => 'Über KI reden',
		'_meit_cta1_url'     => meit_c_url( 'contact' ),
		'_meit_seo_title'    => 'KI im Betrieb: Copilot & ChatGPT einführen | ME-IT',
		'_meit_meta_desc'    => 'Copilot oder ChatGPT in der Firma? ME-IT aus Hallein räumt die Zugriffsrechte auf, legt mit Ihnen Regeln fest, richtet alles ein und schult Ihr Team ein.',
		'_meit_service_name' => 'Einführung von KI im Betrieb (Microsoft 365 Copilot, ChatGPT)',
	),
	'content' => meit_b_join(
		meit_c_service_page(
			array(
				'slug'           => 'ki-im-betrieb',
				'intro_title'    => 'Was vor dem Start zu klären ist',
				'intro'          => array(
					'Vielleicht kopiert bei Ihnen schon jemand Kundenanfragen in ein privates ChatGPT-Konto. Böse gemeint ist das nicht. Sie wissen dann nur nicht mehr, welche Daten das Haus verlassen.',
					'Wir helfen Ihnen, das ordentlich aufzusetzen: ein Werkzeug, das zum Betrieb passt, Firmenkonten und ein paar Regeln, die auf eine Seite passen. Und wenn KI bei einer Aufgabe nichts bringt, sagen wir Ihnen das.',
				),
				'list_title'     => 'Wobei wir helfen',
				'list'           => array(
					'Auswahl: Microsoft 365 Copilot, ChatGPT oder vorerst gar nichts',
					'Zugriffsrechte und Freigaben in SharePoint, OneDrive und Teams aufräumen',
					'Regeln für Ihr Team: Was darf hinein und was nicht?',
					'Firmenkonten, Lizenzen und Einstellungen einrichten',
					'Einschulung mit Beispielen aus Ihrem Arbeitstag',
					'Wiederkehrende Aufgaben automatisieren',
					'Chat-Assistent für Ihre Website',
				),
				'benefits_title' => 'Wofür sich KI im Büro eignet',
				'benefits_lead'  => 'Vier Aufgaben, mit denen man gut anfangen kann.',
				'benefits'       => array(
					array( 'mail', 'E-Mails und Angebote', 'Aus Stichworten wird ein Entwurf. Sie bessern Ton und Zahlen aus und schicken ihn ab.' ),
					array( 'file-check', 'Notizen zusammenfassen', 'Lange Mailverläufe oder Mitschriften aus Besprechungen auf eine halbe Seite kürzen.' ),
					array( 'search', 'In eigenen Unterlagen suchen', 'Mit der passenden Lizenz bezieht Copilot auch Ihre Mails, Dateien und Termine ein.' ),
					array( 'refresh', 'Wiederkehrende Handgriffe', 'Anfragen vorsortieren, Angaben aus Formularen übernehmen oder an Fristen erinnern.' ),
				),
				'extra'          => meit_b_join(
					meit_b_section(
						array(
							meit_b_head( '', 'Copilot oder ChatGPT?', 'Das hängt davon ab, womit Sie heute arbeiten und worauf die KI zugreifen soll.' ),
							meit_b_table(
								array( 'Frage', 'Copilot Chat', 'Microsoft 365 Copilot', 'ChatGPT' ),
								array(
									array( 'Was ist das?', 'Chat, der in passenden Microsoft-365-Lizenzen schon enthalten ist', 'Zusatzlizenz (bei Microsoft „Premium“) mit vollem Umfang in Word, Excel, Outlook und Teams', 'Eigenständiges Werkzeug von OpenAI, unabhängig von Microsoft 365' ),
									array( 'Womit arbeitet es?', 'Vor allem mit Webdaten, dazu mit Inhalten, die Sie mitgeben oder in Outlook und Teams gerade offen haben', 'Auch mit E-Mails, Dateien und Terminen, auf die der jeweilige Benutzer Zugriff hat', 'Mit dem, was Sie eingeben oder hochladen. Was sonst dazukommt, hängt von Tarif und Einstellungen ab.' ),
									array( 'Was ist vorher zu tun?', 'Regeln festlegen, Team einschulen', 'Zusätzlich Freigaben und Zugriffsrechte aufräumen', 'Firmenkonten statt Privatkonten, Tarif und Datenschutz-Bedingungen prüfen' ),
									array( 'Passt für', 'Betriebe mit Microsoft 365, die einmal klein anfangen wollen', 'Betriebe, deren Mails und Dateien schon geordnet in Microsoft 365 liegen', 'Betriebe ohne Microsoft 365 oder mit Aufgaben, die keine Firmendaten brauchen' ),
								),
								'Stand Dezember 2026. Je nach Lizenz geht Copilot in Word und Excel in kleinerem Umfang auch ohne Zusatzlizenz. Microsoft ändert Namen und Lizenzen öfter. Vor einem Kauf sehen wir nach, was gerade gilt.',
								'meit-compare meit-compare--plain'
							),
						)
					),
					meit_b_section(
						array(
							meit_b_head( '', 'Was darf in die KI hinein?', 'Ein Vorschlag, mit dem Sie anfangen können. Gemeinsam passen wir ihn an Ihren Betrieb an.' ),
							meit_b_table(
								array( 'Beispiel', 'Hinein damit?', 'Warum' ),
								array(
									array( 'Stelleninserat, Textidee, allgemeine Frage', 'Ja', 'Da steht nichts Vertrauliches drin.' ),
									array( 'Interne Notizen ohne Namen', 'Nur im Firmenkonto', 'Bei Gratis-Lizenzen nutzt der Hersteller die Eingaben laut WKO üblicherweise auch, um seine KI zu trainieren.' ),
									array( 'Namen, Adressen und Anfragen von Kunden', 'Erst nach Klärung', 'Dafür braucht es eine Rechtsgrundlage und in der Regel einen Auftragsverarbeitervertrag. Oft geht es auch ohne den Namen.' ),
									array( 'Kalkulationen und Geschäftsgeheimnisse', 'Besser nicht', 'Die WKO rät davon ab. Was einmal drin ist, lässt sich nur schwer oder gar nicht mehr löschen.' ),
									array( 'Gesundheitsdaten, Krankmeldungen', 'Nein', 'Für sensible Daten gelten nach Art. 9 DSGVO besonders strenge Regeln.' ),
									array( 'Passwörter und Zugangsdaten', 'Nie', 'Die gehören in den Passwort-Manager.' ),
								),
								'',
								'meit-compare meit-compare--plain'
							),
						),
						'mist',
						'',
						'regeln'
					),
					meit_b_section(
						array(
							meit_b_head( '', 'Was Sie rechtlich wissen sollten', 'Das Wichtigste in Kürze. Für Ihren Einzelfall fragen Sie bitte Ihre Rechtsberatung.' ),
							meit_b_grid(
								array(
									meit_b_card( 'graduation', 'KI-Kompetenz fördern', 'Das verlangt die KI-Verordnung der EU seit Februar 2025 auch von Betrieben, die KI nur einsetzen. Ein bestimmtes Niveau müssen Sie seit der Änderung im Juli 2026 nicht garantieren. Die WKO empfiehlt, Schulungen zu dokumentieren.' ),
									meit_b_card( 'eye', 'KI-Inhalte offenlegen', 'Seit 2. August 2026 gelten Transparenzpflichten. Bilder, Videos und Tonaufnahmen, die fälschlich echt wirken, müssen Sie als künstlich ausweisen. Bei einem Chatbot muss klar sein, dass eine KI antwortet.' ),
									meit_b_card( 'lock', 'Datenschutz bleibt bei Ihnen', 'Verantwortlich ist laut WKO der Betrieb, der die KI einsetzt, auch wenn das Werkzeug von jemand anderem kommt. Die WKO rät zu verbindlichen Regeln für das Team.' ),
									meit_b_card( 'users', 'Mitarbeiter informieren', 'Verarbeitet das Werkzeug auch Daten Ihrer Mitarbeiter, müssen Sie das Team laut WKO darüber informieren. Gibt es einen Betriebsrat, müssen Sie ihn in die Entscheidung einbeziehen. Je nach Werkzeug ist nach § 96a ArbVG auch seine Zustimmung nötig.' ),
								),
								'15rem'
							),
							meit_b_note( 'Erste offizielle Anlaufstelle in Österreich ist die KI-Servicestelle bei der RTR, der Rundfunk und Telekom Regulierungs-GmbH. Um die Technik kümmern wir uns, Rechtsberatung geben wir nicht.' ),
						)
					)
				),
				'faq'            => array(
					array( 'Sieht Copilot dann alles, was in der Firma gespeichert ist?', 'Nein. Copilot zeigt laut Microsoft nur Firmendaten an, für die der jeweilige Benutzer mindestens Leserechte hat. Oft haben aber mehr Leute Zugriff, als man glaubt, etwa durch alte Freigaben. Bisher ist das kaum aufgefallen, weil niemand in diesen Ordnern gesucht hat. Copilot sucht dort mit. Deshalb räumen wir zuerst die Freigaben auf.' ),
					array( 'Werden unsere Eingaben zum Training der KI verwendet?', 'Bei Copilot im Firmenkonto nicht: Microsoft schreibt, dass Ihre Eingaben dort nicht zum Training der Sprachmodelle verwendet werden. Für Agenten und Modelle anderer Anbieter können eigene Bedingungen gelten. Bei anderen Werkzeugen kommt es auf den Tarif und die Einstellungen an. Bei Gratis-Lizenzen ist es laut WKO üblich. Das prüfen wir, bevor bei Ihnen jemand damit arbeitet.' ),
					array( 'Bleiben die Daten in der EU?', 'Nicht in jedem Fall. Microsoft sagt EU-Kunden zu, ihre Daten bei Copilot grundsätzlich in der EU zu verarbeiten, es gibt aber Ausnahmen. Ist die Einstellung „Flex Routing“ eingeschaltet, können Ihre Anfragen bei hoher Auslastung auch in den USA, in Kanada oder in Australien verarbeitet werden. Das lässt sich in der Microsoft-365-Verwaltung abschalten. Auch für Suchanfragen, die Copilot an Bing schickt, gilt die Zusage nicht.' ),
					array( 'Brauchen wir für Copilot eine eigene Lizenz?', 'Copilot Chat ist in passenden Microsoft-365-Lizenzen schon enthalten. Damit Copilot von sich aus auch Ihre Mails, Dateien und Termine einbezieht, braucht es die Zusatzlizenz Microsoft 365 Copilot. Wir schauen nach, was Sie schon haben und wer im Team die Zusatzlizenz wirklich braucht.' ),
					array( 'Können wir uns auf die Antworten verlassen?', 'Nein, nicht blind. Eine KI kann falsche Zahlen oder erfundene Quellen liefern und klingt dabei überzeugend. Auch Microsoft schreibt, dass die Antworten nicht garantiert stimmen. In Ihre Regeln gehört deshalb der Satz: Ein Mensch liest drüber, bevor etwas hinausgeht.' ),
				),
				'related'        => array( 'windows-server-office-365', 'it-risikoanalyse-fuer-unternehmen', 'securepoint-firewall-it-security' ),
			)
		),
		meit_c_sources_section( $meit_sources, 'Stand der Angaben: Dezember 2026. Keine Rechtsberatung.' )
	),
);
