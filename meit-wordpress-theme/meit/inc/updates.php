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
 * des Themes; die Adresse der Firewall-Seite bleibt gleich.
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
 * Führt ausstehende Aktualisierungen einmal aus.
 */
function meit_run_content_updates() {
	$stand = '2.55.1';
	if ( version_compare( (string) get_option( 'meit_content_updates', '0' ), $stand, '>=' ) ) {
		return;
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
	meit_update_neutral_texts();
	meit_update_mdr_packages();
	if ( ! meit_update_neutral_media() ) {
		return;
	}
	if ( ! meit_update_media_files() ) {
		return;
	}
	update_option( 'meit_content_updates', $stand, false );
}
add_action( 'admin_init', 'meit_run_content_updates' );
