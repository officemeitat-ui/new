<?php
/**
 * Scroll-Story (Block meit/scroll-story): Eine Grafik bleibt stehen, die Schritte ziehen daneben vorbei –
 * die Grafik zeigt jeweils, was im Schritt passiert.
 *
 * Szene „mdr“: Nacht-Konsole – ein Laptop schlägt Alarm, das SOC prüft, das Gerät wird isoliert,
 * aus dem Backup wiederhergestellt, am Ende steht ein Bericht. Die Texte der Schritte kommen aus dem
 * Block (eine Zeile pro Schritt: „Titel | Text“) und bleiben normaler, lesbarer Inhalt (Liste mit h3).
 * Ohne JavaScript stehen alle Schritte gut lesbar untereinander.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standard-Schritte der Szene „mdr“ (wie bisher auf der Seite EDR, MDR & SOC).
 */
function meit_story_default_steps() {
	return implode(
		"\n",
		array(
			'Erkennen | Der EDR-Sensor meldet ungewöhnliches Verhalten: ein Skript, das Zugangsdaten ausliest und sich im Netzwerk umsieht.',
			'Bewerten | Security-Analysten prüfen den Alarm im Kontext: echter Angriff oder harmlose Software? Fehlalarme werden aussortiert.',
			'Eindämmen | Auch mitten in der Nacht wird das Gerät vom Netzwerk isoliert, der Prozess gestoppt und betroffene Konten werden gesperrt.',
			'Bereinigen & wiederherstellen | ME-IT entfernt die Ursache, setzt Passwörter zurück und stellt bei Bedarf aus dem Backup wieder her.',
			'Berichten & verbessern | Sie erhalten einen verständlichen Bericht: was passiert ist, was getan wurde und wie es künftig verhindert wird.',
		)
	);
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-story',
			MEIT_URI . '/assets/js/story.js',
			array(),
			meit_asset_version( 'assets/js/story.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'meit-story', MEIT_URI . '/assets/css/story.css', array( 'meit-main' ), meit_asset_version( 'assets/css/story.css' ) );

		register_block_type(
			'meit/scroll-story',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'scene'   => array(
						'type'    => 'string',
						'default' => 'mdr',
					),
					'eyebrow' => array(
						'type'    => 'string',
						'default' => 'Im Ernstfall',
					),
					'title'   => array(
						'type'    => 'string',
						'default' => 'Was passiert bei einem Angriff um 2 Uhr nachts?',
					),
					'intro'   => array(
						'type'    => 'string',
						'default' => 'Ein Mitarbeiter hat am Abend auf einen Link geklickt. In der Nacht startet auf seinem Laptop ein verdächtiges Skript. So läuft es mit MDR:',
					),
					'note'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'steps'   => array(
						'type'    => 'string',
						'default' => meit_story_default_steps(),
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_story',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite eine Scroll-Story enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/scroll-story', $post ) ) {
			wp_enqueue_style( 'meit-story' );
		}
	},
	30
);

/**
 * Schritte aus dem Textfeld lesen: eine Zeile pro Schritt, „Titel | Text“.
 *
 * @param string $raw Inhalt des Feldes.
 * @return array Liste aus array( titel, text ).
 */
function meit_story_parse_steps( $raw ) {
	$steps = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts   = array_map( 'trim', explode( '|', $line, 2 ) );
		$steps[] = array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
	}
	return array_slice( $steps, 0, 8 );
}

/**
 * Erlaubtes HTML in Texten der Scroll-Story.
 */
function meit_story_kses( $text ) {
	return wp_kses(
		$text,
		array(
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'a'      => array( 'href' => true ),
		)
	);
}

