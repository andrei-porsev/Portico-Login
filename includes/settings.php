<?php
/**
 * Settings of all modules: one option, defaults come from the module descriptions.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

const PORTICO_OPTION = 'portico_settings';

/**
 * Stored in the database, without defaults.
 *
 * @return array<string, array> Module slug => values, including `enabled`.
 */
function portico_stored_settings() {
	$stored = get_option( PORTICO_OPTION, array() );

	return is_array( $stored ) ? $stored : array();
}

/**
 * Module setting value.
 *
 * @param string $module Module slug.
 * @param string $key    Field key from the module description.
 * @return mixed Stored or default value; null when there is no such field.
 */
function portico_get( $module, $key ) {
	$field = portico_modules()[ $module ]['fields'][ $key ] ?? null;
	if ( null === $field ) {
		return null;
	}

	return portico_stored_settings()[ $module ][ $key ] ?? $field['default'];
}

/**
 * Enables or disables a module.
 *
 * @param string $module  Module slug.
 * @param bool   $enabled New state.
 */
function portico_set_enabled( $module, $enabled ) {
	$settings                       = portico_stored_settings();
	$settings[ $module ]['enabled'] = (bool) $enabled;
	update_option( PORTICO_OPTION, $settings );
}

/**
 * Validates and saves the modules of one section. A module with an error keeps its previous values.
 * The calling code checks permissions and the nonce.
 *
 * @param string $section Admin section.
 * @param array  $input   Module slug => form values, unslashed.
 * @return array<string, array<string, string>> Errors: module slug => field key => text.
 */
function portico_save_section( $section, array $input ) {
	$settings = portico_stored_settings();
	$errors   = array();

	foreach ( portico_modules() as $slug => $module ) {
		if ( $module['section'] !== $section || ! isset( $input[ $slug ] ) || ! is_array( $input[ $slug ] ) ) {
			continue;
		}

		$values = array();
		foreach ( $module['fields'] as $key => $field ) {
			$raw   = $input[ $slug ][ $key ] ?? null;
			$value = isset( $field['sanitize'] ) ? $field['sanitize']( $raw ) : portico_sanitize( $field, $raw );
			if ( is_wp_error( $value ) ) {
				$errors[ $slug ][ $key ] = $value->get_error_message();
				continue;
			}
			$values[ $key ] = $value;
		}

		if ( empty( $errors[ $slug ] ) && isset( $module['validate'] ) ) {
			$errors[ $slug ] = $module['validate']( $values );
		}
		if ( ! empty( $errors[ $slug ] ) ) {
			continue;
		}

		$settings[ $slug ] = array( 'enabled' => ! empty( $input[ $slug ]['enabled'] ) ) + $values;
	}

	update_option( PORTICO_OPTION, $settings );

	return array_filter( $errors );
}

/**
 * Casts a value to the field type.
 *
 * @param array $field Field description.
 * @param mixed $raw   Form value; null when the field was not submitted.
 * @return mixed|WP_Error Clean value or an error.
 */
function portico_sanitize( array $field, $raw ) {
	if ( 'bool' === $field['type'] ) {
		return ! empty( $raw );
	}

	if ( 'multiselect' === $field['type'] ) {
		$raw = is_array( $raw ) ? array_filter( $raw, 'is_string' ) : array();
		return array_values( array_intersect( $field['choices'], $raw ) );
	}

	$raw = is_scalar( $raw ) ? trim( (string) $raw ) : null;
	if ( null === $raw ) {
		return new WP_Error( 'portico_missing', __( 'The value is missing.', 'portico-login' ) );
	}

	switch ( $field['type'] ) {
		case 'number':
			$value = filter_var( $raw, FILTER_VALIDATE_INT );
			if ( false === $value || $value < $field['min'] || $value > $field['max'] ) {
				/* translators: 1: smallest allowed number, 2: largest allowed number. */
				return new WP_Error( 'portico_number', sprintf( __( 'Enter a whole number from %1$d to %2$d.', 'portico-login' ), $field['min'], $field['max'] ) );
			}
			return $value;

		case 'select':
			if ( ! in_array( $raw, $field['choices'], true ) ) {
				return new WP_Error( 'portico_choice', __( 'Choose one of the listed options.', 'portico-login' ) );
			}
			return $raw;

		case 'email':
			if ( '' !== $raw && ! is_email( $raw ) ) {
				return new WP_Error( 'portico_email', __( 'Enter a valid email address.', 'portico-login' ) );
			}
			return sanitize_email( $raw );

		case 'url':
			$value = esc_url_raw( $raw, array( 'http', 'https' ) );
			// esc_url_raw() itself adds http:// to a string without a scheme.
			if ( '' !== $raw && ( ! preg_match( '~^https?://~i', $raw ) || ! wp_parse_url( $value, PHP_URL_HOST ) ) ) {
				return new WP_Error( 'portico_url', __( 'Enter a full address that starts with https://', 'portico-login' ) );
			}
			return $value;

		case 'color':
			if ( '' !== $raw && ! sanitize_hex_color( $raw ) ) {
				return new WP_Error( 'portico_color', __( 'Enter a color such as #00e5ff.', 'portico-login' ) );
			}
			return $raw;

		case 'textarea':
			return sanitize_textarea_field( $raw );

		default:
			return sanitize_text_field( $raw );
	}
}
