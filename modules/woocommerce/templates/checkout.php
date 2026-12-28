<?php
/**
 * Offer to sign in at checkout. With the entry module, sign-in opens in the chosen mode.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() || ( 'yes' !== get_option( 'woocommerce_enable_checkout_login_reminder' ) && ! WC()->checkout()->is_registration_enabled() ) ) {
	return;
}
if ( portico_is_active( 'entry' ) ) {
	portico_entry_enqueue();
}

wc_print_notice(
	sprintf(
		'%s <a class="portico-open" href="%s" rel="nofollow">%s</a>',
		esc_html__( 'Already have an account?', 'portico-login' ),
		esc_url( portico_wc_screen_url( 'login', wc_get_checkout_url() ) ),
		esc_html__( 'Sign in', 'portico-login' )
	),
	'notice'
);
