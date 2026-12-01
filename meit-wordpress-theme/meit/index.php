<?php
/**
 * Beiträge, Archive und Fallback.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_home() && ! is_front_page() ) {
	$meit_title = single_post_title( '', false );
} elseif ( is_archive() ) {
	$meit_title = get_the_archive_title();
} else {
	$meit_title = __( 'Aktuelles', 'meit' );
}
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<?php
	meit_hero(
		array(
			'style'   => 'default',
			'title'   => wp_strip_all_tags( $meit_title ),
			'lead'    => is_archive() ? wp_strip_all_tags( get_the_archive_description() ) : '',
			'buttons' => array(),
		)
	);
	get_template_part( 'template-parts/post-list' );
	?>
</main>
<?php
get_footer();
