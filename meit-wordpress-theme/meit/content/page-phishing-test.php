<?php
/**
 * Neue Seite: Phishing-Test (Quiz mit nachgebauten Mails und SMS).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_contact = meit_c_url( 'contact' );

return array(
	'title'   => 'Phishing-Test',
	'excerpt' => 'Kostenloser Phishing-Test: neun typische Mails und SMS. Echt oder Falle? Mit Auflösung, markierten Warnzeichen und fünf Regeln, die vor den meisten Betrugsversuchen schützen.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Selbsttest · 3 Minuten',
		'_meit_hero_title' => 'Phishing-Test: <em>Erkennen Sie die Falle?</em>',
		'_meit_hero_lead'  => 'Neun Nachrichten, wie sie jeden Tag in Postfächern landen, im Betrieb und zuhause. Entscheiden Sie: echt oder Phishing? Danach sehen Sie genau, woran man es erkennt.',
		'_meit_cta1_text'  => 'Test starten',
		'_meit_cta1_url'   => '#test',
		'_meit_seo_title'  => 'Phishing-Test: Erkennen Sie gefälschte Mails? | ME-IT Hallein',
		'_meit_meta_desc'  => 'Kostenloser Phishing-Test mit 9 typischen Mails und SMS: echt oder Falle? Mit Auflösung, Warnzeichen und 5 Regeln gegen Betrug. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Der <strong>Phishing-Test</strong> von ME-IT zeigt neun nachgebaute E-Mails und SMS, wie sie Betriebe und Privatpersonen in Österreich täglich bekommen: gefälschte Microsoft-Warnungen, die Chef-Masche, Paket-SMS, falsche FinanzOnline-Rückerstattungen und geänderte Bankdaten, dazwischen echte Nachrichten. Bei jeder entscheiden Sie, ob sie echt ist oder eine Falle. Danach werden die Warnzeichen direkt in der Nachricht markiert und erklärt. Der Test dauert rund drei Minuten, es wird nichts gespeichert.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/phishing-test', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'test'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Weil ein Klick reicht, setzen wir bei Ihrem Team an', 'Viele Angriffe auf kleine Betriebe beginnen mit einer Nachricht, die jemand öffnet. Technik fängt vieles ab, aber das letzte Wort hat der Mensch vor dem Bildschirm.' ),
				meit_b_grid(
					array(
						meit_b_card( 'graduation', 'Awareness-Schulung', array( 'Wir erklären echte Maschen aus dem Alltag verständlich, ohne Fachchinesisch und ohne erhobenen Zeigefinger. Abgestimmt auf Ihren Betrieb und die Programme, die Ihr Team täglich nutzt.' ) ),
						meit_b_card( 'mail', 'E-Mail-Schutz, der vorher filtert', array( 'Ein guter Spamfilter, geprüfte Absender und ein Warnhinweis bei Mails von außen sortieren viele Fallen aus, bevor sie jemand zu sehen bekommt.' ) ),
						meit_b_card( 'key', 'Zwei-Faktor-Anmeldung', array( 'Landet ein Passwort doch auf einer gefälschten Seite, kommen Angreifer ohne den zweiten Faktor meist trotzdem nicht ins Konto. Bei Microsoft 365 ist das schnell eingerichtet.' ) ),
					)
				),
				meit_b_buttons(
					array(
						array( 'Schulung anfragen', $meit_contact ),
						array( 'Firewall & IT-Security', meit_c_url( 'securepoint-firewall-it-security' ), 'outline' ),
					)
				),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zum Phishing-Test', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Sind das echte Phishing-Mails?', 'Die Nachrichten sind nachgebaut, folgen aber genau den Maschen, die derzeit im Umlauf sind. Namen, Firmen und Adressen sind erfunden oder zeigen, wie Betrüger bekannte Absender wie Microsoft oder FinanzOnline nachahmen. Die Links im Test sind nicht anklickbar.' ),
						array( 'Woran erkenne ich Phishing am schnellsten?', 'Drei Blicke genügen meist: Wer ist der Absender wirklich (also der Teil nach dem @)? Wohin führt der Link, wenn Sie mit der Maus darauf zeigen? Und will die Nachricht, dass Sie schnell etwas tun: zahlen, klicken, sich anmelden? Zeitdruck ist das stärkste Warnzeichen.' ),
						array( 'Ich habe auf einen Phishing-Link geklickt. Was jetzt?', 'Ruhe bewahren und rasch handeln: Haben Sie ein Passwort eingegeben, ändern Sie es sofort. Das gilt auch überall dort, wo Sie dasselbe verwenden. Bei Bank- oder Kartendaten die Bank anrufen und sperren lassen. Im Betrieb sofort die IT verständigen. Alle Schritte zum Abhaken stehen auf unserer Seite <a href="' . meit_c_url( 'it-notfall' ) . '">IT-Notfall</a>.' ),
						array( 'Wo melde ich Phishing in Österreich?', 'Ist Geld überwiesen worden oder sind Daten abgeflossen, erstatten Sie Anzeige bei der Polizei; die Meldestelle des Bundeskriminalamts erreichen Sie unter against-cybercrime@bmi.gv.at. Sind im Betrieb personenbezogene Daten betroffen, kann eine Meldung an die Datenschutzbehörde nötig sein, unverzüglich und möglichst binnen 72 Stunden. Phishing-Nachrichten ohne Schaden können Sie der Watchlist Internet melden, damit andere gewarnt werden.' ),
						array( 'Hilft ein Virenschutz gegen Phishing?', 'Nur teilweise. Viele Phishing-Mails enthalten gar keine Schadsoftware, sondern nur einen Link zu einer gefälschten Anmeldeseite. Dagegen helfen ein guter E-Mail-Filter, die Zwei-Faktor-Anmeldung und ein geschultes Auge.' ),
					)
				),
			),
			'mist'
		),
		meit_c_tools_section( array( 'passwort-check', 'it-sicherheitscheck', 'it-lexikon' ) )
	),
);
