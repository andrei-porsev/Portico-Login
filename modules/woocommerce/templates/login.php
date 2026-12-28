<?php
/**
 * Sign-in screen instead of the common WooCommerce form, for example when a guest pays for another person's order. The account accepts the form.
 *
 * @package portico-login
 * @var array $args message, redirect, hidden.
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}

if ( ! empty( $args['message'] ) ) {
	echo wp_kses_post( wpautop( $args['message'] ) );
}
portico_wc_render( 'login', array( 'redirect_to' => (string) ( $args['redirect'] ?? '' ) ) );
