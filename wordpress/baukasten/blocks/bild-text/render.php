<?php
/**
 * Ausgabe des Blocks „Bild und Text“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Gerenderte innere Blöcke.
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_bild = baukasten_bild_html(
	$attributes,
	array(
		'groesse' => 'large',
		'klasse'  => 'wp-block-baukasten-bild-text__foto',
		'sizes'   => '(max-width: 781px) 100vw, 50vw',
	)
);

$bk_klassen = array( 'is-bild-' . ( isset( $attributes['bildSeite'] ) && 'rechts' === $attributes['bildSeite'] ? 'rechts' : 'links' ) );
if ( ! isset( $attributes['schraeg'] ) || ! empty( $attributes['schraeg'] ) ) {
	$bk_klassen[] = 'is-schraeg';
}
if ( '' === $bk_bild ) {
	$bk_klassen[] = 'is-ohne-bild';
}

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $bk_klassen ),
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( '' !== $bk_bild ) : ?>
		<figure class="wp-block-baukasten-bild-text__bild">
			<?php echo $bk_bild; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in baukasten_bild_html() maskiert. ?>
		</figure>
	<?php endif; ?>
	<div class="wp-block-baukasten-bild-text__inhalt">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ausgabe der inneren Blöcke. ?>
	</div>
</div>
