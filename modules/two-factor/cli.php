<?php
/**
 * WP-CLI commands: status, reset and exemptions of the second factor.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

WP_CLI::add_command( 'portico two-factor status', 'portico_cli_two_factor_status' );
WP_CLI::add_command( 'portico two-factor reset', 'portico_cli_two_factor_reset' );
WP_CLI::add_command( 'portico two-factor exempt', 'portico_cli_two_factor_exempt' );

/**
 * Shows who uses the second step, who has to and who is exempt.
 *
 * ## OPTIONS
 *
 * [<user>]
 * : ID, login or email. Without it: everyone who has set it up, has to or is exempt.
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
function portico_cli_two_factor_status( $args, $assoc_args ) {
	portico_two_factor_install();
	$users = $args ? array( portico_cli_two_factor_user( $args[0] ) ) : get_users();
	$rows  = array();
	foreach ( $users as $user ) {
		$factor = portico_two_factor_get( $user->ID );
		$exempt = portico_two_factor_is_exempt( $user->ID );
		$must   = portico_two_factor_is_mandatory( $user );
		if ( ! $args && ! $factor && ! $exempt && ! $must ) {
			continue;
		}
		$rows[] = array(
			'ID'           => $user->ID,
			'email'        => $user->user_email,
			'app'          => $factor ? 'yes' : 'no',
			'required'     => $must ? 'yes' : 'no',
			'exempt'       => $exempt ? 'yes' : 'no',
			'backup_codes' => portico_two_factor_codes_left( $user->ID ),
		);
	}

	if ( 'table' === $assoc_args['format'] ) {
		WP_CLI::log( 'Module: ' . ( portico_is_active( 'two-factor' ) ? 'on' : 'off, nobody is asked for a code' ) );
	}
	WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array( 'ID', 'email', 'app', 'required', 'exempt', 'backup_codes' ) );
}

/**
 * Removes the app and backup codes of a user. If the second step is required, the next sign-in sets it up again.
 *
 * ## OPTIONS
 *
 * <user>
 * : ID, login or email.
 *
 * @param array $args Positional arguments.
 */
function portico_cli_two_factor_reset( $args ) {
	portico_two_factor_install();
	$user = portico_cli_two_factor_user( $args[0] );
	if ( ! portico_two_factor_delete( $user->ID ) ) {
		WP_CLI::warning( "The second step of $user->user_email was not set up." );
		return;
	}
	portico_event( 'two_factor_reset', array( 'user_id' => $user->ID ) );
	WP_CLI::success( "The second step of $user->user_email is reset." );
}

/**
 * Lets a user sign in without the required second step, or cancels that.
 *
 * ## OPTIONS
 *
 * <action>
 * : What to do.
 * ---
 * options:
 *   - add
 *   - remove
 * ---
 *
 * <user>
 * : ID, login or email.
 *
 * @param array $args Positional arguments.
 */
function portico_cli_two_factor_exempt( $args ) {
	$user = portico_cli_two_factor_user( $args[1] );
	$add  = 'add' === $args[0];
	portico_two_factor_set_exempt( $user->ID, $add );
	if ( portico_two_factor_is_exempt( $user->ID ) !== $add ) {
		WP_CLI::error( 'The exception was not saved.' );
	}
	WP_CLI::success( $user->user_email . ( $add ? ' is exempt.' : ' is no longer exempt.' ) );
}

/**
 * User by ID, username or email; if not found, the command ends with an error.
 *
 * @param string $user ID, username or email.
 * @return WP_User
 */
function portico_cli_two_factor_user( $user ) {
	return ( new WP_CLI\Fetchers\User() )->get_check( $user );
}
