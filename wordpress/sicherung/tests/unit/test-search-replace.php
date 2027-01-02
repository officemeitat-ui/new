<?php
/**
 * Tests for the serialisation-safe search and replace.
 *
 * @package Sicherung
 */

/**
 * Class used to check that objects are never instantiated.
 */
class Sicherung_Test_Wakeup {
	public static $woken = false;
	public $url          = '';
	protected $inner     = '';
	private $secret      = '';
	public function __construct( $url = '' ) {
		$this->url    = $url;
		$this->inner  = $url . '/innen';
		$this->secret = 'x' . $url;
	}
	public function __wakeup() {
		self::$woken = true;
	}
	public function __destruct() {
		if ( self::$woken ) {
			self::$woken = true;
		}
	}
}

/**
 * Standard replacer old -> new.
 *
 * @return Sicherung_Search_Replace
 */
function sr_test_replacer() {
	return new Sicherung_Search_Replace(
		Sicherung_Search_Replace::build_pairs(
			array( array( 'https://alt.example.at', 'https://neu.example.at/seite' ) ),
			array( array( '/home/alt/public_html', '/var/www/neu' ) )
		)
	);
}

return array(
	'plain string'                           => function () {
		$sr = sr_test_replacer();
		T::eq( 'Besuch https://neu.example.at/seite/kontakt', $sr->replace( 'Besuch https://alt.example.at/kontakt' ) );
		T::eq( 'kein Treffer', $sr->replace( 'kein Treffer' ) );
		T::eq( null, $sr->replace( null ) );
		T::eq( 42, $sr->replace( 42 ) );
	},
	'no double replacement'                  => function () {
		// The new URL contains the old one: a single pass must not replace twice.
		$sr = new Sicherung_Search_Replace( Sicherung_Search_Replace::build_pairs( array( array( 'https://a.at', 'https://a.at/neu' ) ) ) );
		T::eq( 'https://a.at/neu/x und //a.at/neu/y', $sr->replace( 'https://a.at/x und //a.at/y' ) );
		$ser = serialize( array( 'u' => 'https://a.at/bild.jpg' ) );
		T::eq( array( 'u' => 'https://a.at/neu/bild.jpg' ), unserialize( $sr->replace( $ser ) ) );
	},
	'other scheme and protocol relative'     => function () {
		$sr = sr_test_replacer();
		T::eq( 'https://neu.example.at/seite/a', $sr->replace( 'http://alt.example.at/a' ) );
		T::eq( '<img src="//neu.example.at/seite/b.png">', $sr->replace( '<img src="//alt.example.at/b.png">' ) );
	},
	'serialized string length'               => function () {
		$sr  = sr_test_replacer();
		$in  = serialize( 'https://alt.example.at/wp-content/uploads/x.jpg' );
		$out = $sr->replace( $in );
		T::eq( serialize( 'https://neu.example.at/seite/wp-content/uploads/x.jpg' ), $out );
		T::ok( false !== unserialize( $out ) );
	},
	'nested arrays, keys unchanged'          => function () {
		$sr   = sr_test_replacer();
		$data = array(
			'https://alt.example.at' => 'schlüssel bleibt',
			'liste'                  => array( 1, 2.5, true, null, 'https://alt.example.at/a', array( 'tief' => array( 'https://alt.example.at/b' ) ) ),
			7                        => 'sieben',
		);
		$out  = unserialize( $sr->replace( serialize( $data ) ) );
		T::eq( 'schlüssel bleibt', $out['https://alt.example.at'] );
		T::eq( 'https://neu.example.at/seite/a', $out['liste'][4] );
		T::eq( 'https://neu.example.at/seite/b', $out['liste'][5]['tief'][0] );
		T::eq( 2.5, $out['liste'][1] );
		T::eq( true, $out['liste'][2] );
		T::eq( null, $out['liste'][3] );
		T::eq( 'sieben', $out[7] );
	},
	'objects with private and protected'     => function () {
		Sicherung_Test_Wakeup::$woken = false;
		$sr  = sr_test_replacer();
		$obj = new Sicherung_Test_Wakeup( 'https://alt.example.at' );
		$std = new stdClass();
		$std->home = 'https://alt.example.at/home';
		$std->obj  = $obj;
		$in  = serialize( array( 'o' => $std ) );
		$out = $sr->replace( $in );
		T::eq( false, Sicherung_Test_Wakeup::$woken, 'Objekt darf nicht erzeugt werden' );
		T::contains( 'https://neu.example.at/seite/innen', $out );
		T::not_contains( 'alt.example.at', $out );
		// Check with real classes in this trusted test only.
		$back = unserialize( $out );
		T::eq( 'https://neu.example.at/seite/home', $back['o']->home );
		T::eq( 'https://neu.example.at/seite', $back['o']->obj->url );
		$arr = (array) $back['o']->obj;
		T::eq( 'https://neu.example.at/seite/innen', $arr[ "\0*\0inner" ] );
		T::eq( 'xhttps://neu.example.at/seite', $arr[ "\0Sicherung_Test_Wakeup\0secret" ] );
		Sicherung_Test_Wakeup::$woken = false;
	},
	'double serialized'                      => function () {
		$sr    = sr_test_replacer();
		$inner = serialize( array( 'url' => 'https://alt.example.at/x' ) );
		$outer = serialize( array( 'widget' => $inner, 'n' => 3 ) );
		$out   = unserialize( $sr->replace( $outer ) );
		T::eq( array( 'url' => 'https://neu.example.at/seite/x' ), unserialize( $out['widget'] ) );
		T::eq( 3, $out['n'] );
	},
	'json with escaped slashes'              => function () {
		$sr   = sr_test_replacer();
		$json = json_encode( array( 'bild' => 'https://alt.example.at/a.jpg', 'pfad' => '/home/alt/public_html/wp-content' ) );
		T::contains( 'https:\/\/alt.example.at', $json );
		$out = $sr->replace( $json );
		T::eq( array( 'bild' => 'https://neu.example.at/seite/a.jpg', 'pfad' => '/var/www/neu/wp-content' ), json_decode( $out, true ) );
		// JSON formatting stays the same apart from the replaced values.
		T::eq( json_encode( array( 'bild' => 'https://neu.example.at/seite/a.jpg', 'pfad' => '/var/www/neu/wp-content' ) ), $out );
	},
	'json inside serialized'                 => function () {
		$sr  = sr_test_replacer();
		$in  = serialize( array( 'cfg' => json_encode( array( 'u' => 'https://alt.example.at/' ) ) ) );
		$out = unserialize( $sr->replace( $in ) );
		T::eq( array( 'u' => 'https://neu.example.at/seite/' ), json_decode( $out['cfg'], true ) );
	},
	'multibyte lengths'                      => function () {
		$sr   = sr_test_replacer();
		$text = 'Grüß Gott 😀 – Jänner: https://alt.example.at/über-uns ÄÖÜ';
		$out  = $sr->replace( serialize( array( 't' => $text ) ) );
		$back = unserialize( $out );
		T::eq( 'Grüß Gott 😀 – Jänner: https://neu.example.at/seite/über-uns ÄÖÜ', $back['t'] );
		T::contains( 's:' . strlen( $back['t'] ) . ':"', $out );
	},
	'url encoded variant'                    => function () {
		$sr = sr_test_replacer();
		T::eq( 'share?u=' . rawurlencode( 'https://neu.example.at/seite' ) . '%2Fx', $sr->replace( 'share?u=' . rawurlencode( 'https://alt.example.at' ) . '%2Fx' ) );
	},
	'paths'                                  => function () {
		$sr = sr_test_replacer();
		T::eq( '/var/www/neu/wp-content/uploads', $sr->replace( '/home/alt/public_html/wp-content/uploads' ) );
		T::eq( serialize( array( 'p' => '/var/www/neu/x' ) ), $sr->replace( serialize( array( 'p' => '/home/alt/public_html/x' ) ) ) );
	},
	'broken serialized data is kept'         => function () {
		$sr     = sr_test_replacer();
		$broken = 'a:1:{s:3:"url";s:10:"https://alt.example.at/x";}';
		T::eq( $broken, $sr->replace( $broken ) );
		T::eq( 1, $sr->skipped_serialized );
	},
	'references, enums and custom payloads'  => function () {
		$sr = sr_test_replacer();
		$a  = array( 'x' => 'https://alt.example.at' );
		$a['y'] = &$a['x'];
		$in  = serialize( $a );
		T::contains( 'R:', $in );
		$out = unserialize( $sr->replace( $in ) );
		T::eq( 'https://neu.example.at/seite', $out['x'] );
		// C: payloads are copied unchanged, the rest is rewritten.
		$custom = 'a:2:{s:1:"c";C:11:"ArrayObject":21:{x:i:0;a:0:{};m:a:0:{}}s:1:"u";s:22:"https://alt.example.at";}';
		T::eq( 'a:2:{s:1:"c";C:11:"ArrayObject":21:{x:i:0;a:0:{};m:a:0:{}}s:1:"u";s:28:"https://neu.example.at/seite";}', $sr->replace( $custom ) );
		// Enums cannot be checked without their class: the value stays unchanged.
		$enum   = 'a:2:{s:1:"e";E:10:"Farbe:Blau";s:1:"u";s:22:"https://alt.example.at";}';
		$before = $sr->skipped_serialized;
		T::eq( $enum, $sr->replace( $enum ) );
		T::eq( $before + 1, $sr->skipped_serialized );
	},
	'looks_serialized'                       => function () {
		T::ok( Sicherung_Search_Replace::looks_serialized( 'a:0:{}' ) );
		T::ok( Sicherung_Search_Replace::looks_serialized( 's:1:"a";' ) );
		T::ok( Sicherung_Search_Replace::looks_serialized( 'O:8:"stdClass":0:{}' ) );
		T::ok( Sicherung_Search_Replace::looks_serialized( 'N;' ) );
		T::ok( Sicherung_Search_Replace::looks_serialized( 'i:5;' ) );
		T::ok( ! Sicherung_Search_Replace::looks_serialized( 'a: b' ) );
		T::ok( ! Sicherung_Search_Replace::looks_serialized( 'https://x' ) );
		T::ok( ! Sicherung_Search_Replace::looks_serialized( 's:3:"abc"' ) );
	},
	'unchanged value is identical'           => function () {
		$sr  = sr_test_replacer();
		$ser = serialize( array( 'a' => 'b', 'c' => array( 1, 2 ) ) );
		T::eq( $ser, $sr->replace( $ser ) );
		T::eq( 0, $sr->skipped_serialized );
	},
	'empty pairs'                            => function () {
		$sr = new Sicherung_Search_Replace( Sicherung_Search_Replace::build_pairs( array( array( 'https://a.at', 'https://a.at/' ) ) ) );
		T::ok( $sr->is_empty() );
		T::eq( 'https://a.at/x', $sr->replace( 'https://a.at/x' ) );
	},
	'siteurl in subfolder'                   => function () {
		$pairs = Sicherung_Search_Replace::build_pairs( array( array( 'https://alt.at', 'https://neu.at' ) ) );
		$sr    = new Sicherung_Search_Replace( $pairs );
		T::eq( 'https://neu.at/wp', $sr->replace( 'https://alt.at/wp' ) );
	},
);
