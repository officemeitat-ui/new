<?php
/**
 * Title: Fußbereich
 * Slug: baukasten/teil-fuss
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Dunkler Fußbereich mit Kontaktdaten, Seitenlinks, Rechtlichem, Copyright und Anruf-Knopf.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

$bk_datenschutz = get_privacy_policy_url();
if ( ! $bk_datenschutz ) {
	$bk_datenschutz = baukasten_link( '/datenschutz/' );
}

$bk_seiten = array(
	__( 'Leistungen', 'baukasten' ) => baukasten_link( '/leistungen/' ),
	__( 'Über uns', 'baukasten' )   => baukasten_link( '/ueber-uns/' ),
	__( 'Kontakt', 'baukasten' )    => baukasten_link( '/kontakt/' ),
);

$bk_recht = array(
	__( 'Impressum', 'baukasten' )   => baukasten_link( '/impressum/' ),
	__( 'Datenschutz', 'baukasten' ) => $bk_datenschutz,
);

$bk_links = static function ( $links ) {
	$html = '';
	foreach ( $links as $text => $url ) {
		$html .= baukasten_m_absatz_html( '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' );
	}
	return baukasten_m_gruppe(
		$html,
		array(
			'className' => 'bk-fuss__links',
			'layout'    => array( 'type' => 'default' ),
		)
	);
};
?>
<!-- wp:group {"align":"full","backgroundColor":"contrast","textColor":"base","className":"bk-fuss","layout":{"type":"constrained","contentSize":"76rem"}} -->
<div class="wp-block-group alignfull bk-fuss has-base-color has-contrast-background-color has-text-color has-background"><!-- wp:columns {"className":"bk-fuss__spalten"} -->
<div class="wp-block-columns bk-fuss__spalten"><!-- wp:column {"width":"44%"} -->
<div class="wp-block-column" style="flex-basis:44%"><!-- wp:baukasten/kontakt {"ansicht":"fusszeile"} /--></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<?php
echo baukasten_m_ueberschrift( __( 'Seiten', 'baukasten' ), 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
echo $bk_links( $bk_seiten ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
?>
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<?php
echo baukasten_m_ueberschrift( __( 'Rechtliches', 'baukasten' ), 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
echo $bk_links( $bk_recht ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
?>
</div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"className":"bk-fuss__unten","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group bk-fuss__unten"><!-- wp:baukasten/kontakt {"ansicht":"copyright"} /-->

<?php
echo baukasten_m_absatz_html( '<a href="#">' . esc_html__( 'Nach oben', 'baukasten' ) . ' ↑</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
?>
</div>
<!-- /wp:group -->

<!-- wp:baukasten/anrufen /--></div>
<!-- /wp:group -->
