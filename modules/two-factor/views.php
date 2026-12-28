<?php
/**
 * Second factor fields: shared by the sign-in step and the management page.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fields of the sign-in step.
 *
 * @param WP_User  $user    User.
 * @param WP_Error $errors  Errors.
 * @param array    $pending Pending sign-in.
 */
function portico_two_factor_render_step( WP_User $user, WP_Error $errors, array $pending ) {
	portico_two_factor_styles();

	if ( null !== portico_two_factor_get( $user->ID ) ) {
		portico_two_factor_render_code( $user, $errors->get_error_message( 'user_email' ), true );
		return;
	}

	$setup = portico_two_factor_pending_setup( $user, $pending );
	if ( ! $setup ) {
		printf( '<p class="portico__text">%s</p>', esc_html( portico_two_factor_setup_expired()->get_error_message() ) );
		return;
	}
	printf( '<p class="portico__text">%s</p>', esc_html__( 'Your account needs a second step at sign-in. Set it up once, it takes a minute.', 'portico-login' ) );
	portico_two_factor_render_setup( $user, $setup );
}

/**
 * Code field, fallback method and sending an email.
 *
 * @param WP_User $user   User.
 * @param string  $notice Message about the sent email or an empty string.
 * @param bool    $focus  Put the cursor in the code field.
 */
function portico_two_factor_render_code( WP_User $user, $notice, $focus ) {
	$mail  = portico_get( 'two-factor', 'email' );
	$attrs = $focus ? array( 'autofocus' => 'autofocus' ) : array();

	if ( '' !== $notice ) {
		printf( '<p class="portico__notice" role="status">%s</p>', esc_html( $notice ) );
	}
	portico_two_factor_render_input( 'portico_code', $mail ? __( 'Code from the app or from the email', 'portico-login' ) : __( 'Code from the app', 'portico-login' ), $attrs );
	?>
	<details class="portico__more">
		<summary><?php esc_html_e( 'No access to the app?', 'portico-login' ); ?></summary>
		<?php
		$id = wp_unique_id( 'portico-' ) . '-backup';
		?>
		<div class="portico__field">
			<label class="portico__label" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Backup code', 'portico-login' ); ?></label>
			<input class="portico__input" type="text" id="<?php echo esc_attr( $id ); ?>" name="portico_backup" autocomplete="off" autocapitalize="characters" spellcheck="false">
		</div>
		<?php if ( $mail ) : ?>
			<button class="portico__button portico__button--plain" type="submit" name="portico_send" value="1">
				<?php
				/* translators: %s: partly hidden email address. */
				echo esc_html( sprintf( __( 'Send a code to %s', 'portico-login' ), portico_two_factor_mask( $user->user_email ) ) );
				?>
			</button>
		<?php endif; ?>
	</details>
	<?php
}

/**
 * App setup: QR code, key, backup codes and the confirmation field.
 *
 * @param WP_User $user  User.
 * @param array   $setup Opened setup: secret, codes.
 */
function portico_two_factor_render_setup( WP_User $user, array $setup ) {
	$issuer = mb_substr( trim( str_replace( ':', ' ', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) ), 0, 40 );
	$uri    = sprintf( 'otpauth://totp/%1$s:%2$s?secret=%3$s&issuer=%1$s', rawurlencode( $issuer ), rawurlencode( $user->user_email ), $setup['secret'] );
	?>
	<p><?php esc_html_e( '1. Scan the code with Google Authenticator or another authenticator app.', 'portico-login' ); ?></p>
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the SVG is built from numbers, the label is escaped.
	echo portico_qr_svg( $uri, __( 'QR code for the authenticator app', 'portico-login' ) );
	?>
	<p><a class="portico__link" href="<?php echo esc_url( $uri, array( 'otpauth' ) ); ?>"><?php esc_html_e( 'Open in the app on this phone', 'portico-login' ); ?></a></p>
	<p class="portico__text">
		<?php esc_html_e( 'Or enter this key by hand:', 'portico-login' ); ?>
		<code class="portico__key"><?php echo esc_html( implode( ' ', str_split( $setup['secret'], 4 ) ) ); ?></code>
	</p>
	<p><?php esc_html_e( '2. Save the backup codes. Each one replaces the app once if the phone is lost. They will not be shown again.', 'portico-login' ); ?></p>
	<?php
	portico_two_factor_render_codes( $setup['codes'] );
	portico_two_factor_render_input( 'portico_code', __( '3. Enter the 6 digits shown in the app', 'portico-login' ) );
}

/**
 * List of backup codes with a copy button. Without JavaScript the button is hidden.
 *
 * @param string[] $codes Codes.
 */
function portico_two_factor_render_codes( array $codes ) {
	portico_two_factor_script();
	$label = __( 'Copy all codes', 'portico-login' );
	?>
	<div class="portico__codes-box">
		<div class="portico__codes-head">
			<div class="portico__codes-label">
				<span class="portico__codes-title"><?php esc_html_e( 'Backup codes', 'portico-login' ); ?></span>
				<span class="portico__codes-status" role="status"></span>
			</div>
			<button class="portico__copy" type="button" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" data-done="<?php esc_attr_e( 'Copied', 'portico-login' ); ?>" data-fail="<?php esc_attr_e( 'Could not copy. The codes are selected, copy them by hand.', 'portico-login' ); ?>">
				<svg class="portico__copy-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>
				<svg class="portico__copy-icon portico__copy-icon--done" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12.5l5.5 5.5L20 7"/></svg>
			</button>
		</div>
		<ul class="portico__codes">
			<?php foreach ( $codes as $code ) : ?>
				<li><code><?php echo esc_html( implode( '-', str_split( $code, 4 ) ) ); ?></code></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Sign-in form field. Errors are shown in a common message above the form.
 *
 * @param string $name  Name.
 * @param string $label Label.
 * @param array  $attrs Attributes; without type it is a one-time code field.
 */
function portico_two_factor_render_input( $name, $label, array $attrs = array() ) {
	portico_render_input(
		array(
			'id'     => wp_unique_id( 'portico-' ),
			'errors' => new WP_Error(),
			'values' => array(),
		),
		$name,
		$label,
		isset( $attrs['type'] ) ? $attrs : array_merge(
			array(
				'type'         => 'text',
				'inputmode'    => 'numeric',
				'autocomplete' => 'one-time-code',
			),
			$attrs
		)
	);
}

/**
 * Email the owner will recognize but an outsider cannot read.
 *
 * @param string $email Email.
 * @return string
 */
function portico_two_factor_mask( $email ) {
	$parts = explode( '@', $email, 2 );

	return mb_substr( $parts[0], 0, 1 ) . '***@' . ( $parts[1] ?? '' );
}

/**
 * Message about the sent email.
 *
 * @return string
 */
function portico_two_factor_sent_text() {
	return __( 'The code is on its way. It works for 10 minutes, only in this browser.', 'portico-login' );
}
