<?php
/**
 * Resumable extraction of a ZIP archive.
 *
 * Every entry name is checked (no absolute paths, no ".."). Files are written
 * to a temporary name and renamed when complete. Large files are copied in
 * parts across several steps.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * ZIP extractor.
 */
class Sicherung_Extractor {

	const PART_SUFFIX = '.sicherung-part';

	/**
	 * Archive path.
	 *
	 * @var string
	 */
	private $zip_path;

	/**
	 * Target folder.
	 *
	 * @var string
	 */
	private $target;

	/**
	 * Skip callback: function( string $name ): bool.
	 *
	 * @var callable|null
	 */
	private $skip;

	/**
	 * Constructor.
	 *
	 * @param string        $zip_path Archive.
	 * @param string        $target   Target folder.
	 * @param callable|null $skip     Returns true for entries that are not extracted.
	 */
	public function __construct( $zip_path, $target, $skip = null ) {
		$this->zip_path = $zip_path;
		$this->target   = rtrim( Sicherung_Util::normalize_path( $target ), '/' );
		$this->skip     = $skip;
	}

	/**
	 * Opens an archive for reading.
	 *
	 * @param string $path Archive.
	 * @return ZipArchive
	 * @throws RuntimeException On errors.
	 */
	public static function open( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'Die PHP-Erweiterung ZipArchive fehlt.' );
		}
		$zip = new ZipArchive();
		$res = $zip->open( $path );
		if ( true !== $res ) {
			throw new RuntimeException( 'Archiv kann nicht geöffnet werden (Fehler ' . (int) $res . ').' );
		}
		return $zip;
	}

	/**
	 * Reads a small entry (e.g. manifest.json).
	 *
	 * @param string $path Archive.
	 * @param string $name Entry.
	 * @return string|false
	 */
	public static function read_entry( $path, $name ) {
		try {
			$zip = self::open( $path );
		} catch ( RuntimeException $e ) {
			return false;
		}
		$data = $zip->getFromName( $name );
		$zip->close();
		return $data;
	}

	/**
	 * Initial state.
	 *
	 * @return array
	 */
	public static function initial_state() {
		return array(
			'index'   => 0,
			'total'   => null,
			'files'   => 0,
			'bytes'   => 0,
			'part'    => 0,
			'skipped' => array(),
			'skipped_count' => 0,
			'done'    => false,
		);
	}

	/**
	 * Progress 0..1.
	 *
	 * @param array $st State.
	 * @return float
	 */
	public static function progress( array $st ) {
		if ( ! empty( $st['done'] ) ) {
			return 1.0;
		}
		return empty( $st['total'] ) ? 0.0 : min( 0.99, $st['index'] / $st['total'] );
	}

	/**
	 * Creates a folder (and parents) inside the target.
	 *
	 * @param string $dir Absolute folder.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	private static function ensure_dir( $dir ) {
		if ( is_dir( $dir ) ) {
			return;
		}
		if ( ! @mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			throw new RuntimeException( 'Ordner kann nicht angelegt werden: ' . $dir );
		}
	}

	/**
	 * Copies one entry into a file, in parts if needed. Resumes at $done bytes.
	 *
	 * @param ZipArchive       $zip    Archive.
	 * @param string           $name   Entry.
	 * @param string           $dest   Destination file.
	 * @param int              $done   Bytes already copied (in/out).
	 * @param Sicherung_Budget $budget Budget.
	 * @param string           $head   Data written before the entry (only at the start).
	 * @param int|null         $expect Expected size of the entry (checked at the end).
	 * @return bool True when the entry is complete.
	 * @throws RuntimeException On errors.
	 */
	public static function copy_entry( ZipArchive $zip, $name, $dest, &$done, Sicherung_Budget $budget, $head = '', $expect = null ) {
		$in = $zip->getStream( $name );
		if ( ! $in ) {
			throw new RuntimeException( 'Eintrag kann nicht gelesen werden: ' . $name );
		}
		$out_len = strlen( $head );
		if ( 0 === $done ) {
			$out = fopen( $dest, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( $out && '' !== $head ) {
				fwrite( $out, $head ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		} else {
			clearstatcache( true, $dest );
			$out = fopen( $dest, 'r+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( $out ) {
				ftruncate( $out, $done + $out_len );
				fseek( $out, $done + $out_len );
			}
			// Skip the part that was copied before (streams cannot seek).
			$skip = $done;
			while ( $skip > 0 && ! feof( $in ) ) {
				$chunk = fread( $in, (int) min( 8388608, $skip ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				if ( false === $chunk || '' === $chunk ) {
					break;
				}
				$skip -= strlen( $chunk );
			}
		}
		if ( ! $out ) {
			fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			throw new RuntimeException( 'Datei kann nicht geschrieben werden: ' . $dest );
		}
		$complete = false;
		while ( true ) {
			$chunk = fread( $in, 1048576 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( false === $chunk || '' === $chunk ) {
				$complete = true;
				break;
			}
			if ( fwrite( $out, $chunk ) !== strlen( $chunk ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				throw new RuntimeException( 'Schreiben fehlgeschlagen (Speicherplatz voll?): ' . $dest );
			}
			$done += strlen( $chunk );
			if ( $budget->exceeded() ) {
				break;
			}
		}
		fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( $complete && null !== $expect && (int) $expect !== (int) $done ) {
			throw new RuntimeException( 'Eintrag ist beschädigt oder unvollständig: ' . $name );
		}
		return $complete;
	}

	/**
	 * Extracts entries until the budget is used up.
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True when finished.
	 * @throws RuntimeException On errors.
	 */
	public function run( array &$st, Sicherung_Budget $budget ) {
		if ( ! empty( $st['done'] ) ) {
			return true;
		}
		self::ensure_dir( $this->target );
		$zip         = self::open( $this->zip_path );
		$total       = $zip->numFiles;
		$st['total'] = $total;
		while ( $st['index'] < $total ) {
			$stat = $zip->statIndex( $st['index'] );
			$name = ( false === $stat ) ? '' : (string) $stat['name'];
			$norm = str_replace( '\\', '/', $name );
			if ( '' === $norm || ( $this->skip && call_user_func( $this->skip, $norm ) ) ) {
				$st['index']++;
				$st['part'] = 0;
				continue;
			}
			if ( ! Sicherung_Util::is_safe_relative_path( $norm ) ) {
				$st['skipped_count']++;
				if ( count( $st['skipped'] ) < 200 ) {
					$st['skipped'][] = $norm . ' (unsicherer Pfad)';
				}
				$st['index']++;
				continue;
			}
			$dest = $this->target . '/' . rtrim( $norm, '/' );
			if ( '/' === substr( $norm, -1 ) ) {
				self::ensure_dir( $dest );
				$st['index']++;
				continue;
			}
			self::ensure_dir( dirname( $dest ) );
			$part = $dest . self::PART_SUFFIX;
			$done = (int) $st['part'];
			if ( ! self::copy_entry( $zip, $name, $part, $done, $budget, '', isset( $stat['size'] ) ? (int) $stat['size'] : null ) ) {
				$st['part'] = $done;
				break;
			}
			if ( is_dir( $dest ) && ! is_link( $dest ) ) {
				@unlink( $part ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				throw new RuntimeException( 'Ziel ist ein Ordner: ' . $dest );
			}
			if ( ! @rename( $part, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				// Windows and some network file systems cannot replace on rename.
				@unlink( $dest ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( ! @rename( $part, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					throw new RuntimeException( 'Datei kann nicht ersetzt werden: ' . $dest );
				}
			}
			if ( isset( $stat['mtime'] ) && $stat['mtime'] > 0 ) {
				@touch( $dest, (int) $stat['mtime'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$st['files']++;
			$st['bytes'] += $done;
			$st['part']   = 0;
			$st['index']++;
			if ( $budget->exceeded() ) {
				break;
			}
		}
		$zip->close();
		if ( $st['index'] >= $total ) {
			$st['done'] = true;
		}
		return ! empty( $st['done'] );
	}
}
