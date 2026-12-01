<?php
/**
 * Inhalte aller Seiten (gleiche Adressen wie auf der bisherigen Website www.meit.at).
 * Wird nur vom Importer geladen (Design → ME-IT Inhalte).
 *
 * Jede Seite: title, excerpt (Einleitung im Seitenkopf), meta (Seitenkopf/SEO), content (Blöcke).
 * Rechtstexte (Impressum, DSGVO, AGB) werden NICHT überschrieben.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/helpers.php';

/**
 * Kurzinfo zu Leistungsseiten (für Querverweise).
 *
 * @return array slug => [ Titel, Symbol, Kurztext ]
 */
function meit_c_services() {
	return array(
		'edr-mdr-soc'                              => array( 'EDR, MDR & SOC', 'radar', 'Angriffe rund um die Uhr erkennen und stoppen – mit Security-Analysten im Hintergrund.' ),
		'securepoint-firewall-it-security'         => array( 'Firewall & IT-Security', 'shield', 'Securepoint-Firewalls, Virenschutz, E-Mail-Sicherheit und Awareness-Schulungen.' ),
		'cloud-backup-disaster-recovery'           => array( 'Cloud Backup & Disaster Recovery', 'backup', 'Mehrstufige Sicherung mit Kopie außer Haus – und getesteter Wiederherstellung.' ),
		'windows-server-office-365'                => array( 'Windows Server & Microsoft 365', 'server', 'Einrichtung, Migration und Betreuung von Server, E-Mail, Teams und SharePoint.' ),
		'netzwerk-wlan-loesungen'                  => array( 'Netzwerk & WLAN', 'network', 'Strukturierte Netzwerke, VLANs und WLAN, das auch unter Last stabil bleibt.' ),
		'virtualisierung'                          => array( 'Virtualisierung', 'cpu', 'Mehrere Server auf einer Maschine – weniger Hardware, schnellere Wiederherstellung.' ),
		'voip-video-kommunikation'                 => array( 'VoIP & Video', 'phone', 'Telefonanlage aus der Cloud, Softphones und Anbindung an Microsoft Teams.' ),
		'drucker-plotter-service-hallein-salzburg' => array( 'Drucker & Plotter', 'printer', 'Beratung, Verkauf und Einrichtung – und Reparatur von HP-DesignJet-Plottern.' ),
		'it-fuer-ordinationen'                     => array( 'IT für Ordinationen', 'stethoscope', 'Praxis-IT mit Wartung außerhalb der Sprechstunde und geprüften Backups.' ),
		'neugruender'                              => array( 'IT für Neugründer', 'rocket', 'Vom ersten E-Mail-Postfach bis zum fertigen Arbeitsplatz – mitwachsend.' ),
		'services'                                 => array( 'Laufende IT-Betreuung', 'layers', 'Ihre externe IT-Abteilung: Monitoring, Updates, Support und Dokumentation.' ),
		'privatkunden'                             => array( 'Für Privatkunden', 'home', 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause.' ),
		'pc-laptop-service'                        => array( 'PC- & Laptop-Service', 'laptop', 'Reparatur, Aufrüstung, Virenentfernung und Datenrettung.' ),
		'wlan-heimnetzwerke'                       => array( 'WLAN & Heimnetzwerk', 'wifi', 'Mesh-WLAN, Access Points und stabiles Internet in jedem Zimmer.' ),
		'backup-datensicherheit'                   => array( 'Backup & Datensicherheit', 'backup', 'Fotos und Dokumente automatisch sichern – lokal und in der Cloud.' ),
		'videoueberwachung-zuhause'                => array( 'Videoüberwachung', 'camera', 'Kameras planen, montieren und am Handy einrichten – datenschutzkonform.' ),
		'contact'                                  => array( 'Kontakt', 'mail', 'Rufen Sie an oder schreiben Sie uns – wir melden uns rasch zurück.' ),
	);
}

/**
 * Link zu einer Seite.
 */
function meit_c_url( $slug ) {
	return '{{home}}/' . $slug . '/';
}

/**
 * Karten mit Querverweisen.
 */
function meit_c_service_cards( $slugs, $link_text = 'Mehr erfahren' ) {
	$all   = meit_c_services();
	$cards = array();
	foreach ( $slugs as $slug ) {
		if ( isset( $all[ $slug ] ) ) {
			$cards[] = meit_b_card( $all[ $slug ][1], $all[ $slug ][0], $all[ $slug ][2], $link_text, meit_c_url( $slug ) );
		}
	}
	return $cards;
}

/**
 * Sektion „Passt dazu“.
 */
function meit_c_related( $slugs, $title = 'Das passt dazu' ) {
	return meit_b_section(
		array(
			meit_b_head( 'Weitere Leistungen', $title ),
			meit_b_grid( meit_c_service_cards( $slugs ), '16rem' ),
		),
		'mist'
	);
}

/**
 * Standard-Leistungsseite: Einleitung + Leistungsliste, Vorteile, optional Ablauf/FAQ, Querverweise.
 *
 * @param array $p intro_eyebrow, intro_title, intro (Absätze), list_title, list, benefits_title, benefits (Karten), extra (Blöcke), faq, related.
 */
function meit_c_service_page( $p ) {
	$intro = array( meit_b_p( $p['intro_eyebrow'], 'eyebrow' ), meit_b_h( $p['intro_title'] ) );
	foreach ( $p['intro'] as $para ) {
		$intro[] = meit_b_p( $para );
	}
	$list_card = meit_b_group(
		array(
			meit_b_h( $p['list_title'], 3 ),
			meit_b_list( $p['list'], 'meit-checklist' ),
		),
		array(
			'layout' => 'flow',
			'class'  => 'is-style-card',
		)
	);

	$parts   = array();
	$parts[] = meit_b_section(
		meit_b_columns(
			array(
				array( $intro, '55%' ),
				array( $list_card, '45%' ),
			),
			'meit-split'
		)
	);

	$cards = array();
	foreach ( $p['benefits'] as $b ) {
		$cards[] = meit_b_card( $b[0], $b[1], $b[2] );
	}
	$parts[] = meit_b_section(
		array(
			meit_b_head( 'Ihre Vorteile', $p['benefits_title'], isset( $p['benefits_lead'] ) ? $p['benefits_lead'] : '' ),
			meit_b_grid( $cards, '15rem' ),
		),
		isset( $p['benefits_dark'] ) && $p['benefits_dark'] ? 'dark' : 'mist'
	);

	if ( ! empty( $p['extra'] ) ) {
		$parts[] = $p['extra'];
	}

	if ( ! empty( $p['faq'] ) ) {
		$parts[] = meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', isset( $p['faq_title'] ) ? $p['faq_title'] : 'Gut zu wissen', '', 'center' ),
				meit_b_faq( $p['faq'] ),
			)
		);
	}

	if ( ! empty( $p['related'] ) ) {
		$parts[] = meit_c_related( $p['related'] );
	}

	return meit_b_join( $parts );
}

/**
 * Alle Seiten.
 *
 * @return array slug => Definition.
 */
