<?php
/**
 * Inhalts-Aktualisierungen nach einem Theme-Update.
 *
 * Ändert ausschließlich Werte, die noch wortgleich dem früheren Theme-Text entsprechen.
 * Selbst bearbeitete Texte bleiben unangetastet. Läuft einmal pro Stand im Admin-Bereich.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta-Beschreibungen, die bis 2.26.2 länger als 160 Zeichen waren (Google kürzt sie sonst),
 * dazu spätere Berichtigungen.
 * Alt => neu.
 *
 * @return array<string,string>
 */
function meit_update_meta_desc_map() {
	return array(
		'Bis wann gibt es Updates für Windows 10, Windows Server 2016, Office 2019 oder Exchange? Kostenloser Support-Ende-Check mit allen Terminen – von ME-IT aus Hallein.'
			=> 'Bis wann gibt es Updates für Windows 10, Windows Server 2016, Office 2019 oder Exchange? Kostenloser Support-Ende-Check mit allen Terminen – ME-IT, Hallein.',
		'IT-Sicherheit selbst testen: Sicherheits-Check, NIS2-Check, E-Mail- und Website-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner. Kostenlos, ohne Anmeldung.'
			=> 'IT-Sicherheit selbst testen: Sicherheits-Check, NIS2-Check, E-Mail- und Website-Check, Phishing-Test, Passwort-Check und mehr. Kostenlos, ohne Anmeldung.',
		'IT-Dienstleister aus Hallein: laufende IT-Betreuung, IT-Sicherheit mit EDR/MDR, Backup, Microsoft 365, Server und Netzwerk für Betriebe in Salzburg und im Tennengau.'
			=> 'IT-Dienstleister aus Hallein: IT-Betreuung, IT-Sicherheit mit EDR/MDR, Backup, Microsoft 365, Server und Netzwerk für Betriebe in Salzburg und im Tennengau.',
		'IT-Notfall im Betrieb? Sofortmaßnahmen bei Hackerangriff, Erpressungstrojaner, Phishing oder Serverausfall – als Checkliste. ME-IT hilft in Hallein, Salzburg und im Tennengau.'
			=> 'IT-Notfall im Betrieb? Sofortmaßnahmen bei Hackerangriff, Erpressungstrojaner, Phishing oder Serverausfall als Checkliste – Hilfe von ME-IT aus Hallein.',
		'Praxistipps von ME-IT aus Hallein: Phishing erkennen, Backup nach der 3-2-1-Regel, Microsoft 365 absichern und mehr – für Betriebe, Ordinationen und Privatkunden.'
			=> 'IT-Ratgeber von ME-IT: Phishing erkennen, Backup nach der 3-2-1-Regel, Microsoft 365 absichern und mehr – für Betriebe, Ordinationen und Privatkunden.',
		'Was ist EDR, was regelt NIS2, wozu dient ein VLAN? Das IT-Lexikon von ME-IT aus Hallein erklärt über 30 Begriffe aus IT-Sicherheit, Backup, Netzwerk und Microsoft 365.'
			=> 'Was ist EDR, was regelt NIS2, wozu dient ein VLAN? Das IT-Lexikon von ME-IT erklärt über 30 Begriffe aus IT-Sicherheit, Backup, Netzwerk und Microsoft 365.',
		'Was fragt die Versicherung vor einer Cyberversicherung? Kostenloser Check mit 12 typischen Fragen, Auswertung und Hilfe beim Schließen der Lücken – ME-IT, Hallein.'
			=> 'Was fragt die Versicherung vor einer Cyberversicherung? Kostenloser Check mit 12 typischen Fragen, Auswertung und Hilfe bei den Lücken – ME-IT, Hallein.',
		'Worauf kleine Betriebe bei der Wahl eines IT-Dienstleisters achten sollten: Leistungsumfang, Reaktionszeit, Dokumentation, Backup-Tests, Datenschutz und Kündigung – 12 Fragen als Checkliste.'
			=> 'IT-Betreuer finden: 12 Fragen zu Leistungen, Reaktionszeit, Dokumentation, Backup-Tests und Datenschutz, bevor Sie einen Wartungsvertrag unterschreiben.',
		'Microsoft hält Microsoft 365 am Laufen, schützt Ihre Daten aber nur kurz gegen Löschen, Erpressungstrojaner oder Fehler. Fristen, Lücken und was ein gutes Microsoft-365-Backup können muss.'
			=> 'Microsoft hält Microsoft 365 am Laufen, schützt Ihre Daten aber nur begrenzt. Fristen, Lücken und was ein gutes Microsoft-365-Backup können muss.',
		'SMS, App, Passkey oder Sicherheitsschlüssel? Welche Zwei-Faktor-Methode wirklich schützt, welche Konten zuerst drankommen und wie Betriebe 2FA ohne Ärger einführen.'
			=> 'SMS, App, Passkey oder Sicherheitsschlüssel? Welche Zwei-Faktor-Methode wirklich schützt, welche Konten zuerst drankommen und wie Betriebe 2FA einführen.',
		'Woran Sie Phishing-Mails, -SMS und -Anrufe erkennen und was Sie sofort tun, wenn Sie schon geklickt oder Ihr Passwort eingegeben haben. Praxistipps von ME-IT aus Hallein.'
			=> 'Woran Sie Phishing-Mails, -SMS und -Anrufe erkennen und was Sie sofort tun, wenn Sie schon geklickt oder Ihr Passwort eingegeben haben – mit Checkliste.',
		'3-2-1-Regel einfach erklärt: wie kleine Betriebe und Ordinationen Daten richtig sichern, warum Wiederherstellungstests wichtig sind und was bei Microsoft 365 gilt. Mit Checkliste.'
			=> '3-2-1-Regel einfach erklärt: wie Betriebe und Ordinationen Daten richtig sichern, warum Wiederherstellungstests zählen und was bei Microsoft 365 gilt.',
		'Microsoft 365 sicher einrichten: MFA, Sicherheitsstandards, getrennte Admin-Konten, Weiterleitungen, Freigaben und Backup – die wichtigsten Einstellungen für kleine Betriebe, verständlich erklärt.'
			=> 'Microsoft 365 sicher einrichten: MFA, Sicherheitsstandards, getrennte Admin-Konten, Weiterleitungen, Freigaben und Backup – verständlich für kleine Betriebe.',
		// 2.47.1: Das Lexikon hat inzwischen fast 80 Begriffe; die Beschreibung der Leistungsübersicht war ein Zeichen zu lang und brach mitten im Satz ab.
		'Was ist EDR, was regelt NIS2, wozu dient ein VLAN? Das IT-Lexikon von ME-IT erklärt über 30 Begriffe aus IT-Sicherheit, Backup, Netzwerk und Microsoft 365.'
			=> 'Was ist EDR, was regelt NIS2, wozu dient ein VLAN? Das IT-Lexikon von ME-IT erklärt über 70 Begriffe aus IT-Sicherheit, Backup, Netzwerk und Microsoft 365.',
		'Ein Ansprechpartner für Server, Netzwerke, Cloud, Firewall, EDR/MDR und Telefonie: IT-Leistungen von ME-IT für Betriebe in Hallein, Salzburg und dem Tennengau.'
			=> 'Ein Ansprechpartner für Server, Netzwerke, Cloud, Firewall, EDR/MDR und Telefonie: ME-IT betreut Betriebe in Hallein, Salzburg und dem Tennengau.',
	);
}

