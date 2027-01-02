<?php
/**
 * Einstellungsseite Design > Baukasten (Settings API).
 *
 * Firmendaten werden hier einmal eingetragen und von den Blöcken
 * Kontakt, Anrufen, Formular, Aufruf und Held sowie von den Strukturdaten genutzt.
 *
 * @package Baukasten
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mögliche schema.org-Typen für die Strukturdaten.
 *
 * @return array<string,string>
 */
function baukasten_schema_typen() {
	return array(
		'LocalBusiness'              => __( 'Lokales Unternehmen (allgemein)', 'baukasten' ),
		'ProfessionalService'        => __( 'Dienstleister', 'baukasten' ),
		'HomeAndConstructionBusiness' => __( 'Haus- und Baudienstleistung', 'baukasten' ),
		'GeneralContractor'          => __( 'Bauunternehmen / Generalunternehmer', 'baukasten' ),
		'Electrician'                => __( 'Elektriker', 'baukasten' ),
		'Plumber'                    => __( 'Installateur', 'baukasten' ),
		'HVACBusiness'               => __( 'Heizung, Lüftung, Klima', 'baukasten' ),
		'HousePainter'               => __( 'Maler', 'baukasten' ),
		'RoofingContractor'          => __( 'Dachdecker', 'baukasten' ),
		'Locksmith'                  => __( 'Schlüsseldienst', 'baukasten' ),
		'MovingCompany'              => __( 'Umzugsunternehmen', 'baukasten' ),
	);
}

/**
 * Menüpunkt unter Design.
 */
function baukasten_einstellungen_menue() {
	add_theme_page(
		__( 'Baukasten – Firmendaten', 'baukasten' ),
		__( 'Baukasten', 'baukasten' ),
		'manage_options',
		'baukasten',
		'baukasten_einstellungen_seite'
	);
}
add_action( 'admin_menu', 'baukasten_einstellungen_menue' );

/**
 * Einstellung, Abschnitte und Felder registrieren.
 */
function baukasten_einstellungen_registrieren() {
	register_setting(
		'baukasten',
		'baukasten_einstellungen',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'baukasten_einstellungen_bereinigen',
			'default'           => baukasten_einstellungen_standard(),
			'show_in_rest'      => false,
		)
	);

	add_settings_section(
		'baukasten_firma',
		__( 'Firma und Kontakt', 'baukasten' ),
		'baukasten_abschnitt_firma',
		'baukasten'
	);

	add_settings_section(
		'baukasten_zeiten',
		__( 'Öffnungszeiten', 'baukasten' ),
		'baukasten_abschnitt_zeiten',
		'baukasten'
	);

	add_settings_section(
		'baukasten_formular',
		__( 'Kontaktformular und Bewertungen', 'baukasten' ),
		'__return_false',
		'baukasten'
	);

	$felder = array(
		'firma'           => array( 'baukasten_firma', __( 'Firmenname', 'baukasten' ), 'text', __( 'Leer lassen, um den Website-Titel zu verwenden.', 'baukasten' ) ),
		'telefon'         => array( 'baukasten_firma', __( 'Telefon', 'baukasten' ), 'tel', __( 'So, wie die Nummer angezeigt werden soll, z. B. +43 1 234 56 78. Der Anruf-Link wird daraus automatisch erstellt.', 'baukasten' ) ),
		'email'           => array( 'baukasten_firma', __( 'E-Mail', 'baukasten' ), 'email', '' ),
		'strasse'         => array( 'baukasten_firma', __( 'Straße und Hausnummer', 'baukasten' ), 'text', '' ),
		'plz'             => array( 'baukasten_firma', __( 'PLZ', 'baukasten' ), 'text', '' ),
		'ort'             => array( 'baukasten_firma', __( 'Ort', 'baukasten' ), 'text', '' ),
		'land'            => array( 'baukasten_firma', __( 'Land (2 Buchstaben)', 'baukasten' ), 'text', __( 'AT für Österreich, DE für Deutschland.', 'baukasten' ) ),
		'typ'             => array( 'baukasten_firma', __( 'Art des Betriebs (für Google)', 'baukasten' ), 'typ', __( 'Wird nur in den Strukturdaten der Startseite verwendet.', 'baukasten' ) ),
		'oeffnungszeiten' => array( 'baukasten_zeiten', __( 'Öffnungszeiten', 'baukasten' ), 'textarea', __( 'Eine Angabe pro Zeile, z. B. „Mo–Fr 07:00–17:00“ oder „Sa 08:00–12:00“. Zeilen wie „Feiertage geschlossen“ werden angezeigt, aber nicht an Google übergeben.', 'baukasten' ) ),
		'empfaenger'      => array( 'baukasten_formular', __( 'Empfänger für Anfragen', 'baukasten' ), 'email', __( 'Leer lassen, um die E-Mail-Adresse von oben zu verwenden (sonst die Admin-Adresse).', 'baukasten' ) ),
		'bewertung_url'   => array( 'baukasten_formular', __( 'Link zu Google-Bewertungen', 'baukasten' ), 'url', __( 'Optional. Wird im Kontakt-Block als „Bewerten Sie uns“ angezeigt.', 'baukasten' ) ),
	);

	foreach ( $felder as $schluessel => $feld ) {
		add_settings_field(
			'baukasten_' . $schluessel,
			$feld[1],
			'baukasten_feld_ausgeben',
			'baukasten',
			$feld[0],
			array(
				'label_for'  => 'baukasten_' . $schluessel,
				'schluessel' => $schluessel,
				'art'        => $feld[2],
				'hinweis'    => $feld[3],
			)
		);
	}
}
add_action( 'admin_init', 'baukasten_einstellungen_registrieren' );

