<?php
/**
 * Wort-Fenster (Block meit/wortfenster): Ein riesiges Wort, in dessen Buchstaben ein Foto liegt.
 * Beim Scrollen bleibt der Abschnitt stehen und die Kamera „fliegt“ durch den dicksten Strich eines
 * Buchstabens ins Foto hinein, bis es den ganzen Bildschirm füllt. Danach erscheinen Überschrift,
 * Text und Knopf auf dem Foto.
 *
 * Aufbau: Das Wort ist eine SVG-Maske über dem Foto (assets/js/wortfenster.js vergrößert die Maske um
 * den Punkt, an dem der Strich am dicksten ist – das funktioniert mit jedem Wort). Überschrift, Text
 * und Knopf sind normaler, lesbarer Inhalt.
 * Ohne JavaScript, bei „Bewegung reduzieren“ oder ausgeschalteten Animationen steht das Foto mit dem
 * Text einfach als großes Bild da – ohne Stehenbleiben und ohne Maske.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme-Bilder, die sich für das Wort-Fenster eignen (Schlüssel aus content/media/media.json).
 *
 * @return array Schlüssel => Bezeichnung.
 */
function meit_wortfenster_images() {
	return apply_filters(
		'meit_wortfenster_images',
		array(
			'hero-virtualisierung' => __( 'Server mit virtuellen Maschinen', 'meit' ),
			'hero-services'        => __( 'Geräte, Cloud und Büro', 'meit' ),
			'hero-netzwerk'        => __( 'WLAN und Netzwerk im Büro', 'meit' ),
			'hero-hardware'        => __( 'PC, Laptop, Server und Telefon', 'meit' ),
			'server-storage'       => __( 'Server und Speicher im Serverschrank', 'meit' ),
			'hero-firewall'        => __( 'Firewall im Büro', 'meit' ),
			'hero-backup'          => __( 'Backup und Wiederherstellung', 'meit' ),
			'netzwerk-switch'      => __( 'Switch und Access Points', 'meit' ),
			'hero-server'          => __( 'Windows Server und Microsoft 365', 'meit' ),
		)
	);
}

/**
 * Standardwerte des Blocks (auch für die Startseite).
 *
 * @return array
 */
function meit_wortfenster_defaults() {
	return array(
		'word'       => 'Betreut.',
		'mediaKey'   => 'hero-virtualisierung',
		'imageId'    => 0,
		'label'      => 'Laufende IT-Betreuung',
		'tagline'    => 'Überwacht. Gewartet. Erreichbar.',
		'eyebrow'    => 'Ihre externe IT-Abteilung',
		'title'      => 'Ihre IT läuft. <em>Wir schauen drauf.</em>',
		'text'       => 'Server, Arbeitsplätze, Backups und Netzwerk werden laufend überwacht, Updates und Umstellungen erledigen wir in Randzeiten – und Sie haben einen festen Ansprechpartner aus Hallein.',
		'buttonText' => 'So funktioniert laufende IT-Betreuung',
		'buttonUrl'  => '',
	);
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-wortfenster',
			MEIT_URI . '/assets/js/wortfenster.js',
			array(),
			meit_asset_version( 'assets/js/wortfenster.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		// meit-main gibt es nur auf der Website; im Editor kommen die Grundstile über add_editor_style.
		wp_register_style( 'meit-wortfenster', MEIT_URI . '/assets/css/wortfenster.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/wortfenster.css' ) );

		$attributes = array(
			'align' => array(
				'type'    => 'string',
				'default' => 'full',
			),
		);
		foreach ( meit_wortfenster_defaults() as $key => $default ) {
			$attributes[ $key ] = array(
				'type'    => is_int( $default ) ? 'integer' : 'string',
				'default' => $default,
			);
		}

		register_block_type(
			'meit/wortfenster',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-wortfenster',
				'attributes'      => $attributes,
				'supports'        => array(
					'html'  => false,
					'align' => array( 'full' ),
				),
				'render_callback' => 'meit_render_wortfenster',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite ein Wort-Fenster enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/wortfenster', $post ) ) {
			wp_enqueue_style( 'meit-wortfenster' );
		}
	},
	30
);

/**
 * Erlaubtes HTML in der Überschrift und im Text.
 *
 * @param string $text Text.
 * @return string
 */
