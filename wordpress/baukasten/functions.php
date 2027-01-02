<?php
/**
 * Baukasten – Theme-Funktionen.
 *
 * Lädt die einzelnen Teile des Themes. Jede Datei in inc/ hat genau eine Aufgabe.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

define( 'BAUKASTEN_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/helfer.php';
require_once get_template_directory() . '/inc/einrichtung.php';
require_once get_template_directory() . '/inc/einstellungen.php';
require_once get_template_directory() . '/inc/strukturdaten.php';
require_once get_template_directory() . '/inc/formular.php';
require_once get_template_directory() . '/inc/muster.php';
