<?php
/**
 * Grafiken für den Kopf der Leistungsseiten: der offene Ring aus dem ME-IT-Logo, darin die jeweilige Leistung.
 *
 * Zeichenfläche: Mittelpunkt 300/280, Ring mit Radius 165. Bewegung nur über CSS (assets/css/leistung.css)
 * und nur mit Effekten; ohne sie stehen die Punkte an ihrem Platz (--s) und das Bild bleibt verständlich.
 * Die Grafik ist Zierde (aria-hidden), alles Wichtige steht im Text.
 *
 * @package meit
 */

defined( 'ABSPATH' ) || exit;

/** Symbol, mittig auf x/y. */
function meit_ri_icon( $name, $x, $y, $s = 28, $cls = '' ) {
	if ( 'handy' === $name ) {
		$svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="3" width="10" height="18" rx="2.2"/><path d="M11 18h2"/></svg>';
	} else {
		$svg = str_replace( ' xmlns="http://www.w3.org/2000/svg"', '', meit_icon( $name ) );
	}
	$sw = round( 1.8 * min( 1, 40 / $s ), 2 );
	$svg = preg_replace( '/ (class="[^"]*"|focusable="false"|aria-hidden="true"|stroke-width="1\\.8")/', '', $svg, 4 );
	if ( '' === $svg ) {
		return '';
	}
	$at = sprintf( '<svg x="%s" y="%s" width="%s" height="%s" stroke-width="%s" ', $x - $s / 2, $y - $s / 2, $s, $s, $sw );
	return '<g class="ri-i ' . $cls . '">' . preg_replace( '/^<svg /', $at, $svg, 1 ) . '</g>';
}

/** Beschriftung. */
function meit_ri_text( $x, $y, $text, $anchor = 'middle' ) {
	return '<text class="ri-t" x="' . $x . '" y="' . $y . '" text-anchor="' . $anchor . '">' . esc_html( $text ) . '</text>';
}

/** Runder Knoten mit Symbol; Beschriftung darunter ('u') oder rechts ('r'). $puls = [ Dauer, Verzögerung ]. */
function meit_ri_knoten( $icon, $x, $y, $label = '', $r = 32, $puls = null, $ort = 'u', $cls = '' ) {
	$out = '<circle class="ri-k ' . $cls . '" cx="' . $x . '" cy="' . $y . '" r="' . $r . '"/>';
	if ( $puls ) {
		$out .= '<circle class="ri-an" cx="' . $x . '" cy="' . $y . '" r="' . $r . '" style="--t:' . $puls[0] . 's;--d:' . $puls[1] . 's"/>';
	}
	$out .= meit_ri_icon( $icon, $x, $y, round( $r * 0.9 ), $cls );
	if ( $label ) {
		$out .= 'r' === $ort ? meit_ri_text( $x + $r + 10, $y + 6, $label, 'start' ) : meit_ri_text( $x, $y + $r + 21, $label );
	}
	return $out;
}

/** Leitung. */
function meit_ri_linie( $d, $cls = '' ) {
	return '<path class="ri-l ' . $cls . '" d="' . $d . '"/>';
}

/** Punkt, der eine Leitung entlangläuft. $art: '' türkis, 'o' orange. $s = Platz ohne Bewegung (Prozent). */
function meit_ri_punkt( $d, $t, $delay, $s = 50, $art = '' ) {
	return '<circle class="ri-p' . ( $art ? ' ri-p--' . $art : '' ) . '" r="7" style="offset-path:path(\'' . $d . '\');--t:' . $t . 's;--d:' . $delay . 's;--s:' . $s . '%"/>';
}

/**
 * Ganze Grafik.
 *
 * @param string $key Name der Grafik.
 * @return string SVG.
 */
