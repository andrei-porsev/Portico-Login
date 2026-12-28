<?php
/**
 * Account: screens for a guest, new password through the emailed link, the customer's second factor.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Screen and form result, ready before the page is output.
 *
 * @return array Reference: screen, args, two_factor.
 */
function &portico_wc_view() {
	static $view = array(
		'screen'     => '',
		'args'       => array(),
		'two_factor' => null,
	);

	return $view;
}

/**
 * Handles the account forms before the page is output.
 */
function portico_wc_account_page() {
	if ( ! is_account_page() || '' === portico_wc_account_url() ) {
		return;
	}

	$screen = portico_wc_requested_screen();
	if ( '' !== $screen ) {
		portico_wc_headers();
		portico_wc_guest( $screen );
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification -- portico_two_factor_manage() verifies the token, navigation changes nothing.
	if ( is_wc_endpoint_url( 'edit-account' ) && portico_is_active( 'two-factor' ) ) {
		portico_wc_headers();
		if ( isset( $_POST['portico_do'] ) || isset( $_POST['portico_setup'] ) ) {
			$view               = &portico_wc_view();
			$view['two_factor'] = portico_two_factor_manage( $_POST );
		}
		return;
	}

	// Sign-in link opened by a user who is already signed in.
	$redirect = sanitize_url( wp_unslash( portico_input( $_GET, 'redirect_to' ) ) );
	// phpcs:enable WordPress.Security.NonceVerification
	if ( '' !== $redirect && is_user_logged_in() && ! is_wc_endpoint_url() ) {
		wp_safe_redirect( portico_destination( wp_get_current_user(), $redirect ) );
		exit;
	}
}

/**
 * Screen by URL.
 *
 * @return string An empty string when WooCommerce shows the page.
 */
function portico_wc_requested_screen() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- choice of the screen.
	if ( is_wc_endpoint_url( 'lost-password' ) ) {
		return empty( $_GET['show-reset-form'] ) ? 'recover' : 'reset';
	}
	if ( is_user_logged_in() ) {
		return '';
	}
	$screen = sanitize_key( portico_input( $_GET, 'screen' ) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return in_array( $screen, array( 'step', 'register' ), true ) ? $screen : 'login';
}

/**
 * The page is not cached, not embedded on other sites and does not pass its URL on.
 */
function portico_wc_headers() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- shared constant of cache plugins.
	}
	nocache_headers();
	// WooCommerce removes no-store for guests, and the page can contain keys and codes.
	header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0, private' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	portico_referrer_header();
}

/**
 * Prepares the screen and accepts its form.
 *
 * @param string $screen Screen.
 */
function portico_wc_guest( $screen ) {
	// phpcs:disable WordPress.Security.NonceVerification -- portico_process() verifies the token.
	$redirect = sanitize_url( wp_unslash( portico_input( $_REQUEST, 'redirect_to' ) ) );
	$args     = array(
		'redirect_to' => $redirect,
		'hidden'      => '' === $redirect && 'login' === $screen ? array( 'redirect_to' => portico_wc_current_url() ) : array(),
	);

	if ( isset( $_POST['portico_action'] ) ) {
		if ( 'login' === $screen && '' !== $redirect ) {
			// The account URL itself is not needed in links to other screens.
			$args['redirect_to'] = portico_wc_current_url() === $redirect ? '' : $redirect;
			$args['hidden']      = array( 'redirect_to' => $redirect );
		}
		$args['values'] = array(
			'log'        => sanitize_text_field( wp_unslash( portico_input( $_POST, 'log' ) ) ),
			'rememberme' => ! empty( $_POST['rememberme'] ),
			'user_email' => sanitize_text_field( wp_unslash( portico_input( $_POST, 'user_email' ) ) ),
		);
		if ( 'reset' === $screen ) {
			$args['hidden'] = array(
				'rp_login' => sanitize_text_field( wp_unslash( portico_input( $_POST, 'rp_login' ) ) ),
				'rp_key'   => sanitize_text_field( wp_unslash( portico_input( $_POST, 'rp_key' ) ) ),
			);
		}

		list( $screen, $args ) = portico_wc_result( $screen, portico_process( $screen, $_POST ), $args );
	}
	// phpcs:enable WordPress.Security.NonceVerification

	if ( 'register' === $screen && ! portico_can_register() ) {
		$screen = 'message';
		$args   = array( 'errors' => new WP_Error( 'portico_register', __( 'Registration is closed.', 'portico-login' ) ) );
	}
	if ( 'step' === $screen ) {
		$args['pending'] = portico_get_pending();
		if ( ! $args['pending'] ) {
			$screen = 'message';
			$args   = array( 'errors' => portico_pending_expired() );
		}
	}

	$view           = &portico_wc_view();
	$view['screen'] = $screen;
	$view['args']   = $args;
}

