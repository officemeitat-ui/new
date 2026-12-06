<?php
/**
 * IT-Lexikon: Startbestand der Begriffe.
 *
 * Wird beim Einrichten (Design → ME-IT Inhalte) als Einträge unter „IT-Lexikon“ angelegt.
 * Danach werden die Begriffe nur noch im Admin bearbeitet – vorhandene Einträge
 * überschreibt der Importer nicht.
 *
 * Felder: title (Begriff), also (andere Schreibweisen, mit Komma getrennt – auch für das
 * Erkennen im Text), short („Kurz erklärt“, ein bis zwei Sätze), text (ausführlicher,
 * Absätze mit Leerzeile), link (Slug der passenden Seite oder „post:slug“ für einen
 * Ratgeber-Artikel).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Begriffe.
 *
 * @return array
 */
function meit_content_glossary() {
	return array(
		'3-2-1-regel'                  => array(
			'title' => '3-2-1-Regel',
			'also'  => '3-2-1-Backup, 3-2-1-Prinzip, 3-2-1-1-0-Regel',
			'short' => 'Faustregel für eine sichere Datensicherung: drei Kopien Ihrer Daten, auf zwei verschiedenen Speichermedien, eine davon außer Haus.',
			'text'  => "Die Originaldaten zählen als erste Kopie. Dazu kommt zum Beispiel eine Sicherung auf einem NAS im Büro und eine weitere in der Cloud oder auf einer Festplatte, die nicht ständig angesteckt ist. Fällt ein Gerät aus, brennt es oder verschlüsselt ein Erpressungstrojaner das Netzwerk, bleibt immer noch eine Kopie übrig.\n\nHeute wird die Regel oft erweitert: Eine Kopie sollte offline oder unveränderlich sein, und die Wiederherstellung wird regelmäßig getestet. Erst dann ist ein Backup wirklich verlässlich.",
			'link'  => 'post:backup-3-2-1-regel',
		),
		'access-point'                 => array(
			'title' => 'Access Point',
			'also'  => 'Access Points',
			'short' => 'Ein Gerät, das per Netzwerkkabel angeschlossen wird und dort ein WLAN bereitstellt – in Büros meist an der Decke montiert.',
			'text'  => 'In Betrieben werden mehrere Access Points zentral verwaltet: ein WLAN-Name, überall die gleichen Einstellungen, getrennte Netze für Mitarbeitende und Gäste. Richtig platziert versorgen sie auch große Räume und mehrere Stockwerke zuverlässig – deutlich besser als ein einzelner Router im Eck.',
			'link'  => 'netzwerk-wlan-loesungen',
		),
		'active-directory'             => array(
			'title' => 'Active Directory',
			'also'  => '',
			'short' => 'Der Verzeichnisdienst von Windows Server: Er verwaltet Benutzer, Computer, Gruppen und Berechtigungen im Firmennetzwerk zentral.',
			'text'  => 'Über das Active Directory melden sich Mitarbeitende im Büro am PC an, bekommen Zugriff auf freigegebene Ordner und Drucker, und Einstellungen werden zentral an alle Geräte verteilt. In vielen Betrieben arbeitet es heute mit Entra ID zusammen, damit im Büro und in Microsoft 365 dieselben Konten gelten.',
			'link'  => 'windows-server-office-365',
		),
		'air-gap'                      => array(
			'title' => 'Air Gap',
			'also'  => 'Offline-Backup, Offline-Kopie, Air-Gap',
			'short' => 'Eine Sicherung ohne Verbindung zum Netzwerk – etwa eine abgesteckte Festplatte oder ein ausgelagertes Band. Was nicht erreichbar ist, kann ein Angreifer nicht verschlüsseln.',
			'text'  => "Der Name kommt von der „Luftlücke“ zwischen Sicherung und Netzwerk. Erpressungstrojaner suchen gezielt nach erreichbaren Sicherungen auf NAS, Servern und angesteckten Festplatten. Eine Kopie, die nach der Sicherung getrennt wird, übersteht so einen Angriff.\n\nDer Nachteil: Jemand muss die Festplatte zuverlässig wechseln und abstecken. Eine Alternative ohne Handarbeit ist ein unveränderbares Backup (Immutable Backup), das sich für eine festgelegte Zeit nicht löschen lässt. Beides ist die zweite „1“ in der 3-2-1-1-0-Regel.",
			'link'  => 'backup-check',
		),
		'backup'                       => array(
			'title' => 'Backup',
			'also'  => 'Backups, Datensicherung, Datensicherungen',
			'short' => 'Eine Sicherungskopie, aus der sich Dateien, Programme oder ganze Systeme nach einem Fehler, Defekt oder Angriff wiederherstellen lassen.',
			'text'  => "Entscheidend ist nicht, dass ein Backup läuft, sondern dass die Wiederherstellung funktioniert. Deshalb gehören eine Überwachung der Sicherungen und regelmäßige Rücksicherungstests dazu.\n\nEin Backup, das im selben Netzwerk ständig erreichbar ist, kann bei einem Angriff mitverschlüsselt werden. Darum sollte mindestens eine Kopie getrennt aufbewahrt werden – siehe 3-2-1-Regel.",
			'link'  => 'cloud-backup-disaster-recovery',
		),
		'ceo-fraud'                    => array(
			'title' => 'CEO-Fraud',
			'also'  => 'Chef-Betrug, Fake President',
			'short' => 'Betrüger geben sich als Geschäftsführung oder Lieferant aus und fordern eine dringende Überweisung oder geänderte Bankdaten.',
			'text'  => 'Die Nachrichten sind oft gut vorbereitet: richtige Namen, passender Ton, ein glaubwürdiger Anlass wie ein vertrauliches Geschäft oder eine neue Bankverbindung. Technisch lässt sich das kaum zuverlässig abfangen. Wirksam ist eine klare Regel im Betrieb: Zahlungen und geänderte Kontodaten werden immer über einen zweiten, bekannten Weg bestätigt – zum Beispiel per Rückruf unter der gewohnten Nummer.',
			'link'  => 'post:phishing-erkennen',
		),
		'cve'                          => array(
			'title' => 'CVE',
			'also'  => 'CVE-Nummer, Common Vulnerabilities and Exposures',
			'short' => 'Die eindeutige Kennung einer bekannten Sicherheitslücke, aufgebaut aus „CVE“, dem Jahr und einer laufenden Nummer.',
			'text'  => "Sobald eine Sicherheitslücke öffentlich bekannt wird, bekommt sie eine CVE-Nummer. Hersteller, Behörden wie CERT.at und Sicherheitsfirmen verwenden dieselbe Nummer – so ist klar, dass alle von derselben Lücke sprechen.\n\nMit der CVE-Nummer finden Sie beim Hersteller die passende Anleitung und sehen, welche Versionen betroffen sind und welches Update die Lücke schließt.",
			'link'  => 'sicherheitswarnungen',
		),
		'cvss'                         => array(
			'title' => 'CVSS',
			'also'  => 'CVSS-Wert, CVSS-Score, Common Vulnerability Scoring System',
			'short' => 'Ein Wert von 0 bis 10, der beschreibt, wie schwer eine Sicherheitslücke wiegt. Ab 9,0 gilt sie als kritisch, ab 7,0 als hoch.',
			'text'  => "In den Wert fließt unter anderem ein, ob die Lücke aus der Ferne und ohne Anmeldung ausgenutzt werden kann und was ein Angreifer danach anrichten kann. Die Stufen: 0,1 bis 3,9 niedrig, 4,0 bis 6,9 mittel, 7,0 bis 8,9 hoch, 9,0 bis 10,0 kritisch.\n\nDer CVSS-Wert sagt nichts darüber, ob Ihr Betrieb betroffen ist, und auch nicht, ob die Lücke schon ausgenutzt wird. Eine Lücke mit 7,5, die Angreifer bereits nutzen, ist oft dringender als eine mit 9,8, für die es noch keinen Angriff gibt.",
			'link'  => 'sicherheitswarnungen',
		),
		'cyberversicherung'            => array(
			'title' => 'Cyberversicherung',
			'also'  => 'Cyber-Versicherung, Cyberpolizze, Cyber-Polizze',
			'short' => 'Eine Versicherung für Schäden durch Cyberangriffe: je nach Vertrag etwa IT-Forensik, Datenwiederherstellung, Betriebsunterbrechung und Ansprüche Dritter.',
			'text'  => "Vor dem Abschluss fragt der Versicherer in einem Fragebogen nach den Schutzmaßnahmen im Betrieb – typisch sind Zwei-Faktor-Anmeldung, Backups mit einer Kopie offline oder mit Löschschutz, Updates, Virenschutz oder EDR und ein Notfallplan. Diese Fragen müssen wahrheitsgemäß beantwortet werden: Wird ein erheblicher Umstand verschwiegen oder falsch angegeben, kann der Versicherer vom Vertrag zurücktreten (§§ 16 und 17 VersVG).\n\nEine Cyberversicherung ersetzt keine IT-Sicherheit. Sie zahlt nach einem Schaden, verhindern muss ihn die IT.",
			'link'  => 'cyberversicherung',
		),
		'disaster-recovery'            => array(
			'title' => 'Disaster Recovery',
			'also'  => 'Notfallwiederherstellung',
			'short' => 'Plan und Technik, um nach einem schweren Ausfall – etwa Brand, Hardware-Defekt oder Hackerangriff – den Betrieb wieder zum Laufen zu bringen.',
			'text'  => 'Ein Backup sichert Daten. Disaster Recovery beschreibt den ganzen Weg zurück: Welche Systeme kommen zuerst wieder, wo laufen sie notfalls übergangsweise, wer macht was? Ziel ist, dass ein Betrieb nach Stunden statt nach Tagen wieder arbeiten kann. Wie schnell das gehen muss, legt man vorab mit RTO und RPO fest.',
			'link'  => 'cloud-backup-disaster-recovery',
		),
		'dkim'                         => array(
			'title' => 'DKIM',
			'also'  => 'DomainKeys Identified Mail',
			'short' => 'Eine digitale Unterschrift für E-Mails: Der Mailserver signiert jede Mail, Empfänger prüfen die Unterschrift mit einem öffentlichen Schlüssel aus dem DNS.',
			'text'  => "Stimmt die Unterschrift, ist klar, dass die Mail von einem berechtigten Server der Domain kommt und unterwegs nicht verändert wurde. Der öffentliche Schlüssel steht unter einem Namen wie „selector1._domainkey.firma.at“; den vorderen Teil, den Selektor, legt der Mail-Anbieter fest.\n\nBei Microsoft 365 und Google Workspace muss DKIM für die eigene Domain meist erst eingerichtet und eingeschaltet werden. Empfohlen sind Schlüssel mit mindestens 2048 Bit. Wirklich wirksam gegen gefälschte Absender wird DKIM zusammen mit DMARC.",
			'link'  => 'e-mail-check',
		),
		'dmarc'                        => array(
			'title' => 'DMARC',
			'also'  => '',
			'short' => 'Eine Regel im DNS, die Empfängern sagt, was mit Mails passieren soll, die weder SPF noch DKIM passend zur sichtbaren Absenderadresse bestehen: zustellen, in den Spam-Ordner legen oder ablehnen.',
			'text'  => "DMARC verbindet SPF und DKIM mit der Absenderadresse, die man im Mailprogramm sieht – erst damit fallen gefälschte Absender zuverlässig auf. Die Regel steht unter „_dmarc.firma.at“ und kennt drei Stufen: „p=none“ (nur beobachten), „p=quarantine“ (Spam-Ordner) und „p=reject“ (ablehnen).\n\nÜber die Angabe „rua“ bekommen Domain-Inhaber regelmäßig Berichte, welche Server in ihrem Namen senden. Google und Microsoft verlangen von Großversendern mindestens DMARC mit „p=none“. Im Mai 2026 wurde der Standard als RFC 9989 neu gefasst.",
			'link'  => 'e-mail-check',
		),
		'dsgvo'                        => array(
			'title' => 'DSGVO',
			'also'  => 'Datenschutz-Grundverordnung',
			'short' => 'Die Datenschutz-Grundverordnung der EU: Sie regelt, wie personenbezogene Daten verarbeitet und geschützt werden müssen.',
			'text'  => 'Für die IT heißt das unter anderem: Daten müssen durch passende technische und organisatorische Maßnahmen geschützt werden – etwa Zugriffsrechte, Verschlüsselung, Backups und aktuelle Systeme (Art. 32 DSGVO). Kommt es zu einer Datenschutzverletzung, muss sie unverzüglich und möglichst binnen 72 Stunden der Datenschutzbehörde gemeldet werden, außer sie führt voraussichtlich zu keinem Risiko für die Betroffenen (Art. 33 DSGVO).',
			'link'  => '',
		),
		'edr'                          => array(
			'title' => 'EDR',
			'also'  => 'Endpoint Detection and Response',
			'short' => 'Schutzsoftware für Computer und Server, die verdächtiges Verhalten erkennt, aufzeichnet und Angriffe stoppen kann – auch solche, die ein klassischer Virenschutz nicht kennt.',
			'text'  => 'Ein herkömmlicher Virenschutz vergleicht Dateien vor allem mit bekannten Mustern. EDR beobachtet zusätzlich, was auf dem Gerät passiert: Startet ein Programm plötzlich Hunderte Verschlüsselungen, meldet sich jemand nachts mit ungewöhnlichen Rechten an oder werden Schutzfunktionen abgeschaltet, schlägt EDR Alarm und kann das Gerät vom Netzwerk isolieren. Die Aufzeichnungen helfen danach, den Ablauf eines Angriffs nachzuvollziehen.',
			'link'  => 'edr-mdr-soc',
		),
		'end-of-life'                  => array(
			'title' => 'Support-Ende',
			'also'  => 'End of Support, End of Life, EOL, Supportende, Lebenszyklus',
			'short' => 'Der Tag, ab dem ein Hersteller für ein Produkt keine Sicherheitsupdates mehr liefert. Die Software läuft weiter, neu entdeckte Lücken bleiben aber offen.',
			'text'  => "Microsoft legt für jedes Produkt vorab fest, wie lange es unterstützt wird. Bei Windows Server und den Office-Kaufversionen sind das feste Termine, bei Windows 11 bekommt jede Version 24 Monate (Home und Pro) beziehungsweise 36 Monate (Enterprise und Education) Updates. Danach gibt es keine Sicherheitsupdates mehr – auch nicht für schwere Lücken.\n\nVor allem Systeme, die aus dem Internet erreichbar sind, etwa ein Mailserver oder ein Fernzugang, sollten vor dem Support-Ende ersetzt oder aktualisiert werden. Für einige Produkte gibt es danach noch bezahlte Zusatz-Updates (ESU) als Überbrückung.",
			'link'  => 'support-ende-check',
		),
		'endpoint'                     => array(
			'title' => 'Endpoint',
			'also'  => 'Endpoints',
			'short' => 'Fachbegriff für Endgeräte im Netzwerk: Computer, Laptops, Server, Smartphones und Tablets.',
			'text'  => 'Endpoints sind die Stellen, an denen Menschen arbeiten – und an denen die meisten Angriffe ansetzen. Endpoint-Security bezeichnet deshalb den Schutz direkt auf diesen Geräten, vom klassischen Virenschutz bis zu EDR.',
			'link'  => 'edr-mdr-soc',
		),
		'entra-id'                     => array(
			'title' => 'Entra ID',
			'also'  => 'Microsoft Entra ID, Azure AD, Azure Active Directory',
			'short' => 'Microsofts Cloud-Dienst für Benutzerkonten, Anmeldungen und Berechtigungen in Microsoft 365 – früher Azure Active Directory (Azure AD).',
			'text'  => 'In Entra ID wird festgelegt, wer sich anmelden darf, mit welchen Geräten und unter welchen Bedingungen. Dort werden die Zwei-Faktor-Anmeldung und – ab Entra ID P1, das etwa in Microsoft 365 Business Premium enthalten ist – der bedingte Zugriff eingerichtet. Damit lässt sich zum Beispiel festlegen, dass Anmeldungen nur von verwalteten Geräten aus möglich sind.',
			'link'  => 'windows-server-office-365',
		),
		'esu'                          => array(
			'title' => 'ESU',
			'also'  => 'Extended Security Updates, erweiterte Sicherheitsupdates',
			'short' => 'Bezahlte Sicherheitsupdates, die Microsoft nach dem Support-Ende für einige Produkte noch eine begrenzte Zeit anbietet – als Überbrückung bis zum Umstieg.',
			'text'  => "ESU gibt es nur für ausgewählte Produkte und nur für begrenzte Zeit, etwa für Windows 10 (für Firmen jahresweise bis Oktober 2028) sowie für Windows Server 2016 und SQL Server 2016 (jeweils bis zu drei Jahre). Geliefert werden nur Updates für kritische und wichtige Sicherheitslücken – keine neuen Funktionen und keine sonstigen Fehlerbehebungen.\n\nFirmen zahlen pro Gerät beziehungsweise Server und Jahr; bei Windows 10 verdoppelt sich der Preis mit jedem Jahr. ESU ist deshalb eine Brücke, um den Umstieg in Ruhe zu planen – keine Dauerlösung.",
			'link'  => 'support-ende-check',
		),
		'fernwartung'                  => array(
			'title' => 'Fernwartung',
			'also'  => 'Fernzugriff, Remote-Support',
			'short' => 'Ein Techniker hilft über das Internet direkt an Ihrem Bildschirm – ohne Anfahrt, oft schon nach wenigen Minuten.',
			'text'  => 'Dafür starten Sie ein kleines Programm und geben die Sitzung selbst frei. Sie sehen jederzeit, was passiert, und können die Verbindung beenden. Viele Probleme mit Programmen, E-Mail oder Druckern lassen sich so rasch lösen.' . "\n\n" . 'Wichtig: Fernwartung nur mit Personen, die Sie selbst kontaktiert haben. Angebliche Support-Anrufe von „Microsoft“ sind ein bekannter Betrugstrick.',
			'link'  => 'services',
		),
		'firewall'                     => array(
			'title' => 'Firewall',
			'also'  => 'Firewalls, UTM-Firewall',
			'short' => 'Die Schutzmauer zwischen Ihrem Netzwerk und dem Internet: Sie entscheidet, welche Verbindungen hinein und hinaus dürfen.',
			'text'  => 'Eine Firewall für Unternehmen kann mehr als Verbindungen erlauben oder sperren. Sie prüft den Datenverkehr auf Schadsoftware, filtert gefährliche Webseiten, stellt VPN-Zugänge für das Homeoffice bereit und trennt Netzbereiche voneinander. Solche Geräte heißen oft UTM-Firewall (Unified Threat Management), weil sie mehrere Schutzfunktionen in einem Gerät vereinen.',
			'link'  => 'securepoint-firewall-it-security',
		),
		'hsts'                         => array(
			'title' => 'HSTS',
			'also'  => 'HTTP Strict Transport Security, Strict-Transport-Security',
			'short' => 'Anweisung einer Website an den Browser, sie für eine bestimmte Zeit nur noch verschlüsselt über HTTPS aufzurufen.',
			'text'  => "Ohne HSTS ruft der Browser eine Adresse, die jemand ohne „https://“ eintippt oder über einen alten Link öffnet, zuerst unverschlüsselt auf. In einem offenen WLAN könnte ein Angreifer genau diesen ersten Aufruf abfangen und umleiten. Mit HSTS merkt sich der Browser, dass er die Website nur verschlüsselt öffnen darf – meist für ein Jahr.\n\nEingeschaltet wird HSTS mit einer Kopfzeile, die der Server bei jedem Aufruf mitschickt. Vorher muss die ganze Website zuverlässig über HTTPS laufen.",
			'link'  => 'website-check',
		),
		'https'                        => array(
			'title' => 'HTTPS',
			'also'  => 'SSL-Zertifikat, TLS-Zertifikat, SSL/TLS',
			'short' => 'Verschlüsselte Verbindung zwischen Browser und Website, erkennbar am Schloss in der Adresszeile. Ein Zertifikat bestätigt dabei, dass die Website wirklich zu der Adresse gehört.',
			'text'  => "HTTPS ist HTTP mit Verschlüsselung durch TLS, früher SSL genannt. Was zwischen Browser und Server hin- und hergeht – Formulareingaben, Passwörter, Cookies –, kann unterwegs niemand mitlesen oder verändern. Das Zertifikat stellt eine anerkannte Stelle aus, etwa Let’s Encrypt; es gilt nur für bestimmte Adressen und nur für eine begrenzte Zeit.\n\nSeit 15. März 2026 dürfen öffentliche Zertifikate höchstens 200 Tage gelten, ab März 2029 nur noch 47 Tage. Die Verlängerung sollte deshalb automatisch laufen. Läuft ein Zertifikat ab, zeigen Browser eine ganzseitige Warnung.",
			'link'  => 'website-check',
		),
		'hyper-v'                      => array(
			'title' => 'Hyper-V',
			'also'  => '',
			'short' => 'Die Virtualisierungslösung von Microsoft, die in Windows Server enthalten ist.',
			'text'  => 'Mit Hyper-V laufen auf einem Server mehrere virtuelle Maschinen, etwa ein Domänencontroller, ein Dateiserver und ein Server für die Branchensoftware. Für viele kleine und mittlere Betriebe ist das eine naheliegende Wahl, weil sie ohnehin mit Windows Server arbeiten.',
			'link'  => 'virtualisierung',
		),
		'immutable-backup'             => array(
			'title' => 'Immutable Backup',
			'also'  => 'unveränderliches Backup, unveränderliche Sicherung',
			'short' => 'Eine Sicherung, die für eine festgelegte Zeit niemand löschen oder verändern kann – auch kein Angreifer mit Administratorrechten.',
			'text'  => 'Erpressungstrojaner versuchen gezielt, zuerst die Backups zu löschen oder mitzuverschlüsseln. Bei unveränderlichen Sicherungen verhindert der Speicher selbst jede Änderung, bis die eingestellte Aufbewahrungsfrist abgelaufen ist. So bleibt auch nach einem erfolgreichen Angriff ein sauberer Stand für die Wiederherstellung.',
			'link'  => 'cloud-backup-disaster-recovery',
		),
		'malware'                      => array(
			'title' => 'Malware',
			'also'  => 'Schadsoftware, Schadprogramm, Schadprogramme',
			'short' => 'Oberbegriff für jede Software, die Schaden anrichten soll – Viren, Trojaner, Spionageprogramme oder Erpressungstrojaner.',
			'text'  => 'Malware gelangt über E-Mail-Anhänge, manipulierte Webseiten, infizierte USB-Sticks oder Sicherheitslücken auf die Geräte. Manche richtet sofort sichtbaren Schaden an, andere bleibt lange unbemerkt und sammelt Passwörter oder Daten. Gegen bekannte Malware hilft ein Virenschutz, gegen neue und gezielte Angriffe zusätzlich die Verhaltenserkennung von EDR.',
			'link'  => 'securepoint-firewall-it-security',
		),
		'managed-services'             => array(
			'title' => 'Managed Services',
			'also'  => 'Managed Service, Managed IT',
			'short' => 'Laufende IT-Betreuung durch einen Dienstleister: Überwachung, Updates, Sicherungen und Hilfe werden regelmäßig erledigt – nicht erst, wenn etwas kaputt ist.',
			'text'  => 'Bei Managed Services kümmert sich ein IT-Partner im vereinbarten Umfang dauerhaft um die IT eines Betriebs. Viele Probleme werden erkannt, bevor jemand sie bemerkt – etwa eine volle Festplatte, ein fehlgeschlagenes Backup oder ein ausstehendes Update. Für den Betrieb heißt das: planbarer Aufwand und weniger Überraschungen.',
			'link'  => 'services',
		),
		'mdr'                          => array(
			'title' => 'MDR',
			'also'  => 'Managed Detection and Response',
			'short' => 'EDR mit Fachleuten dahinter: Ein Sicherheitsteam überwacht die Alarme rund um die Uhr und greift bei einem Angriff sofort ein.',
			'text'  => 'Eine EDR-Lösung erzeugt Warnungen – jemand muss sie aber auch bewerten, und zwar auch am Wochenende und um drei Uhr früh. Bei MDR übernimmt das ein spezialisiertes Team: Es prüft Alarme, isoliert befallene Geräte und informiert Sie. Für kleine und mittlere Betriebe ist das meist der realistische Weg zu einer Überwachung rund um die Uhr, ohne eigenes Sicherheitspersonal.',
			'link'  => 'edr-mdr-soc',
		),
		'mesh-wlan'                    => array(
			'title' => 'Mesh-WLAN',
			'also'  => 'Mesh-System, Mesh-Systeme',
			'short' => 'Mehrere WLAN-Geräte bilden zusammen ein gemeinsames Funknetz – damit der Empfang im ganzen Haus stabil ist, ohne dass man zwischen Netzen wechseln muss.',
			'text'  => 'Statt eines einzelnen Routers, dessen Signal durch Wände und Decken schwächer wird, verteilen bei Mesh mehrere Geräte das WLAN im Gebäude. Handy und Laptop wechseln automatisch zum besten Punkt. Am stabilsten wird es, wenn die Geräte per Netzwerkkabel verbunden sind; über Funk geht es auch, kostet aber etwas Geschwindigkeit.',
			'link'  => 'wlan-heimnetzwerke',
		),
		'microsoft-365'                => array(
			'title' => 'Microsoft 365',
			'also'  => 'M365, Office 365',
			'short' => 'Das Abo-Paket von Microsoft mit Office-Programmen, E-Mail, Teams, OneDrive und SharePoint – betrieben in Microsofts Cloud.',
			'text'  => "Je nach Lizenz sind Word, Excel und Outlook als Programme dabei, dazu Postfächer (Exchange Online), Dateiablage und Videokonferenzen. Wichtig ist die Einrichtung: Zwei-Faktor-Anmeldung, durchdachte Freigaben und klare Zuständigkeiten.\n\nMicrosoft betreibt die Dienste, eine Datensicherung im eigentlichen Sinn ist aber nur eingeschränkt enthalten: Gelöschte Inhalte sind nach Ablauf der Aufbewahrungsfristen endgültig weg. Ein eigenes Backup der Postfächer und Dateien ist deshalb sinnvoll.",
			'link'  => 'post:microsoft-365-absichern',
		),
		'nas'                          => array(
			'title' => 'NAS',
			'also'  => 'Netzwerkspeicher',
			'short' => 'Ein Netzwerkspeicher: ein kleines Gerät mit Festplatten, auf das alle Computer im Netzwerk gemeinsam zugreifen – für Ablage, Fotos oder Sicherungen.',
			'text'  => 'Ein NAS (Network Attached Storage) eignet sich gut als zentrale Ablage und als Ziel für Backups im Büro oder zuhause. Ein NAS mit mehreren Festplatten schützt vor dem Ausfall einer einzelnen Platte, ist allein aber noch kein vollständiges Backup: Steht es im selben Raum wie die Computer oder ist es ständig mit dem Netzwerk verbunden, braucht es zusätzlich eine Kopie außer Haus.',
			'link'  => 'backup-datensicherheit',
		),
		'nis2'                         => array(
			'title' => 'NIS2',
			'also'  => 'NIS-2, NIS2-Richtlinie, NISG 2026',
			'short' => 'EU-Richtlinie für mehr Cybersicherheit (EU 2022/2555). In Österreich gilt dafür das NISG 2026 – vor allem für mittlere und große Unternehmen in bestimmten Sektoren.',
			'text'  => "Betroffene Einrichtungen müssen die Risiken ihrer IT bewerten, angemessene Schutzmaßnahmen umsetzen, erhebliche Sicherheitsvorfälle fristgerecht melden, und die Geschäftsleitung trägt dafür Verantwortung. Ob ein Betrieb betroffen ist, hängt von Branche und Größe ab.\n\nAuch kleinere Firmen spüren NIS2 oft indirekt: als Zulieferer oder Dienstleister, von denen betroffene Kunden Nachweise zur IT-Sicherheit verlangen.",
			'link'  => 'nis2-check',
		),
		'passwort-manager'             => array(
			'title' => 'Passwort-Manager',
			'also'  => 'Passwortmanager',
			'short' => 'Ein Programm, das für jedes Konto ein eigenes, starkes Passwort erzeugt und verschlüsselt speichert.',
			'text'  => 'Man merkt sich nur noch ein gutes Hauptkennwort, am besten zusätzlich mit Zwei-Faktor-Anmeldung geschützt. Weil jedes Konto ein anderes Passwort hat, bleibt ein gestohlenes Passwort auf einen Dienst beschränkt. Im Betrieb lassen sich Zugänge damit auch sicher im Team teilen, statt sie in Excel-Listen oder auf Zetteln aufzubewahren.',
			'link'  => '',
		),
		'patchmanagement'              => array(
			'title' => 'Patchmanagement',
			'also'  => 'Patch-Management, Sicherheitsupdates',
			'short' => 'Das geplante, regelmäßige Einspielen von Updates für Betriebssysteme, Programme und Geräte – damit bekannte Sicherheitslücken geschlossen werden.',
			'text'  => 'Viele erfolgreiche Angriffe nutzen Lücken, für die es längst ein Update gäbe. Patchmanagement sorgt dafür, dass Updates für Windows, Server, Firewall, Drucker und Branchensoftware zeitnah, geprüft und nachvollziehbar installiert werden – idealerweise außerhalb der Arbeitszeit und mit einem Blick darauf, ob danach alles läuft.',
			'link'  => 'services',
		),
		'phishing'                     => array(
			'title' => 'Phishing',
			'also'  => 'Phishing-Mail, Phishing-Mails, Phishing-E-Mail, Phishing-E-Mails',
			'short' => 'Betrugsnachrichten, die echt aussehen – per E-Mail, SMS oder Telefon –, um Passwörter, Bankdaten oder eine Überweisung zu erschleichen.',
			'text'  => 'Phishing-Mails geben sich etwa als Bank, Paketdienst, Microsoft oder als eigener Chef aus und erzeugen Zeitdruck: Konto gesperrt, Rechnung offen, dringend zahlen. Wer auf den Link klickt, landet auf einer gefälschten Anmeldeseite. Schutz bieten ein guter E-Mail-Filter, die Zwei-Faktor-Anmeldung und vor allem Mitarbeitende, die die typischen Anzeichen kennen.',
			'link'  => 'post:phishing-erkennen',
		),
		'ransomware'                   => array(
			'title' => 'Ransomware',
			'also'  => 'Erpressungstrojaner, Erpressungssoftware',
			'short' => 'Schadsoftware, die Daten verschlüsselt oder stiehlt und sie erst gegen Lösegeld wieder freigeben soll.',
			'text'  => "Angreifer kommen meist über Phishing-Mails, gestohlene Zugangsdaten oder nicht geschlossene Sicherheitslücken ins Netzwerk, sehen sich dort oft tagelang um und schalten Backups ab, bevor sie verschlüsseln. Häufig drohen sie zusätzlich, gestohlene Daten zu veröffentlichen.\n\nLösegeld zu zahlen, garantiert nichts. Die wichtigsten Gegenmittel sind Früherkennung (EDR, MDR), aktuelle Updates und ein Backup, das nicht mitverschlüsselt werden kann.",
			'link'  => 'it-notfall',
		),
		'rto-rpo'                      => array(
			'title' => 'RTO und RPO',
			'also'  => 'RTO, RPO, Recovery Time Objective, Recovery Point Objective',
			'short' => 'Zwei Kennzahlen für die Notfallplanung: RTO ist die längste tragbare Ausfallzeit, RPO der größte tragbare Datenverlust – gemessen als Zeit seit der letzten Sicherung.',
			'text'  => 'RTO steht für Recovery Time Objective: Wie lange darf ein System höchstens stillstehen? RPO steht für Recovery Point Objective: Wie viele Stunden Arbeit dürfen im schlimmsten Fall verloren gehen? Wird nur einmal pro Nacht gesichert, kann das bis zu einem ganzen Arbeitstag sein. Beide Werte bestimmen, wie oft gesichert wird und wie die Wiederherstellung aufgebaut sein muss.',
			'link'  => 'cloud-backup-disaster-recovery',
		),
		'security-awareness'           => array(
			'title' => 'Security Awareness',
			'also'  => 'Awareness-Schulung, Awareness-Schulungen, Awareness-Training, Awareness',
			'short' => 'Schulungen, die Mitarbeitende für Gefahren wie Phishing sensibilisieren – damit sie Betrugsversuche erkennen und richtig reagieren.',
			'text'  => 'Die meisten Angriffe beginnen mit einer Nachricht, die jemand öffnet. Gute Awareness-Schulungen sind kurz, praxisnah und werden wiederholt: echte Beispiele, simulierte Phishing-Mails und eine klare Antwort auf die Frage, was im Ernstfall zu tun ist. Ziel ist nicht Angst, sondern Sicherheit im Umgang.',
			'link'  => 'securepoint-firewall-it-security',
		),
		'siem'                         => array(
			'title' => 'SIEM',
			'also'  => 'Security Information and Event Management',
			'short' => 'Ein System, das Protokolle und Sicherheitsmeldungen aus vielen Quellen sammelt, auswertet und bei auffälligen Mustern Alarm schlägt.',
			'text'  => 'Firewalls, Server, Benutzerkonten und Programme schreiben laufend Protokolle. Ein SIEM sammelt diese Einträge zentral und verknüpft sie. So werden Angriffe sichtbar, die in einer einzelnen Quelle unauffällig wirken. Es wird meist in einem SOC eingesetzt und dient auch als Nachweis, was wann passiert ist.',
			'link'  => 'edr-mdr-soc',
		),
		'soc'                          => array(
			'title' => 'SOC',
			'also'  => 'Security Operations Center',
			'short' => 'Eine Sicherheitsleitstelle, in der Fachleute die IT von Unternehmen laufend überwachen, Alarme auswerten und auf Angriffe reagieren.',
			'text'  => 'Ein eigenes SOC braucht Personal im Schichtbetrieb und ist für kleinere Betriebe kaum realistisch. Deshalb wird es meist als Dienstleistung genutzt: Die Meldungen aus EDR, Firewall oder Microsoft 365 laufen in der Leitstelle eines spezialisierten Anbieters zusammen und werden dort rund um die Uhr ausgewertet.',
			'link'  => 'edr-mdr-soc',
		),
		'social-engineering'           => array(
			'title' => 'Social Engineering',
			'also'  => '',
			'short' => 'Angriffe, die nicht die Technik, sondern Menschen austricksen – mit Hilfsbereitschaft, Zeitdruck oder vorgetäuschter Autorität.',
			'text'  => 'Ein Anruf vom angeblichen IT-Support, der kurz das Passwort braucht. Eine E-Mail vom Chef, der dringend eine Zahlung will. Ein USB-Stick, der auf dem Parkplatz liegt. Phishing und CEO-Fraud sind die bekanntesten Formen. Am besten schützen klare Abläufe und Mitarbeitende, die wissen, dass sie bei Unsicherheit nachfragen dürfen.',
			'link'  => 'securepoint-firewall-it-security',
		),
		'spf'                          => array(
			'title' => 'SPF',
			'also'  => 'Sender Policy Framework',
			'short' => 'Ein DNS-Eintrag, der festlegt, welche Server E-Mails mit der Absenderadresse einer Domain verschicken dürfen.',
			'text'  => "Empfangende Mailserver prüfen bei jeder Mail, ob der sendende Server auf dieser Liste steht. Der Eintrag beginnt mit „v=spf1“, nennt die erlaubten Server und Dienste und endet meist mit „-all“ oder „~all“ für alle anderen.\n\nPro Domain darf es nur einen SPF-Eintrag geben, und er darf beim Prüfen höchstens zehn weitere DNS-Abfragen auslösen – sonst gilt er als fehlerhaft. Allein schützt SPF nur begrenzt, weil er die technische Absenderadresse prüft und nicht die, die man im Mailprogramm sieht. Wirksam wird er zusammen mit DKIM und DMARC.",
			'link'  => 'e-mail-check',
		),
		'usv'                          => array(
			'title' => 'USV',
			'also'  => 'unterbrechungsfreie Stromversorgung',
			'short' => 'Eine unterbrechungsfreie Stromversorgung: ein Akku-Gerät, das Server und Netzwerktechnik bei einem Stromausfall weiterversorgt.',
			'text'  => 'Schon ein kurzer Stromausfall oder eine Spannungsspitze kann einen Server abstürzen lassen und Daten beschädigen. Eine USV überbrückt solche Momente und fährt die Geräte bei längeren Ausfällen kontrolliert herunter. Ihre Akkus altern und sollten regelmäßig geprüft und nach einigen Jahren getauscht werden.',
			'link'  => 'hardware-verkauf',
		),
		'virtualisierung'              => array(
			'title' => 'Virtualisierung',
			'also'  => 'virtuelle Maschine, virtuelle Maschinen, virtuelle Server',
			'short' => 'Mehrere voneinander getrennte Server laufen als „virtuelle Maschinen“ auf einem einzigen physischen Gerät.',
			'text'  => 'Statt für jede Aufgabe einen eigenen Server zu kaufen – etwa für Dateiablage, Warenwirtschaft und Datenbank –, teilen sich diese Systeme die Leistung eines starken Rechners. Das spart Hardware und Strom. Virtuelle Maschinen lassen sich außerdem als Ganzes sichern, verschieben und im Notfall schneller wiederherstellen.',
			'link'  => 'virtualisierung',
		),
		'vlan'                         => array(
			'title' => 'VLAN',
			'also'  => 'VLANs, Netzsegmentierung',
			'short' => 'Ein virtuell abgetrenntes Netzwerk: Gäste, Büro-PCs und Geräte wie Drucker oder Kameras nutzen dieselbe Technik, bleiben aber voneinander getrennt.',
			'text'  => 'Mit VLANs (Virtual Local Area Networks) wird ein Netzwerk in Bereiche aufgeteilt, ohne zusätzliche Kabel zu verlegen. Das Gäste-WLAN sieht dann die Firmenrechner nicht, und ein infiziertes Gerät kann sich nicht ohne Weiteres im ganzen Netzwerk ausbreiten. Was zwischen den Bereichen erlaubt ist, regelt die Firewall.',
			'link'  => 'netzwerk-wlan-loesungen',
		),
		'voip'                         => array(
			'title' => 'VoIP',
			'also'  => 'IP-Telefonie, Internettelefonie',
			'short' => 'Telefonieren über das Internet statt über die klassische Telefonleitung.',
			'text'  => 'Bei VoIP (Voice over IP) läuft die Telefonanlage über das Datennetz oder ganz in der Cloud. Tischtelefone, Programme am PC und Handy-Apps werden zu einer Anlage zusammengefasst, und die Firmennummer funktioniert auch im Homeoffice. Voraussetzung sind eine stabile Internetverbindung und ein Netzwerk, das Sprache bevorzugt behandelt.',
			'link'  => 'voip-video-kommunikation',
		),
		'vpn'                          => array(
			'title' => 'VPN',
			'also'  => 'VPN-Verbindung, VPN-Zugang',
			'short' => 'Eine verschlüsselte Verbindung über das Internet, mit der Sie von unterwegs oder aus dem Homeoffice sicher auf das Firmennetzwerk zugreifen.',
			'text'  => 'Ein VPN (Virtual Private Network) baut einen geschützten Tunnel zwischen Ihrem Gerät und dem Büro auf. Was durch diesen Tunnel läuft, kann unterwegs niemand mitlesen – auch nicht im Hotel- oder Café-WLAN. Ebenso lassen sich zwei Standorte dauerhaft verbinden. Der Zugang sollte immer zusätzlich mit Zwei-Faktor-Anmeldung geschützt sein.',
			'link'  => 'securepoint-firewall-it-security',
		),
		'xdr'                          => array(
			'title' => 'XDR',
			'also'  => 'Extended Detection and Response',
			'short' => 'Die Weiterentwicklung von EDR: Neben Computern und Servern werden auch E-Mail, Netzwerk, Cloud-Konten und weitere Quellen gemeinsam ausgewertet.',
			'text'  => 'Viele Angriffe hinterlassen an mehreren Stellen Spuren – eine Phishing-Mail, eine auffällige Anmeldung in Microsoft 365, danach ungewöhnlicher Datenverkehr im Netzwerk. XDR führt diese Signale zusammen, damit der Zusammenhang erkannt wird, den einzelne Werkzeuge allein übersehen würden.',
			'link'  => 'edr-mdr-soc',
		),
		'zero-day'                     => array(
			'title' => 'Zero-Day-Lücke',
			'also'  => 'Zero-Day, Zero-Day-Lücken, Zero-Day-Angriff',
			'short' => 'Eine Sicherheitslücke, die Angreifer ausnutzen, bevor der Hersteller sie kennt oder ein Update dafür bereitsteht.',
			'text'  => 'Der Name kommt daher, dass dem Hersteller null Tage zur Vorbereitung bleiben. Gegen solche Lücken hilft noch kein Update. Umso wichtiger sind mehrere Schutzschichten: Verhaltenserkennung wie EDR, eingeschränkte Benutzerrechte, getrennte Netzbereiche und ein funktionierendes Backup. Sobald das Update erscheint, sollte es rasch eingespielt werden.',
			'link'  => 'edr-mdr-soc',
		),
		'zwei-faktor-authentifizierung' => array(
			'title' => 'Zwei-Faktor-Authentifizierung',
			'also'  => '2FA, MFA, Zwei-Faktor-Anmeldung, Mehr-Faktor-Authentifizierung, Multi-Faktor-Authentifizierung',
			'short' => 'Eine Anmeldung mit zwei Nachweisen: dem Passwort und zusätzlich etwa einem Code oder einer Bestätigung am Handy.',
			'text'  => 'Selbst wenn ein Passwort durch Phishing oder ein Datenleck bekannt wird, kommt ein Angreifer ohne den zweiten Faktor nicht ins Konto. Für E-Mail, Microsoft 365, VPN-Zugänge und Fernzugriffe sollte das heute Standard sein. Als zweiter Faktor eignen sich Authenticator-Apps oder Sicherheitsschlüssel besser als SMS-Codes.',
			'link'  => 'windows-server-office-365',
		),
	);
}