/**
 * Einleitung Abschnitt Firma.
 */
function baukasten_abschnitt_firma() {
	echo '<p>' . esc_html__( 'Diese Daten werden einmal eingetragen und erscheinen automatisch in den Blöcken Kontakt, Anrufen, Formular, Aufruf und Held sowie in den Google-Strukturdaten der Startseite.', 'baukasten' ) . '</p>';
}

/**
 * Einleitung Abschnitt Öffnungszeiten.
 */
function baukasten_abschnitt_zeiten() {
	echo '<p>' . esc_html__( 'Tipp: Die Zeiten aus dem Google-Unternehmensprofil übernehmen, damit überall dasselbe steht.', 'baukasten' ) . '</p>';
}

/**
 * Gibt ein einzelnes Feld aus.
 *
 * @param array $args Feldangaben aus add_settings_field().
 */
function baukasten_feld_ausgeben( $args ) {
	$schluessel = $args['schluessel'];
	$wert       = baukasten_einstellung( $schluessel );
	$id         = 'baukasten_' . $schluessel;
	$name       = 'baukasten_einstellungen[' . $schluessel . ']';
	$hinweis_id = $id . '_hinweis';
	$beschr     = '' !== $args['hinweis'] ? ' aria-describedby="' . esc_attr( $hinweis_id ) . '"' : '';

	switch ( $args['art'] ) {
		case 'textarea':
			printf(
				'<textarea id="%1$s" name="%2$s" rows="5" class="large-text"%4$s>%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $wert ),
				$beschr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
			);
			break;

		case 'typ':
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $beschr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
			foreach ( baukasten_schema_typen() as $typ => $bezeichnung ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( $typ ),
					selected( $wert, $typ, false ),
					esc_html( $bezeichnung )
				);
			}
			echo '</select>';
			break;

		default:
			$typen = array(
				'text'  => 'text',
				'tel'   => 'tel',
				'email' => 'email',
				'url'   => 'url',
			);
			$typ   = isset( $typen[ $args['art'] ] ) ? $typen[ $args['art'] ] : 'text';
			$klass = 'land' === $schluessel || 'plz' === $schluessel ? 'small-text' : 'regular-text';

			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="%5$s"%6$s />',
				esc_attr( $typ ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $wert ),
				esc_attr( $klass ),
				$beschr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
			);
	}

	if ( '' !== $args['hinweis'] ) {
		printf( '<p class="description" id="%1$s">%2$s</p>', esc_attr( $hinweis_id ), esc_html( $args['hinweis'] ) );
	}
}

