<?php
/**
 * Writes a ZIP archive in resumable steps (own writer, append only).
 *
 * Why not ZipArchive for writing: ZipArchive writes the whole archive again
 * every time it is closed, so a backup made in many short steps would copy
 * the growing archive in every step. This writer only appends:
 *
 * - every entry is written as local header + data; sizes and CRC are
 *   patched into the local header when the entry is complete,
 * - the central directory records are collected in a side file and written
 *   at the end (ZIP64 records when sizes, offsets or the number of entries
 *   need it),
 * - large files are processed in 1 MB pieces. Each piece is compressed with
 *   a fresh raw-deflate context and ends with a sync flush; concatenated
 *   pieces form one valid deflate stream, so a file can be continued in the
 *   next request. The CRC32 of the pieces is combined (zlib's
 *   crc32_combine, re-implemented in PHP).
 * - the state records how many bytes of the archive and of the side file are
 *   complete. Every call first cuts both files back to these lengths, so an
 *   interrupted step leaves no half-written data behind.
 *
 * Reading (checking, extracting) is done with ZipArchive.
 *
 * @package Sicherung
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'SICHERUNG_STANDALONE' ) ) {
	exit;
}

/**
 * ZIP writer.
 */
class Sicherung_Archiver {

	/** Piece size for reading and compressing. */
	const PIECE = 1048576;

	/** Files up to this size are compressed in one go (best ratio). */
	const SMALL = 8388608;

	/** Above this size an entry gets ZIP64 size fields right away. */
	const ZIP64_FROM = 4026531840;

	/**
	 * Archive path.
	 *
	 * @var string
	 */
	private $zip_path;

	/**
	 * Root folder of the files.
	 *
	 * @var string
	 */
	private $root;

	/**
	 * List file from the scanner.
	 *
	 * @var string
	 */
	private $list;

	/**
	 * Open archive handle.
	 *
	 * @var resource|null
	 */
	private $fh = null;

	/**
	 * Open handle of the central directory side file.
	 *
	 * @var resource|null
	 */
	private $cd = null;

	/**
	 * Cached operator matrices for crc32_combine, by length.
	 *
	 * @var array
	 */
	private static $crc_ops = array();

	/**
	 * Extensions stored without compression.
	 *
	 * @var array
	 */
	private static $stored = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'heic', 'zip', 'gz', 'tgz', 'bz2', 'xz', '7z', 'rar', 'mp3', 'mp4', 'm4a', 'm4v', 'mov', 'avi', 'mkv', 'webm', 'ogg', 'ogv', 'woff', 'woff2', 'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'jar', 'wpress', 'br', 'zst' );

	/**
	 * Constructor.
	 *
	 * @param string $zip_path Archive.
	 * @param string $root     Root folder.
	 * @param string $list     List file (may be empty for data-only archives).
	 */
	public function __construct( $zip_path, $root, $list ) {
		$this->zip_path = $zip_path;
		$this->root     = rtrim( Sicherung_Util::normalize_path( $root ), '/' );
		$this->list     = $list;
	}

	/**
	 * Closes open handles.
	 */
	public function __destruct() {
		$this->close();
	}

