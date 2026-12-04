<?php
/**
 * Block „Ausfallkosten-Rechner“: Was kostet ein IT-Ausfall den Betrieb?
 *
 * Schieberegler für Mitarbeitende, Dauer, Personalkosten, Ausmaß und entgangenen Umsatz –
 * das Ergebnis rechnet live mit. Alles bleibt im Browser, es wird nichts übertragen.
 * Ohne JavaScript steht das Ergebnis für die Startwerte da.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stufen für die Ausfalldauer (Stunden).
 *
 * @return array
 */
function meit_ausfall_hours() {
	return array( 0.5, 1, 2, 3, 4, 6, 8, 16, 24, 40 );
}

/**
 * Dauer als Text.
 *
 * @param float $h Stunden.
 * @return string
 */
function meit_ausfall_hours_label( $h ) {
	$map = array(
		'0.5' => __( '30 Minuten', 'meit' ),
		'1'   => __( '1 Stunde', 'meit' ),
		'8'   => __( '8 Stunden – ein Arbeitstag', 'meit' ),
		'16'  => __( '16 Stunden – zwei Arbeitstage', 'meit' ),
		'24'  => __( '24 Stunden – drei Arbeitstage', 'meit' ),
		'40'  => __( '40 Stunden – eine Arbeitswoche', 'meit' ),
	);
	$key = (string) ( 0.5 === (float) $h ? '0.5' : (int) $h );
	/* translators: %d: Stunden */
	return isset( $map[ $key ] ) ? $map[ $key ] : sprintf( __( '%d Stunden', 'meit' ), (int) $h );
}

/**
 * Betrag wie in Österreich üblich: „€ 1.600“.
 *
 * @param float $v Betrag.
 * @return string
 */
function meit_ausfall_eur( $v ) {
	return "€\u{00A0}" . number_format( (float) round( $v ), 0, ',', '.' );
}

