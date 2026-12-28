<?php
/**
 * Urlaub & Feiertage: Tage, an denen niemand erreichbar ist.
 *
 * - Gesetzliche Feiertage in Österreich (§ 7 Arbeitsruhegesetz) werden für jedes Jahr berechnet.
 * - Urlaub und andere freie Tage: ME-IT Baukasten → „Urlaub & Feiertage“.
 * - Anzeige: Kontaktkarte auf der Kontaktseite, Live-Status „Jetzt erreichbar“, KI-Chat und
 *   strukturierte Daten (specialOpeningHoursSpecification). Vergangenes fällt von selbst weg.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Heute nach Wiener Zeit.
 *
 * @return string JJJJ-MM-TT.
 */
function meit_schliess_heute() {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Vienna' ) ) )->format( 'Y-m-d' );
}

/**
 * Ostersonntag plus Tage (gregorianisch, ohne PHP-Erweiterung „calendar“).
 *
 * @param int $y    Jahr.
 * @param int $plus Tage nach (oder vor) Ostersonntag.
 * @return string JJJJ-MM-TT.
 */
function meit_ostern( $y, $plus = 0 ) {
	$a     = $y % 19;
	$b     = intdiv( $y, 100 );
	$c     = $y % 100;
	$h     = ( 19 * $a + $b - intdiv( $b, 4 ) - intdiv( $b - intdiv( $b + 8, 25 ) + 1, 3 ) + 15 ) % 30;
	$l     = ( 32 + 2 * ( $b % 4 ) + 2 * intdiv( $c, 4 ) - $h - $c % 4 ) % 7;
	$m     = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$n     = $h + $l - 7 * $m + 114;
	$date  = new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $y, intdiv( $n, 31 ), $n % 31 + 1 ), new DateTimeZone( 'UTC' ) );
	return $date->modify( sprintf( '%+d days', $plus ) )->format( 'Y-m-d' );
}

/**
 * Die 13 gesetzlichen Feiertage eines Jahres.
 *
 * @param int $y Jahr.
 * @return array Datum => Name, nach Datum sortiert.
 */
function meit_feiertage( $y ) {
	$tage = array(
		$y . '-01-01'          => 'Neujahr',
		$y . '-01-06'          => 'Heilige Drei Könige',
		meit_ostern( $y, 1 )   => 'Ostermontag',
		$y . '-05-01'          => 'Staatsfeiertag',
		meit_ostern( $y, 39 )  => 'Christi Himmelfahrt',
		meit_ostern( $y, 50 )  => 'Pfingstmontag',
		meit_ostern( $y, 60 )  => 'Fronleichnam',
		$y . '-08-15'          => 'Mariä Himmelfahrt',
		$y . '-10-26'          => 'Nationalfeiertag',
		$y . '-11-01'          => 'Allerheiligen',
		$y . '-12-08'          => 'Mariä Empfängnis',
		$y . '-12-25'          => 'Christtag',
		$y . '-12-26'          => 'Stefanitag',
	);
	ksort( $tage );
	return $tage;
}

/**
 * Tage, die kein gesetzlicher Feiertag sind, an denen aber viele Betriebe jedes Jahr zu haben.
 *
 * @return array Schlüssel => Name.
 */
function meit_schliess_jaehrlich_moeglich() {
	return array(
		'karfreitag' => 'Karfreitag',
		'12-24'      => 'Heiliger Abend',
		'12-31'      => 'Silvester',
	);
}

/**
 * Datum prüfen.
 *
 * @param string $d JJJJ-MM-TT.
 * @return string Gültiges Datum oder ''.
 */
