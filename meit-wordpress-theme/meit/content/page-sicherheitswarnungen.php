<?php
/**
 * Neue Seite: Aktuelle Sicherheitswarnungen (live von CERT.at).
 *
 * Fakten: CERT.at ist laut eigener Darstellung „das österreichische nationale CERT (Computer Emergency
 * Response Team)“, ein Tochterunternehmen der nic.at GmbH. Die Feeds „Warnungen“ und „Aktuelles“ stellt
 * CERT.at unter cert.at/de/services/feeds zum Abonnieren bereit. CVSS-Stufen nach FIRST (v3.1/v4.0):
 * 0,1–3,9 niedrig, 4,0–6,9 mittel, 7,0–8,9 hoch, 9,0–10,0 kritisch.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Aktuelle Sicherheitswarnungen',
	'excerpt' => 'Die neuesten Sicherheitswarnungen von CERT.at – stündlich aktualisiert und eingeordnet: Wird die Lücke schon ausgenutzt? Wie kritisch ist sie? Gibt es ein Update? Mit Tipps, was Betriebe jetzt tun sollten.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Live · Quelle CERT.at',
		'_meit_hero_title' => 'Sicherheitswarnungen: <em>Was gerade wirklich zählt</em>',
		'_meit_hero_lead'  => 'Die neuesten Warnungen von CERT.at, stündlich aktualisiert – und auf einen Blick eingeordnet: Wird die Lücke schon ausgenutzt? Wie schwer wiegt sie? Gibt es ein Update?',
		'_meit_cta1_text'  => 'Zu den Warnungen',
		'_meit_cta1_url'   => '#warnungen',
		'_meit_seo_title'  => 'Aktuelle Sicherheitswarnungen (CERT.at) für Betriebe | ME-IT',
		'_meit_meta_desc'  => 'Aktuelle Sicherheitswarnungen von CERT.at, stündlich aktualisiert: aktiv ausgenutzte Lücken, CVSS-Wert, verfügbare Updates. Eingeordnet von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Auf dieser Seite sehen Sie die neuesten <strong>Sicherheitswarnungen von CERT.at</strong>, dem nationalen Computer-Notfallteam Österreichs. Die Liste wird etwa <strong>stündlich automatisch aktualisiert</strong>. Zu jeder Meldung zeigen wir, ob die Lücke <strong>bereits aktiv ausgenutzt</strong> wird, wie hoch ihr <strong>CVSS-Wert</strong> ist und ob ein <strong>Update</strong> bereitsteht. Unsere Faustregel: Wird eine Lücke schon ausgenutzt und betrifft sie ein Gerät, das aus dem Internet erreichbar ist – Firewall, VPN-Zugang, Mailserver –, gehört das Update noch am selben Tag eingespielt.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic(
					'meit/warnungen',
					array(
						'align' => 'wide',
						'count' => 8,
					)
				),
			),
			'mist',
			'',
			'warnungen'
		),
		meit_b_section(
			array(
				meit_b_head( 'Richtig lesen', 'So ordnen Sie eine Warnung ein', 'Vier Angaben sagen fast alles darüber, wie eilig es ist.' ),
				meit_b_grid(
					array(
						meit_b_card( 'alert', 'Wird bereits ausgenutzt', array( 'Angreifer nutzen die Lücke schon. Ab jetzt ist es keine Frage, ob, sondern wann ein ungeschütztes System getroffen wird. Höchste Priorität – vor allem bei Geräten, die aus dem Internet erreichbar sind.' ) ),
						meit_b_card( 'pulse', 'CVSS-Wert', array( 'Die Schwere auf einer Skala von 0 bis 10: ab 9,0 kritisch, ab 7,0 hoch, ab 4,0 mittel. Ein hoher Wert heißt oft, dass Angreifer ohne Anmeldung und aus der Ferne eindringen können.' ) ),
						meit_b_card( 'refresh', 'Update verfügbar', array( 'Der Hersteller hat die Lücke geschlossen. Geschützt ist aber nur, wer das Update auch einspielt – auf jedem betroffenen Gerät, auch auf dem alten Server im Keller.' ) ),
						meit_b_card( 'search', 'CVE-Nummer', array( 'Die eindeutige Kennung einer Lücke, aufgebaut aus „CVE“, dem Jahr und einer laufenden Nummer. Damit finden Sie beim Hersteller genau die passende Anleitung und sehen, welche Versionen betroffen sind.' ) ),
					),
					'15rem'
				),
				meit_b_tip( 'Zuerst immer die Geräte am Rand des Netzwerks: Firewall, VPN- und Fernwartungszugang, Mailserver, Webserver. Sie sind aus dem Internet erreichbar und werden nach einer Warnung oft als Erstes angegriffen.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Schritt für Schritt', 'Eine Warnung betrifft Sie – was jetzt?', 'Vier Schritte – vom Abgleich der Versionen bis zur Suche nach Spuren.', 'center' ),
				meit_b_steps(
					array(
						array( 'Betroffen?', 'Version des Geräts oder Programms mit den betroffenen Versionen in der Warnung vergleichen. Steht es nicht dabei, beim Hersteller nachsehen.' ),
						array( 'Update einspielen', 'Bei „aktiv ausgenutzt“ sofort, sonst zeitnah im nächsten Wartungsfenster. Vorher ein Backup, danach kurz prüfen, ob alles läuft.' ),
						array( 'Kein Update möglich?', 'Den Zugang aus dem Internet sperren oder einschränken und die Übergangslösung des Herstellers umsetzen, bis das Update da ist.' ),
						array( 'Spuren prüfen', 'Wurde die Lücke schon ausgenutzt, reicht das Update allein nicht: Anmeldungen, neue Konten und die Hinweise des Herstellers auf Angriffsspuren prüfen.' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zu den Sicherheitswarnungen', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Woher stammen die Warnungen?', 'Von CERT.at, dem nationalen Computer-Notfallteam Österreichs (ein Tochterunternehmen der nic.at). CERT.at veröffentlicht Warnungen zu besonders kritischen Lücken und unter „Aktuelles“ weitere Meldungen zur Sicherheitslage. Wir zeigen Titel, Datum und kurze Auszüge und verlinken jeweils auf die vollständige Meldung.' ),
						array( 'Wie aktuell ist die Liste?', 'Unsere Website fragt die Meldungen etwa einmal pro Stunde bei CERT.at ab. Wann zuletzt, steht unter der Liste bei „Stand“. Maßgeblich ist immer die vollständige Meldung auf cert.at.' ),
						array( 'Was bedeutet „aktiv ausgenutzt“?', 'Dass Angreifer die Lücke bereits verwenden – nicht nur theoretisch, sondern bei echten Angriffen. Dann sollte das Update sofort eingespielt und geprüft werden, ob ein System schon betroffen ist.' ),
						array( 'Was sagt der CVSS-Wert?', 'Der CVSS-Wert (Common Vulnerability Scoring System) beschreibt die Schwere einer Lücke von 0 bis 10. Ab 9,0 gilt sie als kritisch, ab 7,0 als hoch. Er sagt aber nichts darüber, ob Ihr Betrieb betroffen ist – das hängt davon ab, ob Sie das Produkt in der genannten Version einsetzen.' ),
						array( 'Woran erkenne ich, ob mein Betrieb betroffen ist?', 'Unter „Betrifft“ stehen die Produkte und Versionen aus der Warnung. Vergleichen Sie sie mit Ihrer Firewall, Ihren Servern und Programmen. Unsicher? Schicken Sie uns den Link zur Warnung – wir sehen nach.' ),
						array( 'Steht hier jede Sicherheitslücke?', 'Nein. CERT.at warnt vor allem bei besonders kritischen Lücken. Die meisten Updates erscheinen ohne eigene Warnung – deshalb ersetzt diese Liste kein regelmäßiges Patchmanagement, bei dem alle Updates laufend eingespielt werden.' ),
						array( 'Werden beim Besuch Daten an CERT.at übertragen?', 'Nein. Unsere Website ruft die Meldungen selbst ab und speichert sie zwischen. Ihr Browser verbindet sich erst mit cert.at, wenn Sie eine Meldung anklicken.' ),
					)
				),
			)
		),
		meit_c_tools_section( array( 'support-ende-check', 'website-check', 'it-sicherheitscheck' ) )
	),
);