/**
 * Account section the guest opened: after sign-in they return to it.
 *
 * @return string
 */
function portico_wc_current_url() {
	$account  = portico_wc_account_url();
	$endpoint = WC()->query->get_current_endpoint();
	if ( '' === $endpoint || in_array( $endpoint, array( 'lost-password', 'customer-logout' ), true ) ) {
		return $account;
	}

	return wc_get_endpoint_url( $endpoint, (string) get_query_var( $endpoint ), $account );
}

/**
 * Next screen after the form is submitted. Redirects itself on success and on a new step.
 *
 * @param string $screen Submitted screen.
 * @param array  $result Result of portico_process().
 * @param array  $args   Screen data.
 * @return array{0: string, 1: array} Screen and its data.
 */
function portico_wc_result( $screen, array $result, array $args ) {
	switch ( $result['status'] ) {
		case 'step':
			wp_safe_redirect( portico_wc_screen_url( 'step' ) );
			exit;

		case 'sent':
			$args['notice'] = 'register' === $screen
				? __( 'Check your email. If the address is correct, we have sent a message with the next steps.', 'portico-login' )
				: __( 'Check your email. If this address has an account, we have sent a link to set a new password.', 'portico-login' );
			return array( 'message', $args );

		case 'done':
			$url = 'reset' === $screen ? portico_wc_after_reset( $result['user'] ) : $result['redirect'];
			wp_safe_redirect( $url );
			exit;
	}

	$args['errors'] = $result['errors'];
	if ( $result['expired'] ) {
		$args['screens'] = array( 'reset' === $screen ? 'recover' : 'login' );
		return array( 'message', $args );
	}

	return array( $screen, $args );
}

/**
 * The password is saved: sign-in comes next. A new customer with items in the cart returns to checkout after sign-in.
 *
 * @param WP_User $user User.
 * @return string Redirect URL; WooCommerce reports the new password by the password-reset parameter.
 */
function portico_wc_after_reset( WP_User $user ) {
	WC_Shortcode_My_Account::set_reset_password_cookie();
	/** This action is documented in WC_Form_Handler::process_reset_password() */
	do_action( 'woocommerce_customer_reset_password', $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce event, the plugin replaces its form.

	$url = add_query_arg( 'password-reset', 'true', portico_wc_account_url() );

	return WC()->cart && ! WC()->cart->is_empty() ? add_query_arg( 'redirect_to', rawurlencode( wc_get_checkout_url() ), $url ) : $url;
}

/**
 * Outputs the prepared screen instead of the WooCommerce template.
 *
 * @param array $template Template data: key and login for a new password, form for recovery.
 */
function portico_wc_render_account( array $template ) {
	$view   = portico_wc_view();
	$screen = $view['screen'];
	$args   = $view['args'];

	if ( isset( $template['key'], $template['login'] ) && 'message' !== $screen ) {
		// WooCommerce has already checked the key from the link.
		$screen         = 'reset';
		$args['hidden'] = array(
			'rp_login' => $template['login'],
			'rp_key'   => $template['key'],
		);
	} elseif ( 'reset' === $screen && empty( $args['hidden']['rp_key'] ) ) {
		$screen = 'recover';
	}

	if ( 'message' === $screen ) {
		$args += array( 'screens' => array( 'login' ) );
	}
	portico_wc_render( '' === $screen ? 'login' : $screen, $args );
}

/**
 * Second factor below the "Account details" form.
 */
function portico_wc_two_factor_panel() {
	if ( ! portico_is_active( 'two-factor' ) || '' === portico_wc_account_url() ) {
		return;
	}

	$result = portico_wc_view()['two_factor'];
	$url    = wc_get_endpoint_url( 'edit-account', '', portico_wc_account_url() ) . '#portico-two-factor';

	echo '<div id="portico-two-factor" class="portico-shop-anchor">';
	portico_wc_frame( static fn() => portico_two_factor_render_panel( $result, $url ) );
	echo '</div>';
}
