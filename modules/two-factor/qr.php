<?php
/**
 * QR code in SVG without external services: byte mode, correction level M, versions 1–20, mask 0 (ISO/IEC 18004).
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * SVG with a QR code.
 *
 * @param string $text  Content, up to 666 bytes.
 * @param string $label Label for screen readers.
 * @return string An empty string when the content is too long.
 */
function portico_qr_svg( $text, $label ) {
	$rows = portico_qr_matrix( $text );
	if ( ! $rows ) {
		return '';
	}

	$size = count( $rows );
	$path = '';
	foreach ( $rows as $y => $row ) {
		preg_match_all( '/1+/', implode( '', $row ), $runs, PREG_OFFSET_CAPTURE );
		foreach ( $runs[0] as $run ) {
			$path .= sprintf( 'M%d %dh%dv1h-%dz', $run[1], $y, strlen( $run[0] ), strlen( $run[0] ) );
		}
	}

	// The margin around the code is 4 modules, the camera cannot find the code without it.
	return sprintf(
		'<svg class="portico__qr" xmlns="http://www.w3.org/2000/svg" viewBox="-4 -4 %1$d %1$d" role="img" aria-label="%2$s" shape-rendering="crispEdges"><path fill="#fff" d="M-4-4h%1$dv%1$dh-%1$dz"/><path fill="#000" d="%3$s"/></svg>',
		$size + 8,
		esc_attr( $label ),
		$path
	);
}

/**
 * Code modules by rows: 1 is dark, 0 is light.
 *
 * @param string $text Content.
 * @return array<int, array<int, int>> An empty array when the content is too long.
 */
function portico_qr_matrix( $text ) {
	// For versions 1–20: correction bytes per block and number of blocks.
	$ecc_sizes = array( 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26 );
	$ecc_count = array( 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16 );

	for ( $version = 1; $version <= 20; $version++ ) {
		$total    = intdiv( portico_qr_data_modules( $version ), 8 );
		$ecc      = $ecc_sizes[ $version - 1 ];
		$blocks   = $ecc_count[ $version - 1 ];
		$capacity = $total - $ecc * $blocks;
		$bits     = '0100' . str_pad( decbin( strlen( $text ) ), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT );
		if ( strlen( $bits ) + 8 * strlen( $text ) <= 8 * $capacity ) {
			break;
		}
	}
	if ( $version > 20 ) {
		return array();
	}

	foreach ( str_split( $text ) as $char ) {
		$bits .= str_pad( decbin( ord( $char ) ), 8, '0', STR_PAD_LEFT );
	}
	$bits .= str_repeat( '0', min( 4, 8 * $capacity - strlen( $bits ) ) );
	$bits  = str_pad( $bits, (int) ceil( strlen( $bits ) / 8 ) * 8, '0' );
	$data  = array_map( 'bindec', str_split( $bits, 8 ) );
	for ( $i = count( $data ), $pad = 0xEC; $i < $capacity; $i++, $pad ^= 0xEC ^ 0x11 ) {
		$data[] = $pad;
	}

	return portico_qr_draw( $version, portico_qr_interleave( $data, $total, $blocks, $ecc ) );
}

/**
 * Number of modules taken by data and correction in a version.
 *
 * @param int $version Version.
 * @return int
 */
function portico_qr_data_modules( $version ) {
	$count = ( 16 * $version + 128 ) * $version + 64;
	if ( $version >= 2 ) {
		$align  = intdiv( $version, 7 ) + 2;
		$count -= ( 25 * $align - 10 ) * $align - 55;
	}

	return $version >= 7 ? $count - 36 : $count;
}

/**
 * Splits the data into blocks, adds Reed–Solomon correction and interleaves them.
 *
 * @param int[] $data   Data bytes.
 * @param int   $total  Total bytes in the code.
 * @param int   $blocks Number of blocks.
 * @param int   $ecc    Correction bytes per block.
 * @return int[]
 */
function portico_qr_interleave( array $data, $total, $blocks, $ecc ) {
	$divisor = array_fill( 0, $ecc, 0 );

	$divisor[ $ecc - 1 ] = 1;
	$root                = 1;
	for ( $i = 0; $i < $ecc; $i++ ) {
		for ( $j = 0; $j < $ecc; $j++ ) {
			$divisor[ $j ] = portico_qr_multiply( $divisor[ $j ], $root ) ^ ( $divisor[ $j + 1 ] ?? 0 );
		}
		$root = portico_qr_multiply( $root, 2 );
	}

	$short  = intdiv( $total, $blocks ) - $ecc;
	$long   = $total % $blocks;
	$parts  = array();
	$checks = array();
	for ( $i = 0; $i < $blocks; $i++ ) {
		$part = array_splice( $data, 0, $short + ( $i >= $blocks - $long ? 1 : 0 ) );
		$rest = array_fill( 0, $ecc, 0 );
		foreach ( $part as $byte ) {
			$factor = $byte ^ array_shift( $rest );
			$rest[] = 0;
			foreach ( $divisor as $j => $value ) {
				$rest[ $j ] ^= portico_qr_multiply( $value, $factor );
			}
		}
		$parts[]  = $part;
		$checks[] = $rest;
	}

	$result = array();
	foreach ( array( $parts, $checks ) as $group ) {
		$longest = max( array_map( 'count', $group ) );

		for ( $i = 0; $i < $longest; $i++ ) {
			foreach ( $group as $block ) {
				if ( isset( $block[ $i ] ) ) {
					$result[] = $block[ $i ];
				}
			}
		}
	}

	return $result;
}

