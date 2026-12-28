<?php
/**
 * Account URLs, replacement of WooCommerce templates and form handlers.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Account.
 *
 * @return string An empty string when no account page is chosen.
 */
function portico_wc_account_url() {
	return wc_get_page_id( 'myaccount' ) > 0 ? (string) wc_get_page_permalink( 'myaccount' ) : '';
}

/**
 * Screen URL in the account.
 *
 * @param string $screen   login, step, register, recover, reset.
 * @param string $redirect Where to return after sign-in.
 * @return string
 */
function portico_wc_screen_url( $screen, $redirect = '' ) {
	$account = portico_wc_account_url();
	$urls    = array(
		'login'    => $account,
		'step'     => add_query_arg( 'screen', 'step', $account ),
		'register' => add_query_arg( 'screen', 'register', $account ),
		'recover'  => wc_get_endpoint_url( 'lost-password', '', $account ),
		'reset'    => add_query_arg( 'show-reset-form', 'true', wc_get_endpoint_url( 'lost-password', '', $account ) ),
	);

	return '' === $redirect ? $urls[ $screen ] : add_query_arg( 'redirect_to', rawurlencode( $redirect ), $urls[ $screen ] );
}

/**
 * Account for a customer; staff keep the dashboard.
 *
 * @param string  $url  Default URL.
 * @param WP_User $user User.
 * @return string
 */
function portico_wc_customer_url( $url, $user ) {
	$account = portico_wc_account_url();

	return '' === $account || $user->has_cap( 'edit_posts' ) ? $url : $account;
}

/**
 * Public login page if the plugin has no custom page.
 *
 * @param string $url Address.
 * @return string
 */
function portico_wc_public_login_url( $url ) {
	return '' === $url ? portico_wc_account_url() : $url;
}

/**
 * Registration is also opened by the WooCommerce setting.
 *
 * @param bool $can Opened by the WordPress setting.
 * @return bool
 */
function portico_wc_can_register( $can ) {
	return $can || 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
}

/**
 * A customer without a requested URL gets to the account, not the dashboard.
 *
 * @param string           $url       Redirect URL.
 * @param string           $requested Requested URL.
 * @param WP_User|WP_Error $user      User.
 * @return string
 */
function portico_wc_login_redirect( $url, $requested, $user ) {
	return '' === $requested && $user instanceof WP_User ? portico_wc_customer_url( $url, $user ) : $url;
}

/**
 * Only the plugin handler accepts registration and passwords: WooCommerce answers reveal whether the email exists.
 * includes/gate.php checks sign-in from a WooCommerce form.
 */
function portico_wc_remove_handlers() {
	if ( '' === portico_wc_account_url() ) {
		return;
	}
	foreach ( array( 'process_registration', 'process_lost_password', 'process_reset_password' ) as $method ) {
		remove_action( 'wp_loaded', array( 'WC_Form_Handler', $method ), 20 );
	}
}

/**
 * Puts the plugin screens in place of the sign-in templates.
 *
 * @param string $file Template file.
 * @param string $name Template name.
 * @return string
 */
function portico_wc_template( $file, $name ) {
	$templates = array(
		'myaccount/form-login.php'          => 'account',
		'myaccount/form-lost-password.php'  => 'account',
		'myaccount/form-reset-password.php' => 'account',
		'checkout/form-login.php'           => 'checkout',
		'global/form-login.php'             => 'login',
	);

	return isset( $templates[ $name ] ) && '' !== portico_wc_account_url() ? __DIR__ . '/templates/' . $templates[ $name ] . '.php' : $file;
}

/**
 * "Log in" link in a checkout error: the form that the WooCommerce script opens is not on the page.
 *
 * @param string $message Error text.
 * @return string
 */
function portico_wc_login_link( $message ) {
	if ( '' === portico_wc_account_url() ) {
		return $message;
	}

	return str_replace(
		'href="#" class="showlogin"',
		sprintf( 'href="%s" class="portico-open"', esc_url( portico_wc_screen_url( 'login', wc_get_checkout_url() ) ) ),
		$message
	);
}

/**
 * Outputs a plugin screen on a store page.
 *
 * @param string $screen Screen.
 * @param array  $args   Screen data.
 */
function portico_wc_render( $screen, array $args ) {
	portico_wc_frame( static fn() => portico_render_screen( $screen, array_merge( $args, array( 'links' => true ) ) ) );
}

/**
 * Design frame without the site brand: the header already has it. Screen URLs inside lead to the account.
 *
 * @param callable $content Outputs the content.
 */
function portico_wc_frame( callable $content ) {
	$url    = static fn( $url, $screen ) => portico_wc_screen_url( $screen );
	$design = portico_is_active( 'design' );

	portico_wc_enqueue();
	add_filter( 'portico_screen_url', $url, PHP_INT_MAX, 2 );
	echo '<div class="portico-shop">';
	if ( $design ) {
		portico_design_open(
			array(
				'brand' => false,
				'main'  => false,
			)
		);
	}
	$content();
	if ( $design ) {
		portico_design_close( null, false );
	}
	echo '</div>';
	remove_filter( 'portico_screen_url', $url, PHP_INT_MAX );
}

/**
 * Enqueues the screen styles.
 */
function portico_wc_enqueue() {
	if ( wp_style_is( 'portico-woocommerce' ) ) {
		return;
	}
	if ( portico_is_active( 'design' ) ) {
		portico_design_enqueue();
	} else {
		portico_enqueue_screens();
	}
	if ( portico_is_active( 'two-factor' ) ) {
		portico_two_factor_styles();
	}
	wp_enqueue_style( 'portico-woocommerce', plugins_url( 'woocommerce.css', __FILE__ ), array( 'portico' ), (string) filemtime( __DIR__ . '/woocommerce.css' ) );
}

/**
 * Styles go to head where the screens are sure to appear.
 */
function portico_wc_styles() {
	if ( is_account_page() && ( ! is_user_logged_in() || is_wc_endpoint_url( 'lost-password' ) || is_wc_endpoint_url( 'edit-account' ) ) ) {
		portico_wc_enqueue();
	}
}
