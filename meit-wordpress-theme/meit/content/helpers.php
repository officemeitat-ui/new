<?php
/**
 * Bausteine, die Block-Markup (Gutenberg) erzeugen – für den Importer und die Block-Vorlagen.
 * Das Ergebnis ist ganz normaler Inhalt aus Kern-Blöcken und bleibt im Editor frei bearbeitbar.
 *
 * Platzhalter {{home}} wird beim Import durch die Adresse der Website ersetzt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Freies & in HTML-Text maskieren (bestehende Entitäten bleiben).
 *
 * @param string $html HTML.
 * @return string
 */
function meit_b_amp( $html ) {
	return preg_replace( '/&(?![a-zA-Z]+;|#[0-9]+;|#x[0-9a-fA-F]+;)/', '&amp;', (string) $html );
}

/**
 * Block-Kommentar mit Inhalt.
 *
 * @param string $name    Blockname ohne „core/“.
 * @param array  $attrs   Attribute.
 * @param string $content HTML.
 * @return string
 */
function meit_b_wrap( $name, $attrs, $content ) {
	$json = $attrs ? serialize_block_attributes( $attrs ) . ' ' : '';
	return '<!-- wp:' . $name . ' ' . $json . "-->\n" . $content . "\n<!-- /wp:" . $name . ' -->';
}

/**
 * Klassen zusammenfügen.
 *
 * @param array $classes Klassen.
 * @return string
 */
function meit_b_cls( $classes ) {
	return trim( implode( ' ', array_filter( array_map( 'trim', $classes ) ) ) );
}

/**
 * Absatz.
 */
