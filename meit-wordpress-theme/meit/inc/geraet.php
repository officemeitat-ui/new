<?php
/**
 * Gerät im Detail (Block meit/geraet): Ein Gerät zerlegt sich beim Scrollen in seine Bauteile, daneben steht,
 * worauf es bei jedem Teil ankommt.
 *
 * Aufbau: Text als normale Liste (h3 + Absatz), daneben die Bauteile als einzelne, übereinanderliegende Bilder
 * (eigenes 3D-Modell, siehe entwuerfe/notebook und entwuerfe/server). Die Bilder sind parallel projiziert, darum genügt zum Zerlegen Verschieben.
 *
 * Ohne JavaScript, ohne Effekte (<html class="fx"> fehlt), mit „Bewegung reduzieren“, auf sehr niedrigen
 * Bildschirmen und im Druck steht das zerlegte Gerät still neben der vollständigen Liste.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geräte: Texte und Bauteile. Alle Maße sind Anteile der Bildbreite des Modells.
 *
 * teile (hinten → vorn): bild => Datei, r => x, y, Breite, Höhe/Breite, px => Bildgröße,
 *   weg => Beginn, Ende (Anteil am Scrollweg), Ziel x, Ziel y, Zielgröße; mit => fährt mit diesem Teil mit;
 *   ab => vorher unsichtbar (steckt im Gerät).
 * punkte: teil, ab (Scrollweg), x/y des Linienendes im Teilbild, Titel, Text; hinten => Linie läuft hinter dem Gerät.
 *
 * @return array
 */
