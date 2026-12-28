<?php
/**
 * Custom tables of the plugin and modules.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Full table name.
 *
 * @param string $name Short name: pending, limits, log.
 * @return string
 */
function portico_table( $name ) {
	global $wpdb;

	return $wpdb->prefix . 'portico_' . $name;
}

/**
 * Creates or updates a table if the schema version has changed.
 *
 * @param string $name    Short table name.
 * @param int    $version Schema version.
 * @param string $columns Fields and keys in the dbDelta() format.
 */
function portico_install_table( $name, $version, $columns ) {
	global $wpdb;

	$schema = get_option( 'portico_schema', array() );
	$schema = is_array( $schema ) ? $schema : array();
	if ( ( $schema[ $name ] ?? 0 ) === $version ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = portico_table( $name );
	dbDelta( "CREATE TABLE $table (\n$columns\n) " . $wpdb->get_charset_collate() . ';' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- check of a custom table.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
		$schema[ $name ] = $version;
		update_option( 'portico_schema', $schema );
	}
}
