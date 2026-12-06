<?php
/**
 * Startseite.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Startseite',
	'excerpt' => 'Wir betreuen die IT von Betrieben, Ordinationen und Privatkunden in Hallein, Salzburg und im Tennengau – vom Microsoft-365-Postfach bis zur Firewall. Mit einem Ansprechpartner, der Ihre IT kennt und den Sie direkt anrufen können.',
	'meta'    => array(
		'_meit_hero_style' => 'home',
		'_meit_kicker'     => 'IT-Dienstleister aus Hallein',
		'_meit_hero_title' => 'IT-Betreuung für Salzburg & Tennengau, die <em>einfach funktioniert</em>.',
		'_meit_cta1_text'  => 'Beratung vereinbaren',
		'_meit_cta1_url'   => meit_c_url( 'contact' ),
		'_meit_seo_title'  => 'IT-Betreuung Salzburg, Hallein & Tennengau | ME-IT',
		'_meit_meta_desc'  => 'IT-Dienstleister aus Hallein: laufende IT-Betreuung, IT-Sicherheit mit EDR/MDR, Backup, Microsoft 365, Server und Netzwerk für Betriebe in Salzburg und im Tennengau.',
	),
	'content' => meit_b_join(
		// Laufschrift direkt unter dem Seitenkopf.
		meit_b_ticker( 'IT-Betreuung · Cyber Security · Backup & Recovery · Microsoft 365 · Netzwerk & WLAN · Telefonie · Hallein · Tennengau · Salzburg' ),
		// Kurz gesagt + Problem als Stapel-Karten.
		meit_b_section(
			array(
				meit_b_answer( 'ME-IT ist ein IT-Dienstleister aus Hallein. Wir übernehmen für kleine und mittlere Betriebe, Ordinationen und Privatkunden in Salzburg und im Tennengau die laufende IT-Betreuung: Updates, Backups, IT-Sicherheit, Microsoft 365, Server, Netzwerk und Telefonie – mit einem festen Ansprechpartner statt einer Hotline.' ),
				meit_b_head(
					'Warum betreute IT',
					'IT-Probleme kosten mehr, als man denkt',
					'Ein Server, der nicht startet. Ein Backup, das seit Wochen nicht mehr läuft. Ein Klick auf die falsche Mail. Die meisten dieser Probleme kündigen sich an – wenn jemand hinschaut.'
				),
				meit_b_stack(
					array(
						array( '01', 'Ungeplante Ausfälle', 'Jede Stunde Stillstand trifft Umsatz, Termine und Nerven. Oft hätte eine volle Festplatte oder ein überfälliges Update vorher gewarnt – wenn jemand die Warnung gesehen hätte.' ),
						array( '02', 'Sicherheitslücken', 'Veraltete Systeme und Passwörter ohne zweiten Faktor sind das häufigste Einfallstor für Erpressungs-Software und Datendiebstahl. Das Schließen kostet einen Bruchteil dessen, was ein Vorfall kostet.' ),
						array( '03', 'Unbemerkte Backup-Fehler', 'Eine Sicherung, die niemand kontrolliert, fällt erst auf, wenn man sie braucht. Dann ist es zu spät. Wir prüfen Backups, indem wir tatsächlich etwas zurückspielen.' ),
					)
				),
			)
		),
		// Ausfallkosten selbst ausrechnen (neu in 2.5).
		meit_b_section( meit_b_dynamic( 'meit/ausfallrechner', array( 'align' => 'wide' ) ), 'mist' ),
		// Statement: wird dunkel, bleibt stehen, Text füllt sich.
		meit_b_statement(
			'Unser Versprechen',
			'Server, Backup, Microsoft 365 – Sie müssen sich damit nicht auskennen. <em>Wir schon.</em> Und wenn doch einmal etwas klemmt, haben Sie einen Namen und eine Nummer statt einer Hotline.'
		),
		// Externe IT-Abteilung.
		meit_b_section(
			array(
				meit_b_head(
					'Laufende IT-Betreuung',
					'Ihre externe IT-Abteilung – mit Namen und Gesicht',
					'Wir kümmern uns laufend um Ihre IT, statt nur zu kommen, wenn es brennt. Was betreut wird und was es kostet, steht schriftlich im Wartungsvertrag.'
				),
				meit_b_grid(
					array(
						meit_b_card( 'pulse', 'Stabilität', 'Server, Arbeitsplätze, Backups und Netzwerk werden laufend überwacht und gewartet.' ),
						meit_b_card( 'users', 'Entlastung', 'Sie telefonieren nicht mehr mit vier Firmen. Wir koordinieren Provider, Softwarehersteller und Lieferanten.' ),
						meit_b_card( 'shield', 'Sicherheit', 'Firewall, Virenschutz, Zwei-Faktor-Anmeldung und Backups greifen ineinander.' ),
						meit_b_card( 'chart', 'Planbarkeit', 'Klar definierte Leistungen und monatliche Kosten, die Sie vorher kennen.' ),
					),
					'14rem'
				),
				meit_b_buttons( array( array( 'So funktioniert laufende IT-Betreuung', meit_c_url( 'services' ) ) ) ),
			)
		),
		// Leistungen als große Liste.
		meit_b_section(
			array(
				meit_b_head( 'Unsere Leistungen', 'Alles, was Ihre IT braucht – aus einer Hand', 'Von Microsoft 365 und IT-Sicherheit über Backup, Server und Netzwerk bis zur Telefonanlage und der passenden Hardware.' ),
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
		meit_b_zoom(
			'Angriffe passieren nachts. <em>Wir schauen trotzdem hin.</em>',
			'88 Prozent der Ransomware-Angriffe starten außerhalb der Geschäftszeiten (Sophos, Active Adversary Report 2026). Mit EDR, MDR und einem Security Operations Center werden sie trotzdem erkannt und gestoppt.'
		),
		meit_b_section(
			array(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Neu bei ME-IT', 'eyebrow' ),
								meit_b_h( 'EDR, MDR &amp; SOC für kleine und mittlere Unternehmen' ),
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
									'<strong>Isolation</strong> befallener Geräte in Minuten',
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
		// Für wen wir arbeiten: Horizontal-Scroll.
		meit_b_hscroll(
			array(
				meit_b_p( 'Für wen wir arbeiten', 'eyebrow' ),
				meit_b_h( 'Betriebe, Praxen, Gründer – und Sie zuhause.' ),
				meit_b_p( 'Jeder Betrieb tickt anders. Deshalb gibt es bei uns keine Pakete von der Stange, sondern IT, die zu Ihrem Alltag passt.' ),
				meit_b_buttons( array( array( 'Gespräch vereinbaren', meit_c_url( 'contact' ) ) ) ),
			),
			array(
				meit_b_spot( 'hero-services', 'Unternehmen & KMU', 'Ihre externe IT-Abteilung', 'Monitoring, Updates, Support und Dokumentation – mit festen Leistungen und planbaren Kosten.', 'Laufende IT-Betreuung', meit_c_url( 'services' ) ),
				meit_b_spot( 'hero-ordination', 'Ordinationen & Praxen', 'Praxis-IT ohne Stillstand', 'Wartung außerhalb der Sprechstunde, geprüfte Backups und Datenschutz, der zu Gesundheitsdaten passt.', 'IT für Ordinationen', meit_c_url( 'it-fuer-ordinationen' ), 90 ),
				meit_b_spot( 'hero-neugruender', 'Neugründer & Start-ups', 'Vom ersten Tag an professionell', 'E-Mail, Microsoft 365, Laptops und Sicherheit – so eingerichtet, dass es mitwächst.', 'IT für Neugründer', meit_c_url( 'neugruender' ) ),
				meit_b_spot( 'hero-hardware', 'Hardware', 'Geräte, die sofort funktionieren', 'PCs, Laptops, Server und Netzwerktechnik – ausgewählt, eingerichtet und betreut aus einer Hand.', 'Hardware-Verkauf', meit_c_url( 'hardware-verkauf' ), 30 ),
				meit_b_spot( 'hero-privat', 'Privatkunden', 'Hilfe für zuhause', 'PC- und Laptop-Service, WLAN im ganzen Haus, Backups für Fotos und Videoüberwachung.', 'Für Privatkunden', meit_c_url( 'privatkunden' ), 60 ),
			),
			'fuer-wen'
		),
		// Wofür ME-IT steht: das Logo als 3D-Partikelwolke, passend zu „sicher | innovativ | persönlich“.
		meit_b_dynamic( 'meit/logo-szene', array( 'align' => 'full' ) ),
		// Der Mensch dahinter.
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/ansprechpartner', array( 'align' => 'wide', 'text' => 'Bei ME-IT sprechen Sie nicht mit einer Hotline, sondern mit mir. Ich kenne Ihre IT, weil ich sie selbst eingerichtet habe – und ich sage Ihnen ehrlich, wenn etwas nicht nötig ist.' ) ),
			),
			'mist'
		),
		// Warum ME-IT + große Zahlen + Referenzen.
		meit_b_section(
			array(
				meit_b_head( 'Warum ME-IT', 'Persönlich, vorausschauend, ehrlich' ),
				meit_b_grid(
					array(
						meit_b_card( 'user', 'Ein Ansprechpartner', 'Sie rufen direkt an und erklären Ihr Problem einmal – nicht dreimal in einer Warteschleife.' ),
						meit_b_card( 'refresh', 'Wartung mit Plan', 'Updates, Neustarts und Umstellungen legen wir in Randzeiten, abgestimmt mit Ihnen.' ),
						meit_b_card( 'check-circle', 'Ehrliche Beratung', 'Wir sagen, was bleiben kann und was ersetzt gehört – statt alles pauschal neu zu verkaufen.' ),
					),
					'16rem'
				),
				meit_b_stats(
					array(
						array( '1', 'Ansprechpartner für Ihre gesamte IT', true ),
						array( '3-2-1', 'Backup-Regel: drei Kopien, zwei Medien, eine außer Haus' ),
						array( '24/7', 'Security-Überwachung mit MDR möglich' ),
						array( '12', 'Orte im Einzugsgebiet – vom Tennengau bis in die Stadt Salzburg', true ),
					),
					'22rem',
					'meit-stats--giant'
				),
				meit_b_p( 'Unter anderem betreuen wir', 'eyebrow', 'center' ),
				meit_b_logos( array( 'logo-stangl', 'logo-cleanos' ) ),
			)
		),
		// Region.
		meit_b_section(
			array(
				meit_b_head( 'Einzugsgebiet', 'Vor Ort in Hallein, im Tennengau und in der Stadt Salzburg', 'Vieles erledigen wir per sicherer Fernwartung. Wenn es vor Ort sein muss, sind die Wege kurz.', 'center' ),
				meit_b_dynamic( 'meit/einzugsgebiet', array( 'align' => 'wide' ) ),
				meit_b_head( 'Technik, mit der wir arbeiten', 'Bewährte Hersteller statt Experimente', '', 'center' ),
				meit_b_list( array( 'Microsoft 365', 'Windows Server', 'Hyper-V', 'Securepoint', 'ESET', 'Hornetsecurity', 'Veeam', 'Entra ID', 'Microsoft Teams', 'HP DesignJet' ), 'meit-marquee' ),
			),
			'mist',
			'',
			'',
			'curve-top'
		),
		// Selbsttest.
		meit_b_statement(
			'Zwei Minuten, die sich lohnen',
			'Wie sicher ist Ihre IT wirklich? <em>Zehn ehrliche Fragen</em> zeigen, wo Ihr Betrieb steht – und was zuerst zu tun ist.',
			'',
			meit_b_buttons(
				array(
					array( 'IT-Sicherheits-Check starten', meit_c_url( 'it-sicherheitscheck' ) ),
					array( 'IT-Risikoanalyse vor Ort', meit_c_url( 'it-risikoanalyse-fuer-unternehmen' ), true ),
				),
				'',
				''
			)
		),
		// Alle Selbsttests als Kacheln mit Live-Vorschau (Block meit/werkzeuge).
		meit_b_section( meit_b_dynamic( 'meit/werkzeuge', array( 'align' => 'wide' ) ), 'mist', '', 'werkzeuge' ),
		meit_b_section(
			array(
				meit_b_head( 'So starten wir', 'In vier Schritten zu einer betreuten IT' ),
				meit_b_steps(
					array(
						array( 'Kennenlernen', 'Ein kurzes Gespräch, telefonisch oder bei Ihnen: Was läuft, was nervt, was ist geplant?' ),
						array( 'IT-Check vor Ort', 'Wir sehen uns Geräte, Netzwerk, Sicherung und Lizenzen an – unverbindlich.' ),
						array( 'Klares Angebot', 'Was übernommen wird, was ersetzt gehört und was es monatlich kostet – schriftlich.' ),
						array( 'Laufende Betreuung', 'Monitoring, Updates, Support und ein Ansprechpartner, der Ihre IT kennt.' ),
					)
				),
			)
		),
		// Erscheint erst, wenn Ratgeber-Artikel veröffentlicht sind.
		meit_b_dynamic(
			'meit/ratgeber',
			array(
				'align'   => 'wide',
				'count'   => 3,
				'eyebrow' => 'IT-Ratgeber',
				'title'   => 'Wissen aus der Praxis – <em>verständlich erklärt</em>',
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Was Unternehmen uns oft fragen', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Für welche Unternehmen ist ME-IT der richtige Partner?', 'Für kleine und mittlere Betriebe, Ordinationen, Kanzleien, Handwerks- und Gewerbebetriebe sowie Gründer in Hallein, Salzburg und im Tennengau, die keine eigene IT-Abteilung haben – oder ihre IT-Abteilung entlasten wollen.' ),
						array( 'Woran erkenne ich einen guten IT-Dienstleister?', 'Er ist erreichbar, wenn etwas steht. Er hält schriftlich fest, was betreut wird und welche Reaktionszeiten gelten. Er prüft Backups, indem er etwas zurückspielt. Und er erklärt Ihnen verständlich, was er tut und warum. Diese Punkte können Sie bei jedem Anbieter abfragen – auch bei uns.' ),
						array( 'Was kostet IT-Betreuung in Salzburg?', 'Laufende Betreuung wird meist als monatliche Pauschale pro Arbeitsplatz und Server abgerechnet, Projekte nach Aufwand. Bei uns erhalten Sie nach einem kurzen IT-Check ein schriftliches Angebot mit klar definierten Leistungen. So wissen Sie vorher, was es kostet.' ),
						array( 'In welchen Orten sind Sie vor Ort?', 'Unser Sitz ist in Hallein. Wir betreuen Kunden im ganzen Tennengau – etwa in Oberalm, Puch, Adnet, Bad Vigaun, Kuchl, Golling und Abtenau – sowie in der Stadt Salzburg und Umgebung. Vieles erledigen wir zusätzlich per sicherer Fernwartung.' ),
						array( 'Wie schnell helfen Sie bei einer Störung?', 'Sie erreichen uns direkt telefonisch. Viele Störungen lösen wir sofort per Fernwartung; für Einsätze vor Ort sind die Wege im Tennengau kurz. Verbindliche Reaktionszeiten legen wir im Wartungsvertrag fest.' ),
						array( 'Verkaufen Sie auch Hardware?', 'Ja. Wir beraten, besorgen und richten PCs, Laptops, Server, NAS und Netzwerktechnik ein – so, dass sie zu Ihrer bestehenden IT passen und vom ersten Tag an betreut werden.' ),
						array( 'Helfen Sie auch Privatkunden?', 'Ja. Für Privatkunden gibt es PC- und Laptop-Service, WLAN und Heimnetzwerke, Backups und Videoüberwachung – vor Ort, in unserer Werkstatt oder per Fernwartung.' ),
					)
				),
			),
			'mist'
		)
	),
);
