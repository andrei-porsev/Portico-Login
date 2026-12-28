<?php
/**
 * Additional sign-in steps after the password and pending sign-ins.
 * A pending sign-in is a row in a custom table: the cookie holds only a random token, the database holds its hash.
 *
 * @package portico-login
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.

defined( 'ABSPATH' ) || exit;

const PORTICO_PENDING_COOKIE   = 'portico_pending';
const PORTICO_PENDING_TTL      = 10 * MINUTE_IN_SECONDS;
const PORTICO_PENDING_ATTEMPTS = 5;

/**
 * Pending sign-in table.
 */
function portico_install_steps_table() {
	portico_install_table(
		'pending',
		1,
		"token char(64) NOT NULL,
user_id bigint(20) unsigned NOT NULL,
remember tinyint(1) NOT NULL DEFAULT 0,
redirect_to text NOT NULL,
fingerprint varchar(64) NOT NULL,
done varchar(255) NOT NULL DEFAULT '',
data longtext NOT NULL,
attempts smallint(6) NOT NULL DEFAULT 0,
expires bigint(20) NOT NULL,
PRIMARY KEY  (token),
KEY expires (expires)"
	);
}

/**
 * Registers a sign-in step. Call from load.php of a module with `step => true` in its description.
 *
 * @param string $slug Module slug.
 * @param array  $step {
 *     Step handlers.
 *
 *     @type callable $required ( WP_User $user ): bool. The step is skipped only when it returns false.
 *     @type callable $verify   ( WP_User $user, array $input, array $pending ): true|WP_Error. Only true passes.
 *     @type callable $render   ( WP_User $user, WP_Error $errors, array $pending ). Fields inside the form.
 *     @type callable $start    ( WP_User $user, array $pending ). Optional: the step is opened, for example to send a code.
 * }
 */
function portico_register_step( $slug, array $step ) {
	portico_steps( $slug, $step );
}

/**
 * Registered steps in module loading order.
 *
 * @param string     $slug Slug of the new step or an empty string.
 * @param array|null $step Handlers of the new step.
 * @return array<string, array>
 */
function portico_steps( $slug = '', $step = null ) {
	static $steps = array();

	if ( null !== $step && is_callable( $step['required'] ?? null ) && is_callable( $step['verify'] ?? null ) && is_callable( $step['render'] ?? null ) ) {
		$steps[ $slug ] = $step;
	}

	return $steps;
}

/**
 * Steps the user must pass.
 *
 * @param WP_User $user User.
 * @return string[] Step slugs.
 */
function portico_required_steps( WP_User $user ) {
	return array_keys( array_filter( portico_steps(), static fn( $step ) => false !== $step['required']( $user ) ) );
}

/**
 * Starts a pending sign-in: the password is correct, there is no auth cookie yet.
 *
 * @param WP_User $user        User.
 * @param bool    $remember    Remember the sign-in.
 * @param string  $redirect_to Where to return after sign-in, not validated yet.
 * @throws RuntimeException The row was not saved.
 */
