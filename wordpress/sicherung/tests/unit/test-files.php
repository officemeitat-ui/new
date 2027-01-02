<?php
/**
 * Tests for exclusions, scanner, archiver, extractor, storage and the
 * file part of the backup engine.
 *
 * @package Sicherung
 */

/**
 * Builds a small fake WordPress tree.
 *
 * @param string $root Root.
 * @return void
 */
function files_test_tree( $root ) {
	T::put( $root . '/index.php', '<?php // index' );
	T::put( $root . '/wp-settings.php', '<?php // settings' );
	T::put( $root . '/wp-config.php', "<?php\ndefine( 'DB_NAME', 'alt' );\n" );
	T::put( $root . '/.htaccess', "# BEGIN WordPress\nRewriteBase /\n# END WordPress\n" );
	T::put( $root . '/wp-content/plugins/demo/demo.php', '<?php // demo' );
	T::put( $root . '/wp-content/uploads/2024/01/bild.jpg', random_bytes( 5000 ) );
	T::put( $root . '/wp-content/uploads/2024/01/Grüße.txt', 'Umlaute im Namen' );
	T::put( $root . '/wp-content/uploads/gross.bin', random_bytes( 3 * 1048576 + 17 ) );
	T::put( $root . '/wp-content/cache/page.html', 'cache' );
	T::put( $root . '/wp-content/sicherung-abc123def456/alt.zip', 'alte sicherung' );
	T::put( $root . '/wp-content/updraft/backup.zip', 'fremd' );
	T::put( $root . '/wp-content/debug.log', 'log' );
	T::put( $root . '/andere-seite/wp-config.php', '<?php // andere Installation' );
	T::put( $root . '/andere-seite/index.php', '<?php' );
	mkdir( $root . '/wp-content/leer', 0777, true );
	T::put( $root . '/wp-content/themes/t/.git/HEAD', 'ref' );
	T::put( $root . '/wp-content/themes/t/style.css', '/* theme */' );
}

/**
 * Lines of a list file.
 *
 * @param string $path File.
 * @return array
 */
function files_test_lines( $path ) {
	$lines = array_filter( explode( "\n", (string) file_get_contents( $path ) ), 'strlen' );
	sort( $lines );
	return array_values( $lines );
}

