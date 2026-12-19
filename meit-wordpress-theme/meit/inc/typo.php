<?php
/**
 * Feinsatz für die ganze Seite: verhindert unschöne Zeilenumbrüche.
 *
 * Arbeitet nur in sichtbarem Text (nie in Tags, Attributen, Skripten, Styles,
 * Formularfeldern oder Code) und ändert keinen Wortlaut, nur Leerzeichen und Umbruchstellen:
 *  - „§ 32“, „Art. 21“, „z. B.“, „50 Mio. €“, „5400 Hallein“, „1. Oktober 2028“,
 *    „Microsoft 365“, „Fr 7:30–13:30“ bleiben zusammen (geschütztes Leerzeichen).
 *  - Pfeile („→“) bleiben beim letzten Wort, Gedankenstrich und Trennpunkt („·“) bleiben am Zeilenende.
 *  - Kurze Wortanfänge mit Bindestrich („E-Mail“, „QR-Code“, „3-2-1-1-0-Regel“)
 *    werden nicht nach dem ersten Teil getrennt (Element <meit-nw>, siehe main.css).
 *  - Fußnotenzeichen [1][2] hängen am Wort davor und aneinander.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feinsatz auf ein einzelnes Textstück anwenden (bereits HTML-kodierter Text ohne Tags).
 *
 * @param string $t Text.
 * @return string
 */
function meit_typo_text( $t ) {
	if ( '' === trim( $t ) ) {
		return $t;
	}
	$nb = "\xC2\xA0";   // Geschütztes Leerzeichen.
	$wj = "\xE2\x81\xA0"; // Wortverbinder (unsichtbar, verhindert einen Umbruch).

	$rules = array(
		// Paragrafen und Gesetzesstellen.
		'/(§§?|&sect;(?:&sect;)?)[ ]+(?=\d)/u'                                        => '$1' . $nb,
		'/(?<![\p{L}])(Art\.|Abs\.|Nr\.|Ziff\.|Z\.|lit\.|Kap\.|S\.)[ ]+(?=\d)/u'       => '$1' . $nb,
		// Abkürzungen aus zwei Buchstaben: z. B., d. h., u. a., o. Ä.
		'/(?<![\p{L}])([a-zäöü])\.[ ]+([a-zA-ZäöüÄÖÜ])\.(?![\p{L}])/u'               => '$1.' . $nb . '$2.',
		// Wochentag + Uhrzeit, „ab 07:30“.
		'/(?<![\p{L}])(Mo|Di|Mi|Do|Fr|Sa|So)\.?[ ]+(?=\d)/u'                          => '$1' . $nb,
		'/(?<![\p{L}])(ab|bis|um|von|seit)[ ]+(?=\d{1,2}[:.]\d{2})/u'                 => '$1' . $nb,
		// Monat + Jahr.
		'/(?<![\p{L}])(Jänner|Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember)[ ]+(?=\d{4}(?!\d))/u' => '$1' . $nb,
		// Produktnamen und Zähler mit Zahl.
		'/(?<![\p{L}])(Microsoft|Windows|Office|Server|Exchange|SQL|iOS|Android|macOS|NISG|NIS|ISO|Stufe|Schritt|Version|Kapitel|Punkt|Frage|Teil|Woche|Tag|Phase|Platz)[ ]+(?=\d)/u' => '$1' . $nb,
		// Währung vor Betrag, „Mio. €“.
		'/(€|EUR|&euro;)[ ]+(?=\d)/u'                                                  => '$1' . $nb,
		'/(Mio\.|Mrd\.|Tsd\.)[ ]+(?=€|&euro;|Euro|EUR)/u'                              => '$1' . $nb,
		// Zahl + folgendes Wort, Einheit oder Zeichen („12 Fragen“, „5400 Hallein“, „30 %“, „1. Oktober“).
		// Die Zahl endet auf einer Ziffer oder dem Ordnungspunkt – nach Komma oder Doppelpunkt („Windows 10,
		// Server 2016, Office 2019: Wählen …“) darf die Zeile weiter umbrechen, sonst wird die Aufzählung zu
		// einem einzigen, am Handy überstehenden Block.
		// Hängt die Zahl schon an einem Wort davor („Microsoft 365“), bleibt das folgende Wort frei –
		// sonst wird „Microsoft 365 sichern:“ zu einem Block, der in schmalen Karten übersteht.
		'/(?<![\p{L}\d.,:\/–-])(?<!\p{L}\x{00A0})(\d(?:[\d.,:]*\d)?\.?)[ ]+(?=[\p{L}€%‰]|&euro;|&#8364;)/u' => '$1' . $nb,
		// Bereiche aus Zahlen oder Wochentagen nicht am Strich trennen („7:30–13:30“, „0–9“, „Mo–Fr“).
		'/(\d)(–|&#8211;|&ndash;)(?=\d)/u'                                             => '$1' . $wj . '$2' . $wj,
		'/(?<![\p{L}])(Mo|Di|Mi|Do|Fr|Sa|So)(–|&#8211;|&ndash;)(?=(Mo|Di|Mi|Do|Fr|Sa|So)(?![\p{L}]))/u' => '$1' . $wj . '$2' . $wj,
		// Pfeil am letzten Wort, Zurück-Pfeil am ersten.
		'/[ ]+(→|↗|↘|›|»|&rarr;|&#8594;|&raquo;|&#8599;)/u'                             => $nb . '$1',
		'/(←|‹|«|&larr;|&#8592;|&laquo;)[ ]+/u'                                       => '$1' . $nb,
		// Gedankenstrich bleibt am Zeilenende statt am Anfang der nächsten Zeile.
		'/[ ]+(–|—|&#8211;|&ndash;|&#8212;|&mdash;)[ ]+/u'                             => $nb . '$1 ',
		// Ebenso der Trennpunkt in Aufzählungen („Phishing · Awareness · Schulung“).
		'/[ ]+(·|&middot;|&#183;)[ ]+/u'                                               => $nb . '$1 ',
	);
	foreach ( $rules as $re => $to ) {
		$r = preg_replace( $re, $to, $t );
		if ( null !== $r ) {
			$t = $r;
		}
	}

	// Kurze Wortanfänge mit Bindestrich zusammenhalten: „E-Mail“, „QR-Code“, „3-2-1-1-0-Regel“.
	// Nur wenn der Teil nach den kurzen Anfängen höchstens 10 Zeichen hat; längere Wörter
	// („IT-Sicherheitscheck“) dürfen weiter am Bindestrich umbrechen.
	$r = preg_replace_callback(
		'/(?<![\p{L}\d\-&#;])((?:[\p{L}\d]{1,3}-)+)([\p{L}\d]{1,10})(?![\p{L}\d])/u',
		function ( $m ) {
			return '<meit-nw>' . $m[1] . $m[2] . '</meit-nw>';
		},
		$t
	);
	if ( null !== $r ) {
		$t = $r;
	}
	// Ausgelassener Wortteil nach Leerzeichen: „Fernwärme und -kälte“.
	$r = preg_replace( '/(?<=[ ]|\xC2\xA0)(-[\p{L}]{2,14})(?![\p{L}])/u', '<meit-nw>$1</meit-nw>', $t );
	if ( null !== $r ) {
		$t = $r;
	}
	return $t;
}

