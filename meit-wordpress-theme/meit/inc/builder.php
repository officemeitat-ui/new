<?php
/**
 * ME-IT Baukasten im Block-Editor – die Elementor-/Wix-Funktionen, nativ in WordPress:
 *
 * - Jeder Block bekommt in der Seitenleiste „ME-IT: Animation & Sichtbarkeit“:
 *   Einblenden, Zoom, von links/rechts, Zoom beim Scrollen, Parallax, Verzögerung,
 *   „nur am Handy“ / „nur am Desktop“, „Anzeigen ab / bis“ einem Datum (Stichtag, siehe inc/stichtag.php).
 * - Karten (Gruppe im Stil „Karte“) bekommen eine Symbol-Auswahl mit Vorschau.
 * - Eigene Blöcke in der Kategorie „ME-IT Baukasten“: Ansprechpartner, Kontaktkarte,
 *   Kontaktformular, Google-Buttons, Impressum-Angaben.
 * - Markenfarben im Customizer (wirken auf Website und Editor).
 *
 * Die Einstellungen stehen nur im Block-Kommentar – der gespeicherte HTML-Code bleibt
 * unverändert, deshalb bleiben alle Blöcke gültig, auch wenn das Theme einmal wechselt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zusätzliche Attribute für alle Kern- und ME-IT-Blöcke (auch für die Server-Vorschau).
 */
add_filter(
	'register_block_type_args',
	function ( $args, $name ) {
		if ( 0 !== strpos( $name, 'core/' ) && 0 !== strpos( $name, 'meit/' ) ) {
			return $args;
		}
		$args['attributes'] = isset( $args['attributes'] ) ? $args['attributes'] : array();
		$args['attributes'] = array_merge(
			$args['attributes'],
			array(
				'meitAnim'  => array(
					'type'    => 'string',
					'default' => '',
				),
				'meitDelay' => array(
					'type'    => 'number',
					'default' => 0,
				),
				'meitHide'  => array(
					'type'    => 'string',
					'default' => '',
				),
				'meitShape' => array(
					'type'    => 'string',
					'default' => '',
				),
				// Stichtag (inc/stichtag.php): Block nur ab bzw. bis zu einem Datum ausgeben, JJJJ-MM-TT.
				'meitAb'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'meitBis'   => array(
					'type'    => 'string',
					'default' => '',
				),
			)
		);
		return $args;
	},
	10,
	2
);

/**
 * Animation/Sichtbarkeit beim Ausgeben auf das erste HTML-Element des Blocks setzen.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		$a = isset( $block['attrs'] ) ? $block['attrs'] : array();
		if ( empty( $a['meitAnim'] ) && empty( $a['meitHide'] ) && empty( $a['meitDelay'] ) && empty( $a['meitShape'] ) ) {
			return $html;
		}
		if ( '' === trim( (string) $html ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( ! $p->next_tag() ) {
			return $html;
		}
		$anim = isset( $a['meitAnim'] ) ? (string) $a['meitAnim'] : '';
		if ( in_array( $anim, array( 'scroll-zoom', 'parallax' ), true ) ) {
			$p->add_class( 'meit-' . $anim );
			$p->set_attribute( 'data-reveal', 'none' );
		} elseif ( in_array( $anim, array( 'fade', 'up', 'zoom', 'left', 'right', 'none', 'words', 'mask' ), true ) ) {
			$p->set_attribute( 'data-reveal', 'up' === $anim ? '' : $anim );
		} elseif ( 'fill' === $anim ) {
			$p->add_class( 'meit-fill' );
			$p->set_attribute( 'data-reveal', 'none' );
		} elseif ( 'magnetic' === $anim ) {
			$p->set_attribute( 'data-magnetic', '1' );
		}
		if ( ! empty( $a['meitDelay'] ) ) {
			$p->set_attribute( 'data-reveal-delay', (string) min( 2000, absint( $a['meitDelay'] ) ) );
		}
		if ( ! empty( $a['meitHide'] ) && in_array( $a['meitHide'], array( 'mobile', 'desktop' ), true ) ) {
			$p->add_class( 'meit-hide-' . $a['meitHide'] );
		}
		$shape = isset( $a['meitShape'] ) ? meit_shape_svg( (string) $a['meitShape'] ) : '';
		if ( $shape ) {
			$p->add_class( 'has-meit-shape' );
		}
		$html = $p->get_updated_html();
		if ( $shape ) {
			// Form direkt nach dem öffnenden Tag einsetzen (absolut positioniert).
			$html = preg_replace( '/^(\s*<[^>]+>)/', '$1' . $shape, $html, 1 );
		}
		return $html;
	},
	10,
	2
);

/**
 * Form-Übergänge zwischen Sektionen (wie bei Colibri): Welle, Schräge, Bogen – oben oder unten.
 * Die Farbe der Form richtet sich automatisch nach der angrenzenden Sektion (CSS).
 *
 * @param string $shape z. B. wave-bottom, tilt-top.
 * @return string SVG-Markup oder ''.
 */
