<?php
/**
 * Netzwerk- & WLAN-Check (Block meit/netz-check).
 *
 * Zwölf Fragen zu Router, Firewall, WLAN, Gästen, Fernzugriff und Überblick. Aufbau, Stil und Auswertung teilt
 * der Check mit dem Cyberversicherungs- und dem Microsoft-365-Check (inc/fragebogen.php). Ausgewertet wird nur
 * im Browser.
 *
 * Fakten (Stand Dezember 2026, Quellen auf der Seite /netzwerk-check/, alle BSI):
 * - Werkspasswörter wie „admin“ sofort ändern; neuere Router haben teils ein individuelles Passwort ab Werk.
 * - Automatische Updates einschalten, sonst regelmäßig selbst nachsehen.
 * - Fernzugriff auf den Router deaktivieren, wenn er nicht gebraucht wird (Einfallstor).
 * - WPA3, wo nicht möglich bis auf Weiteres WPA2; WEP nicht mehr verwenden; Router ohne beides ersetzen.
 * - WLAN-Passwort: mindestens 20 zusammenhanglose Zeichen.
 * - UPnP abschalten, damit Geräte nicht unkontrolliert ins Internet kommunizieren.
 * - WPS: Das PIN-Verfahren ist anfällig für Brute-Force-Angriffe (Testkonzept für Breitband-Router).
 * - Gäste-WLAN mit eigenem Passwort und mindestens WPA2, besser WPA3; vernetzte Geräte (IoT) in ein eigenes,
 *   logisch getrenntes WLAN, ersatzweise ins Gäste-WLAN.
 * - RDP und ähnliche Dienste deaktivieren oder nur über VPN erreichbar machen, mit Multi-Faktor-Authentisierung
 *   (Maßnahmenkatalog Ransomware); Angreifer installieren Ransomware häufig über kompromittierte Fernzugänge.
 * Bewusst ohne Klickpfade – die Menüs unterscheiden sich je nach Hersteller.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bereiche und Fragen. „core“ markiert den Grundschutz – Lücken dort stehen in der Auswertung oben.
 * „slug“ verweist auf eine Seite oder mit „post:“ auf einen Ratgeber (optional mit #Anker), „label“ kürzt den Linktext.
 *
 * @return array
 */
