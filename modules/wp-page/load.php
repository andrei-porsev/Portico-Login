<?php
/**
 * Design frame around the wp-login.php page. Only wraps the WordPress markup without changing it.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

if ( ! portico_is_active( 'design' ) ) {
	return;
}

add_action( 'login_init', 'portico_wp_page_hooks' );

/**
 * Page hooks. Only on wp-login.php: the custom login page also fires login_enqueue_scripts.
 */
function portico_wp_page_hooks() {
	add_action( 'login_enqueue_scripts', 'portico_wp_page_styles', 20 );
	add_action( 'login_head', 'portico_wp_page_fonts' );
	add_action( 'login_header', 'portico_wp_page_open', PHP_INT_MAX );
	add_action( 'login_footer', 'portico_wp_page_close', 0 );
}

/**
 * Styles of the frame and the page.
 */
function portico_wp_page_styles() {
	portico_design_enqueue();
	wp_enqueue_style( 'portico-wp-page', plugins_url( 'wp-page.css', __FILE__ ), array( 'login', 'portico-design' ), (string) filemtime( __DIR__ . '/wp-page.css' ) );
}

/**
 * Theme font.
 */
function portico_wp_page_fonts() {
	portico_design_print_fonts();
}

/**
 * Opens the frame. Without the brand in the repeated sign-in window: there is little space.
 */
function portico_wp_page_open() {
	$interim = ! empty( $GLOBALS['interim_login'] );
	portico_design_open(
		array(
			'page'  => ! $interim,
			'brand' => ! $interim,
		)
	);
}

/**
 * Closes the frame.
 */
function portico_wp_page_close() {
	portico_design_close();
}
