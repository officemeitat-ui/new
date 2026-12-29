<?php
/**
 * Vorlagen-Funktionen: Logo, Seitenkopf, Brotkrumen, Kontaktband.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Logo: das Original-Logo von ME-IT (Ring, Schriftzug, „sicher | innovativ | persönlich“)
 * als unveränderte Bilddatei. Ein im Customizer gesetztes Logo hat Vorrang.
 *
 * @param string $context header|footer|intro – steuert nur das Laden (eager/lazy).
 */
function meit_logo( $context = 'header' ) {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	$name = meit_opt( 'company' );
	printf(
		'<a class="site-logo" href="%1$s" rel="home">%2$s</a>',
		esc_url( home_url( '/' ) ),
		meit_logo_img( $context, sprintf( /* translators: %s: Firmenname */ __( 'Zur Startseite von %s', 'meit' ), $name ) )
	);
}

/**
 * Original-Logo als <img>.
 *
 * @param string $context header|footer|intro.
 * @param string $alt     Alternativtext.
 * @return string
 */
function meit_logo_img( $context = 'header', $alt = '' ) {
	$base  = MEIT_URI . '/assets/img/me-it-logo';
	$sizes = 'intro' === $context ? '260px' : ( 'footer' === $context ? '180px' : '100px' );
	$html  = sprintf(
		'<img class="site-logo__img" src="%1$s-400.png" srcset="%1$s-400.png 400w, %1$s-800.png 800w" sizes="%2$s" width="400" height="293" alt="%3$s"%4$s>',
		esc_url( $base ),
		$sizes,
		esc_attr( $alt ),
		'footer' === $context ? ' loading="lazy" decoding="async"' : ' decoding="async"'
	);
	// Dunkle Ansicht: dasselbe Logo als Negativ („-IT“ und Slogan hell statt grau). Wird nur geladen, wenn sichtbar.
	if ( function_exists( 'meit_scheme_mode' ) && 'off' !== meit_scheme_mode() ) {
		$html .= sprintf(
			'<img class="site-logo__img site-logo__img--dark" src="%1$s-dunkel-400.png" srcset="%1$s-dunkel-400.png 400w, %1$s-dunkel-800.png 800w" sizes="%2$s" width="400" height="293" alt="%3$s" loading="lazy" decoding="async">',
			esc_url( $base ),
			$sizes,
			esc_attr( $alt )
		);
	}
	return $html;
}

/**
 * Original-Logo als kleines Bild in Grafiken (Status-Karte, Radar) – dort, wo das Zeichen für ME-IT steht.
 * Ein im Customizer gesetztes Logo hat Vorrang, sonst die unveränderte Originaldatei.
 *
 * @param string $class Klasse.
 * @return string
 */
function meit_logo_badge( $class ) {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( $id ) {
		$img = wp_get_attachment_image(
			$id,
			'medium',
			false,
			array(
				'class'    => $class,
				'alt'      => '',
				'sizes'    => '120px',
				'decoding' => 'async',
				'loading'  => false,
			)
		);
		if ( $img ) {
			return $img;
		}
	}
	$base = MEIT_URI . '/assets/img/me-it-logo';
	return sprintf(
		'<img class="%1$s" src="%2$s-400.png" srcset="%2$s-400.png 400w, %2$s-800.png 800w" sizes="120px" width="400" height="293" alt="" decoding="async">',
		esc_attr( $class ),
		esc_url( $base )
	);
}

/**
 * Bildmarke: der Power-Ring aus dem ME-IT-Logo, exakt nach dem Original vermessen
 * (Ring mit waagrecht abgeschnittener Öffnung rechts, Ein-Schalter oben).
 * Zentriert, damit sich der Ring als Gestaltungselement sauber drehen kann.
 *
 * @param string $class Klasse.
 * @return string
 */
function meit_logo_mark( $class = 'site-logo__mark' ) {
	return '<svg class="' . esc_attr( $class ) . '" viewBox="-12 43 1320 1320" fill="currentColor" aria-hidden="true" focusable="false"><path d="M600 158.1A547 547 0 1 0 1044.3 1080H949.9A483 483 0 1 1 600 222.4Z"/><path d="M717 160.4A547 547 0 0 1 1082 370H997.9A483 483 0 0 0 717 225Z"/><path d="M627 48h64v289h-64z"/></svg>';
}

/**
 * Seitenkopf-Variante bestimmen.
 *
 * @param int $post_id Seite.
 * @return string
 */
