<?php
/**
 * Custom login URL: shows the login page at it and leads away from the standard URLs.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

if ( '' === portico_get( 'login-url', 'slug' ) || '' === (string) get_option( 'permalink_structure' ) ) {
	return;
}

add_filter( 'site_url', 'portico_replace_login_url', PHP_INT_MAX, 2 );
add_filter( 'network_site_url', 'portico_replace_login_url', PHP_INT_MAX, 2 );
add_filter( 'logout_redirect', 'portico_after_logout', 10, 3 );
add_filter( 'portico_show_links', 'portico_knows_login_url' );
add_filter( 'wp_mail', 'portico_hide_login_url_in_mail', PHP_INT_MAX );

if ( portico_is_login_url() ) {
	// wp-login.php and other plugins recognize the login page by these values.
	$GLOBALS['pagenow']     = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$_SERVER['SCRIPT_NAME'] = (string) wp_parse_url( portico_login_address( portico_get( 'login-url', 'slug' ) ), PHP_URL_PATH );
	add_action( 'wp_loaded', 'portico_open_login_url', PHP_INT_MAX );
} else {
	add_action( 'login_init', 'portico_guard_login_page', 0 );
	add_action( 'wp_loaded', 'portico_guard_admin', 0 );
	remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	add_action( 'template_redirect', 'portico_guard_aliases', 1000 );
}

/**
 * The request came to the custom login URL.
 *
 * @return bool
 */
function portico_is_login_url() {
	static $is = null;

	if ( null === $is ) {
		$is = 'index.php' === portico_main_script() && portico_request_path() === portico_get( 'login-url', 'slug' );
	}

	return $is;
}

/**
 * The visitor already knows the URL: opened it directly or signed in as staff.
 *
 * @return bool
 */
function portico_knows_login_url() {
	// Only an already determined user: looking the user up calls site_url() itself.
	$user = $GLOBALS['current_user'] ?? null;

	return portico_is_login_url() || ( $user instanceof WP_User && $user->has_cap( 'edit_posts' ) );
}

/**
 * Shows the WordPress login page.
 */
function portico_open_login_url() {
	// wp-login.php variables that its functions read as globals.
	global $error, $interim_login, $action, $user_login;

	require_once ABSPATH . 'wp-login.php';
	exit;
}

/**
 * Puts the custom URL into sign-in links. Those who do not know it see the standard one.
 *
 * @param string $url  Ready URL.
 * @param string $path Requested path.
 * @return string
 */
function portico_replace_login_url( $url, $path ) {
	if ( ! is_string( $path ) || ! str_starts_with( ltrim( $path, '/' ), 'wp-login.php' ) || ! portico_knows_login_url() ) {
		return $url;
	}

	wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
	// These links go to visitors and work at the standard URL.
	if ( in_array( $query['action'] ?? '', array( 'postpass', 'rp', 'resetpass', 'confirmaction' ), true ) ) {
		return $url;
	}

	$parts = explode( '?', $url, 2 );

	return portico_login_address( portico_get( 'login-url', 'slug' ) ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/**
 * Standard login page: keeps only service actions.
 */
function portico_guard_login_page() {
	$allowed = array( 'postpass', 'logout', 'confirmaction', 'rp', 'resetpass', 'portico_step' );
	if ( in_array( $GLOBALS['action'] ?? '', $allowed, true ) || wp_is_recovery_mode() || is_user_logged_in() ) {
		return;
	}

	portico_lead_away();
}

/**
 * The admin is closed to guests, except for the endpoints the site itself uses.
 */
function portico_guard_admin() {
	if ( is_admin() && ! is_user_logged_in() && ! in_array( portico_main_script(), array( 'admin-ajax.php', 'admin-post.php' ), true ) ) {
		portico_lead_away();
	}
}

/**
 * Short URLs that WordPress itself redirects to the login page and the admin.
 */
function portico_guard_aliases() {
	$aliases = array( 'login', 'login.php', 'admin', 'dashboard', 'wp-admin', 'wp-login', 'wp-login.php' );
	if ( ! is_404() || ! in_array( strtolower( portico_request_path() ), $aliases, true ) ) {
		return;
	}
	if ( portico_knows_login_url() ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
	// The page responds with 404 anyway.
	if ( '404' !== portico_get( 'login-url', 'target' ) ) {
		portico_lead_away();
	}
}

/**
 * Redirects from the standard URL to the chosen target.
 */
function portico_lead_away() {
	nocache_headers();

	$target = portico_get( 'login-url', 'target' );
	$url    = (string) portico_get( 'login-url', 'url' );
	if ( 'url' === $target && '' !== $url ) {
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the administrator set the URL, it can be another site.
		exit;
	}

	$url = home_url( '/' );
	if ( 'login' === $target ) {
		/**
		 * Public login page for visitors. An empty string when there is no such page.
		 *
		 * @param string $url Address.
		 */
		$page = (string) apply_filters( 'portico_public_login_url', '' );
		$url  = '' === $page ? $url : $page;
	} elseif ( '404' === $target ) {
		$url = home_url( user_trailingslashit( '/error-404' ) );
	}
	wp_safe_redirect( $url, 302, 'WordPress' );
	exit;
}

/**
 * After sign-out, staff return to their login URL, everyone else to the home page.
 *
 * @param string  $redirect_to Default URL.
 * @param string  $requested   Requested URL.
 * @param WP_User $user        User who signed out.
 * @return string
 */
function portico_after_logout( $redirect_to, $requested, $user ) {
	if ( '' !== $requested ) {
		return $redirect_to;
	}

	return $user instanceof WP_User && $user->has_cap( 'edit_posts' )
		? add_query_arg( 'loggedout', 'true', portico_login_address( portico_get( 'login-url', 'slug' ) ) )
		: home_url( '/' );
}

/**
 * Replaces the login URL with the home page in emails to those who should not know it.
 *
 * @param array $mail wp_mail() arguments.
 * @return array
 */
function portico_hide_login_url_in_mail( $mail ) {
	$address = untrailingslashit( portico_login_address( portico_get( 'login-url', 'slug' ) ) );
	if ( ! is_string( $mail['message'] ?? null ) || ! str_contains( $mail['message'], $address ) ) {
		return $mail;
	}

	$to = is_array( $mail['to'] ) ? $mail['to'] : explode( ',', (string) $mail['to'] );
	foreach ( $to as $recipient ) {
		$email = preg_match( '/<([^>]+)>/', $recipient, $match ) ? $match[1] : $recipient;
		$user  = get_user_by( 'email', trim( $email ) );
		if ( ! $user || ! $user->has_cap( 'edit_posts' ) ) {
			$mail['message'] = preg_replace( '~' . preg_quote( $address, '~' ) . '[^\s"\'<>]*~', home_url( '/' ), $mail['message'] );
			break;
		}
	}

	return $mail;
}
