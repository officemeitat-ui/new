<?php
/**
 * Hauptmenü: Struktur, Mega-Menü und Ersatzmenü.
 *
 * Im Menü-Editor (Design → Menüs) steuern CSS-Klassen das Aussehen:
 * - "mega"        oberster Punkt öffnet ein breites Mega-Menü mit Spalten
 * - "icon-shield" Symbol vor dem Menüpunkt (alle Namen aus assets/icons)
 * - "badge-neu"   kleines „Neu“-Etikett
 * - "menu-cta"    Menüpunkt als Button (z. B. Kontakt)
 * Ein benutzerdefinierter Link mit der URL "#" wird zur Spaltenüberschrift.
 * Die Beschreibung eines Menüpunkts erscheint im Mega-Menü als Untertitel
 * (Beschreibung unter „Ansicht anpassen“ im Menü-Editor einblenden).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menüstruktur – vom Importer und vom Ersatzmenü verwendet.
 * Seiten werden über ihren Slug gefunden (gleiche Adressen wie auf der bisherigen Website).
 *
 * @return array
 */
function meit_menu_structure() {
	return array(
		array(
			'title'    => 'Firmenkunden',
			'url'      => '#',
			'classes'  => 'mega',
			'children' => array(
				array(
					'title'    => 'Für Ihr Unternehmen',
					'url'      => '#',
					'children' => array(
						array( 'slug' => 'services', 'title' => 'Alle Dienstleistungen', 'classes' => 'icon-layers', 'desc' => 'Laufende IT-Betreuung aus einer Hand' ),
						array( 'slug' => 'ki-im-betrieb', 'title' => 'KI im Betrieb', 'classes' => 'icon-message badge-neu', 'desc' => 'Copilot & ChatGPT richtig einführen' ),
						array( 'slug' => 'it-fuer-ordinationen', 'title' => 'Ordinationen & Praxen', 'classes' => 'icon-stethoscope', 'desc' => 'Praxis-IT ohne Stillstand' ),
						array( 'slug' => 'neugruender', 'title' => 'Neugründer & Start-ups', 'classes' => 'icon-rocket', 'desc' => 'Vom ersten Tag an professionell' ),
						array( 'slug' => 'ratgeber', 'title' => 'IT-Ratgeber', 'classes' => 'icon-graduation', 'desc' => 'Praxistipps zu Sicherheit, Backup & M365' ),
						array( 'slug' => 'it-lexikon', 'title' => 'IT-Lexikon', 'classes' => 'icon-book', 'desc' => 'Fachbegriffe von A bis Z einfach erklärt' ),
					),
				),
				array(
					'title'    => 'IT-Infrastruktur',
					'url'      => '#',
					'children' => array(
						array( 'slug' => 'windows-server-office-365', 'title' => 'Windows Server & Microsoft 365', 'classes' => 'icon-server', 'desc' => 'Einrichtung, Migration, Betreuung' ),
						array( 'slug' => 'microsoft-365-check', 'title' => 'Microsoft-365-Check', 'classes' => 'icon-cloud badge-neu', 'desc' => 'Richtig eingestellt? Zwölf Punkte im Selbsttest' ),
						array( 'slug' => 'netzwerk-wlan-loesungen', 'title' => 'Netzwerk & WLAN', 'classes' => 'icon-network', 'desc' => 'Stabil auch unter Last' ),
						array( 'slug' => 'netzwerk-check', 'title' => 'Netzwerk- & WLAN-Check', 'classes' => 'icon-wifi badge-neu', 'desc' => 'Router, Firewall, WLAN: zwölf Punkte im Selbsttest' ),
						array( 'slug' => 'virtualisierung', 'title' => 'Virtualisierung', 'classes' => 'icon-cpu', 'desc' => 'Hyper-V, weniger Hardware' ),
						array( 'slug' => 'drucker-plotter-service-hallein-salzburg', 'title' => 'Drucker & Plotter', 'classes' => 'icon-printer', 'desc' => 'Verkauf, Wartung, HP-Plotter' ),
						array( 'slug' => 'hardware-verkauf', 'title' => 'Hardware-Verkauf', 'classes' => 'icon-laptop', 'desc' => 'Eingerichtete PCs, Laptops und Server' ),
						array( 'slug' => 'support-ende-check', 'title' => 'Support-Ende-Check', 'classes' => 'icon-calendar-check badge-neu', 'desc' => 'Windows 10, Server 2016: noch Updates?' ),
					),
				),
				array(
					'title'    => 'IT-Sicherheit',
					'url'      => '#',
					'children' => array(
						array( 'slug' => 'edr-mdr-soc', 'title' => 'EDR, MDR & SOC', 'classes' => 'icon-radar badge-neu', 'desc' => 'Angriffe rund um die Uhr erkennen und stoppen' ),
						array( 'slug' => 'securepoint-firewall-it-security', 'title' => 'Firewall & IT-Security', 'classes' => 'icon-shield', 'desc' => 'Securepoint, Virenschutz, Awareness' ),
						array( 'slug' => 'cloud-backup-disaster-recovery', 'title' => 'Cloud Backup & Recovery', 'classes' => 'icon-backup', 'desc' => 'In Stunden wieder arbeitsfähig' ),
						array( 'slug' => 'backup-check', 'title' => 'Backup-Check', 'classes' => 'icon-backup badge-neu', 'desc' => 'Übersteht Ihr Backup den Ernstfall?' ),
						array( 'slug' => 'nis2-check', 'title' => 'NIS2-Check', 'classes' => 'icon-file-check', 'desc' => 'Betrifft Sie das NISG 2026? In 2 Minuten prüfen' ),
						array( 'slug' => 'cyberversicherung', 'title' => 'Cyberversicherung', 'classes' => 'icon-umbrella badge-neu', 'desc' => 'Bereit für den Fragebogen der Versicherung?' ),
						array( 'slug' => 'e-mail-check', 'title' => 'E-Mail-Check', 'classes' => 'icon-mail-check badge-neu', 'desc' => 'SPF, DKIM, DMARC: Ist Ihr Absender fälschbar?' ),
						array( 'slug' => 'it-sicherheit-testen', 'title' => 'Kostenlose Sicherheits-Tools', 'classes' => 'icon-target', 'desc' => 'Website-, E-Mail- und Sicherheits-Check' ),
						array( 'slug' => 'it-risikoanalyse-fuer-unternehmen', 'title' => 'IT-Risikoanalyse', 'classes' => 'icon-search', 'desc' => 'Schwachstellen finden, Prioritäten setzen' ),
						array( 'slug' => 'sicherheitswarnungen', 'title' => 'Aktuelle Warnungen', 'classes' => 'icon-shield-alert badge-neu', 'desc' => 'Live von CERT.at: Was gerade zählt' ),
						array( 'slug' => 'it-notfall', 'title' => 'IT-Notfall', 'classes' => 'icon-alert', 'desc' => 'Sofortmaßnahmen bei Angriff oder Ausfall' ),
					),
				),
				array(
					'title'    => 'Kommunikation',
					'url'      => '#',
					'children' => array(
						array( 'slug' => 'voip-video-kommunikation', 'title' => 'VoIP & Video', 'classes' => 'icon-phone', 'desc' => 'Telefonanlage aus der Cloud' ),
					),
				),
			),
		),
		array(
			'slug'    => 'edr-mdr-soc',
			'title'   => 'Cyber Security',
			'classes' => 'menu-highlight',
		),
		array(
			'slug'     => 'privatkunden',
			'title'    => 'Privatkunden',
			'children' => array(
				array( 'slug' => 'pc-laptop-service', 'title' => 'PC- & Laptop-Service', 'classes' => 'icon-laptop' ),
				array( 'slug' => 'wlan-heimnetzwerke', 'title' => 'WLAN & Heimnetzwerk', 'classes' => 'icon-wifi' ),
				array( 'slug' => 'backup-datensicherheit', 'title' => 'Backup & Datensicherheit', 'classes' => 'icon-backup' ),
				array( 'slug' => 'videoueberwachung-zuhause', 'title' => 'Videoüberwachung zuhause', 'classes' => 'icon-camera' ),
			),
		),
		array(
			'slug'  => 'about',
			'title' => 'Über uns',
		),
		array(
			'slug'    => 'contact',
			'title'   => 'Kontakt',
			'classes' => 'menu-cta',
		),
	);
}

