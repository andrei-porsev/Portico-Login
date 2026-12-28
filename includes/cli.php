<?php
/**
 * WP-CLI commands. They work when the plugin is stopped and when modules are disabled.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the core commands and the module commands from modules/<module>/cli.php.
 */
function portico_load_cli() {
	WP_CLI::add_command( 'portico status', 'portico_cli_status' );
	WP_CLI::add_command( 'portico reset', 'portico_cli_reset' );
	WP_CLI::add_command( 'portico enable', 'portico_cli_enable' );
	WP_CLI::add_command( 'portico disable', 'portico_cli_disable' );

	foreach ( portico_modules() as $module ) {
		if ( is_file( $module['dir'] . '/cli.php' ) ) {
			require_once $module['dir'] . '/cli.php';
		}
	}
}

/**
 * Shows whether the plugin is running and which modules are on.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : Format of the module list.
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
function portico_cli_status( $args, $assoc_args ) {
	$rows = array();
	foreach ( portico_modules() as $slug => $module ) {
		$rows[] = array(
			'module'  => $slug,
			'section' => $module['section'],
			'enabled' => portico_is_enabled( $slug ) ? 'yes' : 'no',
			'running' => portico_is_active( $slug ) ? 'yes' : 'no',
		);
	}

	if ( 'table' === $assoc_args['format'] ) {
		WP_CLI::log( 'Portico Login ' . PORTICO_VERSION . ': ' . ( portico_is_stopped() ? 'stopped by PORTICO_DISABLE' : 'running' ) );
		$broken = portico_is_stopped() ? array() : portico_broken_guards();
		if ( $broken ) {
			WP_CLI::warning( 'Sign-in is closed, broken modules: ' . implode( ', ', $broken ) . '. Restore the files or run: wp portico disable <module>' );
		}
		if ( ! $rows ) {
			WP_CLI::log( 'No modules installed.' );
			return;
		}
	}
	WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array( 'module', 'section', 'enabled', 'running' ) );
}

/**
 * Resets the settings of all modules to defaults.
 *
 * ## OPTIONS
 *
 * [--yes]
 * : Skip the confirmation.
 *
 * @param array $args       Positional arguments.
 * @param array $assoc_args Associative arguments.
 */
function portico_cli_reset( $args, $assoc_args ) {
	WP_CLI::confirm( 'Reset all Portico Login settings to defaults?', $assoc_args );
	delete_option( PORTICO_OPTION );
	WP_CLI::success( 'Settings reset to defaults.' );
}

/**
 * Turns a module on.
 *
 * ## OPTIONS
 *
 * <module>
 * : Module name from `wp portico status`.
 *
 * @param array $args Positional arguments.
 */
function portico_cli_enable( $args ) {
	portico_cli_toggle( $args[0], true );
}

/**
 * Turns a module off.
 *
 * ## OPTIONS
 *
 * <module>
 * : Module name from `wp portico status`.
 *
 * @param array $args Positional arguments.
 */
function portico_cli_disable( $args ) {
	portico_cli_toggle( $args[0], false );
}

/**
 * Shared part of enable and disable.
 *
 * @param string $module  Module slug.
 * @param bool   $enabled New state.
 */
function portico_cli_toggle( $module, $enabled ) {
	$guards = portico_stored_guards();
	if ( ! $enabled && ! isset( portico_modules()[ $module ] ) && in_array( $module, $guards, true ) ) {
		update_option( PORTICO_GUARDS, array_values( array_diff( $guards, array( $module ) ) ) );
		WP_CLI::success( "Module '$module' is missing and no longer required for sign-in." );
		return;
	}
	if ( ! isset( portico_modules()[ $module ] ) ) {
		WP_CLI::error( "Module '$module' not found. See: wp portico status" );
	}
	portico_set_enabled( $module, $enabled );
	WP_CLI::success( "Module '$module' is " . ( $enabled ? 'on.' : 'off.' ) );
}
