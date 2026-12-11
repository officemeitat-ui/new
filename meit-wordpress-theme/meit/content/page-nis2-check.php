<?php
/**
 * Neue Seite: NIS2-Check – fällt mein Betrieb unter das NISG 2026?
 *
 * Alle Angaben aus dem Gesetzestext (NISG 2026, BGBl. I Nr. 94/2025), den Seiten des Bundesamts für
 * Cybersicherheit (Registrierungsfrist, Meldewege, CSIRTs) und den Informationen der WKO,
 * Stand Dezember 2026. Bei Gesetzes- oder Verordnungsänderungen bitte Fristen und Beträge prüfen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_sources = array(
	1 => array( 'Netz- und Informationssystemsicherheitsgesetz 2026 (NISG 2026), BGBl. I Nr. 94/2025, Rechtsinformationssystem des Bundes', 'https://www.ris.bka.gv.at/eli/bgbl/i/2025/94/P0/NOR40277627' ),
	2 => array( 'Wirtschaftskammer Österreich: NISG 2026 – neue Pflichten zur Cybersicherheit für Unternehmen', 'https://www.wko.at/it-sicherheit/nis2-uebersicht' ),
	3 => array( 'Wirtschaftskammer Österreich: Fragen und Antworten zum NISG 2026 (erarbeitet mit der NIS-Behörde im BMI)', 'https://www.wko.at/it-sicherheit/nis-faq' ),
	4 => array( 'Wirtschaftskammer Österreich: NISG 2026 im Gesundheitswesen', 'https://www.wko.at/tourismus-freizeitwirtschaft/gesundheitsbetriebe/nisg-2026' ),
	5 => array( 'Richtlinie (EU) 2022/2555 (NIS-2-Richtlinie)', 'https://eur-lex.europa.eu/legal-content/DE/TXT/?uri=CELEX:32022L2555' ),
	6 => array( 'Bundesamt für Cybersicherheit: Registrierung (Frist für die Erstregistrierung)', 'https://www.bundesamt-cybersicherheit.gv.at/303/registrierung.html' ),
	7 => array( 'Bundesamt für Cybersicherheit: Meldepflicht und Fristen', 'https://www.bundesamt-cybersicherheit.gv.at/303/meldepflicht-und-fristen.html' ),
	8 => array( 'Bundesamt für Cybersicherheit: Computer-Notfallteams (CSIRTs)', 'https://www.bundesamt-cybersicherheit.gv.at/204/start.html' ),
);
$meit_src = function ( $n ) {
	return '<sup class="meit-ref"><a href="#quellen">[' . (int) $n . ']</a></sup>';
};
$meit_source_items = array();
foreach ( $meit_sources as $meit_s ) {
	$meit_source_items[] = $meit_s[0] . ': <a href="' . esc_attr( $meit_s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $meit_s[1] ) ) . '</a>';
}

return array(
	'title'   => 'NIS2-Check',
	'excerpt' => 'NIS2-Check für Österreich: Fällt Ihr Betrieb unter das NISG 2026? Branche und Größe angeben und Einstufung, Fristen und Pflichten sehen: kostenlos, ohne Anmeldung, nur im Browser.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'NISG 2026 · Selbsttest',
		'_meit_hero_title' => 'NIS2-Check: <em>Betrifft das neue Gesetz Ihren Betrieb?</em>',
		'_meit_hero_lead'  => 'Seit 1. Oktober 2026 gilt in Österreich das NISG 2026. Laut WKO müssen rund 4.000 Unternehmen und Einrichtungen strengere Sicherheitsregeln einhalten und sich registrieren. In zwei Minuten wissen Sie, ob Ihr Betrieb dazugehört und was jetzt zu tun ist.',
		'_meit_cta1_text'  => 'Check starten',
		'_meit_cta1_url'   => '#check',
		'_meit_seo_title'  => 'NIS2-Check: Fällt mein Betrieb unter das NISG 2026? | ME-IT',
		'_meit_meta_desc'  => 'Betrifft NIS2 Ihren Betrieb? Kostenloser Check nach NISG 2026: Einstufung, Registrierung, Fristen, Pflichten und Meldewege samt Quellen. Von ME-IT aus Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Das <strong>NISG 2026</strong> setzt die EU-Richtlinie NIS2 in Österreich um und gilt seit 1. Oktober 2026. Betroffen sind mittlere und große Betriebe aus 18 Sektoren (etwa Energie, Verkehr, Gesundheit, digitale Infrastruktur, IT-Dienstleistungen, Lebensmittel, Chemie und Teile der Industrie) sowie einige Anbieter unabhängig von ihrer Größe. Sie müssen sich registrieren (' . meit_b_wechsel( '2027-01-04', 'laut Bundesamt für Cybersicherheit spätestens bis 4. Jänner 2027', 'die Frist endete am 4. Jänner 2027' ) . '), zehn Mindestmaßnahmen umsetzen und erhebliche Sicherheitsvorfälle binnen 24 Stunden melden. Der NIS2-Check zeigt in drei Schritten, ob und wie Ihr Betrieb eingestuft wird.' )
		),

		// Der Check.
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/nis2-check', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),

		// Das Wichtigste in Zahlen.
		meit_b_section(
			array(
				meit_b_head( '', 'Das NISG 2026 in vier Zahlen' ),
				meit_b_stats(
					array(
						array( '18', 'Sektoren, in denen das Gesetz gilt, von Energie bis Forschung' ),
						array( '50', 'Mitarbeitende: ab hier gilt ein Betrieb als mittleres Unternehmen (oder über Umsatz und Bilanzsumme)' ),
						array( '24 h', 'für die Frühwarnung nach einem erheblichen Sicherheitsvorfall' ),
						array( '10', 'Mindestmaßnahmen von der Risikoanalyse bis zur Zwei-Faktor-Anmeldung' ),
					),
					'12rem'
				),
			)
		),

		// Was ist das NISG 2026?
		meit_b_section(
			array(
				meit_b_head( '', 'Was ist das NISG 2026?' ),
				meit_b_text(
					array(
						meit_b_p( 'Mit der Richtlinie (EU) 2022/2555, kurz NIS2, hat die EU die Regeln für die Cybersicherheit wichtiger Unternehmen und Einrichtungen deutlich verschärft und auf viele neue Branchen ausgeweitet.' . $meit_src( 5 ) . ' Österreich setzt sie mit dem Netz- und Informationssystemsicherheitsgesetz 2026 um: Es wurde am 23. Dezember 2025 im Bundesgesetzblatt veröffentlicht (BGBl. I Nr. 94/2025), gilt seit 1. Oktober 2026 und hat das bisherige NISG 2018 abgelöst.' . $meit_src( 1 ) ),
						meit_b_p( 'Zuständig ist das neu geschaffene Bundesamt für Cybersicherheit, die Cybersicherheitsbehörde. Bei ihr registrieren sich betroffene Betriebe, und sie überwacht die Einhaltung. Sicherheitsvorfälle gehen an ein Computer-Notfallteam (CSIRT).' . $meit_src( 1 ) . ' Seit 1. Oktober 2026 sind das das GovCERT für die öffentliche Verwaltung, das HealthCERT für das Gesundheitswesen und das nationale CSIRT für alle anderen.' . $meit_src( 8 ) ),
						meit_b_p( 'Das Gesetz kennt zwei Gruppen: <strong>wesentliche</strong> und <strong>wichtige Einrichtungen</strong>. Beide müssen dieselben Sicherheitsmaßnahmen umsetzen. Der Unterschied liegt in der Aufsicht und im Strafrahmen: Wesentliche Einrichtungen kann die Behörde auch ohne Anlass prüfen lassen, wichtige nur bei begründeten Hinweisen auf Versäumnisse.' . $meit_src( 2 ) ),
					)
				),
			)
		),

		// Wer betroffen ist.
		meit_b_section(
			array(
				meit_b_head( '', 'Wer betroffen ist', 'Zwei Dinge müssen zusammenkommen: Ihr Betrieb ist in einem der 18 Sektoren tätig und mindestens mittelgroß. Für einige Anbieter gilt das Gesetz unabhängig von der Größe.' ),
				meit_b_grid(
					array(
						meit_b_card(
							'zap',
							'Hohe Kritikalität (Anlage 1)',
							array(
								'Energie · Verkehr · Bankwesen · Finanzmarktinfrastrukturen · Gesundheitswesen · Trinkwasser · Abwasser · Digitale Infrastruktur · Verwaltung von IKT-Diensten für Unternehmen · Öffentliche Verwaltung · Weltraum',
								'<strong>Groß:</strong> wesentliche Einrichtung. <strong>Mittel:</strong> wichtige Einrichtung.',
							)
						),
						meit_b_card(
							'layers',
							'Sonstige kritische Sektoren (Anlage 2)',
							array(
								'Post- und Kurierdienste · Abfallbewirtschaftung · Chemie · Lebensmittel · Herstellung von Waren (u. a. Medizinprodukte, Elektronik, elektrische Ausrüstung, Maschinenbau, Fahrzeuge) · Anbieter digitaler Dienste · Forschung',
								'<strong>Groß oder mittel:</strong> wichtige Einrichtung.',
							)
						),
						meit_b_card(
							'shield-alert',
							'Unabhängig von der Größe',
							array(
								'Qualifizierte Vertrauensdiensteanbieter, DNS-Diensteanbieter und Namenregister von Top-Level-Domains sind immer wesentliche Einrichtungen. Anbieter öffentlicher Kommunikationsnetze und -⁠dienste sowie Vertrauensdiensteanbieter fallen auch als Kleinbetrieb darunter.',
								'Dazu kommen Betriebe, die die Behörde per Bescheid einstuft, und kritische Einrichtungen nach der EU-Richtlinie 2022/2557.',
							)
						),
					),
					'17rem'
				),
				meit_b_text(
					array(
						meit_b_p( '<strong>Mittleres Unternehmen</strong> heißt: ab 50 Mitarbeitenden oder bei mehr als 10 Mio. € Jahresumsatz <em>und</em> mehr als 10 Mio. € Bilanzsumme. <strong>Groß</strong> ist ein Betrieb ab 250 Mitarbeitenden oder mit mehr als 50 Mio. € Umsatz <em>und</em> mehr als 43 Mio. € Bilanzsumme.' . $meit_src( 1 ) . ' Gezählt wird nach dem letzten Jahresabschluss; Lehrlinge und Zeiten in Karenz zählen nicht mit. Eine Über- oder Unterschreitung wirkt laut WKO erst, wenn sie zwei Geschäftsjahre in Folge anhält.' . $meit_src( 3 ) ),
						meit_b_p( 'Bei Unternehmensgruppen werden verbundene Unternehmen (über 50 % Beteiligung) voll und Partnerunternehmen (25 bis 50 %) anteilig hinzugerechnet, außer die eigene IT ist organisatorisch, technisch und operativ unabhängig. Geprüft wird trotzdem jede Gesellschaft für sich; im Konzern können also einzelne Firmen betroffen sein und andere nicht.' . $meit_src( 2 ) ),
					)
				),
			),
			'mist'
		),

		// Pflichten.
		meit_b_section(
			array(
				meit_b_head( '', 'Was betroffene Betriebe jetzt tun müssen', 'Die Reihenfolge, in der wir es angehen würden: vom ersten Check bis zur Selbstdeklaration.' ),
				meit_b_steps(
					array(
						array( 'Betroffenheit klären', 'Ob Ihr Betrieb darunter fällt, müssen Sie selbst prüfen.' . $meit_src( 3 ) . ' Per Bescheid einstufen kann die Behörde einen Betrieb nur in Sonderfällen.' . $meit_src( 1 ) . ' Der Check oben ist der erste Schritt, bei Gruppen oder Grenzfällen lohnt der Blick ins Detail.' ),
						array( 'Registrieren', 'Über das Unternehmensserviceportal (USP)' . meit_b_wechsel( '2027-01-04', ', laut Bundesamt für Cybersicherheit spätestens bis 4. Jänner 2027.' . $meit_src( 6 ), '. Die Frist ist am 4. Jänner 2027 abgelaufen.' . $meit_src( 6 ) . ' Wer betroffen und noch nicht registriert ist, sollte das rasch nachholen.' ) . ' Anzugeben sind unter anderem Sektor, Kontaktdaten und eine Kontaktstelle mit Telefonnummer und E-Mail-Adresse.' . $meit_src( 1 ) ),
						array( 'Risiken analysieren, Maßnahmen umsetzen', 'Welche Systeme sind unverzichtbar, was kann ausfallen, wer hat Zugriff? Daraus folgen die zehn Mindestmaßnahmen nach § 32, angemessen zu Risiko und Größe. Die Details regelt die NIS-Verordnung (NISV 2026), die die EU-Durchführungsverordnung 2024/2690 für alle Sektoren anwendbar macht.' . $meit_src( 2 ) ),
						array( 'Geschäftsführung schulen', 'Die Leitung muss an eigenen Cybersicherheits-Schulungen teilnehmen und das nachweisen können. Allgemeine Mitarbeiter-Schulungen reichen dafür nicht; Mitarbeitenden sind regelmäßig Schulungen anzubieten.' . $meit_src( 3 ) ),
						array( 'Meldeweg festlegen', 'Wer erkennt einen erheblichen Vorfall, wer meldet ihn binnen 24 Stunden an das CSIRT, wer informiert betroffene Kunden? Das sollte vor dem Ernstfall feststehen.' ),
						array( 'Selbstdeklaration abgeben', 'Bis Ende September 2027 melden Sie der Behörde, welche Maßnahmen umgesetzt sind, also 12 Monate nach Beginn der Registrierungspflicht.' . $meit_src( 2 ) ),
					),
					'16rem'
				),
			)
		),

		// Die zehn Maßnahmen.
		meit_b_section(
			array(
				meit_b_head( '', 'Was die zehn Mindestmaßnahmen nach § 32 NISG 2026 im Alltag bedeuten' ),
				meit_b_table(
					array( 'Maßnahme laut Gesetz', 'In der Praxis zum Beispiel' ),
					array(
						array( 'a) Risikoanalyse und Sicherheitskonzepte', 'Liste der wichtigen Systeme, Bewertung der Risiken, klare Zuständigkeiten (siehe <a href="' . esc_attr( meit_c_url( 'it-risikoanalyse-fuer-unternehmen' ) ) . '">IT-Risikoanalyse</a>)' ),
						array( 'b) Bewältigung von Sicherheitsvorfällen', 'Angriffe erkennen und eindämmen, etwa mit <a href="' . esc_attr( meit_c_url( 'edr-mdr-soc' ) ) . '">EDR und Überwachung rund um die Uhr</a>' ),
						array( 'c) Aufrechterhaltung des Betriebs', '<a href="' . esc_attr( meit_c_url( 'cloud-backup-disaster-recovery' ) ) . '">Backup und Wiederherstellung</a>, Notfall- und Krisenplan' ),
						array( 'd) Sicherheit der Lieferkette', 'Anforderungen an IT-Dienstleister und Lieferanten festlegen und prüfen' ),
						array( 'e) Sicherheit bei Kauf, Entwicklung und Wartung', 'Updates zeitnah einspielen, Schwachstellen erkennen und beheben' ),
						array( 'f) Wirksamkeit bewerten', 'Regelmäßig prüfen, ob die Maßnahmen greifen, etwa mit Wiederherstellungstests' ),
						array( 'g) Cyberhygiene und Schulungen', 'Grundregeln für alle, Schulungen zu Phishing und Betrugsmaschen. Einstieg: <a href="' . esc_attr( meit_c_url( 'phishing-test' ) ) . '">Phishing-Test</a>' ),
						array( 'h) Kryptografie und Verschlüsselung', 'Verschlüsselte Laptops, Datenträger und Verbindungen' ),
						array( 'i) Personal, Zugriffskontrolle, Verwaltung der IT-Werte', 'Persönliche Konten, Adminrechte nur wo nötig, aktuelles Geräte-Inventar' ),
						array( 'j) Mehr-Faktor-Anmeldung und gesicherte Kommunikation', 'Zwei-Faktor-Anmeldung für E-Mail, Microsoft 365 und Fernzugänge; ein Notfall-Kommunikationsweg' ),
					),
					'Wortlaut der Maßnahmen gekürzt nach § 32 Abs. 4 NISG 2026; die Beispiele sind unsere Erläuterung, keine abschließende Liste.'
				),
			),
			'mist'
		),

		// Fristen.
		meit_b_section(
			array(
				meit_b_head( '', 'Fristen und Termine im Überblick' ),
				meit_b_table(
					array( 'Wann', 'Was' ),
					array(
						array( '<strong>1. Oktober 2026</strong>', 'Das NISG 2026 ist in Kraft getreten. Sicherheitsmaßnahmen und Meldepflichten gelten seit diesem Tag.' ),
						array( '<strong>4. Jänner 2027</strong>', meit_b_wechsel( '2027-01-04', 'Die Registrierung muss erfolgt sein. Das Gesetz sieht drei Monate ab Inkrafttreten vor, also grundsätzlich bis 1. Jänner. Weil das ein Feiertag ist, endet die Frist laut Bundesamt für Cybersicherheit spätestens an diesem Tag.', 'Die Registrierung musste erfolgt sein. Das Gesetz sieht drei Monate ab Inkrafttreten vor; laut Bundesamt für Cybersicherheit endete die Frist spätestens an diesem Tag.' ) . ' Wer erst später betroffen ist, hat drei Monate ab Erfüllung der Voraussetzungen.' . $meit_src( 6 ) ),
						array( '<strong>Ende September 2027</strong>', 'Selbstdeklaration: Meldung an die Behörde, welche Maßnahmen umgesetzt sind.' ),
						array( '<strong>Ab 1. Oktober 2028</strong>', 'Die Behörde kann verlangen, dass eine unabhängige Stelle die Umsetzung prüft, bei wichtigen Einrichtungen aber nur bei begründeten Hinweisen.' ),
						array( '<strong>Ab 30. September 2030</strong>', 'Frühester Zeitpunkt, zu dem ein Prüfbericht einer unabhängigen Stelle vorzulegen ist.' ),
					),
					'Termine laut NISG 2026 und WKO, Stand Dezember 2026.'
				),
				meit_b_p( 'Für einen erheblichen Sicherheitsvorfall gilt ein dreistufiger Meldeweg: <strong>Frühwarnung binnen 24 Stunden</strong> und <strong>Meldung mit erster Bewertung binnen 72 Stunden</strong>, jeweils ab Kenntnis des Vorfalls, dann spätestens <strong>einen Monat nach der Meldung ein Abschlussbericht</strong>. Ist der eigene Dienst beeinträchtigt, sind auch die Kunden unverzüglich zu informieren. Sind personenbezogene Daten betroffen, gelten zusätzlich die Meldepflichten der DSGVO.' . $meit_src( 1 ) . $meit_src( 7 ) ),
			)
		),

		// Strafen und Verantwortung.
		meit_b_section(
			array(
				meit_b_head( '', 'Strafen und Verantwortung der Geschäftsführung' ),
				meit_b_grid(
					array(
						meit_b_card( 'shield-alert', 'Wesentliche Einrichtungen', array( 'Bis zu <strong>10 Mio. €</strong> oder <strong>2 %</strong> des weltweiten Vorjahresumsatzes, je nachdem, was höher ist. Etwa wenn Maßnahmen, Schulungen oder Meldungen fehlen.' . $meit_src( 1 ) ) ),
						meit_b_card( 'shield', 'Wichtige Einrichtungen', array( 'Bis zu <strong>7 Mio. €</strong> oder <strong>1,4 %</strong> des weltweiten Vorjahresumsatzes, je nachdem, was höher ist.' . $meit_src( 1 ) ) ),
						meit_b_card( 'file-check', 'Registrierung und Selbstdeklaration', array( 'Wer sich nicht rechtzeitig registriert oder keine Selbstdeklaration abgibt, riskiert bis zu <strong>50.000 €</strong>, im Wiederholungsfall bis zu 100.000 €.' . $meit_src( 2 ) ) ),
						meit_b_card( 'user', 'Geschäftsführung', array( 'Die Leitung muss die Maßnahmen sicherstellen und beaufsichtigen.' . $meit_src( 3 ) . ' Geldstrafen kann die Behörde gegen das Unternehmen verhängen. Dann ist von einer Strafe gegen die Geschäftsführung als verantwortliche Person abzusehen; ganz ausgeschlossen ist sie aber nicht.' . $meit_src( 1 ) . ' Wer sorgfaltswidrig handelt, kann außerdem schadenersatzpflichtig werden.' . $meit_src( 3 ) ) ),
					),
					'15rem'
				),
			),
			'mist'
		),

		// Indirekt betroffen.
		meit_b_section(
			array(
				meit_b_head( '', 'Nicht betroffen? Dann vielleicht über Ihre Kunden', 'Kleine Betriebe fallen in der Regel nicht direkt unter das Gesetz. Spüren werden es viele trotzdem.' ),
				meit_b_text(
					array(
						meit_b_p( 'Betroffene Unternehmen müssen die Sicherheit ihrer Lieferkette beachten, also auch die ihrer unmittelbaren Lieferanten und Dienstleister. Laut WKO werden diese deshalb in der Folge vertraglich zu Sicherheitsmaßnahmen verpflichtet.' . $meit_src( 2 ) . ' Wer etwa ein Spital, einen Energieversorger oder einen Industriebetrieb beliefert oder betreut, sollte mit Fragebögen, neuen Vertragsklauseln und Nachweisen rechnen.' ),
						meit_b_p( 'Und auch das gilt laut WKO: Wer seine IT komplett auslagert, bleibt als betroffene Einrichtung selbst verantwortlich. Sie muss sicherstellen und regelmäßig prüfen, dass der Dienstleister die Vorgaben umsetzt und Vorfälle richtig gemeldet werden.' . $meit_src( 3 ) ),
					)
				),
				meit_b_tip( 'Ob mit oder ohne Registrierungspflicht: Die Maßnahmen aus dem Gesetz sind im Kern das, was jeden Betrieb schützt: ein Backup, das im Ernstfall wirklich funktioniert, Zwei-Faktor-Anmeldung, aktuelle Systeme und ein Plan für den Notfall. Wir setzen das für Betriebe in Hallein, im Tennengau und in Salzburg technisch um und sagen ehrlich, wo es für die rechtliche Einordnung eine Fachberatung braucht.' ),
			)
		),

		// FAQ.
		meit_b_section(
			array(
				meit_b_head( '', 'Häufige Fragen zu NIS2 und dem NISG 2026', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Muss ich selbst prüfen, ob mein Betrieb betroffen ist?', 'Ja. Laut WKO-FAQ, erarbeitet gemeinsam mit der NIS-Behörde im Innenministerium, prüft jede Einrichtung ihre Betroffenheit selbst. Daneben kann die Cybersicherheitsbehörde einen Betrieb in Sonderfällen per Bescheid einstufen, laut Gesetz etwa, wenn er der einzige Anbieter eines unverzichtbaren Dienstes in Österreich ist.' ),
						array( 'Bis wann muss ich mich registrieren?', 'Das Gesetz sieht drei Monate ab dem Inkrafttreten am 1. Oktober 2026 vor. ' . meit_b_wechsel( '2027-01-04', 'Grundsätzlich wäre das der 1. Jänner 2027. Weil das ein Feiertag ist und ein Wochenende folgt, endet die Frist laut Bundesamt für Cybersicherheit spätestens am 4. Jänner 2027.', 'Laut Bundesamt für Cybersicherheit endete die Frist spätestens am 4. Jänner 2027.' ) . ' Sie läuft elektronisch über das Unternehmensserviceportal (USP). Wer erst später die Voraussetzungen erfüllt (etwa weil der Betrieb wächst), hat dafür drei Monate Zeit.' . meit_b_wechsel( '2027-01-04', '', ' Wer betroffen und noch nicht registriert ist, sollte das rasch nachholen.' ) ),
						array( 'Wie werden die Mitarbeitenden gezählt?', 'Nach Jahresarbeitseinheiten laut letztem Jahresabschluss: Vollzeitkräfte zählen voll, Teilzeit und Saisonarbeit anteilig. Mitarbeitende Eigentümer zählen mit, Lehrlinge und Zeiten in Mutterschutz oder Karenz nicht. Ob freie Dienstnehmer zählen, hängt laut WKO vom Einzelfall ab.' ),
						array( 'Fällt meine Arztpraxis oder Ordination unter NIS2?', 'Das Gesundheitswesen ist ein Sektor mit hoher Kritikalität. Laut WKO geht es um Gesundheitsdienstleister, unter anderem Krankenanstalten, Sonderkrankenanstalten, Kuranstalten und selbständige Ambulatorien; die Langzeitpflege ist ausgenommen. Auch hier gelten aber die Größenschwellen: Mit weniger als 50 Mitarbeitenden und höchstens 10 Mio. € Umsatz oder Bilanzsumme fällt ein Betrieb nicht direkt darunter.' ),
						array( 'Bin ich wegen meiner Photovoltaik-Anlage im Sektor Energie?', 'Laut WKO grundsätzlich nicht, wenn Sie den Strom vor allem für den Eigenbedarf erzeugen und nur Überschüsse gegen Entgelt einspeisen. Im Sektor Energie kommt es auf die Haupttätigkeit an, ebenso bei Trinkwasser, Abwasser und Abfall. In den anderen Sektoren können auch Nebentätigkeiten ausreichen.' ),
						array( 'Was ist der Unterschied zwischen wesentlich und wichtig?', 'Bei den Maßnahmen keiner: Beide müssen dieselben zehn Mindestmaßnahmen umsetzen. Unterschiede gibt es bei der Aufsicht (wesentliche Einrichtungen auch ohne Anlass, wichtige nur bei begründetem Verdacht) und beim Strafrahmen (10 Mio. € oder 2 % gegenüber 7 Mio. € oder 1,4 % des weltweiten Umsatzes).' ),
						array( 'Gilt NIS2 auch für Banken und Versicherungen?', 'Für den Finanzsektor geht die EU-Verordnung DORA vor. Registrierung und Selbstdeklaration nach dem NISG 2026 sind laut WKO trotzdem nötig.' ),
						array( 'Was kostet der NIS2-Check, und was passiert mit meinen Angaben?', 'Nichts. Der Check ist kostenlos und ohne Anmeldung. Die Auswertung läuft nur in Ihrem Browser, Ihre Angaben werden weder gespeichert noch übertragen. Er ersetzt keine Rechtsberatung, zeigt aber schnell, woran Sie sind.' ),
					)
				),
			)
		),

		// Quellen.
		meit_b_section(
			meit_b_text(
				array(
					meit_b_h( 'Worauf sich diese Seite stützt', 3 ),
					meit_b_list( $meit_source_items, 'meit-sources', true ),
					meit_b_p( 'Stand: Dezember 2026. Erste Orientierung, keine Rechtsberatung. Maßgeblich ist der jeweils geltende Gesetzestext.', 'meit-cite' ),
				)
			),
			'',
			'',
			'quellen'
		),

		meit_c_tools_section( array( 'it-sicherheitscheck', 'phishing-test', 'it-lexikon' ) )
	),
);
