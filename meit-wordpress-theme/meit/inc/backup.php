<?php
/**
 * Backup-Check: Wie gut ist die Datensicherung – und wie lange dauert die Wiederherstellung?
 *
 * Besucher haken an, wo ihre Sicherungen liegen, und beantworten bis zu fünf kurze Fragen (wie oft,
 * wie weit zurück, zuletzt getestet, wer merkt Fehler, Microsoft 365). Das Ergebnis prüft die 3-2-1-1-0-Regel,
 * spielt vier Ernstfälle durch (Defekt, Verschlüsselungstrojaner, Brand, spät bemerkter Fehler)
 * und rechnet aus, wie lange es dauert, die Daten zurückzuholen. Alles läuft im Browser –
 * es wird nichts übertragen oder gespeichert.
 *
 * Fakten: Exchange Online bewahrt gelöschte Elemente standardmäßig 14 Tage auf (einstellbar bis
 * 30 Tage); der Papierkorb von OneDrive und SharePoint hält Dateien 93 Tage. Art. 32 Abs. 1 DSGVO
 * nennt u. a. die Fähigkeit, Daten nach einem Zwischenfall rasch wiederherzustellen (lit. c), und
 * die regelmäßige Überprüfung der Maßnahmen (lit. d).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geschwindigkeiten für die Rechnung (Megabyte pro Sekunde, voll ausgelastet).
 * Filter `meit_backup_speeds` zum Anpassen.
 *
 * @return array
 */
function meit_backup_speeds() {
	return (array) apply_filters(
		'meit_backup_speeds',
		array(
			'lan'  => 125, // Netzwerk im Büro, 1 Gbit/s.
			'usb'  => 150, // USB-3-Festplatte, typisch.
			'tape' => 300, // Band-Laufwerk (LTO), typisch.
		)
	);
}

/**
 * Speicherorte, Fragen und Stufen des Checks.
 *
 * @return array
 */
function meit_backup_data() {
	$data = array(
		// media: Art des Speichers · off: außer Haus · air: offline oder unveränderbar · speed: lan|usb|tape|net · fetch: muss erst geholt werden.
		'locs'  => array(
			'usb'   => array(
				'name'  => __( 'USB-Festplatte, immer angesteckt', 'meit' ),
				'sub'   => __( 'am Server oder PC', 'meit' ),
				'short' => __( 'USB-Festplatte', 'meit' ),
				'icon'  => 'hard-drive',
				'media' => 'usb',
				'speed' => 'usb',
			),
			'swap'  => array(
				'name'  => __( 'Wechsel-Festplatten, nach der Sicherung abgesteckt', 'meit' ),
				'sub'   => __( 'werden im Büro aufbewahrt', 'meit' ),
				'short' => __( 'Wechsel-Festplatte', 'meit' ),
				'icon'  => 'unplug',
				'media' => 'usb',
				'air'   => true,
				'speed' => 'usb',
			),
			'away'  => array(
				'name'  => __( 'Festplatte außer Haus', 'meit' ),
				'sub'   => __( 'z. B. zu Hause oder im Bankschließfach', 'meit' ),
				'short' => __( 'Festplatte außer Haus', 'meit' ),
				'icon'  => 'home',
				'media' => 'usb',
				'off'   => true,
				'air'   => true,
				'speed' => 'usb',
				'fetch' => true,
			),
			'nas'   => array(
				'name'  => __( 'NAS oder Backup-Server im Büro', 'meit' ),
				'sub'   => __( 'im selben Netzwerk', 'meit' ),
				'short' => __( 'NAS im Büro', 'meit' ),
				'icon'  => 'server',
				'media' => 'nas',
				'speed' => 'lan',
			),
			'site2' => array(
				'name'  => __( 'Sicherung an einem zweiten Standort', 'meit' ),
				'sub'   => __( 'Filiale, Wohnung oder eigenes Rechenzentrum', 'meit' ),
				'short' => __( 'Zweiter Standort', 'meit' ),
				'icon'  => 'building',
				'media' => 'nas',
				'off'   => true,
				'speed' => 'net',
			),
			'cloud' => array(
				'name'  => __( 'Cloud-Backup', 'meit' ),
				'sub'   => __( 'Sicherung in ein Rechenzentrum', 'meit' ),
				'short' => __( 'Cloud-Backup', 'meit' ),
				'icon'  => 'cloud',
				'media' => 'cloud',
				'off'   => true,
				'speed' => 'net',
			),
			'immut' => array(
				'name'  => __( 'Cloud-Backup mit Löschschutz', 'meit' ),
				'sub'   => __( 'unveränderbar für eine festgelegte Zeit', 'meit' ),
				'short' => __( 'Cloud mit Löschschutz', 'meit' ),
				'icon'  => 'lock',
				'media' => 'cloud',
				'off'   => true,
				'air'   => true,
				'speed' => 'net',
			),
			'tape'  => array(
				'name'  => __( 'Bänder (LTO), außer Haus gelagert', 'meit' ),
				'sub'   => __( 'Band-Laufwerk am Server', 'meit' ),
				'short' => __( 'Band außer Haus', 'meit' ),
				'icon'  => 'archive',
				'media' => 'tape',
				'off'   => true,
				'air'   => true,
				'speed' => 'tape',
				'fetch' => true,
			),
		),
		// Kein Backup im eigentlichen Sinn – wird erklärt, aber nicht als Kopie gezählt.
		'extra' => array(
			'sync' => array(
				'name' => __( 'OneDrive, Dropbox oder Google Drive', 'meit' ),
				'sub'  => __( 'Ordner werden synchronisiert', 'meit' ),
				'icon' => 'refresh',
			),
			'raid' => array(
				'name' => __( 'Gespiegelte Festplatten (RAID)', 'meit' ),
				'sub'  => __( 'im Server oder NAS', 'meit' ),
				'icon' => 'layers',
			),
			'none' => array(
				'name' => __( 'Noch keine Sicherung oder ich weiß es nicht', 'meit' ),
				'sub'  => '',
				'icon' => 'alert',
			),
		),
		'qs'    => array(
			'f' => array(
				'label' => __( 'Wie oft wird gesichert?', 'meit' ),
				'opts'  => array(
					'multi'   => __( 'Mehrmals täglich', 'meit' ),
					'daily'   => __( 'Täglich', 'meit' ),
					'weekly'  => __( 'Wöchentlich', 'meit' ),
					'monthly' => __( 'Monatlich', 'meit' ),
					'manual'  => __( 'Unregelmäßig, von Hand', 'meit' ),
				),
			),
			'r' => array(
				'label' => __( 'Wie weit können Sie zurückgehen?', 'meit' ),
				'opts'  => array(
					'last'  => __( 'Nur die letzte Sicherung', 'meit' ),
					'week'  => __( 'Etwa eine Woche', 'meit' ),
					'month' => __( 'Etwa einen Monat', 'meit' ),
					'long'  => __( 'Drei Monate oder länger', 'meit' ),
					'unk'   => __( 'Weiß nicht', 'meit' ),
				),
			),
			't' => array(
				'label' => __( 'Wann wurde zuletzt testweise etwas zurückgeholt?', 'meit' ),
				'opts'  => array(
					'q'     => __( 'In den letzten 3 Monaten', 'meit' ),
					'y'     => __( 'Im letzten Jahr', 'meit' ),
					'old'   => __( 'Länger her', 'meit' ),
					'never' => __( 'Noch nie', 'meit' ),
					'unk'   => __( 'Weiß nicht', 'meit' ),
				),
			),
			'w' => array(
				'label' => __( 'Wer merkt, wenn eine Sicherung fehlschlägt?', 'meit' ),
				'opts'  => array(
					'yes'     => __( 'Es kommt eine Meldung, jemand kümmert sich', 'meit' ),
					'ignored' => __( 'Meldungen kommen, aber niemand schaut verlässlich hin', 'meit' ),
					'no'      => __( 'Niemand oder weiß nicht', 'meit' ),
				),
			),
			'm' => array(
				'label' => __( 'Nutzen Sie Microsoft 365 (Mails, OneDrive, SharePoint, Teams)?', 'meit' ),
				'opts'  => array(
					'backup'   => __( 'Ja, wird extra gesichert', 'meit' ),
					'nobackup' => __( 'Ja, nicht extra gesichert', 'meit' ),
					'unk'      => __( 'Ja, weiß nicht', 'meit' ),
					'no'       => __( 'Nutzen wir nicht', 'meit' ),
				),
			),
		),
		'sizes' => array( 50, 100, 250, 500, 1000, 2000, 5000, 10000, 20000 ),
		'nets'  => array( 10, 20, 50, 100, 150, 250, 500, 1000 ),
	);
	return (array) apply_filters( 'meit_backup_data', $data );
}

