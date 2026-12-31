<?php
// Testserver wie ein echtes Hosting: Text-Dateien gzip-komprimiert, lange Cache-Dauer, HTML komprimiert.
$root = $_SERVER['DOCUMENT_ROOT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($root . $path);
$types = array('css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml', 'json' => 'application/json');
if ($file && is_file($file) && substr($file, -4) !== '.php') {
	$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
	header('Cache-Control: public, max-age=31536000');
	if (isset($types[$ext]) && strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) {
		header('Content-Type: ' . $types[$ext] . '; charset=utf-8');
		header('Content-Encoding: gzip');
		header('Vary: Accept-Encoding');
		echo gzencode(file_get_contents($file), 6);
		return true;
	}
	return false;
}
if (strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) { ob_start('ob_gzhandler'); }
if ($file && is_file($file) && substr($file, -4) === '.php') { require $file; return true; }
if ($file && is_dir($file) && is_file($file . '/index.php')) { require $file . '/index.php'; return true; }
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