function meit_shape_svg( $shape ) {
	$paths = array(
		'wave'  => 'M0 64 C 240 112 480 112 720 72 C 960 32 1200 24 1440 64 L1440 120 L0 120 Z',
		'tilt'  => 'M0 120 L1440 20 L1440 120 Z',
		'curve' => 'M0 120 C 360 20 1080 20 1440 120 Z',
	);
	if ( ! preg_match( '/^(wave|tilt|curve)-(top|bottom)$/', $shape, $m ) ) {
		return '';
	}
	return '<div class="meit-shape meit-shape--' . $m[2] . ' meit-shape--' . $m[1] . '" aria-hidden="true"><svg viewBox="0 0 1440 120" preserveAspectRatio="none" focusable="false"><path fill="currentColor" d="' . $paths[ $m[1] ] . '"/></svg></div>';
}

/**
 * Eigene Block-Kategorie.
 */
add_filter(
	'block_categories_all',
	function ( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'meit',
				'title' => __( 'ME-IT Baukasten', 'meit' ),
				'icon'  => null,
			)
		);
		return $categories;
	}
);

/**
 * Editor-Skript und Daten (Symbolliste).
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script(
			'meit-editor',
			MEIT_URI . '/assets/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-hooks', 'wp-compose', 'wp-server-side-render', 'wp-data', 'wp-i18n' ),
			meit_asset_version( 'assets/js/editor.js' ),
			true
		);
		wp_register_style( 'meit-editor-ui', false, array(), MEIT_VERSION );
		wp_enqueue_style( 'meit-editor-ui' );
		wp_add_inline_style(
			'meit-editor-ui',
			'.meit-icon-picker{display:grid;grid-template-columns:repeat(6,1fr);gap:6px}.meit-icon-picker__item{display:grid;place-items:center;aspect-ratio:1;border:1px solid #dcdcde;border-radius:8px;background:#fff;cursor:pointer;font-size:16px}.meit-icon-picker__item:hover{border-color:#00bcd4}.meit-icon-picker__item.is-active{border-color:#00bcd4;background:#e6f9fb;box-shadow:0 0 0 1px #00bcd4}'
		);
		wp_localize_script(
			'meit-editor',
			'meitEditor',
			array(
				'icons'    => array_values( array_diff( meit_icon_names(), array( 'menu', 'close', 'chevron-down', 'plus', 'arrow-right', 'check', 'linkedin', 'facebook', 'instagram' ) ) ),
				'iconBase' => MEIT_URI . '/assets/icons/',
			)
		);
	}
);

/**
 * Markenfarben aus dem Customizer als CSS-Variablen.
 *
 * @return string CSS oder ''.
 */
function meit_brand_css() {
	$accent = sanitize_hex_color( (string) get_theme_mod( 'meit_color_accent', '' ) );
	$dark   = sanitize_hex_color( (string) get_theme_mod( 'meit_color_dark', '' ) );
	$css    = '';
	if ( $accent && '#00bcd4' !== strtolower( $accent ) ) {
		$css .= '--cyan:' . $accent . ';--cyan-2:' . $accent . ';--brand-accent:' . $accent . ';--wp--preset--color--cyan:' . $accent . ';';
	}
	if ( $dark && '#0a1220' !== strtolower( $dark ) ) {
		$css .= '--ink:' . $dark . ';--wp--preset--color--ink:' . $dark . ';';
	}
	return $css ? ':root{' . $css . '}' : '';
}