/**
 * Datenmenge als Text: „500 GB“, „2 TB“.
 *
 * @param float $gb Gigabyte.
 * @return string
 */
function meit_backup_size_label( $gb ) {
	$gb = (float) $gb;
	if ( $gb >= 1000 ) {
		$tb = $gb / 1000;
		return str_replace( '.', ',', (string) round( $tb, 1 ) ) . "\u{00A0}TB";
	}
	return (int) $gb . "\u{00A0}GB";
}

/**
 * Bandbreite als Text: „100 Mbit/s“, „1 Gbit/s“.
 *
 * @param float $mbit Megabit pro Sekunde.
 * @return string
 */
function meit_backup_net_label( $mbit ) {
	return $mbit >= 1000 ? str_replace( '.', ',', (string) round( $mbit / 1000, 1 ) ) . "\u{00A0}Gbit/s" : (int) $mbit . "\u{00A0}Mbit/s";
}

/**
 * Dauer als Text: „45 Min.“, „2 Std. 13 Min.“, „3 Tage 4 Std.“ – gleiche Regeln wie im Skript.
 *
 * @param float $sec Sekunden.
 * @return string
 */
function meit_backup_duration( $sec ) {
	// Erst auf ganze Minuten runden (mindestens eine), dann zerlegen: So wird überall gleich gerundet, und es heißt nie „60 Min.“.
	$sec = max( 1, (int) round( max( 0, (float) $sec ) / 60 ) ) * 60;
	if ( $sec < 3600 ) {
		/* translators: %d: Minuten */
		return sprintf( __( '%d Min.', 'meit' ), (int) ( $sec / 60 ) );
	}
	if ( $sec < 86400 ) {
		$h = (int) floor( $sec / 3600 );
		$m = (int) round( ( $sec - $h * 3600 ) / 60 );
		if ( 60 === $m ) {
			++$h;
			$m = 0;
		}
		/* translators: 1: Stunden, 2: Minuten */
		return $m ? sprintf( __( '%1$d Std. %2$d Min.', 'meit' ), $h, $m ) : sprintf( __( '%d Std.', 'meit' ), $h );
	}
	$d = (int) floor( $sec / 86400 );
	$h = (int) round( ( $sec - $d * 86400 ) / 3600 );
	if ( 24 === $h ) {
		++$d;
		$h = 0;
	}
	$days = sprintf( _n( '%d Tag', '%d Tage', $d, 'meit' ), $d );
	/* translators: 1: Tage, 2: Stunden */
	return $h ? sprintf( __( '%1$s %2$d Std.', 'meit' ), $days, $h ) : $days;
}

