<?php
/**
 * Verarbeitung des Kontaktformulars (Block baukasten/formular).
 *
 * Ablauf: Nonce prüfen → Honigtopf → Mindest-Ausfüllzeit → Anfragen pro IP begrenzen →
 * Felder prüfen → wp_mail() an den Empfänger (Antwort an den Absender) → zurück zur Seite.
 * Es wird nichts gespeichert; für die Begrenzung liegt nur ein Zähler unter einem
 * gesalzenen Hash der IP-Adresse kurz in einem Transient.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_nopriv_baukasten_formular', 'baukasten_formular_verarbeiten' );
add_action( 'admin_post_baukasten_formular', 'baukasten_formular_verarbeiten' );

/**
 * Felder, die im Fehlerfall markiert werden können.
 *
 * @return string[]
 */
function baukasten_formular_feldnamen() {
	return array( 'name', 'email', 'telefon', 'anliegen', 'nachricht', 'einwilligung' );
}

/**
 * Zählt die Formulare auf einer Seite (für eindeutige IDs).
 *
 * @return int 1 für das erste Formular, 2 für das zweite …
 */
function baukasten_formular_naechste_nummer() {
	static $nummer = 0;
	return ++$nummer;
}

/**
 * Empfänger der Anfragen.
 *
 * @return string
 */
function baukasten_formular_empfaenger() {
	foreach ( array( 'empfaenger', 'email' ) as $feld ) {
		$adresse = baukasten_einstellung( $feld );
		if ( is_email( $adresse ) ) {
			return $adresse;
		}
	}
	return (string) get_option( 'admin_email' );
}

/**
 * Zeitstempel mit Signatur für die Mindest-Ausfüllzeit.
 *
 * @param int $zeit Unix-Zeit.
 * @return string
 */
function baukasten_formular_zeitmarke( $zeit ) {
	return $zeit . '.' . substr( wp_hash( 'baukasten_formular_zeit|' . $zeit, 'nonce' ), 0, 16 );
}

/**
 * Schlüssel für die Begrenzung pro IP – nur ein gesalzener Hash, nie die IP selbst.
 *
 * @return string
 */
function baukasten_formular_limit_schluessel() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	/**
	 * Filtert die IP-Adresse, z. B. hinter einem vertrauenswürdigen Proxy.
	 *
	 * @param string $ip IP-Adresse aus REMOTE_ADDR.
	 */
	$ip = (string) apply_filters( 'baukasten_formular_ip', $ip );

	return 'bk_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * Zählt einen Versuch und meldet, ob das Limit überschritten ist.
 *
 * @return bool True, wenn zu viele Anfragen.
 */
function baukasten_formular_limit_erreicht() {
	$schluessel = baukasten_formular_limit_schluessel();
	$anzahl     = (int) get_transient( $schluessel );

	/** Höchstzahl an Anfragen je IP im Zeitfenster. */
	$maximum = max( 1, (int) apply_filters( 'baukasten_formular_limit', 5 ) );
	/** Zeitfenster in Sekunden. */
	$fenster = max( 60, (int) apply_filters( 'baukasten_formular_zeitfenster', HOUR_IN_SECONDS ) );

	if ( $anzahl >= $maximum ) {
		return true;
	}

	set_transient( $schluessel, $anzahl + 1, $fenster );
	return false;
}

/**
 * Leitet zurück zur Formularseite und beendet die Anfrage.
 *
 * @param string   $ziel   Seite, auf der das Formular steht.
 * @param string   $anker  ID des Formulars.
 * @param string   $status danke oder fehler.
 * @param string   $grund  Fehlergrund (felder, sitzung, limit, versand).
 * @param string[] $felder Fehlerhafte Felder.
 */
