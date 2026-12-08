<?php
/**
 * Neue Seite: E-Mail-Sicherheits-Check (SPF, DKIM, DMARC).
 *
 * Fakten Stand Dezember 2026: Google-Absenderregeln seit Februar 2024, Microsoft-Regeln für Outlook.com seit Mai 2025,
 * DMARC neu gefasst als RFC 9989 (Mai 2026), SPF-Grenze von 10 DNS-Abfragen nach RFC 7208.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

return array(
	'title'   => 'E-Mail-Sicherheits-Check',
	'excerpt' => 'Kostenloser E-Mail-Check: Sind SPF, DKIM und DMARC Ihrer Domain richtig eingerichtet – oder kann man Ihre Absenderadresse fälschen? Mit verständlicher Erklärung und Lösungsvorschlag.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · SPF, DKIM, DMARC',
		'_meit_hero_title' => 'E-Mail-Check: <em>Kann man Ihren Absender fälschen?</em>',
		'_meit_hero_lead'  => 'Geben Sie Ihre Domain ein und sehen Sie in Sekunden, ob SPF, DKIM und DMARC passen – also ob Betrüger glaubwürdige Mails in Ihrem Namen verschicken könnten. Mit Erklärung in einfachen Worten und dem passenden Eintrag zum Beheben.',
		'_meit_cta1_text'  => 'Domain prüfen',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'E-Mail-Check: SPF, DKIM & DMARC prüfen | ME-IT Hallein',
		'_meit_meta_desc'  => 'SPF, DKIM und DMARC Ihrer Domain kostenlos prüfen: Kann man Ihre Absenderadresse fälschen? Mit verständlicher Erklärung und Lösung. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>E-Mail-Sicherheits-Check</strong> von ME-IT liest die öffentlichen DNS-Einträge Ihrer Domain und prüft die drei Schutzmechanismen gegen gefälschte Absender: <strong>SPF</strong> legt fest, welche Server in Ihrem Namen senden dürfen, <strong>DKIM</strong> versieht jede Mail mit einer digitalen Unterschrift, und <strong>DMARC</strong> sagt Empfängern, was mit Fälschungen passieren soll. Sie sehen sofort, was passt, was fehlt und welcher Eintrag das behebt. Es wird keine Mail verschickt und nichts gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/mailcheck', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( 'Gut zu wissen', 'Gefälschte Absender sind der Klassiker beim Betrug', 'Eine Mail mit Ihrer Adresse als Absender verschicken? Technisch ist das leider einfach – solange die Domain nicht geschützt ist.' ),
				meit_b_text(
					array(
						meit_b_p( 'Beim Rechnungsbetrug bekommen Ihre Kunden eine Mail, die scheinbar von Ihnen kommt: neue Kontonummer, bitte ab sofort dorthin überweisen. Beim CEO-Betrug erhält die Buchhaltung eine dringende Zahlungsanweisung vom „Chef“. Beides funktioniert am besten, wenn die Absenderadresse echt aussieht – und genau das verhindern SPF, DKIM und DMARC.' ),
						meit_b_p( 'SPF ist die Gästeliste: Hier steht, welche Server Mails mit Ihrer Domain verschicken dürfen. DKIM ist das Siegel: Jede Mail trägt eine digitale Unterschrift, die Empfänger mit einem öffentlichen Schlüssel prüfen. DMARC ist die Hausordnung: Sie verbindet beides mit der Absenderadresse, die man im Mailprogramm sieht, und legt fest, was mit Mails passiert, die nicht bestehen. Erst DMARC mit „quarantine“ oder „reject“ sortiert Fälschungen tatsächlich aus.' ),
						meit_b_p( 'Saubere Einträge helfen auch Ihren eigenen Mails. Google verlangt seit Februar 2024 von allen Absendern SPF oder DKIM und von Großversendern (ab 5.000 Mails am Tag an Gmail-Adressen) zusätzlich DMARC. Microsoft verlangt seit Mai 2025 dasselbe von Großversendern an Outlook.com, Hotmail und Live: Mails ohne gültige Einträge landen im Junk-Ordner oder werden abgelehnt. Auch wer weit weniger verschickt, kommt mit sauberen Einträgen zuverlässiger im Posteingang an.' ),
					)
				),
				meit_b_tip( 'Die Umstellung auf eine strenge DMARC-Regel geht am sichersten in Etappen: erst beobachten und die Berichte auswerten, dann alle Dienste sauber eintragen, die in Ihrem Namen senden – Buchhaltung, Webshop, Newsletter, Kopierer mit Scan-to-Mail –, und erst danach auf „quarantine“ und „reject“ stellen. So bleibt keine eigene Mail hängen. Wir übernehmen das gerne für Sie.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Schritt für Schritt', 'In vier Etappen zur geschützten Domain', 'So gehen wir bei unseren Kunden vor – für Microsoft 365, Google Workspace und andere Mail-Anbieter.', 'center' ),
				meit_b_steps(
					array(
						array( 'SPF vervollständigen', 'Alle Dienste erfassen, die Mails mit Ihrer Adresse verschicken, und in einem einzigen, gültigen SPF-Eintrag zusammenführen – mit höchstens zehn DNS-Abfragen.' ),
						array( 'DKIM einschalten', 'Schlüssel beim Mail-Anbieter erzeugen, im DNS eintragen und die Signatur aktivieren. Auch Newsletter- und Shop-Systeme bekommen eigene Schlüssel.' ),
						array( 'DMARC beobachten', 'Mit „p=none“ und einer Berichtsadresse starten. Die Berichte zeigen, welche Server in Ihrem Namen senden – erwünschte wie unerwünschte.' ),
						array( 'Schrittweise schärfen', 'Wenn alle eigenen Mails bestehen: auf „quarantine“ und dann auf „reject“ umstellen. Ab da werden Fälschungen abgewiesen.' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zum E-Mail-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was prüft der E-Mail-Check genau?', 'Er liest die öffentlichen DNS-Einträge Ihrer Domain: den MX-Eintrag (wohin Mails an Sie gehen), den SPF-Eintrag samt allen eingebundenen Diensten, DKIM-Schlüssel unter den gängigen Namen – etwa selector1 und selector2 bei Microsoft 365 oder google bei Google Workspace –, die DMARC-Regel und, wenn vorhanden, MTA-STS und TLS-Berichte. Bewertet werden Vorhandensein, Aufbau und typische Fehler wie mehrere SPF-Einträge oder mehr als zehn DNS-Abfragen.' ),
						array( 'Ist der Check sicher? Was passiert mit meiner Domain?', 'Gelesen werden nur Einträge, die ohnehin öffentlich im Internet stehen – genau so, wie es jeder Mailserver beim Empfang einer Mail tut. Es wird keine Mail verschickt, und die eingegebene Domain wird nicht gespeichert. Damit niemand den Check missbraucht, ist die Zahl der Prüfungen pro Stunde begrenzt.' ),
						array( 'DKIM wurde nicht gefunden – ist es dann aus?', 'Nicht unbedingt. Den Namen des DKIM-Schlüssels (Selektor) legt der Mail-Anbieter fest, und von außen lässt sich nicht abfragen, welche es gibt. Der Check probiert die gängigen Namen. Ihren Selektor finden Sie im Kopf einer gesendeten Mail in der Zeile „DKIM-Signature“ nach „s=“ – tragen Sie ihn unter „Eigenen DKIM-Selektor prüfen“ ein.' ),
						array( 'Reicht „~all“ oder muss es „-all“ sein?', 'Beides ist üblich. „-all“ sagt klar, dass alle anderen Server nicht erlaubt sind. „~all“ markiert sie als verdächtig und überlässt die Entscheidung der DMARC-Regel. Wichtig ist, dass am Ende überhaupt eine dieser Angaben steht und DMARC auf „quarantine“ oder „reject“ steht.' ),
						array( 'Was bedeutet „mehr als 10 DNS-Abfragen“?', 'Jeder eingebundene Dienst im SPF-Eintrag kostet beim Prüfen DNS-Abfragen – auch alles, was dieser Dienst selbst wieder einbindet. Der SPF-Standard erlaubt höchstens zehn. Wer viele Dienste nutzt, ist schnell darüber; dann werten Empfänger SPF als Fehler und der Schutz fällt weg. Abhilfe: nicht mehr genutzte Dienste entfernen oder den Versand auf Subdomains aufteilen, etwa newsletter.firma.at.' ),
						array( 'Unsere Domain verschickt gar keine Mails – brauchen wir das trotzdem?', 'Ja, gerade dann. Ungeschützte Domains lassen sich besonders leicht für gefälschte Mails missbrauchen. Zwei Einträge genügen: „v=spf1 -all“ als SPF-Eintrag und „v=DMARC1; p=reject;“ unter _dmarc. Damit sagen Sie allen Empfängern: Von dieser Domain kommen keine Mails, alles mit diesem Absender ist gefälscht.' ),
						array( 'Wie lange dauert die Umstellung?', 'Die Einträge selbst sind schnell gesetzt. Die schrittweise Umstellung auf eine strenge DMARC-Regel dauert meist einige Wochen, weil man zuerst die Berichte abwartet und alle Dienste erfasst, die in Ihrem Namen senden. Danach läuft der Schutz von selbst – nur neue Dienste müssen dazukommen.' ),
					)
				),
			)
		),
		meit_c_tools_section( array( 'website-check', 'phishing-test', 'it-sicherheitscheck' ) )
	),
);
