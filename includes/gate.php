<?php
/**
 * Sign-in gate: checks on every WordPress path and the only place that allows the auth cookie.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attaches the checks to WordPress functions.
 */
function portico_gate_hooks() {
	add_filter( 'authenticate', 'portico_before_password', 1, 3 );
	add_filter( 'secure_signon_cookie', 'portico_note_signon', 10, 2 );
	add_filter( 'authenticate', 'portico_after_password', PHP_INT_MAX, 3 );

	add_action( 'auth_cookie_valid', 'portico_note_session', 10, 2 );
	add_filter( 'send_auth_cookies', 'portico_allow_cookies', PHP_INT_MAX, 6 );

	add_action( 'wp_authenticate_application_password_errors', 'portico_check_app_password', PHP_INT_MAX, 2 );
	add_action( 'application_password_failed_authentication', 'portico_count_app_password' );
	add_filter( 'rest_authentication_errors', 'portico_hide_rest_reason', PHP_INT_MAX );

	add_action( 'lostpassword_post', 'portico_check_lost_password', 10, 2 );
}

/**
 * Sign-in state within the request.
 *
 * @return array Reference: attempt, signon, session, approved, handler.
 */
function &portico_state() {
	static $state = array(
		'attempt'  => null,    // Result of the checks before the password: array( 'error' => WP_Error|null, 'start' => microseconds ).
		'signon'   => null,    // wp_signon() data.
		'session'  => 0,       // ID of the user with a valid cookie.
		'approved' => array(), // IDs of users who passed all checks.
		'handler'  => false,   // The plugin handler is running.
	);

	return $state;
}

/**
 * Checks before the password: working protection and the attempt limit. portico_after_password() applies the decision.
 *
 * @param WP_User|WP_Error|null $user     Result of the previous checks.
 * @param string                $username Email or username.
 * @param string                $password Password.
 * @return WP_User|WP_Error|null Unchanged.
 */
function portico_before_password( $user, $username, $password ) {
	$state            = &portico_state();
	$state['attempt'] = null;
	if ( '' !== (string) $username && '' !== (string) $password ) {
		$state['attempt'] = array(
			'start' => intdiv( hrtime( true ), 1000 ),
			'error' => portico_attempt( 'login', $username ),
		);
	}

	return $user;
}

/**
 * Takes an attempt. The same for existing and unknown addresses.
 *
 * @param string $kind    login, step, recover, register, reset.
 * @param string $account Email or username as the visitor typed it.
 * @return WP_Error|null An error means the attempt is denied.
 */
function portico_attempt( $kind, $account ) {
	try {
		if ( portico_broken_guards() ) {
			return portico_unavailable();
		}

		/**
		 * An attempt before the data is checked. An error denies it.
		 *
		 * @param WP_Error|null $error   Error of the previous check.
		 * @param string        $kind    login, step, recover, register, reset.
		 * @param string        $account Email or username as the visitor typed it.
		 */
		$error = apply_filters( 'portico_attempt', null, $kind, $account );
	} catch ( Throwable $e ) {
		return portico_unavailable();
	}

	return null === $error || is_wp_error( $error ) ? $error : portico_unavailable();
}

/**
 * Remembers the wp_signon() call: only it sends the cookie right after the password check.
 *
 * @param bool  $secure      Secure cookie.
 * @param array $credentials Sign-in data.
 * @return bool Unchanged.
 */
function portico_note_signon( $secure, $credentials ) {
	$state           = &portico_state();
	$state['signon'] = array( 'remember' => ! empty( $credentials['remember'] ) );

	return $secure;
}

/**
 * Final decision on the password: limits, module rules, additional steps.
 *
 * @param WP_User|WP_Error|null $user     Result of the password check.
 * @param string                $username Email or username.
 * @param string                $password Password.
 * @return WP_User|WP_Error|null
 */
