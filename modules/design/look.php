<?php
/**
 * Look of the screens: list of settings, validation, presets and colors. The admin needs it with the module disabled too.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Ready-made presets. Theme colors complete the site preset. */
const PORTICO_LOOK_SETS = array(
	'dark'  => array(
		'bg'             => '#0a0f16',
		'panel'          => '#101823',
		'field'          => '#0a0f16',
		'text'           => '#e6edf5',
		'muted'          => '#a3b3c5',
		'hair'           => '#263548',
		'control'        => '#7489a1',
		'accent'         => '#3fe0f0',
		'on-accent'      => '#06222a',
		'error'          => '#ff9a9a',
		'ring'           => '#35506b',
		'radius'         => 10,
		'control_radius' => 6,
		'font'           => 'system',
		'caption'        => 'mono',
	),
	'light' => array(
		'bg'             => '#e9eff3',
		'panel'          => '#ffffff',
		'field'          => '#ffffff',
		'text'           => '#13202b',
		'muted'          => '#4a5c6b',
		'hair'           => '#c9d5de',
		'control'        => '#6b7f8f',
		'accent'         => '#00687a',
		'on-accent'      => '#ffffff',
		'error'          => '#b3261e',
		'ring'           => '#a9bcc9',
		'radius'         => 10,
		'control_radius' => 6,
		'font'           => 'system',
		'caption'        => 'mono',
	),
	'site'  => array(
		'panel'          => '#ffffff',
		'text'           => '#1e1e1e',
		'accent'         => '#00687a',
		'error'          => '#b3261e',
		'radius'         => 4,
		'control_radius' => 4,
		'font'           => 'site',
		'caption'        => 'site',
	),
);

/** Fonts already present on the device. */
const PORTICO_LOOK_FONTS = array(
	'system' => '"Segoe UI Variable Text", "Segoe UI", system-ui, sans-serif',
	'serif'  => 'Charter, "Iowan Old Style", Cambria, Georgia, serif',
	'mono'   => 'ui-monospace, "Cascadia Mono", "SF Mono", menlo, consolas, monospace',
);

/**
 * Look settings. An empty color and an empty radius come from the preset.
 *
 * @return array<string, array> Key => type, default value and limits, as in module fields.
 */
function portico_look_fields() {
	$select = static fn( ...$choices ) => array(
		'type'    => 'select',
		'default' => $choices[0],
		'choices' => $choices,
	);
	$number = static fn( $value, $min, $max ) => array(
		'type'    => 'number',
		'default' => $value,
		'min'     => $min,
		'max'     => $max,
	);
	$plain  = static fn( $type, $value = '' ) => array(
		'type'    => $type,
		'default' => $value,
	);

	return array(
		'preset'         => $select( 'dark', 'light', 'site' ),
		'logo'           => $select( 'auto', 'image', 'none' ),
		'logo_id'        => $plain( 'image', 0 ),
		'logo_size'      => $number( 64, 32, 160 ),
		'bg_type'        => $select( 'color', 'gradient', 'image' ),
		'bg_end'         => $plain( 'color' ),
		'bg_angle'       => $number( 160, 0, 360 ),
		'bg_image'       => $plain( 'image', 0 ),
		'bg_veil'        => $number( 40, 0, 90 ),
		'rings'          => $plain( 'bool', true ),
		'layout'         => $select( 'split', 'single' ),
		'order'          => $select( 'brand', 'form' ),
		'scheme'         => $select( 'set', 'auto' ),
		'bg'             => $plain( 'color' ),
		'panel'          => $plain( 'color' ),
		'text'           => $plain( 'color' ),
		'accent'         => $plain( 'color' ),
		'show_name'      => $plain( 'bool', true ),
		'name'           => $plain( 'text' ),
		'tagline'        => $plain( 'textarea' ),
		'note'           => $plain( 'textarea' ),
		'inputs'         => $select( 'box', 'line' ),
		'button'         => $select( 'fill', 'outline' ),
		'control_radius' => $number( '', 0, 32 ),
		'radius'         => $number( '', 0, 32 ),
		'font'           => $select( 'preset', 'system', 'serif', 'mono', 'site' ),
	);
}

