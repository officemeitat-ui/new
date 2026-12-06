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
		if ( ! $desc && has_excerpt( $id ) ) {
			$desc = get_the_excerpt( $id );
		}
		if ( ! $desc ) {
			$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 30, '…' );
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

add_filter(
	'document_title_separator',
	function () {
		return '|';
	}
);

// Suche und 404 nicht indexieren.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( meit_seo_fallback_enabled() && ( is_search() || is_404() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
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

// Meta-Beschreibung, Open Graph, Twitter.
add_action(
	'wp_head',
	function () {
		if ( ! meit_seo_fallback_enabled() ) {
			return;
		}
		$desc  = meit_meta_description();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		if ( is_front_page() ) {
			$url = home_url( '/' );
		}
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
 * Text eines Blocks ohne HTML.
 *
 * @param array $block Block.
 * @return string
 */
function meit_block_text( $block ) {
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( render_block( $block ) ) ) );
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
	$walk( parse_blocks( $content ) );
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
		'description'               => get_bloginfo( 'description' ),
		'url'                       => $home,
		'logo'                      => meit_logo_url(),
		'image'                     => meit_og_image(),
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
		'areaServed'                => $areas,
		'hasMap'                    => meit_opt( 'maps_url' ),
		'knowsAbout'                => array( 'IT-Betreuung', 'Managed Services', 'IT-Sicherheit', 'Endpoint Detection and Response (EDR)', 'Managed Detection and Response (MDR)', 'Security Operations Center (SOC)', 'Microsoft 365', 'Windows Server', 'Firewall', 'Backup und Disaster Recovery', 'Netzwerk und WLAN', 'VoIP' ),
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
				'description' => meit_meta_description(),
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
				'name'                => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
				'description'         => meit_meta_description(),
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
					'name'     => html_entity_decode( wp_strip_all_tags( get_the_title( $tool ) ), ENT_QUOTES, 'UTF-8' ),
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

		// Seite mit Datum und Autor (nur ohne SEO-Plugin, das liefert sonst eine eigene WebPage).
		if ( ! meit_seo_plugin_active() ) {
			$graph[] = array_filter(
				array(
					'@type'         => is_front_page() ? array( 'WebPage', 'AboutPage' ) : 'WebPage',
					'@id'           => get_permalink( $post ) . '#webpage',
					'url'           => get_permalink( $post ),
					'name'          => wp_get_document_title(),
					'description'   => meit_meta_description(),
					'inLanguage'    => meit_opt( 'lang_at' ) ? 'de-AT' : get_bloginfo( 'language' ),
					'datePublished' => get_the_date( 'c', $post ),
					'dateModified'  => get_the_modified_date( 'c', $post ),
					'author'        => array( '@id' => $home . '#person' ),
					'about'         => array( '@id' => $business ),
					'isPartOf'      => array(
						'@type' => 'WebSite',
						'@id'   => $home . '#website',
						'url'   => $home,
						'name'  => get_bloginfo( 'name' ),
					),
				)
			);
		}

		// Ratgeber-Artikel: BlogPosting mit Autor (Person) und Herausgeber (Unternehmen).
		if ( 'post' === $post->post_type && ! meit_seo_plugin_active() ) {
			$cat     = function_exists( 'meit_post_category' ) ? meit_post_category( $post ) : null;
			$text    = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
			$graph[] = array_filter(
				array(
					'@type'            => 'BlogPosting',
					'@id'              => get_permalink( $post ) . '#article',
					'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
					'description'      => meit_meta_description(),
					'image'            => has_post_thumbnail( $post ) ? meit_og_image() : '',
					'datePublished'    => get_the_date( 'c', $post ),
					'dateModified'     => get_the_modified_date( 'c', $post ),
					'author'           => array( '@id' => $home . '#person' ),
					'publisher'        => array( '@id' => $business ),
					'mainEntityOfPage' => array( '@id' => get_permalink( $post ) . '#webpage' ),
					'inLanguage'       => meit_opt( 'lang_at' ) ? 'de-AT' : get_bloginfo( 'language' ),
					'articleSection'   => $cat ? $cat->name : '',
					'wordCount'        => count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) ),
					'isAccessibleForFree' => true,
				)
			);
		}

		$faq = meit_extract_faq( $post->post_content );
		if ( count( $faq ) >= 2 ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => get_permalink( $post ) . '#faq',
				'mainEntity' => array_map(
					function ( $qa ) {
						return array(
							'@type'          => 'Question',
							'name'           => $qa[0],
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => $qa[1],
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
					'name'     => $crumb['name'],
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
		echo '<script type="application/ld+json">' . wp_json_encode(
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
 */
add_action(
	'parse_request',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( untrailingslashit( $base ) . '/llms.txt' !== $path ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo meit_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);

/**
 * Inhalt von /llms.txt.
 *
 * @return string
 */
function meit_llms_txt() {
	$lines   = array();
	$lines[] = '# ' . meit_opt( 'company' ) . ' – IT-Betreuung in ' . meit_opt( 'city' ) . ', Salzburg und im Tennengau';
	$lines[] = '';
	$lines[] = '> ' . meit_opt( 'company' ) . ' ist ein IT-Dienstleister mit Sitz in ' . meit_address_line() . ' (Österreich), gegründet ' . meit_opt( 'founding_year' ) . ' von ' . meit_opt( 'founder' ) . '. Betreut werden kleine und mittlere Unternehmen, Ordinationen und Privatkunden in Hallein, der Stadt Salzburg und im Tennengau: laufende IT-Betreuung, IT-Sicherheit (Firewall, EDR, MDR, SOC), Backup, Microsoft 365, Server, Netzwerk, Telefonie.';
	$lines[] = '';
	$lines[] = '- Telefon: ' . meit_opt( 'phone' );
	$lines[] = '- E-Mail: ' . meit_opt( 'email' );
	$lines[] = '- Öffnungszeiten: ' . str_replace( "\n", ', ', (string) meit_opt( 'hours_text' ) );
	$lines[] = '- Einzugsgebiet: ' . meit_opt( 'area_served' );
	$lines[] = '';
	$tools  = function_exists( 'meit_tool_slugs' ) ? meit_tool_slugs() : array();
	$groups = array(
		'Leistungen für Unternehmen' => array( 'services', 'it-notfall', 'edr-mdr-soc', 'it-risikoanalyse-fuer-unternehmen', 'hardware-verkauf', 'securepoint-firewall-it-security', 'cloud-backup-disaster-recovery', 'windows-server-office-365', 'netzwerk-wlan-loesungen', 'virtualisierung', 'voip-video-kommunikation', 'drucker-plotter-service-hallein-salzburg', 'it-fuer-ordinationen', 'neugruender' ),
		'Leistungen für Privatkunden' => array( 'privatkunden', 'pc-laptop-service', 'wlan-heimnetzwerke', 'backup-datensicherheit', 'videoueberwachung-zuhause' ),
		'Kostenlose Selbsttests und Werkzeuge (ohne Anmeldung)' => array_merge( array( 'it-sicherheit-testen' ), $tools, array( 'sicherheitswarnungen' ) ),
		'Wissen'                     => array( 'it-lexikon' ),
		'Über ME-IT'                 => array( 'about', 'contact', 'impressum' ),
	);
	if ( function_exists( 'meit_blog_has_posts' ) && meit_blog_has_posts() ) {
		$groups['Wissen'][] = 'ratgeber';
	}
	/**
	 * Gruppen und Seiten-Slugs in /llms.txt anpassen.
	 *
	 * @param array $groups Überschrift => Slugs.
	 */
	$groups = (array) apply_filters( 'meit_llms_groups', $groups );
	foreach ( $groups as $title => $slugs ) {
		$items = array();
		foreach ( array_unique( (array) $slugs ) as $slug ) {
			$page = meit_page_by_slug( $slug );
			if ( ! $page ) {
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
