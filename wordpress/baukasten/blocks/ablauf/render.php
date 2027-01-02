<?php
/**
 * Ausgabe des Blocks „Ablauf in Schritten“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_schritte = array();
if ( isset( $attributes['schritte'] ) && is_array( $attributes['schritte'] ) ) {
	foreach ( $attributes['schritte'] as $bk_schritt ) {
		if ( ! is_array( $bk_schritt ) ) {
			continue;
		}
		$bk_titel = baukasten_klartext( $bk_schritt, 'titel' );
		$bk_text  = isset( $bk_schritt['text'] ) && is_string( $bk_schritt['text'] ) ? $bk_schritt['text'] : '';
		if ( '' !== $bk_titel || '' !== $bk_text ) {
			$bk_schritte[] = array( $bk_titel, $bk_text );
		}
	}
}

if ( ! $bk_schritte ) {
	return;
}

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'is-anzahl-' . count( $bk_schritte ),
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<ol class="wp-block-baukasten-ablauf__liste" role="list">
		<?php foreach ( $bk_schritte as $bk_schritt ) : ?>
			<li class="wp-block-baukasten-ablauf__schritt">
				<?php if ( '' !== $bk_schritt[0] ) : ?>
					<h3 class="wp-block-baukasten-ablauf__titel"><?php echo esc_html( $bk_schritt[0] ); ?></h3>
				<?php endif; ?>
				<?php if ( '' !== $bk_schritt[1] ) : ?>
					<p class="wp-block-baukasten-ablauf__text"><?php echo wp_kses( $bk_schritt[1], baukasten_inline_kses() ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