function meit_ringbild( $key ) {
	$fn = 'meit_ri_' . $key;
	if ( ! preg_match( '/^[a-z0-9]+$/', $key ) || ! function_exists( $fn ) ) {
		$fn = 'meit_ri_alles';
	}
	list( $gap, $inner ) = call_user_func( $fn );

	// Höhenlinien wie auf der Startseite, rund um den Ring.
	$lines = '';
	for ( $k = 0; $k < 12; $k++ ) {
		$r = 212 + $k * 26;
		$p = array();
		for ( $i = 0; $i < 84; $i++ ) {
			$a   = $i / 84 * 2 * M_PI;
			$w   = $r + ( $k + 1 ) * 2.4 * ( sin( 3 * $a + $k * 0.22 ) + 0.7 * sin( 5 * $a - 1.3 + $k * 0.1 ) );
			$p[] = round( 300 + $w * cos( $a ) ) . ' ' . round( 280 + $w * sin( $a ) );
		}
		$lines .= '<path d="M' . implode( 'L', $p ) . 'Z" opacity="' . round( 0.34 * ( 1 - $k / 13 ), 2 ) . '"/>';
	}

	// Offener Ring; die Öffnung zeigt in Richtung $gap (Grad, 0 = rechts, 180 = links, 270 = oben).
	$g  = 12.5;
	$p1 = deg2rad( $gap + $g );
	$p2 = deg2rad( $gap - $g );
	$d  = sprintf( 'M%.1F %.1FA165 165 0 1 1 %.1F %.1F', 300 + 165 * cos( $p1 ), 280 + 165 * sin( $p1 ), 300 + 165 * cos( $p2 ), 280 + 165 * sin( $p2 ) );

	return '<svg viewBox="30 10 540 540" focusable="false"><g class="ri-hoehe">' . $lines . '</g><circle class="ri-flaeche" cx="300" cy="280" r="165"/><path class="ri-schein" d="' . $d . '"/><path class="ri-ring" d="' . $d . '"/>' . $inner . '</svg>';
}

/* ---------- Die einzelnen Leistungen: [ Richtung der Öffnung, Inhalt ] ---------- */

/** Firewall: Gewolltes kommt durch die Öffnung, der Rest prallt ab. */
function meit_ri_firewall() {
	$ziele = array( array( 'laptop', 'Laptop', 196 ), array( 'monitor', 'PC', 280 ), array( 'printer', 'Drucker', 364 ) );
	$out   = '';
	$pkt   = '';
	foreach ( $ziele as $i => $z ) {
		$d    = 'M36 280H232' . ( 280 === $z[2] ? 'H268' : 'Q250 280 250 ' . ( 280 + ( $z[2] - 280 ) * 0.4 ) . 'V' . $z[2] . 'H268' );
		$out .= meit_ri_linie( str_replace( 'M36', 'M200', $d ) );
		$pkt .= meit_ri_punkt( $d, 6, -2 * $i, 34 + 22 * $i );
	}
	foreach ( $ziele as $i => $z ) {
		$pkt .= meit_ri_knoten( $z[0], 300, $z[2], $z[1], 32, array( 6, -2 * $i ), 'r' );
	}
	foreach ( array( array( 210, 122, 150 ), array( 356, 128, 420 ), array( 168, 158, 104 ) ) as $i => $o ) {
		$pkt .= meit_ri_punkt( 'M36 ' . ( 280 + ( $o[0] - 280 ) * 0.5 ) . 'L' . $o[1] . ' ' . $o[0] . 'Q' . ( $o[1] - 20 ) . ' ' . ( ( $o[0] + $o[2] ) / 2 ) . ' ' . ( $o[1] - 70 ) . ' ' . $o[2], 6, -1 - 2 * $i, 40, 'o' );
	}
	return array( 180, $out . $pkt . meit_ri_text( 34, 312, 'Internet', 'start' ) );
}

