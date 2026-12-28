<?php
/**
 * Admin shell: menu, sections, styles, saving settings.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'portico_admin_menu' );
add_action( 'admin_enqueue_scripts', 'portico_admin_assets' );
add_action( 'admin_post_portico_save', 'portico_admin_save' );
add_filter( 'plugin_action_links_' . plugin_basename( PORTICO_FILE ), 'portico_admin_action_links' );

/**
 * Admin sections in display order.
 *
 * @return array<string, string> Section slug => title.
 */
function portico_sections() {
	return array(
		'overview'     => __( 'Overview', 'portico-login' ),
		'login'        => __( 'Sign-in', 'portico-login' ),
		'protection'   => __( 'Protection', 'portico-login' ),
		'two-factor'   => __( 'Two-factor', 'portico-login' ),
		'passwords'    => __( 'Passwords', 'portico-login' ),
		'display'      => __( 'Display', 'portico-login' ),
		'design'       => __( 'Design', 'portico-login' ),
		'integrations' => __( 'Integrations', 'portico-login' ),
		'log'          => __( 'Log', 'portico-login' ),
	);
}

/**
 * Modules of a section.
 *
 * @param string $section Section slug.
 * @return array<string, array> Module slug => description.
 */
function portico_section_modules( $section ) {
	return array_filter( portico_modules(), static fn( $module ) => $module['section'] === $section );
}

/**
 * URL of an admin section.
 *
 * @param string $section Section slug.
 * @return string
 */
function portico_section_url( $section ) {
	return add_query_arg(
		array(
			'page'    => 'portico-login',
			'section' => $section,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * Section from the page URL; an unknown one becomes Overview.
 *
 * @return string
 */
function portico_current_section() {
	$section = sanitize_key( wp_unslash( $_GET['section'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- choice of the section to show.

	return isset( portico_sections()[ $section ] ) ? $section : 'overview';
}

/**
 * Menu item.
 */
function portico_admin_menu() {
	add_menu_page(
		__( 'Sign-in and protection', 'portico-login' ),
		__( 'Secure sign-in', 'portico-login' ),
		'manage_options',
		'portico-login',
		'portico_admin_page',
		'dashicons-shield-alt',
		72
	);
}

/**
 * Styles, on the plugin page only.
 *
 * @param string $hook_suffix Admin screen.
 */
function portico_admin_assets( $hook_suffix ) {
	if ( 'toplevel_page_portico-login' === $hook_suffix ) {
		wp_enqueue_style( 'portico-admin', plugins_url( 'admin/admin.css', PORTICO_FILE ), array(), (string) filemtime( __DIR__ . '/admin.css' ) );
		wp_add_inline_style( 'portico-admin', portico_admin_scheme_css() );
	}
}

/**
 * Panel colors from the admin scheme the user has chosen: the sidebar takes the menu color, the accent takes the button color.
 * Colors are calculated in the Design module; without it the values from admin.css stay.
 *
 * @return string
 */
function portico_admin_scheme_css() {
	if ( ! isset( portico_modules()['design'] ) ) {
		return '';
	}

	$scheme = (string) get_user_option( 'admin_color' );
	$colors = $GLOBALS['_wp_admin_css_colors'][ $scheme ]->colors ?? array();
	$colors = array_values( array_filter( array_map( 'sanitize_hex_color', (array) $colors ) ) );
	if ( count( $colors ) < 2 ) {
		$scheme = 'modern';
		$colors = array( '#1e1e1e', '#3858e9' );
	}

	// WordPress schemes order their colors differently: the button color is the third one, except in these two.
	$accent = array(
		'modern' => 1,
		'light'  => 3,
	)[ $scheme ] ?? 2;
	$nav    = $colors[0];
	$text   = portico_color_luminance( $nav ) < 0.2 ? '#f0f0f1' : '#1e1e1e';
	$values = array(
		'accent'    => portico_color_readable( $colors[ $accent ] ?? end( $colors ), array( '#f0f0f1', '#ffffff' ), 4.6 ),
		'nav'       => $nav,
		'nav-text'  => portico_color_readable( $text, array( $nav ), 4.6 ),
		'nav-hover' => portico_color_mix( $nav, $text, 0.1 ),
	);

	$css = '';
	foreach ( $values as $name => $value ) {
		$css .= "--portico-$name:$value;";
	}

	return ".portico-wrap{{$css}}";
}

/**
 * Settings link in the plugin list.
 *
 * @param string[] $links Plugin links.
 * @return string[]
 */
function portico_admin_action_links( $links ) {
	if ( current_user_can( 'manage_options' ) ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( portico_section_url( 'overview' ) ), esc_html__( 'Settings', 'portico-login' ) ) );
	}

	return $links;
}

/**
 * Saves a section. The section page shows the result after the redirect.
 */
function portico_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'portico-login' ), 403 );
	}
	check_admin_referer( 'portico_save' );

	$section = sanitize_key( wp_unslash( $_POST['section'] ?? '' ) );
	if ( ! portico_section_modules( $section ) ) {
		wp_die( esc_html__( 'Unknown section.', 'portico-login' ), 400 );
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- portico_save_section() takes only known fields and sanitizes them by type.
	$input  = wp_unslash( $_POST['portico'] ?? array() );
	$errors = portico_save_section( $section, is_array( $input ) ? $input : array() );

	set_transient( 'portico_result_' . get_current_user_id(), array( 'errors' => $errors ), MINUTE_IN_SECONDS );
	wp_safe_redirect( portico_section_url( $section ) );
	exit;
}

/**
 * Plugin page.
 */
function portico_admin_page() {
	require_once __DIR__ . '/fields.php';
	require __DIR__ . '/page.php';
}