function meit_content_pages() {
	$pages = array();

	/* ------------------------------------------------------------------ Startseite */

	$pages['__front'] = array(
		'title'   => 'Startseite',
		'excerpt' => 'ME-IT ist Ihre externe IT-Abteilung: Microsoft 365, IT-Sicherheit, Backup, Server und Netzwerk aus einer Hand – mit einem persönlichen Ansprechpartner statt anonymer Hotline.',
		'meta'    => array(
			'_meit_hero_style' => 'home',
			'_meit_kicker'     => 'IT-Dienstleister aus Hallein',
			'_meit_hero_title' => 'IT-Betreuung für Salzburg & Tennengau, die <em>einfach funktioniert</em>.',
			'_meit_cta1_text'  => 'Beratung vereinbaren',
			'_meit_cta1_url'   => meit_c_url( 'contact' ),
			'_meit_seo_title'  => 'IT-Betreuung Salzburg, Hallein & Tennengau | ME-IT',
			'_meit_meta_desc'  => 'ME-IT betreut Unternehmen in Salzburg, Hallein und im Tennengau: Microsoft 365, IT-Sicherheit, EDR/MDR, Backup, Server, Netzwerk und laufende IT-Betreuung.',
		),
		'content' => meit_b_join(
			meit_b_section(
				array(
					meit_b_head(
						'Warum betreute IT',
						'IT-Probleme kosten mehr, als man denkt',
						'Ausfälle, langsame Systeme, Sicherheitslücken oder fehlerhafte Backups kosten Zeit und Geld. Mit einer professionell betreuten IT lassen sich die meisten Probleme erkennen und beheben, bevor sie den laufenden Betrieb treffen.'
					),
					meit_b_grid(
						array(
							meit_b_card( 'alert', 'Ungeplante Ausfälle', 'Ein Server, der nicht startet, oder ein Netzwerk, das hängt: Jede Stunde Stillstand trifft Umsatz, Termine und Nerven.' ),
							meit_b_card( 'shield-alert', 'Sicherheitslücken', 'Veraltete Systeme und fehlende Updates sind das Einfallstor Nummer eins für Ransomware und Datendiebstahl.' ),
							meit_b_card( 'backup', 'Unbemerkte Backup-Fehler', 'Fehlende Überwachung und ungetestete Sicherungen fallen oft erst im Ernstfall auf – dann, wenn es zu spät ist.' ),
						),
						'16rem'
					),
				)
			),
			meit_b_section(
				array(
					meit_b_head(
						'Laufende IT-Betreuung',
						'Ihre externe IT-Abteilung – mit Namen und Gesicht',
						'ME-IT übernimmt die laufende Betreuung Ihrer IT-Systeme und sorgt für einen sicheren, stabilen und planbaren Betrieb. Sie haben einen persönlichen Ansprechpartner für Ihre gesamte IT.'
					),
					meit_b_grid(
						array(
							meit_b_card( 'pulse', 'Stabilität', 'Server, Arbeitsplätze, Backups und Netzwerk werden laufend überwacht und gewartet.' ),
							meit_b_card( 'users', 'Entlastung', 'Wir kümmern uns um die IT – Sie konzentrieren sich auf Ihr Unternehmen.' ),
							meit_b_card( 'shield', 'Sicherheit', 'Schutz vor Cyberangriffen, Datenverlust und ungeplanten Ausfällen.' ),
							meit_b_card( 'chart', 'Planbarkeit', 'Klar definierte Leistungen und planbare monatliche Kosten.' ),
						),
						'14rem'
					),
					meit_b_buttons( array( array( 'So funktioniert laufende IT-Betreuung', meit_c_url( 'services' ) ) ) ),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( 'Unsere Leistungen', 'Alles, was Ihre IT braucht – aus einer Hand', 'Von Microsoft 365 und IT-Sicherheit über Backup, Server und Netzwerk bis zur Telefonanlage: eine zentrale Anlaufstelle für Ihre gesamte IT.' ),
					meit_b_grid(
						meit_c_service_cards(
							array(
								'edr-mdr-soc',
								'securepoint-firewall-it-security',
								'cloud-backup-disaster-recovery',
								'windows-server-office-365',
								'netzwerk-wlan-loesungen',
								'virtualisierung',
								'voip-video-kommunikation',
								'drucker-plotter-service-hallein-salzburg',
								'it-fuer-ordinationen',
							)
						),
						'17rem'
					),
					meit_b_buttons(
						array(
							array( 'Alle Dienstleistungen', meit_c_url( 'services' ) ),
							array( 'Für Privatkunden', meit_c_url( 'privatkunden' ), true ),
						)
					),
				)
			),
			meit_b_zoom(
				'Angriffe passieren nachts. <em>Wir schauen trotzdem hin.</em>',
				'Mit EDR, MDR und einem Security Operations Center werden verdächtige Aktivitäten rund um die Uhr erkannt und gestoppt – bevor aus einem falschen Klick ein Betriebsstillstand wird.'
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
									meit_b_buttons( array( array( 'Managed Security ansehen', meit_c_url( 'edr-mdr-soc' ) ) ) ),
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
			meit_b_section(
				array(
					meit_b_head( 'Warum ME-IT', 'Persönlich, proaktiv, bewährt' ),
					meit_b_grid(
						array(
							meit_b_card( 'user', 'Persönliche Betreuung', 'Ein direkter Ansprechpartner für Ihre IT – ohne anonyme Hotline und ohne Weiterverbinden.' ),
							meit_b_card( 'refresh', 'Proaktive Wartung', 'Systeme, Updates und Backups werden regelmäßig überwacht und kontrolliert – nicht erst, wenn etwas klemmt.' ),
							meit_b_card( 'check-circle', 'Bewährte Lösungen', 'Wir setzen auf etablierte Technologien und starke Partner für sichere und zuverlässige Unternehmens-IT.' ),
						),
						'16rem'
					),
					meit_b_stats(
						array(
							array( '1', 'Ansprechpartner für Ihre gesamte IT' ),
							array( '3-2-1', 'Backup-Regel: drei Kopien, zwei Medien, eine außer Haus' ),
							array( '24/7', 'Security-Überwachung mit MDR möglich' ),
							array( 'Hallein', 'Sitz im Tennengau – kurze Wege nach Golling, Kuchl, Puch, Oberalm, Adnet …' ),
						),
						'12rem'
					),
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Projekte, Partner & laufende Betreuung', 'Von der Planung bis zur Wartung', 'Wir begleiten Unternehmen langfristig – mit bewährten Lösungen und starken Technologiepartnern für Microsoft 365, IT-Sicherheit, Backup, Firewall, Server und Netzwerk.', 'center' ),
					meit_b_list( array( 'Microsoft 365', 'Windows Server', 'Hyper-V', 'Securepoint', 'ESET', 'Hornetsecurity', 'Cloud Backup', 'VoIP', 'HP DesignJet', 'Mesh-WLAN', 'Microsoft Teams', 'Entra ID' ), 'meit-marquee' ),
				),
				'mist'
			),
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
			meit_b_section(
				array(
					meit_b_head( 'Häufige Fragen', 'Was Unternehmen uns oft fragen', '', 'center' ),
					meit_b_faq(
						array(
							array( 'Für welche Unternehmen ist ME-IT der richtige Partner?', 'Für kleine und mittlere Unternehmen, Ordinationen, Kanzleien, Handwerks- und Gewerbebetriebe sowie Gründer in Hallein, Salzburg und im Tennengau, die keine eigene IT-Abteilung haben – oder ihre IT-Abteilung entlasten wollen.' ),
							array( 'In welchen Orten sind Sie vor Ort?', 'Unser Sitz ist in Hallein. Wir betreuen Kunden im gesamten Tennengau – etwa in Golling, Kuchl, Puch, Oberalm, Adnet und Bad Vigaun – sowie in der Stadt Salzburg und Umgebung. Vieles erledigen wir zusätzlich per sicherer Fernwartung.' ),
							array( 'Was kostet laufende IT-Betreuung?', 'Das hängt von der Zahl der Arbeitsplätze, Server und Standorte ab. Nach einem kurzen IT-Check erhalten Sie ein schriftliches Angebot mit klar definierten Leistungen und planbaren monatlichen Kosten.' ),
							array( 'Wie schnell helfen Sie bei einer Störung?', 'Sie erreichen uns direkt telefonisch. Viele Störungen lösen wir sofort per Fernwartung; für den Einsatz vor Ort sind die Wege im Tennengau kurz. Verbindliche Reaktionszeiten legen wir im Wartungsvertrag fest.' ),
							array( 'Helfen Sie auch Privatkunden?', 'Ja. Für Privatkunden bieten wir PC- und Laptop-Service, WLAN und Heimnetzwerke, Backups und Videoüberwachung für zuhause an – vor Ort oder in unserer Werkstatt.' ),
						)
					),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Dienstleistungen */

	$pages['services'] = array(
		'title'   => 'Dienstleistungen',
		'excerpt' => 'Server, Netzwerke, Cloud, Security und Telefonie aus einer Hand: die IT-Leistungen von ME-IT für Betriebe in Hallein, Salzburg und dem Tennengau.',
		'meta'    => array(
			'_meit_kicker'       => 'Für Unternehmen',
			'_meit_hero_title'   => 'IT-Dienstleistungen für Unternehmen in Salzburg & Tennengau',
			'_meit_seo_title'    => 'IT-Dienstleistungen für Unternehmen | ME-IT Hallein',
			'_meit_meta_desc'    => 'Server, Netzwerke, Cloud, Firewall, EDR/MDR und Telefonie aus einer Hand: die IT-Leistungen von ME-IT für Betriebe in Hallein, Salzburg und dem Tennengau.',
			'_meit_service_name' => 'IT-Betreuung und Managed Services',
		),
		'content' => meit_b_join(
			meit_b_section(
				array(
					meit_b_head( 'Alles aus einer Hand', 'Ein Ansprechpartner für Ihre gesamte IT', 'Bei ME-IT bekommen Sie ein durchdachtes Gesamtpaket statt Einzelteile von vier Firmen: Beratung, Einrichtung, laufender Betrieb und Sicherheit greifen ineinander.' ),
					meit_b_grid(
						array(
							meit_b_card( 'graduation', 'IT-Beratung & Planung', array( 'Analyse Ihrer bestehenden IT, Strategie und Budgetplanung, Auswahl passender Technologien und Begleitung von IT-Projekten von der Idee bis zur Übergabe.' ) ),
							meit_b_card( 'network', 'Netzwerk & Infrastruktur', array( 'Netzwerkdesign, Switches, WLAN, Firewall und Server – geplant für Ihren Betrieb und laufend gewartet.' ), 'Netzwerk & WLAN', meit_c_url( 'netzwerk-wlan-loesungen' ) ),
							meit_b_card( 'cloud', 'Cloud & Microsoft 365', array( 'Migration in die Cloud, Verwaltung von Microsoft 365, Entra ID und Lizenzen, sichere Freigaben mit Teams und SharePoint.' ), 'Microsoft 365 & Server', meit_c_url( 'windows-server-office-365' ) ),
							meit_b_card( 'shield', 'IT-Security', array( 'Firewall, Virenschutz, E-Mail-Sicherheit, Mehr-Faktor-Anmeldung und Awareness-Schulungen für Ihr Team.' ), 'Firewall & IT-Security', meit_c_url( 'securepoint-firewall-it-security' ) ),
							meit_b_card( 'radar', 'Managed Detection & Response', array( 'EDR auf allen Geräten und 24/7-Überwachung durch ein Security Operations Center – inklusive Reaktion auf Angriffe.' ), 'EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ) ),
							meit_b_card( 'backup', 'Backup & Disaster Recovery', array( 'Mehrstufige Sicherung mit Kopie außer Haus, Wiederanlaufpläne und regelmäßige Wiederherstellungstests.' ), 'Cloud Backup', meit_c_url( 'cloud-backup-disaster-recovery' ) ),
							meit_b_card( 'cpu', 'Virtualisierung', array( 'Server und Desktops als virtuelle Maschinen – weniger Hardware, schnellere Bereitstellung, höhere Ausfallsicherheit.' ), 'Virtualisierung', meit_c_url( 'virtualisierung' ) ),
							meit_b_card( 'phone', 'Telefonie & Video', array( 'VoIP-Telefonanlagen, Softphones und Videokonferenzen – im Büro, im Homeoffice und unterwegs erreichbar.' ), 'VoIP & Video', meit_c_url( 'voip-video-kommunikation' ) ),
							meit_b_card( 'users', 'Schulung & Weiterbildung', array( 'Einschulungen für neue Systeme und Sicherheits-Awareness, damit Phishing-Mails erkannt statt angeklickt werden.' ) ),
							meit_b_card( 'sparkles', 'IoT – Internet of Things', array( 'Vernetzte Geräte, Sensoren und Gebäudetechnik sicher ins Netzwerk einbinden – getrennt vom Büro-Netz.' ) ),
							meit_b_card( 'printer', 'Drucker & Plotter', array( 'Beratung, Verkauf und Einrichtung von Druckern sowie Reparatur und Wartung von HP-DesignJet-Plottern.' ), 'Drucker & Plotter', meit_c_url( 'drucker-plotter-service-hallein-salzburg' ) ),
						),
						'17rem'
					),
				)
			),
			meit_b_section(
				array(
					meit_b_columns(
						array(
							array(
								array(
									meit_b_p( 'Managed Services', 'eyebrow' ),
									meit_b_h( 'Laufende Betreuung statt Feuerwehr-Einsätze' ),
									meit_b_p( 'Mit einem Wartungsvertrag betreuen wir Ihre IT laufend und vorausschauend. Probleme werden erkannt, bevor sie Ihren Betrieb stören – und Sie wissen jeden Monat, was die IT kostet.' ),
									meit_b_p( 'Welche Systeme betreut werden, welche Leistungen enthalten sind und welche Reaktionszeiten gelten, halten wir schriftlich fest.' ),
								),
								'50%',
							),
							array(
								meit_b_list(
									array(
										'Monitoring von Servern, Arbeitsplätzen und Netzwerk',
										'Patchmanagement für Windows und Software',
										'Backup-Überwachung und Wiederherstellungstests',
										'Virenschutz bzw. EDR zentral verwaltet',
										'Benutzer- und Lizenzverwaltung in Microsoft 365',
										'Laufende Dokumentation Ihrer IT',
										'Ein persönlicher Ansprechpartner',
									),
									'meit-checklist'
								),
								'50%',
							),
						),
						'meit-split'
					),
				),
				'dark'
			),
			meit_b_section(
				array(
					meit_b_head( 'Branchen', 'Lösungen für Ihre Situation' ),
					meit_b_grid( meit_c_service_cards( array( 'it-fuer-ordinationen', 'neugruender', 'privatkunden' ) ), '16rem' ),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( 'Ablauf', 'Wechsel ohne Stillstand' ),
					meit_b_steps(
						array(
							array( 'Bestandsaufnahme', 'Geräte, Netzwerk, Sicherung, Verträge – unverbindlich und vor Ort.' ),
							array( 'Übernahmeplan', 'Schriftlich: was bleibt, was ersetzt wird, was es kostet und wann was passiert.' ),
							array( 'Umstellung', 'In Randzeiten, damit Ihr Betrieb am nächsten Tag normal weiterläuft.' ),
							array( 'Begleitung', 'In den ersten Wochen besonders eng dran: Nachjustieren und Einschulung.' ),
						)
					),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Ordinationen */

	$pages['it-fuer-ordinationen'] = array(
		'title'   => 'IT für Ordinationen & Praxen',
		'excerpt' => 'Praxissoftware, Netzwerk, Firewall und ein Backup, das nicht nur läuft, sondern geprüft wird – betreut von einem Ansprechpartner aus Hallein. Regelmäßig in Ordinationen in Golling, Kuchl, Puch, Oberalm, Adnet und Bad Vigaun unterwegs.',
		'meta'    => array(
			'_meit_kicker'       => 'Arztpraxis · Zahnarzt · Tierarzt',
			'_meit_hero_title'   => 'IT für Arztpraxen und Ordinationen in Salzburg und im Tennengau',
			'_meit_cta1_text'    => 'Praxis-Check anfragen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'IT für Arztpraxen und Ordinationen in Salzburg | ME-IT',
			'_meit_meta_desc'    => 'IT-Betreuung für Arztpraxen und Ordinationen in Salzburg und im Tennengau: Praxissoftware, Netzwerk, Firewall, Cloud Backup und Hilfe, wenn die Praxis steht.',
			'_meit_service_name' => 'IT-Betreuung für Arztpraxen und Ordinationen',
		),
		'content' => meit_b_join(
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Praxis-IT', 'eyebrow' ),
								meit_b_h( 'Wenn die IT steht, steht das Wartezimmer' ),
								meit_b_p( 'Wenn in einer Ordination die IT steht, steht nicht nur ein Computer. Es steht die Anmeldung, der Kartenleser und die Karteikarte des Patienten, der gerade im Behandlungsstuhl sitzt. Ein halber Tag Ausfall ist in einer Praxis kein Ärgernis – es ist ein Terminplan, der sich über zwei Wochen weiterschiebt.' ),
								meit_b_p( 'Deshalb betreuen wir Ordinationen anders als ein Büro: Wartung passiert außerhalb der Sprechstunde. Backups werden nicht nur gemacht, sondern zurückgespielt und geprüft. Und wenn etwas steht, rufen Sie eine Nummer an – keine Hotline mit Warteschleife.' ),
							),
							'58%',
						),
						array(
							meit_b_group(
								array(
									meit_b_h( 'Der Praxis-Check', 3 ),
									meit_b_p( 'Wir schauen uns Ihre Praxis-IT einmal vollständig an: Sicherung, Netzwerk, Systemzustand und Datenschutz-Dokumentation. Danach erhalten Sie einen schriftlichen Befund mit Prioritäten.' ),
									meit_b_buttons( array( array( 'Praxis-Check anfragen', meit_c_url( 'contact' ) ) ) ),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card meit-icon-stethoscope',
								)
							),
							'42%',
						),
					),
					'meit-split'
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Leistungen', 'Was wir übernehmen' ),
					meit_b_grid(
						array(
							meit_b_card( 'laptop', 'Praxissoftware & Arbeitsplätze', 'Wir betreuen die Systeme, auf denen Ihre Praxis- und Karteisoftware läuft: Installation, Updates, Umzüge auf neue Geräte – und die Abstimmung mit dem Softwarehersteller, wenn es klemmt.' ),
							meit_b_card( 'network', 'Netzwerk & WLAN', 'Anmeldung, Behandlungsräume, Röntgen und Geräte hängen an einem Netz. Wir trennen, was getrennt gehört – Patienten-WLAN und Praxisnetz haben nichts miteinander zu tun.' ),
							meit_b_card( 'lock', 'Firewall & Zugriffsschutz', 'Absicherung nach außen, sichere Fernzugriffe für Sie und den Softwarehersteller, und Zugriffsrechte pro Person statt einem Passwort für alle.' ),
							meit_b_card( 'tool', 'Hardware & Ersatz', 'Beschaffung, Einrichtung und Tausch von Hardware und Software – abgestimmt auf Ihre Praxissoftware.' ),
							meit_b_card( 'backup', 'Cloud Backup & Disaster Recovery', 'Mehrstufige Sicherung mit einer Kopie außer Haus. Entscheidend ist nicht das Backup, sondern die Rückspielung – die testen wir regelmäßig, nicht erst im Ernstfall.' ),
							meit_b_card( 'eye', 'Virenschutz & Überwachung', 'Laufende Kontrolle von Servern, Arbeitsplätzen und Netzwerkgeräten. Wir sehen einen Plattenfehler oder einen ausgefallenen Sicherungslauf, bevor Sie ihn merken.' ),
						),
						'17rem'
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( 'Schema', 'So sieht eine betreute Praxis-IT aus', 'Getrennte Netze, ein Server, zwei Sicherungsstufen. Wenn Sie das in Ihrer Praxis nicht wiedererkennen, ist das der Punkt, an dem wir anfangen.' ),
					meit_b_grid(
						array(
							meit_b_card( 'network', 'Getrennte Netze', 'Praxisnetz, Medizingeräte und Patienten-WLAN in eigenen Bereichen (VLANs) – ein infiziertes Handy im Wartezimmer kommt nicht an die Kartei.' ),
							meit_b_card( 'server', 'Ein betreuter Server', 'Praxissoftware und Daten liegen zentral, überwacht und mit aktuellen Updates – nicht verteilt auf einzelne PCs.' ),
							meit_b_card( 'backup', 'Zwei Sicherungsstufen', 'Eine Sicherung im Haus für die schnelle Rückspielung, eine verschlüsselte Kopie außer Haus für den Ernstfall.' ),
							meit_b_card( 'radar', 'Schutz an jedem Gerät', 'Virenschutz bzw. EDR auf allen Arbeitsplätzen, Firewall nach außen und sichere Fernwartung nur mit Freigabe.' ),
						),
						'15rem'
					),
				),
				'dark'
			),
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Planbar', 'eyebrow' ),
								meit_b_h( 'Wartung dann, wenn keine Patienten da sind', 3 ),
								meit_b_p( 'Updates, Serverneustarts und Umstellungen legen wir in die Randzeiten. Während Ihrer Sprechstunde arbeiten wir nur, wenn ein Störfall es verlangt. Wann genau gewartet wird, stimmen wir vorher mit Ihnen ab – Sie erfahren es nicht erst, wenn der Rechner neu startet.' ),
							),
						),
						array(
							array(
								meit_b_p( 'Entlastung', 'eyebrow' ),
								meit_b_h( 'Ein Ansprechpartner für alles rundherum', 3 ),
								meit_b_p( 'Nicht die Technik kostet Ihre Ordinationsassistenz die Nerven, sondern das Telefonieren mit vier Firmen, die sich gegenseitig die Schuld geben. Wir koordinieren Softwarehersteller, Internetanbieter und Gerätelieferanten.' ),
								meit_b_note( 'Vertragspartner bleibt immer die Ordination – wir koordinieren, unterschreiben aber nicht in Ihrem Namen.' ),
							),
						),
					),
					'',
					'wide',
					'top'
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Ablauf', 'Wechsel ohne Stillstand – in vier Schritten', 'Der häufigste Grund, den IT-Betreuer nicht zu wechseln, ist nicht der Preis. Es ist die Sorge vor drei chaotischen Tagen.' ),
					meit_b_steps(
						array(
							array( 'Bestandsaufnahme vor Ort', 'Wir sehen uns an, was da ist: Geräte, Netzwerk, Sicherung, Verträge. Unverbindlich, ohne dass sich danach etwas ändern muss.' ),
							array( 'Übernahmeplan schriftlich', 'Was übernommen wird, was ersetzt gehört, was es kostet und wann was passiert. Bevor irgendjemand etwas angreift.' ),
							array( 'Umstellung in der Randzeit', 'Außerhalb der Ordinationszeiten. Am nächsten Ordinationstag läuft alles wie vorher – nur betreut.' ),
							array( 'Begleitung in den ersten Wochen', 'Kurze Wege bei Rückfragen, Nachjustieren, wo es hakt, und eine Einschulung für Ihr Team dort, wo sich etwas geändert hat.' ),
						)
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( 'Preise', 'Was kostet die IT einer Ordination?', 'Jede Ordination ist anders. Nach einer kurzen, unverbindlichen Bestandsaufnahme erhalten Sie ein Angebot mit klar definierten Leistungen und planbaren monatlichen Kosten.' ),
					meit_b_grid(
						array(
							meit_b_group(
								array(
									meit_b_h( 'Einzelordination', 3 ),
									meit_b_p( 'Kompakt und effizient', 'price-note' ),
									meit_b_p( 'Für kleinere Ordinationen mit wenigen Arbeitsplätzen und ohne eigenen Server.' ),
									meit_b_list( array( 'Monitoring & Überwachung', 'Sicherheits- und Windows-Updates', 'Betreuung der IT-Infrastruktur', 'Support bei Störungen', 'Regelmäßige Systemkontrolle', 'Persönlicher Ansprechpartner' ), 'meit-checklist' ),
									meit_b_buttons( array( array( 'Angebot anfragen', meit_c_url( 'contact' ), true ) ) ),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card',
								)
							),
							meit_b_group(
								array(
									meit_b_p( 'Häufigste Wahl', 'badge' ),
									meit_b_h( 'Ordination & Gruppenpraxis', 3 ),
									meit_b_p( 'Skalierbar und zukunftssicher', 'price-note' ),
									meit_b_p( 'Für Ordinationen mit mehreren Arbeitsplätzen und zentralem Server.' ),
									meit_b_list( array( 'Server & Arbeitsplätze überwacht', 'Firewall & IT-Sicherheit', 'Backup-Überwachung', 'Patchmanagement', 'Proaktive Systemkontrolle', 'Support für Praxissoftware', 'Persönlicher Ansprechpartner' ), 'meit-checklist' ),
									meit_b_buttons( array( array( 'Angebot anfragen', meit_c_url( 'contact' ) ) ) ),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card is-featured',
								)
							),
							meit_b_group(
								array(
									meit_b_h( 'Mehrere Standorte', 3 ),
									meit_b_p( 'Vernetzt und effizient', 'price-note' ),
									meit_b_p( 'Für größere Strukturen wie PVE, Ambulatorien oder mehrere Ordinationen.' ),
									meit_b_list( array( 'Zentrale Betreuung aller Standorte', 'Einheitliche Sicherheitsstandards', 'Standortübergreifendes Monitoring', 'Backup- und Netzwerkkonzept', 'Unterstützung bei Erweiterungen', 'Persönlicher Ansprechpartner' ), 'meit-checklist' ),
									meit_b_buttons( array( array( 'Beratung anfragen', meit_c_url( 'contact' ), true ) ) ),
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
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Häufige Fragen', 'Was Ordinationen wissen wollen', '', 'center' ),
					meit_b_faq(
						array(
							array( 'Was passiert mit den Patientendaten?', 'Die Daten bleiben in Ihrer Praxis bzw. in der vereinbarten Sicherung. Wir greifen nur so weit zu, wie die Betreuung es erfordert – und das ist protokolliert.' ),
							array( 'Wo liegen unsere Backups?', 'Mehrstufig: eine Sicherung im Haus, eine verschlüsselte Kopie außer Haus. Wo die Kopie liegt, legen wir gemeinsam fest – bei Gesundheitsdaten gehört das schriftlich vereinbart.' ),
							array( 'Übernehmen Sie eine bestehende Praxis-IT?', 'Ja, das ist der Normalfall. Wir nehmen auf, was da ist, und sagen ehrlich, was bleiben kann und was ersetzt gehört – ohne alles pauschal neu zu machen.' ),
							array( 'Wann führen Sie Wartungsarbeiten durch?', 'Außerhalb Ihrer Ordinationszeiten, nach vorheriger Abstimmung. Ein Serverneustart mitten in der Sprechstunde ist keine Wartung, sondern ein Ausfall.' ),
							array( 'Müssen wir unsere Praxissoftware wechseln?', 'Nein. Wir betreuen die Technik darunter: Server, Arbeitsplätze, Netzwerk, Backup. Ihre gewohnte Software bleibt – wir sorgen dafür, dass sie zuverlässig läuft.' ),
							array( 'Betreuen Sie auch Tierarztpraxen?', 'Ja – neben Allgemeinmedizin, Fachärzten und Zahnärzten auch Tierärzte. Die Grundprobleme sind dieselben: Praxissoftware, Röntgen, Labor, Terminplan.' ),
							array( 'Was passiert, wenn der Server ausfällt?', 'Dafür gibt es das Backup-Konzept: nicht nur gesichert, sondern regelmäßig auf Rückspielbarkeit geprüft. Im Ernstfall zählt, wie schnell Sie wieder arbeiten können.' ),
							array( 'Wie fangen wir an?', 'Mit dem Praxis-Check: ein Termin vor Ort, danach ein schriftlicher Befund mit Prioritäten. Was daraus wird, entscheiden Sie.' ),
						)
					),
				),
				'mist'
			),
			meit_c_related( array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'netzwerk-wlan-loesungen' ) )
		),
	);

	/* ------------------------------------------------------------------ Neugründer */

	$pages['neugruender'] = array(
		'title'   => 'IT für Neugründer & Start-ups',
		'excerpt' => 'Von der ersten E-Mail-Adresse bis zum fertigen Arbeitsplatz: ME-IT begleitet Neugründer in Salzburg bei Auswahl, Einrichtung und Betrieb der IT – praktisch, bezahlbar und wachstumsfähig.',
		'meta'    => array(
			'_meit_kicker'       => 'Gründen in Salzburg',
			'_meit_hero_title'   => 'IT für Start-ups und Gründer – vom ersten Tag an professionell',
			'_meit_cta1_text'    => 'Startpaket besprechen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'IT für Neugründer und Start-ups in Salzburg | ME-IT',
			'_meit_meta_desc'    => 'Von der ersten E-Mail-Adresse bis zum fertigen Arbeitsplatz: ME-IT begleitet Neugründer in Salzburg bei Auswahl, Einrichtung und Betrieb der IT.',
			'_meit_service_name' => 'IT-Startpaket für Neugründer',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Aus eigener Gründungserfahrung',
				'intro_title'    => 'Die IT muss vom ersten Tag an funktionieren',
				'intro'          => array(
					'Ob Sie gerade Ihr Unternehmen gründen oder als Start-up schon die ersten Schritte gemacht haben: Die IT muss laufen – ohne unnötigen Ballast, aber mit Blick in die Zukunft.',
					'Als jemand, der selbst gegründet hat, weiß Michael Esterbauer, was in dieser Phase wirklich gebraucht wird: eine klare Struktur, funktionierende Technik – und jemand, der mitdenkt. Deshalb gibt es IT-Lösungen speziell für Neugründerinnen und Neugründer: praktisch, bezahlbar und wachstumsfähig.',
				),
				'list_title'     => 'IT-Startpaket – individuell abgestimmt',
				'list'           => array(
					'Passende Hardware (z. B. Laptop, Drucker, Router)',
					'Einrichtung von E-Mail, Domain und Cloud-Diensten',
					'Backup- und Sicherheitslösungen (lokal oder Cloud)',
					'Unterstützung bei der Softwareauswahl (z. B. Microsoft 365, Buchhaltung)',
					'Persönlicher Support in der Gründungsphase',
					'Website-Erstellung und Logo-Gestaltung',
				),
				'benefits_title' => 'Warum Gründer mit ME-IT starten',
				'benefits'       => array(
					array( 'layers', 'Solide Grundlage', 'Genau die Infrastruktur, die Sie für den Einstieg brauchen: leistungsfähige Hardware, sichere Netzwerke und flexible Systeme.' ),
					array( 'users', 'Beratung auf Augenhöhe', 'Ehrlich, verständlich und mit Rücksicht auf Ihr Budget – klare Entscheidungen statt Fachchinesisch.' ),
					array( 'rocket', 'Technik, die mitwächst', 'Vom Einzelunternehmen bis zum Team: Lösungen, die sich erweitern lassen, ohne alles neu zu bauen.' ),
					array( 'map-pin', 'Regional erreichbar', 'Betreuung in Hallein und Umgebung, rasche Erreichbarkeit und verlässlicher Support.' ),
				),
				'faq'            => array(
					array( 'Brauche ich als Einzelunternehmen überhaupt einen IT-Betreuer?', 'Nicht dauerhaft – aber beim Start lohnt es sich. Eine saubere Einrichtung von Domain, E-Mail, Backup und Geräten erspart später viel Ärger. Danach entscheiden Sie, ob Sie laufende Betreuung brauchen.' ),
					array( 'Microsoft 365 oder Google Workspace?', 'Beides kann passen. Wir schauen, mit wem Sie zusammenarbeiten, welche Software Ihre Branche nutzt und was Sie schon kennen – und empfehlen dann, was wirklich passt.' ),
					array( 'Was kostet das Startpaket?', 'Das hängt davon ab, was Sie brauchen. Nach einem kurzen Gespräch bekommen Sie ein Angebot mit fixen Positionen – ohne versteckte Kosten.' ),
				),
				'related'        => array( 'windows-server-office-365', 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Windows Server & Microsoft 365 */

	$pages['windows-server-office-365'] = array(
		'title'   => 'Windows Server & Microsoft 365',
		'excerpt' => 'Einrichtung, Migration und Betreuung von Windows Server und Microsoft 365 – inklusive Datensicherung, Absicherung und Support durch ME-IT in Hallein.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Windows Server & Microsoft 365: betreut, migriert, abgesichert',
			'_meit_seo_title'    => 'Windows Server und Microsoft 365 Betreuung | ME-IT',
			'_meit_meta_desc'    => 'Einrichtung, Migration und Betreuung von Windows Server und Microsoft 365, inklusive Datensicherung und Support durch ME-IT in Hallein.',
			'_meit_service_name' => 'Windows Server und Microsoft 365 Betreuung',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Server & Cloud',
				'intro_title'    => 'Zuverlässig und passend für Ihr Unternehmen',
				'intro'          => array(
					'Ob klassischer Server im Haus, Microsoft 365 in der Cloud oder eine Kombination aus beidem: Wir richten Ihre Umgebung so ein, dass sie sicher läuft, gut zu verwalten ist und mit Ihrem Unternehmen mitwächst.',
					'Bestehende Systeme übernehmen wir, migrieren E-Mail und Dateien ohne Datenverlust und betreuen den laufenden Betrieb – inklusive Updates, Überwachung und Sicherung.',
				),
				'list_title'     => 'Unsere Leistungen',
				'list'           => array(
					'Installation und Konfiguration von Windows Server (vor Ort und hybrid)',
					'Verwaltung und Monitoring Ihrer Serverumgebung',
					'Microsoft 365: Einrichtung, Lizenzmanagement und Support',
					'Migration von E-Mail und Dateien zu Microsoft 365',
					'Verwaltung von Microsoft-Tenant und Entra ID (ehem. Azure AD)',
					'Sicherheitsoptimierung, Mehr-Faktor-Anmeldung und Backup',
					'Wartungsverträge für einen reibungslosen Betrieb',
				),
				'benefits_title' => 'Was Sie davon haben',
				'benefits'       => array(
					array( 'cloud', 'Arbeiten von überall', 'E-Mail, Kalender, Teams und Dateien sicher im Büro, im Homeoffice und unterwegs.' ),
					array( 'lock', 'Abgesichert', 'Mehr-Faktor-Anmeldung, sinnvolle Berechtigungen und Schutz vor Phishing statt Standard-Einstellungen.' ),
					array( 'backup', 'Gesichert', 'Microsoft sichert Ihre Daten nicht wie ein Backup – wir schon: Postfächer, OneDrive und SharePoint inklusive.' ),
					array( 'file-check', 'Lizenzen im Griff', 'Passende Lizenzen statt Überbezahlung – und ein Überblick, wer was nutzt.' ),
				),
				'faq'            => array(
					array( 'Brauchen wir noch einen eigenen Server?', 'Nicht immer. Viele kleine Betriebe kommen mit Microsoft 365 aus. Branchensoftware, große Datenmengen oder Geräte im Netzwerk sprechen manchmal für einen Server vor Ort. Wir beraten ehrlich, was in Ihrem Fall sinnvoll ist.' ),
					array( 'Ist Microsoft 365 automatisch gesichert?', 'Microsoft sorgt für Verfügbarkeit, aber nicht für ein klassisches Backup gegen Löschen, Ransomware oder Fehlbedienung. Ein separates Microsoft-365-Backup ist deshalb empfehlenswert.' ),
					array( 'Wie läuft eine E-Mail-Migration ab?', 'Wir planen die Umstellung, übertragen Postfächer, Kalender und Kontakte und stellen die Domain in einer Randzeit um. Ihr Team arbeitet am nächsten Tag im neuen System weiter.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'virtualisierung' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Netzwerk & WLAN */

	$pages['netzwerk-wlan-loesungen'] = array(
		'title'   => 'Netzwerk- & WLAN-Lösungen',
		'excerpt' => 'Strukturierte Verkabelung, Switches und WLAN für Betriebe: ME-IT plant Netzwerke, die auch unter Last stabil bleiben – in Salzburg und Umgebung.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Netzwerk- & WLAN-Lösungen für Unternehmen',
			'_meit_seo_title'    => 'Netzwerk- und WLAN-Lösungen für Firmen | ME-IT',
			'_meit_meta_desc'    => 'Strukturierte Verkabelung, Switches und WLAN für Betriebe: ME-IT plant Netzwerke, die auch unter Last stabil bleiben – in Salzburg und Umgebung.',
			'_meit_service_name' => 'Netzwerk- und WLAN-Lösungen',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Stabile Konnektivität',
				'intro_title'    => 'Das Netzwerk ist die Grundlage für alles andere',
				'intro'          => array(
					'Ob Büro, Praxis oder Gewerbe: Zuverlässige Konnektivität ist die Grundlage für produktives und störungsfreies Arbeiten. Telefonie, Cloud, Drucker und Kassensystem hängen am selben Netz.',
					'Wir planen, installieren und betreuen Ihr Netzwerk – passend für Ihre Anforderungen und mit hohem Sicherheitsniveau.',
				),
				'list_title'     => 'Unsere Leistungen',
				'list'           => array(
					'Planung und Aufbau von Unternehmensnetzwerken (LAN und WAN)',
					'WLAN-Systeme inklusive Mesh, Ausleuchtung und Optimierung',
					'Sichere Authentifizierung, VLANs und Netzsegmentierung',
					'Switches, Router und Access Points integrieren',
					'Monitoring, Fehlerdiagnose und Performance-Analyse',
					'Umsetzung von Sicherheitsstandards im Netzwerk',
				),
				'benefits_title' => 'Ein Netz, auf das Sie sich verlassen können',
				'benefits'       => array(
					array( 'network', 'Maßgeschneidert', 'Lösungen passend zu Ihren Anforderungen und Standorten – nicht von der Stange.' ),
					array( 'lock', 'Segmentiert', 'Gäste, Geräte und Büro in getrennten Netzen: Ein Problem bleibt dort, wo es entsteht.' ),
					array( 'pulse', 'Proaktiv überwacht', 'Wir sehen Ausfälle und Engpässe, bevor sie Ihren Betrieb stören.' ),
					array( 'map-pin', 'Vor Ort', 'Service in Hallein und Umgebung – mit langjähriger Erfahrung bei KMU.' ),
				),
				'faq'            => array(
					array( 'Warum ist unser WLAN langsam, obwohl das Internet schnell ist?', 'Häufige Ursachen sind ungünstig platzierte Access Points, überlastete Kanäle oder zu viele Geräte an einem Punkt. Mit einer Messung vor Ort finden wir die Ursache.' ),
					array( 'Was bringt ein Gäste-WLAN?', 'Besucher und private Geräte bekommen Internet, aber keinen Zugriff auf Ihre Server, Drucker oder Kassensysteme. Das ist ein einfacher, aber wirksamer Sicherheitsgewinn.' ),
				),
				'related'        => array( 'securepoint-firewall-it-security', 'voip-video-kommunikation', 'edr-mdr-soc' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Virtualisierung */

	$pages['virtualisierung'] = array(
		'title'   => 'Virtualisierung',
		'excerpt' => 'Mehrere Server auf einer Maschine: ME-IT plant und betreibt Virtualisierung mit Hyper-V – weniger Hardware, weniger Ausfall, klare Kosten.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Servervirtualisierung mit Hyper-V',
			'_meit_seo_title'    => 'Servervirtualisierung mit Hyper-V | ME-IT',
			'_meit_meta_desc'    => 'Mehrere Server auf einer Maschine: ME-IT plant und betreibt Virtualisierung mit Hyper-V – weniger Hardware, weniger Ausfall, klare Kosten.',
			'_meit_service_name' => 'Servervirtualisierung',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Effizient & ausfallsicher',
				'intro_title'    => 'Mehr Leistung aus weniger Hardware',
				'intro'          => array(
					'Mit Virtualisierung laufen Server, Speicher, Netzwerke und Desktops als virtuelle Ressourcen. Das sorgt für eine optimale Auslastung der Hardware, schnellere Bereitstellung und eine deutlich höhere Ausfallsicherheit.',
					'Ein virtueller Server lässt sich in Minuten sichern, verschieben oder wiederherstellen – ein großer Vorteil, wenn es einmal darauf ankommt.',
				),
				'list_title'     => 'Unsere Virtualisierungs-Services',
				'list'           => array(
					'Planung und Konzeption individueller Lösungen',
					'Server- und Storage-Virtualisierung',
					'Desktop-Virtualisierung für schnelle Arbeitsplätze',
					'Netzwerkvirtualisierung für flexible, sichere Kommunikation',
					'Hochverfügbare, skalierbare Systeme',
					'Laufende Wartung, Monitoring und Support',
				),
				'benefits_title' => 'Warum virtualisieren',
				'benefits'       => array(
					array( 'chart', 'Weniger Kosten', 'Konsolidierung senkt Hardware-, Strom- und Betriebskosten.' ),
					array( 'zap', 'Schneller bereit', 'Neue Server und Ressourcen in Minuten statt Tagen.' ),
					array( 'refresh', 'Business Continuity', 'Schnelle Wiederherstellung ganzer Server aus der Sicherung.' ),
					array( 'eye', 'Zentral verwaltet', 'Alle virtuellen Systeme an einem Ort überwacht und gepflegt.' ),
				),
				'related'        => array( 'windows-server-office-365', 'cloud-backup-disaster-recovery', 'netzwerk-wlan-loesungen' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Drucker & Plotter */

	$pages['drucker-plotter-service-hallein-salzburg'] = array(
		'title'   => 'Drucker- & Plotter-Service',
		'excerpt' => 'Einrichtung, Wartung und Reparatur von Druckern und Plottern im Büro: ME-IT sorgt dafür, dass gedruckt wird, wenn es gebraucht wird – mit Spezialisierung auf HP-DesignJet-Plotter.',
		'meta'    => array(
			'_meit_kicker'       => 'Reparatur · Wartung · Verkauf',
			'_meit_hero_title'   => 'Drucker- und Plotter-Service in Hallein & Salzburg',
			'_meit_seo_title'    => 'Drucker- und Plotter-Service Hallein | ME-IT',
			'_meit_meta_desc'    => 'Einrichtung, Wartung und Reparatur von Druckern und Plottern im Büro: ME-IT sorgt dafür, dass gedruckt wird, wenn es gebraucht wird. HP-DesignJet-Spezialist.',
			'_meit_service_name' => 'Drucker- und Plotter-Service',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Drucker, Multifunktionsgeräte & Plotter',
				'intro_title'    => 'Das passende Gerät – und Service, wenn es streikt',
				'intro'          => array(
					'Sie suchen einen neuen Drucker oder Plotter für Büro, Architekturbüro oder Praxis? Wir finden passende Geräte, abgestimmt auf Ihre Anforderungen – unabhängig von Hersteller oder Marke.',
					'Und wenn Ihr HP-Plotter streikt, helfen wir mit fachkundiger Reparatur, Wartung und schnellem Service.',
				),
				'list_title'     => 'Unsere Leistungen',
				'list'           => array(
					'Verkauf von Druckern und Plottern aller gängigen Hersteller',
					'Beratung: Welches Modell passt zu Bedarf und Budget?',
					'Lieferung, Einrichtung und Netzwerkintegration',
					'Zubehör, Ersatzteile und Verbrauchsmaterial',
					'Reparatur, Wartung und Fehlerbehebung für HP-Plotter (DesignJet & Großformat)',
				),
				'benefits_title' => 'Ihre Vorteile',
				'benefits'       => array(
					array( 'map-pin', 'Regional & schnell', 'Kurze Wege und persönlicher Service in Hallein und Salzburg.' ),
					array( 'printer', 'HP-Plotter-Spezialist', 'Erfahrung aus vielen Einsätzen im technischen Bereich.' ),
					array( 'layers', 'Alles aus einer Hand', 'Beratung, Verkauf, Installation und Support.' ),
				),
				'related'        => array( 'netzwerk-wlan-loesungen', 'services', 'it-fuer-ordinationen' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Firewall & IT-Security */

	$pages['securepoint-firewall-it-security'] = array(
		'title'   => 'Securepoint Firewall & IT-Security',
		'excerpt' => 'Firewall, Endpoint-Schutz und E-Mail-Sicherheit für Unternehmen: ME-IT schützt Ihre IT mit Securepoint, ESET und Hornetsecurity – und schult Ihr Team gegen Phishing.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Sicherheit',
			'_meit_hero_title'   => 'Securepoint Firewall & Unternehmenssicherheit',
			'_meit_seo_title'    => 'Securepoint Firewall und IT-Sicherheit | ME-IT',
			'_meit_meta_desc'    => 'Firewall, Endpoint-Schutz und E-Mail-Sicherheit für Unternehmen: ME-IT schützt Ihre IT mit Securepoint, ESET und Hornetsecurity.',
			'_meit_service_name' => 'Firewall und IT-Sicherheit',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Mehrschichtiger Schutz',
				'intro_title'    => 'Sicherheit beginnt an der Grenze Ihres Netzwerks',
				'intro'          => array(
					'Eine professionelle Firewall ist das Fundament: Sie kontrolliert, was in Ihr Netzwerk hinein und hinaus darf, ermöglicht sichere Fernzugriffe und filtert Schadsoftware und Spam.',
					'Dazu kommen Virenschutz auf jedem Gerät, abgesicherte E-Mails und Mitarbeitende, die Phishing erkennen. Erst zusammen ergibt das wirksamen Schutz.',
				),
				'list_title'     => 'Unsere IT-Security-Services',
				'list'           => array(
					'Installation und Einrichtung von Securepoint-Firewalls',
					'Netzwerkschutz vor Viren, Malware und Spam',
					'VPN-Lösungen für sichere Fernzugriffe',
					'Regelmäßige Updates und Sicherheitschecks',
					'Überwachung und Protokollierung des Netzwerkverkehrs',
					'Beratung und Umsetzung von Datenschutzrichtlinien (DSGVO)',
					'Awareness-Schulungen gegen Phishing',
				),
				'benefits_title' => 'Virenschutz, zentral überwacht',
				'benefits_lead'  => 'Wir setzen auf moderne Virenschutz-Lösungen, die sich direkt in unsere Fernwartungs- und Monitoring-Plattform (RMM) integrieren.',
				'benefits_dark'  => true,
				'benefits'       => array(
					array( 'eye', 'Zentraler Überblick', 'Den Schutzstatus aller Endgeräte zentral überwachen und verwalten.' ),
					array( 'refresh', 'Automatische Updates', 'Updates und Scans per Fernzugriff steuern und kontrollieren.' ),
					array( 'alert', 'Sofortige Alarmierung', 'Bei Sicherheitsvorfällen werden wir sofort benachrichtigt.' ),
					array( 'tool', 'Patch-Management', 'Sicherheitsupdates für Windows und Programme effizient automatisiert.' ),
				),
				'extra'          => meit_b_section(
					meit_b_columns(
						array(
							array(
								array(
									meit_b_p( 'Der nächste Schritt', 'eyebrow' ),
									meit_b_h( 'Virenschutz erkennt Bekanntes. EDR erkennt Verhalten.' ),
									meit_b_p( 'Viele Angriffe kommen heute ohne klassische Schadsoftware aus: gestohlene Passwörter, Fernwartungs-Tools, PowerShell. Endpoint Detection &amp; Response (EDR) erkennt solche Muster – und mit Managed Detection &amp; Response (MDR) reagiert rund um die Uhr ein Security-Team.' ),
								),
								'60%',
							),
							array(
								array(
									meit_b_buttons( array( array( 'EDR, MDR & SOC ansehen', meit_c_url( 'edr-mdr-soc' ) ) ) ),
								),
								'40%',
							),
						),
						'meit-split'
					)
				),
				'faq'            => array(
					array( 'Reicht die Firewall im Internet-Router nicht aus?', 'Router-Firewalls blockieren eingehende Verbindungen, mehr aber nicht. Eine Unternehmens-Firewall prüft Inhalte, filtert Schadsoftware, trennt Netzbereiche, protokolliert und ermöglicht sichere VPN-Zugänge.' ),
					array( 'Was bringt eine Awareness-Schulung?', 'Die meisten erfolgreichen Angriffe beginnen mit einer E-Mail. Wer Phishing erkennt, klickt nicht – das ist oft der günstigste Schutz überhaupt.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'netzwerk-wlan-loesungen' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Cloud Backup & Disaster Recovery */

	$pages['cloud-backup-disaster-recovery'] = array(
		'title'   => 'Cloud Backup & Disaster Recovery',
		'excerpt' => 'Was passiert, wenn morgen alles weg ist? ME-IT richtet Backups und Wiederanlaufpläne ein, mit denen Ihr Betrieb in Stunden wieder läuft – und testet sie regelmäßig.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Sicherheit · B2B',
			'_meit_hero_title'   => 'Cloud Backup & Disaster Recovery für Unternehmen',
			'_meit_seo_title'    => 'Cloud Backup und Disaster Recovery | ME-IT',
			'_meit_meta_desc'    => 'Was passiert, wenn morgen alles weg ist? ME-IT richtet Backups und Wiederanlaufpläne ein, mit denen Ihr Betrieb in Stunden wieder läuft.',
			'_meit_service_name' => 'Cloud Backup und Disaster Recovery',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Datensicherung mit Plan',
				'intro_title'    => 'Ein Backup ist nur so gut wie seine Wiederherstellung',
				'intro'          => array(
					'Wir sorgen dafür, dass Ihre Geschäftsdaten regelmäßig, automatisch und verschlüsselt gesichert werden – vor Ort für die schnelle Rückspielung und in zertifizierten Rechenzentren außer Haus für den Ernstfall.',
					'Und weil eine Sicherung erst im Notfall zeigt, was sie taugt, testen wir die Wiederherstellung regelmäßig – nicht erst dann, wenn es darauf ankommt.',
				),
				'list_title'     => 'Unser Leistungsportfolio',
				'list'           => array(
					'Einrichtung und Konfiguration automatischer Cloud-Backups',
					'Auswahl passender Speicherorte und Sicherungsintervalle',
					'Backup von Servern, Datenbanken, VMs, Endgeräten und Microsoft 365',
					'Disaster-Recovery-Pläne: wer macht was, in welcher Reihenfolge',
					'Notfallwiederherstellung zur Minimierung von Ausfallzeiten',
					'Regelmäßige Tests der Wiederherstellung',
					'Beratung zu Compliance und Datenschutz (DSGVO)',
				),
				'benefits_title' => 'Vorbereitet auf den schlimmsten Tag',
				'benefits'       => array(
					array( 'cloud', 'Kopie außer Haus', 'Schutz vor Datenverlust durch Offsite-Backup in zertifizierten Rechenzentren.' ),
					array( 'zap', 'Schnell wieder arbeiten', 'Hohe Verfügbarkeit durch rasche Wiederherstellung im Katastrophenfall.' ),
					array( 'lock', 'Ransomware-resistent', 'Unveränderliche bzw. getrennte Sicherungen, die ein Angreifer nicht mitverschlüsseln kann.' ),
					array( 'refresh', 'Automatisiert', 'Minimaler Aufwand für Sie – Überwachung und Kontrolle übernehmen wir.' ),
				),
				'extra'          => meit_b_section(
					array(
						meit_b_head( 'Die 3-2-1-Regel', 'Drei Kopien. Zwei Medien. Eine außer Haus.', '', 'center' ),
						meit_b_stats(
							array(
								array( '3', 'Kopien Ihrer Daten: das Original und zwei Sicherungen', true ),
								array( '2', 'unterschiedliche Speichermedien, z. B. NAS und Cloud', true ),
								array( '1', 'Kopie außer Haus – geschützt vor Brand, Diebstahl und Ransomware', true ),
							),
							'14rem'
						),
					),
					'dark'
				),
				'faq'            => array(
					array( 'Wie oft wird gesichert?', 'Das richtet sich danach, wie viel Arbeit Sie im Ernstfall maximal verlieren dürfen. Für die meisten Betriebe sichern wir mindestens täglich, wichtige Systeme auch mehrmals am Tag.' ),
					array( 'Wie lange dauert eine Wiederherstellung?', 'Einzelne Dateien sind in Minuten zurück. Für komplette Server legen wir im Wiederanlaufplan fest, welche Systeme zuerst laufen müssen – und testen, ob die Zeiten realistisch sind.' ),
					array( 'Ersetzt ein Backup den Virenschutz?', 'Nein. Backup sorgt dafür, dass Sie nach einem Vorfall wieder arbeiten können. Virenschutz, EDR und Firewall sollen verhindern, dass es überhaupt so weit kommt. Beides gehört zusammen.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'virtualisierung', 'windows-server-office-365' ),
			)
		),
	);

	/* ------------------------------------------------------------------ VoIP */

	$pages['voip-video-kommunikation'] = array(
		'title'   => 'VoIP & Video-Kommunikation',
		'excerpt' => 'Moderne Telefonanlage ohne eigene Hardware: ME-IT richtet VoIP und Videokonferenzen ein – erreichbar im Büro, zuhause und unterwegs.',
		'meta'    => array(
			'_meit_kicker'       => 'Kommunikation',
			'_meit_hero_title'   => 'VoIP-Telefonie & Video-Kommunikation aus einer Hand',
			'_meit_seo_title'    => 'VoIP-Telefonie und Videokommunikation | ME-IT',
			'_meit_meta_desc'    => 'Moderne Telefonanlage ohne eigene Hardware: ME-IT richtet VoIP und Videokonferenzen ein – erreichbar im Büro, zuhause und unterwegs.',
			'_meit_service_name' => 'VoIP-Telefonie und Videokommunikation',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Moderne Unternehmenskommunikation',
				'intro_title'    => 'Erreichbar – egal wo Sie gerade arbeiten',
				'intro'          => array(
					'Wir richten VoIP-Telefonanlagen und Video-Kommunikation ein, die zu Ihrem Unternehmen passen. Ob im Büro, im Homeoffice oder unterwegs: Ihre Nummer klingelt dort, wo Sie sind.',
					'Tischtelefone, Softphones am PC und Apps am Handy arbeiten zusammen – auf Wunsch auch mit Microsoft Teams.',
				),
				'list_title'     => 'Unsere Leistungen',
				'list'           => array(
					'Installation und Konfiguration von VoIP-Telefonanlagen',
					'Video-Konferenzsysteme und Collaboration-Tools',
					'Anbindung an Microsoft Teams, Zoom oder andere Plattformen',
					'Tischtelefone, Softphones und Apps',
					'Verschlüsselung von Sprach- und Videodaten',
					'Skalierbar vom kleinen Team bis zu mehreren Standorten',
					'Einschulung Ihrer Mitarbeitenden',
				),
				'benefits_title' => 'Warum VoIP',
				'benefits'       => array(
					array( 'chart', 'Kosten sparen', 'Internet-Telefonie statt alter ISDN- oder Analoganschlüsse.' ),
					array( 'headset', 'HD-Qualität', 'Klare Sprache und gute Videoqualität für professionelle Gespräche.' ),
					array( 'layers', 'Gut integriert', 'Einfache Einbindung in bestehende IT- und Netzwerksysteme.' ),
					array( 'lock', 'Verschlüsselt', 'Sichere Kommunikation für Datenschutz und Vertraulichkeit.' ),
				),
				'related'        => array( 'netzwerk-wlan-loesungen', 'windows-server-office-365', 'services' ),
			)
		),
	);

	/* ------------------------------------------------------------------ EDR / MDR / SOC (neu) */

	$pages['edr-mdr-soc'] = require __DIR__ . '/page-edr-mdr-soc.php';

	/* ------------------------------------------------------------------ Privatkunden */

	$pages['privatkunden'] = array(
		'title'   => 'Privatkunden',
		'excerpt' => 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause: ME-IT unterstützt Privatkunden in Hallein und Umgebung – verständlich, vor Ort und zu fairen Preisen.',
		'meta'    => array(
			'_meit_kicker'     => 'Für Privatkunden',
			'_meit_hero_title' => 'IT-Hilfe für Zuhause in Hallein & Salzburg – schnell und zuverlässig',
			'_meit_cta1_text'  => 'Termin vereinbaren',
			'_meit_cta1_url'   => meit_c_url( 'contact' ),
			'_meit_seo_title'  => 'IT-Service für Privatkunden | ME-IT Hallein',
			'_meit_meta_desc'  => 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause. ME-IT unterstützt Privatkunden in Hallein und Umgebung – verständlich und vor Ort.',
		),
		'content' => meit_b_join(
			meit_b_section(
				array(
					meit_b_head( 'Wobei wir helfen', 'Technik, die einfach läuft', 'Der PC ist langsam, der Drucker will nicht oder das WLAN bricht ständig ab? Wir finden die Ursache und lösen das Problem – unkompliziert, verständlich und zu fairen Preisen. Vor Ort, in unserer Werkstatt oder per Fernwartung.' ),
					meit_b_grid( meit_c_service_cards( array( 'pc-laptop-service', 'wlan-heimnetzwerke', 'backup-datensicherheit', 'videoueberwachung-zuhause' ) ), '14rem' ),
				)
			),
			meit_b_section(
				array(
					meit_b_head( 'Ihre Vorteile', 'Regional und persönlich – kein Callcenter' ),
					meit_b_grid(
						array(
							meit_b_card( 'user', 'Persönlich', 'Sie sprechen mit dem Techniker, der Ihnen auch hilft.' ),
							meit_b_card( 'map-pin', 'Vor Ort', 'Schneller Service in Hallein, Salzburg und im Tennengau.' ),
							meit_b_card( 'file-check', 'Faire Preise', 'Transparente Beratung, keine Überraschungen auf der Rechnung.' ),
							meit_b_card( 'shield', 'Sicher', 'Virenentfernung, Schutz und Datensicherung aus Profi-Hand.' ),
						),
						'14rem'
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( 'So einfach geht’s', 'In drei Schritten zur Lösung' ),
					meit_b_steps(
						array(
							array( 'Anrufen oder schreiben', 'Erzählen Sie kurz, was nicht funktioniert. Oft können wir schon am Telefon einschätzen, was es braucht.' ),
							array( 'Termin vereinbaren', 'Bei Ihnen zuhause, in unserer Werkstatt oder per Fernwartung – wie es für Sie passt.' ),
							array( 'Problem gelöst', 'Wir reparieren, richten ein und erklären, was wir gemacht haben.' ),
						),
						'15rem'
					),
				)
			)
		),
	);

	$pages['pc-laptop-service'] = array(
		'title'   => 'PC- & Laptop-Service',
		'excerpt' => 'Wenn der Laptop nicht mehr startet, der PC immer langsamer wird oder plötzlich Dateien fehlen, hilft ME-IT weiter – persönlich, nachvollziehbar und ohne Fachchinesisch.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'PC- und Laptop-Service in Salzburg und Hallein',
			'_meit_cta1_text'    => 'Reparatur anfragen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'PC- und Laptop-Service Hallein | ME-IT',
			'_meit_meta_desc'    => 'Langsamer PC, defekter Laptop, Datenverlust? ME-IT repariert, richtet ein und rettet Daten – für Privatkunden in Hallein und dem Tennengau.',
			'_meit_service_name' => 'PC- und Laptop-Reparatur',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Reparatur & Einrichtung',
				'intro_title'    => 'Wenn der Computer genau dann streikt, wenn man ihn braucht',
				'intro'          => array(
					'Viren, ein defekter Bildschirm, langsames Arbeiten oder ein kaputtes Netzteil – wir finden die Ursache und reparieren Ihr Gerät in unserer Werkstatt oder bei Ihnen zuhause.',
					'Wir arbeiten für Privatkunden und kleine Betriebe in der Stadt Salzburg und im gesamten Tennengau. Sie erreichen uns Montag bis Donnerstag von 7:30 bis 16:30 Uhr und freitags bis 13:30 Uhr.',
				),
				'list_title'     => 'Womit Kunden am häufigsten zu uns kommen',
				'list'           => array(
					'Fehlerdiagnose und Reparatur von PCs und Laptops',
					'Viren- und Trojaner-Entfernung',
					'Windows-Neuinstallation und System-Updates',
					'Aufrüstung (Arbeitsspeicher, SSD, Grafikkarte)',
					'Datenrettung und Datensicherung',
					'Reinigung und Wartung (Überhitzung, Lüftertausch)',
				),
				'benefits_title' => 'Darauf können Sie sich verlassen',
				'benefits'       => array(
					array( 'user', 'Persönlicher Service', 'In Hallein und Salzburg – Sie wissen, wer an Ihrem Gerät arbeitet.' ),
					array( 'zap', 'Schnelle Hilfe', 'Vor Ort, in unserer Werkstatt oder per Fernwartung.' ),
					array( 'file-check', 'Faire Preise', 'Transparent und nachvollziehbar – vorher besprochen.' ),
					array( 'check-circle', 'Erfahrung', 'IT-Erfahrung aus vielen Jahren im Firmen- und Privatbereich.' ),
				),
				'related'        => array( 'backup-datensicherheit', 'wlan-heimnetzwerke', 'videoueberwachung-zuhause' ),
			)
		),
	);

	$pages['wlan-heimnetzwerke'] = array(
		'title'   => 'WLAN & Heimnetzwerke',
		'excerpt' => 'Kein Empfang im Obergeschoss? ME-IT plant und richtet WLAN und Heimnetzwerke ein, die im ganzen Haus funktionieren – in Hallein und Umgebung.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'WLAN & Heimnetzwerk – schnell und stabil in jedem Zimmer',
			'_meit_cta1_text'    => 'WLAN-Check anfragen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'WLAN und Heimnetzwerk einrichten | ME-IT Hallein',
			'_meit_meta_desc'    => 'Kein Empfang im Obergeschoss? ME-IT plant und richtet WLAN und Heimnetzwerke ein, die im ganzen Haus funktionieren – in Hallein und Umgebung.',
			'_meit_service_name' => 'WLAN- und Heimnetzwerk-Einrichtung',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Heimnetz',
				'intro_title'    => 'Im Wohnzimmer läuft Netflix, im Büro stockt die E-Mail?',
				'intro'          => array(
					'Viele Haushalte kennen das: In einem Raum läuft alles ruckelfrei, im nächsten bricht die Verbindung ab. Mit modernen WLAN-Lösungen wie Mesh-Systemen sorgen wir dafür, dass Sie in jedem Zimmer stabiles Internet haben – fürs Homeoffice, Streaming oder Gaming.',
				),
				'list_title'     => 'Das machen wir für Sie',
				'list'           => array(
					'WLAN-Optimierung und mehr Reichweite',
					'Einrichtung von Mesh-WLAN-Systemen',
					'Router- und Repeater-Einrichtung',
					'Netzwerkkabel und Access Points installieren',
					'Drucker, TV und NAS ins Netzwerk einbinden',
					'Smart-Home-Geräte sicher integrieren',
				),
				'benefits_title' => 'Ihre Vorteile',
				'benefits'       => array(
					array( 'map-pin', 'Vor Ort', 'Schneller Service in Hallein und Salzburg.' ),
					array( 'wifi', 'Stabil', 'Langfristig stabiles und sicheres WLAN im ganzen Haus.' ),
					array( 'user', 'Ein Ansprechpartner', 'Für Technik und Service – auch später noch.' ),
				),
				'related'        => array( 'pc-laptop-service', 'videoueberwachung-zuhause', 'backup-datensicherheit' ),
			)
		),
	);

	$pages['backup-datensicherheit'] = array(
		'title'   => 'Backup & Datensicherheit',
		'excerpt' => 'Fotos, Dokumente, Erinnerungen: ME-IT richtet automatische Backups ein, damit Ihre Daten einen Gerätedefekt, Diebstahl oder Virenbefall überstehen.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'Backup & Datensicherheit für Zuhause',
			'_meit_seo_title'    => 'Backup und Datensicherheit für zuhause | ME-IT',
			'_meit_meta_desc'    => 'Fotos, Dokumente, Erinnerungen: ME-IT richtet automatische Backups ein, damit Ihre Daten einen Gerätedefekt oder Diebstahl überstehen.',
			'_meit_service_name' => 'Datensicherung für Privatkunden',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Nie wieder Datenverlust',
				'intro_title'    => 'Ein Festplatten-Crash – und die Urlaubsfotos sind weg?',
				'intro'          => array(
					'Ein Festplattendefekt, ein Virenbefall oder ein versehentlich gelöschter Ordner – und schon sind wertvolle Erinnerungen oder wichtige Unterlagen verloren.',
					'Wir richten automatische, regelmäßige Datensicherungen ein, die im Notfall eine schnelle und unkomplizierte Wiederherstellung ermöglichen.',
				),
				'list_title'     => 'Unsere Leistungen im Überblick',
				'list'           => array(
					'Automatische Datensicherung (lokal und Cloud)',
					'Backup auf externer Festplatte oder NAS',
					'Sichere Cloud-Backups (z. B. Microsoft 365, Google Drive)',
					'Datenrettung bei versehentlich gelöschten Dateien',
					'Schutz vor Viren und Ransomware durch getrennte Sicherungen',
					'Beratung zur passenden Backup-Strategie',
				),
				'benefits_title' => 'Ihre Vorteile',
				'benefits'       => array(
					array( 'backup', 'Einfach zu bedienen', 'Professionelle Backup-Systeme, die im Hintergrund laufen.' ),
					array( 'user', 'Persönliche Beratung', 'Individuelle Lösungen statt Einheitspaket.' ),
					array( 'zap', 'Soforthilfe', 'Schnelle Unterstützung, wenn doch einmal etwas weg ist.' ),
					array( 'map-pin', 'Regional', 'Betreuung in Hallein und Salzburg.' ),
				),
				'related'        => array( 'pc-laptop-service', 'wlan-heimnetzwerke', 'videoueberwachung-zuhause' ),
			)
		),
	);

	$pages['videoueberwachung-zuhause'] = array(
		'title'   => 'Videoüberwachung zuhause',
		'excerpt' => 'Kameras, die wirklich etwas zeigen: Planung, Montage und Einrichtung von Videoüberwachung für Ihr Zuhause – datenschutzkonform, mit Live-Bild am Handy.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'Videoüberwachung für Zuhause in Hallein & Salzburg',
			'_meit_seo_title'    => 'Videoüberwachung für zuhause | ME-IT Hallein',
			'_meit_meta_desc'    => 'Kameras, die wirklich etwas zeigen: Planung, Montage und Einrichtung von Videoüberwachung für Ihr Zuhause, DSGVO-konform von ME-IT in Hallein.',
			'_meit_service_name' => 'Videoüberwachung für Privathaushalte',
		),
		'content' => meit_c_service_page(
			array(
				'intro_eyebrow'  => 'Mehr Sicherheit',
				'intro_title'    => 'Alles im Blick – auch wenn Sie nicht da sind',
				'intro'          => array(
					'Einbrüche, Vandalismus oder einfach das gute Gefühl, alles im Blick zu haben: Mit einer professionellen Videoüberwachung sorgen Sie für Sicherheit zuhause.',
					'Wir planen, installieren und konfigurieren Kamerasysteme, die einfach zu bedienen und zuverlässig sind – und beraten Sie dazu, was Sie filmen dürfen und was nicht.',
				),
				'list_title'     => 'Unsere Leistungen im Überblick',
				'list'           => array(
					'Installation von Überwachungskameras (innen und außen)',
					'WLAN- und kabelgebundene Lösungen',
					'Live-Bild am Smartphone oder Tablet',
					'Aufzeichnung lokal oder in der Cloud',
					'Einbindung ins Smart-Home-System',
					'Beratung zu Datenschutz und rechtlichen Vorgaben',
				),
				'benefits_title' => 'Ihre Vorteile',
				'benefits'       => array(
					array( 'home', 'Für Haus & Wohnung', 'Lösungen, die zu Ihrem Zuhause passen.' ),
					array( 'laptop', 'Einfache Bedienung', 'Über App und PC – ohne Technik-Studium.' ),
					array( 'lock', 'Sicher vernetzt', 'Langjährige Erfahrung in Netzwerken und IT-Sicherheit.' ),
					array( 'map-pin', 'Regional', 'Betreuung in Hallein und Salzburg.' ),
				),
				'related'        => array( 'wlan-heimnetzwerke', 'backup-datensicherheit', 'pc-laptop-service' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Über uns */

	$pages['about'] = array(
		'title'   => 'Über uns',
		'excerpt' => 'ME-IT wurde 2024 von Michael Esterbauer in Hallein gegründet und betreut Unternehmen und Privatkunden im Tennengau persönlich und verlässlich.',
		'meta'    => array(
			'_meit_kicker'     => 'Über ME-IT',
			'_meit_hero_title' => 'IT-Betreuung aus Hallein – persönlich und verlässlich',
			'_meit_seo_title'  => 'Über ME-IT | IT-Betreuung aus Hallein',
			'_meit_meta_desc'  => 'ME-IT wurde 2024 von Michael Esterbauer in Hallein gegründet und betreut Unternehmen und Privatkunden im Tennengau persönlich und verlässlich.',
		),
		'content' => meit_b_join(
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Herzlich willkommen', 'eyebrow' ),
								meit_b_h( 'Gegründet 2024 in Hallein' ),
								meit_b_p( 'ME-IT wurde im Jahr 2024 von Michael Esterbauer gegründet. Mit Sitz in Hallein betreuen wir Kunden in der Region und darüber hinaus – mit dem Anspruch, eine sichere und zuverlässige IT-Infrastruktur zu bieten.' ),
								meit_b_p( '<strong>Unsere Mission:</strong> innovative und maßgeschneiderte IT-Lösungen, die zu den Bedürfnissen unserer Kunden passen. Wir unterstützen Unternehmen dabei, ihre IT effizient zu nutzen und ihre Ziele zu erreichen.' ),
							),
							'58%',
						),
						array(
							meit_b_group(
								array(
									meit_b_h( 'Michael Esterbauer', 3 ),
									meit_b_p( 'Geschäftsführer &amp; Techniker', 'price-note' ),
									meit_b_p( 'Ihr direkter Ansprechpartner – von der ersten Beratung bis zur laufenden Betreuung.' ),
									meit_b_buttons( array( array( 'Kontakt aufnehmen', meit_c_url( 'contact' ) ) ) ),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card meit-icon-user',
								)
							),
							'42%',
						),
					),
					'meit-split'
				)
			),
			meit_b_zoom( 'Wir kümmern uns um Ihre IT. <em>Sie sich um Ihr Geschäft.</em>' ),
			meit_b_section(
				array(
					meit_b_head( 'Unsere Werte', 'Wofür ME-IT steht' ),
					meit_b_grid(
						array(
							meit_b_card( 'user', 'Persönliche Betreuung', 'Direkter Kontakt und individuelle Lösungen für Ihr Unternehmen stehen an erster Stelle.' ),
							meit_b_card( 'graduation', 'Kompetenz & Erfahrung', 'Langjährige IT-Erfahrung und ständige Weiterbildung für moderne, zuverlässige Technologien.' ),
							meit_b_card( 'file-check', 'Verlässlichkeit & Transparenz', 'Klare Kommunikation, nachvollziehbare Angebote und transparente Abläufe – ohne versteckte Kosten.' ),
							meit_b_card( 'rocket', 'Ihr Erfolg ist unser Antrieb', 'Wir begleiten Sie bei allen IT-Fragen als verlässlicher Partner für Ihren digitalen Erfolg.' ),
						),
						'14rem'
					),
				),
				'mist'
			)
		),
	);

	/* ------------------------------------------------------------------ Kontakt */

	$pages['contact'] = array(
		'title'   => 'Kontakt',
		'excerpt' => 'Sie haben Fragen zu unseren IT-Dienstleistungen oder möchten ein unverbindliches Beratungsgespräch vereinbaren? Rufen Sie an, schreiben Sie uns oder nutzen Sie das Formular.',
		'meta'    => array(
			'_meit_kicker'     => 'Kontakt',
			'_meit_hero_title' => 'Wir helfen Ihnen gerne!',
			'_meit_hero_style' => 'default',
			'_meit_cta1_text'  => 'Zum Anfrageformular',
			'_meit_cta1_url'   => '#anfrage',
			'_meit_hide_cta'   => '1',
			'_meit_seo_title'  => 'Kontakt | ME-IT IT-Dienstleister Hallein',
			'_meit_meta_desc'  => 'Fragen zur IT-Betreuung? ME-IT in Hallein erreichen Sie unter +43 6245 21911 oder per Formular – Mo bis Do 7:30 bis 16:30, Fr bis 13:30 Uhr.',
		),
		'content' => meit_b_join(
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_p( 'Schreiben Sie uns', 'eyebrow' ),
								meit_b_h( 'Ihre Anfrage' ),
								meit_b_p( 'Ob per Telefon, E-Mail oder über das Formular – wir freuen uns auf Ihre Anfrage und melden uns schnellstmöglich zurück. Gemeinsam finden wir die passende IT-Lösung.' ),
								meit_b_shortcode( '[meit_formular]' ),
							),
							'58%',
						),
						array(
							array(
								meit_b_shortcode( '[meit_kontakt]' ),
							),
							'42%',
						),
					),
					'',
					'wide',
					'top'
				),
				'',
				'',
				'anfrage'
			)
		),
	);

	return $pages;
}
