<?php
/**
 * Module: custom login URL. With an empty URL the standard page stays in place.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

return array(
	'section'  => 'login',
	'enabled'  => true,
	'order'    => 20,
	'fields'   => array(
		'slug'   => array(
			'type'     => 'text',
			'default'  => '',
			'sanitize' => 'portico_sanitize_login_slug',
		),
		'target' => array(
			'type'    => 'select',
			'default' => '404',
			'choices' => array( '404', 'home', 'login', 'url' ),
		),
		'url'    => array(
			'type'    => 'url',
			'default' => '',
		),
	),
	'validate' => 'portico_validate_login_url',
	'labels'   => static fn() => array(
		'title'       => __( 'Own sign-in address', 'portico-login' ),
		'description' => __( 'The sign-in page opens only at your address. The standard addresses (wp-login.php, wp-admin for guests, /login, /admin) lead elsewhere.', 'portico-login' ),
		'fields'      => array(
			'slug'   => array(
				'label' => __( 'Sign-in address', 'portico-login' ),
				'help'  => __( 'The part after the site address: 5–60 lowercase letters, digits and hyphens. Empty — the standard address stays. Save the new address before you sign out.', 'portico-login' ),
			),
			'target' => array(
				'label'   => __( 'Where the standard addresses lead', 'portico-login' ),
				'help'    => __( 'If the site has no public sign-in page, that option leads to the home page.', 'portico-login' ),
				'choices' => array(
					'404'   => __( '"Page not found"', 'portico-login' ),
					'home'  => __( 'Home page', 'portico-login' ),
					'login' => __( 'Public sign-in page', 'portico-login' ),
					'url'   => __( 'Address below', 'portico-login' ),
				),
			),
			'url'    => array( 'label' => __( 'Address to lead to', 'portico-login' ) ),
		),
	),
);
