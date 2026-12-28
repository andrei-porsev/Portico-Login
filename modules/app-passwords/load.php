<?php
/**
 * Closes application passwords: no new ones can be created and old ones cannot sign in.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_is_application_passwords_available', '__return_false', PHP_INT_MAX );