function meit_hero_style( $post_id ) {
	$style = $post_id ? (string) get_post_meta( $post_id, '_meit_hero_style', true ) : '';
	// Nur bekannte Varianten – ein fremder Wert im Feld fällt auf „Automatisch“ zurück.
	if ( ! in_array( $style, array( 'default', 'home', 'security', 'light', 'none' ), true ) ) {
		$style = '';
	}
	if ( '' === $style ) {
		$style = ( (int) get_option( 'page_on_front' ) === (int) $post_id && $post_id ) ? 'home' : 'default';
	}
	$page_template = $post_id ? get_page_template_slug( $post_id ) : '';
	if ( 'page-templates/template-landing.php' === $page_template ) {
		$style = 'none';
	} elseif ( 'page-templates/template-legal.php' === $page_template ) {
		$style = 'light';
	}
	return $style;
}

/**
 * Symbol einer Seite aus der Menüstruktur (z. B. icon-shield).
 *
 * @param WP_Post $post Seite.
 * @return string Symbolname oder ''.
 */
function meit_page_icon( $post ) {
	$map  = array();
	$walk = function ( $items ) use ( &$walk, &$map ) {
		foreach ( $items as $it ) {
			if ( ! empty( $it['slug'] ) && ! empty( $it['classes'] ) && preg_match( '/icon-([a-z0-9-]+)/', $it['classes'], $m ) ) {
				$map[ $it['slug'] ] = $m[1];
			}
			if ( ! empty( $it['children'] ) ) {
				$walk( $it['children'] );
			}
		}
	};
	$walk( meit_menu_structure() );
	return isset( $map[ $post->post_name ] ) ? $map[ $post->post_name ] : '';
}

/**
 * Die kostenlosen Selbsttests (Seiten-Slugs) – für Brotkrumen, Schema (WebApplication) und llms.txt.
 *
 * @return string[]
 */
function meit_tool_slugs() {
	return (array) apply_filters( 'meit_breadcrumb_tools', array( 'it-sicherheitscheck', 'phishing-test', 'passwort-check', 'nis2-check', 'e-mail-check', 'website-check', 'support-ende-check', 'backup-check', 'microsoft-365-check', 'netzwerk-check', 'cyberversicherung' ) );
}

/**
 * Übergeordnete Seite für Brotkrumen (die Seiten liegen flach, die Ordnung kommt aus dem Menü).
 *
 * @param WP_Post $post Seite.
 * @return WP_Post|null
 */
function meit_breadcrumb_parent( $post ) {
	if ( $post->post_parent ) {
		return get_post( $post->post_parent );
	}
	$slug = $post->post_name;
	// Wissensseiten stehen für sich (Startseite › IT-Lexikon statt unter „Dienstleistungen“).
	if ( in_array( $slug, (array) apply_filters( 'meit_breadcrumb_standalone', array( 'ratgeber', 'it-lexikon', 'it-sicherheit-testen' ) ), true ) ) {
		return null;
	}
	// Selbsttests hängen unter der Übersicht „IT-Sicherheit selbst testen“ (falls es sie gibt).
	// Die Seite mit den Sicherheitswarnungen steht dort ebenfalls in der Liste, ist aber kein Selbsttest.
	if ( in_array( $slug, array_merge( meit_tool_slugs(), array( 'sicherheitswarnungen' ) ), true ) ) {
		$tools = meit_page_by_slug( 'it-sicherheit-testen' );
		if ( $tools ) {
			return $tools;
		}
	}
	foreach ( meit_menu_structure() as $top ) {
		if ( empty( $top['children'] ) ) {
			continue;
		}
		$found = false;
		$walk  = function ( $items ) use ( &$walk, &$found, $slug ) {
			foreach ( $items as $it ) {
				if ( isset( $it['slug'] ) && $it['slug'] === $slug ) {
					$found = true;
				}
				if ( ! empty( $it['children'] ) ) {
					$walk( $it['children'] );
				}
			}
		};
		$walk( $top['children'] );
		if ( $found ) {
			$parent_slug = ! empty( $top['slug'] ) ? $top['slug'] : 'services';
			if ( $parent_slug === $slug ) {
				return null;
			}
			return meit_page_by_slug( $parent_slug );
		}
	}
	return null;
}

/**
 * Brotkrumen-Daten.
 *
 * @return array Liste aus [ 'name' => …, 'url' => … ].
 */