/**
 * Berichtigungen an anderen Seitenfeldern (Feld, alt, neu) – 2.47.1: „für zuhause“ klein.
 *
 * @return array<int,array{0:string,1:string,2:string}>
 */
function meit_update_meta_field_map() {
	return array(
		array( '_meit_hero_title', 'Schnelle und zuverlässige IT-Hilfe für Zuhause in Hallein & Salzburg', 'Schnelle und zuverlässige IT-Hilfe für zuhause in Hallein & Salzburg' ),
		array( '_meit_hero_title', 'Backup & Datensicherheit für Zuhause', 'Backup & Datensicherheit für zuhause' ),
		array( '_meit_hero_title', 'Videoüberwachung für Zuhause in Hallein & Salzburg', 'Videoüberwachung für zuhause in Hallein & Salzburg' ),
	);
}

/**
 * Berichtigte Kurztexte (Auszüge) von Artikeln. Alt => neu.
 * 2.47.1: Der Auszug zu Windows Server 2016 passt jetzt auch nach dem Stichtag.
 *
 * @return array<string,string>
 */
function meit_update_excerpt_map() {
	return array(
		'Stichtag 12. Jänner 2027: das letzte reguläre Sicherheitsupdate für Windows Server 2016. Welche Server betroffen sind, welche Wege es gibt (Upgrade, neuer Server, Cloud oder Zusatz-Updates) und wie Sie den Umstieg ohne Hektik planen.'
			=> 'Stichtag 12. Jänner 2027: das letzte reguläre Sicherheitsupdate für Windows Server 2016. Welche Server betroffen sind, welche Wege es gibt (Upgrade, neuer Server, Cloud oder Zusatz-Updates) und wie Sie den Umstieg planen.',
	);
}

/**
 * Berichtigte Theme-Grafiken, die auch in der Mediathek ausgetauscht werden (Schlüssel aus media.json).
 * 2.50.0: In der Übersicht für Ordinationen stand noch eine Arbeitsnotiz in der Kachel „e-card & GIN-Zugang“.
 *
 * @return string[]
 */
function meit_update_media_keys() {
	return array( 'ordination-entlastung' );
}

/**
 * Tauscht berichtigte Grafiken in der Mediathek aus. Dateiname und Verweise bleiben gleich.
 *
 * Nur bei gleichem Dateinamen und gleicher Größe: Ein selbst ausgetauschtes Bild bleibt unberührt.
 *
 * @return bool Falsch, wenn eine Datei nicht geschrieben werden konnte (dann beim nächsten Aufruf erneut).
 */
