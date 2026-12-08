<?php
/**
 * Neue Seite: Website-Sicherheits-Check (HTTPS, Zertifikat, Weiterleitung, HSTS, Schutz-Header).
 *
 * Fakten Stand Dezember 2026: CA/Browser-Forum-Beschluss SC-081 (höchstens 200 Tage Laufzeit ab 15. März 2026,
 * 100 Tage ab 15. März 2027, 47 Tage ab 15. März 2029), Let's Encrypt ohne Ablauf-Mails seit Juni 2025,
 * PHP 8.1 ohne Sicherheitsupdates seit 31.12.2025, Chrome markiert HTTP-Seiten seit 2018 als „Nicht sicher“,
 * HTTPS als Google-Ranking-Signal seit 2014.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'Website-Sicherheits-Check',
	'excerpt' => 'Kostenloser Website-Check: Ist Ihre Firmenwebsite sicher eingerichtet? SSL-Zertifikat, HTTPS-Weiterleitung, HSTS, Schutz-Header und sichtbare Software-Versionen – verständlich erklärt, mit Lösung.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · HTTPS, Zertifikat, Header',
		'_meit_hero_title' => 'Website-Check: <em>Wie sicher ist Ihre Firmenwebsite?</em>',
		'_meit_hero_lead'  => 'Adresse eingeben und in Sekunden sehen, ob Verschlüsselung, Zertifikat, Weiterleitung und Schutz-Header passen – und ob die Website veraltete Software verrät. Mit Erklärung in einfachen Worten und den passenden Zeilen zum Beheben.',
		'_meit_cta1_text'  => 'Website prüfen',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'Website-Check: SSL & Sicherheit prüfen | ME-IT Hallein',
		'_meit_meta_desc'  => 'Kostenloser Website-Check: SSL-Zertifikat, HTTPS, HSTS und Schutz-Header Ihrer Website prüfen – verständlich erklärt, mit Lösung. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>Website-Sicherheits-Check</strong> von ME-IT ruft die Startseite Ihrer Website so ab wie ein Browser und prüft, was dabei sichtbar wird: ob die Verbindung mit <strong>HTTPS</strong> verschlüsselt und das <strong>Zertifikat</strong> gültig ist, ob Besucher von http:// automatisch auf die sichere Seite kommen, ob <strong>HSTS</strong> und die wichtigsten <strong>Schutz-Header</strong> gesetzt sind und ob die Website veraltete Software verrät. Sie sehen sofort, was passt und wie Sie Lücken schließen. Es wird nichts verändert und nichts gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/webcheck', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( 'Gut zu wissen', 'Warum die Technik hinter der Website zählt', 'Die Website ist oft der erste Eindruck – und das Schloss in der Adresszeile gehört dazu.' ),
				meit_b_text(
					array(
						meit_b_p( 'Seit 2018 markiert Chrome Seiten ohne HTTPS als „Nicht sicher“, und ein abgelaufenes Zertifikat führt zu einer ganzseitigen Warnung. Kaum ein Besucher klickt sich da durch – Anfragen über das Kontaktformular bleiben aus. Google nutzt HTTPS außerdem seit 2014 als Signal für das Ranking.' ),
						meit_b_p( 'Wer über die Website personenbezogene Daten entgegennimmt, etwa über ein Kontaktformular, muss sie nach Art. 32 DSGVO angemessen schützen. Eine verschlüsselte Verbindung gilt dafür heute als Stand der Technik.' ),
						meit_b_p( 'Zertifikate werden immer kürzer ausgestellt: ' . meit_b_wechsel( '2027-03-14', 'Seit 15. März 2026 gelten öffentliche Zertifikate höchstens 200 Tage, ab März 2027 höchstens 100 und ab März 2029 nur noch 47 Tage.', 'Seit 15. März 2027 gelten öffentliche Zertifikate höchstens 100 Tage, ab März 2029 nur noch 47 Tage.' ) . ' Let’s Encrypt verschickt seit Juni 2025 keine Erinnerungen vor dem Ablauf mehr. Die Verlängerung muss also automatisch laufen – sonst steht die Website eines Tages mit einer Warnung da.' ),
						meit_b_p( 'Schutz-Header sind kurze Anweisungen, die der Server bei jedem Aufruf mitschickt. Sie sagen dem Browser zum Beispiel, dass die Seite nicht in fremde Seiten eingebettet werden darf oder woher Skripte geladen werden dürfen. Das kostet nichts und bremst verbreitete Angriffe auf Ihre Besucher.' ),
					)
				),
				meit_b_tip( 'Der Check sieht nur, was jeder Besucher von außen sieht. Ob WordPress, Plugins und Theme aktuell sind, ob es Sicherungen gibt und wer Zugang zum Admin-Bereich hat, zeigt erst ein Blick hinter die Kulissen. Den machen wir gerne gemeinsam mit Ihrer Webagentur.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Schritt für Schritt', 'In vier Schritten zur gut abgesicherten Website', 'So gehen wir vor – egal, ob die Website bei einem Webhoster, einer Agentur oder auf einem eigenen Server liegt.', 'center' ),
				meit_b_steps(
					array(
						array( 'HTTPS überall', 'Gültiges Zertifikat für alle Adressen – mit und ohne „www.“ – und eine dauerhafte Weiterleitung von http:// auf https://.' ),
						array( 'Verlängerung automatisieren', 'Zertifikate automatisch erneuern lassen und den Ablauf im Blick behalten. Seit 2026 werden die Laufzeiten schrittweise kürzer – von Hand ist das kaum mehr zu schaffen.' ),
						array( 'Header setzen', 'HSTS und die Schutz-Header ergänzen, danach die Website durchklicken. Eine Content-Security-Policy zuerst im Testmodus einführen.' ),
						array( 'Aktuell bleiben', 'PHP, Seitenbaukasten, Plugins und Theme laufend aktualisieren und Versionsangaben abschalten. Was nicht mehr gepflegt wird, fliegt raus.' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zum Website-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was prüft der Website-Check genau?', 'Er ruft die Startseite über https:// und http:// ab, liest das Zertifikat (Aussteller, Laufzeit, Name) und die Verschlüsselung, folgt Weiterleitungen und prüft die Antwort auf HSTS und fünf empfohlene Schutz-Header: X-Content-Type-Options, Schutz vor Einbetten (X-Frame-Options oder frame-ancestors), Referrer-Policy, Content-Security-Policy und Permissions-Policy. Dazu kommen Versionsangaben von Webserver, PHP und Seitenbaukasten, unverschlüsselt nachgeladene Inhalte, Cookies ohne Secure-Kennzeichen und die Datei security.txt.' ),
						array( 'Ist der Check erlaubt und sicher für meine Website?', 'Ja. Der Check ruft nur die Startseite und die öffentliche Datei security.txt ab – genau so, wie es jeder Browser beim Besuch tut. Es werden keine Lücken ausprobiert, keine Formulare abgeschickt und keine Passwörter getestet. Die eingegebene Adresse wird nicht gespeichert. Damit niemand den Check missbraucht, ist die Zahl der Prüfungen pro Stunde begrenzt.' ),
						array( 'Unsere Website betreut eine Agentur – was mache ich mit dem Ergebnis?', 'Schicken Sie das Ergebnis an Ihre Webagentur oder Ihren Webhoster. Die meisten Punkte sind mit ein paar Zeilen in der Server-Einstellung erledigt; die passenden Zeilen stehen gleich im Ergebnis. Wenn Sie möchten, übernehmen wir die Abstimmung.' ),
						array( 'Das Zertifikat ist gültig – warum trotzdem „Solide, mit Lücken“?', 'Ein gültiges Zertifikat ist die Grundlage. Ohne Weiterleitung, HSTS und Schutz-Header bleiben aber Lücken – etwa der erste Aufruf über http:// in einem offenen WLAN oder das unsichtbare Einbetten Ihrer Seite in eine fremde. „Gut abgesichert“ gibt es, wenn Zertifikat, Weiterleitung und HSTS passen und mindestens drei der fünf Schutz-Header gesetzt sind.' ),
						array( 'Muss die Content-Security-Policy sein?', 'Sie ist der wirksamste, aber auch aufwendigste Header: Sie legt fest, von welchen Adressen Skripte, Schriften und Bilder geladen werden dürfen. Eine zu strenge Regel legt Teile der Website lahm. Deshalb ist sie im Check keine Pflicht. Am besten führt man sie zuerst im Testmodus („Report-Only“) ein und schärft sie dann nach.' ),
						array( 'Warum soll die PHP-Version nicht sichtbar sein?', 'Die Versionsnummer allein ist keine Lücke. Sie erspart Angreifern aber die Suche: Wer „PHP/8.1“ liest, weiß, dass es für diese Version seit Ende 2025 keine Sicherheitsupdates mehr gibt. Wichtiger als das Verstecken ist deshalb, aktuell zu bleiben – das Abschalten der Angabe ist dann eine Kleinigkeit.' ),
						array( 'Wie oft sollte man die Website prüfen?', 'Nach jeder größeren Änderung – Umzug zu einem anderen Webhoster, neues Design, neues Zertifikat – und sonst ein paar Mal im Jahr. Zertifikate laufen inzwischen so kurz, dass vor allem die automatische Verlängerung zuverlässig funktionieren muss.' ),
					)
				),
			)
		),
		meit_c_tools_section( array( 'e-mail-check', 'support-ende-check', 'it-sicherheitscheck' ) )
	),
);
