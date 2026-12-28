<?php
/**
 * Custom login URL: the URL itself and validation of the settings. The admin and WP-CLI need them with the module disabled.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Full URL of the login page.
 *
 * @param string $slug URL from the settings.
 * @return string
 */
function portico_login_address( $slug ) {
	return home_url( user_trailingslashit( '/' . $slug ) );
}

/**
 * Validates the login URL.
 *
 * @param mixed $raw Form value.
 * @return string|WP_Error
 */
function portico_sanitize_login_slug( $raw ) {
	$slug = is_string( $raw ) ? trim( $raw, " \t\n\r/" ) : '';
	if ( '' === $slug ) {
		return '';
	}

	if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9-]{3,58})[a-z0-9]$/', $slug ) ) {
		return new WP_Error( 'portico_slug', __( 'Use 5–60 lowercase letters, digits and hyphens.', 'portico-login' ) );
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		return new WP_Error( 'portico_slug', __( 'Turn on pretty permalinks first: Settings → Permalinks.', 'portico-login' ) );
	}

	$reserved = array( 'admin', 'login', 'logout', 'signin', 'sign-in', 'dashboard', 'register', 'account', 'my-account', 'embed', 'comments', 'author', 'search', 'category' );
	$types    = get_post_types( array( 'public' => true ) );
	if ( str_starts_with( $slug, 'wp-' )
		|| in_array( $slug, $reserved, true )
		|| portico_get( 'own-page', 'slug' ) === $slug
		|| file_exists( ABSPATH . $slug )
		|| get_page_by_path( $slug, OBJECT, $types )
		|| get_term_by( 'slug', $slug, 'category' )
	) {
		return new WP_Error( 'portico_slug', __( 'This address is already used or too easy to guess.', 'portico-login' ) );
	}

	return $slug;
}

/**
 * Validates the settings together.
 *
 * @param array $values Field values.
 * @return array<string, string> Field key => error text.
 */
function portico_validate_login_url( array $values ) {
	if ( 'url' !== $values['target'] ) {
		return array();
	}
	if ( '' === $values['url'] ) {
		return array( 'url' => __( 'Enter the address.', 'portico-login' ) );
	}

	$own  = portico_url_host( home_url() ) === portico_url_host( $values['url'] );
	$path = trim( (string) wp_parse_url( $values['url'], PHP_URL_PATH ), '/' );
	$bad  = '/(^|\/)(wp-login\.php|wp-admin|login|admin|dashboard' . ( '' === $values['slug'] ? '' : '|' . preg_quote( $values['slug'], '/' ) ) . ')(\/|$)/i';

	return $own && preg_match( $bad, $path ) ? array( 'url' => __( 'This address leads back to the sign-in page. Choose another one.', 'portico-login' ) ) : array();
}
