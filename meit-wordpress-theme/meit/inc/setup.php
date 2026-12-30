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

		add_editor_style( array( 'assets/css/content.css', 'assets/css/main.css', 'assets/css/motion.css', 'assets/css/lexikon.css', 'assets/css/tools.css', 'assets/css/warnungen.css', 'assets/css/editor.css' ) );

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

/**
 * Verkleinerte Fassung einer Theme-Datei (assets/dist/, entsteht beim ZIP-Bau mit build-assets.mjs).
 *
 * Gibt es zur Quelle (z. B. 'assets/css/main.css') eine verkleinerte Datei, lädt das Frontend diese.
 * Bedingungen: Die Quellen haben noch genau die Größe, aus der die Datei gebaut wurde – wer eine
 * Quelle direkt am Server ändert, sieht die Änderung also sofort –, kein Admin-Bereich, SCRIPT_DEBUG
 * aus. Ganz abschalten: add_filter( 'meit_use_dist', '__return_false' ).
 * Stylesheets mit dunkler Ergänzung (assets/css/dark/) gibt es als eine gemeinsame Datei; die nimmt
 * die Website, solange die dunkle Ansicht eingeschaltet ist (Variante 'dark').
 *
 * @param string $rel Pfad relativ zum Theme-Ordner.
 * @return array|null array( 'file', 'hash', 'parts', 'variant' ) oder null für „lesbare Quelle laden“.
 */
function meit_dist_use( $rel ) {
	static $manifest = null;
	static $memo     = array();
	if ( array_key_exists( $rel, $memo ) ) {
		return $memo[ $rel ];
	}
	$memo[ $rel ] = null;
	if ( is_admin() || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! apply_filters( 'meit_use_dist', true ) ) {
		return null;
	}
	if ( null === $manifest ) {
		$file     = MEIT_DIR . '/assets/dist/manifest.php';
		$manifest = is_readable( $file ) ? (array) include $file : array();
	}
	if ( empty( $manifest[ $rel ]['min'] ) ) {
		return null;
	}
	$variant = ( isset( $manifest[ $rel ]['dark'] ) && 'off' !== meit_scheme_mode() ) ? 'dark' : 'min';
	$entry   = $manifest[ $rel ][ $variant ];
	foreach ( (array) $entry['parts'] as $part => $bytes ) {
		$path = MEIT_DIR . '/' . $part;
		if ( ! is_readable( $path ) || filesize( $path ) !== (int) $bytes ) {
			return null;
		}
	}
	if ( ! is_readable( MEIT_DIR . '/' . $entry['file'] ) ) {
		return null;
	}
	$entry['variant'] = $variant;
	$memo[ $rel ]     = $entry;
	return $entry;
}

/**
 * Adresse einer Theme-Datei auf die verkleinerte Fassung umstellen (Stylesheets und Skripte).
 *
 * @param string $src Adresse, wie WordPress sie ausgeben würde.
 * @return string
 */
