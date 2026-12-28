<?php
/**
 * Single form handler: sign-in, step, registration, recovery, new password, sign-out.
 * Outputs nothing and never redirects: the page, the window and other forms show the result themselves.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs a form action.
 *
 * @param string $action login, step, register, recover, reset, logout.
 * @param array  $input  Form data as in $_POST, slashed. The token is in the portico_token field.
 * @return array {
 *     Result.
 *
 *     @type string       $status   done: finished, step: another step is needed, sent: the email is sent, error: refused.
 *     @type WP_Error     $errors   Errors. The code of a field error equals the field name.
 *     @type string       $redirect Validated redirect URL for done.
 *     @type WP_User|null $user     User for done.
 *     @type bool         $expired  The pending sign-in has expired and must be started again.
 * }
 */
function portico_process( $action, array $input ) {
	$handlers = array(
		'login'    => 'portico_do_login',
		'step'     => 'portico_do_step',
		'register' => 'portico_do_register',
		'recover'  => 'portico_do_recover',
		'reset'    => 'portico_do_reset',
		'logout'   => 'portico_do_logout',
	);

	if ( ! isset( $handlers[ $action ] )
		|| ! portico_is_own_origin()
		|| ! wp_verify_nonce( sanitize_key( portico_input( $input, 'portico_token' ) ), 'portico_' . $action )
	) {
		return portico_failed( new WP_Error( 'portico_token', __( 'The form has expired. Please try again.', 'portico-login' ) ) );
	}

	$state            = &portico_state();
	$state['handler'] = true;
	try {
		return $handlers[ $action ]( $input );
	} catch ( Throwable $e ) {
		return portico_failed( portico_unavailable() );
	} finally {
		$state['handler'] = false;
	}
}

/**
 * Handler result.
 *
 * @param string $status Status from portico_process().
 * @param array  $data   Other result fields.
 * @return array
 */
function portico_result( $status, array $data = array() ) {
	return array_merge(
		array(
			'status'   => $status,
			'errors'   => new WP_Error(),
			'redirect' => '',
			'user'     => null,
			'expired'  => false,
		),
		$data
	);
}

/**
 * Refusal.
 *
 * @param WP_Error $errors  Errors.
 * @param bool     $expired The pending sign-in has expired.
 * @return array
 */
function portico_failed( WP_Error $errors, $expired = false ) {
	return portico_result(
		'error',
		array(
			'errors'  => $errors,
			'expired' => $expired,
		)
	);
}

/**
 * Sign-in: fields log, pwd, rememberme, redirect_to, as in the WordPress form.
 *
 * @param array $input Form data.
 * @return array
 */
function portico_do_login( array $input ) {
	$account  = trim( sanitize_text_field( wp_unslash( portico_input( $input, 'log' ) ) ) );
	$password = portico_input( $input, 'pwd' ); // Slashed: core hashes the password in this form.
	$remember = ! empty( $input['rememberme'] );
	$redirect = sanitize_url( wp_unslash( portico_input( $input, 'redirect_to' ) ) );

	$errors = new WP_Error();
	if ( '' === $account ) {
		$errors->add( 'log', __( 'Enter your email.', 'portico-login' ) );
	}
	if ( '' === trim( $password ) ) {
		$errors->add( 'pwd', __( 'Enter your password.', 'portico-login' ) );
	}
	if ( $errors->has_errors() ) {
		return portico_failed( $errors );
	}

	/** This action is documented in wp-includes/user.php */
	do_action_ref_array( 'wp_authenticate', array( &$account, &$password ) );

	$user = wp_authenticate( $account, $password );
	if ( ! $user instanceof WP_User ) {
		return portico_failed( is_wp_error( $user ) ? $user : portico_invalid_credentials() );
	}

	if ( portico_required_steps( $user ) ) {
		portico_start_pending( $user, $remember, $redirect );
		return portico_result( 'step' );
	}

	return portico_complete( $user, $remember, $redirect );
}

