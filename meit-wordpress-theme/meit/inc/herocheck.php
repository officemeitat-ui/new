<?php
/**
 * Kurz-Check: ein kurzer Sicherheits-Check mit sechs Fragen, als Block „meit/kurz-check“ (Startseite,
 * vor den Selbsttests) oder auf Wunsch als Karte im Seitenkopf der Startseite. Fragen, Gewichtung und Empfehlungen kommen aus dem großen
 * IT-Sicherheits-Check (inc/check.php) – hier stehen nur kürzere Formulierungen für die kleine Karte.
 *
 * Auswertung nur im Browser (assets/js/herocheck.js), es wird nichts gespeichert oder übertragen.
 * Ohne JavaScript zeigt die Karte einen Link zum ausführlichen Check.
 * Customizer → ME-IT Funktionen → „Startseite: rechts im Seitenkopf“ wählt Logo mit Höhenlinien, Mini-Check oder Status-Karte.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Was steht rechts im Seitenkopf der Startseite? 'linien' (leuchtendes Logo, rundherum Höhenlinien, Standard), 'check' (Mini-Check)
 * oder 'status' (IT-Status-Karte).
 *
 * @return string
 */
function meit_hero_card() {
	$card = (string) meit_opt( 'hero_card' );
	return in_array( $card, array( 'check', 'status' ), true ) ? $card : 'linien';
}

/**
 * Die sechs Fragen der Karte: Kurzfassung => Daten aus meit_check_questions().
 *
 * @return array
 */
