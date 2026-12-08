<?php
/**
 * Einsatzgebiet – wo ME-IT vor Ort arbeitet und was per Fernwartung geht.
 *
 * Alle Angaben stammen aus dem, was schon auf der Website steht (Sitz, Orte der Einzugsgebiet-Karte,
 * Fernwartung, Reaktionszeiten im Wartungsvertrag). Keine erfundenen Anfahrtszeiten oder Preise.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Einsatzgebiet',
	'excerpt' => 'ME-IT sitzt in Hallein und betreut Betriebe, Ordinationen und Privatkunden im ganzen Tennengau und in der Stadt Salzburg – vor Ort, wenn es Hände braucht, und per sicherer Fernwartung für alles andere.',
	'meta'    => array(
		'_meit_kicker'       => 'Einsatzgebiet',
		'_meit_hero_title'   => 'IT-Betreuung im Tennengau und in der Stadt Salzburg',
		'_meit_hero_style'   => 'default',
		'_meit_cta1_text'    => 'Termin anfragen',
		'_meit_cta1_url'     => '{{home}}/contact/',
		'_meit_seo_title'    => 'IT-Betreuung im Tennengau: Orte & Vor-Ort-Service | ME-IT',
		'_meit_meta_desc'    => 'ME-IT aus Hallein ist vor Ort in Oberalm, Puch, Adnet, Bad Vigaun, Kuchl, Golling, Abtenau, Elsbethen, Anif, Grödig und Salzburg – und hilft per Fernwartung.',
		'_meit_service_name' => 'IT-Betreuung vor Ort und per Fernwartung',
	),
	'content' => meit_b_join(
		meit_b_section(
			array(
				meit_b_answer( 'ME-IT ist ein IT-Dienstleister mit Sitz in <strong>Hallein</strong>. Vor Ort betreuen wir Unternehmen, Ordinationen und Privatkunden im <strong>ganzen Tennengau</strong> – von Puch und Oberalm über Adnet, Bad Vigaun und Kuchl bis Golling und Abtenau – sowie in <strong>Elsbethen, Anif, Grödig und der Stadt Salzburg</strong>. Vieles erledigen wir zusätzlich per sicherer Fernwartung.' ),
				meit_b_head( 'Wo wir arbeiten', 'Kurze Wege ab Hallein', 'Die Karte zeigt die Orte, in denen wir regelmäßig unterwegs sind. Entfernungen sind als Luftlinie ab Hallein angegeben.', 'center' ),
				meit_b_dynamic( 'meit/einzugsgebiet', array( 'align' => 'wide' ) ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Vor Ort oder aus der Ferne', 'Nicht für alles muss jemand vorbeikommen', 'Was sich aus der Ferne lösen lässt, lösen wir aus der Ferne. Das spart Ihnen Wartezeit. Wenn es Hände, Werkzeug oder einen Blick in den Serverschrank braucht, kommen wir zu Ihnen.' ),
				meit_b_columns(
					array(
						array(
							meit_b_group(
								array(
									meit_b_h( 'Vor Ort bei Ihnen', 3 ),
									meit_b_list(
										array(
											'PCs, Laptops, Server, Drucker und Telefone aufstellen und anschließen',
											'Netzwerk und WLAN planen und einrichten',
											'Firewall, Switches und Access Points einbauen',
											'Geräte tauschen oder reparieren',
											'Bestandsaufnahme: Was ist da, was fehlt, was ist veraltet?',
										),
										'meit-checklist'
									),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card meit-icon-map-pin',
								)
							),
							'50%',
						),
						array(
							meit_b_group(
								array(
									meit_b_h( 'Per sicherer Fernwartung', 3 ),
									meit_b_list(
										array(
											'Hilfe bei Störungen am PC, in Outlook oder in Microsoft 365',
											'Updates und laufende Wartung',
											'Benutzer, Postfächer und Berechtigungen verwalten',
											'Backups und Sicherheitsmeldungen prüfen',
											'Fragen klären, bevor daraus ein Problem wird',
										),
										'meit-checklist'
									),
								),
								array(
									'layout' => 'flow',
									'class'  => 'is-style-card meit-icon-monitor',
								)
							),
							'50%',
						),
					),
					'',
					'wide',
					'top'
				),
				meit_b_note( 'Verbindliche Reaktionszeiten legen wir im Wartungsvertrag fest. Ohne Vertrag helfen wir so rasch, wie es der Kalender zulässt – am schnellsten erreichen Sie uns telefonisch.' ),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Für wen wir unterwegs sind', 'Vom Einzelunternehmen bis zur Ordination' ),
				meit_b_grid(
					array(
						meit_b_card( 'building', 'Unternehmen', 'Laufende IT-Betreuung, Server, Netzwerk, Microsoft 365 und IT-Sicherheit für Betriebe ohne eigene IT-Abteilung.', 'Leistungen ansehen', '{{home}}/services/' ),
						meit_b_card( 'stethoscope', 'Ordinationen & Praxen', 'Praxissoftware, Netzwerk, Firewall und ein Backup, das geprüft wird – mit einem Ansprechpartner für alles.', 'IT für Ordinationen', '{{home}}/it-fuer-ordinationen/' ),
						meit_b_card( 'rocket', 'Neugründer', 'Von der ersten E-Mail-Adresse bis zum fertigen Arbeitsplatz: die IT von Anfang an richtig aufsetzen.', 'IT für Neugründer', '{{home}}/neugruender/' ),
						meit_b_card( 'home', 'Privatkunden', 'PC- und Laptop-Hilfe, WLAN, Backup und Videoüberwachung für zuhause – verständlich erklärt.', 'Für Privatkunden', '{{home}}/privatkunden/' ),
					),
					'15rem'
				),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Orte', 'Hier sind wir regelmäßig vor Ort' ),
				meit_b_columns(
					array(
						array(
							array(
								meit_b_h( 'Tennengau', 3 ),
								meit_b_p( 'Hallein ist unser Sitz – und der Tennengau unser Zuhause. Hier sind die Wege am kürzesten.' ),
								meit_b_list(
									array(
										'<strong>Hallein</strong> – unser Sitz in der Wiestal Landesstraße 45',
										'<strong>Oberalm</strong> und <strong>Puch bei Hallein</strong>',
										'<strong>Adnet</strong> und <strong>Bad Vigaun</strong>',
										'<strong>Kuchl</strong> und <strong>Golling</strong>',
										'<strong>Abtenau</strong>',
									)
								),
							),
							'50%',
						),
						array(
							array(
								meit_b_h( 'Stadt Salzburg und Umgebung', 3 ),
								meit_b_p( 'Richtung Norden betreuen wir Kunden bis in die Landeshauptstadt.' ),
								meit_b_list(
									array(
										'<strong>Elsbethen</strong>',
										'<strong>Anif</strong> und <strong>Grödig</strong>',
										'<strong>Stadt Salzburg</strong>',
									)
								),
								meit_b_p( 'Ihr Ort ist nicht dabei? Rufen Sie an. Vieles geht per Fernwartung, und ob ein Einsatz vor Ort sinnvoll ist, klären wir in einem kurzen Gespräch.' ),
							),
							'50%',
						),
					),
					'',
					'wide',
					'top'
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Was Kunden zum Einsatzgebiet wissen wollen', '', 'center' ),
				meit_b_faq(
					array(
						array( 'In welchen Orten ist ME-IT vor Ort?', 'Unser Sitz ist in Hallein. Vor Ort sind wir im ganzen Tennengau – etwa in Oberalm, Puch, Adnet, Bad Vigaun, Kuchl, Golling und Abtenau – sowie in Elsbethen, Anif, Grödig und der Stadt Salzburg.' ),
						array( 'Betreuen Sie auch Kunden außerhalb dieses Gebiets?', 'Vieles erledigen wir per sicherer Fernwartung – auch über dieses Gebiet hinaus. Ob ein Einsatz vor Ort sinnvoll ist, klären wir am besten in einem kurzen Telefonat.' ),
						array( 'Wie schnell helfen Sie bei einer Störung?', 'Sie erreichen uns direkt telefonisch. Viele Störungen lösen wir sofort per Fernwartung; für Einsätze vor Ort sind die Wege im Tennengau kurz. Verbindliche Reaktionszeiten legen wir im Wartungsvertrag fest.' ),
						array( 'Muss für jede Kleinigkeit jemand vorbeikommen?', 'Nein. Kleine Probleme lösen wir oft gleich per Fernwartung. Wenn das nicht reicht, vereinbaren wir einen Termin vor Ort.' ),
						array( 'Was mache ich bei einem IT-Notfall?', 'Rufen Sie uns an. Was Sie in den ersten Minuten selbst tun können – etwa bei einem Verdacht auf einen Hackerangriff oder einem Erpressungstrojaner –, steht Schritt für Schritt auf unserer Seite <a href="{{home}}/it-notfall/">IT-Notfall</a>.' ),
					)
				),
			)
		),
		meit_c_related( array( 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery', 'windows-server-office-365', 'netzwerk-wlan-loesungen' ), 'Womit wir Betrieben in der Region helfen' )
	),
);