add_action(
	'wp_head',
	function () {
		$css = meit_brand_css();
		if ( $css ) {
			echo '<style id="meit-brand">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	50
);

add_filter(
	'block_editor_settings_all',
	function ( $settings ) {
		$css = meit_brand_css();
		if ( $css ) {
			$settings['styles'][] = array( 'css' => str_replace( ':root', ':root,.editor-styles-wrapper', $css ) );
		}
		// Heller Farbstil: dieselben Regeln, .meit-light wird zur Editor-Fläche.
		if ( meit_is_light() && is_readable( MEIT_DIR . '/assets/css/light.css' ) ) {
			$light = (string) file_get_contents( MEIT_DIR . '/assets/css/light.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$light = str_replace( array( '.fx .meit-light', '.meit-light.fx', '.meit-light' ), array( '.editor-styles-wrapper', '.editor-styles-wrapper', '.editor-styles-wrapper' ), $light );
			$settings['styles'][] = array( 'css' => $light );
			if ( meit_brand_strong() && is_readable( MEIT_DIR . '/assets/css/brand.css' ) ) {
				$brand                = (string) file_get_contents( MEIT_DIR . '/assets/css/brand.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				// Im Editor gibt es kein .entry-content: Überschriften, Fotos usw. direkt im Editor-Bereich färben.
				$settings['styles'][] = array( 'css' => str_replace( array( '.meit-light.meit-brand .entry-content ', '.meit-light.meit-brand' ), array( '.editor-styles-wrapper ', '.editor-styles-wrapper' ), $brand ) );
			}
		}
		// Optik „Natürlich“: dieselbe Schrift und dieselben Formen im Editor.
		if ( meit_look_natural() && is_readable( MEIT_DIR . '/assets/css/natur.css' ) ) {
			$natur                = (string) file_get_contents( MEIT_DIR . '/assets/css/natur.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			// Regeln nur für den hellen Stil (.meit-natur.meit-light) gelten im Editor nur, wenn er hell ist.
			$natur_from          = meit_is_light() ? array( '.meit-natur.meit-light', 'body.meit-natur', '.meit-natur' ) : array( 'body.meit-natur', '.meit-natur' );
			$natur_to            = array_fill( 0, count( $natur_from ), '.editor-styles-wrapper' );
			$settings['styles'][] = array( 'css' => str_replace( $natur_from, $natur_to, $natur ) );
		}
		return $settings;
	}
);

/* ---------- Eigene Blöcke (serverseitig gerendert, im Editor mit Live-Vorschau) ---------- */

add_action(
	'init',
	function () {
		$blocks = array(
			'meit/ansprechpartner' => array(
				'attributes'      => array(
					'text' => array(
						'type'    => 'string',
						'default' => 'Bei ME-IT sprechen Sie nicht mit einer Hotline, sondern mit mir. Ich kenne Ihre IT, weil ich sie selbst eingerichtet habe.',
					),
				),
				'render_callback' => 'meit_render_ansprechpartner',
			),
			'meit/kontakt'         => array(
				'attributes'      => array(
					'titel' => array(
						'type'    => 'string',
						'default' => 'So erreichen Sie uns',
					),
				),
				'render_callback' => function ( $atts ) {
					return meit_block_wrap( do_shortcode( '[meit_kontakt titel="' . esc_attr( $atts['titel'] ) . '"]' ) );
				},
			),
			'meit/formular'        => array(
				'attributes'      => array(),
				'render_callback' => function () {
					return meit_block_wrap( do_shortcode( '[meit_formular]' ) );
				},
			),
			'meit/google'          => array(
				'attributes'      => array(),
				'render_callback' => 'meit_render_google_buttons',
			),
			'meit/impressum'       => array(
				'attributes'      => array(),
				'render_callback' => 'meit_render_impressum_daten',
			),
			'meit/urheberrecht'    => array(
				'attributes'      => array(
					'stufe' => array(
						'type'    => 'number',
						'default' => 3,
					),
				),
				'render_callback' => 'meit_render_urheberrecht',
			),
			'meit/datenschutz-technik' => array(
				'attributes'      => array(
					'stufe' => array(
						'type'    => 'number',
						'default' => 3,
					),
				),
				'render_callback' => 'meit_render_datenschutz_technik',
			),
			'meit/karte'           => array(
				'attributes'      => array(
					'query'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'height' => array(
						'type'    => 'number',
						'default' => 420,
					),
					'zoom'   => array(
						'type'    => 'number',
						'default' => 15,
					),
				),
				'render_callback' => 'meit_render_karte',
			),
		);
		foreach ( $blocks as $name => $args ) {
			register_block_type(
				$name,
				array_merge(
					$args,
					array(
						'editor_script' => 'meit-editor',
						'supports'      => array(
							'html'  => false,
							'align' => array( 'wide' ),
						),
					)
				)
			);
		}
	}
);

/**
 * Ausgabe eines eigenen Blocks mit den Block-Attributen (Ausrichtung, Klassen).
 *
 * @param string $html  Inhalt.
 * @param string $class Zusätzliche Klasse.
 * @return string
 */
function meit_block_wrap( $html, $class = '' ) {
	if ( '' === trim( (string) $html ) ) {
		return '';
	}
	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( $class ? array( 'class' => $class ) : array() ) : 'class="' . esc_attr( $class ) . '"';
	return '<div ' . $attrs . '>' . $html . '</div>';
}

/**
 * Block „Datenschutz: Technik dieser Website“: der Abschnitt aus meit_content_privacy_section(),
 * bei jedem Aufruf neu – schaltet man den Chat, den Rückruf, WhatsApp oder den Spam-Schutz ein oder aus,
 * stimmt die Datenschutzerklärung von selbst.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_datenschutz_technik( $atts ) {
	if ( ! function_exists( 'meit_content_privacy_section' ) ) {
		require_once get_template_directory() . '/content/legal.php';
	}
	$level = isset( $atts['stufe'] ) && 2 === (int) $atts['stufe'] ? 2 : 3;
	$html  = do_blocks( meit_content_privacy_section( $level ) );
	// Sprungmarke für Verweise wie „siehe Technik dieser Website“.
	$html = preg_replace( '/<h([23]) class="wp-block-heading">/', '<h$1 class="wp-block-heading" id="technik-dieser-website">', $html, 1 );
	/**
	 * Abschnitt „Technik dieser Website“ anpassen.
	 *
	 * @param string $html HTML des Abschnitts (ohne äußeren Rahmen).
	 */
	return meit_block_wrap( (string) apply_filters( 'meit_datenschutz_technik_html', $html ), 'meit-datenschutz-technik' );
}

/**
 * Block „Ansprechpartner“: Foto, Name, Rolle, persönlicher Satz, direkte Kontaktwege.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_ansprechpartner( $atts ) {
	$id    = meit_media_id( 'michael' );
	$photo = $id ? wp_get_attachment_image(
		$id,
		'medium_large',
		false,
		array(
			'class'   => 'meit-person__photo',
			'loading' => 'lazy',
		)
	) : '';
	$mail  = antispambot( meit_opt( 'email' ) );
	ob_start();
	?>
	<div <?php echo get_block_wrapper_attributes( array( 'class' => 'meit-person' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<?php if ( $photo ) : ?>
			<div class="meit-person__media"><?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
		<div class="meit-person__body">
			<p class="eyebrow"><?php esc_html_e( 'Ihr Ansprechpartner', 'meit' ); ?></p>
			<p class="meit-person__name"><?php echo esc_html( meit_opt( 'founder' ) ); ?></p>
			<p class="meit-person__role"><?php echo esc_html( sprintf( /* translators: %1$s Firma, %2$s Ort */ __( 'Gründer und Techniker, %1$s in %2$s', 'meit' ), meit_opt( 'company' ), meit_opt( 'city' ) ) ); ?></p>
			<blockquote class="meit-person__quote"><p><?php echo esc_html( $atts['text'] ); ?></p></blockquote>
			<div class="hero-actions">
				<a class="btn btn--primary" href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo meit_icon( 'phone', 'btn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( meit_opt( 'phone' ) ); ?></span></a>
				<a class="btn btn--outline" href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo meit_icon( 'mail', 'btn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $mail ); ?></span></a>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Block „Google“: Route, Bewertungen, Bewertung schreiben (Links aus dem Customizer).
 *
 * @return string
 */
function meit_render_google_buttons() {
	$links = array_filter(
		array(
			array( __( 'Bewertungen auf Google', 'meit' ), meit_opt( 'google_profile' ), 'sparkles' ),
			array( __( 'Bewertung schreiben', 'meit' ), meit_opt( 'google_review' ), 'check-circle' ),
		),
		function ( $l ) {
			return ! empty( $l[1] );
		}
	);
	if ( ! $links ) {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p class="meit-note">' . esc_html__( 'Hier erscheinen „Bewertungen auf Google“ und „Bewertung schreiben“, sobald im Customizer (ME-IT Firmendaten) das Google-Unternehmensprofil und der Bewertungslink eingetragen sind.', 'meit' ) . '</p>' : '';
	}
	$out = '<div ' . get_block_wrapper_attributes( array( 'class' => 'meit-google hero-actions' ) ) . '>';
	foreach ( $links as $l ) {
		$out .= '<a class="btn btn--outline" href="' . esc_url( $l[1] ) . '" target="_blank" rel="noopener">' . meit_icon( $l[2], 'btn-icon' ) . '<span>' . esc_html( $l[0] ) . '</span></a>';
	}
	return $out . '</div>';
}

/**
 * Block „Impressum-Angaben“: Pflichtangaben nach § 5 ECG, § 63 GewO und § 25 MedienG
 * aus den Firmendaten im Customizer – bleibt so automatisch gleich mit Fußzeile und Google-Daten.
 *
 * @return string
 */
function meit_render_impressum_daten() {
	$rows = array(
		__( 'Medieninhaber und Diensteanbieter', 'meit' ) => meit_opt( 'legal_name' ),
		__( 'Unternehmensgegenstand', 'meit' )            => meit_opt( 'business_purpose' ),
		__( 'Anschrift', 'meit' )                         => meit_opt( 'street' ) . ', ' . meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) . ', Österreich',
		__( 'Telefon', 'meit' )                           => '<a href="' . esc_url( meit_phone_href() ) . '">' . esc_html( meit_opt( 'phone' ) ) . '</a>',
		__( 'E-Mail', 'meit' )                            => '<a href="mailto:' . esc_attr( antispambot( meit_opt( 'email' ) ) ) . '">' . esc_html( antispambot( meit_opt( 'email' ) ) ) . '</a>',
		__( 'UID-Nummer', 'meit' )                        => meit_opt( 'vat' ),
		__( 'Gewerbe (Berufsbezeichnung)', 'meit' )       => meit_opt( 'trade' ),
		__( 'Verliehen in', 'meit' )                      => 'Österreich',
		__( 'Gewerbebehörde', 'meit' )                    => meit_opt( 'authority' ),
		__( 'Kammer', 'meit' )                            => meit_opt( 'chamber' ),
		__( 'Anwendbare Rechtsvorschriften', 'meit' )     => 'Gewerbeordnung (GewO), abrufbar unter <a href="https://www.ris.bka.gv.at" target="_blank" rel="noopener">www.ris.bka.gv.at</a>',
	);
	// Leere Angaben: Besucher sehen keinen Platzhaltertext („bitte ergänzen“ wirkt unfertig),
	// angemeldete Administratoren einen deutlichen Hinweis, was noch fehlt.
	$admin = current_user_can( 'edit_theme_options' );
	$empty = function ( $v ) {
		return '' === trim( wp_strip_all_tags( (string) $v ) );
	};
	if ( $empty( meit_opt( 'trade' ) ) && ! $admin ) {
		unset( $rows[ __( 'Verliehen in', 'meit' ) ] );
	}
	$out = '<dl ' . get_block_wrapper_attributes( array( 'class' => 'meit-legal-data' ) ) . '>';
	foreach ( $rows as $label => $value ) {
		if ( $empty( $value ) ) {
			if ( ! $admin ) {
				continue;
			}
			$value = '<em class="meit-legal-data__missing">' . esc_html__( 'Fehlt noch – bitte im Customizer unter „ME-IT Firmendaten“ ergänzen (nur für Administratoren sichtbar)', 'meit' ) . '</em>';
		}
		$out .= '<dt>' . esc_html( $label ) . '</dt><dd>' . wp_kses_post( $value ) . '</dd>';
	}
	return $out . '</dl>';
}


/**
 * Block „Google-Karte (2-Klick)“: Es wird nichts von Google geladen, bis jemand auf
 * „Karte laden“ klickt. Auf Wunsch merkt sich der Browser die Entscheidung (localStorage).
 *
 * Mit Real Cookie Banner gilt die Entscheidung aus dem Cookie-Banner: Ist dort „Google Maps“
 * erlaubt, lädt die Karte sofort; dauerhaft erlauben oder widerrufen geht über die
 * Cookie-Einstellungen statt über das Kästchen. Der Klick auf „Karte laden“ bleibt als
 * Einwilligung für diesen einen Aufruf. Name des Dienstes im Banner: Filter
 * `meit_rcb_maps_service` (Vorgabe google-maps).
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_karte( $atts ) {
	$query   = trim( (string) $atts['query'] );
	$query   = $query ? $query : meit_opt( 'company' ) . ', ' . meit_address_line();
	$zoom    = max( 3, min( 20, (int) $atts['zoom'] ) );
	$height  = max( 240, min( 900, (int) $atts['height'] ) );
	$src     = 'https://maps.google.com/maps?q=' . rawurlencode( $query ) . '&z=' . $zoom . '&output=embed';
	$privacy = meit_page_by_slug( 'dsgvo' );
	$privacy = $privacy ? $privacy : ( get_privacy_policy_url() ? get_post( url_to_postid( get_privacy_policy_url() ) ) : null );
	$cmp     = meit_rcb_active() ? (string) apply_filters( 'meit_rcb_maps_service', 'google-maps' ) : '';
	ob_start();
	?>
	<div <?php echo get_block_wrapper_attributes( array( 'class' => 'meit-map' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo meit_rcb_skip_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-map data-src="<?php echo esc_url( $src ); ?>" data-title="<?php echo esc_attr( sprintf( /* translators: %s: Ort */ __( 'Karte: %s', 'meit' ), $query ) ); ?>"<?php echo $cmp ? ' data-cmp-service="' . esc_attr( $cmp ) . '"' : ''; ?>>
		<div class="meit-map__frame" style="--map-h:<?php echo (int) $height; ?>px">
			<div class="meit-map__consent">
				<span class="meit-map__pin"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<p class="meit-map__address"><strong><?php echo esc_html( meit_opt( 'company' ) ); ?></strong><br><?php echo esc_html( meit_address_line_nb() ); ?></p>
				<button type="button" class="btn btn--primary needs-js" data-meit-map-load><span><?php esc_html_e( 'Karte laden', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<?php if ( $cmp ) : ?>
					<p class="meit-map__cmp"><?php esc_html_e( 'Karten immer gleich laden:', 'meit' ); ?> <a href="#consent-change"><?php esc_html_e( 'in den Cookie-Einstellungen erlauben', 'meit' ); ?></a></p>
				<?php else : ?>
					<label class="meit-map__remember needs-js"><input type="checkbox" data-meit-map-remember> <?php esc_html_e( 'Karten künftig automatisch laden', 'meit' ); ?></label>
				<?php endif; ?>
				<p class="meit-map__note">
					<?php esc_html_e( 'Beim Laden der Karte werden Daten (z. B. Ihre IP-Adresse) an Google übertragen.', 'meit' ); ?>
					<?php if ( $privacy ) : ?>
						<a href="<?php echo esc_url( get_permalink( $privacy ) ); ?>"><?php esc_html_e( 'Mehr in der Datenschutzerklärung', 'meit' ); ?></a>
					<?php endif; ?>
					· <a href="<?php echo esc_url( meit_opt( 'maps_url' ) ? meit_opt( 'maps_url' ) : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'In Google Maps öffnen', 'meit' ); ?></a>
				</p>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/* ---------- Leistungen: Katalog und große Liste mit Bildvorschau ---------- */

/**
 * Kurzinfo zu allen Leistungsseiten (Querverweise, Leistungsliste).
 *
 * @return array slug => [ Titel, Symbol, Kurztext ]
 */
function meit_service_catalog() {
	return array(
		'edr-mdr-soc'                              => array( 'EDR, MDR & SOC', 'radar', 'Angriffe rund um die Uhr erkennen und stoppen, mit Security-Analysten im Hintergrund.' ),
		'it-notfall'                               => array( 'IT-Notfall', 'alert', 'Hackerangriff, Erpressungstrojaner, Phishing oder Ausfall: Sofortmaßnahmen und direkte Hilfe.' ),
		'it-sicherheitscheck'                      => array( 'IT-Sicherheits-Check', 'target', 'Zehn Fragen, zwei Minuten: Wo steht Ihr Betrieb bei der IT-Sicherheit?' ),
		'it-sicherheit-testen'                     => array( 'Kostenlose IT-Tools', 'sparkles', 'Sicherheits-Check, NIS2-Check, E-Mail-, Website-, Support-Ende-, Backup- und Cyberversicherungs-Check, Phishing-Test, Passwort-Check, Ausfallkosten-Rechner. Ohne Anmeldung.' ),
		'nis2-check'                               => array( 'NIS2-Check', 'file-check', 'Fällt Ihr Betrieb unter das NISG 2026? Einstufung, Fristen und Pflichten in zwei Minuten.' ),
		'e-mail-check'                             => array( 'E-Mail-Check', 'mail-check', 'Kann man Ihre Absenderadresse fälschen? SPF, DKIM und DMARC Ihrer Domain in Sekunden prüfen.' ),
		'website-check'                            => array( 'Website-Check', 'web-check', 'Wie sicher ist Ihre Website eingerichtet? Zertifikat, HTTPS, HSTS und Schutz-Header in Sekunden prüfen.' ),
		'support-ende-check'                       => array( 'Support-Ende-Check', 'calendar-check', 'Bekommen Windows, Server und Office noch Sicherheitsupdates? Alle Termine mit Zeitstrahl und Kalender-Erinnerung.' ),
		'sicherheitswarnungen'                     => array( 'Aktuelle Sicherheitswarnungen', 'shield-alert', 'Die neuesten Warnungen von CERT.at, stündlich aktualisiert und eingeordnet: ausgenutzt, kritisch, Update da?' ),
		'backup-check'                             => array( 'Backup-Check', 'backup', 'Übersteht Ihre Datensicherung Trojaner, Brand und Defekt? Prüfung nach 3-2-1-1-0, mit Dauer der Wiederherstellung.' ),
		'cyberversicherung'                        => array( 'Cyberversicherung', 'umbrella', 'Bereit für den Fragebogen der Versicherung? Zwölf typische Fragen mit Auswertung, auf Wunsch auch der Kontakt zu einer guten Versicherung.' ),
		'netzwerk-check'                           => array( 'Netzwerk- & WLAN-Check', 'wifi', 'Wie sicher sind Router, Firewall und WLAN? Zwölf Fragen zu Werkspasswort, Updates, WPA3, Gäste-WLAN und Fernzugriff, mit Auswertung.' ),
		'microsoft-365-check'                      => array( 'Microsoft-365-Check', 'cloud', 'Ist Ihr Microsoft 365 richtig eingestellt? Zwölf Fragen zu Zwei-Faktor-Anmeldung, Admin-Konten, Weiterleitungen, Freigaben und Sicherung, mit Auswertung.' ),
		'phishing-test'                            => array( 'Phishing-Test', 'hook', 'Neun typische Mails und SMS: echt oder Falle? Mit Auflösung und markierten Warnzeichen.' ),
		'passwort-check'                           => array( 'Passwort-Check', 'key', 'Wie lange bräuchte ein Angreifer für Ihr Passwort? Mit Generator für sichere Passphrasen.' ),
		'it-lexikon'                               => array( 'IT-Lexikon', 'book', 'Fachbegriffe von 3-2-1-Regel bis Zero-Day, kurz und verständlich erklärt.' ),
		'it-risikoanalyse-fuer-unternehmen'        => array( 'IT-Risikoanalyse', 'search', 'Schwachstellen bei Microsoft 365, Firewall, Backup und E-Mail finden, bevor etwas passiert.' ),
		'securepoint-firewall-it-security'         => array( 'Firewall & IT-Security', 'shield', 'Securepoint-Firewalls, Virenschutz, E-Mail-Sicherheit und Awareness-Schulungen.' ),
		'cloud-backup-disaster-recovery'           => array( 'Cloud Backup & Disaster Recovery', 'backup', 'Mehrstufige Sicherung mit Kopie außer Haus und getesteter Wiederherstellung.' ),
		'windows-server-office-365'                => array( 'Windows Server & Microsoft 365', 'server', 'Einrichtung, Migration und Betreuung von Server, E-Mail, Teams und SharePoint.' ),
		'ki-im-betrieb'                            => array( 'KI im Betrieb', 'message', 'Copilot oder ChatGPT im Firmenalltag: Rechte aufräumen, Regeln festlegen, einrichten, einschulen.' ),
		'netzwerk-wlan-loesungen'                  => array( 'Netzwerk & WLAN', 'network', 'Strukturierte Netzwerke, VLANs und WLAN, das auch unter Last stabil bleibt.' ),
		'virtualisierung'                          => array( 'Virtualisierung', 'cpu', 'Mehrere Server auf einer Maschine: weniger Hardware, schnellere Wiederherstellung.' ),
		'voip-video-kommunikation'                 => array( 'VoIP & Video', 'phone', 'Telefonanlage aus der Cloud, Softphones und Anbindung an Microsoft Teams.' ),
		'hardware-verkauf'                         => array( 'Hardware-Verkauf', 'laptop', 'PCs, Laptops, Server und Netzwerktechnik, passend ausgewählt, eingerichtet und betreut.' ),
		'drucker-plotter-service-hallein-salzburg' => array( 'Drucker & Plotter', 'printer', 'Beratung, Verkauf und Einrichtung, dazu die Reparatur von HP-DesignJet-Plottern.' ),
		'it-fuer-ordinationen'                     => array( 'IT für Ordinationen', 'stethoscope', 'Praxis-IT mit Wartung außerhalb der Sprechstunde und geprüften Backups.' ),
		'neugruender'                              => array( 'IT für Neugründer', 'rocket', 'Vom ersten E-Mail-Postfach bis zum fertigen Arbeitsplatz, so eingerichtet, dass es mitwächst.' ),
		'services'                                 => array( 'Laufende IT-Betreuung', 'layers', 'Ihre externe IT-Abteilung: Monitoring, Updates, Support und Dokumentation.' ),
		'privatkunden'                             => array( 'Für Privatkunden', 'home', 'PC-Hilfe, WLAN, Backup und Videoüberwachung für zuhause.' ),
		'pc-laptop-service'                        => array( 'PC- & Laptop-Service', 'laptop', 'Reparatur, Aufrüstung, Virenentfernung und Datenrettung.' ),
		'wlan-heimnetzwerke'                       => array( 'WLAN & Heimnetzwerk', 'wifi', 'Mesh-WLAN, Access Points und stabiles Internet in jedem Zimmer.' ),
		'backup-datensicherheit'                   => array( 'Backup & Datensicherheit', 'backup', 'Fotos und Dokumente automatisch sichern, lokal und in der Cloud.' ),
		'videoueberwachung-zuhause'                => array( 'Videoüberwachung', 'camera', 'Kameras planen, montieren und am Handy einrichten, datenschutzkonform.' ),
		'contact'                                  => array( 'Kontakt', 'mail', 'Rufen Sie an oder schreiben Sie uns. Wir melden uns rasch zurück.' ),
	);
}

/**
 * Standard-Auswahl der Leistungsliste.
 *
 * @return string
 */
function meit_biglist_default() {
	return 'edr-mdr-soc, securepoint-firewall-it-security, cloud-backup-disaster-recovery, windows-server-office-365, ki-im-betrieb, netzwerk-wlan-loesungen, virtualisierung, voip-video-kommunikation, hardware-verkauf, drucker-plotter-service-hallein-salzburg, it-risikoanalyse-fuer-unternehmen';
}

/**
 * Block „Leistungsliste groß“: große Zeilen, Bildvorschau folgt der Maus (Desktop),
 * kleines Vorschaubild am Handy.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_leistungsliste( $atts ) {
	$slugs = array_filter( array_map( 'trim', explode( ',', (string) ( isset( $atts['slugs'] ) && '' !== trim( (string) $atts['slugs'] ) ? $atts['slugs'] : meit_biglist_default() ) ) ) );
	$cat   = meit_service_catalog();
	$rows  = '';
	$n     = 0;
	foreach ( $slugs as $slug ) {
		$page = meit_page_by_slug( sanitize_title( $slug ) );
		if ( ! $page ) {
			continue;
		}
		++$n;
		$label = isset( $cat[ $slug ] ) ? $cat[ $slug ][0] : html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES, 'UTF-8' );
		$desc  = isset( $cat[ $slug ] ) ? $cat[ $slug ][2] : (string) get_post_meta( $page->ID, '_meit_meta_desc', true );
		$big   = get_the_post_thumbnail_url( $page, 'medium_large' );
		$thumb = get_the_post_thumbnail_url( $page, 'thumbnail' );
		// Seiten ohne Beitragsbild (z. B. EDR mit Radar-Grafik) bekommen ein passendes Bild aus dem Theme.
		$fallback = array(
			'edr-mdr-soc'         => 'monitoring',
			'it-sicherheitscheck' => 'risikoanalyse-matrix',
		);
		if ( ! $big && isset( $fallback[ $slug ] ) && function_exists( 'meit_media_id' ) && meit_media_id( $fallback[ $slug ] ) ) {
			$big   = wp_get_attachment_image_url( meit_media_id( $fallback[ $slug ] ), 'medium_large' );
			$thumb = wp_get_attachment_image_url( meit_media_id( $fallback[ $slug ] ), 'thumbnail' );
		}
		$rows .= '<a class="meit-biglist__row" href="' . esc_url( get_permalink( $page ) ) . '"' . ( $big ? ' data-img="' . esc_url( $big ) . '"' : '' ) . ' data-cursor="' . esc_attr__( 'Ansehen', 'meit' ) . '">'
			. '<span class="meit-biglist__num">' . esc_html( sprintf( '%02d', $n ) ) . '</span>'
			. '<span class="meit-biglist__title">' . esc_html( $label ) . '</span>'
			. '<span class="meit-biglist__desc">' . esc_html( $desc ) . '</span>'
			. ( $thumb ? '<span class="meit-biglist__thumb"><img src="' . esc_url( $thumb ) . '" alt="" width="150" height="150" loading="lazy" decoding="async"></span>' : '<span class="meit-biglist__thumb"></span>' )
			. '<span class="meit-biglist__arrow" aria-hidden="true">' . meit_icon( 'arrow-right' ) . '</span>'
			. '</a>';
	}
	if ( '' === $rows ) {
		return '';
	}
	return meit_block_wrap( '<nav class="meit-biglist" data-meit-biglist aria-label="' . esc_attr__( 'Leistungen', 'meit' ) . '">' . $rows . '</nav>' );
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/leistungsliste',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'slugs' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_leistungsliste',
			)
		);
	}
);