function meit_herocheck_questions() {
	$short = apply_filters(
		'meit_herocheck_short',
		array(
			'backup'    => __( 'Liegt täglich eine Sicherung Ihrer Daten außer Haus oder offline?', 'meit' ),
			'restore'   => __( 'Wurde im letzten Jahr getestet, ob sich ein Backup zurückspielen lässt?', 'meit' ),
			'mfa'       => __( 'Ist für E-Mail und Microsoft 365 eine Zwei-Faktor-Anmeldung aktiv?', 'meit' ),
			'updates'   => __( 'Werden Windows, Programme und Server mindestens monatlich aktualisiert?', 'meit' ),
			'edr'       => __( 'Läuft auf allen PCs und Servern ein moderner Endpoint-Schutz (EDR)?', 'meit' ),
			'awareness' => __( 'Wurde Ihr Team im letzten Jahr zu Phishing und Betrugsmaschen geschult?', 'meit' ),
		)
	);
	$by_id = array();
	foreach ( meit_check_questions() as $q ) {
		$by_id[ $q['id'] ] = $q;
	}
	$out = array();
	foreach ( $short as $id => $text ) {
		if ( isset( $by_id[ $id ] ) ) {
			$out[] = array_merge( $by_id[ $id ], array( 'short' => $text ) );
		}
	}
	return $out;
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-herocheck',
			MEIT_URI . '/assets/js/herocheck.js',
			array(),
			meit_asset_version( 'assets/js/herocheck.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

/**
 * Karte ausgeben (template-parts/hero-home.php und Block „meit/kurz-check“).
 *
 * @param string $title_id ID einer Überschrift außerhalb der Karte; leer = die Karte bringt ihre eigene mit.
 */
function meit_herocheck_html( $title_id = '' ) {
	$questions = meit_herocheck_questions();
	if ( count( $questions ) < 3 ) {
		return;
	}
	wp_enqueue_script( 'meit-herocheck' );

	$full    = meit_page_by_slug( 'it-sicherheitscheck' );
	$contact = meit_page_by_slug( 'contact' );
	$config  = array(
		'full'    => $full ? get_permalink( $full ) : '',
		'contact' => $contact ? get_permalink( $contact ) : '',
		'levels'  => array(
			'good' => array( __( 'Gut aufgestellt', 'meit' ), __( 'Die Grundlagen passen. Der ausführliche Check zeigt, ob auch die Details stimmen.', 'meit' ) ),
			'mid'  => array( __( 'Ausbaufähig', 'meit' ), __( 'Einiges ist da, aber es gibt Lücken. Am meisten bringt:', 'meit' ) ),
			'bad'  => array( __( 'Dringender Handlungsbedarf', 'meit' ), __( 'Ein Angriff hätte derzeit leichtes Spiel. Fangen Sie hier an:', 'meit' ) ),
		),
	);
	$uid     = wp_unique_id( 'meithc-' );
	$answers = array(
		'2' => __( 'Ja', 'meit' ),
		'0' => __( 'Nein', 'meit' ),
		'1' => __( 'Weiß nicht', 'meit' ),
	);
	?>
	<div class="status-panel hero-check" data-meit-herocheck data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
		<div class="status-panel__head">
			<span><?php esc_html_e( 'Kurz-Check', 'meit' ); ?><span class="hero-check__opt"> · <?php esc_html_e( 'ohne Anmeldung', 'meit' ); ?></span></span>
		</div>
		<?php if ( ! $title_id ) : ?>
			<h2 class="hero-check__title" id="<?php echo esc_attr( $uid ); ?>-t"><?php esc_html_e( 'Wie gut ist Ihr Betrieb geschützt?', 'meit' ); ?></h2>
		<?php endif; ?>
		<p class="hero-check__nojs">
			<?php esc_html_e( 'Zehn Fragen, rund zwei Minuten. Danach sehen Sie, wo Ihr Betrieb steht.', 'meit' ); ?>
			<?php if ( $full ) : ?>
				<a href="<?php echo esc_url( get_permalink( $full ) ); ?>"><?php esc_html_e( 'Zum IT-Sicherheits-Check', 'meit' ); ?> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</p>
		<form class="hero-check__form" aria-labelledby="<?php echo esc_attr( $title_id ? $title_id : $uid . '-t' ); ?>" novalidate>
			<?php foreach ( $questions as $i => $q ) : ?>
				<fieldset class="hero-check__q" data-weight="<?php echo esc_attr( (string) $q['weight'] ); ?>" data-rec="<?php echo esc_attr( $q['rec'] ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
					<legend><?php echo esc_html( $q['short'] ); ?></legend>
					<div class="hero-check__answers">
						<?php foreach ( $answers as $val => $label ) : ?>
							<label class="hero-check__a">
								<input type="radio" name="<?php echo esc_attr( $uid . '-' . $q['id'] ); ?>" value="<?php echo esc_attr( (string) $val ); ?>">
								<span><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<div class="hero-check__foot">
				<button type="button" class="hero-check__back" data-hc-back hidden aria-label="<?php esc_attr_e( 'Vorige Frage', 'meit' ); ?>"><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<span class="hero-check__bar" aria-hidden="true">
					<?php foreach ( $questions as $i => $q ) : ?>
						<i></i>
					<?php endforeach; ?>
				</span>
				<span class="hero-check__count" aria-live="polite"></span>
				<button type="button" class="hero-check__next" data-hc-next disabled><?php esc_html_e( 'Weiter', 'meit' ); ?></button>
			</div>
		</form>
		<div class="hero-check__result" data-hc-result hidden tabindex="-1"></div>
		<p class="hero-check__note"><?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ihre Antworten bleiben in Ihrem Browser.', 'meit' ); ?></p>
	</div>
	<?php
}

/**
 * Block „meit/kurz-check“: Überschrift und Text links, die Karte mit den sechs Fragen rechts.
 */
add_action(
	'init',
	function () {
		register_block_type(
			'meit/kurz-check',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Wie gut ist Ihr Betrieb geschützt?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Sechs kurze Fragen aus unserem IT-Sicherheits-Check. Das Ergebnis sehen Sie sofort.',
					),
					'align' => array(
						'type'    => 'string',
						'default' => 'wide',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_kurz_check',
			)
		);
	}
);

/**
 * Block „meit/kurz-check“ ausgeben. Steht der Mini-Check schon im Seitenkopf, bleibt der Block dort leer.
 *
 * @param array $atts Attribute.
 * @return string
 */
function meit_render_kurz_check( $atts ) {
	if ( is_front_page() && 'check' === meit_hero_card() ) {
		return '';
	}
	$id = wp_unique_id( 'kurz-check-' );
	ob_start();
	meit_herocheck_html( $id );
	$card = ob_get_clean();
	if ( '' === trim( $card ) ) {
		return '';
	}
	return meit_block_wrap(
		'<div class="kurz-check__text"><h2 id="' . esc_attr( $id ) . '">' . esc_html( $atts['title'] ) . '</h2>'
		. ( $atts['intro'] ? '<p>' . esc_html( $atts['intro'] ) . '</p>' : '' ) . '</div>' . $card,
		'kurz-check'
	);
}

/**
 * Customizer: Karte im Seitenkopf der Startseite wählen.
 */
add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_setting(
			'meit_hero_card',
			array(
				'default'           => 'linien',
				'sanitize_callback' => static function ( $value ) {
					return in_array( $value, array( 'check', 'status' ), true ) ? $value : 'linien';
				},
			)
		);
		$wp_customize->add_control(
			'meit_hero_card',
			array(
				'label'       => __( 'Startseite: rechts im Seitenkopf', 'meit' ),
				'description' => __( 'Logo mit Höhenlinien: Das ganze Logo, rundherum Linien wie auf einer Wanderkarte; beim Laden läuft einmal eine Lichtwelle durch. Mini-Check: sechs kurze Fragen aus dem IT-Sicherheits-Check, Ergebnis sofort, Link zum ausführlichen Check. Steht er im Seitenkopf, zeigt ihn der Block „Kurz-Check“ weiter unten auf der Startseite nicht noch einmal. IT-Status-Karte: Grafik nur zum Ansehen.', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'linien' => __( 'Leuchtendes Logo mit Höhenlinien (empfohlen)', 'meit' ),
					'check'  => __( 'Mini-Check zum Mitmachen', 'meit' ),
					'status' => __( 'IT-Status-Karte', 'meit' ),
				),
			)
		);
	},
	20
);
