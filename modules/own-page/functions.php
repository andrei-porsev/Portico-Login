<?php
/**
 * URL of the custom login page. The admin needs it with the module disabled too.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of the page or its screen.
 *
 * @param string $screen login, step, register, recover, reset.
 * @return string
 */
function portico_own_page_url( $screen = 'login' ) {
	$url = home_url( user_trailingslashit( '/' . portico_get( 'own-page', 'slug' ) ) );

	return 'login' === $screen ? $url : add_query_arg( 'screen', $screen, $url );
}

/**
 * Validates the page URL.
 *
 * @param mixed $raw Form value.
 * @return string|WP_Error
 */
function portico_sanitize_own_page_slug( $raw ) {
	$slug = is_string( $raw ) ? trim( $raw, " \t\n\r/" ) : '';
	if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9-]{1,58})[a-z0-9]$/', $slug ) ) {
		return new WP_Error( 'portico_slug', __( 'Use 3–60 lowercase letters, digits and hyphens.', 'portico-login' ) );
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		return new WP_Error( 'portico_slug', __( 'Turn on pretty permalinks first: Settings → Permalinks.', 'portico-login' ) );
	}

	if ( str_starts_with( $slug, 'wp-' )
		|| in_array( $slug, array( 'admin', 'dashboard', 'embed', 'feed', 'page', 'comments', 'author', 'search', 'category', 'tag' ), true )
		|| portico_get( 'login-url', 'slug' ) === $slug
		|| file_exists( ABSPATH . $slug )
		|| get_page_by_path( $slug, OBJECT, get_post_types( array( 'public' => true ) ) )
		|| get_term_by( 'slug', $slug, 'category' )
	) {
		return new WP_Error( 'portico_slug', __( 'This address is already used on the site.', 'portico-login' ) );
	}

	return $slug;
}
