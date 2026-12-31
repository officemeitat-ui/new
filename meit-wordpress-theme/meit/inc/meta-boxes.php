<?php
/**
 * Felder je Seite: Seitenkopf (Hero), SEO und strukturierte Daten.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Felddefinitionen.
 *
 * @return array
 */
function meit_meta_fields() {
	return array(
		'_meit_hero_style'   => array(
			'label'   => __( 'Seitenkopf', 'meit' ),
			'type'    => 'select',
			'options' => array(
				''         => __( 'Automatisch (Startseite groß, sonst Standard)', 'meit' ),
				'default'  => __( 'Standard (Beitragsbild mit Zoom, rechts Symbol oder Grafik)', 'meit' ),
				'home'     => __( 'Startseite (groß, Netzwerk-Animation)', 'meit' ),
				'security' => __( 'Security (Grafik rechts, passend zur Seite)', 'meit' ),
				'light'    => __( 'Hell (schlicht)', 'meit' ),
				'none'     => __( 'Kein Seitenkopf', 'meit' ),
			),
		),
		'_meit_hero_visual'  => array(
			'label'   => __( 'Grafik im Seitenkopf (rechts)', 'meit' ),
			'type'    => 'select',
			'options' => array_merge(
				array(
					''     => __( 'Automatisch (passend zur Seite; Security-Kopf sonst Radar)', 'meit' ),
					'none'  => __( 'Keine Grafik (Standard-Kopf zeigt dann das Symbol)', 'meit' ),
					'photo' => __( 'Foto frei zeigen (eigenes Beitragsbild, ohne Symbol)', 'meit' ),
				),
				function_exists( 'meit_hero_visuals' ) ? meit_hero_visuals() : array()
			),
		),
		'_meit_kicker'       => array(
			'label' => __( 'Dachzeile über der Überschrift', 'meit' ),
			'type'  => 'text',
		),
		'_meit_hero_title'   => array(
			'label'  => __( 'Überschrift H1 (leer = Seitentitel; <em>…</em> färbt Wörter ein)', 'meit' ),
			'type'   => 'text',
			'inline' => true,
		),
		'_meit_hero_lead'    => array(
			'label' => __( 'Einleitung im Seitenkopf (leer = Textauszug)', 'meit' ),
			'type'  => 'textarea',
		),
		'_meit_cta1_text'    => array(
			'label' => __( 'Button 1: Text', 'meit' ),
			'type'  => 'text',
		),
		'_meit_cta1_url'     => array(
			'label' => __( 'Button 1: Link', 'meit' ),
			'type'  => 'url',
		),
		'_meit_cta2_text'    => array(
			'label' => __( 'Button 2: Text', 'meit' ),
			'type'  => 'text',
		),
		'_meit_cta2_url'     => array(
			'label' => __( 'Button 2: Link', 'meit' ),
			'type'  => 'url',
		),
		'_meit_seo_title'    => array(
			'label' => __( 'SEO-Titel (nur ohne SEO-Plugin; ca. 50–60 Zeichen)', 'meit' ),
			'type'  => 'text',
		),
		'_meit_meta_desc'    => array(
			'label' => __( 'Meta-Beschreibung (nur ohne SEO-Plugin; ca. 140–160 Zeichen)', 'meit' ),
			'type'  => 'textarea',
		),
		'_meit_service_name' => array(
			'label' => __( 'Leistung für strukturierte Daten (z. B. „Managed Detection and Response“; leer = keine)', 'meit' ),
			'type'  => 'text',
		),
		'_meit_hide_cta'     => array(
			'label' => __( 'Kontaktband über der Fußzeile auf dieser Seite ausblenden', 'meit' ),
			'type'  => 'checkbox',
		),
		'_meit_hide_guides'  => array(
			'label' => __( 'Ratgeber-Hinweise („Passend dazu im Ratgeber“) auf dieser Seite ausblenden', 'meit' ),
			'type'  => 'checkbox',
		),
	);
}

/**
 * Prüf-Funktion für ein Feld – gilt auch, wenn der Wert über die REST-Schnittstelle kommt.
 *
 * @param array $field Feld aus meit_meta_fields().
 * @return callable|null
 */
function meit_meta_sanitizer( array $field ) {
	if ( ! empty( $field['inline'] ) ) {
		return 'meit_sanitize_inline_title';
	}
	switch ( $field['type'] ) {
		case 'textarea':
			return 'sanitize_textarea_field';
		case 'url':
			return 'esc_url_raw';
		case 'text':
			return 'sanitize_text_field';
		case 'select':
			// Nur Werte aus der Auswahlliste – alles andere wird verworfen.
			$allowed = array_map( 'strval', array_keys( $field['options'] ) );
			return function ( $value ) use ( $allowed ) {
				$value = is_scalar( $value ) ? (string) $value : '';
				return in_array( $value, $allowed, true ) ? $value : '';
			};
	}
	return null;
}

