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
require_once __DIR__ . '/extras.php';

/**
 * Kurzinfo zu Leistungsseiten (für Querverweise).
 *
 * @return array slug => [ Titel, Symbol, Kurztext ]
 */
function meit_c_services() {
	return meit_service_catalog();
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
function meit_c_related( $slugs, $title = 'Weitere Leistungen, die dazu passen' ) {
	return meit_b_section(
		array(
			meit_b_head( '', $title ),
			meit_b_grid( meit_c_service_cards( $slugs ), '16rem' ),
		),
		'mist'
	);
}

/**
 * Sektion „Weitere kostenlose Tools“ mit Karten und Link zur Übersicht.
 *
 * @param string[] $slugs Seiten-Slugs aus dem Leistungskatalog.
 */
function meit_c_tools_section( $slugs ) {
	return meit_b_section(
		array(
			meit_b_head( '', 'Weitere kostenlose Tools' ),
			meit_b_grid( meit_c_service_cards( $slugs, 'Öffnen' ), '16rem' ),
			meit_b_buttons(
				array(
					array( 'Alle Tools im Überblick', meit_c_url( 'it-sicherheit-testen' ), 'outline' ),
				)
			),
		)
	);
}

/**
 * Je Leistungsseite: passende Szene (animierte Grafik) und passende Selbsttests (Reihe der Werkzeug-Vitrine).
 *
 * @param string $slug Seiten-Slug.
 * @return array { scene, tools, tools_title }
 */
function meit_c_page_more( $slug ) {
	$map = array(
		'netzwerk-wlan-loesungen'                 => array( 'netz', 'netz,check,eol', 'Wie gut ist Ihr Netzwerk aufgestellt?' ),
		'windows-server-office-365'               => array( 'm365', 'm365,mail,eol', 'Microsoft 365, E-Mail und Server selbst prüfen' ),
		'ki-im-betrieb'                           => array( 'ki', 'm365,pass,phish', 'Vor dem KI-Start: Konten und Freigaben selbst prüfen' ),
		'virtualisierung'                         => array( 'virt', 'eol,backup,cost', 'Wie lange laufen Ihre Server noch?' ),
		'securepoint-firewall-it-security'        => array( 'firewall', 'check,netz,phish', 'Wie gut ist Ihr Betrieb geschützt?' ),
		'cloud-backup-disaster-recovery'          => array( 'backup', 'backup,cost,check', 'Hält Ihre Sicherung, was sie verspricht?' ),
		'voip-video-kommunikation'                => array( 'voip', 'check,cost', 'Ihre IT im Schnell-Check' ),
		'drucker-plotter-service-hallein-salzburg' => array( 'drucker', 'check,eol', 'Ihre IT im Schnell-Check' ),
		'hardware-verkauf'                        => array( 'hardware', 'eol,cost,check', 'Ist Ihre Technik noch aktuell?' ),
		'it-risikoanalyse-fuer-unternehmen'       => array( 'risiko', 'check,cyber,nis2', 'Vorab selbst einschätzen' ),
		'neugruender'                             => array( 'gruender', 'check,mail,pass', 'Von Anfang an sicher starten' ),
		'pc-laptop-service'                       => array( 'pc', 'eol,pass,backup', 'Gerät, Passwörter und Sicherung im Check' ),
		'wlan-heimnetzwerke'                      => array( 'wlan', 'pass,phish', 'Sicher zuhause: zwei schnelle Tests' ),
		'backup-datensicherheit'                  => array( 'backup-privat', 'backup,pass', 'Wie sicher sind Ihre Daten?' ),
		'videoueberwachung-zuhause'               => array( 'video', 'pass,phish', 'Sicher zuhause: zwei schnelle Tests' ),
	);
	if ( ! isset( $map[ $slug ] ) ) {
		return array();
	}
	return array(
		'scene'       => $map[ $slug ][0],
		'tools'       => $map[ $slug ][1],
		'tools_title' => $map[ $slug ][2],
	);
}

/**
 * Sektion mit der passenden Szene.
 */
function meit_c_scene_section( $scene ) {
	return meit_b_section(
		meit_b_dynamic(
			'meit/szene',
			array(
				'align' => 'wide',
				'scene' => $scene,
			)
		)
	);
}

/**
 * Sektion „Selbst testen“: passende Werkzeuge als Reihe mit Live-Vorschau.
 */
function meit_c_tools_row( $tools, $title, $variant = '' ) {
	return meit_b_section(
		meit_b_dynamic(
			'meit/werkzeuge',
			array(
				'align'   => 'wide',
				// Leer statt weglassen: sonst setzt der Block seine Vorgabe als Dachzeile ein.
				'eyebrow' => '',
				'title'   => $title,
				'intro'   => 'Kostenlos, ohne Anmeldung und in wenigen Minuten. Fast alle Werkzeuge werten nur in Ihrem Browser aus.',
				'button'  => 'Alle Werkzeuge ansehen',
				'tools'   => $tools,
				'layout'  => 'row',
			)
		),
		$variant
	);
}

/**
 * Sektion „Quellen zum Nachlesen“ (wie auf den Seiten Cyberversicherung, Netzwerk- und Microsoft-365-Check).
 *
 * @param array  $sources [ [ Titel, URL ], … ]
 * @param string $note    Stand-Hinweis unter der Liste.
 */
function meit_c_sources_section( $sources, $note ) {
	$items = array();
	foreach ( $sources as $s ) {
		$items[] = $s[0] . ': <a href="' . esc_attr( $s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $s[1] ) ) . '</a>';
	}
	return meit_b_section(
		meit_b_text(
			array(
				meit_b_h( 'Quellen zum Nachlesen', 3 ),
				meit_b_list( $items, 'meit-sources', true ),
				meit_b_p( $note, 'meit-cite' ),
			)
		),
		'',
		'',
		'quellen'
	);
}

/**
 * Standard-Leistungsseite: Einleitung + Leistungsliste, Vorteile, optional Ablauf/FAQ, Querverweise.
 *
 * @param array $p intro_eyebrow, intro_title, intro (Absätze), list_title, list, benefits_title, benefits (Karten), geraet (Gerät im Detail), extra (Blöcke), faq, related.
 */