function meit_update_media_files() {
	$ok       = true;
	$manifest = meit_media_manifest();
	foreach ( meit_update_media_keys() as $key ) {
		$id = isset( $manifest[ $key ] ) ? meit_media_id( $key ) : 0;
		if ( ! $id ) {
			continue;
		}
		$item   = $manifest[ $key ];
		$source = MEIT_DIR . '/content/media/' . $item['file'];
		$file   = get_attached_file( $id );
		$meta   = wp_get_attachment_metadata( $id );
		if ( ! $file || ! file_exists( $file ) || ! file_exists( $source ) || ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
			continue;
		}
		$name = preg_replace( '/-\d+(\.[a-z0-9]+)$/i', '$1', wp_basename( $file ) );
		if ( $name !== $item['file'] || (int) $meta['width'] !== (int) $item['width'] || (int) $meta['height'] !== (int) $item['height'] ) {
			continue;
		}
		if ( md5_file( $file ) === md5_file( $source ) ) {
			continue;
		}
		if ( ! wp_is_writable( $file ) || ! copy( $source, $file ) ) {
			$ok = false;
			continue;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	}
	return $ok;
}

/**
 * 2.55.0: Die Website nennt keine Hersteller von Sicherheits- und Backup-Lösungen mehr.
 * Suchmuster => Ersatz für Titel, Auszug, Inhalt und Seitenfelder. Ersetzt nur die Formulierungen
 * des Themes; die Adresse der Firewall-Seite stellt meit_update_slugs() um.
 *
 * @return array<string,string>
 */
function meit_update_neutral_map() {
	return array(
		'/Securepoint Firewall und IT-Sicherheit \| ME-IT/u' => 'Firewall und IT-Sicherheit in Salzburg | ME-IT',
		'/Securepoint Firewall (?=&)/u'                  => 'Firewall ',
		'/Securepoint-Firewall(?=s?\b)/u'                => 'Firewall',
		'/Securepoint, Virenschutz, Awareness/u'         => 'VPN, Virenschutz, Awareness',
		'/ME-IT schützt Ihre IT mit [^.<]{5,60} und [^.<]{3,30}\./u' => 'ME-IT schützt Ihre IT in mehreren Schichten.',
	);
}

/**
 * Tauscht die Bilder mit Markenlogos in Seiten und Artikeln gegen neutrale. Die alten Dateien bleiben
 * in der Mediathek; löschen kann man sie dort selbst.
 *
 * @return bool Falsch, wenn ein Bild nicht übernommen werden konnte (dann beim nächsten Aufruf erneut).
 */
function meit_update_neutral_media() {
	global $wpdb;
	$ok       = true;
	$manifest = meit_media_manifest();
	$swap     = array(
		'hero-firewall'        => 'hero-firewall-schrank',
		'firewall-securepoint' => 'firewall-geraet',
		'cloud-backup-veeam'   => 'backup-server-nas',
	);
	foreach ( $swap as $old_key => $new_key ) {
		$old = meit_media_id( $old_key );
		if ( ! $old || empty( $manifest[ $new_key ] ) ) {
			continue;
		}
		$item = $manifest[ $new_key ];
		$new  = meit_media_id( $new_key );
		if ( ! $new ) {
			$new = meit_media_add( $new_key, $item );
			if ( is_wp_error( $new ) || ! $new ) {
				$ok = false;
				continue;
			}
			update_post_meta( $new, '_wp_attachment_image_alt', $item['alt'] );
			wp_update_post(
				array(
					'ID'           => $new,
					'post_content' => 'Symbolbild.',
				)
			);
		}
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s", (string) $old ) ) as $id ) {
			update_post_meta( (int) $id, '_thumbnail_id', $new );
		}
		$base = pathinfo( (string) wp_get_attachment_url( $old ), PATHINFO_FILENAME );
		$src  = wp_get_attachment_image_url( $new, 'large' );
		$alt  = (string) get_post_meta( $old, '_wp_attachment_image_alt', true );
		if ( '' === $base || ! $src ) {
			continue;
		}
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post','wp_block') AND post_content LIKE %s", '%' . $wpdb->esc_like( $base ) . '%' ) );
		foreach ( $posts as $p ) {
			$html = preg_replace_callback(
				'#<!-- wp:image .*?<!-- /wp:image -->#s',
				function ( $m ) use ( $base, $src, $alt, $old, $new, $item ) {
					if ( false === strpos( $m[0], $base ) ) {
						return $m[0];
					}
					$b = preg_replace( '#https?://[^"\s]*/' . preg_quote( $base, '#' ) . '(-\d+x\d+)?\.webp#', $src, $m[0] );
					$b = preg_replace( '/"id":' . (int) $old . '\b/', '"id":' . (int) $new, $b );
					$b = preg_replace( '/wp-image-' . (int) $old . '\b/', 'wp-image-' . (int) $new, $b );
					return '' === $alt ? $b : str_replace( array( $alt, esc_attr( $alt ) ), esc_attr( $item['alt'] ), $b );
				},
				$p->post_content
			);
			if ( is_string( $html ) && $html !== $p->post_content ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => (int) $p->ID ), array( '%s' ), array( '%d' ) );
				clean_post_cache( (int) $p->ID );
			}
		}
	}
	return $ok;
}

