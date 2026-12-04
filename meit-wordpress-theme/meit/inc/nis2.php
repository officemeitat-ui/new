<?php
/**
 * NIS2-Check: Fällt mein Betrieb unter das NISG 2026?
 *
 * Fragt Branche, Mitarbeiterzahl sowie Umsatz und Bilanzsumme ab und ordnet nach § 24 und § 25 NISG 2026
 * (BGBl. I Nr. 94/2025) ein: wesentliche Einrichtung, wichtige Einrichtung oder nicht direkt betroffen.
 * Danach zeigt der Check Fristen, Mindestmaßnahmen und Meldepflichten.
 * Die Auswertung läuft nur im Browser – es wird nichts gespeichert oder übertragen.
 * Ohne JavaScript bleibt die Regel-Tabelle sichtbar (auch gut für Suchmaschinen).
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Branchen und ihre Einstufungsregel (über den Filter `meit_nis2_sectors` änderbar).
 *
 * Regeln: a1 = Anlage 1 (hohe Kritikalität), a2 = Anlage 2 (sonstige kritische Sektoren),
 * telko = öffentliche Kommunikationsnetze/-dienste, qtsp = qualifizierte Vertrauensdienste, DNS, TLD,
 * tsp = Vertrauensdienste, public = öffentliche Verwaltung, none = kein NIS-Sektor.
 * Hinweise (notes): dora, health, main, research.
 *
 * @return array[] Gruppen mit Branchen.
 */
