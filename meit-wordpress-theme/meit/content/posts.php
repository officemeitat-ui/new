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

	/* ------------------------------------------------------------------ Phishing */

	$posts['phishing-erkennen'] = array(
		'title'    => 'Phishing erkennen: 8 Warnzeichen – und was tun, wenn Sie schon geklickt haben',
		'category' => array( 'IT-Sicherheit', 'it-sicherheit' ),
		'image'    => 'ratgeber-phishing',
		'excerpt'  => 'Gefälschte E-Mails sehen heute oft täuschend echt aus. Woran Sie Phishing trotzdem erkennen, welche Maschen gerade im Umlauf sind und was Sie tun, wenn der Link schon geklickt ist.',
		'meta'     => array(
			'_meit_seo_title' => 'Phishing erkennen: 8 Warnzeichen & Sofortmaßnahmen | ME-IT',
			'_meit_meta_desc' => 'Woran Sie Phishing-Mails, -SMS und -Anrufe erkennen und was Sie sofort tun, wenn Sie schon geklickt oder Ihr Passwort eingegeben haben. Praxistipps von ME-IT aus Hallein.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Phishing erkennen Sie vor allem an <strong>Zeitdruck, ungewöhnlichen Bitten und Absendern oder Links, die nicht zur angeblichen Firma passen</strong>. Rechtschreibfehler sind kein verlässliches Zeichen mehr. Haben Sie schon geklickt: nichts mehr eingeben, das Passwort von einem anderen Gerät aus ändern, Bank bzw. IT informieren – und nach einem geöffneten Anhang das Gerät vom Netz trennen.' ),
			meit_b_p( 'Fast jeder Angriff auf einen kleinen Betrieb beginnt gleich: mit einer Nachricht, die echt aussieht. Eine Rechnung vom Lieferanten, eine Paketbenachrichtigung, eine Warnung, dass das Postfach voll ist. Ein Klick, ein eingegebenes Passwort – und die Angreifer sind drin. Die gute Nachricht: Mit ein paar Handgriffen entlarven Sie die meisten Fälschungen in wenigen Sekunden.' ),
			meit_b_h( 'Was ist Phishing überhaupt?' ),
			meit_b_p( 'Beim Phishing geben sich Betrüger als vertrauenswürdige Absender aus – Bank, Paketdienst, Microsoft, ein Kunde oder sogar die eigene Chefin. Ziel ist fast immer eines von drei Dingen: Zugangsdaten abgreifen, eine Überweisung auslösen oder Schadsoftware auf den Rechner bringen. Das funktioniert per E-Mail, genauso aber per SMS („Smishing“), über QR-Codes („Quishing“) oder am Telefon („Vishing“).' ),
			meit_b_h( '8 Warnzeichen, auf die Sie achten sollten' ),
			meit_b_h( '1. Der Absender passt nicht zur Firma', 3 ),
			meit_b_p( 'Angezeigt wird „Microsoft 365“ oder der Name Ihrer Bank, die tatsächliche Adresse gehört aber zu einer ganz anderen Domain. Am PC sehen Sie die echte Adresse, wenn Sie auf den Namen klicken, am Handy durch Tippen auf den Absender. Achtung: Auch echte Adressen werden missbraucht, wenn ein Konto gehackt wurde – deshalb zählen die anderen Zeichen genauso.' ),
			meit_b_h( '2. Es wird Druck gemacht', 3 ),
			meit_b_p( '„Ihr Konto wird in 24 Stunden gesperrt“, „Letzte Mahnung“, „Bitte heute noch erledigen“: Zeitdruck soll verhindern, dass Sie nachdenken. Seriöse Unternehmen sperren Konten nicht per E-Mail-Ultimatum.' ),
			meit_b_h( '3. Die Bitte ist ungewöhnlich', 3 ),
			meit_b_p( 'Eine neue Bankverbindung für einen bekannten Lieferanten, Gutscheinkarten für die Geschäftsführung, eine dringende Überweisung „ganz vertraulich“. Solche Bitten prüfen Sie immer über einen zweiten Weg – am besten mit einem Anruf unter der Nummer, die Sie schon kennen, nicht unter der aus der Nachricht.' ),
			meit_b_h( '4. Der Link führt woanders hin', 3 ),
			meit_b_p( 'Fahren Sie am PC mit der Maus über den Link, ohne zu klicken: Unten im Fenster erscheint die echte Adresse. Am Handy halten Sie den Link lange gedrückt. Entscheidend ist der Teil direkt vor dem ersten Schrägstrich: Bei <code>microsoft.com.login-pruefung.info</code> gehört die Seite zu login-pruefung.info – nicht zu Microsoft.' ),
			meit_b_h( '5. Nach dem Klick wird ein Passwort verlangt', 3 ),
			meit_b_p( 'Sie klicken auf „Dokument ansehen“ und landen auf einer Anmeldeseite, die genau wie Microsoft 365 aussieht? Das ist eine der häufigsten Maschen überhaupt. Melden Sie sich lieber direkt über die bekannte Adresse oder die App an. Ein Passwort-Manager hilft zusätzlich: Er füllt Zugangsdaten auf einer gefälschten Adresse gar nicht erst aus.' ),
			meit_b_h( '6. Ein Anhang, mit dem Sie nicht gerechnet haben', 3 ),
			meit_b_p( 'Vorsicht bei ZIP-Dateien, HTML-Anhängen, Office-Dokumenten, die verlangen, dass Sie „Inhalte aktivieren“, und PDFs, die nur aus einem großen Link bestehen. Haben Sie keine Datei erwartet, fragen Sie beim Absender nach – telefonisch, nicht per Antwort auf die Mail.' ),
			meit_b_h( '7. Ein QR-Code statt eines Links', 3 ),
			meit_b_p( 'Immer öfter steckt der Link in einem QR-Code – in der E-Mail, in einem Brief oder auf einem Aufkleber am Parkautomaten. Gescannt wird dann mit dem Handy, wo Filter und der prüfende Blick fehlen. Für QR-Codes gilt deshalb dasselbe wie für Links: vor dem Öffnen die angezeigte Adresse prüfen.' ),
			meit_b_h( '8. Perfektes Deutsch ist kein Beweis', 3 ),
			meit_b_p( 'Früher verrieten holprige Sätze die Fälschung. Heute schreiben Betrüger mit Hilfe von KI-Werkzeugen fehlerfrei, im passenden Ton und oft mit echten Details aus Ihrem Umfeld. Verlassen Sie sich deshalb auf die anderen Prüfpunkte, nicht auf die Rechtschreibung.' ),
			meit_b_tip( 'Machen Sie es zur festen Regel: Geht es um Geld, Passwörter oder eine geänderte Bankverbindung, wird zurückgerufen – unter der Nummer, die Sie schon kennen. Dieser eine Anruf kostet eine Minute und verhindert genau die Schäden, gegen die keine Software hilft.' ),
			meit_b_p( '<strong>Gleich selbst ausprobieren?</strong> Im <a href="' . $home . '/phishing-test/">Phishing-Test</a> entscheiden Sie bei neun nachgebauten Mails und SMS, ob sie echt sind oder eine Falle. Danach sehen Sie die Warnzeichen direkt in der Nachricht markiert – das dauert rund drei Minuten.' ),
			meit_b_h( 'Schon geklickt? So gehen Sie vor' ),
			meit_b_p( 'Vorweg: Das passiert auch sehr vorsichtigen Menschen. Wichtig ist jetzt, schnell und ruhig zu handeln – und es nicht aus Scham zu verschweigen. Je nachdem, was passiert ist:' ),
			meit_b_h( 'Sie haben nur den Link geöffnet', 3 ),
			meit_b_p( 'Seite schließen, nichts eingeben, nichts herunterladen. Meistens ist dann noch nichts passiert. Geben Sie trotzdem Ihrer IT Bescheid – vielleicht haben Kolleginnen und Kollegen dieselbe Nachricht bekommen.' ),
			meit_b_h( 'Sie haben Ihr Passwort eingegeben', 3 ),
			$todo(
				array(
					'Passwort sofort ändern – von einem anderen, sauberen Gerät aus',
					'Dasselbe Passwort überall ändern, wo Sie es sonst noch verwenden',
					'Zwei-Faktor-Anmeldung (MFA) einschalten, falls noch nicht aktiv',
					'Alle angemeldeten Sitzungen beenden lassen (bei Microsoft 365 erledigt das Ihre IT)',
					'Postfach auf neue Weiterleitungen und Regeln prüfen lassen',
					'IT bzw. ME-IT informieren',
				)
			),
			meit_b_h( 'Sie haben einen Anhang geöffnet oder etwas installiert', 3 ),
			meit_b_p( 'Trennen Sie das Gerät vom Netzwerk – Kabel ziehen, WLAN aus –, aber schalten Sie es nicht aus. Rufen Sie dann sofort Ihre IT an. Die weiteren Schritte finden Sie als Checkliste auf unserer Seite <a href="' . $home . '/it-notfall/">IT-Notfall</a>.' ),
			meit_b_h( 'Sie haben Bank- oder Kartendaten eingegeben', 3 ),
			meit_b_p( 'Rufen Sie sofort Ihre Bank an und lassen Sie Karte oder Online-Banking-Zugang sperren. Kontrollieren Sie in den nächsten Wochen Ihre Kontoauszüge genau. Anzeige erstatten können Sie bei jeder Polizeiinspektion.' ),
			meit_b_h( 'Phishing melden – wo und warum' ),
			meit_b_p( 'Melden hilft auch anderen. Leiten Sie Phishing-Mails im Betrieb an die IT weiter, damit Filter angepasst werden können. In Österreich sammelt die <a href="https://www.watchlist-internet.at/">Watchlist Internet</a> aktuelle Betrugsmaschen und warnt davor. Wurde tatsächlich Geld überwiesen oder ein Konto übernommen, erstatten Sie Anzeige bei der Polizei. Und sind in einem Unternehmen personenbezogene Daten betroffen, kann eine Meldung an die Datenschutzbehörde innerhalb von 72 Stunden nötig sein (Art. 33 DSGVO).' ),
			meit_b_h( 'So schützen Sie Ihren Betrieb dauerhaft' ),
			meit_b_list(
				array(
					'<strong>Zwei-Faktor-Anmeldung (MFA)</strong> für E-Mail, Microsoft 365 und Online-Banking – damit ist ein gestohlenes Passwort allein wertlos. Noch besser sind Passkeys oder Sicherheitsschlüssel, weil sie auf gefälschten Seiten gar nicht funktionieren.',
					'<strong>Ein guter E-Mail-Filter</strong>, der Links beim Anklicken prüft und gefährliche Anhänge aussortiert.',
					'<strong>Kurze, regelmäßige Schulungen</strong> statt einmal im Jahr einer langen Präsentation – mit echten Beispielen aus dem eigenen Postfach.',
					'<strong>Eine klare Regel für Zahlungen:</strong> Bankverbindungen werden nur nach einem Rückruf geändert.',
					'<strong>Melden ohne Angst:</strong> Wer geklickt hat, meldet sich sofort – ohne dass es Ärger gibt. Jede Minute zählt.',
					'<strong>Aktuelle Geräte und ein Schutz, der Angriffe erkennt</strong> (<a href="' . $home . '/edr-mdr-soc/">EDR und MDR</a>), falls doch einmal etwas durchrutscht.',
				)
			),
			meit_b_h( 'Häufige Fragen zu Phishing' ),
			meit_b_faq(
				array(
					array( 'Ist es gefährlich, eine Phishing-Mail nur zu öffnen?', 'Das bloße Öffnen einer E-Mail ist mit aktuellen Programmen in aller Regel unbedenklich. Gefährlich wird es beim Klick auf Links, beim Öffnen von Anhängen und bei der Eingabe von Daten. Bilder in Mails von Unbekannten sollten trotzdem nicht automatisch nachgeladen werden – sonst erfahren die Absender, dass Ihre Adresse gelesen wird.' ),
					array( 'Soll ich antworten oder auf „Abmelden“ klicken?', 'Nein. Jede Antwort und jeder Klick auf „Abmelden“ bestätigt, dass Ihre Adresse aktiv ist. Melden Sie die Nachricht als Phishing bzw. Spam und löschen Sie sie.' ),
					array( 'Erkennt der Virenschutz Phishing nicht automatisch?', 'Vieles, aber nicht alles. Gute Filter fangen den Großteil ab, neue Maschen rutschen anfangs aber oft durch – besonders, wenn die Mail von einem echten, gehackten Konto kommt. Deshalb braucht es beides: Technik und aufmerksame Menschen.' ),
					array( 'Was ist CEO-Fraud?', 'Dabei geben sich Betrüger als Geschäftsführung oder als Lieferant aus und fordern eine dringende Überweisung oder eine geänderte Bankverbindung. Die Nachricht ist oft kurz, „vertraulich“ und kommt dann, wenn die echte Person schwer erreichbar ist. Schutz bietet eine feste Regel: Zahlungen und Kontoänderungen nur nach Rückruf unter der bekannten Nummer.' ),
				)
			),
			meit_b_p( 'Unsicher, ob eine Nachricht echt ist? Rufen Sie uns an – gemeinsam ist das meist in ein paar Minuten geklärt. Und wenn Ihr Team Phishing künftig selbst sicher erkennen soll, schulen wir es praxisnah vor Ort oder online.' ),
			meit_b_buttons(
				array(
					array( 'Awareness-Schulung anfragen', $home . '/contact/' ),
					array( 'Checkliste IT-Notfall', $home . '/it-notfall/', true ),
				),
				'',
				''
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
			'_meit_meta_desc' => '3-2-1-Regel einfach erklärt: wie kleine Betriebe und Ordinationen Daten richtig sichern, warum Wiederherstellungstests wichtig sind und was bei Microsoft 365 gilt. Mit Checkliste.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Die 3-2-1-Regel bedeutet: <strong>drei Kopien Ihrer Daten, auf zwei unterschiedlichen Speichermedien, davon eine außer Haus</strong>. Damit Erpressungstrojaner nicht auch die Sicherung verschlüsseln, sollte zusätzlich eine Kopie offline oder unveränderbar gespeichert sein – und die Wiederherstellung muss regelmäßig getestet werden.' ),
			meit_b_p( '„Wir haben eh ein Backup.“ Diesen Satz hören wir oft – manchmal leider erst dann, wenn es zu spät ist: Die Sicherung lief seit Monaten nicht mehr, lag auf demselben Server oder wurde vom Erpressungstrojaner gleich mitverschlüsselt. Ein Backup ist erst dann eines, wenn Sie Ihre Daten damit tatsächlich zurückbekommen. Die 3-2-1-Regel ist der einfachste Weg dorthin.' ),
			meit_b_h( 'Die 3-2-1-Regel einfach erklärt' ),
			meit_b_stats(
				array(
					array( '3', 'Kopien Ihrer Daten: das Original und zwei Sicherungen' ),
					array( '2', 'verschiedene Speichermedien, zum Beispiel NAS und Cloud' ),
					array( '1', 'Kopie außer Haus – sicher vor Brand, Wasser und Diebstahl' ),
				),
				'11rem'
			),
			meit_b_p( '<strong>Drei Kopien</strong>, weil eine Sicherung allein ausfallen kann – genau dann, wenn man sie braucht. <strong>Zwei Medien</strong>, damit nicht ein einziger Defekt, etwa im Speichersystem, alles gleichzeitig lahmlegt. Und <strong>eine Kopie außer Haus</strong> – in einem Rechenzentrum, in der Cloud oder auf einer Festplatte, die regelmäßig das Büro verlässt –, weil Brand, Wasserschaden oder Einbruch alle Geräte vor Ort auf einmal treffen.' ),
			meit_b_h( 'Warum heute eher 3-2-1-1-0 gilt' ),
			meit_b_p( 'Die klassische Regel stammt aus einer Zeit, in der defekte Festplatten das größte Risiko waren. Heute sind es Erpressungstrojaner, die gezielt nach Sicherungen suchen und sie zuerst zerstören. Deshalb wird die Regel oft erweitert:' ),
			meit_b_list(
				array(
					'<strong>+1 offline oder unveränderbar:</strong> Mindestens eine Kopie ist vom Netzwerk getrennt – etwa eine abgesteckte Festplatte – oder so gespeichert, dass sie für eine festgelegte Zeit niemand löschen oder verändern kann, auch kein Angreifer mit Administratorrechten. Das nennt man oft „Immutable Backup“.',
					'<strong>0 Fehler:</strong> Die Sicherung wird überwacht und die Wiederherstellung regelmäßig getestet. Ohne Test wissen Sie schlicht nicht, ob das Backup im Ernstfall funktioniert.',
				)
			),
			meit_b_tip( 'Die häufigste Lücke, die wir sehen: Das NAS ist als Netzlaufwerk verbunden und gleichzeitig die einzige Sicherung. Ein Erpressungstrojaner, der einen PC befällt, erreicht dann auch das Backup. Mindestens eine Kopie muss deshalb außerhalb der Reichweite eines normalen Benutzerkontos liegen.' ),
			meit_b_h( 'Was gehört ins Backup?' ),
			meit_b_p( 'Mehr, als man auf den ersten Blick denkt. Gehen Sie die Liste durch und überlegen Sie bei jedem Punkt, was Ihnen fehlen würde, wenn es morgen weg wäre:' ),
			meit_b_list(
				array(
					'Daten auf dem Server oder NAS: Laufwerke, Ablage, Scans',
					'Datenbanken von Fachprogrammen – Buchhaltung, Warenwirtschaft, Praxissoftware',
					'E-Mails, Kalender und Kontakte',
					'Dateien in Microsoft 365: OneDrive, SharePoint und Teams',
					'Daten, die nur lokal auf Laptops liegen (Desktop, Downloads, eigene Ordner)',
					'Einstellungen von Firewall, Telefonanlage und Netzwerkgeräten',
					'Bei Servern das ganze System als Abbild, damit nicht alles neu installiert werden muss',
				)
			),
			meit_b_h( 'Microsoft 365: Ist das nicht automatisch gesichert?' ),
			meit_b_p( 'Microsoft sorgt dafür, dass seine Rechenzentren laufen und Daten nicht durch einen Hardware-Defekt verloren gehen. Gegen versehentliches Löschen, einen übernommenen Account oder einen Erpressungstrojaner, der synchronisierte OneDrive-Dateien verschlüsselt, schützt das aber nur begrenzt. Gelöschtes lässt sich nur eine gewisse Zeit zurückholen: in OneDrive und SharePoint standardmäßig 93 Tage, endgültig gelöschte E-Mails in Exchange Online standardmäßig 14 Tage. Microsoft spricht selbst von geteilter Verantwortung – für Ihre Daten sind Sie zuständig. Eine eigene Sicherung der Microsoft-365-Daten ist deshalb für Betriebe sinnvoll.' ),
			meit_b_h( 'Wie oft sichern – und wie lange aufheben?' ),
			meit_b_p( 'Zwei Fragen helfen bei der Planung. Erstens: <strong>Wie viel Arbeit dürfen Sie höchstens verlieren?</strong> Wer jeden Abend sichert, verliert im schlimmsten Fall einen Arbeitstag. Für viele Büros ist das in Ordnung, für eine Ordination mit laufender Dokumentation oft nicht – dann sind mehrere Sicherungen am Tag sinnvoll. Zweitens: <strong>Wie schnell müssen Sie wieder arbeiten können?</strong> Davon hängt ab, ob ein Rückspielen aus der Cloud über Nacht reicht oder ob ein Ersatzsystem vor Ort bereitstehen sollte.' ),
			meit_b_p( 'Bei der Aufbewahrung gelten auch gesetzliche Pflichten: Bücher und Belege müssen in Österreich grundsätzlich sieben Jahre aufbewahrt werden (§ 132 BAO), die ärztliche Dokumentation mindestens zehn Jahre (§ 51 Ärztegesetz). Ein Backup ersetzt kein ordentliches Archiv, sollte aber genug Versionen behalten, um auch ältere Stände zurückholen zu können – ein Erpressungstrojaner fällt nicht immer am selben Tag auf.' ),
			meit_b_h( 'Checkliste: Ist Ihr Backup ernstfalltauglich?' ),
			meit_b_p( 'Haken Sie ab, was bei Ihnen zutrifft. Jeder offene Punkt ist ein Thema für das nächste Gespräch mit Ihrer IT.' ),
			$todo(
				array(
					'Es gibt mindestens drei Kopien der wichtigen Daten',
					'Die Kopien liegen auf mindestens zwei verschiedenen Speichermedien',
					'Eine Kopie liegt außer Haus (Rechenzentrum, Cloud oder wechselnde Festplatte)',
					'Eine Kopie ist offline oder unveränderbar gespeichert',
					'Die Sicherung läuft automatisch – nicht „wenn jemand daran denkt“',
					'Fehlgeschlagene Sicherungen fallen jemandem auf (Benachrichtigung oder Überwachung)',
					'Microsoft-365-Daten werden separat gesichert',
					'Die Wiederherstellung wurde in den letzten drei Monaten getestet',
					'Es ist klar, wer im Ernstfall was tut und wie lange die Wiederherstellung dauert',
					'Die Sicherungen sind verschlüsselt, besonders die Kopie außer Haus',
				)
			),
			meit_b_p( 'Lieber mit Auswertung? Unser kostenloser <a href="{{home}}/backup-check/">Backup-Check</a> prüft Ihre Sicherung nach der 3-2-1-1-0-Regel, spielt vier Ernstfälle durch und rechnet aus, wie lange das Zurückholen dauert – direkt im Browser, ohne dass etwas gespeichert wird.' ),
			meit_b_h( 'So testen Sie die Wiederherstellung' ),
			meit_b_list(
				array(
					'Wählen Sie eine zufällige Datei oder einen Ordner aus der Sicherung – nicht immer denselben.',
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
					array( 'Reicht eine externe Festplatte als Backup?', 'Für Privatpersonen ist eine externe Festplatte ein guter Anfang – vorausgesetzt, sie wird nach der Sicherung abgesteckt und eine zweite Kopie liegt woanders, etwa in der Cloud. Für Betriebe reicht eine einzelne Festplatte nicht: Sie fällt irgendwann aus, wird vergessen oder ist im Ernstfall gerade angesteckt.' ),
					array( 'Ist ein RAID schon ein Backup?', 'Nein. Ein RAID schützt vor dem Ausfall einer einzelnen Festplatte, damit der Server weiterläuft. Gelöschte, überschriebene oder verschlüsselte Dateien sind aber auf allen Platten gleichzeitig betroffen. RAID ist Ausfallsicherheit, kein Backup.' ),
					array( 'Sind OneDrive oder Dropbox ein Backup?', 'Nur eingeschränkt. Die Synchronisierung überträgt auch Löschungen und verschlüsselte Dateien in die Cloud. Versionsverlauf und Papierkorb helfen eine Zeit lang, ersetzen aber keine eigenständige Sicherung mit eigener Aufbewahrungsdauer.' ),
					array( 'Wie oft sollte man ein Backup testen?', 'Einzelne Dateien am besten jedes Quartal, die vollständige Wiederherstellung eines Systems mindestens einmal im Jahr – und zusätzlich nach größeren Änderungen, etwa einem neuen Server oder einer neuen Software.' ),
				)
			),
			meit_b_p( 'Sie möchten wissen, wie gut Ihre Sicherung wirklich ist? Wir sehen uns Ihr Backup-Konzept an und testen die Wiederherstellung gemeinsam mit Ihnen – für Betriebe und Ordinationen ebenso wie für zuhause.' ),
			meit_b_buttons(
				array(
					array( 'Backup prüfen lassen', $home . '/contact/' ),
					array( 'Cloud Backup & Recovery', $home . '/cloud-backup-disaster-recovery/', true ),
				),
				'',
				''
			)
		),
	);

	/* ------------------------------------------------------------------ Microsoft 365 */

	$posts['microsoft-365-absichern'] = array(
		'title'    => 'Microsoft 365 absichern: 8 Einstellungen, die jeder Betrieb prüfen sollte',
		'category' => array( 'Microsoft 365', 'microsoft-365' ),
		'image'    => 'm365-laptop',
		'excerpt'  => 'Microsoft 365 ist sicher – wenn es richtig eingestellt ist. Diese acht Punkte schließen die häufigsten Lücken in kleinen Betrieben: von der Zwei-Faktor-Anmeldung über Admin-Konten bis zur eigenen Datensicherung.',
		'meta'     => array(
			'_meit_seo_title' => 'Microsoft 365 absichern: 8 Einstellungen für Betriebe | ME-IT',
			'_meit_meta_desc' => 'Microsoft 365 sicher einrichten: MFA, Sicherheitsstandards, getrennte Admin-Konten, Weiterleitungen, Freigaben und Backup – die wichtigsten Einstellungen für kleine Betriebe, verständlich erklärt.',
		),
		'content'  => meit_b_join(
			meit_b_answer( 'Die wichtigsten Schutzmaßnahmen für Microsoft 365 sind: <strong>Zwei-Faktor-Anmeldung für alle Konten, eigene Administrator-Konten, keine automatischen Weiterleitungen nach außen und eine eigene Datensicherung</strong>. Ohne Business-Premium-Lizenz erledigen die kostenlosen Sicherheitsstandards von Microsoft schon einen großen Teil davon.' ),
			meit_b_p( 'Ein übernommenes Microsoft-365-Konto ist für Angreifer Gold wert: Sie lesen Mails mit, verschicken im Namen des Betriebs gefälschte Rechnungen an Kunden und greifen auf Dateien in OneDrive und SharePoint zu. Meistens gelingt das nicht durch raffinierte Technik, sondern weil ein Passwort ohne zweiten Faktor genügt. Die folgenden acht Punkte sind in vielen Betrieben schnell erledigt – und schließen die häufigsten Lücken.' ),
			meit_b_note( 'Die Menüs im Microsoft-365-Admin-Center ändern sich regelmäßig. Wir beschreiben deshalb, <strong>was</strong> eingestellt sein sollte – nicht jeden einzelnen Klick.' ),
			meit_b_h( '1. Zwei-Faktor-Anmeldung für alle' ),
			meit_b_p( 'Die mehrstufige Authentifizierung (MFA) ist die wirksamste einzelne Maßnahme: Selbst wenn ein Passwort per Phishing gestohlen wird, fehlt den Angreifern der zweite Faktor – meist eine Bestätigung in der Microsoft-Authenticator-App. Wichtig ist das „für alle“: Ein einziges Konto ohne MFA, etwa ein altes Sammelpostfach oder der Zugang einer Aushilfe, reicht als Einfallstor.' ),
			meit_b_h( '2. Sicherheitsstandards oder bedingter Zugriff' ),
			meit_b_p( 'Microsoft bietet zwei Wege, MFA und weitere Grundregeln durchzusetzen. Die <strong>Sicherheitsstandards</strong> (Security Defaults) sind kostenlos und in neueren Umgebungen meist schon aktiv: Sie verlangen MFA, blockieren veraltete Anmeldeverfahren und schützen Administrator-Konten besonders.' ),
			meit_b_p( 'Wer mehr Feinsteuerung braucht – etwa Anmeldungen nur aus bestimmten Ländern oder nur von betreuten Geräten zulassen –, verwendet den <strong>bedingten Zugriff</strong> (Conditional Access). Dafür ist Microsoft Entra ID P1 nötig, das zum Beispiel in Microsoft 365 Business Premium enthalten ist. Beides gleichzeitig geht nicht: Wer bedingten Zugriff nutzt, schaltet die Sicherheitsstandards ab und muss deren Schutz mit eigenen Regeln vollständig abbilden.' ),
			meit_b_h( '3. Eigene Konten für die Verwaltung' ),
			meit_b_p( 'Das Konto, mit dem Sie täglich Mails lesen, sollte keine globalen Administratorrechte haben. Legen Sie für die Verwaltung ein eigenes Admin-Konto an, das nur dafür verwendet und besonders gut geschützt wird. Microsoft empfiehlt weniger als fünf globale Administratoren; in kleinen Betrieben reichen meist zwei. Dazu gehört ein Notfallzugang für den Fall, dass ein Admin-Konto gesperrt ist oder die zuständige Person ausfällt – sicher verwahrt und nur im Ernstfall verwendet.' ),
			meit_b_h( '4. Keine automatischen Weiterleitungen nach außen' ),
			meit_b_p( 'Eine beliebte Masche nach einer Kontoübernahme: Die Angreifer richten heimlich eine Regel ein, die alle Mails – oder nur solche mit „Rechnung“ im Betreff – an eine fremde Adresse weiterleitet. So lesen sie wochenlang mit, auch wenn das Passwort längst geändert ist. Stellen Sie sicher, dass automatische Weiterleitungen an externe Adressen blockiert sind (in neueren Umgebungen ist das Standard), und kontrollieren Sie nach einem Verdachtsfall die Posteingangsregeln des betroffenen Postfachs.' ),
			meit_b_h( '5. Freigabe-Links mit Bedacht' ),
			meit_b_p( 'In OneDrive und SharePoint lassen sich Dateien mit Links teilen, die jeder öffnen kann, der den Link kennt. Praktisch, aber riskant: Solche Links werden weitergeleitet und bleiben oft jahrelang gültig. Besser ist es, standardmäßig Links für bestimmte Personen oder nur innerhalb des Betriebs zu verwenden und für „Jeder“-Links ein Ablaufdatum festzulegen – oder sie ganz abzuschalten.' ),
			meit_b_h( '6. Apps von Drittanbietern kontrollieren' ),
			meit_b_p( 'Eine weniger bekannte Masche: Statt nach dem Passwort zu fragen, bitten Angreifer darum, einer harmlos klingenden App Zugriff auf Postfach oder Dateien zu geben. Wer auf „Akzeptieren“ klickt, erteilt einen Zugriff, der auch nach einer Passwortänderung bestehen bleibt. Schränken Sie deshalb ein, welche Apps Benutzer selbst zulassen dürfen – zum Beispiel nur Apps verifizierter Herausgeber mit geringen Berechtigungen –, und lassen Sie alles andere von der IT freigeben.' ),
			meit_b_h( '7. Microsoft-365-Daten zusätzlich sichern' ),
			meit_b_p( 'Microsoft hält den Dienst am Laufen, eine Datensicherung im klassischen Sinn ist aber nicht enthalten: Gelöschte Dateien und Mails lassen sich nur innerhalb bestimmter Fristen zurückholen. Gegen versehentliches Löschen, einen übernommenen Account oder einen Erpressungstrojaner, der synchronisierte Dateien verschlüsselt, hilft eine eigene Sicherung von Exchange, OneDrive, SharePoint und Teams mit eigener Aufbewahrungsdauer. Mehr dazu im Artikel <a href="{{post:backup-3-2-1-regel}}">Backup nach der 3-2-1-Regel</a>.' ),
			meit_b_h( '8. Regelmäßig nachsehen' ),
			meit_b_p( 'Im Microsoft-Defender-Portal zeigt die <strong>Sicherheitsbewertung</strong> (Microsoft Secure Score), welche empfohlenen Einstellungen noch fehlen – sortiert nach Wirkung. Ein Blick einmal im Monat lohnt sich. Ebenso auf die Anmeldeprotokolle: Anmeldungen aus ungewöhnlichen Ländern oder viele fehlgeschlagene Versuche sind Warnzeichen. Mit Business Premium kommen Microsoft Defender for Business für die Geräte und Defender for Office 365 (Plan 1) für E-Mails dazu, der verdächtige Links und Anhänge prüft.' ),
			meit_b_tip( 'Wenn Sie nur eine Sache aus diesem Artikel umsetzen, dann die Zwei-Faktor-Anmeldung für wirklich alle Konten. Sie bringt den größten Gewinn an Sicherheit und ist in kleinen Betrieben meist an einem Nachmittag erledigt – inklusive kurzer Einschulung des Teams.' ),
			meit_b_h( 'Checkliste zum Abhaken' ),
			$todo(
				array(
					'MFA ist für alle Benutzerkonten aktiv – auch für Sammel- und Aushilfskonten',
					'Sicherheitsstandards sind aktiv oder durch Regeln für den bedingten Zugriff ersetzt',
					'Globale Administratorrechte haben nur eigene Admin-Konten (weniger als fünf)',
					'Ein Notfall-Administratorzugang ist angelegt und sicher verwahrt',
					'Automatische Weiterleitungen an externe Adressen sind blockiert',
					'„Jeder“-Freigabelinks sind eingeschränkt oder haben ein Ablaufdatum',
					'Benutzer können Apps nicht ungeprüft Zugriff erteilen',
					'Exchange, OneDrive, SharePoint und Teams werden separat gesichert',
					'Secure Score und Anmeldungen werden regelmäßig angesehen',
				)
			),
			meit_b_h( 'Häufige Fragen zu Microsoft 365' ),
			meit_b_faq(
				array(
					array( 'Brauchen wir Microsoft 365 Business Premium?', 'Nicht unbedingt. Mit Business Basic oder Standard und den kostenlosen Sicherheitsstandards erreichen Sie bereits einen guten Grundschutz. Business Premium lohnt sich, wenn Sie Regeln für den bedingten Zugriff, eine Geräteverwaltung mit Intune oder den erweiterten Schutz von Microsoft Defender brauchen – etwa weil im Team viel von unterwegs gearbeitet wird.' ),
					array( 'Welche zweite Anmeldemethode ist am sichersten?', 'Am sichersten sind phishing-resistente Verfahren wie Passkeys oder FIDO2-Sicherheitsschlüssel, weil sie auf gefälschten Anmeldeseiten nicht funktionieren. Sehr gut und weit verbreitet ist die Microsoft-Authenticator-App mit Zahlenabgleich. SMS-Codes sind besser als nichts, lassen sich aber leichter abfangen.' ),
					array( 'Wir vermuten, dass ein Konto übernommen wurde. Was tun?', 'Passwort sofort zurücksetzen, alle Sitzungen beenden, die hinterlegten MFA-Methoden des Kontos prüfen und Posteingangsregeln sowie Weiterleitungen kontrollieren. Danach klären, ob über das Konto Mails an Kunden verschickt wurden. Rufen Sie uns an – die ersten Schritte finden Sie auch auf unserer Seite <a href="' . $home . '/it-notfall/">IT-Notfall</a>.' ),
					array( 'Kann ME-IT die Einstellungen für uns prüfen?', 'Ja. Wir sehen uns Ihre Microsoft-365-Umgebung an, setzen die Punkte dieser Liste um und erklären verständlich, was sich für Ihr Team ändert.' ),
				)
			),
			meit_b_p( 'Sie möchten wissen, wie Ihr Microsoft 365 aufgestellt ist? Wir prüfen die Einstellungen, schließen Lücken und kümmern uns auf Wunsch laufend darum – für Betriebe in Hallein, Salzburg und im Tennengau.' ),
			meit_b_buttons(
				array(
					array( 'Microsoft 365 prüfen lassen', $home . '/contact/' ),
					array( 'Windows Server & Microsoft 365', $home . '/windows-server-office-365/', true ),
				),
				'',
				''
			)
		),
	);

	return $posts;
}