function meit_breadcrumb_items() {
	$items = array(
		array(
			'name' => __( 'Startseite', 'meit' ),
			'url'  => home_url( '/' ),
		),
	);
	if ( is_front_page() ) {
		return array();
	}
	if ( is_page() ) {
		$post   = get_queried_object();
		$parent = meit_breadcrumb_parent( $post );
		if ( $parent && (int) $parent->ID !== (int) get_option( 'page_on_front' ) ) {
			$items[] = array(
				'name' => get_the_title( $parent ),
				'url'  => get_permalink( $parent ),
			);
		}
		$items[] = array(
			'name' => get_the_title( $post ),
			'url'  => get_permalink( $post ),
		);
	} elseif ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array(
				'name' => get_the_title( $blog ),
				'url'  => get_permalink( $blog ),
			);
		}
		$items[] = array(
			'name' => get_the_title(),
			'url'  => get_permalink(),
		);
	} elseif ( is_home() ) {
		$items[] = array(
			'name' => single_post_title( '', false ),
			'url'  => get_permalink( (int) get_option( 'page_for_posts' ) ),
		);
	} elseif ( is_archive() ) {
		$blog = is_category() ? (int) get_option( 'page_for_posts' ) : 0;
		if ( $blog ) {
			$items[] = array(
				'name' => get_the_title( $blog ),
				'url'  => get_permalink( $blog ),
			);
		}
		$items[] = array(
			'name' => wp_strip_all_tags( get_the_archive_title() ),
			'url'  => '',
		);
	} elseif ( is_search() ) {
		$items[] = array(
			'name' => __( 'Suche', 'meit' ),
			'url'  => '',
		);
	} elseif ( is_404() ) {
		$items[] = array(
			'name' => __( 'Seite nicht gefunden', 'meit' ),
			'url'  => '',
		);
	}
	return $items;
}

/**
 * Brotkrumen ausgeben.
 */
