<?php
/**
 * Szene (Block meit/szene): eine animierte Grafik je Leistung, die in 3–4 Schritten zeigt,
 * wie ME-IT vorgeht – z. B. wie ein Netzwerk entsteht oder wie aus drei Servern einer wird.
 *
 * Aufbau: links die Bühne (SVG, rein dekorativ, aria-hidden), rechts Überschrift und Schritte.
 * Ohne JavaScript, ohne Effekte oder mit „Bewegung reduzieren“ steht die Grafik im fertigen
 * Endzustand und alle Schritte sind als normale Liste lesbar. Mit Effekten (<html class="fx">)
 * spielt assets/js/szene.js die Schritte nacheinander ab, solange die Szene im Bild ist
 * (anhaltbar per Knopf, pausiert beim Darüberfahren).
 *
 * Stufen-Klassen in der Grafik (Regeln in assets/css/szene.css):
 * - s2, s3, s4: erscheint ab Schritt 2, 3, 4 und bleibt
 * - o1 … o4:    nur in genau diesem Schritt sichtbar
 * - u2, u3, u4: verschwindet ab Schritt 2, 3, 4
 * - m2, m3:     bewegt sich ab Schritt 2/3 nach --tx/--ty und skaliert auf --ts
 * - h1 … h4:    Karte wird in diesem Schritt hervorgehoben
 *
 * Texte halten sich an das, was auf der jeweiligen Leistungsseite steht (keine erfundenen Versprechen).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ Bausteine für die Grafiken */

/**
 * Symbol aus assets/icons als eingebettetes SVG an Position x/y.
 */
function meit_sz_ico( $name, $x, $y, $s = 18, $cls = '' ) {
	$svg = meit_icon( $name, trim( 'sz-ico ' . $cls ) );
	if ( '' === $svg ) {
		return '';
	}
	return preg_replace( '/^<svg /', '<svg x="' . $x . '" y="' . $y . '" width="' . $s . '" height="' . $s . '" ', $svg, 1 );
}

/**
 * Text.
 */
function meit_sz_t( $x, $y, $text, $cls = 'sz-label', $anchor = '' ) {
	return '<text x="' . $x . '" y="' . $y . '" class="' . esc_attr( $cls ) . '"' . ( $anchor ? ' text-anchor="' . $anchor . '"' : '' ) . '>' . esc_html( $text ) . '</text>';
}

/**
 * Gruppe mit Stufen-Klassen und optionalem Stil (z. B. --sd für gestaffeltes Erscheinen).
 */