/**
 * Fußzeilen-Menüs als einfache Listen (Ersatz, falls kein Menü zugewiesen ist).
 *
 * @param string $location footer|footer_tools|legal.
 * @return array
 */
function meit_footer_structure( $location ) {
	if ( 'footer_tools' === $location ) {
		return array(
			array( 'slug' => 'it-sicherheit-testen', 'title' => 'Alle kostenlosen Tools' ),
			array( 'slug' => 'it-sicherheitscheck', 'title' => 'IT-Sicherheits-Check' ),
			array( 'slug' => 'phishing-test', 'title' => 'Phishing-Test' ),
			array( 'slug' => 'passwort-check', 'title' => 'Passwort-Check' ),
			array( 'slug' => 'nis2-check', 'title' => 'NIS2-Check' ),
			array( 'slug' => 'e-mail-check', 'title' => 'E-Mail-Check' ),
			array( 'slug' => 'website-check', 'title' => 'Website-Check' ),
			array( 'slug' => 'support-ende-check', 'title' => 'Support-Ende-Check' ),
			array( 'slug' => 'backup-check', 'title' => 'Backup-Check' ),
			array( 'slug' => 'cyberversicherung', 'title' => 'Cyberversicherungs-Check' ),
			array( 'slug' => 'microsoft-365-check', 'title' => 'Microsoft-365-Check' ),
			array( 'slug' => 'netzwerk-check', 'title' => 'Netzwerk- & WLAN-Check' ),
			array( 'slug' => 'sicherheitswarnungen', 'title' => 'Aktuelle Sicherheitswarnungen' ),
			array( 'slug' => 'ratgeber', 'title' => 'IT-Ratgeber' ),
			array( 'slug' => 'it-lexikon', 'title' => 'IT-Lexikon' ),
		);
	}
	if ( 'legal' === $location ) {
		$items = array(
			array( 'slug' => 'impressum', 'title' => 'Impressum' ),
			array( 'slug' => 'dsgvo', 'title' => 'Datenschutz' ),
			array( 'slug' => 'cookie-richtlinie', 'title' => 'Cookie-Richtlinie' ),
			array( 'slug' => 'agb-unternehmen', 'title' => 'AGB Unternehmen' ),
			array( 'slug' => 'agb-privatkunden', 'title' => 'AGB Privatkunden' ),
		);
		$consent = meit_consent_link();
		if ( $consent ) {
			array_splice( $items, 3, 0, array( $consent ) );
		}
		return $items;
	}
	return array(
		array( 'slug' => 'it-notfall', 'title' => 'IT-Notfall: Sofort-Hilfe' ),
		array( 'slug' => 'edr-mdr-soc', 'title' => 'EDR, MDR & SOC' ),
		array( 'slug' => 'securepoint-firewall-it-security', 'title' => 'Firewall & IT-Security' ),
		array( 'slug' => 'cloud-backup-disaster-recovery', 'title' => 'Cloud Backup & Recovery' ),
		array( 'slug' => 'windows-server-office-365', 'title' => 'Windows Server & Microsoft 365' ),
		array( 'slug' => 'ki-im-betrieb', 'title' => 'KI im Betrieb' ),
		array( 'slug' => 'netzwerk-wlan-loesungen', 'title' => 'Netzwerk & WLAN' ),
		array( 'slug' => 'it-risikoanalyse-fuer-unternehmen', 'title' => 'IT-Risikoanalyse' ),
		array( 'slug' => 'hardware-verkauf', 'title' => 'Hardware-Verkauf' ),
		array( 'slug' => 'it-fuer-ordinationen', 'title' => 'IT für Ordinationen' ),
		array( 'slug' => 'privatkunden', 'title' => 'Privatkunden' ),
		array( 'slug' => 'it-betreuung-tennengau', 'title' => 'Einsatzgebiet' ),
		array( 'slug' => 'services', 'title' => 'Alle Dienstleistungen' ),
	);
}

