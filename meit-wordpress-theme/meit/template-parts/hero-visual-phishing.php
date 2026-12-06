<?php
/**
 * Grafik im Security-Seitenkopf: Phishing-Test – eine verdächtige Mail mit markierten Warnzeichen.
 * Die Nachricht ist die erste aus dem Test (gefälschte Microsoft-Warnung).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="hero__visual hv hv--phishing" aria-hidden="true">
	<div class="status-panel hv-card hv-mail" data-tilt>
		<div class="status-panel__head">
			<span class="status-panel__dots"><i></i><i></i><i></i></span>
			<span><?php esc_html_e( 'Posteingang', 'meit' ); ?></span>
			<span class="hv-badge"><?php esc_html_e( 'Echt oder Falle?', 'meit' ); ?></span>
		</div>
		<div class="hv-mail__from">
			<span class="hv-mail__avatar">M3</span>
			<span class="hv-mail__who">
				<strong><?php esc_html_e( 'Microsoft 365 Admin', 'meit' ); ?></strong>
				<span>&lt;no-reply@<mark class="hv-flag">m365-speicher-warnung.com</mark>&gt;</span>
			</span>
		</div>
		<p class="hv-mail__subject"><?php esc_html_e( 'Ihr Postfach ist zu 98 % voll', 'meit' ); ?></p>
		<span class="hv-mail__line"></span>
		<span class="hv-mail__line hv-mail__line--short"></span>
		<div class="hv-mail__cta">
			<span class="hv-mail__btn"><?php esc_html_e( 'Speicher jetzt erweitern', 'meit' ); ?></span>
			<span class="hv-mail__url"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>login.m365-speicher-warnung.com</span>
		</div>
		<div class="hv-mail__choice">
			<span><?php esc_html_e( 'Echt', 'meit' ); ?></span>
			<span class="is-picked"><?php echo meit_icon( 'hook' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Phishing', 'meit' ); ?></span>
		</div>
	</div>
	<div class="float-chip float-chip--b hv-chip--warn"><?php echo meit_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Absender ist nicht microsoft.com', 'meit' ); ?></div>
</div>
