<?php
/**
 * Phishing-Test: nachgebaute Mails und SMS – echt oder Falle?
 *
 * Nach jeder Antwort werden die Warnzeichen direkt in der Nachricht markiert und erklärt.
 * Ohne JavaScript steht jede Nachricht mit aufklappbarer Auflösung da (auch gut für Google).
 * Alles läuft im Browser, es wird nichts gespeichert oder übertragen.
 *
 * Markierungen im Text: [[1|markierter Teil]] – die Zahl verweist auf den passenden Punkt in „flags“.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Die Nachrichten des Tests (über den Filter `meit_phishing_items` änderbar).
 *
 * @return array[]
 */
function meit_phishing_items() {
	$items = array(
		array(
			'id'        => 'postfach',
			'type'      => 'mail',
			'answer'    => 'phish',
			'context'   => 'Sie arbeiten im Büro, Ihre Firma nutzt Microsoft 365.',
			'from_name' => 'Microsoft 365 Admin',
			'from'      => '[[1|no-reply@m365-speicher-warnung.com]]',
			'time'      => 'Mo., 07:12',
			'subject'   => 'Ihr Postfach ist zu 98 % voll',
			'body'      => "[[2|Sehr geehrter Benutzer]],\n\nIhr Postfach hat das Speicherlimit fast erreicht. [[3|Wenn Sie nicht innerhalb von 24 Stunden handeln]], werden eingehende Nachrichten abgewiesen und ältere E-Mails gelöscht.\n\nBestätigen Sie jetzt Ihr Konto und erhalten Sie kostenlos 50 GB zusätzlichen Speicher.",
			'link_text' => 'Speicher jetzt erweitern',
			'link_url'  => '[[4|https://login.m365-speicher-warnung.com/verify]]',
			'sign'      => 'Ihr Microsoft-365-Team',
			'title'     => 'Gefälschte Speicher-Warnung',
			'explain'   => 'Eine der häufigsten Phishing-Mails überhaupt. Hinter dem Link wartet eine täuschend echte Kopie der Microsoft-Anmeldung, die Benutzername und Passwort abfängt. Speicherplatz wird nie über einen Link in einer Mail „bestätigt“.',
			'flags'     => array(
				1 => 'Die Absender-Adresse gehört nicht zu Microsoft, sondern zu einer fremden Domain.',
				2 => 'Unpersönliche Anrede – Ihr echter Anbieter kennt Ihren Namen.',
				3 => 'Zeitdruck: „innerhalb von 24 Stunden“ soll zum schnellen Klick verleiten.',
				4 => 'Der Link führt zu „m365-speicher-warnung.com“ und nicht zu microsoft.com.',
			),
		),
		array(
			'id'        => 'code',
			'type'      => 'sms',
			'answer'    => 'legit',
			'context'   => 'Sie haben sich gerade selbst im Online-Banking angemeldet.',
			'from_name' => 'MeineBank',
			'time'      => 'Jetzt',
			'body'      => 'Ihr Freigabe-Code für die Anmeldung lautet [[1|482 913]]. [[2|Geben Sie diesen Code niemals an Dritte weiter – auch nicht an Mitarbeitende der Bank.]]',
			'title'     => 'Echter Bestätigungscode',
			'explain'   => 'Den Code haben Sie selbst ausgelöst: Er kommt genau in dem Moment, in dem Sie sich anmelden, enthält keinen Link und verlangt nichts. Aber Achtung: Kommt so ein Code, ohne dass Sie sich angemeldet haben, kennt jemand Ihr Passwort. Dann sofort das Passwort ändern und die Bank verständigen.',
			'flags'     => array(
				1 => 'Passt genau zu dem, was Sie gerade selbst getan haben.',
				2 => 'Kein Link, keine Aufforderung – nur der Hinweis, den Code für sich zu behalten.',
			),
		),
		array(
			'id'        => 'chef',
			'type'      => 'mail',
			'answer'    => 'phish',
			'context'   => 'Sie arbeiten in der Buchhaltung. Ihre Chefin heißt Andrea Leitner.',
			'from_name' => 'Andrea Leitner',
			'from'      => '[[1|leitner.andrea.buero86@gmail.com]]',
			'time'      => 'Fr., 15:48',
			'subject'   => 'Kurze Bitte – dringend',
			'body'      => "Hallo,\n\nbist du gerade am Platz? [[2|Ich sitze in einem Termin und kann nicht telefonieren.]] [[3|Wir müssen heute noch eine Anzahlung an einen neuen Lieferanten überweisen]], 18.400 Euro. Die Bankdaten schicke ich dir gleich.\n\n[[4|Bitte behandle das vertraulich und sprich vorerst mit niemandem darüber]] – das Projekt ist noch nicht offiziell.\n\nDanke dir!\nAndrea",
			'title'     => 'Chef-Masche (CEO-Betrug)',
			'explain'   => 'Betrüger geben sich als Geschäftsführung aus und setzen auf Respekt, Zeitdruck und Geheimhaltung. Wer gerade auf Reisen ist, steht oft öffentlich im Internet. Die Regel für jeden Betrieb: Zahlungen nur nach Rückruf unter der bekannten Nummer – nie auf Zuruf per Mail.',
			'flags'     => array(
				1 => 'Private Gmail-Adresse statt der Firmenadresse.',
				2 => 'Angeblich nicht erreichbar – damit Sie nicht zurückrufen.',
				3 => 'Ungewöhnliche, dringende Zahlung an einen neuen Empfänger, kurz vor dem Wochenende.',
				4 => 'Aufforderung zur Geheimhaltung – damit niemand nachfragt.',
			),
		),
		array(
			'id'        => 'paket',
			'type'      => 'sms',
			'answer'    => 'phish',
			'context'   => 'Ein Paket? Vielleicht haben Sie ja wirklich etwas bestellt.',
			'from_name' => '[[1|+44 7700 900123]]',
			'time'      => 'Heute, 10:03',
			'body'      => 'Ihr Paket konnte nicht zugestellt werden. [[2|Bitte bezahlen Sie die offene Zollgebühr von 1,99 € innerhalb von 48 Std.]], sonst geht die Sendung zurück: [[3|https://post-zustellung-at.top/z/8Hk2]]',
			'title'     => 'Paket-SMS mit Mini-Gebühr',
			'explain'   => 'Der kleine Betrag soll harmlos wirken. Auf der Seite geben Sie Ihre Kreditkartendaten ein – und die werden danach für weit höhere Abbuchungen missbraucht. Den Stand einer Sendung prüfen Sie immer direkt in der App oder auf der Website des Paketdienstes, nie über einen Link aus einer SMS.',
			'flags'     => array(
				1 => 'Unbekannte ausländische Handynummer als Absender.',
				2 => 'Kleiner Betrag mit kurzer Frist – typisch für Betrugs-SMS.',
				3 => 'Die Adresse endet auf „.top“ und gehört nicht zum Paketdienst.',
			),
		),
		array(
			'id'        => 'bestellung',
			'type'      => 'mail',
			'answer'    => 'legit',
			'context'   => 'Sie haben gestern im Onlineshop Ihres Bürohändlers einen Drucker bestellt.',
			'from_name' => 'Tintolino Online-Shop',
			'from'      => 'versand@[[1|tintolino-shop.at]]',
			'time'      => 'Di., 16:20',
			'subject'   => 'Ihre Bestellung 30-4471 ist unterwegs',
			'body'      => "Guten Tag Herr Gruber,\n\n[[2|Ihre Bestellung 30-4471 (1 × Laserdrucker LX-200)]] wurde heute an den Paketdienst übergeben. Die Lieferung kommt voraussichtlich am Donnerstag.\n\n[[3|Bezahlt haben Sie bereits bei der Bestellung]] – bei der Zustellung fallen keine weiteren Kosten an.",
			'link_text' => 'Sendung verfolgen',
			'link_url'  => '[[4|https://www.tintolino-shop.at/konto/bestellungen]]',
			'sign'      => 'Ihr Tintolino-Team',
			'title'     => 'Echte Versandbestätigung',
			'explain'   => 'Die Nachricht bezieht sich auf eine Bestellung, die Sie wirklich aufgegeben haben – mit Bestellnummer und Artikel. Sie verlangt kein Geld und keine Daten, und Absender und Link gehören zur Domain des Shops. Im Zweifel prüfen Sie die Sendung direkt in Ihrem Kundenkonto.',
			'flags'     => array(
				1 => 'Absender-Domain gehört zu dem Shop, bei dem Sie bestellt haben.',
				2 => 'Konkrete Bestellnummer und genau der Artikel, den Sie bestellt haben.',
				3 => 'Keine Zahlung, keine Frist, keine Drohung.',
				4 => 'Der Link führt auf dieselbe Domain wie der Absender.',
			),
		),
		array(
			'id'        => 'lieferant',
			'type'      => 'mail',
			'answer'    => 'phish',
			'context'   => 'Ihr Betrieb bestellt regelmäßig bei der Brixner & Halm Bürobedarf GmbH (brixnerhalm-buero.at).',
			'from_name' => 'Brixner & Halm – Buchhaltung',
			'from'      => 'buchhaltung@[[1|brixnerhalm-buero.co]]',
			'time'      => 'Mi., 11:05',
			'subject'   => 'Neue Bankverbindung ab sofort',
			'body'      => "Sehr geehrte Damen und Herren,\n\nwir haben unsere Hausbank gewechselt. [[2|Bitte überweisen Sie offene und künftige Rechnungen ab sofort nur noch auf unser neues Konto]]:\n\nIBAN: [[3|LT45 3250 0674 1287 9063]]\n\nDie offene Rechnung Nr. 2026-1187 über 2.340,00 € bitten wir bis Freitag zu begleichen.",
			'sign'      => "Freundliche Grüße\nSabine Huber, Buchhaltung",
			'title'     => 'Geänderte Bankdaten (Rechnungsbetrug)',
			'explain'   => 'Bei dieser Masche lesen Betrüger oft wochenlang mit und schlagen zu, wenn eine echte Rechnung offen ist. Die Absender-Domain unterscheidet sich nur in zwei Buchstaben. Neue Bankdaten deshalb immer telefonisch bestätigen lassen – unter der Nummer, die Sie schon kennen, nicht unter der aus der Mail.',
			'flags'     => array(
				1 => 'Die Domain endet auf „.co“ statt „.at“ – ein winziger, gewollter Unterschied.',
				2 => 'Aufforderung, Zahlungen auf ein neues Konto umzuleiten.',
				3 => 'Ausländisches Konto (LT = Litauen) für einen Lieferanten aus der Region.',
			),
		),
		array(
			'id'        => 'finanzamt',
			'type'      => 'mail',
			'answer'    => 'phish',
			'context'   => 'Ihre Arbeitnehmerveranlagung haben Sie schon vor Monaten erledigt.',
			'from_name' => 'FinanzOnline',
			'from'      => '[[1|service@finanzonline-bmf.info]]',
			'time'      => 'Do., 08:41',
			'subject'   => 'Rückerstattung: Ihnen stehen 486,20 € zu',
			'body'      => "Sehr geehrte Steuerzahlerin, sehr geehrter Steuerzahler,\n\nnach Prüfung Ihrer Daten steht Ihnen eine [[2|Rückerstattung von 486,20 €]] zu. Damit wir den Betrag überweisen können, [[3|bestätigen Sie bitte Ihre Kreditkartendaten]] bis spätestens Montag.",
			'link_text' => 'Rückerstattung anfordern',
			'link_url'  => '[[4|https://finanzonline-bmf.info/erstattung]]',
			'sign'      => "Mit freundlichen Grüßen\nBundesministerium für Finanzen",
			'title'     => 'Falsche Steuer-Rückerstattung',
			'explain'   => 'Geld-Versprechen im Namen von Behörden sind ein Klassiker. Echte Bescheide finden Sie in Ihrer FinanzOnline-Databox, die Sie selbst über die bekannte Adresse aufrufen. Für eine Rückerstattung braucht das Finanzamt keine Kreditkartendaten.',
			'flags'     => array(
				1 => 'Die Adresse endet auf „.info“ – österreichische Behörden verwenden „.gv.at“.',
				2 => 'Unerwartetes Geld als Köder.',
				3 => 'Kreditkartendaten für eine Rückerstattung – das verlangt keine Behörde.',
				4 => 'Der Link führt auf eine fremde Seite statt zu finanzonline.bmf.gv.at.',
			),
		),
		array(
			'id'        => 'rechnung',
			'type'      => 'mail',
			'answer'    => 'legit',
			'context'   => 'Ihr Internet kommt von Quellbach Net. Die Rechnung kommt jeden Monat um diese Zeit.',
			'from_name' => 'Quellbach Net Kundenservice',
			'from'      => 'rechnung@[[1|quellbach-net.at]]',
			'time'      => 'Mi., 09:30',
			'subject'   => 'Ihre Rechnung für November',
			'body'      => "[[2|Sehr geehrte Frau Berger]],\n\nIhre Rechnung für November ist da. Den Betrag von 49,90 € [[3|buchen wir wie gewohnt am 15. von Ihrem Konto ab]] – Sie müssen nichts tun.\n\nKundennummer: 40 118 233\nDie Rechnung finden Sie in Ihrem Kundenkonto unter „Meine Rechnungen“.",
			'link_text' => 'Zum Kundenkonto',
			'link_url'  => '[[4|https://www.quellbach-net.at/meinkonto]]',
			'sign'      => 'Ihr Quellbach-Net-Team',
			'title'     => 'Echte Rechnungs-Info',
			'explain'   => 'Die Mail passt zu einem Vertrag, den Sie wirklich haben, nennt Sie beim Namen, verlangt nichts und setzt keine Frist. Absender und Link gehören zur selben Domain. Tipp: Öffnen Sie das Kundenkonto trotzdem lieber über Ihr Lesezeichen – dann sind Sie auch bei perfekten Fälschungen auf der sicheren Seite.',
			'flags'     => array(
				1 => 'Absender-Domain passt zu Ihrem Anbieter.',
				2 => 'Persönliche Anrede mit Ihrem Namen.',
				3 => 'Keine Zahlungsaufforderung, keine Frist – alles läuft wie gewohnt.',
				4 => 'Der Link führt auf dieselbe Domain wie der Absender.',
			),
		),
		array(
			'id'         => 'mahnung',
			'type'       => 'mail',
			'answer'     => 'phish',
			'context'    => 'Den Absender kennen Sie nicht.',
			'from_name'  => 'Inkasso Zentrale',
			'from'       => '[[1|forderung@zentral-inkasso-akt24.net]]',
			'time'       => 'Fr., 17:56',
			'subject'    => 'LETZTE MAHNUNG vor Gerichtsverfahren – Akt 47112',
			'body'       => "Sehr geehrte Kundin, sehr geehrter Kunde,\n\ntrotz mehrfacher Erinnerung ist die Forderung aus Akt 47112 noch offen. [[2|Begleichen Sie den Betrag binnen 2 Werktagen, sonst leiten wir ohne weitere Ankündigung gerichtliche Schritte ein.]]\n\nDie Aufstellung finden Sie im Anhang. [[3|Kennwort zum Öffnen: 2026]]",
			'attachment' => '[[4|Forderung_47112.zip]]',
			'att_size'   => '182 KB',
			'title'      => 'Gefälschte Mahnung mit Schadsoftware',
			'explain'    => 'Angst vor dem Gericht soll Sie zum Öffnen bringen. Im verschlüsselten ZIP steckt meist Schadsoftware – das Kennwort sorgt dafür, dass der Virenschutz nicht hineinsehen kann. Eine echte Forderung lässt sich in Ruhe prüfen: Haben Sie bei diesem Unternehmen überhaupt etwas offen?',
			'flags'      => array(
				1 => 'Unbekannter Absender mit beliebig klingender Adresse.',
				2 => 'Drohung und sehr kurze Frist.',
				3 => 'Kennwort für den Anhang – damit Schutzprogramme den Inhalt nicht prüfen können.',
				4 => 'ZIP-Datei im Anhang: ein häufiger Träger für Schadsoftware.',
			),
		),
	);
	return (array) apply_filters( 'meit_phishing_items', $items );
}

