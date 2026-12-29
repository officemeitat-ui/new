<?php
/**
 * SEO: Meta-Tags (nur ohne SEO-Plugin) und strukturierte Daten (JSON-LD).
 *
 * - Ist All in One SEO, Yoast, Rank Math, SEOPress oder The SEO Framework aktiv,
 *   überlässt das Theme Titel, Beschreibung, Open Graph und Brotkrumen-Schema dem Plugin.
 * - LocalBusiness, Service und FAQPage ergänzt das Theme immer (abschaltbar im Customizer),
 *   denn diese Daten kennt nur das Theme (Firmendaten, Leistung je Seite, FAQ-Blöcke).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ist ein SEO-Plugin aktiv?
 *
 * @return bool
 */
function meit_seo_plugin_active() {
	$active = defined( 'AIOSEO_VERSION' )
		|| defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' );
	return (bool) apply_filters( 'meit_seo_plugin_active', $active );
}

/**
 * Soll das Theme Meta-Tags ausgeben?
 *
 * @return bool
 */
function meit_seo_fallback_enabled() {
	return meit_opt( 'seo_fallback' ) && ! meit_seo_plugin_active();
}

/**
 * Meta-Beschreibung der aktuellen Seite.
 *
 * @return string
 */
function meit_meta_description() {
	$desc = '';
	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$desc = (string) get_post_meta( $id, '_meit_meta_desc', true );
		// Passwortgeschützt: nichts aus Auszug oder Inhalt ableiten – das stünde sonst offen im Quelltext.
		$open = '' === (string) get_post_field( 'post_password', $id );
		if ( ! $desc && $open && has_excerpt( $id ) ) {
			$desc = get_the_excerpt( $id );
		}
		if ( ! $desc && $open ) {
			$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( meit_stichtag_content( get_post_field( 'post_content', $id ), true ) ) ), 30, '…' );
		}
	} elseif ( is_home() && ! is_front_page() && get_option( 'page_for_posts' ) ) {
		$id   = (int) get_option( 'page_for_posts' );
		$desc = (string) get_post_meta( $id, '_meit_meta_desc', true );
		if ( ! $desc && has_excerpt( $id ) ) {
			$desc = get_the_excerpt( $id );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = wp_strip_all_tags( term_description() );
		if ( ! $desc && is_category() ) {
			/* translators: %s: Thema */
			$desc = sprintf( __( 'Ratgeber-Artikel von ME-IT zum Thema %s: verständliche Praxistipps für Betriebe, Ordinationen und Privatkunden in Salzburg.', 'meit' ), single_cat_title( '', false ) );
		}
	}
	if ( ! $desc ) {
		$desc = get_bloginfo( 'description' );
	}
	$desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) );
	return meit_shorten_description( $desc );
}

/**
 * Kürzt eine Beschreibung lesbar auf höchstens $max Zeichen – nie mitten im Wort.
 *
 * Bevorzugt ein Satzende (dann ohne Auslassungszeichen), sonst die letzte Wortgrenze.
 * Google zeigt in den Suchergebnissen etwa 155–160 Zeichen.
 *
 * @param string $text Text ohne HTML.
 * @param int    $max  Höchstlänge.
 * @return string
 */
function meit_shorten_description( $text, $max = 158 ) {
	if ( ! function_exists( 'mb_strlen' ) || mb_strlen( $text ) <= $max ) {
		return $text;
	}
	// Ein Zeichen mehr, damit erkennbar ist, ob der Schnitt genau auf eine Wortgrenze fällt.
	$cut = mb_substr( $text, 0, $max + 1 );
	if ( preg_match( '/^(.{100,}\p{Ll}{2}[.!?])\s/us', $cut, $m ) ) {
		return $m[1];
	}
	$cut = preg_replace( '/\s+\S*$/u', '', $cut );
	return rtrim( $cut, " ,.;:-–—/(" ) . ' …';
}

/**
 * Vorschaubild für Social Media.
 *
 * @return string URL.
 */
function meit_og_image() {
	if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id( get_queried_object_id() ), 'meit-hero' );
		if ( $src ) {
			return $src[0];
		}
	}
	$custom = meit_opt( 'og_image' );
	return $custom ? $custom : MEIT_URI . '/assets/img/og-default.jpg';
}

/**
 * Logo-URL für strukturierte Daten.
 *
 * @return string
 */
function meit_logo_url() {
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$src = wp_get_attachment_image_src( $logo_id, 'full' );
		if ( $src ) {
			return $src[0];
		}
	}
	return MEIT_URI . '/assets/img/me-it-logo.png';
}

// SEO-Titel aus dem Seitenfeld.
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$blog = ( is_home() && ! is_front_page() ) ? (int) get_option( 'page_for_posts' ) : 0;
		if ( ! meit_seo_fallback_enabled() || ( ! is_singular() && ! $blog ) || is_paged() ) {
			return $title;
		}
		$custom = (string) get_post_meta( $blog ? $blog : get_queried_object_id(), '_meit_seo_title', true );
		return $custom ? wp_strip_all_tags( $custom ) : $title;
	},
	20
);

// Suche und 404: deutscher Titel, auch wenn WordPress selbst in einer anderen Sprache läuft.
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_search() ) {
			$query = trim( (string) get_search_query( false ) );
			/* translators: %s: Suchbegriff */
			$parts['title'] = '' !== $query ? sprintf( __( 'Suche: „%s“', 'meit' ), $query ) : __( 'Suche', 'meit' );
		} elseif ( is_404() ) {
			$parts['title'] = __( 'Seite nicht gefunden', 'meit' );
		}
		return $parts;
	}
);

add_filter(
	'document_title_separator',
	function () {
		return '|';
	}
);

// Suche, 404 und Datumsarchive nicht indexieren. Datumsarchive (/2026/, /2026/12/) wiederholen nur,
// was im Ratgeber und in den Themen schon steht – in den Suchergebnissen sollen die Artikel selbst stehen.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( meit_seo_fallback_enabled() && ( is_search() || is_404() || is_date() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

// Anhang-Seiten (eine eigene Seite je hochgeladenem Bild) sind leere Hüllen: weiter zum Beitrag, in dem
// das Bild steckt, sonst direkt zur Datei. Neue WordPress-Installationen tun das von sich aus, ältere nicht.
add_action(
	'template_redirect',
	function () {
		if ( ! is_attachment() || ! meit_seo_fallback_enabled() ) {
			return;
		}
		$att    = get_queried_object();
		$parent = $att instanceof WP_Post && $att->post_parent ? get_post( $att->post_parent ) : null;
		$target = '';
		if ( $parent && 'publish' === $parent->post_status && is_post_type_viewable( $parent->post_type ) ) {
			$target = get_permalink( $parent );
		} elseif ( $att instanceof WP_Post ) {
			$target = wp_get_attachment_url( $att->ID );
		}
		if ( $target ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
);

// Passwortgeschützte Seiten und Artikel zeigen Fremden nur das Passwortfeld: nicht in Suchmaschinen
// und nicht in der XML-Sitemap von WordPress.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( meit_seo_fallback_enabled() && is_singular() && '' !== (string) get_post_field( 'post_password', get_queried_object_id() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args ) {
		$args['has_password'] = false;
		return $args;
	}
);

// Keine Benutzernamen in der XML-Sitemap von WordPress.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

