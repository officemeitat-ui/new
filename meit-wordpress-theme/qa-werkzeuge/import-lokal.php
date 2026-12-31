<?php
// Lokal (ohne Browser) den Theme-Importer laufen lassen.
//   WPROOT=/pfad/zu/wp php import-lokal.php
// Achtung: läuft ohne angemeldeten Benutzer – WordPress filtert Inhalte dann wie bei einem Autor (kses).
// Genau deshalb hier testen: Platzhalter, die kses zerstört, fallen so sofort auf.
$_SERVER['HTTP_HOST']   = parse_url( getenv( 'BASE' ) ?: 'http://localhost:8890', PHP_URL_HOST ) . ':' . ( parse_url( getenv( 'BASE' ) ?: 'http://localhost:8890', PHP_URL_PORT ) ?: 80 );
$_SERVER['REQUEST_URI'] = '/';
require getenv( 'WPROOT' ) . '/wp-load.php';
require_once MEIT_DIR . '/inc/importer.php';
$log = meit_run_import( array(
	'overwrite'       => false, // vorhandene Seiten nicht überschreiben
	'pages'           => array(), // leer = keine Seiten; sonst Liste der Slugs
	'menus'           => false,
	'legal'           => false,
	'front'           => false,
	'meta'            => false,
	'media'           => true,
	'posts'           => true,
	'publish_posts'   => true,
	'overwrite_posts' => false,
	'glossary'        => false,
) );
echo implode( "\n", array_map( function ( $l ) { return is_array( $l ) ? implode( ' ', $l ) : $l; }, $log ) ), "\n";
