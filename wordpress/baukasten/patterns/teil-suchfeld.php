<?php
/**
 * Title: Suchfeld
 * Slug: baukasten/teil-suchfeld
 * Categories: baukasten
 * Description: Suchfeld mit deutscher Beschriftung.
 * Inserter: no
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

echo baukasten_m_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block-Attribute, serialisiert.
	'search',
	array(
		'label'      => __( 'Suche', 'baukasten' ),
		'buttonText' => __( 'Suchen', 'baukasten' ),
	)
);