function meit_sz_g( $cls, $inner, $style = '' ) {
	return '<g class="' . esc_attr( $cls ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $inner . '</g>';
}

/**
 * Querformat-Karte: Symbol-Kachel links, Beschriftung rechts (optional zweite Zeile).
 */
function meit_sz_node( $x, $y, $w, $h, $icon, $label, $sub = '' ) {
	$ty = (int) round( ( $h - 28 ) / 2 );
	$o  = '<g transform="translate(' . $x . ' ' . $y . ')">';
	$o .= '<rect class="sz-card" width="' . $w . '" height="' . $h . '" rx="12"/>';
	$o .= '<rect class="sz-tile" x="8" y="' . $ty . '" width="28" height="28" rx="8"/>';
	$o .= meit_sz_ico( $icon, 13, $ty + 5, 18 );
	if ( $sub ) {
		$o .= meit_sz_t( 44, round( $h / 2 - 2 ), $label );
		$o .= meit_sz_t( 44, round( $h / 2 + 12 ), $sub, 'sz-sub' );
	} else {
		$o .= meit_sz_t( 44, round( $h / 2 + 4.5 ), $label );
	}
	return $o . '</g>';
}

/**
 * Hochformat-Karte: großes Symbol oben, Beschriftung darunter zentriert.
 */
function meit_sz_box( $x, $y, $w, $h, $icon, $label, $sub = '' ) {
	$cx = $w / 2;
	$o  = '<g transform="translate(' . $x . ' ' . $y . ')">';
	$o .= '<rect class="sz-card" width="' . $w . '" height="' . $h . '" rx="14"/>';
	$o .= '<rect class="sz-tile" x="' . ( $cx - 19 ) . '" y="11" width="38" height="38" rx="11"/>';
	$o .= meit_sz_ico( $icon, $cx - 11, 19, 22 );
	$o .= meit_sz_t( $cx, 68, $label, 'sz-label', 'middle' );
	if ( $sub ) {
		$o .= meit_sz_t( $cx, 84, $sub, 'sz-sub', 'middle' );
	}
	return $o . '</g>';
}

/**
 * Kleine Kachel nur mit Symbol (z. B. Datenpaket, Gerät im Raum).
 */
function meit_sz_chip( $x, $y, $icon, $s = 32, $cls = '' ) {
	$i = (int) round( $s * 0.56 );
	return '<g transform="translate(' . $x . ' ' . $y . ')"' . ( $cls ? ' class="' . $cls . '"' : '' ) . '><rect class="sz-card" width="' . $s . '" height="' . $s . '" rx="' . round( $s * 0.3 ) . '"/>' . meit_sz_ico( $icon, ( $s - $i ) / 2, ( $s - $i ) / 2, $i ) . '</g>';
}

/**
 * Pille mit Text (Mitte bei $cx, oder linksbündig ab $cx, wenn $left).
 */
function meit_sz_pill( $cx, $y, $text, $cls = '', $icon = '', $left = false ) {
	$w = (int) round( mb_strlen( $text ) * 6.5 + ( $icon ? 36 : 22 ) );
	$x = $left ? $cx : (int) round( $cx - $w / 2 );
	// sz-pill--l: links verankert. szene.js verbreitert Pillen, wenn die Schrift am Handy größer ist.
	$o = '<g class="sz-pill' . ( $left ? ' sz-pill--l' : '' ) . ( $cls ? ' ' . esc_attr( $cls ) : '' ) . '"><rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="22" rx="11"/>';
	if ( $icon ) {
		$o .= meit_sz_ico( $icon, $x + 9, $y + 4, 14 );
		$o .= meit_sz_t( $x + 27, $y + 15, $text, 'sz-pill-t' );
	} else {
		$o .= meit_sz_t( $x + $w / 2, $y + 15, $text, 'sz-pill-t', 'middle' );
	}
	return $o . '</g>';
}

/**
 * Grünes Häkchen in einem Kreis.
 */
function meit_sz_ok( $cx, $cy, $r = 9 ) {
	return '<g class="sz-okb"><circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '"/><path d="M' . ( $cx - 4 ) . ' ' . $cy . 'l2.8 2.8 5-5.6"/></g>';
}

/**
 * Leitung (zeichnet sich beim Erscheinen) plus darüber laufende Strich-Animation.
 */
function meit_sz_wire( $d, $flow = true, $cls = '' ) {
	$o = '<path class="sz-wire ' . $cls . '" d="' . $d . '" pathLength="1"/>';
	if ( $flow ) {
		$o .= '<path class="sz-flow ' . $cls . '" d="' . $d . '"/>';
	}
	return $o;
}

/**
 * Datenpaket, das von x/y um dx/dy wandert (nur mit Effekten sichtbar).
 */
function meit_sz_pkt( $x, $y, $dx, $dy, $delay = 0, $cls = '', $dur = 2.4 ) {
	return '<circle class="sz-pkt ' . $cls . '" cx="' . $x . '" cy="' . $y . '" r="4" style="--dx:' . $dx . 'px;--dy:' . $dy . 'px;--d:' . $delay . 's;--t:' . $dur . 's"/>';
}

/**
 * Wellen-Ring um einen Punkt (Funk, Klingeln).
 */
function meit_sz_ring( $cx, $cy, $r = 16, $delay = 0, $cls = '', $scale = 2.1 ) {
	return '<circle class="sz-ring ' . $cls . '" cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" style="--d:' . $delay . 's;--rs:' . $scale . '"/>';
}

/* ------------------------------------------------------------------ Die Szenen */

/**
 * Alle Szenen: Schlüssel => Name (für den Editor), Dachzeile, Überschrift, Schritte, Grafik.
 *
 * @return array
 */
function meit_szenen() {
	return apply_filters(
		'meit_szenen',
		array(
			'netz'         => array(
				'name'    => 'Netzwerk & WLAN',
				'eyebrow' => 'So entsteht Ihr Netzwerk',
				'title'   => 'Vom Plan zum Netz, das einfach läuft',
				'steps'   => array(
					array( 'Planen', 'Wir nehmen auf, was am Netz hängt: Arbeitsplätze, Telefone, Drucker, Kassensystem und WLAN. Daraus entsteht ein Plan für Ihre Räume.' ),
					array( 'Aufbauen', 'Switches, Router und Access Points werden installiert und das WLAN so ausgeleuchtet, dass es auch unter Last stabil bleibt.' ),
					array( 'Trennen', 'Büro, Gäste und Geräte kommen in getrennte Netze, jedes mit eigenen Regeln.' ),
					array( 'Überwachen', 'Wir behalten das Netz im Blick und greifen ein, wenn sich ein Ausfall oder Engpass abzeichnet.' ),
				),
				'art'     => 'meit_sz_art_netz',
			),
			'virt'         => array(
				'name'    => 'Virtualisierung',
				'eyebrow' => 'So funktioniert Virtualisierung',
				'title'   => 'Drei Server, eine Maschine',
				'steps'   => array(
					array( 'Heute', 'Jeder Server steht auf eigener Hardware, braucht eigenen Strom und eigene Wartung.' ),
					array( 'Zusammenführen', 'Die Server laufen als virtuelle Maschinen auf einem Hyper-V-Host. Weniger Hardware, weniger Strom, schneller bereit.' ),
					array( 'Sichern', 'Jede virtuelle Maschine wird als Ganzes gesichert und lässt sich in Minuten wiederherstellen oder verschieben.' ),
					array( 'Im Blick behalten', 'Überwachung, Updates und Pflege laufen für alle virtuellen Maschinen über eine gemeinsame Verwaltung.' ),
				),
				'art'     => 'meit_sz_art_virt',
			),
			'm365'         => array(
				'name'    => 'Windows Server & Microsoft 365',
				'eyebrow' => 'So läuft der Umstieg',
				'title'   => 'Server, Cloud oder beides: sauber umgestellt',
				'steps'   => array(
					array( 'Bestand übernehmen', 'Wir übernehmen Ihre bestehenden Systeme und klären, was in die Cloud passt und was im Haus bleibt.' ),
					array( 'Migrieren', 'E-Mail, Kalender und Dateien wandern ohne Datenverlust zu Microsoft 365. Umgestellt wird in einer Randzeit.' ),
					array( 'Absichern', 'Mehr-Faktor-Anmeldung und sinnvolle Berechtigungen statt Standard-Einstellungen.' ),
					array( 'Sichern', 'Ein eigenes Backup für Postfächer, OneDrive und SharePoint. Microsoft selbst sichert nicht wie ein Backup.' ),
				),
				'art'     => 'meit_sz_art_m365',
			),
			'ki'           => array(
				'name'    => 'KI im Betrieb',
				'eyebrow' => 'So führen wir KI ein',
				'title'   => 'Zuerst Ordnung, dann der Assistent',
				'steps'   => array(
					array( 'Zugriffe prüfen', 'Wer sieht heute welche Ordner? Wir suchen zu weite Freigaben, bevor eine KI darin nachschlägt.' ),
					array( 'Aufräumen und Regeln festlegen', 'Was zu weit offen ist, sperren wir. Dann schreiben wir mit Ihnen auf, was in die KI darf und was nicht.' ),
					array( 'Einrichten und einschulen', 'Wir richten Firmenkonten und Lizenzen ein. Ihr Team übt mit Beispielen aus dem eigenen Alltag.' ),
					array( 'Nutzen und prüfen', 'Die KI schreibt den Entwurf, ein Mensch liest drüber. Erst dann geht etwas hinaus.' ),
				),
				'art'     => 'meit_sz_art_ki',
			),
			'firewall'     => array(
				'name'    => 'Firewall & IT-Security',
				'eyebrow' => 'So schützt die Firewall',
				'title'   => 'Was hinein darf, entscheidet die Firewall',
				'steps'   => array(
					array( 'Grenze ziehen', 'Die Firewall kontrolliert, was in Ihr Netzwerk hinein und hinaus darf.' ),
					array( 'Filtern', 'Schadsoftware und Spam werden ausgefiltert, bevor sie ein Gerät erreichen.' ),
					array( 'Sicher von außen', 'Wer im Homeoffice arbeitet, verbindet sich über einen verschlüsselten VPN-Zugang.' ),
					array( 'Jedes Gerät schützen', 'Virenschutz auf jedem Gerät, Updates per Fernzugriff und ein Team, das Phishing erkennt.' ),
				),
				'art'     => 'meit_sz_art_firewall',
			),
			'backup'       => array(
				'name'    => 'Cloud Backup & Disaster Recovery',
				'eyebrow' => 'So sichern wir',
				'title'   => 'Vom Original bis zum Wiederherstellungstest',
				'steps'   => array(
					array( 'Automatisch sichern', 'Ihre Daten werden regelmäßig, automatisch und verschlüsselt gesichert.' ),
					array( 'Kopie vor Ort', 'Eine Kopie liegt im Haus, für die schnelle Rückspielung einzelner Dateien oder ganzer Server.' ),
					array( 'Kopie außer Haus', 'Eine weitere Kopie liegt in zertifizierten Rechenzentren, geschützt vor Brand, Diebstahl und Ransomware.' ),
					array( 'Wiederherstellung testen', 'Wir spielen regelmäßig zurück und prüfen, ob alles funktioniert. Nicht erst im Ernstfall.' ),
				),
				'art'     => 'meit_sz_art_backup',
			),
			'voip'         => array(
				'name'    => 'VoIP & Video',
				'eyebrow' => 'So kommt der Anruf an',
				'title'   => 'Ihre Nummer klingelt dort, wo Sie sind',
				'steps'   => array(
					array( 'Anruf', 'Ein Anruf auf Ihre Firmennummer kommt über das Internet in der Telefonanlage an.' ),
					array( 'Überall erreichbar', 'Tischtelefon im Büro, Softphone am PC oder App am Handy: Es klingelt dort, wo Sie gerade arbeiten.' ),
					array( 'Video dazu', 'Auf Wunsch zusammen mit Microsoft Teams, inklusive Videokonferenzen.' ),
					array( 'Sicher übertragen', 'Sprache und Video werden verschlüsselt übertragen.' ),
				),
				'art'     => 'meit_sz_art_voip',
			),
			'drucker'      => array(
				'name'    => 'Drucker & Plotter',
				'eyebrow' => 'Vom Gerät bis zum fertigen Plan',
				'title'   => 'Beraten, einrichten, drucken, warten',
				'steps'   => array(
					array( 'Beraten', 'Welches Gerät passt zu Bedarf und Budget? Wir vergleichen herstellerunabhängig.' ),
					array( 'Einrichten', 'Lieferung, Einrichtung und Einbindung ins Netzwerk, damit jeder Arbeitsplatz drucken kann.' ),
					array( 'Drucken', 'Vom Brief bis zum großformatigen Plan.' ),
					array( 'Warten und reparieren', 'Wartung, Reparatur und Fehlerbehebung, mit Erfahrung bei HP-DesignJet-Plottern.' ),
				),
				'art'     => 'meit_sz_art_drucker',
			),
			'hardware'     => array(
				'name'    => 'Hardware-Verkauf',
				'eyebrow' => 'So kommt Ihr Gerät zu Ihnen',
				'title'   => 'Auspacken, einschalten, arbeiten',
				'steps'   => array(
					array( 'Auswählen', 'Wir wählen nach Einsatzzweck, Qualität und Ersatzteilversorgung, nicht nach Prospekt.' ),
					array( 'Einrichten', 'Updates, Ihre Programme, Netzwerk und Datensicherung: alles vorbereitet, bevor das Gerät zu Ihnen kommt.' ),
					array( 'Daten übernehmen', 'Auf Wunsch übertragen wir Daten und Einstellungen vom alten Gerät.' ),
					array( 'Loslegen', 'Geliefert und angeschlossen. Und Sie wissen, wen Sie anrufen, wenn etwas ist.' ),
				),
				'art'     => 'meit_sz_art_hardware',
			),
			'risiko'       => array(
				'name'    => 'IT-Risikoanalyse',
				'eyebrow' => 'Was die Analyse zeigt',
				'title'   => 'Vier Bereiche, eine klare Reihenfolge',
				'steps'   => array(
					array( 'Hinschauen', 'Gemeinsam sehen wir uns Microsoft 365, Firewall und Netzwerk, Backup und Server sowie den E-Mail-Schutz an.' ),
					array( 'Einschätzen', 'Jeder Bereich bekommt eine ehrliche Einschätzung, ohne Fachchinesisch.' ),
					array( 'Ordnen', 'Sie sehen, was zuerst wichtig ist und was warten kann.' ),
					array( 'Besprechen', 'Wir gehen die Empfehlung persönlich mit Ihnen durch, mit den nächsten sinnvollen Schritten.' ),
				),
				'art'     => 'meit_sz_art_risiko',
			),
			'gruender'     => array(
				'name'    => 'Neugründer & Start-ups',
				'eyebrow' => 'Ihr IT-Startpaket',
				'title'   => 'Baustein für Baustein startklar',
				'steps'   => array(
					array( 'Domain und E-Mail', 'Ihre eigene Adresse vom ersten Tag an, sauber eingerichtet.' ),
					array( 'Geräte', 'Passende Hardware wie Laptop, Drucker und Router, fertig eingerichtet.' ),
					array( 'Software und Cloud', 'Microsoft 365 oder eine andere Lösung, die zu Ihrer Branche passt.' ),
					array( 'Backup und Schutz', 'Damit Ihre Daten einen Defekt oder Virenbefall überstehen. Dann sind Sie startklar.' ),
				),
				'art'     => 'meit_sz_art_gruender',
			),
			'pc'           => array(
				'name'    => 'PC- & Laptop-Service',
				'eyebrow' => 'So läuft eine Reparatur',
				'title'   => 'Von der Diagnose zum Gerät, das wieder läuft',
				'steps'   => array(
					array( 'Diagnose', 'Wir finden die Ursache: Hardware, Software oder Viren. In der Werkstatt, bei Ihnen oder per Fernwartung.' ),
					array( 'Reparieren', 'Viren entfernen, Windows neu aufsetzen, Teile tauschen oder reinigen. Vorher besprochen.' ),
					array( 'Aufrüsten', 'Mehr Arbeitsspeicher oder eine SSD machen ältere Geräte oft wieder flott.' ),
					array( 'Läuft wieder', 'Sie bekommen Ihr Gerät zurück, auf Wunsch mit eingerichteter Datensicherung.' ),
				),
				'art'     => 'meit_sz_art_pc',
			),
			'wlan'         => array(
				'name'    => 'WLAN & Heimnetzwerk',
				'eyebrow' => 'So kommt das WLAN in jedes Zimmer',
				'title'   => 'Schluss mit Funklöchern',
				'steps'   => array(
					array( 'Funklöcher finden', 'Wo bricht die Verbindung ab? Wir schauen nach, statt zu raten.' ),
					array( 'Mesh einrichten', 'Mehrere Mesh-Punkte bilden ein gemeinsames WLAN, das im ganzen Haus reicht.' ),
					array( 'Geräte einbinden', 'Drucker, TV, NAS und Smart-Home-Geräte kommen sicher ins Netz.' ),
					array( 'Überall stabil', 'Homeoffice, Streaming oder Gaming: stabiles Internet in jedem Zimmer.' ),
				),
				'art'     => 'meit_sz_art_wlan',
			),
			'backup-privat' => array(
				'name'    => 'Backup privat',
				'eyebrow' => 'So bleiben Ihre Fotos sicher',
				'title'   => 'Zwei Kopien, und die Erinnerungen bleiben',
				'steps'   => array(
					array( 'Ihre Daten', 'Fotos, Dokumente und Erinnerungen auf PC oder Laptop.' ),
					array( 'Automatisch sichern', 'Regelmäßig auf externe Festplatte oder NAS, ohne dass Sie daran denken müssen.' ),
					array( 'Zweite Kopie', 'Zusätzlich in der Cloud und getrennt gesichert, damit ein Virus nicht beide Kopien erwischt.' ),
					array( 'Wieder da', 'Gelöscht oder defekt? Die Dateien kommen aus der Sicherung zurück.' ),
				),
				'art'     => 'meit_sz_art_backup_privat',
			),
			'cyber'        => array(
				'name'    => 'Cyberversicherung',
				'eyebrow' => 'So bereiten wir Sie vor',
				'title'   => 'Vom Fragebogen zum ehrlichen „Ja“',
				'steps'   => array(
					array( 'Fragebogen', 'Vor dem Abschluss fragt der Versicherer nach Ihren Schutzmaßnahmen: Zwei-Faktor-Anmeldung, Backup, Updates, Virenschutz, Notfallplan.' ),
					array( 'Lücken erkennen', 'Wir gehen die Fragen gemeinsam durch und sehen, wo die ehrliche Antwort heute „Nein“ oder „Weiß nicht“ wäre.' ),
					array( 'Lücken schließen', 'Was fehlt, richten wir ein: zum Beispiel EDR auf allen Geräten, zentrale Updates oder einen kurzen Notfallplan.' ),
					array( 'Wahrheitsgemäß antworten', 'Sie beantworten den Fragebogen ehrlich und können belegen, was eingerichtet ist. Den Vertrag schließen Sie direkt mit dem Versicherer.' ),
				),
				'art'     => 'meit_sz_art_cyber',
			),
			'video'        => array(
				'name'    => 'Videoüberwachung',
				'eyebrow' => 'So entsteht Ihre Videoüberwachung',
				'title'   => 'Alles im Blick, aber nur das Erlaubte im Bild',
				'steps'   => array(
					array( 'Planen', 'Wo braucht es eine Kamera, und was dürfen Sie filmen? Wir beraten auch zum Datenschutz.' ),
					array( 'Montieren', 'Kameras innen und außen, per WLAN oder Kabel.' ),
					array( 'Live am Handy', 'Das Live-Bild sehen Sie am Smartphone oder Tablet, wo immer Sie sind.' ),
					array( 'Aufzeichnen', 'Aufnahmen lokal oder in der Cloud, auf Wunsch im Smart-Home eingebunden.' ),
				),
				'art'     => 'meit_sz_art_video',
			),
		)
	);
}

/* ---------- Netzwerk & WLAN ---------- */

function meit_sz_art_netz() {
	$zones = array(
		array( 14, 'monitor', 'Büro', 'PCs, Telefone', 'Büro-Netz', 'a' ),
		array( 154, 'wifi', 'Gäste', 'nur Internet', 'Gäste-Netz', 'b' ),
		array( 294, 'printer', 'Geräte', 'Drucker, Kasse', 'Geräte-Netz', 'c' ),
	);
	$paths = array( 'M210 58V112', 'M210 156V185H70V214', 'M210 156V214', 'M210 156V185H350V214' );

	// Schritt 1: der Plan als gestrichelte Umrisse.
	$plan  = '<rect class="sz-ghost" x="150" y="14" width="120" height="44" rx="12"/>';
	$plan .= '<rect class="sz-ghost" x="150" y="112" width="120" height="44" rx="12"/>';
	$plan .= '<path class="sz-ghost-line" d="' . implode( '', $paths ) . '"/>';
	$plan .= meit_sz_t( 210, 40, 'Internet', 'sz-ghost-t', 'middle' ) . meit_sz_t( 210, 138, 'Switch', 'sz-ghost-t', 'middle' );
	foreach ( $zones as $z ) {
		$plan .= '<rect class="sz-ghost" x="' . $z[0] . '" y="214" width="112" height="80" rx="14"/>';
		$plan .= meit_sz_t( $z[0] + 56, 258, $z[2], 'sz-ghost-t', 'middle' );
	}
	$o  = meit_sz_g( 'o1', $plan );
	$o .= meit_sz_g(
		'o1 sz-pop',
		'<g transform="translate(14 100)"><rect class="sz-card" width="118" height="68" rx="12"/><rect class="sz-tile" x="8" y="8" width="28" height="28" rx="8"/>' . meit_sz_ico( 'tool', 13, 13, 18 ) . meit_sz_t( 44, 27, 'Netzplan' ) . '<path class="sz-ruler" d="M12 50H106M12 46V54M35.5 47V53M59 46V54M82.5 47V53M106 46V54"/></g>'
	);

	// Schritt 2: Geräte und Leitungen.
	$w = '';
	foreach ( $paths as $p ) {
		$w .= meit_sz_wire( $p );
	}
	$o .= meit_sz_g( 's2', $w . meit_sz_pkt( 210, 58, 0, 54, 0 ) . meit_sz_pkt( 210, 58, 0, 54, 1.2 ) . meit_sz_pkt( 210, 156, 0, 58, 0.6 ) . meit_sz_pkt( 210, 156, 0, 58, 1.8 ) );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_node( 150, 14, 120, 44, 'globe', 'Internet' ) );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_node( 150, 112, 120, 44, 'network', 'Switch' ), '--sd:.15s' );
	foreach ( $zones as $i => $z ) {
		$card  = '<g transform="translate(' . $z[0] . ' 214)"><rect class="sz-card" width="112" height="80" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( $z[1], 15, 15, 18 ) . meit_sz_t( 46, 29, $z[2] ) . meit_sz_t( 12, 62, $z[3], 'sz-sub' ) . '</g>';
		$o    .= meit_sz_g( 's2 sz-pop h3', $card, '--sd:' . ( 0.3 + $i * 0.12 ) . 's' );
	}
	$o .= meit_sz_g( 's2', meit_sz_ring( 178, 238, 14, 0, '', 1.45 ) . meit_sz_ring( 178, 238, 14, 0.9, '', 1.45 ) );

	// Schritt 3: getrennte Netze.
	$sep = '';
	foreach ( $zones as $z ) {
		$sep .= '<rect class="sz-zone sz-zone--' . $z[5] . '" x="' . ( $z[0] - 5 ) . '" y="209" width="122" height="90" rx="18"/>';
	}
	$o .= meit_sz_g( 's3', $sep );
	foreach ( $zones as $i => $z ) {
		$o .= meit_sz_g( 's3 sz-pop', meit_sz_pill( $z[0] + 56, 284, $z[4], 'sz-pill--' . $z[5] ), '--sd:' . ( $i * 0.12 ) . 's' );
	}
	$o .= meit_sz_g( 's3 sz-pop', '<g class="sz-block"><circle cx="140" cy="244" r="10"/><path d="M136 240l8 8m0-8l-8 8"/></g>', '--sd:.45s' );

	// Schritt 4: Überwachung.
	$o .= meit_sz_g(
		's4 sz-pop',
		'<g transform="translate(288 100)"><rect class="sz-card" width="122" height="68" rx="12"/><rect class="sz-tile" x="8" y="8" width="28" height="28" rx="8"/>' . meit_sz_ico( 'pulse', 13, 13, 18 ) . meit_sz_t( 44, 27, 'Monitoring' ) . '<polyline class="sz-spark" points="10,54 26,54 32,46 40,58 48,50 58,52 66,44 76,54 86,50 96,52 108,48"/></g>'
	);
	foreach ( array( array( 268, 16 ), array( 268, 114 ), array( 124, 218 ), array( 264, 218 ), array( 404, 218 ) ) as $i => $p ) {
		$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( $p[0], $p[1] ), '--sd:' . ( 0.2 + $i * 0.08 ) . 's' );
	}
	return $o;
}

