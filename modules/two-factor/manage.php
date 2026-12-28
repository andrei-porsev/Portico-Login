<?php
/**
 * Management of the user's own factor: turn on, change the app, turn off, new backup codes.
 * Does not depend on the admin: the form can be output on any page.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the current user's form. Call before the page is output.
 *
 * @param array $input Form data as in $_POST, slashed.
 * @return array {
 *     Result for portico_two_factor_render_panel().
 *
 *     @type WP_Error $errors Errors.
 *     @type string   $notice Message, not an error.
 *     @type string   $setup  Encrypted setup awaiting confirmation.
 *     @type string[] $codes  New backup codes, shown once.
 * }
 */
function portico_two_factor_manage( array $input ) {
	$user   = wp_get_current_user();
	$result = array(
		'errors' => new WP_Error(),
		'notice' => '',
		'setup'  => '',
		'codes'  => array(),
	);

	if ( ! $user->ID || ! portico_is_own_origin() || ! wp_verify_nonce( sanitize_key( portico_input( $input, 'portico_token' ) ), 'portico_two_factor' ) ) {
		$result['errors'] = new WP_Error( 'portico_token', __( 'The form has expired. Please try again.', 'portico-login' ) );
		return $result;
	}

	try {
		$setup = portico_input( $input, 'portico_setup' );
		$done  = '' === $setup ? portico_two_factor_act( $user, $input ) : portico_two_factor_confirm( $user, $input, $setup );
	} catch ( Throwable $e ) {
		$done = portico_unavailable();
	}

	return array_merge( $result, is_wp_error( $done ) ? array( 'errors' => $done ) : $done );
}

/**
 * Session the setup and the email code are bound to.
 *
 * @return string
 */
function portico_two_factor_session() {
	return 'session|' . hash( 'sha256', wp_get_session_token() );
}

/**
 * Confirms the setup. The identity was checked when the setup was issued to this session.
 *
 * @param WP_User $user   User.
 * @param array   $input  Form data.
 * @param string  $sealed Encrypted setup.
 * @return array|WP_Error
 */
function portico_two_factor_confirm( WP_User $user, array $input, $sealed ) {
	$setup = portico_two_factor_open_setup( $user, portico_two_factor_session(), $sealed );
	if ( ! $setup ) {
		return portico_two_factor_setup_expired();
	}

	$saved = portico_two_factor_enroll( $user, $setup, portico_two_factor_input( $input, 'portico_code' ) );
	if ( is_wp_error( $saved ) ) {
		return array(
			'errors' => $saved,
			'setup'  => $sealed,
		);
	}

	return array( 'notice' => __( 'Done. You are signed out on other devices. The next sign-in will ask for a code from the app.', 'portico-login' ) );
}

/**
 * Runs an action after the identity check: the password and, with a configured factor, a code.
 *
 * @param WP_User $user  User.
 * @param array   $input Form data: portico_do, pwd, portico_code, portico_backup.
 * @return array|WP_Error
 */
function portico_two_factor_act( WP_User $user, array $input ) {
	$action = portico_input( $input, 'portico_do' );
	$factor = portico_two_factor_get( $user->ID );
	if ( ! in_array( $action, $factor ? array( 'setup', 'codes', 'off' ) : array( 'setup' ), true ) ) {
		return new WP_Error( 'portico_two_factor', __( 'Choose what to do.', 'portico-login' ) );
	}
	if ( 'off' === $action && portico_two_factor_is_mandatory( $user ) ) {
		return new WP_Error( 'portico_two_factor', __( 'The second step is required for your account and cannot be turned off.', 'portico-login' ) );
	}

	$identity = portico_two_factor_confirm_identity( $user, $input, null !== $factor );
	if ( true !== $identity ) {
		return $identity;
	}

	if ( 'off' === $action ) {
		portico_two_factor_delete( $user->ID );
		portico_event( 'two_factor_off', array( 'user_id' => $user->ID ) );
		return array( 'notice' => __( 'The second step is off. The next sign-in will ask only for the password.', 'portico-login' ) );
	}

	$sealed = portico_two_factor_new_setup( $user, portico_two_factor_session() );
	if ( 'setup' === $action ) {
		return array( 'setup' => $sealed );
	}

	$codes = portico_two_factor_open_setup( $user, portico_two_factor_session(), $sealed )['codes'];
	portico_two_factor_save_codes( $user->ID, $codes );
	portico_event( 'two_factor_codes', array( 'user_id' => $user->ID ) );

	return array( 'codes' => $codes );
}

/**
 * Checks the identity again: an open session is not enough. The answer does not say whether the password or the code is wrong.
 *
 * @param WP_User $user      User.
 * @param array   $input     Form data.
 * @param bool    $with_code Ask for a code too.
 * @return true|array|WP_Error An array means the email was sent and the action is not done yet.
 */