/**
 * Meldet einen Eingabefehler auf der Einstellungsseite (außerhalb des Admin-Bereichs still).
 *
 * @param string $code    Fehlercode.
 * @param string $meldung Text.
 */
function baukasten_einstellungen_fehler( $code, $meldung ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( 'baukasten_einstellungen', $code, $meldung );
	}
}

/**
 * Bereinigt alle Eingaben der Einstellungsseite.
 *
 * @param mixed $eingabe Rohdaten aus dem Formular (von options.php bereits entschrägt).
 * @return array<string,string>
 */
function baukasten_einstellungen_bereinigen( $eingabe ) {
	$eingabe = is_array( $eingabe ) ? $eingabe : array();
	$feld    = static function ( $schluessel ) use ( $eingabe ) {
		return isset( $eingabe[ $schluessel ] ) && is_scalar( $eingabe[ $schluessel ] ) ? (string) $eingabe[ $schluessel ] : '';
	};

	$sauber = baukasten_einstellungen_standard();

	$sauber['firma']   = sanitize_text_field( $feld( 'firma' ) );
	$sauber['telefon'] = baukasten_telefon_bereinigen( $feld( 'telefon' ) );
	$sauber['strasse'] = sanitize_text_field( $feld( 'strasse' ) );
	$sauber['plz']     = substr( preg_replace( '/[^0-9A-Za-z\- ]/', '', sanitize_text_field( $feld( 'plz' ) ) ), 0, 10 );
	$sauber['ort']     = sanitize_text_field( $feld( 'ort' ) );

	$land           = strtoupper( preg_replace( '/[^A-Za-z]/', '', $feld( 'land' ) ) );
	$sauber['land'] = 2 === strlen( $land ) ? $land : 'AT';

	$sauber['oeffnungszeiten'] = sanitize_textarea_field( $feld( 'oeffnungszeiten' ) );

	foreach ( array( 'email', 'empfaenger' ) as $mail_feld ) {
		$mail = sanitize_email( $feld( $mail_feld ) );
		if ( '' !== trim( $feld( $mail_feld ) ) && ! is_email( $mail ) ) {
			baukasten_einstellungen_fehler( 'baukasten_' . $mail_feld, __( 'Eine E-Mail-Adresse war ungültig und wurde nicht gespeichert.', 'baukasten' ) );
			$mail = '';
		}
		$sauber[ $mail_feld ] = $mail;
	}

	$bewertung = esc_url_raw( trim( $feld( 'bewertung_url' ) ), array( 'https' ) );
	if ( '' !== trim( $feld( 'bewertung_url' ) ) && '' === $bewertung ) {
		baukasten_einstellungen_fehler( 'baukasten_bewertung_url', __( 'Der Bewertungs-Link muss mit https:// beginnen.', 'baukasten' ) );
	}
	$sauber['bewertung_url'] = $bewertung;

	$typ           = $feld( 'typ' );
	$sauber['typ'] = array_key_exists( $typ, baukasten_schema_typen() ) ? $typ : 'LocalBusiness';

	return $sauber;
}

/**
 * Die Einstellungsseite selbst.
 */
function baukasten_einstellungen_seite() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php settings_errors( 'baukasten_einstellungen' ); ?>
		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
			<?php
			settings_fields( 'baukasten' );
			do_settings_sections( 'baukasten' );
			submit_button( __( 'Firmendaten speichern', 'baukasten' ) );
			?>
		</form>
	</div>
	<?php
}

/**
 * Hinweis nach dem Aktivieren des Themes, mit Link zu den Firmendaten.
 */
function baukasten_hinweis_nach_aktivierung() {
	global $pagenow;

	if ( 'themes.php' !== $pagenow || ! isset( $_GET['activated'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
		return;
	}

	printf(
		'<div class="notice notice-info is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
		esc_html__( 'Baukasten ist aktiv. Bitte zuerst die Firmendaten eintragen:', 'baukasten' ),
		esc_url( admin_url( 'themes.php?page=baukasten' ) ),
		esc_html__( 'Design › Baukasten', 'baukasten' )
	);
}
add_action( 'admin_notices', 'baukasten_hinweis_nach_aktivierung' );
