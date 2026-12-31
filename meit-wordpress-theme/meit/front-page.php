<?php
/**
 * Startseite. Ist unter Einstellungen → Lesen eine statische Seite gewählt, gilt page.php
 * mit dem großen Seitenkopf; sonst erscheinen die neuesten Beiträge.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
	require __DIR__ . '/page.php';
	return;
}

get_header();
?>
<main id="inhalt" class="site-main" tabindex="-1">
	<?php
	meit_hero(
		array(
			'style'  => 'home',
			'title'  => get_bloginfo( 'name' ),
			'lead'   => get_bloginfo( 'description' ),
			'kicker' => meit_opt( 'claim' ),
		)
	);
	get_template_part( 'template-parts/post-list' );
	?>
</main>
<?php
get_footer();