/**
 * Additional step: the step module defines the form fields.
 *
 * @param array $input Form data.
 * @return array
 */
function portico_do_step( array $input ) {
	$pending = portico_get_pending();
	if ( ! $pending ) {
		return portico_failed( portico_pending_expired(), true );
	}

	$user = $pending['user'];
	$step = portico_current_step( $pending );
	if ( '' !== $step ) {
		$error = portico_attempt( 'step', $user->user_email );
		if ( $error ) {
			return portico_failed( $error );
		}
		if ( ! portico_use_pending_attempt( $pending ) ) {
			portico_delete_pending( $pending );
			return portico_failed( portico_pending_expired(), true );
		}

		$passed = portico_steps()[ $step ]['verify']( $user, $input, $pending );
		if ( true !== $passed ) {
			portico_event(
				'step_failed',
				array(
					'user_id' => $user->ID,
					'reason'  => $step,
				)
			);
			return portico_failed( is_wp_error( $passed ) ? $passed : new WP_Error( 'portico_step', __( 'The code is not correct.', 'portico-login' ) ) );
		}

		portico_attempt_passed( 'step', $user->user_email );
		portico_finish_step( $pending, $step );
		$pending['done'][] = $step;
		if ( '' !== portico_current_step( $pending ) ) {
			portico_open_step( $user, portico_get_pending() );
			return portico_result( 'step' );
		}
	}

	if ( ! portico_delete_pending( $pending ) ) {
		return portico_failed( portico_pending_expired(), true );
	}

	return portico_complete( $user, $pending['remember'], $pending['redirect_to'] );
}

/**
 * Answer to an expired pending sign-in.
 *
 * @return WP_Error
 */
function portico_pending_expired() {
	return new WP_Error( 'portico_expired', __( 'The sign-in has expired. Enter your email and password again.', 'portico-login' ) );
}

/**
 * Completes sign-in: all checks passed, sends the cookie.
 *
 * @param WP_User $user        User.
 * @param bool    $remember    Remember the sign-in.
 * @param string  $redirect_to Requested return URL.
 * @return array
 */
