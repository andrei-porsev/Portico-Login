<?php
/**
 * Module: sign-in in a modal window. Buttons and links of the entry module open it.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'display',
	'enabled' => false,
	'order'   => 60,
	'labels'  => static fn() => array(
		'title'       => __( 'Modal window', 'portico-login' ),
		'description' => __( 'Sign-in opens over the page, in the middle. Works together with "Sign-in buttons and links".', 'portico-login' ),
	),
);
