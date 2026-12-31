<?php
/**
 * Leistungsseiten im ME-IT-Stil (seit 2.59.0): Kopf mit dem offenen Ring aus dem Logo und einer eigenen
 * Grafik je Leistung (inc/ringbild.php), zweiteiliger Kasten, Ablauf an einer Linie, große Liste und Tipp als Zitat.
 *
 * Der gespeicherte Inhalt bleibt, wie er ist: Die Blöcke werden erst bei der Ausgabe neu angeordnet.
 * Im Editor sind also weiterhin die gewohnten Blöcke zu bearbeiten, eigene Texte kommen genauso an.
 * Abschnitte, die nicht dem üblichen Aufbau entsprechen, bleiben unverändert.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seiten mit diesem Stil: Adresse => Grafik im Ring ('' = die Seite behält ihre bisherige Kopfgrafik).
 *
 * @return array<string,string>
 */
function meit_leistung_seiten() {
	return (array) apply_filters(
		'meit_leistung_seiten',
		array(
			'services'                                => 'alles',
			'it-fuer-ordinationen'                    => 'ordination',
			'privatkunden'                            => 'zuhause',
			'edr-mdr-soc'                             => '',
			'ki-im-betrieb'                           => 'ki',
			'netzwerk-wlan-loesungen'                 => 'netz',
			'windows-server-office-365'               => 'm365',
			'virtualisierung'                         => 'virt',
			'firewall-it-security'                    => 'firewall',
			'cloud-backup-disaster-recovery'          => 'backup',
			'voip-video-kommunikation'                => 'voip',
			'drucker-plotter-service-hallein-salzburg' => 'drucker',
			'hardware-verkauf'                        => 'hardware',
			'it-risikoanalyse-fuer-unternehmen'       => 'risiko',
			'neugruender'                             => 'gruender',
			'pc-laptop-service'                       => 'pc',
			'wlan-heimnetzwerke'                      => 'wlan',
			'backup-datensicherheit'                  => 'fotos',
			'videoueberwachung-zuhause'               => 'video',
		)
	);
}

/**
 * Ist die aufgerufene Seite eine Leistungsseite?
 *
 * @return bool
 */
function meit_ist_leistung() {
	if ( is_admin() || ! did_action( 'wp' ) || ! is_page() ) {
		return false;
	}
	$post = get_queried_object();
	return $post instanceof WP_Post && array_key_exists( $post->post_name, meit_leistung_seiten() );
}

