<?php
/**
 * Log entries: cleanup, export and erasure of personal data, event names. Works with the log disabled too.
 *
 * @package portico-login
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.

defined( 'ABSPATH' ) || exit;

add_action( 'portico_log_clean', 'portico_log_clean' );
add_action( 'init', 'portico_log_schedule' );
add_filter( 'wp_privacy_personal_data_exporters', 'portico_log_exporter' );
add_filter( 'wp_privacy_personal_data_erasers', 'portico_log_eraser' );
register_deactivation_hook( PORTICO_FILE, 'portico_log_unschedule' );

/**
 * The log table is created.
 *
 * @return bool
 */
function portico_log_exists() {
	return isset( ( (array) get_option( 'portico_schema', array() ) )['log'] );
}

/**
 * Schedules the daily cleanup.
 */
function portico_log_schedule() {
	if ( portico_log_exists() && ! wp_next_scheduled( 'portico_log_clean' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'portico_log_clean' );
	}
}

/**
 * Unschedules the cleanup when the plugin is deactivated.
 */
function portico_log_unschedule() {
	wp_clear_scheduled_hook( 'portico_log_clean' );
}

/**
 * Deletes events older than the set period.
 */
function portico_log_clean() {
	global $wpdb;

	if ( portico_log_exists() ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE time < %d', portico_table( 'log' ), time() - (int) portico_get( 'log', 'days' ) * DAY_IN_SECONDS ) );
	}
}

/**
 * Adds the log to Tools → Export Personal Data.
 *
 * @param array $exporters Handlers.
 * @return array
 */
function portico_log_exporter( $exporters ) {
	$exporters['portico-log'] = array(
		'exporter_friendly_name' => __( 'Sign-in events', 'portico-login' ),
		'callback'               => 'portico_log_export',
	);

	return $exporters;
}

/**
 * Adds the log to Tools → Erase Personal Data.
 *
 * @param array $erasers Handlers.
 * @return array
 */
function portico_log_eraser( $erasers ) {
	$erasers['portico-log'] = array(
		'eraser_friendly_name' => __( 'Sign-in events', 'portico-login' ),
		'callback'             => 'portico_log_erase',
	);

	return $erasers;
}

/**
 * Exports a person's events in parts.
 *
 * @param string $email Email.
 * @param int    $page  Part number.
 * @return array{data: array, done: bool}
 */
function portico_log_export( $email, $page = 1 ) {
	global $wpdb;

	$size = 200;
	$data = array();
	$rows = array();
	if ( portico_log_exists() ) {
		$user = get_user_by( 'email', $email );
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE account = %s OR ( user_id > 0 AND user_id = %d ) ORDER BY id LIMIT %d OFFSET %d',
				portico_table( 'log' ),
				$email,
				$user ? $user->ID : 0,
				$size,
				( max( 1, (int) $page ) - 1 ) * $size
			)
		);
	}

	foreach ( $rows as $row ) {
		$fields = array(
			__( 'Time', 'portico-login' )       => wp_date( 'Y-m-d H:i:s', (int) $row->time ),
			__( 'Event', 'portico-login' )      => portico_log_title( $row->event ),
			__( 'Account', 'portico-login' )    => $row->account,
			__( 'IP address', 'portico-login' ) => $row->ip,
			__( 'Details', 'portico-login' )    => portico_log_reason( $row->reason ),
		);
		$data[] = array(
			'group_id'    => 'portico-log',
			'group_label' => __( 'Sign-in events', 'portico-login' ),
			'item_id'     => 'portico-log-' . $row->id,
			'data'        => array_map(
				static fn( $name, $value ) => array(
					'name'  => $name,
					'value' => $value,
				),
				array_keys( $fields ),
				$fields
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $rows ) < $size,
	);
}

/**
 * Deletes a person's events.
 *
 * @param string $email Email.
 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
 */
function portico_log_erase( $email ) {
	global $wpdb;

	$count = 0;
	if ( portico_log_exists() ) {
		$user  = get_user_by( 'email', $email );
		$count = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE account = %s OR ( user_id > 0 AND user_id = %d )', portico_table( 'log' ), $email, $user ? $user->ID : 0 ) );
	}

	return array(
		'items_removed'  => (bool) $count,
		'items_retained' => false === $count,
		'messages'       => false === $count ? array( __( 'Sign-in events were not deleted: database error.', 'portico-login' ) ) : array(),
		'done'           => true,
	);
}

/**
 * Event name.
 *
 * @param string $event Event code.
 * @return string
 */
function portico_log_title( $event ) {
	$titles = array(
		'login'                     => __( 'Signed in', 'portico-login' ),
		'login_failed'              => __( 'Sign-in refused', 'portico-login' ),
		'step_failed'               => __( 'Extra step failed', 'portico-login' ),
		'blocked'                   => __( 'Too many attempts, pause', 'portico-login' ),
		'session_direct'            => __( 'Signed in by another plugin', 'portico-login' ),
		'session_denied'            => __( 'Sign-in by another plugin refused', 'portico-login' ),
		'registered'                => __( 'Account created', 'portico-login' ),
		'recover'                   => __( 'Password recovery requested', 'portico-login' ),
		'password_reset'            => __( 'Password changed by link', 'portico-login' ),
		'mail_failed'               => __( 'Email was not sent', 'portico-login' ),
		'settings'                  => __( 'Settings changed', 'portico-login' ),
		'two_factor_on'             => __( 'Second factor turned on', 'portico-login' ),
		'two_factor_changed'        => __( 'Second factor app replaced', 'portico-login' ),
		'two_factor_off'            => __( 'Second factor turned off', 'portico-login' ),
		'two_factor_reset'          => __( 'Second factor reset by administrator', 'portico-login' ),
		'two_factor_codes'          => __( 'New backup codes created', 'portico-login' ),
		'two_factor_backup_used'    => __( 'Backup code used', 'portico-login' ),
		'two_factor_mail_sent'      => __( 'Sign-in code sent by email', 'portico-login' ),
		'two_factor_exempt_added'   => __( 'Second factor made optional for the user', 'portico-login' ),
		'two_factor_exempt_removed' => __( 'Second factor exception removed', 'portico-login' ),
	);

	return $titles[ $event ] ?? $event;
}

/**
 * Event details.
 *
 * @param string $reason Reason code.
 * @return string
 */
function portico_log_reason( $reason ) {
	$titles = array(
		'incorrect_password'              => __( 'Wrong password', 'portico-login' ),
		'authentication_failed'           => __( 'No such account', 'portico-login' ),
		'invalid_email'                   => __( 'No such account', 'portico-login' ),
		'invalid_username'                => __( 'No such account', 'portico-login' ),
		'email_only'                      => __( 'Username instead of email', 'portico-login' ),
		'app_password'                    => __( 'Wrong application password', 'portico-login' ),
		'step_required'                   => __( 'Extra step is required', 'portico-login' ),
		'two-factor'                      => __( 'Second factor', 'portico-login' ),
		'retrieve_password_email_failure' => __( 'Email was not sent', 'portico-login' ),
		'ip'                              => __( 'By IP address', 'portico-login' ),
		'account'                         => __( 'By account', 'portico-login' ),
		'device'                          => __( 'By account on a known device', 'portico-login' ),
		'reset'                           => __( 'Reset to defaults', 'portico-login' ),
	);

	return $titles[ $reason ] ?? $reason;
}