/**
 * Rechner ausgeben.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_ausfallrechner( $a ) {
	$a = wp_parse_args(
		(array) $a,
		array(
			'title'   => 'Was kostet eine Stunde Stillstand?',
			'intro'   => 'Rechnen Sie es für Ihren Betrieb grob durch: Wie viele Leute können nicht arbeiten, wie lange, und was kostet Sie eine Arbeitsstunde? Die Werte bleiben in Ihrem Browser.',
			'level'   => 2,
			'people'  => 10,
			'hours'   => 4,
			'rate'    => 40,
			'revenue' => 0,
			'cta'     => true,
		)
	);

	$steps  = meit_ausfall_hours();
	$hidx   = array_search( (float) $a['hours'], array_map( 'floatval', $steps ), true );
	$hidx   = false === $hidx ? 4 : (int) $hidx;
	$people = max( 1, min( 100, (int) $a['people'] ) );
	$rate   = max( 15, min( 120, (int) $a['rate'] ) );
	$rev    = max( 0, min( 5000, (int) $a['revenue'] ) );
	$hours  = (float) $steps[ $hidx ];
	$staff  = $people * $rate * $hours;
	$lost   = $rev * $hours;
	$total  = $staff + $lost;
	$tag    = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$uid    = wp_unique_id( 'meitaf-' );

	// Weiterführender Link: IT-Risikoanalyse, auf deren eigener Seite das Kontaktformular.
	$cta_page = meit_page_by_slug( 'it-risikoanalyse-fuer-unternehmen' );
	$cta_text = __( 'Ausfallrisiko prüfen lassen', 'meit' );
	if ( ! $cta_page || (int) $cta_page->ID === (int) get_the_ID() ) {
		$cta_page = meit_page_by_slug( 'contact' );
		$cta_text = __( 'Risikoanalyse anfragen', 'meit' );
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-ausfall' );
	}

	$slider = function ( $key, $label, $min, $max, $step, $value, $out, $hint = '', $extra = '' ) use ( $uid ) {
		$id = $uid . '-' . $key;
		ob_start();
		?>
		<div class="meit-ausfall__field">
			<div class="meit-ausfall__row">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<output for="<?php echo esc_attr( $id ); ?>" data-out="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $out ); ?></output>
			</div>
			<input type="range" id="<?php echo esc_attr( $id ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" step="<?php echo esc_attr( (string) $step ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" data-key="<?php echo esc_attr( $key ); ?>" style="--fill:<?php echo esc_attr( (string) round( ( $value - $min ) / max( 1, $max - $min ) * 100, 2 ) ); ?>%" aria-valuetext="<?php echo esc_attr( $out ); ?>"<?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo $hint ? ' aria-describedby="' . esc_attr( $id ) . '-hint"' : ''; ?>>
			<?php if ( $hint ) : ?>
				<p class="meit-ausfall__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( $hint ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	};

	/* translators: %d: Anzahl Personen */
	$people_out = 1 === $people ? __( '1 Person', 'meit' ) : sprintf( __( '%d Personen', 'meit' ), $people );
	$labels     = array();
	foreach ( $steps as $h ) {
		$labels[] = meit_ausfall_hours_label( $h );
	}

	ob_start();
	?>
	<div class="meit-ausfall__intro">
		<p class="meit-ausfall__eyebrow"><?php echo meit_icon( 'calculator' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ausfallkosten-Rechner', 'meit' ); ?></p>
		<?php if ( $a['title'] ) : ?>
			<<?php echo esc_attr( $tag ); ?> class="meit-ausfall__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php endif; ?>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-ausfall__lead"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>
	<div class="meit-ausfall__grid">
		<form class="meit-ausfall__form" aria-label="<?php esc_attr_e( 'Angaben zum Ausfall', 'meit' ); ?>">
			<?php
			echo $slider( 'people', __( 'Mitarbeitende, die nicht arbeiten können', 'meit' ), 1, 100, 1, $people, $people_out ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo $slider( 'hours', __( 'Dauer des Ausfalls', 'meit' ), 0, count( $steps ) - 1, 1, $hidx, meit_ausfall_hours_label( $hours ), '', ' data-steps="' . esc_attr( wp_json_encode( $steps ) ) . '" data-labels="' . esc_attr( wp_json_encode( $labels ) ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo $slider( 'rate', __( 'Personalkosten pro Stunde und Person', 'meit' ), 15, 120, 5, $rate, meit_ausfall_eur( $rate ), __( 'Beispielwert – bitte Ihren eigenen Wert einsetzen: Bruttolohn plus Lohnnebenkosten, umgerechnet auf eine Arbeitsstunde.', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
			<fieldset class="meit-ausfall__field meit-ausfall__impact">
				<legend><?php esc_html_e( 'Wie stark steht die Arbeit?', 'meit' ); ?></legend>
				<div class="meit-ausfall__chips">
					<?php
					foreach ( array(
						'100' => __( 'Nichts geht mehr', 'meit' ),
						'50'  => __( 'Etwa die Hälfte', 'meit' ),
						'25'  => __( 'Einzelne Bereiche', 'meit' ),
					) as $val => $label ) :
						?>
						<label class="meit-ausfall__chip">
							<input type="radio" name="<?php echo esc_attr( $uid ); ?>-impact" value="<?php echo esc_attr( $val ); ?>" data-key="impact" <?php checked( '100', $val ); ?>>
							<span><?php echo esc_html( $label ); ?> <small><?php echo esc_html( $val ); ?>&nbsp;%</small></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<?php
			echo $slider( 'revenue', __( 'Entgangener Umsatz pro Stunde (optional)', 'meit' ), 0, 5000, 50, $rev, $rev ? meit_ausfall_eur( $rev ) : __( 'nicht eingerechnet', 'meit' ), __( 'Nur, wenn in der Zeit tatsächlich Umsatz verloren geht – etwa weil die Kassa, der Webshop oder die Terminvergabe steht.', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
			<a class="meit-ausfall__mini" href="#<?php echo esc_attr( $uid ); ?>-result" tabindex="-1" aria-hidden="true"><span><?php esc_html_e( 'geschätzte Kosten', 'meit' ); ?></span><strong data-mini><?php echo esc_html( meit_ausfall_eur( $total ) ); ?></strong></a>
		</form>
		<div class="meit-ausfall__result" id="<?php echo esc_attr( $uid ); ?>-result">
			<p class="meit-ausfall__label"><?php esc_html_e( 'Geschätzte Kosten dieses Ausfalls', 'meit' ); ?></p>
			<p class="meit-ausfall__total" data-total><?php echo esc_html( meit_ausfall_eur( $total ) ); ?></p>
			<dl class="meit-ausfall__rows">
				<div><dt><?php esc_html_e( 'Bezahlte Arbeitszeit ohne Ergebnis', 'meit' ); ?></dt><dd data-staff><?php echo esc_html( meit_ausfall_eur( $staff ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Entgangener Umsatz', 'meit' ); ?></dt><dd data-rev><?php echo esc_html( meit_ausfall_eur( $lost ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Pro Stunde Stillstand', 'meit' ); ?></dt><dd data-per><?php echo esc_html( meit_ausfall_eur( $hours > 0 ? $total / $hours : 0 ) ); ?></dd></div>
			</dl>
			<p class="meit-ausfall__note"><?php esc_html_e( 'Grobe Schätzung. Nicht eingerechnet: Wiederherstellung, Überstunden zum Aufholen, verlorene Daten, Vertragsstrafen oder Kunden, die nicht wiederkommen.', 'meit' ); ?></p>
			<?php if ( $a['cta'] && $cta_page ) : ?>
				<a class="btn meit-ausfall__cta" href="<?php echo esc_url( get_permalink( $cta_page ) ); ?>"><span><?php echo esc_html( $cta_text ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
			<p class="screen-reader-text" role="status" aria-live="polite" data-live></p>
		</div>
	</div>
	<?php
	$html  = ob_get_clean();
	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-ausfall' . ( $lost > 0 ? ' has-revenue' : '' ) ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-ausfall' . ( $lost > 0 ? ' has-revenue' : '' ) . '"';
	}
	return '<div ' . $attrs . ' data-meit-ausfall>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-ausfall',
			MEIT_URI . '/assets/js/ausfall.js',
			array(),
			meit_asset_version( 'assets/js/ausfall.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$attrs = array(
			'title'   => array(
				'type'    => 'string',
				'default' => 'Was kostet eine Stunde Stillstand?',
			),
			'intro'   => array(
				'type'    => 'string',
				'default' => 'Rechnen Sie es für Ihren Betrieb grob durch: Wie viele Leute können nicht arbeiten, wie lange, und was kostet Sie eine Arbeitsstunde? Die Werte bleiben in Ihrem Browser.',
			),
			'level'   => array(
				'type'    => 'number',
				'default' => 2,
			),
			'people'  => array(
				'type'    => 'number',
				'default' => 10,
			),
			'hours'   => array(
				'type'    => 'number',
				'default' => 4,
			),
			'rate'    => array(
				'type'    => 'number',
				'default' => 40,
			),
			'revenue' => array(
				'type'    => 'number',
				'default' => 0,
			),
			'cta'     => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
		register_block_type(
			'meit/ausfallrechner',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => $attrs,
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_ausfallrechner',
			)
		);
	}
);