function meit_b_p( $html, $class = '', $align = '' ) {
	$attrs = array();
	if ( $align ) {
		$attrs['align'] = $align;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$cls = meit_b_cls( array( $align ? 'has-text-align-' . $align : '', $class ) );
	return meit_b_wrap( 'paragraph', $attrs, '<p' . ( $cls ? ' class="' . $cls . '"' : '' ) . '>' . meit_b_amp( $html ) . '</p>' );
}

/**
 * Überschrift.
 */
function meit_b_h( $html, $level = 2, $class = '', $align = '' ) {
	$attrs = array();
	if ( $align ) {
		$attrs['textAlign'] = $align;
	}
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$cls = meit_b_cls( array( 'wp-block-heading', $align ? 'has-text-align-' . $align : '', $class ) );
	return meit_b_wrap( 'heading', $attrs, '<h' . $level . ' class="' . $cls . '">' . meit_b_amp( $html ) . '</h' . $level . '>' );
}

/**
 * Liste.
 */
function meit_b_list( $items, $class = '', $ordered = false ) {
	$attrs = array();
	if ( $ordered ) {
		$attrs['ordered'] = true;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$tag   = $ordered ? 'ol' : 'ul';
	$inner = array();
	foreach ( $items as $item ) {
		$inner[] = meit_b_wrap( 'list-item', array(), '<li>' . meit_b_amp( $item ) . '</li>' );
	}
	return meit_b_wrap( 'list', $attrs, '<' . $tag . ' class="' . meit_b_cls( array( 'wp-block-list', $class ) ) . '">' . implode( "\n\n", $inner ) . '</' . $tag . '>' );
}

/**
 * Buttons. $buttons = [ [ Text, URL, 'outline'? ], … ]
 */
function meit_b_buttons( $buttons, $justify = '', $align = 'wide' ) {
	$attrs = array();
	if ( $align ) {
		$attrs['align'] = $align;
	}
	if ( $justify ) {
		$attrs['layout'] = array(
			'type'           => 'flex',
			'justifyContent' => $justify,
		);
	}
	$inner = array();
	foreach ( $buttons as $b ) {
		$outline = ! empty( $b[2] );
		$inner[] = meit_b_wrap(
			'button',
			$outline ? array( 'className' => 'is-style-outline' ) : array(),
			'<div class="' . meit_b_cls( array( 'wp-block-button', $outline ? 'is-style-outline' : '' ) ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_attr( $b[1] ) . '">' . meit_b_amp( $b[0] ) . '</a></div>'
		);
	}
	return meit_b_wrap( 'buttons', $attrs, '<div class="' . meit_b_cls( array( 'wp-block-buttons', $align ? 'align' . $align : '' ) ) . '">' . implode( "\n\n", $inner ) . '</div>' );
}

/**
 * Gruppe.
 *
 * @param string|array $inner Inhalt (Blöcke).
 * @param array        $o     tag, align, class, layout (constrained|grid|flow|flex), min, anchor.
 */
function meit_b_group( $inner, $o = array() ) {
	$inner = is_array( $inner ) ? implode( "\n\n", $inner ) : $inner;
	$tag   = isset( $o['tag'] ) ? $o['tag'] : 'div';
	$attrs = array();
	if ( ! empty( $o['anchor'] ) ) {
		$attrs['anchor'] = $o['anchor'];
	}
	if ( 'div' !== $tag ) {
		$attrs['tagName'] = $tag;
	}
	if ( ! empty( $o['align'] ) ) {
		$attrs['align'] = $o['align'];
	}
	if ( ! empty( $o['class'] ) ) {
		$attrs['className'] = $o['class'];
	}
	if ( ! empty( $o['shape'] ) ) {
		$attrs['meitShape'] = $o['shape'];
	}
	$layout = isset( $o['layout'] ) ? $o['layout'] : 'constrained';
	if ( is_array( $layout ) ) {
		$attrs['layout'] = $layout;
	} elseif ( 'grid' === $layout ) {
		$attrs['layout'] = array(
			'type'               => 'grid',
			'minimumColumnWidth' => isset( $o['min'] ) ? $o['min'] : '17rem',
		);
	} elseif ( 'constrained' === $layout ) {
		$attrs['layout'] = array( 'type' => 'constrained' );
	} elseif ( 'flex' === $layout ) {
		$attrs['layout'] = array(
			'type'     => 'flex',
			'flexWrap' => 'wrap',
		);
	}
	$cls = meit_b_cls( array( 'wp-block-group', ! empty( $o['align'] ) ? 'align' . $o['align'] : '', isset( $o['class'] ) ? $o['class'] : '' ) );
	$id  = ! empty( $o['anchor'] ) ? ' id="' . esc_attr( $o['anchor'] ) . '"' : '';
	return meit_b_wrap( 'group', $attrs, '<' . $tag . $id . ' class="' . $cls . '">' . $inner . '</' . $tag . '>' );
}

/**
 * Vollbreite Sektion. $variant: '' | 'mist' | 'dark'.
 */
function meit_b_section( $inner, $variant = '', $class = '', $anchor = '', $shape = '' ) {
	return meit_b_group(
		$inner,
		array(
			'tag'    => 'section',
			'align'  => 'full',
			'class'  => meit_b_cls( array( 'is-style-section' . ( $variant ? '-' . $variant : '' ), $class ) ),
			'anchor' => $anchor,
			'shape'  => $shape,
		)
	);
}

/**
 * Sektionskopf: Dachzeile, Überschrift, Einleitung.
 */
function meit_b_head( $eyebrow, $title, $lead = '', $align = '' ) {
	$out = array();
	if ( $eyebrow ) {
		$out[] = meit_b_p( $eyebrow, 'eyebrow', $align );
	}
	$out[] = meit_b_h( $title, 2, '', $align );
	if ( $lead ) {
		$out[] = meit_b_p( $lead, 'lead', $align );
	}
	// Breite Gruppe, bündig mit Karten-Rastern; Text selbst bleibt gut lesbar schmal.
	return meit_b_group(
		$out,
		array(
			'align'  => 'wide',
			'class'  => 'meit-head',
			'layout' => array(
				'type'           => 'constrained',
				'contentSize'    => '760px',
				'justifyContent' => 'center' === $align ? 'center' : 'left',
			),
		)
	);
}

/**
 * Textblock bündig mit breiten Rastern (linksbündig, lesbare Zeilenlänge).
 */
function meit_b_text( $blocks, $align = 'left' ) {
	return meit_b_group(
		$blocks,
		array(
			'align'  => 'wide',
			'class'  => 'meit-text',
			'layout' => array(
				'type'           => 'constrained',
				'contentSize'    => '760px',
				'justifyContent' => $align,
			),
		)
	);
}

/**
 * Raster (breit) aus Karten oder anderen Blöcken.
 * Responsiv („Auto“-Raster mit Mindestbreite). Die Mindestbreite wird aus der Zahl der Elemente
 * so gewählt, dass auf 1240 px Breite gleichmäßige Reihen mit 2, 3 oder 4 Spalten entstehen;
 * auf dem Handy wird automatisch einspaltig. $min ist nur noch ein Ersatzwert.
 */
function meit_b_grid( $items, $min = '17rem', $class = '', $align = 'wide' ) {
	$n    = count( (array) $items );
	$cols = $n <= 4 ? max( 1, $n ) : ( 0 === $n % 4 ? 4 : 3 );
	$map  = array(
		1 => '20rem',
		2 => '25rem',
		3 => '18.5rem',
		4 => '15rem',
	);
	return meit_b_group(
		$items,
		array(
			'layout' => 'grid',
			'min'    => isset( $map[ $cols ] ) ? $map[ $cols ] : $min,
			'align'  => $align,
			'class'  => $class,
		)
	);
}

/**
 * Karte mit Symbol, Titel, Text und optionalem Link.
 */
function meit_b_card( $icon, $title, $text = '', $link_text = '', $link_url = '', $extra = '' ) {
	$inner = array( meit_b_h( $title, 3 ) );
	if ( $text ) {
		foreach ( (array) $text as $t ) {
			$inner[] = ( is_string( $t ) && 0 === strpos( $t, '<!-- wp:' ) ) ? $t : meit_b_p( $t );
		}
	}
	if ( $link_text && $link_url ) {
		$inner[] = meit_b_p( '<a href="' . esc_attr( $link_url ) . '">' . $link_text . '</a>', 'card-link' );
	}
	return meit_b_group(
		$inner,
		array(
			'layout' => 'flow',
			'class'  => meit_b_cls( array( 'is-style-card', $icon ? 'meit-icon-' . $icon : '', $extra ) ),
		)
	);
}

/**
 * Kennzahlen. $stats = [ [ Zahl, Beschreibung ], … ]
 */
function meit_b_stats( $stats, $min = '12rem', $class = '' ) {
	$items = array();
	foreach ( $stats as $s ) {
		$items[] = meit_b_group(
			array_filter(
				array(
					meit_b_p( $s[0], 'meit-stat__num' . ( ! empty( $s[2] ) ? ' count-up' : '' ) ),
					meit_b_p( $s[1] ),
					! empty( $s[3] ) ? meit_b_p( $s[3], 'meit-cite' ) : '',
				)
			),
			array(
				'layout' => 'flow',
				'class'  => 'meit-stat',
			)
		);
	}
	return meit_b_grid( $items, $min, trim( 'meit-stats ' . $class ) );
}

/**
 * Ablauf in Schritten. $steps = [ [ Titel, Text ], … ]
 */
function meit_b_steps( $steps, $min = '14rem' ) {
	$items = array();
	foreach ( $steps as $s ) {
		$items[] = meit_b_card( '', $s[0], $s[1] );
	}
	return meit_b_grid( $items, $min, 'meit-steps' );
}

/**
 * FAQ aus Details-Blöcken. $faq = [ [ Frage, Antwort ], … ]
 */
function meit_b_faq( $faq ) {
	$items = array();
	foreach ( $faq as $qa ) {
		$answers = array();
		foreach ( (array) $qa[1] as $a ) {
			$answers[] = meit_b_p( $a );
		}
		$items[] = meit_b_wrap( 'details', array(), '<details class="wp-block-details"><summary>' . meit_b_amp( $qa[0] ) . '</summary>' . implode( "\n\n", $answers ) . '</details>' );
	}
	return meit_b_group(
		$items,
		array(
			'layout' => 'flow',
			'class'  => 'meit-faq',
		)
	);
}

/**
 * Tabelle.
 */
function meit_b_table( $head, $rows, $caption = '', $class = 'meit-compare', $align = 'wide' ) {
	$attrs = array(
		'hasFixedLayout' => false,
		'className'      => $class,
	);
	if ( $align ) {
		$attrs['align'] = $align;
	}
	$html = '<figure class="' . meit_b_cls( array( 'wp-block-table', $align ? 'align' . $align : '', $class ) ) . '"><table><thead><tr>';
	foreach ( $head as $h ) {
		$html .= '<th>' . meit_b_amp( $h ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$html .= '<tr>';
		foreach ( $row as $cell ) {
			$html .= '<td>' . meit_b_amp( $cell ) . '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table>';
	if ( $caption ) {
		$html .= '<figcaption class="wp-element-caption">' . meit_b_amp( $caption ) . '</figcaption>';
	}
	$html .= '</figure>';
	return meit_b_wrap( 'table', $attrs, $html );
}

/**
 * Spalten. $cols = [ Inhalt, … ] oder [ [ Inhalt, Breite ], … ]
 */
function meit_b_columns( $cols, $class = '', $align = 'wide', $valign = 'center' ) {
	$inner = array();
	foreach ( $cols as $col ) {
		$content = is_array( $col ) ? $col[0] : $col;
		$width   = is_array( $col ) && isset( $col[1] ) ? $col[1] : '';
		$content = is_array( $content ) ? implode( "\n\n", $content ) : $content;
		$attrs   = array();
		if ( $valign ) {
			$attrs['verticalAlignment'] = $valign;
		}
		if ( $width ) {
			$attrs['width'] = $width;
		}
		$cls     = meit_b_cls( array( 'wp-block-column', $valign ? 'is-vertically-aligned-' . $valign : '' ) );
		$style   = $width ? ' style="flex-basis:' . $width . '"' : '';
		$inner[] = meit_b_wrap( 'column', $attrs, '<div class="' . $cls . '"' . $style . '>' . $content . '</div>' );
	}
	$attrs = array();
	if ( $valign ) {
		$attrs['verticalAlignment'] = $valign;
	}
	if ( $align ) {
		$attrs['align'] = $align;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$cls = meit_b_cls( array( 'wp-block-columns', $align ? 'align' . $align : '', $valign ? 'are-vertically-aligned-' . $valign : '', $class ) );
	return meit_b_wrap( 'columns', $attrs, '<div class="' . $cls . '">' . implode( "\n\n", $inner ) . '</div>' );
}

/**
 * Bild-Block aus der Mediathek (Theme-Bild per Schlüssel aus content/media/media.json).
 * Gibt '' zurück, wenn das Bild nicht importiert ist – die Seite funktioniert dann ohne Bild.
 *
 * @param string $key Schlüssel.
 * @param array  $o   size, class, caption, align.
 */
function meit_b_image( $key, $o = array() ) {
	if ( ! function_exists( 'meit_media_id' ) ) {
		return '';
	}
	$id = meit_media_id( $key );
	if ( ! $id ) {
		return '';
	}
	$size = isset( $o['size'] ) ? $o['size'] : 'large';
	$src  = wp_get_attachment_image_url( $id, $size );
	if ( ! $src ) {
		return '';
	}
	$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	$attrs = array(
		'id'              => $id,
		'sizeSlug'        => $size,
		'linkDestination' => 'none',
	);
	if ( ! empty( $o['align'] ) ) {
		$attrs['align'] = $o['align'];
	}
	if ( ! empty( $o['class'] ) ) {
		$attrs['className'] = $o['class'];
	}
	$cls  = meit_b_cls( array( 'wp-block-image', ! empty( $o['align'] ) ? 'align' . $o['align'] : '', 'size-' . $size, isset( $o['class'] ) ? $o['class'] : '' ) );
	$html = '<figure class="' . $cls . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/>';
	if ( ! empty( $o['caption'] ) ) {
		$html .= '<figcaption class="wp-element-caption">' . meit_b_amp( $o['caption'] ) . '</figcaption>';
	}
	$html .= '</figure>';
	return meit_b_wrap( 'image', $attrs, $html );
}

/**
 * „Kurz gesagt“-Box: direkte Antwort in 2–3 Sätzen (für Leser, Google und KI-Suchen).
 */
function meit_b_answer( $html ) {
	return meit_b_group(
		array(
			meit_b_p( 'Kurz gesagt', 'meit-answer__label' ),
			meit_b_p( $html ),
		),
		array(
			'align'  => 'wide',
			'class'  => 'meit-answer',
			'layout' => array(
				'type'           => 'constrained',
				'contentSize'    => '860px',
				'justifyContent' => 'left',
			),
		)
	);
}

/**
 * ME-IT-Kasten in Türkis (wie der Leistungskasten der bisherigen meit.at): Überschrift,
 * „Kurz gesagt“-Antwort (für Leser, Google, KI-Suchen und den Chat), darunter die Leistungen
 * als fette Link-Liste und optional der Logo-Slogan.
 * $links = [ [ Text, URL ], … ]. Das Label „Kurz gesagt“ muss direkt vor der Antwort stehen
 * (inc/chat.php liest den Absatz nach meit-answer__label).
 */
function meit_b_brandbox( $title, $answer, $links = array(), $tagline = '' ) {
	$items = array();
	foreach ( (array) $links as $l ) {
		$items[] = '<a href="' . $l[1] . '">' . $l[0] . '</a>';
	}
	return meit_b_group(
		array_filter(
			array(
				meit_b_h( $title, 2 ),
				meit_b_p( 'Kurz gesagt', 'meit-answer__label' ),
				meit_b_p( $answer ),
				$items ? meit_b_h( 'Unsere Leistungen', 3, 'meit-brandbox__sub' ) : '',
				$items ? meit_b_list( $items, 'meit-brandbox__list' ) : '',
				$tagline ? meit_b_p( $tagline, 'meit-tagline' ) : '',
			)
		),
		array(
			'layout' => 'flow',
			'class'  => 'meit-brandbox',
		)
	);
}

/**
 * Tipp von Michael: persönlicher, praktischer Rat mit Porträt.
 */
function meit_b_tip( $html, $title = 'Mein Tipp' ) {
	$img = meit_b_image( 'michael', array( 'size' => 'thumbnail', 'class' => 'meit-tip__photo' ) );
	return meit_b_group(
		array(
			$img,
			meit_b_group(
				array(
					meit_b_p( $title, 'meit-tip__label' ),
					meit_b_p( $html ),
					meit_b_p( '– Michael Esterbauer, ME-IT', 'meit-tip__sign' ),
				),
				array(
					'layout' => 'flow',
					'class'  => 'meit-tip__body',
				)
			),
		),
		array(
			'align'  => 'wide',
			'class'  => 'meit-tip',
			'layout' => 'flow',
		)
	);
}

/**
 * Eigener, serverseitig gerenderter ME-IT-Block (z. B. meit/ansprechpartner).
 */
function meit_b_dynamic( $name, $attrs = array() ) {
	return '<!-- wp:' . $name . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . '/-->';
}

/**
 * Referenz-Logos nebeneinander.
 */
function meit_b_logos( $keys ) {
	$items = array();
	foreach ( $keys as $key ) {
		$items[] = meit_b_image( $key, array( 'size' => 'medium' ) );
	}
	$items = array_filter( $items );
	if ( ! $items ) {
		return '';
	}
	return meit_b_group(
		$items,
		array(
			'align'  => 'wide',
			'class'  => 'meit-logos',
			'layout' => 'flex',
		)
	);
}

/**
 * Tabs (Block meit/tabs mit meit/tab). $tabs = [ [ Titel, Blöcke ], … ]
 * Ohne JavaScript stehen alle Reiter mit Überschrift untereinander.
 */
function meit_b_tabs( $tabs, $align = 'wide' ) {
	$inner = array();
	foreach ( $tabs as $t ) {
		$content = is_array( $t[1] ) ? implode( "\n\n", $t[1] ) : $t[1];
		$inner[] = meit_b_wrap(
			'meit/tab',
			array( 'title' => $t[0] ),
			'<section class="wp-block-meit-tab meit-tab"><h3 class="meit-tab__title">' . esc_html( $t[0] ) . '</h3><div class="meit-tab__panel">' . $content . '</div></section>'
		);
	}
	$attrs = $align ? array( 'align' => $align ) : array();
	return meit_b_wrap( 'meit/tabs', $attrs, '<div class="' . meit_b_cls( array( 'wp-block-meit-tabs', $align ? 'align' . $align : '', 'meit-tabs' ) ) . '">' . implode( "\n\n", $inner ) . '</div>' );
}

/**
 * Kundenstimme (Zitat-Block im Stil „Kundenstimme“).
 */
function meit_b_testimonial( $text, $who ) {
	return meit_b_wrap(
		'quote',
		array( 'className' => 'is-style-testimonial' ),
		'<blockquote class="wp-block-quote is-style-testimonial">' . meit_b_p( $text ) . '<cite>' . meit_b_amp( $who ) . '</cite></blockquote>'
	);
}

/**
 * Shortcode-Block.
 */
function meit_b_shortcode( $code ) {
	return meit_b_wrap( 'shortcode', array(), $code );
}

/**
 * Zoom-Statement: großer Satz, der beim Scrollen heranzoomt.
 */
function meit_b_zoom( $title, $text = '' ) {
	$inner = array( meit_b_h( $title, 2, '', 'center' ) );
	if ( $text ) {
		$inner[] = meit_b_p( $text, '', 'center' );
	}
	return meit_b_group(
		$inner,
		array(
			'tag'   => 'section',
			'align' => 'full',
			'class' => 'meit-zoom-statement',
		)
	);
}

/**
 * Hinweisbox.
 */
function meit_b_note( $html ) {
	return meit_b_p( $html, 'meit-note' );
}

/**
 * Stichtag: zwei Fassungen eines Satzes. Die erste gilt bis einschließlich $last_day, die zweite ab dem
 * Tag danach – die Website zeigt je nach Datum die richtige (siehe inc/stichtag.php).
 * Nur innerhalb eines Absatzes, einer Tabellenzelle oder eines Listenpunkts verwenden.
 *
 * @param string $last_day Letzter Tag der ersten Fassung, JJJJ-MM-TT.
 * @param string $before   Text bis zu diesem Tag (leer = nichts).
 * @param string $after    Text danach (leer = nichts).
 * @return string
 */
function meit_b_wechsel( $last_day, $before, $after ) {
	$fmt  = function ( $day ) {
		return (int) substr( $day, 8, 2 ) . '.' . (int) substr( $day, 5, 2 ) . '.' . substr( $day, 0, 4 );
	};
	$next = gmdate( 'Y-m-d', strtotime( $last_day . ' 12:00:00 UTC' ) + DAY_IN_SECONDS );
	$out  = '' !== (string) $before ? '[meit_bis tag="' . $fmt( $last_day ) . '"]' . $before . '[/meit_bis]' : '';
	return $out . ( '' !== (string) $after ? '[meit_ab tag="' . $fmt( $next ) . '"]' . $after . '[/meit_ab]' : '' );
}

/**
 * Stichtag für einen ganzen Block: nur ab bzw. bis zu einem Datum ausgeben
 * (im Editor: „ME-IT: Animation & Sichtbarkeit“ → Anzeigen ab / bis).
 *
 * @param string $block Block-Markup (der äußerste Block bekommt die Einstellung).
 * @param string $ab    Erster Tag, JJJJ-MM-TT oder ''.
 * @param string $bis   Letzter Tag, JJJJ-MM-TT oder ''.
 * @return string
 */
function meit_b_zeit( $block, $ab = '', $bis = '' ) {
	return (string) preg_replace_callback(
		'/^<!-- wp:(\S+) (?:(\{.*?\}) )?-->/s',
		function ( $m ) use ( $ab, $bis ) {
			$attrs = isset( $m[2] ) ? json_decode( $m[2], true ) : array();
			$attrs = is_array( $attrs ) ? $attrs : array();
			if ( $ab ) {
				$attrs['meitAb'] = $ab;
			}
			if ( $bis ) {
				$attrs['meitBis'] = $bis;
			}
			return '<!-- wp:' . $m[1] . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . '-->';
		},
		(string) $block,
		1
	);
}

/**
 * Teile zusammenfügen.
 */
function meit_b_join() {
	$parts = func_get_args();
	$flat  = array();
	array_walk_recursive(
		$parts,
		function ( $p ) use ( &$flat ) {
			if ( '' !== (string) $p ) {
				$flat[] = $p;
			}
		}
	);
	return implode( "\n\n", $flat );
}

/* ---------- Motion 2.0: große Gestaltungs-Bausteine ---------- */

/**
 * Riesen-Laufschrift über die volle Breite. Begriffe mit „ · “ trennen.
 *
 * @param string $text    Begriffe.
 * @param string $variant '' (hell) oder 'dark'.
 */
function meit_b_ticker( $text, $variant = '' ) {
	return meit_b_group(
		array( meit_b_p( $text, 'is-style-ticker' ) ),
		array(
			'align'  => 'full',
			'layout' => 'flow',
			'class'  => trim( 'meit-ticker-band ' . ( 'dark' === $variant ? 'meit-ticker-band--dark' : '' ) ),
		)
	);
}

/**
 * Statement: Sektion wird beim Hineinscrollen dunkel, bleibt stehen, der Text füllt sich Wort für Wort.
 *
 * @param string $eyebrow Dachzeile.
 * @param string $html    Text (em = Akzentfarbe).
 * @param string $note    Kleiner Text darunter (optional).
 * @param string $buttons Buttons (meit_b_buttons, optional).
 * @param string $anchor  Sprungmarke (optional).
 */
function meit_b_statement( $eyebrow, $html, $note = '', $buttons = '', $anchor = '' ) {
	return meit_b_group(
		array(
			meit_b_group(
				array_filter(
					array(
						$eyebrow ? meit_b_p( $eyebrow, 'eyebrow' ) : '',
						meit_b_p( $html, 'is-style-statement-text' ),
						$note ? meit_b_p( $note, 'lead meit-statement-note' ) : '',
						$buttons,
					)
				),
				array(
					'align'  => 'wide',
					'layout' => 'flow',
					'class'  => 'meit-statement-inner',
				)
			),
		),
		array(
			'align'  => 'full',
			'class'  => 'is-style-switch-dark is-style-statement',
			'anchor' => $anchor,
		)
	);
}

/**
 * Karte für den Horizontal-Scroll („Spotlight“): Bild im Hintergrund, Text unten.
 *
 * Das Bild füllt eine hohe, schmale Karte (object-fit: cover) und wird deshalb in voller Größe
 * eingebunden. $focus wählt den Ausschnitt von links (0) bis rechts (100), z. B. 90 für ein
 * Panorama mit dem Motiv am rechten Rand (Klasse meit-fokus-90, siehe content.css).
 */
function meit_b_spot( $img, $eyebrow, $title, $text, $link_text = '', $url = '', $focus = null ) {
	$opts = array( 'size' => 'full' );
	if ( null !== $focus ) {
		$opts['class'] = 'meit-fokus-' . (int) $focus;
	}
	return meit_b_group(
		array_filter(
			array(
				meit_b_image( $img, $opts ),
				$eyebrow ? meit_b_p( $eyebrow, 'eyebrow' ) : '',
				meit_b_h( $title, 3 ),
				meit_b_p( $text ),
				$link_text ? meit_b_p( '<a href="' . esc_attr( $url ) . '">' . $link_text . ' →</a>', 'meit-spot__link' ) : '',
			)
		),
		array(
			'layout' => 'flow',
			'class'  => 'meit-spot',
		)
	);
}

/**
 * Horizontal-Scroll: am Computer gepinnt (seitwärts beim Scrollen), am Handy zum Wischen.
 *
 * @param array  $intro Blöcke der ersten Tafel (Überschrift, Text, Buttons).
 * @param array  $cards Weitere Tafeln (z. B. meit_b_spot()).
 * @param string $anchor Anker (optional).
 */
function meit_b_hscroll( $intro, $cards, $anchor = '' ) {
	array_unshift(
		$cards,
		meit_b_group(
			$intro,
			array(
				'layout' => 'flow',
				'class'  => 'meit-hs-intro',
			)
		)
	);
	return meit_b_group(
		$cards,
		array(
			'align'  => 'full',
			'layout' => 'flow',
			'class'  => 'is-style-hscroll is-style-section-dark',
			'anchor' => $anchor,
		)
	);
}

/**
 * Stapel-Karten: schieben sich beim Scrollen übereinander. $cards = [ [ Nummer, Titel, Text ], … ]
 */
function meit_b_stack( $cards ) {
	$items = array();
	foreach ( $cards as $c ) {
		$items[] = meit_b_group(
			array(
				meit_b_p( $c[0], 'meit-stack-card__num' ),
				meit_b_h( $c[1], 3 ),
				meit_b_p( $c[2] ),
			),
			array(
				'layout' => 'flow',
				'class'  => 'meit-stack-card',
			)
		);
	}
	return meit_b_group(
		$items,
		array(
			'align'  => 'wide',
			'layout' => 'flow',
			'class'  => 'is-style-stack',
		)
	);
}

/**
 * Leistungsliste groß mit Bildvorschau.
 *
 * @param string $slugs Slugs mit Komma (leer = Standard).
 */
function meit_b_biglist( $slugs = '' ) {
	$attrs = array( 'align' => 'wide' );
	if ( $slugs ) {
		$attrs['slugs'] = $slugs;
	}
	return meit_b_dynamic( 'meit/leistungsliste', $attrs );
}