/**
 * Block meit/scroll-story.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_story( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'scene'   => 'mdr',
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'note'    => '',
			'steps'   => meit_story_default_steps(),
		)
	);
	$steps = meit_story_parse_steps( $a['steps'] );
	if ( ! $steps ) {
		return '';
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-story' );
		wp_enqueue_script( 'meit-story' );
	}

	$uid     = wp_unique_id( 'meitst-' );
	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-story meit-story--' . sanitize_html_class( $a['scene'] ) ) ) : '';
	if ( '' === $wrapper ) {
		$wrapper = 'class="meit-story"';
	}
	$count = count( $steps );

	ob_start();
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-story>
		<?php if ( $a['eyebrow'] || $a['title'] || $a['intro'] || $a['note'] ) : ?>
			<div class="meit-story__head">
				<?php if ( $a['eyebrow'] ) : ?>
					<p class="eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( $a['title'] ) : ?>
					<h2 class="meit-story__title"><?php echo meit_story_kses( $a['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
				<?php endif; ?>
				<?php if ( $a['intro'] ) : ?>
					<p class="meit-story__intro"><?php echo meit_story_kses( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="meit-story__grid">
			<div class="meit-story__stage" data-story-stage data-step="1" aria-hidden="true">
				<div class="meit-story__screen">
					<?php echo meit_story_scene( $a['scene'], $uid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="meit-story__now">
						<span class="meit-story__count"><span data-story-num>1</span>/<?php echo (int) $count; ?></span>
						<span class="meit-story__now-title" data-story-title><?php echo esc_html( $steps[0][0] ); ?></span>
					</div>
					<div class="meit-story__bars">
						<?php for ( $i = 0; $i < $count; $i++ ) : ?>
							<span data-story-bar<?php echo 0 === $i ? ' class="is-on"' : ''; ?>></span>
						<?php endfor; ?>
					</div>
				</div>
			</div>

			<ol class="meit-story__steps">
				<?php foreach ( $steps as $i => $s ) : ?>
					<li class="meit-story__step<?php echo 0 === $i ? ' is-active' : ''; ?>" data-story-step data-title="<?php echo esc_attr( $s[0] ); ?>">
						<span class="meit-story__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<h3><?php echo esc_html( $s[0] ); ?></h3>
						<?php if ( '' !== $s[1] ) : ?>
							<p><?php echo meit_story_kses( $s[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>

		<?php if ( $a['note'] ) : ?>
			<p class="meit-story__note"><?php echo meit_story_kses( $a['note'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Grafik der Szene. Zustände (data-step am Bühnen-Element) steuert story.css.
 *
 * @param string $scene Szene (derzeit „mdr“).
 * @param string $uid   Eindeutige ID für Muster.
 * @return string SVG.
 */