function meit_breadcrumbs() {
	$items = meit_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		return;
	}
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Brotkrumen-Navigation', 'meit' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		if ( $i === $last || '' === $item['url'] ) {
			echo '<li><span aria-current="page">' . esc_html( $item['name'] ) . '</span></li>';
		} else {
			echo '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/**
 * Buttons des Seitenkopfs.
 *
 * @param int $post_id Seite.
 * @return array
 */
function meit_hero_buttons( $post_id ) {
	$contact = meit_page_by_slug( 'contact' );
	$buttons = array();
	$t1      = $post_id ? get_post_meta( $post_id, '_meit_cta1_text', true ) : '';
	$u1      = $post_id ? get_post_meta( $post_id, '_meit_cta1_url', true ) : '';
	$t2      = $post_id ? get_post_meta( $post_id, '_meit_cta2_text', true ) : '';
	$u2      = $post_id ? get_post_meta( $post_id, '_meit_cta2_url', true ) : '';
	if ( $t1 ) {
		$buttons[] = array( $t1, $u1 ? $u1 : ( $contact ? get_permalink( $contact ) : '#kontakt' ), 'primary' );
	} else {
		$buttons[] = array( __( 'Beratung vereinbaren', 'meit' ), $contact ? get_permalink( $contact ) : '#kontakt', 'primary' );
	}
	if ( $t2 ) {
		$buttons[] = array( $t2, $u2 ? $u2 : meit_phone_href(), 'ghost' );
	} else {
		$buttons[] = array( meit_opt( 'phone' ), meit_phone_href(), 'ghost phone' );
	}
	return $buttons;
}

/**
 * Grafiken für den Security-Seitenkopf (Schlüssel => Name im Editor).
 *
 * @return array
 */
function meit_hero_visuals() {
	return array(
		'radar'    => __( 'Radar + SOC-Protokoll (EDR, MDR & SOC)', 'meit' ),
		'notfall'  => __( 'IT-Notfall: erste Schritte zum Abhaken', 'meit' ),
		'check'    => __( 'Sicherheits-Check: Ergebnis-Ring', 'meit' ),
		'phishing' => __( 'Phishing: verdächtige Mail mit Warnzeichen', 'meit' ),
		'passwort' => __( 'Passwort: schwach gegen stark', 'meit' ),
		'nis2'     => __( 'NIS2: Einstufung in drei Schritten', 'meit' ),
		'mail'     => __( 'E-Mail-Check: SPF, DKIM und DMARC', 'meit' ),
		'web'      => __( 'Website-Check: HTTPS, HSTS und Schutz-Header', 'meit' ),
		'lifecycle' => __( 'Support-Ende-Check: Windows, Server, Office', 'meit' ),
		'warnungen' => __( 'Sicherheitslage live: neueste Warnungen von CERT.at', 'meit' ),
		'backup'    => __( 'Backup-Check: 3-2-1-1-0 und Dauer der Wiederherstellung', 'meit' ),
		'cyber'     => __( 'Cyberversicherung: Fragebogen mit Ampel', 'meit' ),
		'm365'      => __( 'Microsoft-365-Check: Einstellungen mit Ampel', 'meit' ),
		'netz'      => __( 'Netzwerk- & WLAN-Check: Router, WLAN und Netzbereiche', 'meit' ),
		'ring'      => __( 'Leistung: eigene Grafik im offenen Logo-Ring', 'meit' ),
		'ki'        => __( 'KI im Betrieb: Was darf hinein?', 'meit' ),
		'tools'    => __( 'Werkzeugkasten: alle kostenlosen Tools', 'meit' ),
		'profil'   => __( 'Über uns: Visitenkarte mit Eckdaten', 'meit' ),
		'kontakt'  => __( 'Kontakt: Erreichbarkeit und Öffnungszeiten', 'meit' ),
		'gebiet'   => __( 'Einsatzgebiet: Umkreis ab Hallein mit den Orten', 'meit' ),
		'ratgeber' => __( 'Ratgeber: die drei neuesten Artikel', 'meit' ),
		'lexikon'  => __( 'IT-Lexikon: Begriff der Woche', 'meit' ),
	);
}

/**
 * Eingestellte Grafik des Seitenkopfs: Feld „Grafik im Seitenkopf“, sonst passend zur Seite (Adresse).
 *
 * @param WP_Post|null $post    Seite.
 * @param string       $context 'security' oder 'default' (Seitenkopf-Stil).
 * @return string Schlüssel, 'none', 'photo' oder ''.
 */
function meit_hero_visual_setting( $post, $context = 'default' ) {
	$visual = $post ? (string) get_post_meta( $post->ID, '_meit_hero_visual', true ) : '';
	if ( '' === $visual && $post ) {
		$by_slug = array(
			'it-notfall'           => 'notfall',
			'it-sicherheitscheck'  => 'check',
			'phishing-test'        => 'phishing',
			'passwort-check'       => 'passwort',
			'nis2-check'           => 'nis2',
			'e-mail-check'         => 'mail',
			'website-check'        => 'web',
			'support-ende-check'   => 'lifecycle',
			'sicherheitswarnungen' => 'warnungen',
			'backup-check'         => 'backup',
			'cyberversicherung'    => 'cyber',
			'microsoft-365-check'  => 'm365',
			'netzwerk-check'       => 'netz',
			'ki-im-betrieb'        => 'ki',
			'it-sicherheit-testen' => 'tools',
			'about'                => 'profil',
			'ueber-uns'            => 'profil',
			'contact'              => 'kontakt',
			'kontakt'              => 'kontakt',
			'it-betreuung-tennengau' => 'gebiet',
			'einsatzgebiet'        => 'gebiet',
			'ratgeber'             => 'ratgeber',
			'it-lexikon'           => 'lexikon',
		);
		// Leistungsseiten: eigene Grafik im offenen Logo-Ring (inc/ringbild.php).
		$ring   = meit_leistung_seiten();
		$visual = ! empty( $ring[ $post->post_name ] ) ? 'ring' : ( isset( $by_slug[ $post->post_name ] ) ? $by_slug[ $post->post_name ] : '' );
	}
	return (string) apply_filters( 'meit_hero_visual', $visual, $post, $context );
}

/**
 * Welche Grafik der Seitenkopf einer Seite rechts zeigt.
 * Reihenfolge: Feld „Grafik im Seitenkopf“, sonst passend zur Seite (Adresse),
 * sonst im Security-Kopf das Radar und im Standard-Kopf keine Grafik (dann Symbol oder nur Text).
 *
 * @param WP_Post|int|null $post    Seite.
 * @param string           $context 'security' oder 'default' (Seitenkopf-Stil).
 * @return string Schlüssel aus meit_hero_visuals() oder '' für keine Grafik.
 */
function meit_hero_visual( $post, $context = 'security' ) {
	$post    = $post ? get_post( $post ) : null;
	$visuals = meit_hero_visuals();
	$visual  = meit_hero_visual_setting( $post, $context );
	if ( 'none' === $visual || 'photo' === $visual ) {
		return '';
	}
	if ( isset( $visuals[ $visual ] ) ) {
		return $visual;
	}
	return 'security' === $context ? 'radar' : '';
}

/**
 * Foto-Kopf: Das Beitragsbild ist ein echtes Foto und soll frei zu sehen sein
 * (kein Symbol, rechts kaum abgedunkelt, am Handy als Bildstreifen unter dem Text).
 *
 * @param WP_Post|int|null $post Seite.
 * @return bool
 */
function meit_hero_is_photo( $post ) {
	$post = $post ? get_post( $post ) : null;
	return $post && has_post_thumbnail( $post ) && 'photo' === meit_hero_visual_setting( $post, 'default' );
}

/**
 * Grafik des Seitenkopfs ausgeben.
 *
 * @param WP_Post|int|null $post    Seite.
 * @param string           $context 'security' oder 'default'.
 * @return bool true, wenn eine Grafik ausgegeben wurde.
 */
function meit_hero_visual_part( $post, $context = 'security' ) {
	$visual = meit_hero_visual( $post, $context );
	$file   = MEIT_DIR . '/template-parts/hero-visual-' . $visual . '.php';
	if ( ! preg_match( '/^[a-z0-9-]+$/', (string) $visual ) || ! file_exists( $file ) ) {
		return false;
	}
	include $file;
	return true;
}

/**
 * Überschrift und Dachzeile der Startseite, wie sie der Import setzt.
 * Fehlen die Felder auf der Startseite (z. B. weil sie leer gespeichert wurden), springt der
 * Seitenkopf darauf zurück, statt den Seitennamen „Startseite“ als große Überschrift zu zeigen.
 *
 * @return array title, kicker
 */
function meit_home_hero_defaults() {
	return (array) apply_filters(
		'meit_home_hero_defaults',
		array(
			'title'  => __( 'IT-Betreuung für Salzburg & Tennengau, die <em>einfach funktioniert</em>.', 'meit' ),
			'kicker' => __( 'IT-Dienstleister aus Hallein', 'meit' ),
		)
	);
}

/**
 * Ist der Seitentitel nur ein Name für die Startseite („Startseite“, „Home“ …)?
 *
 * @param string $title Seitentitel.
 * @return bool
 */
function meit_is_generic_home_title( $title ) {
	$t = strtolower( trim( wp_strip_all_tags( (string) $title ) ) );
	return in_array( $t, array( '', 'startseite', 'home', 'start', 'homepage', 'willkommen' ), true );
}

/**
 * Seitenkopf (Hero) ausgeben.
 *
 * @param array $args Überschreibungen: title, lead, kicker, style, buttons, post_id (Felder/Bild einer anderen Seite).
 */
function meit_hero( $args = array() ) {
	$post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : ( is_singular() ? get_queried_object_id() : 0 );
	$post    = $post_id ? get_post( $post_id ) : null;
	$style   = isset( $args['style'] ) ? $args['style'] : meit_hero_style( $post_id );
	if ( 'none' === $style ) {
		return;
	}

	$title  = isset( $args['title'] ) ? $args['title'] : '';
	$lead   = isset( $args['lead'] ) ? $args['lead'] : '';
	$kicker = isset( $args['kicker'] ) ? $args['kicker'] : '';
	if ( $post ) {
		$title = $title ? $title : (string) get_post_meta( $post_id, '_meit_hero_title', true );
		// Startseite ohne eigene Überschrift/Dachzeile: nicht „Startseite“ groß hinschreiben,
		// sondern die Standard-Überschrift und -Dachzeile zeigen.
		if ( (int) get_option( 'page_on_front' ) === $post_id && meit_is_generic_home_title( get_the_title( $post ) ) ) {
			$home   = meit_home_hero_defaults();
			$title  = $title ? $title : ( isset( $home['title'] ) ? (string) $home['title'] : '' );
			$kicker = $kicker ? $kicker : (string) get_post_meta( $post_id, '_meit_kicker', true );
			$kicker = $kicker ? $kicker : ( isset( $home['kicker'] ) ? (string) $home['kicker'] : '' );
		}
		$title  = $title ? $title : get_the_title( $post );
		$lead   = $lead ? $lead : (string) get_post_meta( $post_id, '_meit_hero_lead', true );
		$lead   = $lead ? $lead : ( has_excerpt( $post ) ? get_the_excerpt( $post ) : '' );
		$kicker = $kicker ? $kicker : (string) get_post_meta( $post_id, '_meit_kicker', true );
	}

	$template = MEIT_DIR . '/template-parts/hero-' . $style . '.php';
	if ( ! preg_match( '/^[a-z0-9-]+$/', (string) $style ) || ! file_exists( $template ) ) {
		$template = MEIT_DIR . '/template-parts/hero-default.php';
	}
	$hero = array(
		'post'    => $post,
		'style'   => $style,
		'title'   => $title,
		'lead'    => $lead,
		'kicker'  => $kicker,
		'buttons' => isset( $args['buttons'] ) ? $args['buttons'] : meit_hero_buttons( $post_id ),
		'icon'    => $post ? meit_page_icon( $post ) : '',
	);
	include $template;
}

/**
 * Buttons ausgeben.
 *
 * @param array $buttons Liste aus [ Text, URL, Variante ]. Zusätze in der Variante: „phone“ (Hörer-Symbol),
 *                       „needs-js“ (ohne JavaScript ausgeblendet).
 */
function meit_buttons( $buttons ) {
	if ( ! $buttons ) {
		return;
	}
	echo '<div class="hero-actions">';
	foreach ( $buttons as $b ) {
		$is_phone = false !== strpos( $b[2], 'phone' );
		printf(
			'<a class="btn btn--%1$s%6$s" href="%2$s">%3$s<span>%4$s</span>%5$s</a>',
			esc_attr( strtok( $b[2], ' ' ) ),
			esc_url( $b[1], array( 'http', 'https', 'tel', 'mailto' ) ),
			$is_phone ? meit_icon( 'phone', 'btn-icon' ) : '', // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( $b[0] ),
			$is_phone ? '' : meit_icon( 'arrow-right', 'btn-arrow' ), // phpcs:ignore WordPress.Security.EscapeOutput
			// Knöpfe, die nur mit JavaScript etwas tun (Chat öffnen), bleiben ohne JavaScript ausgeblendet.
			false !== strpos( $b[2], 'needs-js' ) ? ' needs-js' : ''
		);
	}
	echo '</div>';
}

/**
 * Soll das Kontaktband erscheinen?
 *
 * @return bool
 */
function meit_show_cta_band() {
	if ( ! meit_opt( 'cta_band' ) ) {
		return false;
	}
	if ( is_singular() && get_post_meta( get_queried_object_id(), '_meit_hide_cta', true ) ) {
		return false;
	}
	if ( is_page() ) {
		$tpl = get_page_template_slug( get_queried_object_id() );
		if ( 'page-templates/template-legal.php' === $tpl ) {
			return false;
		}
	}
	return true;
}

/**
 * Rundes Porträt von Michael Esterbauer, auf das Gesicht zugeschnitten.
 * Nutzt die mittlere Bildgröße (statt des mittig beschnittenen Vorschaubilds, das beim Hochformat
 * nur Hemd zeigt) und zoomt per CSS auf das Gesicht. Ausschnitt anpassbar über die CSS-Variablen
 * --face-scale, --face-x und --face-y an .meit-face.
 *
 * @param string $class   Zusätzliche Klassen für den Rahmen.
 * @param string $loading lazy|eager.
 * @return string HTML oder '' ohne Foto.
 */
function meit_face( $class = '', $loading = 'lazy' ) {
	$id  = function_exists( 'meit_media_id' ) ? meit_media_id( 'michael' ) : 0;
	$src = $id ? wp_get_attachment_image_src( $id, 'medium' ) : false;
	if ( ! $src ) {
		return '';
	}
	return sprintf(
		'<span class="meit-face %1$s"><img class="meit-face__img" src="%2$s" width="%3$d" height="%4$d" alt="" loading="%5$s" decoding="async"></span>',
		esc_attr( $class ),
		esc_url( $src[0] ),
		(int) $src[1],
		(int) $src[2],
		'eager' === $loading ? 'eager' : 'lazy'
	);
}

/**
 * Block „Mein Tipp“: Das Porträt im Tipp-Kasten zeigt das Gesicht statt des mittigen Bildausschnitts.
 */
add_filter(
	'render_block_core/image',
	function ( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		if ( false === strpos( $class, 'meit-tip__photo' ) || is_admin() ) {
			return $html;
		}
		$gross = meit_ist_leistung() ? meit_lp_portraet() : '';
		if ( $gross ) {
			return '<figure class="wp-block-image ' . esc_attr( $class ) . '" data-reveal="none">' . $gross . '</figure>';
		}
		$face = meit_face();
		// data-reveal="none": keine Masken-Animation – sie würde den Ring um das Foto abschneiden.
		return $face ? '<figure class="wp-block-image ' . esc_attr( $class ) . '" data-reveal="none">' . $face . '</figure>' : $html;
	},
	10,
	2
);

/**
 * Quellenlisten: Statt der vollen Adresse („bmi.gv.at/504/berichte/139_2026_…pdf“) zeigt der Link
 * nur die Website und ob es ein PDF ist („bmi.gv.at · PDF“). Das Ziel des Links bleibt gleich.
 * Gilt nur für Links, deren Text die Adresse selbst ist – eigene Linktexte bleiben unverändert.
 */
add_filter(
	'render_block_core/list',
	function ( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		if ( false === strpos( $class, 'meit-sources' ) || is_admin() ) {
			return $html;
		}
		return preg_replace_callback(
			'#(<a\s[^>]*href="(https?://[^"]+)"[^>]*>)([^<]+)</a>#i',
			function ( $m ) {
				$url  = html_entity_decode( $m[2], ENT_QUOTES );
				$bare = preg_replace( '#^https?://(www\.)?#i', '', $url );
				$text = html_entity_decode( trim( $m[3] ), ENT_QUOTES );
				if ( $text !== $bare && $text !== $url ) {
					return $m[0];
				}
				$host  = preg_replace( '#^www\.#i', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
				// Geschützte Leerzeichen: „· PDF“ soll nicht allein in die nächste Zeile rutschen.
				$label = $host . ( preg_match( '#\.pdf($|\?)#i', $url ) ? "\xC2\xA0·\xC2\xA0PDF" : '' );
				return $m[1] . esc_html( $label ) . '</a>';
			},
			$html
		);
	},
	10,
	2
);

/**
 * Öffnungszeiten als HTML-Zeilen.
 *
 * @return string
 */
function meit_hours_html() {
	$lines = array_filter( array_map( 'trim', explode( "\n", (string) meit_opt( 'hours_text' ) ) ) );
	return implode( '<br>', array_map( 'esc_html', $lines ) );
}

/**
 * Adresse einzeilig.
 *
 * @return string
 */
function meit_address_line() {
	return trim( meit_opt( 'street' ) . ', ' . meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) );
}

/**
 * Adresse in einer Zeile, die nur nach dem Komma umbricht: Die Hausnummer bleibt an der Straße
 * und die Postleitzahl am Ort (geschützte Leerzeichen). Für schmale Kästen wie den Karten-Platzhalter.
 *
 * @return string
 */
function meit_address_line_nb() {
	$glue  = function ( $text ) {
		return (string) preg_replace( '/\s+(?=\S+$)/u', "\u{00A0}", trim( (string) $text ) );
	};
	$parts = array_filter( array( $glue( meit_opt( 'street' ) ), $glue( meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) ) ), 'strlen' );
	return implode( ', ', $parts );
}

