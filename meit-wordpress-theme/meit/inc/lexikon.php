<?php
/**
 * IT-Lexikon.
 *
 * - Begriffe als eigener Inhaltstyp „IT-Lexikon“ im Admin (Titel = Begriff, „Kurz erklärt“,
 *   ausführlicher Text, andere Schreibweisen, passende Seite).
 * - Block „IT-Lexikon (A–Z)“ mit Buchstaben-Leiste, Suchfeld und strukturierten Daten
 *   (DefinedTermSet) für Google und KI-Suchmaschinen.
 * - Erklärungen im Text: Kommt ein Begriff auf einer Seite vor, wird er beim ersten Auftreten
 *   unterstrichen; ein Klick (oder Überfahren mit der Maus) zeigt die Kurz-Erklärung.
 *   Abschaltbar im Customizer (ME-IT: Funktionen) oder per Filter meit_lexikon_tips.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

const MEIT_LEX_TYPE = 'meit_begriff';

/* ---------- Inhaltstyp ---------- */

add_action(
	'init',
	function () {
		register_post_type(
			MEIT_LEX_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'IT-Lexikon', 'meit' ),
					'singular_name'      => __( 'Begriff', 'meit' ),
					'menu_name'          => __( 'IT-Lexikon', 'meit' ),
					'all_items'          => __( 'Alle Begriffe', 'meit' ),
					'add_new'            => __( 'Neuer Begriff', 'meit' ),
					'add_new_item'       => __( 'Neuen Begriff anlegen', 'meit' ),
					'edit_item'          => __( 'Begriff bearbeiten', 'meit' ),
					'new_item'           => __( 'Neuer Begriff', 'meit' ),
					'search_items'       => __( 'Begriffe durchsuchen', 'meit' ),
					'not_found'          => __( 'Noch keine Begriffe. Unter Design → ME-IT Inhalte lassen sich die fertigen Begriffe einspielen.', 'meit' ),
					'not_found_in_trash' => __( 'Keine Begriffe im Papierkorb.', 'meit' ),
					'item_published'     => __( 'Begriff veröffentlicht.', 'meit' ),
					'item_updated'       => __( 'Begriff aktualisiert.', 'meit' ),
				),
				'description'         => __( 'Fachbegriffe für das IT-Lexikon und die Erklärungen im Text.', 'meit' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-book-alt',
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'revisions' ),
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}
);

/**
 * Daten eines Begriffs als Array.
 *
 * @param WP_Post $p Begriff.
 * @return array
 */
function meit_lexikon_term_data( $p ) {
	$also  = array_values( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $p->ID, '_meit_term_also', true ) ) ) ) );
	$link  = (int) get_post_meta( $p->ID, '_meit_term_link', true );
	$lpost = $link ? get_post( $link ) : null;
	$valid = $lpost && 'publish' === $lpost->post_status && in_array( $lpost->post_type, array( 'page', 'post' ), true );
	return array(
		'id'         => (int) $p->ID,
		'slug'       => $p->post_name ? $p->post_name : sanitize_title( $p->post_title ),
		'title'      => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
		'also'       => $also,
		'short'      => trim( meit_stichtag_inline( (string) $p->post_excerpt, meit_stichtag_real_today() ) ),
		'text'       => trim( meit_stichtag_content( $p->post_content ) ),
		'link_id'    => $valid ? (int) $lpost->ID : 0,
		'link_url'   => $valid ? get_permalink( $lpost ) : '',
		'link_title' => $valid ? meit_lexikon_link_title( $lpost ) : '',
		'tip'        => '1' !== get_post_meta( $p->ID, '_meit_term_notip', true ),
	);
}

/**
 * Kurzer Name einer verlinkten Seite (Menü-Titel aus dem Leistungskatalog, sonst Seitentitel).
 *
 * @param WP_Post $p Seite oder Artikel.
 * @return string
 */