function meit_geraete() {
	return apply_filters(
		'meit_geraete',
		array(
			'notebook' => array(
				'name'     => 'Notebook',
				'titel'    => 'Worauf es beim Notebook ankommt',
				'alt'      => 'Notebook, in seine Bauteile zerlegt: Bildschirm, Tastatur, Hauptplatine mit SSD, Akku und Gehäuseboden',
				'rand'     => array( 0.10, 0.80 ), // Ober- und Unterkante des geschlossenen Geräts
				'oben'     => 'schirm',
				'unten'    => 'boden',
				'schatten' => array( 0.62, 0.03 ), // Lage, Weg nach unten
				'teile'    => array(
					'boden'   => array( 'bild' => 'nb-boden', 'r' => array( 0.11812, 0.405, 0.81312, 0.47963 ), 'px' => array( 1301, 624 ), 'weg' => array( 0.62, 0.82, 0, 0.09, 1 ) ),
					'akku'    => array( 'bild' => 'nb-akku', 'r' => array( 0.30125, 0.54688, 0.54937, 0.39022 ), 'px' => array( 879, 343 ), 'weg' => array( 0.66, 0.82, 0, 0.045, 1 ), 'ab' => 0.262 ),
					'platine' => array( 'bild' => 'nb-platine', 'r' => array( 0.16687, 0.43562, 0.60938, 0.36615 ), 'px' => array( 975, 357 ), 'weg' => array( 0.40, 0.60, 0, -0.165, 1 ), 'ab' => 0.262 ),
					'ssd'     => array( 'bild' => 'nb-ssd', 'r' => array( 0.50062, 0.51375, 0.18063, 0.3737 ), 'px' => array( 289, 108 ), 'weg' => array( 0.50, 0.66, 0.34, 0.035, 1.5 ), 'mit' => 'platine', 'ab' => 0.262, 'handy' => 0.75 ),
					'schirm'  => array( 'bild' => 'nb-schirm', 'r' => array( 0.11563, 0.10, 0.67375, 0.68275 ), 'px' => array( 1078, 736 ), 'weg' => array( 0.06, 0.24, 0, -0.47, 1 ) ),
					'deck'    => array( 'bild' => 'nb-deck', 'r' => array( 0.11812, 0.3975, 0.81312, 0.46656 ), 'px' => array( 1301, 607 ), 'weg' => array( 0.26, 0.44, 0, -0.375, 1 ) ),
				),
				'punkte'   => array(
					array( 'teil' => 'schirm', 'ab' => 0.17, 'x' => 0.05, 'y' => 0.62, 'titel' => 'Bildschirm', 'text' => 'Lieber matt als spiegelnd. Und hell genug, dass Sie auch am Fenster alles lesen.' ),
					array( 'teil' => 'deck', 'ab' => 0.36, 'x' => 0.10, 'y' => 0.47, 'titel' => 'Tastatur', 'text' => 'Die spüren Sie jeden Tag. Tippen Sie vor dem Kauf ein paar Sätze darauf.' ),
					array( 'teil' => 'ssd', 'ab' => 0.60, 'x' => 0.04, 'y' => 0.62, 'hinten' => true, 'titel' => 'Speicher', 'text' => 'Eine SSD, und zwar gesteckt statt verlötet. Dann lässt sie sich später tauschen.' ),
					array( 'teil' => 'akku', 'ab' => 0.77, 'x' => 0.10, 'y' => 0.62, 'titel' => 'Akku', 'text' => 'Er altert meist als Erstes. Gut, wenn man ihn wechseln kann, statt das Gerät wegzuwerfen.' ),
				),
			),
			'server'   => array(
				'name'     => 'Server',
				'titel'    => 'Worauf es beim Server ankommt',
				'alt'      => 'Server für den Netzwerkschrank, in seine Bauteile zerlegt: Deckel, Arbeitsspeicher, Hauptplatine, Lüfter, zwei Netzteile, Gehäuse und Laufwerke',
				'rand'     => array( 0.16, 0.795 ), // unten mit Platz für die herausgezogenen Laufwerke
				'oben'     => 'deckel',
				'unten'    => 'boden',
				'schatten' => array( 0.53, 0.03 ),
				'teile'    => array(
					'boden'     => array( 'bild' => 'sv-boden', 'r' => array( 0.06688, 0.16437, 0.86813, 0.65659 ), 'px' => array( 1389, 912 ), 'weg' => array( 0.60, 0.82, 0, 0.10, 1 ) ),
					'netzteil'  => array( 'bild' => 'sv-netzteil', 'r' => array( 0.08125, 0.2975, 0.19875, 1.11321 ), 'px' => array( 318, 354 ), 'weg' => array( 0.54, 0.70, -0.075, -0.076, 1 ), 'mit' => 'boden', 'ab' => 0.05 ),
					'platine'   => array( 'bild' => 'sv-platine', 'r' => array( 0.22625, 0.265, 0.59562, 0.52991 ), 'px' => array( 953, 505 ), 'weg' => array( 0.22, 0.44, 0, -0.07, 1 ), 'ab' => 0.05 ),
					'ram'       => array( 'bild' => 'sv-ram', 'r' => array( 0.33313, 0.30062, 0.40937, 0.52977 ), 'px' => array( 655, 347 ), 'weg' => array( 0.24, 0.42, 0, -0.19, 1 ), 'mit' => 'platine', 'ab' => 0.05 ),
					'luefter'   => array( 'bild' => 'sv-luefter', 'r' => array( 0.28375, 0.37562, 0.5375, 0.4593 ), 'px' => array( 860, 395 ), 'weg' => array( 0.40, 0.56, 0, -0.03, 1 ), 'ab' => 0.05 ),
					'laufwerke' => array( 'bild' => 'sv-laufwerke', 'r' => array( 0.315, 0.41625, 0.61125, 0.50204 ), 'px' => array( 978, 491 ), 'weg' => array( 0.70, 0.88, 0.075, 0.076, 1 ), 'mit' => 'boden' ),
					'wand'      => array( 'bild' => 'sv-wand', 'r' => array( 0.065, 0.31062, 0.31438, 1.334 ), 'px' => array( 503, 671 ), 'weg' => array( 0, 1, 0, 0, 1 ), 'mit' => 'boden' ),
					'deckel'    => array( 'bild' => 'sv-deckel', 'r' => array( 0.06688, 0.16062, 0.86625, 0.53319 ), 'px' => array( 1386, 739 ), 'weg' => array( 0.05, 0.25, 0, -0.52, 1 ) ),
				),
				'punkte'   => array(
					array( 'teil' => 'ram', 'ab' => 0.36, 'x' => 0.03, 'y' => 0.45, 'titel' => 'Arbeitsspeicher', 'text' => 'Mit Fehlerkorrektur (ECC). Und mit freien Steckplätzen, falls später mehr gebraucht wird.' ),
					array( 'teil' => 'luefter', 'ab' => 0.50, 'x' => 0.02, 'y' => 0.72, 'titel' => 'Lüfter', 'text' => 'Sie laufen Tag und Nacht. Der Server gehört an einen kühlen Platz, nicht unter den Schreibtisch.' ),
					array( 'teil' => 'netzteil', 'ab' => 0.65, 'x' => 0.05, 'y' => 0.45, 'titel' => 'Netzteil', 'text' => 'Besser zwei als eines. Fällt eines aus, versorgt das andere den Server weiter.' ),
					array( 'teil' => 'laufwerke', 'ab' => 0.82, 'x' => 0.035, 'y' => 0.70, 'titel' => 'Laufwerke', 'text' => 'Gespiegelt: Fällt eines aus, läuft der Server weiter. Eine Datensicherung ersetzt das nicht.' ),
				),
			),
		)
	);
}