/** Netzwerk: ein Verteiler, drei getrennte Netze. */
function meit_ri_netz() {
	$out = '<path class="ri-l ri-l--trenn" d="M300 280L441 212M300 280L300 432M300 280L159 212"/>' . meit_ri_linie( 'M140 280H262' );
	$z   = array( array( 'monitor', 'Büro', 300, 178, 0 ), array( 'wifi', 'Gäste', 222, 346, 0 ), array( 'printer', 'Geräte', 378, 346, 0 ) );
	foreach ( $z as $i => $n ) {
		$d    = 'M300 280L' . $n[2] . ' ' . $n[3];
		$out .= meit_ri_linie( $d ) . meit_ri_punkt( $d, 4.5, -1.5 * $i, 55 );
	}
	$out .= meit_ri_punkt( 'M36 280H270', 4.5, -0.5, 30 );
	foreach ( $z as $i => $n ) {
		$out .= meit_ri_knoten( $n[0], $n[2], $n[3], $n[1], 31, array( 4.5, -1.5 * $i ), 0 === $i ? 'r' : 'u' );
	}
	return array( 180, $out . meit_ri_knoten( 'network', 300, 280, '', 38, null, 'u', 'ri-voll' ) );
}

/** Server und Microsoft 365: Daten wandern vom Server in die Wolke. */
function meit_ri_m365() {
	$out = meit_ri_icon( 'cloud', 300, 258, 336, 'ri-zart' ) . meit_ri_linie( 'M108 280H190' );
	$z   = array( array( 'mail', 'E-Mail', 214 ), array( 'calendar-check', 'Kalender', 300 ), array( 'file-check', 'Dateien', 386 ) );
	foreach ( $z as $i => $n ) {
		$out .= meit_ri_punkt( 'M108 280H' . ( 184 + 86 * $i ), 5.4, -1.8 * $i, 20 + 12 * $i );
	}
	foreach ( $z as $i => $n ) {
		$out .= meit_ri_knoten( $n[0], $n[2], 280, $n[1], 29, array( 5.4, -1.8 * $i ) );
	}
	return array( 180, $out . meit_ri_knoten( 'server', 76, 280, 'Server', 32 ) );
}

/** Virtualisierung: drei Geräte werden zu einer Maschine. */
function meit_ri_virt() {
	$out = '<rect class="ri-k" x="206" y="176" width="196" height="184" rx="12"/>';
	$pkt = '';
	foreach ( array( 172, 280, 388 ) as $i => $y ) {
		$z    = 206 + 56 * $i;
		$out .= '<rect class="ri-feld" x="220" y="' . ( 190 + 54 * $i ) . '" width="168" height="46" rx="6"/><rect class="ri-feld ri-an-f" x="220" y="' . ( 190 + 54 * $i ) . '" width="168" height="46" rx="6" style="--t:6s;--d:' . ( -2 * $i ) . 's"/>' . meit_ri_icon( 'server', 246, 213 + 54 * $i, 24 ) . '<path class="ri-l ri-l--fein" d="M274 ' . ( 213 + 54 * $i ) . 'H366"/>';
		$out .= '<g class="ri-alt">' . meit_ri_icon( 'server', 72, $y, 46 ) . '</g>';
		$d    = 'M104 ' . $y . 'Q138 ' . $y . ' 146 280Q180 280 214 ' . ( 213 + 54 * $i );
		$pkt .= meit_ri_punkt( $d, 6, -2 * $i, 42 );
	}
	return array( 180, $out . $pkt . meit_ri_text( 304, 390, 'Eine Maschine' ) );
}

/** Backup im Betrieb: Kopie im Haus, Kopie außer Haus, Rückspielung. */
function meit_ri_backup() {
	$a   = 'M222 280Q240 196 320 190';
	$b   = 'M222 280H500';
	$c   = 'M330 372Q240 366 222 280';
	$out = meit_ri_linie( $a ) . meit_ri_linie( $b ) . meit_ri_linie( $c ) . meit_ri_punkt( $a, 5, 0, 55 ) . meit_ri_punkt( $b, 5, -2.5, 60 ) . meit_ri_punkt( $b, 5, 0, 36 ) . meit_ri_punkt( $c, 5, -1.5, 45 );
	return array( 0, $out . meit_ri_knoten( 'server', 222, 280, 'Original', 38, array( 5, -1.5 ) ) . meit_ri_knoten( 'hard-drive', 338, 188, 'Im Haus', 31, array( 5, 0 ) ) . meit_ri_knoten( 'rotate', 338, 362, 'Test', 31 ) . meit_ri_knoten( 'cloud', 520, 280, 'Außer Haus', 33, array( 5, -2.5 ) ) );
}