/**
 * Einmalige Umstellung (ab 2.9.1): Die Fußzeile hat eine eigene Spalte „Selbst testen & Wissen“.
 * Stammt das Leistungs-Menü aus dem Inhalts-Import („ME-IT Leistungen“), wandern Tools, Ratgeber und
 * Lexikon in ein neues Menü an dieser Stelle; „Alle Dienstleistungen“ kommt ans Ende. Selbst angelegte
 * Menüs und eine bereits belegte neue Stelle bleiben unberührt.
 */
function meit_footer_split_menus() {
	if ( get_option( 'meit_footer_split' ) ) {
		return;
	}
	update_option( 'meit_footer_split', 1 );
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( empty( $locations['footer'] ) || ! empty( $locations['footer_tools'] ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( $locations['footer'] );
	if ( ! $menu || 'ME-IT Leistungen' !== $menu->name ) {
		return;
	}
	$tools = wp_list_pluck( meit_footer_structure( 'footer_tools' ), 'slug' );
	$moved = 0;
	$pages = array();
	$last  = 0;
	foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $item ) {
		$slug = 'page' === $item->object ? get_post_field( 'post_name', (int) $item->object_id ) : '';
		if ( in_array( $slug, $tools, true ) ) {
			wp_delete_post( $item->ID, true );
			++$moved;
		} else {
			$pages[] = $slug;
			$last    = max( $last, (int) $item->menu_order );
		}
	}
	if ( ! $moved ) {
		return;
	}
	$services = meit_page_by_slug( 'services' );
	if ( $services && ! in_array( 'services', $pages, true ) ) {
		wp_update_nav_menu_item(
			$menu->term_id,
			0,
			array(
				'menu-item-title'     => 'Alle Dienstleistungen',
				'menu-item-status'    => 'publish',
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $services->ID,
				'menu-item-position'  => $last + 1,
			)
		);
	}
	$existing = wp_get_nav_menu_object( 'ME-IT Selbst testen & Wissen' );
	$new_id   = $existing ? (int) $existing->term_id : wp_create_nav_menu( 'ME-IT Selbst testen & Wissen' );
	if ( is_wp_error( $new_id ) || ! $new_id ) {
		return;
	}
	if ( ! $existing ) {
		$position = 0;
		foreach ( meit_footer_structure( 'footer_tools' ) as $entry ) {
			$page = meit_page_by_slug( $entry['slug'] );
			if ( ! $page ) {
				continue;
			}
			wp_update_nav_menu_item(
				$new_id,
				0,
				array(
					'menu-item-title'     => $entry['title'],
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $page->ID,
					'menu-item-position'  => ++$position,
				)
			);
		}
	}
	$locations['footer_tools'] = (int) $new_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}
add_action( 'init', 'meit_footer_split_menus', 20 );

/**
 * Seite per Slug finden (nur veröffentlichte).
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function meit_page_by_slug( $slug ) {
	static $cache = array();
	if ( ! array_key_exists( $slug, $cache ) ) {
		$cache[ $slug ] = meit_find_page( $slug, true );
	}
	return $cache[ $slug ];
}

/**
 * Walker für Haupt- und Mega-Menü.
 */
class Meit_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * Untermenü öffnen.
	 *
	 * @param string   $output Ausgabe.
	 * @param int      $depth  Tiefe.
	 * @param stdClass $args   Argumente.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu sub-menu--level-' . ( (int) $depth + 1 ) . '">';
	}

	/**
	 * Menüpunkt ausgeben.
	 *
	 * @param string   $output            Ausgabe.
	 * @param WP_Post  $item              Menüpunkt.
	 * @param int      $depth             Tiefe.
	 * @param stdClass $args              Argumente.
	 * @param int      $current_object_id Aktuelles Objekt.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $current_object_id = 0 ) {
		$classes      = empty( $item->classes ) ? array() : array_filter( (array) $item->classes );
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$is_current   = in_array( 'current-menu-item', $classes, true ) || in_array( 'current_page_item', $classes, true );
		$url          = isset( $item->url ) ? trim( (string) $item->url ) : '';
		$is_heading   = ( '#' === $url || '' === $url );

		$icon  = '';
		$badge = '';
		foreach ( $classes as $c ) {
			if ( 0 === strpos( $c, 'icon-' ) ) {
				$icon = meit_icon( substr( $c, 5 ), 'menu-icon' );
			} elseif ( 0 === strpos( $c, 'badge-' ) ) {
				$badge = '<span class="menu-badge">' . esc_html( ucfirst( substr( $c, 6 ) ) ) . '</span>';
			}
		}

		$li_classes = array_merge( array( 'menu-item', 'menu-item-' . $item->ID ), $classes );
		$output    .= '<li class="' . esc_attr( implode( ' ', array_unique( $li_classes ) ) ) . '">';

		$title = apply_filters( 'the_title', $item->title, $item->ID );
		$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth );
		$desc  = ( $depth > 0 && '' !== trim( (string) $item->description ) ) ? '<span class="menu-desc">' . esc_html( trim( $item->description ) ) . '</span>' : '';

		if ( $is_heading && 0 === $depth ) {
			$output .= '<button type="button" class="menu-link menu-parent" aria-expanded="false">' . esc_html( $title ) . meit_icon( 'chevron-down', 'menu-chevron' ) . '</button>';
		} elseif ( $is_heading ) {
			$output .= '<span class="menu-heading">' . esc_html( $title ) . '</span>';
		} else {
			$atts = array(
				'class' => 'menu-link',
				'href'  => $url,
			);
			if ( ! empty( $item->target ) ) {
				$atts['target'] = $item->target;
			}
			if ( ! empty( $item->xfn ) ) {
				$atts['rel'] = $item->xfn;
			}
			if ( $is_current ) {
				$atts['aria-current'] = 'page';
			}
			$attr_html = '';
			foreach ( $atts as $k => $v ) {
				$attr_html .= ' ' . $k . '="' . ( 'href' === $k ? esc_url( $v ) : esc_attr( $v ) ) . '"';
			}
			$output .= '<a' . $attr_html . '>' . $icon . '<span class="menu-text"><span class="menu-title">' . esc_html( $title ) . $badge . '</span>' . $desc . '</span></a>';
			if ( $has_children && 0 === $depth ) {
				/* translators: %s: Menüpunkt */
				$output .= '<button type="button" class="submenu-toggle" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Untermenü %s öffnen', 'meit' ), $title ) ) . '">' . meit_icon( 'chevron-down', 'menu-chevron' ) . '</button>';
			}
		}
	}
}

