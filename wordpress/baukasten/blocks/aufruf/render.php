<?php
/**
 * Ausgabe des Blocks „Aufruf mit Hintergrundbild“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_ueberschrift = isset( $attributes['ueberschrift'] ) && is_string( $attributes['ueberschrift'] ) ? $attributes['ueberschrift'] : '';
$bk_text         = isset( $attributes['text'] ) && is_string( $attributes['text'] ) ? $attributes['text'] : '';
$bk_knopf_text   = baukasten_klartext( $attributes, 'knopfText' );
$bk_knopf_link   = baukasten_link_attribut( $attributes, 'knopfLink' );

if ( '' === $bk_ueberschrift && '' === $bk_text && '' === $bk_knopf_text ) {
	return;
}

$bk_bild = baukasten_bild_html(
	$attributes,
	array(
		'groesse' => 'full',
		'klasse'  => 'wp-block-baukasten-aufruf__foto',
		'sizes'   => '100vw',
	)
);

// Kontaktzeile aus den Firmendaten.
$bk_zeile = '';
if ( ! empty( $attributes['kontaktZeile'] ) ) {
	$bk_telefon = baukasten_einstellung( 'telefon' );
	$bk_tel     = baukasten_tel_href( $bk_telefon );
	$bk_zeiten  = baukasten_oeffnungszeiten_zeilen();

	if ( '' !== $bk_tel ) {
		$bk_zeile .= sprintf(
			'<span class="wp-block-baukasten-aufruf__kontakt-teil">%1$s<span>%2$s <a href="%3$s">%4$s</a></span></span>',
			baukasten_icon( 'telefon' ),
			esc_html__( 'Oder rufen Sie an:', 'baukasten' ),
			esc_url( $bk_tel ),
			esc_html( $bk_telefon )
		);
	}
	if ( $bk_zeiten ) {
		$bk_zeile .= sprintf(
			'<span class="wp-block-baukasten-aufruf__kontakt-teil">%1$s<span>%2$s</span></span>',
			baukasten_icon( 'uhr' ),
			esc_html( implode( ' · ', $bk_zeiten ) )
		);
	}
}

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => '' === $bk_bild ? 'is-ohne-bild' : '',
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<section <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( '' !== $bk_bild ) : ?>
		<div class="wp-block-baukasten-aufruf__bild">
			<?php echo $bk_bild; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in baukasten_bild_html() maskiert. ?>
		</div>
	<?php endif; ?>
	<div class="wp-block-baukasten-aufruf__inhalt">
		<?php if ( '' !== $bk_ueberschrift ) : ?>
			<h2 class="wp-block-baukasten-aufruf__titel"><?php echo wp_kses( $bk_ueberschrift, baukasten_inline_kses() ); ?></h2>
		<?php endif; ?>
		<?php if ( '' !== $bk_text ) : ?>
			<p class="wp-block-baukasten-aufruf__text"><?php echo wp_kses( $bk_text, baukasten_inline_kses() ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $bk_knopf_text && '' !== $bk_knopf_link ) : ?>
			<p class="wp-block-baukasten-aufruf__knopf">
				<a class="bk-knopf bk-knopf--akzent" href="<?php echo esc_url( $bk_knopf_link ); ?>">
					<span><?php echo esc_html( $bk_knopf_text ); ?></span>
					<?php echo baukasten_icon( 'pfeil', 'bk-knopf__pfeil' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
				</a>
			</p>
		<?php endif; ?>
		<?php if ( '' !== $bk_zeile ) : ?>
			<p class="wp-block-baukasten-aufruf__kontakt">
				<?php echo $bk_zeile; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?>
			</p>
		<?php endif; ?>
	</div>
</section>
