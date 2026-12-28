<?php
/**
 * Second factor: storage, app codes, backup codes, email code, exemptions.
 * WP-CLI commands need it with the module disabled too.
 *
 * @package portico-login
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom tables, the data is needed uncached.

defined( 'ABSPATH' ) || exit;

const PORTICO_TWO_FACTOR_EXEMPT = '_portico_two_factor_exempt';
const PORTICO_TWO_FACTOR_CODES  = 10;
const PORTICO_TWO_FACTOR_TTL    = 10 * MINUTE_IN_SECONDS;
const PORTICO_BASE32            = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

/**
 * Tables: only a user who has set up the app has a row in the first one.
 */
function portico_two_factor_install() {
	portico_install_table(
		'two_factor',
		1,
		"user_id bigint(20) unsigned NOT NULL,
secret varchar(255) NOT NULL,
last_step bigint(20) NOT NULL DEFAULT 0,
mail_hash char(64) NOT NULL DEFAULT '',
mail_expires bigint(20) NOT NULL DEFAULT 0,
mail_sent bigint(20) NOT NULL DEFAULT 0,
created bigint(20) NOT NULL DEFAULT 0,
PRIMARY KEY  (user_id)"
	);
	portico_install_table(
		'two_factor_codes',
		1,
		'id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
user_id bigint(20) unsigned NOT NULL,
hash char(64) NOT NULL,
PRIMARY KEY  (id),
KEY user_id (user_id)'
	);
}

/**
 * Runs a write query. A database failure does not turn into a "nothing changed" answer.
 *
 * @param string $sql Prepared query.
 * @return int Number of changed rows.
 * @throws RuntimeException The query failed.
 */
function portico_two_factor_query( $sql ) {
	global $wpdb;

	$count = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the calling code prepares it.
	if ( false === $count ) {
		throw new RuntimeException( 'Two-factor data was not saved.' );
	}

	return (int) $count;
}

/**
 * The user's configured factor.
 *
 * @param int $user_id User ID.
 * @return array|null Null when the app is not set up.
 * @throws RuntimeException The database did not answer: "not set up" must not be returned.
 */
function portico_two_factor_get( $user_id ) {
	global $wpdb;

	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d', portico_table( 'two_factor' ), $user_id ), ARRAY_A );
	if ( '' !== $wpdb->last_error ) {
		throw new RuntimeException( 'Two-factor data is not readable.' );
	}

	return $row;
}

/**
 * Whether the user must have a second factor: by roles and exemptions.
 *
 * @param WP_User $user User.
 * @return bool
 */
function portico_two_factor_is_mandatory( WP_User $user ) {
	if ( portico_two_factor_is_exempt( $user->ID ) ) {
		return false;
	}
	$roles = portico_get( 'two-factor', 'roles' );

	return is_array( $roles ) ? (bool) array_intersect( $roles, $user->roles ) : $user->has_cap( 'edit_posts' );
}

/**
 * The user is exempt from the requirement. A configured factor is still requested.
 *
 * @param int $user_id User ID.
 * @return bool
 */
function portico_two_factor_is_exempt( $user_id ) {
	return '1' === get_user_meta( $user_id, PORTICO_TWO_FACTOR_EXEMPT, true );
}

/**
 * Removes or restores the requirement.
 *
 * @param int  $user_id User ID.
 * @param bool $exempt  Remove the requirement.
 */
function portico_two_factor_set_exempt( $user_id, $exempt ) {
	if ( $exempt ) {
		update_user_meta( $user_id, PORTICO_TWO_FACTOR_EXEMPT, '1' );
	} else {
		delete_user_meta( $user_id, PORTICO_TWO_FACTOR_EXEMPT );
	}
	portico_event( $exempt ? 'two_factor_exempt_added' : 'two_factor_exempt_removed', array( 'user_id' => $user_id ) );
}

/**
 * Exempt users.
 *
 * @return WP_User[]
 */
function portico_two_factor_exempt_users() {
	return get_users(
		array(
			'meta_key'   => PORTICO_TWO_FACTOR_EXEMPT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only the admin and WP-CLI.
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'orderby'    => 'user_email',
		)
	);
}

/**
 * Encrypts a string with the site key.
 *
 * @param string $text    Plain text.
 * @param string $context What the ciphertext is bound to: it cannot be decrypted with another value.
 * @return string
 */
function portico_two_factor_seal( $text, $context ) {
	$nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary ciphertext in a text field.
	return base64_encode( $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $text, $context, $nonce, portico_two_factor_key() ) );
}

