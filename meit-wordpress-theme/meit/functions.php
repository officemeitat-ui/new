<?php
/**
 * ME-IT Theme – Einstieg.
 *
 * Aufbau:
 * - inc/options.php      Firmendaten (Customizer) und Hilfsfunktion meit_opt()
 * - inc/setup.php        Theme-Funktionen, Menüs, Skripte, Schriften, Aufräumen des <head>
 * - inc/icons.php        SVG-Symbole (inline und als CSS-Maske)
 * - inc/template-tags.php Seitenkopf (Hero), Brotkrumen, Kontaktband, Menü-Hilfen
 * - inc/meta-boxes.php   Felder je Seite: Hero, SEO-Titel, Meta-Beschreibung, FAQ-Schema
 * - inc/seo.php          Meta-Tags (nur ohne SEO-Plugin), strukturierte Daten (JSON-LD)
 * - inc/shortcodes.php   [meit_kontakt], [meit_formular], [meit_leistungen] …
 * - inc/blocks.php       Block-Stile und Block-Vorlagen (Patterns) für den Editor
 * - inc/builder.php      Baukasten: eigene Blöcke, Animations- und Sichtbarkeits-Optionen
 * - inc/chat.php         KI-Assistent (Claude) und Rückruf-Service, Einstellungen → KI-Assistent
 * - inc/check.php        Interaktiver IT-Sicherheits-Check (Block)
 * - inc/herocheck.php    Kurz-Check mit sechs Fragen aus dem Sicherheits-Check (Block, wahlweise im Seitenkopf)
 * - inc/erlebnis.php     Wegweiser, Schutzschichten-Ring, Rundum-Kreis, Wort der Woche, Kundengeschichte
 * - inc/area-map.php     Einzugsgebiet-Karte (Block)
 * - assets/js/motion.js  Motion 2.0: weiches Scrollen, Wort-Animationen, Laufschrift, Horizontal-Scroll …
 * - inc/lexikon.php      IT-Lexikon: Begriffe (Admin), Lexikon-Block, Erklärungen im Text
 * - inc/ausfall.php      Ausfallkosten-Rechner (Block)
 * - inc/phishing.php     Phishing-Test: nachgebaute Mails und SMS, echt oder Falle? (Block)
 * - inc/passwort.php     Passwort-Check mit Passphrasen-Generator (Block), Stil der Werkzeuge
 * - inc/nis2.php         NIS2-Check: Betroffenheit nach NISG 2026 (Block)
 * - inc/mailcheck.php    E-Mail-Sicherheits-Check: SPF, DKIM und DMARC einer Domain (Block, REST)
 * - inc/webcheck.php     Website-Sicherheits-Check: HTTPS, Zertifikat, HSTS, Schutz-Header (Block, REST)
 * - inc/lifecycle.php    Support-Ende-Check: Windows, Server, Office, Exchange, SQL – Termine und Zeitstrahl (Block)
 * - inc/warnungen.php    Aktuelle Sicherheitswarnungen: CERT.at-Feeds stündlich abrufen, einordnen, anzeigen (Block)
 * - inc/backup.php       Backup-Check: 3-2-1-1-0-Regel, vier Ernstfälle, Dauer der Wiederherstellung (Block)
 * - inc/fragebogen.php   Fragebogen mit mitlaufender Auswertung: gemeinsame Ausgabe, Stil und Skript der drei Checks darunter
 * - inc/cyber.php        Cyberversicherungs-Check: typische Fragen der Versicherer, Lücken vor dem Antrag (Block)
 * - inc/m365.php         Microsoft-365-Check: zwölf Einstellungen zum Grundschutz im Selbsttest (Block)
 * - inc/netzwerk.php     Netzwerk- & WLAN-Check: zwölf Fragen zu Router, Firewall, WLAN und Fernzugriff (Block)
 * - inc/profil.php       Sicherheitsprofil: Ergebnisse aller Selbsttests zusammen, nur im Browser (Block)
 * - inc/story.php        Scroll-Story: stehende Grafik, Schritte ziehen vorbei (Block)
 * - inc/logo3d.php       Logo-Szene: ME-IT-Logo als 3D-Partikelwolke beim Scrollen (Block)
 * - inc/logovideo.php    Logo-Video der bisherigen meit.at aus der Mediathek (Block)
 * - inc/werkzeuge.php    Werkzeug-Vitrine: alle Selbsttests als Kacheln mit Live-Vorschau (Block)
 * - inc/szene.php        Szene: animierte Grafik je Leistung, Schritt für Schritt (Block)
 * - inc/ringbild.php     Grafiken im offenen Logo-Ring für den Kopf der Leistungsseiten
 * - inc/leistung.php     Leistungsseiten: Inhalt beim Ausgeben im ME-IT-Stil anordnen
 * - inc/fotos.php        Echte Fotos auf den Karten der Startseite und einzelnen Leistungsseiten
 * - inc/kontakt.php      Kontaktseite: Anruf-Feld, Formular und Kontaktkarte im ME-IT-Stil
 * - inc/geraet.php       Gerät im Detail: zerlegt sich beim Scrollen in seine Bauteile (Block)
 * - inc/anfrage.php      Kontaktformular mit Name, E-Mail und Nachricht (Block, ohne Plugin)
 * - inc/cloudflare.php   Spam-Schutz mit Cloudflare Turnstile, echte Besucher-IP hinter Cloudflare
 * - inc/importer.php     Design → ME-IT Inhalte: alle Seiten und das Menü anlegen
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

define( 'MEIT_VERSION', '2.62.0' );
define( 'MEIT_DIR', get_template_directory() );
define( 'MEIT_URI', get_template_directory_uri() );

require MEIT_DIR . '/inc/options.php';
require MEIT_DIR . '/inc/setup.php';
require MEIT_DIR . '/inc/icons.php';
require MEIT_DIR . '/inc/media.php';
require MEIT_DIR . '/inc/menu.php';
require MEIT_DIR . '/inc/template-tags.php';
require MEIT_DIR . '/inc/typo.php';
require MEIT_DIR . '/inc/meta-boxes.php';
require MEIT_DIR . '/inc/seo.php';
require MEIT_DIR . '/inc/urheber.php';
require MEIT_DIR . '/inc/aioseo.php';
require MEIT_DIR . '/inc/updates.php';
require MEIT_DIR . '/inc/shortcodes.php';
require MEIT_DIR . '/inc/blocks.php';
require MEIT_DIR . '/inc/builder.php';
require MEIT_DIR . '/inc/chat.php';
require MEIT_DIR . '/inc/check.php';
require MEIT_DIR . '/inc/herocheck.php';
require MEIT_DIR . '/inc/erlebnis.php';
require MEIT_DIR . '/inc/area-map.php';
require MEIT_DIR . '/inc/search.php';
require MEIT_DIR . '/inc/blog.php';
require MEIT_DIR . '/inc/baukasten.php';
require MEIT_DIR . '/inc/lexikon.php';
require MEIT_DIR . '/inc/ausfall.php';
require MEIT_DIR . '/inc/phishing.php';
require MEIT_DIR . '/inc/passwort.php';
require MEIT_DIR . '/inc/nis2.php';
require MEIT_DIR . '/inc/mailcheck.php';
require MEIT_DIR . '/inc/webcheck.php';
require MEIT_DIR . '/inc/lifecycle.php';
require MEIT_DIR . '/inc/warnungen.php';
require MEIT_DIR . '/inc/backup.php';
require MEIT_DIR . '/inc/fragebogen.php';
require MEIT_DIR . '/inc/cyber.php';
require MEIT_DIR . '/inc/m365.php';
require MEIT_DIR . '/inc/netzwerk.php';
require MEIT_DIR . '/inc/profil.php';
require MEIT_DIR . '/inc/story.php';
require MEIT_DIR . '/inc/logo3d.php';
require MEIT_DIR . '/inc/logovideo.php';
require MEIT_DIR . '/inc/werkzeuge.php';
require MEIT_DIR . '/inc/szene.php';
require MEIT_DIR . '/inc/ringbild.php';
require MEIT_DIR . '/inc/leistung.php';
require MEIT_DIR . '/inc/fotos.php';
require MEIT_DIR . '/inc/kontakt.php';
require MEIT_DIR . '/inc/geraet.php';
require MEIT_DIR . '/inc/cloudflare.php';
require MEIT_DIR . '/inc/anfrage.php';
require MEIT_DIR . '/inc/jahrescheck.php';
require MEIT_DIR . '/inc/stichtag.php';
require MEIT_DIR . '/inc/schliesstage.php';

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require MEIT_DIR . '/inc/importer.php';
	require MEIT_DIR . '/inc/rechtscheck.php';
	require MEIT_DIR . '/inc/umstellung.php';
}
