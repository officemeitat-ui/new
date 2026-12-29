<?php
/**
 * ME-IT Baukasten: eigener Menüpunkt im Admin – der Einstieg zum Bearbeiten der Website,
 * wie man ihn von Elementor oder Colibri kennt. Gebaut wird im WordPress-Editor mit den
 * ME-IT-Blöcken, Vorlagen und dem Animations-Panel (siehe builder.php und blocks.php).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bildmarke als Menü-Symbol (Data-URI, färbt WordPress selbst ein).
 *
 * @return string
 */
function meit_baukasten_menu_icon() {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-12 43 1320 1320" fill="black"><path d="M600 158.1A547 547 0 1 0 1044.3 1080H949.9A483 483 0 1 1 600 222.4Z"/><path d="M717 160.4A547 547 0 0 1 1082 370H997.9A483 483 0 0 0 717 225Z"/><path d="M627 48h64v289h-64z"/></svg>';
	return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'ME-IT Baukasten', 'meit' ),
			__( 'ME-IT Baukasten', 'meit' ),
			'edit_pages',
			'meit-baukasten',
			'meit_render_baukasten',
			meit_baukasten_menu_icon(),
			3
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_meit-baukasten' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'meit-admin', MEIT_URI . '/assets/css/admin.css', array(), MEIT_VERSION );
	}
);

/**
 * Admin-Leiste: „Seite bearbeiten“ heißt auf der Website „Im Baukasten bearbeiten“.
 */
add_action(
	'admin_bar_menu',
	function ( WP_Admin_Bar $bar ) {
		if ( is_admin() ) {
			return;
		}
		$node = $bar->get_node( 'edit' );
		if ( $node ) {
			$node->title = __( 'Im Baukasten bearbeiten', 'meit' );
			$bar->add_node( (array) $node );
		}
		if ( meit_frontend_edit_enabled() ) {
			$bar->add_node(
				array(
					'id'     => 'meit-fe-toggle',
					'parent' => $node ? 'edit' : null,
					'title'  => __( 'Bearbeiten-Knöpfe ausblenden', 'meit' ),
					'href'   => '#',
				)
			);
		}
	},
	90
);

/**
 * Einträge der Schnellzugriffe.
 *
 * @return array
 */
function meit_baukasten_actions() {
	$front   = (int) get_option( 'page_on_front' );
	$actions = array();
	if ( $front && current_user_can( 'edit_page', $front ) ) {
		$actions[] = array( 'home', __( 'Startseite bearbeiten', 'meit' ), __( 'Texte, Bilder und Abschnitte der Startseite ändern.', 'meit' ), get_edit_post_link( $front, 'raw' ) );
	}
	$actions[] = array( 'plus', __( 'Neue Seite bauen', 'meit' ), __( 'Leere Seite öffnen und Abschnitte aus den Vorlagen einfügen.', 'meit' ), admin_url( 'post-new.php?post_type=page' ) );
	if ( current_user_can( 'edit_posts' ) ) {
		$actions[] = array( 'pen', __( 'Ratgeber-Artikel schreiben', 'meit' ), __( 'Neuer Beitrag für den IT-Ratgeber – mit Inhaltsverzeichnis und Lesezeit.', 'meit' ), admin_url( 'post-new.php' ) );
	}
	if ( post_type_exists( 'meit_begriff' ) ) {
		$actions[] = array( 'book', __( 'IT-Lexikon pflegen', 'meit' ), __( 'Fachbegriffe anlegen oder ändern – erscheinen im Lexikon und als Erklärung im Text.', 'meit' ), admin_url( 'edit.php?post_type=meit_begriff' ) );
	}
	if ( current_user_can( 'edit_theme_options' ) ) {
		$actions[] = array( 'brush', __( 'Logo, Farben & Firmendaten', 'meit' ), __( 'Telefon, Adresse, Öffnungszeiten, Logo und Markenfarbe.', 'meit' ), admin_url( 'customize.php?autofocus[section]=meit_company' ) );
		$actions[] = array( 'calendar', __( 'Urlaub & Feiertage', 'meit' ), __( 'Freie Tage eintragen. Sie erscheinen auf der Kontaktseite und bei „Jetzt erreichbar“.', 'meit' ), admin_url( 'admin.php?page=meit-schliesstage' ) );
		$actions[] = array( 'sparkles', __( 'Effekte & Animationen', 'meit' ), __( 'Intro, weiches Scrollen, Cursor, Video und weitere Effekte ein- oder ausschalten.', 'meit' ), admin_url( 'customize.php?autofocus[section]=meit_features' ) );
		$actions[] = array( 'menu', __( 'Menü bearbeiten', 'meit' ), __( 'Reihenfolge und Einträge im Hauptmenü und in der Fußzeile.', 'meit' ), admin_url( 'nav-menus.php' ) );
		$actions[] = array( 'refresh', __( 'Inhalte einrichten', 'meit' ), __( 'Fertige Seiten, Bilder, Menüs und Artikel einspielen oder auffrischen.', 'meit' ), admin_url( 'themes.php?page=meit-import' ) );
		$actions[] = array( 'paragraph', __( 'Rechtstexte prüfen', 'meit' ), __( 'Impressum, Datenschutz und AGB: Platzhalter, alte Bausteine, Links und Vorlage auf einen Blick.', 'meit' ), admin_url( 'themes.php?page=meit-rechtscheck' ) );
	}
	return $actions;
}