// Sprache: Deutsch (Österreich) – präziser für lokale Suche in Salzburg. Gilt auch, wenn WordPress
// selbst auf Englisch steht: Die Inhalte sind deutsch, Screenreader sollen sie deutsch vorlesen.
add_filter(
	'language_attributes',
	function ( $output ) {
		if ( meit_opt( 'lang_at' ) ) {
			$output = preg_replace( '/lang="[a-z]{2,3}(-[A-Za-z]{2,4})?"/', 'lang="de-AT"', $output );
		}
		return $output;
	}
);

/**
 * Adresse der aktuellen Seite ohne Zusätze wie ?utm_source= oder ?fbclid= – für canonical und og:url.
 *
 * @return string
 */
function meit_current_url() {
	global $wp, $wp_rewrite;
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return (string) get_permalink();
	}
	$url = '';
	if ( is_search() ) {
		$url = get_search_link();
	} elseif ( is_home() ) {
		$url = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_day() ) {
		$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
	} elseif ( is_month() ) {
		$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
	} elseif ( is_year() ) {
		$url = get_year_link( get_query_var( 'year' ) );
	}
	if ( ! $url || is_wp_error( $url ) ) {
		return home_url( '' !== (string) $wp->request ? user_trailingslashit( $wp->request ) : '/' );
	}
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 ) {
		$url = $wp_rewrite->using_permalinks() ? trailingslashit( $url ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $paged, 'paged' ) : add_query_arg( 'paged', $paged, $url );
	}
	return $url;
}