/** Telefonie: ein Anruf, es klingelt an drei Orten. */
function meit_ri_voip() {
	$out = '';
	for ( $i = 0; $i < 3; $i++ ) {
		$out .= '<circle class="ri-welle" cx="226" cy="280" r="40" style="--t:4.5s;--d:' . ( -1.5 * $i ) . 's;--z:' . ( 1.25 + 0.3 * $i ) . '"/>';
	}
	$out .= meit_ri_linie( 'M140 280H190' ) . meit_ri_punkt( 'M36 280H200', 4.5, 0, 30 );
	$z    = array( array( 'phone', 'Büro', 330, 186 ), array( 'home', 'Homeoffice', 384, 276 ), array( 'handy', 'Unterwegs', 326, 356 ) );
	foreach ( $z as $n ) {
		$d    = 'M226 280L' . $n[2] . ' ' . $n[3];
		$out .= meit_ri_linie( $d ) . meit_ri_punkt( $d, 4.5, -3.6, 55 );
	}
	foreach ( $z as $n ) {
		$out .= meit_ri_knoten( $n[0], $n[2], $n[3], $n[1], 27, array( 4.5, -3.6 ), 'Büro' === $n[1] ? 'r' : 'u' );
	}
	return array( 180, $out . meit_ri_knoten( 'headset', 226, 280, '', 38, null, 'u', 'ri-voll' ) . meit_ri_text( 34, 312, 'Anruf', 'start' ) );
}

/** Drucker und Plotter: Auftrag hinein, Plan heraus. */
function meit_ri_drucker() {
	$plan = '<g class="ri-blatt"><rect class="ri-k ri-k--plan" x="222" y="292" width="156" height="104" rx="3"/><path class="ri-l ri-l--fein ri-l--plan" d="M238 376V328H284V312H340V376ZM284 328V376M284 350H340M352 316V376"/></g>';
	$out  = meit_ri_linie( 'M140 256H196' ) . meit_ri_punkt( 'M36 256H200', 4.8, 0, 34 ) . meit_ri_punkt( 'M36 256H200', 4.8, -2.4, 70 )
		. '<clipPath id="ri-schlitz"><rect x="190" y="290" width="220" height="130"/></clipPath>'
		. '<rect class="ri-k ri-k--plan" x="196" y="206" width="208" height="86" rx="12"/><path class="ri-l ri-l--plan" d="M228 206V170H372V206"/><rect class="ri-feld" x="318" y="226" width="62" height="24" rx="5"/><circle class="ri-lampe" cx="224" cy="238" r="6"/><path class="ri-l ri-l--plan" d="M214 272H386"/>'
		. '<g clip-path="url(#ri-schlitz)">' . $plan . '</g>';
	return array( 188, $out . meit_ri_text( 34, 290, 'Auftrag', 'start' ) );
}

/** Hardware: das neue Gerät ist fertig eingerichtet, die Daten kommen vom alten. */
function meit_ri_hardware() {
	$out = '<rect class="ri-k" x="198" y="184" width="204" height="142" rx="10"/><path class="ri-l ri-l--stark" d="M176 344H424"/>';
	foreach ( array( 'Updates', 'Programme', 'Sicherung' ) as $i => $t ) {
		$y    = 214 + 40 * $i;
		$out .= '<circle class="ri-feld" cx="230" cy="' . $y . '" r="12"/><circle class="ri-feld ri-an-f" cx="230" cy="' . $y . '" r="12" style="--t:6s;--d:' . ( 1.2 * $i - 6 ) . 's"/>' . meit_ri_icon( 'check', 230, $y, 18 ) . meit_ri_text( 254, $y + 6, $t, 'start' );
	}
	$d = 'M106 280H198';
	return array( 180, meit_ri_linie( $d ) . $out . meit_ri_punkt( $d, 3.6, 0, 30 ) . meit_ri_punkt( $d, 3.6, -1.8, 62 ) . '<g class="ri-alt">' . meit_ri_icon( 'laptop', 72, 280, 58 ) . '</g>' . meit_ri_text( 72, 330, 'Altgerät' ) );
}