function meit_c_service_page( $p ) {
	$intro = array();
	// Dachzeile nur, wenn eine gesetzt ist (kein leerer Absatz).
	if ( ! empty( $p['intro_eyebrow'] ) ) {
		$intro[] = meit_b_p( $p['intro_eyebrow'], 'eyebrow' );
	}
	$intro[] = meit_b_h( $p['intro_title'] );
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

	$extras = meit_content_extras();
	$x      = ( ! empty( $p['slug'] ) && isset( $extras[ $p['slug'] ] ) ) ? $extras[ $p['slug'] ] : array();
	$right  = array();
	if ( ! empty( $x['img'] ) ) {
		$right[] = meit_b_image( $x['img'], array( 'class' => 'meit-photo' ) );
	}
	$right[] = $list_card;

	$parts   = array();
	$parts[] = meit_b_section(
		array(
			! empty( $x['answer'] ) ? meit_b_answer( $x['answer'] ) : '',
			meit_b_columns(
				array(
					array( $intro, '55%' ),
					array( array_filter( $right ), '45%' ),
				),
				'meit-split',
				'wide',
				'top'
			),
		)
	);

	// Gerät, das sich beim Scrollen in seine Bauteile zerlegt (Block meit/geraet).
	if ( ! empty( $p['geraet'] ) ) {
		$parts[] = meit_b_dynamic(
			'meit/geraet',
			array(
				'geraet' => $p['geraet'],
				'align'  => 'full',
			)
		);
	}

	// Szene: Schritt für Schritt, wie die Leistung abläuft.
	$more = meit_c_page_more( isset( $p['slug'] ) ? $p['slug'] : '' );
	if ( ! empty( $more['scene'] ) ) {
		$parts[] = meit_c_scene_section( $more['scene'] );
	}

	$cards = array();
	foreach ( $p['benefits'] as $b ) {
		$cards[] = meit_b_card( $b[0], $b[1], $b[2] );
	}
	$parts[] = meit_b_section(
		array(
			meit_b_head( '', $p['benefits_title'], isset( $p['benefits_lead'] ) ? $p['benefits_lead'] : '' ),
			meit_b_grid( $cards, '15rem' ),
			! empty( $x['tip'] ) ? meit_b_tip( $x['tip'] ) : '',
		),
		isset( $p['benefits_dark'] ) && $p['benefits_dark'] ? 'dark' : 'mist'
	);

	if ( ! empty( $p['extra'] ) ) {
		$parts[] = $p['extra'];
	}

	// Passende Selbsttests (interne Verlinkung zu den Werkzeugen).
	if ( ! empty( $more['tools'] ) ) {
		$parts[] = meit_c_tools_row( $more['tools'], $more['tools_title'] );
	}

	if ( ! empty( $p['faq'] ) ) {
		$parts[] = meit_b_section(
			array(
				meit_b_head( '', isset( $p['faq_title'] ) ? $p['faq_title'] : 'Häufige Fragen', '', 'center' ),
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

	$pages['__front'] = require __DIR__ . '/page-home.php';

	/* ------------------------------------------------------------------ Dienstleistungen */

	$pages['services'] = array(
		'title'   => 'Dienstleistungen',
		'image'   => 'hero-services',
		'excerpt' => 'Ein Ansprechpartner für Server, Netzwerke, Cloud, Security und Telefonie: die IT-Leistungen von ME-IT für Betriebe in Hallein, Salzburg und dem Tennengau.',
		'meta'    => array(
			'_meit_kicker'       => 'Für Unternehmen',
			'_meit_hero_title'   => 'IT-Dienstleistungen für Unternehmen in Salzburg & Tennengau',
			'_meit_seo_title'    => 'IT-Dienstleistungen für Unternehmen | ME-IT Hallein',
			'_meit_meta_desc'    => 'Ein Ansprechpartner für Server, Netzwerke, Cloud, Firewall, EDR/MDR und Telefonie: ME-IT betreut Betriebe in Hallein, Salzburg und dem Tennengau.',
			'_meit_service_name' => 'IT-Betreuung und Managed Services',
		),
		'content' => meit_b_join(
			meit_b_section(
				array(
					meit_b_answer( 'ME-IT übernimmt für Betriebe in Hallein, Salzburg und im Tennengau die gesamte IT: Beratung und Planung, Server und Microsoft 365, die Einführung von KI wie Copilot oder ChatGPT, Netzwerk und WLAN, IT-Sicherheit bis hin zur 24/7-Überwachung, Backup, Telefonie und Drucker. Laufend betreut über einen Wartungsvertrag mit festen Leistungen und planbaren Kosten.' ),
					meit_b_head( '', 'Ein Ansprechpartner für Ihre gesamte IT', 'Statt Einzelteilen von vier Firmen bekommen Sie ein Gesamtpaket, bei dem Beratung, Einrichtung, laufender Betrieb und Sicherheit zusammenpassen.' ),
					meit_b_grid(
						array(
							meit_b_card( 'graduation', 'IT-Beratung & Planung', array( 'Analyse Ihrer bestehenden IT, Strategie und Budgetplanung, Auswahl passender Technologien und Begleitung von IT-Projekten von der Idee bis zur Übergabe.' ) ),
							meit_b_card( 'network', 'Netzwerk & Infrastruktur', array( 'Netzwerkdesign, Switches, WLAN, Firewall und Server, geplant für Ihren Betrieb und laufend gewartet.' ), 'Netzwerk & WLAN', meit_c_url( 'netzwerk-wlan-loesungen' ) ),
							meit_b_card( 'cloud', 'Cloud & Microsoft 365', array( 'Migration in die Cloud, Verwaltung von Microsoft 365, Entra ID und Lizenzen, sichere Freigaben mit Teams und SharePoint.' ), 'Microsoft 365 & Server', meit_c_url( 'windows-server-office-365' ) ),
							meit_b_card( 'shield', 'IT-Security', array( 'Firewall, Virenschutz, E-Mail-Sicherheit, Mehr-Faktor-Anmeldung, Penetrationstests zum Aufspüren und Schließen von Sicherheitslücken sowie Awareness-Schulungen für Ihr Team.' ), 'Firewall & IT-Security', meit_c_url( 'securepoint-firewall-it-security' ) ),
							meit_b_card( 'file-check', 'Datenschutz & Compliance', array( 'Technische Maßnahmen, mit denen Ihre IT gesetzliche und branchenspezifische Vorgaben wie DSGVO und NIS2 einhält. Wir setzen sie um und dokumentieren sie nachvollziehbar.' ), 'NIS2-Check', meit_c_url( 'nis2-check' ) ),
							meit_b_card( 'radar', 'Managed Detection & Response', array( 'EDR auf allen Geräten und 24/7-Überwachung durch ein Security Operations Center, inklusive Reaktion auf Angriffe.' ), 'EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ) ),
							meit_b_card( 'backup', 'Backup & Disaster Recovery', array( 'Mehrstufige Sicherung mit Kopie außer Haus, Wiederanlaufpläne und regelmäßige Wiederherstellungstests.' ), 'Cloud Backup', meit_c_url( 'cloud-backup-disaster-recovery' ) ),
							meit_b_card( 'cpu', 'Virtualisierung', array( 'Server und Desktops als virtuelle Maschinen: weniger Hardware, schnellere Bereitstellung, höhere Ausfallsicherheit.' ), 'Virtualisierung', meit_c_url( 'virtualisierung' ) ),
							meit_b_card( 'message', 'KI im Betrieb', array( 'Microsoft 365 Copilot oder ChatGPT einführen: Zugriffsrechte aufräumen, Regeln fürs Team festlegen, einrichten und einschulen.' ), 'KI im Betrieb', meit_c_url( 'ki-im-betrieb' ) ),
							meit_b_card( 'phone', 'Telefonie & Video', array( 'VoIP-Telefonanlagen, Softphones und Videokonferenzen. So sind Sie im Büro, im Homeoffice und unterwegs erreichbar.' ), 'VoIP & Video', meit_c_url( 'voip-video-kommunikation' ) ),
							meit_b_card( 'users', 'Schulung & Weiterbildung', array( 'Einschulungen für neue Systeme und Sicherheits-Awareness, damit Phishing-Mails erkannt statt angeklickt werden.' ) ),
							meit_b_card( 'sparkles', 'IoT (Internet of Things)', array( 'Vernetzte Geräte, Sensoren und Gebäudetechnik sicher ins Netzwerk einbinden, getrennt vom Büro-Netz.' ) ),
							meit_b_card( 'printer', 'Drucker & Plotter', array( 'Beratung, Verkauf und Einrichtung von Druckern sowie Reparatur und Wartung von HP-DesignJet-Plottern.' ), 'Drucker & Plotter', meit_c_url( 'drucker-plotter-service-hallein-salzburg' ) ),
						),
						'17rem'
					),
				)
			),
			// Warum betreute IT (bis 2.26.4 auf der Startseite).
			meit_b_section(
				array(
					meit_b_head(
						'',
						'IT-Probleme kosten mehr, als man denkt',
						'Ein Server, der nicht startet. Ein Backup, das seit Wochen nicht mehr läuft. Ein Klick auf die falsche Mail. Die meisten dieser Probleme kündigen sich an. Man muss nur hinschauen.'
					),
					meit_b_stack(
						array(
							array( '01', 'Ungeplante Ausfälle', 'Jede Stunde Stillstand trifft Umsatz, Termine und Nerven. Oft hätte eine volle Festplatte oder ein überfälliges Update vorher gewarnt. Nur hätte jemand die Warnung sehen müssen.' ),
							array( '02', 'Sicherheitslücken', 'Veraltete Systeme und Passwörter ohne zweiten Faktor sind das häufigste Einfallstor für Erpressungssoftware und Datendiebstahl. Das Schließen kostet einen Bruchteil dessen, was ein Vorfall kostet.' ),
							array( '03', 'Unbemerkte Backup-Fehler', 'Eine Sicherung, die niemand kontrolliert, fällt erst auf, wenn man sie braucht. Dann ist es zu spät. Wir prüfen Backups, indem wir tatsächlich etwas zurückspielen.' ),
						)
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_columns(
						array(
							array(
								array(
									meit_b_h( 'Laufende Betreuung statt Feuerwehr-Einsätze' ),
									meit_b_p( 'Mit einem Wartungsvertrag (Managed Services) betreuen wir Ihre IT laufend und vorausschauend. Probleme werden erkannt, bevor sie Ihren Betrieb stören, und Sie wissen jeden Monat, was die IT kostet.' ),
									meit_b_p( 'Welche Systeme betreut werden, welche Leistungen enthalten sind und welche Reaktionszeiten gelten, halten wir schriftlich fest.' ),
									meit_b_image( 'monitoring', array( 'class' => 'meit-photo' ) ),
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
			meit_b_ticker( 'Beratung · Netzwerk · Microsoft 365 · IT-Security · MDR · Backup · Virtualisierung · Telefonie · Hardware', 'dark' ),
			meit_b_section(
				array(
					meit_b_head( '', 'Alle Leistungen auf einen Blick', 'Jede Zeile führt zur passenden Seite mit Ablauf, Vorteilen und häufigen Fragen.' ),
					meit_b_biglist( 'edr-mdr-soc, it-risikoanalyse-fuer-unternehmen, securepoint-firewall-it-security, cloud-backup-disaster-recovery, windows-server-office-365, ki-im-betrieb, netzwerk-wlan-loesungen, virtualisierung, voip-video-kommunikation, hardware-verkauf, drucker-plotter-service-hallein-salzburg' ),
				)
			),
			meit_b_section(
				array(
					meit_b_head( '', 'Lösungen für Ihre Situation' ),
					meit_b_grid( meit_c_service_cards( array( 'it-fuer-ordinationen', 'neugruender', 'privatkunden' ) ), '16rem' ),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( '', 'So läuft der Wechsel ohne Stillstand' ),
					meit_b_steps(
						array(
							array( 'Bestandsaufnahme', 'Wir schauen uns Geräte, Netzwerk, Sicherung und Verträge an. Unverbindlich und vor Ort.' ),
							array( 'Übernahmeplan', 'Schriftlich: was bleibt, was ersetzt wird, was es kostet und wann was passiert.' ),
							array( 'Umstellung', 'In Randzeiten, damit Ihr Betrieb am nächsten Tag normal weiterläuft.' ),
							array( 'Begleitung', 'In den ersten Wochen besonders eng dran: Nachjustieren und Einschulung.' ),
						)
					),
				)
			),
			meit_c_tools_row( 'check,cost,nis2', 'Wo steht Ihre IT? Finden Sie es selbst heraus.', 'mist' )
		),
	);

	/* ------------------------------------------------------------------ Ordinationen */

	$pages['it-fuer-ordinationen'] = array(
		'title'   => 'IT für Ordinationen & Praxen',
		'image'   => 'hero-ordination',
		'excerpt' => 'Praxissoftware, Netzwerk, Firewall und ein Backup, das nicht nur läuft, sondern geprüft wird. Betreut von einem Ansprechpartner aus Hallein, der regelmäßig in Ordinationen in Golling, Kuchl, Puch, Oberalm, Adnet und Bad Vigaun unterwegs ist.',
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
				meit_b_answer( 'ME-IT betreut die IT von Arztpraxen, Zahnarzt- und Tierarztordinationen in Salzburg und im Tennengau: Praxissoftware-Arbeitsplätze, getrennte Netze für Praxis und Patienten-WLAN, Firewall, e-card-Anbindung, Server und ein Backup, das regelmäßig zurückgespielt und geprüft wird. Wartung findet außerhalb der Ordinationszeiten statt.' )
			),
			meit_b_section(
				meit_b_columns(
					array(
						array(
							array(
								meit_b_h( 'Wenn die IT steht, steht das Wartezimmer' ),
								meit_b_p( 'Wenn in einer Ordination die IT steht, steht nicht nur ein Computer. Es steht die Anmeldung, der Kartenleser und die Karteikarte des Patienten, der gerade im Behandlungsstuhl sitzt. Ein halber Tag Ausfall ist in einer Praxis kein Ärgernis, sondern ein Terminplan, der sich über zwei Wochen weiterschiebt.' ),
								meit_b_p( 'Deshalb betreuen wir Ordinationen anders als ein Büro: Wartung passiert außerhalb der Sprechstunde. Backups werden nicht nur gemacht, sondern zurückgespielt und geprüft. Und wenn etwas steht, rufen Sie eine Nummer an und landen nicht in einer Hotline mit Warteschleife.' ),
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
					meit_b_head( '', 'Was wir übernehmen' ),
					meit_b_grid(
						array(
							meit_b_card( 'laptop', 'Praxissoftware & Arbeitsplätze', 'Wir betreuen die Systeme, auf denen Ihre Praxis- und Karteisoftware läuft: Installation, Updates, Umzüge auf neue Geräte und, wenn es klemmt, die Abstimmung mit dem Softwarehersteller.' ),
							meit_b_card( 'network', 'Netzwerk & WLAN', 'Anmeldung, Behandlungsräume, Röntgen und Geräte hängen an einem Netz. Wir trennen, was getrennt gehört: Patienten-WLAN und Praxisnetz haben nichts miteinander zu tun.' ),
							meit_b_card( 'lock', 'Firewall & Zugriffsschutz', 'Absicherung nach außen, sichere Fernzugriffe für Sie und den Softwarehersteller sowie Zugriffsrechte pro Person statt eines Passworts für alle.' ),
							meit_b_card( 'tool', 'Hardware & Ersatz', 'Beschaffung, Einrichtung und Tausch von Hardware und Software, abgestimmt auf Ihre Praxissoftware.' ),
							meit_b_card( 'backup', 'Cloud Backup & Disaster Recovery', 'Mehrstufige Sicherung mit einer Kopie außer Haus. Entscheidend ist nicht das Backup, sondern die Rückspielung. Die testen wir regelmäßig und nicht erst im Ernstfall.' ),
							meit_b_card( 'eye', 'Virenschutz & Überwachung', 'Laufende Kontrolle von Servern, Arbeitsplätzen und Netzwerkgeräten. Wir sehen einen Plattenfehler oder einen ausgefallenen Sicherungslauf, bevor Sie ihn merken.' ),
						),
						'17rem'
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( '', 'So sieht eine betreute Praxis-IT aus', 'Getrennte Netze, ein Server, zwei Sicherungsstufen. Wenn Sie das in Ihrer Praxis nicht wiedererkennen, ist das der Punkt, an dem wir anfangen.' ),
					meit_b_image( 'ordination-schema', array( 'class' => 'meit-diagram', 'align' => 'wide', 'caption' => 'Schema einer betreuten Praxis-IT: Firewall, getrennte Netze, zentraler Server, Sicherung im Haus und außer Haus.' ) ),
					meit_b_grid(
						array(
							meit_b_card( 'network', 'Getrennte Netze', 'Praxisnetz, Medizingeräte und Patienten-WLAN in eigenen Bereichen (VLANs). Ein infiziertes Handy im Wartezimmer kommt so nicht an die Kartei.' ),
							meit_b_card( 'server', 'Ein betreuter Server', 'Praxissoftware und Daten liegen zentral statt verteilt auf einzelne PCs, überwacht und mit aktuellen Updates.' ),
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
								meit_b_h( 'Wartung dann, wenn keine Patienten da sind', 3 ),
								meit_b_p( 'Updates, Serverneustarts und Umstellungen legen wir in die Randzeiten. Während Ihrer Sprechstunde arbeiten wir nur, wenn ein Störfall es verlangt. Wann genau gewartet wird, stimmen wir vorher mit Ihnen ab. Sie erfahren es also nicht erst, wenn der Rechner neu startet.' ),
							),
						),
						array(
							array(
								meit_b_h( 'Ein Ansprechpartner für alles rundherum', 3 ),
								meit_b_p( 'Nicht die Technik kostet Ihre Ordinationsassistenz die Nerven, sondern das Telefonieren mit vier Firmen, die sich gegenseitig die Schuld geben. Wir koordinieren Softwarehersteller, Internetanbieter und Gerätelieferanten.' ),
								meit_b_note( 'Vertragspartner bleibt immer die Ordination. Wir koordinieren, unterschreiben aber nicht in Ihrem Namen.' ),
							meit_b_image( 'ordination-entlastung', array( 'class' => 'meit-diagram' ) ),
							),
						),
					),
					'',
					'wide',
					'top'
				)
			),
			meit_b_section(
				meit_b_tip( 'Lassen Sie sich vom Hersteller Ihrer Praxissoftware schriftlich geben, welche Ordner und Datenbanken gesichert werden müssen. Nicht jede Software legt alles an einem Ort ab, und genau das fehlt dann im Ernstfall.' )
			),
			meit_b_section(
				array(
					meit_b_head( '', 'Wechsel ohne Stillstand in vier Schritten', 'Der häufigste Grund, den IT-Betreuer nicht zu wechseln, ist nicht der Preis. Es ist die Sorge vor drei chaotischen Tagen.' ),
					meit_b_steps(
						array(
							array( 'Bestandsaufnahme vor Ort', 'Wir sehen uns an, was da ist: Geräte, Netzwerk, Sicherung, Verträge. Unverbindlich, ohne dass sich danach etwas ändern muss.' ),
							array( 'Übernahmeplan schriftlich', 'Was übernommen wird, was ersetzt gehört, was es kostet und wann was passiert. Bevor irgendjemand etwas angreift.' ),
							array( 'Umstellung in der Randzeit', 'Außerhalb der Ordinationszeiten. Am nächsten Ordinationstag läuft alles wie vorher, nur eben betreut.' ),
							array( 'Begleitung in den ersten Wochen', 'Kurze Wege bei Rückfragen, Nachjustieren, wo es hakt, und eine Einschulung für Ihr Team dort, wo sich etwas geändert hat.' ),
						)
					),
				),
				'mist'
			),
			meit_b_section(
				array(
					meit_b_head( '', 'Was kostet die IT einer Ordination?', 'Jede Ordination ist anders. Nach einer kurzen, unverbindlichen Bestandsaufnahme erhalten Sie ein Angebot mit klar definierten Leistungen und planbaren monatlichen Kosten.' ),
					meit_b_grid(
						array(
							meit_b_group(
								array(
									meit_b_h( 'Einzelordination', 3 ),
									meit_b_p( 'Kompakt und überschaubar', 'price-note' ),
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
									meit_b_p( 'Skalierbar und ausbaufähig', 'price-note' ),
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
									meit_b_p( 'Vernetzt und zentral betreut', 'price-note' ),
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
			meit_c_tools_row( 'check,backup,phish', 'Wie sicher ist Ihre Ordination?' ),
			meit_b_section(
				array(
					meit_b_head( '', 'Was Ordinationen wissen wollen', '', 'center' ),
					meit_b_faq(
						array(
							array( 'Was passiert mit den Patientendaten?', 'Die Daten bleiben in Ihrer Praxis bzw. in der vereinbarten Sicherung. Wir greifen nur so weit zu, wie die Betreuung es erfordert. Das wird auch protokolliert.' ),
							array( 'Wo liegen unsere Backups?', 'Mehrstufig: eine Sicherung im Haus, eine verschlüsselte Kopie außer Haus. Wo die Kopie liegt, legen wir gemeinsam fest. Bei Gesundheitsdaten gehört das schriftlich vereinbart.' ),
							array( 'Übernehmen Sie eine bestehende Praxis-IT?', 'Ja, das ist der Normalfall. Wir nehmen auf, was da ist, und sagen ehrlich, was bleiben kann und was ersetzt gehört, statt pauschal alles neu zu machen.' ),
							array( 'Wann führen Sie Wartungsarbeiten durch?', 'Außerhalb Ihrer Ordinationszeiten, nach vorheriger Abstimmung. Ein Serverneustart mitten in der Sprechstunde ist keine Wartung, sondern ein Ausfall.' ),
							array( 'Müssen wir unsere Praxissoftware wechseln?', 'Nein. Wir betreuen die Technik darunter: Server, Arbeitsplätze, Netzwerk, Backup. Ihre gewohnte Software bleibt, und wir sorgen dafür, dass sie zuverlässig läuft.' ),
							array( 'Betreuen Sie auch Tierarztpraxen?', 'Ja. Neben Allgemeinmedizin, Fachärzten und Zahnärzten betreuen wir auch Tierärzte. Die Grundprobleme sind dieselben: Praxissoftware, Röntgen, Labor, Terminplan.' ),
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
		'excerpt' => 'Von der ersten E-Mail-Adresse bis zum fertigen Arbeitsplatz: ME-IT begleitet Neugründer in Salzburg bei Auswahl, Einrichtung und Betrieb der IT. Praktisch, bezahlbar und wachstumsfähig.',
		'meta'    => array(
			'_meit_kicker'       => 'Gründen in Salzburg',
			'_meit_hero_title'   => 'Professionelle IT für Start-ups und Gründer vom ersten Tag an',
			'_meit_cta1_text'    => 'Startpaket besprechen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'IT für Neugründer und Start-ups in Salzburg | ME-IT',
			'_meit_meta_desc'    => 'Von der ersten E-Mail-Adresse bis zum fertigen Arbeitsplatz: ME-IT begleitet Neugründer in Salzburg bei Auswahl, Einrichtung und Betrieb der IT.',
			'_meit_service_name' => 'IT-Startpaket für Neugründer',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'neugruender',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Die IT muss vom ersten Tag an funktionieren',
				'intro'          => array(
					'Ob Sie gerade Ihr Unternehmen gründen oder als Start-up schon die ersten Schritte gemacht haben: Die IT muss laufen. Ohne unnötigen Ballast, aber mit Blick in die Zukunft.',
					'Als jemand, der selbst gegründet hat, weiß Michael Esterbauer, was in dieser Phase wirklich gebraucht wird: eine klare Struktur, funktionierende Technik und jemand, der mitdenkt. Deshalb gibt es IT-Lösungen speziell für Neugründerinnen und Neugründer: praktisch, bezahlbar und wachstumsfähig.',
				),
				'list_title'     => 'IT-Startpaket, individuell abgestimmt',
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
					array( 'users', 'Verständliche Beratung', 'Ehrlich, verständlich und mit Rücksicht auf Ihr Budget. Klare Entscheidungen statt Fachchinesisch.' ),
					array( 'rocket', 'Technik, die mitwächst', 'Vom Einzelunternehmen bis zum Team: Lösungen, die sich erweitern lassen, ohne alles neu zu bauen.' ),
					array( 'map-pin', 'Regional erreichbar', 'Betreuung in Hallein und Umgebung, rasche Erreichbarkeit und verlässlicher Support.' ),
				),
				'faq'            => array(
					array( 'Brauche ich als Einzelunternehmen überhaupt einen IT-Betreuer?', 'Nicht dauerhaft, aber beim Start lohnt es sich. Eine saubere Einrichtung von Domain, E-Mail, Backup und Geräten erspart später viel Ärger. Danach entscheiden Sie, ob Sie laufende Betreuung brauchen.' ),
					array( 'Microsoft 365 oder Google Workspace?', 'Beides kann passen. Wir schauen, mit wem Sie zusammenarbeiten, welche Software Ihre Branche nutzt und was Sie schon kennen. Dann empfehlen wir, was wirklich passt.' ),
					array( 'Was kostet das Startpaket?', 'Das hängt davon ab, was Sie brauchen. Nach einem kurzen Gespräch bekommen Sie ein Angebot mit fixen Positionen und ohne versteckte Kosten.' ),
				),
				'related'        => array( 'windows-server-office-365', 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Windows Server & Microsoft 365 */

	$pages['windows-server-office-365'] = array(
		'title'   => 'Windows Server & Microsoft 365',
		'excerpt' => 'Einrichtung, Migration und Betreuung von Windows Server und Microsoft 365, inklusive Datensicherung, Absicherung und Support durch ME-IT in Hallein.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Windows Server & Microsoft 365: betreut, migriert, abgesichert',
			'_meit_seo_title'    => 'Windows Server und Microsoft 365 Betreuung | ME-IT',
			'_meit_meta_desc'    => 'Einrichtung, Migration und Betreuung von Windows Server und Microsoft 365, inklusive Datensicherung und Support durch ME-IT in Hallein.',
			'_meit_service_name' => 'Windows Server und Microsoft 365 Betreuung',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'windows-server-office-365',
				'geraet'         => 'server',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Zuverlässig und passend für Ihr Unternehmen',
				'intro'          => array(
					'Ob klassischer Server im Haus, Microsoft 365 in der Cloud oder eine Kombination aus beidem: Wir richten Ihre Umgebung so ein, dass sie sicher läuft, gut zu verwalten ist und mit Ihrem Unternehmen mitwächst.',
					'Bestehende Systeme übernehmen wir, migrieren E-Mail und Dateien ohne Datenverlust und betreuen den laufenden Betrieb mit Updates, Überwachung und Sicherung.',
				),
				'list_title'     => 'Unsere Leistungen',
				'list'           => array(
					'Installation und Konfiguration von Windows Server (vor Ort und hybrid)',
					'Verwaltung und Monitoring Ihrer Serverumgebung',
					'Microsoft 365: Einrichtung, Lizenzmanagement und Support',
					'Migration von E-Mail und Dateien zu Microsoft 365',
					'Verwaltung von Microsoft-Tenant und Entra ID (ehem. Azure AD)',
					'Sicherheitsoptimierung, Mehr-Faktor-Anmeldung und Backup',
					'Wartungsverträge für den laufenden Betrieb',
				),
				'benefits_title' => 'Was Sie davon haben',
				'benefits'       => array(
					array( 'cloud', 'Arbeiten von überall', 'E-Mail, Kalender, Teams und Dateien sicher im Büro, im Homeoffice und unterwegs.' ),
					array( 'lock', 'Abgesichert', 'Mehr-Faktor-Anmeldung, sinnvolle Berechtigungen und Schutz vor Phishing statt Standard-Einstellungen.' ),
					array( 'backup', 'Gesichert', 'Microsoft sichert Ihre Daten nicht wie ein Backup. Wir schon: Postfächer, OneDrive und SharePoint inklusive.' ),
					array( 'file-check', 'Lizenzen im Griff', 'Passende Lizenzen statt Überbezahlung, dazu ein Überblick, wer was nutzt.' ),
				),
				'faq'            => array(
					array( 'Brauchen wir noch einen eigenen Server?', 'Nicht immer. Viele kleine Betriebe kommen mit Microsoft 365 aus. Branchensoftware, große Datenmengen oder Geräte im Netzwerk sprechen manchmal für einen Server vor Ort. Wir beraten ehrlich, was in Ihrem Fall sinnvoll ist.' ),
					array( 'Ist Microsoft 365 automatisch gesichert?', 'Microsoft sorgt für Verfügbarkeit, aber nicht für ein klassisches Backup gegen Löschen, Ransomware oder Fehlbedienung. Ein separates Microsoft-365-Backup ist deshalb empfehlenswert.' ),
					array( 'Wie läuft eine E-Mail-Migration ab?', 'Wir planen die Umstellung, übertragen Postfächer, Kalender und Kontakte und stellen die Domain in einer Randzeit um. Ihr Team arbeitet am nächsten Tag im neuen System weiter.' ),
					array( 'Wie lange bekommt unser Server noch Updates?', 'Das hängt von der Version ab: ' . meit_b_wechsel( '2027-01-12', 'Windows Server 2016 bekommt Sicherheitsupdates bis 12. Jänner 2027, Server 2019 bis 9. Jänner 2029', 'Für Windows Server 2016 ist der Support am 12. Jänner 2027 ausgelaufen, Server 2019 bekommt Sicherheitsupdates bis 9. Jänner 2029' ) . ' und Server 2022 bis 14. Oktober 2031. Alle Termine, auch für Windows, Office, Exchange und SQL Server, zeigt unser kostenloser <a href="' . meit_c_url( 'support-ende-check' ) . '">Support-Ende-Check</a>.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'virtualisierung' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Netzwerk & WLAN */

	$pages['netzwerk-wlan-loesungen'] = array(
		'title'   => 'Netzwerk- & WLAN-Lösungen',
		'excerpt' => 'Strukturierte Verkabelung, Switches und WLAN für Betriebe: ME-IT plant in Salzburg und Umgebung Netzwerke, die auch unter Last stabil bleiben.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Netzwerk- & WLAN-Lösungen für Unternehmen',
			'_meit_seo_title'    => 'Netzwerk- und WLAN-Lösungen für Firmen | ME-IT',
			'_meit_meta_desc'    => 'Strukturierte Verkabelung, Switches und WLAN für Betriebe: ME-IT plant in Salzburg und Umgebung Netzwerke, die auch unter Last stabil bleiben.',
			'_meit_service_name' => 'Netzwerk- und WLAN-Lösungen',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'netzwerk-wlan-loesungen',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Das Netzwerk ist die Grundlage für alles andere',
				'intro'          => array(
					'Ob Büro, Praxis oder Gewerbe: Zuverlässige Konnektivität ist die Grundlage für produktives und störungsfreies Arbeiten. Telefonie, Cloud, Drucker und Kassensystem hängen am selben Netz.',
					'Wir planen, installieren und betreuen Ihr Netzwerk passend für Ihre Anforderungen und mit hohem Sicherheitsniveau.',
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
					array( 'network', 'Passend geplant', 'Lösungen passend zu Ihren Anforderungen und Standorten statt von der Stange.' ),
					array( 'lock', 'Segmentiert', 'Gäste, Geräte und Büro in getrennten Netzen: Ein Problem bleibt dort, wo es entsteht.' ),
					array( 'pulse', 'Proaktiv überwacht', 'Wir sehen Ausfälle und Engpässe, bevor sie Ihren Betrieb stören.' ),
					array( 'map-pin', 'Vor Ort', 'Service in Hallein und Umgebung, mit langjähriger Erfahrung bei KMU.' ),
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
		'excerpt' => 'Mehrere Server auf einer Maschine: ME-IT plant und betreibt Virtualisierung mit Hyper-V für weniger Hardware, weniger Ausfall und klare Kosten.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Infrastruktur',
			'_meit_hero_title'   => 'Servervirtualisierung mit Hyper-V',
			'_meit_seo_title'    => 'Servervirtualisierung mit Hyper-V | ME-IT',
			'_meit_meta_desc'    => 'Mehrere Server auf einer Maschine: ME-IT plant und betreibt Virtualisierung mit Hyper-V für weniger Hardware, weniger Ausfall und klare Kosten.',
			'_meit_service_name' => 'Servervirtualisierung',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'virtualisierung',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Mehr Leistung aus weniger Hardware',
				'intro'          => array(
					'Mit Virtualisierung laufen Server, Speicher, Netzwerke und Desktops als virtuelle Ressourcen. Das sorgt für eine gute Auslastung der Hardware, schnellere Bereitstellung und eine deutlich höhere Ausfallsicherheit.',
					'Ein virtueller Server lässt sich in Minuten sichern, verschieben oder wiederherstellen. Das ist ein großer Vorteil, wenn es einmal darauf ankommt.',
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
		'excerpt' => 'Einrichtung, Wartung und Reparatur von Druckern und Plottern im Büro: ME-IT sorgt dafür, dass gedruckt wird, wenn es gebraucht wird. Spezialisiert sind wir auf HP-DesignJet-Plotter.',
		'meta'    => array(
			'_meit_kicker'       => 'Reparatur · Wartung · Verkauf',
			'_meit_hero_title'   => 'Drucker- und Plotter-Service in Hallein & Salzburg',
			'_meit_seo_title'    => 'Drucker- und Plotter-Service Hallein | ME-IT',
			'_meit_meta_desc'    => 'Einrichtung, Wartung und Reparatur von Druckern und Plottern im Büro: ME-IT sorgt dafür, dass gedruckt wird, wenn es gebraucht wird. HP-DesignJet-Spezialist.',
			'_meit_service_name' => 'Drucker- und Plotter-Service',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'drucker-plotter-service-hallein-salzburg',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Das passende Gerät und Service, wenn es streikt',
				'intro'          => array(
					'Sie suchen einen neuen Drucker oder Plotter für Büro, Architekturbüro oder Praxis? Wir finden passende Geräte, abgestimmt auf Ihre Anforderungen und unabhängig von Hersteller oder Marke.',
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
					array( 'layers', 'Ein Ansprechpartner', 'Für Beratung, Verkauf, Installation und Support.' ),
				),
				'related'        => array( 'netzwerk-wlan-loesungen', 'services', 'it-fuer-ordinationen' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Firewall & IT-Security */

	$pages['securepoint-firewall-it-security'] = array(
		'title'   => 'Firewall & IT-Security',
		'excerpt' => 'Firewall, Endpoint-Schutz und E-Mail-Sicherheit für Unternehmen: ME-IT schützt Ihre IT in mehreren Schichten. Ihr Team lernt bei uns, Phishing zu erkennen.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Sicherheit',
			'_meit_hero_title'   => 'Firewall & Unternehmenssicherheit',
			'_meit_seo_title'    => 'Firewall und IT-Sicherheit in Salzburg | ME-IT',
			'_meit_meta_desc'    => 'Firewall, Endpoint-Schutz und E-Mail-Sicherheit für Unternehmen: ME-IT schützt Ihre IT in mehreren Schichten.',
			'_meit_service_name' => 'Firewall und IT-Sicherheit',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'securepoint-firewall-it-security',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Sicherheit beginnt an der Grenze Ihres Netzwerks',
				'intro'          => array(
					'Eine professionelle Firewall ist das Fundament: Sie kontrolliert, was in Ihr Netzwerk hinein und hinaus darf, ermöglicht sichere Fernzugriffe und filtert Schadsoftware und Spam.',
					'Dazu kommen Virenschutz auf jedem Gerät, abgesicherte E-Mails und Mitarbeitende, die Phishing erkennen. Erst zusammen ergibt das wirksamen Schutz.',
				),
				'list_title'     => 'Unsere IT-Security-Services',
				'list'           => array(
					'Installation und Einrichtung von Firewalls',
					'Netzwerkschutz vor Viren, Malware und Spam',
					'VPN-Lösungen für sichere Fernzugriffe',
					'Regelmäßige Updates und Sicherheitschecks',
					'Überwachung und Protokollierung des Netzwerkverkehrs',
					'Beratung zu Datenschutzrichtlinien (DSGVO) und deren Umsetzung',
					'Awareness-Schulungen gegen Phishing',
				),
				'benefits_title' => 'Virenschutz, zentral überwacht',
				'benefits_lead'  => 'Wir setzen auf moderne Virenschutz-Lösungen, die sich direkt in unsere Fernwartungs- und Monitoring-Plattform (RMM) integrieren.',
				'benefits_dark'  => true,
				'benefits'       => array(
					array( 'eye', 'Zentraler Überblick', 'Den Schutzstatus aller Endgeräte zentral überwachen und verwalten.' ),
					array( 'refresh', 'Automatische Updates', 'Updates und Scans per Fernzugriff steuern und kontrollieren.' ),
					array( 'alert', 'Sofortige Alarmierung', 'Bei Sicherheitsvorfällen werden wir sofort benachrichtigt.' ),
					array( 'tool', 'Patchmanagement', 'Sicherheitsupdates für Windows und Programme automatisiert.' ),
				),
				'extra'          => meit_b_section(
					meit_b_columns(
						array(
							array(
								array(
									meit_b_h( 'Virenschutz erkennt Bekanntes. EDR erkennt Verhalten.' ),
									meit_b_p( 'Viele Angriffe kommen heute ohne klassische Schadsoftware aus: gestohlene Passwörter, Fernwartungs-Tools, PowerShell. Endpoint Detection &amp; Response (EDR) erkennt solche Muster. Mit Managed Detection &amp; Response (MDR) reagiert außerdem rund um die Uhr ein Security-Team.' ),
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
					array( 'Was bringt eine Awareness-Schulung?', 'Viele erfolgreiche Angriffe beginnen mit einer E-Mail. Wer Phishing erkennt, klickt nicht. Das ist oft der günstigste Schutz überhaupt.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'netzwerk-wlan-loesungen' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Cloud Backup & Disaster Recovery */

	$pages['cloud-backup-disaster-recovery'] = array(
		'title'   => 'Cloud Backup & Disaster Recovery',
		'excerpt' => 'Was passiert, wenn morgen alles weg ist? ME-IT richtet Backups und Wiederanlaufpläne ein, mit denen Ihr Betrieb in Stunden wieder läuft, und testet sie regelmäßig.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Sicherheit · B2B',
			'_meit_hero_title'   => 'Cloud Backup & Disaster Recovery für Unternehmen',
			'_meit_seo_title'    => 'Cloud Backup und Disaster Recovery | ME-IT',
			'_meit_meta_desc'    => 'Was passiert, wenn morgen alles weg ist? ME-IT richtet Backups und Wiederanlaufpläne ein, mit denen Ihr Betrieb in Stunden wieder läuft.',
			'_meit_service_name' => 'Cloud Backup und Disaster Recovery',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'cloud-backup-disaster-recovery',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Ein Backup ist nur so gut wie seine Wiederherstellung',
				'intro'          => array(
					'Wir sorgen dafür, dass Ihre Geschäftsdaten regelmäßig, automatisch und verschlüsselt gesichert werden: vor Ort für die schnelle Rückspielung und in zertifizierten Rechenzentren außer Haus für den Ernstfall.',
					'Und weil eine Sicherung erst im Notfall zeigt, was sie taugt, testen wir die Wiederherstellung regelmäßig und nicht erst dann, wenn es darauf ankommt.',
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
					array( 'refresh', 'Automatisiert', 'Minimaler Aufwand für Sie, denn Überwachung und Kontrolle übernehmen wir.' ),
				),
				'extra'          => meit_b_section(
					array(
						meit_b_head( '', 'Die 3-2-1-Regel: drei Kopien, zwei Medien, eine außer Haus', '', 'center' ),
						meit_b_stats(
							array(
								array( '3', 'Kopien Ihrer Daten: das Original und zwei Sicherungen', true ),
								array( '2', 'unterschiedliche Speichermedien, z. B. NAS und Cloud', true ),
								array( '1', 'Kopie außer Haus, geschützt vor Brand, Diebstahl und Ransomware', true ),
							),
							'14rem'
						),
					),
					'dark'
				),
				'faq'            => array(
					array( 'Wie oft wird gesichert?', 'Das richtet sich danach, wie viel Arbeit Sie im Ernstfall maximal verlieren dürfen. Für die meisten Betriebe sichern wir mindestens täglich, wichtige Systeme auch mehrmals am Tag.' ),
					array( 'Wie lange dauert eine Wiederherstellung?', 'Einzelne Dateien sind in Minuten zurück. Für komplette Server legen wir im Wiederanlaufplan fest, welche Systeme zuerst laufen müssen. Ob die Zeiten realistisch sind, testen wir.' ),
					array( 'Ersetzt ein Backup den Virenschutz?', 'Nein. Backup sorgt dafür, dass Sie nach einem Vorfall wieder arbeiten können. Virenschutz, EDR und Firewall sollen verhindern, dass es überhaupt so weit kommt. Beides gehört zusammen.' ),
					array( 'Wie gut ist unsere jetzige Sicherung?', 'Das zeigt unser kostenloser <a href="' . meit_c_url( 'backup-check' ) . '">Backup-Check</a> in zwei Minuten: Er prüft Ihre Sicherung nach der 3-2-1-1-0-Regel, spielt Defekt, Verschlüsselungstrojaner, Brand und einen spät bemerkten Fehler durch und rechnet aus, wie lange das Zurückholen dauert.' ),
				),
				'related'        => array( 'edr-mdr-soc', 'virtualisierung', 'windows-server-office-365' ),
			)
		),
	);

	/* ------------------------------------------------------------------ VoIP */

	$pages['voip-video-kommunikation'] = array(
		'title'   => 'VoIP & Video-Kommunikation',
		'excerpt' => 'Moderne Telefonanlage ohne eigene Hardware: ME-IT richtet VoIP und Videokonferenzen ein. Erreichbar sind Sie im Büro, zuhause und unterwegs.',
		'meta'    => array(
			'_meit_kicker'       => 'Kommunikation',
			'_meit_hero_title'   => 'VoIP-Telefonie & Video-Kommunikation für Ihr Unternehmen',
			'_meit_seo_title'    => 'VoIP-Telefonie und Videokommunikation | ME-IT',
			'_meit_meta_desc'    => 'Moderne Telefonanlage ohne eigene Hardware: ME-IT richtet VoIP und Videokonferenzen ein. Erreichbar sind Sie im Büro, zuhause und unterwegs.',
			'_meit_service_name' => 'VoIP-Telefonie und Videokommunikation',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'voip-video-kommunikation',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Erreichbar, egal wo Sie gerade arbeiten',
				'intro'          => array(
					'Wir richten VoIP-Telefonanlagen und Video-Kommunikation ein, die zu Ihrem Unternehmen passen. Ob im Büro, im Homeoffice oder unterwegs: Ihre Nummer klingelt dort, wo Sie sind.',
					'Tischtelefone, Softphones am PC und Apps am Handy arbeiten zusammen, auf Wunsch auch mit Microsoft Teams.',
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

	/* ------------------------------------------------------------------ Hardware-Verkauf */

	$pages['hardware-verkauf'] = array(
		'title'   => 'Hardware-Verkauf',
		'excerpt' => 'PCs, Laptops, Monitore, Server, NAS und Netzwerktechnik, von ME-IT passend ausgewählt, geliefert, eingerichtet und betreut. Für Betriebe und Privatkunden in Hallein, Salzburg und im Tennengau.',
		'meta'    => array(
			'_meit_kicker'       => 'Beratung · Beschaffung · Einrichtung',
			'_meit_hero_title'   => 'Hardware-Verkauf: Geräte, die <em>vom ersten Tag an laufen</em>',
			'_meit_seo_title'    => 'Hardware-Verkauf: PCs, Laptops, Server | ME-IT Hallein',
			'_meit_meta_desc'    => 'PCs, Laptops, Monitore, NAS und Netzwerktechnik, passend ausgewählt, eingerichtet und betreut. Hardware-Verkauf von ME-IT in Hallein und Salzburg.',
			'_meit_service_name' => 'Hardware-Verkauf und Einrichtung',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'hardware-verkauf',
				'geraet'         => 'notebook',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Kaufen, einrichten, betreuen: ohne Umweg über den Elektronikmarkt',
				'intro'          => array(
					'PCs, Laptops, Server und Netzwerktechnik: Vieles haben wir lagernd, alles andere besorgen wir auf Bestellung. Vorher klären wir gemeinsam, welche Hardware zu Ihrem Einsatz passt, im Betrieb genauso wie im Homeoffice.',
					'Geliefert wird nicht im Karton, sondern betriebsbereit: mit aktuellen Updates, Ihren Programmen, eingebunden ins Netzwerk und in die Datensicherung. Sie schalten ein und arbeiten.',
				),
				'list_title'     => 'Was wir liefern und einrichten',
				'list'           => array(
					'Arbeitsplatz-PCs und Laptops für Büro und Homeoffice',
					'Monitore, Dockingstations und Zubehör',
					'Server und NAS-Speicher',
					'Switches, Firewalls und WLAN-Access-Points',
					'Drucker und Multifunktionsgeräte',
					'Lieferung, Installation und Inbetriebnahme vor Ort',
				),
				'benefits_title' => 'Warum Hardware von ME-IT',
				'benefits'       => array(
					array( 'layers', 'Ein einheitliches Setup', 'Geräte, die zusammenpassen, bedeuten weniger Schnittstellen und weniger Fehlerquellen im Alltag.' ),
					array( 'chart', 'Planbar und skalierbar', 'Vom einzelnen Arbeitsplatz bis zum Server, mit klaren Kosten und einer Planung, die mitwächst.' ),
					array( 'check-circle', 'Sofort einsatzbereit', 'Fertig eingerichtet statt Eigenrecherche: auspacken, einschalten, loslegen.' ),
					array( 'user', 'Service statt Kauf im Dunkeln', 'Sie wissen, wer das Gerät eingerichtet hat und wen Sie anrufen, wenn etwas ist.' ),
				),
				'faq'            => array(
					array( 'Kann ich nur Hardware kaufen, ohne Betreuungsvertrag?', 'Ja. Sie können Geräte einzeln kaufen und bei Bedarf einrichten lassen. Wer bereits von uns betreut wird, bekommt neue Geräte gleich in Überwachung, Datensicherung und Dokumentation eingebunden.' ),
					array( 'Welche Geräte empfehlen Sie für Betriebe?', 'Wir sind an keinen Hersteller gebunden und wählen nach Einsatzzweck, Qualität und Ersatzteilversorgung aus. Für Firmen empfehlen wir meist Business-Modelle statt Angeboten aus dem Prospekt, denn sie lassen sich zentral verwalten und halten länger durch.' ),
					array( 'Übertragen Sie meine Daten vom alten Gerät?', 'Ja. Auf Wunsch übertragen wir Daten und Einstellungen vom alten Gerät und richten Ihre gewohnten Programme ein, damit Sie ohne Unterbrechung weiterarbeiten.' ),
					array( 'Gilt das Angebot auch für Privatkunden?', 'Ja. Auch für zuhause beraten wir Sie, besorgen Laptops, PCs, WLAN und Speicher und richten alles ein, fertig konfiguriert und auf Wunsch mit Backup.' ),
				),
				'related'        => array( 'pc-laptop-service', 'netzwerk-wlan-loesungen', 'drucker-plotter-service-hallein-salzburg' ),
			)
		),
	);

	/* ------------------------------------------------------------------ IT-Risikoanalyse */

	$pages['it-risikoanalyse-fuer-unternehmen'] = array(
		'title'   => 'IT-Risikoanalyse für Unternehmen',
		'excerpt' => 'Wo steht Ihre IT wirklich? Die IT-Risikoanalyse von ME-IT zeigt Schwachstellen bei Microsoft 365, Firewall, Backup und E-Mail. Verständlich erklärt und mit klaren Prioritäten.',
		'meta'    => array(
			'_meit_kicker'       => 'IT-Sicherheit · Persönlich',
			'_meit_hero_title'   => 'IT-Risikoanalyse: Schwachstellen finden, <em>bevor sie teuer werden</em>',
			'_meit_seo_title'    => 'IT-Risikoanalyse für Unternehmen | ME-IT Hallein, Salzburg',
			'_meit_meta_desc'    => 'Wo steht Ihre IT wirklich? Die IT-Risikoanalyse von ME-IT zeigt Schwachstellen bei Sicherheit, Backup und Ausfallsicherheit und erklärt sie verständlich.',
			'_meit_service_name' => 'IT-Risikoanalyse',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'it-risikoanalyse-fuer-unternehmen',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Wer hinschaut, sieht Probleme kommen',
				'intro'          => array(
					'Viele IT-Probleme entstehen nicht plötzlich. Sie kündigen sich an: unsichere Microsoft-365-Konten, fehlende Backups, veraltete Server, schwache Firewall-Regeln oder unklare Zugriffe.',
					'ME-IT macht diese Risiken sichtbar und setzt klare Prioritäten für mehr IT-Sicherheit und Stabilität. Sie bekommen keine automatisch erzeugte Liste mit hundert Punkten, sondern ein persönliches Gespräch und eine Einschätzung, was zuerst wichtig ist.',
				),
				'list_title'     => 'Was wir uns ansehen',
				'list'           => array(
					'<strong>Microsoft 365:</strong> Konten, Zugriffe, Zwei-Faktor-Anmeldung und grundlegende Sicherheitseinstellungen',
					'<strong>Firewall &amp; Netzwerk:</strong> Schutz, Verbindungen, WLAN und Netzwerkstruktur',
					'<strong>Backup &amp; Server:</strong> Datensicherung, Wiederherstellung, Serverzustand und Ausfallsicherheit',
					'<strong>E-Mail-Schutz:</strong> Phishing, Spam, Betrugsmails und unsichere Einstellungen',
				),
				'benefits_title' => 'Was Sie erhalten',
				'benefits'       => array(
					array( 'eye', 'Verständlicher Überblick', 'Die möglichen IT-Risiken in Ihrem Betrieb, erklärt ohne Fachchinesisch.' ),
					array( 'target', 'Klare Prioritäten', 'Konkrete Empfehlungen, welche Punkte zuerst wichtig sind und welche warten können.' ),
					array( 'shield', 'Ehrliche Einschätzung', 'Wie es um Sicherheit, Backup und Stabilität Ihrer IT tatsächlich steht.' ),
					array( 'user', 'Persönliches Gespräch', 'Eine Besprechung mit Ihnen statt einer automatisierten Standardauswertung.' ),
				),
				'extra'          => meit_b_section(
					meit_b_dynamic(
						'meit/ausfallrechner',
						array(
							'align' => 'wide',
							'title' => 'Was würde ein Ausfall Ihren Betrieb kosten?',
							'intro' => 'Bevor wir über Risiken sprechen, lohnt ein Blick auf die Größenordnung. Schieben Sie die Regler auf Ihre Werte. Die Rechnung bleibt in Ihrem Browser.',
						)
					),
					'mist'
				) . "\n\n" . meit_b_section(
					array(
						meit_b_head( '', 'In vier Schritten zur klaren Empfehlung' ),
						meit_b_steps(
							array(
								array( 'Anfrage senden', 'Telefonisch, per E-Mail oder über das Formular. Ein paar Sätze zu Ihrem Betrieb genügen.' ),
								array( 'Kurzes Erstgespräch', 'Wir klären, wie Ihre IT aufgebaut ist und wo der Schuh drückt.' ),
								array( 'Gemeinsame Sichtung', 'Wir sehen uns die wichtigsten IT-Bereiche gemeinsam mit Ihnen an, entweder vor Ort oder per Fernwartung, die Sie selbst freigeben.' ),
								array( 'Klare Empfehlung', 'Sie erhalten eine Einschätzung mit Prioritäten und den nächsten sinnvollen Schritten.' ),
							)
						),
						meit_b_buttons(
							array(
								array( 'Risikoanalyse anfragen', meit_c_url( 'contact' ) ),
								array( 'Vorab: Online-Check in 2 Minuten', meit_c_url( 'it-sicherheitscheck' ), true ),
							)
						),
					)
				),
				'faq'            => array(
					array( 'Was ist der Unterschied zum Online-Sicherheits-Check?', 'Der Online-Check stellt zehn allgemeine Fragen und gibt eine erste Einschätzung, ohne dass jemand Ihre Systeme sieht. Bei der IT-Risikoanalyse schauen wir uns Ihre tatsächlichen Konten, Geräte, Sicherungen und Einstellungen gemeinsam an.' ),
					array( 'Muss ich dafür Passwörter herausgeben?', 'Nein. Wir sehen uns die Systeme gemeinsam mit Ihnen an. Das geht vor Ort oder per Fernwartung, die Sie selbst freigeben. Passwörter schicken Sie uns dafür nicht per E-Mail.' ),
					array( 'Was kostet die IT-Risikoanalyse?', 'Das hängt von der Größe Ihrer IT ab. Nach dem kurzen Erstgespräch nennen wir Ihnen den Aufwand vorab, damit Sie wissen, woran Sie sind.' ),
					array( 'Für wen ist die Analyse sinnvoll?', 'Für kleine und mittlere Unternehmen, Ordinationen und Kanzleien, die wissen wollen, wo sie stehen, etwa vor einer <a href="' . esc_attr( meit_c_url( 'cyberversicherung' ) ) . '">Cyberversicherung</a>, nach einem Personalwechsel in der IT oder wenn schon länger niemand genau hingesehen hat.' ),
				),
				'related'        => array( 'it-sicherheitscheck', 'edr-mdr-soc', 'cloud-backup-disaster-recovery' ),
			)
		),
	);

	/* ------------------------------------------------------------------ EDR / MDR / SOC (neu) */

	$pages['edr-mdr-soc'] = require __DIR__ . '/page-edr-mdr-soc.php';

	/* ------------------------------------------------------------------ IT-Notfall (neu) */

	$pages['it-notfall'] = require __DIR__ . '/page-notfall.php';

	/* ------------------------------------------------------------------ IT-Sicherheits-Check (neu) */

	$pages['it-sicherheitscheck'] = require __DIR__ . '/page-sicherheitscheck.php';

	/* ------------------------------------------------------------------ Privatkunden */

	$pages['privatkunden'] = array(
		'title'   => 'Privatkunden',
		'image'   => 'hero-privat',
		'excerpt' => 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause: ME-IT unterstützt Privatkunden in Hallein und Umgebung. Verständlich, vor Ort und zu fairen Preisen.',
		'meta'    => array(
			'_meit_kicker'     => 'Für Privatkunden',
			'_meit_hero_title' => 'Schnelle und zuverlässige IT-Hilfe für zuhause in Hallein & Salzburg',
			'_meit_cta1_text'  => 'Termin vereinbaren',
			'_meit_cta1_url'   => meit_c_url( 'contact' ),
			'_meit_seo_title'  => 'IT-Service für Privatkunden | ME-IT Hallein',
			'_meit_meta_desc'  => 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause. ME-IT unterstützt Privatkunden in Hallein und Umgebung, verständlich und vor Ort.',
		),
		'content' => meit_b_join(
			meit_b_section(
				array(
					meit_b_answer( 'ME-IT hilft Privatkunden in Hallein, Salzburg und im Tennengau bei PC- und Laptop-Problemen, WLAN und Heimnetzwerk, Datensicherung und Videoüberwachung. Das geht bei Ihnen zuhause, in unserer Werkstatt oder per Fernwartung, verständlich erklärt und zu fairen Preisen.' ),
					meit_b_head( '', 'Technik, die einfach läuft', 'Der PC ist langsam, der Drucker will nicht oder das WLAN bricht ständig ab? Wir finden die Ursache und lösen das Problem: unkompliziert, verständlich und zu fairen Preisen. Vor Ort, in unserer Werkstatt oder per Fernwartung.' ),
					meit_b_biglist( 'pc-laptop-service, wlan-heimnetzwerke, backup-datensicherheit, videoueberwachung-zuhause, hardware-verkauf' ),
				)
			),
			meit_b_section(
				array(
					meit_b_head( '', 'Regional und persönlich statt Callcenter' ),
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
					meit_b_head( '', 'In drei Schritten zur Lösung' ),
					meit_b_steps(
						array(
							array( 'Anrufen oder schreiben', 'Erzählen Sie kurz, was nicht funktioniert. Oft können wir schon am Telefon einschätzen, was es braucht.' ),
							array( 'Termin vereinbaren', 'Bei Ihnen zuhause, in unserer Werkstatt oder per Fernwartung, ganz wie es für Sie passt.' ),
							array( 'Problem gelöst', 'Wir reparieren, richten ein und erklären, was wir gemacht haben.' ),
						),
						'15rem'
					),
				)
			),
			meit_c_tools_row( 'pass,phish,backup', 'Sicher zuhause: drei schnelle Tests', 'mist' )
		),
	);

	$pages['pc-laptop-service'] = array(
		'title'   => 'PC- & Laptop-Service',
		'excerpt' => 'Wenn der Laptop nicht mehr startet, der PC immer langsamer wird oder plötzlich Dateien fehlen, hilft ME-IT weiter: persönlich, nachvollziehbar und ohne Fachchinesisch.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'PC- und Laptop-Service in Salzburg und Hallein',
			'_meit_cta1_text'    => 'Reparatur anfragen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'PC- und Laptop-Service Hallein | ME-IT',
			'_meit_meta_desc'    => 'Langsamer PC, defekter Laptop, Datenverlust? ME-IT repariert, richtet ein und rettet Daten für Privatkunden in Hallein und dem Tennengau.',
			'_meit_service_name' => 'PC- und Laptop-Reparatur',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'pc-laptop-service',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Wenn der Computer genau dann streikt, wenn man ihn braucht',
				'intro'          => array(
					'Viren, ein defekter Bildschirm, langsames Arbeiten oder ein kaputtes Netzteil: Wir finden die Ursache und reparieren Ihr Gerät in unserer Werkstatt oder bei Ihnen zuhause.',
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
					array( 'user', 'Persönlicher Service', 'In Hallein und Salzburg. Sie wissen, wer an Ihrem Gerät arbeitet.' ),
					array( 'zap', 'Schnelle Hilfe', 'Vor Ort, in unserer Werkstatt oder per Fernwartung.' ),
					array( 'file-check', 'Faire Preise', 'Transparent, nachvollziehbar und vorher besprochen.' ),
					array( 'check-circle', 'Erfahrung', 'IT-Erfahrung aus vielen Jahren im Firmen- und Privatbereich.' ),
				),
				'related'        => array( 'backup-datensicherheit', 'wlan-heimnetzwerke', 'videoueberwachung-zuhause' ),
			)
		),
	);

	$pages['wlan-heimnetzwerke'] = array(
		'title'   => 'WLAN & Heimnetzwerke',
		'excerpt' => 'Kein Empfang im Obergeschoss? ME-IT plant und richtet in Hallein und Umgebung WLAN und Heimnetzwerke ein, die im ganzen Haus funktionieren.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'WLAN & Heimnetzwerk: schnell und stabil in jedem Zimmer',
			'_meit_cta1_text'    => 'WLAN-Check anfragen',
			'_meit_cta1_url'     => meit_c_url( 'contact' ),
			'_meit_seo_title'    => 'WLAN und Heimnetzwerk einrichten | ME-IT Hallein',
			'_meit_meta_desc'    => 'Kein Empfang im Obergeschoss? ME-IT plant und richtet in Hallein und Umgebung WLAN und Heimnetzwerke ein, die im ganzen Haus funktionieren.',
			'_meit_service_name' => 'WLAN- und Heimnetzwerk-Einrichtung',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'wlan-heimnetzwerke',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Im Wohnzimmer läuft Netflix, im Büro stockt die E-Mail?',
				'intro'          => array(
					'Viele Haushalte kennen das: In einem Raum läuft alles ruckelfrei, im nächsten bricht die Verbindung ab. Mit modernen WLAN-Lösungen wie Mesh-Systemen sorgen wir dafür, dass Sie in jedem Zimmer stabiles Internet haben, ob fürs Homeoffice, Streaming oder Gaming.',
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
					array( 'user', 'Ein Ansprechpartner', 'Für Technik und Service, auch später noch.' ),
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
			'_meit_hero_title'   => 'Backup & Datensicherheit für zuhause',
			'_meit_seo_title'    => 'Backup und Datensicherheit für zuhause | ME-IT',
			'_meit_meta_desc'    => 'Fotos, Dokumente, Erinnerungen: ME-IT richtet automatische Backups ein, damit Ihre Daten einen Gerätedefekt oder Diebstahl überstehen.',
			'_meit_service_name' => 'Datensicherung für Privatkunden',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'backup-datensicherheit',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Ein Festplatten-Crash und die Urlaubsfotos sind weg?',
				'intro'          => array(
					'Es reicht ein Festplattendefekt, ein Virenbefall oder ein versehentlich gelöschter Ordner, und schon sind wertvolle Erinnerungen oder wichtige Unterlagen verloren.',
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
		'excerpt' => 'Kameras, die wirklich etwas zeigen: Planung, Montage und Einrichtung von Videoüberwachung für Ihr Zuhause, datenschutzkonform und mit Live-Bild am Handy.',
		'meta'    => array(
			'_meit_kicker'       => 'Privatkunden',
			'_meit_hero_title'   => 'Videoüberwachung für zuhause in Hallein & Salzburg',
			'_meit_seo_title'    => 'Videoüberwachung für zuhause | ME-IT Hallein',
			'_meit_meta_desc'    => 'Kameras, die wirklich etwas zeigen: Planung, Montage und Einrichtung von Videoüberwachung für Ihr Zuhause, DSGVO-konform von ME-IT in Hallein.',
			'_meit_service_name' => 'Videoüberwachung für Privathaushalte',
		),
		'content' => meit_c_service_page(
			array(
				'slug'           => 'videoueberwachung-zuhause',
				'intro_eyebrow'  => '',
				'intro_title'    => 'Alles im Blick, auch wenn Sie nicht da sind',
				'intro'          => array(
					'Einbrüche, Vandalismus oder einfach das gute Gefühl, alles im Blick zu haben: Mit einer professionellen Videoüberwachung sorgen Sie für Sicherheit zuhause.',
					'Wir planen, installieren und konfigurieren Kamerasysteme, die einfach zu bedienen und zuverlässig sind. Dazu beraten wir Sie, was Sie filmen dürfen und was nicht.',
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
					array( 'laptop', 'Einfache Bedienung', 'Über App und PC, ganz ohne Technik-Studium.' ),
					array( 'lock', 'Sicher vernetzt', 'Langjährige Erfahrung in Netzwerken und IT-Sicherheit.' ),
					array( 'map-pin', 'Regional', 'Betreuung in Hallein und Salzburg.' ),
				),
				'related'        => array( 'wlan-heimnetzwerke', 'backup-datensicherheit', 'pc-laptop-service' ),
			)
		),
	);

	/* ------------------------------------------------------------------ Über uns */

	$pages['about'] = require __DIR__ . '/page-about.php';

	/* ------------------------------------------------------------------ Kontakt */

	$pages['contact'] = require __DIR__ . '/page-contact.php';

	/* ------------------------------------------------------------------ Einsatzgebiet */

	$pages['it-betreuung-tennengau'] = require __DIR__ . '/page-einsatzgebiet.php';

	/* ------------------------------------------------------------------ Ratgeber (Beitragsseite) */

	// Ist die Seite als Beitragsseite festgelegt, zeigt WordPress dort die Artikel-Übersicht
	// und ignoriert den Inhalt. Sonst listet der Block die Artikel auf.
	$pages['ratgeber'] = array(
		'title'   => 'Ratgeber',
		'excerpt' => 'Praxistipps aus dem Alltag eines IT-Technikers in Hallein: Phishing erkennen, Daten richtig sichern, Microsoft 365 absichern. Verständlich erklärt und ohne Fachchinesisch.',
		'meta'    => array(
			'_meit_kicker'     => 'IT-Ratgeber',
			'_meit_hero_title' => 'IT-Wissen aus der Praxis, <em>verständlich erklärt.</em>',
			'_meit_seo_title'  => 'IT-Ratgeber: Tipps zu Sicherheit, Backup & Microsoft 365 | ME-IT',
			'_meit_meta_desc'  => 'IT-Ratgeber von ME-IT: Phishing erkennen, Backup nach der 3-2-1-Regel, Microsoft 365 absichern und mehr. Für Betriebe, Ordinationen und Privatkunden.',
		),
		'content' => meit_b_dynamic( 'meit/ratgeber', array( 'count' => 12 ) ),
	);

	/* ------------------------------------------------------------------ IT-Lexikon (neu in 2.5) */

	// Die Begriffe selbst stehen im Admin unter „IT-Lexikon“ (Startbestand: content/glossary.php).
	$pages['it-lexikon'] = array(
		'title'   => 'IT-Lexikon',
		'excerpt' => 'Phishing, EDR, NIS2, VLAN oder 3-2-1-Regel: Das IT-Lexikon von ME-IT erklärt die wichtigsten Begriffe aus IT-Sicherheit, Datensicherung, Netzwerk und Microsoft 365, kurz und verständlich.',
		'meta'    => array(
			'_meit_kicker'     => 'IT-Lexikon',
			'_meit_hero_title' => 'IT-Begriffe, <em>einfach erklärt.</em>',
			'_meit_hero_lead'  => 'Von der 3-2-1-Regel bis zur Zero-Day-Lücke: die Fachwörter, die in Angeboten, Zeitungsberichten und Gesprächen über IT immer wieder fallen. Erklärt in ein, zwei Sätzen und ohne Fachchinesisch.',
			'_meit_cta1_text'  => 'Frage stellen',
			'_meit_cta1_url'   => meit_c_url( 'contact' ),
			'_meit_seo_title'  => 'IT-Lexikon: Sicherheit, Backup & Netzwerk erklärt | ME-IT',
			'_meit_meta_desc'  => 'Was ist EDR, was regelt NIS2, wozu dient ein VLAN? Das IT-Lexikon von ME-IT erklärt über 70 Begriffe aus IT-Sicherheit, Backup, Netzwerk und Microsoft 365.',
		),
		'content' => meit_b_join(
			meit_b_section(
			array(
				meit_b_answer( 'Das IT-Lexikon von ME-IT erklärt die wichtigsten Begriffe aus IT-Sicherheit, Datensicherung, Netzwerk und Microsoft 365, und zwar so, wie wir sie auch im Gespräch mit Betrieben und Privatkunden in Hallein, Salzburg und im Tennengau erklären. Fehlt ein Begriff oder bleibt etwas unklar? Fragen Sie einfach nach.' ),
				meit_b_dynamic( 'meit/lexikon', array( 'align' => 'wide' ) ),
			)
			),
			// IT-Wort der Woche (bis 2.55 auf der Startseite).
			meit_b_section( meit_b_dynamic( 'meit/wort-der-woche', array( 'align' => 'wide' ) ), 'mist' )
		),
	);

	/* ------------------------------------------------------------------ Kostenlose Tools (neu in 2.6) */

	$pages['it-sicherheit-testen'] = require __DIR__ . '/page-it-tools.php';
	$pages['phishing-test']        = require __DIR__ . '/page-phishing-test.php';
	$pages['passwort-check']       = require __DIR__ . '/page-passwort-check.php';

	/* ------------------------------------------------------------------ NIS2-Check (neu in 2.7) */

	$pages['nis2-check'] = require __DIR__ . '/page-nis2-check.php';

	/* ------------------------------------------------------------------ E-Mail-Check (neu in 2.13) */

	$pages['e-mail-check'] = require __DIR__ . '/page-e-mail-check.php';

	/* ------------------------------------------------------------------ Website-Check (neu in 2.14) */

	$pages['website-check'] = require __DIR__ . '/page-website-check.php';

	/* ------------------------------------------------------------------ Support-Ende-Check (neu in 2.15) */

	$pages['support-ende-check'] = require __DIR__ . '/page-support-ende-check.php';

	/* ------------------------------------------------------------------ Sicherheitswarnungen live (neu in 2.16) */

	$pages['sicherheitswarnungen'] = require __DIR__ . '/page-sicherheitswarnungen.php';

	/* ------------------------------------------------------------------ Backup-Check (neu in 2.17) */

	$pages['backup-check'] = require __DIR__ . '/page-backup-check.php';

	/* ------------------------------------------------------------------ Cyberversicherung (neu in 2.23) */

	$pages['cyberversicherung'] = require __DIR__ . '/page-cyberversicherung.php';

	/* ------------------------------------------------------------------ Microsoft-365-Check (neu in 2.34) */

	$pages['microsoft-365-check'] = require __DIR__ . '/page-microsoft-365-check.php';

	/* ------------------------------------------------------------------ Netzwerk- & WLAN-Check (neu in 2.35) */

	$pages['netzwerk-check'] = require __DIR__ . '/page-netzwerk-check.php';

	/* ------------------------------------------------------------------ KI im Betrieb (neu in 2.51) */

	$pages['ki-im-betrieb'] = require __DIR__ . '/page-ki-im-betrieb.php';

	foreach ( meit_content_extras() as $slug => $x ) {
		if ( isset( $pages[ $slug ] ) && ! empty( $x['hero'] ) && empty( $pages[ $slug ]['image'] ) ) {
			$pages[ $slug ]['image'] = $x['hero'];
		}
	}

	return $pages;
}
