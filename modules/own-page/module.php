<?php
/**
 * Module: custom login page for visitors. There is no entry in Pages, the URL is in the settings.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

return array(
	'section' => 'display',
	'enabled' => false,
	'order'   => 40,
	'fields'  => array(
		'slug' => array(
			'type'     => 'text',
			'default'  => 'sign-in',
			'sanitize' => 'portico_sanitize_own_page_slug',
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Own sign-in page', 'portico-login' ),
		'description' => __( 'A separate page for visitors: sign-in, registration and password reset. It never shows the staff address.', 'portico-login' ),
		'fields'      => array(
			'slug' => array(
				'label' => __( 'Page address', 'portico-login' ),
				/* translators: %s: full address of the page. */
				'help'  => sprintf( __( 'Lowercase letters, digits and hyphens. Now: %s', 'portico-login' ), portico_own_page_url() ),
			),
		),
	),
);
