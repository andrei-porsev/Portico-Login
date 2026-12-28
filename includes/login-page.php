<?php
/**
 * Standard WordPress login page with the plugin screens.
 * Core itself shows sign-out, post passwords, request confirmation and recovery mode.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Username and key from the password reset link. */
const PORTICO_RESET_COOKIE = 'portico_reset';

/** Action of wp-login.php => plugin screen. */
const PORTICO_ACTIONS = array(
	'login'            => 'login',
	'register'         => 'register',
	'lostpassword'     => 'recover',
	'retrievepassword' => 'recover',
	'rp'               => 'reset',
	'resetpass'        => 'reset',
	'portico_step'     => 'step',
);

/**
 * Attaches the screens to wp-login.php actions.
 */
function portico_login_page_hooks() {
	foreach ( array_keys( PORTICO_ACTIONS ) as $action ) {
		add_action( 'login_form_' . $action, 'portico_login_page' );
	}
	add_action( 'login_enqueue_scripts', 'portico_enqueue_screens' );
	add_action( 'login_init', 'portico_referrer_header' );
	add_action( 'login_head', 'portico_referrer_meta', 1 );
}

/**
 * The browser passes on only the domain: the login page URL and the reset key do not leak through Referer.
 */
function portico_referrer_header() {
	header( 'Referrer-Policy: strict-origin' );
}

/**
 * The same rule in the markup: the WordPress tag would override the header.
 */
function portico_referrer_meta() {
	remove_action( 'login_head', 'wp_strict_cross_origin_referrer' );
	echo '<meta name="referrer" content="strict-origin">' . "\n";
}

/**
 * Handles the form and shows the screen.
 */