/** Risikoanalyse: die Lupe geht vier Bereiche durch. */
function meit_ri_risiko() {
	$out = '<path class="ri-l ri-l--trenn" d="M300 132V428M152 280H448"/>';
	$z   = array( array( 'cloud', 'Microsoft 365', 236, 202 ), array( 'shield', 'Firewall', 364, 202 ), array( 'mail', 'E-Mail', 364, 330 ), array( 'backup', 'Backup', 236, 330 ) );
	foreach ( $z as $i => $n ) {
		$out .= meit_ri_knoten( $n[0], $n[2], $n[3], $n[1], 31, array( 10, 2.5 * $i - 10 ) );
	}
	$lupe = '<g class="ri-lupe" style="offset-path:path(\'M236 202L364 202L364 330L236 330Z\')"><circle class="ri-glas" r="46"/><path class="ri-l ri-l--griff" d="M33 33L60 60"/></g>';
	return array( 315, $out . $lupe );
}

/** Neugründer: vier Bausteine, einer nach dem anderen. */
function meit_ri_gruender() {
	$out = '';
	foreach ( array( array( 'mail', 'E-Mail', 198, 286 ), array( 'laptop', 'Geräte', 304, 286 ), array( 'cloud', 'Cloud', 198, 180 ), array( 'shield', 'Schutz', 304, 180 ) ) as $i => $b ) {
		$st   = ' style="--t:8s;--d:' . ( 1.2 * $i - 8 ) . 's"';
		$out .= '<g class="ri-stein"' . $st . '><rect class="ri-k" x="' . $b[2] . '" y="' . $b[3] . '" width="98" height="98" rx="10"/><rect class="ri-feld ri-an-f" x="' . $b[2] . '" y="' . $b[3] . '" width="98" height="98" rx="10"' . $st . '/>' . meit_ri_icon( $b[0], $b[2] + 49, $b[3] + 40, 36 ) . meit_ri_text( $b[2] + 49, $b[3] + 82, $b[1] ) . '</g>';
	}
	return array( 270, $out );
}

/** PC-Service: die Linie am Bildschirm beruhigt sich. */
function meit_ri_pc() {
	$out  = '<rect class="ri-k" x="196" y="178" width="208" height="146" rx="10"/><path class="ri-l ri-l--stark" d="M174 344H426"/>';
	$out .= '<path class="ri-l ri-l--fein" d="M216 251H384"/><path class="ri-puls ri-puls--o" d="M216 251H232L242 214L256 290L268 226L278 251H292"/><path class="ri-puls" d="M292 251H312L322 232L334 268L344 251H384"/>';
	return array( 135, $out . meit_ri_punkt( 'M216 251H232L242 214L256 290L268 226L278 251H312L322 232L334 268L344 251H384', 4.5, 0, 97 ) . meit_ri_knoten( 'tool', 150, 430, '', 34, array( 4.5, 0 ), 'u' ) . meit_ri_linie( 'M174 406L206 374' ) );
}