function meit_lexikon_link_title( $p ) {
	$catalog = function_exists( 'meit_service_catalog' ) ? meit_service_catalog() : array();
	if ( 'page' === $p->post_type && isset( $catalog[ $p->post_name ] ) ) {
		return $catalog[ $p->post_name ][0];
	}
	$t = html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' );
	// Lange Artikeltitel kürzen: „Phishing erkennen: 8 Warnzeichen – …“ → „Phishing erkennen“.
	$t = preg_replace( '/\s*[:–—].*$/u', '', $t );
	return $t;
}

/**
 * Alle veröffentlichten Begriffe, alphabetisch (zwischengespeichert).
 *
 * @return array
 */
function meit_lexikon_terms() {
	static $terms = null;
	if ( null !== $terms ) {
		return $terms;
	}
	$cached = get_transient( 'meit_lexikon' );
	if ( is_array( $cached ) && isset( $cached['v'] ) && 1 === $cached['v'] ) {
		$terms = $cached['terms'];
		return $terms;
	}
	$posts = get_posts(
		array(
			'post_type'        => MEIT_LEX_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => 400,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$terms = array_map( 'meit_lexikon_term_data', $posts );
	usort(
		$terms,
		function ( $a, $b ) {
			return strcasecmp( remove_accents( $a['title'] ), remove_accents( $b['title'] ) );
		}
	);
	set_transient(
		'meit_lexikon',
		array(
			'v'     => 1,
			'terms' => $terms,
		),
		DAY_IN_SECONDS
	);
	return $terms;
}

/**
 * Zwischenspeicher leeren (Begriffe, Seitentitel und Adressen können sich ändern).
 */
function meit_lexikon_flush() {
	delete_transient( 'meit_lexikon' );
	delete_transient( 'meit_lexikon_page' );
}
add_action( 'save_post', 'meit_lexikon_flush' );
add_action( 'deleted_post', 'meit_lexikon_flush' );
add_action( 'trashed_post', 'meit_lexikon_flush' );
add_action( 'untrashed_post', 'meit_lexikon_flush' );
add_action( 'switch_theme', 'meit_lexikon_flush' );

/**
 * Die Seite mit dem Lexikon-Block (Slug it-lexikon oder erste Seite mit dem Block).
 *
 * @return WP_Post|null
 */
function meit_lexikon_page() {
	static $page = false;
	if ( false !== $page ) {
		return $page;
	}
	$id = get_transient( 'meit_lexikon_page' );
	if ( false === $id ) {
		$p = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( (string) apply_filters( 'meit_lexikon_page_slug', 'it-lexikon' ) ) : null;
		if ( ! $p || false === strpos( (string) $p->post_content, '<!-- wp:meit/lexikon' ) ) {
			global $wpdb;
			$found = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%<!-- wp:meit/lexikon%' ORDER BY menu_order, ID LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$p     = $found ? get_post( $found ) : $p;
		}
		$id = $p ? (int) $p->ID : 0;
		set_transient( 'meit_lexikon_page', $id, DAY_IN_SECONDS );
	}
	$page = $id ? get_post( (int) $id ) : null;
	if ( $page && 'publish' !== $page->post_status ) {
		$page = null;
	}
	return $page;
}

/**
 * Adresse eines Begriffs im Lexikon.
 *
 * @param array $term Begriff.
 * @return string
 */
function meit_lexikon_term_url( $term ) {
	$page = meit_lexikon_page();
	return $page ? get_permalink( $page ) . '#begriff-' . $term['slug'] : '';
}

/**
 * Schreibweisen eines Begriffs, die im Lexikon als „Auch:“ erscheinen
 * (ohne reine Mehrzahl- oder Wortverlängerungen wie „Phishing-Mails“).
 *
 * @param array $term Begriff.
 * @return array
 */
function meit_lexikon_display_aliases( $term ) {
	$shown = array();
	foreach ( $term['also'] as $alias ) {
		$skip = 0 === mb_stripos( $alias, $term['title'] );
		foreach ( $shown as $s ) {
			if ( 0 === mb_stripos( $alias, $s ) ) {
				$skip = true;
			}
		}
		if ( ! $skip ) {
			$shown[] = $alias;
		}
	}
	return $shown;
}

/**
 * Anfangsbuchstabe für die A–Z-Gruppen (Ziffern unter „0–9“).
 *
 * @param string $title Begriff.
 * @return string
 */
function meit_lexikon_letter( $title ) {
	$first = mb_strtoupper( mb_substr( remove_accents( $title ), 0, 1 ) );
	return preg_match( '/[A-Z]/', $first ) ? $first : '0–9';
}

/* ---------- Bearbeiten im Admin ---------- */

add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		return MEIT_LEX_TYPE === $post->post_type ? __( 'Begriff, z. B. Phishing', 'meit' ) : $text;
	},
	10,
	2
);