/**
 * Überschrift bereinigen, aber <em> (eingefärbte Wörter) und <br> behalten.
 * sanitize_text_field() würde die Hervorhebung bei jedem Speichern entfernen.
 *
 * @param mixed $value Eingabe.
 * @return string
 */
function meit_sanitize_inline_title( $value ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = wp_kses(
		$value,
		array(
			'em' => array(),
			'br' => array(),
		)
	);
	return trim( (string) preg_replace( '/\s+/u', ' ', $value ) );
}

add_action(
	'init',
	function () {
		foreach ( meit_meta_fields() as $key => $field ) {
			register_post_meta(
				'page',
				$key,
				array(
					'type'              => 'checkbox' === $field['type'] ? 'boolean' : 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => meit_meta_sanitizer( $field ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_pages' );
					},
				)
			);
		}
	}
);

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'meit_page_settings', __( 'ME-IT: Seitenkopf & SEO', 'meit' ), 'meit_render_meta_box', 'page', 'normal', 'high' );
	}
);

/**
 * Meta-Box ausgeben.
 *
 * @param WP_Post $post Seite.
 */
function meit_render_meta_box( $post ) {
	wp_nonce_field( 'meit_meta', 'meit_meta_nonce' );
	echo '<div class="meit-meta-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px 24px">';
	foreach ( meit_meta_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		$id    = esc_attr( ltrim( $key, '_' ) );
		// Stand beim Öffnen: Beim Speichern werden nur Felder geschrieben, die sich seither geändert haben.
		printf( '<input type="hidden" name="meit_meta_orig[%1$s]" value="%2$s">', esc_attr( $key ), esc_attr( (string) $value ) );
		$wide  = in_array( $field['type'], array( 'textarea' ), true ) ? 'grid-column:1/-1;' : '';
		echo '<p style="margin:0;' . esc_attr( $wide ) . '">';
		if ( 'checkbox' === $field['type'] ) {
			printf(
				'<label><input type="checkbox" name="%1$s" id="%2$s" value="1" %3$s> %4$s</label>',
				esc_attr( $key ),
				$id, // phpcs:ignore WordPress.Security.EscapeOutput
				checked( (bool) $value, true, false ),
				esc_html( $field['label'] )
			);
		} else {
			printf( '<label for="%1$s" style="display:block;font-weight:600;margin-bottom:4px">%2$s</label>', $id, esc_html( $field['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'select' === $field['type'] ) {
				printf( '<select name="%1$s" id="%2$s" style="width:100%%">', esc_attr( $key ), $id ); // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $field['options'] as $opt => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
			} elseif ( 'textarea' === $field['type'] ) {
				printf( '<textarea name="%1$s" id="%2$s" rows="3" style="width:100%%">%3$s</textarea>', esc_attr( $key ), $id, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				printf( '<input type="%4$s" name="%1$s" id="%2$s" value="%3$s" style="width:100%%">', esc_attr( $key ), $id, esc_attr( $value ), 'url' === $field['type'] ? 'url' : 'text' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</p>';
	}
	echo '</div>';
	echo '<p class="description">' . esc_html__( 'Mit All in One SEO: Diese Texte werden an AIOSEO übergeben, solange dort für die Seite kein eigener Titel bzw. keine eigene Beschreibung eingetragen ist. Ein eigener Text in AIOSEO hat immer Vorrang. Andere SEO-Plugins (Yoast, Rank Math) bitte direkt dort pflegen.', 'meit' ) . '</p>';
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['meit_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['meit_meta_nonce'] ), 'meit_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		$orig = isset( $_POST['meit_meta_orig'] ) && is_array( $_POST['meit_meta_orig'] ) ? wp_unslash( $_POST['meit_meta_orig'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( meit_meta_fields() as $key => $field ) {
			$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			// Unverändert seit dem Öffnen: nicht anfassen. So überschreibt ein länger offenes
			// Editor-Fenster keine Felder, die inzwischen anders gesetzt wurden (z. B. vom Import).
			if ( isset( $orig[ $key ] ) && is_scalar( $orig[ $key ] ) && is_scalar( $raw ) ) {
				$before = (string) $orig[ $key ];
				$now    = (string) $raw;
				if ( 'checkbox' === $field['type'] ) {
					$before = $before ? '1' : '';
					$now    = $now ? '1' : '';
				}
				if ( $before === $now ) {
					continue;
				}
			}
			if ( ! empty( $field['inline'] ) ) {
				$val = meit_sanitize_inline_title( $raw );
				if ( '' === $val ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, $val );
				}
				continue;
			}
			switch ( $field['type'] ) {
				case 'checkbox':
					$val = $raw ? '1' : '';
					break;
				case 'textarea':
					$val = sanitize_textarea_field( $raw );
					break;
				case 'url':
					$val = esc_url_raw( $raw );
					break;
				case 'select':
					$val = array_key_exists( $raw, $field['options'] ) ? $raw : '';
					break;
				default:
					$val = sanitize_text_field( $raw );
			}
			if ( '' === $val ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $val );
			}
		}
	}
);