// Meta-Beschreibung, Open Graph, Twitter.
add_action(
	'wp_head',
	function () {
		if ( ! meit_seo_fallback_enabled() ) {
			return;
		}
		$desc  = meit_meta_description();
		$title = wp_get_document_title();
		$url   = meit_current_url();
		$locale = meit_opt( 'lang_at' ) ? 'de_AT' : str_replace( '-', '_', get_bloginfo( 'language' ) );

		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		if ( ! is_singular() && ! is_front_page() && ( is_home() || is_archive() ) ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}
		$og = array(
			'og:locale'      => $locale,
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => meit_og_image(),
		);
		foreach ( $og as $prop => $content ) {
			if ( $content ) {
				printf( '<meta property="%1$s" content="%2$s">' . "\n", esc_attr( $prop ), esc_attr( $content ) );
			}
		}
		if ( is_singular( 'post' ) ) {
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c' ) ) );
			printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c' ) ) );
			$cat = function_exists( 'meit_post_category' ) ? meit_post_category() : null;
			if ( $cat ) {
				printf( '<meta property="article:section" content="%s">' . "\n", esc_attr( $cat->name ) );
			}
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	2
);

/**
 * Text für strukturierte Daten: ohne HTML und mit echten Zeichen statt Entitäten („&“ statt „&amp;“).
 *
 * @param string $text Text oder HTML.
 * @return string
 */
function meit_schema_text( $text ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Text eines Blocks ohne HTML.
 *
 * @param array $block Block.
 * @return string
 */
function meit_block_text( $block ) {
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( render_block( $block ) ) ) );
}


/**
 * Quellen eines Ratgeber-Artikels für das Schema (citation).
 *
 * Liest die Quellenliste am Ende des Artikels (Liste mit der Klasse meit-sources): pro Eintrag
 * der Text vor dem Link als Name und die Adresse des Links. So sehen Suchmaschinen und
 * KI-Assistenten, worauf sich der Artikel stützt.
 *
 * @param string $content Beitragsinhalt.
 * @return array Liste von CreativeWork-Einträgen (leer, wenn es keine Quellenliste gibt).
 */
function meit_post_citations( $content ) {
	if ( false === strpos( $content, 'meit-sources' ) ) {
		return array();
	}
	if ( ! preg_match( '#<(ol|ul)[^>]*class="[^"]*meit-sources[^"]*"[^>]*>(.*?)</\\1>#s', $content, $list ) ) {
		return array();
	}
	if ( ! preg_match_all( '#<li[^>]*>(.*?)</li>#s', $list[2], $items ) ) {
		return array();
	}
	$out = array();
	foreach ( $items[1] as $item ) {
		if ( ! preg_match( '#<a[^>]+href="(https?://[^"]+)"#', $item, $link ) ) {
			continue;
		}
		$name = preg_split( '#<a[\\s>]#', $item, 2 );
		$name = trim( html_entity_decode( wp_strip_all_tags( (string) $name[0] ), ENT_QUOTES, 'UTF-8' ) );
		$name = (string) preg_replace( '/[\s:\x{00A0}]+$/u', '', $name );
		if ( '' === $name ) {
			continue;
		}
		$out[] = array(
			'@type' => 'CreativeWork',
			'name'  => $name,
			'url'   => esc_url_raw( html_entity_decode( $link[1], ENT_QUOTES, 'UTF-8' ) ),
		);
		if ( count( $out ) >= 20 ) {
			break;
		}
	}
	return $out;
}

/**
 * FAQ aus Details-Blöcken der Seite lesen.
 *
 * @param string $content Beitragsinhalt.
 * @return array Liste aus [ frage, antwort ].
 */
function meit_extract_faq( $content ) {
	$faq  = array();
	$walk = function ( $blocks ) use ( &$walk, &$faq ) {
		foreach ( $blocks as $block ) {
			if ( 'core/details' === $block['blockName'] ) {
				$summary = '';
				if ( preg_match( '#<summary[^>]*>(.*?)</summary>#s', $block['innerHTML'], $m ) ) {
					$summary = trim( wp_strip_all_tags( $m[1] ) );
				}
				$answer = array();
				foreach ( $block['innerBlocks'] as $inner ) {
					$answer[] = meit_block_text( $inner );
				}
				$answer = trim( implode( ' ', array_filter( $answer ) ) );
				if ( $summary && $answer ) {
					$faq[] = array( $summary, $answer );
				}
			} elseif ( ! empty( $block['innerBlocks'] ) ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};
	// Fragen außerhalb ihres Zeitraums (Stichtag) gehören nicht ins Schema.
	$walk( parse_blocks( meit_stichtag_content( $content, true ) ) );
	return $faq;
}

/**
 * Strukturierte Daten zusammenstellen.
 *
 * @return array Graph.
 */
function meit_schema_graph() {
	$home     = home_url( '/' );
	$business = $home . '#business';
	$graph    = array();

	$same_as = array_values(
		array_filter(
			array(
				meit_opt( 'google_profile' ),
				meit_opt( 'linkedin' ),
				meit_opt( 'facebook' ),
				meit_opt( 'instagram' ),
			)
		)
	);

	$areas = array_map(
		function ( $name ) {
			// Gaue, Bezirke und Länder („Tennengau“, „Flachgau“, „Bezirk Hallein“) sind keine Städte.
			$region = preg_match( '/gau$|land|bezirk|region|kammergut/iu', $name );
			return array(
				'@type' => $region ? 'AdministrativeArea' : 'City',
				'name'  => $name,
			);
		},
		array_filter( array_map( 'trim', explode( ',', (string) meit_opt( 'area_served' ) ) ) )
	);

	$hours = array();
	$mo_th = explode( '-', (string) meit_opt( 'hours_mo_th' ) );
	$fr    = explode( '-', (string) meit_opt( 'hours_fr' ) );
	if ( 2 === count( $mo_th ) ) {
		$hours[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ),
			'opens'     => trim( $mo_th[0] ),
			'closes'    => trim( $mo_th[1] ),
		);
	}
	if ( 2 === count( $fr ) ) {
		$hours[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => 'Friday',
			'opens'     => trim( $fr[0] ),
			'closes'    => trim( $fr[1] ),
		);
	}

	$local = array(
		'@type'                     => array( 'LocalBusiness', 'ProfessionalService' ),
		'@id'                       => $business,
		'name'                      => meit_opt( 'company' ),
		'legalName'                 => meit_opt( 'legal_name' ),
		'slogan'                    => meit_opt( 'claim' ),
		'description'               => meit_schema_text( get_bloginfo( 'description' ) ),
		'url'                       => $home,
		'logo'                      => meit_logo_url(),
		// Fester Wert: Das Beitragsbild der gerade offenen Seite ist kein Bild des Unternehmens.
		'image'                     => meit_opt( 'og_image' ) ? meit_opt( 'og_image' ) : MEIT_URI . '/assets/img/og-default.jpg',
		'telephone'                 => preg_replace( '/[^0-9+]/', '', (string) meit_opt( 'phone' ) ),
		'email'                     => meit_opt( 'email' ),
		'vatID'                     => meit_opt( 'vat' ),
		'foundingDate'              => meit_opt( 'founding_year' ),
		'founder'                   => array( '@id' => $home . '#person' ),
		'employee'                  => array( '@id' => $home . '#person' ),
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => meit_opt( 'street' ),
			'postalCode'      => meit_opt( 'zip' ),
			'addressLocality' => meit_opt( 'city' ),
			'addressRegion'   => meit_opt( 'region' ),
			'addressCountry'  => meit_opt( 'country' ),
		),
		'openingHoursSpecification' => $hours,
		'specialOpeningHoursSpecification' => array_map(
			function ( $e ) {
				return array(
					'@type'        => 'OpeningHoursSpecification',
					'validFrom'    => $e[0],
					'validThrough' => $e[1],
					'opens'        => '00:00',
					'closes'       => '00:00', // Gleiche Zeit = ganztägig geschlossen.
				);
			},
			meit_schliesstage()
		),
		'areaServed'                => $areas,
		'hasMap'                    => meit_opt( 'maps_url' ),
		'knowsAbout'                => array( 'IT-Betreuung', 'Managed Services', 'IT-Sicherheit', 'Endpoint Detection and Response (EDR)', 'Managed Detection and Response (MDR)', 'Security Operations Center (SOC)', 'Microsoft 365', 'Einführung von KI im Betrieb (Microsoft 365 Copilot, ChatGPT)', 'Windows Server', 'Firewall', 'Backup und Disaster Recovery', 'Netzwerk und WLAN', 'VoIP' ),
	);
	if ( meit_opt( 'geo_lat' ) && meit_opt( 'geo_lng' ) ) {
		$local['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) meit_opt( 'geo_lat' ),
			'longitude' => (float) meit_opt( 'geo_lng' ),
		);
	}
	if ( $same_as ) {
		$local['sameAs'] = $same_as;
	}
	// Leistungen mit Adresse der jeweiligen Seite.
	$offers  = array();
	$catalog = meit_service_catalog();
	foreach ( array_merge( array_map( 'trim', explode( ',', meit_biglist_default() ) ), array( 'it-fuer-ordinationen', 'pc-laptop-service', 'wlan-heimnetzwerke', 'backup-datensicherheit', 'videoueberwachung-zuhause' ) ) as $slug ) {
		$page = isset( $catalog[ $slug ] ) ? meit_page_by_slug( $slug ) : null;
		if ( $page && 'publish' === $page->post_status ) {
			$offers[] = array(
				'@type'       => 'Offer',
				'itemOffered' => array(
					'@type' => 'Service',
					'name'  => $catalog[ $slug ][0],
					'url'   => get_permalink( $page ),
				),
			);
		}
	}
	if ( $offers ) {
		$local['hasOfferCatalog'] = array(
			'@type'           => 'OfferCatalog',
			'name'            => 'IT-Dienstleistungen von ME-IT',
			'itemListElement' => $offers,
		);
	}
	$graph[] = array_filter( $local );

	// Person hinter dem Unternehmen (E-E-A-T: wer schreibt, wer betreut).
	$about  = meit_page_by_slug( 'about' );
	$person = array(
		'@type'       => 'Person',
		'@id'         => $home . '#person',
		'name'        => meit_opt( 'founder' ),
		'jobTitle'    => 'Gründer und Techniker',
		'worksFor'    => array( '@id' => $business ),
		'url'         => $about ? get_permalink( $about ) : $home,
		'knowsAbout'  => array( 'IT-Betreuung für KMU', 'IT-Sicherheit', 'Microsoft 365', 'Netzwerk und Firewall', 'Backup und Wiederherstellung', 'Praxis-IT für Ordinationen' ),
		'workLocation' => array(
			'@type'   => 'Place',
			'name'    => meit_opt( 'city' ),
			'address' => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => meit_opt( 'city' ),
				'addressRegion'   => meit_opt( 'region' ),
				'addressCountry'  => meit_opt( 'country' ),
			),
		),
	);
	$photo  = function_exists( 'meit_media_id' ) ? meit_media_id( 'michael' ) : 0;
	if ( $photo ) {
		$person['image'] = wp_get_attachment_image_url( $photo, 'medium_large' );
	}
	if ( meit_opt( 'linkedin' ) ) {
		$person['sameAs'] = array( meit_opt( 'linkedin' ) );
	}
	$graph[] = $person;

	if ( is_singular() ) {
		$post    = get_queried_object();
		$service = (string) get_post_meta( $post->ID, '_meit_service_name', true );
		if ( $service ) {
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => get_permalink( $post ) . '#service',
				'name'        => $service,
				'serviceType' => $service,
				'description' => meit_schema_text( meit_meta_description() ),
				'url'         => get_permalink( $post ),
				'provider'    => array( '@id' => $business ),
				'areaServed'  => $areas,
			);
		}

		// Kostenlose Selbsttests: als Web-Anwendung beschreiben – kostenlos, im Browser, von ME-IT.
		// (SEO-Plugins liefern dafür nichts eigenes, deshalb auch mit Plugin.)
		$lang = meit_opt( 'lang_at' ) ? 'de-AT' : get_bloginfo( 'language' );
		if ( 'page' === $post->post_type && function_exists( 'meit_tool_slugs' ) && in_array( $post->post_name, meit_tool_slugs(), true ) ) {
			$graph[] = array(
				'@type'               => 'WebApplication',
				'@id'                 => get_permalink( $post ) . '#app',
				'name'                => meit_schema_text( get_the_title( $post ) ),
				'description'         => meit_schema_text( meit_meta_description() ),
				'url'                 => get_permalink( $post ),
				'applicationCategory' => 'SecurityApplication',
				'operatingSystem'     => 'Webbrowser',
				'browserRequirements' => 'JavaScript',
				'isAccessibleForFree' => true,
				'offers'              => array(
					'@type'         => 'Offer',
					'price'         => '0',
					'priceCurrency' => 'EUR',
				),
				'inLanguage'          => $lang,
				'provider'            => array( '@id' => $business ),
			);
		}
		// Übersicht der Selbsttests: alle Werkzeuge als Liste.
		if ( 'page' === $post->post_type && 'it-sicherheit-testen' === $post->post_name && function_exists( 'meit_tool_slugs' ) ) {
			$items = array();
			foreach ( meit_tool_slugs() as $slug ) {
				$tool = meit_page_by_slug( $slug );
				if ( ! $tool ) {
					continue;
				}
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'url'      => get_permalink( $tool ),
					'name'     => meit_schema_text( get_the_title( $tool ) ),
				);
			}
			if ( $items ) {
				$graph[] = array(
					'@type'           => 'ItemList',
					'@id'             => get_permalink( $post ) . '#tools',
					'name'            => 'Kostenlose IT-Sicherheits-Selbsttests',
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
				);
			}
		}

		// Passwortgeschützte Inhalte: nichts aus dem Text in die strukturierten Daten übernehmen.
		$locked = '' !== (string) $post->post_password;

		// Seite mit Datum und Autor (nur ohne SEO-Plugin, das liefert sonst eine eigene WebPage).
		if ( ! meit_seo_plugin_active() ) {
			$graph[] = array_filter(
				array(
					'@type'         => is_front_page() ? array( 'WebPage', 'AboutPage' ) : 'WebPage',
					'@id'           => get_permalink( $post ) . '#webpage',
					'url'           => get_permalink( $post ),
					'name'          => meit_schema_text( wp_get_document_title() ),
					'description'   => meit_schema_text( meit_meta_description() ),
					'inLanguage'    => meit_opt( 'lang_at' ) ? 'de-AT' : get_bloginfo( 'language' ),
					'datePublished' => get_the_date( 'c', $post ),
					'dateModified'  => get_the_modified_date( 'c', $post ),
					'author'        => array( '@id' => $home . '#person' ),
					'about'         => array( '@id' => $business ),
					'copyrightHolder' => array( '@id' => $business ),
					'copyrightYear' => (int) get_the_date( 'Y', $post ),
					'usageInfo'     => function_exists( 'meit_urheberrecht_url' ) ? meit_urheberrecht_url() : '',
					'isPartOf'      => array(
						'@type'           => 'WebSite',
						'@id'             => $home . '#website',
						'url'             => $home,
						'name'            => meit_schema_text( get_bloginfo( 'name' ) ),
						'copyrightHolder' => array( '@id' => $business ),
					),
				)
			);
		}

		// Ratgeber-Artikel: BlogPosting mit Autor (Person) und Herausgeber (Unternehmen).
		if ( 'post' === $post->post_type && ! meit_seo_plugin_active() && ! $locked ) {
			$cat     = function_exists( 'meit_post_category' ) ? meit_post_category( $post ) : null;
			$text    = wp_strip_all_tags( strip_shortcodes( meit_stichtag_content( $post->post_content, true ) ) );
			$graph[] = array_filter(
				array(
					'@type'            => 'BlogPosting',
					'@id'              => get_permalink( $post ) . '#article',
					'headline'         => meit_schema_text( get_the_title( $post ) ),
					'description'      => meit_schema_text( meit_meta_description() ),
					'image'            => has_post_thumbnail( $post ) ? meit_og_image() : '',
					'datePublished'    => get_the_date( 'c', $post ),
					'dateModified'     => get_the_modified_date( 'c', $post ),
					'author'           => array( '@id' => $home . '#person' ),
					'publisher'        => array( '@id' => $business ),
					'copyrightHolder'  => array( '@id' => $business ),
					'copyrightYear'    => (int) get_the_date( 'Y', $post ),
					'usageInfo'        => function_exists( 'meit_urheberrecht_url' ) ? meit_urheberrecht_url() : '',
					'mainEntityOfPage' => array( '@id' => get_permalink( $post ) . '#webpage' ),
					'inLanguage'       => meit_opt( 'lang_at' ) ? 'de-AT' : get_bloginfo( 'language' ),
					'articleSection'   => $cat ? meit_schema_text( $cat->name ) : '',
					'wordCount'        => count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) ),
					'citation'         => meit_post_citations( meit_stichtag_content( $post->post_content, true ) ),
					'isAccessibleForFree' => true,
				)
			);
		}

		$faq = $locked ? array() : meit_extract_faq( $post->post_content );
		if ( count( $faq ) >= 2 ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => get_permalink( $post ) . '#faq',
				'mainEntity' => array_map(
					function ( $qa ) {
						return array(
							'@type'          => 'Question',
							'name'           => meit_schema_text( $qa[0] ),
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => meit_schema_text( $qa[1] ),
							),
						);
					},
					$faq
				),
			);
		}
	}

	if ( ! meit_seo_plugin_active() ) {
		$crumbs = meit_breadcrumb_items();
		if ( count( $crumbs ) >= 2 ) {
			$list = array();
			foreach ( $crumbs as $i => $crumb ) {
				$entry = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => meit_schema_text( $crumb['name'] ),
				);
				if ( $crumb['url'] ) {
					$entry['item'] = $crumb['url'];
				}
				$list[] = $entry;
			}
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $list,
			);
		}
	}

	return apply_filters( 'meit_schema_graph', $graph );
}