/* ---------- Virtualisierung ---------- */

function meit_sz_art_virt() {
	// Der Host liegt im Code zuerst, damit die Server beim Einziehen darüber liegen.
	$host  = '<rect class="sz-host" x="14" y="150" width="250" height="150" rx="18"/>';
	$host .= meit_sz_ico( 'cpu', 28, 162, 18 ) . meit_sz_t( 52, 176, 'Hyper-V-Host' );
	$o     = meit_sz_g( 's2 sz-pop', $host );
	$o    .= meit_sz_g( 's2 sz-pop', meit_sz_pill( 26, 266, '1 Gerät statt 3', 'sz-pill--acc', 'check', true ), '--sd:.9s' );

	// Schritt 1: drei Server mit je eigenem Strom.
	$servers = array( array( 30, 'Dateien', -4 ), array( 160, 'Software', -56 ), array( 290, 'Benutzer', -108 ) );
	$power   = '';
	foreach ( $servers as $s ) {
		$cx     = $s[0] + 50;
		$power .= '<path class="sz-cable" d="M' . $cx . ' 114V126"/><circle class="sz-plug" cx="' . $cx . '" cy="136" r="10"/>' . meit_sz_ico( 'power', $cx - 6, 130, 12, 'sz-ico--muted' );
	}
	$o .= meit_sz_g( 'u2', $power . meit_sz_pill( 210, 4, '3 Geräte · 3 × Strom · 3 × Wartung', 'sz-pill--muted' ) );
	$o .= meit_sz_g( 's2 u4 sz-pop', meit_sz_pill( 210, 60, '3 Server auf 1 Maschine', 'sz-pill--acc' ), '--sd:1s' );
	foreach ( $servers as $i => $s ) {
		$box = '<g class="h1">' . meit_sz_box( $s[0], 34, 100, 80, 'server', $s[1] ) . '</g>';
		$o  .= meit_sz_g( 'm2 sz-shrink', $box, '--tx:' . $s[2] . 'px;--ty:162px;--ts:.7;--sd:' . ( 0.15 + $i * 0.15 ) . 's' );
	}

	// Schritt 3: Sicherung jeder VM.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M264 224H300' ) . meit_sz_pkt( 264, 224, 36, 0, 0, '', 1.6 ) . meit_sz_pkt( 264, 224, 36, 0, 0.8, '', 1.6 ) );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_box( 300, 172, 106, 94, 'backup', 'Sicherung', 'jede VM' ), '--sd:.15s' );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_pill( 342, 276, 'in Minuten zurück', 'sz-pill--ok', 'refresh' ), '--sd:.4s' );

	// Schritt 4: alles an einem Ort im Blick.
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_node( 100, 40, 220, 54, 'eye', 'Alles an einem Ort', 'überwacht und gepflegt' ) );
	foreach ( array( 94, 172, 250 ) as $i => $x ) {
		$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( $x, 198, 8 ), '--sd:' . ( 0.2 + $i * 0.1 ) . 's' );
	}
	return $o;
}

/* ---------- Windows Server & Microsoft 365 ---------- */

