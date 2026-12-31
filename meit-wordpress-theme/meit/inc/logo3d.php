<?php
/**
 * Logo-Szene (Block meit/logo-szene): Das ME-IT-Logo als 3D-Wolke aus Partikeln.
 *
 * Beim Scrollen ziehen Textkarten vorbei, die Partikel formen dazu jeweils ein Bild:
 * Logo (Überschrift) → Schild (1. Zeile) → Globus (2. Zeile) → Person (3. Zeile) → wieder das Logo.
 * Gedacht für den Slogan „sicher | innovativ | persönlich“, die Texte sind frei bearbeitbar.
 *
 * Alle Texte sind normaler, lesbarer Inhalt (h2, h3, Absätze). Die Grafik ist Schmuck
 * (aria-hidden). Ohne WebGL, ohne JavaScript oder mit „Animationen aus“ steht das Logo als
 * Bild über drei Karten – nichts fehlt.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standard-Zeilen: eine Zeile pro Form, „Titel | Text“.
 */
function meit_l3d_default_steps() {
	return implode(
		"\n",
		array(
			'Sicher | Firewall, Virenschutz bzw. EDR, Zwei-Faktor-Anmeldung und Backups greifen ineinander. Sicherungen werden nicht nur gemacht, sondern regelmäßig zurückgespielt und geprüft.',
			'Innovativ | Microsoft 365, Cloud-Backup, Virtualisierung und EDR mit 24/7-Überwachung durch ein Security Operations Center: moderne Technik dort, wo sie Ihrem Betrieb nützt. Wir setzen dabei auf bewährte Hersteller statt auf Experimente.',
			'Persönlich | IT-Betreuung direkt aus Hallein: Vieles lösen wir sofort per Fernwartung, die Sie selbst freigeben. Muss es vor Ort sein, sind die Wege im Tennengau kurz.',
		)
	);
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-logo3d',
			MEIT_URI . '/assets/js/logo3d.js',
			array(),
			meit_asset_version( 'assets/js/logo3d.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'meit-logo3d', MEIT_URI . '/assets/css/logo3d.css', array( 'meit-main' ), meit_asset_version( 'assets/css/logo3d.css' ) );

		register_block_type(
			'meit/logo-szene',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'eyebrow'  => array(
						'type'    => 'string',
						'default' => 'Wofür ME-IT steht',
					),
					'title'    => array(
						'type'    => 'string',
						'default' => 'Sicher, innovativ, persönlich',
					),
					'intro'    => array(
						'type'    => 'string',
						'default' => 'Drei Wörter stehen in unserem Logo. Das bedeuten sie im Alltag Ihres Betriebs:',
					),
					'steps'    => array(
						'type'    => 'string',
						'default' => meit_l3d_default_steps(),
					),
					'outro'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'btnText'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'btnUrl'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'align'    => array(
						'type'    => 'string',
						'default' => 'full',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'full' ),
				),
				'render_callback' => 'meit_render_logo3d',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite die Logo-Szene enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/logo-szene', $post ) ) {
			wp_enqueue_style( 'meit-logo3d' );
		}
	},
	30
);

/**
 * Block meit/logo-szene.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_logo3d( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'steps'   => meit_l3d_default_steps(),
			'outro'   => '',
			'btnText' => '',
			'btnUrl'  => '',
		)
	);
	$steps = array_slice( meit_story_parse_steps( $a['steps'] ), 0, 3 );
	if ( ! $steps ) {
		return '';
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-logo3d' );
		wp_enqueue_script( 'meit-logo3d' );
	}

	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-l3d' ) ) : '';
	if ( '' === $wrapper ) {
		$wrapper = 'class="meit-l3d alignfull"';
	}
	$shapes = array( 'shield', 'globe', 'person' );
	$logo   = MEIT_URI . '/assets/img/me-it-logo-800.png';

	ob_start();
	?>
	<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-l3d>
		<div class="meit-l3d__stage" data-l3d-stage aria-hidden="true">
			<img class="meit-l3d__logo" data-l3d-logo src="<?php echo esc_url( $logo ); ?>" width="800" height="586" alt="" loading="lazy" decoding="async">
		</div>
		<div class="meit-l3d__cards">
			<div class="meit-l3d__card meit-l3d__card--intro" data-l3d-card>
				<div class="meit-l3d__text">
					<?php if ( $a['eyebrow'] ) : ?>
						<p class="eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
					<?php endif; ?>
					<?php if ( $a['title'] ) : ?>
						<h2 class="meit-l3d__title"><?php echo meit_story_kses( $a['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
					<?php endif; ?>
					<?php if ( $a['intro'] ) : ?>
						<p class="meit-l3d__intro"><?php echo meit_story_kses( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php foreach ( $steps as $i => $step ) : ?>
				<div class="meit-l3d__card meit-l3d__card--<?php echo esc_attr( $shapes[ $i ] ); ?>" data-l3d-card>
					<div class="meit-l3d__text">
						<span class="meit-l3d__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<h3 class="meit-l3d__step"><?php echo esc_html( $step[0] ); ?></h3>
						<?php if ( $step[1] ) : ?>
							<p><?php echo meit_story_kses( $step[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="meit-l3d__card meit-l3d__card--end" data-l3d-card>
				<?php if ( $a['outro'] || ( $a['btnText'] && $a['btnUrl'] ) ) : ?>
					<div class="meit-l3d__text meit-l3d__text--end">
						<?php if ( $a['outro'] ) : ?>
							<p class="meit-l3d__outro"><?php echo meit_story_kses( $a['outro'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
						<?php if ( $a['btnText'] && $a['btnUrl'] ) : ?>
							<?php meit_buttons( array( array( $a['btnText'], $a['btnUrl'], 'primary' ) ) ); ?>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