/**
 * Mit AIOSEO: Dessen „Organization“ (bzw. LocalBusiness) ist dasselbe Unternehmen wie unser #business,
 * und die Autorin/der Autor der Artikel ist dieselbe Person wie unser #person (wenn der Name gleich ist).
 * Damit Google und KI-Suchen nicht zwei Firmen oder zwei Personen sehen, nimmt das Theme diese Knoten
 * aus der AIOSEO-Ausgabe und lässt alle Verweise darauf (publisher, author, about …) auf unsere
 * Einträge zeigen. Nur wenn die Theme-Daten ausgegeben werden; abschalten mit Filter
 * `meit_aioseo_schema_merge` (false).
 *
 * @param array $graphs Knoten der AIOSEO-Ausgabe.
 * @return array
 */
function meit_aioseo_schema_merge( $graphs ) {
	if ( ! is_array( $graphs ) || ! meit_opt( 'schema' ) || is_404() || is_search() || ! apply_filters( 'meit_aioseo_schema_merge', true ) ) {
		return $graphs;
	}
	$home   = home_url( '/' );
	$map    = array();
	$owner  = mb_strtolower( trim( (string) meit_opt( 'founder' ) ) );
	$kept   = array();
	foreach ( $graphs as $node ) {
		$type = is_array( $node ) && isset( $node['@type'] ) ? (array) $node['@type'] : array();
		$id   = is_array( $node ) && isset( $node['@id'] ) && is_string( $node['@id'] ) ? $node['@id'] : '';
		if ( $id && array_intersect( $type, array( 'Organization', 'LocalBusiness', 'ProfessionalService' ) ) ) {
			$map[ $id ] = $home . '#business';
			continue;
		}
		if ( $id && in_array( 'Person', $type, true ) && $owner && isset( $node['name'] ) && mb_strtolower( trim( (string) $node['name'] ) ) === $owner ) {
			$map[ $id ] = $home . '#person';
			continue;
		}
		$kept[] = $node;
	}
	if ( ! $map ) {
		return $graphs;
	}
	$fix = function ( $value ) use ( &$fix, $map ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( isset( $value['@id'] ) && is_string( $value['@id'] ) && isset( $map[ $value['@id'] ] ) && count( $value ) <= 2 ) {
			$value['@id'] = $map[ $value['@id'] ];
			return $value;
		}
		foreach ( $value as $k => $v ) {
			$value[ $k ] = $fix( $v );
		}
		return $value;
	};
	return array_values( array_map( $fix, $kept ) );
}
add_filter( 'aioseo_schema_output', 'meit_aioseo_schema_merge', 20 );