// „Kurz erklärt“ direkt unter dem Titel – das wichtigste Feld.
add_action(
	'edit_form_after_title',
	function ( $post ) {
		if ( MEIT_LEX_TYPE !== $post->post_type ) {
			return;
		}
		?>
		<div class="meit-term-edit" style="margin:1.4rem 0 1.6rem">
			<label for="meit-term-short" style="display:block;margin-bottom:.4rem;font-size:14px;font-weight:600"><?php esc_html_e( 'Kurz erklärt', 'meit' ); ?></label>
			<textarea id="meit-term-short" name="excerpt" rows="3" style="width:100%;font-size:15px;line-height:1.5" maxlength="400" placeholder="<?php esc_attr_e( 'Ein bis zwei Sätze, die auch ohne Vorwissen verständlich sind.', 'meit' ); ?>"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Erscheint im Lexikon hervorgehoben, im Erklär-Kästchen auf den anderen Seiten und als Beschreibung für Google. Höchstens etwa 300 Zeichen.', 'meit' ); ?></p>
			<h2 style="margin:1.6rem 0 0;padding:0;font-size:14px;font-weight:600"><?php esc_html_e( 'Ausführlich (optional)', 'meit' ); ?></h2>
			<p class="description" style="margin:.2rem 0 0"><?php esc_html_e( 'Zwei, drei Absätze mit Beispielen – erscheint nur auf der Lexikon-Seite.', 'meit' ); ?></p>
		</div>
		<?php
	}
);

add_action(
	'add_meta_boxes_' . MEIT_LEX_TYPE,
	function () {
		add_meta_box( 'meit_term_settings', __( 'Lexikon-Einstellungen', 'meit' ), 'meit_lexikon_meta_box', MEIT_LEX_TYPE, 'side', 'high' );
	}
);

/**
 * Seitenleiste: Schreibweisen, passende Seite, Erklärung im Text.
 *
 * @param WP_Post $post Begriff.
 */
function meit_lexikon_meta_box( $post ) {
	wp_nonce_field( 'meit_term_save', 'meit_term_nonce' );
	$also  = (string) get_post_meta( $post->ID, '_meit_term_also', true );
	$link  = (int) get_post_meta( $post->ID, '_meit_term_link', true );
	$notip = '1' === get_post_meta( $post->ID, '_meit_term_notip', true );
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 100,
		)
	);
	?>
	<p><label for="meit-term-also"><strong><?php esc_html_e( 'Andere Schreibweisen', 'meit' ); ?></strong></label><br>
	<input type="text" id="meit-term-also" name="meit_term_also" value="<?php echo esc_attr( $also ); ?>" style="width:100%" placeholder="<?php esc_attr_e( 'z. B. Phishing-Mail, Phishing-Mails', 'meit' ); ?>"></p>
	<p class="description" style="margin-top:-.4rem"><?php esc_html_e( 'Mit Komma getrennt. Auch Mehrzahl und Abkürzungen – so wird der Begriff im Text gefunden. Groß-/Kleinschreibung zählt.', 'meit' ); ?></p>

	<p><label for="meit-term-link"><strong><?php esc_html_e( 'Passende Seite', 'meit' ); ?></strong></label><br>
	<select id="meit-term-link" name="meit_term_link" style="width:100%">
		<option value="0"><?php esc_html_e( '– keine –', 'meit' ); ?></option>
		<optgroup label="<?php esc_attr_e( 'Seiten', 'meit' ); ?>">
			<?php foreach ( $pages as $p ) : ?>
				<option value="<?php echo (int) $p->ID; ?>" <?php selected( $link, $p->ID ); ?>><?php echo esc_html( get_the_title( $p ) ); ?></option>
			<?php endforeach; ?>
		</optgroup>
		<?php if ( $posts ) : ?>
			<optgroup label="<?php esc_attr_e( 'Ratgeber-Artikel', 'meit' ); ?>">
				<?php foreach ( $posts as $p ) : ?>
					<option value="<?php echo (int) $p->ID; ?>" <?php selected( $link, $p->ID ); ?>><?php echo esc_html( get_the_title( $p ) . ( 'publish' !== $p->post_status ? ' (' . __( 'Entwurf', 'meit' ) . ')' : '' ) ); ?></option>
				<?php endforeach; ?>
			</optgroup>
		<?php endif; ?>
	</select></p>
	<p class="description" style="margin-top:-.4rem"><?php esc_html_e( 'Wird als „Mehr dazu“ verlinkt – nur, solange die Seite veröffentlicht ist.', 'meit' ); ?></p>

	<p><label><input type="checkbox" name="meit_term_tip" value="1" <?php checked( ! $notip ); ?>> <?php esc_html_e( 'Auf anderen Seiten im Text erklären', 'meit' ); ?></label></p>
	<?php
}