/**
 * Feinsatz auf eine ganze HTML-Seite anwenden.
 *
 * @param string $html Seite.
 * @return string
 */
function meit_typo_html( $html ) {
	$start = stripos( $html, '<body' );
	if ( false === $start ) {
		return $html;
	}
	$head = substr( $html, 0, $start );
	$body = substr( $html, $start );

	// Rohtext-Elemente (Skripte, Styles …) als Ganzes überspringen. Elemente, die verschachtelt
	// sein können (SVG mit eingebetteten Symbol-SVGs, Code, Auswahllisten), über einen Tiefenzähler:
	// Text darin bleibt unverändert, denn ein <meit-nw> in einer SVG-Grafik wäre unsichtbar.
	$raw   = 'script|style|textarea|title';
	$nest  = '~^<(/?)(svg|math|pre|code|kbd|samp|select|template)\b~i';
	$depth = 0;
	$out   = preg_replace_callback(
		'~(<(' . $raw . ')\b[^>]*>.*?</\2\s*>|<!--.*?-->|<[^>]*>)|([^<]+)~is',
		function ( $m ) use ( $nest, &$depth ) {
			if ( isset( $m[3] ) && '' !== $m[3] ) {
				return 0 === $depth ? meit_typo_text( $m[3] ) : $m[3];
			}
			if ( preg_match( $nest, $m[0], $t ) && '/>' !== substr( rtrim( $m[0] ), -2 ) ) {
				$depth = '/' === $t[1] ? max( 0, $depth - 1 ) : $depth + 1;
			}
			return $m[0];
		},
		$body
	);
	if ( null === $out ) {
		return $html; // Zu groß oder fehlerhaft: lieber unverändert ausliefern.
	}
	// Fußnoten: [1] hängt am Wort davor, [1][2] bleibt beisammen.
	$wj  = "\xE2\x81\xA0";
	$out = preg_replace( '~(</sup>)\s*(<sup\b)~i', '$1' . $wj . '$2', $out ) ?? $out;
	$out = preg_replace( '~([^\s>])(<sup\b)~i', '$1' . $wj . '$2', $out ) ?? $out;
	// Steht ein Leerzeichen vor der Fußnote („… eingedämmt ist [6].“), darf dort nicht umbrochen werden.
	$out = preg_replace( '~([^\s>]) (<sup\b)~i', '$1' . "\xC2\xA0" . '$2', $out ) ?? $out;
	return $head . $out;
}

/**
 * Für normale Seitenaufrufe im Frontend einschalten.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_robots() || is_trackback() ) {
			return;
		}
		if ( ! apply_filters( 'meit_typo_enabled', true ) ) {
			return;
		}
		ob_start( 'meit_typo_html' );
	},
	99
);
