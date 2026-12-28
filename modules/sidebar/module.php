<?php
/**
 * Module: sign-in in a sidebar. Buttons and links of the entry module open it.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'display',
	'enabled' => false,
	'order'   => 70,
	'fields'  => array(
		'side' => array(
			'type'    => 'select',
			'default' => 'right',
			'choices' => array( 'right', 'left' ),
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Sidebar', 'portico-login' ),
		'description' => __( 'Sign-in slides in from the edge of the screen. Works together with "Sign-in buttons and links".', 'portico-login' ),
		'fields'      => array(
			'side' => array(
				'label'   => __( 'Side', 'portico-login' ),
				'choices' => array(
					'right' => __( 'Right', 'portico-login' ),
					'left'  => __( 'Left', 'portico-login' ),
				),
			),
		),
	),
);