add_action(
	'save_post_' . MEIT_LEX_TYPE,
	function ( $post_id ) {
		if ( ! isset( $_POST['meit_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['meit_term_nonce'] ), 'meit_term_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$also = isset( $_POST['meit_term_also'] ) ? sanitize_text_field( wp_unslash( $_POST['meit_term_also'] ) ) : '';
		update_post_meta( $post_id, '_meit_term_also', $also );
		update_post_meta( $post_id, '_meit_term_link', isset( $_POST['meit_term_link'] ) ? absint( $_POST['meit_term_link'] ) : 0 );
		if ( empty( $_POST['meit_term_tip'] ) ) {
			update_post_meta( $post_id, '_meit_term_notip', '1' );
		} else {
			delete_post_meta( $post_id, '_meit_term_notip' );
		}
	}
);

// Liste im Admin: alphabetisch, mit Kurz-Erklärung und Link ins Lexikon.
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && MEIT_LEX_TYPE === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
		}
	}
);

add_filter(
	'manage_' . MEIT_LEX_TYPE . '_posts_columns',
	function ( $cols ) {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['title']      = __( 'Begriff', 'meit' );
				$out['meit_short'] = __( 'Kurz erklärt', 'meit' );
				$out['meit_link']  = __( 'Passende Seite', 'meit' );
			}
		}
		unset( $out['date'] );
		return $out;
	}
);

add_action(
	'manage_' . MEIT_LEX_TYPE . '_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'meit_short' === $col ) {
			echo esc_html( wp_trim_words( (string) get_post_field( 'post_excerpt', $post_id ), 22, ' …' ) );
		} elseif ( 'meit_link' === $col ) {
			$link = (int) get_post_meta( $post_id, '_meit_term_link', true );
			echo $link && get_post( $link ) ? esc_html( get_the_title( $link ) ) : '–';
		}
	},
	10,
	2
);

add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( MEIT_LEX_TYPE === $post->post_type && 'publish' === $post->post_status ) {
			$url = meit_lexikon_term_url( meit_lexikon_term_data( $post ) );
			if ( $url ) {
				$actions['view'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Im Lexikon ansehen', 'meit' ) . '</a>';
			}
		}
		return $actions;
	},
	10,
	2
);

/* ---------- Block „IT-Lexikon (A–Z)“ ---------- */

/**
 * Lexikon ausgeben.
 *
 * @param array $a Block-Attribute.
 * @return string
 */
