<?php
/**
 * Deletes the log and its cleanup.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'portico_log' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- deletion of a custom table.
wp_clear_scheduled_hook( 'portico_log_clean' );