/**
 * Labels of the look settings.
 *
 * @return array<string, array> Key => label, help, choices.
 */
function portico_look_labels() {
	return array(
		'preset'         => array(
			'label'   => __( 'Ready-made set', 'portico-login' ),
			'choices' => array(
				'dark'  => __( 'Dark', 'portico-login' ),
				'light' => __( 'Light', 'portico-login' ),
				'site'  => __( 'Site colors', 'portico-login' ),
			),
		),
		'logo'           => array(
			'label'   => __( 'Logo', 'portico-login' ),
			'choices' => array(
				'auto'  => __( 'Site logo or icon', 'portico-login' ),
				'image' => __( 'Another image', 'portico-login' ),
				'none'  => __( 'No logo', 'portico-login' ),
			),
		),
		'logo_id'        => array( 'label' => __( 'Logo image', 'portico-login' ) ),
		'logo_size'      => array( 'label' => __( 'Logo height, px', 'portico-login' ) ),
		'bg_type'        => array(
			'label'   => __( 'Background', 'portico-login' ),
			'choices' => array(
				'color'    => __( 'Color', 'portico-login' ),
				'gradient' => __( 'Gradient', 'portico-login' ),
				'image'    => __( 'Image', 'portico-login' ),
			),
		),
		'bg_end'         => array(
			'label' => __( 'Second gradient color', 'portico-login' ),
			'help'  => __( 'The first one is the background color.', 'portico-login' ),
		),
		'bg_angle'       => array( 'label' => __( 'Gradient angle, degrees', 'portico-login' ) ),
		'bg_image'       => array( 'label' => __( 'Background image', 'portico-login' ) ),
		'bg_veil'        => array(
			'label' => __( 'Image veil, %', 'portico-login' ),
			'help'  => __( 'How much of the background color covers the image.', 'portico-login' ),
		),
		'rings'          => array( 'label' => __( 'Lock rings around the logo', 'portico-login' ) ),
		'layout'         => array(
			'label'   => __( 'Sections', 'portico-login' ),
			'choices' => array(
				'split'  => __( 'Two sections', 'portico-login' ),
				'single' => __( 'One column', 'portico-login' ),
			),
		),
		'order'          => array(
			'label'   => __( 'Order', 'portico-login' ),
			'help'    => __( 'On a phone the logo is always above the form.', 'portico-login' ),
			'choices' => array(
				'brand' => __( 'Logo first, then the form', 'portico-login' ),
				'form'  => __( 'Form first, then the logo', 'portico-login' ),
			),
		),
		'scheme'         => array(
			'label'   => __( 'Color scheme', 'portico-login' ),
			'help'    => __( 'By device: visitors with the other theme get the opposite set with your accent color.', 'portico-login' ),
			'choices' => array(
				'set'  => __( 'Same for everyone', 'portico-login' ),
				'auto' => __( 'As on the visitor’s device', 'portico-login' ),
			),
		),
		'bg'             => array( 'label' => __( 'Background color', 'portico-login' ) ),
		'panel'          => array( 'label' => __( 'Form color', 'portico-login' ) ),
		'text'           => array( 'label' => __( 'Text color', 'portico-login' ) ),
		'accent'         => array(
			'label' => __( 'Button and link color', 'portico-login' ),
			'help'  => __( 'Empty colors come from the set. A color that is hard to read is made darker or lighter.', 'portico-login' ),
		),
		'show_name'      => array( 'label' => __( 'Show the name and description', 'portico-login' ) ),
		'name'           => array(
			'label' => __( 'Name', 'portico-login' ),
			'help'  => __( 'Empty — the site title.', 'portico-login' ),
		),
		'tagline'        => array(
			'label' => __( 'Description', 'portico-login' ),
			'help'  => __( 'Shown when there is room for two sections. Empty — the site tagline.', 'portico-login' ),
		),
		'note'           => array(
			'label' => __( 'Text under the form', 'portico-login' ),
			'help'  => __( 'For example, how to contact support.', 'portico-login' ),
		),
		'inputs'         => array(
			'label'   => __( 'Fields', 'portico-login' ),
			'choices' => array(
				'box'  => __( 'Frame', 'portico-login' ),
				'line' => __( 'Line below', 'portico-login' ),
			),
		),
		'button'         => array(
			'label'   => __( 'Button', 'portico-login' ),
			'choices' => array(
				'fill'    => __( 'Filled', 'portico-login' ),
				'outline' => __( 'Outline', 'portico-login' ),
			),
		),
		'control_radius' => array( 'label' => __( 'Corner radius of fields and the button, px', 'portico-login' ) ),
		'radius'         => array( 'label' => __( 'Corner radius of the form, px', 'portico-login' ) ),
		'font'           => array(
			'label'   => __( 'Font', 'portico-login' ),
			'help'    => __( 'Fonts of the device or the theme; nothing is loaded from other services.', 'portico-login' ),
			'choices' => array(
				'preset' => __( 'From the set', 'portico-login' ),
				'system' => __( 'System', 'portico-login' ),
				'serif'  => __( 'Serif', 'portico-login' ),
				'mono'   => __( 'Monospace', 'portico-login' ),
				'site'   => __( 'Site font', 'portico-login' ),
			),
		),
	);
}