add_filter(
	'body_class',
	function ( $classes ) {
		if ( meit_ist_leistung() ) {
			$classes[] = 'meit-lp';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( meit_ist_leistung() ) {
			$deps = array_values( array_filter( array( 'meit-main', 'meit-motion', 'meit-light', 'meit-brand', 'meit-natur' ), 'wp_style_is' ) );
			wp_enqueue_style( 'meit-leistung', MEIT_URI . '/assets/css/leistung.css', $deps, meit_asset_version( 'assets/css/leistung.css' ) );
		}
	},
	25
);

/* ---------- Kleine Helfer für Blöcke ---------- */

/** Hat der Block diese CSS-Klasse? */
function meit_lp_hat( $block, $class ) {
	return isset( $block['attrs']['className'] ) && in_array( $class, preg_split( '/\s+/', (string) $block['attrs']['className'] ), true );
}

/** CSS-Klasse am Block tauschen oder ergänzen ($alt leer = nur ergänzen). */
function meit_lp_klasse( $block, $alt, $neu ) {
	$list   = isset( $block['attrs']['className'] ) ? preg_split( '/\s+/', trim( (string) $block['attrs']['className'] ) ) : array();
	$list   = array_diff( array_filter( $list ), array( $alt ) );
	$list[] = $neu;
	$block['attrs']['className'] = implode( ' ', $list );
	foreach ( $block['innerContent'] as $i => $chunk ) {
		if ( is_string( $chunk ) && preg_match( '/<[a-z][^>]*\sclass="/', $chunk ) ) {
			$block['innerContent'][ $i ] = preg_replace_callback(
				'/(<[a-z][^>]*\sclass=")([^"]*)"/',
				function ( $m ) use ( $alt, $neu ) {
					$c   = array_diff( preg_split( '/\s+/', trim( $m[2] ) ), array( $alt ) );
					$c[] = $neu;
					return $m[1] . implode( ' ', $c ) . '"';
				},
				$chunk,
				1
			);
			break;
		}
	}
	return $block;
}

/** Innere Blöcke ersetzen; öffnendes und schließendes Element des Blocks bleiben. */
function meit_lp_innen( $block, $inner ) {
	$inner = array_values( $inner );
	$open  = is_string( reset( $block['innerContent'] ) ) ? reset( $block['innerContent'] ) : '';
	$close = is_string( end( $block['innerContent'] ) ) ? end( $block['innerContent'] ) : '';
	$block['innerBlocks']  = $inner;
	$block['innerContent'] = array_merge( array( $open ), array_fill( 0, count( $inner ), null ), array( $close ) );
	return $block;
}

/** Blöcke aus Markup, ohne die Leerzeichen dazwischen. */
function meit_lp_bloecke( $html ) {
	return array_values(
		array_filter(
			parse_blocks( $html ),
			function ( $b ) {
				return ! empty( $b['blockName'] ) || '' !== trim( (string) $b['innerHTML'] );
			}
		)
	);
}

/** Leerer Abschnitt über die ganze Breite. */
function meit_lp_abschnitt( $class, $inner ) {
	$class = trim( 'is-style-section ' . $class );
	$b     = array(
		'blockName'    => 'core/group',
		'attrs'        => array(
			'tagName'   => 'section',
			'align'     => 'full',
			'className' => $class,
			'layout'    => array( 'type' => 'constrained' ),
		),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array( '<section class="wp-block-group alignfull ' . $class . '">', '</section>' ),
	);
	return meit_lp_innen( $b, $inner );
}

/** Ist das Bild eines der früheren Themenbilder neben dem Text? Eigene Bilder bleiben stehen. */
function meit_lp_themenbild( $block ) {
	if ( 'core/image' !== $block['blockName'] || ! meit_lp_hat( $block, 'meit-photo' ) || empty( $block['attrs']['id'] ) || ! function_exists( 'meit_media_id' ) ) {
		return false;
	}
	foreach ( array( 'startup-notizbuch', 'm365-laptop', 'netzwerk-switch', 'hyperv', 'hardware-geraete', 'risikoanalyse-matrix', 'drucker-geraete', 'firewall-geraet', 'backup-server-nas', 'voip-telefon', 'hero-privat', 'backup-privat-cloud', 'video-app', 'monitoring' ) as $key ) {
		if ( (int) meit_media_id( $key ) === (int) $block['attrs']['id'] ) {
			return true;
		}
	}
	return false;
}

/* ---------- Umbau ---------- */

/**
 * „Kurz gesagt“ und der zweispaltige Einstieg werden ein Kasten: links Überschrift, Antwort und Text, rechts die Liste.
 *
 * @param array $antwort Block meit-answer.
 * @param array $split   Spalten-Block meit-split.
 * @return array|null
 */
function meit_lp_kasten( $antwort, $split ) {
	$cols = $split['innerBlocks'];
	if ( 'core/columns' !== $split['blockName'] || 2 !== count( $cols ) || empty( $cols[0]['innerBlocks'] ) || 'core/heading' !== $cols[0]['innerBlocks'][0]['blockName'] ) {
		return null;
	}
	$kurz = array();
	foreach ( $antwort['innerBlocks'] as $b ) {
		if ( ! meit_lp_hat( $b, 'meit-answer__label' ) ) {
			$kurz[] = 'core/paragraph' === $b['blockName'] ? meit_lp_absatz( $b, 'lp-kurz' ) : $b;
		}
	}
	$left    = $cols[0]['innerBlocks'];
	$cols[0] = meit_lp_innen( $cols[0], array_merge( array( $left[0] ), $kurz, array_slice( $left, 1 ) ) );
	$right   = array();
	foreach ( $cols[1]['innerBlocks'] as $b ) {
		if ( ! meit_lp_themenbild( $b ) ) {
			$right[] = $b;
		}
	}
	if ( ! $right ) {
		return null;
	}
	$cols[1] = meit_lp_innen( $cols[1], $right );
	return meit_lp_klasse( meit_lp_innen( $split, $cols ), 'meit-split', 'lp-kasten' );
}

/** Klasse an einem Absatz ohne eigene Klasse ergänzen. */
function meit_lp_absatz( $block, $class ) {
	$html = preg_replace( '/^(\s*)<p(?=[ >])(?![^>]*class=)/', '$1<p class="' . $class . '"', implode( '', array_filter( $block['innerContent'], 'is_string' ) ) );
	$block['attrs']['className'] = $class;
	$block['innerContent']       = array( $html );
	return $block;
}

/** Karten-Raster ohne Links (3 bis 6 Karten): wird zur großen Liste. */
function meit_lp_ist_liste( $block ) {
	$n = count( $block['innerBlocks'] );
	if ( 'core/group' !== $block['blockName'] || $n < 3 || $n > 6 || ! isset( $block['attrs']['layout']['type'] ) || 'grid' !== $block['attrs']['layout']['type'] || meit_lp_hat( $block, 'meit-steps' ) || meit_lp_hat( $block, 'meit-pricing' ) || meit_lp_hat( $block, 'meit-stats' ) ) {
		return false;
	}
	foreach ( $block['innerBlocks'] as $card ) {
		$in = $card['innerBlocks'];
		if ( ! meit_lp_hat( $card, 'is-style-card' ) || count( $in ) < 2 || 'core/heading' !== $in[0]['blockName'] ) {
			return false;
		}
		foreach ( array_slice( $in, 1 ) as $b ) {
			if ( 'core/paragraph' !== $b['blockName'] || meit_lp_hat( $b, 'card-link' ) ) {
				return false;
			}
		}
	}
	return true;
}

/** Überschrift aus zwei Sätzen mit Text links und Knopf rechts: wird ein geteiltes Feld. */
function meit_lp_duo( $split ) {
	$cols = $split['innerBlocks'];
	if ( 'core/columns' !== $split['blockName'] || 2 !== count( $cols ) || 1 !== count( $cols[1]['innerBlocks'] ) || 'core/buttons' !== $cols[1]['innerBlocks'][0]['blockName'] || empty( $cols[0]['innerBlocks'] ) || 'core/heading' !== $cols[0]['innerBlocks'][0]['blockName'] ) {
		return null;
	}
	$left = $cols[0]['innerBlocks'];
	$h    = implode( '', array_filter( $left[0]['innerContent'], 'is_string' ) );
	if ( ! preg_match( '#^(\s*<h2[^>]*>)([^<.]+\.)\s+([^<.]+\.)(</h2>\s*)$#u', $h, $m ) ) {
		return null;
	}
	$left[0]['innerContent'] = array( $m[1] . '<span class="lp-duo__a">' . $m[2] . '</span> <span class="lp-duo__b">' . $m[3] . '</span>' . $m[4] );
	$cols[0]                 = meit_lp_innen( $cols[0], array_merge( $left, $cols[1]['innerBlocks'] ) );
	return meit_lp_klasse( meit_lp_innen( $split, array( $cols[0] ) ), 'meit-split', 'lp-duo' );
}

/** Text links, nur eine Häkchenliste rechts: derselbe Kasten wie im Einstieg. */
function meit_lp_text_liste( $split ) {
	$cols = $split['innerBlocks'];
	if ( 'core/columns' !== $split['blockName'] || 2 !== count( $cols ) || 1 !== count( $cols[1]['innerBlocks'] ) || ! meit_lp_hat( $cols[1]['innerBlocks'][0], 'meit-checklist' ) ) {
		return null;
	}
	return meit_lp_kasten( array( 'innerBlocks' => array() ), meit_lp_innen( $split, array( meit_lp_innen( $cols[0], array_values( array_filter( $cols[0]['innerBlocks'], function ( $b ) {
		return ! meit_lp_themenbild( $b );
	} ) ) ), $cols[1] ) ) );
}

/**
 * Inhalt einer Leistungsseite neu anordnen.
 *
 * @param string $content Block-Markup.
 * @return string
 */
function meit_lp_umbau( $content ) {
	$blocks = meit_lp_bloecke( $content );
	$out    = array();
	$offen  = null; // „Kurz gesagt“ steht allein in einem Abschnitt und wartet auf den nächsten.
	foreach ( $blocks as $i => $s ) {
		// Reihenfolge im Editor merken, damit „Abschnitt bearbeiten“ den richtigen Block öffnet (inc/baukasten.php).
		if ( ! empty( $s['blockName'] ) ) {
			$s['attrs']['meitLpIndex'] = $i;
		}
		if ( 'core/group' !== $s['blockName'] || empty( $s['innerBlocks'] ) || ! isset( $s['attrs']['tagName'] ) || 'section' !== $s['attrs']['tagName'] ) {
			if ( $offen ) {
				$out[] = $offen;
				$offen = null;
			}
			$out[] = $s;
			continue;
		}
		$in = $s['innerBlocks'];

		// Einstieg.
		if ( meit_lp_hat( $in[0], 'meit-answer' ) ) {
			$box = isset( $in[1] ) && meit_lp_hat( $in[1], 'meit-split' ) ? meit_lp_kasten( $in[0], $in[1] ) : null;
			if ( $box ) {
				$in = array_merge( array( $box ), array_slice( $in, 2 ) );
				$s  = meit_lp_innen( $s, $in );
			} elseif ( 1 === count( $in ) ) {
				$offen = $s;
				continue;
			}
		} elseif ( $offen ) {
			$box = meit_lp_hat( $in[0], 'meit-split' ) ? meit_lp_kasten( $offen['innerBlocks'][0], $in[0] ) : null;
			if ( $box ) {
				$in[0] = $box;
				$s     = meit_lp_innen( $s, $in );
			} else {
				$out[] = $offen;
			}
			$offen = null;
		}

		$tipp  = null;
		$liste = false;
		foreach ( $in as $k => $b ) {
			if ( meit_lp_ist_liste( $b ) ) {
				$in[ $k ] = meit_lp_klasse( $b, '', 'lp-liste' );
				$liste    = true;
			} elseif ( meit_lp_hat( $b, 'meit-split' ) ) {
				$neu      = meit_lp_duo( $b );
				$neu      = $neu ? $neu : meit_lp_text_liste( $b );
				$in[ $k ] = $neu ? $neu : $b;
			} elseif ( meit_lp_hat( $b, 'meit-tip' ) && count( $in ) - 1 === $k ) {
				$tipp = $b;
			}
		}
		if ( $tipp && count( $in ) > 1 ) {
			array_pop( $in );
			if ( $liste && meit_lp_hat( $s, 'is-style-section-dark' ) ) {
				$s = meit_lp_klasse( $s, 'is-style-section-dark', 'is-style-section-mist' );
			}
			$out[] = meit_lp_innen( $s, $in );
			$t     = meit_lp_abschnitt( 'lp-tipp', array( $tipp ) );
			$t['attrs']['meitLpIndex'] = $i;
			$out[] = $t;
			continue;
		}
		if ( $tipp ) {
			$s = meit_lp_klasse( $s, '', 'lp-tipp' );
		}
		$out[] = meit_lp_innen( $s, $in );
	}
	if ( $offen ) {
		$out[] = $offen;
	}
	$out = meit_foto_einsetzen( $out, (string) get_post_field( 'post_name', get_queried_object_id() ) );
	return implode( "\n\n", array_map( 'serialize_block', $out ) );
}

// Vor do_blocks (Priorität 9) und nur für den Hauptinhalt der aufgerufenen Seite.
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! meit_ist_leistung() || ! in_the_loop() || (int) get_the_ID() !== (int) get_queried_object_id() || ! has_blocks( $content ) || post_password_required() ) {
			return $content;
		}
		return meit_lp_umbau( $content );
	},
	7
);

