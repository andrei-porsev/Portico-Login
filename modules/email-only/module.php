<?php
/**
 * Module: sign-in by email only.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'login',
	'enabled' => true,
	'order'   => 10,
	'guard'   => true,
	'labels'  => static fn() => array(
		'title'       => __( 'Sign in with email only', 'portico-login' ),
		'description' => __( 'A username is not accepted in any form, REST or XML-RPC.', 'portico-login' ),
	),
);