function portico_after_password( $user, $username, $password ) {
	$state            = &portico_state();
	$attempt          = $state['attempt'];
	$signon           = $state['signon'];
	$state['attempt'] = null;
	$state['signon']  = null;

	if ( '' === (string) $username || '' === (string) $password ) {
		// Without a password, only a valid cookie of the same user passes.
		$by_cookie = $user instanceof WP_User && '' === (string) $username && '' === (string) $password && $user->ID === $state['session'];
		return $user instanceof WP_User && ! $by_cookie ? portico_invalid_credentials() : $user;
	}

	$error = $attempt ? $attempt['error'] : portico_unavailable();
	if ( $error ) {
		return $error;
	}

	try {
		if ( ! $user instanceof WP_User ) {
			$reason = is_wp_error( $user ) ? $user->get_error_code() : 'unknown';
		} else {
			$reason = portico_user_error( $user, $username );
		}

		if ( '' !== $reason ) {
			// A refusal takes at least 0.5 s: the response time does not reveal whether the address exists.
			usleep( max( 0, $attempt['start'] + 500000 - intdiv( hrtime( true ), 1000 ) ) );
			portico_event(
				'login_failed',
				array(
					'account' => $username,
					'reason'  => $reason,
				)
			);
			return portico_invalid_credentials();
		}

		portico_attempt_passed( 'login', $username );
		if ( $state['handler'] ) {
			return $user;
		}

		if ( portico_required_steps( $user ) ) {
			if ( $signon && portico_can_redirect() ) {
				portico_start_pending( $user, $signon['remember'], portico_requested_redirect() );
				wp_safe_redirect( portico_screen_url( 'step' ) );
				exit;
			}
			portico_event(
				'login_failed',
				array(
					'account' => $username,
					'reason'  => 'step_required',
				)
			);
			return new WP_Error( 'portico_step_required', __( 'This account needs one more verification step. Sign in on the website.', 'portico-login' ) );
		}
	} catch ( Throwable $e ) {
		return portico_unavailable();
	}

	$state['approved'][ $user->ID ] = true;

	return $user;
}

/**
 * Denial of sign-in for a user with the correct password.
 *
 * @param WP_User $user    User.
 * @param string  $account Email or username as the visitor typed it.
 * @return string Reason code; an empty string allows sign-in.
 */
function portico_user_error( WP_User $user, $account ) {
	/**
	 * Module rules for a user with the correct password. The visitor sees a generic answer, the reason goes to the log.
	 *
	 * @param WP_Error|null $error   Error of the previous check.
	 * @param WP_User       $user    User.
	 * @param string        $account Email or username as the visitor typed it.
	 */
	$error = apply_filters( 'portico_user', null, $user, $account );

	if ( null === $error ) {
		return '';
	}

	return is_wp_error( $error ) ? (string) $error->get_error_code() : 'unknown';
}

/**
 * Reports that the data is correct and the attempt need not count as failed.
 *
 * @param string $kind    login, step, reset.
 * @param string $account Same as in portico_attempt().
 */
function portico_attempt_passed( $kind, $account ) {
	/**
	 * The attempt succeeded.
	 *
	 * @param string $kind    Attempt type.
	 * @param string $account Email or username.
	 */
	do_action( 'portico_attempt_passed', $kind, $account );
}

/**
 * Remembers the user with a valid cookie.
 *
 * @param array   $cookie Cookie parts.
 * @param WP_User $user   User.
 */
function portico_note_session( $cookie, $user ) {
	$state            = &portico_state();
	$state['session'] = $user->ID;
}

/**
 * Allows the auth cookie to be sent. Covers every wp_set_auth_cookie() call, including those of other plugins.
 *
 * @param bool   $send       Whether to send the cookie.
 * @param int    $expire     Unused.
 * @param int    $expiration Unused.
 * @param int    $user_id    User ID; 0 when cookies are being cleared.
 * @param string $scheme     Unused.
 * @param string $token      Session token.
 * @return bool
 */
function portico_allow_cookies( $send, $expire = 0, $expiration = 0, $user_id = 0, $scheme = '', $token = '' ) {
	$state = &portico_state();
	if ( ! $user_id || ! $send || isset( $state['approved'][ $user_id ] ) || (int) $user_id === $state['session'] ) {
		return $send;
	}

	try {
		$user    = get_userdata( $user_id );
		$allowed = $user && ! portico_broken_guards() && ! portico_required_steps( $user );
	} catch ( Throwable $e ) {
		$allowed = false;
	}

	if ( ! $allowed ) {
		WP_Session_Tokens::get_instance( $user_id )->destroy( $token );
	}
	portico_event( $allowed ? 'session_direct' : 'session_denied', array( 'user_id' => (int) $user_id ) );

	return $allowed;
}

/**
 * The same limits for a correct application password.
 *
 * @param WP_Error $error WordPress errors; an added one denies sign-in.
 * @param WP_User  $user  User.
 */
