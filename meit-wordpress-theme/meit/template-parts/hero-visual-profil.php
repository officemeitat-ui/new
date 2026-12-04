<?php
/**
 * Grafik im Seitenkopf: Über uns – Visitenkarte mit den Eckdaten.
 * Name, Gründungsjahr und Ort kommen aus den Firmendaten im Customizer, das Foto aus der Mediathek
 * (dasselbe wie im Block „Ansprechpartner“). Der grüne Punkt leuchtet während der Öffnungszeiten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

$meit_founder  = trim( (string) meit_opt( 'founder' ) );
$meit_year     = trim( (string) meit_opt( 'founding_year' ) );
$meit_city     = trim( (string) meit_opt( 'city' ) );
$meit_photo   = function_exists( 'meit_media_id' ) ? meit_media_id( 'michael' ) : 0;
$meit_initials = '';
foreach ( array_slice( preg_split( '/\s+/u', $meit_founder, -1, PREG_SPLIT_NO_EMPTY ), 0, 2 ) as $meit_part ) {
	$meit_initials .= mb_strtoupper( mb_substr( $meit_part, 0, 1 ) );
}
?>
<div class="hero__visual hv hv--profil" aria-hidden="true">
	<div class="status-panel hv-card" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Visitenkarte', 'meit' ); ?></span>
			<?php if ( $meit_year ) : ?>
				<span class="hv-badge">
					<?php
					/* translators: %s: Gründungsjahr */
					echo esc_html( sprintf( __( 'seit %s', 'meit' ), $meit_year ) );
					?>
				</span>
			<?php endif; ?>
		</div>
		<div class="hv-profile">
			<span class="hv-profile__pic">
				<span class="hv-profile__avatar<?php echo $meit_photo && wp_get_attachment_image_src( $meit_photo, 'medium' ) ? ' has-photo' : ''; ?>">
					<?php
					// Kleine Bildgröße genügt: Der Kreis zeigt nur das Gesicht. Lädt nach Text und Schrift.
					$meit_src = $meit_photo ? wp_get_attachment_image_src( $meit_photo, 'medium' ) : false;
					if ( $meit_src ) {
						printf(
							'<img src="%1$s" width="%2$d" height="%3$d" alt="" loading="lazy" decoding="async" fetchpriority="low">',
							esc_url( $meit_src[0] ),
							(int) $meit_src[1],
							(int) $meit_src[2]
						);
					} else {
						echo esc_html( $meit_initials );
					}
					?>
				</span>
				<span class="hv-profile__dot" data-meit-open-dot></span>
			</span>
			<span class="hv-profile__who">
				<strong><?php echo esc_html( $meit_founder ); ?></strong>
				<span>
					<?php
					/* translators: 1: Firmenname, 2: Ort */
					echo esc_html( sprintf( __( 'Gründer und Inhaber von %1$s, %2$s', 'meit' ), meit_opt( 'company' ), $meit_city ) );
					?>
				</span>
			</span>
		</div>
		<ul class="status-panel__rows hv-facts">
			<li style="--d:0"><?php echo meit_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Region', 'meit' ); ?><small><?php esc_html_e( 'Hallein, Tennengau und Stadt Salzburg', 'meit' ); ?></small></span></li>
			<li style="--d:1"><?php echo meit_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Für', 'meit' ); ?><small><?php esc_html_e( 'Unternehmen, Ordinationen, Gründer, Privatkunden', 'meit' ); ?></small></span></li>
			<li style="--d:2"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Schwerpunkte', 'meit' ); ?><small><?php esc_html_e( 'IT-Betreuung, IT-Sicherheit, Backup, Microsoft 365', 'meit' ); ?></small></span></li>
		</ul>
		<p class="hv-quote"><?php esc_html_e( '„Zuhören, ehrlich sagen, sauber umsetzen.“', 'meit' ); ?></p>
	</div>
	<div class="float-chip float-chip--a hv-chip--info"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Wartung außerhalb Ihrer Kernzeiten', 'meit' ); ?></div>
	<div class="float-chip float-chip--b hv-chip--info"><?php echo meit_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ihr fester Ansprechpartner', 'meit' ); ?></div>
</div>