/**
 * Übertragungszeit in Sekunden.
 *
 * @param float $gb   Datenmenge in Gigabyte (dezimal, wie auf der Festplatte angegeben).
 * @param float $mbps Megabyte pro Sekunde.
 * @return float
 */
function meit_backup_seconds( $gb, $mbps ) {
	return $mbps > 0 ? ( (float) $gb * 1000 ) / (float) $mbps : 0;
}

/**
 * Ausgabe des Blocks „Backup-Check“.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_backup( $a ) {
	$a = wp_parse_args(
		(array) $a,
		array(
			'title' => 'Wären Ihre Daten morgen wieder da?',
			'intro' => 'Haken Sie an, wo Ihre Sicherungen liegen, und beantworten Sie ein paar kurze Fragen. Sie sehen sofort, welche Ernstfälle Ihre Datensicherung übersteht und wie lange das Zurückholen dauert.',
			'level' => 2,
			'm365'  => true,
			'table' => true,
			'cta'   => true,
		)
	);
	$tag    = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$sub    = 'h3' === $tag ? 'h4' : 'h3';
	$uid    = wp_unique_id( 'meitbk-' );
	$data   = meit_backup_data();
	$speeds = meit_backup_speeds();

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-backup' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}
	if ( ! $a['m365'] ) {
		unset( $data['qs']['m'] );
	}

	// Weiterführende Seiten (nur, wenn es sie gibt und nicht die aktuelle Seite ist).
	$links = array();
	foreach ( array( 'cloud-backup-disaster-recovery', 'windows-server-office-365', 'it-notfall' ) as $slug ) {
		$p = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $slug ) : null;
		if ( $p && (int) $p->ID !== (int) get_the_ID() ) {
			$links[ $slug ] = get_permalink( $p );
		}
	}
	$contact = '';
	if ( $a['cta'] && function_exists( 'meit_page_by_slug' ) ) {
		$cp = meit_page_by_slug( 'contact' );
		if ( $cp ) {
			$contact = add_query_arg( 'thema', 'backup', get_permalink( $cp ) ) . '#anfrage';
		}
	}

	$size_i = 3; // 500 GB.
	$net_i  = 3; // 100 Mbit/s.

	$txt = array(
		'rules'     => array(
			// Weiche Trennstellen (U+00AD): sichtbar nur, wenn das Kästchen zu schmal ist (320-px-Handy, große Schrift).
			'copies' => array( '3', __( "Ko\u{00AD}pi\u{00AD}en", 'meit' ) ),
			'media'  => array( '2', __( "Spei\u{00AD}cher", 'meit' ) ),
			'off'    => array( '1', __( 'außer Haus', 'meit' ) ),
			'air'    => array( '1', __( "off\u{00AD}line", 'meit' ) ),
			'zero'   => array( '0', __( "Feh\u{00AD}ler", 'meit' ) ),
		),
		'ruleText'  => array(
			/* translators: %d: Anzahl Sicherungen */
			'copiesOk'  => __( 'Original und %d Sicherungen', 'meit' ),
			'copies1'   => __( 'Original und nur 1 Sicherung', 'meit' ),
			'copies0'   => __( 'Nur das Original', 'meit' ),
			/* translators: %d: Anzahl */
			'mediaOk'   => __( '%d verschiedene Speicherarten', 'meit' ),
			'media1'    => __( 'Alles auf einer Speicherart', 'meit' ),
			'offOk'     => __( 'Eine Kopie liegt außer Haus', 'meit' ),
			'offBad'    => __( 'Alles im selben Gebäude', 'meit' ),
			'airOk'     => __( 'Eine Kopie offline oder unveränderbar', 'meit' ),
			'airBad'    => __( 'Alles im Netzwerk erreichbar', 'meit' ),
			'zeroOk'    => __( 'Getestet und überwacht', 'meit' ),
			'zeroTest'  => __( 'Getestet, aber nicht überwacht', 'meit' ),
			'zeroWatch' => __( 'Überwacht, aber nicht getestet', 'meit' ),
			'zeroBad'   => __( 'Weder getestet noch überwacht', 'meit' ),
			'zeroNoTest'  => __( 'Wiederherstellung nicht getestet', 'meit' ),
			'zeroNoWatch' => __( 'Fehler fallen niemandem auf', 'meit' ),
			'open'      => __( 'Noch nicht beantwortet', 'meit' ),
		),
		'state'     => array(
			'ok'   => __( 'erfüllt', 'meit' ),
			'warn' => __( 'teilweise', 'meit' ),
			'bad'  => __( 'fehlt', 'meit' ),
			'open' => __( 'offen', 'meit' ),
		),
		/* translators: %d: erfüllte Regeln */
		'score'     => __( '%d von 5 Regeln erfüllt', 'meit' ),
		'verdict'   => array(
			'none' => array( __( 'Noch keine Angaben', 'meit' ), __( 'Haken Sie oben an, wo Ihre Sicherungen liegen. Das Ergebnis erscheint sofort.', 'meit' ) ),
			'bad'  => array( __( 'Hohes Risiko', 'meit' ), __( 'Ein Verschlüsselungstrojaner, ein Brand oder ein Einbruch könnte Ihre Daten samt Sicherung erwischen. Das sollten Sie bald ändern.', 'meit' ) ),
			'warn' => array( __( 'Gute Basis, aber Lücken', 'meit' ), __( 'Für den Alltag reicht das. Im Ernstfall kommt es auf die Lücken unten an. Die meisten lassen sich mit wenig Aufwand schließen.', 'meit' ) ),
			'ok'   => array( __( 'Gut aufgestellt', 'meit' ), __( 'Ihre Sicherung erfüllt die 3-2-1-1-0-Regel und übersteht alle vier Ernstfälle. Bleiben Sie beim regelmäßigen Testen.', 'meit' ) ),
		),
		'loss'      => array(
			'multi'   => __( 'wenige Stunden', 'meit' ),
			'daily'   => __( 'bis zu 1 Arbeitstag', 'meit' ),
			'weekly'  => __( 'bis zu 1 Woche', 'meit' ),
			'monthly' => __( 'bis zu 1 Monat', 'meit' ),
			'manual'  => __( 'unbestimmt', 'meit' ),
			''        => '–',
		),
		'lossLabel' => __( 'Arbeit verloren im Ernstfall', 'meit' ),
		'backLabel' => __( 'Alles zurückholen, mindestens', 'meit' ),
		'none'      => '–',
		'scen'      => array(
			'disk'   => array( 'hard-drive', __( 'Server oder Festplatte fällt aus', 'meit' ) ),
			'crypto' => array( 'bug', __( 'Verschlüsselungstrojaner', 'meit' ) ),
			'fire'   => array( 'flame', __( 'Brand, Wasser oder Einbruch', 'meit' ) ),
			'late'   => array( 'clock', __( 'Fehler erst nach 3 Wochen bemerkt', 'meit' ) ),
		),
		'scenState' => array(
			'ok'   => __( 'übersteht es', 'meit' ),
			'warn' => __( 'Glückssache', 'meit' ),
			'bad'  => __( 'Daten weg', 'meit' ),
		),
		'scenText'  => array(
			'diskOk'      => __( 'Die Daten sind in der Sicherung.', 'meit' ),
			'diskRaid'    => __( 'Die Spiegelung fängt nur eine einzelne defekte Platte ab, aber keinen defekten Server, keinen Bedienfehler und keinen Angriff.', 'meit' ),
			'diskSync'    => __( 'Nur was in OneDrive & Co. synchronisiert wird, ist noch da. Programme, Datenbanken und Einstellungen fehlen.', 'meit' ),
			'diskBad'     => __( 'Ohne Sicherung bleibt oft nur eine teure Datenrettung im Labor, und das ohne Garantie.', 'meit' ),
			'cryptoOk'    => __( 'Die Kopie, die offline oder unveränderbar ist, übersteht den Angriff.', 'meit' ),
			'cryptoWarn'  => __( 'Ihre Sicherungen sind über das Netzwerk erreichbar. Angreifer suchen gezielt danach, um sie zu verschlüsseln oder zu löschen.', 'meit' ),
			'cryptoBad'   => __( 'Synchronisierte Ordner übernehmen verschlüsselte Dateien. Ohne eigene Sicherung sind Sie den Erpressern ausgeliefert.', 'meit' ),
			'cryptoNone'  => __( 'Ohne eigene Sicherung sind Sie den Erpressern ausgeliefert.', 'meit' ),
			'noneBad'     => __( 'Ohne Sicherung sind die Daten verloren.', 'meit' ),
			'fireOk'      => __( 'Die Kopie außer Haus ist vom Schaden nicht betroffen.', 'meit' ),
			'fireSync'    => __( 'Nur die synchronisierten Ordner liegen außer Haus.', 'meit' ),
			'fireBad'     => __( 'Alle Sicherungen liegen im selben Gebäude und wären mit betroffen.', 'meit' ),
			'lateOk'      => __( 'Sie können auf einen Stand von vor dem Fehler zurückgehen.', 'meit' ),
			'lateBad'     => __( 'Die Sicherungen reichen nicht so weit zurück. Der fehlerfreie Stand ist schon überschrieben.', 'meit' ),
			'lateUnk'     => __( 'Hängt davon ab, wie lange Ihre Sicherungen aufbewahrt werden. Sehen Sie in den Einstellungen nach.', 'meit' ),
			'lateSync'    => __( 'Der Versionsverlauf von OneDrive & Co. reicht nur begrenzt zurück und ersetzt keine Sicherung.', 'meit' ),
			/* translators: 1: Speicherort, 2: Dauer */
			'from'        => __( 'Zurück aus: %1$s · rund %2$s', 'meit' ),
			/* translators: 1: Speicherort, 2: Dauer */
			'fromMaybe'   => __( 'Falls sie überlebt: %1$s · rund %2$s', 'meit' ),
			'fetch'       => __( 'plus Abholen', 'meit' ),
		),
		/* translators: %s: Datenmenge */
		'barsTitle' => __( 'So lange dauert es, %s zurückzuholen', 'meit' ),
		/* translators: %s: Bandbreite */
		'barsNet'   => __( 'bei %s Internet', 'meit' ),
		'barsNote'  => __( 'Reine Übertragungszeit bei voll ausgelasteter Leitung. Dazu kommen das Neuaufsetzen der Geräte und Prüfen der Daten. In der Praxis dauert es länger.', 'meit' ),
		'recTitle'  => __( 'Was wir Ihnen empfehlen', 'meit' ),
		'recNone'   => __( 'Keine Lücken gefunden. Testen Sie die Wiederherstellung weiter regelmäßig, am besten mit einem festen Termin im Kalender.', 'meit' ),
		'recs'      => array(
			'none'   => array( 'alert', __( 'Automatische Sicherung einrichten', 'meit' ), __( 'Ohne Sicherung kann ein einziger Defekt, ein Fehlklick oder ein Angriff alle Daten kosten. Eine automatische, tägliche Sicherung ist der wichtigste erste Schritt.', 'meit' ) ),
			'sync'   => array( 'refresh', __( 'OneDrive & Co. sind kein Backup', 'meit' ), __( 'Synchronisierte Ordner übertragen auch Löschungen und verschlüsselte Dateien. Der Versionsverlauf hilft, ersetzt aber keine unabhängige Sicherung.', 'meit' ) ),
			'raid'   => array( 'layers', __( 'Spiegelung (RAID) ist kein Backup', 'meit' ), __( 'Gespiegelte Platten fangen den Ausfall einer einzelnen Platte ab. Gelöschte, überschriebene oder verschlüsselte Dateien sind aber auf beiden Platten sofort weg.', 'meit' ) ),
			'air'    => array( 'unplug', __( 'Eine Kopie offline oder unveränderbar', 'meit' ), __( 'Verschlüsselungstrojaner suchen gezielt nach erreichbaren Sicherungen. Eine Kopie, die abgesteckt ist oder sich für eine festgelegte Zeit nicht löschen lässt, übersteht auch einen Angriff mit Administratorrechten.', 'meit' ) ),
			'off'    => array( 'flame', __( 'Eine Kopie außer Haus', 'meit' ), __( 'Brand, Wasserschaden oder Einbruch treffen alles im selben Gebäude. Eine Kopie in einem Rechenzentrum oder an einem zweiten Ort schützt davor.', 'meit' ) ),
			'copies' => array( 'backup', __( 'Zweite Sicherung auf einem anderen Speicher', 'meit' ), __( 'Mit nur einer Sicherung oder mit zwei auf derselben Art von Speicher kann ein einziger Fehler alles kosten. Bewährt hat sich eine Kopie vor Ort zum schnellen Zurückholen plus eine Kopie in der Cloud.', 'meit' ) ),
			'm365'   => array( 'cloud', __( 'Microsoft 365 extra sichern', 'meit' ), __( 'Microsoft sorgt dafür, dass der Dienst läuft. Gelöschtes holen Sie aber nur begrenzt zurück: Mails standardmäßig 14 Tage (höchstens 30), Dateien aus dem Papierkorb von OneDrive und SharePoint 93 Tage. Ein eigenes Backup sichert Mails, OneDrive, SharePoint und Teams unabhängig davon.', 'meit' ) ),
			'test'   => array( 'rotate', __( 'Wiederherstellung testen', 'meit' ), __( 'Ob eine Sicherung taugt, zeigt erst das Zurückholen. Testen Sie regelmäßig einzelne Dateien und ganze Systeme. Die DSGVO verlangt in Art. 32 die Fähigkeit, Daten nach einem Zwischenfall rasch wiederherzustellen, und eine regelmäßige Überprüfung der Maßnahmen.', 'meit' ) ),
			'freq'   => array( 'clock', __( 'Öfter und automatisch sichern', 'meit' ), __( 'Alles seit der letzten Sicherung ist im Ernstfall verloren. Für die meisten Betriebe heißt das: mindestens täglich und automatisch, nicht von Hand.', 'meit' ) ),
			'keep'   => array( 'calendar-check', __( 'Sicherungen länger aufbewahren', 'meit' ), __( 'Fehler und Angriffe fallen oft erst nach Wochen auf. Bewahren Sie Sicherungen mindestens einen Monat auf, wichtige Monats- oder Jahresstände auch länger.', 'meit' ) ),
			'watch'  => array( 'eye', __( 'Fehlermeldungen im Blick behalten', 'meit' ), __( 'Sicherungen scheitern oft still: Speicher voll, Kennwort geändert, Festplatte nicht angesteckt. Jemand muss die Meldungen lesen und sich darum kümmern.', 'meit' ) ),
			/* translators: %s: Dauer */
			'local'  => array( 'zap', __( 'Für die schnelle Rückkehr: eine Kopie vor Ort', 'meit' ), __( 'Aus der Cloud dauert das Zurückholen Ihrer Datenmenge rund %s. Eine Kopie auf einem NAS oder einer Festplatte im Büro bringt die Daten in Stunden zurück. Die Cloud bleibt die Versicherung für den Ernstfall.', 'meit' ) ),
		),
		'recLink'   => array(
			'cloud-backup-disaster-recovery' => __( 'Cloud Backup & Recovery', 'meit' ),
			'windows-server-office-365'      => __( 'Microsoft 365 betreuen lassen', 'meit' ),
		),
		'copied'    => __( 'Link kopiert', 'meit' ),
		'copyFail'  => __( 'Kopieren nicht möglich. Bitte die Adresse aus der Adresszeile kopieren.', 'meit' ),
		/* translators: 1: Urteil, 2: z. B. „3 von 5 Regeln erfüllt“ */
		'live'      => __( 'Ergebnis: %1$s. %2$s.', 'meit' ),
	);
	$items = array();
	foreach ( $data['locs'] as $id => $l ) {
		$items[ $id ] = array(
			'short' => (string) $l['short'],
			'media' => (string) $l['media'],
			'off'   => ! empty( $l['off'] ),
			'air'   => ! empty( $l['air'] ),
			'speed' => (string) $l['speed'],
			'fetch' => ! empty( $l['fetch'] ),
		);
	}

	ob_start();
	?>
	<div class="meit-bk__head">
		<p class="meit-bk__eyebrow"><?php echo meit_icon( 'backup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Backup-Check · 3-2-1-1-0', 'meit' ); ?></p>
		<?php if ( '' !== trim( (string) $a['title'] ) ) : ?>
			<<?php echo esc_html( $tag ); ?> class="meit-bk__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_html( $tag ); ?>>
		<?php endif; ?>
		<?php if ( '' !== trim( (string) $a['intro'] ) ) : ?>
			<p class="meit-bk__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<div class="meit-bk__nojs" data-bk-nojs>
		<p><strong><?php esc_html_e( 'Die 3-2-1-1-0-Regel für eine Datensicherung, die den Ernstfall übersteht:', 'meit' ); ?></strong></p>
		<ol>
			<li><?php echo wp_kses_post( __( '<strong>3 Kopien</strong> Ihrer Daten: das Original und zwei Sicherungen.', 'meit' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>2 verschiedene Speicherarten</strong>, z. B. NAS und Cloud, damit nicht ein Fehler beide trifft.', 'meit' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>1 Kopie außer Haus</strong> als Schutz vor Brand, Wasser und Einbruch.', 'meit' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>1 Kopie offline oder unveränderbar</strong> als Schutz vor Verschlüsselungstrojanern.', 'meit' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>0 Fehler</strong> beim Test: Die Wiederherstellung wird regelmäßig geprüft und Fehlermeldungen werden gelesen.', 'meit' ) ); ?></li>
		</ol>
		<p><?php esc_html_e( 'Der interaktive Check braucht JavaScript. Die Tabelle unten zeigt, wie lange das Zurückholen typischer Datenmengen dauert.', 'meit' ); ?></p>
	</div>

	<div class="meit-bk__app" data-bk-app hidden>
		<form class="meit-bk__form" data-bk-form novalidate>
			<fieldset class="meit-bk__group">
				<legend><span class="meit-bk__step">1</span> <?php esc_html_e( 'Wo liegen Ihre Sicherungen?', 'meit' ); ?></legend>
				<p class="meit-bk__hint"><?php esc_html_e( 'Alles anhaken, was zutrifft.', 'meit' ); ?></p>
				<div class="meit-bk__tiles">
					<?php foreach ( $data['locs'] as $id => $l ) : ?>
						<label class="meit-bk__tile">
							<input type="checkbox" name="<?php echo esc_attr( $uid ); ?>-loc" value="<?php echo esc_attr( $id ); ?>" data-bk-loc>
							<span class="meit-bk__tile-icon"><?php echo meit_icon( $l['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="meit-bk__tile-text"><strong><?php echo esc_html( $l['name'] ); ?></strong><?php if ( $l['sub'] ) : ?><small><?php echo esc_html( $l['sub'] ); ?></small><?php endif; ?></span>
							<span class="meit-bk__tile-check"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="meit-bk__sub"><?php esc_html_e( 'Außerdem im Einsatz:', 'meit' ); ?></p>
				<div class="meit-bk__tiles meit-bk__tiles--extra">
					<?php foreach ( $data['extra'] as $id => $l ) : ?>
						<label class="meit-bk__tile meit-bk__tile--<?php echo esc_attr( $id ); ?>">
							<input type="checkbox" name="<?php echo esc_attr( $uid ); ?>-loc" value="<?php echo esc_attr( $id ); ?>" data-bk-loc<?php echo 'none' === $id ? ' data-bk-none' : ''; ?>>
							<span class="meit-bk__tile-icon"><?php echo meit_icon( $l['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="meit-bk__tile-text"><strong><?php echo esc_html( $l['name'] ); ?></strong><?php if ( $l['sub'] ) : ?><small><?php echo esc_html( $l['sub'] ); ?></small><?php endif; ?><?php if ( 'none' !== $id ) : ?><em class="meit-bk__tag"><?php esc_html_e( 'zählt nicht als Backup', 'meit' ); ?></em><?php endif; ?></span>
							<span class="meit-bk__tile-check"><?php echo meit_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="meit-bk__group">
				<legend><span class="meit-bk__step">2</span> <?php esc_html_e( 'Wie läuft die Sicherung?', 'meit' ); ?></legend>
				<?php foreach ( $data['qs'] as $key => $q ) : ?>
					<div class="meit-bk__q" role="radiogroup" aria-labelledby="<?php echo esc_attr( $uid . '-q-' . $key ); ?>">
						<p class="meit-bk__q-label" id="<?php echo esc_attr( $uid . '-q-' . $key ); ?>"><?php echo esc_html( $q['label'] ); ?></p>
						<div class="meit-bk__chips">
							<?php foreach ( $q['opts'] as $val => $label ) : ?>
								<label class="meit-bk__chip">
									<input type="radio" name="<?php echo esc_attr( $uid . '-' . $key ); ?>" value="<?php echo esc_attr( $val ); ?>" data-bk-q="<?php echo esc_attr( $key ); ?>">
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</fieldset>

			<fieldset class="meit-bk__group">
				<legend><span class="meit-bk__step">3</span> <?php esc_html_e( 'Wie lange dauert das Zurückholen?', 'meit' ); ?></legend>
				<div class="meit-bk__range">
					<label for="<?php echo esc_attr( $uid ); ?>-size"><?php esc_html_e( 'Datenmenge, die gesichert wird', 'meit' ); ?></label>
					<output for="<?php echo esc_attr( $uid ); ?>-size" data-bk-out="size"><?php echo esc_html( meit_backup_size_label( $data['sizes'][ $size_i ] ) ); ?></output>
					<input type="range" id="<?php echo esc_attr( $uid ); ?>-size" min="0" max="<?php echo count( $data['sizes'] ) - 1; ?>" step="1" value="<?php echo (int) $size_i; ?>" data-bk-range="size" aria-valuetext="<?php echo esc_attr( meit_backup_size_label( $data['sizes'][ $size_i ] ) ); ?>">
				</div>
				<div class="meit-bk__range">
					<label for="<?php echo esc_attr( $uid ); ?>-net"><?php esc_html_e( 'Internet im Büro (Download)', 'meit' ); ?></label>
					<output for="<?php echo esc_attr( $uid ); ?>-net" data-bk-out="net"><?php echo esc_html( meit_backup_net_label( $data['nets'][ $net_i ] ) ); ?></output>
					<input type="range" id="<?php echo esc_attr( $uid ); ?>-net" min="0" max="<?php echo count( $data['nets'] ) - 1; ?>" step="1" value="<?php echo (int) $net_i; ?>" data-bk-range="net" aria-valuetext="<?php echo esc_attr( meit_backup_net_label( $data['nets'][ $net_i ] ) ); ?>">
				</div>
				<p class="meit-bk__hint"><?php esc_html_e( 'Unsicher? Die Datenmenge steht im Backup-Programm oder beim Speicher (belegter Platz). Die Geschwindigkeit steht im Vertrag mit Ihrem Internetanbieter.', 'meit' ); ?></p>
			</fieldset>
		</form>

		<aside class="meit-bk__side" data-bk-side aria-label="<?php esc_attr_e( 'Ergebnis auf einen Blick', 'meit' ); ?>">
			<div class="meit-bk__side-in is-none" data-bk-sum>
				<p class="meit-bk__side-kicker"><?php esc_html_e( 'Ihr Ergebnis', 'meit' ); ?></p>
				<ol class="meit-bk__rule" data-bk-rule>
					<?php foreach ( $txt['rules'] as $rk => $r ) : ?>
						<li class="is-open" data-bk-r="<?php echo esc_attr( $rk ); ?>"><b><?php echo esc_html( $r[0] ); ?></b><span><?php echo esc_html( $r[1] ); ?></span><i class="screen-reader-text" data-bk-rs><?php echo esc_html( $txt['state']['open'] ); ?></i></li>
					<?php endforeach; ?>
				</ol>
				<p class="meit-bk__side-title" data-bk-vt><?php echo esc_html( $txt['verdict']['none'][0] ); ?></p>
				<p class="meit-bk__side-text" data-bk-vx><?php echo esc_html( $txt['verdict']['none'][1] ); ?></p>
				<dl class="meit-bk__facts">
					<div><dt><?php echo esc_html( $txt['lossLabel'] ); ?></dt><dd data-bk-loss>–</dd></div>
					<div><dt><?php echo esc_html( $txt['backLabel'] ); ?></dt><dd data-bk-back>–</dd></div>
				</dl>
				<a class="meit-bk__jump" href="#<?php echo esc_attr( $uid ); ?>-out" data-bk-jump hidden><?php esc_html_e( 'Ausführliches Ergebnis', 'meit' ); ?> <?php echo meit_icon( 'chevron-down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</aside>
	</div>

	<div class="meit-bk__out" id="<?php echo esc_attr( $uid ); ?>-out" data-bk-result hidden tabindex="-1">
		<<?php echo esc_html( $sub ); ?> class="meit-bk__out-title"><?php esc_html_e( 'Was wäre, wenn …', 'meit' ); ?></<?php echo esc_html( $sub ); ?>>
		<ul class="meit-bk__scen" data-bk-scen></ul>
		<div class="meit-bk__bars" data-bk-bars></div>
		<<?php echo esc_html( $sub ); ?> class="meit-bk__out-title"><?php echo esc_html( $txt['recTitle'] ); ?></<?php echo esc_html( $sub ); ?>>
		<ul class="meit-bk__recs" data-bk-recs></ul>
		<div class="meit-bk__actions">
			<button type="button" class="btn meit-btn-line" data-bk-copy><?php echo meit_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Link zum Ergebnis kopieren', 'meit' ); ?></span></button>
			<button type="button" class="meit-bk__clear" data-bk-clear><?php esc_html_e( 'Neu beginnen', 'meit' ); ?></button>
		</div>
		<?php if ( $contact ) : ?>
			<div class="meit-bk__cta">
				<div>
					<p class="meit-bk__cta-title"><?php esc_html_e( 'Datensicherung prüfen lassen?', 'meit' ); ?></p>
					<p><?php esc_html_e( 'Wir sehen uns Ihre Sicherung an, holen testweise Daten zurück und schließen die Lücken. Das geht vor Ort im Tennengau und in Salzburg oder per Fernwartung.', 'meit' ); ?></p>
				</div>
				<a class="btn" href="<?php echo esc_url( $contact ); ?>"><span><?php esc_html_e( 'Backup-Prüfung anfragen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $a['table'] ) : ?>
		<?php
		$t_sizes = array( 100, 500, 1000, 2000, 5000 );
		$t_cols  = array(
			array( __( 'Internet 50 Mbit/s', 'meit' ), 50 / 8 ),
			array( __( 'Internet 100 Mbit/s', 'meit' ), 100 / 8 ),
			array( __( 'Internet 250 Mbit/s', 'meit' ), 250 / 8 ),
			array( __( '1 Gbit/s (Glasfaser, Netzwerk im Büro)', 'meit' ), $speeds['lan'] ),
			array( __( 'USB-Festplatte (ca. 150 MB/s)', 'meit' ), $speeds['usb'] ),
		);
		?>
		<details class="meit-bk__all">
			<summary><?php esc_html_e( 'Tabelle: Wie lange dauert das Zurückholen?', 'meit' ); ?> <span><?php esc_html_e( '100 GB bis 5 TB, über Internet, Netzwerk und USB', 'meit' ); ?></span></summary>
			<div class="meit-bk__table-wrap">
				<table class="meit-bk__table" role="table">
					<caption><?php esc_html_e( 'Reine Übertragungszeit für eine komplette Wiederherstellung, Leitung voll ausgelastet', 'meit' ); ?></caption>
					<?php /* Rollen: Am Handy wird die Tabelle zu Karten (display: block), die Rollen erhalten die Tabellen-Bedeutung für Screenreader. */ ?>
					<thead role="rowgroup">
						<tr role="row">
							<th scope="col" role="columnheader"><?php esc_html_e( 'Datenmenge', 'meit' ); ?></th>
							<?php foreach ( $t_cols as $c ) : ?>
								<th scope="col" role="columnheader"><?php echo esc_html( $c[0] ); ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $t_sizes as $gb ) : ?>
							<tr role="row">
								<th scope="row" role="rowheader"><?php echo esc_html( meit_backup_size_label( $gb ) ); ?></th>
								<?php foreach ( $t_cols as $c ) : ?>
									<td role="cell" data-label="<?php echo esc_attr( $c[0] ); ?>"><?php echo esc_html( meit_backup_duration( meit_backup_seconds( $gb, $c[1] ) ) ); ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="meit-bk__source"><?php esc_html_e( 'Gerechnet mit 1 TB = 1.000 GB, wie bei Festplatten angegeben. In der Praxis bremsen Verschlüsselung, viele kleine Dateien, der Speicher selbst und andere Nutzer der Leitung. Rechnen Sie mit deutlich mehr Zeit. Dazu kommt das Neuaufsetzen der Geräte.', 'meit' ); ?></p>
		</details>
	<?php endif; ?>

	<p class="meit-bk__note"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Der Check läuft in Ihrem Browser. Ihre Angaben werden nicht an uns übertragen. Nur wenn Sie den Link kopieren, stehen sie im Link.', 'meit' ); ?></span></p>
	<p class="screen-reader-text" role="status" aria-live="polite" data-bk-live></p>
	<?php
	$html = ob_get_clean();
	$json = wp_json_encode(
		array(
			'locs'   => $items,
			'sizes'  => array_map( 'floatval', $data['sizes'] ),
			'nets'   => array_map( 'floatval', $data['nets'] ),
			'speeds' => array_map( 'floatval', $speeds ),
			'qs'     => array_keys( $data['qs'] ),
			'links'  => $links,
			'txt'    => $txt,
			'icons'  => array(
				'ok'   => meit_icon( 'check' ),
				'warn' => meit_icon( 'alert' ),
				'bad'  => meit_icon( 'close' ),
			),
			'scenIcons' => array_map(
				function ( $s ) {
					return meit_icon( $s[0] );
				},
				$txt['scen']
			),
			'recIcons'  => array_map(
				function ( $r ) {
					return meit_icon( $r[0] );
				},
				$txt['recs']
			),
			'arrow'  => meit_icon( 'arrow-right' ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
	);
	$html .= '<script type="application/json" data-bk-data>' . $json . '</script>';

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-bk' ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-bk"';
	}
	// data-no-terms: keine Lexikon-Unterstreichungen in Kacheln und Ergebnis (würden das Anklicken stören).
	return '<div ' . $attrs . ' data-meit-backup data-no-terms>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-backup',
			MEIT_URI . '/assets/js/backup.js',
			array(),
			meit_asset_version( 'assets/js/backup.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/backup',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wären Ihre Daten morgen wieder da?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Haken Sie an, wo Ihre Sicherungen liegen, und beantworten Sie ein paar kurze Fragen. Sie sehen sofort, welche Ernstfälle Ihre Datensicherung übersteht und wie lange das Zurückholen dauert.',
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
					'm365'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'table' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'cta'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_backup',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/backup';
		return $blocks;
	}
);
