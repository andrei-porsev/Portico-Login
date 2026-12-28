<?php
/**
 * Module: buttons and links that open sign-in. The window and the sidebar are separate modules.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'display',
	'enabled' => false,
	'order'   => 50,
	'fields'  => array(
		'mode'  => array(
			'type'    => 'select',
			'default' => 'modal',
			'choices' => array( 'page', 'modal', 'sidebar' ),
		),
		'links' => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Sign-in buttons and links', 'portico-login' ),
		'description' => __( 'The "Sign-in" block, the [portico] shortcode and the portico-open CSS class. Without JavaScript they lead to the sign-in page.', 'portico-login' ),
		'fields'      => array(
			'mode'  => array(
				'label'   => __( 'Open sign-in as', 'portico-login' ),
				'help'    => __( 'A block or a shortcode can choose its own. If the chosen module below is switched off, the page opens.', 'portico-login' ),
				'choices' => array(
					'page'    => __( 'Page', 'portico-login' ),
					'modal'   => __( 'Modal window', 'portico-login' ),
					'sidebar' => __( 'Sidebar', 'portico-login' ),
				),
			),
			'links' => array(
				'label' => __( 'Ordinary links too', 'portico-login' ),
				'help'  => __( 'Links to the public sign-in page in menus and content open the same way.', 'portico-login' ),
			),
		),
	),
);
