<?php
/**
 * Registration screen: email only, the password is set through the emailed link.
 *
 * @package portico-login
 * @var array $args Screen data from portico_render_screen().
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="portico__text"><?php esc_html_e( 'Enter your email. We will send a link to set a password.', 'portico-login' ); ?></p>
<?php
portico_form_open( 'register', $args );
portico_render_input(
	$args,
	'user_email',
	__( 'Email', 'portico-login' ),
	array(
		'type'         => 'email',
		'autocomplete' => 'email',
	)
);
/** This action is documented in wp-login.php */
do_action( 'register_form' );
?>
	<button class="portico__button" type="submit"><?php esc_html_e( 'Create an account', 'portico-login' ); ?></button>
</form>
<?php
portico_render_links( $args, array( 'login', 'recover' ) );
