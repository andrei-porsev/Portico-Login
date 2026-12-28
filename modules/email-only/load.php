<?php
/**
 * Sign-in by email only on every WordPress path.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

remove_filter( 'authenticate', 'wp_authenticate_username_password', 20 );
add_filter( 'portico_user', 'portico_email_only', 10, 3 );

/**
 * The entered value must match the user's email. A username that looks like an email address is not accepted.
 *
 * @param WP_Error|null $error   Error of the previous check.
 * @param WP_User       $user    User with the correct password.
 * @param string        $account What the visitor entered.
 * @return WP_Error|null
 */
function portico_email_only( $error, $user, $account ) {
	if ( null !== $error || 0 === strcasecmp( trim( $account ), $user->user_email ) ) {
		return $error;
	}

	return new WP_Error( 'email_only' );
}