/**
 * Setzt die neutralen Formulierungen in bestehende Seiten, Menüpunkte und Seitenfelder ein.
 */
function meit_update_neutral_texts() {
	global $wpdb;
	$map   = meit_update_neutral_map();
	$from  = array_keys( $map );
	$to    = array_values( $map );
	$posts = $wpdb->get_results( "SELECT ID, post_title, post_excerpt, post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post','nav_menu_item','wp_block') AND post_status NOT IN ('trash','auto-draft')" );
	foreach ( $posts as $p ) {
		$new = array();
		foreach ( array( 'post_title', 'post_excerpt', 'post_content' ) as $field ) {
			$text = preg_replace( $from, $to, $p->$field );
			// Laufschrift „Bewährte Hersteller“ auf „Über uns“: die vier Einträge zwischen „Hyper-V“ und „Entra ID“.
			if ( 'post_content' === $field && is_string( $text ) ) {
				$text = preg_replace( '#(<li>Hyper-V</li>\s*(?:<!-- /wp:list-item -->)?)(?:\s*(?:<!-- wp:list-item -->)?\s*<li>[^<]{2,30}</li>\s*(?:<!-- /wp:list-item -->)?){4}(?=\s*(?:<!-- wp:list-item -->)?\s*<li>Entra ID</li>)#u', '$1', $text );
			}
			if ( is_string( $text ) && $text !== $p->$field ) {
				$new[ $field ] = $text;
			}
		}
		if ( $new ) {
			// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
			$wpdb->update( $wpdb->posts, $new, array( 'ID' => (int) $p->ID ) );
			clean_post_cache( (int) $p->ID );
		}
	}
	foreach ( array( '_meit_hero_title', '_meit_seo_title', '_meit_meta_desc' ) as $key ) {
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", $key ) ) as $row ) {
			$text = preg_replace( $from, $to, $row->meta_value );
			if ( is_string( $text ) && $text !== $row->meta_value ) {
				update_post_meta( (int) $row->post_id, $key, wp_slash( $text ) );
			}
		}
	}
}

/**
 * 2.55.1: Die Pakete auf der Seite „EDR, MDR & SOC“ nennen nur noch Leistungen, die belegt sind.
 * Ändert nur unveränderte Texte des Themes; eigene Formulierungen bleiben stehen.
 */
function meit_update_mdr_packages() {
	global $wpdb;
	$page = get_page_by_path( 'edr-mdr-soc' );
	if ( ! $page ) {
		return;
	}
	$html = strtr(
		$page->post_content,
		array(
			'Das Team und die Plattform dahinter: Ein SOC überwacht viele Datenquellen gleichzeitig (Endgeräte, Microsoft 365, Firewall, E-Mail) und erkennt Zusammenhänge, die ein einzelnes System übersieht.'
				=> 'Das Team und die Plattform dahinter: Im SOC laufen die Alarme zusammen. Security-Analysten werten sie rund um die Uhr aus und entscheiden, was ein echter Angriff ist.',
			'EDR-Aufzeichnung und aktive Suche nach Angreifern (Threat Hunting).'
				=> 'EDR, das auffälliges Verhalten aufzeichnet, und Security-Analysten, die jeden Alarm prüfen.',
			'Je nach eingesetzter Lösung lassen sich auch macOS, Linux und Cloud-Dienste wie Microsoft 365 einbinden. Das klären wir beim Security-Check.'
				=> 'Ob sich auch Geräte mit macOS oder Linux einbinden lassen, klären wir beim Security-Check.',
			'>SOC / XDR</h3>'                 => '>MDR Plus</h3>',
			'>Das ganze Unternehmen im Blick<' => '>Mit Notfallplan und Berichten<',
		)
	);
	foreach ( array(
		'Threat Hunting: aktive Suche nach versteckten Angreifern',
		'Einbindung von Microsoft 365 / Entra ID, Firewall und E-Mail',
		'Korrelation über alle Quellen (XDR / SIEM)',
	) as $item ) {
		$li   = '<li>' . preg_quote( $item, '#' ) . '</li>';
		$html = preg_replace( '#<!-- wp:list-item -->\s*' . $li . '\s*<!-- /wp:list-item -->\s*|' . $li . '#u', '', $html );
	}
	// Vergleichstabelle: zwei Zeilen und die Spalte „SOC / XDR“, die danach der Spalte „MDR“ gliche.
	$html = preg_replace_callback(
		'#<table[^>]*>(?:(?!</table>).)*<th[^>]*>SOC / XDR</th></tr></thead>(?:(?!</table>).)*</table>#su',
		function ( $m ) {
			$t = preg_replace( '#<tr><td[^>]*>(?:Aktive Suche nach versteckten Angreifern \(Threat Hunting\)|Bezieht Microsoft 365, Firewall und Server-Logs mit ein)</td>(?:<td[^>]*>[^<]*</td>)*</tr>#u', '', $m[0] );
			$t = preg_replace( '#(<tr>(?:<(t[hd])[^>]*>(?:(?!</?t[rhd]\b).)*</\2>){4})<\2[^>]*>(?:(?!</?t[rhd]\b).)*</\2></tr>#su', '$1</tr>', $t );
			return str_replace( '<td>einfach</td><td>✓</td></tr>', '<td>einfach</td><td>je nach Paket</td></tr>', $t );
		},
		(string) $html
	);
	if ( is_string( $html ) && '' !== $html && $html !== $page->post_content ) {
		// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
		$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => (int) $page->ID ), array( '%s' ), array( '%d' ) );
		clean_post_cache( (int) $page->ID );
	}
}

