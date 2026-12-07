<?php
/**
 * Ratgeber-Artikel: Seitenkopf mit Lesezeit, mitlaufendes Inhaltsverzeichnis,
 * Lesefortschritt, Autorenkarte und weiterführende Artikel.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		$meit_cat = meit_post_category();
		meit_hero(
			array(
				'style'   => 'article',
				'kicker'  => $meit_cat ? $meit_cat->name : __( 'Ratgeber', 'meit' ),
				'buttons' => array(),
			)
		);

		$meit_html = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$meit_html = str_replace( ']]>', ']]&gt;', $meit_html );
		$meit_toc  = meit_article_toc( $meit_html );
		$meit_about = meit_page_by_slug( 'about' );
		$meit_photo = meit_media_id( 'michael' );
		?>
		<div class="article" data-article>
			<div class="article__progress" aria-hidden="true"><span data-article-progress></span></div>
			<div class="article__layout">
				<aside class="article__aside">
					<?php if ( count( $meit_toc ) >= 3 ) : ?>
						<?php
						// Sind Überschriften selbst nummeriert („1. Zwei-Faktor …“), keine zweite Zählung davor.
						$meit_toc_numbered = (bool) array_filter(
							$meit_toc,
							function ( $meit_item ) {
								return (bool) preg_match( '/^\d+[.)]\s/u', $meit_item[1] );
							}
						);
						?>
						<details class="article__toc<?php echo $meit_toc_numbered ? ' article__toc--plain' : ''; ?>" data-toc>
							<summary><?php esc_html_e( 'Inhalt', 'meit' ); ?><?php echo meit_icon( 'chevron-down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
							<nav aria-label="<?php esc_attr_e( 'Inhalt dieses Artikels', 'meit' ); ?>">
								<ol>
									<?php foreach ( $meit_toc as $meit_item ) : ?>
										<li><a href="#<?php echo esc_attr( $meit_item[0] ); ?>"><?php echo esc_html( $meit_item[1] ); ?></a></li>
									<?php endforeach; ?>
								</ol>
							</nav>
						</details>
					<?php endif; ?>
					<div class="article__help">
						<p class="article__help-title"><?php esc_html_e( 'Fragen zum Thema?', 'meit' ); ?></p>
						<p><?php esc_html_e( 'Wir helfen Betrieben und Privatkunden in Hallein, Salzburg und im Tennengau.', 'meit' ); ?></p>
						<a class="article__help-phone" href="<?php echo esc_url( meit_phone_href(), array( 'tel' ) ); ?>"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( meit_opt( 'phone' ) ); ?></a>
						<?php echo meit_open_status( 'meit-open--card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</aside>

				<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry article__body' ); ?>>
					<div class="entry-content is-layout-constrained">
						<?php echo $meit_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>

					<footer class="article-author">
						<?php echo meit_face( 'article-author__photo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div class="article-author__text">
							<p class="article-author__label"><?php esc_html_e( 'Geschrieben von', 'meit' ); ?></p>
							<p class="article-author__name">
								<?php if ( $meit_about ) : ?>
									<a href="<?php echo esc_url( get_permalink( $meit_about ) ); ?>"><?php echo esc_html( meit_opt( 'founder' ) ); ?></a>
								<?php else : ?>
									<?php echo esc_html( meit_opt( 'founder' ) ); ?>
								<?php endif; ?>
							</p>
							<p>
								<?php
								/* translators: 1: Firma, 2: Ort */
								echo esc_html( sprintf( __( 'Gründer von %1$s in %2$s. Betreut Unternehmen, Ordinationen und Privatkunden in Salzburg und im Tennengau – und schreibt hier auf, was er im Alltag immer wieder erklärt.', 'meit' ), meit_opt( 'company' ), meit_opt( 'city' ) ) );
								?>
							</p>
							<p class="article-author__meta">
								<?php esc_html_e( 'Zuletzt geprüft am', 'meit' ); ?>
								<time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>"><?php echo esc_html( meit_date( null, true ) ); ?></time>
							</p>
						</div>
					</footer>
				</article>
			</div>
		</div>

		<?php
		$meit_related = meit_related_posts( get_post(), 3 );
		if ( $meit_related ) :
			?>
			<section class="section post-related" aria-labelledby="weiterlesen">
				<div class="meit-ratgeber__head">
					<p class="eyebrow"><?php esc_html_e( 'Ratgeber', 'meit' ); ?></p>
					<h2 class="meit-ratgeber__title" id="weiterlesen"><?php esc_html_e( 'Das könnte Sie auch interessieren', 'meit' ); ?></h2>
					<a class="meit-ratgeber__all" href="<?php echo esc_url( meit_blog_url() ); ?>"><?php esc_html_e( 'Alle Artikel', 'meit' ); ?><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				</div>
				<div class="post-grid">
					<?php
					foreach ( $meit_related as $meit_post ) {
						meit_post_card(
							$meit_post,
							array(
								'level'   => 3,
								'compact' => true,
							)
						);
					}
					?>
				</div>
			</section>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