function portico_start_pending( WP_User $user, $remember, $redirect_to ) {
	global $wpdb;

	$token = bin2hex( random_bytes( 32 ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE expires < %d', portico_table( 'pending' ), time() ) );
	$saved = $wpdb->insert(
		portico_table( 'pending' ),
		array(
			'token'       => hash( 'sha256', $token ),
			'user_id'     => $user->ID,
			'remember'    => (int) $remember,
			'redirect_to' => $redirect_to,
			'fingerprint' => portico_fingerprint( $user ),
			'data'        => '[]',
			'expires'     => time() + PORTICO_PENDING_TTL,
		)
	);
	if ( ! $saved ) {
		throw new RuntimeException( 'Pending sign-in was not saved.' );
	}

	portico_set_cookie( PORTICO_PENDING_COOKIE, $token, 0 );
	portico_open_step( $user, portico_get_pending() );
}

/**
 * Pending sign-in of this browser.
 *
 * @return array|null token (hash), user, remember, redirect_to, done, data; null when there is none, it has expired, or the password or email has changed.
 */
function portico_get_pending() {
	global $wpdb;

	$token = sanitize_text_field( wp_unslash( $_COOKIE[ PORTICO_PENDING_COOKIE ] ?? '' ) );
	if ( ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
		return null;
	}

	$row = $wpdb->get_row(
		$wpdb->prepare( 'SELECT * FROM %i WHERE token = %s AND expires >= %d', portico_table( 'pending' ), hash( 'sha256', $token ), time() ),
		ARRAY_A
	);

	$user = $row ? get_userdata( (int) $row['user_id'] ) : false;
	if ( ! $user || ! hash_equals( $row['fingerprint'], portico_fingerprint( $user ) ) ) {
		return null;
	}

	return array(
		'token'       => $row['token'],
		'user'        => $user,
		'remember'    => (bool) $row['remember'],
		'redirect_to' => $row['redirect_to'],
		'done'        => array_filter( explode( ',', $row['done'] ) ),
		'data'        => (array) json_decode( $row['data'], true ),
	);
}

/**
 * Saves step data in the pending sign-in, for example the hash of a sent code.
 *
 * @param array $pending Pending sign-in.
 * @param array $data    New data as a whole. Codes only as hashes.
 */
function portico_set_pending_data( array $pending, array $data ) {
	global $wpdb;

	$wpdb->update( portico_table( 'pending' ), array( 'data' => wp_json_encode( $data ) ), array( 'token' => $pending['token'] ) );
}

/**
 * First step not passed yet.
 *
 * @param array $pending Pending sign-in.
 * @return string Step slug; an empty string when all are passed.
 */
function portico_current_step( array $pending ) {
	return (string) current( array_diff( portico_required_steps( $pending['user'] ), $pending['done'] ) );
}

/**
 * Tells the current step that it was opened.
 *
 * @param WP_User    $user    User.
 * @param array|null $pending Pending sign-in.
 * @throws RuntimeException The pending sign-in cannot be read.
 */
function portico_open_step( WP_User $user, $pending ) {
	if ( null === $pending ) {
		throw new RuntimeException( 'Pending sign-in is not readable.' );
	}

	$start = portico_steps()[ portico_current_step( $pending ) ]['start'] ?? null;
	if ( $start ) {
		$start( $user, $pending );
	}
}

/**
 * Takes an entry attempt. The condition is in the query itself: parallel requests cannot bypass the limit.
 *
 * @param array $pending Pending sign-in.
 * @return bool The attempt is allowed.
 */
function portico_use_pending_attempt( array $pending ) {
	global $wpdb;

	return 1 === $wpdb->query(
		$wpdb->prepare(
			'UPDATE %i SET attempts = attempts + 1 WHERE token = %s AND attempts < %d AND expires >= %d',
			portico_table( 'pending' ),
			$pending['token'],
			PORTICO_PENDING_ATTEMPTS,
			time()
		)
	);
}

/**
 * Marks a step as passed.
 *
 * @param array  $pending Pending sign-in.
 * @param string $step    Step slug.
 */
function portico_finish_step( array $pending, $step ) {
	global $wpdb;

	$wpdb->update(
		portico_table( 'pending' ),
		array(
			'done'     => implode( ',', array_merge( $pending['done'], array( $step ) ) ),
			'data'     => '[]',
			'attempts' => 0,
		),
		array( 'token' => $pending['token'] )
	);
}

/**
 * Deletes a pending sign-in.
 *
 * @param array $pending Pending sign-in.
 * @return bool True for only one of concurrent requests: the token works once.
 */
function portico_delete_pending( array $pending ) {
	global $wpdb;

	portico_set_cookie( PORTICO_PENDING_COOKIE, '', time() - YEAR_IN_SECONDS );

	return 1 === $wpdb->delete( portico_table( 'pending' ), array( 'token' => $pending['token'] ) );
}

/**
 * Account fingerprint: changes together with the password and email.
 *
 * @param WP_User $user User.
 * @return string
 */
function portico_fingerprint( WP_User $user ) {
	return hash_hmac( 'sha256', $user->ID . '|' . $user->user_pass . '|' . $user->user_email, wp_salt( 'auth' ) );
}

/**
 * Sets a service cookie of the plugin, not available to scripts. With WordPress in a subfolder, sets both paths: the site and wp-login.php.
 *
 * @param string $name    Name.
 * @param string $value   Value; an empty string deletes the cookie.
 * @param int    $expires Expiration time, 0 until the browser is closed.
 */
function portico_set_cookie( $name, $value, $expires ) {
	if ( headers_sent() ) {
		return;
	}

	foreach ( array_unique( array( COOKIEPATH, SITECOOKIEPATH ) ) as $path ) {
		setcookie(
			$name,
			$value,
			array(
				'expires'  => $expires,
				'path'     => $path,
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
	$_COOKIE[ $name ] = $value;
}
