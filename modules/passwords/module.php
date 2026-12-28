<?php
/**
 * Module: password check.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section'  => 'passwords',
	'enabled'  => true,
	'order'    => 10,
	'fields'   => array(
		'min'         => array(
			'type'    => 'number',
			'default' => 15,
			'min'     => 8,
			'max'     => 128,
		),
		'max'         => array(
			'type'    => 'number',
			'default' => 128,
			'min'     => 64,
			// WordPress does not hash more than 4096 bytes, a character takes up to 4 bytes.
			'max'     => 1024,
		),
		'breached'    => array(
			'type'    => 'bool',
			'default' => false,
		),
		'composition' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'validate' => static fn( array $values ) => $values['min'] > $values['max']
		? array( 'min' => __( 'The minimum length cannot be greater than the maximum length.', 'portico-login' ) )
		: array(),
	'labels'   => static fn() => array(
		'title'       => __( 'Password check', 'portico-login' ),
		'description' => __( 'Checks a password when a person sets a new one: by a link from an email, in the profile, on registration, over REST and in WooCommerce forms. Common passwords and passwords with the email, the name or the site name are refused. Existing passwords keep working and never expire.', 'portico-login' ),
		'fields'      => array(
			'min'         => array(
				'label' => __( 'Minimum length, characters', 'portico-login' ),
				'help'  => __( 'NIST recommends 15 when the password is the only protection and at least 8 with two-factor sign-in.', 'portico-login' ),
			),
			'max'         => array(
				'label' => __( 'Maximum length, characters', 'portico-login' ),
				'help'  => __( 'A longer password is refused, not cut. From 64 to 1024.', 'portico-login' ),
			),
			'breached'    => array(
				'label' => __( 'Refuse passwords from data breaches', 'portico-login' ),
				'help'  => __( 'Asks the Have I Been Pwned service. Only the first 5 characters of the password hash are sent, never the password, the email or the site address. If the service does not answer within 2 seconds, the other rules decide.', 'portico-login' ),
			),
			'composition' => array(
				'label' => __( 'Require a digit and a symbol', 'portico-login' ),
				'help'  => __( 'NIST advises against such rules: people make predictable changes such as Password1!, and length protects better.', 'portico-login' ),
			),
		),
	),
);
