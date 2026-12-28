<?php
/**
 * WP-CLI commands: show, set and reset the login URL.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

WP_CLI::add_command( 'portico login-url show', 'portico_cli_login_url_show' );
WP_CLI::add_command( 'portico login-url set', 'portico_cli_login_url_set' );
WP_CLI::add_command( 'portico login-url reset', 'portico_cli_login_url_reset' );

/**
 * Shows the address of the sign-in page.
 */
function portico_cli_login_url_show() {
	$slug = portico_is_active( 'login-url' ) ? portico_get( 'login-url', 'slug' ) : '';

	WP_CLI::log( '' === $slug ? site_url( 'wp-login.php' ) : portico_login_address( $slug ) );
}

/**
 * Sets the address of the sign-in page.
 *
 * ## OPTIONS
 *
 * <slug>
 * : The part after the site address.
 *
 * @param array $args Positional arguments.
 */
function portico_cli_login_url_set( $args ) {
	$slug = portico_sanitize_login_slug( $args[0] );
	if ( is_wp_error( $slug ) ) {
		WP_CLI::error( $slug->get_error_message() );
	}

	portico_cli_save_login_slug( $slug );
	WP_CLI::success( 'Sign-in page: ' . portico_login_address( $slug ) );
	if ( ! portico_is_active( 'login-url' ) ) {
		WP_CLI::warning( "Module 'login-url' is not running, so the standard address still works." );
	}
}

/**
 * Returns the sign-in page to wp-login.php.
 */
function portico_cli_login_url_reset() {
	portico_cli_save_login_slug( '' );
	WP_CLI::success( 'Sign-in page: ' . site_url( 'wp-login.php' ) );
}

/**
 * Saves the URL, leaves the other settings unchanged.
 *
 * @param string $slug Validated URL or an empty string.
 */
function portico_cli_save_login_slug( $slug ) {
	$settings                      = portico_stored_settings();
	$settings['login-url']['slug'] = $slug;
	update_option( PORTICO_OPTION, $settings );
}