function meit_render_lexikon( $a ) {
	$a     = wp_parse_args(
		(array) $a,
		array(
			'search' => true,
		)
	);
	$terms = meit_lexikon_terms();
	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'meit-lex' ) ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-lex"';
	}

	if ( ! $terms ) {
		if ( current_user_can( 'edit_pages' ) ) {
			return '<div ' . $attrs . '><p class="meit-lex__empty">' . sprintf(
				/* translators: %s: Link */
				esc_html__( 'Noch keine Begriffe vorhanden. Begriffe anlegen unter %s – oder die fertigen Begriffe unter Design → ME-IT Inhalte einspielen.', 'meit' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . MEIT_LEX_TYPE ) ) . '">' . esc_html__( 'IT-Lexikon', 'meit' ) . '</a>'
			) . '</p></div>';
		}
		return '';
	}

	$page_id  = get_the_ID();
	$page_url = $page_id ? get_permalink( $page_id ) : '';
	$groups   = array();
	foreach ( $terms as $t ) {
		$groups[ meit_lexikon_letter( $t['title'] ) ][] = $t;
	}
	$letters = array_merge( array( '0–9' ), range( 'A', 'Z' ) );
	$can     = current_user_can( 'edit_pages' );
	$contact = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'contact' ) : null;
	$norm    = function ( $s ) {
		return function_exists( 'meit_search_norm' ) ? meit_search_norm( $s ) : mb_strtolower( $s );
	};

	ob_start();
	?>
	<div <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-meit-lex id="lexikon">
		<div class="meit-lex__bar">
			<?php if ( $a['search'] ) : ?>
				<div class="meit-lex__search" hidden data-lex-search>
					<?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<label class="screen-reader-text" for="meit-lex-input"><?php esc_html_e( 'Begriff suchen', 'meit' ); ?></label>
					<input id="meit-lex-input" type="search" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Begriff suchen …', 'meit' ); ?>" data-lex-input>
				</div>
			<?php endif; ?>
			<nav class="meit-lex__az" aria-label="<?php esc_attr_e( 'Begriffe nach Anfangsbuchstabe', 'meit' ); ?>">
				<?php
				foreach ( $letters as $l ) {
					$id = 'lexikon-' . ( '0–9' === $l ? '0-9' : strtolower( $l ) );
					if ( isset( $groups[ $l ] ) ) {
						echo '<a href="#' . esc_attr( $id ) . '" data-lex-letter="' . esc_attr( $id ) . '">' . esc_html( $l ) . '</a>';
					} elseif ( '0–9' !== $l ) {
						echo '<span aria-hidden="true">' . esc_html( $l ) . '</span>';
					}
				}
				?>
			</nav>
		</div>
		<p class="meit-lex__status" role="status" aria-live="polite" data-lex-status></p>
		<div class="meit-lex__none" hidden data-lex-none>
			<p><?php esc_html_e( 'Dazu steht noch nichts im Lexikon.', 'meit' ); ?>
			<?php if ( $contact ) : ?>
				<a href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php esc_html_e( 'Fragen Sie uns einfach, wir erklären es gern.', 'meit' ); ?></a>
			<?php endif; ?></p>
		</div>
		<?php foreach ( $letters as $l ) : ?>
			<?php
			if ( ! isset( $groups[ $l ] ) ) {
				continue;
			}
			$gid = 'lexikon-' . ( '0–9' === $l ? '0-9' : strtolower( $l ) );
			?>
			<section class="meit-lex__group" id="<?php echo esc_attr( $gid ); ?>" aria-labelledby="<?php echo esc_attr( $gid ); ?>-h" data-lex-group>
				<h2 class="meit-lex__letter" id="<?php echo esc_attr( $gid ); ?>-h"><?php echo esc_html( $l ); ?></h2>
				<div class="meit-lex__list">
					<?php
					foreach ( $groups[ $l ] as $t ) :
						$aliases = meit_lexikon_display_aliases( $t );
						$hay     = $norm( $t['title'] . ' ' . implode( ' ', $t['also'] ) );
						$more    = $norm( $t['short'] . ' ' . wp_strip_all_tags( $t['text'] ) );
						?>
						<article class="meit-lex__term" id="begriff-<?php echo esc_attr( $t['slug'] ); ?>" data-lex-term data-k="<?php echo esc_attr( $hay ); ?>" data-m="<?php echo esc_attr( $more ); ?>">
							<h3 class="meit-lex__title"><a class="meit-lex__anchor" href="#begriff-<?php echo esc_attr( $t['slug'] ); ?>"><?php echo esc_html( $t['title'] ); ?></a></h3>
							<?php if ( $aliases ) : ?>
								<p class="meit-lex__also"><?php echo esc_html__( 'Auch:', 'meit' ) . ' ' . esc_html( implode( ' · ', $aliases ) ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $t['short'] ) : ?>
								<p class="meit-lex__short"><?php echo esc_html( $t['short'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $t['text'] ) : ?>
								<div class="meit-lex__text"><?php echo wp_kses_post( wpautop( $t['text'] ) ); ?></div>
							<?php endif; ?>
							<?php if ( $t['link_url'] && (int) $t['link_id'] !== (int) $page_id ) : ?>
								<p class="meit-lex__more"><a href="<?php echo esc_url( $t['link_url'] ); ?>"><?php echo esc_html( sprintf( /* translators: %s: Seite */ __( 'Mehr dazu: %s', 'meit' ), $t['link_title'] ) ); ?> <span aria-hidden="true">→</span></a></p>
							<?php endif; ?>
							<?php if ( $can ) : ?>
								<p class="meit-lex__edit"><a href="<?php echo esc_url( get_edit_post_link( $t['id'], 'raw' ) ); ?>"><?php esc_html_e( 'Begriff bearbeiten', 'meit' ); ?></a></p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
		<?php
		if ( meit_opt( 'schema' ) && $page_url ) {
			$set   = $page_url . '#lexikon';
			$items = array();
			foreach ( $terms as $t ) {
				$item = array(
					'@type'            => 'DefinedTerm',
					'@id'              => $page_url . '#begriff-' . $t['slug'],
					'name'             => $t['title'],
					'description'      => $t['short'],
					'url'              => $page_url . '#begriff-' . $t['slug'],
					'inDefinedTermSet' => $set,
				);
				$alt  = meit_lexikon_display_aliases( $t );
				if ( $alt ) {
					$item['alternateName'] = $alt;
				}
				$items[] = $item;
			}
			$data = array(
				'@context'       => 'https://schema.org',
				'@type'          => 'DefinedTermSet',
				'@id'            => $set,
				'name'           => wp_strip_all_tags( get_the_title( $page_id ) ),
				'url'            => $page_url,
				'inLanguage'     => meit_opt( 'lang_at' ) ? 'de-AT' : 'de',
				'publisher'      => array( '@id' => home_url( '/#business' ) ),
				'hasDefinedTerm' => $items,
			);
			echo '<script type="application/ld+json"' . meit_rcb_skip_attr() . '>' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
		}
		?>
	</div>
	<?php
	return (string) ob_get_clean();
}