/**
 * Nimmt einen zweiten Firmen-Eintrag „…/#localbusiness“ aus dem Seitenkopf, der nicht vom Theme stammt
 * (auf meit.at früher von Hand eingefügt, mit alten Angaben). Google und KI-Suchen sollen ein Unternehmen
 * mit einem Stand sehen. Andere strukturierte Daten bleiben unberührt. Abschalten: Filter
 * `meit_schema_doppelt_entfernen` (false).
 *
 * @param string $html Ausgabe von wp_head.
 * @return string
 */
function meit_schema_doppelt( $html ) {
	if ( false === strpos( $html, '#localbusiness' ) || false === strpos( $html, '#business"' ) ) {
		return $html;
	}
	$out = preg_replace_callback(
		'#<script(?=\s)[^>]*\stype=["\']application/ld\+json["\'][^>]*>(.*?)</script>\s*#si',
		function ( $m ) {
			$data = json_decode( trim( $m[1] ), true );
			$same = is_array( $data ) && isset( $data['@id'], $data['@type'] ) && home_url( '/' ) . '#localbusiness' === $data['@id'];
			return $same && array_intersect( (array) $data['@type'], array( 'Organization', 'LocalBusiness', 'ProfessionalService' ) ) ? '' : $m[0];
		},
		$html
	);
	return is_string( $out ) ? $out : $html;
}
add_action(
	'wp_head',
	function () {
		if ( ! meit_opt( 'schema' ) || is_404() || is_search() || ! apply_filters( 'meit_schema_doppelt_entfernen', true ) ) {
			return;
		}
		ob_start( 'meit_schema_doppelt' );
		$GLOBALS['meit_kopf_puffer'] = ob_get_level();
	},
	PHP_INT_MIN
);
add_action(
	'wp_head',
	function () {
		// Nur den eigenen Puffer schließen; hat ein Plugin seinen offen gelassen, gibt PHP beide am Seitenende aus.
		if ( ! empty( $GLOBALS['meit_kopf_puffer'] ) && ob_get_level() === $GLOBALS['meit_kopf_puffer'] ) {
			ob_end_flush();
		}
		unset( $GLOBALS['meit_kopf_puffer'] );
	},
	PHP_INT_MAX
);

add_action(
	'wp_head',
	function () {
		if ( ! meit_opt( 'schema' ) || is_404() || is_search() ) {
			return;
		}
		$graph = meit_schema_graph();
		if ( ! $graph ) {
			return;
		}
		echo '<script type="application/ld+json"' . meit_rcb_skip_attr() . '>' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		) . '</script>' . "\n";
	},
	30
);


/**
 * /llms.txt – Kurzprofil der Website für KI-Assistenten und KI-Suchmaschinen
 * (Vorschlag nach llmstxt.org). Wird aus Firmendaten und Seiten automatisch erzeugt.
 * /llms-full.txt – dieselben Seiten und alle Ratgeber-Artikel mit vollem Text als Markdown.
 */
add_action(
	'parse_request',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$file = untrailingslashit( $base ) . '/llms.txt' === $path ? 'kurz' : ( untrailingslashit( $base ) . '/llms-full.txt' === $path ? 'voll' : '' );
		if ( '' === $file ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		foreach ( function_exists( 'meit_tdm_headers' ) ? meit_tdm_headers() : array() as $name => $value ) {
			header( $name . ': ' . $value );
		}
		echo 'voll' === $file ? meit_llms_full_txt() : meit_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);

/**
 * Hinweis im Admin, wenn eine echte Datei llms.txt im Hauptverzeichnis liegt: Der Webserver liefert sie
 * direkt aus, WordPress und damit die Theme-Fassung kommen dann nie zum Zug. All in One SEO legt eine
 * solche Datei an, wenn dort die llms.txt eingeschaltet ist (auf meit.at im Dezember 2026 der Fall).
 * Erscheint nur auf Dashboard, Design und „ME-IT Inhalte“.
 */
function meit_llms_file_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'appearance_page_meit-import' ), true ) ) {
		return;
	}
	$root = function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH;
	$file = trailingslashit( $root ) . 'llms.txt';
	if ( ! is_file( $file ) || ! is_readable( $file ) ) {
		return;
	}
	$head  = (string) file_get_contents( $file, false, null, 0, 2000 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$aio   = false !== stripos( $head, 'All in One SEO' );
	$intro = $aio
		? __( 'All in One SEO hat im Hauptverzeichnis eine eigene Datei llms.txt angelegt. Der Webserver liefert diese Datei aus – die ausführlichere Fassung des Themes (mit Adresse, Öffnungszeiten, Einzugsgebiet, Themen-Gruppen und Verweis auf den Volltext unter /llms-full.txt) ist dadurch nicht zu sehen.', 'meit' )
		: __( 'Im Hauptverzeichnis liegt eine Datei llms.txt. Der Webserver liefert diese Datei aus – die Fassung des Themes (mit Adresse, Öffnungszeiten, Einzugsgebiet und Verweis auf den Volltext unter /llms-full.txt) ist dadurch nicht zu sehen.', 'meit' );
	$todo  = $aio
		? __( 'Soll die Theme-Fassung gelten: in den Einstellungen von All in One SEO die Erzeugung der llms.txt ausschalten und danach /llms.txt im Browser öffnen. Steht dort noch „Generated by All in One SEO“, die Datei über den Dateimanager des Webhostings löschen.', 'meit' )
		: __( 'Soll die Theme-Fassung gelten: die Datei über den Dateimanager des Webhostings löschen (vorher sichern). Soll die eigene Datei bleiben, ist nichts zu tun.', 'meit' );
	echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'ME-IT Theme – llms.txt:', 'meit' ) . '</strong> ' . esc_html( $intro ) . '</p><p>' . esc_html( $todo ) . '</p></div>';
}
add_action( 'admin_notices', 'meit_llms_file_notice' );

/**
 * /.well-known/security.txt (Standard RFC 9116): An wen wendet sich jemand, der auf dieser Website eine
 * Sicherheitslücke entdeckt? Für einen IT-Sicherheits-Dienstleister gehört die Antwort an den dafür
 * vorgesehenen Platz. Die Angaben kommen aus den Firmendaten des Themes; das Ablaufdatum („Expires“) wandert
 * automatisch mit, damit die Datei nie veraltet. Liegt eine echte Datei am Server, hat sie Vorrang.
 *
 * @return string Inhalt, leer = keine Ausgabe.
 */
