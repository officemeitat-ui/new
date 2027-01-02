<?php
/**
 * Ausgabe des Blocks „Held – Startbild mit Farbband“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_tag   = ( isset( $attributes['ebene'] ) && 2 === (int) $attributes['ebene'] ) ? 'h2' : 'h1';
$bk_hoehe = isset( $attributes['hoehe'] ) && in_array( $attributes['hoehe'], array( 'klein', 'mittel', 'gross', 'voll' ), true ) ? $attributes['hoehe'] : 'gross';
$bk_band  = isset( $attributes['band'] ) && 'contrast' === $attributes['band'] ? 'contrast' : 'primary';

$bk_bild = baukasten_bild_html(
	$attributes,
	array(
		'groesse'    => 'full',
		'klasse'     => 'wp-block-baukasten-held__foto',
		'lazy'       => false,
		'prioritaet' => true,
		'sizes'      => '100vw',
		'style'      => 'object-position:' . baukasten_fokus_css( isset( $attributes['fokus'] ) ? $attributes['fokus'] : null ),
	)
);

$bk_klassen = array( 'is-hoehe-' . $bk_hoehe, 'is-band-' . $bk_band );
if ( ! empty( $attributes['keil'] ) ) {
	$bk_klassen[] = 'has-keil';
}
if ( '' === $bk_bild ) {
	$bk_klassen[] = 'is-ohne-bild';
}

$bk_ueberschrift = isset( $attributes['ueberschrift'] ) && is_string( $attributes['ueberschrift'] ) ? $attributes['ueberschrift'] : '';
$bk_text         = isset( $attributes['text'] ) && is_string( $attributes['text'] ) ? $attributes['text'] : '';

// Knopf 1: normaler Link.
$bk_knoepfe   = '';
$bk_k1_text   = baukasten_klartext( $attributes, 'knopf1Text' );
$bk_k1_link   = baukasten_link_attribut( $attributes, 'knopf1Link' );
if ( '' !== $bk_k1_text && '' !== $bk_k1_link ) {
	$bk_knoepfe .= sprintf(
		'<a class="bk-knopf bk-knopf--hell" href="%1$s"><span>%2$s</span>%3$s</a>',
		esc_url( $bk_k1_link ),
		esc_html( $bk_k1_text ),
		baukasten_icon( 'pfeil', 'bk-knopf__pfeil' )
	);
}

// Knopf 2: Anruf (Nummer aus den Firmendaten) oder normaler Link.
$bk_k2_text = baukasten_klartext( $attributes, 'knopf2Text' );
if ( ! isset( $attributes['knopf2Telefon'] ) || ! empty( $attributes['knopf2Telefon'] ) ) {
	$bk_telefon = baukasten_einstellung( 'telefon' );
	$bk_tel     = baukasten_tel_href( $bk_telefon );
	if ( '' !== $bk_tel ) {
		$bk_knoepfe .= sprintf(
			'<a class="bk-knopf bk-knopf--rand bk-knopf--telefon" href="%1$s">%2$s<span class="bk-knopf__zeilen"><span>%3$s</span><span class="bk-knopf__zusatz">%4$s</span></span></a>',
			esc_url( $bk_tel ),
			baukasten_icon( 'telefon' ),
			esc_html( '' !== $bk_k2_text ? $bk_k2_text : __( 'Jetzt anrufen', 'baukasten' ) ),
			esc_html( $bk_telefon )
		);
	}
} else {
	$bk_k2_link = baukasten_link_attribut( $attributes, 'knopf2Link' );
	if ( '' !== $bk_k2_text && '' !== $bk_k2_link ) {
		$bk_knoepfe .= sprintf(
			'<a class="bk-knopf bk-knopf--rand" href="%1$s">%2$s</a>',
			esc_url( $bk_k2_link ),
			esc_html( $bk_k2_text )
		);
	}
}

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $bk_klassen ),
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<section <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( '' !== $bk_bild ) : ?>
		<div class="wp-block-baukasten-held__bild">
			<?php echo $bk_bild; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in baukasten_bild_html() maskiert. ?>
		</div>
	<?php endif; ?>
	<div class="wp-block-baukasten-held__band">
		<div class="wp-block-baukasten-held__inhalt">
			<?php if ( '' !== $bk_ueberschrift ) : ?>
				<<?php echo tag_escape( $bk_tag ); ?> class="wp-block-baukasten-held__titel"><?php echo wp_kses( $bk_ueberschrift, baukasten_inline_kses() ); ?></<?php echo tag_escape( $bk_tag ); ?>>
			<?php endif; ?>
			<?php if ( '' !== $bk_text ) : ?>
				<p class="wp-block-baukasten-held__text"><?php echo wp_kses( $bk_text, baukasten_inline_kses() ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $bk_knoepfe ) : ?>
				<div class="wp-block-baukasten-held__knoepfe">
					<?php echo $bk_knoepfe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