function meit_sz_art_m365() {
	$o  = meit_sz_g( 'h1', meit_sz_box( 16, 36, 112, 98, 'server', 'Server', 'im Haus' ) );
	$o .= meit_sz_g( 'o1', '<rect class="sz-ghost" x="292" y="36" width="112" height="98" rx="14"/>' . meit_sz_t( 348, 90, 'Microsoft 365', 'sz-ghost-t', 'middle' ) );
	$o .= meit_sz_g( 'o1 sz-pop', meit_sz_pill( 210, 74, 'Cloud oder Haus?', 'sz-pill--muted' ) );

	// Schritt 2: Migration.
	$o .= meit_sz_g( 's2', meit_sz_wire( 'M128 85H292' ) . meit_sz_pkt( 128, 85, 164, 0, 0, '', 2.2 ) . meit_sz_pkt( 128, 85, 164, 0, 1.1, '', 2.2 ) );
	$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_box( 292, 36, 112, 98, 'cloud', 'Microsoft 365', 'Cloud' ) );
	$o .= meit_sz_g( 'o2 sz-pop', meit_sz_pill( 210, 58, 'Migration', 'sz-pill--acc', 'refresh' ) );
	$chips = array( array( 26, 'mail' ), array( 60, 'calendar-check' ), array( 94, 'file-check' ) );
	foreach ( $chips as $i => $c ) {
		$o .= meit_sz_g( 'm2', meit_sz_chip( $c[0], 150, $c[1], 30 ), '--tx:266px;--ty:0px;--sd:' . ( 0.2 + $i * 0.18 ) . 's' );
	}
	$o .= meit_sz_g( 'u2', meit_sz_t( 72, 200, 'Mail · Kalender · Dateien', 'sz-sub', 'middle' ) );
	$o .= meit_sz_g( 's2', meit_sz_t( 338, 200, 'Mail · Kalender · Dateien', 'sz-sub', 'middle' ), '--sd:.8s' );

	// Schritt 3: Anmeldung mit zweitem Faktor.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M186 252H250V112H292' ) );
	$o .= meit_sz_g( 's3 sz-pop h3', meit_sz_node( 16, 222, 170, 60, 'fingerprint', 'Anmeldung', 'mit zweitem Faktor' ), '--sd:.2s' );
	$o .= meit_sz_g( 's3 sz-pop', '<circle class="sz-lock" cx="250" cy="182" r="12"/>' . meit_sz_ico( 'lock', 243, 175, 14 ), '--sd:.5s' );

	// Schritt 4: eigenes Backup.
	$o .= meit_sz_g( 's4', meit_sz_wire( 'M338 212V230' ) . meit_sz_pkt( 338, 208, 0, 22, 0, '', 1.4 ) );
	$o .= meit_sz_g( 's4 sz-pop h4', meit_sz_node( 268, 230, 140, 60, 'backup', 'Backup', 'Mail & Dateien' ), '--sd:.15s' );
	return $o;
}

/* ---------- KI im Betrieb ---------- */

function meit_sz_art_ki() {
	// Links: Ordner im Firmenlaufwerk. Schritt 1 zeigt zu weite Freigaben, ab Schritt 2 sind sie geschlossen.
	$o    = '<g class="h1"><g transform="translate(14 14)"><rect class="sz-card" width="184" height="184" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( 'layers', 15, 15, 18 ) . meit_sz_t( 46, 24, 'Ihre Ordner' ) . meit_sz_t( 46, 38, 'Wer sieht was?', 'sz-sub' ) . '</g></g>';
	$rows = array(
		array( 'Angebote', true ),
		array( 'Projekte', true ),
		array( 'Löhne', false ),
		array( 'Verträge', false ),
	);
	foreach ( $rows as $i => $r ) {
		$y  = 80 + $i * 31;
		$o .= meit_sz_t( 28, $y + 4, $r[0], 'sz-sub sz-sub--ink' );
		if ( $i < 3 ) {
			$o .= '<path class="sz-rule" d="M28 ' . ( $y + 15.5 ) . 'H184"/>';
		}
		if ( $r[1] ) {
			$o .= meit_sz_t( 166, $y + 4, 'Team', 'sz-sub', 'end' ) . '<circle class="sz-dot sz-dot--ok" cx="180" cy="' . $y . '" r="5"/>';
		} else {
			$o .= meit_sz_g( 'o1', meit_sz_t( 166, $y + 4, 'alle', 'sz-sub', 'end' ) . '<circle class="sz-dot sz-dot--bad" cx="180" cy="' . $y . '" r="5"/>' );
			$o .= meit_sz_g( 's2 sz-pop', meit_sz_t( 166, $y + 4, 'Büro', 'sz-sub', 'end' ) . '<circle class="sz-dot sz-dot--ok" cx="180" cy="' . $y . '" r="5"/>', '--sd:' . ( 0.2 + ( $i - 2 ) * 0.25 ) . 's' );
		}
	}

	// Schritt 1: Fragen, die vorher geklärt gehören.
	foreach ( array( 'Alte Freigaben?', 'Wer braucht was?', 'Links für „Jeden“?' ) as $i => $q ) {
		$o .= meit_sz_g( 'o1 sz-pop', meit_sz_pill( 309, 46 + $i * 46, $q, 'sz-pill--a' ), '--sd:' . ( 0.2 + $i * 0.2 ) . 's' );
	}

	// Schritt 2: die Regeln fürs Team.
	$c1    = '<g transform="translate(212 14)"><rect class="sz-card" width="194" height="112" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( 'file-check', 15, 15, 18 ) . meit_sz_t( 46, 29, 'Regeln fürs Team' );
	$rules = array(
		array( 'Textentwürfe', 'ok', 'ja' ),
		array( 'Kundendaten', 'warn', 'klären' ),
		array( 'Passwörter', 'bad', 'nie' ),
	);
	foreach ( $rules as $i => $r ) {
		$y   = 56 + $i * 20;
		$c1 .= meit_sz_t( 14, $y + 4, $r[0], 'sz-sub sz-sub--ink' ) . meit_sz_t( 164, $y + 4, $r[2], 'sz-sub', 'end' ) . '<circle class="sz-dot sz-dot--' . $r[1] . '" cx="177" cy="' . $y . '" r="5"/>';
	}
	$o .= meit_sz_g( 's2 sz-pop h2', $c1 . '</g>', '--sd:.3s' );

	// Schritt 3: der Assistent im Firmenkonto.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M198 168H212' ) . meit_sz_wire( 'M309 126V140' ) );
	$o .= meit_sz_g( 's3 sz-pop h3', meit_sz_node( 212, 140, 194, 58, 'message', 'KI-Assistent', 'im Firmenkonto' ) );

	// Schritt 4: Entwurf von der KI, Freigabe durch einen Menschen.
	$c2 = '<g transform="translate(14 216)"><rect class="sz-card" width="392" height="86" rx="14"/>' . meit_sz_t( 16, 25, 'Entwurf' );
	foreach ( array( 150, 172, 118 ) as $i => $w ) {
		$c2 .= '<rect class="sz-track" x="16" y="' . ( 36 + $i * 14 ) . '" width="' . $w . '" height="7" rx="3.5"/><rect class="sz-fill sz-fill--grow" x="16" y="' . ( 36 + $i * 14 ) . '" width="' . $w . '" height="7" rx="3.5" style="animation-delay:' . ( 0.2 + $i * 0.3 ) . 's"/>';
	}
	$c2 .= '<rect class="sz-tile" x="214" y="29" width="28" height="28" rx="8"/>' . meit_sz_ico( 'user', 219, 34, 18 ) . meit_sz_t( 250, 41, 'Sie lesen drüber' ) . meit_sz_t( 250, 56, 'dann geht es hinaus', 'sz-sub' ) . '</g>';
	$o  .= meit_sz_g( 's4 sz-pop h4', $c2 );
	$o  .= meit_sz_g( 's4', meit_sz_wire( 'M309 198V216' ) );
	$o  .= meit_sz_g( 's4 sz-pop', meit_sz_ok( 388, 234, 9 ), '--sd:1.1s' );
	return $o;
}

/* ---------- Firewall & IT-Security ---------- */

function meit_sz_art_firewall() {
	$o  = meit_sz_g( '', meit_sz_wire( 'M124 157H170' ) . meit_sz_wire( 'M250 157H270V74H290' ) . meit_sz_wire( 'M250 157H290' ) . meit_sz_wire( 'M250 157H270V240H290' ) );
	$o .= meit_sz_g( '', meit_sz_node( 14, 133, 110, 48, 'globe', 'Internet' ) );
	$fw  = '<g transform="translate(170 24)"><rect class="sz-card sz-fw" width="80" height="266" rx="16"/><rect class="sz-tile" x="16" y="96" width="48" height="48" rx="14"/>' . meit_sz_ico( 'shield', 26, 106, 28 ) . meit_sz_t( 40, 168, 'Firewall', 'sz-label', 'middle' ) . '</g>';
	$o  .= $fw;
	$devices = array( array( 52, 'laptop', 'Laptop' ), array( 135, 'monitor', 'PC' ), array( 218, 'printer', 'Drucker' ) );
	foreach ( $devices as $d ) {
		$o .= meit_sz_g( 'h4', meit_sz_node( 290, $d[0], 116, 44, $d[1], $d[2] ) );
	}
	// Gute Pakete laufen durch.
	$o .= meit_sz_g( '', meit_sz_pkt( 124, 157, 46, 0, 0, '', 2 ) . meit_sz_pkt( 124, 157, 46, 0, 1, '', 2 ) . meit_sz_pkt( 250, 157, 40, 0, 0.5, '', 2 ) . meit_sz_pkt( 250, 157, 40, 0, 1.5, '', 2 ) );

	// Schritt 2: Schadsoftware bleibt hängen.
	$o .= meit_sz_g( 's2', meit_sz_pkt( 124, 151, 40, 0, 0.3, 'sz-pkt--bad sz-pkt--stop', 1.8 ) . meit_sz_pkt( 124, 163, 40, 0, 1.2, 'sz-pkt--bad sz-pkt--stop', 1.8 ) . meit_sz_ring( 170, 157, 8, 0.2, 'sz-ring--bad' ) . meit_sz_ring( 170, 157, 8, 1.1, 'sz-ring--bad' ) );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_pill( 14, 196, 'Viren & Spam raus', 'sz-pill--bad', 'shield-alert', true ), '--sd:.3s' );

	// Schritt 3: VPN aus dem Homeoffice.
	$o .= meit_sz_g( 's3', '<path class="sz-tunnel" d="M138 264H170"/>' . meit_sz_wire( 'M138 264H170' ) );
	$o .= meit_sz_g( 's3 sz-pop h3', meit_sz_node( 14, 240, 124, 48, 'home', 'Homeoffice' ), '--sd:.1s' );
	$o .= meit_sz_g( 's3 sz-pop', '<circle class="sz-lock" cx="152" cy="264" r="11"/>' . meit_sz_ico( 'lock', 146, 258, 12 ), '--sd:.4s' );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_pill( 74, 296, 'VPN verschlüsselt', 'sz-pill--acc' ), '--sd:.5s' );

	// Schritt 4: jedes Gerät geschützt.
	foreach ( array( 56, 139, 222 ) as $i => $y ) {
		$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( 402, $y ), '--sd:' . ( $i * 0.12 ) . 's' );
	}
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 340, 12, 'Geräte geschützt', 'sz-pill--ok', 'shield' ), '--sd:.4s' );
	return $o;
}

