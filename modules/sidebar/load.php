<?php
/**
 * Sidebar: a mode for sign-in buttons and links.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'portico_entry_modes', 'portico_sidebar_mode' );

/**
 * Adds a mode.
 *
 * @param array $modes Modes.
 * @return array
 */
function portico_sidebar_mode( $modes ) {
	$modes['sidebar'] = array(
		'class' => 'portico-window--sidebar' . ( 'left' === portico_get( 'sidebar', 'side' ) ? ' portico-window--left' : '' ),
		'style' => add_query_arg( 'ver', filemtime( __DIR__ . '/sidebar.css' ), plugins_url( 'sidebar.css', __FILE__ ) ),
	);

	return $modes;
}
