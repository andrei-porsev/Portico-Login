<?php
/**
 * Second factor: sign-in step and management page.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/qr.php';
require_once __DIR__ . '/views.php';
require_once __DIR__ . '/manage.php';

portico_two_factor_install();

portico_register_step(
	'two-factor',
	array(
		'required' => 'portico_two_factor_required',
		'start'    => 'portico_two_factor_start',
		'verify'   => 'portico_two_factor_verify',
		'render'   => 'portico_two_factor_render_step',
	)
);

add_action( 'login_enqueue_scripts', 'portico_two_factor_styles' );
add_action( 'wp_footer', 'portico_two_factor_window_script', 19 ); // Footer scripts are printed at 20.
add_action( 'deleted_user', 'portico_two_factor_delete' );

/**
 * Whether the step is needed: the app is set up or setup is required.
 *
 * @param WP_User $user User.
 * @return bool
 */
function portico_two_factor_required( WP_User $user ) {
	return null !== portico_two_factor_get( $user->ID ) || portico_two_factor_is_mandatory( $user );
}

/**
 * The step is opened: prepares a secret for a user who has not set up the app.
 *
 * @param WP_User $user    User.
 * @param array   $pending Pending sign-in.
 */
function portico_two_factor_start( WP_User $user, array $pending ) {
	if ( null === portico_two_factor_get( $user->ID ) ) {
		portico_set_pending_data( $pending, array( 'setup' => portico_two_factor_new_setup( $user, $pending['token'] ) ) );
	}
}

/**
 * Setup from the pending sign-in.
 *
 * @param WP_User $user    User.
 * @param array   $pending Pending sign-in.
 * @return array|null
 */
function portico_two_factor_pending_setup( WP_User $user, array $pending ) {
	return portico_two_factor_open_setup( $user, $pending['token'], (string) ( $pending['data']['setup'] ?? '' ) );
}

/**
 * Checks the step form: a code, a backup code or a request to send an email.
 *
 * @param WP_User $user    User.
 * @param array   $input   Form data.
 * @param array   $pending Pending sign-in.
 * @return true|WP_Error
 */
function portico_two_factor_verify( WP_User $user, array $input, array $pending ) {
	if ( null === portico_two_factor_get( $user->ID ) ) {
		$setup = portico_two_factor_pending_setup( $user, $pending );

		return $setup
			? portico_two_factor_enroll( $user, $setup, portico_two_factor_input( $input, 'portico_code' ) )
			: portico_two_factor_setup_expired();
	}

	if ( portico_two_factor_wants_mail( $input ) ) {
		$sent = portico_two_factor_send( $user, $pending['token'] );

		// Core does not output the user_email code above the form: the template shows the message, and not as an error.
		return is_wp_error( $sent ) ? $sent : new WP_Error( 'user_email', portico_two_factor_sent_text() );
	}

	return portico_two_factor_check( $user, $input, $pending['token'] );
}

/**
 * The email button was pressed. An entered code wins: Enter in a field also presses the first button of the form.
 *
 * @param array $input Form data.
 * @return bool
 */
function portico_two_factor_wants_mail( array $input ) {
	return isset( $input['portico_send'] )
		&& '' === portico_two_factor_input( $input, 'portico_code' ) . portico_two_factor_input( $input, 'portico_backup' )
		&& portico_get( 'two-factor', 'email' );
}

/**
 * Styles of the QR code and backup codes.
 */
function portico_two_factor_styles() {
	wp_enqueue_style( 'portico-two-factor', plugins_url( 'two-factor.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/two-factor.css' ) );
}

/**
 * Script of the button that copies backup codes.
 */
function portico_two_factor_script() {
	wp_enqueue_script(
		'portico-two-factor',
		plugins_url( 'codes.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/codes.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * The sign-in window receives its screens without scripts, so the page that opens it loads the script in advance.
 */
function portico_two_factor_window_script() {
	if ( wp_script_is( 'portico-entry' ) ) {
		portico_two_factor_script();
	}
}
