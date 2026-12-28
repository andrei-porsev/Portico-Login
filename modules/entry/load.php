<?php
/**
 * Sign-in buttons and links: block, shortcode, CSS class, plain links and responses for the window.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/window.php';

add_action( 'init', 'portico_entry_register' );
add_action( 'enqueue_block_editor_assets', 'portico_entry_editor_data' );

add_filter( 'render_block', 'portico_entry_detect' );
add_filter( 'the_content', 'portico_entry_detect', PHP_INT_MAX );
add_filter( 'wp_nav_menu', 'portico_entry_detect' );
add_filter( 'widget_text', 'portico_entry_detect' );

add_action( 'wp_ajax_portico_entry', 'portico_entry_respond' );
add_action( 'wp_ajax_nopriv_portico_entry', 'portico_entry_respond' );
