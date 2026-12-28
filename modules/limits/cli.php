<?php
/**
 * WP-CLI commands: show and remove blocks.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

WP_CLI::add_command( 'portico locks', 'portico_cli_locks' );
WP_CLI::add_command( 'portico unlock', 'portico_cli_unlock' );

/**
 * Shows addresses and accounts that have to wait before the next attempt.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : Format of the list.
 * ---
 * default: table
 * options:
 *   - table
 *   - csv
 *   - json
 * ---
 *
 * @param array $args       Positional arguments.
 * @param array $assoc_args Associative arguments.
 */
function portico_cli_locks( $args, $assoc_args ) {
	global $wpdb;

	portico_limits_install();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT type, label, fails, blocked_until FROM %i WHERE blocked_until > %d ORDER BY blocked_until DESC', portico_table( 'limits' ), time() ), ARRAY_A );
	foreach ( $rows as &$row ) {
		$row['until'] = wp_date( 'Y-m-d H:i:s', (int) $row['blocked_until'] );
	}

	WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array( 'type', 'label', 'fails', 'until' ) );
}

/**
 * Removes locks and resets attempt counters.
 *
 * ## OPTIONS
 *
 * [--ip=<ip>]
 * : IP address.
 *
 * [--email=<email>]
 * : Email of the account.
 *
 * [--all]
 * : Every address and account.
 *
 * @param array $args       Positional arguments.
 * @param array $assoc_args Associative arguments.
 */
function portico_cli_unlock( $args, $assoc_args ) {
	global $wpdb;

	portico_limits_install();
	if ( ! empty( $assoc_args['all'] ) ) {
		$count = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', portico_table( 'limits' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
	} elseif ( ! empty( $assoc_args['ip'] ) ) {
		$ip = portico_normalize_ip( $assoc_args['ip'] );
		if ( '' === $ip ) {
			WP_CLI::error( 'Not an IP address.' );
		}
		$count = portico_limits_delete( 'label', portico_limits_ip_label( $ip ) );
	} elseif ( ! empty( $assoc_args['email'] ) ) {
		$label = portico_account_label( $assoc_args['email'] );
		if ( '' === $label ) {
			WP_CLI::error( 'Not an email address, and there is no user with this login.' );
		}
		$count = portico_limits_delete( 'label', $label );
	} else {
		WP_CLI::error( 'Set --ip, --email or --all.' );
	}

	WP_CLI::success( "Counters removed: $count." );
}
