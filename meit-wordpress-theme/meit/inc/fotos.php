<?php
/**
 * Echte Fotos an einzelnen Plätzen (seit 2.62.0): die fünf Karten „Für wen wir arbeiten“ auf der
 * Startseite und je ein breites Bild unter dem Einstieg einzelner Leistungsseiten.
 *
 * Die Dateien liegen im Theme (assets/img/fotos), eingesetzt wird erst bei der Ausgabe – kein Import nötig.
 * Ein selbst gewähltes Bild auf einer Karte bleibt unberührt. Fotos: Unsplash (Unsplash-Lizenz).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Karten der Startseite: Schlüssel des bisherigen Bilds aus media.json => [ Datei, Alternativtext ].
 *
 * @return array<string,array>
 */
function meit_foto_karten() {
	return (array) apply_filters(
		'meit_foto_karten',
		array(
			'hero-services'   => array( 'karte-unternehmen', 'Netzwerkkabel in einem nummerierten Patchfeld (Symbolbild)' ),
			'hero-ordination' => array( 'karte-ordination', 'Hände an einer Tastatur, daneben ein Stethoskop (Symbolbild)' ),
			'hero-neugruender' => array( 'karte-gruender', 'Eine Schneiderin telefoniert in ihrem Atelier am Laptop (Symbolbild)' ),
			'hero-hardware'   => array( 'karte-hardware', 'Ein Techniker verkabelt einen geöffneten PC (Symbolbild)' ),
			'hero-privat'     => array( 'karte-privat', 'Ein älteres Paar sitzt im Wohnzimmer am Laptop (Symbolbild)' ),
		)
	);
}

/**
 * Leistungsseiten mit breitem Foto: Adresse der Seite => [ Datei, Alternativtext ].
 *
 * @return array<string,array>
 */
function meit_foto_seiten() {
	return (array) apply_filters(
		'meit_foto_seiten',
		array(
			'netzwerk-wlan-loesungen' => array( 'breit-netzwerk', 'Netzwerk-Switches mit gebündelten blauen Kabeln (Symbolbild)' ),
			'virtualisierung'         => array( 'breit-virtualisierung', 'Ein Techniker steckt Kabel an einem Serverschrank (Symbolbild)' ),
			'it-fuer-ordinationen'    => array( 'breit-ordination', 'Hände an einer Tastatur, davor ein Stethoskop (Symbolbild)' ),
			'neugruender'             => array( 'breit-gruender', 'Drei Frauen arbeiten an einem Holztisch an ihren Laptops (Symbolbild)' ),
			'pc-laptop-service'       => array( 'breit-pc', 'Geöffneter Laptop mit Werkzeug auf einer Arbeitsmatte (Symbolbild)' ),
		)
	);
}

/** Adresse einer Fotodatei samt Version, '' wenn sie fehlt. */
function meit_foto_url( $name ) {
	$rel = 'assets/img/fotos/' . $name . '.webp';
	return file_exists( MEIT_DIR . '/' . $rel ) ? MEIT_URI . '/' . $rel . '?ver=' . MEIT_VERSION : '';
}

/**
 * Foto für eine Karte, deren Bild noch das mitgelieferte Themenbild ist.
 *
 * @param int $id Bild-ID aus der Mediathek.
 * @return array|null [ Adresse, Breite, Höhe, Alternativtext ]
 */
function meit_foto_karte( $id ) {
	$key    = (string) get_post_meta( $id, '_meit_media_key', true );
	$karten = meit_foto_karten();
	$url    = isset( $karten[ $key ] ) ? meit_foto_url( $karten[ $key ][0] ) : '';
	return $url ? array( $url, 940, 1120, $karten[ $key ][1] ) : null;
}

/**
 * Breites Foto unter dem Einstiegskasten einer Leistungsseite einsetzen.
 *
 * @param array  $blocks Angeordnete Blöcke aus meit_lp_umbau().
 * @param string $slug   Adresse der Seite.
 * @return array
 */
function meit_foto_einsetzen( $blocks, $slug ) {
	$fotos = meit_foto_seiten();
	$url   = isset( $fotos[ $slug ] ) ? meit_foto_url( $fotos[ $slug ][0] ) : '';
	$handy = $url ? meit_foto_url( $fotos[ $slug ][0] . '-handy' ) : '';
	if ( ! $url ) {
		return $blocks;
	}
	$html = '<figure class="lp-foto alignwide"><picture>'
		. ( $handy ? '<source media="(max-width: 50em)" srcset="' . esc_url( $handy ) . '" width="800" height="600">' : '' )
		. '<img src="' . esc_url( $url ) . '" width="1600" height="640" alt="' . esc_attr( $fotos[ $slug ][1] ) . '" loading="lazy" decoding="async"></picture></figure>';
	foreach ( $blocks as $i => $s ) {
		foreach ( $s['innerBlocks'] as $k => $b ) {
			if ( ! meit_lp_hat( $b, 'lp-kasten' ) ) {
				continue;
			}
			$in = $s['innerBlocks'];
			array_splice(
				$in,
				$k + 1,
				0,
				array(
					array(
						'blockName'    => 'core/html',
						'attrs'        => array(),
						'innerBlocks'  => array(),
						'innerHTML'    => $html,
						'innerContent' => array( $html ),
					),
				)
			);
			$blocks[ $i ] = meit_lp_innen( $s, $in );
			return $blocks;
		}
	}
	return $blocks;
}
