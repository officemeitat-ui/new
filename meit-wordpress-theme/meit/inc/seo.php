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
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = wp_strip_all_tags( term_description() );
	}
	if ( ! $desc ) {
		$desc = get_bloginfo( 'description' );
	}
	$desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) );
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $desc ) > 165 ) {
		$desc = rtrim( mb_substr( $desc, 0, 160 ), " ,.;:-–" ) . ' …';
	}
	return $desc;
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
	return MEIT_URI . '/assets/img/logo.png';
}

// SEO-Titel aus dem Seitenfeld.
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( ! meit_seo_fallback_enabled() || ! is_singular() ) {
			return $title;
		}
		$custom = (string) get_post_meta( get_queried_object_id(), '_meit_seo_title', true );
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
		$locale = str_replace( '-', '_', get_bloginfo( 'language' ) );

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
			return array(
				'@type' => 'City',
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
		'founder'                   => array(
			'@type' => 'Person',
			'name'  => meit_opt( 'founder' ),
		),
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