/** WLAN zuhause: Mesh-Punkte füllen das ganze Haus. */
function meit_ri_wlan() {
	$out = '<clipPath id="ri-dach"><path d="M300 160L396 231V374H204V231Z"/></clipPath><g clip-path="url(#ri-dach)">';
	$z   = array( array( 300, 210 ), array( 248, 322 ), array( 352, 322 ) );
	foreach ( $z as $i => $p ) {
		for ( $k = 0; $k < 2; $k++ ) {
			$out .= '<circle class="ri-welle" cx="' . $p[0] . '" cy="' . $p[1] . '" r="26" style="--t:4s;--d:' . ( -2 * $k - 0.6 * $i ) . 's;--z:' . ( 1.6 + 0.9 * $k ) . '"/>';
		}
	}
	$out .= '</g><path class="ri-l ri-l--haus" d="M178 246L300 156L422 246M202 228V376H398V228M202 266H398M300 266V376"/><path class="ri-l ri-l--trenn" d="M300 210L248 322H352Z"/>';
	foreach ( $z as $i => $p ) {
		$out .= meit_ri_knoten( 'wifi', $p[0], $p[1], '', 26, null, 'u', 'ri-voll' );
	}
	return array( 180, $out . meit_ri_punkt( 'M36 280H198L248 322', 5, 0, 24 ) . meit_ri_punkt( 'M248 322L300 210L352 322', 5, -2.5, 60 ) );
}

/** Backup zuhause: Fotos gehen auf die Festplatte und in die Cloud. */
function meit_ri_fotos() {
	$foto = '<rect class="ri-k" x="-19" y="-15" width="38" height="30" rx="4"/><path class="ri-berg" d="M-13 9L-4 -3L3 5L8 0L14 9Z"/><circle class="ri-sonne" cx="8" cy="-6" r="3"/>';
	$a    = 'M300 316V66';
	$b    = 'M300 316Q290 226 216 222';
	$out  = meit_ri_linie( 'M300 316V92' ) . meit_ri_linie( $b );
	foreach ( array( array( $a, 0, 34 ), array( $a, -3, 72 ), array( $b, -1.5, 52 ) ) as $p ) {
		$out .= '<g class="ri-p ri-foto" style="offset-path:path(\'' . $p[0] . '\');--t:6s;--d:' . $p[1] . 's;--s:' . $p[2] . '%">' . $foto . '</g>';
	}
	return array( 270, $out . meit_ri_knoten( 'laptop', 300, 340, 'Fotos', 42, null, 'u', 'ri-voll' ) . meit_ri_knoten( 'hard-drive', 208, 226, 'Festplatte', 31, array( 6, -1.5 ) ) . meit_ri_knoten( 'cloud', 300, 60, 'Cloud', 33, array( 6, 0 ), 'r' ) );
}

/** Videoüberwachung: Blick nur auf das eigene Grundstück, Bild am Handy. */
function meit_ri_video() {
	$out = '<clipPath id="ri-grund"><circle cx="300" cy="280" r="152"/></clipPath><g clip-path="url(#ri-grund)"><g class="ri-blick"><path d="M236 206L560 252L440 470Z"/></g></g>'
		. '<path class="ri-l ri-l--haus" d="M296 318L352 270L408 318M308 310V368H396V310M342 368V338H362V368"/><path class="ri-l" d="M196 368H408"/>'
		. meit_ri_linie( 'M224 222Q190 280 108 280' ) . meit_ri_punkt( 'M224 222Q190 280 108 280', 3.6, 0, 40 ) . meit_ri_punkt( 'M224 222Q190 280 108 280', 3.6, -1.8, 80 )
		. meit_ri_knoten( 'camera', 236, 206, '', 34, null, 'u', 'ri-voll' );
	return array( 180, $out . meit_ri_knoten( 'handy', 76, 280, 'Live-Bild', 33, array( 3.6, 0 ) ) );
}

