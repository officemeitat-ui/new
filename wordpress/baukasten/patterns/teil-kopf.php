<?php
/**
 * Title: Kopfbereich
 * Slug: baukasten/teil-kopf
 * Categories: header
 * Block Types: core/template-part/header
 * Description: Kopfleiste mit Telefon und Öffnungszeiten, darunter Logo, Name, Menü und Anfrage-Knopf.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"bk-kopf__oben","layout":{"type":"constrained","contentSize":"76rem"}} -->
<div class="wp-block-group alignfull bk-kopf__oben"><!-- wp:baukasten/kontakt {"ansicht":"leiste"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"bk-kopf","layout":{"type":"constrained","contentSize":"76rem"}} -->
<div class="wp-block-group alignfull bk-kopf"><!-- wp:group {"className":"bk-kopf__haupt","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group bk-kopf__haupt"><!-- wp:group {"className":"bk-kopf__marke","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group bk-kopf__marke"><!-- wp:site-logo {"width":44,"shouldSyncIcon":false} /-->

<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"bk-kopf__navigation","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group bk-kopf__navigation"><!-- wp:navigation {"overlayMenu":"mobile","layout":{"type":"flex","justifyContent":"right"}} /-->

<?php
echo baukasten_m_knoepfe( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in baukasten_m_knoepfe() maskiert.
	array(
		array(
			'text' => __( 'Anfrage', 'baukasten' ),
			'link' => baukasten_link( '/kontakt/' ),
		),
	),
	'bk-kopf__anfrage'
);
?>
</div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
