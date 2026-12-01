<?php
/**
 * ME-IT Baukasten im Block-Editor – die Elementor-/Wix-Funktionen, nativ in WordPress:
 *
 * - Jeder Block bekommt in der Seitenleiste „ME-IT: Animation & Sichtbarkeit“:
 *   Einblenden, Zoom, von links/rechts, Zoom beim Scrollen, Parallax, Verzögerung,
 *   „nur am Handy“ / „nur am Desktop“.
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
		if ( empty( $a['meitAnim'] ) && empty( $a['meitHide'] ) && empty( $a['meitDelay'] ) ) {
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
		} elseif ( in_array( $anim, array( 'fade', 'up', 'zoom', 'left', 'right', 'none' ), true ) ) {
			$p->set_attribute( 'data-reveal', 'up' === $anim ? '' : $anim );
		}
		if ( ! empty( $a['meitDelay'] ) ) {
			$p->set_attribute( 'data-reveal-delay', (string) min( 2000, absint( $a['meitDelay'] ) ) );
		}
		if ( ! empty( $a['meitHide'] ) && in_array( $a['meitHide'], array( 'mobile', 'desktop' ), true ) ) {
			$p->add_class( 'meit-hide-' . $a['meitHide'] );
		}
		return $p->get_updated_html();
	},
	10,
	2
);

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
		$css .= '--cyan:' . $accent . ';--cyan-2:' . $accent . ';--wp--preset--color--cyan:' . $accent . ';';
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
	$out = '<dl ' . get_block_wrapper_attributes( array( 'class' => 'meit-legal-data' ) ) . '>';
	foreach ( $rows as $label => $value ) {
		$value = trim( wp_strip_all_tags( (string) $value ) ) === '' ? '<em>' . esc_html__( 'bitte im Customizer ergänzen', 'meit' ) . '</em>' : $value;
		$out  .= '<dt>' . esc_html( $label ) . '</dt><dd>' . wp_kses_post( $value ) . '</dd>';
	}
	return $out . '</dl>';
}