	/**
	 * Whether everything needed is available (zlib for writing, ZipArchive
	 * for checking and extracting, 64-bit integers for large archives).
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( 'ZipArchive' ) && function_exists( 'deflate_init' ) && function_exists( 'gzdeflate' );
	}

	/**
	 * Initial state.
	 *
	 * @param int $total_files Files in the list.
	 * @param int $total_bytes Bytes in the list.
	 * @return array
	 */
	public static function initial_state( $total_files = 0, $total_bytes = 0 ) {
		return array(
			'offset'        => 0,
			'files'         => 0,
			'bytes'         => 0,
			'total_files'   => (int) $total_files,
			'total_bytes'   => (int) $total_bytes,
			'zip_size'      => 0,
			'cd_size'       => 0,
			'entries'       => 0,
			'cur'           => null,
			'skipped'       => array(),
			'skipped_count' => 0,
			'done'          => false,
			'finished'      => false,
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
		$bytes = $st['bytes'] + ( is_array( $st['cur'] ) && ! empty( $st['cur']['list'] ) ? $st['cur']['pos'] : 0 );
		if ( $st['total_bytes'] > 0 ) {
			return min( 0.99, $bytes / $st['total_bytes'] );
		}
		if ( $st['total_files'] > 0 ) {
			return min( 0.99, $st['files'] / $st['total_files'] );
		}
		return 0.0;
	}

	/**
	 * Path of the central directory side file.
	 *
	 * @return string
	 */
	private function cd_path() {
		return $this->zip_path . '.cd';
	}

	/**
	 * Opens both files and cuts them back to the recorded lengths.
	 *
	 * @param array $st State.
	 * @return void
	 * @throws RuntimeException If the files cannot be opened.
	 */
	private function prepare( array $st ) {
		if ( null !== $this->fh ) {
			return;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions
		$fh = @fopen( $this->zip_path, 'c+b' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$cd = @fopen( $this->cd_path(), 'c+b' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $fh || ! $cd ) {
			throw new RuntimeException( 'ZIP-Archiv kann nicht geöffnet werden.' );
		}
		clearstatcache( true, $this->zip_path );
		clearstatcache( true, $this->cd_path() );
		if ( filesize( $this->zip_path ) < $st['zip_size'] || filesize( $this->cd_path() ) < $st['cd_size'] ) {
			fclose( $fh );
			fclose( $cd );
			throw new RuntimeException( 'Das ZIP-Archiv ist kürzer als erwartet (wurde es verändert?).' );
		}
		ftruncate( $fh, (int) $st['zip_size'] );
		ftruncate( $cd, (int) $st['cd_size'] );
		fseek( $fh, 0, SEEK_END );
		fseek( $cd, 0, SEEK_END );
		// phpcs:enable
		$this->fh = $fh;
		$this->cd = $cd;
	}

	/**
	 * Closes the handles.
	 *
	 * @return void
	 */
	public function close() {
		// phpcs:disable WordPress.WP.AlternativeFunctions
		if ( $this->fh ) {
			fclose( $this->fh );
		}
		if ( $this->cd ) {
			fclose( $this->cd );
		}
		// phpcs:enable
		$this->fh = null;
		$this->cd = null;
	}

	/**
	 * Removes the archive and the side file.
	 *
	 * @return void
	 */
	public function reset() {
		$this->close();
		@unlink( $this->zip_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		@unlink( $this->cd_path() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * Writes bytes or throws.
	 *
	 * @param resource $h    Handle.
	 * @param string   $data Bytes.
	 * @return void
	 * @throws RuntimeException If not all bytes were written.
	 */
	private static function write( $h, $data ) {
		$len = strlen( $data );
		if ( 0 === $len ) {
			return;
		}
		$n = fwrite( $h, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( $n !== $len ) {
			throw new RuntimeException( 'Schreiben ins ZIP-Archiv fehlgeschlagen (Speicherplatz voll?).' );
		}
	}

	/**
	 * Whether an entry is stored without compression.
	 *
	 * @param string $name Entry name.
	 * @return bool
	 */
	private static function is_stored( $name ) {
		return in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), self::$stored, true );
	}

	/**
	 * MS-DOS time and date.
	 *
	 * @param int $ts Unix time.
	 * @return array array( time, date )
	 */
	private static function dos_time( $ts ) {
		$d = getdate( $ts > 315532800 ? (int) $ts : 315532800 );
		if ( $d['year'] > 2107 ) {
			$d = getdate( 4354819199 );
		}
		return array(
			( $d['hours'] << 11 ) | ( $d['minutes'] << 5 ) | ( $d['seconds'] >> 1 ),
			( ( $d['year'] - 1980 ) << 9 ) | ( $d['mon'] << 5 ) | $d['mday'],
		);
	}

	/**
	 * Starts an entry: writes the local header.
	 *
	 * @param array  $st     State.
	 * @param string $name   Entry name (UTF-8, "/" separators).
	 * @param int    $method 0 stored, 8 deflate.
	 * @param int    $mtime  Modification time.
	 * @param int    $size   Expected uncompressed size.
	 * @param bool   $is_dir Directory entry.
	 * @return array Entry record.
	 */
	private function begin( array &$st, $name, $method, $mtime, $size, $is_dir = false ) {
		$zip64 = $size >= self::ZIP64_FROM;
		list( $t, $d ) = self::dos_time( $mtime );
		$extra = $zip64 ? pack( 'vvPP', 1, 16, 0, 0 ) : '';
		$head  = pack( 'VvvvvvVVVvv', 0x04034b50, $zip64 ? 45 : 20, 0x0800, $method, $t, $d, 0, $zip64 ? 0xFFFFFFFF : 0, $zip64 ? 0xFFFFFFFF : 0, strlen( $name ), strlen( $extra ) ) . $name . $extra;
		$entry = array(
			'name'   => $name,
			'start'  => (int) $st['zip_size'],
			'hlen'   => strlen( $head ),
			'method' => (int) $method,
			'time'   => $t,
			'date'   => $d,
			'zip64'  => $zip64,
			'dir'    => (bool) $is_dir,
			'size'   => (int) $size,
			'pos'    => 0,
			'csize'  => 0,
			'crc'    => 0,
		);
		self::write( $this->fh, $head );
		$st['zip_size'] += strlen( $head );
		return $entry;
	}

	/**
	 * Appends compressed/stored data of the current entry.
	 *
	 * @param array  $st    State.
	 * @param array  $entry Entry.
	 * @param string $data  Bytes to write.
	 * @return void
	 */
	private function append( array &$st, array &$entry, $data ) {
		self::write( $this->fh, $data );
		$st['zip_size']  += strlen( $data );
		$entry['csize'] += strlen( $data );
	}

	/**
	 * Completes an entry: patches the local header, adds the central
	 * directory record.
	 *
	 * @param array $st    State.
	 * @param array $entry Entry.
	 * @return void
	 * @throws RuntimeException If a size does not fit.
	 */
	private function end( array &$st, array $entry ) {
		$usize = (int) $entry['pos'];
		$csize = (int) $entry['csize'];
		$crc   = (int) $entry['crc'] & 0xFFFFFFFF;
		if ( ! $entry['zip64'] && ( $usize > 0xFFFFFFFE || $csize > 0xFFFFFFFE ) ) {
			throw new RuntimeException( 'Datei ist größer als erwartet: ' . $entry['name'] );
		}
		// Patch the local header.
		// phpcs:disable WordPress.WP.AlternativeFunctions
		fseek( $this->fh, $entry['start'] + 14 );
		if ( $entry['zip64'] ) {
			self::write( $this->fh, pack( 'V', $crc ) );
			fseek( $this->fh, $entry['start'] + 30 + strlen( $entry['name'] ) + 4 );
			self::write( $this->fh, pack( 'PP', $usize, $csize ) );
		} else {
			self::write( $this->fh, pack( 'VVV', $crc, $csize, $usize ) );
		}
		fseek( $this->fh, 0, SEEK_END );
		// phpcs:enable

		$big_u  = $usize > 0xFFFFFFFE || $entry['zip64'];
		$big_c  = $csize > 0xFFFFFFFE || $entry['zip64'];
		$big_o  = $entry['start'] > 0xFFFFFFFE;
		$extra  = ( $big_u ? pack( 'P', $usize ) : '' ) . ( $big_c ? pack( 'P', $csize ) : '' ) . ( $big_o ? pack( 'P', $entry['start'] ) : '' );
		$extra  = '' !== $extra ? pack( 'vv', 1, strlen( $extra ) ) . $extra : '';
		$need   = '' !== $extra ? 45 : 20;
		$attr   = $entry['dir'] ? ( ( 040755 << 16 ) | 0x10 ) : ( 0100644 << 16 );
		$record = pack(
			'VvvvvvvVVVvvvvvVV',
			0x02014b50,
			( 3 << 8 ) | 45,
			$need,
			0x0800,
			$entry['method'],
			$entry['time'],
			$entry['date'],
			$crc,
			$big_c ? 0xFFFFFFFF : $csize,
			$big_u ? 0xFFFFFFFF : $usize,
			strlen( $entry['name'] ),
			strlen( $extra ),
			0,
			0,
			0,
			$attr,
			$big_o ? 0xFFFFFFFF : $entry['start']
		) . $entry['name'] . $extra;
		self::write( $this->cd, $record );
		$st['cd_size'] += strlen( $record );
		$st['entries']++;
	}

	/**
	 * Adds a string as an entry (small data such as the manifest).
	 *
	 * @param array  $st      State.
	 * @param string $content Content.
	 * @param string $name    Entry name.
	 * @return void
	 */
	public function add_string( array &$st, $content, $name ) {
		$this->prepare( $st );
		$this->add_small( $st, $name, (string) $content, time() );
	}

	/**
	 * Adds a directory entry.
	 *
	 * @param array  $st   State.
	 * @param string $name Name (with or without trailing slash).
	 * @return void
	 */
	private function add_dir( array &$st, $name ) {
		$entry = $this->begin( $st, rtrim( $name, '/' ) . '/', 0, time(), 0, true );
		$this->end( $st, $entry );
	}

	/**
	 * Adds data that is completely in memory.
	 *
	 * @param array  $st    State.
	 * @param string $name  Entry name.
	 * @param string $data  Data.
	 * @param int    $mtime Modification time.
	 * @return void
	 */
	private function add_small( array &$st, $name, $data, $mtime ) {
		$method = 0;
		$out    = $data;
		if ( '' !== $data && ! self::is_stored( $name ) ) {
			$z = gzdeflate( $data, 6 );
			if ( false !== $z && strlen( $z ) < strlen( $data ) ) {
				$method = 8;
				$out    = $z;
			}
		}
		$entry        = $this->begin( $st, $name, $method, $mtime, strlen( $data ) );
		$entry['pos'] = strlen( $data );
		$entry['crc'] = crc32( $data );
		$this->append( $st, $entry, $out );
		$this->end( $st, $entry );
	}

	/**
	 * Continues a large entry until it is complete or the budget is used.
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @param string           $src    Source file.
	 * @return bool True when the entry is complete.
	 * @throws RuntimeException If the source cannot be read.
	 */
	private function continue_large( array &$st, Sicherung_Budget $budget, $src ) {
		$entry = $st['cur'];
		// phpcs:disable WordPress.WP.AlternativeFunctions
		$in = @fopen( $src, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $in ) {
			throw new RuntimeException( 'Datei kann nicht gelesen werden: ' . $entry['name'] );
		}
		if ( $entry['pos'] > 0 && 0 !== fseek( $in, $entry['pos'] ) ) {
			fclose( $in );
			throw new RuntimeException( 'Datei kann nicht gelesen werden: ' . $entry['name'] );
		}
		$hash  = hash_init( 'crc32b' );
		$count = 0;
		$eof   = false;
		$level = isset( $entry['level'] ) ? (int) $entry['level'] : 2;
		while ( true ) {
			$want = (int) min( self::PIECE, $entry['size'] - $entry['pos'] - $count );
			$data = $want > 0 ? fread( $in, $want ) : '';
			if ( false === $data || '' === $data ) {
				$eof = true;
				break;
			}
			hash_update( $hash, $data );
			$count += strlen( $data );
			if ( 8 === $entry['method'] ) {
				$ctx  = deflate_init( ZLIB_ENCODING_RAW, array( 'level' => $level ) );
				$data = deflate_add( $ctx, $data, ZLIB_SYNC_FLUSH );
			}
			$this->append( $st, $entry, $data );
			if ( $entry['pos'] + $count >= $entry['size'] ) {
				$eof = true;
				break;
			}
			if ( $budget->exceeded() ) {
				break;
			}
		}
		fclose( $in );
		// phpcs:enable
		$entry['crc'] = self::crc32_combine( (int) $entry['crc'], (int) hexdec( hash_final( $hash ) ), $count );
		$entry['pos'] += $count;
		if ( ! $eof ) {
			$st['cur'] = $entry;
			return false;
		}
		if ( 8 === $entry['method'] ) {
			// Final empty block closes the deflate stream.
			$this->append( $st, $entry, deflate_add( deflate_init( ZLIB_ENCODING_RAW ), '', ZLIB_FINISH ) );
		}
		$this->end( $st, $entry );
		$st['cur'] = null;
		return true;
	}

	/**
	 * Adds one file (small ones at once, large ones in pieces).
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @param string           $src    Source file.
	 * @param string           $name   Entry name.
	 * @param int              $level  Compression level for large files.
	 * @return bool|null True when complete, false when to be continued, null
	 *                   when the file could not be read (skipped).
	 */
	private function add_path( array &$st, Sicherung_Budget $budget, $src, $name, $level = 2 ) {
		if ( is_array( $st['cur'] ) ) {
			return $this->continue_large( $st, $budget, $src );
		}
		if ( ! is_file( $src ) || ! is_readable( $src ) ) {
			return null;
		}
		clearstatcache( true, $src );
		$size  = (int) @filesize( $src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$mtime = (int) @filemtime( $src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $size <= self::SMALL ) {
			$data = @file_get_contents( $src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			if ( false === $data ) {
				return null;
			}
			$this->add_small( $st, $name, $data, $mtime );
			return true;
		}
		$entry          = $this->begin( $st, $name, self::is_stored( $name ) ? 0 : 8, $mtime, $size );
		$entry['level'] = (int) $level;
		$entry['src']   = $src;
		$st['cur']      = $entry;
		return $this->continue_large( $st, $budget, $src );
	}

	/**
	 * Adds a single file from anywhere (database.sql). Resumable.
	 *
	 * @param array            $st     State.
	 * @param string           $source Source file.
	 * @param string           $name   Entry name.
	 * @param Sicherung_Budget $budget Budget.
	 * @return bool True when complete.
	 * @throws RuntimeException If the file cannot be read.
	 */
	public function add_file( array &$st, $source, $name, Sicherung_Budget $budget ) {
		$this->prepare( $st );
		$res = $this->add_path( $st, $budget, $source, $name, 1 );
		if ( null === $res ) {
			throw new RuntimeException( 'Datei kann nicht ins Archiv: ' . $name );
		}
		return $res;
	}

	/**
	 * Adds files from the list until the budget is used up.
	 *
	 * @param array            $st     State.
	 * @param Sicherung_Budget $budget Budget.
	 * @param array            $extra  Extra files: entry name => absolute source path
	 *                                 (e.g. a wp-config.php above the WordPress folder).
	 * @return bool True when all files are in the archive.
	 * @throws RuntimeException On errors.
	 */
	public function run( array &$st, Sicherung_Budget $budget, array $extra = array() ) {
		if ( ! empty( $st['done'] ) ) {
			return true;
		}
		$this->prepare( $st );
		// phpcs:disable WordPress.WP.AlternativeFunctions
		$lh = fopen( $this->list, 'rb' );
		if ( ! $lh ) {
			throw new RuntimeException( 'Dateiliste kann nicht gelesen werden.' );
		}
		$first = true;
		while ( $first || ! $budget->exceeded() ) {
			$first = false;
			if ( is_array( $st['cur'] ) ) {
				// A large file from the list is not complete yet.
				$cur = $st['cur'];
				$res = $this->continue_large( $st, $budget, $cur['src'] );
				if ( ! $res ) {
					break;
				}
				$st['offset'] = $cur['next'];
				$st['bytes'] += $cur['size'];
				$st['files']++;
				continue;
			}
			fseek( $lh, (int) $st['offset'] );
			$line = fgets( $lh );
			if ( false === $line ) {
				$st['done'] = true;
				break;
			}
			$next = (int) $st['offset'] + strlen( $line );
			$rel  = rtrim( $line, "\n" );
			if ( '' === $rel ) {
				$st['offset'] = $next;
				continue;
			}
			if ( '/' === substr( $rel, -1 ) ) {
				$this->add_dir( $st, $rel );
				$st['offset'] = $next;
				continue;
			}
			$src = isset( $extra[ $rel ] ) ? $extra[ $rel ] : $this->root . '/' . $rel;
			$res = $this->add_path( $st, $budget, $src, $rel );
			if ( null === $res ) {
				$this->skip( $st, $rel );
				$st['offset'] = $next;
				continue;
			}
			if ( false === $res ) {
				$st['cur']['list'] = true;
				$st['cur']['next'] = $next;
				break;
			}
			$st['offset'] = $next;
			$st['bytes'] += (int) @filesize( $src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$st['files']++;
		}
		fclose( $lh );
		// phpcs:enable
		return ! empty( $st['done'] );
	}

	/**
	 * Writes the central directory and the end records.
	 *
	 * @param array $st State.
	 * @return void
	 * @throws RuntimeException On errors.
	 */
	public function finish( array &$st ) {
		if ( ! empty( $st['finished'] ) ) {
			return;
		}
		if ( is_array( $st['cur'] ) ) {
			throw new RuntimeException( 'Eine Datei ist noch nicht vollständig im Archiv.' );
		}
		$this->prepare( $st );
		$cd_offset = (int) $st['zip_size'];
		$cd_size   = (int) $st['cd_size'];
		$entries   = (int) $st['entries'];
		// phpcs:disable WordPress.WP.AlternativeFunctions
		rewind( $this->cd );
		while ( ! feof( $this->cd ) ) {
			$buf = fread( $this->cd, self::PIECE );
			if ( false === $buf ) {
				throw new RuntimeException( 'Inhaltsverzeichnis des Archivs kann nicht gelesen werden.' );
			}
			self::write( $this->fh, $buf );
		}
		// phpcs:enable
		$end  = $cd_offset + $cd_size;
		$tail = '';
		if ( $entries > 0xFFFE || $cd_size > 0xFFFFFFFE || $cd_offset > 0xFFFFFFFE ) {
			$tail .= pack( 'VPvvVVPPPP', 0x06064b50, 44, ( 3 << 8 ) | 45, 45, 0, 0, $entries, $entries, $cd_size, $cd_offset );
			$tail .= pack( 'VVPV', 0x07064b50, 0, $end, 1 );
		}
		$tail .= pack(
			'VvvvvVVv',
			0x06054b50,
			0,
			0,
			min( $entries, 0xFFFF ),
			min( $entries, 0xFFFF ),
			min( $cd_size, 0xFFFFFFFF ),
			min( $cd_offset, 0xFFFFFFFF ),
			0
		);
		self::write( $this->fh, $tail );
		fflush( $this->fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$st['zip_size'] = $end + strlen( $tail );
		$st['finished'] = true;
		$this->close();
		@unlink( $this->cd_path() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * CRC32 of two concatenated blocks (zlib's crc32_combine).
	 *
	 * @param int $crc1 CRC of the first block.
	 * @param int $crc2 CRC of the second block.
	 * @param int $len2 Length of the second block.
	 * @return int
	 */
	public static function crc32_combine( $crc1, $crc2, $len2 ) {
		$crc1 &= 0xFFFFFFFF;
		$crc2 &= 0xFFFFFFFF;
		if ( $len2 <= 0 ) {
			return $crc1;
		}
		if ( ! isset( self::$crc_ops[ $len2 ] ) ) {
			if ( count( self::$crc_ops ) > 16 ) {
				self::$crc_ops = array();
			}
			self::$crc_ops[ $len2 ] = self::zeros_operator( $len2 );
		}
		return self::gf2_times( self::$crc_ops[ $len2 ], $crc1 ) ^ $crc2;
	}

	/**
	 * Matrix that applies $len zero bytes to a CRC.
	 *
	 * @param int $len Length in bytes.
	 * @return array
	 */
	private static function zeros_operator( $len ) {
		// Operator for one zero bit.
		$odd    = array( 0xEDB88320 );
		$row    = 1;
		for ( $n = 1; $n < 32; $n++ ) {
			$odd[] = $row;
			$row <<= 1;
		}
		$even = self::gf2_square( $odd );  // 2 zero bits.
		$odd  = self::gf2_square( $even ); // 4 zero bits.
		// Identity.
		$result = array();
		for ( $n = 0; $n < 32; $n++ ) {
			$result[] = 1 << $n;
		}
		// Apply len * 8 zero bits: square the operator for each bit of len.
		while ( true ) {
			$even = self::gf2_square( $odd );
			if ( $len & 1 ) {
				$result = self::gf2_mul( $even, $result );
			}
			$len >>= 1;
			if ( 0 === $len ) {
				break;
			}
			$odd = self::gf2_square( $even );
			if ( $len & 1 ) {
				$result = self::gf2_mul( $odd, $result );
			}
			$len >>= 1;
			if ( 0 === $len ) {
				break;
			}
		}
		return $result;
	}

	/**
	 * Matrix times vector over GF(2).
	 *
	 * @param array $mat Matrix (32 columns).
	 * @param int   $vec Vector.
	 * @return int
	 */
	private static function gf2_times( array $mat, $vec ) {
		$sum = 0;
		$i   = 0;
		while ( $vec ) {
			if ( $vec & 1 ) {
				$sum ^= $mat[ $i ];
			}
			$vec >>= 1;
			$i++;
		}
		return $sum;
	}

	/**
	 * Square of a matrix.
	 *
	 * @param array $mat Matrix.
	 * @return array
	 */
	private static function gf2_square( array $mat ) {
		return self::gf2_mul( $mat, $mat );
	}

	/**
	 * Product a * b (apply b first, then a).
	 *
	 * @param array $a Matrix.
	 * @param array $b Matrix.
	 * @return array
	 */
	private static function gf2_mul( array $a, array $b ) {
		$out = array();
		for ( $n = 0; $n < 32; $n++ ) {
			$out[] = self::gf2_times( $a, $b[ $n ] );
		}
		return $out;
	}

	/**
	 * Records a skipped file.
	 *
	 * @param array  $st  State.
	 * @param string $rel Path.
	 * @return void
	 */
	private function skip( array &$st, $rel ) {
		$st['skipped_count']++;
		if ( count( $st['skipped'] ) < 200 ) {
			$st['skipped'][] = $rel;
		}
	}
}