/** KI im Betrieb: freigegebene Unterlagen kommen hinein, geschützte nicht, am Ende prüft ein Mensch. */
function meit_ri_ki() {
	$a   = 'M214 198Q300 200 318 256';
	$b   = 'M330 280H500';
	$c   = 'M250 328L282 311Q286 330 268 344';
	$out = meit_ri_linie( $a ) . meit_ri_linie( $b ) . meit_ri_linie( 'M238 336L296 304', 'ri-l--trenn' ) . meit_ri_punkt( $a, 5, 0, 55 ) . meit_ri_punkt( $a, 5, -2.5, 25 ) . meit_ri_punkt( $b, 5, -1.2, 60 ) . meit_ri_punkt( $c, 5, -2, 45, 'o' );
	return array( 0, $out . meit_ri_knoten( 'file-check', 216, 200, 'Angebote', 31 ) . meit_ri_knoten( 'lock', 238, 336, 'Lohnliste', 30, null, 'u', 'ri-orange' ) . meit_ri_knoten( 'message', 326, 280, 'KI', 40, array( 5, 0 ), 'u', 'ri-voll' ) . meit_ri_knoten( 'user', 520, 280, 'Sie prüfen', 33, array( 5, -1.2 ) ) );
}

/** Alle Leistungen rund um den Betrieb. */
function meit_ri_alles() {
	$out = '<circle class="ri-l" cx="300" cy="280" r="108"/>';
	$kn  = '';
	foreach ( array( 'server', 'cloud', 'shield', 'phone', 'printer', 'network' ) as $i => $icon ) {
		$a    = deg2rad( 60 * $i - 90 );
		$x    = round( 300 + 108 * cos( $a ) );
		$y    = round( 280 + 108 * sin( $a ) );
		$d    = 'M300 280L' . $x . ' ' . $y;
		$out .= meit_ri_linie( $d ) . meit_ri_punkt( $d, 6, -$i, 58 );
		$kn  .= meit_ri_knoten( $icon, $x, $y, '', 29, array( 6, -$i ) );
	}
	return array( 180, $out . $kn . meit_ri_knoten( 'building', 300, 280, '', 40, null, 'u', 'ri-voll' ) );
}

/** Ordination: Praxisnetz und Patienten-WLAN sind getrennt. */
function meit_ri_ordination() {
	$a   = 'M140 280H176Q196 280 200 250Q204 214 236 214';
	$b   = 'M140 280H176Q196 280 200 306Q206 352 264 352';
	$c   = 'M330 352Q356 340 352 312Q362 330 388 344';
	$out = '<path class="ri-l ri-l--mauer" d="M226 292H446"/>' . meit_ri_linie( $a ) . meit_ri_linie( $b ) . meit_ri_linie( 'M250 214H360' )
		. meit_ri_punkt( str_replace( 'M140', 'M36', $a ), 5, 0, 60 ) . meit_ri_punkt( str_replace( 'M140', 'M36', $b ), 5, -2.5, 35 ) . meit_ri_punkt( 'M250 214H360', 5, -1.2, 55 ) . meit_ri_punkt( $c, 5, -1, 50, 'o' );
	return array( 180, $out . meit_ri_knoten( 'stethoscope', 258, 212, 'Praxis', 33, array( 5, 0 ) ) . meit_ri_knoten( 'server', 370, 212, 'Server', 33, array( 5, -1.2 ) ) . meit_ri_knoten( 'wifi', 296, 350, 'Patienten-WLAN', 31, array( 5, -2.5 ) ) );
}

/** Privatkunden: Hilfe für alles, was zuhause läuft. Das Haus steht frei im Ring, die Punkte enden an der Hauswand. */
function meit_ri_zuhause() {
	$weg = 'M108 280H212';
	$out = meit_ri_linie( $weg ) . meit_ri_punkt( $weg, 6, 0, 30 ) . meit_ri_punkt( $weg, 6, -3, 72 );
	$out .= '<path class="ri-l ri-l--haus" d="M192 240L300 158L408 240M216 222V376H384V222"/>';
	$z   = array( array( 'laptop', 263, 262 ), array( 'wifi', 337, 262 ), array( 'backup', 263, 331 ), array( 'camera', 337, 331 ) );
	foreach ( $z as $i => $n ) {
		$out .= meit_ri_knoten( $n[0], $n[1], $n[2], '', 28, array( 12, 3 * $i - 12 ) );
	}
	return array( 180, $out . meit_ri_knoten( 'headset', 76, 280, 'ME-IT', 33, null, 'u', 'ri-voll' ) );
}