function portico_check_app_password( $error, $user ) {
	$state   = &portico_state();
	$account = sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ?? '' ) );

	try {
		// For sign-in through the authenticate filter, portico_after_password() checks the attempt and the rules.
		$problem = null === $state['attempt'] ? portico_attempt( 'login', $user->user_email ) : null;
		if ( ! $problem && null === $state['attempt'] ) {
			portico_attempt_passed( 'login', $user->user_email );
			$problem = '' === portico_user_error( $user, $account ) ? null : portico_invalid_credentials();
		}
	} catch ( Throwable $e ) {
		$problem = portico_unavailable();
	}

	if ( $problem ) {
		$error->add( $problem->get_error_code(), $problem->get_error_message() );
	}
}

/**
 * Counts a wrong application password. A name without an account is not counted:
 * a server with a directory password sends its own name with every request.
 *
 * @param WP_Error $error Sign-in error.
 */
function portico_count_app_password( $error ) {
	$state   = &portico_state();
	$account = sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ?? '' ) );
	if ( null !== $state['attempt'] || '' === $account || 'incorrect_password' !== $error->get_error_code() ) {
		return;
	}

	if ( portico_attempt( 'login', $account ) ) {
		return;
	}
	portico_event(
		'login_failed',
		array(
			'account' => $account,
			'reason'  => 'app_password',
		)
	);
}

/**
 * Hides in REST which part is wrong: the name or the application password.
 *
 * @param WP_Error|null|true $result Result of the sign-in check.
 * @return WP_Error|null|true
 */
function portico_hide_rest_reason( $result ) {
	if ( is_wp_error( $result ) && in_array( $result->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
		$result = portico_invalid_credentials();
		$result->add_data( array( 'status' => 401 ) );
	}

	return $result;
}

/**
 * Limits password recovery from third-party forms. The handler counts the plugin's own recovery.
 *
 * @param WP_Error $errors Form errors; an added one stops the email.
 */
function portico_check_lost_password( $errors ) {
	$state = &portico_state();
	if ( $state['handler'] || ( defined( 'WP_CLI' ) && WP_CLI ) || current_user_can( 'edit_users' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form owner verifies it.
	$error = portico_attempt( 'recover', sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ) );
	if ( $error ) {
		$errors->add( $error->get_error_code(), $error->get_error_message() );
	}
}

/**
 * Generic answer to wrong sign-in data.
 *
 * @return WP_Error
 */
function portico_invalid_credentials() {
	return new WP_Error( 'incorrect_password', __( 'Wrong email or password.', 'portico-login' ) );
}

/**
 * Answer when the protection is not working.
 *
 * @return WP_Error
 */
function portico_unavailable() {
	return new WP_Error( 'portico_unavailable', __( 'Sign-in is temporarily unavailable. Please contact the site administrator.', 'portico-login' ) );
}

/**
 * Whether the visitor can be redirected to the next step screen.
 *
 * @return bool
 */
function portico_can_redirect() {
	return ! headers_sent()
		&& ! wp_doing_ajax()
		&& ! wp_is_serving_rest_request()
		&& ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
		&& ! ( defined( 'WP_CLI' ) && WP_CLI );
}

/**
 * Return URL from another plugin's form. Validated when sign-in completes.
 *
 * @return string
 */
function portico_requested_redirect() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- the form owner verifies it.
	$redirect = sanitize_url( wp_unslash( portico_input( $_POST, 'redirect_to' ) ) );
	if ( '' === $redirect ) {
		$redirect = sanitize_url( wp_unslash( portico_input( $_POST, 'redirect' ) ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	return '' === $redirect ? (string) wp_get_raw_referer() : $redirect;
}

/**
 * User by email or username.
 *
 * @param string $account Email or username as the visitor typed it.
 * @return WP_User|null
 */
function portico_find_user( $account ) {
	$account = trim( (string) $account );
	$user    = is_email( $account ) ? get_user_by( 'email', $account ) : false;
	$user    = $user ? $user : get_user_by( 'login', $account );

	return $user ? $user : null;
}

/**
 * Account name for storage. People type passwords into the email field by mistake, so any other text is dropped.
 *
 * @param string $account Email or username as the visitor typed it.
 * @return string Email or an empty string.
 */
function portico_account_label( $account ) {
	$user = portico_find_user( $account );
	if ( $user ) {
		return $user->user_email;
	}
	$account = strtolower( trim( (string) $account ) );

	return is_email( $account ) ? substr( $account, 0, 190 ) : '';
}

/**
 * Reports a sign-in event: log, notifications.
 *
 * @param string $event Event code.
 * @param array  $data  user_id, account, reason. No passwords, codes or tokens.
 */
function portico_event( $event, array $data = array() ) {
	/**
	 * Sign-in event.
	 *
	 * @param string $event Event code.
	 * @param array  $data  user_id, account, reason.
	 */
	do_action( 'portico_event', $event, $data );
}
