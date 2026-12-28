<?php
/**
 * Deletes secrets, backup codes and exemptions.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'portico_two_factor' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- deletion of a custom table.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'portico_two_factor_codes' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- deletion of a custom table.
delete_metadata( 'user', 0, '_portico_two_factor_exempt', '', true );