/**
 * Multiplication in GF(256) with the polynomial 0x11D.
 *
 * @param int $a Factor.
 * @param int $b Factor.
 * @return int
 */
function portico_qr_multiply( $a, $b ) {
	$result = 0;
	for ( $i = 7; $i >= 0; $i-- ) {
		$result  = ( $result << 1 ) ^ ( ( $result >> 7 ) * 0x11D );
		$result ^= ( ( $b >> $i ) & 1 ) * $a;
	}

	return $result;
}

/**
 * Places the function patterns and data.
 *
 * @param int   $version Version.
 * @param int[] $bytes   Data and correction bytes.
 * @return array<int, array<int, int>>
 */
function portico_qr_draw( $version, array $bytes ) {
	$size = 4 * $version + 17;
	$rows = array();

	for ( $i = 0; $i < $size; $i++ ) {
		$rows[6][ $i ] = 1 - $i % 2;
		$rows[ $i ][6] = 1 - $i % 2;
	}

	// Three large squares with a white border.
	foreach ( array( array( 3, 3 ), array( $size - 4, 3 ), array( 3, $size - 4 ) ) as $center ) {
		for ( $y = -4; $y <= 4; $y++ ) {
			for ( $x = -4; $x <= 4; $x++ ) {
				$at = array( $center[0] + $x, $center[1] + $y );
				if ( min( $at ) >= 0 && max( $at ) < $size ) {
					$rows[ $at[1] ][ $at[0] ] = in_array( max( abs( $x ), abs( $y ) ), array( 2, 4 ), true ) ? 0 : 1;
				}
			}
		}
	}

	// Small alignment squares.
	$places = array();
	if ( $version > 1 ) {
		$count = intdiv( $version, 7 ) + 2;
		$gap   = 2 * (int) ceil( ( 4 * $version + 4 ) / ( 2 * $count - 2 ) );
		for ( $i = 0; $i < $count - 1; $i++ ) {
			$places[] = $size - 7 - $i * $gap;
		}
		$places[] = 6;
	}
	$last = $size - 7;
	foreach ( $places as $cy ) {
		foreach ( $places as $cx ) {
			if ( in_array( array( $cx, $cy ), array( array( 6, 6 ), array( 6, $last ), array( $last, 6 ) ), true ) ) {
				continue;
			}
			for ( $y = -2; $y <= 2; $y++ ) {
				for ( $x = -2; $x <= 2; $x++ ) {
					$rows[ $cy + $y ][ $cx + $x ] = 1 === max( abs( $x ), abs( $y ) ) ? 0 : 1;
				}
			}
		}
	}

	// Format information: correction level M and mask 0 always give 0x5412.
	for ( $i = 0; $i < 15; $i++ ) {
		$bit = ( 0x5412 >> $i ) & 1;
		if ( $i < 8 ) {
			$rows[ $i < 6 ? $i : $i + 1 ][8] = $bit;
			$rows[8][ $size - 1 - $i ]       = $bit;
		} else {
			$rows[8][ 8 === $i ? 7 : 14 - $i ] = $bit;
			$rows[ $size - 15 + $i ][8]        = $bit;
		}
	}
	$rows[ $size - 8 ][8] = 1;

	if ( $version >= 7 ) {
		$rest = $version;
		for ( $i = 0; $i < 12; $i++ ) {
			$rest = ( $rest << 1 ) ^ ( ( $rest >> 11 ) * 0x1F25 );
		}
		for ( $i = 0; $i < 18; $i++ ) {
			$bit = ( ( $version << 12 | $rest ) >> $i ) & 1;
			$a   = $size - 11 + $i % 3;
			$b   = intdiv( $i, 3 );

			$rows[ $b ][ $a ] = $bit;
			$rows[ $a ][ $b ] = $bit;
		}
	}

	// Data zigzags in two-column strips from right to left, mask 0 is a checkerboard.
	$index = 0;
	for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
		if ( 6 === $right ) {
			$right = 5;
		}
		for ( $i = 0; $i < $size; $i++ ) {
			$y = 0 === ( ( $right + 1 ) & 2 ) ? $size - 1 - $i : $i;
			foreach ( array( $right, $right - 1 ) as $x ) {
				if ( isset( $rows[ $y ][ $x ] ) ) {
					continue;
				}
				$bit = ( ( $bytes[ $index >> 3 ] ?? 0 ) >> ( 7 - ( $index & 7 ) ) ) & 1;
				++$index;
				$rows[ $y ][ $x ] = $bit ^ ( 0 === ( $x + $y ) % 2 ? 1 : 0 );
			}
		}
	}

	ksort( $rows );
	foreach ( $rows as &$row ) {
		ksort( $row );
	}

	return $rows;
}