/* ---------- Cloud Backup & Disaster Recovery ---------- */

function meit_sz_art_backup() {
	$o  = meit_sz_g( 'h1', meit_sz_box( 20, 118, 112, 98, 'server', 'Original', 'Kopie 1' ) );
	$o .= meit_sz_g( 'sz-pop', meit_sz_pill( 20, 26, 'automatisch', 'sz-pill--acc', 'refresh', true ) );
	$o .= meit_sz_g( 'sz-pop', meit_sz_pill( 20, 54, 'verschlüsselt', '', 'lock', true ), '--sd:.15s' );

	// Schritt 2: Kopie vor Ort.
	$o .= meit_sz_g( 's2', meit_sz_wire( 'M132 140H210V122' ) . meit_sz_pkt( 132, 140, 70, 0, 0, '', 1.8 ) . meit_sz_pkt( 132, 140, 70, 0, 0.9, '', 1.8 ) );
	$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_box( 154, 24, 112, 98, 'hard-drive', 'Vor Ort', 'Kopie 2' ), '--sd:.15s' );

	// Schritt 3: Kopie außer Haus.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M266 73H344V118' ) . meit_sz_pkt( 266, 73, 72, 0, 0, '', 1.8 ) . meit_sz_pkt( 266, 73, 72, 0, 0.9, '', 1.8 ) );
	$o .= meit_sz_g( 's3 sz-pop h3', meit_sz_box( 288, 118, 112, 98, 'cloud', 'Rechenzentrum', 'Kopie 3' ), '--sd:.15s' );
	foreach ( array( '3 Kopien', '2 Medien', '1 außer Haus' ) as $i => $t ) {
		$o .= meit_sz_g( 's3 sz-pop', meit_sz_pill( 210, 156 + $i * 28, $t, 0 === $i ? 'sz-pill--acc' : '' ), '--sd:' . ( 0.4 + $i * 0.15 ) . 's' );
	}

	// Schritt 4: Rücksicherung im Test.
	$o .= meit_sz_g( 's4', meit_sz_wire( 'M344 216V262H76V216', true, 'sz-wire--ok' ) . meit_sz_pkt( 344, 262, -268, 0, 0, 'sz-pkt--ok', 2.6 ) . meit_sz_pkt( 344, 262, -268, 0, 1.3, 'sz-pkt--ok', 2.6 ) );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 210, 251, 'Wiederherstellung getestet', 'sz-pill--ok', 'check' ), '--sd:.5s' );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( 128, 122 ), '--sd:.8s' );
	return $o;
}

/* ---------- VoIP & Video ---------- */

function meit_sz_art_voip() {
	$o   = meit_sz_g( '', meit_sz_wire( 'M110 158H150' ) . meit_sz_pkt( 110, 158, 40, 0, 0, '', 1.4 ) . meit_sz_pkt( 110, 158, 40, 0, 0.7, '', 1.4 ) );
	$o  .= meit_sz_g( 'h1', meit_sz_node( 14, 134, 96, 48, 'phone', 'Anruf' ) );
	$o  .= meit_sz_g( 'o1', meit_sz_ring( 36, 158, 14, 0, '', 1.5 ) . meit_sz_ring( 36, 158, 14, 0.8, '', 1.5 ) );
	$o  .= meit_sz_g( '', meit_sz_box( 150, 110, 120, 96, 'headset', 'Telefonanlage', 'ohne Hardware' ) );

	// Schritt 2: es klingelt überall.
	$ends = array( array( 40, 'phone', 'Telefon' ), array( 134, 'monitor', 'Softphone' ), array( 228, 'phone-callback', 'Handy-App' ) );
	$o   .= meit_sz_g( 's2', meit_sz_wire( 'M270 158H279V64H288' ) . meit_sz_wire( 'M270 158H288' ) . meit_sz_wire( 'M270 158H279V252H288' ) );
	foreach ( $ends as $i => $e ) {
		$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_node( 288, $e[0], 122, 48, $e[1], $e[2] ), '--sd:' . ( 0.2 + $i * 0.15 ) . 's' );
		$o .= meit_sz_g( 'o2', meit_sz_ring( 310, $e[0] + 24, 14, $i * 0.3, '', 1.5 ) );
	}

	// Schritt 3: Video.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M210 206V226' ) );
	$vid  = '<g transform="translate(120 226)"><rect class="sz-card" width="150" height="74" rx="12"/><rect class="sz-tile" x="8" y="8" width="28" height="28" rx="8"/>' . meit_sz_ico( 'users', 13, 13, 18 ) . meit_sz_t( 44, 27, 'Teams & Video' );
	foreach ( array( 12, 56, 100 ) as $k => $x ) {
		$vid .= '<rect class="sz-cam" x="' . $x . '" y="44" width="38" height="22" rx="5"/><circle class="sz-cam-head" cx="' . ( $x + 19 ) . '" cy="52" r="4"/><path class="sz-cam-body" d="M' . ( $x + 11 ) . ' 66a8 6 0 0 1 16 0"/>';
	}
	$vid .= '</g>';
	$o   .= meit_sz_g( 's3 sz-pop h3', $vid, '--sd:.15s' );

	// Schritt 4: verschlüsselt.
	foreach ( array( array( 279, 111 ), array( 279, 158 ), array( 279, 205 ) ) as $i => $p ) {
		$o .= meit_sz_g( 's4 sz-pop', '<circle class="sz-lock" cx="' . $p[0] . '" cy="' . $p[1] . '" r="10"/>' . meit_sz_ico( 'lock', $p[0] - 6, $p[1] - 6, 12 ), '--sd:' . ( $i * 0.12 ) . 's' );
	}
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 210, 82, 'verschlüsselt', 'sz-pill--ok', 'lock' ), '--sd:.4s' );
	return $o;
}

/* ---------- Drucker & Plotter ---------- */

function meit_sz_art_drucker() {
	// Schritt 1: welches Gerät?
	$opts = array( array( 14, 'A4', 100 ), array( 126, 'A3', 100 ), array( 238, 'Großformat', 168 ) );
	$o    = '';
	foreach ( $opts as $i => $p ) {
		$o .= meit_sz_g( 'u2 sz-pop', meit_sz_node( $p[0], 24, $p[2], 44, 'printer', $p[1] ), '--sd:' . ( $i * 0.1 ) . 's' );
	}
	$o .= meit_sz_g( 'u2 sz-pop', meit_sz_ok( 402, 26 ), '--sd:.5s' );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_pill( 210, 40, 'im Netzwerk eingebunden', 'sz-pill--acc', 'network' ), '--sd:.5s' );

	// Der Plotter.
	$pl  = '<path class="sz-leg" d="M128 174V272M292 174V272M112 272H144M276 272H308"/>';
	$pl .= '<rect class="sz-roll" x="118" y="104" width="184" height="16" rx="8"/>';
	$pl .= '<rect class="sz-card sz-dev" x="100" y="116" width="220" height="58" rx="14"/>';
	$pl .= '<rect class="sz-panel" x="282" y="130" width="24" height="10" rx="3"/><circle class="sz-led" cx="288" cy="152" r="3"/>';
	$pl .= '<path class="sz-slot" d="M120 166H300"/>';
	$pl .= meit_sz_ico( 'printer', 114, 128, 18 ) . meit_sz_t( 140, 142, 'Plotter' );
	$o  .= meit_sz_g( 'h1 h4', $pl );

	// Schritt 2: Arbeitsplätze.
	$o .= meit_sz_g( 's2', meit_sz_wire( 'M62 236V146H100' ) . meit_sz_wire( 'M368 236V146H320' ) . meit_sz_pkt( 62, 236, 0, -90, 0, '', 2 ) . meit_sz_pkt( 368, 236, 0, -90, 1, '', 2 ) );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_node( 14, 236, 96, 44, 'laptop', 'Büro' ), '--sd:.15s' );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_node( 322, 236, 86, 44, 'monitor', 'PC' ), '--sd:.3s' );

	// Schritt 3: der Plan kommt heraus.
	$paper  = '<rect class="sz-paper-bg" x="126" y="168" width="168" height="96" rx="3"/>';
	$paper .= '<g style="--sd:.7s"><path class="sz-plan" d="M142 182H278V250H142Z M196 182V212 M196 226V250 M232 212H278 M142 226H176" pathLength="1"/>';
	$paper .= '<path class="sz-plan sz-plan--acc" d="M210 196h12v12h-12z M250 228h16" pathLength="1"/></g>';
	$o     .= meit_sz_g( 's3 sz-paper', $paper );
	$o     .= meit_sz_g( 'o3', '<rect class="sz-carriage" x="124" y="162" width="18" height="8" rx="2"/>' );

	// Schritt 4: Wartung.
	$o .= meit_sz_g( 's4 sz-pop', '<circle class="sz-svc" cx="320" cy="110" r="16"/>' . meit_sz_ico( 'tool', 311, 101, 18, 'sz-ico--inv' ), '--sd:.1s' );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 210, 288, 'Wartung & Reparatur', 'sz-pill--ok', 'check' ), '--sd:.35s' );
	return $o;
}

/* ---------- Hardware-Verkauf ---------- */