function meit_schliess_datum( $d ) {
	return is_string( $d ) && preg_match( '/^(20\d{2})-(\d{2})-(\d{2})$/', $d, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $d : '';
}

/**
 * Gespeicherte Einstellungen. Solange auf der neuen Seite nichts gespeichert wurde, gelten die
 * Angaben aus dem früheren Customizer-Feld „Zusätzlich geschlossen (Betriebsurlaub)“ weiter.
 *
 * @return array { eintraege: [von, bis, text][], jaehrlich: string[] }
 */
function meit_schliess_optionen() {
	$opt = get_option( 'meit_schliesstage' );
	if ( is_array( $opt ) ) {
		return array(
			'eintraege' => isset( $opt['eintraege'] ) ? (array) $opt['eintraege'] : array(),
			'jaehrlich' => isset( $opt['jaehrlich'] ) ? (array) $opt['jaehrlich'] : array(),
		);
	}
	$alt = array();
	foreach ( explode( ',', (string) meit_opt( 'closed_dates' ) ) as $part ) {
		if ( preg_match_all( '/(\d{1,2})\.(\d{1,2})\.(\d{4})/', $part, $m, PREG_SET_ORDER ) ) {
			$von = sprintf( '%04d-%02d-%02d', $m[0][3], $m[0][2], $m[0][1] );
			$bis = isset( $m[1] ) ? sprintf( '%04d-%02d-%02d', $m[1][3], $m[1][2], $m[1][1] ) : $von;
			if ( meit_schliess_datum( $von ) && meit_schliess_datum( $bis ) ) {
				$alt[] = array( min( $von, $bis ), max( $von, $bis ), 'Betriebsurlaub' );
			}
		}
	}
	return array(
		'eintraege' => $alt,
		'jaehrlich' => array(),
	);
}

/**
 * Eigene Schließtage (Urlaub und jährliche Tage, ohne gesetzliche Feiertage) ab heute.
 *
 * @return array [von, bis, text][]
 */
function meit_schliess_eigene() {
	$heute = meit_schliess_heute();
	$jahr  = (int) substr( $heute, 0, 4 );
	$opt   = meit_schliess_optionen();
	$out   = array();
	foreach ( $opt['eintraege'] as $e ) {
		if ( is_array( $e ) && isset( $e[0], $e[1], $e[2] ) && $e[1] >= $heute ) {
			$out[] = array( $e[0], $e[1], $e[2] );
		}
	}
	$namen = meit_schliess_jaehrlich_moeglich();
	foreach ( array( $jahr, $jahr + 1 ) as $y ) {
		foreach ( $opt['jaehrlich'] as $k ) {
			if ( ! isset( $namen[ $k ] ) ) {
				continue;
			}
			$d = 'karfreitag' === $k ? meit_ostern( $y, -2 ) : $y . '-' . $k;
			if ( $d >= $heute ) {
				$out[] = array( $d, $d, $namen[ $k ] );
			}
		}
	}
	sort( $out );
	return $out;
}

/**
 * Alle Schließtage ab heute: Feiertage der nächsten zwölf Monate und alle eigenen Einträge.
 *
 * @return array [von, bis, text, urlaub][] nach Datum sortiert.
 */
function meit_schliesstage() {
	$heute = meit_schliess_heute();
	$jahr  = (int) substr( $heute, 0, 4 );
	$ende  = ( $jahr + 1 ) . substr( $heute, 4 );
	$out   = array();
	foreach ( meit_schliess_eigene() as $e ) {
		if ( $e[0] === $e[1] && $e[0] > $ende ) {
			continue;
		}
		$out[] = array( $e[0], $e[1], $e[2], $e[0] !== $e[1] );
	}
	foreach ( meit_feiertage( $jahr ) + meit_feiertage( $jahr + 1 ) as $d => $name ) {
		if ( $d >= $heute && $d < $ende ) {
			$out[] = array( $d, $d, $name, false );
		}
	}
	usort(
		$out,
		function ( $a, $b ) {
			return strcmp( $a[0] . $a[1], $b[0] . $b[1] );
		}
	);
	return $out;
}

/**
 * Datum oder Zeitraum zum Lesen: „Fr, 1. Jänner 2027“, „9. bis 20. August 2027“.
 *
 * @param string $von JJJJ-MM-TT.
 * @param string $bis JJJJ-MM-TT.
 * @return string
 */
function meit_schliess_text( $von, $bis ) {
	$monate = array( 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	$teil   = function ( $d ) use ( $monate ) {
		return array( (int) substr( $d, 8, 2 ) . '.', $monate[ (int) substr( $d, 5, 2 ) - 1 ], substr( $d, 0, 4 ) );
	};
	$v      = $teil( $von );
	$b      = $teil( $bis );
	if ( $von === $bis ) {
		$wt = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' );
		$t  = $wt[ (int) ( new DateTimeImmutable( $von, new DateTimeZone( 'UTC' ) ) )->format( 'w' ) ] . ', ' . implode( ' ', $v );
	} elseif ( $v[2] !== $b[2] ) {
		$t = implode( ' ', $v ) . ' bis ' . implode( ' ', $b );
	} elseif ( $v[1] !== $b[1] ) {
		$t = $v[0] . ' ' . $v[1] . ' bis ' . implode( ' ', $b );
	} else {
		$t = $v[0] . ' bis ' . implode( ' ', $b );
	}
	// Tag und Monat bleiben in einer Zeile.
	return (string) preg_replace( '/(\d\.) /u', "$1\u{00A0}", $t );
}

/**
 * Liste für die Kontaktkarte: die nächsten vier Einträge, der Rest zum Aufklappen.
 *
 * @return string
 */
function meit_schliesstage_html() {
	$alle = meit_schliesstage();
	if ( ! $alle ) {
		return '';
	}
	$zeilen = function ( $liste ) {
		$h = '';
		foreach ( $liste as $e ) {
			$h .= sprintf(
				'<div class="meit-closed__row%1$s" data-meit-bis="%2$s"><dt>%3$s</dt><dd>%4$s</dd></div>',
				$e[3] ? ' is-urlaub' : '',
				esc_attr( $e[1] ),
				esc_html( meit_schliess_text( $e[0], $e[1] ) ),
				esc_html( $e[2] )
			);
		}
		return '<dl class="meit-closed__list">' . $h . '</dl>';
	};
	$rest = array_slice( $alle, 4 );
	$html = '<div class="meit-closed"><h4>' . esc_html__( 'An diesen Tagen sind wir nicht erreichbar', 'meit' ) . '</h4>' . $zeilen( array_slice( $alle, 0, 4 ) );
	if ( $rest ) {
		$html .= '<details><summary>' . esc_html__( 'Alle weiteren Tage anzeigen', 'meit' ) . '</summary>' . $zeilen( $rest ) . '</details>';
	}
	return $html . '</div>';
}

/* ---------- Admin-Seite ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'meit-baukasten', __( 'Urlaub & Feiertage', 'meit' ), __( 'Urlaub & Feiertage', 'meit' ), 'edit_theme_options', 'meit-schliesstage', 'meit_render_schliesstage_page' );
	}
);

/**
 * Nach dem Speichern alles leeren, worin die Tage stehen: Chat-Wissen und Seiten-Caches.
 */
function meit_schliess_leeren() {
	if ( function_exists( 'meit_chat_flush_knowledge' ) ) {
		meit_chat_flush_knowledge();
	}
	// Der Live-Status steht auf jeder Seite, darum der ganze Cache.
	foreach ( array( 'w3tc_flush_all', 'rocket_clean_domain', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache' ) as $fn ) {
		if ( function_exists( $fn ) ) {
			$fn();
		}
	}
	do_action( 'litespeed_purge_all' );
}

add_action(
	'admin_post_meit_schliesstage',
	function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlt die Berechtigung.', 'meit' ) );
		}
		check_admin_referer( 'meit_schliesstage' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- jedes Feld wird unten einzeln geprüft.
		$in     = isset( $_POST['tage'] ) && is_array( $_POST['tage'] ) ? wp_unslash( $_POST['tage'] ) : array();
		$feld   = function ( $z, $k ) {
			return is_array( $z ) && isset( $z[ $k ] ) && is_string( $z[ $k ] ) ? sanitize_text_field( $z[ $k ] ) : '';
		};
		$out    = array();
		$fehler = 0;
		foreach ( array_slice( $in, 0, 200 ) as $z ) {
			$roh_von = $feld( $z, 'von' );
			$roh_bis = $feld( $z, 'bis' );
			if ( '' === $roh_von && '' === $roh_bis ) {
				continue;
			}
			$von = meit_schliess_datum( '' === $roh_von ? $roh_bis : $roh_von );
			$bis = meit_schliess_datum( '' === $roh_bis ? $roh_von : $roh_bis );
			if ( '' === $von || '' === $bis || $bis < $von ) {
				++$fehler;
				continue;
			}
			$text  = $feld( $z, 'text' );
			$out[] = array( $von, $bis, '' === $text ? 'Betriebsurlaub' : mb_substr( $text, 0, 60 ) );
		}
		sort( $out );
		$jaehrlich = isset( $_POST['jaehrlich'] ) && is_array( $_POST['jaehrlich'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['jaehrlich'] ) ) : array();
		update_option(
			'meit_schliesstage',
			array(
				'eintraege' => $out,
				'jaehrlich' => array_values( array_intersect( array_keys( meit_schliess_jaehrlich_moeglich() ), $jaehrlich ) ),
			),
			true
		);
		meit_schliess_leeren();
		wp_safe_redirect( admin_url( 'admin.php?page=meit-schliesstage&gespeichert=1' . ( $fehler ? '&fehler=' . $fehler : '' ) ) );
		exit;
	}
);

/**
 * Eine Eingabezeile.
 *
 * @param int|string $i Nummer.
 * @param array      $e [von, bis, text].
 */
function meit_schliess_zeile( $i, $e = array( '', '', '' ) ) {
	?>
	<tr>
		<td><input type="date" name="tage[<?php echo esc_attr( $i ); ?>][von]" value="<?php echo esc_attr( $e[0] ); ?>" aria-label="<?php esc_attr_e( 'Erster freier Tag', 'meit' ); ?>"></td>
		<td><input type="date" name="tage[<?php echo esc_attr( $i ); ?>][bis]" value="<?php echo esc_attr( $e[0] === $e[1] ? '' : $e[1] ); ?>" aria-label="<?php esc_attr_e( 'Letzter freier Tag', 'meit' ); ?>"></td>
		<td><input type="text" class="regular-text" maxlength="60" name="tage[<?php echo esc_attr( $i ); ?>][text]" value="<?php echo esc_attr( $e[2] ); ?>" placeholder="Betriebsurlaub" aria-label="<?php esc_attr_e( 'Bezeichnung', 'meit' ); ?>"></td>
		<td><button type="button" class="button-link button-link-delete" data-weg><?php esc_html_e( 'Entfernen', 'meit' ); ?></button></td>
	</tr>
	<?php
}

/**
 * Seite „Urlaub & Feiertage“.
 */
function meit_render_schliesstage_page() {
	$opt   = meit_schliess_optionen();
	$heute = meit_schliess_heute();
	$jahr  = (int) substr( $heute, 0, 4 );
	$i     = 0;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Meldungen nach dem Speichern.
	$ok     = isset( $_GET['gespeichert'] );
	$fehler = isset( $_GET['fehler'] ) ? absint( $_GET['fehler'] ) : 0;
	// phpcs:enable
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Urlaub & Feiertage', 'meit' ); ?></h1>
		<?php if ( $ok ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Gespeichert. Kontaktseite, „Jetzt erreichbar“ und KI-Chat sind aktualisiert.', 'meit' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $fehler ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Mindestens ein Eintrag wurde nicht übernommen, weil das Ende vor dem Beginn liegt oder ein Datum ungültig ist. Bitte neu eintragen.', 'meit' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Hier eingetragene Tage stehen auf der Kontaktseite. An diesen Tagen zeigt die Website „nicht erreichbar“ und den nächsten offenen Tag. Vergangene Einträge verschwinden von selbst von der Website.', 'meit' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="meit_schliesstage">
			<?php wp_nonce_field( 'meit_schliesstage' ); ?>
			<h2><?php esc_html_e( 'Urlaub und andere freie Tage', 'meit' ); ?></h2>
			<table class="widefat striped" style="max-width:56rem">
				<thead><tr><th><?php esc_html_e( 'Von', 'meit' ); ?></th><th><?php esc_html_e( 'Bis (bei einem Tag leer lassen)', 'meit' ); ?></th><th><?php esc_html_e( 'Bezeichnung auf der Website', 'meit' ); ?></th><th></th></tr></thead>
				<tbody id="meit-schliess">
					<?php
					foreach ( $opt['eintraege'] as $e ) {
						meit_schliess_zeile( $i++, $e );
					}
					meit_schliess_zeile( $i++ );
					?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="meit-schliess-neu"><?php esc_html_e( 'Weitere Zeile', 'meit' ); ?></button></p>
			<template id="meit-schliess-leer"><?php meit_schliess_zeile( '__N__' ); ?></template>

			<h2><?php esc_html_e( 'Jedes Jahr geschlossen', 'meit' ); ?></h2>
			<p><?php esc_html_e( 'Das sind keine gesetzlichen Feiertage. Bitte nur anhaken, wenn an diesen Tagen wirklich immer geschlossen ist.', 'meit' ); ?></p>
			<fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'Jedes Jahr geschlossen', 'meit' ); ?></legend>
				<?php foreach ( meit_schliess_jaehrlich_moeglich() as $k => $name ) : ?>
					<label style="display:block;margin:.4em 0"><input type="checkbox" name="jaehrlich[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $opt['jaehrlich'], true ) ); ?>> <?php echo esc_html( $name . ( 'karfreitag' === $k ? '' : ' (' . (int) substr( $k, 3 ) . '. Dezember)' ) ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<?php submit_button( __( 'Speichern', 'meit' ) ); ?>
		</form>
		<h2><?php esc_html_e( 'Gesetzliche Feiertage in Österreich', 'meit' ); ?></h2>
		<p><?php esc_html_e( 'Automatisch für jedes Jahr berechnet, hier ist nichts zu tun.', 'meit' ); ?></p>
		<div style="display:flex;flex-wrap:wrap;gap:1.5rem">
			<?php foreach ( array( $jahr, $jahr + 1 ) as $y ) : ?>
				<table class="widefat striped" style="width:auto;min-width:22rem">
					<thead><tr><th colspan="2"><?php echo (int) $y; ?></th></tr></thead>
					<tbody>
						<?php foreach ( meit_feiertage( $y ) as $d => $name ) : ?>
							<tr><td><?php echo esc_html( meit_schliess_text( $d, $d ) ); ?></td><td><?php echo esc_html( $name ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>
		</div>
	</div>
	<script>
	( function () {
		var liste = document.getElementById( 'meit-schliess' ), n = <?php echo (int) $i; ?>;
		document.getElementById( 'meit-schliess-neu' ).addEventListener( 'click', function () {
			liste.insertAdjacentHTML( 'beforeend', document.getElementById( 'meit-schliess-leer' ).innerHTML.replace( /__N__/g, n++ ) );
			liste.lastElementChild.querySelector( 'input' ).focus();
		} );
		liste.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-weg]' ) ) { e.target.closest( 'tr' ).remove(); }
		} );
	}() );
	</script>
	<?php
}
