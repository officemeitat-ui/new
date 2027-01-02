<?php
/**
 * Grundeinrichtung: Theme-Unterstützung, Stylesheets, Blöcke, Kategorien.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme-Unterstützung und Editor-Stile.
 */
function baukasten_einrichten() {
	load_theme_textdomain( 'baukasten', get_template_directory() . '/languages' );

	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );

	// Die Muster des Themes sollen im Vordergrund stehen.
	remove_theme_support( 'core-block-patterns' );

	add_editor_style( array( 'assets/css/theme.css', 'assets/css/editor.css' ) );
}
add_action( 'after_setup_theme', 'baukasten_einrichten' );

/*
 * Block-CSS nur laden, wenn der Block auf der Seite vorkommt.
 * Für Block-Themes ist das ohnehin Standard – hier ausdrücklich gesetzt.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Schaltet das Emoji-Skript von WordPress im Frontend ab.
 *
 * Es lädt bei älteren Browsern Bilder von einem externen Server nach. Ohne das
 * Skript stellt der Browser Emojis selbst dar und die Seite stellt keine
 * Anfragen an fremde Server. Mit dem Filter `baukasten_emojis_abschalten`
 * (false) bleibt das WordPress-Verhalten unverändert.
 */
function baukasten_emojis_abschalten() {
	if ( ! apply_filters( 'baukasten_emojis_abschalten', true ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'embed_head', 'print_emoji_detection_script' );
	remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'baukasten_emojis_abschalten' );

/**
 * Globales Stylesheet (Kopf, Fuß, Knöpfe, Fokus). Die Blöcke bringen ihr CSS selbst mit.
 */
function baukasten_stile_laden() {
	wp_enqueue_style(
		'baukasten',
		get_theme_file_uri( 'assets/css/theme.css' ),
		array(),
		BAUKASTEN_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'baukasten_stile_laden' );

/**
 * Gemeinsame Editor-Bausteine registrieren (Bildauswahl, Link-Feld, Symbole …).
 * Die Blöcke hängen sich über ihre index.asset.php daran.
 */
function baukasten_editor_helfer_registrieren() {
	wp_register_script(
		'baukasten-editor-helfer',
		get_theme_file_uri( 'assets/js/editor-helfer.js' ),
		array( 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
		BAUKASTEN_VERSION,
		true
	);

	wp_add_inline_script(
		'baukasten-editor-helfer',
		'window.baukastenIcons = ' . wp_json_encode( baukasten_icon_pfade() ) . ';',
		'before'
	);

	wp_set_script_translations( 'baukasten-editor-helfer', 'baukasten', get_template_directory() . '/languages' );
}
add_action( 'init', 'baukasten_editor_helfer_registrieren', 5 );

/**
 * Alle Blöcke aus blocks/<name>/block.json registrieren.
 */
function baukasten_bloecke_registrieren() {
	$dateien = glob( get_template_directory() . '/blocks/*/block.json' );

	if ( ! is_array( $dateien ) ) {
		return;
	}

	foreach ( $dateien as $datei ) {
		register_block_type( dirname( $datei ) );
	}
}
add_action( 'init', 'baukasten_bloecke_registrieren' );

/**
 * Eigene Block-Kategorie „Baukasten“ an erster Stelle.
 *
 * @param array $kategorien Vorhandene Kategorien.
 * @return array
 */
function baukasten_block_kategorie( $kategorien ) {
	array_unshift(
		$kategorien,
		array(
			'slug'  => 'baukasten',
			'title' => __( 'Baukasten', 'baukasten' ),
			'icon'  => null,
		)
	);
	return $kategorien;
}
add_filter( 'block_categories_all', 'baukasten_block_kategorie' );

/**
 * Zusätzliche Blockstile für Kernblöcke (CSS in assets/css/theme.css).
 */
function baukasten_blockstile() {
	register_block_style(
		'core/list',
		array(
			'name'  => 'haken',
			'label' => __( 'Häkchen', 'baukasten' ),
		)
	);
}
add_action( 'init', 'baukasten_blockstile' );

/**
 * Muster-Kategorien. „Baukasten“ enthält alles, „Baukasten – Seiten“ nur ganze Seiten.
 */
function baukasten_muster_kategorien() {
	register_block_pattern_category(
		'baukasten',
		array(
			'label'       => __( 'Baukasten', 'baukasten' ),
			'description' => __( 'Abschnitte und Seitenvorlagen des Baukasten-Themes.', 'baukasten' ),
		)
	);

	register_block_pattern_category(
		'baukasten-seiten',
		array(
			'label'       => __( 'Baukasten – Seiten', 'baukasten' ),
			'description' => __( 'Fertige Seitenaufbauten: Startseite, Leistung, Über uns, Kontakt.', 'baukasten' ),
		)
	);
}
add_action( 'init', 'baukasten_muster_kategorien', 9 );