/**
 * Text sicher ausgeben und [[n|…]] in Markierungen umwandeln.
 *
 * @param string $text Text.
 * @param bool   $multiline Absätze und Zeilenumbrüche erhalten.
 * @return string
 */
function meit_phish_fmt( $text, $multiline = false ) {
	$html = esc_html( (string) $text );
	$html = preg_replace( '/\[\[(\d+)\|(.+?)\]\]/su', '<mark class="meit-phish__flag" data-flag="$1" style="--d:$1">$2</mark>', $html );
	if ( ! $multiline ) {
		return $html;
	}
	$out = '';
	foreach ( preg_split( "/\n{2,}/", trim( $html ) ) as $para ) {
		$out .= '<p>' . nl2br( $para, false ) . '</p>';
	}
	return $out;
}

/**
 * Anfangsbuchstaben für das Absender-Symbol.
 *
 * @param string $name Name (ggf. mit Markierung).
 * @return string
 */
function meit_phish_initials( $name ) {
	$name  = trim( preg_replace( '/\[\[\d+\|(.+?)\]\]/su', '$1', (string) $name ) );
	$words = preg_split( '/[\s\-–]+/u', $name, -1, PREG_SPLIT_NO_EMPTY );
	$ini   = '';
	foreach ( array_slice( $words, 0, 2 ) as $w ) {
		$ch = mb_substr( $w, 0, 1 );
		if ( preg_match( '/\p{L}|\d/u', $ch ) ) {
			$ini .= mb_strtoupper( $ch );
		}
	}
	return '' !== $ini ? $ini : '?';
}

