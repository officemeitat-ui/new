<?php
/**
 * Neue Seite: Netzwerk- & WLAN-Check – zwölf Punkte zu Router, Firewall, WLAN und Fernzugriff im Selbsttest.
 *
 * Fakten und Quellen (Stand Dezember 2026, alle BSI):
 * - Router einrichten: Werkspasswort ändern, automatische Updates einschalten (sonst selbst nachsehen),
 *   Fernzugriff deaktivieren, wenn nicht gebraucht; UPnP abschalten.
 * - WLAN: WPA3, wo nicht möglich bis auf Weiteres WPA2; WEP nicht mehr verwenden; Router ohne WPA2/WPA3
 *   ersetzen; WLAN-Passwort mindestens 20 zusammenhanglose Zeichen.
 * - Gäste-WLAN: eigenes Passwort, mindestens WPA2, besser WPA3; Name ohne Rückschluss auf Person oder Modell.
 * - Smart Home / IoT: eigenes, logisch getrenntes WLAN; ersatzweise das Gäste-WLAN nur für diese Geräte;
 *   Ausnahme Geräte, die auf Daten im Heimnetz zugreifen (Beispiel Smart-TV mit Mediendateien).
 * - WPS: PIN-Verfahren anfällig für Brute-Force-Angriffe (Testkonzept für Breitband-Router).
 * - RDP, OWA u. Ä. deaktivieren oder nur über VPN mit Multi-Faktor-Authentisierung erreichbar machen
 *   (Maßnahmenkatalog Ransomware).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_sources = array(
	array( 'BSI: Tipps für ein sicheres Heimnetzwerk – Router einrichten (Werkspasswort, Updates, Fernzugriff, UPnP)', 'https://www.bsi.bund.de/SharedDocs/Downloads/DE/BSI/Publikationen/Broschueren/Wegweiser_Checklisten_Flyer/Wegweiser_kompakt_Router_einrichten.pdf?__blob=publicationFile' ),
	array( 'BSI: Sicherheitstipps für privates und öffentliches WLAN (WPA3, WPA2, WLAN-Passwort)', 'https://www.bsi.bund.de/DE/Themen/Verbraucherinnen-und-Verbraucher/Informationen-und-Empfehlungen/Cyber-Sicherheitsempfehlungen/Router-WLAN-VPN/Sicherheitstipps-fuer-privates-und-oeffentliches-WLAN/sicherheitstipps-fuer-privates-und-oeffentliches-wlan_node.html' ),
	array( 'BSI: Schritt für Schritt zum Gäste-WLAN', 'https://www.bsi.bund.de/DE/Themen/Verbraucherinnen-und-Verbraucher/Informationen-und-Empfehlungen/Cyber-Sicherheitsempfehlungen/Router-WLAN-VPN/Schritt-fuer-Schritt-zum-Gaeste-WLAN/Schritt-fuer-Schritt-zum-Gaeste-WLAN_node.html' ),
	array( 'BSI: Smarthome sicher einrichten (eigenes Netz für vernetzte Geräte)', 'https://www.bsi.bund.de/DE/Themen/Verbraucherinnen-und-Verbraucher/Informationen-und-Empfehlungen/Internet-der-Dinge-Smart-leben/Smart-Home/smart-home_node.html' ),
	array( 'BSI: Testkonzept für Breitband-Router (WPS-PIN)', 'https://www.bsi.bund.de/SharedDocs/Downloads/DE/BSI/Cyber-Sicherheit/Themen/Testkonzept-Breitbandrouter.pdf?__blob=publicationFile' ),
	array( 'BSI: Maßnahmenkatalog Ransomware (Fernzugänge nur über VPN mit Multi-Faktor-Authentisierung)', 'https://www.bsi.bund.de/SharedDocs/Downloads/DE/BSI/Cyber-Sicherheit/Themen/Ransomware_Massnahmenkatalog.pdf?__blob=publicationFile' ),
);
$meit_source_items = array();
foreach ( $meit_sources as $meit_s ) {
	$meit_source_items[] = $meit_s[0] . ': <a href="' . esc_attr( $meit_s[1] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $meit_s[1] ) ) . '</a>';
}

return array(
	'title'   => 'Netzwerk- & WLAN-Check',
	'excerpt' => 'Wie sicher sind Router, Firewall und WLAN in Ihrem Betrieb? Kostenloser Selbsttest mit zwölf Fragen zu Werkspasswort, Updates, WPA3, Gäste-WLAN und Fernzugriff – mit Auswertung und Checkliste zum Ausdrucken.',
	'meta'    => array(
		'_meit_hero_style' => 'security',
		'_meit_kicker'     => 'Netzwerk & WLAN · Selbsttest',
		'_meit_hero_title' => 'Netzwerk & WLAN: <em>gut abgesichert?</em>',
		'_meit_hero_lead'  => 'Router, Firewall und WLAN laufen oft jahrelang unbemerkt im Hintergrund. Unser Check fragt die zwölf Punkte ab, auf die es ankommt – vom Werkspasswort bis zum Fernzugriff. In drei Minuten wissen Sie, wo Sie stehen.',
		'_meit_cta1_text'  => 'Check starten',
		'_meit_cta1_url'   => '#check',
		'_meit_cta2_text'  => 'Prüfen lassen',
		'_meit_cta2_url'   => meit_c_url( 'contact' ) . '?thema=netzwerk',
		'_meit_seo_title'  => 'Netzwerk- & WLAN-Check: Sind Router und WLAN sicher? | ME-IT',
		'_meit_meta_desc'  => 'Kostenloser Netzwerk-Check: 12 Fragen zu Router-Passwort, Updates, WPA3, Gäste-WLAN und VPN – mit Auswertung und Checkliste. ME-IT, Hallein.',
	),
	'content' => meit_b_join(
		meit_b_section(
			meit_b_answer( 'Ein sicheres <strong>Netzwerk</strong> im Betrieb braucht vor allem fünf Dinge: ein <strong>eigenes Passwort</strong> für die Verwaltung von Router und Firewall, regelmäßige <strong>Updates</strong>, ein WLAN mit <strong>WPA3 oder WPA2</strong>, ein vom Firmennetz <strong>getrenntes Gäste-WLAN</strong> und <strong>Fernzugriff nur über VPN</strong> mit Zwei-Faktor-Anmeldung. Der Check unten fragt diese und sieben weitere Punkte ab und zeigt, was Sie zuerst angehen sollten.' )
		),
		meit_b_section(
			array(
				meit_b_dynamic( 'meit/netz-check', array( 'align' => 'wide' ) ),
			),
			'mist',
			'',
			'check'
		),
		meit_b_section(
			array(
				meit_b_head( 'Gut zu wissen', 'Welche WLAN-Verschlüsselung?', 'In den WLAN-Einstellungen von Router oder Access Point stehen meist mehrere Verfahren zur Auswahl. So ordnet das BSI sie ein.' ),
				meit_b_table(
					array( 'Verfahren', 'Einschätzung', 'Was tun?' ),
					array(
						array( 'WPA3', 'das empfohlene Verfahren', 'einstellen, sobald alle Geräte es können' ),
						array( 'WPA2', 'bis auf Weiteres in Ordnung, wenn WPA3 noch nicht geht', 'als Übergang – viele Router bieten WPA2 und WPA3 gemeinsam an' ),
						array( 'WEP', 'schützt nicht mehr ausreichend', 'abschalten; Geräte, die nur WEP können, ersetzen' ),
					),
					'Kann ein Router weder WPA3 noch WPA2, sollte er laut BSI ersetzt werden. Für das Gäste-WLAN gilt dasselbe: mindestens WPA2, besser WPA3.',
					'meit-compare meit-compare--plain',
					''
				),
				meit_b_tip( 'Wenn Sie nur eine Sache umsetzen, dann diese: Fernzugriff von außen nur über ein VPN mit Zwei-Faktor-Anmeldung – nie ein offener Remotedesktop im Internet.' ),
			)
		),
		meit_b_section(
			array(
				meit_b_head( 'Weiter prüfen', 'Was der Check nicht sieht', 'Der Selbsttest fragt ab, was Sie über Ihr Netzwerk wissen sollten. Drei Dinge lohnen einen zweiten Blick.' ),
				meit_b_grid(
					array(
						meit_b_card( 'shield', 'Ihr Schutz insgesamt', array( 'Backup, Updates, Firewall und Zwei-Faktor-Anmeldung in zehn Fragen: Der IT-Sicherheits-Check gibt ein Ergebnis von 0 bis 100.' ), 'Zum Sicherheits-Check', meit_c_url( 'it-sicherheitscheck' ) ),
						meit_b_card( 'key', 'Gute Passwörter', array( 'Wie lang ein sicheres Passwort sein sollte, zeigt der Passwort-Check – mit Generator für Passphrasen, die man sich merken kann.' ), 'Zum Passwort-Check', meit_c_url( 'passwort-check' ) ),
						meit_b_card( 'clock', 'Ihre Rechner und Server', array( 'Nicht nur Router brauchen Updates: Ob Windows, Server und Office noch versorgt werden, zeigt der Support-Ende-Check.' ), 'Zum Support-Ende-Check', meit_c_url( 'support-ende-check' ) ),
					),
					'16rem'
				),
			),
			'mist'
		),
		meit_b_section(
			array(
				meit_b_head( 'Häufige Fragen', 'Zum Netzwerk- & WLAN-Check', '', 'center' ),
				meit_b_faq(
					array(
						array( 'Was prüft der Netzwerk- & WLAN-Check?', 'Zwölf Punkte in fünf Bereichen: Router und Firewall, WLAN, Gäste und Geräte, Fernzugriff und Überblick. Fünf davon gehören zum Grundschutz – ein eigenes Passwort für die Verwaltung, regelmäßige Updates, WPA3 oder WPA2, ein getrenntes Gäste-WLAN und Fernzugriff nur über VPN mit Zwei-Faktor-Anmeldung. Lücken dort stehen in der Auswertung ganz oben.' ),
						array( 'Reicht WPA2 noch?', 'Laut BSI bis auf Weiteres ja, wenn WPA3 noch nicht möglich ist. Das Ziel ist WPA3. Viele Router bieten beide Verfahren gemeinsam an, damit ältere Geräte verbunden bleiben. WEP sollte gar nicht mehr verwendet werden.' ),
						array( 'Wie lang sollte das WLAN-Passwort sein?', 'Das BSI empfiehlt mindestens 20 Zeichen ohne erkennbaren Zusammenhang. Weil man es pro Gerät meist nur einmal eintippt, stört die Länge kaum. Wichtig: Das WLAN-Passwort ist nicht dasselbe wie das Passwort für die Verwaltung des Routers – beide sollten verschieden sein.' ),
						array( 'Warum ein eigenes Netz für Kameras und Smart-TVs?', 'Solche Geräte bekommen oft nur selten Updates. Hängen sie in einem eigenen Netz, kommt ein Angreifer über sie nicht an Ihre Rechner. Das BSI empfiehlt dafür ein eigenes, logisch getrenntes WLAN – oder, wenn der Router das nicht kann, das Gäste-WLAN ausschließlich für diese Geräte. Ausnahme sind Geräte, die auf Daten in Ihrem Netz zugreifen sollen, etwa ein Smart-TV, der Ihre gespeicherten Videos abspielt.' ),
						array( 'Warum sollte WPS abgeschaltet sein?', 'WPS verbindet Geräte per Knopfdruck oder PIN. Das PIN-Verfahren ist laut BSI anfällig dafür, dass Angreifer die PIN durch Ausprobieren erraten. Gebraucht wird WPS selten: Jedes Gerät lässt sich auch mit dem WLAN-Passwort verbinden.' ),
						array( 'Wir brauchen Fernwartung – geht das sicher?', 'Ja, über ein VPN mit Zwei-Faktor-Anmeldung. Das BSI empfiehlt, Dienste wie den Remotedesktop (RDP) abzuschalten oder nur über ein VPN erreichbar zu machen, abgesichert mit Multi-Faktor-Authentisierung. Zugänge für Dienstleister sollten nur so lange offen sein, wie sie gebraucht werden.' ),
						array( 'Werden meine Antworten gespeichert?', 'Nein. Der Check läuft vollständig in Ihrem Browser, an uns wird nichts übertragen. Nur wenn Sie „Im Profil merken“ wählen, bleibt das Ergebnis im Sicherheitsprofil – ebenfalls nur in Ihrem Browser.' ),
						array( 'Kann ME-IT unser Netzwerk prüfen?', 'Ja. Wir sehen uns Router, Firewall und WLAN an, setzen die offenen Punkte um und erklären verständlich, was sich für Ihr Team ändert – für Betriebe in Hallein, Salzburg und im Tennengau.' ),
					)
				),
			)
		),
		meit_b_section(
			meit_b_text(
				array(
					meit_b_p( 'Quellen', 'eyebrow' ),
					meit_b_h( 'Zum Nachlesen', 3 ),
					meit_b_list( $meit_source_items, 'meit-sources', true ),
					meit_b_p( 'Stand: Dezember 2026. Die Empfehlungen des BSI richten sich vor allem an Privathaushalte; für Betriebe gelten sie erst recht. Wie die Einstellungen heißen und wo sie stehen, hängt vom Hersteller ab.', 'meit-cite' ),
				)
			),
			'',
			'',
			'quellen'
		),
		meit_c_tools_row( 'check,pass,eol', 'Nach dem Check: weiter selbst prüfen', 'mist' ),
		meit_c_related( array( 'netzwerk-wlan-loesungen', 'securepoint-firewall-it-security', 'wlan-heimnetzwerke' ) )
	),
);
