<?php
/**
 * Ausgabe des Blocks „Anruf-Knopf und Handy-Leiste“.
 *
 * Ohne Telefonnummer in den Firmendaten wird nichts ausgegeben.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_telefon = baukasten_einstellung( 'telefon' );
$bk_tel     = baukasten_tel_href( $bk_telefon );

if ( '' === $bk_tel ) {
	return;
}

$bk_schwebend = ! isset( $attributes['zeigeSchwebend'] ) || ! empty( $attributes['zeigeSchwebend'] );
$bk_leiste    = ! isset( $attributes['zeigeLeiste'] ) || ! empty( $attributes['zeigeLeiste'] );

if ( ! $bk_schwebend && ! $bk_leiste ) {
	return;
}

$bk_anrufen  = baukasten_klartext( $attributes, 'anrufenText' );
$bk_anrufen  = '' !== $bk_anrufen ? $bk_anrufen : __( 'Anrufen', 'baukasten' );
$bk_anfragen = baukasten_klartext( $attributes, 'anfragenText' );
$bk_anfragen = '' !== $bk_anfragen ? $bk_anfragen : __( 'Anfragen', 'baukasten' );
$bk_link     = '' !== baukasten_link_attribut( $attributes, 'anfragenLink' ) ? baukasten_link_attribut( $attributes, 'anfragenLink' ) : home_url( '/kontakt/' );

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => ( $bk_schwebend ? 'has-schwebend' : '' ) . ( $bk_leiste ? ' has-leiste' : '' ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( $bk_schwebend ) : ?>
		<a class="wp-block-baukasten-anrufen__schwebend" href="<?php echo esc_url( $bk_tel ); ?>">
			<?php echo baukasten_icon( 'telefon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
			<span class="wp-block-baukasten-anrufen__beschriftung">
				<?php echo esc_html( $bk_anrufen ); ?>
				<span class="wp-block-baukasten-anrufen__nummer"><?php echo esc_html( $bk_telefon ); ?></span>
			</span>
		</a>
	<?php endif; ?>
	<?php if ( $bk_leiste ) : ?>
		<nav class="wp-block-baukasten-anrufen__leiste" aria-label="<?php esc_attr_e( 'Schnellkontakt', 'baukasten' ); ?>">
			<a class="wp-block-baukasten-anrufen__leisten-knopf is-anrufen" href="<?php echo esc_url( $bk_tel ); ?>">
				<?php echo baukasten_icon( 'telefon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
				<span><?php echo esc_html( $bk_anrufen ); ?><span class="screen-reader-text"> <?php echo esc_html( $bk_telefon ); ?></span></span>
			</a>
			<a class="wp-block-baukasten-anrufen__leisten-knopf is-anfragen" href="<?php echo esc_url( $bk_link ); ?>">
				<?php echo baukasten_icon( 'anfrage' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
				<span><?php echo esc_html( $bk_anfragen ); ?></span>
			</a>
		</nav>
		<div class="wp-block-baukasten-anrufen__platzhalter" aria-hidden="true"></div>
	<?php endif; ?>
</div>