/**
 * Block-Ausgabe.
 *
 * @param array $a Attribute.
 * @return string
 */
function meit_render_phishing_test( $a ) {
	$a     = wp_parse_args(
		(array) $a,
		array(
			'title' => 'Echt oder Falle?',
			'intro' => 'Neun Nachrichten, wie sie täglich in Postfächern landen. Entscheiden Sie bei jeder: echt oder Phishing? Danach sehen Sie, woran man es erkennt.',
			'level' => 2,
			'cta'   => true,
		)
	);
	$items = meit_phishing_items();
	if ( ! $items ) {
		return '';
	}
	$tag     = 3 === (int) $a['level'] ? 'h3' : 'h2';
	$uid     = wp_unique_id( 'meitphish-' );
	$total   = count( $items );
	$contact = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'contact' ) : null;
	$notfall = function_exists( 'meit_page_by_slug' ) ? meit_page_by_slug( 'it-notfall' ) : null;

	$config = array(
		'total'   => $total,
		'right'   => __( 'Richtig erkannt!', 'meit' ),
		'wrong'   => __( 'Nicht ganz.', 'meit' ),
		/* translators: 1: aktuelle Nummer, 2: Gesamtzahl, 3: richtige Antworten */
		'count'   => __( 'Nachricht %1$d von %2$d · %3$d richtig', 'meit' ),
		/* translators: 1: richtige Antworten, 2: Gesamtzahl */
		'score'   => __( '%1$d von %2$d richtig erkannt', 'meit' ),
		'last'    => __( 'Zum Ergebnis', 'meit' ),
		'ratings' => array(
			array(
				'min'   => $total,
				'title' => __( 'Hervorragend – Sie lassen sich nicht reinlegen.', 'meit' ),
				'text'  => __( 'Alle Nachrichten richtig eingeordnet. Bleiben Sie wachsam: Angreifer werden laufend besser, und im Alltag fehlt oft die Ruhe, die Sie hier hatten.', 'meit' ),
			),
			array(
				'min'   => $total - 2,
				'title' => __( 'Sehr gut – mit kleinen Lücken.', 'meit' ),
				'text'  => __( 'Sie erkennen die meisten Fallen. Schauen Sie sich die Nachrichten, bei denen es nicht geklappt hat, noch einmal an – genau solche Lücken nutzen Angreifer aus.', 'meit' ),
			),
			array(
				'min'   => (int) ceil( $total / 2 ),
				'title' => __( 'Vorsicht – einige Fallen wären zugeschnappt.', 'meit' ),
				'text'  => __( 'Mit den Regeln unten erkennen Sie die meisten Betrugsversuche. Für Ihr Team lohnt sich eine kurze Schulung mit echten Beispielen.', 'meit' ),
			),
			array(
				'min'   => 0,
				'title' => __( 'Hier besteht Nachholbedarf.', 'meit' ),
				'text'  => __( 'Keine Sorge – genau dafür gibt es diesen Test. Die fünf Regeln unten helfen sofort. Und wenn es in Ihrem Betrieb anderen ähnlich geht, schulen wir Ihr Team gerne.', 'meit' ),
			),
		),
	);

	if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_enqueue_script( 'meit-phishing' );
		if ( ! wp_style_is( 'meit-tools', 'enqueued' ) ) {
			wp_enqueue_style( 'meit-tools' );
		}
	}

	ob_start();
	?>
	<div class="meit-phish__head">
		<p class="meit-phish__eyebrow"><?php echo meit_icon( 'hook' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Phishing-Test', 'meit' ); ?></p>
		<<?php echo esc_attr( $tag ); ?> class="meit-phish__title"><?php echo esc_html( $a['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php if ( $a['intro'] ) : ?>
			<p class="meit-phish__intro"><?php echo esc_html( $a['intro'] ); ?></p>
		<?php endif; ?>
		<div class="meit-phish__progress" data-phish-progress hidden>
			<p class="meit-phish__count" data-phish-count></p>
			<div class="meit-phish__bar" aria-hidden="true"><span></span></div>
		</div>
	</div>

	<ol class="meit-phish__list">
		<?php
		foreach ( $items as $i => $it ) :
			$it      = wp_parse_args(
				$it,
				array(
					'id'         => 'n' . $i,
					'type'       => 'mail',
					'answer'     => 'phish',
					'context'    => '',
					'from_name'  => '',
					'from'       => '',
					'time'       => '',
					'subject'    => '',
					'body'       => '',
					'link_text'  => '',
					'link_url'   => '',
					'sign'       => '',
					'attachment' => '',
					'att_size'   => '',
					'title'      => '',
					'explain'    => '',
					'flags'      => array(),
				)
			);
			$is_sms  = 'sms' === $it['type'];
			$legit   = 'legit' === $it['answer'];
			$item_id = $uid . '-' . sanitize_key( $it['id'] );
			?>
			<li class="meit-phish__item" id="<?php echo esc_attr( $item_id ); ?>" data-answer="<?php echo esc_attr( $legit ? 'legit' : 'phish' ); ?>">
				<p class="meit-phish__context" tabindex="-1">
					<span class="meit-phish__num"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
					<span><?php echo esc_html( $it['context'] ); ?></span>
				</p>
				<div class="meit-phish__stage">
					<?php if ( $is_sms ) : ?>
						<div class="meit-phish__msg meit-phish__msg--sms" role="group" aria-label="<?php esc_attr_e( 'SMS', 'meit' ); ?>">
							<p class="meit-phish__sms-head">
								<span class="meit-phish__avatar" aria-hidden="true"><?php echo esc_html( meit_phish_initials( $it['from_name'] ) ); ?></span>
								<span class="meit-phish__sms-from"><span class="screen-reader-text"><?php esc_html_e( 'Absender:', 'meit' ); ?> </span><?php echo meit_phish_fmt( $it['from_name'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<?php if ( $it['time'] ) : ?>
									<span class="meit-phish__time"><?php echo esc_html( $it['time'] ); ?></span>
								<?php endif; ?>
							</p>
							<div class="meit-phish__bubble"><?php echo meit_phish_fmt( $it['body'], true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						</div>
					<?php else : ?>
						<div class="meit-phish__msg meit-phish__msg--mail" role="group" aria-label="<?php esc_attr_e( 'E-Mail', 'meit' ); ?>">
							<div class="meit-phish__mail-head">
								<span class="meit-phish__avatar" aria-hidden="true"><?php echo esc_html( meit_phish_initials( $it['from_name'] ) ); ?></span>
								<p class="meit-phish__from">
									<strong><?php echo meit_phish_fmt( $it['from_name'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>
									<?php if ( $it['from'] ) : ?>
										<span class="meit-phish__addr"><span class="screen-reader-text"><?php esc_html_e( 'Adresse:', 'meit' ); ?> </span>&lt;<?php echo meit_phish_fmt( $it['from'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>&gt;</span>
									<?php endif; ?>
								</p>
								<?php if ( $it['time'] ) : ?>
									<span class="meit-phish__time"><?php echo esc_html( $it['time'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $it['subject'] ) : ?>
								<p class="meit-phish__subject"><span class="screen-reader-text"><?php esc_html_e( 'Betreff:', 'meit' ); ?> </span><?php echo meit_phish_fmt( $it['subject'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php endif; ?>
							<div class="meit-phish__body">
								<?php echo meit_phish_fmt( $it['body'], true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php if ( $it['link_text'] ) : ?>
									<p class="meit-phish__linkwrap">
										<span class="meit-phish__link" tabindex="0" aria-describedby="<?php echo esc_attr( $item_id . '-url' ); ?>"><?php echo esc_html( $it['link_text'] ); ?></span>
										<span class="meit-phish__url" id="<?php echo esc_attr( $item_id . '-url' ); ?>" role="tooltip"><span class="meit-phish__url-label"><?php esc_html_e( 'Link führt zu:', 'meit' ); ?></span> <?php echo meit_phish_fmt( $it['link_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									</p>
								<?php endif; ?>
								<?php if ( $it['sign'] ) : ?>
									<?php echo meit_phish_fmt( $it['sign'], true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php endif; ?>
							</div>
							<?php if ( $it['attachment'] ) : ?>
								<p class="meit-phish__att">
									<?php echo meit_icon( 'paperclip' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<span><span class="screen-reader-text"><?php esc_html_e( 'Anhang:', 'meit' ); ?> </span><?php echo meit_phish_fmt( $it['attachment'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									<?php if ( $it['att_size'] ) : ?>
										<small><?php echo esc_html( $it['att_size'] ); ?></small>
									<?php endif; ?>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="meit-phish__side">
						<div class="meit-phish__actions" data-phish-actions hidden>
							<p class="meit-phish__question"><?php esc_html_e( 'Ihre Einschätzung:', 'meit' ); ?></p>
							<div class="meit-phish__choices">
								<button type="button" class="meit-phish__choice meit-phish__choice--legit" data-pick="legit"><?php echo meit_icon( 'check-circle' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Echt', 'meit' ); ?></button>
								<button type="button" class="meit-phish__choice meit-phish__choice--phish" data-pick="phish"><?php echo meit_icon( 'hook' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Phishing', 'meit' ); ?></button>
							</div>
							<?php if ( ! $is_sms && $it['link_text'] ) : ?>
								<p class="meit-phish__hint"><?php echo meit_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Tipp: Zeigen Sie mit der Maus auf den Link (am Handy antippen) – so sehen Sie, wohin er führt.', 'meit' ); ?></p>
							<?php endif; ?>
						</div>
						<details class="meit-phish__solution">
							<summary><?php esc_html_e( 'Auflösung anzeigen', 'meit' ); ?></summary>
							<div class="meit-phish__solution-inner" tabindex="-1">
								<p class="meit-phish__feedback" data-phish-feedback></p>
								<p class="meit-phish__verdict meit-phish__verdict--<?php echo esc_attr( $legit ? 'legit' : 'phish' ); ?>">
									<?php echo meit_icon( $legit ? 'check-circle' : 'shield-alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<span><strong><?php echo esc_html( $legit ? __( 'Echt', 'meit' ) : __( 'Phishing', 'meit' ) ); ?></strong> · <?php echo esc_html( $it['title'] ); ?></span>
								</p>
								<?php if ( $it['explain'] ) : ?>
									<p class="meit-phish__explain"><?php echo esc_html( $it['explain'] ); ?></p>
								<?php endif; ?>
								<?php if ( $it['flags'] ) : ?>
									<p class="meit-phish__flags-title"><?php echo esc_html( $legit ? __( 'Woran Sie erkennen, dass sie echt ist:', 'meit' ) : __( 'Die Warnzeichen:', 'meit' ) ); ?></p>
									<ul class="meit-phish__flags">
										<?php foreach ( (array) $it['flags'] as $n => $flag ) : ?>
											<li><span class="meit-phish__badge" aria-hidden="true"><?php echo esc_html( (string) $n ); ?></span> <?php echo esc_html( $flag ); ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<button type="button" class="meit-phish__next" data-phish-next hidden><?php esc_html_e( 'Nächste Nachricht', 'meit' ); ?> <?php echo meit_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							</div>
						</details>
					</div>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>

	<div class="meit-phish__result" data-phish-result hidden tabindex="-1">
		<div class="meit-phish__score" aria-hidden="true">
			<svg viewBox="0 0 120 120" focusable="false"><circle class="meit-phish__ring-bg" cx="60" cy="60" r="52"/><circle class="meit-phish__ring" cx="60" cy="60" r="52" pathLength="100"/></svg>
			<span data-phish-score-num>0/<?php echo esc_html( (string) $total ); ?></span>
		</div>
		<div class="meit-phish__result-text">
			<p class="meit-phish__result-kicker" data-phish-score></p>
			<p class="meit-phish__result-title" data-phish-rating></p>
			<p class="meit-phish__result-lead" data-phish-rating-text></p>
		</div>
		<div class="meit-phish__rules">
			<p class="meit-phish__rules-title"><?php esc_html_e( 'Fünf Regeln, die vor den meisten Fallen schützen', 'meit' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'Absender genau lesen – vor allem den Teil nach dem @.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Vor dem Klick auf den Link zeigen (am Handy lange drücken) und das Ziel prüfen.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Zeitdruck, Drohungen und Geheimhaltung sind Alarmzeichen.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Zahlungen, Bankdaten und Passwörter nie auf Zuruf – immer über einen bekannten Weg rückfragen.', 'meit' ); ?></li>
				<li><?php esc_html_e( 'Doch geklickt? Sofort melden. Je früher die IT Bescheid weiß, desto kleiner der Schaden.', 'meit' ); ?></li>
			</ol>
		</div>
		<div class="meit-phish__result-actions">
			<?php if ( $a['cta'] && $contact ) : ?>
				<a class="btn" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><span><?php esc_html_e( 'Schulung für Ihr Team anfragen', 'meit' ); ?></span><?php echo meit_icon( 'arrow-right', 'btn-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
			<?php if ( $notfall ) : ?>
				<a class="btn meit-btn-line" href="<?php echo esc_url( get_permalink( $notfall ) ); ?>"><?php esc_html_e( 'Schon geklickt? Erste Hilfe', 'meit' ); ?></a>
			<?php endif; ?>
			<button type="button" class="meit-phish__restart" data-phish-restart><?php echo meit_icon( 'rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Noch einmal', 'meit' ); ?></button>
		</div>
	</div>

	<p class="meit-phish__note">
		<?php echo meit_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span><?php esc_html_e( 'Alle Nachrichten sind nachgebaut, Links sind nicht anklickbar. Namen, Firmen und Adressen sind erfunden oder zeigen, wie Betrüger bekannte Absender nachahmen. Ihre Antworten bleiben in Ihrem Browser.', 'meit' ); ?></span>
	</p>
	<?php
	$html = ob_get_clean();

	$extra = array(
		'class'         => 'meit-phish',
		'id'            => $uid,
		'data-config'   => wp_json_encode( $config ),
		'data-no-terms' => '',
	);
	$attrs = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( $extra ) : '';
	if ( '' === $attrs ) {
		$attrs = 'class="meit-phish" id="' . esc_attr( $uid ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '" data-no-terms';
	}
	return '<div ' . $attrs . ' data-meit-phish>' . $html . '</div>';
}

add_action(
	'init',
	function () {
		wp_register_script(
			'meit-phishing',
			MEIT_URI . '/assets/js/phishing.js',
			array(),
			meit_asset_version( 'assets/js/phishing.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type(
			'meit/phishing-test',
			array(
				'editor_script'   => 'meit-editor',
				'attributes'      => array(
					'title' => array(
						'type'    => 'string',
						'default' => 'Echt oder Falle?',
					),
					'intro' => array(
						'type'    => 'string',
						'default' => 'Neun Nachrichten, wie sie täglich in Postfächern landen. Entscheiden Sie bei jeder: echt oder Phishing? Danach sehen Sie, woran man es erkennt.',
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
				'render_callback' => 'meit_render_phishing_test',
			)
		);
	}
);