/**
 * 2.56.0: Auf der Startseite rückt das Logo-Video vom Anfang hinunter zu den häufigen Fragen.
 * Greift nur, wenn beide Stellen noch so aufgebaut sind wie im Theme; geänderte Texte bleiben stehen.
 */
function meit_update_home_video() {
	global $wpdb;
	$page = get_post( (int) get_option( 'page_on_front' ) );
	if ( ! $page || 1 !== substr_count( $page->post_content, '<!-- wp:meit/logo-video' ) ) {
		return;
	}
	$html = preg_replace(
		'#<!-- wp:columns \{[^\n]*"meit-brandintro"\} -->\s*<div class="wp-block-columns[^"]*">\s*<!-- wp:column [^\n]*-->\s*<div class="wp-block-column[^>]*>\s*<!-- wp:meit/logo-video /-->\s*</div>\s*<!-- /wp:column -->\s*<!-- wp:column [^\n]*-->\s*<div class="wp-block-column[^>]*>(<!-- wp:group \{"className":"meit-brandbox"\} -->(?:(?!<!-- /?wp:group).)*<!-- /wp:group -->)\s*</div>\s*<!-- /wp:column -->\s*</div>\s*<!-- /wp:columns -->#su',
		'$1',
		$page->post_content,
		1,
		$oben
	);
	$html = preg_replace(
		'#<!-- wp:group \{[^\n]*"meit-head"[^\n]*\} -->\s*<div class="wp-block-group[^"]*meit-head[^"]*">\s*<!-- wp:heading [^\n]*-->\s*<h2[^>]*>Häufige Fragen</h2>\s*<!-- /wp:heading -->\s*</div>\s*<!-- /wp:group -->\s*(<!-- wp:group \{"className":"meit-faq"\} -->(?:(?!<!-- /?wp:group).)*<!-- /wp:group -->)#su',
		'<!-- wp:columns {"verticalAlignment":"top","align":"wide","className":"meit-fragen"} -->' . "\n"
		. '<div class="wp-block-columns alignwide are-vertically-aligned-top meit-fragen"><!-- wp:column {"verticalAlignment":"top","width":"42%"} -->' . "\n"
		. '<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:42%"><!-- wp:heading -->' . "\n"
		. '<h2 class="wp-block-heading">Häufige Fragen</h2>' . "\n"
		. '<!-- /wp:heading -->' . "\n\n"
		. '<!-- wp:meit/logo-video /--></div>' . "\n"
		. '<!-- /wp:column -->' . "\n\n"
		. '<!-- wp:column {"verticalAlignment":"top","width":"58%"} -->' . "\n"
		. '<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:58%">$1</div>' . "\n"
		. '<!-- /wp:column --></div>' . "\n"
		. '<!-- /wp:columns -->',
		(string) $html,
		1,
		$unten
	);
	if ( 1 === $oben && 1 === $unten && is_string( $html ) ) {
		// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
		$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => (int) $page->ID ), array( '%s' ), array( '%d' ) );
		clean_post_cache( (int) $page->ID );
	}
}

/**
 * 2.56.0: Kürzere Startseite. Sechs Abschnitte entfallen dort; drei davon stehen danach auf einer Unterseite,
 * Selbsttests und Warnungen haben schon ihre eigene Seite, die vier Schritte stehen ähnlich auf „Dienstleistungen“.
 * Entfernt nur Abschnitte, die noch wortgleich dem Theme entsprechen, und erst, wenn die Unterseite sie hat.
 */