function meit_security_txt() {
	$email = sanitize_email( (string) meit_opt( 'email' ) );
	if ( ! $email ) {
		return '';
	}
	$lines = array(
		'# Sicherheitslücke auf dieser Website entdeckt? Bitte melden Sie sie uns direkt – danke.',
		'# Found a security issue on this website? Please report it to us directly – thank you.',
		'Contact: mailto:' . $email,
	);
	$phone = function_exists( 'meit_phone_href' ) ? (string) meit_phone_href() : '';
	if ( 0 === strpos( $phone, 'tel:+' ) ) {
		$lines[] = 'Contact: ' . $phone;
	}
	// Höchstens ein Jahr im Voraus (RFC 9116); auf den Monatsersten gerundet, damit sich die Datei nicht täglich ändert.
	$lines[] = 'Expires: ' . gmdate( 'Y-m-01\T00:00:00\Z', strtotime( '+7 months' ) );
	$lines[] = 'Preferred-Languages: de, en';
	$lines[] = 'Canonical: ' . home_url( '/.well-known/security.txt' );
	/**
	 * Inhalt von /.well-known/security.txt anpassen; leerer Text schaltet die Datei ab.
	 *
	 * @param string $text Inhalt.
	 */
	return (string) apply_filters( 'meit_security_txt', implode( "\n", $lines ) . "\n" );
}

add_action(
	'parse_request',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( $base . '/.well-known/security.txt' !== $path && $base . '/security.txt' !== $path ) {
			return;
		}
		$text = meit_security_txt();
		if ( '' === trim( $text ) ) {
			return;
		}
		if ( $base . '/security.txt' === $path ) {
			// Der Standard sieht die Datei unter /.well-known/ vor; die alte Kurzadresse leitet dorthin.
			wp_safe_redirect( home_url( '/.well-known/security.txt' ), 301 );
			exit;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);

/**
 * Seiten für /llms.txt und /llms-full.txt, nach Themen gruppiert.
 *
 * @return array Überschrift => Slugs.
 */
function meit_llms_groups() {
	$tools  = function_exists( 'meit_tool_slugs' ) ? meit_tool_slugs() : array();
	$groups = array(
		'Leistungen für Unternehmen' => array( 'services', 'it-notfall', 'edr-mdr-soc', 'it-risikoanalyse-fuer-unternehmen', 'hardware-verkauf', 'firewall-it-security', 'cloud-backup-disaster-recovery', 'windows-server-office-365', 'ki-im-betrieb', 'netzwerk-wlan-loesungen', 'virtualisierung', 'voip-video-kommunikation', 'drucker-plotter-service-hallein-salzburg', 'it-fuer-ordinationen', 'neugruender' ),
		'Leistungen für Privatkunden' => array( 'privatkunden', 'pc-laptop-service', 'wlan-heimnetzwerke', 'backup-datensicherheit', 'videoueberwachung-zuhause' ),
		'Kostenlose Selbsttests und Werkzeuge (ohne Anmeldung)' => array_merge( array( 'it-sicherheit-testen' ), $tools, array( 'sicherheitswarnungen' ) ),
		'Wissen'                     => array( 'it-lexikon' ),
		'Über ME-IT'                 => array( 'about', 'it-betreuung-tennengau', 'contact', 'impressum' ),
	);
	if ( function_exists( 'meit_blog_has_posts' ) && meit_blog_has_posts() ) {
		$groups['Wissen'][] = 'ratgeber';
	}
	/**
	 * Gruppen und Seiten-Slugs in /llms.txt anpassen.
	 *
	 * @param array $groups Überschrift => Slugs.
	 */
	return (array) apply_filters( 'meit_llms_groups', $groups );
}

/**
 * Inhalt von /llms.txt.
 *
 * @return string
 */
function meit_llms_txt() {
	$lines   = array();
	$lines[] = '# ' . meit_opt( 'company' ) . ' – IT-Betreuung in ' . meit_opt( 'city' ) . ', Salzburg und im Tennengau';
	$lines[] = '';
	$lines[] = '> ' . meit_opt( 'company' ) . ' ist ein IT-Dienstleister mit Sitz in ' . meit_address_line() . ' (Österreich), gegründet ' . meit_opt( 'founding_year' ) . ' von ' . meit_opt( 'founder' ) . '. Betreut werden kleine und mittlere Unternehmen, Ordinationen und Privatkunden in Hallein, der Stadt Salzburg und im Tennengau: laufende IT-Betreuung, IT-Sicherheit (Firewall, EDR, MDR, SOC), Backup, Microsoft 365, Einführung von KI im Betrieb, Server, Netzwerk, Telefonie.';
	$lines[] = '';
	$lines[] = '- Telefon: ' . meit_opt( 'phone' );
	$lines[] = '- E-Mail: ' . meit_opt( 'email' );
	$lines[] = '- Öffnungszeiten: ' . str_replace( "\n", ', ', (string) meit_opt( 'hours_text' ) );
	$lines[] = '- Einzugsgebiet: ' . meit_opt( 'area_served' );
	$lines[] = '- Volltext aller Seiten und Ratgeber-Artikel als Markdown: ' . home_url( '/llms-full.txt' );
	if ( function_exists( 'meit_llms_usage_note' ) ) {
		$lines[] = '- ' . meit_llms_usage_note();
	}
	$lines[] = '';
	$groups  = meit_llms_groups();
	foreach ( $groups as $title => $slugs ) {
		$items = array();
		foreach ( array_unique( (array) $slugs ) as $slug ) {
			$page = meit_page_by_slug( $slug );
			if ( ! $page || '' !== (string) $page->post_password ) {
				continue;
			}
			$desc    = has_excerpt( $page ) ? wp_strip_all_tags( get_the_excerpt( $page ) ) : '';
			$items[] = '- [' . html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES, 'UTF-8' ) . '](' . get_permalink( $page ) . ')' . ( $desc ? ': ' . html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' ) : '' );
		}
		// Leere Gruppen (Seiten noch nicht angelegt) weglassen.
		if ( $items ) {
			$lines   = array_merge( $lines, array( '## ' . $title, '' ), $items );
			$lines[] = '';
		}
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'has_password'   => false,
		)
	);
	if ( $posts ) {
		$lines[] = '## Ratgeber-Artikel';
		$lines[] = '';
		foreach ( $posts as $post ) {
			$desc    = has_excerpt( $post ) ? wp_strip_all_tags( get_the_excerpt( $post ) ) : '';
			$lines[] = '- [' . html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) . '](' . get_permalink( $post ) . ')' . ( $desc ? ': ' . html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' ) : '' );
		}
		$lines[] = '';
	}
	return implode( "\n", $lines );
}

/**
 * Schlüssel des Zwischenspeichers von /llms-full.txt (hängt an Version, Adresse und Nutzungsvorbehalt).
 *
 * @return string
 */
function meit_llms_full_key() {
	$reserved = function_exists( 'meit_tdm_reserved' ) && meit_tdm_reserved();
	return 'meit_llms_full_' . md5( MEIT_VERSION . home_url( '/' ) . ( $reserved ? '|tdm' : '' ) );
}

/**
 * Inhalt von /llms-full.txt: die Seiten aus /llms.txt und alle Ratgeber-Artikel mit vollem Text als Markdown.
 * Wird zwischengespeichert und beim Speichern einer Seite oder eines Beitrags neu erzeugt.
 *
 * @return string
 */
