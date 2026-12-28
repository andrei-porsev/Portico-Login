<?php
/**
 * Request details: visitor address, path, form origin, executed file.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Visitor IP. The proxy header is trusted only when the request comes from a trusted address.
 *
 * @return string IP or an empty string.
 */
function portico_client_ip() {
	$remote  = portico_normalize_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	$proxies = preg_split( '/[\s,]+/', (string) portico_get( 'limits', 'proxies' ), -1, PREG_SPLIT_NO_EMPTY );
	if ( '' === $remote || ! $proxies || ! portico_ip_in( $remote, $proxies ) ) {
		return $remote;
	}

	$header = 'HTTP_' . strtoupper( strtr( (string) portico_get( 'limits', 'proxy_header' ), '-', '_' ) );
	$chain  = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ?? '' ) ) );
	// Right to left: the visitor can forge the left part of X-Forwarded-For.
	foreach ( array_reverse( $chain ) as $ip ) {
		$ip = portico_normalize_ip( trim( $ip ) );
		if ( '' === $ip ) {
			break;
		}
		if ( ! portico_ip_in( $ip, $proxies ) ) {
			return $ip;
		}
	}

	return $remote;
}

/**
 * Validates an IP. Converts IPv4 written as IPv6 (::ffff:192.0.2.1) to the usual form.
 *
 * @param string $ip Address.
 * @return string IP or an empty string.
 */
function portico_normalize_ip( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	$bytes = inet_pton( $ip );

	return str_starts_with( $bytes, str_repeat( "\0", 10 ) . "\xFF\xFF" ) ? inet_ntop( substr( $bytes, 12 ) ) : $ip;
}

/**
 * The IP is in a list of addresses and subnets.
 *
 * @param string   $ip     Address to check.
 * @param string[] $ranges Addresses and subnets: 10.0.0.1, 10.0.0.0/8, 2001:db8::/32.
 * @return bool
 */
function portico_ip_in( $ip, array $ranges ) {
	$ip_bytes = inet_pton( $ip );

	foreach ( $ranges as $range ) {
		$parts = explode( '/', $range, 2 );
		if ( ! filter_var( $parts[0], FILTER_VALIDATE_IP ) ) {
			continue;
		}
		$net_bytes = inet_pton( $parts[0] );
		if ( strlen( $net_bytes ) !== strlen( $ip_bytes ) ) {
			continue;
		}
		$bits  = (int) ( $parts[1] ?? 8 * strlen( $net_bytes ) );
		$bytes = intdiv( $bits, 8 );
		$rest  = $bits % 8;
		if ( substr( $ip_bytes, 0, $bytes ) !== substr( $net_bytes, 0, $bytes ) ) {
			continue;
		}
		$mask = 0xFF & ( 0xFF << ( 8 - $rest ) );
		if ( 0 === $rest || ( ord( $ip_bytes[ $bytes ] ) & $mask ) === ( ord( $net_bytes[ $bytes ] ) & $mask ) ) {
			return true;
		}
	}

	return false;
}

/**
 * The form was sent from a page of this site, not from another one.
 *
 * @return bool
 */
function portico_is_own_origin() {
	$origin = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ?? '' ) );
	$site   = sanitize_key( wp_unslash( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' ) );

	if ( '' !== $origin && 'null' !== $origin ) {
		$own = array_map( 'portico_url_host', array( home_url(), get_option( 'siteurl' ) ) );
		return in_array( portico_url_host( $origin ), $own, true );
	}
	if ( '' !== $site ) {
		return in_array( $site, array( 'same-origin', 'none' ), true );
	}

	// Old browsers send none of these headers.
	return '' === $origin;
}

/**
 * Host with port from a URL, without default ports.
 *
 * @param string $url Address.
 * @return string
 */
function portico_url_host( $url ) {
	$parts = wp_parse_url( $url );
	$port  = (int) ( $parts['port'] ?? 0 );

	return strtolower( $parts['host'] ?? '' ) . ( in_array( $port, array( 0, 80, 443 ), true ) ? '' : ':' . $port );
}

/**
 * Request path relative to the home URL, without slashes at the ends.
 *
 * @return string
 */
function portico_request_path() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with the plugin's strings.
	$path = rawurldecode( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) );
	$home = trim( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ), '/' );
	$path = trim( $path, '/' );

	if ( '' !== $home && ( $path === $home || str_starts_with( $path, $home . '/' ) ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}

	return $path;
}

/**
 * Name of the file the server started the request with. Does not depend on the request URL.
 *
 * @return string
 */
function portico_main_script() {
	$files = get_included_files();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared with the list of executed files.
	$script = realpath( (string) ( $_SERVER['SCRIPT_FILENAME'] ?? '' ) );

	// With auto_prepend_file set on the server, the first file is not the requested one.
	return basename( in_array( $script, $files, true ) ? $script : ( $files[0] ?? '' ) );
}

/**
 * String from form data.
 *
 * @param array  $input Form data.
 * @param string $key   Key.
 * @return string Value as received, slashed; an empty string if it is not a string.
 */
function portico_input( array $input, $key ) {
	return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
}
