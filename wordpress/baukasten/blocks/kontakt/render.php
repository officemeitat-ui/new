<?php
/**
 * Ausgabe des Blocks „Kontaktdaten“ – alle Angaben kommen aus Design › Baukasten.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_ansicht = isset( $attributes['ansicht'] ) && in_array( $attributes['ansicht'], array( 'box', 'leiste', 'fusszeile', 'copyright' ), true ) ? $attributes['ansicht'] : 'box';
$bk_zeige   = static function ( $schluessel ) use ( $attributes ) {
	return ! isset( $attributes[ $schluessel ] ) || ! empty( $attributes[ $schluessel ] );
};

$bk_e       = baukasten_einstellungen();
$bk_firma   = baukasten_firmenname();
$bk_tel     = baukasten_tel_href( $bk_e['telefon'] );
$bk_adresse = baukasten_adresse_zeilen();
$bk_zeiten  = baukasten_oeffnungszeiten_zeilen();

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'is-ansicht-' . $bk_ansicht,
		'id'    => baukasten_anker( $attributes ),
	)
);

// Copyright-Zeile: „© 2027 Firmenname“.
if ( 'copyright' === $bk_ansicht ) {
	printf(
		'<p %1$s>&copy; %2$s %3$s</p>',
		$bk_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert.
		esc_html( wp_date( 'Y' ) ),
		esc_html( $bk_firma )
	);
	return;
}

// Einträge sammeln: [ Symbol, HTML ].
$bk_punkte = array();

if ( $bk_zeige( 'zeigeTelefon' ) && '' !== $bk_tel ) {
	$bk_punkte['telefon'] = array(
		'telefon',
		sprintf(
			'<a href="%1$s"><span class="screen-reader-text">%2$s </span>%3$s</a>',
			esc_url( $bk_tel ),
			esc_html__( 'Telefon:', 'baukasten' ),
			esc_html( $bk_e['telefon'] )
		),
	);
}

if ( $bk_zeige( 'zeigeEmail' ) && '' !== $bk_e['email'] && 'leiste' !== $bk_ansicht ) {
	$bk_punkte['email'] = array(
		'mail',
		sprintf(
			'<a href="%1$s"><span class="screen-reader-text">%2$s </span>%3$s</a>',
			esc_url( 'mailto:' . $bk_e['email'] ),
			esc_html__( 'E-Mail:', 'baukasten' ),
			esc_html( $bk_e['email'] )
		),
	);
}

if ( $bk_zeige( 'zeigeAdresse' ) && $bk_adresse && 'leiste' !== $bk_ansicht ) {
	$bk_punkte['adresse'] = array(
		'ort',
		'<address>' . implode( '<br>', array_map( 'esc_html', $bk_adresse ) ) . '</address>',
	);
}

if ( $bk_zeige( 'zeigeZeiten' ) && $bk_zeiten ) {
	if ( 'leiste' === $bk_ansicht ) {
		$bk_html = '<span class="screen-reader-text">' . esc_html__( 'Öffnungszeiten:', 'baukasten' ) . ' </span>' . esc_html( implode( ' · ', $bk_zeiten ) );
	} else {
		$bk_html = '<span class="wp-block-baukasten-kontakt__label">' . esc_html__( 'Öffnungszeiten', 'baukasten' ) . '</span>';
		foreach ( $bk_zeiten as $bk_zeile ) {
			$bk_html .= '<span class="wp-block-baukasten-kontakt__zeit">' . esc_html( $bk_zeile ) . '</span>';
		}
	}
	$bk_punkte['zeiten'] = array( 'uhr', $bk_html );
}

$bk_bewertung = ( $bk_zeige( 'zeigeBewertung' ) && 'box' === $bk_ansicht ) ? $bk_e['bewertung_url'] : '';

if ( ! $bk_punkte && '' === $bk_bewertung ) {
	if ( baukasten_ist_editor_vorschau() ) {
		echo '<div ' . $bk_wrapper . '><p class="wp-block-baukasten-kontakt__hinweis">' . esc_html__( 'Noch keine Firmendaten eingetragen. Bitte unter Design › Baukasten ausfüllen.', 'baukasten' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper von WordPress maskiert.
	}
	return;
}

$bk_ueberschrift = baukasten_klartext( $attributes, 'ueberschrift' );
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( 'box' === $bk_ansicht && '' !== $bk_ueberschrift ) : ?>
		<h3 class="wp-block-baukasten-kontakt__titel"><?php echo esc_html( $bk_ueberschrift ); ?></h3>
	<?php endif; ?>
	<?php if ( 'leiste' !== $bk_ansicht ) : ?>
		<p class="wp-block-baukasten-kontakt__firma"><?php echo esc_html( $bk_firma ); ?></p>
	<?php endif; ?>
	<?php if ( $bk_punkte ) : ?>
		<ul class="wp-block-baukasten-kontakt__liste" role="list">
			<?php foreach ( $bk_punkte as $bk_art => $bk_punkt ) : ?>
				<li class="wp-block-baukasten-kontakt__punkt is-<?php echo esc_attr( $bk_art ); ?>">
					<?php echo baukasten_icon( $bk_punkt[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
					<span class="wp-block-baukasten-kontakt__wert"><?php echo $bk_punkt[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( '' !== $bk_bewertung ) : ?>
		<p class="wp-block-baukasten-kontakt__bewertung">
			<a class="bk-knopf bk-knopf--rand" href="<?php echo esc_url( $bk_bewertung ); ?>" rel="noopener" target="_blank">
				<?php echo baukasten_icon( 'stern' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
				<span><?php esc_html_e( 'Bewerten Sie uns auf Google', 'baukasten' ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( '(öffnet in neuem Tab)', 'baukasten' ); ?></span>
			</a>
		</p>
	<?php endif; ?>
</div>
