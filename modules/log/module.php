<?php
/**
 * Module: log.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'log',
	'enabled' => true,
	'order'   => 10,
	'fields'  => array(
		'days' => array(
			'type'    => 'number',
			'default' => 30,
			'min'     => 1,
			'max'     => 365,
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Event log', 'portico-login' ),
		'description' => __( 'Sign-ins, refusals, locks and changes of settings. Passwords and codes are never stored.', 'portico-login' ),
		'fields'      => array(
			'days' => array( 'label' => __( 'Keep events, days', 'portico-login' ) ),
		),
	),
);
