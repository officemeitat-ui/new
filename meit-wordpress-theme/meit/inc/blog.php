<?php
/**
 * Ratgeber (Blog): Lesezeit, Inhaltsverzeichnis, Artikelkarten, Block „Ratgeber-Artikel“,
 * verwandte Artikel und kleine Aufräumarbeiten (Autorenarchive, leere Menüpunkte).
 *
 * Als Autor erscheint immer der Inhaber aus den Firmendaten (Customizer), unabhängig davon,
 * mit welchem WordPress-Benutzer ein Artikel angelegt wurde – die Benutzernamen bleiben privat.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seite, auf der die Artikel-Übersicht steht.
 *
 * @return int
 */
function meit_blog_page_id() {
	$id = (int) get_option( 'page_for_posts' );
	if ( ! $id && function_exists( 'meit_page_by_slug' ) ) {
		$page = meit_page_by_slug( 'ratgeber' );
		$id   = $page ? (int) $page->ID : 0;
	}
	return $id;
}

/**
 * Adresse der Artikel-Übersicht.
 *
 * @return string
 */
function meit_blog_url() {
	$id = meit_blog_page_id();
	return $id ? get_permalink( $id ) : home_url( '/' );
}

/**
 * Gibt es veröffentlichte Artikel?
 *
 * @return bool
 */
function meit_blog_has_posts() {
	static $has = null;
	if ( null === $has ) {
		$counts = wp_count_posts( 'post' );
		$has    = $counts && ! empty( $counts->publish );
	}
	return $has;
}

/**
 * Lesezeit in Minuten (rund 200 Wörter pro Minute).
 *
 * @param WP_Post|int|null $post Beitrag.
 * @return int
 */
function meit_reading_time( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 1;
	}
	$text  = wp_strip_all_tags( strip_shortcodes( meit_stichtag_content( $post->post_content, true ) ) );
	$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
	return max( 1, (int) round( count( $words ) / 200 ) );
}

/**
 * Lesezeit als Text.
 *
 * @param WP_Post|int|null $post Beitrag.
 * @return string
 */
function meit_reading_time_text( $post = null ) {
	/* translators: %d: Minuten */
	return sprintf( __( '%d Min. Lesezeit', 'meit' ), meit_reading_time( $post ) );
}

/**
 * Haupt-Kategorie eines Artikels („Allgemein“ nur, wenn es keine andere gibt).
 *
 * @param WP_Post|int|null $post Beitrag.
 * @return WP_Term|null
 */
function meit_post_category( $post = null ) {
	$cats = get_the_category( $post ? ( is_object( $post ) ? $post->ID : $post ) : 0 );
	if ( ! $cats ) {
		return null;
	}
	$default = (int) get_option( 'default_category' );
	foreach ( $cats as $cat ) {
		if ( (int) $cat->term_id !== $default ) {
			return $cat;
		}
	}
	return $cats[0];
}

/**
 * Überschriften (h2) im Artikel mit Sprungmarken versehen und als Inhaltsverzeichnis zurückgeben.
 *
 * @param string $html Gerenderter Inhalt (wird angepasst).
 * @return array Liste aus [ id, Text ].
 */
function meit_article_toc( &$html ) {
	$toc  = array();
	$used = array();
	$html = preg_replace_callback(
		'#<h2(\s[^>]*)?>(.*?)</h2>#si',
		function ( $m ) use ( &$toc, &$used ) {
			$attrs = isset( $m[1] ) ? $m[1] : '';
			$text  = trim( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $text ) {
				return $m[0];
			}
			if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $attrs, $id ) ) {
				$id = $id[1];
			} else {
				$base = sanitize_title( remove_accents( preg_replace( '/^\d+\.\s*/', '', $text ) ) );
				$base = $base ? $base : 'abschnitt';
				$id   = $base;
				$i    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $i++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$toc[]       = array( $id, $text );
			return '<h2' . $attrs . '>' . $m[2] . '</h2>';
		},
		$html
	);
	return $toc;
}

/**
 * Artikelkarte ausgeben.
 *
 * @param WP_Post $post    Beitrag.
 * @param array   $o       featured (bool), level (int), reveal (string), eager (bool),
 *                         compact (bool: Hinweis-Liste – am Handy nur ein kleines Vorschaubild, main.css).
 */
