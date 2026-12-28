<?php
/**
 * Modal window: a mode for sign-in buttons and links.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'portico_entry_modes', 'portico_modal_mode' );

/**
 * Adds a mode.
 *
 * @param array $modes Modes.
 * @return array
 */
function portico_modal_mode( $modes ) {
	$modes['modal'] = array(
		'class' => 'portico-window--modal',
		'style' => add_query_arg( 'ver', filemtime( __DIR__ . '/modal.css' ), plugins_url( 'modal.css', __FILE__ ) ),
	);

	return $modes;
}