/**
 * Porträt im großen Tipp: das ganze Bild statt des kleinen runden Ausschnitts.
 *
 * @return string HTML oder ''.
 */
function meit_lp_portraet() {
	$id = function_exists( 'meit_media_id' ) ? meit_media_id( 'michael' ) : 0;
	return $id ? (string) wp_get_attachment_image(
		$id,
		'large',
		false,
		array(
			'class'   => 'lp-portraet',
			'alt'     => '',
			'sizes'   => '(max-width: 50em) 60vw, 300px',
			'loading' => 'lazy',
		)
	) : '';
}

/* ---------- Ablauf an einer Linie ---------- */

/**
 * Schritte einer Szene (Block meit/szene) als Linie mit Symbolen.
 *
 * @param string $key     Szene.
 * @param string $title   Überschrift.
 * @param array  $steps   [ [ Titel, Text ], … ].
 * @param string $wrapper Attribute des Blocks.
 * @return string
 */
function meit_lp_ablauf( $key, $title, $steps, $wrapper ) {
	$icons = array(
		'netz'          => array( 'search', 'network', 'isolate', 'eye' ),
		'virt'          => array( 'server', 'layers', 'backup', 'monitor' ),
		'm365'          => array( 'server', 'cloud', 'lock', 'backup' ),
		'ki'            => array( 'key', 'file-check', 'graduation', 'user' ),
		'firewall'      => array( 'shield', 'target', 'home', 'laptop' ),
		'backup'        => array( 'refresh', 'hard-drive', 'cloud', 'rotate' ),
		'voip'          => array( 'phone', 'headset', 'camera', 'lock' ),
		'drucker'       => array( 'message', 'network', 'printer', 'tool' ),
		'hardware'      => array( 'search', 'tool', 'copy', 'zap' ),
		'risiko'        => array( 'eye', 'chart', 'layers', 'message' ),
		'gruender'      => array( 'mail', 'laptop', 'cloud', 'shield' ),
		'pc'            => array( 'search', 'tool', 'cpu', 'check-circle' ),
		'wlan'          => array( 'search', 'wifi', 'monitor', 'home' ),
		'backup-privat' => array( 'laptop', 'hard-drive', 'cloud', 'rotate' ),
		'video'         => array( 'map-pin', 'camera', 'eye', 'archive' ),
		'cyber'         => array( 'file-check', 'search', 'tool', 'check-circle' ),
	);
	$html = '<div ' . $wrapper . '>';
	if ( $title ) {
		$html .= '<h2 class="lp-strich">' . wp_kses( $title, array( 'em' => array(), 'br' => array() ) ) . '</h2>';
	}
	$html .= '<ol class="lp-weg">';
	foreach ( $steps as $i => $st ) {
		$icon  = isset( $icons[ $key ][ $i ] ) ? $icons[ $key ][ $i ] : 'check';
		$html .= '<li><span class="lp-weg__icon" aria-hidden="true">' . meit_icon( $icon ) . '</span><h3>' . esc_html( $st[0] ) . '</h3><p>' . esc_html( $st[1] ) . '</p></li>';
	}
	return $html . '</ol></div>';
}
