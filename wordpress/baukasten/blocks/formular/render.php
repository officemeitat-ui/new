<?php
/**
 * Ausgabe des Blocks „Kontaktformular“. Verarbeitung: inc/formular.php.
 *
 * @package Baukasten
 *
 * @var array    $attributes Blockattribute.
 * @var string   $content    Innerer Inhalt (nicht verwendet).
 * @var WP_Block $block      Blockinstanz.
 */

defined( 'ABSPATH' ) || exit;

// Eindeutige ID, auch wenn mehrere Formulare auf einer Seite stehen.
$bk_nummer = baukasten_formular_naechste_nummer();
$bk_id     = baukasten_anker( $attributes );
if ( '' === $bk_id ) {
	$bk_id = 1 === $bk_nummer ? 'kontaktformular' : 'kontaktformular-' . $bk_nummer;
}

$bk_telefon_zeigen  = ! isset( $attributes['zeigeTelefon'] ) || ! empty( $attributes['zeigeTelefon'] );
$bk_telefon_pflicht = $bk_telefon_zeigen && ! empty( $attributes['telefonPflicht'] );
$bk_einwilligung    = ! isset( $attributes['einwilligung'] ) || ! empty( $attributes['einwilligung'] );
$bk_knopf           = baukasten_klartext( $attributes, 'knopfText' );
$bk_knopf           = '' !== $bk_knopf ? $bk_knopf : __( 'Anfrage senden', 'baukasten' );
$bk_danke           = baukasten_link_attribut( $attributes, 'dankeLink' );

$bk_auswahl = array();
if ( ! empty( $attributes['auswahl'] ) && is_string( $attributes['auswahl'] ) ) {
	$bk_auswahl = array_values( array_filter( array_map( 'trim', explode( "\n", wp_strip_all_tags( $attributes['auswahl'] ) ) ), 'strlen' ) );
}

// Rückmeldung nach dem Absenden (nur feste Texte, keine Eingaben aus der Adresse).
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reine Anzeige eines Status.
$bk_status = isset( $_GET['bk_status'], $_GET['bk_form'] ) && sanitize_title( wp_unslash( $_GET['bk_form'] ) ) === $bk_id ? sanitize_key( wp_unslash( $_GET['bk_status'] ) ) : '';
$bk_grund  = isset( $_GET['bk_grund'] ) ? sanitize_key( wp_unslash( $_GET['bk_grund'] ) ) : '';
$bk_felder = array();
if ( 'fehler' === $bk_status && isset( $_GET['bk_felder'] ) ) {
	$bk_felder = array_intersect( explode( ',', sanitize_text_field( wp_unslash( $_GET['bk_felder'] ) ) ), baukasten_formular_feldnamen() );
}
// phpcs:enable

$bk_meldungen = array(
	'danke'   => __( 'Vielen Dank! Ihre Anfrage ist bei uns angekommen. Wir melden uns so bald wie möglich.', 'baukasten' ),
	'felder'  => __( 'Bitte prüfen Sie die markierten Felder.', 'baukasten' ),
	'sitzung' => __( 'Das Formular war zu lange geöffnet. Bitte laden Sie die Seite neu und senden Sie es noch einmal.', 'baukasten' ),
	'limit'   => __( 'Es kamen gerade sehr viele Anfragen von Ihrem Anschluss. Bitte versuchen Sie es später noch einmal oder rufen Sie uns an.', 'baukasten' ),
	'versand' => __( 'Die Nachricht konnte leider nicht gesendet werden. Bitte rufen Sie uns an oder schreiben Sie uns direkt eine E-Mail.', 'baukasten' ),
);

$bk_meldung = '';
if ( 'danke' === $bk_status ) {
	$bk_meldung = $bk_meldungen['danke'];
} elseif ( 'fehler' === $bk_status ) {
	$bk_meldung = isset( $bk_meldungen[ $bk_grund ] ) ? $bk_meldungen[ $bk_grund ] : $bk_meldungen['versand'];
}

// Aktuelle Seite als Rücksprungziel.
$bk_seite = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
if ( ! $bk_seite ) {
	$bk_seite = home_url( '/' );
}

$bk_datenschutz = get_privacy_policy_url();

/**
 * Attribute für ein Eingabefeld (Fehlerzustand).
 *
 * @param string $name Feldname.
 */
$bk_fehler_attr = static function ( $name ) use ( $bk_felder, $bk_id ) {
	if ( in_array( $name, $bk_felder, true ) ) {
		return ' aria-invalid="true" aria-describedby="' . esc_attr( $bk_id . '-meldung' ) . '"';
	}
	return '';
};