function meit_sz_art_hardware() {
	// Auswahl-Karte.
	$sel = '<g transform="translate(14 40)"><rect class="sz-card" width="118" height="120" rx="14"/>' . meit_sz_t( 14, 26, 'Auswahl nach' );
	foreach ( array( 'Einsatz', 'Qualität', 'Ersatzteile' ) as $i => $t ) {
		$y    = 50 + $i * 24;
		$sel .= meit_sz_ok( 22, $y, 7 ) . meit_sz_t( 36, $y + 4, $t, 'sz-sub sz-sub--ink' );
	}
	$sel .= '</g>';
	$o    = meit_sz_g( 'h1 sz-pop', $sel );

	// Das neue Gerät.
	$lap  = '<rect class="sz-card sz-dev" x="160" y="40" width="170" height="112" rx="10"/><rect class="sz-screen" x="170" y="50" width="150" height="92" rx="4"/>';
	$lap .= '<path class="sz-card sz-dev" d="M144 152H346L334 166H156Z"/>';
	$o   .= meit_sz_g( 'h2', $lap );
	$o   .= meit_sz_g( 'u2', meit_sz_ico( 'power', 233, 84, 24, 'sz-ico--muted' ) );
	foreach ( array( 'Updates', 'Programme', 'Netzwerk', 'Backup' ) as $i => $t ) {
		$y  = 68 + $i * 19;
		$o .= meit_sz_g( 's2 u4 sz-pop', meit_sz_ok( 188, $y - 4, 6 ) . meit_sz_t( 200, $y, $t, 'sz-sub sz-sub--ink' ), '--sd:' . ( 0.2 + $i * 0.3 ) . 's' );
	}

	// Schritt 3: altes Gerät, Daten ziehen um.
	$old  = '<rect class="sz-card sz-dev sz-old" x="36" y="208" width="88" height="58" rx="8"/><rect class="sz-screen sz-old" x="42" y="214" width="76" height="46" rx="3"/><path class="sz-card sz-dev sz-old" d="M26 266H134L128 274H32Z"/>';
	$old .= meit_sz_t( 80, 242, 'alt', 'sz-sub', 'middle' );
	$o   .= meit_sz_g( 's3 u4 sz-pop', $old );
	$o   .= meit_sz_g( 's3 u4', meit_sz_wire( 'M134 240H245V166' ) . meit_sz_pkt( 134, 240, 111, 0, 0, '', 1.8 ) . meit_sz_pkt( 134, 240, 111, 0, 0.9, '', 1.8 ) );
	$o   .= meit_sz_g( 's3 u4 sz-pop', meit_sz_pill( 196, 284, 'Daten & Einstellungen', 'sz-pill--acc' ), '--sd:.4s' );

	// Schritt 4: bereit.
	$o .= meit_sz_g( 's4 sz-pop', '<circle class="sz-okbig" cx="245" cy="86" r="20"/><path class="sz-okbig-tick" d="M236 86l6 6 11-12"/>' . meit_sz_t( 245, 128, 'Bereit', 'sz-label', 'middle' ) );
	$o .= meit_sz_g( 's4 sz-pop h4', meit_sz_node( 214, 214, 164, 48, 'headset', 'Ansprechpartner' ), '--sd:.3s' );
	return $o;
}

/* ---------- IT-Risikoanalyse ---------- */

function meit_sz_art_risiko() {
	$areas = array(
		array( 'cloud', 'Microsoft 365', 'ok' ),
		array( 'shield', 'Firewall & Netz', 'warn' ),
		array( 'backup', 'Backup & Server', 'bad' ),
		array( 'mail', 'E-Mail-Schutz', 'warn' ),
	);
	$o = '';
	foreach ( $areas as $i => $a ) {
		$y  = 24 + $i * 56;
		$o .= meit_sz_g( 'h1', meit_sz_node( 14, $y, 176, 46, $a[0], $a[1] ) );
		$o .= meit_sz_g( 's2 sz-pop', '<circle class="sz-dot sz-dot--' . $a[2] . '" cx="176" cy="' . ( $y + 23 ) . '" r="6"/>', '--sd:' . ( 0.15 + $i * 0.15 ) . 's' );
	}
	// Schritt 1: Prüf-Lupe wandert über die Bereiche.
	$o .= meit_sz_g( 'o1', '<g class="sz-scan"><rect class="sz-scanline" x="10" y="20" width="184" height="54" rx="14"/></g>' );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_pill( 14, 252, 'Beispiel', 'sz-pill--muted', '', true ), '--sd:.8s' );
	$o .= meit_sz_g( 's2 sz-pop', '<circle class="sz-dot sz-dot--ok" cx="20" cy="292" r="4"/>' . meit_sz_t( 28, 296, 'passt', 'sz-sub' ) . '<circle class="sz-dot sz-dot--warn" cx="72" cy="292" r="4"/>' . meit_sz_t( 80, 296, 'prüfen', 'sz-sub' ) . '<circle class="sz-dot sz-dot--bad" cx="136" cy="292" r="4"/>' . meit_sz_t( 144, 296, 'dringend', 'sz-sub' ), '--sd:.9s' );

	// Schritt 3: Reihenfolge.
	$pr = '<g transform="translate(204 24)"><rect class="sz-card" width="202" height="152" rx="14"/>' . meit_sz_t( 16, 28, 'Reihenfolge' ) . '</g>';
	$o .= meit_sz_g( 's3 sz-pop h3', $pr );
	$rows = array( array( 'zuerst', 'bad', 112 ), array( 'bald', 'warn', 84 ), array( 'später', 'ok', 56 ) );
	foreach ( $rows as $i => $r ) {
		$y  = 24 + 62 + $i * 32;
		$row  = '<circle class="sz-num" cx="230" cy="' . $y . '" r="10"/>' . meit_sz_t( 230, $y + 4, (string) ( $i + 1 ), 'sz-num-t', 'middle' );
		$row .= meit_sz_t( 248, $y + 4, $r[0], 'sz-sub sz-sub--ink' );
		$row .= '<rect class="sz-track" x="296" y="' . ( $y - 4 ) . '" width="96" height="8" rx="4"/><rect class="sz-fill sz-fill--' . $r[1] . '" x="296" y="' . ( $y - 4 ) . '" width="' . ( $r[2] * 96 / 112 ) . '" height="8" rx="4"/>';
		$o   .= meit_sz_g( 's3 sz-pop', $row, '--sd:' . ( 0.3 + $i * 0.15 ) . 's' );
	}

	// Schritt 4: Empfehlung im Gespräch.
	$rec  = '<g transform="translate(204 192)"><rect class="sz-card" width="202" height="98" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( 'file-check', 15, 15, 18 ) . meit_sz_t( 46, 24, 'Empfehlung' ) . meit_sz_t( 46, 38, 'persönlich besprochen', 'sz-sub' );
	$rec .= '<rect class="sz-skel" x="12" y="56" width="150" height="7" rx="3.5"/><rect class="sz-skel" x="12" y="72" width="120" height="7" rx="3.5"/>' . meit_sz_ico( 'user', 172, 60, 18 ) . '</g>';
	$o   .= meit_sz_g( 's4 sz-pop h4', $rec );
	$o   .= meit_sz_g( 's4', meit_sz_wire( 'M305 176V192' ) );
	return $o;
}

/* ---------- Neugründer ---------- */

function meit_sz_art_gruender() {
	$o      = '<path class="sz-ground" d="M40 300H380"/>';
	$blocks = array(
		array( 244, 'mail', 'Domain & E-Mail', 'Ihre eigene Adresse', 'h1' ),
		array( 186, 'laptop', 'Geräte', 'Laptop, Drucker, Router', 's2 h2' ),
		array( 128, 'cloud', 'Software & Cloud', 'z. B. Microsoft 365', 's3 h3' ),
		array( 70, 'shield', 'Backup & Schutz', 'lokal oder Cloud', 's4 h4' ),
	);
	foreach ( $blocks as $b ) {
		$o .= meit_sz_g( $b[4] . ' sz-drop', meit_sz_node( 60, $b[0], 220, 52, $b[1], $b[2], $b[3] ) );
	}
	$o .= meit_sz_g( '', meit_sz_node( 296, 248, 112, 52, 'headset', 'Support', 'beim Start' ) );
	$o .= meit_sz_g( 's4 sz-pop', '<g class="sz-float"><circle class="sz-rocket" cx="352" cy="118" r="30"/>' . meit_sz_ico( 'rocket', 338, 104, 28, 'sz-ico--inv' ) . '</g>' . meit_sz_pill( 352, 164, 'startklar', 'sz-pill--ok', 'check' ), '--sd:.5s' );
	return $o;
}

/* ---------- PC- & Laptop-Service ---------- */

function meit_sz_art_pc() {
	$lap  = '<rect class="sz-card sz-dev" x="120" y="28" width="180" height="124" rx="12"/><rect class="sz-screen" x="130" y="38" width="160" height="104" rx="5"/>';
	$lap .= '<path class="sz-card sz-dev" d="M104 152H316L304 166H116Z"/>';
	$o    = meit_sz_g( '', $lap );
	foreach ( array( array( 14, 'tool', 'Werkstatt', 118 ), array( 144, 'home', 'Bei Ihnen', 112 ), array( 268, 'monitor', 'Fernwartung', 138 ) ) as $p ) {
		$o .= meit_sz_g( 'h1', meit_sz_node( $p[0], 236, $p[3], 46, $p[1], $p[2] ) );
	}
	// Schritt 1: Fehlersuche.
	$bugs = '';
	foreach ( array( array( 150, 56 ), array( 248, 70 ), array( 196, 104 ) ) as $b ) {
		$bugs .= meit_sz_ico( 'bug', $b[0], $b[1], 18, 'sz-ico--bad' );
	}
	$o .= meit_sz_g( 'u2', $bugs );
	$o .= meit_sz_g( 'o1', '<g class="sz-scan2"><circle class="sz-lens" cx="168" cy="70" r="15"/><path class="sz-lens-h" d="M179 81l9 9"/></g>' );
	$o .= meit_sz_g( 'o1', meit_sz_t( 210, 136, 'Diagnose läuft', 'sz-sub', 'middle' ) );
	// Schritt 2: Reparatur.
	$o .= meit_sz_g( 'o2 sz-pop', meit_sz_t( 210, 80, 'Viren entfernt', 'sz-label', 'middle' ) . '<rect class="sz-track" x="150" y="94" width="120" height="8" rx="4"/><rect class="sz-fill sz-fill--grow" x="150" y="94" width="120" height="8" rx="4"/>' );
	// Schritt 3: Aufrüsten.
	$o .= meit_sz_g( 'o3 sz-pop', meit_sz_t( 210, 76, 'schneller', 'sz-label', 'middle' ) . '<path class="sz-gauge" d="M180 120a30 30 0 0 1 60 0"/><path class="sz-gauge sz-gauge--on" d="M180 120a30 30 0 0 1 60 0" pathLength="1"/><path class="sz-needle" d="M210 120l18 -14"/>' );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_node( 320, 40, 88, 44, 'hard-drive', 'SSD' ), '--sd:.15s' );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_node( 320, 94, 88, 44, 'cpu', 'RAM' ), '--sd:.3s' );
	// Schritt 4: fertig.
	$o .= meit_sz_g( 's4 sz-pop', '<circle class="sz-okbig" cx="210" cy="78" r="20"/><path class="sz-okbig-tick" d="M201 78l6 6 11-12"/>' . meit_sz_t( 210, 122, 'Läuft wieder', 'sz-label', 'middle' ) );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_node( 12, 94, 96, 44, 'backup', 'Backup' ), '--sd:.3s' );
	return $o;
}