function meit_nis2_sectors() {
	$groups = array(
		array(
			'id'    => 'a1',
			'title' => 'Sektoren mit hoher Kritikalität (Anlage 1)',
			'items' => array(
				array(
					'id'    => 'energie',
					'title' => 'Energie',
					'desc'  => 'Strom, Fernwärme und -kälte, Erdöl, Erdgas, Wasserstoff',
					'keys'  => 'strom gas fernwärme öl wasserstoff energieversorger netzbetreiber ladepunkt e-mobilität kraftwerk',
					'rule'  => 'a1',
					'notes' => 'main',
				),
				array(
					'id'    => 'verkehr',
					'title' => 'Verkehr',
					'desc'  => 'z. B. Fluglinien und Flughäfen, Eisenbahn, Schifffahrt und Häfen, Straßenverwaltung',
					'keys'  => 'luftfahrt flughafen airline bahn eisenbahn schiene hafen schiff straße verkehrssteuerung',
					'rule'  => 'a1',
				),
				array(
					'id'    => 'bank',
					'title' => 'Bankwesen',
					'desc'  => 'Kreditinstitute',
					'keys'  => 'bank kreditinstitut sparkasse raiffeisen finanz',
					'rule'  => 'a1',
					'notes' => 'dora',
				),
				array(
					'id'    => 'fmi',
					'title' => 'Finanzmarktinfrastrukturen',
					'desc'  => 'z. B. Handelsplätze, zentrale Gegenparteien',
					'keys'  => 'börse handelsplatz gegenpartei clearing finanzmarkt',
					'rule'  => 'a1',
					'notes' => 'dora',
				),
				array(
					'id'    => 'gesundheit',
					'title' => 'Gesundheitswesen',
					'desc'  => 'z. B. Krankenanstalten, Kuranstalten, selbständige Ambulatorien, Pharma-Herstellung',
					'keys'  => 'spital krankenhaus klinik arzt ärztin ordination praxis ambulatorium kuranstalt reha labor pharma medizin gesundheit',
					'rule'  => 'a1',
					'notes' => 'health',
				),
				array(
					'id'    => 'trinkwasser',
					'title' => 'Trinkwasser',
					'desc'  => 'Versorgung mit Wasser für den menschlichen Gebrauch',
					'keys'  => 'wasser wasserversorgung wasserverband trinkwasser',
					'rule'  => 'a1',
					'notes' => 'main',
				),
				array(
					'id'    => 'abwasser',
					'title' => 'Abwasser',
					'desc'  => 'Sammlung, Ableitung oder Behandlung von Abwasser',
					'keys'  => 'abwasser kläranlage kanal reinhaltungsverband',
					'rule'  => 'a1',
					'notes' => 'main',
				),
				array(
					'id'    => 'digital',
					'title' => 'Digitale Infrastruktur',
					'desc'  => 'Rechenzentren, Cloud-Dienste, Content Delivery Networks, Internet-Knoten',
					'keys'  => 'rechenzentrum cloud saas hosting cdn internetknoten ixp data center',
					'rule'  => 'a1',
				),
				array(
					'id'    => 'ikt',
					'title' => 'IKT-Dienste für Unternehmen',
					'desc'  => 'Managed Service Provider und Managed Security Service Provider (B2B)',
					'keys'  => 'it-dienstleister systemhaus managed service msp mssp it-betreuung fernwartung outsourcing it',
					'rule'  => 'a1',
				),
				array(
					'id'    => 'weltraum',
					'title' => 'Weltraum',
					'desc'  => 'Betreiber von Bodeninfrastruktur für Weltraumdienste',
					'keys'  => 'weltraum satellit raumfahrt bodenstation',
					'rule'  => 'a1',
				),
			),
		),
		array(
			'id'    => 'a2',
			'title' => 'Sonstige kritische Sektoren (Anlage 2)',
			'items' => array(
				array(
					'id'    => 'post',
					'title' => 'Post- und Kurierdienste',
					'desc'  => 'Brief- und Paketzustellung, Kurierdienste',
					'keys'  => 'post paket kurier zustellung express',
					'rule'  => 'a2',
				),
				array(
					'id'    => 'abfall',
					'title' => 'Abfallbewirtschaftung',
					'desc'  => 'Sammlung, Behandlung und Verwertung von Abfällen',
					'keys'  => 'abfall müll entsorgung recycling deponie',
					'rule'  => 'a2',
					'notes' => 'main',
				),
				array(
					'id'    => 'chemie',
					'title' => 'Chemie',
					'desc'  => 'Herstellung, Produktion und Handel mit chemischen Stoffen',
					'keys'  => 'chemie chemikalien kunststoff lacke farben',
					'rule'  => 'a2',
				),
				array(
					'id'    => 'lebensmittel',
					'title' => 'Lebensmittel',
					'desc'  => 'Produktion, Verarbeitung und Vertrieb von Lebensmitteln',
					'keys'  => 'lebensmittel nahrungsmittel molkerei bäckerei fleisch getränke brauerei großhandel',
					'rule'  => 'a2',
				),
				array(
					'id'    => 'herstellung',
					'title' => 'Herstellung von Waren',
					'desc'  => 'z. B. Medizinprodukte, Elektronik und Optik, elektrische Ausrüstung, Maschinenbau, Fahrzeuge',
					'keys'  => 'industrie produktion fertigung maschinenbau elektronik elektrotechnik fahrzeug kfz zulieferer medizinprodukte optik metall',
					'rule'  => 'a2',
				),
				array(
					'id'    => 'digitaldienste',
					'title' => 'Anbieter digitaler Dienste',
					'desc'  => 'Online-Marktplätze, Suchmaschinen, soziale Netzwerke',
					'keys'  => 'onlineshop marktplatz plattform suchmaschine soziales netzwerk',
					'rule'  => 'a2',
				),
				array(
					'id'    => 'forschung',
					'title' => 'Forschung',
					'desc'  => 'Forschungseinrichtungen',
					'keys'  => 'forschung institut labor entwicklung',
					'rule'  => 'a2',
					'notes' => 'research',
				),
			),
		),
		array(
			'id'    => 'special',
			'title' => 'Sonderfälle mit eigenen Regeln',
			'items' => array(
				array(
					'id'    => 'telko',
					'title' => 'Telekommunikation',
					'desc'  => 'Öffentliche Kommunikationsnetze oder -dienste, z. B. Internet- und Telefonanbieter',
					'keys'  => 'telekom provider internetanbieter isp telefon mobilfunk glasfaser netzbetreiber',
					'rule'  => 'telko',
				),
				array(
					'id'    => 'qtsp',
					'title' => 'Qualifizierte Vertrauensdienste, DNS, TLD',
					'desc'  => 'Qualifizierte Vertrauensdiensteanbieter, DNS-Diensteanbieter, Namenregister einer Top-Level-Domain',
					'keys'  => 'dns domain registry tld vertrauensdienst signatur qualifiziert',
					'rule'  => 'qtsp',
				),
				array(
					'id'    => 'tsp',
					'title' => 'Vertrauensdienste',
					'desc'  => 'Nicht qualifizierte Anbieter, z. B. für elektronische Signaturen, Siegel oder Zeitstempel',
					'keys'  => 'signatur siegel zeitstempel zertifikat vertrauensdienst',
					'rule'  => 'tsp',
				),
				array(
					'id'    => 'public',
					'title' => 'Öffentliche Verwaltung',
					'desc'  => 'Einrichtungen der Bundes- oder Landesverwaltung',
					'keys'  => 'behörde amt ministerium land bund bezirkshauptmannschaft verwaltung gemeinde',
					'rule'  => 'public',
				),
				array(
					'id'    => 'none',
					'title' => 'Keiner dieser Bereiche',
					'desc'  => 'z. B. Kanzlei, Steuerberatung, Hotellerie, Gastronomie',
					'keys'  => '',
					'rule'  => 'none',
				),
			),
		),
	);
	return apply_filters( 'meit_nis2_sectors', $groups );
}

/**
 * Link zu einer Seite (per Slug), falls es sie gibt.
 *
 * @param string $slug Seiten-Slug.
 * @return string
 */
