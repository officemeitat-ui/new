<?php
/**
 * Autorbox unter Leistungsseiten: wer den Text verantwortet und wann er zuletzt geprüft wurde.
 * Hilft Lesern und Suchmaschinen (Erfahrung, Fachwissen, Aktualität).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_about = meit_page_by_slug( 'about' );
$meit_photo = meit_media_id( 'michael' );
?>
<aside class="author-box" aria-label="<?php esc_attr_e( 'Über den Autor', 'meit' ); ?>">
	<?php
	if ( $meit_photo ) {
		echo wp_get_attachment_image(
			$meit_photo,
			'thumbnail',
			false,
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		);
	}
	?>
	<p>
		<?php esc_html_e( 'Text und fachliche Verantwortung:', 'meit' ); ?>
		<strong><?php echo $meit_about ? '<a href="' . esc_url( get_permalink( $meit_about ) ) . '">' . esc_html( meit_opt( 'founder' ) ) . '</a>' : esc_html( meit_opt( 'founder' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>,
		<?php echo esc_html( sprintf( /* translators: %s: Firma */ __( 'Gründer von %s', 'meit' ), meit_opt( 'company' ) ) ); ?> ·
		<?php esc_html_e( 'zuletzt aktualisiert am', 'meit' ); ?>
		<time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>"><?php echo esc_html( get_the_modified_date( 'j. F Y' ) ); ?></time>
	</p>
</aside>
