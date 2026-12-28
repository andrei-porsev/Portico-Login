<?php
/**
 * Brute-force protection: counters by IP and account with a growing delay.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

portico_limits_install();

add_filter( 'portico_attempt', 'portico_limits_attempt', 10, 3 );
add_action( 'portico_attempt_passed', 'portico_limits_passed', 10, 2 );
add_action( 'wp_login', 'portico_limits_signed_in', 10, 2 );
add_action( 'after_password_reset', 'portico_limits_password_reset' );

/**
 * Takes an attempt before the data is checked: parallel requests cannot bypass the limit.
 *
 * @param WP_Error|null $error   Error of the previous check.
 * @param string        $kind    Attempt type.
 * @param string        $account Email or username as the visitor typed it.
 * @return WP_Error|null
 */
function portico_limits_attempt( $error, $kind, $account ) {
	if ( null !== $error ) {
		return $error;
	}

	$ip      = portico_limits_ip_counter();
	$counter = portico_limits_account_counter( $kind, $account );

	// A blocked IP does not use up the account's attempts.
	$wait = $ip ? portico_limits_wait( $ip ) : 0;
	if ( ! $wait ) {
		$wait = portico_limits_reserve( $counter );
		if ( ! $wait && $ip ) {
			$wait = portico_limits_reserve( $ip );
			if ( $wait ) {
				portico_limits_release( $counter );
			}
		}
	}
	if ( ! $wait ) {
		return null;
	}

	/* translators: %d: number of minutes. */
	return new WP_Error( 'portico_limited', sprintf( __( 'Too many attempts. Try again in %d min.', 'portico-login' ), (int) ceil( $wait / MINUTE_IN_SECONDS ) ) );
}

/**
 * Returns the attempt: the data turned out to be correct.
 *
 * @param string $kind    Attempt type.
 * @param string $account Email or username.
 */
function portico_limits_passed( $kind, $account ) {
	portico_limits_release( portico_limits_account_counter( $kind, $account ) );
	$ip = portico_limits_ip_counter();
	if ( $ip ) {
		portico_limits_release( $ip );
	}
}

/**
 * Sign-in is complete: resets the counters and remembers the device.
 *
 * @param string  $login Username.
 * @param WP_User $user  User.
 */
function portico_limits_signed_in( $login, $user ) {
	portico_limits_forgive( $user, array( 'login', 'step', 'reset' ) );
	if ( ! defined( 'WP_CLI' ) ) {
		portico_limits_remember_device( $user );
	}
}

/**
 * The password was changed through the link. Leaves the step counter and the device alone: access to email does not replace the second factor.
 *
 * @param WP_User $user User.
 */
function portico_limits_password_reset( $user ) {
	portico_limits_forgive( $user, array( 'login', 'reset' ) );
}

/**
 * Resets the user's counters in this browser.
 *
 * @param WP_User  $user  User.
 * @param string[] $kinds Attempt types.
 */
function portico_limits_forgive( $user, array $kinds ) {
	foreach ( $kinds as $kind ) {
		foreach ( array( $user->user_email, $user->user_login ) as $account ) {
			portico_limits_delete( 'id', portico_limits_account_counter( $kind, $account )['id'] );
		}
	}
}