function portico_two_factor_confirm_identity( WP_User $user, array $input, $with_code ) {
	$error = portico_attempt( 'step', $user->user_email );
	if ( $error ) {
		return $error;
	}

	// Slashed: core hashes the password in this form.
	$passed = wp_check_password( portico_input( $input, 'pwd' ), $user->user_pass, $user->ID );
	if ( $passed && $with_code && portico_two_factor_wants_mail( $input ) ) {
		$sent = portico_two_factor_send( $user, portico_two_factor_session() );
		return is_wp_error( $sent ) ? $sent : array( 'notice' => portico_two_factor_sent_text() );
	}
	if ( $passed && $with_code ) {
		$passed = true === portico_two_factor_check( $user, $input, portico_two_factor_session() );
	}

	if ( ! $passed ) {
		portico_event(
			'step_failed',
			array(
				'user_id' => $user->ID,
				'reason'  => 'two-factor',
			)
		);
		return new WP_Error(
			'portico_two_factor',
			$with_code
				? __( 'The password or the code is not correct. A code works only once: wait for a new one in the app.', 'portico-login' )
				: __( 'The password is not correct.', 'portico-login' )
		);
	}
	portico_attempt_passed( 'step', $user->user_email );

	return true;
}

/**
 * Outputs management of the current user's factor.
 *
 * @param array|null $result Result of portico_two_factor_manage(); null when the form was not submitted.
 * @param string     $url    URL of this same page.
 */
function portico_two_factor_render_panel( $result, $url ) {
	$user   = wp_get_current_user();
	$factor = portico_two_factor_get( $user->ID );
	$setup  = $result && '' !== $result['setup'] ? portico_two_factor_open_setup( $user, portico_two_factor_session(), $result['setup'] ) : null;
	$id     = wp_unique_id( 'portico-' );

	portico_two_factor_styles();
	?>
	<section class="portico portico--two-factor" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
		<h2 class="portico__title" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( portico_two_factor_state( $factor ) ); ?></h2>
		<?php
		if ( $result ) {
			portico_render_notices( $result );
		}
		if ( $result && $result['codes'] ) {
			printf( '<p class="portico__notice" role="status">%s</p>', esc_html__( 'New backup codes. Save them now: they will not be shown again, and the previous ones no longer work.', 'portico-login' ) );
			portico_two_factor_render_codes( $result['codes'] );
		}
		?>
		<form class="portico__form" method="post" action="<?php echo esc_url( $url ); ?>" novalidate>
			<input type="hidden" name="portico_token" value="<?php echo esc_attr( wp_create_nonce( 'portico_two_factor' ) ); ?>">
			<?php
			if ( $setup ) {
				printf( '<input type="hidden" name="portico_setup" value="%s">', esc_attr( $result['setup'] ) );
				portico_two_factor_render_setup( $user, $setup );
			} else {
				portico_two_factor_render_actions( $user, $factor );
				portico_two_factor_render_input(
					'pwd',
					__( 'Your current password', 'portico-login' ),
					array(
						'type'         => 'password',
						'autocomplete' => 'current-password',
					)
				);
			}
			if ( $factor && ! $setup ) {
				portico_two_factor_render_code( $user, '', false );
			}
			?>
			<button class="portico__button" type="submit"><?php esc_html_e( 'Continue', 'portico-login' ); ?></button>
		</form>
	</section>
	<?php
}

/**
 * Factor status in one phrase.
 *
 * @param array|null $factor Factor from portico_two_factor_get().
 * @return string
 */
function portico_two_factor_state( $factor ) {
	return $factor ? __( 'The second step is on', 'portico-login' ) : __( 'The second step is off', 'portico-login' );
}

/**
 * Choice of action.
 *
 * @param WP_User    $user   User.
 * @param array|null $factor Configured factor.
 */
function portico_two_factor_render_actions( WP_User $user, $factor ) {
	if ( ! $factor ) {
		printf(
			'<p class="portico__text">%s</p><input type="hidden" name="portico_do" value="setup">',
			esc_html__( 'After the password, sign-in will ask for a code from an app on your phone. A stolen password alone will not be enough to sign in.', 'portico-login' )
		);
		return;
	}

	$actions = array(
		'setup' => __( 'Connect another app or phone', 'portico-login' ),
		'codes' => __( 'Get new backup codes', 'portico-login' ),
	);
	if ( ! portico_two_factor_is_mandatory( $user ) ) {
		$actions['off'] = __( 'Turn off the second step', 'portico-login' );
	}
	?>
	<p class="portico__text">
		<?php
		/* translators: %d: number of codes. */
		echo esc_html( sprintf( __( 'Backup codes left: %d.', 'portico-login' ), portico_two_factor_codes_left( $user->ID ) ) );
		?>
	</p>
	<fieldset class="portico__choice">
		<legend class="portico__label"><?php esc_html_e( 'What to do', 'portico-login' ); ?></legend>
		<?php foreach ( $actions as $value => $label ) : ?>
			<label class="portico__check"><input type="radio" name="portico_do" value="<?php echo esc_attr( $value ); ?>"<?php checked( 'setup', $value ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php endforeach; ?>
	</fieldset>
	<?php
}
