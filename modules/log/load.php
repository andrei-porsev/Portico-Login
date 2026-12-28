<?php
/**
 * Log of sign-in and settings events.
 *
 * @package portico-login
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.

defined( 'ABSPATH' ) || exit;

portico_install_table(
	'log',
	1,
	"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
time bigint(20) NOT NULL,
event varchar(40) NOT NULL,
user_id bigint(20) unsigned NOT NULL DEFAULT 0,
account varchar(190) NOT NULL DEFAULT '',
ip varchar(45) NOT NULL DEFAULT '',
reason varchar(190) NOT NULL DEFAULT '',
PRIMARY KEY  (id),
KEY time (time)"
);

add_action( 'portico_event', 'portico_log_event', 10, 2 );
add_action( 'wp_login', 'portico_log_login', 10, 2 );
add_action( 'after_password_reset', 'portico_log_password' );
add_action( 'add_option_' . PORTICO_OPTION, static fn( $name, $value ) => portico_log_settings( array(), $value ), 10, 2 );
add_action( 'update_option_' . PORTICO_OPTION, 'portico_log_settings', 10, 2 );
add_action( 'delete_option_' . PORTICO_OPTION, static fn() => portico_log_event( 'settings', array( 'reason' => 'reset' ) ) );

/**
 * Records an event.
 *
 * @param string $event Event code.
 * @param array  $data  user_id, account, reason.
 */
function portico_log_event( $event, $data = array() ) {
	global $wpdb;

	$user_id = (int) ( $data['user_id'] ?? 0 );
	$account = isset( $data['account'] ) ? portico_account_label( $data['account'] ) : '';
	if ( $user_id && '' === $account ) {
		$user    = get_userdata( $user_id );
		$account = $user ? $user->user_email : '';
	}

	$wpdb->insert(
		portico_table( 'log' ),
		array(
			'time'    => time(),
			'event'   => $event,
			'user_id' => $user_id,
			'account' => $account,
			'ip'      => defined( 'WP_CLI' ) ? 'WP-CLI' : portico_client_ip(),
			'reason'  => mb_substr( (string) ( $data['reason'] ?? '' ), 0, 190 ),
		)
	);
}

/**
 * Records a sign-in.
 *
 * @param string  $login Username.
 * @param WP_User $user  User.
 */
function portico_log_login( $login, $user ) {
	portico_log_event( 'login', array( 'user_id' => $user->ID ) );
}

/**
 * Records a password change through the emailed link.
 *
 * @param WP_User $user User.
 */
function portico_log_password( $user ) {
	portico_log_event( 'password_reset', array( 'user_id' => $user->ID ) );
}

/**
 * Records which settings were changed. Does not store the values: the login URL is among them.
 *
 * @param mixed $old   Previous settings.
 * @param mixed $value New settings.
 */
function portico_log_settings( $old, $value ) {
	$old     = is_array( $old ) ? $old : array();
	$changed = array();
	foreach ( (array) $value as $module => $values ) {
		foreach ( (array) $values as $key => $new ) {
			if ( ( $old[ $module ][ $key ] ?? null ) !== $new ) {
				$changed[] = $module . '.' . $key;
			}
		}
	}

	if ( $changed ) {
		portico_log_event(
			'settings',
			array(
				'user_id' => get_current_user_id(),
				'reason'  => implode( ', ', $changed ),
			)
		);
	}
}
