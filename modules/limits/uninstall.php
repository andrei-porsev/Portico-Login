<?php
/**
 * Deletes the attempt counters.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'portico_limits' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- deletion of a custom table.
