<?php
/**
 * Module: close XML-RPC.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'protection',
	'enabled' => true,
	'order'   => 20,
	'guard'   => true,
	'labels'  => static fn() => array(
		'title'       => __( 'Close XML-RPC', 'portico-login' ),
		'description' => __( 'An old way to manage the site from other programs, often used to guess passwords. Turn off if you use the WordPress mobile app or Jetpack.', 'portico-login' ),
	),
);
