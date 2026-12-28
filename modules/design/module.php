<?php
/**
 * Module: design of the sign-in screens. All look settings are one `look` field, look.php lists its contents.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/colors.php';
require_once __DIR__ . '/look.php';

return array(
	'section' => 'design',
	'enabled' => true,
	'order'   => 5,
	'fields'  => array(
		'look' => array(
			// The type gives the field group a fieldset and legend; sanitize validates the values.
			'type'     => 'multiselect',
			'choices'  => array(),
			'default'  => array(),
			'sanitize' => 'portico_sanitize_look_field',
			'render'   => static function ( $id, $name ) {
				require_once __DIR__ . '/form.php';
				portico_render_look( $id, $name );
			},
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Look of the sign-in screens', 'portico-login' ),
		'description' => __( 'One look for every page with the plugin forms. Switch it off to return to the plain one.', 'portico-login' ),
		'fields'      => array(
			'look' => array( 'label' => __( 'Ready-made set', 'portico-login' ) ),
		),
	),
);