add_action(
	'init',
	function () {
		register_block_type(
			'meit/lexikon',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'search' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_lexikon',
			)
		);
	}
);

/* ---------- Erklärungen im Text ---------- */

/**
 * Begriffe, die im Inhalt der aktuellen Seite vorkommen (für die Erklär-Kästchen).
 *
 * @return array Liste für das Skript (leer = keine Erklärungen auf dieser Seite).
 */
function meit_lexikon_tips_for_page() {
	if ( ! is_singular( array( 'page', 'post' ) ) || is_customize_preview() ) {
		return array();
	}
	$post = get_queried_object();
	$lex  = meit_lexikon_page();
	if ( ! $post instanceof WP_Post || ! $lex || (int) $lex->ID === (int) $post->ID || ! meit_opt( 'lexikon_tips' ) || post_password_required( $post ) ) {
		return array();
	}
	if ( 'page-templates/template-legal.php' === get_page_template_slug( $post ) || has_block( 'meit/lexikon', $post ) ) {
		return array();
	}
	if ( ! apply_filters( 'meit_lexikon_tips', true, $post ) ) {
		return array();
	}
	$text = html_entity_decode( wp_strip_all_tags( preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#si', ' ', meit_stichtag_content( $post->post_content, true ) ) ), ENT_QUOTES, 'UTF-8' );
	if ( '' === trim( $text ) ) {
		return array();
	}
	$out = array();
	foreach ( meit_lexikon_terms() as $t ) {
		// Kein Kästchen auf der Seite, die den Begriff selbst ausführlich behandelt.
		if ( ! $t['tip'] || '' === $t['short'] || (int) $t['link_id'] === (int) $post->ID ) {
			continue;
		}
		$aliases = array_values( array_unique( array_merge( array( $t['title'] ), $t['also'] ) ) );
		$hit     = false;
		foreach ( $aliases as $alias ) {
			if ( preg_match( '/(?<![\p{L}\p{N}-])' . preg_quote( $alias, '/' ) . '(?![\p{L}\p{N}])/u', $text ) ) {
				$hit = true;
				break;
			}
		}
		if ( ! $hit ) {
			continue;
		}
		$item = array(
			's' => $t['slug'],
			't' => $t['title'],
			'a' => $aliases,
			'd' => $t['short'],
			'u' => meit_lexikon_term_url( $t ),
		);
		if ( $t['link_url'] ) {
			$item['l']  = $t['link_url'];
			$item['lt'] = $t['link_title'];
		}
		$out[] = $item;
	}
	return $out;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$post    = is_singular() ? get_queried_object() : null;
		$has_lex = $post instanceof WP_Post && has_block( 'meit/lexikon', $post );
		$tips    = $has_lex ? array() : meit_lexikon_tips_for_page();
		if ( ! $has_lex && ! $tips ) {
			return;
		}
		wp_enqueue_style( 'meit-lexikon', MEIT_URI . '/assets/css/lexikon.css', array( 'meit-main' ), meit_asset_version( 'assets/css/lexikon.css' ) );
		if ( ! $has_lex ) {
			// Nur Erklär-Kästchen: Die markiert erst lexikon.js (später) – die Stile dürfen das erste Bild nicht aufhalten.
			wp_style_add_data( 'meit-lexikon', 'meit_async', true );
		}
		wp_enqueue_script(
			'meit-lexikon',
			MEIT_URI . '/assets/js/lexikon.js',
			array(),
			meit_asset_version( 'assets/js/lexikon.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		if ( ! $has_lex ) {
			meit_script_late( 'meit-lexikon' );
		}
		wp_localize_script(
			'meit-lexikon',
			'meitLex',
			array(
				'terms' => $tips,
				'max'   => (int) apply_filters( 'meit_lexikon_max_tips', 6 ),
				'i18n'  => array(
					'kicker'  => __( 'IT-Lexikon', 'meit' ),
					'read'    => __( 'Im Lexikon lesen', 'meit' ),
					'more'    => __( 'Mehr dazu:', 'meit' ),
					'close'   => __( 'Schließen', 'meit' ),
					'explain' => __( 'Erklärung:', 'meit' ),
					/* translators: %d: Anzahl */
					'count'   => __( '%d Begriffe', 'meit' ),
					'one'     => __( '1 Begriff', 'meit' ),
					'none'    => __( 'Kein Begriff gefunden', 'meit' ),
				),
			)
		);
	},
	30
);

// Stile ohne Einfluss auf das erste Bild nachladen (Erklär-Kästchen im Text).
add_filter(
	'style_loader_tag',
	function ( $tag, $handle ) {
		if ( 'meit-lexikon' !== $handle || ! wp_styles()->get_data( $handle, 'meit_async' ) ) {
			return $tag;
		}
		return str_replace( " media='all'", " media='print' onload=\"this.media='all'\"", $tag );
	},
	10,
	2
);

/* ---------- Schnellsuche ---------- */

add_filter(
	'meit_search_items',
	function ( $items ) {
		if ( ! meit_lexikon_page() ) {
			return $items;
		}
		foreach ( meit_lexikon_terms() as $t ) {
			$items[] = array(
				't'   => $t['title'],
				'd'   => function_exists( 'meit_chat_cut' ) ? meit_chat_cut( $t['short'], 150 ) : mb_substr( $t['short'], 0, 150 ),
				'u'   => meit_lexikon_term_url( $t ),
				'k'   => 'Begriff',
				'p'   => __( 'IT-Lexikon', 'meit' ),
				'i'   => 'book',
				'key' => function_exists( 'meit_search_norm' ) ? meit_search_norm( implode( ' ', $t['also'] ) ) : '',
			);
		}
		return $items;
	}
);
