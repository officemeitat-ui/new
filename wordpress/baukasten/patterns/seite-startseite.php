<?php
/**
 * Title: Seite: Startseite
 * Slug: baukasten/seite-startseite
 * Categories: baukasten-seiten, baukasten
 * Keywords: startseite, home, landingpage
 * Description: Komplette Startseite: Startbild, Leistungen, Zahlen, Über uns, Ablauf, Fragen und Aufruf.
 * Block Types: core/post-content
 * Post Types: page
 * Template Types: front-page
 * Viewport Width: 1400
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- alle Bausteine maskieren selbst (inc/muster.php).
echo baukasten_muster_held();
echo baukasten_muster_leistungen();
echo baukasten_muster_zahlen();
echo baukasten_muster_bild_text();
echo baukasten_muster_ablauf();
echo baukasten_muster_fragen();
echo baukasten_muster_aufruf();
// phpcs:enable