/**
 * Validates look settings by type. Drops unknown keys, fills missing ones with defaults.
 *
 * @param array $raw Values, unslashed.
 * @return array|WP_Error Clean values or an error with all wrong fields.
 */
function portico_sanitize_look( array $raw ) {
	$look   = array();
	$errors = array();

	foreach ( portico_look_fields() as $key => $field ) {
		if ( ! array_key_exists( $key, $raw ) || ( '' === $raw[ $key ] && '' === $field['default'] ) ) {
			$look[ $key ] = $field['default'];
			continue;
		}

		if ( 'image' === $field['type'] ) {
			$value = is_scalar( $raw[ $key ] ) ? absint( $raw[ $key ] ) : 0;
			if ( $value && ! wp_attachment_is_image( $value ) && 'image/svg+xml' !== get_post_mime_type( $value ) ) {
				$value = new WP_Error( 'portico_image', __( 'Choose an image from the media library.', 'portico-login' ) );
			}
		} else {
			$value = portico_sanitize( $field, $raw[ $key ] );
		}

		if ( is_wp_error( $value ) ) {
			$errors[] = portico_look_labels()[ $key ]['label'] . ': ' . $value->get_error_message();
			continue;
		}
		$look[ $key ] = in_array( $field['type'], array( 'text', 'textarea' ), true ) ? mb_substr( $value, 0, 400 ) : $value;
	}

	return $errors ? new WP_Error( 'portico_look', implode( ' ', $errors ) ) : $look;
}

/**
 * Validates the `look` field from the form. Not submitted means the module was disabled, the look stays the same.
 *
 * @param mixed $raw Form value.
 * @return array|WP_Error
 */
function portico_sanitize_look_field( $raw ) {
	return is_array( $raw ) ? portico_sanitize_look( $raw ) : portico_look();
}

/**
 * Saved look.
 *
 * @return array
 */
function portico_look() {
	return array_merge( wp_list_pluck( portico_look_fields(), 'default' ), (array) portico_get( 'design', 'look' ) );
}

/**
 * Preset with theme colors: background, text, button, radius and font from theme.json.
 *
 * @param string $set dark, light, site.
 * @return array
 */
