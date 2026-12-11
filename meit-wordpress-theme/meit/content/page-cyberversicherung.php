<?php
/**
 * Neue Seite: Cyberversicherung – Fragebogen vorbereiten, Lücken schließen, Kontakt auf Nachfrage.
 *
 * Fakten und Quellen (Stand Dezember 2026):
 * - Bausteine einer Cyberversicherung (Cyber-Haftpflicht, Eigenschäden, Betriebsunterbrechung,
 *   Cyber-Erpressung, Cyber-Crime und Social Engineering), Risikofragen im Antrag und der Satz
 *   „Die Versicherung ergänzt Ihren IT-Dienstleister, ersetzt ihn aber nicht“: WKO, Bundesinnung der
 *   Mechatroniker, Rahmenvereinbarung Cyberversicherung (ein Beispiel, nicht der ganze Markt).
 * - Anzeigepflicht bei Vertragsabschluss (§ 16 Abs. 1 VersVG), ausdrücklich und schriftlich erfragte
 *   Umstände gelten im Zweifel als erheblich (§ 16 Abs. 1), Rücktritt bei Verletzung (§ 16 Abs. 2,
 *   § 17 Abs. 1), kein Rücktritt ohne Verschulden oder bei Kenntnis des Versicherers (§ 16 Abs. 3,
 *   § 17 Abs. 2), Rücktritt nur binnen eines Monats ab Kenntnis (§ 20 Abs. 1), Leistung bleibt nach
 *   Schadenfall, wenn der Umstand keinen Einfluss hatte (§ 21): RIS, VersVG.
 * - 72 Stunden (Art. 33 DSGVO): Datenschutzbehörde, Tätigkeitsbericht 2025.
 * - 40 Prozent der Angriffe über ineffektives Patch-Management: KPMG Cybersecurity-Studie 2026.
 * - ME-IT nennt auf Nachfrage nur einen Kontakt, gibt keine Kundendaten weiter und vermittelt nicht.
 *   WKO: Tippgeber sind keine Versicherungsvermittler, dürfen nur allgemeine Kontaktdaten weiterleiten
 *   und brauchen dafür die freie Gewerbeberechtigung „Tippgeber“ (siehe README).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_sources = array(
	array( 'WKO, Bundesinnung der Mechatroniker: Cyberversicherung für Mechatroniker:innen (Rahmenvereinbarung mit Bausteinen und Risikofragen)', 'https://www.wko.at/gewerbe-handwerk/mechatroniker/cyberversicherung' ),
	array( 'RIS: Versicherungsvertragsgesetz (VersVG), §§ 16, 17, 20 und 21 – Anzeigepflicht und Rücktritt', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10001979' ),
	array( 'WKO: Gewerbeumfang Tippgeber im Bereich der Versicherungsagenten', 'https://www.wko.at/handel/versicherungsagenten/tippgeber' ),
	array( 'Österreichische Datenschutzbehörde: Tätigkeitsbericht 2025 (Meldung binnen 72 Stunden nach Art. 33 DSGVO)', 'https://dsb.gv.at/sites/site0344/media/downloads/taetigkeitsbericht_2025_v4.pdf' ),
	array( 'KPMG Österreich: Cybersecurity-Studie 2026', 'https://kpmg.com/at/de/media/press-releases/2026/kpmg-cybersecurity-studie-2026.html' ),
);
$meit_source_items = array();
foreach ( $meit_sources as $meit_s ) {
	$meit_source_items[] = $meit_s[0] . ': <a href="' . esc_attr( $meit_s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $meit_s[1] ) ) . '</a>';
}

return array(
	'title'   => 'Cyberversicherung',
	'excerpt' => 'Was fragt die Versicherung vor einer Cyberversicherung? Kostenloser Check mit zwölf typischen Fragen, Auswertung und Hilfe beim Schließen der Lücken. Und: Wir kennen eine gute Cyberversicherung. Fragen Sie nach.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Cyberversicherung · Vorbereitung',
		'_meit_hero_title' => 'Cyberversicherung: <em>Bereit für den Fragebogen?</em>',
		'_meit_hero_lead'  => 'Vor dem Abschluss will die Versicherung wissen, wie gut Ihre IT geschützt ist. Unser Check zeigt in drei Minuten, wo Sie heute ehrlich mit „Ja“ antworten können und was Sie vorher klären sollten.',
		'_meit_cta1_text'  => 'Check starten',
		'_meit_cta1_url'   => '#check',
		'_meit_cta2_text'  => 'Versicherungs-Kontakt erfragen',
		'_meit_cta2_url'   => '#kontakt-versicherung',
		'_meit_seo_title'  => 'Cyberversicherung: Fragebogen-Check kostenlos | ME-IT',
		'_meit_meta_desc'  => 'Was fragt die Versicherung vor einer Cyberversicherung? Kostenloser Check mit 12 typischen Fragen, Auswertung und Hilfe bei den Lücken. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Eine <strong>Cyberversicherung</strong> übernimmt je nach Vertrag Kosten nach einem Cyberangriff, etwa für IT-Forensik und Datenwiederherstellung, den Ausfall während einer Betriebsunterbrechung oder Ansprüche Dritter nach einer Datenschutzverletzung. Vor dem Abschluss stellt der Versicherer <strong>Risikofragen</strong> zur IT-Sicherheit, etwa zu Zwei-Faktor-Anmeldung, Datensicherung und Updates. Diese Fragen müssen Sie <strong>wahrheitsgemäß</strong> beantworten, sonst kann der Versicherer vom Vertrag zurücktreten (§§ 16 und 17 VersVG). Unser kostenloser Check zeigt in drei Minuten, welche Punkte Sie vorher klären sollten. Und: Wir kennen eine gute Cyberversicherung. Fragen Sie nach, wir nennen Ihnen den Kontakt.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/cyber-check', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_c_scene_section( 'cyber' ),
		meit_b_section(
			array(
				meit_b_head( '', 'Die typischen Bausteine einer Cyberversicherung', 'Welche Bausteine ein Vertrag enthält und bis zu welcher Summe, unterscheidet sich von Versicherer zu Versicherer. Diese Bereiche nennt zum Beispiel die Rahmenvereinbarung, die die Wirtschaftskammer für die Bundesinnung der Mechatroniker anbietet.' ),
				meit_b_grid(
					array(
						meit_b_card( 'search', 'Eigenschäden', array( 'Kosten, die Ihnen selbst entstehen: IT-Forensik, Wiederherstellung der Daten, Rechtsberatung, Krisenkommunikation und die Benachrichtigung Betroffener.' ) ),
						meit_b_card( 'clock', 'Betriebsunterbrechung', array( 'Ertragsausfall und Mehrkosten, solange nach einem Angriff die Arbeit stillsteht.' ) ),
						meit_b_card( 'users', 'Cyber-Haftpflicht', array( 'Ansprüche Dritter nach einer Datenschutzverletzung oder einem IT-Sicherheitsvorfall, je nach Vertrag auch Vertragsstrafen.' ) ),
						meit_b_card( 'lock', 'Cyber-Erpressung', array( 'Hilfe, wenn Angreifer Daten verschlüsseln oder mit Veröffentlichung drohen. Was genau übernommen wird, regelt der Vertrag.' ) ),
						meit_b_card( 'hook', 'Cyber-Crime & Social Engineering', array( 'Schäden durch Betrug, etwa nach gefälschten Zahlungsaufforderungen oder einer angeblichen Mail vom Chef.' ) ),
					),
					'15rem'
				),
				meit_b_tip( 'Eine Cyberversicherung zahlt nach dem Schaden. Verhindern muss ihn Ihre IT. Die Wirtschaftskammer bringt es auf den Punkt: Die Versicherung ergänzt Ihren IT-Dienstleister, ersetzt ihn aber nicht. Am besten haben Sie beides.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Warum ehrliche Antworten so wichtig sind', 'Der Fragebogen ist kein Formular zum Durchklicken. Er ist Grundlage des Vertrags.' ),
				meit_b_text(
					array(
						meit_b_p( 'Bei Vertragsabschluss müssen Sie dem Versicherer alle Ihnen bekannten Umstände mitteilen, die für die Übernahme des Risikos erheblich sind. Fragt er ausdrücklich und schriftlich nach einem Punkt, gilt dieser im Zweifel als erheblich (<strong>§ 16 Abs. 1 VersVG</strong>). Bei einer Cyberversicherung sind das genau die Fragen nach Zwei-Faktor-Anmeldung, Backup und Updates.' ),
						meit_b_p( 'Wird ein erheblicher Umstand verschwiegen oder falsch angegeben, kann der Versicherer vom Vertrag <strong>zurücktreten</strong> (§ 16 Abs. 2 und § 17 Abs. 1 VersVG). Das muss er binnen eines Monats tun, nachdem er davon erfahren hat (§ 20 Abs. 1). Ausgeschlossen ist der Rücktritt, wenn Sie kein Verschulden trifft oder der Versicherer den Umstand ohnehin kannte (§ 16 Abs. 3, § 17 Abs. 2). Tritt er erst nach einem Schaden zurück, muss er trotzdem zahlen, wenn der falsch angegebene Umstand keinen Einfluss auf den Schaden hatte (§ 21). Im schlimmsten Fall fehlt der Schutz aber genau dann, wenn Sie ihn brauchen.' ),
						meit_b_p( 'Deshalb gibt es in unserem Check die Antwort <strong>„Weiß nicht“</strong>. Wer bei einer Frage unsicher ist, sollte das vor dem Antrag klären, statt zu raten. Genau dabei helfen wir: Wir sehen nach, was eingerichtet ist, schließen Lücken und halten fest, was Sie im Fragebogen angeben können.' ),
						meit_b_p( 'Achten Sie im Vertrag außerdem auf Pflichten während der Laufzeit, etwa zu Datensicherung oder Updates, und darauf, dass Ihre IT sie auch dauerhaft erfüllt. Diese Hinweise ersetzen keine Rechts- oder Versicherungsberatung.', 'meit-cite' ),
					)
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Was im Fragebogen oft „Nein“ heißt und wie wir es ändern', 'Sechs Punkte, nach denen Versicherer häufig fragen. Alle richten wir ein und betreuen sie laufend.' ),
				meit_b_grid(
					array(
						meit_b_card( 'key', 'Zwei-Faktor-Anmeldung', array( 'Für E-Mail, Microsoft 365, Fernzugänge und Admin-Konten. Ein gestohlenes Passwort allein reicht dann nicht mehr.' ), 'Microsoft 365 absichern', meit_c_url( 'windows-server-office-365' ) ),
						meit_b_card( 'backup', 'Backup mit Löschschutz', array( 'Täglich und automatisch, eine Kopie außer Haus und gegen Löschen geschützt. Die Wiederherstellung wird getestet.' ), 'Zur Datensicherung', meit_c_url( 'cloud-backup-disaster-recovery' ) ),
						meit_b_card( 'radar', 'EDR auf allen Geräten', array( 'Moderner Endpunktschutz erkennt Angriffe am Verhalten. Auf Wunsch mit Analysten, die rund um die Uhr reagieren.' ), 'Zu EDR, MDR & SOC', meit_c_url( 'edr-mdr-soc' ) ),
						meit_b_card( 'shield', 'Firewall und Updates', array( 'Eine gewartete Firewall am Übergang ins Internet und Sicherheitsupdates, die zentral und zeitnah eingespielt werden.' ), 'Zu Firewall & IT-Security', meit_c_url( 'securepoint-firewall-it-security' ) ),
						meit_b_card( 'hook', 'Schulung gegen Phishing', array( 'Kurz, regelmäßig und mit Beispielen aus Ihrem Alltag. Zum Einstieg eignet sich unser Phishing-Test fürs ganze Team.' ), 'Phishing-Test starten', meit_c_url( 'phishing-test' ) ),
						meit_b_card( 'alert', 'Notfallplan', array( 'Wer tut was, wen rufen Sie an, welche Meldefristen laufen? Ein kurzer Plan spart im Ernstfall die wichtigsten Stunden.' ), 'Zum IT-Notfall', meit_c_url( 'it-notfall' ) ),
					),
					'16rem'
				),
			)
		),
		// Kontakt auf Nachfrage (Tippgeber): ruhige, gut lesbare Box statt Scroll-Effekt – hier zählt jedes Wort.
		meit_b_section(
			array(
				meit_b_group(
					array(
						meit_b_columns(
							array(
								array(
									array(
										meit_b_h( 'Wir kennen eine <em>gute Cyberversicherung</em>.', 2, 'meit-ask__title' ),
										meit_b_p( 'Sie möchten Ihren Betrieb gegen Cyberschäden absichern? Auf Wunsch nennen wir Ihnen den Kontakt zu einer Cyberversicherung, die wir für gut halten.', 'meit-ask__lead' ),
										meit_b_buttons(
											array(
												array( 'Kontakt erfragen', meit_c_url( 'contact' ) . '?thema=security' ),
												array( '+43 6245 21911', 'tel:+43624521911', 'outline' ),
											),
											'',
											''
										),
									),
									'55%',
								),
								array(
									array(
										meit_b_p( 'So läuft es ab', 'meit-ask__label' ),
										meit_b_list(
											array(
												'<strong>Sie fragen bei uns nach</strong>, über die Anfrage oder am Telefon.',
												'<strong>Wir nennen Ihnen den Kontakt.</strong> Von Ihnen geben wir dabei nichts weiter.',
												'<strong>Angebot, Beratung und Vertrag</strong> laufen direkt über die Versicherung.',
												'<strong>Wir machen Ihre IT bereit</strong>, damit Sie den Fragebogen ehrlich beantworten können.',
											),
											'meit-ask__steps',
											true
										),
									),
									'45%',
								),
							),
							'meit-ask__cols',
							'',
							'center'
						),
						meit_b_p( 'ME-IT ist IT-Dienstleister, kein Versicherungsvermittler: Wir vermitteln keine Versicherungen, beraten nicht zu Tarifen und geben keine Daten von Ihnen an Versicherungen weiter.', 'meit-ask__note' ),
					),
					array(
						'align'  => 'wide',
						'layout' => 'flow',
						'class'  => 'meit-ask meit-icon-umbrella',
					)
				),
			),
			'mist',
			'',
			'kontakt-versicherung'
		),
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zur Cyberversicherung', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was ist eine Cyberversicherung?', 'Eine Versicherung für Schäden durch Cyberangriffe und IT-Sicherheitsvorfälle. Je nach Vertrag übernimmt sie Kosten, die Ihnen selbst entstehen (zum Beispiel IT-Forensik und Datenwiederherstellung), den Ertragsausfall während einer Betriebsunterbrechung und Ansprüche Dritter nach einer Datenschutzverletzung. Viele Verträge bieten außerdem Hilfe im Ernstfall, etwa bei Krisenkommunikation und Rechtsfragen.' ),
						array( 'Welche Fragen stellt der Versicherer vor dem Abschluss?', 'Das ist von Versicherer zu Versicherer verschieden. Häufig gefragt wird nach Zwei-Faktor-Anmeldung für E-Mail und Fernzugänge, nach täglichen Backups mit einer Kopie offline oder mit Löschschutz, nach zeitnahen Updates, Virenschutz oder EDR auf allen Geräten, Schulungen der Mitarbeitenden und einem Notfallplan. Unser Check stellt zwölf solche Fragen als Vorbereitung.' ),
						array( 'Was passiert, wenn ich im Fragebogen falsch antworte?', 'Bei Vertragsabschluss müssen Sie alle Ihnen bekannten erheblichen Umstände angeben. Was der Versicherer ausdrücklich und schriftlich fragt, gilt im Zweifel als erheblich (§ 16 Abs. 1 VersVG). Wird ein solcher Umstand verschwiegen oder falsch angegeben, kann der Versicherer vom Vertrag zurücktreten (§ 16 Abs. 2, § 17 Abs. 1 VersVG), außer Sie trifft kein Verschulden (§ 16 Abs. 3, § 17 Abs. 2). Darum: lieber vorher klären als raten. Das ist keine Rechtsberatung. Im Einzelfall hilft Ihre Versicherung oder eine Rechtsberatung weiter.' ),
						array( 'Ersetzt eine Cyberversicherung die IT-Sicherheit?', 'Nein. Die Versicherung zahlt nach einem Schaden, sie verhindert ihn nicht. Die Wirtschaftskammer formuliert es so: Die Versicherung ergänzt Ihren IT-Dienstleister, ersetzt ihn aber nicht.' ),
						array( 'Vermittelt ME-IT Versicherungen?', 'Nein. Wir sind IT-Dienstleister, keine Versicherungsvermittler. Auf Ihren Wunsch nennen wir Ihnen den Kontakt zu einer Cyberversicherung, die wir für gut halten. Angebot, Beratung und Vertrag laufen direkt zwischen Ihnen und der Versicherung. Wir sorgen dafür, dass Ihre IT die Fragen im Antrag ehrlich mit „Ja“ beantworten kann.' ),
						array( 'Hilft mir ME-IT beim Ausfüllen des Fragebogens?', 'Wir helfen bei den technischen Fragen: Wir sehen nach, was in Ihrer IT eingerichtet ist, schließen Lücken und geben Ihnen schriftlich, was umgesetzt ist. Die Angaben im Antrag machen Sie selbst, damit sie stimmen und Sie sie belegen können.' ),
						array( 'Werden meine Antworten im Check gespeichert?', 'Nein. Der Check läuft vollständig in Ihrem Browser, an uns wird nichts übertragen. Nur wenn Sie „Im Profil merken“ wählen, bleibt das Ergebnis im Sicherheitsprofil (ebenfalls nur in Ihrem Browser).' ),
					)
				),
			)
		),
		meit_b_section(
			meit_b_text(
				array(
					meit_b_h( 'Quellen zum Nachlesen', 3 ),
					meit_b_list( $meit_source_items, 'meit-sources', true ),
					meit_b_p( 'Stand: Dezember 2026. Die Hinweise sind allgemein gehalten und ersetzen keine Rechts- oder Versicherungsberatung.', 'meit-cite' ),
				)
			),
			'',
			'',
			'quellen'
		),
		meit_c_tools_row( 'backup,check,phish', 'Vor dem Antrag: Ihre IT selbst prüfen', 'mist' ),
		meit_c_related( array( 'edr-mdr-soc', 'cloud-backup-disaster-recovery', 'it-risikoanalyse-fuer-unternehmen' ) )
	),
);