/**
 * Link zur Adresse in Google Maps: der eingetragene Link (Customizer) oder – wenn leer –
 * eine Suche nach der Adresse, damit die Adresse überall anklickbar ist.
 *
 * @return string
 */
function meit_maps_href() {
	$url = trim( (string) meit_opt( 'maps_url' ) );
	if ( '' === $url ) {
		$addr = meit_address_line();
		$url  = ( '' !== $addr && ',' !== $addr ) ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $addr ) : '';
	}
	return $url;
}

/**
 * Ziel für „Rückruf anfordern“, wenn das Rückruf-Fenster nicht aufgehen kann (ohne JavaScript oder
 * wenn das Skript nicht lädt): das Anfrage-Formular auf der Kontaktseite, sonst ein Anruf.
 * Mit JavaScript fangen main.js/chat.js den Klick ab (data-callback-open) und öffnen das Rückruf-Formular.
 *
 * @return string
 */
function meit_callback_fallback_href() {
	$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'contact' ) : null;
	if ( $page ) {
		return get_permalink( $page ) . '#anfrage';
	}
	return meit_opt( 'phone' ) ? meit_phone_href() : '#kontakt';
}

/**
 * Datum eines Beitrags auf Deutsch („4. Dezember 2026“, österreichisch mit „Jänner“) –
 * unabhängig davon, auf welche Sprache WordPress selbst eingestellt ist.
 * Monatsnamen lassen sich über den Filter „meit_month_names“ ändern (z. B. „Januar“).
 *
 * @param int|WP_Post|null $post     Beitrag (Standard: aktueller).
 * @param bool             $modified true = Datum der letzten Änderung.
 * @return string
 */