function baukasten_formular_zurueck( $ziel, $anker, $status, $grund = '', $felder = array() ) {
	$args = array(
		'bk_status' => $status,
		'bk_form'   => $anker,
	);

	if ( '' !== $grund ) {
		$args['bk_grund'] = $grund;
	}

	if ( $felder ) {
		$args['bk_felder'] = implode( ',', $felder );
	}

	$url = add_query_arg( $args, $ziel ) . '#' . $anker;

	wp_safe_redirect( $url, 303 );
	exit;
}

/**
 * Liest ein Textfeld aus $_POST.
 *
 * @param string $name Feldname.
 * @return string Unbereinigter, entschrägter Wert.
 */
function baukasten_formular_roh( $name ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce wird in baukasten_formular_verarbeiten() geprüft.
	if ( ! isset( $_POST[ $name ] ) || ! is_string( $_POST[ $name ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Bereinigung beim Aufrufer.
	return wp_unslash( $_POST[ $name ] );
}

/**
 * Länge eines Textes in Zeichen.
 *
 * @param string $text Text.
 * @return int
 */
function baukasten_formular_laenge( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

/**
 * Verarbeitet das abgeschickte Formular.
 */
function baukasten_formular_verarbeiten() {
	$startseite = home_url( '/' );
	$ziel       = wp_validate_redirect( esc_url_raw( baukasten_formular_roh( '_bk_seite' ) ), $startseite );
	$ziel       = '' !== $ziel ? $ziel : $startseite;
	$ziel       = remove_query_arg( array( 'bk_status', 'bk_form', 'bk_grund', 'bk_felder' ), $ziel );
	$anker      = sanitize_title( baukasten_formular_roh( '_bk_anker' ) );
	$anker      = '' !== $anker ? $anker : 'kontaktformular';

	// 1. Nonce.
	$nonce = sanitize_text_field( baukasten_formular_roh( '_bk_nonce' ) );
	if ( ! wp_verify_nonce( $nonce, 'baukasten_formular' ) ) {
		baukasten_formular_zurueck( $ziel, $anker, 'fehler', 'sitzung' );
	}

	// 2. Honigtopf: Menschen sehen das Feld nicht. Bots bekommen scheinbar Erfolg.
	if ( '' !== trim( baukasten_formular_roh( 'bk_webseite' ) ) ) {
		baukasten_formular_zurueck( $ziel, $anker, 'danke' );
	}

	// 3. Mindest-Ausfüllzeit (3 Sekunden) mit signiertem Zeitstempel.
	$marke = sanitize_text_field( baukasten_formular_roh( '_bk_zeit' ) );
	$teile = explode( '.', $marke );
	$zeit  = isset( $teile[0] ) ? (int) $teile[0] : 0;
	if ( ! $zeit || ! hash_equals( baukasten_formular_zeitmarke( $zeit ), $marke ) || ( time() - $zeit ) < 3 ) {
		baukasten_formular_zurueck( $ziel, $anker, 'danke' );
	}

	// 4. Begrenzung pro IP (Hash).
	if ( baukasten_formular_limit_erreicht() ) {
		baukasten_formular_zurueck( $ziel, $anker, 'fehler', 'limit' );
	}

	// 5. Felder bereinigen und prüfen.
	$name      = sanitize_text_field( baukasten_formular_roh( 'bk_name' ) );
	$email     = sanitize_email( baukasten_formular_roh( 'bk_email' ) );
	$telefon   = baukasten_telefon_bereinigen( baukasten_formular_roh( 'bk_telefon' ) );
	$anliegen  = sanitize_text_field( baukasten_formular_roh( 'bk_anliegen' ) );
	$nachricht = sanitize_textarea_field( baukasten_formular_roh( 'bk_nachricht' ) );

	$einwilligung_noetig = '1' === baukasten_formular_roh( '_bk_einwilligung_noetig' );
	$telefon_pflicht     = '1' === baukasten_formular_roh( '_bk_telefon_pflicht' );

	$fehler = array();

	if ( '' === $name || baukasten_formular_laenge( $name ) > 100 ) {
		$fehler[] = 'name';
	}
	if ( ! is_email( $email ) || baukasten_formular_laenge( $email ) > 190 ) {
		$fehler[] = 'email';
	}
	if ( ( $telefon_pflicht && '' === $telefon ) || baukasten_formular_laenge( $telefon ) > 40 ) {
		$fehler[] = 'telefon';
	}
	if ( baukasten_formular_laenge( $anliegen ) > 150 ) {
		$fehler[] = 'anliegen';
	}
	$laenge = baukasten_formular_laenge( $nachricht );
	if ( $laenge < 10 || $laenge > 5000 ) {
		$fehler[] = 'nachricht';
	}
	if ( $einwilligung_noetig && '1' !== baukasten_formular_roh( 'bk_einwilligung' ) ) {
		$fehler[] = 'einwilligung';
	}

	if ( $fehler ) {
		baukasten_formular_zurueck( $ziel, $anker, 'fehler', 'felder', $fehler );
	}

	// 6. E-Mail zusammenstellen.
	$firma = baukasten_firmenname();

	/* translators: 1: Firmen- oder Website-Name, 2: Name des Absenders. */
	$betreff = sprintf( __( 'Neue Anfrage über %1$s von %2$s', 'baukasten' ), $firma, $name );

	$zeilen   = array();
	$zeilen[] = __( 'Name', 'baukasten' ) . ': ' . $name;
	$zeilen[] = __( 'E-Mail', 'baukasten' ) . ': ' . $email;
	if ( '' !== $telefon ) {
		$zeilen[] = __( 'Telefon', 'baukasten' ) . ': ' . $telefon;
	}
	if ( '' !== $anliegen ) {
		$zeilen[] = __( 'Anliegen', 'baukasten' ) . ': ' . $anliegen;
	}
	$zeilen[] = '';
	$zeilen[] = __( 'Nachricht', 'baukasten' ) . ':';
	$zeilen[] = $nachricht;
	$zeilen[] = '';
	$zeilen[] = '--';
	/* translators: %s: Adresse der Seite mit dem Formular. */
	$zeilen[] = sprintf( __( 'Gesendet über das Formular auf %s', 'baukasten' ), $ziel );
	if ( $einwilligung_noetig ) {
		$zeilen[] = __( 'Der Absender hat der Verarbeitung seiner Angaben zur Bearbeitung der Anfrage zugestimmt.', 'baukasten' );
	}

	// Name für den Reply-To-Kopf: keine Zeichen, die den Header verändern könnten.
	$antwort_name = trim( preg_replace( '/[^\p{L}\p{N} .\'\-]/u', '', $name ) );
	$antwort_an   = '' !== $antwort_name ? '"' . $antwort_name . '" <' . $email . '>' : $email;

	$kopfzeilen = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $antwort_an,
	);

	/**
	 * Filtert die Mail vor dem Versand (z. B. für einen zweiten Empfänger).
	 *
	 * @param array $mail Schlüssel: an, betreff, text, kopfzeilen.
	 */
	$mail = (array) apply_filters(
		'baukasten_formular_mail',
		array(
			'an'         => baukasten_formular_empfaenger(),
			'betreff'    => $betreff,
			'text'       => implode( "\n", $zeilen ),
			'kopfzeilen' => $kopfzeilen,
		)
	);

	$gesendet = wp_mail( $mail['an'], $mail['betreff'], $mail['text'], $mail['kopfzeilen'] );

	if ( ! $gesendet ) {
		baukasten_formular_zurueck( $ziel, $anker, 'fehler', 'versand' );
	}

	// 7. Danke-Seite (falls im Block hinterlegt) oder zurück zum Formular.
	$danke = wp_validate_redirect( esc_url_raw( baukasten_formular_roh( '_bk_danke' ) ), '' );
	if ( '' !== $danke ) {
		wp_safe_redirect( $danke, 303 );
		exit;
	}

	baukasten_formular_zurueck( $ziel, $anker, 'danke' );
}
