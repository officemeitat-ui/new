<?php
/**
 * Ausgabe des Blocks „Leistungen – Karten-Raster“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Gerenderte Leistungskarten.
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

if ( '' === trim( $content ) ) {
	return;
}

$bk_spalten = isset( $attributes['spalten'] ) ? max( 2, min( 4, (int) $attributes['spalten'] ) ) : 3;

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'is-spalten-' . $bk_spalten,
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ausgabe der inneren Blöcke, dort maskiert. ?>
</div>
