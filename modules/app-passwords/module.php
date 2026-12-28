<?php
/**
 * Module: close application passwords.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'protection',
	'enabled' => true,
	'order'   => 30,
	'guard'   => true,
	'labels'  => static fn() => array(
		'title'       => __( 'Close application passwords', 'portico-login' ),
		'description' => __( 'Separate passwords for other programs. They work without the two-factor step. Turn off only if a program connects to the site this way.', 'portico-login' ),
	),
);
