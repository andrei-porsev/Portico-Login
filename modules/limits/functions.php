<?php
/**
 * Attempt counters: storage, delays, known devices. WP-CLI commands need them with the module disabled too.
 *
 * @package portico-login
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.

defined( 'ABSPATH' ) || exit;

const PORTICO_DEVICE_COOKIE = 'portico_device';

/**
 * Counter table.
 */
function portico_limits_install() {
	portico_install_table(
		'limits',
		1,
		"id char(64) NOT NULL,
type varchar(10) NOT NULL,
label varchar(190) NOT NULL DEFAULT '',
fails int(11) NOT NULL DEFAULT 0,
blocked_until bigint(20) NOT NULL DEFAULT 0,
updated bigint(20) NOT NULL DEFAULT 0,
reported tinyint(1) NOT NULL DEFAULT 0,
PRIMARY KEY  (id),
KEY label (label),
KEY updated (updated)"
	);
}

/**
 * IP counter: shared by all attempt types.
 *
 * @return array|null Null when there is no address, for example in WP-CLI.
 */
function portico_limits_ip_counter() {
	$ip = portico_client_ip();
	if ( '' === $ip ) {
		return null;
	}
	$label = portico_limits_ip_label( $ip );

	return array(
		'id'    => hash( 'sha256', 'ip|' . $label ),
		'type'  => 'ip',
		'label' => $label,
		'limit' => (int) portico_get( 'limits', 'ip_attempts' ),
		'cap'   => (int) portico_get( 'limits', 'max_pause' ) * MINUTE_IN_SECONDS,
	);
}

/**
 * Address used for counting. For IPv6 it is the /64 subnet: one subscriber gets all of it.
 *
 * @param string $ip IP.
 * @return string
 */