function meit_netz_groups() {
	$g = array(
		array(
			'title' => 'Router & Firewall',
			'icon'  => 'shield',
			'q'     => array(
				array(
					'id'    => 'adminpw',
					'short' => 'Eigenes Passwort für die Verwaltung',
					'q'     => 'Ist das Werkspasswort für die Verwaltung von Router oder Firewall durch ein eigenes, starkes Passwort ersetzt?',
					'why'   => 'Standard-Passwörter wie „admin“ stehen im Handbuch und in Listen im Internet. Wer sie kennt, kann alle Schutzeinstellungen abschalten.',
					'rec'   => 'Ein eigenes, langes Passwort für die Verwaltungsoberfläche setzen – getrennt vom WLAN-Passwort – und im Passwort-Manager ablegen.',
					'slug'  => 'passwort-check',
					'core'  => true,
				),
				array(
					'id'    => 'firmware',
					'short' => 'Updates für Router und Firewall',
					'q'     => 'Bekommen Router, Firewall und Access Points ihre Updates automatisch – oder spielt sie jemand regelmäßig ein?',
					'why'   => 'Updates schließen bekannte Sicherheitslücken. Das BSI empfiehlt, automatische Updates einzuschalten und sonst regelmäßig selbst nachzusehen.',
					'rec'   => 'Automatische Updates aktivieren, wo es sie gibt. Für alle anderen Geräte einen festen Termin einplanen.',
					'slug'  => 'securepoint-firewall-it-security',
					'label' => 'Firewall & IT-Sicherheit',
					'core'  => true,
				),
				array(
					'id'    => 'remote',
					'short' => 'Keine Verwaltung aus dem Internet',
					'q'     => 'Ist die Verwaltung von Router oder Firewall aus dem Internet abgeschaltet?',
					'why'   => 'Viele Router lassen sich auch von außen einstellen. Wird das nicht gebraucht, ist es laut BSI nur ein zusätzliches Einfallstor.',
					'rec'   => 'Den Fernzugriff auf die Verwaltungsoberfläche abschalten. Muss jemand von außen ran, dann über ein VPN.',
					'slug'  => 'securepoint-firewall-it-security',
					'label' => 'Firewall & IT-Sicherheit',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'WLAN',
			'icon'  => 'wifi',
			'q'     => array(
				array(
					'id'    => 'wpa',
					'short' => 'Verschlüsselung WPA3 oder WPA2',
					'q'     => 'Ist Ihr WLAN mit WPA3 verschlüsselt – oder, wo Geräte das noch nicht können, mit WPA2?',
					'why'   => 'WEP schützt nicht mehr ausreichend. Das BSI empfiehlt WPA3 und bis auf Weiteres WPA2. Ein Router, der keines von beiden beherrscht, gehört ersetzt.',
					'rec'   => 'WPA3 einstellen – solange ältere Geräte es nicht können, WPA2 und WPA3 gemeinsam. Veraltete Verfahren wie WEP abschalten.',
					'slug'  => 'netzwerk-wlan-loesungen',
					'label' => 'Netzwerk & WLAN',
					'core'  => true,
				),
				array(
					'id'    => 'wlanpw',
					'short' => 'Langes WLAN-Passwort, nicht für alle',
					'q'     => 'Hat das WLAN ein langes Passwort, das nicht offen am Gerät klebt und geändert wird, wenn jemand den Betrieb verlässt?',
					'why'   => 'Das BSI empfiehlt für das WLAN mindestens 20 zusammenhanglose Zeichen. Wer das Passwort einmal kannte, kommt sonst auch nach dem Ausscheiden noch ins Netz.',
					'rec'   => 'Ein langes WLAN-Passwort vergeben und beim Ausscheiden von Mitarbeitern wechseln – oder für Firmengeräte eine Anmeldung pro Person (WPA-Enterprise) einrichten.',
					'slug'  => 'post:it-offboarding-checkliste',
					'label' => 'IT-Offboarding',
					'core'  => false,
				),
				array(
					'id'    => 'wps',
					'short' => 'WPS abgeschaltet',
					'q'     => 'Ist WPS abgeschaltet – also das Verbinden per Knopfdruck oder PIN?',
					'why'   => 'WPS macht das Verbinden bequem. Das PIN-Verfahren ist laut BSI aber anfällig dafür, dass Angreifer die PIN durch Ausprobieren erraten.',
					'rec'   => 'WPS abschalten. Neue Geräte lassen sich genauso gut mit dem WLAN-Passwort verbinden.',
					'slug'  => 'netzwerk-wlan-loesungen',
					'label' => 'Netzwerk & WLAN',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Gäste & Geräte',
			'icon'  => 'users',
			'q'     => array(
				array(
					'id'    => 'guest',
					'short' => 'Eigenes Gäste-WLAN',
					'q'     => 'Surfen Gäste, Kunden und private Handys in einem eigenen Gäste-WLAN, das vom Firmennetz getrennt ist?',
					'why'   => 'Wer im Gäste-WLAN ist, sieht Ihre Rechner, Drucker und Freigaben nicht. Auch das Gäste-WLAN braucht laut BSI ein Passwort und mindestens WPA2, besser WPA3.',
					'rec'   => 'Ein Gäste-WLAN mit eigenem Passwort einrichten, das nur ins Internet führt – und das Passwort des Firmen-WLANs nicht weitergeben.',
					'slug'  => 'netzwerk-wlan-loesungen',
					'label' => 'Netzwerk & WLAN',
					'core'  => true,
				),
				array(
					'id'    => 'iot',
					'short' => 'Vernetzte Geräte im eigenen Netz',
					'q'     => 'Hängen Kameras, Smart-TVs, Haustechnik und andere vernetzte Geräte in einem eigenen Netzbereich?',
					'why'   => 'Solche Geräte bekommen oft nur selten Updates. Das BSI empfiehlt, sie in ein eigenes, logisch getrenntes Netz zu legen – weg von den Rechnern mit Buchhaltung und Onlinebanking.',
					'rec'   => 'Vernetzte Geräte in einen eigenen Netzbereich (VLAN) legen; die Firewall erlaubt nur, was sie wirklich brauchen. Im kleinen Netz reicht ein eigenes WLAN dafür.',
					'slug'  => 'netzwerk-wlan-loesungen',
					'label' => 'Netzwerk & WLAN',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Fernzugriff',
			'icon'  => 'lock',
			'q'     => array(
				array(
					'id'    => 'vpn',
					'short' => 'Von außen nur über VPN mit Zwei-Faktor',
					'q'     => 'Kommen Mitarbeiter und Dienstleister von außen nur über ein VPN mit Zwei-Faktor-Anmeldung ins Firmennetz – ohne offenen Remotedesktop?',
					'why'   => 'Laut BSI versuchen Angreifer häufig, Ransomware über kompromittierte Fernzugänge einzuschleusen. Dienste wie RDP gehören abgeschaltet oder nur über ein VPN erreichbar.',
					'rec'   => 'Fernzugriff nur über ein VPN mit Zwei-Faktor-Anmeldung. Den Remotedesktop nie direkt ins Internet freigeben.',
					'slug'  => 'securepoint-firewall-it-security',
					'label' => 'Firewall & VPN',
					'core'  => true,
				),
				array(
					'id'    => 'ports',
					'short' => 'Freigaben geprüft, UPnP aus',
					'q'     => 'Wurden die Portfreigaben in Router oder Firewall im letzten Jahr durchgesehen – und ist UPnP abgeschaltet?',
					'why'   => 'Was einmal für eine Kamera oder eine Fernwartung freigeschaltet wurde, bleibt oft jahrelang offen. Über UPnP richten sich Geräte Freigaben sogar selbst ein – das BSI rät, es abzuschalten.',
					'rec'   => 'Alle Freigaben einmal im Jahr durchgehen, Unnötiges schließen und UPnP abschalten.',
					'slug'  => 'post:it-jahrescheck#firewall-fernzugriff-und-wlan',
					'label' => 'IT-Jahrescheck',
					'core'  => false,
				),
			),
		),
		array(
			'title' => 'Überblick',
			'icon'  => 'file-check',
			'q'     => array(
				array(
					'id'    => 'doku',
					'short' => 'Netzplan und Zugangsdaten dokumentiert',
					'q'     => 'Gibt es eine aktuelle Übersicht über alle Netzwerkgeräte – mit Zugangsdaten, Standort und Ansprechpartner?',
					'why'   => 'Fällt das Internet aus, sucht sonst jeder zuerst das Passwort der Firewall. Und nur Geräte, die jemand kennt, bekommen auch Updates.',
					'rec'   => 'Geräteliste, Netzplan und Zugangsdaten festhalten und sicher ablegen – die wichtigsten Nummern auch auf Papier für den Notfall.',
					'slug'  => 'it-notfall',
					'core'  => false,
				),
				array(
					'id'    => 'eol',
					'short' => 'Geräte bekommen noch Updates',
					'q'     => 'Bekommen alle Netzwerkgeräte – Router, Firewall, Switches, Access Points – noch Sicherheitsupdates vom Hersteller?',
					'why'   => 'Für Geräte ohne Hersteller-Updates bleiben neu entdeckte Lücken offen – auch wenn sonst alles richtig eingestellt ist.',
					'rec'   => 'Das Support-Ende der Netzwerkgeräte notieren und den Tausch rechtzeitig einplanen; bei Firewalls auch Lizenz und Laufzeit.',
					'slug'  => 'hardware-verkauf',
					'label' => 'neuen Geräten',
					'core'  => false,
				),
			),
		),
	);
	return (array) apply_filters( 'meit_netz_groups', $g );
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_netz_check( $a ) {
	$a = wp_parse_args(
		$a,
		array(
			'title' => 'Wie sicher ist Ihr Netzwerk?',
			'intro' => 'Zwölf Fragen zu Router, Firewall und WLAN. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.',
			'level' => 2,
		)
	);
	$help = meit_fb_link( 'netzwerk-wlan-loesungen' );
	return meit_render_fragebogen(
		array(
			'groups'       => meit_netz_groups(),
			'title'        => $a['title'],
			'intro'        => $a['intro'],
			'level'        => $a['level'],
			'eyebrow'      => __( 'Netzwerk- & WLAN-Check', 'meit' ),
			'eyebrow_icon' => 'wifi',
			'uid'          => 'meitnetz-',
			'core'         => __( 'Grundschutz', 'meit' ),
			'pf'           => 'netz',
			'class'        => 'meit-cyb--netz',
			't'            => array(
				'count'     => __( '%1$d von %2$d beantwortet', 'meit' ),
				'countMini' => __( '%1$d/%2$d', 'meit' ),
				'met'       => __( '%1$d von %2$d erfüllt', 'meit' ),
				'more'      => __( 'Mehr zu %s', 'meit' ),
				'core'      => __( 'Grundschutz', 'meit' ),
				'unknown'   => __( 'unklar', 'meit' ),
				'part'      => __( 'teilweise', 'meit' ),
				'no'        => __( 'fehlt', 'meit' ),
				'date'      => __( 'Stand: %s', 'meit' ),
				'label'     => __( '%1$d von %2$d Punkten erfüllt', 'meit' ),
				'mailHead'  => __( 'Ich habe den Netzwerk- & WLAN-Check gemacht. Diese Punkte sind bei uns offen:', 'meit' ),
				'mailAsk'   => __( 'Bitte sehen Sie sich unser Netzwerk und WLAN an.', 'meit' ),
				'levels'    => array(
					'start' => array( __( 'Noch keine Antworten', 'meit' ), __( 'Beantworten Sie die Fragen links – die Auswertung läuft mit.', 'meit' ) ),
					'run'   => array( __( 'Auswertung läuft', 'meit' ), __( 'Die offenen Punkte erscheinen hier, sobald Sie antworten.', 'meit' ) ),
					'good'  => array( __( 'Gut aufgestellt', 'meit' ), __( 'Ihre Antworten decken die wichtigsten Punkte ab. Sehen Sie trotzdem einmal im Jahr nach – neue Geräte und Freigaben kommen schneller dazu, als man denkt.', 'meit' ) ),
					'mid'   => array( __( 'Grundschutz steht', 'meit' ), __( 'Die wichtigsten Punkte passen. Diese sollten Sie noch angehen:', 'meit' ) ),
					'bad'   => array( __( 'Lücken beim Grundschutz', 'meit' ), __( 'Bei Punkten, die zum Grundschutz gehören, gibt es Lücken oder Unklarheiten. Diese zuerst:', 'meit' ) ),
				),
			),
			'side'         => meit_fb_side( 'network', __( 'Lieber prüfen lassen?', 'meit' ), __( 'Wir sehen uns Router, Firewall und WLAN an und erklären verständlich, was sich ändert.', 'meit' ), $help[0], __( 'Netzwerk & WLAN', 'meit' ) ),
			'note'         => __( 'Ihre Antworten bleiben in Ihrem Browser, an uns wird nichts übertragen. Der Check ersetzt keinen Blick in Ihre Geräte: Welche Einstellungen es gibt und wie sie heißen, hängt vom Hersteller ab.', 'meit' ),
		)
	);
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/netz-check',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-cyber',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie sicher ist Ihr Netzwerk?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Zwölf Fragen zu Router, Firewall und WLAN. Die Auswertung läuft beim Ausfüllen mit und zeigt, was Sie zuerst angehen sollten.',
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_netz_check',
			)
		);
	}
);
