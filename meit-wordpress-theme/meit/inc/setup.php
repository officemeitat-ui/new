<?php
/**
 * Theme-Funktionen, Skripte, Schriften und Performance.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'meit', MEIT_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 340,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		// Kein Block-Verzeichnis und keine Remote-Vorlagen: weniger Anfragen an Dritte.
		remove_theme_support( 'core-block-patterns' );

		add_editor_style( array( 'assets/css/content.css', 'assets/css/main.css', 'assets/css/motion.css', 'assets/css/lexikon.css', 'assets/css/tools.css', 'assets/css/editor.css' ) );

		register_nav_menus(
			array(
				'primary' => __( 'Hauptmenü', 'meit' ),
				'footer'  => __( 'Fußzeile: Leistungen', 'meit' ),
				'footer_tools' => __( 'Fußzeile: Selbst testen & Wissen', 'meit' ),
				'legal'   => __( 'Fußzeile: Rechtliches', 'meit' ),
			)
		);

		add_image_size( 'meit-hero', 2000, 1200, true );
		add_image_size( 'meit-card', 900, 600, true );
	}
);

// Seiten bekommen einen Auszug – er dient als Einleitung im Seitenkopf und als Meta-Beschreibung.
add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );
	}
);

/**
 * Version einer Datei für Cache-Busting.
 */
function meit_asset_version( $rel ) {
	$file = MEIT_DIR . '/' . ltrim( $rel, '/' );
	return file_exists( $file ) ? MEIT_VERSION . '.' . filemtime( $file ) : MEIT_VERSION;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'meit-content', MEIT_URI . '/assets/css/content.css', array(), meit_asset_version( 'assets/css/content.css' ) );
		wp_enqueue_style( 'meit-main', MEIT_URI . '/assets/css/main.css', array( 'meit-content' ), meit_asset_version( 'assets/css/main.css' ) );
		wp_enqueue_style( 'meit-motion', MEIT_URI . '/assets/css/motion.css', array( 'meit-main' ), meit_asset_version( 'assets/css/motion.css' ) );
		if ( meit_is_light() ) {
			wp_enqueue_style( 'meit-light', MEIT_URI . '/assets/css/light.css', array( 'meit-main' ), meit_asset_version( 'assets/css/light.css' ) );
		}

		wp_enqueue_script(
			'meit-main',
			MEIT_URI . '/assets/js/main.js',
			array(),
			meit_asset_version( 'assets/js/main.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script( 'meit-main', 'meitHours', meit_open_config() );

		// Motion 2.0: weiches Scrollen, Cursor, Wort-Masken, Laufschrift, Horizontal-Scroll …
		wp_enqueue_script(
			'meit-motion',
			MEIT_URI . '/assets/js/motion.js',
			array( 'meit-main' ),
			meit_asset_version( 'assets/js/motion.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'meit-motion',
			'meitMotion',
			array(
				'smooth' => (bool) meit_opt( 'smooth_scroll' ),
				'cursor' => (bool) meit_opt( 'cursor' ),
				'decode' => (bool) meit_opt( 'decode' ),
				'lenis'  => MEIT_URI . '/assets/js/vendor/lenis.min.js?ver=1.3.27',
			)
		);

		// Keine Kommentare auf der Firmenwebsite: Skript nur laden, wenn wirklich gebraucht.
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		// Classic-Theme-Styles werden durch theme.json nicht gebraucht.
		wp_dequeue_style( 'classic-theme-styles' );
	},
	20
);

/**
 * Früh im <head>: JS-Erkennung (für Einblend-Effekte ohne Flackern), Schriften vorladen.
 */
add_action(
	'wp_head',
	function () {
		// "fx" = Effekte aktiv. Ohne JavaScript, bei „Bewegung reduzieren“ oder wenn Besucher
		// die Animationen im Fußbereich ausgeschaltet haben (localStorage meitFx), bleibt alles ruhig.
		$fx    = meit_opt( 'effects' ) ? 'true' : 'false';
		$intro = ( meit_opt( 'effects' ) && meit_opt( 'intro' ) ) ? 'true' : 'false';
		// Intro nur beim ersten Seitenaufruf einer Sitzung (sessionStorage) und nur mit Effekten.
		echo "<script>(function(e){e.classList.add('js');var o=0;try{o=localStorage.getItem('meitFx')==='off'}catch(x){}if(o){e.classList.add('fx-off')}if(" . $fx . "&&!o&&!(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)){e.classList.add('fx');if(" . $intro . "){try{if(!sessionStorage.getItem('meitIntro')){sessionStorage.setItem('meitIntro','1');e.classList.add('intro')}}catch(x){}}}})(document.documentElement);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		$fonts = array( 'inter-var-latin.woff2', 'space-grotesk-var-latin.woff2' );
		foreach ( $fonts as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( MEIT_URI . '/assets/fonts/' . $font )
			);
		}
		echo '<meta name="theme-color" content="' . ( meit_is_light() ? '#ffffff' : '#0a1220' ) . '">' . "\n";
	},
	1
);