function portico_login_page() {
	$screen = PORTICO_ACTIONS[ substr( current_action(), strlen( 'login_form_' ) ) ];

	// phpcs:disable WordPress.Security.NonceVerification -- portico_process() verifies the token.
	// Core scripts complete sign-in from the Customizer window and in recovery mode.
	if ( 'login' === $screen && ( isset( $_REQUEST['customize-login'] ) || wp_is_recovery_mode() ) ) {
		return;
	}

	$interim = isset( $_REQUEST['interim-login'] );
	$args    = array(
		'redirect_to' => sanitize_url( wp_unslash( portico_input( $_REQUEST, 'redirect_to' ) ) ),
		'hidden'      => $interim ? array( 'interim-login' => '1' ) : array(),
	);
	if ( 'reset' === $screen ) {
		$args['hidden'] = portico_reset_fields();
	}

	if ( $_POST ) {
		$input = $_POST;
		if ( 'login' === $screen && isset( $input['log'], $input['pwd'] ) && ! isset( $input['portico_token'] ) ) {
			// A theme form from wp_login_form() has no token; the origin check rejects other sites.
			$input['portico_token'] = wp_create_nonce( 'portico_login' );
		}
		$args['errors'] = portico_show_result( $screen, portico_process( $screen, $input ), $interim );
		$args['values'] = array(
			'log'        => sanitize_text_field( wp_unslash( portico_input( $input, 'log' ) ) ),
			'rememberme' => ! empty( $input['rememberme'] ),
			'user_email' => sanitize_text_field( wp_unslash( portico_input( $input, 'user_email' ) ) ),
		);
	} elseif ( 'login' === $screen ) {
		if ( ! empty( $_GET['reauth'] ) ) {
			wp_clear_auth_cookie();
		} elseif ( is_user_logged_in() ) {
			portico_finish_login( portico_destination( wp_get_current_user(), $args['redirect_to'] ), $interim );
		}
		$args['notice'] = portico_login_notice( $interim );
	} elseif ( 'reset' === $screen && ! portico_reset_user( $args['hidden']['rp_login'], $args['hidden']['rp_key'] ) ) {
		portico_show_message( array( 'errors' => portico_reset_link_error() ), array( 'recover' ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification

	if ( 'register' === $screen && ! portico_can_register() ) {
		portico_show_message( array( 'errors' => new WP_Error( 'portico_register', __( 'Registration is closed.', 'portico-login' ) ) ), array( 'login' ) );
	}

	if ( 'step' === $screen ) {
		$args['pending'] = portico_get_pending();
		if ( ! $args['pending'] ) {
			portico_show_message( array( 'errors' => portico_pending_expired() ), array( 'login' ) );
		}
	}

	portico_show_page( $screen, $args );
}

/**
 * Shows the form result. Returns only on an error the visitor can fix.
 *
 * @param string $screen  Screen.
 * @param array  $result  Result of portico_process().
 * @param bool   $interim Repeated sign-in window in the admin.
 * @return WP_Error
 */
function portico_show_result( $screen, array $result, $interim ) {
	if ( 'error' === $result['status'] ) {
		if ( $result['expired'] ) {
			portico_show_message( array( 'errors' => $result['errors'] ), array( 'reset' === $screen ? 'recover' : 'login' ) );
		}
		return $result['errors'];
	}

	if ( 'step' === $result['status'] ) {
		$url = portico_screen_url( 'step' );
		wp_safe_redirect( $interim ? add_query_arg( 'interim-login', '1', $url ) : $url );
		exit;
	}

	if ( 'sent' === $result['status'] ) {
		$notice = 'register' === $screen
			? __( 'Check your email. If the address is correct, we have sent a message with the next steps.', 'portico-login' )
			: __( 'Check your email. If this address has an account, we have sent a link to set a new password.', 'portico-login' );
		portico_show_message( array( 'notice' => $notice ), array( 'login' ) );
	}

	if ( 'reset' === $screen ) {
		portico_show_message( array( 'notice' => __( 'The password has been changed. Sign in with the new password.', 'portico-login' ) ), array( 'login' ) );
	}

	portico_finish_login( $result['redirect'], $interim );
}

/**
 * Completes sign-in: redirects or closes the repeated sign-in window.
 *
 * @param string $url     Validated URL.
 * @param bool   $interim Repeated sign-in window in the admin.
 */
function portico_finish_login( $url, $interim ) {
	if ( ! $interim ) {
		wp_safe_redirect( $url );
		exit;
	}

	// The admin script closes the window by the interim-login-success class, which login_header() sets.
	$GLOBALS['interim_login'] = 'success'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp-login.php reports success this way.
	login_header( '', '<p class="message">' . esc_html__( 'You have signed in.', 'portico-login' ) . '</p>' );
	echo '</div>';
	/** This action is documented in wp-login.php */
	do_action( 'login_footer' );
	echo '</body></html>';
	exit;
}

/**
 * Message above the login form.
 *
 * @param bool $interim Repeated sign-in window in the admin.
 * @return string
 */
function portico_login_notice( $interim ) {
	if ( $interim ) {
		return __( 'Your session has expired. Sign in to continue where you left off.', 'portico-login' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- choice of the message.
	return empty( $_GET['loggedout'] ) ? '' : __( 'You are signed out.', 'portico-login' );
}

/**
 * Username and password reset key. Moves them from the link to a cookie so that the key does not stay in the URL.
 *
 * @return array{rp_login: string, rp_key: string}
 */
function portico_reset_fields() {
	// phpcs:disable WordPress.Security.NonceVerification -- link from the email, check_password_reset_key() verifies the key.
	if ( isset( $_GET['key'], $_GET['login'] ) ) {
		$value = array( portico_input( $_GET, 'login' ), portico_input( $_GET, 'key' ) );
		portico_set_cookie( PORTICO_RESET_COOKIE, wp_json_encode( array_map( 'sanitize_text_field', wp_unslash( $value ) ) ), 0 );
		wp_safe_redirect( portico_screen_url( 'reset' ) );
		exit;
	}
	// phpcs:enable WordPress.Security.NonceVerification

	$value = json_decode( sanitize_text_field( wp_unslash( $_COOKIE[ PORTICO_RESET_COOKIE ] ?? '' ) ), true );

	return array(
		'rp_login' => is_string( $value[0] ?? null ) ? $value[0] : '',
		'rp_key'   => is_string( $value[1] ?? null ) ? $value[1] : '',
	);
}

/**
 * Shows a screen with a message instead of the form.
 *
 * @param array    $args    errors or notice.
 * @param string[] $screens Screens that links lead to.
 */
function portico_show_message( array $args, array $screens ) {
	$args['screens'] = $screens;
	portico_show_page( 'message', $args );
}

/**
 * Outputs the whole page.
 *
 * @param string $screen Screen.
 * @param array  $args   Screen data.
 */
function portico_show_page( $screen, array $args ) {
	$GLOBALS['interim_login'] = isset( $args['hidden']['interim-login'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- login_header() uses it to remove links.
	login_header( portico_screen_title( $screen ) );
	portico_render_screen( $screen, $args );
	login_footer();
	exit;
}