function meit_llms_full_txt() {
	$key    = meit_llms_full_key();
	$cached = get_transient( $key );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$plain = function ( $text ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
	};
	$entry = function ( $post ) use ( $plain ) {
		$out   = array();
		$out[] = '## ' . $plain( get_the_title( $post ) );
		$out[] = '';
		$out[] = 'Adresse: ' . get_permalink( $post );
		$out[] = 'Zuletzt aktualisiert: ' . get_the_modified_date( 'Y-m-d', $post );
		$out[] = '';
		if ( has_excerpt( $post ) ) {
			$out[] = $plain( get_the_excerpt( $post ) );
			$out[] = '';
		}
		$body = meit_md_from_html( meit_stichtag_content( $post->post_content ), 1 );
		if ( '' !== $body ) {
			$out[] = $body;
			$out[] = '';
		}
		// Die Begriffe des IT-Lexikons kommen aus einem Block und stehen nicht im Seitentext.
		if ( 'it-lexikon' === $post->post_name && function_exists( 'meit_lexikon_terms' ) ) {
			foreach ( meit_lexikon_terms() as $term ) {
				$short = preg_replace( '/\s+/u', ' ', $plain( $term['short'] ) );
				if ( '' !== (string) $short ) {
					$out[] = '- **' . $plain( $term['title'] ) . '**: ' . $short;
				}
			}
			$out[] = '';
		}
		$out[] = '---';
		$out[] = '';
		return $out;
	};

	$lines   = array();
	$lines[] = '# ' . meit_opt( 'company' ) . ' – alle Inhalte im Volltext';
	$lines[] = '';
	$lines[] = '> ' . meit_opt( 'company' ) . ' ist ein IT-Dienstleister mit Sitz in ' . meit_address_line() . ' (Österreich). Diese Datei enthält den Text der wichtigsten Seiten und aller Ratgeber-Artikel von ' . home_url( '/' ) . ' – zum Nachlesen und Zitieren. Die Kurzfassung mit Verweisen steht in ' . home_url( '/llms.txt' ) . '.';
	$lines[] = '';
	$lines[] = '- Telefon: ' . meit_opt( 'phone' );
	$lines[] = '- E-Mail: ' . meit_opt( 'email' );
	$lines[] = '- Öffnungszeiten: ' . str_replace( "\n", ', ', (string) meit_opt( 'hours_text' ) );
	$lines[] = '- Einzugsgebiet: ' . meit_opt( 'area_served' );
	if ( function_exists( 'meit_llms_usage_note' ) ) {
		$lines[] = '- ' . meit_llms_usage_note();
	}
	$lines[] = '';
	$lines[] = '---';
	$lines[] = '';

	$front = (int) get_option( 'page_on_front' );
	$seen  = array();
	if ( $front && 'publish' === get_post_status( $front ) ) {
		$lines          = array_merge( $lines, $entry( get_post( $front ) ) );
		$seen[ $front ] = true;
	}
	foreach ( meit_llms_groups() as $slugs ) {
		foreach ( array_unique( (array) $slugs ) as $slug ) {
			$page = meit_page_by_slug( $slug );
			// Beitragsseite (Ratgeber-Übersicht), Entwürfe und geschützte Seiten auslassen.
			if ( ! $page || isset( $seen[ $page->ID ] ) || 'publish' !== $page->post_status || '' !== $page->post_password || (int) get_option( 'page_for_posts' ) === (int) $page->ID ) {
				continue;
			}
			$seen[ $page->ID ] = true;
			$lines             = array_merge( $lines, $entry( $page ) );
		}
	}
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 60,
			'has_password'   => false,
		)
	);
	foreach ( $posts as $post ) {
		$lines = array_merge( $lines, $entry( $post ) );
	}
	$text = implode( "\n", $lines );
	set_transient( $key, $text, 12 * HOUR_IN_SECONDS );
	return $text;
}

/**
 * Zwischenspeicher von /llms-full.txt leeren, sobald sich Inhalte oder Firmendaten ändern.
 */
function meit_llms_full_flush() {
	delete_transient( meit_llms_full_key() );
}
add_action( 'save_post', 'meit_llms_full_flush' );
add_action( 'deleted_post', 'meit_llms_full_flush' );
add_action( 'customize_save_after', 'meit_llms_full_flush' );
add_action( 'after_switch_theme', 'meit_llms_full_flush' );

/**
 * Block-Inhalt (HTML) in schlichtes Markdown umwandeln: Überschriften, Absätze, Listen, Tabellen,
 * Fragen und Antworten, Verweise. Eigene Blöcke mit Bedienung (Selbsttests, Formulare), Knöpfe,
 * Bilder und Laufschriften bleiben weg – sie haben keinen lesbaren Text.
 *
 * @param string $html  Inhalt eines Beitrags.
 * @param int    $shift Überschriften um so viele Ebenen tiefer setzen (h2 wird bei 1 zu ###).
 * @return string
 */
function meit_md_from_html( $html, $shift = 0 ) {
	$html = preg_replace( '/<!--.*?-->/s', '', (string) $html );
	if ( '' === trim( $html ) ) {
		return '';
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		return trim( preg_replace( '/\n{3,}/', "\n\n", html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="meit-md-root">' . $html . '</div>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$root = $doc->getElementById( 'meit-md-root' );
	if ( ! $root ) {
		return '';
	}
	$md = meit_md_blocks( $root, (int) $shift );
	$md = preg_replace( '/[ \t]+\n/', "\n", $md );
	return trim( preg_replace( '/\n{3,}/', "\n\n", $md ) );
}

/**
 * Block-Elemente eines Knotens als Markdown (Hilfsfunktion zu meit_md_from_html).
 *
 * @param DOMNode $node  Knoten.
 * @param int     $shift Verschiebung der Überschriften-Ebene.
 * @return string
 */
function meit_md_blocks( $node, $shift ) {
	$out    = '';
	$inline = '';
	$flush  = function () use ( &$out, &$inline ) {
		$text = trim( preg_replace( '/\s+/u', ' ', $inline ) );
		if ( '' !== $text ) {
			$out .= $text . "\n\n";
		}
		$inline = '';
	};
	foreach ( $node->childNodes as $child ) {
		if ( XML_TEXT_NODE === $child->nodeType ) {
			$inline .= $child->nodeValue;
			continue;
		}
		if ( XML_ELEMENT_NODE !== $child->nodeType ) {
			continue;
		}
		$tag   = strtolower( $child->nodeName );
		$class = ' ' . $child->getAttribute( 'class' ) . ' ';
		if ( in_array( $tag, array( 'script', 'style', 'svg', 'form', 'button', 'input', 'select', 'textarea', 'nav', 'noscript', 'iframe', 'template', 'img', 'picture', 'video', 'figcaption' ), true )
			|| preg_match( '/ (wp-block-buttons|wp-block-button|is-style-ticker|meit-ticker|meit-marquee|wp-block-image|wp-block-spacer|wp-block-separator) /', $class ) ) {
			continue;
		}
		if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
			$flush();
			$text = trim( meit_md_inline( $child ) );
			if ( '' !== $text ) {
				$out .= str_repeat( '#', min( 6, (int) $m[1] + $shift ) ) . ' ' . $text . "\n\n";
			}
		} elseif ( 'p' === $tag ) {
			$flush();
			$text = trim( meit_md_inline( $child ) );
			if ( '' !== $text ) {
				$out .= $text . "\n\n";
			}
		} elseif ( 'ul' === $tag || 'ol' === $tag ) {
			$flush();
			$n = 0;
			foreach ( $child->childNodes as $li ) {
				if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
					continue;
				}
				$text = trim( preg_replace( '/\s+/u', ' ', meit_md_inline( $li ) ) );
				if ( '' !== $text ) {
					$out .= ( 'ol' === $tag ? ( ++$n ) . '. ' : '- ' ) . $text . "\n";
				}
			}
			$out .= "\n";
		} elseif ( 'details' === $tag ) {
			$flush();
			$question = '';
			$answer   = '';
			foreach ( $child->childNodes as $part ) {
				if ( XML_ELEMENT_NODE === $part->nodeType && 'summary' === strtolower( $part->nodeName ) ) {
					$question = trim( meit_md_inline( $part ) );
				} elseif ( XML_ELEMENT_NODE === $part->nodeType ) {
					$wrap = $part->ownerDocument->createElement( 'div' );
					$wrap->appendChild( $part->cloneNode( true ) );
					$answer .= meit_md_blocks( $wrap, $shift );
				} elseif ( XML_TEXT_NODE === $part->nodeType ) {
					$answer .= $part->nodeValue;
				}
			}
			if ( '' !== $question ) {
				$out .= '**' . $question . "**\n\n" . trim( $answer ) . "\n\n";
			}
		} elseif ( 'table' === $tag ) {
			$flush();
			$first = true;
			foreach ( $child->getElementsByTagName( 'tr' ) as $tr ) {
				$cells = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'th', 'td' ), true ) ) {
						$cells[] = str_replace( '|', '/', trim( preg_replace( '/\s+/u', ' ', meit_md_inline( $cell ) ) ) );
					}
				}
				if ( ! $cells ) {
					continue;
				}
				$out .= '| ' . implode( ' | ', $cells ) . " |\n";
				if ( $first ) {
					$out  .= '|' . str_repeat( ' --- |', count( $cells ) ) . "\n";
					$first = false;
				}
			}
			$out .= "\n";
		} elseif ( 'blockquote' === $tag ) {
			$flush();
			$text = trim( meit_md_blocks( $child, $shift ) );
			if ( '' !== $text ) {
				$out .= '> ' . str_replace( "\n", "\n> ", $text ) . "\n\n";
			}
		} elseif ( 'br' === $tag ) {
			$inline .= ' ';
		} elseif ( in_array( $tag, array( 'div', 'section', 'article', 'aside', 'figure', 'main', 'header', 'footer', 'li', 'dl', 'dt', 'dd', 'thead', 'tbody' ), true ) ) {
			$flush();
			$out .= meit_md_blocks( $child, $shift );
		} else {
			// Zeichen-Elemente (a, strong, em, span …) direkt im Behälter.
			$inline .= meit_md_inline_node( $child );
		}
	}
	$flush();
	return $out;
}

