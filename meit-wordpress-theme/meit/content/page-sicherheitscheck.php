<?php
/**
 * Neue Seite: interaktiver IT-Sicherheits-Check (Selbsttest für Betriebe).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_contact = meit_c_url( 'contact' );

return array(
	'title'   => 'IT-Sicherheits-Check',
	'excerpt' => 'Kostenloser Online-Selbsttest für Betriebe in Salzburg und im Tennengau: zehn Fragen zu Backup, Zwei-Faktor-Anmeldung, Updates, Firewall und Überwachung. Dazu ein Punktewert und die drei wichtigsten nächsten Schritte.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · 2 Minuten',
		'_meit_hero_title' => 'Wie sicher ist Ihre IT? <em>Zehn Fragen, ehrliche Antwort.</em>',
		'_meit_hero_lead'  => 'Der Check zeigt in zwei Minuten, wo Ihr Betrieb bei der IT-Sicherheit steht und welche drei Schritte am meisten bringen. Ohne Anmeldung, Ihre Antworten bleiben in Ihrem Browser.',
		'_meit_cta1_text'  => 'Check starten',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'IT-Sicherheits-Check für Betriebe | ME-IT Hallein, Salzburg',
		'_meit_meta_desc'  => 'Kostenloser IT-Sicherheits-Check in 2 Minuten: 10 Fragen zu Backup, MFA, Updates, Firewall & EDR, samt Ergebnis und Empfehlungen. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>IT-Sicherheits-Check</strong> von ME-IT ist ein kostenloser Selbsttest für kleine und mittlere Betriebe, Ordinationen und Vereine. Zehn Fragen zu Backup, Zwei-Faktor-Anmeldung, Updates, Firewall, Endpoint-Schutz, Überwachung, Berechtigungen, Schulung und Notfallplan ergeben einen Wert von 0 bis 100 und die drei Maßnahmen, die Ihren Betrieb am meisten schützen. Es wird nichts gespeichert oder übertragen.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/sicherheitscheck', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'So geht es nach dem Check weiter', 'Ein Online-Test kann nur fragen, nicht nachsehen. Wenn Sie es genau wissen wollen, schauen wir uns Ihre IT gemeinsam an.' ),
				meit_b_steps(
					array(
						array( 'Ergebnis ansehen', 'Sie sehen sofort, wo Ihr Betrieb steht und welche drei Schritte am meisten bringen.' ),
						array( 'Kurzes Gespräch', 'Wir besprechen Ihr Ergebnis kostenlos und unverbindlich am Telefon.' ),
						array( 'Prüfung vor Ort', 'Auf Wunsch prüfen wir Geräte, Konten, Firewall, Backup und Microsoft 365 direkt bei Ihnen.' ),
						array( 'Klarer Plan', 'Sie bekommen eine Liste mit Maßnahmen, Aufwand und Reihenfolge, geschrieben ohne Fachchinesisch.' ),
					)
				),
				meit_b_buttons(
					array(
						array( 'Ergebnis besprechen', $meit_contact ),
						array( 'Mehr über EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ), 'outline' ),
					)
				),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zum Sicherheits-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Werden meine Antworten gespeichert?', 'Nicht ohne Ihr Zutun. Die Auswertung passiert ausschließlich in Ihrem Browser. Es wird nichts an ME-IT oder an Dritte übertragen, und es werden keine Cookies gesetzt. Wenn Sie das Fenster schließen, sind die Antworten weg, außer Sie wählen beim Ergebnis „Im Profil merken“. Dann bleiben Ergebnis und Empfehlungen im Sicherheitsprofil in Ihrem Browser, bis Sie es löschen.' ),
						array( 'Für wen ist der Check gedacht?', 'Für kleine und mittlere Unternehmen, Ordinationen, Kanzleien und Vereine, also überall, wo Daten von Kunden oder Patienten verarbeitet werden und ein Ausfall der IT den Betrieb lahmlegt.' ),
						array( 'Wie aussagekräftig ist das Ergebnis?', 'Der Check zeigt, ob die wichtigsten Grundlagen vorhanden sind. Er ersetzt keine Prüfung vor Ort: Ob ein Backup wirklich funktioniert oder eine Firewall richtig eingestellt ist, sieht man erst, wenn man nachsieht.' ),
						array( 'Was ist, wenn mein Ergebnis schlecht ist?', 'Dann sind Sie in guter Gesellschaft und wissen jetzt, wo Sie anfangen. Meist bringen schon zwei, drei Maßnahmen wie Zwei-Faktor-Anmeldung und ein Backup außer Haus einen großen Teil des Schutzes. Rufen Sie uns an, wir helfen beim ersten Schritt.' ),
					)
				),
			),
			'mist'
		),
		meit_c_related( array( 'edr-mdr-soc', 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery' ) )
	),
);