/**
 * Menü-Objekte aus der Struktur erzeugen (für das Ersatzmenü ohne zugewiesenes Menü).
 *
 * @param array $structure Struktur.
 * @param int   $parent    Elternelement.
 * @param int   $counter   Laufnummer.
 * @return array
 */
function meit_structure_to_items( $structure, $parent = 0, &$counter = 0 ) {
	$items   = array();
	$current = is_singular() ? get_queried_object_id() : 0;
	foreach ( $structure as $entry ) {
		$url       = '#';
		$object_id = 0;
		if ( ! empty( $entry['slug'] ) ) {
			$page = meit_page_by_slug( $entry['slug'] );
			if ( ! $page || ( 'ratgeber' === $entry['slug'] && function_exists( 'meit_blog_has_posts' ) && ! meit_blog_has_posts() ) ) {
				continue;
			}
			$url       = get_permalink( $page );
			$object_id = $page->ID;
		} elseif ( ! empty( $entry['url'] ) ) {
			$url = $entry['url'];
		}
		++$counter;
		$id      = 900000 + $counter;
		$classes = empty( $entry['classes'] ) ? array() : explode( ' ', $entry['classes'] );
		if ( $object_id && $object_id === $current ) {
			$classes[] = 'current-menu-item';
		}
		$children = array();
		if ( ! empty( $entry['children'] ) ) {
			$children = meit_structure_to_items( $entry['children'], $id, $counter );
			if ( ! $children ) {
				continue;
			}
			$classes[] = 'menu-item-has-children';
		}
		$items[]  = (object) array(
			'ID'               => $id,
			'db_id'            => $id,
			'menu_item_parent' => $parent,
			'object_id'        => $object_id,
			'object'           => 'page',
			'type'             => $object_id ? 'post_type' : 'custom',
			'title'            => $entry['title'],
			'url'              => $url,
			'target'           => '',
			'attr_title'       => '',
			'description'      => isset( $entry['desc'] ) ? $entry['desc'] : '',
			'classes'          => $classes,
			'xfn'              => '',
			'current'          => false,
		);
		$items    = array_merge( $items, $children );
	}
	return $items;
}

