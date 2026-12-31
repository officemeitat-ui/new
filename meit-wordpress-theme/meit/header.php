<?php
/**
 * Kopfbereich.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#inhalt"><?php esc_html_e( 'Zum Inhalt springen', 'meit' ); ?></a>
<?php if ( meit_intro_aktiv() ) : ?>
<button type="button" class="meit-intro" aria-label="<?php esc_attr_e( 'Website öffnen', 'meit' ); ?>">
	<canvas aria-hidden="true"></canvas>
	<span class="meit-intro__logo"><?php echo meit_logo_img( 'intro', '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	<span class="meit-intro__unten"><span class="meit-intro__bar"><i></i></span><span class="meit-intro__knopf"><?php esc_html_e( 'Hier klicken', 'meit' ); ?></span></span>
</button>
<?php endif; ?>

<header class="site-header" data-header>
	<div class="site-header__bar">
		<?php meit_logo(); ?>

		<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Hauptmenü', 'meit' ); ?>" data-nav>
			<div class="site-nav__panel">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_id'        => 'primary-menu',
						'menu_class'     => 'menu',
						'depth'          => 3,
						'walker'         => new Meit_Nav_Walker(),
						'fallback_cb'    => 'meit_primary_menu_fallback',
					)
				);
				?>
				<div class="site-nav__contact">
					<a href="<?php echo esc_url( meit_phone_href() ); ?>"><?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( meit_opt( 'phone' ) ); ?></a>
					<a href="mailto:<?php echo esc_attr( antispambot( meit_opt( 'email' ) ) ); ?>"><?php echo meit_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( antispambot( meit_opt( 'email' ) ) ); ?></a>
				</div>
			</div>
		</nav>

		<button class="site-header__search" type="button" data-search-open aria-label="<?php esc_attr_e( 'Website durchsuchen (Strg+K)', 'meit' ); ?>">
			<?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="site-header__search-text"><?php esc_html_e( 'Suchen', 'meit' ); ?></span>
		</button>

		<?php if ( 'off' !== meit_scheme_mode() ) : ?>
			<button class="site-header__scheme" type="button" data-scheme-toggle data-scheme-mode="<?php echo esc_attr( meit_scheme_mode() ); ?>" data-scheme-hours="<?php echo esc_attr( implode( ',', meit_dark_hours() ) ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Dunkle Ansicht', 'meit' ); ?>" title="<?php esc_attr_e( 'Hell/Dunkel umschalten', 'meit' ); ?>" hidden>
				<?php echo meit_icon( 'moon', 'site-header__moon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo meit_icon( 'sun', 'site-header__sun' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
		<?php endif; ?>

		<a class="site-header__phone" href="<?php echo esc_url( meit_phone_href() ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Telefonnummer */ __( 'Anrufen: %s', 'meit' ), meit_opt( 'phone' ) ) ); ?>">
			<?php echo meit_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span><?php echo esc_html( meit_opt( 'phone' ) ); ?></span>
			<i class="site-header__open" data-meit-open-dot aria-hidden="true"></i>
		</a>

		<button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" data-nav-toggle>
			<span class="nav-toggle__box" aria-hidden="true"><span></span><span></span><span></span></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menü', 'meit' ); ?></span>
		</button>
	</div>
	<?php
	if ( in_array( meit_scheme_mode(), array( 'auto', 'time' ), true ) ) :
		list( $meit_from, $meit_to ) = meit_dark_hours();
		$meit_auto_note              = 'time' === meit_scheme_mode()
			/* translators: 1: Stunde, ab der es dunkel ist, 2: Stunde, ab der es hell ist */
			? sprintf( __( 'Von %1$d bis %2$d Uhr dunkel', 'meit' ), $meit_from, $meit_to )
			: __( 'Wie am Gerät eingestellt', 'meit' );
		?>
		<div class="scheme-menu" id="scheme-menu" role="group" aria-label="<?php esc_attr_e( 'Ansicht wählen', 'meit' ); ?>" data-scheme-menu hidden>
			<button type="button" data-scheme-set="auto" aria-pressed="true"><?php echo meit_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Automatisch', 'meit' ); ?><small><?php echo esc_html( $meit_auto_note ); ?></small></span></button>
			<button type="button" data-scheme-set="light" aria-pressed="false"><?php echo meit_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Hell', 'meit' ); ?></span></button>
			<button type="button" data-scheme-set="dark" aria-pressed="false"><?php echo meit_icon( 'moon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Dunkel', 'meit' ); ?></span></button>
		</div>
		<p class="scheme-tip" data-scheme-tip hidden><?php echo esc_html( 'time' === meit_scheme_mode() ? __( 'Tagsüber hell, abends dunkel. Hier können Sie es selbst einstellen.', 'meit' ) : __( 'Hell oder dunkel: Hier können Sie es selbst einstellen.', 'meit' ) ); ?></p>
	<?php endif; ?>
	<?php // Nur im Ausdruck sichtbar (assets/css/print.css): Kontakt neben dem Logo, z. B. auf der ausgedruckten Notfall-Checkliste. ?>
	<p class="print-contact" hidden>
		<strong><?php echo esc_html( meit_opt( 'company' ) ); ?></strong>
		· <?php echo esc_html( trim( meit_opt( 'street' ) . ', ' . meit_opt( 'zip' ) . ' ' . meit_opt( 'city' ), ', ' ) ); ?>
		<br><?php echo esc_html( sprintf( /* translators: %s: Telefonnummer */ __( 'Tel. %s', 'meit' ), meit_opt( 'phone' ) ) ); ?>
		· <?php echo esc_html( meit_opt( 'email' ) ); ?>
		· <?php echo esc_html( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ); ?>
	</p>
	<div class="scroll-progress" aria-hidden="true"><span data-scroll-progress></span></div>
</header>
