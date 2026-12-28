<?php
/**
 * Module: sign-in, registration and passwords in the WooCommerce account and checkout. Does nothing without WooCommerce.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'integrations',
	'enabled' => true,
	'order'   => 90,
	'labels'  => static fn() => array(
		'title'       => __( 'WooCommerce', 'portico-login' ),
		'description' => __( 'Sign-in, registration and password reset in the customer account use the screens of this plugin. Customers manage the second step in their account details. Whether registration is open is decided by the WooCommerce setting.', 'portico-login' ),
	),
);
