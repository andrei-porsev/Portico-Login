<?php
/**
 * Plugin Name: Portico Login
 * Description: One secure sign-in for the whole site. Every feature is a separate module that can be switched on and off.
 * Version: 0.2.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Author: Andrii Porsiev
 * Author URI: https://porsiev.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: portico-login
 * Domain Path: /languages
 * Update URI: false
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

define( 'PORTICO_VERSION', '0.2.0' );
define( 'PORTICO_FILE', __FILE__ );
define( 'PORTICO_DIR', __DIR__ );

require_once __DIR__ . '/includes/modules.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/tables.php';
require_once __DIR__ . '/includes/request.php';
require_once __DIR__ . '/includes/steps.php';
require_once __DIR__ . '/includes/gate.php';
require_once __DIR__ . '/includes/handler.php';
require_once __DIR__ . '/includes/screens.php';
require_once __DIR__ . '/includes/login-page.php';

add_action( 'plugins_loaded', 'portico_boot', 1 );
add_action( 'init', 'portico_load_translations', 0 );
add_action( 'change_locale', 'portico_load_translations' );

if ( is_admin() ) {
	require_once __DIR__ . '/admin/admin.php';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/includes/cli.php';
	portico_load_cli();
}

/**
 * Starts the modules and sign-in. The PORTICO_DISABLE constant keeps the standard WordPress login.
 */
function portico_boot() {
	if ( portico_is_stopped() ) {
		return;
	}

	portico_install_steps_table();
	portico_load_modules();
	portico_gate_hooks();
	portico_login_page_hooks();
}
