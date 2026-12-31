<?php
/**
 * Ergebnisse der Website-Suche: passende Begriffe aus dem IT-Lexikon, darunter die Treffer als Liste.
 * Ohne Treffer gibt es Vorschläge statt einer leeren Seite.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_query = trim( (string) get_search_query( false ) );
$meit_terms = '' !== $meit_query ? meit_search_lexikon_hits( $meit_query ) : array();
$meit_hits  = '' !== $meit_query && have_posts();
?>
<section class="section search-page">
	<?php if ( $meit_terms ) : ?>
		<div class="search-terms">
			<?php foreach ( $meit_terms as $meit_term ) : ?>
				<aside class="search-term" aria-label="<?php esc_attr_e( 'Aus dem IT-Lexikon', 'meit' ); ?>">
					<p class="search-term__kicker"><?php echo meit_icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Kurz erklärt · IT-Lexikon', 'meit' ); ?></p>
					<h2 class="search-term__title"><?php echo esc_html( $meit_term['title'] ); ?></h2>
					<p class="search-term__text"><?php echo esc_html( $meit_term['short'] ); ?></p>
					<p class="search-term__links">
						<a href="<?php echo esc_url( meit_lexikon_term_url( $meit_term ) ); ?>"><?php esc_html_e( 'Im IT-Lexikon nachlesen', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						<?php if ( $meit_term['link_url'] ) : ?>
							<a href="<?php echo esc_url( $meit_term['link_url'] ); ?>">
								<?php
								/* translators: %s: Titel der passenden Seite */
								echo esc_html( sprintf( __( 'Passend dazu: %s', 'meit' ), $meit_term['link_title'] ) );
								echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput
								?>
							</a>
						<?php endif; ?>
					</p>
				</aside>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $meit_hits ) : ?>
		<ol class="search-list">
			<?php
			while ( have_posts() ) :
				the_post();
				$meit_meta = meit_search_hit_meta( get_post() );
				?>
				<li class="search-hit">
					<?php
					$meit_thumb = 'post' === get_post_type() ? meit_post_thumb(
						get_post(),
						'search-hit__thumb',
						array(
							'sizes'      => '96px',
							'sizes_zoom' => '280px',
							'tag'        => 'span',
						)
					) : '';
					if ( $meit_thumb ) {
						echo $meit_thumb; // phpcs:ignore WordPress.Security.EscapeOutput
					} else {
						echo '<span class="search-hit__icon" aria-hidden="true">' . meit_icon( $meit_meta['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
					<div class="search-hit__body">
						<p class="search-hit__kind"><?php echo esc_html( $meit_meta['kind'] ); ?></p>
						<h2 class="search-hit__title"><a href="<?php the_permalink(); ?>"><?php echo meit_search_mark( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ), $meit_query ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></h2>
						<?php if ( '' !== $meit_meta['text'] ) : ?>
							<p class="search-hit__text"><?php echo meit_search_mark( $meit_meta['text'], $meit_query ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
					</div>
					<span class="search-hit__arrow" aria-hidden="true"><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</li>
			<?php endwhile; ?>
		</ol>
		<?php
		the_posts_pagination(
			array(
				'prev_text' => __( 'Zurück', 'meit' ),
				'next_text' => __( 'Weiter', 'meit' ),
				// Fest auf Deutsch, damit die Vorlese-Überschrift nicht von der eingestellten WordPress-Sprache abhängt.
				'screen_reader_text' => __( 'Seitennavigation', 'meit' ),
				'aria_label'         => __( 'Seiten', 'meit' ),
			)
		);
		?>
	<?php else : ?>
		<?php
		$meit_blog  = function_exists( 'meit_blog_url' ) ? meit_blog_url() : '';
		$meit_lex   = function_exists( 'meit_lexikon_page' ) ? meit_lexikon_page() : null;
		$meit_links = array();
		$meit_page  = meit_page_by_slug( 'services' );
		if ( $meit_page ) {
			$meit_links[] = array( 'layers', __( 'Leistungen', 'meit' ), __( 'Betreuung, Server, Netzwerk, Sicherheit und Backup.', 'meit' ), get_permalink( $meit_page ) );
		}
		if ( $meit_blog ) {
			$meit_links[] = array( 'graduation', __( 'Ratgeber', 'meit' ), __( 'Fachartikel, verständlich erklärt.', 'meit' ), $meit_blog );
		}
		if ( $meit_lex ) {
			$meit_links[] = array( 'book', __( 'IT-Lexikon', 'meit' ), __( 'Fachbegriffe in ein, zwei Sätzen.', 'meit' ), get_permalink( $meit_lex ) );
		}
		$meit_page = meit_page_by_slug( 'it-sicherheit-testen' );
		if ( $meit_page ) {
			$meit_links[] = array( 'sparkles', __( 'Kostenlose IT-Tools', 'meit' ), __( 'Selbsttests ohne Anmeldung.', 'meit' ), get_permalink( $meit_page ) );
		}
		$meit_page = meit_page_by_slug( 'it-notfall' );
		if ( $meit_page ) {
			$meit_links[] = array( 'alert', __( 'IT-Notfall', 'meit' ), __( 'Sofortmaßnahmen und direkte Hilfe.', 'meit' ), get_permalink( $meit_page ) );
		}
		$meit_page = meit_page_by_slug( 'contact' );
		if ( $meit_page ) {
			$meit_links[] = array( 'message', __( 'Kontakt', 'meit' ), __( 'Anrufen, schreiben, Termin anfragen.', 'meit' ), get_permalink( $meit_page ) );
		}
		$meit_buttons = array( array( meit_opt( 'phone' ), meit_phone_href(), 'primary phone' ) );
		if ( function_exists( 'meit_chat_active' ) && meit_chat_active() ) {
			$meit_buttons[] = array( __( 'KI-Assistent fragen', 'meit' ), '#ki-assistent', 'ghost needs-js' );
		}
		?>
		<div class="search-empty">
			<?php if ( '' === $meit_query ) : ?>
				<h2 class="search-empty__title"><?php esc_html_e( 'Wonach suchen Sie?', 'meit' ); ?></h2>
				<p class="search-empty__lead"><?php esc_html_e( 'Geben Sie oben einen Begriff ein, zum Beispiel „Backup“, „Firewall“ oder „Microsoft 365“. Oder steigen Sie hier direkt ein:', 'meit' ); ?></p>
			<?php else : ?>
				<h2 class="search-empty__title"><?php echo esc_html( $meit_terms ? __( 'Dazu gibt es sonst noch keine eigene Seite', 'meit' ) : __( 'Dazu haben wir nichts gefunden', 'meit' ) ); ?></h2>
				<p class="search-empty__lead"><?php esc_html_e( 'Oft hilft ein kürzeres, allgemeineres Wort, etwa „Backup“ statt „Datensicherung wiederherstellen“. Oder steigen Sie hier direkt ein:', 'meit' ); ?></p>
			<?php endif; ?>
			<?php if ( $meit_links ) : ?>
				<ul class="search-empty__links">
					<?php foreach ( $meit_links as $meit_link ) : ?>
						<li>
							<a href="<?php echo esc_url( $meit_link[3] ); ?>">
								<span class="search-hit__icon" aria-hidden="true"><?php echo meit_icon( $meit_link[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span><strong><?php echo esc_html( $meit_link[1] ); ?></strong><span><?php echo esc_html( $meit_link[2] ); ?></span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="search-empty__ask"><?php esc_html_e( 'Nichts Passendes dabei? Fragen Sie uns einfach direkt:', 'meit' ); ?></p>
			<?php meit_buttons( $meit_buttons ); ?>
		</div>
	<?php endif; ?>
</section>
