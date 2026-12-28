<?php
/**
 * Color calculation: WCAG contrast and picking a shade readable on a given background.
 * Colors are only #rgb and #rrggbb, the calling code validates them.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Color channels.
 *
 * @param string $hex Color.
 * @return int[] Red, green, blue: 0–255.
 */
function portico_color_rgb( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	return array_map( 'hexdec', str_split( $hex, 2 ) );
}

/**
 * Relative luminance.
 *
 * @param string $hex Color.
 * @return float From 0 to 1.
 */
function portico_color_luminance( $hex ) {
	$parts = array_map(
		static function ( $value ) {
			$value /= 255;
			return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		},
		portico_color_rgb( $hex )
	);

	return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
}

/**
 * Lowest contrast of a color against a set of backgrounds.
 *
 * @param string   $hex   Color.
 * @param string[] $backs Backgrounds.
 * @return float From 1 to 21.
 */
function portico_color_contrast( $hex, array $backs ) {
	$own = portico_color_luminance( $hex );

	return min(
		array_map(
			static function ( $back ) use ( $own ) {
				$other = portico_color_luminance( $back );
				return ( max( $own, $other ) + 0.05 ) / ( min( $own, $other ) + 0.05 );
			},
			$backs
		)
	);
}

/**
 * Mixes two colors.
 *
 * @param string $from  First color.
 * @param string $to    Second color.
 * @param float  $share Share of the second one: 0–1.
 * @return string
 */
function portico_color_mix( $from, $to, $share ) {
	$to  = portico_color_rgb( $to );
	$hex = '#';
	foreach ( portico_color_rgb( $from ) as $i => $value ) {
		$hex .= sprintf( '%02x', (int) round( $value * ( 1 - $share ) + $to[ $i ] * $share ) );
	}

	return $hex;
}

/**
 * White or black, whichever is more visible on these backgrounds.
 *
 * @param string[] $backs Backgrounds.
 * @return string
 */
function portico_color_opposite( array $backs ) {
	return portico_color_contrast( '#ffffff', $backs ) >= portico_color_contrast( '#000000', $backs ) ? '#ffffff' : '#000000';
}

/**
 * Shifts a color toward white or black until the contrast is sufficient.
 *
 * @param string   $hex   Color.
 * @param string[] $backs Backgrounds it stands on.
 * @param float    $min   Required contrast: 4.5 for text, 3 for borders.
 * @return string
 */
function portico_color_readable( $hex, array $backs, $min ) {
	$target = portico_color_opposite( $backs );
	for ( $share = 0; $share < 1; $share += 0.02 ) {
		$color = portico_color_mix( $hex, $target, $share );
		if ( portico_color_contrast( $color, $backs ) >= $min ) {
			return $color;
		}
	}

	return $target;
}