/* ---------- WLAN & Heimnetzwerk ---------- */

function meit_sz_art_wlan() {
	$o  = '<path class="sz-house" d="M40 120L210 36L380 120"/>';
	$o .= '<rect class="sz-house sz-house--body" x="58" y="114" width="304" height="186" rx="6"/>';
	$o .= '<path class="sz-house-line" d="M58 206H362M210 114V300"/>';
	// Router.
	$o .= meit_sz_g( 'o1', '<circle class="sz-cover" cx="116" cy="252" r="84"/>' );
	$o .= meit_sz_g( 'h1', meit_sz_chip( 96, 232, 'wifi', 40 ) . meit_sz_t( 116, 290, 'Router', 'sz-sub', 'middle' ) );
	$o .= meit_sz_g( 'o1 sz-pop', '<circle class="sz-hole" cx="286" cy="160" r="32"/>' . meit_sz_t( 286, 157, 'kein', 'sz-sub sz-sub--bad', 'middle' ) . meit_sz_t( 286, 170, 'Empfang', 'sz-sub sz-sub--bad', 'middle' ) );
	// Schritt 2: Mesh.
	$o .= meit_sz_g( 's2', meit_sz_wire( 'M136 252H266' ) . meit_sz_wire( 'M286 232V178' ) );
	$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_chip( 266, 138, 'wifi', 40 ), '--sd:.2s' );
	$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_chip( 266, 232, 'wifi', 40 ), '--sd:.35s' );
	$o .= meit_sz_g( 's2', meit_sz_ring( 286, 158, 20, 0 ) . meit_sz_ring( 286, 252, 20, 0.6 ) . meit_sz_ring( 116, 252, 20, 1.2 ) );
	$o .= meit_sz_g( 's2 sz-pop', meit_sz_t( 314, 162, 'Mesh', 'sz-sub' ), '--sd:.4s' );
	// Schritt 3: Geräte.
	$devs = array( array( 70, 140, 'printer', 'Drucker' ), array( 146, 140, 'home', 'Smart Home' ), array( 318, 232, 'monitor', 'TV' ), array( 158, 232, 'hard-drive', 'NAS' ) );
	foreach ( $devs as $i => $d ) {
		$o .= meit_sz_g( 's3 sz-pop', meit_sz_chip( $d[0], $d[1], $d[2], 34 ) . meit_sz_t( $d[0] + 17, $d[1] + 50, $d[3], 'sz-sub', 'middle' ), '--sd:' . ( $i * 0.12 ) . 's' );
	}
	// Schritt 4: überall stabil.
	foreach ( array( array( 196, 128 ), array( 348, 128 ), array( 196, 220 ), array( 348, 220 ) ) as $i => $p ) {
		$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( $p[0], $p[1] ), '--sd:' . ( $i * 0.1 ) . 's' );
	}
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 210, 4, 'stabil in jedem Zimmer', 'sz-pill--ok', 'wifi' ), '--sd:.4s' );
	return $o;
}

/* ---------- Backup privat ---------- */

function meit_sz_art_backup_privat() {
	$lap  = '<rect class="sz-card sz-dev" x="24" y="60" width="180" height="116" rx="10"/><rect class="sz-screen" x="34" y="70" width="160" height="96" rx="4"/>';
	$lap .= '<path class="sz-card sz-dev" d="M8 176H220L208 190H20Z"/>';
	$o    = meit_sz_g( 'h1', $lap );
	for ( $r = 0; $r < 2; $r++ ) {
		for ( $c = 0; $c < 3; $c++ ) {
			$x  = 44 + $c * 49;
			$y  = 80 + $r * 42;
			$ph = '<rect class="sz-photo" x="' . $x . '" y="' . $y . '" width="42" height="34" rx="4"/><path class="sz-photo-m" d="M' . ( $x + 4 ) . ' ' . ( $y + 30 ) . 'l11-12 8 8 6-5 9 9z"/><circle class="sz-photo-s" cx="' . ( $x + 31 ) . '" cy="' . ( $y + 9 ) . '" r="4"/>';
			$o .= meit_sz_g( 'sz-pop', $ph, '--sd:' . ( ( $r * 3 + $c ) * 0.08 ) . 's' );
		}
	}
	// Schritt 2: Festplatte/NAS.
	$o .= meit_sz_g( 's2', meit_sz_wire( 'M216 183H240V242H268' ) . '<rect class="sz-pkt sz-pkt--photo" x="236" y="183" width="9" height="7" rx="1.5" style="--dx:0px;--dy:56px;--d:0s;--t:1.8s"/><rect class="sz-pkt sz-pkt--photo" x="236" y="183" width="9" height="7" rx="1.5" style="--dx:0px;--dy:56px;--d:.9s;--t:1.8s"/>' );
	$o .= meit_sz_g( 's2 sz-pop h2', meit_sz_node( 268, 214, 138, 60, 'hard-drive', 'Festplatte', 'oder NAS' ), '--sd:.15s' );
	// Schritt 3: Cloud, getrennt.
	$o .= meit_sz_g( 's3', meit_sz_wire( 'M204 118H240V72H268' ) . '<rect class="sz-pkt sz-pkt--photo" x="236" y="114" width="9" height="7" rx="1.5" style="--dx:0px;--dy:-44px;--d:0s;--t:1.8s"/><rect class="sz-pkt sz-pkt--photo" x="236" y="114" width="9" height="7" rx="1.5" style="--dx:0px;--dy:-44px;--d:.9s;--t:1.8s"/>' );
	$o .= meit_sz_g( 's3 sz-pop h3', meit_sz_node( 268, 42, 138, 60, 'cloud', 'Cloud', 'zweite Kopie' ), '--sd:.15s' );
	$o .= meit_sz_g( 's3 sz-pop', meit_sz_pill( 337, 128, 'getrennt gesichert', 'sz-pill--acc', 'lock' ), '--sd:.4s' );
	// Schritt 4: zurückholen.
	$o .= meit_sz_g( 's4', meit_sz_pkt( 240, 240, 0, -56, 0, 'sz-pkt--ok', 1.6 ) . meit_sz_pkt( 240, 240, 0, -56, 0.8, 'sz-pkt--ok', 1.6 ) );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_ok( 200, 64, 10 ), '--sd:.3s' );
	$o .= meit_sz_g( 's4 sz-pop', meit_sz_pill( 114, 214, 'Datei wieder da', 'sz-pill--ok', 'check' ), '--sd:.45s' );
	return $o;
}

/* ---------- Cyberversicherung ---------- */

function meit_sz_art_cyber() {
	// Links: der Fragebogen des Versicherers (Beispiel).
	$o  = '<g class="h1"><g transform="translate(14 14)"><rect class="sz-card" width="200" height="286" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( 'file-check', 15, 15, 18 ) . meit_sz_t( 46, 24, 'Fragebogen' ) . meit_sz_t( 46, 38, 'Versicherer · Beispiel', 'sz-sub' ) . '</g></g>';
	$rows = array(
		array( 'Zwei-Faktor', 'ok' ),
		array( 'Backup offline', 'ok' ),
		array( 'Updates', 'warn' ),
		array( 'EDR', 'bad' ),
		array( 'Notfallplan', 'bad' ),
	);
	foreach ( $rows as $i => $r ) {
		$y  = 88 + $i * 42;
		$o .= '<rect class="sz-cbox" x="28" y="' . ( $y - 7 ) . '" width="14" height="14" rx="4"/>' . meit_sz_t( 52, $y + 4, $r[0], 'sz-sub sz-sub--ink' );
		if ( $i < 4 ) {
			$o .= '<path class="sz-rule" d="M28 ' . ( $y + 21 ) . 'H200"/>';
		}
		// Schritt 2: Ampel je Frage; Schritt 3: offene Punkte werden grün.
		$o .= meit_sz_g( 's2 sz-pop', '<circle class="sz-dot sz-dot--' . $r[1] . '" cx="194" cy="' . $y . '" r="6"/>', '--sd:' . ( 0.15 + $i * 0.12 ) . 's' );
		if ( 'ok' === $r[1] ) {
			$o .= meit_sz_g( 's2 sz-pop', meit_sz_ok( 35, $y, 8 ), '--sd:' . ( 0.15 + $i * 0.12 ) . 's' );
		} else {
			$o .= meit_sz_g( 's3 sz-pop', '<circle class="sz-dot sz-dot--ok" cx="194" cy="' . $y . '" r="6"/>' . meit_sz_ok( 35, $y, 8 ), '--sd:' . ( 0.5 + ( $i - 2 ) * 0.25 ) . 's' );
		}
	}
	// Schritt 1: Blick wandert über die Fragen, rechts typische Fragen.
	$o .= meit_sz_g( 'o1', '<g class="sz-scan"><rect class="sz-scanline" x="20" y="70" width="188" height="36" rx="10"/></g>' );
	$qs = array( 'Zwei-Faktor aktiv?', 'Backup offline?', 'EDR auf allen Geräten?', 'Notfallplan?' );
	foreach ( $qs as $i => $q ) {
		$o .= meit_sz_g( 'o1 sz-pop', meit_sz_pill( 316, 52 + $i * 54, $q, 'sz-pill--a' ), '--sd:' . ( 0.2 + $i * 0.2 ) . 's' );
	}

	// Schritt 2: offene Punkte – ab Schritt 3 erledigt.
	$c1  = '<g transform="translate(224 14)"><rect class="sz-card" width="184" height="74" rx="14"/>';
	$c1 .= '<g class="u3"><rect class="sz-tile sz-tile--bad" x="10" y="23" width="28" height="28" rx="8"/>' . meit_sz_ico( 'alert', 15, 28, 18, 'sz-ico--bad' ) . meit_sz_t( 46, 35, '3 Punkte offen' ) . meit_sz_t( 46, 50, 'vor dem Antrag klären', 'sz-sub' ) . '</g>';
	$c1 .= '<g class="s3 sz-pop">' . meit_sz_ok( 24, 37, 14 ) . meit_sz_t( 46, 35, 'Alles erfüllt' ) . meit_sz_t( 46, 50, 'mit „Ja“ beantwortbar', 'sz-sub' ) . '</g></g>';
	$o  .= meit_sz_g( 's2 sz-pop h2', $c1, '--sd:.7s' );

	// Schritt 3: ME-IT richtet ein.
	$c2   = '<g transform="translate(224 100)"><rect class="sz-card" width="184" height="108" rx="14"/><rect class="sz-tile" x="10" y="10" width="28" height="28" rx="8"/>' . meit_sz_ico( 'tool', 15, 15, 18 ) . meit_sz_t( 46, 29, 'ME-IT richtet ein' );
	$fix  = array( 'Updates', 'EDR', 'Notfallplan' );
	foreach ( $fix as $i => $f ) {
		$y   = 60 + $i * 17;
		$c2 .= meit_sz_t( 14, $y + 4, $f, 'sz-sub sz-sub--ink' ) . '<rect class="sz-track" x="96" y="' . ( $y - 3 ) . '" width="74" height="7" rx="3.5"/><rect class="sz-fill sz-fill--grow" x="96" y="' . ( $y - 3 ) . '" width="74" height="7" rx="3.5" style="animation-delay:' . ( 0.2 + $i * 0.3 ) . 's"/>';
	}
	$c2 .= '</g>';
	$o  .= meit_sz_g( 's3 sz-pop h3', $c2 );
	$o  .= meit_sz_g( 's3', meit_sz_wire( 'M316 88V100' ) );

	// Schritt 4: ehrlich beantwortet und belegbar.
	$c3  = '<g transform="translate(224 220)"><rect class="sz-card" width="184" height="80" rx="14"/><rect class="sz-tile" x="10" y="26" width="28" height="28" rx="8"/>' . meit_sz_ico( 'shield', 15, 31, 18 ) . meit_sz_t( 46, 37, 'Wahrheitsgemäß' ) . meit_sz_t( 46, 52, 'und belegbar', 'sz-sub' ) . '</g>';
	$o  .= meit_sz_g( 's4 sz-pop h4', $c3 );
	$o  .= meit_sz_g( 's4', meit_sz_wire( 'M316 208V220' ) . meit_sz_ring( 384, 240, 10, 0.4, 'sz-ring--ok', 1.8 ) );
	return $o;
}

