<?php
/**
 * Tests for state files, budget, utilities and the schedule calculation.
 *
 * @package Sicherung
 */

return array(
	'state store round trip'              => function () {
		$dir   = T::tmpdir();
		$store = new Sicherung_State_Store( $dir . '/job.json' );
		T::eq( null, $store->load() );
		$state = array(
			'a'    => 1,
			'text' => 'Grüße / "zitat"',
			'list' => array( 1, 2, 3 ),
		);
		T::ok( $store->save( $state ) );
		T::eq( $state, $store->load() );
		T::eq( array( 'job.json' ), array_map( 'basename', glob( $dir . '/*' ) ), 'keine Temp-Dateien' );
		$store->delete();
		T::eq( null, $store->load() );
	},
	'guarded state file'                  => function () {
		$dir   = T::tmpdir();
		$store = new Sicherung_State_Store( $dir . '/s.php', true );
		$store->save( array( 'pw' => 'geheim' ) );
		$raw = file_get_contents( $dir . '/s.php' );
		T::eq( 0, strpos( $raw, "<?php exit; ?>\n" ) );
		T::eq( array( 'pw' => 'geheim' ), $store->load() );
		// Executing the file prints nothing.
		$out = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $dir . '/s.php' ) );
		T::eq( '', (string) $out );
	},
	'exclusive lock'                      => function () {
		$dir = T::tmpdir();
		$a   = new Sicherung_State_Store( $dir . '/job.json' );
		$b   = new Sicherung_State_Store( $dir . '/job.json' );
		T::ok( $a->lock() );
		T::ok( ! $b->lock(), 'zweiter Zugriff gesperrt' );
		$a->unlock();
		T::ok( $b->lock() );
		$b->unlock();
	},
	'corrupt state file'                  => function () {
		$dir = T::tmpdir();
		file_put_contents( $dir . '/job.json', '{kaputt' );
		$store = new Sicherung_State_Store( $dir . '/job.json' );
		T::eq( null, $store->load() );
	},
	'budget'                              => function () {
		T::eq( 268435456, Sicherung_Budget::parse_size( '256M' ) );
		T::eq( 1073741824, Sicherung_Budget::parse_size( '1G' ) );
		T::eq( 0, Sicherung_Budget::parse_size( '-1' ) );
		$b = new Sicherung_Budget( 0 );
		T::ok( $b->exceeded() );
		$b = new Sicherung_Budget( 5 );
		T::ok( ! $b->exceeded() );
		T::ok( $b->remaining() > 4 );
	},
	'step seconds from time limit'        => function () {
		T::eq( 10.0, Sicherung_Util::step_seconds( 10 ) );
		T::eq( 2.0, Sicherung_Util::step_seconds( 1 ) );
		$old = ini_get( 'max_execution_time' );
		ini_set( 'max_execution_time', '30' );
		T::eq( 12.0, Sicherung_Util::step_seconds( 0 ) );
		ini_set( 'max_execution_time', '0' );
		T::eq( 20.0, Sicherung_Util::step_seconds( 0 ) );
		ini_set( 'max_execution_time', $old );
	},
	'safe relative paths'                 => function () {
		T::ok( Sicherung_Util::is_safe_relative_path( 'wp-content/uploads/a.jpg' ) );
		T::ok( Sicherung_Util::is_safe_relative_path( 'a..b/c' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( '../a' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( 'a/../../b' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( '/etc/passwd' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( 'C:/x' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( 'a\\..\\..\\b' ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( "a\0b" ) );
		T::ok( ! Sicherung_Util::is_safe_relative_path( '' ) );
	},
	'access key'                          => function () {
		$key = Sicherung_Util::access_key();
		T::ok( (bool) preg_match( '/^[A-Z2-9]{4}(-[A-Z2-9]{4}){4}$/', $key ), $key );
		T::eq( Sicherung_Util::key_hash( $key, 'salz' ), Sicherung_Util::key_hash( strtolower( str_replace( '-', ' ', $key ) ), 'salz' ) );
		T::ok( Sicherung_Util::key_hash( $key, 'salz' ) !== Sicherung_Util::key_hash( $key, 'anders' ) );
		T::ok( Sicherung_Util::access_key() !== $key );
	},
	'format bytes'                        => function () {
		T::eq( '512 B', Sicherung_Util::format_bytes( 512 ) );
		T::eq( '1,5 KB', Sicherung_Util::format_bytes( 1536 ) );
		T::eq( '2,0 GB', Sicherung_Util::format_bytes( 2147483648 ) );
	},
	'next run daily and weekly'           => function () {
		$tz = new DateTimeZone( 'Europe/Vienna' );
		// 2024-03-30 12:00 Vienna (Saturday, day before DST starts).
		$now  = ( new DateTime( '2024-03-30 12:00:00', $tz ) )->getTimestamp();
		$next = Sicherung_Util::next_run( $now, $tz, 'daily', '03:00' );
		T::eq( '2024-03-31 03:00', ( new DateTime( '@' . $next ) )->setTimezone( $tz )->format( 'Y-m-d H:i' ) );
		$next = Sicherung_Util::next_run( $now, $tz, 'daily', '13:30' );
		T::eq( '2024-03-30 13:30', ( new DateTime( '@' . $next ) )->setTimezone( $tz )->format( 'Y-m-d H:i' ) );
		// Weekly on Monday.
		$next = Sicherung_Util::next_run( $now, $tz, 'weekly', '02:15', 1 );
		T::eq( '2024-04-01 02:15 Mon', ( new DateTime( '@' . $next ) )->setTimezone( $tz )->format( 'Y-m-d H:i D' ) );
		// Weekly on the same day but time already passed: next week.
		$next = Sicherung_Util::next_run( $now, $tz, 'weekly', '08:00', 6 );
		T::eq( '2024-04-06 08:00', ( new DateTime( '@' . $next ) )->setTimezone( $tz )->format( 'Y-m-d H:i' ) );
		// Weekly same day, later time: today.
		$next = Sicherung_Util::next_run( $now, $tz, 'weekly', '18:00', 6 );
		T::eq( '2024-03-30 18:00', ( new DateTime( '@' . $next ) )->setTimezone( $tz )->format( 'Y-m-d H:i' ) );
		T::ok( $next > $now );
	},
);
