<?php
/**
 * Startseite.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Startseite',
	'excerpt' => 'Wir betreuen die IT von Betrieben, Ordinationen und Privatkunden in Hallein, Salzburg und im Tennengau, vom Microsoft-365-Postfach bis zur Firewall. Mit einem Ansprechpartner, der Ihre IT kennt und den Sie direkt anrufen können.',
	'meta'    => array(
		'_meit_hero_style' => 'home',
		'_meit_kicker'     => meit_home_hero_defaults()['kicker'],
		'_meit_hero_title' => meit_home_hero_defaults()['title'],
		'_meit_cta1_text'  => 'Beratung vereinbaren',
		'_meit_cta1_url'   => meit_c_url( 'contact' ),
		'_meit_seo_title'  => 'IT-Betreuung Salzburg, Hallein & Tennengau | ME-IT',
		'_meit_meta_desc'  => 'IT-Dienstleister aus Hallein: IT-Betreuung, IT-Sicherheit mit EDR/MDR, Backup, Microsoft 365, Server und Netzwerk für Betriebe in Salzburg und im Tennengau.',
	),
	'content' => meit_b_join(
		// Laufschrift direkt unter dem Seitenkopf.
		meit_b_ticker( 'IT-Betreuung · Cyber Security · Backup & Recovery · Microsoft 365 · Netzwerk & WLAN · Telefonie · Hallein · Tennengau · Salzburg' ),
		// Logo-Video der bisherigen meit.at neben dem türkisen ME-IT-Kasten mit „Kurz gesagt“ und den Leistungen (seit 2.40).
		// Die Problem-Karten („IT-Probleme kosten mehr, als man denkt“) stehen seit 2.26.5 auf „Dienstleistungen“.
		meit_b_section(
			array(
				meit_b_columns(
					array(
						array( meit_b_dynamic( 'meit/logo-video' ), '48%' ),
						array(
							meit_b_brandbox(
								'Ihr IT-Dienstleister aus Hallein',
								'ME-IT ist ein IT-Dienstleister aus Hallein. Wir betreuen die IT von kleinen und mittleren Betrieben, Ordinationen und Privatkunden in Salzburg und im Tennengau, mit einem festen Ansprechpartner statt einer Hotline.',
								// Die Leistungen wie im Kasten der bisherigen meit.at, jeweils mit Link zur Seite.
								array(
									array( 'IT-Betreuung & IT-Support', meit_c_url( 'services' ) ),
									array( 'IT-Sicherheit & Firewall', meit_c_url( 'securepoint-firewall-it-security' ) ),
									array( 'EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ) ),
									array( 'Microsoft 365 & Cloud', meit_c_url( 'windows-server-office-365' ) ),
									array( 'Backup & Datensicherung', meit_c_url( 'cloud-backup-disaster-recovery' ) ),
									array( 'Server & Virtualisierung', meit_c_url( 'virtualisierung' ) ),
									array( 'Netzwerk & WLAN', meit_c_url( 'netzwerk-wlan-loesungen' ) ),
									array( 'Telefonanlagen & VoIP', meit_c_url( 'voip-video-kommunikation' ) ),
									array( 'Drucker & Plotter', meit_c_url( 'drucker-plotter-service-hallein-salzburg' ) ),
									array( 'Videoüberwachung', meit_c_url( 'videoueberwachung-zuhause' ) ),
								)
							),
							'52%',
						),
					),
					'meit-brandintro'
				),
			),
			'',
			'',
			'kurz-gesagt'
		),
		// Satz-Wegweiser: „Ich suche IT-Hilfe für … und brauche …“ (neu in 2.37).
		meit_b_section( meit_b_dynamic( 'meit/wegweiser', array( 'align' => 'wide' ) ) ),
		// Statement: wird dunkel, bleibt stehen, Text füllt sich.
		meit_b_statement(
			'',
			'Mit Servern, Backup und Microsoft 365 müssen Sie sich nicht auskennen. <em>Wir schon.</em> Und wenn doch einmal etwas klemmt, rufen Sie direkt bei uns an statt bei einer Hotline.'
		),
		// Leistungen als große Liste.
		meit_b_section(
			array(
				// Kopf als Rundum-Kreis: Leistungen kreisen um das Logo (neu in 2.37).
				meit_b_dynamic(
					'meit/rundum',
					array(
						'align'   => 'wide',
						'btnText' => '',
					)
				),
				meit_b_biglist(),
				meit_b_buttons(
					array(
						array( 'Alle Dienstleistungen', meit_c_url( 'services' ) ),
						array( 'Für Privatkunden', meit_c_url( 'privatkunden' ), true ),
					)
				),
			),
			'mist',
			'',
			'',
			'wave-top'
		),
		// Managed Security.
		meit_b_section(
			array(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Neu bei ME-IT', 'eyebrow' ),
								meit_b_h( 'EDR, MDR &amp; SOC für kleine und mittlere Unternehmen' ),
								meit_b_p( 'Angriffe kommen, wenn niemand hinsieht: 88 Prozent der Ransomware wurde außerhalb der Geschäftszeiten ausgelöst (Sophos, Active Adversary Report 2026).' ),
								meit_b_p( 'Klassischer Virenschutz erkennt bekannte Schadsoftware. Moderne Angriffe nutzen aber gestohlene Passwörter und Bordmittel von Windows. Endpoint Detection &amp; Response erkennt verdächtiges Verhalten, Managed Detection &amp; Response sorgt dafür, dass rund um die Uhr jemand reagiert.' ),
								meit_b_buttons(
									array(
										array( 'Managed Security ansehen', meit_c_url( 'edr-mdr-soc' ) ),
										array( 'IT-Sicherheits-Check (2 Min.)', meit_c_url( 'it-sicherheitscheck' ), true ),
									)
								),
							),
							'55%',
						),
						array(
							meit_b_list(
								array(
									'<strong>EDR</strong> auf allen Rechnern und Servern',
									'<strong>24/7-Überwachung</strong> durch Security-Analysten',
									'<strong>Isolation</strong> befallener Geräte aus der Ferne',
									'<strong>Wiederherstellung</strong> und Bericht durch ME-IT',
								),
								'meit-checklist'
							),
							'45%',
						),
					),
					'meit-split'
				),
			),
			'dark'
		),
		// Schutzschichten-Ring (neu in 2.37).
		meit_b_section( meit_b_dynamic( 'meit/schutzschichten', array( 'align' => 'wide' ) ) ),
		// Für wen wir arbeiten: Horizontal-Scroll.
		meit_b_hscroll(
			array(
				meit_b_h( 'Für Betriebe, Praxen, Gründer und für zuhause' ),
				meit_b_p( 'Jeder Betrieb tickt anders. Deshalb gibt es bei uns keine Pakete von der Stange, sondern IT, die zu Ihrem Alltag passt.' ),
				meit_b_buttons( array( array( 'Gespräch vereinbaren', meit_c_url( 'contact' ) ) ) ),
			),
			array(
				meit_b_spot( 'hero-services', 'Unternehmen & KMU', 'Ihre externe IT-Abteilung', 'Monitoring, Updates, Support und Dokumentation, mit festen Leistungen und planbaren Kosten.', 'Laufende IT-Betreuung', meit_c_url( 'services' ) ),
				meit_b_spot( 'hero-ordination', 'Ordinationen & Praxen', 'Praxis-IT ohne Stillstand', 'Wartung außerhalb der Sprechstunde, geprüfte Backups und Datenschutz, der zu Gesundheitsdaten passt.', 'IT für Ordinationen', meit_c_url( 'it-fuer-ordinationen' ), 90 ),
				meit_b_spot( 'hero-neugruender', 'Neugründer & Start-ups', 'Vom ersten Tag an professionell', 'E-Mail, Microsoft 365, Laptops und Sicherheit, so eingerichtet, dass es mitwächst.', 'IT für Neugründer', meit_c_url( 'neugruender' ) ),
				meit_b_spot( 'hero-hardware', 'Hardware', 'Geräte, die sofort funktionieren', 'PCs, Laptops, Server und Netzwerktechnik: ausgewählt, eingerichtet und danach betreut.', 'Hardware-Verkauf', meit_c_url( 'hardware-verkauf' ), 30 ),
				meit_b_spot( 'hero-privat', 'Privatkunden', 'Hilfe für zuhause', 'PC- und Laptop-Service, WLAN im ganzen Haus, Backups für Fotos und Videoüberwachung.', 'Für Privatkunden', meit_c_url( 'privatkunden' ), 60 ),
			),
			'fuer-wen'
		),
		// Der Mensch dahinter. (Die Logo-Szene steht seit 2.26.5 auf „Über uns“.)
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/ansprechpartner', array( 'align' => 'wide', 'text' => 'Bei ME-IT sprechen Sie nicht mit einer Hotline, sondern mit mir. Ich kenne Ihre IT, weil ich sie selbst eingerichtet habe. Und ich sage Ihnen ehrlich, wenn etwas nicht nötig ist.' ) ),
			),
			'mist'
		),
		// Warum ME-IT (zusammengelegt mit „Ihre externe IT-Abteilung“) + Referenzen.
		meit_b_section(
			array(
				meit_b_head(
					'',
					'Was Sie von ME-IT erwarten können',
					'Wir kümmern uns laufend um Ihre IT, nicht erst, wenn es brennt. Vor Ort sind wir in Hallein, im Tennengau und in der Stadt Salzburg. Vieles erledigen wir per sicherer Fernwartung.'
				),
				meit_b_grid(
					array(
						meit_b_card( 'user', 'Ein Ansprechpartner', 'Sie rufen direkt an und erklären Ihr Problem einmal, nicht dreimal in einer Warteschleife.' ),
						meit_b_card( 'refresh', 'Wartung mit Plan', 'Server, Arbeitsplätze, Backups und Netzwerk werden laufend überwacht. Updates und Umstellungen legen wir in Randzeiten, abgestimmt mit Ihnen.' ),
						meit_b_card( 'users', 'Entlastung', 'Sie telefonieren nicht mehr mit vier Firmen. Wir koordinieren Provider, Softwarehersteller und Lieferanten.' ),
						meit_b_card( 'check-circle', 'Ehrlich und planbar', 'Wir sagen, was bleiben kann und was ersetzt gehört. Leistungen und monatliche Kosten stehen vorher schriftlich fest.' ),
					),
					'14rem'
				),
				meit_b_buttons( array( array( 'So funktioniert laufende IT-Betreuung', meit_c_url( 'services' ) ) ) ),
				meit_b_p( 'Unter anderem betreuen wir', 'eyebrow', 'center' ),
				meit_b_logos( array( 'logo-stangl', 'logo-cleanos' ) ),
			)
		),
		// Kurz-Check mit sechs Fragen (bis 2.53 im Seitenkopf), gleich darunter die ausführlichen Selbsttests.
		meit_b_section( meit_b_dynamic( 'meit/kurz-check', array( 'align' => 'wide' ) ) ),
		// Vier Selbsttests als Reihe (alle Werkzeuge auf „IT-Sicherheit selbst testen“).
		meit_c_tools_row( 'check,mail,backup,phish', 'Wo steht Ihre IT? Finden Sie es selbst heraus.', 'mist' ),
		// Sicherheitslage live: die drei neuesten Warnungen von CERT.at (neu in 2.26.5).
		meit_b_section(
			meit_b_dynamic(
				'meit/warnungen',
				array(
					'align' => 'wide',
					'style' => 'compact',
					'count' => 3,
					'title' => 'Gerade aktuell: Warnungen von CERT.at',
				)
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'So starten wir' ),
				meit_b_steps(
					array(
						array( 'Kennenlernen', 'Ein kurzes Gespräch, telefonisch oder bei Ihnen: Was läuft, was nervt, was ist geplant?' ),
						array( 'IT-Check vor Ort', 'Wir sehen uns Geräte, Netzwerk, Sicherung und Lizenzen an. Unverbindlich.' ),
						array( 'Klares Angebot', 'Schriftlich: was wir übernehmen, was ersetzt gehört und was es monatlich kostet.' ),
						array( 'Laufende Betreuung', 'Monitoring, Updates, Support und ein Ansprechpartner, der Ihre IT kennt.' ),
					)
				),
			),
			'mist'
		),
		// IT-Wort der Woche (neu in 2.37).
		meit_b_section( meit_b_dynamic( 'meit/wort-der-woche', array( 'align' => 'wide' ) ) ),
		// Erscheint erst, wenn Ratgeber-Artikel veröffentlicht sind.
		meit_b_dynamic(
			'meit/ratgeber',
			array(
				'align'   => 'wide',
				'count'   => 3,
				'eyebrow' => '',
				'title'   => 'Aus dem Ratgeber',
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Für welche Unternehmen ist ME-IT der richtige Partner?', 'Für kleine und mittlere Betriebe, Ordinationen, Kanzleien, Handwerks- und Gewerbebetriebe sowie Gründer in Hallein, Salzburg und im Tennengau, die keine eigene IT-Abteilung haben oder ihre IT-Abteilung entlasten wollen. Privatkunden helfen wir ebenso: mit PC- und Laptop-Service, WLAN, Backups und Videoüberwachung.' ),
						array( 'Woran erkenne ich einen guten IT-Dienstleister?', 'Er ist erreichbar, wenn etwas steht. Er hält schriftlich fest, was betreut wird und welche Reaktionszeiten gelten. Er prüft Backups, indem er etwas zurückspielt. Und er erklärt Ihnen verständlich, was er tut und warum. Diese Punkte können Sie bei jedem Anbieter abfragen, auch bei uns.' ),
						array( 'Was kostet IT-Betreuung in Salzburg?', 'Laufende Betreuung wird meist als monatliche Pauschale pro Arbeitsplatz und Server abgerechnet, Projekte nach Aufwand. Bei uns erhalten Sie nach einem kurzen IT-Check ein schriftliches Angebot mit klar definierten Leistungen. So wissen Sie vorher, was es kostet.' ),
						array( 'In welchen Orten sind Sie vor Ort?', 'Unser Sitz ist in Hallein. Wir betreuen Kunden im ganzen Tennengau, etwa in Oberalm, Puch, Adnet, Bad Vigaun, Kuchl, Golling und Abtenau, und in der Stadt Salzburg und Umgebung. Vieles erledigen wir zusätzlich per sicherer Fernwartung. Alle Orte finden Sie auf der Seite <a href="' . meit_c_url( 'it-betreuung-tennengau' ) . '">Einsatzgebiet</a>.' ),
						array( 'Wie schnell helfen Sie bei einer Störung?', 'Sie erreichen uns direkt telefonisch. Viele Störungen lösen wir sofort per Fernwartung; für Einsätze vor Ort sind die Wege im Tennengau kurz. Verbindliche Reaktionszeiten legen wir im Wartungsvertrag fest.' ),
						array( 'Verkaufen Sie auch Hardware?', 'Ja. Wir beraten Sie, besorgen PCs, Laptops, Server, NAS und Netzwerktechnik und richten alles so ein, dass es zu Ihrer bestehenden IT passt und vom ersten Tag an betreut wird.' ),
					)
				),
			)
		)
	),
);
