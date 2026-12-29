<?php
/**
 * Ratgeber-Artikel (Beiträge). Werden vom Importer als Entwurf angelegt – bitte lesen,
 * bei Bedarf anpassen und dann veröffentlichen. Mit „sofort veröffentlichen“ im Importer
 * (oder wp meit import --publish-posts) gehen sie direkt online.
 *
 * Jeder Artikel: title, excerpt, category [ Name, Slug ], image (Schlüssel aus media.json),
 * meta (SEO), content (Blöcke). {{home}} wird durch die Website-Adresse ersetzt,
 * {{post:slug}} durch die Adresse eines anderen Ratgeber-Artikels.
 *
 * Inhalte bewusst allgemein und zeitlos gehalten: keine Preise, keine erfundenen Zahlen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/helpers.php';

/**
 * Alle Ratgeber-Artikel (neueste zuerst).
 *
 * @return array slug => Definition.
 */
function meit_content_posts() {
	$home  = '{{home}}';
	$todo  = function ( $items ) {
		return meit_b_list( $items, 'is-style-todo' );
	};
	$posts = array();

	$sources = function ( $items ) {
		$li = array();
		foreach ( $items as $s ) {
			$li[] = $s[0] . ': <a href="' . esc_attr( $s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $s[1] ) ) . '</a>';
		}
		return meit_b_join(
			meit_b_h( 'Quellen' ),
			meit_b_list( $li, 'meit-sources', true ),
			meit_b_p( 'Stand: Dezember 2026.', 'meit-cite' )
		);
	};

	/* ------------------------------------------------------------------ Videoüberwachung: was erlaubt ist */

	$posts['videoueberwachung-erlaubt'] = array(
		'title'    => 'Videoüberwachung in Österreich: Was ist erlaubt, zuhause und im Betrieb?',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'hero-video',
		'excerpt'  => 'Eine Kamera über der Haustür ist schnell montiert. Was sie filmen darf, ist eine andere Frage: Gehsteig, Nachbargarten, Mitarbeiter, Speicherdauer, Hinweisschild. Was das Datenschutzgesetz und die Datenschutzbehörde dazu sagen und wie Sie die Kamera selbst gegen fremde Zugriffe absichern.',
		'meta'     => array(
			'_meit_seo_title' => 'Videoüberwachung in Österreich: Was ist erlaubt? | ME-IT',
			'_meit_meta_desc' => 'Kamera am Haus oder im Betrieb: was sie filmen darf, wie lange Aufnahmen bleiben, welches Schild nötig ist und warum Mitarbeiterkontrolle verboten ist.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'In Österreich dürfen Sie mit einer Kamera <strong>Ihr eigenes Haus und Grundstück</strong> schützen. Straße, Gehsteig und Nachbargrund gehören grundsätzlich nicht ins Bild, vom Gehsteig höchstens ein Streifen von 50 Zentimetern, wenn sich Fassade oder Zaun anders nicht schützen lassen. Die Kamera braucht ein <strong>Hinweisschild</strong>, als Richtwert für die Speicherdauer nennt die Datenschutzbehörde <strong>72 Stunden</strong>, und im Betrieb darf eine Kamera <strong>nie der Kontrolle der Mitarbeiter</strong> dienen. Eine Genehmigung brauchen Sie nicht. Ob Ihre Kamera erlaubt ist, müssen Sie aber selbst prüfen, bevor sie läuft.' ),
			meit_b_p( 'WLAN-Kamera kaufen, App installieren, an die Hauswand schrauben: Mehr braucht es heute nicht. Gerade deshalb fragt kaum jemand vorher, was die Kamera eigentlich filmen darf. Dabei verarbeitet jede Kamera, die Menschen erkennbar aufnimmt, personenbezogene Daten. Damit gelten die Datenschutz-Grundverordnung (DSGVO) und das österreichische Datenschutzgesetz (DSG), das für Bildaufnahmen eigene Regeln enthält (§§ 12 und 13 DSG). Wie weit diese eigenen Regeln neben der DSGVO gelten, ist umstritten: Das Bundesverwaltungsgericht hat Teile davon 2019 nicht angewendet, und die Datenschutzbehörde hat 2020 angekündigt, Kameras in der Regel direkt nach der DSGVO zu beurteilen. Wer sich an beides hält, ist auf der vorsichtigen Seite.' ),
			meit_b_p( 'Melden oder genehmigen lassen müssen Sie eine Kamera nicht. Mit der DSGVO ist am 25. Mai 2018 das frühere Datenverarbeitungsregister weggefallen, und die Datenschutzbehörde prüft oder genehmigt Videoüberwachungen nicht vorab. Ob eine Kamera zulässig ist, beurteilen Sie als Betreiber selbst, und zwar vor der Inbetriebnahme. Dasselbe gilt laut Datenschutzbehörde für die Frage, ob vorher eine Datenschutz-Folgenabschätzung nötig ist.' ),
			meit_b_h( 'Wann eine Kamera überhaupt erlaubt ist' ),
			meit_b_p( 'Das Datenschutzgesetz nennt vier Gründe, aus denen eine Bildaufnahme zulässig sein kann: ein lebenswichtiges Interesse einer Person, die Einwilligung der Gefilmten, eine besondere gesetzliche Grundlage oder überwiegende berechtigte Interessen im Einzelfall, wenn die Überwachung verhältnismäßig ist (§ 12 Abs. 2 DSG). Für Hausbesitzer und Betriebe kommt es fast immer auf den letzten Punkt an. In der DSGVO heißt er „berechtigtes Interesse“ (Art. 6 Abs. 1 lit. f).' ),
			meit_b_p( 'Ein berechtigtes Interesse kann laut Datenschutzbehörde bestehen, wenn die Kamera Leben, Gesundheit oder Eigentum schützt, etwa das Eigenheim oder die Waren in einem Lagerraum. Eine Einwilligung aller Gefilmten ist zwar denkbar, in der Praxis aber oft schwer umzusetzen. Zwei Bedingungen gelten in jedem Fall:' ),
			meit_b_list(
				array(
					'<strong>Nur so viel wie nötig:</strong> Die Kamera darf nur erfassen, was örtlich und zeitlich unbedingt erforderlich ist.',
					'<strong>Nur, wenn Milderes nicht reicht:</strong> Würden Schlösser und Sicherungen, Bewegungsmelder oder Wachpersonal genügen, ist eine Kamera nicht erlaubt.',
				)
			),
			meit_b_h( 'Zuhause: das eigene Grundstück, und nur das' ),
			meit_b_p( 'Für den Fall, der die meisten Hausbesitzer betrifft, wird das Gesetz konkret: Eine Kamera ist insbesondere dann zulässig, wenn sie vorbeugend Personen oder Sachen auf einem privaten Grundstück schützt, das nur Sie selbst nutzen, und nicht über dieses Grundstück hinausreicht. Öffentliche Verkehrsflächen dürfen nur so weit mit ins Bild, wie es für den Schutz unvermeidbar ist (§ 12 Abs. 3 Z 1 DSG).' ),
			meit_b_p( 'Was das heißt, beschreibt die Datenschutzbehörde genau:' ),
			meit_b_list(
				array(
					'Straßen und Gehsteige dürfen grundsätzlich nicht mitgefilmt werden.',
					'Ausnahmsweise darf die Kamera höchstens 50 Zentimeter der öffentlichen Fläche erfassen, wenn sich Hausfassade oder Zaun anders nicht vor Beschädigungen schützen lassen.',
					'Nachbargrundstücke dürfen ohne Zustimmung der Nachbarn auf keinen Fall gefilmt werden.',
				)
			),
			meit_b_p( 'Wohnen Sie in einem Mehrparteienhaus, wird es enger. Die Regel oben gilt für Grundstücke, die nur Sie selbst nutzen. Stiegenhaus, Hof oder Tiefgarage teilen Sie mit anderen. Ob eine Kamera dort zulässig ist, hängt vom Einzelfall ab und muss genau abgewogen werden.' ),
			meit_b_h( 'Video-Türklingel und digitaler Türspion', 3 ),
			meit_b_p( 'Auch die Kamera in der Türklingel nimmt Menschen auf. Die Datenschutzbehörde hält sie unter diesen Bedingungen für zulässig: Die Kamera schaltet sich nur aus Anlass ein, etwa wenn jemand läutet, und nach kurzer Zeit wieder aus. Sie erfasst nur den Bereich unmittelbar vor der Tür, hat keine dauerhaft aktive Bewegungs- oder Personenerkennung und speichert nichts, sondern zeigt nur das Live-Bild. Die Behörde fasst es so zusammen: Kann der digitale Türspion nicht mehr als ein herkömmlicher, ist er in der Regel in Ordnung.' ),
			meit_b_tip( 'Viele Kameras können Bereiche im Bild schwärzen oder verpixeln, oft unter Namen wie „Datenschutzmodus“ oder „Privatzone“. Damit blenden Sie den Gehsteig oder das Fenster des Nachbarn aus, ohne den Blickwinkel zu verlieren. Die Datenschutzbehörde nennt das ausdrücklich, ebenso eine Blende vor der Linse oder feste Betriebszeiten in den Kameraeinstellungen. Richten Sie das gleich bei der Montage ein und nicht erst, wenn sich jemand beschwert.' ),
			meit_b_h( 'Im Betrieb: Eigentum schützen ja, Mitarbeiter kontrollieren nie' ),
			meit_b_p( 'In Geschäften, Werkstätten, Lagern oder Lokalen kann eine Kamera zum Schutz vor Diebstahl und Vandalismus zulässig sein, auch in Räumen, die Kunden regelmäßig betreten. Die Datenschutzbehörde mahnt aber zu besonderer Vorsicht und nennt diese Punkte:' ),
			meit_b_list(
				array(
					'<strong>Zuerst prüfen, ob es außerhalb der Öffnungszeiten reicht.</strong> Dann sind weder Mitarbeiter noch Kunden im Bild.',
					'<strong>Muss die Kamera tagsüber laufen,</strong> den Bildausschnitt so wählen, dass niemand dauerhaft bei der Arbeit gefilmt wird.',
					'<strong>Pausenräume, Küchen, Umkleiden und WC-Zugänge</strong> während der Arbeitszeit nie überwachen.',
					'<strong>Alle informieren:</strong> Mitarbeiter, Kunden, Lieferanten und externe Dienstleister wie Reinigungs- oder Wachpersonal.',
				)
			),
			meit_b_p( 'Eine Grenze ist absolut: Eine Bildaufnahme zur Kontrolle von Arbeitnehmern ist unzulässig (§ 12 Abs. 4 Z 2 DSG). Die Datenschutzbehörde nennt als Beispiel einen Supermarkt, dessen Kameras zum Schutz des Eigentums gedacht waren und dann genutzt wurden, um Arbeitsleistung und Pausen der Mitarbeiter zu kontrollieren. Ebenso verbietet das Gesetz: Aufnahmen im höchstpersönlichen Lebensbereich ohne ausdrückliche Einwilligung, einen automatischen Abgleich der Bilder ohne ausdrückliche Einwilligung und für das Erstellen von Persönlichkeitsprofilen sowie eine Auswertung nach besonders geschützten Merkmalen wie Herkunft, Religion oder Gesundheit (§ 12 Abs. 4 DSG, Art. 9 DSGVO).' ),
			meit_b_h( 'Warum die Unterschrift der Mitarbeiter nicht reicht', 3 ),
			meit_b_p( 'Naheliegend wäre, alle Mitarbeiter unterschreiben zu lassen. Die Datenschutzbehörde hält eine solche Einwilligung im Regelfall für ungeeignet, aus drei Gründen: Im Arbeitsverhältnis ist eine Zustimmung kaum wirklich freiwillig. Eine Einwilligung lässt sich jederzeit widerrufen, und dann dürfte die Kamera nicht mehr laufen. Und Kunden, Lieferanten oder Reinigungskräfte, die ebenfalls ins Bild kommen, haben gar nichts unterschrieben.' ),
			meit_b_p( 'Dazu kommt das Arbeitsrecht, und zwar zusätzlich zum Datenschutz. Kontrollmaßnahmen und technische Systeme, welche die Menschenwürde berühren, brauchen in Betrieben mit Betriebsrat dessen Zustimmung in Form einer Betriebsvereinbarung (§ 96 Abs. 1 Z 3 ArbVG, § 10 AVRAG). In Betrieben ohne Betriebsrat braucht es die Zustimmung der betroffenen Arbeitnehmer (§ 10 AVRAG). Ob das auf Ihre Kamera zutrifft, klären Sie am besten vorher mit dem Betriebsrat, der Wirtschaftskammer oder einer Anwältin oder einem Anwalt.' ),
			meit_b_h( 'Schild, Speicherdauer, Zugriff: was im Alltag gilt' ),
			meit_b_h( 'Das Hinweisschild', 3 ),
			meit_b_p( 'Jede Videoüberwachung muss gekennzeichnet sein, etwa mit einem Schild oder Aufkleber. Aus dem Hinweis muss hervorgehen, wer die Kamera betreibt, außer das ist den Betroffenen ohnehin klar (§ 13 Abs. 5 DSG). Die DSGVO verlangt mehr als den Namen: Wer gefilmt wird, muss unter anderem erfahren, warum gefilmt wird (Art. 13 DSGVO). Laut Wirtschaftskammer geht das in zwei Stufen: das Wichtigste gut lesbar auf dem Schild, alles Weitere zum Beispiel über einen QR-Code oder einen Link. Die Datenschutzbehörde empfiehlt, das Schild so anzubringen, dass man es sieht, bevor man den überwachten Bereich betritt, zum Beispiel in Augenhöhe.' ),
			meit_b_h( 'Wie lange Aufnahmen bleiben dürfen', 3 ),
			meit_b_p( 'Aufnahmen dürfen nur so lange gespeichert bleiben, wie es für den Zweck nötig ist. Eine feste Frist steht weder in der DSGVO noch im DSG. Als Richtwert nennt die Datenschutzbehörde 72 Stunden, und je länger die Speicherdauer, desto besser muss sie begründet sein. Das Datenschutzgesetz verlangt für eine Aufbewahrung über 72 Stunden, dass sie verhältnismäßig ist und gesondert protokolliert und begründet wird (§ 13 Abs. 3 DSG).' ),
			meit_b_p( 'In der Praxis heißt das: Kamera oder Rekorder so einstellen, dass ältere Aufnahmen automatisch überschrieben werden. Ist tatsächlich etwas passiert, sichern Sie nur die betreffende Aufnahme, etwa für eine Anzeige, und halten Sie fest, warum Sie sie länger aufheben.' ),
			meit_b_h( 'Ansehen nur bei Anlass, veröffentlichen nie', 3 ),
			meit_b_p( 'Auswerten dürfen Sie die Aufnahmen nur im Anlassfall, zum Beispiel um festzustellen, wer etwas beschädigt oder gestohlen hat, und nur für den Zweck, den Sie vorher festgelegt haben. Das Bild eines Diebes auf Facebook zu stellen oder als Fahndungsfoto auszuhängen, ist nicht erlaubt: Nach Personen zu fahnden, ist laut Datenschutzbehörde allein Sache der Sicherheitsbehörden. Und dass eine Kamera zulässig ist, heißt noch nicht, dass Sie die Aufnahmen weitergeben oder veröffentlichen dürfen.' ),
			meit_b_p( 'Legen Sie außerdem fest, wer die Aufnahmen ansehen darf. Das Datenschutzgesetz verlangt, jeden Verarbeitungsvorgang zu protokollieren, ausgenommen die reine Echtzeitüberwachung (§ 13 Abs. 2 DSG).' ),
			meit_b_h( 'Auch das Live-Bild zählt', 3 ),
			meit_b_p( 'Eine Kamera, die nur ein Live-Bild aufs Handy schickt und nichts speichert, verarbeitet ebenfalls personenbezogene Daten. Die Datenschutzbehörde sieht darin ein milderes Mittel als eine Aufzeichnung. Die übrigen Anforderungen gelten aber auch hier: ein berechtigter Grund, nur das Nötige im Bild und ein Hinweisschild.' ),
			meit_b_h( 'Die Kamera selbst absichern' ),
			meit_b_p( 'Eine Kamera, die über das Internet erreichbar ist, kann auch für Fremde ein Fenster in Ihr Haus sein. Das Datenschutzgesetz verlangt deshalb Sicherheitsmaßnahmen, die dem Risiko angepasst sind: Unbefugte dürfen weder an die Aufnahmen herankommen noch sie nachträglich verändern können (§ 13 Abs. 1 DSG). Wenn wir Kameras einrichten, achten wir auf diese Punkte:' ),
			$todo(
				array(
					'Ein eigenes, langes Passwort für Kamera, Rekorder und App statt des Passworts ab Werk',
					'Zwei-Faktor-Anmeldung für das Konto in der Hersteller-App, wenn es sie gibt',
					'Updates für Kamera und Rekorder einspielen, solange der Hersteller welche liefert',
					'Keine offenen Ports im Router, nur damit das Live-Bild von unterwegs geht, und UPnP am Router aus',
					'Kameras nach Möglichkeit in ein eigenes WLAN oder Netz, getrennt von PCs und Handys',
					'In der App nur die Personen freischalten, die das Bild wirklich sehen sollen',
				)
			),
			meit_b_p( 'Wie stark Ihr Passwort ist, zeigt unser <a href="' . $home . '/passwort-check/">Passwort-Check</a>. Wie die Zwei-Faktor-Anmeldung funktioniert, steht im Artikel <a href="{{post:zwei-faktor-anmeldung}}">Zwei-Faktor-Anmeldung einrichten</a>. Und wie ein Heimnetz mit eigenem WLAN für Kameras und Smart-Home-Geräte aussieht, zeigen wir auf der Seite <a href="' . $home . '/wlan-heimnetzwerke/">WLAN &amp; Heimnetzwerke</a>.' ),
			meit_b_h( 'Und Kamera-Attrappen?' ),
			meit_b_p( 'Eine Attrappe nimmt nichts auf, deshalb gelten DSGVO und DSG für sie nicht. Beschwert sich jemand bei der Datenschutzbehörde, müssen Sie aber nachweisen, dass es wirklich eine Attrappe ist. Die Behörde empfiehlt, dafür zum Beispiel die Rechnung aufzuheben.' ),
			meit_b_p( 'Ganz ohne Regeln ist auch die Attrappe nicht. Nach der Rechtsprechung des Obersten Gerichtshofs, auf die die Datenschutzbehörde verweist, darf sie zur Abschreckung nur das eigene Grundstück oder Eigentum schützen (OGH 6 Ob 6/06k). Fühlt sich ein Nachbar dadurch beobachtet, ist das keine Sache für die Datenschutzbehörde, sondern für die Zivilgerichte.' ),
			meit_b_h( 'Wenn Sie selbst gefilmt werden' ),
			meit_b_p( 'Zeigt die Kamera eines Nachbarn in Ihren Garten und nennt kein Schild den Betreiber, können Sie vom Eigentümer oder Nutzungsberechtigten des Grundstücks, von dem die Kamera augenscheinlich ausgeht, Auskunft verlangen, wer sie betreibt (§ 13 Abs. 7 DSG).' ),
			meit_b_p( 'Halten Sie eine Kamera für unzulässig, können Sie bei der Datenschutzbehörde anregen, ein Prüfverfahren von Amts wegen einzuleiten. Wurden Sie tatsächlich aufgezeichnet, können Sie dort Beschwerde wegen Verletzung Ihres Rechts auf Geheimhaltung einbringen (§ 1 DSG).' ),
			meit_b_h( 'Häufige Fragen zur Videoüberwachung' ),
			meit_b_faq(
				array(
					array( 'Muss ich meine Kamera anmelden oder genehmigen lassen?', 'Nein. Seit 25. Mai 2018 gibt es keine Meldepflicht mehr, und die Datenschutzbehörde genehmigt Videoüberwachungen nicht vorab. Ob die Kamera zulässig ist, müssen Sie selbst vor der Inbetriebnahme beurteilen.' ),
					array( 'Wie lange darf ich Aufnahmen speichern?', 'Nur so lange, wie es für den Zweck nötig ist. Als Richtwert nennt die Datenschutzbehörde 72 Stunden. Wer länger speichert, muss das als verhältnismäßig begründen und gesondert protokollieren (§ 13 Abs. 3 DSG).' ),
					array( 'Darf die Kamera den Gehsteig zeigen?', 'Grundsätzlich nicht. Nur wenn sich Fassade oder Zaun anders nicht schützen lassen, darf laut Datenschutzbehörde ein Streifen von höchstens 50 Zentimetern mit im Bild sein. Den Rest blenden Sie über die Ausrichtung der Kamera oder eine Privatzone aus.' ),
					array( 'Darf die Kamera auch Ton aufnehmen?', 'Meist nicht. Laut Wirtschaftskammer geht eine Tonaufnahme neben dem Video in der Praxis meist über das hinaus, was für den Zweck nötig ist. Fremde Gespräche abzuhören, kann außerdem strafbar sein (§ 120 StGB). Schalten Sie das Mikrofon in der App am besten ab.' ),
					array( 'Darf ich das Video eines Einbrechers online stellen?', 'Nein. Nach Personen zu fahnden, ist laut Datenschutzbehörde allein Sache der Sicherheitsbehörden, und auch eine zulässige Aufnahme berechtigt nicht zur Veröffentlichung. Erstatten Sie Anzeige und fragen Sie die Polizei, ob sie die Aufnahme braucht.' ),
					array( 'Reicht im Betrieb die Zustimmung aller Mitarbeiter?', 'Im Regelfall nicht. Die Datenschutzbehörde hält sie für ungeeignet, weil sie im Arbeitsverhältnis kaum freiwillig ist, jederzeit widerrufen werden kann und Kunden oder Lieferanten nicht erfasst. Zur Kontrolle der Mitarbeiter darf eine Kamera ohnehin nie dienen. Dazu kommen die Regeln des Arbeitsrechts (§ 96 ArbVG, § 10 AVRAG).' ),
					array( 'Ist eine Video-Türklingel erlaubt?', 'In der Regel ja, wenn sie sich nur beim Läuten einschaltet, nach kurzer Zeit wieder ausgeht, nur den Bereich direkt vor der Tür zeigt, keine dauerhafte Bewegungs- oder Personenerkennung hat und nichts speichert. So beschreibt es die Datenschutzbehörde.' ),
					array( 'Wie kann ME-IT helfen?', 'Wir planen und montieren Kameras für Häuser und Wohnungen in Hallein und Salzburg und richten sie so ein, dass sie nur zeigen, was sie zeigen sollen: Bildausschnitt und Privatzonen, Speicherdauer, Zugriffsrechte, eigene Passwörter und Updates. Was Gesetz und Datenschutzbehörde vorgeben, sagen wir Ihnen dabei. Eine Rechtsberatung im Einzelfall ist das nicht, dafür sind Anwältinnen und Anwälte die richtige Adresse.' ),
				)
			),
			meit_b_note( 'Dieser Artikel gibt wieder, was im Datenschutzgesetz steht und was die Datenschutzbehörde dazu veröffentlicht hat. Eine Rechtsberatung im Einzelfall ersetzt er nicht.' ),
			meit_b_p( 'Planen Sie Kameras für Ihr Haus? Wir schauen uns die Stellen vor Ort an und richten alles so ein, dass Sie das Live-Bild am Handy haben und der Garten des Nachbarn nicht im Bild ist.' ),
			meit_b_buttons(
				array(
					array( 'Videoüberwachung zuhause', $home . '/videoueberwachung-zuhause/' ),
					array( 'Kontakt aufnehmen', $home . '/contact/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Datenschutzbehörde: FAQ Foto & Video (Videoüberwachung, Türspion, Attrappen)', 'https://dsb.gv.at/faqs/foto-video' ),
					array( 'WKO: Videoüberwachung im Unternehmen', 'https://www.wko.at/datenschutz/eu-dsgvo-bildverarbeitung' ),
					array( 'Datenschutzbehörde: Newsletter 1/2020 (§§ 12 und 13 DSG und die DSGVO)', 'https://dsb.gv.at/sites/site0344/media/downloads/newsletter_dsb_1_2020.pdf' ),
					array( 'RIS: Datenschutzgesetz, §§ 1, 12 und 13', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10001597' ),
					array( 'RIS: Arbeitsverfassungsgesetz, § 96', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10008329&Paragraf=96' ),
					array( 'RIS: Arbeitsvertragsrechts-Anpassungsgesetz, § 10', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10008872&Paragraf=10' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ IT-Jahrescheck */

	$posts['it-jahrescheck'] = array(
		'title'    => 'IT-Jahrescheck: 10 Punkte, die jeder Betrieb einmal im Jahr prüfen sollte',
		'category' => array( 'IT-Betreuung', 'it-betreuung' ),
		'image'    => 'ratgeber-it-jahrescheck',
		'excerpt'  => 'Einmal im Jahr die IT von vorne bis hinten durchgehen: Geräte und Updates, Datensicherung, Benutzerkonten, Passwörter, E-Mail-Domain, Firewall, Notfallplan, Verträge und das Wissen im Team. Eine Checkliste in zehn Punkten, dazu kostenlose Selbsttests zu den wichtigsten davon.',
		'meta'     => array(
			'_meit_seo_title' => 'IT-Jahrescheck: Checkliste in 10 Punkten | ME-IT',
			'_meit_meta_desc' => 'Einmal im Jahr die IT prüfen: Updates, Backup, Benutzerkonten, Passwörter, Firewall und Notfallplan. Checkliste in 10 Punkten mit kostenlosen Selbsttests.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Ein <strong>IT-Jahrescheck</strong> ist ein fixer Termin, an dem Sie die IT Ihres Betriebs einmal im Jahr von vorne bis hinten durchgehen. Zehn Punkte gehören dazu: <strong>Geräte und Software, Updates, Datensicherung, Benutzerkonten, Passwörter und Zwei-Faktor-Anmeldung, E-Mail und Domain, Firewall und WLAN, Notfallplan, Verträge und Lizenzen sowie das Wissen im Team.</strong> Am Ende steht eine Seite: was aufgefallen ist und wer es bis wann erledigt.' ),
			meit_b_p( 'Viele IT-Probleme kündigen sich an: ein Server, für den es bald keine Updates mehr gibt. Ein Backup, das seit Wochen Fehler meldet. Das Benutzerkonto einer Mitarbeiterin, die längst nicht mehr im Betrieb ist. Im Alltag schaut niemand hin, weil ja alles läuft. Der Jahrescheck ist der Termin, an dem jemand hinschaut.' ),
			meit_b_p( 'Dazu kommt die DSGVO: Sie verlangt in Art. 32 ein Verfahren, mit dem die Wirksamkeit der Schutzmaßnahmen <strong>regelmäßig überprüft</strong> wird. Wie oft, legt die Verordnung nicht fest. Einmal im Jahr ist aus unserer Sicht das Mindeste.' ),
			meit_b_h( 'Die 10 Punkte im Überblick' ),
			meit_b_table(
				array( 'Punkt', 'Die Frage dahinter', 'Hilft beim Prüfen' ),
				array(
					array( '<strong>1. Geräte und Software</strong>', 'Bekommt alles noch Sicherheitsupdates?', '<a href="' . $home . '/support-ende-check/">Support-Ende-Check</a>' ),
					array( '<strong>2. Updates</strong>', 'Werden sie wirklich installiert, auch auf Router, Firewall und Drucker?', '<a href="' . $home . '/sicherheitswarnungen/">Aktuelle Warnungen</a>' ),
					array( '<strong>3. Datensicherung</strong>', 'Läuft das Backup, und lässt es sich zurückspielen?', '<a href="' . $home . '/backup-check/">Backup-Check</a>' ),
					array( '<strong>4. Benutzerkonten</strong>', 'Gehört zu jedem Konto noch eine Person, die es braucht?', '<a href="{{post:it-offboarding-checkliste}}">Offboarding-Checkliste</a>' ),
					array( '<strong>5. Passwörter und Zwei-Faktor</strong>', 'Sind die wichtigen Zugänge doppelt abgesichert?', '<a href="' . $home . '/passwort-check/">Passwort-Check</a>' ),
					array( '<strong>6. E-Mail und Domain</strong>', 'Kann jemand in Ihrem Namen E-Mails verschicken?', '<a href="' . $home . '/e-mail-check/">E-Mail-Check</a>' ),
					array( '<strong>7. Firewall, Fernzugriff, WLAN</strong>', 'Was ist aus dem Internet erreichbar?', '<a href="' . $home . '/netzwerk-check/">Netzwerk- &amp; WLAN-Check</a>' ),
					array( '<strong>8. Notfallplan</strong>', 'Weiß jeder, wen er anruft, wenn nichts mehr geht?', '<a href="' . $home . '/it-notfall/">Seite IT-Notfall</a>' ),
					array( '<strong>9. Verträge und Lizenzen</strong>', 'Was läuft im kommenden Jahr aus?', '<a href="' . $home . '/cyberversicherung/">Cyberversicherungs-Check</a>' ),
					array( '<strong>10. Wissen im Team</strong>', 'Erkennen alle eine gefälschte E-Mail?', '<a href="' . $home . '/phishing-test/">Phishing-Test</a>' ),
				),
				'Die zehn Punkte des IT-Jahreschecks. Die Selbsttests sind kostenlos und laufen ohne Anmeldung.',
				'meit-compare meit-compare--plain',
				''
			),
			meit_b_h( '1. Geräte und Software: Was läuft, und bekommt es noch Updates?' ),
			meit_b_p( 'Am Anfang steht eine Liste: alle PCs, Notebooks und Server, dazu Firewall, Netzwerkspeicher und Drucker samt allem, was darauf läuft. Entscheidend ist, ob der Hersteller noch Sicherheitsupdates liefert. <a href="{{post:windows-10-support-ende}}">Windows 10</a> bekommt seit 14. Oktober 2025 keine regulären Updates mehr, dasselbe gilt für Office 2016 und Office 2019. Für <a href="{{post:windows-server-2016-support-ende}}">Windows Server 2016</a> ' . meit_b_wechsel( '2027-01-12', 'ist', 'war' ) . ' am 12. Jänner 2027 Schluss.' ),
			$todo(
				array(
					'Geräteliste auf den neuesten Stand bringen: Was ist dazugekommen, was ist weg?',
					'Die Windows-Version auf jedem Gerät prüfen: Windows-Taste + R drücken und winver eingeben',
					'Im <a href="' . $home . '/support-ende-check/">Support-Ende-Check</a> nachsehen, was im kommenden Jahr ausläuft, und den Tausch einplanen',
					'Ausgemusterte Geräte nicht einfach weggeben: Datenträger vorher sicher löschen oder vernichten lassen',
				)
			),
			meit_b_h( '2. Updates: Werden sie wirklich installiert?' ),
			meit_b_p( 'Dass Updates eingeschaltet sind, heißt noch nicht, dass sie ankommen. Ein PC, der nie neu gestartet wird, schiebt sie vor sich her. Und manche Geräte werden gern vergessen: Auch Router, Firewall, WLAN-Zugangspunkte, Netzwerkspeicher, Drucker und Kameras haben eine Software, in der Lücken stecken können. Für welche Lücken es gerade Warnungen gibt, zeigen die <a href="' . $home . '/sicherheitswarnungen/">aktuellen Sicherheitswarnungen</a> von CERT.at.' ),
			$todo(
				array(
					'Auf jedem PC unter „Windows Update“ nachsehen, wann zuletzt etwas installiert wurde',
					'Browser, PDF-Programm und Branchensoftware auf den aktuellen Stand bringen',
					'Die Firmware von Router, Firewall, WLAN, Netzwerkspeicher und Druckern prüfen',
					'Was sich nicht mehr aktualisieren lässt: vom Internet trennen oder ersetzen',
				)
			),
			meit_b_h( '3. Datensicherung: Lässt sie sich zurückspielen?' ),
			meit_b_p( 'Ein Backup ist erst dann etwas wert, wenn das Zurückspielen funktioniert. Einzelne Dateien spielen Sie am besten jedes Quartal probeweise zurück. Beim Jahrescheck kommt der große Test dazu: ein ganzes Postfach und, wenn möglich, ein ganzer Server. Prüfen Sie auch, ob alles Neue in der Sicherung landet: der neue Ordner, das neue Programm, die Daten in Microsoft 365. Wie gut Ihre Sicherung aufgestellt ist, zeigt der <a href="' . $home . '/backup-check/">Backup-Check</a>. Den Hintergrund erklärt der Artikel zur <a href="{{post:backup-3-2-1-regel}}">3-2-1-Regel</a>.' ),
			$todo(
				array(
					'Die Protokolle der letzten Wochen ansehen: Gab es Fehler oder Warnungen?',
					'Eine Wiederherstellung testen und aufschreiben, wie lange sie gedauert hat',
					'Prüfen, ob eine Kopie außer Haus liegt und ob eine Kopie vor dem Löschen geschützt ist',
					'Microsoft 365 nicht vergessen: <a href="{{post:microsoft-365-backup}}">Papierkorb und Cloud sind kein Backup</a>',
				)
			),
			meit_b_tip( 'Machen Sie den Rückspieltest zuerst. Stellt sich dabei heraus, dass die Sicherung nicht funktioniert, hat alles andere Zeit bis morgen.' ),
			meit_b_h( '4. Benutzerkonten: Wer hat worauf Zugriff?' ),
			meit_b_p( 'Konten sammeln sich an: die Praktikantin vom Sommer, der frühere Mitarbeiter, das Testkonto von der Einrichtung. Jedes davon ist eine Tür, auf die niemand mehr schaut. Was beim Austritt alles zu erledigen ist, steht in der <a href="{{post:it-offboarding-checkliste}}">Offboarding-Checkliste</a>.' ),
			$todo(
				array(
					'Alle Konten durchgehen: Windows-Anmeldung, Microsoft 365, Branchensoftware, Fernzugriff',
					'Konten ohne Person sperren oder löschen',
					'Administratorrechte prüfen: Wer hat sie, und wer braucht sie wirklich?',
					'Gemeinsam genutzte Zugänge durch persönliche ersetzen, wo es geht',
					'Freigaben nach außen ansehen: geteilte Ordner und Links in OneDrive und SharePoint',
				)
			),
			meit_b_h( '5. Passwörter und Zwei-Faktor-Anmeldung' ),
			meit_b_p( 'Für E-Mail, Microsoft 365, Bankzugang, Fernzugriff und alle Administrator-Konten reicht ein Passwort allein nicht. Prüfen Sie, ob die <a href="{{post:zwei-faktor-anmeldung}}">Zwei-Faktor-Anmeldung</a> überall eingeschaltet ist. Das gilt für alle im Betrieb, ohne Ausnahmen. Welche Einstellungen in Microsoft 365 dazugehören, lesen Sie im Artikel <a href="{{post:microsoft-365-absichern}}">Microsoft 365 absichern</a>.' ),
			$todo(
				array(
					'Zwei-Faktor-Anmeldung für jedes Konto prüfen',
					'Passwörter aus Excel-Listen und von Zetteln in einen Passwort-Manager übertragen',
					'Passwörter ändern, die mehrere Personen kennen oder die ein früherer Mitarbeiter kannte',
					'Den Notfall regeln: Wer kommt an die wichtigsten Zugangsdaten, wenn die Chefin oder der Chef ausfällt?',
					'Im <a href="' . $home . '/passwort-check/">Passwort-Check</a> ausprobieren, wie lange ein Passwort einem Angriff standhält (am besten mit einem ähnlich aufgebauten Beispiel statt mit dem echten)',
				)
			),
			meit_b_h( '6. E-Mail und Domain' ),
			meit_b_p( 'Mit drei Einträgen bei Ihrer Domain legen Sie fest, wer in Ihrem Namen E-Mails verschicken darf: SPF, DKIM und DMARC. Fehlen sie, lässt sich Ihre Adresse leichter fälschen. Kommt im Lauf des Jahres ein neuer Dienst dazu, etwa ein Newsletter-Programm oder eine neue Rechnungssoftware, müssen die Einträge nachgezogen werden. Der <a href="' . $home . '/e-mail-check/">E-Mail-Check</a> zeigt den Stand Ihrer Domain, der <a href="' . $home . '/website-check/">Website-Check</a> prüft Verschlüsselung und Zertifikat Ihrer Website.' ),
			$todo(
				array(
					'E-Mail-Check und Website-Check für die eigene Domain machen',
					'Nachsehen, auf wen die Domain registriert ist und wer die Zugangsdaten zum Anbieter hat',
					'Ablaufdaten von Domain und Zertifikaten in den Kalender eintragen',
					'Weiterleitungen und Regeln in den Postfächern ansehen: Gibt es welche, die niemand kennt?',
				)
			),
			meit_b_h( '7. Firewall, Fernzugriff und WLAN' ),
			meit_b_p( 'Was vor Jahren einmal schnell freigeschaltet wurde, ist oft noch offen. Jede Freigabe von außen gehört einmal im Jahr hinterfragt. Der Remotedesktop (RDP) darf nie direkt aus dem Internet erreichbar sein. Fernzugriff läuft über ein VPN. Die wichtigsten Punkte zu Router, WLAN und Fernzugriff fragt der kostenlose <a href="' . $home . '/netzwerk-check/">Netzwerk- &amp; WLAN-Check</a> ab. Mehr dazu unter <a href="' . $home . '/firewall-it-security/">Firewall &amp; IT-Security</a> und <a href="' . $home . '/netzwerk-wlan-loesungen/">Netzwerk &amp; WLAN</a>.' ),
			$todo(
				array(
					'Freigaben und Portweiterleitungen an der Firewall durchgehen und Unnötiges schließen',
					'VPN-Zugänge prüfen: Wer hat einen, und wer braucht ihn noch?',
					'Ein eigenes WLAN für Gäste einrichten, getrennt vom Firmennetz',
					'Das WLAN-Passwort ändern, wenn es viele kennen',
					'Lizenz und Laufzeit der Firewall prüfen, damit sie weiter Updates bekommt',
				)
			),
			meit_b_h( '8. Notfallplan: ein Blatt Papier genügt' ),
			meit_b_p( 'Wenn nichts mehr geht, ist keine Zeit zum Suchen. Ein Blatt genügt: Wen rufen wir an? Was tun wir zuerst? Ausgedruckt, weil im Ernstfall vielleicht kein PC mehr läuft. Die wichtigsten Sofortmaßnahmen stehen auf unserer Seite zum <a href="' . $home . '/it-notfall/">IT-Notfall</a>.' ),
			$todo(
				array(
					'Telefonnummern aktualisieren: IT-Betreuer, Bank, Versicherung, Internetanbieter',
					'Das Blatt ausdrucken und dort aufhängen, wo es jeder findet',
					'Mit dem Team durchsprechen: betroffene Geräte vom Netzwerk trennen, bei verschlüsselten Dateien alle Computer, Server und Backups ausschalten (Server geordnet herunterfahren) und sofort melden',
					'Festhalten, welche Programme und Daten der Betrieb als Erstes wieder braucht',
				)
			),
			meit_b_h( '9. Verträge, Lizenzen und Versicherung' ),
			meit_b_p( 'Einmal im Jahr lohnt sich der Blick auf alles, was abläuft oder laufend Geld kostet: Lizenzen, Wartungsverträge, Garantien, Domains. Haben Sie eine <a href="' . $home . '/cyberversicherung/">Cyberversicherung</a>, vergleichen Sie Ihre Angaben im Antrag mit dem heutigen Stand: Was dort mit „Ja“ beantwortet wurde, etwa Zwei-Faktor-Anmeldung oder regelmäßige Backups, sollte auch heute stimmen.' ),
			$todo(
				array(
					'Microsoft-365-Lizenzen mit der Liste der Mitarbeiterinnen und Mitarbeiter abgleichen',
					'Garantie und Wartung von Server und Firewall prüfen',
					'Dienstleister, die Daten für Sie verarbeiten: Gibt es jeweils eine Vereinbarung zur Auftragsverarbeitung?',
					'Alte Daten aufräumen, aber Fristen beachten: Bücher, Aufzeichnungen und Belege sind in der Regel sieben Jahre aufzubewahren (§ 132 BAO)',
				)
			),
			meit_b_h( '10. Wissen im Team' ),
			meit_b_p( 'Die beste Technik hilft wenig, wenn jemand auf den falschen Link klickt. Kurze, regelmäßige Auffrischungen wirken besser als eine lange Schulung im Jahr. Beim Jahrescheck sehen Sie nach, ob alle im letzten Jahr dabei waren und ob die Grundfragen sitzen: Woran erkenne ich eine <a href="{{post:phishing-erkennen}}">gefälschte E-Mail</a>? Was mache ich, wenn mir etwas komisch vorkommt? Wichtig ist, dass sich niemand genieren muss, einen Fehler zu melden.' ),
			$todo(
				array(
					'Den <a href="' . $home . '/phishing-test/">Phishing-Test</a> gemeinsam im Team machen',
					'Die Regel für Zahlungen wiederholen: Bankverbindungen werden nur nach einem Rückruf geändert. Mehr dazu im Artikel über <a href="{{post:ceo-fraud-rechnungsbetrug}}">Rechnungsbetrug</a>',
					'Klären, wer neuen Kolleginnen und Kollegen die Regeln am ersten Tag erklärt',
				)
			),
			meit_b_h( 'Das Ergebnis festhalten' ),
			meit_b_p( 'Schreiben Sie auf, wann Sie geprüft haben, was aufgefallen ist und wer was bis wann erledigt. Eine Seite reicht. Sie hat drei Vorteile:' ),
			meit_b_list(
				array(
					'<strong>Nächstes Jahr</strong> wissen Sie, wo Sie stehen, und müssen nicht von vorne anfangen.',
					'<strong>Gegenüber einer Cyberversicherung</strong> können Sie zeigen, was eingerichtet ist.',
					'<strong>Nach der DSGVO</strong> können Sie belegen, dass Sie Ihre Schutzmaßnahmen regelmäßig überprüfen.',
				)
			),
			meit_b_note( '„Weiß ich nicht“ ist auch ein Ergebnis. Schreiben Sie solche Punkte genauso auf wie die erledigten, denn oft sind es die wichtigsten. Geklärt werden sie dann mit dem IT-Betreuer.' ),
			meit_b_h( 'Wann ist der beste Zeitpunkt?' ),
			meit_b_p( 'Jeder fixe Termin ist besser als keiner. Gut eignen sich ruhige Wochen, etwa rund um den Jahreswechsel oder im Sommer. Tragen Sie den Termin als jährliche Serie in den Kalender ein. Ein zusätzlicher Durchgang lohnt sich nach größeren Änderungen: neuer Server, Übersiedlung, neue Branchensoftware oder ein Wechsel im Team.' ),
			meit_b_h( 'Häufige Fragen zum IT-Jahrescheck' ),
			meit_b_faq(
				array(
					array( 'Wie lange dauert ein IT-Jahrescheck?', 'Das hängt von der Größe des Betriebs ab und davon, wie gut die Unterlagen sind. Beim ersten Mal dauert es am längsten, weil die Listen erst entstehen. Ab dem zweiten Jahr vergleichen Sie nur noch mit dem Vorjahr.' ),
					array( 'Kann ich den Check selbst machen?', 'Vieles ja: Geräteliste, Benutzerkonten, Lizenzen und Notfallblatt kennen Sie selbst am besten, und die Selbsttests auf dieser Website laufen ohne Anmeldung. Für Firewall, Server und den Test der Wiederherstellung braucht es jemanden mit Administrator-Zugang und Erfahrung.' ),
					array( 'Ist ein jährlicher IT-Check gesetzlich vorgeschrieben?', 'Einen „IT-Jahrescheck“ kennt das Gesetz nicht. Die DSGVO verlangt aber in Art. 32 ein Verfahren, mit dem die Wirksamkeit der Schutzmaßnahmen regelmäßig überprüft wird. Wie oft, lässt sie offen. Ob für Ihren Betrieb zusätzlich die Pflichten aus dem NISG 2026 (NIS2) gelten, zeigt der NIS2-Check auf dieser Website.' ),
					array( 'Was ist der Unterschied zum IT-Sicherheits-Check auf dieser Website?', 'Der IT-Sicherheits-Check ist ein Selbsttest mit zehn Fragen und gibt in zwei Minuten eine erste Einschätzung. Der Jahrescheck geht weiter: Dabei wird wirklich nachgesehen, und zwar an den Geräten, in den Konten und in der Sicherung.' ),
					array( 'Was mache ich mit Punkten, die ich nicht beantworten kann?', 'Aufschreiben und nachfragen. Wer zum Beispiel nicht weiß, ob das Backup zurückgespielt werden kann, hat damit schon den wichtigsten Punkt für die Liste gefunden.' ),
					array( 'Macht ME-IT den Jahrescheck für uns?', 'Ja. Für Betriebe und Ordinationen in Hallein, Salzburg und im Tennengau gehen wir die Punkte gemeinsam mit Ihnen durch und sagen Ihnen, was dringend ist und was warten kann. Auf Wunsch bekommen Sie das Ergebnis auch schriftlich.' ),
				)
			),
			meit_b_p( 'Sie möchten die zehn Punkte nicht alleine durchgehen? Wir sehen uns Ihre IT an und sagen Ihnen ehrlich, wo Sie stehen.' ),
			meit_b_buttons(
				array(
					array( 'Jahrescheck anfragen', $home . '/contact/' ),
					array( 'Alle kostenlosen IT-Tools', $home . '/it-sicherheit-testen/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Datenschutz-Grundverordnung (DSGVO), Art. 32: Sicherheit der Verarbeitung', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
					array( 'Unternehmensserviceportal (USP): Aufbewahrungspflicht', 'https://www.usp.gv.at/steuern-finanzen/steuerliche-gewinnermittlung/weitere-informationen-zur-steuerlichen-gewinnermittlung/betriebliches-rechnungswesen/aufbewahrungspflicht.html' ),
					array( 'Microsoft: Ende des Supports für Windows 10', 'https://www.microsoft.com/de-at/windows/end-of-support' ),
					array( 'Microsoft Support: End of support for Office 2016 and Office 2019', 'https://support.microsoft.com/KB/5002369' ),
					array( 'Microsoft Learn: Windows Server 2016 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/windows-server-2016' ),
					array( 'CERT.at: Warnungen', 'https://www.cert.at/de/meldungen/warnungen/' ),
					array( 'WKO: Cyber-Security-Hotline (Sofortmaßnahmen bei Verschlüsselungstrojanern)', 'https://www.wko.at/it-sicherheit/cyber-security-hotline' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Windows Server 2016: Support-Ende */

	$posts['windows-server-2016-support-ende'] = array(
		'title'    => 'Support-Ende von Windows Server 2016 am 12. Jänner 2027: Was Betriebe jetzt tun sollten',
		'category' => array( 'IT-Betreuung', 'it-betreuung' ),
		'image'    => 'ratgeber-windows-server-2016',
		'excerpt'  => 'Stichtag 12. Jänner 2027: das letzte reguläre Sicherheitsupdate für Windows Server 2016. Welche Server betroffen sind, welche Wege es gibt (Upgrade, neuer Server, Cloud oder Zusatz-Updates) und wie Sie den Umstieg planen.',
		'meta'     => array(
			'_meit_seo_title' => 'Windows Server 2016: Support-Ende am 12.1.2027 | ME-IT',
			'_meit_meta_desc' => 'Support-Ende für Windows Server 2016 am 12. Jänner 2027. Ihre Möglichkeiten: Upgrade auf 2025, neuer Server, Cloud oder Zusatz-Updates (ESU).',
		),
		'content'  => meit_b_join(
			meit_b_answer( meit_b_wechsel( '2027-01-12', 'Stichtag ist der <strong>12. Jänner 2027</strong>: An diesem Tag liefert Microsoft das letzte reguläre Sicherheitsupdate für Windows Server 2016. Danach gibt es Updates nur noch über das kostenpflichtige Zusatzprogramm ESU, und das für höchstens drei Jahre.', 'Stichtag war der <strong>12. Jänner 2027</strong>: An diesem Tag hat Microsoft das letzte reguläre Sicherheitsupdate für Windows Server 2016 geliefert. Seither gibt es Updates nur noch über das kostenpflichtige Zusatzprogramm ESU, und das für höchstens drei Jahre.' ) . ' Betriebe haben vier Möglichkeiten: <strong>auf Windows Server 2025 aktualisieren</strong>, <strong>auf einen neuen Server umziehen</strong>, <strong>Dienste in die Cloud verlagern</strong> oder mit <strong>ESU</strong> Zeit gewinnen.' ),
			// Erscheint von selbst ab dem Tag nach dem Stichtag (Block-Einstellung „Anzeigen ab“).
			meit_b_zeit( meit_b_note( '<strong>Der Stichtag ist vorbei.</strong> Läuft bei Ihnen noch ein Windows Server 2016? Dann zählt jetzt zweierlei: den Server absichern (siehe <a href="#spaeter">Wenn der Umstieg erst später möglich ist</a>) und den Umstieg fix einplanen. <a href="' . $home . '/contact/">Wir helfen bei beidem</a>.' ), '2027-01-13' ),
			meit_b_p( 'Ein Server mit Windows Server 2016 läuft nach dem Stichtag weiter wie bisher. Genau das macht die Sache tückisch: Niemand merkt, dass Sicherheitslücken ab dann offen bleiben. Und anders als ein einzelner PC ist der Server das Herz des Betriebs: Dort liegen die Dateien, die Datenbank der Branchensoftware und die Anmeldungen aller Mitarbeiterinnen und Mitarbeiter.' ),
			meit_b_h( 'Support-Ende am 12. Jänner 2027: Was fällt weg?' ),
			meit_b_p( 'Windows Server 2016 ist im Oktober 2016 erschienen. Neue Funktionen gibt es schon seit Jänner 2022 nicht mehr, seither kamen nur noch Sicherheitsupdates. Microsoft hält fest: Der erweiterte Support für Windows Server 2016 endet gemäß der Lifecycle-Richtlinie am 12. Jänner 2027. Der Tag ' . meit_b_wechsel( '2027-01-12', 'ist', 'war' ) . ' ein Dienstag und damit der monatliche Update-Tag von Microsoft.' ),
			meit_b_list(
				array(
					'<strong>Keine Sicherheitsupdates mehr:</strong> Neu entdeckte Lücken bleiben offen, außer der Server ist für die Zusatz-Updates (ESU) angemeldet.',
					'<strong>Keine Fehlerbehebungen</strong> mehr.',
					'<strong>Kein technischer Support</strong> von Microsoft, wenn etwas nicht funktioniert.',
				)
			),
			meit_b_p( 'Fragen Sie auch bei den Herstellern Ihrer Branchensoftware, Ihres Virenschutzes und Ihres Backup-Programms nach, wie lange diese Windows Server 2016 noch unterstützen.' ),
			meit_b_p( 'Für Betriebe kommt etwas dazu: Wer personenbezogene Daten verarbeitet, muss sie nach der DSGVO mit geeigneten technischen Maßnahmen schützen. Ein Server ohne Sicherheitsupdates passt dazu schlecht. Auch Cyberversicherer fragen typischerweise, ob noch Systeme ohne Hersteller-Support im Einsatz sind. Mehr dazu in unserem <a href="' . $home . '/cyberversicherung/">Cyberversicherungs-Check</a>.' ),
			meit_b_h( 'Welche Server sind betroffen?' ),
			meit_b_p( 'Das Support-Ende gilt für alle Ausgaben von Windows Server 2016: Standard, Datacenter und Essentials, die Ausgabe für kleine Betriebe. Es betrifft auch virtuelle Server: Auf einem Gerät laufen oft mehrere Windows-Server nebeneinander, und jeder hat seine eigene Version.' ),
			meit_b_h( 'So finden Sie die Version heraus', 3 ),
			meit_b_list(
				array(
					'Am Server anmelden und die Windows-Taste zusammen mit R drücken.',
					'<strong>winver</strong> eintippen und mit der Eingabetaste bestätigen.',
					'Im Fenster steht die Version. Bei Windows Server 2016 lautet sie „Version 1607“ mit der Buildnummer 14393.',
				),
				'',
				true
			),
			meit_b_p( 'Schauen Sie bei der Gelegenheit auch, was sonst noch auf dem Server läuft. Für einige Programme aus derselben Zeit ist der Support schon vorbei: für SQL Server 2016 sowie SharePoint Server 2016 und 2019 seit 14. Juli 2026, für Exchange Server 2016 und 2019 seit 14. Oktober 2025. Welche Fristen für Ihre Produkte gelten, zeigt unser <a href="' . $home . '/support-ende-check/">Support-Ende-Check</a>.' ),
			meit_b_h( 'Möglichkeit 1: Auf Windows Server 2025 aktualisieren' ),
			meit_b_p( 'Beim sogenannten In-Place-Upgrade wird das neue Betriebssystem über das alte installiert. Rollen, Einstellungen und Daten bleiben dabei erhalten. Laut Microsoft kann ein Server seit Windows Server 2025 bis zu vier Versionen auf einmal aufsteigen, direkt ab Windows Server 2012 R2. Der direkte Weg von 2016 auf 2025 ist also möglich, sofern der Server nicht Teil eines Clusters ist.' ),
			meit_b_p( 'Das klingt einfach, hat aber Grenzen:' ),
			meit_b_list(
				array(
					'<strong>Es braucht eine neue Lizenz.</strong> Anders als beim Umstieg von Windows 10 auf Windows 11 ist ein Server-Upgrade nicht kostenlos: Laut Microsoft erfordert jedes Upgrade von Windows Server eine eigene Lizenz.',
					'<strong>Nicht für den Domänencontroller.</strong> Für Server, die die Anmeldungen im Betrieb verwalten (Active Directory), empfiehlt Microsoft statt des In-Place-Upgrades eine Neuinstallation: einen neuen Server frisch aufsetzen, ihm die Aufgabe übertragen und den alten danach außer Dienst stellen.',
					'<strong>Die Hardware wird nicht jünger.</strong> Ein Server, der seit 2016 oder 2017 läuft, hat seine besten Jahre hinter sich. Ein neues Betriebssystem ändert daran nichts.',
					'<strong>Die Programme müssen mitspielen.</strong> Ob Ihre Branchensoftware unter Windows Server 2025 läuft, sagt Ihnen der Hersteller.',
				)
			),
			meit_b_tip( 'Vor jedem Upgrade: ein vollständiges Backup anlegen und die Wiederherstellung einmal wirklich ausprobieren. Geht beim Upgrade etwas schief, ist das Ihr Weg zurück.' ),
			meit_b_h( 'Möglichkeit 2: Neuer Server und Umzug' ),
			meit_b_p( 'Kommt ohnehin neue Hardware ins Haus, ist laut Microsoft die Migration der bessere Weg: Der neue Server wird sauber aufgesetzt, dann ziehen die Aufgaben Schritt für Schritt um (Anmeldung, Dateien, Drucker, Branchensoftware). Der alte Server läuft so lange weiter, bis alles getestet ist.' ),
			meit_b_p( 'Der Vorteil: Es gibt jederzeit einen Weg zurück, und Altlasten aus vielen Jahren bleiben auf dem alten Gerät. Oft lohnt es sich, bei der Gelegenheit zu <a href="' . $home . '/virtualisierung/">virtualisieren</a>. Dann laufen mehrere Server getrennt voneinander auf einem Gerät und lassen sich als Ganzes sichern und wiederherstellen. Bei der Auswahl des Geräts beraten wir Sie gern, mehr dazu unter <a href="' . $home . '/hardware-verkauf/">Hardware-Verkauf</a>.' ),
			meit_b_h( 'Möglichkeit 3: Weniger eigener Server' ),
			meit_b_p( 'Nicht alles muss im eigenen Serverschrank laufen. Microsoft selbst nennt neben dem Upgrade auf Windows Server 2025 den Umzug in seine Cloud Azure als Alternative. Für kleine Betriebe ist oft ein anderer Schritt naheliegender: E-Mail und Kalender in Exchange Online, Dateien in SharePoint und OneDrive. Beides ist Teil von <a href="' . $home . '/windows-server-office-365/">Microsoft 365</a>.' ),
			meit_b_p( 'Ganz ohne Server geht es trotzdem oft nicht, etwa wenn die Branchensoftware einen braucht. Dann wird der Server aber kleiner und einfacher. Wichtig: Auch Daten in der Cloud brauchen ein eigenes Backup. Warum, lesen Sie im Artikel <a href="{{post:microsoft-365-backup}}">Microsoft 365 sichern</a>.' ),
			meit_b_h( 'Möglichkeit 4: Mit Zusatz-Updates (ESU) Zeit gewinnen' ),
			meit_b_p( 'ESU steht für „Extended Security Updates“, auf Deutsch erweiterte Sicherheitsupdates. Microsoft hat das Programm für Windows Server 2016 am 25. Februar 2026 angekündigt. ' . meit_b_wechsel( '2027-01-12', 'Es beginnt am 12. Jänner 2027', 'Es hat am 12. Jänner 2027 begonnen' ) . ' und läuft höchstens drei Jahre, also bis Jänner 2030.' ),
			meit_b_list(
				array(
					'Microsoft bietet zwei Wege: Der Server wird über <strong>Azure Arc</strong> mit Microsofts Cloud verbunden, oder die ESU-Lizenzen werden über ein Volumenlizenzprogramm gekauft und mit einem Aktivierungsschlüssel eingespielt. Microsoft empfiehlt den Weg über Azure Arc.',
					'Abgerechnet wird laufend über ein Azure-Abo. Daneben gibt es laut Microsoft eine jährliche Abrechnung über Volumenlizenzverträge.',
					'Als Zielgruppe nennt Microsoft berechtigte Kunden mit <strong>Software Assurance</strong>. Ob Ihre Lizenz dafür infrage kommt, muss vorab geklärt werden, denn bei Servern, deren Lizenz zusammen mit dem Gerät gekauft wurde, ist das nicht selbstverständlich.',
					'Es kommen nur Sicherheitsupdates, keine neuen Funktionen.',
				)
			),
			meit_b_p( 'Preise nennen wir hier bewusst keine: Sie hängen vom Lizenzvertrag und vom Server ab. Verbindlich ist, was Microsoft oder Ihr Lizenzpartner anbietet.' ),
			meit_b_note( 'ESU ist eine Überbrückung, keine Lösung. Die Zusatz-Updates kosten laufend Geld, die Hardware wird dabei älter, und spätestens 2030 stehen Sie vor derselben Entscheidung. Sinnvoll ist ESU, wenn der Umstieg nicht rechtzeitig machbar ist, etwa weil die Branchensoftware noch nicht für den neuen Server freigegeben ist.' ),
			meit_b_h( 'Lizenzen: Woran viele nicht denken' ),
			meit_b_p( 'Ein neuer Windows Server braucht nicht nur eine neue Serverlizenz. Die Ausgaben Standard und Datacenter werden nach Prozessorkernen lizenziert. Pro physischem Server sind es mindestens 16 Kernlizenzen. Dazu kommen die Zugriffslizenzen, kurz CALs, für jede Person oder jedes Gerät, das auf den Server zugreift.' ),
			meit_b_p( 'Der Haken: CALs gelten laut Microsoft für dieselbe oder eine ältere Version der Serversoftware. Mit CALs für Windows Server 2016 dürfen Sie also nicht auf einen Windows Server 2025 zugreifen. Sie müssen ebenfalls erneuert werden. Auch Lizenzen für den Remotedesktop (RDS-CALs) einer älteren Version dürfen laut Microsoft nicht für den Zugriff auf eine neuere Serverversion verwendet werden.' ),
			meit_b_p( 'Rechnen Sie diese Posten von Anfang an mit ein, dann gibt es beim Angebot keine Überraschung.' ),
			meit_b_h( 'Wie lange hält der Nachfolger?' ),
			meit_b_table(
				array( 'Version', 'Sicherheitsupdates bis' ),
				array(
					array( 'Windows Server 2016', '12. Jänner 2027' ),
					array( 'Windows Server 2019', '9. Jänner 2029' ),
					array( 'Windows Server 2022', '14. Oktober 2031' ),
					array( 'Windows Server 2025', '14. November 2034' ),
				),
				'Ende des erweiterten Supports laut Microsoft, Stand Dezember 2026.',
				'meit-compare meit-compare--plain',
				''
			),
			meit_b_p( 'Wer jetzt umsteigt, sollte gleich auf Windows Server 2025 gehen. Bei Windows Server 2019 stünde schon im Jänner 2029 das nächste Support-Ende an.' ),
			meit_b_h( 'So planen Sie den Umstieg' ),
			$todo(
				array(
					'Alle Server auflisten (auch die virtuellen) und mit winver die Version prüfen',
					'Aufschreiben, was jeder Server macht: Anmeldung, Dateien, Branchensoftware, Datenbank, Drucker, Fernzugriff',
					'Beim Hersteller der Branchensoftware nachfragen, welche Windows-Server-Version unterstützt wird',
					'Alter und Zustand der Hardware prüfen: Upgrade oder neuer Server?',
					'Lizenzen klären: Serverlizenz, Zugriffslizenzen (CALs), Remotedesktop',
					'Entscheiden, was in die Cloud wandern kann',
					'Backup prüfen und eine Wiederherstellung testen, bevor etwas umgestellt wird',
					'Die Umstellung in eine ruhige Zeit legen, also abends oder am Wochenende, und danach alles durchtesten',
					'Den alten Server erst abschalten, wenn alles läuft, und die Datenträger sicher löschen',
				)
			),
			meit_b_wrap( 'heading', array( 'anchor' => 'spaeter' ), '<h2 class="wp-block-heading" id="spaeter">Wenn der Umstieg erst später möglich ist</h2>' ),
			meit_b_p( meit_b_wechsel( '2027-01-12', 'Am Stichtag schaltet sich nichts ab.', 'Am Stichtag hat sich nichts abgeschaltet.' ) . ' Das Risiko wächst aber mit jeder Lücke, die danach bekannt wird und offen bleibt. Ist der Umstieg erst später möglich, senken diese Maßnahmen das Risiko. Ersetzen können sie die Updates aber nicht:' ),
			meit_b_list(
				array(
					'Den Server für die Zusatz-Updates (ESU) anmelden, wenn die Lizenz das erlaubt.',
					'Zugriffe aus dem Internet schließen: Den Remotedesktop (RDP) nie direkt ins Internet freigeben, Fernzugriff nur über ein VPN (mehr dazu unter <a href="' . $home . '/firewall-it-security/">Firewall &amp; IT-Security</a>).',
					'Den Server im Netzwerk abschotten: Erreichbar soll nur sein, was wirklich gebraucht wird.',
					'Backups täglich prüfen und eine Kopie so aufbewahren, dass ein Angreifer sie nicht löschen kann. Wie gut Ihre Sicherung aufgestellt ist, zeigt der <a href="' . $home . '/backup-check/">Backup-Check</a>.',
					'Den Server überwachen lassen, damit Auffälligkeiten rasch bemerkt werden, etwa mit <a href="' . $home . '/edr-mdr-soc/">EDR und einem Sicherheitsteam im Hintergrund</a>.',
				)
			),
			meit_b_h( 'Häufige Fragen zum Support-Ende von Windows Server 2016' ),
			meit_b_faq(
				array(
					array( 'Läuft mein Server nach dem 12. Jänner 2027 noch?', 'Ja, technisch ändert sich nichts. Der Server bekommt aber keine Sicherheitsupdates mehr und wird mit jeder neu entdeckten Lücke angreifbarer. Weil auf dem Server die wichtigsten Daten des Betriebs liegen, sollte das kein Dauerzustand sein.' ),
					array( 'Kann ich direkt von Windows Server 2016 auf 2025 aktualisieren?', 'Laut Microsoft ja: Seit Windows Server 2025 kann ein Server bis zu vier Versionen auf einmal aufsteigen, sofern er nicht Teil eines Clusters ist. Für Domänencontroller empfiehlt Microsoft aber eine frische Installation auf einem neuen Server. Und jedes Upgrade braucht eine eigene Lizenz.' ),
					array( 'Was kosten die Zusatz-Updates (ESU)?', 'Das hängt vom Lizenzvertrag und vom Server ab, deshalb nennen wir hier keine Zahlen. Fest steht: Abgerechnet wird laufend über Azure oder jährlich über einen Volumenlizenzvertrag, und ESU ist als Überbrückung für höchstens drei Jahre gedacht. Ob Ihr Betrieb die Voraussetzungen erfüllt, klären wir mit dem Lizenzpartner.' ),
					array( 'Gilt das auch für Windows Server 2016 Essentials?', 'Ja. Das Support-Ende am 12. Jänner 2027 gilt für alle Ausgaben, auch für Essentials. Zusatz-Updates (ESU) nennt Microsoft aber nur für die Ausgaben Standard und Datacenter. Für einen Essentials-Server sollten Sie den Umstieg deshalb rechtzeitig planen.' ),
					array( 'Brauche ich für den neuen Server neue Zugriffslizenzen (CALs)?', 'Ja. CALs gelten laut Microsoft nur für dieselbe oder eine ältere Version der Serversoftware. Für den Zugriff auf Windows Server 2025 brauchen Sie also passende CALs für 2025.' ),
					array( 'Was ist mit Windows Server 2019?', 'Dessen Support läuft noch bis 9. Jänner 2029. Neue Funktionen gibt es seit Jänner 2024 nicht mehr, Sicherheitsupdates schon. Eile ist nicht nötig. Planen Sie den Umstieg am besten zusammen mit der nächsten Hardware-Erneuerung ein.' ),
					array( 'Kann ME-IT den Umstieg übernehmen?', 'Ja, für Betriebe und Ordinationen in Hallein, Salzburg und im Tennengau. Wir machen die Bestandsaufnahme, klären Lizenzen und Hardware, stellen in einer Randzeit um und betreuen den neuen Server danach weiter.' ),
				)
			),
			meit_b_p( 'Sie wissen nicht genau, welche Server bei Ihnen laufen und wie alt sie sind? Wir machen die Bestandsaufnahme und sagen Ihnen, welcher Weg für Ihren Betrieb passt: Upgrade, neuer Server oder Cloud.' ),
			meit_b_buttons(
				array(
					array( 'Server-Umstieg anfragen', $home . '/contact/' ),
					array( 'Zum Support-Ende-Check', $home . '/support-ende-check/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Microsoft Windows Server Blog vom 25. Februar 2026: Planning ahead for Windows Server 2016 end of support', 'https://www.microsoft.com/en-us/windows-server/blog/2026/02/25/planning-ahead-for-windows-server-2016-end-of-support/' ),
					array( 'Microsoft: Extended Security Updates for SQL Server and Windows Server', 'https://www.microsoft.com/en-us/windows-server/extended-security-updates' ),
					array( 'Microsoft Learn: Windows Server 2016 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/windows-server-2016' ),
					array( 'Microsoft Learn: Product Lifecycle FAQ – Extended Security Updates', 'https://learn.microsoft.com/lifecycle/faq/extended-security-updates' ),
					array( 'Microsoft Learn: Domänencontroller auf eine neuere Version von Windows Server aktualisieren', 'https://learn.microsoft.com/windows-server/identity/ad-ds/deploy/upgrade-domain-controllers' ),
					array( 'Microsoft Learn: Remotedesktopdienste mit Clientzugriffslizenzen (RDS-CALs) lizenzieren', 'https://learn.microsoft.com/windows-server/remote/remote-desktop-services/rds-client-access-license' ),
					array( 'Microsoft Learn: Windows Server 2019 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/windows-server-2019' ),
					array( 'Microsoft Learn: SQL Server 2016 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/sql-server-2016' ),
					array( 'Microsoft Learn: SharePoint Server 2016 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/sharepoint-server-2016' ),
					array( 'Microsoft Learn: SharePoint Server 2019 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/sharepoint-server-2019' ),
					array( 'Microsoft Learn: Exchange Server 2016 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/exchange-server-2016' ),
					array( 'Microsoft Learn: Exchange Server 2019 – Lifecycle', 'https://learn.microsoft.com/lifecycle/products/exchange-server-2019' ),
					array( 'Microsoft Learn: Plan your Windows Server upgrade path', 'https://learn.microsoft.com/windows-server/get-started/install-upgrade-migrate' ),
					array( 'Microsoft Learn: Windows Server release information', 'https://learn.microsoft.com/windows/release-health/windows-server-release-info' ),
					array( 'Microsoft Licensing: Windows Server 2025 Licensing Guidance', 'https://www.microsoft.com/licensing/guidance/Windows-Server-2025' ),
					array( 'Microsoft Licensing: Windows Server', 'https://www.microsoft.com/en-us/licensing/product-licensing/windows-server' ),
					array( 'Datenschutz-Grundverordnung (DSGVO), Art. 32: Sicherheit der Verarbeitung', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ CEO-Fraud und Rechnungsbetrug */

	$posts['ceo-fraud-rechnungsbetrug'] = array(
		'title'    => 'CEO-Fraud und gefälschte Rechnungen: So schützen Sie Ihren Betrieb vor Überweisungsbetrug',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'ratgeber-ceo-fraud',
		'excerpt'  => 'Eine E-Mail vom Chef mit einer dringenden Überweisung, eine Rechnung mit neuer Bankverbindung: Für diese Betrugsmasche braucht es meist keinen Virus, nur einen glaubwürdigen Text. Woran Sie sie erkennen, welche Regeln schützen und was zu tun ist, wenn das Geld schon überwiesen wurde.',
		'meta'     => array(
			'_meit_seo_title' => 'CEO-Fraud & Rechnungsbetrug erkennen und verhindern | ME-IT',
			'_meit_meta_desc' => 'Gefälschte Chef-Mails und Rechnungen mit neuer IBAN: So erkennen Sie CEO-Fraud, diese Regeln schützen Ihren Betrieb, und das tun Sie im Ernstfall.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Beim CEO-Fraud und beim Rechnungsbetrug geben sich Betrüger als Chef oder als Lieferant mit „neuer Bankverbindung“ aus und bringen Mitarbeiter per E-Mail dazu, Geld auf ein fremdes Konto zu überweisen. Der wirksamste Schutz kostet nichts: <strong>Jede geänderte Bankverbindung und jede dringende Zahlungsanweisung wird telefonisch geprüft, und zwar unter einer Nummer, die Sie schon kennen.</strong> Dazu kommt das Vier-Augen-Prinzip bei Überweisungen.' ),
			meit_b_p( 'Für diese Masche braucht es meist keine Schadsoftware und keinen technischen Trick. Es reicht eine glaubwürdige Geschichte in einer gut gemachten E-Mail zum richtigen Zeitpunkt. Fachleute sprechen von „Business Email Compromise“, kurz BEC. CERT.at, das österreichische Computer-Notfallteam, hat im August 2026 vor einer Häufung solcher Betrugsversuche gewarnt.' ),
			meit_b_p( 'Wie verbreitet Betrug im Internet ist, zeigt der Cybercrime Report des Bundeskriminalamts: 2025 erfasste die Polizei in Österreich 31.001 Fälle von Internetbetrug, um 2,4 Prozent weniger als im Jahr davor, aber weiterhin auf hohem Niveau. Wie viele davon auf CEO-Fraud und Rechnungsbetrug entfallen, geht aus dieser Zahl nicht hervor.' ),
			meit_b_h( 'Drei typische Maschen' ),
			meit_b_h( '1. Der falsche Chef (CEO-Fraud)', 3 ),
			meit_b_p( 'Die Buchhaltung bekommt eine E-Mail, scheinbar von der Geschäftsführung: Es geht um eine vertrauliche, eilige Überweisung, und der Chef ist gerade „im Termin“ und nicht erreichbar. Angeschrieben werden gezielt jene Personen, die Zahlungen anweisen dürfen oder Zugang zu vertraulichen Informationen haben.' ),
			meit_b_h( '2. Die Rechnung mit neuer Bankverbindung', 3 ),
			meit_b_p( 'Ein bekannter Lieferant teilt mit, dass sich seine Kontonummer geändert hat. Offene und künftige Zahlungen sollen auf das neue Konto gehen. Die Nachricht stammt aber von Betrügern. Das Bundeskriminalamt beschreibt es so: Die Täter treten im Namen des echten Geschäftspartners auf und ersuchen, Zahlungen auf ein anderes Bankkonto als üblich zu überweisen. Oft werden auch echte Rechnungen abgefangen, meist PDF-Dateien, und nur die Kontodaten (IBAN) darin geändert.' ),
			meit_b_h( '3. Das gekaperte Postfach', 3 ),
			meit_b_p( 'Am schwersten zu erkennen ist der Betrug, wenn die Nachricht wirklich aus dem Postfach des Geschäftspartners oder aus Ihrem eigenen kommt. Haben Angreifer ein Postfach übernommen, lesen sie laut CERT.at unbemerkt mit, warten auf eine echte Rechnung und schleusen dann falsche Zahlungsanweisungen in die laufende Unterhaltung ein. Absender, Anrede, Verlauf: alles stimmt. Nur die Kontonummer nicht.' ),
			meit_b_h( 'Woran Sie den Betrug erkennen' ),
			meit_b_list(
				array(
					'<strong>Es eilt:</strong> Die Zahlung muss „heute noch“ hinaus.',
					'<strong>Es soll vertraulich bleiben:</strong> Niemand sonst soll davon wissen.',
					'<strong>Der Absender ist angeblich nicht erreichbar:</strong> im Termin, im Flugzeug, im Ausland.',
					'<strong>Eine Bankverbindung ändert sich.</strong>',
					'<strong>Die Absenderadresse weicht leicht ab:</strong> ein Buchstabe anders, eine andere Endung.',
					'<strong>Der übliche Ablauf wird umgangen:</strong> keine Bestellung, keine Freigabe, ein anderer Ansprechpartner.',
				)
			),
			meit_b_p( 'Verlassen Sie sich dabei nicht auf Sprache und Aufmachung. Gut gemachte Nachrichten sind fehlerfrei und treffen den richtigen Ton. Mehr dazu steht in unserem Artikel <a href="{{post:phishing-erkennen}}">Phishing erkennen</a>.' ),
			meit_b_h( 'Die wichtigste Regel: zurückrufen' ),
			meit_b_p( 'CERT.at empfiehlt, jede Bitte um Änderung von Zahlungs- oder Bankdaten und jede dringende Überweisungsanfrage telefonisch zu überprüfen: über eine bereits bekannte, hinterlegte Nummer, niemals über eine Nummer aus der E-Mail selbst. Das Bundeskriminalamt rät dasselbe: Für die Überprüfung soll unbedingt ein anderer Kommunikationsweg verwendet werden als jener, über den der Änderungswunsch gekommen ist.' ),
			meit_b_p( 'In der Praxis heißt das: nicht auf die E-Mail antworten und nicht die Telefonnummer aus der Signatur anrufen. Nehmen Sie die Nummer aus Ihren Stammdaten, vom letzten Lieferschein oder aus dem Vertrag.' ),
			meit_b_tip( 'Legen Sie die Regel schriftlich fest und sagen Sie Ihrem Team ausdrücklich: Wer bei einer Zahlungsanweisung zurückruft und nachfragt, macht alles richtig, auch wenn er damit den Chef im Termin stört. Betrüger rechnen damit, dass sich das niemand traut.' ),
			meit_b_h( 'Weitere Schutzmaßnahmen' ),
			meit_b_h( 'Im Ablauf', 3 ),
			meit_b_list(
				array(
					'<strong>Vier-Augen-Prinzip:</strong> Bei Überweisungen gibt nie dieselbe Person frei, die sie auch ausführt. Das empfehlen CERT.at und die Wirtschaftskammer.',
					'<strong>Stammdaten schützen:</strong> Die Bankverbindung eines Lieferanten ändert nur, wer dafür zuständig ist, und erst nach dem Rückruf.',
					'<strong>Keine Ausnahmen bei Eile:</strong> Auch dringende Zahlungen laufen über denselben Weg wie alle anderen.',
					'<strong>Darüber reden:</strong> Zeigen Sie Ihrem Team, wie solche Nachrichten aussehen. Wer die Masche kennt, wird stutzig.',
				)
			),
			meit_b_h( 'In der Technik', 3 ),
			meit_b_list(
				array(
					'<strong>Zwei-Faktor-Anmeldung (MFA)</strong> für alle Postfächer. Dann reicht ein gestohlenes Passwort nicht, um mitzulesen. Wie das geht, steht im Artikel <a href="{{post:zwei-faktor-anmeldung}}">Zwei-Faktor-Anmeldung einrichten</a>.',
					'<strong>SPF, DKIM und DMARC</strong> für die eigene Domain, mit DMARC auf der strengen Einstellung „reject“. Damit wird es schwerer, Mails in Ihrem Namen zu fälschen. Ob das bei Ihnen eingerichtet ist, zeigt unser <a href="' . $home . '/e-mail-check/">E-Mail-Check</a>.',
					'<strong>Weiterleitungen einschränken:</strong> Automatische Weiterleitungen an fremde Adressen sollten gesperrt und neue Regeln im Postfach protokolliert werden. In einem übernommenen Postfach lesen Angreifer sonst unbemerkt mit.',
				)
			),
			meit_b_h( 'Hilft die Empfängerüberprüfung der Bank?' ),
			meit_b_p( 'Seit 9. Oktober 2025 vergleicht die Bank bei jeder SEPA-Überweisung in Euro vor der Freigabe den eingegebenen Empfängernamen mit dem tatsächlichen Kontoinhaber. Sie bekommen eines von vier Ergebnissen: Der Name stimmt überein, er stimmt nahezu überein, er stimmt nicht überein oder die Prüfung war nicht möglich.' ),
			meit_b_p( 'Das hilft gerade bei gefälschten Rechnungen: Gehört das „neue Konto des Lieferanten“ jemand ganz anderem, fällt das jetzt auf. Verlassen sollten Sie sich darauf trotzdem nicht:' ),
			meit_b_list(
				array(
					'Die Überweisung lässt sich auch bei einer Warnung durchführen. Wer unter Zeitdruck steht, klickt Hinweise leicht weg.',
					'Bei Sammelüberweisungen können Unternehmen auf die Prüfung verzichten.',
					'Für Überweisungen in anderen Währungen oder in Länder außerhalb des Europäischen Wirtschaftsraums gilt sie nicht.',
				)
			),
			meit_b_p( 'Die Wirtschaftskammer hält dazu fest: Unabhängig vom Ergebnis der Empfängerüberprüfung sollten die Maßnahmen zum Schutz vor betrügerischen Zahlungen beachtet werden. Der Rückruf bleibt also wichtig. Und zeigt die Bank „Name stimmt nicht überein“ an, überweisen Sie nicht, bevor das geklärt ist.' ),
			meit_b_h( 'Schon überwiesen? Jetzt zählt jede Minute' ),
			$todo(
				array(
					'Sofort die eigene Bank anrufen, damit sie versucht, die Zahlung zu stoppen oder zurückzuholen',
					'Betroffene Zugänge sperren und Passwörter ändern, vor allem beim E-Mail-Postfach',
					'Alles aufheben: E-Mails nicht löschen, Rechnungen, Überweisungsbelege und Uhrzeiten festhalten',
					'Anzeige erstatten (das geht bei jeder Polizeiinspektion)',
					'Den echten Geschäftspartner informieren',
					'Von der IT prüfen lassen, ob ein Postfach übernommen wurde: Weiterleitungen, Regeln, fremde Anmeldungen',
				)
			),
			meit_b_p( 'So rät es auch das Bundeskriminalamt: schnellstmöglich die überweisende Bank kontaktieren, um das Geld zurückzufordern, betroffene Zugänge sperren, den Vorfall dokumentieren und Anzeige erstatten. Versprechen kann Ihnen niemand, dass das Geld zurückkommt. Aber je früher die Bank Bescheid weiß, desto eher kann sie etwas tun.' ),
			meit_b_p( 'Die Meldestelle für Internetkriminalität des Bundeskriminalamts erreichen Sie unter against-cybercrime@bmi.gv.at. Mitglieder der Wirtschaftskammer können außerdem rund um die Uhr die Cyber-Security-Hotline der WKO unter 0800 888 133 anrufen.' ),
			meit_b_h( 'Häufige Fragen zu CEO-Fraud und Rechnungsbetrug' ),
			meit_b_faq(
				array(
					array( 'Was ist der Unterschied zwischen CEO-Fraud und Phishing?', 'Phishing will meist Zugangsdaten abgreifen oder Schadsoftware einschleusen. Beim CEO-Fraud und beim Rechnungsbetrug geht es direkt ums Geld: Jemand soll eine Überweisung auslösen. Oft hängt beides zusammen: Mit einem per Phishing gestohlenen Passwort lesen Betrüger im Postfach mit und bereiten den Betrug vor.' ),
					array( 'Trifft das auch kleine Betriebe?', 'Ja. Die Masche funktioniert überall, wo Rechnungen per E-Mail kommen und jemand Überweisungen durchführt. In kleinen Betrieben gibt außerdem oft eine Person allein Zahlungen frei, und dann fehlt der zweite Blick.' ),
					array( 'Die Bank zeigt „Name stimmt nicht überein“. Was tun?', 'Nicht überweisen, bevor das geklärt ist. Rufen Sie den Empfänger unter der bekannten Nummer an und fragen Sie nach. Manchmal ist der Grund harmlos, etwa ein abweichender Firmenwortlaut. Bestätigen sollte das aber der echte Geschäftspartner.' ),
					array( 'Bekommen wir das Geld zurück?', 'Das lässt sich nicht versprechen. Entscheidend ist, dass Sie Ihre Bank sofort informieren: Sie kann versuchen, die Zahlung zu stoppen oder zurückzuholen. Erstatten Sie außerdem Anzeige.' ),
					array( 'Zahlt eine Cyberversicherung solche Schäden?', 'Das hängt vom Vertrag ab. Ob und unter welchen Bedingungen Überweisungsbetrug mitversichert ist, steht in den Versicherungsbedingungen. Fragen Sie Ihren Versicherer oder Makler. Was Versicherer bei der IT typischerweise voraussetzen, zeigt unser <a href="' . $home . '/cyberversicherung/">Cyberversicherungs-Check</a>.' ),
					array( 'Wie kann ME-IT dabei helfen?', 'Wir sichern Ihre Postfächer mit Zwei-Faktor-Anmeldung ab, richten SPF, DKIM und DMARC ein, sperren unerwünschte Weiterleitungen und prüfen nach einem Vorfall, ob ein Postfach übernommen wurde. Die Regeln für Zahlungen legen Sie fest, und wir sorgen dafür, dass die Technik dazu passt.' ),
				)
			),
			meit_b_p( 'Möchten Sie wissen, wie gut Ihre E-Mail-Adressen gegen Fälschung geschützt sind? Oder möchten Sie Ihr Team einmal an echten Beispielen üben lassen? Beides geht gleich hier, kostenlos und ohne Anmeldung.' ),
			meit_b_buttons(
				array(
					array( 'E-Mail-Check starten', $home . '/e-mail-check/' ),
					array( 'Zum Phishing-Test', $home . '/phishing-test/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'CERT.at: Häufung von Betrugsversuchen durch Business Email Compromise (BEC), 26. August 2026', 'https://www.cert.at/de/aktuelles/2026/8/vermehrt-betrugsversuche-durch-business-email-compromise-bec' ),
					array( 'Bundeskriminalamt: Präventionsinformation „Gemeinsam.Sicher“ (veröffentlicht von der WKO)', 'https://www.wko.at/oe/it-sicherheit/gemeinsam-sicher-praevention.pdf' ),
					array( 'WKO: Cybersicherheit für Unternehmen', 'https://www.wko.at/it-sicherheit/cybersicherheit-fuer-unternehmen' ),
					array( 'WKO Oberösterreich: Elektronischer Betrug', 'https://www.wko.at/ooe/news/elektronischer-betrug' ),
					array( 'WKO: EU-Instant-Payment-Verordnung und Empfängerüberprüfung', 'https://www.wko.at/oe/bank-versicherung/eu-instant-payment-verordnung' ),
					array( 'Wiener Wirtschaft vom 19. Februar 2026: Interview mit dem Bundeskriminalamt', 'https://www.wko.at/wien/news/wiener-wirtschaft-2026-19-02-2026-4.pdf' ),
					array( 'Bundeskriminalamt: Cybercrime Report 2025 (Internetbetrug, Meldestelle against-cybercrime@bmi.gv.at)', 'https://www.bundeskriminalamt.at/306/files/307-2026-ccr-2025-a4-v20260812-bf.pdf' ),
					array( 'WKO: Cyber-Security-Hotline', 'https://www.wko.at/it-sicherheit/cyber-security-hotline' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Windows 10 nach dem Support-Ende */

	$posts['windows-10-support-ende'] = array(
		'title'    => 'Windows 10 nach dem Support-Ende: Windows 11, Zusatz-Updates oder neuer PC?',
		'category' => array( 'IT-Betreuung', 'it-betreuung' ),
		'image'    => 'ratgeber-windows10',
		'excerpt'  => 'Seit 14. Oktober 2025 bekommt Windows 10 keine regulären Sicherheitsupdates mehr. Was das für PCs im Betrieb und zuhause bedeutet, wie lange die Zusatz-Updates (ESU) noch helfen und wie Sie prüfen, ob Ihr Gerät Windows 11 schafft.',
		'meta'     => array(
			'_meit_seo_title' => 'Windows 10 Support-Ende: Was jetzt zu tun ist | ME-IT',
			'_meit_meta_desc' => 'Windows 10 bekommt seit 14. Oktober 2025 keine regulären Updates mehr. Ihre Möglichkeiten: kostenlos auf Windows 11 umsteigen, ESU nutzen oder neuer PC.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Der Support für Windows 10 ist am <strong>14. Oktober 2025</strong> ausgelaufen. Seither liefert Microsoft keine regulären Sicherheitsupdates mehr. Sie haben drei Möglichkeiten: <strong>kostenlos auf Windows 11 umsteigen</strong>, wenn der PC die Anforderungen erfüllt, mit den <strong>Zusatz-Updates (ESU)</strong> Zeit gewinnen (bei Privatgeräten längstens bis 12. Oktober 2027) oder <strong>das Gerät ersetzen</strong>.' ),
			meit_b_p( 'Ein PC mit Windows 10 läuft weiter wie bisher. Genau das macht die Sache tückisch: Man merkt nicht, dass Sicherheitslücken nicht mehr geschlossen werden. In vielen Betrieben und Haushalten stehen deshalb noch solche Geräte: der PC am Empfang, der Rechner an der Maschine oder der Laptop, „der eh noch gut geht“.' ),
			meit_b_h( 'Was bedeutet das Support-Ende konkret?' ),
			meit_b_p( 'Microsoft beschreibt es so: PCs mit Windows 10 funktionieren weiterhin, erhalten aber keine Software- und Funktionsupdates, keine Sicherheitsupdates und keinen technischen Support mehr. Das Gerät wird dadurch anfälliger für Viren und Schadsoftware.' ),
			meit_b_list(
				array(
					'<strong>Keine Sicherheitsupdates:</strong> Neu entdeckte Lücken bleiben offen, außer das Gerät ist für die Zusatz-Updates (ESU) registriert.',
					'<strong>Keine neuen Funktionen</strong> und keine Fehlerbehebungen.',
					'<strong>Kein technischer Support</strong> von Microsoft.',
					'<strong>Ein Virenschutz ersetzt die Updates nicht:</strong> Er kann helfen, reicht laut Microsoft aber nicht aus. Ohne Sicherheitsupdates bleibt das Betriebssystem neuen Bedrohungen ausgesetzt.',
				)
			),
			meit_b_p( 'Für Betriebe kommt etwas dazu: Wer personenbezogene Daten verarbeitet, muss sie nach der DSGVO mit geeigneten technischen Maßnahmen schützen. Ein Betriebssystem ohne Sicherheitsupdates passt dazu schlecht. Auch Cyberversicherer fragen typischerweise, ob noch Systeme ohne Hersteller-Support im Einsatz sind. Mehr dazu in unserem <a href="' . $home . '/cyberversicherung/">Cyberversicherungs-Check</a>.' ),
			meit_b_h( 'Möglichkeit 1: Auf Windows 11 umsteigen' ),
			meit_b_p( 'Das Upgrade von Windows 10 Home oder Pro auf die entsprechende Edition von Windows 11 ist laut Microsoft kostenlos. Voraussetzung: Der PC erfüllt die Mindestanforderungen, und Windows 10 ist mindestens in Version 2004 installiert.' ),
			meit_b_table(
				array( 'Bauteil', 'Mindestanforderung für Windows 11' ),
				array(
					array( 'Prozessor', '1 GHz oder schneller, mindestens 2 Kerne, kompatibler 64-Bit-Prozessor' ),
					array( 'Arbeitsspeicher', '4 GB' ),
					array( 'Speicherplatz', '64 GB' ),
					array( 'Systemfirmware', 'UEFI mit aktivierbarem „Sicherem Start“ (Secure Boot)' ),
					array( 'TPM', 'Trusted Platform Module (TPM) Version 2.0' ),
					array( 'Grafik', 'DirectX 12 oder höher mit WDDM-2.0-Treiber' ),
					array( 'Bildschirm', '720p, größer als 9 Zoll' ),
				),
				'Mindestanforderungen laut Microsoft, Stand Dezember 2026.',
				'meit-compare meit-compare--plain',
				''
			),
			meit_b_p( 'Bei älteren Geräten fehlt meist TPM 2.0, oder der Prozessor wird nicht unterstützt. Manchmal ist TPM vorhanden, aber in den UEFI-Einstellungen ausgeschaltet. Dann genügt es, die Funktion einzuschalten.' ),
			meit_b_p( 'Ob Ihr PC geeignet ist, zeigt die kostenlose App <strong>„PC-Integritätsprüfung“</strong> von Microsoft. Oder Sie schauen unter Einstellungen → Update &amp; Sicherheit → Windows Update nach: Ist das Gerät geeignet, wird das Upgrade dort angeboten.' ),
			meit_b_tip( 'Vor dem Umstieg: Daten sichern und klären, ob die wichtigen Programme und Geräte mitspielen (Branchensoftware, ältere Drucker, Kartenleser). Der Hersteller sagt Ihnen, ab welcher Version Windows 11 unterstützt wird. Und: 4 GB Arbeitsspeicher erfüllen zwar die Mindestanforderung, für den Büroalltag raten wir zu deutlich mehr.' ),
			meit_b_h( 'Möglichkeit 2: Mit Zusatz-Updates (ESU) Zeit gewinnen' ),
			meit_b_p( 'ESU steht für „Extended Security Updates“, auf Deutsch erweiterte Sicherheitsupdates. Registrierte Geräte bekommen weiterhin kritische und wichtige Sicherheitsupdates, aber keine neuen Funktionen. Gedacht ist das als Überbrückung, bis der Umstieg erledigt ist.' ),
			meit_b_h( 'Für Privatgeräte', 3 ),
			meit_b_list(
				array(
					'Das Programm läuft bis <strong>12. Oktober 2027</strong>. Registrieren können Sie sich bis dahin jederzeit.',
					'Voraussetzung sind Windows 10 in Version 22H2 und ein Microsoft-Konto.',
					'Im Europäischen Wirtschaftsraum, also auch in Österreich, kostet ESU nichts extra, solange Sie mit dem Microsoft-Konto am PC angemeldet bleiben. Wer lieber ein lokales Konto verwendet, kann laut Microsoft einmalig 30 US-Dollar bzw. den Gegenwert in der Landeswährung zahlen.',
					'Eine ESU-Lizenz gilt für bis zu zehn Geräte.',
					'Die Registrierung finden Sie unter Einstellungen → Update &amp; Sicherheit → Windows Update.',
				)
			),
			meit_b_h( 'Für Firmengeräte', 3 ),
			meit_b_p( 'Das Programm für Privatanwender darf laut Microsoft nicht im geschäftlichen Umfeld verwendet werden. Für Geräte, die mit einer Domäne (Active Directory) oder mit Microsoft Entra verbunden sind oder zentral verwaltet werden, wird die Registrierung gar nicht angeboten. Für Organisationen gibt es ein eigenes, kostenpflichtiges ESU-Programm. Es wird pro Gerät und Jahr abgerechnet und lässt sich höchstens bis 10. Oktober 2028 verlängern.' ),
			meit_b_note( 'ESU ändert nichts daran, dass Windows 10 ein Auslaufmodell ist. Nutzen Sie die gewonnene Zeit für den Umstieg und nicht dafür, das Thema noch einmal zu verschieben.' ),
			meit_b_h( 'Möglichkeit 3: Gerät ersetzen' ),
			meit_b_p( 'Erfüllt der PC die Anforderungen nicht, bleibt auf Dauer nur der Tausch. Das muss nicht bei allen Geräten gleichzeitig passieren: Mit ESU lässt sich der Austausch staffeln. Hilfreich ist eine Liste aller Geräte mit Alter, Ausstattung und Aufgabe. Dann sehen Sie schnell, was auf Windows 11 umgestellt werden kann und was ersetzt werden sollte.' ),
			meit_b_p( 'Bevor ein altes Gerät weitergegeben oder entsorgt wird, müssen die Daten darauf sicher gelöscht werden. Das gilt gerade bei Firmengeräten mit Kunden- oder Patientendaten.' ),
			meit_b_h( 'Und Office? Auch hier laufen Fristen' ),
			meit_b_list(
				array(
					'<strong>Microsoft 365 Apps</strong> laufen auf Windows 10 weiter und bekommen dort noch bis 10. Oktober 2028 Sicherheitsupdates. Microsoft empfiehlt trotzdem dringend den Umstieg auf Windows 11.',
					'<strong>Office 2016 und Office 2019:</strong> Der Support ist auf allen Betriebssystemen beendet. Die Programme starten weiterhin, bekommen aber keine Updates mehr.',
					'<strong>Office 2021</strong> wurde auf Windows 11 nur bis Oktober 2026 unterstützt.',
					'<strong>Office 2024</strong> wird auf Windows 11 bis Oktober 2029 unterstützt. Auf Windows 10 gibt es dafür keinen Support mehr.',
				)
			),
			meit_b_p( 'Welche Fristen für Ihre Windows-, Server- und Office-Versionen gelten, zeigt unser <a href="' . $home . '/support-ende-check/">Support-Ende-Check</a>. Er nennt für jedes Produkt das Datum und gibt eine Empfehlung.' ),
			meit_b_h( 'So gehen Sie jetzt vor' ),
			$todo(
				array(
					'Alle Geräte mit Windows 10 auflisten, auch den PC im Lager, an der Maschine und im Homeoffice',
					'Für jedes Gerät prüfen, ob es Windows 11 schafft (PC-Integritätsprüfung)',
					'Daten sichern, bevor etwas umgestellt wird',
					'Klären, ob Branchensoftware, Drucker und Zusatzgeräte unter Windows 11 laufen',
					'Geeignete Geräte auf Windows 11 umstellen',
					'Für alle anderen: ESU registrieren und den Austausch einplanen',
					'Die Office-Version gleich mitprüfen',
					'Alte Geräte erst nach dem sicheren Löschen der Daten weitergeben oder entsorgen',
				)
			),
			meit_b_h( 'Häufige Fragen zum Support-Ende von Windows 10' ),
			meit_b_faq(
				array(
					array( 'Kann ich Windows 10 einfach weiterverwenden?', 'Technisch ja, der PC funktioniert weiter. Ohne Sicherheitsupdates wird er aber mit jeder neu entdeckten Lücke angreifbarer. Für Geräte, mit denen Sie im Internet sind oder E-Mails lesen, ist das auf Dauer keine gute Idee. Mit ESU lässt sich die Zeit bis zum Umstieg überbrücken.' ),
					array( 'Kostet das Upgrade auf Windows 11 etwas?', 'Nein. Von Windows 10 Home oder Pro auf die entsprechende Edition von Windows 11 ist das Upgrade laut Microsoft kostenlos, wenn das Gerät die Mindestanforderungen erfüllt.' ),
					array( 'Wie lange gibt es noch Zusatz-Updates (ESU)?', 'Für Privatgeräte bis 12. Oktober 2027. Für Firmengeräte gibt es ein eigenes, kostenpflichtiges Programm, das sich höchstens bis 10. Oktober 2028 verlängern lässt.' ),
					array( 'Mein PC hat kein TPM 2.0. Was nun?', 'Lassen Sie zuerst prüfen, ob TPM nur ausgeschaltet ist. Dann lässt es sich in den UEFI-Einstellungen einschalten. Ist es nicht vorhanden oder wird der Prozessor nicht unterstützt, bleiben ESU als Überbrückung und danach ein neues Gerät.' ),
					array( 'Reicht ein guter Virenschutz statt der Updates?', 'Nein. Microsoft vergleicht es mit einem Schloss an der Tür: Der Virenschutz ist das Schloss, ohne Sicherheitsupdates bleibt aber der Türrahmen anfällig. Beides gehört zusammen.' ),
					array( 'Kann ME-IT den Umstieg übernehmen?', 'Ja. Für Betriebe und Privatkunden in Hallein, Salzburg und im Tennengau prüfen wir die Geräte, sichern die Daten, stellen geeignete PCs auf Windows 11 um und beraten bei neuen Geräten.' ),
				)
			),
			meit_b_p( 'Sie wissen nicht genau, welche Geräte bei Ihnen noch mit Windows 10 laufen? Wir machen die Bestandsaufnahme und sagen Ihnen, was sich umstellen lässt und was ersetzt werden sollte.' ),
			meit_b_buttons(
				array(
					array( 'Umstieg anfragen', $home . '/contact/' ),
					array( 'Zum Support-Ende-Check', $home . '/support-ende-check/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Microsoft: Ende des Supports für Windows 10', 'https://www.microsoft.com/de-at/windows/end-of-support' ),
					array( 'Microsoft: Erweiterte Sicherheitsupdates (ESU) für Windows 10', 'https://www.microsoft.com/de-at/windows/extended-security-updates' ),
					array( 'Microsoft: Windows 11 – Spezifikationen und Systemanforderungen', 'https://www.microsoft.com/de-at/windows/windows-11-specifications' ),
					array( 'Microsoft: So erhalten Sie Windows 11', 'https://www.microsoft.com/de-at/windows/get-windows-11' ),
					array( 'Microsoft Learn: Extended Security Updates (ESU) program for Windows 10', 'https://learn.microsoft.com/windows/whats-new/extended-security-updates' ),
					array( 'Microsoft Support: Aktivieren von TPM 2.0 auf Ihrem PC', 'https://support.microsoft.com/windows/enable-tpm-2-0-on-your-pc-1fd5a332-360d-4f46-a1e7-ae6b0c90645c' ),
					array( 'Datenschutz-Grundverordnung (DSGVO), Art. 32: Sicherheit der Verarbeitung', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ IT-Offboarding */

	$posts['it-offboarding-checkliste'] = array(
		'title'    => 'Mitarbeiter verlässt den Betrieb: Die IT-Checkliste fürs Offboarding',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'ratgeber-offboarding',
		'excerpt'  => 'Wenn jemand den Betrieb verlässt, bleiben oft Zugänge zum Postfach, zur Cloud und zum Fernzugang offen. Mit dieser Checkliste denken Sie an alles: von der Übergabe über Microsoft 365 bis zu den Passwörtern, die mehrere kannten.',
		'meta'     => array(
			'_meit_seo_title' => 'IT-Offboarding: Checkliste, wenn Mitarbeiter gehen | ME-IT',
			'_meit_meta_desc' => 'Mitarbeiter verlässt den Betrieb? Die IT-Checkliste fürs Offboarding: Zugänge sperren, Postfach übernehmen, Geräte zurückholen, Passwörter ändern.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Wenn ein Mitarbeiter den Betrieb verlässt, sollten <strong>spätestens am letzten Arbeitstag alle Zugänge gesperrt, gemeinsam genutzte Passwörter geändert und alle Geräte zurückgegeben</strong> werden. Das Postfach wird nicht gelöscht, sondern geregelt übergeben. Am sichersten gelingt das mit einer festen Checkliste, denn ein vergessenes Konto bleibt oft lange unbemerkt offen.' ),
			meit_b_p( 'Meistens geht es dabei gar nicht um Misstrauen. Das Problem sind Zugänge, an die niemand mehr denkt: das alte Microsoft-365-Konto, die Fernwartung, die noch auf dem privaten Laptop eingerichtet ist, das Lieferantenportal mit dem Passwort, das drei Kollegen kennen. Ein Konto, das niemand mehr benutzt, kontrolliert auch niemand. Meldet sich dort ein Fremder an, etwa mit einem Passwort aus einem Datenleck, fällt das lange nicht auf.' ),
			meit_b_note( 'Die Checkliste ist für kleine und mittlere Betriebe gedacht und gilt für jeden Austritt, ob Pension, Kündigung oder Ende eines Praktikums. Die Menüs in Microsoft 365 ändern sich regelmäßig; wir beschreiben deshalb, <strong>was</strong> zu tun ist, nicht jeden einzelnen Klick.' ),
			meit_b_h( 'Vor dem letzten Tag: Übergabe und Bestandsaufnahme' ),
			meit_b_p( 'Je früher Sie anfangen, desto ruhiger wird der letzte Tag. Klären Sie zuerst, <strong>was übergeben werden muss</strong>: laufende Aufträge, wichtige Mails und Dateien, Ansprechpartner bei Kunden und Lieferanten. Dateien, die nur auf dem eigenen Laptop, auf dem Desktop oder im persönlichen OneDrive liegen, gehören rechtzeitig in eine gemeinsame Ablage. Danach sucht sie sonst niemand mehr.' ),
			meit_b_p( 'Dann folgt die <strong>Liste aller Zugänge</strong>. Hier zeigt sich, ob beim Eintritt mitgeschrieben wurde. Denken Sie nicht nur an Windows und Microsoft 365, sondern auch an:' ),
			meit_b_list(
				array(
					'Fernzugang (VPN) und Fernwartungsprogramme',
					'Branchensoftware wie Praxis-, Warenwirtschafts- oder Buchhaltungsprogramm',
					'Berechtigungen im Online-Banking',
					'Portale von Herstellern, Lieferanten, Behörden und Versicherungen',
					'Website, Domain, Social-Media-Konten und Google-Unternehmensprofil',
					'Telefonanlage, Kopierer-PIN, Alarmanlage und Zutrittssystem',
				)
			),
			meit_b_p( 'Wichtig ist auch die Frage, <strong>welche Zugänge nur diese Person kannte</strong>. Das kann das Administratorkonto eines Programms sein oder der Zugang zum Webhosting. Diese Zugangsdaten werden vor dem Austritt übergeben und danach geändert.' ),
			meit_b_h( 'Am letzten Arbeitstag: Zugänge sperren' ),
			meit_b_p( 'Sperren heißt zunächst nicht löschen. Das Benutzerkonto wird für die Anmeldung gesperrt und das Passwort zurückgesetzt. Ebenso wichtig: <strong>alle laufenden Sitzungen beenden</strong>. Sonst bleiben Outlook und Teams auf dem Handy unter Umständen noch eine Zeit lang angemeldet, obwohl das Passwort längst geändert ist. Hinterlegte Methoden für die Zwei-Faktor-Anmeldung werden entfernt, etwa die Authenticator-App auf dem privaten Handy.' ),
			meit_b_p( 'Danach kommen die Zugänge außerhalb von Microsoft 365 an die Reihe, Punkt für Punkt nach der Liste: VPN, Branchensoftware, Portale, Online-Banking. Schlüssel, Zutrittskarten und Codes für Alarmanlage oder Tresor gehören ebenfalls dazu.' ),
			meit_b_p( 'Der am häufigsten vergessene Punkt sind <strong>Passwörter, die mehrere kannten</strong>: das Sammelpostfach, das Lieferantenportal, das WLAN für Mitarbeiter, der Admin-Zugang zur Firewall. Alles, was die ausscheidende Person kannte, wird geändert. Mit einem Passwort-Manager, in dem jedes Team nur seine eigenen Tresore sieht, geht das schneller, und Sie wissen genau, wer welches Passwort kannte. Wie gute Passwörter aussehen, zeigt unser <a href="' . $home . '/passwort-check/">Passwort-Check</a>.' ),
			meit_b_tip( 'Endet das Arbeitsverhältnis im Unfrieden, sperren Sie die Zugänge zeitgleich mit dem Gespräch: nicht Tage vorher, aber auch nicht erst danach. Stimmen Sie den Zeitpunkt vorher mit Ihrer IT ab; wir erledigen das gerne zum vereinbarten Termin.' ),
			meit_b_h( 'Microsoft 365: Postfach und Dateien übernehmen' ),
			meit_b_p( 'Mails von Kunden, Lieferanten oder Behörden kommen oft noch lange nach dem Austritt an die alte Adresse. Das Postfach sollte deshalb nicht einfach verschwinden. Bewährt hat sich, es in ein <strong>freigegebenes Postfach</strong> umzuwandeln: Die Nachfolge oder die Chefin sieht alle bisherigen und neuen Mails, ohne sich mit dem Konto der ausgeschiedenen Person anmelden zu müssen.' ),
			meit_b_p( 'Ein freigegebenes Postfach braucht bis 50 GB keine eigene Lizenz. Wichtig ist die Reihenfolge: erst umwandeln, solange die Lizenz noch zugewiesen ist, dann die Lizenz entfernen. Danach ist sie frei für den nächsten Mitarbeiter. Hat das Postfach ein Online-Archiv oder unterliegt es einer Aufbewahrungspflicht, gelten andere Regeln; das sollte vorher geprüft werden.' ),
			meit_b_p( 'Das Benutzerkonto selbst bleibt dabei bestehen: Microsoft weist ausdrücklich darauf hin, dass es für eine Weiterleitung oder ein freigegebenes Postfach gebraucht wird. Eine <strong>automatische Antwort</strong> informiert Absender für eine Übergangszeit, dass die Person nicht mehr im Betrieb ist, und nennt den neuen Ansprechpartner.' ),
			meit_b_p( 'Die Dateien im persönlichen <strong>OneDrive</strong> sehen Sie vor dem Löschen des Kontos durch und verschieben Wichtiges in die Team-Ablage. Ein gelöschtes Konto lässt sich in Microsoft 365 nur 30 Tage lang samt Daten wiederherstellen, danach ist es endgültig weg. Eine eigene <a href="{{post:microsoft-365-backup}}">Sicherung von Microsoft 365</a> schützt auch vor diesem Fall.' ),
			meit_b_p( 'Hat Ihr Betrieb die private Nutzung des dienstlichen Postfachs erlaubt, kann der Zugriff auf alte Mails rechtlich heikel sein. Klären Sie am besten noch vor dem Austritt gemeinsam, welche Mails privat sind und gelöscht oder mitgenommen werden (im Zweifel mit rechtlicher Beratung).' ),
			meit_b_h( 'Geräte zurücknehmen und sauber vorbereiten' ),
			meit_b_p( 'Laptop, Firmenhandy, Tablet, Sicherheitsschlüssel, USB-Sticks: Was beim Eintritt ausgegeben wurde, kommt gegen Liste zurück. Bevor ein Gerät an jemand anderen geht, werden die Daten gesichert und das Gerät neu aufgesetzt.' ),
			meit_b_p( 'Zwei Stolperfallen kommen dabei immer wieder vor. Bei <strong>Firmenhandys ohne zentrale Geräteverwaltung</strong> muss die Anmeldung mit Apple-ID bzw. Google-Konto entfernt werden, solange die Person noch da ist. Sonst bleibt das Gerät nach dem Zurücksetzen durch die Aktivierungssperre blockiert. Bei <strong>verschlüsselten Laptops</strong> (BitLocker) sollte der Wiederherstellungsschlüssel im Betrieb hinterlegt sein, damit niemand vor einem gesperrten Gerät steht.' ),
			meit_b_p( 'Wurden <strong>private Geräte</strong> dienstlich genutzt (etwa das eigene Handy für Mails und Teams), müssen die Firmendaten dort entfernt werden: Konto aus Outlook, Teams und OneDrive abmelden, heruntergeladene Firmendateien löschen. Mit einer Geräteverwaltung wie Microsoft Intune lassen sich die Firmendaten gezielt löschen, ohne private Fotos und Kontakte anzutasten.' ),
			meit_b_h( 'Danach: aufräumen und abschließen' ),
			meit_b_p( 'Nach der Übergangszeit werden Weiterleitung und automatische Antwort beendet und Konten, die niemand mehr braucht, unter Beachtung der Aufbewahrungsfristen gelöscht. Prüfen Sie auch, welche Dateien die Person mit Externen geteilt hat: Freigabe-Links aus OneDrive und SharePoint können sonst gültig bleiben. Und schauen Sie, ob die Nachfolge alle Rechte hat, die sie braucht.' ),
			meit_b_p( 'Halten Sie zum Schluss in wenigen Zeilen fest, wer was wann gesperrt, geändert und zurückgenommen hat. Das dauert ein paar Minuten und hilft, falls später Fragen auftauchen. Und beim nächsten Austritt haben Sie eine fertige Vorlage.' ),
			meit_b_tip( 'Der beste Zeitpunkt fürs Offboarding ist der erste Arbeitstag. Wer beim Eintritt notiert, welche Zugänge, Geräte und Schlüssel jemand bekommt, hat beim Austritt die Liste schon fertig und ist dann schnell durch.' ),
			meit_b_h( 'Checkliste zum Abhaken' ),
			$todo(
				array(
					'Übergabe geklärt: Aufträge, wichtige Mails, Dateien und Ansprechpartner',
					'Dateien aus persönlichen Ablagen in gemeinsame Ordner verschoben',
					'Liste aller Zugänge erstellt (auch Portale, Banking, Website und Telefonanlage)',
					'Zugangsdaten übergeben, die nur diese Person kannte',
					'Benutzerkonto gesperrt, Passwort zurückgesetzt, alle Sitzungen beendet',
					'Methoden für die Zwei-Faktor-Anmeldung entfernt',
					'VPN, Fernwartung und Branchensoftware gesperrt',
					'Gemeinsam genutzte Passwörter geändert',
					'Schlüssel, Zutrittskarten und Alarmcodes zurück bzw. geändert',
					'Postfach in ein freigegebenes Postfach umgewandelt, automatische Antwort eingerichtet',
					'Lizenz entfernt und für die Nachfolge frei',
					'Geräte zurück, Aktivierungssperre entfernt, BitLocker-Schlüssel vorhanden',
					'Firmendaten auf privaten Geräten entfernt',
					'Externe Freigaben geprüft, Kunden und Lieferanten informiert',
					'Nach der Übergangszeit: Weiterleitung beendet, Konto gelöscht, Ablauf festgehalten',
				)
			),
			meit_b_h( 'Häufige Fragen zum Offboarding' ),
			meit_b_faq(
				array(
					array( 'Sollen wir das Konto sofort löschen?', 'Nein. Sperren Sie es sofort, löschen Sie es aber erst, wenn Postfach und Dateien übernommen sind und die Übergangszeit vorbei ist. Für eine Weiterleitung oder ein freigegebenes Postfach muss das Konto ohnehin bestehen bleiben. Ein versehentlich gelöschtes Konto lässt sich in Microsoft 365 30 Tage lang wiederherstellen, danach nicht mehr.' ),
					array( 'Wie lange sollen Mails an die alte Adresse ankommen?', 'Eine feste Regel gibt es nicht. Sinnvoll ist eine Übergangszeit, in der eine automatische Antwort auf den neuen Ansprechpartner verweist und die Nachfolge das Postfach liest. Informieren Sie wichtige Kunden und Lieferanten zusätzlich direkt, dann kommen die meisten Mails gleich an der richtigen Stelle an.' ),
					array( 'Ein Mitarbeiter geht im Streit. Was ist anders?', 'Vor allem der Zeitpunkt: Die Zugänge werden zeitgleich mit dem Gespräch gesperrt, damit in der Zwischenzeit nichts gelöscht oder kopiert werden kann. Danach gilt dieselbe Checkliste.' ),
					array( 'Wer sollte sich darum kümmern?', 'Am besten eine feste Person im Betrieb, die die Checkliste zusammen mit der IT führt. Chef oder Personalverantwortliche wissen, wann jemand geht; die IT kennt die Zugänge. Entscheidend ist, dass die Information rechtzeitig bei der IT ankommt.' ),
					array( 'Kann ME-IT das für uns erledigen?', 'Ja. Wir sperren die Zugänge zum vereinbarten Zeitpunkt, wandeln das Postfach um, übernehmen die Dateien, bereiten die Geräte für die Nachfolge vor und halten alles schriftlich fest.' ),
				)
			),
			meit_b_p( 'Steht bei Ihnen ein Austritt an? Oder möchten Sie gleich eine Vorlage für Ein- und Austritte, die zu Ihrem Betrieb passt? Wir kümmern uns darum, für Betriebe in Hallein, Salzburg und im Tennengau.' ),
			meit_b_buttons(
				array(
					array( 'Offboarding anfragen', $home . '/contact/' ),
					array( 'IT-Betreuung von ME-IT', $home . '/services/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Microsoft Learn: Remove a former employee from Microsoft 365', 'https://learn.microsoft.com/microsoft-365/admin/add-users/remove-former-employee' ),
					array( 'Microsoft Learn: Convert a user mailbox to a shared mailbox', 'https://learn.microsoft.com/microsoft-365/admin/email/convert-user-mailbox-to-shared-mailbox' ),
					array( 'Microsoft Learn: Restore a user in the Microsoft 365 admin center', 'https://learn.microsoft.com/microsoft-365/admin/add-users/restore-user' ),
					array( 'BSI: IT-Grundschutz-Kompendium, Baustein ORP.2 Personal', 'https://www.bsi.bund.de/SharedDocs/Downloads/DE/BSI/Grundschutz/IT-GS-Kompendium_Einzel_PDFs_2022/02_ORP_Organisation_und_Personal/ORP_2_Personal_Editon_2022.pdf' ),
					array( 'LSI Bayern: Checkliste Personalwechsel', 'https://www.cert.bayern.de/mam/aktuelles/lsi-info_m01_checkliste-personalwechsel_v1-1_210331.pdf' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ IT-Betreuer finden */

	$posts['it-betreuer-finden'] = array(
		'title'    => 'IT-Betreuer finden: 12 Fragen, bevor Sie einen Wartungsvertrag unterschreiben',
		'category' => array( 'IT-Betreuung', 'it-betreuung' ),
		'image'    => 'server-techniker',
		'excerpt'  => 'Einen guten IT-Betreuer merkt man oft erst im Ernstfall. Mit diesen zwölf Fragen finden Sie vorher heraus, ob Angebot und Partner zu Ihrem Betrieb passen: von Reaktionszeit und Backup-Tests bis zur Kündigung.',
		'meta'     => array(
			'_meit_seo_title' => 'IT-Betreuer finden: 12 Fragen vor dem Wartungsvertrag | ME-IT',
			'_meit_meta_desc' => 'IT-Betreuer finden: 12 Fragen zu Leistungen, Reaktionszeit, Dokumentation, Backup-Tests und Datenschutz, bevor Sie einen Wartungsvertrag unterschreiben.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Ein guter IT-Betreuer sagt Ihnen schriftlich, <strong>was der Vertrag enthält und was extra kostet, wie schnell er reagiert und wer einspringt, wenn Ihr Ansprechpartner fehlt</strong>. Dokumentation und Zugangsdaten gehören Ihnen, Backups werden regelmäßig probeweise zurückgespielt, und wer per Fernwartung auf Ihre Daten zugreift, braucht einen Auftragsverarbeitungsvertrag nach Art. 28 DSGVO.' ),
			meit_b_p( 'Die meisten Betriebe suchen sich einen IT-Betreuer nicht in Ruhe aus, sondern dann, wenn es brennt: Der Server steht, der bisherige Techniker hört auf, oder die Versicherung will plötzlich wissen, wie die Datensicherung aussieht. Dabei lässt sich schon im ersten Gespräch gut erkennen, ob ein Angebot trägt. Ob Sie am Ende bei uns landen oder woanders: Diese zwölf Fragen helfen dabei.' ),
			meit_b_h( 'Leistung und Erreichbarkeit' ),
			meit_b_h( '1. Was genau ist im monatlichen Betrag enthalten?', 3 ),
			meit_b_p( 'Lassen Sie sich die Leistungen als Liste geben: Überwachung, Updates, Datensicherung, Virenschutz, Support, Einsätze vor Ort. Genauso wichtig ist die Gegenliste: Was wird extra verrechnet (Projekte, neue Geräte, Arbeiten außerhalb der Bürozeiten)? „Wir kümmern uns um alles“ ohne Liste ist kein Leistungsumfang, sondern ein späterer Streitpunkt.' ),
			meit_b_h( '2. Wie schnell reagieren Sie, und steht das im Vertrag?', 3 ),
			meit_b_p( 'Die Reaktionszeit sagt, wie schnell sich jemand um eine gemeldete Störung kümmert. Gute Verträge unterscheiden nach Dringlichkeit: Ein stehender Server ist etwas anderes als ein Drucker, der nur noch schwarz-weiß druckt. Fragen Sie auch, was außerhalb der Bürozeiten gilt und wie Sie dann jemanden erreichen.' ),
			meit_b_h( '3. Wer ist mein Ansprechpartner und wer vertritt ihn?', 3 ),
			meit_b_p( 'Ein persönlicher Ansprechpartner ist ein großer Vorteil: Er kennt Ihren Betrieb und muss nicht jedes Mal von vorn anfangen. Fragen Sie aber auch, wer übernimmt, wenn er auf Urlaub oder krank ist, und ob diese Person auf dieselbe Dokumentation zugreifen kann.' ),
			meit_b_h( '4. Kommen Sie auch vorbei?', 3 ),
			meit_b_p( 'Vieles geht per Fernwartung, manches nicht: ein defekter Switch, ein neuer Arbeitsplatz, ein Server, der nicht mehr hochfährt. Ein Betreuer aus der Region ist dann schneller vor Ort und kennt oft auch das Umfeld, vom Internetanbieter bis zum Elektriker, der die Netzwerkdosen gesetzt hat.' ),
			meit_b_h( 'Sicherheit und Datensicherung' ),
			meit_b_h( '5. Wie werden meine Backups geprüft?', 3 ),
			meit_b_p( 'Die wichtigste Frage von allen. „Das Backup läuft“ heißt nur, dass eine Sicherung erstellt wird. Fragen Sie, wie oft eine Wiederherstellung probeweise durchgespielt wird, ob es eine Kopie außer Haus gibt, die ein Erpressungstrojaner nicht erreicht, und wie lange es nach einem Totalausfall dauert, bis wieder gearbeitet werden kann. Wo Sie heute stehen, zeigt der <a href="' . $home . '/backup-check/">Backup-Check</a> in wenigen Minuten.' ),
			meit_b_h( '6. Wie kommen Sie auf meine Systeme?', 3 ),
			meit_b_p( 'Fernwartung sollte nur mit Zwei-Faktor-Anmeldung möglich sein, und jeder Zugriff gehört protokolliert. Auf Arbeitsplätze sollte ein Techniker nur zugreifen, wenn Sie das freigeben. Ein gemeinsames Kennwort, das alle Techniker kennen, ist ein Warnsignal.' ),
			meit_b_h( '7. Wie halten Sie meine Systeme aktuell?', 3 ),
			meit_b_p( 'Sicherheitsupdates für Windows, Server, Firewall und Programme sollten regelmäßig und geplant eingespielt werden, am besten außerhalb Ihrer Arbeitszeiten. Fragen Sie auch, wie Sie erfahren, wenn ein Gerät oder Programm keine Updates mehr bekommt. Ob das bei Ihnen schon der Fall ist, zeigt der <a href="' . $home . '/support-ende-check/">Support-Ende-Check</a>.' ),
			meit_b_h( '8. Was passiert im Notfall?', 3 ),
			meit_b_p( 'Gibt es einen Notfallplan? Wer ruft wen an, was wird zuerst getan, und hilft der Betreuer auch am Abend oder am Wochenende? Ein guter Betreuer schreibt das gemeinsam mit Ihnen auf, bevor es gebraucht wird. Einen Startpunkt bietet unsere <a href="' . $home . '/it-notfall/">Checkliste für den IT-Notfall</a>.' ),
			meit_b_h( 'Dokumentation, Datenschutz und Vertrag' ),
			meit_b_h( '9. Wem gehören Dokumentation und Zugangsdaten?', 3 ),
			meit_b_p( 'Ihnen. Netzwerkplan, Geräteliste, Lizenzen und Administrator-Zugänge müssen jederzeit für Sie greifbar sein. Sie können zum Beispiel in einem versiegelten Notfallkuvert oder in einem gemeinsamen Passwort-Tresor liegen. Wenn nur der Techniker weiß, wie Ihre IT funktioniert, sind Sie von ihm abhängig.' ),
			meit_b_h( '10. Laufen Lizenzen und Konten auf meinen Betrieb?', 3 ),
			meit_b_p( 'Microsoft 365, Domain, Firewall-Lizenzen und Hersteller-Portale sollten auf Ihren Betrieb registriert sein. Der Betreuer bekommt eigene, persönliche Zugänge, aber nicht das einzige Hauptkonto.' ),
			meit_b_h( '11. Gibt es einen Auftragsverarbeitungsvertrag?', 3 ),
			meit_b_p( 'Verarbeitet ein IT-Dienstleister bei Wartung oder Support, vor Ort oder per Fernwartung, personenbezogene Daten für Sie, ist er Auftragsverarbeiter. Dafür schreibt Art. 28 DSGVO einen Vertrag vor; die Wirtschaftskammer stellt dazu Muster bereit. Eine bloß theoretische Zugriffsmöglichkeit reicht dafür laut WKO noch nicht. Ein seriöser Betreuer spricht das von sich aus an.' ),
			meit_b_h( '12. Wie komme ich wieder raus?', 3 ),
			meit_b_p( 'Klingt unromantisch, ist aber ein gutes Zeichen, wenn es geregelt ist: Kündigungsfrist, Übergabe von Dokumentation und Zugängen, Unterstützung beim Wechsel. Lange Bindungen ohne Grund oder unklare Übergaberegeln sind ein Warnsignal.' ),
			meit_b_tip( 'Bitten Sie im Erstgespräch darum, dass Ihnen jemand nach der Bestandsaufnahme Ihre eigene IT in drei Sätzen erklärt. Wer das verständlich kann, hat sie verstanden und wird Ihnen auch später erklären können, warum er etwas empfiehlt.' ),
			meit_b_h( 'Warnsignale auf einen Blick' ),
			meit_b_list(
				array(
					'Kein schriftlicher Leistungsumfang, nur „wir machen das schon“',
					'Zugangsdaten gibt es nur beim Techniker',
					'„Das Backup läuft“, aber zurückgespielt wurde noch nie etwas',
					'Fernwartung mit gemeinsamem Kennwort und ohne Protokoll',
					'Kein Auftragsverarbeitungsvertrag',
					'Sie verstehen die Antworten nicht, und niemand bemüht sich, sie zu erklären',
				)
			),
			meit_b_h( 'Was Sie selbst beitragen können' ),
			meit_b_p( 'Auch der beste Betreuer braucht Mithilfe: Störungen früh melden, statt sie wochenlang zu umgehen. Neue Mitarbeiterinnen und Mitarbeiter rechtzeitig ankündigen. Private Geräte nicht ungefragt ins Firmennetz hängen. Neu starten, wenn nach Updates darum gebeten wird. Und einmal im Jahr gemeinsam draufschauen, ob die IT noch zum Betrieb passt.' ),
			meit_b_h( 'Zum Abhaken vor der Unterschrift' ),
			$todo(
				array(
					'Leistungen und Extras liegen als Liste vor',
					'Reaktionszeiten nach Dringlichkeit stehen im Vertrag',
					'Ansprechpartner und Vertretung sind namentlich bekannt',
					'Backups werden regelmäßig probeweise zurückgespielt',
					'Fernwartung nur mit Zwei-Faktor-Anmeldung, Freigabe und Protokoll',
					'Updates sind geplant, Geräte ohne Updates werden gemeldet',
					'Notfallplan ist besprochen',
					'Dokumentation und Zugänge sind für uns greifbar',
					'Lizenzen und Konten laufen auf unseren Betrieb',
					'Auftragsverarbeitungsvertrag nach Art. 28 DSGVO ist unterschrieben',
					'Kündigung und Übergabe sind geregelt',
				)
			),
			meit_b_h( 'Häufige Fragen zur IT-Betreuung' ),
			meit_b_faq(
				array(
					array( 'Was kostet eine IT-Betreuung für einen kleinen Betrieb?', 'Das hängt von der Zahl der Arbeitsplätze und Server ab, von den Anforderungen an Sicherheit und Erreichbarkeit und davon, wie viel vor Ort passieren muss. Ein seriöses Angebot entsteht nach einer kurzen Bestandsaufnahme und beschreibt die Leistungen klar, statt eine Pauschale ins Blaue zu setzen.' ),
					array( 'Lohnt sich ein Wartungsvertrag schon für wenige Arbeitsplätze?', 'Oft ja, weil Updates, Überwachung und geprüfte Backups gerade in kleinen Betrieben sonst niemand im Blick hat. Wer nur selten Hilfe braucht, kann auch mit Einsätzen nach Aufwand gut fahren. Wichtig ist, dass sich jemand verlässlich um die Grundlagen kümmert.' ),
					array( 'Können wir den IT-Betreuer wechseln, ohne dass etwas verloren geht?', 'Ja, wenn Dokumentation und Zugänge sauber übergeben werden. Fehlt beides, nimmt der neue Betreuer zuerst auf, was da ist. Wir übernehmen bestehende IT regelmäßig und sagen ehrlich, was bleiben kann und was ersetzt gehört.' ),
					array( 'Muss der IT-Betreuer aus der Region sein?', 'Nicht zwingend, vieles läuft per Fernwartung. Wenn aber Hardware ausfällt oder ein neuer Arbeitsplatz eingerichtet wird, ist jemand in der Nähe deutlich schneller da. Außerdem kennt er die Betriebe und Anbieter vor Ort.' ),
				)
			),
			meit_b_p( 'ME-IT betreut Betriebe, Ordinationen und Privatkunden in Hallein, im Tennengau und in der Stadt Salzburg. Sie bekommen einen persönlichen Ansprechpartner, feste Leistungen, planbare Kosten und Wartung außerhalb Ihrer Kernzeiten. Stellen Sie uns die zwölf Fragen ruhig alle: am besten in einem unverbindlichen Erstgespräch.' ),
			meit_b_buttons(
				array(
					array( 'Erstgespräch vereinbaren', $home . '/contact/' ),
					array( 'Unsere Dienstleistungen', $home . '/services/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'WKO: EU-Datenschutz-Grundverordnung – FAQ für IT-Dienstleister', 'https://www.wko.at/information-consulting/unternehmensberatung-buchhaltung-informationstechnologie/it-dienstleistung/eu-datenschutz-grundverordnung-faq-fuer-it-dienstleister' ),
					array( 'WKO: Verantwortlicher und Auftragsverarbeiter – Unterschied und Pflichten', 'https://www.wko.at/datenschutz/eu-dsgvo-pflichten-auftragsverarbeiter' ),
					array( 'Datenschutz-Grundverordnung (EU) 2016/679, Art. 28', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Microsoft-365-Backup */

	$posts['microsoft-365-backup'] = array(
		'title'    => 'Microsoft 365 sichern: Warum Papierkorb und Cloud kein Backup sind',
		'category' => array( 'Datensicherung', 'datensicherung' ),
		'image'    => 'backup-server-nas',
		'excerpt'  => 'Mails und Dateien liegen bei Microsoft in der Cloud. Sind sie damit gesichert? Nur zum Teil. Was Microsoft abdeckt, welche Fristen gelten und was ein gutes Microsoft-365-Backup können muss.',
		'meta'     => array(
			'_meit_seo_title' => 'Microsoft 365 Backup: Ist die Cloud schon gesichert? | ME-IT',
			'_meit_meta_desc' => 'Microsoft hält Microsoft 365 am Laufen, schützt Ihre Daten aber nur begrenzt. Fristen, Lücken und was ein gutes Microsoft-365-Backup können muss.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Microsoft sorgt dafür, dass Microsoft 365 läuft und Ihre Daten bei einem Defekt im Rechenzentrum nicht verloren gehen. <strong>Gegen versehentliches Löschen, Erpressungstrojaner, gelöschte Benutzerkonten oder Fehler, die erst spät auffallen, schützt das aber nur für begrenzte Zeit:</strong> Endgültig gelöschte Mails lassen sich standardmäßig 14 Tage zurückholen, Dateien aus OneDrive und SharePoint 93 Tage. Wer länger zurück muss oder auf Nummer sicher gehen will, braucht eine eigene Sicherung außerhalb von Microsoft 365.' ),
			meit_b_p( 'Den Satz „Das liegt doch eh in der Cloud“ hören wir oft. Er stimmt zur Hälfte. Microsoft betreibt seine Rechenzentren mit großem Aufwand, und ein Festplattendefekt bei Microsoft kostet Sie keine einzige Mail. Aber Microsoft kann nicht unterscheiden, ob eine Änderung gewollt war oder nicht. Wenn jemand einen Ordner löscht oder ein Erpressungstrojaner Dateien verschlüsselt, macht die Cloud genau das, wofür sie gebaut ist: Sie übernimmt die Änderung, und zwar überall.' ),
			meit_b_h( 'Was Microsoft absichert und was nicht' ),
			meit_b_p( 'Abgedeckt sind technische Ausfälle auf Microsofts Seite: Ihre Daten liegen dort mehrfach gespeichert, Hardwaredefekte bemerken Sie im Normalfall gar nicht. Nicht abgedeckt sind Änderungen, die aus Ihrem eigenen Konto kommen. Typische Fälle aus dem Alltag:' ),
			meit_b_list(
				array(
					'Ein Ordner wird versehentlich gelöscht. Auffallen tut es erst Monate später, beim Jahresabschluss.',
					'Ein Erpressungstrojaner verschlüsselt Dateien am PC, und OneDrive synchronisiert die verschlüsselten Versionen brav in die Cloud.',
					'Angreifer übernehmen ein Konto und löschen Mails, um ihre Spuren zu verwischen.',
					'Das Konto einer ausgeschiedenen Mitarbeiterin wird gelöscht, und mit ihm verschwinden nach Ablauf der Frist auch Postfach und Dateien.',
					'Ein Synchronisations- oder Migrationswerkzeug überschreibt Daten im großen Stil.',
				)
			),
			meit_b_p( 'Dass eine zusätzliche Sicherung sinnvoll ist, sieht übrigens auch Microsoft so: Mit „Microsoft 365 Backup“ bietet Microsoft dafür inzwischen ein eigenes, kostenpflichtiges Zusatzprodukt an.' ),
			meit_b_h( 'Die Fristen im Überblick' ),
			meit_b_table(
				array( 'Was', 'Wie lange zurückholbar', 'Gut zu wissen' ),
				array(
					array( 'Endgültig gelöschte E-Mails (Exchange Online)', '14 Tage', 'Gemeint ist: auch aus „Gelöschte Elemente“ entfernt. Der Administrator kann die Frist auf höchstens 30 Tage verlängern.' ),
					array( 'Gelöschte Dateien in OneDrive und SharePoint', '93 Tage', 'Die Frist gilt für beide Papierkorb-Stufen zusammen, nicht für jede einzeln.' ),
					array( 'Ganzes OneDrive auf einen früheren Stand', '30 Tage', 'Praktisch nach einem Erpressungstrojaner, sofern der Schaden rechtzeitig bemerkt wird.' ),
					array( 'Gelöschte Benutzerkonten', '30 Tage', 'Innerhalb dieser Zeit lässt sich das Konto samt Postfach und OneDrive wiederherstellen. Danach wird es aufwendig oder unmöglich.' ),
				),
				'Standardwerte von Microsoft, Stand Dezember 2026. Aufbewahrungsrichtlinien in Microsoft Purview können Daten länger halten. Sie sind aber für Aufbewahrungspflichten gedacht, nicht für ein schnelles Zurückholen.',
				'meit-compare meit-compare--plain',
				''
			),
			meit_b_tip( 'Fragen Sie sich einmal ganz konkret: Wie lange würde es dauern, bis Ihnen auffällt, dass ein wichtiger Ordner fehlt? Wenn die ehrliche Antwort „vielleicht erst beim Jahresabschluss“ lautet, reichen die Fristen von Microsoft nicht.' ),
			meit_b_h( 'Was ein gutes Microsoft-365-Backup können sollte' ),
			meit_b_list(
				array(
					'<strong>Getrennt von Microsoft 365 gespeichert:</strong> in einem anderen System mit eigenen Zugangsdaten. Wer Ihr Microsoft-Konto übernimmt, darf nicht auch an die Sicherung kommen.',
					'<strong>Alles Wichtige erfasst:</strong> Postfächer mit Kalendern und Kontakten, OneDrive, SharePoint und die Dateiablagen der Teams.',
					'<strong>Automatisch und mehrmals täglich</strong>, ohne dass jemand daran denken muss.',
					'<strong>Lange genug aufbewahrt:</strong> so weit zurück, wie Sie im schlimmsten Fall müssen. Oft ist das ein Jahr oder mehr.',
					'<strong>Gezielt wiederherstellbar:</strong> eine einzelne Mail, ein Ordner oder ein ganzes Postfach, ohne alles andere zu überschreiben.',
					'<strong>Unveränderbar:</strong> Sicherungen lassen sich während der Aufbewahrungszeit nicht löschen oder verändern (auch nicht mit Administratorrechten).',
					'<strong>Datenschutz geklärt:</strong> Speicherort in der EU und ein Auftragsverarbeitungsvertrag mit dem Anbieter.',
					'<strong>Geprüft:</strong> Regelmäßig wird probehalber etwas zurückgeholt. Eine Sicherung, die nie zurückgespielt wurde, ist eine Hoffnung, kein Backup.',
				)
			),
			meit_b_p( 'Wie die Sicherung von Microsoft 365 zur übrigen Datensicherung passt, zeigt der Artikel <a href="{{post:backup-3-2-1-regel}}">Backup nach der 3-2-1-Regel</a>: Die Cloud-Sicherung ist dort die Kopie „außer Haus“.' ),
			meit_b_h( 'Reicht Microsofts eigenes Backup?' ),
			meit_b_p( 'Microsoft 365 Backup sichert Exchange, OneDrive und SharePoint innerhalb der Microsoft-Cloud und stellt sehr schnell wieder her. Es ist eine gute Ergänzung, liegt aber in derselben Umgebung und wird über dieselben Microsoft-Konten verwaltet. Für eine echte zweite Kopie im Sinn der 3-2-1-Regel empfehlen wir deshalb eine Sicherung bei einem zweiten, unabhängigen Anbieter.' ),
			meit_b_h( 'Zum Abhaken' ),
			$todo(
				array(
					'Wir wissen, wie lange wir gelöschte Mails und Dateien zurückholen können',
					'Postfächer, OneDrive, SharePoint und Teams-Ablagen werden zusätzlich gesichert',
					'Die Sicherung liegt außerhalb von Microsoft 365, mit eigenen Zugangsdaten',
					'Die Aufbewahrungsdauer passt zu unseren Abläufen (z. B. ein Jahr)',
					'Daten ausgeschiedener Mitarbeiter werden vor dem Löschen gesichert oder übergeben',
					'Eine Wiederherstellung wurde in den letzten drei Monaten getestet',
				)
			),
			meit_b_h( 'Häufige Fragen zur Sicherung von Microsoft 365' ),
			meit_b_faq(
				array(
					array( 'Reicht es nicht, dass OneDrive alles mit dem PC synchronisiert?', 'Nein. Synchronisieren ist kein Sichern: Was am PC gelöscht oder verschlüsselt wird, wird auch in der Cloud gelöscht oder verschlüsselt, und umgekehrt. Ein Backup hält dagegen ältere Stände fest, die von solchen Änderungen unberührt bleiben.' ),
					array( 'Wir haben Aufbewahrungsrichtlinien. Brauchen wir trotzdem ein Backup?', 'Aufbewahrungsrichtlinien sorgen dafür, dass Daten nicht endgültig verschwinden, und helfen bei gesetzlichen Aufbewahrungspflichten. Ein gelöschtes Postfach oder einen ganzen Ordner schnell zurückzuholen, ist damit aber umständlich, und alles liegt im selben System. Ein Backup ergänzt sie.' ),
					array( 'Was passiert mit den Daten ausgeschiedener Mitarbeiter?', 'Wird das Konto gelöscht, sind Postfach und Dateien nach Ablauf der Fristen weg. Sichern Sie die Daten deshalb vorher, wandeln Sie das Postfach zum Beispiel in ein freigegebenes Postfach um und legen Sie fest, wer die Dateien übernimmt.' ),
					array( 'Wie wird ein Microsoft-365-Backup abgerechnet?', 'Meist pro Benutzer und Monat, abhängig von Anbieter und Aufbewahrungsdauer. Wir machen Ihnen nach einem kurzen Gespräch ein Angebot, das zu Ihrer Benutzeranzahl passt.' ),
				)
			),
			meit_b_p( 'Wie gut Ihre Datensicherung insgesamt aufgestellt ist, zeigt der kostenlose <a href="' . $home . '/backup-check/">Backup-Check</a> samt Wiederherstellungszeit für typische Ausfälle. Und wenn Sie Ihr Microsoft 365 zusätzlich sichern möchten, richten wir das für Sie ein und prüfen es regelmäßig.' ),
			meit_b_buttons(
				array(
					array( 'Microsoft-365-Sicherung anfragen', $home . '/contact/' ),
					array( 'Cloud Backup & Disaster Recovery', $home . '/cloud-backup-disaster-recovery/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Microsoft Learn: Recoverable Items folder in Exchange Online', 'https://learn.microsoft.com/exchange/security-and-compliance/recoverable-items-folder/recoverable-items-folder' ),
					array( 'Microsoft Learn: SharePoint data deletion in Microsoft 365', 'https://learn.microsoft.com/sharepoint/sharepoint-data-deletion' ),
					array( 'Microsoft Support: Wiederherstellen gelöschter Dateien oder Ordner in OneDrive (93 Tage bei Geschäftskonten)', 'https://support.microsoft.com/onedrive/restore-deleted-files-or-folders-in-onedrive' ),
					array( 'Microsoft Support: Restore your OneDrive', 'https://support.microsoft.com/onedrive/restore-your-onedrive' ),
					array( 'Microsoft Learn: Restore a user in Microsoft 365', 'https://learn.microsoft.com/microsoft-365/admin/add-users/restore-user' ),
					array( 'Microsoft Learn: Overview of Microsoft 365 Backup', 'https://learn.microsoft.com/microsoft-365/backup/backup-overview' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Zwei-Faktor-Anmeldung */

	$posts['zwei-faktor-anmeldung'] = array(
		'title'    => 'Zwei-Faktor-Anmeldung: Welche Methode wirklich schützt und wie Sie sie im Betrieb einführen',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'ratgeber-2fa',
		'excerpt'  => 'Ein gestohlenes Passwort reicht Angreifern meist schon. Welche zweite Anmeldemethode am besten schützt, welche Konten zuerst drankommen und wie die Umstellung im Team ohne Ärger gelingt.',
		'meta'     => array(
			'_meit_seo_title' => 'Zwei-Faktor-Anmeldung (2FA): Methoden im Vergleich | ME-IT',
			'_meit_meta_desc' => 'SMS, App, Passkey oder Sicherheitsschlüssel? Welche Zwei-Faktor-Methode wirklich schützt, welche Konten zuerst drankommen und wie Betriebe 2FA einführen.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Die Zwei-Faktor-Anmeldung (2FA oder MFA) verlangt neben dem Passwort einen zweiten Nachweis, meist eine Bestätigung am Handy. Am sichersten sind <strong>Passkeys und Sicherheitsschlüssel</strong>, weil sie auf gefälschten Seiten gar nicht funktionieren. Sehr gut ist eine <strong>Authenticator-App mit Zahlenabgleich</strong>. SMS ist die schwächste Variante, aber immer noch viel besser als gar kein zweiter Faktor. Beginnen Sie mit E-Mail, Microsoft 365, Administrator-Konten, Fernzugang und Passwort-Manager.' ),
			meit_b_p( 'Passwörter werden gestohlen: durch Phishing, durch Datenlecks bei Online-Diensten oder weil dasselbe Passwort an mehreren Stellen verwendet wird. Die Zwei-Faktor-Anmeldung sorgt dafür, dass ein gestohlenes Passwort allein nicht mehr reicht. Sie ist die Schutzmaßnahme mit dem besten Verhältnis von Aufwand zu Wirkung, vorausgesetzt, man wählt die passende Methode und denkt an den Fall, dass das Handy einmal weg ist.' ),
			meit_b_h( 'Wie viel bringt der zweite Faktor?' ),
			meit_b_p( 'Sehr viel. Eine Studie aus dem Jahr 2023 hat Anmeldungen von Geschäftskunden in Microsoft Azure Active Directory (heute Entra ID) ausgewertet: Bei Konten mit mehrstufiger Anmeldung sank das Risiko einer Übernahme um gut 99 Prozent gegenüber Konten, die nur mit Passwort geschützt waren. Selbst bei Konten, deren Passwort bereits in einem Datenleck aufgetaucht war, lag der Rückgang noch bei rund 98,6 Prozent.' ),
			meit_b_p( 'Zweiter Faktor ist aber nicht gleich zweiter Faktor. Angreifer haben sich angepasst. Genau hier trennen sich gute und weniger gute Methoden.' ),
			meit_b_h( 'Die Methoden im Vergleich' ),
			meit_b_table(
				array( 'Methode', 'So funktioniert es', 'Schutz vor Phishing' ),
				array(
					array( 'Code per SMS', 'Der Dienst schickt einen Code aufs Handy, den Sie eintippen.', 'Gering: Der Code lässt sich auf einer gefälschten Seite abgreifen, die Nummer kann über eine erschlichene Ersatz-SIM gekapert werden.' ),
					array( 'Code aus einer App', 'Eine Authenticator-App erzeugt alle 30 Sekunden einen neuen sechsstelligen Code, auch ohne Netz.', 'Mittel: besser als SMS, der Code kann auf einer gefälschten Seite aber ebenfalls abgegriffen werden.' ),
					array( 'Bestätigung in der App mit Zahlenabgleich', 'Sie bestätigen die Anmeldung am Handy und tippen dabei eine Zahl vom Anmeldebildschirm ein.', 'Gut: verhindert versehentliches Bestätigen, schützt aber nicht vollständig vor Echtzeit-Phishing.' ),
					array( 'Passkey', 'Anmeldung mit Fingerabdruck, Gesicht oder PIN am eigenen Gerät, ganz ohne Passwort.', 'Sehr hoch: funktioniert nur auf der echten Seite.' ),
					array( 'Sicherheitsschlüssel (FIDO2)', 'Ein kleiner Schlüssel für USB oder NFC; Sie stecken ihn an oder halten ihn ans Handy und tippen darauf.', 'Sehr hoch: funktioniert nur auf der echten Seite. Ideal für Administratoren und Geschäftsführung.' ),
				),
				'',
				'meit-compare meit-compare--plain',
				''
			),
			meit_b_h( 'Warum SMS die schwächste Variante ist', 3 ),
			meit_b_p( 'Ein SMS-Code ist besser als nichts, hat aber zwei Schwächen. Wer auf einer gefälschten Anmeldeseite landet, tippt den Code dort genauso ein wie das Passwort, und die Angreifer verwenden ihn sofort selbst. Außerdem versuchen Betrüger immer wieder, sich beim Mobilfunkanbieter eine Ersatz-SIM für eine fremde Nummer zu erschleichen („SIM-Swapping“). Nutzen Sie SMS deshalb nur dort, wo ein Dienst nichts anderes anbietet.' ),
			meit_b_h( 'Wenn das Handy ständig fragt: Bestätigungs-Bombardement', 3 ),
			meit_b_p( 'Kennen Angreifer das Passwort, lösen sie manchmal Dutzende Anmeldungen hintereinander aus, in der Hoffnung, dass jemand genervt oder aus Versehen auf „Genehmigen“ tippt. Fachleute nennen das MFA-Fatigue. Dagegen hilft der Zahlenabgleich: Die App fragt nach einer Zahl, die nur auf dem echten Anmeldebildschirm steht. Im Microsoft Authenticator ist dieser Abgleich laut Microsoft für alle Push-Benachrichtigungen eingeschaltet.' ),
			meit_b_note( '<strong>Für Ihr Team:</strong> Eine Anmeldeanfrage, die man nicht selbst ausgelöst hat, wird abgelehnt und sofort gemeldet. Sie bedeutet, dass jemand anderer das Passwort kennt.' ),
			meit_b_h( 'Warum Passkeys und Sicherheitsschlüssel Phishing ins Leere laufen lassen', 3 ),
			meit_b_p( 'Bei Passkeys und FIDO2-Schlüsseln gibt es nichts abzutippen. Das Gerät meldet sich mit einem kryptografischen Schlüssel an, der fest an die Adresse des echten Dienstes gebunden ist. Auf einer gefälschten Seite funktioniert er schlicht nicht. Damit gehören sie zu den wenigen Methoden, die auch gegen modernes Echtzeit-Phishing schützen, bei dem eine Fälschung jeden eingegebenen Code sofort an den echten Dienst weiterreicht.' ),
			meit_b_p( 'Passkeys werden inzwischen von vielen großen Diensten unterstützt, darunter Microsoft, Google und Apple. Ob ein Dienst sie anbietet, sehen Sie in den Sicherheitseinstellungen Ihres Kontos.' ),
			meit_b_h( 'Welche Konten zuerst?' ),
			meit_b_p( 'Nicht alles auf einmal, aber in der richtigen Reihenfolge. Diese Konten sollten als Erstes einen zweiten Faktor bekommen:' ),
			meit_b_list(
				array(
					'<strong>E-Mail-Postfächer:</strong> Wer Ihr Postfach hat, kann über „Passwort vergessen“ fast jedes andere Konto übernehmen.',
					'<strong>Microsoft 365 bzw. Google Workspace für wirklich alle Benutzer</strong>, auch für Aushilfen und Sammelkonten, mit denen man sich anmelden kann.',
					'<strong>Administrator-Konten</strong> für Microsoft 365, Firewall, Server, Domain und Website (hier möglichst mit Passkey oder Sicherheitsschlüssel).',
					'<strong>Fernzugänge:</strong> VPN, Remotedesktop und Fernwartungs-Werkzeuge.',
					'<strong>Passwort-Manager:</strong> Er bewacht alle anderen Zugänge.',
					'<strong>Online-Banking und Zahlungsdienste:</strong> Hier ist eine starke Anmeldung wegen der EU-Zahlungsdiensterichtlinie (PSD2), in Österreich umgesetzt in § 87 Zahlungsdienstegesetz 2018, meist ohnehin vorgeschrieben.',
					'<strong>Cloud-Buchhaltung, Lohnverrechnung, Branchensoftware</strong>, Domain-Verwaltung und die Social-Media-Konten des Betriebs.',
				),
				'',
				true
			),
			meit_b_tip( 'E-Mail-Postfach und Passwort-Manager sind die Generalschlüssel zu allem anderen. Wenn Sie heute nur zwei Konten absichern, dann diese beiden, am besten gleich mit einem Passkey.' ),
			meit_b_h( 'So führen Sie die Zwei-Faktor-Anmeldung im Betrieb ein' ),
			meit_b_list(
				array(
					'<strong>Ankündigen statt überrumpeln:</strong> Sagen Sie dem Team rechtzeitig, was kommt, warum, und dass die Einrichtung pro Person nur wenige Minuten dauert.',
					'<strong>Gemeinsam einrichten:</strong> am besten in einer kurzen Runde, in der jemand hilft. So steht niemand allein vor einem QR-Code, der nicht funktioniert.',
					'<strong>Immer zwei Wege hinterlegen:</strong> etwa App und Sicherheitsschlüssel oder App und Wiederherstellungscodes. Ein verlorenes Handy darf niemanden aussperren.',
					'<strong>Wiederherstellungscodes sicher verwahren:</strong> ausgedruckt im Tresor oder im Passwort-Manager, aber nicht als Foto am Handy.',
					'<strong>Einen Ablauf für „Handy weg“ festlegen:</strong> Wen ruft man an, wie wird geprüft, dass wirklich die richtige Person anruft, und wie schnell ist sie wieder arbeitsfähig?',
					'<strong>Ausnahmen aufschreiben:</strong> Konten, die (noch) keinen zweiten Faktor können, kommen auf eine Liste. Dazu gehören der Grund und ein Datum, bis wann sie umgestellt sind.',
					'<strong>Beim Austritt aufräumen:</strong> hinterlegte Geräte und Methoden ausgeschiedener Mitarbeiter entfernen.',
				)
			),
			meit_b_h( 'Und wenn jemand kein Firmenhandy hat?', 3 ),
			meit_b_p( 'Eine häufige und berechtigte Frage. Die Authenticator-App allein gibt dem Betrieb keinen Zugriff auf das Handy oder auf private Daten, denn sie erzeugt nur Codes und Bestätigungen. Wer die App trotzdem nicht am privaten Handy haben möchte, bekommt einen Sicherheitsschlüssel für den Schlüsselbund. Das ist oft sogar die bequemere Lösung.' ),
			meit_b_h( 'Häufige Fragen zur Zwei-Faktor-Anmeldung' ),
			meit_b_faq(
				array(
					array( 'Was ist der Unterschied zwischen 2FA und MFA?', '2FA steht für zwei Faktoren, MFA (Multi-Faktor-Authentifizierung) für mindestens zwei. Im Alltag ist dasselbe gemeint: Neben dem Passwort braucht es einen zweiten Nachweis, also etwas, das Sie besitzen (Handy, Schlüssel), oder etwas, das Sie sind (Fingerabdruck, Gesicht).' ),
					array( 'Muss ich mich dann jedes Mal doppelt anmelden?', 'Nein. Auf vertrauten Geräten fragen die meisten Dienste nur gelegentlich nach dem zweiten Faktor, etwa bei einem neuen Gerät oder nach längerer Zeit. Mit Passkeys ist die Anmeldung sogar schneller als mit einem Passwort.' ),
					array( 'Was passiert, wenn mein Handy verloren geht?', 'Dann melden Sie sich mit dem zweiten hinterlegten Weg an (einem Sicherheitsschlüssel oder einem Wiederherstellungscode) und entfernen das verlorene Gerät aus dem Konto. In Microsoft 365 kann das auch der Administrator erledigen. Genau deshalb gehören immer zwei Wege hinterlegt.' ),
					array( 'Ist ein Passkey am Handy nicht unsicher?', 'Der Passkey lässt sich nur mit Ihrer Displaysperre, Ihrem Fingerabdruck oder Ihrem Gesicht verwenden. Wird er über Apple, Google oder einen Passwort-Manager auf andere Geräte übertragen, geschieht das verschlüsselt. Wichtig ist deshalb vor allem eine sichere Displaysperre.' ),
					array( 'Brauchen wir für Microsoft 365 zusätzliche Lizenzen?', 'Nicht unbedingt. Schon die kostenlosen Sicherheitsstandards von Microsoft verlangen, dass alle Benutzer einen zweiten Faktor einrichten. Für feinere Regeln, etwa Anmeldungen nur von betreuten Geräten, braucht es Microsoft Entra ID P1, das zum Beispiel in Business Premium enthalten ist. Mehr dazu im Artikel <a href="{{post:microsoft-365-absichern}}">Microsoft 365 absichern</a>.' ),
				)
			),
			meit_b_p( 'Wie stark sind Ihre Passwörter überhaupt? Der kostenlose <a href="' . $home . '/passwort-check/">Passwort-Check</a> zeigt es in Sekunden. Er läuft direkt im Browser, ohne dass etwas übertragen wird. Und wenn Sie die Zwei-Faktor-Anmeldung in Ihrem Betrieb einführen möchten, richten wir sie mit Ihrem Team ein, inklusive Ersatzwegen und Ablauf für den Notfall.' ),
			meit_b_buttons(
				array(
					array( 'Einführung anfragen', $home . '/contact/' ),
					array( 'Zum Passwort-Check', $home . '/passwort-check/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Meyer u. a. (2023), Auswertung von Konten in Microsoft Azure Active Directory: How effective is multifactor authentication at deterring cyberattacks?', 'https://arxiv.org/abs/2305.00945' ),
					array( 'Microsoft Learn: Number matching in MFA push notifications', 'https://learn.microsoft.com/entra/identity/authentication/how-to-mfa-number-match' ),
					array( 'CISA: Implementing Number Matching in MFA Applications', 'https://www.cisa.gov/sites/default/files/publications/fact-sheet-implement-number-matching-in-mfa-applications-508c.pdf' ),
					array( 'FIDO Alliance: Passkeys', 'https://fidoalliance.org/passkeys/' ),
					array( 'Microsoft Learn: Passkeys (FIDO2) in Microsoft Entra ID aktivieren', 'https://learn.microsoft.com/entra/identity/authentication/how-to-authentication-passkeys-fido2' ),
					array( 'RIS: Zahlungsdienstegesetz 2018 (ZaDiG 2018), § 87 – starke Kundenauthentifizierung', 'https://www.ris.bka.gv.at/eli/bgbl/i/2018/17/P87/NOR40201230' ),
				)
			)
		),
	);


	/* ------------------------------------------------------------------ Phishing */

	$posts['phishing-erkennen'] = array(
		'title'    => 'Phishing erkennen: 8 Warnzeichen und was zu tun ist, wenn Sie schon geklickt haben',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'ratgeber-phishing',
		'excerpt'  => 'Gefälschte E-Mails sehen heute oft täuschend echt aus. Woran Sie Phishing trotzdem erkennen, welche Maschen gerade im Umlauf sind und was Sie tun, wenn der Link schon geklickt ist.',
		'meta'     => array(
			'_meit_seo_title' => 'Phishing erkennen: 8 Warnzeichen & Sofortmaßnahmen | ME-IT',
			'_meit_meta_desc' => 'Woran Sie Phishing-Mails, -SMS und -Anrufe erkennen und was Sie sofort tun, wenn Sie schon geklickt oder Ihr Passwort eingegeben haben (mit Checkliste).',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Phishing erkennen Sie vor allem an <strong>Zeitdruck, ungewöhnlichen Bitten und Absendern oder Links, die nicht zur angeblichen Firma passen</strong>. Rechtschreibfehler sind kein verlässliches Zeichen mehr. Haben Sie schon geklickt: nichts mehr eingeben, das Passwort von einem anderen Gerät aus ändern, Bank bzw. IT informieren und nach einem geöffneten Anhang das Gerät vom Netz trennen.' ),
			meit_b_p( 'Viele Angriffe auf kleine Betriebe beginnen gleich: mit einer Nachricht, die echt aussieht. Eine Rechnung vom Lieferanten, eine Paketbenachrichtigung, eine Warnung, dass das Postfach voll ist. Ein Klick, ein eingegebenes Passwort, und die Angreifer sind drin. Die gute Nachricht: Mit ein paar Handgriffen entlarven Sie die meisten Fälschungen in wenigen Sekunden.' ),
			meit_b_h( 'Was ist Phishing überhaupt?' ),
			meit_b_p( 'Beim Phishing geben sich Betrüger als vertrauenswürdige Absender aus (Bank, Paketdienst, Microsoft, ein Kunde oder sogar die eigene Chefin). Ziel ist fast immer eines von drei Dingen: Zugangsdaten abgreifen, eine Überweisung auslösen oder Schadsoftware auf den Rechner bringen. Das funktioniert per E-Mail, genauso aber per SMS („Smishing“), über QR-Codes („Quishing“) oder am Telefon („Vishing“).' ),
			meit_b_h( '8 Warnzeichen, auf die Sie achten sollten' ),
			meit_b_h( '1. Der Absender passt nicht zur Firma', 3 ),
			meit_b_p( 'Angezeigt wird „Microsoft 365“ oder der Name Ihrer Bank, die tatsächliche Adresse gehört aber zu einer ganz anderen Domain. Am PC sehen Sie die echte Adresse, wenn Sie auf den Namen klicken, am Handy durch Tippen auf den Absender. Achtung: Auch echte Adressen werden missbraucht, wenn ein Konto gehackt wurde. Deshalb zählen die anderen Zeichen genauso.' ),
			meit_b_h( '2. Es wird Druck gemacht', 3 ),
			meit_b_p( '„Ihr Konto wird in 24 Stunden gesperrt“, „Letzte Mahnung“, „Bitte heute noch erledigen“: Zeitdruck soll verhindern, dass Sie nachdenken. Seriöse Unternehmen sperren Konten nicht per E-Mail-Ultimatum.' ),
			meit_b_h( '3. Die Bitte ist ungewöhnlich', 3 ),
			meit_b_p( 'Eine neue Bankverbindung für einen bekannten Lieferanten, Gutscheinkarten für die Geschäftsführung, eine dringende Überweisung „ganz vertraulich“. Solche Bitten prüfen Sie immer über einen zweiten Weg: am besten mit einem Anruf unter der Nummer, die Sie schon kennen, nicht unter der aus der Nachricht.' ),
			meit_b_h( '4. Der Link führt woanders hin', 3 ),
			meit_b_p( 'Fahren Sie am PC mit der Maus über den Link, ohne zu klicken: Unten im Fenster erscheint die echte Adresse. Am Handy halten Sie den Link lange gedrückt. Entscheidend ist der Teil direkt vor dem ersten Schrägstrich: Bei <code>microsoft.com.login-pruefung.info</code> gehört die Seite zu login-pruefung.info und nicht zu Microsoft.' ),
			meit_b_h( '5. Nach dem Klick wird ein Passwort verlangt', 3 ),
			meit_b_p( 'Sie klicken auf „Dokument ansehen“ und landen auf einer Anmeldeseite, die genau wie Microsoft 365 aussieht? Das ist eine verbreitete Masche. Melden Sie sich lieber direkt über die bekannte Adresse oder die App an. Ein Passwort-Manager hilft zusätzlich: Er füllt Zugangsdaten auf einer gefälschten Adresse gar nicht erst aus.' ),
			meit_b_h( '6. Ein Anhang, mit dem Sie nicht gerechnet haben', 3 ),
			meit_b_p( 'Vorsicht bei ZIP-Dateien, HTML-Anhängen, Office-Dokumenten, die verlangen, dass Sie „Inhalte aktivieren“, und PDFs, die nur aus einem großen Link bestehen. Haben Sie keine Datei erwartet, fragen Sie beim Absender nach, und zwar telefonisch, nicht per Antwort auf die Mail.' ),
			meit_b_h( '7. Ein QR-Code statt eines Links', 3 ),
			meit_b_p( 'Immer öfter steckt der Link in einem QR-Code: in der E-Mail, in einem Brief oder auf einem Aufkleber am Parkautomaten. Gescannt wird dann mit dem Handy, wo Filter und der prüfende Blick fehlen. Für QR-Codes gilt deshalb dasselbe wie für Links: vor dem Öffnen die angezeigte Adresse prüfen.' ),
			meit_b_h( '8. Perfektes Deutsch ist kein Beweis', 3 ),
			meit_b_p( 'Früher verrieten holprige Sätze die Fälschung. Heute schreiben Betrüger mit Hilfe von KI-Werkzeugen fehlerfrei, im passenden Ton und oft mit echten Details aus Ihrem Umfeld. Verlassen Sie sich deshalb auf die anderen Prüfpunkte, nicht auf die Rechtschreibung.' ),
			meit_b_tip( 'Machen Sie es zur festen Regel: Geht es um Geld, Passwörter oder eine geänderte Bankverbindung, wird unter der Nummer zurückgerufen, die Sie schon kennen. Dieser eine Anruf kostet eine Minute und verhindert genau die Schäden, gegen die keine Software hilft.' ),
			meit_b_p( '<strong>Gleich selbst ausprobieren?</strong> Im <a href="' . $home . '/phishing-test/">Phishing-Test</a> entscheiden Sie bei neun nachgebauten Mails und SMS, ob sie echt sind oder eine Falle. Danach sehen Sie die Warnzeichen direkt in der Nachricht markiert. Das Ganze dauert rund drei Minuten.' ),
			meit_b_h( 'Schon geklickt? So gehen Sie vor' ),
			meit_b_p( 'Vorweg: Das passiert auch sehr vorsichtigen Menschen. Wichtig ist jetzt, schnell und ruhig zu handeln und es nicht aus Scham zu verschweigen. Je nachdem, was passiert ist:' ),
			meit_b_h( 'Sie haben nur den Link geöffnet', 3 ),
			meit_b_p( 'Seite schließen, nichts eingeben, nichts herunterladen. Meistens ist dann noch nichts passiert. Geben Sie trotzdem Ihrer IT Bescheid, denn vielleicht haben Kolleginnen und Kollegen dieselbe Nachricht bekommen.' ),
			meit_b_h( 'Sie haben Ihr Passwort eingegeben', 3 ),
			$todo(
				array(
					'Passwort sofort von einem anderen, sauberen Gerät aus ändern',
					'Dasselbe Passwort überall ändern, wo Sie es sonst noch verwenden',
					'Zwei-Faktor-Anmeldung (MFA) einschalten, falls noch nicht aktiv',
					'Alle angemeldeten Sitzungen beenden lassen (bei Microsoft 365 erledigt das Ihre IT)',
					'Postfach auf neue Weiterleitungen und Regeln prüfen lassen',
					'IT bzw. ME-IT informieren',
				)
			),
			meit_b_h( 'Sie haben einen Anhang geöffnet oder etwas installiert', 3 ),
			meit_b_p( 'Trennen Sie das Gerät vom Netzwerk (Kabel ziehen, WLAN aus) und rufen Sie sofort Ihre IT an. Sind schon Dateien verschlüsselt, rät die Cyber-Security-Hotline der WKO, den betroffenen und alle anderen Computer, Server und Backups auszuschalten, Server geordnet herunterzufahren und nicht einfach den Stecker zu ziehen. Die weiteren Schritte finden Sie als Checkliste auf unserer Seite <a href="' . $home . '/it-notfall/">IT-Notfall</a>.' ),
			meit_b_h( 'Sie haben Bank- oder Kartendaten eingegeben', 3 ),
			meit_b_p( 'Rufen Sie sofort Ihre Bank an und lassen Sie Karte oder Online-Banking-Zugang sperren. Kontrollieren Sie in den nächsten Wochen Ihre Kontoauszüge genau. Anzeige erstatten können Sie bei jeder Polizeiinspektion.' ),
			meit_b_h( 'Wo und warum Sie Phishing melden sollten' ),
			meit_b_p( 'Melden hilft auch anderen. Leiten Sie Phishing-Mails im Betrieb an die IT weiter, damit Filter angepasst werden können. In Österreich sammelt die <a href="https://www.watchlist-internet.at/">Watchlist Internet</a> aktuelle Betrugsmaschen und warnt davor. Wurde tatsächlich Geld überwiesen oder ein Konto übernommen, erstatten Sie Anzeige bei der Polizei. Und sind in einem Unternehmen personenbezogene Daten betroffen, kann eine Meldung an die Datenschutzbehörde nötig sein, unverzüglich und möglichst binnen 72 Stunden (Art. 33 DSGVO).' ),
			meit_b_h( 'So schützen Sie Ihren Betrieb dauerhaft' ),
			meit_b_list(
				array(
					'<strong>Zwei-Faktor-Anmeldung (MFA)</strong> für E-Mail, Microsoft 365 und Online-Banking. Damit ist ein gestohlenes Passwort allein wertlos. Noch besser sind Passkeys oder Sicherheitsschlüssel, weil sie auf gefälschten Seiten gar nicht funktionieren.',
					'<strong>Ein guter E-Mail-Filter</strong>, der Links beim Anklicken prüft und gefährliche Anhänge aussortiert.',
					'<strong>Kurze, regelmäßige Schulungen</strong> statt einer langen Präsentation einmal im Jahr, mit echten Beispielen aus dem eigenen Postfach.',
					'<strong>Eine klare Regel für Zahlungen:</strong> Bankverbindungen werden nur nach einem Rückruf geändert.',
					'<strong>Melden ohne Angst:</strong> Wer geklickt hat, meldet sich sofort und bekommt dafür keinen Ärger. Jede Minute zählt.',
					'<strong>Aktuelle Geräte und ein Schutz, der Angriffe erkennt</strong> (<a href="' . $home . '/edr-mdr-soc/">EDR und MDR</a>), falls doch einmal etwas durchrutscht.',
				)
			),
			meit_b_h( 'Häufige Fragen zu Phishing' ),
			meit_b_faq(
				array(
					array( 'Ist es gefährlich, eine Phishing-Mail nur zu öffnen?', 'Das bloße Öffnen einer E-Mail ist mit aktuellen Programmen in aller Regel unbedenklich. Gefährlich wird es beim Klick auf Links, beim Öffnen von Anhängen und bei der Eingabe von Daten. Bilder in Mails von Unbekannten sollten trotzdem nicht automatisch nachgeladen werden. Sonst erfahren die Absender, dass Ihre Adresse gelesen wird.' ),
					array( 'Soll ich antworten oder auf „Abmelden“ klicken?', 'Nein. Jede Antwort und jeder Klick auf „Abmelden“ bestätigt, dass Ihre Adresse aktiv ist. Melden Sie die Nachricht als Phishing bzw. Spam und löschen Sie sie.' ),
					array( 'Erkennt der Virenschutz Phishing nicht automatisch?', 'Vieles, aber nicht alles. Gute Filter fangen den Großteil ab, neue Maschen rutschen anfangs aber oft durch, besonders wenn die Mail von einem echten, gehackten Konto kommt. Deshalb braucht es beides: Technik und aufmerksame Menschen.' ),
					array( 'Was ist CEO-Fraud?', 'Dabei geben sich Betrüger als Geschäftsführung oder als Lieferant aus und fordern eine dringende Überweisung oder eine geänderte Bankverbindung. Die Nachricht ist oft kurz, „vertraulich“ und kommt dann, wenn die echte Person schwer erreichbar ist. Schutz bietet eine feste Regel: Zahlungen und Kontoänderungen nur nach Rückruf unter der bekannten Nummer.' ),
				)
			),
			meit_b_p( 'Unsicher, ob eine Nachricht echt ist? Rufen Sie uns an. Gemeinsam ist das meist in ein paar Minuten geklärt. Und wenn Ihr Team Phishing künftig selbst sicher erkennen soll, schulen wir es praxisnah vor Ort oder online.' ),
			meit_b_buttons(
				array(
					array( 'Awareness-Schulung anfragen', $home . '/contact/' ),
					array( 'Checkliste IT-Notfall', $home . '/it-notfall/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Datenschutz-Grundverordnung (EU) 2016/679, Art. 33: Meldung von Verletzungen des Schutzes personenbezogener Daten an die Aufsichtsbehörde', 'https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu' ),
					array( 'Österreichische Datenschutzbehörde', 'https://www.dsb.gv.at/' ),
					array( 'Watchlist Internet: aktuelle Betrugsmaschen in Österreich', 'https://www.watchlist-internet.at/' ),
					array( 'FIDO Alliance: Passkeys', 'https://fidoalliance.org/passkeys/' ),
					array( 'WKO: Cyber-Security-Hotline (Sofortmaßnahmen bei Verschlüsselungstrojanern)', 'https://www.wko.at/it-sicherheit/cyber-security-hotline' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Backup */

	$posts['backup-3-2-1-regel'] = array(
		'title'    => 'Backup nach der 3-2-1-Regel: So sichern kleine Betriebe ihre Daten richtig',
		'category' => array( 'Datensicherung', 'datensicherung' ),
		'image'    => 'hero-backup',
		'excerpt'  => 'Drei Kopien, zwei Speichermedien, eine außer Haus: Was hinter der 3-2-1-Regel steckt, warum ein NAS allein nicht reicht und wie Sie mit einer Checkliste prüfen, ob Ihre Sicherung im Ernstfall wirklich hilft.',
		'meta'     => array(
			'_meit_seo_title' => 'Backup nach der 3-2-1-Regel für kleine Betriebe | ME-IT',
			'_meit_meta_desc' => '3-2-1-Regel einfach erklärt: wie Betriebe und Ordinationen Daten richtig sichern, warum Wiederherstellungstests zählen und was bei Microsoft 365 gilt.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Die 3-2-1-Regel bedeutet: <strong>drei Kopien Ihrer Daten, auf zwei unterschiedlichen Speichermedien, davon eine außer Haus</strong>. Damit Erpressungstrojaner nicht auch die Sicherung verschlüsseln, sollte zusätzlich eine Kopie offline oder unveränderbar gespeichert sein. Außerdem muss die Wiederherstellung regelmäßig getestet werden.' ),
			meit_b_p( '„Wir haben eh ein Backup.“ Diesen Satz hören wir oft, manchmal leider erst dann, wenn es zu spät ist: Die Sicherung lief seit Monaten nicht mehr, lag auf demselben Server oder wurde vom Erpressungstrojaner gleich mitverschlüsselt. Ein Backup ist erst dann eines, wenn Sie Ihre Daten damit tatsächlich zurückbekommen. Die 3-2-1-Regel ist der einfachste Weg dorthin.' ),
			meit_b_h( 'Die 3-2-1-Regel einfach erklärt' ),
			meit_b_stats(
				array(
					array( '3', 'Kopien Ihrer Daten: das Original und zwei Sicherungen' ),
					array( '2', 'verschiedene Speichermedien, zum Beispiel NAS und Cloud' ),
					array( '1', 'Kopie außer Haus, sicher vor Brand, Wasser und Diebstahl' ),
				),
				'11rem'
			),
			meit_b_p( '<strong>Drei Kopien</strong>, weil eine Sicherung allein ausfallen kann, und zwar genau dann, wenn man sie braucht. <strong>Zwei Medien</strong>, damit nicht ein einziger Defekt, etwa im Speichersystem, alles gleichzeitig lahmlegt. Und <strong>eine Kopie außer Haus</strong> (in einem Rechenzentrum, in der Cloud oder auf einer Festplatte, die regelmäßig das Büro verlässt), weil Brand, Wasserschaden oder Einbruch alle Geräte vor Ort auf einmal treffen.' ),
			meit_b_h( 'Warum heute eher 3-2-1-1-0 gilt' ),
			meit_b_p( 'Die klassische Regel stammt aus einer Zeit, in der defekte Festplatten das größte Risiko waren. Heute sind es Erpressungstrojaner, die gezielt nach Sicherungen suchen und sie zuerst zerstören. Deshalb wird die Regel oft erweitert:' ),
			meit_b_list(
				array(
					'<strong>+1 offline oder unveränderbar:</strong> Mindestens eine Kopie ist vom Netzwerk getrennt, etwa auf einer abgesteckten Festplatte, oder so gespeichert, dass sie für eine festgelegte Zeit niemand löschen oder verändern kann, auch kein Angreifer mit Administratorrechten. Das nennt man oft „Immutable Backup“.',
					'<strong>0 Fehler:</strong> Die Sicherung wird überwacht und die Wiederherstellung regelmäßig getestet. Ohne Test wissen Sie schlicht nicht, ob das Backup im Ernstfall funktioniert.',
				)
			),
			meit_b_tip( 'Die häufigste Lücke, die wir sehen: Das NAS ist als Netzlaufwerk verbunden und gleichzeitig die einzige Sicherung. Ein Erpressungstrojaner, der einen PC befällt, erreicht dann auch das Backup. Mindestens eine Kopie muss deshalb außerhalb der Reichweite eines normalen Benutzerkontos liegen.' ),
			meit_b_h( 'Was gehört ins Backup?' ),
			meit_b_p( 'Mehr, als man auf den ersten Blick denkt. Gehen Sie die Liste durch und überlegen Sie bei jedem Punkt, was Ihnen fehlen würde, wenn es morgen weg wäre:' ),
			meit_b_list(
				array(
					'Daten auf dem Server oder NAS: Laufwerke, Ablage, Scans',
					'Datenbanken von Fachprogrammen: Buchhaltung, Warenwirtschaft, Praxissoftware',
					'E-Mails, Kalender und Kontakte',
					'Dateien in Microsoft 365: OneDrive, SharePoint und Teams',
					'Daten, die nur lokal auf Laptops liegen (Desktop, Downloads, eigene Ordner)',
					'Einstellungen von Firewall, Telefonanlage und Netzwerkgeräten',
					'Bei Servern das ganze System als Abbild, damit nicht alles neu installiert werden muss',
				)
			),
			meit_b_h( 'Microsoft 365: Ist das nicht automatisch gesichert?' ),
			meit_b_p( 'Microsoft sorgt dafür, dass seine Rechenzentren laufen und Daten nicht durch einen Hardwaredefekt verloren gehen. Gegen versehentliches Löschen, einen übernommenen Account oder einen Erpressungstrojaner, der synchronisierte OneDrive-Dateien verschlüsselt, schützt das aber nur begrenzt. Gelöschtes lässt sich nur eine gewisse Zeit zurückholen: in OneDrive und SharePoint standardmäßig 93 Tage, endgültig gelöschte E-Mails in Exchange Online standardmäßig 14 Tage. Microsoft spricht selbst von geteilter Verantwortung: Für Ihre Daten sind Sie zuständig. Eine eigene Sicherung der Microsoft-365-Daten ist deshalb für Betriebe sinnvoll.' ),
			meit_b_h( 'Wie oft sichern und wie lange aufheben?' ),
			meit_b_p( 'Zwei Fragen helfen bei der Planung. Erstens: <strong>Wie viel Arbeit dürfen Sie höchstens verlieren?</strong> Wer jeden Abend sichert, verliert im schlimmsten Fall einen Arbeitstag. Für viele Büros ist das in Ordnung, für eine Ordination mit laufender Dokumentation oft nicht. Dann sind mehrere Sicherungen am Tag sinnvoll. Zweitens: <strong>Wie schnell müssen Sie wieder arbeiten können?</strong> Davon hängt ab, ob ein Rückspielen aus der Cloud über Nacht reicht oder ob ein Ersatzsystem vor Ort bereitstehen sollte.' ),
			meit_b_p( 'Bei der Aufbewahrung gelten auch gesetzliche Pflichten: Bücher und Belege müssen in Österreich grundsätzlich sieben Jahre aufbewahrt werden (§ 132 BAO), die ärztliche Dokumentation mindestens zehn Jahre (§ 51 Ärztegesetz). Ein Backup ersetzt kein ordentliches Archiv, sollte aber genug Versionen behalten, um auch ältere Stände zurückholen zu können, denn ein Erpressungstrojaner fällt nicht immer am selben Tag auf.' ),
			meit_b_h( 'Checkliste: Ist Ihr Backup ernstfalltauglich?' ),
			meit_b_p( 'Haken Sie ab, was bei Ihnen zutrifft. Jeder offene Punkt ist ein Thema für das nächste Gespräch mit Ihrer IT.' ),
			$todo(
				array(
					'Es gibt mindestens drei Kopien der wichtigen Daten',
					'Die Kopien liegen auf mindestens zwei verschiedenen Speichermedien',
					'Eine Kopie liegt außer Haus (Rechenzentrum, Cloud oder wechselnde Festplatte)',
					'Eine Kopie ist offline oder unveränderbar gespeichert',
					'Die Sicherung läuft automatisch, nicht „wenn jemand daran denkt“',
					'Fehlgeschlagene Sicherungen fallen jemandem auf (Benachrichtigung oder Überwachung)',
					'Microsoft-365-Daten werden separat gesichert',
					'Die Wiederherstellung wurde in den letzten drei Monaten getestet',
					'Es ist klar, wer im Ernstfall was tut und wie lange die Wiederherstellung dauert',
					'Die Sicherungen sind verschlüsselt, besonders die Kopie außer Haus',
				)
			),
			meit_b_p( 'Lieber mit Auswertung? Unser kostenloser <a href="{{home}}/backup-check/">Backup-Check</a> prüft Ihre Sicherung nach der 3-2-1-1-0-Regel, spielt vier Ernstfälle durch und rechnet aus, wie lange das Zurückholen dauert. Das alles läuft direkt im Browser, ohne dass etwas gespeichert wird.' ),
			meit_b_h( 'So testen Sie die Wiederherstellung' ),
			meit_b_list(
				array(
					'Wählen Sie eine zufällige Datei oder einen Ordner aus der Sicherung, nicht immer denselben.',
					'Stellen Sie sie an einem anderen Ort wieder her, damit nichts überschrieben wird.',
					'Öffnen Sie die Datei und prüfen Sie, ob sie vollständig und aktuell ist.',
					'Einmal im Jahr: einen ganzen Server oder PC testweise wiederherstellen und die Zeit stoppen.',
					'Ergebnis kurz notieren: Datum, was getestet wurde, wie lange es gedauert hat.',
				),
				'',
				true
			),
			meit_b_h( 'Häufige Fragen zum Backup' ),
			meit_b_faq(
				array(
					array( 'Reicht eine externe Festplatte als Backup?', 'Für Privatpersonen ist eine externe Festplatte ein guter Anfang, vorausgesetzt, sie wird nach der Sicherung abgesteckt und eine zweite Kopie liegt woanders, etwa in der Cloud. Für Betriebe reicht eine einzelne Festplatte nicht: Sie fällt irgendwann aus, wird vergessen oder ist im Ernstfall gerade angesteckt.' ),
					array( 'Ist ein RAID schon ein Backup?', 'Nein. Ein RAID schützt vor dem Ausfall einer einzelnen Festplatte, damit der Server weiterläuft. Gelöschte, überschriebene oder verschlüsselte Dateien sind aber auf allen Platten gleichzeitig betroffen. RAID ist Ausfallsicherheit, kein Backup.' ),
					array( 'Sind OneDrive oder Dropbox ein Backup?', 'Nur eingeschränkt. Die Synchronisierung überträgt auch Löschungen und verschlüsselte Dateien in die Cloud. Versionsverlauf und Papierkorb helfen eine Zeit lang, ersetzen aber keine eigenständige Sicherung mit eigener Aufbewahrungsdauer.' ),
					array( 'Wie oft sollte man ein Backup testen?', 'Einzelne Dateien am besten jedes Quartal, die vollständige Wiederherstellung eines Systems mindestens einmal im Jahr und zusätzlich nach größeren Änderungen, etwa einem neuen Server oder einer neuen Software.' ),
				)
			),
			meit_b_p( 'Sie möchten wissen, wie gut Ihre Sicherung wirklich ist? Wir sehen uns Ihr Backup-Konzept an und testen die Wiederherstellung gemeinsam mit Ihnen. Das machen wir für Betriebe und Ordinationen ebenso wie für zuhause.' ),
			meit_b_buttons(
				array(
					array( 'Backup prüfen lassen', $home . '/contact/' ),
					array( 'Cloud Backup & Recovery', $home . '/cloud-backup-disaster-recovery/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Bundesabgabenordnung (BAO), § 132: Aufbewahrung von Büchern, Aufzeichnungen und Belegen', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10003940' ),
					array( 'Unternehmensserviceportal (USP): Aufbewahrungspflicht', 'https://www.usp.gv.at/steuern-finanzen/steuerliche-gewinnermittlung/weitere-informationen-zur-steuerlichen-gewinnermittlung/betriebliches-rechnungswesen/aufbewahrungspflicht.html' ),
					array( 'Ärztegesetz 1998, § 51: Dokumentationspflicht und Auskunftserteilung', 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10011138' ),
					array( 'Microsoft Learn: SharePoint data deletion in Microsoft 365 (93 Tage)', 'https://learn.microsoft.com/sharepoint/sharepoint-data-deletion' ),
					array( 'Microsoft Support: Wiederherstellen gelöschter Dateien oder Ordner in OneDrive (93 Tage bei Geschäftskonten)', 'https://support.microsoft.com/onedrive/restore-deleted-files-or-folders-in-onedrive' ),
					array( 'Microsoft Learn: Recoverable Items folder in Exchange Online (14 Tage)', 'https://learn.microsoft.com/exchange/security-and-compliance/recoverable-items-folder/recoverable-items-folder' ),
					array( 'Microsoft Learn: Shared responsibility in the cloud', 'https://learn.microsoft.com/azure/security/fundamentals/shared-responsibility' ),
				)
			)
		),
	);

	/* ------------------------------------------------------------------ Microsoft 365 */

	$posts['microsoft-365-absichern'] = array(
		'title'    => 'Microsoft 365 absichern: 8 Einstellungen, die jeder Betrieb prüfen sollte',
		'category' => array( 'Microsoft 365', 'microsoft-365' ),
		'image'    => 'ratgeber-m365',
		'excerpt'  => 'Microsoft 365 ist sicher, wenn es richtig eingestellt ist. Diese acht Punkte schließen die häufigsten Lücken in kleinen Betrieben: von der Zwei-Faktor-Anmeldung über Admin-Konten bis zur eigenen Datensicherung.',
		'meta'     => array(
			'_meit_seo_title' => 'Microsoft 365 absichern: 8 Einstellungen für Betriebe | ME-IT',
			'_meit_meta_desc' => 'Microsoft 365 sicher einrichten, verständlich für kleine Betriebe: MFA, Sicherheitsstandards, getrennte Admin-Konten, Weiterleitungen, Freigaben und Backup.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Die wichtigsten Schutzmaßnahmen für Microsoft 365 sind: <strong>Zwei-Faktor-Anmeldung für alle Konten, eigene Administrator-Konten, keine automatischen Weiterleitungen nach außen und eine eigene Datensicherung</strong>. Ohne Business-Premium-Lizenz erledigen die kostenlosen Sicherheitsstandards von Microsoft schon einen großen Teil davon.' ),
			meit_b_p( 'Ein übernommenes Microsoft-365-Konto ist für Angreifer Gold wert: Sie lesen Mails mit, verschicken im Namen des Betriebs gefälschte Rechnungen an Kunden und greifen auf Dateien in OneDrive und SharePoint zu. Meistens gelingt das nicht durch raffinierte Technik, sondern weil ein Passwort ohne zweiten Faktor genügt. Die folgenden acht Punkte sind in vielen Betrieben schnell erledigt und schließen die häufigsten Lücken.' ),
			meit_b_note( 'Die Menüs im Microsoft-365-Admin-Center ändern sich regelmäßig. Wir beschreiben deshalb, <strong>was</strong> eingestellt sein sollte, nicht jeden einzelnen Klick.' ),
			meit_b_h( '1. Zwei-Faktor-Anmeldung für alle' ),
			meit_b_p( 'Die mehrstufige Authentifizierung (MFA) ist die wirksamste einzelne Maßnahme: Selbst wenn ein Passwort per Phishing gestohlen wird, fehlt den Angreifern der zweite Faktor (meist eine Bestätigung in der Microsoft-Authenticator-App). Wichtig ist das „für alle“: Ein einziges Konto ohne MFA, etwa ein altes Sammelpostfach oder der Zugang einer Aushilfe, reicht als Einfallstor. Welche zweite Methode am besten schützt, vergleicht der Artikel <a href="{{post:zwei-faktor-anmeldung}}">Zwei-Faktor-Anmeldung</a>.' ),
			meit_b_h( '2. Sicherheitsstandards oder bedingter Zugriff' ),
			meit_b_p( 'Microsoft bietet zwei Wege, MFA und weitere Grundregeln durchzusetzen. Die <strong>Sicherheitsstandards</strong> (Security Defaults) sind kostenlos und in neueren Umgebungen meist schon aktiv: Sie verlangen MFA, blockieren veraltete Anmeldeverfahren und schützen Administrator-Konten besonders.' ),
			meit_b_p( 'Wer mehr Feinsteuerung braucht, etwa um Anmeldungen nur aus bestimmten Ländern oder nur von betreuten Geräten zuzulassen, verwendet den <strong>bedingten Zugriff</strong> (Conditional Access). Dafür ist Microsoft Entra ID P1 nötig, das zum Beispiel in Microsoft 365 Business Premium enthalten ist. Beides gleichzeitig geht nicht: Wer bedingten Zugriff nutzt, schaltet die Sicherheitsstandards ab und muss deren Schutz mit Regeln für den bedingten Zugriff abbilden. Microsoft stellt dafür auch fertige, von Microsoft verwaltete Regeln bereit.' ),
			meit_b_h( '3. Eigene Konten für die Verwaltung' ),
			meit_b_p( 'Das Konto, mit dem Sie täglich Mails lesen, sollte keine globalen Administratorrechte haben. Legen Sie für die Verwaltung ein eigenes Admin-Konto an, das nur dafür verwendet und besonders gut geschützt wird. Microsoft empfiehlt weniger als fünf globale Administratoren; in kleinen Betrieben reichen meist zwei. Dazu gehört ein Notfallzugang für den Fall, dass ein Admin-Konto gesperrt ist oder die zuständige Person ausfällt. Er wird sicher verwahrt und nur im Ernstfall verwendet. Microsoft empfiehlt dafür zwei Konten und eine Prüfung mindestens alle 90 Tage, ob die Anmeldung noch funktioniert.' ),
			meit_b_h( '4. Keine automatischen Weiterleitungen nach außen' ),
			meit_b_p( 'Eine beliebte Masche nach einer Kontoübernahme: Die Angreifer richten heimlich eine Regel ein, die alle Mails (oder nur solche mit „Rechnung“ im Betreff) an eine fremde Adresse weiterleitet. So lesen sie wochenlang mit, auch wenn das Passwort längst geändert ist. Stellen Sie sicher, dass automatische Weiterleitungen an externe Adressen blockiert sind. Die Microsoft-Vorgabe „Automatisch – Systemgesteuert“ blockiert sie seit 2021 in den meisten Umgebungen, in manchen älteren aber nicht. Microsoft empfiehlt deshalb, die Einstellung in der Richtlinie für ausgehenden Spam ausdrücklich festzulegen, zum Schutz also auf „Aus“. Kontrollieren Sie außerdem nach einem Verdachtsfall die Posteingangsregeln des betroffenen Postfachs.' ),
			meit_b_h( '5. Freigabe-Links mit Bedacht' ),
			meit_b_p( 'In OneDrive und SharePoint lassen sich Dateien mit Links teilen, die jeder öffnen kann, der den Link kennt. Praktisch, aber riskant: Solche Links werden weitergeleitet und bleiben oft jahrelang gültig. Besser ist es, standardmäßig Links für bestimmte Personen oder nur innerhalb des Betriebs zu verwenden und für „Jeder“-Links ein Ablaufdatum festzulegen oder sie ganz abzuschalten.' ),
			meit_b_h( '6. Apps von Drittanbietern kontrollieren' ),
			meit_b_p( 'Eine weniger bekannte Masche: Statt nach dem Passwort zu fragen, bitten Angreifer darum, einer harmlos klingenden App Zugriff auf Postfach oder Dateien zu geben. Wer auf „Akzeptieren“ klickt, erteilt einen Zugriff, der auch nach einer Passwortänderung bestehen bleibt. Schränken Sie deshalb ein, welche Apps Benutzer selbst zulassen dürfen, zum Beispiel nur Apps verifizierter Herausgeber mit geringen Berechtigungen. Alles andere lassen Sie von der IT freigeben.' ),
			meit_b_h( '7. Microsoft-365-Daten zusätzlich sichern' ),
			meit_b_p( 'Microsoft hält den Dienst am Laufen, eine Datensicherung im klassischen Sinn ist aber nicht enthalten: Gelöschte Dateien und Mails lassen sich nur innerhalb bestimmter Fristen zurückholen. Gegen versehentliches Löschen, einen übernommenen Account oder einen Erpressungstrojaner, der synchronisierte Dateien verschlüsselt, hilft eine eigene Sicherung von Exchange, OneDrive, SharePoint und Teams mit eigener Aufbewahrungsdauer. Welche Fristen genau gelten und was eine gute Sicherung können muss, steht im Artikel <a href="{{post:microsoft-365-backup}}">Microsoft 365 sichern</a>.' ),
			meit_b_h( '8. Regelmäßig nachsehen' ),
			meit_b_p( 'Im Microsoft-Defender-Portal zeigt die <strong>Sicherheitsbewertung</strong> (Microsoft Secure Score), welche empfohlenen Einstellungen noch fehlen. Ein Blick einmal im Monat lohnt sich. Ebenso auf die Anmeldeprotokolle: Anmeldungen aus ungewöhnlichen Ländern oder viele fehlgeschlagene Versuche sind Warnzeichen. Mit Business Premium kommen Microsoft Defender for Business für die Geräte und Defender for Office 365 (Plan 1) für E-Mails dazu, der verdächtige Links und Anhänge prüft.' ),
			meit_b_tip( 'Wenn Sie nur eine Sache aus diesem Artikel umsetzen, dann die Zwei-Faktor-Anmeldung für wirklich alle Konten. Sie bringt den größten Gewinn an Sicherheit und ist in kleinen Betrieben meist an einem Nachmittag erledigt, inklusive kurzer Einschulung des Teams.' ),
			meit_b_h( 'Checkliste zum Abhaken' ),
			$todo(
				array(
					'MFA ist für alle Benutzerkonten aktiv, auch für Sammel- und Aushilfskonten',
					'Sicherheitsstandards sind aktiv oder durch Regeln für den bedingten Zugriff ersetzt',
					'Globale Administratorrechte haben nur eigene Admin-Konten (weniger als fünf)',
					'Ein Notfall-Administratorzugang ist angelegt und sicher verwahrt',
					'Automatische Weiterleitungen an externe Adressen sind blockiert',
					'„Jeder“-Freigabe-Links sind eingeschränkt oder haben ein Ablaufdatum',
					'Benutzer können Apps nicht ungeprüft Zugriff erteilen',
					'Exchange, OneDrive, SharePoint und Teams werden separat gesichert',
					'Secure Score und Anmeldungen werden regelmäßig angesehen',
				)
			),
			meit_b_p( 'Lieber gleich durchklicken? Der kostenlose <a href="' . $home . '/microsoft-365-check/">Microsoft-365-Check</a> fragt diese Punkte ab, dazu SPF, DKIM und DMARC sowie die Konten ausgeschiedener Mitarbeiter. Er zeigt, was bei Ihnen offen ist, und druckt das Ergebnis auf Wunsch als Checkliste.' ),
			meit_b_h( 'Häufige Fragen zu Microsoft 365' ),
			meit_b_faq(
				array(
					array( 'Brauchen wir Microsoft 365 Business Premium?', 'Nicht unbedingt. Mit Business Basic oder Standard und den kostenlosen Sicherheitsstandards erreichen Sie bereits einen guten Grundschutz. Business Premium lohnt sich, wenn Sie Regeln für den bedingten Zugriff, eine Geräteverwaltung mit Intune oder den erweiterten Schutz von Microsoft Defender brauchen, etwa weil im Team viel von unterwegs gearbeitet wird.' ),
					array( 'Welche zweite Anmeldemethode ist am sichersten?', 'Am sichersten sind phishing-resistente Verfahren wie Passkeys oder FIDO2-Sicherheitsschlüssel, weil sie auf gefälschten Anmeldeseiten nicht funktionieren. Sehr gut und weit verbreitet ist die Microsoft-Authenticator-App mit Zahlenabgleich. SMS-Codes sind besser als nichts, lassen sich aber leichter abfangen.' ),
					array( 'Wir vermuten, dass ein Konto übernommen wurde. Was tun?', 'Passwort sofort zurücksetzen, alle Sitzungen beenden, die hinterlegten MFA-Methoden des Kontos prüfen und Posteingangsregeln sowie Weiterleitungen kontrollieren. Danach klären, ob über das Konto Mails an Kunden verschickt wurden. Rufen Sie uns an. Die ersten Schritte finden Sie auch auf unserer Seite <a href="' . $home . '/it-notfall/">IT-Notfall</a>.' ),
					array( 'Kann ME-IT die Einstellungen für uns prüfen?', 'Ja. Wir sehen uns Ihre Microsoft-365-Umgebung an, setzen die Punkte dieser Liste um und erklären verständlich, was sich für Ihr Team ändert.' ),
				)
			),
			meit_b_p( 'Sie möchten wissen, wie Ihr Microsoft 365 aufgestellt ist? Für Betriebe in Hallein, Salzburg und im Tennengau prüfen wir die Einstellungen, schließen Lücken und kümmern uns auf Wunsch laufend darum.' ),
			meit_b_buttons(
				array(
					array( 'Microsoft 365 prüfen lassen', $home . '/contact/' ),
					array( 'Windows Server & Microsoft 365', $home . '/windows-server-office-365/', true ),
				),
				'',
				''
			),
			$sources(
				array(
					array( 'Microsoft Learn: Sicherheitsstandards in Microsoft Entra ID', 'https://learn.microsoft.com/entra/fundamentals/security-defaults' ),
					array( 'Microsoft Learn: Best Practices für Microsoft-Entra-Rollen', 'https://learn.microsoft.com/entra/identity/role-based-access-control/best-practices' ),
					array( 'Microsoft Learn: Konten für den Notfallzugriff verwalten', 'https://learn.microsoft.com/entra/identity/role-based-access-control/security-emergency-access' ),
					array( 'Microsoft Learn: Automatische externe Weiterleitung steuern', 'https://learn.microsoft.com/defender-office-365/outbound-spam-policies-external-email-forwarding' ),
					array( 'Microsoft Learn: Best Practices für das Teilen ohne Anmeldung', 'https://learn.microsoft.com/microsoft-365/solutions/best-practices-anonymous-sharing' ),
					array( 'Microsoft Learn: Benutzerzustimmung für Apps konfigurieren', 'https://learn.microsoft.com/entra/identity/enterprise-apps/configure-user-consent' ),
					array( 'Microsoft Learn: Unzulässige Zustimmungserteilungen erkennen und beheben', 'https://learn.microsoft.com/defender-office-365/detect-and-remediate-illicit-consent-grants' ),
					array( 'Microsoft Learn: Microsoft Secure Score', 'https://learn.microsoft.com/defender-xdr/microsoft-secure-score' ),
					array( 'Microsoft Learn: Übersicht über die Sicherheit von Microsoft 365 Business', 'https://learn.microsoft.com/microsoft-365/admin/security-and-compliance/m365b-security-overview' ),
				)
			)
		),
	);

	return $posts;
}
