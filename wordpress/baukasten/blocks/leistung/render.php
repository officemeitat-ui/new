<?php
/**
 * Ausgabe einer Leistungskarte.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_titel     = baukasten_klartext( $attributes, 'titel' );
$bk_text      = isset( $attributes['text'] ) && is_string( $attributes['text'] ) ? $attributes['text'] : '';
$bk_link      = baukasten_link_attribut( $attributes, 'linkUrl' );
$bk_link_text = baukasten_klartext( $attributes, 'linkText' );

if ( '' === $bk_titel && '' === $bk_text ) {
	return;
}

$bk_bild = baukasten_bild_html(
	$attributes,
	array(
		'groesse' => 'medium_large',
		'klasse'  => 'wp-block-baukasten-leistung__foto',
		'sizes'   => '(max-width: 600px) 100vw, (max-width: 1100px) 50vw, 400px',
	)
);

// Die ganze Karte ist ein Link – deshalb keine weiteren Links im Text.
$bk_kses = baukasten_inline_kses();
unset( $bk_kses['a'] );

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => '' !== $bk_link ? 'has-link' : '',
	)
);
?>
<article <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( '' !== $bk_bild ) : ?>
		<div class="wp-block-baukasten-leistung__bild">
			<?php echo $bk_bild; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in baukasten_bild_html() maskiert. ?>
		</div>
	<?php endif; ?>
	<div class="wp-block-baukasten-leistung__inhalt">
		<?php if ( '' !== $bk_titel ) : ?>
			<h3 class="wp-block-baukasten-leistung__titel">
				<?php if ( '' !== $bk_link ) : ?>
					<a class="wp-block-baukasten-leistung__link" href="<?php echo esc_url( $bk_link ); ?>"><?php echo esc_html( $bk_titel ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $bk_titel ); ?>
				<?php endif; ?>
			</h3>
		<?php endif; ?>
		<?php if ( '' !== $bk_text ) : ?>
			<p class="wp-block-baukasten-leistung__text"><?php echo wp_kses( $bk_text, $bk_kses ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $bk_link ) : ?>
			<span class="wp-block-baukasten-leistung__mehr" aria-hidden="true">
				<?php echo esc_html( '' !== $bk_link_text ? $bk_link_text : __( 'Mehr erfahren', 'baukasten' ) ); ?>
				<?php echo baukasten_icon( 'pfeil' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
			</span>
		<?php endif; ?>
	</div>
</article>