function meit_story_scene( $scene, $uid ) {
	$t = array(
		'night'  => __( 'Nachts', 'meit' ),
		'soc'    => __( 'SOC', 'meit' ),
		'lap'    => __( 'Laptop', 'meit' ),
		'srv'    => __( 'Server', 'meit' ),
		'pc'     => __( 'PC', 'meit' ),
		'bk'     => __( 'Backup', 'meit' ),
		'tag'    => __( 'Echter Angriff', 'meit' ),
		'iso'    => __( 'Isoliert', 'meit' ),
		'report' => __( 'Bericht', 'meit' ),
	);
	$lap_link = 'M150 205 H238';
	$probe_a  = 'M150 205 H262 L384 142';
	$probe_b  = 'M150 205 H262 L384 266';
	$alarm    = 'M112 168 C112 104 176 70 226 70';
	$restore  = 'M262 300 V205 H150';
	ob_start();
	?>
	<svg class="meit-story__svg" viewBox="0 0 520 380" focusable="false" xmlns="http://www.w3.org/2000/svg">
		<defs>
			<pattern id="<?php echo esc_attr( $uid ); ?>-dots" width="22" height="22" patternUnits="userSpaceOnUse">
				<circle cx="2" cy="2" r="1" class="st-dot" />
			</pattern>
		</defs>
		<rect width="520" height="380" fill="url(#<?php echo esc_attr( $uid ); ?>-dots)" />

		<g class="st-moon" transform="translate(26 22)">
			<path d="M17 3a13 13 0 1 0 11 19A11 11 0 0 1 17 3z" />
		</g>
		<text class="st-night" x="62" y="42"><?php echo esc_html( $t['night'] ); ?></text>

		<path class="st-link st-link--srv" d="M284 198 L384 142" />
		<path class="st-link st-link--pc" d="M284 212 L384 266" />
		<path class="st-link st-link--bk" d="M262 220 V300" />
		<path class="st-link st-link--lap" d="<?php echo esc_attr( $lap_link ); ?>" />
		<g class="st-cut" transform="translate(194 205)">
			<rect x="-11" y="-11" width="22" height="22" rx="11" />
			<path d="M-5 -5 L5 5 M5 -5 L-5 5" />
		</g>

		<path class="st-alarm" d="<?php echo esc_attr( $alarm ); ?>" />
		<circle class="st-move st-alarm-dot" r="4"><animateMotion dur="1.5s" repeatCount="indefinite" path="<?php echo esc_attr( $alarm ); ?>" /></circle>
		<path class="st-scan" d="M246 96 L136 180" />

		<g class="st-move st-probe">
			<circle r="3.5"><animateMotion dur="2.6s" repeatCount="indefinite" path="<?php echo esc_attr( $probe_a ); ?>" /></circle>
			<circle r="3.5"><animateMotion dur="2.6s" begin="1.3s" repeatCount="indefinite" path="<?php echo esc_attr( $probe_b ); ?>" /></circle>
		</g>
		<g class="st-move st-restore">
			<circle r="4"><animateMotion dur="1.8s" repeatCount="indefinite" path="<?php echo esc_attr( $restore ); ?>" /></circle>
			<circle r="4"><animateMotion dur="1.8s" begin="0.9s" repeatCount="indefinite" path="<?php echo esc_attr( $restore ); ?>" /></circle>
		</g>

		<g class="st-soc" transform="translate(262 68)">
			<circle class="st-soc__halo" r="42" />
			<path class="st-node st-soc__shield" d="M0 -27 L23 -18 V1 C23 15 12 24 0 29 C-12 24 -23 15 -23 1 V-18 Z" />
			<path class="st-soc__eye" d="M-10 0 Q0 -9 10 0 Q0 9 -10 0 Z M0 -3 a3 3 0 1 0 0.01 0" />
			<path class="st-soc__check" d="M-9 1 L-2 8 L10 -6" />
			<g class="st-soc__lens" transform="translate(24 16)">
				<circle r="8" />
				<path d="M6 6 L12 12" />
			</g>
		</g>
		<text class="st-label st-label--soc" x="262" y="118" text-anchor="middle"><?php echo esc_html( $t['soc'] ); ?></text>

		<g class="st-hub" transform="translate(262 205)">
			<rect class="st-node" x="-24" y="-14" width="48" height="28" rx="8" />
			<circle cx="-12" cy="0" r="2.4" /><circle cx="-4" cy="0" r="2.4" /><circle cx="4" cy="0" r="2.4" /><circle cx="12" cy="0" r="2.4" />
		</g>

		<g class="st-lap" transform="translate(112 205)">
			<circle class="st-pulse" r="30" />
			<circle class="st-pulse st-pulse--2" r="30" />
			<circle class="st-quarantine" r="54" />
			<rect class="st-node st-lap__screen" x="-36" y="-32" width="72" height="48" rx="6" />
			<path class="st-node st-lap__base" d="M-46 20 H46 L40 28 H-40 Z" />
			<path class="st-lap__warn" d="M0 -22 L12 -2 H-12 Z M0 -15 V-9 M0 -6 V-5.5" />
			<g class="st-lap__lock">
				<rect x="-9" y="-14" width="18" height="14" rx="3" />
				<path d="M-5 -14 V-19 A5 5 0 0 1 5 -19 V-14" />
			</g>
			<path class="st-lap__ok" d="M-11 -9 L-3 -1 L12 -17" />
		</g>
		<text class="st-label st-label--lap" x="112" y="270" text-anchor="middle"><?php echo esc_html( $t['lap'] ); ?></text>
		<g class="st-tag" transform="translate(112 300)">
			<rect x="-68" y="-14" width="136" height="28" rx="14" />
			<text y="5" text-anchor="middle"><?php echo esc_html( $t['tag'] ); ?></text>
		</g>
		<g class="st-tag st-tag--iso" transform="translate(112 300)">
			<rect x="-54" y="-14" width="108" height="28" rx="14" />
			<text y="5" text-anchor="middle"><?php echo esc_html( $t['iso'] ); ?></text>
		</g>

		<g class="st-srv" transform="translate(412 140)">
			<rect class="st-node" x="-30" y="-27" width="60" height="16" rx="4" />
			<rect class="st-node" x="-30" y="-8" width="60" height="16" rx="4" />
			<rect class="st-node" x="-30" y="11" width="60" height="16" rx="4" />
			<circle class="st-led" cx="-20" cy="-19" r="2" /><circle class="st-led" cx="-20" cy="0" r="2" /><circle class="st-led" cx="-20" cy="19" r="2" />
			<g class="st-badge" transform="translate(30 -27)"><circle r="9" /><path d="M-4 0 L-1 3 L4 -3" /></g>
		</g>
		<text class="st-label" x="412" y="186" text-anchor="middle"><?php echo esc_html( $t['srv'] ); ?></text>

		<g class="st-pc" transform="translate(412 262)">
			<rect class="st-node" x="-28" y="-24" width="56" height="38" rx="5" />
			<path class="st-node" d="M-8 14 L-11 24 H11 L8 14" />
			<g class="st-badge" transform="translate(28 -24)"><circle r="9" /><path d="M-4 0 L-1 3 L4 -3" /></g>
		</g>
		<text class="st-label" x="412" y="306" text-anchor="middle"><?php echo esc_html( $t['pc'] ); ?></text>

		<g class="st-bk" transform="translate(262 322)">
			<path class="st-node" d="M-24 -14 V12 A24 8 0 0 0 24 12 V-14" />
			<ellipse class="st-node" cx="0" cy="-14" rx="24" ry="8" />
			<path class="st-bk__ring" d="M-24 -1 A24 8 0 0 0 24 -1" />
		</g>
		<text class="st-label" x="262" y="362" text-anchor="middle"><?php echo esc_html( $t['bk'] ); ?></text>

		<g class="st-report" transform="translate(376 12)">
			<rect width="120" height="84" rx="12" />
			<text x="14" y="24"><?php echo esc_html( $t['report'] ); ?></text>
			<g class="st-report__rows">
				<path d="M16 40 l4 4 l7 -7 M34 40 H104" />
				<path d="M16 56 l4 4 l7 -7 M34 56 H96" />
				<path d="M16 72 l4 4 l7 -7 M34 72 H100" />
			</g>
		</g>
	</svg>
	<?php
	return ob_get_clean();
}