function meit_nis2_link( $slug ) {
	if ( ! function_exists( 'meit_page_by_slug' ) ) {
		return '';
	}
	$page = meit_page_by_slug( $slug );
	return $page ? (string) get_permalink( $page ) : '';
}

/**
 * Eine Auswahl (Radio-Kachel).
 *
 * @param string $name  Feldname.
 * @param string $value Wert.
 * @param string $title Titel.
 * @param string $desc  Beschreibung.
 * @param array  $data  Zusätzliche data-Attribute.
 * @return string
 */
function meit_nis2_option( $name, $value, $title, $desc = '', $data = array() ) {
	$attrs = '';
	foreach ( $data as $k => $v ) {
		if ( 'keys' !== $k && '' !== (string) $v ) {
			$attrs .= ' data-' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
	}
	$out  = '<label class="meit-nis2__opt"' . ( isset( $data['keys'] ) ? ' data-search="' . esc_attr( mb_strtolower( $title . ' ' . $desc . ' ' . $data['keys'] ) ) . '"' : '' ) . '>';
	$out .= '<input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $attrs . '>';
	$out .= '<span class="meit-nis2__opt-title">' . esc_html( $title ) . '</span>';
	if ( $desc ) {
		$out .= '<span class="meit-nis2__opt-desc">' . esc_html( $desc ) . '</span>';
	}
	$out .= '</label>';
	return $out;
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_nis2_check( $a ) {
	$a   = wp_parse_args(
		(array) $a,
		array(
			'title' => 'Fällt Ihr Betrieb unter NIS2?',
			'intro' => 'Drei kurze Fragen zu Branche und Größe – danach wissen Sie, wie das NISG 2026 Ihren Betrieb voraussichtlich einstuft und welche Pflichten und Fristen gelten.',
			'level' => 2,
			'cta'   => true,
		)
	);
	$tag = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$sub = 3 === (int) $a['level'] ? 'h4' : 'h3';
	$uid = wp_unique_id( 'meitnis2-' );

	$config = apply_filters(
		'meit_nis2_config',
		array(
			'sizes'    => array(
				'large'  => __( 'großes Unternehmen', 'meit' ),
				'medium' => __( 'mittleres Unternehmen', 'meit' ),
				'small'  => __( 'kleines Unternehmen', 'meit' ),
			),
			'groups'   => array(
				'a1' => __( 'Anlage 1', 'meit' ),
				'a2' => __( 'Anlage 2', 'meit' ),
			),
			/* translators: %d: Anzahl Tage */
			'daysLeft' => __( 'noch %d Tage', 'meit' ),
			'today'    => __( 'heute', 'meit' ),
			'tomorrow' => __( 'morgen', 'meit' ),
			'overdue'  => __( 'Frist vorbei – jetzt nachholen', 'meit' ),
			'done'     => __( 'gilt bereits', 'meit' ),
			'yours'    => __( 'Ihre Angaben:', 'meit' ),
			'noMatch'  => __( 'Keine passende Branche gefunden. Wählen Sie „Keiner dieser Bereiche“ – oder fragen Sie uns.', 'meit' ),
			/* translators: %d: Anzahl Treffer */
			'matches'  => __( '%d Branchen passen', 'meit' ),
		)
	);

	$links = array(
		'contact' => meit_nis2_link( 'contact' ),
		'risk'    => meit_nis2_link( 'it-risikoanalyse-fuer-unternehmen' ),
		'check'   => meit_nis2_link( 'it-sicherheitscheck' ),
		'backup'  => meit_nis2_link( 'cloud-backup-disaster-recovery' ),
		'edr'     => meit_nis2_link( 'edr-mdr-soc' ),
		'phish'   => meit_nis2_link( 'phishing-test' ),
		'notfall' => meit_nis2_link( 'it-notfall' ),
	);

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-nis2' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	$measures = array(
		array( 'Risikoanalyse und Sicherheitskonzepte', 'risk' ),
		array( 'Umgang mit Sicherheitsvorfällen', 'edr' ),
		array( 'Backup, Wiederherstellung und Krisenmanagement', 'backup' ),
		array( 'Sicherheit der Lieferkette', '' ),
		array( 'Sicherheit bei Kauf, Entwicklung und Wartung von IT – inklusive Umgang mit Schwachstellen', '' ),
		array( 'Wirksamkeit der Maßnahmen regelmäßig bewerten', '' ),
		array( 'Cyberhygiene und Schulungen', 'phish' ),
		array( 'Kryptografie und Verschlüsselung', '' ),
		array( 'Personalsicherheit, Zugriffskontrolle und Verwaltung der IT-Werte', '' ),
		array( 'Mehr-Faktor-Anmeldung, gesicherte Kommunikation und Notfallkommunikation', '' ),
	);

	ob_start();
	?>
	<div class="meit-nis2__head">
		<p class="meit-nis2__eyebrow"><?php echo meit_icon( 'file-check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'NIS2-Check · NISG 2026', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-nis2__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-nis2__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
	</div>

	<div class="meit-nis2__js">
		<ol class="meit-nis2__phases" aria-hidden="true">
			<li data-phase="1" class="is-active"><span>1</span> <?php esc_html_e( 'Branche', 'meit' ); ?></li>
			<li data-phase="2"><span>2</span> <?php esc_html_e( 'Größe', 'meit' ); ?></li>
			<li data-phase="3"><span>3</span> <?php esc_html_e( 'Ergebnis', 'meit' ); ?></li>
		</ol>

		<form class="meit-nis2__form" data-nis2-form novalidate>
			<fieldset class="meit-nis2__step" data-step="sector" data-phase="1">
				<legend class="meit-nis2__q" tabindex="-1"><?php esc_html_e( 'In welchem Bereich ist Ihr Betrieb tätig?', 'meit' ); ?></legend>
				<p class="meit-nis2__hint"><?php esc_html_e( 'Trifft mehr als ein Bereich zu, wählen Sie den aus Anlage 1. Auch Nebentätigkeiten können zählen – nur bei Energie, Trinkwasser, Abwasser und Abfall kommt es laut WKO auf die Haupttätigkeit an.', 'meit' ); ?></p>
				<div class="meit-nis2__search">
					<?php echo meit_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>-find"><?php esc_html_e( 'Branche suchen', 'meit' ); ?></label>
					<input id="<?php echo esc_attr( $uid ); ?>-find" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Branche suchen, z. B. Spital, Maschinenbau, Cloud', 'meit' ); ?>" data-nis2-find>
				</div>
				<p class="meit-nis2__nomatch" data-nis2-nomatch hidden></p>
				<?php foreach ( meit_nis2_sectors() as $group ) : ?>
					<div class="meit-nis2__group meit-nis2__group--<?php echo esc_attr( $group['id'] ); ?>" data-nis2-group>
						<p class="meit-nis2__group-title"><?php echo esc_html( $group['title'] ); ?></p>
						<div class="meit-nis2__opts">
							<?php
							foreach ( $group['items'] as $s ) {
								$s = wp_parse_args(
									$s,
									array(
										'id'    => '',
										'title' => '',
										'desc'  => '',
										'keys'  => '',
										'rule'  => 'none',
										'notes' => '',
									)
								);
								echo meit_nis2_option( // phpcs:ignore WordPress.Security.EscapeOutput
									$uid . '-sector',
									$s['id'],
									$s['title'],
									$s['desc'],
									array(
										'rule'  => $s['rule'],
										'notes' => $s['notes'],
										'title' => $s['title'],
										'keys'  => $s['keys'],
									)
								);
							}
							?>
						</div>
					</div>
				<?php endforeach; ?>
			</fieldset>

			<fieldset class="meit-nis2__step" data-step="emp" data-phase="2" hidden>
				<legend class="meit-nis2__q" tabindex="-1"><?php esc_html_e( 'Wie viele Mitarbeitende hat Ihr Unternehmen?', 'meit' ); ?></legend>
				<p class="meit-nis2__hint"><?php esc_html_e( 'Gezählt werden Vollzeit-Äquivalente laut letztem Jahresabschluss; Teilzeit anteilig. Lehrlinge und Zeiten in Karenz zählen nicht. Gehört Ihr Betrieb zu einer Gruppe, werden verbundene Unternehmen (über 50 % Beteiligung) voll und Partnerunternehmen (25 bis 50 %) anteilig mitgerechnet – außer Ihre IT ist organisatorisch, technisch und operativ eigenständig.', 'meit' ); ?></p>
				<div class="meit-nis2__opts meit-nis2__opts--size">
					<?php
					echo meit_nis2_option( $uid . '-emp', 'small', __( 'Weniger als 50', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-emp', 'medium', __( '50 bis 249', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-emp', 'large', __( '250 oder mehr', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
			</fieldset>

			<fieldset class="meit-nis2__step" data-step="fin" data-phase="2" hidden>
				<legend class="meit-nis2__q" tabindex="-1"><?php esc_html_e( 'Und Jahresumsatz und Bilanzsumme?', 'meit' ); ?></legend>
				<p class="meit-nis2__hint"><?php esc_html_e( 'Auch ein Betrieb mit wenigen Mitarbeitenden kann wegen Umsatz und Bilanzsumme als mittel oder groß gelten. Wählen Sie die höchste Stufe, die zutrifft (Umsatz ohne Umsatzsteuer).', 'meit' ); ?></p>
				<div class="meit-nis2__opts meit-nis2__opts--fin">
					<?php
					echo meit_nis2_option( $uid . '-fin', 'small', __( 'Umsatz oder Bilanzsumme höchstens 10 Mio. €', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-fin', 'medium', __( 'Beides jeweils über 10 Mio. €', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-fin', 'large', __( 'Umsatz über 50 Mio. € und Bilanzsumme über 43 Mio. €', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-fin', 'unknown', __( 'Weiß ich gerade nicht', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
			</fieldset>

			<fieldset class="meit-nis2__step" data-step="supply" data-phase="3" hidden>
				<legend class="meit-nis2__q" tabindex="-1"><?php esc_html_e( 'Beliefern oder betreuen Sie Unternehmen aus den genannten Sektoren?', 'meit' ); ?></legend>
				<p class="meit-nis2__hint"><?php esc_html_e( 'Zum Beispiel als Zulieferer der Industrie, als Dienstleister für ein Spital oder einen Energieversorger, oder mit Software und IT-Leistungen für solche Kunden.', 'meit' ); ?></p>
				<div class="meit-nis2__opts meit-nis2__opts--size">
					<?php
					echo meit_nis2_option( $uid . '-supply', 'yes', __( 'Ja', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-supply', 'no', __( 'Nein', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo meit_nis2_option( $uid . '-supply', 'unknown', __( 'Weiß nicht', 'meit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
			</fieldset>

			<div class="meit-nis2__nav">
				<button type="button" class="meit-nis2__back" data-nis2-back hidden><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Zurück', 'meit' ); ?></span></button>
				<button type="button" class="meit-nis2__next" data-nis2-next disabled><span><?php esc_html_e( 'Weiter', 'meit' ); ?></span> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
		</form>

		<div class="meit-nis2__result" data-nis2-result hidden tabindex="-1" aria-live="polite">
			<div class="meit-nis2__verdict">
				<span class="meit-nis2__verdict-icon" aria-hidden="true">
					<span data-for="essential"><?php echo meit_icon( 'shield-alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span data-for="important"><?php echo meit_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span data-for="public"><?php echo meit_icon( 'building' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span data-for="supply"><?php echo meit_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span data-for="none"><?php echo meit_icon( 'check-circle' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</span>
				<div>
					<p class="meit-nis2__verdict-label"><?php esc_html_e( 'Voraussichtliches Ergebnis', 'meit' ); ?></p>
					<<?php echo esc_attr( $sub ); ?> class="meit-nis2__verdict-title">
						<span data-for="essential"><?php esc_html_e( 'Wesentliche Einrichtung', 'meit' ); ?></span>
						<span data-for="important"><?php esc_html_e( 'Wichtige Einrichtung', 'meit' ); ?></span>
						<span data-for="public"><?php esc_html_e( 'Öffentliche Verwaltung: eigene Regeln', 'meit' ); ?></span>
						<span data-for="supply"><?php esc_html_e( 'Nicht direkt betroffen – aber über Ihre Kunden', 'meit' ); ?></span>
						<span data-for="none"><?php esc_html_e( 'Voraussichtlich nicht betroffen', 'meit' ); ?></span>
					</<?php echo esc_attr( $sub ); ?>>
					<p class="meit-nis2__reason" data-nis2-reason></p>
				</div>
			</div>

			<p class="meit-nis2__lead" data-for="essential"><?php esc_html_e( 'Nach Ihren Angaben fällt Ihr Betrieb als wesentliche Einrichtung unter das NISG 2026. Die Sicherheitsmaßnahmen sind dieselben wie für wichtige Einrichtungen – die Aufsicht ist aber strenger: Die Behörde darf auch ohne konkreten Anlass prüfen.', 'meit' ); ?></p>
			<p class="meit-nis2__lead" data-for="important"><?php esc_html_e( 'Nach Ihren Angaben fällt Ihr Betrieb als wichtige Einrichtung unter das NISG 2026. Sie müssen dieselben Sicherheitsmaßnahmen umsetzen wie wesentliche Einrichtungen; geprüft wird aber nur bei begründeten Hinweisen auf Versäumnisse.', 'meit' ); ?></p>
			<div class="meit-nis2__lead" data-for="public">
				<p><?php esc_html_e( 'Für die öffentliche Verwaltung hängt die Einstufung nicht von der Größe ab, sondern von der Ebene:', 'meit' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'Einrichtungen der Bundesverwaltung gelten als wesentliche Einrichtungen.', 'meit' ); ?></li>
					<li><?php esc_html_e( 'Ämter der Landesregierungen, Bezirkshauptmannschaften und bestimmte Einrichtungen der Landesverwaltung gelten als wichtige Einrichtungen.', 'meit' ); ?></li>
					<li><?php esc_html_e( 'Gemeinden und Gemeindeverbände sind ausgenommen, ebenso Schulen, Universitäten und Hochschulen, Gerichte und Gesetzgebung.', 'meit' ); ?></li>
				</ul>
			</div>
			<p class="meit-nis2__lead" data-for="supply"><?php esc_html_e( 'Ihr Betrieb muss sich voraussichtlich nicht registrieren. Ihre Kunden müssen aber die Sicherheit ihrer Lieferkette beachten – und geben diese Anforderungen über Verträge, Fragebögen und Nachweise an Lieferanten und Dienstleister weiter. Wer dann solide Grundlagen vorweisen kann, ist klar im Vorteil.', 'meit' ); ?></p>
			<p class="meit-nis2__lead" data-for="none"><?php esc_html_e( 'Nach Ihren Angaben fällt Ihr Betrieb nicht unter das NISG 2026. Angreifer fragen allerdings nicht nach der Betriebsgröße: Ein gutes Backup, Zwei-Faktor-Anmeldung und aktuelle Updates schützen jeden Betrieb.', 'meit' ); ?></p>

			<ul class="meit-nis2__notes">
				<li data-note="dora" hidden><?php esc_html_e( 'Finanzsektor: Hier gehen die Regeln der EU-Verordnung DORA vor. Registrieren und eine Selbstdeklaration abgeben müssen Sie laut WKO trotzdem auch nach dem NISG 2026.', 'meit' ); ?></li>
				<li data-note="health" hidden><?php esc_html_e( 'Gesundheitswesen: Gemeint sind laut WKO unter anderem Krankenanstalten, Sonderkrankenanstalten, Kuranstalten und selbständige Ambulatorien; die Langzeitpflege ist ausgenommen. Erhebliche Vorfälle gehen an das Austrian HealthCERT.', 'meit' ); ?></li>
				<li data-note="main" hidden><?php esc_html_e( 'In diesem Sektor zählt laut WKO die Haupttätigkeit. Beispiel: Wer mit der eigenen Photovoltaik-Anlage nur Überschüsse ins Netz einspeist, fällt grundsätzlich nicht darunter.', 'meit' ); ?></li>
				<li data-note="research" hidden><?php esc_html_e( 'Schulen, Universitäten und Hochschulen gelten nach § 24 Abs. 6 NISG 2026 nicht als wesentliche oder wichtige Einrichtungen.', 'meit' ); ?></li>
				<li data-note="finance" hidden><?php esc_html_e( 'Sie kennen Umsatz und Bilanzsumme nicht? Dann ist das Ergebnis nur nach der Mitarbeiterzahl berechnet. Liegen beide Werte über 10 Mio. €, gilt Ihr Betrieb als mittleres Unternehmen – bitte nachprüfen.', 'meit' ); ?></li>
				<li data-note="small" hidden><?php esc_html_e( 'Ihr Betrieb liegt unter der Größenschwelle. Die Cybersicherheitsbehörde kann einzelne Betriebe trotzdem einstufen – etwa wenn sie einziger Anbieter eines unverzichtbaren Dienstes in Österreich sind. Das geschieht per Bescheid, Sie würden also davon erfahren.', 'meit' ); ?></li>
				<li data-note="group"><?php esc_html_e( 'Geprüft wird jede juristische Person für sich, im Konzern also jede Gesellschaft einzeln. Die Einschätzung muss Ihr Betrieb laut WKO selbst vornehmen – eine Einstufung durch die Behörde ist nur in Sonderfällen vorgesehen.', 'meit' ); ?></li>
			</ul>

			<div class="meit-nis2__duties" data-for="essential important">
				<<?php echo esc_attr( $sub ); ?> class="meit-nis2__h"><?php esc_html_e( 'Ihre Fristen', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
				<ol class="meit-nis2__timeline" data-nis2-timeline>
					<li data-date="2026-10-01">
						<p class="meit-nis2__when"><?php esc_html_e( 'Seit 1. Oktober 2026', 'meit' ); ?> <span class="meit-nis2__badge" data-badge></span></p>
						<p><?php esc_html_e( 'Das NISG 2026 gilt: Sicherheitsmaßnahmen umsetzen, erhebliche Sicherheitsvorfälle melden.', 'meit' ); ?></p>
					</li>
					<li data-date="2027-01-04">
						<p class="meit-nis2__when"><?php esc_html_e( 'Bis 4. Jänner 2027', 'meit' ); ?> <span class="meit-nis2__badge" data-badge></span></p>
						<p><?php esc_html_e( 'Registrierung über das Unternehmensserviceportal (USP), laut WKO bis zu diesem Tag. Wer die Voraussetzungen erst später erfüllt, hat dafür drei Monate Zeit. Nötig ist auch eine Kontaktstelle mit Telefonnummer und E-Mail-Adresse.', 'meit' ); ?></p>
					</li>
					<li data-date="2027-09-30">
						<p class="meit-nis2__when"><?php esc_html_e( 'Bis Ende September 2027', 'meit' ); ?> <span class="meit-nis2__badge" data-badge></span></p>
						<p><?php esc_html_e( 'Selbstdeklaration: der Cybersicherheitsbehörde melden, welche Maßnahmen umgesetzt sind – 12 Monate nach Beginn der Registrierungspflicht.', 'meit' ); ?></p>
					</li>
					<li data-date="2028-10-01">
						<p class="meit-nis2__when"><?php esc_html_e( 'Ab 1. Oktober 2028', 'meit' ); ?> <span class="meit-nis2__badge" data-badge></span></p>
						<p>
							<span data-for="essential"><?php esc_html_e( 'Die Behörde kann verlangen, dass eine unabhängige Stelle die Umsetzung prüft – bei wesentlichen Einrichtungen auch ohne konkreten Anlass.', 'meit' ); ?></span>
							<span data-for="important"><?php esc_html_e( 'Die Behörde kann eine Prüfung durch eine unabhängige Stelle verlangen – bei wichtigen Einrichtungen nur bei begründeten Hinweisen auf Pflichtverletzungen.', 'meit' ); ?></span>
						</p>
					</li>
				</ol>

				<<?php echo esc_attr( $sub ); ?> class="meit-nis2__h"><?php esc_html_e( 'Die zehn Mindestmaßnahmen', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
				<p class="meit-nis2__small"><?php esc_html_e( 'Laut § 32 NISG 2026, jeweils angemessen zu Risiko und Betriebsgröße. Die Details regelt die NIS-Verordnung (NISV 2026).', 'meit' ); ?></p>
				<ol class="meit-nis2__measures">
					<?php foreach ( $measures as $m ) : ?>
						<li>
							<span><?php echo esc_html( $m[0] ); ?></span>
							<?php if ( $m[1] && ! empty( $links[ $m[1] ] ) ) : ?>
								<a href="<?php echo esc_url( $links[ $m[1] ] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Maßnahme */ __( 'Mehr dazu: %s', 'meit' ), $m[0] ) ); ?>"><?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>

				<<?php echo esc_attr( $sub ); ?> class="meit-nis2__h"><?php esc_html_e( 'Wenn etwas passiert: Meldefristen', 'meit' ); ?></<?php echo esc_attr( $sub ); ?>>
				<ol class="meit-nis2__report">
					<li><strong>24 h</strong><span><?php esc_html_e( 'Frühwarnung an das zuständige CSIRT', 'meit' ); ?></span></li>
					<li><strong>72 h</strong><span><?php esc_html_e( 'Meldung mit erster Bewertung', 'meit' ); ?></span></li>
					<li><strong><?php esc_html_e( '1 Monat', 'meit' ); ?></strong><span><?php esc_html_e( 'Abschlussbericht nach der Meldung', 'meit' ); ?></span></li>
				</ol>
				<p class="meit-nis2__small"><?php esc_html_e( 'Gilt für erhebliche Sicherheitsvorfälle, gerechnet ab Kenntnis. Sind Ihre Kunden betroffen, müssen Sie auch sie unverzüglich informieren.', 'meit' ); ?></p>

				<div class="meit-nis2__facts">
					<p><strong><?php esc_html_e( 'Geschäftsführung in der Pflicht', 'meit' ); ?></strong> <?php esc_html_e( 'Die Leitung muss die Maßnahmen umsetzen lassen, überwachen und selbst an Cybersicherheits-Schulungen teilnehmen. Auch wer die IT auslagert, bleibt verantwortlich.', 'meit' ); ?></p>
					<p>
						<strong><?php esc_html_e( 'Strafrahmen', 'meit' ); ?></strong>
						<span data-for="essential"><?php esc_html_e( 'Bis zu 10 Mio. € oder 2 % des weltweiten Vorjahresumsatzes, je nachdem, was höher ist.', 'meit' ); ?></span>
						<span data-for="important"><?php esc_html_e( 'Bis zu 7 Mio. € oder 1,4 % des weltweiten Vorjahresumsatzes, je nachdem, was höher ist.', 'meit' ); ?></span>
						<?php esc_html_e( 'Wer sich nicht registriert oder keine Selbstdeklaration abgibt: bis zu 50.000 €, im Wiederholungsfall bis zu 100.000 €.', 'meit' ); ?>
					</p>
				</div>
			</div>

			<div class="meit-nis2__actions">
				<?php if ( $a['cta'] && $links['contact'] ) : ?>
					<a class="btn" href="<?php echo esc_url( $links['contact'] ); ?>" data-for="essential important public"><span><?php esc_html_e( 'Technische Umsetzung besprechen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<a class="btn" href="<?php echo esc_url( $links['contact'] ); ?>" data-for="supply"><span><?php esc_html_e( 'Sicherheits-Grundlagen besprechen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
				<?php if ( $links['risk'] ) : ?>
					<a class="btn meit-btn-line" href="<?php echo esc_url( $links['risk'] ); ?>" data-for="essential important public supply"><?php esc_html_e( 'IT-Risikoanalyse', 'meit' ); ?></a>
				<?php endif; ?>
				<?php if ( $links['check'] ) : ?>
					<a class="btn" href="<?php echo esc_url( $links['check'] ); ?>" data-for="none"><span><?php esc_html_e( 'Zum IT-Sicherheits-Check', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
				<span class="meit-nis2__links">
					<button type="button" class="meit-nis2__restart" data-nis2-edit><?php esc_html_e( 'Angaben ändern', 'meit' ); ?></button>
					<button type="button" class="meit-nis2__restart" data-nis2-restart><?php echo meit_icon( 'rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Neu starten', 'meit' ); ?></button>
				</span>
			</div>
		</div>
	</div>
	<p class="meit-nis2__nojs"><?php esc_html_e( 'Für die automatische Auswertung bitte JavaScript aktivieren. Die Regeln finden Sie auch in der Tabelle darunter.', 'meit' ); ?></p>

	<div class="meit-nis2__rules">
		<p class="meit-nis2__rules-title"><?php esc_html_e( 'Die Regeln auf einen Blick', 'meit' ); ?></p>
		<table class="meit-nis2__table">
			<caption class="screen-reader-text"><?php esc_html_e( 'Einstufung nach NISG 2026 je nach Sektor und Unternehmensgröße', 'meit' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Sektor', 'meit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'groß', 'meit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'mittel', 'meit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'klein', 'meit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$ess  = __( 'wesentlich', 'meit' );
				$imp  = __( 'wichtig', 'meit' );
				$no   = __( 'nicht erfasst', 'meit' );
				$rows = array(
					array( __( 'Anlage 1: hohe Kritikalität', 'meit' ), $ess, $imp, $no ),
					array( __( 'Anlage 2: sonstige kritische Sektoren', 'meit' ), $imp, $imp, $no ),
					array( __( 'Öffentliche Kommunikationsnetze und -⁠dienste', 'meit' ), $ess, $ess, $imp ),
					array( __( 'Qualifizierte Vertrauensdienste, DNS, TLD', 'meit' ), $ess, $ess, $ess ),
					array( __( 'Vertrauensdienste (nicht qualifiziert)', 'meit' ), $ess, $imp, $imp ),
				);
				$heads = array( __( 'groß', 'meit' ), __( 'mittel', 'meit' ), __( 'klein', 'meit' ) );
				foreach ( $rows as $row ) :
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $row[0] ); ?></th>
						<?php
						for ( $i = 1; $i <= 3; $i++ ) :
							$cls = $row[ $i ] === $ess ? 'is-ess' : ( $row[ $i ] === $imp ? 'is-imp' : 'is-no' );
							?>
							<td class="<?php echo esc_attr( $cls ); ?>" data-label="<?php echo esc_attr( $heads[ $i - 1 ] ); ?>"><?php echo esc_html( $row[ $i ] ); ?></td>
						<?php endfor; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<dl class="meit-nis2__sizes">
			<div>
				<dt><?php esc_html_e( 'Groß', 'meit' ); ?></dt>
				<dd><?php esc_html_e( 'ab 250 Mitarbeitende – oder mehr als 50 Mio. € Umsatz und mehr als 43 Mio. € Bilanzsumme', 'meit' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Mittel', 'meit' ); ?></dt>
				<dd><?php esc_html_e( 'ab 50 Mitarbeitende – oder mehr als 10 Mio. € Umsatz und mehr als 10 Mio. € Bilanzsumme', 'meit' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Klein', 'meit' ); ?></dt>
				<dd><?php esc_html_e( 'darunter', 'meit' ); ?></dd>
			</div>
		</dl>
	</div>

	<p class="meit-nis2__note">
		<?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span><?php esc_html_e( 'Erste Orientierung nach § 24 und § 25 NISG 2026 (BGBl. I Nr. 94/2025) und den Informationen der WKO, Stand Dezember 2026 – keine Rechtsberatung. Ihre Angaben bleiben in Ihrem Browser und werden nicht gespeichert oder übertragen.', 'meit' ); ?></span>
	</p>
	<?php
	$html = ob_get_clean();

	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes(
		array(
			'class'         => 'meit-nis2',
			'data-no-terms' => '',
		)
	) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-nis2" data-no-terms';
	}
	return '<div ' . $attrs . ' data-meit-nis2 data-config="' . esc_attr( wp_json_encode( $config ) ) . '">' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-nis2',
			MEIT_URI . '/assets/js/nis2.js',
			array(),
			meit_asset_version( 'assets/js/nis2.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/nis2-check',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Fällt Ihr Betrieb unter NIS2?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Drei kurze Fragen zu Branche und Größe – danach wissen Sie, wie das NISG 2026 Ihren Betrieb voraussichtlich einstuft und welche Pflichten und Fristen gelten.',
					),
					'level' => array(
						'type'    => 'number',
						'default' => 2,
					),
					'cta'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide' ),
				),
				'render_callback' => 'meit_render_nis2_check',
			)
		);
	}
);

add_filter(
	'meit_tools_blocks',
	function ( $blocks ) {
		$blocks[] = 'meit/nis2-check';
		return $blocks;
	}
);
