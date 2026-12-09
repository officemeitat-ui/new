<?php
/**
 * Fragebogen mit mitlaufender Auswertung – gemeinsame Ausgabe für den Cyberversicherungs-Check
 * (inc/cyber.php), den Microsoft-365-Check (inc/m365.php) und den Netzwerk- & WLAN-Check (inc/netzwerk.php).
 *
 * Die Checks teilen Aufbau, Stil (assets/css/cyber.css) und Auswertung (assets/js/cyber.js): Bereiche mit
 * Fragen, Antworten „Ja / Teilweise / Nein / Weiß nicht“, offene Punkte sortiert nach Wichtigkeit, Ausdruck als
 * Checkliste und auf Wunsch das Ergebnis im Sicherheitsprofil. Ausgewertet wird nur im Browser.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse und Titel einer Seite – oder eines Ratgeber-Artikels mit „post:adresse“. Ein angehängtes
 * „#anker“ springt zu einer Überschrift (Ratgeber-Überschriften bekommen ihren Anker in inc/blog.php).
 *
 * @param string $slug Seitenadresse oder „post:“ + Artikeladresse, jeweils optional mit „#anker“.
 * @return array{0:string,1:string} URL und Titel, leer, wenn es die Seite (noch) nicht gibt.
 */
function meit_fb_link( $slug ) {
	$slug   = (string) $slug;
	$anchor = '';
	if ( false !== strpos( $slug, '#' ) ) {
		list( $slug, $anchor ) = explode( '#', $slug, 2 );
		$anchor                = sanitize_title( $anchor );
	}
	if ( 0 === strpos( $slug, 'post:' ) ) {
		$found = get_posts(
			array(
				'post_type'        => 'post',
				'name'             => substr( $slug, 5 ),
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		$page = $found ? $found[0] : null;
	} else {
		$page = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( $slug ) : null;
	}
	if ( ! $page ) {
		return array( '', '' );
	}
	return array( get_permalink( $page ) . ( $anchor ? '#' . $anchor : '' ), html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Fragebogen ausgeben.
 *
 * @param array $s Einstellungen: groups, title, intro, level, eyebrow, eyebrow_icon, uid, core,
 *                 t (Texte für die Auswertung), side (HTML neben der Auswertung), note, pf (Schlüssel im
 *                 Sicherheitsprofil), class (zusätzliche Klassen).
 * @return string
 */
function meit_render_fragebogen( $s ) {
	$s       = wp_parse_args(
		$s,
		array(
			'groups'       => array(),
			'title'        => '',
			'intro'        => '',
			'level'        => 2,
			'eyebrow'      => '',
			'eyebrow_icon' => 'file-check',
			'uid'          => 'meitfb-',
			'core'         => '',
			't'            => array(),
			'side'         => '',
			'note'         => '',
			'pf'           => '',
			'class'        => '',
		)
	);
	$tag     = 3 === (int) $s['level'] ? 'h3' : 'h2';
	$gtag    = 'h2' === $tag ? 'h3' : 'h4';
	$uid     = wp_unique_id( $s['uid'] );
	$contact = meit_fb_link( 'contact' );
	$groups  = $s['groups'];
	$total   = 0;
	foreach ( $groups as $g ) {
		$total += count( $g['q'] );
	}
	$config = array(
		'contact' => $contact[0],
		'total'   => $total,
		't'       => $s['t'],
	);
	if ( $s['pf'] ) {
		$config['pf'] = $s['pf'];
	}

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_style( 'meit-cyber' );
		wp_enqueue_script( 'meit-cyber' );
		if ( function_exists( 'meit_profil_enqueue' ) && function_exists( 'meit_profil_url' ) && meit_profil_url() ) {
			meit_profil_enqueue();
		}
	}

	$answers = array(
		'2' => __( 'Ja', 'meit' ),
		'1' => __( 'Teilweise', 'meit' ),
		'0' => __( 'Nein', 'meit' ),
		'u' => __( 'Weiß nicht', 'meit' ),
	);

	ob_start();
	?>
	<div class="meit-cyb__head">
		<p class="meit-cyb__eyebrow"><?php echo meit_icon( $s['eyebrow_icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $s['eyebrow'] ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-cyb__title"><?php echo esc_html( $s['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $s['intro'] ) : ?>
			<p class="meit-cyb__intro"><?php echo esc_html( $s['intro'] ); ?></p>
		<?php endif; ?>
		<p class="meit-cyb__date" data-cyb-date hidden></p>
	</div>
	<div class="meit-cyb__grid">
		<form class="meit-cyb__form" novalidate>
			<div class="meit-cyb__mini" aria-hidden="true"><span class="meit-cyb__mini-bar"><i data-cyb-minibar></i></span><span data-cyb-mini><?php echo esc_html( sprintf( '0/%d', $total ) ); ?></span><a href="#<?php echo esc_attr( $uid ); ?>-panel" tabindex="-1"><?php esc_html_e( 'Auswertung', 'meit' ); ?></a></div>
			<?php
			$n = 0;
			foreach ( $groups as $gi => $g ) :
				$gid = $uid . '-g' . $gi;
				?>
				<section class="meit-cyb__group" aria-labelledby="<?php echo esc_attr( $gid ); ?>">
					<<?php echo esc_attr( $gtag ); ?> class="meit-cyb__gtitle" id="<?php echo esc_attr( $gid ); ?>"><span class="meit-cyb__gicon"><?php echo meit_icon( $g['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $g['title'] ); ?></<?php echo esc_attr( $gtag ); ?>>
					<?php
					foreach ( $g['q'] as $q ) :
						++$n;
						$link = meit_fb_link( $q['slug'] );
						// Kurzer Linktext („Mehr zu …“), wenn der Seitentitel zu lang ist.
						if ( $link[0] && ! empty( $q['label'] ) ) {
							$link[1] = $q['label'];
						}
						?>
						<fieldset class="meit-cyb__q" data-q="<?php echo esc_attr( $q['id'] ); ?>" data-core="<?php echo $q['core'] ? '1' : '0'; ?>" data-short="<?php echo esc_attr( $q['short'] ); ?>" data-rec="<?php echo esc_attr( $q['rec'] ); ?>" data-link="<?php echo esc_url( $link[0] ); ?>" data-link-text="<?php echo esc_attr( $link[1] ); ?>">
							<legend class="meit-cyb__legend"><span class="meit-cyb__num"><?php echo esc_html( sprintf( '%02d', $n ) ); ?></span><span class="meit-cyb__qt"><?php echo esc_html( $q['q'] ); ?><?php if ( $q['core'] ) : ?> <span class="meit-cyb__core"><?php echo esc_html( $s['core'] ); ?></span><?php endif; ?></span></legend>
							<p class="meit-cyb__why"><?php echo esc_html( $q['why'] ); ?></p>
							<div class="meit-cyb__ans">
								<?php foreach ( $answers as $val => $label ) : ?>
									<label class="meit-cyb__a meit-cyb__a--<?php echo esc_attr( $val ); ?>">
										<input type="radio" name="<?php echo esc_attr( $uid . '-' . $q['id'] ); ?>" value="<?php echo esc_attr( $val ); ?>">
										<span><?php echo esc_html( $label ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
		</form>
		<aside class="meit-cyb__panel" id="<?php echo esc_attr( $uid ); ?>-panel" aria-label="<?php esc_attr_e( 'Auswertung', 'meit' ); ?>" tabindex="-1">
			<div class="meit-cyb__card">
				<p class="meit-cyb__plabel"><?php esc_html_e( 'Auswertung', 'meit' ); ?></p>
				<ol class="meit-cyb__dots" aria-hidden="true">
					<?php for ( $i = 0; $i < $total; $i++ ) : ?>
						<li></li>
					<?php endfor; ?>
				</ol>
				<p class="meit-cyb__count" data-cyb-count><?php echo esc_html( sprintf( '0 von %d beantwortet', $total ) ); ?></p>
				<div class="meit-cyb__status" data-cyb-status aria-live="polite">
					<p class="meit-cyb__level" data-cyb-level><?php esc_html_e( 'Noch keine Antworten', 'meit' ); ?></p>
					<p class="meit-cyb__text" data-cyb-text>
						<span class="meit-cyb__js"><?php esc_html_e( 'Beantworten Sie die Fragen – die Auswertung läuft mit.', 'meit' ); ?></span>
						<span class="meit-cyb__nojs"><?php esc_html_e( 'Für die automatische Auswertung bitte JavaScript aktivieren – oder nutzen Sie die Fragen als Checkliste.', 'meit' ); ?></span>
					</p>
				</div>
				<div class="meit-cyb__gaps" data-cyb-gaps hidden>
					<ol></ol>
				</div>
				<div class="meit-cyb__actions">
					<?php if ( $contact[0] ) : ?>
						<a class="meit-cyb__btn meit-cyb__btn--main" href="<?php echo esc_url( $contact[0] ); ?>" data-cyb-talk><?php esc_html_e( 'Lücken mit ME-IT schließen', 'meit' ); ?></a>
					<?php endif; ?>
					<button type="button" class="meit-cyb__btn" data-cyb-print><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Als Checkliste drucken', 'meit' ); ?></button>
					<button type="button" class="meit-cyb__reset" data-cyb-reset hidden><?php esc_html_e( 'Antworten zurücksetzen', 'meit' ); ?></button>
				</div>
				<div class="meit-cyb__pf" data-cyb-pf></div>
			</div>
			<?php echo $s['side']; // phpcs:ignore WordPress.Security.EscapeOutput -- vom aufrufenden Check zusammengesetzt und dort escaped ?>
		</aside>
	</div>
	<p class="meit-cyb__note">
		<?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span><?php echo esc_html( $s['note'] ); ?></span>
	</p>
	<?php
	$html = ob_get_clean();

	$class = trim( 'meit-cyb ' . $s['class'] );
	$attrs = function_exists( 'get_block_wrapper_attributes' )
		? get_block_wrapper_attributes(
			array(
				'class'       => $class,
				'data-config' => wp_json_encode( $config ),
			)
		)
		: 'class="' . esc_attr( $class ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '"';
	return '<div ' . $attrs . ' data-meit-cyber>' . $html . '</div>';
}

/**
 * Seitenkasten neben der Auswertung: Symbol, kurzer Text, Link.
 *
 * @param string $icon  Symbol.
 * @param string $bold  Fetter Satz.
 * @param string $text  Nachsatz.
 * @param string $url   Ziel.
 * @param string $label Linktext.
 * @param string $data  Zusätzliches Attribut am Link (z. B. data-cyb-ask), sonst leer.
 * @return string
 */
function meit_fb_side( $icon, $bold, $text, $url, $label, $data = '' ) {
	if ( ! $url ) {
		return '';
	}
	// Einrückung wie im übrigen Markup (Kasten steht in der Auswertung, direkt vor </aside>).
	return "\t\t\t\t" . '<div class="meit-cyb__partner">' . "\n\t\t\t\t\t" . '<span class="meit-cyb__partner-icon">' . meit_icon( $icon ) . '</span>' . "\n\t\t\t\t\t"
		. '<p><strong>' . esc_html( $bold ) . '</strong> ' . esc_html( $text ) . '</p>' . "\n\t\t\t\t\t"
		. '<a href="' . esc_url( $url ) . '"' . ( $data ? ' ' . esc_attr( $data ) : '' ) . '>' . esc_html( $label ) . meit_icon( 'arrow-right' ) . '</a>' . "\n\t\t\t\t" . '</div>' . "\n\t\t\t";
}

/**
 * Stil und Skript der Fragebögen (einmal für alle Checks).
 */
add_action(
	'init',
	function () {
		// meit-main gibt es nur auf der Website; im Editor kommen die Grundstile über add_editor_style.
		wp_register_style( 'meit-cyber', MEIT_URI . '/assets/css/cyber.css', is_admin() ? array() : array( 'meit-main' ), meit_asset_version( 'assets/css/cyber.css' ) );
		wp_register_script(
			'meit-cyber',
			MEIT_URI . '/assets/js/cyber.js',
			array(),
			meit_asset_version( 'assets/js/cyber.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	},
	9
);

/**
 * Stil schon im Kopf laden, wenn die Seite einen der Fragebögen enthält (kein Aufflackern).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && ( has_block( 'meit/cyber-check', $post ) || has_block( 'meit/m365-check', $post ) || has_block( 'meit/netz-check', $post ) ) ) {
			wp_enqueue_style( 'meit-cyber' );
		}
	},
	30
);
