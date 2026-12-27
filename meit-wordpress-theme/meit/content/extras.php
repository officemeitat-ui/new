<?php
/**
 * Ergänzungen je Leistungsseite: „Kurz gesagt“-Antwort, Bild, Tipp von Michael, Beitragsbild.
 *
 * Schreibregeln (damit es nach Mensch klingt und gefunden wird):
 * - Erst die Antwort, dann die Erklärung. Wer, was, wo – im ersten Satz.
 * - Konkrete Orte und Situationen statt Werbefloskeln („maßgeschneidert“, „innovativ“, „ganzheitlich“).
 * - Nichts versprechen, was nicht im Vertrag steht. Keine erfundenen Zahlen.
 * - Tipps sind echte Ratschläge, die auch ohne Auftrag helfen.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ergänzungen je Seite.
 *
 * @return array slug => [ answer, img, img_caption, tip, hero ]
 */
function meit_content_extras() {
	return array(
		'neugruender'                              => array(
			'hero'   => 'hero-neugruender',
			'img'    => 'startup-notizbuch',
			'answer' => 'ME-IT richtet für Gründerinnen und Gründer in Salzburg und im Tennengau die komplette IT ein: Domain und E-Mail, Microsoft 365, Laptop, Drucker, WLAN, Backup und Virenschutz. Sie bekommen nur, was Sie zum Start wirklich brauchen, und alles lässt sich später erweitern, ohne neu anzufangen.',
			'tip'    => 'Legen Sie Domain und E-Mail von Anfang an auf Ihren Firmennamen an, nicht auf eine Gratis-Adresse. Und schalten Sie die Zwei-Faktor-Anmeldung ein, bevor die erste Rechnung verschickt wird. Beides kostet am ersten Tag zehn Minuten, später oft einen ganzen Nachmittag.',
		),
		'windows-server-office-365'                => array(
			'hero'   => 'hero-server',
			'img'    => 'm365-laptop',
			'answer' => 'ME-IT richtet Windows Server und Microsoft 365 für Betriebe in Hallein und Salzburg ein, zieht bestehende Postfächer und Dateien ohne Datenverlust um und betreut den laufenden Betrieb: Updates, Benutzer, Lizenzen, Sicherheit und Backup.',
			'tip'    => 'Microsoft 365 ist nicht automatisch gesichert. Gelöschte Mails und überschriebene Dateien holt Microsoft nur eine begrenzte Zeit zurück. Ein eigenes Backup für Postfächer, OneDrive und SharePoint ist deshalb kein Luxus, sondern Pflicht, sobald dort Geschäftsdaten liegen.',
		),
		'ki-im-betrieb'                            => array(
			'img'    => 'm365-laptop',
			'answer' => 'ME-IT unterstützt kleine und mittlere Betriebe in Hallein, Salzburg und im Tennengau bei KI: Wir helfen bei der Wahl zwischen Microsoft 365 Copilot und ChatGPT, räumen die Zugriffsrechte auf, richten Konten und Lizenzen ein und schulen Ihr Team ein. Auf Wunsch automatisieren wir auch wiederkehrende Aufgaben oder bauen einen Chat-Assistenten für Ihre Website.',
			'tip'    => 'Fangen Sie mit einer Aufgabe an, die jede Woche vorkommt und bei der ein Fehler nicht wehtut, zum Beispiel mit Besprechungsnotizen. Nach ein paar Wochen sehen Sie, ob Sie damit wirklich Zeit sparen. Erst dann weitere Lizenzen kaufen.',
		),
		'netzwerk-wlan-loesungen'                  => array(
			'hero'   => 'hero-netzwerk',
			'img'    => 'netzwerk-switch',
			'answer' => 'ME-IT plant, verkabelt und betreut Netzwerke und WLAN für Büros, Ordinationen und Gewerbebetriebe im Tennengau und in Salzburg. Gäste, Geräte und Büro bekommen getrennte Netze (VLANs), damit ein Problem dort bleibt, wo es entsteht.',
			'tip'    => 'Wenn das WLAN langsam ist, liegt es selten am Internetanschluss. Meist hängen zu viele Geräte an einem Access Point oder der Router steht im Kasten. Bevor Sie einen schnelleren Tarif kaufen: erst messen lassen.',
		),
		'virtualisierung'                          => array(
			'hero'   => 'hero-virtualisierung',
			'img'    => 'hyperv',
			'answer' => 'Mit Servervirtualisierung (Hyper-V) laufen mehrere Server als virtuelle Maschinen auf einer Hardware. ME-IT plant und betreibt solche Umgebungen für kleine und mittlere Betriebe: weniger Geräte, weniger Stromkosten und eine deutlich schnellere Wiederherstellung im Notfall.',
			'tip'    => 'Der größte Vorteil zeigt sich erst im Ernstfall: Eine virtuelle Maschine lässt sich als Ganzes sichern und auf anderer Hardware wieder starten. Planen Sie deshalb Virtualisierung und Backup immer gemeinsam.',
		),
		'hardware-verkauf'                         => array(
			'hero'   => 'hero-hardware',
			'img'    => 'hardware-geraete',
			'answer' => 'ME-IT verkauft PCs, Laptops, Monitore, Server, NAS-Speicher und Netzwerktechnik für Betriebe und Privatkunden in Hallein, Salzburg und im Tennengau: passend ausgewählt, geliefert, eingerichtet und auf Wunsch laufend betreut. Sie bekommen Gerät, Einrichtung und Betreuung bei uns und brauchen keine separate Bestellung beim Diskonter.',
			'tip'    => 'Kaufen Sie für den Betrieb lieber Business-Geräte als Angebote aus dem Prospekt: Sie lassen sich zentral verwalten, Ersatzteile gibt es länger, und der Aufpreis rechnet sich oft schon beim ersten Defekt.',
		),
		'it-risikoanalyse-fuer-unternehmen'        => array(
			'hero'   => 'hero-risikoanalyse',
			'img'    => 'risikoanalyse-matrix',
			'answer' => 'Die IT-Risikoanalyse von ME-IT zeigt kleinen und mittleren Unternehmen in Salzburg und im Tennengau, wo ihre IT verwundbar ist: bei Microsoft-365-Konten, Firewall und Netzwerk, Backup und Server sowie beim E-Mail-Schutz. In einem persönlichen Gespräch erhalten Sie eine verständliche Einschätzung und klare Prioritäten.',
			'tip'    => 'Fangen Sie bei den Konten an: Ein einziges Microsoft-365-Konto ohne Zwei-Faktor-Anmeldung reicht Angreifern oft als Einstieg. Das zu schließen dauert meist nur Minuten.',
		),
		'drucker-plotter-service-hallein-salzburg' => array(
			'hero'   => 'hero-drucker',
			'img'    => 'drucker-geraete',
			'answer' => 'ME-IT berät beim Kauf von Druckern, Multifunktionsgeräten und Plottern, liefert und richtet sie im Netzwerk ein, unabhängig vom Hersteller. Reparatur und Wartung übernehmen wir speziell für HP-DesignJet- und andere HP-Großformatplotter, in Hallein, Salzburg und Umgebung.',
			'tip'    => 'Rechnen Sie beim Druckerkauf nicht nur den Gerätepreis, sondern die Kosten pro Seite über drei bis fünf Jahre. Ein billiges Gerät mit teuren Patronen ist am Ende fast immer die teuerste Lösung.',
		),
		'securepoint-firewall-it-security'         => array(
			'hero'   => 'hero-firewall',
			'img'    => 'firewall-securepoint',
			'answer' => 'ME-IT schützt die IT von Unternehmen in Salzburg und im Tennengau mehrschichtig: Securepoint-Firewall am Internetzugang, zentral überwachter Virenschutz auf jedem Gerät, abgesicherte E-Mails und Schulungen, damit Ihr Team Phishing erkennt. Für Rund-um-die-Uhr-Überwachung gibt es EDR, MDR und SOC.',
			'tip'    => 'Die wirksamste Maßnahme kostet nichts: Schalten Sie für Microsoft 365, das Online-Banking und den Fernzugang die Zwei-Faktor-Anmeldung ein. Viele erfolgreiche Angriffe beginnen mit einem gestohlenen Passwort.',
		),
		'cloud-backup-disaster-recovery'           => array(
			'hero'   => 'hero-backup',
			'img'    => 'cloud-backup-veeam',
			'answer' => 'ME-IT richtet für Unternehmen automatische Backups nach der 3-2-1-Regel ein: eine Sicherung im Haus für schnelle Rückspielung, eine verschlüsselte Kopie außer Haus für den Ernstfall. Dazu kommt ein Wiederanlaufplan, damit nach einem Ausfall klar ist, was zuerst wieder laufen muss.',
			'tip'    => 'Fragen Sie Ihren IT-Betreuer nicht „Haben wir ein Backup?“, sondern „Wann haben wir zuletzt etwas daraus zurückgespielt?“. Erst ein getesteter Restore zeigt, dass die Sicherung im Ernstfall funktioniert.',
		),
		'voip-video-kommunikation'                 => array(
			'hero'   => 'hero-voip',
			'img'    => 'voip-telefon',
			'answer' => 'ME-IT richtet VoIP-Telefonanlagen und Videokonferenzen für Betriebe in Hallein und Salzburg ein. Ihre Firmennummer läuft über das Internet und klingelt am Tischtelefon, am PC oder am Handy, ob im Büro, im Homeoffice oder unterwegs. Auf Wunsch auch mit Microsoft Teams.',
			'tip'    => 'Telefonie braucht ein stabiles Netzwerk. Wenn Gespräche abgehackt klingen, liegt das meist nicht an der Telefonanlage, sondern an fehlender Priorisierung im Netzwerk. Das lässt sich am Router oder Switch einstellen.',
		),
		'pc-laptop-service'                        => array(
			'hero'   => 'hero-pc',
			'img'    => 'hero-privat',
			'answer' => 'ME-IT repariert, reinigt und rüstet PCs und Laptops für Privatkunden und kleine Betriebe in Hallein, Salzburg und im Tennengau auf: Fehlersuche, Virenentfernung, Windows-Neuinstallation, SSD- und Speicher-Aufrüstung, Datenrettung. Vor Ort, in der Werkstatt oder per Fernwartung.',
			'tip'    => 'Ein langsamer Laptop ist oft kein Fall für einen Neukauf. Eine SSD statt der alten Festplatte macht viele Geräte wieder schnell, und das zu einem Bruchteil des Preises eines neuen Geräts.',
		),
		'wlan-heimnetzwerke'                       => array(
			'hero'   => 'hero-wlan-heim',
			'img'    => '',
			'answer' => 'ME-IT richtet WLAN und Heimnetzwerke in Hallein, Salzburg und Umgebung ein: Mesh-Systeme und Access Points für gutes WLAN in jedem Zimmer, dazu Drucker, Fernseher, NAS und Smart-Home-Geräte sicher im Netz.',
			'tip'    => 'Smart-Home-Geräte und Fernseher gehören in ein eigenes Gast- oder Geräte-WLAN. So kommen sie ins Internet, aber nicht an Ihren Laptop oder die Familienfotos auf dem NAS.',
		),
		'backup-datensicherheit'                   => array(
			'hero'   => 'hero-backup-privat',
			'img'    => 'backup-privat-cloud',
			'answer' => 'ME-IT richtet für Privatkunden automatische Backups ein, damit Fotos und Dokumente einen Festplattendefekt, Diebstahl oder Virenbefall überstehen: auf externe Festplatte oder NAS und zusätzlich verschlüsselt in die Cloud.',
			'tip'    => 'Eine externe Festplatte, die ständig am Laptop hängt, ist kein Schutz vor Erpressungssoftware, denn sie wird mitverschlüsselt. Stecken Sie die Sicherung nach dem Backup ab, oder nutzen Sie zusätzlich ein Cloud-Backup.',
		),
		'videoueberwachung-zuhause'                => array(
			'hero'   => 'hero-video',
			'img'    => 'video-app',
			'answer' => 'ME-IT plant, montiert und richtet Videoüberwachung für Häuser und Wohnungen in Hallein und Salzburg ein, mit Live-Bild am Handy und Aufzeichnung lokal oder in der Cloud. Wir beraten auch dazu, was Kameras filmen dürfen und was nicht.',
			'tip'    => 'Richten Sie Kameras nur auf Ihr eigenes Grundstück. Öffentlicher Gehsteig oder Nachbars Garten haben im Bild nichts verloren. Und ändern Sie das Standardpasswort der Kamera, bevor sie ins Internet geht.',
		),
	);
}