function meit_dist_src( $src ) {
	$base = MEIT_URI . '/';
	if ( ! is_string( $src ) || 0 !== strpos( $src, $base . 'assets/' ) ) {
		return $src;
	}
	$parts = explode( '?', substr( $src, strlen( $base ) ), 2 );
	$use   = meit_dist_use( $parts[0] );
	if ( ! $use ) {
		return $src;
	}
	return add_query_arg( 'ver', MEIT_VERSION . '.' . $use['hash'], $base . $use['file'] );
}
add_filter( 'style_loader_src', 'meit_dist_src', 20 );
add_filter( 'script_loader_src', 'meit_dist_src', 20 );

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'meit-content', MEIT_URI . '/assets/css/content.css', array(), meit_asset_version( 'assets/css/content.css' ) );
		wp_enqueue_style( 'meit-main', MEIT_URI . '/assets/css/main.css', array( 'meit-content' ), meit_asset_version( 'assets/css/main.css' ) );
		wp_enqueue_style( 'meit-motion', MEIT_URI . '/assets/css/motion.css', array( 'meit-main' ), meit_asset_version( 'assets/css/motion.css' ) );
		// Heller Stil, oder Besucher dürfen umschalten (dann braucht es beide Stile).
		if ( meit_is_light() || 'off' !== meit_scheme_mode() ) {
			wp_enqueue_style( 'meit-light', MEIT_URI . '/assets/css/light.css', array( 'meit-main' ), meit_asset_version( 'assets/css/light.css' ) );
			// ME-IT-Farben kräftig (seit 2.40): Türkis und Orange wie die bisherige meit.at.
			if ( meit_brand_strong() ) {
				wp_enqueue_style( 'meit-brand', MEIT_URI . '/assets/css/brand.css', array( 'meit-light' ), meit_asset_version( 'assets/css/brand.css' ) );
			}
		}
		// Optik „Natürlich“ (seit 2.41): ruhigere Schrift und Formen, nach allen Farbstilen geladen.
		if ( meit_look_natural() ) {
			$deps = array( 'meit-motion' );
			if ( wp_style_is( 'meit-light', 'enqueued' ) ) {
				$deps[] = 'meit-light';
			}
			if ( wp_style_is( 'meit-brand', 'enqueued' ) ) {
				$deps[] = 'meit-brand';
			}
			wp_enqueue_style( 'meit-natur', MEIT_URI . '/assets/css/natur.css', $deps, meit_asset_version( 'assets/css/natur.css' ) );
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
 * Startbild (Logo aus Teilchen, Ladebalken) auf dieser Seite ausgeben? Nur auf der Startseite.
 *
 * @return bool
 */
function meit_intro_aktiv() {
	return is_front_page() && meit_opt( 'effects' ) && meit_opt( 'intro' );
}

/**
 * Eigenes Logo aus dem Customizer: für die dunkle Ansicht das Negativ daneben ausgeben („-IT“ und Slogan hell).
 * Nur wenn die Datei das ME-IT-Logo ist – ein anderes Logo bleibt unverändert.
 */
add_filter(
	'get_custom_logo',
	function ( $html ) {
		if ( ! $html || 'off' === meit_scheme_mode() || ! preg_match( '/src="[^"]*me-it[^"\/]*"/i', $html ) ) {
			return $html;
		}
		$base = MEIT_URI . '/assets/img/me-it-logo-dunkel';
		$img  = sprintf(
			'<img class="custom-logo site-logo__img--dark" src="%1$s-400.png" srcset="%1$s-400.png 400w, %1$s-800.png 800w" sizes="100px" width="400" height="293" alt="%2$s" loading="lazy" decoding="async">',
			esc_url( $base ),
			esc_attr( meit_opt( 'company' ) )
		);
		return str_replace( array( 'custom-logo-link', '</a>' ), array( 'custom-logo-link hat-nachtlogo', $img . '</a>' ), $html );
	}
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
		$intro = meit_intro_aktiv() ? wp_json_encode( meit_dist_src( MEIT_URI . '/assets/js/start.js?ver=' . meit_asset_version( 'assets/js/start.js' ) ) ) : 'false';
		// Solange das Startbild steht, wartet das Cookie-Banner: Es öffnet sich als gesperrtes Fenster (showModal) über
		// allem und würde das Startbild verdecken und blockieren. Der Aufruf wird gemerkt und nachgeholt, sobald das
		// Startbild weg ist, spätestens nach 12 Sekunden. Bis zur Entscheidung bleibt alles Zustimmungspflichtige blockiert.
		$warten = "var D=window.HTMLDialogElement&&HTMLDialogElement.prototype,M=D&&D.showModal;if(M&&window.MutationObserver){var q=[],f=function(){if(M){D.showModal=M;M=0;b.disconnect();q.forEach(function(d){if(d.isConnected&&!d.open){d.showModal()}})}},b=new MutationObserver(function(){if(!e.classList.contains('intro')){f()}});D.showModal=function(){if(q.indexOf(this)<0){q.push(this)}};b.observe(e,{attributes:true,attributeFilter:['class']});setTimeout(f,12000)}";
		// Startbild nur, wenn die Startseite der erste Seitenaufruf einer Sitzung ist (sessionStorage), und nur mit Effekten.
		// Wer über Google auf einer Unterseite landet, sieht es nie. Das Skript dazu lädt nur in diesem Fall.
		echo "<script>(function(e){e.classList.add('js');var o=0;try{o=localStorage.getItem('meitFx')==='off'}catch(x){}if(o){e.classList.add('fx-off')}if(" . $fx . "&&!o&&!(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)){e.classList.add('fx');var u=" . $intro . ";try{if(!sessionStorage.getItem('meitIntro')){sessionStorage.setItem('meitIntro','1');if(u&&!location.hash&&!(navigator.connection&&navigator.connection.saveData)){e.classList.add('intro');" . $warten . "var s=document.createElement('script');s.async=true;s.onerror=function(){e.classList.remove('intro')};s.src=u;document.head.appendChild(s)}}}catch(x){}}})(document.documentElement);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		// Hell/Dunkel nach Wahl des Besuchers (localStorage meitScheme) bzw. nach Uhrzeit („Tag und Nacht“)
		// oder Geräte-Einstellung. Hier nur merken; die Klasse am <body> setzt das Skript direkt nach <body> (kein Aufblitzen).
		if ( 'off' !== meit_scheme_mode() ) {
			$auto = '';
			if ( 'auto' === meit_scheme_mode() ) {
				$auto = "if(window.matchMedia){s=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}";
			} elseif ( 'time' === meit_scheme_mode() ) {
				list( $from, $to ) = meit_dark_hours();
				// Uhr des Besuchers statt Server: stimmt auch mit Seiten-Cache. Gleiche Rechnung wie in main.js.
				$auto = 'var u=new Date().getHours(),a=' . $from . ',b=' . $to . ";s=(a>b?u>=a||u<b:u>=a&&u<b)?'dark':'light'";
			}
			$base = meit_is_light() ? 'null' : "'dark'"; // Farbstil „Dunkel“: ohne eigene Wahl gleich die echte dunkle Ansicht.
			echo "<script>(function(h){var s=null;try{s=localStorage.getItem('meitScheme')}catch(x){}if(s!=='dark'&&s!=='light'){s=" . $base . ";" . $auto . "}if(s){h.setAttribute('data-scheme',s)}})(document.documentElement);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		// Weicher Seitenwechsel (View Transitions zwischen Seiten): Die neue Seite öffnet sich kreisförmig
		// vom Klickpunkt aus, der Seitenkopf bleibt stehen. Nur mit Effekten und ohne „Bewegung reduzieren“;
		// Browser ohne Unterstützung wechseln die Seite wie gewohnt. Den alten Zustand bereitet main.js vor.
		if ( meit_opt( 'effects' ) ) {
			echo "<style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>\n";
			echo "<script>addEventListener('pagereveal',function(v){var t=v.viewTransition,h=document.documentElement;if(!t){return}if(!h.classList.contains('fx')){t.skipTransition();return}var p=null;try{p=JSON.parse(sessionStorage.getItem('meitVt'));sessionStorage.removeItem('meitVt')}catch(x){}if(p&&Date.now()-p.t<10000){h.style.setProperty('--vt-x',p.x+'%');h.style.setProperty('--vt-y',p.y+'%')}var a=window.navigation&&navigation.activation;if(a&&a.navigationType==='traverse'){h.classList.add('vt-back')}var hd=document.querySelector('[data-header]');if(hd){hd.style.viewTransitionName='meit-header'}var e=function(){h.classList.remove('vt-back');h.style.removeProperty('--vt-x');h.style.removeProperty('--vt-y');if(hd){hd.style.viewTransitionName=''}};t.finished.then(e,e)});</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$fonts = array( 'inter-var-latin.woff2', meit_look_natural() ? 'libre-franklin-var-latin.woff2' : 'space-grotesk-var-latin.woff2' );
		foreach ( $fonts as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( MEIT_URI . '/assets/fonts/' . $font )
			);
		}
		echo '<meta name="theme-color" content="' . ( meit_is_light() ? '#ffffff' : '#17252a' ) . '">' . "\n";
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

// Benutzernamen nicht über ?author=1 auflisten lassen. Priorität 1: vor der Weiterleitung von WordPress
// auf /author/<name>/ (redirect_canonical), die den Namen sonst verrät.
add_action(
	'template_redirect',
	function () {
		if ( ! is_admin() && isset( $_GET['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

// Auch die Schnittstelle zeigt Fremden keine Benutzer. Angemeldete (Block-Editor) sehen sie weiter.
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Feed und Einbettung (oEmbed) nennen den Inhaber statt des Benutzernamens, wie die Artikel selbst.
add_filter(
	'the_author',
	function ( $name ) {
		return is_feed() && meit_opt( 'founder' ) ? meit_opt( 'founder' ) : $name;
	}
);
add_filter(
	'oembed_response_data',
	function ( $data ) {
		if ( meit_opt( 'founder' ) ) {
			$data['author_name'] = meit_opt( 'founder' );
			$data['author_url']  = home_url( '/' );
		}
		return $data;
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
 * Dunkle Ansicht: Hinter jedes Stylesheet des Themes kommt direkt seine dunkle Ergänzung
 * (assets/css/dark/<datei>.css, erzeugt mit qa-werkzeuge/dark_css.py). So bleibt die Rangfolge
 * der Regeln wie im Original. Die Regeln greifen nur mit <html data-scheme="dark">.
 * In der verkleinerten Auslieferung (assets/dist/) steckt die Ergänzung schon in derselben Datei.
 */
add_filter(
	'style_loader_tag',
	function ( $tag, $handle ) {
		$map = array(
			'meit-content'   => array( 'content' ),
			'meit-main'      => array( 'main', 'basis' ), // Grundregeln (Seitengrund …) sofort, nicht verzögert.
			'meit-motion'    => array( 'motion' ),
			'meit-tools'     => array( 'tools' ),
			'meit-werkzeuge' => array( 'werkzeuge' ),
			'meit-szene'     => array( 'szene' ),
			'meit-story'     => array( 'story' ),
			'meit-cyber'     => array( 'cyber' ),
			'meit-lexikon'   => array( 'lexikon' ),
			'meit-profil'    => array( 'profil' ),
			'meit-anfrage'   => array( 'anfrage' ),
			'meit-chat'      => array( 'chat' ),
			'meit-logo3d'    => array( 'logo3d' ),
			'meit-erlebnis'  => array( 'erlebnis' ),
			'meit-warnungen' => array( 'warnungen' ),
		);
		if ( is_admin() || ! isset( $map[ $handle ] ) || 'off' === meit_scheme_mode() ) {
			return $tag;
		}
		// Verkleinerte Fassung mit eingebauter dunkler Ergänzung: keine zweite Datei nötig.
		$registered = wp_styles()->query( $handle, 'registered' );
		if ( $registered && is_string( $registered->src ) ) {
			$use = meit_dist_use( ltrim( str_replace( MEIT_URI, '', $registered->src ), '/' ) );
			if ( $use && 'dark' === $use['variant'] ) {
				return $tag;
			}
		}
		foreach ( $map[ $handle ] as $name ) {
			$rel = 'assets/css/dark/' . $name . '.css';
			if ( ! is_readable( MEIT_DIR . '/' . $rel ) ) {
				continue;
			}
			$tag .= sprintf(
				"<link rel='stylesheet' id='meit-dark-%1\$s-css' href='%2\$s' media='all' />\n",
				esc_attr( $name ),
				esc_url( add_query_arg( 'ver', meit_asset_version( $rel ), MEIT_URI . '/' . $rel ) )
			);
		}
		return $tag;
	},
	10,
	2
);

// Direkt nach <body>: gewählten Farbstil anwenden, bevor etwas gezeichnet wird.
add_action(
	'wp_body_open',
	function () {
		if ( 'off' === meit_scheme_mode() ) {
			return;
		}
		echo "<script>(function(h,b){var s=h.getAttribute('data-scheme');if(!s){return}b.classList.toggle('meit-light',s==='light');var m=document.querySelector('meta[name=\"theme-color\"]');if(m){m.setAttribute('content',s==='dark'?'#17252a':'#ffffff')}})(document.documentElement,document.body);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	1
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
		if ( meit_brand_strong() ) {
			$classes[] = 'meit-brand';
		}
		if ( meit_look_natural() ) {
			$classes[] = 'meit-natur';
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
		// Die Ersatz-Kopie trägt keine id: Sonst stünde dieselbe id zweimal im Dokument.
		$plain = preg_replace( '/\sid=([\'"])[^\'"]*\1/', '', trim( $tag ) );
		return $async . '<noscript>' . $plain . '</noscript>' . "\n";
	},
	10,
	2
);

/**
 * Skripte, die das erste Bild nicht brauchen (Suche, Chat, Erklär-Kästchen), erst nach dem
 * Seitenaufbau laden. main.js lädt sie nach dem „load“-Ereignis in Ruhephasen nach – oder sofort,
 * sobald jemand die Seite bedient. Ein früher Klick auf Chat oder Suche wird danach nachgeholt.
 *
 * @param string $handle Skript-Handle.
 */
function meit_script_late( $handle ) {
	wp_script_add_data( $handle, 'meit_late', true );
}

add_filter(
	'script_loader_tag',
	function ( $tag, $handle, $src ) {
		if ( is_admin() || ! wp_scripts()->get_data( $handle, 'meit_late' ) ) {
			return $tag;
		}
		$id = preg_quote( $handle, '/' );
		return (string) preg_replace(
			'/<script\b[^>]*\bid=([\'"])' . $id . '-js\1[^>]*><\/script>/',
			'<script type="text/plain" data-meit-late="' . esc_url( $src ) . '" id="' . esc_attr( $handle ) . '-js"></script>',
			$tag,
			1
		);
	},
	10,
	3
);

/**
 * Hinweis im Admin, solange Plugins der bisherigen Website aktiv sind, die das Theme ersetzt.
 * Wichtig vor allem bei Chaty: sonst erscheinen zwei schwebende Kontakt-Knöpfe.
 * Erscheint nur auf Dashboard, Plugins, Design und „ME-IT Inhalte“.
 */
function meit_legacy_plugin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && ! in_array( $screen->id, array( 'dashboard', 'plugins', 'themes', 'appearance_page_meit-import' ), true ) ) {
		return;
	}
	$replaced = array(
		'chaty/'                       => __( 'Chaty – der Kontakt-Knopf ist jetzt im Theme, sonst erscheinen zwei Knöpfe', 'meit' ),
		'colibri-page-builder'         => __( 'Colibri Page Builder – die Seiten bestehen jetzt aus Blöcken des Theme-Baukastens', 'meit' ),
		'contact-form-7/'              => __( 'Contact Form 7 – das Kontaktformular ist jetzt im Theme', 'meit' ),
	);
	if ( 'cf7' === meit_opt( 'form_engine' ) ) {
		unset( $replaced['contact-form-7/'] ); // bewusst als Kontaktformular gewählt
	}
	$found = array();
	foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
		foreach ( $replaced as $prefix => $label ) {
			if ( 0 === strpos( (string) $plugin, $prefix ) ) {
				$found[ $prefix ] = $label;
			}
		}
	}
	if ( ! $found ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'ME-IT Theme:', 'meit' ) . '</strong> '
		. esc_html__( 'Diese Plugins der bisherigen Website werden nicht mehr gebraucht und können unter „Plugins“ deaktiviert werden:', 'meit' )
		. '</p><ul style="list-style:disc;margin-left:1.5em">';
	foreach ( $found as $label ) {
		echo '<li>' . esc_html( $label ) . '</li>';
	}
	echo '</ul><p>' . esc_html__( 'Real Cookie Banner, All in One SEO und das Barrierefreiheits-Plugin können aktiv bleiben – sie arbeiten mit dem Theme zusammen.', 'meit' ) . '</p></div>';
}
add_action( 'admin_notices', 'meit_legacy_plugin_notice' );

/**
 * Anmeldeseite (wp-login.php): Original-Logo von ME-IT statt des WordPress-Logos,
 * der Klick darauf führt zur eigenen Startseite.
 */
function meit_login_logo() {
	printf(
		'<style>#login h1 a,.login h1 a{background-image:url(%s);background-size:contain;background-position:center;background-repeat:no-repeat;width:240px;height:176px;margin-bottom:12px}</style>',
		esc_url( meit_logo_url() )
	);
}
add_action( 'login_enqueue_scripts', 'meit_login_logo' );
add_filter(
	'login_headerurl',
	function () {
		return home_url( '/' );
	}
);
add_filter(
	'login_headertext',
	function () {
		return get_bloginfo( 'name' );
	}
);

/**
 * Browser-Symbol, solange in WordPress kein eigenes Website-Icon gesetzt ist:
 * das Original-Logo auf weißem Quadrat. Ein Website-Icon (Customizer → Website-Informationen) hat Vorrang.
 */
function meit_fallback_site_icon() {
	if ( has_site_icon() ) {
		return;
	}
	$base = MEIT_URI . '/assets/img/icon';
	printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( $base . '-32.png' ) );
	printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( $base . '-192.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . '-180.png' ) );
}
add_action( 'wp_head', 'meit_fallback_site_icon', 99 );
add_action( 'login_head', 'meit_fallback_site_icon' );
add_action( 'admin_head', 'meit_fallback_site_icon' );

// /favicon.ico: Ohne eigenes Website-Icon würde WordPress hier sein eigenes „W“-Logo ausliefern.
add_action(
	'do_faviconico',
	function () {
		if ( ! has_site_icon() ) {
			wp_safe_redirect( MEIT_URI . '/assets/img/icon-32.png' );
			exit;
		}
	}
);

/**
 * Nicht gefundene Dateien schlank beantworten.
 *
 * Fehlt ein Bild, ein Skript oder sucht ein Bot nach „irgendwas.php“, liefert WordPress sonst jedes Mal
 * die komplette 404-Seite aus. Hier genügt eine Zeile Text – das spart Rechenzeit und Bandbreite.
 * Seiten ohne Dateiendung (Tippfehler, alte Links) bekommen weiterhin die gestaltete 404-Seite.
 * Abschalten: add_filter( 'meit_lean_404_extensions', '__return_empty_array' );
 */
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$file = strtolower( basename( $path ) );

		// iPhones und iPads fragen diese Adressen von sich aus ab – auch ohne Verweis im Seitenkopf.
		if ( preg_match( '/^apple-touch-icon(-\d+x\d+)?(-precomposed)?\.png$/', $file ) ) {
			$icon = has_site_icon() ? get_site_icon_url( 180 ) : MEIT_URI . '/assets/img/icon-180.png';
			if ( $icon ) {
				wp_safe_redirect( $icon );
				exit;
			}
		}

		$exts = (array) apply_filters(
			'meit_lean_404_extensions',
			array( 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'css', 'js', 'map', 'json', 'xml', 'txt', 'woff', 'woff2', 'ttf', 'eot', 'otf', 'mp4', 'webm', 'mp3', 'php', 'asp', 'aspx', 'jsp', 'cgi', 'env', 'sql', 'bak', 'ini', 'log', 'yml', 'yaml', 'gz', 'tar', 'rar', '7z', 'old', 'swp' )
		);
		$ext  = strtolower( (string) pathinfo( $file, PATHINFO_EXTENSION ) );
		if ( '' === $ext || ! in_array( $ext, $exts, true ) ) {
			return;
		}
		status_header( 404 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo '404 – Datei nicht gefunden';
		exit;
	},
	999
);