/**
 * Decrypts a string.
 *
 * @param string $sealed  Result of portico_two_factor_seal().
 * @param string $context The same value as for encryption.
 * @return string|null Null when the ciphertext is damaged or foreign, or the site keys have changed.
 */
function portico_two_factor_unseal( $sealed, $context ) {
	$bytes = base64_decode( $sealed, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary ciphertext in a text field.
	$size  = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
	if ( false === $bytes || strlen( $bytes ) < $size + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES ) {
		return null;
	}
	$text = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $bytes, $size ), $context, substr( $bytes, 0, $size ), portico_two_factor_key() );

	return false === $text ? null : $text;
}

/**
 * Encryption key derived from the WordPress keys.
 *
 * @return string
 */
function portico_two_factor_key() {
	return hash_hmac( 'sha256', 'portico_two_factor', wp_salt( 'secure_auth' ), true );
}

/**
 * Random string of Base32 letters and digits.
 *
 * @param int $length Length.
 * @return string
 */
function portico_two_factor_random( $length ) {
	$text = '';
	for ( $i = 0; $i < $length; $i++ ) {
		$text .= PORTICO_BASE32[ random_int( 0, 31 ) ];
	}

	return $text;
}

/**
 * App code for an interval (RFC 6238: SHA-1, 6 digits, 30 seconds).
 *
 * @param string $secret Secret in Base32.
 * @param int    $step   Interval number.
 * @return string
 */
function portico_two_factor_totp( $secret, $step ) {
	$bits = '';
	foreach ( str_split( $secret ) as $char ) {
		$bits .= str_pad( decbin( (int) strpos( PORTICO_BASE32, $char ) ), 5, '0', STR_PAD_LEFT );
	}
	$key = '';
	foreach ( str_split( substr( $bits, 0, intdiv( strlen( $bits ), 8 ) * 8 ), 8 ) as $byte ) {
		$key .= chr( bindec( $byte ) );
	}

	$hash   = hash_hmac( 'sha1', pack( 'J', $step ), $key, true );
	$offset = ord( $hash[19] ) & 0x0F;
	$number = unpack( 'N', substr( $hash, $offset, 4 ) )[1] & 0x7FFFFFFF;

	return str_pad( (string) ( $number % 1000000 ), 6, '0', STR_PAD_LEFT );
}

/**
 * Interval the code matches: current, previous or next.
 *
 * @param string $secret Secret in Base32.
 * @param string $code   Entered code.
 * @return int 0 when the code does not match.
 */
function portico_two_factor_match( $secret, $code ) {
	$now   = intdiv( time(), 30 );
	$match = 0;
	foreach ( array( $now - 1, $now, $now + 1 ) as $step ) {
		if ( hash_equals( portico_two_factor_totp( $secret, $step ), $code ) ) {
			$match = $step;
		}
	}

	return $match;
}

/**
 * Prepares a setup: the secret and backup codes as one encrypted string. They reach the factor tables after confirmation.
 *
 * @param WP_User $user    User.
 * @param string  $context Pending sign-in or session.
 * @return string
 */
function portico_two_factor_new_setup( WP_User $user, $context ) {
	$codes = array();
	for ( $i = 0; $i < PORTICO_TWO_FACTOR_CODES; $i++ ) {
		$codes[] = portico_two_factor_random( 16 );
	}
	$setup = array(
		'secret'  => portico_two_factor_random( 32 ),
		'codes'   => $codes,
		'expires' => time() + PORTICO_TWO_FACTOR_TTL,
	);

	return portico_two_factor_seal( wp_json_encode( $setup ), portico_two_factor_setup_context( $user, $context ) );
}

/**
 * Opens a prepared setup.
 *
 * @param WP_User $user    User.
 * @param string  $context Same as in portico_two_factor_new_setup().
 * @param string  $sealed  Encrypted string.
 * @return array|null secret, codes; null when it has expired, is foreign, or the factor has already changed.
 */
function portico_two_factor_open_setup( WP_User $user, $context, $sealed ) {
	$text  = portico_two_factor_unseal( $sealed, portico_two_factor_setup_context( $user, $context ) );
	$setup = null === $text ? null : json_decode( $text, true );

	return $setup && $setup['expires'] >= time() ? $setup : null;
}

/**
 * Binds the setup to the user, session and current factor: it stops working once the factor changes.
 *
 * @param WP_User $user    User.
 * @param string  $context Pending sign-in or session.
 * @return string
 */
