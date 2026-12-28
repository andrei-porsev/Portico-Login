<?php
/**
 * Password recovery screen.
 *
 * @package portico-login
 * @var array $args Screen data from portico_render_screen().
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="portico__text"><?php esc_html_e( 'Enter your email. We will send a link to set a new password.', 'portico-login' ); ?></p>
<?php
portico_form_open( 'recover', $args );
portico_render_input(
	$args,
	'user_email',
	__( 'Email', 'portico-login' ),
	array(
		'type'         => 'email',
		'autocomplete' => 'username',
	)
);
/** This action is documented in wp-login.php */
do_action( 'lostpassword_form' );
?>
	<button class="portico__button" type="submit"><?php esc_html_e( 'Send the link', 'portico-login' ); ?></button>
</form>
<?php
portico_render_links( $args, array( 'login', 'register' ) );
