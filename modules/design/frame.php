<?php
/**
 * Screen frame: brand with lock rings, site name and a place for the form. Adapts to the container width.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Lock rings: radius and half of the gap in degrees. */
const PORTICO_RINGS = array(
	array( 92, 17 ),
	array( 150, 11 ),
	array( 224, 8 ),
	array( 318, 6 ),
);

/**
 * Enqueues the frame styles and look values.
 *
 * @param array|null $look Look; null for the saved one.
 */
function portico_design_enqueue( $look = null ) {
	portico_enqueue_screens();
	wp_enqueue_style( 'portico-design', plugins_url( 'design.css', __FILE__ ), array( 'portico' ), (string) filemtime( __DIR__ . '/design.css' ) );
	wp_add_inline_style( 'portico-design', portico_design_css( $look ?? portico_look() ) );
}

/**
 * Frame variables. Only validated colors, numbers and fonts from the list get here.
 *
 * @param array $look Look.
 * @return string
 */
function portico_design_css( array $look ) {
	$css = portico_design_vars( $look, $look['preset'] );
	if ( 'auto' === $look['scheme'] ) {
		$other = 'dark' === $look['preset'] ? 'light' : 'dark';
		$css  .= "@media (prefers-color-scheme:$other){" . portico_design_vars( $look, $other ) . '}';
	}

	return $css;
}

/**
 * Frame variables for one preset.
 *
 * @param array  $look Look.
 * @param string $set  Preset.
 * @return string
 */
function portico_design_vars( array $look, $set ) {
	$c    = portico_look_palette( $look, $set );
	$vars = array(
		'radius'         => (int) $c['radius'] . 'px',
		'control-radius' => (int) $c['control_radius'] . 'px',
		'font'           => portico_design_font( $c['font'] ),
		'caption'        => portico_design_font( $c['caption'] ),
		'glow'           => $c['glow'],
		'logo'           => (int) $look['logo_size'] . 'px',
		'angle'          => (int) $look['bg_angle'] . 'deg',
		'photo'          => ( 100 - (int) $look['bg_veil'] ) . '%',
		'plate'          => 'transparent',
		'cover'          => 'gradient' === $look['bg_type'] ? 'transparent' : $c['bg'],
	);
	// The site logo is drawn for the site background: on a background of different lightness it needs a backing.
	$site = portico_look_set( 'site' )['panel'];
	if ( 'auto' === $look['logo'] && portico_color_contrast( $site, array( $c['bg'] ) ) > 3 ) {
		$vars['plate'] = $site;
	}
	foreach ( array( 'bg', 'bg-end', 'bg-text', 'bg-muted', 'bg-accent', 'panel', 'field', 'text', 'muted', 'hair', 'control', 'accent', 'on-accent', 'error', 'ring' ) as $name ) {
		$vars[ $name ] = $c[ $name ];
	}

	$css = 'color-scheme:' . ( $c['dark'] ? 'dark' : 'light' ) . ';';
	foreach ( $vars as $name => $value ) {
		$css .= "--portico-frame-$name:$value;";
	}

	return ".portico-frame{{$css}}";
}

/**
 * Font family for CSS.
 *
 * @param string $font system, serif, mono, site.
 * @return string
 */
function portico_design_font( $font ) {
	if ( 'site' !== $font ) {
		return PORTICO_LOOK_FONTS[ $font ];
	}

	$family = wp_get_global_styles( array( 'typography', 'fontFamily' ), array( 'transforms' => array( 'resolve-variables' ) ) );

	return is_string( $family ) && preg_match( '/^[\p{L}\p{N}\s,"\'-]+$/u', $family ) ? $family : PORTICO_LOOK_FONTS['system'];
}

/**
 * Outputs @font-face of the theme font if it is chosen. Skips files from other domains.
 *
 * @param array|null $look Look; null for the saved one.
 */
function portico_design_print_fonts( $look = null ) {
	$look ??= portico_look();
	if ( 'site' !== $look['font'] && ! ( 'preset' === $look['font'] && 'site' === $look['preset'] ) ) {
		return;
	}

	$family = portico_design_font( 'site' );
	$fonts  = array();
	foreach ( WP_Font_Face_Resolver::get_fonts_from_theme_json() as $faces ) {
		foreach ( $faces as $face ) {
			$name  = trim( $face['font-family'] ?? '', '"\' ' );
			$hosts = array_unique( array_map( 'portico_url_host', (array) ( $face['src'] ?? array() ) ) );
			if ( '' !== $name && str_contains( $family, $name ) && array( portico_url_host( home_url() ) ) === $hosts ) {
				$fonts[ $name ][] = $face;
			}
		}
	}
	if ( $fonts ) {
		wp_print_font_faces( $fonts );
	}
}

/**
 * Opens the frame: brand and a place for the form. The calling code outputs the screen, then portico_design_close().
 *
 * @param array $args {
 *     Optional.
 *
 *     @type bool       $page  The frame takes the whole page.
 *     @type bool       $brand Show the brand and site name.
 *     @type bool       $main  The form is the main part of the page; in a window over the page it is not.
 *     @type array|null $look  Look; null for the saved one.
 * }
 */
