<?php
/**
 * Ausgabe des Blocks „Zahlen und Fakten“.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_eintraege = array();
if ( isset( $attributes['eintraege'] ) && is_array( $attributes['eintraege'] ) ) {
	foreach ( $attributes['eintraege'] as $bk_eintrag ) {
		if ( ! is_array( $bk_eintrag ) ) {
			continue;
		}
		$bk_wert = baukasten_klartext( $bk_eintrag, 'wert' );
		$bk_text = baukasten_klartext( $bk_eintrag, 'text' );
		if ( '' !== $bk_wert || '' !== $bk_text ) {
			$bk_eintraege[] = array( $bk_wert, $bk_text );
		}
	}
}

$bk_eintraege = array_slice( $bk_eintraege, 0, 4 );
if ( ! $bk_eintraege ) {
	return;
}

$bk_hintergrund = isset( $attributes['hintergrund'] ) && in_array( $attributes['hintergrund'], array( 'primary', 'base-2', 'contrast', 'keiner' ), true ) ? $attributes['hintergrund'] : 'primary';

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'is-hintergrund-' . $bk_hintergrund . ' is-anzahl-' . count( $bk_eintraege ),
		'id'    => baukasten_anker( $attributes ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<ul class="wp-block-baukasten-zahlen__liste" role="list">
		<?php foreach ( $bk_eintraege as $bk_eintrag ) : ?>
			<li class="wp-block-baukasten-zahlen__eintrag">
				<span class="wp-block-baukasten-zahlen__wert"><?php echo esc_html( $bk_eintrag[0] ); ?></span>
				<span class="wp-block-baukasten-zahlen__text"><?php echo esc_html( $bk_eintrag[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