/**
 * Ersatz-Hauptmenü, solange unter Design → Menüs nichts zugewiesen ist.
 *
 * @param array $args Argumente von wp_nav_menu().
 */
function meit_primary_menu_fallback( $args ) {
	$items = meit_structure_to_items( meit_menu_structure() );
	if ( ! $items ) {
		return;
	}
	$walker = new Meit_Nav_Walker();
	$args   = (object) array_merge(
		(array) $args,
		array(
			'walker'      => $walker,
			'before'      => '',
			'after'       => '',
			'link_before' => '',
			'link_after'  => '',
		)
	);
	echo '<ul id="primary-menu" class="menu">' . walk_nav_menu_tree( $items, 3, $args ) . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Link „Cookie-Einstellungen“, wenn ein Cookie-Plugin aktiv ist, das ihn braucht.
 * Real Cookie Banner öffnet seinen Dialog bei Links auf #consent-change (so auch auf der bisherigen Website).
 * Eigener Link oder anderes Plugin: Filter `meit_consent_link` (Array mit title/url oder false).
 *
 * @return array|false
 */
function meit_consent_link() {
	$link = meit_rcb_active() ? array(
		'title' => __( 'Cookie-Einstellungen', 'meit' ),
		'url'   => '#consent-change',
	) : false;
	return apply_filters( 'meit_consent_link', $link );
}

/**
 * Ist Real Cookie Banner (frei oder Pro) aktiv?
 *
 * Dann bekommen Karte und strukturierte Daten das Attribut consent-skip-blocker="1":
 * Der Content Blocker des Plugins sucht Google-Maps-Adressen im HTML und hätte sonst
 * die Adresse der 2-Klick-Karte und die Karten-Angabe in den strukturierten Daten
 * umbenannt (Karte lädt dann nicht, Suchmaschinen sehen die Firmendaten nicht).
 * Filter `meit_rcb_active` zum Erzwingen oder Abschalten.
 *
 * @return bool
 */
function meit_rcb_active() {
	static $rcb = null;
	if ( null === $rcb ) {
		$plugins = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$rcb = false;
		foreach ( $plugins as $plugin ) {
			if ( 0 === strpos( (string) $plugin, 'real-cookie-banner' ) ) {
				$rcb = true;
				break;
			}
		}
	}
	return (bool) apply_filters( 'meit_rcb_active', $rcb );
}

/**
 * Attribut, mit dem Real Cookie Banner ein Element nicht blockiert (leer ohne das Plugin).
 *
 * @return string
 */
function meit_rcb_skip_attr() {
	return meit_rcb_active() ? ' consent-skip-blocker="1"' : '';
}

/**
 * Einfaches Fußzeilen-Menü (zugewiesen oder Ersatz).
 *
 * @param string $location footer|legal.
 */
function meit_footer_menu( $location ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => 'footer-menu',
				'depth'          => 1,
			)
		);
		return;
	}
	echo '<ul class="footer-menu">';
	foreach ( meit_footer_structure( $location ) as $entry ) {
		if ( empty( $entry['slug'] ) ) {
			if ( ! empty( $entry['url'] ) ) {
				$is_hash = 0 === strpos( $entry['url'], '#' );
				printf( '<li><a href="%s"%s>%s</a></li>', $is_hash ? esc_attr( $entry['url'] ) : esc_url( $entry['url'] ), $is_hash ? ' role="button"' : '', esc_html( $entry['title'] ) );
			}
			continue;
		}
		$page = meit_page_by_slug( $entry['slug'] );
		if ( $page && ( 'ratgeber' !== $entry['slug'] || ! function_exists( 'meit_blog_has_posts' ) || meit_blog_has_posts() ) ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $entry['title'] ) );
		}
	}
	echo '</ul>';
}

/**
 * Seite per Slug finden – nur echte Seiten. get_page_by_path() liefert bei gleicher Adresse
 * auch Bilder (Anhänge) zurück; das darf beim Import und in Menüs nicht passieren.
 *
 * @param string $slug           Slug.
 * @param bool   $published_only Nur veröffentlichte Seiten.
 * @return WP_Post|null
 */
function meit_find_page( $slug, $published_only = false ) {
	$posts = get_posts(
		array(
			'post_type'        => 'page',
			'name'             => $slug,
			'post_status'      => $published_only ? 'publish' : array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'numberposts'      => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	return $posts ? $posts[0] : null;
}
