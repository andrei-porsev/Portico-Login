<?php
/**
 * Closes XML-RPC completely and removes links to it.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	exit( 'XML-RPC is disabled.' );
}

add_filter( 'xmlrpc_enabled', '__return_false', PHP_INT_MAX );
add_filter( 'wp_headers', 'portico_xmlrpc_headers' );
remove_action( 'wp_head', 'rsd_link' );

/**
 * Removes the XML-RPC URL from page headers.
 *
 * @param string[] $headers Headers.
 * @return string[]
 */
function portico_xmlrpc_headers( $headers ) {
	unset( $headers['X-Pingback'] );

	return $headers;
}