function meit_update_home_kurz() {
	global $wpdb;
	$home = get_post( (int) get_option( 'page_on_front' ) );
	if ( ! $home ) {
		return;
	}
	$save = function ( $id, $html ) use ( $wpdb ) {
		// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
		$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => (int) $id ), array( '%s' ), array( '%d' ) );
		clean_post_cache( (int) $id );
	};
	$text = function ( $block ) {
		return trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( serialize_block( $block ) ) ) );
	};
	// Abschnitt der Startseite => Unterseite, die Stelle davor ('' = ans Ende) und die Hintergrundfläche dort.
	$ziele = array(
		'meit/schutzschichten' => array( 'edr-mdr-soc', 'Ransomware schläft nicht.', '' ),
		'meit/wort-der-woche'  => array( 'it-lexikon', '', 'is-style-section-mist' ),
		'satz'                 => array( 'about', 'Aus Hallein für den Tennengau und die Stadt Salzburg', '' ),
	);
	$rest  = array();
	$weg   = false;
	foreach ( parse_blocks( $home->post_content ) as $block ) {
		$inner = isset( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
		$key   = 1 === count( $inner ) ? $inner[0]['blockName'] : '';
		if ( 'core/group' === $key && 0 === strpos( $text( $block ), 'Mit Servern, Backup und Microsoft 365 müssen Sie sich nicht auskennen. Wir schon. Und wenn doch einmal etwas klemmt,' ) ) {
			$key = 'satz';
		} elseif ( 'So starten wir Kennenlernen Ein kurzes Gespräch, telefonisch oder bei Ihnen: Was läuft, was nervt, was ist geplant? IT-Check vor Ort Wir sehen uns Geräte, Netzwerk, Sicherung und Lizenzen an. Unverbindlich. Klares Angebot Schriftlich: was wir übernehmen, was ersetzt gehört und was es monatlich kostet. Laufende Betreuung Monitoring, Updates, Support und ein Ansprechpartner, der Ihre IT kennt.' === $text( $block ) ) {
			$weg = true;
			continue;
		}
		if ( in_array( $key, array( 'meit/werkzeuge', 'meit/warnungen' ), true ) ) {
			$weg = true;
			continue;
		}
		if ( ! isset( $ziele[ $key ] ) ) {
			$rest[] = $block;
			continue;
		}
		list( $slug, $vor, $flaeche ) = $ziele[ $key ];
		$page = get_page_by_path( $slug );
		if ( ! $page ) {
			$rest[] = $block;
			continue;
		}
		$da = 'satz' === $key ? false !== strpos( $page->post_content, 'müssen Sie sich nicht auskennen.' ) : has_block( $key, $page );
		if ( ! $da ) {
			$neu = serialize_block( $block );
			if ( $flaeche ) {
				$neu = preg_replace( '/is-style-section(?=[" ])/', $flaeche, $neu );
			}
			$html = array();
			$drin = false;
			foreach ( parse_blocks( $page->post_content ) as $b ) {
				if ( $vor && ! $drin && $b['blockName'] && 0 === strpos( $text( $b ), $vor ) ) {
					$html[] = $neu . "\n\n";
					$drin   = true;
				}
				$html[] = serialize_block( $b );
			}
			if ( ! $drin ) {
				$html[] = "\n\n" . $neu;
			}
			$save( $page->ID, implode( '', $html ) );
		}
		$weg = true;
	}
	if ( $weg ) {
		$save( $home->ID, trim( (string) preg_replace( '/\n{3,}/', "\n\n", serialize_blocks( $rest ) ) ) );
	}
}

/**
 * Seiten, deren Adresse sich mit einem Update geändert hat. Alt => neu.
 * Die alten Adressen müssen hier stehen bleiben: Suchmaschinen und Links von außen kennen sie.
 *
 * @return array<string,string>
 */
function meit_moved_slugs() {
	return array(
		'securepoint-firewall-it-security' => 'firewall-it-security',
		// Seite der früheren Website, stand Ende 2026 noch in der Suche.
		'drucker-service'                  => 'drucker-plotter-service-hallein-salzburg',
	);
}

/**
 * 2.56.1: Stellt bestehende Seiten auf die neue Adresse um, samt Links in Seiten, Artikeln, Menüs und Seitenfeldern.
 */