/**
 * Text eines Elements mit Verweisen und Hervorhebungen als Markdown.
 *
 * @param DOMNode $node Knoten.
 * @return string
 */
function meit_md_inline( $node ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		if ( XML_TEXT_NODE === $child->nodeType ) {
			$out .= $child->nodeValue;
		} elseif ( XML_ELEMENT_NODE === $child->nodeType ) {
			$out .= meit_md_inline_node( $child );
		}
	}
	return preg_replace( '/\s+/u', ' ', $out );
}

/**
 * Ein Zeichen-Element als Markdown (Hilfsfunktion zu meit_md_inline).
 *
 * @param DOMElement $el Element.
 * @return string
 */
function meit_md_inline_node( $el ) {
	$tag = strtolower( $el->nodeName );
	if ( in_array( $tag, array( 'script', 'style', 'svg', 'button', 'img', 'input', 'select', 'textarea', 'noscript' ), true ) ) {
		return '';
	}
	if ( 'br' === $tag ) {
		return ' ';
	}
	$text = meit_md_inline( $el );
	$trim = trim( $text );
	if ( '' === $trim ) {
		return $text;
	}
	// Leerzeichen am Rand außerhalb der Auszeichnung lassen („**Wort** danach“).
	$lead = ltrim( $text ) !== $text ? ' ' : '';
	$tail = rtrim( $text ) !== $text ? ' ' : '';
	if ( 'a' === $tag ) {
		$href = trim( $el->getAttribute( 'href' ) );
		if ( preg_match( '#^https?://#i', $href ) ) {
			return $lead . '[' . $trim . '](' . $href . ')' . $tail;
		}
		return $text;
	}
	if ( 'strong' === $tag || 'b' === $tag ) {
		return $lead . '**' . $trim . '**' . $tail;
	}
	if ( 'em' === $tag || 'i' === $tag ) {
		return $lead . '*' . $trim . '*' . $tail;
	}
	if ( 'code' === $tag ) {
		return $lead . '`' . $trim . '`' . $tail;
	}
	if ( in_array( $tag, array( 'ul', 'ol' ), true ) ) {
		// Liste in einem Listenpunkt: Unterpunkte mit Strichpunkt anhängen.
		$items = array();
		foreach ( $el->childNodes as $li ) {
			if ( XML_ELEMENT_NODE === $li->nodeType ) {
				$items[] = trim( meit_md_inline( $li ) );
			}
		}
		return ' (' . implode( '; ', array_filter( $items ) ) . ')';
	}
	return $text;
}

/**
 * robots.txt: KI-Suchmaschinen und KI-Assistenten ausdrücklich zulassen und auf /llms.txt hinweisen.
 * Ohne diese Zeilen gilt für sie ohnehin „User-agent: *“ – der Abschnitt macht die Erlaubnis eindeutig,
 * auch falls ein Dienst nur auf Regeln mit dem eigenen Namen achtet. Abschaltbar:
 * add_filter( 'meit_robots_ai', '__return_false' ). Liegt eine echte Datei robots.txt im Webspace
 * oder verwaltet ein SEO-Plugin die robots.txt, gilt deren Inhalt.
 */
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public || ! apply_filters( 'meit_robots_ai', true ) ) {
			return $output;
		}
		/**
		 * Kennungen der KI-Dienste in der robots.txt.
		 *
		 * @param string[] $agents User-agent-Namen.
		 */
		$agents = (array) apply_filters(
			'meit_robots_ai_agents',
			array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'MistralAI-User', 'DuckAssistBot' )
		);
		if ( ! $agents ) {
			return $output;
		}
		$admin  = (string) wp_parse_url( admin_url(), PHP_URL_PATH );
		$block  = "\n# KI-Suchmaschinen und KI-Assistenten dürfen die öffentlichen Seiten lesen und zitieren.\n";
		$block .= '# Kurzprofil für KI-Systeme: ' . home_url( '/llms.txt' ) . "\n";
		$block .= '# Volltext als Markdown: ' . home_url( '/llms-full.txt' ) . "\n";
		// Eine Gruppe je Dienst statt mehrerer „User-agent“-Zeilen über einer Regel: Manche Auswerter
		// (auch SEO-Plugins, die die robots.txt neu zusammensetzen) ordnen Regeln nur der letzten
		// Kennung zu.
		foreach ( $agents as $agent ) {
			$block .= 'User-agent: ' . preg_replace( '/[^A-Za-z0-9._ -]/', '', (string) $agent ) . "\n";
			$block .= "Allow: /\n";
			$block .= 'Disallow: ' . $admin . "\n";
			$block .= 'Allow: ' . $admin . "admin-ajax.php\n\n";
		}
		return rtrim( $output ) . "\n" . rtrim( $block ) . "\n";
	},
	20,
	2
);