function portico_look_set( $set ) {
	$values = PORTICO_LOOK_SETS[ $set ];
	if ( 'site' !== $set ) {
		return $values;
	}

	$styles = wp_get_global_styles( array(), array( 'transforms' => array( 'resolve-variables' ) ) );
	$button = $styles['elements']['button'] ?? array();
	$colors = array(
		'panel'  => $styles['color']['background'] ?? '',
		'text'   => $styles['color']['text'] ?? '',
		'accent' => $button['color']['background'] ?? '',
	);
	foreach ( $colors as $key => $color ) {
		$values[ $key ] = sanitize_hex_color( is_string( $color ) ? $color : '' ) ?: $values[ $key ]; // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- fallback value.
	}

	$radius = $button['border']['radius'] ?? '';
	if ( is_string( $radius ) && preg_match( '/^(\d{1,3})px$/', $radius, $match ) ) {
		$values['control_radius'] = min( 32, (int) $match[1] );
		$values['radius']         = min( 16, (int) $match[1] );
	}

	return $values;
}

/**
 * Final colors and sizes: the preset, custom values on top, the rest calculated. An unreadable color is shifted.
 *
 * @param array  $look Look.
 * @param string $set  Preset.
 * @return array
 */
function portico_look_palette( array $look, $set ) {
	$base = portico_look_set( $set );
	// The opposite preset takes only the accent: the custom background and text are matched to the main one.
	$keys = $set === $look['preset'] ? array( 'bg', 'panel', 'text', 'accent' ) : array( 'accent' );
	$own  = array_filter( array_intersect_key( $look, array_flip( $keys ) ) );
	$c    = array_merge( $base, $own );

	if ( ! isset( $c['bg'] ) ) {
		$c['bg'] = portico_color_mix( $c['panel'], $c['text'], 0.05 );
	}
	if ( array_diff_key( $own, array( 'accent' => 1 ) ) || ! isset( $c['muted'] ) ) {
		$c['field']   = $c['panel'];
		$c['text']    = portico_color_readable( $c['text'], array( $c['panel'] ), 7 );
		$c['muted']   = portico_color_mix( $c['text'], $c['panel'], 0.18 );
		$c['hair']    = portico_color_mix( $c['panel'], $c['text'], 0.14 );
		$c['control'] = portico_color_mix( $c['panel'], $c['text'], 0.68 );
		$c['ring']    = portico_color_mix( $c['bg'], portico_color_opposite( array( $c['bg'] ) ), 0.22 );
	}

	$end   = $set === $look['preset'] && 'gradient' === $look['bg_type'] && '' !== $look['bg_end'] ? $look['bg_end'] : $c['bg'];
	$backs = array( $c['bg'], $end );

	$c['bg-end']         = $end;
	$c['bg-text']        = portico_color_readable( $c['text'], $backs, 4.5 );
	$c['bg-muted']       = portico_color_readable( $c['muted'], $backs, 4.5 );
	$c['accent']         = portico_color_readable( $c['accent'], array( $c['panel'] ), 4.6 );
	$c['bg-accent']      = portico_color_readable( $c['accent'], $backs, 4.5 );
	$c['on-accent']      = ! isset( $own['accent'] ) && isset( $base['on-accent'] ) ? $base['on-accent'] : portico_color_opposite( array( $c['accent'] ) );
	$c['error']          = portico_color_readable( $c['error'], array( $c['panel'], $c['field'] ), 4.5 );
	$c['control']        = portico_color_readable( $c['control'], array( $c['panel'], $c['field'] ), 3 );
	$c['dark']           = portico_color_luminance( $c['panel'] ) < 0.2;
	$c['glow']           = (int) ( 'dark' === $set && $c['dark'] );
	$c['radius']         = '' === $look['radius'] ? $c['radius'] : $look['radius'];
	$c['control_radius'] = '' === $look['control_radius'] ? $c['control_radius'] : $look['control_radius'];
	$c['font']           = 'preset' === $look['font'] ? $c['font'] : $look['font'];
	$c['caption']        = 'preset' === $look['font'] ? $c['caption'] : $look['font'];

	return $c;
}
