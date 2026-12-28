<?php
/**
 * Modules: finding descriptions, state, loading code.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Option: slugs of enabled protection modules without which sign-in is closed. */
const PORTICO_GUARDS = 'portico_guards';

/**
 * The plugin is stopped by a constant in wp-config.php.
 *
 * @return bool
 */
function portico_is_stopped() {
	return defined( 'PORTICO_DISABLE' ) && PORTICO_DISABLE;
}

/**
 * Descriptions of all modules from modules/<module>/module.php.
 *
 * @return array<string, array> Module slug => description.
 */
function portico_modules() {
	static $modules = null;

	if ( null !== $modules ) {
		return $modules;
	}

	$modules = array();
	foreach ( array_filter( (array) glob( PORTICO_DIR . '/modules/*/module.php' ) ) as $file ) {
		try {
			$module = require $file;
		} catch ( Throwable $e ) {
			$module = null;
		}
		if ( ! is_array( $module ) ) {
			continue;
		}
		$slug             = basename( dirname( $file ) );
		$modules[ $slug ] = array_merge(
			array(
				'section' => '',
				'enabled' => false,
				'order'   => 10,
				'fields'  => array(),
				'guard'   => false,
				'step'    => false,
			),
			$module,
			array( 'dir' => dirname( $file ) )
		);
	}
	uasort( $modules, static fn( $a, $b ) => $a['order'] <=> $b['order'] );

	return $modules;
}

/**
 * Module texts in the user's language. Do not call before init: translations are not loaded yet.
 *
 * @param string $module Module slug.
 * @return array{title: string, description: string, fields: array}
 */
function portico_module_labels( $module ) {
	$labels = portico_modules()[ $module ]['labels'] ?? null;

	return array_merge(
		array(
			'title'       => $module,
			'description' => '',
			'fields'      => array(),
		),
		$labels ? $labels() : array()
	);
}

/**
 * The module is enabled in the settings.
 *
 * @param string $module Module slug.
 * @return bool
 */
function portico_is_enabled( $module ) {
	$modules = portico_modules();
	if ( ! isset( $modules[ $module ] ) ) {
		return false;
	}

	return (bool) ( portico_stored_settings()[ $module ]['enabled'] ?? $modules[ $module ]['enabled'] );
}

/**
 * The module is enabled and the plugin is not stopped.
 *
 * @param string $module Module slug.
 * @return bool
 */
function portico_is_active( $module ) {
	return ! portico_is_stopped() && portico_is_enabled( $module );
}

/**
 * Loads module code: data.php for disabled ones too, load.php for enabled ones, admin.php for enabled ones and only in the admin.
 * A broken module does not stop the site but gets into portico_broken_guards().
 */
function portico_load_modules() {
	foreach ( portico_modules() as $slug => $module ) {
		try {
			if ( is_file( $module['dir'] . '/data.php' ) ) {
				require_once $module['dir'] . '/data.php';
			}
			if ( ! portico_is_enabled( $slug ) || ! is_file( $module['dir'] . '/load.php' ) ) {
				continue;
			}
			require_once $module['dir'] . '/load.php';
			portico_loaded_modules( $slug );
			if ( is_admin() && is_file( $module['dir'] . '/admin.php' ) ) {
				require_once $module['dir'] . '/admin.php';
			}
		} catch ( Throwable $e ) {
			wp_trigger_error( __FUNCTION__, "module $slug: " . $e->getMessage(), E_USER_WARNING );
		}
	}

	portico_remember_guards();
}

/**
 * Modules whose code loaded without errors.
 *
 * @param string $add Slug of a loaded module or an empty string.
 * @return string[]
 */
function portico_loaded_modules( $add = '' ) {
	static $loaded = array();

	if ( '' !== $add ) {
		$loaded[] = $add;
	}

	return $loaded;
}

/**
 * Remembers enabled protection modules so that losing their files closes sign-in instead of dropping the check.
 */
function portico_remember_guards() {
	$modules = portico_modules();
	$stored  = portico_stored_guards();
	$guards  = array_merge(
		array_keys( array_filter( $modules, static fn( $module, $slug ) => $module['guard'] && portico_is_enabled( $slug ), ARRAY_FILTER_USE_BOTH ) ),
		array_filter( $stored, static fn( $slug ) => ! isset( $modules[ $slug ] ) )
	);

	if ( array_diff( $guards, $stored ) || array_diff( $stored, $guards ) ) {
		update_option( PORTICO_GUARDS, $guards );
	}
}

/**
 * Remembered protection modules.
 *
 * @return string[]
 */
function portico_stored_guards() {
	return array_filter( (array) get_option( PORTICO_GUARDS, array() ), 'is_string' );
}

/**
 * Enabled protection modules that do not work. Sign-in stays closed until the list is empty.
 *
 * @return string[]
 */
function portico_broken_guards() {
	$modules = portico_modules();
	$broken  = array_values( array_filter( portico_stored_guards(), static fn( $slug ) => ! isset( $modules[ $slug ] ) ) );

	foreach ( $modules as $slug => $module ) {
		if ( ! $module['guard'] || ! portico_is_enabled( $slug ) ) {
			continue;
		}
		if ( ! in_array( $slug, portico_loaded_modules(), true ) || ( $module['step'] && ! isset( portico_steps()[ $slug ] ) ) ) {
			$broken[] = $slug;
		}
	}

	return $broken;
}