/**
 * Aufräumen: weniger Requests, weniger verratene Versionsnummern.
 */
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );

		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	}
);
add_filter( 'the_generator', '__return_empty_string' );

// XML-RPC wird für diese Website nicht gebraucht (häufiges Angriffsziel).
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);

// Benutzernamen nicht über ?author=1 auflisten lassen.
add_action(
	'template_redirect',
	function () {
		if ( ! is_admin() && isset( $_GET['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

/**
 * Schnelleres Navigieren: Seiten beim Überfahren der Links vorab rendern (WordPress ≥ 6.8).
 */
add_filter(
	'wp_speculation_rules_configuration',
	function ( $config ) {
		if ( is_array( $config ) ) {
			$config['mode']      = 'prerender';
			$config['eagerness'] = 'moderate';
		}
		return $config;
	}
);

/**
 * Body-Klassen für Seitenkopf-Varianten.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( meit_is_light() ) {
			$classes[] = 'meit-light';
		}
		if ( is_singular() ) {
			$style     = meit_hero_style( get_queried_object_id() );
			$classes[] = 'hero-' . sanitize_html_class( $style );
			if ( in_array( $style, array( 'default', 'home', 'security' ), true ) ) {
				$classes[] = 'has-dark-hero';
			}
		} elseif ( ! is_search() ) {
			$classes[] = 'has-dark-hero';
		}
		return $classes;
	}
);

/**
 * Bilder im Inhalt: asynchron dekodieren (Lazy Loading setzt WordPress selbst).
 */
add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr ) {
		if ( empty( $attr['decoding'] ) ) {
			$attr['decoding'] = 'async';
		}
		return $attr;
	}
);

/**
 * Archiv-Titel ohne „Kategorie:“-Präfix.
 */
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/**
 * Auszugslänge.
 */
add_filter(
	'excerpt_length',
	function () {
		return 28;
	}
);
add_filter(
	'excerpt_more',
	function () {
		return ' …';
	}
);

/**
 * Druckansicht: eigene Datei mit media="print" – blockiert die Bildschirmansicht nicht und kommt
 * als letzte, damit sie alle anderen Stile (auch Chat, Lexikon, Tools) überschreibt.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'meit-print', MEIT_URI . '/assets/css/print.css', array( 'meit-main' ), meit_asset_version( 'assets/css/print.css' ), 'print' );
	},
	99
);

/**
 * motion.css nicht blockierend laden: Der sichtbare Seitenkopf steckt in main.css,
 * die Effekte weiter unten brauchen ihre Stile erst beim Scrollen. Ohne JavaScript
 * lädt der Browser die Datei normal (noscript).
 */
add_filter(
	'style_loader_tag',
	function ( $tag, $handle ) {
		if ( 'meit-motion' !== $handle || is_admin() ) {
			return $tag;
		}
		$async = str_replace( " media='all'", " media='print' onload=\"this.media='all'\"", $tag );
		return $async . '<noscript>' . trim( $tag ) . '</noscript>' . "\n";
	},
	10,
	2
);
