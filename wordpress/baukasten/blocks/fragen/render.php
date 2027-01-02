<?php
/**
 * Ausgabe des Blocks „Häufige Fragen (FAQ)“.
 *
 * Die Fragen werden zusätzlich gesammelt; inc/strukturdaten.php gibt daraus
 * im Fußbereich genau ein FAQPage-JSON-LD aus.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

$bk_fragen = array();
if ( isset( $attributes['fragen'] ) && is_array( $attributes['fragen'] ) ) {
	foreach ( $attributes['fragen'] as $bk_eintrag ) {
		if ( ! is_array( $bk_eintrag ) ) {
			continue;
		}
		$bk_frage   = baukasten_klartext( $bk_eintrag, 'frage' );
		$bk_antwort = isset( $bk_eintrag['antwort'] ) && is_string( $bk_eintrag['antwort'] ) ? $bk_eintrag['antwort'] : '';
		if ( '' !== $bk_frage && '' !== trim( wp_strip_all_tags( $bk_antwort ) ) ) {
			$bk_fragen[] = array( $bk_frage, $bk_antwort );
		}
	}
}

if ( ! $bk_fragen ) {
	return;
}

/*
 * Strukturdaten nur für Fragen, die zur angezeigten Seite gehören
 * (nicht aus Auszügen anderer Beiträge und nicht in der Editor-Vorschau).
 */
$bk_beitrag = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
$bk_sammeln = ! empty( $attributes['strukturdaten'] )
	&& ! baukasten_ist_editor_vorschau()
	&& ( 0 === $bk_beitrag || get_queried_object_id() === $bk_beitrag );

$bk_name = ! empty( $attributes['einzeln'] ) ? wp_unique_id( 'bk-fragen-' ) : '';

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'id' => baukasten_anker( $attributes ),
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php foreach ( $bk_fragen as $bk_index => $bk_eintrag ) : ?>
		<?php
		if ( $bk_sammeln ) {
			baukasten_faq_sammeln( $bk_eintrag[0], trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $bk_eintrag[1] ) ) ) );
		}
		$bk_offen = ( 0 === $bk_index && ! empty( $attributes['ersteOffen'] ) );
		?>
		<details class="wp-block-baukasten-fragen__eintrag"<?php echo $bk_offen ? ' open' : ''; ?><?php echo '' !== $bk_name ? ' name="' . esc_attr( $bk_name ) . '"' : ''; ?>>
			<summary class="wp-block-baukasten-fragen__frage">
				<span><?php echo esc_html( $bk_eintrag[0] ); ?></span>
				<?php echo baukasten_icon( 'plus', 'wp-block-baukasten-fragen__symbol' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
			</summary>
			<div class="wp-block-baukasten-fragen__antwort">
				<?php echo wpautop( wp_kses( $bk_eintrag[1], baukasten_inline_kses() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- mit wp_kses() bereinigt. ?>
			</div>
		</details>
	<?php endforeach; ?>
</div>