function portico_complete( WP_User $user, $remember, $redirect_to ) {
	if ( portico_broken_guards() ) {
		return portico_failed( portico_unavailable() );
	}

	$state                          = &portico_state();
	$state['approved'][ $user->ID ] = true;

	$credentials = array(
		'user_login'    => $user->user_login,
		'user_password' => '',
		'remember'      => $remember,
	);
	/** This filter is documented in wp-includes/user.php */
	$secure          = apply_filters( 'secure_signon_cookie', is_ssl(), $credentials );
	$state['signon'] = null;
	wp_set_auth_cookie( $user->ID, $remember, $secure );

	if ( '' !== $user->user_activation_key ) {
		// The link from the password reset email stops working after sign-in.
		global $wpdb;
		$wpdb->update( $wpdb->users, array( 'user_activation_key' => '' ), array( 'ID' => $user->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_signon() does the same.
		clean_user_cache( $user );
	}

	/** This action is documented in wp-includes/user.php */
	do_action( 'wp_login', $user->user_login, $user );

	return portico_result(
		'done',
		array(
			'user'     => $user,
			'redirect' => portico_destination( $user, $redirect_to ),
		)
	);
}

/**
 * URL after sign-in by the WordPress rules. Other sites are replaced with the default URL.
 *
 * @param WP_User $user        User.
 * @param string  $redirect_to Requested URL.
 * @return string
 */
function portico_destination( WP_User $user, $redirect_to ) {
	$url = '' === $redirect_to ? admin_url() : wp_validate_redirect( wp_sanitize_redirect( $redirect_to ), admin_url() );

	/** This filter is documented in wp-login.php */
	$url = wp_validate_redirect( apply_filters( 'login_redirect', $url, $redirect_to, $user ), admin_url() );

	if ( $user->has_cap( 'manage_options' ) ) {
		/** This filter is documented in wp-login.php */
		$interval = (int) apply_filters( 'admin_email_check_interval', 6 * MONTH_IN_SECONDS );
		if ( $interval > 0 && time() > (int) get_option( 'admin_email_lifespan' ) ) {
			return add_query_arg( 'action', 'confirm_admin_email', wp_login_url( $url ) );
		}
	}

	if ( in_array( $url, array( 'wp-admin/', admin_url() ), true ) && ! $user->has_cap( 'edit_posts' ) ) {
		return $user->has_cap( 'read' ) ? admin_url( 'profile.php' ) : home_url( '/' );
	}

	return $url;
}

/**
 * Registration: the user_email field. The visitor sets the password through the emailed link, so the email is confirmed.
 *
 * @param array $input Form data.
 * @return array
 */
function portico_do_register( array $input ) {
	if ( ! portico_can_register() ) {
		return portico_failed( new WP_Error( 'portico_register', __( 'Registration is closed.', 'portico-login' ) ) );
	}

	$email = portico_input_email( $input );
	$error = is_wp_error( $email ) ? $email : portico_attempt( 'register', $email );
	if ( $error ) {
		return portico_failed( $error );
	}

	$login  = 'user_' . strtolower( wp_generate_password( 12, false ) );
	$errors = new WP_Error();
	/** This action and filter are documented in register_new_user() */
	do_action( 'register_post', $login, $email, $errors );
	$errors = apply_filters( 'registration_errors', $errors, $login, $email );
	if ( $errors->has_errors() ) {
		return portico_failed( $errors );
	}

	portico_after_response( static fn() => portico_create_user( $login, $email ) );

	return portico_result( 'sent' );
}

/**
 * Creates an account or tells the owner of the address that one already exists.
 *
 * @param string $login Username of the new account.
 * @param string $email Email.
 */
function portico_create_user( $login, $email ) {
	if ( email_exists( $email ) ) {
		$text = array(
			/* translators: %s: site address. */
			sprintf( __( 'Someone tried to create an account with this email on %s.', 'portico-login' ), home_url( '/' ) ),
			__( 'You already have an account. If you do not remember the password, request a new one on the sign-in page.', 'portico-login' ),
			__( 'If it was not you, ignore this email.', 'portico-login' ),
		);
		/* translators: %s: site name. */
		wp_mail( $email, sprintf( __( '[%s] You already have an account', 'portico-login' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), implode( "\n\n", $text ) );
		return;
	}

	$user_id = wp_create_user( $login, wp_generate_password( 32 ), $email );
	if ( is_wp_error( $user_id ) ) {
		return;
	}

	portico_event( 'registered', array( 'user_id' => $user_id ) );
	/** This action is documented in register_new_user(): WordPress sends the email with the password link. */
	do_action( 'register_new_user', $user_id );
}

/**
 * Recovery: the user_email field. The answer is the same for any address, the email is sent after the response.
 *
 * @param array $input Form data.
 * @return array
 */
function portico_do_recover( array $input ) {
	$email = portico_input_email( $input );
	$error = is_wp_error( $email ) ? $email : portico_attempt( 'recover', $email );
	if ( $error ) {
		return portico_failed( $error );
	}

	portico_after_response(
		static function () use ( $email ) {
			$user = get_user_by( 'email', $email );
			if ( ! $user ) {
				return;
			}
			$state            = &portico_state();
			$state['handler'] = true;
			$sent             = retrieve_password( $user->user_email );
			$state['handler'] = false;
			portico_event(
				'recover',
				array(
					'user_id' => $user->ID,
					'reason'  => is_wp_error( $sent ) ? $sent->get_error_code() : '',
				)
			);
		}
	);

	return portico_result( 'sent' );
}

/**
 * New password through the emailed link: fields rp_login, rp_key, pass1, pass2.
 *
 * @param array $input Form data.
 * @return array
 */
function portico_do_reset( array $input ) {
	$login = sanitize_text_field( wp_unslash( portico_input( $input, 'rp_login' ) ) );
	$error = portico_attempt( 'reset', $login );
	if ( $error ) {
		return portico_failed( $error );
	}

	$user = portico_reset_user( $login, sanitize_text_field( wp_unslash( portico_input( $input, 'rp_key' ) ) ) );
	if ( ! $user ) {
		return portico_failed( portico_reset_link_error(), true );
	}
	portico_attempt_passed( 'reset', $login );

	$password = trim( portico_input( $input, 'pass1' ) ); // Slashed and trimmed, as in wp-login.php.
	$errors   = new WP_Error();
	if ( '' === $password ) {
		$errors->add( 'pass1', __( 'Enter a new password.', 'portico-login' ) );
	} elseif ( trim( portico_input( $input, 'pass2' ) ) !== $password ) {
		$errors->add( 'pass2', __( 'The passwords do not match.', 'portico-login' ) );
	} else {
		foreach ( portico_check_password( wp_unslash( $password ), $user )->get_error_messages() as $message ) {
			$errors->add( 'pass1', $message );
		}
	}

	/** This action is documented in wp-login.php */
	do_action( 'validate_password_reset', $errors, $user );
	if ( $errors->has_errors() ) {
		return portico_failed( $errors );
	}

	reset_password( $user, $password );
	WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
	portico_set_cookie( PORTICO_RESET_COOKIE, '', time() - YEAR_IN_SECONDS );

	return portico_result( 'done', array( 'user' => $user ) );
}

/**
 * Checks a new password against the module rules.
 *
 * @param string       $password Unslashed password.
 * @param WP_User|null $user     User; null when there is no account yet.
 * @return WP_Error Empty when the password is accepted.
 */
function portico_check_password( $password, $user = null ) {
	try {
		if ( portico_broken_guards() ) {
			return portico_unavailable();
		}

		/**
		 * Rules for a new password.
		 *
		 * @param WP_Error     $errors   Errors: add your own.
		 * @param string       $password Unslashed password.
		 * @param WP_User|null $user     User.
		 */
		$errors = apply_filters( 'portico_password_errors', new WP_Error(), $password, $user );
	} catch ( Throwable $e ) {
		return portico_unavailable();
	}

	return is_wp_error( $errors ) ? $errors : portico_unavailable();
}

/**
 * User by the password reset link.
 *
 * @param string $login Username from the link.
 * @param string $key   Key from the link.
 * @return WP_User|null
 */
function portico_reset_user( $login, $key ) {
	$user = '' === $login || '' === $key ? null : check_password_reset_key( $key, $login );

	return $user instanceof WP_User ? $user : null;
}

/**
 * Answer to an invalid reset link.
 *
 * @return WP_Error
 */
function portico_reset_link_error() {
	return new WP_Error( 'portico_reset_link', __( 'This link is not valid or has expired. Request a new one.', 'portico-login' ) );
}

/**
 * Sign-out.
 *
 * @return array
 */
function portico_do_logout() {
	wp_logout();

	return portico_result( 'done', array( 'redirect' => home_url( '/' ) ) );
}

/**
 * Email from the user_email field.
 *
 * @param array $input Form data.
 * @return string|WP_Error
 */
function portico_input_email( array $input ) {
	$email = trim( sanitize_text_field( wp_unslash( portico_input( $input, 'user_email' ) ) ) );

	return is_email( $email ) ? $email : new WP_Error( 'user_email', __( 'Enter a valid email address.', 'portico-login' ) );
}

/**
 * Defers work until the response is sent: the response time does not depend on whether the address was found.
 * Without PHP-FPM the response waits for the work to finish.
 *
 * @param callable $task Work.
 */
function portico_after_response( callable $task ) {
	add_action(
		'shutdown',
		static function () use ( $task ) {
			ignore_user_abort( true );
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			} elseif ( function_exists( 'litespeed_finish_request' ) ) {
				litespeed_finish_request();
			}
			try {
				$task();
			} catch ( Throwable $e ) {
				portico_event( 'mail_failed' );
			}
		},
		0
	);
}
