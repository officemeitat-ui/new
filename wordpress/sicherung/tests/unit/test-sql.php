<?php
/**
 * Tests for SQL escaping, INSERT batching, the statement reader, the dumper
 * and the importer (with an in-memory database fake).
 *
 * @package Sicherung
 */

/**
 * Reads all statements of a file.
 *
 * @param string $path  File.
 * @param int    $chunk Read chunk size.
 * @return array
 */
function sql_test_read_all( $path, $chunk = 1048576 ) {
	$r   = new Sicherung_Sql_Reader( $path, 0, $chunk );
	$out = array();
	while ( null !== ( $s = $r->next() ) ) {
		$out[] = $s;
	}
	return $out;
}

return array(
	'escape special characters'           => function () {
		T::eq( "a\\'b", Sicherung_Sql::escape( "a'b" ) );
		T::eq( 'a\\"b', Sicherung_Sql::escape( 'a"b' ) );
		T::eq( 'a\\\\b', Sicherung_Sql::escape( 'a\\b' ) );
		T::eq( 'a\\0b\\nc\\rd\\Ze', Sicherung_Sql::escape( "a\0b\nc\rd\x1ae" ) );
		T::eq( 'Grüße 😀', Sicherung_Sql::escape( 'Grüße 😀' ) );
		// Escaping is applied once per character (no double escaping).
		T::eq( "\\\\\\'", Sicherung_Sql::escape( "\\'" ) );
	},
	'quote values'                        => function () {
		T::eq( 'NULL', Sicherung_Sql::value( null ) );
		T::eq( '5', Sicherung_Sql::value( 5 ) );
		T::eq( "'5'", Sicherung_Sql::value( '5' ) );
		T::eq( '0x00275c', Sicherung_Sql::value( "\0'\\", true ) );
		T::eq( "''", Sicherung_Sql::value( '', true ) );
		T::eq( '`a``b`', Sicherung_Sql::ident( 'a`b' ) );
	},
	'like escape'                         => function () {
		T::eq( 'wp\\_%', Sicherung_Sql::like_escape( 'wp_' ) . '%' );
		T::eq( '100\\%', Sicherung_Sql::like_escape( '100%' ) );
		T::eq( 'a\\\\b', Sicherung_Sql::like_escape( 'a\\b' ) );
	},
	'column types'                        => function () {
		foreach ( array( 'longblob', 'blob', 'varbinary(16)', 'binary(4)', 'bit(1)', 'geometry' ) as $type ) {
			T::ok( Sicherung_Sql::is_binary_type( $type ), $type );
		}
		foreach ( array( 'longtext', 'varchar(191)', 'int(11)', 'datetime', 'enum(\'a\')' ) as $type ) {
			T::ok( ! Sicherung_Sql::is_binary_type( $type ), $type );
		}
		T::ok( Sicherung_Sql::is_text_type( 'longtext' ) );
		T::ok( Sicherung_Sql::is_text_type( 'varchar(255)' ) );
		T::ok( Sicherung_Sql::is_text_type( 'json' ) );
		T::ok( ! Sicherung_Sql::is_text_type( 'bigint(20) unsigned' ) );
	},
	'insert batching by rows'             => function () {
		$rows = array();
		for ( $i = 1; $i <= 450; $i++ ) {
			$rows[] = array( (string) $i, "Zeile $i 'x'", null );
		}
		$st = Sicherung_Sql::insert_batches( 'wp_t', array( 'id', 'txt', 'n' ), $rows, array( false, false, false ), 1048576, 200 );
		T::eq( 3, count( $st ) );
		T::eq( 0, strpos( $st[0], 'INSERT INTO `wp_t` (`id`,`txt`,`n`) VALUES (' ) );
		T::eq( ";\n", substr( $st[2], -2 ) );
		T::eq( 200, substr_count( $st[0], '),(' ) + 1 );
		T::eq( 50, substr_count( $st[2], '),(' ) + 1 );
		T::contains( "('1','Zeile 1 \\'x\\'',NULL)", $st[0] );
	},
	'insert batching by bytes'            => function () {
		$big  = str_repeat( 'x', 3000 );
		$rows = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$rows[] = array( (string) $i, $big );
		}
		$st = Sicherung_Sql::insert_batches( 't', array( 'id', 'v' ), $rows, array( false, false ), 7000, 1000 );
		T::eq( 5, count( $st ) );
		foreach ( $st as $s ) {
			T::ok( strlen( $s ) < 7200 );
		}
		// One row larger than the limit is a statement of its own.
		$st = Sicherung_Sql::insert_batches( 't', array( 'v' ), array( array( str_repeat( 'y', 10000 ) ), array( 'z' ) ), array( false ), 5000 );
		T::eq( 2, count( $st ) );
	},
	'keyset condition'                    => function () {
		T::eq( "`ID` > '17'", Sicherung_Sql::keyset_condition( array( 'ID' ), array( '17' ) ) );
		T::eq( "(`a`,`b`) > ('1','x')", Sicherung_Sql::keyset_condition( array( 'a', 'b' ), array( '1', 'x' ) ) );
		T::eq( '`k` > 0x01ff', Sicherung_Sql::keyset_condition( array( 'k' ), array( "\x01\xff" ), array( true ) ) );
	},
	'classify statements'                 => function () {
		T::eq( array( 'type' => 'drop', 'table' => 'wp_posts' ), Sicherung_Sql::classify( "-- Tabelle\nDROP TABLE IF EXISTS `wp_posts`" ) );
		T::eq( 'create', Sicherung_Sql::classify( "CREATE TABLE `wp_a` (\n `id` int)" )['type'] );
		T::eq( 'insert', Sicherung_Sql::classify( 'INSERT INTO `wp_a` (`id`) VALUES (1)' )['type'] );
		T::eq( 'set', Sicherung_Sql::classify( "SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO'" )['type'] );
		T::eq( 'set', Sicherung_Sql::classify( 'SET NAMES utf8mb4' )['type'] );
		T::eq( 'other', Sicherung_Sql::classify( 'DROP DATABASE wp' )['type'] );
		T::eq( 'other', Sicherung_Sql::classify( 'SET GLOBAL general_log = 1' )['type'] );
		T::eq( 'other', Sicherung_Sql::classify( "SELECT * INTO OUTFILE '/tmp/x' FROM wp_users" )['type'] );
		T::eq( 'empty', Sicherung_Sql::classify( "-- nur Kommentar\n/* block */" )['type'] );
	},
	'rename tables'                       => function () {
		$map = array(
			'wp_a' => 'sict_wp_a',
			'wp_b' => 'sict_wp_b',
		);
		T::eq( "-- x\nINSERT INTO `sict_wp_a` (`id`) VALUES ('wp_a')", Sicherung_Sql::rename_tables( "-- x\nINSERT INTO `wp_a` (`id`) VALUES ('wp_a')", $map ) );
		$create = "CREATE TABLE `wp_a` (\n `id` int,\n CONSTRAINT `fk_a_b` FOREIGN KEY (`id`) REFERENCES `wp_b` (`id`),\n CONSTRAINT `fk_other` FOREIGN KEY (`id`) REFERENCES `other` (`id`)\n)";
		$out    = Sicherung_Sql::rename_tables( $create, $map );
		T::contains( 'CREATE TABLE `sict_wp_a`', $out );
		T::contains( 'REFERENCES `sict_wp_b`', $out );
		T::contains( 'REFERENCES `other`', $out );
		T::not_contains( 'CONSTRAINT', $out );
		T::eq( 'DROP TABLE IF EXISTS `wp_c`', Sicherung_Sql::rename_tables( 'DROP TABLE IF EXISTS `wp_c`', $map ) );
	},
	'collation fallback'                  => function () {
		$sql = 'CREATE TABLE `t` (`a` text COLLATE utf8mb4_0900_ai_ci) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci';
		T::eq( 'CREATE TABLE `t` (`a` text COLLATE utf8mb4_unicode_520_ci) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci', Sicherung_Sql::collation_fallback( $sql, 1 ) );
		T::contains( 'utf8mb4_unicode_ci', Sicherung_Sql::collation_fallback( $sql, 2 ) );
		T::contains( 'CHARSET=utf8 ', Sicherung_Sql::collation_fallback( $sql, 3 ) );
		T::contains( 'utf8mb4_unicode_520_ci', Sicherung_Sql::collation_fallback( 'x utf8mb4_uca1400_ai_ci', 1 ) );
	},
	'reader splits statements correctly'  => function () {
		$dir = T::tmpdir();
		$sql = "-- Kopf; mit Semikolon\n# noch ein Kommentar; \nSET NAMES utf8mb4;\n"
			. "/* Block; Kommentar */ CREATE TABLE `a;b` (\n  `x` text COMMENT 'Spalte; mit \\'Zitat\\''\n);\n"
			. "INSERT INTO `a;b` VALUES ('1;2','It''s; ok','back\\\\slash;','\"dq;\"'),(\"x\\\"y;\",'--nicht kommentar','#auch nicht');\n"
			. "INSERT INTO `t` VALUES ('ende ohne semikolon')";
		file_put_contents( $dir . '/a.sql', $sql );
		foreach ( array( 1048576, 16, 7, 3 ) as $chunk ) {
			$st = sql_test_read_all( $dir . '/a.sql', $chunk );
			T::eq( 4, count( $st ), 'chunk ' . $chunk );
			T::eq( 'SET NAMES utf8mb4', Sicherung_Sql::strip_leading_comments( $st[0] ) );
			T::contains( "COMMENT 'Spalte; mit \\'Zitat\\''\n)", $st[1] );
			T::contains( "'#auch nicht')", $st[2] );
			T::eq( "\nINSERT INTO `t` VALUES ('ende ohne semikolon')", $st[3] );
		}
	},
	'reader resumes at offset'            => function () {
		$dir  = T::tmpdir();
		$rows = array();
		for ( $i = 0; $i < 300; $i++ ) {
			$rows[] = array( (string) $i, "Wert;$i\n'" . str_repeat( 'ä', $i % 7 ) );
		}
		$sql = implode( '', Sicherung_Sql::insert_batches( 'wp_x', array( 'id', 'v' ), $rows, array( false, false ), 2000, 50 ) );
		file_put_contents( $dir . '/b.sql', $sql );
		$all = sql_test_read_all( $dir . '/b.sql' );
		// Read one statement at a time with a new reader each time.
		$offset = 0;
		$seen   = array();
		while ( true ) {
			$r = new Sicherung_Sql_Reader( $dir . '/b.sql', $offset, 64 );
			$s = $r->next();
			if ( null === $s ) {
				break;
			}
			$seen[] = $s;
			$offset = $r->offset();
		}
		T::eq( $all, $seen );
		T::ok( count( $all ) > 5 );
	},
	'dumper writes resumable dump'        => function () {
		$dir = T::tmpdir();
		$db  = new Fake_Db();
		$db->tables['wp_options'] = array(
			'columns' => array( array( 'option_id', 'bigint(20) unsigned' ), array( 'option_name', 'varchar(191)' ), array( 'option_value', 'longtext' ) ),
			'key'     => array( 'option_id' ),
			'rows'    => array(),
		);
		for ( $i = 1; $i <= 2500; $i++ ) {
			$db->tables['wp_options']['rows'][] = array(
				'option_id'    => (string) $i,
				'option_name'  => 'opt_' . $i,
				'option_value' => serialize( array( 'i' => $i, 's' => "Grüße '$i'\n" ) ),
			);
		}
		$db->tables['wp_nopk'] = array(
			'columns' => array( array( 'a', 'varchar(10)' ), array( 'b', 'blob' ), array( 'g', 'int', 'VIRTUAL GENERATED' ) ),
			'key'     => array(),
			'rows'    => array(
				array( 'a' => 'x', 'b' => "\0\x01'", 'g' => '1' ),
				array( 'a' => null, 'b' => '', 'g' => '2' ),
			),
		);
		$tables = Sicherung_Db_Tools::list_tables( $db, 'wp_' );
		T::eq( 2, count( $tables ) );
		$st     = Sicherung_Dumper::initial_state( $tables );
		$st['batch'] = 100;
		$dumper = new Sicherung_Dumper( $db, $dir . '/d.sql' );
		$steps  = 0;
		while ( ! $dumper->run( $st, new Sicherung_Budget( 0 ) ) ) {
			$steps++;
			if ( 3 === $steps ) {
				// Simulate an interrupted step: garbage after the saved size.
				file_put_contents( $dir . '/d.sql', "INSERT INTO `kaputt` VALUES (1);\n", FILE_APPEND );
			}
			T::ok( $steps < 1000, 'zu viele Schritte' );
		}
		T::ok( $steps > 3, 'mehrere Schritte' );
		T::eq( 2502, $st['rows_done'] );
		T::ok( Sicherung_Importer::is_complete_dump( $dir . '/d.sql' ) );
		$content = file_get_contents( $dir . '/d.sql' );
		T::not_contains( 'kaputt', $content );
		T::contains( "DROP TABLE IF EXISTS `wp_options`;\nCREATE TABLE `wp_options`", $content );
		T::contains( "INSERT INTO `wp_nopk` (`a`,`b`) VALUES ('x',0x000127),(NULL,'');", $content );
		$statements = sql_test_read_all( $dir . '/d.sql' );
		$inserts    = 0;
		$ids        = array();
		foreach ( $statements as $s ) {
			if ( 'insert' === Sicherung_Sql::classify( $s )['type'] && false !== strpos( $s, '`wp_options`' ) ) {
				$inserts++;
				preg_match_all( "/\\('(\\d+)','opt_/", $s, $m );
				$ids = array_merge( $ids, $m[1] );
			}
		}
		T::eq( range( 1, 2500 ), array_map( 'intval', $ids ), 'alle Zeilen genau einmal' );
	},
	'importer allow list and table map'   => function () {
		$dir = T::tmpdir();
		$sql = "SET NAMES utf8mb4;\nDROP TABLE IF EXISTS `wp_a`;\nCREATE TABLE `wp_a` (`id` int) ENGINE=InnoDB COLLATE=utf8mb4_0900_ai_ci;\nINSERT INTO `wp_a` (`id`) VALUES (1);\n" . Sicherung_Dumper::COMPLETE_MARKER . "\n";
		file_put_contents( $dir . '/ok.sql', $sql );
		$db              = new Fake_Db();
		$db->fail['0900'] = array( 1273, "Unknown collation: 'utf8mb4_0900_ai_ci'" );
		$imp             = new Sicherung_Importer( $db, $dir . '/ok.sql', array( 'prefix' => 'wp_', 'map' => array( 'wp_a' => 'sict_wp_a' ) ) );
		$st              = Sicherung_Importer::initial_state( $dir . '/ok.sql' );
		T::ok( $imp->run( $st, new Sicherung_Budget( 10 ) ) );
		$all = implode( "\n", $db->executed );
		T::contains( 'DROP TABLE IF EXISTS `sict_wp_a`', $all );
		T::contains( 'utf8mb4_unicode_520_ci', $all );
		T::contains( 'INSERT INTO `sict_wp_a`', $all );
		T::eq( array( 'wp_a' ), $st['tables'] );

		// Statements that the dumper never writes are refused.
		foreach ( array( 'DROP DATABASE wp', 'INSERT INTO `other_t` VALUES (1)', "SELECT 1 INTO OUTFILE '/tmp/x'", 'GRANT ALL ON *.* TO x' ) as $bad ) {
			file_put_contents( $dir . '/bad.sql', $bad . ";\n" . Sicherung_Dumper::COMPLETE_MARKER . "\n" );
			$db  = new Fake_Db();
			$imp = new Sicherung_Importer( $db, $dir . '/bad.sql', array( 'prefix' => 'wp_' ) );
			$st  = Sicherung_Importer::initial_state( $dir . '/bad.sql' );
			T::throws(
				function () use ( $imp, &$st ) {
					$imp->run( $st, new Sicherung_Budget( 10 ) );
				},
				$bad
			);
			foreach ( $db->executed as $e ) {
				T::ok( 0 === strpos( $e, 'SET ' ), 'nur Sitzungsbefehle ausgeführt: ' . $e );
			}
		}
		// Incomplete dumps are refused before anything is executed.
		file_put_contents( $dir . '/part.sql', "INSERT INTO `wp_a` (`id`) VALUES (1);\n" );
		$imp = new Sicherung_Importer( new Fake_Db(), $dir . '/part.sql', array( 'prefix' => 'wp_' ) );
		$st  = Sicherung_Importer::initial_state( $dir . '/part.sql' );
		T::throws(
			function () use ( $imp, &$st ) {
				$imp->run( $st, new Sicherung_Budget( 10 ) );
			}
		);
	},
	'importer recovering uses IGNORE'     => function () {
		$dir = T::tmpdir();
		file_put_contents( $dir . '/r.sql', "INSERT INTO `wp_a` (`id`) VALUES (1);\n" . Sicherung_Dumper::COMPLETE_MARKER . "\n" );
		$db  = new Fake_Db();
		$imp = new Sicherung_Importer( $db, $dir . '/r.sql', array( 'prefix' => 'wp_' ) );
		$st  = Sicherung_Importer::initial_state( $dir . '/r.sql' );
		$st['recovering'] = true;
		$imp->run( $st, new Sicherung_Budget( 10 ) );
		T::contains( 'INSERT IGNORE INTO `wp_a`', implode( "\n", $db->executed ) );
	},
	'db replacer updates changed rows'    => function () {
		$db = new Fake_Db();
		$db->tables['wp_options'] = array(
			'columns' => array( array( 'option_id', 'bigint(20)' ), array( 'option_value', 'longtext' ) ),
			'key'     => array( 'option_id' ),
			'rows'    => array(
				array( 'option_id' => '1', 'option_value' => 'https://alt.at' ),
				array( 'option_id' => '2', 'option_value' => serialize( array( 'u' => 'https://alt.at/x' ) ) ),
				array( 'option_id' => '3', 'option_value' => 'nichts' ),
			),
		);
		$sr  = new Sicherung_Search_Replace( Sicherung_Search_Replace::build_pairs( array( array( 'https://alt.at', 'https://neu.at' ) ) ) );
		$rep = new Sicherung_Db_Replacer( $db, $sr );
		$st  = Sicherung_Db_Replacer::initial_state( array( 'wp_options' ) );
		T::ok( $rep->run( $st, new Sicherung_Budget( 10 ) ) );
		$updates = array_values(
			array_filter(
				$db->executed,
				function ( $s ) {
					return 0 === strpos( $s, 'UPDATE' );
				}
			)
		);
		T::eq( 2, count( $updates ) );
		T::eq( "UPDATE `wp_options` SET `option_value` = 'https://neu.at' WHERE `option_id` = '1'", $updates[0] );
		T::contains( 's:16:\\"https://neu.at/x\\"', $updates[1] );
	},
	'db host parsing'                     => function () {
		T::eq( array( 'localhost', null, null ), Sicherung_Db_Mysqli::parse_host( 'localhost' ) );
		T::eq( array( 'db.example.at', 3307, null ), Sicherung_Db_Mysqli::parse_host( 'db.example.at:3307' ) );
		T::eq( array( 'localhost', null, '/tmp/mysql.sock' ), Sicherung_Db_Mysqli::parse_host( 'localhost:/tmp/mysql.sock' ) );
		T::eq( array( '::1', 3306, null ), Sicherung_Db_Mysqli::parse_host( '[::1]:3306' ) );
		T::eq( array( 'localhost', null, '/var/run/mysqld.sock' ), Sicherung_Db_Mysqli::parse_host( '/var/run/mysqld.sock' ) );
	},
);