function portico_design_open( array $args = array() ) {
	$args  = array_merge(
		array(
			'page'  => false,
			'brand' => true,
			'main'  => true,
			'look'  => null,
		),
		$args
	);
	$look  = $args['look'] ?? portico_look();
	$photo = $args['brand'] && 'image' === $look['bg_type'] ? wp_get_attachment_image(
		$look['bg_image'],
		'full',
		false,
		array(
			'class'         => 'portico-frame__photo',
			'alt'           => '',
			'sizes'         => '100vw',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		)
	) : '';

	$classes = array_keys(
		array_filter(
			array(
				'portico-frame'             => true,
				'portico-frame--page'       => $args['page'],
				'portico-frame--split'      => $args['brand'] && 'split' === $look['layout'],
				'portico-frame--form-first' => 'form' === $look['order'],
				'portico-frame--photo'      => '' !== $photo,
				'portico-frame--line'       => 'line' === $look['inputs'],
				'portico-frame--outline'    => 'outline' === $look['button'],
			)
		)
	);

	printf( '<div class="%s"><div class="portico-frame__body">', esc_attr( implode( ' ', $classes ) ) );
	echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup of wp_get_attachment_image().
	if ( $args['brand'] ) {
		portico_design_brand( $look );
	}
	printf( '<%s class="portico-frame__form">', $args['main'] ? 'main' : 'div' );
}

/**
 * Closes the frame.
 *
 * @param array|null $look Look; null for the saved one.
 * @param bool       $main The same value as for portico_design_open().
 */
function portico_design_close( $look = null, $main = true ) {
	$note = ( $look ?? portico_look() )['note'];
	if ( '' !== $note ) {
		printf( '<p class="portico-frame__note">%s</p>', nl2br( esc_html( $note ) ) );
	}
	printf( '</%s></div></div>', $main ? 'main' : 'div' );
}

/**
 * Site brand, name and description.
 *
 * @param array $look Look.
 */
function portico_design_brand( array $look ) {
	$name    = '' === $look['name'] ? get_bloginfo( 'name' ) : $look['name'];
	$tagline = '' === $look['tagline'] ? get_bloginfo( 'description' ) : $look['tagline'];
	$logo    = portico_design_logo( $look, $look['show_name'] ? '' : $name );

	echo '<div class="portico-frame__brand">';
	if ( $look['rings'] || '' !== $logo ) {
		echo '<div class="portico-frame__mark">';
		if ( $look['rings'] ) {
			portico_design_lock();
		}
		echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup of wp_get_attachment_image().
		echo '</div>';
	}
	if ( $look['show_name'] ) {
		printf( '<p class="portico-frame__name">%s</p>', esc_html( $name ) );
		if ( '' !== $tagline ) {
			printf( '<p class="portico-frame__text">%s</p>', nl2br( esc_html( $tagline ) ) );
		}
	}
	echo '</div>';
}

/**
 * Logo: custom, site logo or site icon.
 *
 * @param array  $look Look.
 * @param string $alt  Description; empty when the site name is written next to it.
 * @return string Markup or an empty string.
 */
function portico_design_logo( array $look, $alt ) {
	if ( 'none' === $look['logo'] ) {
		return '';
	}
	$id = 'image' === $look['logo'] ? $look['logo_id'] : (int) ( get_theme_mod( 'custom_logo' ) ?: get_option( 'site_icon' ) ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- fallback source.

	return wp_get_attachment_image(
		$id,
		'full',
		false,
		array(
			'class'   => 'portico-frame__logo',
			'alt'     => $alt,
			'sizes'   => '320px',
			'loading' => 'eager',
		)
	);
}

/**
 * Lock rings with a beam. design.css decides how many rings are open by the screen inside the frame.
 */
function portico_design_lock() {
	echo '<svg class="portico-frame__lock" viewBox="-600 -600 1200 1200" aria-hidden="true" focusable="false">';
	foreach ( PORTICO_RINGS as $i => $ring ) {
		list( $radius, $gap ) = $ring;

		$length = 2 * M_PI * $radius;
		$open   = $length * $gap / 180;
		// Gap on the left: the arc starts right after it.
		printf(
			'<g class="portico-frame__ring portico-frame__ring--%d"><circle r="%d" stroke-dasharray="%.2F %.2F" transform="rotate(%d)"/>%s</g>',
			(int) $i + 1,
			(int) $radius,
			(float) ( $length - $open ),
			(float) $open,
			(int) ( 180 + $gap ),
			2 === $i ? '<circle class="portico-frame__ticks" r="236" pathLength="360" stroke-dasharray="0.25 2.75"/>' : ''
		);
	}
	echo '<g class="portico-frame__beam"><path class="portico-frame__halo" d="M-2400 0H0"/><path d="M-2400 0H0"/><circle class="portico-frame__end" r="3.5"/></g></svg>';
}