function portico_limits_ip_label( $ip ) {
	$bytes = inet_pton( $ip );

	return 16 === strlen( $bytes ) ? inet_ntop( substr( $bytes, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64' : $ip;
}

/**
 * Account counter. Emails, sign-in and the additional step are counted separately.
 * So are attempts by username and by email: a shared delay would reveal that they belong to one user.
 *
 * @param string $kind    login, step, recover, register, reset.
 * @param string $account Email or username as the visitor typed it.
 * @return array
 */
function portico_limits_account_counter( $kind, $account ) {
	$user   = portico_find_user( $account );
	$device = $user ? portico_limits_device( $user ) : '';
	if ( $user ) {
		$name = ( 0 === strcasecmp( $user->user_email, trim( $account ) ) ? 'user|' : 'login|' ) . $user->ID;
	} else {
		// WordPress cleans the username the same way when searching: variants of one name share one counter.
		$name = 'name|' . strtolower( sanitize_user( $account ) );
	}
	$group = in_array( $kind, array( 'recover', 'register' ), true ) ? 'mail' : $kind;
	$max   = (int) portico_get( 'limits', 'max_pause' ) * MINUTE_IN_SECONDS;

	return array(
		'id'    => hash( 'sha256', "account|$group|$name|$device" ),
		'type'  => '' === $device ? 'account' : 'device',
		'label' => portico_account_label( $account ),
		'limit' => in_array( $group, array( 'mail', 'reset' ), true ) ? 5 : (int) portico_get( 'limits', 'account_attempts' ),
		// Only someone who knows the password reaches the step; for the rest, an outsider could lock users out for long.
		'cap'   => 'step' === $group ? $max : min( $max, 15 * MINUTE_IN_SECONDS ),
	);
}

/**
 * Seconds to wait before the next attempt.
 *
 * @param array $counter Counter.
 * @return int 0 when the attempt is allowed.
 */
function portico_limits_wait( array $counter ) {
	global $wpdb;

	$until = $wpdb->get_var( $wpdb->prepare( 'SELECT blocked_until FROM %i WHERE id = %s', portico_table( 'limits' ), $counter['id'] ) );

	return max( 0, (int) $until - time() );
}

/**
 * Takes an attempt. The condition and the delay are in one query: parallel requests cannot bypass the limit.
 *
 * @param array $counter Counter.
 * @return int 0 when the attempt is allowed, otherwise seconds to wait.
 * @throws RuntimeException The counter was not saved: sign-in without protection is not allowed.
 */
function portico_limits_reserve( array $counter ) {
	global $wpdb;

	$table = portico_table( 'limits' );
	$now   = time();
	if ( 1 === wp_rand( 1, 100 ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE updated < %d', $table, $now - 2 * DAY_IN_SECONDS ) );
	}

	$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (id, type, label) VALUES (%s, %s, %s)', $table, $counter['id'], $counter['type'], $counter['label'] ) );
	// MySQL evaluates the fields left to right: the delay already uses the new number of attempts.
	$reserved = $wpdb->query(
		$wpdb->prepare(
			'UPDATE %i SET fails = IF( updated < %d, 1, fails + 1 ), blocked_until = IF( fails >= %d, %d + LEAST( %d, 60 * POW( 2, LEAST( fails - %d, 20 ) ) ), 0 ), updated = %d, reported = 0 WHERE id = %s AND blocked_until <= %d',
			$table,
			$now - DAY_IN_SECONDS,
			$counter['limit'],
			$now,
			$counter['cap'],
			$counter['limit'],
			$now,
			$counter['id'],
			$now
		)
	);
	if ( false === $reserved ) {
		throw new RuntimeException( 'Attempt counter was not saved.' );
	}
	if ( $reserved ) {
		return 0;
	}

	// Reports each delay once.
	if ( $wpdb->query( $wpdb->prepare( 'UPDATE %i SET reported = 1 WHERE id = %s AND reported = 0', $table, $counter['id'] ) ) ) {
		portico_event(
			'blocked',
			array(
				'account' => 'ip' === $counter['type'] ? '' : $counter['label'],
				'reason'  => $counter['type'],
			)
		);
	}

	return max( 1, portico_limits_wait( $counter ) );
}

/**
 * Returns a taken attempt.
 *
 * @param array $counter Counter.
 */
function portico_limits_release( array $counter ) {
	global $wpdb;

	$wpdb->query( $wpdb->prepare( 'UPDATE %i SET fails = GREATEST( fails - 1, 0 ), blocked_until = 0 WHERE id = %s', portico_table( 'limits' ), $counter['id'] ) );
}

/**
 * Deletes counters.
 *
 * @param string $column id or label.
 * @param string $value  Value.
 * @return int Number of deleted ones.
 */
function portico_limits_delete( $column, $value ) {
	global $wpdb;

	return (int) $wpdb->delete( portico_table( 'limits' ), array( $column => $value ) );
}

/**
 * Number of the user's known device.
 *
 * @param WP_User $user User.
 * @return string An empty string when the device is unknown.
 */
function portico_limits_device( WP_User $user ) {
	$parts = explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ PORTICO_DEVICE_COOKIE ] ?? '' ) ) );
	if ( 4 !== count( $parts ) || (int) $parts[0] !== $user->ID || (int) $parts[2] < time() ) {
		return '';
	}

	return hash_equals( portico_limits_device_hash( $parts[0], $parts[1], $parts[2] ), $parts[3] ) ? $parts[1] : '';
}

/**
 * Remembers the device for 180 days. The cookie does not sign in, it only gives a separate attempt counter.
 *
 * @param WP_User $user User.
 */
function portico_limits_remember_device( WP_User $user ) {
	$id      = portico_limits_device( $user );
	$id      = '' === $id ? bin2hex( random_bytes( 16 ) ) : $id;
	$expires = time() + 180 * DAY_IN_SECONDS;
	$value   = array( $user->ID, $id, $expires, portico_limits_device_hash( $user->ID, $id, $expires ) );

	portico_set_cookie( PORTICO_DEVICE_COOKIE, implode( '|', $value ), $expires );
}

/**
 * Signature of the device cookie.
 *
 * @param int|string $user_id User ID.
 * @param string     $id      Device number.
 * @param int|string $expires Expiration.
 * @return string
 */
function portico_limits_device_hash( $user_id, $id, $expires ) {
	return hash_hmac( 'sha256', "portico_device|$user_id|$id|$expires", wp_salt( 'auth' ) );
}
