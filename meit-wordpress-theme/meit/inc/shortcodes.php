<?php
/**
 * Shortcodes für dynamische Inhalte im Block-Editor (Block „Shortcode“).
 *
 * [meit_kontakt]   Kontaktkarte mit Telefon, E-Mail, Adresse, Öffnungszeiten
 * [meit_formular]  Anfrage-Assistent (eingebaut) – oder Contact Form 7, wenn im Customizer so gewählt
 * [meit_telefon]   Telefonnummer als Link
 * [meit_email]     E-Mail-Adresse als Link (gegen Spam kodiert)
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'meit_telefon',
	function () {
		return sprintf( '<a href="%1$s">%2$s</a>', esc_url( meit_phone_href() ), esc_html( meit_opt( 'phone' ) ) );
	}
);

add_shortcode(
	'meit_email',
	function () {
		$mail = antispambot( meit_opt( 'email' ) );
		return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $mail ) );
	}
);

add_shortcode(
	'meit_kontakt',
	function ( $atts ) {
		$atts = shortcode_atts(
			array( 'titel' => __( 'So erreichen Sie uns', 'meit' ) ),
			$atts,
			'meit_kontakt'
		);
		$mail = antispambot( meit_opt( 'email' ) );
		ob_start();
		?>
		<div class="meit-contact-card">
			<h3><?php echo esc_html( $atts['titel'] ); ?></h3>
			<ul>
				<li><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo esc_html( meit_opt( 'phone' ) ); ?></a></li>
				<li><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo esc_html( $mail ); ?></a></li>
				<li><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( meit_opt( 'company' ) ); ?><br><?php echo esc_html( meit_opt( 'street' ) ); ?><br><?php echo esc_html( meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ) ); ?></span></li>
				<li><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo meit_hours_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo meit_open_status( 'meit-open--card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></li>
			</ul>
			<?php
			if ( is_page( array( 'contact', 'kontakt' ) ) ) {
				echo meit_schliesstage_html(); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<?php if ( meit_maps_href() ) : ?>
				<a class="btn btn--ghost" href="<?php echo esc_url( meit_maps_href() ); ?>" target="_blank" rel="noopener"><span><?php esc_html_e( 'Route in Google Maps', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
);

add_shortcode(
	'meit_formular',
	function () {
		if ( function_exists( 'meit_anfrage_active' ) && meit_anfrage_active() ) {
			return meit_render_anfrage();
		}
		if ( shortcode_exists( 'contact-form-7' ) ) {
			$id = (int) meit_opt( 'cf7_id' );
			if ( ! $id ) {
				$forms = get_posts(
					array(
						'post_type'      => 'wpcf7_contact_form',
						'posts_per_page' => 1,
						'orderby'        => 'ID',
						'order'          => 'ASC',
						'fields'         => 'ids',
					)
				);
				$id    = $forms ? (int) $forms[0] : 0;
			}
			if ( $id ) {
				return do_shortcode( '[contact-form-7 id="' . $id . '"]' );
			}
		}
		$mail = antispambot( meit_opt( 'email' ) );
		return '<div class="meit-form-fallback"><p><strong>' . esc_html__( 'Schreiben Sie uns direkt:', 'meit' ) . '</strong> <a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a> ' . esc_html__( 'oder rufen Sie an:', 'meit' ) . ' <a href="' . esc_url( meit_phone_href() ) . '">' . esc_html( meit_opt( 'phone' ) ) . '</a></p></div>';
	}
);