add_action(
	'init',
	function () {
		wp_register_style( 'meit-geraet', MEIT_URI . '/assets/css/geraet.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/geraet.css' ) );
		wp_register_script(
			'meit-geraet',
			MEIT_URI . '/assets/js/geraet.js',
			array(),
			meit_asset_version( 'assets/js/geraet.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		register_block_type(
			'meit/geraet',
			array(
				'editor_script'   => 'meit-editor',
				'editor_style'    => 'meit-geraet',
				'attributes'      => array(
					'geraet' => array(
						'type'    => 'string',
						'default' => 'notebook',
					),
					'title'  => array(
						'type'    => 'string',
						'default' => '',
					),
					// Eigene Texte: eine Zeile je Punkt, „Titel | Text“. Leer = Standardtexte des Geräts.
					'steps'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'align'  => array(
						'type'    => 'string',
						'default' => 'full',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'full' ),
				),
				'render_callback' => 'meit_render_geraet',
			)
		);
	}
);

/**
 * Stil im Kopf laden, wenn die Seite den Block enthält (kein Springen beim Laden).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && has_block( 'meit/geraet', $post ) ) {
			wp_enqueue_style( 'meit-geraet' );
		}
	},
	30
);

/**
 * Block meit/geraet.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_geraet( $a ) {
	$a    = wp_parse_args(
		$a,
		array(
			'geraet' => 'notebook',
			'title'  => '',
			'steps'  => '',
		)
	);
	$alle = meit_geraete();
	$key  = sanitize_key( $a['geraet'] );
	if ( ! isset( $alle[ $key ] ) ) {
		return '';
	}
	$g      = $alle[ $key ];
	$punkte = $g['punkte'];

	// Eigene Texte je Zeile: „Titel | Text“ (fehlende Teile bleiben beim Standard).
	if ( '' !== trim( (string) $a['steps'] ) ) {
		foreach ( preg_split( '/\r\n|\r|\n/', trim( (string) $a['steps'] ) ) as $i => $line ) {
			if ( ! isset( $punkte[ $i ] ) ) {
				break;
			}
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $parts[0] ) {
				$punkte[ $i ]['titel'] = $parts[0];
			}
			if ( isset( $parts[1] ) && '' !== $parts[1] ) {
				$punkte[ $i ]['text'] = $parts[1];
			}
		}
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-geraet' );
		wp_enqueue_script( 'meit-geraet' );
	}

	// Maße für das Skript, dieselben Zahlen als CSS-Variablen für das stehende Bild.
	$daten  = array(
		'rand'     => $g['rand'],
		'oben'     => $g['oben'],
		'unten'    => $g['unten'],
		'schatten' => $g['schatten'][1],
		'teile'    => array(),
	);
	$bilder = '';
	foreach ( $g['teile'] as $name => $t ) {
		$mit                       = isset( $t['mit'] ) ? $t['mit'] : '';
		$daten['teile'][ $name ] = array(
			'r'     => $t['r'],
			'weg'   => $t['weg'],
			'mit'   => $mit,
			'ab'    => isset( $t['ab'] ) ? $t['ab'] : 0,
			'handy' => isset( $t['handy'] ) ? $t['handy'] : 1,
		);
		$dx                        = $t['weg'][2] + ( $mit ? $g['teile'][ $mit ]['weg'][2] : 0 );
		$dy                        = $t['weg'][3] + ( $mit ? $g['teile'][ $mit ]['weg'][3] : 0 );
		$bilder                   .= sprintf(
			'<img class="geraet__teil" data-teil="%1$s" style="--x:%2$s;--y:%3$s;--w:%4$s;--dx:%5$s;--dy:%6$s;--s:%7$s" src="%8$s" width="%9$d" height="%10$d" alt="" decoding="async" loading="lazy">',
			esc_attr( $name ),
			meit_geraet_zahl( $t['r'][0] ),
			meit_geraet_zahl( $t['r'][1] ),
			meit_geraet_zahl( $t['r'][2] ),
			meit_geraet_zahl( $dx ),
			meit_geraet_zahl( $dy ),
			meit_geraet_zahl( $t['weg'][4] ),
			esc_url( MEIT_URI . '/assets/img/geraet/' . $t['bild'] . '.webp' ),
			$t['px'][0],
			$t['px'][1]
		);
	}

	$oben    = $g['rand'][0] + $g['teile'][ $g['oben'] ]['weg'][3];
	$unten   = $g['rand'][1] + $g['teile'][ $g['unten'] ]['weg'][3];
	$uid     = wp_unique_id( 'geraet-' );
	$wrapper = get_block_wrapper_attributes(
		array(
			'class'           => 'geraet geraet--' . $key,
			'style'           => sprintf( '--oben:%s;--unten:%s;--schatten:%s', meit_geraet_zahl( $oben ), meit_geraet_zahl( $unten ), meit_geraet_zahl( $g['schatten'][0] ) ),
			'aria-labelledby' => $uid,
		)
	);

	ob_start();
	?>
	<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-geraet="<?php echo esc_attr( wp_json_encode( $daten ) ); ?>">
		<div class="geraet__halt" data-reveal="none">
			<div class="geraet__innen">
				<div class="geraet__text">
					<h2 class="geraet__titel" id="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( '' !== $a['title'] ? $a['title'] : $g['titel'] ); ?></h2>
					<ul class="geraet__liste">
						<?php foreach ( $punkte as $p ) : ?>
							<li data-teil="<?php echo esc_attr( $p['teil'] ); ?>" data-ab="<?php echo esc_attr( meit_geraet_zahl( $p['ab'] ) ); ?>" data-x="<?php echo esc_attr( meit_geraet_zahl( $p['x'] ) ); ?>" data-y="<?php echo esc_attr( meit_geraet_zahl( $p['y'] ) ); ?>"<?php echo ! empty( $p['hinten'] ) ? ' data-hinten' : ''; ?>>
								<h3><?php echo esc_html( $p['titel'] ); ?></h3>
								<p><?php echo esc_html( $p['text'] ); ?></p>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<svg class="geraet__linien geraet__linien--hinten" aria-hidden="true" focusable="false"></svg>
				<div class="geraet__buehne" role="img" aria-label="<?php echo esc_attr( $g['alt'] ); ?>">
					<div class="geraet__modell">
						<i class="geraet__schatten"></i>
						<?php echo $bilder; // phpcs:ignore WordPress.Security.EscapeOutput -- oben mit esc_* gebaut. ?>
					</div>
				</div>
				<svg class="geraet__linien geraet__linien--vorn" aria-hidden="true" focusable="false"></svg>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Zahl mit Punkt statt Komma, unabhängig von der Spracheinstellung des Servers.
 */
function meit_geraet_zahl( $n ) {
	return rtrim( rtrim( number_format( (float) $n, 5, '.', '' ), '0' ), '.' );
}