/* ---------- Videoüberwachung ---------- */

function meit_sz_art_video() {
	$o  = '<path class="sz-ground" d="M14 270H406"/>';
	$o .= '<rect class="sz-street" x="300" y="228" width="106" height="42" rx="6"/>' . meit_sz_t( 353, 247, 'Straße', 'sz-sub', 'middle' ) . meit_sz_t( 353, 262, 'nicht filmen', 'sz-sub sz-sub--bad', 'middle' );
	$o .= '<path class="sz-fence" d="M292 222V270"/>';
	$o .= '<path class="sz-house" d="M24 130L112 66L200 130"/><rect class="sz-house sz-house--body" x="36" y="124" width="152" height="146" rx="4"/>';
	$o .= '<rect class="sz-window" x="54" y="146" width="30" height="26" rx="3"/><rect class="sz-window" x="140" y="146" width="30" height="26" rx="3"/><rect class="sz-door" x="96" y="206" width="32" height="64" rx="3"/>';
	// Schritt 1: geplanter Bildbereich, nur eigener Grund.
	$o .= meit_sz_g( 'o1', '<path class="sz-ghost" d="M204 150L286 214V268H222Z"/>' );
	$o .= meit_sz_g( 'o1 sz-pop', meit_sz_pill( 246, 286, 'nur eigener Grund', 'sz-pill--acc' ), '--sd:.2s' );
	// Schritt 2: Kamera und Bildbereich.
	$o .= meit_sz_g( 's2', '<path class="sz-cone" d="M204 150L286 214V268H222Z"/>' );
	$o .= meit_sz_g( 's2 sz-pop h2', '<circle class="sz-cam-mount" cx="198" cy="144" r="14"/>' . meit_sz_ico( 'camera', 190, 136, 16 ), '--sd:.1s' );
	// Schritt 3: Live-Bild am Handy.
	$o .= meit_sz_g( 's3', '<path class="sz-flow sz-flow--on" d="M214 140C258 140 296 128 330 112"/>' );
	$ph  = '<rect class="sz-card sz-dev" x="330" y="24" width="76" height="140" rx="14"/><rect class="sz-screen" x="336" y="36" width="64" height="104" rx="6"/>';
	$ph .= '<path class="sz-mini" d="M346 100L368 84L390 100M350 98V122H386V98"/><rect class="sz-mini-door" x="363" y="110" width="10" height="12" rx="1"/>';
	$ph .= '<g class="sz-live"><rect x="340" y="41" width="50" height="16" rx="8"/><circle cx="348" cy="49" r="3"/><text x="354" y="53.2">LIVE</text></g><rect class="sz-skel" x="356" y="150" width="24" height="4" rx="2"/>';
	$o  .= meit_sz_g( 's3 sz-pop h3', $ph, '--sd:.15s' );
	// Schritt 4: Aufzeichnung.
	$o .= meit_sz_g( 's4 sz-pop h4', meit_sz_node( 214, 20, 104, 40, 'hard-drive', 'lokal' ), '--sd:.1s' );
	$o .= meit_sz_g( 's4 sz-pop h4', meit_sz_node( 214, 68, 104, 40, 'cloud', 'Cloud' ), '--sd:.25s' );
	$o .= meit_sz_g( 's4 sz-pop', '<circle class="sz-rec" cx="226" cy="10" r="4"/>' . meit_sz_t( 234, 14, 'Aufnahme', 'sz-sub sz-sub--ink' ), '--sd:.4s' );
	return $o;
}

/* ------------------------------------------------------------------ Block */

add_action(
	'init',
	function () {
		// meit-main gibt es nur auf der Website; im Editor kommen die Grundstile über add_editor_style.
		wp_register_style( 'meit-szene', MEIT_URI . '/assets/css/szene.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/szene.css' ) );
		wp_register_script( 'meit-szene', MEIT_URI . '/assets/js/szene.js', array(), meit_asset_version( 'assets/js/szene.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );

		register_block_type(
			'meit/szene',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-szene',
				'attributes'      => array(
					'scene'   => array(
						'type'    => 'string',
						'default' => 'netz',
					),
					'eyebrow' => array(
						'type'    => 'string',
						'default' => '',
					),
					'title'   => array(
						'type'    => 'string',
						'default' => '',
					),
					// Eigene Schritt-Texte: eine Zeile je Schritt, „Titel | Text“. Leer = Standardtexte der Szene.
					'steps'   => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_szene',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite eine Szene enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/szene', $post ) && ! meit_ist_leistung() ) {
			wp_enqueue_style( 'meit-szene' );
		}
	},
	30
);

/**
 * Block meit/szene.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_szene( $a ) {
	$a   = wp_parse_args(
		$a,
		array(
			'scene'   => 'netz',
			'eyebrow' => '',
			'title'   => '',
			'steps'   => '',
		)
	);
	$all = meit_szenen();
	$key = sanitize_key( $a['scene'] );
	if ( ! isset( $all[ $key ] ) || ! is_callable( $all[ $key ]['art'] ) ) {
		return '';
	}
	$s     = $all[ $key ];
	$steps = $s['steps'];

	// Eigene Texte je Zeile: „Titel | Text“ (fehlende Teile bleiben beim Standard).
	if ( '' !== trim( (string) $a['steps'] ) ) {
		$lines = preg_split( '/\r\n|\r|\n/', trim( (string) $a['steps'] ) );
		foreach ( $lines as $i => $line ) {
			if ( ! isset( $steps[ $i ] ) ) {
				break;
			}
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $parts[0] ) {
				$steps[ $i ][0] = $parts[0];
			}
			if ( isset( $parts[1] ) && '' !== $parts[1] ) {
				$steps[ $i ][1] = $parts[1];
			}
		}
	}
	$eyebrow = '' !== $a['eyebrow'] ? $a['eyebrow'] : $s['eyebrow'];
	$title   = '' !== $a['title'] ? $a['title'] : $s['title'];
	$n       = count( $steps );

	// Leistungsseiten zeigen die Schritte an einer Linie; die Grafik steht dort im Seitenkopf (inc/leistung.php).
	if ( meit_ist_leistung() ) {
		return meit_lp_ablauf( $key, $title, $steps, get_block_wrapper_attributes( array( 'class' => 'lp-ablauf' ) ) );
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-szene' );
		wp_enqueue_script( 'meit-szene' );
	}

	$class   = 'sz sz--' . $key;
	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $class ) ) : 'class="' . esc_attr( $class ) . '"';

	ob_start();
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-szene data-step="<?php echo (int) $n; ?>">
		<div class="sz__head">
			<?php if ( $eyebrow ) : ?>
				<p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
			<?php endif; ?>
			<?php if ( $title ) : ?>
				<h2 class="sz__title"><?php echo wp_kses( $title, array( 'em' => array(), 'br' => array() ) ); ?></h2>
			<?php endif; ?>
		</div>
		<div class="sz__stage">
			<svg class="sz__svg" viewBox="0 0 420 315" aria-hidden="true" focusable="false"><defs><filter id="meit-sz-sh" x="-20%" y="-20%" width="140%" height="170%"><feDropShadow dx="0" dy="5" stdDeviation="6" flood-color="#00505f" flood-opacity=".11"/></filter></defs><?php echo call_user_func( $s['art'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Grafik aus festen Bausteinen, Texte mit esc_html. ?></svg>
		</div>
		<ol class="sz__steps">
			<?php foreach ( $steps as $st ) : ?>
				<li class="sz__step">
					<h3 class="sz__name"><?php echo esc_html( $st[0] ); ?></h3>
					<p class="sz__text"><?php echo esc_html( $st[1] ); ?></p>
					<span class="sz__bar" aria-hidden="true"><i></i></span>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
	<?php
	return (string) ob_get_clean();
}