function meit_update_slugs() {
	global $wpdb;
	foreach ( meit_moved_slugs() as $old => $new ) {
		$page = meit_find_page( $old );
		if ( $page ) {
			// Ist die neue Adresse schon vergeben, bleibt alles, wie es ist.
			if ( wp_unique_post_slug( $new, $page->ID, 'publish', 'page', $page->post_parent ) !== $new ) {
				continue;
			}
			// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
			$wpdb->update( $wpdb->posts, array( 'post_name' => $new ), array( 'ID' => (int) $page->ID ), array( '%s' ), array( '%d' ) );
			clean_post_cache( (int) $page->ID );
		} elseif ( ! meit_find_page( $new ) ) {
			continue;
		}
		// Nur die ganze Adresse, nicht Dateinamen wie „…-security.webp“.
		$find = '#(?<![\w-])' . preg_quote( $old, '#' ) . '(?![\w.-])#';
		$like = '%' . $wpdb->esc_like( $old ) . '%';
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_content LIKE %s", $like ) ) as $p ) {
			$html = preg_replace( $find, $new, $p->post_content );
			if ( is_string( $html ) && $html !== $p->post_content ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => (int) $p->ID ), array( '%s' ), array( '%d' ) );
				clean_post_cache( (int) $p->ID );
			}
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE ( meta_key LIKE %s OR meta_key = '_menu_item_url' ) AND meta_value LIKE %s", $wpdb->esc_like( '_meit_' ) . '%', $like ) ) as $m ) {
			$text = is_serialized( $m->meta_value ) ? null : preg_replace( $find, $new, $m->meta_value );
			if ( is_string( $text ) && $text !== $m->meta_value ) {
				update_post_meta( (int) $m->post_id, $m->meta_key, wp_slash( $text ), $m->meta_value );
			}
		}
	}
	// Suchindex, Chat-Wissen, llms.txt und Lexikon enthalten Links: neu aufbauen lassen.
	foreach ( array( 'meit_search_flush', 'meit_chat_flush_knowledge', 'meit_llms_full_flush', 'meit_lexikon_flush' ) as $flush ) {
		if ( function_exists( $flush ) ) {
			$flush();
		}
	}
}

/**
 * Alte Adressen dauerhaft (301) auf die neuen weiterleiten, mit allem hinter dem Fragezeichen (z. B. aus Anzeigen).
 * Bis die Umstellung im Admin-Bereich gelaufen ist, führt umgekehrt die neue Adresse vorübergehend zur alten Seite.
 */
function meit_redirect_moved() {
	if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$uri  = (string) wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nur Vergleich, Ziel wird unten bereinigt.
	$path = trim( substr( strtok( $uri, '?' ), strlen( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) - 1 ), '/' );
	foreach ( meit_moved_slugs() as $old => $new ) {
		if ( $path !== $old && $path !== $new ) {
			continue;
		}
		$page = meit_find_page( $path === $old ? $new : $old, true );
		if ( $page ) {
			$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_safe_redirect( get_permalink( $page ) . ( '' !== $query ? '?' . $query : '' ), $path === $old ? 301 : 302 );
			exit;
		}
	}
}
add_action( 'template_redirect', 'meit_redirect_moved', 1 );

/**
 * Führt ausstehende Aktualisierungen einmal aus.
 */
function meit_run_content_updates() {
	$stand = '2.58.0';
	if ( version_compare( (string) get_option( 'meit_content_updates', '0' ), $stand, '>=' ) ) {
		return;
	}
	// Seit 2.58.0 stehen wieder das leuchtende Logo und die Logo-Farben am Anfang: gespeicherte frühere Standardwerte einmal lösen.
	if ( 'check' === get_theme_mod( 'meit_hero_card' ) ) {
		remove_theme_mod( 'meit_hero_card' );
	}
	if ( 'soft' === get_theme_mod( 'meit_brand_colors' ) ) {
		remove_theme_mod( 'meit_brand_colors' );
	}
	global $wpdb;
	foreach ( meit_update_meta_desc_map() as $old => $new ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", '_meit_meta_desc', $old ) );
		foreach ( $ids as $id ) {
			// Nur wenn der gespeicherte Wert wirklich noch der alte Theme-Text ist.
			if ( get_post_meta( (int) $id, '_meit_meta_desc', true ) === $old ) {
				update_post_meta( (int) $id, '_meit_meta_desc', $new, $old );
			}
		}
	}
	foreach ( meit_update_meta_field_map() as $row ) {
		list( $key, $old, $new ) = $row;
		// Je nach Weg in die Datenbank (Import, Editor) steht „&“ dort als Zeichen oder als „&amp;“: beide Fassungen prüfen.
		$forms = array( array( $old, $new ) );
		if ( false !== strpos( $old, '&' ) ) {
			$forms[] = array( str_replace( '&', '&amp;', $old ), str_replace( '&', '&amp;', $new ) );
		}
		foreach ( $forms as $form ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", $key, $form[0] ) );
			foreach ( $ids as $id ) {
				if ( get_post_meta( (int) $id, $key, true ) === $form[0] ) {
					update_post_meta( (int) $id, $key, wp_slash( $form[1] ), $form[0] );
				}
			}
		}
	}
	foreach ( meit_update_excerpt_map() as $old => $new ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_excerpt = %s", $old ) );
		foreach ( $ids as $id ) {
			// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum des Artikels bleibt.
			$wpdb->update( $wpdb->posts, array( 'post_excerpt' => $new ), array( 'ID' => (int) $id ), array( '%s' ), array( '%d' ) );
			clean_post_cache( (int) $id );
		}
	}
	meit_update_slugs();
	meit_update_neutral_texts();
	meit_update_mdr_packages();
	meit_update_home_video();
	meit_update_home_kurz();
	if ( ! meit_update_neutral_media() ) {
		return;
	}
	if ( ! meit_update_media_files() ) {
		return;
	}
	update_option( 'meit_content_updates', $stand, false );
}
add_action( 'admin_init', 'meit_run_content_updates' );

