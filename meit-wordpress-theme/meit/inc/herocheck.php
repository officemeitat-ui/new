<?php
/**
 * Mini-Check im Startbild: Statt der IT-Status-Karte steht im Seitenkopf der Startseite ein kurzer
 * Sicherheits-Check mit sechs Fragen. Fragen, Gewichtung und Empfehlungen kommen aus dem großen
 * IT-Sicherheits-Check (inc/check.php) – hier stehen nur kürzere Formulierungen für die kleine Karte.
 *
 * Auswertung nur im Browser (assets/js/herocheck.js), es wird nichts gespeichert oder übertragen.
 * Ohne JavaScript zeigt die Karte einen Link zum ausführlichen Check.
 * Customizer → ME-IT Funktionen → „Startseite: Karte im Seitenkopf“ schaltet zurück auf die Status-Karte.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Welche Karte steht im Seitenkopf der Startseite? 'check' (Mini-Check) oder 'status' (IT-Status-Karte).
 *
 * @return string
 */
function meit_hero_card() {
	return 'status' === meit_opt( 'hero_card' ) ? 'status' : 'check';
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
 * Karte ausgeben (template-parts/hero-home.php).
 */
function meit_herocheck_html() {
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
			<span class="status-panel__dots" aria-hidden="true"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Kurz-Check', 'meit' ); ?><span class="hero-check__opt"> · <?php esc_html_e( 'ohne Anmeldung', 'meit' ); ?></span></span>
			<span class="status-panel__live hero-check__pill"><?php esc_html_e( '1 Minute', 'meit' ); ?></span>
		</div>
		<h2 class="hero-check__title" id="<?php echo esc_attr( $uid ); ?>-t"><?php esc_html_e( 'Wie gut ist Ihr Betrieb geschützt?', 'meit' ); ?></h2>
		<p class="hero-check__nojs">
			<?php esc_html_e( 'Zehn Fragen, rund zwei Minuten – danach sehen Sie, wo Ihr Betrieb steht.', 'meit' ); ?>
			<?php if ( $full ) : ?>
				<a href="<?php echo esc_url( get_permalink( $full ) ); ?>"><?php esc_html_e( 'Zum IT-Sicherheits-Check', 'meit' ); ?> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</p>
		<form class="hero-check__form" aria-labelledby="<?php echo esc_attr( $uid ); ?>-t" novalidate>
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
 * Customizer: Karte im Seitenkopf der Startseite wählen.
 */
add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_setting(
			'meit_hero_card',
			array(
				'default'           => 'check',
				'sanitize_callback' => static function ( $value ) {
					return 'status' === $value ? 'status' : 'check';
				},
			)
		);
		$wp_customize->add_control(
			'meit_hero_card',
			array(
				'label'       => __( 'Startseite: Karte im Seitenkopf', 'meit' ),
				'description' => __( 'Mini-Check: sechs kurze Fragen aus dem IT-Sicherheits-Check, Ergebnis sofort, Link zum ausführlichen Check. IT-Status-Karte: die bisherige Grafik (nur zum Ansehen).', 'meit' ),
				'section'     => 'meit_features',
				'type'        => 'radio',
				'choices'     => array(
					'check'  => __( 'Mini-Check zum Mitmachen (empfohlen)', 'meit' ),
					'status' => __( 'IT-Status-Karte', 'meit' ),
				),
			)
		);
	},
	20
);