function meit_date( $post = null, $modified = false ) {
	// Ohne GMT liefert WordPress hier „Ortszeit als Zeitstempel“ – gmdate() ergibt daher das lokale Datum.
	$ts = $modified ? get_post_modified_time( 'U', false, $post ) : get_post_time( 'U', false, $post );
	if ( ! $ts ) {
		return '';
	}
	$months = apply_filters(
		'meit_month_names',
		array( 1 => 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' )
	);
	$ts = (int) $ts;
	$m  = (int) gmdate( 'n', $ts );
	return gmdate( 'j', $ts ) . '. ' . ( isset( $months[ $m ] ) ? $months[ $m ] : gmdate( 'm', $ts ) ) . ' ' . gmdate( 'Y', $ts );
}

/**
 * Überschrift in Wörter zerlegen (für die Wort-Animation im Seitenkopf).
 * Läuft serverseitig, damit die Animation schon mit dem ersten Bild startet.
 * HTML-Auszeichnungen (em, br, span) bleiben erhalten; Screenreader lesen den Text normal.
 *
 * @param string $html Bereinigtes HTML der Überschrift.
 * @return string
 */
function meit_split_words( $html ) {
	$tokens = preg_split( '/(<[^>]+>)/', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	$out    = '';
	$i      = 0;
	$nb     = "\xC2\xA0";
	$len    = function ( $text ) {
		$text = wp_strip_all_tags( $text );
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
	};
	$word   = function ( $part ) use ( &$i, $len ) {
		// Sehr lange Wörter („Unternehmenssicherheit“) markieren: Der Titel wird dann etwas kleiner
		// gesetzt, damit das Wort ganz bleibt, statt mitten drin getrennt zu werden.
		$html = '<span class="w' . ( $len( $part ) >= 18 ? ' w--long' : '' ) . '"><span class="wi" style="--i:' . $i . '">' . $part . '</span></span>';
		++$i;
		return $html;
	};
	foreach ( $tokens as $token ) {
		if ( '<' === $token[0] ) {
			$out .= $token;
			continue;
		}
		// Feinsatz: Was im Fließtext zusammenbleibt („12. Jänner 2027“, „Microsoft 365“, „8 Fragen“), soll
		// auch im zerlegten Titel nicht auseinandergerissen werden. meit_typo_text() setzt dafür geschützte
		// Leerzeichen – zwischen einzelnen Wort-Kästchen wirken die aber nicht. Deshalb kommen solche Wörter
		// in eine gemeinsame Gruppe (.wg), die nicht umbricht.
		$text = $token;
		if ( function_exists( 'meit_typo_text' ) ) {
			$bound = preg_replace( '~</?meit-nw>|\xE2\x81\xA0~', '', meit_typo_text( $token ) );
			if ( is_string( $bound ) && '' !== $bound ) {
				$text = $bound;
			}
		}
		foreach ( preg_split( '/([ \t\r\n]+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $chunk ) {
			if ( '' === trim( $chunk, " \t\r\n" ) ) {
				$out .= ' ';
				continue;
			}
			$words = array_values( array_filter( explode( $nb, $chunk ), 'strlen' ) );
			if ( ! $words ) {
				$out .= ' ';
				continue;
			}
			// Gruppen nicht zu lang werden lassen (schmale Handys): höchstens rund 18 Zeichen am Stück.
			$groups = array();
			$run    = array();
			foreach ( $words as $w ) {
				if ( $run && $len( implode( ' ', $run ) . ' ' . $w ) > 18 ) {
					$groups[] = $run;
					$run      = array();
				}
				$run[] = $w;
			}
			$groups[] = $run;
			foreach ( $groups as $g => $group ) {
				$spans = implode( ' ', array_map( $word, $group ) );
				$out  .= ( $g ? ' ' : '' ) . ( count( $group ) > 1 ? '<span class="wg">' . $spans . '</span>' : $spans );
			}
		}
	}
	return $out;
}

/**
 * Titel des Seitenkopfs: bereinigt und in Wörter zerlegt.
 *
 * @param string $title Titel (darf em, br und span enthalten).
 * @return string
 */
function meit_hero_title_html( $title ) {
	$clean = wp_kses(
		$title,
		array(
			'br'   => array(),
			'em'   => array(),
			'span' => array( 'class' => array() ),
		)
	);
	return meit_split_words( $clean );
}

/**
 * Platzhalter für den Live-Status „Jetzt erreichbar“ (wird per JavaScript mit Wiener Zeit gefüllt).
 * Ohne JavaScript bleibt er verborgen; dann gelten die angezeigten Öffnungszeiten.
 *
 * @param string $class Zusätzliche Klasse.
 * @return string
 */
function meit_open_status( $class = '' ) {
	return '<span class="meit-open ' . esc_attr( $class ) . '" data-meit-open hidden><span class="meit-open__dot" aria-hidden="true"></span><span class="meit-open__text"></span></span>';
}

/**
 * Öffnungszeiten und Schließtage für den Live-Status.
 *
 * @return array
 */
function meit_open_config() {
	$parse = function ( $v ) {
		$p = array_map( 'trim', explode( '-', (string) $v ) );
		return 2 === count( $p ) && preg_match( '/^\d{1,2}:\d{2}$/', $p[0] ) && preg_match( '/^\d{1,2}:\d{2}$/', $p[1] ) ? $p : null;
	};
	$mo_th = $parse( meit_opt( 'hours_mo_th' ) );
	$fr    = $parse( meit_opt( 'hours_fr' ) );
	return array(
		'days'   => array( null, $mo_th, $mo_th, $mo_th, $mo_th, $fr, null ),
		'closed' => meit_schliess_eigene(), // Urlaub und jährliche Tage; die Feiertage rechnet main.js.
	);
}
