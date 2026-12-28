<?php
/**
 * WooCommerce: plugin screens instead of store forms, emails, second factor in the account.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

// Plugin files are loaded before plugins_loaded, so the class is already known.
if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/account.php';
require_once __DIR__ . '/customers.php';

// URLs and registration, for all plugin screens.
add_filter( 'portico_account_url', 'portico_wc_customer_url', 10, 2 );
add_filter( 'portico_public_login_url', 'portico_wc_public_login_url', 20 );
add_filter( 'portico_can_register', 'portico_wc_can_register' );
add_filter( 'login_redirect', 'portico_wc_login_redirect', 10, 3 );
add_action( 'register_form', 'wc_registration_privacy_policy_text' );

// WooCommerce forms. Its handlers run on wp_loaded with priority 20.
add_action( 'wp_loaded', 'portico_wc_remove_handlers', 0 );
add_filter( 'wc_get_template', 'portico_wc_template', PHP_INT_MAX, 2 );
add_filter( 'woocommerce_registration_error_email_exists', 'portico_wc_login_link' );

// Account.
add_action( 'template_redirect', 'portico_wc_account_page', 5 );
add_action( 'wp_enqueue_scripts', 'portico_wc_styles' );
add_action( 'woocommerce_after_edit_account_form', 'portico_wc_two_factor_panel' );

// Customer account and store emails.
add_action( 'portico_event', 'portico_wc_new_customer', 10, 2 );
add_filter( 'send_retrieve_password_email', 'portico_wc_reset_mail', 10, 3 );