return array(
	'exclusion rules'                     => function () {
		$ex = new Sicherung_Exclusions( array_merge( Sicherung_Exclusions::defaults(), array( '*.log', 'wp-content/uploads/*.zip', 'wp-content/**/node_modules/', '/wp-content/privat' ) ) );
		T::ok( $ex->is_excluded( 'wp-content/sicherung-abc123', true ) );
		T::ok( ! $ex->is_excluded( 'wp-content/sicherung-abc123', false ), 'Regel mit / am Ende gilt nur für Ordner' );
		T::ok( $ex->is_excluded( 'wp-content/cache', true ) );
		T::ok( ! $ex->is_excluded( 'wp-content/cache-nicht', true ) );
		T::ok( ! $ex->is_excluded( 'wp-content/plugins/x/cache', true ), 'verankert am Anfang' );
		T::ok( $ex->is_excluded( 'wp-content/updraft', true ) );
		T::ok( $ex->is_excluded( 'wp-content/debug.log', false ) );
		T::ok( $ex->is_excluded( 'a/b/c/fehler.log', false ) );
		T::ok( $ex->is_excluded( 'wp-content/uploads/archiv.zip', false ) );
		T::ok( ! $ex->is_excluded( 'wp-content/uploads/2024/archiv.zip', false ), '* bleibt in einer Ebene' );
		T::ok( $ex->is_excluded( 'wp-content/themes/t/node_modules', true ) );
		T::ok( $ex->is_excluded( 'wp-content/node_modules', true ), '**/ auch ohne Zwischenordner' );
		T::ok( $ex->is_excluded( 'wp-content/privat', true ) );
		T::ok( $ex->is_excluded( 'wp-content/themes/t/.git', true ) );
		T::ok( $ex->is_excluded( 'sicherung-installer.lock', false ) );
		T::ok( ! $ex->is_excluded( 'wp-content/uploads/bild.jpg', false ) );
		T::ok( ! $ex->is_excluded( '', true ) );
		T::ok( $ex->is_excluded_deep( 'wp-content/cache/a/b.html', false ) );
		T::ok( ! $ex->is_excluded_deep( 'wp-content/plugins/a.php', false ) );
	},
	'exclusion text parsing'              => function () {
		$lines = Sicherung_Exclusions::parse_lines( "# Kommentar\n wp-content/videos \r\n\n..\\geheim\nwp-content\\alt\n*.tmp\nwp-content/videos" );
		T::eq( array( 'wp-content/videos', 'wp-content/alt', '*.tmp' ), $lines );
	},
	'scanner with exclusions and resume'  => function () {
		$dir  = T::tmpdir();
		$root = $dir . '/site';
		files_test_tree( $root );
		$scanner = new Sicherung_Scanner(
			$root,
			new Sicherung_Exclusions( array_merge( Sicherung_Exclusions::defaults(), array( '*.log' ) ) ),
			$dir . '/list.txt',
			array( 'max_file_size' => 2 * 1048576 )
		);
		$st    = Sicherung_Scanner::initial_state();
		$steps = 0;
		while ( ! $scanner->run( $st, new Sicherung_Budget( 0 ) ) ) {
			$steps++;
		}
		T::ok( $steps > 2, 'mehrere Schritte' );
		$lines = files_test_lines( $dir . '/list.txt' );
		T::eq(
			array(
				'.htaccess',
				'index.php',
				'wp-config.php',
				'wp-content/leer/',
				'wp-content/plugins/demo/demo.php',
				'wp-content/themes/t/style.css',
				'wp-content/uploads/2024/01/Grüße.txt',
				'wp-content/uploads/2024/01/bild.jpg',
				'wp-settings.php',
			),
			$lines
		);
		$skipped = implode( ' | ', $st['skipped'] );
		T::contains( 'andere-seite/ (eigene WordPress-Installation)', $skipped );
		T::contains( 'gross.bin (zu groß)', $skipped );
	},
	'scanner skip_paths'                  => function () {
		$dir  = T::tmpdir();
		$root = $dir . '/site';
		files_test_tree( $root );
		T::put( $root . '/content/speicher/x.zip', 'x' );
		$scanner = new Sicherung_Scanner( $root, new Sicherung_Exclusions( array() ), $dir . '/l.txt', array( 'skip_paths' => array( $root . '/content/speicher' ), 'skip_nested_wp' => false ) );
		$st      = Sicherung_Scanner::initial_state();
		$scanner->run( $st, new Sicherung_Budget( 30 ) );
		$lines = files_test_lines( $dir . '/l.txt' );
		T::ok( ! in_array( 'content/speicher/x.zip', $lines, true ) );
		T::ok( in_array( 'andere-seite/index.php', $lines, true ), 'ohne skip_nested_wp enthalten' );
		T::ok( in_array( 'wp-content/cache/page.html', $lines, true ) );
	},
	'archiver in steps and extractor'     => function () {
		$dir  = T::tmpdir();
		$root = $dir . '/site';
		files_test_tree( $root );
		for ( $i = 0; $i < 60; $i++ ) {
			T::put( $root . '/wp-content/uploads/many/f' . $i . '.txt', str_repeat( "Zeile $i\n", 50 ) );
		}
		// Large compressible and large stored files (processed in pieces).
		$text = '';
		for ( $i = 0; $i < 200000; $i++ ) {
			$text .= "INSERT INTO `wp_posts` VALUES ($i,'Grüße " . md5( (string) $i ) . "');\n";
		}
		T::put( $root . '/wp-content/gross.sql', $text );
		T::put( $root . '/wp-content/uploads/film.mp4', random_bytes( 9 * 1048576 + 5 ) );
		T::put( $root . '/wp-content/uploads/leer.txt', '' );
		$scanner = new Sicherung_Scanner( $root, new Sicherung_Exclusions( Sicherung_Exclusions::defaults() ), $dir . '/list.txt' );
		$sst     = Sicherung_Scanner::initial_state();
		$scanner->run( $sst, new Sicherung_Budget( 30 ) );
		$st   = Sicherung_Archiver::initial_state( $sst['files'], $sst['bytes'] );
		$arch = new Sicherung_Archiver( $dir . '/a.zip', $root, $dir . '/list.txt' );
		$arch->add_string( $st, '{"id":"x"}', 'sicherung-data/manifest.json' );
		$arch->close();
		$steps = 0;
		$saved = null;
		while ( true ) {
			// New object per step, state through JSON like between requests.
			$st   = json_decode( json_encode( $st ), true );
			$arch = new Sicherung_Archiver( $dir . '/a.zip', $root, $dir . '/list.txt' );
			if ( 5 === $steps ) {
				$saved = $st;
			}
			if ( 8 === $steps && null !== $saved ) {
				// Simulated crash: steps 5..7 are lost, the archive is longer.
				$st = $saved;
			}
			$done = $arch->run( $st, new Sicherung_Budget( 0 ) );
			$arch->close();
			$steps++;
			T::ok( $steps < 2000 );
			if ( $done ) {
				break;
			}
		}
		T::ok( $steps > 20, 'viele Schritte: ' . $steps );
		$arch = new Sicherung_Archiver( $dir . '/a.zip', $root, $dir . '/list.txt' );
		$arch->finish( $st );
		T::ok( ! file_exists( $dir . '/a.zip.cd' ) );
		T::eq( $sst['files'], $st['files'] );
		T::eq( filesize( $dir . '/a.zip' ), $st['zip_size'] );
		$zip = new ZipArchive();
		T::eq( true, $zip->open( $dir . '/a.zip', ZipArchive::CHECKCONS ) );
		T::eq( $sst['files'] + 2, $zip->numFiles, 'Dateien + Manifest + leerer Ordner' );
		T::eq( $st['entries'], $zip->numFiles );
		$stat = $zip->statName( 'wp-content/uploads/2024/01/bild.jpg' );
		T::eq( ZipArchive::CM_STORE, $stat['comp_method'], 'JPG ungepackt' );
		$stat = $zip->statName( 'wp-content/gross.sql' );
		T::eq( ZipArchive::CM_DEFLATE, $stat['comp_method'] );
		T::ok( $stat['comp_size'] < $stat['size'] / 2, 'SQL gut komprimiert' );
		T::eq( crc32( $text ), $stat['crc'] );
		T::eq( $text, $zip->getFromName( 'wp-content/gross.sql' ) );
		T::eq( md5_file( $root . '/wp-content/uploads/film.mp4' ), md5( $zip->getFromName( 'wp-content/uploads/film.mp4' ) ) );
		T::eq( '', $zip->getFromName( 'wp-content/uploads/leer.txt' ) );
		T::eq( '{"id":"x"}', $zip->getFromName( 'sicherung-data/manifest.json' ) );
		$zip->close();
		// Independent check with Python's zipfile (CRC of every entry).
		$py = trim( (string) shell_exec( 'command -v python3' ) );
		if ( '' !== $py ) {
			$out = shell_exec( escapeshellarg( $py ) . ' -I -c ' . escapeshellarg( 'import sys,zipfile; z=zipfile.ZipFile(sys.argv[1]); print(z.testzip() or "OK", len(z.namelist()))' ) . ' ' . escapeshellarg( $dir . '/a.zip' ) . ' 2>&1' );
			T::eq( 'OK ' . ( $sst['files'] + 2 ), trim( (string) $out ), 'Python zipfile' );
		}
		$uz = trim( (string) shell_exec( 'command -v unzip' ) );
		if ( '' !== $uz ) {
			$out = shell_exec( escapeshellarg( $uz ) . ' -tq ' . escapeshellarg( $dir . '/a.zip' ) . ' 2>&1' );
			T::contains( 'No errors detected', (string) $out, 'unzip -t' );
		}

		// Extract in small steps, skipping the data folder.
		$target = $dir . '/ziel';
		$ex     = new Sicherung_Extractor(
			$dir . '/a.zip',
			$target,
			function ( $n ) {
				return 0 === strpos( $n, 'sicherung-data/' );
			}
		);
		$est    = Sicherung_Extractor::initial_state();
		while ( ! $ex->run( $est, new Sicherung_Budget( 0 ) ) ) {
			T::ok( $est['index'] < 1000 );
		}
		T::ok( ! is_dir( $target . '/sicherung-data' ) );
		T::eq( md5_file( $root . '/wp-content/uploads/2024/01/bild.jpg' ), md5_file( $target . '/wp-content/uploads/2024/01/bild.jpg' ) );
		T::eq( md5( $text ), md5_file( $target . '/wp-content/gross.sql' ) );
		T::eq( md5_file( $root . '/wp-content/uploads/film.mp4' ), md5_file( $target . '/wp-content/uploads/film.mp4' ) );
		T::eq( 'Umlaute im Namen', file_get_contents( $target . '/wp-content/uploads/2024/01/Grüße.txt' ) );
		T::ok( is_dir( $target . '/wp-content/leer' ) );
		T::ok( ! is_dir( $target . '/wp-content/cache' ) );
		T::eq( array(), glob( $target . '/*' . Sicherung_Extractor::PART_SUFFIX ) );
	},
	'archiver data file and zip64 entry count' => function () {
		$dir  = T::tmpdir();
		$st   = Sicherung_Archiver::initial_state();
		$arch = new Sicherung_Archiver( $dir . '/b.zip', $dir, '' );
		$sql  = str_repeat( "INSERT INTO t VALUES ('Grüße');\n", 400000 );
		file_put_contents( $dir . '/db.sql', $sql );
		$parts = 0;
		while ( ! $arch->add_file( $st, $dir . '/db.sql', 'sicherung-data/database.sql', new Sicherung_Budget( 0 ) ) ) {
			$parts++;
		}
		T::ok( $parts >= 5, 'in Teilen' );
		for ( $i = 0; $i < 70000; $i++ ) {
			$arch->add_string( $st, (string) $i, 'n/' . $i . '.txt' );
		}
		$arch->finish( $st );
		$zip = new ZipArchive();
		T::eq( true, $zip->open( $dir . '/b.zip', ZipArchive::CHECKCONS ) );
		T::eq( 70001, $zip->numFiles, 'mehr als 65535 Einträge (ZIP64)' );
		T::eq( $sql, $zip->getFromName( 'sicherung-data/database.sql' ) );
		T::eq( '69999', $zip->getFromName( 'n/69999.txt' ) );
		$zip->close();
	},
	'archiver zip64 sizes (SICHERUNG_TEST_BIG=1)' => function () {
		if ( ! getenv( 'SICHERUNG_TEST_BIG' ) ) {
			T::ok( true );
			return; // Needs about 5 GB of free disk space and a minute.
		}
		$dir = T::tmpdir();
		$big = 4 * 1073741824 + 12345;
		foreach ( array( 'gross.mp4', 'gross.log' ) as $n ) {
			$h = fopen( $dir . '/' . $n, 'wb' );
			ftruncate( $h, $big ); // Sparse file of zero bytes.
			fseek( $h, $big - 5 );
			fwrite( $h, 'Ende!' );
			fclose( $h );
		}
		file_put_contents( $dir . '/klein.txt', 'nach 4 GB' );
		file_put_contents( $dir . '/list.txt', "gross.mp4\ngross.log\nklein.txt\n" );
		$st   = Sicherung_Archiver::initial_state( 3, 2 * $big );
		$runs = 0;
		do {
			$st   = json_decode( json_encode( $st ), true );
			$arch = new Sicherung_Archiver( $dir . '/z.zip', $dir, $dir . '/list.txt' );
			$done = $arch->run( $st, new Sicherung_Budget( 5 ) );
			$arch->close();
			$runs++;
		} while ( ! $done && $runs < 500 );
		$arch = new Sicherung_Archiver( $dir . '/z.zip', $dir, $dir . '/list.txt' );
		$arch->finish( $st );
		T::ok( filesize( $dir . '/z.zip' ) > 4294967296, 'Archiv größer als 4 GB' );
		$zip = new ZipArchive();
		T::eq( true, $zip->open( $dir . '/z.zip', ZipArchive::CHECKCONS ) );
		$s = $zip->statName( 'gross.mp4' );
		T::eq( $big, $s['size'] );
		T::eq( $big, $s['comp_size'] );
		$s = $zip->statName( 'gross.log' );
		T::eq( $big, $s['size'] );
		T::ok( $s['comp_size'] < 100000000 );
		T::eq( 'nach 4 GB', $zip->getFromName( 'klein.txt' ), 'Eintrag hinter 4 GB' );
		$stream = $zip->getStream( 'gross.log' );
		$tail   = '';
		$n      = 0;
		while ( ! feof( $stream ) ) {
			$buf  = fread( $stream, 8388608 );
			$n   += strlen( $buf );
			$tail = substr( $tail . $buf, -5 );
		}
		fclose( $stream );
		T::eq( $big, $n );
		T::eq( 'Ende!', $tail );
		$zip->close();
		$out = shell_exec( 'unzip -tq ' . escapeshellarg( $dir . '/z.zip' ) . ' 2>&1' );
		T::contains( 'No errors detected', (string) $out, 'unzip -t' );
		$out = shell_exec( 'python3 -I -c ' . escapeshellarg( 'import sys,zipfile; z=zipfile.ZipFile(sys.argv[1]); print(z.testzip() or "OK")' ) . ' ' . escapeshellarg( $dir . '/z.zip' ) . ' 2>&1' );
		T::eq( 'OK', trim( (string) $out ), 'Python zipfile' );
	},
	'crc32 combine'                       => function () {
		$a = random_bytes( 1000 );
		$b = random_bytes( 123457 );
		T::eq( crc32( $a . $b ), Sicherung_Archiver::crc32_combine( crc32( $a ), crc32( $b ), strlen( $b ) ) );
		T::eq( crc32( $b ), Sicherung_Archiver::crc32_combine( 0, crc32( $b ), strlen( $b ) ) );
		T::eq( crc32( $a ), Sicherung_Archiver::crc32_combine( crc32( $a ), 0, 0 ) );
		T::eq( crc32( 'x' . $a ), Sicherung_Archiver::crc32_combine( crc32( 'x' ), crc32( $a ), 1000 ) );
	},
	'extractor rejects unsafe paths'      => function () {
		$dir = T::tmpdir();
		$zip = new ZipArchive();
		$zip->open( $dir . '/evil.zip', ZipArchive::CREATE );
		$zip->addFromString( '../ausbruch.txt', 'x' );
		$zip->addFromString( 'a/../../ausbruch2.txt', 'x' );
		$zip->addFromString( '/absolut.txt', 'x' );
		$zip->addFromString( 'ok/datei.txt', 'gut' );
		$zip->close();
		mkdir( $dir . '/ziel' );
		$ex = new Sicherung_Extractor( $dir . '/evil.zip', $dir . '/ziel' );
		$st = Sicherung_Extractor::initial_state();
		$ex->run( $st, new Sicherung_Budget( 10 ) );
		T::ok( ! file_exists( $dir . '/ausbruch.txt' ) );
		T::ok( ! file_exists( $dir . '/ausbruch2.txt' ) );
		T::ok( ! file_exists( '/absolut.txt' ) );
		T::eq( 'gut', file_get_contents( $dir . '/ziel/ok/datei.txt' ) );
		T::ok( $st['skipped_count'] >= 2 );
	},
	'copy_entry resumes large entries'    => function () {
		$dir  = T::tmpdir();
		$data = random_bytes( 200000 + 123 );
		$zip  = new ZipArchive();
		$zip->open( $dir . '/g.zip', ZipArchive::CREATE );
		$zip->addFromString( 'gross.bin', $data );
		$zip->close();
		$zip = Sicherung_Extractor::open( $dir . '/g.zip' );
		$done  = 0;
		$parts = 0;
		while ( ! Sicherung_Extractor::copy_entry( $zip, 'gross.bin', $dir . '/out.bin', $done, new Sicherung_Budget( 0 ), "KOPF\n", strlen( $data ) ) ) {
			$parts++;
			T::ok( $parts < 500 );
		}
		$zip->close();
		T::ok( $parts >= 3, 'in Teilen kopiert' );
		T::eq( "KOPF\n" . $data, file_get_contents( $dir . '/out.bin' ) );
	},
	'storage protection and retention'    => function () {
		$dir     = T::tmpdir();
		$storage = new Sicherung_Storage( $dir . '/sicherung-test' );
		T::ok( $storage->ensure() );
		T::contains( 'Require all denied', file_get_contents( $dir . '/sicherung-test/.htaccess' ) );
		T::contains( 'Deny from all', file_get_contents( $dir . '/sicherung-test/.htaccess' ) );
		T::contains( '<deny users="*" />', file_get_contents( $dir . '/sicherung-test/web.config' ) );
		T::ok( is_file( $dir . '/sicherung-test/index.php' ) );
		T::ok( is_file( $dir . '/sicherung-test/' . Sicherung_Storage::MARKER ) );
		$ids = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$id    = Sicherung_Storage::new_id( 'www.Beispiel.at', 1700000000 + $i );
			$ids[] = $id;
			T::ok( Sicherung_Storage::valid_id( $id ), $id );
			file_put_contents( $storage->path( $id . '.zip' ), 'zip' );
			$storage->save_meta(
				array(
					'id'      => $id,
					'created' => 1700000000 + $i,
				)
			);
		}
		T::eq( 0, strpos( $ids[0], 'sicherung-www-beispiel-at-20231114-' ) );
		T::eq( 4, count( $storage->all() ) );
		$deleted = $storage->apply_retention( 2, $ids[0] );
		T::eq( array( $ids[1] ), $deleted, 'älteste ohne die geschützte' );
		T::eq( 3, count( $storage->all() ) );
		T::ok( ! Sicherung_Storage::valid_id( '../../etc/passwd' ) );
		T::ok( ! Sicherung_Storage::valid_id( 'job' ) );
		T::eq( null, $storage->get( '../x' ) );
	},
	'backup engine files only'            => function () {
		$dir  = T::tmpdir();
		$root = $dir . '/site';
		files_test_tree( $root );
		$storage = new Sicherung_Storage( $root . '/wp-content/sicherung-abc123def456' );
		$storage->ensure();
		$state = Sicherung_Backup_Engine::create(
			array(
				'job_id'      => 'jobtest00001',
				'backup_id'   => 'sicherung-test-20240101-000000-abcdef',
				'storage_dir' => $storage->dir(),
				'root'        => $root,
				'db'          => false,
				'files'       => true,
				'skip_paths'  => array( $storage->dir() ),
				'site'        => array( 'home' => 'https://alt.at' ),
			)
		);
		$engine = new Sicherung_Backup_Engine( null );
		$steps  = 0;
		while ( 'running' === $state['status'] ) {
			$engine->step( $state, new Sicherung_Budget( 0 ) );
			$steps++;
			T::ok( $steps < 500 );
		}
		T::eq( 'done', $state['status'], $state['error'] );
		T::ok( $steps > 3 );
		$meta = $storage->get( 'sicherung-test-20240101-000000-abcdef' );
		T::ok( is_array( $meta ) );
		T::eq( array( 'db' => false, 'files' => true ), $meta['components'] );
		T::ok( ! is_dir( $state['work'] ), 'Arbeitsordner entfernt' );
		$zip = new ZipArchive();
		$zip->open( $storage->path( $meta['id'] . '.zip' ) );
		$manifest = json_decode( $zip->getFromName( 'sicherung-data/manifest.json' ), true );
		T::eq( 'sicherung-test-20240101-000000-abcdef', $manifest['id'] );
		T::eq( false, $zip->locateName( 'sicherung-data/database.sql' ) );
		T::eq( false, $zip->locateName( 'wp-content/sicherung-abc123def456/alt.zip' ) );
		T::ok( false !== $zip->locateName( 'wp-content/uploads/gross.bin' ) );
		$zip->close();
		T::eq( 100, Sicherung_Backup_Engine::progress( $state ) );
	},
);