/**
 * Kleine Linien-Symbole für die Admin-Seite.
 *
 * @param string $name Name.
 * @return string
 */
function meit_baukasten_icon( $name ) {
	$paths = array(
		'home'     => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-5h4v5"/>',
		'plus'     => '<rect x="3.5" y="3.5" width="17" height="17" rx="4"/><path d="M12 8v8M8 12h8"/>',
		'pen'      => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
		'brush'    => '<circle cx="12" cy="12" r="8.5"/><circle cx="8.5" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="15.5" cy="10" r="1.2"/><path d="M12 20.5c-1.5 0-2-1-2-2s1-1.5 2.5-1.5h2"/>',
		'sparkles' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6 6 2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h10"/>',
		'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'refresh'  => '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8"/><path d="M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.5 4.5L20 16"/><path d="M20 20v-4h-4"/>',
		'drag'     => '<circle cx="9" cy="6" r="1.3"/><circle cx="15" cy="6" r="1.3"/><circle cx="9" cy="12" r="1.3"/><circle cx="15" cy="12" r="1.3"/><circle cx="9" cy="18" r="1.3"/><circle cx="15" cy="18" r="1.3"/>',
		'eye'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
		'devices'  => '<rect x="2.5" y="4.5" width="13" height="10" rx="1.5"/><path d="M6 18.5h6"/><rect x="16.5" y="8.5" width="5" height="11" rx="1.2"/>',
		'layers'   => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
		'motion'   => '<path d="M4 17c3-8 6-8 8-4s5 4 8-4"/><circle cx="20" cy="9" r="1.5"/>',
		'save'     => '<path d="M5 4h11l3 3v13H5V4Z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
		'book'     => '<path d="M12 6.5C10.2 5 7.6 4.5 4 4.5v13c3.6 0 6.2.5 8 2 1.8-1.5 4.4-2 8-2v-13c-3.6 0-6.2.5-8 2Z"/><path d="M12 6.5v13"/>',
		'paragraph' => '<path d="M6 4h9l3 3v13H6V4Z"/><path d="M15 4v3h3"/><path d="m9 13.5 2 2 4-4.5"/>',
		'users'    => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19.5c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><path d="M15.5 5.2a3 3 0 0 1 0 5.6"/><path d="M17.5 14.8c1.6.6 2.7 2.2 3 4.7"/>',
	);
	$p = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['plus'];
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

/**
 * Admin-Seite „ME-IT Baukasten“.
 */
function meit_render_baukasten() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$pages = get_pages(
		array(
			'sort_column' => 'menu_order,post_title',
			'post_status' => array( 'publish', 'draft', 'private' ),
		)
	);
	$front = (int) get_option( 'page_on_front' );
	$blog  = (int) get_option( 'page_for_posts' );

	$patterns = array();
	if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
		foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
			if ( ! empty( $pattern['categories'] ) && in_array( 'meit', (array) $pattern['categories'], true ) ) {
				$patterns[] = $pattern['title'];
			}
		}
	}
	// Titel wie im Editor (dort registriert editor.js die Blöcke mit Namen und Symbol).
	$titles = array(
		'meit/ansprechpartner'   => __( 'Ansprechpartner', 'meit' ),
		'meit/kontakt'           => __( 'Kontaktkarte', 'meit' ),
		'meit/formular'          => __( 'Kontaktformular', 'meit' ),
		'meit/anfrage'           => __( 'Kontaktformular (Anfrage)', 'meit' ),
		'meit/google'            => __( 'Google-Bewertungen', 'meit' ),
		'meit/impressum'         => __( 'Impressum-Angaben', 'meit' ),
		'meit/urheberrecht'      => __( 'Urheberrecht und Nutzungsrechte', 'meit' ),
		'meit/datenschutz-technik' => __( 'Datenschutz: Technik dieser Website', 'meit' ),
		'meit/leistungsliste'    => __( 'Leistungsliste mit Bildvorschau', 'meit' ),
		'meit/einzugsgebiet'     => __( 'Einzugsgebiet-Karte', 'meit' ),
		'meit/ratgeber'          => __( 'Ratgeber-Artikel', 'meit' ),
		'meit/sicherheitscheck'  => __( 'IT-Sicherheits-Check', 'meit' ),
		'meit/karte'             => __( 'Google-Karte (DSGVO)', 'meit' ),
		'meit/lexikon'           => __( 'IT-Lexikon (A–Z)', 'meit' ),
		'meit/ausfallrechner'    => __( 'Ausfallkosten-Rechner', 'meit' ),
		'meit/phishing-test'     => __( 'Phishing-Test', 'meit' ),
		'meit/passwort-check'    => __( 'Passwort-Check', 'meit' ),
		'meit/nis2-check'        => __( 'NIS2-Check', 'meit' ),
		'meit/mailcheck'         => __( 'E-Mail-Check (SPF, DKIM, DMARC)', 'meit' ),
		'meit/webcheck'          => __( 'Website-Check (HTTPS, Zertifikat, Header)', 'meit' ),
		'meit/lifecycle'         => __( 'Support-Ende-Check (Windows, Server, Office)', 'meit' ),
		'meit/warnungen'         => __( 'Aktuelle Sicherheitswarnungen (CERT.at)', 'meit' ),
		'meit/backup'            => __( 'Backup-Check (3-2-1-1-0)', 'meit' ),
		'meit/cyber-check'       => __( 'Cyberversicherungs-Check', 'meit' ),
		'meit/m365-check'        => __( 'Microsoft-365-Check', 'meit' ),
		'meit/netz-check'        => __( 'Netzwerk- & WLAN-Check', 'meit' ),
		'meit/sicherheitsprofil' => __( 'Sicherheitsprofil (alle Tests)', 'meit' ),
		'meit/werkzeuge'         => __( 'Werkzeug-Vitrine mit Live-Vorschau', 'meit' ),
		'meit/szene'             => __( 'Szene (animierte Grafik je Leistung)', 'meit' ),
		'meit/scroll-story'      => __( 'Scroll-Story', 'meit' ),
		'meit/kurz-check'        => __( 'Kurz-Check (sechs Fragen)', 'meit' ),
		'meit/geraet'            => __( 'Gerät im Detail (zerlegt sich beim Scrollen)', 'meit' ),
	);
	$registry = WP_Block_Type_Registry::get_instance();
	$blocks   = array();
	foreach ( $titles as $name => $title ) {
		if ( $registry->is_registered( $name ) ) {
			$blocks[] = $title;
		}
	}
	$blocks[] = __( 'Tabs / Reiter', 'meit' );

	$steps = array(
		array( 'eye', __( 'Direkt auf der Website', 'meit' ), __( 'Eingeloggt die Seite ansehen und mit der Maus über einen Abschnitt fahren: „Abschnitt bearbeiten“ öffnet den Editor genau an dieser Stelle, „Seitenkopf bearbeiten“ springt zur großen Überschrift oben.', 'meit' ) ),
		array( 'layers', __( 'Abschnitt einfügen', 'meit' ), __( 'Im Editor oben links auf das blaue Plus klicken, dann „Vorlagen“ → „ME-IT“ oder „Blöcke“ → „ME-IT Baukasten“ wählen. Fertige Abschnitte wie Leistungs-Karten, Ablauf, FAQ oder Kennzahlen kommen mit einem Klick auf die Seite.', 'meit' ) ),
		array( 'pen', __( 'Text und Bilder ändern', 'meit' ), __( 'Direkt in die Seite klicken und tippen – wie in Word. Bilder anklicken und „Ersetzen“ wählen. Farben, Abstände und Schrift stehen rechts in der Seitenleiste.', 'meit' ) ),
		array( 'drag', __( 'Verschieben und ordnen', 'meit' ), __( 'Abschnitte mit den Pfeilen oder am Griff (⋮⋮) ziehen. Die Listenansicht (Symbol mit drei Strichen oben links) zeigt den Aufbau der Seite wie der Navigator bei Elementor.', 'meit' ) ),
		array( 'motion', __( 'Animation wählen', 'meit' ), __( 'Block anklicken → rechts „ME-IT: Animation & Sichtbarkeit“: Einblenden, Zoom-in, von links/rechts, Parallax, Zoom beim Scrollen, Verzögerung – oder „nur am Computer“ / „nur am Handy“ anzeigen.', 'meit' ) ),
		array( 'devices', __( 'Vorschau prüfen', 'meit' ), __( 'Oben rechts auf das Bildschirm-Symbol klicken und zwischen Desktop, Tablet und Handy wechseln. „Vorschau in neuem Tab“ zeigt die Seite mit allen Effekten.', 'meit' ) ),
		array( 'save', __( 'Speichern', 'meit' ), __( '„Aktualisieren“ klicken – fertig. Jede Version wird gespeichert und lässt sich unter „Revisionen“ wiederherstellen, falls einmal etwas schiefgeht.', 'meit' ) ),
	);
	?>
	<div class="wrap meit-bk">
		<h1 class="screen-reader-text"><?php esc_html_e( 'ME-IT Baukasten', 'meit' ); ?></h1>

		<section class="meit-bk__hero">
			<img class="meit-bk__logo" src="<?php echo esc_url( MEIT_URI . '/assets/img/me-it-logo-400.png' ); ?>" width="400" height="293" alt="ME-IT">
			<div>
				<p class="meit-bk__kicker"><?php esc_html_e( 'Baukasten', 'meit' ); ?></p>
				<h2><?php esc_html_e( 'Ihre Website selbst bearbeiten – so einfach wie mit Elementor oder Colibri.', 'meit' ); ?></h2>
				<p><?php esc_html_e( 'Alles läuft direkt im WordPress-Editor: Abschnitte als Vorlagen einfügen, Texte anklicken und ändern, Animationen per Klick wählen. Ohne zusätzliches Page-Builder-Plugin – deshalb lädt die Website schnell und bleibt sicher.', 'meit' ); ?></p>
			</div>
		</section>

		<h2 class="meit-bk__h"><?php esc_html_e( 'Schnellzugriff', 'meit' ); ?></h2>
		<div class="meit-bk__actions">
			<?php foreach ( meit_baukasten_actions() as $a ) : ?>
				<a class="meit-bk__action" href="<?php echo esc_url( $a[3] ); ?>">
					<span class="meit-bk__icon"><?php echo meit_baukasten_icon( $a[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<strong><?php echo esc_html( $a[1] ); ?></strong>
					<span><?php echo esc_html( $a[2] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<?php if ( current_user_can( 'edit_pages' ) && function_exists( 'meit_baukasten_templates' ) ) : ?>
			<h2 class="meit-bk__h"><?php esc_html_e( 'Neue Seite aus Vorlage', 'meit' ); ?></h2>
			<p class="meit-bk__sub"><?php esc_html_e( 'Fertiger Aufbau im ME-IT-Design, gemacht für Google und KI-Suche. Die Seite entsteht als Entwurf – alle Stellen zum Ausfüllen sind als „[Hier: …]“ markiert, der Editor erinnert daran, bis alle ersetzt sind.', 'meit' ); ?></p>
			<div class="meit-bk__actions meit-bk__actions--tpl">
				<?php foreach ( meit_baukasten_templates() as $slug => $tpl ) : ?>
					<form class="meit-bk__action meit-bk__tpl" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="meit_new_page">
						<input type="hidden" name="tpl" value="<?php echo esc_attr( $slug ); ?>">
						<?php wp_nonce_field( 'meit_new_page' ); ?>
						<span class="meit-bk__icon"><?php echo meit_baukasten_icon( $tpl['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<strong><?php echo esc_html( $tpl['title'] ); ?></strong>
						<span><?php echo esc_html( $tpl['description'] ); ?></span>
						<button type="submit" class="button"><?php esc_html_e( 'Seite anlegen', 'meit' ); ?></button>
					</form>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="meit-bk__cols">
			<section class="meit-bk__panel">
				<h2 class="meit-bk__h"><?php esc_html_e( 'Ihre Seiten', 'meit' ); ?></h2>
				<?php if ( $pages ) : ?>
					<ul class="meit-bk__pages">
						<?php foreach ( $pages as $page ) : ?>
							<?php
							if ( ! current_user_can( 'edit_page', $page->ID ) ) {
								continue;
							}
							$label = '';
							if ( $page->ID === $front ) {
								$label = __( 'Startseite', 'meit' );
							} elseif ( $page->ID === $blog ) {
								$label = __( 'Ratgeber', 'meit' );
							} elseif ( false !== strpos( $page->post_content, '[Hier:' ) ) {
								$label = __( 'Platzhalter offen', 'meit' );
							} elseif ( 'publish' !== $page->post_status ) {
								$label = 'draft' === $page->post_status ? __( 'Entwurf', 'meit' ) : __( 'Privat', 'meit' );
							}
							?>
							<li class="<?php echo $page->post_parent ? 'is-child' : ''; ?>">
								<span class="meit-bk__page-title">
									<?php echo esc_html( get_the_title( $page ) ? get_the_title( $page ) : __( '(ohne Titel)', 'meit' ) ); ?>
									<?php if ( $label ) : ?>
										<em><?php echo esc_html( $label ); ?></em>
									<?php endif; ?>
								</span>
								<span class="meit-bk__page-date">
									<?php
									/* translators: %s: Datum */
									printf( esc_html__( 'geändert %s', 'meit' ), esc_html( get_the_modified_date( 'j. n. Y', $page ) ) );
									?>
								</span>
								<a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $page->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'meit' ); ?></a>
								<?php if ( 'publish' === $page->post_status ) : ?>
									<a class="button" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ansehen', 'meit' ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'Noch keine Seiten. Unter „Inhalte einrichten“ lassen sich alle ME-IT-Seiten mit einem Klick anlegen.', 'meit' ); ?></p>
				<?php endif; ?>
			</section>

			<section class="meit-bk__panel">
				<h2 class="meit-bk__h"><?php esc_html_e( 'So bauen Sie eine Seite', 'meit' ); ?></h2>
				<ol class="meit-bk__steps">
					<?php foreach ( $steps as $step ) : ?>
						<li>
							<span class="meit-bk__icon"><?php echo meit_baukasten_icon( $step[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<div>
								<strong><?php echo esc_html( $step[1] ); ?></strong>
								<p><?php echo esc_html( $step[2] ); ?></p>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
				<p class="meit-bk__hint"><?php esc_html_e( 'Tipp: Der Seitenkopf (große Überschrift oben, Dachzeile, Einleitung, Buttons) steht unter dem Seiteninhalt im Feld „ME-IT: Seitenkopf & SEO“ – dort auch Titel und Beschreibung für Google. Auf der Website führt „Seitenkopf bearbeiten“ direkt dorthin.', 'meit' ); ?></p>
			</section>
		</div>

		<section class="meit-bk__panel">
			<h2 class="meit-bk__h"><?php esc_html_e( 'Was im Baukasten steckt', 'meit' ); ?></h2>
			<div class="meit-bk__lib">
				<div>
					<h3>
						<?php
						/* translators: %d: Anzahl */
						printf( esc_html__( '%d fertige Abschnitte (Vorlagen)', 'meit' ), count( $patterns ) );
						?>
					</h3>
					<ul class="meit-bk__tags">
						<?php foreach ( $patterns as $title ) : ?>
							<li><?php echo esc_html( $title ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div>
					<h3>
						<?php
						/* translators: %d: Anzahl */
						printf( esc_html__( '%d ME-IT-Blöcke', 'meit' ), count( $blocks ) );
						?>
					</h3>
					<ul class="meit-bk__tags">
						<?php foreach ( $blocks as $title ) : ?>
							<li><?php echo esc_html( $title ); ?></li>
						<?php endforeach; ?>
					</ul>
					<h3><?php esc_html_e( 'Animationen für jeden Block', 'meit' ); ?></h3>
					<ul class="meit-bk__tags">
						<?php
						$fx = array( __( 'Von unten', 'meit' ), __( 'Zoom-in', 'meit' ), __( 'Einblenden', 'meit' ), __( 'Von links', 'meit' ), __( 'Von rechts', 'meit' ), __( 'Zoom beim Scrollen', 'meit' ), __( 'Parallax', 'meit' ), __( 'Verzögerung', 'meit' ), __( 'Nur Computer', 'meit' ), __( 'Nur Handy', 'meit' ), __( 'Wellen & Schrägen', 'meit' ) );
						foreach ( $fx as $f ) :
							?>
							<li><?php echo esc_html( $f ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</section>
	</div>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * Bearbeiten direkt auf der Website: Wer die Seite bearbeiten darf, sieht beim
 * Überfahren eines Abschnitts „Abschnitt bearbeiten“. Der Klick öffnet den Editor
 * genau an diesem Block (wie bei Elementor). Besucher bekommen davon nichts.
 * ---------------------------------------------------------------------------
 */

/**
 * Ist das Bearbeiten auf der Website für diese Anfrage aktiv?
 *
 * @return bool
 */
function meit_frontend_edit_enabled() {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}
	if ( ! did_action( 'wp' ) || is_admin() ) {
		return false;
	}
	$id = (int) get_queried_object_id();
	$on = $id && is_singular( array( 'page', 'post' ) ) && ! is_customize_preview() && current_user_can( 'edit_post', $id );
	/**
	 * Bearbeiten-Knöpfe auf der Website ein- oder ausschalten.
	 *
	 * @param bool $on Aktiv.
	 * @param int  $id Seiten-ID.
	 */
	$on = (bool) apply_filters( 'meit_frontend_edit', $on, $id );
	return $on;
}

// Zählung nur für den Hauptinhalt der aufgerufenen Seite (do_blocks läuft auf Priorität 9).
add_filter(
	'the_content',
	function ( $content ) {
		if ( meit_frontend_edit_enabled() && in_the_loop() && (int) get_the_ID() === (int) get_queried_object_id() ) {
			$GLOBALS['meit_edit_count'] = array(
				'index' => 0,
				'depth' => 0,
			);
		}
		return $content;
	},
	8
);
add_filter(
	'the_content',
	function ( $content ) {
		$GLOBALS['meit_edit_count'] = null;
		return $content;
	},
	10
);

/**
 * Einen obersten Block mitzählen, der gar nicht ausgegeben wird (z. B. außerhalb seines Stichtag-Zeitraums,
 * inc/stichtag.php). Im Editor steht er trotzdem in der Liste – ohne das würden alle Stifte danach
 * um einen Block danebenzeigen.
 *
 * @param mixed $parent Übergeordneter Block (null = oberste Ebene).
 */
function meit_edit_count_skip( $parent = null ) {
	if ( null === $parent && ! empty( $GLOBALS['meit_edit_count'] ) && 0 === $GLOBALS['meit_edit_count']['depth'] ) {
		++$GLOBALS['meit_edit_count']['index'];
	}
}

// Oberste Blöcke nummerieren – in derselben Reihenfolge, die der Editor anzeigt.
add_filter(
	'render_block_data',
	function ( $parsed, $source = null, $parent = null ) {
		if ( empty( $GLOBALS['meit_edit_count'] ) || null !== $parent ) {
			return $parsed;
		}
		$count   = &$GLOBALS['meit_edit_count'];
		$visible = ! empty( $parsed['blockName'] ) || '' !== trim( (string) ( isset( $parsed['innerHTML'] ) ? $parsed['innerHTML'] : '' ) );
		$parsed['meitEditIndex'] = ( $visible && 0 === $count['depth'] ) ? $count['index']++ : -1;
		// Auf Leistungsseiten sind die Blöcke bei der Ausgabe neu angeordnet: Dort zählt der gemerkte Platz im Editor.
		if ( $parsed['meitEditIndex'] >= 0 && isset( $parsed['attrs']['meitLpIndex'] ) ) {
			$parsed['meitEditIndex'] = (int) $parsed['attrs']['meitLpIndex'];
		}
		++$count['depth'];
		return $parsed;
	},
	10,
	3
);

add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( empty( $GLOBALS['meit_edit_count'] ) || ! isset( $block['meitEditIndex'] ) ) {
			return $html;
		}
		$count = &$GLOBALS['meit_edit_count'];
		--$count['depth'];
		$index = (int) $block['meitEditIndex'];
		if ( $index < 0 || 0 !== $count['depth'] || '' === trim( (string) $html ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		while ( $p->next_tag() ) {
			if ( in_array( $p->get_tag(), array( 'STYLE', 'SCRIPT', 'LINK', 'META', 'NOSCRIPT', 'TEMPLATE' ), true ) ) {
				continue;
			}
			$p->set_attribute( 'data-meit-edit', (string) $index );
			return $p->get_updated_html();
		}
		return $html;
	},
	20,
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! meit_frontend_edit_enabled() ) {
			return;
		}
		$id = (int) get_queried_object_id();
		wp_enqueue_style( 'meit-frontend-edit', MEIT_URI . '/assets/css/frontend-edit.css', array(), meit_asset_version( 'assets/css/frontend-edit.css' ) );
		wp_enqueue_script( 'meit-frontend-edit', MEIT_URI . '/assets/js/frontend-edit.js', array(), meit_asset_version( 'assets/js/frontend-edit.js' ), true );
		wp_localize_script(
			'meit-frontend-edit',
			'meitFrontEdit',
			array(
				'edit'    => esc_url_raw( add_query_arg( array( 'post' => $id, 'action' => 'edit' ), admin_url( 'post.php' ) ) ),
				'isPage'  => 'page' === get_post_type( $id ),
				'section' => __( 'Abschnitt bearbeiten', 'meit' ),
				'hero'    => 'page' === get_post_type( $id ) ? __( 'Seitenkopf bearbeiten', 'meit' ) : __( 'Artikel bearbeiten', 'meit' ),
				'off'     => __( 'Bearbeiten-Knöpfe ausblenden', 'meit' ),
				'on'      => __( 'Bearbeiten-Knöpfe einblenden', 'meit' ),
			)
		);
	}
);


/*
 * ---------------------------------------------------------------------------
 * Seitenvorlagen: neue Seite im ME-IT-Aufbau als Entwurf anlegen.
 * ---------------------------------------------------------------------------
 */

/**
 * Vorlagen laden (nur bei Bedarf).
 *
 * @return array
 */
function meit_baukasten_templates() {
	require_once MEIT_DIR . '/content/templates.php';
	return meit_page_templates();
}

add_action(
	'admin_post_meit_new_page',
	function () {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'meit' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'meit_new_page' );
		$slug      = isset( $_POST['tpl'] ) ? sanitize_key( wp_unslash( $_POST['tpl'] ) ) : '';
		$templates = meit_baukasten_templates();
		if ( ! isset( $templates[ $slug ] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=meit-baukasten' ) );
			exit;
		}
		$tpl  = $templates[ $slug ];
		$meta = array();
		foreach ( (array) $tpl['meta'] as $key => $value ) {
			$meta[ $key ] = '_meit_cta1_url' === $key && 0 !== strpos( $value, '#' ) ? esc_url_raw( $value ) : sanitize_text_field( $value );
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $tpl['page_title'],
					'post_content' => $tpl['content'],
					'meta_input'   => $meta,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		wp_safe_redirect( add_query_arg( 'meit_new', $slug, get_edit_post_link( $id, 'raw' ) ) );
		exit;
	}
);

/**
 * Editor-Hilfe: erinnert an offene Platzhalter „[Hier: …]“ (Hinweis oben und vor dem Veröffentlichen).
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_script(
			'meit-editor-checks',
			MEIT_URI . '/assets/js/editor-checks.js',
			array( 'wp-data', 'wp-element', 'wp-plugins', 'wp-editor' ),
			meit_asset_version( 'assets/js/editor-checks.js' ),
			true
		);
	}
);
