<?php
/**
 * Translations of the plugin and its modules in one text domain.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads translations: wp-content/languages/plugins/ first, then languages/ of the plugin and the modules.
 * A string comes from the first file that has it, so a site can override a bundled translation.
 */
function portico_load_translations() {
	$dirs = array( WP_LANG_DIR . '/plugins', PORTICO_DIR . '/languages' );
	foreach ( portico_modules() as $slug => $module ) {
		// Texts of disabled modules are needed only in the admin.
		if ( is_admin() || portico_is_active( $slug ) ) {
			$dirs[] = $module['dir'] . '/languages';
		}
	}

	$locale = determine_locale();
	foreach ( $dirs as $dir ) {
		load_textdomain( 'portico-login', $dir . '/portico-login-' . $locale . '.mo', $locale );
	}
}