/**
 * 2.60.3: Ratgeber-Artikel „Videoüberwachung“ genauer (DSGVO und Datenschutzgesetz, Hinweisschild, Ton).
 * Alter Satz => neuer Satz. Ersetzt nur Sätze, die noch wortgleich vom Theme stammen.
 *
 * @return array<string,string>
 */
function meit_update_article_map() {
	return array(
		'das für Bildaufnahmen eigene Regeln enthält (§§ 12 und 13 DSG).'
			=> 'das für Bildaufnahmen eigene Regeln enthält (§§ 12 und 13 DSG). Wie weit diese eigenen Regeln neben der DSGVO gelten, ist umstritten: Das Bundesverwaltungsgericht hat Teile davon 2019 nicht angewendet, und die Datenschutzbehörde hat 2020 angekündigt, Kameras in der Regel direkt nach der DSGVO zu beurteilen. Wer sich an beides hält, ist auf der vorsichtigen Seite.',
		'Für Hausbesitzer und Betriebe kommt es fast immer auf den letzten Punkt an.'
			=> 'Für Hausbesitzer und Betriebe kommt es fast immer auf den letzten Punkt an. In der DSGVO heißt er „berechtigtes Interesse“ (Art. 6 Abs. 1 lit. f).',
		'außer das ist den Betroffenen ohnehin klar (§ 13 Abs. 5 DSG).'
			=> 'außer das ist den Betroffenen ohnehin klar (§ 13 Abs. 5 DSG). Die DSGVO verlangt mehr als den Namen: Wer gefilmt wird, muss unter anderem erfahren, warum gefilmt wird (Art. 13 DSGVO). Laut Wirtschaftskammer geht das in zwei Stufen: das Wichtigste gut lesbar auf dem Schild, alles Weitere zum Beispiel über einen QR-Code oder einen Link.',
		'Das Datenschutzgesetz zählt mitaufgenommenen Ton zur Bildaufnahme (§ 12 Abs. 1 DSG). Für ihn gelten also dieselben Regeln. Brauchen Sie den Ton nicht, schalten Sie das Mikrofon in der App ab.'
			=> 'Meist nicht. Laut Wirtschaftskammer geht eine Tonaufnahme neben dem Video in der Praxis meist über das hinaus, was für den Zweck nötig ist. Fremde Gespräche abzuhören, kann außerdem strafbar sein (§ 120 StGB). Schalten Sie das Mikrofon in der App am besten ab.',
		'RIS: Datenschutzgesetz, §§ 1, 12 und 13: <a'
			=> str_replace( '@@', "\n", 'WKO: Videoüberwachung im Unternehmen: <a href="https://www.wko.at/datenschutz/eu-dsgvo-bildverarbeitung" target="_blank" rel="noopener">wko.at/datenschutz/eu-dsgvo-bildverarbeitung</a></li>@@<!-- /wp:list-item -->@@@@<!-- wp:list-item -->@@<li>Datenschutzbehörde: Newsletter 1/2020 (§§ 12 und 13 DSG und die DSGVO): <a href="https://dsb.gv.at/sites/site0344/media/downloads/newsletter_dsb_1_2020.pdf" target="_blank" rel="noopener">dsb.gv.at/sites/site0344/media/downloads/newsletter_dsb_1_2020.pdf</a></li>@@<!-- /wp:list-item -->@@@@<!-- wp:list-item -->@@<li>RIS: Datenschutzgesetz, §§ 1, 12 und 13: <a' ),
	);
}

/**
 * Setzt die neuen Sätze einmal in den bestehenden Artikel ein (Entwurf oder veröffentlicht). Eigener Merker,
 * damit die übrigen Aktualisierungen nicht noch einmal laufen.
 */
function meit_run_article_updates() {
	if ( version_compare( (string) get_option( 'meit_article_updates', '0' ), '2.60.3', '>=' ) ) {
		return;
	}
	global $wpdb;
	$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_name = %s AND post_status NOT IN ('trash','auto-draft')", 'videoueberwachung-erlaubt' ) );
	foreach ( $posts as $p ) {
		$text = $p->post_content;
		foreach ( meit_update_article_map() as $old => $new ) {
			if ( false === strpos( $text, $new ) ) {
				$text = str_replace( $old, $new, $text );
			}
		}
		if ( $text !== $p->post_content ) {
			// Direkt in der Tabelle: keine neue Revision, das Änderungsdatum bleibt.
			$wpdb->update( $wpdb->posts, array( 'post_content' => $text ), array( 'ID' => (int) $p->ID ) );
			clean_post_cache( (int) $p->ID );
		}
	}
	update_option( 'meit_article_updates', '2.60.3', false );
}
add_action( 'admin_init', 'meit_run_article_updates' );