function meit_post_card( $post, $o = array() ) {
	$o     = wp_parse_args(
		$o,
		array(
			'featured' => false,
			'level'    => 2,
			'reveal'   => 'zoom',
			'eager'    => false,
			'compact'  => false,
			'wide'     => false, // Breite Karte über zwei Spalten, damit das Raster ohne Lücke aufgeht.
		)
	);
	$cat   = meit_post_category( $post );
	$url   = get_permalink( $post );
	$level = max( 2, min( 4, (int) $o['level'] ) );
	$class = 'post-card' . ( $o['featured'] ? ' post-card--featured' : ( $o['wide'] ? ' post-card--wide' : '' ) );
	?>
	<article class="<?php echo esc_attr( $class ); ?>"<?php echo $o['reveal'] ? ' data-reveal="' . esc_attr( $o['reveal'] ) . '"' : ''; ?>>
		<?php
		echo meit_post_thumb( // phpcs:ignore WordPress.Security.EscapeOutput
			$post,
			'post-card__media',
			array(
				'size'       => $o['featured'] ? 'meit-hero' : 'meit-card',
				'sizes'      => $o['featured'] ? '(min-width: 56.25em) 60vw, 100vw' : ( $o['compact'] ? '(min-width: 56.25em) 33vw, (max-width: 35em) 112px, 100vw' : '(min-width: 56.25em) 33vw, 100vw' ),
				'sizes_zoom' => $o['featured'] ? '(min-width: 56.25em) 100vw, 180vw' : ( $o['compact'] ? '(min-width: 56.25em) 60vw, (max-width: 35em) 420px, 180vw' : '(min-width: 56.25em) 60vw, 180vw' ),
				'loading'    => $o['eager'] ? 'eager' : 'lazy',
			)
		);
		?>
		<div class="post-card__body">
			<p class="post-card__meta">
				<?php if ( $cat ) : ?>
					<span class="post-card__cat"><?php echo esc_html( $cat->name ); ?></span>
				<?php endif; ?>
				<span><?php echo esc_html( meit_reading_time_text( $post ) ); ?></span>
			</p>
			<h<?php echo (int) $level; ?> class="post-card__title"><a class="post-card__link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h<?php echo (int) $level; ?>>
			<p class="post-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $post ) ) ); ?></p>
			<span class="post-card__more" aria-hidden="true"><?php esc_html_e( 'Weiterlesen', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		</div>
	</article>
	<?php
}

/**
 * Themen-Leiste (Kategorien mit Artikeln).
 */
function meit_blog_topics() {
	$cats = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( count( $cats ) < 2 ) {
		return;
	}
	$current = is_category() ? (int) get_queried_object_id() : 0;
	echo '<nav class="post-topics" aria-label="' . esc_attr__( 'Themen', 'meit' ) . '"><ul>';
	echo '<li><a href="' . esc_url( meit_blog_url() ) . '"' . ( $current ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'Alle Themen', 'meit' ) . '</a></li>';
	foreach ( $cats as $cat ) {
		printf(
			'<li><a href="%1$s"%2$s>%3$s <span>%4$d</span></a></li>',
			esc_url( get_category_link( $cat ) ),
			$current === (int) $cat->term_id ? ' aria-current="page"' : '',
			esc_html( $cat->name ),
			(int) $cat->count
		);
	}
	echo '</ul></nav>';
}

/**
 * Verwandte Artikel: zuerst gleiches Thema, dann die neuesten.
 *
 * @param WP_Post $post  Beitrag.
 * @param int     $count Anzahl.
 * @return WP_Post[]
 */
function meit_related_posts( $post, $count = 3 ) {
	$cat     = meit_post_category( $post );
	$exclude = array( $post->ID );
	$posts   = array();
	if ( $cat ) {
		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => $count,
				'cat'                 => $cat->term_id,
				'post__not_in'        => $exclude,
				'ignore_sticky_posts' => true,
			)
		);
	}
	if ( count( $posts ) < $count ) {
		$exclude = array_merge( $exclude, wp_list_pluck( $posts, 'ID' ) );
		$posts   = array_merge(
			$posts,
			get_posts(
				array(
					'post_type'           => 'post',
					'posts_per_page'      => $count - count( $posts ),
					'post__not_in'        => $exclude,
					'ignore_sticky_posts' => true,
				)
			)
		);
	}
	return $posts;
}

/* ---------- Leistungsseiten: passende Ratgeber-Artikel ---------- */

/**
 * Welche Ratgeber-Artikel zu welcher Seite passen: Seiten-Slug => Artikel-Slugs, der wichtigste zuerst.
 *
 * Die Zuordnung steckt im Theme und nicht im Seiteninhalt – so erscheinen die Hinweise ohne neuen
 * Import, und ein neuer Artikel taucht von selbst auf, sobald er veröffentlicht ist.
 * Anpassen über den Filter „meit_page_guides_map“.
 *
 * @return array
 */
