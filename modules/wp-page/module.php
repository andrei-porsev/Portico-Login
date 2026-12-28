<?php
/**
 * Module: design of the standard WordPress login page.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'display',
	'enabled' => true,
	'order'   => 30,
	'labels'  => static fn() => array(
		'title'       => __( 'WordPress sign-in page', 'portico-login' ),
		'description' => __( 'The page at the staff address gets the look from the "Design" section. Switched off — it stays plain.', 'portico-login' ),
	),
);
