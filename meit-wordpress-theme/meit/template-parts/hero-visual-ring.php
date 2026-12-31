<?php
/**
 * Grafik im Kopf der Leistungsseiten: der offene Ring aus dem Logo, innen die Leistung (inc/ringbild.php).
 *
 * @package meit
 * @var WP_Post|int|null $post Seite.
 */

defined( 'ABSPATH' ) || exit;

$meit_ring_post = get_post( $post );
$meit_ring_map  = meit_leistung_seiten();
$meit_ring_key  = $meit_ring_post && ! empty( $meit_ring_map[ $meit_ring_post->post_name ] ) ? $meit_ring_map[ $meit_ring_post->post_name ] : 'alles';
?>
<div class="hero__visual ri ri--<?php echo esc_attr( $meit_ring_key ); ?>" aria-hidden="true">
	<?php echo meit_ringbild( $meit_ring_key ); // phpcs:ignore WordPress.Security.EscapeOutput -- Grafik aus festen Bausteinen. ?>
</div>