function portico_two_factor_setup_context( WP_User $user, $context ) {
	$factor = portico_two_factor_get( $user->ID );

	return "setup|$user->ID|$context|" . ( $factor['secret'] ?? '' );
}

/**
 * Confirms the setup with an app code and saves the factor together with the backup codes.
 * Ends all sessions of the user except the current one.
 *
 * @param WP_User $user  User.
 * @param array   $setup Opened setup.
 * @param string  $code  App code.
 * @return true|WP_Error
 * @throws Throwable The data was not saved as a whole.
 */
function portico_two_factor_enroll( WP_User $user, array $setup, $code ) {
	global $wpdb;

	$step = portico_two_factor_match( $setup['secret'], $code );
	if ( ! $step ) {
		return portico_two_factor_wrong_code();
	}

	$old    = portico_two_factor_get( $user->ID );
	$table  = portico_table( 'two_factor' );
	$secret = portico_two_factor_seal( $setup['secret'], "secret|$user->ID" );

	portico_two_factor_query( 'START TRANSACTION' );
	try {
		// The condition is in the query: only one of two simultaneous setups is saved.
		$saved = portico_two_factor_query(
			$old
				? $wpdb->prepare( "UPDATE %i SET secret = %s, last_step = %d, mail_hash = '', created = %d WHERE user_id = %d AND secret = %s", $table, $secret, $step, time(), $user->ID, $old['secret'] )
				: $wpdb->prepare( 'INSERT IGNORE INTO %i (user_id, secret, last_step, created) VALUES (%d, %s, %d, %d)', $table, $user->ID, $secret, $step, time() )
		);
		if ( 1 !== $saved ) {
			portico_two_factor_query( 'ROLLBACK' );
			return portico_two_factor_setup_expired();
		}
		portico_two_factor_save_codes( $user->ID, $setup['codes'] );
		portico_two_factor_query( 'COMMIT' );
	} catch ( Throwable $e ) {
		$wpdb->query( 'ROLLBACK' );
		throw $e;
	}
	WP_Session_Tokens::get_instance( $user->ID )->destroy_others( wp_get_session_token() );
	portico_event( $old ? 'two_factor_changed' : 'two_factor_on', array( 'user_id' => $user->ID ) );

	return true;
}

/**
 * Replaces the backup codes. The database holds only hashes: a code has 80 random bits, brute-forcing the hash is infeasible.
 *
 * @param int      $user_id User ID.
 * @param string[] $codes   Codes.
 */
function portico_two_factor_save_codes( $user_id, array $codes ) {
	global $wpdb;

	$table = portico_table( 'two_factor_codes' );
	portico_two_factor_query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', $table, $user_id ) );
	foreach ( $codes as $code ) {
		portico_two_factor_query( $wpdb->prepare( 'INSERT INTO %i (user_id, hash) VALUES (%d, %s)', $table, $user_id, hash( 'sha256', $code ) ) );
	}
}

/**
 * Number of backup codes left.
 *
 * @param int $user_id User ID.
 * @return int
 */
function portico_two_factor_codes_left( $user_id ) {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', portico_table( 'two_factor_codes' ), $user_id ) );
}

/**
 * Deletes the user's factor and backup codes.
 *
 * @param int $user_id User ID.
 * @return bool The factor was set up.
 */
function portico_two_factor_delete( $user_id ) {
	global $wpdb;

	portico_two_factor_query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', portico_table( 'two_factor_codes' ), $user_id ) );

	return 1 === portico_two_factor_query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', portico_table( 'two_factor' ), $user_id ) );
}

/**
 * Checks and uses up a code from the form: 6 digits for the app, 8 digits for email, a separate field for a backup code.
 *
 * @param WP_User $user    User with a configured factor.
 * @param array   $input   Form data.
 * @param string  $context Pending sign-in or session the email code was sent for.
 * @return true|WP_Error
 */