function meit_page_guides_map() {
	$map = array(
		'services'                          => array( 'it-betreuer-finden', 'it-jahrescheck', 'windows-server-2016-support-ende' ),
		'windows-server-office-365'         => array( 'windows-server-2016-support-ende', 'microsoft-365-absichern', 'microsoft-365-backup' ),
		'ki-im-betrieb'                     => array( 'microsoft-365-absichern', 'ceo-fraud-rechnungsbetrug', 'it-offboarding-checkliste' ),
		'firewall-it-security'              => array( 'phishing-erkennen', 'zwei-faktor-anmeldung', 'ceo-fraud-rechnungsbetrug' ),
		'edr-mdr-soc'                       => array( 'phishing-erkennen', 'ceo-fraud-rechnungsbetrug', 'zwei-faktor-anmeldung' ),
		'cloud-backup-disaster-recovery'    => array( 'backup-3-2-1-regel', 'microsoft-365-backup', 'windows-server-2016-support-ende' ),
		'virtualisierung'                   => array( 'windows-server-2016-support-ende', 'backup-3-2-1-regel', 'it-betreuer-finden' ),
		'hardware-verkauf'                  => array( 'windows-10-support-ende', 'windows-server-2016-support-ende', 'it-jahrescheck' ),
		'it-fuer-ordinationen'              => array( 'backup-3-2-1-regel', 'phishing-erkennen', 'it-betreuer-finden' ),
		'neugruender'                       => array( 'it-betreuer-finden', 'microsoft-365-absichern', 'zwei-faktor-anmeldung' ),
		'it-risikoanalyse-fuer-unternehmen' => array( 'it-jahrescheck', 'backup-3-2-1-regel', 'microsoft-365-absichern' ),
		'it-betreuung-tennengau'            => array( 'it-betreuer-finden', 'it-jahrescheck', 'windows-server-2016-support-ende' ),
		'microsoft-365-check'               => array( 'microsoft-365-absichern', 'microsoft-365-backup', 'zwei-faktor-anmeldung' ),
		'netzwerk-check'                    => array( 'it-jahrescheck', 'it-offboarding-checkliste', 'zwei-faktor-anmeldung' ),
		'cyberversicherung'                 => array( 'zwei-faktor-anmeldung', 'backup-3-2-1-regel', 'ceo-fraud-rechnungsbetrug' ),
		'it-notfall'                        => array( 'phishing-erkennen', 'ceo-fraud-rechnungsbetrug', 'backup-3-2-1-regel' ),
		'privatkunden'                      => array( 'windows-10-support-ende', 'phishing-erkennen', 'zwei-faktor-anmeldung' ),
		'pc-laptop-service'                 => array( 'windows-10-support-ende', 'phishing-erkennen', 'backup-3-2-1-regel' ),
		'backup-datensicherheit'            => array( 'backup-3-2-1-regel', 'windows-10-support-ende', 'phishing-erkennen' ),
		'videoueberwachung-zuhause'         => array( 'videoueberwachung-erlaubt', 'zwei-faktor-anmeldung' ),
		// Selbsttests: der Artikel zum Thema als nächster Schritt.
		'it-sicherheitscheck'               => array( 'it-jahrescheck', 'zwei-faktor-anmeldung', 'backup-3-2-1-regel' ),
		'support-ende-check'                => array( 'windows-server-2016-support-ende', 'windows-10-support-ende', 'it-jahrescheck' ),
		'phishing-test'                     => array( 'phishing-erkennen', 'ceo-fraud-rechnungsbetrug', 'zwei-faktor-anmeldung' ),
		'passwort-check'                    => array( 'zwei-faktor-anmeldung', 'phishing-erkennen', 'it-offboarding-checkliste' ),
		'e-mail-check'                      => array( 'ceo-fraud-rechnungsbetrug', 'phishing-erkennen', 'microsoft-365-absichern' ),
		'backup-check'                      => array( 'backup-3-2-1-regel', 'microsoft-365-backup', 'it-jahrescheck' ),
		'nis2-check'                        => array( 'zwei-faktor-anmeldung', 'backup-3-2-1-regel', 'it-offboarding-checkliste' ),
	);
	return (array) apply_filters( 'meit_page_guides_map', $map );
}

/**
 * Passende, veröffentlichte Ratgeber-Artikel zu einer Seite.
 *
 * Leer, wenn es für die Seite keine Zuordnung gibt, die Hinweise dort ausgeblendet sind
 * (Seitenfeld „Ratgeber-Hinweise ausblenden“) oder die Seite selbst schon Artikel zeigt.
 *
 * @param WP_Post|int|null $post  Seite.
 * @param int              $count Höchstzahl.
 * @return WP_Post[]
 */
