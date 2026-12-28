<?php
/**
 * Module: brute-force protection.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'protection',
	'enabled' => true,
	'order'   => 10,
	'guard'   => true,
	'fields'  => array(
		'ip_attempts'      => array(
			'type'    => 'number',
			'default' => 10,
			'min'     => 3,
			'max'     => 100,
		),
		'account_attempts' => array(
			'type'    => 'number',
			'default' => 15,
			'min'     => 5,
			'max'     => 100,
		),
		'max_pause'        => array(
			'type'    => 'number',
			'default' => 60,
			'min'     => 1,
			'max'     => 1440,
		),
		'proxies'          => array(
			'type'     => 'textarea',
			'default'  => '',
			'sanitize' => static function ( $raw ) {
				$ranges = preg_split( '/[\s,]+/', is_string( $raw ) ? $raw : '', -1, PREG_SPLIT_NO_EMPTY );
				foreach ( $ranges as $range ) {
					$parts = explode( '/', $range, 2 );
					$ip    = filter_var( $parts[0], FILTER_VALIDATE_IP );
					$bits  = $ip ? 8 * strlen( inet_pton( $ip ) ) : 0;
					$mask  = filter_var( $parts[1] ?? $bits, FILTER_VALIDATE_INT );
					// A /0 subnet would trust the header from any visitor.
					if ( ! $ip || false === $mask || $mask < 1 || $mask > $bits ) {
						/* translators: %s: what was entered. */
						return new WP_Error( 'portico_proxy', sprintf( __( 'Not an IP address or network: %s', 'portico-login' ), sanitize_text_field( $range ) ) );
					}
				}
				return implode( "\n", $ranges );
			},
		),
		'proxy_header'     => array(
			'type'    => 'select',
			'default' => 'X-Forwarded-For',
			'choices' => array( 'X-Forwarded-For', 'CF-Connecting-IP', 'X-Real-IP' ),
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Limit attempts', 'portico-login' ),
		'description' => __( 'After several wrong attempts the next one has to wait: one minute, then two, four and so on. Sign-in, password recovery, registration, REST and XML-RPC are counted. A device that has already signed in has its own counter, so a stranger cannot lock the owner out.', 'portico-login' ),
		'fields'      => array(
			'ip_attempts'      => array( 'label' => __( 'Attempts from one IP address', 'portico-login' ) ),
			'account_attempts' => array(
				'label' => __( 'Attempts for one account', 'portico-login' ),
				'help'  => __( 'From all addresses together. The pause for an account is never longer than 15 minutes.', 'portico-login' ),
			),
			'max_pause'        => array( 'label' => __( 'Longest pause, minutes', 'portico-login' ) ),
			'proxies'          => array(
				'label' => __( 'Trusted proxies', 'portico-login' ),
				'help'  => __( 'Leave empty if visitors connect to the server directly. Otherwise list the proxy addresses or networks, one per line: 10.0.0.1 or 10.0.0.0/8. The visitor address is taken from the header only for them.', 'portico-login' ),
			),
			'proxy_header'     => array( 'label' => __( 'Header with the visitor address', 'portico-login' ) ),
		),
	),
);