function portico_two_factor_check( WP_User $user, array $input, $context ) {
	global $wpdb;

	$table  = portico_table( 'two_factor' );
	$code   = portico_two_factor_input( $input, 'portico_code' );
	$backup = portico_two_factor_input( $input, 'portico_backup' );
	$used   = 0;

	if ( preg_match( '/^\d{6}$/', $code ) ) {
		$factor = portico_two_factor_get( $user->ID );
		$secret = $factor ? portico_two_factor_unseal( $factor['secret'], "secret|$user->ID" ) : null;
		if ( $factor && null === $secret ) {
			return new WP_Error( 'portico_two_factor', __( 'The app can no longer be checked because the security keys of the site have changed. Use a backup code or contact the site administrator.', 'portico-login' ) );
		}
		$step = $factor ? portico_two_factor_match( $secret, $code ) : 0;
		if ( $step ) {
			$used = portico_two_factor_query( $wpdb->prepare( 'UPDATE %i SET last_step = %d WHERE user_id = %d AND secret = %s AND last_step < %d', $table, $step, $user->ID, $factor['secret'], $step ) );
		}
	} elseif ( preg_match( '/^\d{8}$/', $code ) && portico_get( 'two-factor', 'email' ) ) {
		$used = portico_two_factor_query( $wpdb->prepare( "UPDATE %i SET mail_hash = '' WHERE user_id = %d AND mail_hash = %s AND mail_expires >= %d", $table, $user->ID, portico_two_factor_mail_hash( $user, $context, $code ), time() ) );
	} elseif ( '' === $code && 16 === strlen( $backup ) ) {
		$used = portico_two_factor_query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d AND hash = %s LIMIT 1', portico_table( 'two_factor_codes' ), $user->ID, hash( 'sha256', $backup ) ) );
		if ( 1 === $used ) {
			portico_event( 'two_factor_backup_used', array( 'user_id' => $user->ID ) );
		}
	}

	return 1 === $used ? true : portico_two_factor_wrong_code();
}

/**
 * Code from the form without spaces and hyphens.
 *
 * @param array  $input Form data.
 * @param string $key   Field name.
 * @return string
 */
function portico_two_factor_input( array $input, $key ) {
	return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', portico_input( $input, $key ) ) );
}

/**
 * Emails a code, at most once a minute. A new code cancels the previous one.
 *
 * @param WP_User $user    User with a configured factor.
 * @param string  $context Pending sign-in or session: the code does not work anywhere else.
 * @return true|WP_Error
 */
function portico_two_factor_send( WP_User $user, $context ) {
	global $wpdb;

	$code  = str_pad( (string) random_int( 0, 99999999 ), 8, '0', STR_PAD_LEFT );
	$table = portico_table( 'two_factor' );
	$now   = time();
	$ready = portico_two_factor_query(
		$wpdb->prepare(
			'UPDATE %i SET mail_hash = %s, mail_expires = %d, mail_sent = %d WHERE user_id = %d AND mail_sent <= %d',
			$table,
			portico_two_factor_mail_hash( $user, $context, $code ),
			$now + PORTICO_TWO_FACTOR_TTL,
			$now,
			$user->ID,
			$now - MINUTE_IN_SECONDS
		)
	);
	if ( 1 !== $ready ) {
		return new WP_Error( 'portico_two_factor', __( 'A code was sent less than a minute ago. Check your email or try again a little later.', 'portico-login' ) );
	}

	$text = array(
		/* translators: 1: site address, 2: code. */
		sprintf( __( 'Your code for %1$s: %2$s', 'portico-login' ), home_url( '/' ), $code ),
		__( 'It works once, for 10 minutes. Do not give it to anyone.', 'portico-login' ),
		__( 'If it was not you, change your password: someone knows it.', 'portico-login' ),
	);
	/* translators: %s: site name. */
	$sent = wp_mail( $user->user_email, sprintf( __( '[%s] Sign-in code', 'portico-login' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), implode( "\n\n", $text ) );
	portico_event( $sent ? 'two_factor_mail_sent' : 'mail_failed', array( 'user_id' => $user->ID ) );

	return $sent ? true : new WP_Error( 'portico_two_factor', __( 'The email could not be sent. Use the app or a backup code.', 'portico-login' ) );
}

/**
 * Hash of the emailed code.
 *
 * @param WP_User $user    User.
 * @param string  $context Pending sign-in or session.
 * @param string  $code    Code.
 * @return string
 */
function portico_two_factor_mail_hash( WP_User $user, $context, $code ) {
	return hash_hmac( 'sha256', "two_factor_mail|$user->ID|$context|$code", wp_salt( 'auth' ) );
}

/**
 * Generic answer to a wrong, used or expired code.
 *
 * @return WP_Error
 */
function portico_two_factor_wrong_code() {
	return new WP_Error( 'portico_two_factor', __( 'The code is wrong, expired or already used. Wait for a new one in the app and try again.', 'portico-login' ) );
}

/**
 * Answer to an outdated setup.
 *
 * @return WP_Error
 */
function portico_two_factor_setup_expired() {
	return new WP_Error( 'portico_two_factor', __( 'The setup has expired. Start again and scan the new code.', 'portico-login' ) );
}
