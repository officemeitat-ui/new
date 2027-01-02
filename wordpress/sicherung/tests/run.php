<?php
/**
 * Runs all unit tests: php tests/run.php [filter]
 *
 * Each file in tests/unit/ returns an array of name => callable.
 *
 * @package Sicherung
 */

require __DIR__ . '/bootstrap.php';

$filter = isset( $argv[1] ) ? $argv[1] : '';
$files  = glob( __DIR__ . '/unit/test-*.php' );
sort( $files );
$passed = 0;
$failed = array();

foreach ( $files as $file ) {
	$tests = require $file;
	foreach ( $tests as $name => $fn ) {
		$label = basename( $file, '.php' ) . ' :: ' . $name;
		if ( '' !== $filter && false === stripos( $label, $filter ) ) {
			continue;
		}
		try {
			$fn();
			$passed++;
			echo "  ok   $label\n";
		} catch ( Throwable $e ) {
			$failed[] = $label;
			echo "  FAIL $label\n       " . str_replace( "\n", "\n       ", $e->getMessage() ) . "\n       (" . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		}
	}
}

echo "\n" . $passed . ' Tests bestanden, ' . count( $failed ) . ' fehlgeschlagen, ' . T::$count . " Prüfungen.\n";
exit( $failed ? 1 : 0 );