function meit_page_guides( $post = null, $count = 3 ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return array();
	}
	if ( get_post_meta( $post->ID, '_meit_hide_guides', true ) || has_block( 'meit/ratgeber', $post ) ) {
		return array();
	}
	$map   = meit_page_guides_map();
	$slugs = isset( $map[ $post->post_name ] ) ? array_values( array_filter( array_map( 'sanitize_title', (array) $map[ $post->post_name ] ) ) ) : array();
	$posts = array();
	if ( $slugs ) {
		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post_name__in'       => $slugs,
				'orderby'             => 'post_name__in',
				'posts_per_page'      => count( $slugs ),
				'ignore_sticky_posts' => true,
			)
		);
	}
	$posts = array_slice( $posts, 0, max( 1, (int) $count ) );
	return (array) apply_filters( 'meit_page_guides', $posts, $post );
}

/* ---------- Block „Ratgeber-Artikel“ ---------- */

/**
 * Block ausgeben: neueste Artikel als Karten.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_ratgeber( $a ) {
	$a     = wp_parse_args(
		$a,
		array(
			'count'    => 3,
			'category' => '',
			'title'    => '',
			'eyebrow'  => '',
			'link'     => true,
		)
	);
	$args  = array(
		'post_type'           => 'post',
		'posts_per_page'      => max( 1, min( 24, (int) $a['count'] ) ),
		'ignore_sticky_posts' => true,
	);
	if ( $a['category'] ) {
		$args['category_name'] = sanitize_title( $a['category'] );
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		// Ohne Artikel bleibt der Block auf der Website unsichtbar, im Editor gibt es einen Hinweis.
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			? '<p class="meit-ratgeber__empty">' . esc_html__( 'Ratgeber-Artikel: Sobald Beiträge veröffentlicht sind, erscheinen sie hier.', 'meit' ) . '</p>'
			: '';
	}
	ob_start();
	if ( $a['title'] ) {
		echo '<div class="meit-ratgeber__head">';
		if ( $a['eyebrow'] ) {
			echo '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>';
		}
		echo '<h2 class="meit-ratgeber__title">' . wp_kses( $a['title'], array( 'em' => array() ) ) . '</h2>';
		if ( $a['link'] ) {
			echo '<a class="meit-ratgeber__all" href="' . esc_url( meit_blog_url() ) . '">' . esc_html__( 'Alle Artikel', 'meit' ) . meit_icon( 'arrow-right' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
	echo '<div class="post-grid">';
	foreach ( $posts as $post ) {
		meit_post_card(
			$post,
			array(
				'level'   => $a['title'] ? 3 : 2,
				'reveal'  => 'zoom',
				'compact' => true,
			)
		);
	}
	echo '</div>';
	$attrs = function_exists( 'get_block_wrapper_attributes' )
		? get_block_wrapper_attributes( array( 'class' => 'meit-ratgeber' ) )
		: 'class="meit-ratgeber"';
	return '<div ' . $attrs . '>' . ob_get_clean() . '</div>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/ratgeber',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'count'    => array(
						'type'    => 'number',
						'default' => 3,
					),
					'category' => array(
						'type'    => 'string',
						'default' => '',
					),
					'title'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'eyebrow'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'link'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_ratgeber',
			)
		);
	}
);

/* ---------- Aufräumen ---------- */

// Menüpunkte zur Artikel-Übersicht ausblenden, solange kein Artikel veröffentlicht ist.
add_filter(
	'wp_nav_menu_objects',
	function ( $items ) {
		$blog = meit_blog_page_id();
		if ( ! $blog || meit_blog_has_posts() ) {
			return $items;
		}
		return array_values(
			array_filter(
				$items,
				function ( $item ) use ( $blog ) {
					return ! ( 'page' === $item->object && (int) $item->object_id === $blog );
				}
			)
		);
	}
);

// Autorenarchive verraten Benutzernamen und sind hier überflüssig: weiter zur Über-uns-Seite.
add_action(
	'template_redirect',
	function () {
		if ( ! is_author() || ! function_exists( 'meit_seo_fallback_enabled' ) || ! meit_seo_fallback_enabled() ) {
			return;
		}
		$about = meit_page_by_slug( 'about' );
		wp_safe_redirect( $about ? get_permalink( $about ) : home_url( '/' ), 301 );
		exit;
	}
);

// „Kategorie:“ vor dem Archivtitel weglassen.
add_filter(
	'get_the_archive_title_prefix',
	function ( $prefix ) {
		return is_category() ? '' : $prefix;
	}
);

// Auszüge: kurz und ohne „[…]“.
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

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( 'post' ) ) {
			$classes[] = 'is-article';
		}
		if ( is_home() || is_category() ) {
			$classes[] = 'is-ratgeber';
		}
		return $classes;
	}
);

// Themen-Seiten im Titel als Teil des Ratgebers kennzeichnen.
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_category() && ! empty( $parts['title'] ) ) {
			/* translators: %s: Thema */
			$parts['title'] = sprintf( __( '%s – IT-Ratgeber', 'meit' ), $parts['title'] );
		}
		return $parts;
	}
);
