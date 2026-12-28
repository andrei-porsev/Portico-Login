<?php
/**
 * Password check: rules and all places where a person sets a password.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/forms.php';

add_filter( 'portico_password_errors', 'portico_passwords_rules', 10, 3 );

// New password screen.
add_action( 'resetpass_form', 'portico_passwords_hints' );

// WordPress: password reset in third-party forms, profile and new user, REST.
add_action( 'validate_password_reset', 'portico_passwords_on_reset', 10, 2 );
add_action( 'user_profile_update_errors', 'portico_passwords_on_profile', 10, 3 );
add_filter( 'rest_dispatch_request', 'portico_passwords_on_rest', PHP_INT_MAX, 3 );

// WooCommerce: registration, account, checkout, account after the order.
add_filter( 'woocommerce_process_registration_errors', 'portico_passwords_on_wc_register', 10, 4 );
add_action( 'woocommerce_save_account_details_errors', 'portico_passwords_on_wc_account', 10, 2 );
add_action( 'woocommerce_after_checkout_validation', 'portico_passwords_on_wc_checkout', 10, 2 );
add_filter( 'woocommerce_registration_errors', 'portico_passwords_on_wc_order_account', 10, 3 );
