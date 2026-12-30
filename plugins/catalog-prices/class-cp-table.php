<?php
/**
 * Reads the first sheet of an .xlsx file or a .csv file, and writes a simple .xlsx. No outside libraries.
 */

defined( 'ABSPATH' ) || exit;

class CP_Table {
	const MAX_FILE = 5242880;   // 5 MB.
	const MAX_XML  = 52428800;  // 50 MB after unpacking.
	const MAX_ROWS = 20000;

	public static function read( $path, $name ) {
		if ( filesize( $path ) > self::MAX_FILE ) {
			return new WP_Error( 'size', cp_admin( 'Файл більший за 5 МБ.', 'The file is larger than 5 MB.' ) );
		}
		$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( 'xlsx' === $ext ) {
			return self::read_xlsx( $path );
		}
		if ( 'csv' === $ext ) {
			return self::read_csv( (string) file_get_contents( $path ) );
		}
		return new WP_Error( 'type', cp_admin( 'Потрібен файл .xlsx або .csv. Старий .xls відкрийте в Excel і збережіть як .xlsx.', 'An .xlsx or a .csv file is needed. Open an old .xls in Excel and save it as .xlsx.' ) );
	}

	public static function read_csv( $text ) {
		if ( ! mb_check_encoding( $text, 'UTF-8' ) ) {
			$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1251' ); // Excel on Windows saves Cyrillic CSV this way.
		}
		$text  = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		$first = strtok( $text, "\n" );
		$sep   = ',';
		foreach ( array( ';', "\t" ) as $s ) {
			$sep = substr_count( (string) $first, $s ) > substr_count( (string) $first, $sep ) ? $s : $sep;
		}
		$h = fopen( 'php://temp', 'r+' );
		fwrite( $h, $text );
		rewind( $h );
		$rows = array();
		while ( count( $rows ) < self::MAX_ROWS && false !== ( $r = fgetcsv( $h, 0, $sep, '"', '' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$rows[] = array_map( 'strval', $r );
		}
		fclose( $h );
		return $rows;
	}

	private static function part( $zip, $name ) {
		$s = $zip->statName( $name );
		if ( ! $s ) {
			return '';
		}
		return $s['size'] > self::MAX_XML ? false : (string) $zip->getFromName( $name );
	}

	private static function xml( $text ) {
		// A spreadsheet never needs a DOCTYPE; refusing it closes entity tricks.
		if ( false === $text || '' === $text || false !== stripos( substr( $text, 0, 2000 ), '<!DOCTYPE' ) ) {
			return null;
		}
		$old = libxml_use_internal_errors( true );
		$x   = simplexml_load_string( $text, 'SimpleXMLElement', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		return $x ? $x : null;
	}

	/** Text of a <si> or <is> element: plain or made of formatted pieces. */
	private static function text( $si ) {
		$t = isset( $si->t ) ? (string) $si->t : '';
		foreach ( $si->r as $r ) {
			$t .= (string) $r->t;
		}
		return $t;
	}

	private static function column( $ref ) {
		$n = 0;
		foreach ( str_split( preg_replace( '/[^A-Z]/', '', $ref ) ) as $c ) {
			$n = $n * 26 + ord( $c ) - 64;
		}
		return $n - 1;
	}

	public static function read_xlsx( $path ) {
		$broken = new WP_Error( 'broken', cp_admin( 'Не вдалося прочитати файл. Збережіть його в Excel ще раз як .xlsx.', 'The file could not be read. Save it in Excel again as .xlsx.' ) );
		$zip    = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return $broken;
		}
		$strings = array();
		$x       = self::xml( self::part( $zip, 'xl/sharedStrings.xml' ) );
		if ( $x ) {
			foreach ( $x->si as $si ) {
				$strings[] = self::text( $si );
			}
		}
		$sheet = self::xml( self::part( $zip, self::first_sheet( $zip ) ) );
		$zip->close();
		if ( ! $sheet || ! isset( $sheet->sheetData ) ) {
			return $broken;
		}
		$rows = array();
		foreach ( $sheet->sheetData->row as $row ) {
			$n = isset( $row['r'] ) ? (int) $row['r'] - 1 : count( $rows );
			if ( $n >= self::MAX_ROWS ) {
				break;
			}
			$cells = array();
			foreach ( $row->c as $c ) {
				$col = isset( $c['r'] ) ? self::column( (string) $c['r'] ) : count( $cells );
				$t   = (string) $c['t'];
				$v   = (string) $c->v;
				if ( 's' === $t ) {
					$v = isset( $strings[ (int) $v ] ) ? $strings[ (int) $v ] : '';
				} elseif ( 'inlineStr' === $t ) {
					$v = self::text( $c->is );
				} elseif ( is_numeric( $v ) ) {
					$v = rtrim( rtrim( number_format( (float) $v, 4, '.', '' ), '0' ), '.' );
				}
				$cells[ $col ] = $v;
			}
			$rows[ $n ] = $cells;
		}
		return $rows;
	}

	private static function first_sheet( $zip ) {
		$book = self::xml( self::part( $zip, 'xl/workbook.xml' ) );
		$rels = self::xml( self::part( $zip, 'xl/_rels/workbook.xml.rels' ) );
		if ( $book && $rels && isset( $book->sheets->sheet[0] ) ) {
			$id = (string) $book->sheets->sheet[0]->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' )->id;
			foreach ( $rels->Relationship as $r ) {
				if ( (string) $r['Id'] === $id ) {
					$t = (string) $r['Target'];
					return '/' === $t[0] ? ltrim( $t, '/' ) : 'xl/' . $t;
				}
			}
		}
		return 'xl/worksheets/sheet1.xml';
	}

	/** Bytes of a small .xlsx with one sheet. */
	public static function xlsx( $rows ) {
		$xml = '';
		foreach ( array_values( $rows ) as $i => $row ) {
			$xml .= '<row r="' . ( $i + 1 ) . '">';
			foreach ( array_values( $row ) as $c => $v ) {
				$ref  = chr( 65 + $c ) . ( $i + 1 );
				$xml .= is_numeric( $v ) ? "<c r=\"$ref\"><v>" . ( 0 + $v ) . '</v></c>'
					: "<c r=\"$ref\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . htmlspecialchars( (string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</t></is></c>';
			}
			$xml .= '</row>';
		}
		$head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
		$main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
		$rel  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
		$tmp  = tempnam( get_temp_dir(), 'cp' );
		$zip  = new ZipArchive();
		$zip->open( $tmp, ZipArchive::OVERWRITE );
		$zip->addFromString( '[Content_Types].xml', $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>' );
		$zip->addFromString( '_rels/.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
		$zip->addFromString( 'xl/workbook.xml', $head . '<workbook xmlns="' . $main . '" xmlns:r="' . $rel . '"><sheets><sheet name="Prices" sheetId="1" r:id="rId1"/></sheets></workbook>' );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/></Relationships>' );
		$zip->addFromString( 'xl/worksheets/sheet1.xml', $head . '<worksheet xmlns="' . $main . '"><cols><col min="1" max="1" width="14" customWidth="1"/><col min="2" max="2" width="46" customWidth="1"/><col min="3" max="5" width="14" customWidth="1"/></cols><sheetData>' . $xml . '</sheetData></worksheet>' );
		$zip->close();
		$bytes = (string) file_get_contents( $tmp );
		unlink( $tmp );
		return $bytes;
	}
}