$bk_wrapper = get_block_wrapper_attributes(
	array(
		'id' => $bk_id,
	)
);
?>
<div <?php echo $bk_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?>>
	<?php if ( '' !== $bk_meldung ) : ?>
		<div id="<?php echo esc_attr( $bk_id . '-meldung' ); ?>" class="wp-block-baukasten-formular__meldung is-<?php echo esc_attr( 'danke' === $bk_status ? 'erfolg' : 'fehler' ); ?>" role="<?php echo esc_attr( 'danke' === $bk_status ? 'status' : 'alert' ); ?>" tabindex="-1">
			<?php echo baukasten_icon( 'danke' === $bk_status ? 'haken' : 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
			<p><?php echo esc_html( $bk_meldung ); ?></p>
		</div>
	<?php endif; ?>

	<form class="wp-block-baukasten-formular__formular" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="baukasten_formular" />
		<input type="hidden" name="_bk_seite" value="<?php echo esc_url( $bk_seite ); ?>" />
		<input type="hidden" name="_bk_anker" value="<?php echo esc_attr( $bk_id ); ?>" />
		<input type="hidden" name="_bk_zeit" value="<?php echo esc_attr( baukasten_formular_zeitmarke( time() ) ); ?>" />
		<?php if ( '' !== $bk_danke ) : ?>
			<input type="hidden" name="_bk_danke" value="<?php echo esc_url( $bk_danke ); ?>" />
		<?php endif; ?>
		<?php if ( $bk_einwilligung ) : ?>
			<input type="hidden" name="_bk_einwilligung_noetig" value="1" />
		<?php endif; ?>
		<?php if ( $bk_telefon_pflicht ) : ?>
			<input type="hidden" name="_bk_telefon_pflicht" value="1" />
		<?php endif; ?>
		<?php wp_nonce_field( 'baukasten_formular', '_bk_nonce', false ); ?>

		<p class="wp-block-baukasten-formular__hinweis"><?php esc_html_e( 'Felder mit * sind Pflichtfelder.', 'baukasten' ); ?></p>

		<div class="wp-block-baukasten-formular__raster">
			<p class="wp-block-baukasten-formular__feld">
				<label for="<?php echo esc_attr( $bk_id . '-name' ); ?>"><?php esc_html_e( 'Name', 'baukasten' ); ?> <span aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $bk_id . '-name' ); ?>" name="bk_name" required maxlength="100" autocomplete="name"<?php echo $bk_fehler_attr( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?> />
			</p>

			<p class="wp-block-baukasten-formular__feld">
				<label for="<?php echo esc_attr( $bk_id . '-email' ); ?>"><?php esc_html_e( 'E-Mail', 'baukasten' ); ?> <span aria-hidden="true">*</span></label>
				<input type="email" id="<?php echo esc_attr( $bk_id . '-email' ); ?>" name="bk_email" required maxlength="190" autocomplete="email"<?php echo $bk_fehler_attr( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?> />
			</p>

			<?php if ( $bk_telefon_zeigen ) : ?>
				<p class="wp-block-baukasten-formular__feld">
					<label for="<?php echo esc_attr( $bk_id . '-telefon' ); ?>">
						<?php esc_html_e( 'Telefon', 'baukasten' ); ?>
						<?php if ( $bk_telefon_pflicht ) : ?>
							<span aria-hidden="true">*</span>
						<?php else : ?>
							<span class="wp-block-baukasten-formular__optional"><?php esc_html_e( '(optional)', 'baukasten' ); ?></span>
						<?php endif; ?>
					</label>
					<input type="tel" id="<?php echo esc_attr( $bk_id . '-telefon' ); ?>" name="bk_telefon" maxlength="40" autocomplete="tel"<?php echo $bk_telefon_pflicht ? ' required' : ''; ?><?php echo $bk_fehler_attr( 'telefon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?> />
				</p>
			<?php endif; ?>

			<?php if ( $bk_auswahl ) : ?>
				<p class="wp-block-baukasten-formular__feld">
					<label for="<?php echo esc_attr( $bk_id . '-anliegen' ); ?>"><?php esc_html_e( 'Worum geht es?', 'baukasten' ); ?></label>
					<select id="<?php echo esc_attr( $bk_id . '-anliegen' ); ?>" name="bk_anliegen"<?php echo $bk_fehler_attr( 'anliegen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>>
						<option value=""><?php esc_html_e( 'Bitte wählen', 'baukasten' ); ?></option>
						<?php foreach ( $bk_auswahl as $bk_option ) : ?>
							<option value="<?php echo esc_attr( $bk_option ); ?>"><?php echo esc_html( $bk_option ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>

			<p class="wp-block-baukasten-formular__feld is-breit">
				<label for="<?php echo esc_attr( $bk_id . '-nachricht' ); ?>"><?php esc_html_e( 'Ihre Nachricht', 'baukasten' ); ?> <span aria-hidden="true">*</span></label>
				<textarea id="<?php echo esc_attr( $bk_id . '-nachricht' ); ?>" name="bk_nachricht" rows="6" required minlength="10" maxlength="5000"<?php echo $bk_fehler_attr( 'nachricht' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>></textarea>
			</p>
		</div>

		<?php /* Honigtopf: für Menschen unsichtbar und nicht erreichbar. */ ?>
		<div class="wp-block-baukasten-formular__honig" aria-hidden="true">
			<label for="<?php echo esc_attr( $bk_id . '-webseite' ); ?>"><?php esc_html_e( 'Bitte dieses Feld leer lassen', 'baukasten' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $bk_id . '-webseite' ); ?>" name="bk_webseite" value="" tabindex="-1" autocomplete="off" />
		</div>

		<?php if ( $bk_einwilligung ) : ?>
			<p class="wp-block-baukasten-formular__einwilligung">
				<input type="checkbox" id="<?php echo esc_attr( $bk_id . '-einwilligung' ); ?>" name="bk_einwilligung" value="1" required<?php echo $bk_fehler_attr( 'einwilligung' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?> />
				<label for="<?php echo esc_attr( $bk_id . '-einwilligung' ); ?>">
					<?php esc_html_e( 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Anfrage verwendet werden.', 'baukasten' ); ?>
					<?php if ( $bk_datenschutz ) : ?>
						<a href="<?php echo esc_url( $bk_datenschutz ); ?>"><?php esc_html_e( 'Zur Datenschutzerklärung', 'baukasten' ); ?></a>
					<?php endif; ?>
					<span aria-hidden="true">*</span>
				</label>
			</p>
		<?php endif; ?>

		<p class="wp-block-baukasten-formular__absenden">
			<button type="submit" class="bk-knopf bk-knopf--primaer">
				<span><?php echo esc_html( $bk_knopf ); ?></span>
				<?php echo baukasten_icon( 'pfeil', 'bk-knopf__pfeil' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() in baukasten_icon(). ?>
			</button>
		</p>
	</form>
</div>
