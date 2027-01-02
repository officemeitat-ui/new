<?php
/**
 * Title: Keine Treffer
 * Slug: baukasten/teil-keine-treffer
 * Categories: baukasten
 * Description: Hinweis, wenn eine Suche oder Übersicht nichts findet.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

echo baukasten_m_absatz( __( 'Leider nichts gefunden. Versuchen Sie es mit einem anderen Suchbegriff.', 'baukasten' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert.
echo baukasten_m_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block-Attribute, serialisiert.
	'search',
	array(
		'label'      => __( 'Suche', 'baukasten' ),
		'buttonText' => __( 'Suchen', 'baukasten' ),
	)
);