function meit_wortfenster_kses( $text ) {
	return wp_kses(
		(string) $text,
		array(
			'em'     => array(),
			'strong' => array(),
			'br'     => array(),
		)
	);
}

/**
 * Block meit/wortfenster.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_wortfenster( $a ) {
	$a = wp_parse_args( is_array( $a ) ? $a : array(), meit_wortfenster_defaults() );

	$word = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $a['word'] ) ) );
	$word = '' !== $word ? $word : 'IT.';
	$word = function_exists( 'mb_substr' ) ? mb_substr( $word, 0, 14 ) : substr( $word, 0, 14 );

	$id  = absint( $a['imageId'] );
	$key = sanitize_key( (string) $a['mediaKey'] );
	if ( ! $id && '' !== $key ) {
		$id = meit_media_id( $key );
	}
	$src = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
	if ( ! $src && '' !== $key ) {
		$src = meit_media_url( $key, 'full' );
	}
	if ( ! $src ) {
		return '';
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-wortfenster' );
		wp_enqueue_script( 'meit-wortfenster' );
	}

	$url = (string) $a['buttonUrl'];
	if ( '' === $url && function_exists( 'meit_page_by_slug' ) ) {
		$page = meit_page_by_slug( 'services' );
		$url  = $page ? get_permalink( $page ) : '';
	}

	$uid     = wp_unique_id( 'meitwf-' );
	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-wf' ) ) : '';
	if ( '' === $wrapper ) {
		$wrapper = 'class="meit-wf alignfull"';
	} elseif ( false === strpos( $wrapper, 'alignfull' ) ) {
		$wrapper = preg_replace( '/class="/', 'class="alignfull ', $wrapper, 1 );
	}
	$title_id = $uid . '-title';

	if ( $id ) {
		$img = wp_get_attachment_image(
			$id,
			'full',
			false,
			array(
				'class'    => 'meit-wf__img',
				'alt'      => '',
				'sizes'    => '100vw',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	} else {
		$img = '<img class="meit-wf__img" src="' . esc_url( $src ) . '" alt="" loading="lazy" decoding="async">';
	}

	ob_start();
	?>
	<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-wf<?php echo $a['title'] ? ' aria-labelledby="' . esc_attr( $title_id ) . '"' : ''; ?>>
		<div class="meit-wf__stage" data-wf-stage>
			<div class="meit-wf__photo" data-wf-photo><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<svg class="meit-wf__svg" data-wf-svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
				<defs>
					<mask id="<?php echo esc_attr( $uid ); ?>-m" maskUnits="userSpaceOnUse" x="0" y="0" width="100" height="100" data-wf-mask>
						<rect x="0" y="0" width="100" height="100" fill="#000" data-wf-mrect />
						<g data-wf-zoom><text class="meit-wf__word" fill="#fff" text-anchor="middle" data-wf-word><?php echo esc_html( $word ); ?></text></g>
					</mask>
				</defs>
				<image data-wf-pic href="<?php echo esc_url( $src ); ?>" preserveAspectRatio="xMidYMid slice" mask="url(#<?php echo esc_attr( $uid ); ?>-m)" />
			</svg>
			<div class="meit-wf__shade" data-wf-shade aria-hidden="true"></div>

			<?php if ( $a['label'] || $a['tagline'] ) : ?>
				<div class="meit-wf__bar" data-wf-bar aria-hidden="true">
					<?php if ( $a['label'] ) : ?>
						<span class="meit-wf__label"><?php echo esc_html( $a['label'] ); ?></span>
					<?php endif; ?>
					<?php if ( $a['tagline'] ) : ?>
						<span class="meit-wf__tagline"><?php echo esc_html( $a['tagline'] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="meit-wf__content" data-wf-content>
				<?php if ( $a['eyebrow'] ) : ?>
					<p class="eyebrow meit-wf__eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( $a['title'] ) : ?>
					<h2 class="meit-wf__title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo meit_wortfenster_kses( $a['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
				<?php endif; ?>
				<?php if ( $a['text'] ) : ?>
					<p class="meit-wf__text"><?php echo meit_wortfenster_kses( $a['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
				<?php if ( $a['buttonText'] && $url ) : ?>
					<p class="meit-wf__actions"><a class="btn btn--primary" href="<?php echo esc_url( $url ); ?>"><span><?php echo esc_html( $a['buttonText'] ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
