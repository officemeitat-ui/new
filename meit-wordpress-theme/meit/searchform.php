<?php
/**
 * Suchformular.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_id = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $meit_id ); ?>"><?php esc_html_e( 'Suchen nach', 'meit' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $meit_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Suchbegriff …', 'meit' ); ?>">
	<button type="submit"><?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Suchen', 'meit' ); ?></span></button>
</form>
