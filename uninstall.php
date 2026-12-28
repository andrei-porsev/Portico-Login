<?php
/**
 * Plugin removal: settings and module data (modules/<module>/uninstall.php).
 *
 * @package portico-login
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Options go before the tables: a running log module records the deletion of the settings.
delete_option( 'portico_settings' );
delete_option( 'portico_guards' );
delete_option( 'portico_schema' );

foreach ( array_filter( (array) glob( __DIR__ . '/modules/*/uninstall.php' ) ) as $portico_file ) {
	require $portico_file;
}

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'portico_pending' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- deletion of a custom table.
